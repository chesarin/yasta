<?php

declare(strict_types=1);

namespace Yasta\Domain\DailyClose;

use Yasta\Domain\Money\Centavos;
use Yasta\Domain\Ticket\TicketStatus;

/**
 * collected + missing = sum of non-cancelled tickets. Cancelled tickets and payment exceptions are on neither side.
 */
final class CloseCalculator
{
    /** @param list<TicketSummary> $tickets */
    public function calculate(array $tickets): CloseFigures
    {
        $collectedCount = $missingCount = 0;
        $collected = $missing = $nonCancelled = Centavos::fromInt(0);
        /** @var array<string, array{name: string, cc: int, c: Centavos, mc: int, m: Centavos}> $byCashier */
        $byCashier = [];

        foreach ($tickets as $t) {
            if (TicketStatus::Cancelled === $t->status) {
                continue;
            }
            $nonCancelled = $nonCancelled->add($t->total);
            $row = $byCashier[$t->cashierId] ?? ['name' => $t->cashierName, 'cc' => 0, 'c' => Centavos::fromInt(0), 'mc' => 0, 'm' => Centavos::fromInt(0)];
            if (TicketStatus::Confirmed === $t->status) {
                ++$collectedCount;
                $collected = $collected->add($t->total);
                ++$row['cc'];
                $row['c'] = $row['c']->add($t->total);
            } else {
                ++$missingCount;
                $missing = $missing->add($t->total);
                ++$row['mc'];
                $row['m'] = $row['m']->add($t->total);
            }
            $byCashier[$t->cashierId] = $row;
        }

        $cashiers = [];
        foreach ($byCashier as $id => $r) {
            $cashiers[] = new CashierFigures((string) $id, $r['name'], $r['cc'], $r['c'], $r['mc'], $r['m']);
        }
        usort($cashiers, static fn(CashierFigures $a, CashierFigures $b): int => strcmp($a->cashierName, $b->cashierName));

        return new CloseFigures(
            $collectedCount,
            $collected,
            $missingCount,
            $missing,
            $missingCount,
            $missing,
            $cashiers,
            $collected->add($missing)->equals($nonCancelled),
        );
    }
}
