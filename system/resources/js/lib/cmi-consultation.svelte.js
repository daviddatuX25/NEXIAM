import { onDestroy } from 'svelte';
import { SvelteMap, SvelteSet } from 'svelte/reactivity';
import { governanceRequest, governanceError } from '@/lib/governanceRequests';
import { success as toastSuccess } from '@/lib/toast.js';

export function formatValue(value) {
    return typeof value === 'number' && Number.isFinite(value)
        ? new Intl.NumberFormat(undefined, { maximumFractionDigits: 2 }).format(
              value,
          )
        : 'Unavailable';
}

export function reasonLabel(reason) {
    const knownReasons = {
        selected_course_source_unavailable:
            'No current saved course source is available for comparison.',
        full_context_unavailable:
            'CMI evaluation is unavailable because the full comparison context is incomplete. The selected-course comparisons remain available.',
        profile_context_incomplete:
            'The saved synthetic comparison profiles or their source context are incomplete. No substitute profile was used.',
        model_execution_disabled:
            'CMI evaluation is disabled by the operator. Saved results and eligible comparisons remain available.',
        provider_configuration_incomplete:
            'The configured regression provider is not ready for this CMI contract. No model probe was run.',
        education_identity_missing:
            'The listed education choice has no saved identity snapshot. Confirm the selected source through the authorized correction flow.',
        education_identity_invalid:
            'The education snapshot does not match the saved selection or pathway. Correct the source identity before evaluation.',
        education_relationship_missing:
            'This course has no saved relationship for the exact education source. Review the course’s education fit.',
        education_explicit_unknown:
            'The education relationship is explicitly Unknown or not listed. It is not treated as Low or zero.',
        education_als_not_applicable:
            'ALS has no comparable listed education identity. CMI is not evaluated for this pathway.',
        education_pathway_unknown:
            'The applicant pathway is unknown or unsupported for education comparison.',
        education_relationship_invalid:
            'The saved education relationship has an unsupported alignment category.',
        measure_missing_or_invalid:
            'One or more required aptitude or GWA measures are missing or outside the supported range.',
        measure_unit_incompatible:
            'One or more recorded measures have no compatible declared unit. No conversion was inferred.',
        synthetic_context_incomplete:
            'This saved command was captured when its synthetic profile or education context was incomplete. Its original receipt is unchanged; current readiness is shown separately.',
        missing_or_invalid_value:
            'The applicant has no valid recorded value for this measure. The saved course benchmark remains visible.',
        missing_or_unknown_unit:
            'The recorded score has no compatible declared unit. It has not been converted or treated as zero.',
        scenario_unknown_or_incomplete:
            'No attributable recorded education identity matches this course benchmark. Saved relationships are shown separately; text is not guessed into an identity.',
        malformed_bands:
            'The saved course bands are incomplete or malformed. Edit the benchmark; no comparison band was invented.',
        noncontiguous_or_out_of_range_bands:
            'The saved course bands overlap, have gaps, or exceed the normalized 0–100 range. Correct the benchmark before using these bands.',
    };
    return knownReasons[reason] ?? reason ?? 'Comparison held.';
}

export function statusLabel(item) {
    if (item?.status === 'available') return item.category_label ?? 'Available';
    if (item?.status === 'ambiguous') return 'Ambiguous boundary';
    if (item?.status === 'not_applicable') return 'Not applicable — ALS';
    if (item?.status === 'unknown') return 'Unknown alignment';
    if (item?.status === 'unreviewed') return 'Unreviewed relationship';
    if (item?.status === 'held') return 'Comparison held';
    if (item?.status === 'not_established')
        return 'Applicability not established';
    return 'Unavailable';
}

export function unavailableMessage(reason) {
    const reasons = {
        execution_disabled:
            'Model prediction is disabled by the operator. Independent comparisons remain available.',
        worker_unavailable:
            'The regression worker is unavailable. Independent comparisons remain available.',
        checkpoint_file_missing:
            'The pinned regression checkpoint is unavailable. No substitute score was used.',
        checkpoint_file_unreadable:
            'The pinned regression checkpoint cannot be read. No substitute score was used.',
        checkpoint_hash_mismatch:
            'The regression checkpoint failed its integrity check. No substitute score was used.',
        checkpoint_hash_pin_mismatch:
            'The configured checkpoint does not match the required identity. No substitute score was used.',
        checkpoint_identity_mismatch:
            'The configured checkpoint does not match the required identity. No substitute score was used.',
        tabpfn_package_missing:
            'The required regression package is unavailable. No substitute score was used.',
        tabpfn_package_version_mismatch:
            'The regression package version does not match the required version. No substitute score was used.',
        operational_limits_not_configured:
            'Regression safety limits are not configured. No substitute score was used.',
        timeouts_not_configured:
            'Regression request timeouts are not configured. No substitute score was used.',
        input_contract_identity_missing:
            'The regression input contract identity is not configured. No substitute score was used.',
        processing_purpose_missing:
            'The regression processing purpose is not configured. No substitute score was used.',
        target_definition_identity_missing:
            'The regression target definition is not configured. No substitute score was used.',
        target_definition_unresolved:
            'The regression target definition remains unresolved. No substitute score was used.',
        signing_secret_not_configured:
            'The regression provider signing secret is not configured. No substitute score was used.',
        request_contract_invalid:
            'The captured regression request does not match the configured contract. No substitute score was used.',
        prediction_out_of_range:
            'The prediction is outside 0–1. No CMI was substituted or clipped.',
        model_prediction_out_of_range:
            'The prediction is outside 0–1. No CMI was substituted or clipped.',
        unknown_education:
            'Education alignment is unknown. It is not treated as zero.',
        education_not_applicable:
            'ALS has no invented education equivalent. CMI is unavailable.',
        synthetic_context_incomplete:
            'This saved command was captured when its synthetic profile or education context was incomplete. Its original receipt is unchanged; current readiness is shown separately.',
    };
    return (
        reasons[reason] ??
        'CMI is unavailable for this saved context. Independent comparisons do not use a substitute score.'
    );
}

