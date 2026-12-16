<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/staff_layout.php';
$u = require_staff(['admin']);

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');
    if ($act === 'add') {
        $label = trim(mb_substr((string)($_POST['label'] ?? ''), 0, 40));
        if ($label !== '') {
            q('INSERT INTO dining_tables (label, token, sort_order) VALUES (?,?,?)', [$label, bin2hex(random_bytes(8)), (int)q('SELECT COALESCE(MAX(sort_order),0)+10 FROM dining_tables')->fetchColumn()]);
            $msg = 'Mesa agregada.';
        }
    } elseif ($act === 'off') {
        q('UPDATE dining_tables SET active = 0 WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        $msg = 'Mesa desactivada.';
    }
}
$tables = dining_tables();
staff_head('QR de mesas', $u, 'mesas');
?>
<div class="kbar no-print">
  <h1 style="margin:0">QR de mesas</h1>
  <button class="btn gold sm" onclick="window.print()">🖨️ Imprimir todos</button>
</div>
<?php if ($msg): ?><p class="notice ok"><?= e($msg) ?></p><?php endif; ?>
<p class="muted">Pega cada código en su mesa: el cliente lo escanea con su celular, ve la carta, pide a cocina y puede pedir la cuenta y pagar con CoDi.</p>
<div class="qrs" id="qrs">
<?php foreach ($tables as $t): $url = base_url('mesa.php?t=' . $t['token']); ?>
  <div class="qrc">
    <div class="qr" data-url="<?= e($url) ?>"></div>
    <h3><?= e($t['label']) ?></h3>
    <div>Escanea para pedir ☕</div>
    <small><?= e($url) ?></small>
    <form method="post" class="no-print" style="margin-top:8px" onsubmit="return confirm('¿Desactivar esta mesa?')"><?= csrf_field() ?><input type="hidden" name="act" value="off"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn ghost sm">Desactivar</button></form>
  </div>
<?php endforeach; ?>
</div>
<form method="post" class="card no-print" style="margin-top:18px;max-width:420px">
  <?= csrf_field() ?><input type="hidden" name="act" value="add">
  <h3>Agregar mesa</h3>
  <label class="f">Nombre<input name="label" maxlength="40" placeholder="Ej. Mesa 9, Barra 1, Terraza 2" required></label>
  <button class="btn gold">Agregar</button>
</form>
<style>@media print{.no-print,.st-top,.st-foot{display:none!important}body.staff>*:not(.ticket){display:block!important}.qrs{grid-template-columns:repeat(2,1fr)}}</style>
<script src="../<?= asset('assets/js/qr.js') ?>"></script>
<?php staff_foot($u);
