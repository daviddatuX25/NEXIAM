## ADDED Requirements

### Requirement: Session selection SHALL be shared across table and card views

The Exam Scheduling sessions index SHALL maintain one canonical `selectedSessionIds` selection set shared by table rows and cards. Selecting or deselecting a session in either view SHALL update the same set; changing between table and card presentation SHALL preserve selection. The page SHALL show the selected count and provide a clear-selection action. Select-all SHALL be limited to sessions currently loaded/displayed and SHALL NOT imply selection of unseen sessions on other pages. The server SHALL treat submitted IDs as untrusted input and independently authorize and resolve current session state.

#### Scenario: Selection follows a session across presentation modes
- **GIVEN** a session is selected in the sessions table
- **WHEN** staff switch to card view
- **THEN** the corresponding card remains selected and the selected count is unchanged
- **WHEN** staff deselect the card
- **THEN** the table checkbox is also cleared

#### Scenario: Clear selection resets all selected sessions
- **GIVEN** one or more sessions are selected across either presentation mode
- **WHEN** staff activate Clear selection
- **THEN** every selected session is removed from `selectedSessionIds`, all visible selection controls are unchecked, and the selected count returns to zero
- **AND** no server mutation is issued

#### Scenario: Select all is limited to currently displayed sessions
- **GIVEN** sessions are paginated or filtered
- **WHEN** staff activate Select all for the current display
- **THEN** only currently displayed session IDs are selected and any existing selection outside that displayed set remains unchanged

### Requirement: Bulk publication SHALL use existing readiness preflight and report partial results

The bulk publish operation MUST require the `guidance.exam.schedule` capability and a non-empty list of existing integer session IDs. It MUST consider only draft sessions, evaluate each candidate using the existing material-routed publication preflight, and invoke the existing authoritative publication Action only for candidates that pass. It MUST NOT bypass that Action's locked invariants, transaction, audit, version/fingerprint safeguards, or after-commit behavior. One session's preflight or Action failure MUST NOT prevent independent candidates from being processed. Sessions not published SHALL remain unchanged by the failed publication attempt. The response SHALL report published and skipped counts, summarizing skip reasons. When there are no skips, the message SHALL be `N sessions published.`; otherwise it SHALL follow `N sessions published; M skipped: <reason summary>.`.

#### Scenario: Publish all selected ready drafts
- **GIVEN** an authorized staff member selects multiple draft sessions that pass publication preflight
- **WHEN** they submit Bulk Publish
- **THEN** the existing publication Action is invoked for each candidate
- **AND** the response reports the published count with no skipped count

#### Scenario: Partially publish eligible sessions
- **GIVEN** selected sessions include material-ready drafts, a non-draft session, and a draft blocked by publication preflight
- **WHEN** an authorized staff member submits Bulk Publish
- **THEN** each eligible draft is attempted using the authoritative Action
- **AND** ineligible sessions remain unchanged and are counted as skipped with reason summaries
- **AND** the response does not claim that all selected sessions were published

#### Scenario: Handle a publication race without blocking other sessions
- **GIVEN** a selected draft passes preflight but its publication Action fails because current locked state no longer permits publication
- **WHEN** the bulk operation processes that session and other eligible drafts
- **THEN** the Action failure is represented as a skipped result for that session
- **AND** other sessions are still processed independently

#### Scenario: Deny bulk publication without capability
- **GIVEN** a staff member lacks `guidance.exam.schedule`
- **WHEN** they submit Bulk Publish
- **THEN** the request is denied and no session is published

### Requirement: Bulk booking-mode update SHALL set an explicit target mode

The bulk booking-mode operation MUST require the `guidance.exam.schedule` capability, a non-empty list of existing integer session IDs, and a requested target mode restricted to `open_for_reservation` or `staff_only`. The operation SHALL set selected sessions to that explicit target mode rather than infer a toggle from current or mixed session state. It SHALL report the number updated and target mode. Repeating the same target SHALL remain a desired-state update and MUST NOT switch sessions to the opposite mode.

#### Scenario: Update selected sessions to open reservations
- **GIVEN** an authorized staff member selects sessions and chooses `open_for_reservation`
- **WHEN** they submit the bulk booking-mode operation
- **THEN** selected sessions are updated to `open_for_reservation`
- **AND** the response reports `N sessions updated to open_for_reservation.`

#### Scenario: Update selected sessions to staff-only booking
- **GIVEN** an authorized staff member selects sessions and chooses `staff_only`
- **WHEN** they submit the bulk booking-mode operation
- **THEN** selected sessions are updated to `staff_only`
- **AND** the response reports `N sessions updated to staff_only.`

