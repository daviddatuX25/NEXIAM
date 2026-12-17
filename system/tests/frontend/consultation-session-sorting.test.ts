// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';
import { buildConsultationSchedulingTour } from '../../resources/js/lib/walkthrough/tours/consultation-scheduling';

const { routerGet, routerVisit } = vi.hoisted(() => ({
    routerGet: vi.fn(),
    routerVisit: vi.fn(),
}));
vi.mock('@inertiajs/svelte', async (importOriginal) => ({
    ...await importOriginal<Record<string, unknown>>(),
    router: { get: (...args: unknown[]) => routerGet(...args), visit: (...args: unknown[]) => routerVisit(...args) },
}));
vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({
    default: (anchor: unknown, { children }: { children?: (anchor: unknown) => void }) => children?.(anchor),
}));
vi.mock('@/Components/kit/PageHeaderBar.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/HeaderActions.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/BulkActionBar.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/ActionDropdown.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/SearchSuggestionDropdown.svelte', () => ({ default: () => null }));
// Vitest must load the Svelte stub in the mock factory before importing the page.
vi.mock('@/Components/kit/EntityRowActions.svelte', async () => ({
    default: (await import('./fixtures/EntityRowActionsStub.svelte')).default,
}));
vi.mock('@/Components/scheduling/CohortAutoDistributeModal.svelte', () => ({ default: () => null }));

import ConsultationSessions from '../../resources/js/Pages/Consultation/ConsultationSessions.svelte';
import ConsultationSessionCreate from '../../resources/js/Pages/Consultation/ConsultationSessionCreate.svelte';

afterEach(() => {
    cleanup();
    routerGet.mockReset();
    routerVisit.mockReset();
});

function renderSessions() {
    return render(ConsultationSessions, {
        props: {
            sessions: [
                { id: 1, code: 'Z-1', status: 'draft', scheduled_at: '2026-10-15T10:00:00+08:00', assigned_count: 8, booking_mode: 'staff_only', room: { name: 'Room 10', capacity: 20 } },
                { id: 2, code: 'A-2', status: 'published', scheduled_at: '2026-10-15T08:00:00+08:00', assigned_count: 2, booking_mode: 'open_for_reservation', room: { name: 'Room 2', capacity: 10 } },
                { id: 3, code: 'M-3', status: 'draft', scheduled_at: '2026-10-15T09:00:00+08:00', assigned_count: 13, booking_mode: 'staff_only', room: { name: 'Room 3', capacity: 15 } },
            ],
            filters: { search: 'candidate', status: 'draft', academic_cycle_id: 12, sort: 'scheduled_at', dir: 'desc' },
            statuses: [{ value: 'draft', label: 'Draft' }, { value: 'published', label: 'Published' }],
            cycles: [],
            booking_modes: [],
            sort_options: [
                { value: 'scheduled_at', label: 'Scheduled Time' },
                { value: 'code', label: 'Session Code' },
                { value: 'status', label: 'Status' },
                { value: 'created_at', label: 'Date Created' },
            ],
        },
    });
}


function tableCodes(): string[] {
    return Array.from(document.querySelectorAll('[data-xiam-surface="consultation-scheduling"] tbody tr'))
        .map((row) => row.textContent ?? '')
        .filter((text) => /[A-Z]-\d/.test(text))
        .map((text) => text.match(/[A-Z]-\d/)?.[0] ?? '');
}


it('keeps one safe session-status spotlight target across list views', async () => {
    renderSessions();
    expect(document.querySelectorAll('[data-xiam-surface="consultation-scheduling"]')).toHaveLength(1);
    expect(document.querySelectorAll('[data-tour="consultation-session-status"]')).toHaveLength(1);
    expect(document.querySelectorAll('[data-tour="consultation-session-status"][data-tour-spotlight]')).toHaveLength(1);
    expect(document.querySelectorAll('[data-tour="consultation-session-list"]')).toHaveLength(0);

    await fireEvent.click(screen.getByRole('button', { name: 'Cards' }));
    expect(document.querySelectorAll('[data-tour="consultation-session-status"]')).toHaveLength(1);
    await fireEvent.click(screen.getByRole('button', { name: 'Calendar' }));
    expect(document.querySelectorAll('[data-tour="consultation-session-status"]')).toHaveLength(1);
});

