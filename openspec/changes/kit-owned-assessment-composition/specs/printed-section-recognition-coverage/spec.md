## ADDED Requirements

### Requirement: Printed inventory uses stable physical identity
The system SHALL represent printed sections and their physical answer locations independently of formal subtests/profile item IDs. A section SHALL have a stable identity, staff-facing name, expected physical item inventory, printed numbering and page assignment; each expected location SHALL have stable identity and its own literal response tokens. Repeated printed numbering across groups/pages SHALL NOT collapse identity. A recognition guide SHALL target a physical location rather than derive identity from the mutable section name/order.

#### Scenario: Rename or reorder a printed section
- **GIVEN** a section has existing physical items and plotted guides
- **WHEN** staff rename or reorder the section
- **THEN** its section/item/guide identities, coordinates, tokens, page associations and guide history remain unchanged
- **AND** only the intended label/display-order metadata changes

#### Scenario: Preserve repeated printed item numbers
- **WHEN** two sections or pages each contain an item numbered 1
- **THEN** they retain distinct stable physical identities and neither identity is inferred from `1` alone

### Requirement: Existing Recognition Mapping receives bounded controls
The system SHALL expose a Printed section selector, recognition-guide coverage and Manage sections dialog inside the existing Recognition Mapping screen, above the incumbent plotting controls. It SHALL NOT add another wizard stage or replace existing plotting, geometry, page switching, undo/redo or save/reload behavior. The controls SHALL manage physical declaration metadata without requiring Test Setup.

#### Scenario: Manage inventory in place
- **WHEN** staff open Manage sections on Recognition Mapping
- **THEN** they can inspect/add/edit the section name, expected items, numbering and page assignment and return to the existing plotting controls without navigating through another wizard

### Requirement: Prepopulate recovered grouping without recreating guides
The system SHALL preserve the recovered two-page sheet's 190 guides and derive its initial section list from verified existing grouping/inventory metadata. The reported Vocabulary 40, Computation 30, Spatial Relations 20 and Word Comparison 100 grouping SHALL be verified against the protected snapshot before it is persisted. A projection from guide blocks to printed groups SHALL NOT regenerate IDs/geometry or create a replacement sample. Ambiguous existing grouping SHALL be presented for explicit review.

#### Scenario: Open the recovered sheet after the cutover
- **GIVEN** the protected before-change snapshot includes both pages and 190 guides
- **WHEN** staff open Recognition Mapping after implementation
- **THEN** the verified section list is prepopulated and every existing guide retains its identity, coordinates, literal options and source page
- **AND** the system does not ask staff to replot or recreate the sheet

### Requirement: Destructive inventory changes require exact impact confirmation
The system SHALL present the exact affected physical locations/guides and dependent draft composition consequences before reducing a count, deleting a section or removing page assignment containing guides. Confirmation SHALL bind the current draft/section revision and exact impact. Stale confirmation SHALL fail without truncation. A change SHALL NOT alter sealed sheet/kit versions or recorded results.

#### Scenario: Reduce a populated section's count
- **WHEN** staff request a smaller count for a section with plotted locations
- **THEN** the system identifies the exact affected locations/guides and requires explicit current-impact confirmation before any destructive mutation

#### Scenario: Reject stale count reduction
- **GIVEN** another edit changed the section after its impact preview
- **WHEN** staff confirm that older reduction
- **THEN** no guide is removed and a fresh review is required

#### Scenario: Increase the declared inventory
- **WHEN** staff increase a section's expected count
- **THEN** new expected physical locations can remain unplaced and no genuine recognition geometry is fabricated to make coverage appear complete

### Requirement: Coverage validity recognition and composition remain distinct
The system SHALL report recognition guide placement against staff-declared physical inventory, separately report invalid/missing guides, and separately expose actual recognition-test evidence. It SHALL use unambiguous wording such as `40/40 recognition guides placed`, not `filled`. Physical coverage SHALL NOT be derived from a selected scoring profile or imply passed recognition, physical qualification, kit mapping, answer-key completion or scoring readiness.

#### Scenario: Full count but invalid geometry
- **GIVEN** 40 declared locations each have a guide but one guide is outside its allowed page frame
- **WHEN** the coverage query runs
- **THEN** it reports the placement count and the invalid guide separately and does not claim recognition readiness from the count

#### Scenario: Recognition fails despite complete coverage
- **GIVEN** all declared guides are validly placed
- **WHEN** an actual recognition check fails or has ambiguous marks
- **THEN** that failure/review state remains visible independently of the complete placement count

### Requirement: Physical editing survives the complete existing interaction cycle
The system SHALL retain mixed per-item tokens, native/printed labels, page selection, undo/redo and revisioned save/reload for both existing guides and new inventory metadata. Renaming/reordering SHALL NOT clear working edits; failed/stale saves SHALL retain the local working state for correction without overwriting newer server state.

#### Scenario: Undo and reload a non-destructive metadata edit
- **WHEN** staff rename/reorder a printed section, undo/redo it, save and reload
- **THEN** the intended metadata state is retained and the guide/source fingerprint remains unchanged except for explicitly reviewed geometry edits
