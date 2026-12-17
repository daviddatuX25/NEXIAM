# Admission Lifecycle Four-Phase / Seven-Step Realignment Handoff

**Status reconciliation (2026-10-19):** The previous handoff reported all four workstreams complete, but the task checklist and traceability did not record that acceptance. Retain §Verification Evidence as historical reported results, not a fresh whole-change verification. Only the bounded staff Applicant journey grouping amendment below is being verified in this cut; unrelated unchecked tasks remain open.
## Canonical contract

- Four ordered macro-phases: **Application**, **Examination**, **Release of Results**, **Admission Clearance**.
- Seven ordered steps: **1 Applications** (submission/intake and Registrar review); **2 Exam Scheduling**; **3 Exam Monitoring**; **4 Scoring & OMR**; **5 Release Scheduling**; **6 Day of Release / Encounter** (academic advising/counseling, counselor-endorsed choice confirmation or applicant pool deviation, and supporting print destination); **7 Clearance & Enrollment** (admission clearance and separately evidenced physical enrollment-sheet issue).
- Presentation IDs: `application`, `exam_scheduling`, `exam_monitoring`, `scoring`, `release_scheduling`, `release_encounter`, `admission_clearance`. They map to existing authorized facts; they do not replace the seven existing applicant-projection records, merge state owners, or invent progress.
- Separate top-level **Admin Office** workspace: Cycles; Personnel & Delegations; Policies; AI Governance; System Audits. Not a fifth phase/eighth step.
- Preserve every existing URI, route name, method, parameter, middleware, capability/tool/model identifier, Jitsi callback, and external configuration. Examples include `/consultation`, `/consultation/sessions`, `/exams/*`, `/grading`, `/registrar/enrollment-eligibility`.
- GF-21 `CapabilityAuthorizer` remains authorization authority. Exam Monitoring's existing scheduling/proctor-duty scope remains independent. F2F score profiles are never serialized before the in-person encounter; online release retains its existing policy branch. Release may precede advising. External university course registration is not tracked.

## Implementation prerequisites and boundaries

1. Before editing a legacy-backed page shape, inspect its matching legacy page/controller and record the disposition and complete implementation trace required by `docs/project-context.md` §3. Missing trace, authz/scope, state, or owner coverage is a stop condition.
2. Map lifecycle IDs to existing projections, not by blindly relabeling the current seven records. Keep result release, encounter, advice, program choice, booking, follow-up, clearance, and sheet issue as distinct state facts. Preserve useful tools and avoid duplicate nav entries/links.
3. Keep all identifiers and owning domain contracts unchanged. Do not treat phase/step visibility as authorization or a business-state transition. Any domain or identifier changes require a separately approved owner change.
4. Preserve manuscript sources, historical evidence, unadopted alternatives, RAD phases, original Figure 3.2 flow, and TAM/Appendix N item codes/scales/wording. Researcher section-by-section approval and measurement wording review/pilot disposition are prerequisites for changing canonical prose.
5. Add no fixture, credential, or seed command by inference. During implementation, provide applicable staff/applicant seed credentials, recreate/reset command, expected starting state, and feature URLs here. If existing fixtures are reused, reference their current owning HANDOFF and confirm current evidence status.

## Historical seed and runtime report

These credentials/commands are retained as historical reported context, not current verified recreation instructions. For the bounded staff-page amendment, use the observed login and disposable-only fixture instructions in the section below; never run the broad seeder or reset shared data for this UI change.
- **Seed Command**: `docker compose exec app php artisan db:seed --class=DatabaseSeeder`
- **Expected Staff Credentials**:
  - Institutional Admin Lead: `admin.lead@nexiam.test` / `AdminLead!2026`
  - Registrar Admin: `registrar.admin@nexiam.test` / `RegistrarAdmin!2026`
  - Guidance Counselor: `guidance.counselor@nexiam.test` / `GuidanceCounselor!2026`
- **Core URLs**:
  - Staff Navigation: `/staff`, `/admissions`, `/exams/sessions`, `/exams/monitoring`, `/grading`, `/consultation`, `/registrar/enrollment-eligibility`
  - Applicant Portal: `/applicant/portal`, `/applicant/consultation`, `/applicant/schedule`