it('scopes the scheduling guide target to its declared page surface', () => {
    const target = buildConsultationSchedulingTour().steps.find((step) => step.id === 'rostering-concept')?.target;
    expect(typeof target).toBe('function');
    if (typeof target === 'function') {
        expect(target({
            entityKey: 'consultation-scheduling-hub',
            safetyKey: 'ready',
            freshness: 'current',
            pageState: 'ready',
            sessionsCount: 1,
            draftCount: 0,
            publishedCount: 1,
            openReservationCount: 0,
            staffOnlyCount: 1,
            selectedSessionsCount: 0,
            totalCapacity: 10,
            totalAssigned: 1,
            actionError: null,
        })).toEqual({
            dataTour: 'consultation-session-status',
            scopeKey: 'consultation-scheduling',
        });
    }
});
it('sorts Assigned numerically in both directions and preserves ID selection in table and cards', async () => {
    renderSessions();
    const selection = document.querySelector('table input[aria-label="Select session Z-1"]') as HTMLInputElement;
    await fireEvent.click(selection);
    expect(selection.checked).toBe(true);

    await fireEvent.click(screen.getByRole('button', { name: 'Sort by Room' }));
    expect(tableCodes()).toEqual(['A-2', 'M-3', 'Z-1']);
    await fireEvent.click(screen.getByRole('button', { name: 'Sort by Room' }));
    expect(tableCodes()).toEqual(['Z-1', 'M-3', 'A-2']);

    await fireEvent.click(screen.getByRole('button', { name: 'Sort by Assignment' }));
    expect(tableCodes()).toEqual(['A-2', 'Z-1', 'M-3']);
    await fireEvent.click(screen.getByRole('button', { name: 'Sort by Assignment' }));
    expect(tableCodes()).toEqual(['Z-1', 'M-3', 'A-2']);
    await fireEvent.click(screen.getByRole('button', { name: 'Sort by Assigned' }));
    expect(tableCodes()).toEqual(['A-2', 'Z-1', 'M-3']);
    expect(selection.checked).toBe(true);

    await fireEvent.click(screen.getByRole('button', { name: 'Sort by Assigned' }));
    expect(tableCodes()).toEqual(['M-3', 'Z-1', 'A-2']);

    await fireEvent.click(screen.getByRole('button', { name: 'Cards' }));
    const cards = document.querySelector('[data-xiam-surface="consultation-scheduling"] ul.grid');
    expect(cards).not.toBeNull();
    expect(Array.from(cards!.querySelectorAll('li')).map((card) => card.textContent?.match(/[A-Z]-\d/)?.[0])).toEqual(['M-3', 'Z-1', 'A-2']);
    expect((cards!.querySelector('input[aria-label="Select session Z-1"]') as HTMLInputElement).checked).toBe(true);
});

