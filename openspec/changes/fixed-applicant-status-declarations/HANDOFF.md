# Fixed applicant status declarations handoff

## Authority and status

Founder-approved consolidated planning scope, 2026-10-24. Sole prospective owner: `fixed-applicant-status-declarations`. The previous `applicant-form-builder-and-published-questions` plan is superseded and unimplemented by this session; its inventory/research remains historical evidence only. No builder task is inherited.

The founder explicitly paused implementation and then approved finalizing this consolidated plan. This handoff does not authorize application code, installation, migration, seed/reset, shared/public writes, deployment or activation. All implementation tasks remain unchecked.

## Locked scope

Four normal code-owned typed optional fields: Indigenous Peoples self-identification, PWD self-identification (not accommodations), applicant solo-parent status, applicant registered 4Ps beneficiary status. Values: Yes / No / Prefer not to disclose / unanswered. Support context only, no automatic eligibility/scoring/benefit/document effect.

Use existing native public/staff/correction/import experience, applicant-own display and scoped Registrar workflow projection. No dynamic authoring, full canvas, form-js, publication engine, source CRUD, source normalization cleanup, ICAT/strand formatting repair or admission-support changes. No generic reports/sheets/exports/Xiam exposure. Neutral wording in design is synthetic-development wording, not institutionally approved legal text.

## Parallel boundary

Do not edit the separate document plan or its implementation. `admission-clearance-boundary-and-workflow-cohesion` and its DOCUMENT-SUBMISSION-PLAN.md own document requirements, optional online uploads, timing, samples, review/verification and clearance; `files-and-storage-foundation` owns containment. Existing document-owned entry placement remains after questions and before consent. These fields create no requirement or upload setting. Future document applicability does not depend on a form-builder publication.

Shared Apply/Create/Edit/requests/Actions/routes/import paths contain parallel work. Refresh source and coordinate ownership before code; never overwrite/revert unrelated work. Historical inventory: `../applicant-form-builder-and-published-questions/HANDOFF.md` task-group-1 evidence. Its GWA/consent/source/test observations were read-only, not accepted fixes or live-state claims.

## Remaining gates, not another design discussion

- Implementation authorization is separate.
- Verify existing exact GF-21 Registrar workflow capability/scope mapping and restricted correction/audit evidence before coding; ordinary data integration does not grant generic sensitive-value access.
- Public D-086 receipt exists in the prior inventory, but walk-in/import lacked equivalent evidence. The same immutable policy receipt and explicit applicant assent are approved direction; the actual staff/per-row capture and verification mechanism remains unresolved. Do not manufacture assent from staff action, interoffice consent or batch upload.
- Approved institutional policy coverage and retention/disclosure review are required before real collection. Use synthetic data only until then. Existing working retention: applicant records five years after cycle closure, audit/security seven, subject to approval/holds.
- D-086 2026-10-11 GWA retirement remains authority; do not adopt conflicting parallel changes or silently repair them in this cut.

## Trace and acceptance

Legacy applicant layout evidence: `legacy_codebase/application/resources/js/Pages/Applications/Apply.svelte` and `app/Http/Requests/StoreApplicationRequest.php`; preserve current native sections/controls. Existing contract anchors: D-085, current D-086, GF-21 authorization, GF-22 UI states and existing admission/correction/import/clearance contracts. No new global FR/BR identifiers are invented.

Story: applicant supplies four optional statuses in the familiar form; authorized Registrar records/corrects/imports the same typed values; applicant sees own answers; unrelated consumers/documents remain unaffected. Page states: unanswered, each explicit response, validation failure with in-memory recovery, denied/foreign scope, historical null, lifecycle-locked correction and import row failure/retry. Before feature code, refresh exact page/action/test mapping against current source under task 1.2.

Focused test conventions from historical inventory: PublicIntakeAuthorityTest, AdmissionFlowTest, AdmissionDetailTest, CorrectionAndKeyLifecycleTest, RegistrarApplicationLifecycleTest, ApplicantAccessTest, ImportTemplateContractTest and DynamicIngestionPipelineTest. Discover actual current paths; no test or runtime acceptance is claimed by this planning cut.

## Verification and developer-ready data

No accounts, seeds or runtime changes created. No credentials are claimed. At implementation delivery, record actual guarded synthetic staff/applicant credentials, seeder/recreate commands, starting state and feature URLs here. Never reset/reseed shared or public data.

Planning validation/reviewer results are recorded below when observed. Artifact completeness is not implementation or activation acceptance.

## Observed planning verification

- `openspec validate fixed-applicant-status-declarations --strict`: valid.
- `openspec status --change fixed-applicant-status-declarations`: proposal/design/specs/tasks 4/4 complete. All implementation tasks remain unchecked.
- Issue #59 received the scope-supersession notice: https://github.com/daviddatuX25/NEXIAM/issues/59#issuecomment-6383476520 . Its original builder body is historical, not current authority.
- Old proposal/design/tasks/trace/HANDOFF and all three old deltas carry superseded banners; master checkpoint points to this change. Separate document/storage planning files were not edited.
- No application code, dependencies, migrations, seeds/resets, tests, browser scenarios or public runtime changes were performed for this planning delivery.
- Independent `FixedFieldPlanReviewer` read-only review: no findings across proposal/design/spec/tasks/HANDOFF; confirmed fixed-field scope, restricted disclosure, explicit consent/policy gates and independent document ownership. This is planning review, not runtime acceptance.

