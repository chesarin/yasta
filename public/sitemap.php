<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$last = q('SELECT MAX(updated_at) FROM products')->fetchColumn() ?: date('Y-m-d');
$pages = [
    '' => ['weekly', '1.0', date('Y-m-d', strtotime((string)$last))],
    'juego.php' => ['monthly', '0.6', null],
    'terminos.php' => ['yearly', '0.3', null],
];
$images = array_values(array_filter(products_active(), fn($p) => $p['image']));
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
<?php foreach ($pages as $path => [$freq, $prio, $mod]):
    foreach (['es', 'en'] as $l):
        $sep = str_contains($path, '?') ? '&' : '?';
        $es = base_url($path);
        $en = base_url($path) . $sep . 'lang=en';
?>
  <url>
    <loc><?= e($l === 'en' ? $en : $es) ?></loc>
    <xhtml:link rel="alternate" hreflang="es-MX" href="<?= e($es) ?>"/>
    <xhtml:link rel="alternate" hreflang="en" href="<?= e($en) ?>"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="<?= e($es) ?>"/>
<?php if ($mod): ?>    <lastmod><?= e($mod) ?></lastmod>
<?php endif; ?>
    <changefreq><?= $freq ?></changefreq>
    <priority><?= $l === 'en' ? number_format((float)$prio * 0.8, 1) : $prio ?></priority>
<?php if ($path === '' && $l === 'es'): foreach ($images as $p): ?>
    <image:image><image:loc><?= e(base_url($p['image'])) ?></image:loc><image:title><?= e($p['name']) ?></image:title></image:image>
<?php endforeach; endif; ?>
  </url>
<?php endforeach; endforeach; ?>
</urlset>
