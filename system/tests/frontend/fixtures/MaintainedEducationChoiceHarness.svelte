<script lang="ts">
    import MaintainedEducationChoice from '../../../resources/js/Components/MaintainedEducationChoice.svelte';
    import type { ComponentProps } from 'svelte';
    let {
        previousCourses = [],
        staleSelection = false,
        optionsUrl = '',
    } = $props<{
        previousCourses?: ComponentProps<
            typeof MaintainedEducationChoice
        >['items'];
        staleSelection?: boolean;
        optionsUrl?: string;
    }>();

    const items = [
        {
            id: 11,
            version: 3,
            key: 'stem-a',
            label: 'Science, Technology, Engineering and Mathematics',
            aliases: ['Current science'],
            acronym: 'STEM',
            classification: 'current',
            source: 'deped-shs',
        },
        {
            id: 12,
            version: 4,
            key: 'stem-b',
            label: 'Science, Technology, Engineering and Mathematics',
            aliases: ['Historical science'],
            acronym: 'STEM',
            classification: 'legacy',
            source: 'historical-list',
        },
        {
            id: 13,
            version: 1,
            key: 'stem-c',
            label: 'Science, Technology, Engineering and Mathematics',
            aliases: [],
            acronym: 'STEM',
            classification: 'current',
            source: 'deped-shs',
        },
    ];
    let applicantType = $state('new');
    let strand = $state(staleSelection ? 'OLD' : '');
    let entryId = $state<number | null>(staleSelection ? 11 : null);
    let entryVersion = $state<number | null>(staleSelection ? 1 : null);
    let choice = $state<'listed' | 'other' | null>(
        staleSelection ? 'listed' : null,
    );

    function switchApplicantType(event: Event) {
        applicantType = (event.currentTarget as HTMLSelectElement).value;
        strand = '';
        entryId = null;
        entryVersion = null;
        choice = null;
    }
</script>

<label for="applicant-type">Applicant type</label>
<select id="applicant-type" onchange={switchApplicantType}>
    <option value="new">New</option>
    <option value="transferee">Transferee</option>
    <option value="als">ALS</option>
</select>
{#if applicantType === 'new'}
    <MaintainedEducationChoice
        id="strand"
        label="SHS track / strand"
        category="strands"
        {optionsUrl}
        {items}
        bind:value={strand}
        bind:entryId
        bind:entryVersion
        bind:choice
        required
    />
{:else if applicantType === 'transferee'}
    <MaintainedEducationChoice
        id="strand"
        label="Previous course"
        category="previous_courses"
        {optionsUrl}
        items={previousCourses}
        bind:value={strand}
        bind:entryId
        bind:entryVersion
        bind:choice
        useAcronym={false}
        allowOther
        required
    />
{/if}
<output data-testid="identity"
    >{JSON.stringify({
        applicantType,
        strand,
        entryId,
        entryVersion,
        choice,
    })}</output
>
