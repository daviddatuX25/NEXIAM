# Research session guide handoff

Date: 2026-10-05. Owning change: `research-session-guide`; implementation tracker: [#24](https://github.com/daviddatuX25/NEXIAM/issues/24).

## Delivered software boundary

- Participant reader: `/demo/research`, anonymous in `local` and `testing`, default Student/applicant and A1. Four fixed role categories, Before / Tasks / After, one neutral task at a time and bounded Previous / Next. Role changes start that role's first task and never authenticate another actor.
- Appendix N supplies all 24 task actions, starting contexts, briefings and restrictions. Scenario A maps to Appendix J Section C/STU; B to A/REG; C to B/GUD; D to D/LEAD. The role-specific instrument retains common consent, rating instructions and qualitative feedback but excludes other matrices.
- `/demo/research/instruments/{student|registrar|guidance|academic-leader}` serves a fixed Markdown attachment. The existing safe reference modal renders it in place, strips interactive collection controls and preserves the selected task. No answers are submitted or retained here.
- `/demo/research/facilitator` requires staff authentication and a fresh existing `demo.stage.control` decision. Preparation requirements, six observation statuses, source item mappings, blank printable record and same-case C5/D4 reference are separate from participant props. Operator participant views remain neutral.
- The facilitator-only 24-row `use-case-trace.json` identifies actual workspace, capability, scope, prerequisite, intended outcome, source and limitation. It is source review, not exercised domain-task results or an activation verdict.
- Page-specific Xiam and live-notification shares are suppressed. Reader requests do not surface unrelated notification bodies or mark those notifications seen. Normal authentication/session infrastructure remains in place.
- `/demo` retains the whole-system workflow guide and operational guards. Its public entry links to the research reader; facilitator reference is linked only inside authorized operator tools. The original manuscripts, share tokens, thirteen existing reference IDs, schema and permissions are unchanged.

## URLs and actual starting state

- Canonical local reader: `http://localhost:18000/demo/research` (resolved by Laravel Boost).
- Current verified shared reader: `https://74a4-136-239-226-74.ngrok-free.app/demo/research`. This is the existing tunnel to port 18000; its hostname can change.
- Role entry: `/demo/research?role=guidance`; optional own-role task selection: `&task=C5`. Foreign/unknown task and role keys are denied.
- Protected preparation: `/demo/research/facilitator`; optional role filter is display-only.
- Staff sign in: `/login`; applicant sign in: `/applicant/login`. These are operational surfaces, not controls in the participant reader.

No database seed, exam session, provider or physical sheet is needed to read this guide. The initial page is the Before briefing, not a ready/completed research session. No evaluation participant account, current case, answer, observation, credential or seed/reset control is supplied in participant props. Research tasks must be performed in a separately verified, approved synthetic workspace; this reader does not fabricate their prerequisites.

## Source publication and recreation

Run from the host repository (the Compose app mounts only `system/`, not the parent manuscripts):

```sh
node system/bin/publish-demo-guide.mjs
cd system
npm run build
```

Publication preserves the thirteen fixed full-guide snapshots and emits `research-session-guide/research-data.json` and four role instrument snapshots. Missing required sections, common briefing or task actions abort publication visibly; they are not replaced with another role's script. Do not recreate `public/hot` or start Sail for this cut. Use `system/compose.yaml` for runtime commands.

Published SHA-256 source identities:

- Appendix N: `31d0a1f80094635f5feac3cf73907c26edf6042260e04e130996ba3296f588fb`
- Appendix J: `d55550a121cfd7654b07b0b6c17e060b45a7d838249ca6bb2f015edb26520818`

Source wording remains canonical. Re-publication is not research-owner approval for wording changes.

## Developer logins and seed/reset references

These are existing **development source defaults**, not purpose-approved evaluation identities or an instruction to reset the shared environment:

| Development purpose | Login | Fresh-seed credential | Evidence |
|---|---|---|---|
| Guidance demo operator | `guidance.counselor@nexiam.test` | `password` | Existing live sign-in and facilitator reading exercised for this cut |
| Registrar admin operator | `registrar.admin@nexiam.test` | `password` | Existing handoff/source default only |
| Ordinary Registrar | `registrar.clerk@nexiam.test` | `password` | Existing handoff/source default only |
| Pending applicant | `DEMO-PEND` access key | Birthdate `2003-09-25` | Existing source default, not a fresh applicant sign-in |
| Accepted applicant | `DEMO-ACPT` access key | Birthdate `2003-09-25` | Existing source default, not a fresh applicant sign-in |

Use current onboarding/MFA and actual changed passwords. Do not assign these accounts to research participants without purpose-specific owner verification. Applicant access-key + birthdate is the current reusable-key login, not a certified two-factor claim.

Preparation now belongs to [safe-demo-research-preparation/HANDOFF.md](../safe-demo-research-preparation/HANDOFF.md). From `system/`, the stage/pipeline/touch/warp adapters require an explicit authorized operator and expiring preview followed by exact operation confirmation. Fresh/replacement sets preserve institutional data and prior history; retirement is not a database/private-storage reset. Old pinned stage-refresh instructions are superseded. None of those live confirmations ran during the reader or preparation verification; no live reset, seed, warp, model inference or physical/device task was performed. Reading this feature still requires no fixture creation.

## Use-case fidelity and research activation gates

- A3: the current inquiry boundary requires explicit `ApplicantOfficeInquiryDemoActor` registration and a current permitted synthetic attempt. A normal seeded portal account is not automatically eligible. Missing inquiry actor/counterpart means unavailable/not permitted, not a substitute messenger.
- B4: prepared correction requires a pending, version-current case. B3/B5 may require another progressed lifecycle fixture. One accepted case cannot be assumed to support every Registrar task.
- B3/B5/B6: the reader cut identified missing actor institution/cycle filters in `EnrollmentEligibilityQuery::search/cardFor`. The preparation cutover now applies actual actor scope and selected practice context; capability middleware alone remains insufficient evidence of purpose-approved evaluation access.
- C1: staff-managed session creation, not applicant slot selection. C2: prepared ordinary scoring, not setup/calibration/uncertain-mark adjudication or recognition-accuracy evaluation.
- C3: `TabFmPairwiseProvider` can expose heuristic/fallback provenance. Confirm an approved actual TabPFN result before presenting that task; no fallback is a certified TabPFN or model-performance result.
- A6/C6/C7: face-to-face physical paper is required. A generated PDF or a `MarkResultSheetsPrinted` receipt does not prove recipient handover. C7's exact delivery-record evidence remains a readiness gate; do not substitute online release/consultation.
- C5/D4: verify the same case/thread and current Guidance + eligible Program Head **or** Dean membership using separate identities. `/communications` announcements are not case messaging; no Registrar or assumed three-party private thread access.
- D1/D2/D3: verified program/college assignment and current case/referral relationship, not a title-wide grant. C8 must satisfy actual duty, session and attendance-state gates.

The preparation cutover now scopes the Registrar eligibility projection by the actual actor institution/cycle and selected practice context, provisions only fresh owned applicant inquiry accounts, and supplies distinct task cases and same-root pair checks. These software corrections do not certify purpose-approved participant accounts, paper handover or research acceptance. The current task-specific prerequisites and exercised evidence are recorded in the owning preparation handoff.

Study approval, pilot completion, verified student population/selection basis, participant consent/privacy handling, isolated fixtures, purpose-specific account/capability/scope verification, ordinary scoring, actual printed paper/handover, actual TabPFN provenance and paired-thread readiness remain **UNVERIFIED**. Blank questionnaire items are not automatically Neutral. Failure, assistance and unavailable/not-permitted observations belong to the approved external/private procedure, not this application's database or browser storage.

## Verification observed

- Initial participant HTTP contract failed with 404 before implementation, then passed with **1 test / 27 assertions**.
- Three incomplete-source regressions failed before compiler repair (publication wrongly resolved all 24 tasks); all three now pass. Together with existing safe-renderer tests: **2 files / 7 tests passed**.
- A real unseen operational-notification fixture exposed private body content in both research projections before suppression. The regression covers payload privacy and unchanged `seen_at` using the isolated test database.
- Actual browser navigation exercised all four roles, 6/6/8/4 tasks, disabled first Previous/last Next, exactly one task card, reset on role change, correct STU/REG/GUD/LEAD post-task matrix and absence of other-role matrices/response controls.
- Existing synthetic Guidance authentication and read-only protected facilitator preparation were exercised; no observation input/form was present.
- Final `ResearchSessionGuideTest.php`: **11 passed / 315 assertions**, forced isolated SQLite. Actual role-grant revocation, authorized production denial, unknown/traversal keys, read-only methods, missing publication, guest/operator parity and notification privacy/no-seen mutation passed. The preserved main-guide file also had all **12 tests pass** during the combined run.
- Scoped Pint passed; `npm run build` passed. Existing unrelated Svelte/reactivity/accessibility and chunk-size warnings were retained.
- Final native-button keyboard Enter selection displayed C5 with correct pressed state. Actual 1440/390/320px reading had no horizontal overflow; the 320px role-instrument modal stayed within the viewport and had no response controls.
- Facilitator surface showed all 24 trace records, all six status definitions and the blank observation table. A4 PDF with background graphics enabled was generated; the task/item-mapping page was rasterized and visually checked for readable black-on-white text and unclipped right-hand mappings. Print controls were hidden.
- Actual `/demo` guest entry had no facilitator link/operator tools; the authenticated operator drawer link opened the complete protected reference. Real guest/operator participant payloads matched, with no facilitator/item mappings and null Xiam/notifications.
- Current existing ngrok API reported `https://74a4-136-239-226-74.ngrok-free.app` → port 18000; the older `4700-...` tunnel returned 404. The current HTTPS `/demo/research?role=registrar` and Section A questionnaire preview were exercised at 390px with no overflow or insecure resource URLs. One external Google-font request failed; application content and the correct matrix rendered. No tunnel was created/restarted.
- `openspec validate research-session-guide --strict` passed after all ten implementation tasks were checked complete. No full application suite or live research-task execution is claimed.

No worktree, commit, transfer of mixed user changes, live fixture activation or research-response storage was created. Engineering software checks do not establish institutional or research acceptance.
