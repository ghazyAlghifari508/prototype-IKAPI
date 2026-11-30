# B3 / 07 — Frontend Transition Strategy

Design-only. Tujuan: mengganti simulasi browser dengan sumber server **per fitur**, tanpa fallback ke dummy success dan tanpa merusak Blade existing.

---

## 1. Prinsip

1. **Satu sumber kebenaran** per fitur: setelah fitur terintegrasi, server (DB/session) authoritative; tampilan hanya cermin.
2. **Tidak ada fallback otomatis**: kegagalan backend → pesan error/jalur aman, bukan `success` palsu (B3 §23.4).
3. **Penghapusan bertahap**: fixture/localStorage dihapus hanya setelah semua consumer fitur itu memakai backend dan tervalidasi.
4. **Demo auth tidak memberi akses nyata**: session demo tidak boleh membuka halaman/aset terlindungi.
5. **Demo payment success tidak memberi entitlement**: hanya C-12 yang membuat entitlement.
6. **Simulasi finansial tidak menyentuh data nyata**: pencairan demo tidak mengubah earning.

---

## 2. Siklus per fitur

```mermaid
flowchart LR
  A["Demo (fixture/localStorage)"] --> B["Fondasi tersedia (schema/model/auth/seed)"]
  B --> C["PIC integrasi business logic"]
  C --> D["Frontend membaca state server"]
  D --> E["State demo fitur dihapus"]
  E --> F["Validasi (feature + browser QA)"]
```

---

## 3. Peta transisi per fitur

| Feature | Existing demo dependency | Target backend source | Transition owner | Dependencies | Removal condition |
|---|---|---|---|---|---|
| Auth & sesi | `ikapi_buyer_session_demo`, `ikapi_admin_session_demo`, `ikapi_publisher_session_demo` (login.js, p9/login.js) | Session Laravel (C-01) | Fadli (B6) | B6/B7 | Login/logout nyata lulus test; route demo dihapus |
| Profil & preferensi | `ikapi_user_profile`, `ikapi_user_preferences`, `ikapi_reading_prefs_demo` | `buyer_profiles`, `reading_preferences` (C-02) | Fadli | B5/B6 | Profil tersimpan & tervalidasi |
| Registrasi & status penerbit | `ikapi_publisher_application_demo`, `ikapi_publisher_status_preview` | `publisher_profiles`, `publisher_verifications` (C-03) | Fadli + Devina | B5/B7 | Pengajuan & keputusan nyata |
| Katalog & detail | `books.json`, `catalog.json` via `Fixtures` | `books`/`categories` (C-04) | Vayola | B4/B5/B8 | Katalog membaca DB; filter server/valid |
| Kelola buku penerbit | `publisher.json`, hardcode `p8/books.js` | C-05 | Dimas | B5/B7 | CRUD + upload nyata |
| Keranjang | markup statis + `cart.js` DOM | `carts/cart_items` (C-07) | Falih | B5/B6 | Add/remove tersimpan; badge dari server |
| Checkout & pembayaran | `cart.js` (`setDemoPaymentStatus`, order ID `Math.random()`) | C-08/C-09/C-10/C-11 | Ghazy | B5/B6/C-10 | Order & payment nyata; overlay demo dihapus |
| Status pesanan & riwayat | `orders-p6.json` + `window.IKAPI_P6_DATA` | C-15 | Ghazy (status) + Aprila (tampilan) | B5 | Riwayat dari DB |
| Perpustakaan | atribut `data-purchased` statis | `book_entitlements` (C-13) | Devina | B5/B7/C-12 | Koleksi dari entitlement |
| Reader & bookmark | `reader.json`, `ikapi_reader_*` | `reading_progress`, `bookmarks`, aset privat (C-14) | Falih | B5/B7/C-13 | Reader memeriksa entitlement; key dihapus |
| Ulasan | `reviews.json`, `ikapi_user_review_history`, `ikapi_rating_*` | `reviews` (C-19) | Falih | B5/B7 | Ulasan nyata; riwayat dari DB |
| Balasan penerbit | `publisher.json` `BASE_REVIEWS`, `p8/reviews.js` | `review_replies` (C-20) | Dimas | B5/C-19 | Balasan tersimpan |
| Invoice | sheet statis `publisher/invoice.blade.php` | C-16 (derive) | Devina/Dimas | B5/C-15 | Invoice dari order nyata |
| Penjualan & pencairan | `publisher.json` `BASE`, `finance.js` in-memory | C-17/C-18 | Dimas/Lydia | B5/C-12 | Angka dari DB; pengajuan nyata |
| Moderasi & laporan | `admin.json`, keys `*_reports_demo` | C-21 | Lydia | B5/C-19 | Antrean dari DB |
| Agenda & berita | `agenda.json`, `agenda-detail.json`, `window.IKAPI_P6_DATA` | C-22 | Lydia/Aprila | B5 | Konten dari DB |
| Komunitas | 6 key `ikapi_community_*` | C-23 (provisional) | **unassigned** | keputusan G-01 | Ditahan |
| Chatbot/FAQ | `faq.json`, `chatbot.js` hardcode | tidak ada kontrak final (G-10) | Fadli | keputusan produk | Ditahan |

---

## 4. Batas B9 vs PIC

| Tanggung jawab B9 (shared infra) | Tanggung jawab PIC |
|---|---|
| Entry route per domain + middleware wiring | Business logic di controller/service |
| Pemisahan `cart.js`/`payment.js` dan partial checkout | Implementasi cart/payment nyata |
| Helper respons JSON konsisten (shape error/success) | Menentukan kondisi bisnis/error |
| Penanda modul demo vs modul nyata | Menghapus state demo per fitur setelah tervalidasi |
| Dokumentasi modul demo tersisa | Feature test & browser QA fitur |

B9 **tidak** menyelesaikan integrasi fitur (B3 §23.6).

---

## 5. Keamanan mixed-mode

| Aturan | Alasan |
|---|---|
| Session demo tidak boleh lolos middleware `auth` | B1 R-01/R-02 |
| Demo payment tidak boleh memanggil C-12 | B1 R-13 |
| `localStorage` tidak boleh dijadikan input authorization | B1 R-04 |
| Simulasi pencairan tidak menulis `publisher_earnings` | B1 R-17 |
| Endpoint nyata tidak membaca fixture ketika DB kosong | Menghindari data palsu di produksi |
| `APP_ENV=production` menonaktifkan fake gateway | C-10 |

---

## 6. Urutan aman (ringkas)

1. B4–B8 fondasi (schema, model, auth, authz, seed).
2. B9 shared entry/module separation.
3. PIC: auth → profil → katalog → cart → checkout/payment → library/reader → review → finance → content.
4. Hapus demo per fitur setelah test lulus.
5. B12 validasi lintas domain; demo sisa didokumentasikan/dinonaktifkan.

Tidak ada penghapusan massal fixture/localStorage sebelum langkah 3–4 selesai (B1 `05` §6).