# Admission Clearance Boundary and Workflow Cohesion Traceability

**Status:** ACTIVE PLANNING TRACEABILITY MATRIX  
**Change Directory:** `openspec/changes/admission-clearance-boundary-and-workflow-cohesion/`  
**Foundational Authority:** Founder decision (2026-10-07), BR-026, FR-001/003/004/008–019/028–033/062/084/085, GF-04/05/06/19/20/21/22/23, D-089/D-090/D-091/D-092/D-093.

---

## 1. Executive Summary & BR-026 Lifecycle Boundary

### Founder amendment — 2026-10-19

The confirmation-only endpoint supersedes physical sheet issue in the older trace below. Disposition: **REJECT** the extra active sheet-handoff operation; **PRESERVE** original receipts as immutable history; **PRESERVE** clearance prerequisites/GF-21/BR-026, program acknowledgement/reservation and reasoned reopening. Staff list/detail, applicant Home/clearance, academic lists and funnel/report projections end at current confirmed clearance. Requirements and tests: endpoint spec “Confirmation completes the journey”, “Reopened records are not complete”, “Retired issue endpoint”; Registrar/applicant frontend transition tests and existing domain/consumer backend suites. No new legacy layout is invented: preserve the existing Registrar list/detail and applicant status surfaces, simplify only terminal presentation.

### 1.1 Corrected BR-026 Endpoint Definition
The founder established on 2026-10-07 that NEXIAM manages the applicant admissions pipeline through **Admission Clearance Confirmation** and physical **Enrollment Sheet Issue**. External university enrollment (tuition calculation, fee payment, course registration/enlistment, block section allocation, SIS matriculation, and long-term academic transcripts) is performed in external university systems and is **explicitly outside NEXIAM's system boundary**.

```text
[ NEXIAM ADMISSIONS BOUNDARY ]                                 [ EXTERNAL UNIVERSITY SIS ]
Application -> Exam -> Results -> Consultation -> 
  Registrar Document Verification & Clearance Confirmation -> 
  Physical Enrollment Sheet Issued ===========================> Tuition / Registration / Class Lists
```

### 1.2 Retirement of Legacy Enrollment Stamps
- The prospective operations for stamping `enrolling` and `enrolled` (`StampAttemptEnrolling`, `StampAttemptEnrolled`, `ReverseEnrollmentStamp`, and the HTTP controller `EnrollmentStampController`) are **retired** from prospective workflows.
- `EnrollmentStamp` database records and historical execution receipts are **preserved strictly as immutable historical evidence**. They are never retyped or aliased as admission clearance.
- Legacy stamped attempts default to **Legacy history-only**; clean legacy cases display labeled external-enrollment records and require explicit reviewed operational disposition before any new writes.
- The former D-090 paper-finalized quota override (allowing paper enrollment to bypass capacity) is retired from new operations. A confirmed clearance pins the admission program and maintains the existing FCFS selection reservation without creating duplicate quota commitments.

---

## 2. GF-21 CapabilityAuthorizer Mapping

Under the GF-21 capability security model, all authorization decisions are mediated by `CapabilityAuthorizer` using explicit application capability keys with caller and resource scope evaluation. **No role middleware, generic role checks, or Spatie role strings are used as authorization gates.**

| Capability ID | Application Capability Key | Granted Staff Scopes | Explicit Denials | Resource Scope & Enforcement Preconditions |
|---|---|---|---|---|
| **CAP-052** | `registrar.admission.clearance.confirm` | Registrar Lead / Admin (`OFFICE`), Registrar Clerk (`OFFICE`) | Registrar Support Staff (`DENY`), Guidance staff, Program Head / Academic staff, Applicant, Super Admin (except break-glass) | Active cycle; matching institution; target `AdmissionAttempt`. Evaluates exact prerequisite vector: accepted application, verified conduct/score evidence, released/issued result, acknowledged selected program, all mandatory applicable documents verified, and zero unresolved/conflicted required follow-ups. Appends immutable `AdmissionClearanceReceipt`. |
| **CAP-053** | `registrar.admission.clearance.reopen` | Registrar Lead / Admin (`OFFICE with mandatory reason`) | Registrar Clerk (`DENY`), Registrar Support Staff (`DENY`), Guidance staff, Program Head, Applicant | Active cycle; matching institution; cleared `AdmissionAttempt`. Requires non-empty audit reason (`min:5, max:500`). Appends reasoned revocation `AdmissionClearanceReceipt`. Preserves historical confirmation and handoff records; unfreezes prerequisite records for legitimate corrections. |
| **CAP-054** | `registrar.documents.verify` | Registrar Lead / Admin (`OFFICE`), Registrar Clerk (`OFFICE`), Registrar Support Staff (`OFFICE` delegated counter intake subset) | Guidance staff, Program Head, Applicant (`OWN` portal view is read-only safe instructions), Super Admin | Active cycle; target `AdmissionAttempt`; frozen per-attempt requirement set. Verifies physical documents against active all+track requirements (`Verified`, `Deficient`, `Missing`). Blocked when clearance is confirmed (requires reopen first). |
| **CAP-055** | `registrar.follow_up.verify_paper` *(or `registrar.admission.follow_up.verify_paper`)* | Registrar Lead / Admin (`OFFICE`), Registrar Clerk (`OFFICE`) | Registrar Support Staff (`DENY`), Guidance staff, Program Head (`PROGRAM` scope resolves digitally via `program.head.follow_up.resolve`), Applicant | **POLICY-GATED HOLD.** Disabled until physical specimen and approved endorsement policy are provided. Verifies physical countersigned result sheet. Attributes claimed academic signatory separately from verifying Registrar. Discrepancies block clearance as follow-up conflicts. |
| **CAP-056** | `registrar.enrollment_sheet.issue` *(or `registrar.admission.sheet.issue`)* | Registrar Lead / Admin (`OFFICE`), Registrar Clerk (`OFFICE`), Registrar Support Staff (`OFFICE` counter handoff duty) | Guidance staff, Program Head, Applicant, Super Admin | Active cycle; target `AdmissionAttempt`. Requires active confirmed clearance (`AdmissionClearanceReceipt` confirm operation). Records physical enrollment sheet serial/reference and issuing verifier. Does not assert external enrollment. |

