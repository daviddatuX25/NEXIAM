// @vitest-environment jsdom
import {
    cleanup,
    fireEvent,
    render,
    screen,
    waitFor,
    within,
} from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';
import CmiConsultationHarness from './fixtures/CmiConsultationHarness.svelte';
import CmiOuterTabsHarness from './fixtures/CmiOuterTabsHarness.svelte';
import * as requests from '../../resources/js/lib/governanceRequests';
import * as toast from '../../resources/js/lib/toast.js';

afterEach(() => {
    cleanup();
    vi.restoreAllMocks();
});
const configuration = {
    context_key: 'owned-synthetic-case',
    programs: [
        {
            id: 13,
            code: 'BSIT',
            name: 'Information Technology',
            comparison_url: '/proof/13',
            evaluation_url: '/proof/13/evaluate',
            context_digest: 'a'.repeat(64),
        },
        {
            id: 14,
            code: 'BA-EL',
            name: 'English Language',
            comparison_url: '/proof/14',
            evaluation_url: '/proof/14/evaluate',
            context_digest: 'b'.repeat(64),
        },
    ],
};
type SupportFixture = {
    version: string;
    program: { id: number };
    source: {
        revision_identity: string;
        content_sha256: string;
        version: number;
    } | null;
    basis?: {
        evidence_sha256?: string;
        context_sha256?: string;
        schema_identity?: string;
    } | null;
    comparisons: {
        aptitude: {
            axes: {
                key: string;
                label: string;
                value: number | null;
                scale: string | null;
                status: string;
                category_label: string | null;
            }[];
            radar: { available: boolean };
            status?: string;
            reason?: string;
        };
        gwa: {
            value: number | null;
            status: string;
            category_label: string | null;
            reason?: string;
        };
        education: {
            pathway: string;
            status: string;
            category: string | null;
            category_label?: string;
        };
    };
    readiness?: {
        ready: boolean;
        blockers: {
            code: string;
            message: string;
            remedy_url?: string | null;
            remedy_label?: string | null;
        }[];
    };
    availability: { status: 'available' | 'held'; reason: string | null };
    execution: { allowed: boolean; reason: string | null };
    model: {
        status: string;
        index: number | null;
        reason: string;
        context_digest: string;
        prediction_origin?: string;
    };
    command?: {
        idempotency_key: string;
        status: 'pending' | 'succeeded' | 'unavailable' | 'conflicted';
        shared_claim?: boolean;
    };
    command_url_template?: string;
};
function result(id = 13, index: number | null = null): SupportFixture {
    return {
        version: 'cmi-support-v1',
        program: { id },
        source: {
            revision_identity: '11111111-1111-4111-8111-111111111111',
            content_sha256: 'b'.repeat(64),
            version: 3,
        },
        comparisons: {
            aptitude: {
                axes: [
                    {
                        key: 'LOGIC',
                        label: 'Logic',
                        value: 0,
                        scale: 'percentile_rank',
                        status: 'available',
                        category_label: 'Low alignment',
                    },
                ],
                radar: { available: false },
            },
            gwa: {
                value: 88.5,
                status: 'available',
                category_label: 'Strong alignment',
            },
            education: {
                pathway: 'als',
                status: 'not_applicable',
                category: null,
            },
        },
        availability: { status: 'available', reason: null },
        execution: { allowed: true, reason: null },
        model: {
            status: index === null ? 'unavailable' : 'available',
            index,
            reason: 'execution_disabled',
            context_digest: 'a'.repeat(64),
        },
    };
}
function courseButton(programId: string, scope = screen) {
    const name =
        programId === '13'
            ? /BSIT.*Information Technology/
            : /BA-EL.*English Language/;
    return scope.getByRole('button', { name });
}

