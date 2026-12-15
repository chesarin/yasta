<?php
declare(strict_types=1);
/**
 * IndexNow: avisa al instante a los buscadores (Bing, Yandex, Seznam, Naver…) que hay páginas nuevas o cambiadas.
 * La clave es el archivo <clave>.txt en la raíz del sitio.
 * Uso en el servidor:  php app/indexnow.php        (lo corre dev/deploy.sh después de publicar)
 */
require_once __DIR__ . '/bootstrap.php';

function indexnow_key(): ?string
{
    foreach (glob(dirname(__DIR__) . '/*.txt') ?: [] as $f) {
        $k = trim((string)file_get_contents($f));
        if (preg_match('/^[a-f0-9]{32}$/', $k) && basename($f) === $k . '.txt') { return $k; }
    }
    return null;
}

/** Envía la lista de URLs. Devuelve el código HTTP (200/202 = recibido). */
function indexnow_ping(array $urls): int
{
    $key = indexnow_key();
    $host = parse_url(base_url(''), PHP_URL_HOST);
    if (!$key || !$host || !$urls) { return 0; }
    $res = http_json('POST', 'https://api.indexnow.org/indexnow', [], [
        'host' => $host,
        'key' => $key,
        'keyLocation' => base_url($key . '.txt'),
        'urlList' => array_values(array_unique($urls)),
    ]);
    app_log('IndexNow ' . $host . ': ' . $res['code'] . ' (' . count($urls) . ' URLs)');
    return (int)$res['code'];
}

/** Páginas públicas que vale la pena que los buscadores tengan al día. */
function indexnow_site_urls(): array
{
    $urls = [];
    foreach (['', 'juego.php', 'terminos.php'] as $p) {
        $urls[] = base_url($p);
        $urls[] = base_url($p) . '?lang=en';
    }
    $urls[] = base_url('sitemap.xml');
    return $urls;
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $code = indexnow_ping(indexnow_site_urls());
    echo 'IndexNow → ', parse_url(base_url(''), PHP_URL_HOST), ': HTTP ', $code, ($code === 200 || $code === 202 ? ' (recibido)' : ''), PHP_EOL;
}
