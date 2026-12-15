# yasta (El Cobro Se Confirma al Instante)

## Descripción del proyecto

Yasta es una aplicación de cobro sin efectivo para cafeterías micro, pequeñas y medianas en México. En el mostrador, el cajero arma un ticket con los productos del cliente y Yasta genera un QR de [CoDi](https://www.banxico.org.mx/sistemas-de-pago/codi-cobro-digital-banco-me.html) (Cobro Digital de Banxico) por el total exacto. El cliente paga desde la app de su banco, sin comisiones para el negocio ni para el cliente, y el cajero ve el ticket confirmado en segundos.

Al terminar el servicio, el dueño hace el **cierre del día**: Yasta le muestra cuánto dinero confirmó CoDi (cobrado) y cuánto falta por tickets que nunca se pagaron (faltante), por negocio y por cajero, cuadrado al centavo.

### Funcionalidades de esta primera fase

- **Venta con QR CoDi:** el cajero elige su nombre de una lista predefinida (sin login), agrega productos del catálogo y presenta el QR. El total queda fijo en cuanto se muestra el QR.
- **Confirmación por webhook:** el pago se confirma cuando el proveedor ([Pey](https://pey.mx)) notifica a Yasta. Cada pago se cuenta una sola vez, aunque la notificación llegue repetida.
- **Cancelar y reemitir:** un ticket sin pagar se puede cancelar para que no cuente como faltante. Si el QR expira, se emite uno nuevo para el mismo ticket.
- **Cierre del día:** muestra cobrado y faltante, avisa si hay tickets pendientes y guarda el cierre para consultarlo después sin que cambien las cifras. Los pagos que no corresponden a un ticket pendiente aparecen en una lista de excepciones.
- **Privacidad del cliente:** Yasta no pide ni guarda nombre, teléfono ni cuenta bancaria del cliente.

Fuera de alcance por ahora: varios negocios, inicio de sesión, efectivo, tarjetas, propinas, descuentos, pagos parciales y reembolsos.

### Arquitectura

| Parte | Tecnología |
| --- | --- |
| API (`backend/`) | PHP 8.4, Slim 4, PDO |
| Mostrador (`frontend/`) | React 19, TypeScript 5, Vite |
| Base de datos | PostgreSQL en Supabase (montos en centavos enteros) |
| Tiempo real | Supabase Realtime |
| Pagos | CoDi a través de la API de Pey |

La API en PHP es la única que escribe en la base de datos y la única que habla con Pey. El mostrador en React muestra el QR y recibe la confirmación del pago por Supabase Realtime. La interfaz del mostrador está en español.

### Documentación

La especificación, el plan técnico, el modelo de datos, los contratos y la guía para levantar el proyecto y correr las pruebas están en [`specs/001-codi-ticket-payments/`](specs/001-codi-ticket-payments/). Para empezar, consulta [`quickstart.md`](specs/001-codi-ticket-payments/quickstart.md).

## Contexto del producto

- **Objective:** Deliver a functional MVP platform enabling SMEs to accept and process cashless payments reliably within four weeks.
- **Focus:** User experience for the small merchant (ease of setup, low technical barrier, very low cost) and seamless integration with Mexican payment infrastructure.
- **Constraint Focus:** Must respect and potentially integrate with existing national standards, such as those established by Banxico's CODI Cobro Digital Banco ME platform.

## Discovery Research Questions

- What is the current trends of cashless payments in Mexico for micro, small and medium size enterprieses (MiPyMes)?

> Spanish
>
> Los negocios pequeños y medianos en México todavía reciben la mayor parte de sus pagos en efectivo. En 2024, el comercio electrónico representó el 6.9 por ciento del PIB, es decir, 2,308,458 millones de pesos. En compras de 500 pesos o menos, el uso de efectivo bajó del 90.1 por ciento en 2021 al 85.2 por ciento en 2024, y los pagos con tarjeta y por celular subieron casi 6 puntos porcentuales. En compras de más de 500 pesos, el uso de efectivo bajó del 78.7 al 73.5 por ciento.
> 
> La Ciudad de México y el norte llevan la delantera. En compras de más de 500 pesos, el 35.5 por ciento de las personas paga con tarjeta en la Ciudad de México y cerca del 25 por ciento lo hace en el norte. Los pagos por celular o transferencia electrónica en esas zonas van del 7 al 9.5 por ciento. En el resto del país, el efectivo cubre alrededor del 76 al 82 por ciento de esas compras. Cerca del 76.5 por ciento de los adultos tiene un producto financiero, y muchas personas no usan crédito porque no quieren endeudarse. Para un negocio pequeño, las tarjetas y los pagos por celular importan más en las ventas grandes de la Ciudad de México y del norte.


> English
>
> Small and mid-size businesses in Mexico still get most payments in cash. In 2024, online commerce made up 6.9 percent of GDP, or 2,308,458 million pesos. On purchases of 500 pesos or less, cash use fell from 90.1 percent in 2021 to 85. 2 percent in 2024, and cards and phone payments rose by nearly 6 percentage points. On larger purchases, cash use fell from 78.7 to 73.5 percent.
>
> Mexico City and the north are further along. On purchases above 500 pesos, card use is 35.5 percent in Mexico City  and about 25 percent in the north, and phone or electronic payments are 7 to 9.5 percent. Elsewhere, cash covers about 76 to 82 percent. About 76.5 percent of adults have a financial product, and many skip credit because they do not want to owe money. For a small business, cards and phone payments matter most on bigger sales in Mexico City and the north.
>
> Primary Source 1: https://en.www.inegi.org.mx/contenidos/programas/enif/2024/doc/enif_2024_resultados.pdf
> Primary Source 2: https://www.inegi.org.mx/temas/vabcoel/

- What are the top 5 challenges of cashless payments in Mexico for MiPyMes?
- What are the top 3 market shifts of cashless payments in Mexico for MiPymes?
- What are the top 5 industries that will see benefit from market shifts of cashless payments?

## Competitive Analysis

Systematically map out existing local and international payment solutions available to MiPyMes. Keep in mind the following questions:

- What do they charge?
- How easy are they to onboard onto?
- Where are their gaps?
  

