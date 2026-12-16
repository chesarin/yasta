<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

lang();
$order = order_by_token((string)($_GET['t'] ?? ''));
if (!$order) { http_response_code(404); }

if ($order && $order['payment_status'] !== 'approved') {
    $order = order_codi_check($order); // pago por QR CoDi
}
if ($order && $order['payment_status'] !== 'approved') {
    // Al regresar de pey confirmamos el pago directamente con la API (no confiamos en la URL).
    if ($order['status'] === 'pendiente_pago' || $order['payment_status'] === 'pending') {
        foreach (mp_search_payments_for_order((int)$order['id']) as $p) {
            $order = apply_mp_payment($p) ?? $order;
            if ($order['payment_status'] === 'approved') { break; }
        }
    }
}

$s = settings();
$items = $order ? order_items((int)$order['id']) : [];
$paid = $order && $order['payment_status'] === 'approved';
$showQr = $order && !$paid && $order['status'] === 'pendiente_pago' && !empty($order['codi_qr_id']) && !empty($order['codi_qr_string']);
$wa = preg_replace('/\D/', '', (string)$s['whatsapp']);
$waFull = $wa ? (strlen($wa) === 10 ? '52' . $wa : $wa) : '';
$names = [];
foreach (q('SELECT name, name_en FROM products')->fetchAll() as $r) { $names[$r['name']] = $r['name_en']; }
$itemName = function (array $it) use ($names): string {
    if ($it['unit_price'] <= 0 && str_contains($it['name'], 'GRATIS')) {
        return str_contains($it['name'], 'Galletita') ? t('mini_item') : t('free_cookie_item');
    }
    return (lang() === 'en' && !empty($names[$it['name']])) ? $names[$it['name']] : $it['name'];
};

site_head(['title' => t('order') . ' · Lógica Café', 'noindex' => true]);
site_header('');
?>
<main id="main" class="container narrow">
<?php if (!$order): ?>
  <div class="order-card center">
    <h1><?= e(t('not_found')) ?></h1>
    <p><a class="btn btn-primary" href="./"><?= e(t('back_menu')) ?></a></p>
  </div>