---

## 3. Story Traceability Matrices (AC-S01 to AC-S05)

### AC-S01: Applicant Truthful Progress & Portal Boundaries
- **Scope & Anchors:** FR-029, FR-062, E2-S05, E2-S06, BR-026.
- **Summary:** The applicant portal truthfully displays admission progress without claiming external university enrollment or exposing unissued scores/internal staff reasons.

| Dimension | Specification & Trace Contract |
|---|---|
| **Legacy Behavior** | `legacy_codebase/application/resources/js/Pages/Applications/Show.svelte` and `ApplicationController.php` exposed simple string statuses (`pending`, `approved`, `rejected`) and mixed academic tracking with application intake. Unverified assumptions allowed applicants to assume acceptance implied complete enrollment. |
| **Greenfield Disposition** | `ApplicantPortalProjection` projects four distinct admission states: `Admission checks outstanding`, `Ready for admission clearance`, `Admission clearance confirmed`, and `Enrollment sheet issued`. Clearly states: *"External university enrollment (subjects, registration, fees) is not managed in NEXIAM."* Retired: any "Start enrolling" or "Enrolled" badges. |
| **Page & State Model** | Svelte 5 runes in `resources/js/Pages/Applicant/Portal.svelte` and `resources/js/Pages/Applicant/ProgramChoice.svelte`. Page states: `checks_pending` (documents or assessment outstanding), `ready_for_clearance` (awaiting Registrar visit), `clearance_confirmed` (shows clearance confirmation receipt and instructions for counter handoff), `sheet_issued` (displays sheet issuance details). Selection locking derives from confirmed clearance receipt. |
| **Authorization (Authz)** | Authenticated Applicant (`ACT-01`), `OWN` scope via session principal. Grants: `applicant.program.select`, `applicant.exam.slots.view`, `applicant.exam.slot.reserve`. Excludes internal custody details, deficiency internal notes, unreleased raw scores, and confidential counselor remarks. |
| **Transaction Boundary** | Read-only projection queries (`ApplicantPortalQuery`, `ApplicantProgramChoiceQuery`). Choice submission handled by `SelectApplicantProgramChoice` under `AssignmentPlanningMutex::DOMAIN_SELECTION` and attempt lock. Re-evaluates clearance freeze: cannot change choice if clearance is confirmed. |
| **Audit & Evidence** | `audit_events` logged for portal access, program selection acknowledgment, and clearance confirmation view. Access history available to applicant via `notices_access_history`. |

---

### AC-S02: Registrar Checklist, Clearance Confirmation & Enrollment Sheet Issue
- **Scope & Anchors:** FR-003, FR-004, BR-026, GF-21, GF-22.
- **Summary:** One unified Registrar document checklist and admission clearance checker; explicit confirmation pins applicant and program; physical enrollment sheet handoff recorded separately; reasoned reopening for authorized repairs.

| Dimension | Specification & Trace Contract |
|---|---|
| **Legacy Behavior** | `legacy_codebase/application/resources/js/Pages/Admin/Applications/Show.svelte` allowed arbitrary manual edits to application fields. Legacy had no physical document verification ledger and no per-attempt requirements checklist; enrollment status was an unconstrained boolean/select. |
| **Greenfield Disposition** | Replaces `EnrollmentStampController` and `EnrollmentEligibility.svelte` with `AdmissionClearanceController`, `AttemptRequirementController`, and `Registrar/AdmissionClearance.svelte`. Checklist reuses `IntakeRequirement` catalog, snapshots applicable all+track definitions into `attempt_requirement_sets` and `attempt_requirement_items`. Registrar verifies items with `RecordAttemptRequirementVerification`. Once all prerequisites hold, Registrar invokes `ConfirmAdmissionClearance`. Separate action `RecordEnrollmentSheetHandoff` records sheet issuance. |
| **Page & State Model** | `resources/js/Pages/Registrar/AdmissionClearance/Index.svelte` and `Show.svelte` (retaining familiar lookup ergonomics). Presentation: 2-column desktop layout (Left: Applicant facts, assessment evidence, advised program, follow-up status; Right: Interactive document checklist, clearance action panel, handoff panel); mobile stacked layout. States: `Not Ready` (lists specific missing facts), `Ready for Clearance` (enables Confirm button), `Clearance Confirmed` (enables Issue Sheet and Reopen buttons), `Sheet Issued` (handoff completed, enables Reopen button). |
| **Authorization (Authz)** | GF-21 capabilities: `registrar.documents.verify` (RC, RA, Support Staff), `registrar.admission.clearance.confirm` (RC, RA), `registrar.admission.clearance.reopen` (RA only, with mandatory reason), `registrar.enrollment_sheet.issue` (RC, RA, Support Staff). Checked in FormRequests and Action execution. |
| **Transaction Boundary** | Enforces root attempt lock `AdmissionAttempt::whereKey($id)->lockForUpdate()` within `DB::transaction`. Validates expected version and payload-bound idempotency key. Serializes confirmation with checklist items, program selection, result invalidation, and quota rows. Confirmation writes append-only `AdmissionClearanceReceipt`. Reopen appends revocation `AdmissionClearanceReceipt` and clears freeze flag. Handoff writes `EnrollmentSheetHandoffReceipt`. |
| **Audit & Evidence** | Append-only `admission_clearance_receipts` table (attempt_id, operation: `confirm`|`revoke`, admitted_program_id, prerequisite_digest, actor_id, reason, timestamps). `enrollment_sheet_handoff_receipts` table (confirmation_id, attempt_id, sheet_reference, issued_by_user_id, timestamps). Audit events recorded with actor IP, user agent, and payload checksum. |

