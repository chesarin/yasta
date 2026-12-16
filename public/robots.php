<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
// robots.txt dinámico: siempre apunta al sitemap del dominio actual (logicacafe.liminalcoded.com cuando esté activo).
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=600');
?>
# Lógica Café · brownies y galletas chunky en Puebla
User-agent: *
Allow: /
Disallow: /admin/
Disallow: /api/
Disallow: /app/
Disallow: /pedido.php
Disallow: /cuenta.php
Disallow: /mis-pedidos.php
Disallow: /staff/
Disallow: /mesa.php

Sitemap: <?= base_url('sitemap.xml') ?>