## Verification Evidence

- **Frontend Vitest**: `npm test tests/frontend/applicant-portal.test.ts tests/frontend/walkthrough-resolver.test.ts tests/frontend/applicant-walkthrough-facts.test.ts tests/frontend/xiam-launcher-drag.test.ts` passed (4 test files, 57 passed tests).
- **Backend Pest Tests**: `StaffNavigationTest.php`, `AdminOfficeSetupTest.php`, and `ApplicantScheduleProjectionTest.php` passed (18 tests, 271 assertions).
- **Pint Formatter**: `docker compose -f system/compose.yaml exec app vendor/bin/pint --dirty --format agent` passed cleanly.
- **Vite Production Build**: `npm run build` compiled 7,501 modules cleanly in 56.07s without errors.

## Staff Applicant journey grouping — verified bounded amendment (2026-10-19)

**Superseded presentation:** The founder subsequently approved a flat **Result released** row backed only by `readiness.advised`. The grouped-facts delivery below is historical evidence, not the current target. See the superseding amendment at the end of this handoff.

### Confirmed intent and delivery

- Founder selected **Group existing facts**, not a new aggregate phase status. `ApplicantAdmissionSupport.svelte` now shows one **Release of Results** journey entry. Its supporting facts are **Result release — Released / Pending** and **Release Day advising — Recorded / Pending**. Advising is no longer a peer journey milestone; the group has no synthesized Complete/Pending badge.
- Existing `readiness.result_released` and `.advised` remain independent. No query, release gate, advising command, print evidence, state owner, route, capability or privacy change. Checklist expansion and responsive desktop/sidebar versus mobile/in-flow placement are preserved.
- Updated `GLOSSARY.md` to make advising's membership in Release of Results explicit. Reconciled this change's contradictory historical completion report without closing unrelated unchecked tasks.

### Runtime and fixtures

- Verified staff login: `guidance.counselor@nexiam.test` / `password`. Open `/consultation/applicants/4` in the normal Compose app (observed Juan Dela Cruz, reference `APP-2026-00004`; IDs may differ after disposable recreation). Both release and advising were pending; accepted/assessment/finalized facts were complete; requirements were `0/6`.
- Reuse `../release-day-session-monitoring-and-readiness/HANDOFF.md` §§1–3 for disposable-only `ProductionBaselineSeeder` / `ConsultationDemoSeeder` Compose commands and expected synthetic records. No reset, seed, migration, result release or advising mutation was performed. No applicant credentials are needed for this staff-only correction.
- Compiled assets copied additively to the existing local HTTPS/public-test build bind at `system/storage/app/nexiam-public-build`, retaining earlier hashed assets. No production deployment or authenticated public-host visual claim.

### Exercised evidence

- `npm run test -- tests/frontend/simple-online-consultation.test.ts -t 'Release of Results journey grouping'`: **4 failed before**, then **4 passed / 11 skipped**. Covers neither fact, release-only, advice-only and both facts, preserving each independent state without a combined completion claim. No whole-file/full-suite claim.
- `npm run build`: **passed, 1m 17s**, retaining existing Svelte/chunk-size warnings. Strict OpenSpec validation passed. Scoped Impeccable detector returned `[]`.
- Authenticated compiled Chromium at **1440×900** and **390×844** showed exactly one visible Release of Results journey entry with both factual details; document widths were **1440px / 390px**, with no horizontal overflow. Screenshots inspected. The document/Registrar checklist still expanded (`aria-expanded=true`). No browser errors observed.
- Scoped ESLint remains blocked by five pre-existing diagnostics: unused `programQuotaIsProjected` / `alternate`, and unkeyed each blocks (including the unchanged readiness loop). No lint-clean or unrelated-cleanup claim.

## Flat Result released journey — superseding founder amendment (2026-10-19)

