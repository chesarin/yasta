<?php

declare(strict_types=1);

namespace Yasta\Tests\Integration;

use PDO;
use PHPUnit\Framework\TestCase;
use Yasta\Infrastructure\Http\App as HttpApp;
use Yasta\Infrastructure\Http\Services;
use Yasta\Infrastructure\Persistence\Db;
use Yasta\Tests\Support\FakeClock;
use Yasta\Tests\Support\FakeGateway;
use Yasta\Tests\Support\Http;
use Yasta\Tests\Support\Seed;
use Yasta\Tests\Support\TestDatabase;
use Yasta\Tests\Support\WebhookSigner;

final class CloseDayTest extends TestCase
{
    private PDO $pdo;
    private FakeClock $clock;
    /** @var \Slim\App<\Psr\Container\ContainerInterface|null> */
    private \Slim\App $app;
    private string $day;

    protected function setUp(): void
    {
        $this->pdo = TestDatabase::fresh();
        $this->clock = new FakeClock();
        $this->app = HttpApp::create(Services::build($this->pdo, new FakeGateway(), $this->clock, WebhookSigner::SECRET));
        $this->day = TestDatabase::openDayId($this->pdo);
    }

    /** @return array<string, mixed> */
    private function close(string $dayId): array
    {
        $res = Http::json($this->app, 'POST', '/api/business-day/close', ['business_day_id' => $dayId]);
        self::assertSame(200, $res->getStatusCode(), (string) $res->getBody());

        return Http::decode($res);
    }

    public function testPreviewDoesNotCloseAndMatchesTickets(): void
    {
        Seed::ticket($this->pdo, $this->day, 'confirmed', 36000);
        Seed::ticket($this->pdo, $this->day, 'awaiting_payment', 9000);
        Seed::ticket($this->pdo, $this->day, 'cancelled', 5000);
        Seed::notice($this->pdo, $this->day, 'cancelled_ticket', 4500, '0001001');

        $data = Http::decode(Http::send($this->app, 'GET', '/api/business-day'));

        self::assertSame($this->day, $data['business_day_id']);
        self::assertSame('open', $data['status']);
        self::assertSame(1, $data['collected_count']);
        self::assertSame(36000, $data['collected_centavos']);
        self::assertSame('$360.00', $data['collected_display']);
        self::assertSame(1, $data['missing_count']);
        self::assertSame('$90.00', $data['missing_display']);
        self::assertTrue($data['balanced']);
        self::assertSame('Llegó un pago de $45.00 para el cobro 0001001, que ya estaba cancelado.', Http::at($data, 'exceptions.0.message'));
        self::assertSame('open', Db::text($this->pdo, 'SELECT status FROM business_day WHERE id = ?', [$this->day]));
    }

    public function testCloseFreezesTheSnapshotAndOpensTheNextDay(): void
    {
        Seed::ticket($this->pdo, $this->day, 'confirmed', 4500);
        Seed::ticket($this->pdo, $this->day, 'confirmed', 2500, Seed::LUIS);
        Seed::ticket($this->pdo, $this->day, 'awaiting_payment', 9000);
        Seed::ticket($this->pdo, $this->day, 'cancelled', 1234);

        $closed = $this->close($this->day);

        self::assertSame('closed', $closed['status']);
        self::assertSame(7000, $closed['collected_centavos']);
        self::assertSame(9000, $closed['missing_centavos']);
        self::assertSame(2, $closed['collected_count']);
        self::assertSame(1, $closed['missing_count']);
        self::assertSame(2, Db::number($this->pdo, 'SELECT count(*) FROM daily_close_cashier'));
        self::assertSame(1, Db::number($this->pdo, "SELECT count(*) FROM business_day WHERE status = 'open'"));
        self::assertNotSame($this->day, TestDatabase::openDayId($this->pdo));

        $later = Http::decode(Http::send($this->app, 'GET', "/api/business-days/{$this->day}/close"));
        self::assertSame($closed, $later);
    }

    public function testRepeatingTheCloseReturnsTheSameSnapshotAndDoesNotCloseTheNextDay(): void
    {
        Seed::ticket($this->pdo, $this->day, 'confirmed', 4500);
        $first = $this->close($this->day);
        $next = TestDatabase::openDayId($this->pdo);
        Seed::ticket($this->pdo, $next, 'confirmed', 100);

        $second = $this->close($this->day);

        self::assertSame($first, $second);
        self::assertSame($next, TestDatabase::openDayId($this->pdo));
        self::assertSame(1, Db::number($this->pdo, 'SELECT count(*) FROM daily_close'));
        self::assertSame(2, Db::number($this->pdo, 'SELECT count(*) FROM business_day'));
    }

