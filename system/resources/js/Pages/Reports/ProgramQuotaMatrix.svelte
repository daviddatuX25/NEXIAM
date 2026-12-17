<script>
  import BentoCard from '@/Components/kit/BentoCard.svelte';
  import BarChart from '@/Components/kit/BarChart.svelte';
  import DoughnutChart from '@/Components/kit/DoughnutChart.svelte';
  import { Button } from '@/Components/ui/button';
  import {
    AlertTriangle,
    ArrowUpDown,
    BarChart3,
    CheckCircle2,
    Download,
    Printer,
    SlidersHorizontal,
    Table2,
    Target,
  } from 'lucide-svelte';

  let {
    academicScope = null,
    focusScopeLabel = 'All Colleges',
    selectedDept = $bindable('ALL'),
    selectedProgram = $bindable('ALL'),
    canFilterDept = false,
    canFilterProgram = false,
    deptOptions = [],
    deptFilteredPrograms = [],
    scopedPrograms = [],
    quotaTemplate = null,
    scopeSynced = false,
    onSelectDepartment = () => {},
    onApplyScopeToPage = null,
    onExportCsv = () => {},
    onPrintQuota = () => {},
  } = $props();

  let viewMode = $state('table'); // 'table' | 'chart'
  let scaleBasis = $state('percent'); // 'percent' | 'seats'
  let statusFilter = $state('all'); // 'all' | 'over_quota' | 'at_max' | 'oversubscribed' | 'open'
  let sortBy = $state('pressure'); // 'pressure' | 'fill' | 'open_slots' | 'code'
  let shareLens = $state('placed'); // 'placed' | 'first' | 'overflow'

  const scopeMetrics = $derived.by(() => {
    let totalQuota = 0;
    let totalPlaced = 0;
    let totalFirstChoice = 0;
    let totalSecondChoice = 0;
    let totalOpenSlots = 0;
    let totalOverQuota = 0;
    let totalDemandOverflow = 0;
    let overQuotaCount = 0;
    let atMaxCount = 0;
    let oversubscribedCount = 0;
    let openProgramsCount = 0;

    for (const p of scopedPrograms) {
      const quota = p.planned_quota ?? 0;
      const placed = p.course_placed ?? 0;
      const first = p.first_choice_demand ?? 0;
      const second = p.second_choice_demand ?? 0;
      const excess = p.quota_excess ?? Math.max(0, placed - quota);
      const open = p.open_slots ?? Math.max(0, quota - placed);

      totalQuota += quota;
      totalPlaced += placed;
      totalFirstChoice += first;
      totalSecondChoice += second;
      totalOpenSlots += open;
      totalOverQuota += excess;
      if (first > quota) {
        totalDemandOverflow += first - quota;
        oversubscribedCount++;
      }
      if (quota > 0 && placed > quota) {
        overQuotaCount++;
      } else if (quota > 0 && placed === quota) {
        atMaxCount++;
      } else {
        openProgramsCount++;
      }
    }

    return {
      totalQuota,
      totalPlaced,
      totalFirstChoice,
      totalSecondChoice,
      totalOpenSlots,
      totalOverQuota,
      totalDemandOverflow,
      overQuotaCount,
      atMaxCount,
      oversubscribedCount,
      openProgramsCount,
      fillPercent: totalQuota > 0 ? Math.round((totalPlaced / totalQuota) * 1000) / 10 : 0,
      demandPercent: totalQuota > 0 ? Math.round((totalFirstChoice / totalQuota) * 1000) / 10 : 0,
    };
  });

  const visiblePrograms = $derived.by(() => {
    const filtered = scopedPrograms.filter((p) => {
      const quota = p.planned_quota ?? 0;
      const placed = p.course_placed ?? 0;
      const first = p.first_choice_demand ?? 0;

      if (statusFilter === 'over_quota') return quota > 0 && placed > quota;
      if (statusFilter === 'at_max') return quota > 0 && placed === quota;
      if (statusFilter === 'oversubscribed') return first > quota;
      if (statusFilter === 'open') return placed < quota;
      return true;
    });

    return [...filtered].sort((a, b) => {
      if (sortBy === 'fill') {
        const diff = (b.utilization_percent ?? 0) - (a.utilization_percent ?? 0);
        return diff !== 0 ? diff : String(a.code).localeCompare(String(b.code));
      }
      if (sortBy === 'open_slots') {
        const diff = (b.open_slots ?? 0) - (a.open_slots ?? 0);
        return diff !== 0 ? diff : String(a.code).localeCompare(String(b.code));
      }
      if (sortBy === 'code') {
        return String(a.code).localeCompare(String(b.code));
      }
      const breachDiff = (b.quota_excess ?? 0) - (a.quota_excess ?? 0);
      if (breachDiff !== 0) return breachDiff;
      const pressureDiff = (b.demand_percent ?? 0) - (a.demand_percent ?? 0);
      if (pressureDiff !== 0) return pressureDiff;
      const utilDiff = (b.utilization_percent ?? 0) - (a.utilization_percent ?? 0);
      return utilDiff !== 0 ? utilDiff : String(a.code).localeCompare(String(b.code));
    });
  });

  function effectiveUseDepts() {
    return selectedDept === 'ALL' && selectedProgram === 'ALL' && deptOptions.length > 1;
  }

  const scopedShareRows = $derived.by(() => {
    const source = effectiveUseDepts() ? deptOptions : scopedPrograms;
    return source
      .map((item) => {
        const quota = item.planned_quota ?? 0;
        const first = item.first_choice_demand ?? 0;
        const placed = item.course_placed ?? 0;
        const value = shareLens === 'placed' ? placed : shareLens === 'first' ? first : Math.max(0, first - quota);
        return { code: item.code, label: item.code, name: item.name, value, color: item.color };
      })
      .sort((a, b) => b.value - a.value);
  });

  const chartItems = $derived.by(() => {
    const useDepts = effectiveUseDepts() && statusFilter === 'all';
    const items = useDepts ? deptOptions : visiblePrograms;
    return items.slice(0, 12);
  });

  const barChartLabels = $derived(chartItems.map((item) => item.code));
  const barChartDatasets = $derived.by(() => {
    if (scaleBasis === 'percent') {
      return [
        { label: 'Placed (% of Cap)', data: chartItems.map((item) => Number(item.utilization_percent ?? 0)), color: '#116847' },
        { label: '1st-Choice Demand (% of Cap)', data: chartItems.map((item) => Number(item.demand_percent ?? 0)), color: '#8d1b2e' },
      ];
    }
    return [
      { label: 'Approved Quota', data: chartItems.map((item) => Number(item.planned_quota ?? 0)), color: '#64748b' },
      { label: 'Placed Seats', data: chartItems.map((item) => Number(item.course_placed ?? 0)), color: '#116847' },
      { label: '1st-Choice Demand', data: chartItems.map((item) => Number(item.first_choice_demand ?? 0)), color: '#8d1b2e' },
    ];
  });

  function statusMeta(program) {
    const quota = program.planned_quota ?? 0;
    const placed = program.course_placed ?? 0;
    if (quota > 0 && placed > quota) {
      return {
        label: `Over +${placed - quota}`,
        barClass: 'bg-destructive',
        badgeClass: 'border-destructive/40 bg-destructive/10 text-destructive',
      };
    }
    if (quota > 0 && placed === quota) {
      return {
        label: 'At Max (100%)',
        barClass: 'bg-pine',
        badgeClass: 'border-pine-border bg-pine-soft text-pine',
      };
    }
    if (quota > 0 && placed / quota >= 0.85) {
      return {
        label: `Near Cap (${program.utilization_percent ?? 0}%)`,
        barClass: 'bg-amber-500',
        badgeClass: 'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300',
      };
    }
    return {
      label: `Open · ${(program.open_slots ?? Math.max(0, quota - placed)).toLocaleString()} left`,
      barClass: 'bg-pine',
      badgeClass: 'border-border bg-muted text-muted-foreground',
    };
  }
