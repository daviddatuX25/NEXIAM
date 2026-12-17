# Admissions use-case register

## 1. Scope, contracts, and inspected sources

This is a source-traceable inventory for the 28 admissions routes assigned from the captured runtime route denominator, not a 28-use-case claim, parity pass, or proof that every admission behavior or input branch has been found. Route mapping completeness means only that every assigned route has a register row. The captured local runtime route set does not include static public files or conditional production-only routes. Inventory authority: `openspec/changes/action-core-authority-realignment/`; it authorizes inventory/handoffs only. The applicable runtime contract hierarchy remains master reference, GF contracts, and each owning domain OpenSpec. Admissions work reviewed here is not an implementation authorization.

Relevant decisions/contracts: `docs/project-context.md:171-177` (D-085 access key + birthdate; D-086 dynamic intake grade fields and full active privacy policy consent), `docs/legacy-reference/02-feature-replication-catalog.md:7-9` (rewrite disposition), `docs/legacy-reference/03-legacy-to-greenfield-crosswalk.md:9-11`, `docs/legacy-reference/08-e2-connected-slice-trace.md:79-91,308-317`, and `docs/legacy-reference/10-admission-attempt-detail-trace.md:1-14`. These crosswalks are evidence and do not override target code/contracts. The public intake page renders one currently available cycle/window/policy, while the submit action rechecks these conditions under locks; stale submission is therefore a deliberate rejected branch, not implied eligibility.

Inspected target sources (paths include inspected line ranges):

- `openspec/changes/action-core-authority-realignment/proposal.md:1-21`; assigned denominator `openspec/changes/action-core-authority-realignment/use-case-audit/admissions-routes.json:1-413`.
- `system/app/Http/Controllers/Admission/ApplicantApplyController.php:19-97`; `system/app/Admission/Queries/CurrentIntakeQuery.php:10-46`; `system/app/Admission/Actions/SubmitAdmissionAttempt.php:28-249,251-278`.
- `system/app/Http/Controllers/Admission/AdmissionReviewController.php:26-175`; `system/app/Http/Controllers/Admission/AdmissionActionController.php:28-206`; `system/app/Admission/Queries/ListAdmissionAttemptsQuery.php:1-110`; `system/app/Admission/Queries/ShowAdmissionAttemptQuery.php` (path inspected; full method range not retained in this register).
- `system/app/Http/Controllers/Applicant/ApplicantPortalController.php:26-391`; `system/app/Admission/Actions/AuthenticateApplicantWithAccessKey.php:15-101`; `system/app/Admission/Actions/ReissueApplicantAccessKey.php:13-76`; `system/app/Admission/Support/ApplicantQrCode.php:9-74`; `system/app/Admission/Support/ApplicantScope.php` (scope helper; method range not retained).
- `system/app/Http/Controllers/Applicant/ApplicantQrController.php:16-129`; `system/app/Http/Controllers/Staff/ApplicantQrController.php:17-95`.
- Relevant actions and evaluators inspected by targeted source search: `AcceptAdmissionAttempt`, `AcceptAdmissionAttempts`, `RequestApplicationCorrection`, `CorrectAdmissionAttempt`, `ResubmitApplicationCorrection`, `AmendPendingAdmissionAttempt`, `DismissAdmissionAttempt`, `ReconsiderAdmissionAttempt`, `ReopenAdmissionAttempt`, `ArchiveAdmissionAttempt`, `AuthorizeAcceptedAdmissionAmendment`, `IssueApplicantAccessChallenge`, and `AcceptAdmissionAttemptEvaluator` / `RequestApplicationCorrectionEvaluator` / `DismissAdmissionAttemptEvaluator`. See citations per card below; not all unquoted helper internals and downstream dependencies were reviewed.
- Tests read as source, not run: `system/tests/Feature/Admission/AdmissionFlowTest.php:32-38,40-60,160-171,190-204`; `AdmissionDetailTest.php:8-58,65-97,104-145`; `AdmissionListTest.php:7-14,16-45,47-92,95-112`; `AdmissionRouteBindingTest.php:8-27`; `ApplicantAccessTest.php:12-114,166-217`; `CorrectionAndKeyLifecycleTest.php:17-49,57-118,125-160`; `BulkAdmissionActionsTest.php:21-91`; `AdmissionSupportWorkflowTest.php` (selected applicant/cross-domain assertions located via search; full test bodies not read).
- Legacy trace sources: `legacy_codebase/application/app/Http/Controllers/ApplicationController.php`, `legacy_codebase/application/app/Services/ApplicationPipelineService.php`, `legacy_codebase/application/app/Models/Application.php`, `legacy_codebase/application/app/Models/Applicant.php`, `legacy_codebase/application/resources/js/Pages/Applications/` as cataloged in `docs/legacy-reference/01-runtime-inventory.md:66-68`; `docs/legacy-reference/10-admission-attempt-detail-trace.md:5-14`. Legacy controller/page bodies were not all reopened during this audit; exact behavioral parity beyond the cited trace remains unverified.

