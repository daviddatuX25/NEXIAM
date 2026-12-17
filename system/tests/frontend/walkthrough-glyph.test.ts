// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';
import {
    walkthroughCoordinator,
    type WalkthroughProgressEnvelope,
} from '../../resources/js/lib/walkthrough/coordinator';

const mockedPage = vi.hoisted(() => ({
    component: 'Applicant/ReleaseDay',
    url: '/applicant/release-day',
    props: {
        walkthroughProgress: null as WalkthroughProgressEnvelope | null,
    },
}));

vi.mock('@inertiajs/svelte', () => ({
    usePage: () => mockedPage,
}));

import TourTriggerGlyph from '../../resources/js/Components/kit/Walkthrough/TourTriggerGlyph.svelte';

afterEach(() => {
    cleanup();
    mockedPage.props.walkthroughProgress = null;
});

it('registers one reachable contextual trigger despite synchronous coordinator notifications', () => {
    mockedPage.props.walkthroughProgress = {
        scope: {
            accountId: 'glyph-account',
            institutionId: 'glyph-institution',
            workspaceId: null,
            surface: 'applicant',
            key: 'glyph-registration-scope',
        },
        records: [],
        persistenceAvailable: false,
    };

    const bounds = vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockReturnValue({
        x: 0,
        y: 0,
        width: 80,
        height: 32,
        top: 0,
        right: 80,
        bottom: 32,
        left: 0,
        toJSON: () => ({}),
    } as DOMRect);
    const openGuide = vi.fn();

    try {
        render(TourTriggerGlyph, {
            props: {
                tourKey: 'page:Applicant/ReleaseDay',
                onclick: openGuide,
            },
        });

        const button = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
        const trigger = walkthroughCoordinator.matchingTrigger(
            'page:Applicant/ReleaseDay',
            'Applicant/ReleaseDay',
            '/applicant/release-day',
        );

        expect(trigger).not.toBeNull();
        expect(trigger?.element).toBe(button);
        trigger?.open();
        expect(openGuide).toHaveBeenCalledTimes(1);
    } finally {
        bounds.mockRestore();
    }
});
it('keeps the question-mark guide visible and replayable with Off on a completed page', async () => {
    const pageKey = 'page:Applicant/ReleaseDay';
    const completed = {
        pageKey,
        revision: 1,
        cursor: 'release-instructions',
        disposition: 'completed' as const,
        updatedAt: Date.now(),
    };
    mockedPage.props.walkthroughProgress = {
        scope: {
            accountId: 'glyph-off-account',
            institutionId: 'glyph-off-institution',
            workspaceId: null,
            surface: 'applicant',
            key: 'glyph-off-scope',
        },
        records: [completed],
        persistenceAvailable: false,
    };
    walkthroughCoordinator.configure(mockedPage.props.walkthroughProgress);
    walkthroughCoordinator.setCurrentPage(pageKey, 1);
    walkthroughCoordinator.setPlaybackMode('off');
    const openGuide = vi.fn();

    render(TourTriggerGlyph, {
        props: {
            tourKey: pageKey,
            onclick: openGuide,
        },
    });
    const button = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
    expect(screen.queryByRole('button', { name: 'Xiam Guide & Tour' })).toBe(button);
    await fireEvent.click(button);

    expect(openGuide).toHaveBeenCalledTimes(1);
    expect(walkthroughCoordinator.activeForTour(pageKey)?.kind).toBe('manual-replay');
    expect(walkthroughCoordinator.progress(pageKey, 1)?.disposition).toBe('completed');

    walkthroughCoordinator.interrupt(pageKey, 'manual-replay-step');
    walkthroughCoordinator.setPlaybackMode('on');
});

it('shows the delayed walkthrough prompt tooltip and dismisses it persistently', async () => {
    vi.useFakeTimers();
    sessionStorage.clear();
    const pageKey = 'home';
    mockedPage.component = 'Home';
    mockedPage.url = '/';
    mockedPage.props.walkthroughProgress = {
        scope: {
            accountId: 'glyph-prompt-account',
            institutionId: 'glyph-prompt-institution',
            workspaceId: null,
            surface: 'public',
            key: 'glyph-prompt-scope',
        },
        records: [],
        persistenceAvailable: false,
    };
    walkthroughCoordinator.configure(mockedPage.props.walkthroughProgress);
    walkthroughCoordinator.setCurrentPage(pageKey, 1);
    const openGuide = vi.fn();

    try {
        render(TourTriggerGlyph, {
            props: {
                tourKey: pageKey,
                promptText: 'Need a walkthrough guide? Click me!',
                promptDelayMs: 2500,
                onclick: openGuide,
            },
        });

        expect(screen.queryByRole('button', { name: 'Need a walkthrough guide? Click me!' })).toBeNull();

        await vi.advanceTimersByTimeAsync(2550);
        const tipBtn = screen.getByRole('button', { name: 'Need a walkthrough guide? Click me!' });
        expect(tipBtn).toBeTruthy();

        const dismissBtn = screen.getByRole('button', { name: 'Dismiss walkthrough tip' });
        await fireEvent.click(dismissBtn);
        expect(screen.queryByRole('button', { name: 'Need a walkthrough guide? Click me!' })).toBeNull();
        expect(
            sessionStorage.getItem('nexiam:walkthrough:prompt:page:Home') ??
                sessionStorage.getItem('nexiam:walkthrough:prompt:tour:home'),
        ).toBe('dismissed');

        cleanup();
        render(TourTriggerGlyph, {
            props: {
                tourKey: pageKey,
                promptText: 'Need a walkthrough guide? Click me!',
                promptDelayMs: 1200,
                onclick: openGuide,
            },
        });
        await vi.advanceTimersByTimeAsync(1250);
        expect(screen.queryByRole('button', { name: 'Need a walkthrough guide? Click me!' })).toBeNull();

        cleanup();
        sessionStorage.clear();

        render(TourTriggerGlyph, {
            props: {
                tourKey: pageKey,
                promptText: 'Need a walkthrough guide? Click me!',
                promptDelayMs: 1200,
                onclick: openGuide,
            },
        });
        await vi.advanceTimersByTimeAsync(1250);
        await fireEvent.click(screen.getByRole('button', { name: 'Need a walkthrough guide? Click me!' }));
        expect(openGuide).toHaveBeenCalledTimes(1);
        expect(screen.queryByRole('button', { name: 'Need a walkthrough guide? Click me!' })).toBeNull();
    } finally {
        vi.useRealTimers();
    }
});