### AC-S02 bounded checklist/request extension (2026-10-08)

**Legacy evidence/disposition.** Actual legacy paths are `legacy_codebase/application/resources/js/Pages/Applications/Index.svelte`, `legacy_codebase/application/resources/js/Pages/Applications/Show.svelte`, and `legacy_codebase/application/app/Http/Controllers/ApplicationController.php`; `Pages/Admin/Applications/Show.svelte` is absent. Preserve list-first review and useful dossier shape; rewrite state, authorization, concurrency, and transaction boundaries. Legacy has no per-item inspection ledger or itemized document-correction request. The latter is an approved new workflow, separate from legacy application-field correction.

| Acceptance / slice | Owned implementation anchors | Binding behavior and evidence |
|---|---|---|
| AC-S02 inspection boundary | Backend A: `system/app/Admission/Actions/VerifyAdmissionAttemptDocument.php`, `InitializeAttemptRequirementSet.php`, `system/app/Admission/Queries/AttemptRequirementChecklistQuery.php`, `system/app/Http/Requests/Registrar/VerifyDocumentRequest.php`, `system/app/Http/Controllers/Registrar/AdmissionClearanceController.php` | One current attempt-bound ledger; exact scoped authorization and nested ownership; independent `applicant_instruction` / `internal_remarks`; expected evidence, normalized exact replay, root serialization, append-only audit, confirmed-clearance freeze/reopen. |
| AC-S02 explicit send and delivery | Backend B: proposed `RequestAdmissionDocumentCorrection` Action/model/FormRequest; `system/app/Notifications/`; `system/routes/web.php` | `POST /admissions/{attempt}/document-correction-requests`; selected current Missing/Deficient items only; immutable safe snapshots; after-commit existing NotificationIntentDispatcher and request-bound validity; no application-status mutation or new provider. |
| AC-S02 staff/applicant/list projection | Backend C: `AdmissionReviewController`, `ShowAdmissionAttemptQuery`, `ListAdmissionAttemptsQuery`, `EnrollmentEligibilityQuery`, `ApplicantPortalProjection` | Shared `document_checklist`; compact `document_summary`; server flags `documents_view`, `documents_initialize`, `documents_verify`, `documents_reconcile`, `documents_request`, `mutation_block_reason`; allowlisted own-applicant view only. |
| AC-S02 interaction | Frontend: `DocumentRequirementsPanel.svelte`, `Admission/Show.svelte`, `Admission/Index.svelte`, `Registrar/EnrollmentEligibility.svelte`, `Applicant/Portal.svelte` | Detail adjacent at desktop/stacked mobile, checker reuse, compact list link, explicit compose→review→send, safe/private split, stable retry key, accessible denied/error/conflict/historical states, responsive checks 320/390/768/1440px. |
| AC-S02 proof | Backend tests: `DocumentVerificationLedgerTest.php`, `AdmissionClearanceDomainTest.php`, `CorrectionAndKeyLifecycleTest.php`, proposed `AdmissionDocumentCorrectionRequestTest.php`; proposed frontend `document-requirements-panel.test.ts` | Regression fixtures own backend tests/additive protected seed. Main owns final focused gates and actual browser evidence; none are asserted as run here. |

### AC-S02-Catalog: Document Requirement Setup Catalog
- **Scope & Anchors:** FR-003/FR-004, BR-026, GF-21/GF-22; design §1 and §3.6; task 10.
- **Summary:** Dedicated Setup CRUD for Document requirements, preserving legacy internal catalog identifiers while replacing user-facing Intake vocabulary.

| Dimension | Specification & Trace Contract |
|---|---|
| **Legacy Behavior** | Existing intake-requirement definitions supply all-track and track-specific checklist entries; preserve the legacy Index/Create/Edit setup shape. |
| **Greenfield Disposition** | Retain internal `IntakeRequirement` / `intake_requirements`. Expose `Setup/Requirements/Index`, `Create`, `Edit` and shared `RequirementForm`; implement `ListDocumentRequirementsQuery`, versioned prospective edits, integer version default 1, and `SetDocumentRequirementActive` at `PATCH /setup/requirements/{requirement}/toggle-active`. No feature-facing Intake terminology or claims that documents gate exam permits/result release. |
| **Page & State Model** | Index includes unfiltered empty/ready state, 25-row pagination, search and track/kind/mandatory/status filters; Create uses canonical defaults; Edit includes version and stale-conflict state. |
| **Authorization (Authz)** | Setup capabilities are server-derived for list/create/edit/toggle; client flags are presentation only. |
| **Transaction Boundary** | Check expected version and increment atomically on catalog mutation; never rewrite existing applicant snapshots. |
| **Audit & Evidence** | Catalog CRUD/filter and stale-version conflict tests; actor/time recorded under Setup audit contract. |

### AC-S02-ChecklistUI: Progressive Checklist and Admission Detail Layout
- **Scope & Anchors:** FR-003/FR-004, BR-026, GF-21/GF-22; design §3.6; task 10.
- **Summary:** Shared checklist with progressive row actions, dialog-only document correction selection and balanced dossier/checklist desktop layout.

