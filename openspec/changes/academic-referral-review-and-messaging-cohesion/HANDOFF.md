# Academic referral, review and messaging cohesion

## Status

**Current task13 correction: committed and live following explicit founder rollout approval.** Implementation commit `09ab4582`; task14’s final appendix records the preserved published baseline, additive assets, graceful worker reload and actual authorized public PH/Dean checks. Earlier isolated/no-publication statements describe the pre-approval checkpoint only.


**Minimal feature integrated and published live — 2026-10-19.** Founder selected the minimal referral-attention, applicant-specific academic-review and shared case-conversation workflow, then explicitly authorized its system rollout after the old live thread opener threw `route is not defined`. The main working tree now contains the complete cut and both local/public manifests select its tested build. No Git merge/commit is claimed. Office/AI expansion remains excluded; current-main office behavior and concurrent advising/release changes were preserved.

Canonical isolated source remains `/home/user/Projects/NEXIAM-academic-referral-isolated/system`, refreshed from the integrated main source and restored as the running preview mount. Compose project: `nexiam-academic-review-isolated`; file: `compose.academic-isolated.yaml`; loopback port: `18167`; separate UI/test databases and synthetic credentials below remain intact. Keep this change unarchived for founder acceptance.

## Scope and authority

- Preserve **My Program / My Programs → Follow-up**. Domain term: **Targeted Follow-up Case**; purpose: academic review. No new queue, lifecycle status or general chat system.
- Pending review, unread conversation messages and unread bell notices are independent. Opening a tab/message does not resolve a review.
- Referral notices are generic, in-app-only staff notices to current authorized target-program reviewers, including the explicitly owning Dean. Fresh GF-21 capability/scope decisions remain authoritative; no new roles or grants, applicant/email broadcast or historical notice backfill.
- D-080's founder-approved task13 amendment allows effective unresolved exact-program referral review before applicant-facing issuance; the independent existing released-result/qualifying-relationship path remains. Print readiness/receipt alone grants no access. Completed F2F Refer initiates current-document portal issuance, never physical handover or follow-up resolution. Earlier release-only evidence below belongs to previous cuts and does not certify task13.
- Shared case context consists of the targeted referral reason and authorized internal case messages. `ConsultationDecision.notes` and supplemental `counselor_notes` remain private and absent from academic projections. Published program/year advice is separately audience-filtered.
- **Staff discussion** (`internal_ph_guidance`) and **With applicant** (`applicant_support`) remain separate immutable audiences. Guidance receives no applicant-outreach permission. Both entry surfaces use the existing RecordThread root, Actions, read watermark and CaseConversation component; one selected transcript/composer, no copied messages or roots created by navigation.

## Legacy → rule → story → implementation → proof

Legacy inspection found no matching Program Head list/detail or PH–Guidance/applicant case-messaging implementation. Nearest `legacy_codebase/application/resources/js/Pages/Applications/Index.svelte`, `Applications/Show.svelte` and `ApplicationController::index/show` are Registrar intake; `Release/Index.svelte` and `ReleaseController::index` are result summaries. AI companion/scheduler chat is not precedent for case messaging. Disposition: preserve the current approved program list/detail/Follow-up shape rather than inventing a replacement layout.

Story: a currently authorized reviewer notices targeted work, opens the exact accepted applicant/program/year, reads permitted current academic results and shared context through effective referral authority or the independent released-result relationship path, exchanges in the correct audience, then resolves review without clearing unrelated unread messages. Applicant issuance remains independently evidenced.

| Contract / rule | Page and state | Action / query / authority seam | Verification |
|---|---|---|---|
| FR-037 / amended D-080; exact-program academic facts via effective referral or released qualifying relationship | Academic review: protected preissuance/released, denied, unavailable | ProgramHeadApplicantQueries, AdmissionSupportController, ProtectedViewGuard; scoped result controller/view; fresh GF-21 | Task13 preissuance/privacy regressions and isolated current-source smoke; previous cuts' released PDF200/print-only403 remain historical evidence |
| D-080 private/shared context boundary; FR-085 program advice | Referral/outcome versus private counseling versus published program advice | Explicit follow-up reason, note-free advising outcome, existing audience-filtered advice | Private sentinel absent in academic UI and protected projection; Guidance support object remains absent |
| Existing targeted-review lifecycle; GF-21 scope | Existing Follow-up rows/count/dot and PH/Dean navigation | PendingProgramReviewQuery shared by candidate lists, dashboard and operational badges; current program ownership | Focused count tests; actual clear removed pending attention but retained Messages unread; second referral restored attention |
| GF-20/23 transactional effects and replay | Referral notice: committed/current, superseded/revoked, opaque deep link | Both referral writers → AcademicReferralNotice → existing NotificationIntentDispatcher after commit; dedupe by follow-up ID/version; retry-time validity | Recipient/replay/rollback regressions; real PH and owning-Dean notices and exact review navigation |
| FR-054/082 / D-092; audience separation and exact-root continuity | Discussion / Messages: selected, empty, closed, denied, error/retry | CaseConversationQuery, RecordThreadService, CaseMessageRecipients, existing conversation Actions/API; GF-21 and relationship checks | Real staff/Guidance and applicant replies; applicant internal-root 404; exact root/program/year round trip; component/API boundary coverage |
| GF-22/23 captured operation and current principal | Opening: validation, uncertain commit, explicit retry, context loss | Existing governance request adapter consumes JSON receipt; immutable opening UUID/body; shared component state machine | Response lost after commit, explicit retry returned the same root/first-message ID; existing component/state tests |
| Existing bounded discovery/read contract | Program preview, complete Messages destination, scoped cursor and badges | Authoritative readableThreadsQuery, bounded summaries and 100-ID badge batches; existing shared attention owner | >500 denied-candidate regressions; representative query measurement; mounted program attention pulse |

## Isolated qualification

### Real compiled browser paths

