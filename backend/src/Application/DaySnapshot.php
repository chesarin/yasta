<?php

declare(strict_types=1);

namespace Yasta\Application;

use DateTimeImmutable;
use Yasta\Domain\DailyClose\CloseFigures;
use Yasta\Domain\DailyClose\ExceptionNotice;

final readonly class DaySnapshot
{
    /** @param list<ExceptionNotice> $exceptions */
    public function __construct(
        public string $businessDayId,
        public bool $closed,
        public CloseFigures $figures,
        public array $exceptions,
        public ?DateTimeImmutable $closedAt = null,
    ) {}
}
