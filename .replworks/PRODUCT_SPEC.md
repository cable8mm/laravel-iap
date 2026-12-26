# PRODUCT_SPEC.md

## Purpose

- The product is a package installed into a Laravel application, referred to as the Host Application.
- The product verifies, records, and tracks in-app purchases made through the Apple App Store and Google Play.
- The product covers one-time products and subscriptions.
- The product reports every purchase change to the Host Application through one set of events shared by both stores.

## Problem

- Apple and Google report purchases, refunds, and subscription changes in different formats.
- A Host Application without the product implements verification, recording, notification handling, and refund detection once per store.

## Product Goals

- The Developer handles purchases from both stores with one set of events.
- The Developer reads the current status of any recorded Purchase.
- The Developer learns of refunds that happen in either store.
- The Customer submits a purchase from the Client App and receives its verified status.
- The Customer receives a link to the refund request page of the Store that sold the Purchase.
- The Operator recovers purchase changes that were missed because a Store Notification did not arrive.

## Users

- Developer: installs and configures the product in the Host Application and writes event listeners.
- Operator: runs the product's command.
- Customer: an authenticated user of the Host Application who buys products through the Client App.
- Client App: the iOS or Android application that sends requests to the product on behalf of the Customer.

## Inputs

### Terms

- Store: one of `apple`, `google`.
- Product Type: one of `consumable`, `non_consumable`, `subscription`.
- Declared Product: a Store product ID that the Developer has registered with a Store and a Product Type.
- Purchase: the product's record of one one-time purchase or one subscription.
- Entitled: the property of a Purchase that is true when the Customer is to have access to what was bought.
- Finish: the act of telling the Store that the Host Application has delivered the Purchase.
- Store Notification: a message sent by a Store to the product about a purchase change.
- Unclaimed Purchase: a Purchase that has no Customer.

### Developer inputs

- Declared Products.
- Apple credentials and Apple application identifier.
- Google credentials and Google application identifier.
- The expected sender identity and the expected audience of Google Store Notifications.

### Client App inputs

- Store.
- For `google`: product ID and purchase token.
- For `apple`: signed transaction issued by the App Store to the Client App.

### Store inputs

- Apple Store Notifications.
- Google Store Notifications.

## Outputs

- Purchase records.
- Events delivered to the Host Application.
- Responses to Client App requests.
- Responses to Store Notifications.
- Command output and command exit code.

### Purchase fields

- `id`: identifier assigned by the product.
- `store`: Store.
- `environment`: one of `production`, `sandbox`.
- `product_id`: Store product ID.
- `product_type`: Product Type.
- `status`: one of `pending`, `active`, `grace_period`, `on_hold`, `paused`, `expired`, `canceled`, `refunded`, `revoked`.
- `entitled`: true when `status` is `active` or `grace_period`; false for every other `status`.
- `quantity`: number of units bought.
- `refunded_quantity`: number of units refunded.
- `finished`: true after Finish succeeds.
- `purchased_at`: time of purchase.
- `expires_at`: end of the current subscription period; null when `product_type` is not `subscription`.
- `auto_renews`: true when the subscription is set to renew; null when `product_type` is not `subscription`.
- `refund_url`: link to the Store's refund request page, or null as defined in FR-031.

### Status meanings

- `pending`: the Customer started the purchase and payment has not completed.
- `active`: payment completed and access is current.
- `grace_period`: subscription renewal payment failed and the Store keeps access open.
- `on_hold`: subscription renewal payment failed and the Store has suspended access while it retries payment.
- `paused`: the Customer paused the subscription.
- `expired`: the subscription ended.
- `canceled`: the purchase was canceled before payment completed.
- `refunded`: the Store refunded all units.
- `revoked`: the Store withdrew access without a refund to the Customer.

## Constraints

- The product MUST run inside a Laravel application.
- Purchase records MUST be kept across restarts of the Host Application.
- The product MUST NOT delete Purchase records.
- Performance: None stated.
- Offline behavior: None stated.
- Accessibility: None stated.

## External Systems

### EXT-001 Apple purchase lookup [UNVERIFIED]

