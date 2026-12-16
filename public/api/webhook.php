<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

// Webhook de pey (payment_link.status_updated), firmado con Standard Webhooks.
// Nunca se marca un pedido como pagado con lo que dice el aviso: siempre se consulta el link a la API de pey.
$raw = file_get_contents('php://input') ?: '';
$body = json_decode($raw, true) ?: [];
$type = (string)($body['type'] ?? '');
$linkId = (string)($body['paymentLinkId'] ?? '');

// Pago de un QR CoDi (cuentas de mesa): se identifica por codiQrId y se confirma consultando a pey.
if ($type === 'codi.qr.payment_received') {
    $qrId = (string)($body['codiQrId'] ?? '');
    $bill = $qrId !== '' ? q('SELECT * FROM bills WHERE codi_qr_id = ?', [$qrId])->fetch() : false;
    if ($bill) {
        $st = bill_codi_check($bill);
        app_log("Webhook pey QR=$qrId cuenta=" . $bill['id'] . " status=$st");
    }
    $ord = (!$bill && $qrId !== '') ? q('SELECT * FROM orders WHERE codi_qr_id = ?', [$qrId])->fetch() : false;
    if ($ord) {
        $ord = order_codi_check($ord);
        app_log("Webhook pey QR=$qrId pedido=" . $ord['id'] . ' pago=' . $ord['payment_status']);
    }
    http_response_code(200);
    echo ($bill || $ord) ? 'ok' : 'unknown qr';
    exit;
}

if ($type !== 'payment_link.status_updated' || $linkId === '') {
    http_response_code(200);
    echo 'ignored';
    exit;
}

if (!pey_valid_signature($raw)) {
    app_log("Webhook pey sin firma válida para el link $linkId (se verifica directo con la API)");
}

// ¿Es el cobro de la cuenta de una mesa (modo restaurante)?
$bill = q('SELECT * FROM bills WHERE pey_link_id = ?', [$linkId])->fetch();
if ($bill) {
    $st = bill_codi_check($bill);
    app_log("Webhook pey link=$linkId cuenta=" . $bill['id'] . " status=$st");
    http_response_code(200);
    echo 'ok';
    exit;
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
