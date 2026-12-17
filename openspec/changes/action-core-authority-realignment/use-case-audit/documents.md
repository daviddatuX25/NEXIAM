# Documents use-case audit

## Scope, authority, and inspected sources

This is an inventory of the assigned result-sheet template, preparation, print manufacturing, physical-print attestation, release/unrelease, and protected print-job surfaces. It does not authorize implementation or establish runtime, printer, stakeholder, or applicant-portal proof. The finite route denominator is the 26 entries in `documents-routes.json` (536 routes in the captured full runtime snapshot, including non-domain framework routes).

Owning evidence/contracts: `openspec/changes/consultation-delivery-print-and-online-cohesion/specs/result-document-authority/spec.md:5-51`, `.../physical-print-confirmation/spec.md:5-51`, and `.../result-delivery-channels/spec.md:5-63`, with handoff limitations at `.../HANDOFF.md:1-17,76-93`. Inventory authority remains `action-core-authority-realignment`; that change grants no blanket implementation authority. The later founder decision is explicit in `system/app/Release/Actions/ReleaseResult.php:111-114` and tested in `system/tests/Feature/Release/ReleaseWithoutDecisionTest.php:52-84`: consultation is not a release prerequisite. This supersedes older D-044 wording that suggested consultation-dependent release. Consultation decision and physical handover remain distinct from visibility/release.

Legacy disposition evidence was inspected: `legacy_codebase/application/app/Http/Controllers/Admin/ResultSheetTemplateController.php:29-67,69-109,111-189,191-222` and legacy `resources/js/Pages/Admin/ResultSheetTemplates/{Index,Create,Edit}.svelte`. **Disposition: PRESERVE** the list-first index, separate Create/Edit journeys, placeholder guidance, and explicit activation/deactivation; **REWRITE** authorization/state/transaction/concurrency boundaries. Greenfield retains the interaction shape and adds resumable optimistic-locked drafts; the target template model does not expose a clear immutable version history, so version semantics remain a gap. Legacy release/print pages are `legacy_codebase/application/resources/js/Pages/Release/{Index,PrintBatch,ResultSheet,ResultSheetBulk}.svelte`; legacy release-controller handlers were not exhaustively inspected.

Source files inspected (paths are repository-root-relative; ranges identify complete relevant handlers/branches):

- `system/routes/web.php:464-498,962-999` (template, release/print, and job routes; captured route metadata in `documents-routes.json`).
- `system/app/Http/Controllers/Setup/ResultSheetTemplateController.php:47-319,322-430,433-600`; `RequestResultSheetPrintRequest.php:7-25` and `MarkResultSheetsPrintedRequest.php:7-27` were inspected; other result-template request validators were not.
- `system/app/ResultSheet/Actions/SaveResultSheetTemplate.php:22-322`, `SaveResultSheetTemplateDraft.php`, `ActivateResultSheetTemplate.php`, `DeactivateResultSheetTemplate.php`; `system/app/ResultSheet/Builder/ResultSheetBuilderSchema.php`, `ResultSheetBuilderCompiler.php`; `system/app/ResultSheet/Support/ResultSheetTemplateAnalyzer.php`.
- `system/app/Http/Controllers/Release/ReleaseController.php:39-111`; `system/app/Release/Actions/PrepareResultDocument.php:42-167`, `ReleaseResult.php:35-207`, `UnreleaseResult.php:22-81`; `system/app/Http/Requests/Release/ReleaseResultRequest.php:9-25`; `UnreleaseResultRequest.php` validation was not inspected; `system/app/ResultSheet/Queries/ReleaseOverviewQuery.php`.
- `system/app/Http/Controllers/Release/ReleasePrintController.php:33-263`; `system/app/ResultSheet/Actions/RequestResultSheetPrint.php:37-202`, `MarkResultSheetsPrinted.php:31-118`, `ConfirmPhysicalPrintAction.php:31-223`; `system/app/ResultSheet/Queries/PrintJobHistoryQuery.php:15-73`.
- `system/app/Http/Controllers/PrintingController.php:27-475` (job status, download guards/context, checksum, response headers); `system/app/ResultSheet/Pipeline/FillAndConvertJob.php:37-240`, `AssemblePrintJob.php:30-216`, `PreviewResultSheetJob.php:26-260`, `system/app/ResultSheet/Rendering/ResultSheetPreviewRenderer.php:21-175`, `system/app/Jobs/Printing/RenderPrintJob.php:34-208`; `system/app/Jobs/ResultSheet/RenderResultSheetThumbnailJob.php:17-63`; `system/app/Console/Commands/PruneResultSheetPrintJobs.php:17-146`; `system/routes/console.php:8-10`.
- Discovered non-HTTP callers inspected at relevant branches: `system/database/seeders/ResultSheetTemplateSeeder.php:14-117`, `AdmissionSupportDemoSeeder.php:264-291`, `ApplicantPortalDemoSeeder.php:207-230`, `ConsultationDemoSeeder.php:309-348`, `system/app/Testing/Seeders/Stages/SeedConsultationStage.php:162-204`, `SeedProgramStage.php:158-208`, and `SeedEnrollmentStage.php:159-203`. Some other seed callers may remain undiscovered.
- Existing tests inspected: `system/tests/Feature/ResultSheet/ResultSheetTemplateDraftTest.php:28-182`, `ResultSheetPrintJobTest.php:106-383`, `ResultSheetPrintedTrackingTest.php:12-120`, `PrintJobItemsTest.php:19-190`, `PrintJobArtifactRetentionTest.php:10-49`, `PrintQueriesAndPreviewTest.php:20-227`, `ResultSheetTemplateTest.php:29-682`, `ResultSheetTemplateAnalyzerTest.php:12-269`; `system/tests/Feature/Release/ReleaseWithoutDecisionTest.php:52-114`. Tests were inspected as source only, never run. Other tests were located but their assertions were not audited.

