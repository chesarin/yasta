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
use Yasta\Tests\Support\TestDatabase;
use Yasta\Tests\Support\WebhookSigner;

final class SellTicketTest extends TestCase
{
    private PDO $pdo;
    private FakeGateway $gateway;
    /** @var \Slim\App<\Psr\Container\ContainerInterface|null> */
    private \Slim\App $app;

    protected function setUp(): void
    {
        $this->pdo = TestDatabase::fresh();
        $this->gateway = new FakeGateway();
        $this->app = HttpApp::create(Services::build($this->pdo, $this->gateway, new FakeClock(), WebhookSigner::SECRET));
    }

    /** @return array<string, mixed> */
    private function body(int $qty = 2): array
    {
        return ['cashier_id' => TestDatabase::ANA, 'lines' => [['product_id' => TestDatabase::AMERICANO, 'quantity' => $qty, 'price_centavos' => 1]]];
    }

    private function rows(string $table): int
    {
        return Db::number($this->pdo, "SELECT count(*) FROM {$table}");
    }

    public function testShopEndpointListsCashiersAndProducts(): void
    {
        $data = Http::decode(Http::send($this->app, 'GET', '/api/shop'));
        self::assertSame('Café Norte', Http::at($data, 'shop.display_name'));
        $cashiers = Http::at($data, 'cashiers');
        self::assertIsArray($cashiers);
        self::assertCount(2, $cashiers);
        self::assertSame('$45.00', Http::at($data, 'products.0.price_display'));
    }

    public function testCreatesTicketWithServerPricesAndOneQr(): void
    {
        $res = Http::json($this->app, 'POST', '/api/tickets', $this->body(), ['Idempotency-Key' => 'k-1']);
        self::assertSame(201, $res->getStatusCode());
        $data = Http::decode($res);

        self::assertSame(9000, Http::at($data, 'ticket.total_centavos'));
        self::assertSame('$90.00', Http::at($data, 'ticket.total_display'));
        self::assertSame('awaiting_payment', Http::at($data, 'ticket.status'));
        self::assertSame('Ana', Http::at($data, 'ticket.cashier_name'));
        self::assertNotSame('', Http::text($data, 'payment.qr_string'));
        self::assertSame(1, $this->rows('ticket'));
        self::assertSame(1, $this->rows('payment_attempt'));
        self::assertSame(1, $this->rows('ticket_line'));

        $get = Http::decode(Http::send($this->app, 'GET', '/api/tickets/' . Http::text($data, 'ticket.id')));
        self::assertSame(Http::at($data, 'payment.qr_string'), Http::at($get, 'payment.qr_string'));
    }

    public function testSameKeySameBodyReturnsTheOriginalOnce(): void
    {
        $first = Http::decode(Http::json($this->app, 'POST', '/api/tickets', $this->body(), ['Idempotency-Key' => 'k-1']));
        $second = Http::json($this->app, 'POST', '/api/tickets', $this->body(), ['Idempotency-Key' => 'k-1']);
        $data = Http::decode($second);

        self::assertContains($second->getStatusCode(), [200, 201]);
        self::assertSame(Http::at($first, 'ticket.id'), Http::at($data, 'ticket.id'));
        self::assertSame(Http::at($first, 'payment.qr_string'), Http::at($data, 'payment.qr_string'));
        self::assertSame(1, $this->rows('ticket'));
        self::assertSame(1, $this->gateway->calls);
    }

    public function testSameKeyDifferentBodyIs409AndCreatesNothingMore(): void
    {
        Http::json($this->app, 'POST', '/api/tickets', $this->body(2), ['Idempotency-Key' => 'k-1']);
        $res = Http::json($this->app, 'POST', '/api/tickets', $this->body(3), ['Idempotency-Key' => 'k-1']);

        self::assertSame(409, $res->getStatusCode());
        self::assertSame('idempotency_conflict', Http::decode($res)['code']);
        self::assertSame(1, $this->rows('ticket'));
        self::assertSame(1, $this->gateway->calls);
    }

    public function testMissingIdempotencyKeyIs400(): void
    {
        $res = Http::json($this->app, 'POST', '/api/tickets', $this->body());
        self::assertSame(400, $res->getStatusCode());
        self::assertSame(0, $this->gateway->calls);
    }

    public function testPeyFailureStoresNoTicket(): void
    {
        $this->gateway->fail = true;
        $res = Http::json($this->app, 'POST', '/api/tickets', $this->body(), ['Idempotency-Key' => 'k-1']);
        self::assertSame(503, $res->getStatusCode());
        self::assertSame('payment_unavailable', Http::decode($res)['code']);
        self::assertSame(0, $this->rows('ticket'));
        self::assertSame(0, $this->rows('payment_attempt'));
    }

    public function testUnknownTicketIs404(): void
    {
        self::assertSame(404, Http::send($this->app, 'GET', '/api/tickets/aaaaaaaa-0000-4000-8000-000000000099')->getStatusCode());
        self::assertSame(404, Http::send($this->app, 'GET', '/api/tickets/not-a-uuid')->getStatusCode());
    }
}
