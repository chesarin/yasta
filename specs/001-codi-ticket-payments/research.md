# Research: Coffee Shop CoDi Tickets and Daily Close

Decisions for the technical context in `plan.md`. Sources for Pey were read on
2026-11-23 from the public docs and `https://docs.pey.mx/openapi.json`.

## Runtime shape

- **Decision**: A PHP 8.4 HTTP API owns every money rule and is the only
  writer. A React 19 counter UI, built with Vite and TypeScript, talks only
  to that API. PostgreSQL is hosted by Supabase. The browser learns that a
  ticket was confirmed through Supabase Realtime on the ticket row.
- **Rationale**: The request fixes PHP, Postgres/Supabase, React, and live
  updates. Keeping writes in PHP gives one place for totals, status changes,
  and idempotency. Realtime then only publishes a row the API already saved.
- **Alternatives considered**: Laravel was rejected because this phase is a
  small counter API and the constitution forbids speculative frameworks.
  Plain PHP without a router was rejected because the webhook must keep the
  raw body for signature checks while the counter needs several routes. Slim
  4 is the router and nothing more. Server-sent events from PHP were
  rejected because Supabase is already the database and already pushes row
  changes. React writing through PostgREST was rejected because the money
  rules would live in two places.

## CoDi provider

- **Decision**: Pey is the only CoDi integration. The API creates a QR with
  `POST https://api.pey.mx/codi/qr` and learns about payment from the signed
  webhook `codi.qr.payment_received`. Push notifications and payment links
  are not used. There is no Pey sandbox; automated tests use recorded
  fixtures. A live check, if someone runs one, uses a small production
  amount such as $0.01 MXN and is outside CI.
- **Rationale**: Pey documents CoDi QR creation, Banxico settlement in MXN
  with no API fee, bearer API keys, and Standard Webhooks. Push collection
  needs the customer's phone, which this phase must not ask for. Payment
  links add cards and wallets, which are out of scope.
- **Alternatives considered**: Calling Banxico directly was rejected because
  the product decision is Pey. Polling Pey on a timer was rejected as extra
  machinery. One cashier action, "Revisar pago", may call
  `GET /transaction/codi/qr/{id}` and then run the same confirmation rules
  as the webhook, for the case where the webhook is late.

## QR request we send

- **Decision**: Send `amount` as the ticket total in MXN with two decimal
  places, built from integer centavos. Send `expiration` of 600 seconds.
  Send `generateImage` false and render the QR in the browser from
  `qrString`. Send `numRef` as 1 to 7 digits, unique among attempts we still
  treat as payable. Send `metadata.ticketId` as our ticket id. Omit
  `bankAccountId` so Pey pays the CoDi account already linked to the API
  key. Do not send a fee or a tip.
- **Rationale**: Pey's schema types `amount` as a number in pesos, allows 0
  only so the payer can type an amount (we must not do that), and requires
  `expiration` to be 0 or at least 360. The documented example uses 600.
  `qrString` is the payload the bank app scans; Pey notes that
  `generateImage` slows the response. `numRef` must match `^[0-9]{1,7}$`,
  so it cannot be a UUID. `metadata` comes back on the webhook as
  `metadata.externalMetadata` and is the durable correlation besides
  `codiQrId`.
- **Alternatives considered**: `expiration` 0 was rejected because the spec
  requires an expired code to be replaceable on the same ticket. A new QR
  is a new `POST /codi/qr` and a new attempt row. Pey does not document a
  cancel for the previous code, so an old code can still be paid; the first
  matching payment confirms the ticket and any later payment is an
  exception.

## Money

- **Decision**: Store and compute money as integer centavos (`bigint`).
  Format pesos only at the HTTP and React edges. Parse a Pey amount from
  the raw JSON token as a decimal string, accept at most two fractional
  digits, and convert with integer arithmetic. Reject a value that is not
  an exact centavo amount.
- **Rationale**: The constitution forbids binary floating point for money.
  Pey's JSON type is `number`, and PHP's default decoder turns that into a
  float. The raw token preserves centavos. A ticket total of 1999 centavos
  is sent as 19.99 and accepted back only when it converts to 1999.
- **Alternatives considered**: `numeric` in PostgreSQL was rejected for the
  columns the domain adds, because centavos keep every sum identical in PHP
  and SQL. A money library was rejected; a small centavos value is enough.

## Confirmation and idempotency

- **Decision**: A ticket becomes confirmed only when a verified Pey notice
  refers to one of that ticket's QR attempts, the business day is still
  open, the ticket is awaiting payment, the amount in centavos equals the
  locked total, and no fee or tip is present on the lookup form of the
  notice. The webhook form has no fee field; an equal amount is required
  there. The lookup form
  (`GET /transaction/codi/qr/{id}`) must show status `PAID`, currency `MXN`,
  and a zero or absent `fee`, `tip`, and `applicationFee`. Apply at most
  once per Pey `transactionId`. Also store the Standard Webhooks
  `webhook-id` and treat a repeat as success with no further change.
  Anything else is an exception: unknown QR, cancelled ticket, amount
  mismatch, non-zero fee or tip, or a second transaction for a ticket that
  is already confirmed. Exceptions do not change collected or missing.
