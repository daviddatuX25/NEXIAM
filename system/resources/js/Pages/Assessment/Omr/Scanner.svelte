<script lang="ts">
    import { onMount, untrack } from 'svelte';
    import { Link, router } from '@inertiajs/svelte';
    import { ArrowLeft, FileImage, ShieldCheck, ScanLine } from 'lucide-svelte';
    import OmrWorkbench from '@/Components/Omr/Workbench/OmrWorkbench.svelte';
    import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
    import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
    import { buildOmrScannerTour } from '@/lib/walkthrough/tours/assessment-omr-camera-scanner';
    import {
        acceptOmrWorkbenchProjection,
        isOmrWorkbenchProjection,
        type OmrWorkbenchProjection,
    } from '@/lib/omrWorkbench.js';
    import {
        createOmrWorkbenchClient,
        isOmrWorkbenchClientError,
        isOmrWorkbenchValidationError,
        type OmrWorkbenchClient,
    } from '@/lib/omrWorkbenchClient.js';
    import {
        captureAcceptanceFromProjection,
        captureFramePayload,
        captureInputFromFrame,
    } from '@/lib/omrCaptureWorkbenchAdapter';
    import type { OmrCaptureAction, OmrCaptureActionResult } from '@/lib/omrCaptureProtocol';
    import {
        clearOmrCaptureSessionRecovery,
        saveOmrCaptureSessionRecovery,
        OmrCaptureSessionRecoveryStorageError,
    } from '@/lib/omrCaptureSessionRecovery';
    import { newIdempotencyKey } from '@/lib/utils.js';

    type Candidate = Record<string, any>;
    type PendingCapture = Record<string, any>;
    type Recovery = Record<string, any>;

    let {
        applicant_number = '',
        outcome = null,
        workbench_projection = null,
        workbench_urls = null,
    } = $props<{
        applicant_number?: string;
        outcome?: string | null;
        candidates?: Candidate[];
        recovery?: Recovery | null;
        pending_capture?: PendingCapture | null;
        workbench_projection?: OmrWorkbenchProjection | null;
        workbench_urls?: { show: string; capture: string } | null;
    }>();

    const bootstrap = untrack(() => ({ projection: workbench_projection, urls: workbench_urls }));
    const initialProjection = isOmrWorkbenchProjection(bootstrap.projection) &&
        bootstrap.projection.execution_kind === 'production' &&
        bootstrap.projection.context.intake === true
        ? bootstrap.projection
        : null;
    let projection = $state<OmrWorkbenchProjection | null>(initialProjection);
    let projectionError = $state(initialProjection ? '' : 'The server did not provide a valid production intake workbench. Reload Scoring → Scan; no camera or capture has been started.');
    let commandError = $state('');
    let pendingPanel = $state<HTMLElement | null>(null);
    let stageView = $state<'camera' | 'queue' | 'review' | 'triage'>(
        initialProjection?.context.intake_pending ? 'queue' : 'camera',
    );
    let requestBusy = $state(false);
    let retrying = $state(false);
    let adopting = $state(false);
    let resolvingApplicant = $state(false);
    let selectingSession = $state(false);
    let resolvingDisplayCode = $state(false);
    let applicantNumber = $state('');
    let displayCode = $state('');
    let manualConfirmed = $state(false);
    let recoveryCleanupIssue = $state('');

    const workbenchId = $derived(projection?.workbench_id ?? '');
    const actorId = $derived(projection?.context?.actor_id ?? null);
    const intakeToken = $derived(typeof projection?.context?.intake_token === 'string' ? projection.context.intake_token : '');
    const intakePending = $derived((projection?.context?.intake_pending ?? null) as PendingCapture | null);
    const intakeRecovery = $derived((projection?.context?.intake_recovery ?? null) as Recovery | null);
    const terminalIntakeRejection = $derived(
        projection?.commands.length === 0 &&
        projection.context.capture_receipt?.status === 'rejected' &&
        projection.context.capture_receipt.page_no === 1 &&
        typeof projection.context.capture_receipt.operation_id === 'string' &&
        typeof projection.context.capture_receipt.target_key === 'string',
    );
    const intakeCandidates = $derived(Array.isArray(projection?.context?.intake_candidates) ? projection.context.intake_candidates as Candidate[] : []);
    const pendingActions = $derived(intakePending?.actions ?? {});
    const manualIdentityAllowed = $derived(
        intakePending !== null && ['applicant_unresolved', 'identity_unresolved', 'identity_conflict', 'unreadable'].includes(String(intakePending.resolution_code ?? '')),
    );
    const displayCodeAllowed = $derived(
        intakePending !== null && ['absent', 'undecodable'].includes(String(intakePending.qr_state ?? '')) &&
        intakeRecovery?.secondary_action === 'enter_display_code',
    );
    let workbenchClient = $state<OmrWorkbenchClient | null>(
        initialProjection && bootstrap.urls?.show && bootstrap.urls?.capture
            ? createOmrWorkbenchClient({
                  workbenchId: initialProjection.workbench_id,
                  executionKind: 'production',
                  urls: bootstrap.urls,
              })
            : null,
    );

    function applyProjection(next: unknown): OmrWorkbenchProjection {
        if (!isOmrWorkbenchProjection(next) || next.execution_kind !== 'production' || next.context.intake !== true ||
            (projection && next.workbench_id !== projection.workbench_id)) {
            throw new Error('The server returned a projection outside this production intake context.');
        }
        if (projection && !acceptOmrWorkbenchProjection(projection, next)) {
            return projection;
        }
        projection = next;
        projectionError = '';
        return next;
    }
    $effect(() => {
        const serverProjection = workbench_projection;
        if (
            isOmrWorkbenchProjection(serverProjection) &&
            serverProjection.execution_kind === 'production' &&
            serverProjection.context.intake === true &&
            (!projection || acceptOmrWorkbenchProjection(projection, serverProjection))
        ) {
            projection = serverProjection;
            projectionError = '';
        }
    });


    onMount(() => {
        if (workbenchClient) {
            void workbenchClient.load().then(applyProjection).catch((error: unknown) => {
                projectionError = error instanceof Error ? error.message : 'The intake workbench could not be refreshed.';
            });
        }
    });

    async function capture(frame: any, operation: any) {
        const activeClient = workbenchClient;
        const current = projection;
        if (!activeClient || !current || !intakeToken) {
            throw new Error('The server-authorized intake context is unavailable. No capture was submitted.');
        }
        if (frame?.kind !== 'raw') {
            throw new Error('Pre-session intake accepts only the original local image. Phone frames are unavailable.');
        }
        if (operation?.target?.workbenchId !== current.workbench_id || operation.target.targetKey !== frame.targetKey) {
            throw new Error('The server-issued intake capture target changed. Retake the original image.');
        }
        if (!saveOmrCaptureSessionRecovery(actorId, current.workbench_id, operation)) {
            throw new OmrCaptureSessionRecoveryStorageError();
        }
        try {
            const next = await activeClient.captureStart(
                captureInputFromFrame(frame),
                {
                    ...captureFramePayload(frame, operation, { policy: 'keep_original', quad: null }),
                    intake_token: intakeToken,
                },
                current.revision,
            );
            const receipt = captureAcceptanceFromProjection(next, operation);
            applyProjection(next);
            if (receipt.status === 'accepted') stageView = 'queue';
            if (receipt.status !== 'pending' && !clearOmrCaptureSessionRecovery(actorId, current.workbench_id, operation)) {
                recoveryCleanupIssue = 'The server confirmed the outcome, but its recovery reference could not be cleared. Reload and check the outcome before another capture.';
            }
            return receipt;
        } catch (error: unknown) {
            if (isOmrWorkbenchValidationError(error) || (isOmrWorkbenchClientError(error) && [401, 419].includes(error.status))) {
                clearOmrCaptureSessionRecovery(actorId, current.workbench_id, operation);
            }
            throw error;
        }
    }

    async function reconcile(operation: any) {
        const activeClient = workbenchClient;
        if (!activeClient) throw new Error('Reload the server-issued intake workbench before checking this capture.');
        const next = await activeClient.reconcileCapture(operation.operationId, operation.idempotencyKey);
        const receipt = captureAcceptanceFromProjection(next, operation);
        applyProjection(next);
        if (receipt.status === 'accepted') stageView = 'queue';
        return receipt;
    }

    async function captureAction(action: OmrCaptureAction): Promise<OmrCaptureActionResult> {
        return { supported: false, action, reason: 'unsupported' };
    }

    function selectIntakeRecord(sheet: { id: number }): false {
        if (sheet.id !== Number(intakePending?.id)) {
            projectionError = 'This intake record does not belong to the current workbench.';
            return false;
        }
        stageView = 'queue';
        queueMicrotask(() => {
            pendingPanel?.focus({ preventScroll: true });
            pendingPanel?.scrollIntoView?.({ block: 'start' });
        });
        return false;
    }

    function postPending(action: string, data: Record<string, unknown> = {}, onStart?: () => void, onFinish?: () => void, onSuccess?: () => void) {
        const url = pendingActions[action];
        if (typeof url !== 'string' || !intakePending || requestBusy) return;
        requestBusy = true;
        commandError = '';
        onStart?.();
        router.post(url, {
            ...data,
            expected_version: intakePending.version,
            idempotency_key: newIdempotencyKey(),
        }, {
            onSuccess: () => onSuccess?.(),
            onError: (errors) => {
                commandError = typeof errors.scanner === 'string'
                    ? errors.scanner
                    : 'The recovery action was not accepted. Refresh this preserved intake before trying again.';
            },
            onFinish: () => {
                requestBusy = false;
                onFinish?.();
            },
        });
    }

    function submitApplicant(event: SubmitEvent) {
        event.preventDefault();
        const value = applicantNumber.trim();
        if (!value || !manualIdentityAllowed) return;
        postPending('resolve_applicant', { applicant_number: value }, () => (resolvingApplicant = true), () => (resolvingApplicant = false));
    }

    function chooseSession(id: unknown) {
        const sessionId = Number(id);
        if (!Number.isSafeInteger(sessionId) || sessionId < 1) return;
        postPending('select_session', { grading_session_id: sessionId }, () => (selectingSession = true), () => (selectingSession = false));
    }

    function submitDisplayCode(event: SubmitEvent) {
        event.preventDefault();
        const value = displayCode.trim();
        if (!value || !manualConfirmed || !displayCodeAllowed) return;
        postPending('resolve_display_code', { display_code: value, manual_confirmed: true }, () => (resolvingDisplayCode = true), () => (resolvingDisplayCode = false), () => {
            displayCode = '';
            manualConfirmed = false;
        });
    }

    function retryCapture() {
        postPending('retry', {}, () => (retrying = true), () => (retrying = false));
    }

    function adoptCapture() {
        postPending('adopt', {}, () => (adopting = true), () => (adopting = false));
    }

    function openRecoveryDestination() {
        if (typeof intakeRecovery?.destination_url === 'string') window.location.assign(intakeRecovery.destination_url);
    }

    function openMonitoring(candidate: Candidate) {
        if (typeof candidate?.monitoring_url !== 'string') return;
        const returnTo = '/scoring/omr?applicant_number=' + encodeURIComponent(String(applicant_number ?? '').trim());
        const separator = candidate.monitoring_url.includes('?') ? '&' : '?';
        window.location.assign(`${candidate.monitoring_url}${separator}return_to=${encodeURIComponent(returnTo)}`);
    }

    let tourOpen = $state(false);
    const guideDefinition = $derived(buildOmrScannerTour());
