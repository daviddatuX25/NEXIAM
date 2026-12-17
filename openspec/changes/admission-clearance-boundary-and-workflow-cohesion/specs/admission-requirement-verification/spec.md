## ADDED Requirements

### Requirement: Existing Catalog and Per-Attempt Evidence
The system SHALL reuse institution-scoped IntakeRequirement definitions and create one versioned applicable all-plus-track checklist per attempt. Verification outcomes SHALL be Verified, Deficient or Missing; absence SHALL be Not yet checked. Accepted status, uploads, grades, previous attempts or legacy enrollment stamps SHALL NOT establish physical verification. GET SHALL preview/read without creating records. Empty catalog and unresolved track SHALL not certify clearance.

#### Scenario: Different applicant tracks
- **WHEN** applicable freshman/transferee/ALS documents are initialized for a resolved classification
- **THEN** active all-track and correct specific definitions are frozen for that attempt, not silently reduced to all-only

#### Scenario: Unknown historic evidence
- **WHEN** an accepted/released legacy record has no per-item inspection
- **THEN** its outstanding evidence remains Not yet checked and is not fabricated from earlier milestones

### Requirement: Late Receipt, Corrections and Classification Safety
Authorized Registrar SHALL record real document receipt/inspection throughout admission checks before clearance confirmation, including the final visit after consultation where policy permits. Recording an original SHALL NOT reconsider acceptance. Corrections SHALL append actor/time/reason/predecessor history. Classification amendments/imports SHALL reconcile or stale the frozen set atomically; current clearance consumers SHALL compare locked current classification with that set. Catalog updates SHALL be prospective unless an explicit reviewed successor set is recorded.

#### Scenario: Final admission visit
- **WHEN** the applicant presents an outstanding original before admission clearance
- **THEN** Registrar can record its inspection in the same checklist and the checker recomputes the remaining facts without pretending the applicant was never accepted

#### Scenario: Deficiency repaired
- **WHEN** a deficient item is replaced and verified
- **THEN** the current observation becomes Verified and earlier deficiency evidence remains historical

#### Scenario: Verified freshman becomes transferee
- **WHEN** an authorized amendment changes resolved classification
- **THEN** the old-track set cannot certify clearance and new track-specific items require actual verification after reviewed reconciliation

#### Scenario: Catalog changed later
- **WHEN** Setup edits an item after an applicant's inspection
- **THEN** prior definition/evidence remains explainable and only explicit reasoned reconciliation applies new definitions, without silent waiver or auto-verification

### Requirement: Mandatory Completion and Action-Specific Policy
Every mandatory applicable current item SHALL be Verified before confirming admission clearance. Optional outstanding items SHALL not alone block it. This cut SHALL not invent an all-documents acceptance/exam gate. Official external-result issuance order SHALL retain its existing owner rules until the documented late-document-versus-release policy conflict is resolved and prospectively amended; internal staff review/scoring/consultation SHALL not acquire an invented physical completeness gate.

#### Scenario: Mandatory unverified
- **WHEN** confirmation is requested with any mandatory unrecorded, Missing or Deficient item
- **THEN** it is denied with the specific outstanding items and no confirmation/handoff-success notice

#### Scenario: Optional outstanding
- **WHEN** only optional items remain outstanding and all other prerequisites hold
- **THEN** those optional items do not prevent clearance confirmation

#### Scenario: Issuance policy not yet reconciled
- **WHEN** implementation has not resolved the documented result-release/document-order conflict
- **THEN** it does not silently remove or add that release gate, and the affected release cut stays blocked while unrelated internal/status repairs proceed

### Requirement: One Staff Panel and Own Applicant View
The system SHALL share one query/component and current ledger between Admission detail and Registrar checker; on desktop the detail SHALL use a 50/50 `lg:grid-cols-12` split with dossier cards stacked in the left `lg:col-span-6` and `DocumentRequirementsPanel` in the right `lg:col-span-6`, and mobile SHALL stack them. Pending items, safe instructions, last verifier/time and accessible history SHALL be shown. Applicant view SHALL be own-record read-only and exclude internal custody/reasons, confidential scores and other applicants. Valid instructions SHALL not invent office hours/deadlines or claim an uninspected item was never submitted.

#### Scenario: Same record at a later visit
- **WHEN** Registrar opens the applicant from admission review and later from the clearance checker
- **THEN** both display the same checklist rather than separate blank lists

#### Scenario: Applicant reads unknown and deficient
- **WHEN** the applicant opens their own checklist
- **THEN** Not yet checked is distinct from an inspected deficiency and only authorized safe next steps are shown


