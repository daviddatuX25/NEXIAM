<script lang="ts">
  import { onMount, untrack } from 'svelte';
  import { router, usePage } from '@inertiajs/svelte';
  import { Button } from '@/Components/ui/button';
  import {
    canShowPwaInstallSuggestion,
    dismissPwaInstallSuggestion,
    getPwaInstallInstructions,
    getPwaInstallSnapshot,
    isPwaInstallSuggestionDismissed,
    pwaInstallDismissalKey,
    promptPwaInstallFromUserGesture,
    registerPwaInstallUi,
    subscribePwaInstall,
    type PwaInstallScope,
    type PwaInstallSnapshot,
  } from '@/lib/pwa-installation.svelte';
  import { walkthroughDialogActive, walkthroughLaunchBlocked } from '@/lib/walkthrough/coordinator';

  let { scope }: { scope: PwaInstallScope } = $props();
  const page = usePage<{
    [key: string]: unknown;
    clearance?: { status?: string } | null;
    admission_clearance?: { status?: string } | null;
    applicant_home?: { admission_clearance?: { status?: string } } | null;
  }>();
  let install = $state<PwaInstallSnapshot>(getPwaInstallSnapshot());
  let visible = $state(false);
  let installMessage = $state('');
  let isMobile = $state(false);
  const instructions = $derived(getPwaInstallInstructions(install.platform));
  let checkCurrentConditions = $state<(() => void) | null>(null);

  $effect(() => {
    scope;
    install;
    isMobile;
    page.props;
    page.component;
    page.url;
    checkCurrentConditions?.();
  });

  function eligiblePage(): boolean {
    const component = String(page.component ?? '');
    const path = String(page.url ?? '/').split('?')[0];
    const props = page.props ?? {};
    const clearanceStatus = props.clearance?.status
      ?? props.admission_clearance?.status
      ?? props.applicant_home?.admission_clearance?.status;
    if (scope.surface === 'applicant' && clearanceStatus === 'confirmed') {
      return false;
    }
    if (/^(?:Auth\/(?:Login|AppLaunch|TwoFactorChallenge|MfaChallenge)|Applicant\/Setup|Staff\/(?:MfaChallenge|TwoFactorChallenge|SecuritySetup))$/i.test(component)) {
      return false;
    }

    return !/(?:^|\/)auth\/(?:mfa|two-factor|security-setup)(?:\/|$)/i.test(path)
      && path !== '/applicant/setup';
  }

  function updateVisibility(now: number, readyAt: number): void {
    const blocked = walkthroughDialogActive() || walkthroughLaunchBlocked();
    visible = now >= readyAt && canShowPwaInstallSuggestion({
      scope,
      mobile: isMobile,
      routeEligible: eligiblePage(),
      standalone: install.standalone,
      installationEventObserved: install.installationEventObserved,
      dismissed: isPwaInstallSuggestionDismissed(scope),
      blocked,
    });
  }

  function dismiss(): void {
    dismissPwaInstallSuggestion(scope);
    visible = false;
  }

  async function installFromClick(): Promise<void> {
    installMessage = '';
    const outcome = await promptPwaInstallFromUserGesture();
    if (outcome === 'accepted') {
      installMessage = 'Your browser accepted the install request. Installation may still depend on the browser.';
    } else if (outcome === 'dismissed') {
      installMessage = 'The browser closed the install prompt. You can use the installation steps below instead.';
    } else {
      installMessage = 'The native install option is no longer available. Use the installation steps below instead.';
    }
  }

  onMount(() => {
    let unregisterUi: (() => void) | null = null;
    const unsubscribe = subscribePwaInstall((snapshot) => {
      install = snapshot;
    });
    const mobileQuery = typeof window.matchMedia === 'function'
      ? window.matchMedia('(max-width: 767px)')
      : null;
    const syncUiReadiness = (): void => {
      const ready = isMobile && pwaInstallDismissalKey(scope) !== null && eligiblePage();
      if (ready && !unregisterUi) {
        unregisterUi = registerPwaInstallUi();
      } else if (!ready && unregisterUi) {
        unregisterUi();
        unregisterUi = null;
      }
    };
    const syncMobile = (): void => {
      isMobile = mobileQuery?.matches ?? false;
      syncUiReadiness();
    };
    syncMobile();
    mobileQuery?.addEventListener?.('change', syncMobile);
    let lastIdentity = '';
    let navigationTimer: number | undefined;
    let readyAt = Date.now() + 1500;
    const check = (): void => {
      const identity = `${pwaInstallDismissalKey(scope) ?? ''}:${page.component ?? ''}:${String(page.url ?? '/').split('?')[0]}`;
      if (identity !== lastIdentity) {
        lastIdentity = identity;
        readyAt = Date.now() + 1500;
        visible = false;
        if (navigationTimer !== undefined) window.clearTimeout(navigationTimer);
        navigationTimer = window.setTimeout(check, 1500);
      }
      syncUiReadiness();
      updateVisibility(Date.now(), readyAt);
    };
    let disposed = false;
    let safetyQueued = false;
    const scheduleCheck = (): void => {
      if (disposed || safetyQueued) return;
      safetyQueued = true;
      queueMicrotask(() => {
        safetyQueued = false;
        if (!disposed) untrack(check);
      });
    };

    const removeNavigate = router.on?.('navigate', () => {
      lastIdentity = '';
      scheduleCheck();
    }) ?? (() => {});
    checkCurrentConditions = scheduleCheck;
    const observer = typeof MutationObserver === 'undefined' || !document.body
      ? null
      : new MutationObserver(scheduleCheck);
    observer?.observe(document.body, {
      attributes: true,
      attributeFilter: ['aria-modal', 'data-camera-active', 'data-walkthrough-blocker', 'hidden', 'open', 'role'],
      childList: true,
      subtree: true,
    });
    document.addEventListener('focusin', scheduleCheck, true);
    document.addEventListener('focusout', scheduleCheck, true);
    document.addEventListener('input', scheduleCheck, true);
    document.addEventListener('change', scheduleCheck, true);
    scheduleCheck();

    return () => {
      disposed = true;
      unsubscribe();
      unregisterUi?.();
      mobileQuery?.removeEventListener?.('change', syncMobile);
      removeNavigate();
      checkCurrentConditions = null;
      if (navigationTimer !== undefined) {
        window.clearTimeout(navigationTimer);
      }
      observer?.disconnect();
      document.removeEventListener('focusin', scheduleCheck, true);
      document.removeEventListener('focusout', scheduleCheck, true);
      document.removeEventListener('input', scheduleCheck, true);
      document.removeEventListener('change', scheduleCheck, true);
    };
  });
