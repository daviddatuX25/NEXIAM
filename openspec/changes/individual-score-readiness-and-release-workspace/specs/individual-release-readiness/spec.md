## ADDED Requirements

### Requirement: Individual scoring completeness is independent of batch closure
The system SHALL derive complete, valid, current scoring for the exact authorized applicant sitting independently of the grading session's Open, Review or Finalized status. It MUST require all nonempty declared required metric/output requirements and current provenance/dependency checks for the supported raw-converted or external-final route. A saved row, raw completeness without required conversion, or binding-state label alone MUST NOT establish readiness. Existing finalized individual snapshots SHALL remain valid without reinterpretation against another sitting or live norms.

#### Scenario: Only one examinee in an open batch is complete
- **GIVEN** accepted applicants A and B share an open grading session, A has complete valid current individual scores and B is incomplete
- **WHEN** staff opens the Release Day scheduling waitlist
- **THEN** A SHALL appear as individually scored and eligible for applicable scheduling and B SHALL show the actual scoring blocker
- **AND** neither the batch nor B SHALL be finalized merely because A is eligible

#### Scenario: Incomplete or stale evidence is rejected
- **WHEN** an applicant has missing required outputs, pending required conversion, stale raw dependencies, unresolved required review, invalid external provenance or evidence from a different sitting
- **THEN** the applicant SHALL NOT qualify as individually scoring-ready
- **AND** the projection SHALL identify the real blocker rather than require unrelated examinees to finish

#### Scenario: Supported external final scores need no invented raw scores
- **WHEN** the exact bound profile permits external finals and all required declared typed outputs and attributable provenance are valid and current
- **THEN** the individual SHALL qualify without fabricated raw revisions, local norm conversion or batch finalization

### Requirement: Scheduling uses individual readiness without freezing scores
Existing authorized manual, bulk and applicant booking paths SHALL permit individually scoring-ready accepted applicants before batch finalization without requiring a prepared document or print receipt. Existing scope, relationship, session mode, terminal state, capacity, uniqueness, version and idempotency rules SHALL remain. Scheduling alone MUST NOT freeze the individual's scoring.

#### Scenario: Manual assignment and applicant booking while the batch is open
- **GIVEN** an individually scored accepted applicant and an otherwise eligible permitted session with capacity
- **WHEN** an authorized staff assignment or permitted applicant booking commits
- **THEN** the applicant SHALL receive the ordinary attributable appointment without changing batch status or creating a result document, print receipt or result release

#### Scenario: Bulk assignment rejects incomplete candidates
- **WHEN** a reviewed bulk scheduling operation contains candidates whose individual scoring is no longer complete
- **THEN** commit SHALL freshly enforce eligibility and existing atomic/conflict policy without placing invalid candidates or exceeding capacity

#### Scenario: Unfrozen scoring changes after scheduling
- **GIVEN** an appointment already exists but Prepare has not frozen the individual's scores
- **WHEN** an authorized score correction makes that applicant incomplete or stale
- **THEN** the appointment/history/capacity hold SHALL remain with a visible scoring blocker
- **AND** preparation and issuance SHALL be blocked until valid completeness is restored, without silent cancellation or fabricated release notification

### Requirement: Successful Prepare atomically freezes the individual
The existing Prepare operation SHALL validate and lock the exact current individual evidence, create or reuse an immutable AssessmentResultSet, render/store a current prepared result document and freeze the individual assessment in one attributable transaction. It SHALL NOT require whole-session finalization or an extra individual Finalize action. Same-input replay MUST NOT duplicate snapshots, ready documents or audit effects. Preparation MUST NOT finalize other examinees or the grading batch.

#### Scenario: Prepare one complete applicant before the batch finishes
- **GIVEN** applicant A is complete and applicant B remains incomplete in the same open batch
- **WHEN** an authorized staff member successfully prepares A's document using a usable template
- **THEN** A SHALL have one exact frozen score snapshot and current prepared document while B and batch grading remain unfinished

