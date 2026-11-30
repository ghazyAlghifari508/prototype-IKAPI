# B1 / 13 — Business Rules & Security

Fase: **B1 (audit-only)**. Membedakan tegas: aturan yang **terdokumentasi**, yang **teramati di frontend**, yang **disimpulkan**, dan yang **belum diputuskan**.

Status: `Documented`, `Observed in frontend`, `Inferred`, `Proposed`, `Unresolved`.

---

## 1. Register aturan bisnis

| Rule ID | Domain | Business rule / pertanyaan | Status | Evidence | Affected PIC | Required decision |
|---|---|---|---|---|---|---|
| BR-01 | Identity | Satu akun boleh punya lebih dari satu role? | **Unresolved** | ERD: `AKUN_LOGIN` 1:1 dengan tiap profil (`PELANGGAN`/`PENERBIT`/`ADMINISTRATOR`/`PENULIS`); frontend memakai `role` tunggal di session demo (`login.js:130-140`) | Fadli, Devina, Dimas | Ya — B2 |
| BR-02 | Identity | Email unik saat registrasi | **Documented** | DOCX UC-01 langkah 3–4 + alternate 3.a.2; UI hanya cek nilai hardcode (`register.js:24`) | Fadli | Tidak |
| BR-03 | Identity | Penerbit hanya bisa login/menjual setelah disetujui admin | **Documented** | DOCX UC-29 langkah 3 & alternate 3.a.2; UC-28 status “Menunggu Approval”; UI `publisher-status.js` state `pending/approved/rejected` | Fadli, Devina, Dimas | Tidak (implementasi B6/B7) |
| BR-04 | Identity | Akun nonaktif tidak bisa login / akses ditolak | **Unresolved** | UC-40 menyebut aktif/nonaktif; tidak ada definisi efek; `config/auth.php` tanpa aturan | Devina, Fadli | Ya — B6 (G-26) |
| BR-05 | Identity | Logout harus mengakhiri sesi | **Unresolved (belum ada implementasi)** | Link “Keluar Akun” hanya menuju `/masuk`; session demo tetap (`profile.blade.php:94`) | Fadli | Ya — B6 |
| BR-06 | Auth | Lupa sandi mengirim tautan reset | **Documented** | DOCX UC-03/flow reset; UI hanya toast (`forgot-password.js`) | Fadli | Tidak (B6) |
| BR-07 | Auth | Verifikasi email dibutuhkan sebelum membeli? | **Unresolved** | UC-01 menyebut verifikasi email; tidak ada aturan kapan wajib | Fadli | Ya — B6 |
| BR-08 | Catalog | Buku hanya tampil di katalog jika berstatus terbit & lolos verifikasi admin | **Documented** | BPMN TO-BE (verifikasi → publikasi/ditolak); UC-41 take down | Dimas, Lydia, Vayola | Sebagian sudah |
| BR-09 | Catalog | Satu buku boleh punya beberapa kategori? | **Unresolved** | ERD `BUKU.genre` tunggal (nullable); UI filter multi-kategori (`catalog.json` facets) | Vayola, Dimas | Ya — B2 |
| BR-10 | Catalog | Perubahan harga berlaku untuk pesanan lama? | **Inferred** (snapshot) | ERD `DETAIL_ORDER.harga_satuan` + `subtotal` menyimpan harga saat transaksi | Ghazy, Dimas | Konfirmasi |
| BR-11 | Catalog | Diskon buku diatur penerbit | **Documented** | DOCX UC-32 (harga & % diskon); `p8/books.js` punya field diskon | Dimas | Tidak |
| BR-12 | Cart | Keranjang hanya untuk user login | **Documented** | DOCX UC-09 pra-syarat “Pengguna sudah login” | Falih | Tidak |
| BR-13 | Cart | Kuantitas buku bisa diubah? | **Documented** (dokumen) / **bertentangan** dengan UI | DOCX UC-10 langkah 3 “edit kuantitas”; UI keranjang tidak punya input qty (tiap baris = 1 buku) | Falih | Ya — konfirmasi e-book 1 lisensi per judul |
| BR-14 | Order | Order dibuat saat checkout dengan status “Menunggu Pembayaran” | **Documented** | DOCX UC-11 langkah 4; UI hanya simulasi (`cart.js:110`) | Ghazy | Tidak |
| BR-15 | Order | Satu order boleh berisi buku dari beberapa penerbit? | **Unresolved** | Fixture `orders-p6.json` `IKP-20261105-019` punya 2 buku; ERD tidak melarang | Ghazy, Dimas, Lydia | Ya — B2 (G-12) |
| BR-16 | Payment | Pembayaran sukses = notifikasi `settlement` Midtrans terverifikasi | **Documented** | DOCX UC-13 langkah 2–3; proposal “wajib memvalidasi notifikasi” | Ghazy | Tidak |
| BR-17 | Payment | Hak baca otomatis aktif setelah pembayaran lunas | **Documented** | DOCX UC-13 langkah 4; proposal | Ghazy, Devina | Tidak |
| BR-18 | Payment | Batas waktu bayar (contoh 24 jam) + pengingat 1 jam | **Documented** | DOCX UC-14 langkah 3 + alternate 4.a; UI teks statis `23:59:58` | Ghazy | Nilai final (G-28) |
| BR-19 | Payment | Order kedaluwarsa → dibatalkan, buku kembali ke keranjang, kode bayar nonaktif | **Documented** | DOCX UC-14 alternate 3.a; UC-15 alternate 2.a | Ghazy | Tidak (mekanisme job) |
| BR-20 | Payment | Pembayaran gagal boleh dicoba ulang | **Documented di BPMN TO-BE**, tidak di UC | `bpmn_tobe_fixed2.drawio.png` loop “Coba lagi pembayaran” | Ghazy | Konfirmasi (retry vs order baru) |
| BR-21 | Payment | Pembelian ulang buku yang sama | **Unresolved** | Tidak ada aturan; UI perpustakaan mengasumsikan 1 lisensi | Ghazy, Devina | Ya |
| BR-22 | Payment | Biaya layanan / potongan platform | **Unresolved** | Proposal “service fee apabila disepakati”; checkout “Gratis”; invoice memakai **fee 10%** (`p8/invoice.js:14-30`) | Ghazy, Dimas, Lydia | Ya (G-13) |
| BR-23 | Payment | Refund/pembatalan oleh pembeli | **Unresolved** | Tidak ditemukan di DOCX/proposal/ERD | Ghazy | Ya (G-24) |
| BR-24 | Library | Kepemilikan buku dihitung per item order yang lunas | **Inferred** | ERD `BOOKMARK`/`ULASAN` merujuk `id_detail_order`; UC-18 langkah 2 “verifikasi lisensi” | Devina, Falih | Konfirmasi |
| BR-25 | Library | Buku hanya bisa dibaca via web reader, tanpa unduh PDF | **Documented** | Proposal §3; `reader/show.blade.php:2` | Falih, Devina | Tidak |
| BR-26 | Library | Favorti/wishlist bagian dari perpustakaan | **Documented** | UC-23; UI `data-favorite` (tanpa persistence) | Devina | Implementasi (G-20) |
| BR-27 | Review | Hanya pembeli yang sudah membeli boleh mengulas | **Documented** | UC-20 pra-syarat “telah menyelesaikan pembelian”; UI tidak memeriksa | Falih | Tidak (B7 policy) |
| BR-28 | Review | Ulasan memakai 4 skala + testimoni | **Documented**, **bertentangan** dengan UI | UC-20 langkah 2; UI hanya 1 bintang | Falih | Ya (G-06) |
| BR-29 | Review | Komentar melewati smart content filter | **Documented**, tidak diimplementasi | UC-07 langkah 4 | Falih | Ya (C-07 di doc 02) |
| BR-30 | Review | Penerbit boleh membalas ulasan (badge resmi) | **Documented** | UC-38 langkah 6 | Dimas | Tidak |
| BR-31 | Moderation | Admin dapat menghapus ulasan dari tampilan + statistik menyesuaikan | **Documented** | UC-42 langkah 4 | Lydia | Tidak |
| BR-32 | Moderation | Take down buku menariknya dari katalog + notifikasi ke penerbit | **Documented** | UC-41 langkah 5–6 | Lydia, Dimas | Tidak |
| BR-33 | Earnings | Pendapatan penerbit diakui per transaksi lunas | **Inferred** | UC-31/34 menghitung “penjualan lunas”; `publisher.json` `BASE.net` | Dimas | Konfirmasi titik pengakuan |
| BR-34 | Withdrawal | Pengajuan pencairan butuh saldo ≥ minimum + rekening terdaftar | **Documented** + observed | UC-36 langkah 6; UI `MIN_WITHDRAWAL = 100000` (`finance.js:14`) | Dimas | Nilai minimum final |
| BR-35 | Withdrawal | Saldo dipindahkan ke “Dalam Proses” saat pengajuan | **Documented** + observed | UC-36 langkah 7; `finance.js:242-243` (`available -=`, `pending +=`) | Dimas | Tidak |
| BR-36 | Withdrawal | Admin dapat menolak dengan alasan | **Documented** + observed | UC-44 alternate 3.a; `p9/payouts.js` status `ditolak` + `reason` | Lydia, Dimas | Tidak |
| BR-37 | Withdrawal | Bukti transfer diunggah (admin) format JPG/PNG/PDF maks 5MB | **Documented**, **bertentangan** dengan UI | UC-45; `admin/payouts.blade.php:217` menyebut diunggah penerbit | Lydia | Ya (G-07) |
| BR-38 | Withdrawal | Saldo terpotong permanen saat pencairan selesai | **Documented** | UC-44 langkah 7 | Lydia, Dimas | Tidak |
| BR-39 | Account | Admin approve/reject penerbit + catat log + kirim email | **Documented** | UC-40 langkah 3–5; email belum ada (G-11) | Devina | Implementasi |
| BR-40 | Community | Join komunitas, buat topik, balas, lapor | **Observed in frontend** | `community-core.js` (`isMember`, topic/reply/report) ; **tidak ada UC** | tanpa PIC | Ya (G-01) |
| BR-41 | Community | Nested reply diratakan >2 level dengan label “Membalas [Nama]” | **Observed in frontend** | `p7-community.md`; `reply.blade.php` | tanpa PIC | Konfirmasi (keputusan UX) |
| BR-42 | Agenda | Event punya rundown, narasumber, biaya, dan bisa disimpan ke kalender (.ics) | **Observed in frontend** | `agenda-detail.json`; `p6/agenda/*.js` | Lydia, Aprila | Konfirmasi format |
| BR-43 | Agenda | Pendaftaran event oleh pembeli | **Unresolved** | UI punya `#btn-register-event` + modal; tidak ada UC khusus | Lydia | Ya |
| BR-44 | Invoice | Invoice tersedia untuk pembeli (PDF) dan penerbit | **Documented** | UC-22 & UC-35; proposal (hanya invoice yang boleh diunduh) | Devina, Dimas | Implementasi (G-04) |
| BR-45 | Admin | Admin dapat memantau transaksi dengan filter tanggal/penerbit | **Documented** | UC-43 langkah 4 | Lydia | Tidak |

