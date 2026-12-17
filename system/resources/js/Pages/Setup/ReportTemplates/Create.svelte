<script>
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import { onMount } from 'svelte';
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import ResultSheetTemplateEditor from '@/Components/ResultSheet/ResultSheetTemplateEditor.svelte';

    let {
        surface = {},
        draft = null,
        placeholderGroups = {},
        domainPlaceholders = [],
        builderCatalog = {},
        builderCapabilities = {},
        builderDefaults = {},
        sampleContext = {},
        builderCompilerVersion = 'document-blueprint-1',
        baseline_inventory: baselineInventory = [],
        office_packs: officePacks = [],
        active_pack: activePack = null,
        field_policy = null,
        master_data_catalog: masterDataCatalog = { schema_version: 1, branches: [] },
        document_image_assets: documentImageAssets = [],
        downloadFilenameDefault = null,
        downloadFilenameTokens = [],
    } = $props();
    let browserPrintActive = $state(false);
    onMount(() => {
        const startPrint = () => (browserPrintActive = true);
        const endPrint = () => (browserPrintActive = false);
        window.addEventListener('beforeprint', startPrint);
        window.addEventListener('afterprint', endPrint);
        return () => {
            window.removeEventListener('beforeprint', startPrint);
            window.removeEventListener('afterprint', endPrint);
        };
    });

    const resolvedActivePack = $derived(
        activePack ??
            officePacks.find(
                (pack) =>
                    pack?.surface_key === surface?.surface_key ||
                    pack?.repeat_key === surface?.repeat_key,
            ) ??
            null,
    );

    const isCustomDocument = $derived(surface?.surface_key === 'custom_document');
    const basePath = $derived(
        isCustomDocument
            ? '/setup/document-templates/custom_document'
            : `/setup/report-templates/${surface.surface_key}`,
    );
    const breadcrumbs = isCustomDocument
        ? [
              { label: 'Setup', href: '/setup' },
              { label: 'Document & Template Hub', href: '/setup/document-templates' },
              { label: 'Custom Office Documents', href: '/setup/document-templates' },
              { label: 'New Custom Document' },
          ]
        : [
              { label: 'Setup', href: '/setup' },
              { label: 'Document & Template Hub', href: '/setup/report-templates' },
              {
                  label: surface.title ?? 'Surface',
                  href: `/setup/report-templates/${surface.surface_key}`,
              },
              { label: 'Create' },
          ];
</script>

<StaffLayout {breadcrumbs}>
    <div
        class="min-w-0 space-y-4 p-4 sm:p-6"
        data-xiam-surface="page:Setup/ReportTemplates/Create"
        data-walkthrough-blocker={browserPrintActive ? 'true' : undefined}
    >
        <div data-tour="setup-report-form-header" data-tour-spotlight>
        <PageHeaderBar
            title="Create Report Template"
            tourKey="page:Setup/ReportTemplates/Create"
            context={{ surface: { title: surface?.title, surface_key: surface?.surface_key }, hasDraft: draft != null }}
            description="Prepare a template within this surface's field policy. Template contents and preview values are intentionally not included in walkthrough highlights."
        />
        </div>
        <div data-tour="setup-report-form-workspace" data-tour-spotlight class="min-w-0">
        <ResultSheetTemplateEditor
            {basePath}
            fieldPolicy={field_policy}
            masterDataCatalog={masterDataCatalog}
            {documentImageAssets}
            {downloadFilenameDefault}
            {downloadFilenameTokens}
            mode="create"
            {surface}
            {placeholderGroups}
            {domainPlaceholders}
            {builderCatalog}
            {builderCapabilities}
            {builderDefaults}
            {builderCompilerVersion}
            {sampleContext}
            {baselineInventory}
            {officePacks}
            activePack={resolvedActivePack}
            {draft}
        />
        </div>
    </div>
</StaffLayout>
