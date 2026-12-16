<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/staff_layout.php';
$u = require_staff(['cocina']);
staff_head('Cocina', $u, 'cocina');
?>
<div class="kbar">
  <h1 style="margin:0">Comandas</h1>
  <button class="btn ghost sm" id="screenMode">🖥️ Modo pantalla</button>
  <label class="chip" style="cursor:pointer"><input type="checkbox" id="autoPrint"> Imprimir comandas nuevas automáticamente</label>
  <label class="chip" style="cursor:pointer"><input type="checkbox" id="sound" checked> 🔔 Sonido</label>
  <span class="muted" id="kStatus">Conectando…</span>
</div>
<div class="board" id="board">
  <section class="col nueva"><h2>🆕 Nuevas <span class="chip" id="cn-nueva">0</span></h2><div id="col-nueva"></div></section>
  <section class="col preparando"><h2>🔥 En preparación <span class="chip" id="cn-preparando">0</span></h2><div id="col-preparando"></div></section>
  <section class="col lista"><h2>✅ Listas <span class="chip" id="cn-lista">0</span></h2><div id="col-lista"></div></section>
</div>
<iframe id="printFrame" title="Impresión" style="position:absolute;width:0;height:0;border:0" aria-hidden="true"></iframe>
<?php staff_foot($u);