    public function testATicketAfterCloseBelongsToTheNewDay(): void
    {
        $this->close($this->day);
        $res = Http::json($this->app, 'POST', '/api/tickets', ['cashier_id' => TestDatabase::ANA, 'lines' => [['product_id' => TestDatabase::AMERICANO, 'quantity' => 1]]], ['Idempotency-Key' => 'after-close']);
        self::assertSame(201, $res->getStatusCode());

        self::assertSame(
            TestDatabase::openDayId($this->pdo),
            Db::text($this->pdo, "SELECT business_day_id FROM ticket WHERE idempotency_key = 'after-close'"),
        );
    }

    public function testTwoHundredTicketsBalance(): void
    {
        $expected = 0;
        for ($i = 0; $i < 200; ++$i) {
            $status = ['confirmed', 'awaiting_payment', 'cancelled', 'confirmed'][$i % 4];
            $total = 100 + $i;
            if ('cancelled' !== $status) {
                $expected += $total;
            }
            Seed::ticket($this->pdo, $this->day, $status, $total, 0 === $i % 3 ? Seed::LUIS : TestDatabase::ANA);
        }

        $closed = $this->close($this->day);

        self::assertTrue($closed['balanced']);
        $collected = $closed['collected_centavos'];
        $missing = $closed['missing_centavos'];
        self::assertIsInt($collected);
        self::assertIsInt($missing);
        self::assertSame($expected, $collected + $missing);
        $cashiers = $closed['cashiers'];
        self::assertIsArray($cashiers);
        $sum = 0;
        foreach ($cashiers as $c) {
            self::assertIsArray($c);
            $sum += Http::int($c, 'collected_centavos') + Http::int($c, 'missing_centavos');
        }
        self::assertSame($expected, $sum);
    }

    public function testEmptyDayClosesWithZeros(): void
    {
        $closed = $this->close($this->day);
        self::assertSame(0, $closed['collected_centavos']);
        self::assertSame(0, $closed['missing_centavos']);
        self::assertSame([], $closed['cashiers']);
        self::assertSame([], $closed['exceptions']);
    }

    public function testPaymentForAnAwaitingTicketOfAClosedDayIsOneExceptionOnTheOpenDay(): void
    {
        $ticket = Seed::ticket($this->pdo, $this->day, 'awaiting_payment', 4500);
        $before = $this->close($this->day);

        $body = '{"type":"codi.qr.payment_received","amount":45,"codiQrId":"seed-qr-' . $ticket . '","numRef":"0000001","transactionId":"late-tx","metadata":{"externalMetadata":{"ticketId":"' . $ticket . '"}}}';
        $headers = WebhookSigner::headers('wh-late', $body, $this->clock->now()->getTimestamp());
        self::assertSame(200, Http::send($this->app, 'POST', '/webhooks/pey', $body, $headers)->getStatusCode());
        Http::send($this->app, 'POST', '/webhooks/pey', $body, $headers);

        self::assertSame($before, Http::decode(Http::send($this->app, 'GET', "/api/business-days/{$this->day}/close")));
        $open = Http::decode(Http::send($this->app, 'GET', '/api/business-day'));
        self::assertCount(1, Http::list($open, 'exceptions'));
        self::assertSame(0, $open['collected_centavos']);
    }

    public function testClosedDaysListIsNewestFirstAndLimited(): void
    {
        Seed::ticket($this->pdo, $this->day, 'confirmed', 100);
        $this->close($this->day);
        $this->clock->now = $this->clock->now->modify('+1 day');
        $second = TestDatabase::openDayId($this->pdo);
        Seed::ticket($this->pdo, $second, 'confirmed', 200);
        $this->close($second);

        $list = Http::decode(Http::send($this->app, 'GET', '/api/business-days'));
        self::assertSame($second, Http::at($list, 'days.0.business_day_id'));
        self::assertSame($this->day, Http::at($list, 'days.1.business_day_id'));
        self::assertSame('$2.00', Http::at($list, 'days.0.collected_display'));

        $one = Http::decode(Http::send($this->app, 'GET', '/api/business-days?limit=1'));
        self::assertCount(1, Http::list($one, 'days'));
    }

    public function testUnknownAndNeverClosedDays(): void
    {
        $unknown = 'dddddddd-0000-4000-8000-000000000001';
        self::assertSame(404, Http::json($this->app, 'POST', '/api/business-day/close', ['business_day_id' => $unknown])->getStatusCode());
        self::assertSame(404, Http::send($this->app, 'GET', "/api/business-days/{$this->day}/close")->getStatusCode());
        self::assertSame(404, Http::send($this->app, 'GET', '/api/business-days/nope/close')->getStatusCode());
        self::assertSame(422, Http::json($this->app, 'POST', '/api/business-day/close', [])->getStatusCode());
    }
}