| Dimension | Specification & Trace Contract |
|---|---|
| **Legacy Behavior** | Preserve the useful list-first and applicant dossier shape. Item inspection and explicit document request are approved additions. |
| **Greenfield Disposition** | Primary **Mark complete** appends `verified`, normalizes `applicant_instruction = null` before canonical hashing and preserves prior history. Overflow `⋯` offers **Flag as deficient**, **Mark missing**, **Add/edit internal note**. No persistent row-selection checkboxes; request selection/review is dialog-only. |
| **Page & State Model** | `Admission/Show.svelte` uses `lg:grid-cols-12`, dossier cards stacked in left `lg:col-span-6`, `DocumentRequirementsPanel` in right `lg:col-span-6`, truthful `isClearanceConfirmed`, and mobile stacking. Row action bar is `flex-nowrap whitespace-nowrap shrink-0`. `DocumentRequirementCard.svelte` uses paper-sheet/dog-ear for `document` and folder motif for `container`. |
| **Authorization (Authz)** | Item actions derive from fresh scoped server capabilities and current clearance state. |
| **Transaction Boundary** | Inspection observations append under attempt-root lock and payload-bound idempotency. Request cancellation writes nothing; explicit send is the commit. |
| **Audit & Evidence** | Focused action/component and responsive coverage for instruction clearing/history, controls, dialog selection and clearance prop. |

### AC-S02-Notes: Private Requirement Item Notes
- **Scope & Anchors:** FR-003/FR-004, BR-026, GF-21/GF-22; design §3.6; task 10.
- **Summary:** Append-only staff-only notes do not create or mutate inspection status and are excluded from applicant projections.

| Dimension | Specification & Trace Contract |
|---|---|
| **Legacy Behavior** | No separate legacy private per-item note ledger; historical inspection remarks remain historical and are not relabeled. |
| **Greenfield Disposition** | `AdmissionRequirementInternalNoteController@store` invokes `RecordRequirementInternalNote` at `POST /registrar/enrollment-eligibility/{attempt}/requirements/{requirementItem}/internal-notes`. Bind expected version, requirement set, latest verification/note IDs, internal remarks and idempotency key. Checked and Not yet checked items are valid targets without fabricated inspection status. |
| **Page & State Model** | Staff items expose `latest_note_id`, `internal_note`, and `internal_note_history`; no such properties appear in `forApplicant()`. No note row can fall back to latest verification remarks; explicit null latest note clears the effective note. |
| **Authorization (Authz)** | Fresh Registrar capability and exact attempt→set→item ownership/scope are required; applicant reads are allowlisted and private. |
| **Transaction Boundary** | Append under attempt-root serialization with expected evidence and idempotent receipt; note writes do not change inspection history/status. |
| **Audit & Evidence** | Checked/unchecked recording, fallback/clear semantics, replay and applicant privacy regressions. |

### AC-S02-Copy: Canonical Requirement/Checklist Vocabulary
- **Scope & Anchors:** BR-026, FR-003/FR-004, GF-22; design §1/§3.6; task 10.
- **Summary:** Consistent staff/applicant-facing terminology, without changing internal persistence identifiers.

| Dimension | Specification & Trace Contract |
|---|---|
| **Legacy Behavior** | Internal catalog identifiers use Intake vocabulary; identifiers remain migration compatibility only. |
| **Greenfield Disposition** | Call catalog entries **Document requirements** and the applicant inspection panel **Document checklist**. Preserve internal `IntakeRequirement` / `intake_requirements`. Do not use Intake in user-facing feature titles, descriptions or stage headers, or claim documents gate exam permits/result release. |
| **Page & State Model** | Apply terms consistently across Setup pages, Admission detail, Registrar checker, applicant checklist, navigation and explanatory copy. |
| **Authorization (Authz)** | Copy changes do not alter access or expose staff-only data. |
| **Transaction Boundary** | Copy changes do not mutate catalog or applicant evidence. |
| **Audit & Evidence** | Check affected user-facing labels and prohibited claims; leave internal identifiers and historical records unchanged. |

**Evidence boundary:** The previously cited legacy `Pages/Admin/Applications/Show.svelte` is not the matching path; use the three actual Applications paths above. Earlier accepted items in the broader matrix and task checkmarks do not constitute proof for this new checklist/request extension. Legacy credentials, seeder/test assertions, and absent runtime states remain unverified as documented in HANDOFF.

---

### AC-S03: Attributable Academic Follow-Up & Paper Verification Seam
- **Scope & Anchors:** D-089, D-090, GF-19, GF-20, GF-21, BR-026.
- **Summary:** Distinct digital Program Head resolution and Registrar-verified paper endorsement sources; unified effective outcome projection; policy gate blocks paper execution until physical specimen is provided.

| Dimension | Specification & Trace Contract |
|---|---|
| **Legacy Behavior** | No concept of academic follow-ups, interview endorsements, or dual-source resolution in legacy codebase. Legacy relied on informal paper slips without software tracking. |
| **Greenfield Disposition** | `ProgramFollowUp` models targeted academic referrals. Source A: Digital resolution by assigned PH/Dean via `ResolveProgramFollowUp` (`program.head.follow_up.resolve`). Source B: Registrar verification of physical countersigned result sheet via `RecordPaperFollowUpVerification` (`registrar.follow_up.verify_paper`). Paper path is strictly **disabled** until the physical specimen and valid endorsement policy are approved. When both sources exist or disagree, a `follow_up_conflict` is projected, blocking clearance confirmation until academic reconciliation. |
| **Page & State Model** | In `Consultation/Applicants/Show.svelte` (Guidance), `ProgramHead/Applicants/Show.svelte` (Academic), and `Registrar/AdmissionClearance/Show.svelte` (Registrar). States: `pending_academic_resolution`, `resolved_digitally` (displays PH user & timestamp), `resolved_by_verified_paper` (displays verifying Registrar, claimed PH signatory, and sheet reference), `conflict_detected` (highlights contradiction, disables clearance). |
| **Authorization (Authz)** | Digital: `program.head.follow_up.resolve` restricted to assigned Program Head (`PROGRAM` scope) or active Dean. Paper: `registrar.follow_up.verify_paper` restricted to Registrar Lead / Clerk (`OFFICE` scope). Registrar cannot invoke digital action; paper action cannot fabricate PH digital login identity. |
| **Transaction Boundary** | Locks target `ProgramFollowUp` and parent `AdmissionAttempt`. Rechecks effective selection and quota reservation. Appends `PaperFollowUpVerificationReceipt` referencing exact follow-up ID, paper hash, and verifier. Atomically evaluates whether referral is cleared for admission clearance readiness. |
| **Audit & Evidence** | `paper_follow_up_verification_receipts` table (follow_up_id, attempt_id, paper_reference, paper_hash, claimed_signatory_name, verified_by_user_id, outcome, timestamps). `audit_events` with category `academic_follow_up_verification`. |

