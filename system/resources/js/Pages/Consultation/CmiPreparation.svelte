<script>
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
    import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
    import { Button } from '@/Components/ui/button';
    import { Link, router, usePoll } from '@inertiajs/svelte';
    import { onDestroy } from 'svelte';
    import { governanceError, governanceRequest } from '@/lib/governanceRequests';
    import { formatValue } from '@/lib/cmi-consultation.svelte.js';
    import {
        courseStatusEntriesForStudent,
        exactPreviewConfirmation,
        isPreparationPairSelectable,
        loadCourseStatusesProgressively,
        MAX_CMI_PREPARATION_PAIRS,
        preparationPairKey,
        previewMatchesSelection,
        togglePreparationPair,
    } from '@/lib/cmi-preparation.svelte.js';

    let {
        session,
        students,
        summary = {},
        session_preparation = null,
        preview_url,
        prepare_url,
    } = $props();

    let courseStatusesByAttempt = $state({});
    let statusErrorsByAttempt = $state({});
    let deniedAttempts = $state([]);
    let statusLoading = $state(false);
    let currentRosterKey = '';
    let currentSessionId = null;
    let statusRequestController = null;
    let pendingPollTimer = null;
    let visibleCurrentCount = $derived(
        Object.values(courseStatusesByAttempt)
            .flat()
            .filter((program) => program?.result_state === 'current').length,
    );
    let expandedAttempts = $state([]);
    let selectedPairs = $state([]);
    let preview = $state(null);
    let previewing = $state(false);
    let preparing = $state(false);
    let pageLoading = $state(false);
    let error = $state('');
    let notice = $state('');
    let preparationResult = $state(null);
    let awaitingPrepareRefresh = $state(false);
    let observedPage = $state(1);
    let uncertainReviewCandidate = $state(null);
    let uncertainReviewAcknowledged = $state(false);
    let walkthroughOpen = $state(false);
    let resumingSessionPreparation = $state(false);

    const cmiPreparationGuide = {
        id: 'consultation-cmi-preparation',
        revision: 1,
        title: 'CMI Preparation Guide',
        domain: 'consultation',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps: [
            {
                id: 'overview',
                phase: 'overview',
                title: 'CMI preparation status',
                text: 'This page shows status for assigned student-course pairs. Reading, refreshing, and changing pages do not start preparation; choose and preview exact pairs before explicitly submitting preparation work.',
                emotion: 'hi',
                speechMode: 'typewriter',
                target: { dataTour: 'cmi-preparation-status', scopeKey: 'cmi-preparation' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'sensitive-work' } },
            },
            {
                id: 'sensitive-work',
                phase: 'guidance',
                title: 'Task-local guidance',
                text: 'Student identities, course details, exact pair previews, uncertain-outcome reviews, and preparation actions stay on the page and are not spotlighted. Close this guide before continuing a protected preparation task.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: { kind: 'complete' } },
            },
        ],
    };
    const selectedCount = $derived(selectedPairs.length);
    const previewIsExact = $derived(
        previewMatchesSelection(preview, selectedPairs),
    );
    const preparationTaskProtected = $derived(
        selectedPairs.length > 0 || previewing || preparing || awaitingPrepareRefresh || previewIsExact || Boolean(uncertainReviewCandidate),
    );
    const { start: startStatusPolling, stop: stopStatusPolling } = usePoll(
        5000,
        { only: ['summary', 'session_preparation'], preserveState: true, preserveScroll: true },
        { autoStart: false },
    );


    const stateLabels = {
        current: 'Current result',
        historical: 'Historical result',
        unevaluated: 'Not evaluated',
        unavailable: 'Unavailable',
        pending: 'Pending',
        claimed: 'Claimed for preparation',
        joined: 'Already in progress',
        succeeded: 'Completed',
        skipped_current: 'Current result kept',
        failed: 'Failed',
        uncertain: 'Outcome uncertain',
    };

    function resultLabel(program) {
        const state = program?.result_state ?? program?.state;
        return stateLabels[state] ?? 'Unavailable';
    }

    function latestAttemptState(program) {
        return program?.latest_attempt?.result_state ??
            program?.latest_attempt?.state ??
            program?.latest_attempt?.status ??
            null;
    }
    function isUncertainProgram(program) {
        return (
            program?.result_state !== 'current' &&
            (program?.result_state === 'uncertain' ||
                latestAttemptState(program) === 'uncertain')
        );
    }


    function courseStatusesFor(student) {
        if (deniedAttempts.includes(String(student?.attempt_id))) return [];
        return courseStatusesByAttempt[String(student?.attempt_id)]
            ?? student?.course_statuses
            ?? [];
    }

    function statusUrlsFor(student, pendingOnly = false) {
        if (deniedAttempts.includes(String(student?.attempt_id))) return [];
        return courseStatusEntriesForStudent(
            student,
            courseStatusesFor(student),
            pendingOnly,
            summary?.pending_course_pairs ?? [],
        );
    }
    function replaceCourseStatus(attemptId, program) {
        const key = String(attemptId);
        const statuses = courseStatusesByAttempt[key] ?? [];
        const existingIndex = statuses.findIndex(
            (item) => String(item.id) === String(program.id),
        );
        courseStatusesByAttempt = {
            ...courseStatusesByAttempt,
            [key]: existingIndex < 0
                ? [...statuses, program]
                : statuses.map((item, index) => index === existingIndex ? program : item),
        };
    }

    function removeCourseStatus(attemptId, programId) {
        const key = String(attemptId);
        courseStatusesByAttempt = {
            ...courseStatusesByAttempt,
            [key]: (courseStatusesByAttempt[key] ?? []).filter(
                (item) => String(item.id) !== String(programId),
            ),
        };
    }

    async function fetchCourseStatuses(pendingOnly = false, onlyPairs = null) {
        if (statusLoading) return;
        const studentsOnPage = students?.data ?? [];
        const pairKeys = onlyPairs === null
            ? null
            : new Set(onlyPairs.map((pair) => `${pair.attempt_id}:${pair.program_id}`));
        const entries = studentsOnPage.flatMap((student) =>
            statusUrlsFor(student, pendingOnly)
                .filter((entry) => pairKeys === null || pairKeys.has(`${student.attempt_id}:${entry.program_id}`))
                .map((entry) => ({
                    ...entry,
                    attempt_id: student.attempt_id,
                })),
        );
        if (entries.length === 0) return;

        statusRequestController?.abort();
        const controller = new AbortController();
        statusRequestController = controller;
        statusLoading = true;
        await loadCourseStatusesProgressively(entries, {
            signal: controller.signal,
            shouldSkip: (entry) => deniedAttempts.includes(String(entry.attempt_id)),
            request: (url, signal) => governanceRequest(url, undefined, signal),
            onSuccess: (entry, response) => {
                const program = response?.program;
                if (
                    response?.version !== 'cmi-course-status-v1' ||
                    !program ||
                    String(program.id) !== String(entry.program_id)
                ) {
                    const hadSelection = selectedPairs.some(
                        (pair) => String(pair.attempt_id) === String(entry.attempt_id)
                            && String(pair.program_id) === String(entry.program_id),
                    );
                    removeCourseStatus(entry.attempt_id, entry.program_id);
                    selectedPairs = selectedPairs.filter(
                        (pair) => !(String(pair.attempt_id) === String(entry.attempt_id)
                            && String(pair.program_id) === String(entry.program_id)),
                    );
                    if (
                        String(uncertainReviewCandidate?.attempt_id) === String(entry.attempt_id)
                        && String(uncertainReviewCandidate?.program_id) === String(entry.program_id)
                    ) {
                        uncertainReviewCandidate = null;
                        uncertainReviewAcknowledged = false;
                    }
                    preview = null;
                    error = 'A course status response did not match its authorized student and course; the affected course status was cleared.';
                    if (hadSelection) notice = 'Selection cleared because the returned course status did not match the selected pair.';
                    return;
                }
                replaceCourseStatus(entry.attempt_id, program);
                statusErrorsByAttempt = {
                    ...statusErrorsByAttempt,
                    [String(entry.attempt_id)]: '',
                };
            },
            onFailure: (entry, failure) => {
                if (failure?.status === 403) {
                    deniedAttempts = [...new Set([...deniedAttempts, String(entry.attempt_id)])];
                    delete courseStatusesByAttempt[String(entry.attempt_id)];
                    courseStatusesByAttempt = { ...courseStatusesByAttempt };
                    statusErrorsByAttempt = {
                        ...statusErrorsByAttempt,
                        [String(entry.attempt_id)]: 'Current access to this student and course could not be confirmed. Private course statuses were cleared.',
                    };
                    if (String(uncertainReviewCandidate?.attempt_id) === String(entry.attempt_id)) {
                        uncertainReviewCandidate = null;
                        uncertainReviewAcknowledged = false;
                    }
                    if (selectedPairs.some((pair) => String(pair.attempt_id) === String(entry.attempt_id))) {
                        clearSelection('Selection cleared because access to a selected student case could no longer be confirmed.');
                    }
                    error = 'Current access to this student and course could not be confirmed. Private course statuses were cleared.';
                    return;
                }

                if (failure?.status === 409) {
                    removeCourseStatus(entry.attempt_id, entry.program_id);
                    selectedPairs = selectedPairs.filter(
                        (pair) => !(String(pair.attempt_id) === String(entry.attempt_id)
                            && String(pair.program_id) === String(entry.program_id)),
                    );
                    if (
                        String(uncertainReviewCandidate?.attempt_id) === String(entry.attempt_id)
                        && String(uncertainReviewCandidate?.program_id) === String(entry.program_id)
                    ) {
                        uncertainReviewCandidate = null;
                        uncertainReviewAcknowledged = false;
                    }
                    preview = null;
                    statusErrorsByAttempt = {
                        ...statusErrorsByAttempt,
                        [String(entry.attempt_id)]: 'The course source changed. Its status was cleared; refresh and review the current course state before selecting it.',
                    };
                    error = 'The course source changed. Its status was cleared; refresh and review the current course state before selecting it.';
                    return;
                }

                statusErrorsByAttempt = {
                    ...statusErrorsByAttempt,
                    [String(entry.attempt_id)]: governanceError(failure),
                };
                error = governanceError(failure);
            },
        });
        if (statusRequestController === controller) {
            statusRequestController = null;
            statusLoading = false;
        }
    }

    function validCurrentResult(program) {
        const result = program?.current_result;
        return (
            program?.result_state === 'current' &&
            result?.prediction_origin === 'genuine_tabpfn' &&
            typeof result.cohort_identity === 'string' &&
            result.cohort_identity.length > 0 &&
            typeof result.index === 'number' &&
            Number.isFinite(result.index) &&
            result.index >= 0 &&
            result.index <= 100
        );
    }

    function toggleStudent(attemptId) {
        expandedAttempts = expandedAttempts.includes(String(attemptId))
            ? expandedAttempts.filter((id) => id !== String(attemptId))
            : [...expandedAttempts, String(attemptId)];
    }

    function isSelected(pair) {
        const key = preparationPairKey(pair);
        return selectedPairs.some(
            (selected) => preparationPairKey(selected) === key,
        );
    }

    function togglePair(student, program) {
        const pair = {
            attempt_id: student.attempt_id,
            program_id: program.id,
            context_digest: program.context_digest,
        };
        const result = togglePreparationPair(selectedPairs, pair);
        if (result.limitReached) {
            notice = `You can select no more than ${MAX_CMI_PREPARATION_PAIRS} explicit student-course pairs.`;
            return;
        }
        selectedPairs = result.selectedPairs;
        preview = null;
        preparationResult = null;
        error = '';
        notice = '';
    }

    function openUncertainReview(student, program) {
        if (
            !isUncertainProgram(program) ||
            program.review_retry_allowed !== true ||
            program.eligibility?.status !== 'eligible' ||
            typeof program.context_digest !== 'string' ||
            program.context_digest.length === 0
        )
            return;
        uncertainReviewCandidate = {
            attempt_id: student.attempt_id,
            program_id: program.id,
            context_digest: program.context_digest,
        };
        uncertainReviewAcknowledged = false;
        notice = '';
        error = '';
    }

    function confirmReviewedUncertainPair() {
        if (!uncertainReviewCandidate || !uncertainReviewAcknowledged) return;
        const review = uncertainReviewCandidate;
        const student = students.data.find(
            (item) => String(item.attempt_id) === String(review.attempt_id),
        );
        const program = courseStatusesFor(student).find(
            (item) => String(item.id) === String(review.program_id),
        );
        if (
            !student ||
            !program ||
            !isUncertainProgram(program) ||
            program.review_retry_allowed !== true ||
            program.eligibility?.status !== 'eligible' ||
            program.context_digest !== review.context_digest
        ) {
            uncertainReviewCandidate = null;
            uncertainReviewAcknowledged = false;
            notice = 'The uncertain attempt or pinned context changed. Refresh statuses and review the current course state before requesting a new attempt.';
            return;
        }
        const pair = {
            attempt_id: student.attempt_id,
            program_id: program.id,
            context_digest: program.context_digest,
            reviewed_new_attempt: true,
        };
        if (
            selectedPairs.some(
                (selected) =>
                    preparationPairKey(selected) === preparationPairKey(pair),
            )
        ) {
            uncertainReviewCandidate = null;
            uncertainReviewAcknowledged = false;
            notice = `The reviewed pair for ${student.application_no} · ${program.code} is already selected.`;
            return;
        }
        const result = togglePreparationPair(selectedPairs, pair);
        if (result.limitReached) {
            notice = `You can select no more than ${MAX_CMI_PREPARATION_PAIRS} explicit student-course pairs.`;
            return;
        }
        selectedPairs = result.selectedPairs;
        preview = null;
        preparationResult = null;
        uncertainReviewCandidate = null;
        uncertainReviewAcknowledged = false;
        notice = `Explicitly reviewed a new attempt for ${student.application_no} · ${program.code}. The prior outcome was uncertain; no automatic retry occurred.`;
    }

    function clearSelection(message = '') {
        selectedPairs = [];
        preview = null;
        preparationResult = null;
        notice = message;
    }

    async function requestPreview() {
        if (
            previewing ||
            preparing ||
            selectedPairs.length === 0 ||
            selectedPairs.length > MAX_CMI_PREPARATION_PAIRS
        )
            return;
        previewing = true;
        error = '';
        notice = '';
        try {
            const response = await governanceRequest(preview_url, {
                pairs: selectedPairs,
            });
            if (!previewMatchesSelection(response, selectedPairs)) {
                clearSelection(
                    'The server preview did not match the exact selected pairs. Selection was cleared; review current course status and select again.',
                );
                error = 'The exact pair preview could not be verified.';
                return;
            }
            preview = response;
        } catch (failure) {
            error = governanceError(failure);
        } finally {
            previewing = false;
        }
    }

    async function confirmPreparation() {
        if (preparing || previewing || !previewIsExact) return;
        const payload = exactPreviewConfirmation(preview, selectedPairs);
        if (!payload) {
            clearSelection(
                'The preview no longer matches the selected pairs. Selection was cleared; review the current page and select again.',
            );
            error = 'Preparation was not submitted because its preview is stale.';
            return;
        }
        preparing = true;
        error = '';
        notice = '';
        try {
            preparationResult = await governanceRequest(prepare_url, payload);
            const preparedPairs = [...selectedPairs];
            preview = null;
            selectedPairs = [];
            notice = `Preparation submitted for ${preparationResult.claimed_count ?? 0} exact pair(s); ${preparationResult.skipped_current_count ?? 0} current result(s) were skipped.`;
            const hasQueuedWork =
                (preparationResult.claimed_count ?? 0) > 0 ||
                (preparationResult.pairs ?? []).some((pair) =>
                    ['claimed', 'joined'].includes(pair.state),
                );
            if (hasQueuedWork) {
                awaitingPrepareRefresh = true;
                router.reload({
                    only: ['students', 'summary', 'session_preparation'],
                    preserveState: true,
                    preserveScroll: true,
                    onFinish: () => {
                        awaitingPrepareRefresh = false;
                        void fetchCourseStatuses(
                            false,
                            preparedPairs.map(({ attempt_id, program_id }) => ({ attempt_id, program_id })),
                        );
                    },
                });
            }
        } catch (failure) {
            error = governanceError(failure);
        } finally {
            preparing = false;
        }
    }

    function goToPage(page) {
        if (pageLoading || page < 1 || page > students.last_page) return;
        if (selectedPairs.length > 0 && !previewIsExact) {
            clearSelection(
                'Selection cleared because no exact server preview was visible when changing pages. Select pairs and preview them before continuing across pages.',
            );
        }
        if (uncertainReviewCandidate) {
            uncertainReviewCandidate = null;
            uncertainReviewAcknowledged = false;
            notice = 'Uncertain-attempt review closed because the student page changed. Reopen and review the current pinned course context.';
        }
        pageLoading = true;
        router.get(
            `/consultation/sessions/${session.id}/cmi-preparation`,
            { page },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: () => (pageLoading = false),
            },
        );
    }

    function refreshStatuses() {
        statusRequestController?.abort();
        statusRequestController = null;
        statusLoading = false;
        statusErrorsByAttempt = {};
        deniedAttempts = [];
        error = '';
        router.reload({
            only: ['students', 'summary', 'session_preparation'],
            preserveState: true,
            preserveScroll: true,
            onFinish: () => void fetchCourseStatuses(false),
        });
    }
    async function resumeSessionPreparation() {
        const url = session_preparation?.can_resume === true
            ? session_preparation.resume_url
            : null;
        if (!url || resumingSessionPreparation) return;

        resumingSessionPreparation = true;
        awaitingPrepareRefresh = true;
        error = '';
        notice = '';
        try {
            await governanceRequest(url, {});
            notice = 'Session preparation dispatch was resumed. Individual course results remain independently tracked.';
            router.reload({
                only: ['students', 'summary', 'session_preparation'],
                preserveState: true,
                preserveScroll: true,
                onFinish: () => {
                    awaitingPrepareRefresh = false;
                    resumingSessionPreparation = false;
                    void fetchCourseStatuses(true);
                },
            });
        } catch (failure) {
            awaitingPrepareRefresh = false;
            resumingSessionPreparation = false;
            error = governanceError(failure);
        }
    }

    $effect(() => {
        const rosterKey = [
            session?.id,
            students?.current_page,
            ...(students?.data ?? []).map((student) =>
                `${student.attempt_id}:${(student.course_status_urls ?? []).map((entry) => entry.program_id).join(',')}`,
            ),
        ].join('|');
        if (rosterKey === currentRosterKey) return;

        const sessionChanged = currentSessionId !== null
            && String(currentSessionId) !== String(session?.id);
        currentSessionId = session?.id ?? null;
        currentRosterKey = rosterKey;
        statusRequestController?.abort();
        statusRequestController = null;
        statusLoading = false;
        courseStatusesByAttempt = {};
        statusErrorsByAttempt = {};
        deniedAttempts = [];
        if (sessionChanged) clearSelection('Selection cleared because the Release Day session changed.');
        void fetchCourseStatuses(false);
    });
    $effect(() => {
        const pendingPairs = summary?.pending_pairs;
        const coordinatorState = session_preparation?.state;
        const hasPendingWork = (typeof pendingPairs === 'number' && pendingPairs > 0)
            || (summary?.pending_course_pairs?.length ?? 0) > 0
            || ['queued', 'processing'].includes(coordinatorState)
            || awaitingPrepareRefresh;
        if (hasPendingWork) {
            startStatusPolling();
            if (pendingPollTimer === null) {
                pendingPollTimer = setInterval(() => {
                    void fetchCourseStatuses(true);
                }, 5000);
            }
        } else {
            stopStatusPolling();
            if (pendingPollTimer !== null) {
                clearInterval(pendingPollTimer);
                pendingPollTimer = null;
            }
        }
    });
    onDestroy(() => {
        statusRequestController?.abort();
        if (pendingPollTimer !== null) clearInterval(pendingPollTimer);
    });
