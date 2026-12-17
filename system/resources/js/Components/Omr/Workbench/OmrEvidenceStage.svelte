<script lang="ts">
    import { onDestroy, onMount, tick } from 'svelte';
    import {
        AlertTriangle,
        Check,
        ChevronLeft,
        ChevronRight,
        Circle,
        Save,
        RefreshCw,
        Trash2,
    } from 'lucide-svelte';
    import OmrRegionCrop from '../Diagnostics/OmrRegionCrop.svelte';
    import OmrSheetEvidenceCanvas from '../Diagnostics/OmrSheetEvidenceCanvas.svelte';
    import { normalizeEvidence, type EvidencePage } from '@/lib/omrDiagnosticEvidence';
    import type { OmrWorkbenchSheet } from '@/lib/omrWorkbench';

    type RecordValue = Record<string, unknown>;
    type ReviewReason = { code: string; label: string };
    type BubbleItem = RecordValue & {
        id?: number | string | null;
        item_id?: string | null;
        label?: string;
        question_no?: number | null;
        options?: Array<{ code: string; mean?: number | null }>;
    };

    let {
        evidencePage = null,
        contextSummary = {},
        sheets = [],
        activeSheet = null,
        activeSheetId = null,
        stageView = 'review',
        selectedItemKey = null,
        selectedDecision = null,
        selectedReason = '',
        selectedNote = '',
        saving = false,
        saveError = null,
        reviewToolsExpanded = $bindable(false),
        evidenceMode = $bindable('markings'),
        stencilOpaque = $bindable(false),
        showToolsToggle = true,
        onEvidenceModeChange,
        onSelectSheet,
        onSelectBubbleItem,
        onDecisionChange,
        onReasonChange,
        onNoteChange,
        onSaveDecision,
        onSaveAndNext,
        onPageChange,
        onGroupChange,
        onFilterChange,
        onViewChange,
        focusOpen = false,
        onFocusOpenChange,
        onRetakeSheet,
        onDiscardSheet,
    }: {
        evidencePage?: EvidencePage | RecordValue | null;
        contextSummary?: RecordValue;
        sheets?: OmrWorkbenchSheet[];
        activeSheet?: OmrWorkbenchSheet | null;
        activeSheetId?: number | null;
        stageView?: 'review';
        selectedItemKey?: string | null;
        selectedDecision?: string | null;
        selectedReason?: string;
        selectedNote?: string;
        saving?: boolean;
        saveError?: string | null;
        reviewToolsExpanded?: boolean;
        evidenceMode?: 'raw' | 'markings' | 'stencil';
        stencilOpaque?: boolean;
        showToolsToggle?: boolean;
        onEvidenceModeChange?: (mode: 'raw' | 'markings' | 'stencil') => void;
        focusOpen?: boolean;
        onFocusOpenChange?: (open: boolean) => void;
        onSelectSheet?: (sheet: OmrWorkbenchSheet) => void;
        onSelectBubbleItem?: (item: BubbleItem) => void;
        onDecisionChange?: (item: BubbleItem, mark: string) => void;
        onReasonChange?: (item: BubbleItem, reason: string) => void;
        onNoteChange?: (item: BubbleItem, note: string) => void;
        onSaveDecision?: () => void | Promise<void>;
        onSaveAndNext?: () => void | Promise<void>;
        onPageChange?: (value: RecordValue) => void;
        onGroupChange?: (value: RecordValue) => void;
        onFilterChange?: (value: RecordValue) => void;
        onViewChange?: (value: RecordValue) => void;
        onRetakeSheet?: (sheet: OmrWorkbenchSheet) => void;
        onDiscardSheet?: (sheet: OmrWorkbenchSheet) => void;
    } = $props();

    let dialogEl = $state<HTMLDivElement | null>(null);
    let sheetDialogEl = $state<HTMLElement | null>(null);
    let inspectButton = $state<HTMLButtonElement | null>(null);
    let selectedItem = $state<BubbleItem | null>(null);
    let mobileDecisionOpen = $state(false);
    let detailsOpen = $state(false);
    let compactViewport = $state(false);
    const showReviewTools = $derived(!compactViewport || reviewToolsExpanded);

    function toggleReviewTools(): void {
        reviewToolsExpanded = !reviewToolsExpanded;
    }
    let previousFocus: HTMLElement | null = null;
    let sheetOpener: HTMLElement | SVGElement | null = null;
    let previousSheetId = activeSheetId;
    const canvasMode = $derived(evidenceMode);
    const pageRecord = $derived(asRecord(evidencePage));
    const sheetMap = $derived(asRecord(pageRecord.sheet_map));
    function hasStencilTruth(items: unknown): boolean {
        return normalizeEvidence({ items: Array.isArray(items) ? items : [] })?.items.some(
            (item) => item.expected !== null && item.options.some(
                (option) => option.code === item.expected && option.region !== null,
            ),
        ) ?? false;
    }
    const stencilTruthAvailable = $derived(hasStencilTruth(sheetMap.items));
    const lazyAssets = $derived(asRecord(pageRecord.lazy_asset_urls));
    const alignedImageUrl = $derived(stringValue(lazyAssets.aligned));
    const imageUrl = $derived(
        stringValue(lazyAssets.overlay) ?? alignedImageUrl,
    );
    const canvasImageUrl = $derived(
        canvasMode === 'raw' ? alignedImageUrl : imageUrl,
    );
    const candidateNameField = $derived.by(() => {
        const fields = Array.isArray(sheetMap.document_fields)
            ? sheetMap.document_fields
            : [];
        return (
            fields
                .map(asRecord)
                .find((field) => field.type === 'candidate_name') ?? null
        );
    });
    const identityText = $derived.by(() => {
        const identity = asRecord(sheetMap.identity_write_in);
        const fromSheet =
            stringValue(identity.detected_value) ??
            stringValue(identity.value) ??
            stringValue(identity.applicant_number) ??
            stringValue(identity.examinee_id);
        return fromSheet ?? stringValue(contextSummary.examinee_id) ?? '—';
    });
    const candidateName = $derived(
        stringValue(candidateNameField?.value) ??
            stringValue(candidateNameField?.text) ??
            stringValue(contextSummary.applicant_name) ??
            'Not identified',
    );
    const reasons = $derived(
        Array.isArray(pageRecord.review_reasons)
            ? (pageRecord.review_reasons as ReviewReason[])
            : [],
    );
    const evidenceItems = $derived(
        Array.isArray(pageRecord.items)
            ? (pageRecord.items as BubbleItem[])
            : [],
    );
    const selectedEvidenceItem = $derived.by(() => {
        if (selectedItem === null) return null;
        const key = itemKey(selectedItem);
        return evidenceItems.find((item) => itemKey(item) === key) ?? null;
    });
    const selectedCropItem = $derived.by(() => {
        const source = selectedEvidenceItem ?? selectedItem;
        if (!source) return null;
        return {
            ...source,
            crop_rect: source.crop_rect ?? source.region,
            label:
                source.label ??
                `Question ${source.question_no ?? ''}`.trim(),
        };
    });
    const selectedStencilTruthAvailable = $derived(
        hasStencilTruth(selectedCropItem ? [selectedCropItem] : []),
    );
    const options = $derived(
        Array.isArray(selectedCropItem?.options)
            ? selectedCropItem.options
            : [],
    );
    const selectedNeedsUnresolved = $derived(
        selectedCropItem?.machine?.state === 'geometry_review_required' ||
            selectedCropItem?.machine?.state === 'unreadable' ||
            (Array.isArray(selectedCropItem?.issues) &&
                selectedCropItem.issues.includes('registered_geometry_inferred_review_required')),
    );
    const filmstripPosition = $derived(
        sheets.findIndex((sheet) => sheet.id === activeSheetId),
    );
    const currentPage = $derived(Number(pageRecord.page ?? 1));

    function asRecord(value: unknown): RecordValue {
        return value !== null && typeof value === 'object'
            ? (value as RecordValue)
            : {};
    }

    function stringValue(value: unknown): string | null {
        if (typeof value === 'string' && value.trim() !== '') return value;
        if (typeof value === 'number' && Number.isFinite(value)) return String(value);
        return null;
    }

    function itemKey(item: BubbleItem): string {
        return String(item.id ?? item.item_id ?? item.label ?? item.question_no ?? '');
    }

    function displayValue(...values: unknown[]): string {
        for (const value of values) {
            const text = stringValue(value);
            if (text !== null) return text;
        }
        return '—';
    }
    function densityLabel(option: { code: string; mean?: number | null }): string {
        const means = asRecord(selectedEvidenceItem?.means);
        const machine = asRecord(selectedEvidenceItem?.machine);
        const observations = Array.isArray(machine.option_observations)
            ? machine.option_observations.map(asRecord)
            : [];
        const observation = observations.find((entry) => entry.code === option.code);
        const raw = option.mean ?? means[option.code] ?? observation?.mean;
        if (raw === null || raw === undefined || raw === '') return '—';
        const density = Number(raw);
        if (!Number.isFinite(density)) return '—';
        return `${Math.round(Math.max(0, Math.min(255, density)))}/255 intensity`;
    }

    function selectBubble(item: BubbleItem): void {
        selectedItem = item;
        detailsOpen = false;
        if (compactViewport) {
            sheetOpener =
                document.activeElement instanceof HTMLElement ||
                document.activeElement instanceof SVGElement
                    ? document.activeElement
                    : inspectButton;
            mobileDecisionOpen = true;
        }
        onSelectBubbleItem?.(item);
    }

    function openDecisionSheet(): void {
        if (!selectedCropItem) return;
        detailsOpen = false;
        sheetOpener =
            document.activeElement instanceof HTMLElement ||
            document.activeElement instanceof SVGElement
                ? document.activeElement
                : inspectButton;
        mobileDecisionOpen = true;
    }

    function closeDecisionSheet(): void {
        mobileDecisionOpen = false;
    }

    function restoreSheetFocus(): void {
        const opener = sheetOpener;
        sheetOpener = null;
        if (
            opener !== null &&
            typeof document !== 'undefined' &&
            document.contains(opener) &&
            !opener.closest('[inert]')
        ) {
            opener.focus();
        } else if (
            inspectButton instanceof HTMLElement &&
            !inspectButton.closest('[inert]')
        ) {
            inspectButton.focus();
        }
    }

    function chooseDecision(mark: string): void {
        if (!selectedEvidenceItem) return;
        onDecisionChange?.(selectedEvidenceItem, mark);
    }

    function chooseReason(reason: string): void {
        if (!selectedEvidenceItem) return;
        onReasonChange?.(selectedEvidenceItem, reason);
    }
    function chooseNote(note: string): void {
        if (!selectedEvidenceItem) return;
        onNoteChange?.(selectedEvidenceItem, note);
    }

    function moveSheet(offset: number): void {
        const next = sheets[filmstripPosition + offset];
        if (next) onSelectSheet?.(next);
    }

    function openFocus(): void {
        previousFocus = typeof document !== 'undefined' ? (document.activeElement as HTMLElement) : null;
        detailsOpen = false;
        onFocusOpenChange?.(true);
    }
    function closeFocus(): void {
        onFocusOpenChange?.(false);
    }

    function restoreFocus(): void {
        const opener = previousFocus;
        previousFocus = null;
        if (opener instanceof HTMLElement && typeof document !== 'undefined' && document.contains(opener)) {
            if (opener.closest('#omr-review-details') && compactViewport) {
                detailsOpen = true;
                void tick().then(() => opener.isConnected && opener.focus());
            } else {
                opener.focus();
            }
        }
    }

    onDestroy(() => {
        restoreFocus();
        restoreSheetFocus();
    });

    function handleKeydown(event: KeyboardEvent): void {
        if (mobileDecisionOpen && compactViewport) {
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                closeDecisionSheet();
                return;
            }
            if (event.key !== 'Tab') return;

            const elements = [...(sheetDialogEl?.querySelectorAll<HTMLElement>(
                'button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
            ) ?? [])].filter(
                (el) =>
                    !el.closest('[hidden]') &&
                    el.getAttribute('aria-hidden') !== 'true' &&
                    (el.offsetParent !== null || el.offsetWidth > 0),
            );
            if (elements.length > 0) {
                const first = elements[0];
                const last = elements.at(-1);
                const active = document.activeElement;
                if (active === sheetDialogEl || !sheetDialogEl?.contains(active)) {
                    event.preventDefault();
                    (event.shiftKey ? last : first)?.focus();
                } else if (active === first && event.shiftKey) {
                    event.preventDefault();
                    last?.focus();
                } else if (active === last && !event.shiftKey) {
                    event.preventDefault();
                    first?.focus();
                }
            }
            return;
        }
        if (focusOpen) {
            if (event.key === 'Escape') {
                event.preventDefault();
                closeFocus();
                return;
            }
            if (event.key !== 'Tab') return;

            const elements = [...(dialogEl?.querySelectorAll<HTMLElement>(
                'button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
            ) ?? [])].filter(
                (el) =>
                    !el.closest('[hidden]') &&
                    el.getAttribute('aria-hidden') !== 'true' &&
                    (el.offsetParent !== null || el.offsetWidth > 0),
            );

            if (elements.length > 0) {
                const first = elements[0];
                const last = elements.at(-1);
                const active = document.activeElement;

                if (active === dialogEl || !dialogEl?.contains(active)) {
                    event.preventDefault();
                    (event.shiftKey ? last : first)?.focus();
                    return;
                }

                if (active === first && event.shiftKey) {
                    event.preventDefault();
                    last?.focus();
                } else if (!event.shiftKey && active === last) {
                    event.preventDefault();
                    first?.focus();
                }
            }
            return;
        }
        if (stageView !== 'review' || event.defaultPrevented) return;
        const target = event.target;
        if (
            target instanceof HTMLElement &&
            target.closest('input, textarea, select, button, [contenteditable="true"]')
        ) return;
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            moveSheet(-1);
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            moveSheet(1);
        }
    }


    function changeMode(mode: 'raw' | 'markings' | 'stencil'): void {
        evidenceMode = mode;
        onEvidenceModeChange?.(mode);
        emitViewChange();
    }

    function emitViewChange(): void {
        const state = { area: pageRecord.area ?? null, filter: pageRecord.filter ?? null, page: currentPage };
        onViewChange?.(state);
        onPageChange?.({ page: currentPage });
        onGroupChange?.({ area: pageRecord.area ?? null });
        onFilterChange?.({ filter: pageRecord.filter ?? null });
    }

    onMount(() => {
        if (typeof window.matchMedia !== 'function') return;
        const media = window.matchMedia('(min-width: 1280px)');
        const updateViewport = () => {
            compactViewport = !media.matches;
            if (media.matches) {
                mobileDecisionOpen = false;
                detailsOpen = false;
            }
        };
        updateViewport();
        media.addEventListener('change', updateViewport);
        return () => media.removeEventListener('change', updateViewport);
    });

    $effect(() => {
        const currentSheetId = activeSheetId;
        if (currentSheetId !== previousSheetId) {
            previousSheetId = currentSheetId;
            selectedItem = null;
            mobileDecisionOpen = false;
            sheetOpener = null;
        }
    });

    $effect(() => {
        if (focusOpen && dialogEl) {
            dialogEl.focus();
        } else if (!focusOpen && previousFocus) {
            restoreFocus();
        }
    });

    $effect(() => {
        if (mobileDecisionOpen && compactViewport && sheetDialogEl) {
            sheetDialogEl.focus();
        } else if (!mobileDecisionOpen && sheetOpener) {
            restoreSheetFocus();
        }
    });

    $effect(() => {
        if (!mobileDecisionOpen || !compactViewport || !dialogEl) return;
        const outside: Array<{ element: HTMLElement; inert: boolean }> = [];
        let branch: HTMLElement = dialogEl;
        while (branch.parentElement) {
            for (const sibling of branch.parentElement.children) {
                if (sibling !== branch && sibling instanceof HTMLElement) {
                    outside.push({ element: sibling, inert: sibling.inert });
                    sibling.inert = true;
                }
            }
            branch = branch.parentElement;
        }
        return () => {
            for (const { element, inert } of outside) element.inert = inert;
        };
    });

    $effect(() => {
        selectedDecision;
        selectedReason;
        if (selectedItemKey !== null) {
            selectedItem =
                evidenceItems.find(
                    (item) => itemKey(item) === selectedItemKey,
                ) ?? selectedItem;
        }
    });
