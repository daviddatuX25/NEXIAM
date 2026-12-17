<script>
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import RequirementForm from './RequirementForm.svelte';
    import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
    import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
    import { resolveSetupRequirementCreateGuide } from '@/lib/walkthrough/tours/setup-requirement-create';

    let { tracks = [], kinds = [], defaults = {} } = $props();
    let guideOpen = $state(false);
    const guideDefinition = $derived(resolveSetupRequirementCreateGuide({ trackCount: tracks.length, kindCount: kinds.length }));
    const breadcrumbs = [
        { label: 'Setup', href: '/setup' },
        { label: 'Application Requirements', href: '/setup/requirements' },
        { label: 'Create document requirement' },
    ];
</script>

<svelte:head><title>Create document requirement · Setup</title></svelte:head>
<StaffLayout {breadcrumbs}>
    <div class="min-w-0 space-y-6 p-4 sm:p-6" data-xiam-surface="page:Setup/Requirements/Create">
        <PageHeaderBar>
            {#snippet title()}
                <div class="flex items-center gap-2">
                    <h1 id="setup-requirement-create-overview" data-tour="setup-requirement-create-overview" data-tour-spotlight class="text-foreground text-2xl font-semibold tracking-tight sm:text-3xl">Create document requirement</h1>
                    <TourTriggerGlyph tourKey={guideDefinition.id} revision={guideDefinition.revision} label="Show Me: Create Requirement Guide" location="beside the page heading" onclick={() => (guideOpen = true)} />
                </div>
            {/snippet}
        </PageHeaderBar>
        <XiamNpcDialog tourKey={guideDefinition.id} pageKey="page:Setup/Requirements/Create" definition={guideDefinition} bind:open={guideOpen} />
        <RequirementForm {tracks} {kinds} {defaults} />
    </div>
</StaffLayout>
