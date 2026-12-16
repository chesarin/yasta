<?php
declare(strict_types=1);

/**
 * Cobro con CoDi usando el API de pey (https://docs.pey.mx).
 * Flujo: crear un "link de pago" por pedido (POST /payment-link/create) → el cliente paga con CoDi desde su banco
 * → pey avisa por webhook y/o al volver a pedido.php consultamos GET /payment-link/{id} (fuente de verdad).
 * La llave del API vive solo en el servidor (config.php, fuera de public_html).
 */

const PEY_API = 'https://api.pey.mx';

function pey_headers(array $extra = []): array
{
    $key = (string)(cfg('pey')['api_key'] ?? '');
    return array_merge(['Authorization: Bearer ' . $key, 'Accept: application/json'], $extra);
}

/** URL pública https para los retornos de pey (pey exige HTTPS; en local se usa el dominio publicado). */
function pey_return_base(): string
{
    $base = (string)cfg('base_url');
    if (preg_match('#^https://#', $base)) { return rtrim($base, '/'); }
    return rtrim((string)(cfg('pey')['public_base_url'] ?? 'https://logicacafe.liminalcoded.com'), '/');
}

/**
 * Monto que realmente se cobra en pey. En el hackatón todos los pagos CoDi de prueba son de $0.01:
 * con 'codi_test_amount' en config.php se cobra ese monto, pero el pedido/cuenta conserva su total real.
 * Sin esa clave (producción) se cobra el total.
 */
function codi_qr_ttl(): int
{
    return max(360, (int)cfg('codi_qr_ttl', 3600)); // 1 hora por defecto
}

function codi_charge(float $total): float
{
    $t = cfg('codi_test_amount');
    return ($t !== null && (float)$t > 0) ? round((float)$t, 2) : round($total, 2);
}

/** Crea el link de pago CoDi de un pedido. Devuelve ['id' => ULID, 'init_point' => url]. */
function mp_create_preference(array $order, array $items): array
{
    if ((float)$order['total'] <= 0) { throw new RuntimeException('El total del pedido es 0.'); }
    $amount = codi_charge((float)$order['total']);
    $status = pey_return_base() . '/pedido.php?t=' . $order['token'];
    $body = [
        'amount' => $amount,
        'successUrl' => $status . '&pey=ok',
        'backUrl' => $status . '&pey=back',
        'hasTip' => false,
        'clientReferenceId' => 'LC-' . $order['id'],
        'metadata' => [
            'order_code' => order_code((int)$order['id']),
            'order_id' => (string)$order['id'],
            'store' => 'logica-cafe',
        ],
    ];
    $res = http_json('POST', PEY_API . '/payment-link/create', pey_headers(['Content-Type: application/json']), $body);
    if ($res['code'] < 200 || $res['code'] >= 300 || empty($res['data']['id']) || empty($res['data']['url'])) {
        app_log('pey link falló (' . $res['code'] . '): ' . substr((string)$res['raw'], 0, 800) . ' ' . $res['error']);
        throw new RuntimeException('No se pudo iniciar el pago con CoDi.');
    }
    return ['id' => (string)$res['data']['id'], 'init_point' => (string)$res['data']['url']];
}

/** Consulta un link de pago en pey. */
function pey_get_link(string $linkId): ?array
{
    if (!preg_match('/^[0-9A-Za-z]{10,40}$/', $linkId)) { return null; }
    $res = http_json('GET', PEY_API . '/payment-link/' . $linkId, pey_headers());
    if ($res['code'] !== 200 || !is_array($res['data'])) {
        app_log("pey get link $linkId falló ({$res['code']}): " . substr((string)$res['raw'], 0, 500));
        return null;
    }
    return $res['data'];
}