---

### AC-S04: Safe Legacy Command Retirement, Quota Conservation & History Preservation
- **Scope & Anchors:** GF-05, GF-19, GF-23, BR-026, D-091.
- **Summary:** Retires legacy enrolling/enrolled write routes and AI proposals; converts existing stamps to immutable history; maintains strict quota conservation across selections, clearance, and historical records.

| Dimension | Specification & Trace Contract |
|---|---|
| **Legacy Behavior** | Legacy had coarse `courses.quota` and `applications.course_preference_1` with no concurrency locks, no idempotent reservation ledger, and no reversal audit trails. |
| **Greenfield Disposition** | Proactively invalidates legacy capability keys `registrar.enrollment.stamp_enrolling@1`, `registrar.enrollment.stamp_enrolled@1`, and `registrar.enrollment.reverse_stamp@1`. Old routes (`POST /registrar/enrollment-eligibility/{attempt}/stamp-enrolling`, etc.) are removed. `EnrollmentStamp` table is retained read-only. `QuotaReservation` query deduplicates each attempt/program across active selections, confirmed clearances, and legacy stamps without double-counting. Old D-090 paper-finalized capacity bypass is retired. |
| **Page & State Model** | Historical views in `Registrar/AdmissionClearance/Show.svelte` and `Admin/Reports` render a dedicated "Legacy Enrollment Record" badge with timestamp, original stamp type, and stamped program. No edit, reverse, or re-stamp controls are presented. If legacy record is ambiguous, page displays `Legacy reconciliation required` and blocks new admission writes. |
| **Authorization (Authz)** | Legacy write capabilities denied to all principals. Historical read permitted to Registrar Admin/Clerk and Audit reviewers under `audit.events.view` or `registrar.applications.view`. |
| **Transaction Boundary** | Additive migration manifest. Quota conservation algorithm executes within `AssignmentPlanningMutex::DOMAIN_QUOTA`. Reconciles provisional vs. final programs and reversal rows. Ensures sum of commitments matches actual physical capacity. |
| **Audit & Evidence** | Immutable historical rows in `admission_attempt_enrollment_stamps` preserved verbatim. Migration audit manifest logged in `audit_events` with before/after counts per program and academic cycle. |

---

### AC-S05: Downstream Consumer Cutover & Carried Workflow Cohesion
- **Scope & Anchors:** FR-008–019, FR-028–033, FR-084, FR-085, BR-026.
- **Summary:** End-to-end migration of Guidance, Program Head, Reports, QR Action Hub, Notifications, and AI Gateway from legacy enrollment terminology to admission clearance facts.

| Dimension | Specification & Trace Contract |
|---|---|
| **Legacy Behavior** | Scattered references to `is_enrolled`, `enrolled_at`, and `last_school_enrolled` across reports and dashboards created confusing discrepancies between registered students and admitted applicants. |
| **Greenfield Disposition** | Migrates all downstream queries and projections: <br>1. **Program Head / Dean:** `ProgramHeadCandidateListsQuery` replaces `enrolling`/`enrolled` buckets with `Admission Cleared` alongside `Potential`, `Upcoming`, and `Follow-up Required`. <br>2. **Reports & Exports:** `CourseQuotaQualifiersDataQuery` and `StaffDashboardProjection` report `Cleared Admissions` and `Sheet Issued` rather than enrolled students. <br>3. **QR Action Hub:** `ApplicantScanController` and `ApplicantActionMenuQuery` route verified QR scans to `/registrar/admission-clearance/{attempt}` or guidance consultation; scan never auto-mutates state. <br>4. **Notifications:** `NotificationBusinessValidity` suppresses stale enrollment templates; introduces `admission.clearance.confirmed` and `admission.sheet.issued` notice templates. <br>5. **AI / Xiam Gateway:** Retires enrollment proposal tools (`stamp_enrolling`, `stamp_enrolled`); clearance confirmation remains strictly human-only. |
| **Page & State Model** | Updated Svelte pages: `ProgramHead/Dashboard.svelte`, `ProgramHead/Candidates/Index.svelte`, `Reports/QuotaQualifiers.svelte`, `Staff/Dashboard.svelte`, `Scan/ActionHub.svelte`. Responsive across 320px, 390px, 768px, and 1440px viewports. Error, loading, conflict, and empty states fully specified. |
| **Authorization (Authz)** | Preserves strict office and program scope isolation: Guidance views counseling facts; PH views assigned program candidates; Registrar views admission facts; Applicant views own safe progress. |
| **Transaction Boundary** | Read queries are isolated from domain writers. Where mutation occurs (e.g. Guidance consultation advice, PH digital follow-up), transactions respect confirmed-clearance freeze guards. |
| **Audit & Evidence** | Complete downstream event auditing. Export checksums recorded. QR scan resolution audited without logging applicant PII when access is denied. |

