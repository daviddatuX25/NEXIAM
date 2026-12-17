# Stage Activity Diagrams

These Mermaid `flowchart` subgraphs are **actor-lane/activity views**: lanes name the responsible actor or system boundary and arrows show requests, decisions and handoffs. `stateDiagram-v2` views represent the lifecycle of a **distinct state owner**; they do not collapse separate aggregates into a single state. Canonical diagrams depict verified post-fix behavior for completed waves. A source-only, unexercised, blocked or excluded branch is labeled as such rather than implied by the drawing. Wave 0 runtime/capture evidence is indexed in the [Feature Map](FEATURE-MAP.md) and [Capstone Plate Guide](CAPSTONE-DEMO-AND-PLATE-GUIDE.md).

## Wave 0 — Institutional Setup, Wayfinding & Staff Delegation

**Wave 0 verification note:** Post-fix Compose preview and exact-operation confirmation of `demo:stage setup` both succeeded. The Admin Lead lookup now scopes through the active staff profile. The doctor is a read-only readiness projection/checklist, not a seeder. Public venue API runtime evidence returned all five canonical rooms (`ITBR-106`, `RM-101`, `RM-LabA`, `CC-01`, `REG-WIN-1`); protected document-template and OMR table counts remained unchanged. Automated test evidence and precise non-claims are in the [Wave 0 evidence ledger](CAPSTONE-DEMO-AND-PLATE-GUIDE.md#wave-0-live-defense-presenter-script).

### Cross-role actor lanes

```mermaid
flowchart LR
  subgraph ADMIN[Institutional Admin Lead]
    A0[Open Setup readiness hub]
    A1{GF-21: setup.institution.manage}
    A2[Manage cycles and institutional setup]
    A3[Manage institutional policies]
    A4[Open staff directory]
    A5{GF-21: setup.institution.delegate}
    A6[Grant / revoke scoped Setup delegation]
  end
  subgraph HR[HR Administrator]
    H0[Open personnel directory]
    H1{GF-21 staffing rank / office scope}
    H2[Create or edit eligible staff]
    H3[Activate / deactivate account]
  end
  subgraph GUIDANCE[Guidance Counselor / Registrar Admin]
    G0[Open Programs / Departments]
    G1{GF-21: setup.programs.manage}
    G2[Edit catalog and availability]
    G3[Open rooms / wayfinding editor]
    G6{GF-21: setup.rooms.manage}
    G7[Author room location and visual metadata]
    G4{GF-21: guidance.exam.schedule}
    G5[Save arrangement / room default]
  end
  subgraph PUBLIC[Public / Applicant Wayfinding Companion]
    P0[Request GET /api/wayfinding/venues]
    P1[Render VenueCompassHud]
    P2[Select venue and inspect entrance / directions]
  end
  subgraph SYSTEM[System / Audit]
    S0[Resolve Institution::current()->id]
    S1[FormRequest validation]
    S2{Valid payload and current scope?}
    S3[Execute Action / commit transaction]
    S4[Append attributable audit event]
    S5[Return field errors / 403 / 404]
    S6[Project active geolocated venues]
    S7[Deactivate account: auto-revoke setup and TA delegations]
  end

  A0 --> A1
  A1 -->|allow| S0 --> A2
  A1 -->|deny| S5
  A2 --> S1 --> S2
  S2 -->|invalid| S5
  S2 -->|valid, same institution| S3 --> S4
  A3 --> S1
  A4 --> H0
  A5 -->|allow| A6 --> S1
  A5 -->|deny| S5
  H0 --> H1
  H1 -->|HR / eligible lower rank in own office| H2 --> S1
  H1 -->|peer, higher rank, foreign office| S5
  H2 --> S3 --> S4
  H3 --> S3 --> S7 --> S4
  G0 --> G1
  G1 -->|allow| G2 --> S1
  G1 -->|deny| S5
  G3 --> G6
  G6 -->|allow| G7 --> S1 --> S2
  G6 -->|deny| S5
  G7 -->|save| S3 --> S4
  G4 -->|allow| G5 --> S1 --> S2
  G4 -->|deny| S5
  S0 -->|scope all writes and reads| S1
  P0 --> S6 --> P1 --> P2
  S6 -->|active room with paired coordinates| P1
  S6 -->|inactive or incomplete coordinates excluded| P1
  S3 -->|committed changes only| S4
```

**Request/scope notes:** Setup writes are authorized by GF-21 `CapabilityAuthorizer`, not role-helper strings. Relevant gates include `setup.institution.manage`, `setup.programs.manage`, `setup.rooms.manage`, `setup.institution.delegate`, and `guidance.exam.schedule`. Controllers/FormRequests/Actions resolve current-institution ownership; `Institution::current()->id` is the tenant boundary. Store/update payload errors return to the relevant form; absent capability or foreign resource is denied. The public `GET /api/wayfinding/venues` is outside the authenticated staff route group and projects only active current-institution rooms with coordinates. Wave 0 runtime confirmation returned five venues, including both conventional exam rooms and the three assembly/service locations.

### Lifecycle owner: `AcademicCycle` and `ApplicationWindow`

```mermaid
stateDiagram-v2
  [*] --> CycleDraft: CreateAcademicCycle (FormRequest valid)
  CycleDraft --> CycleDraft: UpdateAcademicCycle / optimistic current record
  CycleDraft --> CycleActive: ActivateAcademicCycle
  CycleActive --> CycleActive: UpdateAcademicCycle
  CycleActive --> CycleInactive: DeactivateAcademicCycle
  CycleInactive --> CycleActive: ActivateAcademicCycle
  CycleActive --> CycleActive: another cycle activation follows institutional uniqueness rules

  state "ApplicationWindow (separate owner, cycle-bound)" as Window {
    [*] --> WindowDraft: StoreApplicationWindow
    WindowDraft --> WindowOpen: valid dates and publish/open transition
    WindowOpen --> WindowClosed: close/end boundary
    WindowClosed --> WindowOpen: only if allowed by current policy
  }
```

Cycle activation and window publication are separate state owners. FormRequests validate school year, semester and date ordering; selected cycle must belong to the current institution. Windows do not become active merely because a cycle is active. Activation/history/audit details are owned by the corresponding Actions.

### Lifecycle owner: `Room` and public Wayfinding venue

```mermaid
stateDiagram-v2
  [*] --> RoomInactive: CreateRoom (or seeded inactive)
  RoomInactive --> RoomActive: Activate room
  RoomActive --> RoomActive: UpdateRoom with valid current-institution fields
  RoomActive --> RoomInactive: Deactivate room

  state "Wayfinding eligibility is a derived projection, not Room status" as Venue {
    [*] --> NotPublished: inactive OR latitude/longitude incomplete
    NotPublished --> Published: active AND paired valid latitude + longitude
    Published --> Published: building, floor, 3:4 visual asset or directions updated
    Published --> NotPublished: deactivate OR remove coordinate pair
  }

  state "Room default seating arrangement (separate relation)" as DefaultArrangement {
    [*] --> NoDefault
    NoDefault --> DefaultAssigned: SetRoomDefaultSeatingArrangement
    DefaultAssigned --> DefaultAssigned: change to eligible active arrangement
    DefaultAssigned --> NoDefault: clear default / arrangement no longer eligible
  }
```

Latitude and longitude are nullable as a pair and bounded to WGS84 ranges; public venues require both. Verified Wave 0 room data includes `RM-101`, `RM-LabA`, `ITBR-106`, `CC-01`, and `REG-WIN-1`, each with spatial metadata and 3:4 SVG `photo_path`; the API returned all five. The SVGs are illustration assets, not evidence of uploaded WebP or physical doorway sensing. Seating is a distinct capability-gated owner. Material/OMR source records are not changed to demonstrate this lifecycle.

### Lifecycle owner: Setup delegation and Test Administrator delegation

```mermaid
stateDiagram-v2
  state "InstitutionalSetupDelegation" as SetupDelegation {
    [*] --> SetupInactive
    SetupInactive --> SetupActive: GrantInstitutionalSetupDelegation
    SetupActive --> SetupActive: revise authorized scopes (cycles / rooms / programs)
    SetupActive --> SetupRevoked: RevokeInstitutionalSetupDelegation
    SetupActive --> SetupRevoked: target staff deactivated
  }
  state "TA capability grant (separate delegation owner)" as TADelegation {
    [*] --> TAAbsent
    TAAbsent --> TAActive: GrantTestAdministratorCapabilities
    TAActive --> TARevoked: RevokeTestAdministratorCapabilities
    TAActive --> TARevoked: target staff deactivated
  }
```

Setup delegation is gated by `setup.institution.delegate`; TA delegation is separately gated by `guidance.ta.delegate`. Deactivation revokes active grants automatically. HR and office-rank rules constrain personnel mutations; grant and revoke events remain attributable. The granted capabilities are the actual decision inputs; helper roles only support identity/seed behavior.

### Lifecycle owner: `PublicAnnouncement` and `PublicPolicy`

```mermaid
stateDiagram-v2
  state "PublicAnnouncement" as Announcement {
    [*] --> AnnouncementDraft
    AnnouncementDraft --> AnnouncementPublished: PublishAnnouncement (source + revision authorized)
    AnnouncementPublished --> AnnouncementWithdrawn: WithdrawAnnouncement (reason required)
    AnnouncementWithdrawn --> AnnouncementDraft: revise as a new/current draft revision
  }
  state "PublicPolicy" as Policy {
    [*] --> PolicyDraft
    PolicyDraft --> PolicyPublished: PublishPublicPolicy
    PolicyPublished --> IntakePolicyDesignated: DesignateIntakePublicPolicy (expected current id/version)
    IntakePolicyDesignated --> PolicyPublished: designate another current eligible policy
    PolicyPublished --> PolicyWithdrawn: WithdrawPublicPolicy (reason required)
    IntakePolicyDesignated --> PolicyWithdrawn: withdraw through authorized policy lifecycle
  }
```

Announcement and policy sources have independent source ownership and publish capabilities. Request UUID/revision checks reject stale writes; client input cannot self-designate intake policy. Only the designated published intake policy satisfies the application-intake policy prerequisite. Retraction/withdrawal preserves history; it is not deletion. The Wave 0 demo uses canonical `program:BSIT`; no BSN course/persona is introduced.

## Waves 1–7 — Promoted and pending diagrams

Waves 1–6 are promoted with verified post-fix actor lanes and distinct lifecycle owners. Wave 7 remains pending its post-fix runtime gate.

### Wave 1 — Review / application (`review`)

**Status: post-fix-verified.** Wave 1 passed browser verification at mobile-first 390×844 and desktop 1440×900. Detailed IDs, status and evidence appear in the [Feature Map](FEATURE-MAP.md). Import routes are not part of this browser run; their diagram remains unpromoted/source-reviewed.

#### Cross-role actor lanes — application, inquiry and Registrar review

```mermaid
flowchart LR
  subgraph APPLICANT[Applicant — Mobile-First 390×844]
    A0[Open /apply]
    A1[Complete intake + consent]
    A2[POST submission]
    A3[Open /applicant/login]
    A4[Enter access key + birthdate]
    A5[Open /applicant/portal]
    A6{A1/A2/A4: status and notice?}
    A7[Read needs_correction notice banner]
    A8[Open correction form and resubmit]
    A9[Open /applicant/admission-support]
    A10[Tap New inquiry — min-h-[44px]]
    A11[Send inquiry and read reply]
  end
  subgraph REGISTRAR[Registrar Clerk / Admin]
    R0[Open /admissions queue]
    R1[Open /admissions/{attempt}]
    R2{B2: decide}
    R3[AcceptAdmissionAttempt]
    R4[RequestApplicationCorrection]
    R5[DismissAdmissionAttempt]
    R6[B4: verify document checklist]
    R7[Bulk action: pre-resolve target set]
    R8[Reply / resolve office inquiry in /staff/inquiries]
  end
  subgraph COUNTERPART[Guidance / Registrar Support Counterpart]
    C0[Open scoped /staff/inquiries]
    C1[Read and reply in authorized office queue]
  end
  subgraph SYSTEM[System / Queue / PracticeRecordGuard]
    S0[SubmitAdmissionRequest validation]
    S1[SubmitAdmissionAttempt: lock and recheck cycle/window/policy]
    S2{Current intake, consent, identity and cycle valid?}
    S3[Commit pending attempt, audit, hashed challenge, notice intents]
    S4[After-commit enqueue notification intents]
    S5[ApplicantLoginRequest validation]
    S6[AuthenticateApplicantWithAccessKey]
    S7{Challenge unconsumed/unexpired + birthdate matches?}
    S8[Regenerate session; pull confirmation key once]
    S9[PracticeRecordGuard resolves typed Operation provenance]
    S10[Resolve Operation root: admission.office-inquiry.create/send/resolve]
    S11{Actor/operation/institution/workspace allowed?}
    S12[Commit inquiry message or resolution; append audit]
    S13[Request FormRequest validation]
    S14{Attempt target institution + workspace match?}
    S15[Accept / request correction / dismiss / verify document Action]
    S16[Commit transition, audit and after-commit notice intent]
    S17[Bulk pre-resolution detects stale/foreign/conflicting targets]
    S18[Return field errors / 403 / 404 / version conflict]
  end

  A0 --> A1 --> A2 --> S0 --> S1 --> S2
  S2 -->|invalid / stale| S18
  S2 -->|valid| S3 --> S4 --> A3
  A3 --> A4 --> S5 --> S6 --> S7
  S7 -->|invalid / throttled| S18
  S7 -->|valid| S8 --> A5 --> A6
  A6 -->|needs_correction notice| A7 --> A8
  A6 -->|pending / accepted / other own state| R0
  A8 --> S0 --> S1
  A9 --> A10 --> S9 --> S10 --> S11
  A11 --> S9
  C0 --> S9 --> S10 --> S11
  S11 -->|authorized and valid Operation| S12 --> C1 --> A11
  S11 -->|denied / invalid provenance| S18
  R0 --> R1 --> R2
  R2 -->|accept| R3 --> S13
  R2 -->|request correction| R4 --> S13
  R2 -->|dismiss| R5 --> S13
  R1 --> R6 --> S13
  R0 --> R7 --> S17
  S17 -->|all targets resolved and conflict-free| S14
  S17 -->|foreign, stale, missing or conflicting item| S18
  R3 --> S14
  R4 --> S14
  R5 --> S14
  S13 --> S14
  S14 -->|denied / stale| S18
  S14 -->|allowed| S15 --> S16 --> A5
  C1 --> A11
  R8 --> C0
```

The applicant-facing execution starts at 390×844 before desktop parity. A1/A2/A4 task mapping is respectively sign-in/navigation, status lookup, and notice lookup; A3 exercises Applicant Office Inquiry and is not represented by a false COM ID. `PracticeRecordGuard` now resolves the typed `Operation` root for create/send/resolve, rather than trusting an opaque practice-record id. B1 is queue/detail review; B2 is accept/correction/dismiss; B4 is document verification. Bulk actions pre-resolve the target workspace/institution and report conflicts rather than silently crossing scope. A correction request creates a position-0 `needs_correction` notice in the demo `review` stage; the committed intent queues after transaction commit. Import UCs IMP-001–004 remain unexercised in these lane diagrams.

#### Owner-specific lifecycle: `AdmissionAttempt`

```mermaid
stateDiagram-v2
  [*] --> pending: SubmitAdmissionAttempt
  pending --> pending: valid applicant correction/amendment
  pending --> needs_correction: RequestApplicationCorrection
  needs_correction --> pending: Correct / resubmit with current version
  pending --> accepted: AcceptAdmissionAttempt
  needs_correction --> accepted: AcceptAdmissionAttempt when permitted
  pending --> dismissed: DismissAdmissionAttempt
  dismissed --> pending: ReopenAdmissionAttempt
  dismissed --> archived: ArchiveAdmissionAttempt
  archived --> pending: ReopenAdmissionAttempt
  accepted --> pending: ReconsiderAdmissionAttempt (reasoned, separate transition)
```

`needs_correction` notice is generated for the demo review-stage fixture at position zero and shown as a portal banner. Reissue-access-key is a credential operation, not an AdmissionAttempt status; its confirmation secret is pulled from session once and does not persist across refresh.

#### Owner-specific lifecycle: `ApplicantDocumentVerification` checklist item

```mermaid
stateDiagram-v2
  [*] --> pending
  pending --> missing: checklist opened / no artifact
  pending --> verified: VerifyAdmissionAttemptDocument (valid evidence)
  missing --> verified: VerifyAdmissionAttemptDocument (valid evidence)
  pending --> deficient: VerifyAdmissionAttemptDocument (reasoned deficiency)
  missing --> deficient: VerifyAdmissionAttemptDocument (reasoned deficiency)
  deficient --> verified: resubmitted evidence accepted
  verified --> deficient: later authorized re-review finds deficiency
```

The checklist item is independently owned from application review status. Verification/deficiency actions require the appropriate capability, attempt scope, item and expected version; document-type applicability and later handoff remain in their owning contracts.

#### Owner-specific lifecycle: `ApplicantOfficeInquiry` and typed `Operation`

```mermaid
stateDiagram-v2
  state "ApplicantOfficeInquiry" as Inquiry {
    [*] --> open
    open --> unread: applicant message / staff reply arrives
    unread --> read: recipient reads current thread
    read --> unread: new message arrives
    unread --> resolved: authorized staff resolves inquiry
    read --> resolved: authorized staff resolves inquiry
    resolved --> open: authorized reopen where supported
  }
  state "Operation idempotency/provenance" as Operation {
    [*] --> prepared
    prepared --> claimed: typed Operation root resolved and authorized
    claimed --> committed: action commits create/send/resolve
    committed --> replayed: same operation identity/payload replay
    committed --> conflict: changed payload or stale/foreign root
    prepared --> denied: PracticeRecordGuard rejects provenance/scope
  }
```

Inquiry unread/read is a projection/read marker, not the thread's authorization owner. Every practice record write resolves its root typed `Operation`; duplicate same-operation requests follow idempotency rules, and changed/foreign operations fail closed. The A3 UI journey is captured under [SUPP-04](CAPSTONE-DEMO-AND-PLATE-GUIDE.md#wave-1-plate-captures-and-live-defense-script).

### Wave 2 — Reservation / scheduling (`reservation`)

**Status: post-fix-verified** for exercised scheduling, reservation, assignment, direct-assessment, and applicant-schedule branches. Current live publication remains blocked by protected OMR booklet `#8` missing required `content_hash`; the diagram marks that material preflight branch explicitly. Verification: Vite build/Pint passed; Vitest `EntityRowActions` 4/4 and scheduling search focus test passed; five focused Pest suites passed (30 tests total). See [Wave 2 Feature Map](FEATURE-MAP.md) and [Wave 2 defense/capture evidence](CAPSTONE-DEMO-AND-PLATE-GUIDE.md#wave-2-plate-captures-and-live-defense-script).

#### Cross-role actor lanes — scheduling, reservation, distribution, publication and applicant schedule

```mermaid
flowchart LR
  subgraph GUIDANCE[Guidance Counselor / Test Admin]
    G0[Open /examination]
    G1[C1: create session draft]
    G2[Open row action menu]
    G3[Open Reservation]
    G4[Close Reservation — Staff Only]
    G5[Preview Auto-Distribute]
    G6[Commit distribution]
    G7[Publish session]
    G8[Open waitlist pool]
    G9[Create Direct Assessment]
  end
  subgraph APPLICANT[Applicant — Mobile-First 390×844]
    A0[Open /applicant/schedule]
    A1[Load assigned schedule]
    A2[Select open eligible slot]
    A3[Reserve slot]
    A4[Tap Find Venue]
    A5[View VenueCompassHud]
  end
  subgraph REGISTRAR[Registrar — Continuous Auto-Assign Trigger]
    R0[Accept eligible admission attempt]
    R1[Invoke AutoAssignEligibleAttempt]
  end
  subgraph SYSTEM[System / AssignmentInvariant / Wayfinding API]
    S0{guidance.exam.schedule and institution scope?}
    S1[CreateExamSession]
    S2[FormRequest validates session fields]
    S3{Draft and current version?}
    S4[OpenExamSessionReservation / CloseExamSessionReservation]
    S5[ApplicantSlotCalendar: draft + open + capacity projection]
    S6[ReserveExamSlot: lock session/assignment, recheck capacity]
    S7[PreviewCohortDistribution]
    S8[CommitCohortDistribution; preserve auto_assign_enabled]
    S9[AssignmentInvariant validates draft roster mutation]
    S10[PublishExamSession locks final roster]
    S11{Material/room preflight passes?}
    S12[BLOCK: protected OMR booklet #8 missing content_hash]
    S13[Published: booking_mode=staff_only; auto_assign_enabled=false]
    S14[Assignment projection: assigned/reserved]
    S15[GET /api/wayfinding/venues]
    S16[Structured venue DTO: RM-PL-DEF / ITBR-106]
    S17[Check-in/present only; examCompleted=false]
    S18[Submission/session completed; examCompleted=true]
    S19[Return validation / 403 / 404 / capacity / conflict]
  end

  G0 --> S0
  S0 -->|allowed| G1 --> S1 --> S2 --> S3
  S0 -->|denied| S19
  S2 -->|invalid| S19
  S3 -->|valid draft| G2
  G2 --> G3 --> S4 --> S3
  G2 --> G4 --> S4 --> S3
  G5 --> S7 --> G6 --> S8 --> S9
  G1 --> S9
  S9 -->|valid draft/capacity| S14
  S9 -->|published/stale/foreign/conflict| S19
  G7 --> S10 --> S11
  S11 -->|fails| S12 --> S19
  S11 -->|passes| S13 --> S14
  A0 --> A1 --> S5
  S5 -->|eligible open draft slot, available capacity| A2 --> A3 --> S6
  S5 -->|closed/published/full| S19
  S6 -->|reserve committed| S14
  S6 -->|capacity changed / stale / foreign attempt| S19
  R0 --> R1 --> S9 --> S14
  A1 --> A4 --> S15 --> S16 --> A5
  S14 -->|exam day QR check-in or present| S17
  S17 -->|submission and session close| S18
  G8 -->|scoped waitlist view| S14
  G9 -->|authorized direct path| S1
```

**Verified behavior and boundary:** C1 covers draft creation and capacity inspection, not publication. Reservation controls are draft-only; applicant calendar and `ReserveExamSlot` jointly recheck draft/open state and capacity. Distribution preview is separate from commit; commit preserves the configured `auto_assign_enabled` flag. Registrar acceptance is the continuous auto-assignment trigger, using the shared assignment invariant. Publish locks the final roster and only proceeds after material preflight; current version is blocked because protected booklet `#8` has no `content_hash`. A5 observes assigned schedule only; self-booking is adjacent. `ApplicantScheduleController` sends a structured venue DTO consumed by `Schedule.svelte` / `VenueCompassHud.svelte`; the visible `RM-PL-DEF` / `ITBR-106` entrance is a static 3:4 asset, not evidence of actual GPS or indoor positioning. QR check-in/present is not exam completion; submission/session completion is a different projection.

#### Owner-specific lifecycle: `ExamSession.status`

```mermaid
stateDiagram-v2
  [*] --> draft: CreateExamSession
  draft --> draft: Update draft / roster / reservation configuration
  draft --> published: PublishExamSession only after material and roster preflight
  published --> draft: UnpublishExamSession when permitted
  published --> in_progress: StartExamSession
  in_progress --> completed: CloseExamSession / all completion reconciliation
  draft --> cancelled: CancelExamSession
  published --> cancelled: CancelExamSession where allowed
  in_progress --> cancelled: Cancel only under the owning permitted policy
  note right of published: Publication locks final roster; booking_mode resets to staff_only; auto_assign_enabled=false
  note right of draft: Current publish candidate is blocked by protected booklet #8 missing content_hash
```

#### Owner-specific lifecycle: orthogonal draft booking controls

```mermaid
stateDiagram-v2
  [*] --> StaffOnlyAutoOff: draft / staff_only / auto_assign_enabled=false
  StaffOnlyAutoOff --> StaffOnlyAutoOn: enable automatic assignment
  StaffOnlyAutoOn --> StaffOnlyAutoOff: disable automatic assignment
  StaffOnlyAutoOff --> OpenReservationAutoOff: OpenExamSessionReservation
  OpenReservationAutoOff --> StaffOnlyAutoOff: CloseExamSessionReservation (Staff Only)
  StaffOnlyAutoOn --> OpenReservationAutoOff: open reservation resets auto_assign_enabled=false
  OpenReservationAutoOff --> StaffOnlyAutoOff: close reservation preserves false
  OpenReservationAutoOff --> PublishedLocked: PublishExamSession
  StaffOnlyAutoOff --> PublishedLocked: PublishExamSession
  state "Staff-only, auto assign off" as StaffOnlyAutoOff
  state "Staff-only, auto assign on" as StaffOnlyAutoOn
  state "Open for reservation, auto assign off" as OpenReservationAutoOff
  state "Published controls locked" as PublishedLocked
```

These are orthogonal draft configuration values, not independent lifecycle status. Bulk `bulkBookingMode` delegates to the mode Action; `CommitCohortDistribution` preserves the automatic-assignment flag. Reservation open/close actions validate draft status. Publication moves the session to the locked state.

#### Owner-specific lifecycle: `ExamAssignment` and exam-day projection

```mermaid
stateDiagram-v2
  [*] --> assigned: Staff assignment / continuous auto-assign
  [*] --> reserved: Applicant ReserveExamSlot
  assigned --> published_assignment: PublishExamSession locks roster
  reserved --> published_assignment: PublishExamSession locks roster
  published_assignment --> checked_in_present: QR check-in / attendance present
  checked_in_present --> checked_in_present: applicant schedule examCompleted=false
  checked_in_present --> submitted: attendance submission recorded
  submitted --> completed_assignment: session completed / reconciliation
  completed_assignment --> completed_projection: examCompleted=true
  note right of checked_in_present: Check-in/presence alone MUST NOT set examCompleted
```

`ExamAssignment` allocation, session publication lock, attendance, submission and schedule summary are distinct owners/projections. The fixed portal projection no longer labels QR check-in as completed examination.

### Wave 3 — Conduct / attendance (`conduct`)

**Status: post-fix-verified.** Wave 3 conduct, monitoring, attendance, session extension/closure, and walk-in accommodation passed post-fix verification. Runtime session `EX-WAVE3-CONDUCT` is in `ITBR-106`: Carlos is unmarked (C8 Ready-to-Attempt), Mina present, Leo absent, and Nina walk-in ready. Single-set booklet distribution returns unavailable. See the [Feature Map](FEATURE-MAP.md) and [Wave 3 presenter evidence](CAPSTONE-DEMO-AND-PLATE-GUIDE.md#wave-3-plate-captures-and-live-defense-script).

#### Cross-role actor lanes — monitoring, attendance, session lifecycle and accommodation

```mermaid
flowchart LR
  subgraph PROCTOR[Proctor Duty Staff — guidance.clerk]
    P0[Open /exams/monitoring]
    P1[Select assigned session]
    P2[Open Proctor Station /exams/sessions/{id}/monitoring]
    P3[Single-click Present / Absent / Void]
    P4[Extend +15m]
  end
  subgraph TESTADMIN[Test Admin — guidance.counselor]
    T0[Open scoped monitoring roster]
    T1[Review examinee and status]
    T2[Open Walk-in Accommodation]
    T3[Select Nina walk-in candidate]
    T4[Close session]
  end
  subgraph APPLICANT[Applicant — Mobile-First 390×844]
    A0[Open /applicant/schedule]
    A1[See checked-in, in-progress attendance message]
    A2[Do not show Exam Completed without submission]
  end
  subgraph SYSTEM[System / Planning Mutex / AssessmentAdministration]
    S0{Capability + institution + workspace + duty valid?}
    S1[MonitoringRosterQuery]
    S2[RecordExamAttendance]
    S3[FormRequest validates status/reason/version]
    S4[Lock session under planning mutex]
    S5{Session published/in progress and target eligible?}
    S6[ExtendExamSession]
    S7[CloseExamSession: present-only reconciliation]
    S8[AccommodateApplicantExamSession in transaction]
    S9{Accepted + same cycle/institution/workspace?}
    S10[BindAssessmentAdministration::bindScheduledAssignment]
    S11[Set test_instrument_version_id + binding_revision]
    S12[Commit assignment, binding and audit]
    S13[Project attendance/submission independently]
    S14{Submission recorded?}
    S15[examCompleted=false; Checked in — examination in progress]
    S16[examCompleted=true only after submitted/completed]
    S17[403 / 404 / validation / lifecycle conflict]
  end

  P0 --> S0
  P1 --> S0
  S0 -->|allowed| S1 --> P2 --> T1
  S0 -->|denied| S17
  T0 --> S0
  T1 --> P3 --> S3 --> S2
  S3 -->|invalid| S17
  S2 --> S4 --> S5
  S5 -->|eligible| S13
  S5 -->|stale/closed/out-of-scope| S17
  P4 --> S3 --> S4 --> S5
  S5 -->|extend permitted| S6 --> S4
  T4 --> S3 --> S4 --> S5
  S5 -->|close| S7 --> S13
  T2 --> T3 --> S8 --> S9
  S9 -->|valid candidate| S10 --> S11 --> S12 --> S13
  S9 -->|rejected / wrong institution, cycle or workspace| S17
  S13 --> S14
  S14 -->|no submission, including absent/void| S15 --> A0 --> A1 --> A2
  S14 -->|submission and completion evidence| S16 --> A0 --> A1
```

Proctor scope is the assigned current `ProctorDuty`; Test Admin scope is the scheduling capability and current institution/workspace. Attendance routes and Actions reauthorize targets. `ExtendExamSession` and `CloseExamSession` operate through the planning mutex. Session closure reconciles **present** examinees only; absence/void is not silently converted to submitted. Walk-in binding and accommodation occur in one transaction, setting assessment version and binding revision. Applicant schedule copy shows checked-in/in-progress without labeling it completed.

#### Owner-specific lifecycle: session conduct

```mermaid
stateDiagram-v2
  [*] --> published: Published roster ready for Exam Day
  published --> in_progress: StartExamSession under planning mutex
  in_progress --> in_progress: ExtendExamSession (+15 minutes)
  in_progress --> completed: CloseExamSession / present-only reconciliation
  published --> cancelled: Cancel session under permitted policy
  in_progress --> cancelled: Cancel only when policy permits
  note right of in_progress: Attendance actions do not themselves complete the session
```

#### Owner-specific lifecycle: examinee attendance and submission

```mermaid
stateDiagram-v2
  state "Attendance owner" as Attendance {
    [*] --> unmarked
    unmarked --> present: RecordExamAttendance(Present) / QR check-in
    unmarked --> absent: RecordExamAttendance(Absent)
    unmarked --> void: RecordExamAttendance(Void)
    present --> void: authorized correction / void
  }
  state "Submission owner" as Submission {
    [*] --> not_recorded
    not_recorded --> submitted: Record exam submission
    submitted --> reconciled: CloseExamSession / valid present-only reconciliation
  }
  state "Applicant schedule projection" as Projection {
    [*] --> examCompleted_false
    examCompleted_false --> in_progress_checked_in: present/check-in with no submission
    in_progress_checked_in --> examCompleted_false: absent or void with no submission
    in_progress_checked_in --> examCompleted_true: submission/completion evidence
  }
```

Attendance and submission are distinct state owners. `present` or QR check-in alone keeps `examCompleted=false`; absent/void without a submission also remains false. Applicant schedule copy for the live in-progress checked-in examinee is **“Attendance recorded — examination in progress, Checked in”**, never “Exam Completed.”

### Wave 4 — Grading / OMR (`grading`)

**Status: post-fix-verified for the routes and visible behavior below.** The registered page routes are `/grading`, `/grading/sessions/{id}`, `/grading/sessions/{id}/attempts/{attempt}`, `/grading/sessions/{id}/omr`, and `/grading/omr`. The evidence covers rendered software pages plus the separate manual scoring progression on `0–100`; manual scoring does not replace C2's OMR task. Physical OMR camera/sheet hardware and uncertain-mark adjudication remain **EXCLUDED** from C2. See the [Wave 4 use-case map](FEATURE-MAP.md#wave-4--grading-manual-scoring--omr-review-boundary) and [Wave 4 captures/script](CAPSTONE-DEMO-AND-PLATE-GUIDE.md#wave-4-plate-captures-and-live-defense-script).

#### Cross-role actor lanes — grading, manual scoring and finalization

```mermaid
flowchart LR
  subgraph STAFF[Guidance Counselor / Test Admin]
    G0[Open /grading]
    G1[Select session]
    G2[Inspect eligible roster and readiness]
    G3[Open /grading/sessions/{id}/attempts/{attempt}]
    G4[Enter manual scores]
    G5[Review area-score preview]
    G6[Submit finalize with expected_version]
  end
  subgraph ROSTER[Examinee Roster]
    R0[Show eligible examinees and score status]
    R1[Select current eligible attempt]
  end
  subgraph INGRESS[Manual Scoring Ingress — GradingScoreInput.svelte]
    M0[Select manual_raw or manual_converted input]
    M1[Enter values on 0–100 converted scale]
    M2[Show area score preview]
    M3[RecordScoresRequest]
    M4[Show validation errors, including out-of-range]
  end
  subgraph SYSTEM[System / AssessmentAdministration / Predicate]
    S0{Capability + target institution + PracticeWorkspace valid?}
    S1[Resolve institution via examSession → academicCycle → institution_id]
    S2[GradingSessionListQuery / GradingRoster]
    S3{Eligible attempt and valid score payload?}
    S4[RecordScores transaction + audit]
    S5[FinalizeGradingSessionRequest: expected_version integer ≥ 1]
    S6{AssessmentAdministrationFinalizationPredicate passes?}
    S7[FinalizeGradingSession: lock session and snapshot]
    S8[Finalized immutable scoring state]
    S9[403 / 404 / validation / stale-version / incomplete-score response]
  end

  G0 --> S0
  S0 -->|allowed| S1 --> S2 --> R0 --> G1
  S0 -->|denied| S9
  G1 --> G2 --> R1 --> G3 --> G4 --> M0 --> M1 --> M2 --> G5 --> M3 --> S3
  S3 -->|invalid or out of range| M4 --> S9
  S3 -->|valid| S4 --> R0
  G6 --> S5 --> S6
  S5 -->|missing / non-integer / less than 1| S9
  S6 -->|incomplete or predicate blocked| S9
  S6 -->|complete eligible roster| S7 --> S8
```

Institution resolution is through `$session->examSession?->academicCycle?->institution_id`; `exam_sessions` has no `institution_id` column. Both grading controllers also enforce `PracticeWorkspace` scope. The area preview is an input aid; only `RecordScoresRequest` ingress and its Action persist scores. Finalization requires the request's positive integer `expected_version` and the predicate's complete eligible roster/score checks. Physical OMR hardware is excluded. The software viewfinder is rendered with **“Camera unavailable; use image upload”**; no camera or sheet was physically captured.

#### Owner-specific lifecycle: `GradingSession.status`

```mermaid
stateDiagram-v2
  [*] --> open: OpenGradingSession
  open --> open: RecordScores / clear or retry score vector
  open --> review: FinalizeGradingSessionRequest valid; predicate preflight begins
  review --> open: expected_version conflict or predicate incomplete / blocked
  review --> finalized: FinalizeGradingSession locks and commits snapshots
  finalized --> finalized: all score mutations rejected; immutable
```

The `review` state denotes the finalization attempt/preflight boundary; it does not claim a persisted user-editable intermediate status.

#### Owner-specific lifecycle: `ScoreRecord`

```mermaid
stateDiagram-v2
  [*] --> unscored
  unscored --> manual_raw: RecordScores / manual_raw input
  unscored --> manual_converted: RecordScores / manual_converted input
  manual_raw --> manual_raw: valid manual retry / replacement
  manual_converted --> manual_converted: valid manual retry / replacement
  manual_raw --> finalized_immutable: FinalizeGradingSession snapshot
  manual_converted --> finalized_immutable: FinalizeGradingSession snapshot
  finalized_immutable --> finalized_immutable: further writes rejected
```

This scoring lifecycle documents the manual `0–100` converted-scale progression available to Waves 5–7. It is distinct from C2's ordinary software OMR task. Mark Review rendering does not include uncertain-mark adjudication in C2.

### Wave 5 — Consultation / results (`consultation`)

**Status: post-fix-verified** for the routes and visible behaviors below. Canonical IDs: DOC-001–005, CON-001–007, SUP-001–004. Neural TabFM inference remains held (`inference_not_approved` / unconfigured-model hold); physical F2F paper handover remains **HELD — physical paper handover**.

#### Cross-role actor lanes — scheduling, advising, decision and result release

```mermaid
flowchart LR
  subgraph GUIDANCE[Guidance Counselor]
    G0[Open /consultation/sessions]
    G1[Create / publish consultation session]
    G2[Auto-distribute eligible applicants]
    G3[Open /consultation/applicants/{attempt}]
    G4[Review assessment and supplemental evidence]
    G5[Inspect qualitative Holland / RIASEC radar]
    G6[Open /consultation/{attempt}/decision modal]
    G7[Choose Endorse / Refer / Defer]
    G8[Open /program-pool and /follow-up]
    G9[Open /release overview]
    G10[Review / print result batch]
  end
  subgraph APPLICANT[Applicant — Mobile-First 390×844]
    A0[Open /applicant/consultation]
    A1[View own appointment and consultation status]
    A2[Reserve an offered consultation slot]
    A3[View own released result]
  end
  subgraph PROGRAM[Program Head / Referral]
    P0[Receive scoped program referral]
    P1[Review eligible applicant and follow-up]
  end
  subgraph SYSTEM[System / Planning Mutex / ResultDocument]
    S0{Capability + institution + workspace scope valid?}
    S1[Resolve ConsultationSession institution via academicCycle or room]
    S2[Lock planning boundary; validate session lifecycle and slot capacity]
    S3[SetGuidanceProgramPool / OpenProgramFollowUp: target program matches attempt institution]
    S4[PracticeRecordGuard resolves typed Operation root]
    S5{TabFM approved and configured?}
    S6[Hold neural inference: inference_not_approved / unconfigured model]
    S7[Render qualitative radar and supplemental evidence]
    S8[RecordConsultationDecision]
    S9[Prepare ResultDocument from eligible result + active DOCX/LEGAL template]
    S10[ResultDocument ready / release]
    S11[Generate official print preview; batch print + print receipt]
    S12[Project released result to applicant]
    S13[403 / 404 / validation / conflict response]
    S14[Physical F2F paper handover HELD]
  end

  G0 --> S0
  S0 -->|allow| S1 --> G1 --> S2
  S0 -->|deny| S13
  G2 --> S2
  S2 -->|eligible| A0
  S2 -->|invalid, stale, full, or foreign| S13
  A0 --> A1 --> A2 --> S2
  A1 --> G3
  G3 --> S0
  G4 --> S4 --> S0
  G5 --> S5
  S5 -->|not approved / unconfigured| S6 --> S7
  S5 -->|approved and configured only| S7
  G6 --> S7 --> G6 --> G7 --> S8
  S8 -->|Refer| G8 --> S3 --> P0 --> P1
  S8 -->|Endorse / Defer| S9
  G8 --> S4 --> S3
  S3 -->|target institution matches attempt| P0
  S3 -->|mismatch| S13
  G9 --> S9
  S9 -->|active DOCX/LEGAL template + eligible result| S10 --> S11
  S9 -->|missing prerequisite / scope mismatch| S13
  S11 --> S12 --> A3
  S11 --> S14
```

Session institution is resolved relationally as `$session->academicCycle?->institution_id ?? $session->room?->institution_id`; `ConsultationSession` has no `institution_id` column. `ConsultationSessionController::toggleAutoAssign` is restricted to `GUIDANCE_CONSULTATION_PLAN`. `SetGuidanceProgramPool` and `OpenProgramFollowUp` bind target program to the attempt institution. `PracticeRecordGuard` checks the typed `Operation` root. The qualitative radar is rendered, but the diagram does not claim neural TabFM execution. Result print/receipt is software evidence only; paper handover is held.

#### Owner-specific lifecycle: `ConsultationSession`

```mermaid
stateDiagram-v2
  [*] --> draft: Create consultation plan
  draft --> draft: Edit schedule / capacity under current version
  draft --> published: Publish eligible consultation slots
  published --> published: Applicant reserves an available slot
  published --> in_progress: Start consultation session
  in_progress --> completed: Complete session after encounters resolve
  draft --> cancelled: Cancel with authorized reason
  published --> cancelled: Cancel; handle existing reservations by policy
  in_progress --> cancelled: Authorized cancellation / interruption
  completed --> [*]
  cancelled --> [*]
```

Lifecycle transitions are protected by institution scope and planning concurrency controls. Reservation and encounter progress are related records, not substitutes for the session lifecycle.

#### Owner-specific lifecycle: `ConsultationEncounter`

```mermaid
stateDiagram-v2
  [*] --> invited: Assign applicant to published consultation slot
  invited --> waiting: Applicant checks in / awaits counselor
  waiting --> in_progress: Counselor begins advising encounter
  in_progress --> completed: Counselor completes encounter
  invited --> invited: Reschedule within eligible published availability
  waiting --> invited: Authorized reschedule before encounter
```

The encounter lifecycle does not imply that a recommendation was generated by TabFM. Official advising decisions use the separately guarded `RecordConsultationDecision` operation.

#### Owner-specific lifecycle: `ResultDocument`

```mermaid
stateDiagram-v2
  [*] --> pending: Prepare from eligible finalized result
  pending --> ready: Render with existing active DOCX/LEGAL template
  ready --> released: Authorized release on /release
  released --> released: Print preview / batch print records print receipt
  released --> handover_held: Physical F2F paper handover remains held
```

`handover_held` is an explicit evidence boundary, not a completed domain transition. A print receipt, downloaded file, or released portal view does not establish canonical face-to-face paper receipt. Existing template records are selected read-only; do not mutate or reseed the protected template graph.

### Wave 6 — Program / Academic Leader Workspace (`program`)

**Status: post-fix-verified.** Routes: `/staff/programs`, `/staff/programs/{code}`, and `/consultation/applicants/{attempt}?tab=threads`. Program Head own-program views are separated from foreign-program denial; referral state and internal case-thread state remain distinct owners. The paired thread is opened by Guidance with a real first message, then read/replied to by the authorized Program Head/Dean in `CaseConversation.svelte`. Applicants are shown as the case subject/context, not participants in `internal_ph_guidance`.

#### Cross-role actor lanes — Academic Leader workspace, referral and paired case exchange

```mermaid
flowchart LR
  subgraph PH[Program Head / Dean — program.head.bsit]
    P0[Open GET /staff/programs]
    P1[Select own program]
    P2[Open GET /staff/programs/{code}]
    P3[Inspect quota headroom and candidate tabs D1, D2]
    P4[Review scoped open referral D3]
    P5{Resolve referral}
    P6[Clear / decline / request appearance]
    P7[Open case thread from workspace]
    P8[Read and reply in CaseConversation.svelte D4]
  end
  subgraph GUIDANCE[Guidance Counselor]
    G0[Review consultation and target program]
    G1[Open targeted ProgramFollowUp]
    G2[Resolve or retain referral]
    G3[Open native case workspace at /consultation/applicants/{attempt}?tab=threads C5]
    G4[Compose actual first internal message]
    G5[Read Program Head reply]
  end
  subgraph APPLICANT[Applicant — case subject]
    A0[Own admission attempt and consultation context]
    A1[Applicant cannot read internal_ph_guidance thread]
  end
  subgraph SYSTEM[System / CapabilityAuthorizer / QuotaReservation / RecordThreadService]
    S0[Resolve active staff profile, institution, cycle and owned program]
    S1{Program belongs to current actor scope?}
    S2[Return own-program list]
    S3[Project quota capacity, commitments, headroom and scoped candidates]
    S4[Foreign program: HTTP 403 via setStatusCode(403)]
    S5[Resolve exact follow-up and selection targets in owned program]
    S6{Current relationship and target valid?}
    S7[Commit authorized ProgramFollowUp transition; audit]
    S8[Freshly authorize exact internal case participant and thread]
    S9[RecordThreadService validates current case/program relationship]
    S10[Atomically create thread + first message; audit / notice intent]
    S11[Authorize reply and append message to same thread]
    S12[Reject applicant/foreign/stale/unauthorized access]
  end

  P0 --> S0 --> S2 --> P1 --> P2 --> S1
  S1 -->|own program| S3 --> P3
  S1 -->|foreign program| S4
  P4 --> S5 --> S6
  S6 -->|valid open referral| P5
  P5 --> P6 --> S5
  S6 -->|stale, foreign, resolved or ineligible| S12
  P6 --> S7 --> G2
  G0 --> A0
  G1 --> S5
  G2 -->|review still required| P4
  G3 --> S8 --> S9
  S9 -->|authorized; no root yet| G4 --> S10 --> P7
  S9 -->|existing authorized thread| P7
  S9 -->|no valid case relationship| S12
  P7 --> S8 --> P8 --> S11 --> G5
  A0 -. internal audience denied .-> A1 --> S12
```

`QuotaReservation` supplies quota commitment/headroom facts; this read projection does not itself create, transfer, or release an applicant selection. Candidate and referral actions resolve exact program/attempt resources and recheck current scope before transition. Foreign-program detail returns HTTP 403. The paired exchange uses the native case workspace: Guidance opens the thread by sending a first message, then the Program Head/Dean reads and replies; no applicant access to the internal thread is implied.

#### Owner-specific lifecycle: `ProgramFollowUp`

```mermaid
stateDiagram-v2
  [*] --> open: Guidance opens targeted referral for exact attempt/program
  open --> cleared_by_ph: Program Head clears; capacity permits resolution
  open --> declined_by_ph: Program Head declines scoped referral
  open --> appearance_requested: Program Head requests applicant appearance
  cleared_by_ph --> [*]
  declined_by_ph --> [*]
```

Resolution is scoped to the follow-up's target program and the actor's current program authority. `cleared_by_ph` is permitted only when quota capacity permits; it is not an applicant selection, enrollment stamp, or Registrar clearance. A capacity-denied resolution leaves the referral open for an eligible later action.

#### Owner-specific lifecycle: `InternalCaseConversation`

```mermaid
stateDiagram-v2
  [*] --> unopened: No internal root exists; link targets native thread composer
  unopened --> thread_opened: Guidance sends first message in native case workspace
  thread_opened --> active_exchange: Program Head / Dean reads and replies
  active_exchange --> active_exchange: Authorized staff read/reply within same case
  thread_opened --> closed: Authorized closure
  active_exchange --> closed: Authorized closure
  closed --> closed: Read permitted while current case participation remains valid
```

The exchange is the `internal_ph_guidance` audience and is independent of applicant-support conversations and office inquiries. Preparing the link creates no empty thread/message: before first send, the URL omits `thread_id`; after creation, the selected thread URL includes it. Closed-thread reads and any later send attempt follow the current case-thread policy.

### Wave 7 — Registrar Enrollment Eligibility, Audit & Clearance (`enrollment`)

**Status: post-fix-verified for the named routes and transitions.** The Sentinel application and Registrar acceptance were exercised live. The later exam publication is **PARTIAL — BLOCKED AT PUBLICATION** by protected OMR booklet `#8`'s missing `content_hash`. The diagrams do not imply publication or external enrollment completion.

#### Cross-role actor lanes — Eligibility Desk, checklist, sheet handoff and audit explorer

```mermaid
flowchart LR
  subgraph REG[Registrar Clerk / Admin]
    R0[Open /registrar/enrollment-eligibility]
    R1[Search and open /{attempt}]
    R2[Review eligibility facts and checklist]
    R3[Verify document checklist item]
    R4[Confirm admission clearance]
    R5[Issue enrollment sheet: /{attempt}/sheet/issue]
    R6[Open /staff/logs]
    R7[Inspect 5-tab event diff]
    R8[Export /staff/logs/export]
  end
  subgraph APPLICANT[Applicant]
    A0[Submit application and required documents]
    A1[Read own status / respond to requirements]
  end
  subgraph ADMIN[Institutional Admin]
    I0[Review institution-scoped audit activity]
    I1[Apply authorized event filters]
  end
  subgraph SYSTEM[System / AttemptRequirementChecklistBoundary / AuditLogProjection]
    S0[Resolve current attempt and institution scope]
    S1{Eligibility facts ready?}
    S2[VerifyAdmissionAttemptDocument]
    S3{All required checklist items verified?}
    S4[ConfirmAdmissionClearance]
    S5[IssueSheetRequest validates attempt + confirmed clearance]
    S6[RecordEnrollmentSheetHandoff]
    S7[Safe replay returns existing handoff result]
    S8[Project audit event with actor + institution scope]
    S9[Redact sensitive payload/diff fields: birthdate, phone]
    S10[Apply 6-domain taxonomy]
    S11[Return 5-tab event inspector: Overview, Changes & Diff, Metadata & Context, Cryptographic Chain, Raw JSON]
  end

  A0 --> R0
  R0 --> R1 --> S0 --> R2 --> S1
  S1 -->|missing prerequisite| A1
  S1 -->|ready to check requirements| R3 --> S2 --> S3
  S3 -->|missing / deficient| A1
  S3 -->|confirmed requirements| R4 --> S4 --> R5 --> S5 --> S6
  S6 -->|same operation replay| S7
  S6 -->|committed handoff| R2
  R6 --> S8 --> S9 --> S10 --> R7 --> S11
  R8 --> S8
  I0 --> S8
  I1 --> S10
```

The audit explorer uses the six domains **Admissions, Assessment, Consultation, Setup, Security, System** and five inspector tabs: **Overview, Changes & Diff, Metadata & Context, Cryptographic Chain, Raw JSON**. Diff and payload projection redact `birthdate` and `phone`; event classification maps eligibility events to Admissions. `/staff/logs/export` is the registered CSV export path and remains capability-scoped.

#### Owner-specific lifecycle: `AdmissionClearance`

```mermaid
stateDiagram-v2
  [*] --> uninitialized
  uninitialized --> pending_requirements: accepted attempt / checklist initialized
  pending_requirements --> pending_requirements: VerifyAdmissionAttemptDocument (missing or deficient)
  pending_requirements --> clearance_ready: VerifyAdmissionAttemptDocument (all required items verified)
  clearance_ready --> confirmed: ConfirmAdmissionClearance
  confirmed --> confirmed: RecordEnrollmentSheetHandoff (issue sheet)
  confirmed --> revoked: authorized revocation
  revoked --> confirmed: ConfirmAdmissionClearance after revalidation
```

`AdmissionClearance` is the checklist/clearance owner, distinct from the admission attempt, sheet handoff record and external SIS. Sheet issuance requires the target attempt's confirmed clearance. `IssueSheetRequest` and `RecordEnrollmentSheetHandoff` are scoped through `AttemptRequirementChecklistBoundary`; replay is safe and does not create a second handoff.

#### Owner-specific lifecycle: `AuditEvent` logging and redaction

```mermaid
stateDiagram-v2
  [*] --> domain_action
  domain_action --> RecordAuditEvent: committed domain event
  RecordAuditEvent --> stored_event: SHA-256 event_hash + previous_event_hash stored
  stored_event --> AuditLogProjection: authorized read/export
  AuditLogProjection --> actor_resolution: resolve actor identity
  actor_resolution --> institution_scope: apply institution visibility
  institution_scope --> sensitive_field_redaction: redact birthdate / phone in payload and diff
  sensitive_field_redaction --> projected_event: classify event under 6-domain catalog
```

The code stores SHA-256 event and previous-event hash fields. No external HMAC verification or independently verified tamper-evident chain is established; do not claim HMAC signing or verified chain integrity. The redacted projection is the display/export boundary, not proof of cryptographic validation.
