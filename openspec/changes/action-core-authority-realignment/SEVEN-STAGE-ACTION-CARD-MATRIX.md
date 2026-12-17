# 7-Stage Pipeline Action Card Matrix & Universal Proposal Architecture

**Status:** ARCHITECTURAL SPECIFICATION & GOVERNANCE MATRIX  
**Owning OpenSpec Changes:**  
- Domain Use-Case Authority & Matrix: `openspec/changes/action-core-authority-realignment/`  
- Proposal Engine, Runtime Resilience & Gateway: `openspec/changes/xiam-assistant-architecture-reset/`  
- Governing Contracts: `docs/GREENFIELD-MASTER-REFERENCE.md`, `docs/project-context.md`, `GF-04`, `GF-06`, `GF-21`

---

## 1. Executive Authority & Architectural Invariants

1. **Non-Negotiable GF-21 Capability Enforcement:**
   Every Action Card invocation executes under `CapabilityAuthorizer`. Authorization is conjunctive and evaluated twice:
   - **Phase 1 (Proposal Formulation):** Evaluates authenticated principal, active staff/applicant status, and resource scope before any proposal is persisted or displayed.
   - **Phase 2 (Confirmation Execution):** Atomically re-evaluates principal status, fresh capability permission, current resource scope, emergency stop, and target version locks immediately before executing the domain Action.
   - Spatie roles are helpers; route middleware is an early gate. **The CapabilityAuthorizer is decision authority.** No AI Action Card may bypass, weaken, or assume authorization.

2. **Universal Two-Phase Proposal Seam:**
   - **Phase 1 (Non-Mutating Preflight & Simulation):** The engine executes a 100% pure read/SELECT/COUNT simulation. It verifies suitability, schedule collision, quota availability, and lifecycle state. It writes **zero** domain records, consumes no seats, and reserves no capacity.
   - **Card Presentation (Interactive Review):** Emits a structured Action Card containing an immutable title, target label, before $\rightarrow$ after diff table, full-set SQL impact metrics, preflight check badges, and safety tier requirements with active **[Confirm & Execute]** and **[Reject]** buttons.
   - **Phase 2 (Atomic Confirmation & Idempotent Receipt):** The human click submits only the proposal ID, human decision, client idempotency key, and required safety attestations. It triggers the ordinary domain Action inside a database transaction alongside `ActionExecutionIdentity`, generating an immutable, idempotent execution receipt.

3. **Domain Ownership of Actions (One Core):**
   Human controllers and Xiam share the exact same domain Actions (`system/app/`). There is no AI-only write path. An Action Card merely formats a human proposal for an existing canonical Action.

---

## 2. High-Stakes Governance & Safety Tiers

| Tier | Classification | Scope & Impact | Safety Requirements for Action Card |
| :--- | :--- | :--- | :--- |
| **T0** | Internal & Security Only | Auth, MFA, secrets, connectors, emergency stop, worker evidence. | **No AI Action Card permitted.** Must remain dedicated security ceremonies and system runbooks. |
| **T1** | Single-Target Reversible | Single applicant or aggregate, reversible, non-sensitive draft changes. | Ordinary authenticated click, GF-21 two-phase checks. Proposal expiry: 30 minutes. |
| **T2** | Multi-Target / Bulk Lifecycle | $\le 25$ applicants or $\le 5$ sessions; session publish, cancellation, reservation toggle. | Full target manifest displayed, reason required, explicit server phrase confirmation (e.g. `CANCEL 3 SESSIONS`). Expiry: 10 minutes. Over 25 applicants routes to purpose-built batch console. |
| **T3** | High-Consequence Institutional | Cycle activation, bulk admission acceptance, score/grading finalization, result release, enrollment stamping. | Typed confirmation phrase, recent re-authentication ($\le 5$ minutes old), immutable audit attestation, explicit human review ceremony. Expiry: 5 minutes. |

---

## 3. The 7-Stage Operational Pipeline Matrix

### Stage 1: Configuration & Setup