- Returns the current state of a transaction for a transaction identifier.
- Returns the current state of a subscription for a transaction identifier.
- Reports the revocation time of a refunded or revoked transaction.
- Returns past Store Notifications for the preceding 180 days in `production` and the preceding 30 days in `sandbox`.

### EXT-002 Apple Store Notifications [UNVERIFIED]

- Sends signed messages for one-time purchases, subscription changes, refunds, and reversed refunds.
- Resends a message that did not receive a success response.

### EXT-003 Google purchase lookup [UNVERIFIED]

- Returns the current state of a one-time purchase for a purchase token.
- Returns the current state of a subscription for a purchase token.
- Returns the replaced purchase token when a subscription purchase replaces an earlier one.
- Accepts acknowledgement of non-consumable products and subscriptions.
- Accepts consumption of consumable products.
- Refunds a purchase that is not acknowledged or consumed within 3 days after payment completes.
- Returns refunded purchases for the preceding 30 days.

### EXT-004 Google Store Notifications [UNVERIFIED]

- Sends messages for one-time purchases, subscription changes, and refunded purchases.
- Attaches a signed identity token to each message.
- Resends a message that did not receive a success response.

### EXT-005 Store refund request pages [UNVERIFIED]

- Apple provides a web page on which the Customer requests a refund.
- Google provides a web page on which the Customer requests a refund.

## User Interface

The product has no graphical UI.

### SCR-001 Client App interface

- Purpose: accept purchases submitted by the Client App.
- Elements:
  - EL-001: `POST /iap/purchases`: submits one purchase for the authenticated Customer.
- EL-001 request fields:
  - `store`: required; a Store.
  - `product_id`: required when `store` is `google`.
  - `purchase_token`: required when `store` is `google`.
  - `signed_transaction`: required when `store` is `apple`.
- EL-001 response body on success: every field listed in Purchase fields.
- EL-001 response body on failure: `code` and `message`.
- States:
  - Purchase recorded for the first time: status code 201.
  - Purchase already recorded: status code 200.
  - Failure: the status code of the matching error condition.
- Interactions:
  - Client App submits a valid purchase -> the Purchase is recorded and its fields are returned.
  - Client App submits the same purchase again for the same Customer -> the current fields of the existing Purchase are returned.

### SCR-002 Store interface

- Purpose: accept Store Notifications.
- Elements:
  - EL-002: `POST /iap/notifications/apple`: receives Apple Store Notifications.
  - EL-003: `POST /iap/notifications/google`: receives Google Store Notifications.
- States:
  - Accepted: status code 200.
  - Rejected: the status code of the matching error condition.
- Interactions:
  - Store sends an authentic message -> status code 200 is returned and the change is applied to the Purchase.
  - Store sends a message it has already sent -> status code 200 is returned and nothing changes.

### SCR-003 Developer interface

- Purpose: give the Host Application access to Purchases.
- Elements:
  - EL-004: Product declaration: the Developer registers Declared Products in the configuration of the product.
  - EL-005: Submit operation: submits one purchase for a given Customer with the same inputs and results as EL-001.
  - EL-006: Finish operation: performs Finish on a given Purchase.
  - EL-007: Customer purchases operation: returns all Purchases of a given Customer, newest `purchased_at` first.
  - EL-008: Refund link operation: returns `refund_url` of a given Purchase.
- States:
  - EL-007 with no Purchases: an empty list.
- Interactions:
  - Developer calls EL-006 after delivering a Purchase -> `finished` becomes true.

### SCR-004 Events

