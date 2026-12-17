## ADDED Requirements

### Requirement: Synthetic-only authority and scope

The system MUST authorize every inquiry read, mutation, replay, proposal preflight, and proposal confirmation through a fresh GF-21 decision plus the applicable resource, lifecycle, office, institution, cycle, identity, and demo-actor scope. The canonical capabilities SHALL be `applicant.office-inquiry.use` and `admission.office-inquiry.handle`; role names and permission-helper grants MUST NOT independently authorize access. Only local/testing principals and explicitly registered synthetic actors MAY use the feature. Production and unregistered principals MUST be denied even when they possess ordinary role or permission grants. Revocation of applicant identity/attempt eligibility, staff office capability, office membership, cycle/institution relationship, or demo-actor registration MUST take effect on the next read, write, replay, preflight, and confirmation. Staff SHALL handle only their active Registrar or Guidance office queue within the same institution and cycle. Applicants SHALL access only inquiries rooted in their own stable ApplicantIdentity and active admission attempt. [GF-04 §1, §4; GF-21 authorization contract; D-079; FR-033, FR-034]

#### Scenario: Synthetic applicant can access own active inquiry

- **WHEN** an explicitly registered synthetic applicant with current own-identity and active-attempt scope opens an inquiry
- **THEN** the request is allowed only for that applicant's identity, institution, cycle, and attempt
- **AND** a different applicant's inquiry is denied without disclosing its existence.

#### Scenario: Production or unregistered principal is refused

- **WHEN** a production principal or an unregistered local principal requests an inquiry operation, even with an ordinary role or permission grant
- **THEN** the operation is denied and no domain mutation or notice intent is created.

#### Scenario: Revoked applicant or office access is immediately ineffective

- **WHEN** an applicant identity/attempt becomes ineligible, or staff office capability/membership/demo registration is revoked after a page or proposal was loaded
- **THEN** the next snapshot, action, replay, preflight, or confirmation is freshly denied
- **AND** stale page state or prior proposal cannot preserve access.

#### Scenario: Staff cannot cross office, institution, or cycle

- **WHEN** Registrar staff requests a Guidance queue, or staff requests an inquiry outside their active office, institution, or cycle
- **THEN** the request is denied without exposing inquiry metadata or messages.

### Requirement: Applicant-initiated office inquiry lifecycle

The system MUST provide applicant destinations for exactly Registrar and Guidance, derived from currently available synthetic office staff, without exposing a staff roster or applicant data. An applicant MAY create one inquiry for one selected office, list and read their own inquiries, and send messages while the attempt and inquiry are active. Authorized synthetic staff MAY list and read only their own office queue, reply, mark their own read watermark, and resolve an open inquiry. Closed inquiries MUST remain readable but MUST reject new messages. The system MUST NOT provide reassignment, reopening, editing, deletion, attachments, clinical workflow, general employee messaging, or a new retention schedule. [D-079; CAP-028; FR-054 (approved narrower scope; not claimed legacy parity); FR-030, FR-033]

#### Scenario: Applicant chooses an available destination and creates an inquiry

- **WHEN** an eligible synthetic applicant chooses an available Registrar or Guidance destination, supplies a subject of at most 120 characters and a plain-text message of at most 4000 characters, and confirms Send
- **THEN** exactly one inquiry is created for that office and the applicant's identity, institution, cycle, and active attempt
- **AND** the committed receipt contains inquiry/message identifiers, sequence, office, and status, never the raw message body.

#### Scenario: Applicant or office staff sends a reply

- **WHEN** an authorized participant sends a valid plain-text message to an open inquiry
- **THEN** the message is appended at the next strictly increasing sequence under the same inquiry
- **AND** all referenced messages and resulting notice intent commit atomically.

#### Scenario: Closed inquiry stays readable but cannot be changed

- **WHEN** an authorized participant reads a closed inquiry
- **THEN** the scoped snapshot remains available
- **AND** any new send or resolve mutation is refused without appending a message.

#### Scenario: Staff resolves only an own-office inquiry

- **WHEN** active synthetic staff authorized for the inquiry's office and institution/cycle resolves an open inquiry
- **THEN** it becomes closed with actor and timestamp evidence
- **AND** staff cannot reassign, reopen, edit, or delete it.

### Requirement: Shared Actions, exact payloads, and atomic idempotency

