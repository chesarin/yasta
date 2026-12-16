---
title: "Lógica Café · Documentación técnica"
---

# Lógica Café · Documentación técnica

**Pedidos en línea con CoDi (API de pey) + caja y cierre de día con Yasta**
Hackatón México 2026 · Demo: <https://logicacafe.liminalcoded.com>

**Equipo: 5 chiles**
Kevin Uriel Domínguez Riquelme · Pedro Rojas Reyes · Oscar Pablo Morales Zuñiga · Cesar Vargas · Emmanuel Canto («Servilleta»)

---

## 1. Resumen

**Lógica Café** es una tienda en línea para una cafetería de Puebla. El cliente arma su pedido con la carta completa (176 productos), elige la hora a la que lo recoge y **paga con CoDi desde la app de su banco**, a través del **API de pey**. Al confirmarse el pago, el pedido queda apartado y aparece en el panel de administración.

El proyecto se compone de dos módulos que comparten la misma infraestructura de pagos (pey) y la misma carta:

| Módulo | Para qué sirve | Tecnología |
|---|---|---|
| **Tienda en línea** (`public/`) | El cliente pide desde su celular y recoge en la cafetería | PHP 8 · MySQL · JavaScript · sin frameworks |
| **Yasta** (`yasta/`) | La caja del mostrador cobra con QR CoDi y hace el **cierre del día** cuadrado al centavo | PHP 8.4 · Slim 4 · PostgreSQL (Supabase) · React 19 |

**Qué se logró:** cobro CoDi funcional y demostrable en producción, recolección el mismo día con franjas de 15 minutos, carta navegable con pestañas y buscador, cuentas con Google, programa de cliente frecuente, minijuegos, panel de administración y una caja de mostrador con conciliación diaria.

## 2. Arquitectura general

```
                  ┌────────────────────────── pey (api.pey.mx) ─────────────────────────┐
                  │  /payment-link/create   /payment-link/{id}   /codi/qr   webhooks     │
                  └──────▲───────────────────▲─────────────────────▲──────────┬──────────┘
                         │ link de pago      │ consulta estado     │ QR CoDi  │ avisos firmados
                         │                   │                     │          │ (Standard Webhooks)
   ┌─────────────────────┴───────────────────┴──────┐   ┌──────────┴──────────▼───────────┐
   │ TIENDA EN LÍNEA (Hostinger · PHP + MySQL)      │   │ YASTA (Railway · PHP 8.4 + PG)   │
   │ logicacafe.liminalcoded.com                    │   │ Caja de mostrador + cierre día   │
   │  index.php  carta · carrito · checkout         │   │  /api/tickets  /api/business-day │
   │  api/checkout.php   api/webhook.php            │   │  /webhooks/pey   React (caja)    │
   │  pedido.php  cuenta.php  juego.php  /admin     │   │  Supabase Realtime               │
   └────────────────────▲───────────────────────────┘   └───────────────────────────────────┘
                        │ navegador del cliente                      ▲ cajero (tablet)
                    Cliente (celular)                                │
```

Principios comunes a ambos módulos: **la llave de pey vive solo en el servidor**, los precios se calculan en el servidor, el estado de un pago se confirma **consultando a pey** (o verificando la firma del webhook) y cada pago se cuenta **una sola vez**.

## 3. Tienda en línea (Lógica Café)

### 3.1 Funciones

- **Carta**: 176 productos en 20 categorías, agrupadas en 5 pestañas (Café, Sin café, Otras bebidas, Comida, Postres), subcategorías, filas compactas y **buscador** instantáneo.
- **Pedido**: carrito, opciones/sabores, notas, recolección el **mismo día** (mínimo 30 min de preparación), horarios por franja con cupo por franja.
- **Pago**: CoDi mediante link de pago de pey; retorno a `pedido.php` que confirma el estado.
- **Cuentas con Google**: historial de pedidos (pendientes/completados), borrar pedidos sin pagar, tarjeta de cliente frecuente.
- **Minijuegos** (Atrapa, Saltarín, Volador, Rally): suman puntos canjeables por una galletita de cortesía; el servidor valida cada puntaje.
- **Panel `/admin`**: pedidos, productos (con fotos), horarios y días cerrados, datos de la tienda, recetario.
- **Modo restaurante** (sección 3.6): meseros con pedidos por mesa, cocina con comandas en pantalla e impresión, QR por mesa y cuenta cobrable con CoDi; app instalable para el personal y cuentas de prueba.
- **Extras**: PWA instalable, español/inglés, SEO (datos estructurados `CafeOrCoffeeShop`, menú y FAQ, sitemap, robots).