### Requirement: Outcome-Specific Applicant-Safe Instructions
Each inspection SHALL store applicant-safe `applicant_instruction` separately from private `internal_remarks`. **Mark complete** SHALL be a single-click `verified` operation that normalizes `applicant_instruction` to null before canonical idempotency hashing, clearing a current deficiency instruction. The new inspection SHALL append evidence without deleting or rewriting prior inspection history. Verified and Missing MAY be saved without either field. Deficient SHALL require a nonblank actionable applicant instruction; internal remarks cannot satisfy it. Text SHALL be normalized, plain text, and limited to 2,000 characters per field. A finite code-owned suggestion catalogue MAY prefill editable instructions; suggestions SHALL NOT be AI-generated, persisted, or harvested from historical remarks. Saving an inspection SHALL append evidence and audit only and SHALL NOT notify the applicant, change application status, reverse acceptance, or reopen clearance.

#### Scenario: Missing remarks are optional
- **WHEN** a scoped staff member records Verified or Missing with both text fields empty
- **THEN** the observation and audit append successfully without notification or application-state change

#### Scenario: Deficient requires applicant-safe instruction
- **WHEN** Deficient is submitted with only internal remarks or whitespace instruction
- **THEN** field validation fails and no evidence, audit, or delivery is written

### Requirement: Explicit Itemized Document-Correction Request
Staff SHALL compose and review a nonempty distinct selection of current Missing or Deficient items in a dialog before explicitly sending a request; no persistent checklist-row selection checkboxes SHALL be shown. Optional items MAY be deliberately selected; Verified and Not yet checked items SHALL be excluded. Each selected item SHALL carry an editable safe instruction and optional overall applicant-facing note. Canceling review SHALL persist nothing. Sending SHALL append an immutable receipt pinning attempt/institution/cycle/practice, item IDs, frozen labels, observed status and inspection IDs, exact safe instructions, overall note, actor, and time. It SHALL NOT call application-field correction or change status, `correction_notes`, `accepted_at`, acceptance, or clearance. Later inspections SHALL not rewrite receipt history; current relevance SHALL be derived from current verified status and successor evidence. Staff checklist headers and item rows SHALL display non-blocking sent-request indicators (`Correction requested`, `Updated since last request`, and header `unsent` / `correction requested` badges) so staff can distinguish local inspection saves from explicitly sent correction requests without blocking subsequent inspections or requests.

#### Scenario: Send selected outstanding items
- **WHEN** authorized staff review and send one or more current Missing/Deficient items
- **THEN** one immutable request receipt and audit are recorded, without application-state transition

#### Scenario: Canceled review
- **WHEN** staff cancel before explicit send
- **THEN** no request, audit, or delivery occurrence is created

#### Scenario: Stale or ineligible selection
- **WHEN** a send contains a Verified, unchecked, duplicate, foreign, stale-set, changed-classification, or stale-inspection item
- **THEN** the operation fails without receipt, audit, or delivery

#### Scenario: Non-blocking sent-request and unsent indicators
- **WHEN** staff save Missing or Deficient inspections before or after sending a document-correction request
- **THEN** the checklist header and item rows display non-blocking `unsent`, `Correction requested`, or `Updated since last request` badges reflecting whether the current inspection snapshot has been sent, without blocking further inspections or follow-up requests

### Requirement: Safe Applicant Request Projection and Delivery
The applicant SHALL see only their own current safe checklist/request instructions and optional overall note, independent of result release. Applicant data, history, email, and notification snapshots SHALL omit internal remarks, verifier-private fields, scores, and other attempts' facts. Explicit send SHALL persist first and dispatch after commit through existing ApplicantIdentity, NotificationIntentDispatcher, current admission channel policy, and practice safeguards. “Request recorded” SHALL remain distinct from delivery success. Retries SHALL reuse the original occurrence/snapshot; obsolete queued requests SHALL not remain current actionable demands.

#### Scenario: Applicant receives safe itemized request
- **WHEN** a request is sent and projected/mailed
- **THEN** exact selected safe item instructions and optional overall note are retained through actual rendering consumers, with no internal remarks

#### Scenario: Delivery failure and retry
- **WHEN** durable request persistence succeeds but delivery fails
- **THEN** persistence is visible as recorded, failure is separately visible, and retry does not create a second request

### Requirement: Shared Permission and State Projection
Both Admission detail and Registrar eligibility SHALL use one checklist query/ledger and shared component; the admission list SHALL provide only compact summary/link. Server flags `documents_view`, `documents_initialize`, `documents_verify`, `documents_reconcile`, `documents_request`, plus `mutation_block_reason`, SHALL come from fresh scoped CapabilityAuthorizer decisions and current state. View-only, uninitialized, empty, unknown-track, stale-set, submitting, field-error, conflict, replay, confirmed/locked, reopened, and historical states SHALL be explicit. Applicant projection SHALL be separately allowlisted and read-only.

