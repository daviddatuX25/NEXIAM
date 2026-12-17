// @vitest-environment jsdom
import { cleanup, render } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type * as Inertia from '@inertiajs/svelte';
import AnnouncementTicker from '../../resources/js/Components/public/AnnouncementTicker.svelte';

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<typeof Inertia>();
    return {
        ...actual,
        usePage: () => ({
            url: '/',
            props: {
                auth: { user: null },
            },
        }),
    };
});

describe('AnnouncementTicker Option A whisper bar', () => {
    beforeEach(() => {
        window.matchMedia = vi.fn().mockImplementation((query: string) => ({
            matches: false,
            media: query,
            onchange: null,
            addListener: vi.fn(),
            removeListener: vi.fn(),
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
            dispatchEvent: vi.fn(),
        }));
        vi.stubGlobal(
            'ResizeObserver',
            class {
                observe() {}
                unobserve() {}
                disconnect() {}
            },
        );
    });

    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
        vi.restoreAllMocks();
    });

    it('renders nothing when alerts are empty and omits open-intake or badge clutter when notices exist', () => {
        const emptyView = render(AnnouncementTicker, {
            props: {
                alerts: [],
            },
        });
        expect(emptyView.queryByRole('region', { name: 'Public notices' })).toBeNull();
        emptyView.unmount();

        const noticeView = render(AnnouncementTicker, {
            props: {
                alerts: [
                    {
                        id: 'notice-1',
                        title: 'About this project',
                        priority: 'normal',
                        is_featured: true,
                        source_tag: 'Admin Office',
                        href: '/announcements/notice-1',
                    },
                ],
            },
        });

        expect(noticeView.getByRole('link', { name: /About this project/i })).toBeTruthy();
        const allNoticeLinks = noticeView.getAllByRole('link', {
            name: /About this project/i,
            hidden: true,
        });
        expect(allNoticeLinks.length).toBeGreaterThanOrEqual(2);
        for (const anchor of allNoticeLinks) {
            expect(anchor.getAttribute('href')).toContain('/announcements/notice-1');
        }
        expect(noticeView.container.querySelector('[inert]')).toBeNull();
        expect(noticeView.getAllByText(/Admin Office/).length).toBeGreaterThan(0);
        expect(noticeView.queryByRole('link', { name: /All notices/i })).toBeNull();
        expect(noticeView.queryByText(/Applications.*are now open/i)).toBeNull();
        expect(noticeView.queryByText('Notices')).toBeNull();
        expect(noticeView.queryByText('Featured')).toBeNull();
    });
});
