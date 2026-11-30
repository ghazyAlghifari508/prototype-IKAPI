# B3 / 13 — Implementation Phase Mapping

Setiap komponen arsitektur punya pemilik fase. Tidak ada komponen "nanti" tanpa penanggung jawab.

---

## 1. Mapping komponen

| Architecture component | Responsibility | Implementation phase | Owner | Dependencies | Required validation |
|---|---|---|---|---|---|
| Skema bisnis + constraints/index | B2 doc 03–06 | **B4** | Foundation | B2 | migration fresh + CI migrate |
| Model, relasi, cast, enum | B2 doc 05/07 | **B5** | Foundation | B4 | model test + relasi |
| Auth (login/register/reset/verify/session) | C-01 | **B6** | Foundation (Fadli domain) | B5 | feature auth |
| Middleware auth/active/role + policies | C-24, ownership | **B7** | Foundation | B6 | security tests |
| Seeder, factory, akun dev, skenario | B2 `11` | **B8** | Foundation | B4/B5 | seed idempotent + invariant |
| Route files + shared entry + pemisahan cart/payment JS | B3 doc 03/04 | **B9** | Foundation | B4–B8 | route list sama + UI smoke |
| Env & setup docs | B1 `14` | **B10** | Foundation | — | onboarding checklist |
| AGENTS.md + panduan ownership | B3 doc 05/11 | **B11** | Foundation | B9 | dokumen ada & konsisten |
| Foundation & contract tests | B3 doc 12 | **B12** | Foundation | B4–B11 | suite lulus |
| `Auth\*`, `Account\*` controllers + form | C-01/C-02 | PIC Fadli | Fadli | B6/B7 | feature + browser |
| Katalog publik (controller/query/filter) | C-04 | PIC Vayola | Vayola | B5/B8 | feature + UI |
| Cart (controller/JS/partial) | C-07/C-08 | PIC Falih | Falih | B9 | feature + UI |
| Checkout, order, payment, webhook, fulfillment | C-09–C-12 | PIC Ghazy | Ghazy | B5/B6/B7/B9 | integration |
| Entitlement & library & invoice | C-13/C-16 | PIC Devina | Devina | B5/B7 | feature/security |
| Reader, progress, bookmark | C-14 | PIC Falih | Falih | C-13 | feature |
| Publisher profil/buku/finance/pencairan/replies | C-03/C-05/C-17/C-18/C-20 | PIC Dimas | Dimas | B5/B7 | feature |
| Admin users/publishers/catalog/moderation/payout/content | C-06/C-21/C-22/C-24 | PIC Devina/Lydia | Devina, Lydia | B5/B7 | feature/audit |
| Riwayat, agenda/berita konsumen, pesanan masuk | C-15 (read), C-22 (read) | PIC Aprila | Aprila | B5 | feature |
| Komunitas | C-23 | **Deferred** | unassigned | keputusan G-01 | — |
| Midtrans nyata | C-10 implementasi | PIC Ghazy (setelah B12) | Ghazy | C-10 interface, docs resmi | sandbox (di luar B3) |
| Email/notifikasi | — | B6/B10 | Fadli/B6 | keputusan G-11 | — |
| Browser QA & visual regression | — | PIC + B12 | PIC | UI tetap | manual |

---

## 2. Urutan eksekusi yang disarankan

```text
B4 (schema) → B5 (models) → B6 (auth) → B7 (authz) → B8 (seed)
                                    ↘ B9 (routes/module split) → PIC paralel
B10–B12 berjalan setelah fondasi inti; B12 menutup.
```

Ketergantungan kritis: C-12 baru bisa lengkap setelah C-13 (Devina) dan C-17A (Dimas) ada. C-09 tidak bergantung pada gateway nyata (bisa fake).

---

## 3. Definisi selesai per fase (ringkas)

| Fase | Selesai bila |
|---|---|
| B4 | `migrate` fresh sukses; constraint/index sesuai B2; tidak ada tabel deferred |
| B5 | Model + relasi + enum; test relasi; tidak ada logic bisnis fitur |
| B6 | Login/register/reset/verify/session nyata; tidak ada akses demo |
| B7 | Role/status/ownership ditegakkan; policy test |
| B8 | Seed invariant-valid; akun dev per peran |
| B9 | Route per domain, URL/nama tetap; cart/payment JS terpisah; tidak ada regresi UI |
| B10 | Dokumentasi setup akurat (README/dsb) |
| B11 | AGENTS.md + ownership + kontrak dirujuk |
| B12 | Contract/feature test baseline; status integrasi tercatat |
| PIC | UC terkait berfungsi end-to-end dengan data DB & otorisasi |

---

## 4. Yang **tidak** boleh dikerjakan di fase fondasi

- Business logic fitur PIC (checkout nyata, Midtrans, CRUD buku, dsb.) — kecuali komponen shared (enums, policy dasar, audit helper).
- Redesign UI/Blade.
- Tabel/fitur deferred (community, view history, event registration, 4-dimensi rating) sebelum keputusan.
- Mengubah schema B2 tanpa change proposal.