Relevant state: template active/inactive plus editor-owned draft `stage`, `lock_version`, `source_template_id`; result document `ready`, current pointer, version, checksum, private storage path and PDF manifest status; print job/item queued/filling/converting/ready/failed with progress, claims and pinned inputs; receipt confirmed/corrected and currentness; release current/superseded/unreleased with mode. Job READY means generated, checksum-verified output exists. It does not mean browser download, physical printer output, physical print confirmation, channel release, or applicant visibility. A staff attestation records claimed physical printing but is not independent device proof.

## Use-case cards

### UC-DOC-001 — Author, review, and manage result-sheet templates

- **Routes:** R0436–R0449.
- **Actor/capability/scope:** authenticated Guidance template administrator with `guidance.assessment.catalog` according to `HasSetupCapabilities` / controller/action final checks; template resource ownership is not tenant-filtered in the reviewed controller. `GET` middleware may authenticate only; final `requireAssessment` is used on handlers. Authoring drafts are strictly owner-filtered and bound to optional source template; foreign draft resolves as 404.
- **Trigger/prerequisites:** visit list, create, or edit; supported inputs are builder/HTML and DOCX/ODT document material. Create/edit pages supply placeholders and builder catalog/capabilities. Draft saves carry lock version and stage; stale draft update returns 409. Final save removes the matching owned draft. Analyze and preview operations validate/document inspect or render the supplied/current template. DOCX preview can queue a private preview job; HTML/builder preview returns PDF bytes. Missing DOCX input/template returns 422; malformed/non-object/diagnostically invalid builder input returns 422; conversion exceptions may return errors or fail the queued job. Thumbnail is private; a requested stale fingerprint returns 404; absent thumbnail dispatches a best-effort job and returns private no-store 404. Activation validates document integrity/PDF or builder diagnostics before singleton activation; exceptions return an activation error. Deactivation deactivates. Delete deactivates if needed, deletes document bytes, deletes row and purges thumbnail cache.
- **State:** draft create/update/delete; template create/update mutates template row; active template is singleton-style; activate/deactivate changes availability; thumbnail cache keyed by checksum fingerprint. Despite generic contract language about versioning, editing does not prove immutable template versions.
- **Handoff/transaction/audit:** save/activate actions own persistence/audit; saves are transactional and activation validates before toggling. Thumbnail dispatch is after commit and best effort. Handoff to UC-DOC-002 pins only current active template identifier/checksum at print request; preparation stores a `template:<id>` tag and source bytes digest. Import Hub links DOCX/ODT to this Create route (communications notice imports and enrollment-report templates are explicitly outside this card).
- **Evidence:** source reviewed `ResultSheetTemplateController.php:47-319,322-430,433-479`, Save/Activate/Deactivate actions, Builder schema/compiler, Analyzer, `RenderResultSheetThumbnailJob.php:17-63`; test present `ResultSheetTemplateDraftTest.php:28-182` proves draft reload, source-template edit rehydration, optimistic conflict, completed draft removal, owner deletion/refusal. Template/import/conversion/thumbnail tests are listed above; no execution asserted.
- **Gaps:** controller create/edit GET call `requireAssessment`; actual authorization implementation is shared via `HasSetupCapabilities`, but complete actor-scope/resource semantics and tenant isolation were not proven. Update mutates a template record and deletion removes its source; immutable template version retention and safety for already-pinned jobs are partial (workers fail when checksum changes). Current greenfield template field/version model does not fully satisfy immutable version contract. Analyze/preview temporary file retention and all converter-specific retry paths require more inspection. **Manual disposition:** explain with caveat.

