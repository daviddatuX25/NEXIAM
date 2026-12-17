# Scoring, imports and OMR — compatibility and integration plan

**Date:** 2026-10-20  
**Status:** Integration sequence remains proposed beyond the supported template-builder cut. Import §9 is now implemented and isolated-browser verified (HANDOFF §7); this does not authorize restoring paused patches, resuming AD-15, Test-Kit-less or fast-table scoring, or publishing shared/public assets.
**Purpose:** Coordinate existing domain plans so applicant imports, score imports, ordinary manual entry, future fast table entry, raw/OMR scoring and external final results work together without replacing one another.

## 1. What is being merged

Merge the dependency map and acceptance contract, not the OpenSpec owners, histories or scoring engines. Session `01a1531c-97b0-72ff-a714-a06e8e4a2b15` is the paused **Pure Aptitude Final Scores** work in assessment AD-15/tasks20.1–20.9. Its historical handoff preserves partial work; it is not current connected runtime proof. The current form source still declares both `manual_raw` and `manual_converted`; that is source evidence, not a new live verification.

The safe recommendation is **plan together now, integrate in dependency order, activate only exercised paths**. Do not blindly apply the saved patch: current OMR, scoring, import and result-selection work has moved since it was saved. Compare its intended changes to current source and reimplement only still-needed behavior under the owner.

### Source and authority map

| Work | Implementation authority | Role in this plan |
|---|---|---|
| Template builder and import guide | [Dynamic ingestion design](../../openspec/changes/dynamic-ingestion-and-field-policy/design.md), [tasks §9](../../openspec/changes/dynamic-ingestion-and-field-policy/tasks.md) | Three file modes and discoverable exact headers |
| Pure external final definitions | [Assessment AD-15](../../openspec/changes/assessment-composition-and-session-independence/design.md), [tasks §20](../../openspec/changes/assessment-composition-and-session-independence/tasks.md), [paused handoff](../../openspec/changes/assessment-composition-and-session-independence/HANDOFF-TASK-20-PURE-APTITUDE-FINAL-SCORES.md) | Versioned final-only PR input without fictitious raw/norm/paper |
| Cross-office imports | [Interoffice design](../../openspec/changes/direct-assessment-and-ingestion-interoffice-authority/design.md) | Guidance initiation, Registrar consent, delegated intake and phase receipts |
| Existing scoring recovery | [Session-centric plan](SESSION-CENTRIC-SCORING-IMPLEMENTATION-PLAN.md), versioned scoring R1–R12 | Exact sitting identity, typed results, command authority and recovery; do not assume open tickets are delivered |
| OMR acquisition and review | [OMR tasks](../../openspec/changes/omr-dual-mode-and-flexible-paper-lifecycle/tasks.md), [existing workbench master](UNIFIED-OMR-WORKBENCH-THIN-KIT-AND-MOCK-MASTER-PLAN.md) | Frozen capture UI, real evidence, identity, review, acquisition/source qualification |
| Individual readiness and freeze | [Individual readiness design](../../openspec/changes/individual-score-readiness-and-release-workspace/design.md) | Complete valid individual scoring; atomic freeze on successful Prepare, not scheduling or entry |
| Fast table entry | Separate future assessment/scoring plan, not import §9 | Additional input surface, not a new scoring engine; save semantics require founder confirmation |

This document is a coordination map, not a new source of domain authority. Newest founder decisions and owning deltas take precedence over older master-plan descriptions. Existing tickets #35–#49, #51 and #54–#58 organize related work; do not duplicate them or infer completion from their existence.

## 2. Compatibility invariants

