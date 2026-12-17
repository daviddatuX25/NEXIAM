<script>
    import CmiCoursePanel from '@/Components/admission-support/CmiCoursePanel.svelte';
    import CmiComparisonPanel from '@/Components/admission-support/CmiComparisonPanel.svelte';
    import { createCmiConsultation } from '@/lib/cmi-consultation.svelte.js';

    let { configuration, scopeKey = '', initialProgramId = '', recordedProfile = null } = $props();
    const controller = createCmiConsultation(() => configuration, () => scopeKey, () => initialProgramId);
</script>

<main aria-label="Course selection and CMI"><CmiCoursePanel {controller} /></main>
<aside aria-label="Applicant profile comparisons"><CmiComparisonPanel {controller} {recordedProfile} /></aside>
