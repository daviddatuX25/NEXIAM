// @vitest-environment jsdom

import { cleanup, fireEvent, render, waitFor } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { walkthroughCoordinator, walkthroughLaunchBlocked } from '../../resources/js/lib/walkthrough/coordinator';
import {
    resolveSetupConsultationPolicyGuide,
    type SetupConsultationPolicyGuideContext,
} from '../../resources/js/lib/walkthrough/tours/setup-consultation-policy';

const mockRouterPost = vi.fn();
vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return {
        ...actual,
        usePage: () => ({
            component: 'Setup/ConsultationPolicy',
            url: '/setup/consultation-policy?cycle_id=8',
            props: {
                auth: { user: { id: 8, name: 'Guidance Reviewer', office: 'guidance' } },
                flash: {},
                errors: {},
                walkthroughProgress: null,
                academic_cycles: [{ id: 8, label: '2026–2027 · First semester', is_active: true }],
                selected_cycle_id: 8,
                online_consultation_enabled: true,
                policy: { normal_method: 'online', allow_online_exceptions: false, media_ready: true, version: 2 },
            },
        }),
        router: {
            ...(actual.router as Record<string, unknown>),
            on: () => () => {},
            post: (...args: unknown[]) => mockRouterPost(...args),
        },
    };
});

import ConsultationPolicy from '../../resources/js/Pages/Setup/ConsultationPolicy.svelte';

const context: SetupConsultationPolicyGuideContext = {
    onlineEnabled: true,
    hasCycle: true,
    cycleLabel: '2026–2027 · First semester',
    normalMethod: 'online',
    allowOnlineExceptions: false,
    mediaReady: true,
};
const pageProps = {
    academic_cycles: [{ id: 8, label: context.cycleLabel, is_active: true }],
    selected_cycle_id: 8,
    online_consultation_enabled: true,
    policy: {
        normal_method: 'online',
        allow_online_exceptions: false,
        media_ready: true,
        version: 2,
    },
};
const guideText = (state: SetupConsultationPolicyGuideContext) =>
    resolveSetupConsultationPolicyGuide(state).steps.map((step) => step.text).join(' ');
const targets = (state: SetupConsultationPolicyGuideContext) =>
    resolveSetupConsultationPolicyGuide(state).steps.flatMap((step) => step.target ? [step.target] : []);

beforeEach(() => {
    mockRouterPost.mockReset();
    vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockReturnValue({
        x: 0, y: 0, width: 400, height: 100, top: 0, right: 400, bottom: 100, left: 0,
        toJSON: () => ({}),
    });
    vi.stubGlobal('matchMedia', vi.fn(() => ({
        matches: true,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
    })));
});
afterEach(() => {
    cleanup();
    walkthroughCoordinator.cancelActiveSession();
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
});

describe('consultation policy guide', () => {
    it('keeps disabled online consultation text-only without suggesting an override', () => {
        const state = { ...context, onlineEnabled: false };
        expect(guideText(state)).toContain('Online consultation is disabled');
        expect(guideText(state)).toContain('does not enable the deployment feature');
        expect(targets(state)).toEqual([]);
    });

    it('keeps a missing cycle text-only rather than describing editable policy', () => {
        const state = { ...context, hasCycle: false, cycleLabel: null };
        expect(guideText(state)).toContain('Create an academic cycle');
        expect(guideText(state)).toContain('no cycle-specific policy to configure');
        expect(targets(state)).toEqual([]);
    });

    it('describes the selected cycle and online default without treating it as an encounter start', () => {
        const text = guideText(context);
        expect(text).toContain(context.cycleLabel);
        expect(text).toContain('Online is the normal method');
        expect(text).toContain('staff must explicitly start each individual online encounter');
        expect(text).toContain('never converts existing bookings or changes results');
        expect(text).toContain('does not save policy or start an encounter');
        expect(targets(context)).toEqual([
            { dataTour: 'setup-consultation-policy-cycle' },
            { dataTour: 'setup-consultation-policy-method' },
            { dataTour: 'setup-consultation-policy-summary' },
        ]);
    });

    it.each([false, true])('explains face-to-face with online exceptions set to %s', (allowOnlineExceptions) => {
        const text = guideText({ ...context, normalMethod: 'f2f', allowOnlineExceptions });
        expect(text).toContain('Face-to-face is the normal method');
        expect(text).toContain(allowOnlineExceptions
            ? 'Online exceptions are allowed'
            : 'Online exceptions are not allowed');
        expect(text).toContain('Allow online exceptions');
        expect(text).toContain('individual online encounter');
        expect(text).toContain('never converts existing bookings or changes results');
    });

    it('does not present an irrelevant online exception flag as active under Online', () => {
        const text = guideText({ ...context, allowOnlineExceptions: true });
        expect(text).toContain('exception checkbox applies only to face-to-face');
        expect(text).not.toContain('Online exceptions are allowed');
    });

    it.each(['online', 'f2f'] as const)('separates unavailable media from editable %s policy', (normalMethod) => {
        const state = { ...context, normalMethod, allowOnlineExceptions: true, mediaReady: false };
        const text = guideText(state);
        expect(text).toContain('Online media is temporarily unavailable');
        expect(text).toContain('Face-to-face consultation remains available');
        expect(text).toContain('Policy editing remains available');
        expect(text).toContain('does not make media ready');
        expect(targets(state)).toEqual([
            { dataTour: 'setup-consultation-policy-cycle' },
            { dataTour: 'setup-consultation-policy-method' },
            { dataTour: 'setup-consultation-policy-summary' },
        ]);
    });

    it.each([{ dirty: true }, { saving: true }])('suppresses every guide target while work is pending: %o', (pending) => {
        const state = { ...context, ...pending };
        expect(targets(state)).toEqual([]);
        expect(guideText(state)).toContain(pending.saving ? 'save is in progress' : 'unsaved changes');
    });
});

