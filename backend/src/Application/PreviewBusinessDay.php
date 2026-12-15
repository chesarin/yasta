<?php

declare(strict_types=1);

namespace Yasta\Application;

use Yasta\Application\Port\BusinessDays;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\DailyClose\CloseCalculator;

/** Reads the open day live, and any closed day from its frozen snapshot. Never closes anything. */
final readonly class PreviewBusinessDay
{
    public function __construct(private BusinessDays $days, private CloseCalculator $calculator = new CloseCalculator()) {}

    public function open(): DaySnapshot
    {
        $day = $this->days->open();

        return new DaySnapshot(
            $day->id,
            false,
            $this->calculator->calculate($this->days->ticketSummaries($day->id)),
            $this->days->exceptions($day->id),
        );
    }

    public function stored(string $businessDayId): DaySnapshot
    {
        $stored = $this->days->storedClose($businessDayId) ?? throw new CounterException(CounterMessage::NotFound);

        return new DaySnapshot($businessDayId, true, $stored->figures, $this->days->exceptions($businessDayId), $stored->closedAt);
    }

    /** @return list<ClosedDayRow> */
    public function closedDays(int $limit): array
    {
        return $this->days->closedDays(max(1, min(90, $limit)));
    }
}
