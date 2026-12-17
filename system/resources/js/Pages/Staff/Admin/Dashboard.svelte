<script>
  import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
  import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
  import BentoCard from '@/Components/kit/BentoCard.svelte';
  import { Badge } from '@/Components/ui/badge';
  import { Button } from '@/Components/ui/button';
  import { Link } from '@inertiajs/svelte';
  import { Activity, Building2, Inbox, ShieldCheck, SlidersHorizontal, Target } from 'lucide-svelte';
  let { dashboard, staff } = $props();
  let collegeFilter = $state('All Colleges');
  const breadcrumbs = [{ label: 'Admin Office' }, { label: 'Executive Dashboard' }];
  const colleges = $derived(['All Colleges', ...new Set((dashboard?.quota_variance?.programs ?? []).map((row) => row.college))]);
  const programs = $derived((dashboard?.quota_variance?.programs ?? []).filter((row) => collegeFilter === 'All Colleges' || row.college === collegeFilter));
  const admissions = $derived(dashboard?.admissions?.kpis ?? {});
  const assessment = $derived(dashboard?.assessment?.kpis ?? {});
  const facilities = $derived(dashboard?.facility_health ?? {});
  const audit = $derived(dashboard?.supervisory_audit ?? {});
</script>

<svelte:head><title>Executive Dashboard - NEXIAM</title></svelte:head>