1. Program Head logged in, received the referral notice and pending badge, and opened the exact BSIT applicant review. Converted facts, shared referral reason and attributable outcome were visible; private counselor text was absent. Generic applicant entry selects **Academic review**, not Discussion.
2. Scoped result sheet returned HTTP 200, `application/pdf`, `%PDF-` and private/no-store caching. This is a program-limited academic-review copy, not an unrestricted official template or enrollment document. Print-only applicant remained release-blocked, without a result link; direct PDF returned 403.
3. Staff discussion opening committed root 1. Case → Messages → View applicant review preserved root 1, BSIT, year and audience. Independent Guidance replied through the actual UI without an applicant-audience control.
4. Applicant conversation root 2 was opened through the actual UI. The own applicant logged in and replied. Staff-only content was absent; direct `/case-conversations/1` returned opaque 404.
5. Review resolution cleared pending navigation/tab attention while the applicant's separate unread message remained. Head read watermarks were staff root 1 → 2 and support root 2 → 1, with latest sequence 2 in both roots.
6. A CDP response-stage harness dropped the successful support-opening response after commit. **Retry same opening** reused the captured UUID/body and returned the same root 3 and first-message ID. Fault hooks were disabled/detached; no verification script was retained. The earlier unsuccessful window-fetch interception is not counted as proof.
7. After restoring deferred office work, the rebuilt minimal UI was exercised again. Guidance recorded a real second referral through **Record Academic Advising → Refer for Academic Review** at 390px. The first cleared follow-up remained intact; new follow-up 2 opened. The mounted head program page reconciled to Follow-up (1) plus attention dot and sidebar count through the existing pulse, while Messages stayed at 1 unread.
8. Actual owning CAS Dean login showed **My Programs 1** and the generic **Academic review requested** notice. Opening the notice detail and its **Open academic review** action reached applicant 1 / BSIT / SYN-CYCLE-2026 / tab=record. Shared reason was visible, private counselor sentinel absent, wrong-program BSN returned 404, and the actual PDF again returned 200 / application/pdf / %PDF-.
9. After moving the runtime to the durable source, real same-root Messages still showed the Guidance reply, one composer labelled **Write to staff only**, keyboard focus and exact-root review return links. At 1365×560 and 390×568 there was no horizontal document overflow; mobile Send message remained reachable by scrolling. Earlier desktop/390×844 review/list inspections also passed. Existing cancelled Xiam artwork requests were observed during earlier navigation; no universal clean-console claim.

### Programmatic results

- Latest minimal backend regression run: **17 passed / 387 assertions**, 158.72s, using a fresh dedicated PostgreSQL test database. Files: AcademicReferralWorkflowTest, ScopedApplicantProjectionTest, CaseConversationCohesionBackendTest.
- Earlier seven-file core run: **55 passed, 1 failed** after correcting test fixtures that wrongly assumed a BSIT head also owned BSN. The remaining generic-entry tab regression was fixed and its exact focused rerun passed **1 / 23 assertions**; the latest 17-test run includes that corrected case. Do not describe the earlier run as a simultaneous 56-test pass.
- Existing conversation component/state suites: **28 passed / 2 files**.
- Final minimal Vite build with baseline office wrapper pages restored: **passed, 1m 3s**. Existing Svelte/chunk-size warnings remain; no clean full-typecheck or full-lint claim.
- Scoped PHP Pint passed after the final controller/notice/seeder edits. Durable runtime route registration passed and loopback login returned HTTP 200.
- Strict `openspec validate academic-referral-review-and-messaging-cohesion --strict` passed again after the completed task-9 live rollout, peer-publication verification and final contract updates. Docker inspection confirmed the retained preview mounts the durable isolated source.
- Seeder rerun after the first review was cleared succeeded without reopening/resetting it. Its guard now preserves legitimate review progress while rejecting a missing follow-up.
- Representative unread projection with three eligible roots: 18 total queries, one bounded candidate select, approximately 39.84ms. Not a production-scale benchmark.
- No full repository suite was run. Earlier out-of-scope office/AI batch had 16 passes and three failures; incidental fixture corrections, office URL changes and AI adapter changes were withdrawn, not claimed green. No AI gateway repair or new grant was made.

## Developer access and expected starting state

Local-only origin: `http://academic-review.localhost:18167`. This hostname separates its cookie from the shared localhost apps. Mounted Boost URL resolution points at the separate main runtime on port 18000; do not mistake that origin for this preview.

| Actor | Login | Password / birthdate |
|---|---|---|
| BSIT Program Head | `bsit.head@nexiam.test` | `password` |
| Guidance Counselor | `guidance.counselor@nexiam.test` | `password` |
| Owning CAS Dean | `cas.dean@nexiam.test` | `password` |
| Released applicant 1 | access key `ACRV-2A7B` | birthdate `2005-04-12`; UI `04-12-2005` |
| Print-only applicant 2 | access key `ACRV-2C8D` | birthdate `2004-11-03`; UI `11-03-2004` |

The three staff logins and released-applicant login were actually exercised. Existing synthetic staff passwords were preserved, not reset. Fixtures are labelled synthetic; prerequisite grading/ready-document/print rows are not evidence of a real exam, physical print or handover.

Current state:
- Applicant 1: `SYN-ARR-RELEASED-001`, current release; follow-up 1 cleared/version 2, follow-up 2 open/version 1. Shared second referral reason preserves the prior cleared review.
- Root 1: staff discussion, two messages. Root 2: applicant conversation, two messages and one unread for the head. Root 3: response-loss retry case, one committed opening message. No duplicate retry root.
- Applicant 2: `SYN-ARR-PRINT-ONLY-001`, no current release; protected review/PDF remains blocked.
- An office inquiry created during the withdrawn extra smoke remains only as isolated demo data. No office behavior change is part of this deliverable.

Feature paths:
- Staff login: `/login`; own applicant login: `/applicant/login`.
- Program and Follow-up: `/staff/programs/BSIT`.
- Generic academic entry: `/staff/programs/BSIT/applicants/1`.
- Exact review: `/consultation/applicants/1?program_code=BSIT&cycle_code=SYN-CYCLE-2026&tab=record`.
- Staff discussion in Messages: `/staff/inquiries?group=case_threads&program_code=BSIT&cycle_code=SYN-CYCLE-2026&thread_id=1`.
- Applicant Messages: `/applicant/admission-support`.

### Safe start / additive recreation

Run only from `/home/user/Projects/NEXIAM-academic-referral-isolated/system`:

```sh
docker compose -f compose.academic-isolated.yaml up -d postgres-ui app
docker compose -f compose.academic-isolated.yaml exec -T app php artisan migrate --no-interaction
docker compose -f compose.academic-isolated.yaml exec -T app php artisan db:seed --class=AcademicReferralReviewDemoSeeder --no-interaction
```

The seeder rejects non-local/testing environments and any database other than `academic_review_isolated`. Reruns preserve completed review history; they are not reset commands. **No reset is needed or authorized. Do not use migrate:fresh, shared demo seeders, password resets or down -v.** For an entirely clean replay use a new isolated project/volume with a non-conflicting loopback port, not the protected shared/public database.

UI DB is service `postgres-ui`, database `academic_review_isolated`, its own volume. Test DB is the separate `postgres` service/volume. The latest test database is `academic_review_tests_minimal`; future PostgreSQL test processes must use a newly created test database and matching Compose/XML settings because existing PostgreSQL functions survive migrate:fresh. Never point test execution at postgres-ui or the shared app.

## Incident and rollout boundary

The integration owner caused the earlier live route-boot failure by registering the invokable result route before replacing its generated controller stub: `Invalid route action: App\Http\Controllers\ProgramHead\ProgramHeadResultController`. The unfinished route/import and generated result link were removed from the shared source. Public `route:list --path=staff/programs --json` then completed and port 18155 login returned HTTP 200. This was not authenticated acceptance of the founder's public applicant page.

