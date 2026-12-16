<?php
/**
 * Configuración de la tienda. Copia este archivo a config.php (o ejecuta: php tools/setup.php)
 * y rellena las claves. config.php NUNCA se sube a Git (está en .gitignore).
 *
 * En un hosting compartido, lo ideal es dejarlo FUERA de public_html:
 *   ~/app-private/config.php   (la app lo busca ahí primero)
 */
return [
    // Dirección pública de la tienda, sin diagonal final. Local: http://localhost:8080
    'base_url' => 'https://tudominio.com',

    // (Opcional) Si tienes varios dominios, el principal. Los demás redirigen a este con 301 (bueno para SEO).
    // 'canonical_host' => 'tudominio.com',

    'debug' => false,   // true solo en desarrollo: muestra errores en pantalla

    // Base de datos MySQL / MariaDB
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'NOMBRE_BASE_DE_DATOS',
        'user' => 'USUARIO_BASE_DE_DATOS',
        'pass' => 'CONTRASEÑA_BASE_DE_DATOS',
    ],

    // pey (CoDi) → https://portal.pey.mx  ·  docs: https://docs.pey.mx
    // La llave vive SOLO aquí (nunca en el navegador ni en el repositorio).
    'pey' => [
        'api_key'        => 'sk_live_xxxxxxxxxxxxxxxxxxxxxxxx',
        'webhook_secret' => '',   // "whsec_..." del webhook configurado en el portal (opcional pero recomendado)
        // 'public_base_url' => 'https://tudominio.com',  // solo si pruebas en local: pey exige URLs https
    ],

    // Inicio de sesión con Google (clientes y panel de admin) → https://console.cloud.google.com/apis/credentials
    // Tipo: ID de cliente OAuth "Aplicación web". Agrega tu dominio en "Orígenes de JavaScript autorizados".
    'google_client_id' => 'xxxxxxxxxxxx-xxxxxxxxxxxxxxxxxxxxxxxx.apps.googleusercontent.com',

    // Correos de Google que pueden entrar al panel /admin (uno o varios)
    'admin_emails' => ['tu-correo@gmail.com'],

    // Texto aleatorio largo para firmar sesiones (cámbialo). Genera uno con: php -r "echo bin2hex(random_bytes(32));"
    // Cuentas de PRUEBA del modo restaurante (mesero/cocina/admin con contraseñas públicas en el README).
    // true solo en demos o desarrollo; en un negocio real déjalo en false y crea cuentas en /staff/personal.php.
    'demo_accounts' => true,
    // Hackatón: todo cobro CoDi se hace por este monto (pruebas). Quita la línea en producción para cobrar el total real.
    'codi_test_amount' => 0.01,
    // Vigencia de los QR CoDi en segundos (mínimo 360; por defecto 3600 = 1 hora).
    'codi_qr_ttl' => 3600,

    'app_secret' => 'CAMBIA-ESTO-POR-UN-TEXTO-ALEATORIO-LARGO',

    // (Opcional) Acceso al panel con usuario y contraseña (además de Google). Desactivado por defecto.
    'allow_password_login' => false,
    'admin_user' => 'admin',
    'admin_password_hash' => '',   // password_hash('tu-contraseña', PASSWORD_DEFAULT) — lo genera tools/setup.php
];