- **Rationale**: The spec counts each confirmed ticket once, keeps
  unconfirmed tickets out of collected, and lists unmatched money once
  without repairing history. Pey retries webhooks and identifies a delivery
  with `webhook-id`. `transactionId` identifies the payment itself.
- **Alternatives considered**: Confirming on any webhook with a matching
  `numRef` alone was rejected because a 7-digit reference can collide over
  the life of the shop. `codiQrId` stored at creation is the primary key.
  `metadata.ticketId` is the backup check and must agree.

## Data we do not store

- **Decision**: Drop payer `clabe`, `bankCode`, `accountType`, and
  `trackingKey` before persistence. Do not log them. The notice row keeps
  the transaction id, QR id, reference, centavo amount, outcome, and reason.
- **Rationale**: Pey includes the payer CLABE in `metadata`. The spec
  forbids storing the customer's bank account. The close-of-day match does
  not need it.
- **Alternatives considered**: Storing the CLABE for support was rejected.
  It is customer payment data this phase does not need.

## Realtime

- **Decision**: Put the `ticket` table in the Supabase Realtime
  publication. The pay screen subscribes to that ticket's updates. The PHP
  process connects with a normal Postgres session (Supabase direct
  connection or session pooler, not the transaction pooler) so PDO prepared
  statements work. The anon key can select shop, cashier, product, ticket,
  and ticket line rows. It cannot select payment notices and cannot write.
  Row level security is on for every table. The service credential and the
  Pey secrets stay on the API host.
- **Rationale**: The cashier must see a paid ticket within 10 seconds of
  the customer approving it. A webhook plus a row change fits that budget
  without a second write path. Phase 1 has no login, so the counter browser
  cannot hold a privileged key. Sales totals on the ticket table are
  visible to anyone who has the anon key; customer bank data is not on that
  table.
- **Alternatives considered**: A dedicated status view was rejected because
  Supabase row changes are emitted for tables, not for ordinary views.
  Polling every second was rejected because the request asks for realtime.
  Granting the anon key full access was rejected.

## When a ticket starts to exist

- **Decision**: The basket stays in the browser. The server creates the
  ticket only when Pey has returned a QR, in the same local transaction
  that stores the attempt, and the ticket is created already awaiting
  payment with a locked total. Prices are read from the product table on
  the server. Client-sent prices are ignored. `Idempotency-Key` on that
  request returns the same ticket if the cashier taps twice.
- **Rationale**: A half-built order is not yet a sale. If it were stored,
  close of day would have to decide whether a draft is missing money. Pey
  failing to issue a QR leaves no ticket, and the cashier is told to try
  again. A successful Pey call whose local save fails can still be paid;
  that webhook has no ticket and becomes an exception, which the owner can
  see.
- **Alternatives considered**: Saving a draft first was rejected because it
  adds a state the spec's match does not need and a cleanup rule at close.

## Close of day

- **Decision**: The shop always has one open business day. The first
  migration seed creates it. Close computes collected and missing from
  tickets on that day, writes a snapshot (shop totals and one row per
  cashier who has a non-cancelled ticket), marks the day closed, and opens
  the next day in the same transaction. Later ticket rows on a closed day
  cannot change. A notice that arrives after close attaches to the day that
  is open when it arrives. Reopening a close reads the snapshot, so
  collected and missing stay put. The counter must show the unpaid warning
  from a preview call before it sends the close call. The close call still
  succeeds when tickets are awaiting payment.
- **Rationale**: The spec treats the business day as the period between
  closes, not midnight, and requires the saved figures to stay stable.
  Snapshot plus immutable tickets makes the match auditable. Computing the
  warning and the close in one unconfirmed request would close the day
  before the owner had a chance to see the warning.
- **Alternatives considered**: Recomputing the close from live tickets on
  every view was rejected because a late status change would move the
  figures the spec freezes. Cutting the day at midnight was rejected by the
  spec.

## Tests and checks

- **Decision**: PHPUnit for domain, persistence, and Pey contract fixtures.
  Vitest and React Testing Library for the counter. PHPStan at the maximum
  level, PHP CS Fixer, TypeScript strict, and ESLint. CI runs all of them
  and fails on warnings. A fake Pey port replaces the network. Webhook
  fixtures include a valid signature produced with the test secret.
  Integration tests run against local Postgres. The clock is injected.
- **Rationale**: The constitution requires a failing test before behavior,
  exact money, enumerated status transitions, idempotency, and no live
  payment calls in tests.
- **Alternatives considered**: A repo-wide coverage percentage was rejected.
  The gate is 100% line coverage of `backend/src/Domain`, where amounts and
  status changes are decided. End-to-end browser tests are not required for
  this phase; the quickstart manual path covers the counter once the app
  exists.

## Spanish counter copy

- **Decision**: The UI is Spanish. API errors return a `message` the
  cashier can read, with the next step, and no provider payload, stack
  trace, or internal id. Machine-readable `code` values are for the client,
  not for display.
- **Rationale**: The spec assumes a Spanish counter and requires plain
  next-step errors.
- **Alternatives considered**: English API messages translated only in
  React were rejected because a failed request must still make sense if the
  UI shows the message directly.
