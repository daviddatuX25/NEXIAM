<script>
    import { onMount } from 'svelte';
    import HomeLayout from '@/Layouts/HomeLayout.svelte';
    import { usePersistentForm } from '@/lib/persistent-form.svelte';
    import OpeningAlertSignup from '@/Components/public/OpeningAlertSignup.svelte';
    import {
        forgetRememberedOpeningAlertEmail,
        loadRememberedOpeningAlertEmail,
    } from '@/lib/opening-alert-email';
    import { Button } from '@/Components/ui/button';
    import { Input } from '@/Components/ui/input';
    import ApplicantBirthdateInput from '@/Components/ApplicantBirthdateInput.svelte';
    import ApplicantIntakeSuggestionInput from '@/Components/ApplicantIntakeSuggestionInput.svelte';
    import { Label } from '@/Components/ui/label';
    import InfoPopover from '@/Components/kit/InfoPopover.svelte';
    import * as Card from '@/Components/ui/card';
    import MaintainedEducationChoice from '@/Components/MaintainedEducationChoice.svelte';
    import PreviousCourseSelect from '@/Components/PreviousCourseSelect.svelte';
    import SchoolAddressInput from '@/Components/SchoolAddressInput.svelte';
    import * as Dialog from '@/Components/ui/dialog';
    import PhilippineAddressSelector from '@/Components/PhilippineAddressSelector.svelte';
    import PlaceOfBirthSelector from '@/Components/PlaceOfBirthSelector.svelte';
    import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
    import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
    import {
        APPLICANT_APPLY_GUIDE_REVISION,
        buildApplicantApplyTourContext,
    } from '@/lib/walkthrough/tours/applicant-apply-guide';
    import { CheckCircle2, Lock, ShieldCheck } from 'lucide-svelte';
    import { parseMmDdYyyyBirthdate } from '@/lib/applicant-birthdate';

    import ExistingApplicationConflictModal from '@/Components/Admission/ExistingApplicationConflictModal.svelte';
    import ApplicantStatusDeclarationsSection from '@/Components/Admission/ApplicantStatusDeclarationsSection.svelte';
    import AdmissionDocumentUploads from '@/Components/Admission/AdmissionDocumentUploads.svelte';
    import { newIdempotencyKey } from '@/lib/utils';

    let {
        page_state = 'ready',
        institution = null,
        cycle = null,
        window = null,
        programs = [],
        privacy_policy = null,
        application_conflict = null,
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
        shs_options = [],
        prefilled_email = '',
        opening_alerts_available = false,
        document_uploads_enabled = false,
    } = $props();
    const catalogEnabled = $derived(education_catalogs?.enabled === true);
    const schoolSuggestions = $derived(intake_suggestions.schools);
    const catalogIdentityError = $derived(
        form.errors.education_catalog_entry_id ??
            form.errors.education_catalog_entry_version ??
            form.errors.education_catalog_choice ??
            form.errors.strand,
    );

    let conflictModalOpen = $state(false);
    $effect(() => {
        if (application_conflict !== null) {
            conflictModalOpen = true;
        }
    });

    let birthdateInput = $state('');
    let documentItems = $state([]);
    let documentDraftId = $state(null);
    let applicationOperationId = $state('');
    let documentSelections = $state({});
    let photoSelectionReceiptId = $state(null);
    let documentAvailabilityError = $state('');
    let documentSubmitStarted = $state(false);

    // Inertia Svelte 5 useForm returns a reactive object, not a store — do not use $form.
    const rememberedOpeningAlertEmail = loadRememberedOpeningAlertEmail();
    let hasRememberedEmail = $state(Boolean(rememberedOpeningAlertEmail));
    const initialApplicationEmail =
        prefilled_email || rememberedOpeningAlertEmail;
    const persistentForm = usePersistentForm({
        formId: 'admission_apply',
        getContext: () => ({
            cycle_id: cycle?.id ?? '',
            window_id: window?.id ?? '',
            policy_digest: privacy_policy?.digest ?? '',
        }),
        initialData: {
            academic_cycle_id: cycle?.id ?? '',
            application_window_id: window?.id ?? '',
            public_policy_id: privacy_policy?.id ?? '',
            public_policy_revision_id: privacy_policy?.revision_id ?? '',
            public_policy_revision_digest: privacy_policy?.digest ?? '',
            first_name: '',
            middle_name: '',
            last_name: '',
            suffix: '',
            email: initialApplicationEmail,
            birthdate: '',
            birthdate_input: '',
            sex: '',
            applicant_type: 'new',
            last_school_enrolled: '',
            strand: '',
            education_catalog_entry_id: null,
            education_catalog_entry_version: null,
            education_catalog_choice: null,
            shs_completion_status: '',
            gwa_scale: 'percentage_100',
            gwa: '',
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
            lrn: '',
            place_of_birth: '',
            citizenship: 'Filipino',
            religion: '',
            campus_preference_1: 'Tagudin',
            campus_preference_2: '',
            phone: '',
            address_line: '',
            city: '',
            province: '',
            zip_code: '',
            program_preference_1: '',
            program_preference_2: '',
            indigenous_peoples_status: '',
            cultural_minority_group: '',
            pwd_status: '',
            solo_parent_status: '',
            four_ps_status: '',
            terms_accepted: false,
        },
        excludeKeys: [
            'terms_accepted',
            'academic_cycle_id',
            'application_window_id',
            'public_policy_id',
            'public_policy_revision_id',
            'public_policy_revision_digest',
            'indigenous_peoples_status',
            'cultural_minority_group',
            'solo_parent_status',
            'four_ps_status',
            'gwa',
            'program_preference_3',
            'gwa_scale',
        ],
        onRestored: (data) => {
            delete data.program_preference_3;
            if (data.birthdate_input) {
                birthdateInput = data.birthdate_input;
            }
        },
    });
    const { form } = persistentForm;
    let formHasUserEdits = $state(false);

    const documentFacts = $derived({
        applicant_type: form.applicant_type,
        indigenous_peoples_status: form.indigenous_peoples_status || null,
        pwd_status: form.pwd_status || null,
        solo_parent_status: form.solo_parent_status || null,
        four_ps_status: form.four_ps_status || null,
    });
    const documentRequestContext = $derived(
        JSON.stringify({
            enabled: document_uploads_enabled,
            cycle_id: cycle?.id,
            window_id: window?.id,
            privacy_digest: privacy_policy?.digest,
            facts: documentFacts,
        }),
    );
    $effect(() => {
        if (document_uploads_enabled && !applicationOperationId)
            applicationOperationId = newIdempotencyKey();
    });
    $effect(() => {
        const context = JSON.parse(documentRequestContext);
        if (!context.enabled || !context.cycle_id || !context.window_id) return;
        const controller = new AbortController();
        documentSelections = {};
        photoSelectionReceiptId = null;
        documentAvailabilityError = '';
        fetch('/apply/documents/requirements', {
            method: 'POST',
            signal: controller.signal,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN':
                    document.querySelector('meta[name="csrf-token"]')
                        ?.content ?? '',
            },
            body: JSON.stringify({
                ...context.facts,
                academic_cycle_id: context.cycle_id,
                application_window_id: context.window_id,
            }),
        })
            .then(async (response) => {
                if (!response.ok)
                    throw new Error(
                        'Optional document uploads are unavailable. You can still submit your application.',
                    );
                const payload = await response.json();
                if (!controller.signal.aborted) documentItems = payload.items;
            })
            .catch((error) => {
                if (!controller.signal.aborted) {
                    documentItems = [];
                    documentAvailabilityError = error.message;
                }
            });
        return () => controller.abort();
    });

    function rememberDocumentDraft(draft) {
        if (form.processing || documentSubmitStarted) return false;
        if (documentDraftId !== draft.document_draft_id) {
            photoSelectionReceiptId = null;
        }
        documentDraftId = draft.document_draft_id;
        applicationOperationId = draft.app_operation_id;
        return true;
    }

    function rememberPhotoSelection(selection) {
        if (form.processing || documentSubmitStarted) return false;
        photoSelectionReceiptId = selection.selection_receipt_id ?? null;
        return true;
    }

    function rememberDocumentHandle(selection) {
        if (!rememberDocumentDraft(selection)) return false;
        if (
            documentItems.some(
                (item) =>
                    item.requirement_id === selection.requirement_id &&
                    item.requirement_code === 'passport_photos',
            )
        ) {
            photoSelectionReceiptId = null;
        }
        documentSelections = {
            ...documentSelections,
            [selection.requirement_id]: {
                requirement_id: selection.requirement_id,
                handle: selection.handle,
                expected_policy_revision: selection.expected_policy_revision,
            },
        };
        return true;
    }
    function forgetRememberedEmail() {
        forgetRememberedOpeningAlertEmail();
        hasRememberedEmail = false;
    }

    $effect(() => {
        form.birthdate_input = birthdateInput;
    });

    let birthdateFormatError = $state('');
    let policyDialogOpen = $state(false);
    let tourOpen = $state(false);
    const policySections = $derived.by(() => {
        const raw = privacy_policy?.content ?? '';
        if (!raw) return [];
        const parts = raw.split(/\n\n(?=\d+\.\s+[A-Z\s&]+)/);
        return parts.map((part) => {
            const match = part.match(/^(\d+\.\s+[A-Z\s&]+)\r?\n+([\s\S]+)$/);
            if (match) {
                return { heading: match[1], body: match[2].trim() };
            }
            return { heading: null, body: part.trim() };
        });
    });

    const tourContext = $derived(
        buildApplicantApplyTourContext(
            {
                page_state,
                cycle,
                window,
                programs,
                opening_alerts_available,
                document_uploads_enabled,
                privacy_policy,
                application_conflict,
            },
            {
                applicantType: form.applicant_type,
                hasDocumentAvailabilityError: Boolean(documentAvailabilityError),
            },
        ),
    );

    const optionsFor2 = $derived(
        programs.filter((p) => p.code !== form.program_preference_1),
    );

    $effect(() => {
        if (
            form.program_preference_2 &&
            form.program_preference_2 === form.program_preference_1
        ) {
            form.program_preference_2 = '';
        }
    });

    function clearBirthdateError() {
        birthdateFormatError = '';
        form.clearErrors('birthdate');
    }

    let activeStepId = $state('apply-sec-1');

    const stepItems = $derived.by(() => {
        const identityDone = Boolean(
            form.first_name?.trim() &&
                form.last_name?.trim() &&
                birthdateInput?.trim() &&
                form.sex &&
                form.applicant_type,
        );
        const officialDone = Boolean(
            form.citizenship?.trim() && form.place_of_birth?.trim(),
        );
        const contactDone = Boolean(
            form.province?.trim() ||
                form.city?.trim() ||
                form.address_line?.trim() ||
                form.phone?.trim(),
        );
        const academicDone = Boolean(String(form.gwa ?? '').trim());
        const programDone = Boolean(
            form.program_preference_1 &&
                form.program_preference_2 &&
                form.program_preference_1 !== form.program_preference_2,
        );
        const declarationsStarted = Boolean(
            form.indigenous_peoples_status ||
                form.pwd_status ||
                form.solo_parent_status ||
                form.four_ps_status,
        );
        const consentDone = Boolean(form.terms_accepted);

        return [
            { id: 'apply-sec-1', num: 1, label: 'Personal information', tag: 'Required', done: identityDone },
            { id: 'apply-sec-2', num: 2, label: 'Official details', tag: 'Required', done: officialDone },
            { id: 'apply-sec-3', num: 3, label: 'Academic history', tag: 'SHS / ALS', done: academicDone },
            { id: 'apply-sec-4', num: 4, label: 'Contact & address', tag: 'Address', done: contactDone },
            { id: 'apply-sec-5', num: 5, label: 'Program preferences', tag: '2 choices', done: programDone },
            { id: 'apply-sec-6', num: 6, label: 'Status declarations', tag: 'Profiling', done: declarationsStarted },
            { id: 'apply-sec-7', num: 7, label: 'Documents & privacy', tag: 'Consent', done: consentDone },
        ];
    });

    const completedStepCount = $derived(stepItems.filter((s) => s.done).length);
    const completionPercent = $derived(
        Math.round((completedStepCount / stepItems.length) * 100),
    );
    const activeStep = $derived(
        stepItems.find((s) => s.id === activeStepId) ?? stepItems[0],
    );

    let trackerCardEl = $state(null);
    let trackerCollapsed = $state(false);

    function scrollToStep(id) {
        activeStepId = id;
        const target = document.getElementById(id);
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    onMount(() => {
        if (typeof IntersectionObserver === 'undefined') return;

        let trackerObserver = null;
        if (trackerCardEl) {
            trackerObserver = new IntersectionObserver(
                ([entry]) => {
                    trackerCollapsed = !entry.isIntersecting && entry.boundingClientRect.top < 80;
                },
                { rootMargin: '-64px 0px 0px 0px', threshold: 0 },
            );
            trackerObserver.observe(trackerCardEl);
        }

        const sectionEls = stepItems
            .map((item) => document.getElementById(item.id))
            .filter(Boolean);
        const sectionObserver = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        activeStepId = entry.target.id;
                    }
                }
            },
            { rootMargin: '-28% 0px -58% 0px' },
        );
        sectionEls.forEach((el) => sectionObserver.observe(el));

        return () => {
            trackerObserver?.disconnect();
            sectionObserver.disconnect();
        };
    });

    function submit(event) {
        event.preventDefault();
        const birthdate = parseMmDdYyyyBirthdate(birthdateInput);

        if (!birthdate) {
            birthdateFormatError = 'Enter a valid birthdate as MM-DD-YYYY.';
            return;
        }

        birthdateFormatError = '';
        documentSubmitStarted = true;
        form.transform((data) => {
            const {
                birthdate_input,
                education_catalog_entry_id,
                education_catalog_entry_version,
                education_catalog_choice,
                ...payload
            } = data;
            return {
                ...payload,
                ...(catalogEnabled
                    ? {
                          education_catalog_entry_id,
                          education_catalog_entry_version,
                          education_catalog_choice,
                      }
                    : {}),
                birthdate,
                ...(document_uploads_enabled
                    ? {
                          document_draft_id: documentDraftId,
                          app_operation_id: applicationOperationId,
                          ...(photoSelectionReceiptId
                              ? {
                                    photo_selection_receipt_id:
                                        photoSelectionReceiptId,
                                }
                              : {}),
                          documents: Object.values(documentSelections),
                      }
                    : {}),
            };
        }).post('/apply', {
            onError: () => {
                documentSubmitStarted = false;
            },
        });
    }
