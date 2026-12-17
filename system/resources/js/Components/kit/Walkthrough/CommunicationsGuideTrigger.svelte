<script lang="ts">
    import { usePage } from '@inertiajs/svelte';
    import TourTriggerGlyph from './TourTriggerGlyph.svelte';
    import XiamNpcDialog from './XiamNpcDialog.svelte';
    import { getPageGuideCoverage, resolvePageGuide } from '@/lib/walkthrough/page-guides';

    const page = usePage();
    let open = $state(false);
    const definition = $derived(resolvePageGuide(page.component, page.url, page.props));
    const coverage = $derived(getPageGuideCoverage(page.component, page.url));
    const pageKey = $derived(coverage?.progressKey ?? `page:${page.component}`);
    $effect(() => {
        pageKey;
        open = false;
    });
</script>

{#if definition && coverage && page.props.page_state !== 'denied'}
    {#key pageKey}
        <TourTriggerGlyph tourKey={definition.id} revision={definition.revision} label={definition.title} onclick={() => open = true} />
        <XiamNpcDialog tourKey={definition.id} {pageKey} {definition} bind:open />
    {/key}
{/if}