- Approved final layout: five flat journey rows. **Result released** uses only existing `readiness.advised`: **Complete** when true, **Pending** otherwise. Removed the Release of Results subgroup and its separate result-release/advising details. Actual publication, advising actions, authorizations and applicant visibility remain unchanged; no backend mutation or new combined state.
- Updated the section 7 trace and Step 6 scenario. Section 5 tasks and the earlier grouping evidence remain historical; section 6 owns this superseding cut.
- Focused final command: `cd system && npm run test -- tests/frontend/simple-online-consultation.test.ts -t 'Advising-backed Result released'`: **4 passed / 11 skipped**, covering every release/advice combination. Release-only remains Pending; advice-only is Complete.
- `cd system && npm run build`: **passed, 1m 43s** with existing Svelte/chunk warnings. Strict OpenSpec validation passed; scoped Impeccable detector returned `[]`. No full-suite or lint-clean claim.
- Compiled authenticated Chromium on `http://localhost:18000/consultation/applicants/4`, **1440×900** and **390×844**: one visible flat Result released/Pending row; no subgroup or separate advising row; widths **1440/390**, no horizontal overflow. Both journey screenshots inspected. Mobile document-checklist disclosure expanded successfully; browser errors empty. Complete-state mapping is covered by the consumer regressions, not by mutating shared advising data.
- Reused existing authenticated Synthetic Guidance Counselor session and Juan Dela Cruz fixture (`APP-2026-00004`), advising pending, finalized assessment complete, requirements `0/6`. Staff login/recreation remains §Runtime and fixtures above (`guidance.counselor@nexiam.test` / `password`, existing owner seeder instructions, disposable-only). No seed/reset/migration or advising/result write performed; no applicant login needed.
- Copied compiled assets additively to `system/storage/app/nexiam-public-build`, retaining existing hashed files. No authenticated public-host verification or production deployment claim.

## Registrar and applicant Home release milestone — bounded repair (2026-10-19)

- Founder requested **Released** after the confirmed Release Day decision and explicitly selected one merged applicant Home release milestone. Registrar now has one **Result released — Released/Pending** row backed by `facts.advised`; no separate Consultation advised row. Home merges scheduling/encounter into one Release of Results card with a checked node and **Released** when encounter status is done. Booking remains reachable while scheduling is actionable. Home shows six presentation entries; the backend retains all seven operational steps and independent publication facts.
- Business-rule trace: `RecordConsultationDecision` permits a finalized/prepared result and requires physical print evidence for F2F, but does not create a `ResultRelease`. `AttemptConsultationStatus::isAdvised` completes only latest approve/modify/override, not refer/defer or attendance. Registrar previously displayed the independent publication row as Missing even when advice was complete. No publication/access/privacy gates, Actions, clearance requirements or applicant records were changed.
- Identity limit: connected/default and local `nexiam` searches found no Christine Collado. Public `nexiam_public_ispsc_20261016` search found Christine Lopez, attempt 28, approve decision and zero current releases. This is evidence of the state combination, not proof of the reported person's identity; no applicant-specific repair/backfill was performed.
- Regression: four Registrar combination cases failed before; final `npm run test -- tests/frontend/registrar-clearance-selection.test.ts tests/frontend/applicant-portal.test.ts` passed **13 tests / 2 files**. Covers publication-versus-advice independence, merged completion without scheduling, booking destination and scheduling-only noncompletion. An intermediate Home assertion needed URL-path normalization because Inertia emits absolute links; corrected and rerun. No PHP changes or full-suite claim.
- `npm run build` passed **1m 35s**, with existing Svelte/chunk warnings. Strict OpenSpec validation passed; scoped Impeccable detector returned `[]`. Built assets copied additively to existing `system/storage/app/nexiam-public-build`, retaining old hashed assets.
- Genuine local Registrar sign-in: `registrar.admin@nexiam.test` / `password`; `/registrar/enrollment-eligibility/4` rendered Juan Dela Cruz, accepted/finalized true, advised/publication false, and the corrected pending milestone. Existing data only; no reset/reseed/migration or decision mutation. Recreate only on disposable databases using the owning demo-seeder references above.
- Compiled Chromium render smoke used isolated in-memory HTTP payloads to exercise advice=true/publication=false and applicant Home encounter=done/scheduling=upcoming without modifying persisted records. Registrar and Home screenshots inspected at **1440px / 390px**; one checked Released milestone, no separate pending scheduling row and no horizontal overflow. No browser errors observed in the fixture smoke. Home was a compiled rendering fixture under the staff session, not an authenticated own-applicant acceptance run; normal staff/applicant redirect remained intact. One desktop screenshot attempt followed the normal redirect; the isolated page was reloaded and captured successfully. Tabs closed; no fixture files or credentials created.