1. **Scoring meaning is separate from acquisition.** Raw versus externally supplied final describes what a value means. Manual, CSV and OMR describe how supported evidence arrives. A CSV number or header does not establish its scale.
2. **One exact context.** Preserve institution, cycle, ExamSession, assignment, administration, locked kit/profile and relevant revisions. Never choose latest/sole kit or another sitting as a fallback. Keep public exam identity distinct from the internal grading ledger; no renumbering stored identities.
3. **Keep current raw/formula/norm behavior.** Manual and reviewed OMR raw paths keep their actual prerequisites. A final-only definition does not relax raw-profile validation or confer paper qualification.
4. **Keep the existing manual-final alternative.** An existing raw-profile final-entry tab is not proof that zero-subtest final-only authoring and imports are implemented. Preserve the alternative and its own source/scale rules.
5. **Final-only means no invented calculation.** The paused AD-15 path supplies PR with source attribution and no raw vector, local norm conversion or dummy subtest. OMR is inapplicable for that definition, not disabled globally.
6. **No fixed global column count.** Builder/table columns come from the selected accepted writable contract. The eight observed catalog codes must not be truncated to six or merged by name. AD-15's six explicitly selected construct PR outputs are a separate scientific contract, not permission to expand that definition to eight constructs or expose raw inputs as finals.
7. **One command authority.** Manual form, future table, imports and reviewed OMR converge on their existing authorized domain Actions/predicates. Preserve source attribution, expected versions, atomicity, idempotency and audit; no direct-model speed shortcut.
8. **One result-selection rule.** Consumers use the exact applicable current/frozen result identity. Preparation, print confirmation, release, advising and clearance remain distinct operations; no readiness from global-area counts or raw presence alone.
9. **Protect frozen evidence.** Once the individual Prepare contract is implemented, all input channels reject incompatible writes to that frozen individual. Batch closure reuses its snapshot. Corrections follow approved reopen/successor policy, not silent overwrite or an invented undo.
10. **OMR diagnostics are not production scoring.** Mock receipts, captured images, identity holds and synthetic corpus checks do not create qualified scores or satisfy genuine source/device/paper gates.

## 3. Capability coverage and honest applicability

| Path | Input meaning | How it enters | Required protection |
|---|---|---|---|
| Applicant-only import | Identity/admission fields, no scores | Shared builder → analysis → staged review | Intake policy, matching semantics, Registrar capability |
| Existing raw manual entry | Accepted raw metrics; derived values stay read-only | Existing individual form | Exact profile, declared source/resources, valid bounds and norm applicability |
| Existing manual final entry | Supplied typed final outputs under supported current profile | Existing final tab | Actual scale and per-metric provenance; no fabricated raw |
| Raw score/combined import | Accepted raw input contract | Builder → stage → office phases → canonical scoring | Exact target, frozen schema, row outcomes and consent |
| New final-only manual/import | Explicit supplied PR outputs | AD-15 editor/kit → form or typed import | Tasks20 end-to-end, real external attribution, no raw/norm fiction |
| Production OMR | Item observations → reviewed accepted raw results | Existing qualified capture/review pipeline | Exact material/item/identity, uncertainty, duplicate/page/claim/source gates |
| Future fast scoring table | Same supported raw or final contract as individual form | Per-session alternate mode | Per-applicant atomic validation, explicit save decision, version/freeze protection |

Test Kit selection remains required for accepted score-bearing operations in this work. Existing kit-less logistics is not kit-less scoring. A future kit-less plan must define scoring identity/approval/provenance and cannot be simulated by nullable guesses here.

## 4. Dependency order and delivery cuts

```mermaid
flowchart TD
    A[Refresh current source, owners and isolated baseline] --> B[Agree exact scoring input and result contract]
    B --> C[Template builder for currently supported inputs]
    B --> D[Resume AD-15 only with explicit implementation approval]
    D --> E[Final-only definition, editors, kit and sitting binding]
    E --> F[Manual final recording and all typed import adapters]
    C --> G[Builder final-only parity]
    F --> G
    B --> H[Separate fast-table specification and save decision]
    F --> I[Exact downstream results, documents and privacy]
    G --> J[Connected cross-channel acceptance]
    I --> J
    H --> K[Fast table using existing score commands]
    K --> J
    B --> L[Individual readiness and Prepare-freeze contract]
    L --> J
    A --> M[Preserve existing OMR; owner handles ongoing repairs]
    M --> J
    J --> N[Explicit bounded activation and handoff]
```

