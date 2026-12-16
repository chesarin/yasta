"""Agrega el modo restaurante, las cuentas de prueba y los créditos a liminalcoded.com en README y DOCUMENTACION."""
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent

SECTION = """### 3.6 Modo restaurante: mesas, meseros y cocina

Además de los pedidos en línea, la tienda sirve para operar **un local normal**: los meseros toman pedidos por mesa desde un celular o tablet, la cocina recibe **comandas** en pantalla o impresas, y cada mesa tiene un **código QR** para que el cliente pida por su cuenta. Todo vive en `public/staff/` (personal), `public/mesa.php` (cliente) y `public/app/staff.php` (lógica).

**Roles** (cuentas con correo y contraseña, guardadas con `password_hash`):

| Rol | Qué puede hacer |
|---|---|
| **Mesero** | Ver el mapa de mesas, tomar pedidos por mesa, enviar comandas a cocina, ver/imprimir la cuenta y cobrarla (efectivo, tarjeta o **CoDi**) |
| **Cocina** | Ver comandas nuevas, pasarlas a *en preparación* → *lista*, imprimirlas o mostrarlas en **modo pantalla** |
| **Admin** | Todo lo anterior, además de **QR de mesas** (imprimir, agregar y desactivar mesas) y **Personal** (crear cuentas, desactivar, cambiar contraseñas) |

**Flujo de una mesa**

```
Cliente escanea el QR ─► mesa.php ─┐
                                    ├─► comanda "nueva" ─► COCINA (pantalla / impresora)
Mesero toma el pedido ─► tomar.php ─┘        │ Empezar → ¡Lista! → Entregada
                                             ▼
                           cuenta de la mesa (suma todas las comandas)
                                             ▼
        Imprimir cuenta · Pagó en efectivo/tarjeta · Cobrar con CoDi (QR del link de pey)
```

**Pantallas**

| Pantalla | Ruta | Para qué |
|---|---|---|
| Acceso | `/staff/login.php` | Correo y contraseña; límite de intentos por IP |
| Mesas | `/staff/mesero.php` | Mapa de mesas (libre/ocupada, pedidos listos, cuenta solicitada); se actualiza sola cada 5 s |
| Tomar pedido | `/staff/tomar.php?mesa=ID` | Carta con pestañas y buscador, sabores y notas, comanda y total |
| Cuenta | `/staff/cuenta.php?mesa=ID` | Detalle, **impresión de cuenta (80 mm)**, cobro en efectivo/tarjeta o con CoDi (QR + espera del pago) |
| Cocina | `/staff/cocina.php` | Tres columnas (Nuevas, En preparación, Listas), cronómetro por comanda (rojo después de 10 min), sonido de aviso, **modo pantalla completa** e **impresión** |
| Comanda impresa | `/staff/imprimir.php?c=ID` | Ticket para impresora térmica de 80 mm (sirve en cualquier impresora) |
| QR de mesas | `/staff/mesas.php` (admin) | Hoja imprimible con un QR por mesa |
| Personal | `/staff/personal.php` (admin) | Alta y baja de cuentas |
| Pedido del cliente | `/mesa.php?t=TOKEN` | El cliente ve la carta, pide a cocina, sigue el estado, **pide la cuenta** y paga con CoDi |

**Impresión de comandas.** La comanda se imprime desde el navegador con CSS de papel de 80 mm. Para que salga **sin ventana de confirmación** en el equipo de cocina, abre Chrome/Edge con `--kiosk-printing` y activa *“Imprimir comandas nuevas automáticamente”* en la pantalla de cocina. Sin eso, cada comanda se imprime con el botón 🖨️ o se muestra en pantalla.

**App instalable para los meseros.** `/staff/` es una PWA con su propio manifiesto (`/staff/manifest.webmanifest`): en Android/Chrome aparece el botón **“Instalar app”** (o menú ⋮ → *Instalar app*); en iPhone, *Compartir → Agregar a inicio*. Se abre a pantalla completa, sin barra del navegador.

**QR por mesa.** Cada mesa tiene un token secreto de 16 caracteres hexadecimales; el QR apunta a `https://DOMINIO/mesa.php?t=TOKEN`. La página del cliente limita el abuso (máx. 4 comandas por minuto por mesa y 40 por cuenta, además de un campo trampa anti-bots) y **no permite marcar nada como pagado**.

**Cobro de la cuenta con CoDi.** El total de la cuenta se envía a pey con `POST /payment-link/create` (`clientReferenceId = MESA-<id>`); la pantalla muestra el **QR del link de pago** para que el cliente escanee con la app de su banco. El pago se confirma consultando `GET /payment-link/{id}` (cada 4 s en la pantalla del mesero, cada 6 s en la del cliente) y también con el webhook `payment_link.status_updated`, que ahora distingue pedidos en línea y cuentas de mesa. Si el total cambia (se agregan comandas), se genera un link nuevo.

**Base de datos.** Cinco tablas nuevas: `staff`, `dining_tables`, `bills` (cuenta por mesa), `comandas` y `comanda_items`. Los precios y nombres se **congelan** en la comanda al enviarla.

**API (JSON).** Personal (`/staff/api.php?a=…`, sesión + cabecera `X-CSRF` en acciones que escriben): `kitchen`, `tables`, `bill`, `create_comanda`, `set_status`, `pay_manual`, `codi_link`, `codi_status`. Cliente (`/api/mesa.php?t=TOKEN&a=…`): `status`, `order`, `ask_bill`, `pay_codi`.

**Cuentas de prueba** (solo cuando `demo_accounts` es `true` en `config.php`; son **datos ficticios**):

| Rol | Correo | Contraseña |
|---|---|---|
| Mesero | `mesero@logicacafe.test` | `Mesero2026!` |
| Cocina | `cocina@logicacafe.test` | `Cocina2026!` |
| Admin | `admin@logicacafe.test` | `Admin2026!` |

Con ellas cualquiera puede probar el flujo completo en la demo o en local. **En un negocio real pon `'demo_accounts' => false`, borra las cuentas de prueba y crea las tuyas en `/staff/personal.php`.** Las cuentas de la demo pública solo permiten operar comandas y cuentas de ejemplo; no dan acceso al panel de pedidos en línea (`/admin`, que usa Google).

**Pruebas automáticas.** `tools/test_restaurant.ps1` ejecuta el flujo completo (acceso y permisos por rol, comanda del mesero, avance en cocina, impresión, pedido por QR, anti-spam, cuenta y cierre) contra local o contra el sitio publicado: `powershell -File tools/test_restaurant.ps1 -Base https://TU-DOMINIO`.

"""

