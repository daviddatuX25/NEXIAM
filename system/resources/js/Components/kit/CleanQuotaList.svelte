<script>
  import { Badge } from '@/Components/ui/badge';
  import { Button } from '@/Components/ui/button';
  import { Link } from '@inertiajs/svelte';

  let {
    programs = [],
    deptOptions = [],
    canFilterDept = false,
    selectedDept = $bindable('ALL'),
    limit = 6,
    showOpenLink = false,
    showDeptBadge = true,
    emptyMessage = 'No active programs are available in this scope.',
  } = $props();

  const visiblePrograms = $derived(limit ? programs.slice(0, limit) : programs);

  function statusMeta(prog) {
    const quota = Number(prog.planned_quota ?? 0);
    const placed = Number(prog.course_placed ?? prog.actual_committed ?? 0);
    const over = Math.max(0, placed - quota);
    const open = Number(prog.open_slots ?? Math.max(0, quota - placed));
    if (quota > 0 && over > 0) {
      return {
        label: `Over +${over}`,
        barClass: 'bg-destructive',
        badgeClass: 'border-destructive/40 bg-destructive/10 text-destructive',
      };
    }
    if (quota > 0 && placed === quota) {
      return {
        label: 'Full',
        barClass: 'bg-pine',
        badgeClass: 'border-pine-border bg-pine-soft text-pine',
      };
    }
    if (quota > 0 && placed / quota >= 0.85) {
      return {
        label: `${open} open`,
        barClass: 'bg-amber-500',
        badgeClass: 'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300',
      };
    }
    return {
      label: `${open} open`,
      barClass: 'bg-pine',
      badgeClass: 'border-border bg-muted text-muted-foreground',
    };
  }
</script>

{#if canFilterDept}
  <div class="flex flex-wrap items-center gap-1.5 border-t border-border/60 pt-2.5" aria-label="Filter by college">
    <span class="mr-1 font-mono text-xs font-semibold uppercase text-muted-foreground">College</span>
    <Button size="sm" variant={selectedDept === 'ALL' ? 'default' : 'outline'} onclick={() => (selectedDept = 'ALL')}>
      All
    </Button>
    {#each deptOptions as dept (dept.code)}
      <Button size="sm" variant={selectedDept === dept.code ? 'default' : 'outline'} onclick={() => (selectedDept = dept.code)}>
        {dept.code}
      </Button>
    {/each}
  </div>
{/if}

<div class="divide-y divide-border/60 border-t border-border/60">
  {#if visiblePrograms.length > 0}
    {#each visiblePrograms as prog (prog.code)}
      {@const placed = Number(prog.course_placed ?? prog.actual_committed ?? 0)}
      {@const quota = Number(prog.planned_quota ?? 0)}
      {@const pct = Math.min(100, Math.max(0, Number(prog.utilization_percent ?? 0)))}
      {@const meta = statusMeta(prog)}
      <div class="space-y-1.5 py-2.5 first:pt-2 last:pb-1">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex min-w-0 items-center gap-2">
            <span class="shrink-0 rounded border border-pine-border bg-pine-soft px-1.5 py-0.5 font-mono text-xs font-bold text-pine">
              {prog.code}
            </span>
            <span class="truncate text-xs font-semibold text-foreground">{prog.name}</span>
            {#if showDeptBadge && prog.department_code}
              <Badge variant="outline">{prog.department_code}</Badge>
            {/if}
          </div>

          <div class="flex shrink-0 items-center gap-2 font-mono text-xs tabular-nums">
            <span class="font-bold text-foreground">{placed}/{quota}</span>
            <span class="text-muted-foreground">{prog.first_choice_demand ?? 0} 1st-ch</span>
            <span class={`rounded border px-1.5 py-0.5 text-xs font-semibold ${meta.badgeClass}`}>
              {meta.label}
            </span>
            {#if showOpenLink}
              <Link
                href={`/staff/programs/${prog.code}`}
                class="rounded-md border border-crimson-border bg-crimson-soft px-2 py-0.5 font-semibold text-crimson transition-colors hover:bg-crimson hover:text-crimson-foreground"
              >
                Open &rarr;
              </Link>
            {/if}
          </div>
        </div>

        <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted" aria-label="{prog.code} seat fill">
          <div class={`h-full rounded-full transition-all duration-300 ${meta.barClass}`} style={`width: ${pct}%`}></div>
        </div>
      </div>
    {/each}
  {:else}
    <p class="py-6 text-center text-xs text-muted-foreground">{emptyMessage}</p>
  {/if}
</div>
