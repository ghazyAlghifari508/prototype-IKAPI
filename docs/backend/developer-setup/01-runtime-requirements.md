# B10 / 01 — Runtime Requirements

Verified on the project machine on 2026-11-30. “Required” comes from `composer.json`, `composer.lock`, `package.json`, B4 database decisions and actual commands.

## 1. Required toolchain

| Component | Required | Actual verified | Status |
|---|---|---|---|
| PHP CLI | `^8.4` (`composer.json`) | 8.4.27 (ZTS) | verified |
| PHP extensions | `pdo`, `pdo_mysql`, `openssl`, `mbstring`, `ctype`, `fileinfo`, `tokenizer`, `xml`, `dom`, `filter`, `hash`, `iconv`, `json`, `libxml`, `session`, `pcre` | all enabled | verified |
| Composer | 2.x | 2.10.3 (`composer.phar`) | verified |
| Node.js | 18+ (Vite 6); 20/22 LTS recommended | v22.23.4 | verified |
| npm | bundled with Node | 10.9.9 | verified |
| MySQL server | 8.x (B4 tested 8.4.3); MariaDB not approved | 8.4.3 | verified |
| Git | 2.x | 2.52.0.windows.1 | verified |
| PowerShell | Windows PowerShell 5.1+ | 5.1.26100 | verified |

`intl`, `zip`, `gd`, `bcmath`, `sodium`, `xsl` are installed on the verified machine but are **not mandatory** for the current dependency set. `composer check-platform-reqs` confirms the lockfile requirements; `pdo_mysql` is additionally required by the MySQL connection.

## 2. Tool classification

| Tool | Classification |
|---|---|
| Git | Required for the repository workflow |
| PHP CLI 8.4 | Required |
| Composer 2 | Required |
| Node.js + npm | Required for Vite/Tailwind |
| MySQL 8 server + PHP pdo_mysql | Required |
| PowerShell 5.1+ | Required for automation; manual setup available |
| phpMyAdmin / MySQL Workbench | Optional |
| VS Code / another editor | Optional |
| Laragon / XAMPP | Optional tool provider |
| Docker / Laravel Sail | **Not required** |

## 3. Platform notes

- Windows is the primary environment; scripts were validated only on Windows PowerShell 5.1 (Build 26100). PowerShell 7 (`pwsh`) was not installed, so it is **not verified**.
- Linux/macOS: manual setup commands are documented, but the `.ps1` automation is Windows-only and not claimed cross-platform.
- MySQL client (`mysql.exe`) is optional; Laravel’s PDO connection is the authoritative database check. In the verified environment `php`, `node`, and `mysql` were not on the default PATH, which is why the scripts accept explicit path parameters.

## 4. Optional/future dependencies

- Midtrans SDK/keys: **not required** for local setup; owned by the payment feature branch.
- Queue worker/Redis/mail server: not required (`QUEUE_CONNECTION=sync`, `MAIL_MAILER=log`).
- Browser QA tooling (Playwright) is already a dev dependency but not part of B10 setup validation.
