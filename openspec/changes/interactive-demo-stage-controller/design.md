# Design: Interactive Demo Stage Controller

## Authority and Reuse
- `StageCommand::PHASE_CATALOG` is the server-owned allow-list. Browser input selects only a numeric catalog key; it never supplies a seeder class or command name.
- `ActivateDemoStage` receives a seeder class resolved from that catalog and invokes the existing `BaseStageSeeder::seed()` contract. The CLI stage command and HTTP adapter use the same action.
- `WarpDemoSessionTimeline` owns the current demo timeline presets and writes `starts_at`, `effective_end_at`, and only the status changes already supported by `demo:warp`. Both the console command and HTTP action use it.
- The web controller remains an adapter. It validates/authorizes, invokes actions, and returns Inertia redirects with safe flash summaries; it does not duplicate lifecycle rules.
- Trace for this access revision: founder direction on 2026-10-05 → existing development-fixture/guide surface (greenfield-only, no matching legacy demo page found in scoped legacy route/Page search) → GF-21 capability authority and normal web/CSRF boundaries → the existing seven-stage presentation story plus role-reading/guest/denied/operator/production states → revised `demo-stage-controller` scenarios → focused HTTP security tests and actual desktop/mobile reading. The incumbent standalone guide shape is retained; this is not an operational-module redesign or authorization grant.

## Routes and Authorization
- `GET /demo` (`demo.index`): anonymous local/testing workflow reader with one selected activity step. A fresh `CapabilityAuthorizer` decision for `demo.stage.control` adds the operator drawer's stage/credential/readiness/session data; ordinary readers receive only workflows and reference links.
- `POST /demo/stages/{stage}/activate` (`demo.stages.activate`): numeric stage key constrained by the server catalogue. Re-runs only that configured fixture seeder. A confirmation dialog explains that the selected demo fixture can be refreshed/replaced; no global database reset occurs.
- `POST /demo/sessions/{sessionCode}/warp` (`demo.sessions.warp`): the controller resolves the path code explicitly and requires an `EX-STAGE-` prefix; request stage must be a known timeline preset. No arbitrary session or timestamp is accepted.
- `EnsureDemoEnvironment` returns 403 outside local/testing. `auth`, `demo.stage.control`, and normal web CSRF middleware protect mutations.
- `demo.stage.control` is granted only to the local demo operator roles selected for this slice: Guidance Counselor and Registrar Admin. CapabilityAuthorizer remains the authority.

## Timeline Presets
Re-use the CLI timeline behavior and add the one-hour preset because it matches the existing exam notification policy. Presets include the existing 72-hour, 24-hour, 2-hour, door-open (20 minutes), live/in-progress, and ended scenarios. Do not add a 30-minute reminder preset: it is not in the configured allowed reminder offsets. The UI explicitly says timeline warp does not dispatch notifications; scheduled/manual reminder dispatch remains its existing command/workflow.

## UI States
- Replace the competing role menu and full seven-stage stack with the approved single workflow selector, actor-labelled activity sequence and one step panel. Preserve the dark standalone visual vocabulary. Short instructions retain application terms; selecting an actor's step is not an auth switch or authority grant.
- The local/testing command deck adds one “Refresh fixture” action per existing stage and a separate session timeline panel. Stage 1 (Setup) is refreshable; it may provision readiness configuration but cannot create or modify OMR or result-sheet templates.
- Show a confirmation dialog before fixture refresh, processing state to prevent repeat submits, accessible status text, and shared `ToastManager` flash feedback.
- Use only “last action in this view/session” wording; there is no globally persisted selected phase.
- A successful Inertia redirect reloads authoritative server props. No cache-busting or automatic cross-tab polling is introduced.

