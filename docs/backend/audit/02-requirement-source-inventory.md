# B1 / 02 — Requirement Source Inventory

Fase: **B1 (audit-only)**. Tujuan: mencatat **apa yang benar-benar tersedia** sebagai sumber requirement, mengklasifikasikannya, dan menandai yang hilang. Tidak ada requirement yang dikarang untuk menutup kekosongan.

---

## 1. Klasifikasi sumber

| Source type | Artefak yang ditemukan | Status |
|---|---|---|
| **Formal requirement** | `docs/spec/SCENARIO USE CASE_TERBARU.docx` (45 skenario), `docs/spec/USE CASE.drawio`, `docs/spec/ERD.drawio`, `docs/spec/SKEMA RELASI.drawio`, `docs/spec/BPMN AS IS.drawio`, `docs/spec/bpmn_tobe_fixed2.drawio.png`, `docs/spec/Proposal_Abdimas_…pdf` | Tersedia, dibaca penuh |
| **Approved frontend behavior** | `docs/design/prototype-copy/**` (40 HTML + 1 JS) dan implementasi Blade hasil migrasi P05–P11 (78 view) | Tersedia |
| **Existing implementation** | `app/**`, `routes/**`, `resources/**`, `database/**` | Tersedia & diaudit |
| **Team assignment** | `docs/prompts/p1.md` §7 (8 PIC, 46 UC) — file dimodifikasi lokal sebelum audit | Tersedia |
| **Recommendation (belum disetujui)** | Laporan migrasi `docs/migration/p*.md`, PRD desain `ikapi_store_prd_pembeli_stitch_v1md.md` | Tersedia, bukan requirement formal |

---

## 2. Dokumen yang diperiksa

| Path | Tipe | Isi | Cara dibaca |
|---|---|---|---|
| `docs/spec/SCENARIO USE CASE_TERBARU.docx` | DOCX | 45 skenario: nama, aktor, goal, pre/post-condition, include/extend, main flow, alternative flow | Full text (1242 baris) |
| `docs/spec/USE CASE.drawio` | XML | 4 aktor (`User/Pelanggan`, `Penerbit`, `Administrator`, `Payment Gateway (Midtrans)`), 27 elips use case, 25 asosiasi, 15 relasi include/extend | Full XML |
| `docs/spec/ERD.drawio` | XML | 14 entitas konseptual + atribut + relasi | Full XML |
| `docs/spec/SKEMA RELASI.drawio` | XML | 16 tabel logis + PK/FK | Full XML |
| `docs/spec/BPMN AS IS.drawio` | XML | 2 proses: pembelian e-book (3 lane), pembelian fisik (4 lane) | Full XML |
| `docs/spec/bpmn_tobe_fixed2.drawio.png` | PNG 2462×773 | TO-BE: unggah → verifikasi admin → belanja → bayar → paralel (baca / pencairan) | Image inspection |
| `docs/spec/Proposal_Abdimas_…pdf` | PDF 16 hlm | Peran (pembeli/penerbit/admin), DRM (no PDF download; hanya invoice), Midtrans, pencairan + bukti transfer, service fee “apabila disepakati” | Full text |
| `docs/design/prototype-copy/user/ikapi_store_prd_pembeli_stitch_v1md.md` | Markdown | PRD pembeli (810 baris) | Full text |
| `docs/HANDOFF_SESSION.md` | Markdown | Handoff desain prototype | Full text |
| `docs/migration/*.md` (13 laporan) | Markdown | Laporan P01–P11: apa yang dibangun, apa yang sengaja dummy, defect | Full text (ringkas) |
| `docs/prompts/p1.md` | Markdown | Prompt audit + tabel PIC/UC | Full text |
| `docs/prompts/p2.md`..`p12.md` | Markdown | Prompt fase desain/frontend (bukan requirement backend) | Ringkas |

---

## 3. Isi kunci tiap sumber formal

### 3.1 DOCX skenario
- 45 use case, aktor: `User/Pelanggan`, `Penerbit`, `Administrator`, `Payment Gateway`. Setiap UC memuat pre/post-condition dan alur alternatif.
- **Tidak ada** definisi UC-46 (dokumen berakhir di Use Case 45) → ditandai `Individual use case definition unavailable`.
- Beberapa aturan bisnis eksplisit ditemukan di alur: email unik (UC-01), verifikasi kredensial + status approval penerbit (UC-29), validasi rekening (UC-30), validasi file PDF tidak corrupt (UC-32), minimum saldo pencairan (UC-36), bukti transfer oleh admin (UC-44/45), batas waktu 24 jam + pengingat 1 jam (UC-14), smart content filter (UC-07), 4 skala kuesioner (UC-20).

