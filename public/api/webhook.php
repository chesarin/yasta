<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

// Webhook de pey (payment_link.status_updated), firmado con Standard Webhooks.
// Nunca se marca un pedido como pagado con lo que dice el aviso: siempre se consulta el link a la API de pey.
$raw = file_get_contents('php://input') ?: '';
$body = json_decode($raw, true) ?: [];
$type = (string)($body['type'] ?? '');
$linkId = (string)($body['paymentLinkId'] ?? '');

if ($type !== 'payment_link.status_updated' || $linkId === '') {
    http_response_code(200);
    echo 'ignored';
    exit;
}

if (!pey_valid_signature($raw)) {
    app_log("Webhook pey sin firma válida para el link $linkId (se verifica directo con la API)");
}

$order = q('SELECT * FROM orders WHERE mp_preference_id = ?', [$linkId])->fetch();
if (!$order) {
    http_response_code(200);
    echo 'unknown link';
    exit;
}

$link = pey_get_link($linkId);
if ($link === null) {
    http_response_code(500); // pey reintentará
    echo 'retry';
    exit;
}
$payment = pey_link_to_payment($order, $link);
$updated = $payment ? apply_mp_payment($payment) : null;
app_log("Webhook pey link=$linkId status=" . ($link['status'] ?? '?') . ' pedido=' . ($updated['id'] ?? $order['id']));
http_response_code(200);
echo 'ok';
