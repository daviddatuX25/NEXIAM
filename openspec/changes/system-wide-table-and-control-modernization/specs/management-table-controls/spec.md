# Management Table Controls Specification

## ADDED Requirements

### Requirement: Canvas-First Controls and Sticky Mobile Filter Drawer
The system SHALL place management controls directly on the page canvas without enclosing cards, and SHALL provide a sticky mobile control bar with secondary filters collapsed behind a single trigger.

#### Scenario: Mobile Filter Drawer
- **GIVEN** a staff management page viewed on a mobile screen below 768px
- **WHEN** the user views the control area
- **THEN** search spans full width and secondary filters collapse into a single trigger displaying active filter count, opening an accessible drawer.

### Requirement: Table Root Ergonomics and Transparent Canvas
The system SHALL format management tables using semantic Table.Root components with transparent backgrounds, muted forty-percent headers, aria-sort indicators, and minimum 44px touch targets.

#### Scenario: Transparent Table and Header Column Sorting
- **GIVEN** a management table view
- **WHEN** the user interacts with column headers
- **THEN** the table renders directly on the page canvas without enclosing bg-card wrappers, and column headers toggle sort direction with aria-sort.

#### Scenario: Shared sortable columns across scheduling and monitoring
- **GIVEN** Exam Scheduling, Exam Monitoring active/history, or Release Day Scheduling in table view
- **WHEN** staff activate a sortable header
- **THEN** a shared header module supplies the accessible button, minimum 44px target, semantic direction and Lucide indicator while the domain page owns ordering and requests
- **AND** repeated activation reverses row order without changing selected IDs, applied filters, or lifecycle actions
- **AND** counts sort numerically, dates sort chronologically, and table/card views use the same ordered loaded records
- **AND** server-supported header sorts stay synchronized with toolbar sort controls; unsupported display-only sorts remain scoped to currently loaded rows

### Requirement: Input and Dropdown Visual Parity
The system SHALL style text inputs, selects, and dropdown triggers with uniform surface grammar, internal truncation, and right-pinned chevrons.

#### Scenario: Trigger Truncation and Chevron Placement
- **GIVEN** a select trigger with a long option label
- **WHEN** rendered on the control bar
- **THEN** the label truncates internally with an ellipsis while the chevron icon remains pinned to the right edge.

### Requirement: Three-Zone Contextual Form and Input Guidance
The system SHALL provide progressive contextual guidance on Create, Edit, and configuration forms using `PageHeaderBar` descriptions (Zone A), section-header `InfoPopover` triggers for grouped policies (Zone B), and per-input `InfoPopover` or Tier 1 subtext for high-rule fields (Zone C), while keeping self-evident inputs free of redundant help icons.

#### Scenario: Grouped Policy Guidance on Section Headers (Zone B)
- **GIVEN** a form section containing multiple related controls (such as Seating mode, Schedule Notifications & Reminders, Distribution pattern, or Office & Role Assignment)
- **WHEN** the operator views or activates the section's contextual help trigger
- **THEN** a single `InfoPopover` beside the section or fieldset heading explains the shared domain rule without repeating help triggers on each child checkbox or radio option.

#### Scenario: Public applicant identity guidance is progressive (Zone B)
- **GIVEN** a guest opens `/apply` during an active application window
- **WHEN** the guest reaches the Personal information section and activates its information trigger
- **THEN** one accessible `InfoPopover` beside the section heading reveals the existing official-records title and identity instructions
- **AND** those instructions are not repeated as a persistent banner in the form flow

#### Scenario: Per-Input Lifecycle and Compatibility Guidance (Zone C)
- **GIVEN** an input with non-obvious lifecycle gates or cross-module filtering (such as compatible Seating arrangements or Draft-session Auto-Assign triggers)
- **WHEN** the operator hovers, focuses, or clicks the `InfoPopover` beside the field label
- **THEN** an accessible tooltip (`role="tooltip"`) discloses the exact domain rule and dismisses cleanly on `Escape` or outside click without altering form state or label association.

### Requirement: Row action menus escape table scroll clipping
The system SHALL render row-action dropdowns outside scrollable table containers and SHALL position them within the available viewport space, without changing the actions' existing navigation, submission, confirmation, or callback behavior.

#### Scenario: Open actions on a single or final table row
- **GIVEN** a staff table with a horizontally scrollable container and a row-action dropdown on its single or final visible row
- **WHEN** staff open the row-action menu
- **THEN** the menu renders outside the table's clipping boundary, remains fully reachable, and flips above the trigger when viewport space below is insufficient
- **AND** tall menus remain vertically scrollable without locking page scrolling
- **AND** selecting an action preserves its existing callback, navigation, confirmation, or native form behavior
- **AND** keyboard navigation, Escape dismissal, and focus return remain accessible in table and card presentations.