#### Scenario: Same checklist on both staff surfaces
- **WHEN** staff open the same attempt in Admission detail and Registrar eligibility
- **THEN** the same current ledger and server-derived permissions are shown, with compact list summary only

### Requirement: Nested Scope, Exact Receipts, and Shared Freeze
Direct Actions and HTTP SHALL enforce fresh principal/resource authorization, exact attempt/institution/office/cycle/practice scope, item→set→attempt ownership and classification, expected revisions, normalized payload-bound idempotency, audit atomicity, and shared attempt-root serialization in established mutex→root→children order. Fresh authorization and foreign-resource checks SHALL precede receipt disclosure; exact authorized replay SHALL precede stale/freeze checks and return historical evidence without effects. Changed payload/key reuse SHALL conflict. Confirmed clearance SHALL freeze initialization, reconciliation, inspections/instruction changes, and new requests until separately authorized reasoned reopening. Reopening SHALL append revocation and preserve confirmation/handoff history; reads and exact authorized replay remain available.

#### Scenario: Exact authorized replay after confirmation
- **WHEN** an authorized actor retries an exact committed request after the attempt is confirmed
- **THEN** the historical receipt is returned with no new audit/delivery and clearance remains confirmed

#### Scenario: Confirmation races with deficiency repair
- **WHEN** clearance confirmation races a deficiency inspection update
- **THEN** root serialization permits only a consistent committed outcome

### Requirement: Clearance Lock, Authorization and Replay
Verification/init/reconciliation SHALL use an approved dedicated GF21 grant, same-attempt/institution/cycle/practice scope, expected revisions, exact-payload idempotency and atomic audit. Confirmed clearance SHALL deny ordinary edits until authorized revocation; reads remain available. Checklist writes and confirmation SHALL serialize under the shared attempt root and established mutex/lock order.

#### Scenario: View-only staff
- **WHEN** scoped staff have view permission but no document-verification grant
- **THEN** the panel remains read-only and direct Action writes fail

#### Scenario: Confirmation races with deficiency correction
- **WHEN** confirmation and an item correction to Deficient race
- **THEN** either confirmation sees the deficiency and fails or correction is blocked by committed clearance; contradictory current facts cannot both commit
#### Scenario: Replay and changed payload
- **WHEN** a key is retried with the exact payload or reused with a different outcome
- **THEN** exact committed replay returns its receipt and changed-payload reuse fails without changing history



### Requirement: Dedicated Document Requirement Catalog Management
The system SHALL provide dedicated Setup `Index`, `Create`, and `Edit` pages for the Document requirement catalog. The catalog SHALL use the canonical `setup.requirements` routes, expose filtered 25-row pagination with prescribed requirement fields and server-derived capabilities, and provide create/edit defaults and active-state controls. `IntakeRequirement` / `intake_requirements` remain internal identifiers. Definitions SHALL carry optimistic integer `version` defaulting to 1; toggling active state SHALL use `PATCH /setup/requirements/{requirement}/toggle-active`. Catalog edits SHALL be prospective and SHALL NOT silently rewrite existing attempt snapshots.

#### Scenario: Browse and filter catalog
- **WHEN** authorized staff open Setup Document requirements with filters applied
- **THEN** the page shows the matching 25-per-page catalog projection, applicable filters and capabilities, with `page_state` empty only when the unfiltered catalog has no rows

#### Scenario: Stale catalog edit
- **WHEN** a staff edit submits a version older than the current requirement version
- **THEN** the update is rejected as a concurrency conflict and the catalog definition remains unchanged

### Requirement: Progressive Checklist Actions and Non-Wrapping Row Controls
Each staff checklist item SHALL expose primary **Mark complete** and a `⋯` menu containing **Flag as deficient**, **Mark missing**, and **Add/edit internal note**. The row action bar SHALL remain a single non-wrapping row using `flex-nowrap whitespace-nowrap shrink-0`. The shared `EntityRowActions.svelte` accepts `{ primaryAction = null, overflowItems = [], dense = false, comfortable = false, align = 'right', triggerLabel = 'More actions', class: className = '' }`, honors `primaryAction.disabled`, supports Escape/Arrow navigation and displays horizontal `Ellipsis` (`⋯`). **Mark complete** SHALL append a `verified` observation, normalize `applicant_instruction` to null before canonical payload hashing, clear the current instruction and preserve earlier history. Inspection and note dialogs SHALL label fields `Applicant instruction (required)` (for Deficient) and `Internal note (optional)` with helper copy *Staff reference only; not visible to the applicant*, and checklist cards SHALL omit empty secondary detail wrappers when no instruction, note, or metadata is present. Staff checklist surfaces (`/admissions/{attempt}` and `/registrar/enrollment-eligibility`) SHALL provide an `All / Pending / Complete` classification filter bar. Applicants SHALL receive a read-only checklist on `/applicant/applications/{attempt}` (`Applicant/MyApplication.svelte`), not the status-spine home page. Admission detail SHALL use a 50/50 desktop `lg:grid-cols-12` layout with stacked dossier cards in the left half and `DocumentRequirementsPanel` in the right half, passing truthful `isClearanceConfirmed`; mobile SHALL stack.

