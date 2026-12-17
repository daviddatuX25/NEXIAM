<script>
  import { CalendarDays, Table2, LayoutGrid } from 'lucide-svelte';

  /**
   * @type {{
   *   value?: string,
   *   options?: Array<{value: string, label: string}>,
   *   onchange?: (mode: string) => void
   * }}
   */
  let {
    value = 'calendar',
    options = [
      { value: 'calendar', label: 'Calendar' },
      { value: 'table', label: 'Table' },
      { value: 'cards', label: 'Cards' },
    ],
    onchange = null,
  } = $props();

  function selectMode(mode) {
    onchange?.(mode);
  }
</script>

<div
  class="inline-flex h-9 items-center rounded-md border border-border bg-muted/40 p-0.5 text-muted-foreground shadow-xs"
  role="group"
  aria-label="View layout"
>
  {#each options as opt}
    <button
      type="button"
      class="inline-flex h-7 items-center justify-center gap-1.5 rounded-[4px] px-2.5 text-xs font-medium transition-all {value === opt.value
        ? 'bg-background text-foreground shadow-xs font-semibold'
        : 'text-muted-foreground hover:text-foreground'}"
      aria-label={opt.label}
      title={opt.label}
      data-state={value === opt.value ? 'on' : 'off'}
      data-value={opt.value}
      onclick={() => selectMode(opt.value)}
    >
      {#if opt.value === 'calendar'}
        <CalendarDays class="h-3.5 w-3.5 pointer-events-none" />
      {:else if opt.value === 'table'}
        <Table2 class="h-3.5 w-3.5 pointer-events-none" />
      {:else if opt.value === 'cards'}
        <LayoutGrid class="h-3.5 w-3.5 pointer-events-none" />
      {/if}
      <span>{opt.label}</span>
    </button>
  {/each}
</div>
