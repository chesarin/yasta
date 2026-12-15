// "Volador": toca para aletear y pasa entre las barras de chocolate. +10 por cada barra.
(function () {
  'use strict';
  const A = window.Arcade, W = A.W, H = A.H;
  const GRAV = 1500, FLAP = -470, SPEED = 165, GAP = 185, EVERY = 1.45, GROUND = H - 70, R = 24;
  const g = {
    id: 'volador', tapAnywhere: true,
    reset() {
      this.y = H * 0.42; this.vy = 0; this.t = 0; this.score = 0; this.over = false; this.started = false;
      this.pipes = []; this.next = 0.9; this.passed = 0; this.dead = 0; this.bgx = 0;
      this.clouds = Array.from({ length: 5 }, (_, i) => ({ x: i * 120 + Math.random() * 60, y: 60 + Math.random() * 220, s: .6 + Math.random() * .6 }));
    },
    update(dt, inp) {
      this.t += dt;
      if (this.dead) { // pequeña caída al chocar antes de terminar
        this.vy += GRAV * dt; this.y = Math.min(GROUND - R, this.y + this.vy * dt);
        this.dead += dt; if (this.dead > 0.9) this.over = true;
        return;
      }
      if (!this.started) { this.y = H * 0.42 + Math.sin(this.t * 4) * 8; if (inp.tap) this.started = true; else return; }
      if (inp.tap) this.vy = FLAP;
      this.vy = Math.min(this.vy + GRAV * dt, 700);
      this.y += this.vy * dt;
      this.bgx += SPEED * dt;
      this.next -= dt;
      if (this.next <= 0) {
        this.next += EVERY;
        const lvl = Math.min(1, this.passed / 25);
        const gap = GAP - lvl * 35;
        const top = 90 + Math.random() * (GROUND - gap - 180);
        this.pipes.push({ x: W + 40, top, gap, done: false, cookie: Math.random() < 0.35 });
      }
      for (const p of this.pipes) {
        p.x -= SPEED * (1 + Math.min(0.35, this.passed * 0.012)) * dt;
        if (!p.done && p.x + 36 < 120) { p.done = true; this.passed++; this.score += 10; }
        if (p.cookie && Math.abs(p.x - 120) < 26 && Math.abs(p.top + p.gap / 2 - this.y) < 34) { p.cookie = false; this.score += 5; }
        // choque con la barra
        if (120 + R - 6 > p.x - 36 && 120 - R + 6 < p.x + 36 && (this.y - R + 6 < p.top || this.y + R - 6 > p.top + p.gap)) this.crash();
      }
      this.pipes = this.pipes.filter(p => p.x > -80);
      if (this.y + R > GROUND || this.y - R < 0) this.crash();
    },
    crash() { if (!this.dead) { this.dead = 0.001; this.vy = -200; if (navigator.vibrate) navigator.vibrate(120); } },
    draw(c) {
      const sky = c.createLinearGradient(0, 0, 0, H);
      sky.addColorStop(0, '#ecd9b0'); sky.addColorStop(1, '#faf6f0');
      c.fillStyle = sky; c.fillRect(0, 0, W, H);
      c.fillStyle = 'rgba(255,255,255,.8)';
      for (const cl of this.clouds) {
        const x = ((cl.x - this.bgx * 0.3 * cl.s) % (W + 160) + W + 160) % (W + 160) - 80;
        c.beginPath(); c.ellipse(x, cl.y, 46 * cl.s, 18 * cl.s, 0, 0, Math.PI * 2); c.ellipse(x + 26 * cl.s, cl.y - 10 * cl.s, 30 * cl.s, 16 * cl.s, 0, 0, Math.PI * 2); c.fill();
      }
      for (const p of this.pipes) {
        bar(c, p.x - 36, -10, 72, p.top + 10, true);
        bar(c, p.x - 36, p.top + p.gap, 72, GROUND - p.top - p.gap, false);
        if (p.cookie) A.drawCookie(c, p.x, p.top + p.gap / 2, 14, this.t * 2, true);
      }
      // suelo cuadriculado rojo/crema (como el mantel de Lógica Café)
      for (let i = 0; i < 14; i++) {
        const x = ((i * 40 - this.bgx) % 560 + 560) % 560 - 40;
        for (let r = 0; r < 2; r++) { c.fillStyle = (i + r) % 2 ? '#faf6f0' : '#8f3b2e'; c.fillRect(x, GROUND + r * 35, 40, 35); }
      }
      c.fillStyle = '#3a3028'; c.fillRect(0, GROUND, W, 4);
      A.drawCat(c, 120, this.y, R, Math.max(-0.5, Math.min(0.9, this.vy / 900)));
      if (!this.started && !this.dead) {
        c.fillStyle = 'rgba(58,48,40,.85)'; c.font = '700 26px Playfair Display, sans-serif'; c.textAlign = 'center';
        c.fillText(window.GAME.tapToStart || 'Toca para volar', W / 2, H * 0.62);
      }
      if (this.passed || this.started) {
        c.fillStyle = '#fff'; c.strokeStyle = '#3a3028'; c.lineWidth = 6; c.font = '700 64px Playfair Display, sans-serif'; c.textAlign = 'center';
        c.strokeText(this.passed, W / 2, 150); c.fillText(this.passed, W / 2, 150);
      }
    },
    hud() { return { score: this.score, mid: '🍫 ' + this.passed, right: Math.floor(this.t) + 's' }; },
    endNote() { return (window.GAME.barsNote || '{n} barras').replace('{n}', this.passed); },
  };

  function bar(c, x, y, w, h, top) {
    if (h <= 0) return;
    c.fillStyle = '#5b2f15'; c.fillRect(x, y, w, h);
    c.fillStyle = '#40220f';
    for (let yy = y + 8; yy < y + h - 8; yy += 34) c.fillRect(x + 8, yy, w - 16, 24);
    c.fillStyle = 'rgba(255,255,255,.12)'; c.fillRect(x + 6, y, 8, h);
    // borde de "envoltura"
    const ey = top ? y + h - 22 : y;
    c.fillStyle = '#8f3b2e'; c.fillRect(x - 6, ey, w + 12, 22);
    c.fillStyle = '#c9a961'; c.fillRect(x - 6, ey + 8, w + 12, 5);
  }

  A.run(g);
})();