Human HTTP adapters and confirmed Xiam tools MUST invoke the same ordinary Admission Actions for create, send, resolve, and mark-read; Queries and preflight MUST remain read-only. Actions MUST validate business rules at their seam, reject unknown authority-bearing fields, trim and validate UTF-8 text and byte limits, and use canonical decimal wire strings for bigint sequence values. Create/send idempotency payloads MUST bind canonical subject/body SHA-256 digests only; neither raw subject nor body may be duplicated in the idempotency payload or receipt. Create/send/resolve MUST use the existing CommandIdempotency boundary and commit inquiry state, sequence/counters, message, audit evidence, durable body-free notification intent, and receipt atomically; external dispatch MUST occur only after commit. Retries MUST freshly authorize and re-scope before returning a receipt, then rehydrate the safe current projection. A repeated key with the same canonical payload MUST return the same operation outcome; the same key with changed payload MUST produce a typed conflict and no second write.

#### Scenario: Exact same-payload retry is safe

- **WHEN** an authorized actor retries a create/send/resolve operation with the same UUID key and canonical payload
- **THEN** the system returns the original operation outcome after fresh authorization and scope checks
- **AND** creates no duplicate inquiry, message, audit transition, or notice intent.

#### Scenario: Changed payload under a used key conflicts

- **WHEN** an actor reuses a UUID key with a changed canonical payload
- **THEN** the system returns a typed conflict
- **AND** leaves inquiry state, messages, audit transition, and notice intents unchanged.

#### Scenario: Retry after revocation is denied

- **WHEN** an actor retries an otherwise valid prior operation after its identity, office, capability, attempt, or demo registration is revoked
- **THEN** fresh authorization denies the retry rather than leaking the prior receipt or scoped projection.

#### Scenario: Concurrent replies preserve unique ordering

- **WHEN** two authorized sends race on the same inquiry
- **THEN** serialization and uniqueness constraints commit distinct contiguous increasing sequences or return a typed conflict
- **AND** no duplicate sequence or partially committed notice/audit state exists.

#### Scenario: Read watermark advances monotonically

- **WHEN** an authorized participant marks an observed message sequence read
- **THEN** only that participant's watermark advances monotonically up to the authorized observed boundary
- **AND** unread count is computed from the resulting scoped state without moving another user's watermark.

### Requirement: Scoped private queries and race-safe snapshots

The system MUST provide a 20-row-plus-one scoped inquiry list with opaque before-ID cursor and metadata-only summaries; summaries MUST exclude bodies and unnecessary personal data. A snapshot MUST preserve the existing CaseConversationSnapshot wire contract, with `thread_type=applicant_office_inquiry`, empty program code, decimal-string IDs/sequences, default 50 and maximum 100 messages, monotonic read/unread projection, and a token only for a returned observed boundary. Conversation tokens MUST use namespace `office-inquiry:<inquiry-id>` so they cannot collide with Program Head case-thread tokens. Snapshot reads MUST use a transaction-consistent boundary and fresh authorization; they MUST NOT mutate domain/read state or serialize messages outside scope. The message-by-ID projection MUST be allowlisted and available only after a mutation. [GF-21; GF-22; FR-030, FR-033, FR-061, FR-062; REQ-VS-026, REQ-VS-027]

#### Scenario: Snapshot token binds this inquiry namespace and observed boundary

- **WHEN** a participant loads an inquiry snapshot and receives a continuation/read token
- **THEN** that token is bound to `office-inquiry:<inquiry-id>` and the observed returned boundary
- **AND** a token for another inquiry or existing Program Head thread is rejected.

#### Scenario: Concurrent append does not falsely mark unseen messages read

- **WHEN** a message is appended concurrently with snapshot paging or read-watermark submission
- **THEN** the snapshot token and read boundary remain limited to messages observed in the consistent snapshot
- **AND** a later/unobserved sequence is not implicitly marked read.

#### Scenario: Queue and unread projection are office-scoped

- **WHEN** office staff lists or reads its queue
- **THEN** it receives only same-office, same-institution/cycle inquiries and its own read/unread projection
- **AND** unrelated-office inquiry identifiers, message bodies, and read state are absent.

#### Scenario: Read query does not mutate inquiry state

- **WHEN** a participant requests options, list, snapshot, message projection, or preflight
- **THEN** those reads do not advance the read watermark or change inquiry/message lifecycle
- **AND** protected reads record any mandatory access audit before data release; preflight creates no inquiry, message, read, or notification business write.

