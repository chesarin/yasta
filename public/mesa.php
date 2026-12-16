<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

// Página que abre el QR de cada mesa: el cliente pide a cocina desde su celular.
$mesa = table_by_token((string)($_GET['t'] ?? ''));
if (!$mesa) { http_response_code(404); }
$products = $mesa ? products_active() : [];
$pub = [];
foreach ($products as $p) {
    $pub[] = ['id' => (int)$p['id'], 'name' => $p['name'], 'desc' => (string)$p['description'], 'price' => (float)$p['price'],
        'cat' => $p['category'], 'options' => $p['options_list'], 'sold_out' => (bool)$p['sold_out']];
}
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#3a3028">
<title><?= $mesa ? e($mesa['label']) . ' · ' : '' ?>Lógica Café</title>
<link rel="icon" href="assets/img/icon-192.png" type="image/png">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('assets/css/staff.css') ?>">
</head>
<body class="staff">
<header class="st-top">
  <a class="st-brand" href="./"><img src="assets/img/icon-192.png" alt="" width="34" height="34"><span>Lógica Café <small><?= $mesa ? e($mesa['label']) : 'Mesa' ?></small></span></a>
</header>
<main class="st-main">
<?php if (!$mesa): ?>
  <div class="card" style="max-width:480px;margin:6vh auto;text-align:center">
    <h1>Código no válido</h1>
    <p class="muted">Este código QR ya no está activo. Pide ayuda a tu mesero.</p>
  </div>
<?php else: ?>
  <?php if (isset($_GET['gracias'])): ?><p class="notice ok" id="thanks">¡Gracias! Estamos confirmando tu pago…</p><?php endif; ?>
  <div class="take" id="take" data-mesa="<?= (int)$mesa['id'] ?>">
    <section class="take-menu">
      <h1 style="margin-top:0">¡Hola! Estás en la <?= e($mesa['label']) ?></h1>
      <p class="muted">Elige tus productos y mándalos a cocina. Pagas al final.</p>
      <input class="in" id="q" type="search" placeholder="Buscar en la carta…" autocomplete="off">
      <div class="tabs" id="gtabs" style="margin-top:10px"></div>
      <div class="chips" id="gchips"></div>
      <div class="plist" id="plist"></div>
    </section>
    <aside>
      <div class="card cart" style="position:static">
        <h3>Tu pedido</h3>
        <div id="cartLines"><p class="muted">Toca los productos para agregarlos.</p></div>
        <div class="sum"><span>Total</span><span id="cartTotal">$0.00</span></div>
        <label class="f">Nota para cocina (opcional)<textarea id="cartNotes" rows="2" maxlength="300" placeholder="Ej. sin cebolla"></textarea></label>
        <input type="text" id="hp" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
        <button class="btn gold" id="send" style="width:100%" disabled>Enviar a cocina</button>
        <p id="takeMsg" class="notice err" hidden></p>
      </div>
      <div class="card" style="margin-top:14px" id="mine">
        <h3>Tu cuenta</h3>
        <div id="mineList"><p class="muted">Aún no has pedido nada.</p></div>
        <div class="sum"><span>Consumo</span><span id="mineTotal">$0.00</span></div>
        <div class="pay-actions" style="margin-top:0">
          <button class="btn ghost" id="askBill" disabled>🔔 Pedir la cuenta</button>
          <button class="btn green" id="payCodi" disabled>💳 Pagar con CoDi</button>
        </div>
        <p class="muted" style="font-size:.85rem" id="mineMsg"></p>
      </div>
    </aside>
  </div>
  <script>
    window.PRODUCTS = <?= json_encode($pub, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    (function () {
      const t = <?= json_encode($mesa['token']) ?>;
      const money = n => '$' + Number(n || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const post = async (a, body) => {
        const r = await fetch('api/mesa.php?t=' + t + '&a=' + a, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body || {}) });
        const d = await r.json().catch(() => ({}));
        if (!r.ok) throw new Error(d.error || 'Algo salió mal. Inténtalo de nuevo.');
        return d;
      };
      window.TAKE_SEND = p => post('order', { ...p, website: document.getElementById('hp').value }).then(refresh);
      const msg = document.getElementById('mineMsg');
      async function refresh() {
        try {
          const d = await (await fetch('api/mesa.php?t=' + t + '&a=status', { cache: 'no-store' })).json();
          const list = document.getElementById('mineList');
          if (d.paid) { list.innerHTML = '<p class="notice ok">✅ Tu cuenta está pagada. ¡Gracias por venir a Lógica Café!</p>'; }
          else if (!d.comandas.length) { list.innerHTML = '<p class="muted">Aún no has pedido nada.</p>'; }
          else list.innerHTML = d.comandas.map(c => `<div class="cl"><div class="nm">${esc(c.items.join(', '))}</div><span class="chip ${c.status === 'lista' || c.status === 'entregada' ? 'green' : ''}">${esc(c.label)}</span></div>`).join('');
          document.getElementById('mineTotal').textContent = d.total_display;
          document.getElementById('askBill').disabled = d.total <= 0 || d.asked;
          document.getElementById('askBill').textContent = d.asked ? '🔔 Cuenta solicitada' : '🔔 Pedir la cuenta';
          document.getElementById('payCodi').disabled = d.total <= 0;
          const th = document.getElementById('thanks'); if (th && d.paid) th.textContent = '✅ ¡Pago recibido! Gracias por tu visita.';
        } catch (e) { /* reintenta */ }
      }
      document.getElementById('askBill').addEventListener('click', async () => { try { await post('ask_bill'); msg.textContent = 'Avisamos a tu mesero. En un momento te lleva la cuenta.'; refresh(); } catch (e) { msg.textContent = e.message; } });
      document.getElementById('payCodi').addEventListener('click', async () => { try { const d = await post('pay_codi'); location.href = d.url; } catch (e) { msg.textContent = e.message; } });
      refresh(); setInterval(refresh, 6000);
    })();
  </script>
  <script src="<?= asset('assets/js/staff.js') ?>"></script>
<?php endif; ?>
</main>
<footer class="st-foot">Con apoyo técnico de <a href="https://liminalcoded.com" target="_blank" rel="noopener">liminalcoded.com</a></footer>
</body>
</html>
