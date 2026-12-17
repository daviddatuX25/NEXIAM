<script>
    import ApplicantLayout from '@/Pages/Applicant/ApplicantLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import IntakeCorrectionFields from '@/Pages/Admission/IntakeCorrectionFields.svelte';
    import { Button } from '@/Components/ui/button';
    import { Link, useForm } from '@inertiajs/svelte';
    import { ArrowLeft } from 'lucide-svelte';
    import { displayApplicationNumber } from '@/lib/application-number';

    let {
        page_state = 'ready',
        mode = 'resubmit',
        attempt,
        programs = [],
        intake_suggestions = { schools: [], shs: [], programs: [] },
        education_catalogs = {
            enabled: false,
            schools: [],
            strands: [],
            previous_courses: [],
        },
        education_catalog_options_url = '/apply/education-options',
        school_suggestions_url = '/apply/school-suggestions',
        school_suggestions_next_cursor = null,
    } = $props();

    const isAmend = $derived(mode === 'amend');

    const form = useForm({
        expected_version: attempt.version,
        applicant_type: attempt.applicant_type ?? 'new',
        identity_first_name: attempt.identity?.first_name ?? '',
        identity_middle_name: attempt.identity?.middle_name ?? '',
        identity_last_name: attempt.identity?.last_name ?? '',
        identity_suffix: attempt.identity?.suffix ?? '',
        identity_sex: attempt.identity?.sex ?? 'male',
        identity_email: attempt.identity?.email ?? attempt.contact_email ?? '',
        identity_phone: attempt.identity?.phone ?? attempt.contact_phone ?? '',
        contact_email: attempt.contact_email ?? '',
        contact_phone: attempt.contact_phone ?? '',
        program_preference_1_code: attempt.program_preference_1_code ?? '',
        program_preference_2_code: attempt.program_preference_2_code ?? '',
        lrn: attempt.lrn ?? '',
        place_of_birth: attempt.place_of_birth ?? '',
        citizenship: attempt.citizenship ?? '',
        religion: attempt.religion ?? '',
        campus_preference_1: attempt.campus_preference_1 ?? 'Tagudin',
        campus_preference_2: attempt.campus_preference_2 ?? '',
        address_line: attempt.address_line ?? '',
        city: attempt.city ?? '',
        province: attempt.province ?? '',
        zip_code: attempt.zip_code ?? '',
        last_school_enrolled: attempt.last_school_enrolled ?? '',
        strand: attempt.strand ?? '',
        education_catalog_entry_id: attempt.education_catalog_entry_id ?? null,
        education_catalog_entry_version:
            attempt.education_catalog_entry_version ?? null,
        education_catalog_choice: attempt.education_catalog_choice ?? null,
        shs_completion_status: attempt.shs_completion_status ?? '',
        shs_school_address: attempt.shs_school_address ?? '',
        shs_completion_month: attempt.shs_completion_month ?? '',
        shs_completion_year: attempt.shs_completion_year ?? '',
        prior_school_address: attempt.prior_school_address ?? '',
        prior_attended_month: attempt.prior_attended_month ?? '',
        prior_attended_year: attempt.prior_attended_year ?? '',
        als_provider_name: attempt.als_provider_name ?? '',
        als_provider_address: attempt.als_provider_address ?? '',
        als_completion_month: attempt.als_completion_month ?? '',
        als_completion_year: attempt.als_completion_year ?? '',
        indigenous_peoples_status: attempt.indigenous_peoples_status ?? '',
        cultural_minority_group: attempt.cultural_minority_group ?? '',
        pwd_status: attempt.pwd_status ?? '',
        solo_parent_status: attempt.solo_parent_status ?? '',
        four_ps_status: attempt.four_ps_status ?? '',
        resubmission_notes: '',
    });

    function submit() {
        form.expected_version = attempt.version;
        form.transform((data) => {
            const {
                education_catalog_entry_id,
                education_catalog_entry_version,
                education_catalog_choice,
                ...payload
            } = data;
            return education_catalog_choice
                ? {
                      ...payload,
                      education_catalog_entry_id,
                      education_catalog_entry_version,
                      education_catalog_choice,
                  }
                : payload;
        }).post(`/applicant/applications/${attempt.id}/correct`);
    }
</script>

<svelte:head>
    <title
        >{isAmend ? 'Update details' : 'Correct application'} · {displayApplicationNumber(attempt.reference_code)}</title
    >
</svelte:head>

<ApplicantLayout title={isAmend ? 'Update details' : 'Correct application'}>
    <div class="space-y-6" data-xiam-surface="page:Applicant/Correction">
        <PageHeaderBar tourKey="page:Applicant/Correction">
            {#snippet title()}
                <h1
                    class="text-foreground text-2xl font-semibold tracking-tight sm:text-3xl"
                    data-tour="applicant-correction-overview"
                    data-tour-spotlight
                >
                    {isAmend ? 'Update my details' : 'Respond to correction request'}
                </h1>
            {/snippet}
        </PageHeaderBar>
        <div class="mx-auto max-w-2xl space-y-6">
        <div class="space-y-2" data-tour="correction-instructions" data-tour-spotlight>
            <Link
                href="/applicant/portal"
                class="text-muted-foreground hover:text-foreground inline-flex items-center gap-1 text-sm"
            >
                <ArrowLeft class="size-4" />
                Back to portal
            </Link>
            <p class="text-muted-foreground text-sm">
                Application No. <span class="font-mono">{displayApplicationNumber(attempt.reference_code)}</span
                >.
                {#if isAmend}
                    Fix a typo or contact detail while your application is still
                    pending. This stays in review — no loud status change.
                {:else}
                    Update the fields the registrar asked for, then resubmit for
                    review.
                {/if}
            </p>
        </div>

        {#if !isAmend && attempt.correction_notes}
            <p
                class="border-border bg-muted/30 rounded-lg border px-3 py-2 text-sm"
            >
                Registrar request: {attempt.correction_notes}
            </p>
        {/if}

        <form
            data-walkthrough-dirty={form.isDirty ? 'true' : 'false'}
            class="space-y-6"
            onsubmit={(e) => {
                e.preventDefault();
                submit();
            }}
        >
            <div data-tour="correction-form-fields" data-tour-spotlight>
            <IntakeCorrectionFields
                {form}
                {programs}
                {education_catalog_options_url}
                education_catalog_snapshot={attempt.education_catalog_snapshot ??
                    null}
                allowUnchangedLegacyEducation={true}
                {school_suggestions_url}
                {school_suggestions_next_cursor}
                {intake_suggestions}
                identity={attempt.identity}
                {education_catalogs}
                identityEditable={true}
                birthdateEditable={false}
                requiredEducation={false}
                showResubmissionNotes={!isAmend}
            />
            </div>

            {#if form.errors.version}
                <p class="text-destructive text-sm">{form.errors.version}</p>
            {/if}

            <div class="flex flex-wrap gap-2" data-tour="correction-actions" data-tour-spotlight>
                <Button
                    type="submit"
                    class="min-h-11"
                    disabled={form.processing}
                >
                    {isAmend ? 'Save details' : 'Resubmit for review'}
                </Button>
                <Link href="/applicant/portal">
                    <Button type="button" variant="outline" class="min-h-11"
                        >Cancel</Button
                    >
                </Link>
            </div>
        </form>
        </div>
    </div>
</ApplicantLayout>
