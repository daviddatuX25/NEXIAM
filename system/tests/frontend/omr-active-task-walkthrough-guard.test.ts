// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const pageMock = vi.hoisted(() => ({
    component: 'Setup/OmrConfiguration/Canonical/Import',
    url: '/setup/exam-materials/answer-sheets/imports/1',
    props: {
        auth: { user: { id: 1, name: 'OMR Setup Reviewer', email: 'omr.reviewer@nexiam.test' } },
        flash: {},
        staff_navigation: [],
        walkthroughProgress: null,
    },
}));

const mockRouter = vi.hoisted(() => ({
    post: vi.fn(),
    visit: vi.fn(),
    reload: vi.fn(),
}));

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return {
        ...actual,
        usePage: () => pageMock,
        router: {
            ...((actual.router as Record<string, unknown>) ?? {}),
            ...mockRouter,
        },
    };
});

vi.mock('@/lib/toast.js', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return { ...actual, success: vi.fn(), error: vi.fn() };
});

import BlankInstancePrintPanel from '../../resources/js/Pages/Setup/OmrConfiguration/Canonical/BlankInstancePrintPanel.svelte';
import ImportPage from '../../resources/js/Pages/Setup/OmrConfiguration/Canonical/Import.svelte';
import StudioExportVerifyPanel from '../../resources/js/Pages/Setup/OmrConfiguration/Canonical/StudioExportVerifyPanel.svelte';
import NativeBundleIntake from '../../resources/js/Pages/Setup/OmrConfiguration/Intake.svelte';
import TemplateShow from '../../resources/js/Pages/Setup/OmrConfiguration/Templates/Show.svelte';
import TestCapturePanel from '../../resources/js/Pages/Setup/OmrConfiguration/Templates/TestCapturePanel.svelte';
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

function hasVisibleWalkthroughBlocker(): boolean {
    for (const element of document.querySelectorAll<HTMLElement>(
        '[data-walkthrough-blocker="true"]',
    )) {
        setVisible(element);
    }

    return walkthroughLaunchBlocked();
}

function importOperation(phase: string) {
    return {
        id: 1,
        phase,
        filename: 'synthetic-answer-sheet.nexiam',
        status_url: '/synthetic-import-status',
        upload: { bytes: 1024 },
        progress: { done: 1, total: 2, unit: 'archive_members' },
        can_confirm: false,
    };
}

beforeEach(() => {
    pageMock.component = 'Setup/OmrConfiguration/Canonical/Import';
    pageMock.url = '/setup/exam-materials/answer-sheets/imports/1';
    mockRouter.post.mockReset();
    mockRouter.visit.mockReset();
    mockRouter.reload.mockReset();
    vi.stubGlobal(
        'matchMedia',
        vi.fn(() => ({
            matches: true,
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
        })),
    );
});

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
    document.body.replaceChildren();
});