</script>

<svelte:head>
    <title>Admission application</title>
</svelte:head>

{#snippet stepCardHeader(stepNum, title, badgeText = '', badgeTone = 'neutral')}
    <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-border bg-muted px-5 py-3.5 sm:px-6">
        <div class="flex items-center gap-3 min-w-0">
            <span class="shrink-0 rounded-md bg-anchor px-2.5 py-1 font-mono text-xs font-bold text-anchor-foreground">
                Step {stepNum} of 7
            </span>
            <h2 class="font-display text-base font-bold tracking-tight text-foreground sm:text-lg">
                {title}
            </h2>
        </div>
        {#if badgeText}
            <span
                class="rounded-full border px-2.5 py-0.5 text-xs font-semibold {badgeTone === 'crimson'
                    ? 'border-crimson-border bg-crimson-soft text-crimson'
                    : badgeTone === 'pine'
                      ? 'border-pine-border bg-pine-soft text-pine'
                      : 'border-border bg-card-solid text-muted-foreground'}"
            >
                {badgeText}
            </span>
        {/if}
    </div>
{/snippet}

<HomeLayout {institution}>
    <div class="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" data-xiam-surface="applicant-apply-guide">
        <header
            class="rounded-xl border border-border bg-anchor px-5 py-5 text-anchor-foreground shadow-sm sm:px-7 sm:py-6"
            data-tour="apply-header"
            data-tour-spotlight
        >
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-1.5">
                    <h1 class="font-display text-2xl font-extrabold tracking-tight text-anchor-foreground sm:text-3xl">
                        Admission application
                    </h1>
                    <p class="max-w-2xl text-sm text-anchor-foreground/80">
                        Enter legal details matching your PSA birth certificate and school records. Required fields are marked with an asterisk (*).
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    {#if window?.label || window?.name}
                        <span class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold text-anchor-foreground">
                            {window.label ?? window.name}
                        </span>
                    {/if}
                    <TourTriggerGlyph
                        tourKey="applicant-apply-guide"
                        surface="anchor"
                        revision={APPLICANT_APPLY_GUIDE_REVISION}
                        label="Need help with your application? Ask Kuya Xiam!"
                        onclick={() => (tourOpen = true)}
                    />
                </div>
            </div>
        </header>

        {#if page_state === 'empty' || !window}
            <div data-tour="apply-closed-notice" data-tour-spotlight>
                <Card.Root>
                    <Card.Content class="text-muted-foreground pt-6 text-sm">
                        No admission period is currently open. Please contact the
                        Registrar’s office for details.
                    </Card.Content>
                </Card.Root>
            </div>
            <div
                data-tour={opening_alerts_available ? 'apply-opening-alerts' : undefined}
                data-tour-spotlight={opening_alerts_available ? '' : undefined}
            >
            <OpeningAlertSignup
                available={opening_alerts_available}
                prefilledEmail={prefilled_email}
            />
            </div>
        {:else}
            {#if trackerCollapsed}
                <div
                    class="sticky top-16 z-30 rounded-lg border border-border bg-card-solid px-4 py-2.5 shadow-sm"
                    role="region"
                    aria-label="Current application progress"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="shrink-0 rounded bg-anchor px-2 py-0.5 font-mono text-xs font-bold text-anchor-foreground">
                                Step {activeStep.num} of {stepItems.length}
                            </span>
                            <span class="truncate text-xs font-semibold text-foreground sm:text-sm">
                                {activeStep.label}
                            </span>
                        </div>
                        <div class="flex flex-1 items-center gap-2.5 min-w-32 max-w-xs">
                            <div class="h-2 flex-1 overflow-hidden rounded-full border border-border bg-muted">
                                <div
                                    class="h-full rounded-full bg-pine transition-[width] duration-200"
                                    style="width: {completionPercent}%"
                                ></div>
                            </div>
                            <span class="shrink-0 font-mono text-xs font-bold tabular-nums text-foreground">
                                {completedStepCount}/{stepItems.length}
                            </span>
                        </div>
                        <select
                            aria-label="Jump to application section"
                            value={activeStepId}
                            onchange={(e) => scrollToStep(e.currentTarget.value)}
                            class="h-8 rounded-md border border-input bg-background px-2 text-xs font-semibold text-foreground"
                        >
                            {#each stepItems as item (item.id)}
                                <option value={item.id}>{item.num}. {item.label}</option>
                            {/each}
                        </select>
                    </div>
                </div>
            {/if}

            <div
                bind:this={trackerCardEl}
                class="rounded-xl border border-border bg-card-solid p-4 shadow-sm sm:p-5"
                aria-label="Application sections"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <h2 class="font-display text-sm font-bold text-foreground sm:text-base">
                            Application sections
                        </h2>
                        <span class="rounded-full border border-crimson-border bg-crimson-soft px-2.5 py-0.5 font-mono text-xs font-bold tabular-nums text-crimson">
                            {completedStepCount} / {stepItems.length} ({completionPercent}%)
                        </span>
                    </div>
                    <span class="text-xs text-muted-foreground">
                        Select any step to jump directly
                    </span>
                </div>
                <div class="mt-3 h-2 overflow-hidden rounded-full border border-border bg-muted">
                    <div
                        class="h-full rounded-full bg-pine transition-[width] duration-200"
                        style="width: {completionPercent}%"
                    ></div>
                </div>
                <ol class="mt-3.5 grid grid-cols-2 gap-1.5 sm:grid-cols-4 lg:grid-cols-7">
                    {#each stepItems as item (item.id)}
                        <li>
                            <a
                                href="#{item.id}"
                                onclick={(e) => {
                                    e.preventDefault();
                                    scrollToStep(item.id);
                                }}
                                class="flex items-center gap-2 rounded-md border px-2.5 py-2 text-xs transition-colors {activeStepId === item.id
                                    ? 'border-crimson-border bg-crimson-soft font-bold text-foreground'
                                    : 'border-border bg-muted/40 text-foreground/85 hover:bg-muted'}"
                            >
                                <span
                                    class="grid size-5 shrink-0 place-items-center rounded font-mono text-xs font-bold {item.done
                                        ? 'bg-pine text-pine-foreground'
                                        : activeStepId === item.id
                                          ? 'bg-crimson text-crimson-foreground'
                                          : 'border border-border bg-card-solid text-muted-foreground'}"
                                >
                                    {item.num}
                                </span>
                                <span class="truncate">{item.label}</span>
                            </a>
                        </li>
                    {/each}
                </ol>
            </div>

            <div class="min-w-0 space-y-6">
            {#if form.errors.identity || form.errors.public_policy_id || form.errors.public_policy_revision_id || form.errors.public_policy_revision_digest || form.errors.application_window_id || form.errors.academic_cycle_id}
                <div
                    class="border-destructive/40 bg-destructive/10 text-destructive flex flex-col gap-2 rounded-xl border p-4 text-sm sm:flex-row sm:items-center sm:justify-between"
                >
                    <span>
                        {form.errors.identity ??
                            form.errors.public_policy_id ??
                            form.errors.public_policy_revision_id ??
                            form.errors.public_policy_revision_digest ??
                            form.errors.application_window_id ??
                            form.errors.academic_cycle_id}
                    </span>
                    {#if application_conflict}
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="border-destructive/30 text-destructive hover:bg-destructive/10 w-fit shrink-0"
                            onclick={() => (conflictModalOpen = true)}
                        >
                            View Details
                        </Button>
                    {/if}
                </div>
            {/if}

            <form
                onsubmit={submit}
                oninput={() => {
                    formHasUserEdits = true;
                }}
                onchange={() => {
                    formHasUserEdits = true;
                }}
                data-walkthrough-dirty={formHasUserEdits ||
                Boolean(form.isDirty) ||
                persistentForm.isRestored
                    ? 'true'
                    : 'false'}
                class="space-y-6"
                novalidate
            >
                {#if persistentForm.isRestored}
                    <div
                        class="border-pine-border bg-pine-soft text-pine flex items-center justify-between rounded-xl border px-4 py-3 text-xs font-medium"
                    >
                        <span
                            >Draft restored from your recent session in this
                            browser tab.</span
                        >
                        <button
                            type="button"
                            onclick={() => {
                                persistentForm.clearSavedDraft();
                                form.reset();
                                birthdateInput = '';
                                formHasUserEdits = false;
                            }}
                            class="hover:opacity-80 font-semibold underline"
                        >
                            Start over
                        </button>
                    </div>
                {/if}

                <section
                    id="apply-sec-1"
                    class="overflow-hidden rounded-xl border border-border bg-card-solid shadow-sm scroll-mt-24"
                    data-tour="apply-personal-info"
                    data-tour-spotlight
                    onfocusin={() => (activeStepId = 'apply-sec-1')}
                >
                    <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-border bg-muted px-5 py-3.5 sm:px-6">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="shrink-0 rounded-md bg-anchor px-2.5 py-1 font-mono text-xs font-bold text-anchor-foreground">
                                Step 1 of 7
                            </span>
                            <h2
                                class="font-display text-base font-bold tracking-tight text-foreground sm:text-lg"
                            >
                                Personal information
                            </h2>
                            <InfoPopover
                                title="Official PSA records"
                                content="Enter your legal name, birthdate, and demographic information exactly as shown on your PSA birth certificate or official school documents for identity verification."
                            />
                        </div>
                        <span class="rounded-full border border-border bg-card-solid px-2.5 py-0.5 text-xs font-semibold text-muted-foreground">
                            Match PSA record
                        </span>
                    </div>
                    <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                        <div class="space-y-2">
                            <Label for="first_name"
                                >First name <span class="text-destructive"
                                    >*</span
                                ></Label
                            >
                            <Input
                                id="first_name"
                                bind:value={form.first_name}
                                required
                                class="min-h-11"
                            />
                            {#if form.errors.first_name}<p
                                    class="text-destructive text-sm"
                                >
                                    {form.errors.first_name}
                                </p>{/if}
                        </div>
                        <div class="space-y-2">
                            <Label for="last_name"
                                >Last name <span class="text-destructive"
                                    >*</span
                                ></Label
                            >
                            <Input
                                id="last_name"
                                bind:value={form.last_name}
                                required
                                class="min-h-11"
                            />
                            {#if form.errors.last_name}<p
                                    class="text-destructive text-sm"
                                >
                                    {form.errors.last_name}
                                </p>{/if}
                        </div>
                        <div class="space-y-2">
                            <Label for="middle_name"
                                >Middle name <span
                                    class="text-muted-foreground font-normal"
                                    >(optional)</span
                                ></Label
                            >
                            <Input
                                id="middle_name"
                                bind:value={form.middle_name}
                                class="min-h-11"
                            />
                        </div>
                        <div class="space-y-2">
                            <Label for="suffix"
                                >Suffix <span
                                    class="text-muted-foreground font-normal"
                                    >(optional)</span
                                ></Label
                            >
                            <Input
                                id="suffix"
                                bind:value={form.suffix}
                                class="min-h-11"
                                placeholder="Jr., III"
                            />
                        </div>
                        <div class="space-y-2">
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <Label for="email"
                                    >Email <span
                                        class="text-muted-foreground font-normal"
                                        >(optional)</span
                                    ></Label
                                >
                                {#if hasRememberedEmail}
                                    <button
                                        type="button"
                                        class="text-muted-foreground hover:text-foreground min-h-8 text-xs underline underline-offset-4"
                                        onclick={forgetRememberedEmail}
                                    >
                                        Forget remembered email
                                    </button>
                                {/if}
                            </div>
                            <p class="text-muted-foreground text-xs">
                                Offline sign-in remains available through the
                                current access-key, birthdate, and reference
                                flow.
                            </p>
                            <Input
                                id="email"
                                type="email"
                                bind:value={form.email}
                                class="min-h-[44px]"
                            />
                            {#if form.errors.email}<p
                                    class="text-destructive text-sm"
                                >
                                    {form.errors.email}
                                </p>{/if}
                        </div>
                        <ApplicantBirthdateInput
                            id="birthdate"
                            bind:value={birthdateInput}
                            error={birthdateFormatError ||
                                form.errors.birthdate}
                            oninput={clearBirthdateError}
                        />
                        <div class="space-y-2">
                            <Label for="sex"
                                >Sex <span class="text-destructive">*</span
                                ></Label
                            >
                            <select
                                id="sex"
                                bind:value={form.sex}
                                required
                                class="border-input bg-background flex min-h-11 w-full rounded-md border px-3 text-sm"
                            >
                                <option value="" disabled>Select</option>
                                <option value="female">Female</option>
                                <option value="male">Male</option>
                            </select>
                            {#if form.errors.sex}<p
                                    class="text-destructive text-sm"
                                >
                                    {form.errors.sex}
                                </p>{/if}
                        </div>
                        <div class="space-y-2">
                            <Label for="applicant_type"
                                >Applicant classification <span
                                    class="text-destructive">*</span
                                ></Label
                            >
                            <select
                                id="applicant_type"
                                bind:value={form.applicant_type}
                                onchange={() => {
                                    if (catalogEnabled) {
                                        form.strand = '';
                                        form.education_catalog_entry_id = null;
                                        form.education_catalog_entry_version =
                                            null;
                                        form.education_catalog_choice = null;
                                    }
                                }}
                                required
                                class="border-input bg-background flex min-h-11 w-full rounded-md border px-3 text-sm"
                            >
                                <option value="new">New</option>
                                <option value="transferee">Transferee</option>
                                <option value="als">ALS passer</option>
                            </select>
                        </div>
                    </div>
                </section>

                <section
                    id="apply-sec-2"
                    class="overflow-hidden rounded-xl border border-border bg-card-solid shadow-sm scroll-mt-24"
                    onfocusin={() => (activeStepId = 'apply-sec-2')}
                >
                    {@render stepCardHeader(2, 'Official application details', 'Campus & LRN')}
                    <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                        <div class="space-y-2">
                            <Label for="lrn"
                                >Learner Reference Number (LRN)</Label
                            ><Input
                                id="lrn"
                                bind:value={form.lrn}
                                inputmode="numeric"
                                maxlength="12"
                                pattern={'[0-9]{12}'}
                                class="min-h-[44px]"
                                aria-invalid={Boolean(form.errors.lrn)}
                                aria-describedby={form.errors.lrn
                                    ? 'lrn-error'
                                    : undefined}
                            />{#if form.errors.lrn}<p
                                    id="lrn-error"
                                    class="text-destructive text-sm"
                                    role="alert"
                                >
                                    {form.errors.lrn}
                                </p>{/if}
                        </div>
                        <div class="sm:col-span-2">
                            <PlaceOfBirthSelector
                                bind:value={form.place_of_birth}
                                error={form.errors.place_of_birth}
                                disabled={form.processing}
                                required
                                idPrefix="apply-birth"
                            />
                        </div>
                        <div class="space-y-2">
                            <Label for="citizenship"
                                >Citizenship <span class="text-destructive"
                                    >*</span
                                ></Label
                            ><Input
                                id="citizenship"
                                bind:value={form.citizenship}
                                required
                                class="min-h-[44px]"
                                aria-invalid={Boolean(form.errors.citizenship)}
                                aria-describedby={form.errors.citizenship
                                    ? 'citizenship-error'
                                    : undefined}
                            />{#if form.errors.citizenship}<p
                                    id="citizenship-error"
                                    class="text-destructive text-sm"
                                    role="alert"
                                >
                                    {form.errors.citizenship}
                                </p>{/if}
                        </div>
                        <div class="space-y-2">
                            <Label for="religion">Religion (optional)</Label
                            ><Input
                                id="religion"
                                bind:value={form.religion}
                                class="min-h-[44px]"
                                aria-invalid={Boolean(form.errors.religion)}
                                aria-describedby={form.errors.religion
                                    ? 'religion-error'
                                    : undefined}
                            />{#if form.errors.religion}<p
                                    id="religion-error"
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
                            <Label for="campus_preference_2"
                                >Alternate campus (optional)</Label
                            ><select
                                id="campus_preference_2"
                                bind:value={form.campus_preference_2}
                                aria-invalid={Boolean(
                                    form.errors.campus_preference_2,
                                )}
                                aria-describedby={form.errors
                                    .campus_preference_2
                                    ? 'campus-preference-error'
                                    : undefined}
                                class="border-input bg-background flex min-h-[44px] w-full rounded-md border px-3 text-sm"
                                ><option value="">None</option
                                >{#each [{ value: 'Main Campus', label: 'ISPSC Main Campus' }, { value: 'Candon', label: 'ISPSC Candon Campus' }, { value: 'Sta. Maria', label: 'ISPSC Sta. Maria Campus' }, { value: 'Narvacan', label: 'ISPSC Narvacan Campus' }, { value: 'Santiago', label: 'ISPSC Santiago Campus' }, { value: 'Cervantes', label: 'ISPSC Cervantes Campus' }] as campus}<option
                                        value={campus.value}
                                        >{campus.label}</option
                                    >{/each}</select
                            >{#if form.errors.campus_preference_2}<p
                                    id="campus-preference-error"
                                    class="text-destructive text-sm"
                                    role="alert"
                                >
                                    {form.errors.campus_preference_2}
                                </p>{/if}
                        </div>
                    </div>
                </section>
                <section
                    id="apply-sec-3"
                    class="overflow-hidden rounded-xl border border-border bg-card-solid shadow-sm scroll-mt-24"
                    data-tour="apply-academic-background"
                    data-tour-spotlight
                    onfocusin={() => (activeStepId = 'apply-sec-3')}
                >
                    {@render stepCardHeader(
                        3,
                        'Academic background',
                        form.applicant_type === 'transferee'
                            ? 'Transferee'
                            : form.applicant_type === 'als'
                              ? 'ALS Passer'
                              : 'SHS Applicant',
                    )}
                    <div class="space-y-4 p-5 sm:p-6">
                    {#if form.applicant_type === 'new'}
                        <div class="space-y-4">
                            <div class="space-y-2">
                                <Label for="shs_completion_status"
                                    >SHS completion status <span
                                        class="text-destructive">*</span
                                    ></Label
                                ><select
                                    id="shs_completion_status"
                                    bind:value={form.shs_completion_status}
                                    required
                                    class="border-input bg-background flex min-h-11 w-full rounded-md border px-3 text-sm"
                                    ><option value="">Select</option><option
                                        value="currently_enrolled"
                                        >Currently enrolled</option
                                    ><option value="graduated">Graduated</option
                                    ></select
                                >{#if form.errors.shs_completion_status}<p
                                        class="text-destructive text-sm"
                                    >
                                        {form.errors.shs_completion_status}
                                    </p>{/if}
                            </div>
                            <ApplicantIntakeSuggestionInput
                                id="last_school_enrolled"
                                label="SHS school full name"
                                bind:value={form.last_school_enrolled}
                                suggestions={schoolSuggestions}
                                optionsUrl={school_suggestions_url}
                                initialNextCursor={school_suggestions_next_cursor}
                                placeholder="Type a school name or acronym"
                                helperText="Write the full official school name. Do not abbreviate."
                                required
                                error={form.errors.last_school_enrolled}
                                onselect={(suggestion) => {
                                    if (suggestion.address)
                                        form.shs_school_address =
                                            suggestion.address;
                                }}
                            />
                            <SchoolAddressInput
                                id="shs_school_address"
                                label="SHS school address (optional)"
                                bind:value={form.shs_school_address}
                                required={false}
                                error={form.errors.shs_school_address}
                                disabled={form.processing}
                            />
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="space-y-2">
                                    <Label for="shs_completion_month"
                                        >{form.shs_completion_status ===
                                        'currently_enrolled'
                                            ? 'Expected completion month'
                                            : form.shs_completion_status ===
                                                'graduated'
                                              ? 'Actual completion month'
                                              : 'Completion month'}
                                        <span class="text-destructive">*</span
                                        ></Label
                                    ><select
                                        id="shs_completion_month"
                                        bind:value={form.shs_completion_month}
                                        required
                                        class="border-input bg-background flex min-h-11 w-full rounded-md border px-3 text-sm"
                                        ><option value="">Month</option
                                        >{#each Array.from({ length: 12 }, (_, i) => i + 1) as month}<option
                                                value={month}
                                                >{new Date(
                                                    2000,
                                                    month - 1,
                                                ).toLocaleString('en', {
                                                    month: 'long',
                                                })}</option
                                            >{/each}</select
                                    >{#if form.errors.shs_completion_month}<p
                                            class="text-destructive text-sm"
                                        >
                                            {form.errors.shs_completion_month}
                                        </p>{/if}
                                </div>
                                <div class="space-y-2">
                                    <Label for="shs_completion_year"
                                        >{form.shs_completion_status ===
                                        'currently_enrolled'
                                            ? 'Expected completion year'
                                            : form.shs_completion_status ===
                                                'graduated'
                                              ? 'Actual completion year'
                                              : 'Completion year'}
                                        <span class="text-destructive">*</span
                                        ></Label
                                    ><Input
                                        id="shs_completion_year"
                                        type="number"
                                        min="1000"
                                        max="9999"
                                        bind:value={form.shs_completion_year}
                                        required
                                        class="min-h-11"
                                    />{#if form.errors.shs_completion_year}<p
                                            class="text-destructive text-sm"
                                        >
                                            {form.errors.shs_completion_year}
                                        </p>{/if}
                                </div>
                            </div>
                            <div class="space-y-2">
                                {#if catalogEnabled}
                                    <MaintainedEducationChoice
                                        id="strand"
                                        label="SHS track / strand"
                                        category="strands"
                                        optionsUrl={education_catalog_options_url}
                                        items={education_catalogs.strands}
                                        initialSelected={education_catalogs.strands_selected ??
                                            null}
                                        bind:value={form.strand}
                                        bind:entryId={
                                            form.education_catalog_entry_id
                                        }
                                        bind:entryVersion={
                                            form.education_catalog_entry_version
                                        }
                                        bind:choice={
                                            form.education_catalog_choice
                                        }
                                        required
                                        error={catalogIdentityError}
                                    />
                                {:else}
                                    <Label for="strand"
                                        >SHS strand / track <span
                                            class="text-destructive">*</span
                                        ></Label
                                    >
                                    <select
                                        id="strand"
                                        bind:value={form.strand}
                                        required
                                        aria-invalid={Boolean(
                                            form.errors.strand,
                                        )}
                                        aria-describedby={form.errors.strand
                                            ? 'strand-error'
                                            : undefined}
                                        class="border-input bg-background flex min-h-11 w-full rounded-md border px-3 text-sm"
                                    >
                                        <option value="">Select</option>
                                        {#each shs_options as option}
                                            <option value={option.value}
                                                >{option.label}</option
                                            >
                                        {/each}
                                    </select>
                                    {#if form.errors.strand}<p
                                            id="strand-error"
                                            class="text-destructive text-sm"
                                            role="alert"
                                        >
                                            {form.errors.strand}
                                        </p>{/if}
                                {/if}
                            </div>
                        </div>
                    {:else if form.applicant_type === 'transferee'}
                        <div class="space-y-4">
                            <ApplicantIntakeSuggestionInput
                                id="last_school_enrolled"
                                label="Prior school full name"
                                bind:value={form.last_school_enrolled}
                                suggestions={schoolSuggestions}
                                optionsUrl={school_suggestions_url}
                                initialNextCursor={school_suggestions_next_cursor}
                                placeholder="Type a school name or acronym"
                                helperText="Write the full official school name. Do not abbreviate."
                                required
                                error={form.errors.last_school_enrolled}
                                onselect={(suggestion) => {
                                    if (suggestion.address)
                                        form.prior_school_address =
                                            suggestion.address;
                                }}
                            />
                            <SchoolAddressInput
                                id="prior_school_address"
                                label="Prior school address (optional)"
                                bind:value={form.prior_school_address}
                                required={false}
                                error={form.errors.prior_school_address}
                                disabled={form.processing}
                            />
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="space-y-2">
                                    <Label for="prior_attended_month"
                                        >Last attended month <span
                                            class="text-destructive">*</span
                                        ></Label
                                    ><select
                                        id="prior_attended_month"
                                        bind:value={form.prior_attended_month}
                                        required
                                        class="border-input bg-background flex min-h-11 w-full rounded-md border px-3 text-sm"
                                        ><option value="">Month</option
                                        >{#each Array.from({ length: 12 }, (_, i) => i + 1) as month}<option
                                                value={month}
                                                >{new Date(
                                                    2000,
                                                    month - 1,
                                                ).toLocaleString('en', {
                                                    month: 'long',
                                                })}</option
                                            >{/each}</select
                                    >{#if form.errors.prior_attended_month}<p
                                            class="text-destructive text-sm"
                                        >
                                            {form.errors.prior_attended_month}
                                        </p>{/if}
                                </div>
                                <div class="space-y-2">
                                    <Label for="prior_attended_year"
                                        >Last attended year <span
                                            class="text-destructive">*</span
                                        ></Label
                                    ><Input
                                        id="prior_attended_year"
                                        type="number"
                                        min="1000"
                                        max="9999"
                                        bind:value={form.prior_attended_year}
                                        required
                                        class="min-h-11"
                                    />{#if form.errors.prior_attended_year}<p
                                            class="text-destructive text-sm"
                                        >
                                            {form.errors.prior_attended_year}
                                        </p>{/if}
                                </div>
                            </div>
                            {#if catalogEnabled}
                                <MaintainedEducationChoice
                                    id="strand"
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
                                    bind:value={form.strand}
                                    bind:entryId={
                                        form.education_catalog_entry_id
                                    }
                                    bind:entryVersion={
                                        form.education_catalog_entry_version
                                    }
                                    bind:choice={form.education_catalog_choice}
                                    useAcronym={false}
                                    allowOther
                                    required
                                    error={catalogIdentityError}
                                />
                            {:else}
                                <PreviousCourseSelect
                                    id="strand"
                                    label="Previous course"
                                    bind:value={form.strand}
                                    suggestions={intake_suggestions.programs}
                                    required
                                    error={form.errors.strand}
                                    disabled={form.processing}
                                />
                            {/if}
                        </div>
                    {:else}
                        <div class="space-y-4">
                            <div class="space-y-2">
                                <Label for="als_provider_name"
                                    >ALS provider / learning center <span
                                        class="text-destructive">*</span
                                    ></Label
                                ><Input
                                    id="als_provider_name"
                                    bind:value={form.als_provider_name}
                                    maxlength="255"
                                    required
                                    class="min-h-[44px]"
                                />{#if form.errors.als_provider_name}<p
                                        class="text-destructive text-sm"
                                    >
                                        {form.errors.als_provider_name}
                                    </p>{/if}
                            </div>
                            <SchoolAddressInput
                                id="als_provider_address"
                                label="ALS provider address"
                                bind:value={form.als_provider_address}
                                error={form.errors.als_provider_address}
                                disabled={form.processing}
                            />
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="space-y-2">
                                    <Label for="als_completion_month"
                                        >Completion month <span
                                            class="text-destructive">*</span
                                        ></Label
                                    ><select
                                        id="als_completion_month"
                                        bind:value={form.als_completion_month}
                                        required
                                        class="border-input bg-background flex min-h-11 w-full rounded-md border px-3 text-sm"
                                        ><option value="">Month</option
                                        >{#each Array.from({ length: 12 }, (_, i) => i + 1) as month}<option
                                                value={month}
                                                >{new Date(
                                                    2000,
                                                    month - 1,
                                                ).toLocaleString('en', {
                                                    month: 'long',
                                                })}</option
                                            >{/each}</select
                                    >{#if form.errors.als_completion_month}<p
                                            class="text-destructive text-sm"
                                        >
                                            {form.errors.als_completion_month}
                                        </p>{/if}
                                </div>
                                <div class="space-y-2">
                                    <Label for="als_completion_year"
                                        >Completion year <span
                                            class="text-destructive">*</span
                                        ></Label
                                    ><Input
                                        id="als_completion_year"
                                        type="number"
                                        min="1000"
                                        max="9999"
                                        bind:value={form.als_completion_year}
                                        required
                                        class="min-h-11"
                                    />{#if form.errors.als_completion_year}<p
                                            class="text-destructive text-sm"
                                        >
                                            {form.errors.als_completion_year}
                                        </p>{/if}
                                </div>
                            </div>
                        </div>
                    {/if}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2 sm:col-span-2">
                            <Label for="gwa">
                                {form.applicant_type === 'transferee'
                                    ? 'Recent TOR GWA'
                                    : 'General Weighted Average (GWA)'}
                                <span class="text-destructive">*</span>
                            </Label>
                            <div class="relative flex items-center">
                                <Input
                                    id="gwa"
                                    type="number"
                                    min={form.gwa_scale === 'percentage_100'
                                        ? 50
                                        : 1}
                                    max={form.gwa_scale === 'percentage_100'
                                        ? 100
                                        : form.gwa_scale === 'gpa_4_highest'
                                          ? 4
                                          : 5}
                                    step="0.01"
                                    bind:value={form.gwa}
                                    required
                                    class="min-h-11 pr-44"
                                />
                                <div
                                    class="absolute inset-y-1.5 right-1.5 flex items-center"
                                >
                                    <select
                                        id="gwa_scale"
                                        bind:value={form.gwa_scale}
                                        class="border-border/60 bg-muted/40 text-muted-foreground h-full rounded-md border px-2 text-xs font-medium"
                                        aria-label="Grading scale unit"
                                    >
                                        <option value="percentage_100"
                                            >0–100 (100 best)</option
                                        >
                                        <option value="ph_1_highest"
                                            >1–5 (1.00 best)</option
                                        >
                                        <option value="gpa_4_highest"
                                            >1–4 (4.00 best)</option
                                        >
                                        <option value="gpa_5_highest"
                                            >1–5 (5.00 best)</option
                                        >
                                    </select>
                                </div>
                            </div>
                            {#if form.errors.gwa}<p
                                    id="gwa-error"
                                    class="text-destructive text-sm"
                                    role="alert"
                                >
                                    {form.errors.gwa}
                                </p>{/if}
                        </div>
                    </div>
                    </div>
                </section>

                <section
                    id="apply-sec-4"
                    class="overflow-hidden rounded-xl border border-border bg-card-solid shadow-sm scroll-mt-24"
                    onfocusin={() => (activeStepId = 'apply-sec-4')}
                >
                    {@render stepCardHeader(4, 'Contact information & home address', 'Address', 'crimson')}
                    <div class="space-y-5 p-5 sm:p-6">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2 sm:col-span-2">
                            <Label for="phone"
                                >Phone <span
                                    class="text-muted-foreground font-normal"
                                    >(optional)</span
                                ></Label
                            >
                            <Input
                                id="phone"
                                type="tel"
                                bind:value={form.phone}
                                class="min-h-11"
                                placeholder="e.g. 09171234567"
                            />
                        </div>
                    </div>
                    <PhilippineAddressSelector
                        bind:address_line={form.address_line}
                        bind:city={form.city}
                        bind:province={form.province}
                        bind:zip_code={form.zip_code}
                        idPrefix="apply-addr"
                        label="Home address"
                        allowManual={false}
                        errors={form.errors}
                    />
                    </div>
                </section>

                <section
                    id="apply-sec-5"
                    class="overflow-hidden rounded-xl border border-border bg-card-solid shadow-sm scroll-mt-24"
                    data-tour="apply-program-preferences"
                    data-tour-spotlight
                    onfocusin={() => (activeStepId = 'apply-sec-5')}
                >
                    {@render stepCardHeader(5, 'Program preferences', 'Degree choices', 'pine')}
                    <div class="space-y-4 p-5 sm:p-6">
                    <div
                        class="border-border bg-muted text-muted-foreground rounded-lg border px-3.5 py-2.5 text-xs leading-relaxed"
                    >
                        Choose two distinct programs in order of preference.
                    </div>
                    <div class="space-y-3">
                        <div class="space-y-2">
                            <Label for="program_preference_1"
                                >First preference <span class="text-destructive"
                                    >*</span
                                ></Label
                            >
                            <select
                                id="program_preference_1"
                                bind:value={form.program_preference_1}
                                required
                                aria-invalid={Boolean(
                                    form.errors.program_preference_1,
                                )}
                                aria-describedby={form.errors
                                    .program_preference_1
                                    ? 'program-preference-1-error'
                                    : undefined}
                                class="border-input bg-background flex min-h-[44px] w-full rounded-md border px-3 text-sm"
                            >
                                <option value="" disabled
                                    >Select a program</option
                                >
                                {#each programs as program (program.code)}<option
                                        value={program.code}
                                        >{program.name} ({program.code})</option
                                    >{/each}
                            </select>
                            {#if form.errors.program_preference_1}<p
                                    id="program-preference-1-error"
                                    class="text-destructive text-sm"
                                    role="alert"
                                >
                                    {form.errors.program_preference_1}
                                </p>{/if}
                        </div>
                        <div class="space-y-2">
                            <Label for="program_preference_2"
                                >Second preference <span
                                    class="text-destructive">*</span
                                ></Label
                            >
                            <select
                                id="program_preference_2"
                                bind:value={form.program_preference_2}
                                required
                                aria-invalid={Boolean(
                                    form.errors.program_preference_2,
                                )}
                                aria-describedby={form.errors
                                    .program_preference_2
                                    ? 'program-preference-2-error'
                                    : undefined}
                                class="border-input bg-background flex min-h-[44px] w-full rounded-md border px-3 text-sm"
                            >
                                <option value="" disabled
                                    >Select a different program</option
                                >
                                {#each optionsFor2 as program (program.code)}<option
                                        value={program.code}
                                        >{program.name} ({program.code})</option
                                    >{/each}
                            </select>
                            {#if form.errors.program_preference_2}<p
                                    id="program-preference-2-error"
                                    class="text-destructive text-sm"
                                    role="alert"
                                >
                                    {form.errors.program_preference_2}
                                </p>{/if}
                        </div>
                    </div>
                    </div>
                </section>
                <div
                    id="apply-sec-6"
                    class="overflow-hidden rounded-xl border border-border bg-card-solid shadow-sm scroll-mt-24"
                    onfocusin={() => (activeStepId = 'apply-sec-6')}
                >
                    {@render stepCardHeader(6, 'Status & equity declarations', 'CHED / UniFAST')}
                    <div class="p-5 sm:p-6">
                        <ApplicantStatusDeclarationsSection
                            bind:indigenousPeoplesStatus={
                                form.indigenous_peoples_status
                            }
                            bind:culturalMinorityGroup={form.cultural_minority_group}
                            bind:pwdStatus={form.pwd_status}
                            bind:soloParentStatus={form.solo_parent_status}
                            bind:fourPsStatus={form.four_ps_status}
                            culturalGroupSuggestions={intake_suggestions?.cultural_groups ||
                                []}
                            errors={form.errors}
                            disabled={form.processing}
                        />
                    </div>
                </div>

                <section
                    id="apply-sec-7"
                    class="overflow-hidden rounded-xl border border-border bg-card-solid shadow-sm scroll-mt-24"
                    onfocusin={() => (activeStepId = 'apply-sec-7')}
                >
                    {@render stepCardHeader(7, 'Documents & privacy consent', 'Required', 'crimson')}
                    <div class="space-y-5 p-5 sm:p-6">
                {#if document_uploads_enabled}
                    <AdmissionDocumentUploads
                        items={documentItems}
                        draftContext={{
                            academic_cycle_id: cycle?.id,
                            application_window_id: window?.id,
                        }}
                        privacyPolicy={privacy_policy}
                        applicantType={form.applicant_type}
                        termsAccepted={form.terms_accepted}
                        declarations={documentFacts}
                        submissionStarted={form.processing ||
                            documentSubmitStarted}
                        onDraft={rememberDocumentDraft}
                        onHandle={rememberDocumentHandle}
                        onPhotoSelection={rememberPhotoSelection}
                    />
                    {#if documentAvailabilityError}
                        <p role="status" class="text-muted-foreground text-sm">
                            {documentAvailabilityError}
                        </p>
                    {/if}
                {/if}

                <div
                    class="bg-muted space-y-3 rounded-lg border border-border px-4 py-4"
                >
                    <label class="flex items-start gap-3 text-sm leading-6">
                        <input
                            type="checkbox"
                            bind:checked={form.terms_accepted}
                            class="mt-1 size-4 accent-primary"
                            required
                        />
                        <span>
                            I certify that the information provided is true and
                            complete, and I have read and agree to the
                            <button
                                type="button"
                                class="text-primary font-semibold underline underline-offset-4"
                                onclick={() => (policyDialogOpen = true)}
                            >
                                Privacy Policy
                            </button>
                            (including personal and academic background data, with
                            physical Form 138 / TOR verification at the Registrar).
                        </span>
                    </label>
                    {#if form.errors.terms_accepted}
                        <p class="text-destructive text-sm">
                            {form.errors.terms_accepted}
                        </p>
                    {/if}
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <span class="text-xs text-muted-foreground">
                        An offline access key and printable reference code are issued immediately after submitting.
                    </span>
                    <Button
                        type="submit"
                        class="min-h-11 w-full px-6 sm:w-auto"
                        disabled={form.processing}
                    >
                        {form.processing ? 'Submitting…' : 'Submit application'}
                    </Button>
                </div>
                    </div>
                </section>
            </form>
            </div>
        {/if}
    </div>

    <Dialog.Root bind:open={policyDialogOpen}>
        <Dialog.Content
            class="border-border/80 bg-card flex max-h-[88dvh] w-[calc(100vw-1.5rem)] max-w-none flex-col overflow-hidden rounded-2xl border p-0 shadow-2xl sm:max-h-[85vh] sm:w-full sm:max-w-2xl md:max-w-3xl"
        >
            <Dialog.Header
                class="border-border/60 bg-muted/30 shrink-0 border-b p-4 pr-11 sm:p-5 sm:pr-12"
            >
                <div class="flex items-center gap-2.5">
                    <div
                        class="bg-primary/10 border-primary/20 text-primary flex size-8 shrink-0 items-center justify-center rounded-lg border"
                    >
                        <ShieldCheck class="size-4.5" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <Dialog.Title
                            class="text-foreground text-sm leading-snug font-bold break-words sm:text-lg"
                        >
                            {privacy_policy?.title ??
                                'Institutional Privacy Policy'}
                        </Dialog.Title>
                        <Dialog.Description
                            class="text-muted-foreground mt-0.5 truncate text-xs"
                        >
                            Data Privacy Act of 2012 (RA 10173) &bull; Verified
                            Institutional Notice
                        </Dialog.Description>
                    </div>
                </div>
            </Dialog.Header>

            <div
                class="flex-1 space-y-4 overflow-y-auto overscroll-contain p-4 text-sm leading-relaxed sm:p-6"
            >
                <div
                    class="border-primary/20 bg-primary/5 flex items-start gap-3 rounded-xl border p-3.5 sm:p-4"
                >
                    <Lock class="text-primary mt-0.5 size-4 shrink-0" />
                    <div class="text-muted-foreground text-xs leading-relaxed">
                        <p class="text-foreground font-semibold">
                            Compliance & Credential Notice
                        </p>
                        <p class="mt-0.5">
                            Please review this statutory policy carefully before
                            accepting. Personal and academic background
                            information is collected for admissions review.
                            Physical Form 138 / TOR documents are verified at
                            the Registrar.
                        </p>
                    </div>
                </div>

                {#if policySections.length > 0}
                    {#each policySections as sec}
                        {#if sec.heading}
                            <div
                                class="border-border/60 bg-muted/20 space-y-2.5 rounded-xl border p-4"
                            >
                                <h4
                                    class="text-primary flex items-center gap-2 font-mono text-xs font-bold tracking-wider uppercase"
                                >
                                    <span
                                        class="bg-primary size-1.5 shrink-0 rounded-full"
                                    ></span>
                                    {sec.heading}
                                </h4>
                                <div
                                    class="text-foreground/90 space-y-1.5 text-xs leading-relaxed"
                                >
                                    {#each sec.body.split('\n') as line}
                                        {#if line.trim().startsWith('•')}
                                            <div
                                                class="flex items-start gap-2 pl-1 sm:pl-2"
                                            >
                                                <span
                                                    class="bg-primary/70 mt-1.5 size-1.5 shrink-0 rounded-full"
                                                ></span>
                                                <span class="flex-1"
                                                    >{line
                                                        .trim()
                                                        .replace(
                                                            /^•\s*/,
                                                            '',
                                                        )}</span
                                                >
                                            </div>
                                        {:else if line.trim()}
                                            <p>{line.trim()}</p>
                                        {/if}
                                    {/each}
                                </div>
                            </div>
                        {:else}
                            <div
                                class="text-muted-foreground border-border/40 border-b p-3 pb-3 text-xs leading-relaxed"
                            >
                                <p class="whitespace-pre-wrap">{sec.body}</p>
                            </div>
                        {/if}
                    {/each}
                {:else}
                    <div class="text-muted-foreground p-4 text-center text-xs">
                        No privacy policy has been published yet. Contact the
                        Registrar’s office before applying.
                    </div>
                {/if}
            </div>

            <Dialog.Footer
                class="border-border/60 bg-muted/40 m-0 flex w-full shrink-0 flex-col-reverse items-stretch justify-between gap-2 border-t p-3 sm:flex-row sm:items-center sm:gap-3 sm:rounded-b-2xl sm:p-4"
            >
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11 w-full px-4 sm:min-h-10 sm:w-auto"
                    onclick={() => (policyDialogOpen = false)}
                >
                    Close & Return
                </Button>
                <Button
                    type="button"
                    variant="default"
                    class="min-h-11 w-full gap-2 px-4 sm:min-h-10 sm:w-auto"
                    onclick={() => {
                        form.terms_accepted = true;
                        policyDialogOpen = false;
                    }}
                >
                    <CheckCircle2 class="size-4" />
                    I Agree & Accept Policy
                </Button>
            </Dialog.Footer>
        </Dialog.Content>
    </Dialog.Root>

    <ExistingApplicationConflictModal
        bind:open={conflictModalOpen}
        conflict={application_conflict}
        onClose={() => (conflictModalOpen = false)}
    />

    <XiamNpcDialog
        tourKey="applicant-apply-guide"
        context={tourContext}
        bind:open={tourOpen}
    />
</HomeLayout>
