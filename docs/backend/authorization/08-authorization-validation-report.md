# B7 / 08 — Authorization Validation Report

---

## 1. Hasil eksekusi

| Check | Command/metode | Hasil | Bukti |
|---|---|---|---|
| Authorization tests | `php artisan test tests/Feature/Authorization` | **Passed** | 111 test, 280 assertion |
| Full suite (regresi B4–B6 + B7) | `php artisan test` | **Passed** | 219 test, 1045 assertion |
| PHPStan level 7 (authz scope) | `vendor/bin/phpstan analyse app/Policies app/Http/Middleware app/Providers/AppServiceProvider.php app/Models` | **Passed (0 error)** | Setelah anotasi `@property` enum status |
| Pint (changed files) | `vendor/bin/pint --test ...` | **Passed** | — |
| Route registration | `php artisan route:list --json` | **Verified** | 55 route; 27 auth, 7 active, 8 admin, 7 publisher/approved, 7 guest |
| Middleware aliases | feature test + route inspection | **Passed** | `active`, `role`, `publisher.approved` |
| Policy discovery | `Gate::getPolicyFor(...)` test | **Passed** | Book/Order/Payment/Review/User/AdminAuditLog |
| DB isolation | `tests/TestCase` + `phpunit.xml` | **Verified** | DB `*_test`; cache/session array |

---

## 2. Test yang dibuat

| File | Cakupan |
|---|---|
| `RoleAccessTest.php` | guest redirect, buyer/publisher/admin portal, public & guest pages, role param diabaikan, inactive, logout |
| `AccountEligibilityTest.php` | active, deaktivasi setelah login, suspended, invalidasi token, logout/login untuk akun ineligible |
| `PublisherEligibilityTest.php` | approved/pending/rejected, missing profile, status page tanpa loop, lifecycle terpisah |
| `BuyerOwnershipTest.php` | cart, order, payment, entitlement, progress, bookmark, review, kemampuan bookmark/review berbasis entitlement, removed review |
| `PublisherOwnershipTest.php` | buku, bank account, earning, withdrawal, review reply, profile, approval admin |
| `CommerceAndContentAuthorizationTest.php` | order item lintas penerbit, order/payment publisher, admin payment limitation, manage status, konten, policy discovery, no global admin override |
| `EntitlementAuthorizationTest.php` | gate readBook: aktif/revoked/tanpa entitlement/pending order, scoping per buyer |
| `RouteProtectionTest.php` | middleware matrix, route publik bebas auth, parameter role invalid/kosong, route binding bukan otorisasi, gate reader |

---

## 3. Klasifikasi route

| Klasifikasi | Jumlah/status |
|---|---|
| Publik | 14 route produk (home, katalog, detail, preview, agenda×2, komunitas×5, verifikasi-email, ui proof×6 — overlap) |
| Guest-only | 7 |
| Authenticated | 27 (termasuk logout) |
| Authenticated + active | 7 |
| Publisher + approved | 7 |
| Admin | 8 |

Angka tidak dipakai sebagai ukuran keamanan; lihat matriks 05.

---

## 4. Batas pengujian

| Item | Status |
|---|---|
| Browser QA / visual | **Not executed** |
| CSRF runtime | **Not executed** (test env bypass; B6 inspected config) |
| Endpoint fitur nyata (checkout, CRUD, upload) | **Not implemented** — policy unconsumed |
| File e-book streaming | **Not implemented** |
| Community authorization | **Blocked** (schema/model tidak ada) |
| Webhook payment | **Not implemented** (trust boundary terdokumentasi) |
| Multi-instance/throttle store | **Not executed** |
| Positive+negative ownership | **Passed** via Gate integration |

---

## 5. Known limitations

- Policy tersedia tetapi belum dipanggil handler fitur; route terlindungi ≠ data nyata terlindungi sampai PIC memanggil policy.
- Reader route saat ini hanya middleware; `Gate::readBook` harus dipanggil saat handler membaca file.
- Publisher invoice/order projection belum diimplementasikan.
- Admin role assignment dan self-deactivation belum dibuka.
- `ReviewPolicy::view` mengizinkan penulis melihat ulasan removed (tidak bisa edit); kebijakan moderasi final belum diputuskan.
- Aset buku prototype masih publik; belum ada delivery terlindungi.
- D-15 (eject sesi inactive) diimplementasikan konservatif, belum dikonfirmasi formal.