### 3.2 ERD / Skema Relasi (16 tabel)
`AKUN_LOGIN`, `PELANGGAN`, `PENULIS`, `PENERBIT`, `ADMINISTRATOR`, `ORDER`, `DETAIL_ORDER`, `BUKU`, `BOOKMARK`, `ULASAN`, `PUSAT_BANTUAN_PEMBELIAN`, `KATEGORI_EVENT`, `EVENT`, `JADWAL_EVENT`, `KOMUNITAS`, `ANGGOTA_KOMUNITAS`.

Pola penting: **satu `AKUN_LOGIN` 1:1 dengan profil peran** (pelanggan/penulis/penerbit/admin); kepemilikan buku dilacak lewat `DETAIL_ORDER` (BOOKMARK & ULASAN menunjuk ke `id_detail_order`), bukan tabel library terpisah.

### 3.3 Proposal (aturan produk)
- Hak cipta: e-book **hanya dibaca di web reader**; tidak ada unduhan PDF. Unduhan yang diizinkan hanya invoice.
- Midtrans wajib memverifikasi notifikasi `settlement` sebelum mengaktifkan hak baca; lisensi otomatis masuk perpustakaan.
- Pencairan: penerbit mengajukan → admin verifikasi rekening → transfer → admin unggah bukti → status selesai; saldo terpotong permanen.
- Service fee: “apabila disepakati” → **belum final**.

### 3.4 BPMN
- AS-IS: dua proses manual (e-book & buku fisik) — konteks, bukan target sistem.
- TO-BE: menambahkan **verifikasi admin sebelum buku tayang** (dengan state “Buku Ditolak”) dan **loop coba lagi pembayaran** setelah gagal.

---

## 4. Konflik dan divergensi yang harus dicatat (tidak diselesaikan B1)

| # | Topik | Dokumen requirement | Frontend/prototype aktual | Jenis |
|---|---|---|---|---|
| C-01 | Skala ulasan | UC-20: 4 poin skala 1–5 (ekspektasi, manfaat, harga, repeat order) | Hanya 1 rating bintang + teks (`partials/buyer/books/rating.blade.php`) | Requirement vs implementation |
| C-02 | Bukti transfer | UC-45: **admin** mengunggah bukti | UI admin: “Diunggah **penerbit** untuk pengajuan ini” (`admin/payouts.blade.php:217`) | Requirement vs implementation |
| C-03 | Invoice pembeli | UC-22: pembeli mengunduh invoice PDF | Tidak ada tombol/route; teks justru menekankan “tanpa perlu mengunduh berkas” | Requirement belum diimplementasi |
| C-04 | Riwayat dilihat | UC-27 + scope Vayola | Section dihapus dari katalog (HANDOFF §4B) | Requirement vs implementation (arah berlawanan) |
| C-05 | Verifikasi buku sebelum terbit | BPMN TO-BE: admin verifikasi → terbit/ditolak | Tidak ada alur verifikasi pra-terbit; admin hanya “take down” (UC-41) | Requirement tersebar, tidak di UC |
| C-06 | Coba lagi pembayaran | BPMN TO-BE: loop retry | Tidak ada retry; status `gagal`/`kedaluwarsa` hanya visual | Requirement vs implementation |
| C-07 | Filter kata (smart content filter) | UC-07 | Tidak ada implementasi filter; hanya kategori alasan pelaporan | Requirement belum diimplementasi |
| C-08 | Tabel pencairan | UC-36/44/45 membutuhkan pencairan | **Tidak ada** tabel pencairan di ERD/Skema Relasi | Schema belum lengkap |
| C-09 | Tabel keranjang | UC-09/10 membutuhkan cart | **Tidak ada** tabel cart di ERD/Skema Relasi | Schema belum lengkap |
| C-10 | Tabel pembayaran/percobaan bayar | UC-13/15 membutuhkan status pembayaran | ERD hanya `ORDER.status_pembayaran`; tidak ada riwayat percobaan | Schema belum lengkap |
| C-11 | Harga buku | UC-32/33 (harga & diskon) | ERD `BUKU` tidak memuat kolom harga/diskon; harga muncul di `DETAIL_ORDER.harga_satuan` | Schema belum lengkap |
| C-12 | Komunitas | Tidak ada UC untuk komunitas | 5 halaman komunitas + topik/balasan/laporan (P07) | **Fitur di luar daftar UC** |
| C-13 | Topik/balasan komunitas | ERD hanya `KOMUNITAS` + `ANGGOTA_KOMUNITAS` | Prototype punya topik, balasan bertingkat, reaksi, laporan | Fitur di luar schema |
| C-14 | Laporan/moderasi konten | UC-42 membutuhkan laporan | Tidak ada tabel laporan di ERD | Schema belum lengkap |
| C-15 | `PENULIS` & `PUSAT_BANTUAN_PEMBELIAN` | Ada di ERD | Tidak ada di frontend, tidak ada di UC, tidak ada PIC | Fitur tanpa PIC/permukaan |
| C-16 | Agenda event | UC-25/46 + `EVENT`/`JADWAL_EVENT` | Prototype: 3 event + 3 artikel (artikel **tidak ada** di ERD) | Schema belum lengkap |
| C-17 | `BUKU.genre` vs kategori frontend | ERD: satu `genre` nullable | Prototype: `category` + filter multi-kategori | Perbedaan model data |
| C-18 | Multi-penerbit per order | Tidak dijelaskan di dokumen | Fixture order menyimpan `books[]` (bisa lintas penerbit) | **Unresolved business rule** |
| C-19 | Service fee | Proposal: “apabila disepakati” | UI checkout menulis “Biaya Layanan & Lisensi: Gratis” | **Unresolved** |
| C-20 | Batas waktu bayar | UC-14: contoh 24 jam + pengingat 1 jam | Teks statis `23:59:58` | Requirement vs UI |

