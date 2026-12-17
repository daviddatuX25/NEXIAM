// @vitest-environment jsdom

import { cleanup, fireEvent, render, waitFor } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const mockRouterDelete = vi.fn();
const mockRouterPost = vi.fn();

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    const actualRouter = (actual.router as Record<string, unknown>) ?? {};

    return {
        ...actual,
        usePage: () => ({
            props: {
                auth: {
                    user: { id: 1, name: 'Guidance Counselor', email: 'guidance.counselor@nexiam.test' },
                },
            },
        }),
        router: {
            ...actualRouter,
            delete: (...args: unknown[]) => mockRouterDelete(...args),
            post: (...args: unknown[]) => mockRouterPost(...args),
        },
    };
});

vi.mock('@/lib/toast.js', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return { ...actual, success: vi.fn(), error: vi.fn() };
});
import Booklets from '../../resources/js/Pages/Setup/Booklets.svelte';
import BookletsIndex from '../../resources/js/Pages/Setup/BookletsIndex.svelte';
import { walkthroughLaunchBlocked } from '../../resources/js/lib/walkthrough/coordinator';

function setVisible(element: HTMLElement): void {
    Object.defineProperty(element, 'getBoundingClientRect', {
        configurable: true,
        value: () => ({
            x: 0,
            y: 0,
            top: 0,
            right: 100,
            bottom: 100,
            left: 0,
            width: 100,
            height: 100,
            toJSON: () => ({}),
        }),
    });
}
describe('Booklet lifecycle actions', () => {
    beforeEach(() => {
        mockRouterDelete.mockClear();
        mockRouterPost.mockClear();
    });

    afterEach(() => {
        cleanup();
    });

    it('renders Discard button on draft booklet cards in BookletsIndex and opens confirmation dialog', async () => {
        const { getByRole, getByText } = render(BookletsIndex, {
            booklets: [{
                id: 10,
                name: 'Draft Booklet',
                lifecycle_status: 'draft',
                mode: 'answer_keys_only',
                can_discard: true,
                destroy_url: '/setup/exam-materials/booklets/10',
                url: '/setup/exam-materials/booklets/10',
                aptitude_count: 0,
                sets: [],
            }],
        });

        await fireEvent.click(getByRole('button', { name: 'Discard' }));
        expect(getByText('Discard draft for Draft Booklet?')).toBeTruthy();
        expect(getByRole('button', { name: 'Cancel' })).toBeTruthy();
        await fireEvent.click(getByRole('button', { name: 'Discard draft' }));

        expect(mockRouterDelete).toHaveBeenCalledWith(
            '/setup/exam-materials/booklets/10',
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('renders Archive button on official booklet cards in BookletsIndex and opens confirmation dialog', async () => {
        const { getByRole, getByText } = render(BookletsIndex, {
            booklets: [{
                id: 5,
                name: 'Official Booklet',
                lifecycle_status: 'official',
                mode: 'answer_keys_only',
                can_archive: true,
                archive_url: '/setup/exam-materials/booklets/5/archive',
                url: '/setup/exam-materials/booklets/5',
                aptitude_count: 0,
                sets: [],
            }],
        });

        await fireEvent.click(getByRole('button', { name: 'Archive' }));
        expect(getByText('Archive Official Booklet?')).toBeTruthy();
        expect(getByRole('button', { name: 'Cancel' })).toBeTruthy();
        await fireEvent.click(getByRole('button', { name: 'Archive Booklet' }));

        expect(mockRouterPost).toHaveBeenCalledWith(
            '/setup/exam-materials/booklets/5/archive',
            {},
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('renders Archived Booklets section with Restore button', async () => {
        const { getByRole, getByText } = render(BookletsIndex, {
            booklets: [{
                id: 5,
                name: 'Archived Booklet',
                lifecycle_status: 'archived',
                mode: 'answer_keys_only',
                can_restore: true,
                restore_url: '/setup/exam-materials/booklets/5/restore',
                url: '/setup/exam-materials/booklets/5',
                aptitude_count: 0,
                sets: [],
            }],
        });

        expect(getByText(/Archived Booklets/)).toBeTruthy();
        await fireEvent.click(getByRole('button', { name: 'Restore to Official' }));

        expect(mockRouterPost).toHaveBeenCalledWith(
            '/setup/exam-materials/booklets/5/restore',
            {},
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('renders Discard Draft button in Booklets.svelte workspace when in draft mode', () => {
        const { getByRole } = render(Booklets, {
            selected_booklet_id: 10,
            booklets: [{
                id: 10,
                name: 'Draft Booklet',
                lifecycle_status: 'draft',
                workspace: {
                    version_id: 10,
                    version: 1,
                    mode: 'answer_keys_only',
                    lifecycle_status: 'draft',
                    can_discard: true,
                    destroy_url: '/setup/exam-materials/booklets/10',
                    areas: [],
                    sets: [],
                    items: [],
                },
            }],
        });

        expect(getByRole('button', { name: 'Discard Draft' })).toBeTruthy();
    });
    it('blocks replay while an answer-key edit is unsaved and releases it after save', async () => {
        const view = render(Booklets, {
            selected_booklet_id: 10,
            booklets: [{
                id: 10,
                name: 'Synthetic draft booklet',
                lifecycle_status: 'draft',
                workspace: {
                    version_id: 10,
                    lock_version: 1,
                    mode: 'answer_keys_only',
                    lifecycle_status: 'draft',
                    is_finalized: false,
                    can_discard: true,
                    destroy_url: '/setup/exam-materials/booklets/10',
                    sections: [{ uid: 'section-1', name: 'Verbal', display_order: 1, required_count: 1, option_codes: ['A', 'B'] }],
                    section_items: [{
                        id: 11,
                        name: 'Verbal',
                        items: [{
                            id: 21,
                            booklet_item_uid: 'item-1',
                            booklet_section_uid: 'section-1',
                            local_number: 1,
                            key_required: true,
                            option_tokens: ['A', 'B'],
                        }],
                    }],
                    sets: [{
                        set_code: 'A',
                        items: [{
                            booklet_item_uid: 'item-1',
                            booklet_section_uid: 'section-1',
                            selected_token: '',
                            correct_option_code: '',
                        }],
                    }],
                    required_set_codes: ['A'],
                    items: [],
                },
            }],
        });
        const pageSurface = view.container.querySelector<HTMLElement>('[data-walkthrough-dirty]');

        if (!pageSurface) {
            throw new Error('Expected the Booklet workspace walkthrough guard.');
        }
        setVisible(pageSurface);
        expect(pageSurface.getAttribute('data-walkthrough-dirty')).toBe('false');
        expect(walkthroughLaunchBlocked()).toBe(false);

        await fireEvent.click(view.getByRole('button', { name: 'Item 1: A' }));
        expect(pageSurface.getAttribute('data-walkthrough-dirty')).toBe('true');
        expect(walkthroughLaunchBlocked()).toBe(true);

        await fireEvent.click(view.getByRole('button', { name: 'Save Answer Key' }));
        const callbacks = mockRouterPost.mock.calls[0][2] as { onSuccess?: () => void; onFinish?: () => void };
        callbacks.onSuccess?.();
        callbacks.onFinish?.();
        await waitFor(() => {
            expect(pageSurface.getAttribute('data-walkthrough-dirty')).toBe('false');
        });
        expect(walkthroughLaunchBlocked()).toBe(false);

    });

    it('blocks replay while the alternate-set policy save is in flight', async () => {
        const view = render(BookletsIndex, {
            booklets: [],
            enable_multi_set_booklets: false,
            exam_feature_policy_version: 4,
        });
        const pageSurface = view.container.querySelector<HTMLElement>('[data-walkthrough-dirty]');

        if (!pageSurface) {
            throw new Error('Expected the Booklets index walkthrough guard.');
        }
        setVisible(pageSurface);
        expect(pageSurface.getAttribute('data-walkthrough-dirty')).toBe('false');
        expect(walkthroughLaunchBlocked()).toBe(false);

        const multiSetSwitch = view.getByRole('switch', { name: 'Allow alternate Sets' }) as HTMLInputElement;
        await fireEvent.click(multiSetSwitch);
        multiSetSwitch.blur();

        expect(pageSurface.getAttribute('data-walkthrough-dirty')).toBe('true');
        expect(walkthroughLaunchBlocked()).toBe(true);

        const callbacks = mockRouterPost.mock.calls[0][2] as { onFinish?: () => void };
        callbacks.onFinish?.();
        await waitFor(() => {
            expect(pageSurface.getAttribute('data-walkthrough-dirty')).toBe('false');
        });
        expect(walkthroughLaunchBlocked()).toBe(false);
    });
});
