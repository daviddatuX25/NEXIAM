<script>
    let { overflowItems = [] } = $props();
</script>

<nav aria-label="Session actions">
    {#each overflowItems.filter(Boolean) as item (item.label)}
        {#if item.href}
            <a href={item.href}>{item.label}</a>
        {:else}
            <button type="button">{item.label}</button>
        {/if}
    {/each}
</nav>
