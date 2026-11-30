# D2 / 04 — Post-Distribution Validation

## Branch results

| PIC branch | Before SHA | After SHA | Foundation ancestor | Tree identical to develop | Existing work preserved |
|---|---|---|---|---|---|
| `ghazy` | `376890546999d08441f2b2c1c9b6adb278bfaa5f` | `5351f63cad39e0082fb7e783e3d4d4c51e6b3b5f` | yes (`a277013`) | yes | n/a (0 commits) |
| `fadli` | `3768905` | `a89bedce987fb1111b6da1345af8f51aacaf2dbe` | yes | yes | n/a |
| `falih` | `3768905` | `2cb8373b6cd93eae2a53d00e09217aea31967cb7` | yes | yes | n/a |
| `dimas` | `3768905` | `87eb8b6bb83bc057ac0414591f12cdcfeab6b380` | yes | yes | n/a |
| `devina` | `3768905` | `fbcc9a073a8d872d695d6f9678ae3439495cd7f9` | yes | yes | n/a |
| `lydia` | `3768905` | `5ec4a931fcbd39fb8a826d946c58d8539f7232c4` | yes | yes | n/a |
| `vayola` | `3768905` | `34ffad6b6b36554771492049167b46310d2f6146` | yes | yes | n/a |
| `april` | `3768905` | `80f3efa7eed0c5b9f3b8ae79329369368e0e0411` | yes | yes | n/a |

All eight branches share tree `1337d1245da62915506374bc53fa9e0e4c4bef8d`, identical to `develop`. The pre-distribution SHA (`3768905`) remains an ancestor of every PIC branch.

## Verification methods

- Foundation ancestry: `git merge-base --is-ancestor a277013 origin/<branch>` → exit 0 for all.
- Content: tree equality with `develop` (stronger than path sampling); all required migrations, models, enums, middleware, policies, factories, seeders, routes, resources, scripts, AGENTS.md, assignments and prompts are therefore present.
- Existing member commits: none existed before D2; the old tip is preserved in history.
- CI: each distribution PR ran the full CI workflow on head `a277013` and passed.

## Evidence reuse

Because every target tree is byte-identical to `develop` (which is identical to the D1-validated foundation tree), B12/D1 runtime evidence applies. No per-branch runtime duplication was performed; per-branch CI runs provide independent build/test confirmation.

## Protected branches

| Branch | Before D2 | After D2 | Changed by D2 |
|---|---|---|---|
| `main` | `3768905` | `3768905` | No |
| `prototype-only` | `3768905` | `3768905` | No |
| `feature/backend-foundation` | `a54ec8f` | `a54ec8f` | No |
| `develop` | `a277013` | `a277013` | No |

## Limitations

- Remote distribution does not prove each member's laptop setup; that remains member-confirmed work.
- Browser visual QA remains deferred.
