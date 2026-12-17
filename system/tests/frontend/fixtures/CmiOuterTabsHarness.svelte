<script>
    import * as Tabs from '@/Components/ui/tabs';
    import CmiCoursePanel from '@/Components/admission-support/CmiCoursePanel.svelte';
    import CmiComparisonPanel from '@/Components/admission-support/CmiComparisonPanel.svelte';
    import { createCmiConsultation } from '@/lib/cmi-consultation.svelte.js';

    let { configuration, scopeKey, initialProgramId, recordedProfile = null } = $props();
    const controller = createCmiConsultation(() => configuration, () => scopeKey, () => initialProgramId);
    let activeTab = $state('analysis');
</script>

<Tabs.Root value={activeTab} onValueChange={(value) => (activeTab = value)}>
    <Tabs.List>
        <Tabs.Trigger value="profile">Profile</Tabs.Trigger>
        <Tabs.Trigger value="analysis">Analysis</Tabs.Trigger>
    </Tabs.List>
    <Tabs.Content value="profile"><p>Profile content</p></Tabs.Content>
    <Tabs.Content value="analysis">
        <main aria-label="Course selection and CMI"><CmiCoursePanel {controller} /></main>
    </Tabs.Content>
</Tabs.Root>
{#if activeTab === 'analysis'}
    <aside aria-label="Applicant profile comparisons"><CmiComparisonPanel {controller} {recordedProfile} /></aside>
{/if}
