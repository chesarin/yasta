// Lógica Café · pantallas del personal (mesero, cocina, cuenta). Sin dependencias.
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const money = n => '$' + Number(n || 0).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const csrf = () => (window.STAFF && window.STAFF.csrf) || '';

  async function call(url, opt) {
    const r = await fetch(url, opt);
    const d = await r.json().catch(() => ({}));
    if (r.status === 401) { location.href = 'login.php'; throw new Error('auth'); }
    if (!r.ok) throw new Error(d.error || 'Algo salió mal. Inténtalo de nuevo.');
    return d;
  }
  const get = (a, qs) => call('api.php?a=' + a + (qs ? '&' + qs : ''), { cache: 'no-store' });
  const api = (a, body) => call('api.php?a=' + a, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': csrf() }, body: JSON.stringify(body || {}) });

  function toast(msg) {
    const t = document.createElement('div');
    t.className = 'toast'; t.textContent = msg; document.body.appendChild(t);
    setTimeout(() => t.remove(), 2600);
  }
  let actx;
  function beep() {
    try {
      actx = actx || new (window.AudioContext || window.webkitAudioContext)();
      [880, 1175].forEach((f, i) => {
        const o = actx.createOscillator(), g = actx.createGain();
        o.frequency.value = f; o.connect(g); g.connect(actx.destination);
        g.gain.setValueAtTime(.15, actx.currentTime + i * .18); g.gain.exponentialRampToValueAtTime(.001, actx.currentTime + i * .18 + .16);
        o.start(actx.currentTime + i * .18); o.stop(actx.currentTime + i * .18 + .17);
      });
    } catch (e) { /* sin audio */ }
  }

  // ---------------------------------------------------------------- app instalable
  let deferred = null;
  addEventListener('beforeinstallprompt', e => { e.preventDefault(); deferred = e; const b = $('#stInstall'); if (b) b.hidden = false; });
  const inst = $('#stInstall');
  if (inst) inst.addEventListener('click', async () => { if (!deferred) return; deferred.prompt(); await deferred.userChoice; deferred = null; inst.hidden = true; });
  if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js').catch(() => {});

  // ---------------------------------------------------------------- mapa de mesas
  const tablesEl = $('#tables');
  if (tablesEl) {
    let last = '';
    const render = list => {
      const html = list.map(t => `<a class="tbl ${t.busy ? 'busy' : ''} ${t.ready ? 'ready' : ''} ${t.asked ? 'asked' : ''}" href="tomar.php?mesa=${t.id}">
        <h3>${esc(t.label)}</h3>
        ${t.busy ? `<span class="tot">${money(t.total)}</span>` : '<span class="muted">Libre</span>'}
        <span>${t.ready ? `<span class="chip green">✅ ${t.ready} lista${t.ready > 1 ? 's' : ''} para servir</span> ` : ''}${t.cooking ? `<span class="chip">🔥 ${t.cooking} en cocina</span> ` : ''}${t.asked ? '<span class="chip red">🔔 Pidió la cuenta</span>' : ''}</span>
      </a>`).join('');
      if (html !== last) { last = html; tablesEl.innerHTML = html; }
    };
    let prevReady = null;
    const tick = async () => {
      try {
        const d = await get('tables');
        const ready = d.tables.reduce((n, t) => n + t.ready, 0);
        if (prevReady !== null && ready > prevReady) { beep(); toast('✅ Hay pedidos listos para servir'); }
        prevReady = ready; render(d.tables);
      } catch (e) { /* reintenta */ }
    };
    setInterval(tick, 5000); tick();
  }

  // ---------------------------------------------------------------- tomar pedido
  const take = $('#take');
  if (take) {
    const P = window.PRODUCTS || [];
    const GROUPS = [
      ['Café', ['Café caliente', 'Café frío', 'Frappé-Lattes', 'Cold Foams']],
      ['Sin café', ['Sin café · Calientes', 'Sin café · Frías', 'Frappés (sin café)']],
      ['Otras bebidas', ['Sodas y refrescos', 'Malteadas', 'Extras de bebida']],
      ['Comida', ['Desayunos', 'Chilaquiles', 'Sándwiches y toast', 'Croissants', 'Chapatas', 'Hamburguesas', 'Para compartir', 'Extras para tu platillo']],
      ['Postres', ['Postres', 'Panadería artesanal']],
    ];
    const present = new Set(P.map(p => p.cat));
    const known = new Set(GROUPS.flatMap(g => g[1]));
    const extra = [...present].filter(c => !known.has(c));
    if (extra.length) GROUPS.push(['Más', extra]);
    const groups = GROUPS.map(([n, cs]) => [n, cs.filter(c => present.has(c))]).filter(g => g[1].length);
    let gi = 0, ci = 0;
    const lines = [];
    const short = c => c.replace(/^Sin café · /, '');
    const qtyOf = id => lines.filter(l => l.id === id).reduce((n, l) => n + l.qty, 0);

    // Barra fija inferior (móvil): muestra cuántos llevas y lleva a la comanda para enviarla.
    const bar = document.createElement('button');
    bar.type = 'button'; bar.className = 'cartbar'; bar.hidden = true;
    bar.addEventListener('click', () => $('.cart').scrollIntoView({ behavior: 'smooth', block: 'start' }));
    document.body.appendChild(bar);

    function renderTabs() {
      $('#gtabs').innerHTML = groups.map((g, i) => `<button class="tab ${i === gi ? 'on' : ''}" data-g="${i}">${esc(g[0])}</button>`).join('');
      const cs = groups[gi][1];
      $('#gchips').innerHTML = cs.length > 1 ? cs.map((c, i) => `<button class="chipb ${i === ci ? 'on' : ''}" data-c="${i}">${esc(short(c))}</button>`).join('') : '';
    }
    function renderList() {
      const q = $('#q').value.trim().toLowerCase();
      let items;
      if (q.length >= 2) { const w = q.split(/\s+/); items = P.filter(p => w.every(x => (p.name + ' ' + p.desc).toLowerCase().includes(x))); }
      else items = P.filter(p => p.cat === groups[gi][1][ci]);
      $('#plist').innerHTML = items.length ? items.map(p => `<button class="prow" data-id="${p.id}" ${p.sold_out ? 'disabled' : ''}>
        <span class="pt"><b>${esc(p.name)}</b><small>${esc(p.options.length ? p.options.join(' · ') : p.desc)}</small></span><span class="pr">${p.sold_out ? 'Agotado' : money(p.price)}</span>${p.sold_out ? '' : `<span class="plus" aria-hidden="true">${qtyOf(p.id) ? '<i>' + qtyOf(p.id) + '</i>' : '+'}</span>`}</button>`).join('')
        : '<p class="muted">No encontramos productos.</p>';
    }
    function renderCart() {
      const el = $('#cartLines');
      if (!lines.length) el.innerHTML = '<p class="muted">Aún no hay productos. Toca el + de cada producto para agregarlo.</p>';
      else el.innerHTML = lines.map((l, i) => `<div class="cl"><div class="nm">${esc(l.name)}<small>${esc([l.option, l.note].filter(Boolean).join(' · '))}</small></div>
        <div class="qty"><button data-q="-1" data-i="${i}" aria-label="Menos">−</button><b>${l.qty}</b><button data-q="1" data-i="${i}" aria-label="Más">+</button></div></div>`).join('');
      const total = lines.reduce((s, l) => s + l.price * l.qty, 0);
      $('#cartTotal').textContent = money(total);
      $('#send').disabled = !lines.length;
      const n = lines.reduce((s, l) => s + l.qty, 0);
      bar.hidden = !n;
      bar.innerHTML = `<span>🛒 ${n} producto${n === 1 ? '' : 's'} · <b>${money(total)}</b></span><span>Ver comanda y enviar ›</span>`;
      document.body.classList.toggle('has-cartbar', n > 0);
      if ($('#plist')) renderList();
    }
    function add(p, option, note) {
      const f = lines.find(l => l.id === p.id && l.option === option && l.note === note);
      if (f) f.qty++; else lines.push({ id: p.id, name: p.name, price: p.price, qty: 1, option, note });
      renderCart();
      toast('✔ ' + p.name + ' agregado');
    }
    function ask(p) { // elegir sabor / nota
      const m = document.createElement('div');
      m.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:50;display:grid;place-items:center;padding:16px';
      m.innerHTML = `<div class="card" style="max-width:420px;width:100%"><h3>${esc(p.name)}</h3>
        ${p.options.length ? `<label class="f">Sabor / opción<select id="mOpt">${p.options.map(o => `<option>${esc(o)}</option>`).join('')}</select></label>` : ''}
        <label class="f">Nota (opcional)<input id="mNote" maxlength="200" placeholder="Ej. sin azúcar"></label>
        <div class="row"><button class="btn ghost" id="mNo">Cancelar</button><button class="btn gold" id="mOk">Agregar</button></div></div>`;
      document.body.appendChild(m);
      $('#mNo', m).onclick = () => m.remove();
      $('#mOk', m).onclick = () => { add(p, $('#mOpt', m) ? $('#mOpt', m).value : '', $('#mNote', m).value.trim()); m.remove(); };
    }

    $('#gtabs').addEventListener('click', e => { const b = e.target.closest('[data-g]'); if (b) { gi = +b.dataset.g; ci = 0; $('#q').value = ''; renderTabs(); renderList(); } });
    $('#gchips').addEventListener('click', e => { const b = e.target.closest('[data-c]'); if (b) { ci = +b.dataset.c; renderTabs(); renderList(); } });
    $('#q').addEventListener('input', renderList);
    $('#plist').addEventListener('click', e => {
      const b = e.target.closest('[data-id]'); if (!b) return;
      const p = P.find(x => x.id === +b.dataset.id);
      // Con sabores se pregunta; si no, se agrega directo (la nota se puede editar al tocar de nuevo con mantener)
      if (p.options.length) ask(p); else add(p, '', '');
    });
    $('#cartLines').addEventListener('click', e => {
      const b = e.target.closest('[data-q]'); if (!b) return;
      const l = lines[+b.dataset.i]; l.qty += +b.dataset.q; if (l.qty < 1) lines.splice(+b.dataset.i, 1); renderCart();
    });
    $('#send').addEventListener('click', async () => {
      const btn = $('#send'), msg = $('#takeMsg'); msg.hidden = true; btn.disabled = true;
      try {
        const payload = { notes: $('#cartNotes').value, items: lines.map(l => ({ id: l.id, qty: l.qty, option: l.option, note: l.note })) };
        await (window.TAKE_SEND ? window.TAKE_SEND(payload) : api('create_comanda', { mesa: +take.dataset.mesa, ...payload }));
        lines.length = 0; $('#cartNotes').value = ''; renderCart(); toast('✅ Comanda enviada a cocina');
      } catch (e) { msg.textContent = e.message; msg.hidden = false; btn.disabled = false; }
    });
    renderTabs(); renderList(); renderCart();
  }

  // ---------------------------------------------------------------- cuenta
  const bill = $('#bill');
  if (bill && +bill.dataset.bill) {
    const billId = +bill.dataset.bill, msg = $('#billMsg');
    const fail = e => { msg.textContent = e.message; msg.hidden = false; };
    $$('[data-pay]', bill).forEach(b => b.addEventListener('click', async () => {
      if (!confirm('¿Confirmas que la cuenta se pagó en ' + b.dataset.pay + '?')) return;
      try { await api('pay_manual', { bill: billId, method: b.dataset.pay }); toast('✅ Cuenta cerrada'); setTimeout(() => location.href = 'mesero.php', 900); } catch (e) { fail(e); }
    }));
    let timer = null;
    const poll = () => {
      clearInterval(timer);
      timer = setInterval(async () => {
        try {
          const d = await api('codi_status', { bill: billId });
          if (d.closed) { clearInterval(timer); $('#codiState').textContent = '✅ ¡Pago recibido por CoDi!'; toast('✅ Cuenta pagada'); setTimeout(() => location.href = 'mesero.php', 1500); }
        } catch (e) { /* reintenta */ }
      }, 4000);
    };
    $('#payCodi').addEventListener('click', async () => {
      msg.hidden = true;
      try {
        const d = await api('codi_qr', { bill: billId });
        $('#codiBox').hidden = false;
        if (window.makeQR) window.makeQR($('#codiQr'), d.qr);
        const exp = new Date(d.expires_at.replace(' ', 'T'));
        $('#codiState').textContent = 'Esperando el pago… el QR vence a las ' + exp.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
        poll();
      } catch (e) { fail(e); }
    });
    // Alternativa: link de pago (tarjeta o CoDi desde el celular del cliente)
    const alt = $('#payLink');
    if (alt) alt.addEventListener('click', async () => {
      msg.hidden = true;
      try { const d = await api('codi_link', { bill: billId }); window.open(d.url, '_blank', 'noopener'); poll(); } catch (e) { fail(e); }
    });
  }

  // ---------------------------------------------------------------- cocina
  const board = $('#board');
  if (board) {
    const seen = new Set();
    let first = true, lastFetch = Date.now(), data = [];
    const NEXT = { nueva: ['Empezar', 'preparando'], preparando: ['¡Lista!', 'lista'], lista: ['Entregada', 'entregada'] };
    const fmt = s => { const m = Math.floor(s / 60); return m + ':' + String(Math.floor(s % 60)).padStart(2, '0'); };
    function draw() {
      const el = Date.now() - lastFetch;
      ['nueva', 'preparando', 'lista'].forEach(st => {
        const list = data.filter(c => c.status === st);
        $('#cn-' + st).textContent = list.length;
        $('#col-' + st).innerHTML = list.map(c => {
          const age = c.age + el / 1000, late = st !== 'lista' && age > 600;
          return `<article class="tk ${late ? 'late' : ''}" data-id="${c.id}">
            <div class="tk-h"><b>${esc(c.table)}</b><span class="chip ${late ? 'red' : ''}" data-age="${c.age}">⏱ ${fmt(age)}</span></div>
            <small class="muted">#${c.id} · ${c.source === 'qr' ? '📱 pedido por QR' : 'mesero'}</small>
            <ul>${c.items.map(i => `<li><strong>${i.qty}×</strong> ${esc(i.name)}${i.option ? `<small>→ ${esc(i.option)}</small>` : ''}${i.note ? `<small>※ ${esc(i.note)}</small>` : ''}</li>`).join('')}</ul>
            ${c.notes ? `<div class="tk-note">📝 ${esc(c.notes)}</div>` : ''}
            <div class="tk-a"><button class="btn gold" data-st="${NEXT[st][1]}">${NEXT[st][0]}</button>
              <button class="btn ghost sm" data-print="${c.id}">🖨️ Imprimir</button>
              ${st !== 'lista' ? '<button class="btn ghost sm" data-st="cancelada">Cancelar</button>' : ''}</div></article>`;
        }).join('') || '<p class="muted" style="padding:6px 4px">—</p>';
      });
    }
    async function tick() {
      try {
        const d = await get('kitchen');
        const fresh = d.comandas.filter(c => !seen.has(c.id));
        d.comandas.forEach(c => seen.add(c.id));
        data = d.comandas; lastFetch = Date.now(); draw();
        $('#kStatus').textContent = 'En línea · ' + new Date().toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        if (!first && fresh.some(c => c.status === 'nueva')) {
          if ($('#sound').checked) beep();
          if ($('#autoPrint').checked) fresh.filter(c => c.status === 'nueva').forEach(c => printComanda(c.id));
        }
        first = false;
      } catch (e) { $('#kStatus').textContent = 'Sin conexión… reintentando'; }
    }
    function printComanda(id) { $('#printFrame').src = 'imprimir.php?c=' + id + '&t=' + Date.now(); }
    board.addEventListener('click', async e => {
      const card = e.target.closest('.tk'); if (!card) return;
      const id = +card.dataset.id, st = e.target.closest('[data-st]'), pr = e.target.closest('[data-print]');
      if (pr) { window.open('imprimir.php?c=' + id, '_blank', 'width=380,height=600'); return; }
      if (st) {
        if (st.dataset.st === 'cancelada' && !confirm('¿Cancelar esta comanda?')) return;
        try { await api('set_status', { id, status: st.dataset.st }); tick(); } catch (err) { toast(err.message); }
      }
    });
    $('#screenMode').addEventListener('click', () => {
      document.body.classList.toggle('screen-mode');
      if (document.body.classList.contains('screen-mode') && document.documentElement.requestFullscreen) document.documentElement.requestFullscreen().catch(() => {});
      else if (document.fullscreenElement) document.exitFullscreen();
    });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') document.body.classList.remove('screen-mode'); });
    setInterval(tick, 4000); setInterval(draw, 1000); tick();
  }
})();