### Requirement: Private body-free notices and safe content boundaries

Every committed message MUST create a deterministic, body-free in-app notification intent after the transaction boundary, addressed to the stable ApplicantIdentity recipient or currently authorized synthetic office recipients as appropriate, excluding the sender. Notice titles/previews MUST be generic and MUST NOT include message text, sensitive subject content, credentials, or transcript content. Dispatch and notification projection/count MUST freshly verify recipient identity, office capability, demo registration, institution/cycle, and inquiry scope; revoked recipients MUST be suppressed. Xiam proposals, audit/operation receipts, list summaries, notification intents/projections, and errors MUST never contain raw conversation transcript. Inquiry messages MUST NOT contain or request passwords, access keys, birthdates, MFA/recovery codes, or clinical credentials; the UI MUST clearly warn against sharing such credentials and sensitive secrets. Personal inquiries MUST NOT grant, suggest, or imply an exception to institutional policy; missing policy evidence remains a refusal. [D-079; FR-032, FR-035, FR-043, FR-082; NFR-009, NFR-017–NFR-022, NFR-055]

#### Scenario: Stable applicant identity receives a safe notice

- **WHEN** a staff reply commits for an applicant
- **THEN** one deterministic in-app intent targets that inquiry's stable ApplicantIdentity, not a mutable email or current login string
- **AND** its title/preview contain no message body.

#### Scenario: Sender excluded and revoked recipient suppressed

- **WHEN** a message is sent by an applicant or staff actor
- **THEN** the sender receives no duplicate participant notice
- **AND** a later revoked or no-longer-scoped recipient receives no notification projection or unread count for that inquiry.

#### Scenario: Policy evidence is missing

- **WHEN** an applicant asks a personal inquiry that lacks authoritative policy evidence
- **THEN** Xiam refuses or offers the ordinary human-office handoff without inventing an answer
- **AND** neither the inquiry nor its content grants a policy exception.

#### Scenario: Credentials and clinical material are excluded

- **WHEN** a user composes an inquiry
- **THEN** the interface warns not to include access keys, passwords, birthdates, MFA/recovery codes, or clinical credentials
- **AND** the feature creates no clinical record, credential workflow, attachment, or raw-transcript forwarding path.

### Requirement: Human-reviewed portal experience

The applicant portal MUST provide a complete human office workflow independent of Xiam: options, index, selected inquiry, compose/review/send, reply, closed state, loading/empty/denied/validation/conflict/server-error/degraded states, and stable retry-key behavior. Before send, the applicant MUST review the exact destination, subject, and message body and explicitly confirm Send. A failed response MUST preserve the draft and retry identity without silently resubmitting changed text. Pages MUST use server-authored URLs, the existing applicant shell and shared case-conversation affordances where applicable, one selected thread at a time, and a mandatory synthetic-data banner. Preserve the useful applicant-chat feel evidenced by legacy `legacy_codebase/application/resources/js/Pages/Portal/AiCompanion.svelte` (bounded centered conversation, visible history, compose/error/length affordances) without claiming the new office workflow existed in legacy or altering legacy chat behavior. [Legacy UI evidence: `docs/legacy-reference/04-ui-ux-observed-baseline.md`; legacy page above; D-079; GF-22; FR-060–FR-062; REQ-VS-026–REQ-VS-028, REQ-VS-031]

#### Scenario: Applicant reviews exact content before sending

- **WHEN** an applicant submits a new message
- **THEN** the final human confirmation displays the exact office, subject where applicable, and message text that will be sent
- **AND** confirmation invokes the ordinary Action, not an assistant-specific write path.

#### Scenario: Applicant can complete workflow without Xiam

- **WHEN** Xiam is unavailable, disabled, or not used
- **THEN** the applicant can still create, read, reply to, and follow up on their own office inquiries through the human portal.

#### Scenario: Retry preserves the exact draft

- **WHEN** network/server failure leaves send outcome uncertain
- **THEN** the draft and UUID key remain stable for an exact retry
- **AND** editing the payload requires a new key and a new explicit review.

#### Scenario: Responsive and accessible states are visible

- **WHEN** the portal is used at 320px, 390px, or 1440px width, or by keyboard/screen reader
- **THEN** navigation, conversation, compose/review confirmation, error/conflict/degraded states, and synthetic banner remain usable and perceivable without hidden success or clipped controls.

