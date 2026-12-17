// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const hoisted = vi.hoisted(() => ({
    page: {
        url: '/applicant/portal',
        component: 'Applicant/Portal',
        props: {
            auth: { user: { id: 1, name: 'Applicant Test' } },
            institution: { id: 1, name: 'ISPSC', short_name: 'ISPSC', campus: 'Tagudin' },
            applicant_navigation: [],
            applicant_qr: { qr: 'synthetic-qr', entry_url: 'https://portal.test/qr', attempt_id: 42 },
            applicant_home: null,
        },
    },
    capturedDialogProps: [] as Record<string, any>[],
}));

vi.mock('@inertiajs/svelte', () => ({
    usePage: () => hoisted.page,
    Link: (_anchor: unknown, props: Record<string, any>) => props,
    router: {
        on: () => () => {},
        visit: vi.fn(),
        post: vi.fn(),
    },
}));

vi.mock('@/Components/kit/ToastManager.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/NotificationBell.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/PreferencesMenu.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/InstitutionalBackdrop.svelte', () => ({ default: () => null }));
vi.mock('@/Components/public/PublicFaqInquiryModal.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/MobilePwaInstallSuggestion.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/ApplicantAlertPrompt.svelte', () => ({ default: () => null }));
vi.mock('qrcode', () => ({ default: { toCanvas: vi.fn(() => Promise.resolve()) } }));

vi.mock('@/Components/kit/Walkthrough/XiamNpcDialog.svelte', () => ({
    default: (_anchor: unknown, props: Record<string, any>) => {
        hoisted.capturedDialogProps.push(props);
        return null;
    },
}));

import { buildApplicantPortalTour } from '../../resources/js/lib/walkthrough/tours/applicant-portal';
import { observeSpotlight } from '../../resources/js/lib/walkthrough/spotlight';
import ApplicantHome from '../../resources/js/Pages/Applicant/ApplicantHome.svelte';
import ApplicantLayout from '../../resources/js/Pages/Applicant/ApplicantLayout.svelte';

function setVisibleBox(element: HTMLElement, rect: DOMRect): void {
    Object.defineProperty(element, 'getBoundingClientRect', {
        configurable: true,
        value: () => rect,
    });
    Object.defineProperty(element, 'getClientRects', {
        configurable: true,
        value: () => [rect],
    });
}

function setHiddenBox(element: HTMLElement): void {
    const empty = new DOMRect(0, 0, 0, 0);
    Object.defineProperty(element, 'getBoundingClientRect', {
        configurable: true,
        value: () => empty,
    });
    Object.defineProperty(element, 'getClientRects', {
        configurable: true,
        value: () => [],
    });
}

beforeEach(() => {
    hoisted.page.url = '/applicant/portal';
    hoisted.capturedDialogProps = [];
    vi.stubGlobal('requestAnimationFrame', (callback: FrameRequestCallback) =>
        window.setTimeout(() => callback(0), 0),
    );
    vi.stubGlobal('cancelAnimationFrame', (frame: number) =>
        window.clearTimeout(frame),
    );
    vi.stubGlobal('ResizeObserver', undefined);
});

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
    document.body.replaceChildren();
});

