<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { ArrowLeft, Camera, FileText, Layers, LayoutGrid, Settings, Wrench } from 'lucide-svelte';
    import type { OmrWorkbenchProjection } from '@/lib/omrWorkbench';

    type ValueRecord = Record<string, unknown>;

    let {
        projection,
        sheetsCount = 0,
        connectionState = 'live',
        activeStageView = 'camera',
        onStageViewChange,
        onBack,
        sessionTitle,
        sheetLabel,
        onSettings,
        onShortcuts,
        onRestart,
        onOpenGuide,
        reviewToolsExpanded = false,
        onToggleReviewTools,
    }: {
        projection: OmrWorkbenchProjection;
        sheetsCount?: number;
        connectionState?: string;
        activeStageView?: 'camera' | 'queue' | 'review' | 'triage';
        onStageViewChange?: (view: 'camera' | 'queue' | 'review' | 'triage') => void;
        onBack?: () => void;
        sessionTitle?: string;
        sheetLabel?: string;
        onSettings?: () => void;
        onShortcuts?: () => void;
        onRestart?: () => void;
        onOpenGuide?: () => void | Promise<void>;
        reviewToolsExpanded?: boolean;
        onToggleReviewTools?: () => void;
    } = $props();

    function asRecord(value: unknown): ValueRecord {
        return value !== null && typeof value === 'object'
            ? (value as ValueRecord)
            : {};
    }

    function textValue(value: unknown): string | null {
        if (typeof value !== 'string' && typeof value !== 'number') {
            return null;
        }

        const text = String(value).trim();
        return text === '' ? null : text;
    }

    const context = $derived(asRecord(projection.context));
    const contextTitle = $derived(
        sessionTitle ??
            (projection.execution_kind === 'diagnostic'
                ? 'Test Kit Bundle Acceptance'
                : (textValue(context.title) ??
                  textValue(context.name) ??
                  textValue(context.label) ??
                  'OMR scoring workbench')),
    );
    const isDiagnostic = $derived(projection.execution_kind === 'diagnostic');
    const isIntake = $derived(
        projection.execution_kind === 'production' && context.intake === true,
    );
    const backHref = $derived(
        isIntake
            ? '/scoring'
            : isDiagnostic
              ? (textValue(context.materials_url) ??
                textValue(context.back_url) ??
                '/setup/exam-materials/test-kits')
              : (textValue(context.session_url) ??
                textValue(context.back_url) ??
                (textValue(context.session_id)
                    ? `/grading/sessions/${encodeURIComponent(textValue(context.session_id) ?? '')}`
                    : '/grading')),
    );
    const stageTabs = $derived([
        { view: 'camera' as const, label: 'Camera', icon: Camera },
        { view: 'queue' as const, label: `Queue (${sheetsCount})`, icon: LayoutGrid },
        { view: 'review' as const, label: 'Review', icon: FileText },
        { view: 'triage' as const, label: 'Rapid Triage', icon: Layers },
    ].filter((tab) => !isIntake || tab.view === 'camera' || tab.view === 'queue'));
    const backLabel = $derived(
        activeStageView === 'camera' ? (isIntake ? 'Back to Scoring' : isDiagnostic ? 'Exit Run' : 'Exit Session') :
        activeStageView === 'queue' ? 'Back to Camera' : 'Back to Queue',
    );
    const stageTitle = $derived(
        activeStageView === 'camera' ? contextTitle :
        activeStageView === 'queue' ? 'Queue' :
        activeStageView === 'review' ? (sheetLabel ?? 'Review sheet') : 'Rapid Triage',
    );
    const stageBack = $derived(
        activeStageView === 'camera' ? onBack :
        activeStageView === 'queue' ? () => onStageViewChange?.('camera') :
        () => onStageViewChange?.('queue'),
    );
    const stageBackHref = $derived(activeStageView === 'camera' ? backHref : '#');

    function toggleTools(): void {
        onToggleReviewTools?.();
    }

</script>


<header
    class="sticky top-0 z-40 flex min-h-11 shrink-0 items-center justify-between gap-2 border-b border-border/60 bg-card/95 px-3 py-1.5 text-xs text-foreground backdrop-blur-sm sm:min-h-12 sm:px-5 sm:py-2"
    data-omr-workbench-header
