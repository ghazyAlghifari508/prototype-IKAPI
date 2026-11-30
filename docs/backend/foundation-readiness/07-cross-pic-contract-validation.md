# B12 / 07 — Cross-PIC Contract Validation

Contract definitions are approved in B3 and B11; provider implementations for future features remain PIC work. B12 validates that definitions, shared models, enums, policies and seeded records are compatible.

## 1. Contract matrix

| Contract | Provider | Consumer | Definition | Shared implementation | Status |
|---|---|---|---|---|---|
| Authenticated identity | B6/B7 (Fadli) | All protected features | identity-access.md | Yes: middleware, session, policies | READY |
| Publisher books and price source | Vayola/Dimas | Catalog, cart, checkout | publisher-catalog.md | Models/seed data yes; CRUD future | READY WITH PIC WORK |
| Cart ownership/items | Falih | Checkout | cart-checkout.md | Models, policy, seeded carts | READY |
| Order creation and totals | Ghazy | History, invoice, finance | checkout-orders.md | Models/enums, no service yet | READY WITH PIC WORK |
| Payment attempts/lifecycle | Ghazy | History, library, finance | payment-gateway.md | Models/enums, synthetic states | READY WITH PIC WORK |
| Payment finalization -> entitlement | Ghazy | Library/reader | payment-fulfillment.md | Entitlement model, `readBook` Gate, seeded paid scenarios | READY (future transaction is Ghazy's) |
| Entitlement -> reader access | Devina/Falih | Reader | library-reader.md | Gate + canonical entitlement rows | READY |
| Order snapshots -> invoice | Aprila/Devina | Invoice | orders-history-invoice.md | Snapshot columns on order items | READY |
| Order items -> publisher earnings | Dimas | Finance | publisher-finance-withdrawals.md | Earnings model, seeded attribution | READY |
| Publisher books -> incoming orders | Dimas | Orders | publisher-catalog.md | Publisher attribution columns | READY |
| Withdrawal request -> admin processing | Dimas/Lydia | Status lifecycle | publisher-finance-withdrawals.md | Withdrawal + history models | READY |
| Reviews -> publisher replies | Falih/Dimas | Publisher portal | reviews-moderation.md | Models + ownership policies | READY |
| Moderation -> public reviews | Lydia | Public reviews | reviews-moderation.md | Status enum, visibility rules | READY |
| Content management -> public agenda/news | Lydia/Aprila | Public content | content-community.md | Models/enums + seeded content | READY (community deferred) |

## 2. Authority rules verified

- One canonical order/payment dataset; downstream PICs consume it (no second order source).
- Entitlement rows are written only by the approved verified-fulfillment transaction; Devina/Falih consume them.
- Publisher earnings derive from order items with publisher attribution; Dimas owns reporting/finance, not a parallel dataset.
- Withdrawal status mutations flow through the persisted withdrawal lifecycle and history.
- Authentication and role/ownership decisions stay in B6/B7; frontend demo state never grants authority.

## 3. Compatibility checks

Model names, foreign keys, enum values, status representations, ownership keys and seeded identifiers are consistent with the B3/B11 references and with the automated suites. No duplicate business authority was found.

## 4. Unresolved decisions (not foundation defects)

- D-09 payment status mapping, D-12 commission/fee, D-13 withdrawal rules, D-18 payout timing, D-14 proof uploader, D-17 invoice medium.
- UC-41 owner ambiguity (summary says Devina; B1 matrix and Lydia scope say Lydia).
- UC-45 actor conflict and missing UC-46 individual definition.
- Community/chatbot/monitoring features remain unassigned by official requirement.

## 5. Independent development strategy

Each PIC can start from shared models, seeded records, registered middleware/policies and defined contracts. No PIC needs another PIC's feature implementation to begin meaningful assigned work; only end-to-end cross-domain flows depend on future providers.
