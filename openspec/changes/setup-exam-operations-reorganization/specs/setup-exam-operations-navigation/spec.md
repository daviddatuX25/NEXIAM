## ADDED Requirements

### Requirement: Task-oriented Setup navigation
The system SHALL organize Setup destinations by staff job while preserving actionable readiness status and each destination's existing authorization authority.

#### Scenario: Authorized staff opens Setup
- **WHEN** an authorized staff member opens `/setup`
- **THEN** the page presents Exam preparation and Institutional setup groups with each available destination represented once
- **AND** readiness failures remain visible with a direct action to their owning page

#### Scenario: Capability-limited staff opens Setup
- **WHEN** a staff member lacks the capability required to mutate a destination
- **THEN** the system does not expose a mutation action that bypasses `CapabilityAuthorizer`
- **AND** any disclosed readiness fact follows the existing capability policy

### Requirement: Exam preparation destinations
The Setup hub SHALL provide direct destinations for Exam materials, Rooms & seating, and Result sheets.

#### Scenario: Staff follows Exam materials
- **WHEN** authorized assessment staff selects Exam materials
- **THEN** the system opens `/setup/exam-materials`

#### Scenario: Staff follows Rooms and seating
- **WHEN** authorized setup staff selects Rooms & seating
- **THEN** the system opens the room-management surface

#### Scenario: Staff follows Result sheets
- **WHEN** authorized assessment staff selects Result sheets
- **THEN** the system opens the existing `/setup/result-templates` authority

### Requirement: No premature OMR dry-run surface
The system MUST NOT expose an OMR Engine or OMR scoring dry-run destination until the production OMR scoring workbench has a shared capture/review module and the dry-run behavior is implemented by its owning change.

#### Scenario: Staff views reorganized Setup
- **WHEN** this change is active
- **THEN** no dead OMR Engine link, dry-run placeholder, or duplicate scanner entry is rendered

### Requirement: Route continuity
The system SHALL preserve working OMR authoring, preview, booklet, pair, and result-template deep links during the Setup navigation cutover.

#### Scenario: Staff opens a retained deep link
- **WHEN** staff opens a supported pre-cutover deep URL
- **THEN** the system serves the owning page or performs one intentional redirect to its replacement
- **AND** authorization and query context are preserved

#### Scenario: Internal navigation completes cutover
- **WHEN** a retained page renders breadcrumbs or a completion action
- **THEN** it points to the new owning Setup destination rather than the obsolete OMR hub

### Requirement: Plain-language answer-sheet authoring interface
The system SHALL keep staff-facing answer-sheet navigation under Exam Materials and SHALL NOT expose canonical-artifact terminology in the primary page URL or interface copy.

#### Scenario: Staff opens the current answer sheet
- **WHEN** authorized staff selects the current answer sheet from `/setup/exam-materials`
- **THEN** the system opens `/setup/exam-materials/answer-sheets/{draft}/edit`
- **AND** the page uses Answer Sheet Studio, answer sheet, print preview, and version vocabulary
- **AND** internal stable codes, canonical artifact contracts, hashes, and engine identifiers remain unchanged

#### Scenario: Staff opens the answer-sheet list
- **WHEN** authorized staff needs to create or continue an answer sheet
- **THEN** the system opens `/setup/exam-materials/answer-sheets`
- **AND** every generated draft link uses the Exam Materials route hierarchy

#### Scenario: Staff follows an old authoring bookmark
- **WHEN** authorized staff opens the former canonical draft page or OMR Studio GET route
- **THEN** the system performs one intentional redirect to the corresponding Exam Materials answer-sheet page
- **AND** authorization remains enforced at both the compatibility entry and destination

### Requirement: Responsive and accessible Setup operation
The reorganized Setup surface SHALL remain keyboard operable, use semantic headings and links, expose visible focus, and avoid horizontal navigation overflow at supported mobile widths.

#### Scenario: Keyboard and mobile navigation
- **WHEN** staff uses keyboard navigation or a narrow mobile viewport
- **THEN** every available Setup destination remains reachable in logical reading order without a hidden hover-only action or horizontal page scroll
