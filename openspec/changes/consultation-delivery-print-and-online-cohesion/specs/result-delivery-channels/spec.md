# result-delivery-channels Specification

## ADDED Requirements

### Requirement: Attributable Multi-Channel Result Issuance
The system SHALL track official result sheet distribution through an attributable multi-channel issuance ledger in `ResultRelease`. Each issuance record SHALL specify an explicit channel (`physical`, `portal`, `email`), the targeted `result_document_id`, the authorizing actor, timestamp, and command idempotency key. A single document may have distinct concurrent issuance receipts across multiple channels.

#### Scenario: Portal issuance grants digital availability
- **WHEN** authorized staff issues a finalized result document via the `portal` channel
- **THEN** the system creates an immutable release record with `channel=portal` linked to the current document ID, making the document available for applicant download without asserting physical printing or physical handover.

#### Scenario: Multiple channels operate independently
- **WHEN** an applicant has both a `portal` issuance and later receives physical sheet handover
- **THEN** both release records coexist as valid historical receipts for that document without overwriting each other.

#### Scenario: Issuing a superseded document is rejected
- **WHEN** staff attempts to issue a `ResultDocument` that does not match the attempt's `current_result_document_id`
- **THEN** the system rejects the command with a document supersession conflict error.

### Requirement: Physical Result Handover Attestation
Physical result delivery SHALL require: (1) confirmed current physical printing of the document, (2) a recorded consultation decision receipt for the attempt, and (3) explicit staff attestation of handover. Staff attestation SHALL be recorded on the result-sheet delivery interface, not within the counseling decision modal.

#### Scenario: Physical delivery succeeds with valid prerequisites
- **WHEN** staff submits a physical delivery command for an attempt with a currently confirmed printed document and an existing recorded consultation decision
- **THEN** the system appends a release record with `channel=physical`, links the specific print receipt ID and consultation encounter ID, and marks the paper as officially delivered.

#### Scenario: Physical delivery rejected without prior consultation decision
- **WHEN** staff attempts physical delivery of a printed document for an attempt with no recorded consultation decision
- **THEN** the system rejects the command with an unconsulted prerequisite error.

#### Scenario: Physical delivery rejected without current print confirmation
- **WHEN** staff attempts physical delivery for an attempt where the current document has zero valid print receipts
- **THEN** the system rejects the command with an unprinted document error.

#### Scenario: Online consultation candidate may receive physical paper handover later
- **WHEN** an applicant who completed an online consultation visits the guidance office in person to collect their physical paper
- **THEN** staff confirms physical print (if not already printed) and records physical delivery linking the prior online consultation encounter, without requiring a second consultation.

### Requirement: Authenticated Portal Access Control
Applicant access to official result documents via the portal or API SHALL require active authentication matching the owning `ApplicantIdentity`, cycle validity, and an effective `portal` channel release record for the attempt's current document.

#### Scenario: Unreleased applicant denied portal result download
- **WHEN** an authenticated applicant attempts to download their result document before `portal` channel issuance has occurred
- **THEN** the system denies access with HTTP 403 Forbidden.

#### Scenario: Cross-applicant result retrieval blocked
- **WHEN** an authenticated applicant attempts to retrieve or download a result document belonging to another applicant's attempt
- **THEN** the system rejects the request with HTTP 403 Forbidden.

#### Scenario: Portal issuance grants download of exact current artifact
- **WHEN** an authenticated applicant requests their result download after portal issuance
- **THEN** the system serves the official PDF artifact matching the manifest checksum without exposing private storage URLs.

### Requirement: Retraction and Delivery Provenance
Authorized staff may retract a delivery channel with a mandatory reason. Retracting portal issuance SHALL immediately terminate applicant access to download that document while preserving the historical audit trail. Retraction SHALL not erase physical handover history or claim an already-sent physical paper was un-handed.

#### Scenario: Retracting portal release fences applicant downloads
- **WHEN** staff retracts a portal release due to an audited clerical review
- **THEN** the system appends a retraction record referencing the original release, and subsequent applicant download requests return HTTP 403 Forbidden.

#### Scenario: Retracting portal access preserves physical delivery receipts
- **WHEN** an attempt has both physical and portal releases and staff retracts the portal release
- **THEN** the physical release receipt remains valid and historically true.

### Requirement: Confirmed F2F Release Day Automatically Provides a Portal Copy
After a committed, freshly authorized F2F Release Day approve, modify, override or refer decision, the system SHALL prepare and issue the exact current finalized result document to the applicant portal. The founder-approved referral correction in `academic-referral-review-and-messaging-cohesion` design §13 extends the 2026-10-19 automation to refer only; Defer remains excluded. Physical handover SHALL remain separate and explicit. The publication receipt SHALL pin the decision, encounter, document and authorizing actor; retries SHALL not duplicate receipts or revive retracted access.