## 2. Use-case cards

### UC-ADM-001 — Find and render an open public intake

- **Routes:** public intake form `R0037`; the public institutional landing `R0001` has a separate presentation use case, UC-ADM-007. `apply.form` renders the applicant-facing intake page with `empty` vs `ready`, current institution, cycle/window dates, programs, grade fields, and active policy text/revision.
- **Actor / scope:** unauthenticated public visitor; public catalog and current institution context only. No staff capability gate.
- **Prerequisites/branches:** current active cycle dates include today; a published application window includes now; active privacy policy exists. Missing cycle/window/policy produces no current intake (`empty` page); a display can become stale after rendering, so submit does an independent locked recheck. No selection or eligibility decision is implied by catalog visibility.
- **Evidence:** `system/app/Http/Controllers/Admission/ApplicantApplyController.php:26-60`; `system/app/Admission/Queries/CurrentIntakeQuery.php:15-45`; legacy baseline for disposition `docs/legacy-reference/02-feature-replication-catalog.md:7`.
- **State / authority:** read-only Query/page adapter; no admission mutation, audit, or notification.
- **Gaps:** `IntakeCatalogQuery` and full intake page-state UI dependencies were not inspected here. Current window/policy selection and institutional operating assumptions need owning-contract review before presenting broader eligibility rules. Homepage season copy is not the intake availability predicate.

### UC-ADM-002 — Submit intake and view one-time confirmation

- **Routes:** `R0038`, `R0039`.
- **Actor / scope:** public applicant, submitting an intake dossier for the current institution/cycle/window. Submission request validates intake fields; full validation rule list was not re-opened here. Consent acceptance plus exact active policy ID/revision is rechecked at commit.
- **Normal:** server locks and freshly validates institution, active cycle/date window, published application-window bounds, and current active policy revision; builds/reuses normalized identity; rejects an existing identity+cycle attempt; creates pending `AdmissionAttempt`, dynamic grade-value snapshots, audit event, hashed access challenge and app notification intent; returns the plaintext key only via confirmation flash/session. Confirmation pulls key once, leaving it absent on refresh. Challenge is issued after successful submit; acceptance remains separate.
- **Alternate/denied:** cycle/window closed, unpublished, stale policy, or changed institution fails validation with reload/retry path; duplicate same-cycle identity returns form error. A different cycle is a distinct attempt per crosswalk/identity contract, not a duplicate. Do not infer academic eligibility from grades/preferences. Notification intent creation does not prove delivery.
- **Final owner / transaction:** `SubmitAdmissionAttempt` encloses write, audit, challenge, and intent creation in a DB transaction; dispatch enqueue is after commit. The unique delivery behavior and transport completion are outside this route evidence. Key hash stored; no credential value is documented here.
- **Evidence:** `ApplicantApplyController.php:62-97`; `SubmitAdmissionAttempt.php:41-107,109-181,183-248,254-277`; `CurrentIntakeQuery.php:15-45`; `ApplicantAccessTest.php:71-114`; `AdmissionFlowTest.php:190-204`; `AdmissionFlowTest.php:32-38` duplicate behavior.
- **Gaps:** `SubmitAdmissionRequest`, `AdmissionIntakeData`, `NormalizedIdentityKey`, `ReferenceCodeGenerator`, `IssueApplicantAccessChallenge`, delivery policy/transport, and DB constraints were not completely inspected. Applicant email/backup delivery outcome is not proven. The form UI has not been browser observed.

