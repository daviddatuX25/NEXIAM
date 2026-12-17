<script>
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import ResultSheetTemplateEditor from '@/Components/ResultSheet/ResultSheetTemplateEditor.svelte';
    import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
    import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
    import { resolveResultSheetTemplateFormGuide } from '@/lib/walkthrough/tours/setup-result-sheet-templates';

    let {
        template = {},
        draft = null,
        placeholderGroups = {},
        domainPlaceholders = [],
        builderCatalog = {},
        builderCapabilities = {},
        sampleContext = {},
        builderDefaults = {},
        builderCompilerVersion = 'result-sheet-builder-1',
        documentAnalysis = null,
    } = $props();
    let formChanged = $state(false);
    let guideOpen = $state(false);
    const guideContext = $derived({
        editing: true,
        hasDraft: draft != null,
        changed: formChanged,
        enabled: true,
    });
    const guideDefinition = $derived(resolveResultSheetTemplateFormGuide(guideContext));

    const breadcrumbs = [
        { label: 'Setup', href: '/setup' },
        { label: 'Result Sheet Templates', href: '/setup/result-templates' },
        { label: template.name ?? 'Edit' },
    ];
</script>

<svelte:head><title>Edit Result Sheet Template · Setup</title></svelte:head>

<StaffLayout {breadcrumbs}>
    <div class="min-w-0 p-4 sm:p-6" data-xiam-surface="page:Setup/ResultSheetTemplates/Form">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2" data-tour="setup-result-sheet-form-bar" data-tour-spotlight>
            <p class="text-muted-foreground text-sm" data-tour="setup-result-sheet-form-notice" data-tour-spotlight>
                Template setup and sample preview do not release applicant results or deliver documents.
            </p>
            <TourTriggerGlyph
                tourKey="page:Setup/ResultSheetTemplates/Form"
                pageKey="page:Setup/ResultSheetTemplates/Edit"
                revision={guideDefinition.revision}
                label="Result Sheet Template Editor Guide"
                location="above the template editor"
                onclick={() => (guideOpen = true)}
            />
        </div>
        <XiamNpcDialog
            tourKey="page:Setup/ResultSheetTemplates/Form"
            pageKey="page:Setup/ResultSheetTemplates/Edit"
            context={guideContext}
            definition={guideDefinition}
            canAskAi={false}
            bind:open={guideOpen}
        />
        <div
            data-tour="setup-result-sheet-form-workspace"
            data-tour-spotlight
            data-walkthrough-dirty={draft || formChanged ? 'true' : 'false'}
            oninput={() => (formChanged = true)}
            onchange={() => (formChanged = true)}
            onclick={(event) => {
                if (event.target instanceof Element && event.target.closest('button, input, select, textarea, [contenteditable="true"]')) {
                    formChanged = true;
                }
            }}
        >
            <ResultSheetTemplateEditor
                mode="edit"
                {template}
                {placeholderGroups}
                {domainPlaceholders}
                {builderCatalog}
                {builderCapabilities}
                {sampleContext}
                {builderDefaults}
                {builderCompilerVersion}
                {documentAnalysis}
                {draft}
            />
        </div>
    </div>
</StaffLayout>
