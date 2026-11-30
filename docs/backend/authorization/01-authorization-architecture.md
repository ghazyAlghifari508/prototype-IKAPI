# B7 / 01 — Authorization Architecture

Fase B7. Fondasi otorisasi di atas autentikasi B6; belum ada business operation.

---

## 1. Dependency autentikasi

| Item | Nilai |
|---|---|
| Guard | `web` (session) — B6 |
| Identity | `$request->user()` |
| Provider | `eloquent` → `App\Models\User` |
| Login | `POST /masuk`; logout `POST /keluar` |

Semua authorization memakai identitas dari guard tersebut. Tidak ada sumber identitas/role dari browser.

---

## 2. Representasi role & status

| Konsep | Representasi | Nilai |
|---|---|---|
| Role | `users.role` → `UserRole` | buyer, publisher, admin |
| Account status | `users.status` → `AccountStatus` | active, inactive, suspended |
| Publisher approval | `publisher_profiles.status` → `PublisherStatus` | pending, approved, rejected |

Satu role per user (schema B4). Tidak ada tabel permission/role tambahan.

---

## 3. Lapisan authorization

```text
Request
  │
  ├─ auth            → identitas nyata (redirect login bila guest)
  ├─ active          → status akun saat ini (re-cek tiap request)
  ├─ role:...        → role persisted (403 bila tidak cocok)
  ├─ publisher.approved → publisher + profile approved (redirect status page bila belum)
  │
  ├─ Policy / Gate   → keputusan per resource (dipanggil handler fitur)
  └─ Business service→ validasi state/transaksi (PIC fitur)
```

| Layer | Tanggung jawab | Bukan tanggung jawab |
|---|---|---|
| `auth` | identitas | role/ownership |
| `active` | eligibility akun saat request | publisher approval |
| `role` | role persisted | ownership |
| `publisher.approved` | eligibility portal penerbit | status buku/keuangan |
| Policy | akses resource/ability | mutasi bisnis, transisi state |
| Gate `readBook` | entitlement baca | pemberian entitlement |
| Business service | validitas state, transaksi, idempotensi | keputusan identitas |

---

## 4. Strategi deny-by-default

- Role tak dikenal / parameter middleware tidak valid → **403**, bukan fallback admin.
- User tanpa identity → `auth` redirect; middleware lain 403 jika dipanggil tanpa user.
- Publisher role tanpa profile → **403** (bukan dianggap approved).
- Book unpublished: hanya admin atau publisher pemilik; pihak lain tidak mendapat `view`.
- Entitlement hanya dari baris `book_entitlements` aktif; tidak ada fallback dari cart/order pending.
- Tidak ada `Gate::before()` untuk admin; kemampuan admin dibatasi per policy.
- Ability yang requirement-nya belum jelas tidak dibuat (mis. ubah role user, ubah isi ulasan oleh admin).

---

## 5. Middleware terdaftar

`bootstrap/app.php`:

```php
$middleware->alias([
    'active' => EnsureAccountIsActive::class,
    'role' => EnsureUserHasRole::class,
    'publisher.approved' => EnsurePublisherIsApproved::class,
]);
```

---

## 6. Policy & gate

- 21 policy di `app/Policies` (auto-discovery `App\Models\X` → `App\Policies\XPolicy`, diverifikasi lewat `Gate::getPolicyFor`).
- Satu gate non-resource: `readBook` (User, Book) → entitlement aktif.
- Tidak ada permission package, ACL database, atau role hierarchy engine.

---

## 7. Penegakan route vs policy

| Status | Arti |
|---|---|
| Middleware applied | Route sudah dijaga role/status/approval |
| Policy implemented + diuji | Ability tersedia dan teruji lewat Gate |
| Policy tersedia, belum dikonsumsi handler | Endpoint fitur belum ada; PIC wajib memanggilnya |
| Demo-only | Route masih menampilkan fixture; tidak boleh diberi data sensitif nyata |
| Deferred/blocked | Menunggu requirement/schema |

Route terlindungi **bukan** berarti handler fitur sudah aman untuk data nyata: setiap handler wajib memanggil policy/authorized query saat diimplementasikan.