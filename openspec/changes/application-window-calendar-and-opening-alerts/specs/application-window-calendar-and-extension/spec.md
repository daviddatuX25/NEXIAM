## ADDED Requirements

### Requirement: Existing-page monthly application calendar
The system SHALL preserve the existing Academic Years table/cards, separate Create/Edit pages and explicit activation actions, adding a display-only monthly calendar underneath for the current institution's active cycle. The calendar SHALL use structured dates, show exact timezone-aware bounds and distinguish Active from Applications open. It SHALL handle no cycle, absent/unpublished dates, upcoming, open, ended, multiple windows and policy-unavailable states without fabricating public availability.

#### Scenario: Period crosses months
- **WHEN** the selected period crosses a month or week boundary
- **THEN** navigation shows the correct continuous span, distinct opening/deadline/today markers and readable date text at desktop and 390px without changing persisted dates.

#### Scenario: Active but not accepting
- **WHEN** a cycle is active but its window or privacy readiness does not permit submission
- **THEN** the calendar reports the actual state and does not label applications open merely from activation.

### Requirement: Explicit scoped deadline extension
The system SHALL provide +1, +3, +10 and custom positive integer calendar-day choices with a confirmation displaying old/new deadline and all coupled date changes. The Action SHALL derive the new deadline from the existing UTC instant with closing time preserved, freshly authorize existing cycle-management authority and exact institution, and atomically persist date changes, mandatory audit and payload-bound idempotency evidence. It SHALL NOT silently activate, publish, reopen, extend other windows or expand independent bounds. Founder-confirmed mirrored closing dates SHALL move together explicitly; expired periods SHALL require ordinary Edit rather than quick extension.

#### Scenario: Confirm ordinary extension
- **WHEN** an authorized actor confirms an eligible exact-window extension against the current baseline
- **THEN** the deadline advances by the selected calendar days with closing time preserved, only explicitly approved coupled bounds change, and a reload displays the committed dates.

#### Scenario: Concurrent or replayed confirmation
- **WHEN** two commands use the old baseline or an already-used request UUID
- **THEN** only one extension commits, exact replay returns the original receipt, mismatched replay rejects and the stale different command returns a conflict without another date change or duplicate audit.

#### Scenario: Denied or invalid target
- **WHEN** authority is revoked, the cycle changes, the window is foreign/inactive/unpublished, custom days are invalid or the proposed deadline exceeds approved bounds
- **THEN** the Action rejects atomically with usable denied/validation/conflict feedback, preserving dates and avoiding external side effects.

### Requirement: No opening notification from display or unchanged availability
Calendar reads and navigation SHALL have no domain side effects. Extending an already-open period SHALL NOT by itself send another opening-alert notice.

#### Scenario: Browse and extend an open period
- **WHEN** staff browse calendar months and extend a still-open application window
- **THEN** browsing creates no event or receipt and extension creates only its authorized configuration effects, not a duplicate opening announcement.
