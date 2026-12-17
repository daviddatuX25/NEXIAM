<script>
  import { Button } from '@/Components/ui/button';
  import { Download } from 'lucide-svelte';

  let {
    attemptId,
    combinedTemplateId = null,
    permitTemplateId = null,
  } = $props();

  let busyTemplateId = $state(null);
  let errorMessage = $state('');

  const genericQueueFailure = 'The ICAT form could not be queued. Please retry.';
  const genericRenderFailure = 'The ICAT form could not be rendered. Please retry.';

  function fitGuidance(payload) {
    if (typeof payload?.email_fit_guidance === 'string' && payload.email_fit_guidance.trim()) {
      return payload.email_fit_guidance;
    }

    if (
      (payload?.safe_error === 'icat_email_does_not_fit' || payload?.error === 'icat_email_does_not_fit')
      && typeof payload?.message === 'string'
      && payload.message.trim()
    ) {
      return payload.message;
    }

    const documentErrors = payload?.errors?.document;
    if (Array.isArray(documentErrors)) {
      const guidance = documentErrors.find((message) =>
        typeof message === 'string' && message.toLowerCase().includes('email address does not fit')
      );
      if (guidance) return guidance;
    }

    return null;
  }

  async function responsePayload(response) {
    const payload = await response.json().catch(() => null);
    return payload && typeof payload === 'object' && !Array.isArray(payload) ? payload : {};
  }
  async function requestDownload(templateId) {
    if (!attemptId || !templateId || busyTemplateId !== null) return;
    busyTemplateId = templateId;
    errorMessage = '';

    try {
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
      const response = await fetch('/document-printing/render', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({
          template_id: templateId,
          surface_key: 'icat_application_form',
          grain: 'student',
          attempt_ids: [attemptId],
        }),
      });
      const payload = await responsePayload(response);
      if (!response.ok) {
        throw new Error(fitGuidance(payload) ?? payload.errors?.document?.[0] ?? payload.message ?? genericQueueFailure);
      }
      if (typeof payload.status !== 'string') {
        throw new Error(genericQueueFailure);
      }
      let job = payload;
      const statusUrl = job.status_url;
      const deadline = Date.now() + 90000;
      while (job.status !== 'ready' && Date.now() < deadline) {
        if (job.status === 'failed') throw new Error(fitGuidance(job) ?? genericRenderFailure);
        if (!statusUrl) throw new Error('The ICAT print status is unavailable. Please retry.');
        await new Promise((resolve) => setTimeout(resolve, 1000));
        const statusResponse = await fetch(statusUrl, {
          credentials: 'same-origin',
          headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        const statusPayload = await responsePayload(statusResponse);
        if (!statusResponse.ok) throw new Error(fitGuidance(statusPayload) ?? genericRenderFailure);
        if (typeof statusPayload.status !== 'string') throw new Error(genericRenderFailure);
        job = statusPayload;
        if (job.status === 'failed') throw new Error(fitGuidance(job) ?? genericRenderFailure);
      }
      if (job.status !== 'ready' || !job.download_url) {
        throw new Error('The ICAT form is still processing. Please retry shortly.');
      }
      window.location.assign(job.download_url);
    } catch (error) {
      errorMessage = error instanceof Error ? error.message : 'The ICAT form could not be downloaded. Please retry.';
    } finally {
      busyTemplateId = null;
    }
  }
</script>

<div class="space-y-3">
  <div class="rounded-md border bg-background p-3 text-sm">
    <h3 class="font-medium">Before completing {permitTemplateId && !combinedTemplateId ? 'Form 1b permit' : 'Form 1a / 1b'}</h3>
    <ul class="mt-2 list-disc space-y-1 pl-5">
      {#if permitTemplateId && !combinedTemplateId}
        <li>Copy the Form 1b date, room, and time only from the current published exam schedule.</li>
        <li>Do not use draft, tentative, cancelled, or unpublished details.</li>
      {:else}
        <li>For the paper application path, complete the applicable applicant fields in Form 1a clearly and legibly; leave personnel-only fields for authorized staff.</li>
        <li>Already have a paper form? Complete it by hand; you do not need to print another copy.</li>
        <li>Your submitted online application is already recorded. This guide does not submit another application. Follow the Registrar’s instructions about any paper form you need to provide. Downloading and printing a copy are optional.</li>
        <li>Copy Form 1b date, room, and time only from the current published exam schedule. Do not use draft, tentative, cancelled, or unpublished details.</li>
      {/if}
    </ul>
  </div>
  <div class="flex flex-wrap gap-2">
    {#if combinedTemplateId}
      <Button type="button" variant="outline" class="min-h-[44px] gap-2" disabled={busyTemplateId !== null} onclick={() => requestDownload(combinedTemplateId)}>
        <Download class="size-4" />
        {busyTemplateId === combinedTemplateId ? 'Preparing…' : 'Download ICAT Form 1a / 1b'}
      </Button>
    {/if}
    {#if permitTemplateId}
      <Button type="button" variant="outline" class="min-h-[44px] gap-2" disabled={busyTemplateId !== null} onclick={() => requestDownload(permitTemplateId)}>
        <Download class="size-4" />
        {busyTemplateId === permitTemplateId ? 'Preparing…' : 'Download Form 1b permit cut'}
      </Button>
    {/if}
  </div>
  {#if errorMessage}
    <p class="text-sm text-destructive" role="alert">{errorMessage}</p>
  {/if}
</div>