Subsequent implementation used independent source/dependencies/UI and test databases. A frontend worker later submitted an unintended relative edit into shared source; the exact insertion was removed, restoring its prior snapshot. The isolated application was then integrated by the parent only with absolute paths. An initial scratch test launch inherited the scratch UI database; it was cancelled, and UI/test PostgreSQL services and volumes were separated before qualification. No shared/public migration, seed, release change, message mutation or credential reset was used to construct proof.

The final durable copy initially missed three root-owned storage directories; those were copied through the isolated container with permissions preserved. The app was recreated against the durable source only, retaining its isolated UI volume, and authenticated Dean/PDF/Messages browser checks were performed afterward.

Before the controlled rollout, the main tree contained only partial pre-isolation backend edits and was not the qualified copy. Task 9 completed reviewed file-level integration without replacing the whole live tree. The earlier no-cutover restriction was superseded only for this approved minimal cut. No release evidence was fabricated or backfilled; public applicant 21's release prerequisite remains owned by the release workflow.

## Controlled system rollout — published and verified

Founder subsequently reported live `ApplicantAdmissionSupport-BG8i2h0c.js` throwing `ReferenceError: route is not defined` during thread opening and requested the qualified feature on the system. This supersedes the earlier no-cutover restriction for this minimal cut only. Task 9 owns latest-main integration, preservation of newer release/portal-copy work, additive compiled-asset publication, focused verification and precise live-versus-isolated evidence. No shared reset/reseed, credential change or fabricated release is authorized.

### Integration and parallel-work preservation

- Staged from latest main under `/tmp/nexiam-academic-live-integration/system`, not from an older whole-tree copy. Applied 24 named source/test/fixture files with per-file baseline checks; complete view/controller and readable-thread dependencies were installed before route/DTO-link activation.
- Three-way merged the parallel Guidance primary-recommendation/alternate-choice edits and later wording changes in `ApplicantAdmissionSupport.svelte`. Left `RecordConsultationDecision`, newer portal-copy issuance and Release Day notice behavior untouched.
- Preserved the notification owner's later `visibleDeliveries()->collect()->values()` repair and the current-main office-creation redirect. The older isolated office redirect was not allowed to overwrite main's existing behavior. No office/AI feature expansion.
- Initial integrated backend run: 30 passed, two failed (generic entry retained a thread-type parameter; protected projection omitted recommendations). Completed the omitted qualified ownership/fresh-scope/projection fixes before publishing. Corrected targeted run: **41 passed / 591 assertions**, 513.89s, in fresh database `academic_review_tests_rollout_fixed`. Earlier API/count successes are not presented as a simultaneous all-suite pass.
- Conversation frontend suites: **28 passed / 2 files**. Final build after preserving the latest parallel wording: **passed, 1m 2s**. Scoped Pint passed, including the later baseline-office-behavior preservation. Existing Svelte/chunk warnings remain; no full-suite/typecheck/lint claim.

### Actual browser and live-delivery evidence

- On the integrated compiled UI, Program Head staff opening committed root 4, applicant-visible opening committed root 5, and independent Guidance opening committed root 6. Each selected its real server root, rendered one correctly labelled composer and did not remain in Opening.
- The own synthetic applicant read root 5, saw no staff-opening sentinel, and received opaque 404 for staff root 4. Case → Messages retained root 5 / BSIT / SYN-CYCLE-2026 and its exact review return URL. Mobile width remained 390px.
- The **exact final** `ApplicantAdmissionSupport-DrftamRH.js` was loaded in the synthetic browser; explicit applicant opening committed root 7 and its first message with one composer and no stuck opening state. Scoped academic PDF returned 200 / application/pdf / %PDF-.
- Published new hashed assets additively, then switched manifests in `system/public/build` and the actual public mount `system/storage/app/nexiam-public-build`. Retained previous hashes, including `ApplicantAdmissionSupport-BG8i2h0c.js` (public HTTP 200).
- At this cutover, public login HTML selected `assets/app-C92g4Vkt.js`. Public HTTP bytes matched the exercised files exactly: app SHA-256 `431bea3152b342a251c6e9d9bc3bc480eb06f4f49cd93f34151467b0c1806b3d`; applicant component SHA-256 `1fe709bdd5c38ca192d05fd982991adc60a08e5a40f32d78a272178a6bf410f2`. A fresh public browser loaded the component module successfully with no recorded JavaScript error. Public `/up` and login returned 200; the named protected result route is registered with auth/capability/throttle middleware.
- Gracefully signalled the existing public and local default queue workers. The actual public worker is `nexiam-system-https-test-queue-1`, sharing the public DB/storage/source; its cache prefix differs from the public web app, so restart was issued from the worker itself. Observed public worker running with restart count 6 (previously 5), new PID/start time; no force-kill or public-app recreation.
- Refreshed and restored the durable isolated preview; actual reauthenticated root-7 view remained usable with one applicant composer and no horizontal overflow. Roots 4/6 are additional synthetic staff-opening checks; roots 5/7 are additional synthetic applicant-opening checks. Previous fixture history was retained.
- **Public-auth limit:** no logged-in public thread was created or sent for verification. Browser relay extension was not connected; no session or credentials were manufactured. Actual successful creation used isolated synthetic actors against the byte-identical published bundle. Do not describe the anonymous public module/route checks as an authenticated public end-to-end send.
- A subsequent parallel inquiry-banner rollout changed the selected bundles to `app-BQVy0gWO.js` and `ApplicantAdmissionSupport-BF0uEqre.js`. Preserved that newer publication rather than restoring this cut's older manifest. Loaded the newer applicant component in the isolated browser and actually opened staff root 8 with one composer and no stuck Opening. Current public bytes matched that successful smoke: app SHA-256 `5be8f8d9be969d932f27e68af5f64a226f3ed1e98f59ab1682f1a7c33199f2da`; applicant SHA-256 `12a2bd552dbab1edc006b30fe0c4c1ab04b2b3d62f16743144a30e27f5071280`. The isolated preview also retains these newer assets. This is a second observed publication, not an overwrite of the peer's work.

### Separate applicant-portal responsiveness report

Founder reported unresponsive portal controls during standby asset copying, then identified another agent as owner and directed this task to skip that fix. At attribution check, both live manifests were byte-identical to the pre-rollout backup, no scoped live source had yet changed, all 522 selected asset files remained, and all 41 old/new filename overlaps matched an independent earlier build byte-for-byte. Mounted Boost browser logs were stale and not evidence of this current incident. Left diagnosis/repair with its owner; preserved its notification-list `values()` fix. See `notification-policy-and-delivery-cohesion/HANDOFF.md`, filtered-notification-list crash section.

### Recovery and user action

Pre-integration source/manifests are archived at `/home/user/Projects/NEXIAM-academic-referral-isolated/academic-pre-live-57ee584a6f.tar.gz` (23 existing-file members). New files were the scoped result view, referral regression and guarded demo seeder. Older asset hashes were retained. Do not blindly extract the archive over later parallel work: compare current files/manifests and reverse only this cut's changes through reviewed integration.

