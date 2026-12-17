## ADDED Requirements

### Requirement: Institution-first public homepage

The public root route MUST present the institution as the primary identity and welcome prospective students and families before exposing admissions workflow details. NEXIAM MAY appear as the admissions/testing service identity but MUST NOT be the hero's primary subject.

#### Scenario: First visit sees the institution before the workflow
- **WHEN** a guest visits `/`
- **THEN** the first viewport contains the approved or explicitly simulated institution name, campus identity, welcoming institutional statement, real-or-replaceable media, and applicant Apply as the only prominent CTA
- **AND** program discovery and applicant authentication remain quieter links, with staff entry only as plain navigation

#### Scenario: Simulated content is honest during development
- **WHEN** the public projection is marked as preview/simulated in a local environment
- **THEN** the page displays a discreet replaceable-content notice
- **AND** media/content metadata identifies simulated sources for handoff
- **AND** the page does not invent outcome, accreditation, ranking, or institutional achievement claims

### Requirement: Public institution story sequence

The homepage MUST provide a coherent, responsive sequence for mission, programs, campus/student experience, admissions, announcements, and contact/visit content. Sections MUST be readable without animation and MUST not present the admissions process as the first content after the hero.

#### Scenario: Visitor explores the institution
- **WHEN** a visitor scrolls the homepage
- **THEN** mission/story content appears before the detailed admissions gateway
- **AND** program discovery provides a clear route to `/apply` or a future program detail page
- **AND** a visitor can find contact/visit information in the footer or final section

#### Scenario: No announcement data is available
- **WHEN** the projection contains no announcements
- **THEN** the page renders an honest empty/quiet state or omits the announcement rail without fabricated news

### Requirement: Admissions gateway remains discoverable

The homepage MUST expose program discovery, applicant Apply, and Applicant Portal with distinct intent. It MUST NOT display `Access key + birthdate` helper wording or academic-cycle date ranges. An optional academic-year admissions notice MUST use the server-owned effective intake eligibility, not merely an active cycle.

#### Scenario: Visitor is ready to apply
- **WHEN** a visitor activates `Start your application`
- **THEN** Inertia navigation opens `/apply`
- **AND** any `Applications for A.Y. {academic year} are now open.` notice is backed by the same current effective intake eligibility as `/apply`

#### Scenario: Existing applicant enters the portal
- **WHEN** a visitor activates `Applicant Portal`
- **THEN** navigation opens `/applicant/login` for guests
- **AND** an authenticated applicant receives the existing portal destination without a new authorization path

#### Scenario: Active academic year has no effective intake window
- **GIVEN** an active academic cycle but no currently eligible public intake window
- **WHEN** the homepage renders
- **THEN** it omits the open notice or displays only neutral academic-year wording
- **AND** it does not display semester/date-range wording or claim applications are open

#### Scenario: Credential instructions stay on sign-in
- **WHEN** a visitor opens the homepage
- **THEN** the page does not show `Access key + birthdate` helper wording
- **AND** the applicant sign-in route and its credential instructions remain unchanged

### Requirement: Responsive public navigation

The public shell MUST provide institutional navigation for Home, About/Mission, Programs, Admissions, Campus Life, News, and Contact/Visit as routes become available. It MUST preserve the existing `/`, `/apply`, `/applicant/login`, `/login`, `/staff`, and `/applicant/portal` destinations.

#### Scenario: Mobile visitor opens navigation
- **WHEN** the viewport is below the mobile navigation breakpoint
- **THEN** the public navigation remains keyboard accessible, exposes all available destinations, and does not create horizontal overflow
- **AND** primary actions maintain touch targets of at least 44px

#### Scenario: Homepage omits staff entry
- **WHEN** a guest or staff member inspects desktop or mobile homepage navigation
- **THEN** no Staff Portal link or staff-sign-in promotion appears
- **AND** `/login` and `/staff` remain directly accessible with unchanged authentication and authorization
- **AND** Applicant Portal retains its applicant destination

### Requirement: Public media behavior

Public media MUST use explicit dimensions/aspect-ratio containers, descriptive alternative text, deterministic sources, and loading behavior appropriate to position. Remote simulated media MUST be replaceable without changing page composition.

#### Scenario: Hero media loads
- **WHEN** the homepage first renders
- **THEN** the hero media has a stable layout box, descriptive alt text, and eager/high-priority loading appropriate for the first viewport
- **AND** lower-page media uses lazy loading where supported

