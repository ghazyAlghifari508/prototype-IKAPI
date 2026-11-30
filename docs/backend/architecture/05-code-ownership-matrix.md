# B3 / 05 — Code Ownership Matrix

Design-only. Kategori: **Foundation-owned** (perubahan terkoordinasi), **Domain-owned** (satu PIC/domain), **Shared read-only** (boleh dibaca, tidak diubah), **Coordinated shared** (dipakai >1 PIC, butuh prosedur).

---

## 1. Matriks ownership

| Path/module | Primary owner | Allowed consumers | Allowed modification | Coordination required | Target phase |
|---|---|---|---|---|---|
| `database/migrations/**` | Foundation (B4) | semua | Foundation hanya | **Ya** — schema change proposal | B4 |
| `database/seeders/**`, `factories/**` | Foundation (B8) | semua | PIC menambah seeder domain sendiri setelah kontrak | Ya | B8 + PIC |
| `app/Models/**` | Foundation (B5) untuk relasi/cast inti | semua | PIC menambah scope/relasi domain di file model miliknya | Ya untuk `User`, `Book`, `Order` | B5 |
| `app/Enums/**` | Foundation (B5) | semua | Foundation; PIC tidak mengubah nilai status | **Ya** | B5 |
| `config/**`, `bootstrap/app.php` | Foundation (B6/B7) | — | Foundation | **Ya** | B6/B7 |
| `composer.json`, `package.json`, lockfiles | Foundation | — | Foundation | **Ya** | B3/B10 |
| `routes/web.php` + `routes/web/*.php` | Foundation (B9) bootstrap; tiap file domain punya PIC | semua | PIC hanya file domainnya | Ya saat menambah middleware/group | B9 + PIC |
| `app/Http/Middleware/**` | Foundation (B7) | — | Foundation | **Ya** | B7 |
| `app/Policies/**` | Foundation (B7) skeleton; PIC menambah policy domain | semua | PIC hanya policy domainnya | Ya untuk `BookPolicy`/`OrderPolicy` | B7/PIC |
| `app/Contracts/Payment/PaymentGateway.php` | Ghazy | Devina (fake test), Lydia (read) | Ghazy | Ya | PIC (setelah B5) |
| `app/Services/Payment/**` | Ghazy | — | Ghazy | Ya | PIC |
| `app/Actions/Checkout/**`, `app/Services/Fulfillment/**` | Ghazy | Devina/Dimas sebagai provider dipanggil | Ghazy | **Ya** (menyentuh entitlement & finance) | PIC |
| `app/Services/Library/GrantEntitlement.php` | Devina | Ghazy (pemanggil), Falih (cek) | Devina | **Ya** | PIC |
| `app/Services/Finance/**` | Dimas (earnings) / Lydia (withdrawal process) | Ghazy (penulis earnings saat fulfillment) | Dimas & Lydia sesuai method; satu file workflow dibagi ketat | **Ya** | PIC |
| `app/Support/AuditLogger.php` | Devina/Lydia | semua admin action | Devina/Lydia | Ya | B7/PIC |
| `app/Support/Fixtures.php` | Foundation (transisi) | semua | Tidak ada penambahan setelah backend aktif | Ya | B9 |
| `app/Http/Controllers/Auth/**`, `Account/**` | Fadli | — | Fadli | Ya bila middleware berubah | PIC |
| `app/Http/Controllers/Catalog/**` (publik) | Vayola | Ghazy (harga via contract) | Vayola | Ya | PIC |
| `app/Http/Controllers/Cart/**` | Falih | Ghazy (baca via contract) | Falih | **Ya** (shared page) | PIC |
| `app/Http/Controllers/Checkout/**`, `Orders/**`, `Payment/**` | Ghazy | Aprila/Devina (read) | Ghazy | **Ya** | PIC |
| `app/Http/Controllers/Library/**` | Devina | Aprila (search read) | Devina | Ya | PIC |
| `app/Http/Controllers/Reader/**` | Falih | — | Falih | Ya | PIC |
| `app/Http/Controllers/Reviews/**` | Falih | Dimas (reply), Lydia (moderate) | Falih; Dimas/Lydia controller sendiri | Ya | PIC |
| `app/Http/Controllers/Publisher/**` | Dimas (invoice: Devina) | — | per controller | Ya untuk invoice | PIC |
| `app/Http/Controllers/Admin/**` | Devina (user, publisher approval) / Lydia (catalog, moderation, payout, content) | — | sesuai sub-folder | Ya | PIC |
| `app/Http/Controllers/Community/**` | **unassigned** | — | — | — | Deferred (G-01) |
| `app/Http/Requests/**` | PIC domain | — | PIC domain | Tidak | PIC |
| `resources/views/buyer/checkout/cart.blade.php` | **Coordinated: Falih (cart) + Ghazy (payment)** | — | Keduanya dengan partial terpisah | **Ya** — pecah partial di B9 | B9 + PIC |
| `resources/views/buyer/**` lain | PIC domain terkait | — | PIC domain | Tidak | PIC |
| `resources/views/publisher/**` | Dimas (invoice: Devina) | — | PIC | Ya untuk invoice | PIC |
| `resources/views/admin/**` | Devina/Lydia per halaman | — | PIC | Tidak | PIC |
| `resources/views/layouts/**`, `components/**`, `partials/**` | Foundation (B9) | semua | Foundation | **Ya** | B9 |
| `resources/views/foundation.blade.php`, `ui/**` | Foundation | — | Foundation | Tidak | — |
| `resources/js/app.js` | Foundation (B9) | semua | Foundation | **Ya** | B9 |
| `resources/js/ikapi/demo/state.js`, `session.js` | Foundation (B9) | semua | Foundation | **Ya** | B9 |
| `resources/js/ikapi/p6/checkout/cart.js` | **Coordinated: Falih + Ghazy** | — | dipisah di B9 (`cart.js` + `payment.js`) | **Ya** | B9 + PIC |
| `resources/js/ikapi/p6/**` lain | PIC domain | — | PIC | Tidak | PIC |
| `resources/js/ikapi/p7/**` (komunitas) | unassigned | — | — | — | Deferred |
| `resources/js/ikapi/p8/**` | Dimas | — | Dimas | Tidak | PIC |
| `resources/js/ikapi/p9/**` | Lydia/Devina per halaman | — | PIC | Tidak | PIC |
| `resources/data/ikapi/*.json` | Foundation (beku setelah B2) | semua | Tidak ada perubahan setelah backend aktif | **Ya** | B9 |
| `tests/Feature/**` | PIC domain (test miliknya) + B12 helper | semua | PIC menambah file test sendiri | Tidak | PIC/B12 |
| `tests/Unit/**` | PIC domain | — | PIC | Tidak | PIC |
| `phpunit.xml`, `tests/Pest.php`, `tests/TestCase.php` | Foundation (B12) | — | Foundation | Ya | B12 |
| `docs/design/prototype-copy/**` | **read-only** | semua | **Dilarang diubah** | — | — |
| `docs/backend/**` | Foundation | PIC membaca | PIC hanya dokumen domainnya | Ya | B3–B12 |

