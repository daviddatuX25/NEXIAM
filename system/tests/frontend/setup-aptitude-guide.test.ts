// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const pageMock = vi.hoisted(() => ({
    component: 'Setup/Aptitude',
    url: '/setup/aptitude',
    props: { errors: {}, flash: {} },
}));
const mockRouter = vi.hoisted(() => ({ post: vi.fn(), put: vi.fn() }));

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return {
        ...actual,
        usePage: () => pageMock,
        router: { ...((actual.router as Record<string, unknown>) ?? {}), ...mockRouter },
    };
});

import Aptitude from '../../resources/js/Pages/Setup/Aptitude.svelte';
import AptitudeScoring from '../../resources/js/Pages/Setup/AptitudeScoring.svelte';
import {
    resolveSetupAptitudeGuide,
    resolveSetupAptitudeScoringGuide,
} from '../../resources/js/lib/walkthrough/tours/setup-aptitude';
import { walkthroughLaunchBlocked } from '../../resources/js/lib/walkthrough/coordinator';

function setVisible(element: HTMLElement): void {
    Object.defineProperty(element, 'getBoundingClientRect', {
        configurable: true,
        value: () => ({ x: 0, y: 0, top: 0, right: 100, bottom: 100, left: 0, width: 100, height: 100, toJSON: () => ({}) }),
    });
}

beforeEach(() => {
    mockRouter.post.mockReset();
    mockRouter.put.mockReset();
    pageMock.component = 'Setup/Aptitude';
    pageMock.url = '/setup/aptitude';
    vi.stubGlobal('matchMedia', vi.fn(() => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() })));
});

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
    document.body.replaceChildren();
});

