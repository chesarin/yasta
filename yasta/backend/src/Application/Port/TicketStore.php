<?php

declare(strict_types=1);

namespace Yasta\Application\Port;

use DateTimeImmutable;
use Yasta\Application\DuplicateIdempotencyKey;
use Yasta\Domain\Ticket\PaymentAttempt;
use Yasta\Domain\Ticket\Ticket;

interface TicketStore
{
    public function findByKey(string $idempotencyKey): ?Ticket;

    public function find(string $id): ?Ticket;

    public function latestAttempt(string $ticketId): ?PaymentAttempt;

    /** @throws DuplicateIdempotencyKey when another ticket already has this key */
    public function save(Ticket $ticket, PaymentAttempt $attempt): void;

    /** True when an unexpired attempt already uses this numRef. */
    public function numRefInUse(string $numRef, DateTimeImmutable $now): bool;

    public function isDayOpen(string $businessDayId): bool;

    /**
     * Persists a cancellation only if the ticket is still awaiting payment on an open day.
     *
     * @throws \Yasta\Domain\CounterException when it was confirmed, cancelled, or its day closed meanwhile
     */
    public function cancel(Ticket $cancelled): void;

    /**
     * Stores a replacement QR for an awaiting ticket on an open day.
     *
     * @throws DuplicateIdempotencyKey
     * @throws \Yasta\Domain\CounterException when the ticket is no longer awaiting or its day closed
     */
    public function addAttempt(PaymentAttempt $attempt, string $idempotencyKey): void;

    public function findAttemptByKey(string $ticketId, string $idempotencyKey): ?PaymentAttempt;

    /** @return list<PaymentAttempt> oldest first */
    public function attempts(string $ticketId): array;
}
