# PIC Assignments — Entry Point

Baca `AGENTS.md` di root repository terlebih dahulu. Dokumen ini menjelaskan cara memakai assignment dan starter prompt.

## 1. Onboarding (setelah foundation tersedia di branch masing-masing)

1. Pastikan branch PIC sudah berisi shared foundation yang disetujui.
2. Clone/sinkronkan repo sesuai `docs/backend/developer-setup/08-git-onboarding-and-synchronization.md`.
3. Jalankan `scripts/check-environment.ps1`.
4. Jalankan `scripts/setup-local.ps1`; opsional `-WithDevelopmentData`.
5. Jalankan `php artisan serve` dan `npm run dev`.
6. Pilih assignment sesuai branch.
7. Salin starter prompt dari `prompts/<branch>.md` ke coding agent.
8. Kerjakan satu phase yang disetujui; jangan lanjut otomatis.
9. Review perubahan + jalankan test.
10. Simpan feature handoff (`07-feature-handoff-template.md`).
11. Lanjut phase berikutnya setelah phase sekarang terverifikasi.

## 2. Navigation

| Anggota | Branch | Assignment | Starter prompt |
|---|---|---|---|
| Fadli Sugiardi | `fadli` | [fadli.md](fadli.md) | [prompts/fadli.md](prompts/fadli.md) |
| Ghazy Nabil Al Ghifari | `ghazy` | [ghazy.md](ghazy.md) | [prompts/ghazy.md](prompts/ghazy.md) |
| Falih Afnan Fauzi | `falih` | [falih.md](falih.md) | [prompts/falih.md](prompts/falih.md) |
| Dimas Setiawan Situmorang | `dimas` | [dimas.md](dimas.md) | [prompts/dimas.md](prompts/dimas.md) |
| Devina Budianti Poetri | `devina` | [devina.md](devina.md) | [prompts/devina.md](prompts/devina.md) |
| Lydia Marla Tadung | `lydia` | [lydia.md](lydia.md) | [prompts/lydia.md](prompts/lydia.md) |
| Vayola Aura Mecca | `vayola` | [vayola.md](vayola.md) | [prompts/vayola.md](prompts/vayola.md) |
| Aprila Cahya Nabila | `april` | [april.md](april.md) | [prompts/april.md](prompts/april.md) |

Central references: [UC ownership](01-use-case-ownership.md) · [file ownership](02-file-ownership-matrix.md) · [cross-PIC dependencies](03-cross-pic-dependencies.md) · [shared change policy](04-shared-foundation-change-policy.md) · [Git workflow](05-git-collaboration-workflow.md) · [DoD](06-definition-of-done.md) · [handoff template](07-feature-handoff-template.md).

## 3. Yang tidak perlu dibangun ulang

Laravel project, database schema, seluruh model/enum, login/role middleware, policies, development accounts, frontend Blade, dan setup scripts sudah tersedia. Jangan membuat salinan independen.

## 4. Jika ada masalah

Bedakan setup error (B10 troubleshooting), foundation dependency issue (change policy), feature bug (assignment scope), requirement ambiguity (ask coordinator), cross-PIC blocker (dependency doc), dan prototype yang memang belum dimigrasikan. Jangan menyelesaikan semuanya sendiri dengan reset database atau rebuild foundation.

## 5. Memakai coding agent

Buka repo, verifikasi branch, berikan starter prompt PIC, sebutkan satu phase yang disetujui, review perubahan + test report, lanjut hanya setelah phase terverifikasi. Jangan memberikan `.env`, password, token, atau kredensial ke agent.
