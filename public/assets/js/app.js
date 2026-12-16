// Tienda: carrito, sabores, entrega, inicio de sesión con Google y pago.
(function () {
  'use strict';
  const data = window.SHOP || { products: [], open: false, t: {} };
  const T = (k, vars) => { let s = (data.t || {})[k] || k; for (const v in (vars || {})) s = s.split('{' + v + '}').join(vars[v]); return s; };
  const byId = new Map(data.products.map(p => [p.id, p]));
  const KEY = 'shop_cart_v1';
  const $ = s => document.querySelector(s);
  const locale = data.lang === 'en' ? 'en-US' : 'es-MX';
  const fmt = n => '$' + Number(n).toLocaleString(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const optLabel = (p, v) => { const o = p.options.find(x => x.value === v); return o ? o.label : v; };
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ---------- Carrito ----------
  let cart = [];
  try { cart = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) { cart = []; }
  cart = cart.filter(l => byId.has(l.id) && !byId.get(l.id).sold_out);

  const save = () => { localStorage.setItem(KEY, JSON.stringify(cart)); render(); dispatchEvent(new Event('shop:cart')); };
  const lineKey = l => l.id + '|' + (l.option || '') + '|' + (l.note || '');

  function addLine(id, option, note, qty) {
    const nl = { id, option: option || '', note: (note || '').trim(), qty };
    const ex = cart.find(l => lineKey(l) === lineKey(nl));
    if (ex) ex.qty = Math.min(50, ex.qty + qty); else cart.push(nl);
    save();
    bump();
    flyToCart(id);
    toast(T('added'));
  }

  function bump() {
    for (const b of [$('#openCart'), $('#cartBar'), $('#tabCart')]) {
      if (!b) continue;
      b.classList.remove('bump'); void b.offsetWidth; b.classList.add('bump');
    }
  }

  function visible(el) { return el && !el.hidden && getComputedStyle(el).display !== 'none' && el.getBoundingClientRect().width > 0; }

  function flyToCart(id) {
    if (reduced) return;
    const btn = document.querySelector(`[data-add="${id}"]`);
    const img = btn && btn.closest('.card') && btn.closest('.card').querySelector('.card-img img');
    const target = [$('#tabCart'), $('#openCart')].find(visible);
    if (!img || !target) return;
    const a = img.getBoundingClientRect(), b = target.getBoundingClientRect();
    if (a.bottom < 0 || a.top > innerHeight) return;
    const f = img.cloneNode();
    f.className = 'fly';
    Object.assign(f.style, { left: a.left + a.width / 2 - 40 + 'px', top: a.top + a.height / 2 - 40 + 'px' });
    document.body.appendChild(f);
    f.animate([
      { transform: 'translate(0,0) scale(1)', opacity: 1 },
      { transform: `translate(${(b.left + b.width / 2) - (a.left + a.width / 2)}px, ${(b.top + b.height / 2) - (a.top + a.height / 2)}px) scale(.2)`, opacity: .4 }
    ], { duration: 650, easing: 'cubic-bezier(.5,-0.3,.7,1)' }).onfinish = () => f.remove();
  }

  let toastTimer;
  function toast(msg) {
    let t = $('#toast');
    if (!t) { t = document.createElement('div'); t.id = 'toast'; t.className = 'toast'; t.setAttribute('role', 'status'); document.body.appendChild(t); }
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 1800);
  }

  const total = () => cart.reduce((s, l) => s + byId.get(l.id).price * l.qty, 0);
  const totalBase = () => cart.reduce((s, l) => s + byId.get(l.id).base * l.qty, 0);
  const count = () => cart.reduce((s, l) => s + l.qty, 0);

  function render() {
    const n = count();
    const cc = $('#cartCount'); if (cc) cc.textContent = n;
    const box = $('#cartItems');
    if (!cart.length) {
      box.innerHTML = `<p class="muted center">${T('cart_empty')}</p>`;
    } else {
      box.innerHTML = cart.map((l, i) => {
        const p = byId.get(l.id);
        return `<div class="ci">
          <div class="ci-main">
            <strong>${esc(p.name)}</strong>
            ${l.option ? `<small>${esc(optLabel(p, l.option))}</small>` : ''}
            ${l.note ? `<small class="ci-note">“${esc(l.note)}”</small>` : ''}
            <span class="ci-price">${fmt(p.price * l.qty)}${data.pct > 0 ? ` <s>${fmt(p.base * l.qty)}</s>` : ''}</span>
          </div>
          <div class="qty-row sm">
            <button class="qty" data-line="${i}" data-d="-1" aria-label="${esc(T('less'))}">−</button>
            <span>${l.qty}</span>
            <button class="qty" data-line="${i}" data-d="1" aria-label="${esc(T('more'))}">+</button>
          </div>
        </div>`;
      }).join('');
    }
    $('#cartTotal').textContent = fmt(total());
    const saved = totalBase() - total();
    $('#cartSave').hidden = !(saved > 0.009 && cart.length);
    $('#cartSave').textContent = '🎉 ' + T('you_save', { m: fmt(saved), n: String(data.pct).replace(/\.0+$/, '') });
    $('#checkout').hidden = !cart.length;
    $('#cartBar').hidden = !n;
    document.body.classList.toggle('has-cartbar', !!n);
    $('#cartBarCount').textContent = n === 1 ? T('product_1') : T('products_n', { n });
    $('#cartBarTotal').textContent = fmt(total());
    document.querySelectorAll('.js-cart-count').forEach(el => { el.textContent = n; el.classList.toggle('zero', !n); });
  }

  $('#cartItems').addEventListener('click', e => {
    const b = e.target.closest('[data-line]');
    if (!b) return;
    const idx = +b.dataset.line, l = cart[idx];
    l.qty = Math.min(50, l.qty + +b.dataset.d);
    if (l.qty <= 0) cart.splice(idx, 1);
    save();
  });

  // ---------- Modal de sabores ----------
  const modal = $('#optModal');
  let cur = null, curQty = 1;

  function openOptions(p) {
    cur = p; curQty = 1;
    $('#optTitle').textContent = p.name + ' · ' + fmt(p.price);
    $('#optChoices').innerHTML = p.options.map((o, i) =>
      `<label class="choice"><input type="radio" name="opt" value="${esc(o.value)}" ${i === 0 ? 'checked' : ''}><span>${esc(o.label)}</span></label>`).join('');
    $('#optNoteWrap').hidden = !p.note_label;
    $('#optNoteLabel').textContent = p.note_label || '';
    $('#optNote').value = '';
    $('#optQty').textContent = '1';
    modal.hidden = false;
    document.body.classList.add('no-scroll');
  }

  document.addEventListener('click', e => {
    const add = e.target.closest('[data-add]');
    if (add) {
      const p = byId.get(+add.dataset.add);
      if (!p || p.sold_out) return;
      if (p.options.length || p.note_label) openOptions(p); else addLine(p.id, '', '', 1);
      return;
    }
    if (e.target.closest('[data-close]') || e.target === modal || e.target === $('#cart')) closeAll();
  });

  modal.addEventListener('click', e => {
    const q = e.target.closest('[data-q]');
    if (q) { curQty = Math.max(1, Math.min(50, curQty + +q.dataset.q)); $('#optQty').textContent = curQty; }
  });

  $('#optAdd').addEventListener('click', () => {
    const sel = modal.querySelector('input[name=opt]:checked');
    const note = $('#optNote').value.trim();
    if (cur.note_label && !note) { $('#optNote').focus(); $('#optNote').classList.add('invalid'); return; }
    $('#optNote').classList.remove('invalid');
    addLine(cur.id, sel ? sel.value : '', note, curQty);
    closeAll();
  });

  function closeAll() {
    modal.hidden = true;
    $('#cart').hidden = true;
    document.body.classList.remove('no-scroll');
    if (location.hash === '#carrito') history.replaceState(null, '', location.pathname + location.search);
  }
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeAll(); });

  // ---------- Abrir carrito y horarios ----------
  let slots = null;
  function openCart() {
    initGoogle();
    loadRewards();
    $('#cart').hidden = false;
    document.body.classList.add('no-scroll');
    if (!slots) loadSlots();
    setTimeout(() => $('#cart .x').focus(), 50);
  }
  ['#openCart', '#cartBar', '#tabCart'].forEach(s => { const el = $(s); if (el) el.addEventListener('click', openCart); });
  if (location.hash === '#carrito') addEventListener('load', openCart);

  async function loadSlots() {
    const dSel = $('#pickDate');
    dSel.innerHTML = `<option>${esc(T('loading'))}</option>`;
    try {
      const r = await fetch('api/slots.php', { cache: 'no-store' });
      const j = await r.json();
      slots = j.dates || [];
      if (!slots.length) {
        $('#noSlots').textContent = j.message || T('no_slots');
        $('#noSlots').hidden = false;
        $('#payBtn').disabled = true;
        dSel.innerHTML = '';
        $('#pickTime').innerHTML = '';
        return;
      }
      dSel.innerHTML = slots.map(d => `<option value="${d.date}">${esc(d.label)}</option>`).join('');
      fillTimes();
    } catch (err) {
      slots = null;
      dSel.innerHTML = '';
      $('#noSlots').textContent = T('err_conn');
      $('#noSlots').hidden = false;
    }
  }

  function fillTimes() {
    const d = (slots || []).find(x => x.date === $('#pickDate').value);
    $('#pickTime').innerHTML = d ? d.times.map(t => `<option value="${t.time}">${esc(t.label)}</option>`).join('') : '';
  }
  $('#pickDate').addEventListener('change', fillTimes);

  // ---------- Punto de entrega ----------
  const delPoint = $('#delPoint'), delDetails = $('#delDetails');
  function syncDelivery() {
    const other = delPoint && delPoint.value === '__otro__';
    $('#delDetailsLabel').textContent = other ? T('details_req') : T('details_opt');
    delDetails.placeholder = other ? T('details_ph_other') : T('details_ph');
    delDetails.required = !!other;
  }
  if (delPoint) { delPoint.addEventListener('change', syncDelivery); syncDelivery(); }

  // ---------- Premios (se consultan cada vez que se abre el carrito) ----------
  async function loadRewards() {
    const wrap = $('#rewardsWrap');
    if (!wrap) return;
    let j = {};
    try { j = await (await fetch('api/cuenta.php', { cache: 'no-store', credentials: 'same-origin' })).json(); } catch (e) { return; }
    const r = j.rewards;
    if (!r) { wrap.hidden = true; wrap.innerHTML = ''; return; }
    const prev = new FormData(form);
    let html = `<h4>${esc(T('rewards_h'))} 🎁</h4><div class="rewards-box">`;
    if (r.cookie > 0) {
      html += `<p class="reward-ready">🐾 ${esc(T('rewards_cookie_ready'))}</p>
        <label class="check"><input type="checkbox" name="use_cookie" value="1" id="useCookie" checked> ${esc(T('use_free_cookie'))}</label>`;
      if (r.cookie_options.length) {
        html += `<label class="field" id="cookieFlavorWrap"><span>${esc(T('free_flavor'))}</span><select name="cookie_option">${
          r.cookie_options.map(o => `<option value="${esc(o.value)}">${esc(o.label)}</option>`).join('')}</select></label>`;
      }
    }
    if (r.mini > 0) {
      html += `<p class="reward-ready">🍪 ${esc(T('rewards_mini_ready'))}</p>
        <label class="check"><input type="checkbox" name="use_mini" value="1" id="useMini" checked> ${esc(T('use_mini'))}</label>`;
    }
    html += `<p class="reward-progress">${esc(T('rewards_progress', { s: r.stamps, e: r.every, p: r.points.toLocaleString(), g: r.goal.toLocaleString() }))}</p></div>`;
    wrap.innerHTML = html;
    wrap.hidden = false;
    // Respetar lo que el cliente ya había elegido
    if (prev.has('cookie_option') && wrap.querySelector('[name=cookie_option]')) wrap.querySelector('[name=cookie_option]').value = prev.get('cookie_option');
    const useCookie = $('#useCookie');
    if (useCookie && $('#cookieFlavorWrap')) {
      const sync = () => { $('#cookieFlavorWrap').hidden = !useCookie.checked; };
      useCookie.addEventListener('change', sync); sync();
    }
  }

  // ---------- Iniciar sesión con Google (opcional) ----------
  let me = data.customer || null;
  const form = $('#checkout');
  const field = n => form.elements[n];
  function paintCustomer() {
    $('#gSigned').hidden = !me;
    $('#gSignIn').hidden = !!me;
    if (me) {
      $('#gName').textContent = me.name || '';
      $('#gEmail').textContent = me.email;
      $('#gPic').src = me.picture || 'assets/img/icon-192.png';
      if (!field('name').value) field('name').value = me.name || '';
      field('email').value = me.email;
      field('email').readOnly = true;
    } else {
      field('email').readOnly = false;
    }
  }
  async function cuenta(body) {
    const r = await fetch('api/cuenta.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    const j = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(j.error || T('google_err'));
    return j;
  }
  let gReady = false;
  let gLoading = false;
  function initGoogle() {
    if (gReady || !data.google || me) return;
    if (!window.google || !google.accounts) {
      if (gLoading) return;
      gLoading = true;
      const sc = document.createElement('script');
      sc.src = 'https://accounts.google.com/gsi/client';
      sc.async = true;
      sc.onload = () => { gLoading = false; initGoogle(); };
      document.head.appendChild(sc);
      return;
    }
    gReady = true;
    google.accounts.id.initialize({
      client_id: data.google,
      callback: resp => cuenta({ action: 'login', credential: resp.credential })
        .then(() => { location.hash = 'carrito'; location.reload(); })
        .catch(err => { $('#formError').textContent = err.message; $('#formError').hidden = false; })
    });
    google.accounts.id.renderButton($('#gBtn'), { theme: 'outline', size: 'large', shape: 'pill', text: 'continue_with', locale: data.lang, width: 260 });
  }
  $('#gOut').addEventListener('click', () => cuenta({ action: 'logout' }).then(() => location.reload()));
  if (!data.google) $('#gBox').hidden = true;
  paintCustomer();
  addEventListener('load', () => { if (!$('#cart').hidden) initGoogle(); });

  // ---------- Pago ----------
  form.addEventListener('submit', async e => {
    e.preventDefault();
    const err = $('#formError');
    err.hidden = true;
    const fd = Object.fromEntries(new FormData(form).entries());
    const phone = (fd.phone || '').replace(/\D/g, '').slice(-10);
    const problems = [];
    if (!cart.length) problems.push(T('err_empty'));
    if (!fd.pickup_date || !fd.pickup_time) problems.push(T('err_slot'));
    if (fd.delivery_point === '__otro__' && (fd.delivery_details || '').trim().length < 4) problems.push(T('err_point_other'));
    if ((fd.name || '').trim().length < 2) problems.push(T('err_name'));
    if (phone.length && phone.length !== 10) problems.push(T('err_phone'));
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(fd.email || '')) problems.push(T('err_email'));
    if (problems.length) { err.innerHTML = problems.map(esc).join('<br>'); err.hidden = false; err.scrollIntoView({ block: 'nearest' }); return; }

    const btn = $('#payBtn');
    btn.disabled = true; btn.textContent = T('preparing');
    try {
      const r = await fetch('api/checkout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ...fd, phone, items: cart })
      });
      const j = await r.json().catch(() => ({}));
      if (!r.ok || !j.redirect) {
        if (j.reload_slots) { slots = null; loadSlots(); }
        throw new Error(j.error || T('err_generic'));
      }
      localStorage.removeItem(KEY);
      window.location.href = j.redirect;
    } catch (ex) {
      err.textContent = ex.message; err.hidden = false;
      btn.disabled = false; btn.textContent = T('pay_btn');
    }
  });

  // ---------- Aparición al hacer scroll ----------
  if ('IntersectionObserver' in window && !reduced) {
    document.documentElement.classList.add('js-reveal');
    const io = new IntersectionObserver(entries => entries.forEach(en => {
      if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
    }), { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    document.querySelectorAll('.reveal').forEach(el => io.observe(el));
  }

  // ---------- Inclinación 3D de tarjetas (mouse) ----------
  if (matchMedia('(hover: hover) and (pointer: fine)').matches && !reduced) {
    document.querySelectorAll('.card').forEach(card => {
      card.addEventListener('pointermove', e => {
        const r = card.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
        card.style.setProperty('--rx', (-y * 6).toFixed(2) + 'deg');
        card.style.setProperty('--ry', (x * 8).toFixed(2) + 'deg');
      });
      card.addEventListener('pointerleave', () => { card.style.setProperty('--rx', '0deg'); card.style.setProperty('--ry', '0deg'); });
    });
  }

  render();
})();
