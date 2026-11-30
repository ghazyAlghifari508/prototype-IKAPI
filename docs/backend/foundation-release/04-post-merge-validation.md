# D1 / 04 — Post-Merge Validation

## Integrated revision

| Item | Actual |
|---|---|
| Distribution branch | `develop` |
| Integrated SHA | `a277013e825f8905f7bdc2afc35f6b334f95235d` (merge commit of PR #10) |
| Foundation head | `a54ec8fa47e94061df6136fab3cce31e1f9c45e9` |
| Ancestry | `a54ec8f` **is** an ancestor of `origin/develop` (verified) |
| Tree comparison | `git diff a54ec8f origin/develop` → **identical tree** |
| Source branch preserved | `origin/feature/backend-foundation` still at `a54ec8f` |

Because the merge tree is byte-identical to the B12-validated foundation head, the integrated revision inherits the B12 validation evidence; CI was also run on that exact head.

## Checks executed

| Check | Result | Evidence |
|---|---|---|
| GitHub CI (Pint, npm build, full test suite) on PR head | PASS | CI job `ci`, 1m24s |
| Post-merge local foundation suite | **320 passed, 0 failed, 0 skipped, 1826 assertions (113 s)** | `php artisan test` on the integrated tree |
| Ancestry verification | PASS | `git merge-base --is-ancestor a54ec8f origin/develop` |
| Tree equivalence | PASS | empty `git diff` |
| Protected branches unchanged | PASS | remote SHAs identical to pre-D1 |
| Remote `develop` SHA | `a277013e825f8905f7bdc2afc35f6b334f95235d` | `git ls-remote` |

## Local post-merge suite

Command: `php artisan test` on the tree matching `origin/develop`. Result: **320 passed, 0 failed, 0 skipped, 1826 assertions, 113 s**.

## Database safety

No migration or destructive operation was executed against the normal development database during D1. Post-merge runtime checks use the forced disposable `ikapi_marketplace_test` database.

## Unexecuted / deferred checks

- Browser visual QA (outside D1 scope).
- Distribution to PIC branches (D2).
- Actual Midtrans integration (PIC work).
