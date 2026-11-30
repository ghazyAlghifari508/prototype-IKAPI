# B11 / 08 — Instruction Validation Report

Validation scope: documentation/governance only. No feature implementation, no browser QA, no full runtime suite (B12 owns final foundation QA).

| Check | Expected result | Actual result | Evidence | Status |
|---|---|---|---|---|
| UC identifiers | 46 unique UC | 46 rows, 46 unique IDs | `01-use-case-ownership.md` parsed | PASSED |
| PIC count | 8 official PIC | 8 | branch/assignment list | PASSED |
| Missing UC | none | none | UC-01…UC-46 present | PASSED |
| Ownership per official summary | Fadli6/Ghazy6/Falih6/Dimas6/Devina5/Lydia5/Vayola6/Aprila6 | Fadli6/Ghazy6/Falih6/Dimas6/**Devina4/Lydia6**/Vayola6/Aprila6 | UC-41 ambiguity below | BLOCKED |
| Duplicate ownership | none except documented overlap | UC-25 official Lydia/Aprila overlap documented with technical boundary | `01`, `03` | PASSED WITH NOTE |
| UC-46 definition | documented as unavailable | marked `Individual definition unavailable`; roadmap conditional | `01`, `lydia.md` | PASSED |
| Branch coverage | 8 branches with assignment + prompt | 8/8 files present; each prompt names branch/UC/assignment/AGENTS | generated files | PASSED |
| AGENTS.md mapping | all branches mapped | all 8 + foundation/main rules present | `AGENTS.md` | PASSED |
| Roadmap presence | ordered roadmap per PIC | 7/7/6/6/6/6/6/7 = 51 phases | heading counts | PASSED |
| Roadmap prerequisites | no artificial circular dependency | provider/data/behavior separated; B8 substitutes documented | assignment phases + `03` | PASSED |
| Source path references | referenced existing paths exist | 0 missing (planned checkout paths explicitly labeled) | path/link validator | PASSED |
| Markdown links | no broken relative links | 0 broken across assignments + AGENTS + README | link validator | PASSED |
| README navigation | assignment entry linked | `docs/backend/assignments/README.md` linked | `README.md` | PASSED |
| Contract consistency | no contradictory authority | cart=server, one entitlement authority, canonical orders/earnings; no duplicate provider | `03`, assignments | PASSED WITH NOTES (UC-41, UC-45, UC-25) |
| Safety consistency | no destructive/unsafe recommendation | destructive commands only in forbidden lists; Git/DB/secret rules present | text scan + review | PASSED |
| File ownership coverage | actual B9 paths covered | foundation/PIC/shared/read-only/unassigned tables | `02` | PASSED |
| Shared change procedure | proposal + coordination | template/workflow/migration rules | `04` | PASSED |
| DoD/handoff | complete | criteria/statuses/template present | `06`, `07` | PASSED |
| Agent walkthrough | 8 PIC can find refs without guessing | documentation walkthrough performed (not live agent execution) | assignment/prompt review | PASSED (documentation-level) |
| Actual coding-agent compliance | live agent run | not executed | — | NOT EXECUTED |
| Application runtime/feature tests | B12 | not executed here | — | NOT APPLICABLE |

## Ownership ambiguity — UC-41

- Official PIC summary table (p11 §5): Devina gets UC-41.
- B1 `03-use-case-mapping.md` matrix and Lydia’s B11 scope (§20 “Administrative global catalog”) assign UC-41 to Lydia.
- This phase follows the B1 detailed mapping (Lydia) and does **not** silently reassign. Both Devina/Lydia assignments carry the warning. Coordinator must decide before UC-41 implementation.
- Consequence: Devina has 4 UC in this matrix vs 5 in the summary; Lydia has 6 vs 5. This is an unresolved official-ownership ambiguity, not an instruction omission.

## Other notes

- UC-25 remains the documented Lydia/Aprila overlap (management vs public display).
- UC-45 actor conflict (doc=admin uploader, UI=publisher) is marked blocked pending D-14.
- UC-46 has no individual DOCX definition; roadmap is conditional on clarification.
- Community, chatbot/help persistence, viewing history, and additional monitoring are documented as unassigned/deferred/blocked rather than allocated.
- No live coding agent was executed; “agent simulation” is a documentation walkthrough only.
