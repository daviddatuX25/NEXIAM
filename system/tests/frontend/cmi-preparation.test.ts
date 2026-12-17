// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';
import CmiPreparation from '../../resources/js/Pages/Consultation/CmiPreparation.svelte';
import { walkthroughCoordinator } from '../../resources/js/lib/walkthrough/coordinator';
import {
    courseStatusEntriesForStudent,
    exactPreviewConfirmation,
    isPreparationPairSelectable,
    loadCourseStatusesProgressively,
    MAX_CMI_PREPARATION_PAIRS,
    previewMatchesSelection,
    togglePreparationPair,
} from '../../resources/js/lib/cmi-preparation.svelte.js';

const { request, routerGet, routerReload, mockUsePoll } = vi.hoisted(() => {
    const request = vi.fn();
    const routerGet = vi.fn();
    const routerReload = vi.fn();
    const mockUsePoll = vi.fn(
        (
            interval: number,
            requestOptions: Record<string, unknown> = {},
            pollOptions: { autoStart?: boolean } = {},
        ) => {
            let timer: number | null = null;
            const start = () => {
                if (timer !== null) return;
                timer = window.setInterval(() => routerReload(requestOptions), interval);
            };
            const stop = () => {
                if (timer === null) return;
                window.clearInterval(timer);
                timer = null;
            };
            if (pollOptions.autoStart !== false) start();
            return { start, stop };
        },
    );

    return { request, routerGet, routerReload, mockUsePoll };
});

vi.mock('@/lib/governanceRequests', () => ({
    governanceRequest: (...args: unknown[]) => request(...args),
    governanceError: (error: unknown) => error instanceof Error ? error.message : 'Request failed',
}));
vi.mock('@inertiajs/svelte', async (importOriginal) => ({
    ...await importOriginal<Record<string, unknown>>(),
    router: {
        get: (...args: unknown[]) => routerGet(...args),
        reload: (...args: unknown[]) => routerReload(...args),
    },
    usePoll: mockUsePoll,
    usePage: () => ({
        component: 'Consultation/CmiPreparation',
        url: '/consultation/sessions/3/cmi-preparation',
        props: { walkthroughProgress: null },
    }),
}));
vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({
    default: (anchor: unknown, { children }: { children?: CallableFunction }) => children?.(anchor),
}));
vi.mock('@/Components/kit/PageHeaderBar.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/Walkthrough/XiamNpcDialog.svelte', () => ({ default: () => null }));

afterEach(() => {
    cleanup();
    request.mockReset();
    routerGet.mockReset();
    routerReload.mockReset();
    mockUsePoll.mockClear();
});


const eligible = {
    id: 17,
    code: 'BSIT',
    name: 'Information Technology',
    eligibility: { status: 'eligible', blockers: [] },
    execution: { allowed: true, reason: null },
    result_state: 'unevaluated',
    current_result: null,
    context_digest: 'a'.repeat(64),
};
const student = {
    attempt_id: 41,
    assignment_id: 9,
    application_no: 'APP-041',
    applicant_name: 'Example Student',
    course_statuses: [eligible, {
        ...eligible,
        id: 18,
        code: 'BSED',
        result_state: 'current',
        current_result: { index: 82.5, prediction_origin: 'genuine_tabpfn', cohort_identity: 'cohort-a' },
        context_digest: 'b'.repeat(64),
    }],
};

function renderPage() {
    return render(CmiPreparation, {
        props: {
            session: { id: 3, code: 'RD-3' },
            students: { data: [student], current_page: 1, last_page: 2, per_page: 25, total: 26 },
            summary: { counts: { current: 1 }, pending_pairs: 0 },
            preview_url: '/consultation/sessions/3/cmi-preparation/preview',
            prepare_url: '/consultation/sessions/3/cmi-preparation/prepare',
        },
    });
}

