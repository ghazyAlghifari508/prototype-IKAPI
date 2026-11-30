# Contracts — Identity & Access

Domain D1 (Fadli; Devina untuk status akun & admin). Skema: `users`, `buyer_profiles`, `reading_preferences*`, `sessions`, `password_reset_tokens`.

---

## C-01 — CurrentIdentity

| Field | Isi |
|---|---|
| **Contract ID** | C-01 |
| **Status** | Final |
| **Provider** | D1 Identity — Fadli |
| **Consumers** | Semua domain (D2–D12), semua PIC |
| **Purpose** | Satu cara konsisten memperoleh identitas terautentikasi dari session Laravel |

**Business operation:** mengembalikan identitas user aktif beserta role, status akun, dan keterkaitan penerbit — untuk otorisasi server-side.

**Inputs**

| Field | Type | Required | Trusted source |
|---|---|---|---|
| session cookie | Laravel session | ya | server (framework) |
| — | — | — | Tidak ada identitas dari body/localStorage |

**Outputs**

| Field | Type | Meaning |
|---|---|---|
| `user_id` | bigint | `users.id` |
| `role` | enum(buyer,publisher,admin) | `users.role` |
| `status` | enum(active,inactive,suspended) | `users.status` |
| `publisher_profile_id` | bigint\|null | `publisher_profiles.id` bila role publisher |
| `publisher_status` | enum(pending,approved,rejected)\|null | status approval penerbit |

**Preconditions:** session valid; user ada.
**Authorization:** provider; consumer wajib memakai hasil ini (bukan input browser).
**Invariants:** identitas tidak pernah dibaca dari localStorage/query; `status != active` → tidak boleh mengakses route terlindungi.
**Transitions:** mengikuti `users.status` (B2 `07` §1).

**Data read:** `users`, `publisher_profiles`.
**Data written:** tidak ada (read-only).
**Side effects:** tidak ada.
**Transaction boundary:** tidak perlu.
**Concurrency:** tidak ada.
**Idempotency:** read idempotent.

**Failure:** session tidak ada/kedaluwarsa → Blade redirect `route('login')`; JSON → `401`.
**Error semantics:** `401 unauthenticated`; `403 account_inactive` bila status bukan active (B7).
**Retry:** client re-login.

**Independent development:** semua PIC memakai seeder akun (B8) + middleware auth dari B6.
**Required seed:** admin, buyer aktif, buyer inactive, publisher pending/approved/rejected.
**Required tests:** guest ditolak; user inactive ditolak; role terdeteksi.
**Phase:** B6 (foundation) + B7 (middleware).

**Change approval:** Fadli + semua consumer (perubahan bentuk identity memengaruhi seluruh aplikasi).

---

## C-02 — BuyerProfile

| Field | Isi |
|---|---|
| **Contract ID** | C-02 |
| **Status** | Final (preferensi bacaan: provisional) |
| **Provider** | D2 Buyer Account — Fadli |
| **Consumers** | D1, D8 (tampilan), D9 (identitas ulasan) |
| **Purpose** | Baca/ubah profil pembeli milik sendiri |

**Inputs (update):** `name` (string ≤255), `phone` (string ≤20), `avatar` (file image ≤2MB), `address` (text, **pending D-20**), `reading_preferences` (kategori/style/duration — provisional).
**Outputs:** profil tersimpan (`buyer_profiles`, `users.name`), path avatar publik.
**Preconditions:** authenticated buyer.
**Authorization:** hanya pemilik (`policy: update own profile`).
**Invariants:** 1:1 `users`–`buyer_profiles`; email tidak diubah lewat endpoint ini (ubah email = alur verifikasi B6).
**Transitions:** tidak ada status.
**Data written:** `users.name`, `buyer_profiles.*`, `reading_preferences*` (bila disetujui).
**Side effects:** avatar lama dihapus dari storage (bila aman).
**Transaction boundary:** update profil + preferensi dalam satu transaksi bila keduanya dikirim.
**Concurrency:** last-write-wins; tidak ada lock.
**Idempotency:** PUT idempoten.

