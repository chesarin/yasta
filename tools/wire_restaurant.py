"""Conecta el modo restaurante: webhook de pey para cuentas de mesa, créditos, robots, configuración de ejemplo."""
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
PUB = ROOT / "public"


def edit(path, old, new, count=1):
    p = path
    s = p.read_text(encoding="utf-8")
    if old not in s:
        print("¡no encontrado!", p.name, old[:50])
        return
    p.write_text(s.replace(old, new, count), encoding="utf-8", newline="\n")


# webhook: las cuentas de mesa también reciben avisos de pey
edit(PUB / "api" / "webhook.php",
     "$order = q('SELECT * FROM orders WHERE mp_preference_id = ?', [$linkId])->fetch();",
     """// ¿Es el cobro de la cuenta de una mesa (modo restaurante)?
$bill = q('SELECT * FROM bills WHERE pey_link_id = ?', [$linkId])->fetch();
if ($bill) {
    $st = bill_codi_check($bill);
    app_log("Webhook pey link=$linkId cuenta=" . $bill['id'] . " status=$st");
    http_response_code(200);
    echo 'ok';
    exit;
}

$order = q('SELECT * FROM orders WHERE mp_preference_id = ?', [$linkId])->fetch();""")

# crédito a liminalcoded.com en el pie de la tienda
edit(PUB / "app" / "layout.php",
     "<?= e(t('footer_made')) ?></p>",
     "<?= e(t('footer_made')) ?> · Con apoyo técnico de <a href=\"https://liminalcoded.com\" target=\"_blank\" rel=\"noopener\">liminalcoded.com</a></p>")

edit(PUB / "robots.php", "Disallow: /mis-pedidos.php", "Disallow: /mis-pedidos.php\nDisallow: /staff/\nDisallow: /mesa.php")

# configuración de ejemplo
edit(ROOT / "config.example.php", "    'app_secret' =>",
     """    // Cuentas de PRUEBA del modo restaurante (mesero/cocina/admin con contraseñas públicas en el README).
    // true solo en demos o desarrollo; en un negocio real déjalo en false y crea cuentas en /staff/personal.php.
    'demo_accounts' => true,

    'app_secret' =>""")
print("ok")
