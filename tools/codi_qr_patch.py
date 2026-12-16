"""Cobro de cuentas con QR CoDi real (POST /codi/qr de pey) en lugar de mostrar el link de pago como QR."""
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
PUB = ROOT / "public"


def rw(path, fn):
    s = path.read_text(encoding="utf-8")
    n = fn(s)
    if n == s:
        print("¡sin cambios!", path.name)
    path.write_text(n, encoding="utf-8", newline="\n")


# ---- migración: columnas del QR CoDi en bills
rw(PUB / "app" / "migrate.php", lambda s: s.replace(
    "    'products' => [",
    """    'bills' => [
        'codi_qr_id' => "VARCHAR(40) NULL AFTER pey_amount",
        'codi_qr_string' => "TEXT NULL AFTER codi_qr_id",
        'codi_amount' => "DECIMAL(10,2) NULL AFTER codi_qr_string",
        'codi_expires_at' => "DATETIME NULL AFTER codi_amount",
    ],
    'products' => [""", 1))

# ---- cliente de pey: QR CoDi
PEY_ADD = r"""

/** Crea un QR CoDi (formato Banxico) por un monto exacto. Devuelve ['id' => codiQrId, 'qr' => qrString]. */
function pey_create_codi_qr(float $amount, string $concept, string $numRef, array $metadata = []): array
{
    $body = [
        'amount' => round($amount, 2),
        'concept' => mb_substr($concept, 0, 40),
        'expiration' => 600,          // 10 minutos (pey acepta 0 o >= 360)
        'numRef' => $numRef,          // 1 a 7 dígitos
        'generateImage' => false,     // el QR se dibuja en el navegador a partir de qrString
        'metadata' => $metadata,
    ];
    $res = http_json('POST', PEY_API . '/codi/qr', pey_headers(['Content-Type: application/json']), $body);
    if ($res['code'] < 200 || $res['code'] >= 300 || empty($res['data']['id']) || empty($res['data']['qrString'])) {
        app_log('pey codi/qr falló (' . $res['code'] . '): ' . substr((string)$res['raw'], 0, 500) . ' ' . $res['error']);
        throw new RuntimeException('No se pudo crear el QR CoDi. Inténtalo de nuevo.');
    }
    return ['id' => (string)$res['data']['id'], 'qr' => (string)$res['data']['qrString']];
}

/** Pagos CoDi de un QR. null si pey no responde; ['paid' => pesos pagados, 'tx' => transactionId]. */
function pey_codi_qr_paid(string $qrId): ?array
{
    if (!preg_match('/^[0-9A-Za-z]{4,40}$/', $qrId)) { return null; }
    $res = http_json('GET', PEY_API . '/transaction/codi/qr/' . $qrId, pey_headers());
    if ($res['code'] !== 200 || !is_array($res['data'])) {
        app_log("pey consulta QR $qrId falló ({$res['code']}): " . substr((string)$res['raw'], 0, 300));
        return null;
    }
    $paid = 0.0;
    $tx = '';
    foreach ((array)($res['data']['items'] ?? []) as $it) {
        if (strtoupper((string)($it['status'] ?? '')) !== 'PAID') { continue; }
        if (isset($it['paymentMethod']) && strtoupper((string)$it['paymentMethod']) !== 'CODI') { continue; }
        if (isset($it['currency']) && strtoupper((string)$it['currency']) !== 'MXN') { continue; }
        $bd = (array)($it['amountBreakdown'] ?? []);
        if ((float)($bd['fee'] ?? 0) > 0 || (float)($bd['tip'] ?? 0) > 0) { continue; } // no cuadra con la cuenta
        $paid += (float)($bd['base'] ?? $it['amount'] ?? 0);
        $tx = $tx ?: (string)($it['id'] ?? $it['transactionId'] ?? '');
    }
    return ['paid' => round($paid, 2), 'tx' => $tx];
}
"""
rw(PUB / "app" / "pey.php", lambda s: s if "pey_create_codi_qr" in s else s.rstrip() + "\n" + PEY_ADD)