#### Scenario: Completed Release Day with ready PDF
- **GIVEN** an accepted applicant has a current prepared result and a verified private PDF
- **WHEN** the counselor commits a confirmed F2F Release Day decision
- **THEN** the ordinary issuance authority SHALL record portal availability for that exact artifact without another manual publication step or inferred physical handover

#### Scenario: PDF preparation finishes after the decision
- **GIVEN** the current result is prepared but its PDF is pending
- **WHEN** the confirmed F2F decision commits
- **THEN** durable after-commit work SHALL render the frozen document and issue the verified artifact when ready
- **AND** applicant Home completion SHALL remain independent from PDF preparation; My Results SHALL truthfully show preparation until download is actually available

#### Scenario: Delayed work loses its authority
- **WHEN** the document or decision is superseded, the latest outcome is defer, the encounter is not eligible, the issuing actor loses authority, or portal access is retracted
- **THEN** delayed preparation/issuance SHALL not publish stale results or resurrect withdrawn access

#### Scenario: Download and print use the official issued artifact
- **WHEN** the owning authenticated applicant downloads or prints an available result
- **THEN** the response SHALL contain the exact verified stored PDF, not a new rendering from live scores or the current active template
- **AND** missing, corrupt, foreign, physical-only, superseded and withdrawn artifacts SHALL remain unavailable

#### Scenario: Existing completed records need bounded repair
- **WHEN** authorized staff deliberately reconciles a named historical completed F2F case
- **THEN** the same ordinary portal-copy action SHALL enforce current evidence and retraction checks; no GET or deployment SHALL mass-publish historical records

#### Scenario: Referral outcome retains unresolved academic work
- **WHEN** a completed F2F refer decision initiates current-document portal issuance
- **THEN** the receiving program's effective unresolved referral SHALL authorize bounded academic review before delivery finishes
- **AND** actual successful issuance SHALL unlock the applicant's decision-bound portal artifact without resolving the follow-up, granting clearance or extending the legacy physical-only access fallback


### Requirement: Applicant Release Day Is a Safe Status and Next-Step Surface
The own-applicant Release Day page SHALL render independently of whether an online encounter exists. Appointment facts, approved completion, result PDF availability and navigation to preparation/unavailable status SHALL remain distinct. A missing model import, absent session or unavailable media integration SHALL not be handled by fabricating completion, availability or a join link.

#### Scenario: Ordinary F2F applicant opens Release Day without an online encounter
- **WHEN** the authenticated owning applicant opens `/applicant/release-day`
- **THEN** the page SHALL render appointment/completion and legal next steps without HTTP500 or online-call dependency failure

#### Scenario: Completed applicant opens a preparing or unavailable result
- **WHEN** the approved encounter is complete but the PDF is pending, failed or withdrawn
- **THEN** the page MAY provide a My Results status link but SHALL NOT label the PDF as available/downloadable until actual safe portal access is true

#### Scenario: Latest outcome requires follow-up
- **WHEN** a newer recorded decision is defer or refer
- **THEN** the page SHALL not retain approved completion from an older decision or imply that an appointment alone completes Release Day


### Requirement: Recorded Recommendations and Applicant Confirmation Are Presented Honestly
The connected Release Day surfaces SHALL distinguish counselor approval, Guidance's recorded program pool/default, applicant acknowledgement and actual PDF availability. An existing recorded decision SHALL not fabricate missing publication, a second allowed program or applicant confirmation. Existing D-090 selection/quota authority remains unchanged.

#### Scenario: Guidance records one allowed program
- **WHEN** the current recorded pool contains one program and a pending Guidance default
- **THEN** applicant Program Choice SHALL show the recommendation and its true confirmation state without a Choose another program panel
- **AND** any applicant confirmation SHALL remain an explicit attributable action under the ordinary guards, not automatic acknowledgement inferred from the counselor decision

#### Scenario: Guidance records multiple allowed options
- **WHEN** the current pool contains multiple real effective options and the existing selection guards permit a change
- **THEN** Program Choice SHALL offer only those recorded alternatives through the existing select/transfer action, without inventing preference/model-derived options

#### Scenario: Counselor intentionally adds an option
- **WHEN** the counselor opens Record Decision
- **THEN** the modal SHALL make the primary recommendation and optional allowed alternatives discoverable before the long catalog/notes
- **AND** adding an alternative SHALL require deliberate program selection rather than silently selecting the first unused catalog program
- **AND** revisiting a recorded pool SHALL not silently discard saved alternatives merely by opening and submitting the dialog

#### Scenario: No recommendation or unavailable action
- **WHEN** there is no recorded pool, the newest decision requires follow-up, release prerequisites are missing, or the record is locked
- **THEN** the page SHALL state the actual waiting/read-only condition and SHALL not advertise a selection or confirmation mutation that the existing server guard predictably rejects