#### Scenario: Complete a deficient requirement
- **WHEN** authorized Registrar selects **Mark complete** on a currently deficient item
- **THEN** a `verified` observation is appended with null applicant instruction, prior inspection history remains, and the request uses that canonical normalized payload

#### Scenario: Use progressive actions on a narrow row
- **WHEN** staff view an item with primary and overflow actions
- **THEN** all controls remain together in a non-wrapping action bar and the overflow exposes the three specified secondary actions

#### Scenario: View admission detail on desktop
- **WHEN** the admission detail renders at desktop width
- **THEN** dossier cards occupy the left `lg:col-span-6`, the checklist occupies the right `lg:col-span-6`, and the panel receives the actual clearance-confirmed state

#### Scenario: Filter checklist items by All, Pending, or Complete
- **WHEN** a staff member selects `All`, `Pending`, or `Complete` in the checklist filter bar on `/admissions/{attempt}` or `/registrar/enrollment-eligibility`, or an applicant views the read-only checklist on `/applicant/applications/{attempt}`
- **THEN** the visible items filter immediately to matching classification states with accurate counts while preserving the underlying checklist state

#### Scenario: Inspection dialog copy and compact empty-content guard
- **WHEN** staff open the Deficient or internal-note dialog or view an unchecked/verified item with no note or instruction
- **THEN** the dialog displays `Applicant instruction (required)` and `Internal note (optional)` (*Staff reference only; not visible to the applicant*) and clean item rows omit empty secondary detail boxes

### Requirement: Private Item Notes Without Inspection Side Effects
The system SHALL provide append-only staff-only item notes through `POST /registrar/enrollment-eligibility/{attempt}/requirements/{requirementItem}/internal-notes`, handled by `AdmissionRequirementInternalNoteController@store` and `RecordRequirementInternalNote`. The payload SHALL contain `{ expected_version, requirement_set_id, expected_latest_verification_id, expected_latest_note_id, internal_remarks, idempotency_key }`. The command SHALL bind those expected item/set/inspection/note revisions, and notes MAY be recorded for checked or Not yet checked items without creating or changing an inspection status. Staff checklist items SHALL expose `latest_note_id`, `internal_note: { id, body, actor_name, recorded_at } | null`, and `internal_note_history`; absent note rows MAY fall back to latest verification internal remarks with `id: null`, while an explicit null latest note clears effective note and sets projected `internal_remarks` to null. Applicant projections MUST NOT include latest note ID, note body or history.

#### Scenario: Record a private note on unchecked item
- **WHEN** authorized staff record a note against a current Not yet checked item with matching expected versions
- **THEN** the private note is appended and projected to staff without fabricating an inspection status

#### Scenario: Explicitly clear latest private note
- **WHEN** the latest note row records `internal_remarks = null`
- **THEN** staff projection returns `internal_note: null` and applicant projection contains no private-note fields

#### Scenario: Verify notes stay private
- **WHEN** a staff member records a private note on a checked item or a Not yet checked item
- **THEN** the note is appended without changing inspection status or history, is shown only in staff fields, and never appears in applicant JSON or view


### Requirement: Optional Online Submission, Policy, and Same-Attempt History
The system SHALL extend the existing Document Requirements catalog and Index/Create/Edit flow without replacing its list-first/separate-form interaction. Visible categories SHALL be **Document** and **Other**; historical stored category values SHALL remain readable without destructive recoding. Requirement details SHALL be plain text preserving line breaks and SHALL NOT use a rich-text editor. Existing requirements SHALL default to online submission disabled and `show_optional_upload_on_apply=false`; the latter SHALL be available only as an optional Apply display subordinate to enabled online submission. Applicant upload SHALL NOT block application Submit. For an enabled requirement, submission SHALL be available in Apply only when the subordinate toggle is enabled, and in the applicant's own My Application before clearance confirmation when own-record authority permits; no configurable stage/deadline editor is included. Online-enabled policy SHALL NOT change physical inspection or clearance satisfaction. An optional safe reference sample MAY have a bounded plain-text caption and SHALL have a processed thumbnail plus **View sample**. A sample is catalog reference only—not evidence, proof, or a generated result—and cannot initialize, satisfy, or modify an applicant checklist item. Apply SHALL place the document-owned section below all four native declarations and above existing consent. My Application SHALL project the same attempt/item/submission lineage and history, never create a second application. Existing physical `Verified` inspection and clearance predicate SHALL remain unchanged.