it('registers a page-local guide target and begins manual progress without exposing student data', async () => {
    const view = renderPage();
    expect(view.container.querySelectorAll('[data-xiam-surface="cmi-preparation"]')).toHaveLength(1);
    expect(view.container.querySelectorAll('[data-tour="cmi-preparation-status"]')).toHaveLength(1);
    expect(view.container.querySelectorAll('[data-tour]')).toHaveLength(1);
    expect(view.container.querySelectorAll('[data-tour-spotlight]')).toHaveLength(1);

    await fireEvent.click(screen.getByRole('button', { name: 'CMI preparation guide' }));

    expect(walkthroughCoordinator.activeForTour('consultation-cmi-preparation')).toMatchObject({
        pageKey: 'tour:consultation-cmi-preparation',
        revision: 1,
    });
    walkthroughCoordinator.finish('consultation-cmi-preparation', 'skipped', 'overview');
});

it('labels restricted progress counts as applying to the visible page only', () => {
    render(CmiPreparation, {
        props: {
            session: { id: 3, code: 'RD-3' },
            students: { data: [student], current_page: 1, last_page: 2, per_page: 2, total: 3 },
            summary: {
                pending_pairs: 2,
                pending_pairs_scope: 'page',
                pending_course_pairs: [
                    { attempt_id: 41, program_id: 17 },
                    { attempt_id: 41, program_id: 18 },
                ],
            },
            preview_url: '/preview',
            prepare_url: '/prepare',
        },
    });

    expect(screen.getByText('Pairs in progress on this page').nextElementSibling?.textContent).toBe('2');
});

it('loads course statuses progressively with a strict concurrency bound', async () => {
    const entries = [1, 2, 3, 4, 5].map((program_id) => ({
        program_id,
        url: `/status/${program_id}`,
    }));
    let activeRequests = 0;
    let maxActiveRequests = 0;
    const received = [];

    await loadCourseStatusesProgressively(entries, {
        request: async (url) => {
            activeRequests += 1;
            maxActiveRequests = Math.max(maxActiveRequests, activeRequests);
            if (url.endsWith('/3')) expect(received).toHaveLength(1);
            await Promise.resolve();
            activeRequests -= 1;
            return { url };
        },
        onSuccess: (entry, response) => received.push([entry.program_id, response.url]),
        onFailure: () => {
            throw new Error('Unexpected status request failure.');
        },
    });

    expect(maxActiveRequests).toBe(2);
    expect(received.map(([programId]) => programId)).toEqual([1, 2, 3, 4, 5]);
});

it('polls only pending course entries and excludes terminal statuses', () => {
    const studentWithUrls = {
        attempt_id: 41,
        course_status_urls: [17, 18, 19, 20].map((program_id) => ({ program_id, url: `/status/${program_id}` })),
    };
    const statuses = [
        { id: 17, result_state: 'current' },
        { id: 18, result_state: 'pending' },
        { id: 19, result_state: 'failed', latest_attempt: { state: 'claimed' } },
    ];

    expect(courseStatusEntriesForStudent(
        studentWithUrls,
        statuses,
        true,
        [{ attempt_id: 41, program_id: 20 }],
    ).map((entry) => entry.program_id)).toEqual([18, 19, 20]);
});

it('keeps explicit selection state capped at fifty and excludes current, pending, and uncertain pairs', () => {
    const pair = { attempt_id: 41, program_id: 17, context_digest: 'a'.repeat(64) };
    let selected = [];
    for (let index = 0; index < MAX_CMI_PREPARATION_PAIRS; index += 1) {
        const result = togglePreparationPair(selected, {
            attempt_id: index + 1,
            program_id: 17,
            context_digest: String(index).padStart(64, '0'),
        });
        selected = result.selectedPairs;
        expect(result.limitReached).toBe(false);
    }
    const capped = togglePreparationPair(selected, pair);
    expect(capped.limitReached).toBe(true);
    expect(capped.selectedPairs).toHaveLength(50);
    expect(togglePreparationPair([pair], pair).selectedPairs).toEqual([]);
    expect(isPreparationPairSelectable(eligible)).toBe(true);
    expect(isPreparationPairSelectable({ ...eligible, result_state: 'current' })).toBe(false);
    expect(isPreparationPairSelectable({ ...eligible, result_state: 'pending' })).toBe(false);
    expect(isPreparationPairSelectable({ ...eligible, result_state: 'uncertain' })).toBe(false);
    expect(isPreparationPairSelectable({
        ...eligible,
        execution: { allowed: false, reason: 'worker_unavailable' },
    })).toBe(true);
});

