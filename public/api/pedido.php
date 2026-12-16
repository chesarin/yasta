<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

// Estado del pago por QR CoDi de un pedido en línea (lo consulta la página del pedido cada pocos segundos).
$order = order_by_token((string)($_GET['t'] ?? ''));
if (!$order) { json_out(['error' => 'Pedido no encontrado.'], 404); }
$a = (string)($_GET['a'] ?? 'status');

if ($a === 'renew') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_out(['error' => 'Método no permitido.'], 405); }
    if ($order['payment_status'] === 'approved' || $order['status'] === 'cancelado') { json_out(['error' => 'Este pedido ya no necesita pago.'], 409); }
    $order = order_codi_check($order);
    if ($order['payment_status'] === 'approved') { json_out(['paid' => true]); }
    // Solo se crea un QR nuevo si el anterior ya venció (si sigue vigente se reutiliza).
    try {
        $qr = order_codi_qr($order);
    } catch (RuntimeException $e) {
        json_out(['error' => $e->getMessage()], 502);
    }
    json_out(['paid' => false, 'qr' => $qr['qr'], 'expires_at' => $qr['expires_at']]);
}

$order = order_codi_check($order);
$paid = $order['payment_status'] === 'approved';
json_out(['paid' => $paid, 'expired' => !$paid && (empty($order['codi_expires_at']) || strtotime((string)$order['codi_expires_at']) <= time())]);
