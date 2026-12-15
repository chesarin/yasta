<?php

declare(strict_types=1);

namespace Yasta\Domain\Ticket;

enum TicketStatus: string
{
    case AwaitingPayment = 'awaiting_payment';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
}