# ---- staff.php: QR de la cuenta y verificación de ambos medios
NEW_CHECK = r"""
/** QR CoDi real por el total actual de la cuenta; reutiliza el vigente si el total no cambió. */
function bill_codi_qr(array $bill, string $tableLabel): array
{
    $total = round((float)$bill['total'], 2);
    if ($total <= 0) { throw new RuntimeException('La cuenta está en $0.00.'); }
    if (!empty($bill['codi_qr_id']) && !empty($bill['codi_qr_string']) && abs((float)$bill['codi_amount'] - $total) < 0.005
        && !empty($bill['codi_expires_at']) && strtotime((string)$bill['codi_expires_at']) > time() + 20) {
        return ['id' => $bill['codi_qr_id'], 'qr' => $bill['codi_qr_string'], 'expires_at' => $bill['codi_expires_at']];
    }
    $qr = pey_create_codi_qr($total, 'Lógica Café ' . $tableLabel, str_pad((string)$bill['id'], 7, '0', STR_PAD_LEFT), ['bill_id' => (string)$bill['id'], 'store' => 'logica-cafe']);
    $exp = date('Y-m-d H:i:s', time() + 600);
    q('UPDATE bills SET codi_qr_id = ?, codi_qr_string = ?, codi_amount = ?, codi_expires_at = ? WHERE id = ?', [$qr['id'], $qr['qr'], $total, $exp, $bill['id']]);
    return ['id' => $qr['id'], 'qr' => $qr['qr'], 'expires_at' => $exp];
}

/** Consulta a pey (QR CoDi y/o link de pago) y cierra la cuenta si ya está pagada. Devuelve el estado. */
function bill_codi_check(array $bill): string
{
    $state = 'NONE';
    if (!empty($bill['codi_qr_id'])) {
        $r = pey_codi_qr_paid((string)$bill['codi_qr_id']);
        if ($r === null) { $state = 'UNKNOWN'; }
        elseif ($r['paid'] > 0) {
            if ($bill['status'] === 'abierta') {
                if ($r['paid'] + 0.01 >= (float)$bill['codi_amount'] && abs((float)$bill['codi_amount'] - (float)$bill['total']) < 0.005) {
                    bill_close((int)$bill['id'], 'codi', null);
                } else {
                    app_log("Cuenta {$bill['id']}: pago QR {$r['paid']} no cuadra con total {$bill['total']}");
                }
            }
            return 'PAID';
        } else { $state = 'PENDING'; }
    }
    if (empty($bill['pey_link_id'])) { return $state; }
    $link = pey_get_link((string)$bill['pey_link_id']);
    if (!$link) { return $state === 'NONE' ? 'UNKNOWN' : $state; }
    $st = strtoupper((string)($link['status'] ?? ''));
    if ($st === 'PAID' && $bill['status'] === 'abierta') {
        $paid = 0.0;
        foreach ((array)($link['transactions'] ?? []) as $tx) { $paid += (float)($tx['amountBreakdown']['base'] ?? $tx['amount'] ?? 0); }
        if ($paid + 0.01 >= (float)$bill['pey_amount'] && abs((float)$bill['pey_amount'] - (float)$bill['total']) < 0.005) {
            bill_close((int)$bill['id'], 'codi', null);
        } else {
            app_log("Cuenta {$bill['id']}: pago $paid no cuadra con total {$bill['total']}");
        }
    }
    return $st;
}
"""
def patch_staff(s):
    i = s.index("/** Consulta a pey y cierra la cuenta si el link ya está pagado.")
    return s[:i].rstrip() + "\n" + NEW_CHECK

rw(PUB / "app" / "staff.php", lambda s: s if "bill_codi_qr" in s else patch_staff(s))

