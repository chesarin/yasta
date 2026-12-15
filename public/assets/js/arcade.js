// Base común de los minijuegos nuevos (Saltarín, Volador, Rally): marcador, pantallas de inicio/fin,
// controles táctiles/teclado y guardado de puntos con el mismo boleto que "Atrapa las galletas".
(function () {
  'use strict';
  const G = window.GAME || {};
  const $ = id => document.getElementById(id);
  const cv = document.getElementById('game');
  const ctx = cv.getContext('2d');
  const W = 480, H = 640;
  const dpr = Math.min(window.devicePixelRatio || 1, 2);
  cv.width = W * dpr; cv.height = H * dpr;
  ctx.scale(dpr, dpr);

  const cat = new Image();
  cat.src = 'assets/img/logos/logo1.jpeg';

  // Dibuja la carita de la mascota (logo redondo) — el personaje de todos los juegos
  function drawCat(c, x, y, r, rot = 0) {
    c.save();
    c.translate(x, y); c.rotate(rot);
    c.beginPath(); c.arc(0, 0, r + 3, 0, Math.PI * 2); c.fillStyle = '#fff'; c.fill();
    c.beginPath(); c.arc(0, 0, r, 0, Math.PI * 2); c.closePath(); c.clip();
    if (cat.complete && cat.naturalWidth) c.drawImage(cat, -r * 1.15, -r * 1.25, r * 2.3, r * 2.3);
    else { c.fillStyle = '#c9a961'; c.fill(); }
    c.restore();
  }
  function drawCookie(c, x, y, r, rot = 0, gold = false) {
    c.save(); c.translate(x, y); c.rotate(rot);
    c.beginPath(); c.arc(0, 0, r, 0, Math.PI * 2); c.fillStyle = gold ? '#f7c948' : '#d39a5a'; c.fill();
    c.lineWidth = 2.5; c.strokeStyle = '#4a3426'; c.stroke();
    c.fillStyle = gold ? '#b8860b' : '#3a1f10';
    [[-.4, -.3], [.35, -.2], [-.1, .35], [.3, .4], [-.45, .2], [.05, -.5]].forEach(([a, b]) => { c.beginPath(); c.arc(a * r, b * r, r * .13, 0, Math.PI * 2); c.fill(); });
    c.restore();
  }
  function drawOnion(c, x, y, r, t = 0) {
    c.save(); c.translate(x, y);
    c.strokeStyle = '#3f9b3a'; c.lineWidth = 4;
    c.beginPath(); c.moveTo(0, -r * .8); c.lineTo(-r * .45, -r * 1.5); c.moveTo(0, -r * .8); c.lineTo(r * .4, -r * 1.55); c.stroke();
    c.beginPath(); c.ellipse(0, 0, r * .9, r * .88, 0, 0, Math.PI * 2); c.fillStyle = '#9b3f98'; c.fill();
    c.lineWidth = 3; c.strokeStyle = '#4a1347'; c.stroke();
    [-.3, .3].forEach(dx => {
      c.fillStyle = '#fff'; c.beginPath(); c.ellipse(dx * r, r * .1, r * .17, r * .2, 0, 0, Math.PI * 2); c.fill();
      c.fillStyle = '#3a3028'; c.beginPath(); c.arc(dx * r + Math.sin(t * 3) * 2, r * .15, r * .08, 0, Math.PI * 2); c.fill();
    });
    c.restore();
  }

  // ---------- Entrada ----------
  const input = { left: false, right: false, jump: false, jumpHit: false, tap: false };
  const keymap = { ArrowLeft: 'left', a: 'left', A: 'left', ArrowRight: 'right', d: 'right', D: 'right', ArrowUp: 'jump', ' ': 'jump', w: 'jump', W: 'jump' };
  addEventListener('keydown', e => {
    const k = keymap[e.key];
    if (!k || state !== 'play') return;
    e.preventDefault();
    if (k === 'jump' && !input.jump) { input.jumpHit = true; input.tap = true; }
    input[k] = true;
  });
  addEventListener('keyup', e => { const k = keymap[e.key]; if (k) input[k] = false; });

  // Botones táctiles: cada juego define sus zonas (izquierda / derecha / salto o toque en toda la pantalla)
  const pointers = new Map();
  function zoneAt(clientX, clientY) {
    const r = cv.getBoundingClientRect();
    const x = (clientX - r.left) / r.width * W, y = (clientY - r.top) / r.height * H;
    for (const b of (game && game.buttons ? game.buttons() : [])) {
      if (x >= b.x && x <= b.x + b.w && y >= b.y && y <= b.y + b.h) return b.key;
    }
    return game && game.tapAnywhere ? 'jump' : null;
  }
  function refreshPointers() {
    input.left = input.right = false;
    let jump = false;
    for (const k of pointers.values()) { if (k === 'left') input.left = true; else if (k === 'right') input.right = true; else if (k === 'jump') jump = true; }
    if (jump && !input.jump) { input.jumpHit = true; input.tap = true; }
    input.jump = jump;
  }
  cv.addEventListener('pointerdown', e => { if (state !== 'play') return; cv.setPointerCapture(e.pointerId); pointers.set(e.pointerId, zoneAt(e.clientX, e.clientY)); refreshPointers(); e.preventDefault(); });
  cv.addEventListener('pointermove', e => { if (pointers.has(e.pointerId)) { const k = zoneAt(e.clientX, e.clientY); if (k !== 'jump') { pointers.set(e.pointerId, k); refreshPointers(); } } });
  const up = e => { pointers.delete(e.pointerId); refreshPointers(); };
  cv.addEventListener('pointerup', up); cv.addEventListener('pointercancel', up);
  cv.addEventListener('touchmove', e => e.preventDefault(), { passive: false });
  cv.addEventListener('contextmenu', e => e.preventDefault());

  function drawButtons(c) {
    if (!game.buttons) return;
    for (const b of game.buttons()) {
      const on = (b.key === 'left' && input.left) || (b.key === 'right' && input.right) || (b.key === 'jump' && input.jump);
      c.save();
      c.globalAlpha = on ? 0.85 : 0.5;
      c.fillStyle = b.color || '#3a3028';
      c.beginPath(); c.roundRect(b.x, b.y, b.w, b.h, 22); c.fill();
      c.globalAlpha = 1; c.fillStyle = '#fff'; c.font = '700 26px Playfair Display, sans-serif'; c.textAlign = 'center'; c.textBaseline = 'middle';
      c.fillText(b.label, b.x + b.w / 2, b.y + b.h / 2 + 1);
      c.restore();
    }
  }

  // ---------- Servidor ----------
  async function api(body, tries = 3) {
    for (let i = 0; i < tries; i++) {
      try {
        const r = await fetch('api/juego.php', { method: 'POST', credentials: 'same-origin', cache: 'no-store', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
        const j = await r.json().catch(() => ({}));
        if (r.ok || r.status === 409) return j;
      } catch (e) { /* sin conexión: reintentar */ }
      await new Promise(res => setTimeout(res, 800 * (i + 1)));
    }
    throw new Error('network');
  }

  let game = null, state = 'idle', token = null, last = 0, raf = 0, base = +(G.base || 0);

  function paintLive() {
    const bar = $('gLiveBar');
    if (!bar) return;
    const sc = state === 'play' ? game.score : 0;
    const total = base + sc;
    bar.style.width = Math.min(100, total / G.goal * 100).toFixed(1) + '%';
    const add = $('gLiveAdd');
    if (add) add.textContent = sc ? '+' + sc : '';
    $('gProgressBig').textContent = G.progressText.replace('{a}', total.toLocaleString()).replace('{b}', G.goal.toLocaleString()) + (total >= G.goal ? ' ✅' : '');
  }
  function hud() {
    const h = game.hud();
    $('gScore').textContent = h.score;
    $('gLives').textContent = h.mid;
    $('gTime').textContent = h.right;
    paintLive();
  }
  function showMsg(text, ok) {
    const m = $('gMsg');
    m.textContent = text; m.className = 'notice ' + (ok ? 'notice-ok' : 'notice-warn'); m.hidden = false;
  }

  let starting = false;
  async function start() {
    if (starting) return;
    starting = true;
    const btns = [$('gPlay'), $('gAgain')];
    btns.forEach(b => { b.disabled = true; });
    token = null;
    try {
      const j = await Promise.race([api({ action: 'start', game: game.id }), new Promise((_, rej) => setTimeout(() => rej(new Error('timeout')), 6000))]);
      token = j.token || null;
    } catch (e) { token = null; }
    btns.forEach(b => { b.disabled = false; });
    starting = false;
    $('gStart').hidden = true; $('gEnd').hidden = true;
    pointers.clear(); Object.assign(input, { left: false, right: false, jump: false, jumpHit: false, tap: false });
    game.reset();
    state = 'play';
    window.__shopBusy = true;
    last = performance.now();
    cancelAnimationFrame(raf);
    raf = requestAnimationFrame(loop);
  }

  async function end() {
    state = 'over';
    window.__shopBusy = false;
    const score = Math.max(0, Math.floor(game.score));
    $('gFinal').textContent = score;
    const extra = $('gEndNote');
    if (extra) { extra.textContent = game.endNote ? game.endNote() : ''; extra.hidden = !extra.textContent; }
    $('gEnd').hidden = false; $('gMsg').hidden = true;
    const login = $('gLoginCta'); if (login) login.hidden = true;
    if (!token) { showMsg(G.saveError, false); return; }
    let j;
    try { j = await api({ action: 'finish', token, score, game: game.id }); }
    catch (e) { showMsg(G.saveError, false); return; }
    token = null;
    if (j.message) showMsg(j.message, !!j.saved);
    if (j.reason === 'login' && login) login.hidden = false;
    if (j.status) {
      base = j.status.points;
      const pct = Math.min(100, j.status.points / j.status.goal * 100).toFixed(1) + '%';
      const txt = G.progressText.replace('{a}', j.status.points.toLocaleString()).replace('{b}', j.status.goal.toLocaleString()) + (j.status.points >= j.status.goal ? ' ✅' : '');
      if ($('gBar')) { $('gBar').style.width = pct; $('gProgress').textContent = txt; }
      paintLive();
    }
  }

  function loop(now) {
    raf = 0;
    if (state !== 'play') return;
    const dt = Math.min((now - last) / 1000, 1 / 30);
    last = now;
    game.update(dt, input);
    input.jumpHit = false; input.tap = false;
    ctx.clearRect(0, 0, W, H);
    game.draw(ctx);
    drawButtons(ctx);
    hud();
    if (game.over) { end(); return; }
    raf = requestAnimationFrame(loop);
  }
  document.addEventListener('visibilitychange', () => { if (!document.hidden && state === 'play') last = performance.now(); });

  window.Arcade = {
    W, H, drawCat, drawCookie, drawOnion,
    run(g) {
      game = g;
      $('gPlay').addEventListener('click', start);
      $('gAgain').addEventListener('click', start);
      game.reset();
      ctx.clearRect(0, 0, W, H);
      game.draw(ctx);
      drawButtons(ctx);
      hud();
    },
  };
})();
