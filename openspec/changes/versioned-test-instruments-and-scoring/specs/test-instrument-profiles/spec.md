## ADDED Requirements

### Requirement: Distinct versioned instrument subtests and constructs
The system SHALL provide institution-scoped named instrument/form profiles with version-owned test sections/subtests, stable item identities, raw metric definitions, required outputs and explicit aptitude-construct mappings. A physical mapping block SHALL NOT be an aptitude construct or a subtest identity. One subtest SHALL support multiple blocks/pages, and a derived raw metric SHALL NOT require an independent answer grid. Existing aptitude identities SHALL remain constructs only where their meaning is verified; shared construct names SHALL NOT imply interchangeable scores.

#### Scenario: One subtest spans two pages
- **WHEN** a versioned profile's subtest is mapped into two blocks on different pages
- **THEN** both blocks reference the same subtest and distinct stable items while retaining their own page-specific geometry

#### Scenario: Composite has no physical section
- **WHEN** an approved profile defines a raw metric as a sum of two component raw metrics
- **THEN** the profile requires those components but does not create another physical item inventory for the composite

### Requirement: Bounded Guidance authoring and immutable approval
The system SHALL permit actors with fresh `guidance.assessment.catalog` authorization and institution/resource scope to draft, edit, approve and retire instrument versions through a list/create/edit/detail workflow. Approval MUST require verified source identity, complete supported scoring/measurement and item contracts, valid required metrics and an acyclic compatible dependency graph. Supported initial rules SHALL be correct-item count, explicit compatible raw-metric sum and approved recorded measurement; executable formulas and unsupported rules/precision SHALL be rejected. Approved versions MUST be immutable and changes MUST create a successor draft. Draft writes MUST use expected revision, exact-payload idempotency and atomic redacted audit.

#### Scenario: Invalid or unverified profile cannot approve
- **WHEN** a draft has missing source evidence, an unsupported rule, duplicate/self/cyclic raw inputs, incompatible units or inconsistent item/raw bounds
- **THEN** approval fails without creating an approved version and displays the specific safe blocking reason

#### Scenario: Approved profile edit and stale draft
- **WHEN** staff attempts to edit an approved revision or saves an outdated draft revision
- **THEN** the system requires a successor draft for the approved revision and rejects the stale draft write without last-write-wins

#### Scenario: Unauthorized profile access
- **WHEN** a Registrar, Proctor, Applicant, Program Head or actor outside the institution requests protected profile authoring
- **THEN** the request is denied without exposing keys, norm contents or unrelated record existence

### Requirement: Exact physical item and key correspondence
The system SHALL bind new template and Booklet/Set contracts to one approved instrument/form version using explicit stable item mappings. Subtest-local printed numbers MAY repeat across subtests but native labels/physical item identities MUST be unique and page-bound. Mapping completeness MUST compare exact item, option, page and key correspondence rather than counts alone. Practice/unscored rows and identity/calibration fields MUST be excluded from scored inventory. Physical coordinate unions MUST NOT span pages. Existing OMR geometry, crop recovery, token support and complete-page/identity/duplicate/source qualification gates MUST remain enforced.

#### Scenario: Equal counts with swapped subtests
- **WHEN** a mapped form contains the expected row count but Vocabulary item 1 is assigned Computation item 1's key identity
- **THEN** compatibility/approval fails rather than treating count equality as a complete scored inventory

#### Scenario: Local numbering restarts
- **WHEN** two subtests both contain printed item 1
- **THEN** their stable item identities remain distinct and the compiled native labels resolve unambiguously to the correct subtest/item

#### Scenario: Missing physical coverage
- **WHEN** a required item is unmapped, duplicated, has mismatched options or references another profile version
- **THEN** production-capable compilation and compatible Booklet finalization are blocked without accepting a partial inventory

### Requirement: Preserve key and Set authority
The system MUST reuse the existing protected Booklet/key authority and submitted assignment's frozen material/Set pins. Approved profile rules SHALL restrict permutations to the corresponding subtest only where permitted by the verified form; fixed-order supplier forms MUST retain exact order. Studio metadata-only Booklet lookup, detector envelopes and AI-safe projections MUST NOT expose keys or expected answers. Selecting an instrument MUST NOT grant Booklet content/key access.

#### Scenario: Fixed-order supplier form
- **WHEN** the approved form disallows item permutation and staff requests generated alternative ordering
- **THEN** Set generation rejects the request and preserves the verified order/key correspondence

#### Scenario: Exact assignment key
- **WHEN** reviewed answers belong to a submitted assignment with a frozen Booklet Set
- **THEN** scoring resolves that exact Set and item map, and rejects a client-selected or mismatched Set

### Requirement: Administration-bound profile and required result set
The system SHALL bind each assessed applicant assignment/unit to one administration with its approved instrument/form, submitted material/key/Set and frozen required raw/output set. New scheduled material publication SHALL pin its profile contract; direct/manual assessment SHALL pin a profile before raw acceptance. Catalog activation or retirement MUST NOT silently alter an existing administration's requirements. Administration identity MUST NOT authorize retakes or combine results across sittings.

#### Scenario: Catalog changes during grading
- **WHEN** another aptitude construct/profile is activated after an administration is bound
- **THEN** the bound administration retains its original required metric/output set

