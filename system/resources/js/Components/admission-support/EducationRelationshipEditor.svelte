<script lang="ts">
    import { untrack } from 'svelte';
    import { X } from 'lucide-svelte';
    import { filterApplicantIntakeSuggestions } from '@/lib/applicant-intake-suggestions';
    import { Button } from '@/Components/ui/button';
    import { Input } from '@/Components/ui/input';
    import { Label } from '@/Components/ui/label';
    import { Textarea } from '@/Components/ui/textarea';
    import { Checkbox } from '@/Components/ui/checkbox';
    import * as Select from '@/Components/ui/select';

    type Pathway = 'new' | 'transferee';
    type Alignment = 'not' | 'less' | 'good' | 'highly' | null;
    type Group = 'highly' | 'good' | 'less' | 'not' | 'unknown';
    type Identity = {
        pathway: Pathway;
        source_namespace: string;
        source_key: string;
    };
    type Relationship = Identity & {
        category: Alignment;
        status: string;
        rationale: string;
        sources: string[];
        assumptions: string[];
        [key: string]: unknown;
    };
    type Source = Identity & {
        id?: number;
        entry_id?: number;
        version?: number;
        entry_version?: number;
        label: string;
        classification: string | null;
        active: boolean;
        acronym?: string | null;
        aliases?: string[];
        qualification_level?: string | null;
        discipline_code?: string | null;
        discipline_name?: string | null;
        assignment?: string | null;
    };
    type Picker = {
        query: string;
        selected: string[];
        note: string;
        open: boolean;
        visibleLimit: number;
        targetGroup: Group;
        disciplineCode: string;
        qualificationLevel: string;
        assignment: 'all' | 'assigned' | 'unassigned';
        cursor: number | null;
        nextCursor: number | null;
        loading: boolean;
        error: string;
    };
    type EditorState = {
        pathway: Pathway;
        pickers: Record<Pathway, Picker>;
        selectedSources: Record<Pathway, Record<string, Source>>;
        labelCache: Record<string, Source>;
        notesOpen: boolean;
        noteDrafts: Record<string, string>;
    };
    type SourcePage = {
        items: Source[];
        next_cursor: number | null;
        disciplines?: { code: string; name: string }[];
    };
    type FetchSources = (args: {
        pathway: Pathway;
        cursor: number | null;
        search: string;
        discipline_code: string;
        qualification_level: string;
        assignment: string;
    }) => Promise<SourcePage>;
    type Props = {
        proposals?: Relationship[];
        sources?: Source[];
        fetchSources?: FetchSources;
        disabled?: boolean;
        active?: boolean;
        initialState?: Partial<EditorState> | null;
        onChange?: (
            next: Relationship[],
            selections: {
                pathway: Pathway;
                source_entry_id: number;
                expected_entry_version: number;
                source_namespace: string;
                source_key: string;
            }[],
        ) => void;
        onstatechange?: (snapshot: {
            state: EditorState;
            dirty: boolean;
        }) => void;
    };

    let {
        proposals = [],
        sources = [],
        fetchSources,
        disabled = false,
        active = true,
        initialState = null,
        onChange = () => {},
        onstatechange = () => {},
    }: Props = $props();
    const seed = untrack(() => initialState ?? {});
    const emptyPicker = (): Picker => ({
        query: '',
        selected: [],
        note: '',
        open: false,
        visibleLimit: 8,
        targetGroup: 'unknown',
        disciplineCode: '',
        qualificationLevel: '',
        assignment: 'all',
        cursor: null,
        nextCursor: null,
        loading: false,
        error: '',
    });
    const initialPickers = seed.pickers ?? {
        new: emptyPicker(),
        transferee: emptyPicker(),
    };
    let pathway = $state<Pathway>(seed.pathway ?? 'new');
    let pickers = $state<Record<Pathway, Picker>>({
        new: { ...emptyPicker(), ...initialPickers.new },
        transferee: { ...emptyPicker(), ...initialPickers.transferee },
    });
    let selectedSources = $state<Record<Pathway, Record<string, Source>>>(
        seed.selectedSources ?? { new: {}, transferee: {} },
    );
    let labelCache = $state<Record<string, Source>>(seed.labelCache ?? {});
    let fetchedSources = $state<Record<Pathway, Source[]>>({
        new: [],
        transferee: [],
    });
    let sourceDisciplines = $state<
        Record<Pathway, { code: string; name: string }[]>
    >({ new: [], transferee: [] });
    let notesOpen = $state(seed.notesOpen ?? false);
    let noteDrafts = $state<Record<string, string>>(seed.noteDrafts ?? {});
    let errors = $state<Record<Pathway, string>>({ new: '', transferee: '' });
    let moveMenus = $state<Record<string, boolean>>({});
    let sourceRequestSequence = 0;
    const groups: { key: Group; label: string }[] = [
        { key: 'highly', label: 'Very strong' },
        { key: 'good', label: 'Strong' },
        { key: 'less', label: 'Moderate' },
        { key: 'not', label: 'Low' },
        { key: 'unknown', label: 'Unknown' },
    ];
    const keyOf = (item: Identity) =>
        JSON.stringify([item.pathway, item.source_namespace, item.source_key]);
    const matches = (a: Identity, b: Identity) =>
        a.pathway === b.pathway &&
        a.source_namespace === b.source_namespace &&
        a.source_key === b.source_key;
    const labels = $derived(
        new Map(
            [
                ...sources,
                ...Object.values(labelCache),
                ...fetchedSources.new,
                ...fetchedSources.transferee,
            ].map((source) => [keyOf(source), source]),
        ),
    );
    const activePicker = $derived(pickers[pathway]);
    const candidates = $derived(
        fetchSources
            ? fetchedSources[pathway]
            : sources.filter((source) => source.pathway === pathway),
    );
    const localMatchingSources = $derived.by(() => {
        const sourceSuggestions = candidates.map((source) => ({
            key: keyOf(source),
            label: source.label,
            aliases: [
                ...(source.aliases ?? []),
                source.acronym ?? '',
                source.source_namespace,
                source.source_key,
                source.classification ?? '',
            ].filter(Boolean),
        }));
        return filterApplicantIntakeSuggestions(
            sourceSuggestions,
            activePicker.query,
            candidates.length,
        )
            .map((item) => labels.get(item.key))
            .filter((item): item is Source => Boolean(item));
    });
    const visibleSources = $derived(
        fetchSources
            ? candidates
            : localMatchingSources.slice(0, activePicker.visibleLimit),
    );
    const moreLocalSourcesAvailable = $derived(
        !fetchSources && localMatchingSources.length > visibleSources.length,
    );
    const pathwayProposals = $derived(
        proposals.filter((proposal) => proposal.pathway === pathway),
    );
    const dirty = $derived(
        (['new', 'transferee'] as const).some((item) => {
            const picker = pickers[item];
            return (
                picker.query.trim() !== '' ||
                picker.selected.length > 0 ||
                picker.note.trim() !== '' ||
                Boolean(errors[item])
            );
        }) || Object.keys(noteDrafts).length > 0,
    );
    const snapshot = $derived({
        pathway,
        pickers: {
            new: { ...pickers.new, selected: [...pickers.new.selected] },
            transferee: {
                ...pickers.transferee,
                selected: [...pickers.transferee.selected],
            },
        },
        selectedSources: {
            new: { ...selectedSources.new },
            transferee: { ...selectedSources.transferee },
        },
        labelCache: { ...labelCache },
        notesOpen,
        noteDrafts: { ...noteDrafts },
    });
    $effect(() => {
        const value = { state: snapshot, dirty };
        untrack(() => onstatechange(value));
    });
    $effect(() => {
        if (!active)
            untrack(() => {
                for (const key of Object.keys(moveMenus)) {
                    if (moveMenus[key]) moveMenus[key] = false;
                }
            });
    });
    $effect(() => {
        const survivingKeys = new Set(proposals.map(keyOf));
        untrack(() => {
            for (const key of Object.keys(noteDrafts)) {
                if (!survivingKeys.has(key)) delete noteDrafts[key];
            }
        });
    });

    function setPicker<K extends keyof Picker>(
        field: K,
        value: Picker[K],
    ): void {
        if (disabled) return;
        pickers[pathway] = { ...pickers[pathway], [field]: value };
        errors[pathway] = '';
    }
    function labelFor(row: Relationship): string {
        const source = labels.get(keyOf(row));
        if (!source)
            return `${row.pathway === 'new' ? 'SHS' : 'Previous college'} · ${row.source_namespace}:${row.source_key} · source unavailable`;
        const repeated =
            sources.filter(
                (item) =>
                    item.pathway === row.pathway && item.label === source.label,
            ).length > 1;
        return `${source.label}${repeated ? ` · ${source.source_namespace}:${source.source_key}` : ''}${source.active ? '' : ' · inactive reference'}`;
    }
    function optionLabel(source: Source): string {
        const collision =
            candidates.filter((item) => item.label === source.label).length > 1;
        return `${source.label}${collision ? ` · ${source.source_namespace}:${source.source_key}` : ''}${source.active ? '' : ' · inactive reference'}`;
    }
    function alignmentFor(row: Relationship): string {
        return (
            groups.find((group) => group.key === (row.category ?? 'unknown'))
                ?.label ?? 'Unknown'
        );
    }
    function groupRows(group: Group): Relationship[] {
        return pathwayProposals.filter((row) =>
            group === 'unknown'
                ? row.category === null
                : row.category === group,
        );
    }
    function proposalFor(source: Source): Relationship | undefined {
        return proposals.find((row) => matches(row, source));
    }
    function toggleSelected(
        source: Source,
        checked: boolean | 'indeterminate',
    ): void {
        if (disabled) return;
        const selected = new Set(activePicker.selected);
        const identity = keyOf(source);
        if (checked === true) {
            selected.add(identity);
            selectedSources[pathway] = {
                ...selectedSources[pathway],
                [identity]: source,
            };
            labelCache = { ...labelCache, [identity]: source };
        } else {
            selected.delete(identity);
            const next = { ...selectedSources[pathway] };
            delete next[identity];
            selectedSources[pathway] = next;
        }
        setPicker('selected', [...selected]);
    }
    function togglePageSelection(): void {
        if (disabled) return;
        const selected = new Set(activePicker.selected);
        const allSelected =
            visibleSources.length > 0 &&
            visibleSources.every((source) => selected.has(keyOf(source)));
        for (const source of visibleSources) {
            const identity = keyOf(source);
            if (allSelected) {
                selected.delete(identity);
                const next = { ...selectedSources[pathway] };
                delete next[identity];
                selectedSources[pathway] = next;
            } else {
                selected.add(identity);
                selectedSources[pathway] = {
                    ...selectedSources[pathway],
                    [identity]: source,
                };
                labelCache = { ...labelCache, [identity]: source };
            }
        }
        setPicker('selected', [...selected]);
    }
    async function loadSources(cursor: number | null = null): Promise<void> {
        if (!fetchSources || disabled) return;
        const selectedPathway = pathway;
        const picker = pickers[selectedPathway];
        const request = ++sourceRequestSequence;
        pickers[selectedPathway] = {
            ...picker,
            loading: true,
            error: '',
            cursor,
        };
        if (cursor === null) fetchedSources[selectedPathway] = [];
        try {
            const page = await fetchSources({
                pathway: selectedPathway,
                cursor,
                search: picker.query.trim(),
                discipline_code: picker.disciplineCode,
                qualification_level: picker.qualificationLevel,
                assignment: picker.assignment,
            });
            if (
                request !== sourceRequestSequence ||
                selectedPathway !== pathway
            )
                return;
            fetchedSources[selectedPathway] =
                cursor === null
                    ? page.items
                    : [
                          ...fetchedSources[selectedPathway],
                          ...page.items.filter(
                              (item) =>
                                  !fetchedSources[selectedPathway].some(
                                      (loaded) => keyOf(loaded) === keyOf(item),
                                  ),
                          ),
                      ];
            labelCache = {
                ...labelCache,
                ...Object.fromEntries(
                    page.items.map((item) => [keyOf(item), item]),
                ),
            };
            sourceDisciplines[selectedPathway] =
                page.disciplines ?? sourceDisciplines[selectedPathway];
            pickers[selectedPathway] = {
                ...pickers[selectedPathway],
                nextCursor: page.next_cursor,
                loading: false,
            };
        } catch {
            if (
                request === sourceRequestSequence &&
                selectedPathway === pathway
            ) {
                pickers[selectedPathway] = {
                    ...pickers[selectedPathway],
                    loading: false,
                    error: 'The source page could not be loaded. Try again.',
                };
            }
        }
    }
    function changeFilter<
        K extends
            'query' | 'disciplineCode' | 'qualificationLevel' | 'assignment',
    >(field: K, value: Picker[K]): void {
        if (disabled) return;
        pickers[pathway] = {
            ...pickers[pathway],
            [field]: value,
            cursor: null,
            nextCursor: null,
        };
        void loadSources(null);
    }
    function resetPicker(path: Pathway): void {
        pickers[path] = emptyPicker();
        selectedSources[path] = {};
        fetchedSources[path] = [];
        errors[path] = '';
    }
    function openPicker(group: Group): void {
        if (!disabled) {
            pickers[pathway] = {
                ...pickers[pathway],
                open: true,
                targetGroup: group,
            };
            if (fetchSources) void loadSources(null);
        }
    }
    function applySelection(): void {
        if (disabled) return;
        const picker = activePicker;
        const selected = picker.selected.map(
            (identity) =>
                selectedSources[pathway][identity] ??
                candidates.find((source) => keyOf(source) === identity),
        );
        if (!selected.length) {
            errors[pathway] = 'Select one or more exact source identities.';
            return;
        }
        if (!fetchSources) {
            const withdrawn = selected.some((source) => {
                if (!source) return false;
                const current = sources.find((candidate) =>
                    matches(candidate, source),
                );
                return (
                    current === undefined ||
                    current.active !== source.active ||
                    current.label !== source.label ||
                    current.acronym !== source.acronym ||
                    current.classification !== source.classification ||
                    current.version !== source.version ||
                    current.entry_version !== source.entry_version
                );
            });
            if (withdrawn) {
                errors[pathway] =
                    'One or more selected references were removed or changed. No changes were applied.';
                return;
            }
        }
        const availableSources = selected.filter(
            (source): source is Source => source !== undefined,
        );
        if (availableSources.length !== selected.length) {
            errors[pathway] =
                'One or more selected references are no longer available. No changes were applied.';
            return;
        }
        const newSources = availableSources.filter(
            (source) => !proposals.some((row) => matches(row, source)),
        );
        const note = picker.note.trim();
        if (newSources.length && (!note || note.length > 8000)) {
            errors[pathway] =
                'Enter one staff note for new choices (1–8000 characters).';
            return;
        }
        if (
            availableSources.some(
                (source) =>
                    !Number.isSafeInteger(source.id ?? source.entry_id) ||
                    !Number.isSafeInteger(
                        source.version ?? source.entry_version,
                    ) ||
                    !source.source_namespace ||
                    !source.source_key,
            )
        ) {
            errors[pathway] =
                'Refresh the selected catalog references before adding them so their exact identity and version can be verified.';
            return;
        }
        const next = [...proposals];
        const pinnedSelections: {
            pathway: Pathway;
            source_entry_id: number;
            expected_entry_version: number;
            source_namespace: string;
            source_key: string;
        }[] = [];
        for (const source of availableSources) {
            const existingIndex = next.findIndex((row) => matches(row, source));
            const category =
                picker.targetGroup === 'unknown' ? null : picker.targetGroup;
            if (existingIndex >= 0) {
                if (next[existingIndex].category !== category) {
                    pinnedSelections.push({
                        pathway,
                        source_entry_id: Number(source.id ?? source.entry_id),
                        expected_entry_version: Number(
                            source.version ?? source.entry_version,
                        ),
                        source_namespace: source.source_namespace,
                        source_key: source.source_key,
                    });
                    next[existingIndex] = { ...next[existingIndex], category };
                }
                continue;
            }
            pinnedSelections.push({
                pathway,
                source_entry_id: Number(source.id ?? source.entry_id),
                expected_entry_version: Number(
                    source.version ?? source.entry_version,
                ),
                source_namespace: source.source_namespace,
                source_key: source.source_key,
            });
            next.push({
                pathway,
                source_namespace: source.source_namespace,
                source_key: source.source_key,
                category,
                status: 'unreviewed',
                rationale: note,
                sources: [],
                assumptions: [
                    'Staff-authored local draft; not academically reviewed.',
                ],
            });
        }
        onChange(next, pinnedSelections);
        resetPicker(pathway);
    }
    function moveRow(row: Relationship, target: Group): void {
        if (disabled) return;
        const source = labels.get(keyOf(row));
        const sourceEntryId = Number(source?.id ?? source?.entry_id);
        const expectedEntryVersion = Number(
            source?.version ?? source?.entry_version,
        );
        if (
            !source ||
            !Number.isSafeInteger(sourceEntryId) ||
            sourceEntryId < 1 ||
            !Number.isSafeInteger(expectedEntryVersion) ||
            expectedEntryVersion < 1
        ) {
            errors[row.pathway] =
                'This source cannot be moved without its exact current catalog identity. Refresh the source list before trying again.';
            return;
        }
        const category = target === 'unknown' ? null : target;
        onChange(
            proposals.map((item) =>
                matches(item, row) ? { ...item, category } : item,
            ),
            [
                {
                    pathway: row.pathway,
                    source_entry_id: sourceEntryId,
                    expected_entry_version: expectedEntryVersion,
                    source_namespace: source.source_namespace,
                    source_key: source.source_key,
                },
            ],
        );
    }
    function removeRow(row: Relationship): void {
        if (disabled) return;
        delete noteDrafts[keyOf(row)];
        onChange(
            proposals.filter((item) => !matches(item, row)),
            [],
        );
    }
    function updateRationale(row: Relationship, value: string): void {
        if (disabled) return;
        const key = keyOf(row);
        if (!value.trim() || value.length > 8000) {
            noteDrafts[key] = value;
            return;
        }
        delete noteDrafts[key];
        onChange(
            proposals.map((item) =>
                matches(item, row) ? { ...item, rationale: value } : item,
            ),
            [],
        );
    }
    function cancelAll(): void {
        if (!disabled) resetPicker(pathway);
    }
    function moveCount(): number {
        return activePicker.selected.filter((identity) => {
            const source = selectedSources[pathway][identity];
            const row =
                source &&
                proposals.find((proposal) => matches(proposal, source));
            return (
                row !== undefined &&
                row.category !==
                    (activePicker.targetGroup === 'unknown'
                        ? null
                        : activePicker.targetGroup)
            );
        }).length;
    }
    function actionLabel(): string {
        const moving = moveCount();
        const adding = activePicker.selected.filter(
            (identity) => !proposals.some((row) => keyOf(row) === identity),
        ).length;
        if (moving && adding) return `Add ${adding} · Move ${moving}`;
        if (moving) return `Move selected (${moving})`;
        return `Add selected (${adding})`;
    }
    function loadMoreLocalReferences(): void {
        if (disabled || fetchSources || !moreLocalSourcesAvailable) return;
        setPicker(
            'visibleLimit',
            Math.min(
                activePicker.visibleLimit + 8,
                localMatchingSources.length,
            ),
        );
    }
    function changePathway(next: Pathway): void {
        if (pathway === next) return;
        sourceRequestSequence += 1;
        pickers[pathway] = { ...pickers[pathway], loading: false };
        pathway = next;
        if (fetchSources && pickers[next].open) void loadSources(null);
    }
    function isGroup(value: string): value is Group {
        return groups.some((group) => group.key === value);
    }
    function isAssignment(value: string): value is Picker['assignment'] {
        return (
            value === 'all' || value === 'assigned' || value === 'unassigned'
        );
    }
