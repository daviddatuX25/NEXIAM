# Enrollment handoff, reporting, and analytics audit

Date: 2026-10-05. Inventory only under `action-core-authority-realignment`; this is not an implementation or institutional acceptance decision. Route denominator: the 29 fixed entries in `enrollment-reports-routes.json`.

## Scope, authority, and inspected sources

The current source shows registrar readiness as a status-fact query, while actual enrollment stamps are separate writes. The owner contract for enrollment state is D-091 and capability CAP-043; report/dashboard behavior remains bounded by D-REPORT-01, GF-21/GF-22, GF-08, and the reports/dashboard disposition. The cross-domain plan is `openspec/changes/action-core-authority-realignment/ACTION-CORE-RECOVERY-PLAN.md` (inventory only). No separate enrollment-reports implementation OpenSpec was identified in the active changes. The fixed route list and IDs are in `enrollment-reports-routes.json`.

Disposition evidence: `docs/legacy-reference/02-feature-replication-catalog.md:18-23` says document generation/printing preserves behavior but rewrites trust boundaries; audit and reports/dashboards are rewrites; `docs/legacy-reference/03-legacy-to-greenfield-crosswalk.md:9-10` identifies application pipeline projections as rebuildable. The current source was inspected, but legacy screen-by-screen layout sources were not; no claim of UI parity is made.

Inspected target sources (line ranges are source ranges reviewed):

- `system/routes/web.php:177-186,336-354,360-386,401-408` (route registrations; fixed routes also independently enumerated in assigned snapshot).
- `system/app/Http/Controllers/Registrar/EnrollmentEligibilityController.php:36-60`; `system/app/Consultation/Queries/EnrollmentEligibilityQuery.php:25-150`; `system/app/Admission/Support/AttemptProgramFacts.php:59-90`.
- `system/app/Http/Controllers/Registrar/EnrollmentStampController.php:14-69`; `system/app/Admission/Actions/StampAttemptEnrolling.php:16-123`; `system/app/Admission/Actions/StampAttemptEnrolled.php:18-121`; `system/app/Admission/Actions/ReverseEnrollmentStamp.php:14-90`.
- `system/app/Http/Controllers/Reports/ReportController.php:30-459`; `system/app/Reports/Queries/ReportProjection.php:15-223`; `system/app/Reports/Queries/PassingReportDataQuery.php:11-139`; `system/app/Reports/Queries/CourseQuotaQualifiersDataQuery.php:10-90`; `system/app/Reports/Surfaces/PassingReportSurface.php:9-256`; `system/app/Reports/Surfaces/CourseQuotaQualifiersSurface.php:9-245`.
- Enrollment Action adapters outside HTTP: `system/app/Application/Capabilities/Handlers/Registrar/RegistrarEnrollmentStampEnrollingHandler.php:14-126`, `RegistrarEnrollmentStampEnrolledHandler.php:13-118`, `RegistrarEnrollmentReverseStampHandler.php:13-111` (same Actions reached from capability handlers; separate Xiam safety contract not audited here).
- Enrollment state seeders inspected: `system/app/Testing/Seeders/Stages/SeedEnrollmentStage.php:32-247`; `system/database/seeders/AdmissionSupportDemoSeeder.php:57-413` (synthetic data only; no seeder run).
- `system/app/Http/Controllers/Staff/HomeController.php:25-45`; `system/app/Staff/Queries/StaffDashboardProjection.php:15-318`; `system/app/Http/Controllers/Staff/AuditLogController.php:17-79`; `system/app/Staff/Queries/AuditLogProjection.php:8-81`.

No tests were run. Routes use authentication middleware, but several report/setup/staff routes have no route-level capability middleware in the snapshot; authorization is applied in controllers/queries. Check the final owner and scope behavior, not middleware labels alone.

## Use-case cards

### UC-ENR-001 — Find applicant status and review enrollment readiness

