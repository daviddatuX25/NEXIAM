## ADDED Requirements

### Requirement: One applicant lookup and destination projection

Global staff QR, applicant-reference and applicant-name lookup SHALL resolve through the same server-authored applicant destination projection. The global modal, dedicated scan page and applicant-context **Applicant actions** menus SHALL consume that projection rather than maintain independent capability or destination lists. Lookup SHALL NOT perform attendance, assignment, scoring, result release, printing attestation, advising, messaging or clearance transitions.
The suggested progress fact and any progress label SHALL be disclosed only under a documented GF-21 actor, scope and protected-data policy. A destination's viewability MUST NOT be treated as sufficient authorization to reveal separate progress information.



#### Scenario: Equivalent lookup methods
- **WHEN** an authorized staff member selects the same applicant using a pass QR, reference or name result
- **THEN** the system SHALL return equivalent authorized applicant destinations for the same workspace and resource context
- **AND** domain state SHALL remain unchanged apart from ordinary lookup/access audit evidence.

### Requirement: Scope precedes identity disclosure

Before returning applicant identifiers, search results or active destinations, the system SHALL enforce current authentication, practice-workspace boundary, institution, permitted cycle/history scope, capability, duty and applicant relationship applicable to each destination. Destination controllers and domain actions SHALL independently retain their fresh authorization. A valid copied locator SHALL NOT confer access. Staff without lookup authority SHALL NOT receive an actionable global lookup control.

#### Scenario: Unrelated academic applicant
- **WHEN** a PH or Dean scans an applicant with no permitted relationship to any currently assigned program
- **THEN** the system SHALL return no applicant identifiers, protected data or active destination for that case.

#### Scenario: Capability revocation between lookup and navigation
- **WHEN** a capability or relationship is revoked after a destination is projected
- **THEN** the destination SHALL deny access using its ordinary fresh checks without expanding permissions or silently switching office.

### Requirement: Explicit scoped destination chooser

Every lookup entry path—QR scan, reference resolution and selected name result—SHALL present a chooser of destinations authorized for the exact applicant attempt, actor, current server-authorized workspace and resource context. A lookup MUST NOT navigate automatically. Staff SHALL explicitly select a destination and separately activate **Open**. Opening SHALL reauthorize at the destination; the chooser is not a grant. The chooser and selection SHALL perform no domain state writes.

The previous furthest-viewable ordering is preserved only as ranking for chooser options. It SHALL NOT represent applicant progress, preselect a destination, or authorize implicit opening. Ambiguous applicable workspace/resource context SHALL require an explicit bounded choice; it SHALL NOT resolve by arbitrary first/latest/numeric ordering.

#### Scenario: QR lookup requires explicit opening
- **WHEN** an authorized staff member scans an applicant locator and one or more destinations are available
- **THEN** the system SHALL show the scoped destination chooser without navigating
- **AND** SHALL navigate only after the staff member selects a destination and activates **Open**.

#### Scenario: Reference or name selection requires explicit opening
- **WHEN** staff resolves a reference or selects a name-search result
- **THEN** the system SHALL present the same chooser and require separate **Open** activation.

#### Scenario: No authorized destinations
- **WHEN** no destination is authorized for the exact attempt and current actor context
- **THEN** the system SHALL disclose no applicant identifiers beyond what the lookup's separately authorized selection contract permits and SHALL NOT navigate.

### Requirement: Reliable progress suggestion is optional and gated

The approved meaning is a neutral exact-destination suggestion, not a global lifecycle stage or claim about the next required operation. Suggestion calculation uses only freshly bound, current facts permitted under GF-21; the only candidate mappings and null cases are enumerated in design.md §3.1. In particular: Registrar `pending`/`needs_correction` attempt status → exact application facts; Registrar current clearance status/effective receipt or authoritative readiness → exact enrollment eligibility; Guidance unique active assignment → exact exam scheduling, or actual in-progress conduct → monitoring; completed present/submitted score-eligible sitting with explicit unfinished scoring work → exact score roster; individually complete scoring plus authoritative waitlist membership and no applicable appointment → Release Day waitlist; unique current published/in-progress appointment → exact appointment session; current authorized encounter/effective advising outcome/actionable referral → admission-support case; exact current prepared document with established work → exact result-document destination; and only D-080 Tier A summary facts for an exact related program → that program's record. Every fact requires exact attempt/resource binding and fresh capability/resource authorization; capability names are not granted by role. Unsupported, unknown, historical, ambiguous, conflicting, stale, foreign-attempt, or undisclosable facts map explicitly to `suggested_destination = null`; full exclusions and replacement/overlap rules are in design.md §3.1.

