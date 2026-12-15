<?php
declare(strict_types=1);

// El panel usa la MISMA sesión que la tienda: si entras con tu cuenta de Google autorizada
// (admin_emails en la configuración), tienes acceso al panel desde cualquier dispositivo.
function admin_session_start(): void
{
    customer_session_start();
    // Accesos con contraseña (solo si se habilitan) expiran a las 12 horas
    if (($_SESSION['admin_via'] ?? '') === 'password' && (time() - (int)($_SESSION['admin_at'] ?? 0)) > 12 * 3600) {
        unset($_SESSION['admin'], $_SESSION['admin_at'], $_SESSION['admin_via']);
    }
}

function admin_user(): ?string
{
    admin_session_start();
    $c = $_SESSION['customer'] ?? null;
    if (is_array($c) && is_admin_email((string)($c['email'] ?? ''))) {
        if (($_SESSION['admin'] ?? '') !== $c['email']) {
            $_SESSION['admin'] = $c['email'];
            $_SESSION['admin_at'] = time();
            $_SESSION['admin_via'] = 'google';
        }
        return $c['email'];
    }
    // Si cerraste sesión de Google o la cuenta ya no está autorizada, se quita el acceso
    if (($_SESSION['admin_via'] ?? '') === 'google') {
        unset($_SESSION['admin'], $_SESSION['admin_at'], $_SESSION['admin_via']);
    }
    return ($_SESSION['admin_via'] ?? '') === 'password' ? ($_SESSION['admin'] ?? null) : null;
}

function password_login_enabled(): bool
{
    return (bool)cfg('allow_password_login', false) && (string)cfg('admin_password_hash', '') !== '';
}

function require_admin(): string
{
    $u = admin_user();
    if (!$u) {
        header('Location: login.php');
        exit;
    }
    return $u;
}

function admin_login_as(string $who, string $via = 'password'): void
{
    admin_session_start();
    session_regenerate_id(true);
    $_SESSION['admin'] = $who;
    $_SESSION['admin_at'] = time();
    $_SESSION['admin_via'] = $via;
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function csrf_token(): string
{
    admin_session_start();
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = (string)($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('Sesión expirada. Recarga la página e inténtalo de nuevo.');
    }
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function login_throttled(): bool
{
    $n = (int)q('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND at > ?', [client_ip(), date('Y-m-d H:i:s', time() - 15 * 60)])->fetchColumn();
    return $n >= 8;
}

function login_failed(): void
{
    q('INSERT INTO login_attempts (ip, at) VALUES (?, ?)', [client_ip(), now_str()]);
    q('DELETE FROM login_attempts WHERE at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
}

/** Verifica el ID token de Google y devuelve el correo solo si es un administrador autorizado. */
function google_verify(string $credential): ?string
{
    $d = google_token_info($credential);
    if (!$d) { return null; }
    $email = strtolower((string)$d['email']);
    $allowed = array_map('strtolower', (array)cfg('admin_emails', []));
    return in_array($email, $allowed, true) ? $email : null;
}
