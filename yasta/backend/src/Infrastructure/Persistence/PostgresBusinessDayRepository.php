<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Persistence;

use DateTimeImmutable;
use PDO;
use RuntimeException;
use Yasta\Application\BusinessDayInfo;
use Yasta\Application\ClosedDayRow;
use Yasta\Application\Port\BusinessDays;
use Yasta\Application\StoredClose;
use Yasta\Domain\Confirmation\Reason;
use Yasta\Domain\DailyClose\CashierFigures;
use Yasta\Domain\DailyClose\CloseCalculator;
use Yasta\Domain\DailyClose\CloseFigures;
use Yasta\Domain\DailyClose\ExceptionNotice;
use Yasta\Domain\DailyClose\TicketSummary;
use Yasta\Domain\Money\Centavos;
use Yasta\Domain\Ticket\TicketStatus;

final readonly class PostgresBusinessDayRepository implements BusinessDays
{
    private const TIME = 'Y-m-d H:i:s.uP';

    public function __construct(private PDO $pdo) {}

    public function open(): BusinessDayInfo
    {
        $r = Db::one($this->pdo, "SELECT id FROM business_day WHERE status = 'open' ORDER BY opened_at LIMIT 1")
            ?? throw new RuntimeException('No open business day.');

        return new BusinessDayInfo($r->string('id'), true);
    }

    public function find(string $id): ?BusinessDayInfo
    {
        if (!PostgresShopRepository::isUuid($id)) {
            return null;
        }
        $r = Db::one($this->pdo, 'SELECT id, status FROM business_day WHERE id = ?', [$id]);

        return null === $r ? null : new BusinessDayInfo($r->string('id'), 'open' === $r->string('status'));
    }

    public function ticketSummaries(string $businessDayId): array
    {
        $out = [];
        foreach (Db::rows($this->pdo, 'SELECT t.status, t.total_centavos, t.cashier_id, c.name FROM ticket t JOIN cashier c ON c.id = t.cashier_id WHERE t.business_day_id = ?', [$businessDayId]) as $r) {
            $out[] = new TicketSummary(TicketStatus::from($r->string('status')), Centavos::fromInt($r->int('total_centavos')), $r->string('cashier_id'), $r->string('name'));
        }

        return $out;
    }

    public function exceptions(string $businessDayId): array
    {
        $out = [];
        foreach (Db::rows($this->pdo, "SELECT num_ref, amount_centavos, reason FROM payment_notice WHERE business_day_id = ? AND outcome = 'exception' ORDER BY received_at, id", [$businessDayId]) as $r) {
            $out[] = new ExceptionNotice($r->nullableString('num_ref'), Centavos::fromInt($r->int('amount_centavos')), Reason::from($r->string('reason')));
        }

        return $out;
    }

    public function close(string $businessDayId, CloseCalculator $calculator, DateTimeImmutable $now): void
    {
        $this->pdo->beginTransaction();
        try {
            // Tickets are created and confirmed under a shared lock on this row, so none can slip in while we freeze it.
            $day = Db::one($this->pdo, 'SELECT shop_id, status FROM business_day WHERE id = ? FOR UPDATE', [$businessDayId]);
            if (null === $day || 'open' !== $day->string('status')) {
                $this->pdo->rollBack();

                return;
            }
            $f = $calculator->calculate($this->ticketSummaries($businessDayId));
            $closeId = Db::text(
                $this->pdo,
                'INSERT INTO daily_close (business_day_id, collected_count, collected_centavos, missing_count, missing_centavos, warning_count, warning_centavos, closed_at) VALUES (?,?,?,?,?,?,?,?) RETURNING id',
                [$businessDayId, $f->collectedCount, $f->collected->value(), $f->missingCount, $f->missing->value(), $f->warningCount, $f->warning->value(), $now->format(self::TIME)]
            );
            foreach ($f->cashiers as $c) {
                Db::run(
                    $this->pdo,
                    'INSERT INTO daily_close_cashier (daily_close_id, cashier_id, cashier_name, collected_count, collected_centavos, missing_count, missing_centavos) VALUES (?,?,?,?,?,?,?)',
                    [$closeId, $c->cashierId, $c->cashierName, $c->collectedCount, $c->collected->value(), $c->missingCount, $c->missing->value()]
                );
            }
            Db::run($this->pdo, "UPDATE business_day SET status = 'closed', closed_at = ? WHERE id = ?", [$now->format(self::TIME), $businessDayId]);
            Db::run($this->pdo, "INSERT INTO business_day (shop_id, status, opened_at) VALUES (?, 'open', ?)", [$day->string('shop_id'), $now->format(self::TIME)]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function storedClose(string $businessDayId): ?StoredClose
    {
        if (!PostgresShopRepository::isUuid($businessDayId)) {
            return null;
        }
        $c = Db::one($this->pdo, 'SELECT * FROM daily_close WHERE business_day_id = ?', [$businessDayId]);
        if (null === $c) {
            return null;
        }
        $cashiers = [];
        foreach (Db::rows($this->pdo, 'SELECT * FROM daily_close_cashier WHERE daily_close_id = ? ORDER BY cashier_name', [$c->string('id')]) as $r) {
            $cashiers[] = new CashierFigures($r->string('cashier_id'), $r->string('cashier_name'), $r->int('collected_count'), Centavos::fromInt($r->int('collected_centavos')), $r->int('missing_count'), Centavos::fromInt($r->int('missing_centavos')));
        }
        $collected = Centavos::fromInt($c->int('collected_centavos'));
        $missing = Centavos::fromInt($c->int('missing_centavos'));
        $sumCollected = $sumMissing = Centavos::fromInt(0);
        foreach ($cashiers as $x) {
            $sumCollected = $sumCollected->add($x->collected);
            $sumMissing = $sumMissing->add($x->missing);
        }

        return new StoredClose($businessDayId, new CloseFigures(
            $c->int('collected_count'),
            $collected,
            $c->int('missing_count'),
            $missing,
            $c->int('warning_count'),
            Centavos::fromInt($c->int('warning_centavos')),
            $cashiers,
            $sumCollected->equals($collected) && $sumMissing->equals($missing),
        ), $c->time('closed_at'));
    }

    public function closedDays(int $limit): array
    {
        $out = [];
        foreach (Db::rows($this->pdo, 'SELECT business_day_id, collected_centavos, missing_centavos, closed_at FROM daily_close ORDER BY closed_at DESC, id LIMIT ' . $limit) as $r) {
            $out[] = new ClosedDayRow($r->string('business_day_id'), $r->time('closed_at'), Centavos::fromInt($r->int('collected_centavos')), Centavos::fromInt($r->int('missing_centavos')));
        }

        return $out;
    }
}
