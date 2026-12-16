<?php
declare(strict_types=1);

// Encabezado, pie y barra inferior compartidos por las páginas públicas.

const ASSET_V = '5';

function cat_t(string $cat): string
{
    $map = [
        'Extras de bebida' => 'Drink extras', 'Café caliente' => 'Hot coffee', 'Café frío' => 'Iced coffee',
        'Frappé-Lattes' => 'Frappé-Lattes', 'Cold Foams' => 'Cold foams', 'Sin café · Calientes' => 'Coffee-free · Hot',
        'Sin café · Frías' => 'Coffee-free · Iced', 'Frappés (sin café)' => 'Frappés (coffee-free)', 'Sodas y refrescos' => 'Sodas & soft drinks',
        'Malteadas' => 'Milkshakes', 'Para compartir' => 'To share', 'Desayunos' => 'Breakfast', 'Chilaquiles' => 'Chilaquiles',
        'Extras para tu platillo' => 'Dish extras', 'Sándwiches y toast' => 'Sandwiches & toast', 'Croissants' => 'Croissants',
        'Chapatas' => 'Chapatas', 'Hamburguesas' => 'Burgers', 'Postres' => 'Desserts', 'Panadería artesanal' => 'Artisan bakery',
    ];
    return lang() === 'en' ? ($map[$cat] ?? $cat) : $cat;
}

/**
 * @param array{title:string,desc?:string,noindex?:bool,canonical?:string,og_image?:string,head?:string} $o
 */
function site_head(array $o): void
{
    $l = lang();
    customer(); // abre la sesión antes de imprimir (para el botón de cuenta)
    $title = $o['title'];
    $desc = $o['desc'] ?? t('meta_desc');
    $path = $o['canonical'] ?? '';
    $canonical = base_url($path) . ($l === 'en' ? (str_contains($path, '?') ? '&' : '?') . 'lang=en' : '');
    $og = $o['og_image'] ?? base_url('assets/img/og-image.jpg');
    ?><!doctype html>
<html lang="<?= $l === 'en' ? 'en' : 'es-MX' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if (!empty($o['noindex'])): ?>
<meta name="robots" content="noindex">
<?php else: ?>
<meta name="robots" content="index, follow, max-image-preview:large">
<link rel="canonical" href="<?= e($canonical) ?>">
<link rel="alternate" hreflang="es-MX" href="<?= e(base_url($path)) ?>">
<link rel="alternate" hreflang="en" href="<?= e(base_url($path) . (str_contains($path, '?') ? '&' : '?') . 'lang=en') ?>">
<link rel="alternate" hreflang="x-default" href="<?= e(base_url($path)) ?>">
<?php endif; ?>
<?php if (empty($o['noindex'])): ?><meta name="keywords" content="<?= e(t('meta_keywords')) ?>">
<meta name="geo.region" content="MX-PUE">
<meta name="geo.placename" content="Puebla">
<?php endif; ?>
<?php $gv = trim((string)(settings()['google_site_verification'] ?? '')); if ($gv !== ''): ?><meta name="google-site-verification" content="<?= e($gv) ?>">
<?php endif; ?>
<?php $bv = trim((string)(settings()['bing_site_verification'] ?? '')); if ($bv !== ''): ?><meta name="msvalidate.01" content="<?= e($bv) ?>">
<?php endif; ?>
<meta name="theme-color" content="#c9a961">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="Lógica Café">
<meta property="og:type" content="website">
<meta property="og:locale" content="<?= $l === 'en' ? 'en_US' : 'es_MX' ?>">
<meta property="og:site_name" content="Lógica Café">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($og) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($title) ?>">
<meta name="twitter:description" content="<?= e($desc) ?>">
<meta name="twitter:image" content="<?= e($og) ?>">
<link rel="icon" href="assets/img/icon-192.png" type="image/png">
<link rel="apple-touch-icon" href="assets/img/icon-192.png">
<link rel="manifest" href="manifest.webmanifest">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
<?= $o['head'] ?? '' ?>
</head>
<?php
}

