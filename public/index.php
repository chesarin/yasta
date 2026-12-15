<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

$s = settings();
lang(); // fija la cookie de idioma antes de imprimir
$me = customer();
$products = products_active();
$cats = categories_ordered($products);
[$openNow, $closedMsg] = ordering_open_now();
$wa = preg_replace('/\D/', '', (string)$s['whatsapp']);
$waFull = $wa ? (strlen($wa) === 10 ? '52' . $wa : $wa) : '';
$points = array_values(array_filter(array_map('trim', (array)$s['delivery_points']), 'strlen'));
$pct = web_discount_pct();
$pctTxt = rtrim(rtrim(number_format($pct, 1), '0'), '.');
$uber = (string)$s['uber_eats_url'];

// Los premios del cliente se cargan al abrir el carrito (api/cuenta.php), así siempre están al día.

$publicProducts = array_map(fn($p) => [
    'id' => (int)$p['id'],
    'name' => p_t($p, 'name'),
    'price' => web_price($p['price']),
    'base' => (float)$p['price'],
    'options' => array_map(fn($v, $k) => ['value' => $k, 'label' => $v], p_options($p), array_keys(p_options($p))),
    'note_label' => $p['note_label'] !== '' ? (lang() === 'en' ? t('box_note') : $p['note_label']) : '',
    'image' => $p['image'],
    'sold_out' => (bool)$p['sold_out'],
], $products);

$jsT = [];
foreach (['rewards_h', 'use_free_cookie', 'use_mini', 'free_flavor', 'rewards_progress', 'rewards_cookie_ready', 'rewards_mini_ready', 'added', 'add_to_cart', 'cart_empty', 'product_1', 'products_n', 'you_save', 'loading', 'no_slots', 'err_conn', 'err_empty', 'err_slot', 'err_name', 'err_phone', 'err_email', 'err_point_other', 'err_generic', 'preparing', 'pay_btn', 'details_opt', 'details_req', 'details_ph', 'details_ph_other', 'hello', 'google_err', 'free_cookie_item', 'mini_item', 'less', 'more'] as $k) {
    $jsT[$k] = t($k);
}

// ---- Datos estructurados (Google) ----
$dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$hoursLd = [];
foreach ($s['hours'] as $w => $h) {
    if (!empty($h['open'])) {
        $hoursLd[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'https://schema.org/' . $dayNames[(int)$w], 'opens' => $h['start'], 'closes' => $h['end']];
    }
}
$menuLd = [];
foreach ($cats as $cat => $items) {
    $menuLd[] = ['@type' => 'MenuSection', 'name' => cat_t($cat), 'hasMenuItem' => array_map(fn($p) => array_filter([
        '@type' => 'MenuItem',
        'name' => p_t($p, 'name'),
        'description' => p_t($p, 'description') ?: null,
        'image' => $p['image'] ? base_url($p['image']) : null,
        'offers' => ['@type' => 'Offer', 'price' => number_format(web_price($p['price']), 2, '.', ''), 'priceCurrency' => 'MXN', 'availability' => $p['sold_out'] ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock'],
    ]), $items)];
}
$prices = array_map(fn($p) => web_price($p['price']), $products);
$ld = array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'CafeOrCoffeeShop',
    '@id' => base_url('') . '#tienda',
    'name' => $s['store_name'],
    'description' => t('meta_desc'),
    'url' => base_url(''),
    'logo' => base_url('assets/img/logos/logo1.jpeg'),
    'image' => [base_url('assets/img/og-image.jpg'), base_url('assets/img/logos/logo2.jpeg'), base_url('assets/img/logos/logo3.jpeg')],
    'telephone' => $waFull ? '+' . $waFull : null,
    'priceRange' => $prices ? money(min($prices)) . ' - ' . money(max($prices)) : null,
    'servesCuisine' => lang() === 'en' ? 'Coffee shop' : 'Cafetería, desayunos, postres',
    'currenciesAccepted' => 'MXN',
    'paymentAccepted' => 'CoDi, tarjeta de crédito, tarjeta de débito',
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Puebla', 'addressRegion' => 'Puebla', 'addressCountry' => 'MX'],
    'areaServed' => setting_t('address'),
    'openingHoursSpecification' => $hoursLd,
    'hasMenu' => ['@type' => 'Menu', 'name' => 'Carta Lógica Café', 'hasMenuSection' => $menuLd],
    'sameAs' => array_values(array_filter([$s['instagram'], $s['facebook'], $uber])) ?: null,
]);