**Failure:** `403` bukan pemilik; `422` validasi; `409` bila email/akun tidak aktif.
**Retry:** aman (idempoten).
**Phase:** PIC Fadli (butuh B5/B6/B7).
**Seed:** buyer dengan profil lengkap & kosong.
**Tests:** ownership, validasi file, field tidak boleh diubah (email/role).

**Change approval:** Fadli + consumer yang membaca identity display (Falih/Aprila/Devina).

---

## C-24 — AccountStatusPropagation

| Field | Isi |
|---|---|
| **Contract ID** | C-24 |
| **Status** | Final (efek login: pending D-15) |
| **Provider** | D1 (Devina — aksi admin; Fadli — infrastruktur) |
| **Consumers** | Semua domain terproteksi |
| **Purpose** | Menetapkan efek perubahan `users.status` tanpa merusak histori |

**Business operation:** admin mengubah status akun (`active|inactive|suspended`), sistem menegakkan konsekuensinya.

**Inputs**

| Field | Type | Required | Trusted source |
|---|---|---|---|
| `user_id` | bigint | ya | request admin tervalidasi |
| `status` | enum | ya | request admin tervalidasi |
| `reason` | string | tidak | request |

**Outputs:** `users.status`, entri `admin_audit_logs`.
**Preconditions:** actor admin; user target ada.
**Authorization:** role admin (B7).
**Invariants:**
- Status akun **tidak** mengubah `publisher_profiles.status` (D-04) dan tidak menghapus order/entitlement/earnings (histori tetap).
- `inactive/suspended` tidak dapat mengakses route terlindungi (B6/B7) — **butuh persetujuan D-15**.
- Session aktif: rekomendasi invalidate/regenerate (B6); belum diputuskan.
**Transitions:** B2 `07` §1.
**Data written:** `users.status`, `admin_audit_logs`.
**Side effects:** logout paksa (opsional, pending), notifikasi email (G-11, deferred).
**Transaction boundary:** update status + audit log atomik; email di luar transaksi.
**Concurrency:** conditional update `WHERE status <> ?`.
**Idempotency:** set ke status yang sama tidak berefek.

**Failure:** `403` bukan admin; `404` user tidak ada; `409` transisi tidak sah.
**Error semantics:** JSON/Blade flash sesuai doc 09.
**Recovery:** status dapat dikembalikan oleh admin; audit trail tersedia.

**Independent development:** seeder akun inactive; tidak perlu email aktif.
**Tests:** user inactive tidak bisa login/akses; histori tetap ada; audit tercatat.
**Phase:** B6 (auth) + B7 (middleware) + PIC Devina (UI admin).

**Change approval:** Fadli + Devina + semua consumer protected routes (bila efek login diputuskan).

---

## C-25 — AdminAuditTrail

| Field | Isi |
|---|---|
| **Contract ID** | C-25 |
| **Status** | Final |
| **Provider** | D9 (Devina/Lydia) — tabel `admin_audit_logs` |
| **Consumers** | D1, D3, D4, D9, D10, D11 |
| **Purpose** | Mencatat aksi administratif lintas domain secara konsisten |

**Business operation:** append satu entri audit untuk aksi admin yang mengubah state.

**Inputs:** `actor_user_id` (session), `action` (string terdaftar, mis. `publisher.approved`, `book.taken_down`, `withdrawal.completed`), `target_type` (string), `target_id` (bigint|null), `meta` (array **tanpa data sensitif**).
**Outputs:** id entri audit.
**Preconditions:** actor admin (kecuali aksi sistem dengan actor null tidak dicatat di sini).
**Authorization:** dipanggil oleh controller/service admin; bukan endpoint publik.
**Invariants:** append-only (tidak ada update/delete); `meta` tidak memuat nomor rekening penuh, token, atau payload gateway mentah.
**Data written:** `admin_audit_logs` dalam transaksi yang sama dengan aksi bisnis (bila aksi atomik).
**Failure:** kegagalan audit pada aksi kritis → rollback aksi (audit wajib).
**Idempotency:** tidak perlu (satu aksi = satu entri); duplikat dicegah oleh guard aksi.

**Independent development:** seeder admin.
**Tests:** entri tercatat pada approval/take down/pencairan; tidak ada data sensitif.
**Phase:** B7 (shared kecil) + PIC admin.

**Change approval:** Devina + Lydia.