### UC-ADM-003 — Registrar reviews, filters, and opens an application

- **Routes:** `R0005`, `R0009`.
- **Actor / capability / scope:** authenticated principal with `registrar.applications.view`; list Query and detail Query provide registrar-facing application data. Route middleware is a gate, and controller rechecks capability; do not translate capability to a job title or invent narrower record scope.
- **Normal / empty / denied:** list returns paginated filtered data by status/search/cycle and capability projections; unfiltered zero count is `empty`, filtered count renders `ready`. Denied index is a denied/empty non-disclosing projection; detail aborts 403. Detail displays attempt, current intake catalog fields and allowed capability flags. Stale mutations are transition-specific and described in UC-ADM-004.
- **Final owner:** read-only Queries (`ListAdmissionAttemptsQuery`, `ShowAdmissionAttemptQuery`); no state change.
- **Evidence:** `AdmissionReviewController.php:28-112`; `ListAdmissionAttemptsQuery.php:1-110`; `AdmissionListTest.php:7-14,16-45,47-92,95-112`; `AdmissionDetailTest.php:8-30,152-158`.
- **Gaps:** Query's full scope predicates, filters, pagination behavior, and page UI details beyond tests were not all retained in the current source excerpt. Import action is only projected as a capability; import endpoints are outside this assigned route set.

### UC-ADM-004 — Registrar advances, corrects, reconsiders, reopens, archives, or reissues access

- **Routes:** bulk accept/correction `R0006`, `R0008`; all nine individual transition routes `R0010`–`R0018`.
- **Actor / capability / scope:** authenticated actor; capabilities from fixed route records: accept for accept/amend/reconsider/reopen; correct for correction, reissue key; dismiss for dismiss/archive; bulk endpoints use corresponding accept/correct capability. No role-based inference. Attempt resource is explicit route model binding.
- **Normal branches:**
  - Acceptance: pending or needs-correction with matching expected version; transaction/locking, evaluator and audit; status accepted. Acceptance path can auto-assign through Scheduling and creates notification intent, then queues after commit. Scheduling assignment is a separate handoff, not an exam publication or eligibility finding.
  - Request correction: pending only, reason required, moves to `needs_correction`, records notes/audit. Applicant can later resubmit (UC-ADM-005).
  - Registrar correct: pending/needs-correction only; correction from needs-correction returns to pending. Accepted change uses separate authorized amendment with required reason, keeps accepted, and explicit notice says no retake.
  - Dismiss: pending only with reason; archive is a non-destructive archived state; reopen is for dismissed/archived and returns pending without deleting identity/history.
  - Reconsider: accepted only, reason required, returns pending and preserves history/assignment references while Scheduling reconciles; this differs from typo/amendment correction.
  - Bulk accept/correction: iterates items with version expectations; bulk accept collects per-item RuntimeExceptions/skips. Correction bulk requires reason but failures are not caught per item by this adapter, so don't assume identical partial success semantics.
  - Key reissue: not archived; expected-version check, consumes existing unconsumed challenges, creates a new hashed challenge, increments attempt version, audits; plaintext reissue key is flashed for one detail render only. Existing keys/challenges become unusable where consumed.
