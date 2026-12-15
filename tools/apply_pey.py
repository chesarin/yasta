"""Cambia Mercado Pago por pey (CoDi) en textos y llamadas. Se ejecutó una vez sobre logica-cafe."""
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
PUB = ROOT / "public"


def edit(rel, pairs, regex=False):
    p = PUB / rel
    s = p.read_text(encoding="utf-8")
    for a, b in pairs:
        if regex:
            s, n = re.subn(a, b, s, flags=re.S)
        else:
            n = s.count(a)
            s = s.replace(a, b)
        if n == 0:
            print("¡sin cambios!", rel, a[:60])
    p.write_text(s, encoding="utf-8", newline="\n")


# bootstrap: pey.php en lugar de mercadopago.php
edit("app/bootstrap.php", [("require __DIR__ . '/mercadopago.php';", "require __DIR__ . '/pey.php';"),
                           ("los avisos de Mercado Pago son POST", "los avisos (webhooks) de pey son POST")])
(PUB / "app" / "mercadopago.php").unlink(missing_ok=True)

# pedido.php: al volver de pey se confirma con la API (no se confía en la URL)
edit("pedido.php", [(r"    // Al regresar de Mercado Pago.*?\n    \}\n\}\n", """    // Al regresar de pey confirmamos el pago directamente con la API (no confiamos en la URL).
    if ($order['status'] === 'pendiente_pago' || $order['payment_status'] === 'pending') {
        foreach (mp_search_payments_for_order((int)$order['id']) as $p) {
            $order = apply_mp_payment($p) ?? $order;
            if ($order['payment_status'] === 'approved') { break; }
        }
    }
}
""")], regex=True)

edit("api/checkout.php", [("No se pudo crear el pago en Mercado Pago", "No se pudo crear el link de pago en pey")])
edit("admin/index.php", [("' · Pago MP #'", "' · Pago pey #'")])

edit("app/i18n.php", [
    ("'pay_btn' => ['Pagar con Mercado Pago', 'Pay with Mercado Pago']", "'pay_btn' => ['Pagar con CoDi', 'Pay with CoDi']"),
    ("Serás redirigido a Mercado Pago para pagar de forma segura. Tu pedido queda apartado cuando el pago se aprueba.",
     "Serás redirigido a pey para pagar con CoDi desde la app de tu banco. Tu pedido queda apartado cuando el pago se aprueba."),
    ("You will be redirected to Mercado Pago to pay securely. Your order is reserved once the payment is approved.",
     "You will be redirected to pey to pay with CoDi from your bank app. Your order is reserved once the payment is approved."),
    ("No se pudo iniciar el pago con Mercado Pago.", "No se pudo iniciar el pago con CoDi."),
    ("We could not start the Mercado Pago payment.", "We could not start the CoDi payment."),
    ("En cuanto Mercado Pago lo confirme, tu pedido quedará apartado. Si pagaste en OXXO o efectivo, puede tardar unas horas.",
     "En cuanto pey confirme tu pago CoDi, tu pedido quedará apartado. Si ya pagaste, actualiza esta página en unos segundos."),
    ("As soon as Mercado Pago confirms it, your order will be reserved. Cash/OXXO payments may take a few hours.",
     "As soon as pey confirms your CoDi payment, your order will be reserved. If you already paid, refresh this page in a few seconds."),
    ("'step3_d' => ['Pago en línea seguro.', 'Secure online payment.']", "'step3_d' => ['Paga con CoDi desde la app de tu banco.', 'Pay with CoDi from your bank app.']"),
])
edit("index.php", [("'Tarjeta de crédito, tarjeta de débito, Mercado Pago, OXXO'", "'CoDi, tarjeta de crédito, tarjeta de débito'"),
                   ("En línea y de forma segura.", "Con CoDi desde la app de tu banco, a través de pey."),
                   ("Online and securely.", "With CoDi from your bank app, through pey.")])
edit("terminos.php", [
    ("quedan confirmados únicamente cuando Mercado Pago aprueba el pago", "quedan confirmados únicamente cuando el pago CoDi (procesado por pey) se aprueba"),
    ("Los pagos se procesan a través de Mercado Pago (tarjeta, OXXO, saldo, etc.)", "Los pagos se procesan con CoDi a través de pey"),
    ("te reembolsamos el total por Mercado Pago", "te reembolsamos el total por el mismo medio"),
    ("los datos de pago los recibe directamente Mercado Pago", "los datos de pago los recibe directamente tu banco y pey"),
    ("are confirmed only once Mercado Pago approves the payment", "are confirmed only once the CoDi payment (processed by pey) is approved"),
    ("Payments are processed by Mercado Pago.", "Payments are processed with CoDi through pey."),
    ("we will refund the full amount through Mercado Pago", "we will refund the full amount by the same means"),
    ("payment details go directly to Mercado Pago", "payment details go directly to your bank and pey"),
])

# configuración de ejemplo
p = ROOT / "config.example.php"
s = p.read_text(encoding="utf-8")
s = re.sub(r"    // Mercado Pago.*?\n    \],\n", """    // pey (CoDi) → https://portal.pey.mx  ·  docs: https://docs.pey.mx
    // La llave vive SOLO aquí (nunca en el navegador ni en el repositorio).
    'pey' => [
        'api_key'        => 'sk_live_xxxxxxxxxxxxxxxxxxxxxxxx',
        'webhook_secret' => '',   // "whsec_..." del webhook configurado en el portal (opcional pero recomendado)
        // 'public_base_url' => 'https://tudominio.com',  // solo si pruebas en local: pey exige URLs https
    ],
""", s, count=1, flags=re.S)
p.write_text(s, encoding="utf-8", newline="\n")
print("ok")