- **Actor/scope:** authenticated Registrar actor with `registrar.enrollment.eligibility`; case scope is the route-bound admission attempt. Search accepts a query across reference code, first/last name, or email, returns at most 50 rows; blank query returns an empty collection. Search itself does not write an audit event. Opening the card emits `registrar.eligibility_lookup` and shows identity/status plus status facts, current non-terminal selection, open follow-ups, and current enrollment stamp. Card intentionally contains no scores or counselor notes.
- **Trigger/prerequisites:** staff searches `/registrar/enrollment-eligibility`, then opens an attempt card. Capability is enforced by route middleware. Eligibility facts are accepted, finalized grading existence via exam assignment/session, current result release, and advised consultation. Every missing false fact is returned under `missing`; this is a readiness projection, not a write grant or SIS enrollment proof. `may_start_enrolling` also requires no active stamp; `may_finalize_enrolled` requires active `enrolling` and zero open follow-ups.
- **Normal/empty/denied/stale:** blank search returns no rows; unmatched query also yields an empty result set (no explicit empty-page branch proven). Card lookups are audited. The query does not visibly filter attempts by institution/cycle/Registrar office beyond route capability; per-record privacy/resource scope is not established in inspected code. A bound but foreign attempt may therefore be reachable unless another implicit boundary exists, which was not found here. Re-querying is the only visible refresh behavior.
- **State/evidence:** read-only query and audit side effect; status facts do not complete enrollment. Existing tests assert all four facts true after release + confirmed decision, missing grading/release/advice, deferred consultation is not advised, lookup audit, denied actor, and reference/name search. `TEST_PRESENT`, not a passing claim.
- **Handoffs/gaps:** readiness depends on Admission, Assessment, Release, Consultation. It does not prove hard-copy identity/form clearance, physical submission, or SIS registration. Authoritative institutional requirements/checklist evidence and explicit Registrar resource-scope contract remain unresolved in this surface. Search sensitivity/PII policy and cross-institution scope need owner confirmation.

### UC-ENR-002 — Record sheet receipt and final paper-verified enrollment

- **Actor/scope:** Registrar with `registrar.enrollment.stamp`; attempt-bound, guarded by locked admission state. The controller maps request fields into `StampAttemptEnrolling` or `StampAttemptEnrolled`; runtime validation beyond form inputs is Action-owned.
- **Prerequisites/normal:** starting `enrolling` requires accepted application, current released result, confirmed advised decision, no active enrolling/enrolled stamp, and explicit/current provisional program. The Registrar can record paper reference, reason and, when applicable, attributable acknowledgement of a pending Guidance default. Existing open Program Head follow-up does not prevent sheet receipt or `enrolling`. Command idempotency is claimed before locked transaction; duplicate stamp key returns previous stamp. State and audit `enrollment.enrolling_stamped` commit in transaction. Finalization requires active `enrolling`, zero open follow-up, final program and paper reference/hash/verifier/reason. It terminalizes the standing selection as `paper_finalized`, locks quota rows, snapshots quota variance, appends enrolled stamp and audit atomically. Paper final program may differ from provisional commitment; it is recorded as paper truth and a quota variance, not capacity mutation.
- **Alternate/error/retry:** rejected prerequisite, missing program, repeated current status, unresolved follow-up on finalization, or changed state throws `RuntimeException` and returns field errors to the page. Re-submit same idempotency key replays. There is no inspected independent physical-document or SIS callback. `paper_hash` is accepted as a string and stored; source review does not establish that server independently hashes the physical document or that submitted value corresponds to original paper. Verifier name/reference are recorded evidence supplied to Action, not independently verified facts.
- **State/evidence:** accepted → enrolling → enrolled, with append-only enrollment stamp history, selection state change and audit. Existing `AdmissionSupportWorkflowTest` asserts enrolling succeeds with open follow-up, enrolled is denied while open, succeeds after PH clearance and finalizes selection. Other assertions cover alternate paper-final program/quota variance, pending default confirmation, and D-091 boundaries. Tests are source evidence only.
- **Gaps:** no end-to-end verified paper artifact, actual dual-person verification procedure, authoritative SIS write/receipt, or reconciliation proving NEXIAM and SIS remain consistent. Enrollment is therefore not synonymous with SIS completion. Quota metrics in reports are projections, not proof of the protected reservation ledger.

