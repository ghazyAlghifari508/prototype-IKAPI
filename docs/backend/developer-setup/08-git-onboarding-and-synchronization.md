# B10 / 08 — Git Onboarding and Synchronization

B10 documents Git onboarding only. No branch was created, pushed, merged or rebased, and no foundation distribution was executed.

## 1. Actual branch state

Current local/remote branches verified:

```text
main
prototype-only
feature/backend-foundation   (current)
fadli, ghazy, falih, dimas, devina, lydia, vayola, april
```

There is **no `develop` branch** in the actual repository. Do not assume one exists. Foundation distribution will be coordinated after B12 and approval; until then, the shared foundation lives on `feature/backend-foundation`.

## 2. First-time clone (after foundation is approved and distributed)

```powershell
git clone https://github.com/ghazyAlghifari508/prototype-IKAPI.git
cd prototype-IKAPI
git fetch origin
git branch --show-current
```

Then select your assigned branch only if it exists and the coordinator has announced that it contains the approved foundation:

```powershell
git switch <your-pic-branch>
```

Do not switch automatically; check `git status` first and keep uncommitted work safe.

## 3. Existing clone

```powershell
git status
git branch --show-current
git fetch origin
```

If you have uncommitted changes, commit or back them up through an approved workflow before merging. Do not use `git reset --hard`, `git clean -fd`, or force push as a convenience.

## 4. Receiving approved foundation updates

After the coordinator merges the foundation into the approved integration branch, each PIC synchronizes their branch:

```powershell
git status
git fetch origin
git switch <your-branch>
git merge origin/<approved-integration-branch>
```

Only run this when the target branch exists and the foundation is approved. Resolve conflicts manually; there is no automatic “take theirs” script.

After synchronization:

```powershell
composer install
npm ci
php artisan migrate
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1
```

Do not delete your database after a Git update.

## 5. Merge conflict basics

1. Do not panic and do not delete files.
2. Inspect `git status` and the conflicted files.
3. Identify the owner using `docs/backend/frontend-integration/10-shared-file-conflict-mitigation.md`.
4. Preserve intended behavior from both sides; resolve shared-foundation conflicts with the coordinator.
5. Run the relevant tests and `php artisan test tests/Feature/Transition` after resolution.

## 6. Credentials

Use Git Credential Manager/SSH. Never put GitHub passwords/tokens in the repository, clone URLs, screenshots or chat.

## 7. Distribution boundary

Not done in B10: creating remote branches, pushing/merging foundation, opening PRs, updating PIC branches. Those require explicit coordinator approval after B12.