// ---- Preguntas frecuentes (se muestran y también van como datos para Google) ----
$every = (int)$s['loyalty_every'];
$goalPts = number_format((int)$s['game_points_reward']);
$faq = lang() === 'en' ? [
    ['Where are you and how do I get my order?', 'We are Lógica Café in Puebla. Order online, choose a pickup time and collect it at the café; show your order number.'],
    ['How long does it take?', 'Everything is made to order, so it takes between 25 and 30 minutes. Pick a time and we will have it ready.'],
    ['How can I pay?', 'With CoDi from your bank app, through pey. Your order is confirmed once the payment is approved. Prices include 16% VAT.'],
    ['How does the loyalty card work?', "Sign in with Google and every {$every} paid orders you get a free New York-style cookie. You can also play our mini game: collect {$goalPts} points before each order to get a free courtesy cookie."],
    ['Do you have options without coffee?', 'Yes: matcha, chai, chocolate, taro, frappés, Italian sodas, milkshakes and more.'],
    ['Allergens', 'Our dishes may contain or contain traces of gluten, egg, milk, nuts, peanuts and soy. Tell us about any allergy in the order notes.'],
] : [
    ['¿Dónde están y cómo recibo mi pedido?', 'Estamos en Lógica Café, en Puebla. Pide en línea, elige una hora de recolección y pasa por tu pedido a la cafetería; muestra tu número de pedido.'],
    ['¿Cuánto tarda?', 'Todo se prepara al momento, por lo que toma entre 25 y 30 minutos. Elige tu hora y lo tendremos listo.'],
    ['¿Cómo puedo pagar?', 'Con CoDi desde la app de tu banco, a través de pey. Tu pedido queda confirmado cuando el pago se aprueba. Los precios ya incluyen el 16% de IVA.'],
    ['¿Cómo funciona la tarjeta de cliente frecuente?', "Inicia sesión con Google y cada {$every} pedidos pagados te regalamos una galleta estilo New York. Además, en nuestro minijuego junta {$goalPts} puntos antes de cada compra y llévate una galletita de cortesía."],
    ['¿Tienen bebidas sin café?', 'Sí: matcha, chai, chocolate, taro, frappés, sodas italianas, malteadas y más.'],
    ['Alérgenos', 'Nuestros platillos pueden contener o tener trazas de gluten, huevo, leche, nueces, cacahuate y soya. Avísanos de cualquier alergia en las notas del pedido.'],
];
$faqLd = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => [
    '@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
], $faq)];
$siteLd = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $s['store_name'], 'url' => base_url(''), 'inLanguage' => ['es-MX', 'en']];

