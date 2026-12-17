<script lang="ts">
    import PreviousCourseSelect, { type PreviousCourseSuggestion } from '../../../resources/js/Components/PreviousCourseSelect.svelte';

    let value = $state('');
    let suggestions: PreviousCourseSuggestion[] = [
        { key: 'course-computer-science', label: 'Bachelor of Science in Computer Science', aliases: ['BSCS', 'Computer Science'] },
        { key: 'course-accountancy', label: 'Bachelor of Science in Accountancy', aliases: ['BSA'] },
    ];
</script>

<PreviousCourseSelect id="previous-course" label="Previous course" {suggestions} bind:value required error="" />
<output data-testid="value">{value}</output>