Freshness is owning-domain effective currentness, not an arbitrary age window: calculate from fresh persisted exact-bound records in one consistent read snapshot; prove unique nonsuperseded binding before any latest-selecting reader; honor revocation, supersession, publication and effective generation. Conflicting/multiple bindings, unproved current generation, context changes or read failure never fall back to ranking. Recompute after context/authentication change and freshly authorize Open.

Only neutral destination key and suggestion marker may be returned. No fact vector, reason, score, hidden-state explanation or other-program identifier is disclosed. Hidden facts MUST NOT selectively suppress a visible suggestion: if uniqueness requires unauthorized cross-domain information, uniformly disable that comparison for the authorization context or return null uniformly. Route viewability alone does not authorize disclosure. This adopts the limited existing Registrar status-card allowlist, capability-specific Guidance scopes and D-080 Tier A PH/Dean summary only; it does not approve a wider disclosure.

#### Scenario: Reliable authorized exact-attempt fact
- **WHEN** an approved authoritative progress fact is current, unambiguous, bound to the exact attempt, disclosable to the actor and maps to an authorized exact destination
- **THEN** the chooser SHALL label and preselect that destination as a suggestion
- **AND** SHALL navigate only after staff activates **Open**, allowing staff to change the selection first.

#### Scenario: Progress cannot be established or disclosed
- **WHEN** progress is absent, ambiguous, conflicting, stale, belongs to another attempt, or is not authorized for disclosure under GF-21
- **THEN** the chooser SHALL show no progress suggestion
- **AND** SHALL continue to offer only the authorized destination choices without implying a lifecycle position.

#### Scenario: Suggestion and selection are state-neutral
- **WHEN** a suggestion is calculated, displayed, or selected before **Open**
- **THEN** no domain state SHALL change and no attendance, assignment, score, release, print attestation, advising, messaging or clearance command SHALL execute.

#### Scenario: Reopened and historical lifecycle facts
- **WHEN** a clearance has been reopened/revoked, or the only matching evidence belongs to a dismissed/archived attempt, superseded receipt/document, or completed/historical appointment
- **THEN** the system SHALL apply fresh owning-domain currentness and exact-attempt binding
- **AND** SHALL return null unless a current authorized evaluation independently supports the exact destination; a newer historical row alone SHALL NOT establish current progress.

#### Scenario: Hidden facts do not affect observable suggestion
- **WHEN** an undisclosable fact would otherwise affect uniqueness or candidate resolution
- **THEN** the system SHALL uniformly disable that comparison for the authorization context or return null uniformly
- **AND** SHALL NOT selectively suppress a suggestion or reveal the hidden fact through null reason, prose, or destination changes.

### Requirement: Complete existing applicant surface coverage

The destination projection SHALL cover applicable existing staff applicant surfaces, including Registrar application/clearance; Guidance exam scheduling, monitoring, exact assessment scoring, result documents/printing, Release Day scheduling, advising/case context and existing authorized online encounters; and PH/Dean program-context record, released academic record and bounded case discussions. Independent profile, analysis, history and discussion tabs SHALL use their existing legal page context. Generic dashboards and JSON endpoints SHALL NOT be presented as applicant-specific HTML destinations. Domain write operations SHALL remain page actions, not lookup links.

#### Scenario: Scheduling-only Guidance staff
- **WHEN** Guidance Clerk or Support holds examination scheduling but no TA/scoring/counseling grants
- **THEN** global lookup SHALL expose their existing authorized scheduling context for the applicant
- **AND** SHALL NOT expose scoring or counseling solely to avoid an empty menu.

#### Scenario: Multiple assessment sittings
- **WHEN** an applicant has more than one potentially relevant assessment/session binding
- **THEN** scoring or result navigation SHALL identify the exact authorized binding or request an explicit choice
- **AND** SHALL NOT substitute the latest row, first session, another applicant or a predecessor result document.

#### Scenario: Missing assignment or encounter
- **WHEN** the applicant has no applicable exam assignment, Release Day appointment or online encounter
- **THEN** the menu SHALL NOT manufacture an active link to that missing resource or create it through navigation
- **AND** any scheduling/start action SHALL remain on its ordinary authorized surface.

### Requirement: Applicant actions remain reachable after landing

Applicant-context staff pages reached from lookup SHALL expose a compact **Applicant actions** menu with other applicable authorized destinations for that same applicant. The menu SHALL preserve explicit cycle, program, exam/sitting, session and existing conversation context when applicable. It SHALL NOT become a second copy of each page's mutation controls. No current applicant context SHALL survive a staff account/workspace change without fresh projection.

#### Scenario: Guidance moves between applicant surfaces
- **WHEN** Guidance opens an applicant's case and chooses their exact scoring or result destination from Applicant actions
- **THEN** navigation SHALL retain the applicant and selected resource identity without rescanning or repeating a name search.

#### Scenario: Dean has multiple applicable programs
- **WHEN** more than one assigned program is a legitimate context for the same applicant and no explicit current program resolves the choice
- **THEN** the menu SHALL request a permitted program choice rather than silently using the first program.

