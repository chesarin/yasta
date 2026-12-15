// Carta: pestañas (grupos) + subcategorías + buscador. Sin dependencias.
(() => {
  const root = document.querySelector('[data-menu]');
  if (!root) return;
  const tabs = [...root.querySelectorAll('.mtab')];
  const chipsets = [...root.querySelectorAll('.menu-chips')];
  const lists = [...root.querySelectorAll('.mlist')];
  const search = document.getElementById('menuSearch');
  const empty = document.getElementById('menuEmpty');

  function showList(id) {
    lists.forEach(l => { l.hidden = l.dataset.id !== id; });
    root.querySelectorAll('.mchip').forEach(c => c.classList.toggle('on', c.dataset.cat === id));
  }
  function showGroup(key) {
    tabs.forEach(t => t.classList.toggle('on', t.dataset.group === key));
    chipsets.forEach(c => { c.hidden = c.dataset.chips !== key; });
    const first = lists.find(l => l.dataset.group === key);
    if (first) showList(first.dataset.id);
  }
  tabs.forEach(t => t.addEventListener('click', () => { if (search) search.value = ''; applySearch(); showGroup(t.dataset.group); }));
  root.querySelectorAll('.mchip').forEach(c => c.addEventListener('click', () => showList(c.dataset.cat)));

  function applySearch() {
    const q = (search ? search.value : '').trim().toLowerCase();
    const on = q.length >= 2;
    root.classList.toggle('is-search', on);
    let any = false;
    if (!on) {
      lists.forEach(l => l.querySelectorAll('.mrow').forEach(r => { r.hidden = false; }));
      const active = tabs.find(t => t.classList.contains('on'));
      if (active) showGroup(active.dataset.group);
      if (empty) empty.hidden = true;
      return;
    }
    const words = q.split(/\s+/);
    lists.forEach(l => {
      let n = 0;
      l.querySelectorAll('.mrow').forEach(r => {
        const hit = words.every(w => r.dataset.s.includes(w));
        r.hidden = !hit;
        if (hit) n++;
      });
      l.hidden = n === 0;
      if (n) any = true;
    });
    if (empty) empty.hidden = any;
  }
  if (search) search.addEventListener('input', applySearch);
})();
