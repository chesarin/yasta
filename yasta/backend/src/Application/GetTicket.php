<?php

declare(strict_types=1);

namespace Yasta\Application;

use Yasta\Application\Port\TicketStore;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\Ticket\TicketStatus;

final readonly class GetTicket
{
    public function __construct(private TicketStore $tickets) {}

    public function __invoke(string $id): CreatedTicket
    {
        $ticket = $this->tickets->find($id) ?? throw new CounterException(CounterMessage::NotFound);
        $attempt = $this->tickets->latestAttempt($id) ?? throw new CounterException(CounterMessage::Internal);

        return new CreatedTicket($ticket, $attempt, TicketStatus::AwaitingPayment !== $ticket->status);
    }
}
