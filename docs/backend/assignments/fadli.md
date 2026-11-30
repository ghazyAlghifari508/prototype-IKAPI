# PIC Assignment — Fadli Sugiardi

> Branch: `fadli` · Assignment version: B11. Read root `AGENTS.md` first. Source code is the source of truth; this document scopes work, it does not implement it.

## 1. Official Scope

- **PIC:** Fadli Sugiardi
- **Branch:** `fadli`
- **Assigned UC:** UC-01, UC-02, UC-03, UC-26, UC-28, UC-29
- **Domain:** Authentication dan buyer account (serta pengajuan/status penerbit)
- **Out of scope:** Approval/rejection decision (Devina), admin account operations, buyer transactions/checkout, publisher portal business features.

## 2. Use Case Requirements

| UC | Official description | Required backend behavior | Current status |
|---|---|---|---|
| UC-01 | Registrasi Akun pembeli | Validasi input, user buyer aktif, buyer profile, password hash, email verification bila disetujui. | Demo UI; backend register belum ada. |
| UC-02 | Login akun terdaftar | Gunakan B6 `POST /masuk`; session, redirect role, error terkontrol. | Backend login tersedia; UX/feature tests pending. |
| UC-03 | Mengelola profil (nama, foto, alamat) | GET/PUT profil milik sendiri; validasi; avatar/address bila disetujui. | Demo localStorage. |
| UC-26 | Chatbot bantuan & rekomendasi | Keputusan produk/endpoint belum ada; jangan membuat persistence tanpa requirement. | Script demo. |
| UC-28 | Registrasi akun penerbit | Pengajuan penerbit persisted (publisher_profile pending + verification/audit sesuai contract), status page nyata. | Demo localStorage. |
| UC-29 | Login akun penerbit | B6 login + approval-aware redirect; pending/rejected ditangani B7. | Backend login ada; demo status. |

## 3. Feature Boundaries

**In scope:** Registrasi resources/views/buyer/penerbit, login/logout UX, reset password, profil/pengaturan buyer, status pengajuan penerbit.

**Explicitly out of scope:** Approval/rejection decision (Devina), admin account operations, buyer transactions/checkout, publisher portal business features.

## 4. Current Implementation Status

| Area | Actual current state | Missing business implementation |
|---|---|---|
| Register pages | `Auth\RegisterPageController`, `auth-demo/register.blade.php`, `resources/js/ikapi/p6/auth/register.js` | Backend registration + publisher application persistence |
| Login/logout | `Auth\LoginController` B6, `Auth\LoginPageController`, forms | Feature UX/tests; demo session removal |
| Password reset | `Auth\PasswordResetPageController`, `auth-demo/forgot-password.blade.php` | POST email/reset + token lifecycle |
| Profile/settings | `Account\ProfilePageController`, views, `p6/account/*.js` | Persisted profile update/avatar/address |
| Publisher status | `Publisher\StatusPageController`, `auth-demo/publisher-status.blade.php` | Real application status/history |

B9 shared identity/layout/routes are available. Demo modules run only when `App\Support\Frontend\DemoPreview::enabled()` is true; production is hard-off. Do not treat fixtures/localStorage as authoritative after integration.

## 5. Shared Foundation Dependencies

- **Models/relationships:** `User`, `BuyerProfile`, `PublisherProfile`, `PublisherVerification`; relations `User::buyerProfile()`, `User::publisherProfile()`, `PublisherProfile::verifications()`
- **Enums:** `UserRole`, `AccountStatus`, `PublisherStatus`
- **Authentication:** B6 session (`POST /masuk`, `POST /keluar`, `auth`, `active`).
- **Authorization:** `UserPolicy` (view/update/manageStatus), `PublisherProfilePolicy`, `PublisherVerificationPolicy`
- **Shared utilities:** `resources/js/ikapi/shared/http.js`, `form-errors.js`, `notifications.js`, `session-context.js`; `x-ikapi.form-field`; session-aware layouts.
- **Contracts:** B3 `docs/backend/architecture/contracts/identity-access.md`; B6 auth architecture; B8 accounts.
- **Development scenarios:** ACC-ADMIN, BUYER-A/B/EMPTY/INACTIVE/SUSPENDED/UNVERIFIED, PUB-05/06; B8 accounts.