#### Scenario: Preparation fails before commit
- **WHEN** validation, rendering, storage or mandatory audit fails during preparation
- **THEN** no new individual freeze, ready document, result snapshot or current-document pointer change SHALL commit
- **AND** an earlier successful freeze/document SHALL NOT be undone

#### Scenario: Repeated preparation reuses identical evidence
- **WHEN** the same preparation is repeated or retried with unchanged exact scoring and template inputs
- **THEN** it SHALL reuse the same individual result snapshot and equivalent current document without duplicate committed effects

#### Scenario: Print job failure does not thaw a prepared individual
- **GIVEN** Prepare already succeeded
- **WHEN** later PDF generation or printing fails
- **THEN** the individual's frozen snapshot and prepared-document history SHALL remain available for the existing safe retry path

### Requirement: Individual freezes are honored by every mutation and batch closure
All score entry, raw acceptance, conversion, clear, import/OMR replacement and binding mutation paths SHALL honor an individual frozen snapshot even while the batch remains open. Unapproved post-freeze correction SHALL remain rejected. Batch finalization SHALL validate the entire eligible roster and reuse already-frozen individual evidence without rewriting its vectors, attribution, timestamps or issued artifacts.

#### Scenario: Clearing or reconverting one frozen individual in an open batch
- **WHEN** a score clearing, raw/external input, import replacement, reconversion or rebinding command targets an already-frozen individual
- **THEN** it SHALL reject the mutation under the existing correction restrictions without altering evidence or other applicants

#### Scenario: Batch closure includes earlier individual preparation
- **GIVEN** A was prepared/frozen earlier and B subsequently becomes complete
- **WHEN** authorized batch finalization succeeds
- **THEN** A's snapshot, prepared document and provenance SHALL be unchanged and B SHALL receive the necessary finalized snapshot
- **AND** the batch SHALL become finalized exactly once

#### Scenario: Batch closure while another examinee is incomplete
- **WHEN** batch finalization is requested with a genuinely incomplete eligible examinee
- **THEN** it SHALL reject atomically without disturbing earlier successful individual preparations

#### Scenario: Prepare races with correction or batch finalization
- **WHEN** Prepare and a score mutation or batch finalization compete for the same individual evidence
- **THEN** locking and fresh version/currentness checks SHALL permit only a consistent snapshot/document outcome
- **AND** neither a duplicate snapshot nor a document containing a mixed score vector SHALL commit

### Requirement: Printing of Results exposes individually scored open batches
The existing printing hub SHALL include open/review grading sessions with at least one individually complete scored applicant alongside appropriate historical finalized/prepared work. Table/card/search/filter entry paths SHALL agree. Session grading status SHALL remain a truthful batch fact rather than a print prohibition. The session roster SHALL distinguish individual scoring completeness, preparation and confirmed printing.

#### Scenario: An open partly scored session is discoverable
- **GIVEN** A is scored and B is incomplete in an open batch
- **WHEN** authorized staff opens Printing of Results or searches for that session/applicant
- **THEN** the session SHALL be discoverable and its roster SHALL offer Prepare for A but not B
- **AND** the session SHALL remain labelled with its actual open/review batch state

#### Scenario: No complete applicants exist
- **WHEN** an unfinalized batch has no complete applicant and no existing prepared/printed work
- **THEN** it SHALL NOT be presented as an actionable scored printing batch

#### Scenario: Accurate count denominators and print filter
- **WHEN** the printing hub or roster summarizes a partly scored session
- **THEN** roster total, scored total, eligible unprepared, prepared, prepared-but-unprinted and confirmed printed SHALL have distinct truthful meanings
- **AND** incomplete applicants SHALL NOT inflate printable backlog or cause the batch to be labelled fully scored
- **AND** Unprinted pending/Fully printed/All sessions SHALL be labelled as print status, not finalization status

