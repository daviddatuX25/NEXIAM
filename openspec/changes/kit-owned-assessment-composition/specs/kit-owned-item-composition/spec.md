## ADDED Requirements

### Requirement: Test Kit preparation is the only cross-component join
The system SHALL store explicit sheet/Booklet/Test Setup selections and their item composition in revisioned Test Kit preparation, not as required cross-component ownership on the independent components. A preparation SHALL support incomplete selections without manufacturing an immutable ready kit. Exact selected finalized versions, formal scoring prerequisites and complete compatible mappings SHALL be checked before sealing a candidate. Missing component associations SHALL block that kit's use rather than importing/editing the independent components.

#### Scenario: Prepare an incomplete kit
- **WHEN** staff select a sheet but have not selected a Booklet or Test Setup
- **THEN** the preparation persists only those explicit references and shows the missing selections without altering the independent sheet

#### Scenario: Choose a different exact component version
- **WHEN** staff explicitly change a preparation selection against its current revision
- **THEN** affected composition/check/paired-preview state is invalidated and the system does not silently reuse mappings by item number, latest version or similar label

### Requirement: Mapping explicitly joins physical Booklet and formal item identity
The system SHALL represent the complete association physical-sheet location → intrinsic Booklet item/form → formal profile item/subtest for the selected exact component versions. Every required physical location and applicable paper-backed response item SHALL have exactly the required explicit mapping, with no foreign/version-mismatched references, accidental duplicate targets, silent omissions or unsupported additions. Coverage SHALL compare the source-defined applicable response inventory, not universally require every profile row to have a bubble. Identity/write-in fields SHALL not be scored as question items. Actual printed practice items SHALL retain explicit physical/Booklet/formal identity with unscored status and no fabricated key; nonphysical practice/recorded-measure obligations SHALL follow their approved procedure. Staff SHALL NOT waive required items ad hoc. Raw metrics may derive from shared formal inputs only under supported profile rules, not duplicate physical mappings.

#### Scenario: Equal counts with wrong item order
- **GIVEN** a sheet and Booklet each contain 40 items but their intended orders differ
- **WHEN** staff check an incomplete or incorrectly ordered composition
- **THEN** the system requires the exact reviewed item mapping and does not approve it from counts or names alone

#### Scenario: Reject incompatible opaque options
- **WHEN** a physical location permits `A-B` as one token but its mapped Booklet/profile item declares an incompatible response domain
- **THEN** composition reports the exact incompatible item and does not split or coerce the token to create a match

#### Scenario: A recorded measure has no fake bubble location
- **WHEN** the selected profile includes a supported procedure-defined recorded measure
- **THEN** the kit retains that procedure/source/range independently and does not fabricate a physical sheet or Booklet item to satisfy a universal bubble count

#### Scenario: Printed practice is retained without scored correctness
- **GIVEN** the approved response inventory includes a physical practice item with no scored key
- **WHEN** staff compose that item's exact sheet, Booklet and formal identities
- **THEN** the kit preserves its unscored mapping without demanding a fabricated correct token or including it in scored totals

### Requirement: Compatibility resolution is explicit and reviewable
The system SHALL provide a saved-preparation compatibility report identifying missing/unmapped, duplicate, incompatible-option, page/order and stale-version conditions at section/item level. It SHALL provide permitted resolution actions without inventing institutional source data. Matching names/counts can be suggestions only; staff confirmation SHALL bind exact current source identities and report/preparation revisions. Kit matching SHALL not mutate or replot the selected sheet to force a profile fit.

#### Scenario: Match differently named printed and formal sections
- **WHEN** staff associate an existing printed group with differently named formal subtest items
- **THEN** the reviewed item-level map can record that association while the physical labels, source assets and guides remain unchanged

#### Scenario: Confirm a stale resolution
- **GIVEN** a selected component or working map changed after a compatibility report was displayed
- **WHEN** staff confirm that older resolution
- **THEN** the system rejects it without lost updates or a sealed version and requires the current report

### Requirement: Immutable kits seal exact components and mapping hashes
The system SHALL seal exact sheet, Booklet/form, profile and composition identities in an immutable versioned kit manifest. Geometry, intrinsic Booklet content/key, formal scoring and composition SHALL have separate appropriate identity domains, all included where relevant in kit material/acceptance identity. Selection, mapping and check state SHALL not be a mutable generic operational-ready flag. Remapping SHALL require a new preparation/version and SHALL not rewrite existing pins, receipts or results.