#### Scenario: Media fails
- **WHEN** a media request fails or is unavailable
- **THEN** the content remains readable with a styled fallback surface and no broken-layout collapse

### Requirement: Accessible public motion

Public motion MUST be progressive enhancement. The homepage MUST remain fully readable and usable when motion is reduced, JavaScript animation is unavailable, or a user navigates by keyboard.

#### Scenario: Reduced motion is requested
- **WHEN** `prefers-reduced-motion: reduce` matches
- **THEN** reveal transforms and decorative transitions are disabled or reduced
- **AND** headings, media, actions, and program content remain visible without waiting for animation

#### Scenario: Visitor uses keyboard navigation
- **WHEN** a visitor tabs through the public page
- **THEN** focus is visible, focus order follows the reading order, and interactive media/program elements expose accessible names

### Requirement: Targeted course-section refinement

The refinement MUST preserve the existing homepage visual identity and surrounding editorial sections. Course cards MUST become compact without hiding full names or inventing content. Desktop and mobile MUST retain up to two balanced, horizontally scrollable rows in catalog reading order. Automatic motion MUST remain optional and manually controllable.

#### Scenario: Continuous rows start at opposite ends
- **GIVEN** course rows with horizontal overflow and no reduced-motion preference
- **WHEN** the homepage renders on desktop or mobile
- **THEN** the first row starts at its first course and scrolls toward later courses, while the second starts at its last course and scrolls toward earlier courses
- **AND** automatic movement repeats continuously like a marquee without stopping at endpoints
- **AND** any visual repeat copy is inert and hidden from assistive technology, so it adds no duplicate focus targets
- **AND** no visible pause/resume, previous/next, restart buttons, or row scrollbars are shown, while native scrolling remains enabled

#### Scenario: Visitor takes control of course scrolling
- **GIVEN** automatic course movement is running
- **WHEN** the visitor hovers, holds, touches, wheels, or focuses a course row
- **THEN** automatic movement pauses for that row, with native touch/keyboard scrolling and desktop wheel or Shift+wheel moving it backward/forward
- **AND** automatic movement resumes after the interaction ends, but remains paused while hovered, held, or keyboard-focused
- **AND** wheel-to-horizontal behavior is limited to overflowing course rows; ordinary page scrolling outside the rows remains unchanged

#### Scenario: Reduced motion or hidden content prevents automatic movement
- **WHEN** reduced motion is requested or the page/rails are hidden
- **THEN** automatic course movement is disabled or suspended
- **AND** course text and manual touch/wheel/keyboard scrolling remain usable when visible
- **AND** unmounting cleans up animation and observers

#### Scenario: Empty, single-course, or non-overflowing catalog
- **WHEN** the catalog is empty, contains one course, or fits within a row
- **THEN** the existing honest empty state or readable course cards render
- **AND** no empty second row or unnecessary automatic movement is introduced

### Requirement: Readable optional course photography

Course cards MAY use supplied decorative background images under a subtle theme-aware gradient. They MUST preserve readable foreground text, lazy loading, source metadata, and a missing/failed-image card-surface fallback. Unsupplied course images MUST NOT be fabricated.

#### Scenario: Course photography is unavailable
- **WHEN** a course image is absent or fails to load
- **THEN** the card retains its readable name, summary, and navigation on the normal card surface
- **AND** no broken image or layout collapse is exposed

### Requirement: Homepage preferences are automatic and unobtrusive

The public header MUST NOT expose display/accessibility, theme, sound, or scale controls on desktop or mobile. The homepage MUST use automatic OS theme, enabled gesture-gated interface sounds, and 100% app scale without overwriting saved staff preferences or restricting browser zoom. Existing staff preferences controls and behavior MUST remain available outside the homepage.

#### Scenario: Visitor opens the homepage with saved staff preferences
- **GIVEN** saved explicit theme, enlarged scale, and muted sound preferences
- **WHEN** the homepage mounts
- **THEN** the homepage follows the OS theme, uses 100% app scale, and enables existing interface sounds without autoplay
- **AND** saved staff preferences remain unchanged and no preferences trigger is visible

#### Scenario: OS appearance changes while the homepage is open
- **WHEN** the OS switches between light and dark
- **THEN** the homepage follows the new appearance without changing stored theme preference

#### Scenario: Visitor leaves the homepage
- **WHEN** the homepage unmounts during navigation
- **THEN** its theme override is removed and previous scale and sound state resume
- **AND** saved staff preferences and staff preference controls remain intact
