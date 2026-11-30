# B1 / 05 — Demo Data & Browser State Inventory

Fase: **B1 (audit-only)**. Tidak satu pun key/state dihapus atau diubah.

Metode: `grep -rn "localStorage\|sessionStorage"` atas `resources/js` + `resources/views` (58 kecocokan di 17 file), pembacaan `resources/js/ikapi/demo/state.js`, dan iterasi 54 modul JS. **`sessionStorage`: 0 pemakaian** di seluruh proyek.

Temuan jumlah: **22 key `localStorage` terdaftar** = 21 key pada registry `demo/state.js` + 1 key tidak terdaftar (`ikapi_publisher_session_demo`), ditambah **2 pola key dinamis** (`ikapi_rating_<slug>`, `ikapi_seed_<name>`) dan 1 key probe sesaat (`ikapi_probe`).

Registry: `resources/js/ikapi/demo/state.js:15-37` (21 key, `MUTABLE` 19 key pada `:41-47`).

---

## 1. State inventory (format wajib)

| State/key | Current storage | Schema/shape | Readers | Writers | Domain | Target backend responsibility | Migration risk |
|---|---|---|---|---|---|---|---|
| `ikapi_buyer_session_demo` | localStorage | `{id:'USR-PMB-0042', email, name, role}` | `demo/session.js:22`, `buyer/detail.js:39`, `p7/community-core.js:118` | `demo/session.js`, `p6/auth/login.js:130`, `p7/community-core.js:126,554` | Identitas | Session server (B6) | **Kritis** — seluruh identitas demo & ID pelapor |
| `ikapi_admin_session_demo` | localStorage | `{role:'admin', preview:true, email}` | `demo/session.js` | `demo/session.js`, `p9/login.js:75,92` | Identitas admin | Session + guard admin (B6/B7) | **Kritis** — semua halaman admin |
| `ikapi_publisher_session_demo` | localStorage (**tidak** di registry) | `{email, role:'publisher'}` | **tidak ada reader** | `p6/auth/login.js:137` | Identitas penerbit | Session server (B6) | Tinggi — key yatim, penanda portal penerbit tak terpakai |
| `ikapi_publisher_application_demo` | localStorage | `{name, submittedAt, status: pending/approved/rejected, reason}` | `demo/session.js:35`, `p6/auth/publisher-status.js:71` | `p6/auth/register.js:207`, `publisher-status.js:79` | Pengajuan penerbit | Tabel pengajuan + review (B2/B5) | **Kritis** — sumber status akun penerbit |
| `ikapi_publisher_status_preview` | localStorage | `{state, withReason}` | `p6/auth/publisher-status.js:71` | `publisher-status.js:79`, dihapus `:218`; `register.js:208` | Preference demo | Tidak perlu backend (alat demo) | Rendah — murni reviewer |
| `ikapi_user_profile` | localStorage | `{fullName, email, phone, avatarUrl, categories[]}` | `p6/account/profile.js:24`, `settings.js:21`, `help.js:17`, `orders/index.js:19`, `library/index.js:17`, `reviews/index.js:263` | `p6/account/profile.js:32` | Profil pembeli | Tabel/kolom profil (B2) | **Kritis** — 6 modul membacanya |
| `ikapi_user_preferences` | localStorage | `{orderStatus, events, newBooks}` | `p6/account/settings.js:85` | `settings.js:114` | Preferensi | Kolom preferensi notifikasi | Rendah–sedang |
| `ikapi_reading_prefs_demo` | localStorage | `{categories[], styles[], duration, completed}` | `p6/auth/onboarding.js:21` | `onboarding.js:29` | Profil/preferensi | Preferensi per user (B2) | Sedang — fitur tanpa UC (G-09) |
| `ikapi_rating_laskar_aksara` | localStorage | `{rating, text, date}` | `buyer/detail.js:52`, `p6/reviews/index.js:47` | `buyer/detail.js:60`; dihapus `reviews/index.js:209,250` | Ulasan | Tabel ulasan (B2) | **Kritis** — rating buku referensi |
| `ikapi_rating_<slug>` (pola) | localStorage | `{rating, text, date}` | `buyer/detail.js:25,52` | `buyer/detail.js:60` | Ulasan | Tabel ulasan | Tinggi — di luar registry; hanya beda 1 buku |
| `ikapi_user_review_history` | localStorage | `[{id,title,author,rating,comment,date,timestamp,cover}]` | `p6/reviews/index.js:41` | `reviews/index.js:61` | Ulasan | Tabel ulasan | Tinggi |
| `ikapi_book_reports_demo` | localStorage | `[{reportId,bookId,book,reporterUserId,reportType,description,status}]` | `buyer/detail.js:52` | `buyer/detail.js:60` | Moderasi | Tabel laporan (B2) | Sedang |
| `ikapi_comment_reports_demo` | localStorage | `[{reportId,commentId,reporterUserId,reasonId,details,status}]` | `buyer/detail.js:52` | `buyer/detail.js:60` | Moderasi | Tabel laporan | Sedang |
| `ikapi_comment_reactions_demo` | localStorage | `{commentId:'like'\|'dislike'}` | `buyer/detail.js:52` | `buyer/detail.js:60` | Interaksi | Tabel reaksi (opsional) | Rendah |
| `ikapi_reader_settings` | localStorage | `{theme,fontFamily,fontSize,lineHeight}` | `p6/reader/reader.js:208` | `reader.js:197` | Preferensi tampilan | Preferensi user | Rendah (presentation) |
| `ikapi_reader_bookmarks` | localStorage | `[{page,chapter,time}]` | `reader.js:289` | `reader.js:271,281` | Reading | Tabel bookmark (B2) | Tinggi |
| `ikapi_reader_pos_laskar_aksara` | localStorage | `"0"` (index halaman, string) | `reader.js:216` | `reader.js:89` | Reading | Kolom posisi baca per user+buku | Tinggi — key hardcode 1 buku |
| `ikapi_communities_demo` | localStorage | `[{id,name,focus,location,status}]` | `p7/community-core.js:118`, `p9/communities.js:65`, `p9/discussion-moderation.js:31` | `community-core.js:126`, `p9/communities.js:73` | Komunitas | Tabel komunitas | **Kritis** — ditulis buyer **dan** admin |
| `ikapi_community_topics_demo` | localStorage | `[{id,communityId,title,body,authorId,removed}]` | `community-core.js:118`, `p9/communities.js:65`, `p9/discussion-moderation.js:31` | `community-core.js:126`, `p9/discussion-moderation.js:39` | Komunitas | Tabel topik | **Kritis** |
| `ikapi_community_replies_demo` | localStorage | `[{id,topicId,authorId,body,removed}]` | idem | idem | Komunitas | Tabel balasan | **Kritis** |
| `ikapi_community_memberships_demo` | localStorage | `{userId:[communityId]}` | `community-core.js:118` | `community-core.js:126` | Komunitas | Tabel membership | Tinggi |
| `ikapi_discussion_reports_demo` | localStorage | `[{id,targetType,targetId,status}]` | `community-core.js:118`, `p9/discussion-moderation.js:31` | `community-core.js:126`, `p9/discussion-moderation.js:39` | Moderasi | Tabel laporan | Tinggi |
| `ikapi_community_seed_version` | localStorage | `"3"` (string versi seed) | `community-core.js:730` | `community-core.js:126` | Infrastruktur demo | Tidak perlu backend (diganti migration/seed) | Rendah |
| `ikapi_seed_<name>` (pola) | localStorage | string versi seed per dataset | `demo/state.js:101` (`ensureSeed`) | idem | Infrastruktur demo | Tidak perlu backend | Rendah |
| `ikapi_probe` | localStorage (ditulis lalu dihapus) | `'1'` | — | `demo/state.js:52-53` | Deteksi ketersediaan storage | Tidak perlu backend | Nihil |

