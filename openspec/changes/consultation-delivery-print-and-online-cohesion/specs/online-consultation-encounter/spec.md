# online-consultation-encounter Specification

## ADDED Requirements

### Requirement: Explicit, Scoped Online Encounter Start
Online consultation SHALL begin only after an explicit `POST /consultation/applicants/{attempt}/online/start` command carrying an idempotency key. The command SHALL freshly verify actor authority and scope, eligible current-prepared attempt, effective mode permission (Online, or F2F with online exceptions allowed), current active same-cycle booking when scheduled, and positive media readiness. The created encounter SHALL bind the acting authorized counselor as host, exact attempt/document, scheduled or direct path, policy version (zero for the unsaved default), and a bounded join window derived from the booking schedule or configured direct TTL. The command SHALL return `{encounter_id, url, status}`. There is no exception target CRUD or required reason field.

#### Scenario: Scheduled applicant explicitly starts online
- **WHEN** an authorized counselor submits a valid start command for an eligible applicant with an active same-cycle schedule
- **THEN** one online encounter is created for that booking, pinned to the acting counselor, and an online invitation notice is dispatched only after successful creation.

#### Scenario: Direct applicant explicitly starts online
- **WHEN** an authorized counselor submits a valid start command for an eligible direct applicant without a booking
- **THEN** one direct encounter is created with a bounded configured TTL and its online invitation notice is dispatched only after successful creation.

#### Scenario: GET or page render cannot start a consultation
- **WHEN** staff opens, reloads, or navigates to an applicant page without submitting the explicit start command
- **THEN** no encounter, token, or invitation notice is created.

#### Scenario: F2F without online exceptions, stale booking, scope denial, or ineligible applicant
- **WHEN** a start command fails a current policy, actor/scope, eligibility, document, booking-cycle, or idempotency check
- **THEN** no encounter or invitation/result notice is created.

### Requirement: Truthful Media Readiness and Admission
Media readiness SHALL be true only when configuration and audited conference admission/control prerequisites are positively verified; a non-empty URL or signing key is insufficient. Either policy mode MAY be saved while media is unavailable. When not ready, Setup SHALL expose a safe actionable reason and the online Start action SHALL be disabled; the server SHALL reject attempted starts with HTTP 422 and create no encounter. Every token/admission request SHALL recheck current effective mode permission, encounter, participant, window, and media authorization; no anonymous or empty-token join is allowed.

#### Scenario: Configured URL without proven admission/control is not ready
- **WHEN** media configuration is incomplete or audited admission/control prerequisites are unproven
- **THEN** `media_ready=false`, Setup states why online start is unavailable, and no start creates an encounter or invitation.

#### Scenario: Online mode can be saved while media is unavailable
- **WHEN** authorized staff selects Online while media readiness is false
- **THEN** the mode saves, existing F2F behavior remains available, and the UI presents the unavailable reason with Start disabled.

#### Scenario: Online permission is removed after an encounter exists
- **WHEN** staff selects F2F with online exceptions unchecked while an online encounter is active
- **THEN** new credentials and admissions are fenced immediately. Until the media control service positively acknowledges room termination, the response/status says access is closed but media disconnect is pending; it does not claim occupants were disconnected.

### Requirement: Safe Disable and Media Closure

An environment change alone SHALL NOT be represented as disconnecting existing participants. The disable rollout SHALL stop or reload every old web and worker process before reconciling all online encounters, using the consultation cycle mutex and existing generation fence and pending/acknowledged termination protocol. It SHALL preserve recorded outcomes and history, leave failed termination pending, permit retry while disabled, and prohibit re-enabling until all affected rooms are acknowledged closed. Health and authenticated control SHALL remain usable while calls are disabled. The deployment procedure SHALL account for cached Laravel configuration and SHALL NOT reset shared data.

#### Scenario: Disable with an existing room
- **WHEN** all web and worker processes have loaded the disabled configuration and the operator runs reconciliation
- **THEN** active online encounter generations are fenced before termination is requested; an unacknowledged room remains pending and is not reported disconnected.

#### Scenario: Reconciliation is retried
- **WHEN** termination fails or reconciliation is repeated
- **THEN** pending rooms can be retried without duplicating outcomes or reopening previously fenced encounters.