describe('Checklist 3.1a: Applicant Portal welcome tool discovery', () => {
    it('adds replay-trigger and help-tools discovery steps only when showToolDiscovery is true', () => {
        const legacy = buildApplicantPortalTour({ hasJourney: true });
        expect(legacy.steps.map((step) => step.id)).toEqual([
            'welcome',
            'milestones',
            'action-cards',
            'guidance',
        ]);
        expect(legacy.steps[0].target).toBeUndefined();

        const discovery = buildApplicantPortalTour({
            hasJourney: true,
            showToolDiscovery: true,
        });
        expect(discovery.steps.map((step) => step.id)).toEqual([
            'welcome',
            'help-tools',
            'milestones',
            'action-cards',
            'guidance',
        ]);

        const welcome = discovery.steps[0];
        expect(welcome.target).toEqual({ dataTour: 'applicant-replay-trigger' });
        expect(welcome.text).toMatch(/replay/i);
        expect(welcome.text).toMatch(/Your status/);
        expect(welcome.advance).toEqual({
            kind: 'next',
            destination: { kind: 'step', stepId: 'help-tools' },
        });

        const helpTools = discovery.steps[1];
        expect(helpTools.target).toEqual({
            dataTour: 'applicant-help-tools',
            scopeKey: 'applicant-portal-tools',
        });
        expect(helpTools.text).toMatch(/Wayfinder/);
        expect(helpTools.text).toMatch(/Xiam Chat/);
        expect(helpTools.text).toMatch(/FAQs & Office Inquiry/);
        expect(helpTools.text).toMatch(/QR Pass/);
        expect(helpTools.text).toMatch(/Tools/);
        expect(helpTools.text).not.toMatch(/replay/i);
        expect(helpTools.advance).toEqual({
            kind: 'next',
            destination: { kind: 'step', stepId: 'milestones' },
        });
    });

    it('wraps the Home replay glyph in applicant-replay-trigger and passes showToolDiscovery when showTour is enabled', () => {
        const { container } = render(ApplicantHome, {
            props: {
                page_state: 'ready',
                showTour: true,
                compact: false,
                pipeline: [
                    {
                        id: 'application',
                        label: 'Application',
                        steps: [{ id: 'application', label: 'Application', status: 'current', href: '/applicant/application' }],
                    },
                ],
            },
        });

        const triggerAnchor = container.querySelector(
            '[data-xiam-surface="applicant-portal"] [data-tour="applicant-replay-trigger"][data-tour-spotlight]',
        );
        expect(triggerAnchor).not.toBeNull();
        expect(triggerAnchor?.querySelector('button[aria-label*="Kuya Xiam"]')).not.toBeNull();
        expect(hoisted.capturedDialogProps.at(-1)?.context?.showToolDiscovery).toBe(true);
    });

    it('omits applicant-replay-trigger in compact or tour-disabled views', () => {
        const { container } = render(ApplicantHome, {
            props: { page_state: 'ready', showTour: false, compact: false },
        });
        expect(container.querySelector('[data-tour="applicant-replay-trigger"]')).toBeNull();
        expect(hoisted.capturedDialogProps).toHaveLength(0);
    });

    it('resolves applicant-portal-tools spotlight uniquely on desktop and on mobile without ambiguity', async () => {
        const { container } = render(ApplicantLayout, {
            props: { title: 'Your status' },
        });

        const desktopSurface = container.querySelector<HTMLElement>(
            'div[data-xiam-surface="applicant-portal-tools"]',
        );
        const desktopTarget = desktopSurface?.querySelector<HTMLElement>(
            '[data-tour="applicant-help-tools"][data-tour-spotlight]',
        );
        const mobileNav = container.querySelector<HTMLElement>(
            'nav[aria-label="Applicant mobile navigation"][data-xiam-surface="applicant-portal-tools"]',
        );
        const mobileToolsButton = mobileNav?.querySelector<HTMLElement>(
            'button[aria-label="Open Tools"][data-tour="applicant-help-tools"][data-tour-spotlight]',
        );

        expect(desktopSurface).not.toBeNull();
        expect(desktopTarget).not.toBeNull();
        expect(desktopTarget?.querySelector('button[aria-label="Wayfinder"]')).not.toBeNull();
        expect(desktopTarget?.querySelector('button[aria-label="Xiam Chat"]')).not.toBeNull();
        expect(desktopTarget?.querySelector('button[aria-label="FAQs & Office Inquiry"]')).not.toBeNull();
        expect(desktopTarget?.querySelector('button[aria-label="Open my applicant QR pass"]')).not.toBeNull();
        expect(mobileNav).not.toBeNull();
        expect(mobileToolsButton).not.toBeNull();

        const panel = document.createElement('section');
        Object.defineProperty(panel, 'offsetHeight', { configurable: true, value: 100 });
        const frame = document.createElement('div');
        const ring = document.createElement('div');
        ring.hidden = true;
        setVisibleBox(frame, new DOMRect(0, 0, 1280, 800));
        panel.append(frame, ring);
        document.body.append(panel);

        // 1. Desktop viewport: desktop tools visible, mobile nav hidden
        setVisibleBox(desktopSurface!, new DOMRect(600, 12, 420, 40));
        setVisibleBox(desktopTarget!, new DOMRect(600, 12, 420, 40));
        setHiddenBox(mobileNav!);
        setHiddenBox(mobileToolsButton!);

        const stopDesktop = observeSpotlight(panel, ring, frame, 'applicant-portal-tools', 'applicant-help-tools');
        await waitFor(() => expect(ring.hidden).toBe(false));
        expect(Number.parseFloat(ring.style.left)).toBeCloseTo(596);
        stopDesktop();

        // 2. Mobile viewport: desktop tools hidden, mobile nav & Open Tools visible
        setHiddenBox(desktopSurface!);
        setHiddenBox(desktopTarget!);
        setVisibleBox(mobileNav!, new DOMRect(0, 720, 390, 64));
        setVisibleBox(mobileToolsButton!, new DOMRect(310, 728, 64, 48));
        ring.hidden = true;

        const stopMobile = observeSpotlight(panel, ring, frame, 'applicant-portal-tools', 'applicant-help-tools');
        await waitFor(() => expect(ring.hidden).toBe(false));
        expect(Number.parseFloat(ring.style.left)).toBeCloseTo(306);
        stopMobile();
    });

    it('only mounts applicant-portal-tools surface and targets when on /applicant/portal', () => {
        hoisted.page.url = '/applicant/release-day';
        const { container } = render(ApplicantLayout, {
            props: { title: 'Release Day' },
        });

        expect(container.querySelector('[data-xiam-surface="applicant-portal-tools"]')).toBeNull();
        expect(container.querySelector('[data-tour="applicant-help-tools"]')).toBeNull();
    });

    it('does not auto-open Tools drawer or QR modal, and keeps interactive controls intact', async () => {
        const { container } = render(ApplicantLayout, {
            props: { title: 'Your status' },
        });

        expect(container.querySelector('[data-tools-menu]')).toBeNull();
        expect(screen.queryByText('My QR Pass')).toBeNull();

        await fireEvent.click(screen.getByRole('button', { name: 'Open Tools' }));
        expect(container.querySelector('[data-tools-menu]')).not.toBeNull();
        expect(screen.getByRole('button', { name: 'Close Tools' })).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: 'Close Tools' }));
        expect(container.querySelector('[data-tools-menu]')).toBeNull();

        const qrButtons = screen.getAllByRole('button', { name: 'Open my applicant QR pass' });
        await fireEvent.click(qrButtons[0]);
        expect(screen.getByText('My QR Pass')).toBeTruthy();
        expect(screen.getByText('About this QR pass:')).toBeTruthy();
    });
});