async function selectCourse(programId: string, scope = screen) {
    if (programId === '') {
        await fireEvent.click(
            scope.getByRole('button', { name: 'Clear selected course' }),
        );
        return;
    }
    await fireEvent.click(courseButton(programId, scope));
}
it('reads current course status and selection only issues comparison GETs', async () => {
    const courseStatuses = {
        version: 'cmi-course-status-v1',
        programs: [
            {
                id: 13,
                code: 'BSIT',
                name: 'Information Technology',
                eligibility: { status: 'eligible', blockers: [] },
                execution: { allowed: true, reason: null },
                result_state: 'current',
                current_result: {
                    index: 85.51,
                    prediction_origin: 'genuine_tabpfn',
                    cohort_identity: 'cohort-one',
                },
                latest_attempt: { state: 'failed' },
                context_digest: 'a'.repeat(64),
                status_url: '/status-read/13',
                comparison_url: '/status-course/13',
                evaluation_url: '/status-course/13/evaluate',
            },
            ...Array.from({ length: 5 }, (_, index) => ({
                id: 14 + index,
                code: `COURSE-${index + 2}`,
                name: `Course ${index + 2}`,
                eligibility: { status: 'eligible', blockers: [] },
                execution: { allowed: true, reason: null },
                result_state: 'unevaluated',
                current_result: null,
                context_digest: `${index}`.repeat(64),
                status_url: `/status-read/${14 + index}`,
                comparison_url: `/status-course/${14 + index}`,
                evaluation_url: `/status-course/${14 + index}/evaluate`,
            })),
        ],
    };
    const request = vi.spyOn(requests, 'governanceRequest').mockImplementation(
        async (url) => {
            const status = courseStatuses.programs.find(
                (program) => program.status_url === url,
            );
            if (status) return { version: 'cmi-course-status-v1', program: status };
            if (url === '/status-course/13') return result(13);
            if (url === '/status-course/18') return result(18);
            throw new Error(`Unexpected CMI request ${url}`);
        },
    );
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            programs: courseStatuses.programs.map((program) => ({
                ...program,
                status_url: program.status_url,
            })),
        },
        scopeKey: 'staff:1',
    });
    await screen.findByText('85.51%');
    await waitFor(() => expect(request).toHaveBeenCalledTimes(6));
    await fireEvent.click(
        screen.getByRole('button', { name: /BSIT.*Information Technology/i }),
    );
    await screen.findByText(
        'A current success is available; this course is skipped for another evaluation.',
    );
    expect(screen.queryByRole('button', { name: 'Evaluate CMI' })).toBeNull();
    const currentResult = screen.getByRole('status', {
        name: 'Current CMI result',
    });
    expect(currentResult.querySelector('p')?.textContent?.replace(/\s+/g, ' ')).toContain('85.51%');
    expect(currentResult.textContent).toContain('Advisory index, not an admission probability.');
    expect(screen.getByText(/Latest attempt · Failed; the current result above is retained/)).toBeTruthy();
    expect(screen.getByText('Current comparable results')).toBeTruthy();
    expect(screen.queryByText('cohort-one')).toBeNull();
    const fiveVisibleCourses = ['BSIT', 'COURSE-2', 'COURSE-3', 'COURSE-4', 'COURSE-5'];
    expect(fiveVisibleCourses).toHaveLength(5);
    for (const code of fiveVisibleCourses) {
        expect(screen.getByRole('button', { name: new RegExp(`^${code}`) })).toBeTruthy();
    }
    const sixthCourse = screen.getByRole('button', { name: /COURSE-6.*Course 6/i });
    expect(sixthCourse.closest('details')?.open).toBe(false);
    const exploreMore = screen.getByText(/Explore more/);
    expect(exploreMore.tagName.toLowerCase()).toBe('summary');
    await fireEvent.click(exploreMore);
    expect(sixthCourse.closest('details')?.open).toBe(true);
    await fireEvent.click(
        screen.getByRole('button', { name: /COURSE-6.*Course 6/i }),
    );
    await screen.findByRole('button', { name: 'Evaluate CMI' });
    expect(request.mock.calls.map(([url]) => url)).toEqual([
        ...courseStatuses.programs.map((program) => program.status_url),
        '/status-course/13',
        '/status-course/18',
    ]);
    expect(request).toHaveBeenCalledTimes(8);
});
it('shows the authorized program immediately and its saved status as soon as the per-course GET completes', async () => {
    const pending = Promise.withResolvers<{
        version: string;
        program: Record<string, unknown>;
    }>();
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockReturnValueOnce(pending.promise);
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    expect(courseButton('13')).toBeTruthy();
    expect(screen.getByText('Loading status…')).toBeTruthy();
    pending.resolve({
        version: 'cmi-course-status-v1',
        program: {
            id: 13,
            code: 'BSIT',
            name: 'Information Technology',
            eligibility: { status: 'eligible', blockers: [] },
            execution: { allowed: true, reason: null },
            result_state: 'unevaluated',
            current_result: null,
            context_digest: 'a'.repeat(64),
            comparison_url: '/status-course/13',
            evaluation_url: '/status-course/13/evaluate',
        },
    });
    await screen.findAllByText('Not evaluated');
    expect(request).toHaveBeenCalledWith(
        '/status-read/13',
        undefined,
        expect.any(AbortSignal),
    );
});
it('keeps per-course status failures retryable without replacing the authorized course list', async () => {
    const status = {
        version: 'cmi-course-status-v1',
        program: {
            id: 13,
            code: 'BSIT',
            name: 'Information Technology',
            result_state: 'unevaluated',
            current_result: null,
            comparison_url: '/status-course/13',
            evaluation_url: '/status-course/13/evaluate',
        },
    };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockRejectedValueOnce(new Error('The status request failed.'))
        .mockResolvedValueOnce(status);
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    await screen.findByRole('button', { name: /Retry status/ });
    expect(courseButton('13')).toBeTruthy();
    await fireEvent.click(screen.getByRole('button', { name: 'Retry status' }));
    await screen.findAllByText('Not evaluated');
    expect(request).toHaveBeenCalledTimes(2);
});
it('clears previously saved course details when a fresh status read is denied', async () => {
    const status = {
        version: 'cmi-course-status-v1',
        program: {
            id: 13,
            code: 'BSIT',
            name: 'Information Technology',
            result_state: 'current',
            current_result: {
                index: 85.51,
                prediction_origin: 'genuine_tabpfn',
                cohort_identity: 'cohort-one',
            },
            comparison_url: '/status-course/13',
            evaluation_url: '/status-course/13/evaluate',
        },
    };
    vi.spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(status)
        .mockRejectedValueOnce(
            new requests.GovernanceRequestError('Access revoked.', 403),
        );
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    await screen.findByText('85.51%');
    await fireEvent.click(screen.getByRole('button', { name: /Refresh course statuses|Refreshing statuses/ }));
    await screen.findByRole('alert');
    expect(screen.queryByRole('button', { name: /BSIT.*Information Technology/i })).toBeNull();
    expect(screen.queryByText('85.51%')).toBeNull();
});
it('toasts once when previously pending CMI loading is observed complete', async () => {
    const pending = {
        version: 'cmi-course-status-v1',
        program: {
            id: 13,
            code: 'BSIT',
            name: 'Information Technology',
            result_state: 'pending',
            latest_attempt: { state: 'pending' },
            current_result: null,
            comparison_url: '/status-course/13',
            evaluation_url: '/status-course/13/evaluate',
        },
    };
    const completed = {
        version: 'cmi-course-status-v1',
        program: {
            ...pending.program,
            result_state: 'current',
            latest_attempt: { state: 'succeeded' },
            current_result: {
                index: 86.25,
                prediction_origin: 'genuine_tabpfn',
                cohort_identity: 'cohort-one',
            },
        },
    };
    const success = vi
        .spyOn(toast, 'success')
        .mockImplementation(() => 'toast-test-id');
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(pending)
        .mockResolvedValueOnce(completed)
        .mockResolvedValueOnce(completed);
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    await screen.findAllByText('Pending');
    expect(success).not.toHaveBeenCalled();
    await fireEvent.click(screen.getByRole('button', { name: /Refresh course statuses|Refreshing statuses/ }));
    await screen.findByLabelText('Current CMI 86.25 percent');
    expect(success).toHaveBeenCalledTimes(1);
    await fireEvent.click(screen.getByRole('button', { name: /Refresh course statuses|Refreshing statuses/ }));
    await waitFor(() => expect(request).toHaveBeenCalledTimes(3));
    expect(success).toHaveBeenCalledTimes(1);
});
it('marks retained current scores as last observed while status is pending and after refresh failure', async () => {
    const currentStatus = {
        version: 'cmi-course-status-v1',
        program: {
            id: 13,
            code: 'BSIT',
            name: 'Information Technology',
            result_state: 'current',
            current_result: {
                index: 85.51,
                prediction_origin: 'genuine_tabpfn',
                cohort_identity: 'cohort-one',
            },
            comparison_url: '/status-course/13',
            evaluation_url: '/status-course/13/evaluate',
        },
    };
    const revalidation = Promise.withResolvers<unknown>();
    let statusReads = 0;
    vi.spyOn(requests, 'governanceRequest').mockImplementation(async (url) => {
        if (url === '/status-read/13') {
            statusReads += 1;
            return statusReads === 1 ? currentStatus : revalidation.promise;
        }
        if (url === '/status-course/13') return result(13);
        throw new Error(`Unexpected CMI request ${url}`);
    });
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
        initialProgramId: '13',
    });
    await screen.findByRole('status', { name: 'Current CMI result' });
    await fireEvent.click(screen.getByRole('button', { name: /Refresh course statuses|Refreshing statuses/ }));
    await screen.findByRole('status', {
        name: 'Last observed CMI result; freshness unverified',
    });
    expect(
        screen.getByLabelText('Last observed CMI 85.51 percent; freshness unverified'),
    ).toBeTruthy();
    expect(screen.queryByLabelText('Current CMI 85.51 percent')).toBeNull();
    revalidation.reject(new Error('Status refresh failed.'));
    await screen.findByRole('button', { name: 'Retry status' });
    expect(
        screen.getByRole('status', {
            name: 'Last observed CMI result; freshness unverified',
        }),
    ).toBeTruthy();
    expect(screen.queryByLabelText('Current CMI 85.51 percent')).toBeNull();
});
it('does not toast for completed work without a genuine current result', async () => {
    const pending = {
        version: 'cmi-course-status-v1',
        program: {
            id: 13,
            code: 'BSIT',
            name: 'Information Technology',
            result_state: 'pending',
            latest_attempt: { state: 'pending' },
        },
    };
    const completedWithoutCurrent = {
        version: 'cmi-course-status-v1',
        program: {
            ...pending.program,
            result_state: 'historical',
            latest_attempt: { state: 'succeeded' },
            current_result: null,
        },
    };
    const success = vi
        .spyOn(toast, 'success')
        .mockImplementation(() => 'toast-test-id');
    vi.spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(pending)
        .mockResolvedValueOnce(completedWithoutCurrent);
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    await screen.findAllByText('Pending');
    await fireEvent.click(screen.getByRole('button', { name: /Refresh course statuses|Refreshing statuses/ }));
    await screen.findByText('Historical result');
    expect(success).not.toHaveBeenCalled();
});
it('withholds fallback course rows when authorized per-course status endpoints are absent', async () => {
    const request = vi.spyOn(requests, 'governanceRequest');
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            course_status_url: '/consultation/applicants/41/cmi/courses',
        },
        scopeKey: 'staff:1',
    });
    expect(screen.getByRole('alert').textContent).toContain(
        'The current course-status endpoint is not configured.',
    );
    expect(
        screen.queryByRole('button', { name: /BSIT.*Information Technology/i }),
    ).toBeNull();
    expect(request).not.toHaveBeenCalled();
});
it('shows only courses with an authorized per-course status endpoint', async () => {
    const request = vi.spyOn(requests, 'governanceRequest').mockResolvedValue({
        version: 'cmi-course-status-v1',
        program: {
            id: 13,
            code: 'BSIT',
            name: 'Information Technology',
            result_state: 'unevaluated',
            current_result: null,
        },
    });
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            programs: [
                { ...configuration.programs[0], status_url: '/status-read/13' },
                configuration.programs[1],
            ],
        },
        scopeKey: 'staff:1',
    });
    await waitFor(() => expect(request).toHaveBeenCalledTimes(1));
    expect(courseButton('13')).toBeTruthy();
    expect(screen.queryByRole('button', { name: /BA-EL.*English Language/i })).toBeNull();
});
it('keeps row selection, outer-tab navigation, and status refresh GET-only', async () => {
    const courseStatus = {
        id: 13,
        code: 'BSIT',
        name: 'Information Technology',
        eligibility: { status: 'eligible', blockers: [] },
        execution: { allowed: true, reason: null },
        result_state: 'unevaluated',
        current_result: null,
        context_digest: 'a'.repeat(64),
        comparison_url: '/status-course/13',
        evaluation_url: '/status-course/13/evaluate',
    };
    const read = { version: 'cmi-course-status-v1', program: courseStatus };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(read)
        .mockResolvedValueOnce(result(13))
        .mockResolvedValueOnce(read);
    render(CmiOuterTabsHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
        initialProgramId: '',
    });
    await screen.findAllByText('Not evaluated');
    await fireEvent.click(
        screen.getByRole('button', { name: /BSIT.*Information Technology/i }),
    );
    await screen.findByRole('region', {
        name: 'Independent aptitude comparisons',
    });
    await fireEvent.click(screen.getByRole('tab', { name: 'Profile' }));
    await fireEvent.click(screen.getByRole('tab', { name: 'Analysis' }));
    await fireEvent.click(
        screen.getByRole('button', { name: 'Refresh course statuses' }),
    );
    await waitFor(() => expect(request).toHaveBeenCalledTimes(3));
    expect(request.mock.calls.map(([url, payload]) => [url, payload])).toEqual([
        ['/status-read/13', undefined],
        ['/status-course/13', undefined],
        ['/status-read/13', undefined],
    ]);
    expect(
        request.mock.calls.some(([url]) => url === '/status-course/13/evaluate'),
    ).toBe(false);
});
it('joins a shared claim through a status GET without reading or rebinding another actor receipt', async () => {
    const key = 'cccccccc-cccc-4ccc-8ccc-cccccccccccc';
    vi.spyOn(crypto, 'randomUUID').mockReturnValue(key);
    const eligibleProgram = {
        id: 13,
        code: 'BSIT',
        name: 'Information Technology',
        eligibility: { status: 'eligible', blockers: [] },
        execution: { allowed: true, reason: null },
        result_state: 'unevaluated',
        current_result: null,
        context_digest: 'a'.repeat(64),
        status_url: '/status-read/13',
        comparison_url: '/status-course/13',
        evaluation_url: '/status-course/13/evaluate',
    };
    const initialStatuses = { version: 'cmi-course-status-v1', program: eligibleProgram };
    const pendingStatus = {
        version: 'cmi-course-status-v1',
        program: {
            ...eligibleProgram,
            result_state: 'pending',
            latest_attempt: { state: 'pending' },
        },
    };
    const sharedJoin = {
        ...result(13),
        command: { idempotency_key: key, status: 'pending' as const, shared_claim: true },
    };
    let evaluationRequests = 0;
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockImplementation(async (url) => {
            if (url === '/status-read/13') {
                return evaluationRequests > 0 ? pendingStatus : initialStatuses;
            }
            if (url === '/status-course/13') {
                return result(13);
            }
            if (url === '/status-course/13/evaluate') {
                evaluationRequests += 1;
                return sharedJoin;
            }
            throw new Error(`Unexpected CMI request ${url}`);
        });

    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            programs: [eligibleProgram],
        },
        scopeKey: 'staff:1',
        initialProgramId: '13',
    });
    await screen.findByRole('button', { name: 'Evaluate CMI' });
    await waitFor(() =>
        expect((screen.getByRole('button', { name: 'Evaluate CMI' }) as HTMLButtonElement).disabled).toBe(false),
    );
    await fireEvent.click(screen.getByRole('button', { name: 'Evaluate CMI' }));
    await screen.findAllByText('Pending');
    expect(screen.getByText(/CMI work is already in progress\. Refresh status/)).toBeTruthy();

    expect(request.mock.calls.filter(([url]) => url === '/status-course/13/evaluate')).toHaveLength(1);
    expect(request.mock.calls.some(([url]) => String(url).includes('/commands/'))).toBe(false);
    expect(request.mock.calls.filter(([url]) => url === '/status-read/13').length).toBeGreaterThanOrEqual(2);
    expect(request.mock.calls.filter(([url]) => url === '/status-course/13').length).toBeGreaterThanOrEqual(2);
});
it('requires review before an uncertain individual new attempt and refreshes status by GET after terminal success', async () => {
    const key = 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
    vi.spyOn(crypto, 'randomUUID').mockReturnValue(key);
    const uncertainProgram = {
        id: 13,
        code: 'BSIT',
        name: 'Information Technology',
        eligibility: { status: 'eligible', blockers: [] },
        execution: { allowed: true, reason: null },
        result_state: 'uncertain',
        current_result: null,
        context_digest: 'a'.repeat(64),
        latest_attempt: { state: 'uncertain' },
        review_retry_allowed: true,
        status_url: '/status-read/13',
        comparison_url: '/review-course/13',
        evaluation_url: '/review-course/13/evaluate',
    };
    const currentProgram = {
        ...uncertainProgram,
        result_state: 'current',
        current_result: {
            index: 71,
            prediction_origin: 'genuine_tabpfn',
            cohort_identity: 'cohort-one',
        },
        latest_attempt: { state: 'succeeded' },
        review_retry_allowed: false,
    };
    let evaluationRequests = 0;
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockImplementation(async (url) => {
            if (url === '/status-read/13') {
                return evaluationRequests > 0
                    ? { version: 'cmi-course-status-v1', program: currentProgram }
                    : { version: 'cmi-course-status-v1', program: uncertainProgram };
            }
            if (url === '/review-course/13') {
                return result(13, evaluationRequests > 0 ? 71 : undefined);
            }
            if (url === '/review-course/13/evaluate') {
                evaluationRequests += 1;
                return {
                    ...result(13, 71),
                    command: { idempotency_key: key, status: 'succeeded' as const },
                };
            }
            throw new Error(`Unexpected CMI request ${url}`);
        });
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            programs: [uncertainProgram],
        },
        scopeKey: 'staff:1',
    });
    await screen.findByRole('button', { name: /BSIT.*Information Technology/i });
    await fireEvent.click(
        screen.getByRole('button', { name: /BSIT.*Information Technology/i }),
    );
    await screen.findByRole('button', {
        name: 'Refresh comparisons',
    });
    expect(screen.queryByRole('button', { name: 'Evaluate CMI' })).toBeNull();
    await fireEvent.click(
        screen.getByText('Review uncertain outcome and request a new attempt'),
    );
    expect(request.mock.calls.filter(([url]) => url === '/review-course/13/evaluate')).toHaveLength(0);
    const acknowledgement = screen.getByLabelText(
        'I reviewed the uncertain outcome and the exact course context above.',
    );
    expect(
        (
            screen.getByRole('button', {
                name: 'Review and start new attempt',
            }) as HTMLButtonElement
        ).disabled,
    ).toBe(true);
    await fireEvent.click(acknowledgement);
    await waitFor(() =>
        expect((screen.getByRole('button', { name: 'Review and start new attempt' }) as HTMLButtonElement).disabled).toBe(false),
    );
    await fireEvent.click(
        screen.getByRole('button', { name: 'Review and start new attempt' }),
    );
    await screen.findByLabelText('Current CMI 71 percent');
    await waitFor(() =>
        expect(request.mock.calls.filter(([url]) => url === '/review-course/13/evaluate')).toHaveLength(1),
    );
    const evaluationCalls = request.mock.calls.filter(
        ([url]) => url === '/review-course/13/evaluate',
    );
    expect(evaluationCalls).toHaveLength(1);
    expect(evaluationCalls[0]?.[1]).toMatchObject({
        context_digest: 'a'.repeat(64),
        idempotency_key: key,
        reviewed_new_attempt: true,
    });
    expect(request.mock.calls.some(([url]) => String(url).includes('/commands/'))).toBe(false);
});

