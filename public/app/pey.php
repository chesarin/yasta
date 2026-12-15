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

/** Crea el link de pago CoDi de un pedido. Devuelve ['id' => ULID, 'init_point' => url]. */
function mp_create_preference(array $order, array $items): array
{
    $amount = round((float)$order['total'], 2);
    if ($amount <= 0) { throw new RuntimeException('El total del pedido es 0.'); }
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
        'transaction_amount' => $paid,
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
