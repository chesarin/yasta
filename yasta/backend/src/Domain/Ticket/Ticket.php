<?php

declare(strict_types=1);

namespace Yasta\Domain\Ticket;

use DateTimeImmutable;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\Money\Centavos;

final readonly class Ticket
{
    /** @param list<TicketLine> $lines */
    public function __construct(
        public string $id,
        public string $shopId,
        public string $businessDayId,
        public string $cashierId,
        public string $cashierName,
        public TicketStatus $status,
        public array $lines,
        public Centavos $total,
        public string $idempotencyKey,
        public DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $confirmedAt = null,
        public ?DateTimeImmutable $cancelledAt = null,
        public ?string $confirmedTransactionId = null,
    ) {}

    /** @param list<TicketLine> $lines */
    public static function draft(
        string $id,
        string $shopId,
        string $businessDayId,
        string $cashierId,
        string $cashierName,
        string $idempotencyKey,
        array $lines,
        DateTimeImmutable $now,
    ): self {
        $total = Centavos::fromInt(0);
        foreach ($lines as $line) {
            $total = $total->add($line->lineTotal());
        }
        if ([] === $lines || 0 === $total->value()) {
            throw new CounterException(CounterMessage::EmptyTicket);
        }

        return new self($id, $shopId, $businessDayId, $cashierId, $cashierName, TicketStatus::AwaitingPayment, $lines, $total, $idempotencyKey, $now);
    }

    /** Lines are locked at creation. */
    public function withLines(mixed $lines): never
    {
        throw new CounterException(CounterMessage::TicketNotAwaiting);
    }

    public function confirm(string $transactionId, DateTimeImmutable $at, bool $dayOpen): self
    {
        $this->requireAwaiting($dayOpen);

        return $this->with(TicketStatus::Confirmed, confirmedAt: $at, confirmedTransactionId: $transactionId);
    }

    public function cancel(DateTimeImmutable $at, bool $dayOpen): self
    {
        if (TicketStatus::Confirmed === $this->status) {
            throw new CounterException(CounterMessage::TicketAlreadyConfirmed);
        }
        $this->requireAwaiting($dayOpen);

        return $this->with(TicketStatus::Cancelled, cancelledAt: $at);
    }

    /** @param array<string, int> $quantitiesByProduct */
    public function sameRequest(string $cashierId, array $quantitiesByProduct): bool
    {
        if ($cashierId !== $this->cashierId) {
            return false;
        }
        $mine = [];
        foreach ($this->lines as $line) {
            $mine[$line->productId] = $line->quantity;
        }
        ksort($mine);
        ksort($quantitiesByProduct);

        return $mine === $quantitiesByProduct;
    }

    private function requireAwaiting(bool $dayOpen): void
    {
        if (TicketStatus::AwaitingPayment !== $this->status) {
            throw new CounterException(CounterMessage::TicketNotAwaiting);
        }
        if (!$dayOpen) {
            throw new CounterException(CounterMessage::DayClosed);
        }
    }

    private function with(TicketStatus $status, ?DateTimeImmutable $confirmedAt = null, ?DateTimeImmutable $cancelledAt = null, ?string $confirmedTransactionId = null): self
    {
        return new self(
            $this->id,
            $this->shopId,
            $this->businessDayId,
            $this->cashierId,
            $this->cashierName,
            $status,
            $this->lines,
            $this->total,
            $this->idempotencyKey,
            $this->createdAt,
            $confirmedAt,
            $cancelledAt,
            $confirmedTransactionId,
        );
    }
}
