# Implementation Plan: Coffee Shop CoDi Tickets and Daily Close

**Branch**: `001-codi-ticket-payments` | **Date**: 2026-11-23 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `/specs/001-codi-ticket-payments/spec.md`

## Summary

Cashiers at one coffee shop build a ticket from a seeded catalog and collect
the exact total with a CoDi QR. The owner closes the day and reads collected
versus missing from confirmed payments. There is no login.

PHP 8.4 is the only writer and the only caller of Pey. PostgreSQL on
Supabase stores money as centavos and freezes each close. The React counter
renders the QR and hears payment updates through Supabase Realtime.

## Technical Context

**Language/Version**: PHP 8.4 (API) and TypeScript 5 with React 19 (counter)

**Primary Dependencies**: Slim 4, PDO, Supabase Realtime via `supabase-js`,
Pey REST API at `https://api.pey.mx`

**Storage**: PostgreSQL on Supabase. Integer centavos. Row level security on
every table.

**Testing**: PHPUnit for domain, Postgres, and Pey fixtures. Vitest and
React Testing Library for the counter. PHPStan maximum, PHP CS Fixer,
TypeScript strict, ESLint. CI fails when line coverage of
`backend/src/Domain` is below 100%.

**Target Platform**: A counter browser on a shared shop device, plus a PHP
API with a public HTTPS webhook Pey can reach.

**Project Type**: Web application (PHP API and React counter)

**Performance Goals**: After a valid webhook arrives, commit the ticket
within 2 seconds and show the paid state on the open pay screen within 2
more seconds. Close of day for 200 tickets returns as fast as a single
indexed read. A cashier can reach the QR inside the one-minute trial in the
spec.

**Constraints**: No login. No customer name, phone, or bank account stored.
No binary floats for money. No fee added to the ticket. No live Pey calls in
automated tests. Spanish cashier-facing errors with a next step. Webhook
signatures required. One shop.

**Scale/Scope**: One shop, one shared counter, at least 200 tickets on an
open day, three screens (sell, pay, close).

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

### Before research

| Gate | Result | Evidence |
| --- | --- | --- |
| I. Code quality | Pass | Domain names are ticket, charge, confirmation, and close. PHPStan, CS Fixer, ESLint, and strict TypeScript fail the build on warnings. |
| II. Test-first | Pass | Behavior is specified as failing PHPUnit and Vitest cases before production code. Tests assert stored totals, status, and Pey calls, not private helpers. |
| III. Risk-based testing | Pass | Charge creation, confirmation, failure, duplicate submission, amount mismatch, and close math are required cases. Pey is fixture-tested at the boundary. Postgres is integration-tested. The clock is injected. |
| IV. Maintainable structure | Pass | Domain code does not import Pey, HTTP, or PDO. The Pey port exists so the domain stays free of provider JSON and tests avoid the network. React cannot call Pey. No second framework behind Slim. |
| V. Sustainable change | Pass | Contracts in `contracts/` are the versioned surface. Schema changes ship as SQL migrations. A behavior change updates the fixture that describes it. |
| Quality standards | Pass | CI runs format, lint, and tests. Money is centavos. Idempotency and illegal transitions are explicit tests. Secrets stay in the host environment. User-facing errors are Spanish next steps. |

No gate failed. Research proceeded to remove the open technical choices.

### After design

| Gate | Result | Evidence |
| --- | --- | --- |
| I–V and quality standards | Pass | [research.md](research.md), [data-model.md](data-model.md), and `contracts/` keep Pey JSON, payer CLABE, and SQL out of the domain. The ticket status set is closed. Confirmation is once per Pey transaction. The close is a snapshot. |
| Realtime read model | Pass | The browser subscribes to ticket updates. It does not write. Payment notices are not in the realtime publication. |
| Unresolved clarifications | Pass | Technical Context has no open items. Pey's lack of a sandbox is resolved by fixtures plus an optional manual $0.01 check. |

## Project Structure

### Documentation (this feature)

```text
specs/001-codi-ticket-payments/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   ├── counter-api.md
│   ├── pey-codi.md
│   └── realtime.md
└── tasks.md              # /speckit-tasks, not created here
```

### Source Code (repository root)

```text
backend/
├── public/
│   └── index.php
├── src/
│   ├── Domain/
│   │   ├── Money/
│   │   ├── Ticket/
│   │   ├── Confirmation/
│   │   └── DailyClose/
│   ├── Application/
│   └── Infrastructure/
│       ├── Http/
│       ├── Persistence/
│       └── Pey/
├── db/
│   ├── migrations/
│   └── seed.sql
└── tests/
    ├── unit/
    ├── integration/
    └── contract/

frontend/
├── src/
│   ├── pages/
│   ├── components/
│   └── realtime/
└── tests/
```

**Structure Decision**: Web application split into `backend/` and
`frontend/`. PHP owns the use cases. `Domain/` has no Pey, PDO, or HTTP
types. `Infrastructure/Pey/` is the only place that speaks Pey JSON.
`Infrastructure/Persistence/` is the only place that speaks SQL. The React
app is the Spanish counter: a basket, a QR screen, and close of day.

## Complexity Tracking

No constitution violations require justification. The Pey boundary and the
injected clock are the smallest seams that keep provider payloads and wall
time out of the domain and out of deterministic tests.