/** Traduce el estado del link de pey a la estructura que entiende apply_mp_payment(). */
function pey_link_to_payment(array $order, array $link): ?array
{
    $st = strtoupper((string)($link['status'] ?? ''));
    $map = ['PAID' => 'approved', 'PARTIAL' => 'pending', 'PROCESSING' => 'in_process'];
    if (!isset($map[$st])) { return null; } // PENDING: aún no se paga
    $paid = 0.0;
    $firstTx = '';
    $method = '';
    foreach ((array)($link['transactions'] ?? []) as $tx) {
        $paid += (float)($tx['amountBreakdown']['base'] ?? $tx['amount'] ?? 0);
        $firstTx = $firstTx ?: (string)($tx['transactionId'] ?? '');
        $method = $method ?: (string)($tx['paymentMethod'] ?? '');
    }
    return [
        'external_reference' => (string)$order['id'],
        'status' => $map[$st],
        // En modo de pruebas ($0.01) un pago completo equivale al total del pedido.
        'transaction_amount' => ($paid > 0 && $paid + 0.005 >= codi_charge((float)$order['total'])) ? max($paid, (float)$order['total']) : $paid,
        'currency_id' => 'MXN',
        'id' => $firstTx ?: (string)($link['id'] ?? ''),
        'status_detail' => $method,
    ];
}

/** Revisa en pey el estado del pedido (respaldo si el webhook no ha llegado). */
function mp_search_payments_for_order(int $orderId): array
{
    $order = q('SELECT * FROM orders WHERE id = ?', [$orderId])->fetch();
    if (!$order || empty($order['mp_preference_id'])) { return []; }
    $link = pey_get_link((string)$order['mp_preference_id']);
    $p = $link ? pey_link_to_payment($order, $link) : null;
    return $p ? [$p] : [];
}

/** Verifica la firma Standard Webhooks (header webhook-id / webhook-timestamp / webhook-signature). */
function pey_valid_signature(string $rawBody): bool
{
    $secret = (string)(cfg('pey')['webhook_secret'] ?? '');
    if ($secret === '') { return false; }
    $id = $_SERVER['HTTP_WEBHOOK_ID'] ?? '';
    $ts = $_SERVER['HTTP_WEBHOOK_TIMESTAMP'] ?? '';
    $sigs = $_SERVER['HTTP_WEBHOOK_SIGNATURE'] ?? '';
    if ($id === '' || $ts === '' || $sigs === '' || abs(time() - (int)$ts) > 600) { return false; }
    $key = base64_decode(preg_replace('/^whsec_/', '', $secret), true);
    if ($key === false) { return false; }
    $calc = base64_encode(hash_hmac('sha256', "$id.$ts.$rawBody", $key, true));
    foreach (preg_split('/\s+/', trim($sigs)) ?: [] as $part) {
        [$ver, $sig] = array_pad(explode(',', $part, 2), 2, '');
        if ($ver === 'v1' && hash_equals($calc, $sig)) { return true; }
    }
    return false;
}


/** Crea un QR CoDi (formato Banxico) por un monto exacto. Devuelve ['id' => codiQrId, 'qr' => qrString]. */
function pey_create_codi_qr(float $amount, string $concept, string $numRef, array $metadata = []): array
{
    $body = [
        'amount' => round($amount, 2),
        'concept' => mb_substr($concept, 0, 40),
        'expiration' => codi_qr_ttl(), // segundos de vigencia (pey acepta 0 o >= 360)
        'numRef' => $numRef,          // 1 a 7 dígitos
        'generateImage' => false,     // el QR se dibuja en el navegador a partir de qrString
        'metadata' => $metadata,
    ];
    $res = http_json('POST', PEY_API . '/codi/qr', pey_headers(['Content-Type: application/json']), $body);
    if ($res['code'] < 200 || $res['code'] >= 300 || empty($res['data']['id']) || empty($res['data']['qrString'])) {
        app_log('pey codi/qr falló (' . $res['code'] . '): ' . substr((string)$res['raw'], 0, 500) . ' ' . $res['error']);
        throw new RuntimeException('No se pudo crear el QR CoDi. Inténtalo de nuevo.');
    }
    return ['id' => (string)$res['data']['id'], 'qr' => (string)$res['data']['qrString']];
}