### Requirement: System-wide control inventory and bounded migration
The system SHALL use the existing shared button, badge and action-menu primitives for equivalent presentation across production surfaces. Each discovered control SHALL be classified by purpose, owning domain/state contract and migrate/preserve/blocked disposition before its family is migrated. Registrar-first sequencing SHALL NOT exclude the remaining system from the completion inventory.

#### Scenario: Reconcile custom controls without recoloring unrelated content
- **GIVEN** shared primitives, custom wrappers, native buttons/action links and page-local status pills across staff, academic, assistant, applicant and public surfaces
- **WHEN** a migration wave is prepared
- **THEN** its inventory identifies concrete sources/routes, actual states, theme overrides, domain trace, evidence targets and explicit exceptions
- **AND** category/count badges, filter chips, charts, logos and printed/generated document content are not automatically treated as lifecycle status
- **AND** no wave closes with an unexplained production remainder or an untraced domain interpretation.

### Requirement: Admissions Review and single overflow action hierarchy
The system SHALL expose Review as the only standalone per-record Admissions action alongside one contextual three-dot menu in table and card views. It SHALL remove the redundant Applicant preview control and dialog while preserving all other applicable workflow and document actions under their existing state, capability and scope constraints.

#### Scenario: Pending application and restricted permissions
- **GIVEN** a pending or correction-needed application and the current actor's existing review/decision/document capabilities
- **WHEN** the actor views the record in table or card mode
- **THEN** Review opens the existing application detail and the contextual menu exposes only the applicable existing actions, including Accept and Accept & verify all documents only when independently eligible
- **AND** Dismiss is separated as a destructive operation and retains its existing confirmation/reason behavior
- **AND** there is no Applicant preview control or dialog and no duplicate standalone decision action.

#### Scenario: Reopen, printing and cancellation remain unchanged
- **GIVEN** an accepted/dismissed record or an applicable document action
- **WHEN** staff open its contextual actions and cancel or complete an eligible existing flow
- **THEN** Reopen and document actions preserve their original target, capability, version, reason, confirmation and submission semantics
- **AND** cancelling or dismissing a menu does not mutate the record, change bulk selection or submit a form
- **AND** an unsupported or unauthorized action is not introduced merely to populate the menu.

### Requirement: Theme-aware readable semantic status presentation
The system SHALL render lifecycle status using a shared theme-aware semantic presentation with explicit labels and domain-owned mappings. Light and dark mode SHALL independently satisfy the accessibility contract. Status presentation SHALL NOT infer new business state, release authority, clearance or delivery from a color or a shared status string.

#### Scenario: Same status meaning in both themes
- **GIVEN** pending, accepted, needs-correction, dismissed and archived admission states
- **WHEN** staff use light, dark or the existing System preference
- **THEN** pending uses warning/amber, accepted success/green, needs-correction an attention treatment with its distinct label, dismissed danger/red and archived neutral
- **AND** lifecycle labels remain readable without color or icons, use at least 12px text at normal interface scale and are not clipped by line-height or padding
- **AND** rendered text contrast is at least 4.5:1 against actual composited surfaces and meaningful UI indicators/boundaries meet applicable 3:1 non-text contrast
- **AND** theme switching preserves the existing preference model and does not reset page state.

#### Scenario: Accepted is not document-complete
- **GIVEN** an accepted application with outstanding mandatory documents
- **WHEN** the list, card or detail renders its status
- **THEN** the admission label remains Accepted and document readiness remains separately visible as its actual warning
- **AND** the interface does not claim clearance, enrollment, result release or notification delivery.

#### Scenario: Unknown and non-status badges remain safe
- **GIVEN** a new/unmapped domain status or a category/count/mode badge
- **WHEN** its presentation is rendered
- **THEN** an unmapped status uses a safe readable supplied label and neutral fallback without guessing success or inventing meaning
- **AND** categories, counts, selected filters and independent operational modes retain their own semantics
- **AND** static badges do not become interactive controls or individual live regions.

### Requirement: Visible workflow controls preserve native semantics
The system SHALL provide discernible surfaces/borders for standalone workflow actions and their overflow triggers at rest in both themes, while allowing legitimate low-emphasis utility/navigation/menu controls. Migrated management actions SHALL retain the project's 44px hit-target contract unless a documented contextual exception satisfies the applicable WCAG minimum/spacing rules.

