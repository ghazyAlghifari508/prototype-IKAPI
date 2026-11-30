# B11 / 05 — Git Collaboration Workflow

B11 documents the workflow. No branch was created/pushed/merged and the foundation was not distributed.

## 1. Actual branches

Verified: `main`, `prototype-only`, `feature/backend-foundation`, `fadli`, `ghazy`, `falih`, `dimas`, `devina`, `lydia`, `vayola`, `april`. There is **no `develop` branch** currently; target diagram below is conceptual.

```text
main
  └── <approved integration branch>       (currently foundation lives on feature/backend-foundation)
        ├── fadli
        ├── ghazy
        ├── falih
        ├── dimas
        ├── devina
        ├── lydia
        ├── vayola
        └── april
```

## 2. Foundation distribution (after B12 + approval only)

1. Review shared foundation.
2. Integrate into approved integration branch.
3. Verify integration branch.
4. Synchronize foundation to each PIC branch.
5. Run local setup verification.
6. Start feature development.

Not performed in B11.

## 3. Daily workflow

- Verify branch (`git branch --show-current`) and working tree (`git status`).
- Read the assignment + current approved phase.
- Change only allowed files; run relevant tests.
- Review the diff.
- Write feature handoff.
- Commit/push only with explicit authorization.

## 4. Synchronization after approved updates

```powershell
git status
git fetch origin
git switch <your-branch>
git merge origin/<approved-integration-branch>
composer install
npm ci
php artisan migrate
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1
```

No `reset --hard`, force push, automatic stash, or database deletion as a sync strategy.

## 5. Merge conflicts

1. Identify conflicted files and ownership (`02-file-ownership-matrix.md`).
2. Understand both intended behaviors.
3. Coordinate shared-contract conflicts.
4. Resolve in scope; never “take one side” wholesale without checking semantics.
5. Run relevant tests + `php artisan test tests/Feature/Transition`.
6. Review final diff.

## 6. Pull request requirements (future integration)

Include: PIC, UC, implemented phase, changed files/scope, tests with results, shared contract changes, approved migration changes, cross-PIC dependencies, limitations, security considerations.

B11 does not create PRs.

## 7. Integration order

Order by provider/consumer readiness, not by member name. Independent development may proceed in parallel; merging respects contracts and validated deliverables. Suggested merge order when implementations exist: foundation → identity/catalog/cart → orders/payment → library/invoice → publisher finance/withdrawals → content/moderation → cross-domain QA.

## 8. Safety

No commits/pushes/merges/rebases/resets/force pushes/stashes/branch deletion/destructive checkout without explicit authorization. Never put credentials in URLs, files, screenshots, or reports.
