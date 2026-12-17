## Context

`/demo` is now a whole-system workflow/defense reader with guarded operator tools and safe reference modals. The research protocol has a different purpose: four evaluator groups, 24 neutral tasks, independent post-test answers, and separately recorded observations. Its sources are [Appendix N](../../../manuscript/sections/04_appendices/04_appendix_n_facilitator_protocol_and_orchestration_script.md) and [Appendix J](../../../manuscript/sections/04_appendices/04_appendix_j_tam_evaluation_instrument_sheet.md).

This is a greenfield research-support page. Retain the existing guide's visual components; no legacy operational layout or domain authority is replaced. Terminology is inherited: task card, facilitator, observation, synthetic fixture, PU, PEOU. A Research Session Guide is not a stored study-session aggregate.

## Goals / Non-Goals

**Goals:** One role-specific read sequence: briefing → assigned task cards → matching post-task instrument. A separate facilitator reference contains preparation, observation definitions and item mapping. All content is synthetic/reference-only and local/testing.

**Non-Goals:** Online answers, persisted observations/session IDs, personal participant codes, automatic completion/success, recruitment, pilot approval, new permissions, operational workflow changes, paired-case creation, scoring setup/qualification, destructive reset or production activation. Keep actual observation/response handling in the approved external/private research procedure.

## Decisions

### 1. Separate routes and projections

- `/demo/research`: anonymous development-only participant task reader, with four fixed group choices and Before/Tasks/After navigation. Category choice never changes authentication or operational permissions.
- `/demo/research/facilitator`: `web`, environment guard, `auth` and a fresh existing `demo.stage.control` decision. This exposes reference instructions, not all case records or questionnaire answers.
- Participant payload and UI always omit facilitator preparation details, item IDs, observation sheets, diagram walkthroughs, seed commands and operator state, even for a signed-in operator. Link to the facilitator view from existing authorized tools, not the participant toolbar.
- Unknown role/task keys resolve to controlled 404 or validation denial; absence uses an explicit default and first task. Role change resets the task; Previous/Next stay bounded. Selection is informational, with no completed ticks or write requests.

A Full/TAM toggle on one instructional page was rejected: it mixes coached demonstration with an independent evaluation. The full `/demo` remains available outside the participant interface; standardized prior exposure is a research procedure, not a claimed browser security lock.

### 2. One source binding, not rewritten scripts

A small research catalog binds approved content snapshots to scenario/group/task/item identifiers. Extend the existing fixed reference publication process where needed; do not scrape live operational records or copy prose independently into multiple Svelte files. Preserve current approved briefing, task and questionnaire wording. Fail visibly if required source sections cannot be resolved; do not substitute the full-workflow guide or stale unrelated text.

| Group / scenario | Tasks | Appendix J matrix |
|---|---|---|
| Student/applicant A | A1–A6 | Section C, STU items |
| Registrar B | B1–B6 | Section A, REG items |
| Guidance C | C1–C8 | Section B, GUD items |
| Academic leader D | D1–D4 | Section D, LEAD items |

The scenario letter is not the questionnaire section letter. Use explicit mapping. Every task's item mapping is facilitator-only. C5↔D4 is a paired same-case exchange between Guidance and an authorized Program Head **or** Dean; it does not establish a three-party thread or Registrar access.

### 3. Participant reading and post-test

Show one neutral task at a time, its supplied-context restriction, and navigation. A verified scenario starting-workspace link may be supplied where the protocol allows it; no per-task button-location hints, expected-rating cues or detailed instructional diagrams. Do not guess credentials, case IDs, printed outputs or readiness.

After the task sequence, show the selected role's exact Appendix J matrix with common consent/instructions and feedback notes as a read-only modal or printable/downloadable card. Other role matrices are not included in this projection. Do not ask a question after every task. The instructions retain: attempted failures may be rated, while untested/unavailable/not-permitted items remain blank, never automatically Neutral. Answers remain independent and private; the page submits nothing.

### 4. Facilitator reference, not an invented recorder

Before reference: approvals/pilot, isolated environment, accounts/capabilities, actual fixtures and relationships, ordinary scoring/physical result sheet, current permitted handoff and paired-thread membership. No default-ready checkboxes or Start Session API.

During reference: neutral briefing, task/item mapping and blank printable observation sheet with the six canonical statuses. No entered notes are kept in localStorage, the shared demo database, logs or telemetry. Preserve failures and assistance separately from questionnaire answers. Observation status is not a generated system verdict.

After reference: correct-role post-test, private responses and the existing research handling procedure. No synthetic account from another handoff becomes an evaluation credential without purpose-specific owner verification.

Each of the 24 tasks has a facilitator-only current-use-case trace: actual workspace, capability, scope, prerequisites, intended outcome and source-derived limitation. This is not a claim that the task has been exercised or is ready. Source review identifies explicit office-inquiry demo actor registration for A3, distinct lifecycle fixtures for B4 versus B3/B5, possible heuristic/fallback provenance rather than verified TabPFN for C3, and print confirmation rather than independently observed handover for C7. The current Registrar eligibility query has no actor institution/cycle row filter in `search`/`cardFor`; route capability is not evidence of row-level isolation. Record that readiness gap without changing domain permissions or inventing a workflow in this reader cut.


### 5. Existing seams and ownership

Prefer existing Foundation catalog/controller patterns, `EnsureDemoEnvironment`, `CapabilityAuthorizer`, the fixed-ID reference responder and `DemoReferenceViewer`/shared sanitizer. Primary behavior seam is HTTP/Inertia projection and asset access; actual browser checks prove neutral task navigation, role matrix selection and absent coaching/collection controls.

Proposed implementation targets are `system/app/Foundation/ResearchSessionGuideCatalog.php`, `system/app/Http/Controllers/Foundation/ResearchSessionGuideController.php`, `system/resources/js/Pages/Foundation/ResearchSessionGuide.svelte`, focused `system/tests/Feature/Testing/ResearchSessionGuideTest.php`, and narrow edits to the existing guide resource publisher/routes/operator link. No package or database changes.

One integration owner edits shared routes/reference contracts. Do not create a worktree from stale HEAD: current dependencies are uncommitted. Any later isolation must preserve a coherent approved baseline and use independent Compose ports/database/storage.

## Risks / Trade-offs

- **Coaching changes perceived ease of use:** neutral cards stay separate from the defense click script; facilitator-only details never enter participant props.
- **Wrong questionnaire silently invalidates role context:** explicit A→C, B→A, C→B, D→D mapping and negative projection checks.
- **Reference drift:** publish from canonical N/J, retain hashes, validate fixed task IDs/mappings before shipping; source wording changes require research-owner approval.
- **No verified evaluation fixture exists in this plan:** code can render references, but real data collection remains blocked until owner-approved fixtures, permissions, approvals/pilot and required physical outputs are checked.
- **Current sources do not authorize online responses:** read/print only. A response-storage/privacy change requires separate approval rather than a hidden form added here.
