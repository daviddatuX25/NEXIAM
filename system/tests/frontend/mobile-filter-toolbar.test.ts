// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({
    get: vi.fn(),
    post: vi.fn(),
    patch: vi.fn(),
    page: { props: { auth: { user: null }, flash: {}, mounted_document_slots: {} } },
}));

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    const actualRouter = (actual.router as Record<string, unknown>) ?? {};

    return {
        ...actual,
        usePage: () => mocks.page,
        router: {
            ...actualRouter,
            get: mocks.get,
            post: mocks.post,
            patch: mocks.patch,
            on: vi.fn(() => () => {}),
        },
    };
});

vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({
    default: (
        _anchor: unknown,
        { children }: { children?: (anchor: unknown) => void },
    ) => {
        children?.(_anchor);
    },
}));
import AdmissionIndex from '../../resources/js/Pages/Admission/Index.svelte';
import RequirementsIndex from '../../resources/js/Pages/Setup/Requirements/Index.svelte';
import ReleaseIndex from '../../resources/js/Pages/Release/Index.svelte';
import FilterToolbarHarness from './fixtures/FilterToolbarHarness.svelte';
afterEach(() => {
    cleanup();
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
    mocks.get.mockReset();
    mocks.post.mockReset();
});

describe('Mobile search and filter toolbar unification', () => {
    it('FilterToolbar opens and dismisses filters without resetting draft search', async () => {
        vi.stubGlobal('ResizeObserver', class {
            observe() {}
            unobserve() {}
            disconnect() {}
        });
        render(FilterToolbarHarness, {
            search: 'test',
            mobileFilterCount: 2,
        });

        const searchInput = screen.getByRole('searchbox');
        expect(searchInput).toBeTruthy();

        const trigger = screen.getByRole('button', { name: 'Filters (2 active)' });
        await fireEvent.click(trigger);
        await waitFor(() => expect(trigger.getAttribute('aria-expanded')).toBe('true'));
        expect(screen.getByTestId('mobile-filter-content')).toBeTruthy();
        await fireEvent.keyDown(document, { key: 'Escape' });
        await waitFor(() => expect(trigger.getAttribute('aria-expanded')).toBe('false'));
        expect(screen.getByDisplayValue('test')).toBe(searchInput);
    });

    it('Admission filters expand with the active status retained', async () => {
        render(AdmissionIndex, {
            attempts: { data: [], current_page: 1, last_page: 1, per_page: 25, total: 0, from: 0, to: 0, links: [] },
            statuses: [{ value: 'pending', label: 'Pending' }],
            cycles: [{ value: '2026-1', label: '2026 First Semester' }],
            filters: { status: 'pending' },
        });

        const searchInput = screen.getByRole('searchbox', { name: /Search applicants/i });
        expect(searchInput).toBeTruthy();

        // Compact filter toggle with 1 active filter
        const filterToggle = screen.getByRole('button', { name: /Filters \(1 active\)/i });
        expect(filterToggle).toBeTruthy();
        expect(filterToggle.getAttribute('aria-expanded')).toBe('false');

        // Clicking filter toggle expands drawer
        await fireEvent.click(filterToggle);
        expect(filterToggle.getAttribute('aria-expanded')).toBe('true');
        expect(screen.getByRole('button', { name: 'Filter by status' }).textContent).toContain('Pending');
    });

    it('Requirement filters expand without resetting their applied count', async () => {
        render(RequirementsIndex, {
            requirements: [],
            tracks: [{ value: 'freshman', label: 'Freshman' }],
            kinds: [{ value: 'document', label: 'Document' }],
            filters: { track: 'freshman', kind: 'document' },
        });

        const searchInput = screen.getByRole('combobox', { name: /Search document requirements/i });
        expect(searchInput).toBeTruthy();

        // Compact filter toggle with 2 active secondary filters
        const filterToggle = screen.getByRole('button', { name: /Filters \(2 active\)/i });
        expect(filterToggle).toBeTruthy();
        expect(filterToggle.getAttribute('aria-expanded')).toBe('false');

        // Clicking filter toggle expands drawer
        await fireEvent.click(filterToggle);
        expect(filterToggle.getAttribute('aria-expanded')).toBe('true');
    });

    it('Release filters can be opened without losing the search field', async () => {
        render(ReleaseIndex, {
            sessions: [],
            cycles: [{ id: 1, label: '2026-1' }],
            filters: { status: 'printed' },
        });

        const searchInput = screen.getByRole('combobox', { name: /Search sessions, rooms, or examinees/i });
        expect(searchInput).toBeTruthy();

        const filterToggle = screen.getByRole('button', { name: /Filters \(1 active\)/i });
        expect(filterToggle).toBeTruthy();
        expect(filterToggle.getAttribute('aria-expanded')).toBe('false');

        await fireEvent.click(filterToggle);
        expect(filterToggle.getAttribute('aria-expanded')).toBe('true');
    });
});