it('recovers a pending command by its exact server URL and labels test-adapter provenance', async () => {
    const key = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    const pending = {
        ...result(),
        command: { idempotency_key: key, status: 'pending' as const },
        command_url_template: '/commands/__COMMAND__',
    };
    const completed = {
        ...result(13, 72.5),
        command: { idempotency_key: key, status: 'succeeded' as const },
        model: { ...result(13, 72.5).model, prediction_origin: 'test_adapter' },
    };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(pending)
        .mockResolvedValueOnce(completed);
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await screen.findByText('Test-adapter result — not genuine TabPFN output');
    expect(request.mock.calls.map(([url]) => url)).toEqual([
        '/proof/13',
        `/commands/${key}`,
    ]);
    expect(screen.getByText('72.5')).toBeTruthy();
});

it('labels a genuine TabPFN result separately from a test adapter', async () => {
    const data = {
        ...result(13, 64),
        command: {
            idempotency_key: 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
            status: 'succeeded' as const,
        },
        model: { ...result(13, 64).model, prediction_origin: 'genuine_tabpfn' },
    };
    vi.spyOn(requests, 'governanceRequest').mockResolvedValue(data);
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await screen.findByText('Genuine TabPFN regression output');
    expect(
        screen.queryByText('Test-adapter result — not genuine TabPFN output'),
    ).toBeNull();
});

it('reads independent comparisons without executing and preserves them when explicit evaluation is disabled', async () => {
    const data = {
        ...result(),
        execution: {
            allowed: false,
            reason: 'Model execution is disabled by the operator.',
        },
        model: { ...result().model, reason: 'execution_disabled' },
    };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(data);
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    expect(request).not.toHaveBeenCalled();
    await selectCourse('13');
    await screen.findByRole('region', {
        name: 'Independent aptitude comparisons',
    });
    expect(request.mock.calls.map((call) => call[1])).toEqual([undefined]);
    await fireEvent.click(screen.getByRole('tab', { name: 'Education fit' }));
    expect(
        screen.getByRole('tabpanel', { name: 'Education fit' }).textContent,
    ).toContain('Not applicable — ALS');
    await fireEvent.click(screen.getByRole('tab', { name: 'GWA' }));
    expect(screen.getByRole('tabpanel', { name: 'GWA' }).textContent).toContain(
        '88.5',
    );
    expect(request).toHaveBeenCalledTimes(1);
    await fireEvent.click(screen.getByRole('tab', { name: 'Aptitude' }));
    expect(screen.getByText('0')).toBeTruthy();
    expect(screen.queryByRole('img')).toBeNull();
    const evaluateButton = screen.getByRole('button', {
        name: 'Evaluate CMI',
    }) as HTMLButtonElement;
    expect(evaluateButton.disabled).toBe(true);
    await fireEvent.click(evaluateButton);
    expect(request).toHaveBeenCalledTimes(1);
    expect(
        screen.getByRole('region', {
            name: 'Independent aptitude comparisons',
        }),
    ).toBeTruthy();
});

it('ignores a late course comparison and never attributes it to the new selection', async () => {
    const old = Promise.withResolvers<SupportFixture>();
    vi.spyOn(requests, 'governanceRequest').mockImplementation((url) =>
        url === '/proof/13' ? old.promise : Promise.resolve(result(14)),
    );
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await selectCourse('14');
    await screen.findByRole('region', {
        name: 'Independent aptitude comparisons',
    });
    await fireEvent.click(screen.getByRole('tab', { name: 'Education fit' }));
    expect(
        screen.getByRole('tabpanel', { name: 'Education fit' }).textContent,
    ).toContain('Not applicable — ALS');
    old.resolve({
        ...result(13),
        comparisons: {
            ...result(13).comparisons,
            education: {
                pathway: 'new',
                status: 'available',
                category: 'highly',
                category_label: 'Wrong old course',
            },
        },
    });
    await Promise.resolve();
    expect(screen.queryByText('Wrong old course')).toBeNull();
    expect(courseButton('14').getAttribute('aria-pressed')).toBe('true');
});

it('drops an in-flight result when the case or staff context changes', async () => {
    const pending = Promise.withResolvers<SupportFixture>();
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockImplementation((url) =>
            url.endsWith('/evaluate')
                ? pending.promise
                : Promise.resolve(result()),
        );
    const view = render(CmiConsultationHarness, {
        configuration,
        scopeKey: 'staff:1',
    });
    await selectCourse('13');
    await screen.findByRole('region', {
        name: 'Independent aptitude comparisons',
    });
    await fireEvent.click(screen.getByRole('button', { name: 'Evaluate CMI' }));
    await view.rerender({
        configuration: { ...configuration, context_key: 'different-case' },
        scopeKey: 'staff:2',
    });
    pending.resolve(result(13, 82.4));
    await waitFor(() =>
        expect(courseButton('13').getAttribute('aria-pressed')).toBe('false'),
    );
    expect(screen.queryByText('82.4')).toBeNull();
    expect(screen.queryByText('88.5')).toBeNull();
    expect(request).toHaveBeenCalledTimes(2);
});

it('hides protected values after a denied refresh and requires a newly authorized read', async () => {
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(result())
        .mockRejectedValueOnce(
            new requests.GovernanceRequestError('Access revoked.', 403),
        )
        .mockResolvedValueOnce(result());
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await screen.findByRole('region', {
        name: 'Independent aptitude comparisons',
    });
    await fireEvent.click(screen.getByRole('tab', { name: 'Education fit' }));
    await fireEvent.click(
        screen.getByRole('button', { name: 'Refresh comparisons' }),
    );
    await screen.findByRole('alert');
    expect(screen.queryByRole('region', { name: 'Independent GWA comparison' })).toBeNull();
    expect((screen.getByRole('button', { name: 'Evaluate CMI' }) as HTMLButtonElement).disabled).toBe(true);
    await fireEvent.click(
        screen.getByRole('button', { name: 'Refresh comparisons' }),
    );
    await screen.findByRole('tabpanel', { name: 'Education fit' });
    expect(request).toHaveBeenCalledTimes(3);
});

it('withholds a result bound to a different saved source even for the same course', async () => {
    vi.spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(result())
        .mockResolvedValueOnce({
            ...result(13, 82.4),
            source: {
                ...result().source!,
                revision_identity: '22222222-2222-4222-8222-222222222222',
            },
        });
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await screen.findByRole('region', {
        name: 'Independent aptitude comparisons',
    });
    await fireEvent.click(screen.getByRole('button', { name: 'Evaluate CMI' }));
    await screen.findByRole('alert');
    expect(screen.queryByText('82.4')).toBeNull();
    expect(
        screen.queryByRole('region', { name: 'Independent GWA comparison' }),
    ).toBeNull();
});

it('does not relabel an unknown or nonpercentile unit as PR', async () => {
    const data = result();
    data.comparisons.aptitude.axes[0] = {
        key: 'LOGIC',
        label: 'Logic',
        value: 5,
        scale: 'stanine',
        status: 'unavailable',
        category_label: null,
    };
    vi.spyOn(requests, 'governanceRequest').mockResolvedValue(data);
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await screen.findByText('stanine');
    const row = screen
        .getByRole('rowheader', { name: 'General' })
        .closest('tr');
    expect(row?.textContent).toContain('5');
    expect(row?.textContent).toContain('Unavailable');
    expect(row?.textContent).not.toContain('PR');
    expect(screen.queryByRole('img')).toBeNull();
});

