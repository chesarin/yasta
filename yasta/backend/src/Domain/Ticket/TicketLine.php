<?php

declare(strict_types=1);

namespace Yasta\Domain\Ticket;

use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\Money\Centavos;

/** Price and name are copied at charge time and never change afterwards. */
final readonly class TicketLine
{
    private function __construct(
        public string $productId,
        public string $productName,
        public Centavos $unitPrice,
        public int $quantity,
    ) {}

    public static function create(string $productId, string $productName, Centavos $unitPrice, int $quantity): self
    {
        if ($quantity < 1) {
            throw new CounterException(CounterMessage::EmptyTicket);
        }

        return new self($productId, $productName, $unitPrice, $quantity);
    }

    public function lineTotal(): Centavos
    {
        return $this->unitPrice->times($this->quantity);
    }
}
