// @vitest-environment jsdom
import { getContext } from 'svelte';
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', () => ({
    Link: () => null,
    http: { onResponse: () => () => undefined },
    router: { visit: vi.fn() },
    useForm: (initialData: Record<string, unknown>) => {
        const data = { ...initialData };
        return {
            ...data,
            data: () => ({ ...data }),
            errors: {},
            processing: false,
            isDirty: false,
            clearErrors: vi.fn(),
            reset: vi.fn(),
            post: vi.fn(),
            submit: vi.fn(),
            put: vi.fn(),
            patch: vi.fn(),
            delete: vi.fn(),
            transform: () => ({ post: vi.fn() }),
        };
    },
    usePage: () => getContext('walkthrough-test-page'),
}));

vi.mock('@/Layouts/HomeLayout.svelte', () => ({
    default: (
        anchor: Record<string, unknown>,
        { children }: { children?: (anchor: Record<string, unknown>) => unknown },
    ) => children?.(anchor),
}));
vi.mock('@/Components/kit/Xiam/XiamDock.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/Xiam/XiamAvatar.svelte', () => ({ default: () => null }));
vi.mock('@/Components/Wayfinding/WayfindingEventBridge.svelte', () => ({ default: () => null }));
vi.mock('@/Components/ApplicantBirthdateInput.svelte', () => ({ default: () => null }));
vi.mock('@/Components/ApplicantIntakeSuggestionInput.svelte', () => ({ default: () => null }));
vi.mock('@/Components/PhilippineAddressSelector.svelte', () => ({ default: () => null }));
vi.mock('@/Components/PlaceOfBirthSelector.svelte', () => ({ default: () => null }));
vi.mock('@/Components/MaintainedEducationChoice.svelte', () => ({ default: () => null }));
vi.mock('@/Components/PreviousCourseSelect.svelte', () => ({ default: () => null }));
vi.mock('@/Components/SchoolAddressInput.svelte', () => ({ default: () => null }));
vi.mock('@/Components/Admission/AdmissionDocumentUploads.svelte', () => ({ default: () => null }));
vi.mock('@/lib/staff-account-generation', () => ({
    createStaffGenerationLifecycle: () => ({
        update: () => undefined,
        updateFromInertiaResponse: () => undefined,
        dispose: () => undefined,
    }),
    installStaffGenerationGuard: () => () => undefined,
}));

import { tick } from 'svelte';
import ApplyWalkthroughLaunchHarness from './ApplyWalkthroughLaunchHarness.svelte';
import {
    walkthroughCoordinator,
    walkthroughDialogActive,
    walkthroughLaunchBlocked,
} from '../../resources/js/lib/walkthrough/coordinator';

const openBaseProps = {
    page_state: 'ready',
    institution: { id: 1, name: 'ISPSC Tagudin' },
    cycle: { id: 1, name: 'AY 2026-2027' },
    window: { id: 2, name: 'Regular Intake' },
    programs: [
        { code: 'BSIT', name: 'BS Information Technology' },
        { code: 'BSCS', name: 'BS Computer Science' },
    ],
    privacy_policy: {
        id: 1,
        revision_id: 1,
        revision_number: 1,
        title: 'Privacy Policy',
        content: 'Sample notice',
        digest: 'a'.repeat(64),
    },
    application_conflict: null,
    opening_alerts_available: false,
    document_uploads_enabled: false,
};

function mockVisibleElements(): () => void {
    const spy = vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockReturnValue({
        x: 0,
        y: 0,
        width: 120,
        height: 40,
        top: 0,
        right: 120,
        bottom: 40,
        left: 0,
        toJSON: () => ({}),
    } as DOMRect);
    return () => spy.mockRestore();
}

let testCounter = 0;
function scopedEnvelope() {
    testCounter += 1;
    return {
        scope: {
            accountId: null,
            institutionId: null,
            workspaceId: null,
            surface: 'anonymous' as const,
            key: `apply-launch-test-${testCounter}`,
        },
        records: [],
        persistenceAvailable: false,
    };
}