it('recovers a historical pending command without rebinding its key to the current revision', async () => {
    const key = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    const original = result().source!;
    const current = {
        ...original,
        revision_identity: '22222222-2222-4222-8222-222222222222',
        version: 4,
    };
    const pending = {
        ...result(),
        source: current,
        recorded_source: original,
        command: { idempotency_key: key, status: 'pending', historical: true },
        command_url_template: '/commands/__COMMAND__',
    };
    const completed = {
        ...result(13, 72.5),
        command: { idempotency_key: key, status: 'succeeded' },
        model: { ...result(13, 72.5).model, prediction_origin: 'test_adapter' },
    };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(pending)
        .mockRejectedValueOnce(new Error('Response interrupted'))
        .mockResolvedValueOnce(completed);
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await screen.findByRole('alert');
    await fireEvent.click(
        await screen.findByRole('button', { name: 'Retry same command' }),
    );
    await screen.findByText('72.5');
    expect(request.mock.calls.map(([url]) => url)).toEqual([
        '/proof/13',
        `/commands/${key}`,
        `/commands/${key}`,
    ]);
    expect(request.mock.calls.every(([, body]) => body === undefined)).toBe(
        true,
    );
    expect(screen.getByText(/Recorded CMI from revision 3/)).toBeTruthy();
    await fireEvent.click(screen.getByRole('tab', { name: 'GWA' }));
    expect(screen.getByRole('tabpanel', { name: 'GWA' }).textContent).toContain(
        '88.5',
    );
});
it('mounts all three views without a course and renders held domains without a source or invented values', async () => {
    const held: SupportFixture = {
        ...result(),
        source: null,
        availability: {
            status: 'held',
            reason: 'selected_course_source_unavailable',
        },
        execution: {
            allowed: false,
            reason: 'selected_course_source_unavailable',
        },
        comparisons: {
            aptitude: {
                axes: [],
                radar: { available: false },
                status: 'held',
                reason: 'Recorded aptitude evidence is unavailable.',
            } as SupportFixture['comparisons']['aptitude'],
            education: {
                pathway: 'new',
                status: 'held',
                category: null,
            },
            gwa: {
                value: null,
                status: 'held',
                category_label: null,
                reason: 'GWA comparison unavailable.',
            },
        },
    };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValue(held);
    render(CmiConsultationHarness, {
        configuration: { ...configuration, programs: [] },
        scopeKey: 'staff:1',
    });
    expect(screen.getAllByRole('tab')).toHaveLength(3);
    expect(request).not.toHaveBeenCalled();
    await fireEvent.click(screen.getByRole('tab', { name: 'Education fit' }));
    await fireEvent.click(screen.getByRole('tab', { name: 'GWA' }));
    expect(request).not.toHaveBeenCalled();
});

it('accepts the explicit held GET contract for a selected course and keeps all domains held', async () => {
    const held: SupportFixture = {
        ...result(),
        source: null,
        availability: {
            status: 'held',
            reason: 'selected_course_source_unavailable',
        },
        execution: {
            allowed: false,
            reason: 'selected_course_source_unavailable',
        },
        comparisons: {
            aptitude: {
                axes: [],
                radar: { available: false },
                status: 'held',
                reason: 'Aptitude comparison held.',
            } as SupportFixture['comparisons']['aptitude'],
            education: {
                pathway: 'transferee',
                status: 'unreviewed',
                category: null,
            },
            gwa: {
                value: null,
                status: 'held',
                category_label: null,
                reason: 'GWA comparison held.',
            },
        },
    };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValue(held);
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await waitFor(() =>
        expect(
            (
                screen.getByRole('button', {
                    name: 'Evaluate CMI',
                }) as HTMLButtonElement
            ).disabled,
        ).toBe(true),
    );
    expect(screen.queryByRole('img')).toBeNull();
    expect(screen.queryByText('0')).toBeNull();
    await fireEvent.click(screen.getByRole('tab', { name: 'Education fit' }));
    await fireEvent.click(screen.getByRole('tab', { name: 'GWA' }));
    expect(
        (
            screen.getByRole('button', {
                name: 'Evaluate CMI',
            }) as HTMLButtonElement
        ).disabled,
    ).toBe(true);
    expect(request).toHaveBeenCalledTimes(1);
});
it('shows precise current readiness while preserving independent comparisons and disabling a new evaluation', async () => {
    const data: SupportFixture = {
        ...result(),
        readiness: {
            ready: false,
            blockers: [
                {
                    code: 'education_identity_missing',
                    message:
                        'A listed education selection has no saved source snapshot.',
                },
            ],
        },
        execution: { allowed: false, reason: 'education_identity_missing' },
    };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValue(data);
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await screen.findByRole('region', {
        name: 'Independent aptitude comparisons',
    });
    expect(
        screen.getByText(
            'A listed education selection has no saved source snapshot.',
        ),
    ).toBeTruthy();
    expect(
        (
            screen.getByRole('button', {
                name: 'Evaluate CMI',
            }) as HTMLButtonElement
        ).disabled,
    ).toBe(true);
    expect(request).toHaveBeenCalledTimes(1);
    expect(request).not.toHaveBeenCalledWith(
        '/proof/13/evaluate',
        expect.anything(),
        expect.anything(),
    );
});
it('removes an authorized course-fit remedy when the selected course changes', async () => {
    const data: SupportFixture = {
        ...result(),
        comparisons: {
            ...result().comparisons,
            education: { pathway: 'new', status: 'unknown', category: null },
        },
        readiness: {
            ready: false,
            blockers: [
                {
                    code: 'education_relationship_missing',
                    message:
                        'This saved course has no exact education relationship.',
                    remedy_url:
                        '/setup/decision-support?program_id=13&cycle_id=4&tab=tools&tool=benchmarks',
                    remedy_label: 'Review course education fit',
                },
            ],
        },
        execution: { allowed: false, reason: 'education_relationship_missing' },
    };
    const next: SupportFixture = {
        ...result(14),
        readiness: {
            ready: false,
            blockers: [
                {
                    code: 'education_als_not_applicable',
                    message: 'ALS source is not applicable.',
                },
            ],
        },
        execution: { allowed: false, reason: 'education_als_not_applicable' },
    };
    vi.spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(data)
        .mockResolvedValueOnce(next);
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await screen.findByRole('link', { name: 'Review course education fit' });
    await selectCourse('14');
    await screen.findByText(next.readiness!.blockers[0].message);
    expect(
        screen.queryByRole('link', { name: 'Review course education fit' }),
    ).toBeNull();
});

it('refreshes a definitive readiness rejection without inventing a pending command', async () => {
    const ready: SupportFixture = {
        ...result(),
        comparisons: {
            ...result().comparisons,
            education: {
                pathway: 'new',
                status: 'available',
                category: 'good',
            },
        },
        readiness: { ready: true, blockers: [] },
        command_url_template: '/commands/__COMMAND__',
    };
    const blocked: SupportFixture = {
        ...ready,
        readiness: {
            ready: false,
            blockers: [
                {
                    code: 'education_identity_missing',
                    message:
                        'Confirm the saved education selection before evaluation.',
                },
            ],
        },
        execution: { allowed: false, reason: 'education_identity_missing' },
    };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(ready)
        .mockRejectedValueOnce(
            Object.assign(
                new Error('Current education selection is incomplete.'),
                { status: 422 },
            ),
        )
        .mockResolvedValueOnce(blocked);
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await screen.findByRole('region', {
        name: 'Independent aptitude comparisons',
    });
    await fireEvent.click(screen.getByRole('button', { name: 'Evaluate CMI' }));
    await screen.findByText(blocked.readiness!.blockers[0].message);
    expect(
        (
            screen.getByRole('button', {
                name: 'Evaluate CMI',
            }) as HTMLButtonElement
        ).disabled,
    ).toBe(true);
    expect(
        screen.queryByRole('button', { name: 'Retry same command' }),
    ).toBeNull();
    expect(
        request.mock.calls.some(([url]) =>
            String(url).startsWith('/commands/'),
        ),
    ).toBe(false);
});
it('explains an original synthetic-context-incomplete receipt without changing it', async () => {
    const key = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    const data = {
        ...result(),
        model: { ...result().model, reason: 'synthetic_context_incomplete' },
        command: { idempotency_key: key, status: 'unavailable' as const },
    };
    vi.spyOn(requests, 'governanceRequest').mockResolvedValue(data);
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await screen.findByText(
        /This saved command was captured when its synthetic profile or education context was incomplete/,
    );
});
it('retains course, selected view, and the exact pending command across outer-tab return', async () => {
    const key = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    vi.spyOn(crypto, 'randomUUID').mockReturnValue(key);
    const pending = {
        ...result(14),
        command: { idempotency_key: key, status: 'pending' as const },
        command_url_template: '/commands/__COMMAND__',
    };
    const completed = {
        ...result(14, 75),
        command: { idempotency_key: key, status: 'succeeded' as const },
        model: { ...result(14, 75).model, prediction_origin: 'test_adapter' },
    };
    let statusReads = 0;
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockImplementation((url) => {
            if (url.endsWith('/evaluate')) return Promise.resolve(pending);
            if (url === `/commands/${key}`) {
                statusReads += 1;
                return statusReads === 1
                    ? Promise.reject(new Error('Response interrupted'))
                    : Promise.resolve(completed);
            }

            return Promise.resolve(result(url === '/proof/14' ? 14 : 13));
        });
    render(CmiOuterTabsHarness, {
        configuration,
        scopeKey: 'staff:1',
        initialProgramId: '13',
    });

    await screen.findByRole('region', {
        name: 'Independent aptitude comparisons',
    });
    await selectCourse('14');
    await waitFor(() =>
        expect(courseButton('14').getAttribute('aria-pressed')).toBe('true'),
    );
    await fireEvent.click(screen.getByRole('button', { name: 'Evaluate CMI' }));
    await screen.findByRole('alert');
    await fireEvent.click(screen.getByRole('tab', { name: 'GWA' }));
    expect(screen.getByRole('tabpanel', { name: 'GWA' }).textContent).toContain(
        '88.5',
    );

    await fireEvent.click(screen.getByRole('tab', { name: 'Profile' }));
    await fireEvent.click(screen.getByRole('tab', { name: 'Analysis' }));
    expect(courseButton('14').getAttribute('aria-pressed')).toBe('true');
    expect(
        screen.getByRole('tab', { name: 'GWA' }).getAttribute('aria-selected'),
    ).toBe('true');
    expect(
        screen.getByRole('button', { name: 'Retry same command' }),
    ).toBeTruthy();

    await fireEvent.click(
        screen.getByRole('button', { name: 'Retry same command' }),
    );
    await screen.findByText('75');
    expect(
        request.mock.calls.filter(([url]) => url.endsWith('/evaluate')),
    ).toHaveLength(1);
    expect(
        request.mock.calls.filter(([url]) => url === `/commands/${key}`),
    ).toHaveLength(2);
    expect(
        request.mock.calls.find(([url]) => url.endsWith('/evaluate'))?.[1],
    ).toEqual({
        draft_revision_identity: result(14).source!.revision_identity,
        idempotency_key: key,
        context_digest: 'b'.repeat(64),
    });
    expect(
        screen.getByRole('tab', { name: 'GWA' }).getAttribute('aria-selected'),
    ).toBe('true');
});

