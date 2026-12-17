# System-Wide Table and Control Modernization Design
(Aligned with Core UI Philosophy: Controls, Tables, and Responsive Spaces)

## 1. Core Architectural Philosophy

### 1.1 Canvas-First: Controls Are Workflow, Not Cards
- **No Enclosing Card**: Controls sit directly on the page background (`bg-background`). Never wrap search, filters, or toolbars in `<BentoCard>`, `<Card.Root>`, `bg-card`, or heavy outer borders.
- **Seamless Surface**: Only individual inputs and buttons carry borders (`border border-input bg-background dark:bg-input/30 text-foreground shadow-xs`).
- **Unconstrained Popovers**: Because there is no outer card wrapper with `overflow-hidden`, search suggestions comboboxes and select flyouts float freely with full z-index (`z-50`) without clipping.

### 1.2 Desktop Space Sharing vs. Mobile Stacking
- **Desktop (Fluid Width & Proportional Sharing)**:
  - Leading flexible omni-search: `flex-1 min-w-[280px]`.
  - Compact secondary controls: Filters (status, cycle, room, dates, sort) share the same row using standardized compact sizing (`h-9` or `h-10`, `text-xs`).
- **Mobile (390px Viewport)**:
  - Full-width search with touch-friendly height (`min-h-[44px]`).
  - Collapsible disclosure: Secondary filters do not render inline on mobile. They collapse behind a single compact trigger: `[ Filters (N) ▾ ]`.
  - Drawer / Popover: Trigger opens a compact drawer containing all secondary filters.
  - Sticky on scroll: The compact control bar is sticky (`sticky top-0 z-20 backdrop-blur-md bg-background/80 py-2`), keeping search and filter shortcuts reachable as staff scroll through records.

### 1.3 Input & Dropdown Parity (No Dark Sunken Controls)
- Uniform surface: `border border-input bg-background dark:bg-input/30 text-foreground shadow-xs`.
- Uniform height: `h-9` on desktop; `min-h-[44px]` on mobile.
- Internal truncation: Custom select/dropdown triggers wrap label text in `min-w-0 flex-1 truncate`.
- Pinned chevron: `ChevronDown` carries `shrink-0 ml-1.5 size-4` pinned to the right edge.

### 1.4 Table Canvas: Transparent, Clean & Interactive
- **Direct Canvas**: `<Table.Root>` sits directly on the transparent page surface without an enclosing `bg-card` wrapper.
- **Subtle Headers**: `<Table.Header class="bg-muted/40 border-b border-border">`.
- **Subtle Rows**: `<Table.Row class="border-b border-border/40 hover:bg-muted/30 transition-colors">`.
- **Clickable Column Headers**: Desktop headers are interactive sort buttons with `aria-sort` and directional icons (`ArrowUp`, `ArrowDown`, `ArrowUpDown`).
- **Mobile Transformation**: `<SwitchableListView>` renders high-density table on desktop ($\ge 768\text{px}$) and transforms to 100% full-width stacked cards on mobile ($< 768\text{px}$).

### 1.5 Actions Hierarchy: Rule of 2 + 1
- Primary action visible (e.g., Create, Auto-Distribute).
- One key contextual action visible.
- Secondary actions tucked into `ActionDropdown` with compact numeric badges.
- **Row-Level Actions & Single-Badge Status Columns**:
  - `Status` columns render a single lifecycle status badge per row (never stacking secondary mode badges, inline toggle buttons, or `— (Locked)` text).
  - Secondary operational modes (`Assignment` mode on Exam/Consultation sessions, `Access` delegations on Staff Directory) occupy their own dedicated read-only column.
  - Per-row secondary mutations (`Enable/Disable Auto-Assign`, `Activate/Deactivate`, `Manage Quota`, `Edit public details`) reside inside the per-row `EntityRowActions` (`...`) overflow menu.

## 2. Shared sortable-column module — founder-directed 2026-10-15

Exam Scheduling is the incumbent visual/interaction reference. Preserve the legacy session-list shape, existing FR/BR and GF-22 §1.4 interactive-table contract; this cut changes presentation/order only, not session lifecycle, capabilities, booking, conduct, polling, bulk eligibility or persistence.

`Components/kit/SortableTableHead.svelte` owns the semantic column header, accessible button, focus treatment, 44px target and Lucide directional indicators. Its caller supplies label, current semantic direction and click handler; page-owned sort keys, comparators and server query options stay in their existing domains. Exam Scheduling, Exam Monitoring active/history and Release Day Scheduling use this single module. Checkbox/action columns remain non-sortable.

- Given a sortable column, when activated repeatedly, then displayed rows alternate ascending/descending and only that column announces the active `aria-sort`.
- Given numeric counts or timestamps, when sorted, then ordering uses numeric values or chronological data rather than formatted labels.
- Given selection, search, cycle or status filters, when column order changes, then selected IDs and applied filters remain intact and cards use the same ordered rows.
- Given an existing server-supported sort, when selected from header or toolbar, then both controls describe the same sorting state and preserve the existing query contract.
- Given a display-only local sort or paginated monitoring history, when sorted, then only the currently loaded rows are reordered; this cut does not claim cross-page server ordering for unsupported columns.

## 3. Contextual form and input guidance (3-Zone progressive disclosure) — founder-directed 2026-10-16

Form surfaces across Exam Scheduling, Direct Assessment, Release Day Scheduling, Setup catalogues, Authoring Studios, Personnel, and Communications use a strict 3-Zone progressive disclosure hierarchy built on existing `Components/kit/` primitives (`PageHeaderBar`, `InfoPopover`, and muted Tier 1 helper text) without inventing new tooltip chrome or spamming self-evident fields:

1. **Zone A — Beside Page Title (`PageHeaderBar`)**:
   - Index hubs, queues, and multi-panel studios retain `tourKey` (`TourTriggerGlyph` + `XiamNpcDialog`).
   - Standard Create/Edit forms use `PageHeaderBar` `description` for 1-sentence lifecycle context (e.g., draft creation vs publication), never a multi-step walkthrough tour.
2. **Zone B — Beside Section / Card / Fieldset Header (`InfoPopover`)**:
   - When 2+ controls inside a section or sub-card share one policy or mental model (e.g., *Seating mode*, *Schedule Notifications & Reminders*, *Distribution pattern*, *Room availability*, *Space kind*, *Office & Role Assignment*, or *Personal information* on public `/apply`), a single `<InfoPopover>` sits inline beside the section header (`<h3>`, `<Card.Title>`, `<legend>`). Individual radio/checkbox items inside that group do not repeat help triggers.
3. **Zone C — Beside Individual Input `<Label>` (`InfoPopover` + optional Tier 1 subtext)**:
   - Used strictly on individual fields with hidden lifecycle gates, compatibility filters, or cross-module consequences (e.g., compatible `Seating arrangement` filtering, or `Auto-Assign` triggering on draft sessions as soon as the session is created while remaining in `Draft`).
   - Tier 1 muted subtext (`text-xs text-muted-foreground`) appears directly below inputs where uniqueness or immutability constraints are needed before typing (`Session code`, `Room code`, `Total desks`).
   - Tier 0 self-evident inputs (`Academic year`, `Room`, `Date`, `Start time`, `End time`, `Name`, `Email`) and `Test Kit` (which follows the KIT-04 founder rule of no verbose kit/help descriptions and already renders its selected Booklet/Answer Sheet/Test Setup metadata + `Open Test Kits` link) remain clean of extra icons.


## 4. Accessible actions and statuses: execution plan — 2026-10-24

**State: bounded Admissions pilot live and authenticated private/public light/dark proof recorded; full-system migration incomplete.** Latest HANDOFF records r2 scope, scheduling-release preservation, actual checks, rollback and the founder review gate. This continuation supersedes §1.5 only where its action-visibility guidance conflicts with the approved Admissions rule below. Earlier checked tasks do not prove the remaining continuation. Full-system scope is retained; Registrar is the first proof slice. Product mode is Operate: scanability, reliable affordances, and unchanged workflows outrank visual novelty.

### 4.1 Decisions and non-goals

1. Admissions: one visible **Review** action and one three-dot overflow trigger per table row/card. No separate Applicant preview. Secondary actions remain available under the same capabilities and state predicates.
2. Preserve page layout, list/detail journeys, filters, sorting, bulk selection, staff vocabulary, institutional green identity, and existing theme preferences.
3. Give standalone workflow actions a discernible surface/border at rest. Preserve legitimate low-emphasis utilities and menu rows; do not perform a blind `ghost` replacement.
4. Use shared semantic presentation, not brand-primary as a substitute for success. Domain facts remain independent: Accepted is not documents complete, clearance confirmed, external enrollment, released results, or a successfully delivered notification.
5. Light and dark mode must both pass. A light-only implementation is incomplete.
6. No domain/authz/persistence/transaction/idempotency/audit changes. No global status-string inference, monolithic cross-domain status registry, new CSS framework, dependencies, compatibility shims, or second button/badge kit.

### 4.2 Inventory before migration

Maintain the execution inventory within this design, expanding §8 before each wave. Discover all `Button`/`buttonVariants` and `Badge`/`badgeVariants` imports/re-exports, native `button`/action anchors, custom pills/spans, CSS selectors, and shared wrappers. Use language-server references for exported APIs when available; combine structural inspection with text discovery so multiline/dynamic variants are not missed.

Each inventory row records:

- owning surface/component and concrete route(s), actor/capability/scope, owning domain OpenSpec;
- control purpose: workflow CTA, secondary workflow action, navigation, utility, menu trigger/item, filter/selection chip, lifecycle status, category/mode, count, feedback, or chart/document annotation;
- state values and exact source of truth; label; semantic tone; icon; raw color/font/height/opacity overrides;
- actual backgrounds in light/dark, including table hover/selection, card, popover, modal, and transparent/glass compositing;
- existing rest/hover/focus/pressed/disabled/busy/invalid, loading/empty/denied/conflict/offline/recovery behavior where applicable;
- disposition: migrate / preserve with explicit reason / blocked on a named decision; target primitive, tests, browser evidence, and completion status.

