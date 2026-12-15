<?php

declare(strict_types=1);

namespace Yasta\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yasta\Application\CreateTicket;
use Yasta\Application\CreateTicketRequest;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\Money\Centavos;
use Yasta\Tests\Support\FakeClock;
use Yasta\Tests\Support\FakeGateway;
use Yasta\Tests\Support\FakeIds;
use Yasta\Tests\Support\InMemoryShopCatalog;
use Yasta\Tests\Support\InMemoryTicketStore;

final class CreateTicketTest extends TestCase
{
    private FakeGateway $gateway;
    private InMemoryTicketStore $store;
    private CreateTicket $create;

    protected function setUp(): void
    {
        $this->gateway = new FakeGateway();
        $this->store = new InMemoryTicketStore();
        $this->create = new CreateTicket(new InMemoryShopCatalog(), $this->store, $this->gateway, new FakeIds(), new FakeClock());
    }

    /** @param array<string, mixed> $body */
    private function sell(array $body, string $key = 'k1'): \Yasta\Application\CreatedTicket
    {
        return ($this->create)($key, CreateTicketRequest::fromArray($body));
    }

    private function expectError(CounterMessage $code, callable $fn): void
    {
        try {
            $fn();
            self::fail('Expected ' . $code->value);
        } catch (CounterException $e) {
            self::assertSame($code, $e->error);
        }
        self::assertSame(0, $this->gateway->calls, 'Pey must not be called');
        self::assertCount(0, $this->store->tickets);
    }

    public function testEmptyChargeNeverCallsPey(): void
    {
        $this->expectError(CounterMessage::EmptyTicket, fn() => $this->sell(['cashier_id' => 'ana', 'lines' => []]));
    }

    public function testQuantityZeroOrNegativeMeansNothingToCharge(): void
    {
        $this->expectError(CounterMessage::EmptyTicket, fn() => $this->sell(['cashier_id' => 'ana', 'lines' => [['product_id' => 'americano', 'quantity' => 0]]]));
        $this->expectError(CounterMessage::EmptyTicket, fn() => $this->sell(['cashier_id' => 'ana', 'lines' => [['product_id' => 'americano', 'quantity' => -2]]]));
    }

    public function testFractionalQuantityIsRejected(): void
    {
        $this->expectError(CounterMessage::InvalidQuantity, fn() => $this->sell(['cashier_id' => 'ana', 'lines' => [['product_id' => 'americano', 'quantity' => 1.5]]]));
        $this->expectError(CounterMessage::InvalidQuantity, fn() => $this->sell(['cashier_id' => 'ana', 'lines' => [['product_id' => 'americano', 'quantity' => '2']]]));
    }

    public function testUnknownCashierAndProduct(): void
    {
        $this->expectError(CounterMessage::UnknownCashier, fn() => $this->sell(['cashier_id' => 'nobody', 'lines' => [['product_id' => 'americano', 'quantity' => 1]]]));
        $this->expectError(CounterMessage::UnknownProduct, fn() => $this->sell(['cashier_id' => 'ana', 'lines' => [['product_id' => 'ghost', 'quantity' => 1]]]));
        $this->expectError(CounterMessage::UnknownProduct, fn() => $this->sell(['cashier_id' => 'ana', 'lines' => [['product_id' => 'inactive', 'quantity' => 1]]]));
    }

    public function testCustomerFieldsAreRejected(): void
    {
        $this->expectError(CounterMessage::CustomerDataRejected, fn() => $this->sell(['cashier_id' => 'ana', 'customer_name' => 'Juan', 'lines' => [['product_id' => 'americano', 'quantity' => 1]]]));
        $this->expectError(CounterMessage::CustomerDataRejected, fn() => $this->sell(['cashier_id' => 'ana', 'lines' => [['product_id' => 'americano', 'quantity' => 1, 'phone' => '555']]]));
    }

    public function testServerPricesWinAndSameProductMerges(): void
    {
        $created = $this->sell(['cashier_id' => 'ana', 'lines' => [
            ['product_id' => 'americano', 'quantity' => 1, 'price_centavos' => 1],
            ['product_id' => 'americano', 'quantity' => 1],
            ['product_id' => 'pan', 'quantity' => 2],
        ]]);

        self::assertSame(2 * 4500 + 2 * 2500, $created->ticket->total->value());
        self::assertCount(2, $created->ticket->lines);
        self::assertSame(2, $created->ticket->lines[0]->quantity);
        self::assertSame(1, $this->gateway->calls);
        self::assertSame(14000, $this->gateway->requests[0]['total']);
        self::assertSame($created->ticket->id, $this->gateway->requests[0]['ticketId']);
        self::assertSame('Café Norte ' . $created->payment->numRef, $this->gateway->requests[0]['concept']);
        self::assertSame('awaiting_payment', $created->ticket->status->value);
        self::assertCount(1, $this->store->tickets);
    }

    public function testNoTicketIsStoredWhenPeyCannotIssueAQr(): void
    {
        $this->gateway->fail = true;
        try {
            $this->sell(['cashier_id' => 'ana', 'lines' => [['product_id' => 'americano', 'quantity' => 1]]]);
            self::fail('Expected payment_unavailable');
        } catch (CounterException $e) {
            self::assertSame(CounterMessage::PaymentUnavailable, $e->error);
        }
        self::assertSame(1, $this->gateway->calls);
        self::assertCount(0, $this->store->tickets);
    }

    public function testSameKeySameBodyReturnsTheOriginalWithoutCallingPeyAgain(): void
    {
        $body = ['cashier_id' => 'ana', 'lines' => [['product_id' => 'americano', 'quantity' => 2]]];
        $first = $this->sell($body);
        $second = $this->sell($body);

        self::assertSame($first->ticket->id, $second->ticket->id);
        self::assertSame($first->payment->qrString, $second->payment->qrString);
        self::assertSame(1, $this->gateway->calls);
        self::assertCount(1, $this->store->tickets);
    }

    public function testSameKeyDifferentBodyConflicts(): void
    {
        $this->sell(['cashier_id' => 'ana', 'lines' => [['product_id' => 'americano', 'quantity' => 2]]]);
        try {
            $this->sell(['cashier_id' => 'ana', 'lines' => [['product_id' => 'americano', 'quantity' => 3]]]);
            self::fail('Expected idempotency_conflict');
        } catch (CounterException $e) {
            self::assertSame(CounterMessage::IdempotencyConflict, $e->error);
        }
        self::assertCount(1, $this->store->tickets);
        self::assertSame(1, $this->gateway->calls);
    }

    public function testALockedTicketRejectsLineChanges(): void
    {
        $ticket = $this->sell(['cashier_id' => 'ana', 'lines' => [['product_id' => 'americano', 'quantity' => 1]]])->ticket;
        $this->expectException(CounterException::class);
        $ticket->withLines([]);
    }

    public function testCentavosTotalIsExact(): void
    {
        $created = $this->sell(['cashier_id' => 'ana', 'lines' => [['product_id' => 'penny', 'quantity' => 3]]]);
        self::assertTrue($created->ticket->total->equals(Centavos::fromInt(3)));
    }
}
