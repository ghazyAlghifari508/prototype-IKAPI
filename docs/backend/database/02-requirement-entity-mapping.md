# B2 / 02 — Requirement-to-Entity Mapping

Sumber requirement: B1 (`03-use-case-mapping.md`, `06-database-foundation-audit.md` §6, `12-requirement-gaps.md`, `13-business-rules-and-security.md`). Status B1: `READY FOR B2 WITH NON-BLOCKING OPEN QUESTIONS`.
Design decision: `Retain existing`, `Create new`, `Merge`, `Derive through query`, `Configuration only`, `Browser preference only`, `Deferred`, `Requires business decision`.

---

## 1. Matriks keputusan entitas

| Entity candidate | Supporting requirement | Related UC | PIC | Persistence required | Design decision | Rationale |
|---|---|---|---|---|---|---|
| User / identity | Registrasi, login, role, status akun | UC-01, 02, 03, 28, 29, 39, 40 | Fadli, Devina | Ya | **Retain existing + add columns** (`role`, `status`) | Tabel `users` sudah ada; tambahan additive di B4 (D-01) |
| Buyer profile | Profil pembeli (nama, telepon, avatar, alamat) | UC-03 | Fadli | Ya | **Create new** `buyer_profiles` (1:1 users) | Lifecycle berbeda dari kredensial; kolom role-specific (D-02) |
| Reading preferences | Onboarding preferensi bacaan | — (di luar UC, G-09) | Tanpa PIC | Ya (provisional) | **Create new** `reading_preferences` + `reading_preference_categories` (provisional) | State tersimpan (`ikapi_reading_prefs_demo`) tetapi ownership belum ada |
| Publisher profile | Profil penerbit + nomor anggota IKAPI + status approval | UC-28, 30, 40 | Dimas, Devina, Fadli | Ya | **Create new** `publisher_profiles` (1:1 users) | Profil & approval hanya relevan bagi penerbit (D-02/D-03) |
| Publisher verification history | Riwayat keputusan approve/reject + alasan | UC-40 | Devina | Ya | **Create new** `publisher_verifications` | Audit keputusan diperlukan; bukan sekadar status saat ini (D-03) |
| Publisher bank account | Rekening pencairan (bisa berubah) | UC-30, 36, 44 | Dimas, Lydia | Ya | **Create new** `publisher_bank_accounts` | Data sensitif + perubahan butuh verifikasi (D-10) |
| Book | Katalog, kelola buku, detail, preview | UC-04, 05, 06, 08, 32, 33, 41 | Dimas, Vayola, Lydia | Ya | **Create new** `books` | Entitas inti katalog; snapshot harga di order item |
| Category | Filter kategori & kategori buku | UC-04, 21, 32 | Vayola, Dimas | Ya | **Create new** `categories` + `book_categories` | UI mendukung multi-filter; ERD lama hanya `genre` (C-17, D-05) |
| Book asset (cover/file) | Sampul, cuplikan, file e-book privat | UC-08, 18, 32 | Dimas, Falih | Ya (path saja) | **Create columns on `books`** (`cover_path`, `preview_path`, `file_path`) | File di storage, bukan BLOB; full file wajib privat (B2 §11) |
| Book view history | Riwayat terakhir dilihat | UC-27 | Vayola | Tidak pasti | **Deferred** | Fitur dihapus dari prototype; requirement belum jelas (B1 G-05) |
| Cart | Keranjang belanja per user | UC-09, 10 | Falih | Ya | **Create new** `carts` (1 per user) | Keranjang saat ini tidak punya persistence (B1 05) |
| Cart item | Item keranjang | UC-09, 10 | Falih, Ghazy | Ya | **Create new** `cart_items` (unique cart+book) | Sumber data bersama cart→checkout |
| Order | Pesanan checkout | UC-11, 14, 16, 17, 43 | Ghazy, Aprila, Lydia | Ya | **Create new** `orders` | Sumber tunggal transaksi (D-06) |
| Order item | Baris pesanan + snapshot harga/penerbit | UC-11, 34, 35, 31 | Ghazy, Dimas, Devina | Ya | **Create new** `order_items` | Mendukung multi-publisher & laporan penjualan |
| Payment attempt | Percobaan pembayaran (retry, expire, gagal) | UC-12, 13, 15 | Ghazy | Ya | **Create new** `payments` | Status pembayaran terpisah dari order (D-06) |
| Payment notification | Bukti callback gateway + idempotency | UC-13 | Ghazy | Ya | **Create new** `payment_notifications` | Dedupe & audit callback; field gateway provisional |
| Invoice | Bukti transaksi PDF | UC-22, 35 | Devina, Dimas | Tidak (derived) | **Derive through query** | Dapat dihasilkan dari order + order item + payment (D-08) |
| Library / entitlement | Hak baca buku setelah lunas | UC-18, 23, 24 | Devina, Falih, Aprila | Ya | **Create new** `book_entitlements` (merge library+entitlement) | Satu sumber ownership (D-07) |
| Reading progress | Posisi baca terakhir | UC-18 | Falih | Ya | **Create new** `reading_progress` (unique user+book) | Menggantikan `ikapi_reader_pos_*` |
| Bookmark | Penanda halaman | UC-19 | Falih | Ya | **Create new** `bookmarks` (unique user+book+posisi) | Menggantikan `ikapi_reader_bookmarks` |
| Review | Ulasan + rating buku | UC-07, 20 | Falih | Ya | **Create new** `reviews` (unique user+book) | Syarat pembelian lewat policy B7 |
| Review reply | Balasan penerbit | UC-38 | Dimas | Ya | **Create new** `review_replies` (unique review) | Satu balasan per ulasan (D-33) |
| Content report | Laporan buku/ulasan/topik/balasan | UC-42, 41 | Falih, Lydia | Ya | **Create new** `content_reports` (polymorphic) | Empat jenis laporan berbagi lifecycle (B1 05) |
| Admin audit log | Jejak tindakan admin (approve, take down, pencairan) | UC-40, 41, 44 | Devina, Lydia | Ya | **Create new** `admin_audit_logs` | Bukti aksi administratif lintas domain |
| Publisher earning | Pendapatan per item terjual | UC-31, 34, 36, 44 | Dimas, Lydia | Ya | **Create new** `publisher_earnings` (unique order item) | Mencegah pencatatan ganda (D-09) |
| Withdrawal | Pengajuan pencairan + snapshot rekening | UC-36, 37, 44, 45 | Dimas, Lydia, Aprila | Ya | **Create new** `withdrawals` | Saldo reserved & status machine (D-10) |
| Withdrawal history | Riwayat transisi status pencairan | UC-44, 45 | Lydia | Ya | **Create new** `withdrawal_status_histories` | Audit keputusan & alasan penolakan |
| Event / agenda | Agenda literasi + rundown | UC-25, 46 | Lydia, Aprila | Ya | **Create new** `events` | Atribut berbeda dari artikel (B2 §19) |
| News article | Berita literasi | UC-25, 46 | Lydia, Aprila | Ya | **Create new** `news_articles` | Lifecycle & atribut berbeda dari event |
| Event registration | Pendaftaran peserta event | — (UI punya tombol, BR-43 unresolved) | Lydia | Tidak pasti | **Deferred** | Belum ada UC/aturan; jangan mengarang |
| Community | Direktori komunitas | Di luar 46 UC (G-01) | **Tanpa PIC** | Ya (provisional) | **Create new** `communities` (provisional) | Domain ada di prototype; ownership unresolved |
| Community member | Keanggotaan komunitas | idem | Tanpa PIC | Ya (provisional) | **Create new** `community_members` | Menggantikan `ikapi_community_memberships_demo` |
| Community topic | Topik diskusi | idem | Tanpa PIC | Ya (provisional) | **Create new** `community_topics` | Menggantikan `ikapi_community_topics_demo` |
| Community reply | Balasan bertingkat | idem | Tanpa PIC | Ya (provisional) | **Create new** `community_replies` (`parent_reply_id`) | Menggantikan `ikapi_community_replies_demo` |
| Notification / email | Email reset, approval, status akun | UC-40, BR-39 | Tanpa PIC | Tidak | **Configuration only / Deferred** | Tidak ada tabel; memakai queue + mail Laravel (B6) |
| Session/cache/jobs | Infrastruktur framework | — | — | Sudah ada | **Retain existing** | Tidak diubah pada B2 |
| Shopping-cart totals, sales charts, dashboard KPIs | Angka tampilan | UC-31, 43 | Dimas, Lydia | Tidak | **Derive through query** | Agregasi dari orders/earnings, bukan tabel statistik |
| Payment methods | 7 tombol metode | UC-12 | Ghazy | Tidak | **Configuration only** | Sumber kebenaran = konfigurasi gateway/ aplikasi; tidak perlu tabel |