- Purpose: report purchase changes to the Host Application.
- Every event carries the Purchase as it is after the change.
- Elements:
  - EL-010: `PurchasePending`: a Purchase was recorded with `status` `pending`.
  - EL-011: `PurchaseCompleted`: payment completed for a one-time purchase or for the first period of a subscription.
  - EL-012: `PurchaseCanceled`: `status` changed to `canceled`.
  - EL-013: `PurchaseRefunded`: `refunded_quantity` increased or `status` changed to `refunded`.
  - EL-014: `RefundReversed`: the Store reversed an earlier refund.
  - EL-015: `PurchaseRevoked`: `status` changed to `revoked`.
  - EL-016: `SubscriptionRenewed`: `expires_at` moved later while `status` stayed `active`.
  - EL-017: `SubscriptionRecovered`: `status` of a subscription changed to `active` from `grace_period`, `on_hold`, `paused`, `expired`, `refunded`, or `revoked`, and the Store did not reverse a refund.
  - EL-018: `SubscriptionEnteredGracePeriod`: `status` changed to `grace_period`.
  - EL-019: `SubscriptionPutOnHold`: `status` changed to `on_hold`.
  - EL-020: `SubscriptionPaused`: `status` changed to `paused`.
  - EL-021: `SubscriptionAutoRenewDisabled`: `auto_renews` changed from true to false.
  - EL-022: `SubscriptionAutoRenewEnabled`: `auto_renews` changed from false to true.
  - EL-023: `SubscriptionProductChanged`: `product_id` of a subscription changed.
  - EL-024: `SubscriptionExpired`: `status` changed to `expired`.
- EL-013 also carries the number of units refunded by this change.
- EL-023 also carries the previous `product_id`.

### SCR-005 Command

- Purpose: recover purchase changes that were missed.
- Elements:
  - EL-030: `iap:reconcile`: compares recorded Purchases with both Stores and applies differences.
- EL-030 options: none.
- EL-030 output, per Store: number of Purchases checked, number changed, number failed.
- EL-030 exit behavior:
  - Every check succeeded -> exit code 0.
  - One or more checks failed -> exit code 1.

## Functional Requirements

### Product declaration

- FR-001: The product MUST treat a Store product ID as a Declared Product only when the Developer has registered it with a Store and a Product Type.
- FR-002: The product MUST allow the same product ID to be registered separately for each Store.

### Purchase submission [UNVERIFIED]

- FR-003: EL-001 MUST accept requests only from an authenticated Customer.
- FR-004: The product MUST confirm a submitted purchase with the Store before recording it.
- FR-005: The product MUST record a confirmed purchase as a Purchase that belongs to the submitting Customer.
- FR-006: The product MUST record each Store purchase as exactly one Purchase.
- FR-007: The product MUST return the existing Purchase when its Customer submits it again.
- FR-008: The product MUST NOT emit an event when a submission changes nothing.
- FR-009: The product MUST NOT change the Customer of a Purchase that already has a Customer.
- FR-010: The product MUST assign an Unclaimed Purchase to the Customer who submits it.
- FR-011: The product MUST emit EL-011 when an Unclaimed Purchase whose `entitled` is true is assigned to a Customer.
- FR-012: The product MUST emit EL-010 when a Purchase is recorded for a Customer with `status` `pending`.

### Finish [UNVERIFIED]

- FR-013: The product MUST perform Finish only when the Developer calls EL-006.
- FR-014: EL-006 MUST consume a `google` Purchase whose `product_type` is `consumable`.
- FR-015: EL-006 MUST acknowledge a `google` Purchase whose `product_type` is `non_consumable` or `subscription`.
- FR-016: EL-006 MUST set `finished` to true for an `apple` Purchase without contacting the Store.
- FR-017: EL-006 MUST succeed without contacting the Store when `finished` is already true.

### Store Notifications [UNVERIFIED]

- FR-018: The product MUST verify the authenticity of a Store Notification before acting on it.
- FR-019: The product MUST apply each Store Notification at most once.
- FR-020: The product MUST set a Purchase to the Store's current state regardless of the order in which Store Notifications arrive.
- FR-021: The product MUST record an Unclaimed Purchase when a Store Notification concerns a Declared Product that has no Purchase.
- FR-022: The product MUST NOT emit events for an Unclaimed Purchase.
- FR-023: The product MUST accept a Store test message without changing any Purchase.
- FR-024: The product MUST accept a Store Notification that does not affect a Purchase field without emitting an event.

### Purchase changes [UNVERIFIED]

- FR-025: The product MUST emit the matching event of SCR-004 once for each change of a Purchase that has a Customer.
- FR-026: The product MUST set `status` to `refunded` when all units of a Purchase are refunded.
- FR-027: The product MUST keep `status` unchanged and increase `refunded_quantity` when only some units are refunded.
- FR-028: The product MUST restore the Store's current `status` and set `refunded_quantity` to 0 when the Store reverses a refund.
- FR-029: The product MUST keep one Purchase with the same `id` when a subscription is upgraded, downgraded, or replaced.

