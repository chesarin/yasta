<?php
declare(strict_types=1);

date_default_timezone_set('America/Mexico_City');
mb_internal_encoding('UTF-8');

// La configuración con contraseñas vive FUERA de public_html en el servidor:
//   Servidor: ~/app-private/config.php (fuera de public_html)  ·  Local/Docker: config.php en la raiz del proyecto
$__cfg = null;
foreach ([dirname(__DIR__, 4) . '/logica-private', dirname(__DIR__, 4) . '/app-private', dirname(__DIR__, 2)] as $__dir) {
    if (is_file($__dir . '/config.php')) {
        $__cfg = require $__dir . '/config.php';
        define('APP_PRIVATE', $__dir);
        break;
    }
}
if ($__cfg === null && is_file(__DIR__ . '/config.local.php')) {
    $__cfg = require __DIR__ . '/config.local.php';
    define('APP_PRIVATE', sys_get_temp_dir());
}
if (!is_array($__cfg)) {
    http_response_code(500);
    exit('Falta config.php. Copia config.example.php a config.php (o ejecuta: php tools/setup.php).');
}
$GLOBALS['CONFIG'] = $__cfg;

// Dominio principal (p. ej. logicacafe.liminalcoded.com): cualquier otro dominio (el subdominio viejo) redirige con 301
// para que Google pase todo al dominio nuevo. /api/ no se redirige: los avisos (webhooks) de pey son POST.
$__canon = strtolower(trim((string)($__cfg['canonical_host'] ?? '')));
if ($__canon !== '' && PHP_SAPI !== 'cli') {
    $__host = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
    $__uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
    if ($__host !== '' && $__host !== $__canon && !in_array($__host, ['localhost', '127.0.0.1'], true)
        && !str_starts_with($__uri, '/api/') && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        header('Location: https://' . $__canon . $__uri, true, 301);
        exit;
    }
}

if (!empty($__cfg['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/settings.php';
require __DIR__ . '/schedule.php';
require __DIR__ . '/orders.php';
require __DIR__ . '/pey.php';
require __DIR__ . '/customer.php';
require __DIR__ . '/i18n.php';
require __DIR__ . '/loyalty.php';
require __DIR__ . '/staff.php';
