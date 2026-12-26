# ARCHITECTURE.md

## Purpose

- Define how a purchase reported by a Client App, a Store Notification, or a reconciliation run becomes one consistent Purchase and one set of events.
- Define which component owns each decision and each stored record.

## Core Concepts

- Store Purchase Key: the Store and the identifier under which that Store tracks one purchase.
  - Apple one-time purchase: transaction identifier.
  - Apple subscription: original transaction identifier.
  - Google purchase: purchase token.
- Key Alias: a Store Purchase Key that a later one replaced. It resolves to the same Purchase.
- Snapshot: the state of one purchase as the Store reports it now, in Store-independent form. It holds the Store Purchase Key, the replaced key, environment, product ID, quantity, refunded quantity, status, purchase time, expiry time, auto-renew state, whether the Store reversed a refund, and the time at which the lookup started.
- Notification Record: a stored authentic Store Notification with its Store message identifier and a processing state of `received`, `applied`, `ignored`, or `failed`.
- Event Record: a stored event that has not yet been confirmed as handed to the Host Application, or has been.
- Reconciliation Mark: the start time of the last reconciliation run that ended without a failed check, kept per Store.

## System Flow

Every change follows one path:

```text
trigger -> Store Gateway -> Snapshot -> Purchase Ledger -> Event Record -> Event Publisher -> Host Application
```

- Triggers: purchase submission, Store Notification, reconciliation.
- A trigger states only which purchase to look at. The Snapshot states what is true.

## Components

### Product Catalog

- Responsibilities:
  - Resolve a Store and product ID to a Product Type.
- Inputs: Declared Products, a Store, a product ID.
- Outputs: a Product Type, or not declared.
- Ownership boundaries:
  - Owns the meaning of Declared Product.
  - Does not contact a Store.

### Store Gateway

- One implementation per Store: Apple Gateway, Google Gateway.
- Responsibilities:
  - Verify submitted purchase proof and Store Notification authenticity.
  - Verify that a purchase belongs to the configured application.
  - Extract the Store message identifier and the Store Purchase Key from a Store Notification.
  - Look up a purchase and return a Snapshot.
  - Perform Finish at the Store.
  - Return refunds and past Store Notifications for a period.
  - Provide the refund request page of the Store.
- Inputs: purchase proof, raw Store Notification, Store Purchase Key, Product Type, period.
- Outputs: Snapshot, verified notification, refund list, Finish result, or one failure of: not authentic, malformed, not confirmed, wrong application, multiple products, unavailable, not configured.
- Ownership boundaries:
  - Owns all Store-specific formats and state translation.
  - Does not read or write stored records.
  - Does not emit events.

### Purchase Submission

- Responsibilities:
  - Turn one submission by one Customer into a Purchase.
  - Translate failures into the error conditions of the product.
- Inputs: Customer, Store, purchase proof.
- Outputs: the Purchase and whether it is new, or an error condition.
- Ownership boundaries:
  - Serves the Client App interface and the Developer submit operation with the same behavior.
  - Does not decide ownership conflicts. Purchase Ledger does.

### Notification Inbox

- Responsibilities:
  - Reject Store Notifications that are not authentic or are malformed.
  - Store each authentic Store Notification once as a Notification Record.
  - Hand each new Notification Record to Notification Processor.
- Inputs: raw Store Notification from a Store or from Reconciler.
- Outputs: accepted, already known, or rejected.
- Ownership boundaries:
  - Owns Notification Records and their deduplication.
  - Does not look up purchases.

### Notification Processor

- Responsibilities:
  - Obtain a Snapshot for the purchase named by a Notification Record and pass it to Purchase Ledger.
  - Set the Notification Record to `ignored` for test messages, products that are not declared, and messages that name no purchase.
  - Retry when the Store is unavailable.
- Inputs: Notification Record.
- Outputs: updated Notification Record, Snapshot passed to Purchase Ledger.
- Ownership boundaries:
  - Runs separately from the response to the Store.
  - Does not derive Purchase fields from the notification content, except that a refund or a reversed refund occurred.

### Purchase Ledger

- Responsibilities:
  - Find or create the Purchase for a Store Purchase Key or Key Alias.
  - Assign the Customer.
  - Compare the Snapshot with the stored Purchase, store the difference, and determine the resulting events.
  - Store Event Records together with the change that caused them.
- Inputs: Snapshot, Product Type, optional Customer.
- Outputs: the Purchase, whether it is new, or an ownership conflict.
- Ownership boundaries:
  - Is the only writer of Purchases, Key Aliases, and new Event Records.
  - Is the only component that decides which events occur.
  - Does not contact a Store.

### Event Publisher

- Responsibilities:
  - Hand stored Event Records to the Host Application after the change is stored.
  - Mark each Event Record as handed over.
  - Retry Event Records that were not handed over, in its own background work and when Reconciler asks.
