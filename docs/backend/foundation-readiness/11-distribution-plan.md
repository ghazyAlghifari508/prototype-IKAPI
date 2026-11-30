# B12 / 11 — Foundation Distribution Plan

Actual distribution is **not** executed by B12. This document is the conditional procedure after coordinator approval.

## 1. Verified Git state (read-only inspection)

| Item | Actual |
|---|---|
| Working branch | `feature/backend-foundation` |
| HEAD | `ff1688d18711caf69b27f4d0cb2d93339f65bdfb` |
| Upstream | `origin/feature/backend-foundation` at the same commit (verified after push) |
| Local branches | `main`, `prototype-only`, `feature/backend-foundation`, `april`, `devina`, `dimas`, `fadli`, `falih`, `ghazy`, `lydia`, `vayola` |
| Remote branches | `origin/main`, `origin/prototype-only`, `origin/feature/backend-foundation`, and the eight PIC branches |
| `develop` | **Does not exist** locally or remotely |
| B12 changes | Uncommitted working-tree corrections + documentation (see 09) |

Because B12 corrections are not committed, the validated source is the current working tree, not only `ff1688d`. After an approved commit/push, verify the new revision contains those corrections before distribution.

## 2. Prerequisites before distribution

1. Coordinator reviews `FOUNDATION-READINESS-REPORT.md` and the findings.
2. Coordinator resolves or explicitly defers UC-41 (and other open decisions relevant to first phases).
3. Create/approve the integration branch (`develop`) if the team still uses that structure. B12 does not create it.
4. Commit and push the approved foundation (including B12 corrections and docs) with authorization.
5. Confirm no secrets are tracked (`.env`, credentials, `public/build`, `vendor`, `node_modules` are ignored).
6. Re-run the foundation test suite on the exact revision to be distributed.

## 3. Conditional integration procedure

Only after steps 1–6:

```bash
# on the approved foundation revision
git status
git switch feature/backend-foundation
git fetch origin
git log -1 --oneline

# create/switch the approved integration branch (coordinator decision)
git switch -c develop            # only if develop does not exist
git merge --no-ff feature/backend-foundation

# validate the integration revision
php artisan test
```

If `develop` already exists, merge into it instead of creating it. Do not force-push and do not rewrite `main`.

## 4. PIC branch synchronization

For each member, after the approved integration revision exists:

```bash
git status
git fetch origin
git switch <branch>          # ghazy, fadli, falih, dimas, devina, lydia, vayola, april
git merge origin/develop
```

Rules:

- Handle or commit local changes first; never discard them.
- Resolve conflicts using the B11 file-ownership matrix.
- Run the member's affected tests after merging.
- Do not merge all eight branches with one forced script; zero conflicts are not promised.

## 5. Post-distribution verification (each PIC)

1. `git branch --show-current` and `git log -1 --oneline` match the approved revision.
2. Run `scripts/check-environment.ps1` (exit 0).
3. Run `scripts/setup-local.ps1` (or manual setup); do not delete an existing database.
4. Apply pending migrations only (`php artisan migrate`).
5. Optionally seed development data with explicit opt-in.
6. Verify login with a documented development account.
7. Read the assignment document and starter prompt.
8. Start the first approved roadmap phase.

## 6. What not to do

- Do not delete PIC branches, `prototype-only`, or local work.
- Do not force-push or hard-reset as a synchronization strategy.
- Do not change `main` without an approved release decision.
- Do not distribute before the coordinator's explicit approval.
