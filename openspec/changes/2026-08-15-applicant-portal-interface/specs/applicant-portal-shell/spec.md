# applicant-portal-shell Spec

## ADDED Requirements

### Requirement: Server-authorized applicant navigation

The applicant shell SHALL render navigation items only from a server projection that already applied capability, scope, and state checks. The client MUST NOT hide or unhide items as an authorization boundary (REQ-VS-027). Hidden-for-actor items MUST NOT be serialized to the browser.

#### Scenario: Deep page for a non-applicable stage
- **WHEN** the projection omits the Results item because no release exists
- **THEN** the Results nav item does not serialize and no client-side condition can reveal it

#### Scenario: Every nav item is capability-backed
- **WHEN** an applicant opens the shell
- **THEN** each rendered item maps to an existing application capability or an own-scope route, and no item is rendered from a bare role string

### Requirement: Applicant breadcrumbs on deep pages

Every deep applicant page SHALL render a server-authored breadcrumb trail whose ancestors are safe for the actor, with the final crumb marked `aria-current="page"` and driving the document title. The hub itself SHALL NOT render a breadcrumb. Mobile SHALL collapse multi-level trails without losing the current crumb.

#### Scenario: Deep page with collapsed trail
- **WHEN** an applicant opens `/applicant/schedule` on a narrow viewport
- **THEN** the breadcrumb collapses to the current crumb plus an accessible ancestor menu, and the document title equals the current crumb label

### Requirement: Applicant shell uses the locked UI kit

The applicant shell SHALL use the locked tokens — IBM Plex Sans, `--radius: 0.5rem`, layered paper/glass surfaces, brand green, dark token block — and SHALL NOT introduce new fonts, radii, or marketing palettes (ui-kit-locked-start-set §2). The NexiDock SHALL remain the only assistant chrome, with disclosed assistant states.

#### Scenario: Kit drift
- **WHEN** a new applicant page is added
- **THEN** it inherits kit tokens and reuses kit components; a second visual convention is not created

### Requirement: Sign-out and shared-device safety

The applicant shell SHALL keep Sign out reachable on every authenticated page and SHALL show shared-device guidance copy on the hub.

#### Scenario: Shared device
- **WHEN** an applicant signs out from any applicant page
- **THEN** the session clears and the login page does not preserve the access key unless the applicant chose device save at login

## Phase 9 — distinct applicant navigation

The applicant navigation projection SHALL expose distinct entries, subject to applicable own-scope/state rules, for **Exam Schedule**, **Exam Day**, **Exam Scoring**, **Release Schedule**, **Release Day**, **My Results**, **Program Choice**, and **Admission Clearance**; the Release Schedule key is `release_schedule`. The new destinations SHALL use route names `applicant.exam-day`, `applicant.exam-scoring`, `applicant.release-day`, and `applicant.admission-clearance` at their canonical `/applicant/...` paths. Release Schedule SHALL use the existing internal route name `applicant.consultation`, which resolves only to `/applicant/release-schedule`; its existing reserve name `applicant.consultation.reserve` SHALL resolve only to `/applicant/release-schedule/reserve`. Labels SHALL not collapse distinct lifecycle steps into one consultation item. Migrate hard-coded applicant URLs, remove the old `/applicant/consultation` URI with no redirect or alias, and preserve internal names referenced by immutable communication templates. Applicant-facing portal copy SHALL NOT expose consultation, counseling, advising, or OMR terminology.

#### Scenario: Applicable navigation entries are distinct
- **WHEN** an applicant opens the authenticated shell with the corresponding destinations applicable
- **THEN** each of the eight items has its distinct label and canonical route, and hidden items remain absent from the serialized projection