# ---------------------------------------------------------------- documentación
p = ROOT / "docs" / "DOCUMENTACION.md"
s = p.read_text(encoding="utf-8")
if "### 3.6 Modo restaurante" not in s:
    s = s.replace("## 4. Integración con pey (CoDi)", SECTION + "## 4. Integración con pey (CoDi)", 1)
    s = s.replace("- **Panel `/admin`**: pedidos, productos (con fotos), horarios y días cerrados, datos de la tienda, recetario.",
                  "- **Panel `/admin`**: pedidos, productos (con fotos), horarios y días cerrados, datos de la tienda, recetario.\n- **Modo restaurante** (sección 3.6): meseros con pedidos por mesa, cocina con comandas en pantalla e impresión, QR por mesa y cuenta cobrable con CoDi; app instalable para el personal y cuentas de prueba.", 1)
    s = s.replace("  admin/                     panel (pedidos, productos, horarios, tienda)\n",
                  "  admin/                     panel (pedidos, productos, horarios, tienda)\n  staff/                     modo restaurante: login, mesas, tomar pedido, cuenta, cocina, QR, personal\n  mesa.php                   página que abre el QR de cada mesa (cliente)\n", 1)
    s = s.replace("| `recipes`, `login_attempts` | Recetario interno y control de intentos de acceso |",
                  "| `recipes`, `login_attempts` | Recetario interno y control de intentos de acceso |\n| `staff`, `dining_tables`, `bills`, `comandas`, `comanda_items` | Modo restaurante: personal, mesas con token de QR, cuenta por mesa, comandas y sus renglones |", 1)
    s = s.replace("- Carta y colores de referencia: carta pública de Lógica Café",
                  "- Carta y colores de referencia: carta pública de Lógica Café\n- **liminalcoded.com** — apoyo técnico y alojamiento de la demo (<https://liminalcoded.com>). ¡Gracias!", 1)
    s = s.replace("- **Equipo 5 chiles:**", "- **Apoyo técnico y hosting: [liminalcoded.com](https://liminalcoded.com).**\n- **Equipo 5 chiles:**", 1)
    s = s.replace("recolección el mismo día, carta con pestañas y buscador), seed de Yasta con la carta, despliegue en producción y esta documentación.",
                  "recolección el mismo día, carta con pestañas y buscador), **modo restaurante** (meseros, cocina con impresión, QR por mesa, cuentas con cobro CoDi, app instalable, cuentas de prueba), seed de Yasta con la carta, despliegue en producción y esta documentación.", 1)
    p.write_text(s, encoding="utf-8", newline="\n")

