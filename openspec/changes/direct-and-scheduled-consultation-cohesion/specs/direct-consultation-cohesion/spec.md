# Capability: Direct Consultation Cohesion

## ADDED Requirements

### Requirement: Direct Walk-in Consultation Decision Execution

The system MUST permit an authorized Guidance Counselor to record a consultation decision for an admission attempt without requiring an active consultation assignment.

#### Scenario: Walk-in candidate consultation decision succeeds
- **Given** an accepted admission attempt with finalized grading and a prepared result document
- **And** the attempt has satisfied the operational release mode prerequisite (printed result sheet for F2F, or active release for Online)
- **And** the attempt has no active row in `consultation_assignments`
- **When** an authorized counselor executes `RecordConsultationDecision` with decision type `approve`
- **Then** a `ConsultationDecision` row MUST be created or updated for the attempt
- **And** an audit event `consultation.decision_recorded` MUST be dispatched with payload containing `'origin' => 'direct_walk_in'`
- **And** no exception MUST be thrown regarding missing consultation assignments.

#### Scenario: Scheduled candidate consultation decision transitions assignment
- **Given** an accepted admission attempt with an active `ConsultationAssignment` in status `assigned`
- **When** an authorized counselor executes `RecordConsultationDecision`
- **Then** the active `ConsultationAssignment` status MUST be transitioned to `consulted`
- **And** its `consulted_at` timestamp MUST be set to current time
- **And** an audit event `consultation.decision_recorded` MUST be dispatched with payload containing `'origin' => 'scheduled'` and the `'assignment_id'`.

### Requirement: Mode-Aware Release and Printed Sheet Prerequisites

The `RecordConsultationDecision` action MUST enforce operational readiness based on the system release mode.

#### Scenario: F2F consultation requires printed result sheet
- **Given** system release mode is configured as `f2f`
- **And** an attempt has finalized grading and ready result document but no printed result sheet record
- **When** an authorized counselor attempts to record a consultation decision
- **Then** a `RuntimeException` MUST be thrown indicating that physical result sheet printing is required.

#### Scenario: Online consultation requires prior result release
- **Given** system release mode is configured as `online`
- **And** an attempt has finalized grading but has not yet had its result released to the portal
- **When** an authorized counselor attempts to record a consultation decision
- **Then** a `RuntimeException` MUST be thrown indicating that result release is required before online consultation.

### Requirement: Academic Department Referral and Follow-Up Dispatch

The consultation workflow MUST allow Guidance Counselors to refer candidates to Academic Department Heads or College Deans, atomically dispatching a follow-up record.

#### Scenario: Counselor refers candidate to department head
- **Given** an accepted candidate ready for consultation
- **When** the counselor records a decision with type `refer`, target program code, and referral reason
- **Then** a `ConsultationDecision` with type `refer` MUST be recorded
- **And** a `ProgramFollowUp` in status `open` MUST be created atomically for the target program
- **And** the applicant MUST NOT be marked advised while the referral is pending.

### Requirement: Department Head and Dean Resolution

Authorized Program Heads and College Deans MUST have the authority to resolve referred candidate follow-ups.

#### Scenario: Department head clears candidate referral
- **Given** an open follow-up for a candidate targeting an assigned program
- **When** the Program Head resolves the follow-up with outcome `cleared_by_ph` and reason
- **Then** the `ProgramFollowUp` MUST transition to `cleared_by_ph`
- **And** an active `ProgramSelection` MUST be confirmed atomically with held quota
- **And** the attempt MUST be marked advised, becoming immediately eligible for Registrar Enrollment.

#### Scenario: Department head declines candidate referral
- **Given** an open follow-up for a candidate targeting an assigned program
- **When** the Program Head resolves the follow-up with outcome `declined_by_ph` and reason
- **Then** a `ProgramDecline` record MUST be created
- **And** the held reservation MUST be released
- **And** the candidate MUST appear in Guidance's actionable re-advising queue.

### Requirement: Schedule Roster Retention and Outcome Differentiation

The staff consultation dashboard MUST retain consulted examinees on today's session schedule with distinct outcome badges.

#### Scenario: Consulted candidate displays outcome-specific badge
- **Given** an applicant with a consultation assignment scheduled for today
- **When** their consultation decision is recorded as `approve`, `defer`, or `refer`
- **Then** the applicant MUST remain visible under their session in Today's Schedule
- **And** their roster item MUST display `'Advised'` for approvals, `'Deferred'` for deferrals, or `'Referred to Department'` for referrals.

### Requirement: Non-Navigating Candidate Lookup API

The backend MUST provide a dedicated JSON endpoint `GET /consultation/lookup` for the direct consultation modal.

#### Scenario: Staff queries candidate lookup
- **Given** an authenticated user with `guidance.consultation.decide` capability
- **When** requesting `GET /consultation/lookup?q={query}`
- **Then** the endpoint MUST return a JSON list of matching applicants with authoritative readiness flags
- **And** the endpoint MUST NOT return an Inertia response or HTTP redirect.