describe('OMR active-task walkthrough guards', () => {
    it('opens native bundle guidance before a draft exists and blocks replay after an edit', async () => {
        pageMock.component = 'Setup/OmrConfiguration/Intake';
        pageMock.url = '/setup/omr/intake';
        const { container } = render(NativeBundleIntake);
        const replay = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
        await fireEvent.click(replay);
        expect(await screen.findByRole('region', { name: 'Xiam walkthrough' })).toBeTruthy();
        await fireEvent.click(screen.getByRole('button', { name: 'Close tour' }));

        const draft = container.querySelector<HTMLElement>('[data-xiam-surface="page:Setup/OmrConfiguration/Intake"]')!;
        setVisible(draft);
        await fireEvent.input(screen.getByRole('textbox', { name: 'Template code' }), { target: { value: 'SYN-BUNDLE' } });
        await fireEvent.click(replay);
        expect(walkthroughLaunchBlocked()).toBe(true);
        expect(screen.queryByRole('region', { name: 'Xiam walkthrough' })).toBeNull();
    });

    it('blocks replay for import decisions and releases it after a terminal result', () => {
        vi.spyOn(window, 'setInterval').mockReturnValue(
            1 as unknown as NodeJS.Timeout,
        );
        vi.spyOn(window, 'clearInterval').mockImplementation(() => {});

        const review = render(ImportPage, {
            props: { operation: importOperation('ready_to_restore') },
        });
        const reviewBlocker = review.container.querySelector<HTMLElement>(
            '[data-walkthrough-blocker]',
        );

        expect(reviewBlocker?.dataset.walkthroughBlocker).toBe('true');
        expect(hasVisibleWalkthroughBlocker()).toBe(true);
        review.unmount();

        const completed = render(ImportPage, {
            props: { operation: importOperation('completed') },
        });

        expect(
            completed.container.querySelector<HTMLElement>(
                '[data-walkthrough-blocker]',
            )?.dataset.walkthroughBlocker,
        ).toBe('false');
        expect(walkthroughLaunchBlocked()).toBe(false);
    });

    it('blocks replay while a verification run is non-terminal', () => {
        const view = render(StudioExportVerifyPanel, {
            props: {
                draft: { id: 7 },
                urls: {},
                verification_run: {
                    id: 9,
                    mode: 'physical',
                    status: 'awaiting_capture',
                },
            },
        });
        const blocker = view.container.querySelector<HTMLElement>(
            '[data-walkthrough-blocker="true"]',
        );

        expect(blocker).not.toBeNull();
        expect(hasVisibleWalkthroughBlocker()).toBe(true);
    });

    it('blocks replay while Answer Sheet printing is in flight', () => {
        const idle = render(BlankInstancePrintPanel, {
            props: { busy: false },
        });
        const idleSection = idle.container.querySelector<HTMLElement>('section');

        expect(idleSection?.dataset.walkthroughBlocker).toBe('false');
        expect(walkthroughLaunchBlocked()).toBe(false);
        idle.unmount();

        const printing = render(BlankInstancePrintPanel, {
            props: { busy: true },
        });
        const printBlocker = printing.container.querySelector<HTMLElement>(
            '[data-walkthrough-blocker="true"]',
        );

        expect(printBlocker).not.toBeNull();
        expect(hasVisibleWalkthroughBlocker()).toBe(true);
    });

    it('blocks replay while a Dry Run is processing or evidence remains open', async () => {
        type CaptureResponse = {
            ok: boolean;
            json: () => Promise<Record<string, unknown>>;
        };
        let resolveCapture = (_response: CaptureResponse): void => {
            throw new Error('The Dry Run request did not start.');
        };
        const captureResponse = new Promise<CaptureResponse>((resolve) => {
            resolveCapture = resolve;
        });
        vi.stubGlobal('fetch', vi.fn(() => captureResponse));

        const view = render(TestCapturePanel, {
            props: { versionId: 2, markerBearing: true },
        });
        const blocker = view.container.querySelector<HTMLElement>(
            '[data-walkthrough-blocker]',
        );
        const fileInput = view.container.querySelector<HTMLInputElement>(
            'input[type="file"]',
        );

        expect(blocker).not.toBeNull();
        expect(fileInput).not.toBeNull();
        await fireEvent.change(fileInput!, {
            target: {
                files: [new File(['synthetic scan'], 'scan.png', { type: 'image/png' })],
            },
        });
        expect(hasVisibleWalkthroughBlocker()).toBe(true);

        resolveCapture({
            ok: true,
            json: async () => ({ capture_id: 41, items: [] }),
        });
        await waitFor(() => {
            expect(screen.queryByText('Running marker registration…')).toBeNull();
        });

        expect(hasVisibleWalkthroughBlocker()).toBe(true);
    });

    it('blocks replay while a template retirement confirmation is open', async () => {
        pageMock.component = 'Setup/OmrConfiguration/Templates/Show';
        pageMock.url = '/setup/omr/templates/7';
        const view = render(TemplateShow, {
            props: {
                template: {
                    id: 7,
                    code: 'SYNTH-OMR',
                    name: 'Synthetic Answer Sheet',
                    versions: [
                        {
                            id: 9,
                            status: 'active',
                            version: 1,
                            page_width: 100,
                            page_height: 100,
                            page_count: 1,
                            pair_ids: [],
                        },
                    ],
                },
                pairs: [],
            },
        });

        await fireEvent.click(screen.getByRole('button', { name: 'Retire' }));
        const confirmation = screen
            .getByText('Retire template version v1?')
            .closest<HTMLElement>('[data-walkthrough-blocker]');

        expect(confirmation?.dataset.walkthroughBlocker).toBe('true');
        expect(hasVisibleWalkthroughBlocker()).toBe(true);
        view.unmount();
    });
    it('blocks replay while the inline sheet-text editor is open', async () => {
        pageMock.component = 'Setup/OmrConfiguration/Templates/Show';
        pageMock.url = '/setup/omr/templates/7';
        const view = render(TemplateShow, {
            props: {
                template: {
                    id: 7,
                    code: 'SYN-OMR',
                    name: 'Synthetic Answer Sheet',
                    versions: [
                        {
                            id: 9,
                            status: 'active',
                            version: 1,
                            page_width: 100,
                            page_height: 100,
                            page_count: 1,
                            pair_ids: [],
                        },
                    ],
                },
                pairs: [],
            },
        });

        await fireEvent.click(screen.getByRole('button', { name: 'Sheet text' }));

        expect(hasVisibleWalkthroughBlocker()).toBe(true);
        view.unmount();
    });
});
