# Design: Shared Document Preview and Consumer Recovery

## 1. Authority and scope

This change is the prospective owner for the bounded ordinary-document recovery cuts 1A, 1B, and 1C. The cause of the reported Stage 3 failure is **UNVERIFIED** until a fresh isolated run captures the failing request, response/job, current source identity, and browser paint state. Historical thumbnails, successful conversions, mocked requests, and queued/ready labels are not causal evidence.

The notice-document authoring/delivery work called 2A/2B remains solely under `notice-template-studio-document-bridge`. Its ordinary-editor exclusions in design §§11.11–11.12 remain binding here: this change does not authorize notice UI, notice-owned document persistence, attachment selection, publication, delivery, or notification behavior. E2-S33 remains notice-only. Do not use this ordinary recovery change to close notice acceptance.

This plan does not add document/report types, report providers, score fields, compiler formats, activation behavior, result release, physical handover, sends, or notification lifecycle. It introduces no new generic rendering/retry framework. Code remains in `system/` only.

### Independent 1C execution disposition

The user explicitly selected continuation of the independent operational-report PDF consumer slice while the canonical 1B gate remains blocked. This authorizes only the bounded 1C consumer repair and its isolated evidence after the corrected isolation prerequisites are satisfied. It does not waive, reorder out of existence, or close any 1A/1B/1C acceptance obligation; the overall feature remains **OPEN**. In particular, 1A current-PDF paint is not established, and 1B.2–1B.5 remain **BLOCKED** pending genuine institutional/domain prerequisites rather than manual QA or fabricated data.

This 1C slice is independent because the operational report PDF export consumes the existing registered report provider and does not call `PrepareResultDocument`, `RequestResultSheetPrint`, result-document readiness, or the Stage 3 viewer. Preserve the existing provider, source-specific rendering boundaries, and independent template-authoring versus operational-export authorization. Do not treat its execution authorization as proof of report matrix completion, canonical result acceptance, or overall shipment.

**Selected-cycle contract:** for each operational report export, resolve the selected cycle from an explicit `academic_cycle_id` when present; otherwise use the Reports hub's `cycle_id`. Normalize that selected identifier before invoking the actual existing surface provider, then pass the exact existing cycle/program filters through the provider and retain them in attributable export audit evidence. This is input adaptation only: do not add a provider, broaden/narrow provider policy, change scoring/metrics, or alter unrelated export behavior.

The remaining dependency is the corrected isolated-run preflight/fixture/source identity and safe report consumer execution. If those prerequisites are not satisfied, record the slice blocked; do not substitute shared runtime/database state or manual QA.

## 2. Legacy-to-target trace and disposition

| Legacy evidence and observed behavior | Disposition | Target requirement/story and boundary |
|---|---|---|
| `legacy_codebase/application/resources/js/Pages/Admin/ResultSheetTemplates/{Index,Create,Edit}.svelte`; `app/Http/Controllers/Admin/ResultSheetTemplateController.php`; `app/Http/Controllers/Release/ReleasePrintController.php`. The index lists name/mode/paper/status and exposes Activate/Deactivate and Edit; Create and Edit are separate; Word mode retains the saved document until replacement; staff see paper and placeholder vocabulary. The legacy print flow renders the current template for a selected scored applicant and has a separate printed-status action. | **PRESERVE** the list-first, separate-page and familiar template affordances. **REWRITE** authorization, source/version ownership, snapshot, locks, artifact delivery, physical-print evidence, and retry boundaries. Legacy role checks and generated-as-printed behavior are not target authority. | `SDPCR-S1` / `SDPCR-S2`; FR-024, FR-031, FR-033–035; BR-007, BR-014–015; GF-19/20/21/22; existing `P-REL-01` and E2-S14. No new editor or activation lifecycle. |
| `legacy_codebase/application/app/Http/Controllers/Admin/ReportController.php`, `app/Services/ReportExportService.php`, and `resources/js/Pages/Admin/Reports/Index.svelte`. The report hub selects an academic year, shows report definitions, and downloads PDF or spreadsheet output; the legacy client filters by role strings and is evidence only. | **PRESERVE** cycle/academic-year selection and export affordances. **REWRITE** role-string authority and data/format scoping. Keep existing greenfield query providers and registered surfaces; do not recreate legacy report definitions. | `SDPCR-S3`; FR-031, FR-033–035, FR-055; BR-007; GF-20/21/22. GF-12 `REQ-REP-002` remains **PROPOSED** globally. |
| Existing greenfield `ResultSheetTemplateEditor` and controllers already use distinct source paths: result Word preview queues `PreviewResultSheetJob`; result builder preview compiles and returns synchronous `pdf_base64`; report Word and builder previews also return synchronous `pdf_base64`. `DocumentThumbnailService` separately produces index PNGs. | **PRESERVE** the format-specific paths and source-specific lifecycle. **REWRITE only the smallest observed broken boundary** after evidence; do not force sync sources into a job queue, or treat thumbnail/sample preview as canonical generation. | `SDPCR-S1` acceptance matrix and `SDPCR-S2` first-page image gate. |
| Existing greenfield report consumers are registered as `passing_report` (`PassingReportSurface` / `PassingReportDataQuery`) and `course_quota_qualifiers` (`CourseQuotaQualifiersSurface` / `CourseQuotaQualifiersDataQuery`). | **PRESERVE** both definitions and providers. **REWRITE** the selected-source handoff to operational PDF export only where the saved builder selection is otherwise lost. | `SDPCR-S3`; selected-source PDF scenario for each surface and each existing source mode. |

