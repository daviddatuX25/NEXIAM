## Why

The existing `/demo` explains whole-system workflows for learning and defense. Research evaluators need a role-specific session sequence that connects their approved tasks to the correct post-task TAM instrument, without turning the evaluation into coached navigation.

## What Changes

- Add a separate local/testing-only `/demo/research` read view: choose an assigned evaluation group, read the briefing and one neutral task card at a time, then open the correct role questionnaire after the tasks.
- Use the existing four Appendix N scenarios and all 24 tasks: student/applicant A1–A6, Registrar B1–B6, Guidance C1–C8, and academic leader D1–D4. Preserve approved wording and restrictions, not the whole-system click script.
- Add a separately guarded facilitator reference view for preparation checks, blank observation records, task/item mappings and the C5↔D4 paired exchange. It is not rendered into participant payloads, even when the participant's account also has operator capability.
- Reuse fixed published research references and the safe document modal. Show only the assigned role's Appendix J matrix at the post-task point; task selection is not an authorization or identity change.
- Keep the current `/demo` workflow/defense guide and protected stage/warp behavior unchanged. No automatic grading of participants, fixture-ready claims, seeding, database schema, online response collection or new permissions.

## Capabilities

### New Capabilities

- `research-session-guide`: A read-only, role-adapted evaluation guide with neutral tasks, role-specific questionnaire selection, and a separate capability-gated facilitator reference surface.

### Modified Capabilities

None. The new guide reuses existing asset and authorization boundaries; it does not modify operational permissions or the existing `demo-stage-controller` requirements.

## Impact

- Target code stays under `system/`: a research catalog/projection, thin guide routes/controller, an Inertia Svelte page, the existing safe reference viewer, and focused HTTP/browser verification.
- Source authority: Appendix N facilitator protocol and Appendix J instrument. Existing `/demo` is the incumbent visual baseline; this is greenfield research-support UI, not a legacy operational-page redesign.
- Public content is fixed reference material only. Facilitator content requires authentication plus a fresh existing `demo.stage.control` decision; no new role or capability grants are implied.
- Observation and questionnaire data stay in the approved external/private research procedure. This cut creates no study-session persistence or response-storage API.
- Software guide delivery does not establish protocol/pilot approval, eligible participant population, owner-approved isolated fixtures, genuine scoring/printed outputs, or paired-thread readiness. Those remain explicit pre-collection gates.
- Tracking: [GitHub issue #24](https://github.com/daviddatuX25/NEXIAM/issues/24), one self-contained Ask Matt planning issue with `ready-for-agent`; the approved OpenSpec remains the implementation authority. No code, new permissions, fixtures or institutional research activation were delivered by planning.