---

## 4. Prerequisite Resolution & Concurrency Invariants

### 4.1 Global Lock Sequence
To prevent deadlocks across concurrent admission operations (e.g., simultaneous document verification, program selection change, and quota updates), all domain actions MUST acquire locks in the following strict canonical order:

```text
1. AssignmentPlanningMutex (Domain Key: 'admissions:cycle:{cycle_id}')
2. AdmissionAttempt (Primary Key order: 'admission_attempts.id')
3. ProgramSelection (Child rows: 'program_selections.id')
4. ProgramFollowUp (Child rows: 'program_follow_ups.id')
5. AttemptRequirementSet & Items ('attempt_requirement_items.id')
6. ProgramQuota (Sorted Program ID order: 'program_quotas.id')
```

### 4.2 Confirmed Clearance Freeze Invariant
Once an `AdmissionClearanceReceipt` with operation `confirm` is committed, the attempt enters the **Admission Clearance Confirmed** freeze state. The following mutation writers are strictly blocked until an authorized `RevokeAdmissionClearance` action is executed:
- Applicant program selection / transfer (`SelectApplicantProgramChoice`, `ChangeApplicantProgramSelection`).
- Document checklist corrections (`RecordAttemptRequirementVerification`, `ReconcileAttemptRequirementSet`).
- New academic follow-up creation or status alteration (`OpenProgramFollowUp`, `ResolveProgramFollowUp`).
- Exam session assignment, reassignment, or attendance changes (`AssignApplicantExamSession`, `AccommodateApplicantExamSession`).
- Consultation scheduling or consultation decision recording (`RecordConsultationDecision`).

---

## 5. Carried Workflow Repairs & Owner Dependency Boundaries (Phase 7)

### 5.1 Batch-Print Namespace Failure & Session Query Repair (Task 7.1)
- **Problem & Root Cause:** `PrintJobHistoryQuery` exhibited a namespace / class reference failure when resolving `GradingSession` instances from `App\Models\Assessment\GradingSession` versus result-sheet caller conventions, leading to unhandled type errors on print entry and release dashboard aggregation.
- **Disposition & Fix:** Corrected type-hinting and session resolution in `App\ResultSheet\Queries\PrintJobHistoryQuery`. Ensures batch-print entry points in `ReleasePrintController` safely process sessions and return structured history. Real unfinished-scoring backlog and aggregate counts are preserved without suppressing errors.
- **Verification Evidence:** Verified via `tests/Feature/ResultSheet/PrintJobHistorySessionTypeTest.php` and `tests/Feature/ResultSheet/PrintQueriesAndPreviewTest.php`.

### 5.2 Simulated Practice Fixture Lifecycle Invariants (Task 7.2)
- **Problem & Boundary:** Prior test fixtures exhibited contradictions such as `finalized: 1` alongside un-scored (`0`) components or artificial attendance records that bypassed real state transitions.
- **Disposition & Invariants:** Practice fixtures must progress strictly through the supported simulated lifecycle (roster assignment → check-in/attendance → submission → scoring pipeline). NEXIAM strictly prohibits manufacturing institutional history or asserting impossible hybrid states (e.g. finalized results without requisite scoring evidence).

### 5.3 Exam Reassignment and Capacity Allocation Locks (Task 7.3)
- **Problem & Boundary:** Reassigning applicants across published exam sessions risked quota leaks, conflicting seat allocations, and unrecorded attendance histories.
- **Disposition & Invariants:** Published exam reassignment and source-release operate under canonical exam locks (`AssignmentPlanningMutex`), enforcing logical capacity limits per room and session. Source session capacity is safely decremented and target session capacity incremented within the same transaction. Reconsideration dispositions are reconciled against origin and conduct history rather than blind cancellation.

### 5.4 Calendar and Capacity Gating Rules (Task 7.4)
- **Problem & Boundary:** Discrepancies between calendar publication dates, start times, and capacity gates caused premature session lockouts or unauthorized bookings past session start without explicit staff accommodation.
- **Disposition & Invariants:** Gating aligns strictly with institutional calendar policy. No universal past-start lockout rule is inferred without explicit policy backing; authorized staff accommodations remain explicit, auditable exceptions.

### 5.5 TIS R2/R10/R11 External Owner Prerequisites (Task 7.5)
- **Problem & Boundary:** External typed assessment systems (TIS) manage standardized norming, scoring percentiles, and typed assessment result delivery (R2 readiness, R10/R11 typed result documents).
- **Owner Fence & Precondition:** NEXIAM treats TIS R2/R10/R11 as an external owner dependency. NEXIAM integration proceeds ONLY after the external owner's formal acceptance. Where raw scores are complete but standardized norms are pending, the status remains strictly `Awaiting norms`. NEXIAM prohibits injecting duplicate legacy rows, placeholder zero percentiles, or synthetic institutional source-gate bypasses.

### 5.6 External Word Official Intake Owner Prerequisite (Task 7.6)
- **Problem & Boundary:** Official intake via external Word templates, face-to-face screen-only workflows, and retrospective conduct recovery require specific institutional legal formatting and verified signatures.
- **Owner Fence & Precondition:** Maintained as a separate external owner prerequisite. NEXIAM rejects generic double-confirm overrides, synthetic endorsement badges, or unapproved historical backdating. Integration occurs strictly upon delivery and validation of the verified institutional specimen and signatory policy.

---

## 6. Summary of Compliance

