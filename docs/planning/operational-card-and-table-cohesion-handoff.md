# Operational Card and Table Cohesion: Architecture & Implementation Handoff

**Status**: APPROVED ARCHITECTURAL SPECIFICATION & REVIEWER-VETTED ROADMAP  
**Date**: October 7, 2026  
**Context**: NEXIAM Greenfield Application (`system/`)  
**Authority**: Founder Decisions ➔ Greenfield Reference Contracts ➔ Active OpenSpec ➔ Architectural Review  

---

## 1. Intent and Scope

This handoff packages the full architectural design, multi-agent audit findings, and phased execution roadmap for unifying NEXIAM's operational surfaces, data tables, and card views:

1. **2-Tier Progressive Disclosure on Cards**: Replace overcrowded cards (10+ competing fields) with a clean 4-signal Glance Tier and an expandable Revealed Tier (`OperationalCard.svelte`).
2. **Human-Centric Session Naming**: Transform cryptic machine codes (`EXAM-2026-CYC1-S01`) into natural schedule and location anchors (`Tomorrow, 8:00 AM · Science Lab 1`), preserving raw codes as selectable secondary metadata.
3. **Cohort Lifecycle Continuity**: Carry the human composite label consistently across the 4 batch stages:
   $$\text{Scheduling} \longrightarrow \text{Monitoring} \longrightarrow \text{Scoring} \longrightarrow \text{Release}$$
   Explicitly decouple Consultation as individual 1-on-1 counselor appointments.
4. **Enterprise Table Architecture**: Enforce strict data table alignment laws (Text Left, Tabular Counts/Percentages Right, Actions Right). Consolidate cluttered multi-fraction tables (e.g. Release 9 cols ➔ 5 cols).
5. **Mobile Header Action Overflow**: Eliminate multi-row button cramping in page headers on small screens via a primary action + `[More actions ▾]` dropdown pattern (`HeaderActions.svelte`).
6. **Tactile 3D Note Policy Cards on Homepage**: Upgrade `PolicyBulletinCard.svelte` from a flat card with an awkward green dot into a tactile 3D physical memo with realistic pushpin, layered elevation shadows, and warm substrate.
7. **Responsive Privacy Policy Reader**: Modernize the cramped `<Dialog.Content>` modal in `Apply.svelte` into a mobile-friendly sheet viewer linked to the full policy route.

---

## 2. Precise Vocabulary and Invariants

| Concept | Meaning | Must Not Imply |
| :--- | :--- | :--- |
| **Glance Tier** | 3–4 essential signals visible on default card surface (Schedule, Location, Status, Core Metric). | All secondary details, proctor lists, or audit logs hidden forever. |
| **Revealed Tier** | On-demand details accordion toggled via `[Details ▾]` action. | Separate page navigation or modal popup takeover. |
| **Human Schedule Anchor** | Primary operational label: `"Tomorrow, 8:00 AM · Science Lab 1"`. | Replacing database primary keys or breaking search by raw code `EXAM-2026-CYC1-S01`. |
| **Batch Cohort** | Group examinee room session (30–50 candidates taking exam in a room). | Individual applicant consultation appointment. |
| **Tabular Numbers** | Numbers formatted right-aligned with `tabular-nums font-mono`. | Centering numbers across arbitrary column widths. |

---

## 3. Full-Spanning Audit Inventory

An exhaustive code scan of all 43 page files and 6 component files with table markup identified the following categorized defects:

### 3.1 Table-Only Pages (Missing Card View via `SwitchableListView`)
The following operational and setup pages currently lack an alternative card presentation, forcing horizontal scrolling on mobile and tablet screens:
1. `Release/Index.svelte`: 9-column session table with no cards snippet.
2. `Release/PrintBatch.svelte`: Selectable applicant print queue table.
3. `Setup/Rooms/Index.svelte`: Campus room capacity and air-conditioning inventory.
4. `Setup/Aptitude.svelte`: Aptitude area definitions.
5. `Setup/Grades.svelte`: High school grade fields catalog.
6. `Setup/Programs.svelte`: Degree program definitions.
7. `Setup/Departments.svelte`: Academic units catalog.
8. `Setup/Privacy.svelte`: Data privacy statements catalog.
9. `Setup/Notifications.svelte`: Notification dispatch log (900px minimum width).

### 3.2 Off-Theme & Non-Glass Tables
1. **Bare Uncontained Tables**: `Setup/Aptitude.svelte`, `Setup/Grades.svelte`, `Setup/Privacy.svelte`, and `Setup/Programs.svelte` render `<Table.Root>` directly onto the bare page canvas without a bounding container.
   - *Fix*: Wrap all in `rounded-xl border border-border/80 bg-card/60 backdrop-blur-md shadow-xs`.