The reported old `route` exception occurred before its POST call; that failed click did not itself open a thread. Users with the old page still loaded should copy unsent text, reload once, then reopen the conversation. Do not invent a fresh operation key for an uncertain committed request in the new UI: use its explicit same-opening retry.

No shared/public migration, reset, reseed, account/password/grant change, historical referral-notice backfill or fabricated release was performed. Existing pending referrals are discoverable through counts/dots; staff referral notices apply to actual new/reopened generations. Private counselor notes and the current release guard remain unchanged.

## Messages Start conversation — implemented and live

Founder confirmed that academic staff must initiate directly from Messages, with explicit program selection for a Dean owning multiple programs. Before task 10, Messages only listed/opened/replied; the approved case-page opener and Actions already created both audiences. No legacy PH/Guidance case-messaging analogue exists (disposition above). FR-054/082, D-092, D-080 and GF-21/22/23 → story: select an authorized program and eligible applicant in Messages, choose the audience, submit one actual first message and remain on the same committed conversation. Task 10 delivered a bounded name/reference-only discovery query and one shared opener, not a new chat backend or capability.

Contract: multi-program generic entry starts with no program/applicant selected; a single program or validated exact context may be preselected. Discovery and current opening retain accepted/released, active institution/year/workspace, current selection/open referral and historical actual-enrollment rules. Switching target/audience clears unsent text with explicit UI guidance; pending captured operations remain locked and retryable. Existing office/AI, newer clearance/release semantics and parallel edits remain outside scope.

### Implementation and boundaries

- Messages case group now renders Start conversation outside its list/detail grid, including selected/mobile detail and empty lists. Academic staff with no current initiation capability receive no CTA. Guidance's existing case-page initiation remains, without new applicant-outreach permission.
- `CaseConversationStartQuery` freshly validates active staff/program office, institution/year, exact scoped active programs and GF-21 view/message/participation. Native Dean program selector starts empty for generic multi-program entry; a validated existing program context or a sole program may preselect. Applicant selection is always explicit.
- GET `/staff/inquiries/case-applicants` uses a validated request, returns private/no-store JSON, is registered before the inquiry-ID wildcard, and requires auth/message capability. SQL scopes current workspace and actor-bound active practice fixtures, accepted/currently released cases, latest nonterminal target selection or open follow-up, and historical actual-enrollment cutoff. No cleared/ready-for-enrollment exclusion was invented.
- Discovery selects only IDs, display names, references and cycle code, with case-insensitive tokenized name/reference search, a 20-row bound and `has_more`. No contact, birthdate, scores or private notes; no per-row authorization queries. Existing POST Actions recheck authority and relationships.
- Shared `CaseConversationStarter.svelte` replaces the old case-page opener rather than duplicating mutation behavior. It preserves immutable captured target/body/UUID, 15-second opening timeout, exact receipt confirmation, explicit retry/abandon and same-tab exact-root return. Target/audience changes clear unsent text; late lookup responses cannot replace another program's results. Principal/session/workspace changes and access loss clear protected state.
- Installed complete query/request/controller dependencies before route and Hub DTO activation. Preserved parallel dashboard source changes; no office/AI, quota, clearance, release, grant or schema changes. Existing Actions and notification behavior were not rewritten; no additional worker restart was required for this read/UI extension.

### Verification actually exercised

- Scoped discovery plus existing opening APIs: **18 passed / 245 assertions**, 189.66s, against separate PostgreSQL database `academic_messages_start_tests`.
- Frontend draft/audience isolation, stale-result and validation preservation plus existing conversation suites: **31 passed / 3 files**. After a small input-notice/reactive-initialization refinement, the three new tests passed again serially with one worker in 20.76s.
- The first follow-up frontend run timed out while the host reported load44 and nearly full swap. No code failure was claimed from that timeout; the serialized rerun passed. Only this task's completed browser was released; no peer job was stopped. A requested cancellation found the final build already completed successfully.
- Final Vite build: **passed, 3m14s** under shared load. Scoped Pint passed. Existing shared-component accessibility/chunk warnings remain; no whole-suite/typecheck/lint claim.
- Actual Dean login showed five authorized programs and no arbitrary selected program/applicant in generic Messages. BA-Psych discovery returned only synthetic applicant3; changing to BSIT cleared results, selection and draft, and returned only released applicant1, excluding print-only applicant2 and BA-Psych applicant3.
- Desktop and 390px modal inspected with reachable controls and document width390. Dean explicitly selected BA-Psych/applicant3 and opened staff root9, returning to exact-program Messages with one staff-only composer.
- Independent PH login displayed sole BSIT program, no auto-selected applicant, and only eligible applicant1. It opened applicant-support root10 directly from Messages. Forged BA-Psych discovery returned **404 / no-store, private**.
- On the final shared component asset, existing case-page creation remained functional. CDP dropped the successful internal-opening response after commit; explicit retry froze the captured body and reused the same UUID, root11 and first-message ID. The Fetch hook was disabled/detached in `finally`. No verifier file was retained.
- Current public HTTP assets matched the exercised output byte-for-byte: `app-Cp6bPTcH.js` SHA-256 `49326636ecd6e61762c969c05a730b6da1cd04d0305eab7f2fe23478fa9e72b2`; Messages `Index-BogsnAu7.js` SHA-256 `ada28709e9e3c62fd077c4433b047b586e1e38408d42c02828f25ed2220cfef0`; shared opener `CaseConversationStarter-DQoFWLVP.js` SHA-256 `4e0a5e1e3fedda7189268db48bc159108e6a14c83ba440d71df5f8e27137d80b`.
- Public route registered; unauthenticated discovery returned401 and health returned200. Public module import succeeded with no recorded JavaScript exception. A shared browser already held a non-academic staff session: it was not logged out, switched or used to create a protected public record. Actual creation proof remains isolated synthetic data, not an authenticated public PH/Dean send claim.

### Current demo and deployment recovery

The existing guarded seeder adds released BA-Psych case `SYN-ARR-DEAN-003`, applicant3 / key `ACRV-3D9E` / birthdate `2005-08-17` (UI `08-17-2005`). Existing Dean `cas.dean@nexiam.test` / `password` owns BA-Psych and BSIT; PH `bsit.head@nexiam.test` / `password` remains BSIT-only. The seeder verifies real current ownership and never changes accounts/grants. It ran only against `academic_review_isolated`; existing case/referral/message history remained intact. Sources and current build are retained in the durable preview on18167.

Scoped pre-source archive: `/home/user/Projects/NEXIAM-academic-referral-isolated/messages-start-pre-live-9103b7a064.tar.gz`. A peer published while checks ran; current non-owned source was reconciled before publishing this superset build, with no source overwrite or asset deletion. Its immediate pre-switch manifests are separately retained at `/home/user/Projects/NEXIAM-academic-referral-isolated/messages-start-peer-manifests-4210328874.tar.gz`. Restore only reviewed own changes, never blindly extract over subsequent peer work.

