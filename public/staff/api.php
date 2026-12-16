<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

header('Cache-Control: no-store');
$a = (string)($_GET['a'] ?? '');
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$in = $post ? (json_decode(file_get_contents('php://input') ?: '', true) ?: []) : [];

// Cocina y meseros: lectura. Cada acción exige su rol.
switch ($a) {
    case 'kitchen': // pantalla de cocina (sondeo cada pocos segundos)
        require_staff(['cocina'], true);
        json_out(['comandas' => kitchen_comandas(), 'now' => time()]);

    case 'tables': // mapa de mesas del mesero
        require_staff(['mesero'], true);
        json_out(['tables' => tables_overview()]);

    case 'bill':
        require_staff(['mesero'], true);
        $d = bill_detail((int)($_GET['mesa'] ?? 0));
        if (!$d['table']) { json_out(['error' => 'Mesa no encontrada.'], 404); }
        json_out(['table' => $d['table']['label'], 'bill_id' => $d['bill']['id'] ?? null, 'lines' => $d['lines'], 'comandas' => $d['comandas'], 'total' => $d['total'],
            'asked' => !empty($d['bill']['requested_at']), 'pey_url' => $d['bill']['pey_url'] ?? null]);
}

if (!$post) { json_out(['error' => 'Acción desconocida.'], 404); }
staff_csrf_json();

switch ($a) {
    case 'create_comanda':
        $u = require_staff(['mesero'], true);
        $mesa = table_by_id((int)($in['mesa'] ?? 0));
        if (!$mesa) { json_out(['error' => 'Mesa no encontrada.'], 404); }
        try {
            $r = create_comanda((int)$mesa['id'], (array)($in['items'] ?? []), (string)($in['notes'] ?? ''), 'mesero', (int)$u['id']);
        } catch (RuntimeException $e) {
            json_out(['error' => $e->getMessage()], 422);
        }
        json_out(['ok' => true] + $r);

    case 'set_status':
        $u = require_staff(['cocina', 'mesero'], true);
        $to = (string)($in['status'] ?? '');
        // La cocina avanza el flujo; el mesero solo puede marcar "entregada" o cancelar
        if ($u['role'] === 'mesero' && !in_array($to, ['entregada', 'cancelada'], true)) { json_out(['error' => 'Acción no permitida.'], 403); }
        if (!comanda_set_status((int)($in['id'] ?? 0), $to)) { json_out(['error' => 'Comanda no encontrada.'], 404); }
        json_out(['ok' => true]);

    case 'pay_manual': // efectivo o tarjeta en caja
        $u = require_staff(['mesero'], true);
        $b = q('SELECT * FROM bills WHERE id = ?', [(int)($in['bill'] ?? 0)])->fetch();
        $method = (string)($in['method'] ?? '');
        if (!$b || !in_array($method, ['efectivo', 'tarjeta'], true)) { json_out(['error' => 'Cuenta no válida.'], 422); }
        bill_close((int)$b['id'], $method, (int)$u['id']);
        json_out(['ok' => true]);

    case 'codi_link': // cobro CoDi con pey
        require_staff(['mesero'], true);
        $b = q("SELECT * FROM bills WHERE id = ? AND status = 'abierta'", [(int)($in['bill'] ?? 0)])->fetch();
        if (!$b) { json_out(['error' => 'La cuenta ya está cerrada.'], 409); }
        $t = table_by_id((int)$b['table_id']);
        try {
            $link = bill_codi_link($b, pey_return_base() . '/mesa.php?t=' . $t['token'] . '&gracias=1');
        } catch (RuntimeException $e) {
            json_out(['error' => $e->getMessage()], 502);
        }
        json_out(['ok' => true, 'url' => $link['url']]);

    case 'codi_qr': // QR CoDi real (lo escanea la app del banco)
        require_staff(['mesero'], true);
        $b = q("SELECT * FROM bills WHERE id = ? AND status = 'abierta'", [(int)($in['bill'] ?? 0)])->fetch();
        if (!$b) { json_out(['error' => 'La cuenta ya está cerrada.'], 409); }
        $t = table_by_id((int)$b['table_id']);
        try {
            $r = bill_codi_qr($b, (string)$t['label']);
        } catch (RuntimeException $e) {
            json_out(['error' => $e->getMessage()], 502);
        }
        json_out(['ok' => true, 'qr' => $r['qr'], 'expires_at' => $r['expires_at'], 'total' => (float)$b['total']]);

    case 'codi_status': // el mesero consulta si ya pagaron
        require_staff(['mesero'], true);
        $b = q('SELECT * FROM bills WHERE id = ?', [(int)($in['bill'] ?? 0)])->fetch();
        if (!$b) { json_out(['error' => 'Cuenta no encontrada.'], 404); }
        $st = $b['status'] === 'pagada' ? 'PAID' : bill_codi_check($b);
        $b = q('SELECT status, method FROM bills WHERE id = ?', [$b['id']])->fetch();
        json_out(['pey' => $st, 'closed' => $b['status'] === 'pagada', 'method' => $b['method']]);
}
json_out(['error' => 'Acción desconocida.'], 404);
