## ADDED Requirements

### Requirement: Public policy has one canonical publishing owner

The system SHALL use the existing Communications public-policy aggregate and its eligible published revision as the canonical source for general/institutional and exact-program public documents. Issuing office/program SHALL remain distinct from General/program placement. Institutional wording SHALL NOT create a second authoring store, wider regulatory competence, new capability or central approval stage. Canonical PrivacyPolicy/consent SHALL remain separate.

#### Scenario: Registrar issues a general institutional document
- **WHEN** a currently authorized Registrar publisher authors a general public policy
- **THEN** the document follows the existing PublicPolicy draft/publication/history lifecycle
- **AND** it identifies Registrar as issuer and General as placement without requiring an Xiam policy copy

#### Scenario: Office issues a program document
- **WHEN** an authorized Guidance publisher attaches a policy to an active same-institution program
- **THEN** it appears only in the exact program public policy collection
- **AND** the attachment changes neither ownership nor public-profile/catalog rights

#### Scenario: Academic publisher is scoped
- **WHEN** a program head/dean publishes a policy
- **THEN** its target must remain a currently owned active program under the existing separate policy grant
- **AND** missing, inactive, foreign or unowned targets are denied without mutation

### Requirement: Knowledge retains explanations and internal procedures without competing public rules

Governed Knowledge SHALL retain reviewed explanatory FAQs and genuine office-internal or explicitly jointly approved cross-office procedures. New internal-procedure authoring SHALL NOT accept public audience or advertise independently configurable quotas, cutoffs, windows or required credentials. FAQs SHALL reference applicable canonical sources instead of acting as competing public-policy or current operational authority. Intended audience SHALL be displayed separately from actual enabled retrieval/delivery. Historical source identities and approval evidence SHALL be retained through a reviewed cutover.

#### Scenario: Staff prepares internal instructions
- **WHEN** an authorized Knowledge author creates an internal procedure
- **THEN** its audience is internal under the existing office/joint-approval rules
- **AND** it is never shown in public policy bulletins or accepted as a public-policy copy

#### Scenario: FAQ explains a public document
- **WHEN** an authorized author prepares an FAQ about a published policy
- **THEN** the answer is explanatory and records the canonical source relationship
- **AND** changing or withdrawing the governing source prevents an outdated linked answer from being asserted as current authority

#### Scenario: Candidate applicant FAQ is indexed for permitted staff
- **WHEN** the record is intended for applicants but applicant corpus retrieval remains disabled
- **THEN** management distinguishes intended audience from current enabled use
- **AND** it does not claim the source is already cited in applicant inquiries

### Requirement: Historical source reconciliation is explicit and non-destructive

Every overlapping Knowledge source SHALL receive a version/digest-bound attributable disposition of retain internal, reference canonical public policy, reference structured source, or hold. The owning domain command SHALL freshly authorize source and target separately, validate exact versions and normalized operation/payload identity, and atomically persist review evidence, replay receipt and audit. It SHALL NOT automatically publish, delete, rewrite attribution, infer targets by title, widen audience or overwrite historical content. Unreviewed/held candidates SHALL remain ineligible as authoritative guidance under the narrowed source contract; this SHALL NOT remove legitimate capability/scoped/purpose-authorized staff draft/history/review inspection. Required history SHALL be retained, and any disposable-record deletion SHALL require explicit approval plus dependency proof.

#### Scenario: Older public-policy copy has a canonical target
- **WHEN** an authorized owner reconciles the exact reviewed Knowledge version to an existing public policy
- **THEN** retained binding evidence identifies the canonical target and version without another public-policy body
- **AND** old Knowledge text/approval history remains private under its original authority

#### Scenario: Canonical document is absent
- **WHEN** reviewed older prose needs a public policy and no verified target exists
- **THEN** only a separately authorized ordinary PublicPolicy draft can be created
- **AND** classification itself does not publish that draft or bypass its publication capability

#### Scenario: Unsupported synthetic or sensitive content
- **WHEN** source provenance, issuer competence, audience or target is unresolved
- **THEN** the exact candidate is held and not promoted to public or provider authority
- **AND** an owner can inspect retained history without public disclosure

#### Scenario: Review request is retried or becomes stale
- **WHEN** the same authorized actor retries an identical completed review command
- **THEN** its existing result is returned without duplicate review, audit or target effect
- **AND** altered payload, stale source/target version or revoked required authority is rejected without a new effect