### UC-DOC-002 — Prepare a current result document

- **Routes:** R0216.
- **Actor/capability/scope:** authenticated Guidance actor; route middleware requires `guidance.results.prepare`. `PrepareResultDocument` itself has no `CapabilityAuthorizer`; full resource scope is not demonstrated by its final owner. The Action locks attempt under consultation planning mutex.
- **Trigger/prerequisites:** staff requests preparation. Requires at least one non-cancelled exam assignment, finalized grading associated with its session, and an active template. The attempt is locked and these checks run server-side. Failure throws a business RuntimeException and controller returns validation state without success. Current implementation uses active live data/template; builds applicant-safe data and substituted HTML (DOCX yields escaped extracted text preview), hashes generated HTML, stores under private local storage, creates ready `ResultDocument` with PDF manifest initially pending, updates attempt current pointer, and audits. Duplicate identical HTML/checksum/template tag returns existing record and reestablishes pointer. Post-document automatic consultation assignment runs after lock/mutation; failures are logged and do not undo document creation.
- **State:** no artifact → ready HTML/text preview snapshot record/current pointer; official PDF may remain pending until independent conversion/print pipeline. Current source comment calls artifact checksummed/private, but snapshot is not a complete frozen target-contract payload and there is no predecessor link. Re-preparation with changed inputs creates another record and changes pointer; identical content/tag can reuse a record. This differs from approved spec successor semantics.
- **Handoff/transaction/audit:** preparation uses `AssignmentPlanningMutex::DOMAIN_CONSULTATION`, attempt row lock, audit `release.document_prepared`. Print flow accepts current ready document only; release requires ready owned document and finalized grades. Consultation can occur independently; later release does not require consultation decision (founder decision cited above). Notification communication is after-commit in release, not in preparation.
- **Evidence:** `PrepareResultDocument.php:42-167`, `ReleaseController.php:39-48`; `ResultSheetPrintedTrackingTest.php:61-91` covers prepared artifact/checksum and missing template fails without fake-ready result; `ReleaseWithoutDecisionTest.php:52-84` covers release after preparation without consultation decision. No execution.
- **Gaps:** incomplete snapshot freeze/currentness, template/version provenance and no predecessor link conflict with approved `result-document-authority` contract. Preparation appears not to check attempt acceptance in this Action (release Action does). Scope beyond early middleware not verified. DOCX is described as filled text preview rather than fully converted final official artifact. No artifact repair/retry route for a stale/pending official manifest. **Manual disposition:** explain with caveat.

### UC-DOC-003 — Preview, request, inspect history, and attest/correct physical print

