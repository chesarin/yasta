<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_out(['error' => 'Método no permitido'], 405); }

$in = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($in)) { json_out(['error' => t('invalid')], 400); }
if (!empty($in['website'])) { json_out(['error' => t('invalid')], 400); } // trampa anti-spam

[$open, $msg] = ordering_open_now();
if (!$open) { json_out(['error' => $msg], 409); }

$name  = trim(mb_substr((string)($in['name'] ?? ''), 0, 120));
$phone = substr(preg_replace('/\D/', '', (string)($in['phone'] ?? '')), -10);
$email = trim(mb_substr((string)($in['email'] ?? ''), 0, 160));
$notes = trim(mb_substr((string)($in['notes'] ?? ''), 0, 500));
$date  = (string)($in['pickup_date'] ?? '');
$time  = (string)($in['pickup_time'] ?? '');
$point = trim((string)($in['delivery_point'] ?? ''));
$details = trim(mb_substr((string)($in['delivery_details'] ?? ''), 0, 300));

// Cliente con sesión de Google: su correo ya está verificado
$me = customer();
if ($me) { $email = $me['email']; }

$errors = [];
if (mb_strlen($name) < 2) { $errors[] = t('err_name'); }
if ($phone !== '' && strlen($phone) !== 10) { $errors[] = t('err_phone'); }
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = t('err_email'); }
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) { $errors[] = t('err_slot'); }

$s = settings();
$points = array_values(array_filter(array_map('trim', (array)$s['delivery_points']), 'strlen'));
if ($point === '__otro__' && !empty($s['allow_custom_point'])) {
    $point = 'Otro punto cercano';
    if (mb_strlen($details) < 4) { $errors[] = t('err_point_other'); }
} elseif (!in_array($point, $points, true)) {
    if ($points) { $errors[] = t('err_point'); } else { $point = ''; }
}
if ($errors) { json_out(['error' => implode(' ', $errors)], 422); }

if (!slot_is_available($date, $time)) {
    json_out(['error' => t('err_slot_gone'), 'reload_slots' => true], 409);
}

// Recalcular precios en el servidor (nunca confiar en el navegador)
$catalog = [];
foreach (products_active() as $p) { $catalog[(int)$p['id']] = $p; }
$pct = web_discount_pct();

$items = [];
$total = 0.0;
$count = 0;
foreach ((array)($in['items'] ?? []) as $l) {
    $id = (int)($l['id'] ?? 0);
    $qty = (int)($l['qty'] ?? 0);
    if (!isset($catalog[$id]) || $qty < 1 || $qty > 50) {
        json_out(['error' => t('err_unavailable')], 409);
    }
    $p = $catalog[$id];
    if ($p['sold_out']) { json_out(['error' => t('err_soldout', ['name' => p_t($p, 'name')])], 409); }

    $option = trim((string)($l['option'] ?? ''));
    if ($p['options_list']) {
        if (!in_array($option, $p['options_list'], true)) { $option = $p['options_list'][0]; }
    } else {
        $option = '';
    }
    $note = trim(mb_substr((string)($l['note'] ?? ''), 0, 300));
    if ($p['note_label'] !== '' && $note === '') {
        json_out(['error' => t('err_box', ['name' => p_t($p, 'name')])], 422);
    }
    if ($p['note_label'] === '') { $note = ''; }

    $unit = web_price($p['price']);
    $items[] = ['product_id' => $id, 'name' => $p['name'], 'option_text' => $option, 'note' => $note, 'unit_price' => $unit, 'qty' => $qty];
    $total += $unit * $qty;
    $count += $qty;
}
if (!$items) { json_out(['error' => t('err_empty')], 422); }
if ($count > 200) { json_out(['error' => t('err_big')], 422); }

// Premios (solo con sesión): galleta de cliente frecuente y galletita del juego
$useCookie = $useMini = false;
if ($me && !empty($in['use_cookie'])) {
    $lp = loyalty_product();
    if (!$lp || loyalty_status($me)['available'] < 1) { json_out(['error' => t('err_reward')], 409); }
    $opts = product_options($lp);
    $opt = (string)($in['cookie_option'] ?? '');
    if ($opts && !in_array($opt, $opts, true)) { $opt = $opts[0]; }
    $items[] = ['product_id' => (int)$lp['id'], 'name' => $lp['name'] . ' · GRATIS (cliente frecuente)', 'option_text' => $opts ? $opt : '', 'note' => '', 'unit_price' => 0.0, 'qty' => 1];
    $useCookie = true;
}
if ($me && !empty($in['use_mini'])) {
    if (game_status($me)['available'] < 1) { json_out(['error' => t('err_reward')], 409); }
    $items[] = ['product_id' => 0, 'name' => 'Galletita de cortesía · GRATIS (premio del juego)', 'option_text' => '', 'note' => '', 'unit_price' => 0.0, 'qty' => 1];
    $useMini = true;
}

$pdo = db();
$token = bin2hex(random_bytes(16));
$now = now_str();
try {
    $pdo->beginTransaction();
    q('INSERT INTO orders (token, customer_name, customer_phone, customer_email, notes, delivery_point, delivery_details, google_sub, reward_cookie, reward_mini, discount_pct, lang, pickup_date, pickup_time, total, status, payment_status, created_at, updated_at)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'pendiente_pago\',\'none\',?,?)',
        [$token, $name, $phone, $email, $notes, $point, $details, $me['sub'] ?? null, (int)$useCookie, (int)$useMini, $pct, lang(), $date, $time . ':00', round($total, 2), $now, $now]);
    $orderId = (int)$pdo->lastInsertId();
    foreach ($items as $it) {
        q('INSERT INTO order_items (order_id, product_id, name, option_text, note, unit_price, qty) VALUES (?,?,?,?,?,?,?)',
            [$orderId, $it['product_id'], $it['name'], $it['option_text'], $it['note'], $it['unit_price'], $it['qty']]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    app_log('checkout insert: ' . $e->getMessage());
    json_out(['error' => t('err_save')], 500);
}

$order = q('SELECT * FROM orders WHERE id = ?', [$orderId])->fetch();

// Se genera el QR CoDi y se muestra en nuestra página (sin pedir teléfono). Si pey no lo da, se usa el link de pago.
try {
    order_codi_qr($order);
    json_out(['redirect' => base_url('pedido.php?t=' . $token), 'order' => order_code($orderId)]);
} catch (Throwable $e) {
    app_log('checkout: QR CoDi no disponible, se usa el link de pago: ' . $e->getMessage());
}

try {
    $pref = mp_create_preference($order, $items);
} catch (Throwable $e) {
    q('UPDATE orders SET status = \'cancelado\', admin_notes = ?, updated_at = ? WHERE id = ?', ['No se pudo crear el link de pago en pey', now_str(), $orderId]);
    json_out(['error' => t('err_mp')], 502);
}

$initPoint = (string)($pref['init_point'] ?? '');
q('UPDATE orders SET mp_preference_id = ?, mp_init_point = ?, updated_at = ? WHERE id = ?', [$pref['id'], $initPoint, now_str(), $orderId]);

json_out(['redirect' => $initPoint, 'order' => order_code($orderId)]);
