<script>
  /**
   * Chart.js Doughnut chart for greenfield dashboards.
   * Auto-reacts to theme toggle via MutationObserver and renders a crisp empty state when 0.
   */
  import Chart from 'chart.js/auto';
  import { onMount, onDestroy } from 'svelte';

  const defaultPalette = ['#116847', '#8d1b2e', '#185b94', '#b45309', '#0f766e', '#64748b'];

  let {
    title = '',
    data = [],
    height = 220,
    cutout = '66%',
    emptyLabel = 'No recorded data in this scope.',
  } = $props();

  let canvasEl = $state(null);
  let chart = null;
  let observer = null;

  function isDark() {
    if (typeof document === 'undefined') return false;
    return document.documentElement.classList.contains('dark');
  }

  function tc() {
    return isDark() ? '#94a3b8' : '#4f5d57';
  }

  const safeData = $derived(Array.isArray(data) ? ($state.snapshot(data) ?? []) : []);
  const totalValue = $derived(safeData.reduce((sum, item) => sum + (Number(item?.value) || 0), 0));
  const nonZeroData = $derived(safeData.filter((item) => (Number(item?.value) || 0) > 0));

  function destroyChart() {
    if (chart) {
      chart.destroy();
      chart = null;
    }
  }

  function renderChart() {
    if (!canvasEl || totalValue <= 0 || nonZeroData.length === 0) {
      destroyChart();
      return;
    }
    destroyChart();

    const textCol = tc();
    if (Chart.defaults) Chart.defaults.color = textCol;

    chart = new Chart(canvasEl, {
      type: 'doughnut',
      data: {
        labels: nonZeroData.map((d) => String(d.label ?? '')),
        datasets: [{
          data: nonZeroData.map((d) => Number(d.value) || 0),
          backgroundColor: nonZeroData.map((d, i) => d.color ?? defaultPalette[i % defaultPalette.length]),
          borderWidth: 0,
          borderRadius: 4,
          hoverOffset: 5,
        }],
      },
      options: {
        animation: false,
        responsive: true,
        maintainAspectRatio: false,
        cutout,
        plugins: {
          legend: {
            position: 'bottom',
            labels: {
              padding: 10,
              usePointStyle: true,
              pointStyle: 'circle',
              boxWidth: 7,
              boxHeight: 7,
              color: textCol,
              font: { size: 10, family: 'IBM Plex Mono, monospace' },
            },
          },
          tooltip: {
            backgroundColor: isDark() ? '#141a18' : '#ffffff',
            titleColor: isDark() ? '#edf2ef' : '#111815',
            bodyColor: isDark() ? '#94a3b8' : '#4f5d57',
            borderColor: isDark() ? '#28342f' : '#d5dcd7',
            borderWidth: 1,
            padding: 8,
            cornerRadius: 8,
            callbacks: {
              label: (ctx) => {
                const raw = Number(ctx.raw) || 0;
                const pct = totalValue > 0 ? Math.round((raw / totalValue) * 1000) / 10 : 0;
                return ` ${ctx.label}: ${raw.toLocaleString()} (${pct}%)`;
              },
            },
          },
        },
      },
    });
  }

  $effect(() => {
    nonZeroData;
    totalValue;
    if (canvasEl) renderChart();
  });

  onMount(() => {
    renderChart();
    if (typeof MutationObserver !== 'undefined') {
      observer = new MutationObserver(() => {
        if (canvasEl && totalValue > 0) renderChart();
      });
      observer.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
      });
    }
  });

  onDestroy(() => {
    destroyChart();
    if (observer) observer.disconnect();
  });
</script>

<div class="space-y-2">
  {#if title}
    <h4 class="text-sm font-bold tracking-tight text-foreground">{title}</h4>
  {/if}
  <div style={`height: ${height}px`} class="relative flex w-full items-center justify-center">
    {#if totalValue <= 0}
      <div class="flex h-full w-full flex-col items-center justify-center rounded-lg border border-dashed border-border/80 bg-muted/25 px-3 text-center">
        <span class="font-mono text-xs font-medium text-muted-foreground">{emptyLabel}</span>
      </div>
    {/if}
    <canvas bind:this={canvasEl} class={totalValue <= 0 ? 'hidden' : 'block h-full w-full'}></canvas>
  </div>
</div>
