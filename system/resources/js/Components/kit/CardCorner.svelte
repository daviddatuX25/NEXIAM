<script>
  /** Decorative only. Host cards must establish a relative, isolated stacking context. */
  let { icon: Icon = null, tone = 'primary' } = $props();

  const tones = {
    primary: 'text-crimson',
    info: 'text-sky-600 dark:text-sky-400',
    warning: 'text-amber-600 dark:text-amber-400',
    success: 'text-pine',
    neutral: 'text-muted-foreground',
  };
</script>

{#if Icon}
  <span data-card-corner aria-hidden="true" class="card-corner {tones[tone] ?? tones.primary}">
    <span class="corona"></span>
    <span class="glyph"><Icon class="size-16" strokeWidth={1.5} /></span>
  </span>
{/if}

<style>
  [data-card-corner].card-corner {
    position: absolute;
    inset: 0;
    margin: 0;
    z-index: -1;
    overflow: hidden;
    border-radius: inherit;
    pointer-events: none;
  }

  :global([data-card-corner] ~ *) {
    isolation: isolate;
  }

  [data-card-corner] .corona {
    position: absolute;
    top: auto;
    bottom: -4rem;
    right: -4rem;
    width: 14rem;
    height: 14rem;
    border-radius: 50%;
    background: currentColor;
    opacity: 0.035;
  }

  [data-card-corner] .glyph {
    position: absolute;
    top: auto;
    bottom: -1.5rem;
    right: -1.5rem;
    transform: none;
    opacity: 0.055;
  }

  [data-card-corner] .glyph :global(svg) {
    width: 8rem;
    height: 8rem;
  }

  @media (forced-colors: active) {
    .card-corner { display: none; }
  }

  @media print {
    .card-corner { display: none; }
  }
</style>
