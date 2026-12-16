<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

// API pública del QR de mesa: el cliente identifica su mesa con el token secreto del QR.
header('Cache-Control: no-store');
$mesa = table_by_token((string)($_GET['t'] ?? ''));
if (!$mesa) { json_out(['error' => 'Este código QR ya no es válido. Pide ayuda a tu mesero.'], 404); }
$tid = (int)$mesa['id'];
$in = $_SERVER['REQUEST_METHOD'] === 'POST' ? (json_decode(file_get_contents('php://input') ?: '', true) ?: []) : [];
$a = (string)($_GET['a'] ?? 'status');

switch ($a) {
    case 'status':
        $b = open_bill($tid, false);
        if ($b && (!empty($b['pey_link_id']) || !empty($b['codi_qr_id']))) { bill_codi_check($b); $b = open_bill($tid, false); }
        $paid = false;
        if (!$b) { // ¿se acaba de pagar la cuenta de esta mesa?
            $paid = (bool)q("SELECT 1 FROM bills WHERE table_id = ? AND status = 'pagada' AND paid_at > ?", [$tid, date('Y-m-d H:i:s', time() - 1800)])->fetchColumn();
        }
        $cs = [];
        if ($b) {
            $rows = q("SELECT * FROM comandas WHERE bill_id = ? AND status <> 'cancelada' ORDER BY id", [$b['id']])->fetchAll();
            $items = comanda_items_of(array_map(fn($r) => (int)$r['id'], $rows));
            foreach ($rows as $r) {
                $cs[] = ['id' => (int)$r['id'], 'status' => $r['status'], 'label' => COMANDA_LABEL[$r['status']] ?? $r['status'],
                    'items' => array_map(fn($i) => $i['qty'] . '× ' . $i['name'], $items[(int)$r['id']] ?? [])];
            }
        }
        json_out(['table' => $mesa['label'], 'total' => $b ? (float)$b['total'] : 0.0, 'total_display' => money($b ? (float)$b['total'] : 0), 'comandas' => $cs, 'asked' => $b && $b['requested_at'] ? true : false, 'paid' => $paid]);

    case 'order':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_out(['error' => 'Método no permitido'], 405); }
        if (!empty($in['website'])) { json_out(['error' => 'Solicitud inválida.'], 400); }
        // Límite sencillo contra abuso: máx. 4 comandas por minuto y 40 abiertas por mesa
        $recent = (int)q("SELECT COUNT(*) FROM comandas WHERE table_id = ? AND source = 'qr' AND created_at > ?", [$tid, date('Y-m-d H:i:s', time() - 60)])->fetchColumn();
        $b = open_bill($tid, false);
        $open = $b ? (int)q("SELECT COUNT(*) FROM comandas WHERE bill_id = ?", [$b['id']])->fetchColumn() : 0;
        if ($recent >= 4 || $open >= 40) { json_out(['error' => 'Espera un momento antes de enviar otro pedido o llama a tu mesero.'], 429); }
        try {
            $r = create_comanda($tid, (array)($in['items'] ?? []), (string)($in['notes'] ?? ''), 'qr', null);
        } catch (RuntimeException $e) {
            json_out(['error' => $e->getMessage()], 422);
        }
        json_out(['ok' => true] + $r);

    case 'ask_bill':
        $b = open_bill($tid, false);
        if (!$b || (float)$b['total'] <= 0) { json_out(['error' => 'Aún no hay consumo en tu mesa.'], 409); }
        q('UPDATE bills SET requested_at = ? WHERE id = ?', [now_str(), $b['id']]);
        json_out(['ok' => true]);

    case 'pay_codi':
        $b = open_bill($tid, false);
        if (!$b || (float)$b['total'] <= 0) { json_out(['error' => 'Aún no hay consumo en tu mesa.'], 409); }
        try {
            $link = bill_codi_link($b, pey_return_base() . '/mesa.php?t=' . $mesa['token'] . '&gracias=1');
        } catch (RuntimeException $e) {
            json_out(['error' => $e->getMessage()], 502);
        }
        json_out(['ok' => true, 'url' => $link['url']]);
}
json_out(['error' => 'Acción desconocida.'], 404);