### Requirement: Individual and bulk preparation act only on eligible applicants
The printing roster SHALL expose Prepare for individually complete applicants lacking a current prepared document, subject to the existing capability/template policy. Bulk preparation SHALL submit only eligible missing-document applicants and SHALL preserve row-explicit outcomes. Printing controls SHALL select only current prepared documents; preparation and physical-print confirmation SHALL remain separate operations.

#### Scenario: Prepare eligible applicants only
- **GIVEN** a roster contains incomplete B, complete/unprepared A, prepared/unprinted C and printed D
- **WHEN** staff uses bulk Prepare
- **THEN** only A SHALL be submitted for preparation and B SHALL remain visibly blocked
- **AND** existing prepared/printed rows SHALL not be regenerated merely because they share the session

#### Scenario: One bulk row fails
- **WHEN** one eligible preparation fails and other independently prepared rows succeed
- **THEN** the UI SHALL report actual row outcomes and SHALL NOT claim the failed row is prepared or locked

### Requirement: Early preview and actual print output use frozen individual evidence
Preview and asynchronous print workers SHALL render the exact current prepared document's individual frozen evidence and approved pinned template inputs without depending on batch finalization or unrelated live scoring. Existing checksum/version/current-pointer and print-quality requirements SHALL remain. PDF generation or download MUST NOT establish confirmed physical printing or result release.

#### Scenario: Preview and real PDF before batch closure
- **GIVEN** an individually prepared applicant in an open batch
- **WHEN** staff opens preview and completes an ordinary asynchronous print job
- **THEN** both outputs SHALL contain the correct frozen individual score values and declared rows from the same prepared inputs
- **AND** other examinees and batch status SHALL remain unchanged

#### Scenario: Stale prepared document is selected
- **WHEN** printing or confirmation targets a superseded document, mismatching version/checksum or noncurrent pointer
- **THEN** existing currentness fences SHALL reject it without manufacturing confirmed print evidence

#### Scenario: Physical printing remains explicit
- **WHEN** a PDF is generated/downloaded and later physically confirmed through the existing authorized action
- **THEN** only the explicit confirmation SHALL establish current physical-print evidence
- **AND** neither operation SHALL itself create physical handover or portal release

### Requirement: Automated allocation uses individual readiness with existing print policy
Continuous and reviewed cohort allocation SHALL replace batch finalization dependence with exact individual scoring/frozen-result evidence while retaining the current ready-document and confirmed physical-print receipt requirements. Readiness order and stale-plan fingerprints SHALL use attributable individual evidence plus document/print facts. Existing cycle mutex, deterministic capacity, no-capacity waiting and after-commit isolation SHALL remain.

#### Scenario: Printed individual is automatically assigned before batch finalization
- **GIVEN** an individually frozen complete applicant has an exact current ready document and current confirmed print receipt, and an eligible target has capacity
- **WHEN** the ordinary post-commit allocation check runs while the batch remains open
- **THEN** it SHALL place the applicant without waiting for batch finalization or creating duplicate appointments

#### Scenario: Unprinted applicant remains visible without automatic placement
- **WHEN** a scored applicant is unprinted
- **THEN** they SHALL remain visible for Unscheduled/manual scheduling but SHALL NOT bypass the independent confirmed-print automation policy

#### Scenario: Reviewed plan becomes stale or no seat remains
- **WHEN** individual/document/receipt evidence or target capacity changes before commit
- **THEN** existing revalidation SHALL reject/replan safely without stale placement or overbooking
- **AND** no-capacity or allocation failure SHALL NOT roll back successful scoring, preparation or print confirmation

### Requirement: Release Day metrics and tab populations are evidence based
The dashboard SHALL expose distinct current-cycle/workspace/institution-scoped Pending Release, Released and For Follow-up applicant counts. Pending Release SHALL consist of accepted individually scored applicants without a current unretracted result release. Scheduled and Unscheduled SHALL partition that pending population by current published/in-progress appointment; draft-only appointments SHALL remain tentative/Unscheduled. Released SHALL use current unretracted release evidence, not printing or advice alone. Follow-ups SHALL use outstanding current program follow-up or existing current defer/decline re-advising rules, excluding closed historical work. Overlap between follow-up and released/pending SHALL NOT be represented as mutually exclusive funnel totals.