### 3.2 Estructura de carpetas

```
public/                      ← se sube a public_html
  index.php                  portada, carta, carrito (la carta está en <main data-menu>)
  pedido.php                 estado del pedido / retorno de pey
  cuenta.php  juego.php  terminos.php  sitemap.php  robots.php
  admin/                     panel (pedidos, productos, horarios, tienda)
  staff/                     modo restaurante: login, mesas, tomar pedido, cuenta, cocina, QR, personal
  mesa.php                   página que abre el QR de cada mesa (cliente)
  api/                       checkout.php · webhook.php · slots.php · cuenta.php · juego.php
  app/                       núcleo PHP (protegido por .htaccess)
    bootstrap.php            carga config, redirección de dominio, requiere módulos
    pey.php                  ★ cliente del API de pey (crear link, consultar, firma)
    orders.php               catálogo, pedidos, aplicar pago (apply_mp_payment)
    schedule.php             horarios, franjas y cupos
    settings.php             ajustes por defecto (se guardan en la tabla settings)
    i18n.php                 textos ES/EN
    migrate.php  schema.sql  menu_seed.php   tablas y carta inicial
  assets/                    css, js (app.js, menu.js, juegos), imágenes
tools/                       setup.php · deploy.sh · parse_menu.py · rebrand_logica.py · make_images.py · make_yasta_seed.py
docker/                      docker-compose.yml (PHP 8.2 + MySQL 8)
yasta/                       módulo de caja (sección 5)
```

### 3.3 Base de datos (MySQL)

| Tabla | Contenido |
|---|---|
| `settings` | Ajustes en JSON (horarios, textos, descuentos, puntos de recolección…) |
| `products` | Carta: categoría, nombre, descripción, precio, opciones, nota, imagen, orden, agotado |
| `orders` | Pedido: cliente, fecha/hora de recolección, total, `status`, `payment_status`, `mp_preference_id` (= **id del link de pey**), `mp_init_point` (= URL de pago), `paid_at` |
| `order_items` | Renglones con nombre y precio **congelados** al momento del pedido |
| `game_scores` | Puntos de juego por cuenta de Google |
| `recipes`, `login_attempts` | Recetario interno y control de intentos de acceso |
| `staff`, `dining_tables`, `bills`, `comandas`, `comanda_items` | Modo restaurante: personal, mesas con token de QR, cuenta por mesa, comandas y sus renglones |

> Los nombres `mp_*` son herencia de la plantilla original; hoy guardan datos de pey.

### 3.4 Flujo de un pedido

1. `api/checkout.php` valida datos, horario y existencias, **recalcula precios en el servidor** y guarda el pedido (`pendiente_pago`).
2. Crea el link de pago en pey por el total y guarda su `id` y `url`.
3. El navegador redirige a la página de pago de pey; el cliente paga con CoDi.
4. pey regresa a `pedido.php?t=TOKEN`; ahí y en el webhook se **consulta el link** a pey y, si está `PAID` con el monto correcto, el pedido pasa a `pagado`.
5. El pedido aparece en `/admin` y suma sello a la tarjeta de cliente frecuente.

### 3.5 Carta y reglas de negocio

La carta se importó de la carta pública de Lógica Café con `tools/parse_menu.py` (categorías, tamaños, sabores y etiquetas *Nuevo/Favorito/Temporada*). Los precios incluyen IVA. Ajustes por defecto: recolección el mismo día, 30 min de preparación, franjas de 15 min, hasta 6 pedidos por franja, horario 8:00–21:00 (editable en `/admin`), sin descuento en línea.

