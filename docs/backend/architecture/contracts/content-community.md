# Contracts — Literacy Content & Community

D11 Content (Lydia) dan D12 Community (**unassigned, provisional**).

---

## C-22 — LiteracyContentQuery

| Field | Isi |
|---|---|
| **Contract ID** | C-22 |
| **Status** | Final |
| **Provider** | D11 — Lydia |
| **Consumers** | Aprila (agenda & berita), publik, admin (mutasi) |
| **Purpose** | Satu sumber konten literasi (event & artikel) untuk publik dan admin |

**Business operation:** publik membaca konten published; admin membuat/mengubah/menerbitkan/mengarsipkan.

### Inputs / Outputs

| Operasi | Input | Output |
|---|---|---|
| List publik | `type` (event\|news), `status=published`, filter tanggal/kategori, page | ringkasan: slug, title, excerpt/description, cover, starts_at/published_at |
| Detail publik | `slug` | konten lengkap published |
| Admin list | `status`, filter | semua status |
| Admin mutasi | field event/artikel (lihat B2 `04`) | record tersimpan |

**Preconditions:** publik tanpa auth; admin role admin.
**Authorization:** publik hanya `status='published'`; mutasi admin.
**Invariants:** slug unik; `events.ends_at >= starts_at`; draft tidak tampil publik; artikel & event terpisah (B2 §10); tidak ada tabel konten duplikat untuk admin vs publik.
**Transitions:** `draft → published → archived`; `published → draft` (unpublish).
**Data written:** `events`, `news_articles` (+ audit untuk aksi admin bila mengubah status).
**Side effects:** listing publik berubah.
**Transaction boundary:** satu record per operasi.
**Concurrency:** edit bersamaan → last-write-wins; tidak ada lock.
**Idempotency:** update idempoten; create slug unik.

**Failure:** `404` slug tidak ada/draft untuk publik; `403` non-admin; `422` validasi jadwal.
**Independent development:** seed 3 event + 3 artikel (campuran status).
**Tests:** draft tidak tampil; jadwal invalid ditolak; slug unik.
**Phase:** PIC Lydia (+ Aprila konsumsi).
**Change approval:** Lydia + Aprila.

---

## C-23 — CommunityCapability

| Field | Isi |
|---|---|
| **Contract ID** | C-23 |
| **Status** | **PROVISIONAL / BLOCKED** — tidak ada PIC resmi (B1 G-01) |
| **Provider** | D12 Community — **unassigned** |
| **Consumers** | Publik, member, admin moderasi (Lydia) |
| **Purpose** | Direktori komunitas, membership, topik, balasan nested, laporan |

> **Tidak boleh diimplementasikan** sampai pemilik domain ditetapkan. Kontrak ini menetapkan *bentuk* agar B4/B5 tidak mengunci desain salah, tetapi statusnya bukan komitmen implementasi.

### Kapabilitas yang dirancang

| Operasi | Input | Output | Catatan |
|---|---|---|---|
| List komunitas | filter fokus/status | komunitas aktif | publik |
| Detail komunitas | `slug` | profil + jumlah topik/member | publik |
| Check membership | user, community | bool + status | — |
| Join/leave | user, community | membership status | login |
| List topik | community, sort/paging | topik published | publik |
| Create topik | community, title, body | topik | **hanya member** (ditegakkan server) |
| Detail topik | community+topic | topik + replies tree | publik |
| Balas topik/balasan | topic/reply, body | reply | member |
| Lapor konten | target topic/reply, reason | report | login, C-21 |
| Moderasi | report/aksi | status konten | admin |

### Invariants
- Satu keanggotaan per `(community_id, user_id)`; join ulang = update status.
- `community_replies.parent_reply_id` harus berada pada **topik yang sama** — application-level (I-13, D-24).
- Tidak ada siklus parent; kedalaman dibatasi aplikasi.
- Konten dihapus = `status='removed'`, bukan `DELETE` (audit).
- UGC dirender escaped (`textContent`/`{{ }}`), tidak pernah `innerHTML` mentah.
- Forum **tidak** menjadi jalur akses buku.

### Authorization
- Baca: publik; tulis: buyer login + membership; moderasi: admin.
- **Belum ada pemilik** untuk memutuskan policy final.

### Data read/written
`communities`, `community_members`, `community_topics`, `community_replies`, `content_reports` (provisional).

### Failure
`403 not_member` saat create topik/balas; `404` id tidak cocok; `409 duplicate_membership` dicegah upsert; `422` konten kosong.

### Independent development
Seed 3 komunitas/6 topik/8 balasan/2 laporan (B2 `11`) — tetapi hanya setelah owner ditetapkan; sampai itu, halaman tetap demo (B3 07).
**Tests (bila disetujui):** non-member tidak bisa membuat topik; parent lintas topik ditolak; esc XSS; moderasi menyembunyikan.
**Phase:** Deferred.
**Change approval:** pemilik domain (belum ada) + Lydia (moderasi).

---

## Dampak ownership gap

| Aspek | Status | Dampak |
|---|---|---|
| Domain owner | **tidak ada** | Tidak ada yang boleh menulis controller/service final |
| Schema | provisional (B2) | B4 menunda create tabel |
| UI | tetap demo (`localStorage`) | Jangan dihapus sampai ada pengganti |
| Moderasi | Lydia punya halaman admin | Butuh kontrak data dari pemilik domain |
| Roadmap | B1 `12` G-01 | Keputusan pemilik/prduk diperlukan sebelum B4 |

Tidak ada anggota yang ditugaskan pada domain ini oleh B3 (B3 §22.3).