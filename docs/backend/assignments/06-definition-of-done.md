# B11 / 06 — Definition of Done

A UC is not done because a controller/page/button/route/seeder/build exists.

## 1. Functional

- Official UC behavior implemented; inputs validated; positive/negative scenarios handled.
- Actual data read/written correctly; failure responses match B3 contracts.
- No fake success or silent fallback to fixtures.

## 2. Authentication / authorization

- Real B6 identity; B7 role/ownership/account eligibility enforced server-side.
- Unauthorized/cross-owner requests denied; no sensitive data exposed.

## 3. Database

- Shared schema/models/enums/statuses; valid foreign keys; invariants preserved.
- No duplicate persistence authority; historical snapshots preserved.
- No destructive migration/reset.

## 4. Frontend

- Existing Blade/JS used; visual structure preserved.
- Server response authoritative; obsolete demo behavior for the feature removed only after consumer check.
- Validation messages, loading, empty vs failure states correct; no duplicate requests.
- No unrelated redesign.

## 5. Cross-domain

- Approved provider/consumer contract used; no duplicate business operation.
- Outstanding dependency documented; test doubles never ship as production bypass.
- Final integration test planned/executed when both sides exist.

## 6. Quality

- No unresolved class/import/route references; no duplicated shared infrastructure; no unrelated refactor.
- Syntax/build/static checks run; relevant tests added and run.

## 7. Completion status (do not conflate)

| Status | Meaning |
|---|---|
| `IMPLEMENTED` | Source code exists |
| `VERIFIED` | Relevant actual tests executed and passed |
| `READY FOR INTEGRATION` | Scope + available contracts ready to merge |
| `INTEGRATION VERIFIED` | Actual cross-PIC behavior tested |
| `BLOCKED` | Actual prerequisite missing |

## 8. Evidence

Test report includes command, result, failures, not-executed items + reason. No credentials/private data. Shared-file changes require change request reference and approval status.
