// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import BenchmarkDraftConflictPanel from '../../resources/js/Components/admission-support/BenchmarkDraftConflictPanel.svelte';

afterEach(() => {
    cleanup();
});

const conflict = {
    status: 'ready',
    refreshStatus: 'ready',
    conflictCode: 'published_base_changed',
    originalDraft: { id: 9, current_version: 12, current_revision_id: 44, base_benchmark_set_id: 18 },
    latestDraft: { id: 9, current_version: 12, current_revision_id: 44, base_benchmark_set_id: 18 },
    rebaseStatus: 'available',
};
function conflictCallbacks() {
    return {
        onRefresh: vi.fn(),
        onCompare: vi.fn(),
        onRebase: vi.fn(),
        onDiscard: vi.fn(),
        onReturnToEditor: vi.fn(),
    };
}

describe('benchmark conflict recovery panel', () => {
    it('shows current and saved versions and offers compare, compatible rebase, and explicit discard', async () => {
        const onCompare = vi.fn();
        const onRebase = vi.fn();
        const onDiscard = vi.fn();
        render(BenchmarkDraftConflictPanel, {
            props: {
                ...conflictCallbacks(),
                conflict,
                activeSet: { id: 19 },
                dirty: true,
                canEdit: true,
                onCompare,
                onRebase,
                onDiscard,
            },
        });

        expect(screen.getByText(/Draft v12 was based on set #18; current set: #19/)).toBeTruthy();
        expect(screen.getByRole('button', { name: 'Compare my edits' })).toBeTruthy();
        expect(screen.getByRole('button', { name: 'Discard my edits' })).toBeTruthy();
        await fireEvent.input(screen.getByLabelText('Reason for rebase'), { target: { value: 'Review compatible successor' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Rebase saved draft and keep my edits' }));
        await fireEvent.click(screen.getByRole('button', { name: 'Compare my edits' }));
        await fireEvent.click(screen.getByRole('button', { name: 'Discard my edits' }));

        expect(onRebase).toHaveBeenCalledOnce();
        expect(onCompare).toHaveBeenCalledOnce();
        expect(onDiscard).toHaveBeenCalledOnce();
    });

    it('blocks ordinary rebase for incompatible schema and integrity failures', () => {
        const { rerender } = render(BenchmarkDraftConflictPanel, {
            props: {
                ...conflictCallbacks(),
                conflict: { ...conflict, rebaseStatus: 'incompatible_schema' },
                activeSet: { id: 19 },
                dirty: true,
                canEdit: true,
            },
        });

        expect(screen.getByText(/does not carry unsaved edits, publish, or activate/)).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Rebase saved draft and keep my edits' })).toBeNull();

        rerender({
            ...conflictCallbacks(),
            conflict: { ...conflict, conflictCode: 'source_integrity_failure', rebaseStatus: 'integrity_failure' },
            activeSet: { id: 19 },
            dirty: true,
            canEdit: true,
        });

        expect(screen.getByText(/ordinary rebase to bypass an integrity failure/)).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Rebase saved draft and keep my edits' })).toBeNull();
    });
    it('does not rebase over a newer collaborator revision', () => {
        render(BenchmarkDraftConflictPanel, {
            props: {
                ...conflictCallbacks(),
                conflict: {
                    ...conflict,
                    latestDraft: { ...conflict.latestDraft, current_version: 13, current_revision_id: 45 },
                },
                activeSet: { id: 19 },
                dirty: true,
                canEdit: true,
            },
        });

        expect(screen.getByRole('heading', { name: 'A newer saved draft exists' })).toBeTruthy();
        expect(screen.getByText(/Another editor saved draft v13/)).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Rebase saved draft and keep my edits' })).toBeNull();
        expect(screen.getByRole('button', { name: 'Compare my edits' })).toBeTruthy();
    });


    it('keeps exact uncertain rebase retry available without rebuilding its payload', async () => {
        const onRebase = vi.fn();
        render(BenchmarkDraftConflictPanel, {
            props: {
                ...conflictCallbacks(),
                conflict: { ...conflict, status: 'rebase_outcome_unknown' },
                activeSet: { id: 19 },
                dirty: true,
                busy: false,
                pendingCommand: { action: 'benchmarks.draft.rebase' },
                canEdit: true,
                onRebase,
            },
        });

        await fireEvent.click(screen.getByRole('button', { name: 'Retry same rebase' }));

        expect(onRebase).toHaveBeenCalledOnce();
    });

    it('states that retained local edits remain unsaved after rebase', () => {
        render(BenchmarkDraftConflictPanel, {
            props: {
                ...conflictCallbacks(),
                conflict: { ...conflict, status: 'rebased', latestDraft: { ...conflict.latestDraft, base_benchmark_set_id: 19 } },
                activeSet: { id: 19 },
                dirty: true,
                canEdit: true,
                onCompare: vi.fn(),
                onDiscard: vi.fn(),
                onReturnToEditor: vi.fn(),
            },
        });

        expect(screen.getByRole('heading', { name: 'Saved draft rebased to set #19' })).toBeTruthy();
        expect(screen.getByText(/unsaved edits were kept locally/)).toBeTruthy();
        expect(screen.getByRole('button', { name: 'Review my edits' })).toBeTruthy();
        expect(screen.getByRole('button', { name: 'Return to editor' })).toBeTruthy();
    });
});
