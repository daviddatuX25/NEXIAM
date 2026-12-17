// @vitest-environment jsdom

import { cleanup, fireEvent, render } from '@testing-library/svelte';
import { tick } from 'svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import NewBookletDialog from '../../resources/js/Components/Setup/NewBookletDialog.svelte';

const { post } = vi.hoisted(() => ({
    post: vi.fn((
        _url: string,
        _data: Record<string, unknown>,
        _options: { preserveScroll: boolean; onSuccess: () => void; onFinish: () => void },
    ) => {}),
}));

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    const actualRouter = actual.router;
    const routerBase = actualRouter && typeof actualRouter === 'object' ? actualRouter : {};

    return {
        ...actual,
        router: {
            ...routerBase,
            post: (url: string, data: Record<string, unknown>, options: { preserveScroll: boolean; onSuccess: () => void; onFinish: () => void }) => post(url, data, options),
        },
    };
});

afterEach(async () => {
    cleanup();
    await vi.runAllTimersAsync();
    vi.useRealTimers();
    post.mockReset();
});

async function closeCreatedDialog(options: { onSuccess: () => void; onFinish: () => void }, unmount: () => void) {
    options.onSuccess();
    await tick();
    await vi.runAllTimersAsync();
    unmount();
    await vi.runAllTimersAsync();
}

describe('New Booklet dialog', () => {
    it('creates a synthetic kit-context booklet without requiring answer-sheet selection', async () => {
        vi.useFakeTimers();
        const view = render(NewBookletDialog, {
            props: {
                can_view_question_content: false,
                kit_context: {
                    test_kit_id: 6,
                    preparation_id: 14,
                    test_kit_version_id: null,
                    template_version_id: null,
                    authoring_booklet_version_id: null,
                },
            },
        });
        await fireEvent.click(view.getByRole('button', { name: 'New Booklet' }));
        expect(view.queryByRole('combobox', { name: 'Matching Answer Sheet' })).toBeNull();
        await fireEvent.click(view.getByRole('checkbox', { name: /^Synthetic test material/ }));
        await fireEvent.click(view.getByRole('button', { name: 'Create Booklet' }));
        expect(post).toHaveBeenCalledTimes(1);
        expect(post.mock.calls[0]?.[0]).toBe('/setup/exam-materials/booklets?test_kit_id=6&preparation_id=14');
        expect(post.mock.calls[0]?.[1]).toMatchObject({
            name: expect.any(String),
            authoring_mode: 'answer_keys_only',
            is_synthetic: true,
        });
        const call = post.mock.calls[0];
        if (!call) {
            throw new Error('Booklet creation should submit once.');
        }
        await closeCreatedDialog(call[2], view.unmount);
    });

    it('creates a standalone Booklet without an Answer Sheet prerequisite', async () => {
        vi.useFakeTimers();
        const view = render(NewBookletDialog, { props: { can_view_question_content: false } });
        await fireEvent.click(view.getByRole('button', { name: 'New Booklet' }));
        expect(view.queryByRole('combobox', { name: 'Matching Answer Sheet' })).toBeNull();
        await fireEvent.click(view.getByRole('button', { name: 'Create Booklet' }));
        expect(post).toHaveBeenCalledTimes(1);
        expect(post.mock.calls[0]?.[0]).toBe('/setup/exam-materials/booklets');
        expect(post.mock.calls[0]?.[1]).toMatchObject({
            authoring_mode: 'answer_keys_only',
            is_synthetic: false,
        });
        expect(post.mock.calls[0]?.[1]).not.toHaveProperty('template_version_id');
        const call = post.mock.calls[0];
        if (!call) {
            throw new Error('Booklet creation should submit once.');
        }
        await closeCreatedDialog(call[2], view.unmount);
    });
});