#### Scenario: Reuse one unchanged sheet with two independent compositions
- **WHEN** staff prepare two compatible Booklet/profile combinations against one exact sheet version
- **THEN** each kit seals its own exact mapping and scoring/content identities while the shared sheet geometry/source identity is unchanged
- **AND** keys, observations and resulting raw scores cannot cross between the kits

#### Scenario: Change only the mapping
- **WHEN** a preparation changes its composition without changing sheet geometry
- **THEN** kit mapping/acceptance freshness changes without rewriting the sheet or treating old kit acceptance as proof of the new composition

### Requirement: Production consumers use the sealed kit map
All paper-backed publication/issuance, production capture/pairing, review, raw scoring/manual fallback/import, finalization and downstream result consumers SHALL resolve the same exact eligible kit composition and associated immutable administration pins. They SHALL not infer meaning from component active/latest pointers, sheet-owned profile mappings or coincidental IDs. Detection SHALL remain an observation process; correct keys and expected truth SHALL not leak into recognition/worker inputs. Existing genuine no-paper/direct-manual authority SHALL remain separate and SHALL not bypass paper-backed requirements.

#### Scenario: Production cannot select another current profile
- **GIVEN** a started administration is bound to a sealed kit
- **WHEN** another profile/Booklet/kit version becomes current elsewhere
- **THEN** detection/raw scoring/finalization for that administration continues using its exact permitted pins or fails on an explicit revocation/hold, never silently switching versions

#### Scenario: Manual or imported paper scores cannot bypass composition
- **WHEN** staff submit paper-backed raw results through manual/import paths without the required eligible kit map
- **THEN** the shared authority rejects the commit with no score/result side effects

#### Scenario: Preserve genuine no-paper assessment
- **WHEN** an existing valid server-owned no-paper/direct-manual procedure is used
- **THEN** its legitimate path remains available without fabricating a sheet/Booklet or allowing a paper-backed procedure to impersonate it

### Requirement: Kit use remains separately authorized and qualified
A checked or software-accepted composition SHALL not automatically activate. The separately authorized kit-use command SHALL freshly enforce source/provenance, applicability, complete map, current receipt, physical and other governing predicates. Existing exact form/Set and advanced distribution policy SHALL remain internally explicit without adding compulsory Set jargon to ordinary staff screens.

#### Scenario: Restore or preview does not activate
- **WHEN** a sheet imports successfully or a paired preview renders correctly
- **THEN** no production kit eligibility, physical qualification, paper claim or score is created by that event

### Requirement: Norm selection remains an explicit conversion authority
The kit SHALL pin its exact formal profile/scoring contract, while any optional norm-version reference selected during Test Setup preparation SHALL remain restricted authoring/assembly provenance, not a new production norm pin or assembly/activation prerequisite. Conversion SHALL continue selecting an explicit approved applicable norm version under the existing administration/profile and raw-revision contract. This ownership refactor SHALL NOT turn missing norms into failed sheet import, missing physical mapping or failed kit raw acceptance.

#### Scenario: Raw acceptance precedes norm availability
- **WHEN** an otherwise eligible exact paper-backed kit has complete accepted raw work but no approved applicable norm table
- **THEN** raw retention follows the existing authority and final-result preparation remains Awaiting norm conversion without inventing a norm or changing kit activation predicates

### Requirement: Minimal optional OMR preparation controls do not change scoring authority
The system SHALL retain the existing Test Setup editor and independently useful manual-scoring interfaces. An editable preparation SHALL expose optional Automated scoring intent through existing themed controls, material cards, a compact per-printed-section matching summary and focused exact-item review dialog. Turning intent off SHALL preserve selections/maps and SHALL NOT waive an administration's frozen paper requirements; turning it on SHALL NOT approve materials, acceptance or operational eligibility. Sealed kit paper pins SHALL remain nonnullable under their existing contract. Matching saves SHALL identify actual physical, intrinsic Booklet/form and formal item identities with current revisions, never approve by section name/count alone.

#### Scenario: Hide optional controls without losing mapping
- **GIVEN** an editable preparation has saved material selections and item matches
- **WHEN** staff turn Automated scoring intent off and later on
- **THEN** its selections and saved matches remain subject to current exact-version validity and no operational or manual-scoring authority is changed by the switch

#### Scenario: Review a printed section with minimal controls
- **WHEN** staff open Match or Review on a printed-section row
- **THEN** the focused dialog exposes the exact Booklet/form and formal item pairings, incompatible option rows and one explicit revisioned save without another wizard or descriptive dashboard
