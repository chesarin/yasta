<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

// Minijuego: {action:"start"} entrega un boleto de partida; {action:"finish", token, score} guarda los puntos.
// Límites anti-trampas: duración mínima, puntos máximos según lo que de verdad puede caer en ese tiempo,
// y partidas por día. (Antes el tope era fijo de 700 y una buena partida mostraba más de lo que se guardaba.)
const GAME_MAX_SCORE = 2000;
const GAME_MAX_PER_DAY = 20;
const GAMES = ['atrapa', 'saltarin', 'volador', 'rally'];

/** Tope por juego según el tiempo jugado (con margen), para que lo legítimo siempre se guarde. */
function game_cap(string $game, float $secs): int
{
    switch ($game) {
        case 'saltarin': // galletas, brownies, cebollas pisadas y banderitas en máx. 90 s
            return (int)min(3000, 40 + $secs * 40);
        case 'volador':  // 10 por barra (una cada ~1.1 s como mínimo) + 5 por galleta dorada
            return (int)min(2500, 30 + $secs * 15);
        case 'rally':    // 1 metro = 1 punto, velocidad máxima ~21 m/s, meta a 1 km
            return (int)min(1000, 20 + $secs * 35); // en bajadas puede ir más rápido que el motor
        default:
            return game_max_points($secs);
    }
}

/**
 * Puntos máximos alcanzables en $secs segundos, igual que game.js:
 * aparece algo cada max(0.32, 0.85 - 0.009·t) s y lo que más vale en promedio son ~12 pts por objeto.
 * Se da margen (20 pts por objeto + 3 objetos extra) para no castigar a nadie por lag o estrellas seguidas.
 */
function game_max_points(float $secs): int
{
    $secs = max(0.0, min($secs, 62.0));
    $tFloor = (0.85 - 0.32) / 0.009;                 // segundo en que la caída llega a su máximo ritmo
    $a = min($secs, $tFloor);
    $items = log(0.85 / (0.85 - 0.009 * $a)) / 0.009; // objetos que caen hasta $a
    if ($secs > $tFloor) { $items += ($secs - $tFloor) / 0.32; }
    return (int)min(GAME_MAX_SCORE, ceil(($items + 3) * 20));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) {
    json_out(['error' => t('invalid')], 400);
}
$in = json_decode(file_get_contents('php://input') ?: '', true) ?: [];
customer_session_start();
$me = customer();

switch ($in['action'] ?? '') {
    case 'start':
        $which = in_array($in['game'] ?? '', GAMES, true) ? $in['game'] : 'atrapa';
        $_SESSION['game'] = ['token' => bin2hex(random_bytes(12)), 'start' => microtime(true), 'game' => $which];
        json_out(['token' => $_SESSION['game']['token'], 'logged' => (bool)$me]);

    case 'finish':
        $g = $_SESSION['game'] ?? null;
        unset($_SESSION['game']);
        $score = max(0, (int)($in['score'] ?? 0));
        if (!$g || !hash_equals($g['token'], (string)($in['token'] ?? ''))) {
            json_out(['saved' => false, 'reason' => 'token'], 409);
        }
        $elapsed = microtime(true) - (float)$g['start'];
        $which = (string)($g['game'] ?? 'atrapa');
        $allowed = $elapsed < 3 ? 0 : game_cap($which, $elapsed);
        if ($score > $allowed) { app_log("Juego $which: puntaje $score recortado a $allowed (" . round($elapsed, 1) . " s)"); }
        $score = min($score, $allowed);
        if (!$me) {
            // Se guardan en la sesión y se suman a la cuenta al iniciar sesión (hasta 5 partidas, 6 horas)
            $pg = $_SESSION['pending_game'] ?? ['scores' => [], 'at' => time()];
            if ($score > 0 && count($pg['scores']) < 5) { $pg['scores'][] = $score; }
            $pg['at'] = time();
            $_SESSION['pending_game'] = $pg;
            json_out(['saved' => false, 'reason' => 'login', 'pending' => array_sum($pg['scores']), 'message' => t('game_login_pending', ['n' => array_sum($pg['scores'])])]);
        }
        $st = game_status($me);
        if ($st['games_today'] >= GAME_MAX_PER_DAY) {
            json_out(['saved' => false, 'reason' => 'limit', 'message' => t('game_limit'), 'status' => $st]);
        }
        if ($score > 0) {
            q('INSERT INTO game_scores (google_sub, score, created_at) VALUES (?, ?, ?)', [$me['sub'], $score, now_str()]);
        }
        $st = game_status($me);
        json_out(['saved' => true, 'added' => $score, 'message' => t('game_saved', ['n' => $score]), 'status' => $st]);

    default:
        json_out(['error' => t('invalid')], 400);
}