---

## 2. State di luar localStorage (tetap penting)

| State | Lokasi | Bentuk | Sifat |
|---|---|---|---|
| Total keranjang & order ID sesi | `p6/checkout/cart.js:9,11,44,119` | angka; string `IKP-20261116-###` | **Hilang saat refresh**; tidak ada persistence |
| Item keranjang | `cart.blade.php:99,127` | 2 `<article data-price>` | Hardcode di markup |
| Status milik/favorit buku | `library/index.blade.php` + `library/index.js` | `data-purchased`, `data-status`, `data-favorite` | Hanya DOM (`dataset`), hilang saat refresh |
| Saldo & riwayat pencairan | `p8/finance.js:17-29,33,242-243` | objek `BASE`/`state` di memori | Hilang saat refresh |
| Seluruh data portal penerbit/admin | `p8/*.js`, `p9/*.js` (BASE arrays) | array/objek hardcode di modul | Duplikat dari `publisher.json`/`admin.json` |
| Data server→browser | `window.IKAPI_P6_DATA`, `window.IKAPI_P7`, `window.IKAPI_P9` | JSON inline `@json(...)` di 11 view | Read-only, per halaman |
| Data katalog | `<script id="catalog-data" type="application/json">` | JSON inline | Read-only |
| Notifikasi/toast | `demo/notice.js`, `toast.js`, `buyer/toast.js` | DOM transient | Tak perlu dimigrasi |

