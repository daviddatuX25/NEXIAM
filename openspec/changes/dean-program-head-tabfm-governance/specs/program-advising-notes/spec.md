# Program Advising Sticky Notes

## ADDED Requirements

### Requirement: GF-GOV-AN-001 — Many Scoped Sticky Notes and Independent Revisions

The system MUST maintain multiple short advising notes per institution/program/academic year, each with an independent note ID, immutable audience (`program` or `private`), current draft version, sharing state and immutable revision/publication history. These are program advice, not applicant-private counseling notes or governance messages. Every note and revision MUST bind one valid program and year in the actor's institution; applicant IDs MUST NOT substitute for scope. Current Guidance/designated Test Administrators, current explicit department-owning Deans and explicitly assigned Program Heads MAY create/edit within operation capabilities and scope. Department membership alone MUST NOT confer Dean authority. Active or explicitly planned configuration MUST NOT be disabled solely by a passed close date; genuinely archived years remain read-only.

Existing notes remain `program`; new notes default to `program` and may be explicitly marked `private` before first save. Audience cannot change in place. `program` notes are visible to currently authorized program/year staff. A private note is visible only to its stable creating user while that user also retains current scope and operation authority. Owner departure, reassignment or revocation grants no takeover/bypass. Object visibility MUST be applied before list/count/search/detail/history, edit, restore, copy/share/retract, consultation projection and receipt replay. Private notes MUST NOT publish directly. Staff advice from a private note requires an explicit exact-reviewed copy into a distinct program-audience note; that copy excludes private earlier revisions and hides private source lineage from staff-copy readers. A cross-year copy remains private unless explicitly created as a staff copy.

Each accepted edit MUST require expected note version and an actor/command/note/scope/payload-bound idempotency key; human reason is OPTIONAL. Omitted, null or blank reason MUST normalize to `''`; supplied nonblank reason bytes remain unchanged. First creation MUST use version 0. Concurrent changes MUST serialize per note and reject stale versions while preserving input. Revisions MUST preserve actor, timestamp, before/after content, normalized reason, predecessor and receipt. Different notes MUST NOT share a mutable version counter or overwrite each other. Draft saving MUST NOT share a note or mutate benchmark, applicant, quota, decision, release or enrollment state.

#### Scenario: Two notes belong to the same program and year
- **GIVEN** an authorized editor has one note in program P/year C
- **WHEN** the editor explicitly creates another note at version zero
- **THEN** it receives a separate note identity and revision history in the same scope
- **AND** editing either note leaves the other's content, draft and published revision unchanged

#### Scenario: Existing single note migrates without losing evidence
- **GIVEN** the previous program/year aggregate has revisions, publication history or consultation usages
- **WHEN** the many-note migration is applied
- **THEN** it retains the existing note ID, revision/publication/usage IDs, content and authorship as one board note
- **AND** no history is flattened, source body split by guess, private case copied, or linked usage re-pointed

#### Scenario: Active-year notes remain editable after a calendar date
- **GIVEN** the year is still active or explicitly planned and the editor retains capability and program scope
- **WHEN** a calendar/admission closing date passes
- **THEN** configuration editing remains available without weakening intake or truly archived-year protections

#### Scenario: Archived year permits authorized reads but rejects new changes
- **WHEN** an actor reads archived note history or attempts create/edit/share/retract/restore/copy-into in a genuinely archived year
- **THEN** authorized history remains readable and mutation is rejected without reopening or silently changing the year

#### Scenario: Stale or revoked edit retains input without disclosure
- **GIVEN** another editor commits first, or the actor's staff/assignment/department/capability is revoked
- **WHEN** a write or exact-key replay reaches the Action
- **THEN** current scope and version are rechecked and the stale/unauthorized action is denied without overwriting content or disclosing protected receipts
- **AND** the editor's submitted text remains available for correction

### Requirement: GF-GOV-AN-002 — Scoped Exact-Revision Sharing and Retraction

