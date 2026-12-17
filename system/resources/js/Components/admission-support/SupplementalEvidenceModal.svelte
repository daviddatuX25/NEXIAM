<script>
    import { useForm } from '@inertiajs/svelte';
    import { X } from 'lucide-svelte';
    import { newIdempotencyKey } from '@/lib/utils';
    import { toastSuccess } from '@/lib/toast.js';

    /**
     * @typedef {Object} Props
     * @property {boolean} open
     * @property {() => void} onClose
     * @property {number|string|null} attemptId
     * @property {Record<string, any>} [baselineEvidence]
     * @property {Record<string, any>|null} [inputSchema]
     * @property {number|string|null} [benchmarkActivationId]
     * @property {string|null} [schemaDigest]
     */

    const VALID_PARENTS = ['riasec_r', 'riasec_i', 'riasec_a', 'riasec_s', 'riasec_e', 'riasec_c'];
    const PARENT_LABELS = {
        riasec_r: 'Realistic',
        riasec_i: 'Investigative',
        riasec_a: 'Artistic',
        riasec_s: 'Social',
        riasec_e: 'Enterprising',
        riasec_c: 'Conventional',
    };

    let {
        open = false,
        onClose = () => {},
        attemptId = null,
        baselineEvidence = {},
        inputSchema = null,
        benchmarkActivationId = null,
        schemaDigest = null,
    } = $props();

    const form = useForm({
        evidence_source: 'examinee_statement',
        vocational_activities: [],
        activities_reviewed: false,
        counselor_notes: '',
        benchmark_activation_id: null,
        schema_digest: null,
        idempotency_key: newIdempotencyKey(),
    });
    let wasOpen = $state(false);
    let sessionSchema = $state(null);
    let sessionActivationId = $state(null);
    let sessionSchemaDigest = $state(null);
    let activityTouched = $state(false);
    let activitySelectionChanged = $state(false);
    let evidenceSource = $state('');
    let vocationalActivities = $state([]);
    let activitiesReviewed = $state(false);
    let counselorNotes = $state('');

    const hasEvidenceContext = $derived(
        benchmarkActivationId !== null
        && benchmarkActivationId !== undefined
        && typeof schemaDigest === 'string'
        && schemaDigest.length > 0,
    );
    const sessionIsStale = $derived(
        open && (
            String(benchmarkActivationId ?? '') !== String(sessionActivationId ?? '')
            || String(schemaDigest ?? '') !== String(sessionSchemaDigest ?? '')
        ),
    );
    const groupedActivities = $derived(
        VALID_PARENTS.map((parent) => ({
            parent,
            label: PARENT_LABELS[parent],
            activities: (sessionSchema?.activities ?? []).filter((activity) => activity.parent === parent),
        })),
    );
    const schemaIsValid = $derived(isValidInputSchema(inputSchema));

    function isValidInputSchema(schema) {
        if (!schema || !Array.isArray(schema.subjects) || !Array.isArray(schema.activities)) {
            return false;
        }

        const activityIds = new Set();
        const parents = new Set();
        for (const activity of schema.activities) {
            if (
                !activity
                || (typeof activity.id !== 'string' && typeof activity.id !== 'number')
                || activityIds.has(String(activity.id))
                || typeof activity.label !== 'string'
                || !VALID_PARENTS.includes(activity.parent)
            ) {
                return false;
            }
            activityIds.add(String(activity.id));
            parents.add(activity.parent);
        }

        return VALID_PARENTS.every((parent) => parents.has(parent));
    }
    function snapshotInputSchema(schema) {
        return {
            activities: schema.activities.map((activity) => ({ ...activity })),
        };
    }


    $effect(() => {
        if (!open) {
            wasOpen = false;
            return;
        }
        if (wasOpen) {
            return;
        }
        wasOpen = true;

        sessionSchema = schemaIsValid ? snapshotInputSchema(inputSchema) : null;
        sessionActivationId = benchmarkActivationId;
        sessionSchemaDigest = schemaDigest;
        const activities = baselineEvidence?.vocational_activities ?? baselineEvidence?.vocational_tags ?? [];
        activityTouched = false;
        activitySelectionChanged = false;
        evidenceSource = baselineEvidence?.evidence_source === 'examinee_statement' ? 'examinee_statement' : '';
        vocationalActivities = Array.isArray(activities) ? [...activities] : [];
        activitiesReviewed = baselineEvidence?.activities_reviewed === true;
        counselorNotes = baselineEvidence?.counselor_notes ?? '';
        form.benchmark_activation_id = benchmarkActivationId;
        form.schema_digest = schemaDigest;
        form.idempotency_key = newIdempotencyKey();
        form.clearErrors();
    });


    function toggleActivity(id) {
        activityTouched = true;
        activitySelectionChanged = true;
        activitiesReviewed = false;
        vocationalActivities = vocationalActivities.some((activity) => String(activity) === String(id))
            ? vocationalActivities.filter((activity) => String(activity) !== String(id))
            : [...vocationalActivities, id];
    }

    function markActivitiesReviewed() {
        activityTouched = true;
    }

    function submit(event) {
        event.preventDefault();
        if (!attemptId || !sessionSchema || sessionIsStale || !hasEvidenceContext || !evidenceSource || (activitySelectionChanged && !activitiesReviewed)) {
            return;
        }

        form.setStore({
            evidence_source: evidenceSource,
            vocational_activities: vocationalActivities,
            activities_reviewed: activitiesReviewed,
            counselor_notes: counselorNotes,
            benchmark_activation_id: sessionActivationId,
            schema_digest: sessionSchemaDigest,
        });
        form.transform((data) => {
            const payload = { ...data };
            if (!activityTouched) {
                delete payload.vocational_activities;
                delete payload.activities_reviewed;
            }
            return payload;
        }).post(`/consultation/${attemptId}/evidence`, {
            preserveScroll: true,
            onSuccess: () => {
                onClose();
                toastSuccess('Supplemental evidence recorded successfully.');
            },
        });
    }