---

## 5. Artefak requirement yang **tidak ada** (bukti pencarian)

| Artefak | Status | Bukti |
|---|---|---|
| SRS/SKPL formal | **Tidak ada** | `glob docs/**/*srs*`, `*skpl*` → 0; grep `SRS`/`SKPL` → 0 |
| UML class diagram | **Tidak ada** | glob `docs/**/*class*` → 0 |
| UML sequence diagram | **Tidak ada** | glob `docs/**/*sequence*` → 0 |
| UML activity diagram | **Tidak ada** | glob `docs/**/*activity*` → 0 |
| Data dictionary / DDL bisnis | **Tidak ada** | `database/migrations/` hanya 3 migration skeleton |
| Kontrak webhook Midtrans | **Tidak ada** | grep `signature_key`/`settlement` di `config/`, `docs/spec/` → 0 |
| UAT / test case formal | **Tidak ada** | tidak ada dokumen test case di `docs/spec/` |
| Definisi individual UC-46 | **Tidak ada** | DOCX berakhir di Use Case 45 |

---

## 6. Requirement asli yang boleh dipegang B2 (ringkas)

Hanya yang punya sumber eksplisit:

1. Tiga peran utama dengan profil terpisah per peran (ERD + proposal + UC-01/28/39).
2. Pembeli hanya membaca e-book via web reader; tidak ada unduhan PDF; invoice PDF diizinkan (proposal + UC-18/22/35).
3. Pembayaran via Midtrans dengan verifikasi notifikasi sebelum akses buku aktif (UC-13 + proposal).
4. Penerbit mengunggah buku (PDF + cover), atur harga/diskon, publikasi (UC-32).
5. Pencairan: penerbit ajukan → admin verifikasi/transfer → bukti → selesai (UC-36/44/45 + proposal).
6. Ulasan & balasan penerbit; moderasi admin (UC-07/20/38/42).
7. Agenda event & berita literasi (UC-25/46 + ERD).
8. Komunitas literasi ada di sistem (ERD + prototype), tetapi **tanpa UC/PIC**.
9. Status akun dapat diaktifkan/dinonaktifkan admin (UC-40).

Semua sisanya (multi-role, service fee, retry pembayaran, komunitas detail, riwayat dilihat, dll.) tetap **terbuka** dan tercatat di `12-requirement-gaps.md` serta `13-business-rules-and-security.md`.

---

## 7. Keterbatasan

- DOCX diekstraksi sebagai teks; tabel/gambar di dalamnya (jika ada) tidak dinilai secara visual.
- Satu baris tabel UC (flow) terpotong pada batas tampilan saat pembacaan pertama; nama, aktor, goal, dan poin penting tiap UC terbaca utuh dan sudah dicocokkan dengan diagram.
- Diagram `.drawio` dibaca sebagai XML (`value=` pada `mxCell`), bukan dirender; tata letak visual tidak dinilai.
- Laporan migrasi P01–P11 dipakai sebagai **konteks**, bukan source of truth; angka di dalamnya yang berbeda dari repository (mis. jumlah file prototype 63 vs 40) dicatat di `01-repository-baseline.md` §7.