Both local/public manifests were switched after additive asset copy. No shared reset, seed, migration, credential/grant change or public test message. Reload old tabs to see Start conversation. An authorized program with no eligible cases shows a truthful empty discovery result; the release/scope gates are not bypassed.

Final strict OpenSpec validation passed after task10 completion. Removed only this task's disposable test/Compose override files and copied `/tmp/nexiam-messages-start/system/{node_modules,vendor}` dependencies after the durable preview was restored. No running application dependency directory, peer workspace, database or Docker volume was removed; compiled evidence and rollback archives remain.

## Guidance Staff discussion 404 — repaired and live (2026-10-19)

Founder reported Discussion → Staff discussion returning 404 from `/consultation/applicants/20?session_id=4`. Reviewed the previous Messages/referral session (`01a1516b-a003`) and its task10 handoff: Start conversation uses the shared explicit opener; this failure instead came from the audience selector's `clearSelectedThread` → `caseUrl` navigation.

The actual authenticated public click returned404 for `/consultation/applicants/20?session_id=4&tab=threads&cycle_code=SYN-CYCLE-2026`. `caseUrl` unconditionally added the attempt year even for Guidance's non-program-scoped session entry. `AdmissionSupportController::show` correctly treats either academic-context parameter as explicit scope and requires a valid program/year pair. The frontend now adds the year only when a program is present. No backend authorization, audience, release or participant rule changed.

- New mounted-page regression failed before the fix on the exact standalone-year URL; its Guidance session, academic program/year and validated Guidance-context cases now pass. Focused `case-discussion-navigation`, `case-conversation-starter` and `advising-decision-alternates`: **12 passed / 3 files**, 48.31s.
- Vite production build passed in **1m16s**; existing Svelte/chunk warnings remain. Built outside the served directory at `/tmp/nexiam-discussion-navigation-build-20261019`; copied hashed assets additively, retained older assets, and switched both local/public manifests. Public app inspection confirmed the actual `system/storage/app/nexiam-public-build` mount.
- Actual authenticated public desktop and390px clicks now returned **200** at `/consultation/applicants/20?session_id=4&tab=threads`, with Staff discussion and Start conversation still available. Start conversation displayed its program/audience/subject/first-message controls; mobile screenshot inspected, document width390/scrollWidth390. No captured page exception after the desktop click. This verifies opening the form, not a new message send.
- No shared/public test, migration, seed, reset, message send, decision, credential or grant change. Existing isolated demo accounts and additive recreation commands above remain unchanged; no new fixture is required for this URL-only fix. No full-suite/typecheck/lint claim.

Pre-publication manifests: `/tmp/nexiam-discussion-navigation-manifests-before-20261019.tar.gz`. Restore only after reviewing later publications; do not delete assets or overwrite peer changes. Reload an already-open case page once before retrying Staff discussion. This follow-up is task11 under the same FR-054/082, D-092 and GF-21/22 scope/navigation contract and existing legacy disposition.

## Shared advising display inside Academic review — implemented and isolated-verified (2026-10-20)

### Delivered scope

- Founder approved design §12 and the exact academic background allowlist. Kept the existing applicant advising page, Academic review / Discussion tabs, navigation and workflow controls. No new page, route, portal, permission or dependency.
- `ProgramHeadApplicantQueries::protectedRecord` now returns bounded `analysis` and `background` after the existing fresh scope/release/relationship checks and protected-view audit. Removed the obsolete top-level recommendation list. Academic reads use persisted snapshots only, never trigger new inference, and return an explicit safe state when no usable saved result exists.
- Guidance and academic reads share `RecordedEvaluationApplicability` for assessment identity, input digest and original canonical benchmark/schema evidence; Guidance's existing active-evaluation branch remains unchanged. Provenance and current applicability are required before presenting a current academic recommendation.
- Recommendations, canonical radar axes/source keys, drivers and provenance are allowlisted; only the explicitly selected program is serialized. Background contains applicant type, strand, normalized GWA and reviewed Holland scores/themes. Unreviewed scores stay empty, not six invented zero measurements. Raw responses, private counseling prose, other preferences/program targets, provider diagnostics and unrestricted Guidance support remain excluded.
- Academic review reuses `TabFmConsultationCard` / `TabFmResultView`, `AptitudeRadarHexagon` and the existing curriculum-alignment display. Academic presentation has no pool/evidence editing, cross-program ranking, notes/thread modal or dead callback buttons. Guidance keeps Record Decision and Record Notes. Scoped metadata stacks above the content on mobile, preventing the version badge from squeezing the title/description into a narrow column.

### Verification and limits

- Before integration, the authenticated isolated Tier B response lacked both analysis availability and background. After integration, the same real applicant returned HTTP200 with `analysis.status = no_analysis`, the safe saved-result explanation and the bounded background; unrestricted `support` remained null. Print-only applicant2 stayed Tier A with neither protected module; wrong-program requests returned404.
- `docker compose -f system/compose.yaml exec -T app php artisan test --compact tests/Feature/Admission/ScopedApplicantProjectionTest.php`: **9 passed / 376 assertions**, 94.73s, forced in-memory SQLite under the repository test configuration. Covers current/missing/historical saved analysis, selected-program radar preservation, nested sentinel exclusions, unreviewed background and protected access.
- Existing Guidance recorded-evidence consumers: **5 passed / 111 assertions**, 62.32s. Command: `docker compose -f system/compose.yaml exec -T app php artisan test --compact tests/Feature/Consultation/RecordSupplementalEvidenceTest.php --filter='a new finalized sitting|changed input invalidates|legacy snapshot without|assessment context key order|recorded results remain history'`.
- Final frontend command from `system/`: `TMPDIR=/dev/shm npx vitest run --no-cache --maxWorkers=1 --no-file-parallelism tests/frontend/tabfm-result-view.test.ts tests/frontend/case-discussion-navigation.test.ts`: **29 passed / 2 files**, 51.93s. Existing Guidance advised-pool callback cases remain covered alongside scoped status, prop-change and academic-page cases.
- Final normal production build: `TMPDIR=/dev/shm npm run build -- --outDir storage/app/academic-panel-build-20261020`: **passed, 2m4s**. Existing unrelated Svelte and chunk-size warnings remain. Earlier attempts encountered temporary-filesystem quota errors and resource timeouts; those attempts are not passing checks. The workstation restarted during the earlier verification; the existing isolated app/database containers were started again without reset, migration or reseed.
- Scoped Pint completed before the passing backend run. Read-only interaction/privacy/freshness review findings were fixed: missing imports, required canonical radar source keys, unreviewed zero-score disclosure and two ambiguous frontend assertions. No full repository suite, whole-project typecheck or lint claim.
- Granular commit qualification: shared files also contained unrelated unpublished changes, so only this task's hunks were staged. The four staged Svelte modules compiled and the three staged PHP files passed syntax checks. The two frontend suites were then loaded from Git's index rather than the mixed working tree: **27 passed / 2 files**, 28.23s. Existing transferee/curriculum redesign, Notes & Threads and unrelated readiness work remain unstaged; the temporary index-verification configuration was removed.
- Actual final compiled PH and owning-Dean sessions opened BSIT Academic review. Dean foreign-program request returned404. Academic review → Discussion → Academic review retained the existing tabs and staff-discussion surface. Guidance opened Recommendations & Analysis, Record Decision and Record Notes; both editors were closed without saving.
- Actual released demo has **no saved evaluated TABFM result**. Its visible unavailable state and background were inspected on desktop and390px. Populated radar/explanation presentation was separately exercised using a clearly labelled, browser-only synthetic response fixture in that same compiled page: radar and driver rendered, Guidance actions absent, 390px had one290px column and scrollWidth390, 1440px had two544px columns and scrollWidth1440. The fixture was removed by reload; no snapshot, result release, decision or model inference was fabricated. This proves compiled display behavior, not a real neural evaluation.
- No captured page exception in the final managed-browser session. Initial browser/temporary-storage failures were bypassed only for verification, not suppressed in application code.

