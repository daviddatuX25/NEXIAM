<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import type { FormDataConvertible } from '@inertiajs/core';
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import { Button } from '@/Components/ui/button';
    import { Input } from '@/Components/ui/input';
    import {
        parseEducationCatalogImport,
        type EducationCatalogCategory,
        type EducationCatalogImportFormat,
    } from '@/lib/education-catalog-import';

    type CatalogSource = {
        namespace: string;
        key: string;
        category: string | null;
        version: string | number | null;
        as_of: string | null;
    };
    type CatalogEntry = {
        id: number;
        category: EducationCatalogCategory;
        name: string;
        aliases: string[];
        demo_label?: string | null;
        classification: string | null;
        address: string | null;
        qualification_level: string | null;
        discipline_code: string | null;
        discipline_name: string | null;
        classification_provenance: Record<string, unknown> | null;
        is_active: boolean;
        active?: boolean;
        version: number;
        source: CatalogSource | null;
    };
    type CatalogFilters = {
        search: string;
        discipline_code: string;
        qualification_level: string;
        selectable: string;
        sort: string;
    };
    type CatalogPagination = {
        current_page: number;
        last_page: number;
        total: number;
    };
    let {
        category,
        entries = [],
        pagination = { current_page: 1, last_page: 1, total: 0 },
        filters = {
            search: '',
            discipline_code: '',
            qualification_level: '',
            selectable: 'all',
            sort: 'name',
        },
    } = $props<{
        category: EducationCatalogCategory;
        entries: CatalogEntry[];
        pagination?: CatalogPagination;
        filters?: CatalogFilters;
    }>();
    const base = $derived(`/setup/education-catalogs/${category}`);
    const title = $derived(
        category === 'schools'
            ? 'Schools'
            : category === 'strands'
              ? 'Strands'
              : 'Previous courses',
    );
    let search = $state(filters.search ?? '');
    let disciplineCode = $state(filters.discipline_code ?? '');
    let qualificationLevel = $state(filters.qualification_level ?? '');
    let selectable = $state(filters.selectable ?? 'all');
    let sort = $state(filters.sort ?? 'name');
    let selectedIds = $state<number[]>([]);
    let selectedRecordById = $state<Record<number, CatalogEntry>>({});
    let pageCount = $derived(Math.max(1, pagination.last_page));
    let currentPage = $derived(pagination.current_page);
    let visibleEntries = $derived(entries);
    let confirmLifecycle = $state(false);
    let lifecycleTrigger: HTMLButtonElement | undefined = $state();
    let previousCategory: EducationCatalogCategory | null = null;
    let lifecycleDialog: HTMLDialogElement | undefined = $state();
    let importRowError = $state('');
    let fileReadSequence = 0;
    let fileInput: HTMLInputElement | undefined = $state();
    let lifecycleActive = $state(true);
    let lifecycleMessage = $state('');
    let lifecycleUnresolved = $state(false);
    let lifecycleKey = $state('');
    let lifecycleSubmission = $state<{
        url: string;
        data: {
            selected_ids: number[];
            expected_versions: Record<string, number>;
            active: boolean;
            idempotency_key: string;
        };
    } | null>(null);
    let preview = $state<ReturnType<typeof parseEducationCatalogImport> | null>(
        null,
    );
    let importSelected = $state<number[]>([]);
    let importMessage = $state('');
    let importKey = $state('');
    let importKeyPayload = $state('');
    let importKeySelection = $state('');
    let busy = $state(false);
    $effect(() => {
        if (lifecycleDialog && confirmLifecycle && !lifecycleDialog.open) {
            lifecycleDialog.showModal();
        }
        if (confirmLifecycle) {
            queueMicrotask(() =>
                lifecycleDialog
                    ?.querySelector<HTMLElement>('button:not([disabled])')
                    ?.focus(),
            );
        }
    });
    $effect(() => {
        if (previousCategory === null) {
            previousCategory = category;
            return;
        }
        if (category === previousCategory) return;
        previousCategory = category;
        selectedIds = [];
        selectedRecordById = {};
        importSelected = [];
        lifecycleKey = '';
        lifecycleMessage = '';
        if (confirmLifecycle) closeLifecycle();
        if (importKey && preview) {
            importMessage =
                preview.category === category
                    ? ''
                    : 'An earlier import remains unresolved. Switch back to its catalog category and restore the original selection before retrying.';
        } else {
            preview = null;
            importMessage = '';
            importRowError = '';
            if (fileInput) fileInput.value = '';
        }
    });
    const duplicateLabels = $derived.by(() => {
        const counts = new Map<string, number>();
        for (const entry of entries) {
            const label = entry.name.trim().toLocaleLowerCase();
            counts.set(label, (counts.get(label) ?? 0) + 1);
        }
        return new Set(
            [...counts]
                .filter(([, count]) => count > 1)
                .map(([label]) => label),
        );
    });
    function sourceIdentity(entry: CatalogEntry): string {
        const source = entry.source;
        if (!source)
            return `ID ${entry.id} · Source unrecorded${entry.address ? ` · ${entry.address}` : ''}`;
        return [
            `ID ${entry.id}`,
            entry.address,
            source.namespace,
            source.key,
            source.category ? `category ${source.category}` : null,
            source.version ? `version ${source.version}` : null,
            source.as_of ? `as of ${source.as_of}` : null,
        ]
            .filter(
                (value): value is string =>
                    typeof value === 'string' && value !== '',
            )
            .join(' · ');
    }
    function showSource(entry: CatalogEntry): boolean {
        return (
            duplicateLabels.has(entry.name.trim().toLocaleLowerCase()) ||
            entry.source === null
        );
    }
    function selectionLabel(entry: CatalogEntry): string {
        return `Select ${entry.name}${duplicateLabels.has(entry.name.trim().toLocaleLowerCase()) ? ` · ${sourceIdentity(entry)}` : ''}`;
    }

    const loadedById = $derived(
        new Map<number, CatalogEntry>(
            entries.map((entry: CatalogEntry): [number, CatalogEntry] => [
                Number(entry.id),
                entry,
            ]),
        ),
    );
    const duplicateSelectedIds = $derived.by(() => {
        const counts = new Map<number, number>();
        for (const row of classifiedRowsBase()) {
            if (
                importSelected.includes(row.rowNumber) &&
                row.value?.id !== null &&
                row.value?.id !== undefined
            ) {
                const id = Number(row.value.id);
                counts.set(id, (counts.get(id) ?? 0) + 1);
            }
        }
        return new Set(
            [...counts].filter(([, count]) => count > 1).map(([id]) => id),
        );
    });
    function classifiedRowsBase() {
        return (preview?.rows ?? []).map((row) => {
            if (!row.value || row.errors.length)
                return {
                    ...row,
                    disposition: 'error' as const,
                    detail: row.errors.join('; ') || 'Invalid row.',
                };
            if (row.value.id === null)
                return {
                    ...row,
                    disposition: 'add' as const,
                    detail: 'New entry; will be created inactive.',
                };
            const existing = loadedById.get(Number(row.value.id));
            if (!existing)
                return {
                    ...row,
                    disposition: 'update' as const,
                    detail: 'The requested entry and version will be resolved by the server; it is not on this page.',
                };
            if (Number(existing.version) !== row.value.expected_version)
                return {
                    ...row,
                    disposition: 'conflict' as const,
                    detail: `Version conflict: catalog is at version ${existing.version}.`,
                };
            const same =
                existing.name === row.value.name &&
                JSON.stringify(existing.aliases ?? []) ===
                    JSON.stringify(row.value.aliases) &&
                (category !== 'schools' ||
                    (existing.address ?? null) === row.value.address) &&
                (category !== 'strands' ||
                    ((existing.acronym ?? null) === row.value.acronym &&
                        (existing.classification ?? null) ===
                            (row.value.legacy === null
                                ? (existing.classification ?? null)
                                : row.value.legacy
                                  ? 'legacy'
                                  : 'current'))) &&
                (category !== 'previous_courses' ||
                    ((existing.acronym ?? null) === row.value.acronym &&
                        (existing.qualification_level ?? null) ===
                            row.value.qualification_level &&
                        (existing.discipline_code ?? null) ===
                            row.value.discipline_code &&
                        (existing.discipline_name ?? null) ===
                            row.value.discipline_name));
            return {
                ...row,
                disposition: same
                    ? ('unchanged' as const)
                    : ('update' as const),
                detail: same
                    ? 'No content changes.'
                    : 'Existing entry will be updated; its status is preserved.',
            };
        });
    }
    const classifiedRows = $derived(
        classifiedRowsBase().map((row) =>
            row.value?.id !== null &&
            row.value?.id !== undefined &&
            duplicateSelectedIds.has(Number(row.value.id))
                ? {
                      ...row,
                      detail: `${row.detail} Duplicate selected ID; select only one row for this ID.`,
                  }
                : row,
        ),
    );
    const selectedImportRows = $derived(
        classifiedRows.filter((row) => importSelected.includes(row.rowNumber)),
    );
    const importSelectionBlocked = $derived(
        selectedImportRows.some(
            (row) =>
                row.disposition === 'error' ||
                row.disposition === 'conflict' ||
                (row.value?.id !== null &&
                    row.value?.id !== undefined &&
                    duplicateSelectedIds.has(Number(row.value.id))),
        ),
    );
    const importSelectionIdentity = $derived(
        JSON.stringify(selectedImportRows.map((row) => row.rowNumber)),
    );
    const importRetryReady = $derived(
        Boolean(importKey) &&
            preview?.category === category &&
            importKeySelection === importSelectionIdentity,
    );

    let searchTimer: ReturnType<typeof setTimeout> | undefined;
    const selectedEntries = $derived(
        selectedIds
            .map((id) => selectedRecordById[id])
            .filter((entry): entry is CatalogEntry => entry !== undefined),
    );
    const hiddenSelectedCount = $derived.by(() => {
        const visibleIds = new Set<number>(
            visibleEntries.map((entry: CatalogEntry) => Number(entry.id)),
        );
        return selectedEntries.filter(
            (entry) => !visibleIds.has(Number(entry.id)),
        ).length;
    });
    function queryState(pageNumber: number) {
        return {
            search: search.trim(),
            discipline_code: disciplineCode,
            qualification_level: qualificationLevel,
            selectable,
            sort,
            page: pageNumber,
        };
    }
    function goToPage(pageNumber: number): void {
        router.get(base, queryState(pageNumber), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }
    function updateFilters(): void {
        goToPage(1);
    }
    function updateSearch(): void {
        if (searchTimer) clearTimeout(searchTimer);
        searchTimer = setTimeout(updateFilters, 250);
    }
    $effect(() => {
        search = filters.search ?? '';
        disciplineCode = filters.discipline_code ?? '';
        qualificationLevel = filters.qualification_level ?? '';
        selectable = filters.selectable ?? 'all';
        sort = filters.sort ?? 'name';
    });

    function clearSelection() {
        if (busy || lifecycleUnresolved) return;
        selectedIds = [];
        selectedRecordById = {};
        lifecycleKey = '';
        lifecycleMessage = '';
    }

    function key() {
        return crypto.randomUUID();
    }
    function toggleSelection(id: number) {
        if (lifecycleUnresolved) return;
        if (selectedIds.includes(id)) {
            selectedIds = selectedIds.filter((value) => value !== id);
            const records = { ...selectedRecordById };
            delete records[id];
            selectedRecordById = records;
        } else {
            selectedIds = [...selectedIds, id];
            const entry = entries.find(
                (candidate: CatalogEntry) => Number(candidate.id) === id,
            );
            if (entry)
                selectedRecordById = { ...selectedRecordById, [id]: entry };
        }
        lifecycleKey = '';
    }
    function closeLifecycle() {
        confirmLifecycle = false;
        queueMicrotask(() => lifecycleTrigger?.focus());
    }
    function handleLifecycleKeydown(event: KeyboardEvent) {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeLifecycle();
            return;
        }
        if (event.key !== 'Tab') return;
        const dialog = event.currentTarget as HTMLElement;
        const focusable = [
            ...dialog.querySelectorAll<HTMLElement>(
                'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
            ),
        ];
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last?.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first?.focus();
        }
    }
    function confirmBulk(active: boolean, event: MouseEvent) {
        if (busy || (lifecycleUnresolved && lifecycleActive !== active)) return;
        lifecycleTrigger = event.currentTarget as HTMLButtonElement;
        if (lifecycleActive !== active) lifecycleKey = '';
        lifecycleActive = active;
        if (!selectedEntries.length) return;
        confirmLifecycle = true;
    }
    function applyLifecycle() {
        if (busy || (!lifecycleSubmission && !selectedEntries.length)) return;
        busy = true;
        lifecycleMessage = '';
        if (!lifecycleKey) lifecycleKey = key();
        lifecycleSubmission ??= {
            url: `${base}/lifecycle`,
            data: {
                selected_ids: selectedEntries.map((entry) => Number(entry.id)),
                expected_versions: Object.fromEntries(
                    selectedEntries.map((entry) => [
                        entry.id,
                        Number(entry.version),
                    ]),
                ),
                active: lifecycleActive,
                idempotency_key: lifecycleKey,
            },
        };
        router.post(lifecycleSubmission.url, lifecycleSubmission.data, {
            onSuccess: () => {
                lifecycleSubmission = null;
                lifecycleKey = '';
                lifecycleUnresolved = false;
                lifecycleMessage = '';
                closeLifecycle();
            },
            onFinish: () => {
                busy = false;
            },
            onError: () => {
                lifecycleSubmission = null;
                lifecycleUnresolved = false;
                lifecycleMessage =
                    'Lifecycle change was rejected. Review errors and retry the same selection, or cancel and refresh.';
            },
            onHttpException: () => {
                lifecycleUnresolved = true;
                lifecycleMessage =
                    'The server response did not confirm whether this lifecycle change committed. Retry the same selection and action to reuse its request identity.';
                return false;
            },
            onNetworkError: () => {
                lifecycleUnresolved = true;
                lifecycleMessage =
                    'The connection did not confirm whether this lifecycle change committed. Retry the same selection and action to reuse its request identity.';
                return false;
            },
            onCancel: () => {
                lifecycleUnresolved = true;
                lifecycleMessage =
                    'The lifecycle request was interrupted before its outcome was confirmed. Retry the same selection and action to reuse its request identity.';
            },
        });
    }
    async function loadFile(event: Event) {
        if (importKey) {
            if (fileInput) fileInput.value = '';
            importMessage =
                'A previous import outcome is unresolved. Retry its original selected rows before choosing another file.';
            return;
        }
        const file = (event.currentTarget as HTMLInputElement).files?.[0];
        const sequence = ++fileReadSequence;
        const inputFormat = file?.name.toLowerCase().endsWith('.csv')
            ? 'csv'
            : 'json';
        preview = null;
        importSelected = [];
        importMessage = '';
        importRowError = '';
        if (!file) return;
        if (file.size > 1_048_576) {
            importMessage = 'File exceeds the 1 MiB preview limit.';
            return;
        }
        if (
            !file.name.toLowerCase().endsWith('.json') &&
            !file.name.toLowerCase().endsWith('.csv')
        ) {
            importMessage = 'Choose a JSON or CSV file.';
            return;
        }
        try {
            const text = await file.text();
            if (sequence !== fileReadSequence) return;
            preview = parseEducationCatalogImport(text, category, inputFormat);
            importSelected = preview.rows
                .filter((row) => row.value && !row.errors.length)
                .map((row) => row.rowNumber);
        } catch {
            if (sequence === fileReadSequence)
                importMessage = 'The selected file could not be read.';
        }
    }
    function applyImport() {
        if (
            busy ||
            !preview ||
            preview.errors.length ||
            !importSelected.length ||
            (!importKey && importSelectionBlocked)
        )
            return;
        const rows = selectedImportRows;
        const payload: { rows: Record<string, FormDataConvertible>[] } =
            importKey
                ? JSON.parse(importKeyPayload)
                : {
                      rows: rows.map(({ value }) => {
                          const row: Record<string, FormDataConvertible> = {
                              id: value!.id === null ? null : Number(value!.id),
                              expected_version:
                                  value!.id === null
                                      ? 0
                                      : value!.expected_version,
                              name: value!.name,
                              aliases: value!.aliases,
                          };
                          if (category === 'strands') {
                              row.acronym = value!.acronym;
                              row.classification =
                                  value!.legacy === null
                                      ? (loadedById.get(Number(value!.id))
                                            ?.classification ?? null)
                                      : value!.legacy
                                        ? 'legacy'
                                        : 'current';
                          }
                          if (category === 'schools')
                              row.address = value!.address;
                          if (category === 'previous_courses') {
                              for (const field of [
                                  'acronym',
                                  'qualification_level',
                                  'discipline_code',
                                  'discipline_name',
                              ] as const) {
                                  if (
                                      Object.prototype.hasOwnProperty.call(
                                          value,
                                          field,
                                      )
                                  )
                                      row[field] = value![field];
                              }
                          }
                          return row;
                      }),
                  };
        const payloadSignature = JSON.stringify(payload);
        if (importKey && !importRetryReady) {
            importMessage =
                'A previous import outcome is unresolved. Restore the original selected rows and retry before submitting a different selection.';
            return;
        }
        if (!importKey) {
            importKey = key();
            importKeyPayload = payloadSignature;
            importKeySelection = importSelectionIdentity;
        }
        busy = true;
        importMessage = 'Applying selected catalog rows…';
        importRowError = '';
        router.post(
            `${base}/import`,
            {
                ...payload,
                idempotency_key: importKey,
            },
            {
                onSuccess: () => {
                    importMessage =
                        'Import applied. File status requests were not applied; use explicit lifecycle actions above.';
                    preview = null;
                    importSelected = [];
                    importKey = '';
                    importKeyPayload = '';
                    importKeySelection = '';
                    if (fileInput) fileInput.value = '';
                },
                onError: (errors) => {
                    const rowError = Object.values(errors).find(
                        (value) => typeof value === 'string',
                    );
                    const identityConflict = Object.keys(errors).some(
                        (field) =>
                            field === 'idempotency_key' ||
                            field.startsWith('idempotency_key.'),
                    );
                    importRowError = rowError ? String(rowError) : '';
                    if (identityConflict) {
                        importMessage =
                            'This request key is already tied to another import. Restore the exact original selected rows and retry before changing the request.';
                    } else {
                        importKey = '';
                        importKeyPayload = '';
                        importKeySelection = '';
                        importMessage =
                            'Import was rejected without applying rows. Correct the row errors or refresh stale versions, then submit the corrected selection.';
                    }
                },
                onHttpException: () => {
                    importMessage =
                        'The server response did not confirm whether this import committed. Restore the exact original selection and retry to reuse its request identity before changing the payload.';
                    return false;
                },
                onNetworkError: () => {
                    importMessage =
                        'The connection did not confirm whether this import committed. Restore the exact original selection and retry to reuse its request identity before changing the payload.';
                    return false;
                },
                onCancel: () => {
                    importMessage =
                        'The import request was interrupted before its outcome was confirmed. Restore the exact original selection and retry to reuse its request identity.';
                },
                onFinish: () => {
                    busy = false;
                },
            },
        );
    }
    function toggleImportSelection(rowNumber: number) {
        importSelected = importSelected.includes(rowNumber)
            ? importSelected.filter((value) => value !== rowNumber)
            : [...importSelected, rowNumber];
    }
    function downloadTemplate(format: EducationCatalogImportFormat) {
        const fields =
            category === 'schools'
                ? [
                      'id',
                      'expected_version',
                      'name',
                      'aliases',
                      'address',
                      'active',
                  ]
                : category === 'strands'
                  ? [
                        'id',
                        'expected_version',
                        'name',
                        'acronym',
                        'aliases',
                        'legacy',
                        'active',
                    ]
                  : [
                        'id',
                        'expected_version',
                        'name',
                        'acronym',
                        'aliases',
                        'qualification_level',
                        'discipline_code',
                        'discipline_name',
                        'active',
                    ];
        const row: Record<string, unknown> = {
            id: null,
            expected_version: null,
            name: 'Example entry',
            aliases: [],
            active: false,
            ...(category === 'schools' ? { address: null } : {}),
            ...(category === 'strands' ? { acronym: null, legacy: null } : {}),
            ...(category === 'previous_courses'
                ? {
                      acronym: null,
                      qualification_level: null,
                      discipline_code: null,
                      discipline_name: null,
                  }
                : {}),
        };
        const content =
            format === 'json'
                ? JSON.stringify({ version: 1, category, rows: [row] }, null, 2)
                : `${fields.join(',')}\n${fields
                      .map((field) => {
                          const value = row[field];
                          const encoded = Array.isArray(value)
                              ? value.join('|')
                              : typeof value === 'object' && value !== null
                                ? JSON.stringify(value)
                                : (value ?? '');
                          return `"${encoded.toString().replaceAll('"', '""')}"`;
                      })
                      .join(',')}\n`;
        const url = URL.createObjectURL(
            new Blob([content], {
                type: format === 'json' ? 'application/json' : 'text/csv',
            }),
        );
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = `${category}-template.${format}`;
        anchor.click();
        URL.revokeObjectURL(url);
    }
</script>

<StaffLayout breadcrumbs={[{ label: 'Setup' }, { label: title }]}>
    <div
        data-xiam-surface="page:Setup/EducationCatalog/Index"
        data-walkthrough-blocker={preview || importKey || busy || confirmLifecycle ? 'true' : 'false'}
        class="mx-auto max-w-7xl min-w-0 space-y-6 p-4 sm:p-6"
    >
        <PageHeaderBar
            {title}
            tourKey={`page:Setup/EducationCatalog/${category}/Index`}
            description="Manage institution education catalog entries."
            context={{
                category,
                entryCount: pagination.total,
                enabled: true,
                previewing: Boolean(preview),
                importBusy: Boolean(importKey || busy),
                modalOpen: confirmLifecycle,
            }}
        >
            {#snippet actions()}
                <div data-tour="setup-education-catalog-actions" data-tour-spotlight>
                    <Link href={`${base}/create`}
                        ><Button class="min-h-[44px]">Create entry</Button></Link
                    >
                </div>
            {/snippet}
        </PageHeaderBar>
        <p data-tour="setup-education-catalog-overview" data-tour-spotlight class="text-muted-foreground text-sm">
            {pagination.total === 0
                ? 'No catalog entries are currently available.'
                : `${pagination.total} catalog entries are currently available.`}
        </p>
        <section class="border-border bg-card space-y-4 rounded-xl border p-4" data-tour="setup-education-catalog-filters" data-tour-spotlight>
            <div class="flex flex-wrap items-end gap-3">
                <label class="min-w-48 flex-1 space-y-1"
                    >Search<Input
                        bind:value={search}
                        oninput={updateSearch}
                        class="min-h-[44px]"
                        placeholder="Name, alias, acronym or source code"
                    /></label
                >
                {#if category === 'previous_courses'}
                    <label class="space-y-1"
                        >Discipline code<Input
                            bind:value={disciplineCode}
                            oninput={updateFilters}
                            class="min-h-[44px] w-36"
                            placeholder="All"
                        /></label
                    >
                    <label class="space-y-1"
                        >Qualification<select
                            bind:value={qualificationLevel}
                            onchange={updateFilters}
                            class="border-input bg-background block min-h-[44px] rounded-md border px-3"
                            ><option value="">All levels</option><option
                                value="bachelor">Bachelor's</option
                            ><option value="associate">Associate</option><option
                                value="diploma">Diploma</option
                            ><option value="postgraduate">Postgraduate</option
                            ><option value="other">Other</option></select
                        ></label
                    >
                    <label class="space-y-1"
                        >Sort<select
                            bind:value={sort}
                            onchange={updateFilters}
                            class="border-input bg-background block min-h-[44px] rounded-md border px-3"
                            ><option value="name">Course name</option><option
                                value="discipline">Discipline</option
                            ></select
                        ></label
                    >
                {/if}
                <label class="space-y-1"
                    >Selectable<select
                        bind:value={selectable}
                        onchange={updateFilters}
                        class="border-input bg-background block min-h-[44px] rounded-md border px-3"
                        ><option value="all">All entries</option><option
                            value="yes">Yes</option
                        ><option value="no">No</option></select
                    ></label
                >
                <Button
                    class="min-h-[44px]"
                    variant="outline"
                    onclick={(event: MouseEvent) => confirmBulk(true, event)}
                    disabled={busy ||
                        !selectedEntries.length ||
                        (lifecycleUnresolved && !lifecycleActive)}
                    >Activate selected ({selectedEntries.length})</Button
                >
                <Button
                    class="min-h-[44px]"
                    variant="outline"
                    onclick={(event: MouseEvent) => confirmBulk(false, event)}
                    disabled={busy ||
                        !selectedEntries.length ||
                        (lifecycleUnresolved && lifecycleActive)}
                    >Deactivate selected</Button
                >
                <Button
                    class="min-h-[44px]"
                    variant="ghost"
                    onclick={clearSelection}
                    disabled={!selectedEntries.length ||
                        busy ||
                        lifecycleUnresolved}>Clear selection</Button
                >
            </div>
            {#if selectedEntries.length}
                <p role="status" class="text-muted-foreground text-sm">
                    {selectedEntries.length} selected{#if hiddenSelectedCount}
                        · {hiddenSelectedCount} hidden by filters or pagination{/if}
                </p>
            {/if}
            {#if lifecycleMessage && !confirmLifecycle}<p role="alert">
                    {lifecycleMessage}
                </p>{/if}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead
                        ><tr class="text-muted-foreground border-b"
                            ><th class="p-3">Select</th><th class="p-3">Name</th
                            ><th class="p-3">Details</th><th class="p-3"
                                >Status</th
                            ><th class="p-3">Actions</th></tr
                        ></thead
                    >
                    <tbody>
                        {#each visibleEntries as entry (entry.id)}
                            {@const active = Boolean(
                                entry.active ?? entry.is_active,
                            )}
                            <tr class="border-b last:border-0">
                                <td class="p-3">
                                    <label
                                        class="focus-within:ring-ring flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center rounded-md focus-within:ring-2"
                                    >
                                        <input
                                            type="checkbox"
                                            class="accent-primary size-5"
                                            aria-label={selectionLabel(entry)}
                                            checked={selectedIds.includes(
                                                Number(entry.id),
                                            )}
                                            disabled={busy ||
                                                lifecycleUnresolved}
                                            onchange={() =>
                                                toggleSelection(
                                                    Number(entry.id),
                                                )}
                                        />
                                    </label>
                                </td>
                                <td class="p-3 font-medium"
                                    >{entry.name}{#if showSource(entry)}<span
                                            class="text-muted-foreground block text-xs font-normal"
                                            >{sourceIdentity(entry)}</span
                                        >{/if}</td
                                >
                                <td class="p-3"
                                    >{#if entry.demo_label}<span class="font-medium">{entry.demo_label}</span><span class="ml-2 rounded bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-900" aria-label="Demo identity">demo</span>{:else if entry.acronym}<span
                                            >{entry.acronym} ·
                                        </span>{/if}{(entry.aliases ?? []).join(
                                        ', ',
                                    ) || '—'}{#if category === 'strands'}<span
                                            class="bg-muted ml-2 rounded px-2 py-1 text-xs"
                                            >{entry.classification === 'legacy'
                                                ? 'Legacy'
                                                : entry.classification ===
                                                    'current'
                                                  ? 'Current'
                                                  : 'Unspecified classification'}</span
                                        >{/if}{#if category === 'previous_courses'}<span
                                            class="text-muted-foreground block text-xs"
                                            >{entry.qualification_level
                                                ? entry.qualification_level.replaceAll(
                                                      '_',
                                                      ' ',
                                                  )
                                                : 'Qualification unknown'}{#if entry.discipline_name}
                                                · {entry.discipline_name}{#if entry.discipline_code}
                                                    ({entry.discipline_code}){/if}{:else}
                                                · Unclassified{/if}</span
                                        >{/if}</td
                                >
                                <td class="p-3"
                                    ><span
                                        class="rounded-full px-2 py-1 text-xs {active
                                            ? 'bg-emerald-100 text-emerald-900'
                                            : 'bg-muted text-muted-foreground'}"
                                        >{active ? 'Active' : 'Inactive'}</span
                                    ></td
                                >
                                <td class="p-3"
                                    ><Link
                                        class="inline-flex min-h-[44px] items-center underline"
                                        href={`${base}/${entry.id}/edit`}
                                        >Edit</Link
                                    ></td
                                >
                            </tr>
                        {:else}
                            <tr
                                ><td
                                    colspan="5"
                                    class="text-muted-foreground p-8 text-center"
                                    >No entries match your filters.</td
                                ></tr
                            >
                        {/each}
                    </tbody>
                </table>
            </div>
            <div class="grid gap-3 md:hidden">
                {#each visibleEntries as entry (entry.id)}
                    {@const active = Boolean(entry.active ?? entry.is_active)}
                    <article
                        class="border-border flex min-w-0 gap-3 rounded-lg border p-3"
                    >
                        <label
                            class="focus-within:ring-ring flex min-h-[44px] min-w-[44px] shrink-0 cursor-pointer items-center justify-center rounded-md focus-within:ring-2"
                        >
                            <input
                                type="checkbox"
                                class="accent-primary size-5"
                                aria-label={selectionLabel(entry)}
                                checked={selectedIds.includes(Number(entry.id))}
                                disabled={busy || lifecycleUnresolved}
                                onchange={() =>
                                    toggleSelection(Number(entry.id))}
                            />
                        </label>
                        <div class="min-w-0 flex-1 space-y-2">
                            <div
                                class="flex flex-wrap items-start justify-between gap-2"
                            >
                                <h3 class="min-w-0 font-medium break-words">
                                    {entry.name}
                                </h3>
                                {#if showSource(entry)}<p
                                        class="text-muted-foreground basis-full text-xs break-words"
                                    >
                                        {sourceIdentity(entry)}
                                    </p>{/if}
                                <span
                                    class="rounded-full px-2 py-1 text-xs {active
                                        ? 'bg-emerald-100 text-emerald-900'
                                        : 'bg-muted text-muted-foreground'}"
                                    >{active ? 'Active' : 'Inactive'}</span
                                >
                            </div>
                            <p
                                class="text-muted-foreground text-sm break-words"
                            >
                                {#if entry.demo_label}<span class="font-medium">{entry.demo_label}</span><span class="ml-2 rounded bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-900" aria-label="Demo identity">demo</span>{:else if entry.acronym}<span
                                        >{entry.acronym} ·
                                    </span>{/if}{(entry.aliases ?? []).join(
                                    ', ',
                                ) || '—'}
                            </p>
                            {#if category === 'strands'}<p
                                    class="text-muted-foreground text-xs"
                                >
                                    {entry.classification === 'legacy'
                                        ? 'Legacy'
                                        : entry.classification === 'current'
                                          ? 'Current'
                                          : 'Unspecified classification'}
                                </p>{/if}
                            {#if category === 'previous_courses'}<p
                                    class="text-muted-foreground text-xs break-words"
                                >
                                    {entry.qualification_level
                                        ? entry.qualification_level.replaceAll(
                                              '_',
                                              ' ',
                                          )
                                        : 'Qualification unknown'} · {entry.discipline_name ??
                                        'Unclassified'}{#if entry.discipline_code}
                                        ({entry.discipline_code}){/if}
                                </p>{/if}
                            <Link
                                class="inline-flex min-h-[44px] items-center underline"
                                href={`${base}/${entry.id}/edit`}>Edit</Link
                            >
                        </div>
                    </article>
                {:else}
                    <p
                        class="text-muted-foreground rounded-lg border border-dashed p-6 text-center text-sm"
                    >
                        No entries match your filters.
                    </p>
                {/each}
            </div>
            <p class="text-muted-foreground text-sm" aria-live="polite">
                {#if pageCount > 1}Page {currentPage} of {pageCount} ·
                {/if}{pagination.total} entries
            </p>
            {#if pageCount > 1}<nav
                    aria-label="Catalog pages"
                    class="flex flex-wrap items-center justify-between gap-3"
                >
                    <div class="flex gap-2">
                        <Button
                            class="min-h-[44px]"
                            variant="outline"
                            disabled={currentPage <= 1 || busy}
                            onclick={() => goToPage(currentPage - 1)}
                            >Previous page</Button
                        >
                        <Button
                            class="min-h-[44px]"
                            variant="outline"
                            disabled={currentPage >= pageCount || busy}
                            onclick={() => goToPage(currentPage + 1)}
                            >Next page</Button
                        >
                    </div>
                </nav>{/if}
        </section>
        <section class="border-border bg-card space-y-4 rounded-xl border p-4">
            <div>
                <h2 class="text-lg font-semibold">Import catalog entries</h2>
                <p class="text-muted-foreground text-sm">
                    Preview is limited to 1 MiB and 1,000 rows. Invalid rows
                    cannot be selected. Requested status changes in the file are
                    never applied here. For strands, an unspecified
                    classification preserves the existing value on updates and
                    remains unspecified on new entries.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button
                    class="min-h-[44px]"
                    variant="outline"
                    onclick={() => downloadTemplate('json')}
                    >Download JSON template</Button
                ><Button
                    class="min-h-[44px]"
                    variant="outline"
                    onclick={() => downloadTemplate('csv')}
                    >Download CSV template</Button
                >
            </div>
            <label class="block space-y-1"
                >Choose JSON or CSV file<input
                    bind:this={fileInput}
                    class="border-input bg-background block min-h-[44px] w-full rounded-md border p-2"
                    type="file"
                    accept=".json,.csv,application/json,text/csv"
                    onchange={loadFile}
                /></label
            >
            {#if importMessage}<p role="status">{importMessage}</p>{/if}
            {#if preview}
                {#each preview.errors as error}<p
                        class="text-destructive"
                        role="alert"
                    >
                        {error}
                    </p>{/each}
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead
                            ><tr
                                ><th class="p-2">Apply</th><th class="p-2"
                                    >Row</th
                                ><th class="p-2">Entry and content changes</th
                                ><th class="p-2">Requested status</th><th
                                    class="p-2">Validation</th
                                ></tr
                            ></thead
                        >
                        <tbody>
                            {#each classifiedRows as row (row.rowNumber)}
                                {@const existing =
                                    row.value?.id === null ||
                                    row.value?.id === undefined
                                        ? null
                                        : loadedById.get(Number(row.value.id))}
                                {@const effectiveClassification =
                                    row.value?.legacy === null
                                        ? (existing?.classification ?? null)
                                        : row.value?.legacy
                                          ? 'legacy'
                                          : 'current'}
                                <tr class="border-t align-top">
                                    <td class="p-2">
                                        <label
                                            class="focus-within:ring-ring flex min-h-[44px] min-w-[44px] cursor-pointer items-center justify-center rounded-md focus-within:ring-2"
                                        >
                                            <input
                                                type="checkbox"
                                                class="accent-primary size-5"
                                                aria-label={`Select import row ${row.rowNumber}`}
                                                disabled={row.disposition ===
                                                    'error'}
                                                checked={importSelected.includes(
                                                    row.rowNumber,
                                                )}
                                                onchange={() =>
                                                    toggleImportSelection(
                                                        row.rowNumber,
                                                    )}
                                            />
                                        </label>
                                    </td>
                                    <td class="p-2">{row.rowNumber}</td>
                                    <td class="p-2">
                                        <strong>{row.value?.name ?? '—'}</strong
                                        >{#if existing}<span
                                                class="text-muted-foreground block text-xs"
                                                >Before: {existing.name}</span
                                            >{/if}{#if row.value?.id !== null && row.value?.id !== undefined}<span
                                                class="text-muted-foreground ml-1 text-xs"
                                                >ID {row.value.id}</span
                                            >{/if}
                                        {#if category === 'schools' && row.value}<div
                                            >
                                                Address: {row.value.address ??
                                                    '—'}{#if existing}<span
                                                        class="text-muted-foreground block text-xs"
                                                        >Before: {existing.address ??
                                                            '—'}</span
                                                    >{/if}
                                            </div>{/if}
                                        {#if category === 'strands' && row.value}<div
                                            >
                                                Acronym: {row.value.acronym ??
                                                    '—'}{#if existing}<span
                                                        class="text-muted-foreground block text-xs"
                                                        >Before: {existing.acronym ??
                                                            '—'}</span
                                                    >{/if}
                                            </div>
                                            <div>
                                                Classification after Apply: {effectiveClassification ===
                                                'legacy'
                                                    ? 'Legacy'
                                                    : effectiveClassification ===
                                                        'current'
                                                      ? 'Current'
                                                      : 'Unspecified'}{#if existing}<span
                                                        class="text-muted-foreground block text-xs"
                                                        >Before: {existing.classification ===
                                                        'legacy'
                                                            ? 'Legacy'
                                                            : existing.classification ===
                                                                'current'
                                                              ? 'Current'
                                                              : 'Unspecified'}</span
                                                    >{/if}
                                            </div>{/if}
                                        {#if category === 'previous_courses' && row.value}<div
                                            >
                                                Acronym: {row.value.acronym ===
                                                undefined
                                                    ? row.value.id === null
                                                        ? '—'
                                                        : 'Retain existing'
                                                    : (row.value.acronym ??
                                                      '—')}{#if existing}<span
                                                        class="text-muted-foreground block text-xs"
                                                        >Before: {existing.acronym ??
                                                            '—'}</span
                                                    >{/if}
                                            </div>
                                            <div>
                                                Qualification: {row.value
                                                    .qualification_level ===
                                                undefined
                                                    ? row.value.id === null
                                                        ? 'Unknown'
                                                        : 'Retain existing'
                                                    : (row.value
                                                          .qualification_level ??
                                                      'Unknown')} · Discipline: {row
                                                    .value.discipline_name ===
                                                undefined
                                                    ? row.value.id === null
                                                        ? 'Unclassified'
                                                        : 'Retain existing'
                                                    : (row.value
                                                          .discipline_name ??
                                                      'Unclassified')}{#if row.value.discipline_code}
                                                    ({row.value
                                                        .discipline_code}){/if}
                                            </div>
                                            <p
                                                class="text-muted-foreground text-xs"
                                            >
                                                Verified source facts are
                                                retained. Classification edits
                                                are attributable local
                                                corrections.
                                            </p>{/if}
                                        <div>
                                            Aliases: {(
                                                row.value?.aliases ?? []
                                            ).join('; ') ||
                                                '—'}{#if existing}<span
                                                    class="text-muted-foreground block text-xs"
                                                    >Before: {(
                                                        existing.aliases ?? []
                                                    ).join('; ') || '—'}</span
                                                >{/if}
                                        </div>
                                    </td>
                                    <td class="p-2"
                                        >{row.requestedActive === null
                                            ? '—'
                                            : `Requested ${row.requestedActive ? 'active' : 'inactive'} (not applied)`}</td
                                    >
                                    <td class="p-2"
                                        ><strong>{row.disposition}</strong> — {row.detail}</td
                                    >
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>
                <div class="grid gap-3 md:hidden">
                    {#each classifiedRows as row (row.rowNumber)}
                        {@const existing =
                            row.value?.id === null ||
                            row.value?.id === undefined
                                ? null
                                : loadedById.get(Number(row.value.id))}
                        {@const effectiveClassification =
                            row.value?.legacy === null
                                ? (existing?.classification ?? null)
                                : row.value?.legacy
                                  ? 'legacy'
                                  : 'current'}
                        <article
                            class="border-border min-w-0 space-y-2 rounded-lg border p-3"
                        >
                            <div class="flex items-center gap-2">
                                <label
                                    class="focus-within:ring-ring flex min-h-[44px] min-w-[44px] shrink-0 cursor-pointer items-center justify-center gap-2 rounded-md focus-within:ring-2"
                                >
                                    <input
                                        type="checkbox"
                                        class="accent-primary size-5"
                                        aria-label={`Select import row ${row.rowNumber}`}
                                        disabled={row.disposition === 'error'}
                                        checked={importSelected.includes(
                                            row.rowNumber,
                                        )}
                                        onchange={() =>
                                            toggleImportSelection(
                                                row.rowNumber,
                                            )}
                                    />
                                    <span class="text-xs">Apply</span>
                                </label>
                                <span class="text-sm font-medium"
                                    >Row {row.rowNumber}</span
                                >
                                <strong class="ml-auto text-sm"
                                    >{row.disposition}</strong
                                >
                            </div>
                            <div class="min-w-0 break-words">
                                <strong>{row.value?.name ?? '—'}</strong
                                >{#if existing}<span
                                        class="text-muted-foreground block text-xs"
                                        >Before: {existing.name}</span
                                    >{/if}{#if row.value?.id !== null && row.value?.id !== undefined}<span
                                        class="text-muted-foreground block text-xs"
                                        >ID {row.value.id}</span
                                    >{/if}
                            </div>
                            {#if category === 'schools' && row.value}<p
                                    class="text-sm break-words"
                                >
                                    Address: {row.value.address ??
                                        '—'}{#if existing}<span
                                            class="text-muted-foreground block text-xs"
                                            >Before: {existing.address ??
                                                '—'}</span
                                        >{/if}
                                </p>{/if}
                            {#if category === 'strands' && row.value}<p
                                    class="text-sm break-words"
                                >
                                    Acronym: {row.value.acronym ??
                                        '—'}{#if existing}<span
                                            class="text-muted-foreground block text-xs"
                                            >Before: {existing.acronym ??
                                                '—'}</span
                                        >{/if}
                                </p>
                                <p class="text-sm">
                                    Classification after Apply: {effectiveClassification ===
                                    'legacy'
                                        ? 'Legacy'
                                        : effectiveClassification === 'current'
                                          ? 'Current'
                                          : 'Unspecified'}{#if existing}<span
                                            class="text-muted-foreground block text-xs"
                                            >Before: {existing.classification ===
                                            'legacy'
                                                ? 'Legacy'
                                                : existing.classification ===
                                                    'current'
                                                  ? 'Current'
                                                  : 'Unspecified'}</span
                                        >{/if}
                                </p>{/if}
                            {#if category === 'previous_courses' && row.value}<p
                                    class="text-sm break-words"
                                >
                                    Acronym: {row.value.acronym === undefined
                                        ? row.value.id === null
                                            ? '—'
                                            : 'Retain existing'
                                        : (row.value.acronym ?? '—')} · Qualification:
                                    {row.value.qualification_level === undefined
                                        ? row.value.id === null
                                            ? 'Unknown'
                                            : 'Retain existing'
                                        : (row.value.qualification_level ??
                                          'Unknown')} · Discipline: {row.value
                                        .discipline_name === undefined
                                        ? row.value.id === null
                                            ? 'Unclassified'
                                            : 'Retain existing'
                                        : (row.value.discipline_name ??
                                          'Unclassified')}{#if row.value.discipline_code}
                                        ({row.value.discipline_code}){/if}
                                </p>
                                <p class="text-muted-foreground text-xs">
                                    Verified source facts are retained.
                                    Classification edits are attributable local
                                    corrections.
                                </p>{/if}
                            <p class="text-sm break-words">
                                Aliases: {(row.value?.aliases ?? []).join(
                                    '; ',
                                ) || '—'}{#if existing}<span
                                        class="text-muted-foreground block text-xs"
                                        >Before: {(existing.aliases ?? []).join(
                                            '; ',
                                        ) || '—'}</span
                                    >{/if}
                            </p>
                            <p class="text-sm">
                                {row.requestedActive === null
                                    ? 'No status request'
                                    : `Requested ${row.requestedActive ? 'active' : 'inactive'} (not applied)`}
                            </p>
                            <p
                                class="text-muted-foreground text-sm break-words"
                            >
                                {row.detail}
                            </p>
                        </article>
                    {/each}
                </div>
                {#if importRowError}<p class="text-destructive" role="alert">
                        {importRowError}
                    </p>{/if}
                <Button
                    class="min-h-[44px]"
                    onclick={applyImport}
                    disabled={busy ||
                        !importSelected.length ||
                        Boolean(preview.errors.length) ||
                        (!importKey && importSelectionBlocked)}
                    >Apply {importSelected.length} selected rows</Button
                >
            {/if}
        </section>
    </div>
    {#if confirmLifecycle}
        <dialog
            bind:this={lifecycleDialog}
            class="text-foreground fixed inset-0 m-0 grid h-full w-full max-w-none place-items-center border-0 bg-transparent p-4 shadow-none [&::backdrop]:bg-black/40"
            aria-modal="true"
            aria-labelledby="lifecycle-title"
            onkeydown={handleLifecycleKeydown}
        >
            <section
                class="bg-card w-full max-w-md space-y-4 rounded-xl p-6 shadow-xl"
            >
                <h2 id="lifecycle-title" class="text-lg font-semibold">
                    Confirm {lifecycleActive ? 'activation' : 'deactivation'}
                </h2>
                {#if lifecycleMessage}<p class="text-sm" role="alert">
                        {lifecycleMessage}
                    </p>{/if}
                <p>
                    {lifecycleActive ? 'Activate' : 'Deactivate'} exactly {selectedEntries.length}
                    selected {selectedEntries.length === 1
                        ? 'entry'
                        : 'entries'}?
                </p>
                <ul class="max-h-40 list-disc overflow-auto pl-5">
                    {#each selectedEntries as entry}<li>
                            {entry.name}{#if showSource(entry)}<span
                                    class="text-muted-foreground block text-xs"
                                    >{sourceIdentity(entry)}</span
                                >{/if}
                        </li>{/each}
                </ul>
                <div class="flex justify-end gap-2">
                    <Button
                        class="min-h-[44px]"
                        variant="outline"
                        onclick={closeLifecycle}>Cancel</Button
                    ><Button
                        class="min-h-[44px]"
                        onclick={applyLifecycle}
                        disabled={busy}>{busy ? 'Applying…' : 'Confirm'}</Button
                    >
                </div>
            </section>
        </dialog>
    {/if}
</StaffLayout>