2. **Hardcoded Dark/Slate Palette**:
   - `Foundation/Glossary.svelte`: Uses `bg-slate-950/80 border-slate-800 text-slate-400`.
   - `Foundation/ResearchFacilitatorGuide.svelte`: Uses `bg-slate-900 text-slate-300`.
   - *Fix*: Retarget to semantic theme tokens (`bg-card/60`, `border-border`, `text-muted-foreground`).

### 3.3 Column Alignment Violations
- In `Release/Index.svelte`: `Examinees`, `Prepared`, `Printed`, and `Delivered` columns are explicitly styled with `text-center`.
  - *Fix*: Enforce `text-right font-mono tabular-nums`.

### 3.4 Mobile Action Button Cramping
- `PageHeaderBar.svelte` uses an unconstrained flex-wrap row for actions.
- Pages passing 2–4 buttons (`Examination/Index.svelte`, `Setup/Programs.svelte`, `Admission/Index.svelte`) wrap into 2–3 cluttered rows on 390px mobile viewports, consuming up to 120px of vertical height.
- At 125% zoom scale (~320px usable width), `Setup/Programs.svelte` buttons clip completely off-screen.

---

## 4. Critical Production Bugs Discovered & Addressed

The reviewer agent uncovered four distinct functional bugs during the audit that must be resolved alongside this layout overhaul:

1. **Non-Secure LAN Print Crash (`MarkPrintedDialog.svelte:38`)**:
   - Direct call to `crypto.randomUUID()` throws an exception on HTTP LAN proctor origins.
   - *Fix*: Replace with `@/lib/utils` `newIdempotencyKey()`.
2. **Print Batch Selection Count Mismatch (`Release/PrintBatch.svelte:210`)**:
   - Selecting all prepared documents displays `"Print (1)"` (unprinted only) but queues all 10 documents, printing duplicates.
   - *Fix*: Harmonize the selection count, preview, and print dispatch to strictly target unprinted documents.
3. **Unreadable Decline Button Contrast (`ProgramHead/ProgramShow.svelte:595`)**:
   - Destructive button variant with pale translucent background forces white text, creating unreadable contrast.
   - *Fix*: Apply high-contrast foreground text to the destructive state.
4. **Header Action Clipping on Zoom (`Setup/Programs.svelte:47`)**:
   - Non-wrapping flex row clips off-screen on narrow viewports.

---

## 5. Component and API Contracts

### 5.1 Date Utilities (`system/resources/js/lib/date-utils.js`)

```javascript
/**
 * Formats a calendar-day anchor ("Today", "Tomorrow", "Yesterday", "Fri, Oct 10").
 * @param {string|Date|null|undefined} value
 * @returns {string}
 */
export function formatHumanDate(value) {
  const d = parseDate(value);
  if (!d) return '—';

  const today = new Date();
  today.setHours(0, 0, 0, 0);
  const target = new Date(d);
  target.setHours(0, 0, 0, 0);

  const diffDays = Math.round((target.getTime() - today.getTime()) / 86400000);
  if (diffDays === 0) return 'Today';
  if (diffDays === 1) return 'Tomorrow';
  if (diffDays === -1) return 'Yesterday';
  if (diffDays > 1 && diffDays <= 6) {
    return target.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
  }
  return formatDate(value, 'short');
}

/**
 * Composite human session schedule label:
 * e.g., "Tomorrow, 8:00 AM" or "Oct 12, 1:30 PM – 3:30 PM"
 * @param {string|null|undefined} date
 * @param {string|null|undefined} start
 * @param {string|null|undefined} end
 * @param {boolean} [includeEnd=false]
 * @returns {string}
 */
export function formatHumanSchedule(date, start, end, includeEnd = false) {
  const day = formatHumanDate(date);
  const time = includeEnd ? formatTimeRange(start, end) : formatTime(start);
  if (day === '—' && !time) return '—';
  if (!time) return day;
  return `${day}, ${time}`;
}
```

### 5.2 Universal Progressive Disclosure Card (`Components/kit/OperationalCard.svelte`)

