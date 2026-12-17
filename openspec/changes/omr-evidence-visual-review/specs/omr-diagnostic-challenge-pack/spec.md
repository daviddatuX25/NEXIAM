## ADDED Requirements

### Requirement: Versioned diagnostic scenario manifest

The system SHALL define every diagnostic challenge through a versioned manifest containing stable scenario IDs, lane, deterministic seed, item/page identity, mark instructions or renderer parameters, capture transform, expected machine class, expected option/candidates when applicable, and pinned geometry/renderer/profile/artifact hashes.

#### Scenario: Regenerate a challenge
- **WHEN** the same manifest version, seed, geometry, renderer, and profile are used
- **THEN** the generated manifest and artifacts have identical hashes

#### Scenario: Dependency changes
- **WHEN** geometry, renderer, marker profile, or scenario-plan content changes
- **THEN** the challenge identity/hash changes
- **AND** old results remain attributed to their original versions

#### Scenario: Revised guide applies prospectively
- **WHEN** a newer diagnostic scenario/guide plan is introduced
- **THEN** only newly created challenges use the newer plan
- **AND** previously generated sheets, guides, hashes, captures, and evidence remain immutable under their original version

#### Scenario: Unmanifested challenge input
- **WHEN** an input has no valid scenario manifest or its artifact hash differs
- **THEN** it cannot be reported as diagnostic or qualification evidence

### Requirement: Explicit scenario taxonomy and coverage

The diagnostic taxonomy SHALL cover mark style, answer condition, and capture condition without requiring their full Cartesian product. A generated coverage report SHALL identify every required value and targeted pair that is covered or missing.

#### Scenario: Mark-style coverage
- **WHEN** full diagnostic coverage is evaluated
- **THEN** it accounts for normal dark, light/faint threshold, partial/small, off-center, overfilled, check/cross, erased, smudged, and stray marks

#### Scenario: Answer-condition coverage
- **WHEN** full diagnostic coverage is evaluated
- **THEN** it accounts for expected match, definite mismatch, blank, double with expected, double without expected, triple, unreadable, and between-bubble conditions

#### Scenario: Capture-condition coverage
- **WHEN** full diagnostic coverage is evaluated
- **THEN** it accounts for clean scanner, phone, rotation, perspective, uneven lighting, low contrast, blur, shadow, and partial-page conditions

#### Scenario: Missing required coverage
- **WHEN** a required taxonomy value or targeted pair has no manifest scenario
- **THEN** the report names the gap
- **AND** the full diagnostic pack cannot be marked complete

### Requirement: Generated pre-shaded lane

The generated lane SHALL use canonical option geometry and deterministic mark primitives to produce pre-shaded printable/raster artifacts. Capture variants SHALL be applied through the versioned transform pipeline, not hand-edited fixture images.

#### Scenario: Multiple-mark fixture
- **WHEN** a scenario specifies double or triple marks
- **THEN** the shader marks exactly the manifest-declared option regions
- **AND** ground truth retains every declared candidate

#### Scenario: Faint or partial fixture
- **WHEN** a scenario specifies faint, erased, partial, off-center, or between-bubble behavior
- **THEN** renderer parameters are recorded in the manifest
- **AND** regeneration does not depend on ambient randomness

#### Scenario: Capture transform
- **WHEN** a scenario specifies rotation, perspective, lighting, contrast, blur, shadow, or partial-page transformation
- **THEN** the transform parameters and output hash are recorded
- **AND** the untouched generated source remains separately available

### Requirement: Printed hand-shaded lane

The hand-shaded lane SHALL generate a printable sheet and human instruction guide using the same scenario IDs and pinned geometry as the generated lane. Captured evidence SHALL record printer, paper, device, operator/capture method, and artifact hashes.

#### Scenario: Human follows challenge guide
- **WHEN** a person shades the labeled items and captures the printed sheet
- **THEN** each instruction can be reconciled to one manifest scenario and canonical option geometry


#### Scenario: Guide distinguishes diagnostic marks from control blanks
- **WHEN** a hand-shaded challenge guide is generated
- **THEN** every sampled row states the exact options to mark, the physical mark style, and the intended review condition
- **AND** an expected-answer row deliberately left blank is labeled as an intentional missing-answer test
- **AND** every unsampled row is labeled as an intentionally unkeyed control with no expected answer

#### Scenario: Physical metadata incomplete
- **WHEN** required printer, paper, device, method, or artifact identity is missing
- **THEN** the capture may be inspected as rehearsal evidence
- **AND** it cannot count toward physical qualification

