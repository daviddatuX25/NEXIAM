# System-Wide Table and Control Modernization Proposal

## Problem Statement
Across NEXIAM's management consoles (Admissions Desk, Examination Scheduling & Monitoring, Assessment Scoring, Document Requirements, and Public Policies), table presentation and control areas exhibit inconsistencies:
1. **Control Area vs. Table Header Clutter**: On several pages, secondary filters are cramped next to a narrow search box, or filter states diverge between Table and Card presentations.
2. **Missing Search Suggestions**: While some scheduling pages use suggestions, Admissions, Requirements, and Policies lack fast unconstrained search suggestions, forcing manual substring entry.
3. **Table Styling Divergence**: Several pages wrap tables in redundant `bg-card` boxes with double borders, lack `bg-muted/50` header styling, or have touch targets smaller than 44px.
4. **Table vs. Card Duality**: When switching to Card mode, table headers vanish; primary filtering must authoritatively live in the top control area so both views consume the exact same state without loss of capability.

## Proposed Solution
1. **Standardized Two-Tier Control Architecture**:
   - **Tier 1 (Omni-Search Bar)**: Spacious full-width search bar with unconstrained `w-full max-w-2xl` dropdown popover containing domain/category shortcuts and matching entities.
   - **Tier 2 (Secondary Filters & Sorting)**: Structured secondary dropdowns (status, academic cycle, date range, sort dropdown, and reset button) in a dedicated row.
   - **Tier 3 (Active Filter Chips)**: Prominent chip row with individual removal and "Clear all".
2. **Modern Table Ergonomics**:
   - Semantic `Table.Root`, `Table.Header class="bg-muted/50"`, `Table.Row`, `Table.Head`, `Table.Cell` without redundant outer card wrappers.
   - Interactive column headers in Table mode act as sort toggles with `aria-sort` and directional indicator arrows (`↑`/`↓`).
   - Interactive touch targets strictly $\ge 44\text{px}$.
3. **Phased Execution**:
   - **Phase 1**: Admissions Desk (`Admission/Index.svelte`)
   - **Phase 2**: Examination Operations (`Examination/Index.svelte`, `Examination/MonitoringIndex.svelte`)
   - **Phase 3**: Assessment & Release Desk (`Assessment/Grading.svelte`, `Release/Index.svelte`)
   - **Phase 4**: Setup Catalogues (`Setup/Requirements/Index.svelte`, `Setup/Rooms/Index.svelte`, `Setup/SeatingArrangements/Index.svelte`)
   - **Phase 5**: Public Communications & Policies (`Communications/Index.svelte`, `Communications/Policies/Index.svelte`)

## Founder-directed continuation: accessible actions and statuses — 2026-10-24

**Bounded Admissions pilot implemented and live under founder authorization; full-system migration remains incomplete.** Latest HANDOFF records r2 source/asset scope, actual private/public checks, guarded rollback and remaining acceptance/trace gates. Earlier completed tasks remain historical evidence. This continuation covers system-wide control consistency, begins with the Registrar interface, and treats light and dark mode as equal release gates.

### Confirmed direction

- Preserve the current institutional theme, page composition, staff vocabulary, and workflows. Exam Scheduling/Monitoring are incumbent interaction references, not proof that every existing control passes accessibility.
- Admissions table and cards expose **Review + one three-dot menu**; move secondary actions into that menu and remove the redundant Applicant preview entry/dialog. Preserve all applicable actions, including document printing, rather than hiding or deleting functionality.
- Make standalone workflow buttons visibly bounded at rest. Do not globally turn every ghost button, navigation link, menu item, or icon utility into a filled button.
- Establish one shared semantic status treatment with readable labels and optional supporting icons; pending is amber, success green, negative outcome/danger red, informational activity blue/teal, historical/inactive neutral. Meaning remains domain-owned.
- Inventory and migrate all system button/badge families, including raw HTML controls and custom wrappers, in bounded waves. Registrar-first is sequencing, not a reduction of the full-system scope.

### Why this is a system change