Do not add migrations/models/enums/auth/authz/seeders for these.

## 6. Actual Source Code Entry Points

| Route / file | Actual implementation | Status |
|---|---|---|
| `GET /masuk` `login` | `Auth\LoginPageController@show` | IMPLEMENTED |
| `POST /masuk` `login.store` | B6 `Auth\LoginController@store` | IMPLEMENTED/VERIFIED |
| `POST /keluar` `logout` | B6 `Auth\LoginController@destroy` | IMPLEMENTED/VERIFIED |
| `GET /daftar` `register` | `Auth\RegisterPageController@show` | page only |
| `GET /lupa-kata-sandi` `password.request` | `Auth\PasswordResetPageController@show` | page only |
| `GET /verifikasi-email` `verification.notice` | `Auth\EmailVerificationPageController@show` | page only |
| `GET /onboarding` `onboarding` | `Auth\OnboardingPageController@show` | page only |
| `GET /akun/profil`, `/akun/pengaturan` | `Account\ProfilePageController` | page only |
| `GET /status-pendaftaran-penerbit` | `Publisher\StatusPageController@show` | page only |

## 7. File Ownership

**Owned / primary:** `Auth\*PageController`, `Account\ProfilePageController`, `Account\HelpPageController`, `routes/web/auth.php`, `routes/web/account.php`, `resources/views/auth-demo/*`, `resources/views/buyer/account/*`, `resources/js/ikapi/p6/auth/*`, `p6/account/*` (sesuai phase).

**Shared/coordinate:** `Auth\LoginController` (B6), `app/Models/User.php`, layouts/auth, `resources/views/components/ikapi/form-field.blade.php`, shared JS.

**Protected:** migrations, `app/Models`, `app/Enums`, middleware, policies, `routes/web.php` registration, layouts/header/sidebar, `app.js`/shared JS, setup scripts, lockfiles, test isolation. See `02-file-ownership-matrix.md` and `04-shared-foundation-change-policy.md`.

## 8. Cross-PIC Integration Contracts

| Dependency | Provider | Contract / source | Consumer responsibility |
|---|---|---|---|
| Identity/session | Fadli/B6 | `docs/backend/architecture/contracts/identity-access.md` | Consume `$request->user()`, never browser identity |
| Publisher approval | Devina | `PublisherProfilePolicy` | Fadli submits; Devina decides |
| Buyer profile fields | Fadli/B5 | `buyer_profiles` | address rule D-20 unresolved |

Do not create a second authority for cart, order, payment, entitlement or financial records. If a contract is missing, document the blocker instead of inventing a parallel implementation.

## 9. Development Accounts and Scenarios

Gunakan `buyer.a@example.test` (aktif), `buyer.inactive@example.test`, `buyer.unverified@example.test`, `publisher.pending@example.test`, `publisher.rejected@example.test`. Jangan membuat akun manual; gunakan B8 seeder.

Accounts/passwords: `docs/backend/development-data/04-development-accounts.md` (password from local `.env`, never committed). Scenarios: `docs/backend/development-data/05-scenario-catalog.md`.

## 10. Implementation Roadmap

Execute **one phase at a time**; do not start the next phase without explicit instruction. Each phase must leave the repository coherent and tests runnable.

### FD1 — Buyer registration backend

- **Objective:** Persist buyer account + profile with validation and secure password.
- **Prerequisites:** B6/B5/B8 available; route page exists.
- **Related UC:** UC-01
- **Files to inspect:** `routes/web/auth.php`, `Auth\RegisterPageController`, `auth-demo/register.blade.php`, `resources/js/ikapi/p6/auth/register.js`, `User`, `BuyerProfile`.
- **Allowed changes:** Auth register controller/request, auth route (add POST), register view/JS, `tests/Feature/Auth`.
- **Tasks:** Add FormRequest; create user role=buyer status=active; buyer profile; hash password; email_verified handling; translate errors; remove demo success.
- **Integration dependencies:** None (B6).
- **Required tests:** Valid registration; duplicate email; weak/mismatched password; role/status cannot be injected; profile created.
- **Acceptance:** POST creates correct identity/profile; invalid/duplicate handled; no browser role assignment.
- **Deliverable:** Registration endpoint + tests + handoff.
- **Out of scope:** Email sending/verification provider; publisher application.

