## ADDED Requirements

### Requirement: Issuing authority and program placement are distinct

The system SHALL persist server-authorized issuing scope separately from nullable program_id. Registrar/Guidance may issue a general notice or attach it to an active same-institution program; academic publishers SHALL attach only their own currently active program. A program attachment SHALL always exclude the notice from general homepage/directory placement. Issuer and destination SHALL be immutable after creation; rerouting SHALL require reasoned withdrawal and a newly authorized notice. CapabilityAuthorizer SHALL remain authoritative, with separate manage/publish operations and no role middleware bypass.

#### Scenario: General office notice
- **GIVEN** an authorized Registrar or Guidance publisher
- **WHEN** a notice is released without a program attachment
- **THEN** it is eligible for the general public surfaces within its publication window

#### Scenario: Office notice targets a program
- **GIVEN** an authorized Registrar or Guidance publisher
- **WHEN** they attach an announcement to an active same-institution program
- **THEN** it is eligible only in that program's public announcement context
- **AND** it never appears in the homepage ticker or general announcement list

#### Scenario: Academic publisher chooses a destination
- **WHEN** a program head/dean submits a notice
- **THEN** the destination must be a currently owned active program
- **AND** missing, foreign-institution, inactive or unowned destinations are denied without mutation

#### Scenario: Revoked authority or attempted rerouting
- **WHEN** capability/profile/source scope is revoked before a command, or an update attempts to change issuer/destination
- **THEN** fresh domain authorization/state validation rejects it without new receipt, revision or audit

### Requirement: Versioned transactional announcement lifecycle

The system SHALL support draft save, explicit publish/schedule, publish-authorized correction and reasoned withdrawal without hard deletion. Each successful mutation SHALL atomically commit the version check, snapshot including program placement, attributable audit and payload-bound receipt. Receipt replay SHALL recheck its recorded operation capability. Stale revisions/altered replay SHALL produce typed recoverable failures rather than HTTP 500.

#### Scenario: Publication or correction is retried
- **WHEN** the same authorized actor retries the same operation/target/request_id/normalized payload
- **THEN** the prior result is returned without another announcement, revision or audit
- **AND** changed payload or revoked required capability is rejected

#### Scenario: Published notice is corrected
- **WHEN** an authorized publisher saves the current revision
- **THEN** the new public snapshot preserves issuer/destination and previous history
- **AND** a blank publication start preserves the established start and a manage-only author cannot correct released content

#### Scenario: Notice is withdrawn
- **WHEN** an authorized publisher supplies a valid reason
- **THEN** general/program list, detail and ticker stop exposing the notice
- **AND** authorized staff retain its immutable content and withdrawal history

### Requirement: Bounded short announcement subject

The existing title SHALL be the single canonical subject/short lead, with a 1–80 character server limit and live form counter; the ticker SHALL NOT use a separate lead_title field, summary or full body. Summary SHALL be limited to 160 characters, body to 10000; both SHALL render escaped. Publication end SHALL be later than effective start.

#### Scenario: Staff prepares a ticker title
- **WHEN** staff edits Subject / short title
- **THEN** the form explains its short headline purpose and shows the character count
- **AND** overlong/blank content or invalid dates return field errors preserving input without partial save

#### Scenario: Markup-shaped content
- **WHEN** a title or detail contains HTML-like text
- **THEN** it is rendered as text and cannot execute or inject HTML

### Requirement: Homepage announcements are general Registrar and Guidance only

Homepage alerts SHALL contain at most three currently eligible published notices issued by Registrar/Guidance with program_id null, regardless of the optional is_featured flag. Program, HR, campus and unmapped legacy sources SHALL NOT be promoted there. Public general list/detail and program list/detail SHALL use consistent current-institution/lifecycle/window/source/placement eligibility. Unmapped migration rows SHALL fail closed without rewriting historical issuer attribution.

#### Scenario: Mixed sources and program attachments exist
- **WHEN** the homepage or general announcement directory is read
- **THEN** only qualifying general Registrar/Guidance notices appear
- **AND** an office-issued program attachment is excluded just like an academic-issued program notice

