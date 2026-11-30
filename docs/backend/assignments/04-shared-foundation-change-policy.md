# B11 / 04 — Shared Foundation Change Policy

Foundation files are protected by default but not immutable. A PIC may request a change; only an approved coordinated change may modify them.

## 1. Change categories

| Category | Meaning | Approval |
|---|---|---|
| Local feature change | Only the PIC's domain files | PIC scope / phase authorization |
| Shared-compatible extension | Adds capability without breaking existing contracts | affected PIC review |
| Shared breaking change | Schema/model/enum/relationship/route/behavior used by others | coordinator + affected PICs |
| Security-critical correction | Actual vulnerability fix | immediate report + coordinated foundation correction |

## 2. Mandatory change request

```text
Change ID:
Requested by:
Related branch:
Related use case:

Actual problem:
Evidence and affected source files:

Why the existing foundation is insufficient:

Proposed change:

Affected database entities:
Affected models:
Affected contracts:
Affected routes:
Affected PICs:

Backward compatibility:
Migration impact:
Data integrity impact:
Security impact:

Alternative approaches:

Required tests:

Recommended implementation owner:

Approval status:
```

Do not open a request for a speculative future need. Include actual error/evidence and the smallest viable change.

## 3. Coordination workflow

```text
PIC finds an actual shared dependency problem
  → verify source + existing contract
  → write scoped change proposal
  → coordinator reviews impact
  → affected PICs receive the contract update
  → approved foundation correction
  → regression tests
  → distribute through the approved integration branch
```

Never modify shared foundation only on a personal branch to work around a local feature problem.

## 4. Database/migration changes

- Do not edit an already-distributed migration.
- New schema needs a coordinated migration plan: forward compatibility, existing data, existing DB states, rollback consequences, isolated migration tests.
- Members must not be forced to run `migrate:fresh` after receiving a schema change.

## 5. Work continuation

If a shared change is pending, continue independent work that does not depend on it. Mark the blocked operation `BLOCKED`. Do not bypass authentication/authorization/financial verification/database constraints with a production workaround.

## 6. Protected capabilities

Schema, shared models/relationships, enums, auth guard/login/logout, role middleware, policies, central route registration, shared layouts/header/sidebar, shared JS HTTP/session utilities, setup scripts, lockfiles, `phpunit.xml`, test DB guards. See `02-file-ownership-matrix.md`.

## 7. Security-critical corrections

Report immediately with reproduction/evidence. Do not disclose secrets. Fix only the actual issue, add a regression test, and document affected consumers. Do not combine it with unrelated refactoring.
