<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/auth.php';
require dirname(__DIR__) . '/app/admin_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        q('DELETE FROM recipes WHERE id = ?', [$id]);
        flash('Receta eliminada.');
    } else {
        $data = [
            trim(mb_substr((string)$_POST['title'], 0, 160)) ?: 'Receta sin nombre',
            trim(mb_substr((string)$_POST['yield_text'], 0, 80)),
            trim((string)$_POST['ingredients']),
            trim((string)$_POST['steps']),
            (int)($_POST['sort_order'] ?? 0),
            now_str(),
        ];
        if ($id) {
            q('UPDATE recipes SET title=?, yield_text=?, ingredients=?, steps=?, sort_order=?, updated_at=? WHERE id=?', [...$data, $id]);
        } else {
            q('INSERT INTO recipes (title, yield_text, ingredients, steps, sort_order, updated_at) VALUES (?,?,?,?,?,?)', $data);
        }
        flash('Receta guardada.');
    }
    redirect('recetario.php');
}

$edit = null;
if (isset($_GET['edit'])) { $edit = q('SELECT * FROM recipes WHERE id = ?', [(int)$_GET['edit']])->fetch() ?: null; }
if (isset($_GET['new'])) { $edit = ['id' => 0, 'title' => '', 'yield_text' => '', 'ingredients' => '', 'steps' => '', 'sort_order' => 100]; }
$recipes = q('SELECT * FROM recipes ORDER BY sort_order, id')->fetchAll();
$lines = fn($t) => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$t)), 'strlen'));

admin_header('Recetario', 'recetario');
if ($edit): ?>
  <h1><?= $edit['id'] ? 'Editar receta' : 'Nueva receta' ?></h1>
  <form method="post" class="panel form-grid">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    <label class="field"><span>Nombre</span><input name="title" value="<?= e($edit['title']) ?>" required></label>
    <label class="field"><span>Rinde</span><input name="yield_text" value="<?= e($edit['yield_text']) ?>" placeholder="Ej. 3 kg"></label>
    <label class="field"><span>Ingredientes (uno por línea)</span><textarea name="ingredients" rows="12"><?= e($edit['ingredients']) ?></textarea></label>
    <label class="field"><span>Procedimiento (un paso por línea)</span><textarea name="steps" rows="12"><?= e($edit['steps']) ?></textarea></label>
    <label class="field"><span>Orden</span><input type="number" name="sort_order" value="<?= (int)$edit['sort_order'] ?>"></label>
    <div class="span2 actions"><button class="btn btn-primary">Guardar</button> <a class="btn btn-ghost" href="recetario.php">Cancelar</a></div>
  </form>
<?php else: ?>
  <div class="toolbar"><h1>Recetario interno</h1><div><a class="btn btn-ghost" href="#" onclick="print();return false">Imprimir</a> <a class="btn btn-primary" href="?new=1">+ Nueva receta</a></div></div>
  <p class="tiny">Privado: solo se ve dentro del panel, nunca en la tienda.</p>
  <?php foreach ($recipes as $r): ?>
    <article class="panel recipe">
      <header class="toolbar">
        <h2><?= e($r['title']) ?> <?php if ($r['yield_text']): ?><span class="pill">Rinde: <?= e($r['yield_text']) ?></span><?php endif; ?></h2>
        <div class="row-actions no-print">
          <a class="btn btn-ghost sm" href="?edit=<?= (int)$r['id'] ?>">Editar</a>
          <form method="post" onsubmit="return confirm('¿Eliminar esta receta?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-danger sm">Eliminar</button></form>
        </div>
      </header>
      <div class="recipe-cols">
        <div class="ingredients"><h3>Ingredientes</h3><ul><?php foreach ($lines($r['ingredients']) as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul></div>
        <div><h3>Procedimiento</h3><ol><?php foreach ($lines($r['steps']) as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ol></div>
      </div>
    </article>
  <?php endforeach; ?>
<?php endif;
admin_footer();
