<script lang="ts">
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import { Button } from '@/Components/ui/button';
    import { Link, router } from '@inertiajs/svelte';
    import { RefreshCw, Save, Upload } from 'lucide-svelte';
    import {
        appendSuggestionEntries,
        createSuggestionDrafts,
        parseSuggestionCsv,
        parseSuggestionDraft,
        serializeSuggestionEntries,
        suggestionCategories,
        type SuggestionCategory,
        type SuggestionDrafts,
        type SuggestionEntry,
        type SuggestionList,
    } from '@/lib/application-suggestion-editor';
    import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
    import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
    import { resolveSetupApplicationSuggestionsGuide } from '@/lib/walkthrough/tours/setup-application-suggestions';

    type Lists = Record<SuggestionCategory, SuggestionList>;
    let {
        suggestion_lists,
        education_catalogs = { enabled: false, schools: [], strands: [], previous_courses: [] },
    } = $props<{
        suggestion_lists: Lists;
        education_catalogs?: { enabled: boolean; schools: unknown[]; strands: unknown[]; previous_courses: unknown[] };
    }>();
    let selected = $state<SuggestionCategory>('schools');
    let drafts = $state<SuggestionDrafts>(
        createSuggestionDrafts(suggestion_lists),
    );
    let saving = $state(false);
    let uploading = $state(false);
    let reloading = $state(false);
    let guideOpen = $state(false);
    const hasDirtyDraft = $derived(
        suggestionCategories.some((category) => drafts[category].text !== serializeSuggestionEntries(suggestion_lists[category]?.entries ?? [])),
    );
    const guideDefinition = $derived(resolveSetupApplicationSuggestionsGuide({
        enabledCatalogs: education_catalogs.enabled,
        selectedCategory: selected,
        listCounts: {
            schools: suggestion_lists.schools.entries.length,
            shs: suggestion_lists.shs.entries.length,
            programs: suggestion_lists.programs.entries.length,
            cultural_groups: suggestion_lists.cultural_groups.entries.length,
        },
        editorDirty: hasDirtyDraft,
        importBusy: uploading,
    }));
    let status = $state('');
    const names: Record<SuggestionCategory, string> = {
        schools: 'Schools',
        shs: 'Strands / tracks',
        programs: 'Previous courses',
        cultural_groups: 'Cultural groups',
    };
    const breadcrumbs = [
        { label: 'Setup', href: '/setup' },
        { label: 'Application suggestions' },
    ];
    const draft = $derived(drafts[selected]);
    const busy = $derived(saving || uploading || reloading);
    const legacyListRetired = $derived(
        education_catalogs.enabled && selected !== 'cultural_groups',
    );
    const catalogManagementHref = $derived(
        selected === 'schools'
            ? '/setup/education-catalogs/schools'
            : selected === 'shs'
              ? '/setup/education-catalogs/strands'
              : '/setup/education-catalogs/previous_courses',
    );

    function save(): void {
        if (legacyListRetired) return;
        const category = selected;
        const targetDraft = drafts[category];
        const entries = parseSuggestionDraft(targetDraft.text);
        if (entries.length > 5000) {
            targetDraft.error = 'A list can contain at most 5,000 names.';
            return;
        }
        targetDraft.error = '';
        status = '';
        targetDraft.stale = false;
        saving = true;
        router.put(
            '/setup/application-suggestions',
            {
                category,
                expected_revision: targetDraft.revision,
                entries,
            },
            {
                preserveScroll: true,
                onSuccess: (page) => {
                    const updated = page.props.suggestion_lists as
                        Lists | undefined;
                    if (updated) {
                        drafts[category] =
                            createSuggestionDrafts(updated)[category];
                        suggestion_lists = updated;
                    }
                    status = `${names[category]} saved.`;
                },
                onError: (errors) => {
                    const message = Object.values(errors).find(
                        (value) => typeof value === 'string',
                    );
                    if (typeof message === 'string') {
                        targetDraft.error = message;
                        targetDraft.stale = 'expected_revision' in errors;
                    } else {
                        targetDraft.error =
                            'Could not save this list. Your draft is still here; try again.';
                    }
                },
                onFinish: () => {
                    saving = false;
                },
            },
        );
    }

    function reloadLatest(): void {
        const category = selected;
        status = '';
        reloading = true;
        router.get(
            '/setup/application-suggestions',
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: (page) => {
                    const updated = page.props.suggestion_lists as
                        Lists | undefined;
                    if (!updated) return;
                    drafts[category] =
                        createSuggestionDrafts(updated)[category];
                    suggestion_lists = updated;
                    status = 'Saved list reloaded; this draft was replaced.';
                },
                onFinish: () => {
                    reloading = false;
                },
            },
        );
    }

    async function stageFile(event: Event): Promise<void> {
        const input = event.currentTarget as HTMLInputElement;
        const file = input.files?.[0];
        if (!file) return;
        const category = selected;
        const targetDraft = drafts[category];
        uploading = true;
        targetDraft.error = '';
        try {
            if (file.size > 2 * 1024 * 1024)
                throw new Error('CSV must be 2 MB or smaller.');
            if (
                !file.name.toLowerCase().endsWith('.csv') &&
                file.type !== 'text/csv' &&
                file.type !== 'text/plain'
            ) {
                throw new Error(
                    'Choose a CSV text file; PDF and links are not supported.',
                );
            }
            const bytes = await file.arrayBuffer();
            const text = new TextDecoder('utf-8', { fatal: true }).decode(
                bytes,
            );
            const entries: SuggestionEntry[] = parseSuggestionCsv(text);
            if (
                parseSuggestionDraft(targetDraft.text).length + entries.length >
                5000
            )
                throw new Error('Combined draft would exceed 5,000 names.');
            targetDraft.text = appendSuggestionEntries(
                targetDraft.text,
                entries,
            );
            status = `${entries.length} entries staged in ${names[category]}; save to publish.`;
        } catch (error) {
            targetDraft.error =
                error instanceof Error
                    ? error.message
                    : 'Could not read this UTF-8 CSV.';
        } finally {
            input.value = '';
            uploading = false;
        }
    }

    function changeCategory(event: Event): void {
        selected = (event.currentTarget as HTMLSelectElement)
            .value as SuggestionCategory;
        status = '';
    }
