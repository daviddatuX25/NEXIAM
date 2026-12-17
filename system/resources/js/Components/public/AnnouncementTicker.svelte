<script module>
    let visitPaused = false;
</script>

<script>
    import { Link } from '@inertiajs/svelte';
    import { onMount, tick } from 'svelte';
    import { ChevronRight } from 'lucide-svelte';

    let { alerts = [] } = $props();
    let rail = $state(null);
    let originalGroup = $state(null);
    let userPaused = $state(visitPaused);
    let hovered = $state(false);
    let focused = $state(false);
    let pointerHeld = $state(false);
    let pageVisible = $state(true);
    let reducedMotion = $state(false);
    let trailerRepeats = $state(1);
    let cycleWidth = 0;
    let frame = 0;
    let lastTime = 0;
    let position = 0;
    let measureVersion = 0;
    const items = $derived(alerts.slice(0, 6));
    const stopped = $derived(
        userPaused ||
            hovered ||
            focused ||
            pointerHeld ||
            !pageVisible ||
            reducedMotion ||
            items.length === 0,
    );

    function cancelFrame() {
        if (frame) cancelAnimationFrame(frame);
        frame = 0;
        lastTime = 0;
    }

    function schedule() {
        if (!stopped && !frame) frame = requestAnimationFrame(advance);
    }

    function advance(time) {
        frame = 0;
        if (stopped || !rail || !cycleWidth) return;
        const elapsed = lastTime ? Math.min(time - lastTime, 100) : 0;
        lastTime = time;
        position = (position + elapsed * 0.025) % cycleWidth;
        rail.scrollLeft = position;
        schedule();
    }

    function measure() {
        if (!rail || !originalGroup?.parentElement) return;
        const gap =
            parseFloat(
                getComputedStyle(originalGroup.parentElement).columnGap || '0',
            ) || 0;
        const width = originalGroup.getBoundingClientRect().width;
        cycleWidth = width + gap;
        if (cycleWidth > 1 && rail.clientWidth > 0) {
            const needed = Math.max(1, Math.ceil(rail.clientWidth / cycleWidth) + 1);
            if (needed !== trailerRepeats) {
                trailerRepeats = needed;
            }
        }
        position = cycleWidth > 0 ? rail.scrollLeft % cycleWidth : 0;
        if (stopped) cancelFrame();
        else schedule();
    }

    function persistStop() {
        userPaused = true;
        visitPaused = true;
        cancelFrame();
    }

    function onWheel(event) {
        if (event.deltaX || event.deltaY) persistStop();
    }

    function syncVisibility() {
        pageVisible = document.visibilityState === 'visible';
        if (stopped) cancelFrame();
        else schedule();
    }

    function syncMotion(event) {
        reducedMotion = event.matches;
        measure();
    }

    onMount(() => {
        const motionPreference = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        );
        const resizeObserver = new ResizeObserver(measure);
        motionPreference.addEventListener('change', syncMotion);
        document.addEventListener('visibilitychange', syncVisibility);
        pageVisible = document.visibilityState === 'visible';
        reducedMotion = motionPreference.matches;

        let observedRail = null;
        let observedGroup = null;
        const reconcileObservedElements = () => {
            if (observedRail !== rail) {
                if (observedRail) {
                    resizeObserver.unobserve(observedRail);
                    observedRail.removeEventListener('wheel', onWheel);
                }
                observedRail = rail;
                if (observedRail) {
                    resizeObserver.observe(observedRail);
                    observedRail.addEventListener('wheel', onWheel, {
                        passive: true,
                    });
                }
            }
            if (observedGroup !== originalGroup) {
                if (observedGroup) resizeObserver.unobserve(observedGroup);
                observedGroup = originalGroup;
                if (observedGroup) resizeObserver.observe(observedGroup);
            }
        };

        const settle = async () => {
            const version = ++measureVersion;
            await tick();
            if (version !== measureVersion) return;
            reconcileObservedElements();
            measure();
        };
        void settle();

        return () => {
            measureVersion++;
            cancelFrame();
            resizeObserver.disconnect();
            observedRail?.removeEventListener('wheel', onWheel);
            motionPreference.removeEventListener('change', syncMotion);
            document.removeEventListener('visibilitychange', syncVisibility);
        };
    });

    $effect(() => {
        items;
        if (typeof window !== 'undefined') {
            const version = ++measureVersion;
            void tick().then(() => {
                if (version !== measureVersion || !rail || !originalGroup)
                    return;
                measure();
            });
        }
    });

    $effect(() => {
        if (stopped) cancelFrame();
        else schedule();
    });
