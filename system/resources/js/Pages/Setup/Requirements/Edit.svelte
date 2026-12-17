<script>
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import RequirementForm from './RequirementForm.svelte';
    import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
    import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
    import { resolveSetupRequirementEditGuide } from '@/lib/walkthrough/tours/setup-requirement-edit';

    let { requirement, tracks = [], kinds = [] } = $props();
    let guideOpen = $state(false);
    const guideDefinition = $derived(resolveSetupRequirementEditGuide({
        isActive: Boolean(requirement.is_active),
        isMandatory: Boolean(requirement.is_mandatory),
        version: Number(requirement.version ?? 1),
    }));
    const breadcrumbs = [
        { label: 'Setup', href: '/setup' },
        { label: 'Application Requirements', href: '/setup/requirements' },
        { label: 'Edit document requirement' },
    ];
</script>

<svelte:head><title>Edit document requirement · Setup</title></svelte:head>
<StaffLayout {breadcrumbs}>
    <div class="min-w-0 space-y-6 p-4 sm:p-6" data-xiam-surface="page:Setup/Requirements/Edit">
        <PageHeaderBar>
            {#snippet title()}
                <div class="flex items-center gap-2">
                    <h1 id="setup-requirement-edit-overview" data-tour="setup-requirement-edit-overview" data-tour-spotlight class="text-foreground text-2xl font-semibold tracking-tight sm:text-3xl">Edit document requirement</h1>
                    <TourTriggerGlyph tourKey={guideDefinition.id} revision={guideDefinition.revision} label="Show Me: Edit Requirement Guide" location="beside the page heading" onclick={() => (guideOpen = true)} />
                </div>
            {/snippet}
        </PageHeaderBar>
        <XiamNpcDialog tourKey={guideDefinition.id} pageKey="page:Setup/Requirements/Edit" definition={guideDefinition} bind:open={guideOpen} />
        <RequirementForm {requirement} {tracks} {kinds} />
    </div>
</StaffLayout>
