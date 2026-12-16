<?php
declare(strict_types=1);

/**
 * Modo restaurante: personal (mesero / cocina / admin), mesas con QR, comandas y cuentas por mesa.
 * Comparte la sesión y la protección CSRF de la tienda (app/auth.php).
 */

require_once __DIR__ . '/auth.php';

const COMANDA_FLOW = ['nueva' => 'preparando', 'preparando' => 'lista', 'lista' => 'entregada'];
const COMANDA_LABEL = ['nueva' => 'Nueva', 'preparando' => 'En preparación', 'lista' => 'Lista', 'entregada' => 'Entregada', 'cancelada' => 'Cancelada'];
const STAFF_ROLES = ['mesero' => 'Mesero', 'cocina' => 'Cocina', 'admin' => 'Administrador'];

// ---------------------------------------------------------------- sesión del personal
function staff_user(): ?array
{
    customer_session_start();
    $s = $_SESSION['staff'] ?? null;
    if (!is_array($s) || (time() - (int)($s['at'] ?? 0)) > 14 * 3600) {
        unset($_SESSION['staff']);
        return null;
    }
    return $s;
}

/** @param string[] $roles roles permitidos (admin siempre pasa) */
function require_staff(array $roles = [], bool $json = false): array
{
    $u = staff_user();
    if (!$u || ($roles && $u['role'] !== 'admin' && !in_array($u['role'], $roles, true))) {
        if ($json) { json_out(['error' => 'No autorizado. Inicia sesión de nuevo.'], 401); }
        header('Location: ' . ($u ? 'index.php' : 'login.php'));
        exit;
    }
    return $u;
}

function staff_login(string $email, string $password): ?array
{
    customer_session_start();
    $row = q('SELECT * FROM staff WHERE email = ? AND active = 1', [strtolower(trim($email))])->fetch();
    if (!$row || !password_verify($password, (string)$row['pass_hash'])) { return null; }
    session_regenerate_id(true);
    $_SESSION['staff'] = ['id' => (int)$row['id'], 'name' => $row['name'], 'email' => $row['email'], 'role' => $row['role'], 'at' => time()];
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['staff'];
}

function staff_logout(): void
{
    customer_session_start();
    unset($_SESSION['staff']);
}

/** Valida el token CSRF de peticiones JSON (cabecera X-CSRF). */
function staff_csrf_json(): void
{
    $t = (string)($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals(csrf_token(), $t)) { json_out(['error' => 'Sesión expirada. Recarga la página.'], 400); }
}

// ---------------------------------------------------------------- mesas
function dining_tables(): array
{
    return q('SELECT * FROM dining_tables WHERE active = 1 ORDER BY sort_order, id')->fetchAll();
}

function table_by_id(int $id): ?array
{
    $t = q('SELECT * FROM dining_tables WHERE id = ? AND active = 1', [$id])->fetch();
    return $t ?: null;
}

function table_by_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{16}$/', $token)) { return null; }
    $t = q('SELECT * FROM dining_tables WHERE token = ? AND active = 1', [$token])->fetch();
    return $t ?: null;
}

// ---------------------------------------------------------------- cuentas y comandas
function open_bill(int $tableId, bool $create = true): ?array
{
    $b = q("SELECT * FROM bills WHERE table_id = ? AND status = 'abierta' ORDER BY id DESC LIMIT 1", [$tableId])->fetch();
    if ($b) { return $b; }
    if (!$create) { return null; }
    q('INSERT INTO bills (table_id, status, opened_at) VALUES (?, ?, ?)', [$tableId, 'abierta', now_str()]);
    return q('SELECT * FROM bills WHERE id = ?', [(int)db()->lastInsertId()])->fetch() ?: null;
}

function bill_recalc(int $billId): float
{
    $t = (float)q("SELECT COALESCE(SUM(i.unit_price * i.qty), 0) FROM comanda_items i JOIN comandas c ON c.id = i.comanda_id WHERE c.bill_id = ? AND c.status <> 'cancelada'", [$billId])->fetchColumn();
    q('UPDATE bills SET total = ? WHERE id = ?', [round($t, 2), $billId]);
    return round($t, 2);
}