Inventory counts are a baseline, not proof of coverage. Every discovered production usage must be reconciled; no unexplained remainder. Samples/story fixtures, generated/third-party code, logos, charts, document content, and categorical pills are identified separately, not mechanically recolored. Newly discovered legitimate families join an existing wave before that wave can close.

### 4.3 Trace and ownership gate

| Slice | Evidence and disposition | Contract / story | Target and preserved invariants |
|---|---|---|---|
| Admissions actions | Legacy `Pages/Applications/Index.svelte` row/card action matrix and `Show.svelte`; current `Pages/Admission/Index.svelte`. PRESERVE list/detail/action intent; REPLACE action arrangement and remove preview under founder approval. | FR-002–FR-004, REQ-VS-004; existing E2-S03 / INV-016 detail trace; GF-22 tables/forms/feedback. Story UI-ACT-01 below. | Existing Review route and accept/dismiss/reopen/document commands; existing capabilities, resource scope, version/confirmation/reason/receipt handling. |
| Admissions status/checklist | Current Index/Show and `docs/legacy-reference/10-admission-attempt-detail-trace.md`; PRESERVE independent admission/document/clearance facts; REWRITE presentation only. | Same intake trace plus owning clearance OpenSpec; story UI-STAT-01 below. | Domain-owned status-to-tone mapping; no relabeling of stored states or automatic clearance. |
| Shared components and later waves | Shared button/badge/action sources and the matching legacy page/controller or documented no-equivalent finding. PRESERVE semantics; standardize presentation only. | Existing owning domain FR/BR/story and GF-22 clauses, resolved in the inventory before editing each family. Story UI-SCALE-01 below. | Same commands/queries, routes, field visibility, scopes, audit, idempotency and after-commit effects. Missing trace blocks that family, not unrelated traced work. |

**UI-ACT-01:** As authorized Registrar staff, I can review an application or discover its applicable actions without scanning a row of competing buttons. Given pending/correction/accepted/dismissed states and restricted capabilities, table/card menus expose exactly the permitted existing actions; Cancel leaves state unchanged, invalid reasons preserve existing feedback, and stale/conflicting state never silently executes a different command.

**UI-STAT-01:** As staff using either theme, I can identify status without relying on color. Given an accepted application with outstanding mandatory documents, Accepted remains a success-toned admission label and the document warning remains separately visible; no combined “complete” state is inferred.

**UI-SCALE-01:** As an operator moving between desks, I recognize action hierarchy and status meaning consistently. Given a migrated family, light/dark, keyboard/touch and responsive presentations preserve functionality, while exceptions are explicitly classified and no page-local palette overrides the shared semantic contract.

## 5. Shared presentation contract

### 5.1 Token ownership and dark mode

`system/resources/css/app.css` remains the light/dark token authority. Reuse its existing semantic variables where their measured pairs pass; add only missing presentation roles for status surface, foreground, and border. Keep brand-primary, action-danger, and status-danger conceptually distinct even when they share a hue. Do not darken/lighten a single literal and assume equivalent accessibility.

| Semantic role | Light mode direction | Dark mode direction | Meaning boundary |
|---|---|---|---|
| Warning / waiting | Pale amber surface, dark amber text, visible border | Deep amber surface, light amber text, visible border | Pending; needs attention distinguished by explicit label/icon |
| Success | Pale green surface, dark green text | Deep green surface, light green text | The named successful fact only |
| Danger / negative | Pale red surface, dark red text | Deep red surface, light red text | Failure, dismissed outcome, or danger; no automatic “inactive = danger” |
| Information | Pale blue/teal surface, dark text | Deep blue/teal surface, light text | Confirmed informational/active state, not every “published” string |
| Neutral | Neutral surface, readable text/border | Elevated neutral surface, readable text/border | Draft/history/inactive/category where appropriate |

Final numeric colors are an implementation deliverable backed by a contrast report, not an unmeasured palette promised by this plan. Assess actual computed/composited backgrounds; existing white-on-success or dark destructive text cannot be assumed safe. Required text contrast is at least 4.5:1; aim for 7:1 for small critical status text when practical. Essential control boundaries, meaningful icons and focus indicators need at least 3:1 against adjacent colors. Disabled controls are exempt from WCAG contrast minimums, but remain understandable with a visible reason when relevant.

Keep existing Light/Dark/System selection, persistence, interface scale, and live theme switching. Verify System using the existing OS preference behavior; do not introduce another preference store. Forced-colors rendering must retain labels, recognizable boundaries and focus without relying on shadows/background colors. Reduced-motion mode removes nonessential animation; no blinking/pulsing status badges.

### 5.2 Buttons, links and menus

Reuse `Components/ui/button/button.svelte`, `EntityRowActions.svelte`, `ActionDropdown.svelte`, `HeaderActions`, and the existing portaled dropdown primitives. Review all consumers before changing a shared variant; migrate overrides within the owning wave and remove obsolete styling without leaving aliases.

| Purpose | Presentation rule |
|---|---|
| Primary page/form action | Existing substantial brand treatment; normally one primary per action group; do not make every row solid green |
| Secondary workflow action / row Review | Bounded surface and border, readable at rest in both themes; consistent padding/weight/radius |
| Three-dot workflow trigger | Bounded button matching the row action, accessible target-specific name; hidden when no applicable actions exist |
| Destructive action | Explicit verb/target and danger treatment; retain existing reason/confirmation; separate from ordinary menu items |
| Utility/navigation/menu item | Low-emphasis/ghost/link remains legitimate when context and focus make it recognizable |
| Filter/selection chip | Interactive semantics and visible selected state independent of color; not a passive status badge |

Use native links for navigation and buttons for commands; never nest interactive elements. Preserve non-GET form method/CSRF semantics. A disabled link must not remain navigable by click, keyboard, middle-click or its href; no `aria-disabled`-only substitute. Busy controls retain an understandable label and prevent duplicate activation according to the existing command contract; no new retries. The visible border/surface must not exist only on hover.

Use the existing 44px management-action target contract for migrated controls and menu hit areas; increase hit area rather than making every icon 44px. Where inline text links or specialized dense tools legitimately differ, record the exception and verify WCAG 2.5.8 minimum/spacing rather than silently shrinking a shared primitive. Preserve density through spacing/layout, not illegible labels or overlapping hitboxes.

**Sizing trap:** `app.css` sets the root font size to 14px. Rem-based classes such as `min-h-11` must not be assumed to measure 44 CSS pixels. Verify computed dimensions at normal and user-selected interface scales; use explicit pixel minimums where needed to satisfy the actual target contract.

Menus support Enter/Space, arrow navigation, Home/End as supplied by the existing primitive, Escape, focus restoration, announced expanded state, and disabled/hidden-item semantics. Portals must escape scroll clipping, remain viewport-bounded, and preserve pointer/page scrolling. Selecting a command opens its existing confirmation/reason flow; closing/cancelling never submits or changes selection.

### 5.3 Badges and status mapping

Extend the existing badge primitive/variants rather than introducing a parallel StatusBadge system without demonstrated need. Generic badges remain usable for categories/counts; lifecycle consumers explicitly select their semantic variant. Domain mapping functions/presenters own label/tone/icon choices close to their data; share only genuinely identical mappings, not unrelated raw status strings.

- Default lifecycle badge: soft-filled semantic surface, readable foreground/border, at least 12px text at normal interface scale, normal word casing, and non-clipping line-height/padding. Remove conflicting page-local 9/10px/uppercase/color overrides on migrated status badges.
- Always show the actual status label. Optional Clock / Check / Warning / X / Archive icons supplement it; decorative icons are hidden from assistive technology.
- Static badges are not focusable buttons. Do not put `role="status"` or live regions on every table badge; announce meaningful asynchronous updates through the existing bounded feedback region.
- Distinguish lifecycle from category, booking mode, access delegation, counts and independent document readiness. Keep safety-critical readiness visible; a single lifecycle badge rule is not permission to delete document warnings.
- Unknown/new domain statuses show a readable neutral fallback using safe supplied labels; no guessed success, unsafe raw markup or fabricated availability. Add explicit mapping when the owning domain defines meaning.
- Scope status changes to semantics, not charts/branding/printed templates. Chart success/failure palettes and legends require separate contextual review; signed/generated document appearance remains domain-owned.

## 6. Execution graph and wave ownership

Shared prerequisites are serial. Page migrations can proceed in parallel only after the shared contract is proven, with disjoint page ownership and one integration owner for shared components/CSS. Do not run competing global builds/releases. A slice closes only after its own real workflow proof.

| Work package | Blocked by | Scope and completion boundary |
|---|---|---|
| A — inventory and mapping | None | Reconcile all production families, domain traces, override/exception register; capture incumbent references and both-theme baseline when runtime is available |
| B — shared contract and primitives | A | Implement measured light/dark tokens and necessary existing component fixes; validate representative button/badge/menu consumers and all affected shared callers before merge |
| C — Admissions pilot | B | Index table/cards and Show: Review + menu, no preview, independent semantic admission/document badges, unchanged operations; compiled light/dark desktop/mobile proof |
| D — Registrar completion | C acceptance | All inventoried Registrar-accessible screens, detail/checklist, setup/catalogue and communications controls available to Registrar; include shared pages once, not once per role |
| E — Examination/Release operations | C acceptance + B | Scheduling, monitoring active/history/conduct, scoring/import, Release Scheduling/Release Day/results; respect all OMR and domain layout locks |
| F — staff/governance/shared setup | D ownership reconciliation + B | Personnel, Admin, audit, spaces/cycles/programs, notifications/communications/catalogues; exclude files already owned by D/E |
| G — academic, Guidance and assistant | B + prior shared-consumer reconciliation | Academic review/advising/clearance consumers, Guidance-specific desks, Xiam operational statuses; preserve academic/result privacy and assistant authority boundaries |
| H — applicant/public | C acceptance + B | Applicant pages, login/recovery, application/public forms, public content actions; preserve locked applicant navigation/layout and brand/document exceptions |
| I — final reconciliation and release | C–H verified | No unexplained production remainder, no accidental duplicate action/old palette, integrated affected-consumer checks, both-theme smoke and authorized coordinated activation |