- **BR-026 Endpoint:** Fully established and isolated. NEXIAM ends at Admission Clearance and Physical Enrollment Sheet Issue. External SIS enrollment is completely untracked.
- **GF-21 Capabilities:** Five explicit capabilities (`CAP-052` to `CAP-056`) defined without role middleware or Spatie role dependencies.
- **AC-S01 to AC-S05:** Complete trace tables specifying legacy baseline, greenfield disposition, page state, authorization, transaction boundaries, and audit evidence.
- **Phase 7 Boundaries:** Carried workflow repairs (7.1-7.4) and external owner dependencies (7.5-7.6) fully documented with strict invariants and zero manufactured state.
- **Traceability Verification:** Aligns with `design.md`, `proposal.md`, `specs/`, and `docs/greenfield-foundation/04-role-capability-and-data-scope-matrix.md`.

---

## 7. Phase 11 Follow-Up Triad Traceability (Tasks 11.1–11.4)

| Task | Area & Scope | Legacy Baseline & Greenfield Disposition | Key Code & Surface Anchors | Verification & Audit Contract |
|---|---|---|---|---|
| **11.1** | **Area A:** Checklist UX polish, `All / Pending / Complete` filter bar, and non-blocking sent-request badges | Legacy had no per-attempt document checklist. Greenfield refines §9/§10 checklist UX with explicit `Applicant instruction (required)` and `Internal note (optional)` (*Staff reference only; not visible to the applicant*) labels, compact card empty-content guards, a mirrored `All / Pending / Complete` filter bar across all 3 checklist surfaces, and non-blocking `Correction requested`, `Updated since last request`, and header `unsent` / `correction requested` badges. | `DocumentRequirementsPanel.svelte`, `Admission/Show.svelte`, `Registrar/EnrollmentEligibility.svelte`, `Applicant/Portal.svelte` | `DocumentRequirementsPanel.test.js`, `Show.test.js`; applicant projection privacy preserved (no internal notes leaked). |
| **11.2** | **Area B:** Consolidation of inline edit/amend modals onto `GET /admissions/{attempt}/edit` | Legacy used a dedicated `Applications/Edit.svelte` page rather than duplicate inline detail modals. Greenfield removes the duplicate inline `Update for applicant` and `Authorize amendment` modals from `Admission/Show.svelte` and consolidates both pre-acceptance updates (`UpdateSubmittedApplication`) and post-acceptance amendments (`AmendAcceptedApplication`) onto `Admission/Edit.svelte` with stage-specific guidance callouts. | `Admission/Show.svelte`, `Admission/Edit.svelte`, `AdmissionReviewController.php` | `Show.test.js`, `Edit.test.js`, `AdmissionReviewLifecycleTest.php`; preserves optimistic version concurrency, reason requirement on amendment, and audit events. |
| **11.3** | **Area C:** Unified 3-channel applicant credential handoff & 24-hour single-use QR login voucher | Legacy relied on manual reference/access display. Greenfield unifies walk-in creation (`PunchInAdmissionAttempt`), key reissue (`ReissueApplicantAccessKey`), and public confirmation (`SubmitAdmissionAttempt`) around a 3-channel handoff (`ApplicantCredentialHandoffCard.svelte`): (1) `ApplicantAccessCredentialMail` with practice-safe status tracking, (2) 24h single-use `login_voucher` QR code (`/applicant/login#v=<token>&k=<key>`) redeemed via `POST /applicant/login/voucher` (`RedeemApplicantLoginVoucher`), and (3) durable manual Access Key + Birthdate (D-085). | `IssueApplicantAccessChallenge.php`, `RedeemApplicantLoginVoucher.php`, `ApplicantAccessCredentialMail.php`, `ApplicantAuthController.php`, `ApplicantCredentialHandoffCard.svelte`, `Admission/Show.svelte`, `Admission/Confirmation.svelte`, `Applicant/Login.svelte` | `ApplicantLoginVoucherAndHandoffTest.php`, `Confirmation.test.js`; SHA-256 voucher hashing, 24h TTL, single-use `used_at` consumption, URL hash-fragment privacy, and `audit_events` logging. |
| **11.4** | **Area A/B/C:** Integrated verification and developer handoff | Ensures all three areas pass Pest, Vitest, production bundle, and browser verification with reproducible demo fixtures and handoff documentation. | `tests/Feature/Admission/`, `resources/js/Pages/Admission/`, `HANDOFF.md`, `tasks.md` | Focused Pest and Vitest suites, production Vite build, and updated `HANDOFF.md` credentials/journeys. |

## 8. Focused online copies, samples and conditional requirements — 2026-10-24

Planning amendment only. Existing checklist history is not upload evidence. Local DOC-* handles supplement FR-003/004, BR-026, GF-05/08/19/21/22; no invented global FR or grant IDs. New unchecked formal tasks are §17; companions are guide/acceptance, not another queue.

