<script>
  import ViewModeToggle from '@/Components/kit/ViewModeToggle.svelte';
  import ExamSessionViewToggle from '@/Components/Examination/ExamSessionViewToggle.svelte';

  let {
    viewMode = $bindable('responsive'),
    table,
    cards,
    calendar = null,
    controls = null,
    cardsInset = false,
  } = $props();

  let mode = $state(viewMode ?? 'responsive');

  const calendarViewOptions = [
    { value: 'calendar', label: 'Calendar' },
    { value: 'responsive', label: 'Auto' },
    { value: 'table', label: 'Table' },
    { value: 'cards', label: 'Cards' },
  ];

  function setMode(m) {
    if (m === 'calendar' && !calendar) {
      return;
    }

    mode = m;
    try {
      viewMode = m;
    } catch {
      // ignore
    }
  }
</script>

<div class="space-y-3">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      {#if controls}
        {@render controls()}
      {/if}
    </div>
    <div class="ml-auto">
      {#if calendar}
        <ExamSessionViewToggle
          value={mode}
          options={calendarViewOptions}
          onchange={setMode}
        />
      {:else}
        <ViewModeToggle value={mode} onchange={setMode} />
      {/if}
    </div>
  </div>

  {#if calendar && mode === 'calendar'}
    {@render calendar()}
  {:else}
    <div class="min-w-0">
      <div
        class="w-full min-w-0 overflow-x-scroll overscroll-x-contain {mode ===
        'cards'
          ? 'hidden'
          : mode === 'table'
            ? 'block'
            : 'hidden md:block'}"
      >
        {@render table()}
      </div>
    </div>

    <div
      class="{mode === 'table'
        ? 'hidden'
        : mode === 'cards'
          ? 'block'
          : 'block md:hidden'} min-w-0 {cardsInset ? 'p-4' : ''}"
    >
      {@render cards()}
    </div>
  {/if}
</div>
