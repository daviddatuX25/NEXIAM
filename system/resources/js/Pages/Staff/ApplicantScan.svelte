<script>
  /* global route */
  import { usePage, router } from '@inertiajs/svelte';
  import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
  import E2PageState from '@/Pages/Admission/E2PageState.svelte';
  import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
  import ApplicantLookupSearch from '@/Components/Admission/ApplicantLookupSearch.svelte';
  import ApplicantDestinationChooser from '@/Components/kit/ApplicantDestinationChooser.svelte';
  import { Badge } from '@/Components/ui/badge';
  import { Button } from '@/Components/ui/button';
  import * as Card from '@/Components/ui/card';
  import PrintDocumentsSlot from '@/Components/DocumentTemplate/PrintDocumentsSlot.svelte';
  import { Input } from '@/Components/ui/input';
  import { Camera, QrCode, ShieldCheck, AlertCircle } from 'lucide-svelte';
  import {
    Dialog,
    DialogContent,
    DialogTitle,
    DialogDescription,
  } from '@/Components/ui/dialog';
  import { UniversalQrModal } from '@/Components/qr';

  let { page_state = 'ready', scan_result: initialScanResult = null, scanned_attempt: initialAttempt = null, destinations: initialDestinations = [], suggested_destination_key: initialSuggestedKey = null } = $props();
  const page = usePage();
  let scanResult = $state(initialScanResult);
  let scannedAttempt = $state(initialAttempt);
  let destinations = $state(Array.isArray(initialDestinations) ? initialDestinations : []);
  let suggestedDestinationKey = $state(initialSuggestedKey);
  let modalOpen = $state(false);
  let qrScannerOpen = $state(false);
  let code = $state('');
  let isResolving = $state(false);
  let errorMessage = $state('');
  let resolveVersion = 0;
  let handledExternalCode = '';
  let previousLookupContext = '';

  const resolveUrl = typeof route === 'function' ? route('staff.scan.resolve') : '/staff/scan/resolve';
  const lookupContextKey = $derived([
    page.props.auth?.user?.id ?? '',
    page.props.auth?.staff_inactivity_generation ?? '',
    page.props.practice_workspace?.id ?? page.props.practice_workspace?.key ?? '',
    JSON.stringify(page.props.auth?.user?.scope ?? {}),
  ].join(':'));
  const resolvedAttempt = $derived(scanResult?.state === 'resolved' ? scannedAttempt : null);
  const scanGuideContext = $derived({
    pageState: page_state,
    isScanning: Boolean(qrScannerOpen),
    isResolving: Boolean(isResolving),
    hasResultDialog: Boolean(modalOpen),
    scanState: scanResult?.state ?? null,
  });

  async function resolveCode(value = code) {
    const submitted = String(value).trim();
    if (!submitted || isResolving) return;
    const version = ++resolveVersion;
    isResolving = true;
    errorMessage = '';
    modalOpen = false;
    scanResult = null;
    scannedAttempt = null;
    destinations = [];
    suggestedDestinationKey = null;
    try {
      const { data } = await window.axios.post(resolveUrl, { code: submitted });
      if (version !== resolveVersion) return;
      scanResult = data.scan_result ?? null;
      scannedAttempt = data.scanned_attempt ?? null;
      destinations = Array.isArray(data.destinations) ? data.destinations : [];
      suggestedDestinationKey = typeof data.suggested_destination_key === 'string' ? data.suggested_destination_key : null;
      if (scanResult?.state === 'resolved' && scannedAttempt) {
        modalOpen = true;
      }
    } catch (error) {
      if (version === resolveVersion && error?.response?.status !== 419) {
        scanResult = { state: 'invalid', message: error?.response?.data?.scan_result?.message ?? 'Applicant code could not be resolved.' };
        scannedAttempt = null;
        destinations = [];
        suggestedDestinationKey = null;
        errorMessage = scanResult.message;
      }
    } finally {
      if (version === resolveVersion) {
        isResolving = false;
        code = '';
      }
    }
  }

  function resetLookup() {
    resolveVersion++;
    isResolving = false;
    scanResult = null;
    scannedAttempt = null;
    destinations = [];
    suggestedDestinationKey = null;
    modalOpen = false;
    errorMessage = '';
    code = '';
  }

  function startCamera() {
    qrScannerOpen = true;
  }

  function goTo(destination) {
    if (!destinations.some((authorized) => authorized.key === destination.key && authorized.url === destination.url)) return;
    modalOpen = false;
    if (destination.kind === 'document') window.open(destination.url, '_blank', 'noopener,noreferrer');
    else router.visit(destination.url);
  }

  $effect(() => {
    const context = lookupContextKey;
    if (previousLookupContext && context !== previousLookupContext) resetLookup();
    previousLookupContext = context;
  });

  $effect(() => {
    const params = new URL(page.url, window.location.origin).searchParams;
    const externalCode = params.get('code')?.trim() ?? '';
    const signature = `${externalCode}:${lookupContextKey}`;
    if (externalCode && signature !== handledExternalCode) {
      handledExternalCode = signature;
      code = externalCode;
      void resolveCode(externalCode);
    }
  });