### 3.6 Modo restaurante: mesas, meseros y cocina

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

**Cobro de la cuenta con CoDi.** Se usa un **QR CoDi real** (formato Banxico, el que sí leen las apps de los bancos): `POST /codi/qr` de pey con el total exacto de la cuenta, vigencia de 1 hora (`codi_qr_ttl`) y `numRef` = número de cuenta. El servidor guarda `codi_qr_id`, `codi_qr_string`, `codi_amount` y `codi_expires_at` en `bills`, y el navegador dibuja el `qrString` con `qr.js` (con la zona blanca de 4 módulos que exige el estándar). El pago se confirma con `GET /transaction/codi/qr/{id}` (cada 4 s en la pantalla del mesero, cada 6 s en la del cliente) y con el webhook `codi.qr.payment_received`; solo se cierra la cuenta si lo pagado cubre el total. Si se agregan comandas, el total cambia y se genera un QR nuevo. Como alternativa existe el **link de pago** (`POST /payment-link/create`, `clientReferenceId = MESA-<id>`) para pagar con tarjeta o desde el celular del cliente.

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

**Pedidos en línea con QR CoDi.** El checkout también usa el QR CoDi real: al confirmar se crea el pedido, se pide a pey el QR (`POST /codi/qr`, 1 hora de vigencia configurable con `codi_qr_ttl`) y el cliente lo ve **en `pedido.php`**, sin pasar por la página de pey ni capturar teléfono. La página consulta `api/pedido.php?a=status` cada 4 s; el pedido se marca pagado cuando pey lo confirma (también con el webhook `codi.qr.payment_received`) y, si el QR llega a vencer, la página genera otro automáticamente (también hay botón «Generar nuevo QR»). Si pey no pudiera generar el QR, el checkout usa el link de pago como respaldo.

**Modo de pruebas de $0.01 (hackatón).** La organización exige que los pagos CoDi de prueba sean de **un centavo**. Con `'codi_test_amount' => 0.01` en `config.php`, `codi_charge()` hace que todo QR o link que se pide a pey (pedidos en línea y cuentas de mesa) sea por ese monto, mientras el pedido o la cuenta conserva su total real; al confirmarse el pago se acepta como pago completo. Las pantallas muestran un aviso de «modo de pruebas». Para producción basta quitar esa clave.

## 4. Integración con pey (CoDi)

Documentación oficial: <https://docs.pey.mx> · Base: `https://api.pey.mx` · Autenticación: `Authorization: Bearer <api_key>`.

### 4.1 Endpoints usados por la tienda

| Operación | Endpoint | Para qué |
|---|---|---|
| Crear link de pago | `POST /payment-link/create` | Un link por pedido |
| Consultar link | `GET /payment-link/{id}` | Confirmar el pago (fuente de verdad) |
| Webhook | `payment_link.status_updated` | Aviso de cambio de estado |

**Crear link — petición** (`amount`, `successUrl` y `backUrl` son obligatorios; las URLs deben ser **HTTPS**):

```json
{
  "amount": 90.0,
  "successUrl": "https://logicacafe.liminalcoded.com/pedido.php?t=TOKEN&pey=ok",
  "backUrl":    "https://logicacafe.liminalcoded.com/pedido.php?t=TOKEN&pey=back",
  "hasTip": false,
  "clientReferenceId": "LC-12",
  "metadata": { "order_code": "LC-0012", "order_id": "12", "store": "logica-cafe" }
}
```

**Respuesta:** `{ "id": "01M9Y0RX…", "url": "https://app.mipey.mx/checkout/payment-link/01M9Y0RX…" }`

**Estados del link:** `PENDING` → `PROCESSING` → `PAID` (o `PARTIAL`). La tienda los traduce así:

