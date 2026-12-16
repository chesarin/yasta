<?php
declare(strict_types=1);

/** Encabezado común de las pantallas del personal (instalable como app). */
function staff_head(string $title, array $user, string $active = ''): void
{
    $nav = [];
    if (in_array($user['role'], ['mesero', 'admin'], true)) { $nav['mesero'] = ['mesero.php', 'Mesas']; }
    if (in_array($user['role'], ['cocina', 'admin'], true)) { $nav['cocina'] = ['cocina.php', 'Cocina']; }
    if ($user['role'] === 'admin') { $nav['mesas'] = ['mesas.php', 'QR de mesas']; $nav['personal'] = ['personal.php', 'Personal']; }
    ?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#3a3028">
<title><?= e($title) ?> · Personal Lógica Café</title>
<link rel="manifest" href="manifest.webmanifest">
<link rel="icon" href="../assets/img/icon-192.png" type="image/png">
<link rel="apple-touch-icon" href="../assets/img/icon-192.png">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../<?= asset('assets/css/staff.css') ?>">
</head>
<body class="staff page-<?= e($active) ?>">
<header class="st-top">
  <a class="st-brand" href="index.php"><img src="../assets/img/icon-192.png" alt="" width="34" height="34"><span>Lógica Café <small><?= e(STAFF_ROLES[$user['role']] ?? '') ?></small></span></a>
  <nav class="st-nav" aria-label="Secciones">
    <?php foreach ($nav as $k => [$href, $label]): ?><a href="<?= $href ?>" class="<?= $k === $active ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?>
  </nav>
  <div class="st-right">
    <button type="button" class="st-install" id="stInstall" hidden>📲 Instalar app</button>
    <span class="st-who"><?= e($user['name']) ?></span>
    <a class="st-out" href="logout.php">Salir</a>
  </div>
</header>
<main class="st-main">
<?php
}

function staff_foot(array $user): void
{
    ?></main>
<footer class="st-foot">Con apoyo técnico de <a href="https://liminalcoded.com" target="_blank" rel="noopener">liminalcoded.com</a> · Hackatón México 2026 · Equipo 5 chiles</footer>
<script>window.STAFF = <?= json_encode(['csrf' => csrf_token(), 'role' => $user['role']], JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="../<?= asset('assets/js/staff.js') ?>"></script>
</body>
</html>
<?php
}
