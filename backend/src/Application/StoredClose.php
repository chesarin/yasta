<?php

declare(strict_types=1);

namespace Yasta\Application;

use DateTimeImmutable;
use Yasta\Domain\DailyClose\CloseFigures;

final readonly class StoredClose
{
    public function __construct(public string $businessDayId, public CloseFigures $figures, public DateTimeImmutable $closedAt) {}
}
