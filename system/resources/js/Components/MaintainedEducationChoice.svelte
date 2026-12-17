<script lang="ts">
    import { Input } from '@/Components/ui/input';
    import { Label } from '@/Components/ui/label';
    import { filterApplicantIntakeSuggestions } from '@/lib/applicant-intake-suggestions';
    import { onDestroy } from 'svelte';

    type Category = 'strands' | 'previous_courses';
    type Entry = {
        id: number;
        version: number;
        key?: string;
        label: string;
        aliases: string[];
        acronym: string | null;
        demo_label?: string | null;
        classification: string | null;
        source?: string | null;
        source_key?: string | null;
        qualification_level?: string | null;
        discipline_code?: string | null;
        discipline_name?: string | null;
    };
    type IdentitySnapshot = {
        id: number;
        version: number;
        label: string;
        acronym?: string | null;
        demo_label?: string | null;
        source?: string | null;
        source_key?: string | null;
        source_url?: string | null;
        source_as_of?: string | null;
        source_version?: string | null;
        qualification_level?: string | null;
        discipline_code?: string | null;
        discipline_name?: string | null;
    };
    type OptionsResponse = {
        items: Entry[];
        next_cursor: number | null;
        selected: Entry | null;
        disciplines: { code: string; name: string }[];
    };

    let {
        id,
        label,
        category = 'strands',
        optionsUrl = '',
        snapshot = null,
        items = [],
        initialSelected = null,
        initialNextCursor = null,
        initialDisciplines = [],
        value = $bindable(''),
        entryId = $bindable(null),
        entryVersion = $bindable(null),
        choice = $bindable(null),
        required = false,
        requiredSelection = undefined,
        allowOther = false,
        useAcronym = true,
        showRecordedValue = false,
        disabled = false,
        error = null,
    }: {
        id: string;
        label: string;
        category?: Category;
        optionsUrl?: string;
        snapshot?: IdentitySnapshot | null;
        items?: Entry[];
        initialSelected?: Entry | null;
        initialNextCursor?: number | null;
        initialDisciplines?: { code: string; name: string }[];
        value?: string;
        entryId?: number | null;
        entryVersion?: number | null;
        choice?: 'listed' | 'other' | null;
        required?: boolean;
        requiredSelection?: boolean;
        allowOther?: boolean;
        useAcronym?: boolean;
        showRecordedValue?: boolean;
        disabled?: boolean;
        error?: string | null;
    } = $props();

    const selectedValue = $derived(
        choice === 'listed' && entryId !== null
            ? String(entryId)
            : choice === 'other'
              ? 'other'
              : '',
    );
    const selectionRequired = $derived(requiredSelection ?? required);
    let loadedItems = $state<Entry[]>(items);
    let selectedOption = $state<Entry | null>(initialSelected);
    let search = $state('');
    let disciplineCode = $state('');
    let disciplines =
        $state<{ code: string; name: string }[]>(initialDisciplines);
    let nextCursor = $state<number | null>(initialNextCursor);
    let lookupLoading = $state(false);
    let lookupError = $state('');
    let requestSequence = 0;
    let activeRequest: AbortController | null = null;
    let searchTimer: ReturnType<typeof setTimeout> | null = null;

    $effect(() => {
        loadedItems = items;
        selectedOption = initialSelected;
        nextCursor = initialNextCursor;
        disciplines = initialDisciplines;
    });

    onDestroy(() => {
        if (searchTimer !== null) clearTimeout(searchTimer);
        activeRequest?.abort();
    });

    const entriesById = $derived(
        new Map(loadedItems.map((item) => [item.id, item])),
    );
    const matchingItems = $derived.by(() => {
        if (category === 'previous_courses' && optionsUrl) return loadedItems;
        if (!search.trim()) return loadedItems;
        const suggestions = loadedItems.map((item) => ({
            key: String(item.id),
            label: item.label,
            aliases: item.acronym
                ? [...item.aliases, item.acronym]
                : item.aliases,
        }));
        return filterApplicantIntakeSuggestions(
            suggestions,
            search,
            suggestions.length,
        )
            .map((suggestion) => entriesById.get(Number(suggestion.key)))
            .filter((item): item is Entry => item !== undefined);
    });
    const retainedSelection = $derived(
        entryId === null
            ? undefined
            : (entriesById.get(entryId) ??
                  (selectedOption?.id === entryId
                      ? selectedOption
                      : undefined)),
    );
    const staleSelection = $derived(
        choice === 'listed' &&
            retainedSelection !== undefined &&
            retainedSelection.version !== entryVersion,
    );
    const savedIdentityChanged = $derived(
        choice === 'listed' &&
            snapshot !== null &&
            (entryId === null ||
                Number(snapshot.id) !== entryId ||
                retainedSelection === undefined ||
                Number(snapshot.version) !== retainedSelection.version ||
                snapshot.acronym !== retainedSelection.acronym ||
                (snapshot.demo_label ?? null) !==
                    (retainedSelection.demo_label ?? null) ||
                snapshot.source !== retainedSelection.source ||
                snapshot.source_key !== retainedSelection.source_key ||
                snapshot.qualification_level !==
                    retainedSelection.qualification_level ||
                snapshot.discipline_code !==
                    retainedSelection.discipline_code ||
                snapshot.discipline_name !== retainedSelection.discipline_name),
    );
    const showUnpinnedRecordedText = $derived(
        showRecordedValue &&
            choice === 'listed' &&
            value !== '' &&
            snapshot === null,
    );

    async function loadOptions(cursor: number | null = null): Promise<void> {
        if (!optionsUrl || category !== 'previous_courses') return;

        const sequence = ++requestSequence;
        activeRequest?.abort();
        const controller = new AbortController();
        activeRequest = controller;
        const query = new URLSearchParams({
            category,
            limit: '25',
        });
        const normalizedSearch = search.trim();
        if (normalizedSearch) query.set('search', normalizedSearch);
        if (disciplineCode) query.set('discipline_code', disciplineCode);
        if (cursor !== null) query.set('cursor', String(cursor));
        if (entryId !== null) query.set('selected_id', String(entryId));
        const separator = optionsUrl.includes('?') ? '&' : '?';
        lookupLoading = true;
        lookupError = '';

        try {
            const response = await fetch(
                `${optionsUrl}${separator}${query.toString()}`,
                {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                },
            );
            if (!response.ok)
                throw new Error(
                    'The maintained course choices could not be loaded.',
                );

            const result = (await response.json()) as OptionsResponse;
            if (sequence !== requestSequence) return;
            loadedItems = result.items;
            selectedOption = result.selected;
            nextCursor = result.next_cursor;
            disciplines = result.disciplines;
        } catch (cause) {
            if (sequence === requestSequence && !controller.signal.aborted) {
                lookupError =
                    cause instanceof Error
                        ? cause.message
                        : 'The maintained course choices could not be loaded.';
            }
        } finally {
            if (sequence === requestSequence) lookupLoading = false;
        }
    }

    function changeSearch(event: Event): void {
        search = (event.currentTarget as HTMLInputElement).value;
        if (category !== 'previous_courses' || !optionsUrl) return;
        if (searchTimer !== null) clearTimeout(searchTimer);
        searchTimer = setTimeout(() => void loadOptions(), 180);
    }

    function changeDiscipline(event: Event): void {
        disciplineCode = (event.currentTarget as HTMLSelectElement).value;
        void loadOptions();
    }

    function useCurrentRevision(): void {
        if (!retainedSelection) return;
        entryVersion = retainedSelection.version;
        value =
            useAcronym && retainedSelection.acronym
                ? retainedSelection.acronym
                : retainedSelection.label;
    }

    function baseOptionLabel(item: Entry): string {
        const classification = item.classification
            ? item.classification === 'legacy'
                ? 'Legacy'
                : item.classification === 'current'
                  ? 'Current'
                  : item.classification
            : null;
        const qualification = item.qualification_level
            ? `${item.qualification_level[0].toUpperCase()}${item.qualification_level.slice(1)}`
            : null;
        return [
            item.label,
            item.demo_label ? `${item.demo_label} (demo)` : null,
            !item.demo_label && item.acronym ? `(${item.acronym})` : null,
            classification,
            item.discipline_name,
            item.source
                ? `Source: ${item.source}${category === 'previous_courses' && item.source_key ? ` / ${item.source_key}` : ''}`
                : null,
            qualification,
        ]
            .filter((part): part is string => part !== null)
            .join(' · ');
    }

    const optionLabels = $derived.by(() => {
        const bases = matchingItems.map(baseOptionLabel);
        const counts = new Map<string, number>();
        const labels = new Map<number, string>();

        for (const base of bases) {
            counts.set(base, (counts.get(base) ?? 0) + 1);
        }
        for (const [index, item] of matchingItems.entries()) {
            const base = bases[index];
            labels.set(
                item.id,
                counts.get(base)! > 1 ? `${base} · ID ${item.id}` : base,
            );
        }

        return labels;
    });

    function changeSelection(event: Event): void {
        const selected = (event.currentTarget as HTMLSelectElement).value;
        if (selected === 'other' && allowOther) {
            const retainExistingText = choice === null;
            entryId = null;
            entryVersion = null;
            choice = 'other';
            if (!retainExistingText) value = '';

            return;
        }
        const entry =
            matchingItems.find((item) => String(item.id) === selected) ??
            retainedSelection;
        if (!entry || String(entry.id) !== selected) {
            entryId = null;
            entryVersion = null;
            choice = null;
            value = '';

            return;
        }
        entryId = entry.id;
        entryVersion = entry.version;
        choice = 'listed';
        value = useAcronym && entry.acronym ? entry.acronym : entry.label;
    }

    function changeOtherText(event: Event): void {
        value = (event.currentTarget as HTMLInputElement).value;
        entryId = null;
        entryVersion = null;
        choice = 'other';
    }
