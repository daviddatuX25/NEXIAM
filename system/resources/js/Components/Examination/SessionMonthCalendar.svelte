<script>
  import { getMonthGrid } from '@/lib/exam-session-calendar.js';
  import { ChevronLeft, ChevronRight } from 'lucide-svelte';

  /**
   * @type {{
   *   groups: Array<{date: string, sessionCount: number}>,
   *   selectedDate: string|null,
   *   month: string,
   *   onSelectDate: (date: string) => void,
   *   onMonthChange?: (month: string) => void,
   * }}
   */
  let { groups = [], selectedDate = null, month, onSelectDate, onMonthChange = null } = $props();
  const cells = $derived(getMonthGrid(month));
  const monthLabel = $derived(new Date(`${month}-15T12:00:00`).toLocaleDateString(undefined, { month: 'long', year: 'numeric' }));
  const undatedGroup = $derived(groups.find((group) => group.date === 'undated') ?? null);

  function shiftMonth(amount) {
    const [year, monthNumber] = month.split('-').map(Number);
    const next = new Date(year, monthNumber - 1 + amount, 1, 12);
    onMonthChange?.(`${next.getFullYear()}-${String(next.getMonth() + 1).padStart(2, '0')}`);
  }
</script>

<div class="rounded-xl border border-border bg-card p-3 sm:p-4" aria-label="Session Month Calendar">
  <div class="mb-3 flex items-center justify-between gap-2">
    <button type="button" class="inline-flex size-10 items-center justify-center rounded-lg border border-border hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" aria-label="Previous month" onclick={() => shiftMonth(-1)}><ChevronLeft class="size-4" /></button>
    <h3 class="text-sm font-bold text-foreground" aria-live="polite">{monthLabel}</h3>
    <button type="button" class="inline-flex size-10 items-center justify-center rounded-lg border border-border hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" aria-label="Next month" onclick={() => shiftMonth(1)}><ChevronRight class="size-4" /></button>
  </div>
  <div class="grid grid-cols-7 text-center text-xs font-semibold text-muted-foreground" aria-hidden="true">
    {#each ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as weekday}
      <span class="py-2">{weekday}</span>
    {/each}
  </div>
  <div class="grid grid-cols-7 gap-1" role="grid" aria-label={monthLabel}>
    {#each cells as cell (cell.date)}
      {@const dateGroup = groups.find((group) => group.date === cell.date)}
      {@const isSelected = selectedDate === cell.date}
      <button type="button" role="gridcell" aria-label={`${cell.accessibleLabel}${dateGroup ? `, ${dateGroup.sessionCount} ${dateGroup.sessionCount === 1 ? 'session' : 'sessions'}` : ', no sessions'}`} aria-selected={isSelected} class="relative flex min-h-11 flex-col items-center justify-center rounded-lg text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring {cell.inMonth ? 'text-foreground' : 'text-muted-foreground/50'} {isSelected ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'}" onclick={() => onSelectDate(cell.date)}>
        <span>{cell.day}</span>
        {#if dateGroup}<span class="mt-0.5 size-1.5 rounded-full {isSelected ? 'bg-primary-foreground' : 'bg-primary'}" aria-hidden="true"></span>{/if}
      </button>
    {/each}
  </div>
  {#if undatedGroup}
    <button type="button" class="mt-3 w-full rounded-lg border border-dashed border-border p-3 text-left text-sm hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" aria-pressed={selectedDate === 'undated'} onclick={() => onSelectDate('undated')}>
      Undated sessions ({undatedGroup.sessionCount})
    </button>
  {/if}
</div>
