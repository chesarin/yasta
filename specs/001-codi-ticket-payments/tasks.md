---
description: "Task list for coffee shop CoDi tickets and daily close"
---

# Tasks: Coffee Shop CoDi Tickets and Daily Close

**Input**: Design documents from `/specs/001-codi-ticket-payments/`

**Prerequisites**: plan.md (required), spec.md (required for user stories), research.md, data-model.md, contracts/

**Tests**: Included. Constitution Principle II (Test-First) and plan.md require a failing automated test before production behavior. quickstart.md lists the cases. Write each story's tests first and see them fail before that story's implementation tasks.

**Organization**: Tasks are grouped by user story so each story can be implemented and tested on its own.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: Which user story this task belongs to (US1, US2, US3)
- Setup and foundational tasks have no story label

## Path Conventions

- Web app: `backend/src/`, `frontend/src/`
- Paths below follow plan.md

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: PHP API and React counter projects, with checks that fail on warnings

- [X] T001 Create the plan.md trees `backend/public/`, `backend/src/Domain/`, `backend/src/Application/`, `backend/src/Infrastructure/`, `backend/db/migrations/`, `backend/tests/unit/`, `backend/tests/integration/`, `backend/tests/contract/`, `frontend/src/pages/`, `frontend/src/components/`, `frontend/src/realtime/`, and `frontend/tests/`
- [X] T002 Initialize PHP 8.4, Slim 4, PHPUnit, PHPStan, and PHP CS Fixer in `backend/composer.json` with scripts `test`, `test:coverage`, `analyse`, `lint`, and `start`
- [X] T003 [P] Initialize Vite, React 19, TypeScript strict, Vitest, React Testing Library, `supabase-js`, and ESLint in `frontend/package.json`, `frontend/tsconfig.json`, and `frontend/eslint.config.js` with scripts `test`, `lint`, and `dev`
- [X] T004 [P] Add secret-free examples in `backend/.env.example` (`DATABASE_URL`, `PEY_API_KEY`, `PEY_WEBHOOK_SECRET`, `PEY_BASE_URL`) and `frontend/.env.example` (`VITE_SUPABASE_URL`, `VITE_SUPABASE_ANON_KEY`)
- [X] T005 [P] Set PHPStan to the maximum level and the CS Fixer rules in `backend/phpstan.neon` and `backend/.php-cs-fixer.php`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Money type, schema, seed, and HTTP shell that every story uses

**⚠️ CRITICAL**: No user story work can begin until this phase is complete

