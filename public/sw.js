// Service worker de Lógica Café.
// - Páginas, estilos y scripts: SIEMPRE se piden al servidor primero (así nunca se ven versiones viejas);
//   la copia guardada solo se usa si no hay internet.
// - Imágenes: se muestran desde la copia guardada y se actualizan en segundo plano.
const VERSION = 'tienda-v6';
const OFFLINE = 'offline.html';

self.addEventListener('install', e => {
  e.waitUntil(caches.open(VERSION).then(c => c.addAll([OFFLINE, 'assets/img/icon-192.png', 'assets/img/logos/logo3.jpeg'])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', e => {
  e.waitUntil(
    caches.keys().then(keys => Promise.all(keys.filter(k => k !== VERSION).map(k => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', e => {
  const req = e.request;
  const url = new URL(req.url);
  if (req.method !== 'GET' || url.origin !== location.origin) return;
  if (/\/(api|admin)\//.test(url.pathname) || /(pedido|cuenta|juego)\.php|sitemap|sw\.js/.test(url.pathname)) return;

  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));
    return;
  }

  if (/\.(css|js)$/.test(url.pathname)) {
    e.respondWith(
      fetch(req).then(res => {
        if (res.ok) { const copy = res.clone(); caches.open(VERSION).then(c => c.put(req, copy)); }
        return res;
      }).catch(() => caches.match(req))
    );
    return;
  }

  if (/\.(png|jpe?g|webp|svg|woff2?)$/.test(url.pathname)) {
    e.respondWith(
      caches.open(VERSION).then(async cache => {
        const hit = await cache.match(req);
        const net = fetch(req).then(res => { if (res.ok) cache.put(req, res.clone()); return res; }).catch(() => hit);
        return hit || net;
      })
    );
  }
});
