<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/staff_layout.php';
$u = require_staff(['mesero']);
staff_head('Mesas', $u, 'mesero');
?>
<h1>Mesas</h1>
<p class="muted">Toca una mesa para tomar el pedido o ver su cuenta. Se actualiza sola.</p>
<div class="tables" id="tables" aria-live="polite">
  <?php foreach (tables_overview() as $t): ?>
    <a class="tbl <?= $t['busy'] ? 'busy' : '' ?> <?= $t['ready'] ? 'ready' : '' ?> <?= $t['asked'] ? 'asked' : '' ?>" href="tomar.php?mesa=<?= (int)$t['id'] ?>">
      <h3><?= e($t['label']) ?></h3>
      <?php if ($t['busy']): ?><span class="tot"><?= money($t['total']) ?></span><?php else: ?><span class="muted">Libre</span><?php endif; ?>
    </a>
  <?php endforeach; ?>
</div>
<?php staff_foot($u);