</script>

{#if open}
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-6"
        role="presentation"
        onclick={(event) => { if (event.target === event.currentTarget && !form.processing) onClose(); }}
    >
        <div
            class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl border border-border bg-background shadow-xl"
            role="dialog"
            aria-modal="true"
            aria-labelledby="supplemental-evidence-title"
            tabindex="-1"
            onkeydown={(event) => { if (event.key === 'Escape' && !form.processing) onClose(); }}
        >
            <header class="flex items-start justify-between gap-4 border-b border-border/60 px-5 py-4">
                <div>
                    <h2 id="supplemental-evidence-title" class="text-base font-semibold tracking-tight">
                        Record Supplemental Evidence
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Record career-interest activities and counseling context. These are separate from aptitude and GWA model inputs.
                    </p>
                </div>
                <button type="button" class="rounded-md p-1.5 text-muted-foreground hover:bg-muted hover:text-foreground" onclick={onClose} aria-label="Close supplemental evidence" disabled={form.processing}>
                    <X class="size-4" />
                </button>
            </header>

            <form onsubmit={submit} class="flex min-h-0 flex-1 flex-col">
                <div class="space-y-5 overflow-y-auto px-5 py-4">
                    {#if !sessionSchema}
                        <p role="alert" class="rounded-md border border-destructive/40 bg-destructive/5 p-3 text-sm text-destructive">
                            Advisory activity definitions are unavailable or invalid. Evidence cannot be recorded until the current definitions are available.
                        </p>
                    {:else if !hasEvidenceContext}
                        <p role="alert" class="rounded-md border border-destructive/40 bg-destructive/5 p-3 text-sm text-destructive">
                            The active benchmark binding is unavailable. Evidence can be reviewed here, but recording is blocked until an active benchmark and schema digest are available.
                        </p>
                    {:else if sessionIsStale}
                        <p role="alert" class="rounded-md border border-destructive/40 bg-destructive/5 p-3 text-sm text-destructive">
                            The active benchmark or schema changed while this form was open. Your entries are preserved; close and reopen the form to review the current source before recording.
                        </p>
                    {/if}


                    <div class="space-y-1.5">
                        <label for="evidence-source" class="text-sm font-semibold">Evidence source</label>
                        <select id="evidence-source" bind:value={evidenceSource} required disabled={!sessionSchema || sessionIsStale || form.processing} class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs">
                            <option value="" disabled>Select the reviewed source</option>
                            <option value="examinee_statement">Applicant declaration</option>
                        </select>
                        {#if form.errors.evidence_source}
                            <p class="text-xs text-destructive">{form.errors.evidence_source}</p>
                        {/if}
                    </div>

                    <fieldset class="space-y-3" disabled={!sessionSchema || sessionIsStale || form.processing}>
                        <legend class="text-sm font-semibold">Vocational &amp; Career Activities (Advisory)</legend>
                        <p class="text-xs text-muted-foreground">Select the activities discussed with the applicant. Mark the review complete even when none were selected.</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            {#each groupedActivities as group (group.parent)}
                                <div class="rounded-lg border border-border/60 p-3">
                                    <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">{group.label}</h3>
                                    <div class="flex flex-wrap gap-1.5">
                                        {#each group.activities as activity (activity.id)}
                                            {@const selected = vocationalActivities.some((id) => String(id) === String(activity.id))}
                                            <button
                                                type="button"
                                                aria-pressed={selected}
                                                class={`rounded-full border px-2.5 py-1 text-xs transition-colors ${selected ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-background text-foreground hover:bg-muted'}`}
                                                onclick={() => toggleActivity(activity.id)}
                                            >
                                                {activity.label}
                                            </button>
                                        {/each}
                                    </div>
                                </div>
                            {/each}
                        </div>
                        <label class="flex items-start gap-2 text-sm">
                            <input type="checkbox" bind:checked={activitiesReviewed} onchange={markActivitiesReviewed} class="mt-0.5 size-4 rounded border-input" />
                            <span>I reviewed the applicant’s activities. No selection is a reviewed-empty response.</span>
                        </label>
                        {#if activitySelectionChanged && !activitiesReviewed}
                            <p class="text-xs text-muted-foreground">Confirm the review after changing activities before recording them.</p>
                        {/if}
                        {#if form.errors.vocational_activities || form.errors.activities_reviewed}
                            <p class="text-xs text-destructive">{form.errors.vocational_activities ?? form.errors.activities_reviewed}</p>
                        {/if}
                    </fieldset>
                    <div class="space-y-1.5">
                        <label for="counselor-notes" class="text-sm font-semibold">Counselor notes</label>
                        <textarea
                            id="counselor-notes"
                            bind:value={counselorNotes}
                            maxlength="1000"
                            rows="3"
                            disabled={!sessionSchema || sessionIsStale || form.processing}
                            class="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            placeholder="Record relevant context for this Release Day session."
                        ></textarea>
                        {#if form.errors.counselor_notes}
                            <p class="text-xs text-destructive">{form.errors.counselor_notes}</p>
                        {/if}
                    </div>
                </div>

                <footer class="flex justify-end gap-2 border-t border-border/60 px-5 py-3">
                    <button type="button" class="h-9 rounded-md border border-input px-3 text-sm font-medium hover:bg-muted" onclick={onClose} disabled={form.processing}>Cancel</button>
                    <button type="submit" class="h-9 rounded-md bg-primary px-4 text-sm font-semibold text-primary-foreground hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60" disabled={form.processing || !attemptId || !sessionSchema || !hasEvidenceContext || sessionIsStale || !evidenceSource || (activitySelectionChanged && !activitiesReviewed)}>
                        {form.processing ? 'Recording…' : 'Record Evidence'}
                    </button>
                </footer>
            </form>
        </div>
    </div>
{/if}