Guidance/designated TA, current department-owning Dean and assigned PH MUST be able to share/publish, retract and restore notes only with current operation capability, immutable audience and permitted program scope; no mandatory counselor approval is required for another authorized editor. Sharing MUST identify an exact reviewed note/revision/year and expected version, not whatever is latest. Retraction MUST identify the current publication it retracts. Human reason is optional; absent/null/blank normalizes to `''`, while supplied nonblank bytes are preserved. Each command MUST append actor/event/version/time and payload-bound receipts, retain immutable history, freshly authorize before replay disclosure and remain independent of benchmark live-use and admission decisions. Private notes MUST NOT publish directly; explicit reviewed copy to a distinct program-audience note is the only path to staff advice. An editor MAY revise a note while its prior shared revision remains available; only explicit sharing changes the current shared revision.

#### Scenario: Scoped editor shares a reviewed note
- **GIVEN** a current authorized Guidance/TA, Dean or PH reviews an exact permitted note revision
- **WHEN** the actor explicitly shares it with the exact version and replay key, with omitted/null/blank reason accepted as `''`
- **THEN** that exact revision becomes current shared advice for its program/year
- **AND** no benchmark, applicant, quota, release, enrollment or message state is changed

#### Scenario: Ownership of one program does not permit another note
- **GIVEN** an editor is authorized for program P but not Q
- **WHEN** the actor forges a Q note/revision/publication ID or replays a revoked receipt
- **THEN** direct Action and HTTP paths deny without protected content or mutation

#### Scenario: Note changes while sharing is reviewed
- **GIVEN** the reviewed revision, expected version or current publication changes
- **WHEN** sharing or retraction is submitted
- **THEN** it conflicts and requires a new exact review instead of sharing a different revision

#### Scenario: Unshare and revert retain history
- **WHEN** an authorized editor retracts a current shared revision or restores a historical revision
- **THEN** retraction removes only that note from current advice, while restore appends a new draft referencing the old revision
- **AND** any subsequent sharing is explicit; old publications and consultation usages remain unchanged

#### Scenario: Replay returns the original sharing receipt
- **WHEN** a currently authorized actor repeats the identical sharing/retraction command and key
- **THEN** the original receipt returns without duplicate publication or audit
- **AND** changed payload or revoked scope conflicts/denies before disclosure

### Requirement: GF-GOV-AN-003 — Eligible Shared Notes in Existing Consultation

The existing `admission-support.show` route, consultation layout, decision controls and mobile navigation MUST remain intact. Its relevant advising area MUST project all current shared notes for the applicant's matching program/year only when the current actor's capability and protected case relationship allow them. The projection MUST expose exact note/revision/publication identity, source program/year, author/publisher/time and an authorized details action. Drafts, unshared notes, other-program notes and discussion messages MUST NOT become consultation advice. Each recorded use MUST pin the exact note/revision/publication and case scope; later edits, reverts or unsharing MUST NOT rewrite prior receipts. Notes MUST NOT enact clearance, bridging, admission, selection, quota or enrollment changes by themselves.

#### Scenario: Several shared notes appear without replacing the consultation workspace
- **GIVEN** two notes are currently shared for the case's program/year and another remains a draft
- **WHEN** an authorized consultation actor opens the case
- **THEN** the relevant notes area displays the two current shared revisions and excludes the draft
- **AND** all existing consultation controls and case data boundaries remain unchanged

#### Scenario: Used note remains historically attributable after a revert
- **GIVEN** a consultation records using note N/revision R/publication U
- **WHEN** N is edited, restored, re-shared or unshared later
- **THEN** the recorded use still identifies R/U and original content provenance
- **AND** future eligible cases may see the new current shared revision

#### Scenario: Private counseling content is not a sticky note
- **WHEN** an actor opens the program board or a case with a restricted Tier A/Tier B relationship
- **THEN** applicant-private clinical/counseling notes are not copied to the board or exposed by program membership
- **AND** cross-program notes/private threads remain filtered before serialization

### Requirement: GF-GOV-AN-004 — Explicit Note Copy to Another Year

Copy MUST name the exact source note/revision and exact authorized target program/year and stable payload-bound receipt, and verify current source read and target create authority; human reason is optional and absent/null/blank normalizes to `''`. Copying into an active or explicitly planned year MUST create a separate target note/draft at version zero with source provenance; it MUST NOT overwrite a sibling note, automatically share content, silently roll a year forward, or mutate the source. Exact replay MUST return the original target note rather than creating duplicates. A private source copied as staff advice MUST be explicitly reviewed and create a distinct `program` audience note; private earlier revisions and their content MUST NOT be copied, and source lineage MUST NOT disclose private history to staff-copy readers. Otherwise, copying to another year preserves private owner/audience. An explicit copy to an already-existing note is a separate versioned edit and MUST name that note's identity/version; merely finding another note in the same program/year MUST NOT make it the target.