### Requirement: Staff navigation names the actual workspace

Staff navigation, headings, breadcrumbs, links and contextual guidance SHALL label the announcement-only workspace Announcements and its sibling Public policies. Communications SHALL be a group label, not an implied announcement-parent policy hub. Governed Knowledge SHALL be presented as FAQs & Internal Procedures. Management versus public reading SHALL use distinct labels and destinations without changing capabilities.

#### Scenario: Guidance Counselor selects a content workspace
- **WHEN** the counselor selects Announcements or Public policies
- **THEN** the corresponding announcement or policy management list opens
- **AND** policy breadcrumbs do not send the user to an announcement list as their parent

#### Scenario: Staff wishes to read another office's published document
- **WHEN** they choose Read published policies
- **THEN** the shared public directory opens without granting access to that office's drafts or history
- **AND** their own management list remains scoped to their authorized issuing sources

### Requirement: Knowledge management has one canonical route family

Knowledge management SHALL converge on existing `/knowledge` and `knowledge.*` routes. Before removal of duplicate `/setup/policies` routes, every form/filter/redirect/readiness/navigation/walkthrough/page-pack caller SHALL be migrated. The cutover SHALL preserve source IDs, versions, approval history and citation locators, and SHALL NOT leave a permanent route alias or second management workspace. Existing scope and lifecycle enforcement SHALL remain unchanged.

#### Scenario: User follows any supported Knowledge management action
- **WHEN** a current navigation/form/filter link is used after cutover
- **THEN** it resolves to the canonical Knowledge family and the same governed records
- **AND** it does not alternate between public-policy-looking and Knowledge routes

#### Scenario: Historical citation is replayed
- **WHEN** a retained eligible source citation or navigation reference is reopened
- **THEN** source/version identity is preserved and navigation is freshly projected to an authorized canonical destination
- **AND** no retired management route is revived to bypass current access

### Requirement: Staff tables and cards are equivalent management presentations

Announcements, Public policies and retained FAQ/internal-procedure management SHALL reuse the incumbent Responsive/Table/Cards pattern, kit components and list-to-separate-editor flow. Table/card presentations SHALL use the same authorized filtered/paginated rows, ordering, metadata and actions. View switching SHALL preserve filter/page state and SHALL NOT write domain data. Search/filter/count/pagination SHALL operate within authorized scope; permission denial SHALL NOT be presented as an empty catalog.

#### Scenario: Staff switches presentation
- **WHEN** staff switches Table, Cards or Responsive on a filtered page
- **THEN** the same records, publication/draft versions, scope and allowed actions are presented
- **AND** filters/page are preserved with no duplicate query authority or mutation

#### Scenario: Device narrows
- **WHEN** the Responsive view is opened on a small screen
- **THEN** readable management cards replace the default desktop table
- **AND** deliberate Table mode can scroll its container without horizontal document overflow

#### Scenario: Scope filter and search are combined
- **WHEN** a user searches or filters an authorized collection
- **THEN** results and counts do not disclose another office/program's private records
- **AND** filtered-empty provides reset controls distinct from initial-empty and denied states

### Requirement: Management labels preserve real publication consequences

Announcement draft save, publish/schedule, immediate publish-authorized correction and reasoned withdrawal SHALL preserve their existing domain semantics. Policy/profile draft save SHALL leave the current public snapshot unchanged until explicit publication. Management SHALL distinguish saved and public versions, offer successor publication only when supported, explain public correction/withdrawal consequences, retain history and preserve input through validation/offline/conflict errors. Pending or failed commands SHALL NOT be reported as committed success.

#### Scenario: Public announcement correction is prepared
- **WHEN** an authorized publisher opens a released announcement correction
- **THEN** the save action explicitly identifies that the correction becomes public
- **AND** a manage-only actor cannot perform the released correction

#### Scenario: Published policy has a saved successor
- **WHEN** staff saves policy changes
- **THEN** the public card/reader still uses the prior published revision
- **AND** the management row/card separately shows saved draft and current public versions with an explicit eligible Publish saved revision action

#### Scenario: Withdrawal or retry fails
- **WHEN** a command fails, goes offline, conflicts or loses authority
- **THEN** no false success is shown and text/reason is recoverable
- **AND** identical authorized retries remain exactly-once under the existing domain receipt contract

### Requirement: Public policy bulletin uses readable decorative paper cards