### FD2 — Login/logout UX completion

- **Objective:** Use B6 as-is; remove demo identity authority from login flow.
- **Prerequisites:** FD1 optional; B6 tests green.
- **Related UC:** UC-02
- **Files to inspect:** `Auth\LoginPageController`, `resources/js/ikapi/p6/auth/login.js`, auth layout, B6 `LoginRequest`.
- **Allowed changes:** Login page/JS, auth tests.
- **Tasks:** Remove demo session writes from real login path; keep server errors/redirect; verify inactive denial and role redirects; no bypass.
- **Integration dependencies:** None.
- **Required tests:** Valid/invalid credentials; inactive/suspended; resources/views/buyer/resources/views/publisher/admin redirect; CSRF; session regeneration.
- **Acceptance:** All auth outcomes server-authoritative; no demo localStorage identity used for real access.
- **Deliverable:** Login UX + tests.
- **Out of scope:** Remember-me policy change, admin login (Devina).

### FD3 — Password reset

- **Objective:** Implement forgot-password request + reset using Laravel broker.
- **Prerequisites:** FD1/B6; mail log driver.
- **Related UC:** UC-01/02 support
- **Files to inspect:** `Auth\PasswordResetPageController`, forgot views, `config/auth.php`, password_reset_tokens migration.
- **Allowed changes:** Password reset controller/requests/routes/views tests.
- **Tasks:** POST email (throttled); reset form/token; hash new password; neutral response; tests token lifecycle.
- **Integration dependencies:** None; do not expose whether email exists.
- **Required tests:** Known/unknown email; valid/invalid/expired token; password change; login after reset.
- **Acceptance:** Reset works via broker; no enumeration; existing sessions policy documented.
- **Deliverable:** Reset workflow + tests.
- **Out of scope:** Custom mail branding.

### FD4 — Buyer profile & settings

- **Objective:** Persist profile display/update and approved settings.
- **Prerequisites:** FD1/FD2; address decision D-20.
- **Related UC:** UC-03
- **Files to inspect:** `Account\ProfilePageController`, `resources/views/buyer/account/*`, `resources/js/ikapi/p6/account/*.js`, `buyer_profiles`.
- **Allowed changes:** Account controllers/requests/routes/views/JS/tests.
- **Tasks:** GET own profile; PUT allowed fields (name/phone/address/avatar only if approved); keep role/status immutable; old input except secrets.
- **Integration dependencies:** D-20 address decision.
- **Required tests:** Owner update; cross-user denial; role/status injection denied; validation errors; no plaintext secrets.
- **Acceptance:** Only owner updates approved fields; UI shows server data.
- **Deliverable:** Profile/settings + tests.
- **Out of scope:** Preferences feature without schema.

### FD5 — Publisher registration & status

- **Objective:** Persist publisher application and show real status; approval stays Devina.
- **Prerequisites:** FD1/FD2; publisher schema B5.
- **Related UC:** UC-28/29
- **Files to inspect:** `Publisher\StatusPageController`, `resources/js/ikapi/p6/auth/register.js`, `publisher-status.js`, `PublisherProfile`, `PublisherVerification`.
- **Allowed changes:** Publisher application controller/request/route/view/JS/tests.
- **Tasks:** Create publisher user/profile pending; required fields/IKAPI number; status page reads profile; prevent duplicate; pending can log in but portal blocked.
- **Integration dependencies:** Devina approval transition; email notification decision.
- **Required tests:** Valid/invalid application; duplicate; pending login redirect; rejected status; no self-approval.
- **Acceptance:** Application persisted; status truthful; no client-only status.
- **Deliverable:** Publisher onboarding + tests.
- **Out of scope:** Approval/rejection action (Devina).