### Refund link [UNVERIFIED]

- FR-030: `refund_url` MUST point to the refund request page of the Store that sold the Purchase.
- FR-031: `refund_url` MUST be null when `status` is `pending`, `canceled`, `refunded`, or `revoked`.

### Reconciliation [UNVERIFIED]

- FR-032: EL-030 MUST apply the Store's current state to every recorded subscription whose `status` is not `expired`, `refunded`, `canceled`, or `revoked`.
- FR-033: EL-030 MUST apply the Store's current state to every Purchase whose `status` is `pending`.
- FR-034: EL-030 MUST apply refunds that Google reports for recorded Purchases.
- FR-035: EL-030 MUST apply Apple Store Notifications that were sent and not received.
- FR-036: EL-030 MUST cover the time since its last run with exit code 0, limited to the periods in EXT-001 and EXT-003.
- FR-037: EL-030 MUST cover the full periods in EXT-001 and EXT-003 when it has never ended with exit code 0.
- FR-038: EL-030 MUST emit the same events as Store Notifications for the changes it applies.
- FR-039: EL-030 MUST continue with the remaining Purchases after one check fails.

## User Flows

- UF-001: One-time purchase
  1. The Customer buys a product in the Client App.
  2. The Client App submits the purchase through EL-001.
  3. The product confirms the purchase with the Store and records the Purchase.
  4. The product emits EL-011.
  5. The Host Application delivers the product to the Customer.
  6. The Host Application calls EL-006.
- UF-002: Pending purchase
  1. The Client App submits a purchase whose payment has not completed.
  2. The product records the Purchase with `status` `pending` and emits EL-010.
  3. The Store reports that payment completed.
  4. The product sets `status` to `active` and emits EL-011.
- UF-003: Refund
  1. The Customer opens `refund_url` and requests a refund from the Store.
  2. The Store refunds the purchase and sends a Store Notification.
  3. The product updates the Purchase and emits EL-013.
  4. The Host Application withdraws the product from the Customer.
- UF-004: Subscription lifecycle
  1. The Customer subscribes and the product emits EL-011.
  2. The Store renews the subscription and the product emits EL-016.
  3. The Customer turns off renewal and the product emits EL-021.
  4. The subscription period ends and the product emits EL-024.
- UF-005: Recovery
  1. A Store Notification does not reach the product.
  2. The Operator runs EL-030.
  3. The product applies the missed change and emits its event.

## Error Conditions

- ERR-001: EL-001 receives a request without an authenticated Customer -> status code 401 and no Purchase is recorded.
- ERR-002: EL-001 receives a missing or malformed field -> status code 422 and no Purchase is recorded.
- ERR-003: The submitted product is not a Declared Product -> status code 422, `code` `product_not_declared`, and no Purchase is recorded.
- ERR-004: The Store does not confirm the submitted purchase -> status code 422, `code` `purchase_invalid`, and no Purchase is recorded.
- ERR-005: The submitted purchase belongs to a different Customer -> status code 409, `code` `purchase_owned_by_another_customer`, and the Purchase is unchanged.
- ERR-006: The submitted purchase was made for a different application -> status code 422, `code` `purchase_invalid`, and no Purchase is recorded.
- ERR-007: The submitted purchase contains more than one product ID -> status code 422, `code` `multiple_products_unsupported`, and no Purchase is recorded.
- ERR-008: The Store does not answer during submission -> status code 503, `code` `store_unavailable`, and no Purchase is recorded.
- ERR-009: A Store Notification fails the authenticity check -> status code 401 and nothing changes.
- ERR-010: An authentic Store Notification is malformed -> status code 422 and nothing changes.
- ERR-011: A Store Notification concerns a product that is not a Declared Product -> status code 200 and nothing changes.
- ERR-012: The Store does not answer while a Store Notification is applied -> the product retries without a new message from the Store.
- ERR-013: EL-006 is called on a Purchase whose `entitled` is false -> the operation fails and `finished` is unchanged.
- ERR-014: The Store rejects Finish or does not answer -> the operation fails and `finished` is unchanged.
- ERR-015: EL-030 fails to check a Purchase -> the Purchase is unchanged and is counted as failed.
- ERR-016: Credentials for a Store are missing when the Store is used -> the operation fails with an error that names the missing setting.

