<script>
    /**
     * Shared application field groups for Registrar New Application, Edit Application,
     * and Applicant Correction. Mirrors public Apply.svelte section order, labels,
     * reference suggestions, MM-DD-YYYY birthdate input, and PSGC address selector.
     */
    import { Input } from '@/Components/ui/input';
    import { Label } from '@/Components/ui/label';
    import { Textarea } from '@/Components/ui/textarea';
    import ApplicantBirthdateInput from '@/Components/ApplicantBirthdateInput.svelte';
    import ApplicantIntakeSuggestionInput from '@/Components/ApplicantIntakeSuggestionInput.svelte';
    import MaintainedEducationChoice from '@/Components/MaintainedEducationChoice.svelte';
    import SchoolAddressInput from '@/Components/SchoolAddressInput.svelte';
    import PhilippineAddressSelector from '@/Components/PhilippineAddressSelector.svelte';
    import PlaceOfBirthSelector from '@/Components/PlaceOfBirthSelector.svelte';
    import ReasonSuggestionChips from '@/Components/kit/ReasonSuggestionChips.svelte';
    import ApplicantStatusDeclarationsSection from '@/Components/Admission/ApplicantStatusDeclarationsSection.svelte';
    import {
        formatIsoBirthdate,
        parseMmDdYyyyBirthdate,
    } from '@/lib/applicant-birthdate';
    import {
        ADMISSION_APPLICANT_RESUBMISSION_SUGGESTIONS,
        ADMISSION_STAFF_CORRECTION_NOTE_SUGGESTIONS,
    } from '@/lib/reason-suggestions.js';

    let {
        form,
        programs = [],
        intake_suggestions = {
            schools: [],
            shs: [],
            programs: [],
            cultural_groups: [],
        },
        identity = null,
        education_catalogs = {
            enabled: false,
            schools: [],
            strands: [],
            previous_courses: [],
        },
        education_catalog_options_url = '/apply/education-options',
        school_suggestions_url = '/apply/school-suggestions',
        school_suggestions_next_cursor = null,
        education_catalog_snapshot = null,
        allowUnchangedLegacyEducation = false,
        identityEditable = false,
        birthdateEditable = true,
        allowManualAddress = true,
        requiredEducation: newIntake = false,
        showInternalNotes = false,
        showResubmissionNotes = false,
        idPrefix = 'application',
        birthdateFormatError = $bindable(''),
    } = $props();
    const catalogEnabled = $derived(education_catalogs?.enabled === true);
    const schoolSuggestions = $derived(intake_suggestions.schools);
    const catalogIdentityError = $derived(
        form.errors?.education_catalog_entry_id ??
            form.errors?.education_catalog_entry_version ??
            form.errors?.education_catalog_choice ??
            form.errors?.strand,
    );
    const originalTrack = form.applicant_type;
    const originalCatalogChoice = form.education_catalog_choice;
    const catalogIdentityRequired = $derived(
        !allowUnchangedLegacyEducation ||
            form.applicant_type !== originalTrack ||
            originalCatalogChoice !== null,
    );
    const originalEducation = Object.fromEntries(
        [
            'last_school_enrolled',
            'strand',
            'shs_completion_status',
            'shs_school_address',
            'shs_completion_month',
            'shs_completion_year',
            'prior_school_address',
            'prior_attended_month',
            'prior_attended_year',
            'als_provider_name',
            'als_provider_address',
            'als_completion_month',
            'als_completion_year',
        ].map((field) => [field, form[field]]),
    );
    const educationEdited = $derived(
        form.applicant_type !== originalTrack ||
            Object.keys(originalEducation).some(
                (field) =>
                    String(form[field] ?? '').trim() !==
                    String(originalEducation[field] ?? '').trim(),
            ),
    );
    const requiredEducation = $derived(newIntake || educationEdited);
    const initialCoreFacts = {
        citizenship: form.citizenship,
        place_of_birth: form.place_of_birth,
    };
    function requiredCore(field) {
        return (
            newIntake ||
            String(form[field] ?? '').trim() !==
                String(initialCoreFacts[field] ?? '').trim()
        );
    }

    function initialBirthdateDisplay() {
        const raw =
            form.identity_birthdate ||
            form.birthdate ||
            identity?.birthdate ||
            '';
        return formatIsoBirthdate(raw) ?? raw;
    }

    let birthdateInput = $state(initialBirthdateDisplay());

    $effect(() => {
        const externalIso = form.identity_birthdate || form.birthdate || '';
        if (!externalIso && parseMmDdYyyyBirthdate(birthdateInput)) {
            birthdateInput = '';
            return;
        }
        const formatted = formatIsoBirthdate(externalIso);
        if (
            formatted &&
            birthdateInput !== formatted &&
            parseMmDdYyyyBirthdate(birthdateInput) !== externalIso
        ) {
            birthdateInput = formatted;
        }
    });

    function handleBirthdateInput() {
        birthdateFormatError = '';
        form.clearErrors?.('birthdate', 'identity_birthdate');
        const parsed =
            parseMmDdYyyyBirthdate(birthdateInput) ??
            (/^\d{4}-\d{2}-\d{2}$/.test(birthdateInput) ? birthdateInput : '');
        form.identity_birthdate = parsed;
        if ('birthdate' in form) {
            form.birthdate = parsed;
        }
    }

    $effect(() => {
        if (identityEditable && form.contact_email !== undefined) {
            form.identity_email = form.contact_email;
            if ('email' in form) {
                form.email = form.contact_email;
            }
        }
    });

    $effect(() => {
        if (
            identityEditable &&
            form.identity_sex !== undefined &&
            'sex' in form
        ) {
            form.sex = form.identity_sex;
        }
    });

    const suggestionHelperText =
        'Optional: choose a suggestion or enter your own.';
    function clearEducationCatalogIdentity() {
        form.education_catalog_entry_id = null;
        form.education_catalog_entry_version = null;
        form.education_catalog_choice = null;
    }

    const recordedPreferenceCodes = $derived(
        [form.program_preference_1_code, form.program_preference_2_code].filter(
            Boolean,
        ),
    );

    const unavailablePreferenceCodes = $derived(
        recordedPreferenceCodes.filter(
            (code) => !programs.some((program) => program.code === code),
        ),
    );

    const optionsFor2 = $derived(
        programs.filter((p) => p.code !== form.program_preference_1_code),
    );

    $effect(() => {
        if (
            form.program_preference_2_code &&
            form.program_preference_2_code === form.program_preference_1_code
        ) {
            form.program_preference_2_code = '';
        }
    });
