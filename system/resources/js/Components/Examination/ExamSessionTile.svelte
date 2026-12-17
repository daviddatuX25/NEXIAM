<script>
  import { Clock, MapPin, Users, AlertCircle, ArrowUpRight } from 'lucide-svelte';
  import { Badge } from '@/Components/ui/badge';
  import { Link } from '@inertiajs/svelte';
  import { buttonVariants } from '@/Components/ui/button';
  import { cn } from '@/lib/utils.js';
  import { getSessionTimeRange } from '@/lib/exam-session-calendar.js';

  /**
   * @type {{
   *   session: Record<string, any>,
   *   selectable?: boolean,
   *   selected?: boolean,
   *   onToggle?: (session: any) => void,
   *   actionSnippet?: any,
   *   isPreview?: boolean,
   *   error?: string|null,
   *   sessionHref?: string|null,
   *   sessionLinkLabel?: string,
   *   sessionLinkSize?: string|null,
   *   onSessionNavigate?: (event: any) => void,
   *   statusLabel?: string|null,
   *   statusVariant?: string|null,
   * }}
   */
  let {
    session,
    selectable = false,
    selected = false,
    onToggle = null,
    actionSnippet = null,
    isPreview = false,
    error = null,
    sessionHref = null,
    sessionLinkLabel = 'View Session',
    sessionLinkSize = null,
    onSessionNavigate = null,
    statusLabel = null,
    statusVariant = null,
  } = $props();

  const timeRange = $derived(getSessionTimeRange(session));
  const code = $derived(session.code ?? 'PENDING-CODE');
  const roomName = $derived(session.room?.name ?? session.room_name ?? (session.room_id ? `Room #${session.room_id}` : 'Room TBD'));
  const buildingName = $derived(session.room?.building ?? session.building_name ?? '');
  const capacity = $derived(session.room?.capacity ?? session.capacity ?? null);
  const assignedCount = $derived(session.assigned_count ?? 0);
  const seatingMode = $derived(session.seating_mode ?? 'simple_capacity');
  const seatingModeLabel = $derived(seatingMode === 'assigned_seating' ? 'Assigned Seating' : 'Simple Capacity');
  const status = $derived(session.status ?? 'draft');
  const displayStatusVariant = $derived(statusVariant ?? getStatusVariant(status));
  const displayStatusLabel = $derived(statusLabel ?? getStatusLabel(status));
  const displayHref = $derived(sessionHref ?? `/exams/sessions/${session.id}`);

  function getStatusVariant(st) {
    if (st === 'draft') return 'secondary';
    if (st === 'published') return 'default';
    if (st === 'in_progress') return 'outline';
    if (st === 'completed') return 'default';
    if (st === 'cancelled') return 'destructive';
    return 'outline';
  }

  function getStatusLabel(st) {
    if (st === 'draft') return 'Draft';
    if (st === 'published') return 'Published';
    if (st === 'in_progress') return 'In Progress';
    if (st === 'completed') return 'Completed';
    if (st === 'cancelled') return 'Cancelled';
    return st?.toUpperCase() ?? 'DRAFT';
  }
</script>

<div
  class="group relative flex flex-col justify-between rounded-xl border bg-card p-4 transition-all hover:border-primary/50 hover:shadow-sm {selected ? 'border-primary ring-1 ring-primary/40 bg-primary/[0.02]' : 'border-border'} {error ? 'border-destructive/60 bg-destructive/5' : ''}"
  role="region"
  aria-label={`Session ${code}`}