- **Denied/error/stale:** capability denial via route middleware and explicit controller gate; transition invalid state, blank required reason, or stale expected version rejected. UI can refresh/retry using current version; no silent overwrite. Reissue explicitly disallows archived attempt. Idempotent/replay semantics are not established for these HTTP operations; don't claim retries safe.
- **Transaction / final owner:** individual Actions own state transitions and audit. `AcceptAdmissionAttempt` coordinates with scheduling mutex and calls auto-assign after acceptance; notification is after-commit queued. Reconsider action directly invokes reconciliation inside Scheduling coordination and dispatches a reconsider event (exact listeners unverified). No generic state-machine authority implied.
- **Evidence:** `AdmissionActionController.php:35-205`; `AdmissionReviewController.php:114-174`; `AcceptAdmissionAttempt.php:20-120`; `AcceptAdmissionAttempts.php:20-157`; `ReconsiderAdmissionAttempt.php:14-98`; `ReopenAdmissionAttempt.php:11-52`; `ArchiveAdmissionAttempt.php:11-43`; `ReissueApplicantAccessKey.php:13-75`; `CorrectAdmissionAttempt.php:43-123`; `AuthorizeAcceptedAdmissionAmendment.php:14-212`; `RequestApplicationCorrection.php:21-105`; evaluators `AcceptAdmissionAttemptEvaluator.php:9-56`, `RequestApplicationCorrectionEvaluator.php:8-41`, `DismissAdmissionAttemptEvaluator.php:8-41`; tests `AdmissionDetailTest.php:33-145`, `BulkAdmissionActionsTest.php:21-91`, `AdmissionFlowTest.php:40-60,160-171`, `CorrectionAndKeyLifecycleTest.php:17-49`.
- **Gaps:** did not inspect all complete bodies of transition Actions/evaluators, all authorization decision scope, event listener registration, scheduler/queue execution, after-commit notification outcomes, concurrency at database level, or UI actions. Controller catches runtime errors and returns them in session; precise error text is not a stable external contract. Legacy full UI journey was not reopened.

### UC-ADM-005 — Applicant authenticates and reads/corrects own application

- **Routes:** support landing `R0019`; own application `R0020`; correction form/write `R0021`, `R0022`; login form/post `R0025`, `R0026`; portal `R0027`; own QR `R0033`; obsolete setup alias `R0036`.
- **Actor / scope:** public visitor on login; after login an applicant User whose attempt must belong to their linked ApplicantIdentity. Portal and application projections must not expose other identities' attempts. `R0036` is a deprecated D-085 setup path redirecting to applicant login; no password setup should be inferred.
- **Authentication:** access key + birthdate, shape validation, hashed challenge lookup with expiry and unconsumed requirement, birthdate constant-time match, applicant account/user existence, sync applicant capability grants, audit. Key remains reusable until Registrar reissue. Controller applies per-IP attempt ceiling and per-key failed-attempt lockout, and hides key in returned old input. Lockout is temporary and retriable after rate window. Generic invalid key/birthdate text avoids distinguishing which value was wrong. Auth/session regeneration occurs on success.
- **Own projections/correction:** portal returns `empty` when projection absent; application detail first enforces applicant own-scope, then returns current attempt status, identity, preferences, grade values, and correction link only while needing correction. Correction form is own-scope and supports pending quiet amendment and needs-correction resubmission; accepted/other statuses redirect with explanation and edits are frozen. Pending amendment keeps status pending. Correction resubmission validates expected version and returns to pending; stale/state changes return error. Applicant QR locator is generated from the applicant-owned attempt; support page is a distinct support projection.
- **Security/state caution:** access-key auth challenge is not same as QR locator. QR is deterministic signed attempt locator, contains no applicant attributes/permissions and grants no capability; it does not expire per helper comment. Route `applicant.qr` still has capability middleware, but exact applicant grant synchronization was not inspected. Don't interpret locator possession as identity or authorize QR destination.
- **Evidence:** `ApplicantPortalController.php:44-146,148-269,271-364`; `AuthenticateApplicantWithAccessKey.php:15-100`; `ApplicantQrController.php:16-129`; `ApplicantQrCode.php:9-74`; `ReissueApplicantAccessKey.php:26-74`; tests `ApplicantAccessTest.php:12-114,166-217`; `CorrectionAndKeyLifecycleTest.php:57-160`; `AdmissionSupportWorkflowTest.php` selected test bodies were found via search, not fully read.
- **Gaps:** `ApplicantPortalProjection`, `ApplicantScope`, `ApplicantCapabilityGrants`, request validation, RateLimiter backing/store behavior, full correction Action internals, support thread authorization/content, and page components were not completely read. Different portal cards including exam schedule and later program-selection projections hand off to Examination/Consultation and are outside route detail here. No credential values included.

