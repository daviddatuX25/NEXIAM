## ADDED Requirements

### Requirement: Scheduling normal queue follows draft scheduling responsibility
The Exam Scheduling (`/exams/sessions`) and Release Day Scheduling (`/consultation/sessions`) lists SHALL default missing or empty status to `draft` membership using the `active` filter, matching the `exam_scheduling` and `consultation_scheduling` sidebar badges 1-to-1. Explicit all-session and specific state filters (`published`, `in_progress`, `completed`, `cancelled`, `all`) SHALL remain available. General-purpose examination and consultation queries SHALL retain their broader consumer contracts.

#### Scenario: Session publishes and hands off to conduct
- **WHEN** an exam session or Release Day session transitions from Draft to Published
- **THEN** it leaves the normal Scheduling queue and `exam_scheduling` / `consultation_scheduling` sidebar badge, enters the `exam_monitoring` or `consultation_release` sidebar badge and active conduct view, and remains accessible in Scheduling through authorized explicit `published` or `all` filtering

#### Scenario: Draft session remains exclusively in scheduling
- **WHEN** a session is in Draft status
- **THEN** it appears in the normal Scheduling queue and sidebar badge and does not appear in Monitoring or Release Day conduct queues or badges
### Requirement: Monitoring defaults to active conduct
Monitoring SHALL default to Active Published/In-progress conduct independently of history population. Completed/Cancelled conduct SHALL remain explicitly available through existing History and existing duty/capability scope.

#### Scenario: Only historical conduct exists
- **WHEN** staff open Monitoring without an explicit tab and no active conduct exists
- **THEN** the Active empty state appears and staff may explicitly open History

### Requirement: Scoring normal queue contains unfinished work
Scoring SHALL default missing or empty status to completed exam sessions without a finalized ledger, including missing-ledger repair cases. Explicit all/open/review/finalized/repair-required filters SHALL remain supported. Direct assessments SHALL use their actual exam/ledger state without requiring a fabricated conduct transition.

#### Scenario: Finalized scoring leaves normal queue
- **WHEN** a completed exam's grading ledger is finalized
- **THEN** it leaves the normal Scoring queue and remains available through explicit finalized/all-session filtering

#### Scenario: Missing ledger remains actionable
- **WHEN** a completed exam has no grading ledger
- **THEN** it remains visible as repair-required in the normal Scoring queue


### Requirement: Printing of Results normal queue and sidebar badge track unprinted finalized sessions
Printing of Results (`/release`) SHALL scope to finalized grading sessions (`GradingSession::STATUS_FINALIZED`), compute `unprinted_count` as `max(0, examinees_count - printed_count)`, default missing status at web ingress to `unprinted` (`unprinted_count > 0`), and expose a `result_documents` sidebar badge for authorized staff counting finalized sessions in the active cycle with `unprinted_count > 0`. Explicit `printed` and `all` filters SHALL remain supported.

#### Scenario: Newly finalized session enters Printing of Results
- **WHEN** a completed exam session's grading ledger is finalized and its examinees have not yet been confirmed printed
- **THEN** it leaves the Scoring queue/badge and immediately appears in the Printing of Results default `unprinted` queue and `result_documents` sidebar badge even before result documents are prepared

#### Scenario: Fully printed session leaves normal printing queue
- **WHEN** all examinees in a finalized session have current confirmed print receipts (`unprinted_count === 0`)
- **THEN** the session leaves the normal Printing of Results queue and `result_documents` badge and remains accessible under `status=printed` or `status=all`
### Requirement: Search and counts respect committed workspace scope
Rows, aggregate counts, examinee matches and ranked suggestions SHALL apply the same committed workspace state filter before pagination or limits, retaining institution/cycle/practice/duty fences. Clearing filters SHALL restore the normal queue, not a hidden all-history view.

#### Scenario: Search matches work in another phase
- **WHEN** a normal Scheduling search matches an In-progress session or its examinee
- **THEN** neither normal rows nor suggestions expose that session as scheduling work

#### Scenario: Explicit historical search
- **WHEN** staff explicitly select a historical or all-session state filter and search
- **THEN** rows and suggestions consistently honor that explicit scope subject to existing authorization

#### Scenario: Finalized scoring detail lookup
- **WHEN** staff search inside an explicitly opened finalized scoring session without a hub status filter
- **THEN** its existing anchored detail lookup retains historical Completed-session scope and the current-session restriction

### Requirement: Monitoring search follows incumbent control conventions
Monitoring SHALL render a visible associated Search label and aligned search/filter controls, preserving keyboard suggestions, polling ownership, existing table/card presentation and responsive behavior.

#### Scenario: Desktop and mobile control use
- **WHEN** staff use Monitoring search at desktop or narrow mobile widths
- **THEN** the label identifies the input, icon/buttons remain aligned to the input and controls do not cause horizontal overflow

### Requirement: Queue handoffs reuse authoritative lifecycle
Queue changes SHALL derive from existing Start/Close/finalization facts without persisted workspace ownership or duplicate transfer actions. Existing Action authorization, state validation, concurrency, idempotency/audit and transactional close-to-ledger behavior SHALL remain unchanged.

#### Scenario: Stale operational page
- **WHEN** an operation is attempted from a page rendered before a session moved onward
- **THEN** existing server state and authorization guards remain authoritative rather than queue visibility granting the operation
