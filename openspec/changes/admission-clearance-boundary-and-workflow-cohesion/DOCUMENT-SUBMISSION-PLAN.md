# Focused Document Requirements implementation plan

2026-10-24. Planning only. Owner: `admission-clearance-boundary-and-workflow-cohesion`. This guide explains the focused formal amendment in proposal/design/spec/tasks; formal artifacts govern implementation. No application code, dependencies, migrations, seed/reset or activation is performed by this plan. Older broad companion scope is superseded by this focused cut; research remains historical evidence.

## 1. Deliverable and exclusions

Deliver one connected feature through existing Document Requirements Index → Create/Edit, native Apply, My Application and staff checklist surfaces:
- Category **Document / Other**. Other includes envelopes/folders and other non-document requirements; do not rename historical frozen evidence.
- Optional plain-text Details, preserving line breaks and safely wrapping long text. No HTML, Markdown parser, rich editor or separate bullet editor. Authors may use ordinary lines beginning with a dash; display them literally.
- Independent **Allow online submission** and subordinate **Show optional upload on Apply** controls. Existing requirements start with both off. Apply upload never blocks submitting an application, including upload/processing/capacity failure.
- Optional catalog reference sample: caption, processed thumbnail, View sample, replace/withdraw and retained revision provenance. Never reuse real applicant evidence as a sample.
- Conditional applicability combines existing applicant track with explicit configured conditions on the four fixed declaration fields. No automatic seeded obligations.
- Same attempt/item/submission lineage after Submit in My Application; staff can safely view/review digital copies without implying original inspection.

PARKED: institution/office storage dashboard/statistics/charts, records management, cycle bundles/archives, operational backup UI/expiry, exports, generic cleanup UI, print/OMR/other-family adoption, dynamic forms and new digital-only clearance policy. Preserve `files-and-storage-foundation` for those separately. Do not delete its plan. Only its minimum secure byte service needed here is a prerequisite; finishing every workspace screen is not.

## 2. Staff settings and invariants

Existing list, filters, pagination, Create/Edit, active toggle and optimistic version stay. Extend the ordinary catalog request/action, not another editor.

| Setting | Contract |
|---|---|
| Category | `document` or `other` for new definitions; inspect actual enum/constraints/callers before migration; map legacy container prospectively and preserve frozen snapshots/history |
| Details | Plain text; bounded server-side (proposed 2,000 characters, same as current safe checklist instructions); no executable formatting |
| Applicant track | Existing all/freshman/transferee/ALS semantics retained; use current canonical codes, not user-visible labels |
| Applicability | Always within selected track, or configured finite declaration conditions; never inferred from label/category |
| Mandatory when applicable | Existing mandatory flag; physical clearance requirement, not mandatory online upload |
| Allow online submission | Explicit opt-in; off means no new upload actions, not evidence deletion or waiver |
| Show optional upload on Apply | Valid only with online enabled; online=false/show=true rejects. UI disable sends both false in one audited save. No silent normalization of a contradictory request. |
| Sample | Optional private immutable sample reference, bounded caption and explicit publication/withdrawal; no applicant evidence effect |

Keep requirement cards familiar, with Document/Other text and distinct evidence statuses. Retain useful paper styling; Other uses a neutral item treatment rather than a user-facing Folder category. Do not redesign the shell or shared action kit. Keep primary action + overflow, keyboard/focus, touch targets, both themes and 320/390/768/1440px layouts.

## 3. Conditional applicability: finite contract

Authority: `../fixed-applicant-status-declarations/`, not the superseded form builder. It defines typed nullable attempt fields:
`indigenous_peoples_status`, `pwd_status`, `solo_parent_status`, `four_ps_status`; legal values `yes`, `no`, `prefer_not_to_disclose`, null. Read current source before integration; its HANDOFF records implementation evidence separately from policy/release approval.

Use an allowlisted code-owned registry of these four keys, types, labels and permitted `equals yes/no` operators. Staff selects one flat **ALL / ANY** group with one to four distinct field predicates; reject duplicate keys, unknown keys/operators, nested groups, arbitrary JSON expressions/JS and other field access. Empty condition means track-only applicability. New fields require a reviewed code registry change, not a generic form engine.

