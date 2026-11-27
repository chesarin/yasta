# Contract: Ticket realtime

The pay screen hears confirmations from Supabase Realtime. PHP is the only
writer. The browser uses the anon key.

## Publication

The `ticket` table is a member of the `supabase_realtime` publication.
`payment_notice`, `payment_attempt`, and `daily_close` are not.

Row level security:

| Role | ticket, ticket_line, cashier, product, shop | payment_notice, payment_attempt | writes |
| --- | --- | --- | --- |
| anon | select | no | no |
| API database role | select and write | select and write | yes |

The anon policy does not filter by user. This phase has no login. The
tables the anon key can read contain shop catalog data and ticket totals.
They do not contain payer bank fields.

## Subscription

The pay screen opens a postgres changes channel filtered to the ticket id
it just created:

```text
schema: public
table: ticket
event: UPDATE
filter: id = <ticket id>
```

It also loads `GET /api/tickets/{id}` once when the screen opens, so a
confirmation that happened before the channel attached is not missed.

## Payload the UI trusts

From the updated row:

| Column | Use |
| --- | --- |
| id | Must equal the open ticket |
| status | `awaiting_payment`, `confirmed`, or `cancelled` |
| total_centavos | Display only, after formatting |

When `status` becomes `confirmed`, the screen shows that the payment was
received and the amount collected is the ticket total. It does not add the
amount to a local register. Close of day reads totals from the API.

The UI ignores updates for other ids. It does not write to Supabase.

## Timing budget

SC-002 gives the cashier 10 seconds after the customer approves the payment
in the bank app. Pey and the banks consume part of that. Once
`/webhooks/pey` has a valid event, the API commits the ticket update within
2 seconds, and the pay screen reacts to the realtime event within 2
seconds. The manual refresh action is the fallback when that does not
happen.
