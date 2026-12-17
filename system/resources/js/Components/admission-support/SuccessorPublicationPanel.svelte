<script>
    import { onMount } from 'svelte';
    import { Button } from '@/Components/ui/button';
    import { Textarea } from '@/Components/ui/textarea';
    import { newIdempotencyKey } from '@/lib/utils';
    import { governanceRequest, governanceError, isUncertainCommandOutcome, GovernanceRequestError } from '@/lib/governanceRequests';

    let { cycleId, actorId, canActivate = false, disabled = false, onactivated = () => {} } = $props();
    let preview = $state(null);
    let reason = $state('');
    let confirmed = $state(false);
    let selectedIds = $state([]);
    let busy = $state(false);
    let pending = $state(null);
    let receipt = $state(null);
    let message = $state('');
    let error = $state('');
    const base = $derived(`/setup/admission-support/cycles/${encodeURIComponent(String(cycleId))}/benchmarks`);
    const storageKey = $derived(`nexiam.successor-publication.v1:${actorId}:${cycleId}`);

    function storeState(nextPending, nextReceipt) {
        sessionStorage.setItem(storageKey, JSON.stringify({ pending: nextPending, receipt: nextReceipt }));
        pending = nextPending;
        receipt = nextReceipt;
    }

    onMount(() => {
        try {
            const saved = JSON.parse(sessionStorage.getItem(storageKey) ?? 'null');
            if (saved && typeof saved === 'object') {
                pending = saved.pending ?? null;
                receipt = saved.receipt ?? null;
            }
        } catch {
            error = 'Local recovery state is unavailable. Refresh this page before starting publication.';
        }
    });

    async function loadPreview() {
        if (busy || pending || disabled) return;
        busy = true;
        error = '';
        message = '';
        try {
            preview = await governanceRequest(`${base}/successor/publication-preview`);
            confirmed = false;
            selectedIds = [];
        } catch (failure) {
            preview = null;
            error = governanceError(failure);
        } finally {
            busy = false;
        }
    }

    async function sendPending() {
        if (!pending || busy) return;
        busy = true;
        error = '';
        try {
            const result = await governanceRequest(pending.kind === 'publish' ? `${base}/successor/publish` : `${base}/activate`, pending.payload);
            if (pending.kind === 'publish') {
                storeState(null, { set: result.set, expected_activation_id: pending.payload.expected_activation_id });
                message = `Set #${result.set.id} published. It is not in use until separately activated.`;
                preview = null;
                confirmed = false;
            } else {
                storeState(null, null);
                message = `Set #${result.activation.benchmark_set_id} is now in use.`;
                preview = null;
                confirmed = false;
                onactivated();
            }
        } catch (failure) {
            error = governanceError(failure);
            if (!isUncertainCommandOutcome(failure)) {
                if (failure instanceof GovernanceRequestError && failure.status === 403) {
                    preview = null;
                    receipt = null;
                }
                try { storeState(null, receipt); } catch { error = 'The request was refused, but local recovery state could not be updated.'; }
            }
        } finally {
            busy = false;
        }
    }

    async function publish() {
        if (!preview?.ready || (!preview.initial && selectedIds.length === 0) || !confirmed || !reason.trim() || busy || pending || disabled) return;
        const selectedPrograms = preview.initial ? preview.programs : preview.programs.filter((program) => selectedIds.includes(program.program_id));
        const pins = Object.fromEntries(selectedPrograms.map((program) => [String(program.program_id), {
            revision_identity: program.revision_identity,
            content_sha256: program.content_sha256,
            source_sha256: program.source_sha256,
        }]));
        try {
            storeState({ kind: 'publish', payload: {
                revision_pins_by_program: pins,
                expected_activation_id: preview.expected_activation_id,
                reason: reason.trim(),
                idempotency_key: newIdempotencyKey(),
            } }, receipt);
        } catch {
            error = 'Could not save retry information in this browser. Publication was not sent.';
            return;
        }
        await sendPending();
    }

    function selectPublishedSet(set) {
        if (!preview || !canActivate || busy || pending || disabled) return;
        try {
            storeState(null, { set, expected_activation_id: preview.expected_activation_id });
            message = `Set #${set.id} selected. It is not in use until separately activated.`;
            error = '';
        } catch {
            error = 'Could not save activation recovery information in this browser.';
        }
    }

    async function activate() {
        if (!receipt || !canActivate || busy || pending || disabled) return;
        try {
            storeState({ kind: 'activate', payload: {
                benchmark_set_id: receipt.set.id,
                expected_current_activation_id: receipt.expected_activation_id,
                expected_content_sha256: receipt.set.content_sha256,
                idempotency_key: newIdempotencyKey(),
            } }, receipt);
        } catch {
            error = 'Could not save retry information in this browser. Activation was not sent.';
            return;
        }
        await sendPending();
    }
