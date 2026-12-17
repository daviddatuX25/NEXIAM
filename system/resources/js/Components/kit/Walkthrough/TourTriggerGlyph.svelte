<script lang="ts">
  import { onMount } from 'svelte';
  import HelpCircle from 'lucide-svelte/icons/help-circle';
  import X from 'lucide-svelte/icons/x';
  import { getPageGuideCoverage } from '@/lib/walkthrough/page-guides';
  import { usePage } from '@inertiajs/svelte';
  import { getTour } from '@/lib/walkthrough/tours';
  import {
    anonymousWalkthroughScope,
    isWalkthroughExplored,
    readWalkthroughProgress,
    type WalkthroughProgressRecord,
    type WalkthroughScope,
  } from '@/lib/walkthrough/preferences';
  import {
    createWalkthroughDialogId,
    walkthroughCoordinator,
    walkthroughLaunchBlocked,
    type WalkthroughProgressEnvelope,
  } from '@/lib/walkthrough/coordinator';
  import {
    localizeStepNarration,
    localizeStepText,
  } from '@/lib/walkthrough/filipino';
  import {
    preloadWalkthroughAudio,
    resolveCachedVoiceUrl,
    unlockWalkthroughAudio,
  } from '@/lib/walkthrough/voice';

  let {
    tourKey,
    onclick,
    label = 'Xiam Guide & Tour',
    location = '',
    surface = 'default',
    revision: requestedRevision = undefined,
    pageKey = undefined,
    promptText = undefined,
    promptDelayMs = 2500,
  }: {
    tourKey: string;
    onclick: () => void;
    label?: string;
    location?: string;
    surface?: 'default' | 'anchor';
    revision?: number;
    pageKey?: string;
    promptText?: string;
    promptDelayMs?: number;
  } = $props();
  let button = $state<HTMLButtonElement | null>(null);
  let showPrompt = $state(false);
  let page: any = undefined;
  try {
    page = usePage();
  } catch {
    // The glyph can still open its local tour outside an Inertia-mounted page.
  }
  const triggerId = createWalkthroughDialogId();
  const progressEnvelope = $derived(
    page?.props?.walkthroughProgress as WalkthroughProgressEnvelope | null | undefined,
  );
  const scope: WalkthroughScope = $derived(
    progressEnvelope?.scope ?? anonymousWalkthroughScope(),
  );
  const serverRecords: WalkthroughProgressRecord[] = $derived(
    progressEnvelope?.records ?? [],
  );
  const pageCoverage = $derived(
    page ? getPageGuideCoverage(page.component, page.url) : undefined,
  );
  const progressPageKey = $derived(
    pageKey ?? (
      page && pageCoverage?.tourKey === tourKey
        ? pageCoverage.progressKey ?? `page:${pageCoverage.componentName}`
        : `tour:${tourKey}`
    ),
  );
  let discoveredRevision = $state(1);
  let coordinatorRevisionVersion = $state(0);
  const promptStorageKey = $derived(`nexiam:walkthrough:prompt:${progressPageKey}`);

  function warmupTourAudio(): void {
    if (walkthroughCoordinator.getVoiceMode() !== 'on') return;
    try {
      const def = getTour(tourKey);
      if (!def?.steps?.length) return;
      const locale = walkthroughCoordinator.getWalkthroughLocale();
      const urls: string[] = [];
      for (const step of def.steps.slice(0, 2)) {
        if (step.narrationLocale === 'off') continue;
        const shown = localizeStepText(step, locale);
        const spoken = localizeStepNarration(step, locale);
        const url = resolveCachedVoiceUrl(shown, spoken, locale);
        if (url) urls.push(url);
      }
      if (urls.length > 0) preloadWalkthroughAudio(urls);
    } catch {
      // Optional context-dependent tour lookups skip silent preload cleanly.
    }
  }

  function dismissPrompt(): void {
    showPrompt = false;
    try {
      sessionStorage.setItem(promptStorageKey, 'dismissed');
    } catch {
      // Ignore storage access restriction.
    }
  }

  onMount(() => {
    const unsubscribe = walkthroughCoordinator.subscribe(() => {
      coordinatorRevisionVersion += 1;
    });
    if (requestedRevision === undefined) {
      try {
        discoveredRevision = getTour(tourKey)?.revision ?? 1;
      } catch {
        discoveredRevision = 1;
      }
    }
    const warmupTimer = window.setTimeout(warmupTourAudio, 250);
    let promptTimer: number | undefined;
    if (promptText && !explored) {
      let alreadyDismissed: boolean;
      try {
        alreadyDismissed = sessionStorage.getItem(promptStorageKey) === 'dismissed';
      } catch {
        alreadyDismissed = false;
      }
      if (!alreadyDismissed) {
        promptTimer = window.setTimeout(() => {
          if (!explored && !walkthroughLaunchBlocked()) {
            showPrompt = true;
          }
        }, Math.max(0, promptDelayMs));
      }
    }
    return () => {
      window.clearTimeout(warmupTimer);
      if (promptTimer !== undefined) window.clearTimeout(promptTimer);
      unsubscribe();
    };
  });
  const currentRevision = $derived.by(() => {
    coordinatorRevisionVersion;
    return walkthroughCoordinator.currentRevision(
      progressPageKey,
      requestedRevision ?? discoveredRevision,
    );
  });
  const progress = $derived.by(() => {
    coordinatorRevisionVersion;
    return readWalkthroughProgress(scope, progressPageKey, currentRevision)
      ?? serverRecords.find((record) => (
        record.pageKey === progressPageKey && record.revision === currentRevision
      ))
      ?? null;
  });
  const explored = $derived.by(() => {
    coordinatorRevisionVersion;
    return isWalkthroughExplored(scope, progressPageKey, currentRevision, serverRecords);
  });

  $effect(() => {
    if (!page || !button) {
      return;
    }
    return walkthroughCoordinator.registerTrigger({
      id: triggerId,
      tourKey,
      componentName: page.component,
      url: page.url,
      element: button,
      label: button.getAttribute('aria-label') ?? '',
      location,
      open: () => onclick(),
    });
  });

  function openTour(): void {
    if (walkthroughLaunchBlocked()) {
      return;
    }
    dismissPrompt();
    unlockWalkthroughAudio();
    warmupTourAudio();
    walkthroughCoordinator.beginManual(progressPageKey, currentRevision, tourKey);
    onclick();
  }
