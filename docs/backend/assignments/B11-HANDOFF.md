# B11 HANDOFF — PIC Guidelines & Agent Instructions → B12

## A. Phase summary

B11 menyiapkan instruction system untuk 8 PIC:

- root `AGENTS.md` (global rules, preflight, branch map, safety, commands, reporting);
- centralized governance docs: UC matrix, file ownership, cross-PIC dependencies, shared-change policy, Git workflow, DoD, handoff template, beginner entry point;
- 8 assignment documents with actual source entry points, dependencies, ordered roadmaps (51 phases total), tests and acceptance criteria;
- 8 ready-to-copy starter prompts;
- validation of UC coverage, branches, links, source paths, contract consistency and safety.

No feature business logic, schema/model/auth/authz/frontend/dependency/setup/script changes. No branch distribution.

## B. Repository state

| Item | Condition |
|---|---|
| Branch | `feature/backend-foundation` |
| Starting commit | `bc5db0ee1ed0acf42eb28ce5a3525e145d65b94a` |
| Existing instructions | none existed; `AGENTS.md` was gitignored. `.gitignore` line `/AGENTS.md` removed so the required deliverable is trackable |
| Root instructions | new `AGENTS.md` |
| Central docs | `docs/backend/assignments/{README,01..08,B11-HANDOFF}.md` |
| PIC assignments | `docs/backend/assignments/{fadli,ghazy,falih,dimas,devina,lydia,vayola,april}.md` |
| Starter prompts | `docs/backend/assignments/prompts/*.md` (8) |
| README | minimal link to assignments added; setup docs not duplicated |
| Application code | untouched |
| Git | no commit/push/merge/branch distribution |

## C. Official assignment verification

- 46 unique UC (UC-01…UC-46); 8 PIC.
- Missing UC: none.
- Duplicate/ambiguous:
  - **UC-41**: summary says Devina; B1 matrix + Lydia scope say Lydia. Matrix follows B1; documented as unresolved; no implementation until coordinator decides.
  - **UC-25**: official Lydia/Aprila overlap (management vs display) documented with technical boundary.
  - **UC-46**: no individual DOCX definition; roadmap conditional.
- Unassigned/blocked features: community (no schema/owner), chatbot/help persistence (no contract), additional monitoring beyond UC-43, viewing history (UC-27 with Vayola but D-30 deferred).

## D. Instruction inventory

| File | Responsibility |
|---|---|
| `AGENTS.md` | global agent entry, preflight, branch mapping, safety, commands, reporting |
| `assignments/README.md` | beginner onboarding, navigation, agent usage |
| `01-use-case-ownership.md` | 46-UC matrix + ambiguity notes |
| `02-file-ownership-matrix.md` | actual foundation/PIC/shared/read-only/unassigned paths |
| `03-cross-pic-dependencies.md` | provider-consumer matrix, independent strategy, unresolved contracts |
| `04-shared-foundation-change-policy.md` | change categories, proposal, coordination, migration rules |
| `05-git-collaboration-workflow.md` | actual branches, distribution boundary, sync/conflict/PR rules |
| `06-definition-of-done.md` | functional/security/DB/frontend/integration/quality + statuses |
| `07-feature-handoff-template.md` | required handoff format/evidence |
| `08-instruction-validation-report.md` | actual validation results |
| `<branch>.md` | PIC assignment: 15 sections, roadmap, tests, acceptance |
| `prompts/<branch>.md` | ready-to-copy scoped starter prompt |

## E. Shared foundation protection

Protected: migrations, models/relationships, enums, middleware, policies, B6 auth, central route registration, layouts/header/sidebar, shared JS HTTP/session utilities, setup scripts, lockfiles, `phpunit.xml`, test DB guards.

Allowed: domain controllers/requests/services/routes in the domain file, domain Blade/JS, feature tests, approved factory states under tests.