Track must match AND the declaration group must match. Use three-state evaluation:
- Explicit equal yes/no → true; explicit opposite yes/no → false.
- Null/unanswered or prefer-not-to-disclose → unresolved, never false disclosure or implicit yes/no.
- ALL: any false → false; all true → true; otherwise unresolved.
- ANY: any true → true; all false → false; otherwise unresolved.
- False track → not applicable regardless of declaration state; unresolved classification → unresolved.

Only true applicability displays an active conditional card on Apply. Unknown is neither Missing nor a Submit blocker. Re-evaluate submitted native facts at finalization; inapplicable staged files are skipped/accounted safely without rejecting valid intake. Unknown applicability for an OPTIONAL requirement never independently blocks clearance. Do not activate a new MANDATORY conditional rule until institutional non-disclosure disposition defines authorized actor, evidence and safe outcome without forcing disclosure, fabricating answers or silent waiver. Only provenance actually referenced by the expression is required; track-only needs no declaration snapshot, and false track overrides unknown declaration. Approved mandatory unknown handling must be enforced without changing existing physical Verified meaning.

Freeze policy revision, actual relevant field keys/value states, attempt version and applicable outcome in restricted requirement evidence. This is evidence provenance, not a second current-answer store. Do not use invented form publications or generic answer receipts. Corrections/import/amendments that change a predicate input mark the set stale or create a reviewed successor atomically under the existing attempt root; keep old uploads/inspections and confirmed-clearance reopening rules. Do not silently delete or retroactively reclassify evidence. Only authorized Registrar/document workflows may consume sensitive predicates/results; no generic lookup/export/Xiam disclosure.

Examples are synthetic, not institutional policy: track=transferee alone; track=all AND pwd_status=yes; track=freshman AND ANY of two explicit yes conditions. Never auto-create a certificate requirement just because a declaration exists.

## 4. Apply, receipts and My Application

Composition: existing native fields → four native declarations → document-owned Documents & Attachments → existing consent/Submit. No builder Preview or upload field inside a question schema.

Entry upload requires a server-owned bounded draft context, same institution/cycle and current requirement-policy revision, authenticated/session ownership, expiry, per-owner and physical quotas, CSRF and abuse controls. No ownership from applicant name/reference, localStorage or file UUID. Do not persist declaration values or file tokens in generic browser drafts. Specify ownership across login/logout/session regeneration before accepting bytes. Existing Submit duplicate-person detection is not idempotency.

Plan operation identity + normalized payload fingerprint + durable receipt/recovery intent. Byte staging is outside retried DB transactions; one short command binds eligible stable revisions to the exact new attempt/items and creates an outbox intent. Same authorized operation/payload replays its receipt; changed payload conflicts; duplicate identity does not disclose another receipt or redisclose one-time credentials. Expiry/cancel/finalize serialize on draft ownership, then the existing domain mutex → attempt root → children order. No physical bytes become unaccounted while recovery is uncertain.

At final Submit, validate form normally even if optional uploads fail or remain processing. A stale upload policy/context stops attaching that file, not an otherwise valid application; show a truthful warning and own-portal continuation. Keep required application fields and existing consent requirements unchanged. A successful application receipt must distinguish attached, pending, skipped/conflicted and failed optional files without claiming loss or success prematurely. Final exact app/attachment receipt recovery must not expose foreign objects or credentials.

My Application extends its existing document panel, not a second checklist. Own upload/view/replace are separately authorized; physical inspection controls stay staff-only. Replace creates an immutable successor; delayed processing/review of A cannot certify B. Samples do not satisfy items; uploaded/clean/reviewed never sets physical Verified. Confirmed clearance freezes ordinary evidence mutations; reopening is explicit/reasoned. Historical authorized replay returns original receipts without new effects after fresh authorization.

## 5. Minimum Files & Storage dependency (not the management workspace)