The graph describes dependencies, not permission to bypass the Registrar pilot. Later implementation tickets each name exact files/routes/state fixtures, owning domain trace, forbidden changes, blockers, tests, browser scenarios and evidence location. Use repository GitHub issue conventions when tickets are published; this plan does not create issues or authorize public rollout.

## 7. Acceptance and rollout gates

### 7.1 Verification matrix

For shared primitive changes, inspect every affected consumer family, not only the nominal wave. For each migrated surface exercise the actual applicable combinations; record N/A with a reason rather than inventing states.

| Dimension | Required evidence |
|---|---|
| Theme/surface | Light and dark on canvas, card, popover/dialog, table rest/hover/selection; live switching and System preference |
| Responsive/readability | Desktop 1440px and mobile 390px; narrow 320px/reflow at 400% zoom; 200% text/approved interface scale; no clipped labels, controls or menus; legitimate data-table scroll retained |
| Input/accessibility | Keyboard-only, touch targets, visible/unobscured focus, screen-reader names/state, forced colors and reduced motion; grayscale and red/green color-vision simulation as supplemental checks |
| Action states | Enabled, hover, focus, pressed/open, disabled, busy, invalid and error/recovery; correct link vs command behavior |
| Record states | Actual lifecycle states, restricted authority, no records/no matches, stale conflict, offline/degraded/pending effect where the workflow already supports them |
| Menu geometry | Single row, final row, long menu, narrow viewport, horizontal table scroll, card/table parity; Cancel/Escape and return focus |
| Preservation | Same authorized actions/targets/payloads, document context, selection/filter/sort/page state, reason/confirmation, no duplicate submission, no real-data mutation during public inspection |

Permanent tests cover user-visible bugs, not token/class snapshots: action eligibility and target, keyboard/focus, cancellation/no-submit, disabled navigation, state/label consistency, preservation of accepted-plus-pending-documents, and invalid/conflict recovery. Adapt existing Admissions and dropdown regressions; do not re-pin incidental markup/column/order assertions as a substitute for behavior. Run focused affected tests, integrated shared-consumer tests and the production build once per completed integration cut. Do not add tests that merely assert a CSS string or copy a mapping table.

Measure rendered contrast using computed foreground/background including alpha compositing. Report role/theme/surface/state/pair/ratio/pass; a tool scan alone does not prove menu behavior or full WCAG conformance. Supplement automation with actual compiled Compose runtime interaction and screenshots of the changed surfaces in both themes. Current planning-session browser launches failed and anonymous `/admissions` redirects to login: authenticated visual baseline and all behavioral acceptance remain unverified, not waived.

### 7.2 Release and stop rules

- Do not mark a wave done on compilation/tests alone or because earlier modernization tasks were checked.
- Missing legacy disposition, domain trace, safe action/document-menu composition, status semantics or authz/state coverage blocks that family until resolved. Do not hide an action to make the menu fit.
- No reset/reseed of shared/public data. Use an isolated Compose runtime and existing developer-ready identities/fixtures; populate realistic status examples only in the isolated environment. Record exact login/recreation commands and URLs in HANDOFF when implemented; historical demo credentials are not evidence of a current runnable fixture.
- Shared CSS/variant changes have system-wide blast radius immediately. Either integrate and verify all affected callers before merging or make the shared change opt-in through the existing variant API until its callers are migrated; remove obsolete variants/overrides at final cutover. No long-lived compatibility layer or unverified global flip.
- No public asset activation, commit/push, schema change or dependency change is implied by this plan. Publish only with explicit authorization and the existing coordinated release procedure; preserve concurrent assets/work, record exact manifest/source scope, and retain a coherent prior JS/CSS asset set for rollback.
- After each verified implementation cut update tasks, HANDOFF and the master checkpoint with exercised states/themes, remaining exceptions, fixtures and release/rollback status. Planning evidence stays distinct from private verification and actual public acceptance.

### 7.3 Primary accessibility references

