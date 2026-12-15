<?php

declare(strict_types=1);

namespace Yasta\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yasta\Domain\DailyClose\CloseCalculator;
use Yasta\Domain\DailyClose\TicketSummary;
use Yasta\Domain\Money\Centavos;
use Yasta\Domain\Ticket\TicketStatus;

final class CloseCalculatorTest extends TestCase
{
    private function t(TicketStatus $status, int $total, string $cashier = 'ana', ?string $name = null): TicketSummary
    {
        return new TicketSummary($status, Centavos::fromInt($total), $cashier, $name ?? ucfirst($cashier));
    }

    public function testCollectedPlusMissingEqualsNonCancelled(): void
    {
        $f = new CloseCalculator()->calculate([
            $this->t(TicketStatus::Confirmed, 4500),
            $this->t(TicketStatus::Confirmed, 9000),
            $this->t(TicketStatus::AwaitingPayment, 2500),
            $this->t(TicketStatus::Cancelled, 7777),
        ]);

        self::assertSame(2, $f->collectedCount);
        self::assertSame(13500, $f->collected->value());
        self::assertSame(1, $f->missingCount);
        self::assertSame(2500, $f->missing->value());
        self::assertSame(1, $f->warningCount);
        self::assertSame(2500, $f->warning->value());
        self::assertTrue($f->balanced);
    }

    public function testEmptyDayIsAllZeros(): void
    {
        $f = new CloseCalculator()->calculate([]);
        self::assertSame(0, $f->collectedCount + $f->missingCount + $f->collected->value() + $f->missing->value());
        self::assertSame([], $f->cashiers);
        self::assertTrue($f->balanced);
    }

    public function testCashierSumsMatchTheShopAndOnlyCancelledCashiersAreOmitted(): void
    {
        $f = new CloseCalculator()->calculate([
            $this->t(TicketStatus::Confirmed, 100, 'luis'),
            $this->t(TicketStatus::AwaitingPayment, 300, 'luis'),
            $this->t(TicketStatus::Confirmed, 200, 'ana'),
            $this->t(TicketStatus::Cancelled, 999, 'eva'),
        ]);

        self::assertSame(['Ana', 'Luis'], array_map(static fn($c) => $c->cashierName, $f->cashiers));
        $collected = $missing = $collectedCount = $missingCount = 0;
        foreach ($f->cashiers as $c) {
            $collected += $c->collected->value();
            $missing += $c->missing->value();
            $collectedCount += $c->collectedCount;
            $missingCount += $c->missingCount;
        }
        self::assertSame($f->collected->value(), $collected);
        self::assertSame($f->missing->value(), $missing);
        self::assertSame($f->collectedCount, $collectedCount);
        self::assertSame($f->missingCount, $missingCount);
    }
}