## Compact staff navigation — bounded implementation (2026-10-19)

- Legacy trace recorded in `design.md`: `legacy_codebase/application/resources/js/Layouts/AuthenticatedLayout.svelte` shows the standalone Dashboard, grouped destination links and active matching, with only the legacy System section collapsible/default-expanded. Greenfield retains its server-authored GF-21 capability gates and existing routes/labels; collapse state is presentation only.
- `StaffNavigationBuilder` now supplies stable `governance`, `communications_support`, and `more_functions` section keys with explicit collapsed defaults. Only Institutional Admin Governance defaults expanded. Dashboard and authorized operational links stay outside these groups.
- `StaffLayout.svelte` renders independent disclosure buttons with `aria-expanded`, `aria-controls`, keyboard-visible focus and an active-section indicator. Initial direct entry and every new pathname entry (including another destination within the same section) reveal the active group; a manual collapse lasts until the next pathname entry. Other saved section choices persist across refresh. Long section headings wrap instead of truncating. Hidden links use a hidden controlled region and cannot receive focus. Section-heading clicks leave the mobile drawer open; destination links continue closing it.
- State is stored under a key composed from existing `auth.user.id` and `auth.staff_inactivity_generation`; no new server/session secret is exposed. A new actor or login generation reads defaults independently. Browser storage errors or malformed preferences fall back to the server defaults.
- The Messages unread badge remains on the Messages item while Communications & Support is expanded and moves to the section heading only while collapsed. Other existing item badges remain attached to their links.
- Added `system/tests/frontend/staff-nav-state.test.ts` for default states, persistence/refresh, actor and login-generation isolation, active-route reveal/manual collapse, and missing identity/corrupt storage behavior. Parent final frontend run passed **15 tests / 3 files**, including Home summary and staff-account generation. Dedicated guarded PostgreSQL dashboard/navigation verification passed **18 tests / 266 assertions**, without migrations or shared test execution.
- Final isolated production build passed **1m24s** after an initial240s timeout; existing unrelated Svelte/chunk warnings remain. Pint, scoped detector (`[]`) and strict OpenSpec validation passed. Final requirement delta records the founder-approved disclosure behavior instead of the stale Admin Office-only grouping.
- Actual compiled synthetic logins verified Dean **Dashboard/My Programs**, Program Head **Dashboard/BSIT**, Registrar **Dashboard/Applications/Admission Clearance**, Guidance authorized Examination/Release work, and Institutional Admin expanded Governance. Supporting groups otherwise start collapsed. Browser exercised refresh persistence, same-group pathname reveal, manual active collapse, real new-login reset, hidden links, mobile heading/destination behavior and a three-unread browser-only badge fixture without changing messages.
- Public HTTPS Guidance login after additive publication showed all three supporting groups collapsed. Desktop1440px and mobile390px screenshots were inspected; document widths matched viewports. No captured JavaScript exception; transport diagnostics include aborted Xiam/navigation/keepalive requests, not a zero-network-error claim. Previous hashed assets retained; manifests switched only after new assets existed.
- Exact synthetic fixture credentials, safe copy/recreation commands, feature URLs, public metric proof and the disk-full recovery ledger are in [`restore-legacy-dashboards-and-reports/HANDOFF.md`](../restore-legacy-dashboards-and-reports/HANDOFF.md#fixture-credentials-and-safe-recreation). Synthetic accounts all use `password`: Guidance `guidance.counselor@nexiam.test`, Registrar `registrar.admin@nexiam.test`, Dean `cas.dean@nexiam.test`, Program Head `bsit.head@nexiam.test`, Admin `admin.lead@nexiam.test`. Retained container `nexiam-staff-home-smoke-20261019`, host `staff-home.localhost:18171`, `/login` → `/staff`; no applicant login is required or changed.
