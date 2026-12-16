<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/auth.php';
require dirname(__DIR__) . '/app/admin_layout.php';
require_admin();

$valid = fn($t) => is_string($t) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'save';
    $s = settings();
    if ($action === 'save') {
        $hours = [];
        for ($w = 0; $w <= 6; $w++) {
            $start = $_POST['start'][$w] ?? '14:00';
            $end = $_POST['end'][$w] ?? '22:00';
            $open = isset($_POST['open'][$w]);
            if ($open && (!$valid($start) || !$valid($end) || $start >= $end)) {
                $error = 'Revisa el horario del ' . mb_strtolower(DIAS[$w]) . ': la hora de cierre debe ser después de la de apertura.';
            }
            $hours[(string)$w] = ['open' => $open, 'start' => $valid($start) ? $start : '14:00', 'end' => $valid($end) ? $end : '22:00'];
        }
        if (!$error) {
            save_setting('hours', $hours);
            save_setting('accepting_orders', isset($_POST['accepting_orders']));
            save_setting('min_lead_days', max(0, min(30, (int)$_POST['min_lead_days'])));
            save_setting('max_advance_days', max(1, min(90, (int)$_POST['max_advance_days'])));
            save_setting('slot_minutes', in_array((int)$_POST['slot_minutes'], [15, 20, 30, 60], true) ? (int)$_POST['slot_minutes'] : 30);
            save_setting('max_orders_per_slot', max(0, min(500, (int)$_POST['max_orders_per_slot'])));
            $cut = (string)($_POST['order_cutoff'] ?? '');
            save_setting('order_cutoff', $valid($cut) ? $cut : '');
            flash('Horarios guardados.');
            redirect('horarios.php');
        }
    } elseif ($action === 'block') {
        $d = (string)($_POST['date'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            $to = (string)($_POST['date_to'] ?? '');
            $end = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) && $to >= $d ? $to : $d;
            $list = (array)$s['blocked_dates'];
            for ($t = strtotime($d); $t <= strtotime($end) && count($list) < 400; $t += 86400) { $list[] = date('Y-m-d', $t); }
            $list = array_values(array_unique(array_filter($list, fn($x) => $x >= date('Y-m-d'))));
            sort($list);
            save_setting('blocked_dates', $list);
            flash('Día(s) cerrado(s) agregado(s).');
        }
        redirect('horarios.php');
    } elseif ($action === 'unblock') {
        $d = (string)($_POST['date'] ?? '');
        save_setting('blocked_dates', array_values(array_filter((array)$s['blocked_dates'], fn($x) => $x !== $d)));
        flash('Día reabierto.');
        redirect('horarios.php');
    }
}

$s = settings();
$preview = available_slots();
admin_header('Horarios', 'horarios');
?>
<h1>Horarios y reservas</h1>
<?php if ($error): ?><p class="notice notice-error"><?= e($error) ?></p><?php endif; ?>

<form method="post" class="panel">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">

  <label class="switch big"><input type="checkbox" name="accepting_orders" <?= $s['accepting_orders'] ? 'checked' : '' ?>> <span>Recibir pedidos en línea</span></label>
  <p class="tiny">Apágalo si necesitas pausar la tienda (por ejemplo, si ya no te dan las manos).</p>

  <h2>Días y horas de entrega</h2>
  <p class="tiny">Los clientes pueden pedir <strong>cualquier día</strong>; aquí eliges solo los días y horas en que <strong>entregas</strong>.</p>
  <table class="tbl hours-tbl">
    <thead><tr><th>Día</th><th>Entrega</th><th>Desde</th><th>Hasta</th></tr></thead>
    <tbody>
    <?php foreach ([1, 2, 3, 4, 5, 6, 0] as $w): $h = $s['hours'][(string)$w]; ?>
      <tr>
        <td class="h-day"><strong><?= DIAS[$w] ?></strong></td>
        <td class="h-open" data-label="Entrega"><input type="checkbox" name="open[<?= $w ?>]" <?= !empty($h['open']) ? 'checked' : '' ?>></td>
        <td class="h-start" data-label="Desde"><input type="time" name="start[<?= $w ?>]" value="<?= e($h['start']) ?>" step="900"></td>
        <td class="h-end" data-label="Hasta"><input type="time" name="end[<?= $w ?>]" value="<?= e($h['end']) ?>" step="900"></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <h2>Reglas de reserva</h2>
  <div class="form-grid">
    <label class="field"><span>Anticipación mínima (días)</span><input type="number" name="min_lead_days" min="0" max="30" value="<?= (int)$s['min_lead_days'] ?>">
      <small class="muted">1 = de un día para otro. 0 = permite entregar el mismo día.</small></label>
    <label class="field"><span>Hora límite para pedir para el día siguiente</span><input type="time" name="order_cutoff" value="<?= e($s['order_cutoff']) ?>">
      <small class="muted">Después de esta hora, el pedido pasa a dos días. Vacío = sin límite.</small></label>
    <label class="field"><span>Se puede reservar hasta (días adelante)</span><input type="number" name="max_advance_days" min="1" max="90" value="<?= (int)$s['max_advance_days'] ?>"></label>
    <label class="field"><span>Intervalos de recolección</span>
      <select name="slot_minutes"><?php foreach ([15, 20, 30, 60] as $m): ?><option value="<?= $m ?>" <?= (int)$s['slot_minutes'] === $m ? 'selected' : '' ?>><?= $m ?> minutos</option><?php endforeach; ?></select></label>
    <label class="field"><span>Máximo de pedidos por intervalo</span><input type="number" name="max_orders_per_slot" min="0" value="<?= (int)$s['max_orders_per_slot'] ?>">
      <small class="muted">0 = sin límite.</small></label>
  </div>
  <button class="btn btn-primary">Guardar horarios</button>
</form>

<div class="admin-cols">
  <section class="panel">
    <h2>Días cerrados (vacaciones, días festivos)</h2>
    <form method="post" class="inline">
      <?= csrf_field() ?><input type="hidden" name="action" value="block">
      <label>Del <input type="date" name="date" required min="<?= date('Y-m-d') ?>"></label>
      <label>al <input type="date" name="date_to" min="<?= date('Y-m-d') ?>"></label>
      <button class="btn btn-primary sm">Cerrar</button>
    </form>
    <?php if (!$s['blocked_dates']): ?><p class="muted">No hay días cerrados.</p><?php endif; ?>
    <ul class="chips">
      <?php foreach ((array)$s['blocked_dates'] as $d): ?>
        <li><?= e(fecha_larga($d)) ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="unblock"><input type="hidden" name="date" value="<?= e($d) ?>"><button title="Reabrir">×</button></form></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <aside class="panel">
    <h2>Así lo ve el cliente hoy</h2>
    <?php if (!$preview): ?><p class="muted"><?= e(ordering_open_now()[1] ?: 'No hay horarios disponibles.') ?></p><?php endif; ?>
    <ul class="preview">
      <?php foreach (array_slice($preview, 0, 6) as $d): ?>
        <li><strong><?= e($d['label']) ?></strong><span><?= e($d['times'][0]['label']) ?> … <?= count($d['times']) ?> horarios</span></li>
      <?php endforeach; ?>
    </ul>
  </aside>
</div>
<?php admin_footer();