---

## 2. Aturan perubahan shared foundation

1. PIC **tidak** mengubah tabel/kolom/enum yang dipakai domain lain (B2 `09`).
2. Perubahan shared wajib lewat prosedur: dokumentasi → review dampak → approval owner + PIC terdampak → implementasi → distribusi (doc 11 §5).
3. Migrasi baru = **additive**; tidak menghapus/mengganti migration yang sudah dibagikan.
4. Dilarang membuat tabel duplikat untuk menghindari shared schema (B3 §10.3).
5. Perubahan `PaymentGateway` contract = persetujuan Ghazy + consumer (Devina test, B12).

---

## 3. Status file kritis (aktual)

| File | Kondisi sekarang | Risiko | Owner sasaran |
|---|---|---|---|
| `routes/web.php` (160 baris, 50 route) | satu file | Critical | B9 pecah per domain |
| `BuyerPagesController.php` (11 method, 5 PIC) | satu class | Critical | PIC pecah bertahap |
| `views/buyer/checkout/cart.blade.php` (522) | cart+payment satu file | Critical | B9 partial + Falih/Ghazy |
| `js/ikapi/p6/checkout/cart.js` (256) | cart+payment satu modul | Critical | B9 pisah modul |
| `app/Models/User.php` | skeleton | High | B5 |
| `app/Support/Fixtures.php` | sumber semua fixture | High | B9 pensiun bertahap |
| `js/ikapi/demo/state.js` (21 key) | satu registry | Critical | B9 |
| `AdminController.php` (9 method) | 2 PIC | High | PIC |
| `PublisherController.php` (9 route) | Dimas+Devina | High | PIC |
| `js/ikapi/app.js` | impor 54 modul | Critical | B9 |

Delapan baris di atas adalah konflik nyata yang harus dimitigasi sebelum paralel penuh (B1 `10`, B3 §10).