</script>

<div class="space-y-2">
    <Label for={id}
        >{label}{#if required}<span class="text-destructive" aria-hidden="true">
                *</span
            >{/if}</Label
    >
    {#if savedIdentityChanged && snapshot}
        <p class="text-muted-foreground text-xs">
            Saved identity: {snapshot.label}{#if snapshot.demo_label}
                <span class="ml-1 rounded bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-900" aria-label="Demo identity">demo</span>
            {:else if snapshot.acronym}
                ({snapshot.acronym}){/if}
            {#if snapshot.version}
                · version {snapshot.version}{/if}
            {#if snapshot.source}
                · source {snapshot.source}{/if}
            {#if snapshot.source_key}
                / {snapshot.source_key}{/if}
            {#if snapshot.qualification_level}
                · {snapshot.qualification_level}{/if}
            {#if snapshot.discipline_name}
                · {snapshot.discipline_name}{/if}
        </p>
    {/if}
    {#if showUnpinnedRecordedText}
        <p class="text-muted-foreground text-xs">
            Recorded text: {value}. This saved choice has no source snapshot;
            select a current option to update it.
        </p>
    {/if}
    {#if choice === null && value}
        <p class="text-muted-foreground text-xs">
            Existing text: {value}. Select a current listed choice or, for a
            previous course, choose Other to keep this exact text.
        </p>
    {/if}
    <Input
        type="search"
        value={search}
        oninput={changeSearch}
        aria-label={`Search ${label}`}
        placeholder="Search name, acronym or alias"
        class="min-h-[44px]"
        {disabled}
    />
    {#if category === 'previous_courses' && disciplines.length > 0}
        <div class="space-y-2">
            <Label for={`${id}-discipline`}>Discipline</Label>
            <select
                id={`${id}-discipline`}
                value={disciplineCode}
                onchange={changeDiscipline}
                disabled={disabled || lookupLoading}
                class="border-input bg-background flex min-h-[44px] w-full rounded-md border px-3 text-sm"
            >
                <option value="">All disciplines</option>
                {#each disciplines as discipline (discipline.code)}
                    <option value={discipline.code}>{discipline.name}</option>
                {/each}
            </select>
        </div>
    {/if}
    <select
        {id}
        value={selectedValue}
        required={selectionRequired}
        disabled={disabled || lookupLoading}
        aria-invalid={Boolean(error)}
        aria-describedby={error ? `${id}-error` : undefined}
        class="border-input bg-background flex min-h-[44px] w-full min-w-0 rounded-md border px-3 text-sm"
        onchange={changeSelection}
    >
        <option value="">Select {label.toLowerCase()}</option>
        {#if selectedValue && selectedValue !== 'other' && !retainedSelection}
            <option value={selectedValue}
                >Previously selected option unavailable · {value}</option
            >
        {/if}
        {#each matchingItems as item (item.id)}
            <option value={String(item.id)}
                >{optionLabels.get(item.id) ?? baseOptionLabel(item)}</option
            >
        {/each}
        {#if retainedSelection && !matchingItems.some((item) => item.id === retainedSelection.id)}
            <option value={String(retainedSelection.id)}
                >Current selection · {optionLabels.get(retainedSelection.id) ??
                    baseOptionLabel(retainedSelection)}</option
            >
        {/if}
        {#if allowOther}<option value="other">Other / not listed</option>{/if}
    </select>
    {#if lookupLoading}<p class="text-muted-foreground text-sm" role="status">
            Loading maintained choices…
        </p>{/if}
    {#if lookupError}<p class="text-destructive text-sm" role="alert">
            {lookupError}
        </p>{/if}
    {#if category === 'previous_courses' && nextCursor !== null}
        <button
            type="button"
            class="border-input min-h-[44px] rounded-md border px-3 text-sm"
            disabled={disabled || lookupLoading}
            onclick={() => void loadOptions(nextCursor)}
            >Load more courses</button
        >
    {/if}
    {#if staleSelection}
        <p class="text-sm" role="alert">
            This choice changed since you selected it. Review the current entry
            before using it.
        </p>
        <button
            type="button"
            class="border-input min-h-[44px] rounded-md border px-3 text-sm"
            onclick={useCurrentRevision}>Use current revision</button
        >
    {/if}
    {#if search && matchingItems.length === 0 && !lookupLoading}<p
            class="text-muted-foreground text-sm"
            role="status"
        >
            No matching choices.
        </p>{/if}
    {#if choice === 'other' && allowOther}
        <Input
            id={`${id}-other`}
            {value}
            required={required || choice === 'other' || selectionRequired}
            class="min-h-[44px]"
            placeholder="Enter the actual course name"
            aria-label={`Other ${label.toLowerCase()}`}
            oninput={changeOtherText}
        />
    {/if}
    {#if error}<p
            id={`${id}-error`}
            class="text-destructive text-sm"
            role="alert"
        >
            {error}
        </p>{/if}
</div>