it('recovers the exact historical pending command while the current course source is held', async () => {
    const key = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    const original = result().source!;
    const held = {
        ...result(),
        source: null,
        recorded_source: original,
        basis: null,
        availability: {
            status: 'held' as const,
            reason: 'selected_course_source_unavailable',
        },
        execution: {
            allowed: false,
            reason: 'selected_course_source_unavailable',
        },
        comparisons: {
            aptitude: {
                axes: [],
                radar: { available: false },
                status: 'held',
                reason: 'selected_course_source_unavailable',
            },
            education: {
                status: 'held',
                category: null,
            },
            gwa: {
                status: 'held',
                value: null,
                reason: 'selected_course_source_unavailable',
            },
        },
        command: {
            idempotency_key: key,
            status: 'pending' as const,
            historical: true,
        },
        command_url_template: '/commands/__COMMAND__',
    };
    const completed = {
        ...result(13, 72.5),
        command: { idempotency_key: key, status: 'succeeded' as const },
        model: { ...result(13, 72.5).model, prediction_origin: 'test_adapter' },
    };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(held)
        .mockRejectedValueOnce(
            new Error('Historical status response interrupted'),
        )
        .mockResolvedValueOnce(completed);
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await screen.findByRole('alert');
    const retry = screen.getByRole('button', {
        name: 'Retry same command',
    }) as HTMLButtonElement;
    await waitFor(() => expect(retry.disabled).toBe(false));
    await fireEvent.click(retry);
    await screen.findByText('72.5');
    expect(request.mock.calls.map(([url]) => url)).toEqual([
        '/proof/13',
        `/commands/${key}`,
        `/commands/${key}`,
    ]);
    expect(request.mock.calls.every(([, body]) => body === undefined)).toBe(
        true,
    );
    expect(
        screen.getByRole('tablist', {
            name: 'Independent course comparison views',
        }),
    ).toBeTruthy();
});

const recordedProfile = {
    aptitudes: [
        'LOGIC',
        'PROFILE_VERBAL',
        'PROFILE_QUANT',
        'SPATIAL',
        'MEMORY',
        'LANGUAGE',
    ].map((key, index) => ({
        key,
        label: key === 'LOGIC' ? 'Logic' : key,
        value: [0, 25, 50, 75, 100, 60][index],
        scale: 'percentile_rank',
    })),
    education: {
        pathway: 'new',
        label: 'Recorded SHS strand / track',
        value: 'STEM',
    },
    gwa: { value: 86, label: 'Normalized recorded GWA', scale: null },
};

function heldResult(): SupportFixture {
    return {
        ...result(),
        source: null,
        basis: null,
        availability: {
            status: 'held',
            reason: 'selected_course_source_unavailable',
        },
        execution: {
            allowed: false,
            reason: 'selected_course_source_unavailable',
        },
        comparisons: {
            aptitude: { axes: [], radar: { available: false }, status: 'held' },
            education: { pathway: 'new', status: 'held', category: null },
            gwa: { value: null, status: 'held', category_label: null },
        },
    };
}

it('keeps the recorded spider in the aside when course processing is held, without synthesizing a CMI', async () => {
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValue(heldResult());
    render(CmiConsultationHarness, {
        configuration,
        recordedProfile,
        scopeKey: 'staff:1',
    });
    const main = screen.getByRole('main', { name: 'Course selection and CMI' });
    const aside = screen.getByRole('complementary', {
        name: 'Applicant profile comparisons',
    });
    const radar = within(aside).getByRole('img', { name: /Neutral radar/ });
    const outline = radar.querySelector('polygon[stroke-width="2"]')!;
    const points = outline.getAttribute('points')!.split(' ');
    const dots = radar.querySelectorAll('circle');
    for (let index = 0; index < dots.length; index += 1) {
        expect(points[index]).toBe(
            `${dots[index].getAttribute('cx')},${dots[index].getAttribute('cy')}`,
        );
    }
    expect(request).not.toHaveBeenCalled();
    await selectCourse('13', within(main));
    await waitFor(() =>
        expect(
            (
                within(main).getByRole('button', {
                    name: 'Evaluate CMI',
                }) as HTMLButtonElement
            ).disabled,
        ).toBe(true),
    );
    expect(
        within(aside).getByRole('img', { name: /Neutral radar/ }),
    ).toBeTruthy();
    expect(
        within(aside).getByRole('rowheader', { name: 'General' }).closest('tr')
            ?.textContent,
    ).toContain('0');
    await fireEvent.click(
        within(aside).getByRole('tab', { name: 'Education fit' }),
    );
    expect(within(aside).getByText('STEM')).toBeTruthy();
    await fireEvent.click(within(aside).getByRole('tab', { name: 'GWA' }));
    expect(
        within(
            screen.getByRole('region', { name: 'GWA comparison result' }),
        ).getByText('86'),
    ).toBeTruthy();
    expect(
        within(main).queryByText(/Genuine TabPFN regression output/),
    ).toBeNull();
    expect(request.mock.calls.map(([, body]) => body)).toEqual([undefined]);
});

it('does not draw a PR polygon from legacy units and hides recorded facts after access is revoked', async () => {
    const legacy = {
        ...recordedProfile,
        aptitudes: recordedProfile.aptitudes.map((item) => ({
            ...item,
            scale: 'legacy',
            displayValue: String(item.value),
        })),
    };
    const freshRead = Promise.withResolvers<SupportFixture>();
    vi.spyOn(requests, 'governanceRequest')
        .mockRejectedValueOnce(
            new requests.GovernanceRequestError('Access revoked.', 403),
        )
        .mockReturnValueOnce(freshRead.promise);
    render(CmiConsultationHarness, {
        configuration,
        recordedProfile: legacy,
        scopeKey: 'staff:1',
    });
    expect(screen.queryByRole('img')).toBeNull();
    expect(
        screen.getByRole('table', { name: 'Recorded aptitude values' })
            .textContent,
    ).toContain('legacy');
    await fireEvent.click(screen.getByRole('tab', { name: 'Education fit' }));
    expect(screen.getByText('STEM')).toBeTruthy();
    await selectCourse('13');
    await screen.findByRole('alert');
    expect(screen.queryByText('STEM')).toBeNull();
    expect(screen.queryByRole('table', { name: 'Recorded aptitude values' })).toBeNull();
    expect((screen.getByRole('button', { name: 'Evaluate CMI' }) as HTMLButtonElement).disabled).toBe(true);
    await fireEvent.click(
        screen.getByRole('button', { name: 'Refresh comparisons' }),
    );
    expect(screen.queryByText('STEM')).toBeNull();
    freshRead.resolve(heldResult());
    await screen.findByText('STEM');
    expect(screen.queryByRole('img')).toBeNull();
});

it('drops the prior case recorded profile and ignores its outstanding course response on scope change', async () => {
    const pending = Promise.withResolvers<SupportFixture>();
    vi.spyOn(requests, 'governanceRequest').mockReturnValue(pending.promise);
    const view = render(CmiConsultationHarness, {
        configuration,
        recordedProfile,
        scopeKey: 'staff:1',
    });
    await selectCourse('13');
    await view.rerender({
        configuration: { ...configuration, context_key: 'new-case' },
        recordedProfile: null,
        scopeKey: 'staff:2',
    });
    pending.resolve(result());
    await waitFor(() =>
        expect(courseButton('13').getAttribute('aria-pressed')).toBe('false'),
    );
    expect(screen.queryByRole('img')).toBeNull();
    expect(
        screen.queryByRole('table', { name: 'Recorded aptitude values' }),
    ).toBeNull();
    expect(screen.queryByText('88.5')).toBeNull();
});

it('keeps recorded facts hidden after an identity mismatch through empty selection and an unconfirmed retry', async () => {
    const fresh = Promise.withResolvers<SupportFixture>();
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(result(14))
        .mockReturnValueOnce(fresh.promise);
    render(CmiConsultationHarness, {
        configuration,
        recordedProfile,
        scopeKey: 'staff:1',
    });
    expect(screen.getByRole('img', { name: /Neutral radar/ })).toBeTruthy();
    await selectCourse('13');
    await screen.findByRole('alert');
    expect(screen.queryByRole('img')).toBeNull();
    await selectCourse('');
    expect(screen.queryByRole('img')).toBeNull();
    await selectCourse('13');
    fresh.resolve(heldResult());
    await screen.findByRole('img', { name: /Neutral radar/ });
    expect(request.mock.calls.map(([, body]) => body)).toEqual([
        undefined,
        undefined,
    ]);
});

it('withholds comparisons and recorded facts when a recovered command belongs to another identity', async () => {
    const key = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    const pending = {
        ...result(),
        command: { idempotency_key: key, status: 'pending' as const },
        command_url_template: '/commands/__COMMAND__',
    };
    const wrong = {
        ...result(13, 90),
        command: {
            idempotency_key: 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
            status: 'succeeded' as const,
        },
    };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(pending)
        .mockResolvedValueOnce(wrong);
    render(CmiConsultationHarness, {
        configuration,
        recordedProfile,
        scopeKey: 'staff:1',
    });
    await selectCourse('13');
    await screen.findByRole('alert');
    expect(screen.queryByRole('img')).toBeNull();
    expect(
        screen.queryByRole('region', {
            name: 'Independent aptitude comparisons',
        }),
    ).toBeNull();
    expect(
        screen.queryByRole('button', { name: 'Retry same command' }),
    ).toBeNull();
    expect(screen.queryByText('90')).toBeNull();
    expect(request.mock.calls.map(([url]) => url)).toEqual([
        '/proof/13',
        `/commands/${key}`,
    ]);
});