- WCAG 2.2 [Use of Color](https://www.w3.org/WAI/WCAG22/Understanding/use-of-color.html): meaning cannot rely on color alone.
- [Contrast Minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html) and [Non-text Contrast](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast.html): measured text and meaningful UI contrast.
- [Target Size Minimum](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html): WCAG AA baseline is 24px or qualifying spacing/exceptions; this project's migrated management target is the stronger 44px rule.
- [Menu Button Pattern](https://www.w3.org/WAI/ARIA/apg/patterns/menu-button/): roles, expanded state and keyboard behavior.

## 8. Seed inventory and exception register

This is a source-backed starting inventory, not an exhaustive completion claim. Expand with concrete routes, domain traces, complete status values and verification evidence in work package A.

| Family / source | Observed issue or boundary | Planned disposition |
|---|---|---|
| `resources/css/app.css` | Existing light/dark primary/success/warning/info/destructive pairs; translucent surfaces | Measure/reuse; add only missing semantic status roles, preserve theme selection |
| `Components/ui/button/button.svelte` | Shared variants, sizes, anchor/button paths, focus/motion/disabled behavior | Audit all consumers before shared changes; fix actual semantic/accessibility defects within this contract |
| `Components/ui/badge/badge.svelte` | Semantic variants currently use hardcoded emerald/amber/red outlines | Consolidate semantic presentation onto measured theme roles; retain neutral/category use |
| `Components/kit/EntityRowActions.svelte`, `ActionDropdown.svelte` | Existing portaled menus and low-emphasis triggers; unrolled contexts | Reuse; bounded workflow triggers; preserve keyboard, form submission, hidden/disabled and unrolled behavior |
| `Pages/Admission/Index.svelte` | Multiple table actions and duplicated card controls, Preview dialog, generic status variants, small badge text | Pilot; Review + one menu; remove preview-only state/imports; keep existing callbacks and document actions |
| `Pages/Admission/Show.svelte` | Separate status mapping and checklist states | Same semantic meanings as list; preserve detail layout and distinct readiness facts |
| `Components/kit/NavBadge.svelte`, `KpiCard.svelte`, `ModeBanner.svelte` | Page/navigation/feedback-specific color maps | Inventory separately; reuse semantic color roles where meaning matches, preserve count/trend semantics |
| `Components/kit/PreferencesMenu.svelte`, password visibility, filter clear controls | Legitimate utility/selection ghost controls | Preserve low emphasis with adequate focus/hit area; do not blanket-fill |
| `Components/kit/Xiam/XiamProposalCard.svelte`, `XiamAssistPanel.svelte` | Local execution/capacity/error palettes and tiny pills | G; preserve proposal/commit/error/privacy meaning, do not infer action success from color |
| `Components/kit/samples/*`, document previews and chart illustrations | Synthetic/example or document/illustration-specific colors | Classify separately; no automatic lifecycle conversion or changes to printed content |
| `lib/theme.svelte.ts` | Existing saved/system/layout-local appearance resolution and root dark class | Preserve mechanism, local overrides and persistence; use existing theme regressions |
| `Components/Admission/DocumentRequirementsPanel.svelte` | Verified/deficient/missing mapper uses light `*-50` backgrounds without matching dark backgrounds; separate interactive filters | C/D; explicit both-theme checklist treatment, native selected-state semantics, preserve document rules |
| `Components/Admission/OfficeInquiryWorkspace.svelte`, `Components/Notifications/NoticeFamilyList.svelte` | Open/Closed/unread versus Applicant/Public/reference categories; draft/active notice variants | D/F/H ownership reconciled; migrate status meaning without recoloring category metadata |
| `lib/applicant-journey.ts`, `Components/kit/ApplicantJourneyNode.svelte` | Shared journey appearance outside Badge | H; preserve node shape/current-progress behavior and reduced-motion handling |
| `Components/Omr/Workbench/OmrBatchQueueModal.svelte` | Interactive filters and Needs Review/Clean chips | E; distinct selected state and review state; preserve OMR workflow/layout |
| `Pages/Examination/Index.svelte`, `Show.svelte`, `MonitoringIndex.svelte`, `Monitoring.svelte` | Repeated lifecycle mappings; Monitoring adds LIVE/STANDBY/STALE and attendance/outbox states | E; consolidate only identical session mappings, retain lifecycle versus freshness/sync distinctions |
| `Pages/Consultation/ConsultationSessions.svelte`, `ConsultationSessionShow.svelte`, `Dashboard.svelte` | Repeated session maps plus separate advising outcomes and interactive status filters | E/G file ownership resolved in A; never flatten outcomes into session state or treat selected filters as badges |
| `Pages/Release/Index.svelte`, `PrintBatch.svelte`, `ResultSheet.svelte`, `ResultSheetBulk.svelte` | Grading lifecycle, document readiness, printed state and job state differ; print sheets use white-paper rules | E; preserve independent facts and printed/PDF identity in either app theme |
| `Pages/Setup/Index.svelte`, `Requirements/Index.svelte`, `Rooms/Index.svelte`, `NormPackages/Index.svelte`, `TestKits/Index.svelte` | Readiness overrides; active/inactive, approval/retirement and kit-use maps; room kinds are categorical | D/F/G reconciled by file, not duplicated by office; do not force all inactive/retired states to red |
| `Pages/Staff/Personnel/Index.svelte`, `Staff/Logs/Index.svelte`, `Staff/Home.svelte` | Personnel/onboarding/MFA, online/recent/offline presence, KPI badges/chart series | F; preserve each meaning and chart/role/delegation exceptions; presence is not employment state |
| `Pages/ProgramHead/ApplicantShow.svelte`, `ProgramShow.svelte` | Repeated applicant stage/follow-up maps; tier/review-basis metadata | G; current academic sources are under ProgramHead, not an assumed Academic directory |
| `Pages/Applicant/SchedulePipeline.svelte`, `Schedule.svelte`, `ReleaseSchedule.svelte`, `ReleaseDay.svelte`, `ExamDay.svelte`, `AdmissionClearance.svelte` | Progress/timeline/prose states and tentative versus official appointment/readiness facts | H; preserve locked applicant composition and exact appointment/publication semantics |
| `Pages/Applicant/AccessHistory.svelte`, `Pages/Public/Faqs.svelte`, `Pages/Communications/Index.svelte`, `Policies/Index.svelte` | Access-history/FAQ/office categories, selected filters, publication lifecycle and placement metadata | H/D/F ownership reconciled; categories remain neutral/contextual and filters retain selected-state semantics |

### 8.1 Existing regression anchors and known coverage gaps

Reuse `tests/frontend/entity-row-actions.test.ts`, `action-dropdown.test.ts`, `action-menu-unroll.test.ts`, `admission-checklist-list.test.ts`, `document-requirements-panel.test.ts`, `document-requirement-card.test.ts`, `theme.test.ts`, `theme-bootstrap.test.ts`, `theme-server.test.ts`, `applicant-journey.test.ts`, and `omr-workbench.test.ts` as applicable. They are navigation points, not a claim that current checks pass or already prove this continuation.

Source survey identified unrolled action links retaining href while aria-disabled, external action links not uniformly applying disabled, and Link-wrapped Button paths. Treat these as concrete semantic risks in B, with observable activation/focus/submission regression coverage; do not broadly redesign navigation. Existing theme-resolution tests do not prove rendered contrast, computed 44px targets or per-page both-theme parity. Add only missing consumer-visible behavioral coverage and actual computed/rendered checks; do not introduce CSS-string-only Button/Badge tests.


### 8.2 Source-backed file ownership and scan baseline (2026-10-24)

**Scope/method.** The initial text scanner did not retain trustworthy counts and was superseded by a structural Svelte-compiler `parse(..., {modern: true})` traversal of every `.svelte` source under `system/resources/js`. The retained [CONTROL-INVENTORY.json](CONTROL-INVENTORY.json) records each candidate file, literal markup declarations, provisional primary wave owner and blocked/preserve disposition. All sources parsed without errors. It finds **328 candidate files, 1,127 native button declarations, 1,381 Button declarations, 498 Badge declarations and 104 native anchors**. The 453 status-like span candidates are opening-tag heuristics requiring manual interpretation, not verified lifecycle statuses. Loops/branches mean source declaration counts are not runtime instance counts. JS/TS style mappings and wrappers remain covered by the source survey, not those markup totals.

**Coverage limitation and execution boundary.** The census is a complete structural discovery baseline for the stated markup kinds, not completed per-route semantic classification. Later families remain blocked on exact domain traces, actors/scopes and rendered evidence. The bounded shared-control/Admissions pilot uses the existing explicit §4.3 trace and opt-in status appearance; it does not globally recolor untraced callers. Tasks10.1/10.2/10.4 remain open until full per-family reconciliation, while their traced pilot subset can proceed without claiming system-wide completion. Each production source has one provisional primary implementation owner; shared consumers are verification obligations rather than duplicate edit ownership.

| Wave | Primary source ownership / production file families | Routes / actor and scope | Trace / status interpretation |
|---|---|---|---|
| D — Registrar | `Pages/Admission/**`; `Components/Admission/**`; `Components/admission-support/**`; `Pages/Registrar/**`; shared `Components/kit/**`, `Components/ui/**`, `Layouts/AuthenticatedLayout.svelte`; Registrar-used `Pages/Communications/**`, `Components/Communications/**`, `Pages/Knowledge/**`, `Pages/Notifications/**`, `Components/Notifications/**`, `Pages/Setup/**`, `Components/Setup/**` | `/admissions`, admission detail/create/edit/inquiries; Registrar access to shared Setup, communications, knowledge, notifications, enrollment eligibility. Staff actor; exact capability/resource scopes vary by route. | Admission acceptance/decision and document checklist preserve independent facts per §4.3. Other catalog, message, policy and setup mappings require each owning domain trace; interpretation **unverified / blocked** until reconciled. |
| E — Examination / Release operations | `Pages/Examination/**`; `Pages/Assessment/**`; `Pages/Import/**`; `Pages/Release/**`; `Components/Examination/**`; `Components/Assessment/**`; `Components/Ingestion/**`; `Components/Omr/**`; `Components/ResultSheet/**`; `Components/DocumentTemplate/**`; `Components/scheduling/**`; `Components/kit/SortableTableHead.svelte` (shared) | Existing examination scheduling/monitoring/scoring/import/release/result operations; staff capability and record scope are domain-specific. | Session lifecycle, attendance/freshness/sync, scoring/import, print/job states are distinct. OMR and print/document composition exceptions retained. Exact mapping and per-route trace **unverified / blocked**. |
| F — Staff, governance, shared setup | `Pages/Staff/**` except pages assigned G/H by actual consumer; `Pages/Setup/**` and `Components/Setup/**` not assigned D/E; `Pages/Communications/**`, `Components/Communications/**`, `Pages/Notifications/**`, `Components/Notifications/**` not assigned D; shared `Components/kit/**` and `Components/ui/**` only once under shared-primitives integration | Personnel, staff/admin, audit, cycles/programs/spaces/catalogues and governance/notification routes. Actor/scope is route capability, not inferred from file path. | Presence, employment/MFA, delegation/access, readiness, categories and counts are non-equivalent. Domain interpretation **unverified / blocked** absent owning trace. |
| G — Academic, Guidance, assistant | `Pages/ProgramHead/**`; `Pages/Consultation/**`; `Components/consultation/**`; `Components/kit/Xiam/**`; `Pages/Setup/AdmissionSupport/**`; `Components/admission-support/**` where not shared with D; relevant `Pages/Registrar/EnrollmentEligibility.svelte` ownership to be resolved with D | Program Head academic applicant/program views; Guidance consultation/advising and Xiam surfaces; exact capability and academic/program scope must follow owning domain authority. | Applicant stage, follow-up, advising outcome, proposal/capacity/execution and unknown-outcome meanings remain separately owned. Per-file domain trace **unverified / blocked**; no status semantics inferred from colors/text. |
| H — Applicant / public | `Pages/Applicant/**`; `Pages/Public/**`; public `Pages/Admission/Apply.svelte`, `Confirmation.svelte`, `OpeningAlert.svelte`; `Components/Applicant/**`, `Components/applicant/**`, `Components/public/**`; public-facing shared shell/components as actual callers dictate | Applicant own-record portal, anonymous public content/application/signup, and authentication/recovery routes. Exact route audience and ownership must be confirmed from route/controller, not filename alone. | Applicant journey, appointment, result publication, consent and own-data boundaries remain locked/domain-owned. Preserve brand/document and applicant composition; detailed trace **unverified / blocked**. |

**Cross-cutting and exceptions retained:** `Components/kit/**` and `Components/ui/**` are shared sources assigned once to the shared-primitives integration owner; consumer waves must enumerate their affected callers, not duplicate ownership. `Pages/Foundation/**`, `Pages/UiKit/**`, `Components/kit/samples/**`, walkthrough/demo/reference viewers, generated/third-party files and non-production previews are to be identified separately as samples/reference or excluded with evidence. `Components/Omr/**`, `Pages/Assessment/Omr/**`, OMR configuration and result-sheet/print components retain specialized camera/queue/review and printed-document layout locks; audit controls without redesigning those compositions. Charts (`Components/kit/{DoughnutChart,LineChart}.svelte`, radar/hexagon components), data visualizations, logos, avatars, document previews, categorical/mode/access/count chips, selected-filter chips, feedback and menu items are not automatically lifecycle badges or recolored. CSS selectors/overrides and dynamic classes are outside this text-source file census and require separate `resources/css` / inline-style reconciliation.

**Ownership conflicts / blockers:** Setup, communications, shared admission-support widgets and shared components have multiple staff consumers. The table assigns primary ownership by implementation surface, not by every role that can reach it; D owns Registrar-accessible work and F/G/H must exclude already-owned files while recording additional consumers. Existing directory placement does not establish authorization. Route/controller capability, resource scope, legacy disposition, exact state values and owning FR/BR/story/OpenSpec remain to be verified per family under 10.2. Domain interpretation is explicitly **unverified and blocked** where this evidence is absent. Do not mark 10.1/10.4 complete or proceed to a family migration on this directory-level inventory alone.

**Baseline/runtime recovery:** The default browser launcher failed, and a new Chrome process exited133; existing headless Chrome CDP on loopback34341 was reachable and used successfully. Ordinary synthetic Registrar login at isolated18192 rendered16accepted applications with independently pending mandatory documents. Four light/dark desktop/mobile baseline captures are retained under `system/storage/app/controls-pilot-evidence/`; screenshot writes use that directory because default `/tmp` writes hit EDQUOT. Runtime18361 login works but its account is correctly denied Admissions and its database has no attempts; it is not the populated pilot. Current `DocumentRequirementsPanel.svelte` already has dark backgrounds; the earlier source-survey claim is stale and must not trigger overwriting concurrent fixes.

**Verified pilot applicability correction:** Server authority, not legacy UI guesses, controls the menu. `DismissAdmissionAttemptEvaluator.php:12` permits pending only; needs-correction can be accepted but cannot be dismissed. `AdmissionActionController.php:210–228` freshly requires application-correct for Reopen, in addition to its accept-gated route; the list already receives both capability booleans from `AdmissionReviewController.php:95–99`. Pilot presentation therefore requires pending+dismiss for Dismiss and accept+correct+dismissed/archived for Reopen. Existing commands, grants, versions and reasons remain unchanged; restricted-capability regressions must cover these boundaries. Print-template mounting is not print authority: existing print controller reauthorization remains intact.


## 9. Founder-approved Registrar expansion trace — 2026-10-24

The founder confirmed the live pilot effect, accepted neutral substantial buttons rather than coloring every action, and requested expansion especially to enrollment-eligibility. This satisfies the presentation review gate12.6. It does not change any domain authority, authorize account/grant repairs or close the exhaustive workflow gates.

| Concrete family / route | Legacy and owning trace | Presentation disposition and preserved boundaries |
|---|---|---|
| `Registrar/EnrollmentEligibility.svelte`, `/registrar/enrollment-eligibility` and `/{attempt}`; `ApplicantActionsMenu` | Legacy Applications Index/Show and ApplicationController list/detail intent; no equivalent legacy itemized clearance ledger. Existing AC-S02 / FR-003/004 / BR-026, confirmation-only founder amendment2026-10-19; actual states in `Consultation/Queries/EnrollmentEligibilityQuery::determineClearanceStatus` | PRESERVE list/cards/detail and counter vocabulary; rewrite links to single native roots and one compact target-named authorized-destination menu. Confirmed→success; ready→info (not confirmed); pending prerequisites/reopened→warning. Application status, selection/acknowledgement, document inspection and clearance stay separate. Unknown selection states/history neutral. Existing capabilities, frozen/ready predicates, version/idempotency/receipt/audit and required-reason dialog remain unchanged. |
| `Admission/Create`, `Edit`, `Show`, `DocumentRequirementsPanel`; `/admissions/create`, `/{attempt}`, `/{attempt}/edit`, existing checklist endpoints | Verified legacy `Admin/Applications/Create.svelte`/`Edit.svelte`, `Applications/Show.svelte`, ApplicationController; AC-S02 bounded checklist/request extension / REQ-VS-004 | PRESERVE forms/detail composition and safe/private instruction split. Verified→success, deficient→warning, missing→danger, not checked→neutral; current correction request→info, stale→warning, not yet requested→neutral. Neutral navigation/secondary actions, green primary commands,44px targets. No inspection/request/freeze/retry/state changes. |
| `Setup/Requirements/Index`, existing RequirementForm/Create/Edit; `/setup/requirements` | No matching manageable legacy per-item catalog; legacy Applications Success lists static requirements. AC-S02-Catalog and existing requirement-verification contract | PRESERVE dedicated list→Create/Edit; Active→info, Inactive→neutral, metadata unchanged. Comfortable named row menus and single-root links; expected-version toggle and busy predicate unchanged. Forms already conforming are intentionally preserved. |
| `Setup/Cycles.svelte`, existing Cycles Create/Edit; `/setup/cycles` | Legacy Admin/AcademicYears Index/Create/Edit and AcademicYearController; setup-foundation-lifecycle-authority, UC-SET-002; independent application-window-calendar contract | PRESERVE explicit normal list activation, Active→info/Inactive→neutral, separate editors and unchanged calendar/deadline dialogs. **Normal activation is currently direct and unversioned**, not the XIAM phrase/re-auth proposal ceremony. Do not invent such ceremony in this cut; only existing requirement-toggle/calendar version contracts are preserved. |
| `Setup/Index`, `/setup`; `Setup/ApplicationSuggestions`, `/setup/application-suggestions`; `Setup/IntakeFields`, `/setup/intake-fields` | Legacy shared Admin/Setup hub and D-087; current readiness projection, non-authoritative suggestion contract and dynamic-ingestion/field-policy contract | Shared F-owned consumers reached by Registrar are edited once: Ready/Attention/Critical readiness labels use success/warning/danger without altering checks/counts/percentages. Navigation-context badges, revision numbers, Required/Optional/Disabled choices remain metadata. Save/reload/upload/back/open controls become44px; no new configuration writes, inference or publication semantics. |
| `HeaderActions`, `ActionDropdown` | Existing GF-22 action/menu and portaled/unrolled contracts; source inspection found40px/rem-sized workflow triggers | PRESERVE snippet composition, default utility treatment, native non-GET submission and confirmations. Header trigger44px and viewport bounds; alternate wrapper gets opt-in comfortable outlined trigger/item sizing and wrapping. Disabled external destinations remain visibly unavailable and cannot navigate. |

**UI-REG-02:** Given an accepted applicant whose clearance is not confirmed, the Registrar can distinguish the admission badge from Ready/Prerequisites incomplete and can open Review or the exact current applicant's authorized destinations in table/cards. Escape preserves selection and returns focus; retargeting cannot reveal a late previous-applicant response. Given confirmed clearance, only existing reopen-capable actors see its reason flow; Cancel preserves confirmation and clears the draft reason. Light/dark,125% scale,200% text and narrow menus retain readable labels and valid hit areas without changing permissions or command payloads.

### 9.1 Remaining Registrar perimeter and explicit dispositions

| Family | Disposition / boundary |
|---|---|
| Programs / Departments / quota hub (`Setup/Programs`, `Departments`, `Programs/Hub`) | BLOCKED for this cut: D-087's Registrar management statement does not establish the actual `setup.programs.manage` route/controller capability; current default helper grants differ. Actual explicit grants remain authoritative. Program Index's inline/modal editor also differs from legacy Courses separate Create/Edit shape without an explicit presentation disposition here. Do not widen grants or casually recolor around the layout/authority gap. |
| Communications/Knowledge and `OfficeInquiryWorkspace` | BLOCKED on concurrent owning route/content/coordination cut reconciliation. Record lifecycle versus audience/tab/count distinctions; no cross-owner edit or accidental asset publication. |
| Notifications inbox/operations and delivery occurrences | PRESERVE in this D cut; separately owned F delivery/read/unread semantics and active push-preference work. No queued/provider-accepted/failed/uncertain reinterpretation or transport changes. |
| Guidance/academic admission support (`ApplicantAdmissionSupport`, decision-support studios) | NOT Registrar D: current controller denies Registrar consumption; advisory scores/model/benchmark metadata are not clearance status. Inventory prefix ownership is not authority. |
| Reports/imports/personnel/audit/document-template authoring | PRESERVE/defer to E/F and exact actor/resource grants. Counts/charts, processing lifecycle, employment/MFA/presence and protected artifact authoring are distinct. No blanket conversion of structural span candidates. |

The328-file structural census remains a discovery baseline, not proof that the entire Registrar/system is migrated. This cut completes the traced families above and records the remaining perimeter rather than silently deleting it. Global tasks10/13 remain open until every family is reconciled or the owner explicitly resolves its block.

### 9.2 Observed accessibility and verification boundaries

- The mobile HeaderActions popup had an expanded trigger but no native content ID or role in the compiled surface. The regression exercises the real trigger→content relationship, secondary action visibility, Escape and focus return. Both trigger and content now use the existing primitive's native-child composition; the popup receives a unique stable ID and named dialog semantics without changing action callbacks or upgrading dependencies.
- Source review restored the existing nonblank correction-reason disabled predicate and destructive Dismiss variant after the sizing migration. The complete-documents switch retains a contained track/thumb inside its44px hit area rather than shifting a centered thumb outside the button. Clearance revoke-dialog Cancel and Confirm retain their handlers/disabled/danger semantics and gain44px targets.
- The retained private Registrar Admin is correctly denied `/setup/cycles` by the existing `SETUP_CYCLES_MANAGE`/`SETUP_INSTITUTION_MANAGE` guard. Existing Institutional Admin Lead rendered the academic-year list and its44px menu in desktop/mobile light/dark. A role label or historical demo URL is not a grant; none was widened for demonstration.
- Compiled inspection also observed incumbent nested controls in Accessibility/preferences and Previous/Next pagination outside the migrated row/form controls. These remain known shared-primitives inventory debt, not approved accessibility exceptions or a claim of full WCAG conformance. The concurrent preference owner and remaining B/F reconciliation retain their boundaries.
- The detector's existing `DocumentRequirementsPanel` internal-note `border-l-2` finding is classified as preserved incumbent private-note presentation, not newly introduced status/card styling. It is outside the badge/action change; privacy and instruction separation are unchanged.
- Build/test concurrency caused four default5s test deadlines to expire; no timeout or assertion was relaxed. The isolated serial integrated run passed97tests/13files; final clearance-only reruns passed11tests and the final production build passed.
- At320px/200% root text, real hit-testing showed the sticky filter bar intercepting a row action. Keep desktop stickiness only. The final card metadata grid uses available-width/text-relative tracks and the Review link wraps instead of overflowing; ordinary390px cards retain two metadata columns, enlarged narrow cards use one. Final pointer, text-cell bounds, End/last-item visibility and Escape/focus checks passed with the exact r5 package; these are root-font stress cases, not browser-zoom certification.



## 10. Mobile search and filter toolbar ergonomics — 2026-10-24

### 10.1 Identified codebase archetypes and layout defects
A structural inventory of management search and filter surfaces identified four mobile layout patterns:
1. **Archetype 1 (Shared FilterToolbar)**: `FilterToolbar.svelte` wrappers currently apply `basis-full` to the search input container, pushing `<details>` filter toggles to row 2 (`Registrar/EnrollmentEligibility.svelte`, `Assessment/Grading.svelte`, `ProgramHead/ProgramShow.svelte`, `Setup/Index.svelte`).
2. **Archetype 2 (Custom Full-Width Mobile Filter Button)**: Pages render an independent full-width `Filters (N) ▾` button below the search input, creating vertical clutter and pushing records down by 56px (`Admission/Index.svelte`, `Examination/Index.svelte`, `Examination/MonitoringIndex.svelte`, `Release/Index.svelte`, `Applicant/AccessHistory.svelte`).
3. **Archetype 3 (Search with Attached Submit Action)**: Pages render an input with a sibling or embedded "Search" button on row 1, followed by a separate full-width filter bar on row 2 (`Setup/Requirements/Index.svelte`, `Setup/Rooms/Index.svelte`, `Setup/SeatingArrangements/Index.svelte`, `Communications/Index.svelte`, `Communications/Policies/Index.svelte`).
4. **Archetype 4 (Unstacked Horizontal Select Rows)**: Surfaces place 3-4 select elements that wrap clumsily across lines on narrow screens without a mobile toggle (`Setup/Quotas.svelte`, `Consultation/Dashboard.svelte`, `Reports/Index.svelte`).

### 10.2 Ergonomic contract and visual rules
- **Single Row 1 Touchpoint**: Mobile viewports (< 768px) place the search input (`flex-1 min-w-0`) and the secondary filter toggle (`shrink-0 min-h-[44px] min-w-[44px]`) on Row 1 side-by-side.
- **Filter Identity & Count**: The launcher uses a distinct Filter icon (`Filter` from Lucide) and an active filter count badge or label (e.g. `[F N]`), never an ambiguous three-dot action ellipsis.
- **Non-Destructive Filter Drawer**: Toggling the filter button opens a secondary drawer directly beneath Row 1. Opening, closing, or selecting items inside the drawer preserves all active search text, debouncing timers, active chips, and URL query parameters without full-page reloads.
- **Narrow-Width / 200% Font Safety Net**: When viewport width is <= 320px or root font scale is increased such that remaining search input width would drop below 140px, the flex container wraps search to a full-width row and places filter controls cleanly below without clipped hit targets or sticky overlaps.
- **Desktop Preservation**: Viewports >= 768px retain their exact multi-tier inline select and sort hierarchy unchanged.

### 10.3 Implementation waves
- **Wave 1 (Registrar & Admissions)**: `FilterToolbar.svelte` (shared), `Registrar/EnrollmentEligibility.svelte`, `Admission/Index.svelte`, `Setup/Requirements/Index.svelte`.
- **Wave 2 (Exam Operations)**: `Examination/Index.svelte`, `Examination/MonitoringIndex.svelte`, `Assessment/Grading.svelte`, `Release/Index.svelte`.
- **Wave 3 (Catalogues & Setup)**: `Setup/Rooms/Index.svelte`, `Setup/SeatingArrangements/Index.svelte`, `Setup/Quotas.svelte`, `Setup/Index.svelte`.
- **Wave 4 (Staff, Comms, Applicant)**: `Staff/Logs/Index.svelte`, `Communications/Index.svelte`, `Communications/Policies/Index.svelte`, `Applicant/AccessHistory.svelte`.

## 11. Proposed next slice: system-wide visual and responsive audit — 2026-10-25

**Execution authorized 2026-10-26.** Founder approved proceeding after the planning/live-state clarification (“we go then now”). The scope remains a full-system visual improvement audit, broad adoption of the approved larger subtle bottom-right circular card background where appropriate, complete responsive review of page/control/search/filter areas, and shared modular fixes. The previously deferred Registrar Applications toolbar collision is reopened. Authorization does not waive per-family trace, rendered evidence, protected-layout or selective-publication gates.

### 11.1 Scope and coverage ledger

Audit all currently routed UI surfaces, not just pages that import shared cards. Reconcile actual GET routes, controllers/Inertia rendering, navigation and reachable deep links against `system/resources/js/Pages`; classify page fragments, dead/unrouted components, redirect/JSON/download/print endpoints and existing off-app references explicitly. Source files and GET endpoints are not interchangeable page counts. A read-only public Compose route census on2026-10-25 returned335GET endpoints including non-page responses; the2026-10-24 control inventory scanned328Svelte files. Neither establishes current complete page acceptance.

For every distinct page/meaningfully different role composition, record: canonical route; source component; audience/actor/capability/resource scope; owning OpenSpec/legacy disposition; existing layout; card/control archetype; necessary private fixture/data state; light/dark viewport captures; keyboard/touch/reflow findings; severity; proposed shared fix or explicit exception; status and evidence paths. Record page→modal/drawer/tab/expanded-panel states as child rows. Denied, inaccessible, unavailable-fixture and specialized-device cases are blocked/unverified, never counted as passed.

Coverage includes public Home/programs/announcements/FAQs/policies/Apply/authentication; all applicant journey/detail/QR/inquiry/history/preferences surfaces; staff Home and each role-tailored cockpit; Applications/clearance; exam scheduling/monitoring/waitlists/direct assessment; scoring/OMR; Release Day scheduling/encounters/messages; academic program/department/quota/advising studios; institutional/catalogue/assessment/notification/AI setup; personnel/profile/onboarding/rollover; reports/imports/printing/document authoring; audit/presence/notifications/Xiam/guide overlays. Include enabled demo/research/UiKit/reader pages in the census with explicit route status rather than silently excluding them. Physical/printed artifacts are audited for integrity, not automatically restyled.

### 11.2 Visual audit and card eligibility

Preserve the approved institutional typography/palette, legacy list→Create/Edit journeys, actual domain vocabulary, information/action hierarchy and GF-21 scope. Inspect complete rendered pages for legibility, rhythm, density, alignment, text wrapping, redundant boxes/pills, empty/loading/error/conflict states, contrast, focus, theme coherence and the interaction between institutional backdrops and content. Deterministic detector findings, source risks and visually observed findings must be separately labeled. No invented global quality score or page-pass claim before the relevant checks run.

Classify every card-like surface:

| Disposition | Appropriate surfaces | Rule |
|---|---|---|
| Adopt shared background | Dashboard KPI/summary, navigation/module, existing standalone record/account/profile and appropriate report catalogue cards | Compose the existing CardCorner or opt into existing BentoCard/OperationalCard; caller selects a meaningful Lucide icon and existing tone. Keep large faint upright motif bottom-right, flush to host bounds, below foreground. |
| Preserve quiet / conditional | Long repeated record grids, dense analytics panels, long forms, modal content and nested sections | Inspect density, chart/label contrast and stacking first. Omit ornament when it competes; do not automatically decorate every box. |
| No decorative motif | Search/filter/action toolbars, dense table rows/cells, inner metadata wells, alerts/errors, buttons/inputs/status pills, QR/barcodes, camera/OMR/scan evidence, document canvases and actual print/PDF/template output | Keep task/evidence meaning and artifact geometry intact. UI chrome outside a canvas may be eligible independently. |
| Blocked pending authority | Layout/domain/owner conflicts or missing legacy disposition | Audit and record the gap; do not infer a redesign or permission grant. |

One shared module owns motif geometry/opacity/clipping/theme/print/forced-colors behavior. No new copied per-page circles/SVG positioning, no new card framework, no content-dependent role/status-to-icon guessing. Prefer a small optional `icon`/existing-tone interface over a growing list of page-specific flags. Existing custom semantic hosts may compose CardCorner without being replaced by a generic card wrapper. Keep decorative nodes immune to parent `space-y`/grid/flex spacing and prove foreground remains above background; audit isolation/overflow against popovers before wider adoption.

### 11.3 Responsive control contract

Audit controls by actual available workspace width, including sidebar, padding, app text scale, long labels and open panels; a viewport crossing `md` is not proof that inline filters fit. This supersedes §10.2's rigid “>=768px desktop unchanged” rule where it would preserve the reproduced collision; preserve behavior/hierarchy, not broken geometry.

- Search remains usable and labeled; filter launcher is identifiable, shows truthful active count, and does not collide with search/clear/sort/actions. Put minimum width on the flex item that participates in layout, not only its overflowing child.
- Use safe wrapping/container-aware layout: search plus compact Filters in constrained workspace; secondary controls may occupy their own row/panel; inline arrangement only when measured space fits. At extreme narrow/text-enlarged widths, search can take a full row. Do not fix overlap by shrinking text/hit targets, hiding controls, clipping overflow or adding page-wide horizontal scrolling.
- Reuse/refine `FilterToolbar`, `HeaderActions`, `PageHeaderBar`, `SortDropdown`, `ActiveFilterChips`, `SwitchableListView` and existing pagination/popover primitives. Keep domain-owned fields, filtering/query keys, server/client sorting semantics, suggestions, debounce/Enter behavior, selection, counts, navigation and mutations with their callers. Opening/closing responsive UI must not reset draft or applied state.
- Avoid a universal schema-driven toolbar or route-aware mega-component. Use the smallest existing shared layout/interface plus caller slots; add a separate archetype only when real behavior differs. Preserve scanner/studio tools, chat composer and public site navigation as explicit specialized adapters rather than forcing list-search layout onto them.
- Validate overlay placement/portals, focus/keyboard/Escape return, active chips, clear/reset, sticky offsets/scroll ownership, safe-area and mobile-keyboard visibility, long localized labels and real44px touch targets. Tables may scroll within a named contained region; page chrome, actions and forms may not silently overflow.

### 11.4 Visual acceptance matrix

Every routable page/meaningful role composition receives direct browser inspection in both themes at **320,390,768,980,1024 and1440CSS px**. Include populated and empty states when applicable, long real/synthetic labels and expanded controls. Exercise sidebar visible/hidden, table/card views, filter drawer open/closed, suggestions, active chips, secondary action menu, pagination and page-specific modals/tabs. Mark non-applicable states explicitly.

For each shared archetype and each previously failing page, also test breakpoint edges767/768 and1023/1024, narrow split-screen/landscape, app125% scale,200% text/reflow and actual browser zoom where tooling supports it. Browser-zoom, root-font stress, viewport emulation and physical-device testing are distinct evidence; do not relabel one as another. Phone Desktop-site mode includes the exact980px layout/sidebar case plus a real-phone confirmation when available; no physical-device claim from headless emulation.

Acceptance requires screenshot review **and** geometry/hit/focus/behavior proof: no intersecting controls, no obscured primary action, usable search width or deliberate full-row fallback, no viewport overflow except approved contained tables/canvases, reachable44px touch controls, visible focus, retained search/filter/sort/selection and no new page exceptions/failed assets. Background rows additionally prove zero decorative margin, full inner-card coverage, correct bottom-right clipping, foreground stacking, preserved contrast and no QR/document contamination. Loading/error/conflict/disabled states may use guarded private fixtures; never manufacture public workflow records or decisions to obtain screenshots.

### 11.5 Sequence, dependencies and release gates

1. **Coverage and audit baseline:** complete route/page/role/state ledger; refresh existing control inventory; capture both visual/design and measurable responsive findings; classify severity P0blocking/P1major/P2minor/P3polish and card eligibility. No style migration hidden inside the audit.
2. **First connected pilot — Registrar:** use the already reproduced Applications980px search/status/year-filter overlap as the failing signal. Repair the smallest shared layout seam, preserve its real filtering behavior, and verify Applications and Admission Clearance plus one structurally different current shared-toolbar caller before locking the interface. Audit/card improvements remain separate from the collision fix in source commits.
3. **Shared card/control baseline:** lock composable shared interfaces from real pilot evidence; retain first-row geometry, full-card layering and state-preservation checks. Eliminate the duplicated convention at each migrated caller rather than adding a second parallel toolbar/card implementation.
4. **Rollout waves:** Registrar/Admissions → exam/scoring/Release Day → institution/setup/academic governance → personnel/communications/reports/imports/audit → public/applicant → specialized studios/scanners/document/Xiam/research interfaces. An earlier shared change must pass downstream caller checks before migration proceeds; every family stays on the full ledger until accepted or explicitly blocked.
5. **Final complete-system acceptance:** reconcile every ledger row against the viewport/theme/state evidence, owner trace and defect disposition; rerun only affected contract/regression checks and representative shared-archetype browser scenarios after final integration. No whole-system “done” while a page is merely source-reviewed or an actor/fixture/device gate remains unverified.
6. **Controlled publication:** founder-reviewed bounded wave, granular reversible source commits, exact staged-build proof, additive assets and guarded prior-manifest rollback. Verify the actual public container's mount/manifest and preserve unrelated inactive/concurrent builds. No whole dirty-workspace release, migrations, public credentials/reset/reseed, grants, domain workflow changes or service restart just for visual QA.

The audit is full-system; the first implementation pilot is deliberately bounded. Page order is sequencing, not silent scope reduction. Ticket/task blocking edges follow census→audit→shared pilot→wave-specific adoption→exact staged proof→publication; genuine independent inventories can run concurrently, while one owner integrates shared-module changes.

### 11.6 Initial source discovery map — not visual acceptance

Two independent read-only inventory lanes inform the audit backlog; their source observations do not establish a rendered defect or authorize migration.

| Existing family / seam | Grounded sources | Next audit decision |
|---|---|---|
| Shared ornament/card hosts | `Components/kit/CardCorner.svelte`, `BentoCard.svelte`, `OperationalCard.svelte` | Retain one geometry/theme/layer owner; icon opt-in controls adoption. |
| Operational cards currently without icon opt-in | `Pages/Examination/Index.svelte`, `Examination/MonitoringIndex.svelte`, `Release/Index.svelte`, `Communications/Index.svelte`, `Communications/Policies/Index.svelte` | Review density/actions/expanded-detail/print states, then opt in where suitable; don't duplicate the wrapper. |
| Custom standalone record cards | `Pages/Admission/Index.svelte`, `Assessment/Grading.svelte`, `Registrar/EnrollmentEligibility.svelte` | Preserve existing semantic/table-card composition; compose only the outer background where eligible, never inner wells. |
| Generic and public/applicant cards | `Components/ui/card/card.svelte`; Public readers, Apply/authentication and Applicant journey/detail pages | Generic Card.Root has no motif. Classify each real purpose rather than globally injecting decoration into all of its unlike callers. |
| Existing dashboard/setup/report/profile opt-ins | Staff Home/Profile/Avatar/Personnel; Reports/Index; Setup/Index; Staff/Logs telemetry | Recheck full-card bounds, clipping, foreground, popovers and cross-theme density; don't assume earlier selected-page proof covers the whole system. |
| Specialized protected artifacts | OMR Capture/CameraSensor/Scanner, Release ResultSheet/PrintBatch, Applicant QR and document/template canvases | Preserve actual artifact/camera/QR geometry; inspect only eligible surrounding chrome independently. |

### 11.7 Initial control inventory and evidence gaps

| Control family | Grounded sources | Audit focus |
|---|---|---|
| Current shared-toolbar callers | `Assessment/Grading.svelte`, `Registrar/EnrollmentEligibility.svelte`, `ProgramHead/ProgramShow.svelte`, `Setup/Index.svelte`, `Components/scheduling/WaitlistPool.svelte` | Caller-owned state differs; test slot/content width, drawer state and actual retained queries rather than assuming parity from the shared import. |
| Known custom pilot and modernized custom rows | `Admission/Index.svelte`, `Examination/Index.svelte`, `Examination/MonitoringIndex.svelte`, `Release/Index.svelte`, `Setup/Requirements/Index.svelte` | Preserve suggestions/polling/selection and prove constrained workspace fit, including980px/sidebar. Earlier320/390/1440wave evidence is not980px acceptance. |
| Other custom catalogue/staff/communication rows | Setup Rooms/SeatingArrangements/Quotas/Notifications, Staff Logs/Personnel, Communications Index/Policies | Audit wrapping, sticky interception, suggestion overlays, active chips, explicit-submit versus debounce behavior and both desktop/mobile control copies. Do not assume these are the same behavior. |
| Scope/local-search/picker areas | Reports/Index, Consultation/Dashboard, Knowledge/Index, Setup/ReportTemplates/Index, Applicant AccessHistory/AdmissionSupport, Public FAQs/widgets/dialogs, applicant lookup/accommodation/roster pickers | Treat scope selectors, local FAQ search, inbox/pane search and remote applicant lookup as separate domain adapters sharing only proven presentation behavior. |
| Actions, chips, sort and table/card controls | HeaderActions, EntityRowActions, ActionDropdown, ActiveFilterChips, SortDropdown, SortableTableHead, SwitchableListView, ViewModeToggle | Measure rem-based control sizes at the actual14px root, small chip/remove/view buttons, default-versus-comfortable menu variants, scroll containment and keyboard/Escape/focus. Source class sizes are risks to verify, not new browser-confirmed failures. |
| Staff/applicant shells | StaffLayout's14rem sidebar visible at`md` and `md:pl-56`; ApplicantLayout's30%/detail split from`lg` | Available workspace changes at768/1024px independently of child toolbar breakpoints. Shell `overflow-x-hidden` can conceal clipped controls; `scrollWidth` equality alone is insufficient. |

Existing `tests/frontend/mobile-filter-toolbar.test.ts` uses JSDOM and cannot prove CSS geometry at980px; `tests/browser/document-requirements-redesign.spec.ts` exercises one catalogue, not the full matrix. Retain actual consumer-visible regression seams (overlap/hit/focus/state/selection behavior), not new class-name/wiring snapshots. The same risk-based distinction applies to archived screenshots: evidence transfers only to the exact surface/state/build it exercised.

### 11.8 Operational detail header trace — founder request 2026-10-29

**Status: investigation; implementation and browser acceptance pending.** The requested hierarchy is one or two direct actions with other applicable actions reachable through a three-dot control when available header space is constrained. It must respond to the workspace rather than a viewport breakpoint, preserve the title and support keyboard/touch. This is task 26.6's exam/Release Day wave; it does not close the whole-system audit.

| Target | Legacy, requirement, story and disposition | Scope and state |
|---|---|---|
| `Examination/Show.svelte`, `/exams/sessions/{session}` | `legacy_codebase/application/resources/js/Pages/Admin/TestScheduling/Show.svelte` and `app/Http/Controllers/Admin/ExamSessionController.php`; preserve detail/roster/edit journey; rewrite authority and transitions. FR-008–016, REQ-VS-005, E2-S06 and `exam-session-publication-authority` (see its proposal). | `ExamSessionController::show` checks the Test Administrator capability set and institution; current draft/published/in-progress/completed/cancelled conditions, publish-disabled reason, monitor/edit navigation, reservation, unpublish and cancel remain unchanged. Print slot template availability and published-state restriction remain authoritative. |
| `Consultation/ConsultationSessionShow.svelte`, `/consultation/sessions/{session}` | No legacy consultation scheduling equivalent; nearest evidence is the same legacy exam scheduling list/controller, as recorded in `consultation-lifecycle-and-navigation-cohesion/design.md` § Release Day scheduling controls. Preserve current list→detail/edit/roster shape. FR-020/021/024, E2-S13 and GF-22 provide Release Day context; the consultation lifecycle specification owns session/appointment terminology and roster handoff. | `ConsultationSessionController::show` checks institution/Guidance scope and plan or decide capabilities. Preserve `can_plan`, `can_decide`, draft/published/in-progress/completed/cancelled predicates, disabled publish reason, roster and applicant document slots, and contextual applicant actions. |
| `Assessment/GradingSession.svelte`, `/scoring/sessions/{session}` | Legacy `Grading/Session.svelte` and `GradingSessionController::show`; preserve session roster and score-entry journey, rewrite authority and finalized-state transitions. FR-017/041, GF-11 REQ-VS-008/009 and `assessment-composition-and-session-independence` tasks 22.1–22.4. | `GradingController::show` requires fresh `GUIDANCE_SCORING_MANUAL` within institution/Guidance and separately projects catalog authority. Preserve finalized/readiness/processing and disabled-reason predicates, current scanner/printing/setup destinations and applicant-context lookup. The existing `FinalizeGrading` action retains atomic readiness checks, audit and conflict behavior; overflow is local presentation only. |

Both pages retain their current server Actions, expected-version checks, reason dialogs, errors/conflicts, audit and after-commit behavior. Opening or closing an overflow is client-local and must not submit, retry, clear selection or alter domain state. Navigation remains native; cancellation and unpublish retain their reason dialogs. Roster print controls require published/in-progress/completed state, and their disabled explanation remains accessible. `PrintDocumentsSlot` owns a nested template selector and `DocumentPrintManagerModal`: moving it into an unmounted popup would destroy an active modal; any integration must keep its owner mounted and preserve multiple-template selection. `ApplicantActionsMenu` similarly owns fresh target-scoped destinations; avoid nesting or unmounting it on selection.

**Acceptance target:** Given a long session title and any existing action state, at constrained workspace widths the title is readable, at most two priority actions remain directly visible and every other applicable action is reachable without overlapping controls. Given a disabled publish/print, its reason remains available and it cannot execute. Given a multi-template print, selecting a template opens and retains the existing print modal after the menu closes. Given keyboard use, the three-dot trigger is named, 44px, opens a viewport-contained surface, Escape closes it and restores focus. Existing action destinations, confirmation cancellation, actor scope, state predicates and error/recovery remain unchanged. Verify real compiled pages in both themes at 320/390/768/980/1024/1440px, edge widths and enlarged text; include draft/published and restricted actors where isolated fixtures permit. Source inspection is not browser proof.

**Other candidates, not traced for implementation:** `Examination/Monitoring.svelte` includes a live timer/status and offline-dependent distribution; `Consultation/Dashboard.svelte` includes an independent settings disclosure. Preserve these until their own state/action traces and rendered checks exist. Existing `HeaderActions` has other Admissions, Scoring, Communications and Monitoring consumers, so shared API changes require their verification or an opt-in seam.

### 11.9 Exam Scheduling index header — founder-reported 2026-10-29

Legacy `Admin/TestScheduling/Index.svelte` and `Admin/ExamSessionController` → REWRITE authority while preserving the list/create/edit and scheduling journeys; FR-008–016, REQ-VS-005, E2-S06, GF-21/GF-22 and task 26.6. `Examination/Index.svelte` remains gated by the existing exam scheduling capability/institution context. Draft/published/empty/denied/error states, filters, selection, auto-distribution modal, waitlist count/destination, bulk creation, direct assessment and existing tour target remain unchanged. This is local presentation only: no transaction, idempotency, audit, notification, retry or server-side authorization changes.

Given constrained workspace and its sidebar, the Exam Scheduling title remains readable instead of losing width to a nonshrinking action group. Create session and a nonempty waitlist remain prominent; Bulk Create, Direct assessment, Auto-Distribute and the empty-count waitlist remain accessible in the existing three-dot pattern. Given keyboard or touch, the menu and actions are usable with existing focus/escape behavior; switching layout must not reset filter, selection, modal or tour state. Validate the actual rendered page at 320/390/768/980/1024/1440 widths, including both waitlist states and enlarged text, and preserve the actual live asset baseline and concurrent changes for any separately authorized publication.

### 11.10 Founder-approved operational header continuation — 2026-10-29

Apply the same readable title/right-aligned primary and left-aligned overflow hierarchy to Release Day, Application detail, Program Head workspace, Scoring dashboard/session, Room detail and Exam Monitoring. The approved Scoring dashboard promotes authorized Test Setup; scanning and import remain available under existing authorization. Final-only/no-paper session messaging uses the existing `is_final_only` projection, never the absence of an attachment as an OMR-applicability decision. Mixed dashboards must not claim all sessions are no-OMR. Preserve all existing destinations, confirmation/reason dialogs, scoped applicant menus, print-template selection, modal lifetimes, wait/empty/error/conflict/denied/offline states, and tour targets. No authorization, domain transition, versioning, transaction, idempotency, audit, queue, notification or data changes. Implement only page families whose legacy/source/FR/story/scope traces are complete; leave other families blocked rather than inventing authority.

| Page | Existing trace and bounded story |
|---|---|
| Application detail | Legacy `Pages/Applications/Show.svelte` and `ApplicationController`, PRESERVE detail and action intent, REWRITE unsafe authorization/transactions; FR-003/004, REQ-VS-004, E2-S03, INV-016 and `docs/legacy-reference/10-admission-attempt-detail-trace.md`. `ShowAdmissionAttemptQuery` and existing capability/resource checks remain authority; Accept and Accept & verify stay distinct, status remains visible, applicant destinations remain independently scoped. Given an authorized or denied actor and any attempt state, responsive presentation changes do not submit, remove an action, alter a reason, or bypass expected version/audit; tests target authorized action visibility, confirmation cancellation and print/access behavior. |
| Exam Monitoring session | Legacy `Pages/Proctor/SessionRoster.svelte` and `SessionRosterController`, PRESERVE conduct roster shape, REWRITE duty/network authority; FR-013/015/033, REQ-VS-006/007, REQ-MON-006/007 and `exam-monitoring-attendance-and-walkin-accommodation`. Existing Test Administrator/institution scope, online-only distribution and return context remain authoritative; countdown, LIVE/status and offline warning stay visible. Given online or offline conduct, disclosure exposes only existing applicable actions without changing countdown, attendance state, outbox, reconciliation or error recovery; verify keyboard/escape, target visibility and online-disabled distribution in isolated browser and existing conduct tests. |
| Release Day dashboard | Legacy `Pages/Release/Index.svelte`, `ReleaseController` and `ReleasePrintController` supply result list/print evidence, not a session-board equivalent; PRESERVE approved board/sidebar and REWRITE legacy release authority, E2-S13, FR-020/021/024, GF-22 and `release-day-session-monitoring-and-readiness` design §§4–5. `ConsultationDashboardController::index` requires DECIDE and active institution/cycle; PLAN gates session management and independently scoped projected URLs gate each settings link. Ready/denied, queues, printed/current-document readiness and lookup remain unchanged. Given ready or denied staff, only existing authorized actions appear; opening overflow does not submit, change queue or unmount lookup/print dialogs; verify print-template selection, settings destinations and focus in isolated browser. |
| Scoring dashboard/session | Legacy `Grading/Dashboard.svelte`, `Grading/Session.svelte` and Grading controllers preserve list/score-entry intent; REWRITE authority. FR-017/041, REQ-VS-008/009 and `assessment-composition-and-session-independence` final-only contract. Current `GradingController` projects capability-gated Test Setup/import and scanner URLs, and exact-session `is_final_only`. Given authorized mixed, raw or final-only scoring, setup remains available only under catalog authority and scanner only under its existing URL plus actual session applicability; no fabricated OMR, norm or paper evidence. Overflow is local-only, preserving scoring/finalization/version/audit/error semantics; verify final-only and normal session behavior and import modal. |
| Program Head workspace | No matching legacy Program Head workspace; legacy admin reports/program views are evidence only (`docs/legacy-reference/08-e2-connected-slice-trace.md` REQ-VS-025). PRESERVE current workspace and independent capabilities, REWRITE legacy scope. FR-036/038/053, E2-S25, REQ-REP-001/005, D-080/D-087, GF-21/22. `ProgramHeadController::show` enforces active-cycle and own-program authority; separately supplied links are governed by fresh benchmark/quota/public-profile capabilities. Given authorized or denied actors and a long program title, existing print and permitted destinations stay reachable with no cross-program data or invented grant; no transaction, retry or audit behavior changes. Verify scoped destination visibility and print selection in isolated browser. |
| Room detail | Legacy `Admin/Rooms/Index.svelte` and `Admin/RoomController` have list/edit/activate/deactivate but no detail equivalent; PRESERVE list/edit/activation journey and current greenfield detail, REWRITE authz and lifecycle. CAP-008, D-087, REQ-EXAM-001/002 and `setup-foundation-lifecycle-authority` room protection. `Setup/RoomController::show` requires scoped room setup; arrangement creation additionally requires feature availability and fresh Guidance scheduling capability. Given active/inactive or forbidden rooms, Edit stays visible only under current scope and overflow retains existing activation and arrangement predicates; future-session guard, audit, errors and recovery remain server-owned. No new write, retry or confirmation is invented. Verify applicable states and denied actors with existing room tests and isolated browser. |

### 11.11 Operational CTA sizing — founder-directed 2026-10-29

The Release Day Scheduling and Exam Monitoring primary, roster/station, print/policy and empty-state actions use the shared 44px-minimum CTA treatment. `Button` owns the size variant; `EntityRowActions` comfortable mode and the session calendar opt into the same sizing. Keep filters, sort/view toggles and overflow-menu entries compact; the CTA rule is page-scoped and must not enlarge unrelated controls. At widths below 640px, calendar action links remain full-width and readable below session metadata. Preserve destinations, capability checks, workflow state and confirmation behavior. Verify rendered CTA height and document width at 320px and 1440px; do not open the public Monitoring index solely for visual review when its GET can reconcile overdue sessions.