- Inputs: Event Records.
- Outputs: events with the content defined in PRODUCT_SPEC.md.
- Ownership boundaries:
  - Does not decide which events occur.
  - Does not own what listeners do.

### Purchase Finisher

- Responsibilities:
  - Check that the Purchase is Entitled and not yet finished.
  - Perform Finish through Store Gateway.
  - Pass the confirmed result to Purchase Ledger.
- Inputs: Purchase.
- Outputs: success or an error condition.
- Ownership boundaries:
  - Runs only when the Developer calls the Finish operation.

### Reconciler

- Responsibilities:
  - Select the Purchases to check and pass their Snapshots to Purchase Ledger.
  - Read Google refunds for the period and pass Snapshots of affected recorded Purchases to Purchase Ledger.
  - Read past Apple Store Notifications for the period and pass them to Notification Inbox.
  - Count checked, changed, and failed Purchases per Store.
  - Ask Event Publisher to hand over the Event Records that are still waiting.
  - Update the Reconciliation Mark.
- Inputs: Reconciliation Mark, recorded Purchases.
- Outputs: counts per Store, overall success or failure.
- Ownership boundaries:
  - Owns the Reconciliation Mark.
  - Does not write Purchases.

### Purchase Reader

- Responsibilities:
  - Return the Purchases of a Customer.
  - Provide the refund link of a Purchase.
- Inputs: Customer or Purchase.
- Outputs: Purchases, refund link or null.
- Ownership boundaries:
  - Read-only.

## Component Responsibilities

| Decision or record | Owner |
|---|---|
| Is the product declared | Product Catalog |
| Is the message or proof authentic | Store Gateway |
| What is the Store's current state | Store Gateway |
| Has this Store Notification been received | Notification Inbox |
| Which Purchase is this | Purchase Ledger |
| Who is the Customer | Purchase Ledger |
| What changed and which events result | Purchase Ledger |
| Has the event been handed over | Event Publisher |
| When is Finish performed | Developer, through Purchase Finisher |
| Which period to reconcile | Reconciler |

## Responsibility Boundaries

- Store Gateway knows the Stores and nothing about stored records.
- Purchase Ledger knows stored records and nothing about Store formats.
- Purchase Submission, Notification Processor, and Reconciler connect Store Gateway to Purchase Ledger and contain no change-detection logic.
- The Host Application owns authentication of the Customer, delivery, withdrawal, and the schedule of reconciliation.

## Data Flow

### Purchase submission

1. Purchase Submission receives the Customer, Store, and proof.
2. Store Gateway verifies the proof and identifies the product and Store Purchase Key.
3. Product Catalog resolves the Product Type.
4. Store Gateway returns a Snapshot.
5. Purchase Ledger applies the Snapshot with the Customer.
6. The Purchase is returned.
7. Event Publisher hands over the Event Records.

### Store Notification

1. Notification Inbox receives the raw message.
2. Store Gateway verifies authenticity, then parses the message.
3. Notification Inbox stores the Notification Record and accepts the message.
4. Notification Processor obtains the Snapshot through Store Gateway.
5. Product Catalog resolves the Product Type.
6. Purchase Ledger applies the Snapshot without a Customer.
7. Notification Processor sets the Notification Record to `applied`.
8. Event Publisher hands over the Event Records.

### Snapshot application

1. Take exclusive access to the Purchase that the Store Purchase Key, its Key Alias, or the replaced key resolves to.
2. Create the Purchase when none exists.
3. Reject the submission when the Purchase has a different Customer.
4. Ignore a Snapshot obtained through a Key Alias when its key is no longer the current key.
5. When the Snapshot names a replaced key, make its key current and keep the replaced key as a Key Alias.
6. Compare the stored fields with the Snapshot, subject to AR-001.
7. Store the new fields.
8. Store Event Records when the Purchase has a Customer.
9. Release exclusive access.

### Finish

1. Purchase Finisher checks the Purchase.
2. Store Gateway performs Finish. Apple Gateway succeeds without contacting the Store.
3. Purchase Ledger sets the Purchase to finished.

### Reconciliation

1. Reconciler takes exclusive access so that one run is active at a time.
2. Reconciler records the start time of the run.
3. Reconciler checks the selected Purchases of each Store.
4. Reconciler applies Google refunds and past Apple Store Notifications for the period.
5. Reconciler waits for the results of the notifications it passed on and counts them.
6. Reconciler sets the Reconciliation Mark to the start time when no check of that Store failed.
7. Event Publisher hands over the Event Records that are still waiting.

## Architectural Rules

