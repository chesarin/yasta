<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

// GET  → cliente con sesión (o null)
// POST {action:"login", credential} → inicia sesión con el ID token de Google
// POST {action:"logout"}            → cierra sesión
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $me = customer();
    $out = ['customer' => customer_public($me)];
    if ($me) {
        // Premios al momento (para el carrito): galleta de cliente frecuente y galletita del juego
        $ls = loyalty_status($me);
        $gs = game_status($me);
        $lp = loyalty_product();
        $opts = $lp ? p_options($lp) : [];
        $out['rewards'] = [
            'cookie' => $lp ? $ls['available'] : 0,
            'mini' => $gs['available'],
            'cookie_options' => array_map(fn($v, $k) => ['value' => $k, 'label' => $v], $opts, array_keys($opts)),
            'stamps' => $ls['progress'], 'every' => $ls['every'],
            'points' => $gs['points'], 'goal' => $gs['goal'],
        ];
    }
    json_out($out);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_out(['error' => 'Método no permitido'], 405); }

// Solo JSON: otro sitio no puede enviar esta petición sin permiso del navegador (CORS).
if (stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) {
    json_out(['error' => 'Solicitud inválida.'], 415);
}
$in = json_decode(file_get_contents('php://input') ?: '', true) ?: [];

switch ($in['action'] ?? '') {
    case 'login':
        $profile = google_token_info((string)($in['credential'] ?? ''));
        if (!$profile) { json_out(['error' => 'No pudimos verificar tu cuenta de Google. Inténtalo de nuevo.'], 401); }
        customer_login($profile);
        json_out(['customer' => customer_public($profile)]);
    case 'logout':
        customer_logout();
        json_out(['customer' => null]);
    case 'delete_order':
        // El cliente borra un pedido suyo que nunca pagó (queda cancelado y deja de verse en su historial).
        $me = customer();
        if (!$me) { json_out(['error' => t('login_needed')], 401); }
        [$w, $p] = customer_orders_where($me);
        $o = q("SELECT * FROM orders WHERE id = ? AND $w", [(int)($in['id'] ?? 0), ...$p])->fetch();
        if (!$o || $o['status'] !== 'pendiente_pago' || !in_array($o['payment_status'], ['none', 'rejected'], true)) {
            json_out(['error' => t('delete_not_allowed')], 409);
        }
        // Por si el pago se hizo y el aviso de Mercado Pago aún no llega: se revisa antes de borrar.
        foreach (mp_search_payments_for_order((int)$o['id']) as $pay) { apply_mp_payment($pay); }
        $o = q('SELECT * FROM orders WHERE id = ?', [$o['id']])->fetch();
        if ($o['status'] !== 'pendiente_pago' || !in_array($o['payment_status'], ['none', 'rejected'], true)) {
            json_out(['error' => t('delete_paid_found'), 'reload' => true], 409);
        }
        q("UPDATE orders SET status = 'cancelado', admin_notes = CONCAT(COALESCE(admin_notes, ''), ?), updated_at = ? WHERE id = ?",
            ['[Borrado por el cliente sin pagar] ', now_str(), $o['id']]);
        json_out(['deleted' => true]);
    default:
        json_out(['error' => 'Acción desconocida.'], 400);
}