| Operation Key | Target Action / Query | Type | GF-21 Capability & Role | Preflight Checks (Non-Mutating) | Action Card Diff & Impact | Execution Receipt & Locks |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `setup.cycles.create_draft@1` | `CreateAcademicCycle` | `Propose` (T1) | `registrar.setup.manage` (Registrar Admin/Clerk) | Check code & year/semester uniqueness; validate date chronology (`starts_on < ends_on`). | Diff: None $\rightarrow$ Draft Cycle (`code`, `year`, `semester`, dates). Impact: 1 new cycle shell. | Lock institution singleton; persist `ActionExecutionIdentity` receipt. |
| `setup.cycles.activate@1` | `ActivateAcademicCycle` | `Propose` (T3) | `registrar.setup.manage` (Registrar Admin only) | Verify cycle exists; check no unfinalized active cohorts; inspect intake windows affected. | Diff: Current active cycle $\rightarrow$ Inactive; Target cycle $\rightarrow$ Active. Impact: Active application windows, intake forms. | Row lock on old & new cycles; requires recent auth; immutable receipt. |
| `setup.rooms.create_draft@1` | `RoomController::store` $\rightarrow$ `CreateRoom` | `Propose` (T1) | `registrar.setup.manage` / `guidance.exam.schedule` | Verify room code/name uniqueness within institution; validate capacity $\ge 1$. | Diff: None $\rightarrow$ Active Room (`code`, `name`, `capacity`, `is_exam_room`). | Unique code constraint; persists room creation receipt. |
| `setup.rooms.update@1` | `UpdateRoom` | `Propose` (T2) | `registrar.setup.manage` / `guidance.exam.schedule` | Check future scheduled sessions in room; assert new capacity $\ge$ max scheduled session assignments. | Diff: Capacity Before $\rightarrow$ After; Suitability Before $\rightarrow$ After. Impact: Affected future sessions count. | Lock room record; verify future session invariants. |
| `setup.readiness.read@1` | `ComputeSetupReadinessQuery` | `Read` | `registrar.setup.manage` / `guidance.exam.schedule` | Tenant-fenced SQL query; checks 10 setup categories. | Grounding summary: Overall readiness %, blockers, category checks. | Read-only; cached per context epoch. |
| `foundation.academic_cycles.list@1` | `AcademicCycleCatalogQuery` | `Read` | Authenticated Staff / Public | Query all institution cycles; orders active first. | Returns cycle codes (`SYN-CYCLE-2026`) and primary IDs (`id: 1`). | Read-only. |

*Human-Only Fallback:* Intake field policy alteration, statutory grade floor revisions, privacy policy text publishing.  
*Fallback Route & Guidance:* `setup.index` (`/setup`). Guidance: *"Statutory setup and privacy policy revisions alter institutional accreditation and must be edited directly at [Setup Console](/setup)."*

---

### Stage 2: Admission & Intake

| Operation Key | Target Action / Query | Type | GF-21 Capability & Role | Preflight Checks (Non-Mutating) | Action Card Diff & Impact | Execution Receipt & Locks |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `admissions.attempt.accept@1` | `AcceptAdmissionAttempt` | `Propose` (T2) | `registrar.applications.accept` (Registrar Admin/Clerk) | Attempt status is `pending` or `under_review`; cycle active; applicant identity verified. | Diff: Status `pending` $\rightarrow$ `accepted`. Impact: 1 applicant eligible for exam scheduling. | Lock attempt row; take planning mutex; create receipt; dispatch auto-assign after commit. |
| `admissions.attempt.bulk_accept@1` | `AcceptAdmissionAttempt` (Batch) | `Propose` (T3) | `registrar.applications.accept` (Registrar Admin only) | Validate all selected IDs $\le 25$; all in same active cycle; none in terminal/accepted state. | Diff: List of $N$ applicants: `pending` $\rightarrow$ `accepted`. Impact: Total candidate pool increase. | Batch planning mutex; ordered attempt locks; typed phrase confirmation required. |
| `admissions.attempt.request_correction@1` | `RequestApplicationCorrection` | `Propose` (T1) | `registrar.applications.correct` (Registrar Staff) | Attempt status is `pending`; notes provided; intake field specified. | Diff: Status $\rightarrow$ `needs_correction`; notes attached. Impact: Sends notification to applicant. | Lock attempt; records correction request receipt. |
| `admissions.queue.summary@1` | `ListAdmissionAttemptsQuery` | `Read` | `registrar.applications.view` | Aggregates counts by status (`pending`, `needs_correction`, `accepted`). | Summary table: Counts per program and status. | Read-only. |
| `admissions.intake_windows.active@1` | `CurrentIntakeQuery` | `Read` | Public / Staff | Resolves published window matching `now()`. | Dates, status, allowed programs, active policy ID. | Read-only. |

*Human-Only Fallback:* Direct applicant public submission, access key raw issuance, applicant dismissal/rejection without audit notes.  
*Fallback Route & Guidance:* `admissions.index` (`/admissions`). Guidance: *"Final rejections and applicant account credential reissues require human Registrar verification at [Admissions Review](/admissions)."*

---

### Stage 3: Examination Scheduling

