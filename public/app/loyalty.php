<?php
declare(strict_types=1);

// Descuento web, tarjeta de cliente frecuente y puntos del minijuego.

function web_discount_pct(): float
{
    return max(0.0, min(90.0, (float)(settings()['web_discount_pct'] ?? 0)));
}

/** Precio con el descuento de la tienda en línea. */
function web_price($price): float
{
    return round((float)$price * (1 - web_discount_pct() / 100), 2);
}

/** Pedidos de un cliente: por su cuenta de Google o por su correo verificado. */
function customer_orders_where(array $me): array
{
    return ['(google_sub = ? OR customer_email = ?)', [$me['sub'], $me['email']]];
}

/** Cuántos pedidos ya usaron un premio (cuenta los pagados, en pago o recién creados). */
function rewards_used(array $me, string $column): int
{
    [$w, $p] = customer_orders_where($me);
    return (int)q(
        "SELECT COUNT(*) FROM orders WHERE $w AND `$column` = 1 AND status <> 'cancelado'
           AND (payment_status IN ('approved', 'pending') OR created_at >= ?)",
        [...$p, date('Y-m-d H:i:s', time() - 30 * 60)]
    )->fetchColumn();
}

function loyalty_status(array $me): array
{
    $every = max(1, (int)(settings()['loyalty_every'] ?? 5));
    [$w, $p] = customer_orders_where($me);
    $paid = (int)q("SELECT COUNT(*) FROM orders WHERE $w AND payment_status = 'approved' AND status <> 'cancelado'", $p)->fetchColumn();
    $earned = intdiv($paid, $every);
    $used = rewards_used($me, 'reward_cookie');
    return [
        'every' => $every,
        'paid' => $paid,
        'progress' => $paid % $every,
        'left' => $every - ($paid % $every),
        'earned' => $earned,
        'available' => max(0, $earned - $used),
    ];
}

/**
 * Fecha de la última compra PAGADA (o con pago en proceso, p. ej. OXXO). Los puntos del juego se reinician desde ahí.
 * Un carrito que se abandonó sin pagar NO reinicia los puntos.
 */
function last_purchase_at(array $me): ?string
{
    [$w, $p] = customer_orders_where($me);
    $at = q(
        "SELECT MAX(created_at) FROM orders WHERE $w AND status <> 'cancelado' AND payment_status IN ('approved', 'pending')",
        $p
    )->fetchColumn();
    return $at ?: null;
}

/**
 * Puntos del juego: cuentan solo desde la última compra. Al juntar la meta se gana UNA galletita de 10 g
 * para la siguiente compra; con cada compra el contador vuelve a cero.
 */
function game_status(array $me): array
{
    $goal = max(1, (int)(settings()['game_points_reward'] ?? 1000));
    $since = last_purchase_at($me) ?? '2000-01-01 00:00:00';
    $points = (int)q('SELECT COALESCE(SUM(score), 0) FROM game_scores WHERE google_sub = ? AND created_at > ?', [$me['sub'], $since])->fetchColumn();
    // Si acaba de abrir un pago usando la galletita (aún sin pagar), no se puede usar dos veces a la vez
    [$w, $p] = customer_orders_where($me);
    $inUse = (int)q(
        "SELECT COUNT(*) FROM orders WHERE $w AND reward_mini = 1 AND status <> 'cancelado' AND payment_status IN ('none', 'rejected') AND created_at > ? AND created_at >= ?",
        [...$p, $since, date('Y-m-d H:i:s', time() - 30 * 60)]
    )->fetchColumn();
    $won = $points >= $goal;
    return [
        'goal' => $goal,
        'points' => $points,
        'progress' => min($points, $goal),
        'earned' => $won ? 1 : 0,
        'available' => ($won && !$inUse) ? 1 : 0,
        'games_today' => (int)q('SELECT COUNT(*) FROM game_scores WHERE google_sub = ? AND created_at >= ?', [$me['sub'], date('Y-m-d 00:00:00')])->fetchColumn(),
    ];
}

/** Producto que se regala con la tarjeta de cliente frecuente (la galleta estilo New York). */
function loyalty_product(): ?array
{
    $p = q("SELECT * FROM products WHERE deleted = 0 AND name LIKE 'Galleta Estilo New York%' ORDER BY active DESC, id LIMIT 1")->fetch();
    return $p ?: null;
}
