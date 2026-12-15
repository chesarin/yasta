// "Atrapa las galletas": el Lógica Café atrapa galletas y brownies; las cebollas quitan vidas.
(function () {
  'use strict';
  const G = window.GAME || {};
  const cv = document.getElementById('game');
  const ctx = cv.getContext('2d');
  const $ = id => document.getElementById(id);
  const W = 480, H = 640, DURATION = 60;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Pantalla nítida en celulares
  const dpr = Math.min(window.devicePixelRatio || 1, 2);
  cv.width = W * dpr; cv.height = H * dpr;
  ctx.scale(dpr, dpr);

  const catImg = new Image();
  catImg.src = 'assets/img/logos/logo1.jpeg';

  const TYPES = {
    cookie: { pts: 10, r: 22, w: 55 },
    brownie: { pts: 15, r: 24, w: 25 },
    star: { pts: 50, r: 20, w: 5 },
    onion: { pts: 0, r: 22, w: 15, bad: true },
  };
  const bag = Object.entries(TYPES).flatMap(([k, v]) => Array(v.w).fill(k));

  let state = 'idle', score, lives, items, fx, catX, targetX, t0, last, spawnAcc, token = null, raf = 0;

  function reset() {
    score = 0; lives = 3; items = []; fx = []; catX = targetX = W / 2; spawnAcc = 0;
    t0 = performance.now(); last = t0;
    hud();
  }

  let base = +(G.base || 0);
  function paintLive() {
    const bar = $('gLiveBar');
    if (!bar) return;
    const total = base + (state === 'play' ? score : 0);
    bar.style.width = Math.min(100, total / G.goal * 100).toFixed(1) + '%';
    const add = $('gLiveAdd');
    if (add) add.textContent = state === 'play' && score ? '+' + score : '';
    $('gProgressBig').textContent = G.progressText.replace('{a}', total.toLocaleString()).replace('{b}', G.goal.toLocaleString()) + (total >= G.goal ? ' ✅' : '');
  }

  function hud() {
    $('gScore').textContent = score;
    paintLive();
    $('gLives').textContent = '❤️'.repeat(lives) + '🤍'.repeat(3 - lives);
    $('gTime').textContent = Math.max(0, Math.ceil(DURATION - (performance.now() - t0) / 1000));
  }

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

  let starting = false;
  async function start() {
    if (starting) return;
    starting = true;
    const btns = [$('gPlay'), $('gAgain')];
    btns.forEach(b => { b.disabled = true; });
    token = null;
    // Pedimos el boleto de la partida ANTES de empezar, para que los puntos sí se puedan guardar
    try {
      const j = await Promise.race([api({ action: 'start' }), new Promise((_, rej) => setTimeout(() => rej(new Error('timeout')), 6000))]);
      token = j.token || null;
    } catch (e) { token = null; }
    btns.forEach(b => { b.disabled = false; });
    starting = false;
    $('gStart').hidden = true; $('gEnd').hidden = true;
    reset();
    state = 'play';
    window.__shopBusy = true;
    cancelAnimationFrame(raf);
    raf = requestAnimationFrame(loop);
  }

  function showMsg(text, ok) {
    const msg = $('gMsg');
    msg.textContent = text;
    msg.className = 'notice ' + (ok ? 'notice-ok' : 'notice-warn');
    msg.hidden = false;
  }

  async function end() {
    state = 'over';
    window.__shopBusy = false;
    $('gFinal').textContent = score;
    $('gEnd').hidden = false;
    $('gMsg').hidden = true;
    const login = $('gLoginCta');
    if (login) login.hidden = true;
    if (!token) { showMsg(G.saveError, false); return; }
    let j;
    try {
      j = await api({ action: 'finish', token, score });
    } catch (e) {
      showMsg(G.saveError, false);
      return;
    }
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

  function spawn(elapsed) {
    const type = bag[Math.floor(Math.random() * bag.length)];
    const speed = 150 + elapsed * 4.2 + Math.random() * 60;
    items.push({ type, x: 30 + Math.random() * (W - 60), y: -30, vy: speed, rot: Math.random() * 6, vr: (Math.random() - .5) * 3 });
  }

  function loop(now) {
    raf = 0;
    if (state !== 'play') return;
    const dt = Math.min((now - last) / 1000, 0.05);
    last = now;
    const elapsed = (now - t0) / 1000;

    // Mover al gato hacia el dedo/mouse
    catX += (targetX - catX) * Math.min(1, dt * 14);
    catX = Math.max(40, Math.min(W - 40, catX));

    // Aparecen más cosas con el tiempo
    spawnAcc += dt;
    const every = Math.max(0.32, 0.85 - elapsed * 0.009);
    while (spawnAcc > every) { spawnAcc -= every; spawn(elapsed); }

    const catY = H - 70;
    for (const it of items) {
      it.y += it.vy * dt;
      it.rot += it.vr * dt;
      const T = TYPES[it.type];
      if (!it.done && Math.abs(it.x - catX) < 44 + T.r * 0.4 && Math.abs(it.y - catY) < 34) {
        it.done = true;
        if (T.bad) {
          lives--;
          burst(it.x, it.y, '#8f3b2e', '−1 ♥');
          if (navigator.vibrate) navigator.vibrate(120);
        } else {
          score += T.pts;
          burst(it.x, it.y, it.type === 'star' ? '#f5b301' : '#8a5a2b', '+' + T.pts);
        }
      }
    }
    items = items.filter(it => !it.done && it.y < H + 40);
    fx = fx.filter(f => (f.life -= dt) > 0);

    draw(elapsed);
    hud();
    if (lives <= 0 || elapsed >= DURATION) { end(); return; }
    raf = requestAnimationFrame(loop);
  }

  function burst(x, y, color, text) {
    fx.push({ x, y, text, color, life: 0.8, big: true });
    if (reduced) return;
    for (let i = 0; i < 8; i++) {
      const a = Math.random() * Math.PI * 2;
      fx.push({ x, y, vx: Math.cos(a) * 120, vy: Math.sin(a) * 120 - 60, color, life: 0.5 });
    }
  }

  // ---------- Dibujo ----------
  function drawCookie(x, y, r, rot, gold) {
    ctx.save(); ctx.translate(x, y); ctx.rotate(rot);
    ctx.fillStyle = gold ? '#f7c948' : '#d39a5a';
    ctx.beginPath();
    for (let i = 0; i <= 14; i++) {
      const a = i / 14 * Math.PI * 2, rr = r * (0.92 + 0.08 * Math.sin(i * 2.7));
      ctx[i ? 'lineTo' : 'moveTo'](Math.cos(a) * rr, Math.sin(a) * rr);
    }
    ctx.fill();
    ctx.fillStyle = gold ? '#b8860b' : '#3a1f10';
    [[-.4, -.3], [.35, -.2], [-.1, .35], [.3, .4], [-.45, .2], [.05, -.5]].forEach(([a, b]) => {
      ctx.beginPath(); ctx.arc(a * r, b * r, r * 0.13, 0, 7); ctx.fill();
    });
    if (gold) { ctx.fillStyle = '#fff'; ctx.font = `${r}px sans-serif`; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText('★', 0, 1); }
    ctx.restore();
  }
  function drawBrownie(x, y, r, rot) {
    ctx.save(); ctx.translate(x, y); ctx.rotate(rot);
    ctx.fillStyle = '#40220f';
    ctx.beginPath(); ctx.moveTo(0, -r); ctx.lineTo(r * 0.95, r * 0.7); ctx.lineTo(-r * 0.95, r * 0.7); ctx.closePath(); ctx.fill();
    ctx.fillStyle = '#6b3a1c';
    ctx.beginPath(); ctx.moveTo(0, -r * 0.65); ctx.lineTo(r * 0.6, r * 0.45); ctx.lineTo(-r * 0.6, r * 0.45); ctx.closePath(); ctx.fill();
    ctx.restore();
  }
  // Cebolla dibujada a mano (los emojis salen transparentes en algunos celulares)
  function drawOnion(x, y, r, rot) {
    ctx.save(); ctx.translate(x, y); ctx.rotate(Math.sin(rot) * 0.25);
    // Aro rojo de "¡cuidado!"
    ctx.globalAlpha = 1;
    ctx.fillStyle = 'rgba(226,56,77,.18)';
    ctx.beginPath(); ctx.arc(0, 2, r * 1.35, 0, 7); ctx.fill();
    ctx.strokeStyle = '#8f3b2e'; ctx.lineWidth = 3; ctx.setLineDash([6, 5]);
    ctx.beginPath(); ctx.arc(0, 2, r * 1.35, 0, 7); ctx.stroke();
    ctx.setLineDash([]);
    // Brotes verdes
    ctx.strokeStyle = '#3f9b3a'; ctx.lineWidth = 4; ctx.lineCap = 'round';
    ctx.beginPath(); ctx.moveTo(0, -r * 0.8); ctx.quadraticCurveTo(-r * 0.15, -r * 1.35, -r * 0.45, -r * 1.55); ctx.stroke();
    ctx.beginPath(); ctx.moveTo(0, -r * 0.8); ctx.quadraticCurveTo(r * 0.2, -r * 1.3, r * 0.4, -r * 1.6); ctx.stroke();
    // Bulbo morado con forma de gota
    const g = ctx.createRadialGradient(-r * 0.3, -r * 0.1, r * 0.1, 0, r * 0.1, r * 1.1);
    g.addColorStop(0, '#d79bd6'); g.addColorStop(0.55, '#9b3f98'); g.addColorStop(1, '#5e1f5c');
    ctx.fillStyle = g;
    ctx.beginPath();
    ctx.moveTo(0, -r * 0.95);
    ctx.bezierCurveTo(r * 0.55, -r * 0.55, r * 1.05, r * 0.05, r * 0.8, r * 0.55);
    ctx.bezierCurveTo(r * 0.6, r * 0.95, -r * 0.6, r * 0.95, -r * 0.8, r * 0.55);
    ctx.bezierCurveTo(-r * 1.05, r * 0.05, -r * 0.55, -r * 0.55, 0, -r * 0.95);
    ctx.closePath(); ctx.fill();
    ctx.strokeStyle = '#4a1347'; ctx.lineWidth = 2.5; ctx.stroke();
    // Rayitas de las capas
    ctx.strokeStyle = 'rgba(255,255,255,.55)'; ctx.lineWidth = 1.8;
    [-0.4, 0, 0.4].forEach(k => {
      ctx.beginPath(); ctx.moveTo(k * r * 0.4, -r * 0.75); ctx.quadraticCurveTo(k * r * 1.3, r * 0.1, k * r * 0.6, r * 0.75); ctx.stroke();
    });
    // Raíces
    ctx.strokeStyle = '#c9a77a'; ctx.lineWidth = 2;
    [-0.25, 0, 0.25].forEach(k => { ctx.beginPath(); ctx.moveTo(k * r, r * 0.82); ctx.lineTo(k * r * 1.4, r * 1.1); ctx.stroke(); });
    // Carita enojada para que se entienda que es "mala"
    ctx.fillStyle = '#fff';
    ctx.beginPath(); ctx.arc(-r * 0.3, r * 0.1, r * 0.17, 0, 7); ctx.arc(r * 0.3, r * 0.1, r * 0.17, 0, 7); ctx.fill();
    ctx.fillStyle = '#2a211b';
    ctx.beginPath(); ctx.arc(-r * 0.27, r * 0.14, r * 0.08, 0, 7); ctx.arc(r * 0.27, r * 0.14, r * 0.08, 0, 7); ctx.fill();
    ctx.strokeStyle = '#2a211b'; ctx.lineWidth = 2;
    ctx.beginPath(); ctx.moveTo(-r * 0.48, -r * 0.12); ctx.lineTo(-r * 0.15, 0); ctx.moveTo(r * 0.48, -r * 0.12); ctx.lineTo(r * 0.15, 0); ctx.stroke();
    ctx.beginPath(); ctx.arc(0, r * 0.55, r * 0.18, Math.PI * 1.15, Math.PI * 1.85); ctx.stroke();
    ctx.restore();
  }

  function draw(elapsed) {
    // Fondo: cuadritos como el papel de las cajas
    ctx.fillStyle = '#faf6f0'; ctx.fillRect(0, 0, W, H);
    ctx.fillStyle = 'rgba(226,56,77,.07)';
    for (let y = 0; y < H; y += 40) for (let x = (y / 40) % 2 ? 40 : 0; x < W; x += 80) ctx.fillRect(x, y, 40, 40);

    for (const it of items) {
      const r = TYPES[it.type].r;
      if (it.type === 'cookie') drawCookie(it.x, it.y, r, it.rot, false);
      else if (it.type === 'star') drawCookie(it.x, it.y, r, it.rot, true);
      else if (it.type === 'brownie') drawBrownie(it.x, it.y, r, it.rot);
      else drawOnion(it.x, it.y, r, it.rot);
    }

    // Gato (logo recortado en círculo)
    const cy = H - 70, cr = 42;
    ctx.save();
    ctx.fillStyle = 'rgba(58,48,40,.18)';
    ctx.beginPath(); ctx.ellipse(catX, cy + cr + 8, cr * 0.9, 8, 0, 0, 7); ctx.fill();
    ctx.beginPath(); ctx.arc(catX, cy, cr, 0, 7); ctx.closePath(); ctx.clip();
    if (catImg.complete && catImg.naturalWidth) {
      ctx.drawImage(catImg, 80, 60, 340, 340, catX - cr * 1.25, cy - cr * 1.2, cr * 2.5, cr * 2.5);
    } else { ctx.fillStyle = '#c9a961'; ctx.fill(); }
    ctx.restore();
    ctx.strokeStyle = '#3a3028'; ctx.lineWidth = 3;
    ctx.beginPath(); ctx.arc(catX, cy, cr, 0, 7); ctx.stroke();

    // Efectos
    for (const f of fx) {
      ctx.globalAlpha = Math.max(0, f.life / (f.big ? 0.8 : 0.5));
      if (f.big) {
        ctx.fillStyle = f.color; ctx.font = 'bold 22px Playfair Display, sans-serif'; ctx.textAlign = 'center';
        ctx.fillText(f.text, f.x, f.y - (0.8 - f.life) * 60);
      } else {
        f.x += f.vx * 0.016; f.y += f.vy * 0.016; f.vy += 6;
        ctx.fillStyle = f.color; ctx.fillRect(f.x, f.y, 4, 4);
      }
      ctx.globalAlpha = 1;
    }

    // Barra de tiempo
    ctx.fillStyle = 'rgba(58,48,40,.15)'; ctx.fillRect(0, 0, W, 6);
    ctx.fillStyle = '#c9a961'; ctx.fillRect(0, 0, W * Math.max(0, 1 - elapsed / DURATION), 6);
  }

  // ---------- Controles ----------
  function toCanvasX(clientX) {
    const r = cv.getBoundingClientRect();
    return (clientX - r.left) / r.width * W;
  }
  cv.addEventListener('pointermove', e => { targetX = toCanvasX(e.clientX); });
  cv.addEventListener('pointerdown', e => { targetX = toCanvasX(e.clientX); cv.setPointerCapture(e.pointerId); });
  cv.addEventListener('touchmove', e => e.preventDefault(), { passive: false });
  const keys = {};
  addEventListener('keydown', e => {
    if (state !== 'play') return;
    if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') { keys[e.key] = true; e.preventDefault(); }
  });
  addEventListener('keyup', e => { keys[e.key] = false; });
  setInterval(() => {
    if (state !== 'play') return;
    if (keys.ArrowLeft) targetX = catX - 60;
    if (keys.ArrowRight) targetX = catX + 60;
  }, 30);
  document.addEventListener('visibilitychange', () => { if (document.hidden && state === 'play') { last = performance.now(); } });

  $('gPlay').addEventListener('click', start);
  $('gAgain').addEventListener('click', start);

  // Pantalla inicial
  reset(); state = 'idle';
  catImg.onload = () => draw(0);
  draw(0);
})();