- AR-001: Purchase Ledger MUST NOT apply the state in a Snapshot whose lookup started before the lookup of the last Snapshot applied to the same Purchase. It MUST still assign the Customer of the submission.
- AR-002: Purchase Ledger MUST store a Purchase change and its Event Records atomically.
- AR-003: Event Publisher MUST hand over an event only after its change is stored.
- AR-004: Event Publisher MUST hand over the Event Records of one Purchase in the order they were stored.
- AR-005: Notification Inbox MUST store the Notification Record before the Store receives a success response.
- AR-006: Notification Inbox MUST verify authenticity before parsing any other content.
- AR-007: Notification Processor MUST be safe to run more than once for the same Notification Record.
- AR-008: Reconciler MUST process a Notification Record in state `failed` again when the Store's history contains it.
- AR-009: When one Snapshot causes several events, Purchase Ledger MUST order them: product change, refund or reversal, status change, renewal, auto-renew change.
- AR-010: Elapsed time alone MUST NOT change a Purchase. Only a Snapshot changes `status`.
- AR-011: Google Gateway MUST combine the purchase lookup with the refund list to determine refunded quantity.
- AR-012: Absence of a refund from a Store's refund list MUST NOT reverse a stored refund.
- AR-013: Apple Gateway MUST look up a purchase in the environment in which it was made.
- AR-014: Store credentials MUST be checked when a Store is used, not when the Host Application starts.

## Failure Boundaries

- Store unavailable during submission: nothing is stored and the Client App receives the error.
- Store unavailable during notification processing: the Notification Record stays stored and is retried.
- Retries exhausted: the Notification Record becomes `failed`, and reconciliation is the recovery path.
- Storage failure while a Store Notification is received: the Store receives a failure response and resends.
- Storage failure while a Snapshot is applied: neither the Purchase nor Event Records change.
- Finish succeeds at the Store and storing the result fails: the operation fails, and calling it again completes it.
- A listener of the Host Application fails: the Purchase stays changed.
- One check fails during reconciliation: the other checks continue and the Reconciliation Mark of that Store stays unchanged.
- One Store fails: the other Store is unaffected.

## Non-Goals

- A general plugin mechanism for additional Stores.
- Rebuilding Purchases from a history of events.
- A separate service or process other than the background work and command of the Host Application.
- Keeping a balance of consumable products.

## Architectural Invariants

- INV-001: One Store Purchase Key or Key Alias resolves to at most one Purchase.
- INV-002: A Purchase has at most one Customer, and an assigned Customer never changes.
- INV-003: No Purchase is created or changed without data verified by Store Gateway.
- INV-004: No Event Record exists for an Unclaimed Purchase.
- INV-005: One Store message identifier has at most one Notification Record per Store.
- INV-006: Every stored change of a Purchase with a Customer has its matching Event Records.
- INV-007: A Purchase is never deleted by the product.
- INV-008: Finish reaches a Store only through Purchase Finisher.

## Resolved Decisions

- RD-001 Conflicting or reordered notifications.
  - Ambiguous: how out-of-order messages lead to the current state.
  - Decision: messages only trigger a lookup, and the Snapshot decides.
  - Why: FR-020 requires independence from order.
- RD-002 Event handover after a crash.
  - Ambiguous: whether an event is lost or repeated when the process stops during handover.
  - Decision: the change produces its event once, and handover is repeated until confirmed. A crash between handover and confirmation repeats the event.
  - Why: a lost event leaves a paid product undelivered. A repeated event is detectable by Purchase `id`.
- RD-003 Refund of a subscription.
  - Ambiguous: which refund makes a subscription `refunded`.
  - Decision: only a refund of the current subscription period changes the Purchase.
  - Why: a refund of an earlier period does not affect current access.
- RD-004 Canceled or refunded at Google.
  - Ambiguous: a Google one-time purchase reported as canceled was either never paid or refunded.
  - Decision: it is `refunded` when payment completed earlier and `canceled` otherwise.
  - Why: PRODUCT_SPEC.md defines `canceled` as before payment completed.
- RD-005 Refunded or revoked at Apple.
  - Ambiguous: Apple reports both as a revocation.
  - Decision: it is `revoked` when access came from family sharing and `refunded` otherwise.
  - Why: only a family member loses access without having paid.
- RD-006 Claiming an Unclaimed Purchase that is not Entitled.
  - Ambiguous: which event is emitted.
  - Decision: none. Later changes emit their events.
  - Why: FR-011 defines an event only for an Entitled Purchase.
- RD-007 Free trial.
  - Ambiguous: whether a trial without payment completes a purchase.
  - Decision: a trial that the Store reports as active is `active` and emits EL-011.
  - Why: the Store grants access.
- RD-008 Purchases never recorded.
  - Ambiguous: whether reconciliation creates Purchases.
  - Decision: past Apple Store Notifications create Unclaimed Purchases as in FR-021. Google purchases without a record are not discovered.
  - Why: Google offers no list of purchases.
