# Feature Specification: Coffee Shop CoDi Tickets and Daily Close

**Feature Branch**: `001-codi-ticket-payments`

**Created**: 2026-11-23

**Status**: Draft

**Input**: User description: "Develop yasta, a cashless payment application for micro, small and medium coffee shops where predefined users/cashiers create tickets for products purchased by customers. The application creates a QR code via CODI(Mexican cashless platform with zero charges). The application also offers coffee shop owners the feature "Close of day" that matches the money collected or missing from based on the cashless payments confirmed. No login for this first phase."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Cashier sells with a CoDi ticket (Priority: P1)

A cashier at the counter chooses their name from the shop's predefined list, builds a ticket from the products the customer is buying, and shows a CoDi QR for that exact total. The customer pays in their own bank app. The cashier sees the ticket confirmed and hands over the order. The shop and the customer pay no fee on top of the ticket.

**Why this priority**: Taking payment for a real order is the reason the shop uses Yasta. Close of day has nothing to match until tickets exist and payments are confirmed.

**Independent Test**: A cashier can complete one sale — select their name, add products, present a QR for the exact total, and see that sale become confirmed — without using Close of day.

**Acceptance Scenarios**:

1. **Given** the shop has predefined cashiers and products, **When** a cashier selects their name and adds one or more products with a quantity of at least 1, **Then** the ticket shows each line, the line totals, and a ticket total in Mexican pesos exact to the centavo.
2. **Given** a ticket with a total greater than zero, **When** the cashier asks the customer to pay, **Then** the customer is shown a CoDi QR for that exact total, with no fee added for the shop or the customer, and the ticket is awaiting payment.
3. **Given** a ticket awaiting payment, **When** CoDi confirms that the customer paid that ticket, **Then** the cashier sees the ticket as confirmed and the amount is counted once as money collected.
4. **Given** a ticket that is already confirmed, **When** a second confirmation arrives for the same ticket, **Then** the ticket stays confirmed once and the collected amount does not increase again.
5. **Given** a ticket with no products or a total of zero, **When** the cashier tries to request payment, **Then** no QR is created and the cashier is told to add products first.
6. **Given** a QR already shown for a ticket, **When** the cashier needs to change products or quantities, **Then** the shown total stays locked until the cashier cancels that unpaid ticket and starts a new one.
7. **Given** a basket the cashier is ready to charge, **When** CoDi cannot provide a QR, **Then** no ticket is stored, nothing is added to missing money, and the cashier is told to try again.
8. **Given** a ticket awaiting payment, **When** CoDi cannot confirm that payment, **Then** the ticket stays awaiting payment, is not marked confirmed, and the cashier is told what to do next in plain language.
9. **Given** a customer is at the counter to pay, **When** the cashier creates the ticket and presents the QR, **Then** Yasta does not ask for the customer's name, phone number, or bank details.

---

### User Story 2 - Owner closes the day (Priority: P2)

At the end of service, the owner opens Close of day on the shop device. The close shows how much CoDi actually confirmed and how much is still missing because tickets were never confirmed. Every ticket of that day is accounted for, so the owner can trust the match without a separate spreadsheet.

**Why this priority**: The shop adopts cashless collection only if the owner can see, the same day, what was received and what was not. It is the second journey because it depends on tickets from Story 1, and it can be demonstrated with tickets that already exist.

**Independent Test**: With a known set of tickets for one open day (some confirmed, some still unpaid, some cancelled), the owner can close that day and read collected and missing totals that add up, without creating a new sale.

**Acceptance Scenarios**:

1. **Given** an open day with confirmed tickets and tickets still awaiting payment, **When** the owner runs Close of day, **Then** collected equals the sum of confirmed ticket totals, missing equals the sum of tickets that are neither confirmed nor cancelled, and collected plus missing equals the sum of every non-cancelled ticket, to the centavo.
2. **Given** the same day, **When** the owner views the close, **Then** they also see how many tickets make up collected and how many make up missing, for the shop and for each cashier who has at least one ticket that is not cancelled.
3. **Given** one or more tickets still awaiting payment, **When** the owner starts Close of day, **Then** they are warned how many tickets are still unpaid and how much is missing, and they can still complete the close.
4. **Given** a day that has already been closed, **When** the owner opens Close of day again, **Then** they see the same collected and missing figures, and those figures do not change.
5. **Given** a day with no tickets, **When** the owner closes it, **Then** collected and missing are both zero and the day is closed.
6. **Given** a day that has been closed, **When** a cashier creates a new ticket, **Then** that ticket belongs to the next open day and does not change the closed day's totals.
7. **Given** a payment confirmation that refers to a cancelled ticket or to a ticket the shop does not have, **When** the owner views the close, **Then** that confirmation appears once on an exception list, is not included in collected or missing, and does not change the ticket match. A repeat of the same confirmation does not add a second exception.

---

### User Story 3 - Cashier voids an unpaid ticket (Priority: P3)

The cashier made the wrong ticket, or the customer walked away before paying. The cashier cancels the unpaid ticket so the owner does not see that amount as missing money at close.

**Why this priority**: Without a void, abandoned and mistaken tickets look like lost sales. The shop can still sell (Story 1) and close (Story 2) before this exists, but the close is misleading if bad tickets stay open.

**Independent Test**: Create a ticket, present or do not present a QR, cancel it before confirmation, and show that a later close excludes it from both collected and missing.

**Acceptance Scenarios**:

1. **Given** a ticket that is not yet confirmed, **When** the cashier cancels it, **Then** the ticket is cancelled, no longer accepts payment as a normal sale, and is excluded from collected and from missing.
2. **Given** a confirmed ticket, **When** the cashier tries to cancel it, **Then** the ticket stays confirmed and the collected amount is unchanged.
3. **Given** a ticket awaiting payment whose QR has expired, **When** the cashier presents payment again, **Then** the same ticket gets a new QR for the same total and no second ticket is created.

---

### Edge Cases