/** Pagos CoDi de un QR. null si pey no responde; ['paid' => pesos pagados, 'tx' => transactionId]. */
function pey_codi_qr_paid(string $qrId): ?array
{
    if (!preg_match('/^[0-9A-Za-z]{4,40}$/', $qrId)) { return null; }
    $res = http_json('GET', PEY_API . '/transaction/codi/qr/' . $qrId, pey_headers());
    if ($res['code'] !== 200 || !is_array($res['data'])) {
        app_log("pey consulta QR $qrId falló ({$res['code']}): " . substr((string)$res['raw'], 0, 300));
        return null;
    }
    $paid = 0.0;
    $tx = '';
    foreach ((array)($res['data']['items'] ?? []) as $it) {
        if (strtoupper((string)($it['status'] ?? '')) !== 'PAID') { continue; }
        if (isset($it['paymentMethod']) && strtoupper((string)$it['paymentMethod']) !== 'CODI') { continue; }
        if (isset($it['currency']) && strtoupper((string)$it['currency']) !== 'MXN') { continue; }
        $bd = (array)($it['amountBreakdown'] ?? []);
        if ((float)($bd['fee'] ?? 0) > 0 || (float)($bd['tip'] ?? 0) > 0) { continue; } // no cuadra con la cuenta
        $paid += (float)($bd['base'] ?? $it['amount'] ?? 0);
        $tx = $tx ?: (string)($it['id'] ?? $it['transactionId'] ?? '');
    }
    return ['paid' => round($paid, 2), 'tx' => $tx];
}

/** QR CoDi del pedido en línea; reutiliza el vigente (no vencido) para no cobrar dos veces el mismo pedido. */
function order_codi_qr(array $order, bool $renew = false): array
{
    if (!$renew && !empty($order['codi_qr_id']) && !empty($order['codi_qr_string']) && !empty($order['codi_expires_at'])
        && strtotime((string)$order['codi_expires_at']) > time() + 15) {
        return ['id' => $order['codi_qr_id'], 'qr' => $order['codi_qr_string'], 'expires_at' => $order['codi_expires_at']];
    }
    $qr = pey_create_codi_qr(codi_charge((float)$order['total']), 'Lógica Café pedido ' . order_code((int)$order['id']), str_pad((string)$order['id'], 7, '0', STR_PAD_LEFT), ['order_id' => (string)$order['id'], 'store' => 'logica-cafe']);
    $exp = date('Y-m-d H:i:s', time() + codi_qr_ttl());
    q('UPDATE orders SET codi_qr_id = ?, codi_qr_string = ?, codi_expires_at = ?, updated_at = ? WHERE id = ?', [$qr['id'], $qr['qr'], $exp, now_str(), $order['id']]);
    return ['id' => $qr['id'], 'qr' => $qr['qr'], 'expires_at' => $exp];
}

/** Consulta a pey si el QR del pedido ya se pagó y, si es así, marca el pedido como pagado. Devuelve el pedido actualizado. */
function order_codi_check(array $order): array
{
    if ($order['payment_status'] === 'approved' || empty($order['codi_qr_id'])) { return $order; }
    $r = pey_codi_qr_paid((string)$order['codi_qr_id']);
    if ($r && $r['paid'] > 0) {
        $enough = $r['paid'] + 0.005 >= codi_charge((float)$order['total']);
        $updated = apply_mp_payment([
            'external_reference' => (string)$order['id'], 'status' => 'approved',
            'transaction_amount' => $enough ? max($r['paid'], (float)$order['total']) : $r['paid'],
            'currency_id' => 'MXN', 'id' => $r['tx'] ?: (string)$order['codi_qr_id'], 'status_detail' => 'codi',
        ]);
        return $updated ?? $order;
    }
    return $order;
}