describe('aptitude setup guides', () => {
    it('summarizes catalog counts and identifies its registered page', () => {
        const guide = resolveSetupAptitudeGuide({ areaCount: 3, configuredCount: 1 });
        const text = guide.steps.map((step) => step.text).join(' ');

        expect(guide.id).toBe('page:Setup/Aptitude');
        expect(guide.title).toBe('Aptitude Areas Setup Guide');
        expect(text).toContain('3 aptitude areas');
        expect(text).toContain('1 with a conversion table');
        expect(guide.steps[0].target).toEqual({ dataTour: 'setup-aptitude-heading' });
        const dirtyGuide = resolveSetupAptitudeGuide({ areaCount: 1, configuredCount: 0, dirty: true });
        expect(dirtyGuide.steps[0].text).toContain('unsaved edits');
        expect(dirtyGuide.steps[0].target).toBeUndefined();
        expect(text).not.toContain('grants access');
    });

    it('explains an empty catalog without implying setup authorization', () => {
        const guide = resolveSetupAptitudeGuide({ areaCount: 0, configuredCount: 0 });
        const text = guide.steps.map((step) => step.text).join(' ');

        expect(text).toContain('No aptitude areas are currently listed');
        expect(text).toContain('does not imply that setup access is granted');
    });

    it('describes scoring table context and distinguishes it from approved norms and applicant decisions', () => {
        const guide = resolveSetupAptitudeScoringGuide({
            areaLabel: 'Reasoning',
            version: 2,
            maxItems: 80,
            conversionRowCount: 4,
        });
        const text = guide.steps.map((step) => step.text).join(' ');

        expect(guide.id).toBe('page:Setup/AptitudeScoring');
        expect(guide.title).toBe('Aptitude Scoring Configuration Guide');
        expect(text).toContain('4 conversion rows');
        expect(text).toContain('maximum raw score of 80');
        expect(text).toContain('not an approved norm package');
        expect(text).toContain('not an applicant decision');
    });

    it('explains a missing conversion table and suppresses spotlight targets while work is active', () => {
        const cleanGuide = resolveSetupAptitudeScoringGuide({
            areaLabel: 'Reasoning', version: 1, maxItems: 100, conversionRowCount: 0,
        });
        const blockedGuide = resolveSetupAptitudeScoringGuide({
            areaLabel: 'Reasoning', version: 1, maxItems: 100, conversionRowCount: 0, dirty: true,
        });

        expect(cleanGuide.steps[0].text).toContain('No conversion rows');
        expect(cleanGuide.steps[0].target).toEqual({ dataTour: 'setup-aptitude-scoring-heading' });
        expect(blockedGuide.steps[0].text).toContain('active draft');
        expect(blockedGuide.steps[0].target).toBeUndefined();
    });

    it('blocks Show Me for catalog edits and pending catalog updates', async () => {
        const view = render(Aptitude, {
            areas: [
                {
                    id: 4,
                    code: 'REAS',
                    name: 'Reasoning',
                    version: 1,
                    max_items: null,
                    conversion_rows_count: 0,
                    is_active: true,
                },
            ],
        });
        const pageSurface = view.container.querySelector<HTMLElement>('[data-walkthrough-dirty]');
        expect(view.container.querySelector('[data-tour="setup-aptitude-heading"]')?.tagName).toBe('H1');
        expect(pageSurface?.getAttribute('data-walkthrough-dirty')).toBe('false');
        setVisible(pageSurface!);
        expect(walkthroughLaunchBlocked()).toBe(false);

        await fireEvent.input(screen.getByLabelText('Code'), { target: { value: 'NEW' } });
        expect(pageSurface?.getAttribute('data-walkthrough-dirty')).toBe('true');
        expect(walkthroughLaunchBlocked()).toBe(true);

        await fireEvent.input(screen.getByLabelText('Code'), { target: { value: '' } });
        await waitFor(() =>
            expect(pageSurface?.getAttribute('data-walkthrough-dirty')).toBe('false'),
        );
        await fireEvent.click(screen.getByRole('button', { name: 'Deactivate' }));
        expect(mockRouter.put).toHaveBeenCalledWith(
            '/setup/aptitude/4',
            expect.objectContaining({ is_active: false }),
            expect.any(Object),
        );
        expect(pageSurface?.getAttribute('data-walkthrough-dirty')).toBe('true');
        expect(walkthroughLaunchBlocked()).toBe(true);
        const options = mockRouter.put.mock.calls[0]?.[2] as {
            onFinish?: () => void;
        };
        options.onFinish?.();
        await waitFor(() =>
            expect(pageSurface?.getAttribute('data-walkthrough-dirty')).toBe('false'),
        );
    });

    it('blocks Show Me for scoring edits, an open paste workflow, and a scoring save', async () => {
        pageMock.component = 'Setup/AptitudeScoring';
        pageMock.url = '/setup/aptitude/7/scoring';
        const view = render(AptitudeScoring, {
            area: { id: 7, code: 'REAS', name: 'Reasoning', version: 1, max_items: 100 },
            conversion_rows: [{ min_score: 0, max_score: 100, output_value: 'Standard' }],
        });
        const pageSurface = view.container.querySelector<HTMLElement>('[data-walkthrough-dirty]');
        expect(view.container.querySelector('[data-tour="setup-aptitude-scoring-heading"]')?.tagName).toBe('H1');
        expect(pageSurface?.getAttribute('data-walkthrough-dirty')).toBe('false');
        setVisible(pageSurface!);
        expect(walkthroughLaunchBlocked()).toBe(false);

        await fireEvent.input(screen.getByLabelText('Row 1 output value'), { target: { value: 'Updated' } });
        expect(pageSurface?.getAttribute('data-walkthrough-dirty')).toBe('true');
        expect(walkthroughLaunchBlocked()).toBe(true);

        await fireEvent.click(screen.getByRole('button', { name: 'Paste' }));
        expect(walkthroughLaunchBlocked()).toBe(true);

        await fireEvent.click(screen.getByRole('button', { name: 'Cancel' }));
        await fireEvent.click(screen.getByRole('button', { name: 'Save scoring configuration' }));
        expect(mockRouter.put).toHaveBeenCalledOnce();
        expect(pageSurface?.getAttribute('data-walkthrough-dirty')).toBe('true');
        expect(walkthroughLaunchBlocked()).toBe(true);
    });
});
