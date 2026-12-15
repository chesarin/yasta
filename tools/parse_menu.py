"""Convierte el texto del menú de referencia (menulogicaweb) en public/app/menu_seed.php.

Uso: python -X utf8 tools/parse_menu.py <ref-text.txt>
"""
import json
import re
import sys
from pathlib import Path

src = Path(sys.argv[1]).read_text(encoding="utf-8").splitlines()
L = [l.strip() for l in src if l.strip() and l.strip() != "-->"]

PRICE = re.compile(r"^\+?\$\d+(\.\d+)?$")
SIZE = re.compile(r"^\d+\s?(oz|ml|grs?)$", re.I)
BADGES = [("Por temporada", "Temporada"), ("Por Temporada", "Temporada"), ("Nuevo", "Nuevo"), ("Favorito", "Favorito")]

# sección principal -> {subsección: categoría}
SECTIONS = {
    "Bebidas con Café": "café",
    "Bebidas sin Café": "sin café",
    "Otras bebidas": "otras",
    "Para Compartir": "Para compartir",
    "Desayunos (Todo el día)": "Desayunos",
    "💪 Mejora tu Platillo": "Extras para tu platillo",
    "Sándwiches y Toast": "Sándwiches y toast",
    "Chapatas": "Chapatas",
    "Hamburguesas": "Hamburguesas",
}
SUBS = {
    ("café", "Calientes"): "Café caliente",
    ("café", "Frías"): "Café frío",
    ("café", "Frappé-Lattes (Con Café)"): "Frappé-Lattes",
    ("café", "Cold Foams"): "Cold Foams",
    ("sin café", "Calientes"): "Sin café · Calientes",
    ("sin café", "Frías"): "Sin café · Frías",
    ("sin café", "Frappés y Frappés Gourmet (Sin Café)"): "Frappés (sin café)",
    ("otras", "Sodas Italianas"): "Sodas y refrescos",
    ("otras", "Limonadas"): "Sodas y refrescos",
    ("otras", "Refrescos"): "Sodas y refrescos",
    ("otras", "Malteadas"): "Malteadas",
    ("Desayunos", "Chilaquiles"): "Chilaquiles",
    ("Sándwiches y toast", "Croissants"): "Croissants",
    ("postres", "Postres"): "Postres",
    ("postres", "Panadería Artesanal"): "Panadería artesanal",
}

products = []
section = None
cat = None
i = 0
# empieza donde inicia el menú
while i < len(L) and L[i] != "Bebidas con Café":
    i += 1


def split_badges(name):
    tags = []
    for raw, tag in BADGES:
        if name.endswith(raw) and name != raw:
            name = name[: -len(raw)].strip()
            tags.append(tag)
    return name, tags


def options_from_name(name):
    m = re.match(r"^(.*?)\s*\(([^()]*)\)\s*$", name)
    if not m:
        return name, []
    base, inner = m.group(1).strip(), m.group(2)
    parts = [p.strip() for p in re.split(r",| o ", inner) if p.strip()]
    if len(parts) >= 2 and not inner.lower().startswith(("con ", "hasta", "+")):
        return base, parts
    return name, []


def is_item_start(idx):
    return idx + 1 < len(L) and PRICE.match(L[idx + 1]) is not None and not PRICE.match(L[idx])


last = None
while i < len(L):
    line = L[i]
    if line.startswith(("Gracias por visitarnos", "❦")) and i > 100:
        break
    if re.match(r"^~ \d+ ~$", line):
        i += 1
        continue
    if line in SECTIONS:
        section, cat = SECTIONS[line], None
        if section in ("Para compartir", "Desayunos", "Extras para tu platillo", "Sándwiches y toast", "Chapatas", "Hamburguesas"):
            cat = section
        last = None
        i += 1
        continue
    if line == "Personaliza tu Bebida":
        cat, last = "Extras de bebida", None
        i += 1
        continue
    if line == "~ Postres ~":
        section, cat, last = "postres", "Postres", None
        i += 1
        continue
    m = re.match(r"^~ (.+) ~$", line)
    if m:
        sub = m.group(1)
        cat = SUBS.get((section, sub), cat)
        last = None
        i += 1
        continue
    if line.startswith(("✦", "✨")) or line.startswith("Todas nuestras chapatas"):
        i += 1
        continue
    if is_item_start(i):
        name, tags = split_badges(line)
        price = float(L[i + 1].lstrip("+$"))
        extra = L[i + 1].startswith("+")
        j = i + 2
        size = ""
        if j < len(L) and SIZE.match(L[j]):
            size = L[j]
            j += 1
        name, opts = options_from_name(name)
        last = {"cat": cat or "Menú", "name": name, "price": price, "size": size, "tags": tags, "opts": opts, "desc": "", "extra": extra}
        products.append(last)
        i = j
        continue
    # texto suelto: descripción del último producto
    if last is not None and not PRICE.match(line):
        last["desc"] = (last["desc"] + " " + line).strip()
    i += 1

order = []
for p in products:
    if p["cat"] not in order:
        order.append(p["cat"])

rows = []
for p in products:
    parts = []
    if p["size"]:
        parts.append(p["size"])
    if p["tags"]:
        parts.append(" · ".join(p["tags"]))
    desc = p["desc"]
    head = " · ".join(parts)
    full = (head + (" — " if head and desc else "") + desc).strip()
    name = ("+ " if p["extra"] else "") + p["name"]
    rows.append([p["cat"], name, full, p["price"], "\n".join(p["opts"]), "", ""])

out = Path(__file__).resolve().parent.parent / "public" / "app" / "menu_seed.php"
php = "<?php\n// Generado por tools/parse_menu.py a partir del menú de referencia. Edita los productos desde /admin.\nreturn " + (
    "[\n" + "".join("    " + json.dumps(r, ensure_ascii=False).replace("[", "[", 1) + ",\n" for r in rows) + "];\n"
)
# JSON usa comillas dobles; PHP las acepta. Convertimos '$' escapados no hace falta (no hay interpolación en listas JSON con comillas dobles con $)
php = php.replace("$", "\\$")
out.write_text(php, encoding="utf-8")
print(len(rows), "productos,", len(order), "categorías")
for c in order:
    print(" -", c, sum(1 for p in products if p["cat"] == c))
