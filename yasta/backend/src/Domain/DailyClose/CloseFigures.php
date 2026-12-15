<?php

declare(strict_types=1);

namespace Yasta\Domain\DailyClose;

use Yasta\Domain\Money\Centavos;

/** The match for one business day: confirmed money against money still awaiting payment. */
final readonly class CloseFigures
{
    /** @param list<CashierFigures> $cashiers */
    public function __construct(
        public int $collectedCount,
        public Centavos $collected,
        public int $missingCount,
        public Centavos $missing,
        public int $warningCount,
        public Centavos $warning,
        public array $cashiers,
        public bool $balanced,
    ) {}
}