- The cashier list is empty, or the product list is empty: a sale cannot start, and the cashier is told the shop is not ready.
- The cashier adds the same product again: the quantity on that line increases rather than creating a second line.
- Quantity is not a whole number, or is less than 1: the line is rejected.
- The customer never pays: the ticket stays awaiting payment and counts as missing if the day is closed.
- The customer pays after the cashier cancelled the ticket: the confirmation is an exception on Close of day, shown once, and the cancelled ticket is not turned back into a normal sale.
- Close of day is started while a QR is still on screen: that ticket counts as missing, and the warning in Story 2 is shown.
- Two sales in a row on the same device: each ticket keeps the cashier name selected for that ticket.
- A confirmation arrives for a ticket that is already confirmed: collected money increases only once.
- CoDi cannot issue the QR: no ticket is stored, and the cashier can retry the same basket.
- CoDi cannot confirm an existing ticket, or the cashier retries it: that same ticket stays unconfirmed, and a retry does not create a second ticket.
- A closed day is viewed after new sales have started: the closed figures stay as they were at close.
- The customer pays a ticket that was still awaiting payment when its day was closed: the ticket stays missing on the closed day and its figures do not change. The payment appears once on the exception list of the open day, so the owner can see the money arrived.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The system MUST let a cashier choose their name from the shop's predefined cashier list without a password, account, or login.
- **FR-002**: The system MUST let the cashier build a ticket only from the shop's predefined products, each with a whole-number quantity of at least 1.
- **FR-003**: The system MUST show each line total and the ticket total in Mexican pesos, exact to the centavo, using the product price at the time the line was added.
- **FR-004**: The system MUST refuse to request payment when the ticket has no lines or the total is zero.
- **FR-005**: The system MUST present a CoDi QR for the exact ticket total. The amount the customer pays and the amount the shop collects MUST be that total, with no fee added by Yasta or by CoDi.
- **FR-006**: The system MUST lock the ticket total once the QR is presented. A change to products or quantities MUST require cancelling the unpaid ticket and creating a new one.
- **FR-007**: The system MUST keep the ticket awaiting payment until CoDi confirms it or the cashier cancels it. An expired QR MUST leave the same ticket awaiting payment so the cashier can present a new QR for the same total.
- **FR-008**: The system MUST mark a ticket confirmed only when CoDi reports that payment for that ticket succeeded, and MUST show that confirmed result to the cashier.
- **FR-009**: The system MUST count a confirmed ticket once. A repeated confirmation for the same ticket MUST NOT increase collected money again.
- **FR-010**: The system MUST keep any ticket that is not confirmed out of collected money.
- **FR-011**: The system MUST let the cashier cancel a ticket that is not confirmed, and MUST exclude cancelled tickets from both collected and missing totals.
- **FR-012**: The system MUST NOT cancel a confirmed ticket in this phase.
- **FR-013**: The system MUST offer Close of day on the shop device without login.
- **FR-014**: Close of day MUST show, for the open business day, collected (count and sum of confirmed tickets) and missing (count and sum of tickets that are neither confirmed nor cancelled), for the shop and for each cashier who has at least one ticket that is not cancelled.
- **FR-015**: Close of day MUST show that collected plus missing equals the sum of all non-cancelled tickets for that day, exact to the centavo.
- **FR-016**: The system MUST warn the owner, before the close is completed, when any ticket is still awaiting payment, including the count and the missing amount, and MUST still allow the close.
- **FR-017**: The system MUST store the closed day's collected and missing figures, MUST let the owner list previous closed days and open any of them, and MUST show those same figures if Close of day is opened again. Later sales MUST belong to the next open day.
- **FR-018**: The system MUST list, once each, any confirmation that arrives for a cancelled ticket, for a ticket whose business day is already closed, or for a ticket the shop cannot match, MUST show that list on the close for the day it arrived, and MUST NOT include those amounts in collected or missing.
- **FR-019**: When payment cannot be started or confirmation fails, the system MUST tell the cashier what to do next in plain language and MUST NOT show internal error details.
- **FR-020**: The system MUST NOT ask for or store the customer's name, phone number, or bank account. The customer pays only in their own bank app.
- **FR-021**: Each ticket MUST record the cashier selected when the ticket was created, the products and quantities, the total, and whether it is awaiting payment, confirmed, or cancelled.

### Key Entities *(include if feature involves data)*

- **Shop**: The single coffee shop using this installation. Has a display name that the customer can recognize as the recipient of the payment, a predefined cashier list, and a predefined product list.
- **Cashier**: A predefined person who works the counter. Identified by name only. No password. A cashier is recorded on each ticket they create.
- **Product**: A predefined item the shop sells, with a name and a price in Mexican pesos exact to the centavo.
- **Ticket**: One customer order. Belongs to one business day and one cashier. Contains lines of product and quantity. Has one total and one outcome: awaiting payment, confirmed, or cancelled.
- **Payment notice** (formerly "payment confirmation"): The notice from CoDi that a specific ticket was paid, for the ticket total, with no fee. The shop stores the first confirmation as one payment notice and counts it once. A repeat delivery of the same payment (same delivery or same CoDi transaction) is recognized, not stored again, and does not change collected money.
- **Business day**: The open period of sales that Close of day settles. It starts after the previous close (or when the shop first sells) and ends when Close of day is completed. It is not cut off at midnight.
- **Daily close**: The saved match for one business day: collected, missing, per-cashier totals, unpaid warning, and any unmatched confirmations.
- **Exception** (formerly "unmatched confirmation"): A payment notice that does not belong to an awaiting ticket (cancelled ticket, ticket of an already closed day, or no matching ticket). Shown once on the close of the day it arrived; it does not rewrite ticket history.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: In a trial at the counter, at least 90% of cashiers who have never used Yasta complete a ticket of up to four products and present the CoDi QR in under 1 minute.
- **SC-002**: For every confirmed sale, the cashier sees the ticket as paid within 10 seconds of the customer approving the payment in their bank app.
- **SC-003**: In 100% of confirmed sales, the amount collected equals the ticket total the cashier showed the customer, to the centavo, with no fee added.
- **SC-004**: In 100% of repeated confirmations for a ticket that is already paid, the collected total does not change, as required by FR-009.
- **SC-005**: An owner can finish Close of day and read collected versus missing in under 2 minutes.
- **SC-006**: For 100% of closed days, collected plus missing equals the sum of all non-cancelled tickets, to the centavo.
- **SC-007**: A shop can record at least 200 tickets in one open day and still produce a close that satisfies SC-006.
- **SC-008**: In a review of closed days, the owner can explain every non-cancelled ticket as either collected or missing without using a tool outside Yasta.

