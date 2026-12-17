<script lang="ts">
    type Pathway = 'strands' | 'previous_courses';

    type Crosswalk = {
        source_namespace: string;
        source_key: string;
    };

    type EducationSource = {
        id: number;
        version: number;
        label: string;
        acronym: string | null;
        classification: string | null;
        source_namespace: string | null;
        source_key: string | null;
    };

    type CapturedIdentity = {
        pathway: Pathway;
        source_entry_id: number;
        source_entry_version: number;
        snapshot: {
            label: string;
            acronym?: string | null;
            classification?: string | null;
            crosswalk?: Crosswalk | null;
        };
    };

    type Freshness = {
        pathway: Pathway;
        source_entry_id: number;
        captured_version: number;
        status: 'current' | 'stale' | 'unavailable';
        current_version?: number;
    };

    type SourcePage = {
        items: EducationSource[];
        next_cursor: number | null;
    };

    type FetchSources = (args: { pathway: Pathway; cursor: number | null }) => Promise<SourcePage>;

    let {
        pathway,
        currentCapturedItems,
        stagedSelections = [],
        freshness = [],
        fetchSources,
        refreshFreshness = async () => {},
        onStage,
        onRemoveStaged,
        dirty = false,
        busy = false,
        pending = false,
        conflict = false,
        readOnly = false,
        revoked = false,
    }: {
        pathway: Pathway;
        currentCapturedItems: CapturedIdentity[];
        stagedSelections?: { pathway: Pathway; source_entry_id: number; expected_entry_version: number }[];
        fetchSources: FetchSources;
        refreshFreshness?: () => Promise<void>;
        freshness?: Freshness[];
        onStage: (pathway: Pathway, item: EducationSource) => void;
        onRemoveStaged: (pathway: Pathway, sourceEntryId: number) => void;
        dirty?: boolean;
        busy?: boolean;
        pending?: boolean;
        conflict?: boolean;
        readOnly?: boolean;
        revoked?: boolean;
    } = $props();

    let sources = $state<EducationSource[]>([]);
    let nextCursor = $state<number | null>(null);
    let loaded = $state(false);
    let loading = $state(false);
    let error = $state<string | null>(null);
    let localRevoked = $state(false);
    let search = $state('');

    const unavailable = $derived(revoked || localRevoked);
    const currentItems = $derived(currentCapturedItems.filter((item) => item.pathway === pathway));
    const currentSourceIds = $derived(new Set([
        ...currentItems.filter((item) => sourceStatus(item)?.status !== 'stale').map((item) => item.source_entry_id),
        ...stagedSelections.filter((item) => item.pathway === pathway).map((item) => item.source_entry_id),
    ]));
    const visibleSources = $derived.by(() => {
        const query = search.trim().toLocaleLowerCase();
        return sources.filter((source) => {
            if (currentSourceIds.has(source.id)) return false;
            if (!query) return true;
            return [
                source.label,
                source.acronym,
                source.classification,
                source.source_namespace,
                source.source_key,
                sourceIdentifier(source),
                String(source.id),
                `v${source.version}`,
            ].some((value) => value?.toLocaleLowerCase().includes(query));
        });
    });

    function sourceIdentifier(source: EducationSource): string {
        return source.source_namespace && source.source_key
            ? `${source.source_namespace}:${source.source_key} · catalog #${source.id} · v${source.version}`
            : `catalog #${source.id} · v${source.version}`;
    }

    function capturedIdentifier(item: CapturedIdentity): string {
        const crosswalk = item.snapshot.crosswalk;
        return crosswalk
            ? `${crosswalk.source_namespace}:${crosswalk.source_key} · catalog #${item.source_entry_id} · v${item.source_entry_version}`
            : `catalog #${item.source_entry_id} · v${item.source_entry_version}`;
    }

    function sourceStatus(item: CapturedIdentity): Freshness | undefined {
        return freshness.find((record) => record.pathway === item.pathway
            && record.source_entry_id === item.source_entry_id
            && record.captured_version === item.source_entry_version);
    }

    function recapture(item: CapturedIdentity): void {
        const status = sourceStatus(item);
        const source = sources.find((candidate) => candidate.id === item.source_entry_id
            && candidate.version === status?.current_version);
        if (busy || pending || unavailable || conflict || readOnly || status?.status !== 'stale' || !source) return;
        onStage(pathway, source);
    }

    async function loadSources(cursor: number | null = null): Promise<void> {
        if (loading || unavailable || busy || pending) return;
        loading = true;
        error = null;
        if (cursor === null) {
            sources = [];
            nextCursor = null;
            loaded = false;
        }
        try {
            if (cursor === null) {
                await refreshFreshness();
            }
            const page = await fetchSources({ pathway, cursor });
            sources = cursor === null
                ? page.items
                : [...sources, ...page.items.filter((item) => !sources.some((loadedSource) => loadedSource.id === item.id))];
            nextCursor = page.next_cursor;
            loaded = true;
        } catch (caught) {
            const kind = typeof caught === 'object' && caught !== null && 'kind' in caught ? String(caught.kind) : '';
            if (kind === 'revoked' || kind === 'forbidden') {
                localRevoked = true;
                error = null;
            } else {
                error = 'The source pool could not be loaded. Try again.';
            }
        } finally {
            loading = false;
        }
    }


    function capture(source: EducationSource): void {
        if (busy || pending || unavailable || conflict || readOnly) return;
        onStage(pathway, source);
    }

    function retry(): void {
        void loadSources(null);
    }
