<script>
  import { ArrowDown, ArrowUp } from 'lucide-svelte';
  import { Button } from '@/Components/ui/button';

  let {
    options = [],
    sort = '',
    dir = 'desc',
    onchange = null,
    label = 'Sort',
    class: className = '',
  } = $props();
  let selectRef = $state(null);

  function handleSelectChange(event) {
    const nextSort = event.currentTarget.value;
    onchange?.({ sort: nextSort, dir });
  }

  function toggleDir() {
    const nextDir = dir === 'asc' ? 'desc' : 'asc';
    const currentSort = selectRef?.value || sort;
    onchange?.({ sort: currentSort, dir: nextDir });
  }
</script>

<div class="flex min-w-0 max-w-full flex-wrap items-center gap-1.5 {className}">
  <select
    bind:this={selectRef}
    aria-label={label}
    value={sort}
    onchange={handleSelectChange}
    class="min-h-[44px] min-w-0 max-w-full rounded-md border border-input bg-background px-2.5 text-xs font-medium text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
  >
    {#each options as option (option.value)}
      <option value={option.value}>⇅ {option.label}</option>
    {/each}
  </select>

  <Button
    type="button"
    variant="outline"
    size="sm"
    class="min-h-[44px] min-w-[44px] shrink-0 px-2.5 text-xs"
    onclick={toggleDir}
    aria-label={dir === 'asc' ? 'Sort ascending' : 'Sort descending'}
    title={dir === 'asc' ? 'Ascending' : 'Descending'}
  >
    {#if dir === 'asc'}
      <ArrowUp class="h-3.5 w-3.5 mr-1" />
      <span>Asc</span>
    {:else}
      <ArrowDown class="h-3.5 w-3.5 mr-1" />
      <span>Desc</span>
    {/if}
  </Button>
</div>
