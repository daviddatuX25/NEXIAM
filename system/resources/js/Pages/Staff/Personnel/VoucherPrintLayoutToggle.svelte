<script lang="ts">
    export type BatchVoucherPrintLayout = 'grouped' | 'combined';

    let {
        layout = $bindable<BatchVoucherPrintLayout>('grouped'),
        disabled = false,
    }: {
        layout?: BatchVoucherPrintLayout;
        disabled?: boolean;
    } = $props();

    const options: ReadonlyArray<{
        value: BatchVoucherPrintLayout;
        label: string;
        hint: string;
    }> = [
        {
            value: 'grouped',
            label: 'Separate by office',
            hint: 'Page break after each office',
        },
        {
            value: 'combined',
            label: 'Combine all offices',
            hint: 'No office page breaks · save paper',
        },
    ];
</script>

<div
    class="border-border/70 bg-muted/30 flex flex-col gap-2 rounded-md border p-2.5 sm:flex-row sm:items-center sm:justify-between"
>
    <div class="space-y-0.5">
        <p class="text-foreground text-xs font-medium">Slip layout</p>
        <p class="text-muted-foreground text-xs">
            {layout === 'combined'
                ? 'Aggregates offices continuously onto shared sheets with no per-office page breaks.'
                : 'Starts each office or department on its own sheet for separated distribution.'}
        </p>
    </div>
    <div
        role="group"
        aria-label="Voucher sheet print layout"
        class="bg-background border-border/80 inline-flex shrink-0 rounded-md border p-0.5"
    >
        {#each options as option (option.value)}
            {@const active = layout === option.value}
            <button
                type="button"
                {disabled}
                aria-pressed={active}
                title={option.hint}
                onclick={() => (layout = option.value)}
                class={active
                    ? 'bg-primary text-primary-foreground focus-visible:ring-ring min-h-9 rounded px-2.5 py-1.5 text-xs font-semibold shadow-xs transition focus-visible:ring-2 focus-visible:outline-none sm:min-h-8'
                    : 'text-muted-foreground hover:text-foreground focus-visible:ring-ring min-h-9 rounded px-2.5 py-1.5 text-xs font-medium transition focus-visible:ring-2 focus-visible:outline-none sm:min-h-8'}
            >
                {option.label}
            </button>
        {/each}
    </div>
</div>
