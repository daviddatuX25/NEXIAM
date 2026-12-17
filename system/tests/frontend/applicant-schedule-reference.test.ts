// @vitest-environment jsdom

import { cleanup, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { router } from '@inertiajs/svelte';

vi.mock('@inertiajs/svelte', () => ({
    Link: (
        _anchor: unknown,
        { children }: { children?: (anchor: unknown) => void },
    ) => children?.(_anchor),
    router: { post: vi.fn(), reload: vi.fn() },
    usePage: () => ({ props: { errors: {} } }),
}));
vi.mock('@/Pages/Applicant/ApplicantLayout.svelte', () => ({
    default: (
        _anchor: unknown,
        { children }: { children?: (anchor: unknown) => void },
    ) => children?.(_anchor),
}));
vi.mock('@/Components/kit/Walkthrough/TourTriggerGlyph.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/kit/Xiam/XiamNpcDialog.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/applicant/ReservationSlotList.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/applicant/ReservationConfirmSheet.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/applicant/ApplicantScheduleCalendar.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/Wayfinding/VenueCompassHud.svelte', () => ({
    default: () => null,
}));

import Schedule from '../../resources/js/Pages/Applicant/Schedule.svelte';

function publishScheduleRefresh(sessionStatus = 'published') {
    vi.mocked(router.reload).mockImplementation((options) => {
        options?.onSuccess?.({
            props: {
                page_state: 'assigned_published',
                assignment: { session: { status: sessionStatus, published: true } },
                icat_form: { attempt_id: 1, permit_template_id: 9 },
            },
        } as never);
    });
}

function failScheduleRefresh() {
    vi.mocked(router.reload).mockImplementation((options) => {
        options?.onError?.({} as never);
    });
}

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    vi.mocked(router.reload).mockReset();
});

