# AGENTS.md — IKAPI Jawa Barat E-Book Store

Global instructions for every coding agent working in this repository. Read this file first, then the assignment for your branch. Do not assume the whole application is implemented.

## 1. Project status

- Existing Laravel 13 + Blade + Tailwind 4 + Vite 6 + MySQL application (prototype HTML already migrated to Blade).
- Shared backend foundation B1–B10 is available locally: migrations, models/enums, session auth, policies/middleware, guarded development data, domain routes/controllers, shared frontend utilities, setup scripts.
- Feature business logic is **not** finished. Most screens still use fixtures/demo preview until their PIC implements the domain.
- Foundation has **not** been distributed to PIC branches yet. Do not create/merge/push branches on your own.

## 2. Mandatory preflight (every task)

1. `git branch --show-current` and `git status --short`.
2. Identify the assignment from the branch mapping below.
3. Read that assignment document, then the current phase only.
4. Inspect actual source files/contracts referenced by that phase.
5. Check prerequisites; mark missing ones as `BLOCKED`, do not fake them.
6. State a scoped plan; modify only allowed files.
7. Run the relevant checks after the last edit.
8. Report actual changes, tests, limitations, next phase.

If the branch is unknown, stop and ask. Never switch branches, merge, rebase, commit, push, stash or reset without explicit user authorization.

## 3. Branch → assignment

| Branch | Assignment |
|---|---|
| `fadli` | `docs/backend/assignments/fadli.md` |
| `ghazy` | `docs/backend/assignments/ghazy.md` |
| `falih` | `docs/backend/assignments/falih.md` |
| `dimas` | `docs/backend/assignments/dimas.md` |
| `devina` | `docs/backend/assignments/devina.md` |
| `lydia` | `docs/backend/assignments/lydia.md` |
| `vayola` | `docs/backend/assignments/vayola.md` |
| `april` | `docs/backend/assignments/april.md` |
| `feature/backend-foundation` | current foundation phase instructions only |
| `main` | no direct feature development unless explicitly approved |

Starter prompts: `docs/backend/assignments/prompts/<branch>.md`.

## 4. Non-negotiable architecture rules

Use the existing:
- MySQL schema from `database/migrations/` (never add/edit migrations without coordinated approval).
- Eloquent models `app/Models/` and enums `app/Enums/`.
- Session authentication B6 (`POST /masuk`, `POST /keluar`, `auth` middleware).
- Authorization B7 (`app/Policies/`, `role:*`, `active`, `publisher.approved`, `readBook` gate).
- Development data B8 (`DevelopmentSeeder`, accounts/scenarios docs).
- Domain routes/controllers/frontend entry points from B9.
- Setup workflow B10 (`scripts/`, docs/backend/developer-setup).

Never:
- Install Laravel Breeze or another auth starter.
- Rebuild models, migrations, seeders, auth, authorization, or setup scripts.
- Create a second schema, second cart/order/payment/entitlement authority, or fake fulfillment.
- Trust browser identity/role/price/payment status/entitlement.
- Add Midtrans SDK or payment fulfillment (Ghazy owns it).
- Implement another PIC's UC.
- Redesign the frontend; preserve Blade/Tailwind structure, classes, icons, assets, responsive behavior, and `docs/design/prototype-copy/`.
- Add Docker as a requirement, React/Vue/Inertia, or new dependencies without approval.

## 5. Security and data safety

- Enforce authentication, authorization, ownership, validation, CSRF, and business invariants server-side.
- Do not expose passwords, hashes, APP_KEY, sessions, bank data, gateway payloads, or private files.
- No demo/localStorage state may authorize a real operation or produce fake success.
- Database mutations only on a verified local development DB; automated mutation tests only on the disposable `_test` DB (B4/B8/B10).
- Never use `migrate:fresh|refresh|reset` or `db:wipe` as a fix. Never overwrite `.env`/APP_KEY or reset dev passwords.
- No real email/Midtrans/payout calls in seeders/tests.

## 6. Actual commands (B10)

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1
php artisan serve
npm run dev
npm run build
php artisan migrate
php artisan db:seed --class=DevelopmentSeeder
php artisan test
vendor/bin/phpstan analyse --memory-limit=1G
```

Tool not on PATH: pass `-PhpPath`, `-ComposerPath`, `-NodePath`, `-NpmPath` to the scripts. Setup details: `docs/backend/developer-setup/`.

## 7. Implementation workflow

- Execute one approved phase at a time; do not continue to the next phase without instruction.
- Each phase must produce a coherent, testable result; no placeholder classes/migrations/fake endpoints.
- Add feature tests for validation, auth/ownership, positive/negative business behavior, persistence, and contract compatibility.
- Preserve historical order/payment snapshots; never recompute old values from the current catalog.
- For missing provider behavior, use approved contracts + seeded data + test doubles; never a production fake.

Definition of Done: `docs/backend/assignments/06-definition-of-done.md`.
Feature handoff: `docs/backend/assignments/07-feature-handoff-template.md`.
Shared changes: `docs/backend/assignments/04-shared-foundation-change-policy.md`.
Ownership: `docs/backend/assignments/02-file-ownership-matrix.md`.
Dependencies: `docs/backend/assignments/03-cross-pic-dependencies.md`.
Git: `docs/backend/assignments/05-git-collaboration-workflow.md`.

## 8. Reporting rules

Report evidence, not claims:
- Files changed and why.
- Actual commands run and their results (`PASSED`, `FAILED`, `NOT EXECUTED`, `BLOCKED`).
- Known limitations and remaining dependencies.
- Whether the work is `IMPLEMENTED`, `VERIFIED`, `READY FOR INTEGRATION`, `INTEGRATION VERIFIED`, or `BLOCKED`.

Never claim a feature is complete because a page renders, a route exists, a seeder created rows, or a build passed. Never invent test output or bugs.

## 9. Reference index

- Audit/requirements: `docs/backend/audit/`
- Database: `docs/backend/database/`
- Architecture/contracts: `docs/backend/architecture/`, especially `contracts/`
- Models/enums: `docs/backend/models/`
- Auth/authz: `docs/backend/authentication/`, `docs/backend/authorization/`
- Development data/scenarios: `docs/backend/development-data/`
- Frontend transition: `docs/backend/frontend-integration/`
- Local setup: `docs/backend/developer-setup/`
- Assignments: `docs/backend/assignments/`

When a document and source code disagree, source code is the truth; document the mismatch instead of silently adapting code.