---

## 3. Ownership per state (format wajib)

| # | State | Definisi | Seed/default | Struktur | Pembaca | Penulis | Domain owner | PIC bergantung | Pengganti backend | Risiko bila dihapus dini |
|---|---|---|---|---|---|---|---|---|---|---|
| 1 | `ikapi_buyer_session_demo` | `state.js:16` | dibuat saat login demo | objek | session, detail, community | login, community | Identity | Fadli, Falih, Lydia, semua | Session server | Semua halaman akun & komunitas kehilangan identitas |
| 2 | `ikapi_admin_session_demo` | `state.js:17` | login admin | objek | session | login admin | Identity | Devina, Lydia | Session + guard | Portal admin terbuka/tertutup tanpa aturan |
| 3 | `ikapi_publisher_session_demo` | `login.js:137` | login publisher | objek | — | login | Identity | Fadli, Dimas | Session server | Nihil (tak dibaca) |
| 4 | `ikapi_publisher_application_demo` | `state.js:18` | register publisher | objek | session, status page | register, status | Publisher | Fadli, Devina, Dimas | Tabel pengajuan | Status penerbit demo hilang |
| 5 | `ikapi_publisher_status_preview` | `state.js:19` | chip demo | objek | status page | status page | UI demo | Devina | Tidak perlu | Reviewer kehilangan state demo |
| 6 | `ikapi_user_profile` | `state.js:20` | `DEFAULT_PROFILE` | objek | 6 modul | profile | Profil | Fadli, Aprila, Devina, Falih | Kolom/tabel profil | Identitas tampilan (nama/avatar) hilang di 6 halaman |
| 7 | `ikapi_user_preferences` | `state.js:21` | false/true | objek | settings | settings | Preferensi | Fadli | Kolom preferensi | Preferensi notifikasi hilang |
| 8 | `ikapi_reading_prefs_demo` | `state.js:22` | wizard | objek | onboarding | onboarding | Preferensi | (tanpa PIC) | Preferensi user | Onboarding tak berguna |
| 9 | `ikapi_rating_laskar_aksara` | `state.js:23` | dari detail | objek | detail, reviews | detail, reviews | Ulasan | Falih | Tabel ulasan | Rating demo hilang |
| 10 | `ikapi_rating_<slug>` | `detail.js:25` | — | objek | detail | detail | Ulasan | Falih | Tabel ulasan | Sama |
| 11 | `ikapi_user_review_history` | `state.js:24` | `reviews.json` | array | reviews | reviews | Ulasan | Falih | Tabel ulasan | Riwayat ulasan hilang |
| 12 | `ikapi_book_reports_demo` | `state.js:25` | — | array | detail | detail | Moderasi | Falih, Lydia | Tabel laporan | Antrean laporan buku kosong |
| 13 | `ikapi_comment_reports_demo` | `state.js:26` | — | array | detail | detail | Moderasi | Falih, Lydia | Tabel laporan | idem |
| 14 | `ikapi_comment_reactions_demo` | `state.js:27` | — | objek | detail | detail | Interaksi | Falih | Tabel reaksi | Like/dislike hilang |
| 15 | `ikapi_reader_settings` | `state.js:28` | light/serif/18px | objek | reader | reader | Reading | Falih | Preferensi user | Tema/font reset |
| 16 | `ikapi_reader_bookmarks` | `state.js:29` | 2 bookmark | array | reader | reader | Reading | Falih | Tabel bookmark | Bookmark hilang |
| 17 | `ikapi_reader_pos_laskar_aksara` | `state.js:30` | `"0"` | string | reader | reader | Reading | Falih | Kolom posisi | Posisi baca hilang |
| 18 | `ikapi_communities_demo` | `state.js:31` | `community-seed.json` | array | community, admin | community, admin | Komunitas | **tanpa PIC**, Lydia | Tabel komunitas | Direktori & moderasi kosong |
| 19 | `ikapi_community_topics_demo` | `state.js:32` | seed 6 topik | array | community, admin | community, admin | Komunitas | tanpa PIC, Lydia | Tabel topik | Diskusi hilang |
| 20 | `ikapi_community_replies_demo` | `state.js:33` | seed 8 balasan | array | community, admin | community, admin | Komunitas | tanpa PIC, Lydia | Tabel balasan | Balasan hilang |
| 21 | `ikapi_community_memberships_demo` | `state.js:34` | `{userId:[communityId]}` | objek | community | community | Komunitas | tanpa PIC | Tabel membership | Join/leave reset |
| 22 | `ikapi_discussion_reports_demo` | `state.js:35` | — | array | community, admin | community, admin | Moderasi | Lydia | Tabel laporan | Antrean moderasi kosong |
| 23 | `ikapi_community_seed_version` | `state.js:36` | `"3"` | string | community | community | Infrastruktur | — | Migration/seed | Seed bisa menimpa data bila versi hilang |
| 24 | `ikapi_seed_<name>` | `state.js:101` | versi | string | state layer | state layer | Infrastruktur | — | Seed idempoten | Duplikasi seed |
| 25 | `ikapi_probe` | `state.js:52` | `'1'` | string | — | state layer | Infrastruktur | — | — | Nihil |