describe('Admission/Apply manual and automatic walkthrough launch', () => {
    let restoreRect: () => void;

    beforeEach(() => {
        window.localStorage.clear();
        window.sessionStorage.clear();
        walkthroughCoordinator.cancelActiveSession();
        walkthroughCoordinator.setPlaybackMode('on');
        walkthroughCoordinator.setCurrentPage(null, 1);
        vi.useFakeTimers();
        restoreRect = mockVisibleElements();
    });

    afterEach(() => {
        cleanup();
        walkthroughCoordinator.cancelActiveSession();
        walkthroughCoordinator.setPlaybackMode('on');
        walkthroughCoordinator.setCurrentPage(null, 1);
        restoreRect();
        vi.useRealTimers();
    });

    it('launches manual ? help for open form with two distinct preferences and no 3rd choice', async () => {
        const envelope = scopedEnvelope();
        walkthroughCoordinator.configure(envelope);
        walkthroughCoordinator.setPlaybackMode('off');
        render(ApplyWalkthroughLaunchHarness, {
            props: { initialProps: { ...openBaseProps, walkthroughProgress: envelope } },
        });
        await tick();

        const trigger = screen.getByRole('button', {
            name: 'Need help with your application? Ask Kuya Xiam!',
        });
        await fireEvent.click(trigger);

        expect(screen.getByRole('region', { name: /Xiam/i })).toBeTruthy();
        expect(screen.getByText(/Welcome to Step 1: Admission Application/i)).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: /Next Step/i }));
        expect(screen.getByText(/Personal & Official Details/i)).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: /Next Step/i }));
        expect(screen.getByText(/Senior High School Background & GWA/i)).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: /Next Step/i }));
        expect(screen.getByText(/Choose Two Distinct Program Preferences/i)).toBeTruthy();
        expect(screen.getByRole('region', { name: /Xiam/i }).textContent).not.toMatch(/3rd|three/i);
    });

    it('launches manual ? help on closed-with-alerts state without form steps or hidden targets', async () => {
        const envelope = scopedEnvelope();
        walkthroughCoordinator.configure(envelope);
        walkthroughCoordinator.setPlaybackMode('off');
        render(ApplyWalkthroughLaunchHarness, {
            props: {
                initialProps: {
                    ...openBaseProps,
                    walkthroughProgress: envelope,
                    page_state: 'empty',
                    window: null,
                    opening_alerts_available: true,
                },
            },
        });
        await tick();

        expect(document.querySelector('[data-tour="apply-opening-alerts"]')).not.toBeNull();
        expect(document.querySelector('[data-tour="apply-personal-info"]')).toBeNull();
        expect(document.querySelector('[data-tour="apply-program-preferences"]')).toBeNull();

        await fireEvent.click(
            screen.getByRole('button', { name: 'Need help with your application? Ask Kuya Xiam!' }),
        );

        expect(screen.getByText(/Applications Are Not Currently Open/i)).toBeTruthy();
        await fireEvent.click(screen.getByRole('button', { name: /Next Step/i }));
        expect(screen.getByText(/Optional Opening-Alert Signup/i)).toBeTruthy();
        expect(screen.getByRole('region', { name: /Xiam/i }).textContent).not.toMatch(/First preference|SHS strand|opens on|opening date is/i);
    });

    it('launches manual ? help on closed-without-alerts state with Registrar guidance only', async () => {
        const envelope = scopedEnvelope();
        walkthroughCoordinator.configure(envelope);
        walkthroughCoordinator.setPlaybackMode('off');
        render(ApplyWalkthroughLaunchHarness, {
            props: {
                initialProps: {
                    ...openBaseProps,
                    walkthroughProgress: envelope,
                    page_state: 'empty',
                    window: null,
                    opening_alerts_available: false,
                },
            },
        });
        await tick();

        expect(document.querySelector('[data-tour="apply-opening-alerts"]')).toBeNull();
        await fireEvent.click(
            screen.getByRole('button', { name: 'Need help with your application? Ask Kuya Xiam!' }),
        );

        const panelText = screen.getByRole('region', { name: /Xiam/i }).textContent ?? '';
        expect(panelText).toMatch(/Applications Are Not Currently Open/i);
        expect(panelText).toMatch(/Registrar/i);
        expect(panelText).toMatch(/alerts are not available/i);
        expect(panelText).not.toMatch(/opening-alert box below|First preference/i);
    });

    it('auto-launches after 2s delay and re-resolves open->closed transition during pending delay without resetting progress', async () => {
        const envelope = scopedEnvelope();
        walkthroughCoordinator.configure(envelope);
        const view = render(ApplyWalkthroughLaunchHarness, {
            props: { initialProps: { ...openBaseProps, walkthroughProgress: envelope } },
        });
        await tick();

        // Should NOT open before the 2,000ms automatic delay
        await vi.advanceTimersByTimeAsync(1900);
        expect(screen.queryByRole('region', { name: /Xiam/i })).toBeNull();
        expect(screen.queryByRole('dialog')).toBeNull();

        // Transition open -> closed while the 2s delay is still pending
        view.component.updateProps({
            page_state: 'empty',
            window: null,
            opening_alerts_available: true,
        });
        await tick();

        await vi.advanceTimersByTimeAsync(250);
        await tick();
        await tick();

        const panel = screen.getByRole('region', { name: /Xiam/i });
        expect(panel.textContent).toMatch(/Applications Are Not Currently Open/i);
        expect(panel.textContent).not.toMatch(/Welcome to Step 1/i);

        // Complete the tour and verify terminal progress is preserved across further state changes
        await fireEvent.click(screen.getByRole('button', { name: /Next Step/i }));
        await fireEvent.click(screen.getByRole('button', { name: /Complete Tour/i }));
        expect(screen.queryByRole('region', { name: /Xiam/i })).toBeNull();
        expect(screen.queryByRole('dialog')).toBeNull();
        expect(
            walkthroughCoordinator.progress('page:Admission/Apply', 2)?.disposition,
        ).toBe('completed');
    });

    it('updates an already-open guide on open->closed transition without resetting remembered progress', async () => {
        const envelope = scopedEnvelope();
        walkthroughCoordinator.configure(envelope);
        walkthroughCoordinator.setPlaybackMode('off');
        // Mark as previously completed so manual launch is a manual-replay
        walkthroughCoordinator.beginManual('page:Admission/Apply', 2, 'applicant-apply-guide');
        walkthroughCoordinator.finish('applicant-apply-guide', 'completed', 'degree-preferences');

        const view = render(ApplyWalkthroughLaunchHarness, {
            props: { initialProps: { ...openBaseProps, walkthroughProgress: envelope } },
        });
        await tick();

        await fireEvent.click(
            screen.getByRole('button', { name: 'Need help with your application? Ask Kuya Xiam!' }),
        );
        await fireEvent.click(screen.getByRole('button', { name: /Next Step/i }));
        expect(screen.getByText(/Personal & Official Details/i)).toBeTruthy();

        // Transition open -> closed while dialog is open
        view.component.updateProps({
            page_state: 'empty',
            window: null,
            opening_alerts_available: false,
        });
        await tick();

        await waitFor(() => {
            expect(screen.getByText(/Applications Are Not Currently Open/i)).toBeTruthy();
        });
        expect(
            walkthroughCoordinator.progress('page:Admission/Apply', 2)?.disposition,
        ).toBe('completed');
        expect(walkthroughDialogActive()).toBe(true);
    });

    it('defers automatic launch while ExistingApplicationConflictModal is open', async () => {
        const envelope = scopedEnvelope();
        walkthroughCoordinator.configure(envelope);
        render(ApplyWalkthroughLaunchHarness, {
            props: {
                initialProps: {
                    ...openBaseProps,
                    walkthroughProgress: envelope,
                    application_conflict: {
                        reference_code: 'AY26-00001',
                        cycle_name: 'AY 2026-2027',
                        status: 'submitted',
                        applicant_name: 'Synthetic Applicant',
                        created_at: 'November 18, 2026',
                    },
                },
            },
        });
        await tick();

        await vi.advanceTimersByTimeAsync(2500);
        // ExistingApplicationConflictModal should remain active and walkthrough should NOT steal focus or open
        expect(screen.getByText(/Application already on file/i)).toBeTruthy();
        expect(screen.queryByText(/Welcome to Step 1: Admission Application/i)).toBeNull();
    });

    it('treats an untouched Apply form with bound defaults as clean and blocks autoplay once the user edits it', async () => {
        const envelope = scopedEnvelope();
        walkthroughCoordinator.configure(envelope);
        render(ApplyWalkthroughLaunchHarness, {
            props: { initialProps: { ...openBaseProps, walkthroughProgress: envelope } },
        });
        await tick();

        const form = document.querySelector('form') as HTMLFormElement;
        expect(form).not.toBeNull();
        vi.spyOn(form, 'getBoundingClientRect').mockReturnValue({
            width: 800,
            height: 600,
            top: 0,
            left: 0,
            right: 800,
            bottom: 600,
            x: 0,
            y: 0,
            toJSON: () => ({}),
        });
        expect(form.dataset.walkthroughDirty).toBe('false');
        expect(walkthroughLaunchBlocked()).toBe(false);

        const firstName = document.getElementById('first_name') as HTMLInputElement;
        await fireEvent.input(firstName, { target: { value: 'Juan' } });
        expect(form.dataset.walkthroughDirty).toBe('true');
        expect(walkthroughLaunchBlocked()).toBe(true);
    });
});
