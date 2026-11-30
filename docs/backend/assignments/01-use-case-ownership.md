# B11 / 01 — Use Case Ownership Matrix

Source: official PIC assignment + B1 `03-use-case-mapping.md`. 46 unique UC, 8 PIC. `UC-46` has no individual DOCX definition (diagram only).

| UC | Official description | PIC | Branch | Domain | Existing page/route | Required foundation | Implementation status |
|---|---|---|---|---|---|---|---|
| UC-01 | Registrasi Akun — mendaftarkan akun baru pembeli | Fadli | fadli | Identity | `GET /daftar` (`register`) | Identity B6/B8 | Partially integrated (B6 login/logout; register workflow missing) |
| UC-02 | Login — autentikasi akun terdaftar | Fadli | fadli | Identity | `GET/POST /masuk` (`login`,`login.store`) | B6/B7 | Backend integrated for login; feature UX pending |
| UC-03 | Mengelola Profil — perbarui nama, foto, alamat | Fadli | fadli | Account | `GET /akun/profil`, `/akun/pengaturan` | BuyerProfile B5/B8 | Demo UI only; update workflow missing |
| UC-04 | Melihat Katalog Buku — daftar seluruh buku | Vayola | vayola | Catalog | `GET /katalog` (`books.index`) | Book/Category B5/B8 | Fixture-based |
| UC-05 | Mencari Buku — cari judul/penulis | Vayola | vayola | Catalog | `GET /katalog` search | Book fulltext index | Client-side only |
| UC-06 | Melihat Detail Buku | Vayola | vayola | Catalog | `GET /buku/{book:slug}` (`books.show`) | Book/Review | Fixture-based |
| UC-07 | Memberikan Komentar & Ulasan (smart content filter) | Falih | falih | Reviews | `GET /buku/{book:slug}`, `/akun/ulasan` | Review B5 | localStorage; smart filter missing |
| UC-08 | Melihat Preview Buku | Vayola | vayola | Catalog | `GET /buku/{book:slug}/cuplikan` (`books.preview`) | Book asset | Fixture-based; one book |
| UC-09 | Menambahkan ke Keranjang | Falih | falih | Cart | No endpoint; buttons catalog/detail/preview | Cart/CartItem B5 | Not implemented |
| UC-10 | Mengelola Keranjang | Falih | falih | Cart | `GET /keranjang` (`cart`) | Cart/CartItem B5 | DOM simulation |
| UC-11 | Membuat Order | Ghazy | ghazy | Checkout | `GET /keranjang` overlay | Order/OrderItem B5/B8 | Browser simulation |
| UC-12 | Memilih Metode Pembayaran | Ghazy | ghazy | Payment | `GET /keranjang` | Payment B5/B8 | Simulation |
| UC-13 | Memproses Pembayaran Digital (Midtrans) | Ghazy | ghazy | Payment | `GET /keranjang` | Payment/PaymentNotification | Not implemented; external dependency |
| UC-14 | Melihat Total Pembayaran & Batas Waktu | Ghazy | ghazy | Payment | `GET /keranjang` | Order totals/deadline | Simulation |
| UC-15 | Melihat Status Pembayaran | Ghazy | ghazy | Payment | `GET /keranjang` status panels | PaymentStatus | Simulation |
| UC-16 | Melihat Status Pesanan Digital | Ghazy | ghazy | Orders | `GET /akun/pesanan` (`orders`) | OrderStatus | Fixture-based |
| UC-17 | Melihat Riwayat Pembelian | Aprila | april | Orders | `GET /akun/pesanan` (`orders`) | Order/OrderItem/Payment | Fixture-based |
| UC-18 | Membaca E-Book (Buku Saya) | Falih | falih | Reader | `GET /akun/perpustakaan/{book}/baca` (`reader`) | BookEntitlement B5/B7 | Reader public; license check missing |
| UC-19 | Menambahkan Bookmark | Falih | falih | Reader | Reader page | Bookmark B5 | localStorage simulation |
| UC-20 | Memberikan Ulasan & Evaluasi (4 skala 1–5) | Falih | falih | Reviews | `GET /akun/ulasan` + detail | Review B5 | Conflict: UI has 1 rating, requirement 4 scales |
| UC-21 | Memfilter Kategori Buku | Vayola | vayola | Catalog | `GET /katalog` filters | Category/book_categories | Client-side only |
| UC-22 | Mengunduh Invoice Pembelian (PDF) | Devina | devina | Invoice | No buyer route | Order/OrderItem/Payment | Not implemented |
| UC-23 | Mengakses Perpustakaan Pribadi (Buku Saya & Favorit) | Devina | devina | Library | `GET /akun/perpustakaan` (`library`) | BookEntitlement | Fixture/DOM |
| UC-24 | Mencari Buku di Perpustakaan | Aprila | april | Library | `GET /akun/perpustakaan` search | BookEntitlement | DOM only |
| UC-25 | Melihat Agenda Event & Berita Literasi | Lydia + Aprila | lydia, april | Content | `GET /agenda`, `/agenda/{event}` | Event/NewsArticle | Fixture-based; dual PIC overlap documented |
| UC-26 | Menggunakan Chatbot (Bantuan & Rekomendasi) | Fadli | fadli | Help | `GET /akun/bantuan/chatbot` + widget | No persistence contract | Demo script |
| UC-27 | Melihat Riwayat Buku Terakhir Dilihat | Vayola | vayola | Catalog | No route | Deferred D-30 | Not implemented/deferred |
| UC-28 | Registrasi Akun Penerbit | Fadli | fadli | Identity/Publisher | `GET /daftar?role=publisher` | PublisherProfile/Verification | localStorage demo |
| UC-29 | Login Akun Penerbit (setelah approval) | Fadli | fadli | Identity/Publisher | `GET /masuk?role=publisher`, `/penerbit/masuk` | B6/B7 publisher.approved | Backend login exists; demo status UI |
| UC-30 | Mengelola Profil & Nomor Rekening | Dimas | dimas | Publisher | `GET /penerbit/pengaturan` | PublisherProfile/BankAccount | Simulation |
| UC-31 | Melihat Dashboard & Grafik Penjualan | Dimas | dimas | Publisher | `GET /penerbit` | Order/OrderItem/Earning | Static UI |
| UC-32 | Mengunggah & Mengelola Buku (Publish/Unpublish & Diskon) | Dimas | dimas | Publisher/Catalog | `GET /penerbit/buku` | Book/BookStatus | Simulation; private asset missing |
| UC-33 | Melihat Daftar Produk Buku | Aprila | april | Publisher | `GET /penerbit/buku` | Book | Fixture-based |
| UC-34 | Melihat Daftar Pesanan Masuk | Aprila | april | Publisher/Orders | `GET /penerbit/pesanan` | OrderItem attribution | Fixture-based |
| UC-35 | Mengunduh Invoice Pesanan (penerbit) | Dimas | dimas | Invoice | `GET /penerbit/invoice/{order?}` | Order/OrderItem | HTML sheet; no server PDF |
| UC-36 | Mengajukan Pencairan Dana | Dimas | dimas | Finance | `GET /penerbit/keuangan` | PublisherEarning/Withdrawal | Simulation |
| UC-37 | Melihat Bukti Transfer Pencairan | Aprila | april | Finance | `GET /penerbit/keuangan` | Withdrawal proof | Partial/demo |
| UC-38 | Membalas Komentar & Ulasan | Dimas | dimas | Reviews | `GET /penerbit/ulasan` | ReviewReply | Simulation |
| UC-39 | Login Administrator | Devina | devina | Admin auth | `GET /resources/views/admin/masuk` + `POST /masuk` portal=admin | B6/B7 role:admin | Backend login exists; feature UI pending |
| UC-40 | Mengelola Akun Pengguna (approve penerbit & aktif/nonaktif) | Devina | devina | Admin | `GET /resources/views/admin/pengguna` | User/PublisherProfile/Verification | Simulation; mail not implemented |
| UC-41 | Mengelola Katalog Global (take down buku) | Lydia | lydia | Admin catalog | `GET /resources/views/admin/katalog` | Book/BookStatus | Simulation |
| UC-42 | Moderasi Ulasan & Komentar | Lydia | lydia | Moderation | `GET /resources/views/admin/moderasi-ulasan` | Review/ContentReport | Simulation |
| UC-43 | Memantau Transaksi & Aktivitas Global | Lydia | lydia | Admin monitoring | `GET /resources/views/admin/monitoring` | Order/Payment/AdminAuditLog | Fixture-based |
| UC-44 | Memproses Pencairan Dana Penerbit | Lydia | lydia | Finance | `GET /resources/views/admin/pencairan` | Withdrawal/History/Earning | Simulation |
| UC-45 | Mengunggah Bukti Transfer Pencairan | Lydia | lydia | Finance | `GET /resources/views/admin/pencairan` | Withdrawal proof | Conflict: doc=admin, UI=publisher |
| UC-46 | Mengelola Agenda Event & Berita Literasi | Lydia | lydia | Content | No admin route | Event/NewsArticle | Individual definition unavailable; not implemented |

