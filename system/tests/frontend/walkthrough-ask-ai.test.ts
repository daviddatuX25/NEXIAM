// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { resolveTour } from '../../resources/js/lib/walkthrough/resolver';
import { getTour } from '../../resources/js/lib/walkthrough/tours';
import type { TourDefinition } from '../../resources/js/lib/walkthrough/types';

const mocks = vi.hoisted(() => ({
    page: {
        component: undefined as string | undefined,
        url: undefined as string | undefined,
        props: {
            auth: { user: null as Record<string, unknown> | null },
            xiam: null as Record<string, unknown> | null,
        },
    },
}));

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return {
        ...actual,
        usePage: () => mocks.page,
    };
});

import XiamNpcDialog from '../../resources/js/Components/kit/Walkthrough/XiamNpcDialog.svelte';
import TourTriggerGlyph from '../../resources/js/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
import { walkthroughCoordinator } from '../../resources/js/lib/walkthrough/coordinator';

describe('Walkthrough "Ask Xiam AI" conditional display', () => {
    afterEach(() => {
        cleanup();
        mocks.page.component = undefined;
        mocks.page.url = undefined;
    });

    beforeEach(() => {
        window.matchMedia = vi.fn().mockReturnValue({
            matches: false,
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
        });
        mocks.page.props.auth.user = null;
        mocks.page.props.xiam = null;
        mocks.page.component = undefined;
        mocks.page.url = undefined;
    });
    describe('Tour and Step definitions', () => {
        it('resolves allowAskAi from tour definition to resolved tour and steps', () => {
            const def: TourDefinition = {
                id: 'test-public-tour',
                revision: 1,
                title: 'Test Public Tour',
                start: 'step-1',
                allowAskAi: false,
                steps: [
                    {
                        id: 'step-1',
                        title: 'Step 1',
                        text: 'Hello world',
                        advance: {
                            kind: 'next',
                            destination: { kind: 'complete' },
                        },
                    },
                    {
                        id: 'step-2',
                        title: 'Step 2 with override',
                        text: 'Hello again',
                        allowAskAi: true,
                        advance: {
                            kind: 'next',
                            destination: { kind: 'complete' },
                        },
                    },
                ],
            };

            const resolved = resolveTour(def);
            expect(resolved.allowAskAi).toBe(false);
            expect(resolved.steps[0].allowAskAi).toBe(false);
            expect(resolved.steps[1].allowAskAi).toBe(true);
        });

        it('marks public application tours with allowAskAi = false', () => {
            const applyTour = getTour('applicant-apply-guide');
            expect(applyTour).not.toBeNull();
            expect(applyTour!.allowAskAi).toBe(false);

            const safetyTour = getTour('applicant-access-key-safety');
            expect(safetyTour).not.toBeNull();
            expect(safetyTour!.allowAskAi).toBe(false);
        });
    });

    describe('XiamNpcDialog component', () => {
        it('shows the real replay icon reminder once for the current scope', async () => {
            window.localStorage.clear();
            window.sessionStorage.clear();
            mocks.page.component = 'Setup/Index';
            mocks.page.url = '/setup';

            const trigger = render(TourTriggerGlyph, {
                tourKey: 'setup-readiness-hub',
                label: 'Show Me: Setup Readiness Guide',
                location: 'beside the page heading',
                onclick: vi.fn(),
            });
            const button = screen.getByRole('button', {
                name: 'Show Me: Setup Readiness Guide',
            });
            Object.defineProperty(button, 'getBoundingClientRect', {
                configurable: true,
                value: () => new DOMRect(0, 0, 24, 24),
            });

            const first = render(XiamNpcDialog, {
                tourKey: 'setup-readiness-hub',
                pageKey: 'page:Setup/Index',
                open: true,
            });

            expect(
                await screen.findByText(
                    'To replay this guide, choose “Show Me: Setup Readiness Guide” (the question-mark icon) beside the page heading.',
                ),
            ).toBeTruthy();
            await waitFor(() =>
                expect(walkthroughCoordinator.replayReminderSeen()).toBe(true),
            );

            await fireEvent.click(screen.getByRole('button', { name: 'Skip Tour' }));
            await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
            trigger.unmount();
        });

        it('opens in Show Me and keeps the current explanation and focus when switching modes', async () => {
            render(XiamNpcDialog, { tourKey: 'applicant-exam-schedule', open: true });
            const toggle = screen.getByRole('button', { name: 'Read mode' });
            await fireEvent.click(screen.getByRole('button', { name: 'Next Step' }));
            const heading = screen.getByRole('heading', { name: 'How Exam Booking Works' });
            toggle.focus();
            await fireEvent.click(toggle);
            expect(screen.getByRole('dialog').getAttribute('aria-modal')).toBe('true');
            expect(screen.getByRole('heading', { name: 'How Exam Booking Works' })).toBe(heading);
            expect(document.activeElement).toBe(toggle);
            await fireEvent.click(toggle);
            expect(screen.queryByRole('dialog')).toBeNull();
            expect(screen.getByRole('heading', { name: 'How Exam Booking Works' })).toBe(heading);
        });

        it('reads only through a local voice and stops on a step change', async () => {
            const spoken: { text: string; voice?: { name: string } }[] = [];
            const synthesis = Object.assign(new EventTarget(), {
                getVoices: () => [{ name: 'remote', lang: 'en-PH', localService: false }, { name: 'local', lang: 'en-US', localService: true }],
                speak: (speech: (typeof spoken)[number]) => { spoken.push(speech); },
                cancel: vi.fn(),
            });
            vi.stubGlobal('Audio', undefined);
            vi.stubGlobal('speechSynthesis', synthesis);
            vi.stubGlobal('SpeechSynthesisUtterance', class {
                constructor(public text: string) {}
            });
            try {
                render(XiamNpcDialog, { tourKey: 'applicant-exam-schedule', open: true });
                expect(spoken).toHaveLength(1);
                expect(spoken[0].voice?.name).toBe('local');
                expect(spoken[0].text).toMatch(/Kuya Xiam/);
                await fireEvent.click(screen.getByRole('button', { name: 'Read mode' }));
                expect(screen.getByRole('button', { name: 'Mute Xiam voice' })).toBeTruthy();
                await fireEvent.click(screen.getByRole('button', { name: 'Next Step' }));
                expect(synthesis.cancel).toHaveBeenCalledOnce();
                expect(screen.getByRole('button', { name: 'Mute Xiam voice' })).toBeTruthy();
                await fireEvent.click(screen.getByRole('button', { name: 'Mute Xiam voice' }));
                expect(screen.getByRole('button', { name: 'Enable Xiam voice' })).toBeTruthy();
            } finally {
                cleanup();
                vi.unstubAllGlobals();
            }
        });

        it('does NOT render "Ask Xiam AI" button on public/guest sites when user is unauthenticated', () => {
            mocks.page.props.auth.user = null;
            mocks.page.props.xiam = null;

            render(XiamNpcDialog, {
                tourKey: 'staff-operations-dashboard',
                open: true,
            });

            expect(screen.getByText('Skip Tour')).toBeTruthy();
            expect(screen.queryByText('Ask Xiam AI')).toBeNull();
        });

        it('does NOT render "Ask Xiam AI" button on public tours even if authenticated', () => {
            mocks.page.props.auth.user = { id: 1, name: 'Staff User' };
            mocks.page.props.xiam = {
                contract_version: '2',
                availability: 'assistant_active',
            };

            render(XiamNpcDialog, {
                tourKey: 'applicant-apply-guide',
                open: true,
            });

            expect(screen.getByText('Skip Tour')).toBeTruthy();
            expect(screen.queryByText('Ask Xiam AI')).toBeNull();
        });

        it('renders "Ask Xiam AI" button on authenticated staff pages with active Xiam session', () => {
            mocks.page.props.auth.user = { id: 1, name: 'Staff User' };
            mocks.page.props.xiam = {
                contract_version: '2',
                availability: 'assistant_active',
            };

            render(XiamNpcDialog, {
                tourKey: 'staff-operations-dashboard',
                open: true,
            });

            expect(screen.getByText('Skip Tour')).toBeTruthy();
            expect(screen.getByText('Ask Xiam AI')).toBeTruthy();
        });

        it('respects explicit canAskAi={false} prop override even if authenticated with active Xiam', () => {
            mocks.page.props.auth.user = { id: 1, name: 'Staff User' };
            mocks.page.props.xiam = {
                contract_version: '2',
                availability: 'assistant_active',
            };

            render(XiamNpcDialog, {
                tourKey: 'staff-operations-dashboard',
                open: true,
                canAskAi: false,
            });

            expect(screen.getByText('Skip Tour')).toBeTruthy();
            expect(screen.queryByText('Ask Xiam AI')).toBeNull();
        });

        it('respects explicit canAskAi={true} prop override even if unauthenticated', () => {
            mocks.page.props.auth.user = null;
            mocks.page.props.xiam = null;

            render(XiamNpcDialog, {
                tourKey: 'staff-operations-dashboard',
                open: true,
                canAskAi: true,
            });

            expect(screen.getByText('Skip Tour')).toBeTruthy();
            expect(screen.getByText('Ask Xiam AI')).toBeTruthy();
        });
    });
});