**Approved result-document interpretation.** E2-S14 in `docs/epics-and-stories-e2.md` and `REQ-DOC-004` / `REQ-REL-006` in GF-12 define manufacturing separately from physical confirmation: preparing a result freezes applicant-safe values and source digest; background rendering produces a checksummed artifact and creates zero physical-print receipts; unreleased and online candidates may be printed. That later approved contract takes precedence over contradictory historical wording in `openspec/changes/result-sheet-printing/specs/result-sheet-printing/spec.md` or older handoff/design notes that require release/online-mode eligibility or treat successful manufacturing as physical printing. This change does not redesign delivery or physical handover; it requires implementers to keep those axes separate.

## 3. Local recovery stories and page/state contract

### SDPCR-S1 — Diagnose and recover the current Stage 3 PDF

**Value:** Staff can see the current saved/source input rendered as a real PDF without re-uploading the Word file, manually refreshing, or receiving a false-ready state.

**Requirements:** FR-031, FR-033, FR-034, FR-035; BR-007, BR-014, BR-015; GF-20/21/22.

**Pages:** preserve the legacy result-template Index → separate Create/Edit shape and existing greenfield result/report template index/surface → shared `ResultSheetTemplateEditor`. The editor keeps its existing Stage 1 → Stage 2 → Stage 3 flow. The report consumer remains the existing Reports hub/export action. Do not invent an alternate workspace or combine unrelated notice workflows.

**Given/When/Then:**

- Given one of the four minimum cases below, an authenticated in-scope staff member, a saved template, and a current source/blueprint digest, when the user advances through Stage 1 and Stage 2 to Stage 3, then the final draft flush is acknowledged before automatic preview dispatch, the preview is bound to that flushed source revision, and the actual current PDF bytes are received and painted in the existing preview frame without a manual refresh or file reselection.
- Given the asynchronous result-Word path, when the final preview is dispatched, then the real job status is observed through queued/rendering/ready or a truthful failed state and the authorized job download returns the checksum-verified PDF. Given any of the synchronous builder/report paths, when the preview responds, then its JSON `pdf_base64` is strictly decoded, its bytes are verified as PDF, and those exact bytes are the PDF loaded by the preview frame; no server download endpoint is invented for those paths.
- Given a previous preview response arrives after newer source input, when it completes, then it cannot replace the newer preview, clear the newer error, or enable Save for a stale revision.
- Given a draft flush, validation, renderer, worker, download, or browser-paint failure, when the editor handles it, then it retains safe user input, distinguishes pending/validation/error/stale/denied states, keeps Save disabled unless the current source has a current successful preview, and reports the safe failure; it does not claim success from an iframe element, load event, thumbnail, or old PDF.

The minimum real-transport cases are, in order: (1) result saved Word/DOCX source, without selecting a replacement file; (2) result builder; (3) `passing_report` saved Word/DOCX; (4) `course_quota_qualifiers` builder. These four deliberately sample the three transport paths and both registered report surfaces. They do not claim the full report-source matrix required by SDPCR-S3.

