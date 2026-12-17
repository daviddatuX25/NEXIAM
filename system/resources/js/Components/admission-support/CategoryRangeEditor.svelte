<script>
    import { CMI_APTITUDES } from '@/lib/cmiAptitudes';
    let {
        content,
        onChange = () => {},
        disabled = false,
        idPrefix = 'category-range',
        metricGroup = 'all',
    } = $props();

    const categories = [
        { key: 'highly', label: 'Very strong alignment' },
        { key: 'good', label: 'Strong alignment' },
        { key: 'less', label: 'Moderate alignment' },
        { key: 'not', label: 'Low alignment' },
    ];
    const allMetrics = [{ key: 'gwa', label: 'GWA' }, ...CMI_APTITUDES];
    let metrics = $derived(metricGroup === 'gwa'
        ? allMetrics.filter((metric) => metric.key === 'gwa')
        : metricGroup === 'aptitude'
            ? allMetrics.filter((metric) => metric.key !== 'gwa')
            : allMetrics);
    let selectedCategory = $state('highly');
    let category = $derived(categories.find((item) => item.key === selectedCategory));

    function cellValue(categoryKey, metricKey, endpoint) {
        const value = content?.categories?.[categoryKey]?.[metricKey]?.[endpoint];
        return value === null || value === undefined ? '' : String(value);
    }

    function update(categoryKey, metricKey, endpoint, raw) {
        if (disabled) return;
        let value = null;
        if (raw !== '') {
            value = Number(raw);
            if (!Number.isFinite(value)) {
                return;
            }
        }

        onChange({
            ...content,
            categories: {
                ...content?.categories,
                [categoryKey]: {
                    ...content?.categories?.[categoryKey],
                    [metricKey]: {
                        ...content?.categories?.[categoryKey]?.[metricKey],
                        [endpoint]: value,
                    },
                },
            },
        });
    }

    function rangeSummary(categoryKey, metricKey) {
        const from = cellValue(categoryKey, metricKey, 'from');
        const to = cellValue(categoryKey, metricKey, 'to');
        return from === '' && to === '' ? 'Unset' : `${from === '' ? '—' : from} to ${to === '' ? '—' : to}`;
    }

</script>

<section class="min-w-0 space-y-3" aria-label={metricGroup === 'all' ? 'Category range inputs' : `${metricGroup === 'aptitude' ? 'Aptitude fit' : 'GWA'} category ranges`}>
    <div class="flex flex-wrap gap-2" role="group" aria-label="Choose category">
        {#each categories as category (category.key)}
            <button
                type="button"
                class="min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                class:border-primary={selectedCategory === category.key}
                class:bg-primary={selectedCategory === category.key}
                class:text-primary-foreground={selectedCategory === category.key}
                class:border-border={selectedCategory !== category.key}
                class:bg-background={selectedCategory !== category.key}
                class:text-foreground={selectedCategory !== category.key}
                aria-pressed={selectedCategory === category.key}
                aria-label={category.label}
                aria-describedby={metricGroup === 'gwa' ? `${idPrefix}-${category.key}-summary` : undefined}
                onclick={() => selectedCategory = category.key}
            >{category.label}{#if metricGroup === 'gwa'}<span id={`${idPrefix}-${category.key}-summary`} class="block text-xs font-normal">{rangeSummary(category.key, 'gwa')}</span>{/if}</button>
        {/each}
    </div>
    <details class="rounded-md border border-border/70 px-3">
        <summary class="min-h-11 cursor-pointer py-2 text-sm font-medium text-foreground">Current range overview</summary>
        <dl class="space-y-2 pb-3 text-sm">
            {#each categories as item (item.key)}
                <div class="grid gap-1 sm:grid-cols-[10rem_minmax(0,1fr)]">
                    <dt class="font-medium text-foreground">{item.label}</dt>
                    <dd class="text-muted-foreground">{#each metrics as metric, index (metric.key)}{#if index > 0}<span aria-hidden="true"> · </span>{/if}{metric.label}: {rangeSummary(item.key, metric.key)}{/each}</dd>
                </div>
            {/each}
        </dl>
    </details>
    <fieldset class="min-w-0 space-y-3 rounded-xl border border-border/70 bg-card p-4">
        <legend class="px-1 text-sm font-semibold text-foreground">{category.label}</legend>
        <div class="divide-y divide-border/60">
            {#each metrics as metric (metric.key)}
                <div class="grid min-w-0 gap-2 py-3 sm:grid-cols-[minmax(10rem,1fr)_minmax(0,1fr)_minmax(0,1fr)] sm:items-center">
                    <div class="text-sm font-medium text-foreground">{metric.label}</div>
                    <div class="min-w-0 space-y-1">
                        <label class="text-xs text-muted-foreground" for={`${idPrefix}-${category.key}-${metric.key}-from`}><span class="sr-only">{metric.label} </span>From</label>
                        <input
                            id={`${idPrefix}-${category.key}-${metric.key}-from`}
                            aria-label={`${metric.label} From`}
                            class="min-h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            type="number"
                            step="any"
                            value={cellValue(category.key, metric.key, 'from')}
                            disabled={disabled}
                            oninput={(event) => update(category.key, metric.key, 'from', event.currentTarget.value)}
                        />
                    </div>
                    <div class="min-w-0 space-y-1">
                        <label class="text-xs text-muted-foreground" for={`${idPrefix}-${category.key}-${metric.key}-to`}><span class="sr-only">{metric.label} </span>To</label>
                        <input
                            id={`${idPrefix}-${category.key}-${metric.key}-to`}
                            aria-label={`${metric.label} To`}
                            class="min-h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            type="number"
                            step="any"
                            value={cellValue(category.key, metric.key, 'to')}
                            disabled={disabled}
                            oninput={(event) => update(category.key, metric.key, 'to', event.currentTarget.value)}
                        />
                    </div>
                </div>
            {/each}
        </div>
    </fieldset>
    <details class="text-sm text-muted-foreground">
        <summary class="min-h-11 cursor-pointer py-2 font-medium text-foreground">Range semantics and proposal status</summary>
        <p class="pb-2">Blank fields remain unset; zero is a distinct valid value. Ranges are not rounded, completed, or inferred automatically.</p>
        {#if content?.draft_proposal?.version === 1 && content?.draft_proposal?.status === 'unreviewed'}
            <p class="pb-2">Unreviewed v6 proposal: ranges are lower-inclusive and upper-exclusive, may touch, and the highest band includes 100.</p>
        {/if}
    </details>
</section>
