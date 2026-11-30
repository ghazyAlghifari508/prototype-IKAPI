# B3 / 01 — Backend Architecture

Fase **B3 (design-only)**. Baseline: B1 `docs/backend/audit/`, B2 `docs/backend/database/` (commit `b9ad800f`).
Tidak ada migration, model, controller, service, route, atau dependency yang dibuat.

---

## 1. Keputusan arsitektur

**Modular monolith di Laravel existing**: satu aplikasi, satu database, Blade + JSON terbatas untuk interaksi dinamis. Domain dipisahkan secara **logis** (namespace folder, controller per domain, service hanya untuk alur lintas-model), bukan dipisah menjadi service/microservice.

Alasan (berbasis bukti B1):
- 44 route produk & 78 view Blade sudah server-rendered; tidak ada kebutuhan SPA/API global (B1 `04`).
- Tim 8 orang, sebagian non-backend; arsitektur berlapis penuh (repository/DTO/event bus) menambah beban tanpa manfaat (B1 `11`, B3 §3.3).
- Risiko konflik terbesar ada di **file bersama** (`routes/web.php`, `BuyerPagesController`, `cart.blade.php` + `cart.js`), bukan di kurangnya abstraksi (B1 `10`).

Yang **tidak** dipakai: repository pattern global, DTO untuk setiap request, event sourcing, CQRS, message broker, REST API untuk semua halaman, Breeze, Docker wajib.

---

## 2. Request lifecycle

```mermaid
flowchart TD
  B["Browser"] --> R["Route (routes/web/*.php)"]
  R --> M["Middleware: web / auth / active / role"]
  M --> C["Controller domain"]
  C --> V["FormRequest / validasi"]
  C --> P["Policy / ownership check"]
  C --> S{"Butuh alur multi-model?"}
  S -->|tidak| Q["Eloquent query / model"]
  S -->|ya| SV["Action / Service domain"]
  SV --> Q
  Q --> DB[("MySQL")]
  C --> BL["Blade view"]
  C --> RD["Redirect + flash"]
  C --> JS["JSON response (khusus AJAX)"]
```

| Layer | Tanggung jawab | Kapan dipakai |
|---|---|---|
| Route | URL, method, name, middleware group | Selalu; dipisah per domain di B9 |
| Middleware | auth, status akun aktif, role | Route terlindungi |
| Controller | koordinasi request/validasi/otorisasi/response | Selalu, per domain |
| FormRequest | validasi server-side, input terpercaya | Form/aksi dengan input kompleks |
| Policy | ownership & role per resource | Semua mutasi resource milik user/penerbit |
| Model | relasi, cast, scope query reusable | Selalu |
| Action/Service | workflow multi-model, transaksi DB, integrasi eksternal, invariant terpusat | Checkout, payment, fulfillment, withdrawal, entitlement, earnings |
| Event/Listener | efek sekunder **non-kritis** | Notifikasi email; **bukan** untuk invariant pembayaran |
| Contract (dokumen) | kesepakatan lintas domain | Semua integrasi di doc `contracts/` |
| PHP interface | hanya bila implementasi bisa diganti | **Hanya** `PaymentGateway` (fake vs Midtrans) |

Aturan anti-overengineering: controller sederhana (katalog, agenda, profil) memakai query Eloquent langsung; service dibuat hanya jika ≥2 model/transaksi/integrasi eksternal.

---

## 3. Diagram arsitektur global

```mermaid
flowchart LR
  subgraph HTTP["app/Http"]
    RC["Controllers per domain"]
    RQ["Requests"]
    MW["Middleware"]
    POL["Policies"]
  end
  subgraph DOMAIN["app/Actions + app/Services"]
    CO["Checkout\\CreateOrder"]
    PG["Payment\\InitiatePayment"]
    PN["Payment\\HandleNotification"]
    FF["Fulfillment\\FinalizeVerifiedPayment"]
    LE["Library\\GrantEntitlement"]
    FN["Finance\\RecordEarnings + Withdrawals"]
  end
  subgraph DATA["app/Models + MySQL"]
    MD["Eloquent models (31)"]
  end
  subgraph VIEW["resources/views"]
    BL["Blade (existing, dipertahankan)"]
  end
  RC --> MW --> POL --> CO & PG & PN & FF & LE & FN --> MD --> BL
  RC --> MD
  PN --> FF
  FF --> LE
  FF --> FN
```

---

## 4. Service/action inventory (kandidat, implementasi di fase PIC)

| Komponen | Domain | PIC | Alasan ada | Target phase |
|---|---|---|---|---|
| `Checkout\CreateOrder` | Orders | Ghazy | Multi-model + transaksi + snapshot + invariant harga | PIC (setelah B5) |
| `Payment\PaymentGateway` (interface) + `FakePaymentGateway` + `MidtransPaymentGateway` | Payment | Ghazy | Satu-satunya abstraction yang dibutuhkan: fake test vs provider nyata | Fake di B12/B3? → interface & fake rencana B12, Midtrans PIC |
| `Payment\InitiatePayment` | Payment | Ghazy | Local persist → external call → reconcile (tidak satu transaksi) | PIC |
| `Payment\HandleNotification` | Payment | Ghazy | Verifikasi signature, dedupe, normalisasi status | PIC |
| `Fulfillment\FinalizeVerifiedPayment` | Orders+Library+Finance | Ghazy (coordinator) | Satu authoritative operation; mencegah dua implementasi entitlement/earnings | PIC (butuh C-13/C-17 provider) |
| `Library\GrantEntitlement` | Library | Devina | Provider entitlement idempoten | PIC |
| `Finance\RecordPublisherEarnings` | Finance | Dimas | Provider pencatatan earning per item | PIC |
| `Finance\WithdrawalService` | Finance | Dimas (request) / Lydia (process) | Satu state machine pencairan + lock saldo | PIC |
| `Support\AuditLogger` | Admin | Devina/Lydia | Jejak aksi admin (C-25) | B5/B7 (shared kecil) |

Tidak ada service untuk: katalog listing, profil, agenda/berita, review CRUD, bookmark, library listing — cukup controller + model scope/policy.

---

## 5. Boundary dengan frontend existing

- Blade tetap sumber render; JavaScript existing memakai endpoint JSON terbatas (cart, payment initiation/status, progress/bookmark, filter katalog) sesuai B1 `04`.
- Tidak ada fallback otomatis ke data dummy saat backend gagal (B3 §23.4).
- Kontrak data server→Blade memakai `@json` existing hanya selama masa transisi (B9).

---

## 6. Konsekuensi & batasan

| Keputusan | Konsekuensi |
|---|---|
| Monolith + controller per domain | Refactor controller existing bertahap; URL & route name dipertahankan (doc 04) |
| Service hanya untuk alur kritis | Business logic checkout/payment/finance tidak tersebar di controller |
| Tanpa repository | Query Eloquent langsung di controller/service; scope reusable di model |
| Fake gateway terbatas | Tidak ada bypass "tandai paid" di production; fake hanya dev/test (contract C-10) |
| Tanpa event untuk invariant | Fulfillment sinkron dalam satu DB transaction (doc 08) |