- **Routes:** R0208–R0213.
- **Actor/capability/scope:** staff requires `guidance.results.release` for print batch listing, bulk preview, request and mark-printed. Batch applicant view first verifies attempt membership in the grading session; handler code then fetches candidate current/ready document and renders preview. Print request action rechecks capability, current ready documents and locks attempt/document. Batch confirmation delegates capability checks and document existence/current-ready checks to confirmation Action, but cross-document institution/cycle scope and per-item partial outcomes are not shown in the audited Action; this diverges from approved spec.
- **Trigger/prerequisites and branches:** batch list builds applicants from session score records, current/ready document, current releases, receipts, active-template flag, and last 10 job history. If no document exists it can still expose a row with `document_ready=false`; preview route accepts only ready document IDs in grading session, empty IDs gives empty preview. No active template renders an error page state. Applicant preview may render from the *active current template* independently of the prepared document snapshot, so preview is not artifact identity proof. Print request accepts document IDs (or legacy release IDs mapped to document IDs), 1–200 docs, current ready pointers and active template; copies clamped 1..10; missing/not-ready/stale/template absent returns error. Duplicate live job may be returned for same IDs/copies. A job is created and dispatched after commit. Staff sees status/history; status and download are UC-DOC-004. Print confirmation (`printed=true`) appends receipt; correction (`false`) appends correction for existing current confirmation with reason fallback in implementation. Idempotency is derived per document from batch key; duplicate replay returns processed count. Current Action also updates legacy `ResultRelease.result_printed_at` timestamps, which must not be treated as proof.
- **State:** preview/queued/rendering/ready/failed job + item state; separate append-only confirmed/corrected receipt state. Printing/rendering/download do not themselves append a physical receipt. Reprepared successor currentness requires receipts tied to exact current document; target spec says predecessor evidence ceases to qualify.
- **Handoff/transaction/audit:** `RequestResultSheetPrint` pins document IDs/version/checksums, release IDs if current, copies, active template ID/checksum; action audit `printing.result_sheets_requested`, transaction then `afterCommit` batches `FillAndConvertJob` and finally `AssemblePrintJob`. Confirm action audit and current receipt with idempotency. First print confirmation may create `paper-ready` notification through communications subsystem. Physical delivery is a separate workflow and not covered by R0213. Online vs F2F consultation mode does not prevent printing; unreleased print is allowed under approved contract.
- **Evidence:** `ReleasePrintController.php:33-263`, `RequestResultSheetPrint.php:37-202`, `MarkResultSheetsPrinted.php:31-118`, `ConfirmPhysicalPrintAction.php:31-223`, `PrintJobHistoryQuery.php:15-73`; `ResultSheetPrintJobTest.php:106-247` covers queued/pinned request, duplicate request, online-release print, no active template, generated job not proof, merged batch progress and partial failure; `ResultSheetPrintedTrackingTest.php:12-59` covers confirm/correction timestamps/audit and capability denial; `PrintQueriesAndPreviewTest.php` inspected. No tests run, no printer exercised.
- **Gaps:** route middleware capability is not proof of per-document institution/cycle scope. `MarkResultSheetsPrinted` loads requested docs and mutates release timestamps with a broad `whereIn`/`orWhereIn`; transaction/payload response is not the approved per-item validation contract. Receipt operation is attestation, not physical-device evidence. UI status label “printed” conflates claim/proof unless contextualized. **Manual disposition:** explain with caveat.

### UC-DOC-004 — Poll print job and download protected artifacts

- **Routes:** R0199–R0201.
- **Actor/capability/scope:** authenticated actor; controller derives capability by artifact type (`guidance.results.release` for result sheets, scoring OMR for blank sheets; template-catalog for preview), re-resolves scope from pinned documents/releases or preview requester, checks all referenced rows exist and attempts share one institution/cycle, then calls `CapabilityAuthorizer`. Item download also requires matching parent job and result-sheet artifact; otherwise 404. Denied job download is audited. A preview job is owner-only. Downloads are private no-store, nosniff, inline, and checksum-verified; unsupported format returns 422, not-ready returns 409, missing file 404, checksum mismatch 500.
- **Job branches:** job status exposes safe error, progress, output formats and item identity/status; item download only permits ready PDF/DOCX and exact hash. Parent job download supports PDF/DOCX/ZIP if manifest output exists. Job output checksum is checked from sensitive private store; no protected storage URL is serialized.
- **State/handoff:** queue pipeline owns status/progress; route is read/download only. Download audit records format and checksum. It does not mark physical print or release visibility. Job history limits to 10 per grading session and links ready job download.
- **Evidence:** `PrintingController.php:27-475`; `ResultSheetPrintJobTest.php:248-278` explicitly tests reauthorization, checksum and audit; print job item/retention tests inspected. No private artifact was opened or downloaded during audit.
- **Gaps:** job owner/cycle scope is derivation from pinned inputs, not proof that requester remains authorized to every applicant under a changed relationship. Exact behavior on absent/corrupt private storage depends on `SensitiveAssetStore`, not fully inspected. **Manual disposition:** explain with caveat.

### UC-DOC-005 — Release or unrelease current result visibility

