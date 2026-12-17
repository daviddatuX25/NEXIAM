<script>
  /**
   * Responsive filter toolbar (legacy Applications / Users / Exam Scheduling).
   *
   * - Search remains visible; controls wrap within their actual workspace.
   * - Extra filters: inline in a wide container, compact panel otherwise.
   * - Touch targets retain a 44px minimum in both layouts.
   *
   * Presentational only — parent owns filter state and apply/debounce.
   */
  import { Search, Filter, ChevronDown } from 'lucide-svelte';
  import { Input } from '@/Components/ui/input';
  import * as Popover from '@/Components/ui/popover';
  import SortDropdown from '@/Components/kit/SortDropdown.svelte';

  let {
    search = $bindable(''),
    searchValue = '',
    searchPlaceholder = 'Search…',
    searchLabel = '',
    inputId = '',
    onSearchInput = null,
    onSearchSubmit = null,
    onSearchClear = null,
    filters = null,
    actions = null,
    sortOptions = [],
    sortValue = '',
    sortDir = 'desc',
    onSortChange = null,
    sortSlot = null,
    mobileFilterCount = 0,
    /** Snippet: desktop filter controls (status, season, dates, …) */
    desktopFilters = null,
    /** Snippet: mobile panel body (same controls, stacked, full width) */
    mobileFilters = null,
    searchSuggestions = null,
    comboboxProps = {},
    onkeydown = null,
    class: className = '',
  } = $props();

  $effect(() => {
    if (searchValue && !search) {
      search = searchValue;
    }
  });
  const resolvedId = inputId || ('filter-search-' + Math.random().toString(36).slice(2, 8));

  let filtersOpen = $state(false);
</script>

<div class="@container/filter-toolbar min-w-0 flex flex-col gap-3 {className}">
  <div class="flex min-w-0 flex-wrap items-end gap-2 sm:gap-3">
    <div class="flex w-full basis-full flex-wrap items-end gap-2 @min-[56rem]/filter-toolbar:w-auto @min-[56rem]/filter-toolbar:basis-auto @min-[56rem]/filter-toolbar:contents">
      <div class="relative min-w-[min(100%,12rem)] flex-[1_1_12rem] @min-[56rem]/filter-toolbar:min-w-[280px]">
        {#if searchLabel}
          <label class="mb-1 block text-xs font-medium text-muted-foreground" for={resolvedId}>
            {searchLabel}
          </label>
        {/if}
        <div class="relative">
          <Search
            class="pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"
          />
          <Input
            id={resolvedId}
            type="search"
            placeholder={searchPlaceholder}
            bind:value={search}
            {...comboboxProps}
            oninput={(e) => {
              onSearchInput?.(e.currentTarget.value);
              if (!e.currentTarget.value) {
                onSearchClear?.();
              }
            }}
            onkeydown={(e) => {
              onkeydown?.(e);
              if (e.key === 'Enter') {
                onSearchSubmit?.(search);
              }
            }}
            class="h-11 w-full min-h-[44px] border border-input bg-background text-foreground shadow-xs pl-10 pr-10 dark:bg-input/30"
          />
          {#if searchSuggestions}
            {@render searchSuggestions()}
          {/if}
        </div>
      </div>

      {#if mobileFilters}
        <div class="relative shrink-0 @min-[56rem]/filter-toolbar:hidden">
          <Popover.Root bind:open={filtersOpen}>
            <Popover.Trigger
              class="flex min-h-[44px] min-w-[44px] items-center justify-center gap-1.5 rounded-xl border border-input bg-background px-2.5 py-2 text-sm font-semibold text-foreground shadow-xs hover:bg-muted/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring dark:bg-input/30"
              aria-label={mobileFilterCount > 0 ? `Filters (${mobileFilterCount} active)` : 'Filters'}
            >
              <Filter class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
              <span class="sr-only">Filters</span>
              <span class="inline-flex items-center justify-center rounded-full bg-muted px-1.5 py-0.5 text-xs font-semibold tabular-nums {mobileFilterCount > 0 ? 'bg-primary/15 text-primary' : 'text-muted-foreground'}">
                {mobileFilterCount}
              </span>
              <ChevronDown class="size-3.5 shrink-0 text-muted-foreground transition-transform {filtersOpen ? 'rotate-180' : ''}" aria-hidden="true" />
            </Popover.Trigger>
            <Popover.Content
              portalProps={{ disabled: true }}
              align="end"
              class="z-50 max-h-[min(28rem,calc(100dvh-2rem))] w-[min(320px,calc(100vw-2rem))] flex-col gap-3 overflow-y-auto rounded-xl border border-border bg-card p-4 shadow-xl"
            >
              {@render mobileFilters()}
            </Popover.Content>
          </Popover.Root>
        </div>
      {/if}
    </div>

    {#if desktopFilters}
      <div class="hidden min-w-0 max-w-full @min-[56rem]/filter-toolbar:flex @min-[56rem]/filter-toolbar:flex-wrap @min-[56rem]/filter-toolbar:items-end @min-[56rem]/filter-toolbar:gap-3">
        {@render desktopFilters()}
      </div>
    {/if}

    {#if filters}
      <div class="flex flex-wrap items-end gap-3">
        {@render filters()}
      </div>
    {/if}

    {#if sortSlot}
      {@render sortSlot()}
    {:else if sortOptions.length > 0}
      <SortDropdown
        options={sortOptions}
        sort={sortValue}
        dir={sortDir}
        onchange={onSortChange}
      />
    {/if}

    {#if actions}
      <div class="ml-auto flex min-w-0 max-w-full flex-wrap items-center gap-2">
        {@render actions()}
      </div>
    {/if}
  </div>
</div>
