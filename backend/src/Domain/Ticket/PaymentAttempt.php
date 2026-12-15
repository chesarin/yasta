<?php

declare(strict_types=1);

namespace Yasta\Domain\Ticket;

use DateTimeImmutable;
use InvalidArgumentException;
use Yasta\Domain\Money\Centavos;

final readonly class PaymentAttempt
{
    public const LIFETIME_SECONDS = 600;

    public function __construct(
        public string $id,
        public string $ticketId,
        public string $codiQrId,
        public string $numRef,
        public string $qrString,
        public Centavos $amount,
        public DateTimeImmutable $expiresAt,
        public DateTimeImmutable $createdAt,
    ) {}

    public static function issue(string $id, string $ticketId, QrCode $qr, string $numRef, Centavos $amount, DateTimeImmutable $now): self
    {
        if (1 !== preg_match('/^[0-9]{1,7}$/', $numRef)) {
            throw new InvalidArgumentException('numRef must be 1 to 7 digits.');
        }
        if (0 === $amount->value()) {
            throw new InvalidArgumentException('A payment attempt needs a positive amount.');
        }

        return new self($id, $ticketId, $qr->id, $numRef, $qr->qrString, $amount, $now->modify('+' . self::LIFETIME_SECONDS . ' seconds'), $now);
    }

    public function isExpired(DateTimeImmutable $now): bool
    {
        return $now >= $this->expiresAt;
    }
}
