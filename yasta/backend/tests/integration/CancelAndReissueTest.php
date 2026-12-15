<?php

declare(strict_types=1);

namespace Yasta\Tests\Integration;

use PDO;
use PHPUnit\Framework\TestCase;
use Yasta\Application\PaidTransaction;
use Yasta\Domain\Money\Centavos;
use Yasta\Infrastructure\Http\App as HttpApp;
use Yasta\Infrastructure\Http\Services;
use Yasta\Infrastructure\Persistence\Db;
use Yasta\Tests\Support\FakeClock;
use Yasta\Tests\Support\FakeGateway;
use Yasta\Tests\Support\Http;
use Yasta\Tests\Support\TestDatabase;
use Yasta\Tests\Support\WebhookSigner;

final class CancelAndReissueTest extends TestCase
{
    private PDO $pdo;
    private FakeGateway $gateway;
    /** @var \Slim\App<\Psr\Container\ContainerInterface|null> */
    private \Slim\App $app;
    private string $ticket;

    protected function setUp(): void
    {
        $this->pdo = TestDatabase::fresh();
        $this->gateway = new FakeGateway();
        $this->app = HttpApp::create(Services::build($this->pdo, $this->gateway, new FakeClock(), WebhookSigner::SECRET));
        $res = Http::json($this->app, 'POST', '/api/tickets', ['cashier_id' => TestDatabase::ANA, 'lines' => [['product_id' => TestDatabase::AMERICANO, 'quantity' => 2]]], ['Idempotency-Key' => 'first']);
        $this->ticket = Http::text(Http::decode($res), 'ticket.id');
    }

    private function post(string $suffix, ?string $key = null): \Psr\Http\Message\ResponseInterface
    {
        return Http::json($this->app, 'POST', "/api/tickets/{$this->ticket}/{$suffix}", [], null === $key ? [] : ['Idempotency-Key' => $key]);
    }

    private function ticketStatus(): string
    {
        return Db::text($this->pdo, 'SELECT status FROM ticket WHERE id = ?', [$this->ticket]);
    }

    private function attempts(): int
    {
        return Db::number($this->pdo, 'SELECT count(*) FROM payment_attempt WHERE ticket_id = ?', [$this->ticket]);
    }

    private function paid(string $qr, int $centavos = 9000, bool $fee = false, string $currency = 'MXN'): void
    {
        $this->gateway->paid[$qr][] = new PaidTransaction('tx-' . $qr, Centavos::fromInt($centavos), $currency, $fee);
    }

    public function testCancelRemovesTheTicketFromBothSidesOfTheClose(): void
    {
        $res = $this->post('cancel');
        self::assertSame(200, $res->getStatusCode());
        self::assertSame('cancelled', Http::text(Http::decode($res), 'ticket.status'));

        $day = Http::decode(Http::send($this->app, 'GET', '/api/business-day'));
        self::assertSame(0, $day['missing_count']);
        self::assertSame(0, $day['collected_count']);
        self::assertSame([], $day['cashiers']);
    }

    public function testConfirmedTicketCannotBeCancelled(): void
    {
        $this->paid('qr-1');
        $this->post('refresh-payment');
        $res = $this->post('cancel');

        self::assertSame(409, $res->getStatusCode());
        self::assertSame('ticket_already_confirmed', Http::decode($res)['code']);
        self::assertSame('confirmed', $this->ticketStatus());
    }

    public function testCancelOnAClosedDayIsRefused(): void
    {
        $day = TestDatabase::openDayId($this->pdo);
        Http::json($this->app, 'POST', '/api/business-day/close', ['business_day_id' => $day]);

        $res = $this->post('cancel');
        self::assertSame(409, $res->getStatusCode());
        self::assertSame('day_closed', Http::decode($res)['code']);
        self::assertSame('awaiting_payment', $this->ticketStatus());
    }