Catalog updates SHALL accept disabling online submission when `show_optional_upload_on_apply=false`; they SHALL reject `online_submission_enabled=false` combined with `show_optional_upload_on_apply=true` rather than silently correcting contradictory input. New writes use `document|other`; legacy container values project as Other and normalize only on explicit catalog Save. Frozen raw category snapshots remain unchanged; Other filters include legacy container rows.

#### Scenario: Existing requirement defaults remain inert
- **WHEN** a legacy requirement has no online-policy revision
- **THEN** it remains upload-disabled, absent from Apply, and retains its prior physical checklist and clearance behavior.

#### Scenario: Optional Apply upload
- **WHEN** an approved requirement policy enables online submission and explicitly exposes an optional Apply upload
- **THEN** the section is shown below all four native declarations and above existing consent, and Submit succeeds with no file attached.

#### Scenario: Sample cannot satisfy an item
- **WHEN** a reference sample is displayed or downloaded through its safe viewer
- **THEN** no applicant submission, inspection, satisfaction, or clearance evidence is created or changed.

#### Scenario: Same-attempt portal continuity
- **WHEN** an applicant opens My Application after submission or replacement
- **THEN** the own-record view shows that same attempt/item's authorized current file state and immutable submission history, without internal staff data or another attempt's data.
### Requirement: Current Policy and Reviewed Requirement Membership at Online Bind
Online binding SHALL check the current published requirement policy independently of the frozen physical checklist. An unchanged matching requirement MAY opt into online submission prospectively without changing frozen physical facts. Membership, condition, mandatory status, or other substantive requirement changes require a reviewed successor set before binding. First bind SHALL explicitly reuse or initialize a set under the existing attempt root; GET SHALL remain read-only and unknown applicability SHALL NOT fabricate an item or set. A disabled stage SHALL skip nonblocking; confirmed clearance SHALL deny new writes, and reopening SHALL require reauthorization against current policy. The receipt SHALL preserve the sample revision shown at intake; current sample comes from the ingress projection. Sample audience and withdrawal policy remain decision-gated.

#### Scenario: Prospective online opt-in for unchanged membership
- **WHEN** an unchanged matching physical requirement is enabled for optional online intake
- **THEN** online submission becomes available under current policy without changing the frozen physical requirement facts
#### Scenario: Substantive membership change requires successor review
- **WHEN** membership, condition, or mandatory status changes after a set was frozen
- **THEN** no file binds until an explicitly reviewed successor set exists
#### Scenario: Stage disabled after display
- **WHEN** current policy disables upload after a handle was staged
- **THEN** Submit commits otherwise-valid intake and reports `skipped_policy_changed` without binding the file
#### Scenario: GET and unknown do not initialize records
- **WHEN** an applicant views Apply/My Application with unknown applicability or a first-bind set is absent
- **THEN** GET creates no set/item and unknown applicability creates no synthetic requirement

### Requirement: Separate Sample and Applicant Evidence Audiences
Catalog reference samples and applicant submissions SHALL have separate audiences, authorization, storage ownership, revision lineage and withdrawal policy. A sample is never applicant proof; an applicant submission is never relabeled as a sample. Sample visibility and withdrawal remain gated by approved audience policy, and receipts retain the historical sample revision rendered at intake.

#### Scenario: Sample and evidence are not interchangeable
- **WHEN** an applicant or staff member requests a sample or an applicant submission
- **THEN** authorization is evaluated under that asset's distinct audience and owner; cross-audience substitution is denied


### Requirement: Safe Reference Sample Separation
A catalog reference sample MAY have a bounded plain-text caption and SHALL have its own immutable requirement/sample revision, storage identity and safe processed thumbnail before preview. It SHALL be a non-real blank, synthetic, or approved redacted example; applicant proof, generated result output, and live template preview SHALL NOT be copied or relabeled as a sample. Replacing or withdrawing a sample SHALL be prospective and SHALL preserve historical revisions. Before a safe derivative exists or after failure, quarantine, withdrawal, staleness, or missing thumbnail, the UI SHALL retain requirement instructions, show truthful unavailable state, and SHALL NOT expose original bytes or block Submit. File bytes and checked processing/delivery belong to `files-and-storage-foundation`.