---

## 2. Ringkasan keputusan

| Keputusan | Jumlah |
|---|---|
| Retain existing (framework) | 8 tabel |
| Create new (bisnis) | 31 tabel |
| Derive through query | 2 konsep (invoice, statistik) |
| Configuration only | 2 konsep (payment methods, mail) |
| Browser preference only | 0 (preferensi baca tetap disimpan; preferensi UI tidak) |
| Deferred | 3 (book view history, event registration, notifikasi email tabel) |
| Requires business decision | Fee (D-12), bentuk ulasan (D-11), multi-role (D-01), multi-publisher (lihat D-06 catatan) |

Daftar 32 tabel bisnis ada di `03-schema-design.md`; alasan per kolom di `04-data-dictionary.md`.

---

## 3. Koreksi terhadap B1

Tidak ada temuan B1 yang dibantah. Dua angka fixture di B1 dikonfirmasi ulang: `books.json` berisi **27 baris** (12 di antaranya `sources: catalog`), `catalog.json` `facets` berisi 4 kategori & 4 penerbit. Ini memengaruhi seed B8, bukan schema.

Satu koreksi label: B1 `06` §6 menyebut entitas “Book assets/file” — pada B2 diputuskan sebagai **kolom path pada `books`**, bukan tabel terpisah, karena tidak ada kebutuhan lifecycle file mandiri (satu file aktif per buku).