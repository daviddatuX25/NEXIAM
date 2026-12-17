import { SvelteSet } from 'svelte/reactivity';

export const MAX_CMI_PREPARATION_PAIRS = 50;
export const CMI_STATUS_REQUEST_CONCURRENCY = 2;

export async function loadCourseStatusesProgressively(
    urls,
    {
        request,
        signal = undefined,
        concurrency = CMI_STATUS_REQUEST_CONCURRENCY,
        shouldSkip = () => false,
        onSuccess,
        onFailure,
    },
) {
    const workers = Math.min(Math.max(1, concurrency), urls.length);
    let nextIndex = 0;

    async function loadNext() {
        while (nextIndex < urls.length && !signal?.aborted) {
            const entry = urls[nextIndex];
            nextIndex += 1;
            if (shouldSkip(entry)) continue;
            try {
                const status = await request(entry.url, signal);
                if (!signal?.aborted && !shouldSkip(entry)) onSuccess(entry, status);
            } catch (failure) {
                if (!signal?.aborted && !shouldSkip(entry)) onFailure(entry, failure);
            }
        }
    }

    await Promise.all(Array.from({ length: workers }, () => loadNext()));
}

export function isCourseStatusPending(program) {
    const latestState =
        program?.latest_attempt?.result_state ??
        program?.latest_attempt?.state ??
        program?.latest_attempt?.status;
    return (
        program?.result_state === 'pending' ||
        program?.result_state === 'claimed' ||
        latestState === 'pending' ||
        latestState === 'claimed'
    );
}

export function courseStatusEntriesForStudent(
    student,
    statuses,
    pendingOnly = false,
    pendingPairs = [],
) {
    const pendingKeys = new SvelteSet(
        pendingPairs.map((pair) => `${pair.attempt_id}:${pair.program_id}`),
    );
    return (student?.course_status_urls ?? []).filter((entry) => {
        if (!pendingOnly) return true;
        const program = statuses.find(
            (candidate) => String(candidate.id) === String(entry.program_id),
        );
        if (program) return isCourseStatusPending(program);
        return pendingKeys.has(`${student.attempt_id}:${entry.program_id}`);
    });
}

export function preparationPairKey(pair) {
    const reviewed = pair.reviewed_new_attempt === true ? 'reviewed' : 'ordinary';
    return `${String(pair.attempt_id)}:${String(pair.program_id)}:${String(pair.context_digest)}:${reviewed}`;
}
export function isPreparationPairSelectable(program) {
    const latestState =
        program?.latest_attempt?.result_state ??
        program?.latest_attempt?.state ??
        program?.latest_attempt?.status;
    return (
        program?.eligibility?.status === 'eligible' &&
        typeof program?.context_digest === 'string' &&
        program.context_digest.length > 0 &&
        !['current', 'pending', 'claimed', 'uncertain'].includes(
            program.result_state,
        ) &&
        !['pending', 'claimed', 'uncertain'].includes(latestState)
    );
}

export function togglePreparationPair(selectedPairs, pair) {
    const key = preparationPairKey(pair);
    const existingIndex = selectedPairs.findIndex(
        (selected) => preparationPairKey(selected) === key,
    );
    if (existingIndex >= 0) {
        return {
            selectedPairs: selectedPairs.filter((_, index) => index !== existingIndex),
            limitReached: false,
        };
    }
    if (selectedPairs.length >= MAX_CMI_PREPARATION_PAIRS) {
        return { selectedPairs, limitReached: true };
    }
    return { selectedPairs: [...selectedPairs, pair], limitReached: false };
}

export function previewMatchesSelection(preview, selectedPairs) {
    if (
        !preview ||
        typeof preview.preview_token !== 'string' ||
        preview.preview_token.length === 0 ||
        !Array.isArray(preview.pairs) ||
        !Number.isInteger(preview.pair_count) ||
        preview.pair_count !== selectedPairs.length ||
        preview.pairs.length !== selectedPairs.length
    ) {
        return false;
    }
    const selectedKeys = selectedPairs.map(preparationPairKey).sort();
    const previewKeys = preview.pairs.map(preparationPairKey).sort();
    return selectedKeys.every((key, index) => key === previewKeys[index]);
}

export function exactPreviewConfirmation(preview, selectedPairs) {
    if (!previewMatchesSelection(preview, selectedPairs)) return null;
    return {
        preview_token: preview.preview_token,
        pairs: selectedPairs.map(({ attempt_id, program_id, context_digest, reviewed_new_attempt }) => ({
            attempt_id,
            program_id,
            context_digest,
            ...(reviewed_new_attempt === true ? { reviewed_new_attempt: true } : {}),
        })),
    };
}
