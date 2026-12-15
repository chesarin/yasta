<?php

declare(strict_types=1);

namespace Yasta\Tests\Support;

use DateTimeImmutable;
use Yasta\Domain\Clock;

final class FakeClock implements Clock
{
    public function __construct(public DateTimeImmutable $now = new DateTimeImmutable('2026-11-23T20:00:00Z')) {}

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
