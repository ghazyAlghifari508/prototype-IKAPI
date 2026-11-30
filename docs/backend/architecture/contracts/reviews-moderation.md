# Contracts — Reviews & Moderation

Domain D9: ulasan (Falih), balasan (Dimas), moderasi & laporan (Lydia). Skema: `reviews`, `review_replies`, `content_reports`, `admin_audit_logs`.

---

## C-19 — ReviewOperations

| Field | Isi |
|---|---|
| **Contract ID** | C-19 |
| **Status** | Final (bentuk rating pending D-11) |
| **Provider** | D9 — Falih |
| **Consumers** | Vayola (tampil katalog/detail), Dimas (balas), Lydia (moderasi) |
| **Purpose** | Satu sumber ulasan per buyer per buku |

**Business operation:** tulis/ubah/hapus ulasan milik sendiri; baca ulasan publik & ringkasan rating.

**Inputs:** `book_id`, `rating` (1–5), `comment` (text, opsional), `order_item_id` **diturunkan server** dari entitlement/order.
**Outputs:** `review_id`, status (`published`), `published_at`, ringkasan rating.

**Preconditions:** authenticated buyer aktif; **entitlement aktif** untuk buku (I-14); belum punya ulasan untuk buku itu.
**Authorization:** create/update/delete hanya pemilik; baca publik hanya `status='published'`.
**Invariants:**
- `UNIQUE(user_id, book_id)`; `rating BETWEEN 1 AND 5`; teks dirender escaped (`{{ }}`), bukan `innerHTML`.
- Ulasan disembunyikan (`hidden`) atau dihapus (`removed`) oleh moderator **tidak** dihitung pada rata-rata publik.
- Rata-rata & jumlah dihitung dari sumber yang sama (query), tidak ada tabel statistik.
- Ulasan tidak memberi akses baca.
**Transitions:** `published → hidden|removed` (C-21); `hidden → published` (restore).
**Data read:** `reviews`, `book_entitlements`, `order_items`.
**Data written:** `reviews`.
**Side effects:** ringkasan rating berubah.
**Transaction boundary:** satu baris; tidak perlu transaksi lintas tabel.
**Concurrency:** dua submit paralel → unique constraint; kedua `409`.
**Idempotency:** update idempoten; create tidak (unique).

**Failure:** `403 no_entitlement`; `409 already_reviewed`; `422` rating/teks tidak sah; `404` buku tidak ada.
**Error semantics:** Blade redirect + flash; JSON `{ok:false, code}`.

**Independent development:** seed entitlement + ulasan existing.
**Tests:** tanpa entitlement ditolak; duplikat ditolak; rating di luar 1–5 ditolak; XSS aman; rata-rata hanya ulasan tampil.
**Phase:** PIC Falih.
**Change approval:** Falih + Lydia + Dimas + Vayola.

---

## C-20 — ReviewReplyOperations

| Field | Isi |
|---|---|
| **Contract ID** | C-20 |
| **Status** | Final |
| **Provider** | D9 — Dimas |
| **Consumers** | Falih (tampil), Vayola (detail buku), Lydia (moderasi) |
| **Purpose** | Balasan resmi penerbit atas ulasan bukunya |

**Inputs:** `review_id`, `body` (wajib, non-kosong).
**Outputs:** `reply_id`, `publisher_profile_id`, `body`, timestamp.
**Preconditions:** publisher `approved`, user aktif; review ada.
**Authorization:** hanya penerbit pemilik `books.publisher_profile_id` dari buku ulasan (`can:reply`).
**Invariants:** `UNIQUE(review_id)` (satu balasan, D-33); balasan tidak menghapus ulasan; badge resmi berasal dari status penerbit, bukan input.
**Transitions:** create; update oleh pemilik (opsional); tidak ada delete (moderasi melalui C-21).
**Data written:** `review_replies`.
**Side effects:** tampil di halaman detail buku; notifikasi (deferred).
**Transaction boundary:** satu baris.
**Concurrency:** dua balasan → unique; kedua `409`.
**Idempotency:** update idempoten.

**Failure:** `403` bukan pemilik buku; `404` review tidak ada; `409 already_replied`; `422` kosong.
**Tests:** ownership lintas penerbit ditolak; balasan ganda ditolak; teks escaped.
**Phase:** PIC Dimas.
**Change approval:** Dimas + Falih.

---

## C-21 — ContentModeration

| Field | Isi |
|---|---|
| **Contract ID** | C-21 |
| **Status** | Final |
| **Provider** | D9 — Lydia |
| **Consumers** | C-19 (status ulasan), C-06 (laporan buku), D12 (laporan diskusi, provisional) |
| **Purpose** | Satu mekanisme laporan & keputusan moderasi + audit |

**Business operation:** user melaporkan konten; admin menindak (hide/remove/keep/dismiss) dengan alasan.

**Inputs (report):** `target_type` (`review|book|topic|reply`), `target_id`, `reason`, `details` (opsional).
**Inputs (decision):** `report_id`, `decision` (`actioned|dismissed`), `action` (`hide|remove|keep`), alasan.
**Outputs:** `report_id`, status laporan, status konten target, audit entry.

**Preconditions:** report: authenticated; target ada & visible. Decision: admin.
**Authorization:** pelapor = user mana pun aktif (rate-limited B7); keputusan hanya admin.
**Invariants:**
- Satu laporan = satu baris; duplikat laporan oleh user yang sama untuk target sama dicegah aplikasi (bukan unique DB karena `target_id` polymorphic).
- `target_type='review'` → update `reviews.status`; `book` → C-06; `topic|reply` → status `removed` (provisional).
- Konten tidak dihapus fisik; status dipertahankan untuk audit.
- Setiap keputusan menulis `admin_audit_logs`.
- Rata-rata rating tidak menghitung konten `hidden/removed`.
**Transitions:** report `pending → actioned|dismissed`; review `published → hidden|removed → published` (restore); community `published → removed`.
**Data written:** `content_reports`, `reviews.status`/`community_*.status` (bila domain aktif), `admin_audit_logs`.
**Side effects:** konten hilang dari tampilan publik; statistik berubah.
**Transaction boundary:** status target + report + audit atomik.
**Concurrency:** keputusan ganda → guard status + conditional update; kedua no-op.
**Idempotency:** keputusan ulang pada status yang sama tidak menambah audit ganda.

**Failure:** `403` bukan admin; `404` target/report tidak ada; `409 already_handled`; `422` alasan kosong (untuk remove).
**Error semantics:** Blade flash; JSON `{ok:false, code}`.
**Recovery:** restore ulasan/komunitas oleh admin (bila diizinkan); laporan dapat dibuka kembali (bila diputuskan).

**Independent development:** seed 3 laporan (review/book/topic) + konten terkait.
**Tests:** keputusan mengubah visibilitas; audit tercatat; rating rata-rata berubah; non-admin ditolak.
**Phase:** PIC Lydia (setelah C-19 ada; C-06 untuk target buku).
**Change approval:** Lydia + Falih + Dimas (balasan) + pemilik komunitas (bila ada).

---

## Alur moderasi

```mermaid
flowchart LR
  U["User melapor"] --> R["content_reports pending"]
  R --> A{"Admin review"}
  A -->|actioned| H["review hidden/removed<br/>book taken_down<br/>topic/reply removed"]
  A -->|dismissed| K["konten tetap"]
  H --> AU["admin_audit_logs"]
  K --> AU
```