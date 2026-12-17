<script>
  let { facts = {}, schoolName = null } = $props();
  const fullSchoolName = $derived(schoolName ?? facts.last_school_enrolled ?? null);

  function monthYear(month, year) {
    return month && year ? `${String(month).padStart(2, '0')}/${year}` : null;
  }

  const rows = $derived.by(() => {
    if (facts.applicant_type === 'als') {
      return [
        { label: 'ALS provider / learning center', value: facts.als_provider_name },
        { label: 'ALS provider address', value: facts.als_provider_address },
        { label: 'ALS completion month/year', value: monthYear(facts.als_completion_month, facts.als_completion_year) },
      ].filter((row) => row.value);
    }
    if (facts.applicant_type === 'transferee') {
      return [
        { label: 'Prior school', value: fullSchoolName },
        { label: 'Prior school address', value: facts.prior_school_address },
        { label: 'Last attended month/year', value: monthYear(facts.prior_attended_month, facts.prior_attended_year) },
        { label: 'Previous course', value: facts.strand },
      ].filter((row) => row.value);
    }
    const status = facts.shs_completion_status;
    return [
      { label: 'School', value: fullSchoolName },
      { label: 'SHS completion status', value: status === 'currently_enrolled' ? 'Currently enrolled' : status === 'graduated' ? 'Graduated' : null },
      { label: 'SHS school address', value: facts.shs_school_address },
      { label: status === 'currently_enrolled' ? 'Expected completion month/year' : status === 'graduated' ? 'Actual completion month/year' : 'Completion month/year', value: monthYear(facts.shs_completion_month, facts.shs_completion_year) },
      { label: 'SHS strand / track', value: facts.strand },
    ].filter((row) => row.value);
  });
</script>

{#if rows.length}
  <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2" aria-label="Recorded education details">
    {#each rows as row (row.label)}
      <div class="min-w-0">
        <dt class="text-xs font-medium text-muted-foreground">{row.label}</dt>
        <dd class="mt-0.5 whitespace-pre-wrap break-words text-sm text-foreground">{row.value}</dd>
      </div>
    {/each}
  </dl>
{:else}
  <p class="text-sm text-muted-foreground">School details not recorded.</p>
{/if}
