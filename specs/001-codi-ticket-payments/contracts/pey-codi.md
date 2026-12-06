# Contract: Pey CoDi boundary

Yasta depends on Pey's production API. Base URL `https://api.pey.mx`.
Authentication is `Authorization: Bearer` with the API key from the host
environment. The key is never sent to the browser and never written in
source, tests, or logs.

Schema checked against Pey's docs on 2026-11-23:

- [Create QR](https://docs.pey.mx/docs/api/create-qr)
- [CoDi QR webhook](https://docs.pey.mx/docs/webhooks/codi/qr)
- [Webhook introduction](https://docs.pey.mx/docs/webhooks/introduction)
- [Get CoDi QR transactions](https://docs.pey.mx/docs/api/get-co-di-qr-transactions)
- [Metadata](https://docs.pey.mx/docs/types/metadata-response)

Automated tests stub this boundary with fixtures. They do not call
`api.pey.mx`.

## Create QR

`POST /codi/qr`

```json
{
  "amount": 90.0,
  "concept": "Café Norte 0001234",
  "expiration": 600,
  "numRef": "0001234",
  "generateImage": false,
  "metadata": { "ticketId": "ticket-id" }
}
```

Rules Yasta adds on top of Pey:

- `amount` is the locked ticket total in pesos, derived from centavos and
  written as an exact two-decimal token (for example `19.99`, never a
  binary float), and is greater than zero. Pey would accept 0; we do not send 0.
- `expiration` is 600. Pey allows 0 or a value of at least 360.
- `numRef` matches `^[0-9]{1,7}$`.
- `concept` is at most 40 characters.
- `metadata` contains only `ticketId`. No customer name, phone, or account.
- `generateImage` is false. The browser encodes `qrString`.
- `bankAccountId` is omitted. Pey then pays the CoDi account linked to the API key. Production must use the shop's own key with its CLABE registered in Pey's portal (about 5 business days). The shared test account does not return payments.
- A QR can be paid more than once until it expires (Pey). Only the first `transactionId` confirms; the rest become `already_confirmed`.
- Pey sends no expired or rejected event. Yasta derives expiry from `expires_at`. A signed webhook that arrives after `expires_at` is still applied while the ticket is awaiting payment and its day is open.
- One API key has one webhook URL, so development and production use different keys.
- Confirm the exact webhook field names (`codiQrId`, `bankAccountId`) against a real $0.01 delivery. They are not in Pey's `openapi.json`.

Response `201`:

```json
{
  "id": "35f8361d2b",
  "qrString": "{...}",
  "qrImage": null
}
```

`id` is stored as `codi_qr_id`. `qrString` is stored and returned to the
counter. `qrImage` is ignored.

Pey `400`, `500`, and `503` become the counter error `payment_unavailable`.
The Pey `error.requestId` is logged only as a correlation id on the server,
not shown to the cashier.

## Webhook

Pey sends `POST` to the public URL configured on the API key. One API key
has one webhook URL. Yasta's path is `/webhooks/pey`.

Signature uses [Standard Webhooks](https://www.standardwebhooks.com/).
Headers `webhook-id`, `webhook-timestamp`, and `webhook-signature` are
verified against the raw body and the webhook secret. A failed check
returns `401` and stores nothing.

After a valid signature, processing is idempotent and the handler returns
`200` for accepted, duplicate, and exception outcomes so Pey does not
retry a delivery we already understood. `400` is reserved for a body that
is not the expected JSON object. `500` is a failure before a durable
result, and Pey may retry.

Event we apply:

```json
{
  "type": "codi.qr.payment_received",
  "amount": 90,
  "codiQrId": "35f8361d2b",
  "numRef": "0001234",
  "transactionId": "01HXYZTXN1234567890RSTUVWX",
  "datePaid": 1790724818,
  "metadata": { "externalMetadata": { "ticketId": "ticket-id" } }
}
```

The amount is read from the raw JSON token, not from a decoded float.
Payer fields inside `metadata` (`clabe`, `bankCode`, `accountType`,
`trackingKey`) are discarded and are not logged.

Match order:

1. Load the payment attempt by `codiQrId`.
2. Require `metadata.externalMetadata.ticketId` to equal that attempt's
   ticket when the field is present. A mismatch is `unknown_ticket`.
3. Require the parsed centavos to equal the attempt amount, and the raw
   amount token to have at most two fractional digits. Otherwise
   `amount_mismatch`.
4. If the ticket is awaiting payment and its day is open, mark it
   confirmed and store the notice as `applied`.
4a. If the ticket is awaiting payment but its day is closed, store
   `exception` / `day_closed`. The ticket stays awaiting payment and the
   closed figures do not change.
5. If the ticket is cancelled, store `exception` / `cancelled_ticket`.
6. If this `transactionId` is already stored, write nothing and change no
   totals.
7. If the ticket is already confirmed with a different `transactionId`,
   store `exception` / `already_confirmed`.
8. If no attempt matches, store `exception` / `unknown_ticket`.

A repeat `webhook-id` returns `200` and does not write a second notice.

Any other `type` returns `200` and changes nothing. This phase does not
issue push notifications or payment links.

## Refresh lookup

`GET /transaction/codi/qr/{codiQrId}`

Used only by `POST /api/tickets/{id}/refresh-payment`. Read `items` where
`status` is `PAID` and `paymentMethod` is `CODI`. For each paid item, apply
the same rules as the webhook, using `items[].id` as `transactionId`.

Additional rule for this payload: `currency` must be `MXN`, and
`amountBreakdown.fee`, `amountBreakdown.tip`, and `applicationFee` must be
absent or zero. Otherwise the notice is `exception` / `fee_or_tip` and the
ticket is not confirmed.

Do not follow `nextToken` beyond the first page in this phase. A ticket has
few attempts and Pey returns the newest 20.

`404` from Pey for a QR we stored becomes `payment_check_failed` for that
attempt and does not cancel the ticket.