### UC-ENR-003 — Reasoned reversal of active enrollment stamp

- **Actor/scope:** Registrar with `registrar.enrollment.stamp`; attempt-bound. Action claims idempotency, locks attempt, requires latest stamp to be active, appends reverse-enrolling/reverse-enrolled row with reason, versions from active stamp and audits reversal. Reversing enrolled restores linked `paper_finalized` selection to active. The latest reversal is not active, preventing immediate duplicate reversal.
- **Branches:** no active stamp fails; repeating same key relies on idempotency operation claim, but this Action does not visibly query/return an existing reversal stamp before creating it. Reversing enrolling leaves prior pre-final selection status unchanged; reversing enrolled restores only linked paper-finalized selection. Prerequisite-invalidating commands must follow ordered reversal policy in D-091; this route itself does not coordinate downstream SIS reversal or external registrar records.
- **Evidence:** `AdmissionSupportWorkflowTest:491-515` asserts enrolled reversal no longer reports enrolled and restores selection active. Action code source-reviewed. No route-specific reversal test was located in inspected tests.
- **Gap:** physical record correction and SIS/other downstream reversal acknowledgement are not evidenced. Reversal is append-only in NEXIAM, not proof external matriculation was undone.

### UC-ENR-004 — Inspect report dashboard and export a report

- **Actor/scope:** logged-in staff; report index permits either `registrar.reports.view` or `guidance.reports.view`; export uses type-specific capability: Registrar for census/program demand/geographic; Guidance or complete Test Administrator capability set for passing report; surface view permission for quota qualifiers. Cycle filter optional. Report page metrics and exported datasets are projections, not validation decisions.
- **Normal/empty/export:** index selects supplied cycle when found, else active cycle then first cycle; empty cycles yields no selected cycle. Pipeline counts are by attempt status; demographic sex counts are attempt-linked; age chart is hard-coded (420/890/120/52) and not derived from current source or selected cycle. The report card lists several report types, while source inspection of `export` implements passing-report, course-quota-qualifiers, and Registrar CSV fallback; other listed report types may have no matching export data semantics. Passing report has cutoff/program/cycle filters in its Query; quota qualifiers filter cycle/program and count accepted attempts/preferences; unknown requested cycle can produce empty results rather than an explicit error. CSV cells in custom exports are formula-sanitized. DOCX uses active template or generated default; PDF conversion failure propagates after temp cleanup. Audit event is written before data resolution/render/download, so it records an attempted download, not proof bytes reached user. Fallback Registrar CSV limits to 500 attempts.
- **Privacy/scope caveats:** report index filters report *cards* by capabilities, but `ReportProjection` computes broad attempt aggregates using only cycle ID, with no institution filter in inspected query. Export registrar CSV queries all admission attempts (optional cycle only) and includes reference/status/program/strand/GWA. Cycle id is cast, not validated or scoped. Need enforce/review institution/office/cycle scope and approved field projections. Do not represent visibility as institution-wide approved.
- **Evidence:** `ReportsHubTest` verifies authentication, Registrar access, report component/cycles/pipeline and CSV response/audit. `ReportControllerExportTest` asserts passing-report capability, required CSV columns, audit and DOCX fallback plus template validation/activation exclusivity. No current test pass claimed.
- **Gaps:** metrics have no uniform denominator/freshness/error contract. Age is fabricated/static in code, and guidance dashboard contains static trend arrays and zero turnaround; report dashboard charts cannot be treated as institution-validated measurements. Failure behavior, zero-data messaging and multi-institution leakage tests are absent from evidence reviewed. Export authorization/audit atomicity, filtered exports parity and bounded export volume need contracts.

### UC-ENR-005 — Manage legacy DOCX report template and preview

