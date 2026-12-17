<script>
  import CardCorner from '@/Components/kit/CardCorner.svelte';
  let {
    id = '',
    title = '',
    subtitle = '',
    accent = null, // null | 'primary' | 'info' | 'warning' | 'success' | 'neutral'
    icon: Icon = null, // Optional Lucide component for top-right "peeking sun" horizon watermark
    status = null,
    selection = null,
    leading = null,
    titleSuffix = null,
    summary = null,
    details = null,
    actions = null,
    expanded = $bindable(),
  } = $props();

  const isExpanded = $derived(Boolean(expanded));
  const detailsId = $derived(`card-details-${id}`);

  const accentBarClass = $derived(
    accent === 'primary'
      ? 'before:absolute before:inset-x-0 before:top-0 before:z-10 before:h-[3px] before:bg-primary/85'
      : accent === 'info'
        ? 'before:absolute before:inset-x-0 before:top-0 before:z-10 before:h-[3px] before:bg-sky-500/85'
        : accent === 'warning'
          ? 'before:absolute before:inset-x-0 before:top-0 before:z-10 before:h-[3px] before:bg-amber-500/85'
          : accent === 'success'
            ? 'before:absolute before:inset-x-0 before:top-0 before:z-10 before:h-[3px] before:bg-emerald-500/85'
            : accent === 'neutral'
              ? 'before:absolute before:inset-x-0 before:top-0 before:z-10 before:h-[3px] before:bg-foreground/35'
              : ''
  );

</script>
<li
  class="group relative isolate flex min-w-0 flex-col justify-between overflow-hidden rounded-xl border border-border/90 bg-gradient-to-b from-card to-card-solid/95 shadow-[inset_0_1px_0_0_rgba(255,255,255,0.95),0_1px_3px_oklch(0.25_0.03_148/0.06),0_10px_24px_-12px_oklch(0.25_0.03_148/0.14)] transition-all duration-200 hover:border-primary/45 hover:shadow-md dark:border-border/80 dark:from-card dark:to-card dark:shadow-xs {accentBarClass}"
>
  <CardCorner icon={Icon} tone={accent ?? 'primary'} />
  <div class="min-w-0 space-y-3 p-4">
    <div class="flex items-start justify-between gap-3">
      <div class="flex min-w-0 items-start gap-2.5">
        {#if selection}
          <div class="pt-0.5">{@render selection()}</div>
        {/if}
        {#if leading}
          <div class="shrink-0">{@render leading()}</div>
        {/if}
        <div class="min-w-0">
          <div class="flex min-w-0 items-center gap-1.5">
            <h3 class="min-w-0 line-clamp-2 break-words text-sm font-bold tracking-tight text-foreground">{title}</h3>
            {#if titleSuffix}
              <div class="shrink-0">{@render titleSuffix()}</div>
            {/if}
          </div>
          {#if subtitle}
            <p class="truncate text-xs text-muted-foreground">{subtitle}</p>
          {/if}
        </div>
      </div>
      {#if status}
        <div class="shrink-0">{@render status()}</div>
      {/if}
    </div>

    {#if summary}
      <div class="text-xs text-muted-foreground">{@render summary()}</div>
    {/if}

    {#if isExpanded && details}
      <div
        id={detailsId}
        class="mt-3 space-y-2.5 rounded-lg border border-border/70 bg-muted/35 p-3 text-xs animate-in fade-in-50 duration-150"
      >
        {@render details()}
      </div>
    {/if}
  </div>

  <div class="mt-auto flex min-w-0 items-center justify-between gap-2 border-t border-border/70 bg-muted/30 px-4 py-2.5 dark:border-border/50 dark:bg-muted/20">
    <div class="min-w-0 flex-1">
      {#if actions}
        {@render actions()}
      {/if}
    </div>
    {#if details}
      <button
        type="button"
        class="inline-flex min-h-[36px] items-center gap-1 rounded-md px-2.5 text-xs font-semibold text-muted-foreground transition-colors hover:bg-background/80 hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
        aria-expanded={isExpanded}
        aria-controls={detailsId}
        onclick={() => (expanded = !isExpanded)}
      >
        <span>{isExpanded ? 'Less' : 'Details'}</span>
        <span class="text-[10px] transition-transform {isExpanded ? 'rotate-180' : ''}">▼</span>
      </button>
    {/if}
  </div>
</li>