| Story / disposition | Source and target seam | Page/state, authority and history | Planned consumer-visible proof |
|---|---|---|---|
| DOC-CATALOG — preserve existing list/Create/Edit, rewrite prospective policy | `system/resources/js/Pages/Setup/Requirements/RequirementForm.svelte`; existing catalog CRUD/list/query/routes; formal design §15.3 planned policy Request/Action | Document / Other labels; plain-text details; online/Apply default off; expected-version conflict; sample independent. Same scoped catalog authority; upload/sample grants separately resolved. Historical category snapshots retained. | Existing off behavior, stale Save denial, contradictory flags, Document/Other filters/preview, multiline escaping and historical rendering. |
| DOC-CONDITION — new explicit document-owned applicability | `fixed-applicant-status-declarations/design.md` keys/value contract; typed AdmissionAttempt fields and existing requirement-set initialization/reconciliation | Track AND <=4 unique exact yes/no predicates in flat ALL/ANY; zero predicates track-only. Null/PNTD unknown, no seeded obligations or coercion. Restricted provenance/purpose; changed facts stale/reconcile under attempt root; confirmed cases require reopening. | Complete primitive/aggregate three-state truth tables, invalid conditions, duplicate keys, foreign/stale facts, non-disclosure handling without compelled answer or clearance waiver; correction/confirmation race. |
| DOC-SAMPLE — new, not legacy parity | Existing `RequirementForm.svelte` live card preview is NOT an uploaded sample; `DocumentRequirementCard.svelte` reused; planned sample Request/Actions and storage `catalog_reference_sample` adapter | Blank/synthetic/approved-redacted only; safe caption, thumbnail/view, pending/failure/withdrawn/history. Domain publication and scoped delivery separate from byte service; no applicant/result reclassification. | Unsafe/missing thumbnail keeps instructions/Submit; sample replacement never changes applicant evidence; foreign delivery denial, exact replay and expected-version conflict. |
| DOC-ENTRY — new online capability | Existing native `Admission/Apply.svelte`, public Submit Action/controller and durable credentials; planned bounded draft owner, staged upload and bind/finalize receipts | Below fixed declarations/before consent; optional no-file/failure/conflict never blocks otherwise valid intake. Exact server ownership across auth/session changes; duplicate-person conflict is not replay. No file token/declaration persistence in browser drafts. | Real isolated entry→Submit→same-attempt portal, optional failed/quarantined/stale upload, lost response, no secret redisclosure, expiry/finalize and foreign bind races. |
| DOC-PORTAL/REVIEW — extend same ledger | `Applicant/MyApplication.svelte`, `DocumentRequirementsPanel.svelte`, applicant own projection and staff admission/Registrar panels | Applicant own upload/view/replace separate from physical inspection; exact clean revision review; replacement immutable, old processing cannot certify successor. Fresh resource/scope before bytes/receipts. | A/B delayed processor/review, own/foreign HTTP/direct Action, locked/reopened/history; no upload→Verified/status/clearance inference. |
| DOC-STORAGE — reuse checked pattern, rewrite bounded evidence lifecycle | `system/app/Support/Media/MediaStorageLifecycle.php`; `system/config/filesystems.php`; `system/compose.yaml`; separate `files-and-storage-foundation` tasks2.1–2.8 and document/sample adapter | Opaque private immutable objects; bounded quarantine/parser/preview; fresh owner streaming; generation-fenced reservations; one allocation incl uncertain bytes; reference/hold/read claims and reverse provenance; paired recovery. No full management UI dependency. | Forged MIME/content, parser/outage/disk/quota failures, checked readback, late producer vs expiry, private denied stream, orphan recovery and disposable DB+files+required-key restore. |
| DOC-COMPATIBILITY — preserve physical/result boundaries | Existing verification spec and clearance endpoint; existing print/result/OMR owners untouched | Mandatory physical Verified remains authoritative. No mandatory digital upload/stage editor, new exam/release gate or external-enrollment change. Broader storage charts/records/archive/export/backup expiry parked. | Physical checklist regression, existing history/requests retained, no print queue/artifact adoption or assumed queued bytes. |

Legacy evidence: `legacy_codebase/application/resources/js/Pages/Applications/{Success,Index,Show}.svelte` and `app/Http/Controllers/ApplicationController.php` support physical instructions/dossier journey, not this new upload pipeline. `legacy_codebase/application/` contains zero dynamic requirement models, tables, or CRUD controllers. Requirements were static text directing applicants to Registrar counter intake. Greenfield dedicated setup (`system/resources/js/Pages/Setup/Requirements/{Index,Create,Edit,RequirementForm}.svelte`, `IntakeRequirementController.php`) with 25-row pagination, filters, optimistic version concurrency, and active toggling is preserved.

Authority checkpoint — isolated synthetic development plus founder-authorized public synthetic demonstration; not institutional approval:
1. **Optional-only upload and unchanged physical clearance:** Missing/failed/quarantined copies never block otherwise valid application submission. Physical Registrar verification remains authoritative under BR-026.
2. **Notice and consent:** Publish an exact versioned synthetic-demo notice through existing policy Actions, with explicit assent before staging. Do not claim RA 10173, an admissions charter, or institutional real-data approval closes the outstanding legal/retention gates.
3. **Sample governance:** Public demo permits blank/synthetic samples only. Approved-redacted remains a separately governed private-development option; no applicant evidence reclassification. Withdrawal suppresses future delivery while retaining history.
4. **GF-21 capabilities:** Code-owned `REGISTRAR_REQUIREMENTS_MANAGE` and `REGISTRAR_REQUIREMENTS_SAMPLE_MANAGE` govern catalog/sample management; `APPLICANT_DOCUMENTS_UPLOAD`, `APPLICANT_DOCUMENTS_REPLACE`, and `APPLICANT_DOCUMENTS_VIEW` require own-attempt scope; `REGISTRAR_DOCUMENTS_COPY_REVIEW` remains distinct from `REGISTRAR_DOCUMENTS_VERIFY`. Guidance/Program Heads receive no applicant-byte grant.
5. **Synthetic retention:** Five-year post-cycle evidence and seven-year receipt settings are development policy, not institutional approval. Draft expiry is 24 hours with two-hour idle expiry; holds and immutable predecessor history remain enforced.
6. **Bounds:** PDF/JPEG/PNG, 5 MiB/file, 200–4096-pixel images, at most ten PDF pages, ten files/25 MiB per draft, two concurrent streams, and 30-second processing. Persistent demo uses a measured 2-GiB filesystem floor.
7. **Release boundary:** Dedicated persistent `document_submission_demo` clone; preserve original public records/storage and deny document mode on the source database. Full build, actual public journey, paired recovery, preservation vectors and guarded ingress cutover must be recorded before release acceptance. The registered-source conditions builder remains deferred.