- **Actor/scope:** authenticated actor with surface authoring capability as resolved by `DocumentSurfaceRegistry`; route `/reports/templates` API. Index validates surface and lists only same-surface templates. Store validates name, supported surface, DOCX extension/size, archive macros and surface placeholders, checks storage success, creates row/file transactionally. Preview loads requested template under same surface authorization, fills sample context and returns DOCX or converted PDF. Activate locks all templates on surface and changes active status exclusively.
- **Branches:** unknown surface or unsupported format rejected; malformed/unresolved placeholders rejected; storage failure aborts; missing source file 404; PDF conversion failure propagates. `storeTemplate` writes the export audit only on report export; template API methods do not emit visible audit events in inspected controller. Activation is audited only by newer setup controller, not this legacy API route.
- **State/evidence:** template creation then inactive state; activation selects one active row on surface. Report export picks latest active template. Existing `ReportControllerExportTest` checks placeholder contract and exclusive activation; only bounded evidence.
- **Gaps:** source version/history is not immutable versioning: updates alter one model/file ID; authorship audit absent on API store/activate; no explicit stale version check. Per-surface authorization requires verification against registry contract. Preview uses sample data; it does not validate full real report output.

### UC-ENR-006 — Create, edit, activate, deactivate, delete, and preserve setup template drafts

- **Actor/scope:** authenticated staff with `DocumentSurfaceRegistry::canAuthorSurface` for surface. Index groups visible surfaces by office and returns active template/count. Surface list returns same-surface templates; create/edit provide placeholder catalog, sample context, builder defaults, and user-specific cached draft. Route-bound template/surface mismatch returns 404.
- **Normal:** create accepts validated HTML or DOCX, compiles builder schema or analyzes DOCX macros, forces newly created inactive unless explicit `is_active`, transactionally persists and audits `report_template.created`. Update validates format/mode transitions and builder/document, applies changes, optional mutually-exclusive activation, audit event; deletes prior replaced DOCX after commit transaction. Explicit activate locks templates for surface, deactivates siblings, activates selected, audits. Deactivate flips active and audits. Delete removes row/file and purges thumbnail, audits. Draft store/update persists per-user/surface cache for seven days and increments caller-supplied lock version; destroy forgets cache. Preview supports HTML builder/content or DOCX, defaults to surface blueprint when HTML empty, uses sample context and returns PDF bytes/iframe; DOCX falls back to extracted text PDF rendering when LibreOffice unavailable. Document validation returns analyzer results and source checksum.
- **Alternate/error/stale:** invalid builder diagnostics, missing/invalid DOCX, wrong placeholder catalog, invalid mode transition and surface mismatch reject. Draft retrieval falls back to a default cached key; cache miss with explicit draft yields seeded template state for edit, create draft miss is null. The `lock_version` is arithmetic only; controller does not compare expected current version, so no stale-write protection is demonstrated. Thumbnail request fingerprint mismatch returns 404; cache miss dispatches job and returns no-store 404 pending generation. Template activate is surface-exclusive by explicit sibling update; model uniqueness/DB invariant not inspected.
- **Version/activation:** `ReportTemplate` records are mutable, not immutable version history. New template rows can coexist; editing changes same row and source checksum; activation chooses active row rather than preserving old immutable revision. `ReportController` export resolves active template only. This is a lifecycle, not versioned publication evidence.
- **Tests/gaps:** only `ReportControllerExportTest` covers legacy upload/activation; no dedicated setup template route, builder, draft stale-version, activation, delete, thumbnail race/failure tests located. Need tests for private access, capability matrix, two concurrent activation, failed file write/cleanup, retry behavior, and PDF conversion failure. Current reports do not define persistent revision/diff/rollback, formal approval, or retention policy. Do not describe activation as immutable versioning.

### UC-ENR-007 — Serve or asynchronously render template thumbnail

