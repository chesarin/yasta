<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$u = require_staff();
// Cada rol aterriza en su pantalla; el administrador ve un resumen con accesos.
if ($u['role'] === 'mesero') { header('Location: mesero.php'); exit; }
if ($u['role'] === 'cocina') { header('Location: cocina.php'); exit; }
require dirname(__DIR__) . '/app/staff_layout.php';
staff_head('Inicio', $u, 'home');
?>
<h1>Hola, <?= e($u['name']) ?></h1>
<div class="tables">
  <a class="tbl" href="mesero.php"><h3>🍽️ Mesas</h3><span class="muted">Tomar pedidos y cuentas</span></a>
  <a class="tbl" href="cocina.php"><h3>👨‍🍳 Cocina</h3><span class="muted">Comandas en pantalla</span></a>
  <a class="tbl" href="mesas.php"><h3>🔳 QR de mesas</h3><span class="muted">Imprimir códigos por mesa</span></a>
  <a class="tbl" href="personal.php"><h3>👥 Personal</h3><span class="muted">Cuentas de meseros y cocina</span></a>
  <a class="tbl" href="../admin/"><h3>⚙️ Panel</h3><span class="muted">Pedidos en línea y carta</span></a>
</div>
<?php staff_foot($u);
