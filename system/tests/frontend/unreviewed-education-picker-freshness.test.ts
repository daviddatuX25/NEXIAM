// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, within } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import UnreviewedEducationPicker from '../../resources/js/Components/admission-support/UnreviewedEducationPicker.svelte';

const captured = (id: number, version: number, label: string) => ({
    pathway: 'strands' as const,
    source_entry_id: id,
    source_entry_version: version,
    snapshot: {
        label,
        acronym: `${label.slice(0, 2).toUpperCase()}S`,
        classification: 'Saved classification',
        crosswalk: { source_namespace: 'SHS', source_key: `strand-${id}` },
    },
});

const renderPicker = (overrides: Record<string, unknown> = {}) => {
    const fetchSources = vi.fn(async () => ({ items: [], next_cursor: null }));
    const onStage = vi.fn();
    const onRemoveStaged = vi.fn();
    const props = {
        pathway: 'strands' as const,
        currentCapturedItems: [captured(11, 4, 'Saved snapshot')],
        stagedSelections: [],
        freshness: [],
        fetchSources,
        onStage,
        onRemoveStaged,
        ...overrides,
    };

    return { ...render(UnreviewedEducationPicker, { props }), fetchSources, onStage, onRemoveStaged };
};

afterEach(() => cleanup());

describe('UnreviewedEducationPicker freshness', () => {
    it('shows the saved snapshot before loading its source pool', () => {
        const { fetchSources } = renderPicker({
            freshness: [{ pathway: 'strands', source_entry_id: 11, captured_version: 4, status: 'current' }],
        });
        const picker = screen.getByRole('region', { name: 'Unreviewed SHS strands and tracks' });

        expect(within(picker).getByText('Saved snapshot')).toBeTruthy();
        expect(within(picker).getByText('SHS:strand-11 · catalog #11 · v4')).toBeTruthy();
        expect(within(picker).getByText('Source version is current.')).toBeTruthy();
        expect(within(picker).getByRole('button', { name: 'Load active sources' })).toBeTruthy();
        expect(fetchSources).not.toHaveBeenCalled();
    });

    it('renders current, stale, and unavailable freshness as distinct states', () => {
        const { onStage } = renderPicker({
            currentCapturedItems: [
                captured(11, 4, 'Current snapshot'),
                captured(22, 2, 'Stale snapshot'),
                captured(33, 7, 'Unavailable snapshot'),
            ],
            freshness: [
                { pathway: 'strands', source_entry_id: 11, captured_version: 4, status: 'current' },
                { pathway: 'strands', source_entry_id: 22, captured_version: 2, status: 'stale', current_version: 5 },
                { pathway: 'strands', source_entry_id: 33, captured_version: 7, status: 'unavailable' },
            ],
        });
        const picker = screen.getByRole('region', { name: 'Unreviewed SHS strands and tracks' });

        expect(within(picker).getByText('Source version is current.')).toBeTruthy();
        expect(within(picker).getByText('Source changed: captured v2; current v5.')).toBeTruthy();
        expect(within(picker).getByText('Current source is unavailable; the saved snapshot is retained.')).toBeTruthy();
        expect(within(picker).getByText('Unavailable snapshot')).toBeTruthy();
        expect(within(picker).getAllByRole('button', { name: 'Stage current source version for next Save' })).toHaveLength(1);
        expect(onStage).not.toHaveBeenCalled();
    });

    it('stages a stale source only after an explicit request, using the captured entry at the current version', async () => {
        const currentSource = {
            id: 11,
            version: 9,
            label: 'Current catalog label',
            acronym: 'CS',
            classification: 'Current classification',
            source_namespace: 'SHS',
            source_key: 'strand-11',
        };
        const { onStage } = renderPicker({
            fetchSources: vi.fn(async () => ({ items: [currentSource], next_cursor: null })),
            freshness: [{ pathway: 'strands', source_entry_id: 11, captured_version: 4, status: 'stale', current_version: 9 }],
        });

        expect(onStage).not.toHaveBeenCalled();
        await fireEvent.click(screen.getByRole('button', { name: 'Load active sources' }));
        expect(await screen.findByText('Current catalog label')).toBeTruthy();
        await fireEvent.click(screen.getByRole('button', { name: 'Stage current source version for next Save' }));

        expect(onStage).toHaveBeenCalledTimes(1);
        expect(onStage).toHaveBeenCalledWith('strands', currentSource);
        expect(JSON.stringify(onStage.mock.calls[0])).not.toMatch(/review|rating|score/i);
    });

    it('disables stale source staging in read-only mode', () => {
        const { onStage } = renderPicker({
            freshness: [{ pathway: 'strands', source_entry_id: 11, captured_version: 4, status: 'stale', current_version: 9 }],
            readOnly: true,
        });
        const update = screen.getByRole('button', { name: 'Stage current source version for next Save' }) as HTMLButtonElement;

        expect(update.disabled).toBe(true);
        fireEvent.click(update);
        expect(onStage).not.toHaveBeenCalled();
    });

    it('allows source selections to be staged while the draft is dirty', async () => {
        const source = {
            id: 44,
            version: 3,
            label: 'New source',
            acronym: null,
            classification: null,
            source_namespace: 'SHS',
            source_key: 'new-source',
        };
        const { onStage } = renderPicker({
            currentCapturedItems: [],
            dirty: true,
            fetchSources: vi.fn(async () => ({ items: [source], next_cursor: null })),
        });

        await fireEvent.click(screen.getByRole('button', { name: 'Load active sources' }));
        await fireEvent.click(await screen.findByRole('button', { name: 'Select New source, SHS:new-source · catalog #44 · v3' }));

        expect(onStage).toHaveBeenCalledWith('strands', source);
    });


    it('shows staged identities as pending next Save and allows removing a staged identity', async () => {
        const { onRemoveStaged } = renderPicker({
            stagedSelections: [{ pathway: 'strands', source_entry_id: 11, expected_entry_version: 9 }],
        });
        const selection = screen.getByRole('region', { name: 'Selections staged for SHS strands and tracks' });

        expect(within(selection).getByText(/Catalog #11 · v9/)).toBeTruthy();
        expect(within(selection).getByText(/remain local until you save/i)).toBeTruthy();
        await fireEvent.click(within(selection).getByRole('button', { name: 'Remove' }));

        expect(onRemoveStaged).toHaveBeenCalledWith('strands', 11);
    });

    it('does not infer unavailable status from a missing item on a loaded or paginated source page', async () => {
        const fetchSources = vi.fn(async ({ cursor }: { pathway: 'strands'; cursor: number | null }) => ({
            items: [],
            next_cursor: cursor === null ? 27 : null,
        }));
        renderPicker({
            freshness: [],
            fetchSources,
        });
        const picker = screen.getByRole('region', { name: 'Unreviewed SHS strands and tracks' });

        expect(within(picker).getByText('Current source status has not been checked.')).toBeTruthy();
        expect(within(picker).queryByText(/unavailable/i)).toBeNull();
        await fireEvent.click(within(picker).getByRole('button', { name: 'Load active sources' }));

        expect(within(picker).getByText('Current source status has not been checked.')).toBeTruthy();
        expect(within(picker).queryByText(/unavailable/i)).toBeNull();
        await fireEvent.click(within(picker).getByRole('button', { name: 'Load more active sources' }));

        expect(fetchSources).toHaveBeenNthCalledWith(1, { pathway: 'strands', cursor: null });
        expect(fetchSources).toHaveBeenNthCalledWith(2, { pathway: 'strands', cursor: 27 });
        expect(within(picker).getByText('Current source status has not been checked.')).toBeTruthy();
        expect(within(picker).queryByText(/unavailable/i)).toBeNull();
        expect(within(picker).queryByRole('button', { name: 'Stage current source version for next Save' })).toBeNull();
    });
});
