> SUPERSEDED TARGET, 2026-10-07: The current requirement-checklist and terminal boundary are specified in `admission-clearance-boundary-and-workflow-cohesion/specs/admission-requirement-verification/spec.md`. This enrolled-lock specification remains historical only.

## ADDED Requirements

### Requirement: One Attempt-Scoped Physical Requirement Checklist
The system SHALL derive one frozen, versioned requirement set for each admission attempt from the existing institution-scoped `IntakeRequirement` catalog and its resolved applicant track. The system SHALL NOT create a second requirements catalog, share verified status across attempts, or initialize verification through a GET. Absence of an observation SHALL display as No verification recorded, rather than Verified or Missing. Empty or unresolved applicable requirements SHALL NOT imply clearance.

#### Scenario: Applicable freshman checklist
- **WHEN** authorized staff initializes a freshman attempt's checklist
- **THEN** the system snapshots active all-track and freshman items including their mandatory flags and labels, without copying another applicant's outcomes

#### Scenario: Unknown legacy evidence
- **WHEN** an existing accepted or released attempt has no per-item verification evidence
- **THEN** its checklist shows No verification recorded and is not inferred complete from acceptance, release, grades, upload or a stamp

#### Scenario: Unresolved track or empty catalog
- **WHEN** classification cannot be mapped to an applicable track or the applicable catalog has no mandatory definition
- **THEN** the system shows the configuration/classification reason and refuses to certify document clearance

#### Scenario: Read does not initialize
- **WHEN** staff or an applicant opens a status checker before explicit checklist initialization
- **THEN** the page shows an unverified catalog preview and opening it creates no requirement set or verification row

### Requirement: Attributable Physical Verification History
The system SHALL support physical inspection outcomes Verified, Deficient and Missing, with actor and recording time. Deficient and Missing SHALL have a safe applicant-facing explanation. Corrections SHALL append revisions with a reason and predecessor; a saved upload or encoded field SHALL NOT establish physical verification. Internal custody/reason details SHALL remain scoped to authorized Registrar readers. Optional evidenced observation dates SHALL remain distinct from recording time and SHALL NOT authorize retrospective conduct or score changes.

#### Scenario: Registrar records actual inspection
- **WHEN** authorized Registrar staff inspect an original and save Verified for the current requirement definition
- **THEN** the system records that staff member, item revision and recording time, preserving all previous observations

#### Scenario: Deficient document is replaced
- **WHEN** the applicant returns with an acceptable replacement before final enrollment
- **THEN** authorized staff append Verified to the same attempt checklist and the earlier Deficient outcome and explanation remain historical

#### Scenario: Digital evidence is not physical inspection
- **WHEN** an applicant has encoded a grade or supplied a file but no authorized physical verification was recorded
- **THEN** the physical requirement remains unverified

### Requirement: Pre-Enrollment Write Boundary
The system SHALL permit authorized document recording and correction throughout pre-enrollment, including accepted and enrolling attempts, without reconsidering acceptance or changing frozen selection/results/advice. The system SHALL deny ordinary checklist writes for current final-enrolled attempts and preserve authorized historical reading. Enrollment reversal SHALL NOT automatically reopen a previously enrolled checklist. Dismissed, archived, foreign and retired-practice records SHALL NOT gain write access from the phrase pre-enrollment.

#### Scenario: Accepted applicant submits an outstanding document
- **WHEN** an accepted applicant supplies a real missing document before enrollment
- **THEN** authorized Registrar staff can record its inspection without returning the application to pending

#### Scenario: Correction during enrolling
- **WHEN** the applicant is enrolling but not final enrolled and staff correct a document outcome
- **THEN** the checklist correction is permitted with the required authority/history while the existing enrollment stamp and frozen core facts remain unchanged

#### Scenario: Enrolled applicant remains history-only
- **WHEN** any ordinary record or requirement-set reconciliation request targets a final-enrolled applicant
- **THEN** the HTTP and ordinary Action reject it without ledger mutation and the status checker presents the retained checklist as read-only

#### Scenario: Reversal does not create automatic checklist authority
- **WHEN** final enrollment is reversed using its existing authorized command
- **THEN** earlier document records remain historical and ordinary checklist editing is not restored without a separately approved post-enrollment repair contract

### Requirement: Stage-Specific Mandatory Document Gates
The system SHALL keep application acceptance distinct from document clearance. This cut SHALL preserve existing acceptance and exam-eligibility semantics without introducing an all-documents acceptance/exam gate. Before any new official physical or portal result issuance, starting enrolling, or final enrolled stamp, the ordinary Action SHALL freshly require all applicable mandatory items Verified against the current frozen set. Existing score/roster, exact-document/channel, advice, applicant selection/acknowledgement, PH, quota and signed-paper requirements SHALL remain independently enforced. Retries SHALL NOT create a new gated action from stale preflight evidence.

#### Scenario: Outstanding items do not fabricate clearance at acceptance
- **WHEN** the existing acceptance command succeeds for an otherwise eligible application with outstanding document evidence
- **THEN** the application is accepted but the checker separately shows outstanding requirements and no document-cleared claim

#### Scenario: Mandatory unknown or deficient item blocks new issuance
- **WHEN** official issuance is requested while any mandatory applicable item is unrecorded, Missing or Deficient
- **THEN** the Action rejects the new issuance with specific deficiency reasons and creates no release or delivery-success notification

#### Scenario: Verified documents are necessary but not sufficient
- **WHEN** all mandatory items are Verified but the document is stale, the actor lacks authority, or signed-paper/other stage prerequisites fail
- **THEN** the requested release or enrollment command is still denied for its actual remaining reason