</script>

<section class="min-w-0 space-y-4 rounded-lg border border-border bg-card p-4 sm:p-5" aria-labelledby={`unreviewed-education-${pathway}-heading`}>
    <header class="space-y-1">
        <h2 id={`unreviewed-education-${pathway}-heading`} class="text-base font-semibold">Unreviewed {pathway === 'strands' ? 'SHS strands and tracks' : 'previous college courses'}</h2>
        <p class="text-sm text-muted-foreground">
            Select unreviewed source identities to stage locally. Save commits them with course edits; they do not affect ratings or scores.
        </p>
    </header>

    {#if stagedSelections.some((item) => item.pathway === pathway)}
        <section class="space-y-2" aria-label={`Selections staged for ${pathway === 'strands' ? 'SHS strands and tracks' : 'previous college courses'}`}>
            <h3 class="text-sm font-semibold">Selected for next Save</h3>
            <p class="text-xs text-muted-foreground">Selections remain local until you save the course draft. They are not reviewed or rated.</p>
            <ul class="divide-y divide-border rounded-md border border-border">
                {#each stagedSelections.filter((item) => item.pathway === pathway) as item (`${item.pathway}:${item.source_entry_id}`)}
                    {@const source = sources.find((candidate) => candidate.id === item.source_entry_id)}
                    <li class="flex flex-wrap items-center justify-between gap-3 p-3">
                        <span class="break-words text-sm">{source?.version === item.expected_entry_version ? source.label : `Catalog #${item.source_entry_id}`} · v{item.expected_entry_version}</span>
                        <div class="flex flex-wrap gap-2">
                            {#if source && source.version !== item.expected_entry_version}
                                <button type="button" class="min-h-11 rounded-md border border-input px-3 text-sm" disabled={busy || pending || conflict || readOnly || unavailable} onclick={() => onStage(pathway, source)}>Replace staged v{item.expected_entry_version} with current v{source.version}</button>
                            {/if}
                            <button type="button" class="min-h-11 shrink-0 rounded-md border border-input px-3 text-sm" disabled={busy || pending || readOnly || unavailable} onclick={() => onRemoveStaged(pathway, item.source_entry_id)}>Remove</button>
                        </div>
                    </li>
                {/each}
            </ul>
        </section>
    {/if}
    {#if dirty}
        <p class="rounded-md border border-amber-500/40 bg-amber-500/5 p-3 text-sm" role="status">
            Draft edits and source selections will be committed together with Save.
        </p>
    {/if}
    {#if conflict}
        <p class="rounded-md border border-amber-500/40 bg-amber-500/5 p-3 text-sm" role="alert">
            Draft conflict detected. Resolve the current draft state before saving selections.
        </p>
    {/if}
    {#if unavailable}
        <p class="rounded-md border border-destructive/40 bg-destructive/5 p-3 text-sm" role="alert">
            Access to this source pool is no longer available. No further source data can be loaded or selected.
        </p>
    {:else if pending}
        <p class="rounded-md border border-amber-500/40 bg-amber-500/5 p-3 text-sm" role="status" aria-live="polite">
            A Save request is still pending. Resolve or retry it before continuing.
        </p>
    {:else if busy}
        <p class="rounded-md border border-amber-500/40 bg-amber-500/5 p-3 text-sm" role="status" aria-live="polite">
            A draft command is in progress.
        </p>
    {:else if error}
        <div class="space-y-2 rounded-md border border-destructive/40 bg-destructive/5 p-3 text-sm" role="alert">
            <p>{error}</p>
            <button type="button" class="min-h-[44px] rounded-md border border-input px-3" onclick={retry} disabled={loading || busy || pending}>Retry source pool</button>
        </div>
    {/if}

    {#if currentItems.length > 0 && !unavailable}
        <section class="space-y-2" aria-labelledby={`captured-identity-${pathway}-heading`}>
            <h3 id={`captured-identity-${pathway}-heading`} class="text-sm font-semibold">Captured identities</h3>
            <p class="text-xs text-muted-foreground">Saved snapshots remain unchanged until explicitly updated.</p>
            <ul class="divide-y divide-border rounded-md border border-border">
                {#each currentItems as item (`${item.pathway}:${item.source_entry_id}`)}
                    <li class="space-y-1 p-3">
                        <p class="break-words text-sm font-medium">{item.snapshot.label}</p>
                        <p class="break-words text-xs text-muted-foreground">{capturedIdentifier(item)}</p>
                        {#if item.snapshot.acronym}<p class="text-xs text-muted-foreground">{item.snapshot.acronym}</p>{/if}
                        {#if item.snapshot.classification}<p class="text-xs text-muted-foreground">{item.snapshot.classification}</p>{/if}
                        {#if sourceStatus(item)?.status === 'current'}
                            <p class="text-xs text-muted-foreground">Source version is current.</p>
                        {:else if sourceStatus(item)?.status === 'stale'}
                            <p class="text-xs text-muted-foreground">Source changed: captured v{item.source_entry_version}; current v{sourceStatus(item)?.current_version}.</p>
                            <button type="button" class="min-h-11 rounded-md border border-input px-3 text-sm" disabled={busy || pending || conflict || readOnly || unavailable || !sources.some((source) => source.id === item.source_entry_id && source.version === sourceStatus(item)?.current_version)} onclick={() => recapture(item)}>
                                Stage current source version for next Save
                            </button>
                        {:else if sourceStatus(item)?.status === 'unavailable'}
                            <p class="text-xs text-muted-foreground">Current source is unavailable; the saved snapshot is retained.</p>
                        {:else}
                            <p class="text-xs text-muted-foreground">Current source status has not been checked.</p>
                        {/if}
                    </li>
                {/each}
            </ul>
        </section>
    {/if}

    {#if !loaded && !unavailable}
        <div class="rounded-md border border-border bg-muted/30 p-3 text-sm text-muted-foreground" role="status" aria-live="polite">
            {#if loading}Loading active sources…{:else}<button type="button" class="min-h-[44px] rounded-md border border-input px-3 text-foreground" onclick={retry} disabled={busy || pending}>Load active sources</button>{/if}
        </div>
    {:else if loaded && !unavailable}
        <section class="space-y-3" aria-labelledby={`source-pool-${pathway}-heading`}>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div class="space-y-1">
                    <h3 id={`source-pool-${pathway}-heading`} class="text-sm font-semibold">Available active sources</h3>
                    <label class="block text-sm" for={`unreviewed-education-${pathway}-search`}>Search loaded names or source identifiers</label>
                    <input id={`unreviewed-education-${pathway}-search`} type="search" bind:value={search} class="min-h-[44px] w-full rounded-md border border-input bg-background px-3 text-sm" autocomplete="off" />
                </div>
                <button type="button" class="min-h-[44px] shrink-0 rounded-md border border-input px-3 text-sm font-medium" onclick={retry} disabled={loading || busy || pending || unavailable}>
                    {#if loading}Refreshing…{:else}Refresh active sources{/if}
                </button>
            </div>
            {#if visibleSources.length > 0}
                <ul class="space-y-2">
                    {#each visibleSources as source (source.id)}
                        <li class="flex flex-col gap-3 rounded-md border border-border p-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0 space-y-1">
                                <p class="break-words text-sm font-medium">{source.label}</p>
                                <p class="break-words text-xs text-muted-foreground">{sourceIdentifier(source)}</p>
                                {#if source.acronym}<p class="text-xs text-muted-foreground">{source.acronym}</p>{/if}
                                {#if source.classification}<p class="text-xs text-muted-foreground">{source.classification}</p>{/if}
                            </div>
                            <button
                                type="button"
                                class="min-h-[44px] shrink-0 rounded-md border border-input px-4 text-sm font-medium"
                                disabled={busy || pending || conflict || loading || unavailable || readOnly}
                                aria-label={`Select ${source.label}, ${sourceIdentifier(source)}`}
                                onclick={() => capture(source)}
                            >
                                Select for next Save
                            </button>
                        </li>
                    {/each}
                </ul>
            {:else}
                <p class="rounded-md border border-border bg-muted/30 p-3 text-sm text-muted-foreground" role="status">
                    {#if search.trim()}No loaded active sources match this search.{:else}No unselected sources are present on this loaded page.{/if}
                </p>
            {/if}
            {#if nextCursor !== null}
                <button
                    type="button"
                    class="min-h-[44px] w-full rounded-md border border-input px-3 text-sm font-medium sm:w-auto"
                    disabled={loading || busy || pending || unavailable}
                    onclick={() => loadSources(nextCursor)}
                >
                    {#if loading}Loading…{:else}Load more active sources{/if}
                </button>
            {/if}
        </section>
    {/if}
</section>