#### Scenario: Copy creates a separate draft even when the target board has notes
- **GIVEN** an authorized target program/year already has note A
- **WHEN** an exact source revision is copied as a new note
- **THEN** the board gains note B with source provenance and an independent version-zero creation
- **AND** A and the source remain unchanged and B is not shared automatically

#### Scenario: Copy replay is identity-bound
- **WHEN** an actor repeats an identical copy key or changes its source/target/content under that key
- **THEN** exact replay returns the same target note, while changed payload conflicts without another note

#### Scenario: Unauthorized or archived copy target is denied
- **WHEN** source read, target create scope, program/year binding or target lifecycle is invalid
- **THEN** the command denies without source disclosure, target mutation or silent year substitution

### Requirement: GF-GOV-AN-005 — Consistent Authority, Concurrency and Audit

Every board read/count, note read, edit, share, unshare, restore, copy and recorded use MUST apply current GF-21 operation authority plus institution/program/year/note/revision/publication relationships. Frontend role labels, visible buttons, cached actor objects or discussion membership MUST NOT grant authority. Mutation/replay/audit MUST be atomic and append-only; audit failure MUST roll back state and a changed-payload key MUST conflict. Restoring a prior version changes future draft content rather than erasing history or recalling earlier advice. Role/scope/version/error feedback MUST preserve unsaved input and reveal no unauthorized content or counts.

#### Scenario: Direct Action and HTTP have the same boundary
- **WHEN** a client forges another note's scope or a stale/preloaded actor retries an operation
- **THEN** both adapters deny consistently before mutation or protected disclosure

#### Scenario: Failed audit produces no successful note change
- **WHEN** required audit persistence fails during edit/share/restore/copy
- **THEN** the transaction creates no new current version/publication/receipt or unrelated state

### Requirement: GF-GOV-AN-006 — Sticky Board With Progressive Disclosure

Advising notes MUST render within canonical Decision Support's `Advising Notes` tab as many short note cards, with scoped search when notes exist and one New note action. A note may have an optional short heading, but MUST NOT require a long document title/editor hierarchy. An authorized empty board MUST show one keyboard-accessible sticky-shaped Add note button; a read-only empty board MUST show a concise non-actionable empty state. Opening a new editor MUST remain local state until Save creates a note and permits an explicit audience selection before first save, defaulting to `program`. Loading, denied, unavailable/error and search-no-results MUST remain distinct from successfully empty. History opens on demand without discarding text or its concurrency base. Sharing controls MUST be labelled `Share saved version for consultation` and `Stop sharing for consultation`, retain exact-revision confirmation, and remain separately authorized; copy/restore are secondary actions. A routine human reason field MUST NOT be required or shown; all five note mutations accept omitted reason under GF-GOV-AN-007. Mobile MUST use a readable single column. Tab cues MUST distinguish visible no-notes, draft-only and shared states using authorized audience-filtered counts; inaccessible private objects MUST NOT affect counts/search. Optional advice does not block benchmark editing. Benchmark publication restrictions MUST NOT restrict independently authorized note sharing.

#### Scenario: Edit one sticky note without a wall of history controls
- **GIVEN** the selected program board has several notes
- **WHEN** the editor opens one card
- **THEN** only that note's content and necessary Save/Cancel controls appear, with its history available on demand
- **AND** navigation/conflict/error paths preserve unsaved text

#### Scenario: Empty and draft-only cues are honest
- **WHEN** the scope has zero notes or only unshared drafts
- **THEN** the tab/board uses a neutral no-notes cue or a drafts cue respectively
- **AND** it does not invent advice, count inaccessible notes, or display an admission-blocking warning

#### Scenario: Discussion and notes do not enact decisions
- **WHEN** a staff message or sticky note says an applicant or benchmark is approved
- **THEN** it remains text and cannot change publication, live benchmark use, admissions, pools, quotas, release or enrollment without its separately authorized explicit command