>
  <div>
    {#if isPreview}
      <div class="space-y-1.5 border-b border-border/60 pb-3">
        <div class="flex min-w-0 items-center gap-1.5 text-xs font-semibold text-foreground">
          <Clock class="size-3.5 shrink-0 text-primary" />
          <span class="min-w-0 tabular-nums">{timeRange}</span>
        </div>
        <Badge variant="secondary" class="font-mono text-[9px] uppercase font-bold tracking-wider">
          Draft preview · not saved
        </Badge>
      </div>
    {:else}
      <div class="flex items-center justify-between gap-2 border-b border-border/60 pb-3">
        <div class="flex min-w-0 items-center gap-2">
          {#if selectable}
            <input
              type="checkbox"
              checked={selected}
              aria-label={`Select session ${code}`}
              onchange={() => onToggle?.(session)}
              class="border-border accent-primary size-4 rounded cursor-pointer shrink-0"
            />
          {/if}
          <div class="flex min-w-0 items-center gap-1.5 truncate text-xs font-semibold text-foreground">
            <Clock class="size-3.5 shrink-0 text-primary" />
            <span class="tabular-nums">{timeRange}</span>
          </div>
        </div>

        <Badge variant={displayStatusVariant} class="shrink-0 font-mono text-[10px] uppercase font-bold tracking-wider">
          {displayStatusLabel}
        </Badge>
      </div>
    {/if}
    <!-- Middle: Code, Venue, Capacity -->
    <div class="py-3 space-y-2">
      <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-2">
        <span class="min-w-0 truncate font-mono font-bold tracking-wide text-foreground {isPreview ? 'text-sm' : 'text-base'}">
          {code}
        </span>
        <div class="flex flex-wrap items-center gap-1.5">
          {#if session.booking_mode === 'open_for_reservation' && !isPreview}
            <span class="inline-flex shrink-0 items-center rounded-full border border-primary/30 bg-primary/10 px-2 py-0.5 text-[10px] font-semibold text-primary">
              Open for reservation
            </span>
          {/if}
          {#if session.auto_assign_enabled && !isPreview}
            <span class="inline-flex shrink-0 items-center gap-1 text-[10px] font-semibold text-emerald-600 dark:text-emerald-400">
              <span class="size-1.5 rounded-full bg-emerald-500"></span>
              Auto-assign
            </span>
          {/if}
        </div>
      </div>

      <div class="flex min-w-0 items-center gap-1.5 text-xs text-muted-foreground">
        <MapPin class="size-3.5 shrink-0 text-muted-foreground/70" />
        <span class="min-w-0 truncate font-medium text-foreground">{roomName}</span>
        {#if buildingName}
          <span class="shrink-0">·</span>
          <span class="min-w-0 truncate">{buildingName}</span>
        {/if}
      </div>

      {#if isPreview}
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 pt-1 text-[11px] text-muted-foreground">
          <Users class="size-3.5 shrink-0 text-muted-foreground/70" />
          <span>{capacity !== null ? `${capacity} candidates max` : 'Capacity pending'}</span>
          <span aria-hidden="true">·</span>
          <span class="font-medium">{seatingModeLabel}</span>
        </div>
      {:else}
        <div class="flex items-center justify-between gap-2 pt-1 text-xs text-muted-foreground">
          <div class="flex min-w-0 items-center gap-1.5">
            <Users class="size-3.5 shrink-0 text-muted-foreground/70" />
            <span>{assignedCount} / {capacity ?? '—'} {seatingMode === 'assigned_seating' ? 'seats' : 'candidates'}</span>
          </div>
          <span class="shrink-0 text-[11px] font-medium text-muted-foreground/80">
            {seatingModeLabel}
          </span>
        </div>
      {/if}

      <!-- Capacity bar if real session -->
      {#if !isPreview && capacity}
        {@const pct = Math.min(100, Math.round((assignedCount / capacity) * 100))}
        <div class="w-full bg-muted/60 h-1.5 rounded-full overflow-hidden mt-1">
          <div
            class="h-full rounded-full transition-all duration-300 {pct >= 100 ? 'bg-amber-500' : 'bg-primary'}"
            style={`width: ${pct}%`}
          ></div>
        </div>
      {/if}

      <!-- Error message callout if invalid -->
      {#if error}
        <div class="flex items-start gap-1.5 rounded-md bg-destructive/10 p-2 text-destructive text-xs mt-2">
          <AlertCircle class="size-3.5 shrink-0 mt-0.5" />
          <span class="font-medium">{error}</span>
        </div>
      {/if}
    </div>
  </div>

  <!-- Bottom: Actions -->
  {#if !isPreview}
    <div class="flex items-center justify-between gap-2 pt-3 border-t border-border/60 mt-1">
      <Link
        href={displayHref}
        onclick={onSessionNavigate}
        class={sessionLinkSize
          ? cn(
              buttonVariants({ variant: 'outline', size: sessionLinkSize }),
              'min-w-0 flex-1 shrink justify-center font-semibold motion-safe:hover:-translate-y-0.5 motion-safe:active:scale-[0.96] transition-transform',
            )
          : 'inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline'}
      >
        <span class:truncate={Boolean(sessionLinkSize)}>{sessionLinkLabel}</span>
        <ArrowUpRight class={sessionLinkSize ? 'size-4 shrink-0' : 'size-3'} />
      </Link>

      <div class="flex items-center gap-1">
        {#if actionSnippet}
          {@render actionSnippet(session)}
        {/if}
      </div>
    </div>
  {/if}
</div>
