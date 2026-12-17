> **SUPERSEDED — historical, unimplemented delta; do not apply or promote.** Current scope is `fixed-applicant-status-declarations`, not form authoring.

## ADDED Requirements

### Requirement: Direct single application form workspace

The system SHALL extend the existing Application Form Fields entry into one cycle-scoped Application Form workspace showing all existing core fields and institution-defined questions together on a full-form canvas. Selecting a field SHALL expose its allowed settings, source and registered connections while preserving the independent delegation control. It SHALL NOT introduce a supplemental-form list, separate core-settings journey or revision-management screen.

#### Scenario: Staff opens setup
- **WHEN** an authorized staff member opens the existing entry for an in-scope cycle
- **THEN** the editor, draft/publication status, Save draft, Preview and Publish changes are available in one workspace
- **AND** historical revisions remain an internal audit concern rather than a required navigation step.

### Requirement: Restricted adopted editor and native preview

The system SHALL adopt the reviewed form-js editor with required branding, restrict supported schema features server-side, and preview accepted definitions through NEXIAM's applicant controls. It SHALL NOT replace the public application with a vendor viewer/theme.

#### Scenario: Unsupported uploaded schema
- **WHEN** a saved definition contains a file-upload field, executable content, external URL/data source or unsupported expression/property
- **THEN** server validation rejects it with actionable errors and neither draft activation nor publication occurs.

#### Scenario: Matching native preview
- **WHEN** a supported question is edited and previewed
- **THEN** its native preview uses the same labels, choices, conditions, requiredness and input controls as applicant rendering.

### Requirement: Immutable identities with bounded conditions

The system SHALL keep stable field and choice IDs separate from labels and allow only typed equality/selected-option conditions with bounded ALL/ANY groups referencing earlier questions. It SHALL reject core-field collisions, dangling/cyclic conditions and incompatible type reuse.

#### Scenario: Label amendment
- **WHEN** a published question label changes in a successor definition
- **THEN** its stable identity remains usable while prior submissions retain their original definition and values.

#### Scenario: Unsupported identity reuse
- **WHEN** an author changes a published question's type or reuses a choice identity with a new meaning
- **THEN** publication rejects the reuse and requires a new identity.

### Requirement: Atomic publication behind simple actions

The system SHALL persist editable drafts separately from immutable published snapshots, with optimistic concurrency, fresh GF-21 authorization, scoped idempotency and atomic audit/core-policy/publication changes. Save draft SHALL NOT affect applicants; unchanged publication SHALL NOT manufacture a new snapshot.

#### Scenario: Draft saved
- **WHEN** an authorized author saves supported draft changes
- **THEN** the currently published applicant form is unchanged and the workspace shows unpublished changes.

#### Scenario: Competing authors or duplicate publication
- **WHEN** two authors publish against the same expected draft token or a request is retried
- **THEN** at most one compatible publication commits, stale/mismatched requests conflict and matching operation replays return the original receipt.

#### Scenario: Foreign scope denied
- **WHEN** a staff member lacking the existing scoped management authority requests a draft or mutation for another institution/cycle
- **THEN** access is denied without a definition disclosure or mutation.

### Requirement: Preserve mandatory core and retired-domain decisions

The system SHALL preserve the code-owned identity/program-choice mandatory floor, effective core-policy authority, current consent provenance and grade-retirement decision. Authoring SHALL NOT create a second live core-policy engine or revive catalog-grade questions as system intake fields.

#### Scenario: Disabling birthdate
- **WHEN** an author attempts to disable or replace the protected birthdate field through editor data
- **THEN** publication is rejected and existing authentication and identity behavior remain unchanged.

### Requirement: Source-aware settings and in-place source management

The system SHALL distinguish question-owned choices, managed institutional sources and specialized provider controls. School, strand and previous-course sources SHALL be manageable through accessible in-workspace search/Add/Edit/retire/CSV dialogs using the same source records, authorization and Actions as existing source management. Large lists SHALL use bounded search/pagination rather than loading every entry into the form editor.

#### Scenario: Manage school source without leaving the form
- **WHEN** authorized staff open Manage source on the school field
- **THEN** they can search and manage the existing school catalog while retaining unsaved form changes, and closing the panel restores focus to that field.

#### Scenario: Source authority denied
- **WHEN** a form author lacks the existing source-management authority
- **THEN** source mutations are denied server-side rather than enabled by access to the form editor.

#### Scenario: Address provider selected
- **WHEN** staff select the address group
- **THEN** the builder exposes permitted native-control settings without geography CRUD, custom endpoints or replacement of cascading behavior.

### Requirement: Stable managed-source identity and explicit entry metadata

The system SHALL separate immutable source-entry identity, canonical code where meaningful, full label, search aliases and optional approved abbreviation. Labels or their hashes SHALL NOT be the durable identity. Referenced entries SHALL be retired rather than destructively deleted; ambiguous legacy mappings SHALL remain explicit unresolved evidence.

#### Scenario: Rename a source entry
- **WHEN** staff rename a referenced school or strand entry
- **THEN** the entry identity remains stable and prior accepted answers retain their original source/value/display snapshot.

#### Scenario: Ambiguous alias or bulk import
- **WHEN** an edited/imported source introduces ambiguous codes/aliases or duplicates
- **THEN** validation reports the ambiguity before atomic save rather than picking the first matching alias as canonical.

### Requirement: Source save is distinct from form publication

The system SHALL revision managed sources through their existing authority and pin each form publication to its reviewed source revisions/options. Source edits SHALL NOT silently change a published form or historical application. Affected drafts SHALL expose pending source changes and require review/refresh before form publication.

#### Scenario: School list edited during form authoring
- **WHEN** another actor saves a new source revision after the editor resolved it
- **THEN** form publication detects the stale reference and requires review instead of implicitly adopting the new entries.

### Requirement: Protected whole-form composition

The system SHALL represent system-backed fields and compound controls as protected bound elements, not independently editable primitive copies. Institution-defined questions SHALL use permitted insertion points in existing sections while preserving core order and dependencies.

#### Scenario: Duplicate academic identity
- **WHEN** an author attempts to replace the bound SHS strand with a custom text question or remove one component of the address group
- **THEN** publication rejects the semantic/group violation without changing existing integrations.

