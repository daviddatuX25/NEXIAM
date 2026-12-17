## ADDED Requirements

### Requirement: Existing scoped follow-up queue owns pending academic work
The system SHALL preserve the existing per-program Follow-up queue and canonical Targeted Follow-up Case semantics. Navigation count and accessible tab attention dot MUST derive from the same effective unresolved targeted-review facts, after current institution, program/year, actor and practice-scope checks. Pending review, unread messages and unread notifications MUST remain distinct states. Digital or verified-paper effective resolution MUST remove the case from pending attention consistently.

#### Scenario: Referral remains pending after viewing it
- **GIVEN** one eligible unresolved referral for the actor's assigned program
- **WHEN** the actor reads its notice and opens the applicant or a discussion
- **THEN** the program badge and Follow-up tab continue indicating one pending review until the review is resolved
- **AND** no second queue or applicant lifecycle status is created

#### Scenario: Resolution and foreign scope
- **WHEN** a referral is effectively resolved digitally or by approved paper evidence, or an actor lacks its exact program/year scope
- **THEN** that referral SHALL NOT contribute to the actor's pending count or attention dot
- **AND** page search filters SHALL NOT alter the underlying navigation count

### Requirement: Referral notices are transactional and recipient-scoped
The system SHALL emit a generic in-app notice from either successful referral-opening path through one domain side-effect seam. Intents MUST persist transactionally, enqueue only after commit, and deduplicate the exact referral generation. Recipient enumeration MUST use an explicitly approved current Program Head/owning-Dean policy and fresh GF-21 scope; it MUST NOT infer recipient authority from broad role or department membership. An unresolved recipient-policy decision MUST block emitter activation. Notices MUST NOT expose scores, applicant contact, referral prose or private counselor content. This cut SHALL NOT add applicant/email delivery or silently mass-backfill historical referrals.

#### Scenario: Commit, replay and rollback
- **GIVEN** an approved recipient policy and an eligible target-program reviewer
- **WHEN** a referral is committed and the same command is replayed
- **THEN** exactly one logical notice per recipient/channel/referral generation is retained
- **AND** a rolled-back referral produces no delivered notice

#### Scenario: Lost authority
- **WHEN** the reviewer is deactivated, reassigned or no longer authorized before delivery, retry or target navigation
- **THEN** the old notice SHALL NOT disclose protected content or grant access
- **AND** unrelated programs and applicants SHALL NOT receive staff referral notices

### Requirement: Academic applicant entry preserves exact context
The system SHALL use the current canonical applicant-support route, explicitly resolve the requested applicant/program/year and freshly authorize their relationship. It MUST NOT substitute the first permitted program, accept tab/thread parameters as authority, or retain a missing route name via a compatibility alias. General review and explicit conversation deep links SHALL land on their corresponding view, preserving valid browser Back/reload context.

#### Scenario: Multi-program reviewer opens BSIT
- **GIVEN** a Dean authorized for multiple programs and a BSIT referral link
- **WHEN** the link is opened
- **THEN** the resolved context remains this applicant and BSIT in the authorized year
- **AND** no other program is silently substituted

#### Scenario: Foreign or stale link
- **WHEN** the requested program, year, applicant relationship or selected conversation is unauthorized or mismatched
- **THEN** the system SHALL return a safe denied/not-found result without protected data or fallback conversation

### Requirement: Protected academic review is bounded and issuance-aware
The system SHALL enforce D-080 as amended by founder-approved design §13 before serializing protected results or case context. Fresh exact-program authority plus an effective unresolved targeted referral SHALL authorize bounded academic review before applicant-facing issuance; the existing qualifying released-result/relationship path SHALL remain independently valid. Prepared/printed-ready alone MUST NOT grant access or count as issued. The academic page SHALL expose only permitted current academic results/sheet, targeted referral reason/state, advising outcome, own-program advisory context and explicitly shared program-relevant counselor context. Private unrelated counseling notes, other-program records, raw sheets, confidential norm tables and Guidance-only mutations MUST remain excluded. Published program/year advising notes MUST remain distinguishable from case notes.

#### Scenario: Printed-ready without a qualifying relationship
- **GIVEN** a ready document and current print receipt but neither an effective unresolved referral nor a qualifying released-result relationship
- **WHEN** an academic actor opens the case
- **THEN** the system SHALL retain the safe summary/blocked state with an actionable non-sensitive reason
- **AND** SHALL NOT invent a release or expose protected scores

#### Scenario: Authorized protected review
- **GIVEN** qualifying release evidence, assigned program authority and acknowledged selection or targeted follow-up
- **WHEN** the academic actor opens this applicant's review
- **THEN** the bounded shared read-only presentation and required protected-access audit SHALL apply
- **AND** unclassified/private counselor prose and other-program data SHALL NOT be serialized