# ---------------------------------------------------------------- README
p = ROOT / "README.md"
s = p.read_text(encoding="utf-8")
RM = """## 🍽️ Modo restaurante (meseros, cocina y QR por mesa)

Para operar un local normal, además de los pedidos en línea:

- **Meseros** (app instalable): mapa de mesas, toma de pedidos por mesa, cuenta e **impresión de la cuenta**, cobro en efectivo/tarjeta o con **CoDi** (QR del link de pey).
- **Cocina**: comandas en **modo pantalla** (Nuevas → En preparación → Listas, con cronómetro y sonido) o **impresas** en papel de 80 mm.
- **QR por mesa**: el cliente escanea, pide a cocina desde su celular, **pide la cuenta** y paga con CoDi.
- **Admin**: imprime los QR de las mesas y crea cuentas del personal.

Entra en **`/staff/`** (demo: <https://logicacafe.liminalcoded.com/staff/login.php>) con estas **cuentas de prueba ficticias** (`'demo_accounts' => true`):

| Rol | Correo | Contraseña |
|---|---|---|
| Mesero | `mesero@logicacafe.test` | `Mesero2026!` |
| Cocina | `cocina@logicacafe.test` | `Cocina2026!` |
| Admin | `admin@logicacafe.test` | `Admin2026!` |

> En un negocio real pon `'demo_accounts' => false` y crea tus cuentas en `/staff/personal.php`. Prueba completa automática: `powershell -File tools/test_restaurant.ps1`. Detalle en la [documentación §3.6](docs/DOCUMENTACION.md#36-modo-restaurante-mesas-meseros-y-cocina).

"""
if "Modo restaurante (meseros" not in s:
    s = s.replace("## Cómo se cobra con pey (CoDi)", RM + "## Cómo se cobra con pey (CoDi)", 1)
    s = s.replace("- **Yasta** (caja y cierre del día): [chesarin/yasta](https://github.com/chesarin/yasta).",
                  "- **Apoyo técnico y hosting de la demo: [liminalcoded.com](https://liminalcoded.com)** 🙌\n- **Yasta** (caja y cierre del día): [chesarin/yasta](https://github.com/chesarin/yasta).", 1)
    s = s.replace("| `app_secret` | Texto aleatorio largo para firmar sesiones |",
                  "| `app_secret` | Texto aleatorio largo para firmar sesiones |\n| `demo_accounts` | `true` crea las cuentas de prueba del modo restaurante (solo demos); `false` en producción |", 1)
    p.write_text(s, encoding="utf-8", newline="\n")
print("ok")
