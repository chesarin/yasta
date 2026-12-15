# Quickstart: Coffee Shop CoDi Tickets and Daily Close

Validation guide for the PHP API (`backend/`) and the React counter
(`frontend/`). The commands below are the same ones CI runs.

Related detail:

- [data-model.md](data-model.md)
- [contracts/counter-api.md](contracts/counter-api.md)
- [contracts/pey-codi.md](contracts/pey-codi.md)
- [contracts/realtime.md](contracts/realtime.md)

## Prerequisites

- PHP 8.4 with `pdo_pgsql`
- Composer
- Node.js 22
- Docker, for the local Supabase Postgres
- Supabase CLI
- A Pey API key and webhook secret only if you run the optional live check.
  Do not put them in the repo. Automated tests do not need them.

## Setup

From the repository root:

```text
supabase start
backend: copy .env.example to .env and point DATABASE_URL at the local
  Supabase session connection (not the transaction pooler)
backend: composer install
backend: php bin/db-setup.php
frontend: copy .env.example to .env with the local Supabase URL and anon key
frontend: npm install
```

Seed data is one shop, at least two cashiers, and at least two products
with centavo prices. The seed also opens the first business day.

Start the API and the counter:

```text
backend: composer start
frontend: npm run dev
```

The counter is Spanish. Open the sell screen on a tablet-width browser.

## Automated checks

The Postgres tests need `TEST_DATABASE_URL` pointing at a throwaway database
(for example `postgres://postgres:pw@127.0.0.1:54329/postgres`). They DROP and
recreate schema `public` there. Without it they are skipped. Coverage needs
pcov or Xdebug. CI runs the same commands from `.github/workflows/ci.yml`.

```text
backend: composer test
backend: composer test:coverage
backend: composer coverage:check   (full suite, then fails below 80% line coverage of src/Domain)
backend: composer analyse
backend: composer lint
frontend: npm test
frontend: npm run lint
```

`composer test` covers, against fixtures and local Postgres:

1. A charge with no lines or a zero total never calls Pey.
2. A priced charge stores one awaiting ticket, one attempt, and a total
   equal to the sum of server prices. A repeated `Idempotency-Key` does
   not create a second ticket.
3. A signed `codi.qr.payment_received` fixture confirms that ticket once.
   The same `webhook-id` and the same `transactionId` write nothing and
   leave the collected total unchanged.
4. A second `transactionId` for an already confirmed ticket is an exception
   and does not increase collected.
5. A signed notice for a cancelled ticket is one exception and does not
   revive the ticket. A repeat does not add another exception.
6. A notice whose amount is not the ticket total does not confirm it.
7. The stored notice has no payer CLABE or bank code.
8. An unsigned webhook is rejected and stores nothing.
9. Cancelling a confirmed ticket fails and leaves the total in place.
10. Close of day with a mix of confirmed, awaiting, and cancelled tickets
    snapshots collected plus missing equal to the non-cancelled sum, per
    shop and per cashier. Repeating the close for that same day id returns
    the same snapshot and does not close the next day. A new ticket after
    close belongs to the next day.
11. Closing a day with no tickets yields zeros.
12. A ticket cannot be cancelled or confirmed after its day is closed. A
    signed payment for an awaiting ticket of a closed day is one
    `day_closed` exception on the open day and leaves the closed figures
    unchanged.
13. The closed-days list returns previous closes newest first and each one
    reopens with the stored figures.

`npm test` covers the basket (same product increases quantity, empty basket
cannot be charged) and the pay screen (a realtime update to `confirmed`
shows the paid state for that ticket only).

Pey network calls in these runs must be zero.

## Manual path

1. Select a cashier, add two products, and charge. The QR appears and the
   ticket total matches the catalog prices to the centavo.
2. Post a signed webhook fixture at `/webhooks/pey` for that QR. The pay
   screen changes to paid without a reload.
3. Open close of day. The warning appears only if something is still
   awaiting. Complete the close. Collected plus missing equals the
   non-cancelled tickets. Open the close again and confirm the figures
   did not move.
4. Start another sale and confirm it lands on the new day.

## Optional live Pey check

Not part of CI. Pey has no test environment.

1. Point the Pey webhook for a dedicated API key at a tunnel to
   `/webhooks/pey`.
2. Charge a $0.01 product from the seed, or a temporary one-centavo
   product, and pay it from a real bank app.
3. Confirm the screen updates, the close shows one centavo collected, and
   the database row for the notice has no payer account number.

Before real sales, register the shop's CLABE in Pey's portal and create a
production key for the shop. The shared test account does not return the
payments it receives.

Remove the temporary product afterward. Do not use the shop's live key in
automated tests.
