<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/auth.php';
require dirname(__DIR__) . '/app/admin_layout.php';
require_admin();

// ---- Acciones ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $o = q('SELECT * FROM orders WHERE id = ?', [$id])->fetch();
    if ($o) {
        $status = (string)($_POST['status'] ?? $o['status']);
        if (!isset(ORDER_STATUSES[$status])) { $status = $o['status']; }
        $notes = mb_substr(trim((string)($_POST['admin_notes'] ?? $o['admin_notes'] ?? '')), 0, 1000);
        q('UPDATE orders SET status = ?, admin_notes = ?, updated_at = ? WHERE id = ?', [$status, $notes, now_str(), $id]);
        if (isset($_POST['check_payment'])) {
            foreach (mp_search_payments_for_order($id) as $p) { apply_mp_payment($p); }
        }
        flash('Pedido ' . order_code($id) . ' actualizado.');
    }
    redirect('index.php?' . http_build_query(array_intersect_key($_GET, array_flip(['v', 'fecha', 'q']))));
}

// ---- Filtros ----
$view = (string)($_GET['v'] ?? 'proximos');
$fecha = (string)($_GET['fecha'] ?? '');
$search = trim((string)($_GET['q'] ?? ''));
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

$where = [];
$params = [];
$title = '';
switch ($view) {
    case 'hoy':      $fecha = $today; break;
    case 'manana':   $fecha = $tomorrow; break;
}
if ($search !== '') {
    $where[] = '(o.customer_name LIKE ? OR o.customer_phone LIKE ? OR o.id = ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = (int)preg_replace('/\D/', '', $search);
    $title = 'Búsqueda: ' . $search;
} elseif ($view === 'sin_pagar') {
    $where[] = "o.payment_status <> 'approved' AND o.status <> 'cancelado'";
    $title = 'Sin pagar (carritos abandonados o pago en proceso)';
} elseif ($view === 'premios') {
    $where[] = "(o.reward_cookie = 1 OR o.reward_mini = 1) AND o.payment_status = 'approved'";
    $title = 'Promos canjeadas por clientes';
} elseif ($view === 'historial') {
    $where[] = "(o.status IN ('entregado','cancelado') OR o.pickup_date < ?)";
    $params[] = $today;
    $title = 'Historial';
} elseif ($fecha !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    $where[] = "o.pickup_date = ? AND o.payment_status = 'approved'";
    $params[] = $fecha;
    $title = 'Para entregar el ' . fecha_larga($fecha);
} else {
    $view = 'proximos';
    $where[] = "o.pickup_date >= ? AND o.payment_status = 'approved' AND o.status NOT IN ('entregado','cancelado')";
    $params[] = $today;
    $title = 'Próximos pedidos pagados';
}
$order = $view === 'historial' || $view === 'sin_pagar' || $view === 'premios' || $search !== '' ? 'o.id DESC' : 'o.pickup_date, o.pickup_time, o.id';
$orders = q('SELECT o.* FROM orders o WHERE ' . implode(' AND ', $where) . " ORDER BY $order LIMIT 300", $params)->fetchAll();

