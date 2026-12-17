## Why

Ordinary session operations and scoring were coupled to paper/OMR preparation, while the attempted refactor accumulated too much preparation/version/fixture machinery before proving usable behavior. The founder approved a simpler target: a thin versioned Kit selecting an existing Test Setup and applicable materials, with one Save/Lock workflow and five connected implementation cuts.

## What Changes

- **BREAKING:** Save edits one Kit draft; Lock creates one numbered immutable configuration. Editing a locked version starts the next draft. Kit references exact existing definitions rather than copying client scoring/conversion logic or creating another scoring system.
- Support complete Setup-only, paper-manual, recognized and mixed configurations through the existing shared administration/evaluator. Applicable paper/form/key/mapping remains exact; no invented paper or OMR evidence for a Setup-only Kit.
- **BREAKING:** session schedule/capacity/assignment/attendance/Start/Close operate independently from material/OMR readiness. Preserve scope, actual timestamps, capacity/race rules, auto-close/grace, queues and notification policy.
- Bind exact applicant sitting and locked Kit/Setup/procedure before applicant-specific material use or accepted input. Migrate Direct Assessment and import/resume with explicit context, not latest/first/sole selections.
- Reuse saved exact matching for private paired preview, complete canonical acceptance and production scoring. Verification is derived current evidence, not Lock, Active status, a toggle or an inserted passed receipt. Keep source/physical holds separate.
- Preserve real client Test Setup rules, seeded conversion data and supplied/protected source assets. Because this is not production, old development Kit records do not require perpetual compatibility: classify their exact dependency closure before separately authorized disposal. No blanket purge/shared reset/reseed/destructive down migration.
- Narrow downstream work to concrete changed selectors, dependencies and preflight fingerprints. Preserve existing typed result, confidentiality, finalization/release/document and model/UI semantics; exact future multiple-sitting selection remains required.
- Replace obsolete Kit-mechanism tests selectively while retaining real behavior and client conversion coverage. Use session-only, Setup-only, paper-composition and actual-acceptance fixtures at existing seams; no generic test framework or repeated broad fixture-repair loop.
- Preserve layouts/navigation/editor stages/vocabulary. Necessary existing-control/field/selector/label/visibility/readiness/wiring corrections are allowed; broader functional changes remain inside existing Kit matching/paired preview. No new page/wizard/redesign or substantial workflow without approval.
- **Planning amendment approved for recording, not implementation (2026-10-19):** support pure **Aptitude Final Scores** through an approvable six-construct, PR-only `external_final` definition with no subtests/items/raw rules/norm package/OMR materials. Reuse exact Setup/Kit/sitting/result identity and existing typed-final persistence; retain existing raw/OMR paths and the external-final alternative on raw profiles.
- Carry that same final-only contract through both Setup editors, Kit readiness, scheduled/Direct Assessment, score entry/import/resume/finalization, staff and released student/academic explanations, and Word/HTML/builder result sheets. Preserve supported aptitude tag names; absent raw/overall data stays unavailable, not zero or a legacy-row fallback. Scope includes the concrete affected projections and raw-only report no-data states, not a general hardening or historical-compatibility project.

## Capabilities

### New Capabilities

- `conditional-assessment-composition`: thin Kit selection, applicable materials and one mixed-source scoring authority.
- `assessment-version-and-verification`: Save/Lock/Edit semantics, immutable configuration and canonical current OMR evidence.
- `independent-exam-logistics`: no-kit publication/capacity/assignment/conduct and preserved dormant seating/form policy.
- `operation-scoped-assessment-use`: exact actual-use binding, input/issuance/capture/import and typed downstream selection.
- `assessment-refactor-ui-contract`: existing-surface Save/Lock, truthful readiness and bounded paired-preview integration.
- `assessment-refactor-cutover-safety`: scoped development-data disposition, protected client data, coherent callers, behavioral verification and safe orchestration/cutover.

### Modified Capabilities

None in the promoted catalog. Existing result-document `print-quality` requirements remain unchanged. This owner narrowly supersedes conflicting unarchived predecessor clauses as recorded in SPEC; unrelated source/rights, physical qualification and D-043 work is not completed by this refactor.

## Impact

Five cuts, detailed in design and tasks: **11 thin Kit → 12 actual use/scoring/imports → 13 applicable paper/OMR → 14 independent sessions → 15 exact results/connected acceptance**. A disjoint logistics slice may follow 11.1 independently under one schema owner and parent verification runner. The task coverage map carries every former unchecked 3–10 item forward or subjects obsolete development-history mechanisms to explicit disposition; none is silently marked complete.

The prospective final-only extension is design AD-15 and unchecked tasks20.1–20.9. Existing `conditional-assessment-composition`, `operation-scoped-assessment-use`, `independent-exam-logistics` and `assessment-refactor-ui-contract` deltas carry its acceptance. No new capability domain, scoring engine, institution-wide toggle, page/wizard, metric-tag family, model calibration, reporting cutoff or physical-qualification bypass is introduced.

Code remains confined to `system/` and its Compose runtime. Reuse existing Actions/Queries, preparation/version storage, exact composition, administration ledger and evaluator; no new dependency or parallel engine. Protected Sheet/Booklet/Setup authoring and client conversion semantics stay intact. Scope includes all real direct/import/resume/print/stock/capture/jobs/seeds/assistant/result callers where the selected identity changes, but not wholesale module rewrites.

**Status:** existing thin-Kit/formula/scoring/mock deliveries and remaining holds are recorded in HANDOFF and tasks11–19; the old task11.1 paused checkpoint is historical, not the current start instruction. The founder approved recording the final-only plan on2026-10-19; tasks20.1–20.9 remain unimplemented and require an explicit implementation instruction. Source tracing and OpenSpec validation do not prove integration, institutional score validity or production readiness.
