<script>
    import { CMI_APTITUDES } from '@/lib/cmiAptitudes';
    let {
        content,
        onChange = () => {},
        disabled = false,
        idPrefix = 'generation-weights',
        syntheticMode = false,
    } = $props();

    const groups = [
        {
            label: 'Aptitude',
            fields: CMI_APTITUDES,
        },
        { label: 'GWA', fields: [{ key: 'gwa', label: 'GWA' }] },
        { label: 'Education', fields: [{ key: 'education_fit', label: 'Education fit' }] },
    ];

    const chartColors = ['var(--chart-1)', 'var(--chart-2)', 'var(--chart-3)', 'var(--chart-4)', 'var(--chart-5)', 'var(--primary)'];
    const fields = groups.flatMap((group) => group.fields);
    function displayNumber(value) {
        return Number(value.toPrecision(12)).toString();
    }

    function fieldValue(key) {
        const value = content?.weights?.[key];
        return value === null || value === undefined ? '' : String(value);
    }

    function update(key, raw) {
        if (disabled) return;

        let value = null;
        if (raw !== '') {
            value = Number(raw);
            if (!Number.isFinite(value)) return;
        }

        onChange({
            ...content,
            weights: {
                ...content?.weights,
                [key]: value,
            },
        });
    }

    let total = $derived(fields.reduce((sum, field) => {
        const value = content?.weights?.[field.key];
        return typeof value === 'number' && Number.isFinite(value) ? sum + value : sum;
    }, 0));
    let missingCount = $derived(fields.filter((field) => {
        const value = content?.weights?.[field.key];
        return value === null || value === undefined || value === '';
    }).length);
    let invalidField = $derived(fields.find((field) => {
        const value = content?.weights?.[field.key];
        return value !== null && value !== undefined && value !== '' && (typeof value !== 'number' || !Number.isFinite(value) || value < 0);
    }));
    let plotReady = $derived(syntheticMode && !invalidField && missingCount === 0 && Math.abs(total - 1) <= 1e-9);
    let status = $derived(!syntheticMode
        ? 'Proposal targets are editable now. They do not produce a live weighted score; synthetic previews may use them as assumptions.'
        : invalidField
            ? `${invalidField.label} must be a finite number greater than or equal to zero.`
            : missingCount > 0
                ? `${missingCount} weight${missingCount === 1 ? '' : 's'} unset; enter all eight weights.`
                : Math.abs(total - 1) > 1e-9
                    ? `Generation targets total ${displayNumber(total)}; total must equal 1.`
                    : `Generation targets total ${displayNumber(total)}.`);

    function slices(fields) {
        let offset = 0;
        return fields.map((field, index) => {
            const portion = content.weights[field.key] / total;
            const segment = { key: field.key, color: chartColors[index], portion, offset };
            offset += portion;
            return segment;
        });
    }
</script>

<section class="min-w-0 space-y-3" aria-label="Draft generation weights">
    <details class="text-sm text-muted-foreground">
        <summary class="min-h-11 cursor-pointer py-2 font-medium text-foreground">Draft-weight details</summary>
        <p class="pb-2">These are unreviewed draft targets only, not a live CMI or model-influence setting. Blank stays unset, zero is distinct, and values are not automatically balanced.</p>
    </details>
    <p class="text-sm text-muted-foreground" role="status">{status}</p>
    <div class="grid min-w-0 gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)]">
        {#each groups as group (group.label)}
            <fieldset class="min-w-0 space-y-3 rounded-xl border border-border/70 bg-card p-4">
                <legend class="px-1 text-sm font-semibold text-foreground">{group.label}</legend>
                <div class="grid min-w-0 gap-3 {group.fields.length === 1 ? '' : 'sm:grid-cols-2'}">
                    {#each group.fields as field, index (field.key)}
                        <div class="min-w-0 space-y-1">
                            <label class="flex items-center gap-2 text-sm font-medium text-foreground" for={`${idPrefix}-${field.key}`}>
                                {#if plotReady}<span aria-hidden="true" class="h-3 w-3 shrink-0 rounded-sm" style={`background-color: ${chartColors[index]}`}></span>{/if}
                                {field.label}
                            </label>
                            <input
                                id={`${idPrefix}-${field.key}`}
                                class="min-h-11 w-full rounded-md border border-input bg-background px-3 py-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                type="number"
                                step="any"
                                value={fieldValue(field.key)}
                                disabled={disabled}
                                oninput={(event) => update(field.key, event.currentTarget.value)}
                            />
                        </div>
                    {/each}
                </div>
                {#if syntheticMode && plotReady}
                    {@const groupSlices = slices(group.fields)}
                    {@const groupTotal = group.fields.reduce((sum, field) => sum + content.weights[field.key], 0)}
                    <div class="flex flex-wrap items-center gap-4">
                        <svg class="h-28 w-28 shrink-0" viewBox="0 0 100 100" role="img" aria-label={`${group.label} share ${displayNumber(groupTotal)} of entered total ${displayNumber(total)}`}>
                            <title>{group.label} proportional synthetic test weight group</title>
                            <circle cx="50" cy="50" r="38" fill="none" stroke="var(--muted)" stroke-width="24" />
                            {#each groupSlices as slice (slice.key)}
                                <circle cx="50" cy="50" r="38" fill="none" stroke={slice.color} stroke-width="24"
                                    pathLength="1"
                                    stroke-dasharray={`${slice.portion} 1`}
                                    stroke-dashoffset={-slice.offset}
                                    transform="rotate(-90 50 50)" />
                            {/each}
                        </svg>
                        <p class="min-w-0 text-sm text-muted-foreground">{group.label} total: {displayNumber(groupTotal)} of entered total {displayNumber(total)}.</p>
                    </div>
                {/if}
            </fieldset>
        {/each}
    </div>
</section>