Implement in its separate owner and integrate before sample/applicant byte intake:
1. Opaque immutable asset/revision metadata for `applicant_evidence` and `catalog_reference_sample`, server-resolved owner/resource/scope/classification, one physical allocation.
2. Bounded private streaming to quarantine, actual PDF/JPEG/PNG content validation, checksum/checked write/readback, durable outcome and orphan reconciliation. No public disk/symlink/path payload or remote URL ingestion. Reject encrypted PDFs, SVG/HTML/Office/ZIP/HEIC and unsupported media with actionable guidance.
3. Required parser/scanner/derivative steps fail closed; pending/error/skip/oversize is not clean. Safe image/PDF derivative viewer only; no unsanitized original inline. Sample caption/title stays document-owned.
4. Generation-fenced capacity reservations for originals/quarantine/superseded/preview/temp objects; cancellation/expiry fences late producers before releasing only proven-absent capacity. Present/uncertain bytes stay charged. Measure physical headroom independently of logical ceilings.
5. Fresh owner-authorized byte/preview delivery, typed denied/conflict/capacity/processing/unavailable results and required access audit. Stream/read claims participate in lifecycle protection.
6. Reference/hold/read/destruction serialization and reverse provenance for derived/temp copies, even without cleanup UI. Preservation-only holds do not themselves revoke authorized reads. No evidence destruction until approved retention/hold authority; no unbounded draft accumulation.
7. Paired DB+file+required-key recovery proof in disposable storage before evidence acceptance is enabled. No DB-only or named-volume recovery claim.

Existing `MediaStorageLifecycle` is checked-write pattern evidence, not a completed bounded/quota/evidence service. Do not copy its full-string buffering or best-effort displaced-file deletion into this feature. No Spatie/Uppy install is approved by planning. Prefer existing framework and native file control; any added processor/library needs license, runtime and resource proof.

## 6. Named gates and decisions—close once, record evidence

| Gate | Owner / required output | What it blocks |
|---|---|---|
| Field and condition permission | Registrar/privacy authority + document implementer: exact GF-21 keys, institution/office/cycle/attempt purpose and disclosure rules; restricted snapshot access | Sensitive applicability reading/mutations |
| Upload/sample grants | Exact catalog sample, own applicant upload/read/replace, staff copy review/delivery decisions; existing view/verify flag is not upload authority | Affected endpoints |
| Collection authority | Published policy coverage for pre-submit file persistence, abandonment, staff/import channels; no invented legal checkbox | Real byte collection |
| Ownership/replay | Formal design's concrete session-bound draft/stage/app-operation/receipt protocol plus approved expiry/abuse limits and collection authority; existing credentials handoff retained | Entry upload; portal does not substitute for full scope |
| Resource/processing | Measured runtime and approved numeric bytes/count/pages/pixels/time/concurrency/output/aggregate/headroom/expiry, parser/scanner/view strategy and outage operator | Accepting/processing bytes |
| Retention and samples | Publication/non-real-content attestation, historical withdrawal visibility, draft/superseded/derivative retention/holds and cleanup/recovery rules | Sample/evidence lifecycle |
| Declaration non-disclosure | Approved handling of unresolved applicability at clearance; never force disclosure as workaround | Clearance for affected unresolved cases |

Implementation may start unaffected catalog/condition work only after its authority/source contracts are complete; do not invent remaining policy or present the entire feature ready while these gates remain open. Real release, installation, migrations and shared/public seed/reset are separate authorizations.

## 7. Junior execution and acceptance

Use the owning formal `tasks.md` focused unchecked phase for exact order, source mappings, symbols, schema and tests. `DOCUMENT-SUBMISSION-TASKS.md` is a navigation/acceptance checklist, not a second queue. Finish complete entry + portal + staff journeys; don't stop at scaffolding or silently drop entry.

Acceptance must prove: existing off/default behavior; catalog stale edits and historical category preservation; Document/Other details and safe sample thumbnail/view/failure; all conditional true/false/unresolved combinations; no implicit disclosure or auto-obligation; no browser-only enforcement; optional failed upload does not block Submit; same attempt portal lineage; foreign ID refusal; A/B replacement isolation; expired ownership and lost response; quota/late-writer races; root confirmation/correction/finalize races; current physical clearance predicate unchanged; native field values absent from generic logs/export/provider contexts. Focused backend/frontend tests plus actual isolated compiled desktop/mobile staff/applicant workflows, independent integration review and paired recovery proof. No application checks were run by this plan.