</script>

<StaffLayout>
    <main class="mx-auto w-full max-w-6xl min-w-0 space-y-5 px-4 py-5 sm:px-6" data-xiam-surface="cmi-preparation" data-walkthrough-blocker={preparationTaskProtected ? 'true' : undefined}>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <PageHeaderBar title="CMI preparation" description={`Release Day · ${session?.code ?? session?.name ?? 'Session'}`} />
            {#if !preparationTaskProtected}
                <TourTriggerGlyph tourKey="consultation-cmi-preparation" pageKey="tour:consultation-cmi-preparation" revision={1} label="CMI preparation guide" location="beside the page heading" onclick={() => (walkthroughOpen = true)} />
            {/if}
        </div>
        <Link href={`/consultation/sessions/${session.id}`} class="text-primary focus-visible:ring-ring inline-flex min-h-11 items-center rounded underline underline-offset-4 focus-visible:ring-2 focus-visible:outline-none">Return to Release Day session roster</Link>
        <XiamNpcDialog tourKey="consultation-cmi-preparation" pageKey="tour:consultation-cmi-preparation" definition={cmiPreparationGuide} context={{}} canAskAi={false} bind:open={walkthroughOpen} />

        <section class="border-border bg-card space-y-3 rounded-xl border p-4 sm:p-5" aria-label="Preparation overview">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-foreground font-semibold" data-tour="cmi-preparation-status" data-tour-spotlight>Current course status</h2>
                    <p class="text-muted-foreground mt-1 text-sm">Manual preparation uses only exact student-course pairs you select. Publishing a session separately queues eligible assigned pairs; reads, pagination, and refresh never start work.</p>
                </div>
                <Button type="button" variant="outline" class="min-h-11" onclick={refreshStatuses}>Refresh statuses</Button>
            </div>
            <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-3 xl:grid-cols-5">
                <div><dt class="text-muted-foreground">Students on this page</dt><dd class="font-semibold tabular-nums">{students?.data?.length ?? 0}</dd></div>
                <div><dt class="text-muted-foreground">All assigned students</dt><dd class="font-semibold tabular-nums">{students?.total ?? 0}</dd></div>
                <div><dt class="text-muted-foreground">Selected pairs</dt><dd class="font-semibold tabular-nums">{selectedCount} / {MAX_CMI_PREPARATION_PAIRS}</dd></div>
                <div><dt class="text-muted-foreground">Current results loaded on this page</dt><dd class="font-semibold tabular-nums">{visibleCurrentCount}</dd></div>
                <div><dt class="text-muted-foreground">{summary.pending_pairs_scope === 'page' ? 'Pairs in progress on this page' : 'Pairs in progress in this session'}</dt><dd class="font-semibold tabular-nums">{typeof summary.pending_pairs === 'number' ? summary.pending_pairs : '—'}</dd></div>
            </dl>
        </section>

        {#if session_preparation?.available === false}
            <section class="border-border bg-card space-y-2 rounded-xl border p-4 sm:p-5" aria-label="Release Day preparation progress">
                <h2 class="font-semibold">Release Day course preparation dispatch</h2>
                <p class="text-muted-foreground text-sm">Session-wide dispatch details are unavailable under your current CMI case and course authority.</p>
            </section>
        {:else if session_preparation}
            <section class="border-border bg-card space-y-2 rounded-xl border p-4 sm:p-5" aria-label="Release Day preparation progress" aria-live="polite">
                <h2 class="font-semibold">Release Day course preparation dispatch</h2>
                {#if session_preparation.is_current !== true}
                    <p role="status" class="text-sm">Historical request for published session version {session_preparation.published_version}; current session is {session.status} version {session.version}. This progress is not a status claim for current assignments.</p>
                {/if}
                {#if session_preparation.state === 'queued'}
                    <p class="text-sm">The assignment scan is queued. Course results remain individually labeled below.</p>
                {:else if session_preparation.state === 'processing'}
                    <p class="text-sm">Scanning assigned students and submitting eligible pairs to the CMI queue. Queue submission is not a completed result.</p>
                {:else if session_preparation.state === 'completed'}
                    <p class="text-sm">The assignment scan finished. This does not mean all course evaluations are complete; each current, pending, failed, or uncertain state is shown per course below.</p>
                {:else if session_preparation.state === 'failed'}
                    <p role="alert" class="text-destructive text-sm">{session_preparation.failure_message ?? 'The dispatch stopped for a reason that cannot be displayed. Review current session and course states or contact support.'} Individual course states below remain authoritative.</p>
                {/if}
                <p class="text-muted-foreground text-xs">{session_preparation.is_current === true ? 'Current dispatch' : 'Historical dispatch'} · Assignments scanned: {session_preparation.assignments_processed} · Eligible pairs: {session_preparation.eligible_pair_count} · Submitted to queue: {session_preparation.queued_pair_count} · Current results kept: {session_preparation.skipped_current_count} · Held pairs: {session_preparation.held_pair_count}</p>
                {#if session_preparation.can_resume === true && session_preparation.resume_url}
                    <Button type="button" variant="outline" class="min-h-11" disabled={resumingSessionPreparation} onclick={resumeSessionPreparation}>{resumingSessionPreparation ? 'Resuming dispatch…' : 'Resume session dispatch'}</Button>
                {/if}
            </section>
        {/if}
        {#if notice}<p role="status" class="border-border bg-muted/40 rounded-lg border p-3 text-sm">{notice}</p>{/if}
        {#if error}<p role="alert" class="border-destructive/40 text-destructive rounded-lg border p-3 text-sm">{error}</p>{/if}
        {#if uncertainReviewCandidate}
            {@const reviewStudent = students.data.find((item) => String(item.attempt_id) === String(uncertainReviewCandidate.attempt_id))}
            {@const reviewProgram = courseStatusesFor(reviewStudent).find((item) => String(item.id) === String(uncertainReviewCandidate.program_id))}
            <section class="border-warning/50 bg-card space-y-3 rounded-xl border p-4 sm:p-5" aria-label="Review uncertain CMI new attempt">
                <div>
                    <h2 class="font-semibold">Review and request a new attempt</h2>
                    <p class="text-muted-foreground mt-1 text-sm">The prior execution outcome is uncertain. No automatic retry occurred. This is a distinct, explicit new attempt request, not a retry of the previous inference.</p>
                </div>
                <p class="text-sm font-medium">{reviewStudent?.application_no} · {reviewStudent?.applicant_name} — {reviewProgram?.code} · {reviewProgram?.name}</p>
                <dl class="text-muted-foreground space-y-1 text-xs">
                    <dt>Current pinned context SHA-256</dt>
                    <dd class="break-all">{uncertainReviewCandidate.context_digest}</dd>
                </dl>
                <label class="focus-within:ring-ring flex min-h-11 items-center gap-2 rounded px-2 text-sm focus-within:ring-2">
                    <input type="checkbox" bind:checked={uncertainReviewAcknowledged} class="size-4 rounded border-border accent-primary" />
                    <span>I reviewed this uncertain outcome and request a separate new attempt for this exact student, course, and context.</span>
                </label>
                <div class="flex flex-wrap gap-2">
                    <Button type="button" class="min-h-11" disabled={!uncertainReviewAcknowledged || preparing || reviewProgram?.result_state !== 'uncertain' || reviewProgram?.review_retry_allowed !== true || reviewProgram?.context_digest !== uncertainReviewCandidate.context_digest} onclick={confirmReviewedUncertainPair}>Add reviewed new attempt</Button>
                    <Button type="button" variant="outline" class="min-h-11" onclick={() => { uncertainReviewCandidate = null; uncertainReviewAcknowledged = false; }}>Cancel review</Button>
                </div>
            </section>
        {/if}

        {#if selectedPairs.length > 0}
            <section class="border-border bg-card space-y-3 rounded-xl border p-4 sm:p-5" aria-label="Selected student-course pairs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold">Selected pairs ({selectedCount})</h2>
                    <Button type="button" variant="ghost" class="min-h-11" onclick={() => clearSelection('Selection cleared.')}>Clear selection</Button>
                </div>
                <ul class="space-y-2 text-sm">
                    {#each selectedPairs as pair (preparationPairKey(pair))}
                        {@const student = students.data.find((item) => String(item.attempt_id) === String(pair.attempt_id))}
                        {@const program = courseStatusesFor(student).find((item) => String(item.id) === String(pair.program_id))}
                        <li class="flex min-w-0 flex-wrap items-center justify-between gap-2 rounded-md border border-border/70 p-2">
                            <span class="min-w-0 break-words">{student?.application_no ?? `Attempt ${pair.attempt_id}`} · {program?.code ?? `Course ${pair.program_id}`}</span>
                            <span class="text-muted-foreground text-xs">{student ? 'On current page' : 'Included in exact preview'}{#if pair.reviewed_new_attempt} · Explicitly reviewed new attempt{/if}</span>
                        </li>
                    {/each}
                </ul>
                <p class="text-muted-foreground text-xs">{#if previewIsExact}The exact server preview remains visible below, so these explicit identities may be retained while changing pages.{:else}Selected identities are exact and explicit. Preview them before changing pages to retain them across pagination.{/if}</p>
                <Button type="button" class="min-h-11 w-full sm:w-auto" disabled={previewing || preparing || selectedCount > MAX_CMI_PREPARATION_PAIRS} onclick={requestPreview}>{previewing ? 'Checking exact pairs…' : previewIsExact ? 'Refresh exact preview' : 'Preview exact pairs'}</Button>
            </section>
        {/if}

        {#if previewIsExact}
            <section class="border-primary/40 bg-card space-y-3 rounded-xl border p-4 sm:p-5" aria-label="Exact preparation preview" aria-live="polite">
                <div>
                    <h2 class="font-semibold">Confirm these exact pairs</h2>
                    <p class="text-muted-foreground mt-1 text-sm">The server verified {preview.pair_count} explicit pair(s). No additional students or courses will be appended.</p>
                </div>
                <ul class="space-y-2 text-sm">
                    {#each preview.pairs as pair (preparationPairKey(pair))}
                        <li class="rounded-md border border-border/70 p-2">{pair.application_no} · {pair.applicant_name} — {pair.program_code} · {pair.program_name}{#if pair.reviewed_new_attempt}<span class="text-muted-foreground mt-1 block text-xs">Explicitly reviewed new attempt: prior outcome was uncertain; no automatic retry occurred.</span>{/if}</li>
                    {/each}
                </ul>
                <Button type="button" class="min-h-11 w-full sm:w-auto" disabled={preparing || preview.pair_count < 1 || preview.pair_count > MAX_CMI_PREPARATION_PAIRS} onclick={confirmPreparation}>{preparing ? 'Submitting exact pairs…' : `Prepare ${preview.pair_count} exact pair(s)`}</Button>
            </section>
        {/if}

        {#if preparationResult}
            <section class="border-border bg-card space-y-2 rounded-xl border p-4" role="status" aria-label="Preparation result">
                <h2 class="font-semibold">Preparation request accepted</h2>
                <p class="text-sm">Claimed: {preparationResult.claimed_count ?? 0} · Skipped current: {preparationResult.skipped_current_count ?? 0}</p>
                {#if preparationResult.pairs?.length}
                    <ul class="list-disc space-y-1 pl-5 text-sm">
                        {#each preparationResult.pairs as item, index (`${item.attempt_id}:${item.program_id}:${index}`)}<li>{item.application_no ?? `Attempt ${item.attempt_id}`} · {item.program_code ?? `Course ${item.program_id}`} — {resultLabel(item)}</li>{/each}
                    </ul>
                {/if}
            </section>
        {/if}

        <section class="space-y-3" aria-label="Assigned students">
            <h2 class="text-foreground text-lg font-semibold">Assigned students</h2>
            {#if students?.data?.length}
                <ul class="space-y-3">
                    {#each students.data as student (student.attempt_id)}
                        <li class="border-border bg-card min-w-0 rounded-xl border p-4 sm:p-5">
                            <button type="button" class="focus-visible:ring-ring flex min-h-11 w-full min-w-0 items-center justify-between gap-3 text-left focus-visible:ring-2 focus-visible:outline-none" aria-expanded={expandedAttempts.includes(String(student.attempt_id))} aria-controls={`student-courses-${student.attempt_id}`} onclick={() => toggleStudent(student.attempt_id)}>
                                <span class="min-w-0"><span class="block font-semibold">{student.applicant_name}</span><span class="text-muted-foreground block text-sm">{student.application_no}</span></span>
                                <span class="text-muted-foreground shrink-0 text-sm">{expandedAttempts.includes(String(student.attempt_id)) ? 'Hide courses' : `${courseStatusesFor(student).length} of ${(student.course_status_urls ?? []).length} courses · Show states`}</span>
                            </button>
                            {#if expandedAttempts.includes(String(student.attempt_id))}
                                <div id={`student-courses-${student.attempt_id}`} class="mt-3 space-y-2">
                                    {#if statusErrorsByAttempt[String(student.attempt_id)]}
                                        <p role="alert" class="border-destructive/30 text-destructive rounded-md border p-3 text-sm">{statusErrorsByAttempt[String(student.attempt_id)]}</p>
                                    {/if}
                                    {#if courseStatusesFor(student).length === 0 && statusLoading}
                                        <p role="status" class="text-muted-foreground rounded-md border p-3 text-sm">Loading authorized course states…</p>
                                    {:else if courseStatusesFor(student).length === 0 && (student.course_status_urls ?? []).length > 0 && !statusErrorsByAttempt[String(student.attempt_id)]}
                                        <p role="status" class="text-muted-foreground rounded-md border p-3 text-sm">Course states have not loaded yet. Refresh statuses to try again.</p>
                                    {:else if (student.course_status_urls ?? []).length === 0 && !statusErrorsByAttempt[String(student.attempt_id)]}
                                        <p class="text-muted-foreground rounded-md border p-3 text-sm">No authorized course status is available for this case.</p>
                                    {/if}
                                    {#each courseStatusesFor(student) as program (program.id)}
                                        {@const selectable = isPreparationPairSelectable(program)}
                                        {@const pair = { attempt_id: student.attempt_id, program_id: program.id, context_digest: program.context_digest }}
                                        <article class="border-border/70 flex min-w-0 flex-col gap-2 rounded-lg border p-3 sm:flex-row sm:items-start sm:justify-between">
                                            <div class="min-w-0 space-y-1">
                                                <h3 class="text-sm font-semibold">{program.code} · {program.name}</h3>
                                                <p class="text-muted-foreground text-sm">{resultLabel(program)}{#if validCurrentResult(program)} · Current CMI {formatValue(program.current_result.index)}%{/if}</p>
                                                {#if ['pending', 'claimed', 'failed', 'uncertain'].includes(latestAttemptState(program))}
                                                    <p class="text-muted-foreground text-xs">Latest attempt · {resultLabel({ state: latestAttemptState(program) })}; this does not replace the course’s current result state.</p>
                                                {/if}
                                                {#if program.result_state === 'historical'}<p class="text-muted-foreground text-xs">An earlier result exists; it is not current for this exact evidence and benchmark context.</p>{/if}
                                                {#if program.result_state === 'unavailable'}<p class="text-muted-foreground text-xs">This course is unavailable for a comparable evaluation. It is not a low or unfinished result.</p>{/if}
                                                {#if program.result_state === 'pending'}<p class="text-muted-foreground text-xs">A preparation command is pending. This page will not retry it.</p>{/if}
                                                {#if program.result_state === 'failed'}<p class="text-muted-foreground text-xs">The previous attempt failed. Review current status before selecting an explicit new pair.</p>{/if}
                                                {#if isUncertainProgram(program)}<p class="text-muted-foreground text-xs">The prior execution outcome is uncertain; automatic retry is unavailable. Use the separate reviewed new-attempt action only if authorized.</p>{/if}
                                                {#if program.eligibility?.status === 'unavailable'}
                                                    <ul class="text-muted-foreground list-disc pl-5 text-xs">{#each program.eligibility.blockers ?? [] as blocker (blocker.code)}<li>{blocker.message}</li>{/each}</ul>
                                                {:else if !program.execution?.allowed && program.execution?.reason}<p class="text-muted-foreground text-xs">CMI execution is currently unavailable; this does not change course eligibility. {program.execution.reason}</p>{/if}
                                            </div>
                                            <label class="focus-within:ring-ring flex min-h-11 shrink-0 items-center gap-2 rounded px-2 text-sm focus-within:ring-2">
                                                <input type="checkbox" aria-label={`Prepare ${student.application_no} for ${program.code}`} checked={isSelected(pair)} disabled={!selectable || preparing || previewing} onchange={() => togglePair(student, program)} class="size-4 rounded border-border accent-primary disabled:opacity-50" />
                                                <span>{program.result_state === 'current' ? 'Keep current result' : isUncertainProgram(program) ? 'Review required' : selectable ? 'Select pair' : 'Not selectable'}</span>
                                            </label>
                                            {#if isUncertainProgram(program) && program.review_retry_allowed === true && program.eligibility?.status === 'eligible'}
                                                <Button type="button" variant="outline" class="min-h-11" disabled={preparing || previewing} onclick={() => openUncertainReview(student, program)}>Review and request new attempt</Button>
                                            {/if}
                                        </article>
                                    {/each}
                                </div>
                            {/if}
                        </li>
                    {/each}
                </ul>
            {:else}
                <p class="border-border bg-card text-muted-foreground rounded-xl border p-5 text-sm">No currently assigned students are available in this session.</p>
            {/if}
        </section>

        <nav class="border-border flex flex-wrap items-center justify-between gap-3 border-t pt-4" aria-label="Student pages">
            <p class="text-muted-foreground text-sm">Page {students?.current_page ?? 1} of {students?.last_page ?? 1} · {students?.per_page ?? 25} students per page</p>
            <div class="flex gap-2">
                <Button type="button" variant="outline" class="min-h-11" disabled={pageLoading || (students?.current_page ?? 1) <= 1} onclick={() => goToPage((students?.current_page ?? 1) - 1)}>Previous students</Button>
                <Button type="button" variant="outline" class="min-h-11" disabled={pageLoading || (students?.current_page ?? 1) >= (students?.last_page ?? 1)} onclick={() => goToPage((students?.current_page ?? 1) + 1)}>Next students</Button>
            </div>
        </nav>
    </main>
</StaffLayout>
