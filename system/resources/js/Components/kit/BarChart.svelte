<script>
  /**
   * Chart.js grouped/stacked bar chart with optional threshold cap marker.
   * Auto-reacts to theme toggle via MutationObserver.
   */
  import Chart from 'chart.js/auto';
  import { onMount, onDestroy } from 'svelte';

  let {
    labels = [],
    datasets = [],
    height = 320,
    horizontal = false,
    stacked = false,
    unitSuffix = '',
    referenceLine = null, // { value: number, label?: string, color?: string }
    emptyLabel = 'No comparison data in this scope.',
  } = $props();

  let canvasEl = $state(null);
  let chart = null;
  let observer = null;

  const safeLabels = $derived($state.snapshot(labels) ?? []);
  const safeDatasets = $derived($state.snapshot(datasets) ?? []);
  const safeRefLine = $derived(referenceLine ? $state.snapshot(referenceLine) : null);

  function isDark() {
    if (typeof document === 'undefined') return false;
    return document.documentElement.classList.contains('dark');
  }

  function tc() {
    return isDark() ? '#a3b3ac' : '#4f5d57';
  }

  function gridColor() {
    return isDark() ? 'rgba(255, 255, 255, 0.06)' : 'rgba(19, 43, 35, 0.07)';
  }

  function destroyChart() {
    if (chart) {
      chart.destroy();
      chart = null;
    }
  }

  const thresholdPlugin = {
    id: 'nexiamThresholdLine',
    afterDatasetsDraw(chartInstance) {
      const ref = safeRefLine;
      if (!ref || typeof ref.value !== 'number') return;
      const scaleKey = horizontal ? 'x' : 'y';
      const scale = chartInstance.scales?.[scaleKey];
      const area = chartInstance.chartArea;
      if (!scale || !area) return;

      const pos = scale.getPixelForValue(ref.value);
      if (!Number.isFinite(pos)) return;
      if (horizontal && (pos < area.left || pos > area.right)) return;
      if (!horizontal && (pos < area.top || pos > area.bottom)) return;

      const ctx = chartInstance.ctx;
      const lineColor = ref.color || (isDark() ? '#e46277' : '#8d1b2e');

      ctx.save();
      ctx.beginPath();
      ctx.setLineDash([4, 4]);
      ctx.lineWidth = 1.75;
      ctx.strokeStyle = lineColor;
      if (horizontal) {
        ctx.moveTo(pos, area.top);
        ctx.lineTo(pos, area.bottom);
      } else {
        ctx.moveTo(area.left, pos);
        ctx.lineTo(area.right, pos);
      }
      ctx.stroke();
      ctx.setLineDash([]);

      if (ref.label) {
        ctx.font = '600 10px "IBM Plex Mono", monospace';
        const padX = 5;
        const textWidth = ctx.measureText(ref.label).width;
        const boxW = textWidth + padX * 2;
        const boxH = 16;
        const bx = horizontal ? Math.min(pos + 4, area.right - boxW) : area.right - boxW - 4;
        const by = horizontal ? area.top + 4 : Math.max(area.top + 4, pos - boxH - 4);

        ctx.fillStyle = isDark() ? '#141a18' : '#ffffff';
        ctx.strokeStyle = lineColor;
        ctx.lineWidth = 1;
        ctx.fillRect(bx, by, boxW, boxH);
        ctx.strokeRect(bx, by, boxW, boxH);
        ctx.fillStyle = lineColor;
        ctx.textBaseline = 'middle';
        ctx.fillText(ref.label, bx + padX, by + boxH / 2);
      }
      ctx.restore();
    },
  };

  function renderChart() {
    if (!canvasEl || safeLabels.length === 0 || safeDatasets.length === 0) {
      destroyChart();
      return;
    }
    destroyChart();

    const textCol = tc();
    const gridCol = gridColor();
    if (Chart.defaults) Chart.defaults.color = textCol;

    const categoryAxis = {
      stacked,
      grid: { display: false },
      ticks: {
        color: textCol,
        font: { size: 11, family: 'IBM Plex Mono, monospace', weight: '600' },
      },
    };

    const valueAxis = {
      stacked,
      beginAtZero: true,
      suggestedMax: safeRefLine ? Math.max(safeRefLine.value * 1.15, 100) : undefined,
      grid: { color: gridCol },
      ticks: {
        color: textCol,
        font: { size: 10, family: 'IBM Plex Mono, monospace' },
        callback: (val) => `${val}${unitSuffix}`,
      },
    };

    chart = new Chart(canvasEl, {
      type: 'bar',
      data: {
        labels: [...safeLabels],
        datasets: safeDatasets.map((ds) => ({
          label: ds.label,
          data: Array.isArray(ds.data) ? [...ds.data] : [],
          backgroundColor: ds.color ?? '#116847',
          borderColor: ds.borderColor ?? ds.color ?? '#116847',
          borderWidth: ds.borderWidth ?? 0,
          borderRadius: 4,
          barPercentage: ds.barPercentage ?? 0.78,
          categoryPercentage: ds.categoryPercentage ?? 0.76,
          stack: ds.stack,
        })),
      },
      options: {
        animation: false,
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: horizontal ? 'y' : 'x',
        interaction: {
          mode: 'index',
          intersect: false,
        },
        plugins: {
          legend: {
            position: 'top',
            align: 'end',
            labels: {
              usePointStyle: true,
              pointStyle: 'rectRounded',
              boxWidth: 10,
              boxHeight: 10,
              color: textCol,
              font: { size: 11, family: 'IBM Plex Mono, monospace' },
            },
          },
          tooltip: {
            backgroundColor: isDark() ? '#141a18' : '#ffffff',
            titleColor: isDark() ? '#edf2ef' : '#111815',
            bodyColor: isDark() ? '#94a3b8' : '#4f5d57',
            borderColor: isDark() ? '#28342f' : '#d5dcd7',
            borderWidth: 1,
            padding: 10,
            cornerRadius: 8,
            callbacks: {
              label: (ctx) => ` ${ctx.dataset.label}: ${Number(ctx.raw).toLocaleString()}${unitSuffix}`,
            },
          },
        },
        scales: horizontal
          ? { x: valueAxis, y: categoryAxis }
          : { x: categoryAxis, y: valueAxis },
      },
      plugins: safeRefLine ? [thresholdPlugin] : [],
    });
  }

  $effect(() => {
    safeLabels;
    safeDatasets;
    safeRefLine;
    horizontal;
    stacked;
    if (canvasEl) renderChart();
  });

  onMount(() => {
    renderChart();
    if (typeof MutationObserver !== 'undefined') {
      observer = new MutationObserver(() => {
        if (canvasEl && safeLabels.length > 0) renderChart();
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

<div style={`height: ${height}px`} class="relative w-full">
  {#if safeLabels.length === 0 || safeDatasets.length === 0}
    <div class="flex h-full w-full items-center justify-center rounded-lg border border-dashed border-border bg-muted/25 px-4 text-center">
      <span class="font-mono text-xs text-muted-foreground">{emptyLabel}</span>
    </div>
  {/if}
  <canvas bind:this={canvasEl} class={safeLabels.length === 0 || safeDatasets.length === 0 ? 'hidden' : 'block h-full w-full'}></canvas>
</div>