</script>

<section class="space-y-4" aria-label="Education fit relationships">
    <div class="flex flex-wrap gap-2" aria-label="Education pathway">
        <Button
            variant={pathway === 'new' ? 'default' : 'outline'}
            size="cta"
            aria-pressed={pathway === 'new'}
            onclick={() => changePathway('new')}>SHS strands / tracks</Button
        ><Button
            variant={pathway === 'transferee' ? 'default' : 'outline'}
            size="cta"
            aria-pressed={pathway === 'transferee'}
            onclick={() => changePathway('transferee')}
            >Previous college courses</Button
        >
    </div>
    <div
        class="space-y-5"
        role="region"
        aria-label={pathway === 'new'
            ? 'SHS strands and tracks'
            : 'Previous college courses'}
    >
        {#each groups as group (group.key)}
            {@const rows = groupRows(group.key)}
            <section
                class="border-border space-y-2 border-b pb-4 last:border-0"
                aria-label={`${group.label} alignment`}
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold">
                        {group.label}
                        <span class="text-muted-foreground font-normal"
                            >({rows.length})</span
                        >
                    </h3>
                    <Button
                        variant="outline"
                        size="cta"
                        {disabled}
                        onclick={() => openPicker(group.key)}
                        >Add to {group.label}</Button
                    >
                </div>
                {#if rows.length > 0}<ul class="divide-border divide-y">
                        {#each rows as row (keyOf(row))}
                            {@const key = keyOf(row)}
                            <li class="flex flex-wrap items-center gap-2 py-3">
                                <div
                                    class="w-full min-w-0 text-sm font-medium break-words sm:w-auto sm:flex-1"
                                >
                                    {labelFor(row)}
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <Select.Root
                                        type="single"
                                        value={row.category ?? 'unknown'}
                                        {disabled}
                                        bind:open={
                                            () => moveMenus[key] ?? false,
                                            (open: boolean) => {
                                                moveMenus[key] = open;
                                            }
                                        }
                                        onValueChange={(
                                            value: string | undefined,
                                        ) => {
                                            if (
                                                value !== undefined &&
                                                isGroup(value)
                                            )
                                                moveRow(row, value);
                                        }}
                                        ><Select.Trigger
                                            aria-label={`Move ${labelFor(row)}`}
                                            class="min-h-touch w-auto"
                                            ><span>Move</span></Select.Trigger
                                        ><Select.Content
                                            >{#each groups as destination (destination.key)}
                                                <Select.Item
                                                    value={destination.key}
                                                    >{destination.label}</Select.Item
                                                >
                                            {/each}
                                        </Select.Content></Select.Root
                                    ><Button
                                        variant="outline"
                                        size="cta"
                                        {disabled}
                                        aria-label={`Remove ${labelFor(row)} from this course`}
                                        onclick={() => removeRow(row)}
                                        ><X class="size-4" /></Button
                                    >
                                </div>
                            </li>
                        {/each}
                    </ul>{/if}
                {#if activePicker.open && activePicker.targetGroup === group.key}<div
                        class="bg-muted/30 space-y-3 rounded-md p-3"
                    >
                        <h4 class="text-sm font-semibold">
                            Add {pathway === 'new'
                                ? 'strands / tracks'
                                : 'courses'} · {group.label} alignment
                        </h4>
                        <Label for={`education-source-search-${pathway}`}
                            >Search existing references</Label
                        >
                        <Input
                            id={`education-source-search-${pathway}`}
                            value={activePicker.query}
                            {disabled}
                            placeholder="Search title, alias, acronym or source code"
                            oninput={(
                                event: Event & {
                                    currentTarget: HTMLInputElement;
                                },
                            ) =>
                                changeFilter(
                                    'query',
                                    event.currentTarget.value,
                                )}
                        />
                        {#if pathway === 'transferee'}
                            <div class="grid gap-2 sm:grid-cols-2">
                                <label class="space-y-1 text-sm"
                                    >Discipline
                                    <select
                                        aria-label="Discipline"
                                        class="border-input bg-background block min-h-touch w-full rounded-md border px-3"
                                        value={activePicker.disciplineCode}
                                        {disabled}
                                        onchange={(
                                            event: Event & {
                                                currentTarget: HTMLSelectElement;
                                            },
                                        ) =>
                                            changeFilter(
                                                'disciplineCode',
                                                event.currentTarget.value,
                                            )}
                                    >
                                        <option value="">All disciplines</option
                                        >
                                        {#each sourceDisciplines.transferee as discipline (discipline.code)}<option
                                                value={discipline.code}
                                                >{discipline.name} · {discipline.code}</option
                                            >{/each}
                                    </select>
                                </label>
                                <label class="space-y-1 text-sm"
                                    >Qualification
                                    <select
                                        aria-label="Qualification"
                                        class="border-input bg-background block min-h-touch w-full rounded-md border px-3"
                                        value={activePicker.qualificationLevel}
                                        {disabled}
                                        onchange={(
                                            event: Event & {
                                                currentTarget: HTMLSelectElement;
                                            },
                                        ) =>
                                            changeFilter(
                                                'qualificationLevel',
                                                event.currentTarget.value,
                                            )}
                                    >
                                        <option value=""
                                            >All qualifications</option
                                        ><option value="bachelor"
                                            >Bachelor's</option
                                        >
                                    </select>
                                </label>
                            </div>
                        {/if}
                        <label class="space-y-1 text-sm"
                            >Assignment
                            <select
                                aria-label="Assignment"
                                class="border-input bg-background block min-h-touch w-full rounded-md border px-3"
                                value={activePicker.assignment}
                                {disabled}
                                onchange={(
                                    event: Event & {
                                        currentTarget: HTMLSelectElement;
                                    },
                                ) => {
                                    const value = event.currentTarget.value;
                                    if (isAssignment(value))
                                        changeFilter('assignment', value);
                                }}
                            >
                                <option value="all">All assignments</option
                                ><option value="assigned">Assigned</option
                                ><option value="unassigned">Unassigned</option>
                            </select>
                        </label>
                        {#if fetchSources}<div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <Button
                                    variant="outline"
                                    size="cta"
                                    {disabled}
                                    onclick={togglePageSelection}
                                    >{visibleSources.length > 0 &&
                                    visibleSources.every((source) =>
                                        activePicker.selected.includes(
                                            keyOf(source),
                                        ),
                                    )
                                        ? 'Clear selection on this page'
                                        : 'Select this page'}</Button
                                ><span class="text-sm" aria-live="polite"
                                    >{activePicker.selected.length} selected</span
                                >
                            </div>{/if}
                        {#if activePicker.error}<p
                                role="alert"
                                class="text-destructive text-sm"
                            >
                                {activePicker.error}
                            </p>{/if}
                        {#if activePicker.loading}<p
                                role="status"
                                class="text-muted-foreground text-sm"
                            >
                                Loading matching courses…
                            </p>{/if}
                        <div
                            class="max-h-64 space-y-1 overflow-y-auto"
                            aria-label="Matching source identities"
                        >
                            {#each visibleSources as source (keyOf(source))}{@const assigned =
                                    proposalFor(source)}<label
                                    class="hover:bg-muted flex min-h-touch cursor-pointer items-center gap-3 rounded px-2 py-1"
                                    ><Checkbox
                                        checked={activePicker.selected.includes(
                                            keyOf(source),
                                        )}
                                        {disabled}
                                        onCheckedChange={(
                                            checked: boolean | 'indeterminate',
                                        ) => toggleSelected(source, checked)}
                                    /><span
                                        class="min-w-0 flex-1 text-sm break-words"
                                        >{optionLabel(
                                            source,
                                        )}{source.discipline_name
                                            ? ` · ${source.discipline_name}`
                                            : ''}{assigned
                                            ? ` · currently ${alignmentFor(assigned)}`
                                            : ''}</span
                                    ></label
                                >{:else}<p
                                    class="text-muted-foreground py-2 text-sm"
                                >
                                    No matching existing references.
                                </p>{/each}
                        </div>
                        {#if fetchSources && activePicker.nextCursor !== null}<Button
                                variant="ghost"
                                size="cta"
                                {disabled}
                                onclick={() =>
                                    void loadSources(activePicker.nextCursor)}
                                >Load more courses</Button
                            >{/if}
                        {#if !fetchSources && moreLocalSourcesAvailable}<Button
                                variant="ghost"
                                size="cta"
                                {disabled}
                                onclick={loadMoreLocalReferences}
                                >Load more references</Button
                            >{/if}
                        <Label for={`education-batch-note-${pathway}`}
                            >Note for selected choices <span
                                class="text-muted-foreground"
                                >(required for new choices)</span
                            ></Label
                        >
                        <Textarea
                            id={`education-batch-note-${pathway}`}
                            maxlength="8000"
                            {disabled}
                            value={activePicker.note}
                            oninput={(
                                event: Event & {
                                    currentTarget: HTMLTextAreaElement;
                                },
                            ) => setPicker('note', event.currentTarget.value)}
                        />{#if errors[pathway]}<p
                                role="alert"
                                class="text-destructive text-sm"
                            >
                                {errors[pathway]}
                            </p>{/if}
                        <div class="flex flex-wrap gap-2">
                            <Button
                                size="cta"
                                disabled={disabled ||
                                    activePicker.selected.length === 0}
                                onclick={applySelection}>{actionLabel()}</Button
                            ><Button
                                variant="outline"
                                size="cta"
                                {disabled}
                                onclick={cancelAll}
                                >Cancel pending changes</Button
                            >
                        </div>
                    </div>{/if}
            </section>
        {/each}
        <div class="space-y-2">
            <Button
                variant="ghost"
                size="cta"
                aria-expanded={notesOpen}
                onclick={() => (notesOpen = !notesOpen)}>Notes & sources</Button
            >{#if notesOpen}<div
                    class="border-border space-y-4 border-l-2 pl-3"
                >
                    {#each pathwayProposals as row (keyOf(row))}{@const key =
                            keyOf(row)}
                        <section
                            class="space-y-2 text-sm"
                            aria-label={`${labelFor(row)} notes and sources`}
                        >
                            <h3 class="font-medium">{labelFor(row)}</h3>
                            <p class="text-muted-foreground break-all">
                                {row.source_namespace}:{row.source_key} · Sources:
                                {row.sources.length
                                    ? row.sources.join(', ')
                                    : 'None recorded'} · Assumptions: {row.assumptions.join(
                                    '; ',
                                ) || 'None recorded'}
                            </p>
                            <Label
                                for={`relationship-note-${encodeURIComponent(key)}`}
                                >Staff rationale</Label
                            ><Textarea
                                id={`relationship-note-${encodeURIComponent(key)}`}
                                maxlength="8000"
                                {disabled}
                                value={noteDrafts[key] ?? row.rationale}
                                oninput={(
                                    event: Event & {
                                        currentTarget: HTMLTextAreaElement;
                                    },
                                ) =>
                                    updateRationale(
                                        row,
                                        event.currentTarget.value,
                                    )}
                            />{#if noteDrafts[key] !== undefined}<p
                                    role="alert"
                                    class="text-destructive text-sm"
                                >
                                    Rationale must contain 1–8000 characters;
                                    course Save is blocked until corrected.
                                </p>{/if}
                        </section>{/each}
                </div>{/if}
        </div>
    </div>
</section>
