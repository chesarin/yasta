<?php

declare(strict_types=1);

namespace Yasta\Application;

use Yasta\Application\Port\TicketStore;
use Yasta\Domain\Clock;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\Ticket\Ticket;

final readonly class CancelTicket
{
    public function __construct(private TicketStore $tickets, private Clock $clock) {}

    public function __invoke(string $ticketId): Ticket
    {
        $ticket = $this->tickets->find($ticketId) ?? throw new CounterException(CounterMessage::NotFound);
        $cancelled = $ticket->cancel($this->clock->now(), $this->tickets->isDayOpen($ticket->businessDayId));
        $this->tickets->cancel($cancelled);

        return $cancelled;
    }
}
