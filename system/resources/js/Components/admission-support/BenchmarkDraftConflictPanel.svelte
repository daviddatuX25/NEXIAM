<script>
    import { Button } from '@/Components/ui/button';
    import { Textarea } from '@/Components/ui/textarea';

    let {
        conflict,
        activeSet,
        dirty = false,
        busy = false,
        pendingCommand = null,
        canEdit = false,
        rebaseReason = $bindable(''),
        onRefresh,
        onCompare,
        onRebase,
        onDiscard,
        onReturnToEditor,
    } = $props();

    const latestDraft = $derived(conflict?.latestDraft ?? null);
    const originalDraft = $derived(conflict?.originalDraft ?? null);
    const pendingRebase = $derived(pendingCommand?.action === 'benchmarks.draft.rebase');
    const latestDraftMatches = $derived(!!latestDraft?.current_revision_id
        && !!originalDraft?.current_revision_id
        && latestDraft.id === originalDraft.id
        && latestDraft.current_version === originalDraft.current_version
        && latestDraft.current_revision_id === originalDraft.current_revision_id);
    const canRebase = $derived(canEdit
        && !!activeSet?.id
        && conflict?.refreshStatus === 'ready'
        && conflict?.rebaseStatus === 'available'
        && latestDraftMatches
        && String(latestDraft?.base_benchmark_set_id) !== String(activeSet.id));
    const rebaseDisabled = $derived(busy || (pendingRebase ? false : !!pendingCommand || !canRebase || !rebaseReason.trim()));
</script>

<section
    aria-label="Benchmark conflict recovery"
    role={conflict.status === 'rebased' ? 'status' : 'region'}
    class={`space-y-3 rounded-lg border p-4 ${conflict.status === 'rebased' ? 'border-emerald-500/40 bg-emerald-500/5' : 'border-amber-500/40 bg-amber-500/5'}`}
>
    {#if conflict.refreshStatus === 'loading'}
        <h2 class="font-semibold">Checking the current benchmark</h2>
        <p class="text-sm">Your unsaved edits are still here. Nothing has been published or activated.</p>
    {:else if conflict.refreshStatus === 'failed'}
        <h2 class="font-semibold">Could not refresh benchmark status</h2>
        <p class="text-sm">Your unsaved edits are still here. {conflict.refreshError}</p>
        <Button variant="outline" size="sm" disabled={busy || !!pendingCommand} onclick={onRefresh}>Retry status check</Button>
    {:else if conflict.status === 'rebase_outcome_unknown'}
        <h2 class="font-semibold">Rebase outcome unknown</h2>
        <p class="text-sm">Do not start another change until this exact rebase is resolved. Your local edits remain here.</p>
        {#if pendingRebase}<Button variant="outline" disabled={busy} onclick={onRebase}>Retry same rebase</Button>{/if}
    {:else if conflict.status === 'rebased'}
        <h2 class="font-semibold">Saved draft rebased to set #{latestDraft?.base_benchmark_set_id}</h2>
        {#if dirty}
            <p class="text-sm">Your unsaved edits were kept locally. They have not been saved, published, or activated.</p>
            <div class="flex flex-wrap gap-2">
                <Button variant="outline" disabled={busy || !!pendingCommand} onclick={onCompare}>Review my edits</Button>
                <Button variant="outline" disabled={busy || !!pendingCommand} onclick={onReturnToEditor}>Return to editor</Button>
                <Button variant="ghost" disabled={busy || !!pendingCommand || !latestDraft} onclick={onDiscard}>Discard my edits</Button>
            </div>
        {:else}
            <p class="text-sm">Nothing was published or activated. The saved revision is ready for a separate review.</p>
        {/if}
    {:else}
        {#if conflict.conflictCode === 'source_integrity_failure' || conflict.rebaseStatus === 'integrity_failure'}
            <h2 class="font-semibold">Benchmark integrity check failed</h2>
        {:else if conflict.conflictCode === 'draft_version_changed' || (latestDraft && !latestDraftMatches)}
            <h2 class="font-semibold">A newer saved draft exists</h2>
        {:else if conflict.conflictCode === 'feature_schema_changed' || conflict.rebaseStatus === 'incompatible_schema' || conflict.rebaseStatus === 'draft_schema_conflict'}
            <h2 class="font-semibold">Feature schema changed</h2>
        {:else}
            <h2 class="font-semibold">A newer benchmark set is in use</h2>
        {/if}
        {#if originalDraft}
            <p class="text-sm">Your edits are still here. Draft v{originalDraft.current_version} was based on set #{originalDraft.base_benchmark_set_id}; current set: #{activeSet?.id ?? 'unavailable'}.</p>
        {:else}
            <p class="text-sm">Your edits are still here. Current set: #{activeSet?.id ?? 'unavailable'}.</p>
        {/if}
        {#if latestDraft && !latestDraftMatches}
            <p class="text-sm">Another editor saved draft v{latestDraft.current_version}. Compare before choosing a rebase source; it will not overwrite that revision.</p>
        {/if}
        <div class="flex flex-wrap items-center gap-2">
            {#if latestDraft?.current_revision_id && activeSet}
                <Button variant="outline" disabled={busy || !!pendingCommand} onclick={onCompare}>Compare my edits</Button>
            {/if}
            {#if canRebase}
                <div class="w-full max-w-xl space-y-2">
                    <p class="text-sm">Rebase copies the last saved revision to the current compatible schema. Your unsaved edits will be reapplied locally for review.</p>
                    <label for="benchmark-rebase-reason" class="text-sm font-medium">Reason for rebase</label>
                    <Textarea id="benchmark-rebase-reason" bind:value={rebaseReason} rows={2} maxlength={500} disabled={busy || !!pendingCommand} />
                    <Button variant="outline" disabled={rebaseDisabled} onclick={onRebase}>Rebase saved draft and keep my edits</Button>
                </div>
            {:else if conflict.rebaseStatus === 'integrity_failure' || conflict.conflictCode === 'source_integrity_failure'}
                <p class="text-sm text-destructive">Rebase is blocked. The source must be reviewed; do not use ordinary rebase to bypass an integrity failure.</p>
            {:else if conflict.rebaseStatus === 'incompatible_schema' || conflict.rebaseStatus === 'draft_schema_conflict' || conflict.conflictCode === 'feature_schema_changed'}
                <p class="text-sm">The saved and current feature schemas are not confirmed compatible. Ordinary rebase is unavailable. If “Review aptitude and GWA input cutover” appears under Adjust benchmarks, it creates a saved successor from the last saved revision only; it does not carry unsaved edits, publish, or activate. Compare your edits before proceeding.</p>
            {/if}
            {#if latestDraft && dirty}
                <Button variant="ghost" disabled={busy || !!pendingCommand} onclick={onDiscard}>Discard my edits</Button>
            {/if}
        </div>
    {/if}
</section>
