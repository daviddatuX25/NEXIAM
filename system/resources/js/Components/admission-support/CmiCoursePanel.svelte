<script>
    import { Link } from '@inertiajs/svelte';
    import {
        formatValue,
        reasonLabel,
        unavailableMessage,
    } from '@/lib/cmi-consultation.svelte.js';

    let { controller } = $props();
    let reviewedUncertainAcknowledged = $state(false);
    let reviewContextIdentity = '';

    $effect(() => {
        const selected = controller.selected;
        const nextIdentity = `${selected?.id ?? ''}:${selected?.context_digest ?? ''}:${selected?.result_state ?? ''}:${selected?.review_retry_allowed ?? false}:${latestAttemptState(selected) ?? ''}`;
        if (nextIdentity !== reviewContextIdentity) {
            reviewContextIdentity = nextIdentity;
            reviewedUncertainAcknowledged = false;
        }
    });

    const visibleLimit = 5;

    function statusText(item) {
        if (item?.status_loading) return 'Loading status…';
        if (item?.status_error) return 'Status unavailable';
        const labels = {
            current: 'Current result',
            historical: 'Historical result',
            unevaluated: 'Not evaluated',
            unavailable: 'Unavailable',
            pending: 'Pending',
            claimed: 'Claimed for preparation',
            succeeded: 'Completed',
            skipped_current: 'Current result kept',
            failed: 'Failed',
            uncertain: 'Outcome uncertain',
        };
        return labels[item?.result_state ?? item?.state] ?? 'Unavailable';
    }
    function preparationStateLabel(state) {
        const labels = {
            queued: 'Queued',
            processing: 'Processing',
            completed: 'Dispatch finished',
            failed: 'Failed',
        };
        return labels[state] ?? 'Status unavailable';
    }
    function preparationReasonText(reason) {
        const messages = {
            coordinator_failed:
                'Background loading stopped unexpectedly. Use Resume CMI loading to continue from its saved progress.',
            authority_or_case_scope_revoked:
                'Access to the applicant or one or more courses changed. Restore the required scope before resuming.',
            preparation_budget_incompatible:
                'The preparation runtime changed. Resume will recheck it; contact authorized support if it remains unavailable.',
        };
        return messages[reason] ??
            'The request stopped for a reason that is not available here. Check the request status or contact authorized support.';
    }
    function pairCountLabel(count, label) {
        return `${count} ${label}${count === 1 ? '' : 's'}`;
    }
    function statusUnverified(program) {
        return Boolean(program?.status_loading || program?.status_error);
    }

    function currentValue(program) {
        const result = program.current_result;
        return result?.prediction_origin === 'genuine_tabpfn' &&
            typeof result.cohort_identity === 'string' &&
            result.cohort_identity.length > 0 &&
            typeof result.index === 'number' &&
            Number.isFinite(result.index) &&
            result.index >= 0 &&
            result.index <= 100
            ? formatValue(result.index)
            : null;
    }
    function freshnessText(program) {
        if (program?.status_error)
            return 'Freshness could not be verified; this is the last observed value.';
        if (program?.status_loading)
            return 'Rechecking status; this is the last observed value.';
        return '';
    }
    function latestAttemptState(program) {
        return program?.latest_attempt?.result_state ??
            program?.latest_attempt?.state ??
            program?.latest_attempt?.status ??
            null;
    }
    function isUncertainCourseAttempt(program) {
        return (
            program?.result_state === 'uncertain' ||
            latestAttemptState(program) === 'uncertain'
        );
    }

    function isActiveCourseAttempt(program) {
        return (
            ['pending', 'claimed'].includes(program?.result_state) ||
            ['pending', 'claimed'].includes(latestAttemptState(program))
        );
    }

    function hasOwnedPendingCommand() {
        return (
            controller.evaluation?.command?.status === 'pending' &&
            controller.evaluation.command.shared_claim !== true &&
            typeof controller.evaluation.command.idempotency_key === 'string' &&
            controller.evaluation.command.idempotency_key.length > 0
        );
    }

    function startReviewedNewAttempt() {
        reviewedUncertainAcknowledged = false;
        void controller.evaluate({ reviewedNewAttempt: true });
    }
    function groupedCourses(programs) {
        const groups = [];
        const byKey = new Map();
        for (const program of programs) {
            const state = program.status_error
                ? 'error'
                : (program.result_state ??
                    (program.status_loading ? 'loading' : 'unavailable'));
            const cohort =
                state === 'current'
                    ? program.current_result?.cohort_identity ?? 'cohort unavailable'
                    : null;
            const unverified = statusUnverified(program);
            const key = state === 'current'
                ? `${state}:${cohort}:${unverified ? 'unverified' : 'verified'}`
                : state;
            let group = byKey.get(key);
            if (!group) {
                const labels = {
                    loading: 'Loading course statuses',
                    error: 'Status refresh needed',
                    historical: 'Historical results',
                    unevaluated: 'Not evaluated',
                    unavailable: 'Unavailable',
                    pending: 'Pending',
                    failed: 'Failed',
                    uncertain: 'Outcome uncertain',
                };
                group = {
                    key,
                    state,
                    freshnessUnverified: unverified,
                    label: state === 'current'
                        ? unverified
                            ? 'Last observed comparable results · freshness unverified'
                            : 'Current comparable results'
                        : labels[state] ?? 'Unavailable',
                    programs: [],
                };
                byKey.set(key, group);
                groups.push(group);
            }
            group.programs.push(program);
        }
        const currentGroups = groups.filter((group) => group.state === 'current');
        if (currentGroups.length > 1) {
            currentGroups.forEach((group, index) => {
                group.label = group.freshnessUnverified
                    ? `Last observed results · freshness unverified · cohort ${index + 1}`
                    : `Current comparable results · cohort ${index + 1}`;
            });
        }
        return groups;
    }

    function splitCourseGroups(groups, visibleCount) {
        const visible = [];
        const more = [];
        let remaining = visibleCount;
        for (const group of groups) {
            if (remaining >= group.programs.length) {
                visible.push(group);
                remaining -= group.programs.length;
            } else if (remaining > 0) {
                visible.push({
                    ...group,
                    programs: group.programs.slice(0, remaining),
                });
                more.push({
                    ...group,
                    programs: group.programs.slice(remaining),
                });
                remaining = 0;
            } else {
                more.push(group);
            }
        }
        return { visible, more };
    }

    const allGroups = $derived(groupedCourses(controller.programs));
    const groupSplit = $derived(splitCourseGroups(allGroups, visibleLimit));
    const visibleGroups = $derived(groupSplit.visible);
    const moreGroups = $derived(groupSplit.more);

    const readinessBlockers = $derived(
        controller.selected?.eligibility?.blockers?.length
            ? controller.selected.eligibility.blockers
            : (controller.comparison?.readiness?.blockers ?? []),
    );



    function select(program) {
        controller.selectProgram(String(program.id));
    }
