// @vitest-environment jsdom
import {
    cleanup,
    fireEvent,
    render,
    waitFor,
    within,
} from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';
const mockRouterPost = vi.fn();
const mockRouterOn = vi.fn(() => () => {});
const mockPage = {
    props: { flash: {}, errors: {} },
    url: '/consultation/applicants/synthetic-attempt',
};
vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal();
    const actualRouter = actual.router ?? {};
    return {
        ...actual,
        usePage: () => mockPage,
        router: {
            ...actualRouter,
            on: (event, callback) => mockRouterOn(event, callback),
            post: (...args) => mockRouterPost(...args),
        },
    };
});
import ApplicantAdmissionSupport from '../../resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte';
afterEach(async () => {
    cleanup();
    await waitFor(() =>
        expect(document.body.style.overflow).not.toBe('hidden'),
    );
    mockRouterOn.mockClear();
    vi.restoreAllMocks();
});
const unavailableCmi = {
    programs: [
        {
            id: 13,
            code: 'BSIT',
            name: 'Information Technology',
            state: 'unavailable',
            result_state: 'unavailable',
            eligibility: { status: 'unavailable', blockers: [] },
        },
    ],
};
it('keeps authorized Guidance decision actions enabled when CMI is unavailable and the individual result is ready', async () => {
    const view = render(ApplicantAdmissionSupport, {
        page_state: 'ready',
        role: 'guidance',
        attempt: {
            id: 'synthetic-attempt',
            name: 'Test Applicant',
            reference_code: 'SYN-CMI-01',
        },
        support: { readiness: { result_ready: true }, preferences: [] },
        cmi: unavailableCmi,
        available_programs: [{ code: 'BSIT', name: 'Information Technology' }],
    });
    await fireEvent.click(
        view.getByRole('tab', { name: /Recommendations & Analysis/ }),
    );
    const cmiPanel = view.getByRole('region', {
        name: 'Course and advisory CMI',
    });
    expect(within(cmiPanel).getAllByText('Unavailable').length).toBeGreaterThan(
        0,
    );
    const recordDecision = view.getByRole('button', {
        name: 'Record Decision',
    });
    const mobileRecord = view.getByRole('button', {
        name: 'Record Academic Advising',
    });
    expect(recordDecision.hasAttribute('disabled')).toBe(false);
    expect(mobileRecord.hasAttribute('disabled')).toBe(false);
    await fireEvent.click(recordDecision);
    expect(
        await view.findByRole('heading', { name: 'Record Advising Decision' }),
    ).toBeTruthy();
    await fireEvent.click(view.getByRole('button', { name: 'Cancel' }));
});
it('does not expose Guidance decision actions to a Program Head who can view CMI', () => {
    const view = render(ApplicantAdmissionSupport, {
        page_state: 'ready',
        role: 'program_head',
        attempt: {
            id: 'synthetic-attempt',
            name: 'Test Applicant',
            reference_code: 'SYN-CMI-01',
        },
        ph_record: { tier: 'B' },
        ph_program: { code: 'BSIT', name: 'Information Technology' },
        cmi: unavailableCmi,
    });
    expect(view.queryByRole('button', { name: 'Record Decision' })).toBeNull();
    expect(
        view.queryByRole('button', { name: 'Record Academic Advising' }),
    ).toBeNull();
});
