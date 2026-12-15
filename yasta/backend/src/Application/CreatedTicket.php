<?php

declare(strict_types=1);

namespace Yasta\Application;

use Yasta\Domain\Ticket\PaymentAttempt;
use Yasta\Domain\Ticket\Ticket;

final readonly class CreatedTicket
{
    public function __construct(public Ticket $ticket, public PaymentAttempt $payment, public bool $replayed = false) {}
}