<?php else: ?>
  <div class="order-card">
    <div class="center">
      <img src="assets/img/logos/logo<?= $paid ? '1' : '2' ?>.jpeg" alt="" width="140" height="140" class="round">
      <?php if ($paid): ?>
        <h1><?= e(t('order_confirmed')) ?></h1>
        <p><?= e(t('thanks_see', ['name' => explode(' ', $order['customer_name'])[0]])) ?></p>
      <?php elseif ($order['status'] === 'cancelado'): ?>
        <h1><?= e(t('order_cancelled')) ?></h1>
        <p><?= e(t('order_cancelled_d')) ?></p>
      <?php elseif ($showQr): ?>
        <h1><?= e(t('qr_title')) ?></h1>
        <p><?= e(t('qr_sub', ['total' => money($order['total'])])) ?></p>
        <?php if (cfg('codi_test_amount')): ?><p class="notice"><?= e(t('test_mode', ['a' => money(codi_charge((float)$order['total']))])) ?></p><?php endif; ?>
      <?php elseif ($order['payment_status'] === 'pending'): ?>
        <h1><?= e(t('pay_processing')) ?></h1>
        <p><?= e(t('pay_processing_d')) ?></p>
      <?php else: ?>
        <h1><?= e(t('not_paid')) ?></h1>
        <p><?= e($order['payment_status'] === 'rejected' ? t('not_paid_rejected') : t('not_paid_d')) ?></p>
        <?php if ($order['mp_init_point'] && strtotime($order['pickup_date'] . ' ' . $order['pickup_time']) > time()): ?>
          <p><a class="btn btn-primary" href="<?= e($order['mp_init_point']) ?>"><?= e(t('pay_btn')) ?></a></p>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <?php if ($showQr): ?>
      <section class="codi-pay center" id="codiPay" aria-live="polite">
        <div id="codiQr" class="codi-qr"></div>
        <p class="muted" id="codiState"><?= e(t('qr_wait')) ?></p>
        <p><button type="button" class="btn btn-ghost" id="codiRenew" hidden><?= e(t('qr_renew')) ?></button></p>
        <ol class="tiny codi-steps" style="text-align:left;max-width:360px;margin:8px auto">
          <li><?= e(t('qr_step1')) ?></li><li><?= e(t('qr_step2')) ?></li><li><?= e(t('qr_step3')) ?></li>
        </ol>
      </section>
      <script src="assets/js/qr.js"></script>
      <script>
      (function () {
        var T = <?= json_encode($order['token']) ?>, qr = <?= json_encode($order['codi_qr_string']) ?>;
        var exp = new Date(<?= json_encode(str_replace(' ', 'T', (string)$order['codi_expires_at'])) ?>).getTime();
        var box = document.getElementById('codiQr'), st = document.getElementById('codiState'), btn = document.getElementById('codiRenew');
        var MSG = <?= json_encode(['wait' => t('qr_wait'), 'expired' => t('qr_expired'), 'paid' => t('qr_paid')], JSON_UNESCAPED_UNICODE) ?>;
        var done = false;
        function draw() { window.makeQR(box, qr); box.style.opacity = 1; btn.hidden = true; st.textContent = MSG.wait; }
        draw();
        async function tick() {
          if (done) return;
          try {
            var d = await (await fetch('api/pedido.php?a=status&t=' + T, { cache: 'no-store' })).json();
            if (d.paid) { done = true; st.textContent = MSG.paid; location.reload(); return; }
          } catch (e) {}
          if (Date.now() > exp - 10000 && !renewing) { renew(); }
        }
        var renewing = false;
        async function renew() {
          renewing = true; btn.disabled = true;
          try {
            var d = await (await fetch('api/pedido.php?a=renew&t=' + T, { method: 'POST' })).json();
            if (d.paid) { location.reload(); return; }
            if (d.qr) { qr = d.qr; exp = new Date(d.expires_at.replace(' ', 'T')).getTime(); draw(); }
            else { st.textContent = d.error || MSG.expired; }
          } catch (e) { st.textContent = MSG.expired; }
          btn.disabled = false; renewing = false;
        }
        btn.addEventListener('click', renew);
        setInterval(tick, 4000);
      })();
      </script>
    <?php endif; ?>

    <?php if ($paid):
        // Premios después de la compra: sello en la tarjeta, regalos incluidos y contador del juego en cero
        $who = ['sub' => (string)($order['google_sub'] ?? ''), 'email' => (string)$order['customer_email']];
        $ls = loyalty_status($who);
        $gsAfter = $who['sub'] !== '' ? game_status($who) : null;
        $full = $ls['paid'] > 0 && $ls['progress'] === 0;
        $shown = $full ? $ls['every'] : $ls['progress'];
    ?>
      <section class="after-promo" aria-labelledby="promo-h">
        <div class="confetti" aria-hidden="true"><?php for ($i = 0; $i < 18; $i++): ?><i style="--i:<?= $i ?>"></i><?php endfor; ?></div>
        <h2 id="promo-h"><?= e(t('promo_after_title')) ?> 🎁</h2>
        <p class="stamp-msg"><strong><?= e(t('stamp_added')) ?></strong></p>
        <div class="stamps" role="img" aria-label="<?= $shown ?> / <?= $ls['every'] ?>">
          <?php for ($i = 0; $i < $ls['every']; $i++):
              $on = $i < $shown; $new = $on && $i === $shown - 1; ?>
            <span class="<?= $on ? 'on' : '' ?><?= $new ? ' new' : '' ?>" style="--i:<?= $i ?>">🐾</span>
          <?php endfor; ?>
          <span class="gift<?= ($full || $ls['available'] > 0) ? ' on' : '' ?>">🍪</span>
        </div>
        <p><?= $full ? e(t('stamp_full')) : e(t('stamp_count', ['s' => $shown, 'e' => $ls['every'], 'l' => $ls['every'] - $shown])) ?></p>
        <?php if ($order['reward_cookie']): ?><p class="notice notice-ok"><?= e(t('order_has_cookie')) ?></p><?php endif; ?>
        <?php if ($order['reward_mini']): ?><p class="notice notice-ok"><?= e(t('order_has_mini')) ?></p><?php endif; ?>
        <?php if ($gsAfter): ?>
          <p class="reset-msg"><?= e(t('points_reset', ['g' => number_format($gsAfter['goal'])])) ?></p>
          <div class="bar"><span style="width:<?= min(100, round($gsAfter['points'] / $gsAfter['goal'] * 100, 1)) ?>%"></span></div>
          <p class="tiny"><?= e(t('points_progress', ['a' => number_format($gsAfter['points']), 'b' => number_format($gsAfter['goal'])])) ?></p>
          <p><a class="btn btn-primary" href="juego.php">🎮 <?= e(t('play_btn')) ?></a> <a class="btn btn-ghost" href="cuenta.php">🐾 <?= e(t('my_card_btn')) ?></a></p>
        <?php else: ?>
          <p class="tiny"><?= e(t('promo_login')) ?></p>
          <p><a class="btn btn-ghost" href="cuenta.php">👤 <?= e(t('login')) ?></a></p>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <div class="order-meta">
      <div><span><?= e(t('order')) ?></span><strong><?= e(order_code((int)$order['id'])) ?></strong></div>
      <div><span><?= e(t('delivery')) ?></span><strong><?= e(fecha_larga($order['pickup_date'])) ?>, <?= e(hora_12(substr($order['pickup_time'], 0, 5))) ?></strong></div>
      <div><span><?= e(t('status')) ?></span><strong><?= e(status_t($order['status'])) ?></strong></div>
    </div>

    <ul class="order-items">
      <?php foreach ($items as $it): ?>
        <li>
          <span><?= (int)$it['qty'] ?> × <?= e($itemName($it)) ?><?= $it['option_text'] ? ' · ' . e($it['option_text']) : '' ?>
            <?php if ($it['note']): ?><small>“<?= e($it['note']) ?>”</small><?php endif; ?></span>
          <span><?= $it['unit_price'] > 0 ? money($it['unit_price'] * $it['qty']) : '🎁' ?></span>
        </li>
      <?php endforeach; ?>
      <li class="total"><span><?= e(t('total')) ?><?= (float)$order['discount_pct'] > 0 ? ' <small class="tag">-' . e(rtrim(rtrim((string)$order['discount_pct'], '0'), '.')) . '% web</small>' : '' ?></span><span><?= money($order['total']) ?></span></li>
    </ul>

    <div class="pickup-box">
      <h3><?= e(t('where_deliver')) ?></h3>
      <p class="where-big">📍 <?= e($order['delivery_point'] ?: setting_t('address')) ?></p>
      <?php if ($order['delivery_details']): ?><p>“<?= e($order['delivery_details']) ?>”</p><?php endif; ?>
      <p class="muted"><?= e(setting_t('pickup_note')) ?></p>
      <?php if ($waFull): ?><a class="btn btn-ghost" target="_blank" rel="noopener" href="https://wa.me/<?= e($waFull) ?>?text=<?= rawurlencode('Hola, tengo una duda sobre mi pedido ' . order_code((int)$order['id'])) ?>">WhatsApp</a><?php endif; ?>
    </div>
    <p class="tiny center"><?= e(t('keep_page')) ?> <a href="cuenta.php#historial"><?= e(t('history_title')) ?></a></p>
  </div>
<?php endif; ?>
</main>
<?php site_footer(''); ?>
</body>
</html>