- [X] T006 Write failing centavo tests (reject floats, reject more than two fractional digits, add without rounding) in `backend/tests/unit/CentavosTest.php`
- [X] T007 Implement integer centavos in `backend/src/Domain/Money/Centavos.php` so `backend/tests/unit/CentavosTest.php` passes
- [X] T008 [P] Add an injectable clock in `backend/src/Domain/Clock.php` so tests do not read the wall clock
- [X] T009 [P] Add Spanish next-step error codes and messages in `backend/src/Domain/CounterMessage.php` for the codes in `contracts/counter-api.md`
- [X] T010 [P] Create the catalog tables in `backend/db/migrations/001_catalog.sql` enforcing data-model.md `Shop.id`, data-model.md `Shop.display_name`, data-model.md `Cashier.id`, data-model.md `Cashier.shop_id`, data-model.md `Cashier.name`, data-model.md `Cashier.active`, data-model.md `Product.id`, data-model.md `Product.shop_id`, data-model.md `Product.name`, data-model.md `Product.price_centavos`, and data-model.md `Product.active`
- [X] T011 Create the business day table in `backend/db/migrations/002_business_day.sql` enforcing data-model.md `BusinessDay.id`, data-model.md `BusinessDay.shop_id`, data-model.md `BusinessDay.status`, data-model.md `BusinessDay.opened_at`, and data-model.md `BusinessDay.closed_at`, including one open day per shop
- [X] T012 Create ticket tables in `backend/db/migrations/003_ticket.sql` enforcing data-model.md `Ticket.id`, data-model.md `Ticket.shop_id`, data-model.md `Ticket.business_day_id`, data-model.md `Ticket.cashier_id`, data-model.md `Ticket.status`, data-model.md `Ticket.total_centavos`, data-model.md `Ticket.idempotency_key`, data-model.md `Ticket.created_at`, data-model.md `Ticket.confirmed_at`, data-model.md `Ticket.cancelled_at`, data-model.md `Ticket.confirmed_transaction_id`, data-model.md `TicketLine.ticket_id`, data-model.md `TicketLine.product_id`, data-model.md `TicketLine.product_name`, data-model.md `TicketLine.unit_price_centavos`, data-model.md `TicketLine.quantity`, and data-model.md `TicketLine.line_total_centavos`, and add an index on ticket (business_day_id, status) so a close of 200 tickets is one indexed read, per plan.md Performance Goals
- [X] T013 Create payment tables in `backend/db/migrations/004_payment.sql` enforcing data-model.md `PaymentAttempt.id`, data-model.md `PaymentAttempt.ticket_id`, data-model.md `PaymentAttempt.codi_qr_id`, data-model.md `PaymentAttempt.num_ref`, data-model.md `PaymentAttempt.qr_string`, data-model.md `PaymentAttempt.amount_centavos`, data-model.md `PaymentAttempt.expires_at`, data-model.md `PaymentAttempt.created_at`, data-model.md `PaymentNotice.id`, data-model.md `PaymentNotice.webhook_id`, data-model.md `PaymentNotice.transaction_id`, data-model.md `PaymentNotice.codi_qr_id`, data-model.md `PaymentNotice.num_ref`, data-model.md `PaymentNotice.amount_centavos`, data-model.md `PaymentNotice.business_day_id`, data-model.md `PaymentNotice.ticket_id`, data-model.md `PaymentNotice.outcome`, data-model.md `PaymentNotice.reason`, and data-model.md `PaymentNotice.received_at`, with no payer CLABE, bank code, account type, or tracking key column
- [X] T014 Create close tables in `backend/db/migrations/005_daily_close.sql` enforcing data-model.md `DailyClose.id`, data-model.md `DailyClose.business_day_id`, data-model.md `DailyClose.collected_count`, data-model.md `DailyClose.collected_centavos`, data-model.md `DailyClose.missing_count`, data-model.md `DailyClose.missing_centavos`, data-model.md `DailyClose.warning_count`, data-model.md `DailyClose.warning_centavos`, data-model.md `DailyClose.closed_at`, data-model.md `DailyCloseCashier.daily_close_id`, data-model.md `DailyCloseCashier.cashier_id`, data-model.md `DailyCloseCashier.cashier_name`, data-model.md `DailyCloseCashier.collected_count`, data-model.md `DailyCloseCashier.collected_centavos`, data-model.md `DailyCloseCashier.missing_count`, and data-model.md `DailyCloseCashier.missing_centavos`
- [X] T015 Seed one shop, two active cashiers, two active products, and the first open business day in `backend/db/seed.sql`, and apply migrations then seed from `backend/bin/db-setup.php`
- [X] T016 Add row level security and the `ticket` realtime publication in `backend/db/migrations/006_rls.sql` per `contracts/realtime.md`
- [X] T017 [P] Open a Postgres session (direct or session pooler, not the transaction pooler) in `backend/src/Infrastructure/Persistence/Connection.php`
- [X] T018 [P] Boot Slim, JSON bodies, and `/health` in `backend/public/index.php` and `backend/src/Infrastructure/Http/App.php`
- [X] T019 [P] Map domain errors to `{ "code", "message" }` Spanish JSON in `backend/src/Infrastructure/Http/ErrorMapper.php` with no stack traces or provider payloads

**Checkpoint**: Schema, seed, centavos, and the HTTP shell are ready. User stories can start.

---

## Phase 3: User Story 1 - Cashier sells with a CoDi ticket (Priority: P1) 🎯 MVP

**Goal**: A cashier selects their name, charges catalog products at server prices, shows a CoDi QR for that exact total, and sees the ticket confirmed once when Pey reports payment.

**Independent Test**: Complete one sale — select a cashier, add products, present a QR, and reach confirmed — without using Close of day.

### Tests for User Story 1

> **NOTE: Write these tests FIRST, ensure they FAIL before implementation**

