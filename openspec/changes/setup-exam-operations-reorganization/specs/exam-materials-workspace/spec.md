## ADDED Requirements

### Requirement: Unified Exam Materials workspace
The system SHALL provide `/setup/exam-materials` as the staff-facing workspace for the current answer sheet, booklets and answer keys, and Exam Kit readiness.

#### Scenario: Staff opens Exam Materials
- **WHEN** authorized assessment staff opens `/setup/exam-materials`
- **THEN** the current answer sheet is the first primary object shown
- **AND** booklet/key and Exam Kit sections follow without requiring navigation through storage-oriented catalogs

#### Scenario: No booklet or kit exists
- **WHEN** the current answer sheet exists without a compatible booklet or Exam Kit
- **THEN** the page shows truthful empty states and direct actions to the existing booklet and pairing workflows
- **AND** it does not claim operational scoring readiness

### Requirement: One answer-sheet lineage
The workspace SHALL project the current canonical authoring draft and its immutable compiled versions as one answer-sheet lineage identified by stable code.

#### Scenario: Current work exists only as an authoring draft
- **WHEN** `CANONICAL-HTML` has a current draft and no compiled version
- **THEN** staff sees one current answer sheet with its draft verification state and an Open answer sheet action
- **AND** no unrelated compiled-template catalog is presented as the current work

#### Scenario: Compiled versions exist
- **WHEN** the lineage has one or more compiled versions
- **THEN** the workspace shows them as version history beneath the same answer sheet
- **AND** identifies any active or retired version truthfully

### Requirement: Truthful readiness language
The workspace MUST distinguish editable, digitally verified, physically qualified, compiled, active, and retired states without collapsing them into a generic ready state.

#### Scenario: Digitally verified draft is not qualified
- **WHEN** a draft has passed digital verification but has no qualifying compiled active version
- **THEN** the page labels it digitally verified
- **AND** states that physical qualification or activation remains pending

### Requirement: Studio completion returns to visible work
The canonical studio SHALL return completed staff to `/setup/exam-materials`, where the same lineage is immediately visible.

#### Scenario: Staff finishes completed verification
- **WHEN** all visible verifier checkpoints are complete and staff selects Finish
- **THEN** the system navigates to `/setup/exam-materials`
- **AND** the current answer sheet appears without an additional catalog-selection step

### Requirement: Exact canonical demo preservation
Before default OMR seed cleanup, the system SHALL preserve the current approved `CANONICAL-HTML` definition and required artifacts in a deterministic fixture with recorded definition, artifact, geometry, and file hashes.

#### Scenario: Fixture is captured
- **WHEN** the preservation command captures the approved canonical draft
- **THEN** it identifies the source by stable code
- **AND** records SHA-256 identities for the definition and every required artifact
- **AND** fails rather than emitting a mixed fixture if the source changes during capture

#### Scenario: Clean database is seeded
- **WHEN** the normal developer seed runs against a clean database
- **THEN** it reconstructs the approved canonical answer-sheet semantics and required clickable assets
- **AND** the reconstructed definition, artifact, and geometry identities match the committed fixture manifest

### Requirement: One staff-visible default OMR dataset
The normal developer seed SHALL expose only the approved `CANONICAL-HTML` answer-sheet lineage as OMR template data.

#### Scenario: Developer seed completes
- **WHEN** the normal developer seed finishes
- **THEN** `CANONICAL-PRESET`, `SYN-OMR-PROFILE-150`, and `SYN-DIAG-CONTRACT` are absent from staff-visible OMR data
- **AND** focused diagnostic tests may still create their own isolated fixtures explicitly

#### Scenario: Existing database is opened
- **WHEN** staff opens Exam Materials on a database containing historical or synthetic rows
- **THEN** the page does not delete or mutate those rows as a side effect of reading

### Requirement: Existing OMR authority remains intact
The Exam Materials page SHALL delegate mutation actions to the existing canonical authoring, booklet, pair, compilation, qualification, and activation authorities.

#### Scenario: Staff opens an answer sheet or booklet action
- **WHEN** staff follows an action from Exam Materials
- **THEN** the existing capability, validation, audit, idempotency, and lifecycle gates remain in force