### Requirement: Case page and Messages converge on one selected conversation
The system SHALL reuse the same exact RecordThread root, conversation component, snapshot/send/read authorities and actor/root read watermark across the applicant review and Messages. It SHALL render one selected transcript/composer per page, with clear persistent audience and applicant/program identity. Staff discussion and Applicant conversation MUST remain separate immutable audiences. Office inquiries SHALL retain their independent domain identity and protocols. Navigating between surfaces MUST NOT create a thread, duplicate a message, automatically open a second browser window or transfer a draft to a different audience.

#### Scenario: Same conversation through both entry points
- **GIVEN** an authorized exact case thread
- **WHEN** staff use Open in Messages and View academic review
- **THEN** both views SHALL resolve the same thread and exact applicant/program/year
- **AND** browser Back and reload SHALL preserve valid selection without root creation

#### Scenario: Audience separation
- **WHEN** an academic reviewer switches from Staff discussion to Applicant conversation
- **THEN** the selected root and audience label SHALL change explicitly
- **AND** staff-only content, its counts and drafts SHALL NOT appear to the applicant
- **AND** Guidance SHALL NOT gain new applicant-outreach authority

#### Scenario: Explicit conversation opening
- **WHEN** an authorized actor chooses to start a conversation and submits its subject, actual first message and stable operation key
- **THEN** the current domain Action SHALL atomically create the appropriate audience root and first message
- **AND** simply opening a referral or empty conversation list SHALL create neither

### Requirement: Attention and recovery remain consistent across surfaces
The system SHALL use the existing observation-token and monotonic read-watermark protocol and shared attention pulse. Reading messages on one surface SHALL reconcile unread state on other entry points without completing a review or marking a bell notice read. Uncertain sends MUST retain the captured body/key for authorized exact replay; closed/read-only roots MUST reject new sends while preserving permitted historical reads/replay. Account/session/context loss MUST clear protected content and pending mutations without replay under a different principal.

#### Scenario: Read propagation without workflow completion
- **GIVEN** unread incoming messages and an unresolved review
- **WHEN** the user actually observes messages in either authorized conversation surface
- **THEN** the shared unread marker SHALL advance only through the observed sequence and reconcile Messages attention
- **AND** the pending review remains unresolved and the other audience retains its independent unread state

#### Scenario: Uncertain send and context change
- **WHEN** a send response is lost, the root closes, or the authenticated account/program context changes
- **THEN** exact captured retry SHALL follow current read/replay authorization without a second message
- **AND** new sends to a closed root SHALL fail safely
- **AND** a replacement account SHALL receive no old protected content, draft or automatic replay

### Requirement: Conversation opening consumes authoritative receipts without widening recipients
The UI SHALL consume the existing applicant-conversation JSON opening receipt, select its exact committed root and preserve the captured operation key/body through uncertain retries. Notification recipient derivation SHALL use current exact-root eligibility, exclude the sender and include other participants only as authorized by the existing domain contract. An empty eligible recipient set MUST NOT trigger an unchecked identity fallback or fail an otherwise authorized conversation open.

#### Scenario: Opening has no eligible notice recipient
- **GIVEN** an authorized academic opener and an applicant with no currently readable linked recipient account
- **WHEN** the permitted conversation-opening Action succeeds
- **THEN** the root, actual first message and receipt SHALL commit without an ineligible notice or class-resolution failure
- **AND** the UI SHALL handle the returned JSON receipt rather than expect an Inertia page

#### Scenario: Co-participant notification
- **GIVEN** two currently eligible academic participants in an applicant-support root
- **WHEN** one sends a message
- **THEN** notices SHALL follow the existing current-participant contract, excluding the sender and unauthorized Guidance/Registrar
- **AND** no message body or private subject SHALL be copied into notice previews

### Requirement: Existing hub entry and bounded discovery stay coherent
Program conversation collections SHALL provide authorized continuation or an explicitly bounded preview with an exact-scope complete-list link. Shared attention refresh MUST reconcile visible bounded collection unread state without a second polling owner. Pagination MUST NOT advertise denied-only candidate existence, and badge discovery MUST satisfy the existing bounded-query contract without loading every transcript/root for per-row work. Office-inquiry HTML/AI convergence is outside the founder-approved minimal cut.


#### Scenario: Authorized continuation and denied-only history
- **GIVEN** more than twenty authorized program conversations or more than five hundred denied candidates
- **WHEN** the user traverses the bounded collection
- **THEN** authorized continuation or a complete-list destination SHALL remain reachable
- **AND** denied-only roots SHALL NOT create an existence/continuation signal or skip readable history

#### Scenario: Incoming attention on an open program page
- **WHEN** the shared messaging revision changes while a program conversation preview remains mounted
- **THEN** its bounded attention projection SHALL reconcile through the existing shared pulse or defer clearly to the scoped Messages destination
- **AND** no additional global poller or unbounded transcript/root enumeration SHALL be introduced

