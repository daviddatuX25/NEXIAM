<script>
    /**
     * P-REG-03 — Registrar Edit Application.
     * Legacy mimic: Admin/Applications/Edit.svelte
     * Allows registrar to update applicant details according to the current stage:
     * - Pending / Needs correction: in-office correction via POST /admissions/{id}/correct
     * - Accepted: authorized amendment via POST /admissions/{id}/authorize-amendment
     */
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import IntakeCorrectionFields from '@/Pages/Admission/IntakeCorrectionFields.svelte';
    import { Badge } from '@/Components/ui/badge';
    import { Button, buttonVariants } from '@/Components/ui/button';
    import { Label } from '@/Components/ui/label';
    import { Textarea } from '@/Components/ui/textarea';
    import * as Card from '@/Components/ui/card';
    import { Link, useForm } from '@inertiajs/svelte';
    import ReasonSuggestionChips from '@/Components/kit/ReasonSuggestionChips.svelte';
    import { formatEnumLabel } from '@/lib/date-utils.js';
    import { displayApplicationNumber } from '@/lib/application-number';
    import { ADMISSION_AMENDMENT_SUGGESTIONS } from '@/lib/reason-suggestions.js';
    import {
        FileEdit,
        ArrowLeft,
        CheckCircle2,
        ShieldAlert,
    } from 'lucide-svelte';

    let {
        page_state = 'ready',
        attempt,
        programs = [],
        expected_version = 1,
        capabilities = { accept: false, correct: false },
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

    const isAccepted = $derived(attempt.status === 'accepted');
    const isNeedsCorrection = $derived(attempt.status === 'needs_correction');
    const isPending = $derived(attempt.status === 'pending');

    function statusTone(status) {
        if (status === 'accepted') return 'success';
        if (status === 'pending' || status === 'needs_correction')
            return 'warning';
        return 'muted';
    }
    const form = useForm({
        expected_version: expected_version ?? attempt.version ?? 1,
        identity_first_name: attempt.identity?.first_name ?? '',
        identity_middle_name: attempt.identity?.middle_name ?? '',
        identity_last_name: attempt.identity?.last_name ?? '',
        identity_suffix: attempt.identity?.suffix ?? '',
        identity_birthdate: attempt.identity?.birthdate ?? '',
        identity_sex: attempt.identity?.sex ?? 'male',
        identity_email: attempt.identity?.email ?? '',
        identity_phone: attempt.identity?.phone ?? '',
        preferred_program_code: attempt.preferred_program_code ?? '',
        program_preference_1_code:
            attempt.program_preferences?.[0] ??
            attempt.program_preference_1_code ??
            attempt.preferred_program_code ??
            '',
        program_preference_2_code:
            attempt.program_preferences?.[1] ??
            attempt.program_preference_2_code ??
            '',
        lrn: attempt.lrn ?? '',
        place_of_birth: attempt.place_of_birth ?? '',
        citizenship: attempt.citizenship ?? '',
        religion: attempt.religion ?? '',
        campus_preference_1: attempt.campus_preference_1 ?? 'Tagudin',
        campus_preference_2: attempt.campus_preference_2 ?? '',
        contact_email: attempt.contact_email ?? attempt.identity?.email ?? '',
        contact_phone: attempt.contact_phone ?? attempt.identity?.phone ?? '',
        applicant_type: attempt.applicant_type ?? 'new',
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
        address_line: attempt.address?.line ?? attempt.address_line ?? '',
        city: attempt.address?.city ?? attempt.city ?? '',
        province: attempt.address?.province ?? attempt.province ?? '',
        zip_code: attempt.address?.zip_code ?? attempt.zip_code ?? '',
        indigenous_peoples_status:
            attempt.indigenous_peoples_status ??
            attempt.declarations?.indigenous_peoples_status ??
            '',
        cultural_minority_group:
            attempt.cultural_minority_group ??
            attempt.declarations?.cultural_minority_group ??
            '',
        pwd_status:
            attempt.pwd_status ?? attempt.declarations?.pwd_status ?? '',
        solo_parent_status:
            attempt.solo_parent_status ??
            attempt.declarations?.solo_parent_status ??
            '',
        four_ps_status:
            attempt.four_ps_status ??
            attempt.declarations?.four_ps_status ??
            '',
        correction_notes: attempt.correction_notes ?? '',
        amendment_reason: '',
    });

    function submit(event) {
        event.preventDefault();

        if (isAccepted) {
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
                          reason: payload.amendment_reason,
                      }
                    : { ...payload, reason: payload.amendment_reason };
            }).post(`/admissions/${attempt.id}/authorize-amendment`);
        } else {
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
            }).post(`/admissions/${attempt.id}/correct`);
        }
    }

    const breadcrumbs = [
        { label: 'Admissions', href: '/admissions' },
        { label: displayApplicationNumber(attempt.reference_code), href: `/admissions/${attempt.id}` },
        { label: 'Edit' },
    ];