**Page states:** Index: `initial-loading`, `ready`, `empty`, `denied`, `server-error`. Editor: source-preserved, analysis/validation, draft-saving, preview-pending (queued/rendering only where that path queues), current-ready, stale/conflict, denied, failed/retry. The visible Save state is derived from the latest acknowledged source and current successful output, not a URL alone. The PDF must actually paint; a native PDF viewer that the selected browser cannot render makes the case **BLOCKED**, not passed. Every state uses the shared staff shell/breadcrumbs and GF-22 accessible status/focus/error behavior.

### SDPCR-S2 — Prepare and manufacture a canonical result from frozen values

**Value:** Guidance staff can prepare and privately manufacture a current result document from a finalized, domain-valid attempt without conflating PDF generation with result release or paper handover.

**Requirements:** FR-024, FR-030–035; BR-007, BR-014–015; GF-19/20/21/22; E2-S14, REQ-DOC-004, REQ-REL-006; `P-REL-01`.

**Given/When/Then:**

- Given an isolated synthetic attempt that passed the actual grading/finalization and current result-preparation predicates, when an authorized Guidance actor prepares the result, then `PrepareResultDocument` freezes the applicant-safe values and current template/source checksum and updates the attempt's current-document pointer under the existing attempt lock/transaction.
- Given the prepared current document, when staff requests PDF manufacturing by that document identity, then the existing `RequestResultSheetPrint` path pins document IDs/versions/checksums and template checksum, and the real worker produces a private current PDF whose visible values match the frozen payload. A later change to source input or live score data cannot silently substitute values into that prepared artifact.
- Given manufacturing succeeds, when the state and audit records are inspected, then the artifact is ready only after actual rendering/storage/checksum verification, and manufacturing creates **zero** physical-print/handover receipts, release records, applicant deliveries, or notification sends. A later physical handover remains a separate existing command/receipt and is not exercised here.
- Given an unauthenticated actor, missing/revoked capability, wrong office/resource, foreign attempt/document, stale source pin, checksum mismatch, or failed audit append, when preparation/request/status/download is attempted, then protected data is denied or held with no state leakage, no partial ready artifact, and a traceable safe outcome.

The canonical fixture must be domain-valid through the real current requirements. It is not acceptable to create a `READY` row by direct status mutation, skip finalization, use sample preview data as canonical generation, use `release.store`, or seed a fake score/profile/norm. If a current profile-bound scoring prerequisite cannot be met from authoritative fixtures, that promoted canonical scenario is **BLOCKED** and the exact missing prerequisite is recorded. Historical/unbound data can establish only an explicitly labelled compatibility path.

**Page states:** `P-REL-01`/existing result preparation UI distinguishes not-yet-available prerequisites, authorized ready/current document, accepted-for-processing job, failed renderer, stale conflict, denied scope, and ready private download. Result preparation, PDF manufacturing, release, delivery, and physical handover remain separate states and commands.

### SDPCR-S3 — Preserve the selected template in authorized report PDF exports

**Value:** The registered report consumers continue to use their actual scoped providers while the selected Word or builder template governs the operational PDF layout.

**Requirements:** FR-031, FR-033–035, FR-055; BR-007, BR-014–015; GF-20/21/22. GF-12 `REQ-REP-002` remains globally proposed; the approval here is only for these two named surfaces and exports.

**Pages:** the existing `/reports` hub and each existing report template surface (`/setup/report-templates/{surface}`); preserve academic-cycle selection, surface vocabulary, and current list/edit organization. No new report page, layout, or provider.

**Given/When/Then:**

- Given a current in-scope cycle/program projection and an authorized report actor, when the actor previews, saves, and reopens a Word layout for either registered surface, then the existing Word source and its operational export remain usable and its distinctive template heading/layout appears in the PDF export where that source's existing PDF path converts Word.
- Given a current in-scope cycle/program projection and an authorized report actor, when the actor selects/saves/reopens a builder layout and requests that surface's operational PDF, then the PDF is rendered with the selected builder layout and a distinctive layout marker from that saved builder. It is not replaced by a hard-coded PhpWord report, default template, another source, or generic fallback.
- Given contrasting cycle/program fixture rows for the two surfaces, when each export is generated, then only the surface's authorized provider output and requested cycle/program filters appear; provider data, CSV columns/values/formula defenses, and existing Word DOCX export behavior remain unchanged.
- Given an unauthorized office, revoked or insufficient grant, foreign cycle/template, or stale/unknown selected source, when a preview/export/download is attempted, then the server rechecks the existing capability/scope and returns a safe deny or typed conflict without exposing protected report rows or falling back to a broader query.