Homepage general policies, general policy directory, program policy section and exact-program policy directory SHALL use one responsive publication-card pattern within the incumbent institutional theme. Each card SHALL present truthful content kind/issuer and placement, a complete accessible title, bounded plain-text excerpt from the eligible public revision, available publication/reference metadata and one descriptive Read policy link. A small paper-pin motif SHALL be decorative only, not a priority, endorsement, user pinning control or new domain state. Public cards SHALL NOT contain management actions, random rotations, forced image/PDF reading, automatic audio or motion.

#### Scenario: General policies are available
- **WHEN** the homepage policy area is rendered
- **THEN** a bounded general bulletin and View all policies link are displayed
- **AND** the canonical active privacy notice appears once while program-attached documents and a lower recent-announcement rail are excluded

#### Scenario: Program policy bulletin is read
- **WHEN** an active program has eligible published policies
- **THEN** the same card pattern displays only that exact program's documents with its placement context
- **AND** navigation to general policies does not duplicate general documents into the program collection

#### Scenario: Pin decoration is interpreted
- **WHEN** a visitor uses keyboard or a screen reader
- **THEN** the pin is excluded from the accessibility tree and receives no focus or interaction
- **AND** Read policy is a real named link rather than a decorative button or nested click target

#### Scenario: Long content, dark theme and narrow screen
- **WHEN** title/text is long, the display is 320/390px, zoom is 200% or dark/reduced-motion preferences are used
- **THEN** card text, contrast, focus and reading order remain usable without horizontal page overflow
- **AND** the title stays complete, only the clearly identified excerpt is bounded, and links meet the existing touch-target floor

### Requirement: Bulletin projection cannot leak newer private content

The domain-owned bulletin projection SHALL derive previews and metadata only from the currently eligible published revision and canonical identity. It SHALL expose stable source kind/ID/reference, issuer when known, exact placement and true publication metadata without another editable summary store. Lists, cards, detail and direct media/source access SHALL agree on institution, publication, withdrawal and active-program eligibility. No independent stale cache/index SHALL override current source eligibility.

#### Scenario: Staff saves a private policy correction
- **WHEN** the saved revision is newer than the published pointer
- **THEN** every public excerpt, title and full reader remains bound to the published pointer
- **AND** no private title or body is fetched to fill a card

#### Scenario: Policy is withdrawn or program becomes inactive
- **WHEN** public eligibility is lost
- **THEN** its card and detail stop exposing the document consistently
- **AND** retained staff history remains available only under current authority

#### Scenario: Source omits a date or issuer
- **WHEN** canonical metadata is absent
- **THEN** the card omits the unsupported field or states unavailability plainly
- **AND** it does not invent an effective date, issuing office, legal seal or numbered version

### Requirement: Privacy reading remains distinct from consent

The privacy notice card and full reader SHALL use the canonical active PrivacyPolicy URL/content reference, not a Communications or Knowledge copy. Opening the notice SHALL NOT record consent, replace prior revision-bound applicant consent, activate a policy or grant authoring rights. The existing application submission SHALL continue binding the exact accepted legal revision.

#### Scenario: Applicant reads privacy from the bulletin
- **WHEN** they open the privacy card or return from its full reader
- **THEN** no consent or content mutation occurs
- **AND** its content reference is not misrepresented as a PublicPolicy numbered publication

#### Scenario: No active legal notice exists
- **WHEN** the bulletin or reader has no canonical active notice
- **THEN** it displays an honest unavailable state without fabricated legal text
- **AND** ordinary public-policy reading does not make application submission legal-ready

### Requirement: Every public audience uses the same full reading flow

Guests, applicants and staff SHALL use the same canonical eligible public policy/announcement readers without Knowledge management rights or an Xiam provider turn. Public directories and exact-program pages SHALL provide contextual full-reading/back links. Existing applicant navigation SHALL offer ordinary public-policy/announcement destinations under its established state/access rules, including when AI is disabled, unavailable or exhausted. Private drafts/history/internal procedures and own-attempt facts SHALL remain separately protected.

#### Scenario: Applicant has exhausted Xiam allowance
- **WHEN** the applicant follows ordinary Public policies or Announcements navigation
- **THEN** eligible full documents remain readable without another ask or provider call
- **AND** no internal Knowledge management route is offered as the reading destination

