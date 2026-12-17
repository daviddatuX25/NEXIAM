<script lang="ts">
    import {
        ArrowRight,
        CheckCircle2,
        FlaskConical,
        LoaderCircle,
        ShieldCheck,
        X,
    } from 'lucide-svelte';
    import type {
        OmrWorkbenchCommand,
        OmrWorkbenchCompletion,
        OmrWorkbenchProjection,
    } from '@/lib/omrWorkbench';

    type CompletionCommand = Extract<
        OmrWorkbenchCommand,
        'production_complete' | 'diagnostic_compare' | 'diagnostic_complete'
    >;
    type CompleteCallback = (
        command: CompletionCommand,
    ) => void | Promise<void>;

    let {
        projection,
        onComplete = undefined,
    }: {
        projection: OmrWorkbenchProjection;
        onComplete?: CompleteCallback;
    } = $props();

    let submitting = $state(false);
    let finishDialogOpen = $state(false);

    function asRecord(value: unknown): Record<string, unknown> {
        return value !== null && typeof value === 'object' && !Array.isArray(value)
            ? value as Record<string, unknown>
            : {};
    }

    const context = $derived(asRecord(projection.context));
    const diagnostic = $derived(projection.execution_kind === 'diagnostic');
    const mockRehearsal = $derived(
        diagnostic && context.diagnostic_purpose === 'mock_rehearsal',
    );
    const completionReadiness = $derived(asRecord(context.completion_readiness));
    const readinessInstances = $derived(
        Array.isArray(completionReadiness.instances)
            ? completionReadiness.instances.map(asRecord)
            : [],
    );

    function hasCommand(command: CompletionCommand): boolean {
        return projection.commands.includes(command);
    }

    function text(value: unknown, fallback: string): string {
        return typeof value === 'string' && value.trim() !== ''
            ? value.trim()
            : fallback;
    }

    function number(value: unknown): number | null {
        if (typeof value !== 'number' || !Number.isFinite(value)) {
            return null;
        }

        return Math.max(0, Math.floor(value));
    }

    function completionCommand(): CompletionCommand | null {
        if (projection.execution_kind === 'production') {
            return hasCommand('production_complete')
                ? 'production_complete'
                : null;
        }

        if (mockRehearsal && hasCommand('diagnostic_complete')) {
            return 'diagnostic_complete';
        }

        if (hasCommand('diagnostic_compare')) {
            return 'diagnostic_compare';
        }

        if (hasCommand('diagnostic_complete')) {
            return 'diagnostic_complete';
        }

        return null;
    }

    function commandLabel(command: CompletionCommand | null): string {
        if (command === 'production_complete') {
            return 'Confirm production completion';
        }
        if (command === 'diagnostic_compare') {
            return mockRehearsal ? 'Finish Mock comparison' : 'Compare diagnostic outcome';
        }
        if (command === 'diagnostic_complete') {
            return mockRehearsal ? 'Finish Mock run' : 'Record diagnostic outcome';
        }

        return 'Waiting for review';
    }

    function completionTitle(
        value: OmrWorkbenchCompletion | null,
        diagnostic: boolean,
    ): string {
        if (diagnostic) {
            return text(value?.label, 'Projected diagnostic outcome');
        }

        return text(value?.label, 'Production completion');
    }

    function completionMessage(
        value: OmrWorkbenchCompletion | null,
        diagnostic: boolean,
    ): string {
        if (diagnostic) {
            if (mockRehearsal) {
                return 'Finish Mock opens a review of all configured instances and pages. It does not produce an official score.';
            }

            if (value?.outcome === 'blocked') {
                return 'The diagnostic outcome is blocked and remains isolated from production records.';
            }

            return 'This projected outcome is for diagnostic evidence only; it does not write production data or satisfy physical qualification.';
        }

        if (value !== null) {
            return 'The production run has an immutable completion result from the server.';
        }

        return 'Review the queued sheets and resolve every blocking issue before confirming this production run.';
    }

    async function submitCompletion(): Promise<void> {
        const selectedCommand = completionCommand();
        if (!selectedCommand || !onComplete || submitting || completion !== null) {
            return;
        }

        submitting = true;
        try {
            await onComplete(selectedCommand);
            finishDialogOpen = false;
        } finally {
            submitting = false;
        }
    }

    function invokeCompletion(): void {
        if (mockRehearsal) {
            finishDialogOpen = true;
            return;
        }

        void submitCompletion();
    }

    function closeFinishDialog(): void {
        if (!submitting) {
            finishDialogOpen = false;
        }
    }

    const completion = $derived(projection.completion);
    const command = $derived(completionCommand());
    const completedCaptureCount = $derived(number(completion?.capture_count));
    const readyToComplete = $derived(
        completion === null &&
            command !== null &&
            onComplete !== undefined &&
            (!mockRehearsal || completionReadiness.eligible === true),
    );
    const completionStatus = $derived(
        completion !== null
            ? text(completion.status, completion.outcome ?? 'recorded')
            : readyToComplete
              ? 'ready'
              : 'review_required',
    );
    const official = $derived(
        !diagnostic && completion !== null && completion.official === true,
    );
    const title = $derived(completionTitle(completion, diagnostic));
    const message = $derived(completionMessage(completion, diagnostic));
