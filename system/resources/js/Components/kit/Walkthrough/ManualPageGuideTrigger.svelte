<script lang="ts">
    import { usePage } from '@inertiajs/svelte';
    import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
    import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
    import { resolvePageGuide } from '@/lib/walkthrough/page-guides';
    import { getTour } from '@/lib/walkthrough/tours';
    import type { TourDefinition } from '@/lib/walkthrough/types';

    let {
        tourKey,
        pageKey = undefined,
        label = undefined,
        location = 'beside the page heading',
        context = undefined,
        definition = undefined,
        canAskAi = false,
        promptText = undefined,
        promptDelayMs = 2500,
    }: {
        tourKey: string;
        pageKey?: string;
        label?: string;
        location?: string;
        context?: unknown;
        definition?: TourDefinition;
        canAskAi?: boolean;
        promptText?: string;
        promptDelayMs?: number;
    } = $props();

    let open = $state(false);
    let page: ReturnType<typeof usePage> | undefined;
    try {
        page = usePage();
    } catch {
        // Allows mounting cleanly in isolated component tests without Inertia context.
    }

    const effectiveDefinition = $derived(
        definition
            ?? (typeof page?.component === 'string'
                ? resolvePageGuide(page.component, page.url ?? '', page.props, context)
                : undefined)
            ?? getTour(tourKey, context as any)
            ?? undefined,
    );
    const effectiveTourKey = $derived(effectiveDefinition?.id ?? tourKey);
    const effectivePageKey = $derived(pageKey ?? tourKey);
    const effectiveLabel = $derived(label ?? effectiveDefinition?.title ?? 'Show Me guide');
</script>

{#if effectiveDefinition}
    <TourTriggerGlyph
        tourKey={effectiveTourKey}
        pageKey={effectivePageKey}
        revision={effectiveDefinition.revision}
        label={effectiveLabel}
        {location}
        {promptText}
        {promptDelayMs}
        onclick={() => (open = true)}
    />
    <XiamNpcDialog
        tourKey={effectiveTourKey}
        pageKey={effectivePageKey}
        {context}
        definition={effectiveDefinition}
        {canAskAi}
        bind:open
    />
{/if}
