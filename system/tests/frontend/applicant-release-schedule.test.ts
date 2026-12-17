// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';
import { buildApplicantConsultationTour } from '../../resources/js/lib/walkthrough/tours/applicant-consultation';
const requests = vi.hoisted(() => ({ post: vi.fn() }));
vi.mock('@inertiajs/svelte', async (importOriginal) => ({
    ...await importOriginal<Record<string, unknown>>(),
    usePage: () => ({ props: { errors: {}, flash: {} } }),
    router: { post: requests.post },
}));
vi.mock('@/Pages/Applicant/ApplicantLayout.svelte', () => ({
    default: (anchor: unknown, { children }: { children?: (anchor: unknown) => void }) => children?.(anchor),
}));

import ReleaseSchedule from '../../resources/js/Pages/Applicant/ReleaseSchedule.svelte';

afterEach(async () => {
    cleanup();
    await waitFor(() => expect(document.body.style.overflow).not.toBe('hidden'));
    requests.post.mockReset();
});

it('retains a tentative appointment but withholds switching until its individual scoring blocker is resolved', async () => {
    const props = {
        page_state: 'assigned_or_reserved',
        attempt: { id: 11, reference_code: 'SYN-HELD-11', advised: false },
        assignment: {
            id: 5, version: 1, source: 'applicant_reserved',
            scoring_blocker: 'The individual score needs correction; the existing appointment remains held.',
            session: { id: 7, published: false, scheduled_at: '2026-10-25T08:00:00Z', room: 'Synthetic appointment room' },
        },
        slot_switch: {
            target_calendar_days: [{
                date: '2026-10-26',
                slots: [{ id: 8, date: '2026-10-26', scheduled_at: '2026-10-26T08:00:00Z', start_time: '08:00', end_time: '09:30', code: 'SYN-ALTERNATIVE', room: 'Synthetic alternative room', remaining: 2, full: false }],
            }],
        },
    };
    const view = render(ReleaseSchedule, props);
    expect(screen.getByText('Tentative')).toBeTruthy();
    expect(screen.getByText('Synthetic appointment room')).toBeTruthy();
    expect(screen.getByText(props.assignment.scoring_blocker)).toBeTruthy();
    expect(screen.queryByRole('button', { name: 'Switch Slot' })).toBeNull();
    expect(requests.post).not.toHaveBeenCalled();

    await view.rerender({ ...props, assignment: { ...props.assignment, scoring_blocker: null } });
    await fireEvent.click(await screen.findByRole('button', { name: 'Switch Slot' }));
    expect(screen.getByRole('button', { name: 'Confirm switch' })).toBeTruthy();
    expect(requests.post).not.toHaveBeenCalled();
});
it.each(['consulted', 'assigned'])('retains a %s appointment after the decision without making it tentative or bookable', (status) => {
    render(ReleaseSchedule, {
        props: {
            page_state: 'advised_completed',
            attempt: { id: 11, reference_code: 'SYN-HELD-11', advised: true },
            assignment: {
                id: 5,
                status,
                consulted_at: status === 'consulted' ? '2026-10-25T10:00:00Z' : null,
                session: {
                    id: 7,
                    scheduled_at: '2026-10-25T08:00:00Z',
                    start_time: '08:00',
                    end_time: '09:30',
                    code: 'SYN-COMPLETED-APPOINTMENT',
                    venue: { name: 'Synthetic completed venue' },
                },
            },
        },
    });

    expect(screen.getByRole('heading', { name: status === 'consulted' ? 'Completed Release Day appointment' : 'Release Day encounter completed' })).toBeTruthy();
    if (status === 'assigned') {
        expect(screen.queryByRole('heading', { name: 'Completed Release Day appointment' })).toBeNull();
    }
    expect(screen.getByText('SYN-COMPLETED-APPOINTMENT')).toBeTruthy();
    expect(screen.getByText('Synthetic completed venue')).toBeTruthy();
    expect(screen.getByRole('link', { name: 'View Release Day' })).toBeTruthy();
    expect(screen.queryByText('Tentative')).toBeNull();
    expect(screen.queryByRole('button', { name: /reserve|switch/i })).toBeNull();
    expect(requests.post).not.toHaveBeenCalled();
});

it('explains completed encounters with no appointment and keeps Release Day reachable', () => {
    render(ReleaseSchedule, {
        props: {
            page_state: 'advised_completed',
            attempt: { id: 11, reference_code: 'SYN-HELD-11', advised: true },
            assignment: null,
        },
    });

    expect(screen.getByRole('heading', { name: 'Release Day encounter completed' })).toBeTruthy();
    expect(screen.getByText('No Release Day appointment was recorded for your completed encounter.')).toBeTruthy();
    expect(screen.getByRole('link', { name: 'View Release Day' })).toBeTruthy();
    expect(screen.queryByRole('button', { name: /reserve|switch/i })).toBeNull();
});

it('targets both the header and visible appointment state card without repeatedly pointing during waiting states', () => {
    const waiting = buildApplicantConsultationTour({ pageState: 'not_result_ready', hasAppointment: false } as never);
    expect(waiting.steps.flatMap((step) => step.target ?? [])).toEqual([
        { dataTour: 'release-schedule-header' },
        { dataTour: 'release-schedule-appointment' },
    ]);
    expect(waiting.steps[1].text).not.toMatch(/select it|before confirming/i);
    const booked = buildApplicantConsultationTour({ pageState: 'assigned_or_reserved', hasAppointment: true } as never);
    expect(booked.steps[1].text).toMatch(/recorded appointment/);
    expect(booked.steps[2].text).toMatch(/does not by itself/);
});