### Cut A — reconcile before touching shared code

Refresh source, actual applied migrations and isolated runtime identity; inventory uncommitted/concurrent changes without overwriting them. Read current domain HANDOFFs rather than executing old commands. Map shared files: instrument metric validation/editors, kit context/binding, RecordScores and finalization predicates, import contract/stage/commit/resume, roster/input pages, selected result queries, result providers and print/release readers. One integration owner serializes changes to shared files, migrations and final verification.

Output: current compatibility matrix, accepted input metadata, exact result-selection contract, preserved raw/OMR evidence and known failures. Relevant existing recovery tickets include R2 (#37), R5 (#40), R6 (#41), R7 (#42), R9–R11 (#44–#46); their actual affected prerequisites, not every unrelated task, block a cut. Never hide a missing prerequisite with a shim.

### Cut B — builder on supported behavior

Proceed with import §9 after its reconciliation task. Applicant-only UX can land independently. Score/combined templates expose only currently supported exact inputs; no future final-only controls are presented as functional. If final-only support is not implemented, give an honest unavailable reason rather than producing a misleading CSV. Preserve staged consent and row receipts. The builder must not become the owner of scientific definitions.

### Cut C — complete the paused final-only path

After explicit resume approval, refresh and execute tasks20.1–20.9 under their existing assessment owner: real declaration/storage → both editors/no-norm save bridge → exact kit/session/direct binding → manual finals → every supported score/combined/multi-session/review/resume adapter → truthful projections/documents/downstream consumers → connected proof. No production activation from a migration or editor-only success.

At the import seam, coordinate task20.5 with builder §9: persist explicit raw/final meaning, scale, provenance, exact metric/construct mapping and target context before analysis/staging. `AssignDirectAssessmentSession` must establish external-final operation before first binding; later RecordScores cannot repair a frozen raw-import procedure by assumption. Existing staged raw batches retain their original meaning; incompatible stale batches fail with an explicit recovery path, not reinterpretation.

### Cut D — readiness, freeze and documents

Coordinate #55 → #56 and their owning readiness change with assessment predicates/providers. Complete valid scores can qualify an individual before whole-batch closure only under that approved plan. Scheduling does not lock; successful Prepare atomically freezes and prepares; failed Prepare does neither. Manual form, CSV, future table and reviewed OMR must respect the same individual freeze. Preserve exact released-document binding, valid PR zero, raw-not-applicable blanks, authored template ownership, PH/applicant privacy and no invented PR averages/pass cutoffs. #57 and #58 retain their own declared dependencies; do not falsely make their entire UI a prerequisite for header selection.

### Cut E — separately specified fast entry

Keep ordinary roster → individual input available. Add an alternate per-session table only after its own story/legacy trace is complete. Columns use the same accepted input metadata; composite/computed cells are read-only; distinct final outputs require their scale/provenance. Preserve filtering/pagination without changing the eligible/finalization denominator. **Founder confirmed Save applicant row (2026-10-20):** all edited score fields in that applicant row commit atomically through canonical score Actions. No silent per-cell autosave or all-roster transaction.

The separate specification must decide Tab/Shift+Tab/Enter behavior, save shortcuts, invalid-cell focus, row pending/saved/failed/conflict feedback, navigation with dirty rows, reload recovery and changed context. A stale row never silently overwrites another scorer; successful rows remain saved if another row fails. No bulk-paste or local-persistence feature is presumed approved.

### Cut F — cross-channel proof, then bounded activation

Prove compatible behavior on a disposable Compose target; retain genuine OMR physical/source/device activation gates independently. Release only the completed exercised cuts; do not switch every institution/session to final-only or turn off raw/OMR. A final-only definition should be newly created/explicitly selected, never a reinterpretation of a historical raw kit.

## 5. Highest useful verification seams

Prefer existing domain command/contract tests for accepted inputs, RecordScores, binding, staged phase execution, finalization/individual freeze and selected result projection. Avoid tests that only snapshot wiring or hardcoded headings. Actual compiled UI and downloaded file observations prove the user journey; source inspection and passing tests alone do not prove live compatibility.

| Acceptance case | Required observable result |
|---|---|
| Same synthetic raw input via manual and supported CSV | Same meaning/derived outputs for the same exact context; acquisition provenance remains distinct |
| Reviewed OMR of a supported qualified raw fixture | Exact item/raw interpretation preserved; unresolved/held capture writes no accepted score |
| Final-only PR via manual and supported CSV | Same supplied typed finals with source attribution; no fabricated raw/norm rows |
| Eight accepted inputs versus six final constructs | Correct contract-specific columns, no silent truncation/alias merging/scientific remapping |
| PR 0 versus missing/invalid scale/source | Zero retained; missing/invalid not converted into zero or mislabeled PR |
| Foreign attempt/session/kit and unequal exam/ledger IDs | Denied or correctly resolved; no wrong sitting affected |
| Duplicate/retried commit, partial failure and consent resume | One authoritative operation per phase/row, explicit outcomes, no duplicate applicant or score |
| Two scorers or prepare-versus-save race | Version conflict or atomic serialized result; no lost update or post-freeze write |
| Earlier released result and later current sitting | Applicant/released PDF stays bound to exact authorized released evidence |
| Raw kit, final-only kit, no-kit logistics and Mock | Applicable controls only, server-side rejection of incompatible commands, Mock never scores production |
| Contextual modal/builder/fast table at desktop and390px | Preserved draft state, focus, readable feedback and no page overflow |
| Word/HTML/PDF and safe serialized applicant/academic props | Truthful raw availability/PR, exact selected result and no staff-source/raw disclosure |

Institutional evidence remains separate: official source/rights/norms (#48), genuine OMR qualification (#49), and approved correction/reopening policy (#50). Tests cannot close those gates.

## 6. Preservation and reversibility

- No restoring the old patch or down-migrating shared/public data as part of planning. Review additive migration compatibility on an isolated clone before execution.
- Preserve existing locked kits, historical scoring/OMR/release receipts and document bytes/hashes. Record baseline evidence before a code integration; do not change user data to make checks pass.
- Rollout/cutback must distinguish reverting code from safely reading data created under a new rule. If older code cannot read `external_final`, code-only rollback is unsafe; stop new final-only entry and use an explicitly verified compatible deployment/recovery procedure. Never delete external-final records to force an older schema back.
- Keep paused artifacts intact as historical evidence. Record their disposition during actual implementation; no broad restore/revert commands against concurrent user work.
- Final handoff records exact runtime, source/assets, migration state, synthetic access/recreation steps, exercised channels and unresolved gates. No shared test/reset/reseed or public publication is authorized by this plan.

## 7. Decision frontier and next action

Settled: three template modes; Test Kit required for scores for now; existing OMR/raw preserved; final-only is additive; fast table is a separate work item; plan before merge. Recommendation: use Cuts A–F above, allowing supported builder work before final-only completion, but make final-only template activation depend on its real command/binding/import implementation.

**Founder-confirmed save decision (2026-10-20):** explicit atomic Save applicant row, not automatic cell saving. The separate fast-table specification must carry this decision into its story, command contract, keyboard/save feedback, conflict and dirty-navigation acceptance. Confirmation of save semantics does not resume paused assessment implementation or approve code execution.

Do not publish an umbrella issue as `ready-for-agent` or duplicate existing recovery tickets while this remains a coordination proposal. After confirmation, synchronize affected owning OpenSpecs and publish only missing self-contained tickets with actual blocker edges. The overarching plan itself does not start code execution.