### UC-ADM-006 — Staff resolves an applicant QR/reference into scoped destinations

- **Routes:** `R0511`, `R0512`.
- **Actor / capability / scope:** authenticated staff actor with `applicant.qr.resolve`; `ApplicantActionMenuQuery` supplies actor-specific destinations. Do not infer a staff role or assume an available destination from QR possession.
- **Normal / alternates:** scan page renders `ready`/`denied`. Resolve verifies signed QR locator; if invalid, attempts manual reference code or numeric ID lookup. Unknown locator returns `invalid` with 422 JSON or ready page feedback. Resolved attempt returns only id/reference and allowed destinations. JSON modal resolution keeps current page; standalone page render marks `no_destination` when actor has no destination under current duty/scope.
- **Final owner:** QR helper verifies integrity, `ApplicantActionMenuQuery` determines destinations. No mutation or audit is performed by these handlers.
- **Evidence:** `Staff/ApplicantQrController.php:17-95`; `ApplicantQrCode.php:19-56`; route snapshot `admissions-routes.json:382-411`.
- **Gaps:** `ApplicantActionMenuQuery` complete capability/scope matrix and each destination's target route behavior were not inspected. No physical QR capture/decoder observation. Manual fallback accepts numeric attempt ID and reference code; destination query remains the authorization boundary.

### UC-ADM-007 — Browse institutional information and enter an admission service

- **Route/actor:** `R0001`, public GET `/`, unauthenticated visitor or existing principal. The route injects `PublicHomeProjection` and renders `Home`; this is information discovery, not application submission or an eligibility decision.
- **Normal:** Query supplies configured institution, hero, stories, announcements, preview metadata, active-season labels, and active program code/name records. If no active catalog programs exist, configured programs are returned with `isSimulated=true`; a missing active cycle returns `activeSeason=null`. The page presents program cards and links to `/apply`, `/applicant/login`, and `/login`.
- **Alternates/empty:** no season shows an upcoming-window message; no programs shows an information-preparation message; no stories shows a preparation message. Preview mode displays simulated-copy/media notices. Every program CTA goes to `/apply` without passing a program selection, so browsing a card does not persist a preference. No domain write, notification, or audit is performed by the root handler.
- **State/owner:** read-only `PublicHomeProjection::toArray`, with presentation state in `Home`, `ProgramExplorer`, and `AdmissionsGateway`. Intake availability is independently owned by `CurrentIntakeQuery` and rechecked by `SubmitAdmissionAttempt`; an active-season homepage badge does not prove the published window is currently open.
- **Evidence:** parent inspected complete `system/app/PublicSite/Queries/PublicHomeProjection.php:13-51`, `system/resources/js/Pages/Home.svelte:1-321`, `system/resources/js/Components/public/ProgramExplorer.svelte:1-63`, `AdmissionsGateway.svelte:1-72`, `system/config/public-site.php:4-19`, and `system/routes/web.php:115-117`. `system/tests/Feature/FoundationHealthTest.php:3-34` contains assertions for configured simulated fallback with no season and active catalog/season payload; tests were not run. Owning `openspec/changes/institutional-public-experience/HANDOFF.md:5-38,60-77` records historical software evidence and pending founder approval of institutional copy/media.
- **Gaps/disposition:** explain with caveat. Live public browsing is recorded separately by the parent runtime log. Configured stock media and copy are not institutional approval evidence. Program query has no explicit institution predicate in this class; single-context deployment assumptions and media/reduced-motion dependencies were not independently revalidated. Per-program `isSimulated` is supplied, but the inspected card uses the global preview flag for its disclaimer.