### Developer access, recreation and rollout

- Existing isolated Compose source/runtime remains `/home/user/Projects/NEXIAM-academic-referral-isolated/system`, `compose.academic-isolated.yaml`, port18167. Staff: `bsit.head@nexiam.test`, `cas.dean@nexiam.test`, `guidance.counselor@nexiam.test`; each existing synthetic password is `password`. All three were exercised. Applicant credentials are unchanged: released applicant key `ACRV-2A7B` / birthdate `2005-04-12`, print-only key `ACRV-2C8D` / `2004-11-03`; applicant login was not re-exercised for this staff-only cut.
- Starting state: applicant1 has qualifying release/referral and no saved evaluated analysis; applicant2 has print evidence only and remains blocked. Feature paths: `/staff/programs/BSIT`; `/consultation/applicants/1?program_code=BSIT&cycle_code=SYN-CYCLE-2026&tab=record`; `/consultation/applicants/2?program_code=BSIT&cycle_code=SYN-CYCLE-2026&tab=record`; Guidance `/consultation/applicants/1`.
- To restart existing demo, run `docker compose -f compose.academic-isolated.yaml up -d postgres-ui app` from the isolated `system/` directory. The guarded additive `AcademicReferralReviewDemoSeeder` command in the earlier recreation section remains the only demo recreation path; it is optional and was not run for this cut. **No reset is required or authorized.**
- Runtime installation copied the two changed PHP queries plus `RecordedEvaluationApplicability.php`, and synchronized the existing applicant page plus the three changed TABFM/Holland display source files into the isolated source. Final hashed assets were copied additively and its manifest switched; previous hashes were retained. Host build output and the pre-switch isolated manifest backup are under `system/storage/app/academic-panel-build-20261020/`; this is build/recovery output, not a new source module.
- Final generated, local `system/public/build` and isolated served manifests were observed identical: SHA-256 `8d6db69a2dc2606b0db35c897a4a8ab55edf5259d77bdabaf5c854b3e4d3f22c`. Local matching assets were already present when inspected; this task explicitly installed the isolated preview. No automatic public-runtime publication or public authenticated smoke is claimed. Review newer publications before restoring any prior manifest.
- No shared/public reset, reseed, migration, credential activation/reset, admission decision, message send or capability change. Existing protected-view audits and access notices remain the normal effects of authorized academic viewing.


## Referral issuance and preissuance academic review — source integrated, isolated smoke verified (2026-10-21)

### Task13 behavior and authority

Founder confirmed that an F2F referral records an outcome without withholding the scored results or resolving the academic work. D-080 and GF-04/05/06/08/12/13 now distinguish effective unresolved target-program review from applicant-facing issuance; the release owner’s implementation contract and delivery delta spec include `refer`. Defer, Registrar visibility, applicant own-data scope, admission clearance, private counseling notes and actual physical-evidence boundaries remain unchanged. This appendix supersedes the earlier cut’s blanket release-only gate, not its unrelated workflow.

- `RecordConsultationDecision` and `ConsultationPortalCopyEligibility` include refer in exact-current, completed-F2F after-commit portal delivery. Workers retain current actor, document, decision, encounter, retraction and idempotency checks.
- `ApplicantResultAccess` accepts an actual decision-bound refer portal release. It does not widen the legacy F2F-only fallback or treat queueing as successful delivery.
- `ProtectedViewGuard` permits the accepted applicant’s effective open/appearance-requested target-program referral before issuance, with existing fresh program/institution/year/workspace authorization and protected-view audit/notice. The independent released-result/qualifying-relationship path remains.
- Academic scores come from the authorized released document or exact current ready frozen document. Missing current evidence returns an unavailable empty profile, never active-catalog reconstruction or invented zero scores. Existing saved-analysis applicability, private-field and selected-program allowlists remain.
- Academic sheet and page use neutral assessment/review wording with a truthful applicant-issuance status. `RecordThreadService` and `CaseConversationStartQuery` align scoped discussion/readability and bounded Messages discovery. All-staff practice actor-binding filters remain independent of academic release/referral eligibility.
- No new schema, grant, route, layout, inference, historical issuance backfill, shared seed/reset or live asset publication.

### Actual isolated connected proof

This cut used the retained **release-readiness** project, not the older academic preview: Compose project `nexiam-release-readiness-20261020`, base `system/compose.yaml` plus `/tmp/nexiam-release-readiness-20261020.compose.yaml`, container `nexiam-release-readiness-20261020-app-1`, PostgreSQL `nexiam_release_readiness_20261020`, origin `http://127.0.0.1:18192`. Main `system/` is bind-mounted; private `/tmp/nexiam-release-readiness-build` is mounted read-only as public/build. Mail logs, fake AI and disabled OMR remain isolated settings; no scientific or physical-printer acceptance is claimed.

1. Actual Guidance UI **Record Decision → Refer for Academic Review → BSIT → Save Decision** created applicant3’s decision3/encounter3 and open follow-up1 with no current release. Applicant reference `AY26-00003`, current document6, frozen RAW_A82; batch remains Open.
2. Before the worker ran, actual BSIT Head and owning CAS Dean opened the existing Academic review page, saw the frozen82, truthful **Results not yet issued to applicant**, unavailable saved TABFM and shared referral context. Academic sheet returned200/application/pdf/%PDF-/20924bytes; Dean BSN request returned404. PH opened a real staff discussion with a synthetic first message. No release was created by review/sheet/discussion.
3. Actual1440px and390px review surfaces retained the tabs/layout. Mobile document width and scrollWidth were both390; frozen RAW_A82 rendered once. No missing-analysis chart or score was fabricated.
4. Applicant11’s existing verified frozen86/document9 was used for own-account delivery proof. A synthetic-only explicit print-confirmation Action produced receipt6 as the F2F prerequisite; it is not evidence that paper was printed. Ordinary `RecordConsultationDecision::handle(..., 'refer', ..., 'synthetic-referral-correction-a11', 'BSIT', ...)` created decision4/encounter4/open follow-up2 and zero portal releases before the worker.
5. Actual applicant11 login opened My Results in **Preparing your official PDF**; the PDF endpoint returned403 and no download link was rendered. The real private queue worker completed both `IssueConsultationPortalCopy` jobs. Reload showed the frozen86, official download and actual200/application/pdf/%PDF-/16709bytes, SHA-256 `df4327b276581ea458028077a732ead94c80959e4644615cac9f05eb02babee8`. Mobile download remained reachable with390/390 width.
6. Persisted state after issuance: applicant3 portal release2→decision3/encounter3 and applicant11 portal release3→decision4/encounter4, exactly one portal receipt per decision. Both follow-ups remain **open**, both portal receipts have null physical_handover_at/print_receipt_id, and both applicants have zero clearance receipts.
7. Read-only actual Messages discovery for applicant3 returned[] before its fix and the exact name/reference-only applicant row after the target-program referral alternative was applied.