- **Routes:** R0214–R0215.
- **Actor/capability/scope:** staff route middleware requires `guidance.results.release`; `ReleaseResultRequest` validates idempotency key and mode but `authorize()` returns true. `ReleaseResult` enforces target doc ownership, ready state, accepted attempt, non-cancelled assignment and finalized grading under locked attempt/document; complete actor resource-scope authorization in the final Action was not found in this inspection. Unrelease request/controller/action validates reason/current release and locks the release; route middleware is the visible capability gate.
- **Release steps/branches:** controller selects newest ready document for the attempt (not explicitly current pointer), then Action rejects foreign doc/non-ready/unaccepted/no assignment/unfinalized grading, invalid mode, or idempotency-key reuse for another attempt/document. It locks attempt/document, rechecks idempotency, demotes prior current release, increments version, creates current release with selected `f2f|online` mode, records audit and creates applicant notification intent after commit. **Founder decision: consultation decision is not required to release**; exact test source is `ReleaseWithoutDecisionTest.php:52-84`. F2F release presentation does not establish handover; online release does not mean applicant downloaded. In the current model the `mode` enum maps F2F/online messaging, while newer channel-ledger specification makes portal/physical/email delivery independent; implementation completeness against that model is caveated.
- **Unrelease:** mandatory reason; current non-retracted release only; append/update existing release as noncurrent with unreleased timestamp/reason, audit and applicant notice after commit. Current behavior retains the row/document and fences current visibility in projections. Requesting unrelease of historical/inactive row errors.
- **State/handoff:** current visibility release record separate from prepared artifact and physical print receipt. Subsequent consultation decision may be made before or after release; face-to-face consultation eligibility can require exact current printed evidence in the consultation domain. Handoff to notification/communications occurs after commit; consultation decision and physical handover belong to consultation/delivery authority, not this inventory's release event.
- **Evidence:** `ReleaseController.php:39-111`, `ReleaseResult.php:35-207`, `UnreleaseResult.php:22-81`, `ReleaseResultRequest.php:9-25`; `ReleaseWithoutDecisionTest.php:52-114` asserts online release succeeds without decision, correct online template notification, and default F2F template; `ReleaseFlowTest.php`, `ConsultationReleaseAuthorityTest.php` inspected. No execution.
- **Gaps:** controller selects latest ready doc instead of explicitly checking attempt current-document pointer; concurrency is locked but actor/resource scope and freshness in controller selection need an owning repair review. Current implementation channel semantics do not fully prove the newer multi-channel ledger/retraction contract; no portal download runtime evidence. **Manual disposition:** explain with caveat.

**Test/source inconsistency:** `PrintJobItemsTest.php:32-55` asserts that item rendering marks `ResultRelease.result_printed_at`, while `ResultSheetPrintJobTest.php:159-189` asserts that rendering leaves that timestamp null. `FillAndConvertJob.php:202-203` explicitly says render completion is not physical-print evidence, but `MarkResultSheetsPrinted.php` still updates the legacy timestamp. Treat the timestamp as non-authoritative; the conflicting assertions and alternate worker paths need reconciliation in an owning implementation cut.

## Assigned route-to-use-case coverage

Every assigned route ID occurs exactly once here and in the JSON register. GET|HEAD counts as one captured Laravel route entry.