### Requirement: Office staff queue and handling experience

The staff workspace MUST provide an index-first queue and selected inquiry detail in the existing staff shell, limited to the actor's active synthetic office and cycle. Staff MAY reply and resolve only; no edit, reassign, delete, or reopen controls or endpoints are permitted. Resolve MUST be explicitly confirmed and idempotent. Navigation and breadcrumbs MUST be server-authored and visible only for registered synthetic principals authorized for that office. The workspace MUST clearly identify synthetic-only data. [GF-04 §4; GF-22; FR-033, FR-035, FR-060–FR-062; REQ-VS-026–REQ-VS-028, REQ-VS-031]

#### Scenario: Authorized staff handles own office queue

- **WHEN** authorized synthetic Registrar or Guidance staff opens the staff inquiry entry
- **THEN** the server-authored queue shows only inquiries for that office, institution, and cycle
- **AND** staff can read, reply, mark their own read watermark, and resolve an open inquiry.

#### Scenario: Resolve requires explicit confirmation

- **WHEN** staff chooses Resolve on an open inquiry
- **THEN** the UI confirms the selected inquiry and irreversible closed effect before invoking the ordinary resolve Action
- **AND** retries with the same key do not create duplicate transitions.

#### Scenario: Navigation does not reveal unregistered access

- **WHEN** navigation is rendered for an unregistered or unauthorized principal
- **THEN** no inquiry entry is exposed as an available destination
- **AND** direct URL requests remain denied by server authorization.

### Requirement: Xiam proposal and confirmation handoff

Xiam MUST use the existing Assistant Tool Catalog, capability definitions, ToolPolicyGate envelope, proposal service, and confirmation path. It MAY read safe destination options and propose open/reply operations through exact typed `_command_input` payloads after read-only preflight. Proposal generation MUST NOT write inquiry/message/read state, dispatch a notice, or call an Action. A proposal MAY contain only minimized applicant-authored draft text needed for that same applicant's explicit review and confirmation; it MUST NOT include credentials, staff-authored text, unrelated applicant content, or a raw conversation transcript. Only explicit authenticated human confirmation with server-confirmed execution identity and UUID operation key MAY execute, after fresh authorization and preflight, by invoking the same ordinary Admission Action used by the human UI. The design MUST NOT create another router, confirmation path, AI-only capability, arbitrary actor/recipient/institution input, direct database path, or policy exception. Existing read-only/emergency/cancel/revocation gates MUST block confirmation. [D-079; FR-056–FR-058; GF-21; Xiam architecture spine; NFR-020–NFR-022]

#### Scenario: Proposal preflight is read-only

- **WHEN** Xiam proposes opening or replying to an inquiry
- **THEN** it validates scope and payload without creating an inquiry, message, read mutation, audit mutation, or notification intent
- **AND** the proposal contains only the minimized applicant-authored text required for human review and the exact typed action.

#### Scenario: Confirmation executes one shared Action

- **WHEN** an authenticated user explicitly confirms a valid proposal while ordinary policy gates allow execution
- **THEN** the existing confirmation service freshly authorizes and invokes the corresponding ordinary Action with stable execution identity and UUID key
- **AND** exactly one inquiry/message is committed even if confirmation is retried.

#### Scenario: Gate or revocation blocks confirmation

- **WHEN** confirmation is attempted in read-only/emergency/cancelled/revoked state, or after applicant/office scope is revoked
- **THEN** confirmation is refused and creates no inquiry, message, audit transition, or notice intent.

#### Scenario: No policy exception via inquiry

- **WHEN** Xiam receives a request to waive, override, or infer an exception to policy based on a personal inquiry
- **THEN** it refuses the exception and may offer only the authorized ordinary office handoff.

#### Scenario: No raw transcript or credential forwarding

- **WHEN** Xiam prepares a proposal from conversation context
- **THEN** it forwards only the user-reviewed, minimized inquiry text and typed target operation
- **AND** it does not auto-forward the raw transcript, actor/recipient/institution authority fields, passwords, access keys, birthdates, MFA/recovery codes, or clinical credentials.

### Requirement: Synthetic developer acceptance and production refusal