### Developer access and recreation

| Actor | Login | Local synthetic credential |
|---|---|---|
| Guidance | `guidance.counselor@nexiam.test` | `password` |
| BSIT Head | `bsit.head@nexiam.test` | `password` |
| Owning CAS Dean | `cas.dean@nexiam.test` | `password` |
| Applicant11 | access key `8RX6-LEKC` | birthdate `01-01-2001` |

Feature URLs: `/consultation/applicants/3?program_code=BSIT&tab=record`, `/consultation/applicants/11?program_code=BSIT&tab=record`, `/staff/programs/BSIT`, `/staff/inquiries?group=case_threads&program_code=BSIT&cycle_code=SYN-CYCLE-2026`, own `/applicant/results`. Staff and applicant logins above were exercised; passwords/access keys were not reset. Current retained examples are **issued with unresolved referrals**, not preissuance fixtures to silently reset.

Restart only this retained private project from the repository:

```sh
docker compose -p nexiam-release-readiness-20261020 -f system/compose.yaml -f /tmp/nexiam-release-readiness-20261020.compose.yaml up -d postgres app
docker exec nexiam-release-readiness-20261020-app-1 php artisan queue:work --stop-when-empty --max-time=90 --max-jobs=80 --tries=1 --timeout=45
```

**No seed/reset command is required or authorized for the retained demo.** To recreate preissuance proof, use a newly named isolated project/database and the existing complete individual-scoring fixture recipe in `individual-score-readiness-and-release-workspace/HANDOFF.md` §Recreate; keep its database guard, fresh suffixes and synthetic-only print attestation. Prepare through the ordinary Action, confirm the explicit synthetic print prerequisite, record Refer once, inspect academic access before starting that private queue, then inspect the own applicant download afterward. Do not retract/delete current releases merely to manufacture a “before” state.

### Verification qualifications and concurrency

- Red proof: the new protected-review regression expected TierB but returned TierA before the guard change. A later applicant-consumer regression exposed `available=false` even after referral issuance; adding refer only to decision-bound portal access fixed it.
- Actual compiled verification exposed duplicate legacy catalog aliases in an initial preissuance projection. The root fix uses exact pinned document scores; the speculative catalog fallback was removed, not hidden by changing Svelte keys.
- Two-axis review found and corrected Messages discovery parity and an all-staff practice-filter regression. A dedicated binding-revocation test protects Guidance read/reply/discovery isolation.
- The initial combined run had one incidental cache-header ordering assertion; it now checks the semantic private/no-store directives rather than repinning their serialization order.
- Consolidated six-file backend acceptance: **35 passed /555 assertions**,263.37s, using the private container and forced SQLite`:memory:` test configuration. Files: `AcademicReferralWorkflowTest`, `ScopedApplicantProjectionTest`, `CaseConversationStartQueryTest`, `CaseConversationCohesionBackendTest`, `ConsultationPortalCopyLifecycleTest`, `F2fPortalCopyNoticeTest`. Frontend `case-discussion-navigation.test.ts`: **6 passed**. Explicit-path Pint and strict validation of both affected OpenSpecs passed. These bounded checks are not a full repository-suite claim.
- Normal whole-working-tree Vite compilation was blocked by another session’s new `ApplicantHome.svelte` `{@const}` placement. That source was untouched. The private proof build used committed `ApplicantLayout.svelte`/`Portal.svelte` and excluded the new Home from app page discovery; **the changed academic page and current result page were compiled from current source**. This bounded build passed in1m17s with existing unrelated warnings. It is not evidence that the concurrent whole tree builds or permission to publish it.
- The temporary private Vite config was removed after smoke; private assets/data remain. Manifest SHA-256: `f602add13f542e444d4ab113438a5f81d80081480da2834b49a9285ba2b2c462`. Recreate its isolated build using the existing private config recipe, a pre-load plugin selecting HEAD versions of the two unrelated applicant-shell files, and an app-entry transform excluding only `./Pages/Applicant/ApplicantHome.svelte` from the glob. Do not alter those other-session sources or switch shared manifests.
- Concurrent OMP session `01a158ea-4112-771c-b6ad-68a891faa408` and other active work were preserved. No staging, commit, push, migration, shared/public reset/seed, service restart or asset publication was performed by this cut. Existing old academic preview18167 is not certified as updated by this appendix.
- Future decision-outcome changes must trace `RecordConsultationDecision` → worker eligibility → `ApplicantResultAccess` → academic review/sheet → discussion and Messages discovery before completion. A dispatch-only or receipt-only test misses the user-visible download/access gates; the retained consumer regressions cover those boundaries.
- Final post-review `AcademicReferralWorkflowTest` rerun: **7 passed /75 assertions**,56.47s, including revoked Guidance practice binding and missing-current-document non-disclosure. This overlaps the earlier35-case run and must not be summed as a unique-test total. The practice fixture creates its provenance at inception and keeps institutional setup outside the practice workspace; no production provenance/configuration guard was weakened.
- Practice verification limit: attempting to open a new internal thread from inside an explicit `PracticeWorkspace::run` reached the existing `CommandIdempotency`/`PracticeRecordGuard` configuration restriction. The regression uses the existing case-entry pattern outside that creation context to verify actor-bound reads/replies/discovery. This cut does not certify or change explicit-practice-context thread creation; operational referral/discussion smoke above used the private operational fixtures.


## Founder-authorized referral correction rollout — live (2026-10-21)

### Commit and concurrent-work preservation