it('confirms only exact server-preview identities and rejects stale or appended pairs', () => {
    const selected = [{ attempt_id: 41, program_id: 17, context_digest: 'a'.repeat(64) }];
    const preview = {
        preview_token: 'preview-token',
        pair_count: 1,
        pairs: [{ ...selected[0], application_no: 'APP-041', applicant_name: 'Example Student', program_code: 'BSIT', program_name: 'Information Technology' }],
    };
    expect(previewMatchesSelection(preview, selected)).toBe(true);
    expect(exactPreviewConfirmation(preview, selected)).toEqual({ preview_token: 'preview-token', pairs: selected });
    expect(previewMatchesSelection({ ...preview, pairs: [...preview.pairs, { ...preview.pairs[0], program_id: 18 }] }, selected)).toBe(false);
    expect(previewMatchesSelection({ ...preview, pairs: [{ ...preview.pairs[0], context_digest: 'c'.repeat(64) }] }, selected)).toBe(false);
});
it('binds explicit uncertain-review intent into exact pair preview and confirmation', () => {
    const reviewedPair = {
        attempt_id: 41,
        program_id: 17,
        context_digest: 'a'.repeat(64),
        reviewed_new_attempt: true,
    };
    const preview = {
        preview_token: 'reviewed-preview',
        pair_count: 1,
        pairs: [{
            ...reviewedPair,
            application_no: 'APP-041',
            applicant_name: 'Example Student',
            program_code: 'BSIT',
            program_name: 'Information Technology',
        }],
    };
    expect(previewMatchesSelection(preview, [reviewedPair])).toBe(true);
    expect(exactPreviewConfirmation(preview, [reviewedPair])).toEqual({
        preview_token: 'reviewed-preview',
        pairs: [reviewedPair],
    });
    expect(
        previewMatchesSelection(
            { ...preview, pairs: [{ ...preview.pairs[0], reviewed_new_attempt: false }] },
            [reviewedPair],
        ),
    ).toBe(false);
});