## Coverage checks

- Total UC: **46** (UC-01 … UC-46), no missing IDs.
- Total PIC: **8** (Fadli, Ghazy, Falih, Dimas, Devina, Lydia, Vayola, Aprila).
- Duplicate ownership: none except UC-25 which is an official Lydia/Aprila overlap; technical boundary: Lydia owns content management, Aprila owns buyer-facing display and publication consumption.
- **Ownership ambiguity — UC-41:** the official PIC summary table lists UC-41 under Devina (5 UC), while B1 `03-use-case-mapping.md` and the Lydia scope in B11 §20 place administrative catalog moderation under Lydia. This matrix follows the B1 detailed mapping (Lydia). Do not reassign until the coordinator decides; Devina/Lydia assignments carry the warning. Implementation of UC-41 must wait for that decision.
- `UC-46` individual definition unavailable; roadmap treats it as agenda/news management under Lydia with requirement clarification required.
- Unassigned features: Community Literasi (no PIC/schema), Chatbot/Help (demo only), additional admin monitoring (no UC), viewing history deferred (UC-27 has PIC but no schema/table).

## Status legend

`IMPLEMENTED` = code exists; `PARTIALLY INTEGRATED` = shared identity/infra only; `DEMO/FIXTURE` = UI simulation; `CONTRACT DEFINED` = B3 interface only; `NOT IMPLEMENTED`; `BLOCKED`/`DEFERRED`. No UC is claimed complete.

See individual assignments for UC-level requirements, roadmap and acceptance criteria.
