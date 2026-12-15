<?php

declare(strict_types=1);

namespace Yasta\Tests\Contract;

use PDO;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Yasta\Infrastructure\Http\App as HttpApp;
use Yasta\Infrastructure\Http\Services;
use Yasta\Infrastructure\Persistence\Db;
use Yasta\Tests\Support\FakeClock;
use Yasta\Tests\Support\FakeGateway;
use Yasta\Tests\Support\Http;
use Yasta\Tests\Support\TestDatabase;
use Yasta\Tests\Support\WebhookSigner;

final class PeyWebhookTest extends TestCase
{
    private PDO $pdo;
    private FakeClock $clock;
    /** @var App<\Psr\Container\ContainerInterface|null> */
    private App $app;
    private string $dayId;

    protected function setUp(): void
    {
        $this->pdo = TestDatabase::fresh();
        $this->clock = new FakeClock();
        $this->dayId = TestDatabase::openDayId($this->pdo);
        $this->app = HttpApp::create(Services::build($this->pdo, new FakeGateway(), $this->clock, WebhookSigner::SECRET));
    }

    private function seedTicket(string $id = 'aaaaaaaa-0000-4000-8000-000000000001', string $status = 'awaiting_payment', ?string $dayId = null, int $total = 9000, string $qr = 'qr-1', string $expires = '2026-11-23 20:10:00+00'): string
    {
        $confirmed = 'confirmed' === $status;
        $cancelled = 'cancelled' === $status;
        $this->pdo->prepare('INSERT INTO ticket (id, shop_id, business_day_id, cashier_id, status, total_centavos, idempotency_key, confirmed_at, confirmed_transaction_id, cancelled_at) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([$id, TestDatabase::SHOP, $dayId ?? $this->dayId, TestDatabase::ANA, $status, $total, 'key-' . $id, $confirmed ? '2026-11-23 20:01:00+00' : null, $confirmed ? 'tx-first' : null, $cancelled ? '2026-11-23 20:01:00+00' : null]);
        $this->pdo->prepare('INSERT INTO ticket_line (ticket_id, product_id, product_name, unit_price_centavos, quantity, line_total_centavos) VALUES (?,?,?,?,?,?)')
            ->execute([$id, TestDatabase::AMERICANO, 'Americano', $total, 1, $total]);
        $this->pdo->prepare('INSERT INTO payment_attempt (ticket_id, codi_qr_id, num_ref, qr_string, amount_centavos, expires_at) VALUES (?,?,?,?,?,?)')
            ->execute([$id, $qr, '0001234', '{}', $total, $expires]);

        return $id;
    }

    private function payload(string $tx = 'tx-1', string $amount = '90', string $qr = 'qr-1', ?string $ticketId = 'aaaaaaaa-0000-4000-8000-000000000001', string $type = 'codi.qr.payment_received'): string
    {
        $meta = ['externalMetadata' => null === $ticketId ? new \stdClass() : ['ticketId' => $ticketId], 'clabe' => '012345678901234567', 'bankCode' => '40012', 'accountType' => '40', 'trackingKey' => 'TRK-SECRET-1'];

        return '{"type":"' . $type . '","amount":' . $amount . ',"codiQrId":"' . $qr . '","numRef":"0001234","transactionId":"' . $tx . '","datePaid":1790724818,"metadata":' . json_encode($meta) . '}';
    }

    private function deliver(string $body, string $webhookId = 'wh-1', bool $signed = true): ResponseInterface
    {
        $headers = $signed ? WebhookSigner::headers($webhookId, $body, $this->clock->now()->getTimestamp()) : ['webhook-id' => $webhookId];

        return Http::send($this->app, 'POST', '/webhooks/pey', $body, $headers);
    }

    private function rows(string $sql): int
    {
        return Db::number($this->pdo, $sql);
    }

    private function ticketStatus(string $id = 'aaaaaaaa-0000-4000-8000-000000000001'): string
    {
        return Db::text($this->pdo, "SELECT status FROM ticket WHERE id = '{$id}'");
    }

    public function testValidSignatureConfirmsTheTicketOnce(): void
    {
        $this->seedTicket();
        self::assertSame(200, $this->deliver($this->payload())->getStatusCode());

        self::assertSame('confirmed', $this->ticketStatus());
        $row = Db::first($this->pdo, 'SELECT * FROM payment_notice')->toArray();
        self::assertSame('applied', $row['outcome']);
        self::assertNull($row['reason']);
        self::assertSame(9000, $row['amount_centavos']);
        self::assertSame($this->dayId, $row['business_day_id']);
        self::assertSame('tx-1', Db::scalar($this->pdo, 'SELECT confirmed_transaction_id FROM ticket'));
    }

    public function testBadSignatureIsRejectedAndStoresNothing(): void
    {
        $this->seedTicket();
        self::assertSame(401, $this->deliver($this->payload(), signed: false)->getStatusCode());
        $tampered = Http::send($this->app, 'POST', '/webhooks/pey', $this->payload(amount: '1'), WebhookSigner::headers('wh-1', $this->payload(), $this->clock->now()->getTimestamp()));
        self::assertSame(401, $tampered->getStatusCode());
        $stale = Http::send($this->app, 'POST', '/webhooks/pey', $this->payload(), WebhookSigner::headers('wh-1', $this->payload(), $this->clock->now()->getTimestamp() - 3600));
        self::assertSame(401, $stale->getStatusCode());

        self::assertSame('awaiting_payment', $this->ticketStatus());
        self::assertSame(0, $this->rows('SELECT count(*) FROM payment_notice'));
    }

    public function testRepeatedWebhookIdWritesNothing(): void
    {
        $this->seedTicket();
        $this->deliver($this->payload('tx-1'), 'wh-same');
        self::assertSame(200, $this->deliver($this->payload('tx-2'), 'wh-same')->getStatusCode());

        self::assertSame(1, $this->rows('SELECT count(*) FROM payment_notice'));
        self::assertSame('tx-1', Db::scalar($this->pdo, 'SELECT confirmed_transaction_id FROM ticket'));
    }

    public function testRepeatedTransactionIdWritesNothing(): void
    {
        $this->seedTicket();
        $this->deliver($this->payload('tx-1'), 'wh-a');
        self::assertSame(200, $this->deliver($this->payload('tx-1'), 'wh-b')->getStatusCode());

        self::assertSame(1, $this->rows('SELECT count(*) FROM payment_notice'));
        self::assertSame(1, $this->rows("SELECT count(*) FROM ticket WHERE status = 'confirmed'"));
    }

    public function testAmountMismatchDoesNotConfirm(): void
    {
        $this->seedTicket();
        self::assertSame(200, $this->deliver($this->payload(amount: '89.99'))->getStatusCode());
        self::assertSame('awaiting_payment', $this->ticketStatus());
        $row = Db::first($this->pdo, 'SELECT outcome, reason FROM payment_notice')->toArray();
        self::assertSame(['outcome' => 'exception', 'reason' => 'amount_mismatch'], $row);
    }

    public function testMoreThanTwoFractionalDigitsIsAMismatchEvenWhenItRoundsEqual(): void
    {
        $this->seedTicket();
        $this->deliver($this->payload(amount: '90.001'));
        self::assertSame('awaiting_payment', $this->ticketStatus());
        self::assertSame('amount_mismatch', Db::scalar($this->pdo, 'SELECT reason FROM payment_notice'));
    }

    public function testAmountWrittenWithTrailingZerosStillMatches(): void
    {
        $this->seedTicket();
        $this->deliver($this->payload(amount: '90.00'));
        self::assertSame('confirmed', $this->ticketStatus());
    }

    public function testPaymentForAnAwaitingTicketOfAClosedDayIsADayClosedException(): void
    {
        $closed = Db::text($this->pdo, "INSERT INTO business_day (shop_id, status, opened_at, closed_at) VALUES ('" . TestDatabase::SHOP . "', 'closed', now() - interval '1 day', now() - interval '1 hour') RETURNING id");
        $this->seedTicket(dayId: $closed);

        self::assertSame(200, $this->deliver($this->payload())->getStatusCode());

        self::assertSame('awaiting_payment', $this->ticketStatus());
        $row = Db::first($this->pdo, 'SELECT outcome, reason, business_day_id FROM payment_notice')->toArray();
        self::assertSame('exception', $row['outcome']);
        self::assertSame('day_closed', $row['reason']);
        self::assertSame($this->dayId, $row['business_day_id']);
    }

    public function testSecondPaymentOnTheSameQrIsAlreadyConfirmed(): void
    {
        $this->seedTicket();
        $this->deliver($this->payload('tx-1'), 'wh-1');
        $this->deliver($this->payload('tx-2'), 'wh-2');

        self::assertSame('tx-1', Db::scalar($this->pdo, 'SELECT confirmed_transaction_id FROM ticket'));
        self::assertSame('already_confirmed', Db::scalar($this->pdo, "SELECT reason FROM payment_notice WHERE transaction_id = 'tx-2'"));
    }

    public function testValidWebhookAfterExpiryIsStillApplied(): void
    {
        $this->seedTicket(expires: '2026-11-23 19:00:00+00');
        $this->deliver($this->payload());
        self::assertSame('confirmed', $this->ticketStatus());
    }

    public function testCancelledTicketIsOneExceptionAndStaysCancelled(): void
    {
        $this->seedTicket(status: 'cancelled');
        $this->deliver($this->payload('tx-1'), 'wh-1');
        $this->deliver($this->payload('tx-1'), 'wh-2');

        self::assertSame('cancelled', $this->ticketStatus());
        self::assertSame(1, $this->rows("SELECT count(*) FROM payment_notice WHERE reason = 'cancelled_ticket'"));
    }

    public function testUnknownQrAndForeignTicketIdAreExceptions(): void
    {
        $this->seedTicket();
        $this->deliver($this->payload('tx-1', qr: 'qr-nope'), 'wh-1');
        $this->deliver($this->payload('tx-2', ticketId: 'bbbbbbbb-0000-4000-8000-000000000009'), 'wh-2');

        self::assertSame('awaiting_payment', $this->ticketStatus());
        self::assertSame(2, $this->rows("SELECT count(*) FROM payment_notice WHERE reason = 'unknown_ticket'"));
        self::assertSame(0, $this->rows('SELECT count(*) FROM payment_notice WHERE ticket_id IS NOT NULL'));
    }

    public function testPayerBankFieldsAreDiscarded(): void
    {
        $this->seedTicket();
        $this->deliver($this->payload());

        $dump = Db::text($this->pdo, 'SELECT row_to_json(n)::text FROM payment_notice n');
        foreach (['012345678901234567', '40012', 'TRK-SECRET-1', 'clabe', 'trackingKey'] as $secret) {
            self::assertStringNotContainsString($secret, $dump);
        }
        $cols = Db::column($this->pdo, "SELECT column_name FROM information_schema.columns WHERE table_name IN ('payment_notice','payment_attempt')");
        foreach (['clabe', 'bank_code', 'account_type', 'tracking_key'] as $forbidden) {
            self::assertNotContains($forbidden, $cols);
        }
    }

    public function testMalformedBodyIs400AndOtherEventsAreIgnored(): void
    {
        $this->seedTicket();
        self::assertSame(400, $this->deliver('not json', 'wh-1')->getStatusCode());
        self::assertSame(400, $this->deliver('[1,2]', 'wh-2')->getStatusCode());
        self::assertSame(200, $this->deliver($this->payload(type: 'codi.qr.something_else'), 'wh-3')->getStatusCode());
        self::assertSame('awaiting_payment', $this->ticketStatus());
        self::assertSame(0, $this->rows('SELECT count(*) FROM payment_notice'));
    }
}
