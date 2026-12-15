<?php
declare(strict_types=1);

function cfg(string $key, $default = null)
{
    return $GLOBALS['CONFIG'][$key] ?? $default;
}

function base_url(string $path = ''): string
{
    return rtrim((string)cfg('base_url'), '/') . '/' . ltrim($path, '/');
}

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money($n): string
{
    return '$' . number_format((float)$n, 2, '.', ',');
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function now_str(): string
{
    return date('Y-m-d H:i:s');
}

const DIAS = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
const MESES = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

const DAYS_EN = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
const MONTHS_EN = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

function day_name(int $w): string
{
    return (function_exists('lang') && lang() === 'en') ? DAYS_EN[$w] : DIAS[$w];
}

function fecha_larga(string $ymd): string
{
    $t = strtotime($ymd . ' 12:00:00');
    if (function_exists('lang') && lang() === 'en') {
        return DAYS_EN[(int)date('w', $t)] . ', ' . MONTHS_EN[(int)date('n', $t)] . ' ' . (int)date('j', $t);
    }
    return DIAS[(int)date('w', $t)] . ' ' . (int)date('j', $t) . ' de ' . MESES[(int)date('n', $t)];
}

function hora_12(string $hm): string
{
    [$h, $m] = array_map('intval', explode(':', $hm));
    $suf = $h >= 12 ? 'pm' : 'am';
    $h12 = $h % 12 === 0 ? 12 : $h % 12;
    return $h12 . ($m ? ':' . str_pad((string)$m, 2, '0', STR_PAD_LEFT) : '') . ' ' . $suf;
}

function order_code(int $id): string
{
    return 'LC-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
}

const ORDER_STATUSES = [
    'pendiente_pago' => 'Pendiente de pago',
    'pagado'         => 'Pagado',
    'preparando'     => 'En preparación',
    'listo'          => 'Listo para entregar',
    'entregado'      => 'Entregado',
    'cancelado'      => 'Cancelado',
];

const PAYMENT_STATUSES = [
    'none'     => 'Sin pago',
    'pending'  => 'Pago en proceso',
    'approved' => 'Aprobado',
    'rejected' => 'Rechazado',
    'refunded' => 'Reembolsado',
];

function http_json(string $method, string $url, array $headers = [], $body = null): array
{
    $ch = curl_init($url);
    $h = array_merge(['Accept: application/json'], $headers);
    if ($body !== null) {
        $h[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $h,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    return ['code' => $code, 'data' => is_array($data) ? $data : [], 'error' => $err, 'raw' => $raw];
}

function app_log(string $msg): void
{
    $dir = (defined('APP_PRIVATE') ? APP_PRIVATE : sys_get_temp_dir()) . '/logs';
    if (!is_dir($dir)) { @mkdir($dir, 0750, true); }
    if (!is_dir($dir) || !is_writable($dir)) { $dir = sys_get_temp_dir(); }
    @file_put_contents($dir . '/app-' . date('Y-m') . '.log', '[' . now_str() . '] ' . $msg . PHP_EOL, FILE_APPEND);
}

/**
 * Verifica un ID token de "Iniciar sesión con Google" (firma, destinatario, emisor, vigencia y correo verificado).
 * Devuelve los datos del usuario o null.
 */
function google_token_info(string $credential): ?array
{
    if ($credential === '' || strlen($credential) > 4096 || !cfg('google_client_id')) { return null; }
    $res = http_json('GET', 'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($credential));
    $d = $res['data'];
    if ($res['code'] !== 200) { return null; }
    if (($d['aud'] ?? '') !== cfg('google_client_id')) { return null; }
    if (!in_array($d['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)) { return null; }
    if ((string)($d['email_verified'] ?? '') !== 'true') { return null; }
    if ((int)($d['exp'] ?? 0) < time() || empty($d['sub']) || empty($d['email'])) { return null; }
    return [
        'sub' => (string)$d['sub'],
        'email' => strtolower((string)$d['email']),
        'name' => (string)($d['name'] ?? ''),
        'picture' => (string)($d['picture'] ?? ''),
    ];
}

/** Ruta de un archivo estático con versión automática (fecha de modificación): evita ver versiones viejas. */
function asset(string $path): string
{
    $file = dirname(__DIR__) . '/' . ltrim($path, '/');
    $v = is_file($file) ? base_convert((string)filemtime($file), 10, 36) : '1';
    return $path . '?v=' . $v;
}
