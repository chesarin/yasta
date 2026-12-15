"""Mueve las categorías de extras al final de menu_seed.php."""
from pathlib import Path

p = Path(__file__).resolve().parent.parent / "public" / "app" / "menu_seed.php"
lines = p.read_text(encoding="utf-8").split("\n")
rows = [l for l in lines if l.startswith("    [")]
other = [l for l in lines if not l.startswith("    [")]
extra = [r for r in rows if r.startswith('    ["Extras de bebida"') or r.startswith('    ["Extras para tu platillo"')]
rest = [r for r in rows if r not in extra]
first = other.index("return [") if "return [" in other else 2
out = other[:first + 1] + rest + extra + other[first + 1:]
p.write_text("\n".join(out), encoding="utf-8")
print(len(rest), "+", len(extra))