## 3. Assigned route coverage

Every assigned route ID occurs once below. Route-source data: `openspec/changes/action-core-authority-realignment/use-case-audit/admissions-routes.json:6-411`.

| Route | Endpoint | UC | Classification / rationale |
|---|---|---|---|
| R0001 | `GET /` home | ADM-007 | source_reviewed; parent inspected public projection, page, program/gateway alternatives, and exact homepage test assertions |
| R0005 | `GET admissions` | ADM-003 | source_reviewed; registrar review list |
| R0006 | `POST admissions/bulk-accept` | ADM-004 | source_reviewed; bulk acceptance adapter |
| R0008 | `POST admissions/bulk-request-correction` | ADM-004 | source_reviewed; bulk correction request adapter |
| R0009 | `GET admissions/{attempt}` | ADM-003 | source_reviewed; registrar detail |
| R0010 | `POST admissions/{attempt}/accept` | ADM-004 | source_reviewed; acceptance transition |
| R0011 | `POST admissions/{attempt}/archive` | ADM-004 | source_reviewed; archive transition |
| R0012 | `POST admissions/{attempt}/authorize-amendment` | ADM-004 | source_reviewed; accepted amendment |
| R0013 | `POST admissions/{attempt}/correct` | ADM-004 | source_reviewed; registrar correction |
| R0014 | `POST admissions/{attempt}/dismiss` | ADM-004 | source_reviewed; dismissal |
| R0015 | `POST admissions/{attempt}/reconsider` | ADM-004 | source_reviewed; acceptance reconsideration |
| R0016 | `POST admissions/{attempt}/reissue-access-key` | ADM-004 | source_reviewed; assisted key lifecycle |
| R0017 | `POST admissions/{attempt}/reopen` | ADM-004 | source_reviewed; reopen dismissed/archived |
| R0018 | `POST admissions/{attempt}/request-correction` | ADM-004 | source_reviewed; correction request |
| R0019 | `GET applicant/admission-support` | ADM-005 | source_reviewed; authenticated applicant support projection |
| R0020 | `GET applicant/applications/{attempt}` | ADM-005 | source_reviewed; applicant own attempt detail |
| R0021 | `GET applicant/applications/{attempt}/correct` | ADM-005 | source_reviewed; own-scope correction form |
| R0022 | `POST applicant/applications/{attempt}/correct` | ADM-005 | source_reviewed; own-scope pending amendment/correction resubmission |
| R0025 | `GET applicant/login` | ADM-005 | source_reviewed; access key login form |
| R0026 | `POST applicant/login` | ADM-005 | source_reviewed; throttled key+birthdate authentication |
| R0027 | `GET applicant/portal` | ADM-005 | source_reviewed; own-data projection |
| R0033 | `GET applicant/qr` | ADM-005 | source_reviewed; own attempt QR pass |
| R0036 | `GET applicant/setup` | ADM-005 | source_reviewed; deprecated setup alias redirects to login per D-085 |
| R0037 | `GET apply` | ADM-001 | source_reviewed; public intake form and current intake query |
| R0038 | `POST apply` | ADM-002 | source_reviewed; locked validation and submit command |
| R0039 | `GET apply/confirmation` | ADM-002 | source_reviewed; one-time session key pull |
| R0511 | `GET staff/scan` | ADM-006 | source_reviewed; capability-gated scan page |
| R0512 | `POST staff/scan/resolve` | ADM-006 | source_reviewed; signed QR/manual resolver + scoped destinations |