#### Scenario: Reader opens a stale withdrawn link
- **WHEN** a previously public policy URL is no longer eligible
- **THEN** direct reading obeys the same denial as the directory
- **AND** safe unavailability/valid directory wayfinding does not reveal private history or imply no institutional rule exists

#### Scenario: Policy cannot determine a personal next step
- **WHEN** a policy is read by an applicant whose own application/appointment state differs
- **THEN** generic text is not converted into a claim of personal eligibility, booking or release
- **AND** personal guidance remains bound to the authorized own-record Query

### Requirement: Operational facts retain their own domain authority

Requirements, digital fields/grades, offerings/windows, quotas/benchmarks, consultation, examination and notification configuration SHALL remain owned by their respective domain Actions/Queries. Public policies and FAQs SHALL explain/reference these facts without changing operational state or being treated as its substitute. Conflicting prose SHALL NOT gain precedence by being newer, program-attached or returned by lexical search. Missing domain consumer/provenance contracts SHALL be explicit source-readiness blockers.

#### Scenario: Announcement claims an extended deadline
- **WHEN** its text disagrees with the current published application window
- **THEN** actual application eligibility remains governed by the window and final submission Action
- **AND** an authoritative answer must identify missing/conflicting support rather than treating announcement visibility dates as the deadline

#### Scenario: FAQ contains a quota or cutoff number
- **WHEN** a current value is requested
- **THEN** the authorized operational Query is its fact source
- **AND** FAQ text is not promoted to a quota setting, model activation or admission decision

### Requirement: Domain-owned source handoff precedes later Xiam activation

The change SHALL provide a traceable actor/resource/purpose/destination-aware handoff for canonical PublicPolicy, Announcement, program profile/media, PrivacyPolicy and retained FAQ/internal/operational sources, and identify external structured-source gaps. Published-only SHALL apply to public-policy guidance, not every Xiam read. The handoff SHALL identify source kind/ID/version, relevant state, issuer, institution, placement, actual audience/purpose, eligibility, canonical locator, publication/effective metadata where relevant and observation time. Xiam SHALL use owner Queries/lifecycle rules, never manually copied bodies or scraped bulletin HTML. Authorized staff draft/preview/internal/operational reads and applicant own-record reads SHALL preserve their distinct domain access/release rules. Provider disclosure, new adapter/source-class publication, applicant corpus activation and live-model evaluation SHALL remain separately gated in the owning Xiam change.

#### Scenario: New public content is published
- **WHEN** its owner makes an eligible revision current
- **THEN** the domain handoff identifies that exact published source and reference for subsequent approved adapters
- **AND** no duplicate AI-authoring or automatic tool/provider activation is required by publication

#### Scenario: Derived index contains a stale source
- **WHEN** a later approved adapter retrieves its locator
- **THEN** current owner eligibility and revision must be rechecked before releasing evidence
- **AND** withdrawal, inactivity, supersession, revoked scope or audience/state ineligibility for the particular actor, purpose and destination cannot be bypassed by cached text

#### Scenario: Search has unrelated keyword hits
- **WHEN** evidence does not support the requested fact
- **THEN** later grounding must return typed no-support/conflict instead of treating any word match as factual support
- **AND** integration-only fake results are not reported as live-model reliability evidence

#### Scenario: Planning or domain UI is complete
- **WHEN** this planning package validates or human publication/UI ships
- **THEN** applicant AI grounding remains unavailable until its independent source/privacy/provider/evaluation gates close
- **AND** its status is not presented as enabled by a card, source count or audience label

### Requirement: Xiam source access is context-aware rather than globally published-only

Xiam SHALL read only information authorized for the current actor, resource scope, purpose and delivery destination using its owning domain Query and lifecycle rules. Public guidance SHALL use eligible published policy/profile revisions and effective announcements; private drafts, withdrawn/expired content and invalid program placement SHALL be excluded from that guidance. Staff work SHALL permit existing capability/scope/purpose-authorized draft inspection, previews, internal procedures and operational information with explicit material-state labels, subject to separately approved Xiam exposure and destination/privacy rules. Applicant work SHALL use eligible public information and authenticated own records subject to domain access/release rules, denying staff-only material, other applicants' records and protected unreleased information. NEXIAM viewing permission SHALL NOT automatically permit provider disclosure. Reads SHALL NOT silently mutate domain state or record consent; mutations SHALL retain separate domain authorization and required confirmation.

