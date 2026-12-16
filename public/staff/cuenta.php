<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/staff_layout.php';
$u = require_staff(['mesero']);
$mesaId = (int)($_GET['mesa'] ?? 0);
$d = bill_detail($mesaId);
if (!$d['table']) { header('Location: mesero.php'); exit; }
$bill = $d['bill'];
staff_head('Cuenta · ' . $d['table']['label'], $u, 'mesero');
?>
<div class="kbar">
  <a class="btn ghost sm" href="tomar.php?mesa=<?= $mesaId ?>">← Seguir pidiendo</a>
  <h1 style="margin:0">Cuenta · <?= e($d['table']['label']) ?></h1>
  <?php if (!empty($bill['requested_at'])): ?><span class="chip red">🔔 El cliente pidió la cuenta</span><?php endif; ?>
</div>
<div class="bill card" id="bill" data-mesa="<?= $mesaId ?>" data-bill="<?= (int)($bill['id'] ?? 0) ?>">
  <?php if (!$d['lines']): ?>
    <p class="muted">Esta mesa no tiene consumo abierto.</p>
  <?php else: ?>
  <table>
    <thead><tr><th>Cant.</th><th>Producto</th><th class="r">Importe</th></tr></thead>
    <tbody>
    <?php foreach ($d['lines'] as $l): ?>
      <tr><td><?= (int)$l['qty'] ?></td><td><?= e($l['name']) ?><?= $l['option'] !== '' ? ' <small class="muted">(' . e($l['option']) . ')</small>' : '' ?></td><td class="r"><?= money($l['price'] * $l['qty']) ?></td></tr>
    <?php endforeach; ?>
    <tr class="total"><td colspan="2">Total</td><td class="r" id="billTotal"><?= money($d['total']) ?></td></tr>
    </tbody>
  </table>
  <p class="muted">Comandas: <?= implode(' · ', array_map(fn($c) => '#' . $c['id'] . ' ' . e(COMANDA_LABEL[$c['status']] ?? $c['status']), $d['comandas'])) ?></p>
  <div class="pay-actions">
    <button class="btn ghost" onclick="window.print()">🖨️ Imprimir cuenta</button>
    <button class="btn gold" id="payCodi">📲 Cobrar con QR CoDi</button>
    <button class="btn ghost" id="payLink">🔗 Link de pago (tarjeta / celular)</button>
    <button class="btn green" data-pay="efectivo">💵 Pagó en efectivo</button>
    <button class="btn green" data-pay="tarjeta">💳 Pagó con tarjeta</button>
  </div>
  <div id="codiBox" class="qrbox" hidden>
    <p><strong>Pídele al cliente que escanee este QR con la app de su banco (CoDi)</strong></p>
    <div id="codiQr"></div>
    <?php if (cfg('codi_test_amount')): ?><p class="notice">🧪 Modo de pruebas: el cobro CoDi es de <?= money(codi_charge((float)$d['total'])) ?> (la cuenta sigue en <?= money($d['total']) ?>).</p><?php endif; ?>
    <p class="muted" id="codiState">Esperando el pago…</p>
  </div>
  <p id="billMsg" class="notice err" hidden></p>
  <?php endif; ?>
</div>

<!-- Ticket de cuenta (impresión 80 mm) -->
<div class="ticket">
  <h2>Lógica Café</h2>
  <div style="text-align:center">Café y cultura · Puebla</div>
  <hr>
  <div class="big"><?= e($d['table']['label']) ?></div>
  <div><?= e(date('d/m/Y H:i')) ?></div>
  <hr>
  <table>
    <?php foreach ($d['lines'] as $l): ?>
      <tr><td><?= (int)$l['qty'] ?> × <?= e($l['name']) ?><?= $l['option'] !== '' ? ' (' . e($l['option']) . ')' : '' ?></td><td class="r"><?= money($l['price'] * $l['qty']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <hr>
  <table><tr><td class="big">TOTAL</td><td class="r big"><?= money($d['total']) ?></td></tr></table>
  <hr>
  <div style="text-align:center">Precios con IVA incluido<br>¡Gracias por tu visita!</div>
</div>
<script src="../<?= asset('assets/js/qr.js') ?>"></script>
<?php staff_foot($u);