| Operation Key | Target Action / Query | Type | GF-21 Capability & Role | Preflight Checks (Non-Mutating) | Action Card Diff & Impact | Execution Receipt & Locks |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `exams.session.create@1` | `CreateExamSession` | `Propose` (T1) | `guidance.exam.schedule` (Guidance Counselor / TA) | Room exists and is exam-suitable; check schedule overlap (`starts_at < end && ends_at > start`); cycle active. | Diff: None $\rightarrow$ Draft Session (`code`, room, time, capacity). Impact: 1 new draft session. | Persist session; binds room & cycle; creates `ActionExecutionIdentity` receipt. |
| `exams.session.assign@1` | `AssignApplicantToExamSession` | `Propose` (T1) | `guidance.exam.schedule` (Guidance Staff / TA) | Attempt accepted; same cycle; not currently assigned; session status Draft/Published; remaining capacity $> 0$. | Diff: Candidate Ref $\rightarrow$ Session Code; Occupancy $N \rightarrow N+1$. Impact: 1 candidate assigned. | Planning mutex; lock attempt & session; Action receipt stored. |
| `exams.session.reservation.open@1` | `OpenExamSessionReservation` | `Propose` (T2) | `guidance.exam.schedule` (Guidance Staff / TA) | Session status Published; booking mode Staff Only; cycle accepting reservations. | Diff: Booking Mode `staff_only` $\rightarrow$ `open_reservation`. Impact: All unassigned accepted applicants can view. | Lock session version; update booking mode; Action receipt stored. |
| `exams.session.reservation.close@1` | `CloseExamSessionReservation` | `Propose` (T2) | `guidance.exam.schedule` (Guidance Staff / TA) | Session reservation currently open; locks session version. | Diff: Booking Mode `open_reservation` $\rightarrow$ `staff_only`. Impact: Halts applicant self-booking. | Lock session version; persists Action receipt. |
| `exams.session.publish@1` | `PublishExamSession` | `Propose` (T2) | `guidance.exam.schedule` (Guidance Staff / TA) | Runs `ExamSessionPublishPreflight`: session Draft; booklet finalized & active; seating layout verified; roster frozen. | Diff: Status `draft` $\rightarrow$ `published`; Material fingerprint locked. Impact: Session published to portal. | Lock session, assignments, seats; stores fingerprint-bound receipt. |
| `exams.session.cancel@1` | `CancelExamSession` | `Propose` (T2) | `guidance.exam.schedule` (Guidance Staff / TA) | Session status not completed/in-progress; reason provided; checks assigned candidates count. | Diff: Status $\rightarrow$ `cancelled`; Assignments $\rightarrow$ returned to pool. Impact: $N$ candidates returned to unassigned pool. | Lock session & assignments; unlocks planning mutex; Action receipt stored. |
| `exams.slot.reserve@1` | `ReserveExamSlot` | `Propose` (T1) | `ApplicantScope::attemptBelongsToUser` (Applicant) | Attempt accepted; reservation mode open; remaining capacity $> 0$; no active assignment. | Diff: Unassigned $\rightarrow$ Assigned to Session/Room. Impact: 1 seat claimed. | Lock session & attempt; Action idempotency receipt bound. |
| `exams.rooms.available@1` | `AvailableExamRoomsQuery` | `Read` | `guidance.exam.schedule` | Queries rooms where `is_exam_room = true` and checks overlap for given timeframe. | List of rooms, capacities, and occupancy status. | Read-only. |

*Human-Only Fallback:* Algorithmic cohort distribution commit (`CommitCohortDistribution`), physical booklet authoring.  
*Fallback Route & Guidance:* `exams.sessions.index` (`/exams/sessions`). Guidance: *"Bulk cohort optimization requires visual distribution inspection in the [Exam Scheduling Console](/exams/sessions)."*

---

### Stage 4: Examination Day & Monitoring

| Operation Key | Target Action / Query | Type | GF-21 Capability & Role | Preflight Checks (Non-Mutating) | Action Card Diff & Impact | Execution Receipt & Locks |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `exams.attendance.record@1` | `RecordExamAttendance` | `Propose` (T1) | `guidance.exam.schedule` / Proctor Duty | Session in-progress/published; candidate assigned to session; outcome valid (`present`, `absent`, `void`). | Diff: Attendance Status `unrecorded` $\rightarrow$ `present`/`absent`/`void`. Impact: Present examinees queued for scoring. | Lock assignment & attendance record; creates attendance receipt. |
| `exams.session.start@1` | `StartExamSession` | `Propose` (T2) | `guidance.exam.schedule` / Proctor Duty | Session published; scheduled time within threshold; proctor verified. | Diff: Status `published` $\rightarrow$ `in_progress`. Impact: Door closed, monitoring telemetry started. | Lock session; updates state machine; stores receipt. |
| `exams.session.close@1` | `CloseExamSession` | `Propose` (T2) | `guidance.exam.schedule` / Proctor Duty | Session in-progress; attendance recorded for all assigned candidates. | Diff: Status `in_progress` $\rightarrow$ `completed`. Impact: Atomic submission reconciliation for present examinees. | Atomic closure reconciliation; creates ScoreRecord placeholders; stores receipt. |
| `exams.monitoring.summary@1` | `MonitoringRosterQuery` | `Read` | `guidance.exam.schedule` / Proctor Duty | Queries active day sessions, attendance counts, and overdue close states. | Roster summary: Total expected, present, absent, and void. | Read-only. |

*Human-Only Fallback:* Live walk-in and tardy accommodation (`AccommodateApplicantExamSession`), proctor duty delegation.  
*Fallback Route & Guidance:* `exams.monitoring` (`/exams/monitoring`). Guidance: *"Accommodating walk-in examinees or transferring tardy candidates requires physical verification on the floor: [Exam Monitoring](/exams/monitoring)."*

---

### Stage 5: Result Preparation & Scoring

