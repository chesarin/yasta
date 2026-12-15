// "Rally": carrito por colinas y montañas. 1 metro = 1 punto; la meta está a 1 km (= 1,000 puntos).
// Si el carro se voltea o el gato toca el suelo con la cabeza, pierdes. Si una montaña te detiene 10 s, también.
(function () {
  'use strict';
  const A = window.Arcade, W = A.W, H = A.H;
  const PX = 30, GOAL = 1000, TIME = 180;
  const G = -15.5, GAS = 20, BRAKE = 12, VMAX = 21, R = 0.45, L = 2.4, TOP = 1.25;
  const DIAG = Math.hypot(L / 2, TOP);
  const BTN = [
    { key: 'left', label: 'FRENO', x: 14, y: 556, w: 140, h: 72, color: '#4a3426' },
    { key: 'right', label: 'GAS', x: W - 154, y: 556, w: 140, h: 72, color: '#06a65a' },
  ];

  // Terreno: colinas que crecen con la distancia + montañas cada ~110 m
  const mts = [];
  for (let x = 90; x < GOAL + 200; x += 95 + ((x * 7) % 40)) mts.push({ x, h: Math.min(13, 2.5 + x / 85), w: 14 + ((x * 13) % 9) });
  function ground(x) {
    const k = Math.min(1, Math.max(0, (x - 8) / 30));
    const a1 = Math.min(8, 1.6 + x / 140), a2 = Math.min(3.5, 0.6 + x / 300);
    let h = k * (a1 * Math.sin(x * 0.045) + a2 * Math.sin(x * 0.11 + 1.3) + 0.5 * Math.sin(x * 0.37 + 0.4));
    for (const m of mts) { const d = (x - m.x) / m.w; if (d > -3 && d < 3) h += m.h * Math.exp(-d * d); }
    return h;
  }
  const slope = x => (ground(x + 0.05) - ground(x - 0.05)) / 0.1;

  const pt = (x, y) => ({ x, y, px: x, py: y });
  function constrain(a, b, len, stiff = 1) {
    const dx = b.x - a.x, dy = b.y - a.y, d = Math.hypot(dx, dy) || 1e-6, diff = (d - len) / d * 0.5 * stiff;
    a.x += dx * diff; a.y += dy * diff; b.x -= dx * diff; b.y -= dy * diff;
  }

  const g = {
    id: 'rally',
    buttons: () => BTN,
    reset() {
      const x0 = 4, y0 = ground(4) + R + 0.05;
      this.w1 = pt(x0, y0); this.w2 = pt(x0 + L, ground(x0 + L) + R + 0.05);
      this.top = pt(x0 + L / 2, Math.max(this.w1.y, this.w2.y) + TOP);
      Object.assign(this, { score: 0, t: 0, over: false, dist: 0, best: 0, bestT: 0, spin: 0, contact: 0, upside: 0, crashed: false, won: false, end: '', camX: x0, camY: y0, fade: 0 });
    },
    update(dt, inp) {
      this.t += dt;
      if (this.crashed || this.won) { this.fade += dt; if (this.fade > 1.1) this.over = true; return; }
      if (this.t > TIME) { this.end = 'time'; this.over = true; return; }
      const throttle = (inp.right ? 1 : 0) - (inp.left ? 1 : 0);
      const steps = 8, h = dt / steps, wx0 = this.w1.x;
      const pts = [this.w1, this.w2, this.top];
      for (let s = 0; s < steps; s++) {
        const ux = this.w2.x - this.w1.x, uy = this.w2.y - this.w1.y, ul = Math.hypot(ux, uy);
        const u = { x: ux / ul, y: uy / ul }, n = { x: -u.y, y: u.x };
        for (const p of pts) {
          const vx = (p.x - p.px) * 0.9995, vy = (p.y - p.py) * 0.9995;
          p.px = p.x; p.py = p.y;
          let ax = 0, ay = G;
          if (p !== this.top) {
            if (this.contact && throttle) {
              const sl = slope(p.x), tl = Math.hypot(1, sl), tx = 1 / tl, ty = sl / tl;
              const vAlong = (vx * tx + vy * ty) / h;
              const f = throttle > 0 ? (vAlong < VMAX ? GAS : 0) : (vAlong > -8 ? -BRAKE : 0);
              ax += tx * f; ay += ty * f;
            }
            // inclinación: gas levanta la nariz, freno la baja (más fuerte en el aire)
            const tq = throttle * (this.contact ? 2.2 : 7.5) * (p === this.w2 ? 1 : -1);
            ax += n.x * tq; ay += n.y * tq;
          }
          p.x += vx + ax * h * h; p.y += vy + ay * h * h;
        }
        for (let i = 0; i < 4; i++) { constrain(this.w1, this.w2, L); constrain(this.w1, this.top, DIAG); constrain(this.w2, this.top, DIAG); }
        let c = 0;
        for (const p of [this.w1, this.w2]) {
          const sl = slope(p.x), nl = Math.hypot(sl, 1), nx = -sl / nl, ny = 1 / nl;
          const dist = (p.y - ground(p.x)) * ny;
          if (dist < R) {
            const pen = R - dist;
            p.x += nx * pen; p.y += ny * pen;
            let vx = p.x - p.px, vy = p.y - p.py;
            const vn = vx * nx + vy * ny;
            if (vn < 0) { vx -= vn * nx * 1.15; vy -= vn * ny * 1.15; }
            const vt = vx * -ny + vy * nx; // fricción de rodamiento muy pequeña
            vx -= -ny * vt * 0.002; vy -= nx * vt * 0.002;
            p.px = p.x - vx; p.py = p.y - vy;
            c++;
          }
        }
        this.contact = c;
        // cabeza del gato contra el suelo = choque
        const top = this.top, sl = slope(top.x), ny = 1 / Math.hypot(sl, 1);
        if ((top.y - ground(top.x)) * ny < 0.38) { this.crash(); return; }
      }
      // volcado: carro de cabeza mucho tiempo
      const ux = this.w2.x - this.w1.x, uy = this.w2.y - this.w1.y;
      const upY = ux / Math.hypot(ux, uy); // componente vertical de la normal del carro
      this.upside = upY < -0.2 ? this.upside + dt : 0;
      if (this.upside > 1.2) { this.crash(); return; }
      this.spin += (this.w1.x - wx0) / R;
      this.dist = Math.max(0, (this.w1.x + this.w2.x) / 2 - 5.2);
      if (this.dist > this.best + 1) { this.best = this.dist; this.bestT = this.t; }
      this.score = Math.min(GOAL, Math.floor(this.best));
      if (this.best >= GOAL) { this.won = true; this.score = GOAL; this.end = 'goal'; if (navigator.vibrate) navigator.vibrate([60, 60, 120]); return; }
      if (this.t - this.bestT > 10) { this.end = 'stuck'; this.over = true; }
      // cámara suave
      const cx = (this.w1.x + this.w2.x) / 2, cy = (this.w1.y + this.w2.y) / 2;
      this.camX += (cx - this.camX) * Math.min(1, dt * 6);
      this.camY += (cy - this.camY) * Math.min(1, dt * 3);
    },
    crash() { this.crashed = true; this.end = 'crash'; if (navigator.vibrate) navigator.vibrate(200); },
    draw(c) {
      const ox = W * 0.32 - this.camX * PX, oy = H * 0.52 + this.camY * PX;
      const sx = x => ox + x * PX, sy = y => oy - y * PX;
      const sky = c.createLinearGradient(0, 0, 0, H);
      sky.addColorStop(0, '#ffcf8a'); sky.addColorStop(1, '#f5e6d3');
      c.fillStyle = sky; c.fillRect(0, 0, W, H);
      // montañas lejanas
      c.fillStyle = 'rgba(217,86,11,.18)';
      c.beginPath(); c.moveTo(0, H);
      for (let x = 0; x <= W; x += 8) { const wx = (x - W * 0.32) / PX * 0.25 + this.camX * 0.25; c.lineTo(x, H * 0.45 - (Math.sin(wx * 0.08) * 40 + Math.sin(wx * 0.21) * 18) - 20); }
      c.lineTo(W, H); c.fill();
      // terreno: chocolate con betún crema y chispitas
      const x0 = (0 - ox) / PX, x1 = (W - ox) / PX;
      c.beginPath(); c.moveTo(0, H);
      for (let x = x0; x <= x1 + 0.2; x += 0.2) c.lineTo(sx(x), sy(ground(x)));
      c.lineTo(W, H); c.closePath();
      c.fillStyle = '#5b2f15'; c.fill();
      c.lineWidth = 10; c.strokeStyle = '#f4e3c6'; c.lineJoin = 'round';
      c.beginPath(); for (let x = x0; x <= x1 + 0.2; x += 0.2) { const X = sx(x), Y = sy(ground(x)) + 4; x === x0 ? c.moveTo(X, Y) : c.lineTo(X, Y); } c.stroke();
      const cols = ['#8f3b2e', '#c9a961', '#faf6f0', '#f28fa5'];
      for (let x = Math.floor(x0); x < x1; x += 1) { const r = Math.abs(Math.sin(x * 12.9898) * 43758.5) % 1; c.fillStyle = cols[Math.floor(r * 4)]; c.fillRect(sx(x + r), sy(ground(x + r)) + 16 + r * 30, 7, 3); }
      // letreros cada 100 m y meta
      for (let m = 100; m <= GOAL; m += 100) {
        const x = m + 5.2; if (x < x0 - 3 || x > x1 + 3) continue;
        const gx = sx(x), gy = sy(ground(x));
        c.fillStyle = '#3a3028'; c.fillRect(gx - 2, gy - 70, 4, 70);
        if (m === GOAL) {
          for (let i = 0; i < 6; i++) for (let j = 0; j < 4; j++) { c.fillStyle = (i + j) % 2 ? '#fff' : '#222'; c.fillRect(gx + 2 + i * 9, gy - 70 + j * 9, 9, 9); }
          c.fillStyle = '#8a5a2b'; c.font = '700 20px Playfair Display, sans-serif'; c.textAlign = 'center'; c.fillText('META 1 km', gx + 28, gy - 80);
        } else {
          c.fillStyle = '#faf6f0'; c.beginPath(); c.roundRect(gx - 30, gy - 96, 60, 28, 8); c.fill();
          c.fillStyle = '#3a3028'; c.font = '700 16px Playfair Display, sans-serif'; c.textAlign = 'center'; c.fillText(m + ' m', gx, gy - 76);
        }
      }
      // carrito
      const w1 = { x: sx(this.w1.x), y: sy(this.w1.y) }, w2 = { x: sx(this.w2.x), y: sy(this.w2.y) }, tp = { x: sx(this.top.x), y: sy(this.top.y) };
      const ang = Math.atan2(w2.y - w1.y, w2.x - w1.x);
      const mid = { x: (w1.x + w2.x) / 2, y: (w1.y + w2.y) / 2 };
      c.save(); c.translate(mid.x, mid.y); c.rotate(ang);
      c.fillStyle = '#8f3b2e'; c.beginPath(); c.roundRect(-L * PX * 0.62, -24, L * PX * 1.24, 26, 9); c.fill();
      for (let i = 0; i < 8; i++) { c.fillStyle = i % 2 ? '#faf6f0' : '#8f3b2e'; c.fillRect(-L * PX * 0.55 + i * 10, -8, 10, 7); }
      c.fillStyle = '#3a3028'; c.fillRect(-6, -40, 4, 18);
      c.restore();
      A.drawCat(c, tp.x, tp.y + 6, 0.36 * PX + 4, ang);
      A.drawCookie(c, w1.x, w1.y, R * PX, this.spin);
      A.drawCookie(c, w2.x, w2.y, R * PX, this.spin);
      if (this.crashed) { c.fillStyle = 'rgba(226,56,77,' + Math.min(0.35, this.fade * 0.5) + ')'; c.fillRect(0, 0, W, H); }
      if (this.won) { c.fillStyle = '#06a65a'; c.font = '700 44px Playfair Display, sans-serif'; c.textAlign = 'center'; c.fillText('¡1 km! +1000', W / 2, H * 0.3); }
      // barra de avance a la meta
      c.fillStyle = 'rgba(255,255,255,.85)'; c.beginPath(); c.roundRect(20, 62, W - 40, 14, 7); c.fill();
      c.fillStyle = '#8a5a2b'; c.beginPath(); c.roundRect(20, 62, Math.max(14, (W - 40) * Math.min(1, this.best / GOAL)), 14, 7); c.fill();
    },
    hud() { return { score: this.score, mid: '📏 ' + Math.floor(this.best) + ' m', right: Math.max(0, Math.ceil(TIME - this.t)) + 's' }; },
    endNote() {
      const T = window.GAME.rallyEnd || {};
      return ({ crash: T.crash, stuck: T.stuck, time: T.time, goal: T.goal }[this.end] || '').replace('{m}', Math.floor(this.best));
    },
  };
  A.run(g);
})();
