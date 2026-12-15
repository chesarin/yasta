// Funciones comunes a todas las páginas: contador del carrito, app instalable (PWA) y encabezado.
(function () {
  'use strict';
  const S = window.SITE || {};

  // Contador del carrito (se guarda en el navegador)
  function paintCount() {
    let n = 0;
    try { n = JSON.parse(localStorage.getItem('shop_cart_v1') || '[]').reduce((s, l) => s + (l.qty || 0), 0); } catch (e) { n = 0; }
    document.querySelectorAll('.js-cart-count').forEach(el => { el.textContent = n; el.classList.toggle('zero', !n); });
  }
  paintCount();
  window.addEventListener('storage', paintCount);
  window.addEventListener('shop:cart', paintCount);

  // Sombra del encabezado al bajar
  const topbar = document.querySelector('.topbar');
  const onScroll = () => topbar && topbar.classList.toggle('scrolled', scrollY > 10);
  addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Service worker: la app funciona más rápido y sin conexión
  if ('serviceWorker' in navigator && location.protocol === 'https:') {
    // Si había una versión anterior instalada, al activarse la nueva se recarga la página una sola vez
    const hadController = !!navigator.serviceWorker.controller;
    let reloaded = false;
    navigator.serviceWorker.addEventListener('controllerchange', () => {
      // No recargar si el cliente está pagando o jugando
      if (hadController && !reloaded && !window.__shopBusy && !document.querySelector('.drawer:not([hidden])')) {
        reloaded = true;
        location.reload();
      }
    });
    addEventListener('load', () => {
      navigator.serviceWorker.register('sw.js', { updateViaCache: 'none' })
        .then(reg => { reg.update().catch(() => {}); setInterval(() => reg.update().catch(() => {}), 30 * 60 * 1000); })
        .catch(() => {});
    });
  }

  // ---------- Descargar / instalar la app ----------
  let deferred = null;
  const ua = navigator.userAgent;
  const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  const isIOS = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const isAndroid = /android/i.test(ua);
  const inApp = /FBAN|FBAV|Instagram|WhatsApp|Line\/|wv\)/i.test(ua);
  const bar = document.getElementById('installBar');
  const modal = document.getElementById('installModal');
  const DISMISS_KEY = 'tienda_install_dismissed';
  const buttons = () => document.querySelectorAll('.js-install');

  const INSTALLED_KEY = 'tienda_installed';
  const chromium = 'onbeforeinstallprompt' in window;
  let installed = standalone || localStorage.getItem(INSTALLED_KEY) === '1';
  if (standalone) localStorage.setItem(INSTALLED_KEY, '1');

  // ¿Se puede ofrecer la instalación?
  //  - Chrome/Edge/Android: solo si el navegador avisó que se puede instalar (si ya está instalada, no avisa).
  //  - iPhone/iPad (Safari): no hay forma de saberlo, se muestran instrucciones (se puede cerrar).
  //  - Otros navegadores (p. ej. Firefox en PC): no se ofrece.
  function canOffer() {
    if (installed) return false;
    if (deferred) return true;
    if (isIOS) return true;
    if (inApp) return true;
    return false;
  }

  function refresh() {
    const show = canOffer();
    buttons().forEach(b => (b.hidden = !show));
    document.querySelectorAll('.js-install-card').forEach(el => (el.hidden = installed));
    document.querySelectorAll('.js-install-ios').forEach(el => (el.hidden = !show || !isIOS));
    if (bar) {
      const dismissed = +localStorage.getItem(DISMISS_KEY) || 0;
      bar.hidden = !show || Date.now() - dismissed < 7 * 864e5;
    }
  }

  // Chrome en Android puede confirmar si la app ya está instalada
  if (!installed && navigator.getInstalledRelatedApps) {
    navigator.getInstalledRelatedApps().then(apps => {
      if (apps && apps.length) { installed = true; localStorage.setItem(INSTALLED_KEY, '1'); refresh(); }
    }).catch(() => {});
  }

  function showHelp() {
    if (!modal) { alert(S.ios); return; }
    const os = inApp ? 'inapp' : isIOS ? 'ios' : isAndroid ? 'android' : 'desktop';
    modal.querySelectorAll('.install-step').forEach(p => {
      const d = p.dataset.os;
      p.hidden = !(d === os || (os === 'inapp' && (d === 'ios' || d === 'android') && (d === 'ios') === isIOS));
      p.classList.toggle('main', d === os);
    });
    modal.hidden = false;
    document.body.classList.add('no-scroll');
  }

  addEventListener('beforeinstallprompt', e => {
    e.preventDefault();
    deferred = e;
    // Si el navegador ofrece instalar, entonces NO está instalada (p. ej. la desinstalaron)
    installed = false;
    localStorage.removeItem(INSTALLED_KEY);
    refresh();
  });
  addEventListener('appinstalled', () => { deferred = null; installed = true; localStorage.setItem(INSTALLED_KEY, '1'); refresh(); });

  document.addEventListener('click', async e => {
    if (e.target.closest('.js-install')) {
      if (standalone) { alert(S.installed); return; }
      if (deferred) {
        deferred.prompt();
        const choice = await deferred.userChoice.catch(() => null);
        deferred = null;
        if (choice && choice.outcome === 'accepted') { installed = true; localStorage.setItem(INSTALLED_KEY, '1'); }
        refresh();
      } else {
        showHelp();
      }
      return;
    }
    if (e.target.closest('.js-install-dismiss')) {
      localStorage.setItem(DISMISS_KEY, String(Date.now()));
      if (bar) bar.hidden = true;
      return;
    }
    if (e.target.closest('.js-install-close') || e.target === modal) {
      modal.hidden = true;
      document.body.classList.remove('no-scroll');
    }
  });
  refresh();
})();