#### Scenario: Unsafe sample processing
- **WHEN** sample validation, quarantine, or derivative processing is pending, failed, or unsafe
- **THEN** neither the source nor an unsafe preview is delivered; safe instructions remain and applicant submission is not blocked.

#### Scenario: Replace historical sample
- **WHEN** a requirement sample is replaced or withdrawn
- **THEN** a new prospective sample revision is recorded, previous references remain explainable, and existing applicant evidence/checklist observations are unchanged.

### Requirement: Exact Fixed-Field Applicability
Applicability MAY use only the code-owned fixed attempt fields `indigenous_peoples_status`, `pwd_status`, `solo_parent_status`, and `four_ps_status`, with typed values `yes`, `no`, `prefer_not_to_disclose`, or `null`. Each configured condition SHALL be exact equality to `yes` or `no`; null and prefer-not-to-disclose are unknown, not coerced and not matches. The flat condition group SHALL contain at most four distinct fields, with no duplicate keys; zero conditions means track-only. A group SHALL be ALL or ANY and SHALL be ANDed with existing track applicability (`all`, `freshman`, `transferee`, or `ALS`). No nested groups, arbitrary paths, JavaScript/JSON logic, dynamic form publication, generic answer ledger, or rule engine is permitted. Three-valued evaluation: ALL is false if any condition is false, true if all are true, otherwise unknown; ANY is true if any condition is true, false if all are false, otherwise unknown. Track mismatch is false; unresolved track is unknown; AND is false if either side is false, true if both are true, otherwise unknown. False means not applicable; unknown is not a match and never creates an obligation by itself.

| Persisted fixed value | Configured exact `yes` | Configured exact `no` |
|---|---:|---:|
| `yes` | true | false |
| `no` | false | true |
| `null` | unknown | unknown |
| `prefer_not_to_disclose` | unknown | unknown |

At Apply, unknown applicability SHALL produce no upload card/demand and SHALL NOT block Submit. For optional requirements, unknown SHALL NOT independently block clearance or force sensitive disclosure. An unresolved mandatory conditional requirement SHALL NOT be activated until an institution-approved safe non-disclosure disposition exists, recorded with authorized actor, evidence, and outcome; this is not a silent waiver. After activation, unresolved cases follow that approved disposition without inventing an outcome; ordinary physical clearance obligations remain intact. False applicability dominates unknown only in ALL evaluation and in the outer AND with track; ANY retains its truth table, so any true member makes ANY true despite unknown members. Freeze provenance only for condition-referenced keys; zero conditions store no declaration keys, values, or provenance. Later correction of a referenced value SHALL mark/reconcile through an append-only successor; no historical set, inspection, or clearance receipt may be rewritten.
#### Scenario: False applicability with another unknown input
- **WHEN** ALL has a false member and an unknown member, or track mismatch is false while the condition group is unknown
- **THEN** the combined applicability is false; a true member in an ANY group still makes that group true despite unknown members

#### Scenario: Mandatory unknown condition cannot be activated
- **WHEN** a mandatory conditional requirement has unresolved applicability and no institution-approved safe non-disclosure disposition
- **THEN** activation is denied; require an authorized actor, evidence, and approved outcome without forcing disclosure or silently waiving the obligation
#### Scenario: Zero-condition provenance
- **WHEN** a requirement has zero declaration conditions
- **THEN** the frozen applicability stores no declaration keys, values, or declaration provenance
#### Scenario: Only referenced declaration provenance
- **WHEN** a requirement references a subset of native declaration fields
- **THEN** only those referenced keys and their authoritative correction provenance are frozen and later corrections to unrelated keys do not stale the set
#### Scenario: ALL, ANY, empty group, and track combination
- **WHEN** up to four distinct conditions are evaluated in one ALL/ANY group with track applicability
- **THEN** ALL is false if any false, true only if all true, otherwise unknown; ANY is true if any true, false only if all false, otherwise unknown; an empty group is true and leaves track applicability decisive; false track mismatch makes the combined result false

### Requirement: Optional Apply Files Never Block Valid Application Submission
For otherwise valid intake, online file operations SHALL be best-effort and SHALL NOT prevent the application from committing because of expired/stale policy or draft, false applicability, processing outage, or quota refusal. A committed receipt SHALL report each file as exactly one of `attached`, `pending_processing`, `skipped_policy_changed`, `skipped_inapplicable`, `expired`, or `failed`. Ordinary application validation, consent validation, and an actual same-key changed-payload idempotency conflict SHALL remain errors and SHALL NOT be converted into file outcomes. Submit SHALL create the application once and bind only server-eligible handles after the attempt/set/items exist; no client item identifiers are accepted before attempt creation.

