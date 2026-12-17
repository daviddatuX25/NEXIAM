## ADDED Requirements

### Requirement: Session-Bound QR Door Check-In Endpoint
The system SHALL provide a dedicated session-bound check-in endpoint `POST /exams/sessions/{session}/monitoring/qr-checkin` that validates the universal QR token, verifies tenant and cycle scope, asserts session assignment, and records attendance atomically.

#### Scenario: Proctor scans examinee at room door
- **WHEN** a proctor on active duty for session `EX-101` scans an examinee QR token
- **THEN** the system decodes the token, asserts the applicant attempt matches the actor's institution and current academic cycle, and asserts the attempt is actively assigned to session `EX-101`
- **AND** records attendance as `present`
- **AND** returns the examinee identity, desk label, and assigned Booklet variant in a single response.

#### Scenario: Cross-institution or archived-cycle QR token scanned
- **WHEN** a staff member scans a QR token belonging to another institution or a past closed cycle
- **THEN** the endpoint rejects the request with HTTP 422: "Applicant token is not valid for the current cycle" without leaking applicant identity.

#### Scenario: Examinee assigned to a different room
- **WHEN** a proctor scans an examinee assigned to session `EX-202` (Room 102)
- **THEN** the endpoint rejects attendance mutation
- **AND** returns typed metadata: `{ status: "mismatch", room: "Room 102", session_code: "EX-202", scheduled_start: "10:00 AM" }`.

### Requirement: QR Door Check-In Opening Window
The system SHALL permit proctor QR check-in within the configured lead window (e.g. 30 minutes before `starts_at`) through `effective_end_at`.

#### Scenario: Proctor scans examinee 25 minutes prior to scheduled start
- **WHEN** `door_checkin_lead_minutes` is set to 30 and a candidate arrives 25 minutes before `starts_at`
- **THEN** attendance recording succeeds and marks the student `present`.
