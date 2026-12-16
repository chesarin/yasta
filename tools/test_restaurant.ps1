# Prueba de humo del modo restaurante (mesero → cocina → QR → cuenta).
# Uso: powershell -File tools/test_restaurant.ps1 [-Base http://localhost:8080]
param([string]$Base = "http://localhost:8080")
$ErrorActionPreference = "Stop"
$tmp = Join-Path $env:TEMP "lc-test"; New-Item -ItemType Directory -Force $tmp | Out-Null
function Login($email, $pass, $jar) {
    $page = curl.exe -s -c $jar "$Base/staff/login.php" | Out-String
    $tok = [regex]::Match($page, 'name="csrf" value="([a-f0-9]+)"').Groups[1].Value
    curl.exe -s -o NUL -b $jar -c $jar -w "%{http_code}" -d "csrf=$tok&email=$email&password=$pass" "$Base/staff/login.php" | Out-Null
    $landing = curl.exe -s -b $jar -c $jar -L "$Base/staff/index.php" | Out-String
    return [regex]::Match($landing, '"csrf":"([a-f0-9]+)"').Groups[1].Value
}
function Api($jar, $csrf, $action, $body) {
    $f = Join-Path $tmp "b.json"; [IO.File]::WriteAllText($f, ($body | ConvertTo-Json -Depth 6), (New-Object Text.UTF8Encoding $false))
    return curl.exe -s -b $jar -H "X-CSRF: $csrf" -H "Content-Type: application/json" --data-binary "@$f" "$Base/staff/api.php?a=$action" | ConvertFrom-Json
}
$ok = 0; $bad = 0
function Check($name, $cond) { if ($cond) { $script:ok++; "  OK    $name" } else { $script:bad++; "  FALLA $name" } }

# 1) acceso y permisos
$jm = Join-Path $tmp "mesero.txt"; $jc = Join-Path $tmp "cocina.txt"; $ja = Join-Path $tmp "admin.txt"
$cm = Login "mesero@logicacafe.test" "Mesero2026!" $jm
$cc = Login "cocina@logicacafe.test" "Cocina2026!" $jc
$ca = Login "admin@logicacafe.test" "Admin2026!" $ja
Check "mesero entra" ($cm.Length -gt 10); Check "cocina entra" ($cc.Length -gt 10); Check "admin entra" ($ca.Length -gt 10)
$bad401 = curl.exe -s -o NUL -w "%{http_code}" "$Base/staff/api.php?a=kitchen"
Check "sin sesión la API responde 401" ($bad401 -eq "401")
$wrong = curl.exe -s -o NUL -w "%{http_code}" -b $jm "$Base/staff/api.php?a=kitchen"
Check "el mesero no puede ver la cocina (401)" ($wrong -eq "401")

# 2) el mesero toma un pedido
$tables = (curl.exe -s -b $jm "$Base/staff/api.php?a=tables" | ConvertFrom-Json).tables
$mesa = $tables[0]
$page = curl.exe -s "$Base" | Out-String
$espresso = [int][regex]::Match($page, '"id":(\d+),"name":"Espresso Doble"').Groups[1].Value
$latte = curl.exe -s -b $jm "$Base/staff/tomar.php?mesa=$($mesa.id)" | Out-String
$ids = [regex]::Matches($latte, '"id":(\d+),"name":"(Espresso Doble|Concha)"') | ForEach-Object { [int]$_.Groups[1].Value }
$r = Api $jm $cm "create_comanda" @{ mesa = $mesa.id; notes = "sin azúcar"; items = @(@{ id = $ids[0]; qty = 2; option = ""; note = "bien caliente" }, @{ id = $ids[1]; qty = 1 }) }
Check "comanda creada por el mesero" ($r.ok -eq $true)
$totalMesero = $r.total
Check "el total lo calcula el servidor" ($totalMesero -gt 0)