it('withholds the polygon rather than choosing between conflicting records for the same canonical axis', () => {
    const conflict = {
        ...recordedProfile,
        aptitudes: [
            ...recordedProfile.aptitudes,
            {
                ...recordedProfile.aptitudes[0],
                value: 91,
                label: 'Conflicting recorded Logic',
            },
        ],
    };
    render(CmiConsultationHarness, {
        configuration,
        recordedProfile: conflict,
        scopeKey: 'staff:1',
    });
    expect(screen.queryByRole('img')).toBeNull();
    const row = screen
        .getByRole('rowheader', { name: 'General' })
        .closest('tr')!;
    expect(row.textContent).toContain('Conflicting records');
    expect(within(row).getByText('0 PR')).toBeTruthy();
    expect(within(row).getByText('91 PR')).toBeTruthy();
    expect(
        within(
            screen.getByRole('table', { name: 'Recorded aptitude values' }),
        ).getAllByRole('rowheader'),
    ).toHaveLength(6);
});

it('shows six named constructs once, not duplicate aliases or legacy code names', () => {
    const aliases = {
        ...recordedProfile,
        aptitudes: [
            ...recordedProfile.aptitudes,
            {
                ...recordedProfile.aptitudes[1],
                label: 'Additional verbal display alias',
            },
            {
                ...recordedProfile.aptitudes[2],
                label: 'Additional quantitative display alias',
            },
        ],
    };
    render(CmiConsultationHarness, {
        configuration,
        recordedProfile: aliases,
        scopeKey: 'staff:1',
    });
    const rows = within(
        screen.getByRole('table', { name: 'Recorded aptitude values' }),
    ).getAllByRole('rowheader');
    expect(rows.map((row) => row.textContent)).toEqual([
        'Verbal',
        'Numerical',
        'General',
        'Spatial',
        'Perceptual',
        'Manual',
    ]);
    expect(
        screen
            .getByRole('img', { name: /Neutral radar/ })
            .querySelectorAll('circle'),
    ).toHaveLength(6);
});

it('separates four saved benchmark regions from the six-point student outline', async () => {
    const keys = [
        'PROFILE_VERBAL',
        'PROFILE_QUANT',
        'LOGIC',
        'SPATIAL',
        'MEMORY',
        'LANGUAGE',
    ];
    const data = {
        ...result(),
        comparisons: {
            ...result().comparisons,
            aptitude: {
                axes: keys.map((key) => ({
                    key,
                    label: key,
                    value: 50,
                    scale: 'percentile_rank',
                    status: 'available',
                    category_label: 'Strong alignment',
                })),
                radar: {
                    available: true,
                    axes: keys,
                    applicant: [0, 0.52, 0.91, 0.6, 0.33, 1],
                    boundaries: [
                        {
                            category: 'not',
                            label: 'Low alignment',
                            values: [0.18, 0.22, 0.26, 0.2, 0.16, 0.24],
                        },
                        {
                            category: 'less',
                            label: 'Moderate alignment',
                            values: [0.4, 0.5, 0.6, 0.4, 0.35, 0.5],
                        },
                        {
                            category: 'good',
                            label: 'Strong alignment',
                            values: [0.7, 0.75, 0.8, 0.7, 0.65, 0.75],
                        },
                        {
                            category: 'highly',
                            label: 'Very strong alignment',
                            values: [1, 1, 1, 1, 1, 1],
                        },
                    ],
                },
            },
        },
    };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValue(data);
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    const radar = await screen.findByRole('img', {
        name: /Six recorded aptitudes against saved course-category bands/,
    });
    const regions = [...radar.querySelectorAll('path[fill-rule="evenodd"]')];
    expect(regions).toHaveLength(4);
    expect(
        regions.map(
            (region) => region.getAttribute('d')!.split('M').length - 1,
        ),
    ).toEqual([1, 2, 2, 2]);
    expect(
        [...radar.querySelectorAll('text')].map((item) => item.textContent),
    ).toEqual([
        'Verbal',
        'Numerical',
        'General',
        'Spatial',
        'Perceptual',
        'Manual',
    ]);
    expect(radar.querySelectorAll('circle')).toHaveLength(6);
    expect(radar.querySelector('circle')?.getAttribute('cy')).toBe('132');
    expect(request.mock.calls.map(([, body]) => body)).toEqual([undefined]);
});

it('shows saved education relationships and GWA intervals even when applicant facts cannot be classified', async () => {
    const data = {
        ...result(),
        comparisons: {
            ...result().comparisons,
            education: {
                pathway: 'new',
                status: 'unknown',
                category: null,
                reason: 'scenario_unknown_or_incomplete',
                relationships: [
                    {
                        pathway: 'new',
                        source_namespace: 'application-suggestions.json#shs',
                        source_key: 'STEM',
                        category: 'good',
                        category_label: 'Strong alignment',
                        status: 'unreviewed',
                        rationale:
                            'Fictional editable proposal, not academic validation.',
                    },
                ],
            },
            gwa: {
                value: null,
                status: 'unavailable',
                category_label: null,
                reason: 'missing_or_invalid_value',
                bands: [
                    {
                        category: 'not',
                        label: 'Low alignment',
                        from: 50,
                        to: 75,
                        includes_to: false,
                    },
                    {
                        category: 'less',
                        label: 'Moderate alignment',
                        from: 75,
                        to: 85,
                        includes_to: false,
                    },
                    {
                        category: 'good',
                        label: 'Strong alignment',
                        from: 85,
                        to: 95,
                        includes_to: false,
                    },
                    {
                        category: 'highly',
                        label: 'Very strong alignment',
                        from: 95,
                        to: 100,
                        includes_to: true,
                    },
                ],
            },
        },
    };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValue(data);
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await screen.findByRole('region', {
        name: 'Independent aptitude comparisons',
    });
    await fireEvent.click(screen.getByRole('tab', { name: 'Education fit' }));
    const education = screen.getByRole('region', {
        name: 'Saved course education relationships',
    });
    expect(education.textContent).toContain('STEM');
    expect(education.textContent).toContain('Strong alignment');
    expect(education.textContent).toContain('unreviewed');
    expect(
        screen.queryByRole('heading', { name: 'Strong alignment' }),
    ).toBeNull();
    await fireEvent.click(screen.getByRole('tab', { name: 'GWA' }));
    const bands = screen.getByRole('region', {
        name: 'Saved course GWA bands',
    });
    expect(within(bands).getByText('50 ≤ GWA < 75')).toBeTruthy();
    expect(within(bands).getByText('95 ≤ GWA ≤ 100')).toBeTruthy();
    expect(within(bands).getAllByRole('rowheader')).toHaveLength(4);
    expect(request.mock.calls.map(([, body]) => body)).toEqual([undefined]);
});

it('keeps contradictory records explicit in the selected-course row instead of calling them missing', async () => {
    const conflict = {
        ...recordedProfile,
        aptitudes: [
            ...recordedProfile.aptitudes,
            { ...recordedProfile.aptitudes[0], value: 91 },
        ],
    };
    const data = result();
    data.comparisons.aptitude.axes[0] = {
        ...data.comparisons.aptitude.axes[0],
        value: null,
        status: 'unavailable',
        category_label: null,
    };
    vi.spyOn(requests, 'governanceRequest').mockResolvedValue(data);
    render(CmiConsultationHarness, {
        configuration,
        recordedProfile: conflict,
        scopeKey: 'staff:1',
    });
    await selectCourse('13');
    const table = await screen.findByRole('table', {
        name: 'Aptitude course comparison values',
    });
    const row = within(table)
        .getByRole('rowheader', { name: 'General' })
        .closest('tr')!;
    expect(row.textContent).toContain('Conflicting records');
    expect(row.textContent).toContain('91');
    expect(row.textContent).toContain('0');
    expect(screen.queryByRole('img')).toBeNull();
});

it.each(['als', 'unknown'])(
    'shows the saved course education basis without inventing a %s classification',
    async (pathway) => {
        const data = {
            ...result(),
            comparisons: {
                ...result().comparisons,
                education: {
                    pathway,
                    status: pathway === 'als' ? 'not_applicable' : 'unknown',
                    category: null,
                    relationships: [
                        {
                            pathway: 'new',
                            source_namespace: 'source-qualified-shs',
                            source_key: 'STEM',
                            category: 'good',
                            category_label: 'Strong alignment',
                            status: 'unreviewed',
                        },
                    ],
                },
            },
        };
        vi.spyOn(requests, 'governanceRequest').mockResolvedValue(data);
        render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
        await selectCourse('13');
        await screen.findByRole('region', {
            name: 'Independent aptitude comparisons',
        });
        await fireEvent.click(
            screen.getByRole('tab', { name: 'Education fit' }),
        );
        expect(
            screen.getByRole('region', {
                name: 'Saved course education relationships',
            }).textContent,
        ).toContain('STEM');
        if (pathway === 'als')
            expect(
                screen.getByRole('heading', { name: 'Not applicable — ALS' }),
            ).toBeTruthy();
        expect(
            screen.queryByRole('heading', { name: 'Strong alignment' }),
        ).toBeNull();
    },
);

async function openComparisonDetails() {
    const disclosure = screen
        .getByText('Comparison details')
        .closest('details');
    if (!(disclosure instanceof HTMLDetailsElement))
        throw new Error('Comparison disclosure missing');
    if (!disclosure.open)
        await fireEvent.click(disclosure.querySelector('summary')!);
    return disclosure;
}

const sidebarGwaBands = [
    {
        category: 'not',
        label: 'Low alignment',
        from: 50,
        to: 78,
        includes_to: false,
    },
    {
        category: 'less',
        label: 'Moderate alignment',
        from: 78,
        to: 84,
        includes_to: false,
    },
    {
        category: 'good',
        label: 'Strong alignment',
        from: 84,
        to: 90,
        includes_to: false,
    },
    {
        category: 'highly',
        label: 'Very strong alignment',
        from: 90,
        to: 100,
        includes_to: true,
    },
];