Change procedure: `04-shared-foundation-change-policy.md` (proposal → coordinator review → affected PICs → approved correction → regression → integration branch).

Remaining risks: shared layouts/header/sidebar, `routes/web/*`, `app.js`, cart page composition, admin/publisher shared pages, fixtures. Do not fork them.

## F. Cross-PIC contracts

Canonical chain: identity (Fadli/B6) → catalog/price (Vayola/Dimas) → cart (Falih) → checkout/payment (Ghazy) → entitlement (Devina) → reader (Falih), invoice (Devina), history (Aprila), earnings/withdrawal (Dimas) → admin processing (Lydia).

Available: models/enums/policies, B8 seed scenarios (COM/LIB/REV/FIN/WDR), B9 entry points, B10 setup.
Outstanding behavior: cart CRUD, checkout/order endpoint, Midtrans/webhook/fulfillment, entitlement grant, reader delivery, invoice, publisher reporting/withdrawal, admin CRUD/moderation.
Unresolved rules: D-12 fee, D-13 minimum, D-14 proof actor, D-17 refund, D-18 availability, D-11 review scale, D-30 viewing history, community ownership.

## G. PIC readiness

| PIC | Assignment | Phases | Foundation/data | Independent start | Blockers |
|---|---|---|---|---|---|
| Fadli | `fadli.md` | 7 | B6/B7 + B8 accounts | yes | email verification/chatbot decisions |
| Ghazy | `ghazy.md` | 7 | models + B8 commerce | yes | Midtrans credentials/D-09; fee D-12; expiry/retry policy |
| Falih | `falih.md` | 6 | models + B8 cart/library/reviews | yes | protected file delivery; D-11 |
| Dimas | `dimas.md` | 6 | models + B8 publisher/finance | yes | D-12/D-13/D-18; D-14 |
| Devina | `devina.md` | 6 | models + B8 paid orders/library | yes | D-17; invoice PDF choice; UC-41 ambiguity |
| Lydia | `lydia.md` | 6 | models + B8 moderation/finance/content | yes | UC-45 D-14; UC-46 definition; community; UC-41 ambiguity |
| Vayola | `vayola.md` | 6 | models + B8 catalog | yes | preview assets; D-30 deferred |
| Aprila | `april.md` | 7 | models + B8 data | yes | UC-25 boundary; proof D-14 |

No PIC feature is claimed implemented; readiness = instruction/data/infrastructure available.

## H. Instructions for B12

Validate against actual source/runtime:

- B1–B11 deliverables and completeness.
- Schema/model/enum compatibility and migration status.
- B6 authentication/B7 authorization, seeded accounts, permissions.
- B8 seeder safety/data integrity.
- B9 route/controller/layout/JS compatibility.
- B10 setup workflow (fresh and existing installation, PowerShell).
- Instruction accuracy: 46 UC coverage, UC-41 decision, links/paths, contract consistency.
- All-PIC readiness and remaining blockers.
- Foundation distribution readiness and final approval.

Do not treat documentation presence as runtime verification. Full B4–B9 regressions remain B12's job.

## I. Outstanding issues

- UC-41 official ownership ambiguity (Devina vs Lydia/B1).
- UC-46 individual definition unavailable.
- UC-45 proof uploader conflict (D-14).
- D-12/D-13/D-17/D-18 business decisions.
- D-11 review dimensions.
- D-30 viewing history deferred.
- Community schema/owner unassigned.
- Chatbot/help persistence contract absent.
- No live coding-agent compliance test.
- No foundation distribution; B12 + approval required.

## J. Readiness status

**`READY FOR B12 WITH NON-BLOCKING OPEN QUESTIONS`**

Instructions, matrices, roadmaps and prompts are complete and internally validated (46 UC, 8 branches, 0 broken links/paths, 51 phases). Open items are business/ownership decisions and validation-scope items (fresh-install/PowerShell 7/live agent) for B12—not missing instruction files. Foundation is not approved for distribution yet.
