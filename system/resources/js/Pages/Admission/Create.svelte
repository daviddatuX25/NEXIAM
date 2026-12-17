<script>
    /**
     * P-REG-01 — Registrar Create / Walk-in Application.
     * Aligned with public /apply form inputs (PSGC address selector, school/strand
     * reference suggestions, MM-DD-YYYY birthdate, draft persistence, conflict modal)
     * plus Application Stage & Initial Status with Immediate Walk-in document completion.
     */
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import IntakeCorrectionFields from '@/Pages/Admission/IntakeCorrectionFields.svelte';
    import ExistingApplicationConflictModal from '@/Components/Admission/ExistingApplicationConflictModal.svelte';
    import { usePersistentForm } from '@/lib/persistent-form.svelte';
    import { Button, buttonVariants } from '@/Components/ui/button';
    import { Badge } from '@/Components/ui/badge';
    import { Link } from '@inertiajs/svelte';
    import * as Card from '@/Components/ui/card';
    import {
        UserPlus,
        ArrowLeft,
        CheckCircle2,
        FileCheck2,
        FileText,
        Folder,
    } from 'lucide-svelte';

    let {
        page_state = 'ready',
        programs = [],
        requirements = [],
        can_verify_documents = true,
        application_conflict = null,
        cycle = null,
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

    let conflictModalOpen = $state(false);
    $effect(() => {
        if (application_conflict !== null) {
            conflictModalOpen = true;
        }
    });

    let birthdateFormatError = $state('');

    const persistentForm = usePersistentForm({
        formId: 'admission_create',
        getContext: () => ({
            cycle_id: cycle?.id ?? '',
        }),
        initialData: {
            first_name: '',
            middle_name: '',
            last_name: '',
            suffix: '',
            identity_first_name: '',
            identity_middle_name: '',
            identity_last_name: '',
            identity_suffix: '',
            birthdate: '',
            identity_birthdate: '',
            sex: '',
            identity_sex: '',
            applicant_type: 'new',
            last_school_enrolled: '',
            strand: '',
            education_catalog_entry_id: null,
            education_catalog_entry_version: null,
            education_catalog_choice: null,
            shs_completion_status: '',
            shs_school_address: '',
            shs_completion_month: '',
            shs_completion_year: '',
            prior_school_address: '',
            prior_attended_month: '',
            prior_attended_year: '',
            als_provider_name: '',
            als_provider_address: '',
            als_completion_month: '',
            als_completion_year: '',
            place_of_birth: '',
            citizenship: 'Filipino',
            religion: '',
            campus_preference_1: 'Tagudin',
            campus_preference_2: '',
            contact_email: '',
            identity_email: '',
            contact_phone: '',
            address_line: '',
            city: '',
            province: '',
            zip_code: '',
            program_preference_1_code: '',
            program_preference_2_code: '',
            status: 'accepted',
            complete_documents: true,
            verified_requirement_ids: [],
            correction_notes: '',
            indigenous_peoples_status: '',
            cultural_minority_group: '',
            pwd_status: '',
            solo_parent_status: '',
            four_ps_status: '',
        },
        excludeKeys: [
            'indigenous_peoples_status',
            'cultural_minority_group',
            'pwd_status',
            'solo_parent_status',
            'four_ps_status',
            'program_preference_3_code',
        ],
    });
    const { form } = persistentForm;

    const targetTrack = $derived(
        form.applicant_type === 'transferee' ? 'transferee' : 'freshman',
    );
    const applicableRequirements = $derived(
        (requirements ?? []).filter(
            (req) =>
                req.applicant_track === 'all' ||
                req.applicant_track === targetTrack,
        ),
    );

    // Prune any selected requirement IDs that do not belong to the active track
    $effect(() => {
        const validIds = new Set(
            applicableRequirements.map((r) => Number(r.id)),
        );
        const current = Array.isArray(form.verified_requirement_ids)
            ? form.verified_requirement_ids
            : [];
        const filtered = current.filter((id) => validIds.has(Number(id)));
        if (filtered.length !== current.length) {
            form.verified_requirement_ids = filtered;
        }
    });

    function toggleRequirement(requirementId, checked) {
        const id = Number(requirementId);
        const current = Array.isArray(form.verified_requirement_ids)
            ? form.verified_requirement_ids.map(Number)
            : [];
        if (checked) {
            if (!current.includes(id)) {
                form.verified_requirement_ids = [...current, id];
            }
        } else {
            form.verified_requirement_ids = current.filter(
                (item) => item !== id,
            );
        }
    }

    function selectAllRequirements() {
        form.verified_requirement_ids = applicableRequirements.map((r) =>
            Number(r.id),
        );
    }

    function clearSelectedRequirements() {
        form.verified_requirement_ids = [];
    }

    // Synchronize identity fields with top-level StoreAdminAdmissionRequest fields
    $effect(() => {
        form.first_name = form.identity_first_name || '';
        form.last_name = form.identity_last_name || '';
        form.middle_name = form.identity_middle_name || '';
        form.suffix = form.identity_suffix || '';
        form.birthdate = form.identity_birthdate || '';
        form.sex = form.identity_sex || '';
    });

    function submit(event) {
        event.preventDefault();

        form.first_name = form.identity_first_name || form.first_name;
        form.last_name = form.identity_last_name || form.last_name;
        form.middle_name = form.identity_middle_name || form.middle_name;
        form.suffix = form.identity_suffix || form.suffix;
        form.birthdate = form.identity_birthdate || form.birthdate;
        form.sex = form.identity_sex || form.sex;
        form.contact_email = form.contact_email || form.identity_email;

        if (!form.birthdate) {
            birthdateFormatError = 'Enter a valid birthdate as MM-DD-YYYY.';
            return;
        }

        birthdateFormatError = '';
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
        }).post('/admissions');
    }

    const breadcrumbs = [
        { label: 'Admissions', href: '/admissions' },
        { label: 'New application' },
    ];
