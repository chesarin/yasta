<?php

declare(strict_types=1);

namespace Yasta\Application;

use Yasta\Domain\Money\Centavos;

/** One paid CoDi transaction as read from Pey. `amount` is null when it was not exact centavos. */
final readonly class PaidTransaction
{
    public function __construct(
        public string $id,
        public ?Centavos $amount,
        public string $currency,
        public bool $hasFeeOrTip,
    ) {}
}
