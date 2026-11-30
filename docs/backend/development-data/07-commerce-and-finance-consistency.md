# B8 / 07 — Commerce and Finance Consistency

## 1. Order and item invariants

Every seeded order satisfies:

```
orders.subtotal       = Σ order_items.subtotal
orders.total          = orders.subtotal − orders.discount_total + orders.service_fee
order_items.subtotal  = unit_price × quantity − discount_amount
payments.amount       = orders.total
```

`discount_total`, `service_fee`, `discount_amount` and platform fees are 0 because no approved value exists. `currency` is `IDR` on every order and payment.

| Scenario | Order | Items | Subtotal/total | Payment |
|---|---|---|---|---|
| COM-01 | awaiting_payment | Manajemen Keuangan UMKM 49.000 | 49.000 | pending, +24h |
| COM-02 | paid | Laskar 45.000 | 45.000 | paid |
| COM-03 | awaiting_payment | Antologi Puisi 38.000 | 38.000 | failed, order +2h |
| COM-04 | expired | Filsafat 42.000 | 42.000 | expired |
| COM-05 | cancelled | Kamus Sunda 48.000 | 48.000 | cancelled |
| COM-06 | awaiting_payment | Metodologi 56.000 | 56.000 | failed → expired → pending |
| COM-07 | paid | Jejak Sejarah 42.000 + Pendidikan Karakter 58.000 | 100.000 | paid |
| COM-08 | paid (Buyer B) | Bumi Parahyangan 74.000 | 74.000 | paid |
| COM-09 | paid | Wirausaha 62.000 | 62.000 | paid |
| COM-10 | paid (Buyer B) | Laskar 45.000 | 45.000 | paid |

## 2. Historical snapshot

`DEV-ORD-0007` contains `menelusuri-jejak-sejarah-priangan` at **42.000**, while the current catalog price is **52.000**. The order item stores title, slug, unit price, quantity, subtotal and publisher attribution; invoice/history/reporting can rely on the snapshot without joining the current book price.

## 3. Payment semantics

- One order can have several attempts; only one may be `paid`. The retry order has failed, expired and pending attempts.
- `payments.status` is the normalized internal state; `gateway_status` is a plain synthetic string.
- `merchant_reference` is `DEV-PAY-####`; it is stable and unique.
- `gateway_transaction_id` is `null`; no real Midtrans reference exists.
- The only `payment_notifications` row is synthetic: `signature_verified=false`, `processing_result='seeded'`. It is not a webhook result, not a gateway signature and not proof of settlement.
- Pending deadlines are relative to first creation (`+24h`, `+2h`) and preserved on rerun. No fixed date turns them into expired payments later.

## 4. Purchase → entitlement

```
paid order (5)
   |
   +-- paid order item (6)
          |
          +-- active entitlement (6, one per buyer+book)
          +-- publisher earning (6, one per order item)
```

Every entitlement has `order_item_id` pointing to a paid order item whose buyer and book match the entitlement. No pending, failed, expired or cancelled order produces an entitlement. `book_entitlements` is unique per `(user_id, book_id)`.

Reading progress and bookmarks require an active entitlement; this is asserted by `LibraryDatasetTest` and `PicScenarioTest` (`readBook` gate).

## 5. Publisher attribution and earnings

| Publisher | Books sold | Earning states | Withdrawals |
|---|---|---|---|
| Kiblat Buku Utama | Laskar 45.000, Jejak Sejarah 42.000, Laskar 45.000 | withdrawn 45.000, reserved 42.000, available 45.000 | completed 45.000, requested 42.000 |
| UPI Press | Pendidikan Karakter 58.000 | reserved 58.000 | approved 58.000 |
| ITB Press | Bumi Parahyangan 74.000, Wirausaha 62.000 | reserved 74.000, available 62.000 | under_review 74.000, rejected 25.000 |
| Geger Sunten | none | none | none |

- `publisher_earnings.order_item_id` is unique; reruns never add a second earning for one item.
- `net_amount = gross_amount − platform_fee_amount` is enforced by the database CHECK and re-verified by tests.
- Platform fee is the schema default **0**, not an invented 0%/10% policy. D-12 must be approved before any commission test is meaningful.
- `available_at` is set to the payment date as a synthetic value. D-18 remains unresolved; do not interpret it as a H+0/H+7 policy.

## 6. Withdrawals and reservations

| Withdrawal | Publisher | Amount | Status | Earnings |
|---|---|---|---|---|
| WDR-01 | Kiblat | 42.000 | requested | 1 reserved |
| WDR-02 | ITB | 74.000 | under_review | 1 reserved |
| WDR-03 | UPI | 58.000 | approved | 1 reserved |
| WDR-04 | ITB | 25.000 | rejected | none (released) |
| WDR-05 | Kiblat | 45.000 | completed | 1 withdrawn |

- For each publisher, `Σ reserved net_amount = Σ open withdrawal amounts (requested/under_review/approved)`.
- A completed withdrawal equals the withdrawn earning total.
- Rejected withdrawal holds no reservation and has a reason, reviewer and timestamp.
- Histories follow `requested → under_review → approved → completed` or `… → rejected`.
- Bank snapshots are copied from the publisher's stored synthetic primary account; withdrawals never borrow another publisher's account.
- No negative available balance exists. `WDR-05` has a synthetic `proof_path`; no real transfer receipt file exists (D-14 unapproved).

## 7. Reconciliation result

```
Σ net earnings          = 326.000
Σ paid order totals     = 326.000
Σ available earnings    = 107.000  (Kiblat 45.000 + ITB 62.000)
Σ reserved earnings     = 174.000  (Kiblat 42.000 + UPI 58.000 + ITB 74.000)
Σ withdrawn earnings    =  45.000
Σ open withdrawals      = 174.000
Σ completed withdrawals =  45.000
```

All assertions pass on the disposable MySQL test database.

## 8. Unresolved business rules

| ID | Rule | Effect on dataset |
|---|---|---|
| D-12 | Platform fee percentage | Fees are 0; no commission assertion is made |
| D-13 | Withdrawal minimum/schedule | No minimum validation is implied by amounts |
| D-14 | Who uploads transfer proof | Proof path is synthetic; no upload workflow |
| D-17 | Refund/revocation | No revoked entitlement is seeded |
| D-18 | When earnings become available | `available_at` is synthetic, not policy |

## 9. Invoice and publisher projection

- Invoice is **derived** from `orders`, `order_items` and `payments` (B2 D-08). No invoice table/model was created.
- Paid orders COM-02, COM-07, COM-08, COM-09, COM-10 provide invoice-ready data, including the historical snapshot in COM-07.
- There is no PDF generator and no invoice issuance lifecycle in B8.
- One order can contain items from several publishers. Publisher screens must filter `order_items.publisher_profile_id` over the shared order; do not duplicate the order per publisher.
- `DEV-ORD-0007` is the canonical multi-publisher projection case: Kiblat 42.000 + UPI 58.000 in one paid order.

## 10. Synthetic boundaries

- No Midtrans SDK, Snap token, webhook, payout or bank call exists in B8.
- No seeded record proves a real transaction happened.
- The seeder cannot be used as a payment-success bypass: it is CLI-only, guarded and not reachable from any HTTP route.