#### Scenario: Publication window boundary or inactive program
- **WHEN** time reaches starts_at or ends_at, or an attached program is deactivated
- **THEN** notice eligibility begins at starts_at, ends at ends_at, and inactive program content is unavailable publicly
- **AND** direct URLs apply the same denial as listings/tickers

### Requirement: Minimal scoped news marquee

The homepage and program page SHALL render their own eligible short titles in a thin right-to-left strip below the existing nav within its sticky header. The latest founder review permits subtle issuer/program-code badges and stronger segment separation, with an Urgent severity badge only for urgent notices. Normal notices SHALL remain visible without a severity label. The strip SHALL NOT resemble another navigation menu or display Campus updates, View all, or visible play/pause controls. It SHALL be absent, including reserved space, when empty. Theme tokens, readable contrast, navbar defaults, modest radius and applicant wayfinding SHALL remain unchanged; badge metadata SHALL NOT affect placement or authorization.

#### Scenario: Visitor reads the homepage or program header
- **WHEN** eligible alerts exist
- **THEN** concise title links have clear separators and subtle issuing-office/program badges
- **AND** the program page never substitutes a general/cross-program ticker

#### Scenario: Ordinary and urgent notices share a ticker
- **WHEN** the ticker contains normal and urgent notices
- **THEN** only urgent notices display the red Urgent badge, and normal notices remain without a severity badge
- **AND** program codes identify program context without moving a program-attached notice onto the homepage

#### Scenario: No eligible announcements
- **WHEN** the page's filtered alert collection is empty
- **THEN** no ticker, empty label, reserved gap, placeholder news or playback controls appear

#### Scenario: Visitor stops motion or requests reduced motion
- **WHEN** the visitor hovers/focuses, uses discoverable pointer/keyboard persistent stopping, requests reduced motion, or hides the page
- **THEN** automatic motion stops appropriately and original titles remain accessible/manual
- **AND** repeat copies are inert/aria-hidden, stop survives the current visit, no automatic audio/live-region repetition occurs, and motion/observers clean up on unmount

#### Scenario: Sticky header height changes
- **WHEN** a visitor scrolls or uses public anchor navigation on desktop/mobile
- **THEN** the ticker remains below nav and target headings are not obscured or horizontally overflowed

### Requirement: Lower homepage section is general public policies

The lower homepage news/announcement list SHALL be replaced by Public policies containing only eligible general published PublicPolicy revisions. The same-institution designated `kind=privacy` revision is the canonical public privacy notice and new intake consent source. There SHALL be no recent-news/announcement card list. Internal workflow settings SHALL NOT become public policies; legacy `PrivacyPolicy` records and attempt FKs remain historical provenance only.

#### Scenario: Homepage policy area is populated
- **WHEN** general and program policy records exist
- **THEN** the homepage and general policy directory display only approved general policies
- **AND** program documents are reachable only from their owning program context

#### Scenario: Designated privacy policy is read or unavailable
- **WHEN** a visitor opens canonical Privacy Policy
- **THEN** the exact currently designated published PublicPolicy revision is displayed without creating consent
- **AND** the no-designation state is truthful without falling back to a legacy active row, invented legal text or effective date

### Requirement: Public program detail destination

Actual active program cards SHALL link to their current-institution program detail page. That page SHALL show canonical name/code, published short/full description, approved photos/captions, an exact-program title ticker, full announcement reading links and program-specific public policies. Program content SHALL NOT be duplicated into the homepage policy/news sections. Missing unpublished media/description SHALL be an honest data state, not invented stock content or fake copy.

#### Scenario: Visitor follows a program card
- **WHEN** the card links an active catalog program
- **THEN** the matching detail page shows that program's published profile/photos and eligible notices/policies
- **AND** foreign, inactive or unowned public-program lookup does not reveal another institution's content

#### Scenario: Program has no published photos or text
- **WHEN** a valid active program has no published public profile
- **THEN** canonical identity and eligible program notices/policies remain truthful
- **AND** missing photos are omitted and descriptive content absence is clearly identified