</script>

<svelte:head>
    <title>Edit {displayApplicationNumber(attempt.reference_code)} · Admissions · NEXIAM</title>
</svelte:head>

<StaffLayout {breadcrumbs}>
    <div class="mx-auto max-w-4xl space-y-6 pb-16" data-xiam-surface="page:Admission/Edit">
        <PageHeaderBar
            title="Edit Application · {displayApplicationNumber(attempt.reference_code)}"
            subtitle="Update applicant credentials, program preferences, and contact details."
            tourKey="page:Admission/Edit"
        >
            {#snippet actions()}
                <Link
                    href={`/admissions/${attempt.id}`}
                    class={buttonVariants({ variant: 'outline' }) +
                        ' min-h-[44px] gap-2'}
                >
                    <ArrowLeft class="size-4" />
                    Back to detail
                </Link>
            {/snippet}
        </PageHeaderBar>

        <!-- Status Context Banner -->
        <div
            class="border-border bg-card flex flex-wrap items-center justify-between gap-4 rounded-xl border p-4 shadow-sm"
            data-tour="admission-edit-status-banner"
            data-tour-spotlight
        >
            <div class="space-y-0.5">
                <div class="flex items-center gap-2">
                    <span class="text-foreground text-sm font-semibold"
                        >Application: {displayApplicationNumber(attempt.reference_code)}</span
                    >
                    <Badge
                        appearance="status"
                        variant={statusTone(attempt.status)}
                    >
                        {formatEnumLabel(attempt.status)}
                    </Badge>
                </div>
                <p class="text-muted-foreground text-xs">
                    Applicant: <strong class="text-foreground"
                        >{attempt.identity?.first_name}
                        {attempt.identity?.last_name}</strong
                    >
                    · Version: <span class="font-mono">{expected_version}</span>
                </p>
            </div>
            <span class="text-muted-foreground font-mono text-xs"
                >ID: #{attempt.id}</span
            >
        </div>

        {#if isAccepted}
            <div
                class="border-warning/30 bg-warning/5 text-foreground flex items-start gap-3 rounded-xl border p-4 text-sm"
            >
                <ShieldAlert class="text-warning mt-0.5 size-5 shrink-0" />
                <div class="space-y-1">
                    <span class="text-foreground font-semibold"
                        >Post-Acceptance Authorized Amendment</span
                    >
                    <p class="text-muted-foreground text-xs leading-relaxed">
                        This application has already been accepted. Modifying
                        applicant facts maintains accepted eligibility and
                        existing examination appointments, but requires an
                        attributable authority reason for auditing.
                    </p>
                </div>
            </div>
        {:else if isNeedsCorrection}
            <div
                class="border-info/30 bg-info/5 text-foreground flex items-start gap-3 rounded-xl border p-4 text-sm"
            >
                <FileEdit class="text-info mt-0.5 size-5 shrink-0" />
                <div class="space-y-1">
                    <span class="text-foreground font-semibold"
                        >Office Correction for Pending Applicant Visit</span
                    >
                    <p class="text-muted-foreground text-xs leading-relaxed">
                        Office Correction for Pending Applicant Visit — Saving
                        records the office fix and returns this application to
                        pending review (ready for Accept) without requiring
                        portal resubmission.
                    </p>
                </div>
            </div>
        {:else if isPending}
            <div
                class="border-border bg-muted/30 text-foreground flex items-start gap-3 rounded-xl border p-4 text-sm"
            >
                <FileEdit class="text-primary mt-0.5 size-5 shrink-0" />
                <div class="space-y-1">
                    <span class="text-foreground font-semibold"
                        >In-place Correction While Pending</span
                    >
                    <p class="text-muted-foreground text-xs leading-relaxed">
                        In-place correction while pending — updates application
                        facts in place while keeping the application in the
                        review queue.
                    </p>
                </div>
            </div>
        {/if}

        <form onsubmit={submit} data-walkthrough-dirty={form.isDirty || form.processing ? 'true' : 'false'} class="space-y-6">
            <div data-tour="admission-edit-fields-card" data-tour-spotlight>
            <Card.Root>
                <Card.Header>
                    <Card.Title
                        class="flex items-center gap-2 text-lg font-semibold"
                    >
                        <FileEdit class="text-primary size-5" />
                        Application Fields
                    </Card.Title>
                    <Card.Description>
                        Edit program choices, academic history, and contact
                        details.
                    </Card.Description>
                </Card.Header>
                <Card.Content>
                    <IntakeCorrectionFields
                        {form}
                        {programs}
                        {intake_suggestions}
                        {education_catalogs}
                        {education_catalog_options_url}
                        {school_suggestions_url}
                        {school_suggestions_next_cursor}
                        education_catalog_snapshot={attempt.education_catalog_snapshot ??
                            null}
                        allowUnchangedLegacyEducation={true}
                        identity={attempt.identity}
                        identityEditable={true}
                        birthdateEditable={true}
                        requiredEducation={false}
                        showInternalNotes={!isAccepted}
                        idPrefix="edit-app"
                    />
                </Card.Content>
            </Card.Root>
            </div>

            {#if isAccepted}
                <Card.Root class="border-warning/30">
                    <Card.Header>
                        <Card.Title
                            class="text-foreground text-base font-semibold"
                            >Authority Reason for Amendment</Card.Title
                        >
                        <Card.Description>
                            State the administrative justification for modifying
                            an already-accepted application.
                        </Card.Description>
                    </Card.Header>
                    <Card.Content class="space-y-2">
                        <Label for="amendment_reason"
                            >Reason for amendment *</Label
                        >
                        <Textarea
                            id="amendment_reason"
                            bind:value={form.amendment_reason}
                            placeholder="e.g. Corrected school address per official Form 138 submission."
                            rows={3}
                            required
                        />
                        <ReasonSuggestionChips
                            suggestions={ADMISSION_AMENDMENT_SUGGESTIONS}
                            bind:value={form.amendment_reason}
                            maxlength={2000}
                        />
                        {#if form.errors.reason || form.errors.amendment_reason}
                            <p class="text-destructive text-sm">
                                {form.errors.reason ||
                                    form.errors.amendment_reason}
                            </p>
                        {/if}
                    </Card.Content>
                </Card.Root>
            {/if}

            {#if form.errors.version}
                <p class="text-destructive text-sm">{form.errors.version}</p>
            {/if}

            <div class="flex items-center justify-end gap-3 pt-2" data-tour="admission-edit-submit-bar" data-tour-spotlight>
                <Link
                    href={`/admissions/${attempt.id}`}
                    class={buttonVariants({ variant: 'outline' }) +
                        ' min-h-[44px]'}>Cancel</Link
                >
                <Button
                    type="submit"
                    class="min-h-[44px] min-w-36 gap-2"
                    disabled={form.processing ||
                        (isAccepted && !form.amendment_reason.trim())}
                >
                    <CheckCircle2 class="size-4" />
                    {form.processing
                        ? 'Saving…'
                        : isAccepted
                          ? 'Authorize amendment'
                          : 'Save changes'}
                </Button>
            </div>
        </form>
    </div>
</StaffLayout>