it('keeps supported server sorting on scheduled timestamps and retains active filters', async () => {
    renderSessions();
    await fireEvent.click(screen.getByRole('button', { name: 'Sort by When' }));

    expect(routerGet).toHaveBeenCalledWith('/consultation/sessions', {
        search: 'candidate',
        status: 'draft',
        academic_cycle_id: '12',
        sort: 'scheduled_at',
        dir: 'asc',
    }, { preserveState: true, preserveScroll: true });
});
it('shows loaded Release Day sessions in the campus month calendar with truthful start-only labels and selection', async () => {
    const view = render(ConsultationSessions, {
        props: {
            sessions: [
                { id: 1, code: 'R-1', status: 'draft', scheduled_at: '2026-10-15T10:00:00+08:00', assigned_count: 8, booking_mode: 'staff_only', room: { name: 'Guidance Room', capacity: 20 } },
                { id: 2, code: 'R-2', status: 'published', scheduled_at: null, assigned_count: 2, booking_mode: 'open_for_reservation', room: { name: 'Room 2', capacity: 10 } },
            ],
            filters: {},
            statuses: [],
            cycles: [],
            booking_modes: [],
            sort_options: [],
        },
    });

    await fireEvent.click(screen.getByRole('button', { name: 'Calendar' }));
    expect(screen.getByRole('grid')).toBeTruthy();

    const expectedTime = '10:00 AM';
    const expectedStart = `${expectedTime} start`;
    expect(view.container.textContent).toContain(expectedStart);
    expect(view.container.textContent).not.toContain(`${expectedTime} –`);
    expect(view.container.textContent).not.toContain(`${expectedTime} -`);
    const selection = screen.getByRole('checkbox', { name: 'Select session R-1' });
    await fireEvent.click(selection);
    expect((selection as HTMLInputElement).checked).toBe(true);
    expect(screen.getByRole('link', { name: 'R-1' }).getAttribute('href')).toContain('/consultation/sessions/1');
    await fireEvent.click(screen.getByRole('button', { name: 'Undated sessions (1)' }));
    expect(view.container.textContent).toContain('Time not specified');
    expect(view.container.textContent).not.toContain(`${expectedTime} –`);
    expect(view.container.textContent).not.toContain(`${expectedTime} -`);
    expect(routerGet).not.toHaveBeenCalled();
    expect(routerVisit).not.toHaveBeenCalled();
});
it('shows CMI preparation only for server-authorized session rows in table, cards, and calendar', async () => {
    render(ConsultationSessions, {
        props: {
            sessions: [
                { id: 21, code: 'RD-21', status: 'published', scheduled_at: '2026-10-15T10:00:00+08:00', assigned_count: 1, booking_mode: 'staff_only', can_prepare_cmi: true, room: { name: 'Guidance Room', capacity: 20 } },
                { id: 22, code: 'RD-22', status: 'published', scheduled_at: '2026-10-15T11:00:00+08:00', assigned_count: 1, booking_mode: 'staff_only', can_prepare_cmi: false, room: { name: 'Guidance Room', capacity: 20 } },
            ],
            filters: {},
            statuses: [],
            cycles: [],
            booking_modes: [],
            sort_options: [],
        },
    });
    const authorizedHref = '/consultation/sessions/21/cmi-preparation';
    const assertAuthorizedPreparationLinks = () => {
        const links = screen.getAllByRole('link', { name: 'CMI preparation', hidden: true });
        expect(links.length).toBeGreaterThan(0);
        expect(links.every((link) => link.getAttribute('href') === authorizedHref)).toBe(true);
    };
    assertAuthorizedPreparationLinks();

    await fireEvent.click(screen.getByRole('button', { name: 'Cards' }));
    assertAuthorizedPreparationLinks();
    await fireEvent.click(screen.getByRole('button', { name: 'Calendar' }));
    assertAuthorizedPreparationLinks();
});
it('groups offset timestamps by campus date and time across a date boundary', async () => {
    const scheduledAt = '2026-11-20T16:30:00.000Z';

    expect(scheduledAt.slice(0, 10)).toBe('2026-11-20');

    const view = render(ConsultationSessions, {
        props: {
            sessions: [
                { id: 9, code: 'OFFSET-1', status: 'published', scheduled_at: scheduledAt, assigned_count: 1, booking_mode: 'staff_only', room: { name: 'Guidance Room', capacity: 10 } },
            ],
            filters: {},
            statuses: [],
            cycles: [],
            booking_modes: [],
            sort_options: [],
        },
    });

    await fireEvent.click(screen.getByRole('button', { name: 'Calendar' }));

    const expectedDateLabel = new Intl.DateTimeFormat('en-US', {
        timeZone: 'Asia/Manila',
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year: 'numeric',
    }).format(new Date(scheduledAt));
    expect(screen.getByRole('gridcell', { name: `${expectedDateLabel}, 1 session` })).toBeTruthy();
    expect(view.container.textContent).toContain('12:30 AM start');
});



it('renders the consistent standby card and centered Schedule Release Day CTA when no sessions are scheduled', () => {
    const view = render(ConsultationSessions, {
        props: {
            page_state: 'empty',
            sessions: [],
            filters: {},
            statuses: [],
            cycles: [
                {
                    id: 12,
                    label: '2025-2026 1st Semester',
                    is_active: true,
                },
            ],
            booking_modes: [],
            sort_options: [],
        },
    });

    expect(
        view.getByRole('heading', { name: 'No Sessions in Active Schedule' }),
    ).toBeTruthy();
    expect(view.container.querySelectorAll('[data-tour="consultation-session-status"]')).toHaveLength(1);
    expect(view.container.textContent?.replace(/\s+/g, ' ')).toContain(
        'All consultation rooms are currently on standby for 2025-2026 1st Semester. Schedule a Release Day session under Release Day Scheduling to initiate live Release Day advising.',
    );
    const ctaLink = view
        .getByRole('button', { name: /Schedule Release Day/i })
        .closest('a');
    expect(ctaLink?.getAttribute('href')).toContain('/consultation/sessions/create');
});
it('shows both authorized booking modes on Release Day session creation without an unlock gesture', () => {
    render(ConsultationSessionCreate, {
        props: {
            cycles: [{ id: 12, label: '2026–2027', is_active: true }],
            rooms: [{ id: 5, label: 'Guidance Room', capacity: 20 }],
            default_cycle_id: 12,
            booking_modes: [
                { value: 'staff_only', label: 'Staff-only (office assigns)' },
                { value: 'open_for_reservation', label: 'Self-booking (students reserve)' },
            ],
        },
    });

    expect(screen.getByRole('radio', { name: /Staff-only/ })).toBeTruthy();
    expect(screen.getByRole('radio', { name: /Self-booking/ })).toBeTruthy();
});
