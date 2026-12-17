<script lang="ts">
  import { onMount } from 'svelte';
  import { Button } from '@/Components/ui/button';
  import {
    getPwaInstallInstructions,
    getPwaInstallSnapshot,
    promptPwaInstallFromUserGesture,
    registerPwaInstallUi,
    subscribePwaInstall,
    type PwaInstallSnapshot,
  } from '@/lib/pwa-installation.svelte';

  let install = $state<PwaInstallSnapshot>(getPwaInstallSnapshot());
  let installMessage = $state('');
  const instructions = $derived(getPwaInstallInstructions(install.platform));

  onMount(() => {
    const unregisterUi = registerPwaInstallUi();
    const unsubscribe = subscribePwaInstall((snapshot) => {
      install = snapshot;
    });

    return () => {
      unsubscribe();
      unregisterUi();
    };
  });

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
</script>

<section class="space-y-2" aria-labelledby="pwa-install-controls-title">
  <div class="flex items-center gap-3">
    <img
      src="/assets/branding/nexiam/nexiam-xiam-icon-192.png"
      alt="NEXIAM App Icon"
      class="size-9 shrink-0 rounded-xl border border-border/80 shadow-2xs object-cover"
    />
    <div class="space-y-0.5 min-w-0">
      <h3 id="pwa-install-controls-title" class="text-xs font-semibold">Install NEXIAM</h3>
      {#if install.standalone}
        <p class="text-xs text-muted-foreground">This page is open in the app’s standalone display mode.</p>
      {:else}
        <p class="text-[11px] text-muted-foreground">Add a convenient NEXIAM shortcut to your device.</p>
      {/if}
    </div>
  </div>

  {#if install.available && !install.standalone}
    <Button type="button" variant="outline" size="sm" class="min-h-14 w-full justify-start" onclick={installFromClick}>
      Install NEXIAM
    </Button>
  {/if}

  <details class="space-y-2 text-xs">
    <summary class="min-h-14 cursor-pointer py-2 font-medium text-primary underline underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
      How to install from this browser
    </summary>
    <div class="space-y-2 pl-1">
      <p class="font-medium">{instructions.heading}</p>
      <ol class="list-decimal space-y-1 pl-5 text-muted-foreground">
        {#each instructions.steps as step (step)}
          <li>{step}</li>
        {/each}
      </ol>
      <p class="text-muted-foreground">You can return to these steps any time. Alerts are managed separately in Display &amp; Accessibility.</p>
    </div>
  </details>

  {#if installMessage}
    <p class="text-xs text-muted-foreground" role="status">{installMessage}</p>
  {/if}
</section>