# ---- API del personal: acción codi_qr
def patch_api(s):
    if "case 'codi_qr'" in s:
        return s
    return s.replace("    case 'codi_status':", """    case 'codi_qr': // QR CoDi real (lo escanea la app del banco)
        require_staff(['mesero'], true);
        $b = q("SELECT * FROM bills WHERE id = ? AND status = 'abierta'", [(int)($in['bill'] ?? 0)])->fetch();
        if (!$b) { json_out(['error' => 'La cuenta ya está cerrada.'], 409); }
        $t = table_by_id((int)$b['table_id']);
        try {
            $r = bill_codi_qr($b, (string)$t['label']);
        } catch (RuntimeException $e) {
            json_out(['error' => $e->getMessage()], 502);
        }
        json_out(['ok' => true, 'qr' => $r['qr'], 'expires_at' => $r['expires_at'], 'total' => (float)$b['total']]);

    case 'codi_status':""", 1)
rw(PUB / "staff" / "api.php", patch_api)

# ---- webhook: también codi.qr.payment_received
def patch_webhook(s):
    if "codi.qr.payment_received" in s:
        return s
    s = s.replace("""if ($type !== 'payment_link.status_updated' || $linkId === '') {""", """// Pago de un QR CoDi (cuentas de mesa): se identifica por codiQrId y se confirma consultando a pey.
if ($type === 'codi.qr.payment_received') {
    $qrId = (string)($body['codiQrId'] ?? '');
    $bill = $qrId !== '' ? q('SELECT * FROM bills WHERE codi_qr_id = ?', [$qrId])->fetch() : false;
    if ($bill) {
        $st = bill_codi_check($bill);
        app_log("Webhook pey QR=$qrId cuenta=" . $bill['id'] . " status=$st");
    }
    http_response_code(200);
    echo $bill ? 'ok' : 'unknown qr';
    exit;
}

if ($type !== 'payment_link.status_updated' || $linkId === '') {""", 1)
    return s
rw(PUB / "api" / "webhook.php", patch_webhook)

# ---- JS: la cuenta usa el QR CoDi real; QR con zona blanca reglamentaria
def patch_js(s):
    old = s[s.index("    $('#payCodi').addEventListener('click', async () => {"):s.index("  // ---------------------------------------------------------------- cocina")]
    new = """    $('#payCodi').addEventListener('click', async () => {
      msg.hidden = true;
      try {
        const d = await api('codi_qr', { bill: billId });
        $('#codiBox').hidden = false;
        if (window.makeQR) window.makeQR($('#codiQr'), d.qr);
        const exp = new Date(d.expires_at.replace(' ', 'T'));
        $('#codiState').textContent = 'Esperando el pago… el QR vence a las ' + exp.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
        poll();
      } catch (e) { fail(e); }
    });
    // Alternativa: link de pago (tarjeta o CoDi desde el celular del cliente)
    const alt = $('#payLink');
    if (alt) alt.addEventListener('click', async () => {
      msg.hidden = true;
      try { const d = await api('codi_link', { bill: billId }); window.open(d.url, '_blank', 'noopener'); poll(); } catch (e) { fail(e); }
    });
  }

"""
    return s.replace(old, new, 1)
rw(PUB / "assets" / "js" / "staff.js", lambda s: s if "codi_qr" in s else patch_js(s))
rw(PUB / "assets" / "js" / "qr.js", lambda s: s.replace("cellSize: 6, margin: 2,", "cellSize: 6, margin: 24,", 1))

# ---- cuenta.php: textos
def patch_cuenta(s):
    s = s.replace("<strong>Pídele al cliente que escanee con la app de su banco (CoDi)</strong>", "<strong>Pídele al cliente que escanee este QR con la app de su banco (CoDi)</strong>")
    s = s.replace("""    <p><a id="codiUrl" href="#" target="_blank" rel="noopener">Abrir link de pago</a></p>\n""", "")
    s = s.replace("""    <button class="btn green" data-pay="efectivo">""", """    <button class="btn ghost" id="payLink">🔗 Link de pago (tarjeta / celular)</button>
    <button class="btn green" data-pay="efectivo">""")
    s = s.replace("💳 Cobrar con CoDi (pey)", "📲 Cobrar con QR CoDi")
    return s
rw(PUB / "staff" / "cuenta.php", patch_cuenta)
print("ok")
