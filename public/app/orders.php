<?php
declare(strict_types=1);

function products_active(): array
{
    $rows = q('SELECT * FROM products WHERE deleted = 0 AND active = 1 ORDER BY sort_order, id')->fetchAll();
    foreach ($rows as &$r) {
        $r['options_list'] = product_options($r);
        $r['price'] = (float)$r['price'];
    }
    return $rows;
}

function product_options(array $p): array
{
    $lines = preg_split('/\r\n|\r|\n/', (string)($p['options'] ?? '')) ?: [];
    return array_values(array_filter(array_map('trim', $lines), 'strlen'));
}

function categories_ordered(array $products): array
{
    $cats = [];
    foreach ($products as $p) { $cats[$p['category']][] = $p; }
    return $cats;
}

function order_by_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) { return null; }
    $o = q('SELECT * FROM orders WHERE token = ?', [$token])->fetch();
    return $o ?: null;
}

function order_items(int $orderId): array
{
    return q('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$orderId])->fetchAll();
}

/**
 * Aplica un pago de Mercado Pago (respuesta de /v1/payments/{id}) a su pedido.
 */
function apply_mp_payment(array $p): ?array
{
    $ref = (string)($p['external_reference'] ?? '');
    if (!ctype_digit($ref)) { return null; }
    $order = q('SELECT * FROM orders WHERE id = ?', [(int)$ref])->fetch();
    if (!$order) { return null; }

    $status = (string)($p['status'] ?? '');
    $amount = (float)($p['transaction_amount'] ?? 0);
    $currency = (string)($p['currency_id'] ?? '');
    $payId = (string)($p['id'] ?? '');

    // Un pedido ya pagado solo cambia si ese pago se reembolsa.
    if ($order['payment_status'] === 'approved' && !in_array($status, ['refunded', 'charged_back'], true)) {
        return $order;
    }

    $payStatus = $order['payment_status'];
    $orderStatus = $order['status'];

    switch ($status) {
        case 'approved':
            if ($currency === 'MXN' && $amount + 0.01 >= (float)$order['total']) {
                $payStatus = 'approved';
                if ($orderStatus === 'pendiente_pago' || $orderStatus === 'cancelado') { $orderStatus = 'pagado'; }
            } else {
                app_log("Pago $payId no cuadra con pedido {$order['id']}: $amount $currency");
            }
            break;
        case 'pending':
        case 'in_process':
        case 'authorized':
            $payStatus = 'pending';
            break;
        case 'rejected':
        case 'cancelled':
            $payStatus = 'rejected';
            break;
        case 'refunded':
        case 'charged_back':
            $payStatus = 'refunded';
            $orderStatus = 'cancelado';
            break;
    }

    $keepPayId = $payId;
    // La fecha de pago se decide aquí (no con IF(? = 'approved') en SQL: en Hostinger
    // eso truena por mezcla de collations y el pago nunca se guardaba).
    $paidAt = ($payStatus === 'approved' && empty($order['paid_at'])) ? now_str() : $order['paid_at'];

    q('UPDATE orders SET payment_status = ?, status = ?, mp_payment_id = ?, mp_status_detail = ?, paid_at = ?, updated_at = ? WHERE id = ?', [
        $payStatus, $orderStatus, $keepPayId, (string)($p['status_detail'] ?? ''),
        $paidAt, now_str(), $order['id'],
    ]);
    return q('SELECT * FROM orders WHERE id = ?', [$order['id']])->fetch() ?: null;
}
