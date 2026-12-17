<script>
  import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
  import { formatRelative } from '@/lib/date-utils.js';
  import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
  import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
  import BentoCard from '@/Components/kit/BentoCard.svelte';
  import CleanQuotaList from '@/Components/kit/CleanQuotaList.svelte';
  import { Badge } from '@/Components/ui/badge';
  import { Button } from '@/Components/ui/button';
  import { Link } from '@inertiajs/svelte';
  import {
    Activity,
    AlertTriangle,
    Archive,
    Building2,
    CalendarCheck2,
    CheckCircle2,
    ClipboardCheck,
    Clock,
    Compass,
    FileWarning,
    GraduationCap,
    Inbox,
    KeyRound,
    MessageSquareDot,
    RefreshCw,
    ShieldCheck,
    SlidersHorizontal,
    Target,
    TrendingUp,
    UserCheck,
    Users,
  } from 'lucide-svelte';

  let { staff, dashboard } = $props();
  let tourOpen = $state(false);
  let selectedDept = $state('ALL');

  const breadcrumbs = [{ label: 'Dashboard' }];

  const cycleRoadmap = $derived(dashboard?.cycle_roadmap ?? null);
  const setupReadiness = $derived(dashboard?.setup_readiness ?? null);
  const hrOperations = $derived(dashboard?.hr_operations ?? null);
  const academicScope = $derived(dashboard?.academic_scope ?? null);
  const registrar = $derived(dashboard?.registrar ?? null);
  const guidance = $derived(dashboard?.guidance ?? null);
  const programHead = $derived(dashboard?.program_head ?? null);
  const myActivity = $derived(dashboard?.my_activity ?? []);
  const activeCycle = $derived(dashboard?.active_cycle ?? null);
  const directToExam = $derived(Boolean(dashboard?.cycle_policy?.direct_to_exam_enabled));

  const roleProfile = $derived.by(() => {
    if (dashboard?.role_profile) return dashboard.role_profile;
    if (programHead && !registrar && !guidance && !setupReadiness) {
      return Boolean(programHead?.is_dean) || academicScope?.scope_mode === 'department' ? 'dean' : 'program_head';
    }
    if (hrOperations && !registrar && !guidance) return 'hr_administrator';
    if (guidance && !registrar) return 'guidance_counselor';
    if (registrar && !guidance) return 'registrar_admin';
    if (setupReadiness) return 'institutional_admin';
    return 'operations';
  });

  const isSuperAdmin = $derived(roleProfile === 'institutional_admin');
  const isHrAdmin = $derived(roleProfile === 'hr_administrator');
  const isAcademicLeader = $derived((roleProfile === 'dean' || roleProfile === 'program_head') && Boolean(programHead));
  const isDeanLeader = $derived(roleProfile === 'dean' || Boolean(programHead?.is_dean) || academicScope?.scope_mode === 'department');
  const isGuidanceRole = $derived(roleProfile.startsWith('guidance_') && Boolean(guidance));
  const isRegistrarRole = $derived(roleProfile.startsWith('registrar_') && Boolean(registrar));

  const capabilities = $derived(staff?.capabilities ?? dashboard?.actor?.capabilities ?? []);
  const canViewAuditLogs = $derived(capabilities.includes('audit.logs.view') || capabilities.includes('audit.logs.view.own'));
  const canViewAdmissions = $derived(capabilities.includes('registrar.applications.view'));
  const canViewClearance = $derived(capabilities.includes('registrar.enrollment.eligibility'));
  const canViewReports = $derived(
    capabilities.includes('registrar.reports.view')
    || capabilities.includes('guidance.reports.view')
    || capabilities.includes('executive.dashboard.view')
    || capabilities.includes('program_head.view'),
  );
  const canConsultationDecide = $derived(capabilities.includes('guidance.consultation.decide'));
  const canExamSchedule = $derived(capabilities.includes('guidance.exam.schedule'));
  const canManualScoring = $derived(capabilities.includes('guidance.scoring.manual'));
  const canOpenMessages = $derived(
    capabilities.includes('office.inquiry.handle')
    || capabilities.includes('record.thread.participate')
    || capabilities.includes('office.coordination.view'),
  );

  const deptOptions = $derived(academicScope?.departments ?? []);
  const canFilterDept = $derived(Boolean(academicScope?.can_filter_department) && deptOptions.length > 1);
  const scopedPrograms = $derived.by(() => {
    const all = academicScope?.programs ?? [];
    if (!canFilterDept || selectedDept === 'ALL') return all;
    return all.filter((program) => program.department_code === selectedDept);
  });
  const primaryProgramHref = $derived(
    isDeanLeader || !programHead?.program_code || scopedPrograms.length > 1
      ? '/staff/programs'
      : `/staff/programs/${programHead.program_code}`
  );
  const placementSummary = $derived(dashboard?.course_placement ?? null);
  const scopedConfigChecks = $derived(setupReadiness?.scoped_categories ?? []);
  const roomsCategory = $derived(scopedConfigChecks.find((c) => c.key === 'rooms') ?? null);

  const operationsContext = $derived.by(() => {
    const hasReg = Boolean(registrar);
    const hasGui = Boolean(guidance);
    const hasPh = Boolean(programHead);
    const office = staff?.scope?.office ?? 'Campus Administration';
    const name = staff?.name ?? 'Colleague';
    const safetyKey = `${roleProfile}:${office}:${hasReg ? 'reg' : 'noreg'}:${hasGui ? 'gui' : 'nogui'}:${hasPh ? 'ph' : 'noph'}:${activeCycle?.name ?? 'nocycle'}`;

    return {
      entityKey: 'staff-operations-hub',
      safetyKey,
      freshness: 'current',
      staffOffice: office,
      staffName: name,
      activeCycleName: activeCycle?.name ?? null,
      hasRegistrar: hasReg,
      hasGuidance: hasGui,
      hasProgramHead: hasPh,
      activityCount: myActivity.length,
    };
  });

  const pendingOrDocQueueCount = $derived.by(() => {
    if (!registrar?.kpis) return 0;
    if (typeof registrar.kpis.pending_count === 'number') {
      return registrar.kpis.pending_count;
    }
    return Math.max(0, (registrar.kpis.total ?? 0) - (registrar.kpis.completed ?? 0) - (registrar.kpis.dismissed ?? 0));
  });

  function badgeClassForSeverity(severity) {
    if (severity === 'critical') return 'border-destructive/40 bg-destructive/10 text-destructive';
    if (severity === 'warning') return 'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300';
    return 'border-border bg-muted text-muted-foreground';
  }
