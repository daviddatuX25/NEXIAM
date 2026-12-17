## ADDED Requirements

### Requirement: Exam Materials exposes approved setup destinations only
/setup/exam-materials SHALL expose Answer Sheet, Booklets, OMR Test, and Test Kit management as defined by the `versioned-test-kit-bundle` authority. That bundle supersedes only the former blanket prohibition on Test Kit visibility and the new operational material-selection/readiness clauses. Staff-facing legacy Pair, engine-configuration, and global Setup Dry Run actions or destinations SHALL remain prohibited. OMR Test SHALL be a Setup-owned diagnostic surface and SHALL NOT create or change production captures, paper claims, scores, releases, activation, assignment/submission state, or qualification.

#### Scenario: Authorized staff opens Exam Materials
- **WHEN** the overview loads
- **THEN** it presents Answer Sheet and Booklets authoring, OMR Test, and Test Kit management using the existing low-volume Setup visual grammar, with no legacy Pair, engine-configuration, or global Setup Dry Run action/destination

#### Scenario: OMR Test completes
- **WHEN** staff test recognition and score projection against an explicit diagnostic context
- **THEN** diagnostic evidence may be retained but no production-domain state changes

Only the former blanket prohibition on staff-facing Test Kit visibility is superseded. The legacy Pair, engine-configuration, and global Setup Dry Run prohibitions remain. This limited visibility change does not supersede diagnostic isolation, copy/reproduction/claim safeguards, signed QR verification, or source/physical qualification gates.

### Requirement: New sessions select an accepted Test Kit
For new operational session material selection, the versioned-test-kit-bundle contract supersedes Booklet-only selection and independent component Active choice. Sessions SHALL select an eligible accepted Test Kit; Booklet and Answer Sheet are inherited read-only from its exact pins. Existing frozen session pins remain immutable.

#### Scenario: Select operational materials
- **WHEN** staff create or edit a new draft Exam Session
- **THEN** they select an eligible accepted Test Kit and see its pinned Booklet and Answer Sheet without independent component selectors

#### Scenario: Preserve frozen session materials
- **WHEN** operational kit selection changes after publication
- **THEN** the published session retains its exact immutable kit, Booklet, Answer Sheet, Set, keys, seating, and assignments

The superseded Booklet-only requirement does not alter signed QR resolution, immutable print provenance, duplicate/survivor handling, copy authorization, or append-only claims.


### Requirement: Print issuance SHALL declare a copy policy
Every blank print job and issued blank record SHALL pin either `unique_instance` or `reusable_master`. Both policies SHALL use the existing signed QR format and SHALL retain registered instance, immutable Answer Sheet version, page number/count, signing-key, display-code, and integrity verification. The QR SHALL NOT gain applicant, session, Booklet, Set, or key identity.

#### Scenario: Unique sheets are printed
- **WHEN** staff select unique issued sheets and request quantity N
- **THEN** N independently signed blank instances are rendered and each page permits one ordinary claim

#### Scenario: A photocopy master is printed
- **WHEN** staff select photocopy-compatible and request copies N
- **THEN** one signed reusable master is rendered with N recorded as intended stock and distinct applicant captures may append claims against its pages

### Requirement: Paper claims SHALL be append-only and policy-aware
Every accepted physical use SHALL create an immutable page claim linked to its capture. A unique page SHALL accept one ordinary claim. A reusable-master page MAY accept claims for distinct captures. Reuse SHALL NOT bypass applicant/session material resolution or permit more than one accepted scoring capture for an applicant assignment.

#### Scenario: Unique page is presented twice
- **WHEN** a unique page already has a claim and no valid reproduction authorization remains
- **THEN** the later capture enters the existing duplicate recovery and no score is written

#### Scenario: Reusable master serves different applicants
- **WHEN** valid copies of one reusable master are captured for different eligible applicants
- **THEN** each page use is recorded separately and the published session still supplies the Booklet, seat-derived Set, and frozen key

#### Scenario: Same applicant is captured twice
- **WHEN** any paper policy produces two captures for one applicant assignment
- **THEN** the existing append-only survivor/rejected disposition remains required before scoring

### Requirement: Emergency reproduction SHALL be bounded and audited
Authorized assessment staff MAY grant additional claims against a unique source page for one Exam Session when a replacement must be photocopied. Authorization SHALL name the session, source page, maximum additional claims, reason, actor, expiry, status, and optimistic version. Creation and consumption SHALL be transactional and idempotent. Authorization SHALL never waive QR signature, Answer Sheet/page compatibility, session scope, quantity, lifecycle, applicant eligibility, or one-score rules.

#### Scenario: Mid-exam replacement is authorized
- **WHEN** authorized staff record a reason and bounded quantity for an active session and valid unique source page
- **THEN** later matching duplicate claims consume that allowance and are visibly identified as authorized copies

#### Scenario: Authorization is missing, stale, expired, or exhausted
- **WHEN** another claim attempts to use the unique source page
- **THEN** the claim is blocked as a duplicate and the authorization state remains reconstructable

#### Scenario: Invalid QR is presented with an authorization
- **WHEN** the payload signature is invalid or its Answer Sheet/page differs from the published session
- **THEN** capture is quarantined and the authorization is not consumed

#### Scenario: Copy and claim status remains visible
- **WHEN** staff open Exam Materials or paper history
- **THEN** copy-policy and unresolved-claim statuses derive from authoritative records, while operational kit readiness is derived under the versioned-test-kit-bundle contract