- [X] T020 [P] [US1] Write a failing contract test that the create-QR JSON matches `contracts/pey-codi.md` (amount from centavos, expiration 600, no image, metadata only `ticketId`, numRef digits) in `backend/tests/contract/PeyCreateQrRequestTest.php`
- [X] T021 [P] [US1] Write a failing unit test that an empty charge or a non-positive total never calls Pey in `backend/tests/unit/CreateTicketTest.php`; also that when Pey cannot issue a QR no ticket is stored, that quantities must be whole numbers of at least 1 (zero, negative, and fractional are rejected), and that a locked ticket rejects line changes
- [X] T022 [P] [US1] Write failing webhook contract tests for a valid signature, a bad signature, a repeated `webhook-id` (nothing written), a repeated `transactionId` (nothing written), an amount mismatch, a payment for an awaiting ticket of a closed day (`day_closed`), a second payment on the same QR (`already_confirmed`), a valid webhook arriving after `expires_at` (still applied), and discarded payer bank fields in `backend/tests/contract/PeyWebhookTest.php`
- [X] T023 [P] [US1] Write a failing Postgres integration test in `backend/tests/integration/SellTicketTest.php` that a repeated `Idempotency-Key` with the same body returns the original ticket once, and the same key with a different body returns 409 `idempotency_conflict` and does not create a second ticket, per `contracts/counter-api.md`
- [X] T024 [P] [US1] Write a failing basket test (same product increases quantity, empty basket cannot charge, quantity below 1 or fractional is rejected, price stays as when the line was added) in `frontend/tests/Basket.test.tsx`
- [X] T025 [P] [US1] Write a failing pay-screen test that a realtime `confirmed` update for that ticket shows paid and other ticket ids are ignored in `frontend/tests/PayPage.test.tsx`

### Implementation for User Story 1

- [X] T026 [P] [US1] Implement ticket transitions in `backend/src/Domain/Ticket/Ticket.php` for data-model.md `Ticket.status`, data-model.md `Ticket.confirmed_at`, data-model.md `Ticket.cancelled_at`, and data-model.md `Ticket.confirmed_transaction_id`, confirming only while the business day is open
- [X] T027 [P] [US1] Implement line math in `backend/src/Domain/Ticket/TicketLine.php` for data-model.md `TicketLine.ticket_id`, data-model.md `TicketLine.product_id`, data-model.md `TicketLine.product_name`, data-model.md `TicketLine.unit_price_centavos`, data-model.md `TicketLine.quantity`, and data-model.md `TicketLine.line_total_centavos`, with one line per product
- [X] T028 [P] [US1] Implement attempt rules in `backend/src/Domain/Ticket/PaymentAttempt.php` for data-model.md `PaymentAttempt.id`, data-model.md `PaymentAttempt.ticket_id`, data-model.md `PaymentAttempt.codi_qr_id`, data-model.md `PaymentAttempt.num_ref`, data-model.md `PaymentAttempt.qr_string`, data-model.md `PaymentAttempt.amount_centavos`, data-model.md `PaymentAttempt.expires_at`, and data-model.md `PaymentAttempt.created_at`
- [X] T029 [P] [US1] Implement notice decisions in `backend/src/Domain/Confirmation/ApplyPayment.php` for data-model.md `PaymentNotice.id`, data-model.md `PaymentNotice.webhook_id`, data-model.md `PaymentNotice.transaction_id`, data-model.md `PaymentNotice.codi_qr_id`, data-model.md `PaymentNotice.num_ref`, data-model.md `PaymentNotice.amount_centavos`, data-model.md `PaymentNotice.business_day_id`, data-model.md `PaymentNotice.ticket_id`, data-model.md `PaymentNotice.outcome`, data-model.md `PaymentNotice.reason`, and data-model.md `PaymentNotice.received_at`
- [X] T030 [US1] Implement `CreateTicket` in `backend/src/Application/CreateTicket.php` requesting the QR from Pey before the ticket is persisted (no ticket row if Pey fails) and enforcing data-model.md `Ticket.id`, data-model.md `Ticket.shop_id`, data-model.md `Ticket.business_day_id`, data-model.md `Ticket.cashier_id`, data-model.md `Ticket.total_centavos`, data-model.md `Ticket.idempotency_key`, data-model.md `Ticket.created_at`, data-model.md `Product.price_centavos`, data-model.md `Product.active`, data-model.md `Cashier.active`, and data-model.md `Cashier.name`, ignoring client prices and rejecting customer fields
- [X] T031 [P] [US1] Implement the Pey create-QR client in `backend/src/Infrastructure/Pey/PeyCoDiClient.php` and raw amount-token parsing in `backend/src/Infrastructure/Pey/AmountToken.php` per `contracts/pey-codi.md`
- [X] T032 [P] [US1] Verify Standard Webhooks signatures against the raw body in `backend/src/Infrastructure/Pey/StandardWebhookVerifier.php`
- [X] T033 [US1] Persist shop, ticket, and attempt rows in `backend/src/Infrastructure/Persistence/PostgresShopRepository.php` and `backend/src/Infrastructure/Persistence/PostgresTicketRepository.php`
- [X] T034 [US1] Expose `GET /api/shop`, `POST /api/tickets`, and `GET /api/tickets/{id}` in `backend/src/Infrastructure/Http/ShopAction.php` and `backend/src/Infrastructure/Http/TicketAction.php` per `contracts/counter-api.md`, without logging payer bank fields
- [X] T034a [US1] Expose `POST /webhooks/pey` in `backend/src/Infrastructure/Http/WebhookAction.php` per `contracts/pey-codi.md`, using T029 and T032, without logging payer bank fields. Return 200 only after the ticket update is committed, within the plan's 2-second budget. Depends on T029, T032, T033, and T034
- [X] T035 [P] [US1] Build the Spanish sell screen and basket in `frontend/src/pages/SellPage.tsx`, `frontend/src/components/Basket.tsx`, and routes in `frontend/src/App.tsx`
- [X] T036 [P] [US1] Render `qr_string` and the pay screen in `frontend/src/components/QrCode.tsx` and `frontend/src/pages/PayPage.tsx`
- [X] T037 [P] [US1] Subscribe to ticket row updates in `frontend/src/realtime/ticketChannel.ts` per `contracts/realtime.md`. Show the paid state from that row update, without polling, within the plan's 2-second budget after the commit
- [X] T038 [P] [US1] Call the counter API from `frontend/src/api/client.ts`

