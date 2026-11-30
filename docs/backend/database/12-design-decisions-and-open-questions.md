# B2 / 12 — Design Decisions & Open Questions

Status: `Confirmed` (dapat diimplementasikan), `Proposed` (desain dipilih, menunggu review ringan), `Provisional` (struktur ada, bisa berubah), `Requires approval` (keputusan bisnis), `Deferred` (belum dirancang), `Blocked` (ownership/requirement).

---

## 1. Decision register

| ID | Topic | Options considered | Selected / proposed | Rationale | Evidence | Impacted PIC | Status |
|---|---|---|---|---|---|---|---|
| D-01 | Model role | (a) `users.role` tunggal; (b) tabel `roles` + pivot multi-role | **(a) satu role per akun** | ERD lama 1:1 akun↔profil peran; frontend menyimpan satu `role` di sesi demo | B1 `03`, `07`; ERD `AKUN_LOGIN` | Semua (utama Fadli) | **Proposed** |
| D-02 | Profil per peran | (a) semua kolom di `users`; (b) tabel profil terpisah | **(b) `buyer_profiles` + `publisher_profiles`** | Kolom role-specific & lifecycle approval berbeda | B1 `06` §6; ERD | Fadli, Dimas, Devina | Proposed |
| D-03 | Approval penerbit | (a) kolom status saja; (b) status + histori | **(b) `publisher_profiles.status` + `publisher_verifications`** | UC-40 menuntut alasan & log; audit keputusan | UC-40; `publisher-status.js` | Devina, Dimas, Fadli | Proposed |
| D-04 | Status akun vs approval | digabung vs dipisah | **Dipisah** (`users.status` vs `publisher_profiles.status`) | Akun nonaktif ≠ pengajuan belum disetujui | UC-40 vs UC-28 | Fadli, Devina | Confirmed |
| D-05 | Kategori buku | (a) satu `genre`; (b) many-to-many | **(b) `book_categories` + `is_primary`** | UI mendukung filter multi-kategori | B1 C-17; `catalog.json` | Vayola, Dimas, Lydia | Proposed |
| D-06 | Payment attempts | (a) 1:1 order↔payment; (b) 1:N attempts | **(b) `payments` 1:N + `merchant_reference` unik** | Retry di BPMN TO-BE; status terpisah dari order | B1 `08`; BPMN | Ghazy | Proposed |
| D-07 | Library vs entitlement | dua tabel vs satu | **Satu `book_entitlements`** | Menghindari dua sumber ownership | B1 `06`, `07`; ERD bookmark→detail order | Devina, Falih | Confirmed |
| D-08 | Invoice | tabel invoice vs derived | **Derived dari order + payment** | Tidak ada lifecycle invoice terpisah di requirement | UC-22/35; B2 §16 | Devina, Dimas | Proposed |
| D-09 | Earnings | ledger umum vs satu baris per item | **`publisher_earnings` UNIQUE(order_item_id)** | Mencegah pencatatan ganda tanpa sistem akuntansi penuh | B1 `08`; UC-31/34 | Dimas, Lydia | Proposed |
| D-10 | Rekening pencairan | referensi FK vs snapshot | **Snapshot di `withdrawals`** | Histori tetap akurat saat rekening berubah | B2 §10; UC-36/44 | Dimas, Lydia | Confirmed |
| D-11 | Bentuk ulasan | (a) 1 rating; (b) 4 dimensi; (c) keduanya | **(a) 1 rating 1–5 + komentar; 4 dimensi ditunda** | Frontend hanya 1 bintang; dokumen meminta 4 skala | UC-20 vs `partials/buyer/books/rating.blade.php` | Falih | **Requires approval** |
| D-12 | Platform fee | 0%, 10% (fixture invoice), lain | **Belum ditetapkan**; kolom fee default 0/NULL | Tiga sumber bertentangan | Proposal; `p8/invoice.js`; `cart.blade.php:169` | Ghazy, Dimas, Lydia | **Requires approval** |
| D-13 | Minimum & jadwal pencairan | nilai tetap vs kebijakan | Kolom siap; nilai **belum** | UI memakai 100.000 (bukan requirement) | `finance.js:14`; UC-36 | Dimas, Lydia | **Requires approval** |
| D-14 | Pengunggah bukti transfer | admin vs penerbit | **Belum**; `proof_path` disiapkan | Dokumen vs UI bertentangan | UC-45; `admin/payouts.blade.php:217` | Lydia, Dimas | **Requires approval** |
| D-15 | Efek status akun | blokir login vs hanya UI | **Blokir login & akses** (rekomendasi) | UC-40 mensyaratkan aktif/nonaktif bermakna | UC-40; B1 G-26 | Fadli, Devina | Requires approval |
| D-16 | Satu ulasan per buku | berulang vs unik | **UNIQUE(user_id, book_id)** | Mencegah spam & ganda | UC-20; B1 `05` | Falih | Proposed |
| D-17 | Refund / pencabutan entitlement | tidak ada vs ada | **Belum**; kolom revocation siap | Tidak ditemukan requirement refund | B1 G-24 | Ghazy, Devina | **Requires approval** |
| D-18 | Kapan earning `available` | langsung vs jeda | **Belum**; `available_at` siap | Memengaruhi saldo & pencairan | B2 §17; B1 BR-33 | Dimas, Lydia | Requires approval |
| D-19 | Laporan konten | 1 tabel polymorphic vs per-jenis | **Satu `content_reports`** | Empat jenis berbagi lifecycle | B1 `05` (4 key laporan) | Lydia, Falih | Proposed |
| D-20 | Alamat pembeli | ada vs tidak | **Nullable `address`** | UC-03 menyebut alamat; UI menghapus field | B1 C-25/HANDOFF §4L | Fadli | Requires approval |
| D-21 | Guest cart | didukung vs tidak | **Tidak** (cart butuh login) | UC-09 pra-syarat login | UC-09 | Falih | Proposed |
| D-22 | Kuantitas e-book | 1 vs bebas | **Kolom `quantity`, aturan e-book = 1** | UC-10 menyebut kuantitas; lisensi digital tunggal | UC-10; `cart.blade.php` | Falih, Ghazy | Proposed |
| D-23 | Soft delete | global `deleted_at` vs status | **Tanpa soft delete global**; status lifecycle | Menghindari unique/index rumit & histori hilang | B2 §22 | Semua | Proposed |
| D-24 | Parent reply satu topik | FK saja vs validasi | **Validasi aplikasi** (+self FK) | FK tidak bisa menjaga invariant lintas kolom | B2 §20 | (komunitas) | Provisional |
| D-25 | Representasi uang | float vs decimal vs integer | **Integer rupiah** | IDR tanpa sen; hindari float | B1 semua harga integer | Semua | Confirmed |
| D-26 | Identifier | UUID vs auto-increment | **BIGINT + identifier bisnis terpisah** | Monolit Laravel/MySQL; sederhana | B2 §8.2 | Semua | Confirmed |
| D-27 | Timezone | lokal vs UTC | **UTC simpan, Asia/Jakarta tampil** | Konsistensi lintas PIC | B2 §8.5 | Semua | Proposed |
| D-28 | Audit admin | tanpa vs tabel | **`admin_audit_logs`** | UC-40/41/44 butuh jejak | UC-40 | Devina, Lydia | Proposed |
| D-29 | Komunitas | desain penuh vs ditunda | **Schema provisional, ownership blocked** | Domain ada di prototype tanpa UC/PIC | B1 G-01 | Lydia? | **Blocked** |
| D-30 | Riwayat dilihat | tabel vs defer | **Deferred** | Fitur dihapus dari prototype | B1 G-05; UC-27 | Vayola | Deferred |
| D-31 | Registrasi event | tabel vs defer | **Deferred** | Tidak ada UC/aturan | BR-43 | Lydia | Deferred |
| D-32 | Notifikasi email | tabel vs queue mail | **Tanpa tabel** (queue+mail) | Laravel sudah menyediakan | B1 G-11 | Fadli/B6 | Deferred |
| D-33 | Satu balasan penerbit per ulasan | many vs one | **UNIQUE(review_id)** | UI hanya satu balasan | UC-38; `p8/reviews.js` | Dimas | Proposed |