it('leads with the alignment and keeps source context collapsed without fetching on disclosure', async () => {
    const data = {
        ...result(),
        proposal_basis: {
            sources: [
                {
                    title: 'Fixture curriculum source',
                    url: 'https://example.test/curriculum',
                },
            ],
            assumptions: [
                'Fictional editable assumption, not academic validation.',
            ],
        },
        comparisons: {
            ...result().comparisons,
            education: {
                pathway: 'new',
                status: 'available',
                category: 'highly',
                category_label: 'Very strong alignment',
            },
            gwa: {
                value: 86,
                scale: 'percentage_100',
                status: 'available',
                category: 'good',
                category_label: 'Strong alignment',
                bands: sidebarGwaBands,
            },
        },
    };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValue(data);
    render(CmiConsultationHarness, {
        configuration,
        recordedProfile,
        scopeKey: 'staff:1',
    });
    await selectCourse('13');
    await screen.findByRole('region', {
        name: 'Independent aptitude comparisons',
    });
    await fireEvent.click(screen.getByRole('tab', { name: 'Education fit' }));
    expect(
        screen.getByRole('heading', { name: 'Very strong alignment' }),
    ).toBeTruthy();
    const closed = screen.getByText('Comparison details').closest('details');
    expect(closed).toHaveProperty('open', false);
    const opened = await openComparisonDetails();
    expect(
        within(opened)
            .getByRole('link', { name: 'Fixture curriculum source' })
            .getAttribute('href'),
    ).toBe('https://example.test/curriculum');
    await fireEvent.click(screen.getByRole('tab', { name: 'GWA' }));
    expect(
        screen.getByRole('heading', { name: 'Strong alignment' }),
    ).toBeTruthy();
    expect(
        screen.getByText('Comparison details').closest('details'),
    ).toHaveProperty('open', false);
    const marker = screen.getByTitle('Recorded GWA: 86');
    expect(marker.getAttribute('style')).toContain('72%');
    expect(request.mock.calls.map(([, body]) => body)).toEqual([undefined]);
});

it('shows the saved GWA scale without drawing a student marker for missing or incompatible data', async () => {
    const missing = {
        ...result(),
        comparisons: {
            ...result().comparisons,
            gwa: {
                value: null,
                scale: null,
                status: 'unavailable',
                category_label: null,
                bands: sidebarGwaBands,
                reason: 'missing_or_invalid_value',
            },
        },
    };
    const request = vi
        .spyOn(requests, 'governanceRequest')
        .mockResolvedValueOnce(missing)
        .mockResolvedValueOnce({
            ...missing,
            comparisons: {
                ...missing.comparisons,
                gwa: {
                    ...missing.comparisons.gwa,
                    value: 4,
                    scale: 'five_point',
                    reason: 'missing_or_unknown_unit',
                },
            },
        });
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await screen.findByRole('region', {
        name: 'Independent aptitude comparisons',
    });
    await fireEvent.click(screen.getByRole('tab', { name: 'GWA' }));
    expect(
        screen.getByRole('heading', { name: 'GWA not recorded' }),
    ).toBeTruthy();
    expect(
        screen.getByRole('img', { name: /Saved course GWA bands/ }),
    ).toBeTruthy();
    expect(screen.queryByTitle(/Recorded GWA:/)).toBeNull();
    await fireEvent.click(
        screen.getByRole('button', { name: 'Refresh comparisons' }),
    );
    await screen.findByRole('heading', { name: 'Scale unavailable' });
    expect(screen.queryByTitle(/Recorded GWA:/)).toBeNull();
    expect(request.mock.calls.every(([, body]) => body === undefined)).toBe(
        true,
    );
});

it('does not present a missing benchmark while a newly selected comparison is still loading', async () => {
    const pending = Promise.withResolvers<SupportFixture>();
    vi.spyOn(requests, 'governanceRequest').mockReturnValue(pending.promise);
    render(CmiConsultationHarness, {
        configuration,
        recordedProfile,
        scopeKey: 'staff:1',
    });
    await selectCourse('13');
    await fireEvent.click(screen.getByRole('tab', { name: 'Education fit' }));
    expect(
        within(
            screen.getByRole('region', { name: 'Education comparison result' }),
        ).queryByRole('heading'),
    ).toBeNull();
    await fireEvent.click(screen.getByRole('tab', { name: 'GWA' }));
    expect(
        within(
            screen.getByRole('region', { name: 'GWA comparison result' }),
        ).queryByRole('heading'),
    ).toBeNull();
    pending.resolve(result());
    await screen.findByRole('heading', { name: 'Strong alignment' });
});

it('keeps the saved scale but withholds the student marker at an ambiguous inclusive boundary', async () => {
    const ambiguous = {
        ...result(),
        comparisons: {
            ...result().comparisons,
            gwa: {
                value: 78,
                scale: 'percentage_100',
                status: 'ambiguous',
                category_label: null,
                reason: 'overlapping_bands',
                bands: sidebarGwaBands.map((band) => ({
                    ...band,
                    includes_to: true,
                })),
            },
        },
    };
    vi.spyOn(requests, 'governanceRequest').mockResolvedValue(ambiguous);
    render(CmiConsultationHarness, { configuration, scopeKey: 'staff:1' });
    await selectCourse('13');
    await screen.findByRole('region', {
        name: 'Independent aptitude comparisons',
    });
    await fireEvent.click(screen.getByRole('tab', { name: 'GWA' }));
    expect(
        screen.getByRole('heading', { name: 'Boundary overlap' }),
    ).toBeTruthy();
    expect(
        screen.getByRole('img', { name: /Saved course GWA bands/ }),
    ).toBeTruthy();
    expect(screen.queryByTitle(/Recorded GWA:/)).toBeNull();
});
it('starts one applicant-level CMI load with a stable identity and displays coordinator dispatch progress', async () => {
    const preparationUrl = '/consultation/applicants/41/cmi/preparation';
    const requestId = 'dddddddd-dddd-4ddd-8ddd-dddddddddddd';
    vi.spyOn(crypto, 'randomUUID').mockReturnValue(requestId);
    const status = {
        version: 'cmi-course-status-v1',
        program: {
            id: 13,
            code: 'BSIT',
            name: 'Information Technology',
            eligibility: { status: 'eligible', blockers: [] },
            result_state: 'unevaluated',
            current_result: null,
            comparison_url: '/status-course/13',
            evaluation_url: '/status-course/13/evaluate',
        },
    };
    const request = vi.spyOn(requests, 'governanceRequest').mockImplementation(
        async (url, payload) => {
            if (url === '/status-read/13') return status;
            if (url === preparationUrl && payload === undefined)
                return { request: null };
            if (url === preparationUrl && payload?.idempotency_key === requestId)
                return {
                    request_id: 'load-one',
                    state: 'queued',
                    reason: null,
                    queued_pair_count: 1,
                    held_pair_count: 0,
                };
            throw new Error(`Unexpected CMI request ${url}`);
        },
    );
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            preparation_url: preparationUrl,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    await screen.findByRole('button', { name: 'Load CMI scores' });
    await fireEvent.click(screen.getByRole('button', { name: 'Load CMI scores' }));
    await screen.findByText(/CMI loading · Queued/);
    const startCall = request.mock.calls.find(
        ([url, payload]) => url === preparationUrl && payload !== undefined,
    );
    expect(startCall?.[1]).toEqual({ idempotency_key: requestId });
    expect(
        request.mock.calls.filter(([url, payload]) => url === preparationUrl && payload !== undefined),
    ).toHaveLength(1);
});

it('offers Resume only when the server authorizes the original actor', async () => {
    const preparationUrl = '/consultation/applicants/41/cmi/preparation';
    const request = vi.spyOn(requests, 'governanceRequest').mockImplementation(
        async (url, payload) => {
            if (url === '/status-read/13')
                return {
                    version: 'cmi-course-status-v1',
                    program: {
                        id: 13,
                        code: 'BSIT',
                        name: 'Information Technology',
                        eligibility: { status: 'eligible', blockers: [] },
                        result_state: 'unevaluated',
                        current_result: null,
                        comparison_url: '/status-course/13',
                        evaluation_url: '/status-course/13/evaluate',
                    },
                };
            if (url === preparationUrl && payload === undefined)
                return {
                    request: {
                        request_id: 'failed-load',
                        state: 'failed',
                        reason: 'worker_unavailable',
                        queued_pair_count: 1,
                        held_pair_count: 0,
                        can_resume: true,
                    },
                };
            if (
                url === `${preparationUrl}/failed-load/resume` &&
                payload !== undefined
            )
                return {
                    request_id: 'failed-load',
                    state: 'processing',
                    reason: null,
                    queued_pair_count: 1,
                    held_pair_count: 0,
                };
            throw new Error(`Unexpected CMI request ${url}`);
        },
    );
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            preparation_url: preparationUrl,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    await screen.findByRole('button', { name: 'Resume CMI loading' });
    expect(
        request.mock.calls.some(
            ([url, payload]) => String(url).endsWith('/resume') && payload !== undefined,
        ),
    ).toBe(false);
    await fireEvent.click(screen.getByRole('button', { name: 'Resume CMI loading' }));
    await screen.findByText(/CMI loading · Processing/);
    expect(
        request.mock.calls.filter(
            ([url, payload]) => String(url).endsWith('/resume') && payload !== undefined,
        ),
    ).toHaveLength(1);
});

