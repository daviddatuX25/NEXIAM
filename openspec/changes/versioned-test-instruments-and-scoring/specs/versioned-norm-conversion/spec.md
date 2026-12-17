## ADDED Requirements

### Requirement: Source-approved immutable norm packages
The system SHALL represent norm packages independently of aptitude constructs and physical answer-sheet maps. Each package/version SHALL identify the verified instrument/form/source edition, applicable population, input raw metrics, table source references and named output definitions. Confidential table content MUST be privately stored and capability-scoped; approved versions MUST be immutable, and edits MUST create successor drafts. Draft packages with incomplete/unverified source data SHALL remain non-converting. Friendly names MUST NOT establish applicability or approval.

#### Scenario: Named OASIS draft without office tables
- **WHEN** staff creates a package labelled OASIS-3 but official applicable tables and source references have not been provided
- **THEN** the draft remains visibly unapproved and unavailable for authoritative conversion regardless of its name

#### Scenario: Later package revision
- **WHEN** an approved package is edited or a successor is approved/retired
- **THEN** existing accepted conversion values and original package/table identities remain unchanged

### Requirement: Exact supported table and output semantics
Approval SHALL validate the source-defined reachable raw domain, non-overlapping complete coverage, precision, inclusivity/endpoint notation and the one required output for each applicable aptitude area. Each prospective norm-converted final output MUST be one numeric value on the approved `0–100` scale for its aptitude area; prospective stanine, category, or multi-output selection is unsupported and MUST prevent approval. Percentile precision/endpoints MUST follow the official source rather than an assumed universal interval. The system MUST NOT interpolate, fill gaps, infer outputs from generic cutoffs or substitute raw/max percentages for norms.

#### Scenario: Required aptitude-area output missing in a row
- **WHEN** a package lacks the required single `0–100` output for an applicable aptitude area in a reachable raw interval
- **THEN** approval fails and no partial converted result can be accepted

#### Scenario: Gap or overlap
- **WHEN** submitted table ranges leave an uncovered reachable raw value or assign two rows to it
- **THEN** approval is rejected and prior approved package versions remain intact

#### Scenario: Source endpoint notation
- **WHEN** the verified table uses an endpoint notation or precision that a numerical consumer cannot represent directly on the approved `0–100` output scale
- **THEN** the conversion preserves that source limitation and the consumer receives unavailable unless an explicitly approved supported representation exists


### Requirement: Explicit applicable table selection
Conversion SHALL use an exact approved package/table selected for the administration's pinned profile/form/metric, with recorded source-defined applicability evidence. Only population dimensions required by verified source rules SHALL be collected or used. Missing/ambiguous applicability, wrong form/version/metric, unapproved or synthetic institutional package, and expired/revoked authority MUST block new conversion. A selected accepted package identity MUST NOT change because a different package becomes active.

#### Scenario: Norm group cannot be resolved
- **WHEN** a required source applicability field is missing or two table populations match without a verified resolution rule
- **THEN** conversion remains blocked with an applicability reason instead of selecting a default population

#### Scenario: Different form with same construct name
- **WHEN** a package references another instrument/form version despite sharing an aptitude-construct name
- **THEN** conversion rejects the mismatch rather than assuming cross-instrument equivalence


### Requirement: Dependency-bound atomic conversion snapshots
The system SHALL accept conversion through an authorized scoring Action referencing exact current raw-result, administration/profile and approved norm/table revisions. For each required Aptitude Area, the accepted conversion MUST snapshot exactly one numeric final score on the approved `0–100` scale; prospective stanine, category, and additional scale outputs are not supported. The scores MUST be computed from one coherent dependency set and committed atomically with expected-version/exact-payload receipt and redacted audit. Values, aptitude-area identities, selection evidence and table provenance MUST be frozen. Document preparation and ordinary result reads MUST NOT implicitly convert through a live table.

#### Scenario: Norms arrive after reviewed raw retention
- **WHEN** an authorized scorer selects a verified applicable package for valid retained raw results and accepts conversion
- **THEN** one `0–100` final score per required Aptitude Area is snapshotted against the exact raw/table revisions and grading merely becomes eligible for separate explicit finalization

#### Scenario: Raw revision changes during conversion
- **WHEN** raw or selected profile/package dependencies no longer match the command's expected revisions
- **THEN** the conversion command conflicts without partial outputs or stale accepted snapshots

#### Scenario: Same receipt retried
- **WHEN** an accepted conversion is retried with its exact key/payload
- **THEN** the existing accepted output/receipt is returned without another conversion revision

### Requirement: Confidentiality and allowed result visibility
Norm management and full table reads MUST require fresh `guidance.assessment.catalog` and institution/resource scope. Scorers SHALL select only approved applicable package metadata and receive accepted outputs without gaining norm-management or full-table access. Public, Applicant, PH, Registrar, Proctor, AI/provider, detector, ordinary logs/audits and Studio/Booklet metadata surfaces MUST NOT expose norm rows or keys. Authorized converted result visibility MUST retain existing GF-21 own/program/case/release and protected-view audit rules; confidential tables and permitted released outputs MUST remain distinct authorization subjects.