### Requirement: Program-head-owned public profile editing

Program heads/deans with explicit public-profile manage/publish capability SHALL edit only current own-program description/photo content through a separate editor from Setup/My Programs. This SHALL NOT grant institution-wide setup or changes to canonical code/name/department/activation, quota or applicant records. Draft and publication SHALL be distinct; revision/replay/audit/scope checks SHALL protect save and publish.

#### Scenario: Program head edits public details
- **WHEN** an authorized head selects an owned program in Setup/My Programs
- **THEN** a separate Edit public details page provides bounded short/full descriptions, ordered photo/alt/caption fields and public preview
- **AND** canonical identity remains readonly, Save draft does not change published content, and explicit publication creates the new attributable snapshot

#### Scenario: Own-program scope is lost
- **WHEN** current program assignment/profile activation/capability is revoked before save or publish
- **THEN** the Action denies despite a previously loaded editor and no public snapshot changes

### Requirement: Safe program photos and publication readiness

Program photos SHALL use validated bounded image inputs, required alternative text, current-program ownership, actual media readiness and immutable published references. Draft/rejected/unpublished media SHALL remain private; public access SHALL resolve only eligible published program/profile media. Failed validation/readiness SHALL not publish partial content. Storage/readiness conventions SHALL be resolved before the upload implementation, never stubbed as successful.

#### Scenario: Photo is unsafe or unready
- **WHEN** a file has disallowed MIME/dimensions/size, is from another program, lacks required alt text or fails readiness
- **THEN** author receives specific feedback and no profile/public media publication occurs

#### Scenario: Photo order or cover changes
- **WHEN** an authorized head publishes a revised order/cover
- **THEN** the public page uses the new immutable snapshot and referenced historical media is not destructively deleted

### Requirement: Program policies retain independent authority

Program/general public policies SHALL remain separate versioned documents, not announcement-type rows. `PublicPolicy.kind` SHALL be a draft classification `policy|privacy`; it may change only before the policy has ever been published or referenced by an admission attempt. A kind saved into each new `PublicPolicyRevision` is immutable; old revisions retain nullable/unknown kind and MUST NOT be backfilled from the current root. The existing PublicPolicy workspace SHALL expose kind on Create and unpublished Edit. `is_designated_intake` is separate institution-level selection metadata, NOT a draft checkbox or revision field. A new `DesignateIntakePublicPolicy` operation SHALL select only an already published general privacy policy with a valid same-policy published snapshot, using the existing `PublicPolicySourceAuthorizer` and `communications.policies.publish` authority. It SHALL carry target `expected_revision` and nullable `expected_intake_policy_id`, create the ordinary command receipt/audit, serialize on the institution lock, and enforce at most one selected row per institution. Replacing selection clears only the previous same-institution designation flag; it MUST NOT edit/withdraw its content or pointer. Withdrawal retains the selected row flag/identity but removes eligibility by status; no automatic replacement or fallback. No new role, grant or central approval stage is added. Legacy PrivacyPolicy rows, edit history and attempt FKs remain historical provenance; the legacy `/setup/privacy` writer is retired. Announcement/profile permissions alone SHALL NOT grant policy publication.

#### Scenario: Announcement or profile publisher attempts policy publication
- **WHEN** an actor lacks the separately established policy capability/scope
- **THEN** policy publication is denied and no new legal/policy content is activated

#### Scenario: Office clerk publishes within scope
- **GIVEN** a current Registrar or Guidance Clerk with the corresponding announcement or policy publish capability
- **WHEN** the clerk publishes a valid document issued by their own office
- **THEN** publication succeeds with version/replay/audit guarantees
- **AND** another office's issuer or unauthorized program ownership remains denied under its own authority; current intake designation changes require the existing policy publish capability

#### Scenario: Public readers do not see internal revision metadata
- **WHEN** a visitor reads a public policy or the canonical Privacy Policy
- **THEN** the page shows the published content and publication date when available, without revision numbers, revision identifiers, or content digests
- **AND** revision metadata remains available to authorized policy management views