At implementation completion only: record actual guarded synthetic staff/applicant credentials, seed/recreate commands, initial state and URLs in HANDOFF; never reuse stale public credentials or reset shared data. Separate publication approval follows acceptance; creating files or passing OpenSpec validation is not activation.

## 8. Exact current source map for the junior implementer

This read-only inventory is source evidence, not proof of runtime behavior. Planned interfaces in formal design are not existing symbols.

| Cut | Existing files/symbols to extend, not duplicate |
|---|---|
| Catalog/schema/category | `system/app/Models/Foundation/IntakeRequirement.php` constants `KIND_DOCUMENT`, `KIND_CONTAINER`, `KINDS`, `kindOptions()`, `scopeForTrack()`; no category enum. `system/database/migrations/2026_09_20_100001_create_intake_requirements_table.php`; ledger migration `2026_10_07_100003_create_admission_attempt_requirement_ledgers_table.php`. There is NO catalog Details column yet. |
| Catalog Requests/Actions/projection | `Http/Requests/Setup/{StoreIntakeRequirementRequest,UpdateIntakeRequirementRequest,SetDocumentRequirementActiveRequest,ListDocumentRequirementsRequest}.php`; `Http/Controllers/Setup/IntakeRequirementController.php`; `Setup/Actions/{CreateDocumentRequirement,UpdateDocumentRequirement,SetDocumentRequirementActive}.php`; `Setup/Queries/ListDocumentRequirementsQuery.php`. Paths relative to `system/app/`. |
| Existing catalog routes/UI | `system/routes/web.php` named `setup.requirements{,.create,.store,.edit,.update,.toggle-active}`; `resources/js/Pages/Setup/Requirements/{Index,Create,Edit,RequirementForm}.svelte`. Preserve this route family and existing Create/Update actions; any planned policy helper must join their single atomic save, not establish a second editor/write authority. |
| Category callers | `Components/Admission/{DocumentRequirementCard,DocumentRequirementsPanel}.svelte`; `Pages/Admission/{Create,Confirmation}.svelte`; `Pages/Applicant/AdmissionClearance.svelte` and catalog list/form. All under `system/resources/js/`. New definitions accept document/other; existing container reads as Other in active presentation; frozen raw value is preserved and historical provenance remains explainable. |
| Checklist/clearance | `Admission/Actions/{EnsureAttemptRequirementChecklist,InitializeAttemptRequirementSet,VerifyAdmissionAttemptDocument,BulkVerifyAdmissionAttemptDocuments,RecordRequirementInternalNote,RequestAdmissionDocumentCorrection}.php`; `Admission/Support/{AttemptRequirementChecklistBoundary,AdmissionClearanceReadiness}.php`; `Admission/Queries/AttemptRequirementChecklistQuery.php`; `Admission/Actions/ConfirmAdmissionClearance.php`. Current `documents_reconcile=false`: reviewed reconciliation needs a real implementation, not a flag flip. `allMandatoryVerified()` requires a nonempty current set and physical verification. |
| Native Apply/credential handoff | `Admission/Actions/SubmitAdmissionAttempt.php`, `Http/Requests/Admission/SubmitAdmissionRequest.php`, `Http/Controllers/Admission/ApplicantApplyController.php`; `Admission/Queries/IntakeRequirementsForApplicantQuery.php` currently only confirmation guidance, not an Apply upload projection. GET/POST `/apply` in `system/routes/web.php`; `Pages/Admission/Apply.svelte`. Current Submit has no payload-bound idempotency receipt; credentials are one-time flash/session values. |
| Own portal | `Http/Controllers/Applicant/ApplicantPortalController.php::applicationShow()`, `Admission/Support/ApplicantScope.php::attemptBelongsToUser()`, `AttemptRequirementChecklistQuery::forApplicant()`, `Pages/Applicant/MyApplication.svelte` passes `readOnly=true`. Do not change this into inspection-write permission; add separate own-file capabilities/actions. |
| Fixed fields/correction | `Admission/Enums/ApplicantStatusDeclarationResponse.php`, `Models/Admission/AdmissionAttempt.php`, migration `2026_10_24_120000_add_fixed_status_declarations_to_admission_attempts_table.php`. Review `SubmitAdmissionAttempt`, `PunchInAdmissionAttempt`, `CreateAdmissionAttempt`, `CorrectAdmissionAttempt`, `AmendPendingAdmissionAttempt`, `ResubmitApplicationCorrection`, `AuthorizeAcceptedAdmissionAmendment` and staged import writers. Current audits are not a complete immutable before/after declaration ledger; capture restricted applicability evidence at the document boundary and atomically invalidate/reconcile on relevant changes. |
| Current authorization evidence | Catalog: `CapabilityCatalog::REGISTRAR_REQUIREMENTS_MANAGE` or `SETUP_INSTITUTION_MANAGE`; checklist view: `REGISTRAR_APPLICATIONS_VIEW` or `REGISTRAR_ENROLLMENT_ELIGIBILITY`; physical mutation: `REGISTRAR_DOCUMENTS_VERIFY`. These are existing functions ONLY, not approved sample/upload/review grants. Applicant grants currently contain no document upload/read key; exact extension requires GF-21 decision. |
| Storage reuse evidence | `Support/Media/{MediaStorageLifecycle,ImageProcessor,ImagePolicy,ImageThumbnailScaler,PdfThumbnailRasterizer}.php`; `config/filesystems.php`, `compose.yaml`. Existing GD/Poppler helpers and transport limits do not establish approved document scanning or resource policy. PdfThumbnailRasterizer is page-one thumbnail only, not multipage document validation/view. |