</script>
<svelte:head><title>Scan Applicant QR</title></svelte:head>

<StaffLayout breadcrumbs={[{ label: 'Scan Applicant QR' }]}>
  <div class="min-w-0 space-y-6 p-4 sm:p-6" data-xiam-surface="page:Staff/ApplicantScan">
    {#if page_state !== 'ready'}
      <E2PageState state={page_state} />
    {:else}
      <PageHeaderBar
        title="Scan Applicant QR"
        description="Scan an applicant or examinee QR code to quickly look up their profile, exam schedule, and admission status."
        tourKey="page:Staff/ApplicantScan"
        context={scanGuideContext}
      />

      <div data-tour="scan-code-input-card" data-tour-spotlight>
      <Card.Root data-walkthrough-blocker={isResolving ? 'true' : undefined}>
        <Card.Content class="space-y-4 p-4">
          <div class="flex flex-col gap-3 sm:flex-row">
            <div class="flex-1">
              <Input bind:value={code} placeholder="Applicant locator or application number" onkeydown={(event) => { if (event.key === 'Enter') resolveCode(); }} />
            </div>
            <Button type="button" class="min-h-10" onclick={() => resolveCode()} disabled={isResolving || !code.trim()}>
              <QrCode class="size-4" />{isResolving ? 'Resolving…' : 'Resolve'}
            </Button>
            <Button type="button" variant="outline" class="min-h-10" onclick={startCamera}><Camera class="size-4" />Start camera</Button>
          </div>
          {#if errorMessage}
            <p class="flex items-start gap-2 text-sm text-destructive" role="alert"><AlertCircle class="mt-0.5 size-4 shrink-0" />{errorMessage}</p>
          {/if}
        </Card.Content>
      </Card.Root>
      </div>

      <div data-tour="scan-manual-lookup-card" data-tour-spotlight>
      <Card.Root>
        <Card.Content class="p-4">
          <ApplicantLookupSearch onSelect={(result) => resolveCode(result.reference_code)} contextKey={lookupContextKey} />
        </Card.Content>
      </Card.Root>
      </div>

      {#if scanResult && scanResult.state !== 'resolved'}
        <Card.Root>
          <Card.Content class="flex items-center gap-2 p-4" role="status">
            <Badge variant={scanResult.state === 'no_destination' ? 'warning' : 'danger'}>{scanResult.state}</Badge>
            <p class="text-sm text-muted-foreground">{scanResult.message}</p>
          </Card.Content>
        </Card.Root>
      {/if}

      <Dialog open={modalOpen} onOpenChange={(value) => { modalOpen = value; if (!value) resetLookup(); }}>
        <DialogContent class="flex max-h-[92dvh] flex-col overflow-hidden p-0 sm:max-w-lg">
          <div class="border-b border-border/60 bg-muted/20 px-5 py-4">
            <DialogTitle>Applicant destinations</DialogTitle>
            <DialogDescription>Choose an authorized destination for this applicant.</DialogDescription>
          </div>
          <div class="overflow-y-auto px-5 py-4">
            <ApplicantDestinationChooser
              attempt={resolvedAttempt}
              {destinations}
              {suggestedDestinationKey}
              onOpen={goTo}
              onCancel={resetLookup}
              onReset={resetLookup}
            />
            <PrintDocumentsSlot slotKey="applicant_qr_scan_modal" attemptIds={resolvedAttempt?.id ? [resolvedAttempt.id] : []} autoStart={false} />
          </div>
        </DialogContent>
      </Dialog>


      <div data-tour="scan-reveal-info-card" data-tour-spotlight>
      <Card.Root>
        <Card.Content class="space-y-3 p-4">
          <div class="flex items-center gap-2">
            <ShieldCheck class="size-4 text-muted-foreground" />
            <p class="font-medium" data-tour="scan-reveal-heading" data-tour-spotlight>What a scan reveals</p>
          </div>
          <p class="text-sm text-muted-foreground">
            The payload contains no name, scores, action, or destination. Resolving a
            code verifies identity only — copying it grants nothing.
          </p>
        </Card.Content>
      </Card.Root>
      </div>
    {/if}
  </div>

  <UniversalQrModal
    open={qrScannerOpen}
    onOpenChange={(v) => (qrScannerOpen = v)}
    mode="callback"
    title="Scan Applicant Pass QR"
    description="Align the applicant's digital QR or printed pass within the camera viewfinder."
    onScan={(scannedCode, { close }) => {
      close();
      resolveCode(scannedCode);
    }}
  />
</StaffLayout>
