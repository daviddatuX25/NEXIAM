// @vitest-environment jsdom
import { afterEach, expect, it, vi } from 'vitest';
import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';

const mocks = vi.hoisted(() => ({ put: vi.fn() }));

vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({
    default: (anchor: unknown, { children }: { children?: (anchor: unknown) => void }) => children?.(anchor),
}));
vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return { ...actual, router: { put: mocks.put } };
});

import ApplicationSuggestions from '../../resources/js/Pages/Setup/ApplicationSuggestions.svelte';

afterEach(() => {
    cleanup();
    vi.clearAllMocks();
});

const suggestion_lists = {
    schools: { revision: 1, entries: [{ label: 'Historical School', aliases: [], address: 'Old address' }] },
    shs: { revision: 2, entries: [{ label: 'Historical strand', aliases: [] }] },
    programs: { revision: 3, entries: [{ label: 'Historical course', aliases: [] }] },
    cultural_groups: { revision: 4, entries: [{ label: 'Cultural group', aliases: [] }] },
};

it('keeps retired intake lists visible as history while disabling their writes', async () => {
    render(ApplicationSuggestions, {
        props: {
            suggestion_lists,
            education_catalogs: { enabled: true, schools: [], strands: [], previous_courses: [] },
        },
    });

    expect(screen.getByText(/read-only historical list/i)).toBeTruthy();
    expect(screen.getByLabelText('Names, optional aliases, and explicit school addresses')).toHaveProperty('disabled', true);
    expect(screen.queryByRole('button', { name: /save/i })).toBeNull();
    expect(screen.queryByText('Upload CSV')).toBeNull();
    expect(screen.getByRole('link', { name: 'Open Schools catalog' }).getAttribute('href')).toBe('/setup/education-catalogs/schools');

    await fireEvent.change(screen.getByLabelText('List'), { target: { value: 'cultural_groups' } });
    const lines = screen.getByLabelText('Names and optional aliases');
    expect(lines).toHaveProperty('disabled', false);
    await fireEvent.input(lines, { target: { value: 'New group' } });
    await fireEvent.click(screen.getByRole('button', { name: /save/i }));
    expect(mocks.put).toHaveBeenCalledWith(
        '/setup/application-suggestions',
        expect.objectContaining({ category: 'cultural_groups', entries: [{ label: 'New group', aliases: [] }] }),
        expect.any(Object),
    );
});