```svelte
<script>
  let {
    id = '',
    title = '',
    subtitle = '',
    status = null,
    selection = null,
    summary = null,
    details = null,
    actions = null,
    expanded = $bindable(false),
  } = $props();

  const detailsId = `card-details-${id}`;
</script>

<li
  class="group flex flex-col justify-between rounded-xl border border-border/80 bg-card p-4 shadow-xs transition-all hover:border-primary/40 hover:shadow-sm"
>
  <!-- GLANCE TIER -->
  <div class="space-y-2.5">
    <div class="flex items-start justify-between gap-3">
      <div class="flex min-w-0 items-start gap-2.5">
        {#if selection}
          <div class="pt-0.5">{@render selection()}</div>
        {/if}
        <div class="min-w-0">
          <h3 class="truncate text-sm font-bold text-foreground">{title}</h3>
          {#if subtitle}
            <p class="truncate text-xs text-muted-foreground">{subtitle}</p>
          {/if}
        </div>
      </div>
      {#if status}
        <div class="shrink-0">{@render status()}</div>
      {/if}
    </div>

    {#if summary}
      <div class="text-xs text-muted-foreground">
        {@render summary()}
      </div>
    {/if}
  </div>

  <!-- REVEALED TIER -->
  {#if expanded && details}
    <div
      id={detailsId}
      class="mt-3 space-y-2.5 border-t border-border/60 pt-3 text-xs animate-in fade-in-50 duration-150"
    >
      {@render details()}
    </div>
  {/if}

  <!-- ACTIONS & DETAILS TOGGLE -->
  <div class="mt-3 flex items-center justify-between gap-2 border-t border-border/50 pt-2.5">
    <div class="flex-1">
      {#if actions}
        {@render actions()}
      {/if}
    </div>
    {#if details}
      <button
        type="button"
        class="inline-flex min-h-[36px] items-center gap-1 rounded-md px-2.5 text-xs font-semibold text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
        aria-expanded={expanded}
        aria-controls={detailsId}
        onclick={() => (expanded = !expanded)}
      >
        <span>{expanded ? 'Less' : 'Details'}</span>
        <span class="text-[10px] transition-transform {expanded ? 'rotate-180' : ''}">▼</span>
      </button>
    {/if}
  </div>
</li>
```

### 5.3 Mobile Action Overflow (`Components/kit/HeaderActions.svelte`)

```svelte
<script>
  import * as Popover from '@/Components/ui/popover';
  import { Button } from '@/Components/ui/button';
  import { MoreVertical } from 'lucide-svelte';

  let {
    primaryAction,
    secondaryActions = null,
  } = $props();

  let open = $state(false);
</script>

<div class="flex items-center gap-2">
  <!-- Desktop: All inline -->
  <div class="hidden sm:flex sm:items-center sm:gap-2">
    {#if secondaryActions}
      {@render secondaryActions()}
    {/if}
    {#if primaryAction}
      {@render primaryAction()}
    {/if}
  </div>

  <!-- Mobile: Primary button + Dropdown for secondary -->
  <div class="flex w-full items-center justify-between gap-2 sm:hidden">
    {#if primaryAction}
      <div class="flex-1">{@render primaryAction()}</div>
    {/if}
    {#if secondaryActions}
      <Popover.Root bind:open>
        <Popover.Trigger>
          <Button variant="outline" size="icon" class="min-h-10 min-w-10" aria-label="More actions">
            <MoreVertical class="size-4" />
          </Button>
        </Popover.Trigger>
        <Popover.Content class="w-56 p-2 space-y-1" align="end">
          {@render secondaryActions()}
        </Popover.Content>
      </Popover.Root>
    {/if}
  </div>
</div>
```

### 5.4 Tactile 3D Policy Note Card (`Components/public/PolicyBulletinCard.svelte`)

```svelte
<script>
  let { policy } = $props();
</script>

<article
  class="group relative flex min-w-0 flex-col justify-between rounded-xl border border-amber-900/10 dark:border-border/80 bg-[#FDFBF7] dark:bg-card/90 p-5 pt-6 shadow-[0_8px_20px_-4px_rgba(0,0,0,0.08),0_3px_6px_-2px_rgba(0,0,0,0.04)] transition-all duration-200 hover:-translate-y-1 hover:rotate-[-0.5deg] hover:shadow-[0_14px_28px_-6px_rgba(0,0,0,0.12),0_6px_12px_-3px_rgba(0,0,0,0.06)]"
>
  <!-- 3D PUSHPIN WITH CAST SHADOW -->
  <div
    class="absolute -top-3 left-1/2 -translate-x-1/2 z-10 flex flex-col items-center pointer-events-none"
    aria-hidden="true"
  >
    <div class="size-4 rounded-full bg-gradient-to-br from-rose-400 via-rose-600 to-rose-900 ring-1 ring-white/60 shadow-[0_2px_4px_rgba(0,0,0,0.35)]"></div>
    <div class="w-1.5 h-1 bg-black/25 rounded-full blur-[1px] mt-0.5"></div>
  </div>

  <!-- NOTE BODY -->
  <div class="space-y-2">
    <div class="flex items-center justify-between gap-2 border-b border-amber-900/10 dark:border-border/50 pb-2 text-[11px] font-semibold text-muted-foreground uppercase tracking-wider">
      <span>{policy.publisher_label ?? 'Institutional Policy'}</span>
      <span class="font-mono text-[10px]">{policy.reference || 'Rev ' + policy.revision}</span>
    </div>
    <h3 class="text-base font-bold tracking-tight text-foreground line-clamp-2">
      {policy.title}
    </h3>
    <p class="text-xs text-muted-foreground leading-relaxed line-clamp-3">
      {policy.excerpt}
    </p>
  </div>

  <!-- NOTE FOOTER -->
  <div class="mt-4 border-t border-amber-900/10 dark:border-border/50 pt-3 flex items-center justify-between gap-2 text-xs">
    <span class="text-[11px] text-muted-foreground">
      {policy.published_at ? new Date(policy.published_at).toLocaleDateString() : ''}
    </span>
    <a
      href={policy.href}
      class="text-primary font-semibold text-xs hover:underline underline-offset-4 inline-flex items-center gap-1"
      aria-label={`Read ${policy.title}`}
    >
      Read policy →
    </a>
  </div>
</article>
```

