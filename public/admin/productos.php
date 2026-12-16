<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/auth.php';
require dirname(__DIR__) . '/app/admin_layout.php';
require_admin();

function save_upload(array $f): ?string
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return null; }
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 8 * 1024 * 1024) {
        throw new RuntimeException('La imagen no se pudo subir (máximo 8 MB).');
    }
    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if (!$ext) { throw new RuntimeException('La imagen debe ser JPG, PNG o WEBP.'); }

    $dir = dirname(__DIR__) . '/uploads';
    if (!is_dir($dir)) { mkdir($dir, 0755, true); }
    $name = date('Ymd') . '-' . bin2hex(random_bytes(6));

    // Reducir a 1200 px si GD está disponible
    if (function_exists('imagecreatetruecolor') && max($info[0], $info[1]) > 1200) {
        $src = match ($ext) { 'jpg' => @imagecreatefromjpeg($f['tmp_name']), 'png' => @imagecreatefrompng($f['tmp_name']), 'webp' => @imagecreatefromwebp($f['tmp_name']) };
        if ($src) {
            $r = 1200 / max($info[0], $info[1]);
            $w = (int)round($info[0] * $r); $h = (int)round($info[1] * $r);
            $dst = imagecreatetruecolor($w, $h);
            imagealphablending($dst, false); imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);
            $ok = $ext === 'png' ? imagepng($dst, "$dir/$name.png", 8) : imagejpeg($dst, "$dir/$name.jpg", 85);
            if ($ok) { return 'uploads/' . $name . ($ext === 'png' ? '.png' : '.jpg'); }
        }
    }
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name.$ext")) {
        throw new RuntimeException('No se pudo guardar la imagen.');
    }
    return "uploads/$name.$ext";
}

$editing = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'save') {
            $name = trim(mb_substr((string)$_POST['name'], 0, 120));
            $price = (float)str_replace(['$', ','], '', (string)$_POST['price']);
            if ($name === '' || $price <= 0) { throw new RuntimeException('Escribe el nombre y un precio mayor a 0.'); }
            $en = [
                trim(mb_substr((string)($_POST['name_en'] ?? ''), 0, 120)),
                trim((string)($_POST['description_en'] ?? '')),
                trim((string)($_POST['options_en'] ?? '')),
            ];
            $data = [
                trim(mb_substr((string)$_POST['category'], 0, 80)) ?: 'General',
                $name,
                trim((string)$_POST['description']),
                round($price, 2),
                trim((string)$_POST['options']),
                trim(mb_substr((string)$_POST['note_label'], 0, 160)),
                isset($_POST['active']) ? 1 : 0,
                isset($_POST['sold_out']) ? 1 : 0,
                (int)$_POST['sort_order'],
            ];
            $img = save_upload($_FILES['image'] ?? []);
            if ($id) {
                q('UPDATE products SET category=?, name=?, description=?, price=?, options=?, note_label=?, active=?, sold_out=?, sort_order=?, updated_at=? WHERE id=?', [...$data, now_str(), $id]);
            } else {
                q('INSERT INTO products (category, name, description, price, options, note_label, active, sold_out, sort_order, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [...$data, now_str(), now_str()]);
                $id = (int)db()->lastInsertId();
            }
            q('UPDATE products SET name_en = ?, description_en = ?, options_en = ? WHERE id = ?', [...$en, $id]);
            if ($img) { q('UPDATE products SET image = ? WHERE id = ?', [$img, $id]); }
            if (isset($_POST['remove_image'])) { q("UPDATE products SET image = '' WHERE id = ?", [$id]); }
            flash('Producto guardado.');
        } elseif ($action === 'toggle_sold') {
            q('UPDATE products SET sold_out = 1 - sold_out, updated_at = ? WHERE id = ?', [now_str(), $id]);
            flash('Disponibilidad actualizada.');
        } elseif ($action === 'toggle_active') {
            q('UPDATE products SET active = 1 - active, updated_at = ? WHERE id = ?', [now_str(), $id]);
            flash('Visibilidad actualizada.');
        } elseif ($action === 'delete') {
            q('UPDATE products SET deleted = 1, active = 0, updated_at = ? WHERE id = ?', [now_str(), $id]);
            flash('Producto eliminado.');
        }
        redirect('productos.php');
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
        $editing = $_POST + ['id' => $id, 'image' => ''];
    }
}

if (!$editing && isset($_GET['edit'])) {
    $editing = q('SELECT * FROM products WHERE id = ? AND deleted = 0', [(int)$_GET['edit']])->fetch() ?: null;
}
if (!$editing && isset($_GET['new'])) {
    $editing = ['id' => 0, 'category' => '', 'name' => '', 'description' => '', 'price' => '', 'options' => '', 'note_label' => '', 'name_en' => '', 'description_en' => '', 'options_en' => '', 'image' => '', 'active' => 1, 'sold_out' => 0, 'sort_order' => 100];
}

$products = q('SELECT * FROM products WHERE deleted = 0 ORDER BY sort_order, id')->fetchAll();
$categories = array_values(array_unique(array_column($products, 'category')));

admin_header('Productos', 'productos');
if ($error): ?><p class="notice notice-error"><?= e($error) ?></p><?php endif;