For `passing_report`, preserve the existing operational export authorization in `ReportController::authorizeExport` (Guidance reports view or the existing Test Administrator check); do not replace it with the weaker/different template-authoring check. For `course_quota_qualifiers`, preserve `DocumentSurfaceRegistry::canViewSurface` and the Registrar report-view requirement. Template authoring remains under `DocumentSurfaceRegistry::canAuthorSurface`: Registrar setup-manage **and** reports-view for Registrar; Guidance assessment-catalog **and** reports-view for Guidance. Reuse `PassingReportSurface` / `PassingReportDataQuery` and `CourseQuotaQualifiersSurface` / `CourseQuotaQualifiersDataQuery` without adding providers or changing formulas/metrics.

**Format boundary:** selected Word remains the existing Word DOCX source/export; its current PDF conversion behavior is preserved. Selected builder must be honored for PDF export. A builder-to-editable-DOCX compiler is expressly out of scope and must not be claimed. Existing CSV export is data-shaped and remains byte/column/escaping compatible; a builder layout does not alter CSV.

## 4. Target boundary, authority, and lifecycle

### 4.1 Preview transport and current-output ownership

Keep the distinct source paths; do not normalize them into one queue/endpoint merely for implementation convenience:

| Surface/source | Existing preview transport | Required evidence |
|---|---|---|
| Result Word/DOCX | `ResultSheetTemplateController::preview` → `ResultSheetPreviewRenderer` → queued `PreviewResultSheetJob`; poll the actual job and then use the authorized `/printing/jobs/{id}/download` route. | Draft flush acknowledgement; pinned template/source/requester; actual queue claim/status timeline; safe worker outcome; download HTTP status and `application/pdf`; PDF signature/non-zero bytes/checksum; iframe response and painted page. |
| Result builder | Existing result builder compiler/renderer returns synchronous JSON `pdf_base64`. | Draft/source/blueprint digest; actual JSON response; strict base64 decode; PDF signature/checksum; exact bytes supplied to the current viewer and painted. |
| Report Word/DOCX and report builder | Existing `ReportTemplateController::preview` returns synchronous JSON `pdf_base64`; Word uses the existing DOCX fill/conversion boundary, builder uses the existing compiler/renderer. | Same decoded-byte checks and painted-current-preview proof. Queue status is **NOT APPLICABLE**, not missing evidence. |

The final Stage 3 transition must await the existing `persistDraft({flush: true})` acknowledgement before initiating its preview. Record prior auto-previews as well: builder edits can preview before Stage 3, so associate each output with its request/input digest and prove the displayed PDF belongs to the newest acknowledged revision. A timeout, cancellation, non-2xx response, malformed JSON/base64, unknown job state, stale generation, or safe worker error remains an explicit failure/unknown outcome; do not suppress it or infer a cause. Exercise the implicated old-response/new-input boundary once. Modify only the smallest evidenced source/consumer path and add the regression at that boundary.

Current editor `canSave`/preview URL state is not independent evidence that the PDF response was successful or painted. Capture the iframe's network response separately from any direct download. A result Word download succeeding does not excuse a failed iframe request; an iframe load event does not prove a rendered page. Reports and builders have no synchronous server download endpoint in these paths: do not create a fictitious endpoint or call the JSON envelope the PDF.

### 4.2 Result document snapshot, lock, and audit

