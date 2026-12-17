## 1. Canonical protocol binding

- [x] 1.1 Add `system/app/Foundation/ResearchSessionGuideCatalog.php` and the bounded source-publication/binding needed by `system/bin/publish-demo-guide.mjs`; bind all A1–A6, B1–B6, C1–C8, D1–D4 cards and item mappings to canonical N/J. Fail visibly on a missing section/task, do not rewrite instrument wording.
- [x] 1.2 Write failing HTTP/Inertia scenarios in `system/tests/Feature/Testing/ResearchSessionGuideTest.php` for four-category/task selection, correct A→C/B→A/C→B/D→D instrument mapping, participant content isolation, facilitator auth/revocation and production denial; implement against this highest existing seam in red-green slices.

## 2. Reader and facilitator boundaries

- [x] 2.1 After 1.1–1.2, add `system/app/Http/Controllers/Foundation/ResearchSessionGuideController.php` and narrow `system/routes/web.php` GET routes for `/demo/research` and `/demo/research/facilitator`; preserve web/environment, existing fresh capability checks and all operational routes. No writes, new permissions or schema.
- [x] 2.2 Return distinct projections: neutral participant cards only, even for operators; separately authorized facilitator preparation/briefing/item mapping/blank observation references and all 24 current-use-case workspace/capability/scope/state/outcome/limitation traces. Suppress global coaching and operational notifications. Fixed role/task keys only, no credentials, current records, ready defaults or source-path inputs.

## 3. Participant task sequence

- [x] 3.1 After 2.1–2.2, add `system/resources/js/Pages/Foundation/ResearchSessionGuide.svelte` with role selection, Before/Tasks/After navigation, one neutral task panel and bounded Previous/Next. Role changes reset selection; no task-completed ticks, hints, per-task rating questions, role impersonation or domain calls.
- [x] 3.2 Show the selected role's canonical post-test matrix using the existing `DemoReferenceViewer.svelte`/safe renderer or a role-scoped read/print projection; preserve common consent/instructions and feedback. Do not include other-role matrices or response-entry/submission controls. Retain unanswered-versus-Neutral and failed-attempt instructions.

## 4. Facilitator reference and guide entry links

- [x] 4.1 After 2.1–2.2, implement a separate guarded facilitator read page/projection for the existing preparation checks, neutral briefing, six observation statuses, blank printable sheet and C5↔D4 partner coordination. No live-ready verdict, personal identifiers, entered notes, localStorage, database/log persistence or reset shortcut.
- [x] 4.2 Link the participant reader from the existing guide; link facilitator reference only from authorized operator tools. Keep participant UI free of full how-to/diagram/item-map links and operator controls. Preserve `/demo`, original manuscripts, share tokens and scope of existing prepared-reference downloads.

## 5. Integrated proof and handoff

- [x] 5.1 After sections 3–4, run only the affected HTTP/projection/sanitizer tests and build. Exercise real desktop/mobile role changes, first/last task boundaries, selected-role post-test, guest versus operator participant parity, facilitator denial/revocation, production/unknown-source denial and paired-reference scope; never run live seed/reset or provider/device tasks to make fixtures look ready.
- [x] 5.2 Update this change's `HANDOFF.md`, tasks and master checkpoint with observed software evidence, source version, actual default starting state, supported URLs and owner-approved recreation references. Keep protocol/pilot/population/permissions/isolated-fixture/ordinary-scoring/physical-paper readiness listed as unverified until purpose-specific evidence exists.

## Dependency order and ownership

```text
1. Source binding + failing contract scenarios
                     |
2. Routes + participant/facilitator projections
                     |
             +-------+-------+
             |               |
3. Participant UI      4. Facilitator reference
   + role instrument      + protected entry link
             |               |
             +-------+-------+
                     |
5. Integrated browser/security proof + handoff
```

Participant and facilitator UI may run in parallel only after their data contract is fixed, with distinct files. One integration owner edits shared routes/reference publication. No separate tracker-ticket batch is needed for this bounded build; its implementation issue points to this authority and task graph.
