"""Genera yasta/backend/db/seed-logica-cafe.sql con la carta de Lógica Café (precios en centavos)
para que el mostrador de Yasta venda el mismo menú que la tienda en línea.

Uso: python -X utf8 tools/make_yasta_seed.py
"""
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SEED = ROOT / "public" / "app" / "menu_seed.php"
OUT = ROOT / "yasta" / "backend" / "db" / "seed-logica-cafe.sql"

rows = []
for line in SEED.read_text(encoding="utf-8").splitlines():
    line = line.strip()
    if not line.startswith("["):
        continue
    rows.append(json.loads(line.rstrip(",").replace("\\$", "$")))

SIZE = re.compile(r"^(\d+\s?(?:oz|ml|grs?))\b", re.I)
seen = {}
values = []
for cat, name, desc, price, _opts, _note, _img in rows:
    name = name.removeprefix("+ ").strip()
    m = SIZE.match(desc or "")
    full = f"{name} ({m.group(1)})" if m else name
    n = seen.get(full, 0) + 1
    seen[full] = n
    if n > 1:
        full = f"{full} #{n}"  # evita nombres repetidos (p. ej. dos "Carlota de Lotus" con distinto precio)
    cents = int(round(float(price) * 100))
    values.append("    ('" + full.replace("'", "''") + "', " + str(cents) + ")")

sql = f"""-- Seed idempotente: carta de Lógica Café para el mostrador de Yasta (generado por tools/make_yasta_seed.py).
-- Ejecutar DESPUÉS de las migraciones: php bin/db-setup.php  y luego este archivo en la base del mostrador.
INSERT INTO shop (id, display_name)
VALUES ('00000000-0000-4000-8000-0000000000c1', 'Lógica Café')
ON CONFLICT (id) DO NOTHING;

INSERT INTO cashier (id, shop_id, name) VALUES
    ('00000000-0000-4000-8000-0000000000c2', '00000000-0000-4000-8000-0000000000c1', 'Caja 1'),
    ('00000000-0000-4000-8000-0000000000c3', '00000000-0000-4000-8000-0000000000c1', 'Caja 2')
ON CONFLICT (id) DO NOTHING;

INSERT INTO product (shop_id, name, price_centavos)
SELECT '00000000-0000-4000-8000-0000000000c1', v.name, v.price_centavos
FROM (VALUES
{",\n".join(values)}
) AS v(name, price_centavos)
WHERE NOT EXISTS (
    SELECT 1 FROM product p
    WHERE p.shop_id = '00000000-0000-4000-8000-0000000000c1' AND p.name = v.name
);

INSERT INTO business_day (shop_id, status)
SELECT '00000000-0000-4000-8000-0000000000c1', 'open'
WHERE NOT EXISTS (
    SELECT 1 FROM business_day
    WHERE shop_id = '00000000-0000-4000-8000-0000000000c1' AND status = 'open'
);
"""
OUT.parent.mkdir(parents=True, exist_ok=True)
OUT.write_text(sql, encoding="utf-8", newline="\n")
print(len(values), "productos →", OUT.relative_to(ROOT))