---

## 4. Klasifikasi business-critical vs presentation

**Business-critical (harus pindah ke DB/session):**
`ikapi_buyer_session_demo`, `ikapi_admin_session_demo`, `ikapi_publisher_application_demo`, `ikapi_user_profile`, `ikapi_rating_*`, `ikapi_user_review_history`, `ikapi_book_reports_demo`, `ikapi_comment_reports_demo`, `ikapi_reader_bookmarks`, `ikapi_reader_pos_laskar_aksara`, `ikapi_communities_demo`, `ikapi_community_topics_demo`, `ikapi_community_replies_demo`, `ikapi_community_memberships_demo`, `ikapi_discussion_reports_demo`, `ikapi_reading_prefs_demo` (preferensi pembeli terkait personalisasi).

**Presentation/preference (boleh tetap lokal atau pindah sebagai preferensi):**
`ikapi_reader_settings`, `ikapi_user_preferences`, `ikapi_publisher_status_preview`.

**Infrastruktur demo (hapus saat backend aktif):**
`ikapi_community_seed_version`, `ikapi_seed_*`, `ikapi_probe`.

**Tidak ada di storage sama sekali tetapi business-critical:** keranjang, total, order, status pembayaran, kepemilikan buku, saldo/pencairan penerbit. Semuanya hilang saat refresh — ini yang harus dibangun, bukan dimigrasikan.