| Route | Endpoint | Use case | Classification / note |
|---|---|---|---|
| R0199 | `GET printing/jobs/{printJob}` | UC-DOC-004 | source_reviewed |
| R0200 | `GET printing/jobs/{printJob}/download` | UC-DOC-004 | source_reviewed |
| R0201 | `GET printing/jobs/{printJob}/items/{printJobItem}/download` | UC-DOC-004 | source_reviewed |
| R0208 | `GET release` | UC-DOC-003, UC-DOC-005 | source_reviewed; overview includes release state |
| R0209 | `POST release/print` | UC-DOC-003 | source_reviewed |
| R0210 | `GET release/print/batches/{gradingSession}` | UC-DOC-003 | source_reviewed |
| R0211 | `GET release/print/batches/{gradingSession}/applicants/{attempt}` | UC-DOC-003 | source_reviewed |
| R0212 | `GET release/print/batches/{gradingSession}/preview` | UC-DOC-003 | source_reviewed |
| R0213 | `POST release/print/mark-printed` | UC-DOC-003 | source_reviewed; staff attestation/correction only |
| R0214 | `POST release/records/{release}/unrelease` | UC-DOC-005 | source_reviewed |
| R0215 | `POST release/{attempt}` | UC-DOC-005 | source_reviewed |
| R0216 | `POST release/{attempt}/prepare` | UC-DOC-002 | source_reviewed |
| R0436 | `GET setup/result-templates` | UC-DOC-001 | source_reviewed |
| R0437 | `POST setup/result-templates` | UC-DOC-001 | source_reviewed |
| R0438 | `GET setup/result-templates/create` | UC-DOC-001 | source_reviewed |
| R0439 | `POST setup/result-templates/drafts` | UC-DOC-001 | source_reviewed |
| R0440 | `PUT setup/result-templates/drafts/{draft}` | UC-DOC-001 | source_reviewed |
| R0441 | `DELETE setup/result-templates/drafts/{draft}` | UC-DOC-001 | source_reviewed |
| R0442 | `POST setup/result-templates/preview` | UC-DOC-001 | source_reviewed |
| R0443 | `POST setup/result-templates/validate-document` | UC-DOC-001 | source_reviewed |
| R0444 | `PUT setup/result-templates/{resultTemplate}` | UC-DOC-001 | source_reviewed |
| R0445 | `DELETE setup/result-templates/{resultTemplate}` | UC-DOC-001 | source_reviewed |
| R0446 | `POST setup/result-templates/{resultTemplate}/activate` | UC-DOC-001 | source_reviewed |
| R0447 | `POST setup/result-templates/{resultTemplate}/deactivate` | UC-DOC-001 | source_reviewed |
| R0448 | `GET setup/result-templates/{resultTemplate}/edit` | UC-DOC-001 | source_reviewed |
| R0449 | `GET setup/result-templates/{resultTemplate}/thumbnail` | UC-DOC-001 | source_reviewed |

No assigned route is excluded or missing.

## Non-HTTP entrypoints

| Entry | Use case | Behavior and limit |
|---|---|---|
| `RenderResultSheetThumbnailJob` (`system/app/Jobs/ResultSheet/RenderResultSheetThumbnailJob.php:17-63`) | UC-DOC-001 | Unique by template/fingerprint; checksum freshness checked before/after render; best-effort swallows errors, one try, no automatic retry claimed. |
| `PreviewResultSheetJob` (`system/app/ResultSheet/Pipeline/PreviewResultSheetJob.php:26-260`) | UC-DOC-001, UC-DOC-003 | DOCX/ODT preview uses pinned source snapshot, claim lease, checksum checks, safe failure state, temporary-source cleanup and 24-hour preview retention. Queue execution was not observed. |
| `FillAndConvertJob` (`system/app/ResultSheet/Pipeline/FillAndConvertJob.php:27-240`) | UC-DOC-003 | Item worker, two tries; item lease token/expiry permits reclaim; verifies pinned template checksum and current document id/version/checksum; failed conversion stores safe error and progress. Queue retry policy vs already failed item/manual retry endpoint is not fully reconciled. |
| `AssemblePrintJob` (`system/app/ResultSheet/Pipeline/AssemblePrintJob.php:24-216`) | UC-DOC-003 | Batch tail merges ready PDFs/DOCX/ZIP; partial items can yield parent ready with item failures; all failed/merge failure ends failed and audits. |
| `RenderPrintJob` (`system/app/Jobs/Printing/RenderPrintJob.php:34-208`) | UC-DOC-003, UC-DOC-004 | Alternate generic print-job renderer also directly calls item worker then assembler; relationship/callers to batch path and convergence was not exhaustively established. |
| `result-sheet:prune` (`system/app/Console/Commands/PruneResultSheetPrintJobs.php:17-146`) | UC-DOC-004 | Dry-run available; deletes expired ready artifacts and audits; sensitive result assets go through `SensitiveAssetStore`. Retention configured by `result-sheet.retention_days`; previews use 24h. |
| Daily scheduler (`system/routes/console.php:8-10`) | UC-DOC-004 | `result-sheet:prune` scheduled daily without overlap. Scheduler execution/runtime not observed. |
| `ResultSheetTemplateDraftTest`/fixture helpers and foundation/demo seeders | UC-DOC-001/002/003 | Tests create draft/template/scored attempts; seed recipes/seeders not comprehensively audited. No seed/reset executed. |
| `ImportController` specialized-import catalog (`system/app/Http/Controllers/Ingestion/ImportController.php:225-229`) | UC-DOC-001 | Sends DOCX/ODT result-sheet setup intent to template Create route; route is not a separate document import engine. |
| `ResultSheetTemplateSeeder` (`system/database/seeders/ResultSheetTemplateSeeder.php:14-117`) | UC-DOC-001 | Update-or-create HTML/official DOCX templates, pick official seed asset when present and leave one active template; seed behavior is source only. |
| `AdmissionSupportDemoSeeder` (`system/database/seeders/AdmissionSupportDemoSeeder.php:264-291`), `ApplicantPortalDemoSeeder.php:207-230` | UC-DOC-002, UC-DOC-005 | Demo fixtures invoke preparation/release/consultation Actions; conditional and fixture-specific, not end-user production transitions. |
| `ConsultationDemoSeeder` (`system/database/seeders/ConsultationDemoSeeder.php:309-348`), `SeedConsultationStage.php:162-204`, `SeedProgramStage.php:158-208` | UC-DOC-002, UC-DOC-003 | Demo setup directly creates `ResultDocumentPrintReceipt` rows as fixture state, including confirmed receipts. These are synthetic seed attestations, not physical print proof or printer evidence. |
| `SeedEnrollmentStage.php:159-203` | UC-DOC-002, UC-DOC-005 | Stage setup prepares/releases online before decision/pool setup; supports the independent release/consultation ordering but is not runtime user-path evidence. |

