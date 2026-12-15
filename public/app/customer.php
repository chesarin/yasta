<?php
declare(strict_types=1);

// Sesión de clientes (inicio de sesión opcional con Google). Separada de la sesión del panel.

const SESSION_DAYS = 30;

function customer_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) { return; }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    // El hosting borra las sesiones a los 24 min sin actividad: guardamos las nuestras aparte y duran 30 días.
    $life = 60 * 60 * 24 * SESSION_DAYS;
    ini_set('session.gc_maxlifetime', (string)$life);
    if (defined('APP_PRIVATE')) {
        $dir = APP_PRIVATE . '/sessions';
        if (!is_dir($dir)) { @mkdir($dir, 0700, true); }
        if (is_dir($dir) && is_writable($dir)) { session_save_path($dir); }
    }
    session_name('shop_cliente');
    session_set_cookie_params(['lifetime' => $life, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    // Renovar la cookie una vez al día para que la sesión siga viva mientras se use
    if ((int)($_SESSION['cookie_at'] ?? 0) < time() - 86400 && !headers_sent()) {
        $_SESSION['cookie_at'] = time();
        setcookie(session_name(), session_id(), ['expires' => time() + $life, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    }
}

/** Guarda en la cuenta los puntos que se ganaron jugando antes de iniciar sesión. Devuelve los puntos agregados. */
function claim_pending_game(array $me): int
{
    $p = $_SESSION['pending_game'] ?? null;
    unset($_SESSION['pending_game']);
    if (!is_array($p) || (int)($p['at'] ?? 0) < time() - 6 * 3600) { return 0; }
    $added = 0;
    foreach (array_slice((array)($p['scores'] ?? []), 0, 5) as $score) {
        $score = max(0, min(700, (int)$score));
        if ($score > 0) {
            q('INSERT INTO game_scores (google_sub, score, created_at) VALUES (?, ?, ?)', [$me['sub'], $score, now_str()]);
            $added += $score;
        }
    }
    return $added;
}

function customer(): ?array
{
    customer_session_start();
    $c = $_SESSION['customer'] ?? null;
    if (!is_array($c)) {
        // La sesión se perdió: la recuperamos con la cookie firmada "recordarme"
        $c = remember_read();
        if ($c) { $_SESSION['customer'] = $c; }
    }
    return is_array($c) ? $c : null;
}

// ---------- "Recordarme": cookie firmada (HMAC) que vuelve a iniciar sesión si la sesión del servidor se pierde ----------
const REMEMBER_COOKIE = 'shop_id';
const REMEMBER_DAYS = 60;

function app_secret(): string
{
    static $secret = null;
    if ($secret !== null) { return $secret; }
    if (($s = (string)cfg('app_secret', '')) !== '') { return $secret = $s; }
    if (defined('APP_PRIVATE')) {
        $f = APP_PRIVATE . '/app-secret.key';
        if (is_file($f) && strlen($k = trim((string)file_get_contents($f))) >= 32) { return $secret = $k; }
        if (is_writable(APP_PRIVATE)) {
            $k = bin2hex(random_bytes(32));
            if (@file_put_contents($f, $k) !== false) { @chmod($f, 0600); return $secret = $k; }
        }
    }
    // Respaldo (entorno local): derivado de datos privados de la configuración
    return $secret = hash('sha256', json_encode(cfg('db')) . '|' . cfg('google_client_id') . '|' . (cfg('mp')['access_token'] ?? ''));
}

function remember_write(?array $c): void
{
    if (headers_sent()) { return; }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $opts = ['path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax'];
    if (!$c) {
        setcookie(REMEMBER_COOKIE, '', ['expires' => time() - 3600] + $opts);
        return;
    }
    $payload = rtrim(strtr(base64_encode(json_encode([
        's' => $c['sub'], 'e' => $c['email'], 'n' => $c['name'], 'p' => $c['picture'], 'x' => time() + REMEMBER_DAYS * 86400,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
    $sig = hash_hmac('sha256', $payload, app_secret());
    setcookie(REMEMBER_COOKIE, $payload . '.' . $sig, ['expires' => time() + REMEMBER_DAYS * 86400] + $opts);
}

function remember_read(): ?array
{
    $raw = (string)($_COOKIE[REMEMBER_COOKIE] ?? '');
    if ($raw === '' || strlen($raw) > 2000 || substr_count($raw, '.') !== 1) { return null; }
    [$payload, $sig] = explode('.', $raw);
    if (!hash_equals(hash_hmac('sha256', $payload, app_secret()), $sig)) { return null; }
    $d = json_decode((string)base64_decode(strtr($payload, '-_', '+/')), true);
    if (!is_array($d) || (int)($d['x'] ?? 0) < time() || empty($d['s']) || empty($d['e'])) { return null; }
    return ['sub' => (string)$d['s'], 'email' => (string)$d['e'], 'name' => (string)($d['n'] ?? ''), 'picture' => (string)($d['p'] ?? '')];
}

function customer_login(array $profile): void
{
    customer_session_start();
    session_regenerate_id(true);
    $_SESSION['customer'] = $profile;
    $_SESSION['cookie_at'] = 0; // renovar la cookie de 30 días
    $_SESSION['claimed_points'] = claim_pending_game($profile);
    remember_write($profile);
}

function customer_logout(): void
{
    customer_session_start();
    unset($_SESSION['customer'], $_SESSION['admin'], $_SESSION['admin_via'], $_SESSION['admin_at']);
    remember_write(null);
    unset($_COOKIE[REMEMBER_COOKIE]);
}

function customer_public(?array $c): ?array
{
    return $c ? ['name' => $c['name'], 'email' => $c['email'], 'picture' => $c['picture']] : null;
}

/** ¿Este correo de Google puede entrar al panel? (lista admin_emails de la configuración privada) */
function is_admin_email(string $email): bool
{
    $email = strtolower(trim($email));
    return $email !== '' && in_array($email, array_map('strtolower', (array)cfg('admin_emails', [])), true);
}

function customer_is_admin(): bool
{
    $c = customer();
    return $c !== null && is_admin_email((string)$c['email']);
}