</script>

{#snippet glyphButton()}
  <button
    bind:this={button}
    type="button"
    class="relative inline-flex size-9 shrink-0 items-center justify-center rounded-full transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 {surface === 'anchor'
      ? 'border border-white/25 bg-white/15 text-anchor-foreground hover:bg-white/25'
      : 'text-primary hover:bg-muted'} {explored ? 'opacity-70 transition-opacity hover:opacity-100' : progress ? 'opacity-95' : 'tour-ambient-wiggle tour-first-shake'}"
    aria-label={label}
    title={label}
    onpointerenter={warmupTourAudio}
    onfocus={warmupTourAudio}
    onclick={openTour}
  >
    <HelpCircle class="size-4.5" />
    {#if !explored}
      <span aria-hidden="true" class="absolute right-0.5 top-0.5 size-2 rounded-full {surface === 'anchor' ? 'bg-white ring-2 ring-anchor' : 'bg-primary ring-2 ring-background'}"></span>
    {/if}
  </button>
{/snippet}

{#if promptText}
  <div class="relative inline-flex shrink-0 items-center">
    {@render glyphButton()}
    {#if showPrompt}
      <div
        role="status"
        class="border-primary/30 bg-card/95 text-foreground absolute top-full right-0 z-40 mt-2 flex w-max max-w-64 items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-medium shadow-lg backdrop-blur-md"
      >
        <span
          aria-hidden="true"
          class="border-primary/30 bg-card/95 absolute -top-1.5 right-3 size-2.5 rotate-45 border-t border-l"
        ></span>
        <button
          type="button"
          class="hover:text-primary text-left leading-snug transition-colors focus-visible:underline focus-visible:outline-none"
          onclick={openTour}
        >
          {promptText}
        </button>
        <button
          type="button"
          class="text-muted-foreground hover:bg-muted hover:text-foreground inline-flex size-5 shrink-0 items-center justify-center rounded-full transition-colors"
          aria-label="Dismiss walkthrough tip"
          onclick={dismissPrompt}
        >
          <X class="size-3" />
        </button>
      </div>
    {/if}
  </div>
{:else}
  {@render glyphButton()}
{/if}

<style>
  .tour-ambient-wiggle {
    animation: ambient-wiggle 12s ease-in-out infinite;
    transform-origin: center;
  }

  .tour-first-shake {
    animation: first-shake 560ms ease-in-out 1, ambient-wiggle 12s ease-in-out 560ms infinite;
  }

  @keyframes ambient-wiggle {
    0%, 8.333% { transform: rotate(0deg); }
    2.778% { transform: rotate(-8deg); }
    5.556% { transform: rotate(8deg); }
    100% { transform: rotate(0deg); }
  }

  @keyframes first-shake {
    0%, 100% { transform: translateX(0) rotate(0); }
    20%, 60% { transform: translateX(-2px) rotate(-8deg); }
    40%, 80% { transform: translateX(2px) rotate(8deg); }
  }

  @media (prefers-reduced-motion: reduce) {
    .tour-ambient-wiggle,
    .tour-first-shake { animation: none; }
  }
</style>
