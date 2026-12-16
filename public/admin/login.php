<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/auth.php';

if (admin_user()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (login_throttled()) {
        $error = 'Demasiados intentos. Espera 15 minutos.';
    } elseif (isset($_POST['credential'])) {
        $profile = google_token_info((string)$_POST['credential']);
        if ($profile && is_admin_email($profile['email'])) {
            customer_login($profile);            // también quedas conectado en la tienda
            admin_login_as($profile['email'], 'google');
            json_out(['ok' => true]);
        }
        login_failed();
        json_out(['error' => 'Esa cuenta de Google no tiene acceso al panel.'], 403);
    } elseif (!password_login_enabled()) {
        login_failed();
        $error = 'El acceso con contraseña está desactivado. Entra con tu cuenta de Google.';
    } else {
        $hash = (string)cfg('admin_password_hash', '');
        $user = strtolower(trim((string)($_POST['user'] ?? '')));
        $okUser = $user !== '' && $user === strtolower((string)cfg('admin_user', 'admin'));
        if ($hash !== '' && $okUser && password_verify((string)($_POST['password'] ?? ''), $hash)) {
            admin_login_as($user, 'password');
            header('Location: index.php');
            exit;
        }
        login_failed();
        usleep(600000);
        $error = 'Usuario o contraseña incorrectos.';
    }
}
$clientId = (string)cfg('google_client_id', '');
$signedAs = customer();
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Entrar · Admin Lógica Café</title>
<link rel="icon" href="../assets/img/logos/logo1.jpeg">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../<?= asset('assets/css/style.css') ?>">
<link rel="stylesheet" href="../<?= asset('assets/css/admin.css') ?>">
<?php if ($clientId): ?><script src="https://accounts.google.com/gsi/client" async defer></script><?php endif; ?>
</head>
<body class="admin login-page">
<div class="login-box">
  <img src="../assets/img/logos/logo5.jpeg" alt="" width="120" height="120" class="round">
  <h1>Panel de Lógica Café</h1>
  <p class="muted">Pedidos, horarios y productos</p>

  <?php if ($error): ?><p class="notice notice-error"><?= e($error) ?></p><?php endif; ?>
  <p id="gErr" class="notice notice-error" hidden></p>

  <?php if ($signedAs): ?>
    <p class="notice notice-warn">Estás conectado como <strong><?= e($signedAs['email']) ?></strong>, que no tiene acceso al panel. Entra con la cuenta de la dueña/dueño.</p>
  <?php endif; ?>

  <?php if ($clientId): ?>
    <p>Solo la cuenta de Google autorizada puede entrar.</p>
    <div id="g_id_onload" data-client_id="<?= e($clientId) ?>" data-callback="onGoogle" data-auto_prompt="false" data-ux_mode="popup"></div>
    <div class="g_id_signin" data-type="standard" data-shape="pill" data-theme="filled_black" data-text="signin_with" data-size="large" data-locale="es"></div>
  <?php endif; ?>

  <?php if (password_login_enabled()): ?>
    <p class="or"><span>o</span></p>
    <form method="post" class="login-form">
      <?= csrf_field() ?>
      <label class="field"><span>Usuario</span><input name="user" autocomplete="username" required></label>
      <label class="field"><span>Contraseña</span><input name="password" type="password" autocomplete="current-password" required></label>
      <button class="btn btn-primary btn-block">Entrar</button>
    </form>
  <?php endif; ?>
  <p class="tiny"><a href="../">← Volver a la tienda</a></p>
</div>
<script>
function onGoogle(resp) {
  const body = new URLSearchParams({ credential: resp.credential, csrf: <?= json_encode(csrf_token()) ?> });
  fetch('login.php', { method: 'POST', body }).then(r => r.json()).then(j => {
    if (j.ok) location.href = 'index.php';
    else { const e = document.getElementById('gErr'); e.textContent = j.error || 'No se pudo iniciar sesión.'; e.hidden = false; }
  }).catch(() => { const e = document.getElementById('gErr'); e.textContent = 'Error de conexión.'; e.hidden = false; });
}
</script>
</body>
</html>