# 3) la cocina la recibe y la avanza
$k = (curl.exe -s -b $jc "$Base/staff/api.php?a=kitchen" | ConvertFrom-Json).comandas
$mine = $k | Where-Object { $_.id -eq $r.comanda_id }
Check "la cocina ve la comanda como nueva" ($mine.status -eq "nueva")
Check "la comanda trae los productos" (@($mine.items).Count -eq 2)
Check "pasa a 'preparando'" ((Api $jc $cc "set_status" @{ id = $r.comanda_id; status = "preparando" }).ok -eq $true)
Check "pasa a 'lista'" ((Api $jc $cc "set_status" @{ id = $r.comanda_id; status = "lista" }).ok -eq $true)
$ov = (curl.exe -s -b $jm "$Base/staff/api.php?a=tables" | ConvertFrom-Json).tables | Where-Object { $_.id -eq $mesa.id }
Check "el mesero ve la mesa con pedido listo" ($ov.ready -eq 1)
$print = curl.exe -s -b $jc "$Base/staff/imprimir.php?c=$($r.comanda_id)" | Out-String
Check "se genera el ticket de impresión" ($print -match "COMANDA #")

# 4) el cliente pide por el QR
$qrs = curl.exe -s -b $ja "$Base/staff/mesas.php" | Out-String; $tok = [regex]::Match($qrs, 'mesa\.php\?t=([a-f0-9]{16})').Groups[1].Value
$mp = curl.exe -s -o NUL -w "%{http_code}" "$Base/mesa.php?t=$tok"
Check "la página del QR abre" ($mp -eq "200")
$code404 = curl.exe -s -o NUL -w "%{http_code}" "$Base/mesa.php?t=0000000000000000"
Check "un QR inválido da 404" ($code404 -eq "404")
$f = Join-Path $tmp "q.json"; [IO.File]::WriteAllText($f, (@{ items = @(@{ id = $ids[1]; qty = 1 }); notes = "pedido por QR"; website = "" } | ConvertTo-Json -Depth 5), (New-Object Text.UTF8Encoding $false))
$qr = curl.exe -s -H "Content-Type: application/json" --data-binary "@$f" "$Base/api/mesa.php?t=$tok&a=order" | ConvertFrom-Json
Check "el cliente envía un pedido por QR" ($qr.ok -eq $true)
$st = curl.exe -s "$Base/api/mesa.php?t=$tok&a=status" | ConvertFrom-Json
Check "el cliente ve sus comandas y el total" ($st.comandas.Count -ge 2 -and $st.total -gt $totalMesero)
$ask = curl.exe -s -X POST "$Base/api/mesa.php?t=$tok&a=ask_bill" | ConvertFrom-Json
Check "el cliente pide la cuenta" ($ask.ok -eq $true)
$k2 = (curl.exe -s -b $jc "$Base/staff/api.php?a=kitchen" | ConvertFrom-Json).comandas | Where-Object { $_.source -eq "qr" }
Check "la cocina ve el pedido del QR" (@($k2).Count -ge 1)
[IO.File]::WriteAllText((Join-Path $tmp "h.json"), '{"items":[],"website":"bot"}'); $honeypot = curl.exe -s -o NUL -w "%{http_code}" -H "Content-Type: application/json" --data-binary "@$tmp\h.json" "$Base/api/mesa.php?t=$tok&a=order"
Check "el anti-spam rechaza bots (400)" ($honeypot -eq "400")

# 5) la cuenta
$b = Api $jm $cm "x" @{}
$bill = curl.exe -s -b $jm "$Base/staff/api.php?a=bill&mesa=$($mesa.id)" | ConvertFrom-Json
Check "la cuenta suma ambas comandas" ($bill.total -eq $st.total -and $bill.asked -eq $true)
$qr = Api $jm $cm "codi_qr" @{ bill = $bill.bill_id }
if ($qr.ok -eq $true) { Check "se crea un QR CoDi real (formato Banxico)" ($qr.qr -match '^\{"TYP":20') } else { "  OMITIDO QR CoDi (sin salida TLS a pey desde este entorno): " + $qr.error }
$link = Api $jm $cm "codi_link" @{ bill = $bill.bill_id }
if ($link.ok -eq $true) { Check "se crea el link de cobro CoDi en pey" ($link.url -match "mipey") } else { "  OMITIDO se crea el link CoDi (sin salida TLS a pey desde este entorno): " + $link.error }
$paid = Api $jm $cm "pay_manual" @{ bill = $bill.bill_id; method = "efectivo" }
Check "el mesero cierra la cuenta" ($paid.ok -eq $true)
$after = curl.exe -s "$Base/api/mesa.php?t=$tok&a=status" | ConvertFrom-Json
Check "la mesa queda libre y marcada como pagada" ($after.comandas.Count -eq 0 -and $after.paid -eq $true)

"`nResultado: $ok correctas, $bad con falla"
if ($bad -gt 0) { exit 1 }