</script>

<svelte:head><title>Answer Sheet Scanner · NEXIAM</title></svelte:head>

<div
    class="min-w-0"
    data-xiam-surface="assessment-omr-camera-scanner"
    data-walkthrough-blocker={requestBusy || retrying || adopting || resolvingApplicant ? 'true' : undefined}
>
{#if projection}
    <OmrWorkbench
        {projection}
        {stageView}
        onStageViewChange={(view) => (stageView = view)}
        onSelectSheet={selectIntakeRecord}
        sessionTitle="Scoring intake · Beta"
        cameraDeckProps={{
            workbenchId,
            actorId,
            clientCaptureId: projection.context.capture_target?.client_capture_id ?? null,
            currentPage: 1,
            pageCount: 1,
            captureRevision: projection.context.capture_target?.target_revision ?? null,
            instanceId: null,
            sheetId: null,
            registrationMode: 'document_bound',
            mode: 'manual',
            cameraEnabled: true,
            paused: false,
            disabled: !workbenchClient || !intakeToken || recoveryCleanupIssue !== '' || !projection.commands.includes('capture_start'),
            disabledReason: recoveryCleanupIssue
                ? recoveryCleanupIssue
                : intakePending
                  ? 'The original is preserved. Resolve its intake details or return to Scoring to scan another paper.'
                  : terminalIntakeRejection
                    ? 'This intake was rejected. Start a fresh Scoring intake before capturing another original.'
                    : 'No new capture is authorized in this intake. Check any saved capture outcome, or return to Scoring.',
            cameraCaption: 'Resolve the paper and session before review. Capturing alone never writes a score.',
            allowCropReview: false,
            preserveOriginalUpload: true,
            allowUpload: true,
            singleUpload: true,
            onCapture: capture,
            onReconcile: reconcile,
            onCaptureAction: captureAction,
            pairingUnavailableReason: 'pre_session_intake',
        }}
    >
        {#snippet captureContent()}
            <section class="mb-4 rounded-xl border border-border bg-card p-4 shadow-sm sm:p-5" aria-label="Pre-session intake notice">
                <div class="flex items-start gap-3">
                    <span class="rounded-lg bg-primary/10 p-2 text-primary"><ScanLine class="size-5" /></span>
                    <div>
                        <h2 class="font-semibold tracking-tight">Capture an original paper image</h2>
                        <p class="mt-1 text-sm leading-relaxed text-muted-foreground">Preserve the original image, then resolve the paper and its eligible session. Capturing alone never writes a score.</p>
                    </div>
                </div>
            </section>
            {#if projectionError}
                <p class="mb-3 rounded-lg border border-amber-500/40 bg-amber-500/5 p-3 text-sm" role="alert">{projectionError}</p>
            {/if}
            {#if terminalIntakeRejection && !recoveryCleanupIssue}
                <Link href="/scoring/omr" preserveState={false} class="mb-3 inline-flex min-h-11 items-center rounded-lg border border-border px-4 py-2 text-sm font-semibold">Start a fresh Scoring intake</Link>
            {/if}
        {/snippet}
        {#snippet queueContent()}
            {#if recoveryCleanupIssue}
                <p class="mb-3 rounded-lg border border-amber-500/40 bg-amber-500/5 p-3 text-sm" role="alert">{recoveryCleanupIssue}</p>
            {/if}
            {#if commandError}
                <p class="mb-3 rounded-lg border border-amber-500/40 bg-amber-500/5 p-3 text-sm" role="alert">{commandError}</p>
            {/if}
            {#if intakePending}
                <section bind:this={pendingPanel} tabindex="-1" class="space-y-3 rounded-lg border border-border bg-background/70 p-4" aria-label="Pending intake record">
                    <div class="flex items-start gap-3"><FileImage class="mt-0.5 size-5 text-primary" /><div><h3 class="font-semibold">Pending intake record #{intakePending.id}</h3><p class="mt-1 text-sm text-muted-foreground">This is a pre-session record, not a batch or scoring sheet. It remains tied to the preserved original while the server resolves identity and eligible sessions.</p></div></div>
                    <p class="text-sm">Status: <strong>{intakePending.status ?? 'pending'}</strong></p>
                    {#if typeof intakePending.original_image_url === 'string'}
                        <img class="max-h-96 w-full rounded-md border border-border object-contain" src={intakePending.original_image_url} alt="Server-protected original intake image" />
                    {/if}
                    {#if intakePending.status === 'ready' || intakePending.status === 'resolved'}
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-emerald-500/30 bg-emerald-500/5 p-3"><p class="text-sm">An eligible submitted session is resolved. Open its real session-bound review workbench to continue.</p><button type="button" class="min-h-10 rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground disabled:opacity-50" onclick={adoptCapture} disabled={adopting || requestBusy || typeof pendingActions.adopt !== 'string'}><ShieldCheck class="mr-1 inline size-4" />{adopting ? 'Opening…' : 'Open review workbench'}</button></div>
                    {/if}
                </section>
            {/if}
            {#if intakeRecovery}
                <section class="mt-3 rounded-lg border border-amber-500/40 bg-amber-500/5 p-4" role="alert">
                    <h3 class="font-semibold">{intakeRecovery.title ?? intakeRecovery.code ?? 'Intake needs attention'}</h3>
                    <p class="mt-1 text-sm text-muted-foreground">{intakeRecovery.explanation ?? 'The preserved intake remains held while this recovery condition is addressed.'}</p>
                    {#if intakeRecovery.primary_action === 'open_monitoring' && intakeRecovery.destination_url}
                        <button type="button" class="mt-3 min-h-10 rounded-md border border-border px-3 py-2 text-sm font-semibold" onclick={openRecoveryDestination}>Open Exam Monitoring</button>
                    {:else if intakeRecovery.primary_action === 'retry_scan' && intakePending}
                        <button type="button" class="mt-3 min-h-10 rounded-md border border-border px-3 py-2 text-sm font-semibold" onclick={retryCapture} disabled={retrying || requestBusy}>{retrying ? 'Retrying…' : 'Retry this preserved capture'}</button>
                    {/if}
                </section>
            {/if}
            {#if manualIdentityAllowed}
                <section class="mt-3 rounded-lg border border-border bg-card p-4" aria-label="Applicant identity recovery">
                    <h3 class="font-semibold">Applicant Number needs staff confirmation</h3>
                    <p class="mt-1 text-sm text-muted-foreground">Enter only the printed Applicant Number when the server reports unresolved or unreadable identity. Do not infer a session from names, room, time, handwriting, or Set.</p>
                    <form class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end" onsubmit={submitApplicant}>
                        <label class="min-w-0 flex-1 space-y-1 text-sm font-medium" for="intake-applicant-number">Applicant Number<input id="intake-applicant-number" class="w-full rounded-md border border-input bg-background px-3 py-2" bind:value={applicantNumber} autocomplete="off" maxlength="64" pattern="[A-Za-z0-9._-]+" required /></label>
                        <button type="submit" class="min-h-10 rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground disabled:opacity-50" disabled={resolvingApplicant || requestBusy || !applicantNumber.trim()}>Match eligible records</button>
                    </form>
                </section>
            {/if}
            {#if displayCodeAllowed}
                <section class="mt-3 rounded-lg border border-border bg-card p-4" aria-label="Display Code recovery">
                    <h3 class="font-semibold">QR recovery: use the printed Display Code</h3>
                    <p class="mt-1 text-sm text-muted-foreground">Available only when the QR is absent or unreadable. A present-but-invalid QR cannot be bypassed.</p>
                    <form class="mt-3 space-y-3" onsubmit={submitDisplayCode}>
                        <label class="block space-y-1 text-sm font-medium" for="intake-display-code">Display Code<input id="intake-display-code" class="w-full rounded-md border border-input bg-background px-3 py-2" bind:value={displayCode} autocomplete="off" maxlength="64" required /></label>
                        <label class="flex items-start gap-2 text-sm"><input type="checkbox" bind:checked={manualConfirmed} /><span>I verified this printed Display Code against the preserved paper.</span></label>
                        <button type="submit" class="min-h-10 rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground disabled:opacity-50" disabled={resolvingDisplayCode || requestBusy || !displayCode.trim() || !manualConfirmed}>Record Display Code and retry</button>
                    </form>
                </section>
            {/if}
            {#if intakePending && intakeCandidates.length > 1}
                <section class="mt-3 rounded-lg border border-border bg-card p-4" aria-label="Choose verified session">
                    <h3 class="font-semibold">Choose the verified session</h3>
                    <p class="mt-1 text-sm text-muted-foreground">Multiple eligible submitted sessions match. Choose explicitly; no other paper detail breaks the tie.</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">{#each intakeCandidates as candidate (candidate.session_id)}<button type="button" class="rounded-lg border border-border p-4 text-left hover:border-primary/50 hover:bg-primary/5 disabled:opacity-50" onclick={() => chooseSession(candidate.session_id)} disabled={selectingSession || requestBusy}><strong class="block">{candidate.exam_code}</strong><span class="mt-1 block text-sm text-muted-foreground">{candidate.room_name}</span><span class="mt-3 block text-sm font-semibold text-primary">{selectingSession ? 'Selecting…' : 'Use this session'}</span></button>{/each}</div>
                </section>
            {:else if !intakePending && outcome === 'selection_required' && intakeCandidates.length > 1}
                <section class="mt-3 rounded-lg border border-border bg-card p-4"><h3 class="font-semibold">Choose the verified session</h3><p class="mt-1 text-sm text-muted-foreground">Multiple eligible submitted sessions match. Open a candidate’s Monitoring page to repair current eligibility, then return to Scoring.</p><div class="mt-3 grid gap-3 sm:grid-cols-2">{#each intakeCandidates as candidate (candidate.exam_session_id)}<button type="button" class="rounded-lg border border-border p-4 text-left" onclick={() => openMonitoring(candidate)}><strong class="block">{candidate.exam_code}</strong><span class="mt-1 block text-sm text-muted-foreground">{candidate.room_name}</span><span class="mt-3 block text-sm font-semibold text-primary">Open session workbench</span></button>{/each}</div></section>
            {/if}
        {/snippet}
    </OmrWorkbench>
{:else}
    <main class="flex min-h-screen items-center justify-center p-6">
        <section class="w-full max-w-xl rounded-xl border border-border bg-card p-6 shadow-sm" role="alert">
            <h1 class="text-lg font-semibold">Scoring intake is unavailable</h1>
            <p class="mt-2 text-sm text-muted-foreground">{projectionError}</p>
            <a class="mt-4 inline-flex min-h-10 items-center gap-2 rounded-md border border-border px-3 py-2 text-sm font-semibold" href="/scoring"><ArrowLeft class="size-4" />Back to scoring</a>
        </section>
    </main>
{/if}
    <div class="fixed right-4 bottom-20 z-30 rounded-full border border-border bg-card/95 p-1 shadow-md backdrop-blur-xs sm:right-6 print:hidden">
        <TourTriggerGlyph
            tourKey={guideDefinition.id}
            pageKey="page:Assessment/Omr/Scanner"
            revision={guideDefinition.revision}
            label={guideDefinition.title}
            location="in the bottom-right corner"
            onclick={() => (tourOpen = true)}
        />
    </div>
    <XiamNpcDialog
        tourKey={guideDefinition.id}
        pageKey="page:Assessment/Omr/Scanner"
        definition={guideDefinition}
        canAskAi={false}
        bind:open={tourOpen}
    />
</div>