- Use the existing domain-valid `PrepareResultDocument` and current `ResultDocument` authority. Under the existing attempt lock and transaction, freeze applicant-safe output values and source/template checksum and update `current_result_document_id`; do not add a second result-document authority.
- Use `RequestResultSheetPrint` by current document identity so the print operation pins document IDs/versions/checksums/template checksum and existing replay/stale-pin semantics. A queued worker performs rendering only (BR-014); it has no human authority to prepare, release, confirm handover, or send.
- Preparation uses `guidance.results.prepare`. The existing protected print/status/download capability and resource scope are checked afresh (the current print path uses `guidance.results.release`); that capability gate does **not** execute the `ReleaseResult` transition. Template configuration still uses `guidance.assessment.catalog`.
- Keep private sensitive-disk storage and verify the persisted artifact checksum before serving bytes. The current document pointer, status, source pin, operation/job ID, and artifact checksum must agree. Stale or superseded pins cannot be silently retried against a new document.
- Reuse existing transaction, lock, idempotency/replay, audit, after-commit, and typed-failure contracts. Audit preparation, job creation/terminal transitions, protected status/download, and report export with actor, scope, source/query version, checksum/filters, operation/correlation identity, and outcome through existing `RecordAuditEvent`/document audit facilities. A required audit failure fails closed. Do not add an audit table, generic retry engine, new notification, or side-effecting audit-free fallback.
- PDF manufacturing creates no `result_document_print_receipts`, release/delivery entry, notification intent, or mail send. The separate existing physical confirmation operation remains untouched.

### 4.3 Report source selection and export boundary

`ReportController` remains the operational export boundary and continues to use the registered surface's actual `resolveData`/query. It must resolve the current selected source kind and source checksum as part of the same authorized export request, then use the existing source-specific compiler/renderer for that PDF. For `source_kind=builder`, route through the existing blueprint compiler/print renderer and selected surface data; do not enter the hard-coded PhpWord default branch. For a Word source, preserve existing `document_path` fill and PDF conversion. If the selected source is missing, stale, invalid, or unsupported, return its truthful failure/conflict; never substitute a different source or default layout while claiming selected-template success.

Do not change the CSV/Excel data projection, columns, filters, formula neutralization, or report providers. Retain the export's existing GF-21 permission check and `RecordAuditEvent` attribution. The selected layout is a presentation concern only; it cannot broaden the provider query, change metric definitions, or add hidden applicant fields.

**Selected-cycle adapter:** Resolve `academic_cycle_id` as authoritative when explicitly supplied; otherwise fall back to the Reports hub's `cycle_id`. Normalize the chosen identifier before calling the existing `PassingReportDataQuery` or `CourseQuotaQualifiersDataQuery` through its registered surface. Pass that exact selected cycle and any existing program filter to the provider and retain the normalized filters in attributable export audit evidence. The selected builder controls PDF layout only; it cannot affect query scope or provider semantics. This is input adaptation only, not a new provider or scoring-policy change.

## 5. Authorization, audit, and denial matrix

`CapabilityAuthorizer` and resource-scoped policy remain the decision authority (GF-21); Spatie role helpers, client flags, navigation visibility, and route naming are not. Reauthorize all preview, draft, save, template source, protected job/status/download, and operational export requests. Sensitive jobs/downloads must not trust the actor/capability captured in a prior page load.

| Operation | Positive authority and scope | Required denial probes |
|---|---|---|
| Result template list/edit/preview/save/source | `guidance.assessment.catalog`; the authorized Guidance assessment catalog and exact template/source. | Missing/revoked capability; other-office actor; foreign template/source; direct URL or forged source ID; no source/checksum leak. |
| Prepare current result | `guidance.results.prepare`; Guidance office + exact finalized attempt and current source. | Missing/revoked capability; wrong office/attempt; invalid/unfinalized attempt; stale pointer/source. |
| Request/status/download result PDF | Existing fresh print/download gate (`guidance.results.release`) and exact current document/job scope; no release-state mutation. | Missing/revoked gate; wrong office/attempt/document/job; stale pin; bad/missing checksum; audit failure; private bytes absent from error response. |
| Author report template | Existing `DocumentSurfaceRegistry::canAuthorSurface`: Registrar requires `registrar.setup.manage` plus `registrar.reports.view`; Guidance requires `guidance.assessment.catalog` plus `guidance.reports.view`; exact surface. | Missing either conjunct; wrong office/surface; foreign template or cross-surface ID; revoked grant. |
| View/export operational report | Preserve surface-specific current `ReportController::authorizeExport` and provider scope: `course_quota_qualifiers` uses Registrar `reports.view`; `passing_report` retains Guidance reports-view or current Test Administrator authorization. | Wrong office; revoked/insufficient grant; foreign cycle/program/template; forged surface/source; direct export URL; confirm no protected rows in errors. |