- **Actor/scope:** authorized surface viewer; template must belong to URL surface. Thumbnail URL carries fingerprint derived from source checksum; stale requested fingerprint 404. Cached thumbnail is private; version-matched response is immutable-cache, unversioned cache is no-cache. Cache miss dispatches `RenderReportTemplateThumbnailJob` after commit and returns 404/no-store, so caller must retry.
- **Job path:** unique key includes template ID and fingerprint, one try/30-second timeout. Job exits on missing/wrong-surface template, stale source checksum, already-present image, missing surface, unsupported mode/no DOCX path. HTML builder/content and DOCX sample-context rendering generate preview bytes; source checksum rechecked before cache store; exceptions logged warning and swallowed. This is best-effort thumbnail derivation, not report generation or template activation.
- **Gaps:** no located direct test for job success, stale source suppression, queue failure, conversion timeout/failure, cache overwrite races, or retry. Job catches all errors; no durable failed state/operator reconciliation surfaced. Dependency internals for thumbnail fingerprint/private cache/media responder and queue uniqueness lock were not reviewed.

### UC-ENR-008 — Open staff home dashboard

- **Actor/scope:** logged-in user; applicant-only principal redirects to applicant schedule. Staff home receives identity/capability/scope and modules conditionally projected by capability. Registrar panel uses active-cycle admission status counts, hard-coded quota target 1800 and historical previous-inactive-cycle comparator; Guidance panel queries sessions/attendance but trend values and turnaround metric are static; Program Head panel uses first scoped program or BSN fallback, fixed quota 90, min(applicants, quota), and zero pending follow-ups. Recent activity reads own actor/id or email events.
- **Branch/evidence:** absent active cycle broadens some aggregates to all attempts; no panel if capability absent; no events => empty activity. No dashboard metric is a domain validation. No specific HomeController/dashboard test located.
- **Gaps:** fixed/stubbed metrics are not verified institutional values, not quota commitment/readiness; program selection fallback can misrepresent authority if no program scope; dashboard query appears broad by cycle and no denominator/freshness label established. Need scope tests/metric definitions and no-data/stale/error alternatives. Source makes no claim of downstream completion.

### UC-ENR-009 — Search and export audit log

- **Actor/scope:** `audit.logs.view` capability, checked by controller for view and CSV export. Index filters events by exact event type, date bounds, actor/event search, newest-first, returns max 100 rows plus all event types. Export emits `audit.logs_exported` then streams latest 1000 global events with payload JSON, no filter application in inspected code; export audit event is outside exported query if commit occurs first, timing dependent. It exposes payloads without field allowlisting in controller.
- **Branches:** unauthenticated redirected by middleware; authenticated unauthorized 403. Empty filter matches no rows/empty results; export has no empty-specific branch. Stream read/write failure behavior unverified. Export does not mirror index filters and has no pagination/retention bound beyond 1000.
- **Evidence:** `AuditLogExplorerTest` asserts guest redirect, clerk denied, Registrar admin view allowed, CSV response and export audit. Source and assertions reviewed, tests not run.
- **Gaps:** master security contract says audit query/export should be attributable and scoped; inspect whether this implementation's broad payload export meets privacy/office scope. No filter export test, data minimization contract, audit-chain integrity proof, or export failure test. Must not call this a cryptographically verified audit chain or a complete log export.

## Route-to-use-case coverage

All route IDs from the assigned snapshot occur exactly once in the JSON `route_coverage`. Route method GET|HEAD remains one route entry per protocol. Summary: R0203–R0207 readiness/stamps; R0217–R0222 report hub/API; R0418–R0432 setup templates and thumbnail; R0468 staff home; R0476–R0477 audit logs. No route is silently excluded.

## Non-HTTP entrypoints