---

## 2. Register risiko keamanan

Legenda: **Verified** = terbukti di kode sekarang; **Potential** = belum jadi celah karena belum ada backend, tetapi akan menjadi celah bila pola dipertahankan.

| # | Risiko | Klasifikasi | Bukti | Dampak bila backend aktif | Fase penanganan |
|---|---|---|---|---|---|
| R-01 | Login menerima kredensial apa pun | **Verified** | `login.js:63-72`; `p9/login.js:64-70` (`validate()` → `true`) | Siapa pun masuk sebagai pembeli/penerbit/admin | B6 |
| R-02 | Identitas & role dikendalikan browser | **Verified** | `localStorage` `ikapi_buyer_session_demo`/`ikapi_admin_session_demo` | Eskalasi role dengan mengedit storage | B6/B7 |
| R-03 | Route portal penerbit & admin publik | **Verified** | Semua route `GET`, tanpa middleware (`bootstrap/app.php:13-15`) | Akses data portal tanpa login | B7 |
| R-04 | Reader dapat dibuka tanpa kepemilikan | **Verified** | `BuyerPagesController@reader` hanya cek slug ada; modal lisensi tak pernah tampil (`reader.js:346`) | Pembajakan e-book | B7 + storage privat |
| R-05 | Logout tidak menghapus sesi | **Verified** | `profile.blade.php:94`; tidak ada `removeItem` saat logout | Sesi tetap hidup setelah “keluar” | B6 |
| R-06 | Tidak ada CSRF | **Verified** (belum berbahaya) | `grep @csrf` → 0; 18 form tanpa action/method | Begitu form POST ditambahkan tanpa CSRF | B6 |
| R-07 | XSS tersimpan pada teks ulasan | **Verified (demo, client-side)** | `p6/reviews/index.js:87-120`: `${r.comment}` masuk `innerHTML` tanpa escape | Script injection ke halaman lain yang membaca ulasan | B9 (Blade `{{ }}` otomatis escape) + review B5 |
| R-08 | Input user dirender aman di komunitas | Verified (baik) | `community-core.js` memakai `textContent` (`:995,1395,1641`); `catalog.js` punya `escapeHtml` | — (pola yang harus dipertahankan) | — |
| R-09 | Nomor rekening penerbit tampil di UI | **Verified (masked)** / **Potential** | `publisher.json` `BASE.masked`; `admin/payouts.blade.php` `#drawer-account`; `settings.js` hardcode `5220394892` | Kebocoran data bank bila endpoint tidak dibatasi | B7 |
| R-10 | File e-book bisa terekspos publik | **Potential** | `FILESYSTEM_DISK=local`; tidak ada disk privat/URL bertoken; aset buku ada di `public/assets` | Unduhan langsung file buku | B2/B3 |
| R-11 | IDOR pada pesanan/perpustakaan/invoice | **Potential** | Route memakai ID bebas (`{order?}`, `{book}`); tidak ada ownership check | Akses data user lain | B7 |
| R-12 | Harga & total dikendalikan klien | **Verified (simulasi)** | `cart.js:36-49` dari `data-price`; order ID `Math.random()` | Manipulasi nominal pembayaran | Ghazy (logic) + B3 |
| R-13 | Status pembayaran dikendalikan klien | **Verified (simulasi)** | `setDemoPaymentStatus()` dipublikasi ke `window` (`cart.js:255`) | Unlock buku tanpa bayar | Ghazy + B7 |
| R-14 | Tidak ada rate limiting login/registrasi/laporan | **Potential** | Tidak ada middleware/throttle di route | Brute force & spam | B6/B7 |
| R-15 | Kredensial demo tertulis di kode | **Verified (demo)** | `DEMO_ACCOUNTS` + `DEMO_PASSWORD='demo12345'` (`login.js:15-20`) | Salah anggap sebagai kredensial produksi | Dokumentasi B10/B11 |
| R-16 | Email duplikat dicek dengan nilai hardcode | **Verified (demo)** | `register.js:24` (`DUPLICATE_EMAIL`) | Validasi salah di produksi | B6 |
| R-17 | Data admin ditulis buyer lewat storage bersama | **Verified (demo)** | `ikapi_communities_demo`/`topics`/`replies`/`reports` ditulis `community-core.js` **dan** `p9/*.js` | Moderasi bisa dimanipulasi klien | B7 + kepemilikan komunitas |
| R-18 | Bank account & bukti transfer tanpa validasi | **Potential** | `admin/payouts.blade.php` menampilkan gambar statis; tidak ada validasi MIME/ukuran | Upload berbahaya | Lydia (UC-45) |
| R-19 | Session driver `file` tanpa enkripsi | **Verified (konfigurasi)** | `.env` `SESSION_DRIVER=file`, `SESSION_ENCRYPT=false` | Risiko bila data sensitif disimpan di session | B6 |
| R-20 | `APP_DEBUG=true` pada `.env.example` | **Verified (contoh)** | `.env.example:4` | Stack trace bocor bila dipakai di produksi | B10 |

