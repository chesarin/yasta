<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/staff_layout.php';
$u = require_staff(['admin']);

$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');
    if ($act === 'add') {
        $name = trim(mb_substr((string)($_POST['name'] ?? ''), 0, 80));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $pass = (string)($_POST['password'] ?? '');
        $role = (string)($_POST['role'] ?? 'mesero');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $err = 'Escribe un nombre y un correo válido.'; }
        elseif (strlen($pass) < 8) { $err = 'La contraseña debe tener al menos 8 caracteres.'; }
        elseif (!isset(STAFF_ROLES[$role])) { $err = 'Rol no válido.'; }
        elseif ((int)q('SELECT COUNT(*) FROM staff WHERE email = ?', [$email])->fetchColumn()) { $err = 'Ese correo ya existe.'; }
        else {
            q('INSERT INTO staff (name, email, pass_hash, role, created_at) VALUES (?,?,?,?,?)', [$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role, now_str()]);
            $msg = 'Cuenta creada.';
        }
    } elseif ($act === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id !== (int)$u['id']) { q('UPDATE staff SET active = 1 - active WHERE id = ?', [$id]); $msg = 'Cuenta actualizada.'; }
    } elseif ($act === 'password') {
        $pass = (string)($_POST['password'] ?? '');
        if (strlen($pass) < 8) { $err = 'La contraseña debe tener al menos 8 caracteres.'; }
        else { q('UPDATE staff SET pass_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), (int)($_POST['id'] ?? 0)]); $msg = 'Contraseña cambiada.'; }
    }
}
$rows = q('SELECT * FROM staff ORDER BY role, name')->fetchAll();
staff_head('Personal', $u, 'personal');
?>
<h1>Personal</h1>
<?php if ($msg): ?><p class="notice ok"><?= e($msg) ?></p><?php endif; ?>
<?php if ($err): ?><p class="notice err"><?= e($err) ?></p><?php endif; ?>
<table class="simple">
  <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['name']) ?> <?= $r['is_demo'] ? '<span class="chip blue">prueba</span>' : '' ?></td>
      <td><?= e($r['email']) ?></td>
      <td><?= e(STAFF_ROLES[$r['role']] ?? $r['role']) ?></td>
      <td><?= $r['active'] ? '<span class="chip green">Activa</span>' : '<span class="chip red">Desactivada</span>' ?></td>
      <td>
        <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn ghost sm"><?= $r['active'] ? 'Desactivar' : 'Activar' ?></button></form>
        <form method="post" style="display:inline-flex;gap:4px"><?= csrf_field() ?><input type="hidden" name="act" value="password"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input class="in" style="width:150px;margin:0;padding:6px 8px" type="password" name="password" placeholder="Nueva contraseña" minlength="8"><button class="btn ghost sm">Cambiar</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<form method="post" class="card" style="margin-top:18px;max-width:520px">
  <?= csrf_field() ?><input type="hidden" name="act" value="add">
  <h3>Nueva cuenta</h3>
  <label class="f">Nombre<input name="name" maxlength="80" required></label>
  <label class="f">Correo<input type="email" name="email" maxlength="160" required></label>
  <label class="f">Contraseña (mínimo 8)<input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
  <label class="f">Rol<select name="role"><?php foreach (STAFF_ROLES as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></label>
  <button class="btn gold">Crear cuenta</button>
</form>
<?php staff_foot($u);
