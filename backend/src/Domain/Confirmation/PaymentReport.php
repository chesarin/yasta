<?php

declare(strict_types=1);

namespace Yasta\Domain\Confirmation;

use DateTimeImmutable;
use Yasta\Domain\Money\Centavos;

/** A verified payment report with payer bank details already discarded. `amount` is null when the raw token was not exact centavos. */
final readonly class PaymentReport
{
    public function __construct(
        public ?string $webhookId,
        public string $transactionId,
        public ?string $codiQrId,
        public ?string $numRef,
        public ?Centavos $amount,
        public ?string $metadataTicketId,
        public DateTimeImmutable $receivedAt,
        public bool $hasFeeOrTip = false,
    ) {}
}
