<?php

declare(strict_types=1);

namespace Yasta\Application\Port;

use DateTimeImmutable;
use Yasta\Application\BusinessDayInfo;
use Yasta\Application\ClosedDayRow;
use Yasta\Application\StoredClose;
use Yasta\Domain\DailyClose\CloseCalculator;
use Yasta\Domain\DailyClose\ExceptionNotice;
use Yasta\Domain\DailyClose\TicketSummary;

interface BusinessDays
{
    public function open(): BusinessDayInfo;

    public function find(string $id): ?BusinessDayInfo;

    /** @return list<TicketSummary> */
    public function ticketSummaries(string $businessDayId): array;

    /** @return list<ExceptionNotice> */
    public function exceptions(string $businessDayId): array;

    /**
     * Atomically freezes an open day and opens the next one. A day that is already closed is left alone.
     * Locks the day so no ticket can be created or confirmed on it meanwhile.
     */
    public function close(string $businessDayId, CloseCalculator $calculator, DateTimeImmutable $now): void;

    public function storedClose(string $businessDayId): ?StoredClose;

    /** @return list<ClosedDayRow> newest first */
    public function closedDays(int $limit): array;
}
