# B3 / 11 — Git & Integration Workflow

Design-only. **Tidak ada operasi Git yang dijalankan oleh B3** selain pembacaan status.

---

## 1. Kondisi branch aktual (terverifikasi)

| Branch | Ada? | Kondisi commit saat B3 |
|---|---|---|
| `main` | ya | `3768905` (sama dengan `origin/main`) |
| `prototype-only` | ya | `3768905` (sama dengan `origin/prototype-only`) |
| `feature/backend-foundation` | ya (aktif) | `b9ad800f` (B1+B2 docs) + dokumen B3 (belum commit) — **belum di-push** |
| `fadli, ghazy, falih, dimas, devina, lydia, vayola, april` | ya (lokal+remote) | `3768905`; belum ada pekerjaan fitur |
| `develop` | **TIDAK ADA** | jangan diklaim ada |

**Catatan kondisi:** working tree memiliki perubahan lokal yang belum di-commit pada `docs/prompts/p1.md`, `p2.md`, `p3.md` (milik pemilik repo). Branch PIC belum maju. Tidak ada `develop`; distribusi fondasi belum punya jalur resmi.

---

## 2. Model branch yang diusulkan (butuh persetujuan)

```text
main  ← PR (review) ← develop ← PR ← PIC branch
                ↑
        feature/backend-foundation (B4–B12)
```

| Branch | Tanggung jawab | Aturan |
|---|---|---|
| `main` | stabil, terintegrasi | protected: PR + review; tidak menerima force push |
| `develop` (**diusulkan**) | integrasi harian | dibuat dari `main` setelah fondasi; PIC PR ke sini |
| `feature/backend-foundation` | pekerjaan B4–B12 | selesai → PR ke `develop` (atau `main` bila `develop` tidak disetujui) |
| `fadli…april` | fitur per PIC | PR ke `develop`; tidak menulis shared foundation |
| `prototype-only` | arsip frontend | tidak diubah tanpa keputusan |

**Risiko bila `develop` tidak dibuat:** 8 PIC harus PR langsung ke `main`, meningkatkan konflik & beban review. Keputusan = A-18 (requires approval). Tidak ada instruksi force reset; PIC yang tertinggal melakukan merge (bukan rebase paksa) atau reset **hanya** dengan persetujuan pemilik.

---

## 3. Distribusi fondasi

```mermaid
flowchart LR
  FB["feature/backend-foundation<br/>B4–B12"] -->|PR + review| DV["develop (baru)"]
  DV --> B1["PIC branches<br/>merge foundation"]
  B1 -->|PR| DV
  DV -->|release PR| MN["main"]
```

- PIC mengambil fondasi dengan **merge** dari `develop`/`feature/backend-foundation` ke branch masing-masing.
- Perubahan lokal PIC yang belum di-commit: harus di-commit/stash **manual oleh PIC** sebelum merge; B3 tidak menyentuh.
- Tidak ada `git reset --hard`/`push --force` untuk menyamakan branch.

---

## 4. Alur kerja PIC

1. Merge fondasi terbaru.
2. Baca assignment + kontrak domain.
3. Cek branch/working tree.
4. Kerja dalam ownership boundary.
5. Jalankan test fitur (Pest).
6. Review diff (scope, schema, kontrak, authorization, UI).
7. PR ke `develop` dengan deskripsi: UC, kontrak yang dipakai, perubahan schema (bila ada), hasil test, screenshot/browser QA bila UI.

---

## 5. Merge dengan shared foundation

PR diperiksa terhadap (checklist):

- Scope fitur sesuai UC.
- Kompatibilitas schema B2 (tidak mengubah kolom bersama).
- Kompatibilitas kontrak (input/output/status).
- Authorization & ownership.
- Test lulus.
- UI existing dipertahankan (tidak redesign).
- Dependency tidak ditambah tanpa izin.
- Efek lintas domain (payment/library/finance) dinyatakan.

**Tidak menunggu 46 UC selesai** untuk merge pertama; integration bertahap per domain.

---

## 6. Prosedur perubahan shared foundation

```text
Identifikasi kebutuhan
   → tulis change proposal (docs/backend/architecture/ atau B4 docs)
   → review dampak (domain & PIC terdampak)
   → approval owner fondasi + PIC terkait
   → implementasi additive
   → merge ke develop
   → distribusi ke PIC
```

Dilarang menduplikasi fungsi shared di branch pribadi (B3 §27.5).

---

## 7. Migrasi & konflik database

| Aturan | Detail |
|---|---|
| Nama file migration | timestamp + nama unik; tidak boleh bentrok |
| Perubahan schema setelah dibagikan | **additive** (tambah kolom/tabel), bukan ubah/hapus |
| Urutan dependency | ikuti B2 `10` (withdrawals sebelum earnings) |
| Review schema | wajib oleh owner B4 untuk perubahan dari PIC |
| Rollback | urutan terbalik; jangan `SET FOREIGN_KEY_CHECKS=0` |
| Fresh install | `migrate` dari kosong harus sukses |
| DB lokal PIC | `migrate` incremental; bila tidak konsisten → `migrate:fresh --seed` **lokal**, dengan persetujuan (bukan production) |

Tidak ada migration dijalankan pada B3.

---

## 8. Branch protection & review (usulan)

- `main` & `develop`: PR wajib, minimal 1 review (CODEOWNERS saat ini `* @ghazyAlghifari508`).
- CI existing (`.github/workflows/tests.yml`) dijalankan pada PR.
- Merge commit/ff ditentukan pemilik; hindari rebase history publik.
- Perubahan pada `database/migrations`, `app/Enums`, `app/Contracts`, `bootstrap/app.php` wajib review owner fondasi.

---

## 9. Kondisi yang harus dilaporkan ke pemilik

1. Tidak ada `develop`.
2. Branch PIC belum berisi pekerjaan fitur.
3. Tiga file prompt (`p1–p3.md`) termodifikasi lokal dan belum di-commit — dapat menyebabkan konflik bila orang lain menyentuh file yang sama.
4. `main` masih `3768905`; dokumen B1/B2 hanya ada di `feature/backend-foundation` (belum di-push) — distribusi belum terjadi.