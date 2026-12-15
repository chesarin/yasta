<?php

declare(strict_types=1);

namespace Yasta\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yasta\Application\CancelTicket;
use Yasta\Application\CreateTicket;
use Yasta\Application\CreateTicketRequest;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\Ticket\TicketStatus;
use Yasta\Tests\Support\FakeClock;
use Yasta\Tests\Support\FakeGateway;
use Yasta\Tests\Support\FakeIds;
use Yasta\Tests\Support\InMemoryShopCatalog;
use Yasta\Tests\Support\InMemoryTicketStore;

final class CancelTicketTest extends TestCase
{
    private InMemoryTicketStore $store;
    private CancelTicket $cancel;
    private string $ticketId;

    protected function setUp(): void
    {
        $this->store = new InMemoryTicketStore();
        $clock = new FakeClock();
        $create = new CreateTicket(new InMemoryShopCatalog(), $this->store, new FakeGateway(), new FakeIds(), $clock);
        $this->ticketId = $create('k', CreateTicketRequest::fromArray(['cashier_id' => 'ana', 'lines' => [['product_id' => 'americano', 'quantity' => 2]]]))->ticket->id;
        $this->cancel = new CancelTicket($this->store, $clock);
    }

    private function expectError(CounterMessage $code, string $id): void
    {
        try {
            ($this->cancel)($id);
            self::fail('Expected ' . $code->value);
        } catch (CounterException $e) {
            self::assertSame($code, $e->error);
        }
    }

    public function testCancelsAnAwaitingTicket(): void
    {
        $t = ($this->cancel)($this->ticketId);
        self::assertSame(TicketStatus::Cancelled, $t->status);
        self::assertNotNull($t->cancelledAt);
        self::assertSame(TicketStatus::Cancelled, $this->store->tickets[$this->ticketId]->status);
    }

    public function testAConfirmedTicketCannotBeCancelledAndKeepsItsTotal(): void
    {
        $confirmed = $this->store->tickets[$this->ticketId]->confirm('tx', new FakeClock()->now(), true);
        $this->store->tickets[$this->ticketId] = $confirmed;

        $this->expectError(CounterMessage::TicketAlreadyConfirmed, $this->ticketId);
        self::assertSame(TicketStatus::Confirmed, $this->store->tickets[$this->ticketId]->status);
        self::assertSame(9000, $this->store->tickets[$this->ticketId]->total->value());
    }

    public function testCancellingTwiceAndOnAClosedDayAndUnknownTicketFail(): void
    {
        ($this->cancel)($this->ticketId);
        $this->expectError(CounterMessage::TicketNotAwaiting, $this->ticketId);
        $this->expectError(CounterMessage::NotFound, 'nope');

        $this->setUp();
        $this->store->dayOpen = false;
        $this->expectError(CounterMessage::DayClosed, $this->ticketId);
        self::assertSame(TicketStatus::AwaitingPayment, $this->store->tickets[$this->ticketId]->status);
    }
}