</script>

<section class="space-y-4" data-testid="program-quota-placement-matrix" data-tour="program-quota-placement-matrix" data-tour-spotlight>
  <BentoCard accent="primary" icon={Target} class="space-y-4 p-4 sm:p-5">
    <!-- Header + Export / Print -->
    <div class="flex flex-col gap-3 border-b border-border/70 pb-4 lg:flex-row lg:items-center lg:justify-between">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="font-display text-base font-bold tracking-tight text-foreground sm:text-lg">
            Program Quota &amp; Capacity Scorecard
          </h2>
          <span class="rounded-md border border-border px-2 py-0.5 font-mono text-xs font-semibold text-foreground">
            {visiblePrograms.length} of {scopedPrograms.length}
          </span>
          {#if !scopeSynced && onApplyScopeToPage && (selectedDept !== 'ALL' || selectedProgram !== 'ALL')}
            <button
              type="button"
              onclick={() => onApplyScopeToPage(selectedDept, selectedProgram)}
              class="inline-flex items-center gap-1 rounded-full border border-crimson-border bg-crimson-soft px-2.5 py-0.5 font-mono text-xs font-bold text-crimson transition-colors hover:bg-crimson hover:text-crimson-foreground"
            >
              <SlidersHorizontal class="size-3" />
              Apply {focusScopeLabel} to page
            </button>
          {/if}
        </div>
        <p class="mt-0.5 text-xs text-muted-foreground">
          Seat commitments and 1st-choice demand compared against each program's approved cap.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <Button type="button" variant="outline" size="sm" onclick={() => onExportCsv('course-quota-qualifiers', 'csv')}>
          <Download class="size-3.5" /> Scoped CSV
        </Button>
        {#if quotaTemplate}
          <Button type="button" variant="default" size="sm" onclick={() => onPrintQuota(quotaTemplate)}>
            <Printer class="size-3.5" /> Print Roster
          </Button>
        {/if}
      </div>
    </div>

    <!-- Clean 4-Metric Macro Strip -->
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
      <div class="rounded-xl border border-border/70 bg-muted/20 p-3">
        <div class="font-mono text-xs uppercase text-muted-foreground">Approved Quota</div>
        <div class="mt-0.5 font-mono text-xl font-extrabold tabular-nums text-foreground">{scopeMetrics.totalQuota.toLocaleString()}</div>
      </div>
      <div class="rounded-xl border border-pine-border/60 bg-pine-soft/35 p-3">
        <div class="font-mono text-xs uppercase text-pine">Placed / Committed</div>
        <div class="mt-0.5 font-mono text-xl font-extrabold tabular-nums text-pine">
          {scopeMetrics.totalPlaced.toLocaleString()}
          <span class="text-xs font-semibold">({scopeMetrics.fillPercent}%)</span>
        </div>
      </div>
      <div class="rounded-xl border border-crimson-border/60 bg-crimson-soft/35 p-3">
        <div class="font-mono text-xs uppercase text-crimson">1st-Choice Demand</div>
        <div class="mt-0.5 font-mono text-xl font-extrabold tabular-nums text-crimson">
          {scopeMetrics.totalFirstChoice.toLocaleString()}
          <span class="text-xs font-semibold">({scopeMetrics.demandPercent}%)</span>
        </div>
      </div>
      <div class="rounded-xl border border-border/70 bg-muted/20 p-3">
        <div class="font-mono text-xs uppercase text-muted-foreground">Remaining Seats</div>
        <div class="mt-0.5 font-mono text-xl font-extrabold tabular-nums text-foreground">
          {scopeMetrics.totalOpenSlots.toLocaleString()}
          {#if scopeMetrics.totalOverQuota > 0}
            <span class="text-xs font-bold text-destructive">(+{scopeMetrics.totalOverQuota} over)</span>
          {/if}
        </div>
      </div>
    </div>

    <!-- Filter & View Toolbar -->
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border/70 bg-muted/25 p-3">
      <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter by quota capacity state">
        <button
          type="button"
          onclick={() => (statusFilter = 'all')}
          class={`inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 font-mono text-xs font-semibold transition-colors ${statusFilter === 'all' ? 'border-foreground bg-foreground text-background' : 'border-border bg-card text-muted-foreground hover:text-foreground'}`}
        >
          <span>All</span>
          <span class="tabular-nums opacity-80">{scopedPrograms.length}</span>
        </button>

        <button
          type="button"
          onclick={() => (statusFilter = statusFilter === 'over_quota' ? 'all' : 'over_quota')}
          class={`inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 font-mono text-xs font-semibold transition-colors ${statusFilter === 'over_quota' ? 'border-destructive bg-destructive text-destructive-foreground' : 'border-border bg-card text-destructive hover:bg-destructive/10'}`}
        >
          <AlertTriangle class="size-3" />
          <span>Over Quota</span>
          <span class="tabular-nums opacity-80">{scopeMetrics.overQuotaCount}</span>
        </button>

        <button
          type="button"
          onclick={() => (statusFilter = statusFilter === 'at_max' ? 'all' : 'at_max')}
          class={`inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 font-mono text-xs font-semibold transition-colors ${statusFilter === 'at_max' ? 'border-pine bg-pine text-pine-foreground' : 'border-border bg-card text-pine hover:bg-pine-soft'}`}
        >
          <CheckCircle2 class="size-3" />
          <span>At Max (100%)</span>
          <span class="tabular-nums opacity-80">{scopeMetrics.atMaxCount}</span>
        </button>

        <button
          type="button"
          onclick={() => (statusFilter = statusFilter === 'oversubscribed' ? 'all' : 'oversubscribed')}
          class={`inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 font-mono text-xs font-semibold transition-colors ${statusFilter === 'oversubscribed' ? 'border-crimson bg-crimson text-crimson-foreground' : 'border-border bg-card text-crimson hover:bg-crimson-soft'}`}
        >
          <span>High Demand</span>
          <span class="tabular-nums opacity-80">{scopeMetrics.oversubscribedCount}</span>
        </button>

        <button
          type="button"
          onclick={() => (statusFilter = statusFilter === 'open' ? 'all' : 'open')}
          class={`inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 font-mono text-xs font-semibold transition-colors ${statusFilter === 'open' ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-card text-muted-foreground hover:text-foreground'}`}
        >
          <span>Open</span>
          <span class="tabular-nums opacity-80">{scopeMetrics.openProgramsCount}</span>
        </button>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <div class="flex items-center rounded-lg border border-border bg-card p-0.5" role="tablist" aria-label="Quota visualization mode">
          <button
            type="button"
            role="tab"
            aria-selected={viewMode === 'table'}
            onclick={() => (viewMode = 'table')}
            class={`inline-flex h-7 items-center gap-1.5 rounded-md px-2.5 font-mono text-xs font-semibold transition-colors ${viewMode === 'table' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'}`}
          >
            <Table2 class="size-3.5" />
            Scorecard Table
          </button>
          <button
            type="button"
            role="tab"
            aria-selected={viewMode === 'chart'}
            onclick={() => (viewMode = 'chart')}
            class={`inline-flex h-7 items-center gap-1.5 rounded-md px-2.5 font-mono text-xs font-semibold transition-colors ${viewMode === 'chart' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'}`}
          >
            <BarChart3 class="size-3.5" />
            Capacity Chart
          </button>
        </div>

        <div class="flex items-center gap-1.5">
          <ArrowUpDown class="size-3 text-muted-foreground" />
          <label for="quota-sort-select" class="sr-only">Sort programs</label>
          <select
            id="quota-sort-select"
            bind:value={sortBy}
            class="h-8 rounded-lg border border-border bg-card px-2 font-mono text-xs font-semibold text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
          >
            <option value="pressure">Sort: Highest Pressure</option>
            <option value="fill">Sort: Highest Fill %</option>
            <option value="open_slots">Sort: Most Open Slots</option>
            <option value="code">Sort: Program Code</option>
          </select>
        </div>
      </div>
    </div>

    {#if academicScope && (canFilterDept || canFilterProgram)}
      <div class="flex flex-wrap items-center gap-2 font-mono text-xs">
        {#if canFilterDept}
          <div class="flex flex-wrap items-center gap-1" aria-label="Filter by college">
            <span class="mr-1 font-bold uppercase text-muted-foreground">College:</span>
            <Button size="sm" variant={selectedDept === 'ALL' ? 'default' : 'outline'} onclick={() => onSelectDepartment('ALL')}>All</Button>
            {#each deptOptions as dept (dept.code)}
              <Button size="sm" variant={selectedDept === dept.code ? 'default' : 'outline'} onclick={() => onSelectDepartment(dept.code)}>
                {dept.code}
              </Button>
            {/each}
          </div>
        {/if}
        {#if canFilterProgram}
          <div class="flex flex-wrap items-center gap-1" aria-label="Filter by program">
            <span class="mr-1 font-bold uppercase text-muted-foreground">Program:</span>
            <Button size="sm" variant={selectedProgram === 'ALL' ? 'default' : 'outline'} onclick={() => (selectedProgram = 'ALL')}>All</Button>
            {#each deptFilteredPrograms as program (program.code)}
              <Button size="sm" variant={selectedProgram === program.code ? 'default' : 'outline'} onclick={() => (selectedProgram = program.code)}>
                {program.code}
              </Button>
            {/each}
          </div>
        {/if}
      </div>
    {/if}

    {#if viewMode === 'table'}
      <div class="overflow-x-auto rounded-xl border border-border bg-card">
        <table class="w-full text-left text-xs">
          <thead class="border-b border-border bg-muted/40 font-mono uppercase tracking-wider text-muted-foreground">
            <tr>
              <th class="px-3 py-2.5">Program</th>
              <th class="px-3 py-2.5">College</th>
              <th class="px-3 py-2.5 text-right">Quota</th>
              <th class="px-3 py-2.5 text-right">Placed</th>
              <th class="min-w-36 px-3 py-2.5">Fill Progress</th>
              <th class="px-3 py-2.5 text-right">Open / Over</th>
              <th class="px-3 py-2.5 text-right">1st-Ch</th>
              <th class="px-3 py-2.5 text-right">2nd-Ch</th>
              <th class="px-3 py-2.5">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border/60 font-mono">
            {#each visiblePrograms as p (p.code)}
              {@const meta = statusMeta(p)}
              {@const quota = p.planned_quota ?? 0}
              {@const placed = p.course_placed ?? 0}
              {@const overCap = placed - quota}
              {@const fillWidth = Math.min(100, Math.max(0, Number(p.utilization_percent ?? 0)))}
              {@const demandOverflow = p.demand_overflow ?? ((p.first_choice_demand ?? 0) - quota)}
              <tr class="hover:bg-muted/25">
                <td class="px-3 py-2.5">
                  <div class="font-bold text-foreground">{p.code}</div>
                  <div class="max-w-52 truncate font-sans text-xs text-muted-foreground">{p.name}</div>
                </td>
                <td class="px-3 py-2.5 text-muted-foreground">{p.department_code}</td>
                <td class="px-3 py-2.5 text-right tabular-nums">{quota.toLocaleString()}</td>
                <td class="px-3 py-2.5 text-right font-bold tabular-nums text-pine">{placed.toLocaleString()}</td>
                <td class="px-3 py-2.5">
                  <div class="flex items-center gap-2">
                    <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-muted">
                      <div class={`h-full rounded-full ${meta.barClass}`} style={`width: ${fillWidth}%`}></div>
                    </div>
                    <span class="w-11 text-right font-semibold tabular-nums">{p.utilization_percent ?? 0}%</span>
                  </div>
                </td>
                <td class={`px-3 py-2.5 text-right font-bold tabular-nums ${overCap > 0 ? 'text-destructive' : 'text-foreground'}`}>
                  {overCap > 0 ? `+${overCap} over` : `${(p.open_slots ?? Math.max(0, quota - placed)).toLocaleString()} open`}
                </td>
                <td class="px-3 py-2.5 text-right font-semibold tabular-nums text-crimson">
                  {(p.first_choice_demand ?? 0).toLocaleString()}
                  {#if demandOverflow > 0}
                    <span class="block text-xs font-normal text-crimson/80">+{demandOverflow} ({p.demand_percent}%)</span>
                  {/if}
                </td>
                <td class="px-3 py-2.5 text-right tabular-nums text-muted-foreground">{(p.second_choice_demand ?? 0).toLocaleString()}</td>
                <td class="px-3 py-2.5">
                  <span class={`inline-block whitespace-nowrap rounded border px-2 py-0.5 text-xs font-semibold ${meta.badgeClass}`}>{meta.label}</span>
                </td>
              </tr>
            {:else}
              <tr>
                <td colspan="9" class="px-4 py-8 text-center font-sans text-muted-foreground">No programs match this filter.</td>
              </tr>
            {/each}
          </tbody>
          {#if visiblePrograms.length > 0}
            <tfoot class="border-t-2 border-border bg-muted/40 font-mono font-bold">
              <tr>
                <td class="px-3 py-2.5" colspan="2">Scope Totals ({visiblePrograms.length} programs)</td>
                <td class="px-3 py-2.5 text-right tabular-nums">{visiblePrograms.reduce((s, p) => s + (p.planned_quota ?? 0), 0).toLocaleString()}</td>
                <td class="px-3 py-2.5 text-right tabular-nums text-pine">{visiblePrograms.reduce((s, p) => s + (p.course_placed ?? 0), 0).toLocaleString()}</td>
                <td class="px-3 py-2.5 text-right tabular-nums">{scopeMetrics.fillPercent}%</td>
                <td class="px-3 py-2.5 text-right tabular-nums">{visiblePrograms.reduce((s, p) => s + (p.open_slots ?? 0), 0).toLocaleString()} open</td>
                <td class="px-3 py-2.5 text-right tabular-nums text-crimson">{visiblePrograms.reduce((s, p) => s + (p.first_choice_demand ?? 0), 0).toLocaleString()}</td>
                <td class="px-3 py-2.5 text-right tabular-nums">{visiblePrograms.reduce((s, p) => s + (p.second_choice_demand ?? 0), 0).toLocaleString()}</td>
                <td class="px-3 py-2.5 text-xs text-muted-foreground">{scopeMetrics.atMaxCount} Max &middot; {scopeMetrics.overQuotaCount} Over</td>
              </tr>
            </tfoot>
          {/if}
        </table>
      </div>
    {:else}
      <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="rounded-xl border border-border bg-card p-4 lg:col-span-8">
          <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 class="text-xs font-bold text-foreground">
                {effectiveUseDepts() && statusFilter === 'all' ? 'College' : 'Program'} Capacity vs. 1st-Choice Demand
              </h3>
              <p class="font-mono text-xs text-muted-foreground">
                {scaleBasis === 'percent' ? 'Compared against the 100% approved quota cap.' : 'Comparing approved quota seats, placed seats, and 1st-choice requests.'}
              </p>
            </div>
            <div class="inline-flex items-center rounded-md border border-border bg-muted/30 p-0.5 font-mono text-xs">
              <button
                type="button"
                onclick={() => (scaleBasis = 'percent')}
                class={`rounded px-2 py-0.5 font-semibold ${scaleBasis === 'percent' ? 'bg-pine text-pine-foreground' : 'text-muted-foreground hover:text-foreground'}`}
              >
                % of Cap
              </button>
              <button
                type="button"
                onclick={() => (scaleBasis = 'seats')}
                class={`rounded px-2 py-0.5 font-semibold ${scaleBasis === 'seats' ? 'bg-pine text-pine-foreground' : 'text-muted-foreground hover:text-foreground'}`}
              >
                Seats
              </button>
            </div>
          </div>
          <BarChart
            labels={barChartLabels}
            datasets={barChartDatasets}
            horizontal={true}
            height={Math.max(260, chartItems.length * 40 + 50)}
            unitSuffix={scaleBasis === 'percent' ? '%' : ''}
            referenceLine={scaleBasis === 'percent' ? { value: 100, label: '100% CAP', color: '#8d1b2e' } : null}
          />
        </div>

        <div class="space-y-3 rounded-xl border border-border bg-card p-4 lg:col-span-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 class="text-xs font-bold text-foreground">Distribution Share</h3>
              <p class="font-mono text-xs text-muted-foreground">{effectiveUseDepts() ? 'By college' : 'By program'}</p>
            </div>
            <div class="flex gap-1 font-mono text-xs">
              {#each [
                { key: 'placed', label: 'Placed' },
                { key: 'first', label: '1st-Ch' },
                { key: 'overflow', label: 'Overflow' },
              ] as opt (opt.key)}
                <button
                  type="button"
                  onclick={() => (shareLens = opt.key)}
                  class={`rounded border px-1.5 py-0.5 font-semibold ${shareLens === opt.key ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-muted/40 text-muted-foreground hover:text-foreground'}`}
                >
                  {opt.label}
                </button>
              {/each}
            </div>
          </div>
          <DoughnutChart
            data={scopedShareRows.slice(0, 8)}
            height={210}
            emptyLabel={shareLens === 'overflow' ? 'No overflow in this scope.' : 'No share data in this scope.'}
          />
        </div>
      </div>
    {/if}
  </BentoCard>
</section>