### Requirement: Scalable and disambiguated applicant search

Name/reference search SHALL run server-side over authorized applicants, default to the current cycle, and support explicit authorized history/cycle filtering. Results SHALL be bounded and paginated, disclose only permitted identity/disambiguation fields, and require explicit selection. Search SHALL NOT preload the applicant population, expose birthdates/contact details for disambiguation, or accept arbitrary client identifiers as authority. Clients SHALL debounce input and discard/cancel obsolete requests. Implementation SHALL verify representative query plans and indexes.

#### Scenario: Duplicate names
- **WHEN** two authorized applicants share a name
- **THEN** search SHALL show separate selectable results with reference and cycle context
- **AND** SHALL NOT automatically open the first match.

#### Scenario: Out-of-order responses
- **WHEN** an earlier search completes after a newer query or after an account/workspace/cycle change
- **THEN** the client SHALL discard the obsolete results.

#### Scenario: Authorized history
- **WHEN** staff explicitly selects a historical cycle
- **THEN** results and destinations SHALL retain the selected cycle and each destination's actual historical-view rules without granting current-only academic access.

### Requirement: External-camera applicant pass entry

New portal/printed pass QR representations SHALL encode a canonical HTTPS entry carrying the permanent signed applicant locator without names, scores, credentials, business actions or arbitrary return URLs. Existing legitimate raw-locator printed passes SHALL remain accepted by the same in-app resolver; this is representation support, not a duplicate destination implementation. Purpose-specific login vouchers, MFA setup, staff activation, document verification and OMR payloads SHALL NOT be interchangeable with applicant locators.
Local/testing runtimes SHALL permit HTTP only at their exact configured loopback origin; public insecure or foreign origins SHALL remain rejected.

#### Scenario: Valid staff phone session
- **WHEN** an external camera opens the canonical applicant link in a browser with a valid staff session
- **THEN** NEXIAM SHALL authorize the lookup and show the scoped destination chooser without asking staff to scan again.

#### Scenario: Different browser cookie store
- **WHEN** a camera app opens a browser without the staff session
- **THEN** NEXIAM SHALL require normal authentication and preserve only the bounded lookup continuation, not claim cross-app session availability.

### Requirement: QR-specific staff login continuation

A short-lived pending QR lookup SHALL survive the ordinary staff password/Google/MFA completion path and SHALL be reauthorized for the account that actually completes authentication. Only that explicit local applicant-locator continuation SHALL override the ordinary staff Home landing to present the scoped chooser. Arbitrary intended URLs, stale staff generations, expired/replayed continuations and caller-supplied role claims SHALL NOT select a protected destination or replay any mutation. Last-used portal storage SHALL be only a non-authoritative staff/applicant navigation hint.

#### Scenario: Staff signs in after scanning
- **WHEN** an unauthenticated staff member opens a valid applicant link and completes required authentication before continuation expiry
- **THEN** the system SHALL re-resolve the pending locator under the newly authenticated account and show its authorized destination chooser without automatically opening a destination.

#### Scenario: No valid continuation
- **WHEN** staff signs in without a valid QR continuation
- **THEN** the existing safe Home landing and account-generation recovery SHALL remain unchanged.

### Requirement: Clear login scan affordances

Applicant login SHALL offer a subtle **Scan login QR** control for the existing temporary applicant voucher, with access-key/birthdate fallback for expired or used vouchers. Staff login SHALL offer **Scan applicant QR** for capturing an applicant lookup target before ordinary staff authentication. Neither control SHALL introduce permanent staff QR authentication or consume an applicant locator as a credential. Existing authenticated sessions SHALL NOT silently switch principal through scanning.

#### Scenario: Wrong QR family at login
- **WHEN** a login scanner receives an applicant pass or a staff scanner receives an applicant login voucher
- **THEN** it SHALL reject or explain the different purpose without granting access, consuming unrelated credentials or replacing a current session.

### Requirement: Usable laptop camera scanning

The shared applicant scanner SHALL support an available supported laptop camera and SHALL distinguish insecure context, unsupported decoder, denied permission, missing camera, busy camera and valid undecodable frames. Recovery SHALL retain reference/name lookup and release camera tracks when closed or navigated away. A camera preview alone SHALL NOT be represented as successful QR detection. New decoder dependencies SHALL require explicit approval before installation.

#### Scenario: Laptop scan acceptance
- **WHEN** a supported laptop camera presents a valid applicant pass under permitted browser conditions
- **THEN** the shared scanner SHALL decode it and invoke the same scoped lookup and chooser as other entry methods.

#### Scenario: Unsupported or denied camera
- **WHEN** camera permission or decoding is unavailable
- **THEN** staff SHALL see the actual reason, applicable recovery controls and name/reference fallback without false scan success.
