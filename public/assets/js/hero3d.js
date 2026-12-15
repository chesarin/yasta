// Escena 3D del encabezado: galletas y brownies flotando (three.js).
// Se carga solo si el navegador soporta WebGL y el usuario no pidió reducir animaciones.
import * as THREE from 'https://cdn.jsdelivr.net/npm/three@0.170.0/build/three.module.min.js';

export function start(canvas) {
  const host = canvas.parentElement;
  const isMobile = () => host.clientWidth < 760;

  // En celular: menos resolución, sin antialias y 30 cuadros por segundo para que no se trabe
  const lite = isMobile() || (navigator.hardwareConcurrency || 8) <= 4;
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: !lite, alpha: true, powerPreference: 'low-power' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, lite ? 1.25 : 2));
  const minFrameMs = lite ? 33 : 0;
  let lastDraw = 0;
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.1;

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(35, 1, 0.1, 100);
  camera.position.set(0, 0, 16);

  scene.add(new THREE.HemisphereLight(0xfff3e0, 0x8a5530, 1.6));
  const key = new THREE.DirectionalLight(0xfff0d6, 2.4);
  key.position.set(4, 7, 9);
  scene.add(key);
  const rim = new THREE.DirectionalLight(0xffa860, 1.4);
  rim.position.set(-7, -3, -5);
  scene.add(rim);

  // Números pseudoaleatorios fijos para que siempre se vea igual
  let seed = 1234;
  const rnd = () => ((seed = (seed * 16807) % 2147483647) / 2147483647);

  // ---------- Materiales ----------
  const M = (color, roughness = 0.8, extra = {}) => new THREE.MeshStandardMaterial({ color, roughness, metalness: 0, ...extra });
  const mats = {
    dough: M(0xd39a5a, 0.9),
    doughDark: M(0xb97c3e, 0.9),
    redVelvet: M(0xa3282f, 0.85),
    choc: M(0x3a1f10, 0.55),
    white: M(0xf6ead6, 0.6),
    pistachio: M(0x8fb35a, 0.7),
    brownie: M(0x40220f, 0.95),
    ganache: M(0x5b2f15, 0.28),
    hazelnut: M(0xa8702f, 0.65),
    mallow: M(0xf4e3c6, 0.75),
    toasted: M(0xc98a4b, 0.8),
  };

  // ---------- Galleta (perfil torneado con textura irregular) ----------
  const cookieProfile = [
    [0, -0.2], [0.8, -0.2], [0.95, -0.16], [1.02, -0.04], [1.0, 0.08], [0.9, 0.18],
    [0.7, 0.25], [0.45, 0.29], [0.2, 0.31], [0, 0.32],
  ].map(([x, y]) => new THREE.Vector2(x, y));

  function bumpyCookieGeometry() {
    const g = new THREE.LatheGeometry(cookieProfile, lite ? 32 : 56);
    const p = g.attributes.position;
    const v = new THREE.Vector3();
    for (let i = 0; i < p.count; i++) {
      v.fromBufferAttribute(p, i);
      // ruido en función de la posición: los vértices duplicados reciben el mismo valor (sin grietas)
      const n = 0.045 * Math.sin(v.x * 6.1 + v.z * 2.3) * Math.cos(v.z * 5.7 - v.x * 1.9)
              + 0.02 * Math.sin(v.x * 13.0 + v.z * 11.0 + v.y * 4.0);
      v.x *= 1 + n;
      v.z *= 1 + n;
      if (v.y > 0) v.y += n * 0.9;
      p.setXYZ(i, v.x, v.y, v.z);
    }
    g.computeVertexNormals();
    return g;
  }
  const cookieGeo = bumpyCookieGeometry();
  const chipGeo = new THREE.IcosahedronGeometry(0.12, 0);
  const bitGeo = new THREE.DodecahedronGeometry(0.08, 0);

  function cookie(doughMat, chips) {
    const g = new THREE.Group();
    g.add(new THREE.Mesh(cookieGeo, doughMat));
    for (const [mat, count, geo] of chips) {
      for (let k = 0; k < count; k++) {
        const a = rnd() * Math.PI * 2, r = Math.sqrt(rnd()) * 0.82;
        const c = new THREE.Mesh(geo, mat);
        c.position.set(Math.cos(a) * r, 0.31 - r * r * 0.17, Math.sin(a) * r);
        c.rotation.set(rnd() * 3, rnd() * 3, rnd() * 3);
        c.scale.setScalar(0.8 + rnd() * 0.6);
        g.add(c);
      }
    }
    g.rotation.x = Math.PI / 2; // la cara de arriba mira a la cámara
    const w = new THREE.Group();
    w.add(g);
    return w;
  }

  // ---------- Brownie triangular ----------
  const tri = new THREE.Shape();
  tri.moveTo(0, 1.15);
  tri.lineTo(-1.0, -0.6);
  tri.lineTo(1.0, -0.6);
  tri.closePath();
  const brownieGeo = new THREE.ExtrudeGeometry(tri, { depth: 0.55, bevelEnabled: true, bevelThickness: 0.07, bevelSize: 0.08, bevelSegments: 3 });
  brownieGeo.translate(0, 0, -0.3);
  const ganacheGeo = new THREE.ExtrudeGeometry(tri, { depth: 0.06, bevelEnabled: true, bevelThickness: 0.05, bevelSize: 0.05, bevelSegments: 4 });
  ganacheGeo.scale(0.86, 0.86, 1);
  ganacheGeo.translate(0, -0.02, 0.33);
  const ballGeo = new THREE.IcosahedronGeometry(0.34, 2);
  const mallowGeo = new THREE.CylinderGeometry(0.17, 0.17, 0.24, 16);

  function brownie(topping) {
    const g = new THREE.Group();
    g.add(new THREE.Mesh(brownieGeo, mats.brownie));
    g.add(new THREE.Mesh(ganacheGeo, mats.ganache));
    if (topping === 'ferrero') {
      for (const [x, y] of [[-0.05, 0.25], [0.25, -0.25]]) {
        const b = new THREE.Mesh(ballGeo, mats.hazelnut);
        b.position.set(x, y, 0.62);
        g.add(b);
      }
    } else if (topping === 'smores') {
      for (const [x, y] of [[0, 0.4], [-0.35, -0.2], [0.35, -0.2]]) {
        const m = new THREE.Mesh(mallowGeo, rnd() > 0.5 ? mats.mallow : mats.toasted);
        m.position.set(x, y, 0.52);
        m.rotation.x = Math.PI / 2 + (rnd() - 0.5) * 0.6;
        m.rotation.z = rnd() * 3;
        g.add(m);
      }
    } else {
      for (let k = 0; k < 6; k++) {
        const c = new THREE.Mesh(chipGeo, mats.white);
        c.position.set((rnd() - 0.5) * 1.0, (rnd() - 0.4) * 0.9, 0.45);
        c.rotation.set(rnd() * 3, rnd() * 3, rnd() * 3);
        g.add(c);
      }
    }
    const w = new THREE.Group();
    w.add(g);
    return w;
  }

  const makers = {
    choc: () => cookie(mats.dough, [[mats.choc, 12, chipGeo]]),
    pist: () => cookie(mats.doughDark, [[mats.white, 7, chipGeo], [mats.pistachio, 9, bitGeo]]),
    red: () => cookie(mats.redVelvet, [[mats.white, 10, chipGeo]]),
    ferrero: () => brownie('ferrero'),
    smores: () => brownie('smores'),
    classic: () => brownie('chips'),
  };

  // Posiciones relativas a la pantalla (fx, fy de -0.5 a 0.5), profundidad y escala
  const layouts = {
    desktop: [
      ['ferrero', 0.41, 0.27, 0.5, 1.15],
      ['choc', 0.09, -0.22, 1.6, 0.95],
      ['pist', 0.41, -0.25, -0.5, 1.1],
      ['red', 0.47, -0.02, -3, 0.8],
      ['smores', 0.10, 0.37, -3, 0.9],
      ['choc', -0.47, 0.43, -6, 0.75],
      ['classic', -0.42, -0.40, -5, 0.85],
    ],
    mobile: [
      ['ferrero', 0.32, 0.36, -1, 0.95],
      ['choc', -0.34, 0.40, -2, 0.85],
      ['pist', 0.40, -0.47, -1.5, 0.85],
      ['smores', -0.40, -0.46, -2.5, 0.8],
    ],
  };

  const world = new THREE.Group();
  scene.add(world);
  let items = [];

  function build() {
    world.clear();
    items = [];
    const mode = isMobile() ? 'mobile' : 'desktop';
    layouts[mode].forEach(([type, fx, fy, z, s], i) => {
      const obj = makers[type]();
      world.add(obj);
      items.push({ obj, fx, fy, z, s, phase: i * 1.7, spin: (i % 2 ? 1 : -1) * (0.12 + rnd() * 0.12), delay: i * 0.12 });
    });
    layoutItems();
    return mode;
  }

  function layoutItems() {
    const dist = camera.position.z;
    for (const it of items) {
      const d = dist - it.z;
      const h = 2 * Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)) * d;
      it.bx = it.fx * h * camera.aspect;
      it.by = it.fy * h;
    }
  }

  // ---------- Chispitas de colores ----------
  const sprinkleCount = lite ? 24 : 90;
  const sprGeo = new THREE.CapsuleGeometry(0.035, 0.16, 2, 6);
  const sprMat = new THREE.MeshStandardMaterial({ roughness: 0.5 });
  const sprinkles = new THREE.InstancedMesh(sprGeo, sprMat, sprinkleCount);
  const palette = [0xe2384d, 0xfbb85b, 0xfff8ef, 0xf28fa5, 0x7a4a26].map(c => new THREE.Color(c));
  const spr = [];
  for (let i = 0; i < sprinkleCount; i++) {
    spr.push({ x: (rnd() - 0.5) * 30, y: (rnd() - 0.5) * 14, z: -8 + rnd() * 10, r: rnd() * 6, v: 0.25 + rnd() * 0.45, rv: (rnd() - 0.5) * 2 });
    sprinkles.setColorAt(i, palette[i % palette.length]);
  }
  scene.add(sprinkles);
  const dummy = new THREE.Object3D();

  // ---------- Interacción ----------
  const pointer = { x: 0, y: 0, tx: 0, ty: 0 };
  window.addEventListener('pointermove', e => {
    pointer.tx = (e.clientX / window.innerWidth) * 2 - 1;
    pointer.ty = (e.clientY / window.innerHeight) * 2 - 1;
  }, { passive: true });

  let scrollV = 0, lastScroll = window.scrollY;
  window.addEventListener('scroll', () => {
    scrollV += (window.scrollY - lastScroll) * 0.002;
    lastScroll = window.scrollY;
  }, { passive: true });

  let mode = '';
  function resize() {
    const w = host.clientWidth, h = host.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    const m = isMobile() ? 'mobile' : 'desktop';
    if (m !== mode) mode = build(); else layoutItems();
  }
  new ResizeObserver(resize).observe(host);
  resize();

  // Pausa cuando el encabezado no se ve o la pestaña está oculta
  let visible = true;
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible) loop(); }).observe(host);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) loop(); });

  const clock = new THREE.Clock();
  const t0 = performance.now();
  let raf = 0;
  const easeOutBack = x => 1 + 2.2 * Math.pow(x - 1, 3) + 1.2 * Math.pow(x - 1, 2);

  function frame(now) {
    raf = 0;
    if (!visible || document.hidden) return;
    if (minFrameMs && now - lastDraw < minFrameMs) { loop(); return; }
    lastDraw = now;
    const dt = Math.min(clock.getDelta(), 0.05);
    const t = (performance.now() - t0) / 1000;

    pointer.x += (pointer.tx - pointer.x) * 0.05;
    pointer.y += (pointer.ty - pointer.y) * 0.05;
    scrollV *= 0.92;

    world.rotation.y = pointer.x * 0.12;
    world.rotation.x = pointer.y * 0.08;
    world.position.y = window.scrollY * 0.006;

    for (const it of items) {
      const p = Math.min(1, Math.max(0, (t - it.delay) / 0.9));
      const s = it.s * (p <= 0 ? 0.001 : easeOutBack(p));
      it.obj.scale.setScalar(Math.max(0.001, s));
      it.obj.position.set(
        it.bx + Math.sin(t * 0.6 + it.phase) * 0.15,
        it.by + Math.sin(t * 0.9 + it.phase) * 0.25,
        it.z
      );
      it.obj.rotation.x = Math.sin(t * 0.5 + it.phase) * 0.35 + pointer.y * 0.25;
      it.obj.rotation.y = Math.cos(t * 0.4 + it.phase) * 0.45 + pointer.x * 0.35;
      it.obj.children[0].rotation.z += it.spin * dt + scrollV * 0.6 * Math.sign(it.spin);
    }

    for (let i = 0; i < sprinkleCount; i++) {
      const s = spr[i];
      s.y -= s.v * dt;
      s.r += s.rv * dt;
      if (s.y < -8) { s.y = 8; s.x = (Math.random() - 0.5) * 30; }
      dummy.position.set(s.x + pointer.x * 0.4, s.y, s.z);
      dummy.rotation.set(s.r, s.r * 0.7, s.r * 1.3);
      dummy.updateMatrix();
      sprinkles.setMatrixAt(i, dummy.matrix);
    }
    sprinkles.instanceMatrix.needsUpdate = true;

    renderer.render(scene, camera);
    loop();
  }
  function loop() { if (!raf) raf = requestAnimationFrame(frame); }
  loop();
  canvas.classList.add('ready');
}
