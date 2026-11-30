# D2 / 06 — Ghazy Payment Startup Handoff

## Remote branch

- `ghazy` sudah menerima foundation: `5351f63cad39e0082fb7e783e3d4d4c51e6b3b5f`.
- Foundation `a277013` adalah ancestor; tree identik dengan `develop`.
- Local branch pengguna mungkin masih di `feature/backend-foundation`; sinkronkan sebelum mulai:

```powershell
git status
git switch ghazy
git pull --ff-only origin ghazy
```

Jangan reset atau force pull.

## Prasyarat G1 yang sudah tersedia

- Authenticated buyer (B6 + `active` middleware).
- Cart/cart-item, book, order/order-item, payment, payment-notification models.
- `OrderStatus` dan `PaymentStatus` enums.
- `CartPolicy`, `OrderPolicy`, `PaymentPolicy`; ownership teruji.
- Checkout page + payment modal + JS terpisah (`cart.js`, `checkout.js`, `payment.js`).
- B3 contracts: `cart-checkout`, `checkout-orders`, `payment-gateway`, `payment-fulfillment`.
- B8 scenarios: cart, COM-01...COM-08 (retry, multi-publisher, cross-buyer).
- Assignment `docs/backend/assignments/ghazy.md` dan prompt `prompts/ghazy.md`.

## Roadmap G1–G7 (B11, approved)

G1 Checkout Foundation & Cart Integration → G2 Validation & Order Persistence → G3 Midtrans Sandbox → G4 Methods/Deadline/UI → G5 Webhook & Status Sync → G6 Finalization & Downstream → G7 Testing & Handoff.

## Outstanding

- Midtrans sandbox credentials/account (local only, never committed).
- D-09 status mapping, D-12 fee decision, expiry/retry policy.
- Cart business logic from Falih will land later; G1 defines the consumption boundary and re-tests integration afterwards.

D2 does not start G1 or implement any payment code.