site_head([
    'title' => t('meta_title'),
    'head' => '<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>' . PHP_EOL
        . '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>' . PHP_EOL
        . '<script type="application/ld+json">' . json_encode($faqLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>' . PHP_EOL
        . '<script type="application/ld+json">' . json_encode($siteLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>',
]);
site_header('home', true);
?>

<section class="hero" aria-labelledby="hero-title">
  <div class="hero-inner">
    <div class="hero-text">
      <p class="kicker reveal"><?= e(setting_t('tagline')) ?></p>
      <h1 id="hero-title" class="reveal"><?= e(t('hero_1')) ?><br><span class="hl"><?= e(t('hero_2')) ?></span></h1>
      <p class="lead reveal"><?= e(t('hero_lead')) ?></p>
      <div class="hero-cta reveal">
        <a class="btn btn-primary btn-lg" href="#menu"><?= e(t('see_menu')) ?></a>
        <?php if (!$me): ?>
          <a class="btn btn-ghost btn-lg" href="cuenta.php">👤 <?= e(t('login')) ?></a>
        <?php else: ?>
          <a class="btn btn-ghost btn-lg" href="cuenta.php">☕ <?= e(t('my_card_btn')) ?></a>
        <?php endif; ?>
        <button type="button" class="btn btn-ghost btn-lg js-install" hidden>📲 <?= e(t('install_btn')) ?></button>
      </div>
      <ul class="hero-badges reveal">
        <?php if ($pct > 0): ?><li class="badge-promo"><?= e(t('promo_pill', ['n' => $pctTxt])) ?></li><?php endif; ?>
        <li><?= e(t('badge_baked')) ?></li>
        <li><?= e(t('badge_delivery')) ?></li>
      </ul>
    </div>
    <div class="hero-art">
      <img class="hero-logo" src="assets/img/logos/logo<?= random_int(1, 9) ?>.jpeg" alt="Lógica Café" width="500" height="500" fetchpriority="high">
      <?php if ($pct > 0): ?><span class="hero-sticker" aria-hidden="true">-<?= e($pctTxt) ?>%</span><?php endif; ?>
    </div>
  </div>
  <a class="scroll-hint" href="#menu" aria-label="<?= e(t('see_menu')) ?>"><span></span></a>
</section>

<div class="checker" aria-hidden="true"></div>

<?php if ($pct > 0): ?>
<section class="container promo reveal" aria-label="<?= e(t('promo_title', ['n' => $pctTxt])) ?>">
  <div class="promo-num">-<?= e($pctTxt) ?>%</div>
  <div>
    <h2><?= e(t('promo_title', ['n' => $pctTxt])) ?></h2>
    <p><?= e(t('promo_text', ['n' => $pctTxt])) ?></p>
  </div>
</section>
<?php endif; ?>

<?php if (!$openNow): ?>
  <div class="notice notice-warn container" role="status"><?= e($closedMsg) ?></div>
<?php endif; ?>

<main id="menu" class="container menu" data-menu>
  <header class="section-head reveal">
    <p class="kicker"><?= e(t('menu_kicker')) ?></p>
    <h2><?= e(t('menu_title')) ?></h2>
    <p class="muted"><?= e(t('menu_sub')) ?></p>
  </header>
  <?php
  $en = lang() === 'en';
  $groupDefs = [
    'cafe'    => [$en ? 'Coffee' : 'Café', ['Café caliente', 'Café frío', 'Frappé-Lattes', 'Cold Foams']],
    'sin'     => [$en ? 'Coffee-free' : 'Sin café', ['Sin café · Calientes', 'Sin café · Frías', 'Frappés (sin café)']],
    'otras'   => [$en ? 'Other drinks' : 'Otras bebidas', ['Sodas y refrescos', 'Malteadas', 'Extras de bebida']],
    'comer'   => [$en ? 'Food' : 'Comida', ['Desayunos', 'Chilaquiles', 'Sándwiches y toast', 'Croissants', 'Chapatas', 'Hamburguesas', 'Para compartir', 'Extras para tu platillo']],
    'postres' => [$en ? 'Desserts' : 'Postres', ['Postres', 'Panadería artesanal']],
  ];
  $known = [];
  foreach ($groupDefs as $g) { foreach ($g[1] as $c) { $known[$c] = true; } }
  $extra = array_values(array_filter(array_keys($cats), fn($c) => !isset($known[$c])));
  if ($extra) { $groupDefs['mas'] = [$en ? 'More' : 'Más', $extra]; }
  $short = fn(string $c) => preg_replace('/^(Sin café|Coffee-free) · /u', '', cat_t($c));
  $groups = [];
  foreach ($groupDefs as $key => [$label, $list]) {
    $present = array_values(array_filter($list, fn($c) => isset($cats[$c])));
    if ($present) { $groups[$key] = [$label, $present]; }
  }
  ?>
  <div class="menu-search reveal">
    <input type="search" id="menuSearch" placeholder="<?= e($en ? 'Search the menu…' : 'Buscar en la carta…') ?>" aria-label="<?= e($en ? 'Search the menu' : 'Buscar en la carta') ?>" autocomplete="off">
  </div>
  <div class="menu-tabs" id="menuTabs" role="tablist">
    <?php $gi = 0; foreach ($groups as $key => [$label, $list]): ?>
      <button type="button" role="tab" class="mtab<?= $gi++ === 0 ? ' on' : '' ?>" data-group="<?= e($key) ?>"><?= e($label) ?></button>
    <?php endforeach; ?>
  </div>
  <?php $gi = 0; foreach ($groups as $key => [$label, $list]): ?>
    <div class="menu-chips" data-chips="<?= e($key) ?>" <?= $gi++ === 0 ? '' : 'hidden' ?>>
      <?php if (count($list) > 1): foreach ($list as $ci => $cat): ?>
        <button type="button" class="mchip<?= $ci === 0 ? ' on' : '' ?>" data-cat="<?= e($key . '-' . $ci) ?>"><?= e($short($cat)) ?> <small><?= count($cats[$cat]) ?></small></button>
      <?php endforeach; endif; ?>
    </div>
  <?php endforeach; ?>

  <div id="menuLists">
  <?php $gi = 0; foreach ($groups as $key => [$label, $list]): foreach ($list as $ci => $cat): $show = ($gi === 0 && $ci === 0); ?>
    <section class="mlist" data-group="<?= e($key) ?>" data-id="<?= e($key . '-' . $ci) ?>" <?= $show ? '' : 'hidden' ?>>
      <h3 class="mcat"><?= e(cat_t($cat)) ?></h3>
      <div class="mgrid">
      <?php foreach ($cats[$cat] as $p): $opts = p_options($p); $nm = p_t($p, 'name'); $ds = p_t($p, 'description'); ?>
        <article class="mrow<?= $p['sold_out'] ? ' is-soldout' : '' ?>" data-s="<?= e(mb_strtolower($nm . ' ' . $ds . ' ' . implode(' ', $opts), 'UTF-8')) ?>">
          <?php if ($p['image']): ?><img class="mthumb" src="<?= e($p['image']) ?>" alt="" loading="lazy" decoding="async" width="72" height="72"><?php endif; ?>
          <div class="mtext">
            <h4><?= e($nm) ?></h4>
            <?php if ($ds): ?><p class="mdesc"><?= e($ds) ?></p><?php endif; ?>
            <?php if ($opts): ?><p class="mopts"><?= e(t('flavors')) ?>: <?= e(implode(' · ', $opts)) ?></p><?php endif; ?>
          </div>
          <div class="mbuy">
            <span class="price"><?= money(web_price($p['price'])) ?></span>
            <button class="btn btn-add btn-add-sm" data-add="<?= (int)$p['id'] ?>" aria-label="<?= e(t('add')) ?> <?= e($nm) ?>" <?= ($p['sold_out'] || !$openNow) ? 'disabled' : '' ?>>
              <?= $p['sold_out'] ? e(t('sold_out')) : '<span aria-hidden="true">+</span>' ?>
            </button>
          </div>
        </article>
      <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; $gi++; endforeach; ?>
  </div>
  <p class="menu-empty muted" id="menuEmpty" hidden><?= e($en ? 'No dishes match your search.' : 'No encontramos nada con esa búsqueda.') ?></p>
  <?php if (!$products): ?><p class="muted"><?= e(t('menu_soon')) ?></p><?php endif; ?>
</main>

<section class="container perks" aria-labelledby="perks-title">
  <header class="section-head reveal">
    <p class="kicker"><?= e(t('perks_kicker')) ?></p>
    <h2 id="perks-title"><?= e(t('perks_title')) ?></h2>
  </header>
  <div class="perk-grid">
    <article class="perk reveal">
      <div class="perk-ico" aria-hidden="true">☕</div>
      <h3><?= e(t('perk_card_t')) ?></h3>
      <p><?= e(t('perk_card_d', ['n' => (int)$s['loyalty_every']])) ?></p>
      <div class="stamps mini" aria-hidden="true"><?php for ($i = 0; $i < (int)$s['loyalty_every']; $i++): ?><span class="<?= $i < 3 ? 'on' : '' ?>">☕</span><?php endfor; ?><span class="gift">🥐</span></div>
      <a class="btn btn-ghost" href="cuenta.php"><?= e(t('my_card_btn')) ?></a>
    </article>
    <article class="perk reveal" style="--d:80ms">
      <div class="perk-ico" aria-hidden="true">🎮</div>
      <h3><?= e(t('perk_game_t')) ?></h3>
      <p><?= e(t('perk_game_d', ['n' => number_format((int)$s['game_points_reward'])])) ?></p>
      <a class="btn btn-primary" href="juego.php"><?= e(t('play_btn')) ?></a>
    </article>
    <article class="perk reveal js-install-card" style="--d:160ms">
      <div class="perk-ico" aria-hidden="true">📲</div>
      <h3><?= e(t('perk_app_t')) ?></h3>
      <p><?= e(t('perk_app_d')) ?></p>
      <button class="btn btn-ghost js-install" hidden><?= e(t('install_btn')) ?></button>
      <p class="tiny js-install-ios"><?= e(t('install_ios')) ?></p>
    </article>
  </div>
</section>

<section id="como" class="how container" aria-labelledby="como-title">
  <header class="section-head reveal">
    <p class="kicker"><?= e(t('how_kicker')) ?></p>
    <h2 id="como-title"><?= e(t('nav_how')) ?></h2>
  </header>
  <ol class="steps">
    <li class="reveal" style="--d:0ms"><span class="step-ico" aria-hidden="true">🥐</span><strong><?= e(t('step1_t')) ?></strong><span><?= e(t('step1_d')) ?></span></li>
    <li class="reveal" style="--d:80ms"><span class="step-ico" aria-hidden="true">📅</span><strong><?= e(t('step2_t')) ?></strong><span><?= e(t('step2_d')) ?></span></li>
    <li class="reveal" style="--d:160ms"><span class="step-ico" aria-hidden="true">💳</span><strong><?= e(t('step3_t')) ?></strong><span><?= e(t('step3_d')) ?></span></li>
    <li class="reveal" style="--d:240ms"><span class="step-ico" aria-hidden="true">📍</span><strong><?= e(t('step4_t')) ?></strong><span><?= e(setting_t('pickup_note')) ?></span></li>
  </ol>
</section>

<section id="horario" class="hours container" aria-labelledby="horario-title">
  <div class="reveal">
    <h2 id="horario-title"><?= e(t('hours_title')) ?></h2>
    <ul class="hours-list">
      <?php foreach (hours_summary() as $h): ?>
        <li class="<?= $h['open'] ? '' : 'closed' ?>"><span><?= e($h['day']) ?></span><span><?= e($h['text']) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <div class="where reveal" style="--d:100ms">
    <h2><?= e(t('where_title')) ?></h2>
    <p class="where-big">📍 <?= nl2br(e(setting_t('address'))) ?></p>
    <p><?= e(setting_t('pickup_note')) ?></p>
    <?php if ($wa): ?><p class="muted"><?= e(t('questions')) ?> <a href="https://wa.me/<?= e($waFull) ?>" target="_blank" rel="noopener"><?= e(substr($wa, 0, 3) . ' ' . substr($wa, 3, 3) . ' ' . substr($wa, 6)) ?></a></p><?php endif; ?>
    <div class="where-btns">
      <?php if ($s['maps_url']): ?><a class="btn btn-ghost" href="<?= e($s['maps_url']) ?>" target="_blank" rel="noopener"><?= e(t('maps_btn')) ?></a><?php endif; ?>
      <?php if ($waFull): ?><a class="btn btn-ghost" href="https://wa.me/<?= e($waFull) ?>" target="_blank" rel="noopener"><?= e(t('whatsapp_btn')) ?></a><?php endif; ?>
      <?php if ($s['instagram']): ?><a class="btn btn-ghost btn-ig" href="<?= e($s['instagram']) ?>" target="_blank" rel="noopener" aria-label="Instagram"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5zm0 2a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3zm5 3.5a4.5 4.5 0 1 1 0 9 4.5 4.5 0 0 1 0-9zm0 2a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM17.5 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg> Instagram</a><?php endif; ?>
      <?php if ($s['facebook']): ?><a class="btn btn-ghost btn-fb" href="<?= e($s['facebook']) ?>" target="_blank" rel="noopener" aria-label="Facebook"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M14 8h3V4h-3c-2.8 0-4 1.8-4 4.3V10H7v4h3v8h4v-8h3l1-4h-4V8.6c0-.4.3-.6.6-.6z"/></svg> Facebook</a><?php endif; ?>
    </div>
    <img class="where-cat" src="assets/img/logos/logo7.jpeg" alt="" width="160" height="160" loading="lazy">
  </div>
</section>

<?php if ($uber): ?>
<section class="container uber reveal" aria-labelledby="uber-title">
  <div class="uber-logo" aria-hidden="true">Uber<b>Eats</b></div>
  <div class="uber-text">
    <h2 id="uber-title"><?= e(t('uber_title')) ?></h2>
    <p><?= e(t('uber_text', ['n' => $pctTxt])) ?></p>
  </div>
  <a class="btn btn-uber" href="<?= e($uber) ?>" target="_blank" rel="noopener"><?= e(t('uber_btn')) ?> ↗</a>
</section>
<?php endif; ?>

<section id="faq" class="container faq" aria-labelledby="faq-title">
  <header class="section-head reveal">
    <p class="kicker"><?= e(t('faq_kicker')) ?></p>
    <h2 id="faq-title"><?= e(t('faq_title')) ?></h2>
  </header>
  <div class="faq-list">
    <?php foreach ($faq as $i => [$q, $a]): ?>
      <details class="faq-item reveal" style="--d:<?= $i * 50 ?>ms" <?= $i === 0 ? 'open' : '' ?>>
        <summary><?= e($q) ?></summary>
        <p><?= e($a) ?></p>
      </details>
    <?php endforeach; ?>
  </div>
</section>

<?php site_footer('home', true); ?>

<!-- Barra de pedido en celular -->
<button class="cart-bar" id="cartBar" hidden><span id="cartBarCount"></span><strong id="cartBarTotal">$0.00</strong><span><?= e(t('view_order')) ?></span></button>

<!-- Selector de sabor -->
<div class="modal" id="optModal" hidden>
  <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="optTitle">
    <button class="x" data-close aria-label="<?= e(t('close')) ?>">×</button>
    <h3 id="optTitle"></h3>
    <div id="optChoices" class="choices" role="radiogroup"></div>
    <label id="optNoteWrap" class="field" hidden>
      <span id="optNoteLabel"></span>
      <textarea id="optNote" rows="3" maxlength="300"></textarea>
    </label>
    <div class="qty-row">
      <button class="qty" data-q="-1" aria-label="<?= e(t('less')) ?>">−</button><span id="optQty" aria-live="polite">1</span><button class="qty" data-q="1" aria-label="<?= e(t('more')) ?>">+</button>
    </div>
    <button class="btn btn-primary btn-block" id="optAdd"><?= e(t('add_to_cart')) ?></button>
  </div>
</div>

<!-- Carrito -->
<aside class="drawer" id="cart" hidden aria-label="<?= e(t('cart_title')) ?>">
  <div class="drawer-box" role="dialog" aria-modal="true" aria-labelledby="cartTitle">
    <div class="drawer-head">
      <h3 id="cartTitle"><?= e(t('cart_title')) ?></h3>
      <button class="x" data-close aria-label="<?= e(t('close')) ?>">×</button>
    </div>
    <div id="cartItems" class="cart-items"></div>
    <p class="cart-save" id="cartSave" hidden></p>
    <div class="cart-total"><span><?= e(t('total')) ?></span><strong id="cartTotal">$0.00</strong></div>

    <form id="checkout" class="checkout" novalidate>
      <div id="rewardsWrap" class="rewards-wrap" hidden></div>

      <h4><?= e(t('delivery_h')) ?></h4>
      <label class="field"><span><?= e(t('where_receive')) ?></span>
        <select id="delPoint" name="delivery_point" required>
          <?php foreach ($points as $pt): ?><option value="<?= e($pt) ?>"><?= e(lang() === 'en' ? str_replace('Puerta', 'Gate', $pt) : $pt) ?></option><?php endforeach; ?>
          <?php if (!empty($s['allow_custom_point'])): ?><option value="__otro__"><?= e(t('other_point')) ?></option><?php endif; ?>
        </select></label>
      <label class="field"><span id="delDetailsLabel"><?= e(t('details_opt')) ?></span>
        <input id="delDetails" name="delivery_details" maxlength="300" placeholder="<?= e(t('details_ph')) ?>"></label>
      <label class="field"><span><?= e(t('day')) ?></span><select id="pickDate" name="pickup_date" required></select></label>
      <label class="field"><span><?= e(t('time')) ?></span><select id="pickTime" name="pickup_time" required></select></label>
      <p id="noSlots" class="notice notice-warn" hidden></p>
      <h4><?= e(t('your_data')) ?></h4>
      <div class="g-box" id="gBox">
        <div id="gSigned" hidden><img id="gPic" alt="" width="36" height="36" referrerpolicy="no-referrer"><span><strong id="gName"></strong><small id="gEmail"></small></span><button type="button" class="link" id="gOut"><?= e(t('logout')) ?></button></div>
        <div id="gSignIn"><div id="gBtn"></div><small><?= e(t('google_optional')) ?></small></div>
      </div>
      <label class="field"><span><?= e(t('name')) ?></span><input name="name" autocomplete="name" required maxlength="120"></label>
      <label class="field"><span><?= e(t('phone')) ?></span><input name="phone" type="tel" inputmode="numeric" autocomplete="tel-national" required maxlength="14"></label>
      <label class="field"><span><?= e(t('email')) ?></span><input name="email" type="email" autocomplete="email" required maxlength="160"></label>
      <label class="field"><span><?= e(t('notes')) ?></span><textarea name="notes" rows="2" maxlength="500"></textarea></label>
      <input type="text" name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
      <p id="formError" class="notice notice-error" hidden role="alert"></p>
      <button class="btn btn-primary btn-block btn-lg" id="payBtn" type="submit"><?= e(t('pay_btn')) ?></button>
      <p class="tiny"><?= e(t('pay_note')) ?> <?= t('accept_terms') ?></p>
    </form>
  </div>
</aside>

<script>window.SHOP = <?= json_encode([
    'products' => $publicProducts,
    'open' => $openNow,
    'google' => (string)cfg('google_client_id', ''),
    'customer' => customer_public($me),
    'pct' => $pct,
    'lang' => lang(),
    't' => $jsT,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= asset('assets/js/app.js') ?>" defer></script>
<script src="<?= asset('assets/js/menu.js') ?>" defer></script>
<script type="module">
  const c = document.getElementById('hero3d');
  const ok = () => { try { const t = document.createElement('canvas'); return !!(t.getContext('webgl2') || t.getContext('webgl')); } catch (e) { return false; } };
  if (c && ok() && !matchMedia('(prefers-reduced-motion: reduce)').matches && !(navigator.connection && navigator.connection.saveData)) {
    const go = () => import(<?= json_encode('./' . asset('assets/js/hero3d.js')) ?>).then(m => m.start(c)).catch(err => console.warn('3D:', err));
    ('requestIdleCallback' in window) ? requestIdleCallback(go, { timeout: 1500 }) : setTimeout(go, 300);
  }
</script>
</body>
</html>
