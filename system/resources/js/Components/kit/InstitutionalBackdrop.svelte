<script>
    /**
     * Institutional Backdrop component.
     * Renders a GPU-composited Pine/Crimson architectural coordinate grid
     * over a mineral stone canvas, replacing heavy photo/logo watermarks.
     * Preserves legacy prop signature for seamless layout compatibility.
     */
    let {
        desktopSrc = '',
        mobileSrc = '',
        alt = '',
        scrim = true,
        opacity = '',
        position = '',
        fixed = false,
        animated = true,
        class: className = '',
    } = $props();

    void desktopSrc;
    void mobileSrc;
    void alt;
    void opacity;
    void position;
</script>

<div
    class="nexiam-grid-backdrop pointer-events-none {fixed ? 'fixed' : 'absolute'} inset-0 z-0 overflow-hidden select-none {className}"
    data-grid-animated={animated ? 'true' : 'false'}
    aria-hidden="true"
>
    <div class="nexiam-grid-plane"></div>
    {#if scrim}
        <div class="nexiam-grid-vignette"></div>
    {/if}
</div>