## Cross-domain handoffs and unresolved contracts

| From | To | Condition/contract | Gap |
|---|---|---|---|
| UC-DOC-002 | grading | Prepared document requires finalized grading; admission assignment is read from Examination | Exact active grading/session ownership semantics for multiple assignment histories are not exhaustively verified. |
| UC-DOC-003/005 | admissions | Attempt accepted before release; result rows identify an AdmissionAttempt | Full cross-institution/cycle actor scope must be verified at final Action/query, not only middleware. |
| UC-DOC-003/004 | communications | First physical-print confirmation can trigger paper-ready; release/unrelease enqueue applicant notification after commit; template records link to notification template/rendering | Notice-template authoring belongs to communications; provider delivery/readiness is not verified here. No applicant notification/runtime proof. |
| UC-DOC-005 | consultation | Founder decision permits release before consultation decision. Face-to-face consultation requirement/queue readiness and current printed document requirement are consultation-owned; consultation may precede online release | Do not infer release requires consultation. Existing consultation guard must bind evidence to exact current document; neighboring audit reported stale-document concerns. |
| UC-DOC-003/005 | result-delivery | Physical print attestation, channel delivery, physical handover and portal visibility are independent facts under approved `result-delivery-channels` spec | Current route surface still has legacy `result_printed_at`/`mode`; complete adoption of independent physical/portal/email ledger is unverified. A release is visibility/issuance state, not physical handover. |
| UC-DOC-001 | enrollment-reports | None for result sheet template itself; report templates are separate office/surface authorities | No report-template behavior included. |

**Important distinctions:** (1) `ready` means a document or print artifact was generated; (2) print receipt means staff attested physical output, not that a printer/device was independently observed; (3) release is current result visibility/issuance, not physical printing or handover; (4) consultation is a separate requirement/workflow. Online portal release is explicitly permitted before any consultation decision by later founder direction and tested; F2F consultation may still require current result print evidence to proceed, but this does not retroactively make consultation a release precondition.

## Activity diagrams

### Template authoring, validation, activation, and preview

```mermaid
flowchart TB
  subgraph Staff[Guidance template administrator]
    A([Entry: result-template list]) --> B[Create or edit separate page]
    B --> C[Save resumable draft with lock version]
    C --> D{Owner and source template match?}
    D -- no --> X[Denied / 404]
    D -- yes --> E{Expected lock version current?}
    E -- no --> Y[409 draft conflict; reload]
    E -- yes --> F[Analyze uploaded DOCX/ODT or builder content]
    F --> G{Diagnostics / source valid?}
    G -- no --> Z[422 validation errors; draft retained]
    G -- yes --> H[Preview or final save]
    H --> I{Preview mode?}
    I -- yes --> J[Render HTML PDF or queue DOCX/ODT preview]
    I -- no --> K[Save template; remove owned draft]
    K --> L{Activate requested?}
    L -- no --> M[Saved inactive/current status unchanged]
    L -- yes --> N{Integrity and render validation pass?}
    N -- no --> Q[Activation error; current template unchanged]
    N -- yes --> R[Activate singleton template; audit]
    J --> T([Exit: preview or queued result])
    M --> U([Exit: saved template])
    R --> U
  end
  subgraph System[Template and render services]
    F --> W[Analyze source / compiler diagnostics]
    J --> V[Thumbnail/preview worker; checksum freshness fence]
    R --> V
  end
```

