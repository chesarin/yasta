<?php

declare(strict_types=1);

namespace Yasta\Tests\Support;

use DateTimeImmutable;
use Yasta\Application\Port\TicketStore;
use Yasta\Domain\Ticket\PaymentAttempt;
use Yasta\Domain\Ticket\Ticket;

final class InMemoryTicketStore implements TicketStore
{
    /** @var array<string, Ticket> */
    public array $tickets = [];
    /** @var array<string, list<PaymentAttempt>> */
    public array $attempts = [];

    public function findByKey(string $idempotencyKey): ?Ticket
    {
        foreach ($this->tickets as $t) {
            if ($t->idempotencyKey === $idempotencyKey) {
                return $t;
            }
        }

        return null;
    }

    public function find(string $id): ?Ticket
    {
        return $this->tickets[$id] ?? null;
    }

    public function latestAttempt(string $ticketId): ?PaymentAttempt
    {
        $list = $this->attempts[$ticketId] ?? [];

        return [] === $list ? null : $list[array_key_last($list)];
    }

    public function save(Ticket $ticket, PaymentAttempt $attempt): void
    {
        $this->tickets[$ticket->id] = $ticket;
        $this->attempts[$ticket->id][] = $attempt;
    }

    public function numRefInUse(string $numRef, DateTimeImmutable $now): bool
    {
        foreach ($this->attempts as $list) {
            foreach ($list as $a) {
                if ($a->numRef === $numRef && $a->expiresAt > $now) {
                    return true;
                }
            }
        }

        return false;
    }
}