- Founder explicitly requested live rollout and commit after the isolated task13 proof. Implementation commit **`09ab4582`** (`fix(release): issue referred results and unlock scoped academic review`) contains32 selected code/test/contract/checkpoint paths, following the neighboring staff commit `3c9d650d`. No push performed.
- Selected shared-file hunks through a private Git index; inspected their reconstructed source and parsed12 selected PHP files. Rebuilt the staged Svelte status placement against its exact base before committing. Actual staging was used only after confirming it was empty and its tree matched the selected tree. Unrelated readiness/clinical mutex, analysis/background, Applicant Home, Kit, staff and OMR edits were not staged by this cut.
- The current published staff-login source was retained at `/tmp/nexiam-staff-main-integration-20261021/system`; its own session transcript ties the final login-modal build there to manifest `bfe79d53f47e97e32689afa01082daf9e26f75075336973f58ffd741c6e8e7b0` / `app-yGHDMjBk.js`. It is a complete source snapshot, not just build output. Cloned it into `/tmp/nexiam-referral-rollout-20261021/system` without altering that neighbor’s source.
- Initial cloned resources/config/package tar fingerprint exactly matched its producing snapshot: `1ea8a38e784d7274e8998f4d0c21dfd4c9094e7b08f1c45df7ea8400608378ea`. Applied only the academic page’s task13 heading, issuance status, caption and empty-state wording. No current-main Applicant Home/Kit/other unfinished UI was imported.

### Qualified assets and live publication

- The ordinary cloned build passed in1m9s, but Tailwind’s narrower source scan removed incumbent CSS rules. That output was **not published**. Final `vite.referral-rollout.config.ts` reads the exact previously published compiled stylesheet as CSS input while retaining the same Svelte/Laravel source build. Final build passed in **1m25s**; old stylesheet prefix/tail are preserved, with the existing Leaflet CSS also emitted. No new utility-class styling was needed by the correction.
- Normalizing generated asset/import filenames and source-root-relative dependency paths showed **only `Admission/ApplicantAdmissionSupport.svelte` changed JavaScript semantics** among all manifest modules. The existing login QR modal, scanner workers, Kit view, applicant shell and all other compiled module behavior remain the published baseline; chunk filenames changed transitively.
- Checked every manifest file/import/dynamicImport/CSS/asset reference. **549 referenced assets per destination /1,098 byte-hash checks** passed. Existing QR/viewfinder worker and WASM assets remain in place; publication deleted no older hash.
- Backups: `system/storage/app/private/referral-rollout-20261021/manifest-before-0.json` (local), `manifest-before-1.json` (public), directory0700/files0600. Both destinations were guarded against the exact prior `bfe79…` digest immediately before additive copy and atomic manifest renames.
- Current manifests at `system/public/build` and `system/storage/app/nexiam-public-build`: **`52e6b27ab9fce951d3cfab463f5875bc0fad195b7349b278a8281fcc7814e777`**. Entry **`assets/app-CUB02yU6.js`**; academic page **`assets/ApplicantAdmissionSupport-BCORRREa.js`**; CSS **`assets/app-BateV72J.css`**.
- Actual public HTTP200 bytes matched source: entry SHA256 `e6b0f5a6f87fea40cbc82d038772a7d8428a6c5088c2ee4de8904e693bf0a702`; academic page `7cfe36870217f02a78f176933d01e8040f991c6ea755844f63ad5ecf5374b016`; stylesheet `1219bfb0bf4bfaff5edac8b2c2e1910e215b3de4ab54b082131ccc45897861dd`.
- Main PHP is bind-mounted by the live services; no old source snapshot was copied over it. Graceful `queue:restart` was issued from the affected public and local default queue containers. Observed replacements running: public worker restart-count1/start `2026-10-20T20:15:30.03308255Z`; local default worker restart-count6/start `2026-10-20T20:15:30.591740186Z`. No app recreation, maintenance window, migration, reset, seed, credential/factor change or blanket service restart.

### Actual public acceptance and evidence limits

- Existing `bsit.head@nexiam.test` and owning `cas.dean@nexiam.test` logins were exercised in a dedicated browser profile, not the user’s or a neighbor’s browser. Both opened existing accepted applicant7’s BSIT review through the HTTPS origin with no current result release, saw **Assessment results / Results not yet issued to applicant**, shared referral/background and honest unavailable score/TABFM states. Their scoped academic PDF returned200/application/pdf/%PDF-; PH response19235bytes. Wrong-program BSN requests returned404.
- Actual Discussion tab showed separate Staff discussion/With applicant and the existing opener. **No live conversation/message, decision, result preparation, physical receipt, portal release, referral resolution or clearance was created for verification.** Successful mutation/worker/applicant-PDF proof remains the previously recorded isolated scenario, not a fabricated public issuance.
- Mobile viewport readback was390px with document scrollWidth390. Dedicated custom-browser screenshot/viewport handling was inconsistent during resizing; desktop rendered-page evidence and actual DOM/mobile-width checks are retained, not an assertion of exhaustive public mobile visual acceptance. No application JavaScript exception was observed after publication; deliberate actor/navigation changes produced expected aborted navigation requests.
- The neighboring published **Scan QR code** login dialog was opened and still showed Cancel scanning/Close. After normalizing asset filenames, its JavaScript is unchanged. Held Kit and new Applicant Home work remain excluded.
- Before/after selected public preservation facts matched: users43, attempts76, result-release rows4, applicant7 current releases0, follow-up2 still open/version1, current document1. Normal login/logout and protected-view audits/notices are expected side effects, not zero-write claims.
- **Existing data gap, not an authorization failure:** applicant7 has active assignment1/session2, finalized grading1 and finalized result set2 under active administration2. Its older ready document1 contains six score rows but lacks `_assessment_result_set_id`; it does not satisfy current frozen-result readiness. The page therefore does not reconstruct or expose those rows as current scored evidence. No document repinning, score alteration, forced preparation or historical release backfill was performed. Any historical reconciliation is a separately reviewed ordinary-domain action, not an asset rollback or gate bypass.
- `/up` returned200. Owned sessions were signed out and managed browser handles released after checks; no other browser or service was closed.

### Recovery

Retain all old assets. Before frontend recovery, compare both current manifests with the deployed `52e6…` digest and check for a newer peer publication; only then atomically restore the corresponding `manifest-before-*` file. Never blindly overwrite newer manifests or extract an old source snapshot. Source recovery is a reviewed reverse of this commit’s owned hunks against current source, preserving all peer changes; issuance/audit/referral history is not reverted or deleted. No database rollback is needed for this schema-free cut. The private source/build snapshot and prior manifests are evidence, not permission to publish a different feature set.

## Guidance repeat-advising option recovery — source-only boundary note

- Guidance's existing `Record Decision` form now discards saved primary/alternate pool choices absent from the current scoped available-program projection and requires an explicit current primary when the saved recommendation is stale. The focused regression is in `system/tests/frontend/advising-decision-alternates.test.ts`; its execution remains with the integration owner.
- This is a Guidance pool-edit recovery only. It does not resolve or hide an open Targeted Follow-up Case, change effective digital/paper follow-up outcome projection, convert paper to PH/Dean digital acceptance, or change the academic actor's current referral target. Existing follow-up decisions remain separate historical records.
- Paper acceptance remains unavailable pending the institutional specimen and approved signer/document/condition/outcome policy under `admission-clearance-boundary-and-workflow-cohesion/specs/admission-follow-up-paper-evidence/spec.md`. Legacy contains no matching Guidance consultation/advising view or decision controller; Registrar application and result pages are not advising precedent.
