<script>
    import { Button } from '@/Components/ui/button';
    import { SlidersHorizontal } from 'lucide-svelte';

    /**
     * @typedef {Object} Props
     * @property {Record<string, any>} [evidence]
     * @property {Record<string, any>|null} [inputSchema]
     * @property {() => void} [onRecordSupplementalEvidence]
     */

    const PARENT_LABELS = {
        riasec_r: 'Realistic',
        riasec_i: 'Investigative',
        riasec_a: 'Artistic',
        riasec_s: 'Social',
        riasec_e: 'Enterprising',
        riasec_c: 'Conventional',
    };

    let {
        evidence = {},
        inputSchema = null,
        onRecordSupplementalEvidence = () => {},
    } = $props();

    const gwa = $derived(evidence?.gwa === null || evidence?.gwa === undefined ? null : evidence.gwa);
    const strand = $derived(evidence?.strand || null);
    const track = $derived(evidence?.track || evidence?.shs_track || null);
    const strandDisplay = $derived(
        track && strand && track !== strand ? `${track} · ${strand}` : strand || track,
    );
    const evidenceSourceLabel = $derived(
        evidence?.evidence_source === 'physical_form_138'
            ? 'Physical Form 138 / Report Card'
            : evidence?.evidence_source === 'examinee_statement' ? 'Applicant declaration' : null,
    );
    const activityDefinitions = $derived(
        new Map((Array.isArray(inputSchema?.activities) ? inputSchema.activities : []).map((activity) => [String(activity.id), activity])),
    );
    const activityIds = $derived(
        Array.isArray(evidence?.vocational_activities)
            ? evidence.vocational_activities
            : Array.isArray(evidence?.vocational_tags) ? evidence.vocational_tags : [],
    );
    const activityGroups = $derived(
        Object.entries(PARENT_LABELS)
            .map(([parent, label]) => ({
                parent,
                label,
                activities: activityIds
                    .map((id) => activityDefinitions.get(String(id)) ?? { id, label: String(id), parent: null })
                    .filter((activity) => activity.parent === parent),
            }))
            .filter((group) => group.activities.length > 0),
    );
    const ungroupedActivities = $derived(
        activityIds
            .map((id) => activityDefinitions.get(String(id)) ?? { id, label: String(id), parent: null })
            .filter((activity) => !PARENT_LABELS[activity.parent]),
    );
    const riasecTags = $derived(Array.isArray(evidence?.riasec_tags) ? evidence.riasec_tags.map((tag) => String(tag).trim()).filter(Boolean) : []);
    const activityDetails = $derived(activityIds.map((id) => activityDefinitions.get(String(id)) ?? { id, label: String(id), parent: null }));
    const vocationalTags = $derived([
        ...new Set([
            ...riasecTags,
            ...activityGroups.map((group) => group.label),
            ...ungroupedActivities.map((activity) => String(activity.label ?? activity.id).trim()).filter(Boolean),
        ]),
    ]);
</script>

<div class="rounded-xl border border-border/80 bg-card p-4 shadow-xs">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border/60 pb-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-foreground">Applicant Evidence · Sealed Examination Profile</span>
        </div>

        <Button type="button" variant="outline" size="sm" class="min-h-10 gap-1.5 px-3 text-sm font-semibold" onclick={onRecordSupplementalEvidence}>
            <SlidersHorizontal class="size-4" aria-hidden="true" />
            + Record Supplemental Evidence
        </Button>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
        <section class="flex h-full min-w-0 flex-col gap-2 rounded-xl border border-border/70 bg-muted/20 p-4" aria-label="High School GWA">
            <h3 class="text-xs font-bold uppercase tracking-wider text-foreground">High School GWA</h3>
            {#if gwa !== null}
                <span class="font-mono text-xl font-bold text-foreground tabular-nums">{gwa}</span>
            {:else}
                <span class="text-sm italic text-muted-foreground">Not recorded</span>
            {/if}
        </section>

        <section class="flex h-full min-w-0 flex-col gap-2 rounded-xl border border-border/70 bg-muted/20 p-4" aria-label="Senior High School track and strand">
            <h3 class="text-xs font-bold uppercase tracking-wider text-foreground">SHS Track &amp; Strand</h3>
            {#if strandDisplay}
                <span class="break-words text-base font-semibold text-foreground">{strandDisplay}</span>
            {:else}
                <span class="text-sm italic text-muted-foreground">Not recorded</span>
            {/if}
            <span class="text-xs font-semibold text-foreground">Required</span>
        </section>


        <section class="flex h-full min-w-0 flex-col gap-2 rounded-xl border border-border/70 bg-muted/20 p-4" aria-label="Recorded career activities">
            <h3 class="text-xs font-bold uppercase tracking-wider text-foreground">Career Activities</h3>
            {#if vocationalTags.length > 0}
                <ul class="flex flex-wrap items-center gap-2" aria-label="Recorded career activities and interest tags">
                    {#each vocationalTags as tag (tag)}
                        <li class="max-w-full break-words rounded-md border border-border bg-secondary px-2.5 py-1 text-sm font-medium text-secondary-foreground">{tag}</li>
                    {/each}
                </ul>
            {:else if evidence?.activities_reviewed === true}
                <p class="text-sm italic text-muted-foreground">Reviewed · no activities selected</p>
            {:else}
                <p class="text-sm italic text-muted-foreground">Not recorded</p>
            {/if}
        </section>
    </div>

    <details class="mt-4 border-t border-border/60 pt-3">
        <summary class="min-h-10 cursor-pointer py-2 text-sm font-semibold text-foreground">Additional evidence details</summary>
        {#if evidenceSourceLabel}
            <p class="py-2 text-sm text-foreground"><span class="font-semibold">Supplemental source:</span> {evidenceSourceLabel}</p>
        {/if}
        <div class="space-y-2 py-2 text-sm text-foreground">
            <p><span class="font-semibold">SHS track and strand:</span> Required applicant input. No priority-strand match or institutional equivalence is inferred.</p>
            <p>Recorded career activities are exploratory interest cues and not a certified psychological inventory.</p>
        </div>
        {#if evidence?.counselor_notes}
            <p class="whitespace-pre-wrap py-2 text-sm text-foreground">{evidence.counselor_notes}</p>
        {/if}
        {#if activityDetails.length > 0}
            <section class="mt-2 space-y-1" aria-label="Recorded activity details">
                <h4 class="text-sm font-semibold text-foreground">Recorded activities</h4>
                <ul class="space-y-1 text-sm text-foreground">
                    {#each activityDetails as activity (activity.id)}
                        <li>{activity.label}</li>
                    {/each}
                </ul>
                <p class="text-xs text-muted-foreground">Activity IDs: {activityDetails.map((activity) => activity.id).join(', ')}</p>
            </section>
        {/if}
    </details>
</div>