#### Scenario: Cross-sitting composite
- **WHEN** a raw composite is requested using components from two administrations or retakes
- **THEN** the request fails without a partial or combined result

### Requirement: Prospective profile migration and historical preservation
The system MUST preserve historical compiled templates, native labels, keys, Sets, capture/review evidence and recorded result values without reinterpreting them as an OASIS profile. Existing staff drafts MUST NOT be deleted/reset or automatically matched by area names/counts; semantic binding requires explicit reviewed correspondence or a successor draft. Synthetic/demo profiles MUST be explicitly identified and rejected by institutional production activation. Unverified OASIS examples MUST NOT be approved merely because they match supplied counts.

#### Scenario: Retained historical template
- **WHEN** a new instrument profile is approved and authoring defaults change
- **THEN** retained template/key bytes and hashes remain unchanged and historical labels retain their original meaning

#### Scenario: Existing mapped draft
- **WHEN** staff attaches a profile to a mapped draft without confirmed item correspondence
- **THEN** the system preserves geometry, marks the binding incomplete and blocks dependent scoring/proof rather than guessing the mapping

#### Scenario: Synthetic or unverified production profile
- **WHEN** institutional activation is requested for a demo profile or an OASIS draft lacking verified source/scoring evidence
- **THEN** activation is rejected independently of software test or digital-proof success

### Requirement: Minimal Studio UI and separate instrument Setup
The system SHALL retain the existing Answer Sheet Studio canvas, upload/crop, page, bubble geometry, option-token, identity and verification workflow. Its semantic UI SHALL add selected/pinned instrument/form/version context and replace aptitude-based plotting selection with Test section/subtest plus corresponding item/count labels. Guidance Setup SHALL expose Test instruments alongside Aptitude Areas; instrument profiles SHALL define test structure and supported scoring relationships, not another stored-question/key catalog. Booklet question content and keys MUST remain in their existing protected workspace.

#### Scenario: Plot a profile subtest without changing geometry tools
- **WHEN** staff selects an approved instrument/form version and plots a Vocabulary block
- **THEN** the block binds Vocabulary items and displays its profile-derived labels/count while the existing page/crop/position/resize/tilt/options tools remain available and derived constructs are not plot targets

#### Scenario: Profile does not expose a second question bank
- **WHEN** staff opens a Test instruments profile from Setup
- **THEN** it presents subtests, item inventory and raw metric relationships without duplicating protected Booklet question content or granting key access

#### Scenario: Protected synthetic demo lifecycle
- **WHEN** an authorized Guidance operator uses the named protected demo fixture with a demo applicant and demo-scoped assignment
- **THEN** ordinary fresh-authorized Actions may execute the fixture's approval-like, binding, raw, synthetic conversion, and finalization lifecycle for software rehearsal, while server-enforced demo provenance rejects institutional applicants, scheduled institutional rosters, publication, release, report/model evidence, and any attempt to relabel the fixture

#### Scenario: OASIS catalog metadata is not an eligible profile
- **WHEN** the public OASIS product metadata is entered without authorized manual/form/key/procedure/scoring/norm/rights evidence
- **THEN** it remains a distinctly named unapproved draft with zero institutional eligibility; no hypothesized counts, subtest mapping, composite, procedure, or norm may be treated as verified
### Requirement: Direct Assessment profiles distinguish no-paper manual use from held paper use
A Direct Assessment profile binding MUST identify whether the administration is no-paper/manual-only or uses explicitly accepted paper material. A no-paper binding MUST contain no paper, seat, Set, kit, manifest, receipt, or capture pins and MUST permit only the separately authorized manual-source raw path. A paper-backed Direct Assessment MUST remain held until exact accepted profile/material pins and applicable physical/source evidence exist; choosing a profile alone MUST NOT qualify paper. Existing production activation, OMR qualification, source/right, Booklet, and material-integrity gates remain unchanged.

#### Scenario: Protected no-paper synthetic profile
- **GIVEN** an authorized operator binds a protected synthetic Direct Assessment using a valid synthetic profile
- **WHEN** the binding is committed for a no-paper rehearsal
- **THEN** it contains no paper or physical-material pins, remains explicitly synthetic, and cannot be used for institutional activation or release

#### Scenario: Paper selection without accepted evidence
- **GIVEN** a Direct Assessment selects a profile but lacks accepted kit, manifest, receipt, seat, or applicable paper-source evidence
- **WHEN** staff attempts to use paper scoring or OMR
- **THEN** the paper path remains held and no material qualification is inferred from the profile selection

#### Scenario: Exam navigation cannot alter profile or procedure
- **GIVEN** a scorer opens an exam-based route whose numeric identifier overlaps another ledger or profile-related record
- **WHEN** the scorer reads or submits an assessment
- **THEN** the server resolves the exact exam-bound administration and cannot change its frozen digest, procedure, or profile through route identity or a cross-sitting composite

#### Scenario: Historical suspect paper pins
- **GIVEN** a historical binding has mismatched or otherwise suspect paper/material pins
- **WHEN** a new profile or no-paper Direct Assessment workflow is introduced
- **THEN** the historical binding is preserved and held for explicit reviewed disposition, never automatically adopted, relabeled no-paper, or rehashed to match
