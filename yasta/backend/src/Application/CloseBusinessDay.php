<?php

declare(strict_types=1);

namespace Yasta\Application;

use Yasta\Application\Port\BusinessDays;
use Yasta\Domain\Clock;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\DailyClose\CloseCalculator;

final readonly class CloseBusinessDay
{
    public function __construct(
        private BusinessDays $days,
        private PreviewBusinessDay $preview,
        private Clock $clock,
        private CloseCalculator $calculator = new CloseCalculator(),
    ) {}

    /** Closing the same id again returns the stored snapshot and never closes the day that just opened. */
    public function __invoke(string $businessDayId): DaySnapshot
    {
        $day = $this->days->find($businessDayId) ?? throw new CounterException(CounterMessage::NotFound);
        if ($day->isOpen) {
            $this->days->close($businessDayId, $this->calculator, $this->clock->now());
        }

        try {
            return $this->preview->stored($businessDayId);
        } catch (CounterException) {
            throw new CounterException(CounterMessage::DayNotOpen);
        }
    }
}