## Assumptions

- Terminology: a *payment notice* is any confirmation received from CoDi. A notice that cannot be applied is an *exception* and is listed once on the *exception list*.

- This phase serves one coffee shop on a shared counter device. Several shops in the same Yasta setup, and switching shops, are out of scope.
- Cashiers and products are prepared for the shop before daily selling. Creating, editing, or removing cashiers and products during a sale is out of scope. Prices on a ticket stay as they were when the line was added.
- "No login" means no passwords, no accounts, and no role check. Anyone at the device can sell and can run Close of day. Restricting Close of day to the owner waits for a later phase that adds sign-in.
- Because there is no login, anyone who has the counter's connection details can read the same live ticket feed as the shop device. That feed shows the catalog, cashier names, ticket totals, and ticket status. It does not include a customer's name, phone, or bank account. Payment notices are not on that feed. Restricting it to signed-in staff waits for a later phase.
- The owner is the person responsible for the shop's money. In this phase they are not a separate account; they use the same device.
- The customer never uses Yasta. They pay by scanning the CoDi QR in their bank app. CoDi is Banxico's Cobro Digital service, and this phase relies on CoDi to confirm that the payment succeeded.
- The business day ends only when someone completes Close of day, not at midnight. If the shop never closes the day, tickets remain on the open day.
- Money is Mexican pesos only, exact to the centavo.
- One ticket has one CoDi payment for the full total. Cash, cards outside CoDi, tips, discounts, partial payments, split tickets, and refunds are out of scope.
- A cancelled ticket is a mistake or an abandoned sale, not a refund. Confirmed tickets cannot be reversed here.
- The counter experience is in Spanish.
- The device has a connection to the internet when presenting a QR and when receiving confirmation. If it does not, the sale cannot be marked paid.
- Closed days remain available to review for at least 90 days. Keeping them is a storage rule; no task deletes a closed day in this phase.
- CoDi is reached through Pey, the payment provider, which is an implementation choice under the CoDi requirement. Pey has no test environment and sends no expired or rejected events, so Yasta decides on its own when a QR has expired.
- Before the shop sells for real, the owner registers the shop's CLABE with Pey and uses the shop's own Pey key. Registration is done in Pey's portal, outside Yasta, and can take about 5 business days. Until then, payments go to Pey's shared test account and are not returned.
- A CoDi QR can be paid more than once until it expires. Only the first payment confirms the ticket; any later payment appears once on the exception list.
- A confirmation that is signed and valid still counts if it arrives after the QR's expiry time, as long as the ticket is awaiting payment and its day is open.
- A ticket on a closed day cannot be cancelled. The closed figures never change.
- Payment confirmations are accepted only when they are authenticated as coming from the payment provider. Unauthenticated ones are rejected and stored nowhere.
- Yasta does not charge the shop or the customer. The amount confirmed by CoDi is the amount collected.
