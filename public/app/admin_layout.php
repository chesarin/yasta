<?php
declare(strict_types=1);

function admin_icon(string $k): string
{
    $d = [
        'index' => 'M4 4h16v4H4zm0 6h16v10H4zm3 3v2h10v-2z',
        'productos' => 'M12 2a5 5 0 0 1 5 5h3l-1 15H5L4 7h3a5 5 0 0 1 5-5zm0 2a3 3 0 0 0-3 3h6a3 3 0 0 0-3-3z',
        'horarios' => 'M12 2a10 10 0 1 1 0 20 10 10 0 0 1 0-20zm1 5h-2v6l5 3 1-1.7-4-2.3z',
        'tienda' => 'M4 4h16l1 5a3 3 0 0 1-5 2 3 3 0 0 1-4 0 3 3 0 0 1-4 0 3 3 0 0 1-5-2zm1 9h14v7H5z',
        'recetario' => 'M6 2h11a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zm2 4v2h8V6zm0 4v2h8v-2zm0 4v2h5v-2z',
    ][$k] ?? '';
    return '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="' . $d . '"/></svg>';
}

function admin_header(string $title, string $active): void
{
    $nav = [
        'index' => ['index.php', 'Pedidos'],
        'productos' => ['productos.php', 'Productos'],
        'horarios' => ['horarios.php', 'Horarios'],
        'tienda' => ['tienda.php', 'Tienda'],
        'recetario' => ['recetario.php', 'Recetas'],
    ];
    $me = customer();
    ?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#3a3028">
<title><?= e($title) ?> · Admin Lógica Café</title>
<link rel="icon" href="../assets/img/icon-192.png" type="image/png">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../<?= asset('assets/css/style.css') ?>">
<link rel="stylesheet" href="../<?= asset('assets/css/admin.css') ?>">
</head>
<body class="admin">
<header class="admin-top">
  <a class="admin-brand" href="index.php"><img src="../assets/img/logos/logo5.jpeg" alt="" width="38" height="38"><span>Lógica Café <small>Panel</small></span></a>
  <nav class="admin-nav" aria-label="Secciones del panel">
    <?php foreach ($nav as $k => [$href, $label]): ?>
      <a href="<?= $href ?>" class="<?= $k === $active ? 'active' : '' ?>"><?= admin_icon($k) ?><span><?= $label ?></span></a>
    <?php endforeach; ?>
  </nav>
  <div class="admin-right">
    <a class="admin-store" href="../">← <span>Tienda</span></a>
    <?php if ($me && $me['picture']): ?><img class="admin-avatar" src="<?= e($me['picture']) ?>" alt="" width="32" height="32" referrerpolicy="no-referrer" title="<?= e($me['email']) ?>"><?php endif; ?>
    <a class="admin-logout" href="logout.php" title="Cerrar sesión" onclick="return confirm('¿Cerrar sesión? También saldrás de la tienda en este dispositivo.')"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M10 3h9a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-9v-2h9V5h-9zm1 5 1.4 1.4L10.8 11H17v2h-6.2l1.6 1.6L11 16l-4-4z"/></svg><span>Salir</span></a>
  </div>
</header>
<main class="container admin-main">
<?php
    if (!empty($_SESSION['flash'])) {
        echo '<div class="notice notice-ok flash">' . e($_SESSION['flash']) . '</div>';
        unset($_SESSION['flash']);
    }
}

function admin_footer(): void
{
    echo "</main>\n</body>\n</html>";
}

function flash(string $msg): void
{
    admin_session_start();
    $_SESSION['flash'] = $msg;
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}
