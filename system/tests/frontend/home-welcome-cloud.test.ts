// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { tick } from 'svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import HomeWelcomeCloud from '../../resources/js/Components/kit/Walkthrough/HomeWelcomeCloud.svelte';
import {
    ADMISSION_TUTORIAL_VIDEO_SRC,
    ADMISSION_TUTORIAL_YOUTUBE_ID,
} from '../../resources/js/lib/public-media';

describe('HomeWelcomeCloud first-visit centered admission video popup', () => {
    let playSpy: ReturnType<typeof vi.spyOn>;
    let pauseSpy: ReturnType<typeof vi.spyOn>;

    beforeEach(() => {
        localStorage.clear();
        sessionStorage.clear();
        (
            window as unknown as {
                __nexiamSplashActive?: boolean;
                __nexiamSplashDismissed?: boolean;
            }
        ).__nexiamSplashActive = false;
        (
            window as unknown as {
                __nexiamSplashActive?: boolean;
                __nexiamSplashDismissed?: boolean;
            }
        ).__nexiamSplashDismissed = true;
        playSpy = vi
            .spyOn(HTMLMediaElement.prototype, 'play')
            .mockImplementation(() => Promise.resolve());
        pauseSpy = vi
            .spyOn(HTMLMediaElement.prototype, 'pause')
            .mockImplementation(() => {});
    });

    afterEach(() => {
        cleanup();
        vi.restoreAllMocks();
        vi.useRealTimers();
    });

    it('waits for splash dismissal, embeds YouTube tutorial primary with fallback to server MP4, handles sound toggle, and remembers dismissal', async () => {
        vi.useFakeTimers();
        (
            window as unknown as {
                __nexiamSplashActive?: boolean;
                __nexiamSplashDismissed?: boolean;
            }
        ).__nexiamSplashActive = true;
        (
            window as unknown as {
                __nexiamSplashActive?: boolean;
                __nexiamSplashDismissed?: boolean;
            }
        ).__nexiamSplashDismissed = false;
        const onStartTour = vi.fn();

        const view = render(HomeWelcomeCloud, {
            props: {
                enabled: true,
                delayAfterSplashMs: 120,
                onStartTour,
            },
        });

        expect(screen.queryByRole('dialog')).toBeNull();

        window.dispatchEvent(new CustomEvent('nexiam:splash-dismissed'));
        await vi.advanceTimersByTimeAsync(150);
        await tick();
        await Promise.resolve();
        await tick();

        expect(screen.getByRole('dialog')).toBeTruthy();

        const iframe = view.container.querySelector('iframe');
        expect(iframe).toBeTruthy();
        expect(iframe?.getAttribute('src')).toContain(
            `youtube-nocookie.com/embed/${ADMISSION_TUTORIAL_YOUTUBE_ID}`,
        );
        expect(iframe?.getAttribute('src')).toContain('autoplay=1');
        expect(iframe?.getAttribute('src')).toContain('mute=1');

        const unmuteBtn = screen.getByRole('button', {
            name: /Tap for sound/i,
        });
        expect(unmuteBtn).toBeTruthy();
        await fireEvent.click(unmuteBtn);
        expect(
            screen.queryByRole('button', { name: /Tap for sound/i }),
        ).toBeNull();

        // Switching to server backup video loads the local MP4 cleanly
        await fireEvent.click(
            screen.getByRole('button', {
                name: /Not loading\? Play server backup copy/i,
            }),
        );
        await tick();
        const video = view.container.querySelector('video');
        expect(video).toBeTruthy();
        expect(video?.getAttribute('src')).toBe(ADMISSION_TUTORIAL_VIDEO_SRC);
        expect(playSpy).toHaveBeenCalled();

        await fireEvent.click(
            screen.getByRole('button', { name: /Continue to homepage/i }),
        );
        expect(pauseSpy).toHaveBeenCalled();
        expect(localStorage.getItem('nexiam:home-welcome-cloud:v1')).toBe(
            'seen',
        );
        expect(screen.queryByRole('dialog')).toBeNull();

        cleanup();
        render(HomeWelcomeCloud, {
            props: {
                enabled: true,
                delayAfterSplashMs: 120,
                onStartTour,
            },
        });
        await vi.advanceTimersByTimeAsync(2000);
        expect(screen.queryByRole('dialog')).toBeNull();
    });
});