`Admission/Index.svelte` and `Admission/Show.svelte` map status to generic brand/secondary/outline variants. `Components/ui/badge/badge.svelte` supplies separate hardcoded semantic outline colors, while `resources/css/app.css` already defines light/dark semantic variables. `EntityRowActions`, `ActionDropdown`, `NavBadge`, printing controls, and page-local overrides are additional presentation boundaries. Recoloring one page or globally replacing `ghost` would leave inconsistency or introduce unrelated regressions.

### Deliverables and boundaries

1. A source-backed route/component/status inventory with each usage classified as migrate, preserve with reason, or blocked on a named domain decision.
2. A theme-aware semantic token and shared component contract, including rest/hover/focus/pressed/disabled/busy/error states and accessible action-menu behavior.
3. An Admissions pilot, followed by Registrar completion and explicit migration waves for operations, setup/staff/communications, academic/assistant, and applicant/public surfaces.
4. Behavioral regression evidence, measured contrast, compiled desktop/mobile light/dark inspection, and per-wave release/rollback records.

No new state machine, capability grant, backend action, retry policy, schema migration, notification, theme preference model, dependency, or document-template redesign is authorized. Domain-owned status interpretation and locked OMR/applicant layouts remain intact. Any actual domain change requires its own owning OpenSpec decision. The execution graph, acceptance matrix, trace obligations, and stop rules are in design §4 onward and tasks §10 onward.

## Founder-directed continuation: unified mobile search and filter toolbar — 2026-10-24

### Problem Statement
Across NEXIAM's responsive management consoles, mobile search and filter interfaces exhibit layout friction and visual noise:
1. **Search Full-Width Collision (`basis-full`)**: In shared `FilterToolbar.svelte`, the search container spans 100% width on mobile, forcing the Filter toggle and sort dropdown onto an awkward second row below search.
2. **Full-Width "Filters (N) ▾" Button Clutter**: Pages like Admissions (`Admission/Index.svelte`), Exam Scheduling (`Examination/Index.svelte`), and Release (`Release/Index.svelte`) render a prominent, full-width secondary button below search on every mobile load, pushing table records down by 56px even when closed.
3. **Inconsistent Touchpoint Placement**: Depending on the page, the mobile filter trigger is either a full-width bar below search, a details/summary dropdown, an unstacked horizontal row of selects, or absent.

### Confirmed Direction
- **Row 1 Side-by-Side Cohesion**: Search input and a compact 44px `[F N]` Filter launcher (featuring filter icon and active count badge) sit side-by-side on Row 1 on mobile viewports.
- **Desktop Order Untouched**: The existing desktop 2-tier control hierarchy (inline dropdowns, sort select, actions) remains 100% identical and unaffected.
- **Preserve All Functional Invariants**: No filter bindings, search debouncing, form submissions, active filter chips, or URL query parameters are modified or rendered unfunctional. Tapping the filter launcher toggles the filter panel below Row 1 without shifting or refreshing the search input.
- **Safety-Net Reflow**: At extreme narrow widths (320px) or 200% root text scale where forcing side-by-side would compress search below a usable threshold, the layout wraps cleanly without overlapping or obscuring touch targets.
- **Phased Rollout**:
  - **Wave 1 (Registrar & Admissions)**: `FilterToolbar.svelte`, `Registrar/EnrollmentEligibility.svelte`, `Admission/Index.svelte`, `Setup/Requirements/Index.svelte`.
  - **Wave 2 (Exam Operations)**: `Examination/Index.svelte`, `Examination/MonitoringIndex.svelte`, `Assessment/Grading.svelte`, `Release/Index.svelte`.
  - **Wave 3 (Catalogues & Setup)**: `Setup/Rooms/Index.svelte`, `Setup/SeatingArrangements/Index.svelte`, `Setup/Quotas.svelte`, `Setup/Index.svelte`.
  - **Wave 4 (Staff, Comms, Applicant)**: `Staff/Logs/Index.svelte`, `Communications/Index.svelte`, `Communications/Policies/Index.svelte`, `Applicant/AccessHistory.svelte`.