</script>

<svelte:head>
  <title>Dashboard &bull; NEXIAM</title>
</svelte:head>

{#snippet configReadinessCard(title, subtitle, categories, linkHref = '/setup', linkLabel = 'Open Setup ->')}
  <BentoCard accent="neutral" icon={SlidersHorizontal} class="space-y-3 p-4 sm:p-5">
    <div class="flex items-start justify-between gap-2">
      <div>
        <h2 class="text-sm font-bold text-foreground">{title}</h2>
        <p class="text-xs text-muted-foreground">{subtitle}</p>
      </div>
      {#if linkHref}
        <Link href={linkHref} class="shrink-0 font-mono text-xs font-semibold text-primary hover:underline">
          {linkLabel}
        </Link>
      {/if}
    </div>

    {#if categories.length > 0}
      <ul class="divide-y divide-border/60 border-t border-border/60">
        {#each categories as item (item.key)}
          <li class="flex items-center justify-between gap-3 py-2.5 first:pt-2 last:pb-0">
            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-2">
                {#if item.ready}
                  <CheckCircle2 class="size-3.5 shrink-0 text-pine" />
                {:else}
                  <AlertTriangle class="size-3.5 shrink-0 text-amber-600 dark:text-amber-400" />
                {/if}
                <span class="truncate text-xs font-semibold text-foreground">{item.label}</span>
              </div>
              <p class="truncate pl-5 text-xs text-muted-foreground">{item.detail}</p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
              <span class={`rounded border px-1.5 py-0.5 font-mono text-xs font-semibold ${item.ready ? 'border-pine-border bg-pine-soft text-pine' : 'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300'}`}>
                {item.passed}/{item.total}
              </span>
              {#if item.href}
                <Link href={item.href} class="font-mono text-xs font-bold text-primary hover:underline">
                  {item.ready ? 'View' : (item.action_label || 'Fix')} &rarr;
                </Link>
              {/if}
            </div>
          </li>
        {/each}
      </ul>
    {:else}
      <p class="py-4 text-center text-xs text-muted-foreground">No configuration items assigned to this role.</p>
    {/if}
  </BentoCard>
{/snippet}

<StaffLayout {breadcrumbs}>
  <div class="min-w-0 space-y-5 p-4 sm:p-5 lg:p-6" data-xiam-surface="staff-operations-dashboard">
    <!-- Operational Overview Header -->
    <div class="relative isolate overflow-hidden rounded-xl border border-border bg-anchor p-5 text-anchor-foreground shadow-sm sm:px-6" data-tour="operations-header" data-tour-spotlight>
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-1.5">
          <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="font-display text-xl font-bold tracking-tight text-anchor-foreground sm:text-2xl">
              Welcome back, {staff?.first_name?.trim() || dashboard?.actor?.first_name?.trim() || staff?.name || 'Colleague'}
            </h1>
            {#if activeCycle}
              <span class="inline-flex max-w-full items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-2.5 py-0.5 font-mono text-xs font-semibold text-anchor-foreground">
                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-crimson"></span>
                <span class="truncate">{activeCycle.name}</span>
              </span>
            {/if}
            {#if directToExam && (isRegistrarRole || isSuperAdmin || isGuidanceRole)}
              <span class="inline-flex items-center rounded-full border border-emerald-400/30 bg-emerald-500/15 px-2.5 py-0.5 font-mono text-xs font-semibold text-emerald-100">
                Direct-to-Exam Mode
              </span>
            {/if}
          </div>
          <p class="text-sm text-anchor-foreground/80">
            {#if isSuperAdmin}
              Institutional configuration readiness, office governance, staffing umbrella, and system oversight.
            {:else if isHrAdmin}
              Personnel provisioning, cycle rollover coverage, MFA compliance, and live office presence.
            {:else if isAcademicLeader}
              {isDeanLeader
                ? `Departmental quota allocations, applicant demand, and referral reviews for ${programHead?.department_name ?? 'your college'}.`
                : `Program quota allocation, applicant demand, and referral reviews for ${programHead?.program_code ?? 'your assigned program'}.`}
            {:else if isGuidanceRole}
              Assessment throughput, exam room readiness, and academic advising for candidate course placement.
            {:else if isRegistrarRole}
              {directToExam
                ? 'Parallel document verification, discrepancy handling, admission clearance, and intake readiness.'
                : 'Admissions verification, document discrepancy handling, and final admission clearance.'}
            {:else}
              Central operations console across admissions, examinations, and clearance.
            {/if}
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <TourTriggerGlyph tourKey="staff-operations-dashboard" surface="anchor" label="Open the staff operations guide" location="in the actions row below the dashboard summary" onclick={() => (tourOpen = true)} />
          {#if isSuperAdmin}
            <Link href="/setup">
              <Button size="sm">Open Setup Hub &rarr;</Button>
            </Link>
            <Link href="/staff/personnel" class="inline-flex h-8 items-center rounded-md border border-white/25 bg-white/10 px-3 text-xs font-semibold text-anchor-foreground transition-colors hover:bg-white/20">
              Personnel
            </Link>
            <Link href="/staff/logs" class="inline-flex h-8 items-center rounded-md border border-white/25 bg-white/10 px-3 text-xs font-semibold text-anchor-foreground transition-colors hover:bg-white/20">
              Audit Logs
            </Link>
          {:else if isHrAdmin}
            <Link href="/staff/personnel">
              <Button size="sm">Manage Personnel &rarr;</Button>
            </Link>
            {#if canViewAuditLogs}
              <Link href="/staff/logs" class="inline-flex h-8 items-center rounded-md border border-white/25 bg-white/10 px-3 text-xs font-semibold text-anchor-foreground transition-colors hover:bg-white/20">
                Audit &amp; Presence
              </Link>
            {/if}
          {:else if isAcademicLeader}
            <Link href={primaryProgramHref}>
              <Button size="sm">
                {isDeanLeader ? `Open My Programs (${scopedPrograms.length})` : `Open ${programHead?.program_code ?? 'My Program'}`} &rarr;
              </Button>
            </Link>
          {:else if isGuidanceRole}
            {#if canConsultationDecide}
              <Link href="/consultation">
                <Button size="sm">Open Release Day &rarr;</Button>
              </Link>
            {/if}
            {#if canExamSchedule}
              <Link href="/exams/sessions" class={canConsultationDecide ? 'inline-flex h-8 items-center rounded-md border border-white/25 bg-white/10 px-3 text-xs font-semibold text-anchor-foreground transition-colors hover:bg-white/20' : ''}>
                {#if canConsultationDecide}
                  Exam Sessions
                {:else}
                  <Button size="sm">Exam Sessions &rarr;</Button>
                {/if}
              </Link>
            {/if}
            {#if roomsCategory?.href}
              <Link href="/setup/rooms" class="inline-flex h-8 items-center rounded-md border border-white/25 bg-white/10 px-3 text-xs font-semibold text-anchor-foreground transition-colors hover:bg-white/20">
                Exam Rooms
              </Link>
            {/if}
          {:else if isRegistrarRole}
            {#if canViewAdmissions}
              <Link href="/admissions">
                <Button size="sm">Review Applications &rarr;</Button>
              </Link>
            {/if}
            {#if canViewClearance}
              <Link href="/registrar/enrollment-eligibility" class="inline-flex h-8 items-center rounded-md border border-white/25 bg-white/10 px-3 text-xs font-semibold text-anchor-foreground transition-colors hover:bg-white/20">
                Clearance Desk
              </Link>
            {/if}
          {/if}
        </div>
      </div>
    </div>

    {#if isHrAdmin && hrOperations}
      <!-- HR Operations & Staffing Dashboard -->
      <section class="space-y-4" data-tour="operations-hr-focus" data-tour-spotlight>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <BentoCard accent="primary" icon={Users} class="space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Active Staff</span>
              <span class="rounded-full border border-pine-border bg-pine-soft px-2 py-0.5 font-mono text-xs font-bold text-pine">
                Roster
              </span>
            </div>
            <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
              {(hrOperations.kpis?.total_staff ?? 0).toLocaleString()}
            </div>
            <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">
              {(hrOperations.kpis?.inactive_staff ?? 0).toLocaleString()} inactive / archived accounts
            </div>
          </BentoCard>

          <BentoCard accent="warning" icon={KeyRound} class="space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Activation &amp; MFA</span>
              <span class={`rounded-full border px-2 py-0.5 font-mono text-xs font-bold ${(hrOperations.kpis?.awaiting_activation ?? 0) + (hrOperations.kpis?.mfa_pending ?? 0) > 0 ? 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300' : 'border-pine-border bg-pine-soft text-pine'}`}>
                {(hrOperations.kpis?.awaiting_activation ?? 0) + (hrOperations.kpis?.mfa_pending ?? 0) > 0 ? 'Pending' : 'All Ready'}
              </span>
            </div>
            <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
              {((hrOperations.kpis?.awaiting_activation ?? 0) + (hrOperations.kpis?.mfa_pending ?? 0)).toLocaleString()}
            </div>
            <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">
              {hrOperations.kpis?.awaiting_activation ?? 0} awaiting activation · {hrOperations.kpis?.mfa_pending ?? 0} setup/2FA · {hrOperations.kpis?.active_vouchers ?? 0} vouchers
            </div>
          </BentoCard>

          <BentoCard accent="info" icon={RefreshCw} class="space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Cycle Rollover &amp; Gaps</span>
              <span class={`rounded-full border px-2 py-0.5 font-mono text-xs font-bold ${(hrOperations.kpis?.needs_rollover ?? 0) + (hrOperations.kpis?.academic_gaps ?? 0) > 0 ? 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300' : 'border-pine-border bg-pine-soft text-pine'}`}>
                {hrOperations.cycle_summary?.status === 'ready' ? 'Current' : 'Review'}
              </span>
            </div>
            <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
              {((hrOperations.kpis?.needs_rollover ?? 0) + (hrOperations.kpis?.academic_gaps ?? 0)).toLocaleString()}
            </div>
            <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">
              {hrOperations.kpis?.needs_rollover ?? 0} need rollover · {hrOperations.kpis?.academic_gaps ?? 0} missing/conflict roles
            </div>
          </BentoCard>

          <BentoCard accent="success" icon={Activity} class="space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Live Staff Presence</span>
              <span class="rounded-full border border-pine-border bg-pine-soft px-2 py-0.5 font-mono text-xs font-bold text-pine">
                Online
              </span>
            </div>
            <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-pine sm:text-3xl">
              {(hrOperations.kpis?.online_staff ?? 0).toLocaleString()}
            </div>
            <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">
              {hrOperations.kpis?.recent_staff ?? 0} recently active in past 30m
            </div>
          </BentoCard>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
          <BentoCard accent="warning" icon={ShieldCheck} class="space-y-3 p-4 sm:p-5 lg:col-span-7">
            <div class="flex items-center justify-between gap-2">
              <div>
                <h2 class="text-sm font-bold text-foreground">Staffing &amp; Access Attention Queue</h2>
                <p class="text-xs text-muted-foreground">Unassigned academic positions, rollover tasks, and incomplete onboarding</p>
              </div>
              <Link href="/staff/personnel" class="font-mono text-xs font-bold text-primary hover:underline">
                Open Personnel &rarr;
              </Link>
            </div>

            {#if (hrOperations.attention_items ?? []).length > 0}
              <ul class="divide-y divide-border/60 border-t border-border/60">
                {#each hrOperations.attention_items as item (item.key + item.issue)}
                  <li class="flex flex-wrap items-center justify-between gap-2 py-2.5 first:pt-2 last:pb-0">
                    <div class="min-w-0 flex-1">
                      <div class="flex items-center gap-2">
                        <span class="truncate text-xs font-bold text-foreground">{item.name}</span>
                        {#if item.scope_code}
                          <Badge variant="outline">{item.scope_code}</Badge>
                        {/if}
                      </div>
                      <p class="text-xs text-muted-foreground">{item.role} &middot; {item.issue}</p>
                    </div>
                    <span class={`rounded border px-2 py-0.5 font-mono text-xs font-semibold ${badgeClassForSeverity(item.severity)}`}>
                      {item.severity}
                    </span>
                  </li>
                {/each}
              </ul>
            {:else}
              <p class="rounded-lg border border-dashed border-border bg-muted/20 py-8 text-center text-xs text-muted-foreground">
                All staff accounts and academic assignments are active and covered.
              </p>
            {/if}
          </BentoCard>

          <div class="space-y-4 lg:col-span-5">
            <BentoCard accent="info" icon={Building2} class="space-y-3 p-4 sm:p-5">
              <div>
                <h2 class="text-sm font-bold text-foreground">Staff Headcount by Office &amp; Live Sessions</h2>
                <p class="text-xs text-muted-foreground">Active institutional roster distribution</p>
              </div>
              <div class="space-y-2 border-t border-border/60 pt-2.5 font-mono text-xs">
                {#each hrOperations.office_distribution ?? [] as row (row.key)}
                  {@const total = Math.max(1, hrOperations.kpis?.total_staff ?? 1)}
                  <div class="space-y-1">
                    <div class="flex items-center justify-between">
                      <span class="font-sans font-semibold text-foreground">{row.label}</span>
                      <span class="font-bold tabular-nums">{row.count}</span>
                    </div>
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                      <div class="h-full rounded-full bg-pine" style={`width: ${Math.min(100, Math.round((row.count / total) * 100))}%`}></div>
                    </div>
                  </div>
                {/each}
              </div>

              {#if (hrOperations.online_sessions ?? []).length > 0}
                <div class="border-t border-border/60 pt-2.5">
                  <div class="mb-2 flex items-center justify-between font-mono text-xs">
                    <span class="font-bold uppercase text-muted-foreground">Active Sessions</span>
                    <Link href="/staff/logs" class="font-bold text-primary hover:underline">Presence Monitor &rarr;</Link>
                  </div>
                  <ul class="space-y-1.5 text-xs">
                    {#each hrOperations.online_sessions.slice(0, 4) as sess (sess.name + sess.last_active_human)}
                      <li class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-2 truncate">
                          <span class={`size-2 shrink-0 rounded-full ${sess.status === 'online' ? 'bg-pine' : 'bg-amber-500'}`}></span>
                          <span class="truncate font-medium text-foreground">{sess.name}</span>
                        </span>
                        <span class="shrink-0 font-mono text-xs text-muted-foreground">{sess.last_active_human}</span>
                      </li>
                    {/each}
                  </ul>
                </div>
              {/if}
            </BentoCard>

            {#if scopedConfigChecks.length > 0}
              {@render configReadinessCard('Staffing Readiness', 'Cycle coverage and personnel governance checks', scopedConfigChecks, '/staff/personnel', 'Open Personnel ->')}
            {/if}
          </div>
        </div>
      </section>
    {:else if isSuperAdmin && setupReadiness}
      <!-- Institutional Admin (MIS Superadmin) Configuration & Governance Console -->
      <section class="space-y-4" data-tour="operations-setup-readiness" data-tour-spotlight>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <BentoCard accent="success" icon={ShieldCheck} class="space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Setup Readiness</span>
              <span class="rounded-full border border-pine-border bg-pine-soft px-2 py-0.5 font-mono text-xs font-bold text-pine">
                {setupReadiness.overall_percent ?? 0}%
              </span>
            </div>
            <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
              {setupReadiness.passed ?? 0} <span class="text-base font-normal text-muted-foreground">/ {setupReadiness.total ?? 0} gates</span>
            </div>
            <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
              <div class="h-full rounded-full bg-pine" style={`width: ${Math.min(100, setupReadiness.overall_percent ?? 0)}%`}></div>
            </div>
          </BentoCard>

          <BentoCard accent="primary" icon={Clock} class="space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Active Cycle</span>
              <span class="rounded-full border border-primary/20 bg-primary/10 px-2 py-0.5 font-mono text-xs font-bold text-primary">
                {cycleRoadmap?.progress_percent ?? 0}%
              </span>
            </div>
            <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
              Day {cycleRoadmap?.days_elapsed ?? 0} <span class="text-base font-normal text-muted-foreground">/ {cycleRoadmap?.days_total ?? 0}</span>
            </div>
            <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">
              {cycleRoadmap?.days_remaining ?? 0}d left · {setupReadiness.facility_health?.open_application_windows ?? 0} open intake window(s)
            </div>
          </BentoCard>

          <BentoCard accent="info" icon={Building2} class="space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Rooms &amp; Seats</span>
              <span class="rounded-full border border-border bg-muted px-2 py-0.5 font-mono text-xs font-bold text-foreground">
                Venues
              </span>
            </div>
            <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
              {(setupReadiness.facility_health?.active_exam_rooms ?? 0).toLocaleString()} rooms
            </div>
            <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">
              {(setupReadiness.facility_health?.seat_capacity ?? 0).toLocaleString()} seats configured
            </div>
          </BentoCard>

          <BentoCard accent="warning" icon={Users} class="space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Workforce &amp; Delegations</span>
              <span class="rounded-full border border-border bg-muted px-2 py-0.5 font-mono text-xs font-bold text-foreground">
                {hrOperations?.kpis?.online_staff ?? 0} online
              </span>
            </div>
            <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
              {(hrOperations?.kpis?.total_staff ?? 0).toLocaleString()} staff
            </div>
            <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">
              {setupReadiness.facility_health?.active_setup_delegations?.length ?? 0} delegations · {setupReadiness.supervisory_audit?.last_24_hours ?? 0} audits (24h)
            </div>
          </BentoCard>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
          <div class="space-y-4 lg:col-span-7">
            {@render configReadinessCard('Institutional Configuration Gates', 'Incomplete gates listed first across academic, testing, and staffing setup', scopedConfigChecks.slice(0, 8), '/setup', 'Full Setup Hub ->')}

            <BentoCard accent="neutral" icon={Compass} class="space-y-2.5 p-4 sm:p-5">
              <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-foreground">Active Setup Delegations</h2>
                <Link href="/staff/personnel" class="font-mono text-xs font-semibold text-primary hover:underline">Manage -&gt;</Link>
              </div>
              {#if (setupReadiness.facility_health?.active_setup_delegations ?? []).length > 0}
                <ul class="space-y-2 text-xs">
                  {#each setupReadiness.facility_health.active_setup_delegations as delegation (delegation.id)}
                    <li class="flex items-center justify-between gap-2 rounded-lg border border-border/60 bg-muted/25 px-3 py-2">
                      <span class="font-semibold text-foreground">{delegation.recipient?.name ?? 'Staff'}</span>
                      <span class="text-muted-foreground">{delegation.reason || 'Active setup delegation'}</span>
                    </li>
                  {/each}
                </ul>
              {:else}
                <p class="text-xs text-muted-foreground">No temporary setup delegations currently active.</p>
              {/if}
            </BentoCard>
          </div>

          <div class="space-y-4 lg:col-span-5">
            <BentoCard accent="primary" icon={Activity} class="space-y-3 p-4 sm:p-5">
              <div class="flex items-center justify-between gap-2">
                <div>
                  <h2 class="text-sm font-bold text-foreground">Institution Operations Snapshot</h2>
                  <p class="text-xs text-muted-foreground">Live cycle metrics across offices</p>
                </div>
                <Link href="/reports" class="font-mono text-xs font-bold text-primary hover:underline">Analytics &rarr;</Link>
              </div>
              <dl class="grid grid-cols-2 gap-3">
                <div class="rounded-lg border border-border/60 bg-muted/25 p-3">
                  <dt class="font-mono text-xs uppercase text-muted-foreground">Applications</dt>
                  <dd class="mt-0.5 font-mono text-xl font-bold tabular-nums text-foreground">{(registrar?.kpis?.total ?? 0).toLocaleString()}</dd>
                </div>
                <div class="rounded-lg border border-border/60 bg-muted/25 p-3">
                  <dt class="font-mono text-xs uppercase text-muted-foreground">Clearances</dt>
                  <dd class="mt-0.5 font-mono text-xl font-bold tabular-nums text-pine">{(registrar?.kpis?.admission_clearances_confirmed ?? 0).toLocaleString()}</dd>
                </div>
                <div class="rounded-lg border border-border/60 bg-muted/25 p-3">
                  <dt class="font-mono text-xs uppercase text-muted-foreground">Tested</dt>
                  <dd class="mt-0.5 font-mono text-xl font-bold tabular-nums text-foreground">{(guidance?.kpis?.candidates_tested ?? 0).toLocaleString()}</dd>
                </div>
                <div class="rounded-lg border border-border/60 bg-muted/25 p-3">
                  <dt class="font-mono text-xs uppercase text-muted-foreground">Staff Alerts</dt>
                  <dd class="mt-0.5 font-mono text-xl font-bold tabular-nums text-foreground">{(hrOperations?.attention_items?.length ?? 0).toLocaleString()}</dd>
                </div>
              </dl>
            </BentoCard>

            <BentoCard accent="neutral" icon={FileWarning} class="space-y-3 p-4 sm:p-5">
              <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-foreground">Supervisory Audit Pulse</h2>
                <Link href="/staff/logs" class="font-mono text-xs font-bold text-primary hover:underline">Audit Explorer &rarr;</Link>
              </div>
              <ul class="divide-y divide-border/60 text-xs">
                {#each (setupReadiness.supervisory_audit?.recent_events ?? []).slice(0, 5) as ev (ev.id)}
                  <li class="flex items-center justify-between gap-2 py-2 first:pt-0 last:pb-0">
                    <span class="truncate font-mono font-medium text-foreground">{ev.event_type}</span>
                    <span class="shrink-0 font-mono text-muted-foreground">{formatRelative(ev.created_at)}</span>
                  </li>
                {:else}
                  <li class="py-4 text-center text-muted-foreground">No recent institutional events.</li>
                {/each}
              </ul>
            </BentoCard>
          </div>
        </div>
      </section>
    {:else if isAcademicLeader && programHead}
      <section class="space-y-4" data-tour="operations-program-quota" data-tour-spotlight>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <BentoCard accent="success" icon={Target} class="space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">
                {isDeanLeader ? 'Department Quota' : 'Program Quota'}
              </span>
              <span class="rounded-full border border-pine-border bg-pine-soft px-2 py-0.5 font-mono text-xs font-bold text-pine">
                {programHead.percentage ?? 0}% Filled
              </span>
            </div>
            <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
              {(programHead.allocated ?? 0).toLocaleString()} <span class="text-base font-normal text-muted-foreground">/ {(programHead.quota ?? 0).toLocaleString()}</span>
            </div>
            <div class="border-t border-border pt-1.5 font-mono text-xs text-muted-foreground">
              {(programHead.open_slots ?? Math.max(0, (programHead.quota ?? 0) - (programHead.allocated ?? 0))).toLocaleString()} open slots remaining
            </div>
          </BentoCard>

          <BentoCard accent="primary" icon={Users} class="space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">1st-Choice Demand</span>
              <span class="rounded-full border border-crimson-border bg-crimson-soft px-2 py-0.5 font-mono text-xs font-bold text-crimson">
                Primary
              </span>
            </div>
            <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
              {(programHead.potential_candidates ?? 0).toLocaleString()}
            </div>
            <div class="border-t border-border pt-1.5 font-mono text-xs text-muted-foreground">
              {(programHead.all_choice_candidates ?? programHead.potential_candidates ?? 0).toLocaleString()} total 1st or 2nd preferences
            </div>
          </BentoCard>

          <BentoCard accent="success" icon={GraduationCap} class="space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Advising &amp; Tested Pool</span>
              <span class="rounded-full border border-pine-border bg-pine-soft px-2 py-0.5 font-mono text-xs font-bold text-pine">
                Exam Present
              </span>
            </div>
            <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-pine sm:text-3xl">
              {(programHead.advising_pool ?? 0).toLocaleString()}
            </div>
            <div class="border-t border-border pt-1.5 font-mono text-xs text-muted-foreground">
              {(programHead.cleared_candidates ?? 0).toLocaleString()} confirmed clearances
            </div>
          </BentoCard>

          <BentoCard accent="warning" icon={FileWarning} class="space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Open Follow-ups</span>
              <span class={`rounded-full border px-2 py-0.5 font-mono text-xs font-bold ${(programHead.pending_follow_ups ?? 0) > 0 ? 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300' : 'border-border bg-muted text-muted-foreground'}`}>
                {(programHead.pending_follow_ups ?? 0) > 0 ? 'Action Needed' : 'All Clear'}
              </span>
            </div>
            <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
              {(programHead.pending_follow_ups ?? 0).toLocaleString()}
            </div>
            <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">
              Targeted referrals &amp; interview cases
            </div>
          </BentoCard>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
          <BentoCard accent="primary" icon={Target} class="space-y-3 p-4 sm:p-5 lg:col-span-8">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h2 class="text-sm font-bold text-foreground">
                  {isDeanLeader ? `${programHead.department_code ?? 'Department'} Programs — Quota & Placement` : `${programHead.program_code ?? 'Program'} — Quota & Placement`}
                </h2>
                <p class="text-xs text-muted-foreground">Clean seat fill status and 1st-choice demand</p>
              </div>
              <Link href="/reports" class="font-mono text-xs font-bold text-primary hover:underline">Analytics &rarr;</Link>
            </div>
            <CleanQuotaList programs={scopedPrograms} limit={12} showOpenLink={true} showDeptBadge={false} />
          </BentoCard>

          <div class="space-y-4 lg:col-span-4">
            {#if (programHead.config_readiness ?? []).length > 0}
              <BentoCard accent="neutral" icon={SlidersHorizontal} class="space-y-3 p-4 sm:p-5">
                <h2 class="text-sm font-bold text-foreground">Program Configuration Readiness</h2>
                <ul class="divide-y divide-border/60 border-t border-border/60 text-xs">
                  {#each programHead.config_readiness as item (item.key)}
                    <li class="flex items-start justify-between gap-2 py-2.5 first:pt-2 last:pb-0">
                      <div class="min-w-0">
                        <div class="flex items-center gap-1.5 font-semibold text-foreground">
                          <CheckCircle2 class={`size-3.5 shrink-0 ${item.passed ? 'text-pine' : 'text-amber-500'}`} />
                          <span>{item.label}</span>
                        </div>
                        <p class="pl-5 text-muted-foreground">{item.detail}</p>
                      </div>
                      <Link href={item.href} class="shrink-0 font-mono font-bold text-primary hover:underline">Open &rarr;</Link>
                    </li>
                  {/each}
                </ul>
              </BentoCard>
            {/if}

            <BentoCard accent="neutral" icon={Compass} class="space-y-2.5 p-4 sm:p-5">
              <h2 class="text-sm font-bold text-foreground">Workspaces</h2>
              <div class="space-y-2 text-xs">
                <Link href={primaryProgramHref} class="flex items-center justify-between rounded-lg border border-border/60 bg-muted/30 px-3 py-2.5 font-semibold text-foreground hover:border-primary/40">
                  <span>{isDeanLeader ? 'My Programs Selection' : `${programHead.program_code ?? 'My'} Program Workspace`}</span>
                  <span class="font-mono text-primary">&rarr;</span>
                </Link>
                <Link href="/setup/quotas" class="flex items-center justify-between rounded-lg border border-border/60 bg-muted/30 px-3 py-2.5 font-semibold text-foreground hover:border-primary/40">
                  <span>Program Quotas</span>
                  <span class="font-mono text-primary">&rarr;</span>
                </Link>
                {#if canOpenMessages}
                  <Link href="/communications/messages" class="flex items-center justify-between rounded-lg border border-border/60 bg-muted/30 px-3 py-2.5 font-semibold text-foreground hover:border-primary/40">
                    <span>Case &amp; Office Messages</span>
                    <span class="font-mono text-primary">&rarr;</span>
                  </Link>
                {/if}
              </div>
            </BentoCard>
          </div>
        </div>
      </section>
    {:else if isGuidanceRole && guidance}
      <!-- Guidance Operational Cockpit -->
      <section class="space-y-4" data-tour="operations-guidance-focus" data-tour-spotlight>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <BentoCard accent="primary" icon={CalendarCheck2} class="flex flex-col justify-between space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Release Day Advising</span>
              <span class="rounded-full border border-primary/20 bg-primary/10 px-2 py-0.5 font-mono text-xs font-bold text-primary">Today</span>
            </div>
            <div>
              <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
                {(guidance.kpis?.today_release_appointments ?? 0).toLocaleString()}
              </div>
              <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">
                {(guidance.kpis?.pending_advising_qualifiers ?? 0).toLocaleString()} examinees awaiting advising
              </div>
            </div>
            {#if canConsultationDecide}
              <Link href="/consultation" class="inline-flex items-center gap-1 font-mono text-xs font-bold text-primary hover:underline">Enter Board &rarr;</Link>
            {/if}
          </BentoCard>

          <BentoCard accent="warning" icon={ClipboardCheck} class="flex flex-col justify-between space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Score Finalization</span>
              <span class={`rounded-full border px-2 py-0.5 font-mono text-xs font-bold ${(guidance.kpis?.pending_scoring ?? 0) > 0 ? 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300' : 'border-border bg-muted text-muted-foreground'}`}>
                {(guidance.kpis?.pending_scoring ?? 0) > 0 ? 'Review Needed' : 'Complete'}
              </span>
            </div>
            <div>
              <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
                {(guidance.kpis?.pending_scoring ?? 0).toLocaleString()}
              </div>
              <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">Sessions awaiting score review &amp; lock</div>
            </div>
            {#if canManualScoring}
              <Link href="/scoring" class="inline-flex items-center gap-1 font-mono text-xs font-bold text-primary hover:underline">Finalize Scores &rarr;</Link>
            {/if}
          </BentoCard>

          <BentoCard accent="warning" icon={UserCheck} class="flex flex-col justify-between space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Academic Referrals</span>
              <span class={`rounded-full border px-2 py-0.5 font-mono text-xs font-bold ${(guidance.kpis?.pending_referrals ?? 0) > 0 ? 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300' : 'border-border bg-muted text-muted-foreground'}`}>
                {(guidance.kpis?.pending_referrals ?? 0) > 0 ? 'Follow-ups' : 'Clear'}
              </span>
            </div>
            <div>
              <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
                {(guidance.kpis?.pending_referrals ?? 0).toLocaleString()}
              </div>
              <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">Departmental reviews &amp; interview cases</div>
            </div>
            {#if canViewAdmissions}
              <Link href="/admissions" class="inline-flex items-center gap-1 font-mono text-xs font-bold text-primary hover:underline">Triage Referrals &rarr;</Link>
            {/if}
          </BentoCard>

          <BentoCard accent="info" icon={MessageSquareDot} class="flex flex-col justify-between space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Applicant Inquiries</span>
              <span class={`rounded-full border px-2 py-0.5 font-mono text-xs font-bold ${(guidance.kpis?.open_inquiries ?? 0) > 0 ? 'border-info/30 bg-info/10 text-info' : 'border-border bg-muted text-muted-foreground'}`}>
                {(guidance.kpis?.open_inquiries ?? 0) > 0 ? 'Active' : 'All Clear'}
              </span>
            </div>
            <div>
              <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
                {(guidance.kpis?.open_inquiries ?? 0).toLocaleString()}
              </div>
              <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">Direct candidate counseling communications</div>
            </div>
            {#if canOpenMessages}
              <Link href="/communications/messages" class="inline-flex items-center gap-1 font-mono text-xs font-bold text-primary hover:underline">Open Inbox &rarr;</Link>
            {/if}
          </BentoCard>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
          <BentoCard accent="primary" icon={Target} class="space-y-3 p-4 sm:p-5 lg:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h2 class="text-sm font-bold text-foreground">Campus Program Quotas &amp; Advising Radar</h2>
                <p class="text-xs text-muted-foreground">Live capacity indicators for Release Day course placement</p>
              </div>
              {#if canViewReports}
                <Link href="/reports" class="font-mono text-xs font-bold text-primary hover:underline">Open All in Analytics &rarr;</Link>
              {/if}
            </div>
            <CleanQuotaList programs={scopedPrograms} {deptOptions} {canFilterDept} bind:selectedDept limit={5} />
          </BentoCard>

          <div class="space-y-4 lg:col-span-5">
            <BentoCard accent="info" icon={TrendingUp} class="space-y-3 p-4 sm:p-5">
              <div class="flex items-center justify-between gap-2">
                <div>
                  <h2 class="text-sm font-bold text-foreground">Assessment Progression</h2>
                  <p class="text-xs text-muted-foreground">Examinee conversion across phases</p>
                </div>
                {#if canExamSchedule}
                  <Link href="/exams/sessions" class="font-mono text-xs font-bold text-primary hover:underline">Sessions &rarr;</Link>
                {/if}
              </div>
              <dl class="grid grid-cols-2 gap-2.5">
                <div class="rounded-lg border border-border/50 bg-muted/20 p-2.5">
                  <dt class="font-mono text-xs uppercase text-muted-foreground">Registered Applicants</dt>
                  <dd class="mt-0.5 text-lg font-bold tabular-nums text-foreground">{(cycleRoadmap?.velocity?.total_applications ?? 0).toLocaleString()}</dd>
                </div>
                <div class="rounded-lg border border-border/50 bg-muted/20 p-2.5">
                  <dt class="font-mono text-xs uppercase text-muted-foreground">Examinees Tested</dt>
                  <dd class="mt-0.5 text-lg font-bold tabular-nums text-foreground">{(guidance.kpis?.candidates_tested ?? 0).toLocaleString()}</dd>
                </div>
                <div class="rounded-lg border border-border/50 bg-muted/20 p-2.5">
                  <dt class="font-mono text-xs uppercase text-muted-foreground">Sessions Completed</dt>
                  <dd class="mt-0.5 text-lg font-bold tabular-nums text-foreground">{(guidance.kpis?.completed_sessions ?? 0).toLocaleString()}</dd>
                </div>
                <div class="rounded-lg border border-border/50 bg-muted/20 p-2.5">
                  <dt class="font-mono text-xs uppercase text-muted-foreground">Reserved program places</dt>
                  <dd class="mt-0.5 text-lg font-bold tabular-nums text-foreground">{placementSummary ? placementSummary.placed.toLocaleString() : '—'}</dd>
                </div>
              </dl>
            </BentoCard>

            {#if scopedConfigChecks.length > 0}
              {@render configReadinessCard('Guidance Configuration & Venues', 'Rooms, exam prep, benchmarks, and templates', scopedConfigChecks)}
            {/if}
          </div>
        </div>
      </section>
    {:else if isRegistrarRole && registrar}
      <!-- Registrar Operational Cockpit -->
      <section class="space-y-4" data-tour="operations-registrar-focus" data-tour-spotlight>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <BentoCard accent="info" icon={Inbox} class="flex flex-col justify-between space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">
                {directToExam ? 'Direct-to-Exam · Doc Check' : 'Pending Review'}
              </span>
              <span class="rounded-full border border-info/30 bg-info/10 px-2 py-0.5 font-mono text-xs font-bold text-info">
                {directToExam ? 'Auto-Eligible' : 'Inbox'}
              </span>
            </div>
            <div>
              <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
                {pendingOrDocQueueCount.toLocaleString()}
              </div>
              <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">
                {directToExam
                  ? 'Exam-eligible · awaiting doc verification'
                  : 'Applications awaiting document verification'}
              </div>
            </div>
            <Link href="/admissions" class="inline-flex items-center gap-1 font-mono text-xs font-bold text-primary hover:underline">
              {directToExam ? 'Verify Documents' : 'Start Review'} &rarr;
            </Link>
          </BentoCard>

          <BentoCard accent="warning" icon={FileWarning} class="flex flex-col justify-between space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">In Review &amp; Deficiencies</span>
              <span class="rounded-full border border-amber-500/20 bg-amber-500/10 px-2 py-0.5 font-mono text-xs font-bold text-amber-700 dark:text-amber-300">
                Action
              </span>
            </div>
            <div>
              <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
                {(registrar.kpis?.in_pipeline ?? 0).toLocaleString()}
              </div>
              <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">
                In verification pipeline or returning corrections
              </div>
            </div>
            <Link href="/admissions?status=needs_correction" class="inline-flex items-center gap-1 font-mono text-xs font-bold text-primary hover:underline">
              Review Deficiencies &rarr;
            </Link>
          </BentoCard>

          <BentoCard accent="success" icon={ShieldCheck} class="flex flex-col justify-between space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Confirmed Clearances</span>
              <span class="rounded-full border border-pine-border bg-pine-soft px-2 py-0.5 font-mono text-xs font-bold text-pine">
                Confirmed
              </span>
            </div>
            <div>
              <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-pine sm:text-3xl">
                {(registrar.kpis?.admission_clearances_confirmed ?? registrar.kpis?.completed ?? 0).toLocaleString()}
              </div>
              <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">
                Matriculation-ready confirmed admission records
              </div>
            </div>
            {#if canViewClearance}
              <Link href="/registrar/enrollment-eligibility" class="inline-flex items-center gap-1 font-mono text-xs font-bold text-primary hover:underline">
                Clearance Desk &rarr;
              </Link>
            {/if}
          </BentoCard>

          <BentoCard accent="neutral" icon={Archive} class="flex flex-col justify-between space-y-2 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
              <span class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Dismissed / Closed</span>
              <span class="rounded-full border border-border bg-muted px-2 py-0.5 font-mono text-xs font-bold text-muted-foreground">
                Terminal
              </span>
            </div>
            <div>
              <div class="font-mono text-2xl font-extrabold tracking-tight tabular-nums text-foreground sm:text-3xl">
                {(registrar.kpis?.dismissed ?? 0).toLocaleString()}
              </div>
              <div class="border-t border-border/50 pt-1.5 font-mono text-xs text-muted-foreground">
                Ineligible or withdrawn applicant records
              </div>
            </div>
            <Link href="/admissions?status=dismissed" class="inline-flex items-center gap-1 font-mono text-xs font-bold text-muted-foreground hover:underline">
              View Archive &rarr;
            </Link>
          </BentoCard>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
          <BentoCard accent="primary" icon={Target} class="space-y-3 p-4 sm:p-5 lg:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h2 class="text-sm font-bold text-foreground">Program Quota &amp; Admissions Demand</h2>
                <p class="text-xs text-muted-foreground">Active capacity fill and 1st-choice demand</p>
              </div>
              {#if canViewReports}
                <Link href="/reports" class="font-mono text-xs font-bold text-primary hover:underline">View Analytics &rarr;</Link>
              {/if}
            </div>
            <CleanQuotaList programs={scopedPrograms} {deptOptions} {canFilterDept} bind:selectedDept limit={5} />
          </BentoCard>

          <div class="space-y-4 lg:col-span-5">
            <BentoCard accent="primary" icon={TrendingUp} class="space-y-3 p-4 sm:p-5">
              <div class="flex items-center justify-between gap-2">
                <div>
                  <h2 class="text-sm font-bold text-foreground">Admissions Intake Pulse</h2>
                  <p class="text-xs text-muted-foreground">Current cycle registration velocity</p>
                </div>
                <Link href="/admissions" class="font-mono text-xs font-bold text-primary hover:underline">Registry &rarr;</Link>
              </div>
              <dl class="grid grid-cols-2 gap-3">
                <div class="rounded-lg border border-border/60 bg-muted/25 p-3">
                  <dt class="font-mono text-xs uppercase text-muted-foreground">Total Ingested</dt>
                  <dd class="mt-0.5 text-xl font-bold tabular-nums text-foreground">{(registrar.kpis?.total ?? 0).toLocaleString()}</dd>
                  <p class="mt-0.5 font-mono text-xs text-primary">+{cycleRoadmap?.velocity?.today_count ?? 0} today</p>
                </div>
                <div class="rounded-lg border border-border/60 bg-muted/25 p-3">
                  <dt class="font-mono text-xs uppercase text-muted-foreground">YoY Comparison</dt>
                  <dd class="mt-0.5 text-sm font-bold text-foreground">{registrar.kpis?.yoy_growth ?? 'No baseline'}</dd>
                </div>
              </dl>
            </BentoCard>

            {#if scopedConfigChecks.length > 0}
              {@render configReadinessCard('Registrar Configuration Readiness', 'Intake windows, requirements, policies, and announcements', scopedConfigChecks)}
            {/if}
          </div>
        </div>
      </section>
    {:else}
      <!-- Generic / Minimal Fallback Operations View -->
      {#if cycleRoadmap}
        {@const pct = Math.min(100, Math.max(0, cycleRoadmap.progress_percent ?? 0))}
        {@const testedCount = cycleRoadmap.milestones?.find((stage) => stage.key === 'examination')?.count ?? 0}
        {@const completedSessionCount = cycleRoadmap.milestones?.find((stage) => stage.key === 'scoring')?.count ?? 0}

        <section class="space-y-3" data-tour="operations-cycle-road-meter" data-tour-spotlight>
          <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <BentoCard accent="primary" icon={Clock} class="space-y-3 p-4 sm:p-5 lg:col-span-7">
              <div class="flex items-center justify-between gap-2">
                <div>
                  <h2 class="text-base font-bold text-foreground">Academic Cycle Progress</h2>
                  <p class="font-mono text-xs text-muted-foreground">{cycleRoadmap.cycle_label} &middot; {pct}% elapsed</p>
                </div>
                <span class="font-mono text-xs text-muted-foreground">Day {cycleRoadmap.days_elapsed} / {cycleRoadmap.days_total}</span>
              </div>
              <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                <div class="h-full rounded-full bg-primary" style={`width: ${pct}%`}></div>
              </div>
              <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                {#each (cycleRoadmap.milestones ?? []).slice(0, 4) as stage (stage.key)}
                  <div class="rounded-lg border border-border/60 bg-muted/25 p-2.5 text-xs">
                    <div class="font-mono font-bold text-foreground">{stage.step}. {stage.label}</div>
                    <div class="mt-0.5 truncate text-muted-foreground">{stage.metric}</div>
                  </div>
                {/each}
              </div>
            </BentoCard>

            <BentoCard accent="info" icon={Activity} class="space-y-3 p-4 sm:p-5 lg:col-span-5">
              <h2 class="text-sm font-bold text-foreground">Cycle Summary</h2>
              <dl class="grid grid-cols-2 gap-3">
                <div class="min-w-0">
                  <dt class="text-xs text-muted-foreground">Applications</dt>
                  <dd class="mt-0.5 text-xl font-bold tabular-nums text-foreground">{(cycleRoadmap.velocity?.total_applications ?? 0).toLocaleString()}</dd>
                </div>
                <div class="min-w-0">
                  <dt class="text-xs text-muted-foreground">Applicants tested</dt>
                  <dd class="mt-0.5 text-xl font-bold tabular-nums text-foreground">{testedCount.toLocaleString()}</dd>
                </div>
                <div class="min-w-0">
                  <dt class="text-xs text-muted-foreground">Exam sessions completed</dt>
                  <dd class="mt-0.5 text-xl font-bold tabular-nums text-foreground">{completedSessionCount.toLocaleString()}</dd>
                </div>
                <div class="min-w-0">
                  <dt class="text-xs text-muted-foreground">Reserved program places</dt>
                  <dd class="mt-0.5 text-xl font-bold tabular-nums text-foreground">{placementSummary ? placementSummary.placed.toLocaleString() : '—'}</dd>
                </div>
              </dl>
            </BentoCard>
          </div>
        </section>
      {/if}
    {/if}

    <section class="space-y-2.5" data-tour="operations-activity" data-tour-spotlight>
      <div class="flex items-center justify-between gap-2">
        <h2 class="text-sm font-bold text-foreground">Recent Activity Stream</h2>
        {#if canViewAuditLogs}
          <Link href="/staff/logs" class="shrink-0 font-mono text-xs font-bold text-primary hover:underline">Open Audit Log &rarr;</Link>
        {/if}
      </div>
      <BentoCard class="p-3 sm:p-4">
        {#if myActivity.length > 0}
          <div class="grid grid-cols-1 gap-2.5 md:grid-cols-2 lg:grid-cols-4">
            {#each myActivity.slice(0, 4) as entry (entry.id)}
              <div class="min-w-0 rounded-lg border border-border/60 bg-muted/25 p-3">
                <div class="flex items-start gap-2">
                  <Activity class="mt-0.5 size-3.5 shrink-0 text-primary" />
                  <p class="line-clamp-2 text-xs font-medium text-foreground">{entry.summary}</p>
                </div>
                <p class="mt-2 text-right font-mono text-xs text-muted-foreground">{formatRelative(entry.created_at)}</p>
              </div>
            {/each}
          </div>
        {:else}
          <p class="py-4 text-center text-xs text-muted-foreground">No recent activity recorded.</p>
        {/if}
      </BentoCard>
    </section>

    <XiamNpcDialog tourKey="staff-operations-dashboard" context={operationsContext} bind:open={tourOpen} />
  </div>
</StaffLayout>
