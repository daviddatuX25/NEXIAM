## ADDED Requirements

### Requirement: modular-pre-application-office-inquiry-lifecycle
The system SHALL allow an unauthenticated visitor in an active academic cycle to create, read, and reply to a pre-application office inquiry for `registrar` or `guidance` using the modular `applicant_office_inquiries` and `applicant_office_inquiry_messages` tables without requiring extra personal form fields or email delivery. Each pre-application inquiry MUST be bound to a server-issued device token hash (`guest_token_hash`) and assigned a unique reference code (`INQ-YY-XXXXX`).

#### Scenario: Create and follow a pre-application office inquiry without email
- **GIVEN** an unauthenticated visitor on `/apply` or `/` has an active academic cycle
- **WHEN** they select an office (`registrar` or `guidance`), enter a valid subject and message, review the draft, and confirm sending
- **THEN** the system MUST persist the row in `applicant_office_inquiries` with `admission_attempt_id = null`, `applicant_identity_id = null`, a unique `public_reference_code` (`INQ-YY-XXXXX`), and the caller's `guest_token_hash`
- **AND** the system MUST NOT dispatch any external email or SMS notification
- **AND** the visitor MUST be able to read staff replies and send follow-up messages on the same device session while the inquiry status is `open`.

### Requirement: transactional-device-to-account-inquiry-marriage
When a visitor with unclaimed pre-application inquiries on their current device session submits `/apply` or authenticates into the Applicant Portal, the system SHALL transactionally marry those `applicant_office_inquiries` rows and their `applicant_office_inquiry_messages` to the applicant's `ApplicantIdentity`, `AdmissionAttempt`, and `User` record.

#### Scenario: Pre-application inquiry marries to new account upon `/apply` submission
- **GIVEN** a prospective applicant created a pre-application office inquiry (`INQ-26-00001`) on their current browser/device session
- **WHEN** they submit the online application form (`POST /apply`) and then sign into the Applicant Portal
- **THEN** the system MUST atomically bind `INQ-26-00001` to their new `applicant_identity_id`, `admission_attempt_id`, and `created_by_user_id`, backfill `sender_user_id` on their pre-application messages, and clear `guest_token_hash`
- **AND** the complete inquiry thread and its message history MUST appear under `/applicant/admission-support?group=offices`.

### Requirement: unified-staff-office-inquiry-queue
The system SHALL include pre-application office inquiries in the existing capability-scoped `/staff/inquiries` workspace for the matching office (`registrar` or `guidance`) alongside authenticated applicant inquiries, displaying the `INQ-YY-XXXXX` reference code and a public/pre-application indicator, and supporting the same reply and one-way resolution actions.

#### Scenario: Receiving office staff replies to and resolves a pre-application inquiry
- **GIVEN** an authorized Guidance or Registrar staff member opens `/staff/inquiries?group=offices`
- **WHEN** an open pre-application inquiry exists for their office, institution, and active cycle
- **THEN** the inquiry MUST appear in their office queue with its `INQ-YY-XXXXX` reference badge
- **AND** the staff member MUST be able to send a reply and resolve (`closed`) the inquiry using the existing office inquiry endpoints.