export function createCmiConsultation(
    getConfiguration,
    getScopeKey,
    getInitialProgramId,
) {
    let activeView = $state('aptitude');
    let selectedId = $state('');
    let comparison = $state(null);
    let evaluation = $state(null);
    let loading = $state(false);
    let evaluating = $state(false);
    let error = $state('');
    let accessUnavailable = $state(false);
    const commandKeyBySource = new SvelteMap();
    let sequence = 0;
    let controller = null;
    let currentScope = '';
    let courseStatus = $state(null);
    let courseStatusLoading = $state(false);
    let courseStatusError = $state('');
    let courseStatusController = null;
    let courseStatusSequence = 0;
    let courseStatusPollTimer = null;
    let initialSelectionResolved = false;
    let preparation = $state(null);
    let preparationKnown = $state(false);
    let preparationStatusLoading = $state(false);
    let preparationActionBusy = $state(false);
    let preparationError = $state('');
    let preparationStatusError = $state('');
    let preparationController = null;
    let preparationSequence = 0;
    let preparationActionGeneration = 0;
    let preparationPollTimer = null;
    let preparationStatusRefreshTimer = null;
    let preparationStatusRefreshRequested = $state(false);
    let preparationIdempotencyKey = null;
    const programs = $derived.by(() => {
        const configuration = getConfiguration();
        if (configuration?.attempt_id && accessUnavailable) return [];
        if (!configuration?.attempt_id) return configuration?.programs ?? [];
        const statuses = new SvelteMap(
            (courseStatus?.programs ?? []).map((program) => [
                String(program.id),
                program,
            ]),
        );
        return (configuration.programs ?? [])
            .filter((program) => Boolean(program.status_url))
            .map((program) => ({
                ...program,
                ...(statuses.get(String(program.id)) ?? {}),
            }));
    });
    function hasLoadableCourseWork() {
        if (courseStatusLoading || preparationStatusRefreshRequested)
            return false;
        return programs.some((program) => {
            const latestState =
                program.latest_attempt?.result_state ??
                program.latest_attempt?.state ??
                program.latest_attempt?.status;
            return (
                !program.status_loading &&
                !program.status_error &&
                program.eligibility?.status === 'eligible' &&
                program.execution?.allowed === true &&
                !['current', 'pending', 'claimed', 'uncertain'].includes(
                    program.result_state,
                ) &&
                !['pending', 'claimed', 'uncertain'].includes(latestState)
            );
        });
    }
    const selected = $derived(
        programs.find((item) => String(item.id) === selectedId) ?? null,
    );
    const domains = $derived(comparison?.comparisons ?? null);
    const model = $derived(evaluation?.model ?? null);

    function clearCourseStatusPoll() {
        if (courseStatusPollTimer !== null) {
            clearTimeout(courseStatusPollTimer);
            courseStatusPollTimer = null;
        }
    }

    function pendingCourseStatusIds() {
        return programs
            .filter((program) =>
                ['pending', 'claimed'].includes(program.result_state) ||
                ['pending', 'claimed'].includes(
                    program.latest_attempt?.result_state ??
                        program.latest_attempt?.state ??
                        program.latest_attempt?.status,
                ),
            )
            .map((program) => String(program.id));
    }

    function scheduleCourseStatusPoll(requestSequence) {
        clearCourseStatusPoll();
        const pendingIds = pendingCourseStatusIds();
        if (requestSequence !== courseStatusSequence || pendingIds.length === 0)
            return;
        courseStatusPollTimer = setTimeout(() => {
            courseStatusPollTimer = null;
            void refreshCourseStatuses(pendingIds);
        }, 5000);
    }

    async function refreshCourseStatuses(programIds = null) {
        const configuration = getConfiguration();
        const configuredPrograms = configuration?.programs ?? [];
        if (!configuration?.attempt_id || configuredPrograms.length === 0) {
            courseStatus = null;
            courseStatusError = '';
            courseStatusLoading = false;
            return;
        }
        const targets = configuredPrograms.filter((program) =>
            program.status_url &&
            (programIds === null || programIds.includes(String(program.id))),
        );
        if (targets.length === 0) {
            courseStatusError = 'The current course-status endpoint is not configured.';
            return;
        }
        clearCourseStatusPoll();
        courseStatusController?.abort();
        const requestSequence = ++courseStatusSequence;
        courseStatusController = new AbortController();
        courseStatusLoading = true;
        courseStatusError = '';
        const existing = new SvelteMap(
            (courseStatus?.programs ?? []).map((program) => [
                String(program.id),
                program,
            ]),
        );
        const refreshedIds = new SvelteSet(targets.map((program) => String(program.id)));
        courseStatus = {
            version: 'cmi-course-status-v1',
            programs: configuredPrograms.map((program) => ({
                ...program,
                ...(existing.get(String(program.id)) ?? {}),
                ...(refreshedIds.has(String(program.id))
                    ? { status_loading: true, status_error: '' }
                    : {}),
            })),
        };
        let previousSelected = programs.find(
            (program) => String(program.id) === selectedId,
        );
        let nextIndex = 0;
        const completedCourseCodes = [];
        let denied = false;
        const workers = Array.from(
            { length: Math.min(2, targets.length) },
            async () => {
                while (nextIndex < targets.length && !denied) {
                    const program = targets[nextIndex++];
                    const id = String(program.id);
                    try {
                        const data = await governanceRequest(
                            program.status_url,
                            undefined,
                            courseStatusController.signal,
                        );
                        if (
                            requestSequence !== courseStatusSequence ||
                            denied
                        )
                            return;
                        if (
                            data?.version !== 'cmi-course-status-v1' ||
                            !data.program ||
                            String(data.program.id) !== id
                        ) {
                            throw new Error(
                                'The current course-status response could not be verified.',
                            );
                        }
                        const projected = {
                            ...program,
                            ...data.program,
                            status_loading: false,
                            status_error: '',
                        };
                        const priorAttemptState =
                            existing.get(id)?.latest_attempt?.result_state ??
                            existing.get(id)?.latest_attempt?.state ??
                            existing.get(id)?.latest_attempt?.status ??
                            existing.get(id)?.result_state;
                        const completedAttemptState =
                            projected.latest_attempt?.result_state ??
                            projected.latest_attempt?.state ??
                            projected.latest_attempt?.status ??
                            projected.result_state;
                        const currentResult = projected.current_result;
                        const confirmedCurrent =
                            projected.result_state === 'current' &&
                            currentResult?.prediction_origin === 'genuine_tabpfn' &&
                            typeof currentResult.cohort_identity === 'string' &&
                            currentResult.cohort_identity.length > 0 &&
                            typeof currentResult.index === 'number' &&
                            Number.isFinite(currentResult.index) &&
                            currentResult.index >= 0 &&
                            currentResult.index <= 100;
                        if (
                            ['pending', 'claimed'].includes(priorAttemptState) &&
                            completedAttemptState === 'succeeded' &&
                            confirmedCurrent
                        ) {
                            completedCourseCodes.push(projected.code);
                        }
                        courseStatus = {
                            version: 'cmi-course-status-v1',
                            programs: courseStatus.programs.map((item) =>
                                String(item.id) === id ? projected : item,
                            ),
                        };
                        const initialProgramId = String(
                            getInitialProgramId() ?? '',
                        );
                        if (
                            !initialSelectionResolved &&
                            initialProgramId === id
                        ) {
                            initialSelectionResolved = true;
                            selectedId = id;
                        }
                        if (id === selectedId && !previousSelected) {
                            previousSelected = projected;
                            void loadComparison();
                        } else if (
                            id === selectedId &&
                            previousSelected &&
                            (previousSelected.comparison_url !==
                                projected.comparison_url ||
                                previousSelected.context_digest !==
                                    projected.context_digest ||
                                previousSelected.result_state !==
                                    projected.result_state ||
                                previousSelected.execution?.allowed !==
                                    projected.execution?.allowed ||
                                previousSelected.current_result?.index !==
                                    projected.current_result?.index)
                        ) {
                            previousSelected = projected;
                            void loadComparison();
                        } else if (id === selectedId) {
                            previousSelected = projected;
                        }
                        accessUnavailable = false;
                    } catch (failure) {
                        if (requestSequence !== courseStatusSequence || denied) return;
                        if (failure?.name === 'AbortError') return;
                        if ([401, 403, 419].includes(failure?.status)) {
                            denied = true;
                            clearDeniedPreparationScope(
                                governanceError(failure),
                            );
                            return;
                        }
                        courseStatus = {
                            version: 'cmi-course-status-v1',
                            programs: courseStatus.programs.map((item) =>
                                String(item.id) === id
                                    ? {
                                          ...item,
                                          status_loading: false,
                                          status_error:
                                              governanceError(failure),
                                      }
                                    : item,
                            ),
                        };
                    }
                }
            },
        );
        await Promise.all(workers);
        if (requestSequence === courseStatusSequence) {
            courseStatusLoading = false;
            if (!denied) {
                for (const code of completedCourseCodes) {
                    toastSuccess(`CMI loading completed for ${code}.`);
                }
                scheduleCourseStatusPoll(requestSequence);
            }
        }
    }
    function clearPreparationPoll() {
        if (preparationPollTimer !== null) {
            clearTimeout(preparationPollTimer);
            preparationPollTimer = null;
        }
    }

    function clearPreparationStatusRefreshTimer() {
        if (preparationStatusRefreshTimer !== null) {
            clearTimeout(preparationStatusRefreshTimer);
            preparationStatusRefreshTimer = null;
        }
    }

    function validatePreparationRequest(request) {
        const validStates = ['queued', 'processing', 'completed', 'failed'];
        if (
            !request ||
            !validStates.includes(request.state) ||
            (request.scope_changed !== undefined &&
                typeof request.scope_changed !== 'boolean')
        ) {
            throw new Error(
                'The CMI loading status could not be verified.',
            );
        }
        if (request.scope_changed === true) {
            return {
                state: request.state,
                scope_changed: true,
            };
        }
        if (
            !['string', 'number'].includes(typeof request.request_id) ||
            (typeof request.request_id === 'string' &&
                request.request_id.trim().length === 0) ||
            (typeof request.request_id === 'number' &&
                !Number.isSafeInteger(request.request_id)) ||
            !Number.isSafeInteger(request.queued_pair_count) ||
            request.queued_pair_count < 0 ||
            !Number.isSafeInteger(request.held_pair_count) ||
            request.held_pair_count < 0 ||
            (request.reason !== null &&
                request.reason !== undefined &&
                typeof request.reason !== 'string') ||
            (request.can_resume !== undefined &&
                typeof request.can_resume !== 'boolean')
        ) {
            throw new Error(
                'The CMI loading status could not be verified.',
            );
        }
        return {
            ...request,
            request_id: String(request.request_id),
            reason: request.reason ?? null,
            scope_changed: false,
            can_resume: request.can_resume === true,
        };
    }

    function schedulePreparationPoll(requestSequence) {
        clearPreparationPoll();
        if (
            requestSequence !== preparationSequence ||
            !['queued', 'processing'].includes(preparation?.state)
        )
            return;
        preparationPollTimer = setTimeout(() => {
            preparationPollTimer = null;
            void refreshPreparationStatus();
        }, 4000);
    }

    function requestPreparationCourseStatusRefresh() {
        preparationStatusRefreshRequested = true;
        if (preparationStatusRefreshTimer !== null) return;
        preparationStatusRefreshTimer = setTimeout(() => {
            preparationStatusRefreshTimer = null;
            void flushPreparationCourseStatusRefresh();
        }, 300);
    }

    async function flushPreparationCourseStatusRefresh() {
        if (!preparationStatusRefreshRequested) return;
        if (courseStatusLoading) {
            preparationStatusRefreshTimer = setTimeout(() => {
                preparationStatusRefreshTimer = null;
                void flushPreparationCourseStatusRefresh();
            }, 250);
            return;
        }
        preparationStatusRefreshRequested = false;
        await refreshCourseStatuses();
        if (preparationStatusRefreshRequested)
            requestPreparationCourseStatusRefresh();
    }

    function clearDeniedPreparationScope(message) {
        clearCourseStatusPoll();
        clearPreparationPoll();
        clearPreparationStatusRefreshTimer();
        preparationStatusRefreshRequested = false;
        preparationActionGeneration += 1;
        preparationController?.abort();
        preparationSequence += 1;
        preparationStatusLoading = false;
        preparationActionBusy = false;
        preparation = null;
        preparationKnown = false;
        preparationStatusError = '';
        preparationError = message;
        preparationIdempotencyKey = null;
        controller?.abort();
        sequence += 1;
        loading = false;
        evaluating = false;
        error = '';
        commandKeyBySource.clear();
        courseStatusController?.abort();
        courseStatusSequence += 1;
        courseStatusLoading = false;
        courseStatus = null;
        courseStatusError = message;
        comparison = null;
        evaluation = null;
        selectedId = '';
        accessUnavailable = true;
    }

    function acceptPreparationUpdate(nextRequest, previousRequest) {
        preparation = nextRequest;
        preparationKnown = true;
        preparationStatusError = '';
        const queuedPairsIncreased =
            nextRequest.queued_pair_count >
            (previousRequest?.queued_pair_count ?? 0);
        const becameTerminal =
            ['completed', 'failed'].includes(nextRequest.state) &&
            nextRequest.state !== previousRequest?.state;
        if (queuedPairsIncreased || becameTerminal)
            requestPreparationCourseStatusRefresh();
        schedulePreparationPoll(preparationSequence);
    }

    async function refreshPreparationStatus() {
        const configuration = getConfiguration();
        const url = configuration?.preparation_url ?? null;
        if (!url) {
            preparationStatusError = configuration?.attempt_id
                ? 'The CMI loading status endpoint is not configured.'
                : '';
            preparationKnown = !configuration?.attempt_id;
            return;
        }
        preparationController?.abort();
        const requestSequence = ++preparationSequence;
        preparationController = new AbortController();
        preparationStatusLoading = true;
        preparationStatusError = '';
        try {
            const data = await governanceRequest(
                url,
                undefined,
                preparationController.signal,
            );
            if (requestSequence !== preparationSequence) return;
            if (!data || !Object.hasOwn(data, 'request')) {
                throw new Error(
                    'The CMI loading status could not be verified.',
                );
            }
            const previousRequest = preparation;
            if (data.request === null) {
                preparation = null;
                preparationKnown = true;
                preparationStatusError = '';
                clearPreparationPoll();
            } else {
                const nextRequest = validatePreparationRequest(data.request);
                preparationIdempotencyKey = null;
                preparationKnown = true;
                if (preparationError && nextRequest.state !== previousRequest?.state)
                    preparationError = '';
                acceptPreparationUpdate(nextRequest, previousRequest);
            }
            accessUnavailable = false;
        } catch (failure) {
            if (
                requestSequence !== preparationSequence ||
                failure?.name === 'AbortError'
            )
                return;
            if ([401, 403, 419].includes(failure?.status)) {
                clearDeniedPreparationScope(governanceError(failure));
            } else {
                preparationStatusError = governanceError(failure);
                schedulePreparationPoll(preparationSequence);
            }
        } finally {
            if (requestSequence === preparationSequence)
                preparationStatusLoading = false;
        }
    }

    async function startPreparation() {
        const configuration = getConfiguration();
        const url = configuration?.preparation_url ?? null;
        if (
            !url ||
            !preparationKnown ||
            preparationStatusError ||
            preparationActionBusy
        )
            return;
        const restartingChangedScopeRequest =
            preparation?.scope_changed === true &&
            ['completed', 'failed'].includes(preparation.state);
        const restartingCompletedRequest =
            preparation?.state === 'completed' ||
            restartingChangedScopeRequest;
        if (preparation !== null && !restartingCompletedRequest) return;
        if (restartingCompletedRequest && !hasLoadableCourseWork()) return;
        if (restartingCompletedRequest) preparationIdempotencyKey = null;
        try {
            preparationIdempotencyKey ??= newIdempotencyKey();
        } catch (failure) {
            preparationError = governanceError(failure);
            return;
        }
        preparationActionBusy = true;
        preparationError = '';
        const actionGeneration = ++preparationActionGeneration;
        clearPreparationPoll();
        preparationController?.abort();
        const requestSequence = ++preparationSequence;
        preparationController = new AbortController();
        try {
            const response = await governanceRequest(
                url,
                { idempotency_key: preparationIdempotencyKey },
                preparationController.signal,
            );
            if (requestSequence !== preparationSequence) return;
            const nextRequest = validatePreparationRequest(response);
            preparationIdempotencyKey = null;
            acceptPreparationUpdate(
                nextRequest,
                restartingCompletedRequest ? null : preparation,
            );
            if (nextRequest.state === 'failed' && nextRequest.can_resume !== true)
                void refreshPreparationStatus();
            accessUnavailable = false;
        } catch (failure) {
            if (
                requestSequence !== preparationSequence ||
                failure?.name === 'AbortError'
            )
                return;
            if ([401, 403, 419].includes(failure?.status)) {
                clearDeniedPreparationScope(governanceError(failure));
                return;
            }
            preparationError = governanceError(failure);
            await refreshPreparationStatus();
        } finally {
            if (actionGeneration === preparationActionGeneration)
                preparationActionBusy = false;
        }
    }

    async function resumePreparation() {
        const configuration = getConfiguration();
        const url = configuration?.preparation_url ?? null;
        if (
            !url ||
            preparation?.state !== 'failed' ||
            preparation.can_resume !== true ||
            preparationActionBusy
        )
            return;
        preparationActionBusy = true;
        const actionGeneration = ++preparationActionGeneration;
        preparationError = '';
        clearPreparationPoll();
        preparationController?.abort();
        const requestSequence = ++preparationSequence;
        preparationController = new AbortController();
        try {
            const response = await governanceRequest(
                `${url}/${encodeURIComponent(preparation.request_id)}/resume`,
                {},
                preparationController.signal,
            );
            if (requestSequence !== preparationSequence) return;
            const nextRequest = validatePreparationRequest(response);
            acceptPreparationUpdate(nextRequest, preparation);
            if (nextRequest.state === 'failed' && nextRequest.can_resume !== true)
                void refreshPreparationStatus();
            accessUnavailable = false;
        } catch (failure) {
            if (
                requestSequence !== preparationSequence ||
                failure?.name === 'AbortError'
            )
                return;
            if ([401, 403, 419].includes(failure?.status)) {
                clearDeniedPreparationScope(governanceError(failure));
                return;
            }
            preparationError = governanceError(failure);
            await refreshPreparationStatus();
        } finally {
            if (actionGeneration === preparationActionGeneration)
                preparationActionBusy = false;
        }
    }


    function validateResponse(
        data,
        id,
        expectedSource = null,
        allowHeld = false,
        comparisonGet = false,
    ) {
        const validPolicy =
            !comparisonGet ||
            (['available', 'held'].includes(data?.availability?.status) &&
                (data.availability.reason === null ||
                    typeof data.availability.reason === 'string') &&
                typeof data.execution?.allowed === 'boolean' &&
                (data.execution.reason === null ||
                    typeof data.execution.reason === 'string'));
        const heldRead =
            allowHeld &&
            expectedSource === null &&
            data?.availability?.status === 'held' &&
            data.source === null &&
            data.basis === null &&
            data.comparisons &&
            ['aptitude', 'education', 'gwa'].every(
                (domain) =>
                    data.comparisons[domain] &&
                    typeof data.comparisons[domain].status === 'string',
            ) &&
            (!data.comparisons.aptitude.axes ||
                data.comparisons.aptitude.axes.every(
                    (axis) =>
                        (axis.value === null || axis.value === undefined) &&
                        (axis.category === null ||
                            axis.category === undefined) &&
                        (axis.category_label === null ||
                            axis.category_label === undefined),
                )) &&
            data.comparisons.aptitude.radar?.available !== true &&
            (data.comparisons.education.category === null ||
                data.comparisons.education.category === undefined) &&
            (data.comparisons.gwa.value === null ||
                data.comparisons.gwa.value === undefined) &&
            (data.comparisons.gwa.category_label === null ||
                data.comparisons.gwa.category_label === undefined);
        if (
            !validPolicy ||
            (comparisonGet &&
                data.availability.status === 'held' &&
                !heldRead) ||
            data?.version !== 'cmi-support-v1' ||
            String(data.program?.id) !== id ||
            (!data.comparisons && data.command?.status !== 'conflicted') ||
            (!heldRead &&
                (!/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/.test(
                    data.source?.revision_identity ?? '',
                ) ||
                    !/^[0-9a-f]{64}$/.test(data.source?.content_sha256 ?? '') ||
                    !Number.isInteger(data.source?.version) ||
                    data.source.version < 1)) ||
            (expectedSource !== null &&
                (data.source.revision_identity !==
                    expectedSource.revision_identity ||
                    data.source.content_sha256 !==
                        expectedSource.content_sha256))
        ) {
            const mismatch = new Error(
                'The response did not match the selected case and program. Refresh comparisons before continuing.',
            );
            mismatch.name = 'CmiResponseMismatch';
            throw mismatch;
        }
        return data;
    }

    function commandUrl(data, commandKey) {
        const template = data?.command_url_template;
        if (
            typeof template !== 'string' ||
            !template.includes('__COMMAND__') ||
            !commandKey
        )
            return null;
        return template.replace('__COMMAND__', encodeURIComponent(commandKey));
    }

    function newIdempotencyKey() {
        if (typeof crypto?.randomUUID === 'function')
            return crypto.randomUUID();
        throw new Error(
            'This browser cannot create a safe command identity. Reload and try again.',
        );
    }

    function sourceKey(program, source) {
        return `${program.id}:${source.revision_identity}`;
    }

    function applyCommand(data, id, source, key) {
        const valid = validateResponse(data, id, source);
        const command = valid.command;
        if (
            !command ||
            command.idempotency_key !== key ||
            !['pending', 'succeeded', 'unavailable', 'conflicted'].includes(
                command.status,
            )
        ) {
            const mismatch = new Error(
                'The command response could not be verified. Refresh the authorized comparison before recovering its command.',
            );
            mismatch.name = 'CmiResponseMismatch';
            throw mismatch;
        }
        const commandResult = {
            ...valid,
            availability: comparison?.availability,
            execution: comparison?.execution,
            readiness: comparison?.readiness,
        };
        if (
            comparison?.source?.revision_identity ===
            valid.source.revision_identity
        )
            comparison = commandResult;
        if (command.status === 'pending') {
            evaluation = { ...commandResult, model: null, command };
            return;
        }
        commandKeyBySource.delete(sourceKey({ id }, source));
        evaluation = commandResult;
        if (command.status === 'conflicted') {
            comparison = null;
            error =
                'This saved source changed. Refresh comparisons before starting a new command.';
        }
    }

    async function loadComparison() {
        controller?.abort();
        const requestSequence = ++sequence;
        const program = selected;
        evaluating = false;
        comparison = null;
        evaluation = null;
        error = '';
        if (!program) {
            loading = false;
            return;
        }
        controller = new AbortController();
        loading = true;
        try {
            const data = validateResponse(
                await governanceRequest(
                    program.comparison_url,
                    undefined,
                    controller.signal,
                ),
                String(program.id),
                null,
                true,
                true,
            );
            if (requestSequence !== sequence) return;
            comparison = data;
            accessUnavailable = false;
            if (
                ['pending', 'succeeded', 'unavailable', 'conflicted'].includes(
                    data.command?.status,
                )
            ) {
                const key = data.command.idempotency_key;
                const recordedSource =
                    data.command.historical === true
                        ? data.recorded_source
                        : data.source;
                if (data.command.status === 'pending')
                    await recoverCommand(
                        data,
                        program,
                        recordedSource,
                        key,
                        requestSequence,
                    );
                else evaluation = { ...data, source: recordedSource };
            }
        } catch (failure) {
            if (requestSequence !== sequence || failure?.name === 'AbortError')
                return;
            accessUnavailable =
                accessUnavailable ||
                [401, 403, 409, 419].includes(failure?.status) ||
                failure?.name === 'CmiResponseMismatch';
            error = governanceError(failure);
        } finally {
            if (requestSequence === sequence) loading = false;
        }
    }

    async function recoverCommand(
        base,
        program,
        source,
        key,
        requestSequence = sequence,
    ) {
        const url = commandUrl(base, key);
        if (!url) {
            evaluation = {
                ...base,
                source,
                model: null,
                command: base.command,
            };
            error =
                'A command may still be processing, but its exact status URL is unavailable. Refresh comparisons to recover it.';
            return;
        }
        try {
            const data = await governanceRequest(
                url,
                undefined,
                controller?.signal,
            );
            if (
                requestSequence !== sequence ||
                String(selected?.id) !== String(program.id)
            )
                return;
            applyCommand(data, String(program.id), source, key);
        } catch (failure) {
            if (requestSequence !== sequence || failure?.name === 'AbortError')
                return;
            if (
                [401, 403, 409, 419].includes(failure?.status) ||
                failure?.name === 'CmiResponseMismatch'
            ) {
                accessUnavailable = true;
                comparison = null;
                evaluation = null;
                error = governanceError(failure);
                return;
            }
            evaluation = {
                ...base,
                source,
                model: null,
                command: base.command,
            };
            error = `Command status is unresolved. Retry the same command; no new command was started. ${governanceError(failure)}`;
        }
    }
    function latestAttemptState(program) {
        return program?.latest_attempt?.result_state ??
            program?.latest_attempt?.state ??
            program?.latest_attempt?.status ??
            null;
    }

    function isUncertainAttempt(program) {
        return (
            program?.result_state === 'uncertain' ||
            latestAttemptState(program) === 'uncertain'
        );
    }

    function isActiveAttempt(program) {
        return (
            ['pending', 'claimed'].includes(program?.result_state) ||
            ['pending', 'claimed'].includes(latestAttemptState(program))
        );
    }

    function hasOwnedPendingCommand() {
        return (
            evaluation?.command?.status === 'pending' &&
            evaluation.command.shared_claim !== true &&
            typeof evaluation.command.idempotency_key === 'string' &&
            evaluation.command.idempotency_key.length > 0
        );
    }

    async function evaluate({ reviewedNewAttempt = false } = {}) {
        if (!selected || evaluating || loading || accessUnavailable) return;
        const explicitReviewAllowed =
            reviewedNewAttempt &&
            selected.result_state !== 'current' &&
            isUncertainAttempt(selected) &&
            selected.review_retry_allowed === true;
        if (reviewedNewAttempt && !explicitReviewAllowed) return;
        if (
            evaluation?.command?.status === 'pending' &&
            !hasOwnedPendingCommand() &&
            !reviewedNewAttempt
        )
            return;
        const recoveringPending = hasOwnedPendingCommand() && !reviewedNewAttempt;
        if (
            !recoveringPending &&
            (selected.result_state === 'current' ||
                (isUncertainAttempt(selected) && !explicitReviewAllowed) ||
                (isActiveAttempt(selected) && !explicitReviewAllowed) ||
                selected.execution?.allowed === false ||
                !selected.context_digest ||
                !comparison?.source?.revision_identity ||
                comparison.execution?.allowed !== true)
        )
            return;
        const requestSequence = ++sequence;
        const program = selected;
        evaluating = true;
        error = '';
        if (hasOwnedPendingCommand() && !reviewedNewAttempt) {
            const pending = evaluation;
            try {
                await recoverCommand(
                    pending,
                    program,
                    pending.source,
                    pending.command.idempotency_key,
                    requestSequence,
                );
                if (evaluation?.command?.status !== 'pending')
                    void refreshCourseStatuses();
            } finally {
                if (requestSequence === sequence) evaluating = false;
            }
            return;
        }
        const source = comparison.source;
        const identity = sourceKey(program, source);
        const prior = evaluation?.command;
        const key = reviewedNewAttempt
            ? newIdempotencyKey()
            : hasOwnedPendingCommand()
              ? prior.idempotency_key
              : (commandKeyBySource.get(identity) ?? newIdempotencyKey());
        commandKeyBySource.set(identity, key);
        try {
            const data = validateResponse(
                await governanceRequest(program.evaluation_url, {
                    draft_revision_identity: source.revision_identity,
                    idempotency_key: key,
                    context_digest: selected.context_digest,
                    ...(reviewedNewAttempt ? { reviewed_new_attempt: true } : {}),
                }),
                String(program.id),
                source,
            );
            if (
                requestSequence !== sequence ||
                String(selected?.id) !== String(program.id)
            )
                return;
            applyCommand(data, String(program.id), source, key);
            if (data.command.status === 'pending') {
                if (data.command.shared_claim === true) {
                    void refreshCourseStatuses();
                } else {
                    await recoverCommand(
                        data,
                        program,
                        source,
                        key,
                        requestSequence,
                    );
                }
            }
            if (evaluation?.command?.status !== 'pending')
                void refreshCourseStatuses();
        } catch (failure) {
            if (requestSequence !== sequence || failure?.name === 'AbortError')
                return;
            if (failure?.status === 422) {
                const rejectionMessage = governanceError(failure);
                commandKeyBySource.delete(identity);
                const refreshSequence = sequence + 1;
                await loadComparison();
                if (
                    sequence === refreshSequence &&
                    String(selected?.id) === String(program.id) &&
                    !accessUnavailable &&
                    !error
                ) {
                    error = `Evaluation was not started. ${rejectionMessage}`;
                }
                return;
            }
            if ([401, 403, 419].includes(failure?.status)) {
                accessUnavailable = true;
                comparison = null;
                evaluation = null;
                error = governanceError(failure);
                return;
            }
            if (
                failure?.name === 'CmiResponseMismatch' ||
                failure?.status === 409
            ) {
                accessUnavailable = true;
                comparison = null;
                evaluation = null;
                error = governanceError(failure);
                return;
            }
            accessUnavailable = [401, 403, 419].includes(failure?.status);
            error = `${governanceError(failure)} Retry will use the same command identity.`;
            evaluation = {
                ...comparison,
                source,
                command: { idempotency_key: key, status: 'pending' },
                model: null,
            };
        } finally {
            if (requestSequence === sequence) evaluating = false;
        }
    }

    function selectProgram(value) {
        selectedId = value;
        void loadComparison();
    }

    function setActiveView(value) {
        if (['aptitude', 'education', 'gwa'].includes(value))
            activeView = value;
    }

    $effect(() => {
        const configuration = getConfiguration();
        const nextScope = `${getScopeKey()}:${configuration?.context_key ?? ''}:${configuration?.attempt_id ?? ''}:${configuration?.preparation_url ?? ''}:${(configuration?.programs ?? []).map((program) => `${program.id}:${program.status_url}`).join('|')}`;
        if (nextScope === currentScope) return;
        currentScope = nextScope;
        controller?.abort();
        courseStatusController?.abort();
        preparationController?.abort();
        clearCourseStatusPoll();
        clearPreparationPoll();
        clearPreparationStatusRefreshTimer();
        preparationStatusRefreshRequested = false;
        preparationActionGeneration += 1;
        sequence += 1;
        courseStatusSequence += 1;
        preparationSequence += 1;
        initialSelectionResolved = !configuration?.attempt_id;
        courseStatus = null;
        courseStatusError = '';
        preparation = null;
        preparationKnown = false;
        preparationStatusLoading = false;
        preparationActionBusy = false;
        preparationError = '';
        preparationStatusError = '';
        preparationIdempotencyKey = null;
        commandKeyBySource.clear();
        comparison = null;
        evaluation = null;
        error = '';
        accessUnavailable = false;
        loading = false;
        evaluating = false;
        courseStatusLoading = false;
        selectedId = configuration?.attempt_id
            ? ''
            : (configuration?.programs ?? []).some(
                (program) => String(program.id) === String(getInitialProgramId()),
            )
              ? String(getInitialProgramId())
              : '';
        if (selectedId) void loadComparison();
        void refreshCourseStatuses();
        void refreshPreparationStatus();
    });

    onDestroy(() => {
        sequence += 1;
        courseStatusSequence += 1;
        preparationSequence += 1;
        controller?.abort();
        courseStatusController?.abort();
        preparationController?.abort();
        clearCourseStatusPoll();
        clearPreparationPoll();
        clearPreparationStatusRefreshTimer();
    });

    return {
        get programs() {
            return programs;
        },
        get courseStatus() {
            return courseStatus;
        },
        get courseStatusLoading() {
            return courseStatusLoading;
        },
        get courseStatusError() {
            return courseStatusError;
        },
        get preparationEnabled() {
            return Boolean(getConfiguration()?.preparation_url);
        },
        get canLoadPreparation() {
            if (
                !getConfiguration()?.preparation_url ||
                !preparationKnown ||
                preparationStatusError ||
                preparationActionBusy
            )
                return false;
            if (preparation === null) return true;
            if (
                preparation.scope_changed === true &&
                ['completed', 'failed'].includes(preparation.state)
            )
                return hasLoadableCourseWork();
            return (
                preparation.state === 'completed' &&
                hasLoadableCourseWork()
            );
        },
        get canResumePreparation() {
            return (
                preparation?.state === 'failed' &&
                preparation.can_resume === true &&
                !preparationActionBusy
            );
        },
        get preparation() {
            return preparation;
        },
        get preparationKnown() {
            return preparationKnown;
        },
        get preparationStatusLoading() {
            return preparationStatusLoading;
        },
        get preparationActionBusy() {
            return preparationActionBusy;
        },
        get preparationError() {
            return preparationError;
        },
        get preparationStatusError() {
            return preparationStatusError;
        },
        refreshPreparationStatus,
        startPreparation,
        resumePreparation,
        get courseStatusRequired() {
            const configuration = getConfiguration();
            return Boolean(configuration?.attempt_id);
        },
        refreshCourseStatuses,
        get selected() {
            return selected;
        },
        get selectedId() {
            return selectedId;
        },
        get comparison() {
            return comparison;
        },
        get evaluation() {
            return evaluation;
        },
        get domains() {
            return domains;
        },
        get model() {
            return model;
        },
        get loading() {
            return loading;
        },
        get evaluating() {
            return evaluating;
        },
        get error() {
            return error;
        },
        get accessUnavailable() {
            return accessUnavailable;
        },
        get activeView() {
            return activeView;
        },
        selectProgram,
        setActiveView,
        loadComparison,
        evaluate,
    };
}