#### Scenario: Optional file intake failure is nonblocking
- **WHEN** otherwise valid intake includes a file affected by an expired or stale draft/policy, false applicability, processor outage, or quota refusal
- **THEN** the application commits once without an invalid file and the receipt reports the corresponding typed per-file outcome
#### Scenario: Pending processor result is explicit
- **WHEN** the bytes are safely staged but asynchronous processing is not complete at Submit
- **THEN** the application commits and that file is reported as `pending_processing`
#### Scenario: Application validation and consent remain errors
- **WHEN** required application fields or consent are invalid
- **THEN** Submit fails validation and creates no application receipt, regardless of optional file state
#### Scenario: Same operation key with changed payload
- **WHEN** an application operation UUID is reused with a changed normalized intake, consent, declarations, or selected handles
- **THEN** the request conflicts and creates no second application

### Requirement: Server-Owned Draft and Operation Identity
The server SHALL create a session-owned anonymous Apply draft bound to institution, cycle, policy revisions and server session generation; mandatory applicant login is not introduced. Cookie/session authority and CSRF govern writes; a draft UUID or handle alone is not authority. Stage handles are one-time draft/requirement/policy-scoped. Application operation identity stays in page memory/server session; receipt uniqueness is `(draft_id,app_operation_id)` and stage uniqueness `(draft_id,operation_id)`. Exact same-payload replay from the authorized unchanged original session MAY return its safe committed status/attempt receipt while anonymous, never credentials. Later receipt reads outside that exact-replay path require the authenticated owner of the committed attempt. Existing one-time credential flash/recovery is the sole credential protocol. Login/logout/account switch/regeneration or revoked generation fences mutations; no lost-cookie anonymous receipt recovery.

#### Scenario: Old draft after login or logout boundary
- **WHEN** the browser logs in, logs out, switches account, or regenerates the session after draft creation
- **THEN** prior-generation draft writes are denied and draft UUID alone grants no access
#### Scenario: Replay never rediscloses credentials
- **WHEN** the exact authorized original session replays a committed application operation
- **THEN** it receives safe receipt/status only; credentials are neither replayed nor newly exposed

#### Scenario: Later receipt read after session replacement
- **WHEN** the original Apply session no longer exists and a caller asks for a committed receipt
- **THEN** only the authenticated applicant owning its exact committed attempt may obtain the safe receipt; an anonymous caller or another applicant receives no receipt or credentials

### Requirement: Independent Catalog Policy and Sample Version Fences
Catalog `expected_version` SHALL fence existing `IntakeRequirement.version`; create omits it and starts root/policy revision1. Existing combined policy save SHALL also require exact `expected_policy_revision`, nullable only for a root with no policy, and atomically bump the root/versioned policy. Sample attach/replace SHALL compare root version, active policy revision and exact predecessor sample revision (null only for first attachment); withdrawal SHALL compare the exact current sample revision. Sample pointer changes SHALL create a prospective policy successor atomically without rewriting frozen attempts. Fresh authorization precedes receipt disclosure; exact replay precedes current-version stale checks, while changed-payload key reuse conflicts.

#### Scenario: Concurrent sample replacement and catalog Save
- **WHEN** sample and catalog authors act against the same root/policy versions
- **THEN** only a current-version mutation commits; the loser receives a conflict without overwriting the sample pointer or policy, and exact committed replay returns its receipt without another revision

### Requirement: Review Admission Document Submission
The planned `ReviewAdmissionDocumentSubmission` FormRequest and Action SHALL accept `{expected_attempt_version, set_id, item_id, submission_revision_id, expected_review_id, outcome: acceptable_copy|correction_needed, applicant_instruction, idempotency_key}`. `expected_attempt_version` fences the attempt-root version; `expected_review_id` identifies the exact current review receipt (nullable only when there is no prior review); set/item/submission revision IDs identify server-owned records, not version counters. Review is scoped to the exact attempt, current item and immutable submission revision and SHALL record digital-copy review only, never physical inspection or checklist verification. Applicant withdrawal is unsupported; applicant may replace only.

#### Scenario: Review digital copy without physical acceptance
- **WHEN** authorized staff review an exact current submission revision
- **THEN** a review receipt records acceptable-copy or correction-needed outcome without changing physical inspection state
#### Scenario: Stale review identity
- **WHEN** expected attempt version or current review identity has changed
- **THEN** review fails with conflict and appends no review receipt