it('allows a new explicit Load after dispatch completion only for freshly observed eligible missing work', async () => {
    const preparationUrl = '/consultation/applicants/41/cmi/preparation';
    const request = vi.spyOn(requests, 'governanceRequest').mockImplementation(
        async (url, payload) => {
            if (url === '/status-read/13')
                return {
                    version: 'cmi-course-status-v1',
                    program: {
                        id: 13,
                        code: 'BSIT',
                        name: 'Information Technology',
                        eligibility: { status: 'eligible', blockers: [] },
                        execution: { allowed: true, reason: null },
                        result_state: 'unevaluated',
                        current_result: null,
                        comparison_url: '/status-course/13',
                        evaluation_url: '/status-course/13/evaluate',
                    },
                };
            if (url === preparationUrl && payload === undefined)
                return {
                    request: {
                        request_id: 'finished-load',
                        state: 'completed',
                        reason: null,
                        queued_pair_count: 1,
                        held_pair_count: 0,
                        can_resume: false,
                    },
                };
            if (url === preparationUrl && payload?.idempotency_key)
                return {
                    request_id: 'next-load',
                    state: 'queued',
                    reason: null,
                    queued_pair_count: 1,
                    held_pair_count: 0,
                };
            throw new Error(`Unexpected CMI request ${url}`);
        },
    );
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            preparation_url: preparationUrl,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    await screen.findByRole('button', { name: 'Load missing CMI scores' });
    await fireEvent.click(
        screen.getByRole('button', { name: 'Load missing CMI scores' }),
    );
    await screen.findByText(/CMI loading · Queued/);
    expect(
        request.mock.calls.filter(([url, payload]) => url === preparationUrl && payload !== undefined),
    ).toHaveLength(1);
});
it('does not treat coordinator dispatch completion as completed course scores', async () => {
    const preparationUrl = '/consultation/applicants/41/cmi/preparation';
    const success = vi
        .spyOn(toast, 'success')
        .mockImplementation(() => 'toast-test-id');
    vi.spyOn(requests, 'governanceRequest').mockImplementation(
        async (url, payload) => {
            if (url === '/status-read/13')
                return {
                    version: 'cmi-course-status-v1',
                    program: {
                        id: 13,
                        code: 'BSIT',
                        name: 'Information Technology',
                        eligibility: { status: 'eligible', blockers: [] },
                        result_state: 'unevaluated',
                        current_result: null,
                        comparison_url: '/status-course/13',
                        evaluation_url: '/status-course/13/evaluate',
                    },
                };
            if (url === preparationUrl && payload === undefined)
                return { request: null };
            if (url === preparationUrl && payload?.idempotency_key)
                return {
                    request_id: 'dispatch-only',
                    state: 'completed',
                    reason: null,
                    queued_pair_count: 0,
                    held_pair_count: 1,
                };
            throw new Error(`Unexpected CMI request ${url}`);
        },
    );
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            preparation_url: preparationUrl,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    await screen.findByRole('button', { name: 'Load CMI scores' });
    await fireEvent.click(screen.getByRole('button', { name: 'Load CMI scores' }));
    await screen.findByText(/Coordinator dispatch has finished/);
    expect(screen.getByText(/0 queued pairs · 1 held pair/)).toBeTruthy();
    expect(success).not.toHaveBeenCalled();
});
it('reconciles an uncertain Load by GET and retries only after an explicit click with the same key', async () => {
    const preparationUrl = '/consultation/applicants/41/cmi/preparation';
    const key = 'eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee';
    vi.spyOn(crypto, 'randomUUID').mockReturnValue(key);
    const request = vi.spyOn(requests, 'governanceRequest').mockImplementation(
        async (url, payload) => {
            if (url === '/status-read/13')
                return {
                    version: 'cmi-course-status-v1',
                    program: {
                        id: 13,
                        code: 'BSIT',
                        name: 'Information Technology',
                        eligibility: { status: 'eligible', blockers: [] },
                        result_state: 'unevaluated',
                        current_result: null,
                        comparison_url: '/status-course/13',
                        evaluation_url: '/status-course/13/evaluate',
                    },
                };
            if (url === preparationUrl && payload === undefined)
                return { request: null };
            if (url === preparationUrl && payload?.idempotency_key === key) {
                const matchingCalls = request.mock.calls.filter(
                    ([calledUrl, body]) =>
                        calledUrl === preparationUrl && body !== undefined,
                ).length;
                if (matchingCalls === 1)
                    throw new requests.GovernanceRequestError(
                        'The response was not received.',
                        500,
                    );
                return {
                    request_id: 'retried-load',
                    state: 'queued',
                    reason: null,
                    queued_pair_count: 1,
                    held_pair_count: 0,
                };
            }
            throw new Error(`Unexpected CMI request ${url}`);
        },
    );
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            preparation_url: preparationUrl,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    await screen.findByRole('button', { name: 'Load CMI scores' });
    await fireEvent.click(screen.getByRole('button', { name: 'Load CMI scores' }));
    await screen.findByRole('button', { name: 'Retry Load request' });
    expect(
        request.mock.calls.filter(
            ([url, payload]) => url === preparationUrl && payload !== undefined,
        ),
    ).toHaveLength(1);
    await fireEvent.click(screen.getByRole('button', { name: 'Retry Load request' }));
    await screen.findByText(/CMI loading · Queued/);
    const postCalls = request.mock.calls.filter(
        ([url, payload]) => url === preparationUrl && payload !== undefined,
    );
    expect(postCalls).toHaveLength(2);
    expect(postCalls.map(([, payload]) => payload)).toEqual([
        { idempotency_key: key },
        { idempotency_key: key },
    ]);
});
it('uses generic safe copy for an unknown coordinator reason and hides unauthorized Resume', async () => {
    const preparationUrl = '/consultation/applicants/41/cmi/preparation';
    const reason = 'internal_failure_payload';
    vi.spyOn(requests, 'governanceRequest').mockImplementation(async (url, payload) => {
        if (url === '/status-read/13')
            return {
                version: 'cmi-course-status-v1',
                program: {
                    id: 13,
                    code: 'BSIT',
                    name: 'Information Technology',
                    eligibility: { status: 'eligible', blockers: [] },
                    result_state: 'unevaluated',
                    current_result: null,
                    comparison_url: '/status-course/13',
                    evaluation_url: '/status-course/13/evaluate',
                },
            };
        if (url === preparationUrl && payload === undefined)
            return {
                request: {
                    request_id: 'failed-load',
                    state: 'failed',
                    reason,
                    queued_pair_count: 0,
                    held_pair_count: 1,
                    can_resume: false,
                },
            };
        throw new Error(`Unexpected CMI request ${url}`);
    });
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            preparation_url: preparationUrl,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    await screen.findByText(/The request stopped for a reason that is not available here/);
    expect(screen.queryByRole('button', { name: 'Resume CMI loading' })).toBeNull();
    expect(screen.queryByText(reason)).toBeNull();
});
it('does not offer another Load when refreshed eligible course scores are current', async () => {
    const preparationUrl = '/consultation/applicants/41/cmi/preparation';
    vi.spyOn(requests, 'governanceRequest').mockImplementation(
        async (url, payload) => {
            if (url === '/status-read/13')
                return {
                    version: 'cmi-course-status-v1',
                    program: {
                        id: 13,
                        code: 'BSIT',
                        name: 'Information Technology',
                        eligibility: { status: 'eligible', blockers: [] },
                        execution: { allowed: true, reason: null },
                        result_state: 'current',
                        current_result: {
                            index: 82,
                            prediction_origin: 'genuine_tabpfn',
                            cohort_identity: 'cohort-one',
                        },
                        comparison_url: '/status-course/13',
                        evaluation_url: '/status-course/13/evaluate',
                    },
                };
            if (url === preparationUrl && payload === undefined)
                return {
                    request: {
                        request_id: 'finished-load',
                        state: 'completed',
                        reason: null,
                        queued_pair_count: 1,
                        held_pair_count: 0,
                        can_resume: false,
                    },
                };
            throw new Error(`Unexpected CMI request ${url}`);
        },
    );
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            preparation_url: preparationUrl,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    await screen.findByLabelText('Current CMI 82 percent');
    await screen.findByText(/Coordinator dispatch has finished/);
    expect(
        screen.queryByRole('button', { name: 'Load missing CMI scores' }),
    ).toBeNull();
});
it('shows only generic running scope-changed status and cannot start a second Load', async () => {
    const preparationUrl = '/consultation/applicants/41/cmi/preparation';
    vi.spyOn(requests, 'governanceRequest').mockImplementation(async (url, payload) => {
        if (url === '/status-read/13')
            return {
                version: 'cmi-course-status-v1',
                program: {
                    id: 13,
                    code: 'BSIT',
                    name: 'Information Technology',
                    eligibility: { status: 'eligible', blockers: [] },
                    execution: { allowed: true, reason: null },
                    result_state: 'unevaluated',
                    current_result: null,
                    comparison_url: '/status-course/13',
                    evaluation_url: '/status-course/13/evaluate',
                },
            };
        if (url === preparationUrl && payload === undefined)
            return {
                request: {
                    state: 'queued',
                    scope_changed: true,
                },
            };
        throw new Error(`Unexpected CMI request ${url}`);
    });
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            preparation_url: preparationUrl,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    await screen.findByText(/CMI loading · Scope changed · Queued/);
    expect(screen.getByText(/Request details are hidden/)).toBeTruthy();
    expect(screen.queryByText(/queued pair/)).toBeNull();
    expect(screen.queryByRole('button', { name: /Load.*CMI scores/ })).toBeNull();
    expect(screen.queryByRole('button', { name: 'Resume CMI loading' })).toBeNull();
});

it('allows a new explicit current-scope Load after a terminal redacted request', async () => {
    const preparationUrl = '/consultation/applicants/41/cmi/preparation';
    const request = vi.spyOn(requests, 'governanceRequest').mockImplementation(async (url, payload) => {
        if (url === '/status-read/13')
            return {
                version: 'cmi-course-status-v1',
                program: {
                    id: 13,
                    code: 'BSIT',
                    name: 'Information Technology',
                    eligibility: { status: 'eligible', blockers: [] },
                    execution: { allowed: true, reason: null },
                    result_state: 'unevaluated',
                    current_result: null,
                    comparison_url: '/status-course/13',
                    evaluation_url: '/status-course/13/evaluate',
                },
            };
        if (url === preparationUrl && payload === undefined)
            return {
                request: {
                    state: 'completed',
                    scope_changed: true,
                },
            };
        if (url === preparationUrl && payload?.idempotency_key)
            return {
                request_id: 'new-current-scope-load',
                state: 'queued',
                reason: null,
                queued_pair_count: 1,
                held_pair_count: 0,
                scope_changed: false,
            };
        throw new Error(`Unexpected CMI request ${url}`);
    });
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            preparation_url: preparationUrl,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    await screen.findByRole('button', { name: 'Load current-scope CMI scores' });
    await fireEvent.click(screen.getByRole('button', { name: 'Load current-scope CMI scores' }));
    await screen.findByText(/CMI loading · Queued/);
    expect(request.mock.calls.filter(([url, payload]) => url === preparationUrl && payload?.idempotency_key)).toHaveLength(1);
});

it('does not let a new current-scope Load bypass an uncertain course outcome', async () => {
    const preparationUrl = '/consultation/applicants/41/cmi/preparation';
    vi.spyOn(requests, 'governanceRequest').mockImplementation(async (url, payload) => {
        if (url === '/status-read/13')
            return {
                version: 'cmi-course-status-v1',
                program: {
                    id: 13,
                    code: 'BSIT',
                    name: 'Information Technology',
                    eligibility: { status: 'eligible', blockers: [] },
                    execution: { allowed: true, reason: null },
                    result_state: 'uncertain',
                    latest_attempt: { state: 'uncertain' },
                    current_result: null,
                    comparison_url: '/status-course/13',
                    evaluation_url: '/status-course/13/evaluate',
                },
            };
        if (url === preparationUrl && payload === undefined)
            return {
                request: {
                    state: 'completed',
                    scope_changed: true,
                },
            };
        throw new Error(`Unexpected CMI request ${url}`);
    });
    render(CmiConsultationHarness, {
        configuration: {
            ...configuration,
            attempt_id: 41,
            preparation_url: preparationUrl,
            programs: [{
                ...configuration.programs[0],
                status_url: '/status-read/13',
            }],
        },
        scopeKey: 'staff:1',
    });
    await screen.findByText(/CMI loading · Scope changed · Dispatch finished/);
    expect(screen.queryByRole('button', { name: 'Load current-scope CMI scores' })).toBeNull();
});