| Entrypoint | Caller/owner | Use case | Scope limit |
|---|---|---|---|
| `RenderReportTemplateThumbnailJob` (`system/app/Jobs/Reports/RenderReportTemplateThumbnailJob.php:23-115`) | dispatched after template create/update and on thumbnail cache miss; queue worker | UC-ENR-006, UC-ENR-007 | Best-effort preview derivative only; one attempt; no durable failure state. No scheduled report/enrollment transition found in the inspected assigned sources. |
| Registrar stamp Actions (`system/app/Admission/Actions/StampAttemptEnrolling.php:23-123`, `StampAttemptEnrolled.php:25-122`, `ReverseEnrollmentStamp.php:20-90`) | Reached through HTTP adapters and capability handlers below | UC-ENR-002, UC-ENR-003 | Canonical domain seam; non-HTTP callers listed separately. |
| Capability handlers for Registrar enrollment stamps (`system/app/Application/Capabilities/Handlers/Registrar/RegistrarEnrollmentStampEnrollingHandler.php:14-126` and corresponding enrolled/reverse handlers) | Application capability adapter invoking same Actions after evaluator preflight, with `ActionExecutionIdentity` support | UC-ENR-002, UC-ENR-003 | A non-HTTP Action caller surface; separate Xiam proposal/consent/privacy gates are outside this domain audit. |
| `SeedEnrollmentStage` (`system/app/Testing/Seeders/Stages/SeedEnrollmentStage.php:32-247`) | test-stage seeder | UC-ENR-002 | Synthetic state only; not evidence of paper authentication or SIS enrollment. |
| `AdmissionSupportDemoSeeder` (`system/database/seeders/AdmissionSupportDemoSeeder.php:57-413`) | demo seeder | UC-ENR-002 | Synthetic enrollment examples including paper-final program difference; no seeder was run. |

## Cross-domain handoffs and unresolved authoritative evidence

| From | To | Trigger | Contract/source | Unresolved |
|---|---|---|---|---|
| UC-ENR-001/002 | Admissions | accepted attempt and applicant identity/status | `system/app/Admission/Support/AttemptProgramFacts.php:25-90`; D-091 and CAP-043 in `docs/greenfield-foundation/04-role-capability-and-data-scope-matrix.md:75-86` | Acceptance actor/scope and complete required-paper checklist not derivable from eligibility facts. |
| UC-ENR-001/002 | Assessment and Release | grading finalized, current release | `system/app/Consultation/Queries/EnrollmentEligibilityQuery.php:76-97`; `system/app/Admission/Actions/StampAttemptEnrolling.php:58-71` | Readiness reflects linked records only; no audit evidence that source documents physically verified. |
| UC-ENR-001/002 | Consultation/Program Head | confirmed advice; PH follow-up may remain open for enrolling, must close before enrolled | `system/app/Admission/Actions/StampAttemptEnrolling.php:16-22,113-119`; `StampAttemptEnrolled.php:64-70`; D-089–D-091 workflow `docs/greenfield-foundation/06-workflows-and-state-transitions.md:309-335` | Registrar dashboard/card not proof institutional acceptance of follow-up/physical record. |
| UC-ENR-002/003 | Program quota / selection | provisional reservation finalized or paper truth differs, reversal may restore active selection | `StampAttemptEnrolled.php:80-109`; `ReverseEnrollmentStamp.php:49-77` | Commitment/variance invariant and reconciliation across quota queries need database concurrency/evidence review. |
| UC-ENR-002/003 | SIS / external Registrar record | paper enrollment completion or reversal | D-091 boundary in `docs/greenfield-foundation/06-workflows-and-state-transitions.md:312` says NEXIAM stops at Registrar paper truth | No SIS adapter/callback, authoritative receipt, sync status, or round-trip reconciliation was found. NEXIAM `enrolled` must not be described as SIS completion. |
| UC-ENR-004/005/006 | Documents & Reporting / Storage | report data and active template selected for output | `system/app/Http/Controllers/Reports/ReportController.php:84-131,151-249`; `system/app/Http/Controllers/Setup/ReportTemplateController.php:137-224,268-372` | Cross-surface audience, protected-field policy, immutable output versioning, and retention unresolved. |
| UC-ENR-008/009 | Security/Audit operations | dashboard activity and audit-log query/export | `system/app/Staff/Queries/AuditLogProjection.php:25-79`; `AuditLogController.php:40-77` | Export field minimization, filter parity, retention, chain verification, and operator incident paths not established. |

## Activity diagrams

### Enrollment paper workflow (source-derived; physical verification not independently observed)

