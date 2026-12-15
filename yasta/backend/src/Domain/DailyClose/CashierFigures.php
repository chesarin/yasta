<?php

declare(strict_types=1);

namespace Yasta\Domain\DailyClose;

use Yasta\Domain\Money\Centavos;

final readonly class CashierFigures
{
    public function __construct(
        public string $cashierId,
        public string $cashierName,
        public int $collectedCount,
        public Centavos $collected,
        public int $missingCount,
        public Centavos $missing,
    ) {}
}