## 4. Non-HTTP entrypoints and scheduled operations

| Entrypoint | Evidence | Related UC | Evidence status / limit |
|---|---|---|---|
| Acceptance-triggered Scheduling auto-assignment | `system/app/Admission/Actions/AcceptAdmissionAttempt.php:14-16,34-120` | ADM-004 | source_reviewed: called after acceptance; exact scheduling assignment policy not audited here, failure is logged and does not roll back acceptance |
| Acceptance notification intent and after-commit queue | `system/app/Admission/Actions/AcceptAdmissionAttempt.php:20-120`; bulk counterpart `AcceptAdmissionAttempts.php:20-157` | ADM-004 | source evidence only; provider delivery and worker retries unverified |
| Reconsideration Scheduling reconciliation | `system/app/Admission/Actions/ReconsiderAdmissionAttempt.php:14-98`; `system/app/Admission/Events/AdmissionAttemptReconsidered.php:14-26`; `system/app/Scheduling/Actions/ReconcileReconsideredAttempt.php:15-137` | ADM-004 | source_reviewed action invocation; event listeners and downstream complete semantics not inspected |
| Submission applicant/registrar notification intents | `system/app/Admission/Actions/SubmitAdmissionAttempt.php:193-246` | ADM-002 | source_reviewed intent creation after DB transaction; actual delivery unverified |
| Historical pending-season expiration | `legacy_codebase/application/app/Console/Commands/ExpireSeasonApplications.php` (indexed in `docs/legacy-reference/07-snapshot-manifest.md:34-39`) | ADM-004 | legacy-only evidence; no matching target command/schedule was established; target seasonal expiration remains unverified, not an assumed route transition |

No current target scheduled admission status-transition command was identified in the targeted system search. This is not proof that none exists; scheduler/bootstrap declaration search was not exhaustive.

## 5. Cross-domain handoffs and unresolved contracts

| From | To | Condition / handoff | Contract/evidence | Gap |
|---|---|---|---|---|
| ADM-004 | examination/scheduling | Acceptance invokes eligible-attempt auto-assignment under scheduling coordination; assignment is not publication. | `system/app/Admission/Actions/AcceptAdmissionAttempt.php:34-120`; `docs/legacy-reference/08-e2-connected-slice-trace.md:79-91` | AutoAssign action and current eligibility rules not fully reviewed; no exam delivery or physical evidence claim. |
| ADM-004 | scheduling | Reconsideration returns accepted attempt to pending and invokes scheduling reconciliation without cascade deletion. | `system/app/Admission/Actions/ReconsiderAdmissionAttempt.php:14-98`; `system/app/Admission/Events/AdmissionAttemptReconsidered.php:14-26` | Listener registration/transaction timing and final link states unverified. |
| ADM-002 / ADM-004 | communications/notifications | Submission, acceptance and correction transitions construct notification intents; successful enqueue/delivery must not be conflated with commit. | `SubmitAdmissionAttempt.php:193-246`; `AcceptAdmissionAttempt.php:20-120`; `RequestApplicationCorrection.php:21-105` | Policies, delivery jobs, channel outcomes, retries and recipient configuration not comprehensively inspected. |
| ADM-005 | examination | Applicant portal may show current schedule/exam progress under own identity; links into scheduling are projections, not admission acceptance authority. | `ApplicantPortalController.php:132-195`; legacy status pipeline catalog `docs/legacy-reference/03-legacy-to-greenfield-crosswalk.md:10-11` | `ApplicantPortalProjection` and examination projection query not inspected. |
| ADM-005 | consultation/enrollment | Support and future portal stages may reference advising/program selection/enrollment flows. | `ApplicantQrController.php:52-109`; cross-domain tests indexed in `AdmissionSupportWorkflowTest.php` | Those domain actions are separate contracts and not part of these admissions cards; no selection/enrollment rule asserted. |

## 6. Activity diagrams