| pey | Pedido |
|---|---|
| `PAID` | `payment_status = approved`, `status = pagado` (si el monto base ≥ total) |
| `PARTIAL` / `PROCESSING` | `pending` (pago en proceso) |
| `PENDING` | sin cambios |

### 4.2 Webhook y firma

`api/webhook.php` recibe `payment_link.status_updated`, valida la firma **Standard Webhooks** (`webhook-id`, `webhook-timestamp`, `webhook-signature`; HMAC-SHA256 de `id.timestamp.body` con la clave `whsec_…`, tolerancia de 10 minutos) y **aun así consulta el link a pey** antes de tocar el pedido. Si la firma falta o no coincide solo se deja constancia en el registro; nunca se confía en el cuerpo del aviso.

### 4.3 Seguridad del cobro

- La llave `sk_live_…` solo está en `config.php` del servidor (fuera de `public_html`, permisos 600). No se imprime en registros.
- Precios y total se calculan en el servidor; el cliente no manda importes.
- Pago idempotente: reintentos del webhook o recargas de `pedido.php` no cuentan dos veces.
- Se verifica **monto y moneda** (MXN) antes de marcar pagado.
- No se almacenan datos bancarios del pagador.

### 4.4 Limitaciones conocidas

- **La llave necesita una cuenta de pago habilitada** en el portal de pey; si no, `POST /payment-link/create` responde `API key has no payment methods enabled`.
- **Una llave = una URL de webhook.** La tienda y Yasta deben usar llaves distintas (sección 6).
- pey no tiene ambiente de pruebas aún: se recomienda probar con montos de $0.01–$1.00.

### 4.5 Pruebas realizadas

| Prueba | Resultado |
|---|---|
| `GET /transaction/api-key` con la llave | 200, lista vacía |
| `POST /payment-link/create` ($1.00) | 200, link con `paymentMethods: ["CODI"]` |
| `GET /payment-link/{id}` | 200, estado `PENDING` |
| Pedido completo vía `api/checkout.php` | Devuelve el link real de pey |

## 5. Yasta: análisis del backend de caja

Repositorio de origen: <https://github.com/chesarin/yasta> (commit `17a8391`). Se incluye en `yasta/`.

### 5.1 Qué hace

Yasta es una aplicación de cobro sin efectivo para cafeterías. El cajero arma un ticket, Yasta genera un **QR de CoDi por el total exacto**, el cliente paga desde su banco y el cajero ve el ticket **confirmado en segundos**. Al final del día, el dueño hace el **cierre**: cuánto cobró CoDi y cuánto falta (tickets nunca pagados), por negocio y por cajero.

### 5.2 Stack

| Parte | Tecnología |
|---|---|
| API (`yasta/backend`) | PHP 8.4, Slim 4, PDO, PostgreSQL |
| Caja (`yasta/frontend`) | React 19, TypeScript 5, Vite |
| Base de datos | PostgreSQL en Supabase (montos en **centavos enteros**) |
| Tiempo real | Supabase Realtime (solo cambios de `ticket`) |
| Pagos | CoDi con el API de pey (`POST /codi/qr`) |
| Despliegue | Docker (FrankenPHP/Caddy), Railway, CI en GitHub Actions |

### 5.3 Arquitectura por capas (`backend/src`)

| Capa | Contenido |
|---|---|
| `Domain/` | Reglas puras sin E/S: `Ticket`, `Centavos` (dinero sin flotantes), `ApplyPayment` (decide si un pago confirma, es excepción o duplicado), `CloseCalculator` (cierre del día) |
| `Application/` | Casos de uso: `CreateTicket`, `IssuePaymentCode`, `RefreshPayment`, `CancelTicket`, `ProcessPeyWebhook`, `PreviewBusinessDay`, `CloseBusinessDay`; y **puertos** (`PaymentGateway`, `TicketStore`, `ShopCatalog`…) |
| `Infrastructure/` | Adaptadores: `Http/` (Slim, acciones, mapeo de errores), `Persistence/` (repositorios PostgreSQL), `Pey/` (`PeyCoDiClient`, `StandardWebhookVerifier`, `AmountToken`) |

