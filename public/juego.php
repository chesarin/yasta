<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

lang();
$me = customer();
$gs = $me ? game_status($me) : null;
$claimed = (int)($_SESSION['claimed_points'] ?? 0);
unset($_SESSION['claimed_points']);
$goal = (int)(settings()['game_points_reward'] ?? 1000);
// Juego elegido: atrapa (original), saltarin (plataformas), volador (aletea) o rally (carrito)
$games = ['atrapa' => 'game', 'saltarin' => 'saltarin', 'volador' => 'volador', 'rally' => 'rally'];
$gid = isset($games[$_GET['g'] ?? '']) ? $_GET['g'] : 'atrapa';
$k = $games[$gid];
$gt = fn(string $s) => t($k . '_' . $s);

site_head([
    'title' => $gt('title') . ' · ' . t('games_pick') . ' · Lógica Café',
    'desc' => t('perk_game_d', ['n' => number_format($goal)]),
    'canonical' => $gid === 'atrapa' ? 'juego.php' : 'juego.php?g=' . $gid,
]);
site_header('game');
?>
<main id="main" class="container game-page">
  <header class="section-head">
    <p class="kicker">🎮 Lógica Café</p>
    <h1><?= e($gt('title')) ?></h1>
    <p class="muted"><?= e(t('games_sub', ['n' => number_format($goal)])) ?></p>
  </header>
  <nav class="game-tabs" aria-label="<?= e(t('games_pick')) ?>">
    <?php foreach (['atrapa' => '🍪', 'saltarin' => '🏃', 'volador' => '🐦', 'rally' => '🏎️'] as $id => $ico): ?>
      <a href="juego.php<?= $id === 'atrapa' ? '' : '?g=' . $id ?>" class="<?= $id === $gid ? 'on' : '' ?>"<?= $id === $gid ? ' aria-current="page"' : '' ?>><span aria-hidden="true"><?= $ico ?></span><?= e(t('g_' . $id)) ?></a>
    <?php endforeach; ?>
  </nav>

  <?php if ($claimed > 0): ?><p class="notice notice-ok center"><?= e(t('claimed_points', ['n' => number_format($claimed)])) ?></p><?php endif; ?>
  <div class="game-status <?= $me ? 'ok' : 'warn' ?>">
    <?php if ($me): ?>
      <span>✅ <?= e(t('signed_as', ['name' => explode(' ', $me['name'] ?: $me['email'])[0]])) ?></span>
      <div class="live-pts">
        <div class="bar big"><span id="gLiveBar" style="width:<?= min(100, round($gs['points'] / $gs['goal'] * 100, 1)) ?>%"></span><i id="gLiveAdd"></i></div>
        <strong id="gProgressBig"><?= e(t('points_progress', ['a' => number_format($gs['points']), 'b' => number_format($gs['goal'])])) ?><?= $gs['points'] >= $gs['goal'] ? ' ✅' : '' ?></strong>
      </div>
    <?php else: ?>
      <span>⚠️ <?= e(t('not_signed')) ?></span>
      <a class="btn btn-primary sm" href="cuenta.php?next=juego.php"><?= e(t('login')) ?></a>
    <?php endif; ?>
  </div>

  <div class="game-wrap" data-game="<?= e($gid) ?>">
    <div class="game-hud" aria-live="polite">
      <span>⭐ <b id="gScore">0</b></span>
      <span id="gLives" aria-label="<?= e(t('lives')) ?>">❤️❤️❤️</span>
      <span>⏱ <b id="gTime">60</b></span>
    </div>
    <canvas id="game" width="480" height="640" style="position:absolute;inset:0;width:100%;height:100%" aria-label="<?= e($gt('title')) ?>"></canvas>

    <div class="game-overlay" id="gStart">
      <img src="assets/img/logos/logo6.jpeg" alt="" width="120" height="120" class="round">
      <h2><?= e($gt('title')) ?></h2>
      <p><?= e($gt('desc')) ?></p>
      <p class="game-legend"><?= e($gt('legend')) ?></p>
      <p class="tiny"><?= e($gt('controls')) ?></p>
      <button class="btn btn-primary btn-lg" id="gPlay"><?= e(t('game_start')) ?></button>
      <?php if (!$me): ?><p class="tiny"><a href="cuenta.php"><?= e(t('login')) ?></a> · <?= e(t('game_login')) ?></p><?php endif; ?>
    </div>

    <div class="game-overlay" id="gEnd" hidden>
      <h2><?= e(t('game_over')) ?></h2>
      <p class="game-final"><span id="gFinal">0</span> <?= e(t('score')) ?></p>
      <p id="gEndNote" class="game-legend" hidden></p>
      <p id="gMsg" class="notice notice-ok" hidden></p>
      <?php if ($me): ?>
        <div class="bar"><span id="gBar" style="width:<?= min(100, round($gs['points'] / $gs['goal'] * 100, 1)) ?>%"></span></div>
        <p id="gProgress"><?= e(t('points_progress', ['a' => number_format($gs['points']), 'b' => number_format($gs['goal'])])) ?></p>
      <?php else: ?>
        <p id="gLoginCta" hidden><a class="btn btn-ghost" href="cuenta.php?next=juego.php">👤 <?= e(t('login')) ?></a></p>
      <?php endif; ?>
      <button class="btn btn-primary btn-lg" id="gAgain"><?= e(t('game_again')) ?></button>
      <p><a href="./#menu"><?= e(t('order_now')) ?> →</a></p>
    </div>
  </div>

  <?php if ($me && $gs['available'] > 0): ?>
    <p class="notice notice-ok center"><?= e(t('mini_ready', ['n' => $gs['available']])) ?></p>
  <?php endif; ?>
</main>
<?php site_footer('game'); ?>
<script>window.GAME = <?= json_encode([
    'logged' => (bool)$me,
    'goal' => $goal,
    'progressText' => t('points_progress', ['a' => '{a}', 'b' => '{b}']),
    'lang' => lang(),
    'saveError' => t('game_save_error'),
    'base' => $gs ? (int)$gs['points'] : 0,
    'tapToStart' => t('tap_to_start'),
    'barsNote' => t('bars_note', ['n' => '{n}']),
    'rallyEnd' => ['crash' => t('rally_crash', ['m' => '{m}']), 'stuck' => t('rally_stuck', ['m' => '{m}']), 'time' => t('rally_time', ['m' => '{m}']), 'goal' => t('rally_goal')],
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<?php if ($gid === 'atrapa'): ?>
<script src="<?= asset('assets/js/game.js') ?>" defer></script>
<?php else: ?>
<script src="<?= asset('assets/js/arcade.js') ?>" defer></script>
<script src="<?= asset('assets/js/game-' . $gid . '.js') ?>" defer></script>
<?php endif; ?>
</body>
</html>
