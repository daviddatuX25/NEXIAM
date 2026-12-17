## MODIFIED Requirements

### Requirement: Set generation SHALL shuffle whole items within aptitude areas
Each Booklet version SHALL own an explicit `allow_multiple_sets` policy. A newly created Booklet draft SHALL default to single-set mode (`allow_multiple_sets = false`), in which only Set A is allowed, editable, generated, required, and finalized. Multi-set mode SHALL be explicitly enabled and SHALL retain the existing A–D universe and deterministic whole-item generation. Set A SHALL preserve authored order. In multi-set mode, Sets B/C/D SHALL permute whole question items separately within every aptitude area, preserve counts and area order, keep stem/choices/correct answer together, leave choice order unchanged, derive global positions and keys, and persist generation seeds and hashes. The policy SHALL be frozen at finalization and copied from a source version when creating a correction draft.

#### Scenario: New Booklet starts with only Set A
- **WHEN** authorized staff creates a new Booklet draft
- **THEN** the draft SHALL expose only Set A and SHALL not require, fabricate, or generate Sets B, C, or D

#### Scenario: Staff explicitly enables multi-set authoring
- **WHEN** authorized staff enables Multiple Sets on a draft with the current lock version
- **THEN** the version SHALL allow A–D, preserve Set A, and require all four complete Sets before finalization without inventing missing keys

#### Scenario: Staff disables multi-set with alternate keys present
- **WHEN** staff requests single-set mode on a draft whose B/C/D Sets contain data
- **THEN** the system SHALL name the affected Sets and require explicit confirmation before atomically deleting only B/C/D draft rows, preserving Set A and source questions

#### Scenario: Stale or finalized mode change
- **WHEN** a mode change uses a stale lock version or targets a finalized version
- **THEN** the system SHALL reject it without changing policy, Sets, hashes, or audit state

#### Scenario: Generation follows the saved version policy
- **WHEN** staff generates Sets for a single-set draft
- **THEN** the system SHALL create authored-order Set A only
- **WHEN** staff generates Sets for a multi-set draft
- **THEN** the system SHALL create deterministic A–D using the existing whole-item and within-aptitude rules

### Requirement: Key-only Booklets SHALL accept complete external Set keys
Key-only mode SHALL permit partial draft saves for only the Set codes allowed by that Booklet version. Single-set mode SHALL allow only Set A; multi-set mode SHALL allow A/B/C/D. Each required Set at finalization SHALL cover every required Answer Sheet position exactly once with an allowed correct option. Missing positions SHALL remain visible and block finalization; an absent, blank, invalid, or local-only answer SHALL never be represented as a persisted complete key. A newly added local answer row SHALL have no preselected option. Paste input SHALL support unnumbered sequential answers and explicitly numbered `position option` rows; numbered rows SHALL preserve declared positions and gaps. Invalid, duplicate, or out-of-range paste SHALL not replace previously accepted local rows.

#### Scenario: Newly added answer is unassigned
- **WHEN** staff adds a key position to a draft
- **THEN** no option SHALL be selected or preview-shaded until staff chooses a valid answer

#### Scenario: Numbered paste preserves gaps
- **WHEN** staff pastes numbered answers for positions 1 and 3
- **THEN** position 2 SHALL remain missing and positions 1 and 3 SHALL retain their declared values without shifting

#### Scenario: Invalid paste preserves prior answers
- **WHEN** a paste contains a duplicate, out-of-range, or malformed position/option
- **THEN** the system SHALL show a parse error and preserve the prior local key rows and preview

#### Scenario: Single-set key-only Booklet is complete
- **WHEN** Set A contains each required Answer Sheet position exactly once with valid options and multi-set mode is off
- **THEN** finalization SHALL succeed without Sets B/C/D

#### Scenario: Single-set key-only Booklet has a gap
- **WHEN** Set A omits or has an invalid answer for an expected position
- **THEN** finalization SHALL be blocked and identify the missing aptitude positions

#### Scenario: Alternate Set write while disabled
- **WHEN** a direct save/generate request targets B, C, or D while multi-set mode is off
- **THEN** the server SHALL reject the command without creating or changing any Set rows or hashes

#### Scenario: Multi-set key-only Booklet is incomplete
- **WHEN** multi-set mode is on and any required Set omits a required aptitude position
- **THEN** finalization SHALL be blocked and identify the Set, aptitude, and missing positions

### Requirement: Finalization SHALL freeze a usable Booklet version
`FinalizeBooklet` SHALL atomically lock and revalidate the draft, require every Set code returned by the version's authoritative required-set policy to be complete and compatible, freeze the selected Answer Sheet, Set policy, content/order/key hashes, Set rows, actor, and timestamp, and make the version selectable by Exam Sessions. It SHALL never generate placeholder questions or answers. Corrections SHALL create a new draft version and SHALL preserve the finalized source version and its Set policy.

#### Scenario: Finalize single-set draft
- **WHEN** authorized staff finalizes a compatible draft with complete Set A and multi-set mode off
- **THEN** the finalized version SHALL freeze single-set policy and Set A only

#### Scenario: Finalize multi-set draft
- **WHEN** authorized staff finalizes a compatible draft with complete A–D and multi-set mode on
- **THEN** the finalized version SHALL freeze multi-set policy and all four exact Sets

#### Scenario: Concurrent mode/key write races finalization
- **WHEN** finalization receives a stale lock version or mode changes concurrently
- **THEN** it SHALL fail atomically and SHALL NOT finalize a mixed policy/Set state
