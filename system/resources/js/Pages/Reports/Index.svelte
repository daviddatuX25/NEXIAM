<script>
  import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
  import BentoCard from '@/Components/kit/BentoCard.svelte';
  import MaterialDocumentPreview from '@/Components/kit/MaterialDocumentPreview.svelte';
  import DoughnutChart from '@/Components/kit/DoughnutChart.svelte';
  import BarChart from '@/Components/kit/BarChart.svelte';
  import LineChart from '@/Components/kit/LineChart.svelte';
  import PrintDocumentsSlot from '@/Components/DocumentTemplate/PrintDocumentsSlot.svelte';
  import DocumentPrintManagerModal from '@/Components/DocumentTemplate/DocumentPrintManagerModal.svelte';
  import PrintQueueMonitorModal from '@/Components/DocumentTemplate/PrintQueueMonitorModal.svelte';
  import ProgramQuotaMatrix from '@/Pages/Reports/ProgramQuotaMatrix.svelte';
  import { getAllPrintJobs } from '@/lib/printQueue.js';
  import { onMount, onDestroy } from 'svelte';
  import { SvelteURLSearchParams } from 'svelte/reactivity';
  import { Button } from '@/Components/ui/button';
  import { Link, router } from '@inertiajs/svelte';
  import {
    Activity,
    Building2,
    CheckCircle2,
    Compass,
    Download,
    FileSpreadsheet,
    FileText,
    GraduationCap,
    Layers,
    MapPin,
    PieChart,
    Plus,
    Printer,
    School,
    Settings2,
    ShieldCheck,
    Target,
    TrendingUp,
    Users,
  } from 'lucide-svelte';
  import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
  import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
  import { resolvePageGuide } from '@/lib/walkthrough/page-guides';

  let { report } = $props();
  let guideOpen = $state(false);

  const breadcrumbs = [{ label: 'Reports & Analytics' }];

  let selectedCycleId = $state(report.selected_cycle_id ? String(report.selected_cycle_id) : '');
  let workspaceTab = $state(report?.analytics ? 'overview' : 'exports'); // 'overview' | 'quota' | 'demographics' | 'exports'
  let activeTab = $state(
    report.can_registrar
      ? 'registrar'
      : report.can_guidance
        ? 'guidance'
        : report.can_admin
          ? 'admin'
          : 'program',
  );
  let selectedDept = $state(report.selected_department_code ?? 'ALL');
  let selectedProgram = $state(report.selected_program_code ?? 'ALL');
  let timeGranularity = $state('daily');
  let printModalOpen = $state(false);
  let selectedPrintTemplate = $state(null);
  let selectedPrintTemplates = $state([]);
  let printQueueOpen = $state(false);
  let printQueueCount = $state(0);

  async function updateQueueCount() {
    try {
      const jobs = await getAllPrintJobs();
      printQueueCount = jobs.length;
    } catch {
      printQueueCount = 0;
    }
  }

  onMount(() => {
    updateQueueCount();
    if (typeof window !== 'undefined') {
      window.addEventListener('nexiam-print-queue-updated', updateQueueCount);
    }
  });

  onDestroy(() => {
    if (typeof window !== 'undefined') {
      window.removeEventListener('nexiam-print-queue-updated', updateQueueCount);
    }
  });

  function openPrintModal(template, templateList = null) {
    const candidates = Array.isArray(templateList) && templateList.length > 0
      ? templateList
      : template
        ? [template]
        : [];
    if (candidates.length === 0) return;
    selectedPrintTemplate = template ?? candidates[0];
    selectedPrintTemplates = candidates;
    printModalOpen = true;
  }

  const currentTabReports = $derived.by(() => {
    if (activeTab === 'registrar') return report.registrar_reports ?? [];
    if (activeTab === 'guidance') return report.guidance_reports ?? [];
    if (activeTab === 'admin') return report.admin_reports ?? [];
    if (activeTab === 'program') return report.program_reports ?? [];
    return [];
  });

  const analytics = $derived(report?.analytics ?? null);
  const directToExam = $derived(Boolean(report?.cycle_policy?.direct_to_exam_enabled));
  const academicScope = $derived(analytics?.academic_scope ?? null);
  const deptOptions = $derived(academicScope?.departments ?? []);
  const canFilterDept = $derived(Boolean(academicScope?.can_filter_department) && deptOptions.length > 1);
  const effectiveDept = $derived(!canFilterDept && deptOptions.length === 1 ? deptOptions[0].code : selectedDept);
  const deptFilteredPrograms = $derived.by(() => {
    const all = academicScope?.programs ?? [];
    if (effectiveDept === 'ALL') return all;
    return all.filter((program) => program.department_code === effectiveDept);
  });
  const canFilterProgram = $derived(Boolean(academicScope?.can_filter_program) && deptFilteredPrograms.length > 1);
  const effectiveProgram = $derived(!canFilterProgram && deptFilteredPrograms.length === 1 ? deptFilteredPrograms[0].code : selectedProgram);
  const scopedPrograms = $derived.by(() => {
    if (effectiveProgram === 'ALL') return deptFilteredPrograms;
    return deptFilteredPrograms.filter((program) => program.code === effectiveProgram);
  });

  const focusScopeLabel = $derived.by(() => {
    if (!canFilterDept && !canFilterProgram && deptFilteredPrograms.length === 1) {
      return `${deptFilteredPrograms[0].code} — ${deptFilteredPrograms[0].name}`;
    }
    if (!canFilterDept && deptOptions.length === 1) {
      return effectiveProgram === 'ALL'
        ? `${deptOptions[0].code} (${deptOptions[0].name})`
        : `${deptOptions[0].code} · ${effectiveProgram}`;
    }
    if (effectiveDept === 'ALL') {
      return effectiveProgram === 'ALL' ? 'All Colleges' : effectiveProgram;
    }
    return effectiveProgram === 'ALL' ? effectiveDept : `${effectiveDept} · ${effectiveProgram}`;
  });

  const serverScopeApplied = $derived(analytics?.scope_applied ?? null);
  const scopeSynced = $derived.by(() => {
    const appliedDept = serverScopeApplied?.department_code ?? 'ALL';
    const appliedProg = serverScopeApplied?.program_code ?? 'ALL';
    return (effectiveDept || 'ALL') === (appliedDept || 'ALL')
      && (effectiveProgram || 'ALL') === (appliedProg || 'ALL');
  });

  const activeSeries = $derived.by(() => {
    if (timeGranularity === 'cumulative') {
      return {
        labels: analytics?.time_series?.daily?.labels ?? [],
        values: analytics?.time_series?.daily?.cumulative ?? analytics?.time_series?.daily?.values ?? [],
      };
    }
    return analytics?.time_series?.[timeGranularity] ?? { labels: [], values: [] };
  });
  const stageFunnel = $derived(analytics?.stage_funnel ?? []);
  const executiveKpis = $derived(analytics?.executive_kpis ?? null);
  const quotaSummary = $derived(analytics?.quota_summary ?? null);
  const assessmentAnalytics = $derived(analytics?.assessment_analytics ?? null);
  const topPressurePrograms = $derived(analytics?.top_pressure_programs ?? scopedPrograms.slice(0, 5));
  const subtestChartLabels = $derived((assessmentAnalytics?.subtests ?? []).map((s) => s.subtest_code));
  const subtestChartDatasets = $derived([
    { label: 'Mean Score', data: (assessmentAnalytics?.subtests ?? []).map((s) => Number(s.mean_score ?? 0)), color: '#185b94' },
    { label: 'Pass Rate (%)', data: (assessmentAnalytics?.subtests ?? []).map((s) => Number(s.pass_rate_percent ?? 0)), color: '#116847' },
  ]);

  const pipelineRows = $derived(withSharePercent(report?.pipeline ?? []));
  const sexRows = $derived(withSharePercent(report?.demographics?.sex ?? []));
  const ageRows = $derived(withSharePercent(report?.demographics?.age ?? []));
  const strandRows = $derived(withSharePercent(report?.demographics?.strands ?? []));
  const applicantTypeRows = $derived(withSharePercent(report?.demographics?.applicant_types ?? []));
  const equityRows = $derived.by(() => {
    const total = Math.max(1, Number(executiveKpis?.total_applications ?? 0));
    return (report?.demographics?.equity ?? []).map((item) => ({
      ...item,
      percent: Math.round(((Number(item.value) || 0) / total) * 1000) / 10,
    }));
  });
  const topFeeders = $derived(report?.demographics?.top_feeders ?? []);
  const topLocations = $derived(report?.demographics?.top_locations ?? []);
  const customTemplates = $derived(report?.custom_templates ?? []);

  const quotaPrintTemplate = $derived.by(() => {
    const allCatalog = [
      ...(report?.registrar_reports ?? []),
      ...(report?.program_reports ?? []),
    ];
    return (
      allCatalog.find((item) => item.type === 'course-quota-qualifiers')?.active_template ??
      allCatalog.find((item) => item.type === 'college-program-quota-summary')?.active_template ??
      null
    );
  });

  function withSharePercent(items) {
    const list = Array.isArray(items) ? items : [];
    const total = list.reduce((sum, item) => sum + (Number(item?.value) || 0), 0);
    return list.map((item) => ({
      ...item,
      value: Number(item?.value) || 0,
      percent: total > 0 ? Math.round(((Number(item?.value) || 0) / total) * 1000) / 10 : 0,
    }));
  }

  function dominantLabel(rows) {
    const nonZero = (rows ?? []).filter((r) => r.value > 0);
    if (nonZero.length === 0) return null;
    return nonZero.reduce((best, cur) => (cur.value > best.value ? cur : best), nonZero[0]);
  }

  function selectDepartment(code) {
    selectedDept = code;
    selectedProgram = 'ALL';
  }

  function visitScopedAnalytics(nextCycleId = selectedCycleId, nextDept = effectiveDept, nextProgram = effectiveProgram) {
    const params = {};
    if (nextCycleId) params.cycle_id = nextCycleId;
    if (nextDept && nextDept !== 'ALL') params.department_code = nextDept;
    if (nextProgram && nextProgram !== 'ALL') params.program_code = nextProgram;
    router.get('/reports', params, { preserveState: true, preserveScroll: true });
  }

  function onCycleChange(event) {
    const value = event.target.value;
    selectedCycleId = value;
    visitScopedAnalytics(value, effectiveDept, effectiveProgram);
  }

  function downloadReport(type, format = 'csv') {
    const params = new SvelteURLSearchParams();
    if (selectedCycleId) params.set('cycle_id', selectedCycleId);
    if (effectiveProgram && effectiveProgram !== 'ALL') params.set('program_code', effectiveProgram);
    if (effectiveDept && effectiveDept !== 'ALL') params.set('department_code', effectiveDept);
    params.set('format', format);
    window.location.href = `/reports/export/${type}?${params.toString()}`;
  }

  function syncTourSection(dataTour) {
    if (dataTour === 'reports-distributions') workspaceTab = 'demographics';
    else if (dataTour === 'reports-exports-hub') workspaceTab = 'exports';
    else if (dataTour === 'program-quota-placement-matrix') workspaceTab = 'quota';
    else if (dataTour === 'analytics-velocity-and-funnel') workspaceTab = 'overview';
  }

  const reportsGuideContext = $derived({
    activeTab,
    hasAnalytics: Boolean(analytics),
    canFilterDept: Boolean(canFilterDept),
    canFilterProgram: Boolean(canFilterProgram),
    cycleCount: report?.cycles?.length ?? 0,
    printQueueCount,
  });
  const guideDefinition = $derived(
    resolvePageGuide('Reports/Index', '/reports', { report }, reportsGuideContext),
  );
