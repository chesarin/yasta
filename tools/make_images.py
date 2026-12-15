"""Genera logos, íconos y og-image de Lógica Café a partir de logo-referencia.png."""
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

ROOT = Path(__file__).resolve().parent.parent
IMG = ROOT / "public" / "assets" / "img"
logo = Image.open(ROOT / "logo-referencia.png").convert("RGBA")
bbox = logo.getbbox()
logo = logo.crop(bbox)

# el logo original es café oscuro casi negro: se tiñe al café de la marca (#3a3028)
r, g, b, a = logo.split()
logo = Image.merge("RGBA", (r.point(lambda v: 58), g.point(lambda v: 48), b.point(lambda v: 40), a))

BG = ["#faf6f0", "#f5e6d3", "#ecd9b0", "#faf6f0", "#f5e6d3", "#ecd9b0", "#faf6f0", "#f5e6d3", "#ecd9b0"]


def tile(size, bg, pad=0.16, circle=False):
    im = Image.new("RGBA", (size, size), bg)
    w = int(size * (1 - 2 * pad))
    l = logo.copy()
    l.thumbnail((w, w), Image.LANCZOS)
    im.alpha_composite(l, ((size - l.width) // 2, (size - l.height) // 2))
    return im


for i, bg in enumerate(BG, 1):
    tile(600, bg).convert("RGB").save(IMG / "logos" / f"logo{i}.jpeg", quality=90)
    # el juego usa logo1 como personaje: versión redonda con borde dorado se logra en el juego

tile(192, "#faf6f0", 0.12).save(IMG / "icon-192.png")
tile(512, "#faf6f0", 0.12).save(IMG / "icon-512.png")
tile(512, "#faf6f0", 0.28).save(IMG / "icon-maskable-512.png")

# og-image 1200x630
og = Image.new("RGB", (1200, 630), "#faf6f0")
d = ImageDraw.Draw(og)
d.rectangle([0, 0, 1200, 12], fill="#c9a961")
d.rectangle([0, 618, 1200, 630], fill="#c9a961")
l = logo.copy()
l.thumbnail((380, 380), Image.LANCZOS)
og.paste(l, (90, (630 - l.height) // 2), l)
try:
    fb = ImageFont.truetype("C:/Windows/Fonts/georgiab.ttf", 92)
    fs = ImageFont.truetype("C:/Windows/Fonts/georgia.ttf", 38)
except OSError:
    fb = fs = ImageFont.load_default()
d.text((540, 200), "LÓGICA", font=fb, fill="#3a3028")
d.text((540, 305), "CAFÉ Y CULTURA", font=fs, fill="#c9a961")
d.text((540, 375), "Pide en línea y recoge en Puebla", font=fs, fill="#4a3426")
og.save(IMG / "og-image.jpg", quality=90)
print("imágenes listas")
