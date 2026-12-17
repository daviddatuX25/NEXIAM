<script>
  import { cn } from '@/lib/utils.js';
  import CardCorner from '@/Components/kit/CardCorner.svelte';

  let {
    class: className = '',
    variant = 'default', // 'default' | 'glass' | 'interactive' | 'craft' | 'solid'
    accent = null, // null | 'primary' | 'info' | 'warning' | 'success' | 'neutral'
    icon: Icon = null, // Optional Lucide component for top-right "peeking sun" horizon watermark
    children,
    ...restProps
  } = $props();

  const accentClasses = {
    primary: 'before:absolute before:inset-x-0 before:top-0 before:z-10 before:h-[2.5px] before:bg-crimson',
    info: 'before:absolute before:inset-x-0 before:top-0 before:z-10 before:h-[2.5px] before:bg-sky-600 dark:before:bg-sky-400',
    warning: 'before:absolute before:inset-x-0 before:top-0 before:z-10 before:h-[2.5px] before:bg-amber-600 dark:before:bg-amber-400',
    success: 'before:absolute before:inset-x-0 before:top-0 before:z-10 before:h-[2.5px] before:bg-pine',
    neutral: 'before:absolute before:inset-x-0 before:top-0 before:z-10 before:h-[2.5px] before:bg-foreground/25',
  };

</script>

<div
  class={cn(
    'group/bento relative isolate overflow-hidden rounded-[var(--radius,0.5rem)] transition-all duration-200',
    variant === 'glass'
      ? 'border border-border bg-card-solid shadow-sm'
      : variant === 'craft'
        ? 'craft-card-depth'
        : variant === 'solid'
          ? 'border border-border bg-card-solid shadow-sm'
          : 'border border-border bg-card-solid shadow-sm',
    variant === 'interactive' && 'motion-safe:hover:-translate-y-0.5 hover:border-crimson/45 hover:shadow-md cursor-pointer',
    accent && accentClasses[accent],
    className
  )}
  {...restProps}
>
  <CardCorner icon={Icon} tone={accent ?? 'primary'} />
  {@render children?.()}
</div>
