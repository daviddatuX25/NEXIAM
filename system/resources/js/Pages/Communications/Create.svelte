<script>
    import AnnouncementForm from '@/Pages/Communications/AnnouncementForm.svelte';
    import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
    import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
    import { buildCommunicationsAnnouncementFormGuide } from '@/lib/walkthrough/tours/operations-lifecycle-guides';

    let props = $props();
    let tourOpen = $state(false);
    const guideDefinition = $derived(
        buildCommunicationsAnnouncementFormGuide({
            mode: 'create',
            canSave: Boolean(props.capabilities?.manage),
            hasPublishers: (props.publishers?.length ?? 0) > 0,
        }),
    );
</script>

<div class="min-w-0" data-xiam-surface="page:Communications/Create">
    <div class="min-w-0" data-tour="announcements-form-workspace" data-tour-spotlight>
        <AnnouncementForm {...props} />
    </div>
    <div class="fixed right-4 bottom-20 z-30 rounded-full border border-border bg-card/95 p-1 shadow-md backdrop-blur-xs sm:right-6 print:hidden">
        <TourTriggerGlyph
            tourKey={guideDefinition.id}
            pageKey="page:Communications/Create"
            revision={guideDefinition.revision}
            label={guideDefinition.title}
            location="in the bottom-right corner"
            onclick={() => (tourOpen = true)}
        />
    </div>
    <XiamNpcDialog
        tourKey={guideDefinition.id}
        pageKey="page:Communications/Create"
        definition={guideDefinition}
        bind:open={tourOpen}
    />
</div>