</script>

{#snippet courseGroups(groups)}
    {#each groups as group (group.key)}
        <section class="space-y-2" aria-label={group.label}>
            <h3 class="text-muted-foreground px-1 text-xs font-semibold uppercase tracking-wide">{group.label}</h3>
            <ul class="space-y-2">
                {#each group.programs as program (program.id)}
                    <li class="border-border bg-card flex min-w-0 flex-col gap-2 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between">
                        <button
                            type="button"
                            class="focus-visible:ring-ring flex min-h-11 min-w-0 flex-1 flex-wrap items-center gap-x-2 gap-y-1 rounded text-left focus-visible:ring-2 focus-visible:outline-none"
                            aria-pressed={String(controller.selectedId) === String(program.id)}
                            onclick={() => select(program)}
                        >
                            <span class="text-foreground font-semibold">{program.code}</span>
                            <span class="text-muted-foreground min-w-0 break-words text-sm">{program.name}</span>
                        </button>
                        <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                            <span class="text-muted-foreground">{statusText(program)}</span>
                            {#if program.result_state === 'current' && currentValue(program)}
                                <span
                                    class="text-foreground font-semibold tabular-nums"
                                    aria-label={statusUnverified(program)
                                        ? `Last observed CMI ${currentValue(program)} percent; freshness unverified`
                                        : `Current CMI ${currentValue(program)} percent`}
                                >
                                    {currentValue(program)}%
                                </span>
                                {#if statusUnverified(program)}
                                    <span class="text-muted-foreground text-xs">{freshnessText(program)}</span>
                                {/if}
                            {:else if program.result_state === 'current'}
                                <span class="text-muted-foreground">{statusUnverified(program) ? 'Last observed result score or provenance unavailable; freshness unverified.' : 'Current result unavailable'}</span>
                            {/if}
                            {#if program.status_error}
                                <span class="text-destructive text-xs">{program.status_error}</span>
                                <button
                                    type="button"
                                    class="focus-visible:ring-ring min-h-11 rounded px-2 text-xs font-medium underline underline-offset-4 focus-visible:ring-2 focus-visible:outline-none"
                                    disabled={controller.courseStatusLoading}
                                    onclick={() => controller.refreshCourseStatuses([String(program.id)])}
                                >Retry status</button>
                            {:else if ['pending', 'claimed', 'failed', 'uncertain'].includes(latestAttemptState(program))}
                                <span class="text-muted-foreground text-xs">Latest attempt · {statusText({ result_state: latestAttemptState(program) })}; {#if statusUnverified(program)}the last observed result is unverified{:else if program.result_state === 'current'}the current result above is retained{:else}the result state above remains unchanged{/if}.</span>
                            {/if}
                        </div>
                    </li>
                {/each}
            </ul>
        </section>
    {/each}
{/snippet}

<section
    class="min-w-0 space-y-4"
    aria-label="Course and advisory CMI"
    aria-busy={controller.loading || controller.evaluating || controller.courseStatusLoading || controller.preparationStatusLoading || controller.preparationActionBusy}
>
    <div class="space-y-1">
        <h2 class="text-foreground text-base font-semibold">Course comparison</h2>
        <p class="text-muted-foreground text-sm">
            Saved CMI results and availability for courses offered to this applicant. Opening or selecting a course never runs the model.
        </p>
    </div>
    {#if controller.preparationEnabled}
        <section
            class="border-border space-y-3 border-t pt-4"
            aria-label="CMI background loading"
            aria-busy={controller.preparationStatusLoading || controller.preparationActionBusy}
        >
            <div class="space-y-1">
                <h3 class="text-foreground text-sm font-semibold">Load CMI scores</h3>
                <p class="text-muted-foreground text-sm">
                    Schedules eligible missing course scores for background preparation. Check each course status for saved results.
                </p>
            </div>
            {#if controller.preparationActionBusy && !controller.preparation}
                <p class="text-muted-foreground text-sm" role="status">Starting the CMI loading request…</p>
            {/if}
            {#if controller.preparationStatusLoading && !controller.preparation}
                <p class="text-muted-foreground text-sm" role="status">Checking for an existing CMI loading request…</p>
            {/if}
            <div class="flex flex-wrap gap-2">
                {#if controller.canLoadPreparation}
                    <button
                        type="button"
                        class="border-border focus-visible:ring-ring min-h-11 rounded-md border px-3 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none disabled:opacity-50"
                        disabled={controller.preparationActionBusy || controller.preparationStatusLoading}
                        onclick={() => controller.startPreparation()}
                    >{controller.preparationActionBusy ? 'Starting CMI loading…' : controller.preparation?.scope_changed === true && ['completed', 'failed'].includes(controller.preparation.state) ? 'Load current-scope CMI scores' : controller.preparation?.state === 'completed' ? 'Load missing CMI scores' : controller.preparationError ? 'Retry Load request' : 'Load CMI scores'}</button>
                {/if}
                {#if controller.canResumePreparation}
                    <button
                        type="button"
                        class="border-border focus-visible:ring-ring min-h-11 rounded-md border px-3 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none disabled:opacity-50"
                        disabled={controller.preparationActionBusy}
                        onclick={() => controller.resumePreparation()}
                    >{controller.preparationActionBusy ? 'Resuming CMI loading…' : 'Resume CMI loading'}</button>
                {/if}
                {#if controller.preparationStatusError}
                    <button
                        type="button"
                        class="border-border focus-visible:ring-ring min-h-11 rounded-md border px-3 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none disabled:opacity-50"
                        disabled={controller.preparationStatusLoading}
                        onclick={() => controller.refreshPreparationStatus()}
                    >Check Load status</button>
                {/if}
            </div>
            {#if controller.preparationError}
                <p class="text-destructive break-words text-sm" role="alert">{controller.preparationError}</p>
            {/if}
            {#if controller.preparationStatusError}
                <p class="text-destructive break-words text-sm" role="alert">{controller.preparationStatusError} Check the request status before trying another Load.</p>
            {/if}
            {#if controller.preparation}
                <div class="border-border bg-card space-y-1 rounded-md border p-3" role="status" aria-live="polite">
                    {#if controller.preparation.scope_changed === true}
                        <p class="text-foreground text-sm font-semibold">CMI loading · Scope changed · {preparationStateLabel(controller.preparation.state)}</p>
                        <p class="text-muted-foreground text-sm">Some courses are no longer in your current scope. Request details are hidden. This request will not be resumed or duplicated. Once it finishes, you can request a new load when the current published course context is available.</p>
                    {:else}
                        <p class="text-foreground text-sm font-semibold">CMI loading · {controller.preparationActionBusy ? controller.preparation?.state === 'failed' ? 'Resuming request…' : 'Starting a new request…' : preparationStateLabel(controller.preparation.state)}</p>
                        <p class="text-muted-foreground text-sm">
                            {pairCountLabel(controller.preparation.queued_pair_count, 'queued pair')} · {pairCountLabel(controller.preparation.held_pair_count, 'held pair')}.
                        </p>
                        {#if controller.preparation.state === 'completed'}
                            <p class="text-muted-foreground text-sm">Coordinator dispatch has finished; this does not mean all course results are complete. Review individual course statuses.</p>
                        {:else if ['queued', 'processing'].includes(controller.preparation.state)}
                            <p class="text-muted-foreground text-sm">Course statuses refresh as queued pairs appear.</p>
                        {/if}
                        {#if controller.preparation.reason}
                            <p class="text-muted-foreground text-sm">{preparationReasonText(controller.preparation.reason)}</p>
                        {/if}
                    {/if}
                </div>
            {/if}
            {#if controller.preparation?.state === 'completed' && !controller.canLoadPreparation && !controller.preparationStatusLoading && !controller.preparationStatusError && !controller.courseStatusLoading && !controller.courseStatusError && !controller.programs.some((program) => program.status_loading || program.status_error)}
                <p class="text-muted-foreground text-sm" role="status">A new Load is available only when refreshed course statuses show eligible missing work.</p>
            {/if}
        </section>
    {/if}

    {#if controller.courseStatusError}
        <p role="alert" class="text-destructive text-sm break-words">
            {controller.courseStatusError} Current course statuses could not be refreshed.
        </p>
    {/if}

    <div class="flex flex-wrap gap-2">
        <button
            type="button"
            class="border-border focus-visible:ring-ring min-h-11 rounded-md border px-3 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none disabled:opacity-50"
            disabled={controller.courseStatusLoading}
            onclick={() => controller.refreshCourseStatuses()}
        >{controller.courseStatusLoading ? 'Refreshing statuses…' : 'Refresh course statuses'}</button>
        {#if controller.selected}
            <button
                type="button"
                class="border-border focus-visible:ring-ring min-h-11 rounded-md border px-3 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none disabled:opacity-50"
                disabled={controller.loading || controller.evaluating}
                onclick={controller.loadComparison}
            >Refresh comparisons</button>
            <button
                type="button"
                class="border-border focus-visible:ring-ring min-h-11 rounded-md border px-3 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                onclick={() => controller.selectProgram('')}
            >Clear selected course</button>
        {/if}
    </div>

    {#if controller.programs.length === 0 && controller.courseStatusRequired && !controller.courseStatusError}
        <p class="text-muted-foreground text-sm" role="status">Loading current course statuses…</p>
    {:else if controller.programs.length === 0}
        <p class="text-muted-foreground text-sm" role="status">
            No current admission-offered courses are available for comparison.
        </p>
    {:else}
        <div class="space-y-4" aria-label="Current course offerings">
            {@render courseGroups(visibleGroups)}
        </div>
        {#if controller.programs.length > visibleLimit}
            <details class="border-border border-t pt-1">
                <summary class="focus-visible:ring-ring flex min-h-11 cursor-pointer items-center text-sm font-medium focus-visible:ring-2 focus-visible:outline-none">
                    Explore more ({controller.programs.length - visibleLimit} more courses)
                </summary>
                <div class="space-y-4 pt-2" aria-label="More current course offerings">
                    {@render courseGroups(moreGroups)}
                </div>
            </details>
        {/if}
    {/if}

    {#if controller.selected}
        <p class="text-muted-foreground text-sm" role="status" aria-live="polite">
            Comparing {controller.selected.code} · {statusText(controller.selected)}.
            {#if readinessBlockers.length > 0}
                {#each readinessBlockers as blocker (blocker.code)}
                    {blocker.message}
                {/each}
            {/if}
        </p>
    {/if}

    {#if controller.error}
        <p role="alert" class="text-destructive text-sm break-words">
            {controller.error}{controller.accessUnavailable ? ' Protected comparisons have been hidden.' : ''}
        </p>
    {/if}

    <section class="border-border space-y-3 border-t pt-4" aria-label="Separate advisory CMI">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="text-foreground text-sm font-semibold">Advisory CMI</h3>
                <p class="text-muted-foreground mt-1 text-sm">A separate 0–100 advisory, not an admission probability or placement decision.</p>
            </div>
            {#if controller.selected?.result_state === 'current'}
                <p class="text-muted-foreground min-h-11 w-full text-sm sm:w-auto" role="status">A current success is available; this course is skipped for another evaluation.</p>
            {:else if isUncertainCourseAttempt(controller.selected)}
                <p class="text-muted-foreground min-h-11 w-full text-sm sm:w-auto" role="status">Outcome uncertain. A separate reviewed new-attempt confirmation is required; ordinary Evaluate is disabled.</p>
            {:else if isActiveCourseAttempt(controller.selected)}
                {#if hasOwnedPendingCommand()}
                    <button type="button" class="border-border focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none" disabled={controller.evaluating || controller.loading} onclick={controller.evaluate}>Retry same command</button>
                {/if}
            {:else if controller.selected}
                <button
                    type="button"
                    class="bg-primary text-primary-foreground focus-visible:ring-ring min-h-11 w-full rounded-md px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none disabled:opacity-50 sm:w-auto"
                    disabled={controller.loading || controller.evaluating || controller.accessUnavailable || (!hasOwnedPendingCommand() && (controller.selected.execution?.allowed === false || controller.evaluation?.command?.status === 'pending' || !controller.comparison?.source?.revision_identity || controller.comparison.execution?.allowed !== true || !controller.selected.context_digest))}
                    aria-describedby={controller.selected.execution?.allowed === false || !controller.comparison?.source?.revision_identity || controller.comparison.execution?.allowed === false ? 'cmi-execution-reason' : undefined}
                    onclick={controller.evaluate}
                >{controller.evaluating ? 'Processing…' : hasOwnedPendingCommand() ? 'Retry same command' : 'Evaluate CMI'}</button>
            {/if}
        </div>

        {#if controller.selected && (readinessBlockers.length > 0 || controller.selected.execution?.allowed === false || !controller.comparison?.source?.revision_identity || controller.comparison.execution?.allowed === false)}
            {#if readinessBlockers.length > 0}
                <ul id="cmi-execution-reason" class="text-muted-foreground list-disc space-y-1 pl-5 text-sm">
                    {#each readinessBlockers as blocker (blocker.code)}
                        <li>
                            <p>{blocker.message}</p>
                            {#if blocker.remedy_url && blocker.remedy_label}
                                <Link href={blocker.remedy_url} aria-label={blocker.remedy_label} class="text-primary focus-visible:ring-ring inline-flex min-h-10 items-center text-sm font-medium underline underline-offset-4 focus-visible:ring-2 focus-visible:outline-none">{blocker.remedy_label}</Link>
                            {/if}
                        </li>
                    {/each}
                </ul>
            {:else}
                <p id="cmi-execution-reason" class="text-muted-foreground text-sm">
                    {reasonLabel(controller.selected.execution?.reason ?? controller.comparison?.execution?.reason ?? controller.comparison?.availability?.reason)}
                </p>
            {/if}
        {/if}
        {#if controller.selected?.result_state === 'current'}
            <section
                class="border-primary/30 bg-card space-y-1 rounded-md border p-3"
                aria-label={statusUnverified(controller.selected)
                    ? 'Last observed CMI result; freshness unverified'
                    : 'Current CMI result'}
                role="status"
            >
                {#if currentValue(controller.selected)}
                    <p class="text-foreground text-xl font-semibold tabular-nums">{currentValue(controller.selected)}<span class="text-muted-foreground text-sm font-normal">%</span></p>
                    <p class="text-sm font-semibold">{statusUnverified(controller.selected) ? 'Last observed genuine TabPFN result · freshness unverified' : 'Current genuine TabPFN result'}</p>
                    <p class="text-muted-foreground text-sm">Advisory index, not an admission probability.</p>
                    {#if statusUnverified(controller.selected)}
                        <p class="text-muted-foreground text-sm">{freshnessText(controller.selected)}</p>
                    {/if}
                {:else}
                    <p class="text-muted-foreground text-sm">{statusUnverified(controller.selected) ? 'The last observed score or regression provenance is unavailable; freshness is unverified.' : 'The server marks this result current, but its score or regression provenance is unavailable.'}</p>
                {/if}
                {#if ['pending', 'claimed', 'failed', 'uncertain'].includes(latestAttemptState(controller.selected))}
                    <p class="text-muted-foreground text-xs">Latest attempt · {statusText({ state: latestAttemptState(controller.selected) })}; {statusUnverified(controller.selected) ? 'the last observed value remains unverified.' : 'it does not replace this current result.'}</p>
                {/if}
            </section>
        {/if}

        {#if controller.evaluation?.source?.revision_identity && controller.evaluation.source.revision_identity !== controller.comparison.source?.revision_identity}
            <p class="text-muted-foreground text-sm">
                Recorded CMI from revision {controller.evaluation.source.version}; {controller.comparison.source?.version ? `independent comparisons use current revision ${controller.comparison.source.version}.` : 'the current course comparison is held.'}
            </p>
        {/if}
        {#if controller.evaluation?.command?.applicability && controller.evaluation.command.applicability !== 'current'}
            <p class="border-warning/50 rounded-md border p-3 text-sm" role="status">
                {controller.evaluation.command.applicability === 'evidence_changed'
                    ? 'Recorded CMI uses earlier applicant evidence; the comparisons above use current evidence.'
                    : controller.evaluation.command.applicability === 'context_changed'
                      ? 'Recorded CMI uses earlier full benchmark context; it has not been recomputed.'
                      : 'Applicability of this recorded CMI to current evidence and context is not established.'}
            </p>
        {/if}
        {#if controller.selected?.result_state === 'current'}
            <span class="sr-only">{statusUnverified(controller.selected) ? 'Last observed result is shown above with unverified freshness.' : 'Current result is shown above; later attempts do not replace it.'}</span>
        {:else if controller.evaluating}
            <p class="text-muted-foreground text-sm" role="status">Processing the saved command…</p>
        {:else if isUncertainCourseAttempt(controller.selected)}
            {#if hasOwnedPendingCommand()}
                <button type="button" class="border-border focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none" disabled={controller.evaluating || controller.loading} onclick={controller.evaluate}>Retry same command</button>
            {:else if controller.selected?.review_retry_allowed === true}
                <details class="border-warning/50 space-y-2 rounded-md border p-3">
                    <summary class="focus-visible:ring-ring flex min-h-11 cursor-pointer items-center font-medium focus-visible:ring-2 focus-visible:outline-none">Review uncertain outcome and request a new attempt</summary>
                    <p class="text-muted-foreground text-sm">The prior execution outcome is uncertain. No automatic retry occurred. This action requests a distinct new attempt for {controller.selected.code} · {controller.selected.name}.</p>
                    <p class="text-muted-foreground break-all text-xs">Current pinned context SHA-256 · {controller.selected.context_digest}</p>
                    <label class="focus-within:ring-ring flex min-h-11 items-center gap-2 rounded px-2 text-sm focus-within:ring-2">
                        <input type="checkbox" bind:checked={reviewedUncertainAcknowledged} class="size-4 rounded border-border accent-primary" />
                        <span>I reviewed the uncertain outcome and the exact course context above.</span>
                    </label>
                    <button
                        type="button"
                        class="bg-primary text-primary-foreground focus-visible:ring-ring min-h-11 w-full rounded-md px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none disabled:opacity-50 sm:w-auto"
                        disabled={!reviewedUncertainAcknowledged || controller.loading || controller.accessUnavailable || controller.selected.execution?.allowed === false || !controller.selected.context_digest || !controller.comparison?.source?.revision_identity || controller.comparison.execution?.allowed !== true}
                        onclick={startReviewedNewAttempt}
                    >Review and start new attempt</button>
                </details>
            {:else}
                <p class="text-muted-foreground text-sm" role="status">Outcome uncertain. A reviewed new attempt is not available for this actor; no automatic retry is offered.</p>
            {/if}
        {:else if isActiveCourseAttempt(controller.selected)}
            <p class="text-muted-foreground text-sm" role="status">CMI work is already in progress. {#if hasOwnedPendingCommand()}Use the same-command status action above.{:else}Refresh status; no new command can start.{/if}</p>
        {:else if controller.evaluation?.command?.status === 'pending'}
            <p class="text-muted-foreground text-sm" role="status">{#if hasOwnedPendingCommand()}A command is pending; use the same-command status action above.{:else}A command is in progress; refresh status and do not start another command.{/if}</p>
        {:else if controller.evaluation?.command?.status === 'conflicted'}
            <p class="text-muted-foreground text-sm" role="status">The saved context changed. Refresh comparisons before starting another evaluation.</p>
        {:else if controller.model?.status === 'available' && typeof controller.model.index === 'number' && Number.isFinite(controller.model.index) && controller.model.index >= 0 && controller.model.index <= 100}
            <p class="text-foreground text-xl font-semibold tabular-nums">{formatValue(controller.model.index)}<span class="text-muted-foreground text-sm font-normal">%</span></p>
            {#if controller.model.prediction_origin === 'test_adapter'}
                <p class="border-destructive bg-destructive/10 text-destructive rounded border-2 p-3 font-bold">Test-adapter result — not genuine TabPFN output</p>
            {:else if controller.model.prediction_origin === 'genuine_tabpfn'}
                <p class="text-sm font-semibold">Genuine TabPFN regression output</p>
            {:else}
                <p class="text-sm font-semibold">Recorded result; prediction origin unavailable</p>
            {/if}
            <p class="text-muted-foreground text-sm">Advisory index, not an admission probability.</p>
        {:else if controller.model}
            <p class="text-muted-foreground text-sm">{unavailableMessage(controller.model.reason)}</p>
        {:else if controller.evaluation?.command?.status === 'unavailable'}
            <p class="text-muted-foreground text-sm">This saved command is unavailable; no CMI was produced.</p>
        {:else}
            <p class="text-muted-foreground text-sm">Not evaluated. Opening or refreshing course comparisons does not run the model.</p>
        {/if}
    </section>
</section>
