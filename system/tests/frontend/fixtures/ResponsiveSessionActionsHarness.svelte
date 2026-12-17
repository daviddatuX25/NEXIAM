<script>
    import ResponsiveSessionActions from '@/Components/kit/ResponsiveSessionActions.svelte';
    let { compact = true, onAction = () => {}, hasAction = true } = $props();
</script>

<ResponsiveSessionActions {compact}>
    {#snippet primary()}<button type="button">Publish</button>{/snippet}
    {#if hasAction}<button type="button" onclick={onAction}>Edit session</button>{/if}
</ResponsiveSessionActions>
<button type="button" onclick={() => (compact = !compact)}>Change layout</button>