Tidak ada temuan yang saya sebut “vulnerability terbukti” pada sistem produksi, karena sistem backend belum ada. R-01–R-07, R-09, R-12, R-13, R-15–R-17 adalah perilaku **demo yang disengaja** oleh fase frontend; risikonya menjadi nyata hanya jika pola tersebut dibawa ke implementasi backend.

---

## 3. Ringkasan keputusan bisnis yang wajib diambil

1. Model role: satu akun satu role vs multi-profil (BR-01, G-27).
2. Struktur order: single-publisher vs multi-publisher (BR-15, G-12).
3. Harga & fee: snapshot harga, ada/tidak service fee, besaran potongan (BR-10, BR-22, G-13).
4. Pemicu hak baca & aturan pembelian ulang (BR-17, BR-21, BR-24).
5. Bentuk ulasan: 1 rating vs 4 skala (BR-28, G-06).
6. Aturan pencairan: minimum, penolakan, pengunggah bukti, pengakuan pendapatan (BR-34–BR-38, G-07).
7. Akun nonaktif & verifikasi email (BR-04, BR-07, G-26).
8. Domain komunitas & agenda registration (BR-40, BR-43, G-01).
9. Refund/pembatalan (BR-23, G-24).
10. Retry pembayaran & masa berlaku order (BR-18–BR-20, G-28).

Semua keputusan ini **memblokir B2/B6/B7** bila tidak dijawab; daftar dampaknya ada di `12-requirement-gaps.md`.