describe('applicant Schedule reference', () => {
    it('labels the own application number as Application No, not Applicant No or NOA number', () => {
        render(Schedule, {
            props: {
                page_state: 'denied',
                attempt: { reference_code: 'APP-2026-000003' },
            },
        });

        expect(screen.getByText('Application No. ICAT-TC2026-0003')).toBeTruthy();
        expect(screen.queryByText(/NOA No\./i)).toBeNull();
    });

    it('shows only the standalone permit download when the published permit is available', () => {
        publishScheduleRefresh();
        render(Schedule, {
            props: {
                page_state: 'assigned_published',
                attempt: { id: 1, reference_code: 'APP-2026-000003' },
                assignment: {
                    session: {
                        code: 'EXAM-SCHEDULE',
                        status: 'published',
                        published: true,
                        date: '2026-10-20',
                        start_time: '09:00',
                        end_time: '10:00',
                        room: 'Room 1',
                    },
                },
                icat_form: {
                    attempt_id: 1,
                    combined_template_id: null,
                    permit_template_id: 9,
                },
            },
        });

        expect(screen.getByRole('button', { name: 'Download Form 1b permit cut' })).toBeTruthy();
        expect(screen.queryByRole('button', { name: /Download ICAT Form 1a \/ 1b/ })).toBeNull();
    });

    it('withholds the permit download while offline and asks the applicant to reconnect', () => {
        vi.stubGlobal('navigator', { onLine: false });
        render(Schedule, {
            props: {
                page_state: 'assigned_published',
                attempt: { id: 1 },
                assignment: { session: { status: 'published', published: true } },
                icat_form: { attempt_id: 1, combined_template_id: null, permit_template_id: 9 },
            },
        });

        const warning = screen.getByText(/Could not confirm the latest schedule/);
        expect(warning.textContent).toContain('Reconnect or refresh before copying');
        expect(screen.queryByRole('button', { name: 'Download Form 1b permit cut' })).toBeNull();
        expect(router.reload).not.toHaveBeenCalled();
    });

    it('withholds the permit download after a failed schedule refresh', async () => {
        failScheduleRefresh();
        render(Schedule, {
            props: {
                page_state: 'assigned_published',
                attempt: { id: 1 },
                assignment: { session: { status: 'published', published: true } },
                icat_form: { attempt_id: 1, combined_template_id: null, permit_template_id: 9 },
            },
        });

        const warning = await screen.findByText(/Could not confirm the latest schedule/);
        expect(warning.textContent).toContain('Reconnect or refresh before copying');
        expect(screen.queryByRole('button', { name: 'Download Form 1b permit cut' })).toBeNull();
    });

    it('warns not to copy actual conduct times after a fresh in-progress schedule snapshot', async () => {
        publishScheduleRefresh('in_progress');
        render(Schedule, {
            props: {
                page_state: 'assigned_published',
                attempt: { id: 1 },
                assignment: {
                    session: {
                        status: 'in_progress',
                        published: true,
                        started_at: '2026-10-20T09:15:00+08:00',
                    },
                },
                icat_form: { attempt_id: 1, combined_template_id: null, permit_template_id: 9 },
            },
        });

        const warning = await screen.findByText(/Do not copy actual session conduct times/);
        expect(warning.textContent).toContain('onto your paper form');
        expect(screen.getByRole('button', { name: 'Download Form 1b permit cut' })).toBeTruthy();
    });

    it('shows actual early-start facts separately from the original scheduled date', () => {
        render(Schedule, {
            props: {
                page_state: 'assigned_published',
                attempt: { id: 1, reference_code: 'APP-2026-000003' },
                assignment: {
                    id: 2,
                    source: 'staff_assigned',
                    session: {
                        code: 'EXCEPTION-DEMO',
                        status: 'in_progress',
                        published: true,
                        date: '2026-10-20',
                        start_time: '16:00',
                        end_date: '2026-10-20',
                        end_time: '17:00',
                        scheduled_at: '2026-10-20T16:00:00+08:00',
                        effective_end_at: '2026-10-19T08:00:00+08:00',
                        started_at: '2026-10-19T07:30:00+08:00',
                        closed_at: null,
                        room: 'Room 1',
                    },
                },
            },
        });

        expect(screen.getByText('In progress')).toBeTruthy();
        expect(screen.getByTestId('page-state').textContent).toContain('published');
        expect(screen.queryByText('Tentative')).toBeNull();
        expect(screen.getByText('Started at')).toBeTruthy();
        expect(screen.getByText('Expected end')).toBeTruthy();
        expect(screen.getByText('Original scheduled start')).toBeTruthy();
        expect(screen.getByText(/October 20, 2026 · 4:00 PM/)).toBeTruthy();
        expect(screen.queryByText(/October 20, 2026 · 4:00 PM to/)).toBeNull();
    });
    it('keeps an unstarted tentative appointment in campus wall-clock time across dates', () => {
        render(Schedule, {
            props: {
                page_state: 'assigned_tentative',
                attempt: { id: 1 },
                assignment: {
                    id: 2,
                    session: {
                        code: 'CROSS-MIDNIGHT',
                        status: 'draft',
                        published: false,
                        date: '2026-10-20',
                        start_time: '23:00',
                        end_date: '2026-10-21',
                        end_time: '01:00',
                        scheduled_at: '2026-10-20T23:00:00+08:00',
                        effective_end_at: '2026-10-21T01:00:00+08:00',
                    },
                },
            },
        });

        expect(screen.getByText('Tentative')).toBeTruthy();
        expect(screen.getByText('Seat reserved · schedule not yet published')).toBeTruthy();
        expect(screen.getByTestId('page-state').textContent).toContain('tentative');
        expect(screen.getByTestId('page-state').textContent).not.toMatch(/published/i);
        expect(
            screen.getByText('October 20, 2026 – October 21, 2026'),
        ).toBeTruthy();
        expect(screen.getByText('11:00 PM – 1:00 AM')).toBeTruthy();
    });

    it('withholds draft session date, time, and room details when unpublished schedule fields are omitted', () => {
        render(Schedule, {
            props: {
                page_state: 'assigned_tentative',
                attempt: { id: 1, reference_code: 'APP-2026-000888', status: 'pending' },
                assignment: {
                    id: 3,
                    session: {
                        code: 'DRAFT-HOLD',
                        status: 'draft',
                        published: false,
                        date: null,
                        start_time: null,
                        end_date: null,
                        end_time: null,
                        scheduled_at: null,
                        scheduled_end_at: null,
                        room: null,
                        venue: null,
                    },
                },
            },
        });

        expect(screen.getByText('Tentative')).toBeTruthy();
        expect(screen.getByText(/once Guidance publishes the official exam schedule/i)).toBeTruthy();
        expect(screen.queryByText('Room TBD')).toBeNull();
    });

    it('shows independent review pending badge alongside condensed Form 1b hint when schedule is published', () => {
        publishScheduleRefresh('published');
        render(Schedule, {
            props: {
                page_state: 'assigned_published',
                attempt: { id: 1, reference_code: 'APP-2026-000777', status: 'pending' },
                assignment: {
                    id: 3,
                    source: 'applicant_reserved',
                    session: {
                        code: 'EX-2026-PUB',
                        status: 'published',
                        published: true,
                        published_interval_available: true,
                        date: '2026-10-22',
                        start_time: '08:00',
                        end_date: '2026-10-22',
                        end_time: '11:00',
                        room: 'RM-101 — Main Hall',
                    },
                },
                icat_form: { attempt_id: 1, permit_template_id: 9 },
            },
        });

        expect(screen.getByText('Review pending')).toBeTruthy();
        expect(screen.getByText('Schedule published · official permit available')).toBeTruthy();
        expect(
            screen.getByText('Already printed Form 1b? Copy the date, time, and room shown here. No need to reprint.'),
        ).toBeTruthy();
    });

    it('shows Guidance confirmation instead of invented legacy scheduled times while retaining conduct facts', () => {
        render(Schedule, {
            props: {
                page_state: 'assigned_published',
                attempt: { id: 1 },
                assignment: {
                    session: {
                        code: 'LEGACY-INTERVAL', status: 'in_progress', published: true,
                        scheduled_at: null, start_time: null, end_time: null,
                        started_at: '2026-10-19T07:00:00+08:00',
                        effective_end_at: '2026-10-19T10:00:00+08:00',
                        published_interval_available: false,
                        published_interval_guidance: 'The published examination interval cannot be confirmed. Contact Guidance before copying any permit date or time.',
                    },
                },
                icat_form: null,
            },
        });
        expect(screen.getByText(/Contact Guidance before copying any permit date or time/)).toBeTruthy();
        expect(screen.getByText('Started at')).toBeTruthy();
        expect(screen.getByText('Expected end')).toBeTruthy();
        expect(screen.queryByText('Original scheduled start')).toBeNull();
        expect(screen.queryByRole('button', { name: 'Download Form 1b permit cut' })).toBeNull();
    });

    it('shows completed status and missing actual timestamps as not recorded', () => {
        render(Schedule, {
            props: {
                page_state: 'assigned_published',
                attempt: { id: 1 },
                assignment: {
                    id: 2,
                    session: {
                        code: 'COMPLETED-DEMO',
                        status: 'completed',
                        published: true,
                        date: '2026-10-20',
                        start_time: '08:00',
                        end_date: '2026-10-20',
                        end_time: '10:00',
                        scheduled_at: '2026-10-20T08:00:00+08:00',
                        effective_end_at: '2026-10-20T10:00:00+08:00',
                        started_at: null,
                        closed_at: null,
                    },
                },
            },
        });

        expect(screen.getByText('Completed')).toBeTruthy();
        expect(screen.getByText('Started at')).toBeTruthy();
        expect(screen.getByText('Ended at')).toBeTruthy();
        expect(screen.getAllByText('Not recorded')).toHaveLength(2);
    });

    it('pauses lifecycle refresh while hidden or offline and cleans up on unmount', async () => {
        vi.useFakeTimers();
        vi.mocked(router.reload).mockClear();
        const visibility = Object.getOwnPropertyDescriptor(
            document,
            'visibilityState',
        );
        Object.defineProperty(document, 'visibilityState', {
            configurable: true,
            value: 'hidden',
        });
        const online = Object.getOwnPropertyDescriptor(navigator, 'onLine');
        Object.defineProperty(navigator, 'onLine', {
            configurable: true,
            value: true,
        });
        const view = render(Schedule, {
            props: {
                page_state: 'assigned_published',
                assignment: { session: { status: 'published' } },
            },
        });

        await vi.advanceTimersByTimeAsync(30_000);
        expect(router.reload).not.toHaveBeenCalled();
        Object.defineProperty(navigator, 'onLine', {
            configurable: true,
            value: false,
        });
        Object.defineProperty(document, 'visibilityState', {
            configurable: true,
            value: 'visible',
        });
        document.dispatchEvent(new Event('visibilitychange'));
        expect(router.reload).not.toHaveBeenCalled();
        Object.defineProperty(navigator, 'onLine', {
            configurable: true,
            value: true,
        });
        window.dispatchEvent(new Event('online'));
        expect(router.reload).toHaveBeenCalledTimes(1);
        view.unmount();
        await vi.advanceTimersByTimeAsync(30_000);

        expect(router.reload).toHaveBeenCalledTimes(1);
        if (visibility)
            Object.defineProperty(document, 'visibilityState', visibility);
        if (online) Object.defineProperty(navigator, 'onLine', online);
        vi.useRealTimers();
    });
    it('begins refreshing when a reservation response supplies the first assignment', async () => {
        vi.useFakeTimers();
        vi.mocked(router.reload).mockClear();
        const view = render(Schedule, {
            props: { page_state: 'calendar_open', assignment: null },
        });
        await vi.advanceTimersByTimeAsync(15_000);
        expect(router.reload).not.toHaveBeenCalled();
        await view.rerender({
            page_state: 'assigned_published',
            assignment: { session: { status: 'published', published: true } },
        });
        await vi.advanceTimersByTimeAsync(15_000);
        expect(router.reload).toHaveBeenCalledTimes(1);
        view.unmount();
        vi.useRealTimers();
    });
});