### Requirement: Submission Containment, Receipt, Replay, and Clearance Boundary
Every accepted applicant/sample byte SHALL use the storage owner's checked private containment and quarantine, bounded streaming/processing, generation-fenced reservations/accounting, owner-authorized delivery, and recovery/reconciliation contracts. Document Requirements SHALL decide domain applicability, authorization and satisfaction; storage SHALL NOT grant admission access. Submission metadata/receipts SHALL bind exact actor/attempt/item/policy revision/asset revision and predecessor; replacement SHALL create a successor and SHALL NOT inherit review or overwrite bytes. Exact authorized replay SHALL return the original receipt without duplicate bytes, audit, delivery, or mutation; changed payload/key reuse SHALL conflict. Confirmation SHALL re-evaluate authoritative applicability under the attempt root lock. A sample, upload, clean scan, receipt, digital review, or thumbnail SHALL NOT convert physical inspection to Verified or alter the existing clearance predicate. No checked byte acceptance is authorized until the storage dependency and privacy/policy gates are closed.

#### Scenario: Upload races confirmation
- **WHEN** finalization/replacement and clearance confirmation race on one attempt
- **THEN** shared mutex/root serialization yields either an exact qualifying pre-confirmation state or a blocked mutation; no stale submission is pinned and no contradictory state commits.

#### Scenario: Stale generation or partial write
- **WHEN** an old processing completion arrives after a reservation successor or checked write/readback fails
- **THEN** it cannot settle the successor or appear successful; storage reconciliation/quarantine preserves a truthful recoverable receipt.

#### Scenario: Replay and conflicting payload
- **WHEN** an authorized caller retries the exact operation or reuses its key with a changed file/policy/item payload
- **THEN** exact replay returns the original receipt without effects, while changed payload conflicts and creates no duplicate evidence.

#### Scenario: Online evidence does not alter physical clearance
- **WHEN** an applicant has a received or clean digital file but no qualifying physical inspection
- **THEN** physical verification remains unchanged and clearance continues to apply its existing predicate.

#### Scenario: Sample audience and foreign applicant evidence
- **WHEN** an actor requests a catalog sample or an applicant/staff actor requests another attempt's submission
- **THEN** sample access is decided under its separately approved audience policy, while foreign applicant evidence is denied by exact ownership and current GF-21 authorization without disclosing bytes, metadata, or receipts

### Requirement: Explicit Synthetic Public Demo Activation
Public synthetic document delivery SHALL require an explicit demo opt-in, synthetic-only operating authority and exact dedicated database `document_submission_demo`. The existing shared public database SHALL remain excluded. The UI and published consent SHALL conspicuously prohibit real personal information/documents. Existing records SHALL be preserved by paired clone, never reset/reseeded for release.

#### Scenario: Demo flags on the wrong database
- **WHEN** public-demo flags are enabled on the existing shared public database or another database
- **THEN** document ingress and delivery remain disabled

#### Scenario: Public synthetic end-to-end journey
- **WHEN** the dedicated persistent demo is verified and an applicant explicitly assents to its published synthetic notice
- **THEN** optional Apply upload, same-attempt portal replacement/history and authorized exact-copy review work, while physical verification remains independent

#### Scenario: Persistent cutover and rollback
- **WHEN** the canonical origin is switched to the verified demo
- **THEN** records, storage references, users and histories match the preserved source snapshot, paired recovery is proven, unrelated services/assets are preserved and the actual incumbent remains a guarded rollback target

### Requirement: Local Optional File Choice Before Consent
Apply SHALL preserve Documents & Attachments before its existing bottom agreement and Submit. With a readable current policy and no active conflicting upload, the file chooser SHALL remain usable before `terms_accepted`. Chosen Files SHALL remain only in component memory and SHALL be truthfully marked selected locally, not uploaded. Selection SHALL NOT itself create a server draft, transmit file bytes, auto-check assent, add another agreement, or persist Files/handles in generic browser drafts. Server draft/staging and ordinary application submission SHALL retain their existing explicit consent and revision checks.

#### Scenario: Applicant chooses before reaching the agreement
- **WHEN** an applicant chooses, replaces or removes an optional file before assent
- **THEN** the chooser works and local state accurately reflects the choice without a draft or staging request
- **AND** the existing bottom agreement remains unchecked

#### Scenario: Explicit assent releases eligible local choices
- **WHEN** the applicant explicitly accepts the existing agreement
- **THEN** only current eligible local Files enter the existing staging workflow, serially
- **AND** a failed or uncertain operation requires explicit same-operation retry rather than an automatic retry loop

#### Scenario: Assent is withdrawn during draft setup
- **WHEN** assent becomes false before selected file bytes are sent
- **THEN** those bytes are not sent, the local choice remains truthful, and any uncertain operation identity is preserved
- **AND** an otherwise valid application is not blocked by optional-file failure or processing