</script>

<section class="space-y-3 border-t py-3" aria-labelledby="successor-publication-heading">
    <div>
        <h3 id="successor-publication-heading" class="text-sm font-medium">Publish course benchmarks</h3>
        <p class="text-sm text-muted-foreground">Review the exact saved course versions. Publishing does not put them in use or run CMI.</p>
    </div>
    {#if message}<p class="text-sm" role="status">{message}</p>{/if}
    {#if error}<p class="text-sm text-destructive" role="alert">{error}</p>{/if}
    {#if pending}
        <p class="text-sm">The {pending.kind} request may have completed. Retry the same request before starting another.</p>
        <Button variant="outline" disabled={busy} onclick={sendPending}>Retry unchanged request</Button>
    {:else}
        <Button variant="outline" disabled={busy || disabled} onclick={loadPreview}>{busy ? 'Loading…' : 'Review saved course package'}</Button>
        {#if preview}
            <div class="space-y-3" aria-live="polite">
                {#if preview.initial}
                    <p class="text-sm">{preview.programs.length} courses · {preview.programs.reduce((total, item) => total + (item.relationships ?? 0), 0).toLocaleString('en-US')} included relationships. The 27 excluded source proposals remain unreviewed.</p>
                {:else}
                    {#if preview.active_summary}<p class="text-sm">Active published package: {preview.active_summary.programs} courses · {preview.active_summary.relationships.toLocaleString('en-US')} relationships.</p>{/if}
                    <p class="text-sm">Select only the changed course versions to publish. Other published courses stay unchanged.</p>
                {/if}
                {#if canActivate && preview.recoverable_sets?.length}
                    <section class="space-y-2 border-y py-3" aria-label="Published sets awaiting activation">
                        <p class="text-sm font-medium">Published sets awaiting activation</p>
                        {#each preview.recoverable_sets as set (set.id)}
                            <div class="flex flex-wrap items-center gap-2 text-sm">
                                <span>Set #{set.id} · version {set.version}</span>
                                <Button variant="outline" size="sm" disabled={busy || disabled} onclick={() => selectPublishedSet(set)}>Select set #{set.id} for activation</Button>
                            </div>
                        {/each}
                    </section>
                {/if}
                <ul class="max-h-48 overflow-y-auto text-sm">
                    {#each preview.programs as item (item.program_id)}
                        <li class="border-b py-1">
                            {#if !preview.initial && item.changed && item.ready}
                                <label class="flex min-h-11 items-center gap-2"><input type="checkbox" checked={selectedIds.includes(item.program_id)} onchange={(event) => { selectedIds = event.currentTarget.checked ? [...selectedIds, item.program_id] : selectedIds.filter((id) => id !== item.program_id); confirmed = false; }} />{item.code} · version {item.version}, {item.relationships} relationships</label>
                            {:else}
                                {item.code} · {item.ready ? (preview.initial ? `version ${item.version}, ${item.relationships} relationships` : 'unchanged') : 'needs a complete saved revision'}
                            {/if}
                        </li>
                    {/each}
                </ul>
                {#if !preview.ready}
                    {#if !preview.initial && !preview.programs.some((item) => item.changed)}
                        <p class="text-sm text-muted-foreground" role="status">No saved changes to publish. The active package remains in use.</p>
                    {:else}
                        <p class="text-sm text-destructive" role="alert">{preview.initial ? 'All 13 courses need the exact saved package before publication.' : 'A changed course version needs a complete saved revision.'}</p>
                    {/if}
                {/if}
                {#if preview.initial || preview.programs.some((item) => item.changed)}
                    <label class="block text-sm font-medium" for="successor-publication-reason">Publication reason</label>
                    <Textarea id="successor-publication-reason" bind:value={reason} maxlength={500} rows={2} disabled={busy || disabled} />
                    <label class="flex items-start gap-2 text-sm"><input type="checkbox" bind:checked={confirmed} disabled={!preview.ready || (!preview.initial && selectedIds.length === 0) || busy || disabled} />I reviewed these exact course versions and their assumptions.</label>
                    <Button disabled={!preview.ready || (!preview.initial && selectedIds.length === 0) || !confirmed || !reason.trim() || busy || disabled} onclick={publish}>Publish reviewed package</Button>
                {/if}
            </div>
        {/if}
        {#if receipt}
            <div class="space-y-2 border-t pt-3">
                <p class="text-sm">Published set #{receipt.set.id}; not in use until separately activated.</p>
                {#if canActivate}<Button variant="outline" disabled={busy || disabled} onclick={activate}>Put this published set in use</Button>{/if}
            </div>
        {/if}
    {/if}
</section>