#### Scenario: Staff inspects an authorized draft through an approved read path
- **WHEN** existing actor capability, target scope, purpose, exposed read path and delivery destination permit a draft inspection or preview
- **THEN** the owner Query returns only permitted fields with the exact draft/preview version and state identified
- **AND** a global published-only filter does not suppress it or describe it as official public guidance

#### Scenario: Human preview is not approved for provider disclosure
- **WHEN** staff can view a preview in NEXIAM but Xiam exposure or provider destination policy does not permit its fields
- **THEN** no unapproved data is sent to the provider
- **AND** the result distinguishes unavailable/not-exposed/destination denial from a claim that no draft exists

#### Scenario: Applicant reads pending status and protected results
- **WHEN** an applicant requests their own pending application status and a protected unreleased result
- **THEN** each owner applies its own access/release rule rather than requiring every record to be published
- **AND** allowed own status is distinct from denied unreleased results, staff-only material and another applicant's record

#### Scenario: Scope or lifecycle changes after caching
- **WHEN** actor scope, resource ownership, domain lifecycle, purpose or destination eligibility changes before evidence release
- **THEN** current authorization and source/version/state eligibility are rechecked
- **AND** cached/indexed material cannot preserve stale permission or bypass withdrawal/expiry/release boundaries

#### Scenario: Missing or conflicting information is requested
- **WHEN** relevant authorized support is missing, irrelevant, conflicting or disallowed
- **THEN** the read produces an honest typed outcome
- **AND** Xiam does not fabricate an answer, mistake denial for absence, or claim observation time proves content validity

#### Scenario: Authorized read is exercised
- **WHEN** a public, staff draft/internal/operational or applicant own-record read completes
- **THEN** domain content/state and consent remain unchanged
- **AND** any mutation request follows its independent authorization and required human-confirmation path

### Requirement: Retired Institutional Policies authoring has a complete clean cutover

The owning change SHALL inventory and migrate every caller of retired duplicate Institutional Policies authoring before removing obsolete editors, routes, commands, navigation, prompts, tools, seeds, indexes and fallbacks. Required source/version/approval/receipt/citation history SHALL remain; content migration or disposable-record deletion SHALL require explicit approval. Shared infrastructure and authorized internal/FAQ/operational readers still needed by legitimate domains SHALL NOT be removed as obsolete. Retiring duplicate authoring SHALL NOT remove legitimate canonical policy retrieval or create permanent compatibility aliases. Future domains SHALL follow the same source ownership/access contract rather than copying facts into an AI knowledge store.

#### Scenario: Retired authoring is removed
- **WHEN** migration of its human, background and Xiam callers is complete
- **THEN** obsolete public-policy editor/route/command/navigation/prompt/tool/seed/index/fallback paths are removed
- **AND** canonical Public policies retrieval and required retained history still work through authorized owners

#### Scenario: Helper has a legitimate retained consumer
- **WHEN** an extraction/index/lifecycle helper or reader also serves an authorized FAQ/internal domain
- **THEN** inventory retains or migrates that legitimate dependency
- **AND** public-policy authoring retirement does not indiscriminately delete all Knowledge support

#### Scenario: Record deletion or future domain onboarding is proposed
- **WHEN** a disposable old record is proposed for deletion or a future domain is added
- **THEN** deletion requires explicit approval and proof that required history/references are preserved
- **AND** the future domain supplies its own authorized Query/lifecycle/evidence contract, not an independently maintained AI fact copy

### Requirement: Verification distinguishes exercised behavior from future gates

Verification SHALL exercise allowed and denied public/staff/applicant reads, draft versus published states, withdrawal/expiry, scope changes and relevant release boundaries with source/version/state/observation evidence. Reports SHALL state only exercised results and separate implemented, blocked and future-gated behavior. Application integration tests SHALL be distinguished from live-model evidence; planning validation, source cleanup or a passing fake SHALL NOT certify provider reliability or unapproved source activation.

#### Scenario: Integration has a future-gated source
- **WHEN** current owner and approved adapter paths are verified but another source/provider exposure remains gated
- **THEN** the report identifies exact exercised paths and the remaining blocker
- **AND** it does not claim the gated source is available or replace it with fabricated evidence

#### Scenario: Fake-backed evaluation passes
- **WHEN** deterministic application integration tests pass without a live-model run
- **THEN** the result is reported as application integration evidence
- **AND** no live-model quality, reliability or institutional truth is inferred
