"""Rediseña la carta (pestañas + subcategorías + filas compactas + buscador)."""
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
PUB = ROOT / "public"

MAIN = r'''<main id="menu" class="container menu" data-menu>
  <header class="section-head reveal">
    <p class="kicker"><?= e(t('menu_kicker')) ?></p>
    <h2><?= e(t('menu_title')) ?></h2>
    <p class="muted"><?= e(t('menu_sub')) ?></p>
  </header>
  <?php
  $en = lang() === 'en';
  $groupDefs = [
    'cafe'    => [$en ? 'Coffee' : 'Café', ['Café caliente', 'Café frío', 'Frappé-Lattes', 'Cold Foams']],
    'sin'     => [$en ? 'Coffee-free' : 'Sin café', ['Sin café · Calientes', 'Sin café · Frías', 'Frappés (sin café)']],
    'otras'   => [$en ? 'Other drinks' : 'Otras bebidas', ['Sodas y refrescos', 'Malteadas', 'Extras de bebida']],
    'comer'   => [$en ? 'Food' : 'Comida', ['Desayunos', 'Chilaquiles', 'Sándwiches y toast', 'Croissants', 'Chapatas', 'Hamburguesas', 'Para compartir', 'Extras para tu platillo']],
    'postres' => [$en ? 'Desserts' : 'Postres', ['Postres', 'Panadería artesanal']],
  ];
  $known = [];
  foreach ($groupDefs as $g) { foreach ($g[1] as $c) { $known[$c] = true; } }
  $extra = array_values(array_filter(array_keys($cats), fn($c) => !isset($known[$c])));
  if ($extra) { $groupDefs['mas'] = [$en ? 'More' : 'Más', $extra]; }
  $short = fn(string $c) => preg_replace('/^(Sin café|Coffee-free) · /u', '', cat_t($c));
  $groups = [];
  foreach ($groupDefs as $key => [$label, $list]) {
    $present = array_values(array_filter($list, fn($c) => isset($cats[$c])));
    if ($present) { $groups[$key] = [$label, $present]; }
  }
  ?>
  <div class="menu-search reveal">
    <input type="search" id="menuSearch" placeholder="<?= e($en ? 'Search the menu…' : 'Buscar en la carta…') ?>" aria-label="<?= e($en ? 'Search the menu' : 'Buscar en la carta') ?>" autocomplete="off">
  </div>
  <div class="menu-tabs" id="menuTabs" role="tablist">
    <?php $gi = 0; foreach ($groups as $key => [$label, $list]): ?>
      <button type="button" role="tab" class="mtab<?= $gi++ === 0 ? ' on' : '' ?>" data-group="<?= e($key) ?>"><?= e($label) ?></button>
    <?php endforeach; ?>
  </div>
  <?php $gi = 0; foreach ($groups as $key => [$label, $list]): ?>
    <div class="menu-chips" data-chips="<?= e($key) ?>" <?= $gi++ === 0 ? '' : 'hidden' ?>>
      <?php if (count($list) > 1): foreach ($list as $ci => $cat): ?>
        <button type="button" class="mchip<?= $ci === 0 ? ' on' : '' ?>" data-cat="<?= e($key . '-' . $ci) ?>"><?= e($short($cat)) ?> <small><?= count($cats[$cat]) ?></small></button>
      <?php endforeach; endif; ?>
    </div>
  <?php endforeach; ?>

  <div id="menuLists">
  <?php $gi = 0; foreach ($groups as $key => [$label, $list]): foreach ($list as $ci => $cat): $show = ($gi === 0 && $ci === 0); ?>
    <section class="mlist" data-group="<?= e($key) ?>" data-id="<?= e($key . '-' . $ci) ?>" <?= $show ? '' : 'hidden' ?>>
      <h3 class="mcat"><?= e(cat_t($cat)) ?></h3>
      <div class="mgrid">
      <?php foreach ($cats[$cat] as $p): $opts = p_options($p); $nm = p_t($p, 'name'); $ds = p_t($p, 'description'); ?>
        <article class="mrow<?= $p['sold_out'] ? ' is-soldout' : '' ?>" data-s="<?= e(mb_strtolower($nm . ' ' . $ds . ' ' . implode(' ', $opts), 'UTF-8')) ?>">
          <?php if ($p['image']): ?><img class="mthumb" src="<?= e($p['image']) ?>" alt="" loading="lazy" decoding="async" width="72" height="72"><?php endif; ?>
          <div class="mtext">
            <h4><?= e($nm) ?></h4>
            <?php if ($ds): ?><p class="mdesc"><?= e($ds) ?></p><?php endif; ?>
            <?php if ($opts): ?><p class="mopts"><?= e(t('flavors')) ?>: <?= e(implode(' · ', $opts)) ?></p><?php endif; ?>
          </div>
          <div class="mbuy">
            <span class="price"><?= money(web_price($p['price'])) ?></span>
            <button class="btn btn-add btn-add-sm" data-add="<?= (int)$p['id'] ?>" aria-label="<?= e(t('add')) ?> <?= e($nm) ?>" <?= ($p['sold_out'] || !$openNow) ? 'disabled' : '' ?>>
              <?= $p['sold_out'] ? e(t('sold_out')) : '<span aria-hidden="true">+</span>' ?>
            </button>
          </div>
        </article>
      <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; $gi++; endforeach; ?>
  </div>
  <p class="menu-empty muted" id="menuEmpty" hidden><?= e($en ? 'No dishes match your search.' : 'No encontramos nada con esa búsqueda.') ?></p>
  <?php if (!$products): ?><p class="muted"><?= e(t('menu_soon')) ?></p><?php endif; ?>
</main>'''