    public function testReplacementQrKeepsTheSameTicketAndTotal(): void
    {
        $res = $this->post('payment-code', 'reissue-1');
        self::assertSame(200, $res->getStatusCode());
        $data = Http::decode($res);

        self::assertSame(1, Db::number($this->pdo, 'SELECT count(*) FROM ticket'));
        self::assertSame(2, $this->attempts());
        self::assertSame('{"fake":"qr-2"}', Http::text($data, 'payment.qr_string'));
        self::assertSame(9000, $this->gateway->requests[1]['total']);
        self::assertSame($this->ticket, $this->gateway->requests[1]['ticketId']);

        $again = $this->post('payment-code', 'reissue-1');
        self::assertSame(Http::text($data, 'payment.qr_string'), Http::text(Http::decode($again), 'payment.qr_string'));
        self::assertSame(2, $this->attempts());
        self::assertSame(2, $this->gateway->calls);

        $get = Http::decode(Http::send($this->app, 'GET', '/api/tickets/' . $this->ticket));
        self::assertSame('{"fake":"qr-2"}', Http::text($get, 'payment.qr_string'));
    }

    public function testReplacementNeedsAKeyAndAnAwaitingTicketOnAnOpenDay(): void
    {
        self::assertSame(400, $this->post('payment-code')->getStatusCode());

        $this->post('cancel');
        $res = $this->post('payment-code', 'k2');
        self::assertSame(409, $res->getStatusCode());
        self::assertSame('ticket_not_awaiting', Http::decode($res)['code']);
        self::assertSame(1, $this->attempts());
    }

    public function testPeyFailureKeepsThePreviousQr(): void
    {
        $this->gateway->fail = true;
        $res = $this->post('payment-code', 'k3');
        self::assertSame(503, $res->getStatusCode());
        self::assertSame('payment_unavailable', Http::decode($res)['code']);
        self::assertSame(1, $this->attempts());
        $get = Http::decode(Http::send($this->app, 'GET', '/api/tickets/' . $this->ticket));
        self::assertSame('{"fake":"qr-1"}', Http::text($get, 'payment.qr_string'));
    }

    public function testRefreshAppliesAPaidFixtureWithZeroFee(): void
    {
        $this->paid('qr-1');
        $res = $this->post('refresh-payment');

        self::assertSame(200, $res->getStatusCode());
        self::assertSame('confirmed', Http::text(Http::decode($res), 'ticket.status'));
        self::assertSame('confirmed', $this->ticketStatus());

        $this->post('refresh-payment');
        self::assertSame(1, Db::number($this->pdo, 'SELECT count(*) FROM payment_notice'));
    }

    public function testAnEarlierQrCanStillConfirmAfterAReplacement(): void
    {
        $this->post('payment-code', 'k4');
        $this->paid('qr-1');
        $this->post('refresh-payment');
        self::assertSame('confirmed', $this->ticketStatus());
    }

    public function testRefreshWithAFeeIsAnExceptionAndDoesNotConfirm(): void
    {
        $this->paid('qr-1', fee: true);
        $res = $this->post('refresh-payment');

        self::assertSame(200, $res->getStatusCode());
        self::assertSame('awaiting_payment', $this->ticketStatus());
        self::assertSame('fee_or_tip', Db::text($this->pdo, 'SELECT reason FROM payment_notice'));
    }

    public function testRefreshRejectsAnotherCurrencyAndAWrongAmount(): void
    {
        $this->paid('qr-1', currency: 'USD');
        $this->post('refresh-payment');
        self::assertSame('awaiting_payment', $this->ticketStatus());
        self::assertSame('fee_or_tip', Db::text($this->pdo, 'SELECT reason FROM payment_notice'));

        $this->gateway->paid = [];
        $this->paid('qr-1', 8999);
        $this->gateway->paid['qr-1'][0] = new PaidTransaction('tx-other', Centavos::fromInt(8999), 'MXN', false);
        $this->post('refresh-payment');
        self::assertSame('awaiting_payment', $this->ticketStatus());
        self::assertSame(1, Db::number($this->pdo, "SELECT count(*) FROM payment_notice WHERE reason = 'amount_mismatch'"));
    }

    public function testRefreshWhenPeyIsDownChangesNothing(): void
    {
        $this->gateway->lookupFails = true;
        $res = $this->post('refresh-payment');

        self::assertSame(503, $res->getStatusCode());
        self::assertSame('payment_check_failed', Http::decode($res)['code']);
        self::assertSame('awaiting_payment', $this->ticketStatus());
    }

    public function testUnknownTicketIs404ForAllThreeActions(): void
    {
        foreach (['cancel', 'payment-code', 'refresh-payment'] as $a) {
            $res = Http::json($this->app, 'POST', "/api/tickets/aaaaaaaa-0000-4000-8000-000000000099/{$a}", [], ['Idempotency-Key' => 'k']);
            self::assertSame(404, $res->getStatusCode(), $a);
        }
    }
}
