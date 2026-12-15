"""Convierte docs/DOCUMENTACION.md en docs/Documentacion-Logica-Cafe.pdf (Markdown → HTML → Chrome headless).

Requisitos: pip install markdown  ·  Google Chrome o Microsoft Edge instalados.
Uso: python -X utf8 tools/make_pdf.py
"""
import re
import subprocess
import sys
import tempfile
from pathlib import Path

import markdown

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / "docs" / "DOCUMENTACION.md"
OUT = ROOT / "docs" / "Documentacion-Logica-Cafe.pdf"

text = SRC.read_text(encoding="utf-8")
text = re.sub(r"^---\n.*?\n---\n", "", text, count=1, flags=re.S)  # quita el front-matter
body = markdown.markdown(text, extensions=["tables", "fenced_code", "sane_lists", "toc"])

CSS = """
@page { size: A4; margin: 18mm 16mm 20mm 16mm; }
* { box-sizing: border-box; }
body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 10.2pt; line-height: 1.5; color: #2a211b; }
h1 { font-family: Georgia, 'Playfair Display', serif; font-size: 24pt; color: #3a3028; border-bottom: 4px solid #c9a961; padding-bottom: 6px; margin: 0 0 8px; }
h2 { font-family: Georgia, serif; font-size: 15.5pt; color: #3a3028; margin: 22px 0 8px; padding-bottom: 3px; border-bottom: 1.5px solid #e6d7bd; page-break-after: avoid; }
h3 { font-size: 12pt; color: #8a5a2b; margin: 16px 0 6px; page-break-after: avoid; }
p { margin: 6px 0; }
a { color: #8a5a2b; text-decoration: none; }
code { font-family: Consolas, 'Courier New', monospace; font-size: 8.8pt; background: #f5e6d3; padding: 1px 4px; border-radius: 3px; }
pre { background: #2a211b; color: #f5e6d3; padding: 10px 12px; border-radius: 6px; font-size: 8.2pt; line-height: 1.4; white-space: pre-wrap; word-break: break-word; page-break-inside: avoid; }
pre code { background: transparent; color: inherit; padding: 0; font-size: inherit; }
table { border-collapse: collapse; width: 100%; margin: 8px 0 12px; font-size: 9pt; page-break-inside: auto; }
tr { page-break-inside: avoid; }
th { background: #3a3028; color: #f5e6d3; text-align: left; padding: 5px 8px; }
td { border: 1px solid #e6d7bd; padding: 5px 8px; vertical-align: top; }
tr:nth-child(even) td { background: #faf6f0; }
blockquote { margin: 8px 0; padding: 6px 12px; border-left: 4px solid #c9a961; background: #faf6f0; color: #4a3426; }
hr { border: 0; border-top: 1px solid #e6d7bd; margin: 14px 0; }
ul, ol { margin: 6px 0 6px 18px; padding: 0; }
li { margin: 2px 0; }
.cover { text-align: center; padding: 20mm 0 6mm; }
"""
html = f"""<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Lógica Café · Documentación técnica</title><style>{CSS}</style></head><body>{body}</body></html>"""

tmp = Path(tempfile.mkdtemp()) / "doc.html"
tmp.write_text(html, encoding="utf-8")

browsers = [r"C:\Program Files\Google\Chrome\Application\chrome.exe", r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"]
exe = next((b for b in browsers if Path(b).exists()), None)
if not exe:
    sys.exit("No se encontró Chrome ni Edge")
subprocess.run([exe, "--headless=new", "--disable-gpu", "--no-pdf-header-footer", f"--print-to-pdf={OUT}", tmp.as_uri()], check=True, timeout=120)
print("PDF:", OUT, OUT.stat().st_size // 1024, "KB")