/**
 * Crea una comanda con precios del servidor. $lines = [['id'=>productId,'qty'=>n,'option'=>'','note'=>'']].
 * @return array{comanda_id:int,bill_id:int,total:float}
 */
function create_comanda(int $tableId, array $lines, string $notes, string $source, ?int $staffId): array
{
    $catalog = [];
    foreach (products_active() as $p) { $catalog[(int)$p['id']] = $p; }
    $items = [];
    foreach (array_slice($lines, 0, 40) as $l) {
        $id = (int)($l['id'] ?? 0);
        $qty = (int)($l['qty'] ?? 0);
        if (!isset($catalog[$id]) || $qty < 1 || $qty > 20) { throw new RuntimeException('Hay un producto que ya no está disponible. Revisa la comanda.'); }
        $p = $catalog[$id];
        if ($p['sold_out']) { throw new RuntimeException('"' . $p['name'] . '" está agotado.'); }
        $opt = trim((string)($l['option'] ?? ''));
        $opts = $p['options_list'];
        $opt = $opts ? (in_array($opt, $opts, true) ? $opt : $opts[0]) : '';
        $items[] = [$id, $p['name'], $opt, trim(mb_substr((string)($l['note'] ?? ''), 0, 200)), (float)$p['price'], $qty];
    }
    if (!$items) { throw new RuntimeException('Agrega al menos un producto.'); }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $bill = open_bill($tableId);
        $now = now_str();
        q('INSERT INTO comandas (bill_id, table_id, source, staff_id, status, notes, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?)',
            [$bill['id'], $tableId, $source, $staffId, 'nueva', trim(mb_substr($notes, 0, 300)), $now, $now]);
        $cid = (int)$pdo->lastInsertId();
        foreach ($items as [$pid, $name, $opt, $note, $price, $qty]) {
            q('INSERT INTO comanda_items (comanda_id, product_id, name, option_text, note, unit_price, qty) VALUES (?,?,?,?,?,?,?)', [$cid, $pid, $name, $opt, $note, $price, $qty]);
        }
        $total = bill_recalc((int)$bill['id']);
        // La cuenta cambió: el link de pago anterior (si existía) ya no corresponde al total
        q('UPDATE bills SET requested_at = NULL WHERE id = ? AND pey_link_id IS NULL', [$bill['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
    return ['comanda_id' => $cid, 'bill_id' => (int)$bill['id'], 'total' => $total];
}

function comanda_items_of(array $ids): array
{
    if (!$ids) { return []; }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $by = [];
    foreach (q("SELECT * FROM comanda_items WHERE comanda_id IN ($in) ORDER BY id", array_values($ids))->fetchAll() as $r) { $by[(int)$r['comanda_id']][] = $r; }
    return $by;
}

/** Comandas activas para la pantalla de cocina. */
function kitchen_comandas(): array
{
    $rows = q("SELECT c.*, t.label AS table_label FROM comandas c JOIN dining_tables t ON t.id = c.table_id
               WHERE c.status IN ('nueva','preparando','lista') ORDER BY c.created_at, c.id")->fetchAll();
    $items = comanda_items_of(array_map(fn($r) => (int)$r['id'], $rows));
    $now = time();
    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'id' => (int)$r['id'], 'table' => $r['table_label'], 'status' => $r['status'], 'source' => $r['source'],
            'notes' => $r['notes'], 'age' => max(0, $now - strtotime($r['created_at'])),
            'items' => array_map(fn($i) => ['qty' => (int)$i['qty'], 'name' => $i['name'], 'option' => $i['option_text'], 'note' => $i['note']], $items[(int)$r['id']] ?? []),
        ];
    }
    return $out;
}

function comanda_set_status(int $id, string $to): bool
{
    $c = q('SELECT * FROM comandas WHERE id = ?', [$id])->fetch();
    if (!$c || !in_array($to, ['nueva', 'preparando', 'lista', 'entregada', 'cancelada'], true)) { return false; }
    q('UPDATE comandas SET status = ?, updated_at = ? WHERE id = ?', [$to, now_str(), $id]);
    bill_recalc((int)$c['bill_id']);
    return true;
}

/** Estado de cada mesa para la vista del mesero. */
function tables_overview(): array
{
    $out = [];
    foreach (dining_tables() as $t) {
        $b = open_bill((int)$t['id'], false);
        $cs = $b ? q("SELECT status, COUNT(*) n FROM comandas WHERE bill_id = ? AND status <> 'cancelada' GROUP BY status", [$b['id']])->fetchAll(PDO::FETCH_KEY_PAIR) : [];
        $out[] = [
            'id' => (int)$t['id'], 'label' => $t['label'],
            'total' => $b ? (float)$b['total'] : 0.0,
            'comandas' => array_sum($cs),
            'ready' => (int)($cs['lista'] ?? 0),
            'cooking' => (int)($cs['nueva'] ?? 0) + (int)($cs['preparando'] ?? 0),
            'asked' => $b && $b['requested_at'] ? true : false,
            'busy' => (bool)$b && array_sum($cs) > 0,
        ];
    }
    return $out;
}

/** Detalle de la cuenta abierta de una mesa. */
function bill_detail(int $tableId): array
{
    $t = table_by_id($tableId);
    $b = open_bill($tableId, false);
    $lines = [];
    $comandas = [];
    if ($b) {
        $cs = q("SELECT * FROM comandas WHERE bill_id = ? AND status <> 'cancelada' ORDER BY id", [$b['id']])->fetchAll();
        $items = comanda_items_of(array_map(fn($r) => (int)$r['id'], $cs));
        foreach ($cs as $c) {
            $comandas[] = ['id' => (int)$c['id'], 'status' => $c['status'], 'source' => $c['source'], 'at' => $c['created_at']];
            foreach ($items[(int)$c['id']] ?? [] as $i) {
                $key = $i['name'] . '|' . $i['option_text'] . '|' . $i['unit_price'];
                if (!isset($lines[$key])) { $lines[$key] = ['name' => $i['name'], 'option' => $i['option_text'], 'price' => (float)$i['unit_price'], 'qty' => 0]; }
                $lines[$key]['qty'] += (int)$i['qty'];
            }
        }
    }
    return ['table' => $t, 'bill' => $b, 'lines' => array_values($lines), 'comandas' => $comandas, 'total' => $b ? (float)$b['total'] : 0.0];
}

function bill_close(int $billId, string $method, ?int $staffId): void
{
    q("UPDATE bills SET status = 'pagada', method = ?, paid_at = ?, closed_by = ? WHERE id = ? AND status = 'abierta'", [$method, now_str(), $staffId, $billId]);
}

// ---------------------------------------------------------------- cobro CoDi de la cuenta (pey)
/** Link de pago CoDi por el total actual de la cuenta; reutiliza el existente si el total no cambió. */
function bill_codi_link(array $bill, string $returnUrl): array
{
    $total = round((float)$bill['total'], 2);
    if ($total <= 0) { throw new RuntimeException('La cuenta está en $0.00.'); }
    $charge = codi_charge($total);
    if (!empty($bill['pey_link_id']) && !empty($bill['pey_url']) && abs((float)$bill['pey_amount'] - $charge) < 0.005) {
        return ['id' => $bill['pey_link_id'], 'url' => $bill['pey_url']];
    }
    $res = http_json('POST', PEY_API . '/payment-link/create', pey_headers(['Content-Type: application/json']), [
        'amount' => $charge, 'successUrl' => $returnUrl . (str_contains($returnUrl, '?') ? '&' : '?') . 'pey=ok', 'backUrl' => $returnUrl,
        'hasTip' => false, 'clientReferenceId' => 'MESA-' . $bill['id'],
        'metadata' => ['bill_id' => (string)$bill['id'], 'store' => 'logica-cafe', 'kind' => 'mesa'],
    ]);
    if ($res['code'] < 200 || $res['code'] >= 300 || empty($res['data']['id']) || empty($res['data']['url'])) {
        app_log('pey cuenta mesa falló (' . $res['code'] . '): ' . substr((string)$res['raw'], 0, 600));
        throw new RuntimeException('No se pudo crear el cobro CoDi. Inténtalo de nuevo.');
    }
    q('UPDATE bills SET pey_link_id = ?, pey_url = ?, pey_amount = ? WHERE id = ?', [$res['data']['id'], $res['data']['url'], $charge, $bill['id']]);
    return ['id' => (string)$res['data']['id'], 'url' => (string)$res['data']['url']];
}

/** QR CoDi real por el total actual de la cuenta; reutiliza el vigente si el total no cambió. */
function bill_codi_qr(array $bill, string $tableLabel): array
{
    $total = round((float)$bill['total'], 2);
    if ($total <= 0) { throw new RuntimeException('La cuenta está en $0.00.'); }
    $charge = codi_charge($total);
    if (!empty($bill['codi_qr_id']) && !empty($bill['codi_qr_string']) && abs((float)$bill['codi_amount'] - $charge) < 0.005
        && !empty($bill['codi_expires_at']) && strtotime((string)$bill['codi_expires_at']) > time() + 20) {
        return ['id' => $bill['codi_qr_id'], 'qr' => $bill['codi_qr_string'], 'expires_at' => $bill['codi_expires_at']];
    }
    $qr = pey_create_codi_qr($charge, 'Lógica Café ' . $tableLabel, str_pad((string)$bill['id'], 7, '0', STR_PAD_LEFT), ['bill_id' => (string)$bill['id'], 'store' => 'logica-cafe']);
    $exp = date('Y-m-d H:i:s', time() + codi_qr_ttl());
    q('UPDATE bills SET codi_qr_id = ?, codi_qr_string = ?, codi_amount = ?, codi_expires_at = ? WHERE id = ?', [$qr['id'], $qr['qr'], $charge, $exp, $bill['id']]);
    return ['id' => $qr['id'], 'qr' => $qr['qr'], 'expires_at' => $exp];
}

/** Consulta a pey (QR CoDi y/o link de pago) y cierra la cuenta si ya está pagada. Devuelve el estado. */
function bill_codi_check(array $bill): string
{
    $state = 'NONE';
    if (!empty($bill['codi_qr_id'])) {
        $r = pey_codi_qr_paid((string)$bill['codi_qr_id']);
        if ($r === null) { $state = 'UNKNOWN'; }
        elseif ($r['paid'] > 0) {
            if ($bill['status'] === 'abierta') {
                if ($r['paid'] + 0.01 >= (float)$bill['codi_amount'] && abs((float)$bill['codi_amount'] - codi_charge((float)$bill['total'])) < 0.005) {
                    bill_close((int)$bill['id'], 'codi', null);
                } else {
                    app_log("Cuenta {$bill['id']}: pago QR {$r['paid']} no cuadra con total {$bill['total']}");
                }
            }
            return 'PAID';
        } else { $state = 'PENDING'; }
    }
    if (empty($bill['pey_link_id'])) { return $state; }
    $link = pey_get_link((string)$bill['pey_link_id']);
    if (!$link) { return $state === 'NONE' ? 'UNKNOWN' : $state; }
    $st = strtoupper((string)($link['status'] ?? ''));
    if ($st === 'PAID' && $bill['status'] === 'abierta') {
        $paid = 0.0;
        foreach ((array)($link['transactions'] ?? []) as $tx) { $paid += (float)($tx['amountBreakdown']['base'] ?? $tx['amount'] ?? 0); }
        if ($paid + 0.01 >= (float)$bill['pey_amount'] && abs((float)$bill['pey_amount'] - codi_charge((float)$bill['total'])) < 0.005) {
            bill_close((int)$bill['id'], 'codi', null);
        } else {
            app_log("Cuenta {$bill['id']}: pago $paid no cuadra con total {$bill['total']}");
        }
    }
    return $st;
}
