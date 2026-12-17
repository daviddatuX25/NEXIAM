## ADDED Requirements

### Requirement: A Booklet SHALL select one authoring mode
A draft Booklet SHALL use exactly one mode: `stored_questions` or `answer_keys_only`. Staff SHALL choose the mode at creation, and the system SHALL prevent changing it after questions, keys, generated Sets, finalization, or session use exists.

#### Scenario: Staff creates a stored-question Booklet
- **WHEN** authorized staff enters a Booklet name, selects a matching Answer Sheet, and chooses stored questions
- **THEN** the system creates one draft and presents aptitude areas derived from the Answer Sheet

#### Scenario: Staff creates a key-only Booklet
- **WHEN** authorized staff chooses answer keys only
- **THEN** the system stores no question stem or choices and presents per-Set answer-key groups by aptitude

### Requirement: A matching Answer Sheet SHALL define the Booklet contract
Each Booklet version SHALL reference one immutable Answer Sheet version whose aptitude areas, display order, question counts, and allowed options define valid Booklet content and Sets.

#### Scenario: Exactly one compatible Answer Sheet exists
- **WHEN** staff creates a Booklet and exactly one usable Answer Sheet version exists
- **THEN** the system selects and displays it automatically

#### Scenario: Several Answer Sheets exist
- **WHEN** several usable Answer Sheet versions exist
- **THEN** staff must explicitly select one before content is accepted

#### Scenario: Staff changes the selected Answer Sheet
- **WHEN** an existing draft has content and staff proposes another Answer Sheet
- **THEN** the system checks all aptitude/count/option constraints before committing and preserves the current selection and content on failure

### Requirement: Stored questions SHALL be protected and grouped by aptitude
In stored-question mode, every question SHALL belong to exactly one selected Answer Sheet aptitude area and SHALL contain an encrypted stem, ordered encrypted choices, one allowed correct option, authored order, and a plaintext-free content hash. Plaintext question content SHALL be returned only to actors with the dedicated question-content capability.

#### Scenario: Authorized author opens a Booklet
- **WHEN** the actor has question-content authority
- **THEN** the selected aptitude's decrypted questions are returned through an allowlisted private projection and the access is audited without copying content

#### Scenario: Scanner-only staff opens Exam Materials
- **WHEN** the actor may operate OMR but lacks question-content authority
- **THEN** counts and lifecycle state may be shown but question stems and choices are absent

#### Scenario: Content leaves the application seam
- **WHEN** the system logs, audits, seeds ordinary demo data, or invokes the OMR detector
- **THEN** no plaintext question stem or choice is included

### Requirement: Question authoring SHALL use aptitude-owned groups
The Booklet workspace SHALL derive its aptitude navigation from the selected Answer Sheet and SHALL add/edit questions inside the active aptitude group without requiring area selection on every item.

#### Scenario: Staff adds a Verbal question
- **WHEN** Verbal is the active aptitude group and staff saves a valid question
- **THEN** the question belongs to Verbal and the group's completed count increments

### Requirement: Set generation SHALL shuffle whole items within aptitude areas
Stored-question mode SHALL generate two to four Sets deterministically. Set A SHALL preserve authored order. Sets B/C/D SHALL permute whole question items separately within every aptitude area, preserve counts and area order, keep stem/choices/correct answer together, leave choice order unchanged, derive global positions and keys, and persist generation seeds and hashes.

#### Scenario: Questions A and B exchange positions
- **WHEN** a generated Set orders Question B before Question A
- **THEN** Question B's stem, choices, correct answer, aptitude, and content identity occupy the new position together and the derived key follows that position

#### Scenario: Generation is retried
- **WHEN** the same draft identity, content hashes, Answer Sheet, requested count, and generation version are retried
- **THEN** the same Set ordering and hashes result without duplicate rows

#### Scenario: An aptitude cannot produce a distinct permutation
- **WHEN** an aptitude has fewer distinguishable item orders than requested Sets
- **THEN** the system preserves valid order, identifies the affected aptitude, and never claims a distinct permutation for it

### Requirement: Key-only Booklets SHALL accept complete external Set keys
Key-only mode SHALL support Set A/B/C/D key entry or import grouped by aptitude. Each finalized Set SHALL cover every required Answer Sheet position exactly once with an allowed correct option.

#### Scenario: Imported Set is incomplete
- **WHEN** Set B omits required Numerical positions
- **THEN** finalization is blocked and the interface names the aptitude and missing count

### Requirement: Finalization SHALL freeze a usable Booklet version
`Finalize booklet` SHALL atomically lock and revalidate the draft, require complete compatible Sets, freeze the selected Answer Sheet, content/order/key hashes, Set rows, actor, and timestamp, and make the version selectable by Exam Sessions. It SHALL never generate placeholder questions or answers. Corrections SHALL create a new draft version.