p = PUB / "index.php"
s = p.read_text(encoding="utf-8")
s, n = re.subn(r'<main id="menu" class="container menu">.*?</main>', lambda m: MAIN, s, count=1, flags=re.S)
assert n == 1, "no se encontró el bloque <main>"
s = s.replace('<script src="<?= asset(\'assets/js/app.js\') ?>" defer></script>',
              '<script src="<?= asset(\'assets/js/app.js\') ?>" defer></script>\n<script src="<?= asset(\'assets/js/menu.js\') ?>" defer></script>', 1)
p.write_text(s, encoding="utf-8", newline="\n")

(PUB / "assets" / "js" / "menu.js").write_text(r"""// Carta: pestañas (grupos) + subcategorías + buscador. Sin dependencias.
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
""", encoding="utf-8", newline="\n")

css = r"""
/* ---------- Carta compacta (pestañas, subcategorías y filas) ---------- */
.menu-search{max-width:520px;margin:6px auto 14px}
.menu-search input{width:100%;font:inherit;padding:.8em 1.1em .8em 2.6em;border:2px solid var(--line);border-radius:999px;background:var(--white) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%237a6a5a' stroke-width='2.2' stroke-linecap='round'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='M20 20l-3.5-3.5'/%3E%3C/svg%3E") no-repeat 1em center;color:var(--ink);transition:border-color .2s,box-shadow .2s}
.menu-search input:focus{outline:0;border-color:var(--butter);box-shadow:0 0 0 4px rgba(201,169,97,.25)}
.menu-tabs{position:sticky;top:62px;z-index:12;display:flex;gap:6px;justify-content:center;flex-wrap:wrap;padding:10px 0;background:rgba(250,246,240,.94);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px)}
.mtab{font:700 1rem Playfair Display,serif;color:var(--brown);background:transparent;border:2px solid transparent;border-radius:999px;padding:.55em 1.25em;cursor:pointer;transition:background .2s,color .2s,border-color .2s}
.mtab:hover{background:var(--butter-3)}
.mtab.on{background:var(--brown);color:var(--butter-2)}
.menu-chips{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin:6px 0 16px}
.menu-chips[hidden]{display:none}
.mchip{font:700 .9rem Nunito,sans-serif;color:var(--brown-2);background:var(--white);border:1.5px solid var(--line);border-radius:999px;padding:.4em 1em;cursor:pointer;transition:all .2s}
.mchip small{color:var(--muted);font-weight:700;margin-left:2px}
.mchip:hover{border-color:var(--butter)}
.mchip.on{background:var(--butter);border-color:var(--butter);color:var(--brown)}
.mchip.on small{color:var(--brown-2)}
.mlist[hidden],.mrow[hidden]{display:none}
.mcat{display:none;font-size:1.3rem;margin:26px 0 12px;color:var(--brown)}
.is-search .mcat{display:block}
.mgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.mrow{display:flex;align-items:center;gap:14px;background:var(--white);border:1px solid var(--line);border-radius:16px;padding:14px 16px;box-shadow:0 2px 10px rgba(58,48,40,.05);transition:box-shadow .2s,border-color .2s}
.mrow:hover{border-color:var(--butter);box-shadow:var(--shadow)}
.mthumb{width:72px;height:72px;border-radius:12px;object-fit:cover;flex:none}
.mtext{flex:1;min-width:0}
.mtext h4{font-size:1.05rem;margin:0 0 3px;line-height:1.25}
.mdesc{margin:0;font-size:.88rem;color:var(--muted);line-height:1.4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.mopts{margin:4px 0 0;font-size:.78rem;font-weight:700;color:var(--brown-2);line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.mbuy{display:flex;flex-direction:column;align-items:flex-end;gap:8px;flex:none}
.mbuy .price{font-size:1.1rem}
.btn-add-sm{width:42px;height:42px;min-height:0;padding:0;border-radius:50%;margin:0}
.btn-add-sm span{font-size:1.5rem;line-height:1;font-weight:700}
.btn-add-sm:disabled{width:auto;border-radius:999px;padding:0 12px;font-size:.78rem}
.mrow.is-soldout{opacity:.6}
.menu-empty{text-align:center;padding:40px 0}
@media (max-width:760px){
  .menu-tabs{top:58px;flex-wrap:nowrap;justify-content:flex-start;overflow-x:auto;scrollbar-width:none;margin:0 -20px;padding:10px 20px}
  .menu-tabs::-webkit-scrollbar{display:none}
  .mtab{white-space:nowrap;padding:.5em 1.05em;font-size:.95rem}
  .menu-chips{justify-content:flex-start;flex-wrap:nowrap;overflow-x:auto;scrollbar-width:none;margin:4px -20px 12px;padding:0 20px}
  .menu-chips::-webkit-scrollbar{display:none}
  .mchip{white-space:nowrap}
  .mgrid{grid-template-columns:1fr;gap:10px}
  .mrow{padding:12px 14px}
  .mthumb{width:60px;height:60px}
}
"""
c = PUB / "assets" / "css" / "style.css"
c.write_text(c.read_text(encoding="utf-8") + css, encoding="utf-8", newline="\n")
print("ok")