La API es la **única que escribe** en la base y la única que habla con pey; el navegador solo lee `ticket` por Realtime con la llave anónima (políticas RLS de solo lectura).

### 5.4 API REST

| Método y ruta | Función |
|---|---|
| `GET /api/shop` | Negocio, cajeros activos y productos activos |
| `POST /api/tickets` | Crea ticket y su primer QR CoDi (`Idempotency-Key` obligatorio; el servidor pone los precios) |
| `GET /api/tickets/{id}` | Ticket y, si espera pago, el QR vigente |
| `POST /api/tickets/{id}/payment-code` | Reemite un QR para el mismo ticket (si expiró) |
| `POST /api/tickets/{id}/refresh-payment` | Pregunta a pey por los pagos del QR (respaldo del webhook) |
| `POST /api/tickets/{id}/cancel` | Cancela un ticket sin pagar |
| `GET /api/business-day` | Día abierto con vista previa del cierre |
| `POST /api/business-day/close` | Cierra el día y abre el siguiente (idempotente) |
| `GET /api/business-days` · `GET /api/business-days/{id}/close` | Historial de cierres y cierre guardado |
| `POST /webhooks/pey` | Webhook firmado `codi.qr.payment_received` |
| `GET /health` | Salud del servicio |

Errores: `{ "code": "...", "message": "frase en español con el siguiente paso" }`. Sin datos del cliente: cualquier campo de cliente se rechaza (`customer_data_rejected`).

### 5.5 Modelo de datos (PostgreSQL)

`shop` → `cashier`, `product` (precio en centavos) · `business_day` (un solo día abierto por negocio) · `ticket` + `ticket_line` (total = suma de renglones) · `payment_attempt` (cada QR: `codi_qr_id`, `num_ref` ≤ 7 dígitos, `expires_at`) · `payment_notice` (cada aviso de pago: `applied` o `exception` con motivo) · `daily_close` + `daily_close_cashier` (cierres congelados).

Restricciones destacadas: `ticket.confirmed_transaction_id UNIQUE` (un pago confirma un ticket una sola vez), `payment_notice.transaction_id UNIQUE` y `webhook_id UNIQUE` (idempotencia), RLS activado en todas las tablas.

### 5.6 Reglas de confirmación de pagos

1. Se busca el intento de pago por `codiQrId`. 2. Si el aviso trae `ticketId`, debe coincidir. 3. El monto en centavos debe coincidir **exactamente** (se lee del token JSON crudo, no de un `float`). 4. Si el ticket espera pago y su día está abierto → **confirmado**. 5. Día cerrado → excepción `day_closed`. 6. Ticket cancelado → `cancelled_ticket`. 7. `transactionId` repetido → no escribe nada. 8. Ticket ya confirmado con otro `transactionId` → `already_confirmed`. 9. Sin intento → `unknown_ticket`. Los datos del pagador (CLABE, banco) se **descartan** antes de guardar.

### 5.7 Cierre del día

Muestra **cobrado** y **faltante** por negocio y cajero, avisa si quedan tickets sin pagar, lista **excepciones** (pagos que no corresponden a un ticket pendiente) y guarda el cierre para consultarlo después sin que cambien las cifras. Cobrado + faltante = tickets no cancelados (`balanced`).

### 5.8 Pruebas, calidad y despliegue

- **Pruebas**: unitarias (dominio), de integración (Postgres real) y de **contrato** contra fixtures de pey (sin llamar a `api.pey.mx`); frontend con Vitest. Cobertura mínima de 80 % en `src/Domain`.
- **Calidad**: PHPStan, PHP-CS-Fixer, ESLint.
- **CI/CD**: GitHub Actions; cada push a `main` que pasa el CI se despliega en Railway.
- **Variables**: `DATABASE_URL`, `PEY_API_KEY`, `PEY_WEBHOOK_SECRET`, `PEY_BASE_URL` (backend); `VITE_SUPABASE_URL`, `VITE_SUPABASE_ANON_KEY` (frontend).

