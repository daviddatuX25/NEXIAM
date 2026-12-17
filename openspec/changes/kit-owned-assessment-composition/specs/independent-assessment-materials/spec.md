## ADDED Requirements

### Requirement: Answer Sheets own physical recognition materials independently
The system SHALL permit authorized creation, import, editing, recognition checking and version finalization of an Answer Sheet without a Booklet or Test Setup reference. Sheet identity SHALL cover its exact source/page frames, printed sections and stable physical answer locations, per-location literal option tokens, recognition guides and identity regions. Printed labels SHALL NOT implicitly bind formal subtests, aptitude constructs or scoring rules.

#### Scenario: Restore an independently useful sheet
- **GIVEN** a structurally valid sheet archive whose former profile is unavailable locally
- **WHEN** an authorized actor restores its reviewed contents
- **THEN** the sheet opens with its pages and physical guides intact and without an active profile or booklet association
- **AND** the missing association does not prevent sheet editing or assert scoring readiness

#### Scenario: Keep paired option tokens literal
- **WHEN** a physical location declares `A-B`, `A-C`, `A-D`, `B-C`, `B-D`, `C-D`
- **THEN** the system retains each as one ordered response token through save, preview, export and import without interpreting a token as a formal scoring rule

### Requirement: Booklets own independent items and keys
The system SHALL permit authorized Booklet draft creation, question/item ordering, supported form/key authoring, intrinsic preview and version finalization without an Answer Sheet or Test Setup prerequisite. Intrinsic Booklet item identity and response domain SHALL be independent of physical locations and formal profile item IDs. Both stored-question and answer-key-only authoring modes SHALL retain their supported content and validation. A key SHALL be validated against that item's explicitly declared Booklet response domain, not an inferred sheet position.

#### Scenario: Author a Booklet before choosing paper
- **WHEN** an authorized actor creates a Booklet with no sheet or profile selected
- **THEN** the system provides the normal Booklet authoring controls and persists its own items/order/key draft without manufacturing component references

#### Scenario: Finalize an independent answer-key-only form
- **GIVEN** complete intrinsic items, order, declared response tokens and valid keys for the selected supported form
- **WHEN** an authorized actor finalizes the Booklet version
- **THEN** finalization does not require a sheet/profile mapping and does not authorize operational use

### Requirement: Test Setup owns formal scoring semantics independently
The system SHALL retain Test Setup as owner of versioned formal subtests/items, supported raw rules, recorded-measure procedures, aptitude constructs and conversion/norm data. It SHALL remain authorable without a sheet or Booklet. Sheet labels, recognition counts and Booklet keys SHALL NOT fabricate profile rules, publisher metadata, norm values, source review or approval. Existing source applicability, no-stanine/final-score and norm-version rules remain binding.

#### Scenario: A physical section is not a formal subtest
- **WHEN** a sheet contains a printed group labelled Vocabulary but no formal scoring profile exists
- **THEN** that label remains usable physical metadata and the system does not create or approve a Vocabulary scoring rule or conversion table from it

### Requirement: Component readiness is not operational activation
The system SHALL retain editable/finalized/versioned component states and immutable finalized content. It SHALL remove competing component-level operational activation from new-work routes, selectors and readiness decisions. Only an explicitly selected, separately authorized eligible Test Kit SHALL authorize paper-backed production under the existing source/qualification/acceptance gates. Historical component state is retained as historical data, not an active/latest fallback.

#### Scenario: Finalized components remain non-operational alone
- **WHEN** a sheet, Booklet and Test Setup are finalized independently but have no eligible Test Kit composition
- **THEN** they remain available for authorized component preparation and cannot authorize production scoring, publication or paper claims by their own status

#### Scenario: An active-looking historical component cannot bypass the kit
- **WHEN** a new paper-backed operation supplies a historical component marked active without an eligible exact kit
- **THEN** the operation is rejected without relabelling or deleting that historical record

### Requirement: Intrinsic previews remain with their components
The system SHALL preserve each component's own authorized preview: sheet source/recognition layout, Booklet content/key authoring and Test Setup's supported scoring/conversion preview. A combined answer-key-shaded sheet SHALL be owned by exact Test Kit composition. Private recognition/proof overlays SHALL remain separate from answer-key preview and SHALL obey existing source/purpose restrictions.

#### Scenario: Missing composition does not remove component preview
- **WHEN** staff open an independent sheet or Booklet with no kit mapping
- **THEN** its intrinsic preview remains available under its own capability and the system does not render a guessed paired sheet/key preview