---

## 2. Open questions dan dampaknya

| # | Pertanyaan | Sumber | Domain terdampak | Blocker? |
|---|---|---|---|---|
| Q-01 | Fee platform berapa? | Proposal vs invoice 10% vs checkout “Gratis” | earnings, order total | **Blokir nilai**, bukan struktur |
| Q-02 | Minimum pencairan? | UI 100.000 (bukan requirement) | withdrawals | Blokir validasi |
| Q-03 | Pengunggah bukti transfer? | UC-45 vs UI | withdrawals, policy | Blokir alur Lydia |
| Q-04 | Ulasan 4 dimensi atau 1 rating? | UC-20 vs UI | reviews | **Blokir schema reviews final** |
| Q-05 | Earning available langsung atau jeda? | Tidak ada | earnings, saldo | Blokir saldo |
| Q-06 | Refund/revocation? | Tidak ada | entitlement, order | Blokir fitur, bukan schema |
| Q-07 | Akun nonaktif blokir login? | UC-40 tidak rinci | users, auth | Blokir B6/B7 |
| Q-08 | Alamat pembeli diperlukan? | UC-03 vs UI | buyer_profiles | Ringan |
| Q-09 | Siapa pemilik komunitas? | B1 G-01 | communities (4 tabel) | **Blokir implementasi tabel** |
| Q-10 | Riwayat dilihat masih berlaku? | UC-27 vs fitur dihapus | book_view_histories | Blokir 1 tabel |
| Q-11 | Pendaftaran event? | UI tombol, tanpa UC | event_registrations | Blokir 1 tabel |
| Q-12 | Satu akun boleh multi-role? | ERD 1:1 vs tidak ada pernyataan | users, roles | **Blokir struktur identity** |
| Q-13 | Retry pakai order sama? | BPMN loop | payments | Sudah diakomodasi (1:N) |
| Q-14 | Order multi-penerbit? | Fixture & ERD diam | order_items | Sudah diakomodasi (publisher per item) |
| Q-15 | Verifikasi buku pra-terbit? | BPMN TO-BE | books status | Tidak blokir (bisa tambah status) |

---

## 3. Dampak terhadap readiness

- **Tidak memblokir B3:** Q-01, Q-02, Q-05, Q-08, Q-13, Q-14, Q-15 (nilai/validasi, struktur sudah ada).
- **Memblokir sebagian B3/B4:** Q-04 (reviews), Q-07 (auth behaviour), Q-03 (withdrawal flow).
- **Memblokir implementasi domain:** Q-09 (komunitas), Q-10/Q-11 (tabel deferred).
- **Memblokir final identity:** Q-12.

B2 tetap dapat diserahkan karena struktur inti tidak bergantung pada nilai bisnis yang belum ada; yang belum final diberi label eksplisit di `B2-HANDOFF.md` §E/M.