#### Scenario: Keyboard, busy and disabled controls
- **GIVEN** navigation links, command buttons and workflow menus in enabled, disabled or busy states
- **WHEN** an operator uses keyboard, pointer or touch
- **THEN** navigation uses links, commands use buttons, no interactive element is nested inside another, and disabled navigation cannot activate through its href or input modality
- **AND** busy commands preserve understandable labels and existing duplicate-submission protection without adding retries
- **AND** visible/unobscured focus, target-specific menu names, expanded state, menu navigation, Escape and focus return remain available
- **AND** controls remain understandable in forced colors and nonessential motion respects reduced-motion preference.

### Requirement: Both-theme verification and controlled release
The system SHALL require behavioral and compiled-runtime evidence for each migrated family, including all consumer families affected by a shared primitive change. A light-only check, class snapshot, build or earlier completed modernization task SHALL NOT constitute acceptance.

#### Scenario: Shared variant changes and responsive acceptance
- **GIVEN** a candidate shared token/button/badge/menu change and its affected callers
- **WHEN** a migration cut is considered complete
- **THEN** focused behavioral regressions and integrated affected-consumer checks pass, measured contrast is recorded, and actual compiled desktop/mobile light/dark interactions are inspected
- **AND** evidence covers applicable table/card modes, bottom-row/long menus, zoom/reflow, restricted authority, cancellation, stale conflict and existing error/recovery states
- **AND** all affected callers are verified or the change stays opt-in through the existing presentation API until migration, without a permanent compatibility layer
- **AND** absent authenticated runtime or missing trace remains an explicit blocker, not a waived acceptance criterion.

#### Scenario: Publication preserves existing work and data
- **GIVEN** privately verified migration work
- **WHEN** release is prepared
- **THEN** public activation requires explicit authorization, preserves concurrent work and complete coherent assets, and records source/manifest scope and a coherent rollback set
- **AND** no shared/public reset, reseed, new grants, schema change or domain mutation is performed merely to demonstrate styling
- **AND** tasks and handoff distinguish planning, isolated verification and actual public acceptance.

### Requirement: Registrar expansion keeps independent workflow facts
The system SHALL extend the accepted action hierarchy and semantic status presentation to the traced Registrar clearance, admission-form/checklist and configuration families without changing their existing eligibility, authority, commands or legacy list/detail/editor composition.

#### Scenario: Clearance readiness is not confirmation
- **GIVEN** admitted applicants with incomplete prerequisites, readiness, or a confirmed clearance
- **WHEN** the Registrar views the clearance table, cards or detail
- **THEN** prerequisite/reopened attention uses warning, readiness uses information, and actual confirmation uses success, each with its own supplied label
- **AND** admission, program selection, acknowledgement, document and historical paper-handoff facts remain separate
- **AND** only existing confirmed eligibility permits the existing print operation; color and bulk selection do not confer authority.

#### Scenario: Compact applicant destinations retain fresh server authority
- **GIVEN** an applicant row or detail and its current actor/session/attempt context
- **WHEN** staff open the target-named ellipsis, switch context, encounter an error, or dismiss the menu
- **THEN** destinations come from the existing fresh authorized projection; stale responses cannot repopulate a changed context
- **AND** the visible Review clearance link retains its native destination, document links retain their existing opening behavior, and no unsupported destination is invented
- **AND** Escape returns focus without changing selection, submitting a command or printing.

#### Scenario: Configuration availability and document review remain distinct
- **GIVEN** application requirements, academic cycles, document inspection/request states or setup readiness cards
- **WHEN** their traced controls and statuses are migrated
- **THEN** active availability is information, inactive/history is neutral, verified/completed facts use success, attention is warning, and missing/negative facts use danger under the owning mapping
- **AND** mandatory/optional categories, years, semesters, revisions, counts and navigation-context labels are not recolored as lifecycle state
- **AND** activation, version checks, freeze/private-note handling and existing confirmation/reason/cancellation behavior remain unchanged; styling introduces no new ceremony or business transition.

### Requirement: Mobile search and filter toolbar layout
The system SHALL render search inputs and secondary filter launchers together when available workspace permits and SHALL reflow controls safely when sidebar width, viewport, text scale or labels make the inline arrangement unfit. It SHALL preserve desktop control hierarchy, filter bindings, active chips, search debouncing and query parameters, but SHALL NOT preserve a colliding arrangement merely because the viewport is at least768px wide. This responsive expansion is planned under design§11/tasks§26; it does not assert implementation.

#### Scenario: Mobile search and filter launcher share primary row
- **GIVEN** a management table or list on a mobile viewport (< 768px)
- **WHEN** the toolbar renders at rest
- **THEN** the search input flexes to fill available space on Row 1 and the filter toggle button sits adjacent to it on Row 1 with a minimum 44px hit area
- **AND** the filter button displays a filter icon and the numeric count of currently active secondary filters
- **AND** wider workspaces retain the structured inline hierarchy where it fits, while constrained desktop-site/tablet workspaces may use the compact launcher or separate filter row without removing sort or actions.

