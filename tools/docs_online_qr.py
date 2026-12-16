from pathlib import Path

p = Path(__file__).resolve().parent.parent / "docs" / "DOCUMENTACION.md"
s = p.read_text(encoding="utf-8")
marker = "## 4. Integración con pey (CoDi)"
add = (
    "**Pedidos en línea con QR CoDi.** El checkout también usa el QR CoDi real: al confirmar se crea el pedido, "
    "se pide a pey el QR (`POST /codi/qr`, 10 min de vigencia) y el cliente lo ve **en `pedido.php`**, sin pasar por "
    "la página de pey ni capturar teléfono. La página consulta `api/pedido.php?a=status` cada 4 s; el pedido se marca "
    "pagado cuando pey lo confirma (también con el webhook `codi.qr.payment_received`) y, si el QR vence, el botón "
    "«Generar nuevo QR» crea otro. Si pey no pudiera generar el QR, el checkout usa el link de pago como respaldo.\n\n"
)
if "Pedidos en línea con QR CoDi" not in s:
    s = s.replace(marker, add + marker, 1)
    p.write_text(s, encoding="utf-8", newline="\n")
print("ok")