#### Scenario: Reject unsupported booking mode
- **GIVEN** a request supplies a booking mode other than `open_for_reservation` or `staff_only`
- **WHEN** the request is validated
- **THEN** it is rejected and no session booking mode is changed

### Requirement: Bulk cancellation SHALL use the cancellation Action and audited reason

The bulk cancel operation MUST require the `guidance.exam.schedule` capability, a non-empty list of existing integer session IDs, and a nonblank reason from the user interface with a maximum length of 500 characters. It SHALL call the existing `CancelExamSession` Action for each session using its current version and the supplied reason, preserving that Action's cancellation invariants and audit behavior. It SHALL report the number actually cancelled and MUST NOT count failed sessions as cancelled. An omitted API reason SHALL use the endpoint contract fallback `Bulk cancelled by administrator`, but the user-facing bulk cancellation flow MUST collect and submit an explicit reason.

#### Scenario: Cancel selected sessions with a reason
- **GIVEN** an authorized staff member selects cancellable active sessions and supplies a reason
- **WHEN** they submit Bulk Cancel
- **THEN** each cancellation is attempted through `CancelExamSession` with the current session version and submitted reason
- **AND** successful cancellations are audited with that reason and included in the cancelled count

#### Scenario: Require reason in the user flow
- **GIVEN** selected sessions are ready for cancellation
- **WHEN** staff submit the bulk-cancel form without a nonblank reason
- **THEN** the UI prevents submission and identifies the required reason field
- **AND** no cancellation request is issued

#### Scenario: Preserve independent cancellation results
- **GIVEN** a selected session cannot be cancelled because its current state/version conflicts while other selected sessions remain cancellable
- **WHEN** staff submit Bulk Cancel
- **THEN** the existing Action rejects that session without recording it as cancelled
- **AND** eligible independent cancellations are attempted and the result reports only actual successes

### Requirement: Session cards SHALL provide a responsive, clear selection and action surface

The UI Lab card redesign SHALL use craft-card treatment and clean, scannable session metrics without duplicative dense metadata. The card layout SHALL use `grid-cols-1 md:grid-cols-2 xl:grid-cols-3`. Each card SHALL expose an accessible session-specific selection control connected to `selectedSessionIds`. A floating action bar SHALL appear when at least one session is selected, show the selected count, and expose available bulk actions. It SHALL remain usable with keyboard and assistive technology at narrow and wide viewports and SHALL NOT obscure essential session content.

#### Scenario: Render responsive cards and selection controls
- **GIVEN** sessions are displayed in card view on mobile, tablet, or desktop widths
- **WHEN** the sessions index renders
- **THEN** cards use the specified responsive grid and each session has an accessible selection control
- **AND** key session metrics are scannable without a dense duplicate metadata block

#### Scenario: Show floating actions only for a nonempty selection
- **GIVEN** no sessions are selected
- **WHEN** card view renders
- **THEN** the floating action bar is not shown
- **WHEN** staff select one or more sessions
- **THEN** the action bar appears, announces the selected count, and provides bulk actions for the shared selection

### Requirement: Backend rejections SHALL use existing feedback toasts

The shared toast manager SHALL announce Inertia validation error-event messages, including FormRequest errors and controller error bags, without removing inline field feedback. Event subscriptions SHALL be removed on unmount. Persistent page errors SHALL NOT be replayed on unrelated navigation. Exam bulk responses SHALL include session-specific backend rejection reasons; zero successful operations SHALL use error feedback, partial success SHALL use warning feedback, and full success SHALL retain success feedback.

#### Scenario: A completed session cannot be cancelled
- **GIVEN** staff select a completed session
- **WHEN** bulk cancellation is submitted with a valid reason
- **THEN** the session remains completed
- **AND** an error toast includes zero cancellations, the skipped count, session identity and the Action's rejection reason

#### Scenario: Invalid cancellation input remains correctable
- **GIVEN** staff select sessions and enter a reason longer than 500 characters
- **WHEN** they submit bulk cancellation
- **THEN** a toast announces the FormRequest validation message
- **AND** the dialog, entered reason and selected session IDs remain available for correction

#### Scenario: Independent sessions have mixed results
- **GIVEN** selected sessions include eligible and ineligible sessions
- **WHEN** a bulk operation is submitted
- **THEN** eligible independent operations retain their existing Action behavior
- **AND** a warning toast reports actual successes, skipped count and rejection reasons