</script>

{#if visible}
  <aside class="mb-4 flex flex-col gap-3 rounded-xl border border-primary/20 bg-primary/5 p-3 sm:flex-row sm:items-start sm:justify-between" aria-label="Optional app installation suggestion">
    <div class="flex items-start gap-3 min-w-0">
      <img
        src="/assets/branding/nexiam/nexiam-xiam-icon-192.png"
        alt="NEXIAM App Icon"
        class="mt-0.5 size-9 shrink-0 rounded-xl border border-primary/30 shadow-2xs object-cover"
      />
      <div class="min-w-0 space-y-1">
        <p class="text-sm font-semibold">Add NEXIAM to your Home screen?</p>
        <p class="text-xs text-muted-foreground">This optional shortcut makes NEXIAM easier to open. Alerts are managed separately.</p>
      </div>
    </div>
    <div class="space-y-2">
      <details class="pt-1 text-xs">
        <summary class="min-h-14 cursor-pointer py-2 font-medium text-primary underline underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">Installation steps</summary>
        <div class="space-y-1 pl-1">
          <p class="font-medium">{instructions.heading}</p>
          <ol class="list-decimal space-y-1 pl-5 text-muted-foreground">
            {#each instructions.steps as step (step)}
              <li>{step}</li>
            {/each}
          </ol>
        </div>
      </details>
      {#if installMessage}<p role="status" class="text-xs text-muted-foreground">{installMessage}</p>{/if}
    </div>
    <div class="flex shrink-0 flex-wrap items-center gap-2">
      {#if install.available && !install.standalone}
        <Button type="button" size="sm" class="min-h-14" onclick={installFromClick}>Install app</Button>
      {/if}
      <Button type="button" variant="ghost" size="sm" class="min-h-14" onclick={dismiss}>Not now</Button>
    </div>
  </aside>
{/if}
