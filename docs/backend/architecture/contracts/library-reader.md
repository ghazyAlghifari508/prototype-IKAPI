# Contracts — Library & Reader

Domain D8: entitlement (Devina), reader/progress/bookmark (Falih). Konsumen: C-12 (Ghazy), Aprila.

---

## C-13 — EntitlementAccess

| Field | Isi |
|---|---|
| **Contract ID** | C-13 |
| **Status** | Final |
| **Provider** | D8 Library — Devina |
| **Consumers** | D7 Ghazy (grant saat finalisasi), D9 Falih (reader/bookmark), D9 Falih (review eligibility), Aprila (pencarian perpustakaan) |
| **Purpose** | Satu-satunya sumber kebenaran hak baca & akses aset terlindungi |

**Business operation:** (a) *grant* entitlement dari order item lunas; (b) *check* akses baca; (c) *list* koleksi user; (d) *resolve* aset buku terlindungi.

### Inputs / Outputs

| Operasi | Input (trusted source) | Output |
|---|---|---|
| Grant (internal) | `user_id`, `book_id`, `order_item_id` — dari C-12 | `entitlement_id`, `created` (bool) |
| Check | `user_id` (C-01), `book_id` | `allowed` (bool), `reason` (`no_entitlement`\|`revoked`), `entitlement_id` |
| List | `user_id` (C-01), filter tab/search/sort | item: book ringkas, progress, favourite-eligible, granted_at |
| Resolve asset | `user_id`, `book_id` | stream/file response **atau** signed URL jangka pendek |

### Preconditions
- Grant: order `paid`, `order_item` milik `user_id`.
- Check/asset: user aktif; entitlement `status='active'`.

### Authorization
- Grant: internal (dipanggil C-12), bukan endpoint user.
- Check/list/asset: hanya pemilik entitlement.
- Revoke: admin (kebijakan D-17 belum disetujui → **jangan implementasikan revoke** sampai keputusan).

### Invariants
- `UNIQUE(user_id, book_id)`; satu entitlement per buku per user.
- Entitlement hanya berasal dari order item lunas (I-11); tidak ada grant manual tanpa keputusan B7.
- Akses reader **wajib** lewat check ini; bookmark/progress/URL/localStorage bukan bukti.
- `books.file_path` tidak pernah diekspos sebagai URL publik statis.
- Take down buku tidak mencabut entitlement lama (C-06).

### Transitions
`insert active`; `active → revoked` hanya bila D-17 disetujui.

### Data read / written
Read: `book_entitlements`, `books`, `publisher_profiles`, `reading_progress`.
Write (grant): `book_entitlements`.
Write (asset): tidak ada (streaming), kecuali audit akses bila nanti diputuskan.

### Side effects
Grant membuka reader; list menampilkan koleksi; asset delivery mencatat log akses (opsional, non-kritis).

### Transaction boundary
Grant dijalankan **di dalam transaksi C-12** (satu kesatuan finalisasi). Check/list = read-only.

### Concurrency
Grant idempoten oleh unique constraint; dua finalisasi paralel tidak membuat baris ganda.

### Idempotency
Grant idempoten (`firstOrCreate`); check/list idempoten.

### Failure
| Kondisi | Perilaku |
|---|---|
| Tidak punya entitlement | `403 forbidden` (JSON) / redirect + pesan; **tidak** 404 palsu bila halaman publik |
| Aset hilang di storage | `404 asset_missing` + log; akses tetap ditolak bila tanpa entitlement |
| Buku archived | akses tetap bila entitlement aktif (keputusan B2) |
| Entitlement revoked | `403` |

### Error semantics
JSON `{ok:false, code:entitlement_required}`; Blade: `403`/redirect ke perpustakaan.

### Retry / recovery
Grant aman diulang; finalization mengulang.

### Independent development
Seeder entitlement untuk 3 buku; Falih/Devina/Aprila bekerja tanpa Midtrans.
**Tests:** akses tanpa entitlement ditolak; akses dengan entitlement lolos; aset tidak dapat diakses publik; grant ganda tidak duplikat; take down tidak mencabut.
**Phase:** PIC Devina (provider), konsumsi Falih/Ghazy.
**Change approval:** Devina + Ghazy + Falih + Aprila.

---

## C-14 — ReadingState

| Field | Isi |
|---|---|
| **Contract ID** | C-14 |
| **Status** | Final |
| **Provider** | D8 Reader — Falih |
| **Consumers** | D8 library listing (progress), Aprila (pencarian/tampilan) |
| **Purpose** | Menyimpan posisi baca, status selesai, dan bookmark |

**Inputs:** `book_id`, `position` (string format final B5), `progress_percent` (0–100), `label` (bookmark, opsional).
**Outputs:** progres/bookmark tersimpan; posisi terakhir untuk resume.

**Preconditions:** authenticated buyer; **C-13 allowed=true**.
**Authorization:** hanya pemilik data; setiap operasi memeriksa entitlement.
**Invariants:** `UNIQUE(user_id, book_id)` progres; `UNIQUE(user_id, book_id, position)` bookmark; `progress_percent` 0–100; bookmark tidak duplikat (UC-19).
**Transitions:** progres update (tanpa state machine); `completed_at` diisi saat 100% (opsional).
**Data written:** `reading_progress`, `bookmarks`.
**Side effects:** “Lanjutkan membaca” berubah.
**Transaction boundary:** satu baris per request.
**Concurrency:** update progres bersamaan → last-write-wins dengan guard `last_read_at`; tidak perlu lock.
**Idempotency:** upsert idempoten.

**Failure:** `403` tanpa entitlement; `422` posisi/persentase tidak sah; `404` buku tidak ada.
**Error semantics:** JSON kecil `{ok, progress}`; jika AJAX gagal, UI tidak boleh mengklaim tersimpan.

**Independent development:** seed entitlement + progress.
**Tests:** progres tanpa entitlement ditolak; bookmark duplikat ditolak; resume sesuai data.
**Phase:** PIC Falih (setelah C-13 tersedia).
**Change approval:** Falih + Devina.