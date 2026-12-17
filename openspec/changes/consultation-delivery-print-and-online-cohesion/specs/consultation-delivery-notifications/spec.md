# consultation-delivery-notifications Specification

## ADDED Requirements

### Requirement: Session Schedule Generation and Decoupled Consultation Events
The system SHALL maintain an explicit `schedule_generation` counter on `consultation_sessions` and record the active generation on `consultation_assignments`. The generation SHALL increment strictly upon schedule-impacting modifications (date, time window, counselor assignment, physical room/capacity, publication status). The system SHALL provision and emit decoupled consultation lifecycle events: `consultation.appointment_confirmed.v1`, `consultation.appointment_changed.v1`, `consultation.appointment_cancelled.v1`, `consultation.reminder.v1`, and `consultation.direct_invited.v1`. An appointment notification SHALL never claim or imply result sheet readiness or delivery.

#### Scenario: Session schedule change increments generation and emits changed event
- **WHEN** staff modifies the date or time window of a published consultation session
- **THEN** the system increments `schedule_generation`, updates all linked assignments with the new generation, and enqueues `consultation.appointment_changed.v1` events bound to that generation.

#### Scenario: Trivial note update does not increment schedule generation
- **WHEN** staff updates internal counselor notes on a consultation session without modifying time, room, counselor, or capacity
- **THEN** `schedule_generation` remains unchanged and zero appointment change notifications are emitted.

#### Scenario: Appointment confirmation does not claim paper readiness
- **WHEN** an applicant's consultation appointment is confirmed
- **THEN** the system emits `consultation.appointment_confirmed.v1` containing appointment details only, with zero assertions regarding result preparation, physical printing, or result delivery.

### Requirement: Individual Online Invitation Identity
The system SHALL dispatch a direct-online invitation through existing applicant in-app/mail notification delivery only after an explicit online-start command has successfully committed an encounter. The policy toggle alone SHALL NOT emit an invitation, appointment-change notice, or result notice. A denied, unready, out-of-scope, or stale start SHALL emit no online invitation or result notice.

#### Scenario: Successful explicit direct-online start sends invitation
- **WHEN** an authorized start command commits an eligible direct online encounter
- **THEN** the existing notification dispatcher receives one invitation intent bound to the applicant identity, encounter, booking path, cycle, and idempotency identity.

#### Scenario: Toggle On does not notify applicants
- **WHEN** Setup saves `online_enabled=true`
- **THEN** no online invitation, booking-change notice, or result notice is emitted.

#### Scenario: Failed start does not issue an invitation
- **WHEN** media is unready or eligibility/policy/scope validation denies an online start
- **THEN** no encounter or online invitation is created.

### Requirement: Decoupled Result Readiness and Digital Issuance Events
The system SHALL decouple physical result readiness from digital portal issuance, provisioning separate canonical events: `result.paper_ready.v1` and `result.digital_issued.v1`. Legacy conflated release notifications that combined appointment booking, paper readiness, and score disclosure into a single message are deprecated and removed.

#### Scenario: Staff print confirmation triggers paper ready notification
- **WHEN** staff records the first physical print confirmation for an attempt's current `ResultDocument`
- **THEN** the system enqueues a `result.paper_ready.v1` notification event for the applicant, notifying them that their printed result sheet is ready for consultation.

#### Scenario: Reprinting same document version does not duplicate paper ready event
- **WHEN** staff confirms a reprint of the same `ResultDocument` version
- **THEN** the system appends the new print receipt but suppresses duplicate dispatch of `result.paper_ready.v1`.

#### Scenario: Portal issuance notification contains authenticated portal link without attachments
- **WHEN** staff issues a result document via the `portal` channel
- **THEN** the system enqueues `result.digital_issued.v1` containing a secure link to the authenticated applicant portal, strictly omitting unapproved raw file attachments.

### Requirement: Notification Business Validity and Suppression
The asynchronous notification worker SHALL verify business validity prior to dispatching queued consultation and result messages. If an appointment was cancelled or rescheduled, a document superseded, a print receipt corrected, or a portal release retracted prior to dispatch, the worker SHALL suppress the delivery and log the suppression reason.

#### Scenario: Suppress paper ready notice if document was superseded prior to dispatch
- **WHEN** a `result.paper_ready.v1` job runs for document version N, but attempt state has advanced to successor document version N+1
- **THEN** the notification worker marks the delivery as suppressed with reason `document_superseded` without sending a stale notification to the applicant.

#### Scenario: Suppress appointment reminder if assignment was cancelled
- **WHEN** a `consultation.reminder.v1` job executes for an assignment that was subsequently cancelled
- **THEN** the worker detects the cancellation via assignment status and generation mismatch, suppressing dispatch.

### Requirement: Automatic Portal Copy Reuses Durable Digital Issuance Notices
Confirmed F2F portal-copy automation SHALL reuse `result.digital_issued.v1` and the existing recipient/channel dispatcher and mail delivery policy. Availability SHALL not depend on successful email delivery. The action link SHALL open authenticated My Results, with no public artifact URL or new raw result attachment. Existing configured release-email functionality SHALL remain independently governed and SHALL NOT be treated as the portal's download storage.

#### Scenario: Automatic issuance sends one useful portal link
- **WHEN** a confirmed F2F portal copy is issued
- **THEN** one durable occurrence SHALL provide the owning applicant's permitted in-app/mail channels with a My Results action; issuance retry SHALL not duplicate that occurrence

#### Scenario: Delayed email must not advertise withdrawn access
- **WHEN** a queued automatic-issuance notice loses current decision, document, artifact or portal-release validity
- **THEN** the existing notification worker SHALL suppress it before channel delivery

### Requirement: Recorded Release Day Decision Notifies Its Owning Applicant
Each newly committed Release Day decision (approve, modify, override, defer or refer) SHALL create one durable own-applicant in-app update through the existing notification dispatcher. The update SHALL link authenticated Release Day and SHALL not include confidential counselor notes, raw/converted scores or referral reasons, nor claim the PDF is ready merely because a decision exists. This required in-app update is independent from the existing digital-issuance in-app/mail notice; no new decision email setting or delivery provider is introduced.

#### Scenario: Decision recorded while PDF is still pending
- **GIVEN** the current applicant's PDF is not yet issued
- **WHEN** Guidance commits a Release Day decision
- **THEN** the owning applicant SHALL receive a safe Release Day update with a canonical page action without waiting for PDF generation

#### Scenario: Replay and rollback preserve exact occurrence identity
- **WHEN** the same committed decision command is replayed
- **THEN** no duplicate notification occurrence SHALL be created
- **AND** a rolled-back decision SHALL leave no delivery row or recipient side effect

#### Scenario: New outcome supersedes delayed old notice
- **WHEN** a queued decision update no longer matches the latest owning decision or exact applicant/institution/practice context
- **THEN** notification validity SHALL suppress stale delivery without exposing the older private outcome