</script>

<svelte:head>
    <title>New application · Admissions · NEXIAM</title>
</svelte:head>

<StaffLayout {breadcrumbs}>
    <div class="mx-auto max-w-4xl space-y-6 pb-16" data-xiam-surface="page:Admission/Create">
        <PageHeaderBar
            title="New Application"
            description="Register an in-person walk-in applicant directly into the active academic cycle."
            tourKey="page:Admission/Create"
        >
            {#snippet actions()}
                <Link
                    href="/admissions"
                    class={buttonVariants({ variant: 'outline' }) +
                        ' min-h-[44px] gap-2'}
                >
                    <ArrowLeft class="size-4" />
                    Back to list
                </Link>
            {/snippet}
        </PageHeaderBar>

        {#if cycle}
            <div
                class="border-primary/20 bg-primary/5 text-foreground flex items-center justify-between rounded-lg border p-4 text-sm"
            >
                <div>
                    <span class="text-primary font-semibold"
                        >Active Academic Cycle:</span
                    >
                    <span class="ml-1.5"
                        >{cycle.name} ({cycle.school_year}
                        {cycle.semester})</span
                    >
                </div>
                <span
                    class="text-muted-foreground font-mono text-xs font-medium tracking-wider uppercase"
                    >Cycle {cycle.code}</span
                >
            </div>
        {/if}

        {#if application_conflict}
            <div
                class="border-destructive/40 bg-destructive/5 text-destructive flex flex-col gap-2 rounded-md border p-3 text-sm sm:flex-row sm:items-center sm:justify-between"
            >
                <span>
                    {form.errors.first_name ??
                        'An application for this person already exists for the current admission period.'}
                </span>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="border-destructive/30 text-destructive hover:bg-destructive/10 min-h-[44px] w-fit shrink-0"
                    onclick={() => (conflictModalOpen = true)}
                >
                    View Details
                </Button>
            </div>
        {/if}

        <form onsubmit={submit} data-walkthrough-dirty={form.isDirty || persistentForm.isRestored ? 'true' : 'false'} class="space-y-6" novalidate>
            {#if persistentForm.isRestored}
                <div
                    class="border-primary/20 bg-primary/5 text-primary flex items-center justify-between rounded-lg border px-4 py-2.5 text-xs"
                >
                    <span
                        >Draft restored from your recent session in this browser
                        tab.</span
                    >
                    <button
                        type="button"
                        onclick={() => {
                            persistentForm.clearSavedDraft();
                            form.reset();
                            birthdateFormatError = '';
                        }}
                        class="hover:text-primary/80 min-h-[44px] font-medium underline"
                    >
                        Start over
                    </button>
                </div>
            {/if}

            <div data-tour="admission-create-details-card" data-tour-spotlight>
            <Card.Root>
                <Card.Header>
                    <Card.Title
                        class="flex items-center gap-2 text-lg font-semibold"
                    >
                        <UserPlus class="text-primary size-5" />
                        Application Details
                    </Card.Title>
                    <Card.Description>
                        Enter applicant identity, academic background, contact
                        info, and program preferences.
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
                        identityEditable={true}
                        birthdateEditable={true}
                        allowManualAddress={false}
                        requiredEducation={true}
                        showInternalNotes={true}
                        idPrefix="create-app"
                        bind:birthdateFormatError
                    />
                </Card.Content>
            </Card.Root>
            </div>

            <div data-tour="admission-create-stage-card" data-tour-spotlight>
            <Card.Root>
                <Card.Header>
                    <Card.Title class="text-base font-semibold"
                        >Application Stage & Initial Status</Card.Title
                    >
                    <Card.Description>
                        Determine whether this walk-in application enters the
                        standard review queue or is accepted immediately.
                    </Card.Description>
                </Card.Header>
                <Card.Content class="space-y-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label
                            class="flex cursor-pointer items-start gap-3 rounded-lg border p-4 transition-colors {form.status ===
                            'pending'
                                ? 'border-primary bg-primary/5'
                                : 'border-border hover:bg-muted/50'}"
                        >
                            <input
                                type="radio"
                                name="status"
                                value="pending"
                                bind:group={form.status}
                                class="text-primary focus:ring-primary mt-1"
                            />
                            <div class="space-y-1">
                                <span class="text-foreground font-medium"
                                    >Pending (Review Queue)</span
                                >
                                <p
                                    class="text-muted-foreground text-xs leading-relaxed"
                                >
                                    Enters the admissions queue for standard
                                    credential review, document verification,
                                    and scheduling.
                                </p>
                            </div>
                        </label>

                        <label
                            class="flex cursor-pointer items-start gap-3 rounded-lg border p-4 transition-colors {form.status ===
                            'accepted'
                                ? 'border-primary bg-primary/5'
                                : 'border-border hover:bg-muted/50'}"
                        >
                            <input
                                type="radio"
                                name="status"
                                value="accepted"
                                bind:group={form.status}
                                class="text-primary focus:ring-primary mt-1"
                            />
                            <div class="space-y-1">
                                <span class="text-foreground font-medium"
                                    >Immediate Walk-in Acceptance</span
                                >
                                <p
                                    class="text-muted-foreground text-xs leading-relaxed"
                                >
                                    Pre-verified credentials. Qualifies directly
                                    for exam slot booking and direct assessment.
                                </p>
                            </div>
                        </label>
                    </div>

                    {#if form.status === 'accepted' && can_verify_documents}
                        <div
                            class="border-primary/25 bg-primary/5 space-y-4 rounded-xl border p-4"
                            data-testid="walkin-document-verification"
                        >
                            <div class="flex items-start justify-between gap-4">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <FileCheck2
                                            class="text-primary size-4 shrink-0"
                                        />
                                        <label
                                            for="complete-documents-toggle"
                                            class="text-foreground cursor-pointer text-sm font-semibold"
                                        >
                                            Complete documents
                                        </label>
                                    </div>
                                    <p
                                        class="text-muted-foreground text-xs leading-relaxed"
                                    >
                                        Mark all document requirements for this
                                        applicant classification as verified
                                        upon creation. Turn off to select
                                        individual requirements.
                                    </p>
                                </div>
                                <button
                                    id="complete-documents-toggle"
                                    type="button"
                                    role="switch"
                                    aria-checked={form.complete_documents}
                                    aria-label="Complete documents"
                                    onclick={() =>
                                        (form.complete_documents =
                                            !form.complete_documents)}
                                    class="focus-visible:ring-ring relative inline-flex min-h-[44px] min-w-[44px] shrink-0 cursor-pointer items-center justify-center rounded-md focus-visible:ring-2 focus-visible:outline-none"
                                >
                                    <span
                                        aria-hidden="true"
                                        class="pointer-events-none inline-flex h-6 w-11 shrink-0 items-center rounded-full p-0.5 transition-colors {form.complete_documents
                                            ? 'bg-primary'
                                            : 'bg-muted-foreground'}"
                                    >
                                        <span
                                            class="bg-background pointer-events-none inline-block size-5 transform rounded-full shadow-sm transition-transform {form.complete_documents
                                                ? 'translate-x-5'
                                                : 'translate-x-0'}"
                                        ></span>
                                    </span>
                                </button>
                            </div>

                            {#if form.complete_documents}
                                <div
                                    class="border-primary/20 bg-background/80 text-muted-foreground flex items-center justify-between gap-2 rounded-lg border px-3.5 py-2.5 text-xs"
                                >
                                    <span>
                                        All <strong class="text-foreground"
                                            >{applicableRequirements.length}</strong
                                        >
                                        active document requirements for
                                        <strong class="text-foreground"
                                            >{form.applicant_type ===
                                            'transferee'
                                                ? 'Transferee'
                                                : 'New (Freshman)'}</strong
                                        >
                                        will be marked as verified.
                                    </span>
                                    <Badge
                                        appearance="status"
                                        variant="success"
                                    >
                                        All verified
                                    </Badge>
                                </div>
                            {:else}
                                <div
                                    class="border-border bg-background space-y-3 rounded-lg border p-3.5"
                                    data-testid="walkin-individual-requirements"
                                >
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-2"
                                    >
                                        <span
                                            class="text-foreground text-xs font-medium"
                                        >
                                            Select verified document
                                            requirements ({form
                                                .verified_requirement_ids
                                                .length} of {applicableRequirements.length})
                                        </span>
                                        {#if applicableRequirements.length > 0}
                                            <div
                                                class="flex items-center gap-2 text-xs"
                                            >
                                                <button
                                                    type="button"
                                                    onclick={selectAllRequirements}
                                                    class="text-primary min-h-[44px] font-medium hover:underline"
                                                >
                                                    Select all
                                                </button>
                                                <span
                                                    class="text-muted-foreground"
                                                    >·</span
                                                >
                                                <button
                                                    type="button"
                                                    onclick={clearSelectedRequirements}
                                                    class="text-muted-foreground hover:text-foreground min-h-[44px] font-medium hover:underline"
                                                >
                                                    Clear
                                                </button>
                                            </div>
                                        {/if}
                                    </div>

                                    {#if applicableRequirements.length === 0}
                                        <p
                                            class="text-muted-foreground py-2 text-xs"
                                        >
                                            No active document requirements
                                            configured for this applicant
                                            classification.
                                        </p>
                                    {:else}
                                        <div class="grid gap-2">
                                            {#each applicableRequirements as req (req.id)}
                                                {@const isChecked =
                                                    form.verified_requirement_ids.includes(
                                                        Number(req.id),
                                                    )}
                                                <label
                                                    class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border px-3 py-2.5 text-xs transition-colors sm:text-sm {isChecked
                                                        ? 'border-primary/40 bg-primary/5'
                                                        : 'border-border/70 hover:bg-muted/40'}"
                                                >
                                                    <div
                                                        class="flex min-w-0 items-center gap-2.5"
                                                    >
                                                        <input
                                                            type="checkbox"
                                                            checked={isChecked}
                                                            onchange={(e) =>
                                                                toggleRequirement(
                                                                    req.id,
                                                                    e
                                                                        .currentTarget
                                                                        .checked,
                                                                )}
                                                            class="border-border accent-primary size-4 shrink-0 rounded"
                                                        />
                                                        {#if req.item_kind === 'container'}
                                                            <Folder
                                                                class="size-4 shrink-0 text-amber-500"
                                                            />
                                                        {:else}
                                                            <FileText
                                                                class="text-primary size-4 shrink-0"
                                                            />
                                                        {/if}
                                                        <span
                                                            class="text-foreground truncate font-medium"
                                                        >
                                                            {req.label}
                                                        </span>
                                                    </div>
                                                    <span
                                                        class="bg-muted text-muted-foreground shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-medium"
                                                    >
                                                        {req.is_mandatory
                                                            ? 'Required'
                                                            : 'Optional'}
                                                    </span>
                                                </label>
                                            {/each}
                                        </div>
                                    {/if}
                                </div>
                            {/if}
                        </div>
                    {/if}

                    {#if form.errors.status}
                        <p class="text-destructive text-sm">
                            {form.errors.status}
                        </p>
                    {/if}
                </Card.Content>
            </Card.Root>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2" data-tour="admission-create-submit-bar" data-tour-spotlight>
                <Link
                    href="/admissions"
                    class={buttonVariants({ variant: 'outline' }) +
                        ' min-h-[44px]'}>Cancel</Link
                >
                <Button
                    type="submit"
                    class="min-h-[44px] min-w-36 gap-2"
                    disabled={form.processing}
                >
                    <CheckCircle2 class="size-4" />
                    {form.processing ? 'Creating…' : 'Create application'}
                </Button>
            </div>
        </form>
    </div>

    <ExistingApplicationConflictModal
        bind:open={conflictModalOpen}
        conflict={application_conflict}
        mode="staff"
        onClose={() => (conflictModalOpen = false)}
    />
</StaffLayout>