## Non-Goals

- The product MUST NOT issue refunds.
- The product MUST NOT deliver or withdraw what was bought.
- The product MUST NOT perform Finish automatically.

## Acceptance Criteria

- AC-001: A valid one-time purchase from each Store submitted through EL-001 returns 201, creates one Purchase, and emits EL-011 once. (FR-004, FR-005, FR-006, SCR-001)
- AC-002: Submitting the same purchase twice for one Customer returns 200 the second time, keeps one Purchase, and emits no second event. (FR-006, FR-007, FR-008)
- AC-003: Submitting a Purchase of another Customer returns 409 and leaves the Purchase unchanged. (FR-009, ERR-005)
- AC-004: A Store Notification for an unknown purchase creates an Unclaimed Purchase and emits no event. (FR-021, FR-022)
- AC-005: Submitting an Unclaimed Purchase whose `entitled` is true assigns the Customer and emits EL-011 once. (FR-010, FR-011)
- AC-006: EL-006 consumes a `google` `consumable` and acknowledges a `google` `non_consumable` and a `google` `subscription`. (FR-014, FR-015)
- AC-007: No Finish reaches the Store when EL-006 is not called. (FR-013)
- AC-008: A Store Notification with an invalid signature or identity token returns 401 and changes nothing. (FR-018, ERR-009)
- AC-009: The same Store Notification sent twice emits its event once. (FR-019, FR-025)
- AC-010: Two Store Notifications delivered in reverse order leave the Purchase in the Store's current state. (FR-020)
- AC-011: A full refund of a one-time purchase from each Store sets `status` to `refunded` and emits EL-013 once. (FR-026)
- AC-012: A refund of 1 of 3 units sets `refunded_quantity` to 1, keeps `status` `active`, and emits EL-013 once. (FR-027)
- AC-013: A reversed refund restores `status`, sets `refunded_quantity` to 0, and emits EL-014 once. (FR-028)
- AC-014: Each transition in EL-016 through EL-024 emits exactly its event. (FR-025)
- AC-015: A subscription upgrade keeps the Purchase `id`, changes `product_id`, and emits EL-023. (FR-029)
- AC-016: `refund_url` of an `active` Purchase points to its Store's page, and `refund_url` of a `refunded` Purchase is null. (FR-030, FR-031)
- AC-017: After a missed refund message from each Store, EL-030 updates the Purchase, emits EL-013, and exits with code 0. (FR-034, FR-035, FR-038)
- AC-018: When one check fails, EL-030 checks the remaining Purchases and exits with code 1. (FR-039, SCR-005)
- AC-019: Each condition in ERR-001 through ERR-016 produces exactly its stated behavior. (ERR-001, ERR-002, ERR-003, ERR-004, ERR-005, ERR-006, ERR-007, ERR-008, ERR-009, ERR-010, ERR-011, ERR-012, ERR-013, ERR-014, ERR-015, ERR-016)
- AC-020: A product ID registered for one Store is accepted for that Store and returns ERR-003 for the other Store. (FR-001, FR-002)
- AC-021: EL-001 without an authenticated Customer returns 401. (FR-003, ERR-001)
- AC-022: Submitting a purchase whose payment has not completed records `status` `pending` and emits EL-010 once. (FR-012)
- AC-023: EL-006 on an `apple` Purchase, and a second EL-006 on any Purchase, succeed without contacting the Store. (FR-016, FR-017)
- AC-024: A Store test message and a Store Notification that affects no Purchase field return 200 and emit no event. (FR-023, FR-024)
- AC-025: EL-030 updates a subscription and a `pending` Purchase whose state changed in the Store without a Store Notification. (FR-032, FR-033)
- AC-026: EL-030 covers the full Store periods on its first run and only the time since its last run with exit code 0 on later runs. (FR-036, FR-037)