Track resolution lives in `AttemptRequirementChecklistBoundary::currentTrack()` with `new`/`freshman` alias handling and canonical `als` (ALS is the display label). Reuse its resolver; do not implement a second client-derived track classifier.

Lock evidence: confirmation takes `AssignmentPlanningMutex::DOMAIN_QUOTA` then the attempt; checklist writers share `AttemptRequirementChecklistBoundary::lockAttempt()` row locking, not a universal existing advisory mutex. Before implementation, specify and test one global reservation/draft → required domain mutex → attempt root → children order; do not acquire catalog locks in the opposite order across submit/reconciliation. Catalog policy/sample edits remain prospective and lock their own revision without modifying old attempt rows.

Reuse focused test conventions under `system/tests/Feature/`: `Setup/DocumentRequirementManagementTest.php`, `SpaceKindAndIntakeRequirementsTest.php`, `Admission/ApplicantStatusDeclarationsTest.php`; discover actual current paths for `DocumentVerificationLedgerTest`, `BulkDocumentVerificationTest`, `RequirementInternalNoteTest`, `AdmissionDocumentCorrectionRequestTest`, `AdmissionClearanceDomainTest`, `AdmissionFlowTest`, `ApplicantAccessTest`, `PublicIntakeAuthorityTest`, `ApplicantSubmissionGuidanceTest`, `AdmissionRouteBindingTest` and `ConfirmationSlipPrintTest`. Existing helper unit tests prove helper behavior only, not uploads.

## 9. Isolated implementation execution contract — 2026-10-25

Execution status: in-progress. Founder approved this execution contract on 2026-10-25 after approving isolated scanner setup and synthetic-development policy. Baseline commit: `0f67eafef4580f89c0816019907ffb4ff49cb057`. This section supplements, not replaces, formal document tasks 17.3–17.11 and the focused storage slice.

### Confirmed development authority

The founder explicitly approved isolated ClamAV setup and compatibility/resource proof, reusing Poppler/GD. The founder also approved §17.2 handoff values as development policy, including session-owned anonymous staging. These approvals permit synthetic development only; they do not establish institutional privacy approval, real-data collection, public activation, or permission to reset shared databases or delete existing files.

