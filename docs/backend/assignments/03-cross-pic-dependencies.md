# B11 / 03 — Cross-PIC Dependencies

Legend: **INFRA** = schema/model/auth/authz/utility; **DATA** = seeded records; **BEHAVIOR** = callable operation owned by another PIC; **REQUIREMENT** = undecided business rule.

## 1. Provider–consumer matrix

| Dependency | Provider / owner | Consumers | Contract reference | Available now | Development substitute | Final integration |
|---|---|---|---|---|---|---|
| Buyer identity/session | Fadli + B6 | all PICs | `docs/backend/authentication/` | IMPLEMENTED + runtime verified | B8 accounts | real login |
| Role/account/approval authorization | Foundation B7 | all PICs | `docs/backend/authorization/` | IMPLEMENTED + tests | B8 accounts | real requests |
| Catalog/book/publisher data | Vayola (read), Dimas (write) | Ghazy, Falih, Aprila, Devina | B3 `publisher-catalog.md` | models + B8 data; queries demo | B8 BOOK/CAT | DB-backed reads |
| Cart data | Falih | Ghazy | B3 `cart-checkout.md` C-07/C-08 | models + B8 carts; CRUD demo | B8 CART | real cart query/mutation |
| Checkout/order creation | Ghazy | Aprila, Devina, Dimas, Falih | C-09 | models + B8 orders; no endpoint | B8 COM | checkout implementation |
| Payment lifecycle/verification | Ghazy | Devina, Aprila, Dimas | C-10/C-11 | models + B8 payments; synthetic only | B8 COM | Midtrans + webhook |
| Entitlement/library | Ghazy writes inside verified fulfillment transaction; Devina owns entitlement domain/consumption | Falih (reader), Aprila (search) | C-12/C-13/C-14 | models + B8 entitlements | B8 LIB | payment→entitlement |
| Reading progress/bookmarks | Falih | Devina/Aprila read views | C-14 | models + B8 data | B8 LIB | reader persistence |
| Reviews/replies | Falih (review), Dimas (reply), Lydia (moderate) | Vayola (rating), admin | C-19/C-20 | models + B8 reviews | B8 REV | real CRUD/moderation |
| Invoice | Devina (derived per B2 D-08) | Aprila, Dimas | C-16 | order data only | B8 paid COM | rendering/access |
| Publisher earnings | Ghazy writes inside verified fulfillment transaction; Dimas owns finance domain/reporting | Lydia, Aprila | C-12/C-17 | models + B8 FIN | B8 FIN | earnings queries |
| Withdrawals | Dimas (request), Lydia (process) | Aprila (status) | C-18 | models + B8 WDR | B8 WDR | real workflow |
| Content/agenda/news | Lydia (manage), Aprila (display) | public | C-22 | models + B8 AGD/NEWS | B8 data | CRUD/queries |
| Community | Unassigned | — | none | absent schema | — | blocked |

## 2. Critical payment chain

```text
Buyer session (Fadli/B6)
   → Cart items (Falih)
   → Book + publisher + server price (Dimas/Vayola)
   → Checkout/order + payment (Ghazy)
        ├── Entitlement/library (Devina) → Reader (Falih)
        ├── Invoice (Devina)
        ├── Purchase history (Aprila)
        └── Publisher earnings (Dimas) → Withdrawal (Dimas) → Admin processing (Lydia)
```

Actual fulfillment ownership per B3 `08-payment-and-financial-architecture.md` §6: **Ghazy** owns the single verified-payment fulfillment transaction and is the only writer of `book_entitlements` and `publisher_earnings`; **Devina** owns the entitlement domain/consumption (library/reader policy) and **Dimas** owns finance domain/reporting (earnings/withdrawal). No PIC grants entitlements or earnings outside that transaction; no PIC duplicates these writers.

## 3. Independent development strategy

- Use B8 seed scenarios instead of waiting for providers (COM/LIB/REV/FIN/WDR).
- Use approved B3 input/output shapes; when no callable implementation exists, use test-local doubles/fixtures—never a production fake.
- Mark behavior dependencies explicitly in the feature handoff; final integration is tested when both implementations exist.
- Do not create circular prerequisites: e.g., Devina can build library on seeded entitlements while Ghazy builds payment; final payment→library integration is a later test.

## 4. Unresolved contracts

| Item | Impact | Status |
|---|---|---|
| Platform fee percentage (D-12) | order total, earnings | requires approval; fee=0 placeholder |
| Earning availability (D-18) | publisher balance | requires approval |
| Withdrawal minimum (D-13) | request validation | requires approval |
| Proof uploader (D-14) | UC-45 actor/flow | conflict (doc=admin, UI=publisher) |
| Refund/revocation (D-17) | entitlements/orders | requires approval |
| Community schema/owner (D-29) | community domain | blocked |
| Review 4-dimension rating (D-11) | UC-20 | requires approval |
| Viewing history (D-30) | UC-27 | deferred |

No new provider/interface is created by B11; these remain foundation/PIC blockers to resolve through the coordinated change procedure.