#### Scenario: Complete stored-question Booklet is finalized
- **WHEN** authorized staff finalizes a draft with complete generated Sets and a usable Answer Sheet
- **THEN** the version and Sets become immutable and audit records identify the frozen hashes without plaintext content

#### Scenario: Concurrent autosave races finalization
- **WHEN** finalization receives a stale lock version
- **THEN** it fails without partial state and returns the current version for recovery

### Requirement: Answer Sheet Studio booklet options SHALL remain metadata-only
The canonical Answer Sheet Studio booklet-options request SHALL return only non-key metadata and SHALL NOT include `correct_option_code` or any equivalent answer-key representation for any actor, including actors with key-authoring or scoring authority. Existing ownership and authorization checks still apply. Correct keys SHALL remain available only through the existing separate Booklet workspace under its current authorization: `GUIDANCE_BOOKLET_MANAGE` for key-only authoring and `GUIDANCE_BOOKLET_CONTENT` for stored-question plaintext. This requirement creates no endpoint or permission, does not change those capabilities, and prohibits exposing keys to Xiam.

#### Scenario: Actor retrieves metadata for an owned draft
- **WHEN** an actor authorized for the existing Answer Sheet Studio request retrieves options for a draft Booklet they own
- **THEN** the request returns permitted non-key metadata and omits `correct_option_code` and all equivalent answer-key data

#### Scenario: Another owner's draft is requested
- **WHEN** an actor requests Studio options for a draft Booklet they do not own
- **THEN** the existing ownership authorization denies the request and returns no Booklet metadata or key data

#### Scenario: Missing scoring authority does not authorize key use
- **WHEN** an actor without scoring authority retrieves permitted options for an owned draft and attempts to obtain or use its answer key for scoring
- **THEN** the options response contains no key and the existing scoring authorization denies the scoring operation

#### Scenario: Authorized key-only author uses the existing workspace
- **WHEN** an actor with `GUIDANCE_BOOKLET_MANAGE` opens the existing Booklet workspace for an answer-key-only Booklet
- **THEN** the actor can continue the currently authorized key-only authoring workflow there, while the Studio options request remains key-free

#### Scenario: Stored-question plaintext authority remains separate
- **WHEN** an actor accesses stored-question content in the existing Booklet workspace
- **THEN** plaintext remains governed by the existing `GUIDANCE_BOOKLET_CONTENT` authority, unchanged by the Studio metadata request

#### Scenario: Xiam requests or receives Studio metadata
- **WHEN** Xiam handles or is given the Studio booklet-options response
- **THEN** it receives no answer-key representation and gains no key retrieval path

### Requirement: Session publication SHALL create the internal material snapshot
An Exam Session SHALL select one finalized Booklet. Publication SHALL atomically snapshot its exact Answer Sheet version, Booklet version, included Set identities and answer-key hashes, scoring-policy identity, seating-profile identity, and applicant Set assignments. Staff SHALL NOT create or publish a separate Pair or Exam Kit.

#### Scenario: Checkerboard session uses Sets A and B
- **WHEN** staff publishes a session with a checkerboard seating profile and a finalized Booklet containing A and B
- **THEN** active assignments receive deterministic A/B Set pins and the immutable session material snapshot records both Sets

#### Scenario: Required Set is absent
- **WHEN** the seating profile requires Set D but the selected Booklet lacks Set D
- **THEN** session publication is blocked before assignments or snapshot state change

### Requirement: Scoring SHALL use the exact sheet Set
Each newly captured sheet SHALL pin the Set resolved from its sealed assignment or an audited resolution. Review and scoring SHALL join detections to that Set's key. A mismatch SHALL block scoring. Legacy capture batches lacking Set pins SHALL continue using their existing immutable Booklet key projection.

#### Scenario: Applicant assigned Set B is scanned
- **WHEN** the sheet binds to that applicant
- **THEN** review and scoring use Set B's frozen answer key, not Set A or the latest Booklet draft

#### Scenario: Marked Set conflicts with assignment
- **WHEN** capture evidence identifies a different Set from the sealed assignment
- **THEN** scoring stops and requires an audited Test Administrator resolution

### Requirement: Legacy key fabrication SHALL be removed
No activation or finalization path SHALL create a synthetic cycling answer key for an empty Booklet.

#### Scenario: Legacy activation receives an empty Booklet
- **WHEN** the legacy configuration action is invoked with no authored keys
- **THEN** it fails with a safe completeness error and creates no Pair or answers