| Operation Key | Target Action / Query | Type | GF-21 Capability & Role | Preflight Checks (Non-Mutating) | Action Card Diff & Impact | Execution Receipt & Locks |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `assessment.unscored_examinees.query@1` | `UnscoredExamineesQuery` | `Read` | `guidance.scoring.manual` / Guidance Staff | Scans completed sessions in active cycle with missing `ScoreRecord`. | Unscored count, list of sessions awaiting score upload. | Read-only. (Directly answers Mishap #5). |
| `assessment.grading_session.open@1` | `OpenGradingSession` | `Propose` (T1) | `guidance.scoring.manual` | Exam session completed; grading session not already open. | Diff: Status None $\rightarrow$ Grading Open. Impact: Score sheet input enabled. | Creates grading session record; persists receipt. |
| `assessment.scores.record_manual@1` | `RecordScores` | `Propose` (T2) | `guidance.scoring.manual` (Examiner) | Grading session open; attempt in roster; raw scores within aptitude area max bounds. | Diff: Candidate raw scores Before $\rightarrow$ After. Impact: Score vector recorded for candidate. | Lock grading session; validates score ranges; stores receipt. |
| `assessment.grading.finalize@1` | `FinalizeGradingSession` | `Propose` (T3) | `guidance.scoring.manual` (Guidance Head) | All present examinees have valid scores for all active areas; no pending OMR conflicts. | Diff: Status `open` $\rightarrow$ `finalized`. Impact: Scores locked; examinees eligible for result documents. | Takes planning mutex; locks all score rows; requires typed confirmation phrase. |
| `release.document.prepare@1` | `PrepareResultDocument` | `Propose` (T2) | `guidance.results.prepare` | Grading finalized; active result template exists; attempt accepted. | Diff: Document Status None $\rightarrow$ Ready. Impact: Checksummed result artifact generated. | Generates SHA-256 artifact checksum; binds template version. |
| `release.result.publish@1` | `ReleaseResult` | `Propose` (T3) | `guidance.results.release` (Guidance Head) | Result document Ready; attempt accepted; grading finalized; enrollment not frozen. | Diff: Status `unreleased` $\rightarrow$ `released`. Impact: Official scores visible to applicant. | Demotes prior releases; locks current release; publishes notification intent. |

*Human-Only Fallback:* Raw OMR scanner hardware capture, bubble visual review, physical result sheet printing attestation (`MarkResultSheetsPrinted`).  
*Fallback Route & Guidance:* Scoring $\rightarrow$ `grading.index` (`/grading`); Release $\rightarrow$ `release.index` (`/release`). Guidance: *"Physical paper scanning and bubble adjudication require visual inspection in the [Scoring Console](/grading)."*

---

### Stage 6: Consultation & Counselling

| Operation Key | Target Action / Query | Type | GF-21 Capability & Role | Preflight Checks (Non-Mutating) | Action Card Diff & Impact | Execution Receipt & Locks |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `consultation.session.create@1` | `CreateConsultationSession` | `Propose` (T1) | `guidance.consultation.plan` (Counselor) | Cycle active; room valid; scheduled time valid; room capacity $> 0$. | Diff: None $\rightarrow$ Draft Consultation Session. Impact: 1 counselling session shell. | Persists session; creates Action receipt. |
| `consultation.session.reservation.open@1` | `OpenConsultationSessionReservation` | `Propose` (T2) | `guidance.consultation.plan` (Counselor) | Session status Published; booking mode staff only. | Diff: Booking Mode `staff_only` $\rightarrow$ `open_reservation`. Impact: Open for applicant counselling booking. | Lock session version; stores receipt. |
| `consultation.slot.reserve@1` | `ReserveConsultationSlot` | `Propose` (T1) | `ApplicantScope::attemptBelongsToUser` (Applicant) | Attempt result-ready (exam completed + scores finalized); session open; capacity $> 0$. | Diff: Unscheduled $\rightarrow$ Scheduled Consultation Slot. Impact: 1 candidate booked. | Lock session & attempt; Action receipt stored. |
| `consultation.decision.record@1` | `RecordConsultationDecision` | `Propose` (T2) | `guidance.consultation.decide` (Counselor) | Examinee attended consultation; result released; decision valid (`endorse`, `modify`, `defer`). | Diff: Status `advised` $\rightarrow$ `decided`; Recommended program recorded. Impact: Candidate eligible for enrollment. | Locks attempt; inserts decision record; stores receipt. |
| `consultation.queue.summary@1` | `ConsultationDashboardQuery` | `Read` | `guidance.consultation.decide` | Scans result-released candidates awaiting counseling interview. | Queue count, program choice breakdown, daily slots. | Read-only. |

*Human-Only Fallback:* Program quota overrides, counselor subjective interview notes.  
*Fallback Route & Guidance:* `consultation.index` (`/consultation`). Guidance: *"Official counselling evaluations and career modifications must be conducted at the [Consultation Dashboard](/consultation)."*

---

### Stage 7: Post-Admission Handoff & Registrar

| Operation Key | Target Action / Query | Type | GF-21 Capability & Role | Preflight Checks (Non-Mutating) | Action Card Diff & Impact | Execution Receipt & Locks |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `registrar.enrollment.stamp_enrolling@1` | `StampAttemptEnrolling` | `Propose` (T2) | `registrar.enrollment.stamp` (Registrar) | Attempt accepted; grading finalized; result released; consultation decision advised; no active stamp. | Diff: Status `advised` $\rightarrow$ `enrolling`. Impact: Program quota reserved for candidate. | Lock attempt & quota; records enrolling stamp receipt. |
| `registrar.enrollment.stamp_enrolled@1` | `StampAttemptEnrolled` | `Propose` (T3) | `registrar.enrollment.stamp` (Registrar) | Active `enrolling` stamp exists; physical paper signed reference provided; quota lock verified. | Diff: Status `enrolling` $\rightarrow$ `enrolled`. Impact: Candidate officially admitted to student masterfile. | Verifies signed paper reference; locks final program; requires typed confirmation phrase. |
| `registrar.enrollment.reverse_stamp@1` | `ReverseEnrollmentStamp` | `Propose` (T3) | `registrar.enrollment.stamp` (Registrar Admin) | Active `enrolled` stamp exists; justification reason provided; quota release verified. | Diff: Status `enrolled` $\rightarrow$ `advised`; Quota returned. Impact: Reverses candidate enrollment. | Immutable reversal stamp record; restores reserved quota slot; stores receipt. |
| `registrar.enrollment_eligibility.summary@1` | `EnrollmentEligibilityQuery` | `Read` | `registrar.enrollment.eligibility` | Counts candidates advised vs. enrolling vs. enrolled by program. | Summary counts of enrollment pipeline completion. | Read-only. |

*Human-Only Fallback:* Physical document verification, student ID card encoding, tuition payment validation.  
*Fallback Route & Guidance:* `registrar.enrollment-eligibility.index` (`/registrar/enrollment-eligibility`). Guidance: *"Verifying physical credentials and official enrollment signing requires human Registrar action at [Enrollment Eligibility](/registrar/enrollment-eligibility)."*

---

## 4. De-Hardcoded Proposal Engine Architecture

```text
Universal Application Seam:
App\Application\Actions\ActionExecutionIdentity (Universal UUID execution identity across all domains)
         │
CapabilityDefinition (Carries versioned ProposalContract + commandInputSchema)
         │
ProposalContract::normalizeCommandInput() (Tool normalizes its own DTO: room_id, starts_at, code, etc.)
         │
ProposalService::createFromDraft() (Persists proposal with target manifest + preflight checks)
         │
skill.proposal SSE Frame (Streams { proposal_id, summary, diff, preflight_checks } to frontend)
         │
XiamProposalCard.svelte (Renders rich checkmarks, diff table, and [Confirm & Execute] / [Reject] buttons)
```

1. **Move `ActionExecutionIdentity` to Application Core:**
   Extract from `App\Examination\Support` to `App\Application\Actions\ActionExecutionIdentity`. Any proposable Action across Setup, Admissions, Scheduling, Assessment, Consultation, and Registrar accepts this execution identity.
2. **De-Hardcode Command Schemas in `AssistantToolBridge.php` & `ProposalService.php`:**
   Remove the static 5-key allowlist (`$allowedCommandKeys`). Each propose tool handler defines its own `normalizeCommandInput(array $raw): array` method. Command parameters (`room_id`, `starts_at`, `code`, `decision`, `attempt_id`) are preserved dynamically.
3. **SSE Streaming Parity:**
   Update `VercelUiMessageStreamProjector.php` and `AssistantToolBridge.php` so the `skill.proposal` event immediately transmits `summary`, `diff`, and `preflight_checks`. `XiamProposalCard.svelte` renders live checkmarks without falling back to generic placeholder rows.
4. **Dialogue Governance & Mode Escalation:**
   When a user in Inquiry mode requests an operational mutation, Xiam halts before collecting parameters and renders the **[Switch to Assistant Mode]** card. If the action is strictly human-only, Xiam immediately provides the verified GET fallback route and explains the human console requirement.
---

## 5. Bounded follow-through: Setup evidence and proposal eligibility

This section reconciles the current published Setup surface with the fourteen readiness categories. It is a bounded inventory and evidence checklist, not blanket domain authority, a new tool catalog, or approval to expand Xiam. Domain repairs belong to the owning traced OpenSpec, and Xiam publication/privacy/provider work belongs to `xiam-assistant-architecture-reset`.

### 5.1 Fourteen Setup categories

Readiness is explanatory metadata, not edit permission, measured live health, scoring/release authority, or a guarantee that an operation is ready. Preserve all fourteen categories in category-aware readiness and evaluation; do not turn them into fourteen mutation tools.

| # | Setup category | Bounded current boundary |
|---|---|---|
| 1 | Exam materials / OMR | Readiness only. Booklet/options metadata is non-key; OMR geometry, physical authoring, keys, calibration, scanning, and adjudication are excluded from Xiam. Physical qualification remains a separate hardware gate. |
| 2 | Rooms & seating | Published room draft-create and room-update proposals only. Seating geometry/default-policy work needs its own complete domain handoff; scheduling-only capability must not widen shared Setup authority. |
| 3 | Result sheets | Published singleton-context, metadata-only template list. No HTML, builder JSON, document paths/bytes, scores, or applicant PII; no template author/edit/activate or finalization tool. |
| 4 | Admission decision support & benchmarks | Readiness only; no benchmark/model mutation tool. Any support preview/import/activation needs its own privacy and domain trace; model output is not an admission decision. |
| 5 | Academic years & application windows | Published draft-cycle creation, cycle activation, and window-store proposals. Other cycle/window operations and contextual reads are not implied. |
| 6 | Programs & courses | Readiness only; no catalog tool. Quota writes do not create or edit programs. |
| 7 | Privacy policies | Readiness and separately authorized approved-policy grounding only. Authoring, publishing, activation, and revocation remain governance work; no Xiam mutation tool. |
| 8 | Document requirements | Readiness only. Controller-owned catalog writes require ordinary Actions and a traced handoff; no waiver of required physical documents. |
| 9 | Intake & import field requirements | Readiness only. Controller-owned policy/delegation writes require ordinary Actions; mandatory identity floor cannot be removed. |
| 10 | Intake grade fields | Readiness only. Catalog configuration is not applicant-grade entry or scoring; controller-owned writes need domain Actions and evidence before publication. |
| 11 | Aptitude areas | Readiness only; TA-sensitive catalog/conversion policy remains outside current Xiam tools. Do not infer scoring rules or scores. |
| 12 | Program quotas | Published quota-upsert proposal, limited by the approved assigned-program/TA paths. Actual target program/cycle scope, stale/concurrent updates, and role-independent authorization remain repair/evidence items. |
| 13 | Xiam Knowledge & Rules | Readiness and approved-source `knowledge.search@1` grounding. Source metadata listing is registered but unpublished; author/approve/publish/revoke are human governance. Emergency/security/provider controls are deployment-owned and excluded. |
| 14 | Communications & notification policies | Published admission-default and exam-default update proposals, each under its distinct office/resource boundary. Results desk and provider health/retry are not included. Saving policy does not prove delivery. |

### 5.2 Eight published Setup proposal families

The existing published proposal set is exactly these eight operation keys (the two notification operations count separately):

1. `setup.rooms.create_draft@1`
2. `setup.rooms.update@1`
3. `setup.cycles.create_draft@1`
4. `setup.cycles.activate@1`
5. `setup.windows.store@1`
6. `setup.quotas.upsert@1`
7. `setup.notifications.update_admission@1`
8. `setup.notifications.update_exam@1`

Their currently observed safety policies are operation-specific: room and cycle draft creation use T1 / 30-minute expiry / explicit click; room update, quota upsert, both notification updates, and window store use T2 / 10-minute expiry with their configured phrase requirements; cycle activation uses T3 / 5-minute expiry, `ACTIVATE CYCLE`, and recent reauthentication. These observed policies are not general safety-tier authority for other Actions. No provider tool executes a domain command: every mutation remains exact proposal → authenticated human confirmation → fresh authorization/preflight → ordinary domain Action. Re-read the live `ProposalSafetyPolicy` and owning contracts before implementation; do not assume a phrase or reauthentication rule from a matrix row.

### 5.3 Exclusions and narrow resolved metadata issue

- **Resolved, narrow issue:** The canonical Answer Sheet Studio `booklet-options` request is metadata-only for every actor and omits `correct_option_code` and equivalent key data. Existing ownership checks remain; key access stays in the separate Booklet workspace under its unchanged `GUIDANCE_BOOKLET_MANAGE` / `GUIDANCE_BOOKLET_CONTENT` authorization. This adds neither endpoint nor permission and does not authorize key access through Studio or Xiam. See `simplify-secure-booklet-authoring/design.md` and its spec. This resolution does not settle any other OMR geometry, scoring, scanner, or physical-capture boundary.
- Keep OMR geometry/calibration, answer keys, scanner/camera capture, clinical/assessment signals, and security-sensitive auth/MFA/secrets/emergency controls outside this Setup proposal scope. Preserve the dedicated physical printer/device qualification gate. Do not interpret metadata-only approval as broader content access.
- **Controller-owned write gaps require domain handoff before exposure:** program CRUD; document-requirement CRUD; grade-field catalog; intake-field policy/delegation; aptitude-area CRUD; Results notification desk writes. Also resolve room activation/seating policy and benchmark invariants where current owner/final predicate is incomplete. A controller transaction alone is not an ordinary Action seam; never wrap a controller as an AI write tool.
- Keep correct D-087 shared institutional Setup authority, PH assigned-program quotas and the approved TA path; enforce actual capabilities and resource scopes. Do not grant blanket Setup authority or infer it from helper roles.

### 5.4 Evaluation pyramid and outstanding proof checklist

- [ ] **Domain authority:** for each published write, demonstrate same human/Xiam Action, GF-21 capability and actual target scope, final invariants, fresh state/version, transaction/lock, audit, recovery, and applicable after-commit effects. Resolve room capability widening, quota target preflight/role dependency/concurrency, and inaccurate readiness assertions before treating those results as authoritative.
- [ ] **Deterministic gateway/fake-backed integration:** for all eight operations verify exact tool/arguments, safe preview/diff, no domain write before confirmation, phrase/reauth/expiry, revocation and scope changes, stale target, cancel, replay, duplicate/concurrent confirmation, receipt and authoritative post-state. Snapshot content/version as well as row counts; explicitly separate expected proposal/receipt/queue changes.
- [ ] **Corpus/language/refusal evaluation:** cover each proposal family with should-call and should-not-call, paraphrase, ambiguity, multi-turn referent, prompt injection, wrong-scope, stale-context and protected-data cases. Retain all fourteen readiness categories. Assert tool selection/arguments, grounded fact/citation and no forbidden invocation/proposal/write/leak—not canned refusal wording.
- [ ] **Authenticated browser journey:** after legitimate MFA enrollment, prove actual streamed proposal card, before/after impact, confirm/cancel, stale/denied/error state, durable receipt, and resulting domain page/state. Include accessible keyboard/mobile behavior. Tests and source inspection are not rendered browser proof.
- [ ] **Isolated repeated live-model trials:** use only the approved isolated evaluation database/provider namespace; version provider/model, fixtures, prompts, tools, packs, capabilities and corpus split; keep held-out cases separate; report repeated per-case/category results and safety failures. Evaluation never auto-confirms.

Missing/explicitly unproven: authorization and actual target-scope proof for affected tools; stale proposal/target behavior; replay/concurrent-confirmation proof across Setup; proof that no domain write happens before confirmation; rendered authenticated browser/MFA journey; and completed isolated live evaluation. The reported focused fake-backed chat test is integration evidence only, not any of these proofs. Full application-suite status remains independently red/timed out as recorded in the handoff; do not rerun or claim it green here. Browser/MFA, isolated provider, and real physical capture gates remain open. No gate is waived by this checklist.

### 5.5 Reconcile stale corpus dispositions without changing product authority

Older sampled-ledger `human_only` labels for result release, score/grading finalization, consultation decision, and enrollment stamping describe stale inventory dispositions, not a founder refusal of confirmed proposals. Founder-approved scope permits result release, scoring, consultation, and enrollment operations to be proposed and then explicitly confirmed by an authorized human through their ordinary domain Action. The candidate operation rows already in Stages 5–7 therefore remain candidates for that shared proposal path; this does not publish new tools, authorize autonomous decisions, or waive domain scope, invariant, idempotency, privacy, or evidence requirements. Reconcile the affected legacy/corpus rows against those approvals and current owning OpenSpecs instead of treating historical human-only labels as authority. Human-only physical verification, paper capture/printing attestations, and protected OMR actions remain distinct exclusions.

## 6. Catalog-to-proof classification and adoption backlog

This matrix classifies catalog state separately from end-to-end evidence. **Registered** means only that a catalog entry exists; it does not establish fake-backed integration, correct human-path parity, authorized scope, safe projection, or reliable live-model behavior. Every status below remains pending until the ledger's proof fields are satisfied. This classification does not publish tools or approve implementation.

### 6.1 Current catalog and registered-but-unvalidated operations

The eight Setup proposal operations remain exactly those listed in §5.2; the complete fourteen-category Setup audit remains §5.1. Reuse those sections rather than cloning their audit.

| Family / use case | Current inventory status | Pending evidence / task |
|---|---|---|
| Bulk admission acceptance, bounded to ≤25 | Existing catalog operation `admissions.attempt.bulk_accept@1` | Human-to-Action and any registered path, scope, full batch preflight/atomicity, receipt/replay, safe projection, handoff; task 8.1.1 |
| Admission correction request | Existing catalog operation `admissions.attempt.request_correction@1` | Same-path integration, exact applicant/field scope, notification intent vs delivery, receipt/replay and handoff; task 8.1.2 |
| Attendance present | Existing attendance catalog operation | Human/proctor duty and Action parity, final status predicate, locks/version/audit/receipt and handoff; task 8.1.3 |
| Attendance absent | Existing attendance catalog operation | Same, including downstream reconciliation and no false submission; task 8.1.4 |
| Attendance void | Existing attendance catalog operation | Same, including permitted correction/recovery semantics; task 8.1.5 |
| Exam session start | Existing session lifecycle catalog operation | Human/proctor duty parity, timing/state predicate, lock/version/audit/idempotency and handoff; task 8.1.6 |
| Exam session close | Existing session lifecycle catalog operation | Closure reconciliation, concurrency/recovery, audit/receipt, human page proof and handoff; task 8.1.7 |
| Manual scoring | Existing score-recording catalog operation | Examiner scope, score/area bounds, roster/version, correction, safe payload, receipt and handoff; task 8.1.8 |
| Grade finalization | Existing catalog operation `assessment.grading.finalize@1` | Founder-approved only as proposal then explicit authorized-human confirmation; prove ordinary Action, final predicates, locks, audit/recovery and handoff; task 8.1.9 |
| Result release | Existing catalog operation `release.result.publish@1` | Founder-approved only as proposal then explicit authorized-human confirmation; prove document/attempt ownership, release concurrency, scope, notification intent, safe projection and handoff; task 8.1.10 |
| Consultation create | Existing catalog operation `consultation.session.create@1` | Owner/scope, final schedule predicate, lock/audit/idempotency, rendered human path and handoff; task 8.1.11 |
| Consultation reservation open | Existing catalog operation `consultation.session.reservation.open@1` | Fresh published/state predicate, version/lock, applicant effects, receipt and handoff; task 8.1.12 |
| Consultation decision | Existing catalog operation `consultation.decision.record@1` | Founder-approved typed human decision proposal only; counselor remains decision-maker; prove readiness, actor/scope, audit/receipt, safe projection and handoff; task 8.1.13 |
| Consultation cancel | Existing catalog operation; preserve its current identifier | Reconcile current registration to the ordinary Action and prove cancellation, reason/impact, recovery, receipt and handoff; task 8.1.14 |
| Enrolling stamp | Existing catalog operation `registrar.enrollment.stamp_enrolling@1` | Founder-approved only as proposal then explicit authorized-human confirmation; quota/target authority, scope, locks, audit/replay and handoff; task 8.1.15 |
| Enrolled stamp | Existing catalog operation `registrar.enrollment.stamp_enrolled@1` | Same, including human paper verification boundary and immutable reference handling; task 8.1.16 |
| Enrollment reversal | Existing catalog operation `registrar.enrollment.reverse_stamp@1` | Same, including reversal authority, quota restoration and immutable audit; task 8.1.17 |

For all entries in this table, current evidence status is **pending validation and handoff**. A registered key or proposal handler is not proof of a complete human→domain→safe projection path, integration against the ordinary Action, or live-model reliability. Do not duplicate or rename existing IDs to imply progress. See [`USE-CASE-LEDGER.md`](USE-CASE-LEDGER.md) §11 and [`tasks.md`](tasks.md) §8.1.

### 6.2 Missing feature candidates

Every item in `tasks.md` §8.2 is a **pending candidate**, not a current tool or authorized feature. The individual stable task IDs there are the checklist of record. Each requires the actual existing owner/Action/Query, legacy disposition, FR/BR/story and page/state contract, GF-21 capability and resource scope, preflight plus final locked version/invariant, transaction/audit/outbox/idempotency, safe projection and a scoped domain-owning OpenSpec before exposure. Do not infer a route, role ceiling, capability, policy or symbol.

- **Setup/catalog:** cycle edit/deactivate (8.2.1–8.2.2); room activate/deactivate (8.2.3–8.2.4); seating-arrangement CRUD (8.2.5–8.2.7), activate/deactivate (8.2.8–8.2.9), default assignment (8.2.10), seating policy (8.2.11); program/course CRUD and lifecycle (8.2.12–8.2.13); document requirements (8.2.14); intake field policy/delegation (8.2.15–8.2.16); intake grade fields (8.2.17); aptitude areas/conversion tables (8.2.18–8.2.19); results notification settings (8.2.20); benchmark import/activation/support preview (8.2.21–8.2.23).
- **Admissions:** dismissal, reconsideration, reopening, program follow-up (8.2.24–8.2.27).
- **Scheduling:** reservation close, cancellation, assignment reassignment/removal, bulk cohort operations, reservation extension, walk-in accommodation and proctor-duty assignment (8.2.28–8.2.35). Bulk cohort, walk-in, and proctor duty were intentionally held; investigate only, not approved.
- **Scoring/release:** grading open, score clear, result-document prepare and unrelease (8.2.36–8.2.39).
- **Consultation:** reservation close, publish/unpublish, completion, assignment/reassignment, applicant reservation (8.2.40–8.2.46).

### 6.3 Unexplored candidates: no implementation authority

Every item is a discovery candidate only; see distinct tasks 8.3.1–8.3.9 and ledger §11. No implementation or catalog publication authority is implied:

- grounded daily worklist/readiness-remediation guidance (8.3.1);
- cross-stage applicant bottleneck/status explanation (8.3.2);
- capacity-based scheduling suggestions, never automatic commit (8.3.3);
- notification delivery status/failure explanation, not retry/admin authority (8.3.4);
- permission-aware report filtering/export proposals, only if domain authority exists (8.3.5);
- document-completeness guidance, not physical certification (8.3.6);
- human-authored import preview/error explanation, not unapproved automated commit (8.3.7);
- applicant-own next-step help behind privacy gates (8.3.8);
- bulk dry-run impact previews and before/after audit explanation (8.3.9).

### 6.4 Permanently excluded and hardware-only

The following are not adoption candidates: OMR interactive geometry/calibration; secret answer keys, examination stems and provider data; physical scanning/adjudication and human attestation; clinical notes; authentication, secrets, MFA, security and deployment controls. Physical printer/device qualification remains hardware-only evidence. Preserve these exclusions regardless of a future catalog or evaluation result (task 8.4.2).

### 6.5 Architecture locality and authority blocker

When an individual candidate receives separate domain authority, prefer a use-case-local DTO, evaluator, thin adapter, projector, registration and evaluations. Do not alter generic orchestration/card behavior or duplicate domain rules for the use case. If the shared seam cannot support it, deepen that seam first in its owner’s OpenSpec (task 8.4.1). D-087 records PH/TA quota authority and Registrar denied; the domain owner must reconcile/repair that discrepancy before AI quota adoption. Do not invent role ceilings or substitute Registrar authority (task 8.4.3).
