<script lang="ts">
  import { onMount } from 'svelte';
  import { usePage } from '@inertiajs/svelte';
  import { Bell, X } from 'lucide-svelte';
  import { Button } from '@/Components/ui/button';
  import {
    isPushSupported,
    getNotificationPermission,
    subscribeToPush,
  } from '@/lib/push-notifications';
  import { error, success } from '@/lib/toast';

  const STORAGE_KEY = 'nexiam:applicant:alerts-prompt:dismissed:v1';

  let visible = $state(false);
  let loading = $state(false);

  const page = usePage<{
    auth?: { user?: { is_applicant?: boolean; id?: number | string } };
    clearance?: { status?: string } | null;
    admission_clearance?: { status?: string } | null;
    applicant_home?: { admission_clearance?: { status?: string } } | null;
  }>();

  onMount(() => {
    checkVisibility();
  });

  function checkVisibility() {
    if (!isPushSupported()) {
      visible = false;
      return;
    }

    // Do not show if permission was already granted or explicitly denied in browser settings
    if (getNotificationPermission() !== 'default') {
      visible = false;
      return;
    }

    // Do not prompt if confirmed clearance is reached
    const props = page.props ?? {};
    const clearanceStatus = props.clearance?.status
      ?? props.admission_clearance?.status
      ?? props.applicant_home?.admission_clearance?.status;
    if (clearanceStatus === 'confirmed') {
      visible = false;
      return;
    }

    // Check if dismissed in this browser session/storage
    try {
      if (sessionStorage.getItem(STORAGE_KEY) === 'dismissed' || localStorage.getItem(STORAGE_KEY) === 'dismissed') {
        visible = false;
        return;
      }
    } catch {}

    visible = true;
  }

  async function handleEnable() {
    if (loading) return;
    loading = true;
    try {
      const res = await subscribeToPush();
      if (res.success) {
        visible = false;
        success('Device alerts enabled.');
      } else {
        error(res.error ?? 'Could not enable device alerts.');
      }
    } finally {
      loading = false;
    }
  }

  function handleDismiss() {
    visible = false;
    try {
      sessionStorage.setItem(STORAGE_KEY, 'dismissed');
      localStorage.setItem(STORAGE_KEY, 'dismissed');
    } catch {}
  }
</script>

{#if visible}
  <aside
    class="mb-4 flex flex-col gap-3 rounded-xl border border-primary/25 bg-primary/5 p-3.5 sm:flex-row sm:items-center sm:justify-between shadow-2xs"
    aria-label="Device alert notification prompt"
  >
    <div class="flex items-start gap-3 min-w-0">
      <div class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
        <Bell class="size-4" aria-hidden="true" />
      </div>
      <div class="min-w-0 space-y-0.5">
        <p class="text-sm font-semibold text-foreground">Turn on device alerts for exam updates?</p>
        <p class="text-xs text-muted-foreground">Receive background updates for scheduling changes, test session announcements, and clearance.</p>
      </div>
    </div>
    <div class="flex shrink-0 items-center gap-2 self-end sm:self-center">
      <Button
        type="button"
        size="sm"
        disabled={loading}
        onclick={handleEnable}
      >
        {loading ? 'Enabling…' : 'Turn on alerts'}
      </Button>
      <Button
        type="button"
        variant="ghost"
        size="sm"
        onclick={handleDismiss}
      >
        Not now
      </Button>
    </div>
  </aside>
{/if}