</script>

{#if items.length > 0}
    <div class="border-border/60 bg-muted/45 text-foreground border-b">
        <div
            class="mx-auto flex min-h-9 max-w-7xl items-center px-4 sm:px-6 lg:px-8"
            role="region"
            aria-label="Public notices"
            title="Hover or press Escape to pause moving notices."
            onmouseenter={() => (hovered = true)}
            onmouseleave={() => { hovered = false; pointerHeld = false; }}
            onfocusin={() => (focused = true)}
            onfocusout={(event) => {
                if (!event.currentTarget.contains(event.relatedTarget))
                    focused = false;
            }}
            onpointerdown={() => (pointerHeld = true)}
            onpointerup={() => (pointerHeld = false)}
            onpointercancel={() => (pointerHeld = false)}
            onkeydown={(event) => {
                if (event.key === 'Escape') persistStop();
            }}
        >
            <span class="sr-only">
                Moving notice titles stop when hovered or focused. Press Escape or
                press and hold here to stop them for this visit.
            </span>
            <div
                bind:this={rail}
                class="ticker-rail-mask scrollbar-none min-w-0 flex-1 overflow-x-hidden focus-visible:ring-ring focus-visible:ring-2 focus-visible:outline-none sm:overflow-x-auto"
                role="region"
                aria-label="Official notice titles"
                tabindex="0"
                onscroll={() => {
                    if (stopped && rail && cycleWidth)
                        position = rail.scrollLeft % cycleWidth;
                }}
            >
                <div class="flex w-max items-center whitespace-nowrap">
                    <div
                        bind:this={originalGroup}
                        class="flex shrink-0 items-center"
                    >
                        {#each items as alert (alert.id)}
                            <Link
                                href={alert.href}
                                class="group inline-flex min-h-9 shrink-0 cursor-pointer items-center gap-2 py-1 pr-10 text-xs transition-colors focus-visible:ring-ring focus-visible:outline-none focus-visible:ring-2 sm:pr-14"
                            >
                                {@render NoticeContent(alert)}
                            </Link>
                        {/each}
                    </div>
                    {#each Array.from({ length: trailerRepeats }, (_, copyIndex) => copyIndex) as copyIndex (copyIndex)}
                        <div
                            class="flex shrink-0 items-center"
                            aria-hidden="true"
                        >
                            {#each items as alert (`trailer-${copyIndex}-${alert.id}`)}
                                <Link
                                    href={alert.href}
                                    tabindex={-1}
                                    class="group inline-flex min-h-9 shrink-0 cursor-pointer items-center gap-2 py-1 pr-10 text-xs transition-colors sm:pr-14"
                                >
                                    {@render NoticeContent(alert)}
                                </Link>
                            {/each}
                        </div>
                    {/each}
                </div>
            </div>
        </div>
    </div>
{/if}

{#snippet NoticeContent(alert)}
    <span
        class={`size-1.5 shrink-0 rounded-full ${
            alert.priority === 'urgent'
                ? 'bg-amber-500'
                : alert.is_featured
                  ? 'bg-primary'
                  : 'bg-muted-foreground/60'
        }`}
        aria-hidden="true"
    ></span>
    {#if alert.priority === 'urgent'}
        <span class="font-semibold tracking-wide text-amber-700 uppercase dark:text-amber-300">
            Urgent:
        </span>
    {/if}
    <span class="text-foreground group-hover:text-primary max-w-xs truncate font-medium underline-offset-4 transition-colors group-hover:underline sm:max-w-none">
        {alert.title}
    </span>
    {#if alert.source_tag}
        <span class="text-muted-foreground shrink-0">
            — {alert.source_tag}
        </span>
    {/if}
    <ChevronRight
        class="text-muted-foreground/70 group-hover:text-primary size-3.5 shrink-0 transition-transform group-hover:translate-x-0.5"
        aria-hidden="true"
    />
    <span class="text-border pl-4 select-none shrink-0" aria-hidden="true">•</span>
{/snippet}

<style>
    .ticker-rail-mask {
        -ms-overflow-style: none;
        scrollbar-width: none;
        mask-image: linear-gradient(to right, transparent, black 12px, black calc(100% - 12px), transparent);
    }

    .ticker-rail-mask::-webkit-scrollbar {
        display: none;
    }
</style>