if ($editing): ?>
  <h1><?= $editing['id'] ? 'Editar producto' : 'Nuevo producto' ?></h1>
  <form method="post" enctype="multipart/form-data" class="panel form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">
    <label class="field"><span>Nombre</span><input name="name" value="<?= e($editing['name']) ?>" required maxlength="120"></label>
    <label class="field"><span>Precio (MXN)</span><input name="price" value="<?= e($editing['price']) ?>" inputmode="decimal" required></label>
    <label class="field"><span>Categoría</span>
      <input name="category" value="<?= e($editing['category']) ?>" list="cats" maxlength="80" placeholder="Ej. Café caliente">
      <datalist id="cats"><?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
    </label>
    <label class="field"><span>Orden (menor = primero)</span><input name="sort_order" type="number" value="<?= (int)$editing['sort_order'] ?>"></label>
    <label class="field span2"><span>Descripción</span><textarea name="description" rows="2"><?= e($editing['description']) ?></textarea></label>
    <label class="field"><span>Sabores / opciones (uno por línea, el cliente elige uno)</span><textarea name="options" rows="4" placeholder="Vainilla&#10;Avellana"><?= e($editing['options']) ?></textarea></label>
    <label class="field"><span>Pedir nota al cliente (ej. para cajas). Deja vacío si no aplica.</span><input name="note_label" value="<?= e($editing['note_label']) ?>" placeholder="Escribe los sabores que quieres en tu caja"></label>
    <details class="span2 en-box" <?= !empty($editing['name_en']) ? '' : 'open' ?>>
      <summary>🇺🇸 Versión en inglés (para clientes que ven la página en inglés)</summary>
      <div class="form-grid">
        <label class="field"><span>Nombre en inglés</span><input name="name_en" value="<?= e($editing['name_en'] ?? '') ?>" maxlength="120"></label>
        <label class="field"><span>Sabores en inglés (mismo orden, uno por línea)</span><textarea name="options_en" rows="3"><?= e($editing['options_en'] ?? '') ?></textarea></label>
        <label class="field span2"><span>Descripción en inglés</span><textarea name="description_en" rows="2"><?= e($editing['description_en'] ?? '') ?></textarea></label>
      </div>
    </details>
    <div class="field span2">
      <span>Foto</span>
      <?php if (!empty($editing['image'])): ?>
        <div class="img-row"><img src="../<?= e($editing['image']) ?>" alt="" class="thumb lg"><label class="check"><input type="checkbox" name="remove_image"> Quitar foto</label></div>
      <?php endif; ?>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
    </div>
    <label class="check"><input type="checkbox" name="active" <?= !empty($editing['active']) ? 'checked' : '' ?>> Visible en la tienda</label>
    <label class="check"><input type="checkbox" name="sold_out" <?= !empty($editing['sold_out']) ? 'checked' : '' ?>> Agotado</label>
    <div class="span2 actions">
      <button class="btn btn-primary">Guardar</button>
      <a class="btn btn-ghost" href="productos.php">Cancelar</a>
    </div>
  </form>
<?php else: ?>
  <div class="toolbar">
    <h1>Productos</h1>
    <a class="btn btn-primary" href="?new=1">+ Nuevo producto</a>
  </div>
  <div class="panel table-wrap">
    <table class="tbl">
      <thead><tr><th></th><th>Producto</th><th>Precio</th><th>Estado</th><th></th></tr></thead>
      <tbody>
      <?php $lastCat = null; foreach ($products as $p): ?>
        <?php if ($p['category'] !== $lastCat): $lastCat = $p['category']; ?>
          <tr class="cat-row"><td colspan="5"><?= e($p['category']) ?></td></tr>
        <?php endif; ?>
        <tr class="<?= $p['active'] ? '' : 'dim' ?>">
          <td class="p-img"><?php if ($p['image']): ?><img src="../<?= e($p['image']) ?>" alt="" class="thumb"><?php else: ?><span class="thumb thumb-ph">🍪</span><?php endif; ?></td>
          <td class="p-name"><strong><?= e($p['name']) ?></strong><?php if ($p['options']): ?><br><small class="muted"><?= e(implode(' · ', product_options($p))) ?></small><?php endif; ?></td>
          <td class="p-price"><?= money($p['price']) ?><br><small class="muted">web <?= money(web_price($p['price'])) ?></small></td>
          <td class="p-state">
            <?= $p['active'] ? '' : '<span class="pill">Oculto</span>' ?>
            <?= $p['sold_out'] ? '<span class="pill pay-rejected">Agotado</span>' : ($p['active'] ? '<span class="pill pay-approved">Disponible</span>' : '') ?>
          </td>
          <td class="row-actions">
            <a class="btn btn-ghost sm" href="?edit=<?= (int)$p['id'] ?>">Editar</a>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="toggle_sold">
              <button class="btn btn-ghost sm"><?= $p['sold_out'] ? 'Hay de nuevo' : 'Marcar agotado' ?></button></form>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="toggle_active">
              <button class="btn btn-ghost sm"><?= $p['active'] ? 'Ocultar' : 'Mostrar' ?></button></form>
            <form method="post" onsubmit="return confirm('¿Eliminar «<?= e(addslashes($p['name'])) ?>» del menú?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="action" value="delete">
              <button class="btn btn-danger sm">Eliminar</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif;
admin_footer();