#### Scenario: Optional outstanding item
- **WHEN** a non-mandatory item is outstanding and all mandatory items are Verified
- **THEN** that optional item alone does not block document clearance

#### Scenario: Corrections after issuance preserve past facts
- **WHEN** authorized pre-enrollment staff correct a current outcome to Deficient after a result was issued
- **THEN** subsequent gated writes fail, a review-needed discrepancy is visible, and existing issuance is neither silently retracted nor used to claim current clearance

#### Scenario: Paper-confirmed final program exceeds quota
- **WHEN** Registrar verifies the signed enrollment sheet for an otherwise-valid final enrollment with complete mandatory documents but a full or unconfigured final-program quota
- **THEN** the existing D-090 record-of-truth path records the final program and attributable quota variance without increasing capacity; ordinary applicant-selection quota rejection remains unchanged

### Requirement: Shared Registrar and Own-Applicant Status Views
Application detail and selected Registrar eligibility pages SHALL use the same query/component for the checklist, with outcome, missing-item instructions and stage-specific consequences. Desktop SHALL support a compact side panel; mobile SHALL stack it in reading order. The applicant SHALL receive an own-record read-only version with safe deficiency text and no internal audit/custody details. The checker SHALL distinguish Enrolled, Enrolling and readiness for the requested next action. Registrar payloads SHALL NOT expose private assessment scores or counseling notes.

#### Scenario: Registrar reviews the same items at a later visit
- **WHEN** Registrar opens an accepted applicant at enrollment eligibility
- **THEN** the panel shows the same current checklist and history used at intake rather than a new blank or copied clearance list

#### Scenario: Own applicant sees outstanding evidence
- **WHEN** the applicant opens their portal with unrecorded and deficient items
- **THEN** the page distinguishes Not yet checked from an inspected deficiency and offers only verified instructions, not self-verification controls or invented deadlines

#### Scenario: Authorized read without write grant
- **WHEN** scoped Registrar staff can view a record but cannot verify documents
- **THEN** the panel is read-only and direct write requests are denied

#### Scenario: Failed or stale save
- **WHEN** a verification save fails validation or conflicts with a newer revision
- **THEN** the UI retains the attempted input, explains the failure and requires refreshed review before another successful save

### Requirement: Catalog History and Explicit Reconciliation
Catalog changes SHALL affect future initialized sets without silently changing past evidence. Authorized pre-enrollment reconciliation SHALL show the changed definitions, append a successor set with reason, and require fresh verification for changed definitions. Unchanged evidence MAY be carried only with explicit immutable-definition/provenance linkage. Removal/track change SHALL NOT silently waive requirements. Classification and catalog mismatches SHALL be resolved before enabling gates for the affected group.

#### Scenario: Catalog label or mandatory flag changes
- **WHEN** Setup edits a requirement after an applicant's checklist was initialized
- **THEN** the applicant's existing set and recorded evidence remain explainable under their frozen definitions until explicit reconciliation

#### Scenario: Definition changes during reconciliation
- **WHEN** an authorized reconciliation replaces a previously verified definition
- **THEN** prior evidence remains historical and the changed item requires review rather than automatically becoming Verified

#### Scenario: Applicant classification changes after verification
- **WHEN** an authorized application amendment changes the applicant's resolved track after the old set was verified
- **THEN** the amendment atomically reconciles or marks that set stale, and verification/issuance/enrollment cannot use old-track clearance until reviewed reconciliation supplies the correct successor set with new items unverified

#### Scenario: Classification amendment races with issuance
- **WHEN** classification amendment and result issuance or enrollment race for the same applicant
- **THEN** root-lock serialization ensures the final Action evaluates the current classification/set pairing and cannot certify mismatched evidence

### Requirement: Fresh Authority, Replay and Enrollment Race Safety
The system SHALL use GF-21 capability/resource checks at HTTP and Action boundaries, a dedicated approved verification grant, expected revisions, payload-bound idempotency and append-only audit. Verification, current pointer and receipt SHALL commit atomically. Checklist and enrollment mutations SHALL serialize on the admission-attempt root while retaining established outer mutex/lock order.

#### Scenario: Same command replay
- **WHEN** the same actor retries the same committed key and exact payload
- **THEN** the Action returns the original receipt without a duplicate observation or audit transition

#### Scenario: Reused key with changed payload
- **WHEN** an idempotency key is reused with a different item, outcome or payload
- **THEN** the Action rejects it without modifying evidence

#### Scenario: Concurrent final enrollment and checklist correction
- **WHEN** a final-enrolled stamp and verification correction race for the same attempt
- **THEN** serialization ensures the stamp sees current clearance or the correction is rejected after enrollment; both cannot commit against contradictory state

#### Scenario: Foreign or forged item
- **WHEN** a request supplies an item/set from another attempt, institution or practice set
- **THEN** the scoped Action rejects it without exposing or modifying that record

### Requirement: Non-Fabricating Rollout
Rollout SHALL be additive and SHALL preserve previous documents, releases, program selections, enrollment stamps and audit history. Existing unrecorded evidence SHALL remain unknown. Staff SHALL receive an affected-pre-enrollment preview before new gates are enabled. Rollback SHALL retain collected verification history rather than delete ledger tables or grant an override.

#### Scenario: Existing enrolled history
- **WHEN** the feature is deployed over an already-enrolled record without checklist evidence
- **THEN** it remains enrolled and read-only with evidence-unrecorded wording, without fabricated Verified rows or retroactive reversal

#### Scenario: Existing pre-enrollment case needs verification
- **WHEN** rollout identifies an accepted/released pre-enrollment case with unknown documents
- **THEN** staff can inspect and record actual documents before its next gated write, without erasing existing receipts