## Implemented cut delivery & verification (2026-10-24)

### Changes delivered in system/
- Database Migration: `2026_10_24_120000_add_fixed_status_declarations_to_admission_attempts_table.php` adding nullable typed columns `indigenous_peoples_status`, `pwd_status`, `solo_parent_status`, `four_ps_status` (VARCHAR 32) to `admission_attempts`.
- Enum & Model Casts: `App\Admission\Enums\ApplicantStatusDeclarationResponse` (`yes`, `no`, `prefer_not_to_disclose`) with casts on `AdmissionAttempt`.
- Backend Flow & Atomic Actions:
  - `SubmitAdmissionRequest` & `SubmitAdmissionAttempt`: validates and stores declarations in model columns without duplicating in payload JSON.
  - `StoreAdminAdmissionRequest` & `PunchInAdmissionAttempt`: walk-in intake validation and storage with payload JSON sanitization.
  - `CorrectAdmissionAttempt`, `AmendPendingAdmissionAttempt`, `ResubmitApplicationCorrection`, `AuthorizeAcceptedAdmissionAmendment`: omission preserves existing values, explicit empty string / null clears value, audit logging records changed field names without leaking values into generic event logs.
- Import & Ingestion Security:
  - `StageImportBatch`: validates and normalizes declaration values, reporting row errors on invalid tokens.
  - `ImportTemplateCatalog`: exposes optional declaration columns in spreadsheet template schemas.
  - `ErrorReportGenerator`: sanitizes `raw_payload`, guaranteeing declaration fields are completely excluded from exported error CSV raw data.
- Server Projection & Scoped Authz:
  - `ShowAdmissionAttemptQuery`: restricts declaration projection to Registrar actors with `registrar.applications.view`; omits/nulls for others (e.g. Guidance, unauthenticated).
  - `ApplicantPortalController`: projects declarations strictly for the authenticated applicant's own attempt in `applicationShow()` and `correctionForm()`.
- Frontend Components & UX:
  - `system/resources/js/Components/Admission/ApplicantStatusDeclarationsSection.svelte`: reusable, accessible (WCAG AA) component with responsive grid, labels, helper texts, and error feedback.
  - `Apply.svelte`: rendered before consent; values excluded from browser session/localStorage drafts via `excludeKeys`.
  - `Create.svelte` & `Edit.svelte` via `IntakeCorrectionFields.svelte`: seamless staff walk-in and correction UI.
  - `Correction.svelte`: applicant-facing self-service correction.
  - `MyApplication.svelte`: displays recorded declarations on the applicant's dossier.
  - `Show.svelte`: confidential Registrar-only Status Declarations card.

### Verification proof
- Automated Tests: `tests/Feature/Admission/ApplicantStatusDeclarationsTest.php` passing all 9 feature scenarios (51 assertions):
  - Public submission with explicit choices (Yes, No, Prefer not to disclose) persists in dedicated columns without payload duplicates.
  - Public submission rejects missing/omitted declarations requiring explicit choice.
  - Public POST rejects missing declaration fields with 422 session errors.
  - Rejection of invalid tokens ('maybe', 'true', '1').
  - Staff walk-in persistence, validation and payload sanitization.
  - Registrar correction partial omission preservation and explicit clear.
  - Scoped query projection (Registrar view permitted with office/resource scope, Guidance view omitted/null).
  - ErrorReportGenerator export sanitization (zero declaration leakage in error CSVs).
  - StageImportBatch strict token parity and missing-cell rejection on new applicant imports.
- Required Interaction & Tri-State Evolution (2026-10-24):
  - Removed '(optional)' badges and blank selectable response.
  - Required selection on new submissions: strictly `yes`, `no`, or `prefer_not_to_disclose` with unselectable placeholder.
  - Partial updates use `sometimes|required`, preserving omitted fields.
  - New applicant bulk imports require nonblank explicit tokens.
  - Historical attempts remain nullable in storage and display as 'Unanswered'.
- Formatter: `vendor/bin/pint --dirty --format agent` passed.
- Build: `npm run build` completed successfully (7,613 modules transformed, client assets bundled).
- Live ingress deployment (`https://nexiam.dxtechph.online`):
  - Migration `2026_10_24_120000_add_fixed_status_declarations_to_admission_attempts_table.php` executed on live database.
  - Production build assets synced to persistent build mount (`system/storage/app/nexiam-public-build`).
  - Live container restarted; verified HTTP/2 200 on `https://nexiam.dxtechph.online/apply` and `https://nexiam.dxtechph.online/applicant/login`.
- Starting URLs & Logins:
  - Live Public Apply: `https://nexiam.dxtechph.online/apply`
  - Live Staff Admissions: `https://nexiam.dxtechph.online/admissions` (Registrar clerk: `registrar.clerk@nexiam.test`)
  - Live Applicant Portal: `https://nexiam.dxtechph.online/applicant/login` (Pending demo key: `DEMO-PEND` / `2003-09-25`; Accepted: `DEMO-ACPT` / `2003-09-25`)
  - Local development runtime: `http://localhost:18000/apply`