#### Scenario: Filter drawer toggle preserves existing query and search state
- **GIVEN** active search terms, debounced filters, or active filter chips on a mobile surface
- **WHEN** staff tap the compact filter launcher
- **THEN** the secondary filter drawer expands below the primary row without refreshing the page, resetting the search input, or losing active chip selections
- **AND** selecting or modifying a filter in the expanded drawer updates filter state and triggers existing page-owned query/filter handlers identically to the desktop experience
- **AND** tapping the launcher again or dismissing the drawer closes the panel while retaining all applied filters.

#### Scenario: Graceful reflow at narrow viewports and large text
- **GIVEN** a narrow mobile viewport (e.g., 320px) or user-scaled text (e.g., 200% root font size)
- **WHEN** placing search and filter launcher on a single row would compress the search input below a usable threshold
- **THEN** the search input spans the full row and the filter launcher wraps cleanly to an adjacent row without overlapping, clipping text, or obscuring interactive controls.

### Requirement: Complete visual audit coverage is evidence-based
The system-wide visual audit SHALL reconcile actual UI routes, rendered pages, meaningful actor compositions and interactive states into a coverage ledger before claiming complete acceptance. Source file counts, GET endpoint counts, shared imports and representative screenshots SHALL NOT substitute for per-page evidence.

#### Scenario: Full-system scope is not narrowed to the first pilot
- **GIVEN** staff, applicant, public, administrative and specialized routed surfaces
- **WHEN** the audit is sequenced beginning with Registrar
- **THEN** all remaining page families stay on the coverage ledger with an explicit owner and acceptance or blocked state
- **AND** redirect/JSON/download/print endpoints, fragments and unrouted components are classified rather than counted as rendered page passes
- **AND** missing actor authority, fixture or physical-device evidence is recorded as unverified without widening permissions or fabricating acceptance.

#### Scenario: Every page receives real responsive inspection
- **GIVEN** a routable page and each meaningfully different authorized composition
- **WHEN** its visual audit is marked passed
- **THEN** compiled browser inspection and screenshots cover320/390/768/980/1024/1440CSSpx in both themes with applicable content and interactive states
- **AND** control intersections, page overflow, hit/focus accessibility and state retention are verified, not inferred from screenshots alone
- **AND** shared archetypes and known failures additionally cover breakpoint edges, enlarged text/reflow, landscape and keyboard/zoom/device gates with truthful evidence labels.

### Requirement: Card branding is composable and appropriate to the surface
Eligible existing card surfaces SHALL reuse the approved shared bottom-right background module rather than duplicating decorative markup. Adoption SHALL preserve page semantics, domain status labels, artifact geometry, content readability, control accessibility and existing workflows.

#### Scenario: Background remains flush and below foreground
- **GIVEN** an eligible card using the shared background and a page-specific icon/tone
- **WHEN** it is rendered in either theme, at a constrained width or with enlarged text
- **THEN** decorative margins cannot shorten its inner-card coverage, the motif remains clipped to the host and below foreground content, and pointer/focus behavior is unchanged
- **AND** optional decoration is hidden for print/forced-colors and does not add unnecessary motion.

#### Scenario: Not every rectangular surface is a decorative card
- **GIVEN** toolbar controls, table rows, inner metadata wells, alerts, QR/barcodes, camera/evidence canvases or generated document output
- **WHEN** the system-wide card inventory is reviewed
- **THEN** those surfaces retain their task/evidence purpose without automatic motif insertion
- **AND** quiet/dense cards and specialized tools receive an explicit suitability decision rather than a global change to generic Card.Root.

### Requirement: Shared responsive controls preserve caller-owned behavior
Responsive layout SHALL be centralized through existing presentation primitives where behavior genuinely matches. Domain filtering, query keys, sorting, suggestions, command payloads, authorization and state ownership SHALL remain with the existing page/domain callers.

#### Scenario: Phone desktop-site view does not compress search beneath filters
- **GIVEN** the Applications page at980CSSpx with the staff sidebar visible and its status/year/sort/reset controls available
- **WHEN** inline controls exceed the remaining workspace
- **THEN** search and filters reflow without intersecting, clipping or shrinking hit targets
- **AND** search/clear, suggestions, active chips, sort and selected records retain their established behavior before and after filter disclosure and viewport changes.

#### Scenario: Shared implementation does not erase specialized workflows
- **GIVEN** a list toolbar and a distinct studio/scanner/chat control area
- **WHEN** common presentation behavior is extracted
- **THEN** only the genuinely shared layout/interaction seam is reused and specialized commands/flow remain separate
- **AND** no new route-aware mega-component, duplicate legacy pattern or cross-domain status/authority inference is introduced.
