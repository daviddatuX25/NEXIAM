// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { tick } from 'svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import XiamNpcDialog from '../../resources/js/Components/kit/Walkthrough/XiamNpcDialog.svelte';
import {
    pickWebSpeechVoice,
    resolveCachedVoiceUrl,
    resolveServerVoiceUrl,
    sha256Hex,
    voiceCacheKey,
} from '../../resources/js/lib/walkthrough/voice';
import { walkthroughCoordinator } from '../../resources/js/lib/walkthrough/coordinator';
import voiceManifest from '../../resources/js/lib/walkthrough/voice-manifest.json';
import type { TourDefinition } from '../../resources/js/lib/walkthrough/types';

vi.mock('@inertiajs/svelte', () => ({
    usePage: () => ({
        component: 'Applicant/Home',
        url: '/applicant/home',
        props: {},
    }),
}));

describe('Xiam voice cache and real-time fallback', () => {
    const speakSpy = vi.fn();
    const cancelSpy = vi.fn();
    const audioPlaySpy = vi.fn(() => Promise.resolve());
    const audioPauseSpy = vi.fn();
    let audioInstances: Array<{ src: string; onended: (() => void) | null; onerror: (() => void) | null }> = [];

    beforeEach(() => {
        audioInstances = [];
        speakSpy.mockReset();
        cancelSpy.mockReset();
        audioPlaySpy.mockClear();
        audioPauseSpy.mockClear();
        sessionStorage.clear();
        localStorage.clear();
        walkthroughCoordinator.setVoiceMode('on');

        window.matchMedia = vi.fn().mockReturnValue({
            matches: false,
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
        });

        vi.stubGlobal(
            'Audio',
            vi.fn(function (this: { src: string; play: typeof audioPlaySpy; pause: typeof audioPauseSpy; onended: (() => void) | null; onerror: (() => void) | null }, src: string) {
                this.src = src;
                this.play = audioPlaySpy;
                this.pause = audioPauseSpy;
                this.onended = null;
                this.onerror = null;
                audioInstances.push(this);
            }),
        );

        vi.stubGlobal(
            'SpeechSynthesisUtterance',
            vi.fn(function (this: { text: string; voice: unknown; lang: string }, text: string) {
                this.text = text;
                this.voice = null;
                this.lang = '';
            }),
        );

        Object.defineProperty(window, 'speechSynthesis', {
            configurable: true,
            value: {
                getVoices: () => [
                    { lang: 'en-PH', localService: false, name: 'Microsoft Rosa Neural' } as SpeechSynthesisVoice,
                ],
                speak: speakSpy,
                cancel: cancelSpy,
                addEventListener: vi.fn(),
                removeEventListener: vi.fn(),
            },
        });
    });

    afterEach(() => {
        cleanup();
        vi.unstubAllGlobals();
    });

    it('produces deterministic SHA-256 voice cache keys matching standard vectors', () => {
        expect(sha256Hex('abc')).toBe('ba7816bf8f01cfea414140de5dae2223b00361a396177a9cb410ff61f20015ad');
        expect(voiceCacheKey('en-PH', '  Welcome   to NEXIAM  ')).toBe(
            voiceCacheKey('en', 'Welcome to NEXIAM'),
        );
    });

    it('prefers local voices first and relaxes localService when only neural OS voices exist', () => {
        const cloudEn = { lang: 'en-US', localService: false } as SpeechSynthesisVoice;
        const localEn = { lang: 'en-US', localService: true } as SpeechSynthesisVoice;
        const tagalogCloud = { lang: 'fil-PH', localService: false } as SpeechSynthesisVoice;

        expect(pickWebSpeechVoice([cloudEn], 'en')).toBe(cloudEn);
        expect(pickWebSpeechVoice([cloudEn, localEn], 'en')).toBe(localEn);
        expect(pickWebSpeechVoice([cloudEn, tagalogCloud], 'fil-PH')).toBe(tagalogCloud);
    });

    it('auto-plays server Edge TTS audio for dynamic steps on open and falls back to Web Speech only when audio fails', async () => {
        const entries = Object.entries(voiceManifest.en as Record<string, string>);
        expect(entries.length).toBeGreaterThan(0);

        const dynamicPhrase = 'Welcome Juan Dela Cruz, your reference code AP-2026-99999 is ready.';
        expect(resolveCachedVoiceUrl(dynamicPhrase)).toBeNull();
        expect(resolveServerVoiceUrl(dynamicPhrase)).toContain('/walkthrough/voice?locale=en&text=');

        const dynamicTour: TourDefinition = {
            id: 'voice-fallback-test',
            title: 'Voice Fallback Test',
            revision: 1,
            start: 'step-dynamic',
            steps: [
                {
                    id: 'step-dynamic',
                    title: 'Personalized step',
                    text: dynamicPhrase,
                    speechMode: 'instant',
                    advance: { kind: 'next', destination: { kind: 'complete' } },
                },
            ],
        };

        render(XiamNpcDialog, {
            props: {
                tourKey: 'voice-fallback-test',
                definition: dynamicTour,
                open: true,
            },
        });
        await tick();

        expect(audioPlaySpy).toHaveBeenCalledTimes(1);
        expect(audioInstances.at(-1)?.src).toContain('/walkthrough/voice?');

        // Simulate audio element failure on offline device: falls back to local Web Speech voice
        audioInstances.at(-1)?.onerror?.();
        expect(speakSpy).toHaveBeenCalledTimes(1);

        // Icon toggle mutes voice cleanly (no word labels) and cancels Web Speech fallback
        const muteBtn = screen.getByRole('button', { name: 'Mute Xiam voice' });
        expect(muteBtn.textContent?.trim()).toBe('');
        await fireEvent.click(muteBtn);
        expect(cancelSpy).toHaveBeenCalledTimes(1);
        expect(screen.getByRole('button', { name: 'Enable Xiam voice' })).toBeTruthy();
    });

    it('auto-plays server-cached manifest audio by default on open & next step and toggles via icon', async () => {
        const entries = Object.entries(voiceManifest.en as Record<string, string>);
        expect(entries.length).toBeGreaterThan(0);

        const [hash, expectedUrl] = entries[0];
        expect(voiceManifest.en[hash as keyof typeof voiceManifest.en]).toBe(expectedUrl);

        render(XiamNpcDialog, {
            props: {
                tourKey: 'applicant-portal',
                definition: undefined,
                open: true,
            },
        });
        await tick();

        expect(audioPlaySpy).toHaveBeenCalledTimes(1);
        expect(speakSpy).not.toHaveBeenCalled();

        // Advance to step 2 -> automatically narrates step 2 too
        await fireEvent.click(screen.getByRole('button', { name: 'Next Step' }));
        await tick();
        expect(audioPlaySpy).toHaveBeenCalledTimes(2);

        const muteBtn = screen.getByRole('button', { name: 'Mute Xiam voice' });
        await fireEvent.click(muteBtn);
        expect(audioPauseSpy).toHaveBeenCalled();
        expect(screen.getByRole('button', { name: 'Enable Xiam voice' })).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: 'Enable Xiam voice' }));
        expect(audioPlaySpy).toHaveBeenCalledTimes(3);

        // Switch walkthrough language between ENG (default) and FIL (modern Taglish), placed inline beside Read mode
        const readModeBtn = screen.getByRole('button', { name: 'Read mode' });
        const languageGroup = screen.getByRole('group', { name: 'Walkthrough language' });
        expect(languageGroup.parentElement).toBe(readModeBtn.parentElement);
        expect(audioInstances.at(-1)?.preload).toBe('auto');

        const engBtn = screen.getByRole('button', { name: 'ENG' });
        const filBtn = screen.getByRole('button', { name: 'FIL' });
        expect(engBtn.getAttribute('aria-pressed')).toBe('true');
        expect(filBtn.getAttribute('aria-pressed')).toBe('false');

        await fireEvent.click(filBtn);
        await tick();
        expect(filBtn.getAttribute('aria-pressed')).toBe('true');
        expect(engBtn.getAttribute('aria-pressed')).toBe('false');
        expect(walkthroughCoordinator.getWalkthroughLocale()).toBe('fil');
        expect(audioPlaySpy).toHaveBeenCalledTimes(4);
    });
});