<StaffLayout {staff} {breadcrumbs}>
  <main class="mx-auto min-w-0 max-w-7xl space-y-6 p-4 sm:p-6">
    <PageHeaderBar title="Executive Command Center" description="Institutional admissions, assessment, capacity, and operational readiness at a glance." />
    <section class="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3" aria-label="Institutional overview">
      <BentoCard accent="primary" icon={Inbox} class="min-w-0 space-y-2 p-5">
        <div class="flex items-center justify-between gap-2">
          <p class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Campus Applications</p>
          <span class="rounded-full border border-primary/20 bg-primary/10 px-2 py-0.5 font-mono text-[10px] font-bold text-primary">Cycle Intake</span>
        </div>
        <p class="font-mono text-3xl font-extrabold tracking-tight tabular-nums text-foreground">{admissions.total ?? 0}</p>
        <p class="border-t border-border/60 pt-2 text-xs text-muted-foreground">{admissions.in_pipeline ?? 0} in pipeline · {admissions.yoy_growth ?? 'No comparison'}</p>
      </BentoCard>

      <BentoCard accent="success" icon={ShieldCheck} class="min-w-0 space-y-2 p-5">
        <div class="flex items-center justify-between gap-2">
          <p class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Confirmed Clearances</p>
          <span class="rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2 py-0.5 font-mono text-[10px] font-bold text-emerald-600 dark:text-emerald-400">Matriculation</span>
        </div>
        <p class="font-mono text-3xl font-extrabold tracking-tight tabular-nums text-emerald-600 dark:text-emerald-400">{admissions.admission_clearances_confirmed ?? 0}</p>
        <p class="border-t border-border/60 pt-2 text-xs text-muted-foreground">Confirmed admission clearance records</p>
      </BentoCard>

      <BentoCard accent="info" icon={Activity} class="min-w-0 space-y-2 p-5">
        <div class="flex items-center justify-between gap-2">
          <p class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Exam Attendance &amp; Scoring Throughput</p>
          <span class="rounded-full border border-sky-500/20 bg-sky-500/10 px-2 py-0.5 font-mono text-[10px] font-bold text-sky-600 dark:text-sky-400">Assessment</span>
        </div>
        <p class="font-mono text-3xl font-extrabold tracking-tight tabular-nums text-foreground">{assessment.attendance_rate ?? 0}%</p>
        <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted/90">
          <div class="h-full rounded-full bg-sky-500 transition-all duration-300" style="width: {Math.min(100, Math.max(0, Number(assessment.attendance_rate ?? 0)))}%"></div>
        </div>
        <p class="border-t border-border/60 pt-1.5 text-xs text-muted-foreground">{assessment.completed_sessions ?? 0} completed · {assessment.finalized_grading_sessions ?? 0} finalized</p>
      </BentoCard>

      <BentoCard accent="warning" icon={Building2} class="min-w-0 space-y-2 p-5">
        <div class="flex items-center justify-between gap-2">
          <p class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Active Rooms &amp; Seat Capacity</p>
          <span class="rounded-full border border-amber-500/20 bg-amber-500/10 px-2 py-0.5 font-mono text-[10px] font-bold text-amber-600 dark:text-amber-400">Facilities</span>
        </div>
        <p class="font-mono text-3xl font-extrabold tracking-tight tabular-nums text-foreground">{facilities.active_exam_rooms ?? 0} rooms</p>
        <p class="border-t border-border/60 pt-2 text-xs text-muted-foreground">{facilities.seat_capacity ?? 0} seats available</p>
      </BentoCard>

      <BentoCard accent="primary" icon={Target} class="min-w-0 p-5 md:col-span-2 xl:col-span-2">
        <h2 class="text-lg font-semibold text-foreground">Advisory Quota vs. Actual Committed Variance</h2>
        <div class="mt-3 flex min-w-0 flex-wrap gap-2" aria-label="Filter by college">
          {#each colleges as college}<Button variant={collegeFilter === college ? 'default' : 'outline'} size="sm" onclick={() => collegeFilter = college}>{college}</Button>{/each}
        </div>
        <div class="mt-4 min-w-0 overflow-x-auto rounded-lg border border-border/80 bg-card"><table class="w-full min-w-[600px] text-left text-sm"><thead class="border-b border-border/70 bg-muted/50"><tr><th class="p-3 font-semibold">Program</th><th class="p-3 font-semibold">College</th><th class="p-3 font-semibold">Planned Quota</th><th class="p-3 font-semibold">Committed</th><th class="p-3 font-semibold">Variance</th><th class="p-3 font-semibold">Status</th></tr></thead><tbody>{#each programs as row}<tr class="border-t border-border/60 hover:bg-muted/25"><td class="p-3 font-medium">{row.program}</td><td class="p-3">{row.college}</td><td class="p-3 tabular-nums">{row.planned_quota}</td><td class="p-3 tabular-nums">{row.actual_committed}</td><td class="p-3 font-mono tabular-nums">{row.variance > 0 ? `+${row.variance}` : row.variance}</td><td class="p-3"><Badge variant="outline">{row.badge}</Badge></td></tr>{:else}<tr><td class="p-4 text-muted-foreground" colspan="6">No active programs found.</td></tr>{/each}</tbody></table></div>
      </BentoCard>

      <BentoCard accent="neutral" icon={SlidersHorizontal} class="min-w-0 p-5">
        <h2 class="text-lg font-semibold text-foreground">Facility &amp; Setup Readiness</h2>
        <p class="mt-2 text-sm text-muted-foreground">{facilities.open_application_windows ?? 0} open application windows · {facilities.active_setup_delegations?.length ?? 0} active setup delegations</p>
        <div class="mt-4 flex min-w-0 flex-wrap gap-2"><Button variant="outline" asChild><Link href="/setup">Institutional Setup</Link></Button><Button variant="outline" asChild><Link href="/staff/personnel">Personnel</Link></Button><Button variant="outline" asChild><Link href="/staff/logs">Audit Logs</Link></Button></div>
        <ul class="mt-4 space-y-2 text-sm">{#each facilities.active_setup_delegations ?? [] as delegation}<li class="recessed-well rounded-lg p-3">{delegation.recipient?.name ?? 'Staff'} · delegated by {delegation.actor?.name ?? 'Admin'}</li>{:else}<li class="recessed-well rounded-lg p-3 text-muted-foreground">No active setup delegations.</li>{/each}</ul>
      </BentoCard>

      <BentoCard accent="neutral" icon={Activity} class="min-w-0 p-5">
        <h2 class="text-lg font-semibold text-foreground">Supervisory Accomplishment &amp; Audit Summary</h2>
        <dl class="mt-4 grid grid-cols-2 gap-3"><div class="recessed-well rounded-lg p-3"><dt class="text-xs text-muted-foreground">Last 24 hours</dt><dd class="mt-1 font-mono text-2xl font-bold tabular-nums">{audit.last_24_hours ?? 0}</dd></div><div class="recessed-well rounded-lg p-3"><dt class="text-xs text-muted-foreground">Last 7 days</dt><dd class="mt-1 font-mono text-2xl font-bold tabular-nums">{audit.last_7_days ?? 0}</dd></div></dl>
        <ul class="mt-4 space-y-2 text-sm">{#each audit.recent_events ?? [] as event}<li class="flex min-w-0 justify-between gap-2 border-b border-border/40 pb-1.5 last:border-b-0"><span class="min-w-0 truncate font-medium">{event.event_type}</span><span class="shrink-0 font-mono text-xs text-muted-foreground">{event.created_at ? new Date(event.created_at).toLocaleDateString() : ''}</span></li>{/each}</ul>
      </BentoCard>
    </section>
  </main>
</StaffLayout>
