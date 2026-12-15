# Contract: Counter API

The React counter calls this JSON API. It never calls Pey. Amounts in
responses are centavos (integers) plus a `total_display` string already
formatted for es-MX, for example `$48.00`.

Errors use:

```json
{ "code": "empty_ticket", "message": "Agrega al menos un producto antes de cobrar." }
```

`message` is the sentence shown to the cashier or owner. It states what to
do next. It does not include stack traces, Pey payloads, or internal ids.
`code` is for the client and is not shown.

## GET /api/shop

Returns the seeded shop, active cashiers, and active products.

Response `200`:

```json
{
  "shop": { "id": "shop-id", "display_name": "Café Norte" },
  "cashiers": [{ "id": "cashier-id", "name": "Ana" }],
  "products": [{ "id": "product-id", "name": "Americano", "price_centavos": 4500, "price_display": "$45.00" }]
}
```

`409` with code `shop_not_ready` when there is no active cashier or no
active product. Message: "La tienda no está lista. Pide que den de alta
cajeros y productos."

## POST /api/tickets

Creates an awaiting ticket and its first CoDi QR.

Header `Idempotency-Key` is required. The same key and the same body return
the original ticket and the original QR. The same key with a different body
returns `409` code `idempotency_conflict`.

Request:

```json
{
  "cashier_id": "cashier-id",
  "lines": [{ "product_id": "product-id", "quantity": 2 }]
}
```

The server loads prices. A client-supplied price is ignored.

Response `201`:

```json
{
  "ticket": {
    "id": "ticket-id",
    "status": "awaiting_payment",
    "cashier_name": "Ana",
    "lines": [
      {
        "product_name": "Americano",
        "quantity": 2,
        "unit_price_centavos": 4500,
        "line_total_centavos": 9000,
        "line_total_display": "$90.00"
      }
    ],
    "total_centavos": 9000,
    "total_display": "$90.00"
  },
  "payment": {
    "qr_string": "{...Banxico payload...}",
    "num_ref": "0001234",
    "expires_at": "2026-11-23T21:40:00Z"
  }
}
```

The concept Pey shows the payer is the shop display name plus this
`num_ref`, cut to 40 characters. No customer fields are accepted. Unknown
JSON properties that name a customer are `422` code `customer_data_rejected`.

Other errors:

| HTTP | code | When |
| --- | --- | --- |
| 422 | empty_ticket | No lines, quantity below 1, or total would be zero |
| 422 | invalid_quantity | Quantity is not a whole number |
| 404 | unknown_cashier | Cashier missing or inactive |
| 404 | unknown_product | Product missing or inactive |
| 503 | payment_unavailable | Pey did not return a QR. No ticket is stored. Message: "No se pudo crear el cobro. Revisa la conexión e inténtalo de nuevo." |

## POST /api/tickets/{id}/payment-code

Issues a new QR for the same awaiting ticket and the same total. Requires
`Idempotency-Key`. Does not create a ticket.

Response `200` uses the same `payment` object as create. `409` code
`ticket_not_awaiting` when the ticket is confirmed or cancelled. `409` code
`day_closed` when the ticket's day is closed. `503` code
`payment_unavailable` when Pey fails; the previous QR stays stored.

## POST /api/tickets/{id}/refresh-payment

Cashier action when the screen has not updated. The API asks Pey for
transactions of each stored QR for this ticket and runs the confirmation
rules in [pey-codi.md](pey-codi.md).

Response `200` is the ticket, which may now be `confirmed`. If Pey cannot
be reached, `503` code `payment_check_failed` with message "No pudimos
revisar el pago. Espera un momento e inténtalo de nuevo." The ticket status
does not change.

## POST /api/tickets/{id}/cancel

Cancels an awaiting ticket on an open day.

Response `200` with `"status": "cancelled"`. `409` code
`ticket_already_confirmed` message "Este cobro ya está pagado y no se puede
cancelar." `409` code `day_closed` when the day is already closed.

## GET /api/tickets/{id}

Returns the ticket and, while awaiting, the latest `payment` object.
`404` when the id is unknown.

## GET /api/business-day

The open day and a live preview. This does not close the day.

Response `200`:

```json
{
  "business_day_id": "day-id",
  "status": "open",
  "collected_count": 4,
  "collected_centavos": 36000,
  "collected_display": "$360.00",
  "missing_count": 1,
  "missing_centavos": 9000,
  "missing_display": "$90.00",
  "balanced": true,
  "cashiers": [
    {
      "cashier_name": "Ana",
      "collected_count": 4,
      "collected_centavos": 36000,
      "missing_count": 1,
      "missing_centavos": 9000
    }
  ],
  "exceptions": [
    {
      "num_ref": "0001001",
      "amount_centavos": 4500,
      "amount_display": "$45.00",
      "reason": "cancelled_ticket",
      "message": "Llegó un pago de $45.00 para el cobro 0001001, que ya estaba cancelado."
    }
  ]
}
```

`balanced` is true when collected plus missing equals the non-cancelled
tickets. The UI shows the missing count and amount before it offers the
close button. When `missing_count` is zero, there is nothing unpaid to warn
about.

## POST /api/business-day/close

Closes one open day even when tickets are still awaiting payment.

Request:

```json
{ "business_day_id": "day-id" }
```

The id comes from `GET /api/business-day`. The server writes the snapshot,
opens the next day, and returns the same shape as that GET with
`"status": "closed"`.

Sending the same id again returns that stored snapshot and does not close
the day that just opened. `404` when the id is unknown. `409` code
`day_not_open` when the id exists but is not the open day and was never
closed.

## GET /api/business-days/{id}/close

Returns the stored snapshot for a closed day, including exceptions that
were attached to that day before it closed. Collected and missing are the
stored figures, not a fresh sum. `404` when that day was never closed.

## GET /api/business-days

Lists closed days, newest first, so the owner can reopen a previous close.
Query `limit` (default 30, maximum 90).

Response `200`:

```json
{
  "days": [
    {
      "business_day_id": "day-id",
      "closed_at": "2026-11-23T23:10:00Z",
      "collected_centavos": 36000,
      "collected_display": "$360.00",
      "missing_centavos": 9000,
      "missing_display": "$90.00"
    }
  ]
}
```

Each row opens `GET /api/business-days/{id}/close`. The open day is not in
this list.