### 5.5 Consolidated 5-Column Release Table (`Release/Index.svelte`)

| Col # | Header | Align | Content |
| :---: | :--- | :--- | :--- |
| **1** | **Session & Room** | Left | Title: `Tomorrow, 8:00 AM`<br>Subtext: `Science Lab 1 · Ref EXAM-26-S01` (copyable) |
| **2** | **Grading Status** | Left | `<Badge variant={status}>` (`Finalized` / `In Progress`) |
| **3** | **Candidates** | Right | `session.examinees_count` with `tabular-nums font-mono` |
| **4** | **Document Progress** | Right | Cleanly labeled counts: `Prep 32 · Print 28 · Deliv 18` |
| **5** | **Action** | Right | `<Link href="...">Batch Print</Link>` |

---

## 6. Phased Implementation Roadmap

```
Phase 1: Foundations & Shared Kit
├── 1.1 Add formatHumanDate & formatHumanSchedule to system/resources/js/lib/date-utils.js
├── 1.2 Create system/resources/js/Components/kit/OperationalCard.svelte
└── 1.3 Create system/resources/js/Components/kit/HeaderActions.svelte

Phase 2: Table Glass Surface & Alignment Unification
├── 2.1 Wrap bare tables (Aptitude, Grades, Programs, Privacy, Rooms) in glass containers
├── 2.2 Consolidate Release/Index.svelte (9 cols ➔ 5 cols, tabular numbers)
└── 2.3 Fix hardcoded slate colors in Glossary & ResearchFacilitatorGuide

Phase 3: Operational Pages Migration & Bug Fixes
├── 3.1 Adopt HeaderActions in Examination, Monitoring, Grading, and Release
├── 3.2 Pilot OperationalCard in Examination/Index.svelte cards snippet
├── 3.3 Add SwitchableListView + OperationalCard to Release/Index.svelte
└── 3.4 Apply fixes for LAN UUID, print batch selection, contrast, and program button clipping

Phase 4: Public Homepage 3D Note & Responsive Privacy Sheet
├── 4.1 Upgrade PolicyBulletinCard.svelte to 3D pushpin note card
└── 4.2 Upgrade Apply.svelte privacy policy modal to responsive bottom sheet
```

---

## 7. Verification & Testing Matrix

| Test Layer | Scenario | Expected Proof |
| :--- | :--- | :--- |
| **Unit Tests** | `date-utils.test.js` | Deterministic outputs for `Today`, `Tomorrow`, `Yesterday`, cross-week relative days, and time ranges. |
| **Component Rendering** | `OperationalCard.svelte` | Toggling `[Details ▾]` dynamically mounts and unmounts the revealed tier with correct `aria-expanded` attributes. |
| **Mobile Header Layout** | 390px viewport check | `HeaderActions` collapses secondary actions into popover menu with zero button wrapping. |
| **Table Alignment** | 1280px & 390px checks | Numbers and counts right-align with tabular figures; table fits without awkward horizontal scrolling. |
| **Live Smoke** | `https://nexiam.dxtechph.online/` | Homepage renders 3D pushpin cards; applicant portal renders desktop sidebar; scheduling cards show progressive disclosure. |

---

## 8. Developer Starting State & Credentials

- **Environment**: Docker Compose (`system/compose.yaml`).
- **Staff Seed Login**: `guidance.counselor@nexiam.test` / `password`.
- **Applicant Seed Access Key**: `PORT-DEFL` (Birthdate: `2003-09-25`).
- **Key URLs**:
  - Homepage: `/`
  - Exam Scheduling: `/exams/sessions`
  - Monitoring: `/exams/monitoring`
  - Scoring: `/grading`
  - Release: `/release`
  - Applicant Portal: `/applicant/portal`
  - Apply: `/apply`