- Existing stage seeders remain the lifecycle fixtures; this feature must not add raw applicant/score/assignment inserts.
- Stage fixture program preferences and quotas used by the deck are updated to the authentic 11 programs. Tests may retain compatibility catalog rows, but demo-stage profiles and UI copy must not present non-offered programs.
- Stage seeders remain responsible for their scoped, named fixture refresh behavior. Confirmation is required because some refresh methods clear prior assignments/decisions for their pinned test applicants.
- Stages 3–7 (catalog indices 2–6) require an active finalized booklet linked to an active answer-sheet-template version whose template is non-synthetic. The UI disables those refreshes until ready; the shared action enforces the same prerequisite before any seeder runs. Synthetic OMR fixtures do not qualify, and `demo:seed-pipeline` applies the same preflight before changing any stage data.

## Public reader projection (founder direction 2026-10-05)
- `/demo` is not an authenticated staff page. Web/session infrastructure and the local/testing environment guard remain; POST authentication, capability and CSRF protections are unchanged.
- A single curated guide catalog supplies canonical workflow/step scripts and a separate operator-stage projection. Retire `roles`/`phases` public props and their old catalog methods; migrate both controllers, Svelte and contract tests without compatibility shims.
- `/capstone/demo-guide` consumes the same safe public projection, not the raw CLI catalog.
- Ordinary readers receive no current demo-session/OMR-readiness query results or timeline preset payload. They can sign into their own workspace using operator-assigned synthetic accounts; reading never seeds, warps or submits a domain operation.
- `/manuscript-review/` remains unchanged. Only fixed source snapshots of Appendix N, Appendix J, Appendix O and selected safe diagrams are published under app resources and served by development-only approved-ID endpoints. The originals and private research share token are not exposed or modified.
- OMR templates and finalized OMR answer sheets are outside this change and remain untouched by demo-stage refreshes.

## Workflow reader and reference publication (approved 2026-10-05)
- Common props: `workflows`, `materials`, `can_control`, `operator_stages`, `omr_ready`, `demo_sessions`, `warp_stages`. `roles` and `phases` are removed. `operator_stages` is empty for ordinary readers.
- Workflow shape: `key`, `title`, `summary`, `diagram_ids`, `fixture_stages`, `steps`. Step shape: `key`, `title`, `actor`, `before`, `actions` (short strings), `expected`, `next_actor`, `url`, `workspace_label`. URLs remain relative. Diagram IDs resolve to approved URLs; no arbitrary source path enters the browser.
- Include application/review, exam scheduling/attendance, scoring/results, consultation/referral, Guidance–authorized academic-leader coordination, enrollment verification, and staff/account support workflows needed to retain the earlier role coverage. Program Head/Dean are conditional eligible academic actors, not an assumed three-party membership.
- First workflow/step is the default. Click or Previous/Next changes only guide state. No completed ticks, role impersonation, automatic domain calls or observed-success claims.
- Operator tools use a right-side drawer and the existing confirmation dialog. Relevant fixture stages are highlighted; the fixed full pipeline remains available inside the drawer. Stage refresh/warp logic, guards and institutional-template boundaries are unchanged.
- Published references live under `system/resources/views/capstone/demo-guide/`, not public static paths. A fixed manifest and `system/bin/publish-demo-guide.mjs` retain source paths/hashes; the app container needs no parent-repository mount. The PHP responder resolves only approved manifest IDs to published files and applies environment and media/security headers.
- Quick research links are protocol/questionnaire/activity-appendix downloads, not a second guide mode. Actual evaluation uses approved neutral task cards and verified isolated fixtures. The instructional view is for learning, rehearsal, facilitator reference and defense.
- The diagram flow here is a readable sequence derived from the same step data; the detailed source-derived SVG remains a linked reference. The full technical diagram is not rendered as a competing giant default page.
- Trace: founder-approved ASCII proposal → incumbent development-only guide (no matching legacy page) → GF-21/no authority change → reader/selection/drawer/download/production-denied states → requirements above → HTTP security tests and actual desktop/mobile/HTTPS interaction checks.
