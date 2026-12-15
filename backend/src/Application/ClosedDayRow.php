<?php

declare(strict_types=1);

namespace Yasta\Application;

use DateTimeImmutable;
use Yasta\Domain\Money\Centavos;

final readonly class ClosedDayRow
{
    public function __construct(public string $businessDayId, public DateTimeImmutable $closedAt, public Centavos $collected, public Centavos $missing) {}
}