## 6. Cómo se usa Yasta en este proyecto

### 6.1 Qué se tomó de Yasta

| Elemento | Uso en Lógica Café |
|---|---|
| **Código completo de Yasta** | Incluido en `yasta/` como módulo de **caja de mostrador y cierre del día** |
| **Carta de Lógica Café para Yasta** | `yasta/backend/db/seed-logica-cafe.sql`: 176 productos en centavos, negocio "Lógica Café", cajas y primer día abierto (se genera con `tools/make_yasta_seed.py`) |
| **Contrato con pey** (`specs/.../contracts/pey-codi.md`) | Referencia de reglas: montos exactos en pesos con dos decimales, no guardar datos del pagador, idempotencia por `webhook-id`/`transactionId`, verificación Standard Webhooks, confirmación consultando al API |
| **Criterios de seguridad** | Llave solo en servidor, precios del servidor, respuestas de error en español accionables |

### 6.2 Cómo se complementan

| | Tienda en línea | Yasta |
|---|---|---|
| Quién paga | Cliente desde su celular | Cliente en el mostrador |
| Método pey | Link de pago (`/payment-link`) | QR CoDi (`/codi/qr`) |
| Catálogo | MySQL (`products`) | PostgreSQL (`product`) |
| Confirmación | Consulta al link + webhook | Webhook firmado + `refresh-payment` |
| Cierre de día | Panel `/admin` (pedidos) | Cierre cuadrado al centavo |

### 6.3 Llaves y webhooks

pey permite **una URL de webhook por llave**. Por eso:

- **Tienda** → llave A, webhook `https://logicacafe.liminalcoded.com/api/webhook.php`.
- **Yasta** → llave B, webhook `https://<tu-yasta>.up.railway.app/webhooks/pey`.

Normalmente ambas llaves pueden ligarse a la misma cuenta de pago desde el mismo perfil del portal de pey (verifícalo en tu portal antes de cobrar).

### 6.4 Cargar la carta en Yasta

```bash
cd yasta/backend
cp .env.example .env            # DATABASE_URL, PEY_API_KEY, PEY_WEBHOOK_SECRET
composer install
php bin/db-setup.php            # crea tablas y seed de ejemplo
psql "$DATABASE_URL" -f db/seed-logica-cafe.sql   # carta de Lógica Café
```

## 7. Instalación y despliegue

### 7.1 Local (Docker)

```powershell
copy config.example.php config.php
docker compose -f docker/docker-compose.yml up -d
docker compose -f docker/docker-compose.yml exec web php app/migrate.php
# http://localhost:8080
```

### 7.2 Hostinger (hosting compartido)

1. Crea el subdominio y una base MySQL en hPanel.
2. Crea `~/logica-private/config.php` (fuera de `public_html`) con base de datos, `pey.api_key`, `google_client_id`, `admin_emails` y `app_secret`; permisos 600.
3. `SSH_HOST=alias bash tools/deploy.sh /home/USUARIO/domains/DOMINIO/public_html` (sube `public/` y ejecuta `php app/migrate.php`).
4. En el portal de pey, configura el webhook `https://DOMINIO/api/webhook.php` y guarda el `whsec_…` en `pey.webhook_secret`.
5. En Google Cloud, agrega `https://DOMINIO` como **origen de JavaScript autorizado** (sin redirecciones) y agrega usuarios de prueba o publica la app.

### 7.3 Yasta en Railway

El `Dockerfile` de `yasta/` construye una sola imagen (caja React + API PHP en FrankenPHP). Define las variables de la sección 5.8; la base es un proyecto de Supabase con las migraciones de `backend/db/migrations/` y la publicación Realtime de `ticket`.

## 8. Configuración (`config.php`)