>
    <div class="grid min-w-0 flex-1 grid-cols-[44px_minmax(0,1fr)] items-center gap-x-2 gap-y-1 sm:flex sm:gap-x-3">
        {#if activeStageView !== 'camera' || onBack}
            <button
                type="button"
                class="inline-flex min-h-[40px] min-w-[40px] shrink-0 items-center justify-center gap-1.5 text-muted-foreground transition-colors hover:text-foreground sm:min-h-0 sm:min-w-0 sm:justify-start"
                aria-label={activeStageView === 'camera' ? (isIntake ? backLabel : `Back to ${backLabel}`) : backLabel}
                onclick={stageBack}
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
                <span class="hidden sm:inline">{backLabel}</span>
            </button>
        {:else}
            <Link
                href={stageBackHref}
                class="inline-flex min-h-[40px] min-w-[40px] shrink-0 items-center justify-center gap-1.5 text-muted-foreground transition-colors hover:text-foreground sm:min-h-0 sm:min-w-0 sm:justify-start"
                aria-label={isIntake ? backLabel : `Back to ${backLabel}`}
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
                <span class="hidden sm:inline">{backLabel}</span>
            </Link>
        {/if}
        <h1
            class="min-w-0 truncate font-sans text-xs font-semibold tracking-tight text-foreground sm:max-w-64 sm:text-sm"
            data-omr-context-title
            title={stageTitle}
        >
            {stageTitle}
        </h1>
        <nav class="hidden min-w-0 items-center gap-1 overflow-x-auto md:flex" aria-label="OMR stages" role="tablist">
            {#each stageTabs as tab}
                <button
                    type="button"
                    class={`inline-flex shrink-0 items-center gap-1.5 rounded-md px-2.5 py-1.5 font-medium transition-colors ${activeStageView === tab.view ? 'bg-primary/10 text-primary' : 'text-muted-foreground hover:bg-muted hover:text-foreground'}`}
                    role="tab"
                    aria-selected={activeStageView === tab.view}
                    onclick={() => onStageViewChange?.(tab.view)}
                >
                    <tab.icon class="size-3.5" aria-hidden="true" />
                    <span>{tab.label}</span>
                </button>
            {/each}
        </nav>
        {#if isDiagnostic}
            <span
                class="col-start-2 inline-flex min-w-0 max-w-full items-center gap-1.5 justify-self-start rounded-full border border-amber-500/30 bg-amber-500/10 px-2 py-0.5 text-[10px] font-medium text-amber-700 sm:text-[11px] dark:text-amber-300"
                data-omr-diagnostic-banner
            >
                <span class="truncate"><span class="sm:hidden">Diagnostic · no score writes</span><span class="hidden sm:inline">Diagnostic projection · no production writes</span></span>
                <span class="hidden text-[10px] text-amber-800/80 xl:inline dark:text-amber-300/80">(isolated from production captures, page claims, scores)</span>
            </span>
        {/if}
    </div>
    <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
        <span
            class="inline-flex items-center gap-1.5 rounded-full border border-border/70 bg-muted/30 px-2 py-1 text-[11px] font-medium text-muted-foreground sm:px-2.5"
            role="status"
            aria-live="polite"
            aria-label={`Connection ${connectionState}`}
            data-omr-workbench-status
        >
            <span
                class={`size-1.5 rounded-full ${connectionState === 'live' || connectionState === 'connected' ? 'bg-emerald-500' : connectionState === 'connecting' ? 'bg-amber-500' : 'bg-rose-500'}`}
                aria-hidden="true"
            ></span>
            <span class="hidden sm:inline">{connectionState}</span>
            <span class="font-mono">{sheetsCount}</span>
        </span>
        {#if onOpenGuide}
            <button
                type="button"
                class="hidden rounded-md border border-border/60 px-2.5 py-1.5 text-xs font-semibold transition-colors hover:bg-muted sm:inline-flex"
                data-omr-open-guide
                onclick={() => onOpenGuide()}
            >
                Shading Guide
            </button>
        {/if}
        {#if activeStageView === 'review' && onToggleReviewTools}
            <button
                type="button"
                class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-md border border-border/60 px-2.5 text-xs font-semibold text-muted-foreground transition-colors hover:bg-muted hover:text-foreground sm:min-h-8"
                aria-expanded={reviewToolsExpanded}
                aria-label="Tools"
                onclick={toggleTools}
            >
                <Wrench class="size-4" aria-hidden="true" />
                <span class="hidden sm:inline">Tools</span>
            </button>
        {/if}
        <button
            type="button"
            class="inline-flex size-8 min-h-[40px] min-w-[40px] items-center justify-center rounded-md border border-border/60 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground sm:min-h-8 sm:min-w-8"
            aria-label="Settings"
            onclick={() => onSettings?.()}
        >
            <Settings class="size-4" aria-hidden="true" />
        </button>
    </div>
</header>