#### Scenario: Draft kind changes before first publication
- **GIVEN** an authorized publisher editing an unpublished policy with no consent references
- **WHEN** they change its kind and save
- **THEN** the new draft revision records that classification and no public/intake source changes

#### Scenario: Published or referenced policy kind is immutable
- **WHEN** an actor tries to change the kind after publication or an admission reference exists
- **THEN** the ordinary save Action returns a field error and creates no revision, receipt or audit

#### Scenario: Designation is an explicit operation after publication
- **GIVEN** an authorized source publisher and a current general privacy policy with a valid published revision
- **WHEN** they explicitly designate it with the expected selected-policy ID
- **THEN** the Action selects it without changing its content revision, published pointer, or other policy content and commits one receipt/audit

#### Scenario: Competing designation changes conflict
- **WHEN** two commands try to replace the current institution selection from the same stale `expected_intake_policy_id`
- **THEN** institution serialization allows at most one command to commit and the stale command has no designation, receipt or audit side effect

#### Scenario: Selected privacy policy is withdrawn
- **WHEN** the current designated policy is withdrawn
- **THEN** its designated identity remains recorded but `/apply` closes because the policy is no longer published; no other policy or legacy PrivacyPolicy is selected automatically

#### Scenario: Legacy privacy writer is retired without deleting records
- **WHEN** the `/setup/privacy` editor is removed from staff navigation and write routes
- **THEN** existing `privacy_policies` records and attempt foreign keys remain intact as historical provenance, and no numeric identifier is remapped to a PublicPolicy

#### Scenario: Historical privacy kind evidence is recovered explicitly
- **GIVEN** a published root is already classified `privacy` but its historical published revision has unknown kind
- **WHEN** an authorized publisher explicitly publishes a new privacy-kind revision, even with unchanged text
- **THEN** the new immutable revision records `privacy`, the root's published pointer advances, and existing selection identity and historical consent receipts remain unchanged
- **AND** the UI explains the missing evidence and requires this explicit action; it does not require a fake text edit or republish automatically

#### Scenario: Published ordinary policy cannot be relabeled as privacy
- **GIVEN** a published root is classified `policy`
- **WHEN** an actor tries to change its kind to `privacy`
- **THEN** save fails without a new revision, receipt or audit, and the publisher must create a new privacy policy

#### Scenario: Explicit selection does not publish content
- **GIVEN** an eligible published general privacy policy may also have a private successor draft
- **WHEN** an authorized publisher selects it for applicant intake
- **THEN** only the institution selector changes; the target published pointer and snapshot stay unchanged, and confirmation shows the exact published public title/version rather than draft text

#### Scenario: Policy is ineligible for intake designation
- **WHEN** a publisher tries to designate a non-privacy policy or a program-attached policy
- **THEN** the command returns a field error and leaves the current published designation unchanged


#### Scenario: Program-attached policy cannot claim institution-wide privacy
- **GIVEN** an authorized publisher managing an owned active program policy
- **WHEN** they try to save it as `kind=privacy` or designate it as intake consent
- **THEN** the save/designation returns a field error and leaves the policy, receipt/audit history, and current institution selection unchanged

#### Scenario: Legacy privacy editor and consent history are retired safely
- **WHEN** the legacy `/setup/privacy` writer is removed from the new workflow
- **THEN** existing `privacy_policies` rows and attempt foreign keys remain preserved as historical read-only provenance and are never copied or remapped into PublicPolicy

### Requirement: Developer-ready scoped demo and evidence

Demo preparation SHALL be guarded, additive and idempotent, without resetting credentials/live policies. Seeded general/program records SHALL prove placement separation with visibly synthetic content; handoff SHALL disclose actual runtime proof, remaining gates and build failures rather than claiming corrected-code delivery from updated planning.

#### Scenario: Demo seeder is repeated or planning is revised
- **WHEN** demo preparation is repeated or this plan replaces the earlier baseline
- **THEN** non-demo accounts/content/history remain intact and prior checked tasks are historical only
- **AND** new corrections/profile/policy work and outstanding runtime evidence remain explicitly pending
