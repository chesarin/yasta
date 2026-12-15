<?php

declare(strict_types=1);

namespace Yasta\Tests\Support;

use PDO;
use Yasta\Infrastructure\Persistence\Db;

final class Seed
{
    public const LUIS = '00000000-0000-4000-8000-0000000000a2';
    private static int $n = 0;

    /** Inserts a ticket with one line and one attempt. Returns the ticket id. */
    public static function ticket(PDO $pdo, string $dayId, string $status, int $total, string $cashier = TestDatabase::ANA): string
    {
        ++self::$n;
        $id = sprintf('cccccccc-0000-4000-8000-%012d', self::$n);
        $confirmed = 'confirmed' === $status;
        $cancelled = 'cancelled' === $status;
        Db::run($pdo, 'INSERT INTO ticket (id, shop_id, business_day_id, cashier_id, status, total_centavos, idempotency_key, confirmed_at, confirmed_transaction_id, cancelled_at) VALUES (?,?,?,?,?,?,?,?,?,?)', [
            $id, TestDatabase::SHOP, $dayId, $cashier, $status, $total, 'seed-' . $id,
            $confirmed ? '2026-11-23 20:01:00+00' : null, $confirmed ? 'seed-tx-' . $id : null, $cancelled ? '2026-11-23 20:01:00+00' : null,
        ]);
        Db::run($pdo, 'INSERT INTO ticket_line (ticket_id, product_id, product_name, unit_price_centavos, quantity, line_total_centavos) VALUES (?,?,?,?,?,?)', [$id, TestDatabase::AMERICANO, 'Americano', $total, 1, $total]);
        Db::run($pdo, 'INSERT INTO payment_attempt (ticket_id, codi_qr_id, num_ref, qr_string, amount_centavos, expires_at) VALUES (?,?,?,?,?,?)', [$id, 'seed-qr-' . $id, sprintf('%07d', self::$n), '{}', $total, '2099-01-01 00:00:00+00']);

        return $id;
    }

    public static function notice(PDO $pdo, string $dayId, string $reason, int $amount, ?string $numRef, ?string $ticketId = null): void
    {
        ++self::$n;
        Db::run($pdo, "INSERT INTO payment_notice (webhook_id, transaction_id, num_ref, amount_centavos, business_day_id, ticket_id, outcome, reason) VALUES (?,?,?,?,?,?,'exception',?)", ['seed-wh-' . self::$n, 'seed-ntx-' . self::$n, $numRef, $amount, $dayId, $ticketId, $reason]);
    }
}