---

## 5. Temuan penting

| # | Temuan | Bukti | Dampak |
|---|---|---|---|
| S1 | Klaim “satu pemilik key, halaman tidak menyentuh localStorage” **tidak sepenuhnya benar** | `foundation.blade.php:134` mengklaim itu; tetapi 17 modul memanggil `localStorage` langsung (mis. `orders/index.js:19`, `library/index.js:17`, `reviews/index.js:41`, `reader.js:197`), dan `login.js:130-137` menulis key di luar registry | Migrasi state rawan terlewat |
| S2 | Key `ikapi_publisher_session_demo` di luar registry dan tanpa reader | `login.js:137`; grep reader kosong | Portal penerbit tidak pernah benar-benar memakai sesi itu |
| S3 | 5 key komunitas ditulis oleh **buyer dan admin** | `p9/communities.js:73`, `p9/discussion-moderation.js:39` vs `community-core.js:126` | Konflik kepemilikan; siapa pun bisa mengubah data lintas peran |
| S4 | Rating `ikapi_rating_<slug>` dinamis, hanya 1 buku yang punya key tetap | `detail.js:25`; `ikapi_rating_laskar_aksara` di registry | Skema ulasan harus per buku, bukan key tetap |
| S5 | Data portal penerbit/admin **diduplikasi** di modul JS, tidak membaca `publisher.json`/`admin.json` | `p8/orders.js:18-47`, `p8/finance.js:17-29`, `p8/reviews.js:17-54`, `p8/settings.js:17-26`, `p8/invoice.js:14-30`, `p9/dashboard.js:17-30`, `p9/users.js:17-43`, `p9/catalog.js:17-37`, `p9/review-moderation.js:18-41`, `p9/monitoring.js:18-31`, `p9/payouts.js:19-45`, `p9/communities.js:18-53` | Dua sumber kebenaran; perubahan fixture tidak memengaruhi halaman |
| S6 | Fee platform 10% ada di invoice, tetapi checkout menulis “Gratis” | `p8/invoice.js:14-30` (`fee rate 10%`) vs `cart.blade.php:169-170` | Kontradiksi aturan uang (G-13) |
| S7 | `ikapi_user_profile` dibaca 6 modul dengan duplikasi `syncGlobalIdentity` | 5 modul menyalin fungsi identik (`profile/settings/help/orders/library`) | Kandidat helper bersama di B9 |
| S8 | Chatbot punya dua implementasi ~400 baris identik | `buyer/chatbot-widget.js` vs `p6/help/chatbot.js` | Duplikasi logika |
| S9 | Data user bisa dirender lewat `innerHTML` tanpa escape di riwayat ulasan | `p6/reviews/index.js:87-120` (`${r.comment}`) | **XSS tersimpan** saat backend menyimpan teks user (lihat doc 13) |
| S10 | Belum ada `sessionStorage` sama sekali | grep 0 | Tidak ada state sesi-per-tab yang perlu dimigrasi |

---

## 6. Catatan migrasi

- B1 **tidak** menghapus key apa pun. Penghapusan hanya boleh terjadi setelah fitur pengganti lolos uji (risiko di kolom terakhir tabel §1).
- Urutan aman: session/auth → profil → ulasan → bookmark/posisi → komunitas → laporan. Cart, order, payment, library ownership **tidak dimigrasikan** karena memang belum ada state-nya; harus dibangun dari nol.
- `ikapi_reading_prefs_demo` dan `ikapi_community_*` berada di domain tanpa pemilik jelas (doc 12: G-01, G-09) — jangan dihapus sebelum kepemilikan ditetapkan.