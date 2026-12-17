<script>
    import { Button } from '@/Components/ui/button';
    import { groupApplicantDestinations } from '@/lib/applicant-actions';
    import { displayApplicationNumber } from '@/lib/application-number';

    let {
        attempt = null,
        destinations = [],
        suggestedDestinationKey = null,
        onOpen = () => {},
        onCancel = () => {},
        onReset = null,
        cancelLabel = 'Cancel',
    } = $props();

    let selectedKey = $state('');
    const groupedDestinations = $derived(groupApplicantDestinations([...destinations].sort((a, b) => (b.priority ?? 0) - (a.priority ?? 0))));
    const selectedDestination = $derived(destinations.find((destination) => destination.key === selectedKey) ?? null);
    const validSuggestion = $derived(
        typeof suggestedDestinationKey === 'string'
            && destinations.some((destination) => destination.key === suggestedDestinationKey),
    );

    $effect(() => {
        const suggestion = suggestedDestinationKey;
        const choices = destinations;
        selectedKey = typeof suggestion === 'string'
            && choices.some((destination) => destination.key === suggestion)
            ? suggestion
            : '';
    });

    function openSelected() {
        if (!selectedDestination || !destinations.some((destination) => destination.key === selectedDestination.key && destination.url === selectedDestination.url)) return;
        onOpen(selectedDestination);
    }
</script>

<section class="mx-auto w-full max-w-[440px] space-y-4" aria-label="Applicant destination chooser">
    {#if attempt}
        <div class="rounded-xl border border-border/70 bg-muted/30 px-3 py-2.5">
            <p class="text-xs font-semibold text-muted-foreground">Applicant</p>
            <p class="mt-0.5 text-sm font-semibold text-foreground">{attempt.name}</p>
            <p class="text-xs font-mono text-muted-foreground">{displayApplicationNumber(attempt.reference_code)}</p>
        </div>
    {/if}

    <div class="space-y-2">
        <div>
            <h2 class="text-sm font-semibold text-foreground">Choose a destination</h2>
            <p class="mt-0.5 text-xs text-muted-foreground">Select a workspace, then choose Open. Nothing opens automatically.</p>
        </div>

        {#if destinations.length > 0}
            <div class="space-y-3" role="radiogroup" aria-label="Authorized applicant destinations">
                {#each groupedDestinations as [group, links] (group)}
                    <fieldset class="space-y-1.5">
                        <legend class="px-1 text-xs font-semibold text-muted-foreground">{group}</legend>
                        {#each links as destination (destination.key + destination.url)}
                            <label style="min-height: 44px" class="flex cursor-pointer items-center gap-3 rounded-lg border border-border px-3 py-2 text-sm transition-colors hover:bg-muted/50 has-[:checked]:border-primary has-[:checked]:bg-primary/5 focus-within:ring-2 focus-within:ring-ring">
                                <input
                                    type="radio"
                                    name="applicant-destination"
                                    value={destination.key}
                                    bind:group={selectedKey}
                                    class="size-4 shrink-0 accent-primary"
                                />
                                <span class="min-w-0 flex-1 font-medium text-foreground">{destination.label}</span>
                                {#if validSuggestion && destination.key === suggestedDestinationKey}
                                    <span class="shrink-0 rounded-full bg-muted px-2 py-0.5 text-[10px] font-semibold text-muted-foreground">Suggested</span>
                                {/if}
                            </label>
                        {/each}
                    </fieldset>
                {/each}
            </div>
        {:else}
            <p class="rounded-lg border border-dashed border-border p-4 text-center text-sm text-muted-foreground">No applicant destinations are available for your current workspace.</p>
        {/if}
    </div>

    <div class="flex flex-wrap justify-end gap-2 border-t border-border/60 pt-3">
        {#if onReset}
            <Button type="button" variant="outline" style="min-height: 44px" onclick={onReset}>Scan another applicant</Button>
        {/if}
        <Button type="button" variant="outline" style="min-height: 44px" onclick={onCancel}>{cancelLabel}</Button>
        <Button type="button" style="min-height: 44px" onclick={openSelected} disabled={!selectedDestination}>Open</Button>
    </div>
</section>