describe('consultation policy walkthrough safety markers', () => {
    it('targets exactly one non-editable heading outside the form on a clean selected cycle', () => {
        const view = render(ConsultationPolicy, pageProps);
        const headings = view.container.querySelectorAll('[data-tour="setup-consultation-policy-method"]');
        expect(headings).toHaveLength(1);
        expect(headings[0].tagName).toBe('H2');
        expect(headings[0].textContent).toBe('Consultation method');
        expect(headings[0].closest('form, input, select, textarea, button, label, [contenteditable="true"]')).toBeNull();
        expect(walkthroughLaunchBlocked()).toBe(false);
        expect(mockRouterPost).not.toHaveBeenCalled();
    });

    it('keeps media-unavailable policy guidance on the same safe heading', () => {
        const view = render(ConsultationPolicy, {
            ...pageProps,
            policy: { ...pageProps.policy, media_ready: false },
        });
        expect(view.container.querySelectorAll('[data-tour="setup-consultation-policy-method"]')).toHaveLength(1);
        expect(walkthroughLaunchBlocked()).toBe(false);
    });

    it.each([
        { online_consultation_enabled: false },
        { academic_cycles: [], selected_cycle_id: null, policy: null },
        { selected_cycle_id: null },
        { selected_cycle_id: 999 },
    ])('suppresses the heading target when the feature or selected cycle is absent: %o', (unavailable) => {
        const view = render(ConsultationPolicy, { ...pageProps, ...unavailable });
        expect(view.container.querySelector('[data-tour="setup-consultation-policy-method"]')).toBeNull();
    });

    it('blocks manual Show Me after edits even when focus leaves the controls, and unblocks a reverted draft', async () => {
        const view = render(ConsultationPolicy, pageProps);
        await fireEvent.click(view.getByRole('radio', { name: /Face-to-face/ }));
        (document.activeElement as HTMLElement).blur();
        expect(view.container.querySelector('form')?.getAttribute('data-walkthrough-dirty')).toBe('true');
        expect(view.container.querySelector('[data-tour="setup-consultation-policy-method"]')).toBeNull();
        expect(walkthroughLaunchBlocked()).toBe(true);

        await fireEvent.click(view.getByRole('radio', { name: /Online is the default/ }));
        (document.activeElement as HTMLElement).blur();
        expect(view.container.querySelector('form')?.getAttribute('data-walkthrough-dirty')).toBe('false');
        expect(walkthroughLaunchBlocked()).toBe(false);
    });

    it('uses the same guard for face-to-face exception edits', async () => {
        const view = render(ConsultationPolicy, {
            ...pageProps,
            policy: { ...pageProps.policy, normal_method: 'f2f' },
        });
        expect(walkthroughLaunchBlocked()).toBe(false);
        await fireEvent.click(view.getByRole('checkbox', { name: /Allow online exceptions/ }));
        (document.activeElement as HTMLElement).blur();
        expect(view.container.querySelector('[data-tour="setup-consultation-policy-method"]')).toBeNull();
        expect(walkthroughLaunchBlocked()).toBe(true);
    });

    it('blocks manual Show Me while even a clean policy save is pending', async () => {
        const view = render(ConsultationPolicy, pageProps);
        await fireEvent.click(view.getByRole('button', { name: 'Save', exact: true }));
        (document.activeElement as HTMLElement).blur();
        expect(mockRouterPost).toHaveBeenCalledTimes(1);
        expect(view.container.querySelector('form')?.getAttribute('data-walkthrough-dirty')).toBe('true');
        expect(view.container.querySelector('[data-tour="setup-consultation-policy-method"]')).toBeNull();
        expect(walkthroughLaunchBlocked()).toBe(true);

        mockRouterPost.mock.calls[0][2].onFinish();
        await waitFor(() => expect(view.container.querySelector('form')?.getAttribute('data-walkthrough-dirty')).toBe('false'));
        expect(walkthroughLaunchBlocked()).toBe(false);
    });
    it('opens the cycle-specific consultation guide from the page header replay', async () => {
        const view = render(ConsultationPolicy, pageProps);
        const replay = await view.findByRole('button', { name: 'Xiam Guide & Tour' });

        await fireEvent.click(replay);
        const panel = await view.findByRole('region', { name: 'Xiam walkthrough' });

        expect(panel.textContent).toContain(context.cycleLabel);
    });
});