The diagrams model source-derived branches only. They do not assert successful provider delivery or physical QR operation.

### Public application to Registrar review and applicant follow-through

```mermaid
flowchart TB
  subgraph PublicApplicant[Public applicant]
    P0((Entry: open apply)) --> P1[Review current intake and privacy notice]
    P1 --> P2{Cycle, window, active policy available?}
    P2 -->|No| Pempty[Empty intake; stop]
    P2 -->|Yes| P3[Complete intake and consent]
    P3 --> P4[Submit]
    P5[Receive confirmation; copy one-time key]
    P6[Sign in with key and birthdate]
    P7[View own application]
  end
  subgraph AdmissionsSystem[Admissions system]
    S1[Fresh locked cycle/window/policy checks]
    S2{Still open and policy revision matches?}
    S3[Find/create identity; check identity + cycle duplicate]
    S4{Duplicate attempt?}
    S5[Create pending attempt, grade snapshots, audit, challenge and notification intents]
    S6[Commit, enqueue after-commit intents]
    S7[Pull key from confirmation session once]
    S8{Key challenge live and birthdate matches?}
    S9[Authenticate; regenerate session]
    Sbad[Validation/conflict response; correct/reload and retry]
  end
  subgraph Registrar[Registrar actor with route capability]
    R1[Review filtered application queue]
    R2{Accept or request correction?}
    R3[Accept with expected version]
    R4[Request correction with reason]
  end
  P4 --> S1 --> S2
  S2 -->|Closed/stale policy| Sbad --> P3
  S2 -->|Current| S3 --> S4
  S4 -->|Yes| Sbad
  S4 -->|No| S5 --> S6 --> P5 --> S7 --> P6 --> S8
  S8 -->|No, including lockout/throttle| Sbad
  S8 -->|Yes| S9 --> P7 --> R1 --> R2
  R2 -->|Accept| R3 --> P7
  R2 -->|Needs correction| R4 --> P7
```

### Applicant correction and credential recovery

```mermaid
flowchart TB
  subgraph Applicant[Applicant]
    A0((Entry: applicant login)) --> A1[Enter access key and birthdate]
    A2[Open own application]
    A3[Open correction form]
    A4[Submit pending amendment or requested correction]
    A5[Use reissued key on next login]
  end
  subgraph PortalSystem[Portal / authentication]
    S0{Key shape valid and not throttled/locked?}
    S1{Unconsumed, unexpired challenge + matching birthdate?}
    S2[Authenticate and scope User to ApplicantIdentity]
    S3{Attempt belongs to this applicant?}
    S4{Status pending or needs correction?}
    S5[Pending amendment leaves status pending]
    S6[Requested correction resubmits to pending]
    S7[Stale version or invalid status: reject; refresh or stop]
  end
  subgraph Registrar[Registrar with correction capability]
    R1[Issue correction request with reason]
    R2[Reissue access key; old challenges consumed; new hash committed]
  end
  A0 --> A1 --> S0
  S0 -->|No: generic error / lockout| A1
  S0 -->|Yes| S1
  S1 -->|No| A1
  S1 -->|Yes| S2 --> A2 --> S3
  S3 -->|No: 403| S7
  S3 -->|Yes| A3 --> S4
  S4 -->|Accepted or other state| S7
  S4 -->|Pending| A4 --> S5 --> A2
  S4 -->|Needs correction| A4 --> S6 --> A2
  R1 --> A3
  R2 --> A5 --> A0
```

## 7. Manual disposition

**Explain with caveat** for institutional browsing, public intake, registrar lifecycle, applicant access and QR resolution, limited to described target-source branches. Tests were inspected, not executed. Parent runtime entry-page observations are recorded separately and do not exercise mutations. Notification delivery, physical QR decoding, complete legacy parity, complete UI states, full scheduler listener paths, and all authorization/query dependencies remain unverified. Historical seasonal expiry and simulated institutional copy/media are not verified operational behavior.
