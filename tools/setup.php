<?php
/**
 * Asistente de instalación (consola).   Uso:  php tools/setup.php [--docker]
 * Crea config.php con tus claves y, si quieres, crea las tablas y el menú de ejemplo.
 */
if (PHP_SAPI !== 'cli') { exit("Ejecuta este archivo desde la consola.\n"); }
$root = dirname(__DIR__);
$docker = in_array('--docker', $argv, true);
$target = $root . '/config.php';
if (is_file($target)) {
    echo "Ya existe config.php. Bórralo si quieres generarlo de nuevo.\n";
    exit(1);
}
function ask(string $q, string $def = ''): string {
    echo $q . ($def !== '' ? " [$def]" : '') . ': ';
    $v = trim((string)fgets(STDIN));
    return $v === '' ? $def : $v;
}
echo "== Instalación de la tienda ==\n(Enter = valor entre corchetes. Las claves de pey y Google las puedes dejar vacías y llenarlas después en config.php.)\n\n";
$base = ask('Dirección de la tienda', $docker ? 'http://localhost:8080' : 'https://tudominio.com');
$db = [
    'host' => ask('MySQL host', $docker ? 'db' : 'localhost'),
    'port' => (int)ask('MySQL puerto', '3306'),
    'name' => ask('MySQL base de datos', 'tienda'),
    'user' => ask('MySQL usuario', 'tienda'),
    'pass' => ask('MySQL contraseña', $docker ? 'tienda_local' : ''),
];
$pey = [
    'api_key' => ask('pey · API key (sk_live_..., con CoDi habilitado; Enter para omitir)'),
    'webhook_secret' => ask('pey · Secreto del webhook whsec_... (opcional)'),
];
$google = ask('Google · ID de cliente OAuth');
$admin = ask('Correo de Google del administrador');
$hash = '';
if (strtolower(ask('¿Activar también acceso al panel con contraseña? (s/n)', 'n')) === 's') {
    $hash = password_hash(ask('Contraseña del panel'), PASSWORD_DEFAULT);
}
$cfg = [
    'base_url' => rtrim($base, '/'),
    'debug' => $docker,
    'db' => $db,
    'pey' => $pey,
    'google_client_id' => $google,
    'admin_emails' => $admin !== '' ? [$admin] : [],
    'app_secret' => bin2hex(random_bytes(32)),
    'allow_password_login' => $hash !== '',
    'admin_user' => 'admin',
    'admin_password_hash' => $hash,
];
file_put_contents($target, "<?php\n// Generado por tools/setup.php. No lo subas a Git.\nreturn " . var_export($cfg, true) . ";\n");
@chmod($target, 0600);
echo "\n✔ config.php creado.\n";
if (strtolower(ask('¿Crear las tablas y cargar el menú de ejemplo ahora? (s/n)', $docker ? 'n' : 's')) === 's') {
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/public/app/migrate.php'));
}
echo "\nListo. Siguiente: personaliza la marca → php tools/rebrand.php --name \"Mi Repostería\" --city \"Mi Ciudad\" --point \"Mi punto de entrega\"\n";