<frozen-after-approval reason="human-owned implementation intent">

### Intent

Complete one user journey: staff configure a requirement and safe sample; an applicant optionally uploads during Apply, submits once, then views/replaces the same attempt's documents; authorized Registrar staff review the exact digital revision separately from physical verification.

### Boundaries

Always preserve current native layout, catalog Index/Create/Edit, own-record privacy, physical clearance rules, immutable history and optional no-file submission. Files & Storage owns private bytes, reservations, processing and recovery. Document Requirements owns meaning and access. One integration owner serializes Apply, portal, controllers, request/action callers and routes; unrelated work remains untouched.

Use the stated development limits: PDF/JPEG/PNG, 5 MB/file, 10 PDF pages, 200–4096px image dimensions, 10 selected files and 25 MB total selected originals per draft, 24-hour lifetime/2-hour idle timeout, two streams/session, and 30-second processing deadline. Internal capacity separately reserves originals, retained predecessors, derivatives and temporary output; it is not the 25 MB selection allowance.

Ask first for additional dependencies beyond approved ClamAV, destructive cleanup, shared/public schema/data operations or deployment. Institutional consent text, production quotas/reserves, retention approval and off-volume recovery remain release prerequisites.

Never add generic upload questions, another form/catalog/print queue, broad storage dashboards, a scanner stub, public evidence URLs, real-applicant samples, automatic physical verification or a portal-only substitute for Apply.

### I/O and edge cases

| Given state | When | Required behavior |
|---|---|---|
| Applicable online-enabled item and authorized draft | Clean bounded bytes stage and Submit commits | One attempt, exact frozen item and immutable submission; safe receipt |
| No upload, expired draft, stale policy, inapplicable item, scanner outage or quota refusal | Otherwise-valid Submit | Application commits once; typed attachment outcome, no fabricated clean file |
| Invalid form/consent or same operation with different normalized payload | Submit | Ordinary validation/conflict; attachment failure does not mask it |
| Foreign/revoked/session-switched identity | Stage, read, replace or review | Denial before metadata/bytes; UUID alone grants nothing |
| Revision B replaces A | A's processor/reviewer finishes late | No certification of B; A and its review remain historical |
| Active reader/reference/hold or uncertain late writer | Expiry/reclamation | Serialize and fence; preserve protected/uncertain bytes and accounting |
| Sample withdrawn or clearance confirmed | New delivery/mutation | Respect current audience/withdrawal and clearance freeze; preserve history |

</frozen-after-approval>

### Code map and execution order

1. `system/compose.yaml` remains the shared runtime contract. Use the dedicated **standalone** `system/compose.document-submission.yaml` for the opt-in isolated app/PostgreSQL/scanner, private storage and separate recovery target; do not merge the two Compose files or use shared app storage/database. The scanner image is pinned. Measure actual mounts and memory before selecting disposable budgets; refuse stale/insufficient capacity instead of relaxing safety for the nearly-full host.
2. `system/config/` and `system/app/Support/Media/`: implement the storage owner's bounded stage/read/finalize/reservation/lifecycle seam using Flysystem, Poppler/GD and real ClamAV; retain processor/signature provenance. New `system/database/migrations/` define durable reservations/generations, immutable objects, reference/hold/read claims and recovery records with constraints.
3. `system/app/Admission/Actions/`, `Support/`, `Queries/`, models and additive migrations: draft/stage/application receipts, same-attempt submissions/reviews, sample revisions and exact lineage; integrate current set initialization/reconciliation and all declaration/classification writers.
4. `system/app/Authorization/CapabilityCatalog.php`, corresponding capability definitions, document FormRequests/controllers and `system/routes/web.php`: fresh scoped grants and native Inertia endpoints, including session-owned anonymous draft authority distinct from authenticated applicant ownership.
5. `system/resources/js/Pages/Setup/Requirements/RequirementForm.svelte`, `Admission/Apply.svelte`, `Applicant/MyApplication.svelte` and existing document card/panel components: sample controls, native optional upload section before consent, same-attempt replace/history and exact-copy review. Keep consent-before-staging and final-submit revision checks separate.
6. `system/database/seeders/` and affected tests: guarded fictional fixtures; direct Action/HTTP boundaries, PostgreSQL races, actual scanner clean/infected/unavailable outcomes and compiled browser journeys. Run paired synthetic DB/object restore and missing/corrupt-object reconciliation before claiming recovery.

