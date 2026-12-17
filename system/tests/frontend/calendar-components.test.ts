// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, within } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';

const { routerPostMock } = vi.hoisted(() => ({
    routerPostMock: vi.fn(),
}));

vi.mock('@inertiajs/svelte', () => ({
    Link: (
        _anchor: unknown,
        { children }: { children?: (anchor: unknown) => void },
    ) => children?.(_anchor),
    router: {
        post: routerPostMock,
    },
    usePage: () => ({
        props: {
            errors: {},
        },
    }),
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
vi.mock('@/Components/kit/Walkthrough/XiamNpcDialog.svelte', () => ({
    default: () => null,
}));

import ReleaseSchedule from '../../resources/js/Pages/Applicant/ReleaseSchedule.svelte';
import CalendarViewToggle from '../../resources/js/Components/applicant/CalendarViewToggle.svelte';
import DateStrip from '../../resources/js/Components/applicant/DateStrip.svelte';
import MonthGrid from '../../resources/js/Components/applicant/MonthGrid.svelte';

afterEach(() => {
    cleanup();
});

describe('CalendarViewToggle', () => {
    it('renders both view buttons and reports the selected mode', async () => {
        const onChange = vi.fn();
        render(CalendarViewToggle, { props: { value: 'month', onChange } });

        expect(screen.getByRole('button', { name: 'Month' })).toBeTruthy();
        expect(screen.getByRole('button', { name: 'Strip' })).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: 'Strip' }));
        expect(onChange).toHaveBeenCalledWith('strip');
        await fireEvent.click(screen.getByRole('button', { name: 'Month' }));
        expect(onChange).toHaveBeenLastCalledWith('month');
    });
});

describe('MonthGrid', () => {
    it('shows the visible month, weekday headers, and selected date', () => {
        render(MonthGrid, {
            props: {
                days: [{ date: '2026-11-12', slots: [{ full: false, remaining: 1 }] }],
                selectedDate: '2026-11-12',
                visibleMonth: '2026-11',
            },
        });

        expect(screen.getByRole('heading', { name: 'November 2026' })).toBeTruthy();
        const grid = screen.getByLabelText('Available dates');
        for (const weekday of ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa']) {
            expect(within(grid).getByText(weekday)).toBeTruthy();
        }
        expect(within(grid).getAllByRole('button').length).toBe(30);
        expect(within(grid).getByRole('button', { name: /November 12, 2026/ }).getAttribute('aria-pressed')).toBe('true');
    });
});

describe('DateStrip', () => {
    it('renders date pills and marks the selected date', () => {
        render(DateStrip, {
            props: {
                days: [
                    { date: '2026-11-12', slots: [{ full: false, remaining: 1 }] },
                    { date: '2026-11-13', slots: [{ full: false, remaining: 1 }] },
                ],
                selectedDate: '2026-11-12',
            },
        });

        const strip = screen.getByLabelText('Available dates');
        const pills = within(strip).getAllByRole('button');
        expect(pills).toHaveLength(2);
        expect(pills[0].textContent).toContain('12');
        expect(pills[1].textContent).toContain('13');
        expect(pills[0].getAttribute('aria-pressed')).toBe('true');
        expect(pills[1].getAttribute('aria-pressed')).toBe('false');
    });
});

describe('Release Day appointment switching', () => {
    const assignment = {
        id: 91,
        version: 3,
        session: {
            status: 'draft',
            published: false,
            scheduled_at: '2026-11-12T09:00:00+08:00',
            room: 'Current Guidance Office',
        },
    };
    const slotSwitch = {
        target_calendar_days: [{
            date: '2026-11-13',
            slots: [{
                id: 82,
                scheduled_at: '2026-11-13T10:00:00+08:00',
                start_time: '10:00',
                room: 'New Guidance Office',
                remaining: 7,
                full: false,
            }],
        }],
    };

    it('preserves the tentative appointment until an explicitly confirmed switch and can reopen after dismissal', async () => {
        routerPostMock.mockClear();
        render(ReleaseSchedule, {
            props: {
                page_state: 'assigned_or_reserved',
                attempt: { id: 31 },
                assignment,
                slot_switch: slotSwitch,
            },
        });
        expect(screen.getByText('Tentative')).toBeTruthy();
        expect(screen.getByText('Current Guidance Office')).toBeTruthy();
        const day = screen.getByRole('button', {
            name: /November 13, 2026, 1 available slot/i,
        });
        await fireEvent.click(day);
        expect(routerPostMock).not.toHaveBeenCalled();
        const dialog = screen.getByRole('dialog');
        expect(within(dialog).getByText(/Current Guidance Office/)).toBeTruthy();
        expect(within(dialog).getByText(/New Guidance Office/)).toBeTruthy();
        await fireEvent.click(within(dialog).getByRole('button', { name: 'Back' }));
        await fireEvent.click(day);
        await fireEvent.click(screen.getByRole('button', { name: 'Confirm switch' }));
        expect(routerPostMock).toHaveBeenCalledWith(
            '/applicant/release-schedule/switch',
            expect.objectContaining({
                consultation_session_id: 82,
                admission_attempt_id: 31,
                expected_assignment_id: 91,
                expected_assignment_version: 3,
                idempotency_key: expect.any(String),
            }),
            expect.any(Object),
        );
    });

    it('keeps a draft appointment visible without alternatives and hides switching after publication', async () => {
        const view = render(ReleaseSchedule, {
            props: {
                page_state: 'assigned_or_reserved',
                attempt: { id: 31 },
                assignment,
                slot_switch: { target_calendar_days: [] },
            },
        });
        expect(screen.getByText('Tentative')).toBeTruthy();
        expect(screen.getByText('Current Guidance Office')).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Switch Slot' })).toBeNull();
        await view.rerender({
            assignment: {
                ...assignment,
                session: { ...assignment.session, status: 'published', published: true },
            },
            slot_switch: null,
        });
        expect(screen.queryByText('Tentative')).toBeNull();
        expect(screen.getByText('Official schedule published')).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Switch Slot' })).toBeNull();
    });

    it('shows the selected reservation venue rather than an unspecified assigned room', async () => {
        render(ReleaseSchedule, {
            props: {
                page_state: 'booking_open',
                attempt: { id: 31 },
                calendar_days: slotSwitch.target_calendar_days,
            },
        });
        await fireEvent.click(screen.getByRole('button', { name: /New Guidance Office/ }));
        const dialog = screen.getByRole('dialog');
        expect(within(dialog).getByText(/Reserve .* at New Guidance Office\?/)).toBeTruthy();
        expect(within(dialog).queryByText(/the assigned room/)).toBeNull();
    });
});
