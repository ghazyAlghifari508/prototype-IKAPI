# B2 / 09 — Data Ownership Matrix

Design-only. **Kepemilikan data** (siapa pemilik domain & penulis sah) dibedakan dari **otorisasi runtime** (ditegakkan B7). PIC pemilik domain tidak otomatis boleh mengubah semua baris domain tersebut.

---

## 1. Matriks domain

| Data domain | Primary data owner (PIC) | Authorized writer | Authorized reader | Shared operation | Dependent PIC | Unresolved |
|---|---|---|---|---|---|---|
| User identity & auth | Fadli | Fadli; admin (status) | Semua (field terbatas) | Login/registrasi/reset (B6) | Semua | Multi-role (D-01) |
| Buyer profile | Fadli | Fadli (pemilik) | Fadli, admin | Profil edit | Aprila, Devina, Falih (baca identitas tampilan) | Alamat (D-20) |
| Reading preferences | — (tanpa PIC) | Pemilik data (B6) | Pemilik, rekomendasi | Onboarding | Fadli | Ownership (G-09) |
| Publisher profile & approval | Devina (approval), Dimas (profil) | Devina (status), Dimas (data profil) | Admin, Dimas | Registrasi→verifikasi | Fadli, Lydia, Vayola, Ghazy | Pembagian tulis status (D-03) |
| Publisher bank account | Dimas | Dimas (pemilik), admin verifikasi | Pemilik, Lydia (proses pencairan) | — | Lydia | Verifikasi perubahan rekening (D-10) |
| Categories | Lydia (katalog global) | Admin (Lydia), Dimas (usul) | Semua | Pengelolaan taksonomi | Vayola, Dimas | — |
| Books | Dimas (kelola), Lydia (moderasi) | Dimas (miliknya), Lydia (take down) | Semua (publik), admin (semua) | Publish/take down | Vayola, Falih, Ghazy, Devina, Aprila | Verifikasi pra-terbit (C-05) |
| Book files | Dimas | Dimas | Server (reader) saja | Upload/ganti file | Falih, Devina | Storage privat (G-22) |
| Cart | Falih | Falih (pemilik cart), sistem saat checkout | Falih, Ghazy (baca) | Checkout consume | Ghazy | Guest cart (D-21), qty (D-22) |
| Orders | Ghazy | Ghazy (create/status), sistem expiry | Ghazy, Aprila, Devina, Dimas (item) | Checkout | Aprila, Devina, Dimas, Lydia | Refund (D-17), multi-publisher (didukung) |
| Payments | Ghazy | Ghazy + sistem (callback) | Ghazy, admin | Fulfillment | Devina, Dimas | Gateway field mapping (D-09) |
| Entitlement | Devina | Sistem (fulfillment), admin (revoke) | Devina, Falih, Aprila | Grant saat paid | Falih, Aprila | Revocation policy (D-17) |
| Reading progress & bookmarks | Falih | Falih (pemilik) | Falih, Aprila (pencarian) | — | Aprila | Format posisi (B5) |
| Reviews | Falih | Falih (pemilik), Lydia (moderasi) | Semua (published) | Moderasi | Dimas (balas), Vayola (tampil) | Rating 4 dimensi (D-11) |
| Review replies | Dimas | Dimas (pemilik buku) | Semua | — | Falih | — |
| Content reports | Lydia | Pelapor (create), Lydia (handle) | Lydia, Falih | Moderasi | Falih, Dimas | Polymorphic integrity (D-19) |
| Admin audit logs | Devina (akun), Lydia (konten/keuangan) | Admin | Admin | — | — | Retensi (open question) |
| Publisher earnings | Dimas | Sistem (fulfillment) | Dimas, Lydia, admin | Fulfillment | Lydia, Aprila | Fee (D-12), kapan available (D-18) |
| Withdrawals | Dimas (ajukan), Lydia (proses) | Dimas (create), Lydia (status) | Dimas, Lydia, Aprila | Reservation | Aprila | Minimum (D-13), pengunggah bukti (D-14) |
| Withdrawal history | Lydia | Sistem/Lydia | Lydia, Dimas | — | Aprila | — |
| Events | Lydia | Lydia (admin) | Semua (published) | — | Aprila | Registrasi event (deferred) |
| News articles | Lydia | Lydia (admin) | Semua (published) | — | Aprila | — |
| Communities & diskusi | **Tanpa PIC** (provisional) | TBD | Semua | Moderasi (Lydia) | Lydia | G-01 |
| Admin notifications/email | Tanpa PIC | B6 | — | — | Fadli | G-11 |

---

## 2. Writer vs reader (ringkas lintas PIC)

```text
Fadli  → users, buyer_profiles, reading_preferences
Dimas  → publisher_profiles (profil), publisher_bank_accounts, books, review_replies
Devina → publisher_profiles (status), admin_audit_logs (akun/verifikasi), withdrawals (baca), invoice (derive)
Ghazy  → orders, order_items, payments, payment_notifications
Falih  → carts, cart_items, reviews, reading_progress, bookmarks
Lydia  → categories, books (moderasi), content_reports (handle), withdrawals (status), events, news_articles
Vayola → (read-only) books, categories, order? (tidak)
Aprila → (read-only) orders, order_items, book_entitlements, publisher_earnings, withdrawals
```

Vayola & Aprila tidak memiliki tabel tulis utama; pekerjaan mereka adalah **query & tampilan** di atas data PIC lain.

---

## 3. Cross-domain mutations (spesifikasi konseptual)

| Mutasi | Domain terlibat | Harus atomik? | Pemilik eksekusi | Catatan |
|---|---|---|---|---|
| Checkout: cart → order + order_items | Cart, Order, Catalog | Ya | Ghazy (B3) | Harga dihitung server dari `books` |
| Fulfillment: payment paid → order paid + entitlement + earnings | Payment, Order, Library, Finance | **Ya** | Ghazy (B3) | Doc 08 §6 |
| Withdrawal request: earnings → reserved + withdrawal | Finance | **Ya** | Dimas/Lydia | Lock earnings |
| Withdrawal completed/rejected | Finance | **Ya** | Lydia | Status earning + histori |
| Book take down | Catalog, Moderation | Tidak (single row) | Lydia | Entitlement tidak disentuh |
| Review moderation | Review, Moderation | Tidak | Lydia | Status review + audit |
| Publisher approve | Publisher, Auth, Audit | Ya (status + histori + audit) | Devina | Email di luar transaksi (B6) |
| Account deactivation | Auth, Audit | Ya | Devina | Data transaksi tidak berubah |

---

## 4. Ownership yang masih terbuka

| Area | Status | Dampak |
|---|---|---|
| Komunitas Literasi (semua tabel) | **Unresolved** (G-01) | Tabel provisional; tidak boleh diimplementasikan sebelum pemilik ditetapkan |
| Reading preferences | Unresolved (G-09) | Provisional |
| Notifikasi email | Unresolved (G-11) | Tidak ada tabel; B6 memutuskan |
| Pengunggah bukti transfer | Unresolved (D-14) | Field `proof_path` ada, aktor belum |
| Fees & available timing | Unresolved (D-12/D-18) | Nilai, bukan struktur |

Tidak ada domain yang diberikan kepada PIC baru pada B2; pembagian resmi dipertahankan.