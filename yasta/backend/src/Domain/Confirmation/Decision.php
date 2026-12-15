<?php

declare(strict_types=1);

namespace Yasta\Domain\Confirmation;

use Yasta\Domain\Money\Centavos;

final readonly class Decision
{
    public function __construct(
        public Outcome $outcome,
        public ?Reason $reason,
        public ?string $ticketId,
        public Centavos $amount,
    ) {}

    public function confirmsTicket(): bool
    {
        return Outcome::Applied === $this->outcome;
    }
}