### FD6 — Chatbot/help decision & optional implementation

- **Objective:** Only implement if product requirement/contract exists.
- **Prerequisites:** Requirement clarification (no persistence contract).
- **Related UC:** UC-26
- **Files to inspect:** `Account\HelpPageController`, chatbot views/JS, `faq.json`.
- **Allowed changes:** Help/chatbot only if approved.
- **Tasks:** If no approved contract: document BLOCKED; do not invent table/API.
- **Integration dependencies:** Requirement decision.
- **Required tests:** N/A until approved.
- **Acceptance:** No speculative chatbot persistence.
- **Deliverable:** Decision/blocker note or approved implementation.
- **Out of scope:** AI provider integration without requirement.

### FD7 — Security tests & handoff

- **Objective:** Consolidate auth/profile security coverage and handoff.
- **Prerequisites:** FD1–FD5 implemented.
- **Related UC:** all
- **Files to inspect:** Auth/account tests, B6/B7 regression.
- **Allowed changes:** Tests/handoff docs only.
- **Tasks:** Run auth/profile tests; document remaining gaps; feature handoff.
- **Integration dependencies:** None.
- **Required tests:** `php artisan test tests/Feature/Auth` + new domain tests.
- **Acceptance:** Green relevant tests; handoff complete.
- **Deliverable:** Handoff + evidence.
- **Out of scope:** Unrelated refactors.


## 11. Testing Requirements

- Registration duplicates/validation/role injection.
- Login invalid/inactive; redirects; CSRF/session.
- Password reset token lifecycle + enumeration safety.
- Profile ownership and forbidden field changes.
- Publisher application duplicate/status/permission.

Use Pest/PHPUnit and the B4 test database guard. No SQLite substitution, no weakened assertions, no fabricated results. Report `PASSED/FAILED/NOT EXECUTED/BLOCKED`.

## 12. Acceptance Criteria

- Buyer/publisher accounts persisted via shared schema.
- B6/B7 unchanged and enforced.
- No demo identity/role authority.
- Existing auth UI preserved.
- Tests run and reported.

A UC is complete only when the behavior is implemented, authorized, persisted/read correctly, tested, and the UI uses authoritative server state. Page render/build/seed alone is not completion. Statuses: `IMPLEMENTED`, `VERIFIED`, `READY FOR INTEGRATION`, `INTEGRATION VERIFIED`, `BLOCKED`.

## 13. Forbidden Changes

- Mengubah migration/schema, model/enum relationship, middleware, policy, atau auth mechanism.
- Membuat migration/model/auth/authz/seeder/checkout/payment implementation independen.
- Mengubah URL/nama route/middleware shared atau memindahkan route keluar dari middleware group.
- Mengubah layout/header/sidebar/visual design/prototype HTML.
- Menambah dependency, SDK Midtrans, Docker, Breeze, React/Vue/Inertia.
- Commit/push/merge/rebase/reset/force push/stash/branch deletion/distribusi foundation.
- Menjalankan migrate:fresh/refresh/reset/db:wipe pada database development/shared.
- Menaruh credential/secret di source/docs/log atau memakai data customer/bank nyata.
- Mengklaim feature selesai tanpa test/verifikasi aktual atau memakai dummy success saat backend gagal.
- Mengubah B6 guard/LoginRequest semantics tanpa coordinated approval.
- Menambahkan role/status ke mass-assignment User.

## 14. Integration Handoff Requirements

Gunakan `07-feature-handoff-template.md`. Sertakan provider/consumer contract, test evidence, shared change requests, remaining blockers.

## 15. Unresolved Requirements

- Email verification scope (no MustVerifyEmail implemented).
- Address D-20.
- Chatbot product/endpoint decision.
- Publisher approval notification/email (B6 decision).

## Commands (B10)

```powershell
- Environment check: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1`
- Setup: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1`
- Seeding: `php artisan db:seed --class=DevelopmentSeeder` (after local `DEVELOPMENT_SEED_*` config)
- Run: `php artisan serve` + `npm run dev`
- Tests: `php artisan test` (disposable `ikapi_marketplace_test`)
```