### Acceptance and verification

- Given an isolated fictional intake, when staff configure a sample and the applicant completes Apply → Submit → My Application → replacement → staff review, then the entire journey works at desktop/mobile sizes, without crossing attempts or changing physical verification.
- Given concurrent expiry/finalize/replace/confirm operations, when transactions race, then exact receipts, versions, fences and retained evidence remain consistent.
- Given paired synthetic backup, when restored into a separate disposable target, then checksums, ownership, holds and references reconcile; missing/corrupt bytes explicitly fail recovery.
- Run affected Pest files through isolated Compose, affected Vitest files, scoped Pint and production build; inspect actual Chromium surfaces and recent logs. Independent review follows integrated changes. Update both owner handoffs/tasks and master checkpoint only with observed results.

### Spec change log

Initial continuation contract; no implementation completion or runtime acceptance claimed.

## 10. Founder-authorized public synthetic demonstration release

The founder requested granular commits and live NEXIAM, then explicitly selected full upload readiness rather than a partial uploads-disabled release. The founder confirmed **Synthetic demonstration only**: current live records are demonstration/synthetic data, must be preserved, and the public flow must not invite real personal documents. This authorizes a clearly labelled public synthetic demonstration, not institutional real-applicant collection or production legal/retention approval.

Use a dedicated persistent demo project/database `document_submission_demo`, not the shared `nexiam_public_ispsc_20261016` database. Clone the existing synthetic records and associated storage without reset/reseed or ID/history rewriting. Stage privately, verify paired DB/object/key recovery and preservation counts, then replace only the canonical NEXIAM HTTP origin at the existing host port. Keep the former origin/data available for guarded rollback; do not restart the unrelated tunnel or other application services.

Public document mode requires the explicit public-demo flag, the existing synthetic opt-in and the exact dedicated database. The original shared public database remains denied even if flags are misconfigured. Apply and every document picker must conspicuously say demonstration-only/no real personal documents. Publish an exact versioned synthetic-demo privacy notice through existing approved Actions; keep ordinary consent and physical clearance predicates unchanged.

Provision persistent app storage, PostgreSQL data and ClamAV signatures on a private network, with no scanner/database ports exposed. Reuse the pinned approved ClamAV image. Use conservative measured demo quotas/reserve, existing bounded format/processing policies, scoped Registrar/applicant grants, and a document-only maintenance process. Paired protected backup/restore must be demonstrated on this actual topology; same-host demo recovery is not off-host institutional durability or an RTO/RPO promise.

The current observed asset baseline must be captured and preserved, even if its earlier activation provenance is incomplete. Never roll back to an obsolete manifest. Build a fresh exact candidate, preserve unrelated incumbent behavior and assets, and record granular commit IDs, source/asset hashes, preservation vectors, actual public synthetic journeys and rollback steps. Do not copy private seed credentials or run private demo seeders against the cloned public dataset.

Real-data activation, broad Storage & Records/family adoption and the registered-source applicability builder remain outside this release.

### Founder correction — local chooser is not server collection

The current request supersedes historical task19.2 only for **local file selection**. Keep native declarations → Documents & Attachments → existing bottom consent → Submit. Do not disable the file chooser merely because the later agreement is unchecked. Retain chosen Files only in component memory with explicit not-uploaded state and local replace/remove; no draft, staging or file-byte transmission follows selection before assent. Once the existing agreement is explicitly accepted, release current eligible choices through the existing serialized staging flow. Recheck current assent after asynchronous draft setup and before sending bytes; preserve uncertain retry identity and best-effort/no-file submission. This does not approve another policy, automatic consent, changed server collection authority, browser persistence or photo printing. See tasks §20 and the matching local-choice scenarios.