### Requirement: Academic staff can initiate from Messages with exact target selection
The staff Messages case group SHALL offer Start conversation to currently authorized academic reviewers. The program selector SHALL contain only currently authorized active programs in the actor's institution/year. Multiple-program reviewers MUST explicitly select a program unless an exact validated program context is already selected; the system MUST NOT substitute the first permitted program. A sole authorized program MAY be preselected. Applicant discovery SHALL be bounded, name/reference-only and limited to cases eligible under existing case-opening authority; submission SHALL recheck that authority through the existing Actions.

#### Scenario: Dean chooses among owned programs
- **GIVEN** a Dean authorized for multiple programs
- **WHEN** Start conversation is opened from unfiltered Messages
- **THEN** no arbitrary program or applicant SHALL be selected
- **AND** choosing a program SHALL load only its eligible applicants before audience, subject and first message are submitted
- **AND** success SHALL select the committed exact root/program/year in Messages without opening another window

#### Scenario: Target changes and late discovery responses
- **WHEN** program, applicant or audience changes before submission
- **THEN** the previous applicant/results and unsent draft SHALL NOT transfer to a different target/audience
- **AND** a late search response SHALL NOT repopulate a stale program or principal context
- **AND** captured uncertain operations SHALL remain immutable until exact retry or explicit abandonment

#### Scenario: Scope loss and forged context
- **WHEN** a foreign program/year is requested or eligibility/authority is lost after discovery
- **THEN** discovery/submission SHALL fail safely without fallback, private notes, scores or unrelated applicant disclosure
- **AND** no new thread or message SHALL be created by navigation or discovery

### Requirement: Academic review reuses the existing advising display
The existing applicant advising page SHALL retain its layout, Academic review and Discussion tabs, navigation and workflow controls. Academic review SHALL reuse Guidance's read-only assessment/TABFM display modules with a server-authorized exact-program projection, not the unrestricted Guidance support object. It SHALL show available compatibility, benchmark radar, cutoff comparison, explanations and attributable version/time/applicability without inventing missing evidence. Private counselor prose, unrelated programs, raw responses and Guidance mutation controls MUST remain excluded. Any academic/vocational background SHALL use the explicitly approved field allowlist in design §12.

#### Scenario: Scoped shared analysis presentation
- **GIVEN** an authorized PH or owning Dean and an applicant satisfying existing protected-view prerequisites
- **WHEN** Academic review is opened for an explicit program/year
- **THEN** shared display modules SHALL show only that program's permitted evidence and approved background
- **AND** nested drivers, radar data, recorded evidence and vocational targets SHALL NOT disclose other programs
- **AND** Guidance's existing advising actions SHALL remain separate from academic read-only presentation

#### Scenario: Analysis missing or noncurrent
- **GIVEN** protected access succeeds but analysis is absent, unavailable, failed or noncurrent
- **WHEN** Academic review is opened
- **THEN** a labelled TABFM section SHALL remain visible with a safe truthful state
- **AND** historical or invalid-provenance evidence SHALL NOT be represented as current validated advice

#### Scenario: Existing page and mobile continuity
- **GIVEN** Guidance or an academic reviewer opens the existing applicant page
- **WHEN** navigating Academic review/Discussion or viewing at 390px width
- **THEN** existing tabs, navigation and workflow controls SHALL retain their behavior
- **AND** academic chart and explanations SHALL stack vertically without horizontal document overflow

### Requirement: Referred academic review and applicant issuance are independent
A completed F2F referral decision SHALL initiate the existing exact-current portal-copy issuance workflow under fresh release authority. Effective unresolved target-program referral access SHALL NOT wait for that asynchronous delivery. Result issuance, follow-up resolution and admission clearance SHALL remain independent. Defer SHALL retain existing behavior; queued delivery MUST NOT be represented as released or physically handed over.

#### Scenario: Referral review before portal issuance
- **GIVEN** an accepted scored applicant with an effective unresolved referral and no issued result
- **WHEN** the currently authorized target-program PH or owning Dean opens Academic review
- **THEN** permitted available scores, scoped saved analysis and shared referral context SHALL be accessible with the established audit
- **AND** permitted academic sheet/discussion access SHALL follow the same referral authority
- **AND** applicant result access SHALL still require actual qualifying issuance

#### Scenario: Effective referral access ends
- **WHEN** referral-derived eligibility ends through effective digital/paper resolution, supersession or actor scope loss
- **THEN** preissuance access SHALL be denied unless another independently valid access path remains
- **AND** unrelated print evidence or historical referral existence SHALL NOT substitute for current authority

#### Scenario: F2F referred result delivery
- **WHEN** an eligible completed F2F referral commits and its exact-current document successfully passes existing delivery checks
- **THEN** the existing portal issuance SHALL make that result available to the applicant with idempotent receipt/notice behavior
- **AND** the follow-up SHALL remain unresolved without manufactured physical print/handover evidence
- **AND** delayed workers SHALL retain current decision/document, retraction and actor-authority guards