$itemsBy = [];
if ($orders) {
    $ids = array_column($orders, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    foreach (q("SELECT * FROM order_items WHERE order_id IN ($in) ORDER BY id", $ids)->fetchAll() as $it) {
        $itemsBy[$it['order_id']][] = $it;
    }
}

// Resumen de producción (qué preparar)
$prodDate = $fecha ?: $tomorrow;
$production = q(
    "SELECT i.name, i.option_text, SUM(i.qty) AS qty
       FROM order_items i JOIN orders o ON o.id = i.order_id
      WHERE o.pickup_date = ? AND o.payment_status = 'approved' AND o.status <> 'cancelado'
      GROUP BY i.name, i.option_text ORDER BY i.name, i.option_text", [$prodDate])->fetchAll();
$prodNotes = q(
    "SELECT o.id, i.name, i.note FROM order_items i JOIN orders o ON o.id = i.order_id
      WHERE o.pickup_date = ? AND o.payment_status = 'approved' AND o.status <> 'cancelado' AND i.note <> ''", [$prodDate])->fetchAll();

$stats = q("SELECT
    SUM(pickup_date = ? AND payment_status = 'approved' AND status <> 'cancelado') AS hoy,
    SUM(pickup_date = ? AND payment_status = 'approved' AND status <> 'cancelado') AS manana,
    COALESCE(SUM(CASE WHEN payment_status = 'approved' AND status <> 'cancelado' AND paid_at >= ? THEN total END), 0) AS ventas_mes,
    COALESCE(SUM(CASE WHEN payment_status = 'approved' AND status <> 'cancelado' AND paid_at >= ? THEN reward_cookie + reward_mini END), 0) AS promos_mes
  FROM orders", [$today, $tomorrow, date('Y-m-01 00:00:00'), date('Y-m-01 00:00:00')])->fetch();
$prizes = q("SELECT COALESCE(SUM(reward_cookie), 0) c, COALESCE(SUM(reward_mini), 0) m FROM orders
              WHERE pickup_date = ? AND payment_status = 'approved' AND status <> 'cancelado'", [$prodDate])->fetch();

admin_header('Pedidos', 'index');
?>
<div class="stats">
  <a class="stat" href="?v=hoy"><span>Entregas hoy</span><strong><?= (int)$stats['hoy'] ?></strong></a>
  <a class="stat" href="?v=manana"><span>Entregas mañana</span><strong><?= (int)$stats['manana'] ?></strong></a>
  <div class="stat"><span>Ventas del mes</span><strong><?= money($stats['ventas_mes']) ?></strong></div>
  <a class="stat stat-promo" href="?v=premios"><span>Promos canjeadas (mes)</span><strong>🎁 <?= (int)$stats['promos_mes'] ?></strong></a>
</div>

<div class="toolbar">
  <div class="tabs">
    <a href="?v=proximos" class="<?= $view === 'proximos' && !$search ? 'active' : '' ?>">Próximos</a>
    <a href="?v=hoy" class="<?= $view === 'hoy' ? 'active' : '' ?>">Hoy</a>
    <a href="?v=manana" class="<?= $view === 'manana' ? 'active' : '' ?>">Mañana</a>
    <a href="?v=premios" class="<?= $view === 'premios' ? 'active' : '' ?>">🎁 Promos</a>
    <a href="?v=sin_pagar" class="<?= $view === 'sin_pagar' ? 'active' : '' ?>">Sin pagar</a>
    <a href="?v=historial" class="<?= $view === 'historial' ? 'active' : '' ?>">Historial</a>
  </div>
  <form class="inline" method="get">
    <input type="date" name="fecha" value="<?= e($fecha) ?>" onchange="this.form.submit()" aria-label="Ver un día">
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Nombre, teléfono o #">
    <button class="btn btn-ghost sm">Buscar</button>
  </form>
</div>

<div class="admin-cols">
  <section>
    <h2><?= e($title) ?> <small class="muted">(<?= count($orders) ?>)</small></h2>
    <?php if (!$orders): ?><p class="muted">No hay pedidos aquí.</p><?php endif; ?>
    <?php foreach ($orders as $o):
        $wa = '52' . $o['customer_phone'];
        $msg = 'Hola ' . explode(' ', $o['customer_name'])[0] . ', te escribimos de Lógica Café sobre tu pedido ' . order_code((int)$o['id']) . '.';
    ?>
      <article class="order st-<?= e($o['status']) ?>">
        <header>
          <div>
            <strong class="code"><?= e(order_code((int)$o['id'])) ?></strong>
            <span class="pill pay-<?= e($o['payment_status']) ?>"><?= e(PAYMENT_STATUSES[$o['payment_status']] ?? $o['payment_status']) ?></span>
          </div>
          <div class="when"><?= e(fecha_larga($o['pickup_date'])) ?> · <strong><?= e(hora_12(substr($o['pickup_time'], 0, 5))) ?></strong></div>
        </header>
        <div class="who">
          <strong><?= e($o['customer_name']) ?></strong>
          <?php if ($o['customer_phone'] !== ''): ?><a href="https://wa.me/<?= e($wa) ?>?text=<?= rawurlencode($msg) ?>" target="_blank" rel="noopener">WhatsApp <?= e($o['customer_phone']) ?></a><?php endif; ?>
          <span class="muted"><?= e($o['customer_email']) ?></span>
        </div>
        <?php if ($o['reward_cookie'] || $o['reward_mini']):
            $freeFlavor = '';
            foreach ($itemsBy[$o['id']] ?? [] as $it) {
                if ((float)$it['unit_price'] <= 0 && str_contains($it['name'], 'cliente frecuente')) { $freeFlavor = $it['option_text']; }
            } ?>
          <div class="redeem">
            <strong>🎁 CANJEÓ PROMO</strong>
            <ul>
              <?php if ($o['reward_cookie']): ?><li>Galleta estilo New York <b>GRATIS</b><?= $freeFlavor ? ' · ' . e($freeFlavor) : '' ?> <small>(tarjeta de cliente frecuente)</small></li><?php endif; ?>
              <?php if ($o['reward_mini']): ?><li>Galletita de 10 g <b>GRATIS</b> <small>(1,000 puntos del juego)</small></li><?php endif; ?>
            </ul>
          </div>
        <?php endif; ?>
        <?php if ($o['lang'] === 'en'): ?><p class="deliv"><span class="pill">🇺🇸 Cliente en inglés</span></p><?php endif; ?>
        <p class="deliv">📍 <strong><?= e($o['delivery_point'] ?: 'Sin punto') ?></strong><?= $o['delivery_details'] ? ' — ' . e($o['delivery_details']) : '' ?></p>
        <ul class="items">
          <?php foreach ($itemsBy[$o['id']] ?? [] as $it): ?>
            <li><b><?= (int)$it['qty'] ?>×</b> <?= e($it['name']) ?><?= $it['option_text'] ? ' — ' . e($it['option_text']) : '' ?>
              <?php if ($it['note']): ?><em>“<?= e($it['note']) ?>”</em><?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($o['notes']): ?><p class="cnote">📝 <?= e($o['notes']) ?></p><?php endif; ?>
        <form method="post" class="order-actions">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
          <select name="status" aria-label="Estado">
            <?php foreach (ORDER_STATUSES as $k => $label): ?>
              <option value="<?= $k ?>" <?= $k === $o['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <input name="admin_notes" value="<?= e($o['admin_notes'] ?? '') ?>" placeholder="Nota interna">
          <button class="btn btn-primary sm">Guardar</button>
          <?php if ($o['payment_status'] !== 'approved'): ?>
            <button class="btn btn-ghost sm" name="check_payment" value="1">Revisar pago</button>
          <?php endif; ?>
          <span class="total"><?= money($o['total']) ?></span>
        </form>
        <footer class="muted tiny">Creado <?= e(date('d/m/Y H:i', strtotime($o['created_at']))) ?><?= $o['mp_payment_id'] ? ' · Pago pey #' . e($o['mp_payment_id']) : '' ?></footer>
      </article>
    <?php endforeach; ?>
  </section>

  <aside class="prod">
    <h2>A preparar · <?= e(fecha_larga($prodDate)) ?></h2>
    <?php if ((int)$prizes['c'] || (int)$prizes['m']): ?>
      <p class="prize-note">🎁 Premios a entregar ese día:
        <?= (int)$prizes['c'] ? '<b>' . (int)$prizes['c'] . '</b> galleta(s) estilo New York gratis' : '' ?><?= ((int)$prizes['c'] && (int)$prizes['m']) ? ' · ' : '' ?><?= (int)$prizes['m'] ? '<b>' . (int)$prizes['m'] . '</b> galletita(s) de cortesía' : '' ?></p>
    <?php endif; ?>
    <?php if (!$production): ?>
      <p class="muted">Sin pedidos pagados para ese día.</p>
    <?php else: ?>
      <ul class="prod-list">
        <?php foreach ($production as $p): ?>
          <li><span><?= e($p['name']) ?><?= $p['option_text'] ? '<small>' . e($p['option_text']) . '</small>' : '' ?></span><strong><?= (int)$p['qty'] ?></strong></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($prodNotes): ?>
        <h3>Sabores de cajas</h3>
        <ul class="prod-notes">
          <?php foreach ($prodNotes as $n): ?><li><b><?= e(order_code((int)$n['id'])) ?></b> <?= e($n['name']) ?>: “<?= e($n['note']) ?>”</li><?php endforeach; ?>
        </ul>
      <?php endif; ?>
    <?php endif; ?>
    <p class="tiny">Elige otro día con el calendario de arriba.</p>
  </aside>
</div>
<script>
// Recarga automática cada 2 minutos para ver pedidos nuevos (si no estás escribiendo)
setInterval(() => { if (!document.activeElement || !['INPUT','SELECT','TEXTAREA'].includes(document.activeElement.tagName)) location.reload(); }, 120000);
</script>
<?php admin_footer();