```mermaid
flowchart TD
  subgraph Registrar[Registrar staff]
    A([Entry: open eligibility search]) --> B[Search applicant by reference or name]
    B --> C[Open status-fact card]
    C --> D{Accepted + grading finalized + result released + advised?}
    D -- No --> E[Show missing facts; no stamp]
    D -- Yes --> F[Receive paper and submit provisional program/reference/reason]
    F --> G{Pending Guidance default acknowledged on paper?}
    G -- Yes --> H[Record attributable acknowledgement]
    G -- No --> I[Retain current selection/default]
    H --> J[Request enrolling stamp]
    I --> J
    J --> K{Action rechecks prerequisites under attempt lock}
    K -- Fail --> L[Return enrolling error]
    K -- Pass --> M[Append enrolling stamp and audit]
    M --> N[Verify signed completed paper; provide final program and evidence fields]
    N --> O{Open Program Head follow-up?}
    O -- Yes --> P[Return enrolled error; wait for assigned PH terminal resolution]
    O -- No --> Q[Request enrolled stamp]
    Q --> R{Action locks and rechecks current enrolling state}
    R -- Fail --> S[Return finalization error]
    R -- Pass --> T[Finalize selection, snapshot quota variance, append stamp and audit]
    T --> U([Exit: NEXIAM enrolled state; SIS completion not established])
    M --> V[Reasoned reversal if correction required]
    T --> V
    V --> W{Active stamp?}
    W -- No --> X[Return reversal error]
    W -- Yes --> Y[Append reversal and audit; restore linked paper-final selection if needed]
    Y --> Z([Exit: corrected NEXIAM state; external reversal not established])
  end
  subgraph System[ NEXIAM system ]
    C -. read + lookup audit .-> D
    K -. transaction + idempotency + audit .-> M
    R -. transaction + quota lock + audit .-> T
    Y -. transaction and audit .-> Z
  end
```

### Reporting/export workflow (source-derived; output delivery not proven)

```mermaid
flowchart TD
  subgraph Staff[Registrar or Guidance staff]
    A([Entry: open reports]) --> B{Can view reports?}
    B -- No --> C([Exit: 403])
    B -- Yes --> D[Choose cycle and report/export type]
    D --> E{Type-specific export capability?}
    E -- No --> F([Exit: 403])
    E -- Yes --> G[Choose CSV, DOCX, or PDF where supported]
    G --> H{Valid format/type?}
    H -- No --> I([Exit: 404/422])
    H -- Yes --> J[Request export]
  end
  subgraph System[ NEXIAM report projection and renderer ]
    J --> K[Record export attempt audit]
    K --> L[Resolve filtered report data]
    L --> M{Data empty?}
    M -- Yes --> N[Render header/summary with no rows when supported]
    M -- No --> O[Render rows]
    N --> P{Requested format supported and renderer available?}
    O --> P
    P -- No --> Q([Exit: conversion/render/format error])
    P -- Yes --> R[Stream generated bytes]
    R --> S([Exit: download response; client receipt unverified])
  end
```

## Manual disposition

- **Explain with caveat:** status-fact eligibility, NEXIAM enrolling/enrolled/reversal transitions, template authoring/activation/thumbnail request mechanics, audit explorer filters and bounded export.
- **Research-only / not validation claims:** report and staff dashboard aggregate numbers, quota/census measures, age/trend/turnaround metrics, and report availability for types shown but not implemented by inspected export branch.
- **Blocked from authoritative completion claim:** SIS synchronization/completion, physical document validity/authenticity, consistent authoritative applicant/quota scope across report surfaces, institutional demographic metric definitions, and approved audit-export field/retention policy.

Finite source review plus test-source inspection covers assigned routes only; no runtime evidence was supplied (`runtime_evidence` remains empty), no tests were executed, and undiscovered callers/dependencies are not excluded. This slice maps 29 assigned route entries from the captured runtime route snapshot; it is not a 536-use-case certification, a claim that every system branch/caller was reviewed, or runtime validation. The captured 536-route denominator includes other domains/framework/devtools and does not turn this assigned register into whole-system coverage.
