# Data Model: Coffee Shop CoDi Tickets and Daily Close

Money fields are integer centavos. Names below are domain names. Physical
tables use the same words in snake case. Details of Pey JSON live in
[contracts/pey-codi.md](contracts/pey-codi.md).

## Shop

The single coffee shop.

| Field | Rules |
| --- | --- |
| id | Stable identifier |
| display_name | Shown to the cashier and used as the start of the payer-facing concept |

One shop row is seeded. This phase has no shop switcher.

## Cashier

A predefined person at the counter. No password.

| Field | Rules |
| --- | --- |
| id | Stable identifier |
| shop_id | The shop |
| name | Unique within the shop, shown on the ticket and the close |
| active | Inactive cashiers cannot be selected for a new ticket |

Seeded before selling. The sell flow does not create cashiers.

## Product

A predefined item.

| Field | Rules |
| --- | --- |
| id | Stable identifier |
| shop_id | The shop |
| name | Shown on the ticket |
| price_centavos | Integer greater than zero |
| active | Inactive products cannot be added |

The price charged is copied onto the ticket line at charge time. Later
edits to the product do not change existing tickets. The sell flow does not
create products.

## Business day

The open period between closes. Not a calendar date.

| Field | Rules |
| --- | --- |
| id | Stable identifier |
| shop_id | The shop |
| status | `open` or `closed` |
| opened_at | Set when the day is created |
| closed_at | Set when close commits; empty while open |

Exactly one `open` day per shop. The seed creates the first one. Closing a
day creates the next open day in the same transaction. Close names the open
day's id. Repeating that id returns the snapshot and does not close the
next day.

## Ticket

One customer order that has already been sent to CoDi.

| Field | Rules |
| --- | --- |
| id | Stable identifier. Also sent to Pey as `metadata.ticketId` |
| shop_id | The shop |
| business_day_id | The day that was open when the ticket was created. Never moves |
| cashier_id | The cashier selected for this sale |
| status | `awaiting_payment`, `confirmed`, or `cancelled` |
| total_centavos | Sum of line totals. Greater than zero. Locked at creation |
| idempotency_key | Unique. A repeat of the create request returns this ticket |
| created_at | When the QR was stored |
| confirmed_at | Set on the transition to confirmed |
| cancelled_at | Set on the transition to cancelled |
| confirmed_transaction_id | Pey transaction id once confirmed. Unique |

### Line

| Field | Rules |
| --- | --- |
| ticket_id | Parent ticket |
| product_id | Catalog product |
| product_name | Copy of the name at charge time |
| unit_price_centavos | Copy of the price at charge time |
| quantity | Whole number, at least 1 |
| line_total_centavos | `unit_price_centavos * quantity` |

One line per product on a ticket. The same product chosen twice increases
quantity before the charge is sent. After creation, lines do not change.

### Status transitions

```text
awaiting_payment → confirmed   only while the business day is open
awaiting_payment → cancelled   only while the business day is open
confirmed → (none)
cancelled → (none)
```

Any other change fails with a defined error and does not change money.
Tickets on a closed day are immutable.

## Payment attempt

One CoDi QR issued for a ticket. A ticket may have several attempts when
the cashier replaces an expired code. Attempts are not deleted.

| Field | Rules |
| --- | --- |
| id | Stable identifier |
| ticket_id | Parent ticket |
| codi_qr_id | Pey / Banxico IDC from the create response. Unique |
| num_ref | 1 to 7 digits. Unique among attempts that are still payable |
| qr_string | Payload the browser encodes as a QR image |
| amount_centavos | Must equal the ticket total |
| expires_at | Creation time plus 600 seconds |
| created_at | When Pey returned the code |
| idempotency_key | Set only on a replacement code. Unique. A repeat of the request returns this attempt. Empty on the first attempt, which uses the ticket's key |

The latest attempt is the one the pay screen shows. An earlier attempt can
still be paid. The first payment that passes the confirmation rules
confirms the ticket. A later payment becomes an exception.

## Payment notice

A verified Pey payment report after payer bank details have been discarded.

| Field | Rules |
| --- | --- |
| id | Stable identifier |
| webhook_id | Standard Webhooks id when the notice came from a webhook. Unique |
| transaction_id | Pey transaction id. Unique |
| codi_qr_id | From the notice, when present |
| num_ref | From the notice, when present |
| amount_centavos | Parsed from the raw amount token |
| business_day_id | The day that was open when the notice was processed |
| ticket_id | Set when the QR matches a ticket; empty when it does not |
| outcome | `applied` or `exception` |
| reason | Empty when applied. Otherwise one of `unknown_ticket`, `cancelled_ticket`, `day_closed`, `amount_mismatch`, `fee_or_tip`, `already_confirmed` |
| received_at | When we accepted the notice |

No column for CLABE, bank code, account type, or tracking key.

A repeat of a `webhook_id` or `transaction_id` we already stored is
recognized through those unique columns and writes nothing. It adds no
second exception and does not change the ticket.

`applied` is the notice that confirmed the ticket.

`day_closed` is a verified payment for a ticket still awaiting payment whose
business day is already closed. The ticket and the closed figures do not
change. The notice belongs to the day that is open when it arrives.

`exception` is listed on that business day's close. It is not part of
collected or missing.

## Daily close

The frozen match for one business day. One row per closed day.

| Field | Rules |
| --- | --- |
| id | Stable identifier |
| business_day_id | Unique |
| collected_count | Confirmed tickets on that day |
| collected_centavos | Sum of those ticket totals |
| missing_count | Tickets still `awaiting_payment` |
| missing_centavos | Sum of those ticket totals |
| warning_count | Same as missing_count at the moment of close |
| warning_centavos | Same as missing_centavos at the moment of close |
| closed_at | When the close committed |

Invariant, checked in the domain and asserted by tests:

```text
collected_centavos + missing_centavos
  = sum of total_centavos of tickets on the day whose status is not cancelled
```

Cancelled tickets appear in neither side. Exceptions appear in neither side.

### Cashier breakdown

One row per cashier who has at least one non-cancelled ticket on that day.

| Field | Rules |
| --- | --- |
| daily_close_id | Parent close |
| cashier_id | Cashier |
| cashier_name | Copy of the name at close time |
| collected_count | That cashier's confirmed tickets |
| collected_centavos | Their confirmed sum |
| missing_count | That cashier's awaiting tickets |
| missing_centavos | Their awaiting sum |

The sum of cashier collected amounts equals the shop collected amount, and
the same for missing.

## Relationships

```text
shop 1──* cashier
shop 1──* product
shop 1──* business_day
business_day 1──* ticket
business_day 1──0..1 daily_close
business_day 1──* payment_notice
cashier 1──* ticket
ticket 1──* ticket_line
ticket 1──* payment_attempt
ticket 1──0..1 applied payment_notice
daily_close 1──* cashier breakdown
```

## Validation owned by the domain

- Quantity is a whole number of at least 1.
- A charge with no lines or a zero total is rejected before Pey is called.
- Line total and ticket total are products and sums of centavos.
- A confirmed ticket cannot be cancelled.
- A second `transaction_id` for an already confirmed ticket is an exception.
- A payment for an awaiting ticket of a closed day is an exception (`day_closed`).
- A notice for a cancelled ticket does not return the ticket to confirmed.
- Close figures are computed only from tickets of that day.
