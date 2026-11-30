# D2 / 05 — Instruksi Onboarding Tim

Foundation sudah tersedia di setiap branch PIC: `ghazy`, `fadli`, `falih`, `dimas`, `devina`, `lydia`, `vayola`, `april` (revisi foundation `a277013`). Jangan menjalankan ulang B1–B12.

## 1. Sudah punya clone lokal

```powershell
git branch --show-current
git status
```

Pastikan berada di branch masing-masing dan tidak ada perubahan lokal yang belum disimpan. Jika aman dan memungkinkan fast-forward:

```powershell
git pull --ff-only origin <branch-anda>
```

Jika gagal karena divergensi: **jangan** reset/force pull. Simpan pekerjaan lokal, lalu ikuti `docs/backend/developer-setup/08-git-onboarding-and-synchronization.md`.

## 2. Belum punya clone

```powershell
git clone https://github.com/ghazyAlghifari508/prototype-IKAPI.git
cd prototype-IKAPI
git switch <branch-anda>
```

## 3. Setup lokal

```powershell
.\scripts\check-environment.ps1
.\scripts\setup-local.ps1
```

Prasyarat: PHP 8.4, Composer 2, Node.js, npm, MySQL, Git. Docker tidak wajib. Jika ingin data development:

```powershell
.\scripts\setup-local.ps1 -WithDevelopmentData
```

Database: buat database lokal sendiri (`ikapi_marketplace`), jangan memakai database anggota lain. Migration dijalankan dengan `php artisan migrate` (jangan reset database).

## 4. Menjalankan aplikasi

```powershell
php artisan serve
```

```powershell
npm run dev
```

Buka `http://127.0.0.1:8000`.

## 5. Mulai feature development

1. Baca `AGENTS.md`.
2. Baca assignment: `docs/backend/assignments/<branch>.md`.
3. Buka starter prompt: `docs/backend/assignments/prompts/<branch>.md`.
4. Kerjakan hanya phase pertama yang disetujui.
5. Jalankan test terkait dan simpan handoff.

| Branch | Assignment | Starter prompt | Phase awal |
|---|---|---|---|
| ghazy | `docs/backend/assignments/ghazy.md` | `prompts/ghazy.md` | G1 |
| fadli | `docs/backend/assignments/fadli.md` | `prompts/fadli.md` | FD1 |
| falih | `docs/backend/assignments/falih.md` | `prompts/falih.md` | FA1 |
| dimas | `docs/backend/assignments/dimas.md` | `prompts/dimas.md` | DM1 |
| devina | `docs/backend/assignments/devina.md` | `prompts/devina.md` | DV1 (UC-41 diblokir) |
| lydia | `docs/backend/assignments/lydia.md` | `prompts/lydia.md` | LY1 |
| vayola | `docs/backend/assignments/vayola.md` | `prompts/vayola.md` | VY1 |
| april | `docs/backend/assignments/april.md` | `prompts/april.md` | AP1 |

## 6. Alur Git setelah distribusi

- Development dilakukan pada branch masing-masing.
- Perubahan shared foundation mengikuti `docs/backend/assignments/04-shared-foundation-change-policy.md`.
- Feature selesai diajukan melalui PR menuju `develop`.
- Jangan membuka PR feature langsung ke `main`.