function site_header(string $active, bool $isHome = false): void
{
    $me = customer();
    $nav = [
        'menu' => [$isHome ? '#menu' : './#menu', t('nav_menu')],
        'how' => [$isHome ? '#como' : './#como', t('nav_how')],
        'delivery' => [$isHome ? '#horario' : './#horario', t('nav_delivery')],
        'game' => ['juego.php', t('nav_game')],
    ];
    ?>
<body class="<?= $isHome ? 'page-home' : 'page-inner' ?>">
<a class="skip" href="<?= $isHome ? '#menu' : '#main' ?>"><?= e(t('skip')) ?></a>
<header class="topbar">
  <a class="brand" href="./" aria-label="Lógica Café"><img src="assets/img/logos/logo1.jpeg" alt="" width="42" height="42"><span>Lógica Café</span></a>
  <nav class="top-nav" aria-label="<?= e(t('nav_menu')) ?>">
    <?php foreach ($nav as $k => [$href, $label]): ?>
      <a href="<?= e($href) ?>" class="<?= $k === $active ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if (customer_is_admin()): ?>
    <a class="admin-btn" href="admin/" title="Panel de administración"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M19.4 13a7.5 7.5 0 0 0 0-2l2.1-1.6-2-3.5-2.5 1a7.6 7.6 0 0 0-1.7-1L15 3h-4l-.3 2.9a7.6 7.6 0 0 0-1.7 1l-2.5-1-2 3.5L6.6 11a7.5 7.5 0 0 0 0 2l-2.1 1.6 2 3.5 2.5-1a7.6 7.6 0 0 0 1.7 1L11 21h4l.3-2.9a7.6 7.6 0 0 0 1.7-1l2.5 1 2-3.5zM13 15.5a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7z"/></svg><span>Panel</span></a>
  <?php endif; ?>
  <a class="lang-btn" href="<?= e(lang_url(lang() === 'en' ? 'es' : 'en')) ?>" hreflang="<?= lang() === 'en' ? 'es' : 'en' ?>" title="<?= e(t('lang_switch')) ?>"><?= lang() === 'en' ? 'ES' : 'EN' ?></a>
  <a class="account-btn<?= $active === 'account' ? ' active' : '' ?>" href="cuenta.php">
    <?php if ($me && $me['picture']): ?>
      <img src="<?= e($me['picture']) ?>" alt="" width="28" height="28" referrerpolicy="no-referrer"><span><?= e(explode(' ', $me['name'] ?: $me['email'])[0]) ?></span>
    <?php elseif ($me): ?>
      <span class="avatar-ph" aria-hidden="true">🐱</span><span><?= e(explode(' ', $me['name'] ?: $me['email'])[0]) ?></span>
    <?php else: ?>
      <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4.4 0-8 2.2-8 5v3h16v-3c0-2.8-3.6-5-8-5z"/></svg><span><?= e(t('login')) ?></span>
    <?php endif; ?>
  </a>
  <?php if ($isHome): ?>
    <button class="cart-btn" id="openCart" aria-label="<?= e(t('cart_title')) ?>">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM5.2 4l.6 3H21l-2 8H7.4L4.3 2H1v2h3.2z"/></svg>
      <span id="cartCount">0</span>
    </button>
  <?php else: ?>
    <a class="cart-btn" href="./#carrito" aria-label="<?= e(t('cart_title')) ?>">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM5.2 4l.6 3H21l-2 8H7.4L4.3 2H1v2h3.2z"/></svg>
      <span class="js-cart-count">0</span>
    </a>
  <?php endif; ?>
</header>
<?php
    if (customer_is_admin()) {
        $c = q("SELECT SUM(pickup_date = CURDATE()) hoy, SUM(pickup_date = CURDATE() + INTERVAL 1 DAY) manana
                  FROM orders WHERE payment_status = 'approved' AND status NOT IN ('cancelado','entregado')")->fetch();
        $hoy = (int)($c['hoy'] ?? 0); $man = (int)($c['manana'] ?? 0);
        echo '<a class="owner-bar" href="admin/"><span class="owner-dot" aria-hidden="true"></span><span class="owner-txt"><strong>Modo dueño</strong> · '
            . $hoy . ' ' . ($hoy === 1 ? 'pedido' : 'pedidos') . ' hoy · ' . $man . ' mañana</span><span class="owner-go">Abrir panel →</span></a>';
    }
    echo '<div class="install-bar" id="installBar" hidden><img src="assets/img/icon-192.png" alt="" width="44" height="44">'
        . '<span class="install-txt"><strong>' . e(t('install_title')) . '</strong><small>' . e(t('install_sub')) . '</small></span>'
        . '<button type="button" class="btn btn-primary sm js-install">' . e(t('install_btn')) . '</button>'
        . '<button type="button" class="x js-install-dismiss" aria-label="' . e(t('not_now')) . '">×</button></div>';
    $ann = trim(setting_t('announcement'));
    if ($ann !== '') { echo '<div class="announcement" role="status">' . nl2br(e($ann)) . '</div>'; }
}

function site_footer(string $active, bool $isHome = false): void
{
    $s = settings();
    $wa = preg_replace('/\D/', '', (string)$s['whatsapp']);
    $waFull = $wa ? (strlen($wa) === 10 ? '52' . $wa : $wa) : '';
    $icon = fn($d) => '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path fill="currentColor" d="' . $d . '"/></svg>';
    $tabs = [
        'home' => ['./', t('nav_home'), 'M12 3 2 11h3v9h6v-6h2v6h6v-9h3z'],
        'menu' => [$isHome ? '#menu' : './#menu', t('nav_menu'), 'M4 6h16v2H4zm0 5h16v2H4zm0 5h16v2H4z'],
        'game' => ['juego.php', t('nav_game'), 'M7 6h10a5 5 0 0 1 0 10c-1.5 0-2.4-.8-3-2h-4c-.6 1.2-1.5 2-3 2A5 5 0 0 1 7 6zm0 3v2H5v2h2v2h2v-2h2v-2H9V9zm9 1a1 1 0 1 0 0 2 1 1 0 0 0 0-2zm2 2a1 1 0 1 0 0 2 1 1 0 0 0 0-2z'],
        'account' => ['cuenta.php', t('nav_account'), 'M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4.4 0-8 2.2-8 5v3h16v-3c0-2.8-3.6-5-8-5z'],
    ];
    ?>
<footer class="footer">
  <div class="checker" aria-hidden="true"></div>
  <div class="footer-inner">
    <img src="assets/img/logos/logo1.jpeg" alt="" width="64" height="64" loading="lazy">
    <p><strong><?= e($s['store_name']) ?></strong> · <?= e(setting_t('address')) ?></p>
    <p class="social">
      <?php if ($waFull): ?><a href="https://wa.me/<?= e($waFull) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
      <?php if ($s['uber_eats_url']): ?><a href="<?= e($s['uber_eats_url']) ?>" target="_blank" rel="noopener">Uber Eats</a><?php endif; ?>
      <?php if ($s['instagram']): ?><a href="<?= e($s['instagram']) ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
      <?php if ($s['facebook']): ?><a href="<?= e($s['facebook']) ?>" target="_blank" rel="noopener">Facebook</a><?php endif; ?>
    </p>
    <p class="footer-links"><a href="terminos.php"><?= e(t('terms')) ?></a> · <a href="terminos.php#privacidad"><?= e(t('privacy')) ?></a> · <a href="<?= e(lang_url(lang() === 'en' ? 'es' : 'en')) ?>"><?= e(t('lang_switch')) ?></a></p>
    <p><button class="btn btn-ghost sm js-install" hidden>📲 <?= e(t('install_btn')) ?></button></p>
    <p class="tiny">© <?= date('Y') ?> <?= e($s['store_name']) ?>. <?= e(t('footer_made')) ?> · Con apoyo técnico de <a href="https://liminalcoded.com" target="_blank" rel="noopener">liminalcoded.com</a></p>
  </div>
</footer>

<nav class="tabbar" aria-label="<?= e(t('nav_menu')) ?>">
  <?php foreach ($tabs as $k => [$href, $label, $d]): ?>
    <a href="<?= e($href) ?>" class="<?= $k === $active ? 'active' : '' ?>"><?= $icon($d) ?><span><?= e($label) ?></span></a>
  <?php endforeach; ?>
  <?php if ($isHome): ?>
    <button type="button" class="tab-cart" id="tabCart"><?= $icon('M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM5.2 4l.6 3H21l-2 8H7.4L4.3 2H1v2h3.2z') ?><span><?= e(t('nav_cart')) ?></span><b class="js-cart-count">0</b></button>
  <?php else: ?>
    <a href="./#carrito" class="tab-cart"><?= $icon('M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM5.2 4l.6 3H21l-2 8H7.4L4.3 2H1v2h3.2z') ?><span><?= e(t('nav_cart')) ?></span><b class="js-cart-count">0</b></a>
  <?php endif; ?>
</nav>
<div class="modal" id="installModal" hidden>
  <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="installTitle">
    <button class="x js-install-close" aria-label="<?= e(t('close')) ?>">×</button>
    <img src="assets/img/icon-192.png" alt="" width="72" height="72" class="round">
    <h3 id="installTitle"><?= e(t('install_how_t')) ?></h3>
    <p class="install-step" data-os="inapp">⚠️ <?= e(t('install_inapp')) ?></p>
    <p class="install-step" data-os="android">🤖 <?= e(t('install_android')) ?></p>
    <p class="install-step" data-os="ios">🍎 <?= e(t('install_ios_full')) ?></p>
    <p class="install-step" data-os="desktop">💻 <?= e(t('install_desktop')) ?></p>
    <button class="btn btn-primary btn-block js-install-close"><?= e(t('got_it')) ?></button>
  </div>
</div>
<script>window.SITE = <?= json_encode(['lang' => lang(), 'ios' => t('install_ios'), 'installed' => t('install_done')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<script src="<?= asset('assets/js/site.js') ?>" defer></script>
<?php
}