</script>

<section
    class="border-border bg-card min-w-0 overflow-hidden rounded-lg border shadow-xs"
    data-omr-completion-bar
    data-omr-completion-kind={diagnostic ? 'diagnostic' : 'production'}
    aria-labelledby="omr-completion-title"
>
    <div
        class="flex flex-col gap-2 px-3 py-2 sm:flex-row sm:items-center sm:justify-between sm:px-3"
    >
        <div class="flex min-w-0 items-start gap-2">
            <div
                class={`mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full ${diagnostic ? 'bg-amber-500/10 text-amber-700 dark:text-amber-300' : 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'}`}
                aria-hidden="true"
            >
                {#if diagnostic}
                    <FlaskConical class="size-3.5" />
                {:else if completion !== null}
                    <CheckCircle2 class="size-3.5" />
                {:else}
                    <ShieldCheck class="size-3.5" />
                {/if}
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2
                        id="omr-completion-title"
                        class="text-sm font-semibold tracking-tight"
                    >
                        {title}
                    </h2>
                    <span
                        class={`inline-flex min-h-5 items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold ${completion === null && !readyToComplete ? 'border-amber-500/40 bg-amber-500/10 text-amber-800 dark:text-amber-200' : diagnostic ? 'border-amber-500/40 bg-amber-500/10 text-amber-800 dark:text-amber-200' : 'border-emerald-500/40 bg-emerald-500/10 text-emerald-800 dark:text-emerald-200'}`}
                        data-omr-completion-status={completionStatus}
                    >
                        {#if completion === null && !readyToComplete}
                            Review required
                        {:else if diagnostic}
                            Projected / unofficial
                        {:else if official}
                            Official
                        {:else if completion !== null}
                            Recorded
                        {:else}
                            Ready
                        {/if}
                    </span>
                </div>
                <p
                    class="text-muted-foreground mt-0.5 max-w-2xl text-xs leading-relaxed"
                    data-omr-completion-message
                >
                    {message}
                </p>
                {#if completedCaptureCount !== null}
                    <p
                        class="text-muted-foreground mt-1 text-[11px] tabular-nums"
                        data-omr-completion-captures
                    >
                        {completedCaptureCount} capture{completedCaptureCount ===
                        1
                            ? ''
                            : 's'} included
                    </p>
                {/if}
            </div>
</div>

        {#if mockRehearsal && onComplete && completion === null}
            <button
                type="button"
                class="bg-primary text-primary-foreground hover:bg-primary/90 inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-md px-3 py-2 text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-50"
                data-omr-finish-mock-entry
                disabled={submitting}
                onclick={invokeCompletion}
            >
                Finish Mock
                <ArrowRight class="size-4" aria-hidden="true" />
            </button>
        {:else if command && onComplete && completion === null && readyToComplete}
            <button
                type="button"
                class="bg-primary text-primary-foreground hover:bg-primary/90 focus-visible:ring-ring inline-flex min-h-8 shrink-0 items-center justify-center gap-2 rounded-md px-3 py-1.5 text-xs font-semibold focus-visible:ring-2 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50"
                data-omr-completion-command={command}
                disabled={submitting}
                onclick={invokeCompletion}
            >
                {#if submitting}
                    <LoaderCircle class="size-4 animate-spin" aria-hidden="true" />
                    Working…
                {:else}
                    {commandLabel(command)}
                    <ArrowRight class="size-4" aria-hidden="true" />
                {/if}
            </button>
        {:else if completion !== null}
            <span
                class="text-muted-foreground inline-flex min-h-8 shrink-0 items-center gap-2 text-xs font-medium"
                data-omr-completion-immutable
            >
                <CheckCircle2
                    class="size-4 text-emerald-600 dark:text-emerald-300"
                    aria-hidden="true"
                />
                Immutable result
            </span>
        {:else}
            <span
                class="text-muted-foreground inline-flex min-h-8 shrink-0 items-center gap-2 text-xs font-medium"
                data-omr-completion-waiting
            >
                <ShieldCheck class="size-4" aria-hidden="true" />
                Completion unavailable
            </span>
        {/if}
    </div>
</section>

{#if mockRehearsal && finishDialogOpen}
    <div
        class="fixed inset-0 z-[110] flex items-end justify-center bg-black/55 p-0 backdrop-blur-sm sm:items-center sm:p-4"
        role="presentation"
    >
        <section
            class="border-border bg-card text-card-foreground flex max-h-[90dvh] w-full max-w-xl flex-col overflow-hidden rounded-t-2xl border shadow-2xl sm:rounded-2xl"
            role="dialog"
            aria-modal="true"
            aria-labelledby="omr-finish-mock-title"
            data-omr-finish-mock-dialog
            onkeydown={(event) => { if (event.key === 'Escape') closeFinishDialog(); }}
        >
            <header class="border-border flex items-start justify-between gap-3 border-b px-4 py-4 sm:px-5">
                <div class="min-w-0">
                    <h2 id="omr-finish-mock-title" class="text-base font-semibold">Finish Mock</h2>
                    <p class="text-muted-foreground mt-1 text-xs leading-relaxed">
                        Review server-reported instance, page, and review readiness. Mock results are not official scores.
                    </p>
                </div>
                <button type="button" class="border-border inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-md border" aria-label="Close Finish Mock" onclick={closeFinishDialog}>
                    <X class="size-4" aria-hidden="true" />
                </button>
            </header>
            <div class="min-h-0 flex-1 space-y-3 overflow-y-auto px-4 py-4 sm:px-5">
                <p class="text-muted-foreground text-xs" data-omr-finish-mock-readiness>
                    Server readiness: {text(completionReadiness.status, 'not reported')}
                </p>
                <dl class="grid grid-cols-2 gap-2 text-xs">
                    <div class="border-border rounded-md border p-2">
                        <dt class="text-muted-foreground">Instances complete</dt>
                        <dd class="mt-1 font-semibold tabular-nums">
                            {number(completionReadiness.completed_instance_count) ?? '—'}
                            / {number(completionReadiness.expected_instance_count) ?? '—'}
                        </dd>
                    </div>
                    <div class="border-border rounded-md border p-2">
                        <dt class="text-muted-foreground">Pages captured</dt>
                        <dd class="mt-1 font-semibold tabular-nums">
                            {number(completionReadiness.captured_page_count) ?? '—'}
                            / {number(completionReadiness.expected_page_count) ?? '—'}
                        </dd>
                    </div>
                </dl>
                {#if completionReadiness.in_flight === true}
                    <p class="border-amber-500/30 bg-amber-500/10 rounded-md border px-3 py-2 text-xs" role="status">
                        A capture or review operation is still in flight.
                    </p>
                {/if}
                {#if completionReadiness.has_recovery === true}
                    <p class="border-amber-500/30 bg-amber-500/10 rounded-md border px-3 py-2 text-xs" role="status">
                        Resolve the outstanding recovery item before finishing.
                    </p>
                {/if}
                {#if readinessInstances.some((instance) => instance.complete !== true)}
                    <ul class="border-border divide-border rounded-md border text-xs" aria-label="Mock instance readiness">
                        {#each readinessInstances.filter((instance) => instance.complete !== true) as instance, index (`${String(instance.instance_no ?? index)}`)}
                            <li class="flex flex-col gap-1 border-b p-3 last:border-b-0">
                                <span class="font-semibold">Instance {number(instance.instance_no) ?? index + 1} · {text(instance.result_state, 'Needs review')}</span>
                                <span class="text-muted-foreground">
                                    {number(instance.missing_page_count) ?? 0} missing pages ·
                                    {number(instance.unresolved_item_count) ?? 0} unresolved items
                                </span>
                            </li>
                        {/each}
                    </ul>
                {/if}
                {#if !command || completion === null && !readyToComplete}
                    <p class="border-border bg-muted/30 text-muted-foreground rounded-md border px-3 py-2 text-xs" role="status" data-omr-finish-mock-blocked>
                        The server has not projected a permitted finish command. Resolve the listed blockers and refresh this run.
                    </p>
                {/if}
            </div>
            <footer class="border-border bg-card/95 flex flex-col-reverse gap-2 border-t px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] sm:flex-row sm:justify-end sm:px-5">
                <button type="button" class="border-border inline-flex min-h-11 items-center justify-center rounded-md border px-4 text-sm font-medium" disabled={submitting} onclick={closeFinishDialog}>
                    Return to Queue
                </button>
                {#if command && onComplete && completion === null && readyToComplete}
                    <button type="button" class="bg-primary text-primary-foreground inline-flex min-h-11 items-center justify-center gap-2 rounded-md px-4 text-sm font-semibold disabled:opacity-50" data-omr-finish-mock-command={command} disabled={submitting} onclick={() => void submitCompletion()}>
                        {#if submitting}<LoaderCircle class="size-4 animate-spin" aria-hidden="true" />Working…{:else}{commandLabel(command)}<ArrowRight class="size-4" aria-hidden="true" />{/if}
                    </button>
                {/if}
            </footer>
        </section>
    </div>
{/if}
