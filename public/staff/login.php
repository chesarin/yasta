<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

if (staff_user()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (login_throttled()) {
        $error = 'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.';
    } elseif (staff_login((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''))) {
        header('Location: index.php');
        exit;
    } else {
        login_failed();
        $error = 'Correo o contraseña incorrectos.';
    }
}
$demo = (bool)cfg('demo_accounts', false);
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#3a3028">
<title>Entrar · Personal Lógica Café</title>
<link rel="manifest" href="manifest.webmanifest">
<link rel="icon" href="../assets/img/icon-192.png" type="image/png">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../<?= asset('assets/css/staff.css') ?>">
</head>
<body class="staff">
<main class="login-wrap">
  <div class="card">
    <div style="text-align:center"><img src="../assets/img/icon-192.png" width="84" height="84" alt="" style="border-radius:50%"></div>
    <h1 style="text-align:center">Personal Lógica Café</h1>
    <p class="muted" style="text-align:center;margin-top:-6px">Meseros y cocina</p>
    <?php if ($error): ?><p class="notice err" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" autocomplete="on">
      <?= csrf_field() ?>
      <label class="f">Correo<input type="email" name="email" autocomplete="username" required autofocus></label>
      <label class="f">Contraseña<input type="password" name="password" autocomplete="current-password" required></label>
      <button class="btn gold" style="width:100%;margin-top:8px">Entrar</button>
    </form>
    <?php if ($demo): ?>
    <div class="demo-box notice">
      <strong>🧪 Cuentas de prueba (demo del hackatón)</strong>
      <table>
        <tr><td>Mesero</td><td><code>mesero@logicacafe.test</code></td><td><code>Mesero2026!</code></td></tr>
        <tr><td>Cocina</td><td><code>cocina@logicacafe.test</code></td><td><code>Cocina2026!</code></td></tr>
        <tr><td>Admin</td><td><code>admin@logicacafe.test</code></td><td><code>Admin2026!</code></td></tr>
      </table>
      <small>Datos ficticios para probar. En un negocio real se desactivan.</small>
    </div>
    <?php endif; ?>
  </div>
  <p class="st-foot">Con apoyo técnico de <a href="https://liminalcoded.com" target="_blank" rel="noopener">liminalcoded.com</a></p>
</main>
</body>
</html>
