// "Saltarín": plataformas de lado. Junta galletas (+10) y brownies (+15), pisa cebollas (+20),
// llega a cada banderita (+50). Si caes a un hueco o te toca una cebolla pierdes una vida. 3 vidas, 90 s.
(function () {
  'use strict';
  const A = window.Arcade, W = A.W, H = A.H;
  const GRAV = 1900, JUMP = -760, ACC = 1500, MAXV = 250, FRICTION = 9, R = 20, GROUND_Y = 470, TIME = 90;
  const BTN = [
    { key: 'left', label: '◀', x: 14, y: 556, w: 96, h: 70 },
    { key: 'right', label: '▶', x: 120, y: 556, w: 96, h: 70 },
    { key: 'jump', label: '⤒', x: W - 124, y: 556, w: 110, h: 70, color: '#8a5a2b' },
  ];
  let seed = 1;
  const rnd = () => ((seed = (seed * 16807) % 2147483647) / 2147483647);

  const g = {
    id: 'saltarin',
    buttons: () => BTN,
    reset() {
      seed = 1 + Math.floor(Math.random() * 100000);
      Object.assign(this, { score: 0, lives: 3, t: 0, over: false, cam: 0, inv: 0, flags: 0, msg: '', msgT: 0 });
      this.p = { x: 80, y: GROUND_Y - R, vx: 0, vy: 0, ground: true, face: 1, safeX: 80 };
      this.plats = []; this.items = []; this.enemies = []; this.flagsList = []; this.genX = 0;
      this.addPlat(0, GROUND_Y, 700, true);
      this.genX = 700;
      this.gen(W * 3);
    },
    addPlat(x, y, w, ground) { this.plats.push({ x, y, w, ground }); },
    gen(until) {
      while (this.genX < until) {
        const d = Math.min(1, this.genX / 9000); // se pone más difícil
        const gap = 70 + rnd() * (60 + d * 60);
        const x = this.genX + gap, w = 220 + rnd() * (300 - d * 120);
        this.addPlat(x, GROUND_Y, w, true);
        // galletas sobre el suelo
        for (let i = 0; i < 3; i++) if (rnd() < 0.55) this.items.push({ x: x + 40 + i * (w - 80) / 2, y: GROUND_Y - 50, type: rnd() < 0.25 ? 'brownie' : 'cookie' });
        // plataforma flotante con premios
        if (rnd() < 0.6) {
          const px = x + rnd() * Math.max(10, w - 140), py = GROUND_Y - 120 - rnd() * 70, pw = 110 + rnd() * 60;
          this.addPlat(px, py, pw, false);
          this.items.push({ x: px + pw / 2, y: py - 34, type: rnd() < 0.4 ? 'brownie' : 'cookie' });
        }
        // cebolla caminando
        if (w > 260 && rnd() < 0.45 + d * 0.3) this.enemies.push({ x: x + w * 0.6, y: GROUND_Y - 20, vx: -(45 + d * 40), min: x + 20, max: x + w - 20, alive: true, sq: 0 });
        // banderita cada ~1500 px
        if (Math.floor(x / 1500) > this.flagsList.length) this.flagsList.push({ x: x + w / 2, done: false });
        this.genX = x + w;
      }
    },
    hurt(fell) {
      if (this.inv > 0 && !fell) return;
      this.lives--; this.inv = 1.6;
      if (navigator.vibrate) navigator.vibrate(120);
      if (this.lives <= 0) { this.over = true; return; }
      const p = this.p;
      if (fell) { this.cam = Math.min(this.cam, p.safeX - 100); p.x = p.safeX; p.y = GROUND_Y - R - 40; p.vx = 0; p.vy = 0; }
      else { p.vy = -420; p.vx = -p.face * 220; }
    },
    update(dt, inp) {
      this.t += dt; this.inv = Math.max(0, this.inv - dt); this.msgT = Math.max(0, this.msgT - dt);
      if (this.t >= TIME) { this.over = true; return; }
      const p = this.p;
      const dir = (inp.right ? 1 : 0) - (inp.left ? 1 : 0);
      if (dir) { p.vx += dir * ACC * dt; p.face = dir; } else { p.vx -= p.vx * Math.min(1, FRICTION * dt); }
      p.vx = Math.max(-MAXV, Math.min(MAXV, p.vx));
      if (inp.jumpHit && p.ground) { p.vy = JUMP; p.ground = false; }
      if (!inp.jump && p.vy < -250) p.vy = -250; // salto corto si sueltas
      p.vy = Math.min(p.vy + GRAV * dt, 900);
      const oy = p.y;
      p.x += p.vx * dt; p.y += p.vy * dt;
      p.x = Math.max(this.cam + R, p.x);
      p.ground = false;
      for (const pl of this.plats) {
        if (p.x + R * 0.6 > pl.x && p.x - R * 0.6 < pl.x + pl.w && p.vy >= 0 && oy + R <= pl.y + 2 && p.y + R >= pl.y) {
          p.y = pl.y - R; p.vy = 0; p.ground = true;
          if (pl.ground) p.safeX = Math.max(pl.x + 30, Math.min(p.x, pl.x + pl.w - 30));
        }
      }
      if (p.y > H + 60) this.hurt(true);
      // premios
      for (const it of this.items) {
        if (!it.got && Math.hypot(it.x - p.x, it.y - p.y) < R + 16) { it.got = true; const v = it.type === 'brownie' ? 15 : 10; this.score += v; this.pop('+' + v); }
      }
      // cebollas
      for (const e of this.enemies) {
        if (!e.alive) { e.sq += dt; continue; }
        e.x += e.vx * dt; if (e.x < e.min || e.x > e.max) e.vx *= -1;
        if (Math.abs(e.x - p.x) < R + 16 && Math.abs(e.y - p.y) < R + 18) {
          if (p.vy > 60 && p.y < e.y - 8) { e.alive = false; p.vy = -480; this.score += 20; this.pop('+20'); }
          else this.hurt(false);
        }
      }
      for (const f of this.flagsList) if (!f.done && p.x > f.x) { f.done = true; this.flags++; this.score += 50; this.pop('🚩 +50'); }
      // cámara y generación
      this.cam = Math.max(this.cam, p.x - W * 0.38);
      this.gen(this.cam + W * 2.5);
      const cut = this.cam - 200;
      this.plats = this.plats.filter(o => o.x + o.w > cut);
      this.items = this.items.filter(o => o.x > cut && !o.got);
      this.enemies = this.enemies.filter(o => o.x > cut && (o.alive || o.sq < 0.5));
    },
    pop(m) { this.msg = m; this.msgT = 0.7; },
    draw(c) {
      const sky = c.createLinearGradient(0, 0, 0, H);
      sky.addColorStop(0, '#e8d5a8'); sky.addColorStop(1, '#faf6f0');
      c.fillStyle = sky; c.fillRect(0, 0, W, H);
      // colinas de fondo (parallax)
      c.fillStyle = '#f6c98a';
      for (let i = -1; i < 6; i++) { const x = i * 220 - (this.cam * 0.3) % 220; c.beginPath(); c.ellipse(x, GROUND_Y + 30, 160, 120, 0, Math.PI, 0); c.fill(); }
      c.save(); c.translate(-this.cam, 0);
      for (const pl of this.plats) {
        if (pl.ground) {
          c.fillStyle = '#4a3426'; c.fillRect(pl.x, pl.y, pl.w, H - pl.y);
          for (let x = pl.x; x < pl.x + pl.w; x += 28) { c.fillStyle = (Math.floor(x / 28) % 2) ? '#faf6f0' : '#8f3b2e'; c.fillRect(x, pl.y, Math.min(28, pl.x + pl.w - x), 14); }
        } else {
          c.fillStyle = '#5b2f15'; c.beginPath(); c.roundRect(pl.x, pl.y, pl.w, 18, 8); c.fill();
          c.fillStyle = '#f4e3c6'; c.fillRect(pl.x + 6, pl.y + 3, pl.w - 12, 4);
        }
      }
      for (const f of this.flagsList) {
        c.fillStyle = '#3a3028'; c.fillRect(f.x - 2, GROUND_Y - 90, 4, 90);
        c.fillStyle = f.done ? '#06c167' : '#8f3b2e'; c.beginPath(); c.moveTo(f.x + 2, GROUND_Y - 90); c.lineTo(f.x + 44, GROUND_Y - 76); c.lineTo(f.x + 2, GROUND_Y - 62); c.fill();
      }
      for (const it of this.items) {
        const bob = Math.sin(this.t * 4 + it.x) * 4;
        if (it.type === 'brownie') { c.save(); c.translate(it.x, it.y + bob); c.fillStyle = '#40220f'; c.beginPath(); c.moveTo(0, -16); c.lineTo(15, 12); c.lineTo(-15, 12); c.closePath(); c.fill(); c.fillStyle = '#f4e3c6'; c.fillRect(-4, -2, 6, 6); c.restore(); }
        else A.drawCookie(c, it.x, it.y + bob, 14, this.t);
      }
      for (const e of this.enemies) {
        if (e.alive) A.drawOnion(c, e.x, e.y, 18, this.t);
        else { c.save(); c.translate(e.x, e.y + 10); c.scale(1.3, 0.35); A.drawOnion(c, 0, 0, 18, 0); c.restore(); }
      }
      const p = this.p;
      if (!(this.inv > 0 && Math.floor(this.t * 12) % 2)) A.drawCat(c, p.x, p.y, R, p.vx / 900);
      if (this.msgT > 0) { c.fillStyle = '#8a5a2b'; c.font = '700 24px Playfair Display, sans-serif'; c.textAlign = 'center'; c.fillText(this.msg, p.x, p.y - 40 - (0.7 - this.msgT) * 40); }
      c.restore();
    },
    hud() { return { score: this.score, mid: '❤️'.repeat(Math.max(0, this.lives)) + '🤍'.repeat(3 - Math.max(0, this.lives)), right: Math.max(0, Math.ceil(TIME - this.t)) }; },
    endNote() { return '🚩 ' + this.flags; },
  };
  A.run(g);
})();
