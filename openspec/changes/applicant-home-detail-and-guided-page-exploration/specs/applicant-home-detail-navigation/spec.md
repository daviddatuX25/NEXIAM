## ADDED Requirements

### Requirement: Preserve Home as the List Pane
The applicant experience SHALL preserve the current Home grouping, progress line, card order, status semantics and useful layout. It SHALL NOT insert a next-step hero, substitute a generic navigation list, restore obsolete stage counts or duplicate overall progress in details. Desktop SHALL present approximately 30% Home and 70% selected detail when both panes are readable. Narrow layouts SHALL use single-pane Home or selected detail. Selected state SHALL remain distinct from domain completion.

#### Scenario: Selecting a completed milestone
- **WHEN** an applicant opens a completed Home milestone on a wide desktop
- **THEN** Home remains visible with that milestone selected and its authorized detail appears on the right without altering the milestone state

#### Scenario: Narrow desktop or zoom
- **WHEN** pane widths would make Home or detail unreadable
- **THEN** the interface uses the single-pane arrangement without horizontal page overflow or loss of content and actions

### Requirement: Separate Scheduling and Retain Completed Appointment Facts
Home SHALL show Release Day Scheduling immediately after Exam Scoring and before Release Day as its own numbered step under the existing Release of Results phase. Its detail action SHALL use the same pattern as Exam Scheduling rather than an exceptional calendar-icon action inside Release Day. Existing result and encounter destinations SHALL remain reachable independently. The scheduling detail and Home SHALL retain recorded own-current-application completed appointment facts without reactivating a reservation or treating a completed session as an individual completed encounter.

#### Scenario: Independent scheduling selection
- **WHEN** an applicant selects Release Day Scheduling or Release Day from Home
- **THEN** the corresponding existing canonical route is selected independently, reload and browser history preserve it, and the surrounding phase groups and mobile shell remain unchanged

#### Scenario: Completed appointment remains readable
- **WHEN** the applicant has a recorded completed decision and a consulted appointment
- **THEN** scheduling retains its recorded date, time and venue, Home does not mark that appointment as upcoming, and no reserve or switch action appears merely because the appointment is historical

#### Scenario: Completed decision without appointment
- **WHEN** a completed decision has no recorded appointment
- **THEN** the scheduling detail explains the true absence without fabricating a session and keeps Release Day reachable without implying PDF readiness or admission clearance

#### Scenario: History does not override current scope or commands
- **WHEN** cancelled, foreign-applicant or prior-application assignments exist
- **THEN** they cannot substitute for this application's completed appointment and existing active-capacity, scoring-readiness, reservation and switching rules remain unchanged

### Requirement: Branded Mobile Header and Bottom Navigation
Mobile SHALL retain the existing institutional branded header and authorized header controls. It SHALL NOT replace it with a back-to-Home/page-title header or add a redundant Home breadcrumb. The detail SHALL retain an accessible content heading and document title. The dock SHALL provide Home on the left, existing QR Pass in the center and Tools on the right. Home SHALL restore Home context and scroll; browser history SHALL remain usable.

#### Scenario: Opening Release Day on mobile
- **WHEN** an applicant opens Release Day from Home
- **THEN** the branded header remains, Release Day is identified within content, and the bottom Home control returns to the preserved Home view

### Requirement: Three Existing Tools and No Workflow Sidebar
The applicant shell SHALL retire the sidebar and hamburger workflow menu. Tools SHALL expose Wayfinder, Xiam Chat and FAQs & Office Inquiry with a visible Tools label, three-part icon, keyboard-operable disclosure and focus restoration. QR printing/downloading, notifications, sign-out, preferences, messages, access history, policies, announcements, results and program details SHALL remain discoverable through appropriate existing Home/detail/account or utility surfaces without expanding Tools beyond its three entries or introducing a replacement workflow menu.

#### Scenario: Finding an office
- **WHEN** an authorized instruction identifies an office with an available location
- **THEN** the detail offers contextual Find office in addition to Tools Wayfinder without requiring the applicant to search the utility directory

#### Scenario: Closing Tools
- **WHEN** Tools is dismissed by Escape, outside interaction or an explicit close control
- **THEN** focus returns to its trigger, the underlying selection is preserved and hidden menu items cannot receive focus

### Requirement: Canonical Routes and Fresh Own Scope
Desktop pane selection SHALL preserve canonical detail routes, direct links, reload, Back/Forward and fresh server authorization. Presentation reuse SHALL not embed a second whole shell, duplicate domain queries unnecessarily, aggregate inaccessible data onto Home or replace server projections with client workflow logic. Existing persisted notification bindings SHALL remain valid according to their current owner contracts.

#### Scenario: Direct detail link
- **WHEN** the applicant follows an authorized result, schedule, notification or Release Day deep link
- **THEN** the matching desktop Home selection/detail or mobile detail appears and reload/history preserve that destination

#### Scenario: Scope or availability changes
- **WHEN** a selected destination becomes unavailable or an identifier belongs to another applicant
- **THEN** the fresh server decision denies or explains current unavailability without showing retained unauthorized detail or changing domain state

### Requirement: Accessible Loading and Recovery
The shell SHALL preserve selected context during loading, show detail-local failure/retry without blanking usable Home, maintain visible focus, avoid dock overlap and support reduced motion. Unsaved booking/change/message work SHALL not be discarded silently by pane selection, Home or walkthrough launch.

#### Scenario: Detail fetch fails
- **WHEN** the selected detail cannot load
- **THEN** an explicit retry state appears in its pane while usable Home and navigation remain available without showing false completion