</script>

<svelte:window onkeydown={handleKeydown} />

<div
    role={focusOpen ? 'dialog' : 'region'}
    aria-modal={focusOpen ? 'true' : undefined}
    aria-label={focusOpen ? 'Focused OMR evidence review' : 'OMR evidence review'}
    tabindex={focusOpen ? -1 : undefined}
    bind:this={dialogEl}
    class={focusOpen
        ? 'fixed inset-0 z-[100] flex items-stretch justify-stretch bg-black/60 backdrop-blur-sm sm:items-center sm:justify-center sm:p-4'
        : `bg-background text-foreground flex h-full min-h-0 w-full flex-col ${mobileDecisionOpen && compactViewport ? 'overflow-visible' : 'overflow-hidden'}`}
    data-omr-evidence-stage
    data-stage-view={stageView}
>
    <div class={focusOpen
        ? `bg-background text-foreground flex h-full min-h-0 w-full flex-col ${mobileDecisionOpen && compactViewport ? 'overflow-visible' : 'overflow-hidden'} sm:h-[calc(100dvh-2rem)] sm:w-[calc(100dvw-2rem)] sm:max-h-[56rem] sm:max-w-[96rem] sm:rounded-xl sm:border sm:border-border sm:shadow-2xl`
        : `flex h-full min-h-0 w-full flex-col ${mobileDecisionOpen && compactViewport ? 'overflow-visible' : 'overflow-hidden'}`}>
    <header hidden={!showReviewTools && !focusOpen} class="border-border bg-card relative flex shrink-0 flex-col gap-2 border-b px-3 py-2 sm:px-5 xl:grid xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.4fr)_auto] xl:items-center xl:gap-3 xl:py-3" inert={mobileDecisionOpen && compactViewport}>
        <div class="hidden min-w-0 xl:block">
            <p class="text-muted-foreground text-[10px] font-semibold uppercase tracking-[0.16em]">Detected Applicant Number (read-only)</p>
            <div class="mt-1 flex flex-wrap gap-1" aria-label={`Detected Applicant Number ${identityText}, read-only`}>
                {#each [...identityText] as digit, index (`${index}-${digit}`)}
                    <span class="border-border bg-background flex size-7 items-center justify-center rounded-md border font-mono text-sm font-bold">{digit}</span>
                {/each}
            </div>
        </div>
        <div class="hidden min-w-0 items-center gap-3 xl:flex">
            {#if candidateNameField && imageUrl}
                <div class="border-border bg-muted/30 h-12 w-24 shrink-0 overflow-hidden rounded-md border">
                    <OmrRegionCrop
                        item={candidateNameField}
                        imageUrl={stringValue(lazyAssets.aligned) ?? imageUrl}
                        region={candidateNameField.region ?? candidateNameField.crop_rect}
                        alt="Candidate name field crop"
                        title="Candidate name"
                        width={240}
                        id={`candidate-name-${activeSheetId ?? 'sheet'}`}
                    />
                </div>
                <div class="min-w-0">
                    <p class="text-muted-foreground text-[10px] font-semibold uppercase tracking-[0.16em]">Candidate</p>
                    <p class="text-foreground truncate text-sm font-semibold" title={candidateName}>{candidateName}</p>
                </div>
            {:else}
                <div class="min-w-0 rounded-full border border-border bg-muted/30 px-3 py-1.5">
                    <p class="text-muted-foreground text-[9px] font-semibold uppercase tracking-[0.16em]">Candidate</p>
                    <p class="text-foreground truncate text-sm font-semibold" title={candidateName}>{candidateName}</p>
                </div>
            {/if}
        </div>
        <dl class="hidden min-w-0 grid-cols-3 gap-2 xl:grid">
            <div class="min-w-0"><dt class="text-muted-foreground text-[9px] uppercase">Answer Sheet Serial</dt><dd class="truncate font-semibold">{displayValue(activeSheet?.serial, activeSheet?.serial_number, activeSheet?.client_capture_id, contextSummary.answer_sheet_serial, contextSummary.answer_sheet_number)}</dd></div>
            <div class="min-w-0"><dt class="text-muted-foreground text-[9px] uppercase">Sheet Number</dt><dd class="truncate font-semibold">{displayValue(activeSheet?.sheet_number, activeSheet?.id, contextSummary.sheet_number)}</dd></div>
            <div class="min-w-0"><dt class="text-muted-foreground text-[9px] uppercase">Room / Session</dt><dd class="truncate font-semibold">{displayValue(contextSummary.room_name, asRecord(contextSummary.room).name, contextSummary.room, contextSummary.exam_session, contextSummary.session_name, contextSummary.Session, contextSummary.session)}</dd></div>
        </dl>
        <div hidden={!compactViewport || !showReviewTools} class="flex min-w-0 items-center gap-2 xl:hidden" data-omr-review-metadata>
            <p class="min-w-0 flex-1 truncate text-[11px] font-semibold">
                <span>Sheet #{displayValue(activeSheet?.sheet_number, activeSheet?.id, contextSummary.sheet_number)}</span>
                <span class="text-muted-foreground mx-1">·</span>
                <span>ID {identityText}</span>
                <span class="text-muted-foreground mx-1">·</span>
                <span>{candidateName}</span>
            </p>
            {#if focusOpen}
                <button type="button" class="border-border min-h-11 shrink-0 rounded-md border px-3 text-xs font-semibold" aria-label="Close focus view" onclick={closeFocus}>Close focus</button>
            {/if}
            <button
                type="button"
                class="border-border bg-background text-foreground min-h-11 shrink-0 rounded-md border px-3 text-xs font-semibold"
                aria-expanded={detailsOpen}
                aria-controls="omr-review-details"
                onclick={() => (detailsOpen = !detailsOpen)}
            >{detailsOpen ? 'Hide Details' : 'Details & Actions'}</button>
        </div>
        <section id="omr-review-details" hidden={!detailsOpen || !compactViewport || !showReviewTools} class={`border-border bg-background absolute right-3 top-full z-30 max-h-[72dvh] w-[min(36rem,calc(100vw-1.5rem))] gap-3 overflow-y-auto overscroll-contain rounded-lg border p-3 shadow-xl sm:grid-cols-2 ${detailsOpen && compactViewport && showReviewTools ? 'grid' : 'hidden'}`} aria-label="Sheet details and actions">
                <dl class="grid min-w-0 grid-cols-2 gap-2 text-xs">
                    <div><dt class="text-muted-foreground">Answer Sheet Serial</dt><dd class="truncate font-semibold">{displayValue(activeSheet?.serial, activeSheet?.serial_number, activeSheet?.client_capture_id, contextSummary.answer_sheet_serial, contextSummary.answer_sheet_number)}</dd></div>
                    <div><dt class="text-muted-foreground">Sheet Number</dt><dd class="truncate font-semibold">{displayValue(activeSheet?.sheet_number, activeSheet?.id, contextSummary.sheet_number)}</dd></div>
                    <div><dt class="text-muted-foreground">Room / Session</dt><dd class="truncate font-semibold">{displayValue(contextSummary.room_name, asRecord(contextSummary.room).name, contextSummary.room, contextSummary.exam_session, contextSummary.session_name, contextSummary.Session, contextSummary.session)}</dd></div>
                    <div><dt class="text-muted-foreground">Candidate</dt><dd class="truncate font-semibold">{candidateName}</dd></div>
                    <div class="col-span-2">
                        <dt class="text-muted-foreground">Detected Applicant Number (read-only)</dt>
                        <dd class="mt-1 flex flex-wrap gap-1" aria-label={`Detected Applicant Number ${identityText}, read-only`}>
                            {#each [...identityText] as digit, index (`details-${index}-${digit}`)}
                                <span class="border-border bg-card flex size-7 items-center justify-center rounded-md border font-mono text-sm font-bold">{digit}</span>
                            {/each}
                        </dd>
                    </div>
                </dl>
                {#if candidateNameField && imageUrl}
                    <div class="border-border bg-muted/30 h-12 w-24 overflow-hidden rounded-md border" aria-label="Candidate name field crop">
                        <OmrRegionCrop
                            item={candidateNameField}
                            imageUrl={stringValue(lazyAssets.aligned) ?? imageUrl}
                            region={candidateNameField.region ?? candidateNameField.crop_rect}
                            alt="Candidate name field crop"
                            title="Candidate name"
                            width={240}
                            id={`candidate-name-details-${activeSheetId ?? 'sheet'}`}
                        />
                    </div>
                {/if}
                <div class="flex flex-wrap items-center gap-2 sm:col-span-2">
                    <button type="button" hidden={focusOpen} disabled={focusOpen} class="border-border bg-background text-foreground hover:bg-muted min-h-11 rounded-md border px-3 text-xs font-semibold" onclick={openFocus}>Focus evidence</button>
                    {#if onRetakeSheet && activeSheet?.capture_retake}
                        <button type="button" class="border-rose-500/40 bg-rose-500/10 text-rose-700 dark:text-rose-300 inline-flex min-h-11 items-center gap-1.5 rounded-md border px-3 text-xs font-semibold" aria-label="Retake page" onclick={() => onRetakeSheet?.(activeSheet)}><RefreshCw class="size-3.5" aria-hidden="true" />Retake page</button>
                    {/if}
                    {#if onDiscardSheet && activeSheet}
                        <button type="button" class="border-rose-600/40 bg-rose-600/10 text-rose-700 dark:text-rose-300 inline-flex min-h-11 items-center gap-1.5 rounded-md border px-3 text-xs font-semibold" aria-label="Remove capture" onclick={() => onDiscardSheet?.(activeSheet)}><Trash2 class="size-3.5" aria-hidden="true" />Remove capture</button>
                    {/if}
                </div>
            </section>
        <div hidden={compactViewport} class="hidden xl:flex xl:contents" aria-label="Selected page actions">
                <button
                    type="button"
                    class="border-border bg-background text-foreground hover:bg-muted min-h-11 rounded-md border px-3 py-2 text-xs font-semibold"
                    aria-label="Focus evidence"
                    hidden={focusOpen}
                    disabled={focusOpen}
                    onclick={openFocus}
                >Focus evidence</button>
        {#if onRetakeSheet && activeSheet?.capture_retake}
            <button
                type="button"
                class="border-rose-500/40 bg-rose-500/10 text-rose-700 dark:text-rose-300 hover:bg-rose-500/20 inline-flex min-h-11 items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-semibold"
                aria-label="Retake page"
                onclick={() => onRetakeSheet?.(activeSheet)}
            >
                <RefreshCw class="size-3.5" aria-hidden="true" />
                <span>Retake page</span>
            </button>
        {/if}
        {#if onDiscardSheet && activeSheet}
            <button
                type="button"
                class="border-rose-600/40 bg-rose-600/10 text-rose-700 dark:text-rose-300 hover:bg-rose-600/20 inline-flex min-h-11 items-center gap-1.5 rounded-md border px-3 py-2 text-xs font-semibold"
                aria-label="Remove capture"
                onclick={() => onDiscardSheet?.(activeSheet)}
            >
                <Trash2 class="size-3.5" aria-hidden="true" />
                <span>Remove capture</span>
            </button>
        {/if}
        {#if focusOpen}
            <button type="button" class="border-border bg-background text-foreground hover:bg-muted rounded-md border px-3 py-2 text-xs font-semibold" aria-label="Close focus view" onclick={closeFocus}>Close</button>
        {/if}
</div>
    </header>

    <div class={`grid min-h-0 flex-1 grid-cols-1 grid-rows-[minmax(0,1fr)] ${mobileDecisionOpen && compactViewport ? 'overflow-visible' : 'overflow-hidden'} xl:grid-cols-[minmax(0,7fr)_minmax(20rem,2.3fr)]`}>
        <main class="border-border relative flex min-h-0 min-w-0 flex-col overflow-hidden xl:border-r" aria-label="Paper Evidence Theater" inert={mobileDecisionOpen && compactViewport}>
            <div class="bg-muted/20 min-h-0 flex-1 overflow-auto p-0 sm:p-1">
                {#if canvasImageUrl && Number(sheetMap.width) > 0 && Number(sheetMap.height) > 0}
                    <div class="mx-auto h-full min-h-0 w-full max-w-5xl">
                        <OmrSheetEvidenceCanvas
                            {sheetMap}
                            imageUrl={canvasImageUrl}
                            selectedId={selectedItemKey ?? (selectedItem ? itemKey(selectedItem) : null)}
                            blind={pageRecord.blind_review === true}
                            mode={canvasMode}
                            stencilOpaque={stencilOpaque}
                            toolsVisible={showReviewTools}
                            onSelect={selectBubble}
                            onModeChange={changeMode}
                        />
                    </div>
                {:else}
                    <div class="border-border bg-card text-muted-foreground flex h-full min-h-0 items-center justify-center rounded-lg border border-dashed p-6 text-center text-sm" role="status">Sheet geometry or evidence image is unavailable.</div>
                {/if}
            {#if showReviewTools && canvasMode === 'stencil' && pageRecord.blind_review !== true && stencilTruthAvailable}
                <button
                    type="button"
                    class="border-border bg-card text-foreground focus-visible:ring-ring absolute bottom-3 left-3 z-20 inline-flex min-h-11 items-center rounded-md border px-3 text-xs font-semibold focus-visible:ring-2 focus-visible:outline-none"
                    aria-pressed={!stencilOpaque}
                    onclick={() => (stencilOpaque = !stencilOpaque)}
                >Show other marks</button>
            {/if}
            </div>
            {#if showToolsToggle && compactViewport && !mobileDecisionOpen}
                <div class={`absolute right-3 z-20 xl:hidden ${reviewToolsExpanded ? 'top-16' : 'top-3'}`}>
                    <button
                        type="button"
                        class="border-border bg-card/95 text-foreground pointer-events-auto inline-flex min-h-11 items-center rounded-full border px-3 text-xs font-semibold shadow-lg backdrop-blur"
                        aria-expanded={reviewToolsExpanded}
                        aria-controls="omr-evidence-toolbar"
                        onclick={toggleReviewTools}
                    >{reviewToolsExpanded ? 'Hide tools' : 'Tools'}</button>
                </div>
            {/if}
            {#if compactViewport && selectedCropItem && !mobileDecisionOpen}
                <div class="pointer-events-none absolute inset-x-3 bottom-3 z-20 flex justify-center xl:hidden">
                    <button
                        bind:this={inspectButton}
                        type="button"
                        class="border-primary/40 bg-card text-foreground pointer-events-auto inline-flex min-h-11 max-w-full items-center rounded-full border px-4 text-xs font-semibold shadow-lg"
                        aria-label={`Inspect ${selectedCropItem.label}`}
                        onclick={openDecisionSheet}
                    ><span class="truncate">Inspect {selectedCropItem.label}</span></button>
                </div>
            {/if}
        </main>

        {#if mobileDecisionOpen && compactViewport}
            <button
                type="button"
                class="fixed inset-0 z-[100] bg-black/45 backdrop-blur-[1px] xl:hidden"
                aria-label="Dismiss question review backdrop"
                tabindex="-1"
                onclick={closeDecisionSheet}
            ></button>
        {/if}
        <aside
            bind:this={sheetDialogEl}
            role={mobileDecisionOpen && compactViewport ? 'dialog' : undefined}
            aria-modal={mobileDecisionOpen && compactViewport ? 'true' : undefined}
            aria-label={mobileDecisionOpen && compactViewport ? `${selectedCropItem?.label ?? 'Question'} review` : 'Item decision drawer'}
            tabindex={mobileDecisionOpen && compactViewport ? -1 : undefined}
            class={`omr-question-sheet border-border bg-card min-h-0 min-w-0 flex-col overflow-hidden border-t xl:border-t-0 ${compactViewport ? (mobileDecisionOpen ? 'fixed inset-x-0 bottom-0 z-[110] mx-auto flex max-h-[72dvh] w-full rounded-t-2xl border-t shadow-2xl' : 'hidden') : 'xl:flex'}`}
        >
            <header class="border-border flex shrink-0 items-center justify-between gap-2 border-b px-4 py-3">
                <div class="min-w-0"><h2 class="text-sm font-bold">Item Decision</h2><p class="text-muted-foreground truncate text-[11px]">{selectedCropItem?.label ?? 'Select a bubble or item on the sheet'}</p></div>
                <div class="flex items-center gap-2">
                    {#if selectedEvidenceItem}
                        <span class="border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300 inline-flex shrink-0 items-center gap-1 rounded border px-2 py-1 font-mono text-[9px] font-bold"><AlertTriangle class="size-3" /> REVIEW</span>
                    {/if}
                    <button type="button" hidden={!compactViewport} class="border-border min-h-11 rounded-md border px-3 text-xs font-semibold xl:hidden" aria-label="Close question review" onclick={closeDecisionSheet}>Close</button>
                </div>
            </header>
            <div class="min-h-0 flex-1 space-y-3 overflow-y-auto p-3">
                {#if selectedCropItem}
                    {#if selectedCropItem.crop_status === 'available' && imageUrl && selectedCropItem.crop_provenance}
                        <div class="border-border bg-muted/20 flex min-h-32 items-center justify-center overflow-hidden rounded-lg border p-2">
                            <OmrRegionCrop
                                item={selectedCropItem}
                                imageUrl={selectedCropItem.crop_provenance.frame === 'raw' ? stringValue(lazyAssets.input) : (stringValue(lazyAssets.aligned) ?? imageUrl)}
                                region={selectedCropItem.crop_rect}
                                page_asset={selectedCropItem.crop_provenance.page_asset}
                                crop_source={selectedCropItem.crop_source}
                                options={selectedCropItem.options ?? []}
                                mode={canvasMode}
                                stencilOpaque={stencilOpaque}
                                blind={pageRecord.blind_review === true}
                                alt={`High-resolution crop for ${selectedCropItem.label}`}
                                title="Selected question crop"
                                width={460}
                                id={`selected-item-${itemKey(selectedCropItem)}`}
                            />
                        </div>
                        {#if canvasMode === 'stencil' && pageRecord.blind_review !== true && selectedStencilTruthAvailable}
                            <button
                                type="button"
                                class="border-border bg-background text-foreground focus-visible:ring-ring min-h-11 rounded-md border px-3 text-xs font-semibold focus-visible:ring-2 focus-visible:outline-none"
                                aria-pressed={!stencilOpaque}
                                onclick={() => (stencilOpaque = !stencilOpaque)}
                            >Show other marks</button>
                        {/if}
                    {:else}
                        <div class="border-border bg-background text-muted-foreground flex min-h-32 items-center justify-center rounded-lg border border-dashed p-5 text-center text-sm" role="status">This item's crop is unavailable because its validated image geometry or provenance is missing.</div>
                        {#if canvasMode === 'stencil'}
                            <p class="px-3 text-center text-xs text-amber-700 dark:text-amber-300" role="status">{pageRecord.blind_review === true ? 'Stencil is unavailable during blind review; expected-answer truth is not shown.' : 'Stencil is unavailable because the validated crop or authorized expected-answer truth is missing.'}</p>
                        {/if}
                    {/if}
                    {#if selectedNeedsUnresolved}
                        <p class="text-muted-foreground text-xs" role="status">The machine reading is held for review; select Unresolved rather than treating observed geometry as answer options.</p>
                    {/if}
                    <section class="py-1 xl:rounded-lg xl:border xl:border-border xl:bg-background xl:p-3" aria-label="Density readings">
                        <h3 class="text-muted-foreground mb-2 text-[10px] font-bold">Bubble density readings (0–255)</h3>
                        <div class="flex flex-wrap gap-2">
                            {#each options as option (option.code)}
                                <span class="border-border bg-muted/30 rounded-md border px-2 py-1 font-mono text-xs"><strong>{option.code}:</strong> {densityLabel(option)}</span>
                            {/each}
                        </div>
                    </section>
                    <fieldset class="grid grid-cols-5 gap-1.5" disabled={saving || !selectedEvidenceItem || selectedEvidenceItem.reviewable === false}>
                        <legend class="text-muted-foreground mb-1 text-[10px] font-bold uppercase">Decision</legend>
                        {#if selectedNeedsUnresolved}
                            <button type="button" class={`border-border col-span-5 min-h-11 rounded-lg border py-2 text-sm font-bold ${selectedDecision === 'unresolved' ? 'border-primary bg-primary text-primary-foreground' : 'bg-background hover:bg-muted'}`} aria-pressed={selectedDecision === 'unresolved'} onclick={() => chooseDecision('unresolved')}>Unresolved</button>
                        {:else}
                            {#each options as option (option.code)}
                                <button type="button" class={`border-border min-h-11 rounded-lg border py-2 text-sm font-bold ${selectedDecision === option.code ? 'border-primary bg-primary text-primary-foreground' : 'bg-background hover:bg-muted'}`} aria-pressed={selectedDecision === option.code} onclick={() => chooseDecision(option.code)}>{option.code}</button>
                            {/each}
                        {/if}
                        <button type="button" class={`border-border min-h-11 rounded-lg border py-2 text-xs font-semibold ${selectedDecision === 'blank' ? 'border-primary bg-primary text-primary-foreground' : 'bg-background hover:bg-muted'}`} aria-pressed={selectedDecision === 'blank'} onclick={() => chooseDecision('blank')}>Void</button>
                    </fieldset>
                    <label class="grid gap-1.5 text-xs">
                        <span class="text-muted-foreground font-semibold">Review reason</span>
                        <select class="border-border bg-background text-foreground min-h-11 min-w-0 rounded-md border px-3 py-2" value={selectedReason} disabled={saving || !selectedEvidenceItem || selectedEvidenceItem.reviewable === false} onchange={(event) => chooseReason(event.currentTarget.value)}>
                            <option value="">Select a reason</option>
                            {#each reasons as reason (reason.code)}<option value={reason.code}>{reason.label}</option>{/each}
                        </select>
                    </label>
                    <label class="grid gap-1.5 text-xs">
                        <span class="text-muted-foreground font-semibold">Review note</span>
                        <textarea
                            class="border-border bg-background text-foreground min-h-11 min-w-0 resize-y rounded-md border px-3 py-2"
                            rows="2"
                            maxlength={Number(pageRecord.review_note_max) || 500}
                            value={selectedNote}
                            disabled={saving || !selectedEvidenceItem || selectedEvidenceItem.reviewable === false}
                            oninput={(event) => chooseNote(event.currentTarget.value)}
                        ></textarea>
                    </label>
                {:else}
                    <div class="border-border bg-background text-muted-foreground flex min-h-40 items-center justify-center rounded-lg border border-dashed p-5 text-center text-sm">Choose a question bubble on the paper to inspect its crop and record a decision.</div>
                {/if}
            </div>
            <footer class="border-border bg-card grid shrink-0 grid-cols-1 gap-2 border-t p-3 pb-[calc(env(safe-area-inset-bottom)+0.75rem)] sm:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
                {#if saveError}
                    <p class="border-destructive/30 bg-destructive/10 text-destructive col-span-full rounded-md border px-3 py-2 text-xs" role="alert">{saveError}</p>
                {/if}
                <button type="button" class="border-border bg-background text-foreground hover:bg-muted inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border px-3 py-2.5 text-xs font-semibold disabled:opacity-50" disabled={saving || !selectedDecision || !selectedEvidenceItem || selectedEvidenceItem.reviewable === false} onclick={() => void onSaveDecision?.()}><Save class="size-3.5" />Save Decision</button>
                <button type="button" class="bg-primary text-primary-foreground hover:bg-primary/90 inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-3 py-2.5 text-xs font-semibold disabled:opacity-50" disabled={saving || !selectedDecision || !selectedEvidenceItem || selectedEvidenceItem.reviewable === false} onclick={() => void onSaveAndNext?.()}>Save &amp; Next Flagged <ChevronRight class="size-3.5" /></button>
            </footer>
</aside>
</div>

    {#if !focusOpen}
        <footer class="border-border bg-card flex shrink-0 items-center gap-2 border-t px-2 py-2 sm:px-4" aria-label="Batch sheet navigation" inert={mobileDecisionOpen && compactViewport}>
            <button type="button" class="border-border bg-background hover:bg-muted text-foreground inline-flex min-h-11 shrink-0 items-center gap-1 rounded-md border px-2 py-1.5 text-[10px] font-semibold sm:px-3 sm:text-xs xl:min-h-0" disabled={filmstripPosition <= 0} onclick={() => moveSheet(-1)}><ChevronLeft class="size-3.5" /><span>Prev Sheet</span></button>
            <div class="flex min-w-0 flex-1 items-center gap-1 overflow-x-auto py-0.5" role="tablist" aria-label="Sheets in this batch">
                {#each sheets as sheet (sheet.id)}
                    {@const active = sheet.id === activeSheetId}
                    {@const flagged = Boolean(sheet.recovery) || ['needs_review', 'review_required', 'failed'].includes(String(sheet.status ?? '').toLowerCase())}
                    {@const reviewed = Boolean(sheet.reviewed_at) || sheet.status === 'reviewed'}
                    <button type="button" role="tab" class={`border-border inline-flex min-h-11 shrink-0 items-center gap-1 rounded-md border px-2 py-1.5 font-mono text-[10px] ${active ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary/30' : 'bg-background text-muted-foreground hover:bg-muted'} xl:min-h-0`} aria-selected={active} aria-label={`Open sheet #${sheet.id}${flagged ? ', needs review' : reviewed ? ', reviewed' : ''}`} onclick={() => onSelectSheet?.(sheet)}>
                        {#if active}<Circle class="size-2.5 fill-current text-primary" />{/if}
                        {#if flagged}<AlertTriangle class="size-3 text-amber-600" />{:else if reviewed}<Check class="size-3 text-emerald-600" />{/if}
                        <span>#{sheet.id}</span>
                    </button>
                {/each}
            </div>
            <button type="button" class="border-border bg-background hover:bg-muted text-foreground inline-flex min-h-11 shrink-0 items-center gap-1 rounded-md border px-2 py-1.5 text-[10px] font-semibold sm:px-3 sm:text-xs xl:min-h-0" disabled={filmstripPosition < 0 || filmstripPosition >= sheets.length - 1} onclick={() => moveSheet(1)}><span>Next Sheet</span><ChevronRight class="size-3.5" /></button>
        </footer>
    {/if}
</div>
</div>

<style>
    @media (max-width: 1279px) and (prefers-reduced-motion: no-preference) {
        .omr-question-sheet[aria-modal='true'] {
            animation: question-sheet-enter 180ms cubic-bezier(0.16, 1, 0.3, 1);
        }
    }

    @keyframes question-sheet-enter {
        from { transform: translateY(1.5rem); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
</style>

