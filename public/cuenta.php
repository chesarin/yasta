<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

lang();
$me = customer();
$clientId = (string)cfg('google_client_id', '');
$next = in_array($_GET['next'] ?? '', ['juego.php'], true) ? $_GET['next'] : '';
$claimed = 0;
if ($me && !$next) { $claimed = (int)($_SESSION['claimed_points'] ?? 0); unset($_SESSION['claimed_points']); }
if ($me && $next) { header('Location: ' . $next); exit; }
$orders = $itemsBy = [];
$ls = $gs = null;
if ($me) {
    [$w, $p] = customer_orders_where($me);
    // Respaldo: si algún pedido reciente sin pagar sí se pagó (y no llegó el aviso), se confirma aquí.
    $recent = q("SELECT id FROM orders WHERE $w AND status = 'pendiente_pago' AND payment_status IN ('none', 'pending')
                   AND created_at >= ? ORDER BY id DESC LIMIT 5", [...$p, date('Y-m-d H:i:s', time() - 3 * 86400)])->fetchAll();
    foreach ($recent as $r) {
        foreach (mp_search_payments_for_order((int)$r['id']) as $pay) { apply_mp_payment($pay); }
    }
    $ls = loyalty_status($me);
    $gs = game_status($me);
    $orders = q(
        "SELECT * FROM orders WHERE $w AND NOT (status = 'cancelado' AND payment_status IN ('none', 'rejected'))
          ORDER BY pickup_date DESC, pickup_time DESC, id DESC LIMIT 60", $p
    )->fetchAll();
    if ($orders) {
        $ids = array_column($orders, 'id');
        $in = implode(',', array_fill(0, count($ids), '?'));
        foreach (q("SELECT * FROM order_items WHERE order_id IN ($in) ORDER BY id", $ids)->fetchAll() as $it) {
            $itemsBy[$it['order_id']][] = $it;
        }
    }
}
// Nombre de producto traducido para el historial
$names = [];
foreach (q('SELECT name, name_en FROM products')->fetchAll() as $r) { $names[$r['name']] = $r['name_en']; }
$itemName = function (array $it) use ($names): string {
    if ($it['unit_price'] <= 0 && str_contains($it['name'], 'GRATIS')) {
        return str_contains($it['name'], 'Galletita') ? t('mini_item') : t('free_cookie_item');
    }
    return (lang() === 'en' && !empty($names[$it['name']])) ? $names[$it['name']] : $it['name'];
};

site_head(['title' => t('account_title') . ' · Lógica Café', 'noindex' => true,
    'head' => (!$me && $clientId) ? '<script src="https://accounts.google.com/gsi/client" async defer></script>' : '']);
site_header('account');
?>
<main id="main" class="container narrow account">
<?php if (!$me): ?>
  <div class="order-card center">
    <img src="assets/img/logos/logo3.jpeg" alt="" width="130" height="130" class="round">
    <h1><?= e(t('account_title')) ?></h1>
    <p><?= e(t('signin_prompt')) ?></p>
    <div id="gBtn" class="g-btn"></div>
    <p id="gErr" class="notice notice-error" hidden></p>
    <p class="tiny"><?= e(t('signin_note')) ?></p>
  </div>
  <div class="perk-grid two">
    <article class="perk"><div class="perk-ico">🐾</div><h3><?= e(t('perk_card_t')) ?></h3><p><?= e(t('perk_card_d', ['n' => (int)settings()['loyalty_every']])) ?></p></article>
    <article class="perk"><div class="perk-ico">🎮</div><h3><?= e(t('perk_game_t')) ?></h3><p><?= e(t('perk_game_d', ['n' => number_format((int)settings()['game_points_reward'])])) ?></p><a class="btn btn-primary" href="juego.php"><?= e(t('play_btn')) ?></a></article>
  </div>
<?php else: ?>
  <div class="me-row order-card">
    <?php if ($me['picture']): ?><img src="<?= e($me['picture']) ?>" alt="" width="56" height="56" class="round" referrerpolicy="no-referrer"><?php endif; ?>
    <div><h1 class="me-name"><?= e($me['name'] ?: $me['email']) ?></h1><small class="muted"><?= e($me['email']) ?> · <?= e(t('orders_total', ['n' => $ls['paid']])) ?></small></div>
    <button class="btn btn-ghost sm" id="logout"><?= e(t('logout')) ?></button>
  </div>

  <?php if ($claimed > 0): ?><p class="notice notice-ok"><?= e(t('claimed_points', ['n' => number_format($claimed)])) ?></p><?php endif; ?>
  <?php if (is_admin_email($me['email'])): ?>
    <a class="admin-banner" href="admin/">⚙️ <span><strong>Panel de administración</strong><small>Pedidos, productos, horarios y tienda</small></span><b>→</b></a>
  <?php endif; ?>

  <!-- Tarjeta de cliente frecuente -->
  <section class="loyalty-card" aria-labelledby="lc-title">
    <div class="lc-head">
      <img src="assets/img/logos/logo1.jpeg" alt="" width="52" height="52">
      <div><p class="lc-kicker">Lógica Café Club</p><h2 id="lc-title"><?= e(t('loyalty_title')) ?></h2></div>
    </div>
    <p><?= e(t('loyalty_desc', ['n' => $ls['every']])) ?></p>
    <div class="stamps" role="img" aria-label="<?= e($ls['progress'] . ' / ' . $ls['every']) ?>">
      <?php for ($i = 0; $i < $ls['every']; $i++): ?><span class="<?= $i < $ls['progress'] ? 'on' : '' ?>" style="--i:<?= $i ?>">🐾</span><?php endfor; ?>
      <span class="gift<?= $ls['available'] > 0 ? ' on' : '' ?>">🍪</span>
    </div>
    <p class="lc-status">
      <?php if ($ls['available'] > 0): ?><?= e(t('loyalty_ready', ['n' => $ls['available']])) ?>
      <?php elseif ($ls['left'] === 1): ?><?= e(t('loyalty_left_1')) ?>
      <?php else: ?><?= e(t('loyalty_left', ['n' => $ls['left']])) ?><?php endif; ?>
    </p>
    <span class="lc-name"><?= e($me['name'] ?: $me['email']) ?></span>
  </section>

  <!-- Puntos del juego -->
  <section class="order-card points-card" aria-labelledby="pts-title">
    <div class="pts-head">
      <h2 id="pts-title">🎮 <?= e(t('points_title')) ?></h2>
      <a class="btn btn-primary sm" href="juego.php"><?= e(t('play_btn')) ?></a>
    </div>
    <p class="muted"><?= e(t('points_desc', ['n' => number_format($gs['goal'])])) ?></p>
    <div class="bar" role="progressbar" aria-valuemin="0" aria-valuemax="<?= $gs['goal'] ?>" aria-valuenow="<?= min($gs['points'], $gs['goal']) ?>"><span style="width:<?= min(100, round($gs['points'] / $gs['goal'] * 100, 1)) ?>%"></span></div>
    <p><strong><?= e(t('points_progress', ['a' => number_format($gs['points']), 'b' => number_format($gs['goal'])])) ?><?= $gs['points'] >= $gs['goal'] ? ' ✅' : '' ?></strong></p>
    <?php if ($gs['available'] > 0): ?><p class="notice notice-ok"><?= e(t('mini_ready', ['n' => $gs['available']])) ?></p><?php endif; ?>
  </section>

  <!-- Historial -->
  <section id="historial" class="order-card" aria-labelledby="hist-title">
    <h2 id="hist-title"><?= e(t('history_title')) ?></h2>
    <?php if (!$orders): ?><p class="muted"><?= e(t('no_orders')) ?></p><?php endif; ?>
    <?php
      $pending = array_values(array_filter($orders, fn($o) => $o['status'] === 'pendiente_pago' && $o['payment_status'] !== 'approved'));
      $done = array_values(array_filter($orders, fn($o) => !($o['status'] === 'pendiente_pago' && $o['payment_status'] !== 'approved')));
      $card = function (array $o, bool $isPending) use ($itemsBy, $itemName): void {
          if ($isPending) {
              [$cls, $label] = $o['payment_status'] === 'pending' ? ['st-proceso', t('st_pago_proceso')] : ['st-pendiente_pago', status_t('pendiente_pago')];
          } elseif ($o['status'] === 'cancelado') {
              [$cls, $label] = ['st-cancelado', status_t('cancelado')];
          } else {
              [$cls, $label] = ['st-completado', '✓ ' . t('st_completado')];
          }
          $canDelete = $isPending && in_array($o['payment_status'], ['none', 'rejected'], true); ?>
      <div class="my-order<?= $isPending ? ' is-pending' : '' ?>" data-order="<?= (int)$o['id'] ?>">
        <a class="my-order-link" href="pedido.php?t=<?= e($o['token']) ?>">
          <div class="my-order-head">
            <strong><?= e(order_code((int)$o['id'])) ?></strong>
            <span class="pill <?= $cls ?>"><?= e($label) ?></span>
          </div>
          <div class="muted"><?= e(fecha_larga($o['pickup_date'])) ?>, <?= e(hora_12(substr($o['pickup_time'], 0, 5))) ?><?= $o['delivery_point'] ? ' · ' . e($o['delivery_point']) : '' ?></div>
          <div class="my-order-items"><?= e(implode(', ', array_map(fn($it) => $it['qty'] . '× ' . $itemName($it), $itemsBy[$o['id']] ?? []))) ?></div>
          <strong class="price"><?= money($o['total']) ?></strong>
        </a>
        <?php if ($isPending): ?>
          <div class="my-order-actions">
            <?php if (strtotime($o['pickup_date'] . ' ' . $o['pickup_time']) > time()): ?>
              <a class="btn btn-primary sm" href="pedido.php?t=<?= e($o['token']) ?>"><?= e(t('pay_now_btn')) ?></a>
            <?php endif; ?>
            <?php if ($canDelete): ?><button type="button" class="btn btn-ghost sm js-del" data-id="<?= (int)$o['id'] ?>"><?= e(t('delete_btn')) ?></button><?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php }; ?>
    <?php if ($pending): ?>
      <h3 class="hist-sub"><?= e(t('hist_pending')) ?> <small>(<?= count($pending) ?>)</small></h3>
      <p class="tiny muted"><?= e(t('hist_pending_note')) ?></p>
      <?php foreach ($pending as $o) { $card($o, true); } ?>
    <?php endif; ?>
    <?php if ($done): ?>
      <h3 class="hist-sub"><?= e(t('hist_done')) ?> <small>(<?= count($done) ?>)</small></h3>
      <?php foreach ($done as $o) { $card($o, false); } ?>
    <?php endif; ?>
    <p id="delMsg" class="notice notice-error" hidden></p>
  </section>
<?php endif; ?>
  <p class="center"><a class="btn btn-primary btn-lg" href="./#menu"><?= e(t('order_now')) ?></a></p>
  <p class="center"><button class="btn btn-ghost js-install" hidden>📲 <?= e(t('install_btn')) ?></button></p>
</main>
<?php site_footer('account'); ?>
<script>
async function cuenta(body) {
  const r = await fetch('api/cuenta.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
  const j = await r.json().catch(() => ({}));
  if (!r.ok) throw new Error(j.error || <?= json_encode(t('google_err')) ?>);
  return j;
}
<?php if ($me): ?>
document.getElementById('logout').addEventListener('click', () => cuenta({ action: 'logout' }).then(() => location.reload()));
// Borrar pedidos sin pagar: primer toque pide confirmación, el segundo borra
document.querySelectorAll('.js-del').forEach(btn => {
  const label = btn.textContent;
  let armed = 0;
  btn.addEventListener('click', async () => {
    if (!armed) {
      btn.textContent = <?= json_encode(t('delete_confirm')) ?>;
      btn.classList.add('armed');
      armed = setTimeout(() => { armed = 0; btn.textContent = label; btn.classList.remove('armed'); }, 4000);
      return;
    }
    clearTimeout(armed);
    btn.disabled = true;
    try {
      await cuenta({ action: 'delete_order', id: +btn.dataset.id });
      const card = btn.closest('.my-order');
      card.style.transition = 'opacity .25s, transform .25s';
      card.style.opacity = '0'; card.style.transform = 'scale(.97)';
      setTimeout(() => location.reload(), 260);
    } catch (err) {
      const m = document.getElementById('delMsg');
      m.textContent = err.message; m.hidden = false;
      setTimeout(() => location.reload(), 2200);
    }
  });
});
<?php elseif ($clientId): ?>
window.addEventListener('load', () => {
  if (!window.google) return;
  google.accounts.id.initialize({
    client_id: <?= json_encode($clientId) ?>,
    callback: resp => cuenta({ action: 'login', credential: resp.credential }).then(() => { location.href = <?= json_encode($next ?: 'cuenta.php') ?>; })
      .catch(err => { const e = document.getElementById('gErr'); e.textContent = err.message; e.hidden = false; })
  });
  google.accounts.id.renderButton(document.getElementById('gBtn'), { theme: 'filled_black', size: 'large', shape: 'pill', text: 'signin_with', locale: <?= json_encode(lang()) ?> });
  google.accounts.id.prompt();
});
<?php endif; ?>
</script>
</body>
</html>