**Checkpoint**: User Story 1 is a complete sale without Close of day.

---

## Phase 4: User Story 2 - Owner closes the day (Priority: P2)

**Goal**: The owner previews collected versus missing, is warned about unpaid tickets, closes the open day, and sees the same snapshot on a later visit.

**Independent Test**: With a known set of confirmed, awaiting, and cancelled tickets, close the day and read totals that add up, without creating a new sale.

### Tests for User Story 2

- [X] T039 [P] [US2] Write a failing unit test that collected plus missing equals non-cancelled tickets, cancelled tickets and exceptions are excluded, cashier sums match the shop, and a cashier with only cancelled tickets is omitted, in `backend/tests/unit/CloseCalculatorTest.php`
- [X] T040 [P] [US2] Write a failing integration test that a repeated close id returns the same snapshot, does not close the next day, and a later ticket belongs to the new day, and that closing a day with 200 tickets keeps collected plus missing equal to the non-cancelled total (SC-006, SC-007), in `backend/tests/integration/CloseDayTest.php`
- [X] T041 [P] [US2] Write a failing test that the unpaid warning is visible before the close request is sent in `frontend/tests/ClosePage.test.tsx`

### Implementation for User Story 2

- [X] T042 [US2] Implement the match in `backend/src/Domain/DailyClose/CloseCalculator.php` for data-model.md `DailyClose.collected_count`, data-model.md `DailyClose.collected_centavos`, data-model.md `DailyClose.missing_count`, data-model.md `DailyClose.missing_centavos`, data-model.md `DailyClose.warning_count`, data-model.md `DailyClose.warning_centavos`, data-model.md `DailyCloseCashier.cashier_id`, data-model.md `DailyCloseCashier.cashier_name`, data-model.md `DailyCloseCashier.collected_count`, data-model.md `DailyCloseCashier.collected_centavos`, data-model.md `DailyCloseCashier.missing_count`, and data-model.md `DailyCloseCashier.missing_centavos`, omitting a cashier who has only cancelled tickets, per data-model.md Cashier breakdown
- [X] T043 [US2] Persist the snapshot and open the next day in one transaction in `backend/src/Infrastructure/Persistence/PostgresBusinessDayRepository.php` for data-model.md `DailyClose.id`, data-model.md `DailyClose.business_day_id`, data-model.md `DailyClose.closed_at`, data-model.md `DailyCloseCashier.daily_close_id`, data-model.md `BusinessDay.status`, and data-model.md `BusinessDay.closed_at`
- [X] T044 [US2] Implement preview and idempotent close in `backend/src/Application/PreviewBusinessDay.php` and `backend/src/Application/CloseBusinessDay.php`, including exception rows already stored for that day
- [X] T045 [US2] Expose `GET /api/business-day`, `POST /api/business-day/close`, `GET /api/business-days`, and `GET /api/business-days/{id}/close` in `backend/src/Infrastructure/Http/BusinessDayAction.php` per `contracts/counter-api.md`
- [X] T046 [US2] Build the Spanish close screen in `frontend/src/pages/ClosePage.tsx` and `frontend/src/components/CloseSummary.tsx`, add a "Cierres anteriores" list, and register `/cierre` in `frontend/src/App.tsx`

