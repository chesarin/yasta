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
}
