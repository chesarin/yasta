<?php

declare(strict_types=1);

namespace Yasta\Domain\DailyClose;

use Yasta\Domain\Money\Centavos;
use Yasta\Domain\Ticket\TicketStatus;

/** The few ticket facts the close needs. */
final readonly class TicketSummary
{
    public function __construct(
        public TicketStatus $status,
        public Centavos $total,
        public string $cashierId,
        public string $cashierName,
    ) {}
}
