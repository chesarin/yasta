<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/staff_layout.php';
$u = require_staff(['mesero']);
$mesa = table_by_id((int)($_GET['mesa'] ?? 0));
if (!$mesa) { header('Location: mesero.php'); exit; }

$products = products_active();
$cats = categories_ordered($products);
$pub = [];
foreach ($products as $p) {
    $pub[] = ['id' => (int)$p['id'], 'name' => $p['name'], 'desc' => (string)$p['description'], 'price' => (float)$p['price'],
        'cat' => $p['category'], 'options' => $p['options_list'], 'sold_out' => (bool)$p['sold_out']];
}
staff_head($mesa['label'], $u, 'mesero');
?>
<div class="kbar">
  <a class="btn ghost sm" href="mesero.php">← Mesas</a>
  <h1 style="margin:0"><?= e($mesa['label']) ?></h1>
  <a class="btn gold sm" href="cuenta.php?mesa=<?= (int)$mesa['id'] ?>">🧾 Ver cuenta</a>
</div>
<div class="take" id="take" data-mesa="<?= (int)$mesa['id'] ?>">
  <section class="take-menu">
    <input class="in" id="q" type="search" placeholder="Buscar producto…" autocomplete="off">
    <div class="tabs" id="gtabs" style="margin-top:10px"></div>
    <div class="chips" id="gchips"></div>
    <div class="plist" id="plist"></div>
  </section>
  <aside class="card cart">
    <h3>Comanda · <?= e($mesa['label']) ?></h3>
    <div id="cartLines"><p class="muted">Aún no hay productos. Toca el + de cada producto para agregarlo.</p></div>
    <div class="sum"><span>Total</span><span id="cartTotal">$0.00</span></div>
    <label class="f">Nota para cocina (opcional)<textarea id="cartNotes" rows="2" maxlength="300" placeholder="Ej. sin cebolla, para llevar…"></textarea></label>
    <button class="btn gold" id="send" style="width:100%" disabled>Enviar a cocina</button>
    <p id="takeMsg" class="notice err" hidden></p>
  </aside>
</div>
<script>window.PRODUCTS = <?= json_encode($pub, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<?php staff_foot($u);