</script>

<svelte:head><title>Application suggestions · Setup</title></svelte:head>

<StaffLayout {breadcrumbs}>
    <div
        class="mx-auto max-w-5xl min-w-0 space-y-6 p-4 sm:p-6"
        data-xiam-surface="page:Setup/ApplicationSuggestions"
        data-walkthrough-dirty={hasDirtyDraft || uploading ? 'true' : 'false'}
        data-walkthrough-blocker={busy ? 'true' : 'false'}
    >
        <PageHeaderBar description="Optional names applicants can choose while entering academic history.">
            {#snippet title()}
                <div class="flex items-center gap-2">
                    <h1 id="setup-application-suggestions-overview" data-tour="setup-application-suggestions-overview" data-tour-spotlight class="text-foreground text-2xl font-semibold tracking-tight sm:text-3xl">Application suggestions</h1>
                    <TourTriggerGlyph tourKey={guideDefinition.id} revision={guideDefinition.revision} label="Show Me: Application Suggestions Guide" location="beside the page heading" onclick={() => (guideOpen = true)} />
                </div>
            {/snippet}
        </PageHeaderBar>
        <XiamNpcDialog tourKey={guideDefinition.id} pageKey="page:Setup/ApplicationSuggestions" definition={guideDefinition} bind:open={guideOpen} />
        <section
            class="border-border bg-card space-y-4 rounded-lg border p-5 sm:p-6"
            aria-label="Application suggestion list editor"
        >
            <div class="max-w-sm space-y-2" data-tour="setup-application-suggestions-list-select" data-tour-spotlight>
                <label for="suggestion-category" class="text-sm font-medium"
                    >List</label
                >
                <select
                    id="suggestion-category"
                    disabled={busy}
                    class="border-input bg-background focus-visible:ring-ring min-h-11 w-full rounded-md border px-3 text-sm focus-visible:ring-2 focus-visible:outline-none"
                    value={selected}
                    onchange={changeCategory}
                >
                    {#each suggestionCategories as category (category)}
                        <option value={category}>{names[category]}{#if education_catalogs.enabled && category !== 'cultural_groups'} · historical{/if}</option>
                    {/each}
                </select>
            {#if legacyListRetired}
                <div class="border-border bg-muted/30 flex flex-col gap-2 rounded-lg border p-3 text-sm sm:flex-row sm:items-center sm:justify-between" role="status">
                    <p class="text-muted-foreground">
                        This is a saved historical list. Applicants now use the maintained education catalog; changes here are disabled.
                    </p>
                    <Link class="inline-flex min-h-[44px] shrink-0 items-center underline" href={catalogManagementHref}>Open {names[selected]} catalog</Link>
                </div>
            {/if}
            </div>
            <div class="space-y-2" data-tour="setup-application-suggestions-editor" data-tour-spotlight>
                <label for="suggestion-lines" class="text-sm font-medium">
                    {selected === 'schools' ? 'Names, optional aliases, and explicit school addresses' : 'Names and optional aliases'}
                </label>
                <p id="suggestion-format" class="text-muted-foreground text-sm">
                    {#if selected === 'schools'}
                        One per line: full name <span class="text-foreground">|</span> aliases separated by commas <span class="text-foreground">|</span> optional address. Leave the address blank unless explicitly supplied.
                    {:else}
                        One per line; add aliases after <span class="text-foreground">|</span>, separated by commas.
                    {/if}
                </p>
                <textarea
                    id="suggestion-lines"
                    aria-describedby="suggestion-format"
                    disabled={busy || legacyListRetired}
                    bind:value={draft.text}
                    rows="12"
                    spellcheck="false"
                    placeholder="Example School | ES, Example HS"
                    class="border-input bg-background focus-visible:ring-ring min-h-64 w-full resize-y rounded-md border px-3 py-3 text-sm leading-6 focus-visible:ring-2 focus-visible:outline-none disabled:opacity-60"
                ></textarea>
            </div>
            {#if draft.error}<p class="text-destructive text-sm" role="alert">
                    {draft.error}
                </p>{/if}
            {#if status}<p class="text-muted-foreground text-sm" role="status">
                    {status}
                </p>{/if}
            <div
                data-tour="setup-application-suggestions-actions"
                data-tour-spotlight
                class="border-border flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="text-muted-foreground text-sm">
                    {#if legacyListRetired}
                        Read-only historical list; applicant options are maintained in the education catalog.
                    {:else}
                        CSV appends to this draft; Save publishes it. UTF-8, 2 MB maximum.
                    {/if}
                </p>
                <div class="flex flex-wrap gap-2">
                    {#if draft.stale}<Button
                            type="button"
                            variant="outline"
                            class="min-h-[44px]"
                            disabled={busy}
                            onclick={reloadLatest}
                            ><RefreshCw class="size-4" />Reload saved list
                            (replaces this draft)</Button
                        >{/if}
                    {#if !legacyListRetired}
                        <label
                            class="border-input bg-background hover:bg-muted focus-within:ring-ring inline-flex min-h-[44px] cursor-pointer items-center gap-2 rounded-md border px-4 text-sm font-medium focus-within:ring-2 has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-60"
                        >
                            <Upload class="size-4" />{uploading
                                ? 'Reading CSV…'
                                : 'Upload CSV'}
                            <input
                                type="file"
                                accept=".csv,text/csv,text/plain"
                                disabled={busy}
                                onchange={stageFile}
                                class="sr-only"
                            />
                        </label>
                    {/if}
                    {#if !legacyListRetired}
                    <Button
                        type="button"
                        onclick={save}
                        disabled={busy || legacyListRetired}
                        ><Save class="size-4" />{saving
                            ? 'Saving…'
                            : 'Save'}</Button
                    >
                    {/if}
                </div>
            </div>
        </section>
    </div>
</StaffLayout>