#### Scenario: Empty sticky affordance does not create a record
- **GIVEN** a successful scoped board query returns no notes and the actor may create
- **WHEN** Add note is activated or its new editor is cancelled
- **THEN** the board presents one accessible sticky-shaped affordance and opening/cancellation creates no persistent note/revision/publication
- **AND** ordinary Save creates an independent note under the expected-version/replay/audit contract, with audience fixed by the first-save choice and omitted human reason normalized to `''`

#### Scenario: Error and search-empty are not a no-notes creation state
- **GIVEN** loading, unavailable/denied data or an existing board with no search matches
- **WHEN** the board renders
- **THEN** it identifies that actual state rather than claiming zero notes or substituting the successfully empty-board affordance
- **AND** read-only users never receive a creation action and inaccessible counts are not disclosed

#### Scenario: History and incoming details preserve a dirty note base
- **GIVEN** a selected note has unsaved text and another actor creates a newer revision
- **WHEN** its History icon opens or an accepted detail refresh arrives
- **THEN** the editor retains its text and original expected version, identifies the newer revision separately and requires explicit reconciliation before a conflicting save
- **AND** History/Copy/Restore does not reset the note, replace its identity or masquerade as a pending command retry

#### Scenario: Benchmark publication restriction does not revoke note sharing
- **GIVEN** a PH/Dean may edit/share an exact scoped note but cannot publish benchmarks
- **WHEN** the note's Share or History controls render or the exact note-sharing command executes
- **THEN** independently permitted note actions remain available under GF-GOV-AN-002, with text/accessibility and current scope/revision checks
- **AND** no benchmark publication, activation or applicant decision is performed


### Requirement: GF-GOV-AN-007 — Optional Note Reason and Immutable Audience
All five note mutations—draft save/create, share, restore, copy and retract—MUST accept omitted, null or blank human reason and normalize it to `''` under existing non-null storage. Supplied nonblank reason bytes, existing receipts and factual actor/event/version/time audit MUST be preserved. This does not relax expected-version, exact-revision, scope, transaction, audit or payload-bound replay rules. Benchmark and quota reasons remain mandatory. New notes default to `program` but may choose `private` before first save; audience is immutable thereafter. Existing notes remain `program`. Private audience visibility requires both stable creator ownership and current scope/operation authority and MUST constrain list/count/search/detail/history and every direct/HTTP read, write, replay, copy/share and consultation projection before protected content or receipts are disclosed. Private notes cannot publish directly. Explicit staff copy MUST create a distinct program note from the exact reviewed revision without private prior revisions or source-history disclosure. Copying to another year otherwise preserves private audience/ownership. No audience mutation, recipient ACL or owner-takeover bypass is permitted.

#### Scenario: Omitted reason preserves all five mutation contracts
- **GIVEN** a currently authorized editor performs each note mutation with omitted, null or blank reason, expected version and a stable payload-bound key
- **WHEN** create/save, share, restore, copy or retract commits
- **THEN** the stored reason is `''` and actor/event/version/time audit and receipt remain atomic and factual
- **AND** a nonblank reason remains byte-for-byte unchanged, while stale versions and changed-payload retries still conflict

#### Scenario: Program and private audience are selected only at creation
- **GIVEN** an authorized user creates a note and selects the default `program` or explicit `private` audience before first save
- **WHEN** the first version commits
- **THEN** audience is fixed for that note and existing notes remain `program`
- **AND** no edit/share command can convert an existing note's audience

#### Scenario: Private note is isolated across object and receipt surfaces
- **GIVEN** another staff member knows a private note identifier, receipt, query string or source lineage
- **WHEN** the staff member lists, counts, searches, opens history/details, edits, restores, copies, shares, replays or requests consultation projection
- **THEN** the private note, counts, content and protected receipt/source history are not disclosed
- **AND** the creator also loses access immediately when current scope/operation authority is revoked

#### Scenario: Private note becomes staff advice only by explicit reviewed copy
- **GIVEN** the private owner selects an exact private revision and explicitly requests a program-audience copy
- **WHEN** the copy succeeds into a distinct target note
- **THEN** only the selected reviewed revision's content is copied; private earlier revisions and source lineage are not exposed to program readers
- **AND** the source remains private, the target is separately versioned, and no publication occurs implicitly

#### Scenario: Private cross-year copy remains private by default
- **GIVEN** an owner copies a private note to another authorized year without selecting staff-copy intent
- **WHEN** the target note is created
- **THEN** ownership and private audience are preserved and no other staff can read or publish it