#### Scenario: Printing and publication do not hide pending applicants
- **WHEN** a pending applicant becomes printed or their draft appointment is published
- **THEN** they SHALL remain findable in the appropriate Scheduled or Unscheduled view with independent statuses
- **AND** publication alone SHALL NOT increase Released

#### Scenario: Advised but not released
- **WHEN** an applicant has a completed advising decision but no current result release
- **THEN** the applicant SHALL remain pending with truthful advised/awaiting-release context and SHALL NOT be offered repeat Start Advising merely because release is pending

#### Scenario: Released applicant has outstanding follow-up
- **WHEN** a current released applicant also has outstanding follow-up work
- **THEN** the applicant SHALL be accessible in Released and Follow-ups with appropriate View/Open actions and count once within each matching population

#### Scenario: Current released and outstanding work does not become hidden by new scheduling eligibility
- **GIVEN** a current unretracted release or outstanding current follow-up exists within the authorized workspace and cycle
- **WHEN** the applicant no longer has a current scoring-ready sitting for a new scheduling operation
- **THEN** the Released and applicable Follow-ups views SHALL retain the record using their canonical release/work evidence
- **AND** the UI SHALL expose the actual scoring blocker without granting a new placement, preparation or issuance bypass

#### Scenario: Release retraction and resolved follow-up
- **WHEN** a current release is retracted or outstanding follow-up becomes terminally resolved
- **THEN** the respective live count/list membership SHALL update from canonical evidence while preserving history

### Requirement: Compact sidebar navigation retains operational state
The right sidebar SHALL provide four directly accessible horizontal tabs Scheduled, Unscheduled, Released and Follow-ups, a wider usable desktop allocation and a global Show/Hide toggle. Headline metrics SHALL activate corresponding sidebar views; Pending Release SHALL default to Scheduled on first entry and retain a selected pending subview within the page visit. Hiding SHALL expand the daily schedule and preserve tab/search/filter/sort/page state. Mobile SHALL retain full-width Today/Applicants access without document overflow. Repetitive subtitles and Walk-In/Re-Advising/Rooms Active headline cards SHALL be removed without removing actual blocker/error guidance.

#### Scenario: Metric opens matching list
- **WHEN** staff activates Released or For Follow-up headline metrics
- **THEN** the sidebar SHALL become visible on the corresponding tab with a matching unfiltered scoped count/population

#### Scenario: Hide and restore after filtering
- **GIVEN** a selected sidebar tab and local search/filter/sort/page state
- **WHEN** staff hides then restores the sidebar
- **THEN** the board SHALL expand and restore alongside the retained sidebar state without a lifecycle mutation

#### Scenario: Narrow screen and keyboard access
- **WHEN** staff uses a 390px viewport or keyboard tab navigation
- **THEN** all four applicant views and their permitted actions SHALL remain reachable with correct focus/tab semantics and no document horizontal overflow

### Requirement: Scope and truthful failure behavior remain enforced
All new lists and existing commands SHALL retain GF-21 capability, institution, permitted cycle, workspace, applicant relationship and private-output fences. Reads MUST NOT mutate workflow state. Loading/errors/conflicts MUST NOT masquerade as empty successful lists, and stale writes MUST NOT automatically replay. No shared/public seed, reset, source activation or historical snapshot rewrite SHALL be required to demonstrate the feature.

#### Scenario: Unauthorized or foreign applicant request
- **WHEN** an actor lacks the existing capability or requests a foreign institution/workspace applicant or document
- **THEN** existing denied/not-found behavior SHALL remain without leaking scores, labels, counts or action authority

#### Scenario: Failed refresh or stale command
- **WHEN** list loading fails or a concurrent state change invalidates a command
- **THEN** the UI SHALL show truthful retry/refresh feedback without clearing valid state into false zero totals or replaying the write