### Prepare result document and manufacture batch

```mermaid
flowchart TB
  subgraph Guidance[Authorized Guidance staff]
    A([Entry: prepare attempt]) --> B[Request preparation]
    B --> C{Assignment and finalized grading?}
    C -- no --> X[Validation error; no success]
    C -- yes --> D{Active template exists?}
    D -- no --> Y[Validation error]
    D -- yes --> E[Prepare immutable-intent document]
    E --> F[Open session batch page / select current docs]
    F --> G[Request print; choose copies]
    G --> H{1..200 current ready docs and template?}
    H -- no --> Z[Reject stale/missing/invalid selection]
    H -- yes --> I[Review job status/history]
    I --> J{Ready output?}
    J -- no --> K[Pending/failed item state; inspect safe error]
    J -- yes --> L[Download protected private artifact]
    L --> M[Staff physically prints, outside system observation]
    M --> N[Explicitly attest printed or correct prior attestation]
    N --> O([Exit: receipt state; no device proof])
    K --> P([Exit: operator recovery required; retry contract incomplete])
  end
  subgraph System[Document store and print workers]
    D -->|pass| E
    E --> E1[Lock attempt; snapshot/substitute; checksum/private storage; current pointer]
    I --> Q[Fill and convert each item]
    Q --> R{Pinned template/doc still current and conversion succeeds?}
    R -- no --> S[Item failed with safe error]
    R -- yes --> T[Store checksummed item PDF/DOCX; update manifest]
    S --> U[Assemble settled batch; ready-with-partial or failed]
    T --> U
    U --> I
    L --> V[Reauthorize scope; verify artifact checksum]
  end
```

### Release visibility and unrelease

```mermaid
flowchart TB
  subgraph Staff[Guidance release actor]
    A([Entry: release overview]) --> B[Select attempt and request release]
    B --> C{Ready owned document?}
    C -- no --> X[No ready document / validation error]
    C -- yes --> D{Accepted attempt and finalized grading?}
    D -- no --> Y[Reject business prerequisite]
    D -- yes --> E{Idempotency key and mode valid?}
    E -- no --> Z[Reject; no release]
    E -- yes --> F[Commit new current release version]
    F --> G[After-commit notification intent]
    G --> H([Exit: visibility/release recorded])
    H --> I{Later correction/retraction?}
    I -- no --> J([Exit: release remains current])
    I -- yes --> K[Submit reasoned unrelease]
    K --> L{Current release and reason present?}
    L -- no --> M[Reject; historical record unchanged]
    L -- yes --> N[Mark noncurrent, retain evidence, audit]
    N --> O([Exit: current visibility removed])
  end
  subgraph Domain[Release action and notification system]
    D -->|pass| P[Lock attempt/document; recheck; demote current release]
    P --> F
    F --> G
    N --> Q[After-commit retraction notice]
    Q --> O
  end
  subgraph Consultation[Consultation workflow, separate owner]
    R([Separate consultation scheduling/decision and face-to-face readiness])
  end
  H -. release does not require a consultation decision .-> R
```

Diagram branches trace to UC-DOC-001–005; generated output, staff attestation, release visibility, and consultation are deliberately separate. Error/retry behavior not supported by source is marked as operator recovery gap rather than a fabricated transition.

## Manual disposition

- **Ready to explain:** the operational distinctions between document generation, print-job completion, staff print attestation, release visibility and consultation are supported by inspected code/spec/test sources.
- **Explain with caveat:** all five use cases, because complete resource scope, immutable document/template versioning, final channel ledger adoption, and background retry/reconciliation behavior are not fully proven.
- **Operator-only:** no route classified solely operator-only; failed jobs/absent thumbnails are observed as statuses/errors, but retry tooling is not confirmed.
- **Research-only:** source contracts/protocol diagrams only; no physical printer/device proof, authenticated live download, applicant-visible portal path, runtime execution, or stakeholder validation was performed.
- **Blocked:** claim of physical print proof; end-to-end completeness of current multi-channel delivery implementation.