</script>

<svelte:head>
  <title>Reports &amp; Official Exports &bull; NEXIAM</title>
</svelte:head>

<StaffLayout {breadcrumbs}>
  <div class="min-w-0 space-y-5 p-4 sm:p-5 lg:p-6" data-xiam-surface="page:Reports/Index">
    <!-- Global Scope & Cycle Header -->
    <div class="relative isolate overflow-hidden rounded-xl border border-border bg-anchor p-5 text-anchor-foreground shadow-sm sm:px-6" data-tour="reports-scope-header" data-tour-spotlight>
      <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
        <div class="space-y-1.5">
          <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="font-display text-2xl font-bold tracking-tight text-anchor-foreground sm:text-3xl">
              Reports &amp; Analytics Hub
            </h1>
            {#if guideDefinition}
              <TourTriggerGlyph
                tourKey={guideDefinition.id}
                revision={guideDefinition.revision}
                surface="anchor"
                label="Reports guide"
                location="beside the Reports & Analytics heading"
                onclick={() => (guideOpen = true)}
              />
            {/if}
            {#if academicScope}
              <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-2.5 py-0.5 font-mono text-xs font-semibold text-anchor-foreground">
                <span class="size-1.5 rounded-full bg-crimson"></span>
                <span>
                  {#if !canFilterDept}
                    {canFilterProgram ? `Department: ${focusScopeLabel}` : `Program: ${focusScopeLabel}`}
                  {:else}
                    Scope: {focusScopeLabel}
                  {/if}
                </span>
              </span>
            {/if}
          </div>
          <p class="max-w-2xl text-xs text-anchor-foreground/80 sm:text-sm">
            Pipeline intelligence, streamlined quota scorecards, cohort distributions, and official document exports.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
          <div class="flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-2.5 py-1">
            <label for="reports-cycle-select" class="font-mono text-xs font-bold uppercase text-anchor-foreground/80">Cycle</label>
            <select
              id="reports-cycle-select"
              value={selectedCycleId}
              onchange={onCycleChange}
              class="rounded-lg border border-white/15 bg-anchor px-2.5 py-1 font-mono text-xs font-semibold text-anchor-foreground focus:outline-none focus:ring-2 focus:ring-white/30"
            >
              {#each report.cycles as cycle (cycle.id)}
                <option value={String(cycle.id)}>
                  {cycle.name} {cycle.is_active ? '(Active)' : ''}
                </option>
              {/each}
            </select>
          </div>

          <button
            type="button"
            onclick={() => (printQueueOpen = true)}
            class="inline-flex h-8 items-center gap-1.5 rounded-xl border border-white/25 bg-white/10 px-3 text-xs font-semibold text-anchor-foreground transition-colors hover:bg-white/20"
          >
            <Layers class="size-3.5" />
            <span>Print Queue</span>
            {#if printQueueCount > 0}
              <span class="ml-0.5 flex size-4 items-center justify-center rounded-full bg-primary text-xs font-bold text-primary-foreground">
                {printQueueCount}
              </span>
            {/if}
          </button>

          {#if report.can_manage_templates}
            <Link href={report.template_hub_url ?? '/setup/report-templates'}>
              <Button size="sm">
                <Settings2 class="size-3.5" />
                <span>Template Hub</span>
              </Button>
            </Link>
          {/if}
        </div>
      </div>

      {#if analytics && (canFilterDept || canFilterProgram)}
        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-white/15 pt-3 font-mono text-xs">
          <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-anchor-foreground/75">Scope:</span>
            {#if canFilterDept}
              <select
                aria-label="Scope analytics by college"
                value={selectedDept}
                onchange={(e) => {
                  const next = e.currentTarget.value;
                  selectDepartment(next);
                  visitScopedAnalytics(selectedCycleId, next, 'ALL');
                }}
                class="h-7 rounded-lg border border-white/20 bg-anchor px-2.5 text-xs font-semibold text-anchor-foreground focus:outline-none focus:ring-2 focus:ring-white/30"
              >
                <option value="ALL">All Colleges ({deptOptions.length})</option>
                {#each deptOptions as dept (dept.code)}
                  <option value={dept.code}>{dept.code} — {dept.name}</option>
                {/each}
              </select>
            {/if}
            {#if canFilterProgram}
              <select
                aria-label="Scope analytics by program"
                value={selectedProgram}
                onchange={(e) => {
                  const next = e.currentTarget.value;
                  selectedProgram = next;
                  visitScopedAnalytics(selectedCycleId, effectiveDept, next);
                }}
                class="h-7 rounded-lg border border-white/20 bg-anchor px-2.5 text-xs font-semibold text-anchor-foreground focus:outline-none focus:ring-2 focus:ring-white/30"
              >
                <option value="ALL">All {effectiveDept !== 'ALL' ? `${effectiveDept} ` : ''}Programs ({deptFilteredPrograms.length})</option>
                {#each deptFilteredPrograms as program (program.code)}
                  <option value={program.code}>{program.code} — {program.name}</option>
                {/each}
              </select>
            {/if}
            {#if !scopeSynced}
              <button
                type="button"
                onclick={() => visitScopedAnalytics(selectedCycleId, effectiveDept, effectiveProgram)}
                class="rounded-md bg-crimson px-2.5 py-1 text-xs font-bold text-crimson-foreground shadow-xs hover:opacity-90"
              >
                Apply Scope &rarr;
              </button>
            {/if}
          </div>
          <span class="text-xs text-anchor-foreground/75">
            {serverScopeApplied?.program_code || serverScopeApplied?.department_code
              ? `Scoped: ${serverScopeApplied.department_code ?? 'All Colleges'}${serverScopeApplied.program_code ? ` · ${serverScopeApplied.program_code}` : ''}`
              : 'Institution-wide cycle baseline'}
          </span>
        </div>
      {/if}
    </div>

    {#if guideDefinition}
      <XiamNpcDialog
        tourKey={guideDefinition.id}
        pageKey="page:Reports/Index"
        context={reportsGuideContext}
        definition={guideDefinition}
        bind:open={guideOpen}
        onStepTarget={syncTourSection}
      />
    {/if}

    {#if analytics && executiveKpis}
      <!-- Executive KPI Strip -->
      <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Executive Admissions & Capacity Snapshot" data-tour="reports-executive-kpis" data-tour-spotlight>
        <BentoCard accent="success" icon={Users} class="space-y-2 p-4 sm:p-5">
          <div class="flex items-center justify-between gap-2">
            <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Applications</span>
            <span class="rounded-full border border-pine-border bg-pine-soft px-2 py-0.5 font-mono text-xs font-bold text-pine">
              {executiveKpis.verification_rate_percent}% Verified
            </span>
          </div>
          <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
            {(executiveKpis.total_applications ?? 0).toLocaleString()}
            {#if executiveKpis.previous_cycle_code}
              <span class="text-xs font-semibold text-muted-foreground">
                ({executiveKpis.yoy_delta >= 0 ? `+${executiveKpis.yoy_delta}` : executiveKpis.yoy_delta} vs {executiveKpis.previous_cycle_code})
              </span>
            {/if}
          </div>
          <div class="border-t border-border pt-2 font-mono text-xs text-muted-foreground">
            <strong class="text-pine">{executiveKpis.verified_applications}</strong> verified &bull;
            <strong class="text-foreground">{executiveKpis.pending_applications}</strong> {directToExam ? 'docs pending' : 'pending'} &bull;
            <strong class="text-amber-700 dark:text-amber-400">{executiveKpis.needs_correction_applications}</strong> correction
          </div>
        </BentoCard>

        <BentoCard accent="primary" icon={Target} class="space-y-2 p-4 sm:p-5">
          <div class="flex items-center justify-between gap-2">
            <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Quota &amp; Overflow</span>
            <span class={`rounded-full border px-2 py-0.5 font-mono text-xs font-bold ${
              (quotaSummary?.over_quota_count ?? 0) > 0
                ? 'border-destructive/40 bg-destructive/15 text-destructive'
                : (quotaSummary?.oversubscribed_count ?? 0) > 0
                  ? 'border-crimson-border bg-crimson-soft text-crimson'
                  : 'border-pine-border bg-pine-soft text-pine'
            }`}>
              {quotaSummary?.at_max_count ?? 0} Max &middot; {quotaSummary?.oversubscribed_count ?? 0} Overflow
            </span>
          </div>
          <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
            {quotaSummary?.fill_percent ?? 0}% <span class="text-sm font-normal text-muted-foreground">({(quotaSummary?.total_placed ?? 0).toLocaleString()}/{(quotaSummary?.total_quota ?? 0).toLocaleString()})</span>
          </div>
          <div class="border-t border-border pt-2 font-mono text-xs text-muted-foreground">
            <strong class="text-crimson">{(quotaSummary?.total_first_choice ?? 0).toLocaleString()}</strong> 1st-ch &bull;
            <strong class="text-foreground">{(quotaSummary?.total_open_slots ?? 0).toLocaleString()}</strong> open
          </div>
        </BentoCard>

        <BentoCard accent="info" icon={Activity} class="space-y-2 p-4 sm:p-5">
          <div class="flex items-center justify-between gap-2">
            <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Assessment Yield</span>
            <span class="rounded-full border border-border bg-muted px-2 py-0.5 font-mono text-xs font-bold text-foreground">
              {executiveKpis.attendance_rate_percent}% Show Rate
            </span>
          </div>
          <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
            {(executiveKpis.tested_count ?? 0).toLocaleString()} <span class="text-sm font-normal text-muted-foreground">/ {(executiveKpis.scheduled_count ?? 0).toLocaleString()}</span>
          </div>
          <div class="border-t border-border pt-2 font-mono text-xs text-muted-foreground">
            <strong class="text-foreground">{executiveKpis.scored_candidates_count ?? 0}</strong> scored &bull;
            <strong class="text-foreground">{executiveKpis.released_count ?? 0}</strong> released
          </div>
        </BentoCard>

        <BentoCard accent="success" icon={ShieldCheck} class="space-y-2 p-4 sm:p-5">
          <div class="flex items-center justify-between gap-2">
            <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Clearances &amp; Match</span>
            <span class="rounded-full border border-pine-border bg-pine-soft px-2 py-0.5 font-mono text-xs font-bold text-pine">
              {executiveKpis.clearance_yield_percent}% Yield
            </span>
          </div>
          <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
            {(executiveKpis.cleared_count ?? 0).toLocaleString()}
          </div>
          <div class="border-t border-border pt-2 font-mono text-xs text-muted-foreground">
            <strong class="text-pine">{executiveKpis.first_choice_match_percent ?? 0}%</strong> matched 1st-ch &bull;
            <strong class="text-crimson">{executiveKpis.redirected_cleared_count ?? 0}</strong> redirected
          </div>
        </BentoCard>
      </section>
    {/if}

    <!-- Clean Analytics Workspace Switcher -->
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border/70 pb-3" role="tablist" aria-label="Analytics workspace sections">
      <div class="flex flex-wrap items-center gap-2">
        {#if analytics}
          <button
            type="button"
            role="tab"
            aria-selected={workspaceTab === 'overview'}
            onclick={() => (workspaceTab = 'overview')}
            class={`rounded-lg px-3.5 py-1.5 text-xs font-bold transition-colors ${workspaceTab === 'overview' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground hover:text-foreground'}`}
          >
            Overview &amp; Funnel
          </button>
          <button
            type="button"
            role="tab"
            aria-selected={workspaceTab === 'quota'}
            onclick={() => (workspaceTab = 'quota')}
            class={`rounded-lg px-3.5 py-1.5 text-xs font-bold transition-colors ${workspaceTab === 'quota' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground hover:text-foreground'}`}
          >
            Quota &amp; Demand
          </button>
          {#if assessmentAnalytics}
            <button
              type="button"
              role="tab"
              aria-selected={workspaceTab === 'assessment'}
              onclick={() => (workspaceTab = 'assessment')}
              class={`rounded-lg px-3.5 py-1.5 text-xs font-bold transition-colors ${workspaceTab === 'assessment' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground hover:text-foreground'}`}
            >
              Assessment &amp; Scores
            </button>
          {/if}
        {/if}
        <button
          type="button"
          role="tab"
          aria-selected={workspaceTab === 'demographics'}
          onclick={() => (workspaceTab = 'demographics')}
          class={`rounded-lg px-3.5 py-1.5 text-xs font-bold transition-colors ${workspaceTab === 'demographics' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground hover:text-foreground'}`}
        >
          Demographics &amp; Feeders
        </button>
        <button
          type="button"
          role="tab"
          aria-selected={workspaceTab === 'exports'}
          onclick={() => (workspaceTab = 'exports')}
          class={`rounded-lg px-3.5 py-1.5 text-xs font-bold transition-colors ${workspaceTab === 'exports' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground hover:text-foreground'}`}
        >
          Official Exports &amp; Print
        </button>
      </div>
      {#if executiveKpis}
        <span class="font-mono text-xs text-muted-foreground">
          {(executiveKpis.total_applications ?? 0).toLocaleString()} Applicants in Scope
        </span>
      {/if}
    </div>

    <!-- Section 1: Overview (Velocity + 7-Stage Conversion Funnel) -->
    {#if analytics && workspaceTab === 'overview'}
      <section class="space-y-4" data-testid="analytics-velocity-and-funnel" data-tour="analytics-velocity-and-funnel" data-tour-spotlight>
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
          <BentoCard accent="success" icon={TrendingUp} class="space-y-4 p-4 sm:p-5 lg:col-span-6">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
              <div>
                <h2 class="text-sm font-bold text-foreground">Application Submission Velocity</h2>
                <p class="font-mono text-xs text-muted-foreground">
                  {timeGranularity === 'daily' ? 'Last 14 days' : timeGranularity === 'weekly' ? 'Last 8 weeks' : 'Last 6 months'}
                  {#if executiveKpis}
                    &bull; 14d: <strong class="text-foreground">{executiveKpis.daily_total_14d}</strong> &bull; Avg: <strong class="text-foreground">{executiveKpis.daily_average_14d}/d</strong>
                  {/if}
                </p>
              </div>
              <div class="flex flex-wrap items-center gap-1.5 font-mono text-xs" aria-label="Time Axis">
                {#each [
                  { key: 'daily', label: 'Daily' },
                  { key: 'cumulative', label: '14d Cumul.' },
                  { key: 'weekly', label: 'Weekly' },
                  { key: 'monthly', label: 'Monthly' },
                ] as granularity (granularity.key)}
                  <Button
                    size="sm"
                    variant={timeGranularity === granularity.key ? 'default' : 'outline'}
                    onclick={() => (timeGranularity = granularity.key)}
                  >
                    {granularity.label}
                  </Button>
                {/each}
              </div>
            </div>
            <LineChart
              labels={activeSeries.labels ?? []}
              values={activeSeries.values ?? []}
              height={220}
              color="#116847"
            />
          </BentoCard>

          <BentoCard accent="primary" icon={Activity} class="space-y-3 p-4 sm:p-5 lg:col-span-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h2 class="text-sm font-bold text-foreground">7-Stage Lifecycle Conversion Funnel</h2>
                <p class="text-xs text-muted-foreground">Overall retention and stage-to-stage conversion progression</p>
              </div>
              {#if executiveKpis}
                <span class="rounded-md border border-border px-2 py-0.5 font-mono text-xs font-bold text-foreground">
                  Yield: {executiveKpis.clearance_yield_percent}%
                </span>
              {/if}
            </div>
            <div class="space-y-2.5 pt-1">
              {#each stageFunnel as stage (stage.step)}
                <div class="space-y-1">
                  <div class="flex items-center justify-between gap-2 font-mono text-xs">
                    <span class="font-semibold text-foreground">{stage.label}</span>
                    <span class="shrink-0 text-muted-foreground">
                      <strong class="tabular-nums text-foreground">{stage.count.toLocaleString()}</strong>
                      &bull; {stage.percent}% total
                      {#if stage.step > 2 && typeof stage.step_conversion_percent === 'number'}
                        &bull; <strong class="text-pine">{stage.step_conversion_percent}% step</strong>
                      {/if}
                    </span>
                  </div>
                  <div class="relative h-2 w-full overflow-hidden rounded-full bg-muted">
                    <div
                      class="h-full rounded-full transition-all duration-300"
                      style={`width: ${stage.count > 0 ? Math.max(4, stage.percent) : 0}%; background-color: ${stage.color}`}
                    ></div>
                  </div>
                </div>
              {/each}
            </div>
          </BentoCard>
        </div>

        {#if topPressurePrograms.length > 0}
          <BentoCard accent="warning" icon={Target} class="space-y-3 p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h2 class="text-sm font-bold text-foreground">Top Capacity &amp; Demand Pressure Programs</h2>
                <p class="text-xs text-muted-foreground">Highest utilization or demand-to-quota ratio in active scope</p>
              </div>
              <button
                type="button"
                onclick={() => (workspaceTab = 'quota')}
                class="font-mono text-xs font-bold text-primary hover:underline"
              >
                Open Full Quota Scorecard &rarr;
              </button>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
              {#each topPressurePrograms as prog (prog.code)}
                <div class="rounded-xl border border-border/70 bg-muted/20 p-3 font-mono text-xs">
                  <div class="flex items-center justify-between gap-1">
                    <span class="font-bold text-foreground">{prog.code}</span>
                    <span class={`font-bold ${prog.utilization_percent > 100 ? 'text-destructive' : 'text-pine'}`}>{prog.utilization_percent}%</span>
                  </div>
                  <div class="mt-1 truncate font-sans text-xs text-muted-foreground" title={prog.name}>{prog.name}</div>
                  <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-muted">
                    <div class={`h-full rounded-full ${prog.utilization_percent > 100 ? 'bg-destructive' : 'bg-pine'}`} style={`width: ${Math.min(100, prog.utilization_percent ?? 0)}%`}></div>
                  </div>
                  <div class="mt-1.5 flex items-center justify-between text-muted-foreground">
                    <span>{prog.course_placed}/{prog.planned_quota}</span>
                    <span class="text-crimson">{prog.first_choice_demand} 1st-ch</span>
                  </div>
                </div>
              {/each}
            </div>
          </BentoCard>
        {/if}
      </section>
    {/if}

    <!-- Section 1b: Assessment & Score Analytics (Guidance & Executive) -->
    {#if analytics && assessmentAnalytics && workspaceTab === 'assessment'}
      <section class="space-y-4">
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
          <BentoCard accent="info" icon={Activity} class="space-y-1 p-4">
            <div class="font-mono text-xs uppercase text-muted-foreground">Examinees Scored</div>
            <div class="font-mono text-2xl font-extrabold tabular-nums text-foreground">{(assessmentAnalytics.total_examinees_scored ?? 0).toLocaleString()}</div>
          </BentoCard>
          <BentoCard accent="success" icon={CheckCircle2} class="space-y-1 p-4">
            <div class="font-mono text-xs uppercase text-muted-foreground">Composite Pass Rate</div>
            <div class="font-mono text-2xl font-extrabold tabular-nums text-pine">
              {assessmentAnalytics.overall_passing_rate_percent !== null ? `${assessmentAnalytics.overall_passing_rate_percent}%` : '—'}
            </div>
          </BentoCard>
          <BentoCard accent="primary" icon={Users} class="space-y-1 p-4">
            <div class="font-mono text-xs uppercase text-muted-foreground">Attendance Rate</div>
            <div class="font-mono text-2xl font-extrabold tabular-nums text-foreground">
              {assessmentAnalytics.overall_attendance_rate_percent ?? 0}%
              <span class="text-xs font-normal text-muted-foreground">({assessmentAnalytics.total_present}/{assessmentAnalytics.total_registered})</span>
            </div>
          </BentoCard>
          <BentoCard accent="neutral" icon={Building2} class="space-y-1 p-4">
            <div class="font-mono text-xs uppercase text-muted-foreground">Exam Sessions</div>
            <div class="font-mono text-2xl font-extrabold tabular-nums text-foreground">{(assessmentAnalytics.total_sessions ?? 0).toLocaleString()}</div>
          </BentoCard>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
          <BentoCard accent="info" icon={TrendingUp} class="space-y-3 p-4 sm:p-5 lg:col-span-6">
            <div>
              <h2 class="text-sm font-bold text-foreground">Subtest Mean Scores &amp; Pass Rates</h2>
              <p class="text-xs text-muted-foreground">Approved finalized subtest performance across examinees</p>
            </div>
            {#if subtestChartLabels.length > 0 && assessmentAnalytics.total_examinees_scored > 0}
              <BarChart labels={subtestChartLabels} datasets={subtestChartDatasets} height={240} />
            {:else}
              <p class="rounded-lg border border-dashed border-border py-12 text-center text-xs text-muted-foreground">
                No finalized score records available for this cycle yet.
              </p>
            {/if}
          </BentoCard>

          <BentoCard accent="primary" icon={Building2} class="space-y-3 p-4 sm:p-5 lg:col-span-6">
            <div>
              <h2 class="text-sm font-bold text-foreground">Exam Session Turnout &amp; Room Capacity</h2>
              <p class="text-xs text-muted-foreground">Attendance yield per scheduled session</p>
            </div>
            <div class="overflow-x-auto rounded-xl border border-border bg-card">
              <table class="w-full text-left font-mono text-xs">
                <thead class="border-b border-border bg-muted/40 uppercase text-muted-foreground">
                  <tr>
                    <th class="px-3 py-2">Session</th>
                    <th class="px-3 py-2">Room</th>
                    <th class="px-3 py-2 text-right">Reg.</th>
                    <th class="px-3 py-2 text-right">Present</th>
                    <th class="px-3 py-2 text-right">Turnout</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-border/60">
                  {#each assessmentAnalytics.sessions ?? [] as sess (sess.session_code)}
                    <tr>
                      <td class="px-3 py-2 font-bold text-foreground">{sess.session_code}</td>
                      <td class="px-3 py-2 font-sans text-muted-foreground">{sess.room_name}</td>
                      <td class="px-3 py-2 text-right tabular-nums">{sess.registered_count}/{sess.capacity}</td>
                      <td class="px-3 py-2 text-right tabular-nums text-pine">{sess.present_count}</td>
                      <td class="px-3 py-2 text-right font-bold tabular-nums">{sess.attendance_rate_percent}%</td>
                    </tr>
                  {:else}
                    <tr>
                      <td colspan="5" class="px-3 py-8 text-center font-sans text-muted-foreground">No exam sessions scheduled for this cycle.</td>
                    </tr>
                  {/each}
                </tbody>
              </table>
            </div>
          </BentoCard>
        </div>
      </section>
    {/if}

    <!-- Section 2: Quota & Demand Scorecard -->
    {#if analytics && workspaceTab === 'quota'}
      <ProgramQuotaMatrix
        {academicScope}
        {focusScopeLabel}
        bind:selectedDept
        bind:selectedProgram
        {canFilterDept}
        {canFilterProgram}
        {deptOptions}
        {deptFilteredPrograms}
        {scopedPrograms}
        quotaTemplate={quotaPrintTemplate}
        {scopeSynced}
        onSelectDepartment={selectDepartment}
        onApplyScopeToPage={(dept, prog) => visitScopedAnalytics(selectedCycleId, dept, prog)}
        onExportCsv={downloadReport}
        onPrintQuota={(tpl) => openPrintModal(tpl)}
      />
    {/if}

    <!-- Section 3: Demographics & Feeders -->
    {#if workspaceTab === 'demographics'}
      <section class="space-y-4" data-tour="reports-distributions" data-tour-spotlight>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
          <BentoCard accent="success" icon={PieChart} class="flex flex-col justify-between space-y-3 p-4">
            <div class="space-y-3">
              <div class="flex items-center justify-between gap-2">
                <h3 class="text-xs font-bold text-foreground">Pipeline Breakdown</h3>
                {#if executiveKpis}
                  <span class="rounded bg-pine-soft px-1.5 py-0.5 font-mono text-xs font-bold text-pine">
                    {executiveKpis.verification_rate_percent}% Verified
                  </span>
                {/if}
              </div>
              <DoughnutChart data={pipelineRows} height={155} emptyLabel="No applicant records yet." />
            </div>
            {#if pipelineRows.length > 0}
              <div class="space-y-1.5 border-t border-border/60 pt-2.5 font-mono text-xs">
                {#each pipelineRows as row (row.label)}
                  <div class="flex items-center justify-between gap-2">
                    <span class="flex items-center gap-1.5 truncate text-foreground">
                      <span class="size-2 shrink-0 rounded-full" style={`background-color: ${row.color}`}></span>
                      <span class="truncate">{row.label}</span>
                    </span>
                    <span class="shrink-0 tabular-nums font-bold">{row.value.toLocaleString()} ({row.percent}%)</span>
                  </div>
                {/each}
              </div>
            {/if}
          </BentoCard>

          <BentoCard accent="primary" icon={Users} class="flex flex-col justify-between space-y-3 p-4">
            {@const leadSex = dominantLabel(sexRows)}
            <div class="space-y-3">
              <div class="flex items-center justify-between gap-2">
                <h3 class="text-xs font-bold text-foreground">Demographics by Sex</h3>
                {#if leadSex}
                  <span class="rounded bg-crimson-soft px-1.5 py-0.5 font-mono text-xs font-bold text-crimson">
                    {leadSex.label} {leadSex.percent}%
                  </span>
                {/if}
              </div>
              <DoughnutChart data={sexRows} height={155} emptyLabel="No sex records in scope." />
            </div>
            <div class="space-y-1.5 border-t border-border/60 pt-2.5 font-mono text-xs">
              {#each sexRows as row (row.label)}
                <div class="flex items-center justify-between gap-2">
                  <span class="flex items-center gap-1.5 truncate text-foreground">
                    <span class="size-2 shrink-0 rounded-full" style={`background-color: ${row.color}`}></span>
                    <span>{row.label}</span>
                  </span>
                  <span class="shrink-0 tabular-nums font-bold">{row.value.toLocaleString()} ({row.percent}%)</span>
                </div>
              {/each}
            </div>
          </BentoCard>

          <BentoCard accent="info" icon={Activity} class="flex flex-col justify-between space-y-3 p-4">
            {@const leadAge = dominantLabel(ageRows)}
            <div class="space-y-3">
              <div class="flex items-center justify-between gap-2">
                <h3 class="text-xs font-bold text-foreground">Age Cohorts</h3>
                {#if leadAge}
                  <span class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs font-bold text-foreground">
                    {leadAge.label} ({leadAge.percent}%)
                  </span>
                {/if}
              </div>
              <DoughnutChart data={ageRows} height={155} emptyLabel="No birthdate records yet." />
            </div>
            <div class="space-y-1.5 border-t border-border/60 pt-2.5 font-mono text-xs">
              {#each ageRows as row (row.label)}
                <div class="flex items-center justify-between gap-2">
                  <span class="flex items-center gap-1.5 truncate text-foreground">
                    <span class="size-2 shrink-0 rounded-full" style={`background-color: ${row.color}`}></span>
                    <span>{row.label}</span>
                  </span>
                  <span class="shrink-0 tabular-nums font-bold">{row.value.toLocaleString()} ({row.percent}%)</span>
                </div>
              {/each}
            </div>
          </BentoCard>

          <BentoCard accent="warning" icon={GraduationCap} class="flex flex-col justify-between space-y-3 p-4">
            {@const leadStrand = dominantLabel(strandRows)}
            <div class="space-y-3">
              <div class="flex items-center justify-between gap-2">
                <h3 class="text-xs font-bold text-foreground">SHS Strand Mix</h3>
                {#if leadStrand}
                  <span class="rounded bg-amber-500/15 px-1.5 py-0.5 font-mono text-xs font-bold text-amber-700 dark:text-amber-300">
                    {leadStrand.label} ({leadStrand.percent}%)
                  </span>
                {/if}
              </div>
              <DoughnutChart data={strandRows.slice(0, 6)} height={155} emptyLabel="No SHS strand entries yet." />
            </div>
            {#if strandRows.length > 0}
              <div class="space-y-1.5 border-t border-border/60 pt-2.5 font-mono text-xs">
                {#each strandRows.slice(0, 5) as row (row.label)}
                  <div class="flex items-center justify-between gap-2">
                    <span class="flex items-center gap-1.5 truncate text-foreground">
                      <span class="size-2 shrink-0 rounded-full" style={`background-color: ${row.color}`}></span>
                      <span class="truncate">{row.label}</span>
                    </span>
                    <span class="shrink-0 tabular-nums font-bold">{row.value.toLocaleString()} ({row.percent}%)</span>
                  </div>
                {/each}
              </div>
            {/if}
          </BentoCard>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
          <BentoCard accent="primary" icon={Compass} class="space-y-4 p-4 sm:p-5 lg:col-span-5">
            <div>
              <h3 class="text-sm font-bold text-foreground">Entry Pathways &amp; Equity</h3>
              <p class="text-xs text-muted-foreground">Category mix and public-institution equity indicators</p>
            </div>

            {#if applicantTypeRows.length > 0}
              <div class="space-y-2 font-mono text-xs">
                {#each applicantTypeRows as item (item.key)}
                  <div class="space-y-1">
                    <div class="flex items-center justify-between gap-2">
                      <span class="font-semibold text-foreground">{item.label}</span>
                      <span class="tabular-nums font-bold">{item.value.toLocaleString()} ({item.percent}%)</span>
                    </div>
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                      <div class="h-full rounded-full" style={`width: ${item.percent}%; background-color: ${item.color}`}></div>
                    </div>
                  </div>
                {/each}
              </div>
            {/if}

            <div class="grid grid-cols-2 gap-2 border-t border-border/60 pt-3 font-mono">
              {#each equityRows as eq (eq.key)}
                <div class="rounded-lg border border-border/70 bg-muted/25 p-2.5">
                  <div class="truncate text-xs text-muted-foreground" title={eq.label}>{eq.label}</div>
                  <div class="mt-0.5 flex items-baseline justify-between gap-1">
                    <span class="text-base font-extrabold tabular-nums text-foreground">{eq.value.toLocaleString()}</span>
                    <span class="text-xs font-semibold text-muted-foreground">{eq.percent}%</span>
                  </div>
                </div>
              {/each}
            </div>
          </BentoCard>

          <BentoCard accent="success" icon={School} class="space-y-4 p-4 sm:p-5 lg:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h3 class="text-sm font-bold text-foreground">Feeder High Schools &amp; Origin</h3>
                <p class="text-xs text-muted-foreground">Top feeder schools by volume and municipality share</p>
              </div>
              <Button type="button" size="sm" variant="outline" onclick={() => downloadReport('feeder-school-origin', 'csv')}>
                <Download class="size-3.5" /> Feeder CSV
              </Button>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
              <div class="space-y-2 md:col-span-7">
                <div class="font-mono text-xs font-bold uppercase text-muted-foreground">Top Feeder Schools</div>
                {#if topFeeders.length > 0}
                  <div class="divide-y divide-border/70 rounded-xl border border-border bg-card">
                    {#each topFeeders as feeder, idx (feeder.school_name)}
                      <div class="flex items-center justify-between gap-3 px-3 py-2">
                        <div class="min-w-0 flex-1">
                          <div class="flex items-center gap-1.5">
                            <span class="font-mono text-xs font-bold text-muted-foreground">#{idx + 1}</span>
                            <span class="truncate text-xs font-semibold text-foreground" title={feeder.school_name}>{feeder.school_name}</span>
                          </div>
                          {#if feeder.city || feeder.province}
                            <div class="truncate pl-5 font-mono text-xs text-muted-foreground">
                              {[feeder.city, feeder.province].filter(Boolean).join(', ')}
                            </div>
                          {/if}
                        </div>
                        <div class="shrink-0 text-right font-mono text-xs">
                          <div class="font-bold tabular-nums">{feeder.applicant_count.toLocaleString()}</div>
                          <div class="font-semibold text-pine">{feeder.conversion_percent}% verified</div>
                        </div>
                      </div>
                    {/each}
                  </div>
                {:else}
                  <p class="rounded-lg border border-dashed border-border py-6 text-center text-xs text-muted-foreground">No feeder school records yet.</p>
                {/if}
              </div>

              <div class="space-y-2 md:col-span-5">
                <div class="flex items-center gap-1 font-mono text-xs font-bold uppercase text-muted-foreground">
                  <MapPin class="size-3" /> Municipalities
                </div>
                {#if topLocations.length > 0}
                  <div class="space-y-2 rounded-xl border border-border bg-card p-3 font-mono text-xs">
                    {#each topLocations as loc (loc.label)}
                      <div class="space-y-1">
                        <div class="flex items-center justify-between gap-2">
                          <span class="truncate font-semibold text-foreground">{loc.label}</span>
                          <span class="shrink-0 tabular-nums font-bold">{loc.value.toLocaleString()} ({loc.percent}%)</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                          <div class="h-full rounded-full bg-pine" style={`width: ${Math.max(4, loc.percent)}%`}></div>
                        </div>
                      </div>
                    {/each}
                  </div>
                {:else}
                  <p class="rounded-lg border border-dashed border-border py-6 text-center text-xs text-muted-foreground">No location data yet.</p>
                {/if}
              </div>
            </div>
          </BentoCard>
        </div>
      </section>
    {/if}

    <!-- Section 4: Official Exports & Print Packs -->
    {#if workspaceTab === 'exports'}
      <section class="space-y-4" data-tour="reports-exports-hub" data-tour-spotlight>
        <div class="flex flex-col justify-between gap-3 border-b border-border/60 pb-3 sm:flex-row sm:items-end">
          <div>
            <h2 class="font-display text-base font-bold tracking-tight text-foreground sm:text-lg">
              Official Exports &amp; Customizable Templates
            </h2>
            <p class="font-mono text-xs text-muted-foreground">
              Export DOCX, compiled PDF, or CSV datasets aligned to your active template variants.
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <PrintDocumentsSlot
              slotKey="analytics_reports_hub"
              cycleId={selectedCycleId ? Number(selectedCycleId) : null}
              programCode={effectiveProgram !== 'ALL' ? effectiveProgram : null}
              departmentCode={effectiveDept !== 'ALL' ? effectiveDept : null}
              label="Mounted Print Packs"
              buttonVariant="outline"
              buttonSize="sm"
            />
            {#if report.can_manage_templates}
              <Link href={report.custom_template_create_url ?? '/setup/document-templates/custom_document/create'}>
                <Button size="sm" variant="outline">
                  <Plus class="size-3.5" /> New Custom Report
                </Button>
              </Link>
            {/if}
          </div>
        </div>

        {#if customTemplates.length > 0}
          <BentoCard accent="info" icon={FileText} class="space-y-3 p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <Building2 class="size-4 text-info" />
                <h3 class="text-sm font-bold text-foreground">Custom Office Documents</h3>
                <span class="rounded border border-border px-2 py-0.5 font-mono text-xs font-semibold text-foreground">{customTemplates.length} Active</span>
              </div>
              {#if report.can_manage_templates}
                <Link href={report.template_hub_url ?? '/setup/report-templates'} class="font-mono text-xs font-semibold text-primary hover:underline">
                  Manage in Template Hub &rarr;
                </Link>
              {/if}
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
              {#each customTemplates as tpl (tpl.id)}
                <div class="flex items-center justify-between gap-3 rounded-xl border border-border bg-card p-3">
                  <div class="flex min-w-0 items-center gap-3">
                    <MaterialDocumentPreview
                      src={tpl.thumbnail_url}
                      kind="report"
                      mode={tpl.mode?.toUpperCase() ?? 'HTML'}
                      title={tpl.name}
                      builder_json={tpl.builder_json}
                      orientation={tpl.orientation ?? 'portrait'}
                      alt={`${tpl.name} preview`}
                    />
                    <div class="min-w-0 space-y-1">
                      <div class="truncate text-xs font-bold text-foreground">{tpl.name}</div>
                      <div class="font-mono text-xs text-muted-foreground">
                        {tpl.mode?.toUpperCase() ?? 'HTML'} &bull; {tpl.paper_size?.toUpperCase() ?? 'A4'} {tpl.orientation ?? 'portrait'}
                      </div>
                    </div>
                  </div>
                  <div class="flex shrink-0 flex-col gap-1.5">
                    <Button size="sm" onclick={() => openPrintModal(tpl)}>
                      <Printer class="size-3" /> Print
                    </Button>
                    {#if report.can_manage_templates && tpl.edit_url}
                      <Link href={tpl.edit_url} class="inline-flex h-7 items-center justify-center rounded-lg border border-border px-2 text-xs font-semibold text-muted-foreground hover:bg-muted hover:text-foreground">
                        Edit
                      </Link>
                    {/if}
                  </div>
                </div>
              {/each}
            </div>
          </BentoCard>
        {/if}

        <!-- Domain Export Tabs -->
        <div class="flex flex-wrap items-center gap-2 border-b border-border/60 pb-3">
          {#if report.can_registrar}
            <button
              type="button"
              onclick={() => (activeTab = 'registrar')}
              class={`rounded-xl px-3.5 py-1.5 text-xs font-bold transition-all ${activeTab === 'registrar' ? 'bg-primary text-primary-foreground shadow-sm' : 'bg-muted text-muted-foreground hover:text-foreground'}`}
            >
              Registrar ({report.registrar_reports?.length ?? 0})
            </button>
          {/if}
          {#if report.can_guidance}
            <button
              type="button"
              onclick={() => (activeTab = 'guidance')}
              class={`rounded-xl px-3.5 py-1.5 text-xs font-bold transition-all ${activeTab === 'guidance' ? 'bg-primary text-primary-foreground shadow-sm' : 'bg-muted text-muted-foreground hover:text-foreground'}`}
            >
              Guidance ({report.guidance_reports?.length ?? 0})
            </button>
          {/if}
          {#if report.can_admin}
            <button
              type="button"
              onclick={() => (activeTab = 'admin')}
              class={`rounded-xl px-3.5 py-1.5 text-xs font-bold transition-all ${activeTab === 'admin' ? 'bg-primary text-primary-foreground shadow-sm' : 'bg-muted text-muted-foreground hover:text-foreground'}`}
            >
              Institutional Admin ({report.admin_reports?.length ?? 0})
            </button>
          {/if}
          {#if report.can_program_head}
            <button
              type="button"
              onclick={() => (activeTab = 'program')}
              class={`rounded-xl px-3.5 py-1.5 text-xs font-bold transition-all ${activeTab === 'program' ? 'bg-primary text-primary-foreground shadow-sm' : 'bg-muted text-muted-foreground hover:text-foreground'}`}
            >
              Academic Leaders ({report.program_reports?.length ?? 0})
            </button>
          {/if}
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
          {#each currentTabReports as r (r.type)}
            {@const templatesList = Array.isArray(r.templates) && r.templates.length > 0 ? r.templates : (r.active_template ? [r.active_template] : [])}
            <BentoCard
              accent={activeTab === 'registrar' ? 'primary' : activeTab === 'guidance' ? 'info' : activeTab === 'program' ? 'warning' : 'success'}
              icon={FileSpreadsheet}
              class="flex flex-col justify-between space-y-4 p-5 text-xs transition-all hover:border-primary/40 sm:p-6"
            >
              <div class="flex items-start gap-4">
                {#if r.surface_key}
                  <MaterialDocumentPreview
                    src={r.active_template?.thumbnail_url}
                    kind="report"
                    mode={r.active_template?.mode?.toUpperCase() ?? 'HTML'}
                    title={r.active_template?.name ?? r.title}
                    builder_json={r.active_template?.builder_json}
                    orientation={r.active_template?.orientation ?? 'portrait'}
                    alt={`${r.title} template preview`}
                  />
                {/if}
                <div class="min-w-0 flex-1 space-y-1.5">
                  <div class="flex flex-wrap items-center gap-1.5">
                    <h4 class="text-base font-bold tracking-tight text-foreground">{r.title}</h4>
                    {#if r.active_template}
                      <span class="inline-flex items-center gap-1 rounded-md border border-pine-border bg-pine-soft px-2 py-0.5 font-mono text-xs font-semibold text-pine">
                        <CheckCircle2 class="size-3" />
                        {r.active_template.name}
                      </span>
                    {/if}
                  </div>
                  <p class="text-xs leading-relaxed text-muted-foreground">{r.description}</p>
                </div>
              </div>

              <div class="flex flex-wrap items-center gap-2 border-t border-border/60 pt-3">
                <button type="button" onclick={() => downloadReport(r.type, 'docx')} class="flex items-center gap-1 rounded-xl border border-border bg-card px-2.5 py-1.5 font-bold text-foreground shadow-xs hover:bg-muted">
                  <Download class="size-3.5" /> DOCX
                </button>
                <button type="button" onclick={() => downloadReport(r.type, 'pdf')} class="flex items-center gap-1 rounded-xl bg-primary px-3 py-1.5 font-bold text-primary-foreground shadow-xs hover:opacity-90">
                  <Download class="size-3.5" /> PDF
                </button>
                <button type="button" onclick={() => downloadReport(r.type, 'csv')} class="flex items-center gap-1 rounded-xl border border-border bg-card px-2.5 py-1.5 font-bold text-foreground shadow-xs hover:bg-muted">
                  <Download class="size-3.5" /> CSV
                </button>
                {#if templatesList.length > 0}
                  <button type="button" onclick={() => openPrintModal(r.active_template, templatesList)} class="flex items-center gap-1 rounded-xl border border-border bg-card px-2.5 py-1.5 font-bold text-foreground shadow-xs hover:bg-muted">
                    <Printer class="size-3.5" /> Print
                  </button>
                {/if}
                {#if r.can_configure_template && r.surface_key}
                  <Link href={`/setup/report-templates/${r.surface_key}`} class="ml-auto rounded-xl border border-border px-2.5 py-1.5 font-semibold text-foreground hover:bg-muted">
                    Configure
                  </Link>
                {/if}
              </div>
            </BentoCard>
          {/each}
        </div>
      </section>
    {/if}

    {#if selectedPrintTemplate || selectedPrintTemplates.length > 0}
      <DocumentPrintManagerModal
        bind:open={printModalOpen}
        template={selectedPrintTemplate}
        templates={selectedPrintTemplates}
        cycleId={selectedCycleId ? Number(selectedCycleId) : null}
        programCode={effectiveProgram !== 'ALL' ? effectiveProgram : null}
        departmentCode={effectiveDept !== 'ALL' ? effectiveDept : null}
      />
    {/if}
    <PrintQueueMonitorModal bind:open={printQueueOpen} />
  </div>
</StaffLayout>