For reports, `DocumentSurfaceRegistry::canViewSurface` grants Registrar report view and Guidance report view or assessment-catalog for its surface read; `canAuthorSurface` is stricter. The passing-report operational export has an additional existing Guidance-reports/Test-Administrator decision in `ReportController::authorizeExport`. Preserve these distinctions rather than replacing operational export authorization with template edit permission.

Record positive and negative tests at controller/action boundaries and in the real browser. Filter changes, source IDs, draft IDs, report surface keys, and job IDs are untrusted inputs. Denials must not leak the existence, applicant values, source bytes, report rows, or alternate actor access.

## 6. Failure, recovery, and evidence protocol

The first artifact is an evidence ledger, not a patch hypothesis. For each case, correlate: run/case/actor/template/surface IDs from the isolated fixture manifest; source and saved blueprint digest; draft flush request/status/response; every preview request and input digest; actual PDF response or queued-job status timeline; safe worker error; authenticated result Word download (only where one exists); decoded PDF digest; source and served-asset manifest; index PNG path/digest; Save state; and screenshot proving the same current PDF page painted inside the preview frame. Redact credentials and personal data; synthetic values only.

If the manifest changes during a case, classify `SOURCE_CHANGED` and do not make a stable causal claim. If valid bytes/download exist but the real viewer does not paint, classify paint as **BLOCKED** or failed with exact evidence. If all four minimum Stage 3 cases pass but the founder-reported recurrence was not reproduced, report scoped current success and leave causality **UNRESOLVED**; do not invent a root cause or claim the complaint is closed. Historical successful output is not a substitute.

Source review has identified a candidate `PrintingController` requester-resolution issue (an unqualified `User` reference is visible without an import in one inspected file). This is a **hypothesis only**: probe real requester-bound status and download before assigning causality or changing it. The report selected-builder PDF branch is a separate source-backed consumer gap; it is not evidence for the Stage 3 root cause.

The acceptance obligations remain 1A, 1B, and 1C; overall closure requires all applicable gates and evidence below. By explicit user selection, the independent 1C operational-report consumer repair may proceed before 1A/1B closure, but only after the isolated-run prerequisites are satisfied. That sequencing exception authorizes work, not acceptance: 1A paint remains open, 1B.2–1B.5 remain blocked until genuine domain prerequisites are available, and no gate is silently waived or marked passed.

## 7. Verification targets (parent-run only)

- Real-browser Playwright: serial authenticated journeys for all four 1A cases, real index PNG response, existing index→Edit route, Stage 1→2→3 automatic preview, current bytes/signature/checksum, actual paint, inactive save→list→reopen, and one old-response/new-input boundary. Later add the complete report matrix and canonical result gate.
- Pest: affected result-template draft/preview, renderer/provider, print-job and protected download tests; operational report export tests for both sources/surfaces, provider scoping, audit, and denials. Preserve current production-database concurrency coverage where required; SQLite evidence alone does not prove PostgreSQL lock behavior.
- Vitest: only the editor interaction/dynamic asset and report selected-template boundary regressions implicated by observed evidence. Mocked tests supplement, never replace, current real HTTP/PDF/browser evidence.
- Parent must separately verify the isolated Compose/HTTP/browser harness before execution. Do not use `system/playwright.config.ts` defaults (`:18000`, parallel execution) for this work. No tests/builds/formatters/runtime checks are authorized in this planning handoff.

## 8. Explicit exclusions and stop conditions

- No notice authoring/delivery UI or state; no mutation of `notice-template-studio-document-bridge` ownership.
- No new document/report types, providers, scoring rules, norms, profile behavior, applicant-facing download/release behavior, activation feature, physical-handover workflow, send, notification, or external provider.
- No builder editable-DOCX compiler; no changed existing Word DOCX or CSV contract.
- No template activation route call to prepare an isolated starting state; no shared database/storage reset, data clone, shared-login assumption, auth bypass, shared `public/hot`, provider call, service cleanup, dependency install, or modified existing Compose/runtime dependency.
- If the Stage 3 failure is not reproduced, no root cause may be assigned. If the actual domain-valid result prerequisites or PDF paint authority are unavailable, the corresponding gate remains visibly blocked.
