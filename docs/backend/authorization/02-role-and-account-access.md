# B7 / 02 — Role & Account Access

---

## 1. Role

| Role | Sumber | Kemampuan route | Kemampuan resource (ringkas) |
|---|---|---|---|
| Guest | tanpa session | katalog/detail/preview/agenda/komunitas publik, halaman guest | tidak ada ability terautentikasi |
| Buyer | `users.role=buyer` | `/akun/*`, `/keranjang`, library/reader/ulasan | cart/order/payment/entitlement/progress/bookmark/review miliknya |
| Publisher | `users.role=publisher` + profile approved | `/penerbit/*` | buku, rekening, earning, withdrawal, balasan ulasan miliknya |
| Admin | `users.role=admin` | `/admin/*` | moderasi buku/ulasan/konten, status akun, proses pencairan, audit |

Role dibaca dari record user; parameter/role dari browser tidak pernah menjadi bukti.

---

## 2. Account eligibility

| Status | Login (B6) | Request terlindungi (B7) |
|---|---|---|
| active | diizinkan | diizinkan |
| inactive | ditolak | sesi diputus + redirect login |
| suspended | ditolak | sesi diputus + redirect login |

`EnsureAccountIsActive` mengecek **state database saat request** (bukan snapshot session): akun yang dinonaktifkan setelah login langsung kehilangan akses. Implementasi memilih logout + invalidate + regenerate token (keputusan teknis konservatif; D-15 belum diformalkan — lihat §5).

---

## 3. Publisher approval

| Status profile | Login | Status page | Portal penerbit |
|---|---|---|---|
| approved | boleh | boleh | boleh |
| pending | boleh | boleh | **redirect ke status page** |
| rejected | boleh | boleh | **redirect ke status page** |
| tidak ada profile | boleh (role publisher) | boleh | **403** |

Approval diperiksa terpisah dari status akun. `publisher.status` tidak memakai middleware `publisher.approved`, sehingga tidak ada redirect loop.

---

## 4. Batas administrator

Administrator **tidak** mendapat akses global otomatis:

| Kemampuan | Admin | Catatan |
|---|---|---|
| `manageStatus` user lain | ya | self-management ditolak |
| ubah role user | **tidak ada ability** | requirement belum final |
| moderasi buku/ulasan/konten | ya | bukan mengubah isi ulasan pembeli |
| proses withdrawal | ya | bukan membuat/menyelesaikan pembayaran |
| `initiate` payment | tidak | hanya buyer pemilik order |
| baca library/entitlement pembeli | tidak | policy entitlement hanya pemilik |
| update buku penerbit | tidak | moderasi bukan edit atribusi/harga |

Status page dan logout tetap tersedia untuk akun yang tidak eligible portal.

---

## 5. Aturan belum final (tidak dibuka)

1. **D-15** — apakah sesi berjalan harus diputus saat akun dinonaktifkan. B7 memilih konservatif: diputus. Perlu konfirmasi produk.
2. **D-01** — multi-role per akun tidak didukung (schema satu role).
3. Perubahan role oleh admin, admin menonaktifkan diri sendiri, admin mengubah admin lain: **tidak diekspos**.
4. Reviewer boleh melihat ulasan `removed` miliknya (tidak bisa mengubah); kebijakan tampilan final menunggu keputusan moderasi.
5. Verifikasi email belum diwajibkan untuk route mana pun.
6. Komunitas belum memiliki model/schema; authorization domain komunitas **blocked** (lihat 08).