# ☕ Lógica Café · Pedidos en línea con CoDi (pey) + caja Yasta

> Hackatón México 2026 · Demo pública: **https://logicacafe.liminalcoded.com**

Tienda en línea completa para una cafetería (carta de 176 productos, recolección el mismo día, cuentas con Google, tarjeta de cliente frecuente, 4 minijuegos y panel de administración) que **cobra con CoDi mediante el API de pey**. El repositorio incluye además **Yasta**, el backend de caja/cierre de día del equipo, para vender la misma carta en mostrador y cuadrar el día al centavo.

📄 **Documentación completa (PDF):** [`docs/Documentacion-Logica-Cafe.pdf`](docs/Documentacion-Logica-Cafe.pdf) · fuente en [`docs/DOCUMENTACION.md`](docs/DOCUMENTACION.md)

## Equipo **5 chiles** 🌶️

| Integrante |
|---|
| Kevin Uriel Domínguez Riquelme |
| Pedro Rojas Reyes |
| Oscar Pablo Morales Zuñiga |
| Cesar Vargas |
| Emmanuel Canto («Servilleta») |

## ¿Qué hay en este repositorio?

| Carpeta | Qué es |
|---|---|
| [`public/`](public) | **La tienda** (PHP 8 + MySQL, sin frameworks). Se sube tal cual a `public_html`. |
| [`yasta/`](yasta) | **Yasta**: backend de cobro de mostrador y cierre del día (PHP 8.4 + Slim + PostgreSQL) y su pantalla de caja en React. Origen: [chesarin/yasta](https://github.com/chesarin/yasta) (ver [`yasta/ORIGEN.md`](yasta/ORIGEN.md)). |
| [`tools/`](tools) | Scripts: instalación, despliegue, importar la carta, generar imágenes y el *seed* de Yasta. |
| [`docker/`](docker) | Entorno local (PHP 8.2 + MySQL 8). |
| [`docs/`](docs) | Documentación técnica completa (Markdown y PDF). |

## 🍽️ Modo restaurante (meseros, cocina y QR por mesa)

Para operar un local normal, además de los pedidos en línea:

- **Meseros** (app instalable): mapa de mesas, toma de pedidos por mesa, cuenta e **impresión de la cuenta**, cobro en efectivo/tarjeta o con **CoDi** (QR CoDi real de pey).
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

## Cómo se cobra con pey (CoDi)

```
Cliente ─► Carrito ─► api/checkout.php ──POST /payment-link/create──► pey
                          │ guarda pedido                               │
                          ▼                                             ▼
                  pedido.php?t=TOKEN  ◄──── redirige ────  Página de pago pey (CoDi)
                          ▲                                             │ el cliente paga desde su banco
                          │ GET /payment-link/{id}  (fuente de verdad)  ▼
                          └───────────── api/webhook.php ◄── webhook payment_link.status_updated
```

- La llave `sk_live_…` vive **solo en el servidor** (`config.php`, fuera de `public_html`, permisos 600).
- Un pedido **nunca** se marca como pagado por lo que diga el aviso: siempre se consulta el link a la API de pey (`PAID`) y se valida monto y moneda.
- Pasos, endpoints y estados: ver la [documentación](docs/DOCUMENTACION.md#4-integración-con-pey-codi).

## Inicio rápido (local)

```powershell
# 1) Configuración (claves opcionales; sin pey la tienda navega pero no cobra)
copy config.example.php config.php        # o: php tools/setup.php --docker
# 2) Levantar PHP + MySQL
docker compose -f docker/docker-compose.yml up -d
docker compose -f docker/docker-compose.yml exec web php app/migrate.php   # crea tablas y carga la carta
# 3) Abrir http://localhost:8080
```

Para probar el cobro en local, agrega en `config.php`:

```php
'pey' => ['api_key' => 'sk_live_…', 'webhook_secret' => '', 'public_base_url' => 'https://tu-dominio-publico.com'],
```

(pey exige URLs de retorno `https://`, por eso en local se usa `public_base_url`).

## Configuración (`config.php`)

| Clave | Para qué |
|---|---|
| `base_url` | Dirección pública de la tienda |
| `db` | Host, puerto, nombre, usuario y contraseña de MySQL |
| `pey.api_key` | Llave del API de pey ([portal](https://portal.pey.mx)). **Requiere una cuenta de pago/CoDi habilitada** |
| `pey.webhook_secret` | `whsec_…` del webhook (recomendado) → URL: `https://TU-DOMINIO/api/webhook.php` |
| `google_client_id` | ID de cliente OAuth (Web) para el inicio de sesión |
| `admin_emails` | Correos de Google con acceso a `/admin` |
| `app_secret` | Texto aleatorio largo para firmar sesiones |
| `demo_accounts` | `true` crea las cuentas de prueba del modo restaurante (solo demos); `false` en producción |
| `codi_test_amount` | Hackatón: todo cobro CoDi (pedidos en línea y cuentas de mesa) se hace por este monto, p. ej. `0.01`; el pedido conserva su total real. Quita la clave en producción para cobrar el total |

`config.php` está en `.gitignore`: **nunca se sube**. Plantilla: [`config.example.php`](config.example.php).

## Despliegue en Hostinger (compartido)

```bash
SSH_HOST=mi-servidor bash tools/deploy.sh /home/USUARIO/domains/TU-DOMINIO/public_html
```

La configuración va en `~/logica-private/config.php` (la app la busca ahí primero). Detalle en la [documentación](docs/DOCUMENTACION.md#7-instalación-y-despliegue).

## Yasta (caja y cierre del día)

```text
yasta/backend  → API PHP 8.4 (Slim 4) + PostgreSQL; endpoints /api/tickets, /api/business-day, /webhooks/pey
yasta/frontend → pantalla de caja en React 19 + Vite
yasta/backend/db/seed-logica-cafe.sql → carga la carta de Lógica Café (176 productos) en el mostrador
```

> ⚠️ En pey **una llave tiene una sola URL de webhook**. Usa **una llave distinta** para la tienda y para Yasta (o centraliza los avisos en un solo servicio). Ver [Documentación §6](docs/DOCUMENTACION.md#6-cómo-se-usa-yasta-en-este-proyecto).

## Usar esto en tu proyecto

1. Cambia marca/colores/carta: [`tools/rebrand_logica.py`](tools/rebrand_logica.py), [`tools/parse_menu.py`](tools/parse_menu.py), `public/assets/css/style.css` (variables al inicio).
2. Obtén tu llave de pey con CoDi habilitado y ponla en `config.php`.
3. Si ya tienes tu propio catálogo, el único contrato con pey es [`public/app/pey.php`](public/app/pey.php) (crear link, consultar estado, verificar firma): son ~110 líneas reutilizables en cualquier PHP.
4. Guía paso a paso: [Documentación §9](docs/DOCUMENTACION.md#9-guía-para-reutilizarlo-en-tu-proyecto).

## Declaración (reglas del hackatón, sección 9)

- **Previo:** la base de la tienda (carrito, horarios, panel, cuentas con Google, tarjeta de cliente frecuente, minijuegos) viene de una plantilla propia anterior. **Yasta** es código previo del equipo, incluido como módulo.
- **Nuevo para el hackatón:** integración completa con pey/CoDi, adaptación total a Lógica Café (marca, carta, flujo de recolección el mismo día, carta con pestañas y buscador), despliegue en producción y esta documentación.

## Seguridad

Sin llaves en el repositorio ni en el navegador · precios recalculados en el servidor · consultas preparadas · CSRF y anti-spam en formularios · `app/` y `uploads/` bloqueados · pago confirmado solo tras consultar a pey. Si compartiste alguna credencial en chats, **rótala** antes de publicar.

## Créditos

- **Equipo 5 chiles:** Kevin Uriel Domínguez Riquelme, Pedro Rojas Reyes, Oscar Pablo Morales Zuñiga, Cesar Vargas y Emmanuel Canto («Servilleta»).
- **Apoyo técnico y hosting de la demo: [liminalcoded.com](https://liminalcoded.com)** 🙌
- **Yasta** (caja y cierre del día): [chesarin/yasta](https://github.com/chesarin/yasta).
- **Pagos:** [pey](https://docs.pey.mx) · CoDi® de Banco de México · Hackatón México 2026.
- **Carta y colores de referencia:** carta pública de Lógica Café.

## Licencia

Código de la tienda bajo licencia **MIT** ([`LICENSE`](LICENSE)): puedes usarlo, modificarlo y distribuirlo en tu proyecto. `yasta/` conserva la autoría y licencia de su repositorio original.
