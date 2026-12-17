<script>
    import { MoreVertical } from 'lucide-svelte';
    import { onDestroy, onMount, tick } from 'svelte';

    let { compact = false, primary, children } = $props();
    let details;
    let trigger;
    let menu;
    let cleanup;
    let position = $state({ x: 0, y: 0, maxHeight: 0 });
    let hasActions = $state(false);
    let positioned = $state(false);
    let isOpen = $state(!compact);

    let previousCompact = compact;
    $effect(() => {
        if (compact === previousCompact) return;
        const focused = document.activeElement;
        if (compact && menu?.contains(focused)) {
            isOpen = true;
        } else {
            isOpen = !compact;
            if (!compact && focused === trigger) {
                void tick().then(() => menu?.querySelector('button:not(:disabled), a[href]')?.focus());
            }
        }
        previousCompact = compact;
    });

    onMount(() => {
        const updateActions = () => {
            hasActions = Boolean(menu?.querySelector('button, a'));
        };
        const observer = new MutationObserver(updateActions);
        observer.observe(menu, { childList: true, subtree: true });
        updateActions();
        return () => observer.disconnect();
    });

    async function handleToggle() {
        cleanup?.();
        cleanup = undefined;
        if (!compact || !details?.open) {
            positioned = false;
            return;
        }
        await tick();
        if (!compact || !details?.open || !trigger || !menu) return;
        const updatePosition = () => {
            const anchor = trigger.getBoundingClientRect();
            const panel = menu.getBoundingClientRect();
            positioned = true;
            const scrollport = trigger.closest('main')?.getBoundingClientRect();
            const top = Math.max(0, scrollport?.top ?? 0) + 8;
            const bottom = Math.min(window.innerHeight, scrollport?.bottom ?? window.innerHeight) - 8;
            const left = Math.max(0, scrollport?.left ?? 0) + 8;
            const right = Math.min(window.innerWidth, scrollport?.right ?? window.innerWidth) - 8;
            const maxHeight = Math.max(44, bottom - top);
            const height = Math.min(panel.height, maxHeight);
            const x = Math.max(left, Math.min(anchor.right - panel.width, right - panel.width));
            const below = anchor.bottom + 8;
            const y = below + height <= bottom
                ? below
                : Math.max(top, Math.min(anchor.top - height - 8, bottom - height));
            position = { x: x - anchor.left, y: y - anchor.top, maxHeight };
        };
        const observer = new ResizeObserver(updatePosition);
        observer.observe(trigger);
        observer.observe(menu);
        window.addEventListener('resize', updatePosition);
        window.addEventListener('scroll', updatePosition, true);
        updatePosition();
        cleanup = () => {
            observer.disconnect();
            window.removeEventListener('resize', updatePosition);
            window.removeEventListener('scroll', updatePosition, true);
        };
    }
    onDestroy(() => cleanup?.());

    function handleKeydown(event) {
        if (compact && event.key === 'Escape' && details?.open && details.contains(document.activeElement)) {
            event.stopPropagation();
            details.open = false;
            trigger?.focus();
        }
    }

    function handlePointerDown(event) {
        if (compact && details?.open && !details.contains(event.target)) {
            details.open = false;
        }
    }
</script>

<svelte:window onkeydown={handleKeydown} onpointerdown={handlePointerDown} />

<div class="flex min-w-0 flex-wrap items-start gap-2">
    {#if primary}
        {@render primary()}
    {/if}
    <details bind:this={details} bind:open={isOpen} class="relative" class:hidden={compact && !hasActions} ontoggle={handleToggle}>
        <summary
            bind:this={trigger}
            class:hidden={!compact}
            class="border-border bg-card hover:bg-muted focus-visible:ring-ring flex size-[44px] cursor-pointer list-none items-center justify-center rounded-lg border focus-visible:ring-2 focus-visible:outline-none [&::-webkit-details-marker]:hidden"
            aria-label="More session actions"
        >
            <MoreVertical class="size-4" aria-hidden="true" />
        </summary>
        <div bind:this={menu} style={compact ? `left:${position.x}px;top:${position.y}px;max-height:${position.maxHeight || 9999}px;visibility:${positioned ? 'visible' : 'hidden'}` : undefined} class={compact
            ? 'border-border bg-popover text-popover-foreground absolute z-50 flex w-72 max-w-[calc(100vw-2rem)] flex-col gap-2 overflow-y-auto rounded-lg border p-2 shadow-lg [&_a]:min-h-[44px] [&_a]:w-full [&_a]:justify-start [&_button]:min-h-[44px] [&_button]:w-full [&_button]:justify-start'
            : 'flex flex-wrap items-center gap-2'}>
            {@render children?.()}
        </div>
    </details>
</div>