#### Scenario: Hand mark differs from instruction
- **WHEN** evidence inspection shows that a person did not produce the instructed mark
- **THEN** the item is labeled execution-deviation rather than detector failure
- **AND** the original capture remains immutable

### Requirement: Bounded quick rehearsal pack

Quick Rehearsal v1 SHALL be fixed and bounded to one 18-item challenge sheet, no more than four generated capture variants, and one explicit partial-page rejection case. It SHALL cover all answer-condition classes and every mark-style family at least once while grouping capture transforms into clean, geometry, illumination, and focus/shadow variants.

#### Scenario: Start quick rehearsal
- **WHEN** a template author starts Quick Rehearsal v1
- **THEN** the system creates the fixed manifest and bounded artifact set
- **AND** the expected work does not expand with template item count

#### Scenario: Quick pack coverage regression
- **WHEN** a quick-plan change omits an answer-condition or mark-style family or exceeds its bounds
- **THEN** manifest validation fails before artifacts are accepted

#### Scenario: Quick result presentation
- **WHEN** quick rehearsal completes
- **THEN** the report separates machine result, expected class, optional human rehearsal decision, and raw gate outcome

### Requirement: Full diagnostic pack uses targeted pairwise coverage

The full diagnostic pack SHALL select deterministic targeted/pairwise combinations across the taxonomy and SHALL preserve scenario-level outcomes. It SHALL not claim real-world device qualification unless the separate approved physical corpus gate is satisfied.

#### Scenario: Generate full pack
- **WHEN** full diagnostics are requested for a pinned target
- **THEN** the system emits scenario manifests/artifacts plus a machine-readable coverage report
- **AND** each result traces to target, geometry, renderer, profile, and input hashes

#### Scenario: Generated pack passes
- **WHEN** every generated diagnostic scenario meets its expected machine class
- **THEN** the generated diagnostic report may pass
- **AND** physical qualification remains unchanged

#### Scenario: Physical gate incomplete
- **WHEN** generated and hand-rehearsal scenarios pass but the required printer/device corpus is incomplete
- **THEN** the UI states that diagnostic rehearsal passed and physical qualification remains pending

### Requirement: Scenario outcome classes preserve uncertainty

Each scenario SHALL declare an expected machine class of `exact`, `review_required`, or `capture_rejected`. Faint, erased, crossed, multiple, unreadable, between-bubble, stray, and partial inputs SHALL never be forced to an arbitrary selected answer merely to match a fixture.

#### Scenario: Expected exact outcome
- **WHEN** a clean definite scenario is processed
- **THEN** its declared selected option and machine state must match exactly

#### Scenario: Expected review-required outcome
- **WHEN** an uncertain scenario is processed
- **THEN** success means a normalized uncertain state/issue with declared candidates where observable
- **AND** an arbitrary definite answer is a scenario failure

#### Scenario: Expected capture rejection
- **WHEN** registration or page completeness is intentionally invalid
- **THEN** success means the typed capture rejection declared by the manifest
- **AND** no item answer is accepted from that capture

### Requirement: Rehearsal review cannot alter qualification evidence

Manual decisions made while reviewing a generated or hand-shaded challenge SHALL be recorded separately from scenario machine outcomes and SHALL NOT rewrite scenario status or qualification metrics.

#### Scenario: Reviewer corrects a scenario item
- **WHEN** the reviewer selects the expected option after a machine mismatch
- **THEN** the rehearsal review is retained for UX/audit evidence
- **AND** the raw scenario remains a machine mismatch for diagnostics and qualification

#### Scenario: Reviewer confirms a scenario item
- **WHEN** the reviewer confirms the machine result
- **THEN** no additional raw success is counted
- **AND** the report distinguishes machine success from review completion

### Requirement: Diagnostic artifacts and seeds are developer-ready

The active change SHALL provide deterministic seed/demo data, generated challenge artifacts or recreate commands, authorized staff credentials, expected starting state, and direct Sheet Builder/scanner URLs in `HANDOFF.md` before the feature cut is complete.

#### Scenario: Recreate demo state
- **WHEN** a developer resets and seeds the Compose runtime using the documented commands
- **THEN** the same quick challenge and representative review-required evidence are reachable without manual database editing

#### Scenario: Private artifact access
- **WHEN** an unauthorized or cross-scope user requests a challenge image, guide, or evidence crop
- **THEN** access is denied without exposing storage paths or signed asset internals