| Clave | Obligatoria | Descripción |
|---|---|---|
| `base_url` | Sí | URL pública sin diagonal final |
| `db` | Sí | `host`, `port`, `name`, `user`, `pass` de MySQL |
| `pey.api_key` | Para cobrar | Llave `sk_live_…` con CoDi habilitado |
| `pey.webhook_secret` | Recomendada | `whsec_…` del webhook |
| `pey.public_base_url` | Solo en local | Dominio https para los retornos de pey |
| `google_client_id` | Para login | ID de cliente OAuth tipo Web |
| `admin_emails` | Sí | Correos con acceso a `/admin` |
| `app_secret` | Sí | Secreto aleatorio para firmar sesiones |

Ajustes de negocio (horarios, avisos, puntos de recolección, descuento, premios) se editan en `/admin` y se guardan en la tabla `settings`. Para pausar la tienda: desactivar **"Recibir pedidos en línea"**.

## 9. Guía para reutilizarlo en tu proyecto

1. **Clona** el repositorio y levanta el entorno local (sección 7.1).
2. **Marca y colores**: variables CSS al inicio de `public/assets/css/style.css`, logos en `public/assets/img/` (`tools/make_images.py` genera logos, íconos y `og-image` desde un logo).
3. **Carta**: edítala en `/admin` → Productos, o regenera `public/app/menu_seed.php` con `tools/parse_menu.py` desde tu propio texto.
4. **Textos**: `public/app/i18n.php` (ES/EN); datos de contacto, horarios y avisos en `/admin`.
5. **Cobro con pey**: crea tu llave en <https://portal.pey.mx> (con tu cuenta/CLABE de CoDi), ponla en `config.php` y configura el webhook. Si tu proyecto no es PHP, replica el contrato de `public/app/pey.php`: crear link → redirigir → consultar `GET /payment-link/{id}` → marcar pagado solo con `PAID` y monto correcto.
6. **Caja y cierre**: levanta `yasta/` y carga tu catálogo con un seed como `seed-logica-cafe.sql`.
7. **Producción**: HTTPS obligatorio, `config.php` fuera del directorio público, llaves distintas por servicio, y pruebas con montos de centavos.

## 10. Seguridad y buenas prácticas

- Ninguna llave ni contraseña en el repositorio; `config.php` está en `.gitignore`.
- Si compartiste credenciales en chats o capturas, **rótalas** (pey, Google, Supabase, correo).
- Consultas preparadas, protección CSRF y *honeypot* anti-spam en formularios, sesiones propias, panel solo para correos autorizados.
- `app/` y `uploads/` no son accesibles desde la web (403).
- Respalda `config.php` y la base de datos antes de cada despliegue.

## 11. Declaración para el hackatón (sección 9 de las reglas)

**Componentes previos (declarados):** base de la tienda (PHP/MySQL: carrito, horarios, panel, cuentas con Google, tarjeta de cliente frecuente, minijuegos) proveniente de una plantilla propia del equipo; **Yasta** (código previo del equipo, incluido sin modificar).

**Construido durante el hackatón:** integración con pey/CoDi (`pey.php`, checkout, webhook, reconciliación y verificación de firma), adaptación completa a Lógica Café (marca, carta de 176 productos, recolección el mismo día, carta con pestañas y buscador), **modo restaurante** (meseros, cocina con impresión, QR por mesa, cuentas con cobro CoDi, app instalable, cuentas de prueba), seed de Yasta con la carta, despliegue en producción y esta documentación.

## 12. Créditos y referencias

- **Apoyo técnico y hosting: [liminalcoded.com](https://liminalcoded.com).**
- **Equipo 5 chiles:** Kevin Uriel Domínguez Riquelme, Pedro Rojas Reyes, Oscar Pablo Morales Zuñiga, Cesar Vargas y Emmanuel Canto («Servilleta»).
- pey — API CoDi: <https://docs.pey.mx> · Portal: <https://portal.pey.mx> · Hackatón: <https://hackatonmexico.com>
- Yasta — <https://github.com/chesarin/yasta>
- CoDi® — Banco de México
- Carta y colores de referencia: carta pública de Lógica Café
- **liminalcoded.com** — apoyo técnico y alojamiento de la demo (<https://liminalcoded.com>). ¡Gracias!