#### Scenario: Scorer conversion preview
- **WHEN** a scorer authorized for one eligible administration requests its conversion result
- **THEN** the response contains allowed typed outputs and package identity, not the full confidential table or another administration's evidence

#### Scenario: Restricted actor or AI requests table
- **WHEN** an Applicant, Program Head, Registrar, Proctor or provider-bound AI path requests confidential norm content
- **THEN** content is denied/redacted without affecting authorized released-result access or revealing unrelated record existence

### Requirement: Demo evidence cannot activate institutional norms
The system MUST distinctly mark synthetic software-test/demo profiles and packages and reject them in institutional production selection/activation. No OASIS values, timing, population rules or scientific validity MUST be inferred from synthetic tables, historical opaque strings or passing software tests. Official institutional conversion acceptance SHALL remain blocked until Guidance source/transcription/applicability and de-identified worked examples are verified.

#### Scenario: Synthetic package used for production
- **WHEN** a software demo package has complete rows and passing tests but is selected for an institutional assessment
- **THEN** the selection is rejected rather than merely displaying a warning and producing official results

### Requirement: Canonical Norm packages Setup replaces active area-owned conversion editing
The system SHALL provide confidential norm preparation through the approved kit-first Test Setup journey, not a separate canonical Norm packages Setup destination. The versioned preparation SHALL support the one approved `0–100` final output per aptitude area and its source/applicability/version evidence. After all affected new callers cut over, obsolete area-owned conversion write/readiness/navigation semantics and code-owned glossary/tutorial ownership claims MUST be removed or updated; two competing active conversion editors or permanent route aliases MUST NOT remain. Original result values and necessary original-format history display MUST be preserved without inventing norm-package metadata.

#### Scenario: Existing table workflow moves to approved preparation
- **WHEN** Test Setup is implemented as the canonical preparation journey from the existing Aptitude Area Scoring editor
- **THEN** staff manages prospective conversion definitions there, existing new-path links/readiness use that authority, and old result values remain historical rather than being silently retyped or overwritten

#### Scenario: Missing norms stay distinct from profile readiness
- **WHEN** a verified instrument profile has valid raw-scoring structure but official source-approved conversion data is absent
- **THEN** Setup shows raw/profile readiness separately from the missing conversion prerequisite and normative finalization remains unavailable

#### Scenario: Synthetic package runs only inside protected demo
- **WHEN** an authorized operator uses an immutable synthetic package for a demo-scoped administration whose applicant and profile are also explicitly demo-only
- **THEN** the ordinary conversion Action may snapshot labeled synthetic outputs for demo rehearsal, but the package is rejected for institutional conversion/finalization/release/report/model use regardless of passing software tests

### Requirement: Conversion is isolated to the exam-bound administration
Every conversion request MUST identify the completed exam and resolve its internal ledger and exact administration through scoped foreign-key relationships. It MUST bind exact current raw revisions and approved applicable package/table revisions; numeric identifier equality MUST NOT select an unrelated ledger or administration. Ordinary GET, reload, preview, search, or prefetch MUST NOT convert, select a new package, or mutate conversion state.

#### Scenario: Overlapping exam and ledger identifiers
- **GIVEN** an exam identifier matches an unrelated grading-ledger identifier
- **WHEN** an authorized scorer requests conversion for an eligible administration
- **THEN** conversion uses only the ledger related to that exam and its exact bound administration

#### Scenario: Read does not perform conversion
- **GIVEN** valid retained raw results have no accepted conversion snapshot
- **WHEN** an ordinary read, preview, or prefetch displays the administration
- **THEN** no conversion is created and the raw/conversion revisions remain unchanged

#### Scenario: Direct assessment with no applicable package
- **GIVEN** a Direct Assessment has completed raw work but no approved applicable norm package
- **WHEN** its exam-scoped scoring context is read
- **THEN** required conversion remains visibly awaiting norms without selecting a default or inferring values from the exam identifier

### Requirement: External Direct Assessment finals are not norm conversions
An externally computed Direct Assessment final result MUST retain explicit external-result provenance and remain distinct from raw-result revisions and norm-conversion outputs. A final recorded through the approved direct-final scoring mode is one `0–100` value per required aptitude area; it MUST NOT be treated as a norm-converted output, establish package applicability, or satisfy norm-source evidence requirements. Norm conversion SHALL continue to require exact applicable source-approved data and current raw dependencies; a missing source-approved package remains a separate hold.

#### Scenario: Direct-final output without source-approved norms
- **GIVEN** a Direct Assessment has a valid externally computed `0–100` final result and no applicable source-approved norm data
- **WHEN** norm-conversion eligibility and norm-dependent consumers are evaluated
- **THEN** the external output remains separately attributed, no conversion snapshot is created, and the missing-norm hold remains

#### Scenario: Conversion cannot consume an external final as raw
- **GIVEN** no current raw-result revision exists for a required input and an external direct-final output exists
- **WHEN** a conversion is requested
- **THEN** the request is rejected for missing raw input and does not turn the external final into a norm-derived value