**Checkpoint**: User Stories 1 and 2 both work. Closing a day does not change a completed sale.

---

## Phase 5: User Story 3 - Cashier voids an unpaid ticket (Priority: P3)

**Goal**: The cashier cancels an unpaid ticket so it is not missing money, replaces an expired QR on the same ticket, and can ask the API to check Pey when the screen has not updated.

**Independent Test**: Create a ticket, cancel it before confirmation, and show that a later close excludes it from collected and from missing. Separately, replace an expired QR without a second ticket.

### Tests for User Story 3

- [X] T047 [P] [US3] Write a failing unit test that a confirmed ticket cannot be cancelled and a payment for a cancelled ticket is one exception in `backend/tests/unit/CancelTicketTest.php`
- [X] T048 [P] [US3] Write a failing integration test for cancel, a replacement QR on the same ticket, and refresh-payment applying a `PAID` fixture with a zero fee, a `PAID` fixture with a fee (`fee_or_tip`, not confirmed), and cancelling a ticket on a closed day (refused), in `backend/tests/integration/CancelAndReissueTest.php`

### Implementation for User Story 3

- [X] T049 [US3] Implement cancel in `backend/src/Application/CancelTicket.php` using data-model.md `Ticket.status` and data-model.md `Ticket.cancelled_at`, refusing a confirmed ticket and a ticket on a closed day
- [X] T050 [US3] Implement a new attempt on the same ticket in `backend/src/Application/IssuePaymentCode.php` using data-model.md `PaymentAttempt.amount_centavos` and data-model.md `PaymentAttempt.expires_at` without inserting a second ticket
- [X] T051 [US3] Implement refresh in `backend/src/Application/RefreshPayment.php` by reading Pey `GET /transaction/codi/qr/{id}` and applying data-model.md `PaymentNotice.reason` value `fee_or_tip` when a fee or tip is present
- [X] T052 [US3] Add `POST /api/tickets/{id}/cancel`, `POST /api/tickets/{id}/payment-code`, and `POST /api/tickets/{id}/refresh-payment` in `backend/src/Infrastructure/Http/TicketAction.php` per `contracts/counter-api.md`
- [X] T053 [US3] Add cancel, a new QR, and "Revisar pago" on `frontend/src/pages/PayPage.tsx`

**Checkpoint**: All three stories work on their own.

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Shared checks across the stories

- [ ] T054 [P] Run backend and frontend checks with no live Pey calls in `.github/workflows/ci.yml`
- [ ] T055 Align the command names in `specs/001-codi-ticket-payments/quickstart.md` with the scripts in `backend/composer.json` and `frontend/package.json`
- [ ] T056 Fail CI below 80% line coverage of `backend/src/Domain` in `.github/workflows/ci.yml` and `backend/composer.json`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies
- **Foundational (Phase 2)**: Depends on Setup. Blocks every user story
- **User Stories (Phase 3+)**: Depend on Foundational
  - US1 has no dependency on US2 or US3
  - US2 reads tickets and notices but is tested with fixtures, so it does not require the sell UI
  - US3 edits `TicketAction.php` and ticket transitions from US1, so it follows US1
- **Polish (Phase 6)**: After the stories you intend to ship

### User Story Dependencies

- **User Story 1 (P1)**: After Foundational. No other story required
- **User Story 2 (P2)**: After Foundational. Uses ticket rows and payment notices. Independently testable with database fixtures
- **User Story 3 (P3)**: After User Story 1, because cancel and reissue extend the ticket and `backend/src/Infrastructure/Http/TicketAction.php`

### Within Each User Story

- Tests are written and fail before implementation tasks in that phase
- Domain types before application services
- Application services before HTTP actions
- HTTP actions before treating the story as done
- Frontend tasks marked [P] touch different files and may proceed once the contract in `contracts/counter-api.md` is the agreed shape

### Parallel Opportunities