The feature MUST ship a dedicated additive synthetic demo seeder and documented handoff credentials/recreation path, using existing active SYN institution/cycle/window prerequisites without resetting unrelated demo state. Ownership collisions MUST fail closed; seeds MUST create clearly synthetic applicant, Registrar, and Guidance actors and clickable inquiries through ordinary Actions. Production/live actors MUST remain denied until institutional privacy approval and a separately approved change authorizes any future enablement. Completion evidence MUST distinguish deterministic fake-model integration from live-model claims and demonstrate applicant and staff browser journeys at 320px, 390px, and 1440px. Acceptance verification SHOULD stay focused on a compact domain invariant check, Xiam confirmation integration, and actual portal/staff browser flows rather than duplicating a broad permanent test matrix. [GF-03 §§6–7; GF-24 handoff; FR-071, FR-074–FR-075; NFR-037, NFR-047, NFR-051–NFR-054]

#### Scenario: Seeder adds isolated synthetic actors and inquiries

- **WHEN** the dedicated inquiry seeder runs against the approved local synthetic prerequisites
- **THEN** it creates only owned demo identities, access credentials, Registrar/Guidance staff, and inquiry examples through ordinary Actions
- **AND** it does not reset/reseed existing passwords, MFA, cycles, programs, quotas, or unrelated records.

#### Scenario: Seeder ownership collision fails closed

- **WHEN** an existing identity/account is not owned by this dedicated feature seeder
- **THEN** the seeder refuses to claim, overwrite, or mutate it.

#### Scenario: Synthetic demonstration is not production readiness

- **WHEN** the synthetic feature passes its developer acceptance checks
- **THEN** evidence is labelled synthetic and fake-model where applicable
- **AND** no live-data access, production eligibility, institutional privacy approval, or pilot/production clearance is claimed.

#### Scenario: Clickable end-to-end human and confirmed-assistant paths

- **WHEN** a developer uses the documented seeded credentials and URLs
- **THEN** an applicant can create and reply, and own-office staff can queue, reply, and resolve through real browser pages

- **AND** a separately confirmed Xiam proposal creates exactly one corresponding inquiry/message through the shared Action
- **AND** denied scope, revoked access, duplicate/replay, body-free private notices, and responsive 320/390/1440 layouts are evidenced.


### Requirement: Safe index availability and owned-resource denial

The system MUST distinguish feature availability for the current actor from authorization to a particular inquiry. An applicant document/index request for an actor who is not eligible and explicitly registered in the approved synthetic fixture MUST render a safe unavailable/denied state in the existing applicant shell, not expose a raw JSON error page. The page MAY explain that inquiries are unavailable for this account and MUST NOT promise a Registrar/Guidance handoff unless current authorized destinations exist. This presentation MUST NOT make private inquiry queries or mutations succeed. A request for an inquiry resource outside the actor's current own scope MUST remain an opaque generic 404 with private, no-store response, whether submitted as a document request, snapshot, or other private resource operation.

#### Scenario: Unregistered applicant index shows unavailable state

- **WHEN** an authenticated applicant without a currently valid, explicitly registered synthetic inquiry actor requests the applicant inquiry index as a document
- **THEN** the response renders a safe unavailable/denied state within the existing applicant shell instead of a raw JSON error
- **AND** no inquiry metadata, destination promise, or private query result is disclosed, and direct read/write requests remain denied.

#### Scenario: Owned fixture applicant sees the index

- **WHEN** an explicitly owned synthetic applicant fixture passes fresh identity, attempt, institution, cycle, and feature-capability checks
- **THEN** the applicant index renders with only that actor's authorized inquiry history and currently available destinations
- **AND** no actor is registered merely because its account, route, institution, or environment appears synthetic.

#### Scenario: Foreign inquiry remains an opaque 404

- **WHEN** an actor with an otherwise valid feature session requests another applicant's inquiry detail or snapshot
- **THEN** the system returns the existing generic private, no-store 404 behavior
- **AND** it does not replace this resource-level denial with the feature-level unavailable page or reveal resource existence.

### Requirement: Owned synthetic fixture and canonical demo discovery

The developer demo path MUST integrate the dedicated inquiry fixture into the canonical local-demo discovery/setup without resetting or mutating unowned accounts, credentials, MFA, lifecycle, or shared database state. It MUST retain the dedicated seeder's prerequisite, ownership-collision, and synthetic-only safeguards and use ordinary inquiry Actions for demo records. If provenance/ownership for a candidate applicant cannot be proven, setup MUST NOT register or change that candidate; it MUST leave that actor unavailable and expose only the separately owned inquiry fixture.