it('uses explicit pairs, shows the exact preview, submits only those pairs, and performs no inference during reads or navigation', async () => {
    const pair = { attempt_id: 41, program_id: 17, context_digest: 'a'.repeat(64) };
    const preview = {
        preview_token: 'preview-token',
        pair_count: 1,
        pairs: [{ ...pair, application_no: 'APP-041', applicant_name: 'Example Student', program_code: 'BSIT', program_name: 'Information Technology' }],
    };
    request.mockResolvedValueOnce(preview).mockResolvedValueOnce({ claimed_count: 1, skipped_current_count: 0, pairs: [{ ...pair, result_state: 'pending' }] });
    const view = renderPage();
    await fireEvent.click(screen.getByRole('button', { name: /show states/i }));
    expect((screen.getByRole('checkbox', { name: /BSED/ }) as HTMLInputElement).disabled).toBe(true);
    await fireEvent.click(screen.getByRole('checkbox', { name: 'Prepare APP-041 for BSIT' }));
    expect(screen.getByText('Selected pairs (1)')).toBeTruthy();
    expect(screen.queryByRole('button', { name: 'CMI preparation guide' })).toBeNull();
    expect(document.querySelector('[data-xiam-surface="cmi-preparation"]')?.getAttribute('data-walkthrough-blocker')).toBe('true');
    expect(screen.queryByRole('checkbox', { name: /select all/i })).toBeNull();
    await fireEvent.click(screen.getByRole('button', { name: 'Preview exact pairs' }));
    await screen.findByRole('region', { name: 'Exact preparation preview' });
    expect(screen.queryByRole('button', { name: 'CMI preparation guide' })).toBeNull();
    expect(document.querySelector('[data-xiam-surface="cmi-preparation"]')?.getAttribute('data-walkthrough-blocker')).toBe('true');
    expect(request).toHaveBeenCalledTimes(1);
    expect(request.mock.calls[0][0]).toBe('/consultation/sessions/3/cmi-preparation/preview');
    expect(request.mock.calls[0][1]).toEqual({ pairs: [pair] });
    await fireEvent.click(screen.getByRole('button', { name: 'Next students' }));
    expect(routerGet).toHaveBeenCalledWith(
        '/consultation/sessions/3/cmi-preparation',
        { page: 2 },
        expect.objectContaining({ preserveState: true }),
    );
    expect(screen.getByText('Selected pairs (1)')).toBeTruthy();
    expect(screen.getByRole('region', { name: 'Exact preparation preview' })).toBeTruthy();
    expect(request).toHaveBeenCalledTimes(1);
    await fireEvent.click(screen.getByRole('button', { name: 'Prepare 1 exact pair(s)' }));
    await waitFor(() => expect(request).toHaveBeenCalledTimes(2));
    expect(request.mock.calls[1][0]).toBe('/consultation/sessions/3/cmi-preparation/prepare');
    expect(request.mock.calls[1][1]).toEqual({ preview_token: 'preview-token', pairs: [pair] });
    expect(screen.getByText(/Claimed: 1 · Skipped current: 0/)).toBeTruthy();
    expect(routerReload).toHaveBeenCalledWith(
        expect.objectContaining({ only: ['students', 'summary', 'session_preparation'] }),
    );
    view.unmount();
});
it('clears unpreviewed cross-page selection with an accessible notice and makes no model request', async () => {
    const view = renderPage();
    await fireEvent.click(screen.getByRole('button', { name: /show states/i }));
    await fireEvent.click(screen.getByRole('checkbox', { name: 'Prepare APP-041 for BSIT' }));
    expect(screen.getByText('Selected pairs (1)')).toBeTruthy();
    await fireEvent.click(screen.getByRole('button', { name: 'Next students' }));
    expect(screen.queryByText('Selected pairs (1)')).toBeNull();
    expect(screen.getByRole('status').textContent).toContain('Selection cleared');
    expect(request).not.toHaveBeenCalled();
    expect(routerGet).toHaveBeenCalledTimes(1);
    view.unmount();
});
it('renders current, historical, unavailable, pending, failed, and uncertain results distinctly', async () => {
    const statuses = [
        {
            ...eligible,
            result_state: 'current',
            current_result: { index: 85.511, prediction_origin: 'genuine_tabpfn', cohort_identity: 'cohort-a' },
            latest_attempt: { state: 'failed' },
        },
        { ...eligible, id: 18, code: 'HIST', result_state: 'historical', current_result: null },
        { ...eligible, id: 19, code: 'UNAV', eligibility: { status: 'unavailable', blockers: [{ code: 'identity', message: 'Education identity unavailable.' }] }, result_state: 'unavailable', execution: { allowed: false, reason: null } },
        { ...eligible, id: 20, code: 'PEND', result_state: 'pending' },
        { ...eligible, id: 21, code: 'FAIL', result_state: 'failed' },
        { ...eligible, id: 22, code: 'UNC', result_state: 'uncertain' },
    ];
    render(CmiPreparation, {
        props: {
            session: { id: 3, code: 'RD-3' },
            students: { data: [{ ...student, course_statuses: statuses }], current_page: 1, last_page: 1, per_page: 25, total: 1 },
            preview_url: '/preview',
            prepare_url: '/prepare',
        },
    });
    await fireEvent.click(screen.getByRole('button', { name: /show states/i }));
    for (const label of ['Historical result', 'Unavailable', 'Pending', 'Failed', 'Outcome uncertain']) {
        expect(screen.getByText(label)).toBeTruthy();
    }
    expect(
        screen
            .getAllByText(/^Current result/)
            .some((element) => element.textContent?.includes('Current CMI 85.51')),
    ).toBe(true);
    expect(screen.getByText(/Current CMI 85.51%/)).toBeTruthy();
    expect(screen.getByText(/Latest attempt · Failed; this does not replace the course’s current result state/)).toBeTruthy();
    expect(screen.getByText('Education identity unavailable.')).toBeTruthy();
    expect(screen.getByText(/automatic retry is unavailable/)).toBeTruthy();
});
it('refreshes only the Inertia status GET and does not issue a prediction request', async () => {
    renderPage();
    await fireEvent.click(screen.getByRole('button', { name: 'Refresh statuses' }));
    expect(routerReload).toHaveBeenCalledWith(
        expect.objectContaining({ only: ['students', 'summary', 'session_preparation'] }),
    );
    expect(request).not.toHaveBeenCalled();
});
it('polls queued work through same-page Inertia GET reloads only', async () => {
    vi.useFakeTimers();
    const view = render(CmiPreparation, {
        props: {
            session: { id: 3, code: 'RD-3' },
            students: {
                data: [{
                    ...student,
                    course_statuses: [{ ...eligible, result_state: 'pending' }],
                }],
                current_page: 1,
                last_page: 1,
                per_page: 25,
                total: 1,
            },
            summary: { pending_pairs: 1 },
            preview_url: '/preview',
            prepare_url: '/prepare',
        },
    });
    await vi.advanceTimersByTimeAsync(5000);
    expect(routerReload).toHaveBeenCalledWith(
        expect.objectContaining({ only: ['summary', 'session_preparation'] }),
    );
    expect(request).not.toHaveBeenCalled();
    view.unmount();
    vi.useRealTimers();
});
it('requires a visible explicit review before an uncertain pair enters preview and confirmation', async () => {
    const reviewedPair = {
        attempt_id: 41,
        program_id: 17,
        context_digest: 'a'.repeat(64),
        reviewed_new_attempt: true,
    };
    const preview = {
        preview_token: 'uncertain-review-token',
        pair_count: 1,
        pairs: [{
            ...reviewedPair,
            application_no: 'APP-041',
            applicant_name: 'Example Student',
            program_code: 'BSIT',
            program_name: 'Information Technology',
        }],
    };
    request
        .mockResolvedValueOnce(preview)
        .mockResolvedValueOnce({
            claimed_count: 1,
            skipped_current_count: 0,
            pairs: [{ ...reviewedPair, state: 'claimed' }],
        });
    render(CmiPreparation, {
        props: {
            session: { id: 3, code: 'RD-3' },
            students: {
                data: [{
                    ...student,
                    course_statuses: [{
                        ...eligible,
                        result_state: 'uncertain',
                        review_retry_allowed: true,
                    }],
                }],
                current_page: 1,
                last_page: 1,
                per_page: 25,
                total: 1,
            },
            summary: { counts: { uncertain: 1 }, pending_pairs: 0 },
            preview_url: '/consultation/sessions/3/cmi-preparation/preview',
            prepare_url: '/consultation/sessions/3/cmi-preparation/prepare',
        },
    });
    await fireEvent.click(screen.getByRole('button', { name: /show states/i }));
    expect(
        (screen.getByRole('checkbox', { name: 'Prepare APP-041 for BSIT' }) as HTMLInputElement).disabled,
    ).toBe(true);
    await fireEvent.click(
        screen.getByRole('button', { name: 'Review and request new attempt' }),
    );
    expect(screen.getByRole('region', { name: 'Review uncertain CMI new attempt' }).textContent).toContain('The prior execution outcome is uncertain.');
    expect(screen.getByText(/Current pinned context SHA-256/)).toBeTruthy();
    const addReviewedPair = screen.getByRole('button', { name: 'Add reviewed new attempt' }) as HTMLButtonElement;
    expect(addReviewedPair.disabled).toBe(true);
    await fireEvent.click(screen.getByLabelText(/I reviewed this uncertain outcome/));
    await fireEvent.click(addReviewedPair);
    expect(screen.getByText(/Explicitly reviewed a new attempt/)).toBeTruthy();
    await fireEvent.click(screen.getByRole('button', { name: 'Preview exact pairs' }));
    await screen.findByRole('region', { name: 'Exact preparation preview' });
    expect(request.mock.calls[0][1]).toEqual({ pairs: [reviewedPair] });
    expect(screen.getByText(/Explicitly reviewed new attempt: prior outcome was uncertain/)).toBeTruthy();
    await fireEvent.click(screen.getByRole('button', { name: 'Prepare 1 exact pair(s)' }));
    await waitFor(() => expect(request).toHaveBeenCalledTimes(2));
    expect(request.mock.calls[1][1]).toEqual({
        preview_token: 'uncertain-review-token',
        pairs: [reviewedPair],
    });
});
it('clears student course data after per-course authorization is denied', async () => {
    request.mockRejectedValueOnce({ status: 403, message: 'Denied' });
    render(CmiPreparation, {
        props: {
            session: { id: 3, code: 'RD-3' },
            students: {
                data: [{
                    ...student,
                    course_status_urls: [{ program_id: 17, url: '/consultation/applicants/41/cmi/courses/17' }],
                }],
                current_page: 1,
                last_page: 1,
                per_page: 2,
                total: 1,
            },
            summary: { pending_pairs: 0, pending_course_pairs: [] },
            preview_url: '/preview',
            prepare_url: '/prepare',
        },
    });

    await fireEvent.click(screen.getByRole('button', { name: /show states/i }));
    const deniedAlerts = await screen.findAllByRole('alert');
    expect(deniedAlerts.some((alert) => /Current access to this student and course could not be confirmed/.test(alert.textContent ?? ''))).toBe(true);
    expect(deniedAlerts.some((alert) => /Private course statuses were cleared/.test(alert.textContent ?? ''))).toBe(true);
    expect(screen.queryByRole('checkbox', { name: /BSIT/ })).toBeNull();
});
it('resumes only an explicitly authorized failed current-session dispatch', async () => {
    request.mockResolvedValueOnce({ request_id: 7, state: 'queued' });
    const view = render(CmiPreparation, {
        props: {
            session: { id: 3, code: 'RD-3', status: 'published', version: 5 },
            students: { data: [], current_page: 1, last_page: 1, per_page: 2, total: 0 },
            summary: { pending_pairs: 0, pending_course_pairs: [] },
            session_preparation: {
                id: 7,
                state: 'failed',
                is_current: true,
                can_resume: true,
                resume_url: '/consultation/sessions/3/cmi-preparation/7/resume',
            },
            preview_url: '/preview',
            prepare_url: '/prepare',
        },
    });

    await fireEvent.click(screen.getByRole('button', { name: 'Resume session dispatch' }));
    await waitFor(() => expect(request).toHaveBeenCalledTimes(1));
    expect(request.mock.calls[0]).toEqual([
        '/consultation/sessions/3/cmi-preparation/7/resume',
        {},
    ]);
    await waitFor(() => expect(routerReload).toHaveBeenCalledWith(
        expect.objectContaining({ only: ['students', 'summary', 'session_preparation'] }),
    ));
    view.unmount();
});
