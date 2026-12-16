<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require_staff(['cocina', 'mesero']);

// Comanda para impresora térmica de 80 mm (también sirve en impresora normal).
$c = q('SELECT c.*, t.label AS table_label FROM comandas c JOIN dining_tables t ON t.id = c.table_id WHERE c.id = ?', [(int)($_GET['c'] ?? 0)])->fetch();
if (!$c) { http_response_code(404); exit('Comanda no encontrada.'); }
$items = comanda_items_of([(int)$c['id']])[(int)$c['id']] ?? [];
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="robots" content="noindex">
<title>Comanda #<?= (int)$c['id'] ?></title>
<style>
  @page{size:80mm auto;margin:4mm}
  body{font:13px/1.35 'Courier New',monospace;color:#000;width:72mm;margin:0 auto}
  h1{font:700 18px Georgia,serif;text-align:center;margin:0}
  hr{border:0;border-top:1px dashed #000;margin:6px 0}
  .big{font-size:20px;font-weight:700}
  .it{margin:5px 0;font-size:15px}
  .it small{display:block;font-size:12px}
  .note{border:1px solid #000;padding:3px 5px;margin:6px 0;font-weight:700}
</style></head>
<body onload="window.print()">
<h1>COMANDA #<?= (int)$c['id'] ?></h1>
<div class="big" style="text-align:center"><?= e($c['table_label']) ?></div>
<div style="text-align:center"><?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?> · <?= $c['source'] === 'qr' ? 'Pedido por QR' : 'Mesero' ?></div>
<hr>
<?php foreach ($items as $i): ?>
  <div class="it"><b><?= (int)$i['qty'] ?> ×</b> <?= e($i['name']) ?><?php if ($i['option_text'] !== ''): ?><small>→ <?= e($i['option_text']) ?></small><?php endif; ?><?php if ($i['note'] !== ''): ?><small>※ <?= e($i['note']) ?></small><?php endif; ?></div>
<?php endforeach; ?>
<?php if ($c['notes'] !== ''): ?><div class="note">NOTA: <?= e($c['notes']) ?></div><?php endif; ?>
<hr>
<div style="text-align:center">Lógica Café · Cocina</div>
</body></html>