- T003, T004, and T005 can run together after T001
- T010 runs with T008; T011 through T014 run in numeric order (foreign keys); T008, T009, T017, T018, and T019 can run together with them
- T020 through T025 can run together
- T026, T027, T028, T029, T031, and T032 can run together
- T035, T036, T037, and T038 can run together
- T039, T040, and T041 can run together
- T047 and T048 can run together

---

## Parallel Example: User Story 1

```text
T020 Contract test in backend/tests/contract/PeyCreateQrRequestTest.php
T021 Unit test in backend/tests/unit/CreateTicketTest.php
T022 Webhook contract test in backend/tests/contract/PeyWebhookTest.php
T024 Basket test in frontend/tests/Basket.test.tsx
T025 Pay screen test in frontend/tests/PayPage.test.tsx

T026 Ticket transitions in backend/src/Domain/Ticket/Ticket.php
T027 Line math in backend/src/Domain/Ticket/TicketLine.php
T031 Pey client in backend/src/Infrastructure/Pey/PeyCoDiClient.php
T032 Signature verifier in backend/src/Infrastructure/Pey/StandardWebhookVerifier.php
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup
2. Complete Phase 2: Foundational
3. Complete Phase 3: User Story 1
4. Stop and run the User Story 1 tests plus the sell path in quickstart.md
5. Demo a confirmed CoDi ticket before building close of day

### Incremental Delivery

1. Setup + Foundational
2. User Story 1 → one confirmed sale (MVP)
3. User Story 2 → close of day match
4. User Story 3 → void and replacement QR
5. Polish → CI

### Parallel Team Strategy

After Foundational:

- Developer A: User Story 1
- Developer B: User Story 2 calculator, repository, and tests (T039, T040, T042, T043)
- User Story 3 starts only after User Story 1 has landed `TicketAction.php`

---

## Deliverables (incremental)

Each deliverable can be demonstrated on its own and leaves the system usable. Tasks keep their IDs and phases above; this section only groups them for release.

| # | Deliverable | Tasks | Demo | Exit criteria |
|---|---|---|---|---|
| D0 | Foundation | T001–T019 | Backend and frontend start, migrations run, seed loads cashiers and products | CI is green (PHPStan, lint, tests) on the empty feature |
| D1 | Sell and show the QR | T020, T021, T023, T024, T026, T027, T028, T030, T031, T033, T034, T035, T036, T038 | Cashier picks their name, builds a ticket, and sees a QR for the exact total. When Pey fails, no ticket is stored | Listed tests pass with Pey fixtures; one real QR created with a $0.01 product |
| D2 | Confirmed payment (MVP) | T022, T025, T029, T032, T034a, T037 | A $0.01 payment from a real bank app turns the pay screen to paid within 10 seconds; a repeated webhook counts once | `quickstart.md` sell path and optional live Pey check pass; `backend/src/Domain` line coverage is at least 80% |
| D3 | Close of day (US2) | T039–T046 | Owner sees collected and missing, gets the unpaid warning, closes the day, and reopens the same figures | Collected plus missing equals non-cancelled tickets, including a 200-ticket day |
| D4 | Cancel and reissue (US3) | T047–T053 | Cashier cancels an unpaid ticket, replaces an expired QR on the same ticket, and refreshes a payment by hand | A cancelled ticket is in neither collected nor missing |
| D5 | Hardening | T054–T056 | Spanish copy and error review, CI coverage gate active | CI fails below 80% line coverage of `backend/src/Domain` |

Rules:

- D2 is the MVP. Close of day has nothing to sum before it.
- D1 and D2 together are Phase 3 (US1). Split only at the checkpoint after T038;
- After D0, D3 backend work (T039, T040, T042, T043) can run in parallel with D1 and D2, because its tests use seeded tickets.
- D4 starts after D2 has landed `TicketAction.php`.
- Start the shop's CLABE registration in Pey's portal when D0 starts. It takes about 5 business days and D2's live check needs the shop's own key. Until then use the shared test account.
- During D2, confirm the webhook field names `codiQrId` and `bankAccountId` against the first real delivery.

---

## Notes

- [P] tasks use different files and do not depend on an incomplete task
- [US1], [US2], and [US3] map to spec.md priorities P1, P2, and P3
- Field rules live in data-model.md. Tasks cite `data-model.md` `Entity.field` instead of copying those rules
- Pey calls in automated tests stay on fixtures. Secrets stay in the host environment
- Commit after each task or a logical group
- Stop at any checkpoint and test that story alone