#### Scenario: Canonical demo setup exposes the dedicated inquiry fixture

- **WHEN** a developer follows the canonical local-demo discovery/setup path with approved synthetic foundation prerequisites
- **THEN** the separately owned inquiry demo actor and clickable Registrar/Guidance examples can be discovered and seeded additively
- **AND** unrelated accounts, credentials, MFA, foundation state, and database records are not reset or adopted.

#### Scenario: Unverified candidate provenance fails closed

- **WHEN** an applicant's fixture ownership/source cannot be verified
- **THEN** the system does not register, grant, repair, or mutate that account for inquiries
- **AND** the applicant index remains in its unavailable state while the independently owned fixture remains available.

### Requirement: Official applicant Office navigation in Messages

An eligible registered applicant MUST retain a server-authored Office entry in the Messages shell at `/applicant/admission-support`, independent of Xiam and case-thread capability. The Offices group MUST reuse the existing `ApplicantOfficeInquiryAccess`, Queries, Actions, exact inquiry IDs, `beforeId` list-cursor behavior, namespaced snapshot tokens, and synthetic-only denial. It MUST NOT serialize Office summaries unless office authorization succeeds, expose staff roster/PII, or merge with `RecordThread` data. Optional search SHALL inspect only a bounded, trimmed subject query (maximum 120 characters), never body/sender/contact data; any continuation used while searching MUST be bound to the Office namespace and exact search. Existing HTML index/detail entry points remain during caller migration and MUST be removed only after navigation, notice, Xiam, practice and deep-link consumers point to the canonical Messages group and selected inquiry.

#### Scenario: Eligible applicant opens the Office group without Xiam

- **WHEN** an eligible, explicitly registered synthetic applicant navigates to Messages with Xiam unavailable or unused
- **THEN** the Offices group shows only that applicant's currently authorized Office summaries using the existing inquiry IDs and pagination
- **AND** selecting an inquiry loads its existing Office workspace/detail and exact history through fresh office authorization.

#### Scenario: Office-only applicant has no case participation

- **WHEN** an eligible synthetic applicant is authorized for Office inquiries but not a case thread
- **THEN** the Messages shell and Office group remain available under office authority
- **AND** no case thread, subject, count, cursor, unread state or message is disclosed.

#### Scenario: Search and cursor remain office-scoped

- **WHEN** an eligible applicant searches an Office subject or requests a continuation
- **THEN** only the bounded subject field is searched, and the cursor is scoped to the same actor, current inquiry eligibility and search
- **AND** a case cursor or same-numbered case thread cannot select or reveal an inquiry.

#### Scenario: Existing caller migration preserves exact inquiry

- **WHEN** an existing navigation, notice, Xiam typed link, practice link, or browser deep link targets an inquiry during cutover
- **THEN** it opens the Offices group with the same inquiry ID and canonical selected detail
- **AND** the old HTML path is removed only after that consumer is migrated.

#### Scenario: Production denial survives grouped presentation

- **WHEN** a production or unregistered principal requests the Messages shell or Offices group
- **THEN** current `ApplicantOfficeInquiryAccess` synthetic-only denial still applies and no inquiry metadata or mutation is exposed.

### Requirement: Office presentation context and minimal identity projection

The Office Messages adapter SHALL use opaque, non-authoritative presentation keys that partition in-memory state by authenticated principal/session generation, exact Office attempt/cycle/office and inquiry ID. It MUST NOT expose raw session IDs or persist protected text/context in browser storage. The existing Office authorization remains authoritative. Authorized Office summaries MAY include only applicant display name and exact reference code after the existing fresh inquiry `canRead`, synthetic-demo guard and required access audit. They MUST NOT disclose DOB, contact data, access keys, scores, other choices, staff recipients or support identity search. Subject-only search remains unchanged.

#### Scenario: Office context key and same-ID case root stay isolated

- **WHEN** a same-user new session, different Office attempt, or same-numbered case thread is loaded
- **THEN** Office drafts/pending messages do not carry across those contexts, and its cursor/token remains office-scoped without exposing raw session identity.

#### Scenario: Office applicant DTO follows exact resource authorization

- **WHEN** an authorized synthetic office staff member loads a bounded own-office inquiry summary/detail
- **THEN** at most applicant display name and exact reference code are projected after the existing resource check and audit
- **AND** foreign, revoked, production/unregistered, or unaudited projections disclose no identity fields.