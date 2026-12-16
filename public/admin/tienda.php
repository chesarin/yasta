<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/auth.php';
require dirname(__DIR__) . '/app/admin_layout.php';
require_admin();

$fields = [
    'store_name'   => ['Nombre de la tienda', 'text'],
    'tagline'      => ['Frase debajo del nombre', 'text'],
    'announcement' => ['Aviso destacado arriba de la página (vacío = sin aviso)', 'textarea'],
    'address'      => ['Zona de entrega (se muestra en la página)', 'textarea'],
    'maps_url'     => ['Enlace de Google Maps', 'url'],
    'pickup_note'  => ['Indicaciones de entrega', 'textarea'],
    'whatsapp'     => ['WhatsApp de la tienda (10 dígitos)', 'tel'],
    'instagram'    => ['Instagram (enlace)', 'url'],
    'facebook'     => ['Facebook (enlace)', 'url'],
    'uber_eats_url' => ['Enlace de tu tienda en Uber Eats (vacío = no mostrar)', 'url'],
    'web_discount_pct' => ['Descuento comprando en la página (%)', 'number'],
    'loyalty_every' => ['Tarjeta de cliente frecuente: galleta estilo New York gratis cada N pedidos', 'number'],
    'game_points_reward' => ['Juego: puntos para ganar una galletita de 10 g (se reinician con cada compra)', 'number'],
    'tagline_en'   => ['Frase en inglés', 'text'],
    'address_en'   => ['Zona de entrega en inglés', 'textarea'],
    'pickup_note_en' => ['Indicaciones de entrega en inglés', 'textarea'],
    'announcement_en' => ['Aviso destacado en inglés', 'textarea'],
    'google_site_verification' => ['SEO: código de verificación de Google Search Console (solo el valor de content="…")', 'text'],
    'bing_site_verification' => ['SEO: código de verificación de Bing Webmaster (opcional)', 'text'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($fields as $k => [$label, $type]) {
        $v = trim(mb_substr((string)($_POST[$k] ?? ''), 0, 1000));
        if ($type === 'url' && $v !== '' && !preg_match('#^https?://#i', $v)) { $v = 'https://' . $v; }
        if ($type === 'tel') { $v = preg_replace('/\D/', '', $v); }
        if ($type === 'number') { $v = max(0, (int)$v); }
        if ($k === 'loyalty_every' || $k === 'game_points_reward') { $v = max(1, (int)$v); }
        if ($k === 'web_discount_pct') { $v = min(90, (int)$v); }
        save_setting($k, $v);
    }
    $lines = preg_split('/\R/', (string)($_POST['delivery_points'] ?? '')) ?: [];
    $pts = array_values(array_unique(array_filter(array_map(fn($x) => trim(mb_substr($x, 0, 160)), $lines), 'strlen')));
    save_setting('delivery_points', $pts);
    save_setting('allow_custom_point', isset($_POST['allow_custom_point']));
    flash('Datos de la tienda guardados.');
    redirect('tienda.php');
}

$s = settings();
admin_header('Tienda', 'tienda');
?>
<h1>Datos de la tienda</h1>
<form method="post" class="panel form-grid">
  <?= csrf_field() ?>
  <?php foreach ($fields as $k => [$label, $type]): ?>
    <label class="field <?= $type === 'textarea' ? 'span2' : '' ?>"><span><?= e($label) ?></span>
      <?php if ($type === 'textarea'): ?>
        <textarea name="<?= $k ?>" rows="2"><?= e($s[$k]) ?></textarea>
      <?php else: ?>
        <input type="<?= $type === 'tel' ? 'tel' : ($type === 'number' ? 'number' : 'text') ?>" name="<?= $k ?>" value="<?= e($s[$k]) ?>"<?= $type === 'number' ? ' min="0"' : '' ?>>
      <?php endif; ?>
    </label>
  <?php endforeach; ?>
  <label class="field"><span>Puntos de entrega (uno por línea)</span>
    <textarea name="delivery_points" rows="3" placeholder="Lógica Café (recoger en sucursal)"><?= e(implode("\n", (array)$s['delivery_points'])) ?></textarea></label>
  <label class="check"><input type="checkbox" name="allow_custom_point" <?= !empty($s['allow_custom_point']) ? 'checked' : '' ?>> Permitir que el cliente escriba otro punto cercano</label>
  <div class="span2"><button class="btn btn-primary">Guardar</button></div>
</form>
<?php admin_footer();