</script>

<div class="space-y-8">
    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-foreground text-lg font-semibold tracking-tight">
                Personal information
            </h3>
            <span class="text-muted-foreground text-xs"
                >Official PSA records</span
            >
        </div>
        <div
            class="border-border/70 bg-muted/20 text-muted-foreground rounded-xl border p-3.5 text-xs leading-relaxed"
        >
            {#if identityEditable && birthdateEditable}
                Enter legal name, birthdate, and demographic information exactly
                as shown on the PSA birth certificate or official school
                documents for identity verification.
            {:else if identityEditable && !birthdateEditable}
                You may update your legal name and sex while your application is
                open for updates. Birthdate is part of your sign-in credential —
                contact the Registrar's Office if it needs correction.
            {:else}
                Legal name, birthdate, and sex are locked to the applicant
                identity record.
            {/if}
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-2">
                <Label for={`${idPrefix}-first_name`}>
                    First name <span class="text-destructive">*</span>
                </Label>
                {#if identityEditable}
                    <Input
                        id={`${idPrefix}-first_name`}
                        bind:value={form.identity_first_name}
                        required
                        class="min-h-11"
                    />
                {:else}
                    <Input
                        id={`${idPrefix}-first_name`}
                        value={identity?.first_name ?? ''}
                        disabled
                        class="min-h-11"
                    />
                {/if}
                {#if form.errors?.identity_first_name || form.errors?.first_name}
                    <p class="text-destructive text-sm">
                        {form.errors.identity_first_name ||
                            form.errors.first_name}
                    </p>
                {/if}
            </div>
            <div class="space-y-2">
                <Label for={`${idPrefix}-last_name`}>
                    Last name <span class="text-destructive">*</span>
                </Label>
                {#if identityEditable}
                    <Input
                        id={`${idPrefix}-last_name`}
                        bind:value={form.identity_last_name}
                        required
                        class="min-h-11"
                    />
                {:else}
                    <Input
                        id={`${idPrefix}-last_name`}
                        value={identity?.last_name ?? ''}
                        disabled
                        class="min-h-11"
                    />
                {/if}
                {#if form.errors?.identity_last_name || form.errors?.last_name}
                    <p class="text-destructive text-sm">
                        {form.errors.identity_last_name ||
                            form.errors.last_name}
                    </p>
                {/if}
            </div>
            <div class="space-y-2">
                <Label for={`${idPrefix}-middle_name`}>
                    Middle name <span class="text-muted-foreground font-normal"
                        >(optional)</span
                    >
                </Label>
                {#if identityEditable}
                    <Input
                        id={`${idPrefix}-middle_name`}
                        bind:value={form.identity_middle_name}
                        class="min-h-11"
                    />
                {:else}
                    <Input
                        id={`${idPrefix}-middle_name`}
                        value={identity?.middle_name ?? ''}
                        disabled
                        class="min-h-11"
                    />
                {/if}
                {#if form.errors?.identity_middle_name || form.errors?.middle_name}
                    <p class="text-destructive text-sm">
                        {form.errors.identity_middle_name ||
                            form.errors.middle_name}
                    </p>
                {/if}
            </div>
            <div class="space-y-2">
                <Label for={`${idPrefix}-suffix`}>
                    Suffix <span class="text-muted-foreground font-normal"
                        >(optional)</span
                    >
                </Label>
                {#if identityEditable}
                    <Input
                        id={`${idPrefix}-suffix`}
                        bind:value={form.identity_suffix}
                        class="min-h-11"
                        placeholder="Jr., III"
                    />
                {:else}
                    <Input
                        id={`${idPrefix}-suffix`}
                        value={identity?.suffix ?? ''}
                        disabled
                        class="min-h-11"
                    />
                {/if}
                {#if form.errors?.identity_suffix || form.errors?.suffix}
                    <p class="text-destructive text-sm">
                        {form.errors.identity_suffix || form.errors.suffix}
                    </p>
                {/if}
            </div>
            <div class="space-y-2">
                <Label for={`${idPrefix}-contact_email`}>
                    Email <span class="text-muted-foreground font-normal"
                        >(optional)</span
                    >
                </Label>
                <Input
                    id={`${idPrefix}-contact_email`}
                    type="email"
                    bind:value={form.contact_email}
                    class="min-h-11"
                />
                {#if form.errors?.contact_email || form.errors?.identity_email || form.errors?.email}
                    <p class="text-destructive text-sm">
                        {form.errors.contact_email ||
                            form.errors.identity_email ||
                            form.errors.email}
                    </p>
                {/if}
            </div>
            {#if identityEditable && birthdateEditable}
                <ApplicantBirthdateInput
                    id={`${idPrefix}-birthdate`}
                    bind:value={birthdateInput}
                    error={birthdateFormatError ||
                        form.errors?.identity_birthdate ||
                        form.errors?.birthdate}
                    oninput={handleBirthdateInput}
                />
            {:else}
                <div class="space-y-2">
                    <Label for={`${idPrefix}-birthdate`}>Birthdate</Label>
                    <Input
                        id={`${idPrefix}-birthdate`}
                        type="text"
                        value={formatIsoBirthdate(identity?.birthdate ?? '') ??
                            identity?.birthdate ??
                            ''}
                        disabled
                        class="min-h-11"
                    />
                    {#if form.errors?.identity_birthdate || form.errors?.birthdate}
                        <p class="text-destructive text-sm">
                            {form.errors.identity_birthdate ||
                                form.errors.birthdate}
                        </p>
                    {/if}
                </div>
            {/if}
            <div class="space-y-2">
                <Label for={`${idPrefix}-sex`}>
                    Sex <span class="text-destructive">*</span>
                </Label>
                {#if identityEditable}
                    <select
                        id={`${idPrefix}-sex`}
                        bind:value={form.identity_sex}
                        required
                        class="border-input bg-background flex min-h-11 w-full rounded-md border px-3 text-sm"
                    >
                        <option value="" disabled>Select</option>
                        <option value="female">Female</option>
                        <option value="male">Male</option>
                    </select>
                {:else}
                    <Input
                        id={`${idPrefix}-sex`}
                        value={identity?.sex === 'female'
                            ? 'Female'
                            : identity?.sex === 'male'
                              ? 'Male'
                              : (identity?.sex ?? '')}
                        disabled
                        class="min-h-11"
                    />
                {/if}
                {#if form.errors?.identity_sex || form.errors?.sex}
                    <p class="text-destructive text-sm">
                        {form.errors.identity_sex || form.errors.sex}
                    </p>
                {/if}
            </div>
            <div class="space-y-2">
                <Label for={`${idPrefix}-applicant_type`}>
                    Applicant classification <span class="text-destructive"
                        >*</span
                    >
                </Label>
                <select
                    id={`${idPrefix}-applicant_type`}
                    bind:value={form.applicant_type}
                    onchange={() => {
                        if (catalogEnabled) {
                            form.strand = '';
                            clearEducationCatalogIdentity();
                        }
                    }}
                    required
                    class="border-input bg-background flex min-h-11 w-full rounded-md border px-3 text-sm"
                >
                    <option value="new">New</option>
                    <option value="transferee">Transferee</option>
                    <option value="als">ALS passer</option>
                </select>
                {#if form.errors?.applicant_type}
                    <p class="text-destructive text-sm">
                        {form.errors.applicant_type}
                    </p>
                {/if}
            </div>
        </div>
    </section>

    <section class="space-y-4">
        <h3 class="text-foreground text-lg font-semibold tracking-tight">
            Academic background
        </h3>
        {#if form.applicant_type === 'new'}
            <div class="space-y-4">
                <div class="space-y-2">
                    <Label for={`${idPrefix}-shs-status`}
                        >SHS completion status{#if requiredEducation}
                            <span class="text-destructive">*</span>{/if}</Label
                    >
                    <select
                        id={`${idPrefix}-shs-status`}
                        bind:value={form.shs_completion_status}
                        required={requiredEducation}
                        class="border-input bg-background flex min-h-11 w-full rounded-md border px-3 text-sm"
                    >
                        <option value="">Select</option><option
                            value="currently_enrolled"
                            >Currently enrolled</option
                        ><option value="graduated">Graduated</option>
                    </select>
                    {#if form.errors?.shs_completion_status}<p
                            class="text-destructive text-sm"
                            role="alert"
                        >
                            {form.errors.shs_completion_status}
                        </p>{/if}
                </div>
                <div class="space-y-2">
                    <ApplicantIntakeSuggestionInput
                        id={`${idPrefix}-last_school`}
                        label="SHS school full name"
                        bind:value={form.last_school_enrolled}
                        suggestions={schoolSuggestions}
                        placeholder="Type a school name or acronym"
                        helperText="Write the full official school name. Do not abbreviate."
                        required={requiredEducation}
                        error={form.errors?.last_school_enrolled}
                        optionsUrl={school_suggestions_url}
                        initialNextCursor={school_suggestions_next_cursor}
                        onselect={(suggestion) => {
                            if (suggestion.address)
                                form.shs_school_address = suggestion.address;
                        }}
                    />
                </div>
                <SchoolAddressInput
                    id={`${idPrefix}-shs-address`}
                    label="SHS school address (optional)"
                    bind:value={form.shs_school_address}
                    required={false}
                    error={form.errors?.shs_school_address}
                    disabled={form.processing}
                />
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <Label for={`${idPrefix}-shs-month`}
                            >{form.shs_completion_status ===
                            'currently_enrolled'
                                ? 'Expected completion month'
                                : form.shs_completion_status === 'graduated'
                                  ? 'Actual completion month'
                                  : 'Completion month'}{#if requiredEducation}
                                <span class="text-destructive">*</span
                                >{/if}</Label
                        ><select
                            id={`${idPrefix}-shs-month`}
                            bind:value={form.shs_completion_month}
                            required={requiredEducation}
                            class="border-input bg-background flex min-h-11 w-full rounded-md border px-3 text-sm"
                            ><option value="">Month</option
                            >{#each Array.from({ length: 12 }, (_, i) => i + 1) as month}<option
                                    value={month}
                                    >{new Date(2000, month - 1).toLocaleString(
                                        'en',
                                        { month: 'long' },
                                    )}</option
                                >{/each}</select
                        >{#if form.errors?.shs_completion_month}<p
                                class="text-destructive text-sm"
                            >
                                {form.errors.shs_completion_month}
                            </p>{/if}
                    </div>
                    <div class="space-y-2">
                        <Label for={`${idPrefix}-shs-year`}
                            >{form.shs_completion_status ===
                            'currently_enrolled'
                                ? 'Expected completion year'
                                : form.shs_completion_status === 'graduated'
                                  ? 'Actual completion year'
                                  : 'Completion year'}{#if requiredEducation}
                                <span class="text-destructive">*</span
                                >{/if}</Label
                        ><Input
                            id={`${idPrefix}-shs-year`}
                            type="number"
                            min="1000"
                            max="9999"
                            bind:value={form.shs_completion_year}
                            required={requiredEducation}
                            class="min-h-11"
                        />{#if form.errors?.shs_completion_year}<p
                                class="text-destructive text-sm"
                            >
                                {form.errors.shs_completion_year}
                            </p>{/if}
                    </div>
                </div>
                <div class="space-y-2">
                    {#if catalogEnabled}
                        <MaintainedEducationChoice
                            id={`${idPrefix}-strand`}
                            label="SHS track / strand"
                            category="strands"
                            optionsUrl={education_catalog_options_url}
                            items={education_catalogs.strands}
                            initialSelected={education_catalogs.strands_selected ??
                                null}
                            snapshot={education_catalog_snapshot}
                            showRecordedValue={allowUnchangedLegacyEducation}
                            bind:value={form.strand}
                            bind:entryId={form.education_catalog_entry_id}
                            bind:entryVersion={
                                form.education_catalog_entry_version
                            }
                            bind:choice={form.education_catalog_choice}
                            required={requiredEducation ||
                                catalogIdentityRequired}
                            requiredSelection={catalogIdentityRequired}
                            error={catalogIdentityError}
                        />
                    {:else}
                        <ApplicantIntakeSuggestionInput
                            id={`${idPrefix}-strand`}
                            label="SHS strand / track"
                            bind:value={form.strand}
                            suggestions={intake_suggestions.shs}
                            placeholder="Type a name or acronym"
                            helperText={suggestionHelperText}
                            required={requiredEducation}
                            error={form.errors?.strand}
                        />
                    {/if}
                </div>
            </div>
        {:else if form.applicant_type === 'transferee'}
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-2 sm:col-span-2">
                    <ApplicantIntakeSuggestionInput
                        id={`${idPrefix}-last_school`}
                        label="Prior school full name"
                        bind:value={form.last_school_enrolled}
                        suggestions={schoolSuggestions}
                        optionsUrl={school_suggestions_url}
                        initialNextCursor={school_suggestions_next_cursor}
                        placeholder="Type a school name or acronym"
                        helperText="Write the full official school name. Do not abbreviate."
                        required={requiredEducation}
                        error={form.errors?.last_school_enrolled}
                        onselect={(suggestion) => {
                            if (suggestion.address)
                                form.prior_school_address = suggestion.address;
                        }}
                    />
                </div>
                <div class="sm:col-span-2">
                    <SchoolAddressInput
                        id={`${idPrefix}-prior-address`}
                        label="Prior school address (optional)"
                        bind:value={form.prior_school_address}
                        required={false}
                        error={form.errors?.prior_school_address}
                        disabled={form.processing}
                    />
                </div>
                <div class="space-y-2">
                    <Label for={`${idPrefix}-prior-month`}
                        >Last attended month{#if requiredEducation}
                            <span class="text-destructive">*</span>{/if}</Label
                    ><select
                        id={`${idPrefix}-prior-month`}
                        bind:value={form.prior_attended_month}
                        required={requiredEducation}
                        class="border-input bg-background flex min-h-11 w-full rounded-md border px-3 text-sm"
                        ><option value="">Month</option
                        >{#each Array.from({ length: 12 }, (_, i) => i + 1) as month}<option
                                value={month}
                                >{new Date(2000, month - 1).toLocaleString(
                                    'en',
                                    { month: 'long' },
                                )}</option
                            >{/each}</select
                    >{#if form.errors?.prior_attended_month}<p
                            class="text-destructive text-sm"
                        >
                            {form.errors.prior_attended_month}
                        </p>{/if}
                </div>
                <div class="space-y-2">
                    <Label for={`${idPrefix}-prior-year`}
                        >Last attended year{#if requiredEducation}
                            <span class="text-destructive">*</span>{/if}</Label
                    ><Input
                        id={`${idPrefix}-prior-year`}
                        type="number"
                        min="1000"
                        max="9999"
                        bind:value={form.prior_attended_year}
                        required={requiredEducation}
                        class="min-h-11"
                    />{#if form.errors?.prior_attended_year}<p
                            class="text-destructive text-sm"
                        >
                            {form.errors.prior_attended_year}
                        </p>{/if}
                </div>
                <div class="space-y-2 sm:col-span-2">
                    {#if catalogEnabled}
                        <MaintainedEducationChoice
                            id={`${idPrefix}-strand`}
                            label="Previous course"
                            category="previous_courses"
                            optionsUrl={education_catalog_options_url}
                            items={education_catalogs.previous_courses}
                            initialSelected={education_catalogs.previous_courses_selected ??
                                null}
                            initialNextCursor={education_catalogs.previous_courses_next_cursor ??
                                null}
                            initialDisciplines={education_catalogs.previous_courses_disciplines ??
                                []}
                            snapshot={education_catalog_snapshot}
                            showRecordedValue={allowUnchangedLegacyEducation}
                            bind:value={form.strand}
                            bind:entryId={form.education_catalog_entry_id}
                            bind:entryVersion={
                                form.education_catalog_entry_version
                            }
                            bind:choice={form.education_catalog_choice}
                            useAcronym={false}
                            allowOther
                            required={requiredEducation ||
                                catalogIdentityRequired}
                            requiredSelection={catalogIdentityRequired}
                            error={catalogIdentityError}
                        />
                    {:else}
                        <ApplicantIntakeSuggestionInput
                            id={`${idPrefix}-strand`}
                            label="Previous course"
                            bind:value={form.strand}
                            suggestions={intake_suggestions.programs}
                            placeholder="Type a course or program name"
                            helperText={suggestionHelperText}
                            required={requiredEducation}
                            error={form.errors?.strand}
                        />
                    {/if}
                </div>
            </div>
        {:else}
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-2 sm:col-span-2">
                    <Label for={`${idPrefix}-als-provider`}
                        >ALS provider / learning center{#if requiredEducation}
                            <span class="text-destructive">*</span>{/if}</Label
                    ><Input
                        id={`${idPrefix}-als-provider`}
                        bind:value={form.als_provider_name}
                        required={requiredEducation}
                        maxlength="255"
                        class="min-h-11"
                    />{#if form.errors?.als_provider_name}<p
                            class="text-destructive text-sm"
                        >
                            {form.errors.als_provider_name}
                        </p>{/if}
                </div>
                <div class="space-y-2 sm:col-span-2">
                    <Label for={`${idPrefix}-als-address`}
                        >ALS provider address{#if requiredEducation}
                            <span class="text-destructive">*</span>{/if}</Label
                    ><Input
                        id={`${idPrefix}-als-address`}
                        bind:value={form.als_provider_address}
                        required={requiredEducation}
                        maxlength="500"
                        class="min-h-11"
                    />{#if form.errors?.als_provider_address}<p
                            class="text-destructive text-sm"
                        >
                            {form.errors.als_provider_address}
                        </p>{/if}
                </div>
                <div class="space-y-2">
                    <Label for={`${idPrefix}-als-month`}
                        >Completion month{#if requiredEducation}
                            <span class="text-destructive">*</span>{/if}</Label
                    ><select
                        id={`${idPrefix}-als-month`}
                        bind:value={form.als_completion_month}
                        required={requiredEducation}
                        class="border-input bg-background flex min-h-11 w-full rounded-md border px-3 text-sm"
                        ><option value="">Month</option
                        >{#each Array.from({ length: 12 }, (_, i) => i + 1) as month}<option
                                value={month}
                                >{new Date(2000, month - 1).toLocaleString(
                                    'en',
                                    { month: 'long' },
                                )}</option
                            >{/each}</select
                    >{#if form.errors?.als_completion_month}<p
                            class="text-destructive text-sm"
                        >
                            {form.errors.als_completion_month}
                        </p>{/if}
                </div>
                <div class="space-y-2">
                    <Label for={`${idPrefix}-als-year`}
                        >Completion year{#if requiredEducation}
                            <span class="text-destructive">*</span>{/if}</Label
                    ><Input
                        id={`${idPrefix}-als-year`}
                        type="number"
                        min="1000"
                        max="9999"
                        bind:value={form.als_completion_year}
                        required={requiredEducation}
                        class="min-h-11"
                    />{#if form.errors?.als_completion_year}<p
                            class="text-destructive text-sm"
                        >
                            {form.errors.als_completion_year}
                        </p>{/if}
                </div>
            </div>
        {/if}
    </section>

    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-foreground text-lg font-semibold tracking-tight">
                Contact information
            </h3>
            <span class="text-muted-foreground text-xs">Optional</span>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-2 sm:col-span-2">
                <Label for={`${idPrefix}-phone`}>
                    Phone <span class="text-muted-foreground font-normal"
                        >(optional)</span
                    >
                </Label>
                <Input
                    id={`${idPrefix}-phone`}
                    type="tel"
                    bind:value={form.contact_phone}
                    class="min-h-11"
                    placeholder="e.g. 09171234567"
                />
                {#if form.errors?.contact_phone || form.errors?.phone}
                    <p class="text-destructive text-sm">
                        {form.errors.contact_phone || form.errors.phone}
                    </p>
                {/if}
            </div>
        </div>
        <PhilippineAddressSelector
            bind:address_line={form.address_line}
            bind:city={form.city}
            bind:province={form.province}
            bind:zip_code={form.zip_code}
            idPrefix="{idPrefix}-ph-addr"
            allowManual={allowManualAddress}
            errors={form.errors}
        />
    </section>

    <section class="space-y-4">
        <h3 class="text-foreground text-lg font-semibold tracking-tight">
            Official application details
        </h3>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-2">
                <Label for={`${idPrefix}-lrn`}
                    >Learner Reference Number (LRN)</Label
                ><Input
                    id={`${idPrefix}-lrn`}
                    bind:value={form.lrn}
                    inputmode="numeric"
                    maxlength="12"
                    pattern={'[0-9]{12}'}
                    class="min-h-[44px]"
                    aria-invalid={Boolean(form.errors?.lrn)}
                    aria-describedby={form.errors?.lrn
                        ? `${idPrefix}-lrn-error`
                        : undefined}
                />{#if form.errors?.lrn}<p
                        id={`${idPrefix}-lrn-error`}
                        class="text-destructive text-sm"
                        role="alert"
                    >
                        {form.errors.lrn}
                    </p>{/if}
            </div>
            <div class="sm:col-span-2">
                <PlaceOfBirthSelector
                    bind:value={form.place_of_birth}
                    error={form.errors?.place_of_birth}
                    disabled={form.processing}
                    required={requiredCore('place_of_birth')}
                    idPrefix={`${idPrefix}-birth`}
                />
            </div>
            <div class="space-y-2">
                <Label for={`${idPrefix}-citizenship`}
                    >Citizenship{#if requiredCore('citizenship')}
                        <span class="text-destructive">*</span>{/if}</Label
                ><Input
                    id={`${idPrefix}-citizenship`}
                    bind:value={form.citizenship}
                    required={requiredCore('citizenship')}
                    class="min-h-[44px]"
                    aria-invalid={Boolean(form.errors?.citizenship)}
                    aria-describedby={form.errors?.citizenship
                        ? `${idPrefix}-citizenship-error`
                        : undefined}
                />{#if form.errors?.citizenship}<p
                        id={`${idPrefix}-citizenship-error`}
                        class="text-destructive text-sm"
                        role="alert"
                    >
                        {form.errors.citizenship}
                    </p>{/if}
            </div>
            <div class="space-y-2">
                <Label for={`${idPrefix}-religion`}
                    >Religion <span class="text-muted-foreground font-normal"
                        >(optional)</span
                    ></Label
                ><Input
                    id={`${idPrefix}-religion`}
                    bind:value={form.religion}
                    class="min-h-[44px]"
                    aria-invalid={Boolean(form.errors?.religion)}
                    aria-describedby={form.errors?.religion
                        ? `${idPrefix}-religion-error`
                        : undefined}
                />{#if form.errors?.religion}<p
                        id={`${idPrefix}-religion-error`}
                        class="text-destructive text-sm"
                        role="alert"
                    >
                        {form.errors.religion}
                    </p>{/if}
            </div>
            <div>
                <p class="text-sm font-medium">Primary campus</p>
                <p class="text-muted-foreground text-sm">
                    ISPSC – Tagudin Campus
                </p>
            </div>
            <div class="space-y-2">
                <Label for={`${idPrefix}-campus2`}
                    >Alternate campus <span
                        class="text-muted-foreground font-normal"
                        >(optional)</span
                    ></Label
                ><select
                    id={`${idPrefix}-campus2`}
                    bind:value={form.campus_preference_2}
                    class="border-input bg-background flex min-h-[44px] w-full rounded-md border px-3 text-sm"
                    ><option value="">None</option
                    >{#each [{ value: 'Main Campus', label: 'ISPSC Main Campus' }, { value: 'Candon', label: 'ISPSC Candon Campus' }, { value: 'Sta. Maria', label: 'ISPSC Sta. Maria Campus' }, { value: 'Narvacan', label: 'ISPSC Narvacan Campus' }, { value: 'Santiago', label: 'ISPSC Santiago Campus' }, { value: 'Cervantes', label: 'ISPSC Cervantes Campus' }] as campus}<option
                            value={campus.value}>{campus.label}</option
                        >{/each}</select
                >{#if form.errors?.campus_preference_2}<p
                        class="text-destructive text-sm"
                        role="alert"
                    >
                        {form.errors.campus_preference_2}
                    </p>{/if}
            </div>
        </div>
    </section>
    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-foreground text-lg font-semibold tracking-tight">
                Program preferences
            </h3>
            <span class="text-muted-foreground text-xs">Degree choices</span>
        </div>
        <div
            class="border-border/70 bg-muted/20 text-muted-foreground rounded-xl border p-3.5 text-xs leading-relaxed"
        >
            Choose two distinct programs in order of preference.
        </div>
        {#if unavailablePreferenceCodes.length > 0}
            <p
                class="rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm text-amber-900 dark:text-amber-200"
                role="status"
            >
                Your recorded preference{unavailablePreferenceCodes.length === 1
                    ? ''
                    : 's'}
                {unavailablePreferenceCodes.join(', ')}
                {unavailablePreferenceCodes.length === 1 ? 'is' : 'are'} no longer
                available. It remains shown as recorded, but you must choose a current
                offered program to continue.
            </p>
        {/if}
        <div class="space-y-3">
            <div class="space-y-2">
                <Label for={`${idPrefix}-pref1`}>
                    First preference <span class="text-destructive">*</span>
                </Label>
                <select
                    id={`${idPrefix}-pref1`}
                    bind:value={form.program_preference_1_code}
                    required
                    aria-invalid={Boolean(
                        form.errors?.program_preference_1_code,
                    )}
                    aria-describedby={form.errors?.program_preference_1_code
                        ? `${idPrefix}-pref1-error`
                        : undefined}
                    class="border-input bg-background flex min-h-[44px] w-full rounded-md border px-3 text-sm"
                >
                    <option value="" disabled>Select a program</option>
                    {#if form.program_preference_1_code && !programs.some((program) => program.code === form.program_preference_1_code)}
                        <option value={form.program_preference_1_code} disabled
                            >{form.program_preference_1_code} (recorded; unavailable
                            — choose a replacement)</option
                        >
                    {/if}
                    {#each programs as program (program.code)}
                        <option value={program.code}
                            >{program.name} ({program.code})</option
                        >
                    {/each}
                </select>
                {#if form.errors?.program_preference_1_code}
                    <p
                        id={`${idPrefix}-pref1-error`}
                        class="text-destructive text-sm"
                        role="alert"
                    >
                        {form.errors.program_preference_1_code}
                    </p>
                {/if}
            </div>
            <div class="space-y-2">
                <Label for={`${idPrefix}-pref2`}>
                    Second preference <span class="text-destructive">*</span>
                </Label>
                <select
                    id={`${idPrefix}-pref2`}
                    bind:value={form.program_preference_2_code}
                    required
                    aria-invalid={Boolean(
                        form.errors?.program_preference_2_code,
                    )}
                    aria-describedby={form.errors?.program_preference_2_code
                        ? `${idPrefix}-pref2-error`
                        : undefined}
                    class="border-input bg-background flex min-h-[44px] w-full rounded-md border px-3 text-sm"
                >
                    <option value="" disabled>Select a different program</option
                    >
                    {#if form.program_preference_2_code && !programs.some((program) => program.code === form.program_preference_2_code)}
                        <option value={form.program_preference_2_code} disabled
                            >{form.program_preference_2_code} (recorded; unavailable
                            — choose a replacement)</option
                        >
                    {/if}
                    {#each optionsFor2 as program (program.code)}
                        <option value={program.code}
                            >{program.name} ({program.code})</option
                        >
                    {/each}
                </select>
                {#if form.errors?.program_preference_2_code}
                    <p
                        id={`${idPrefix}-pref2-error`}
                        class="text-destructive text-sm"
                        role="alert"
                    >
                        {form.errors.program_preference_2_code}
                    </p>
                {/if}
            </div>
        </div>
    </section>
    <ApplicantStatusDeclarationsSection
        bind:indigenousPeoplesStatus={form.indigenous_peoples_status}
        bind:culturalMinorityGroup={form.cultural_minority_group}
        bind:pwdStatus={form.pwd_status}
        bind:soloParentStatus={form.solo_parent_status}
        bind:fourPsStatus={form.four_ps_status}
        culturalGroupSuggestions={intake_suggestions?.cultural_groups || []}
        errors={form.errors || {}}
        disabled={form.processing}
    />

    {#if showInternalNotes}
        <section class="space-y-1.5">
            <Label for={`${idPrefix}-notes`}
                >Internal notes <span class="text-muted-foreground"
                    >(registrar)</span
                ></Label
            >
            <Textarea
                id={`${idPrefix}-notes`}
                bind:value={form.correction_notes}
                rows={2}
            />
            <ReasonSuggestionChips
                mode="append"
                separator=" — "
                suggestions={ADMISSION_STAFF_CORRECTION_NOTE_SUGGESTIONS}
                bind:value={form.correction_notes}
                maxlength={2000}
            />
        </section>
    {/if}

    {#if showResubmissionNotes}
        <section class="space-y-1.5">
            <Label for={`${idPrefix}-resubmit-notes`}
                >What did you fix? <span class="text-muted-foreground"
                    >(optional)</span
                ></Label
            >
            <Textarea
                id={`${idPrefix}-resubmit-notes`}
                bind:value={form.resubmission_notes}
                rows={3}
            />
            <ReasonSuggestionChips
                mode="append"
                separator=" — "
                suggestions={ADMISSION_APPLICANT_RESUBMISSION_SUGGESTIONS}
                bind:value={form.resubmission_notes}
                maxlength={2000}
            />
        </section>
    {/if}
</div>
