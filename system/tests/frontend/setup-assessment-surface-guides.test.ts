// @vitest-environment jsdom

import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { walkthroughCoordinator } from '../../resources/js/lib/walkthrough/coordinator';

const mockedPage = vi.hoisted(() => ({
    component: 'Setup/TestInstruments/Index',
    url: '/setup/test-instruments',
    props: {
        auth: { user: { id: 1, name: 'Setup Staff', office: 'guidance' } },
        flash: {},
        staff_navigation: [],
        walkthroughProgress: null,
    } as Record<string, unknown>,
}));

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    const actualRouter = (actual.router as Record<string, unknown>) ?? {};

    return {
        ...actual,
        usePage: () => mockedPage,
        router: {
            ...actualRouter,
            on: () => () => {},
            post: vi.fn(),
            put: vi.fn(),
            delete: vi.fn(),
            visit: vi.fn(),
        },
    };
});

import BookletsIndex from '../../resources/js/Pages/Setup/BookletsIndex.svelte';
import NormPackagesIndex from '../../resources/js/Pages/Setup/NormPackages/Index.svelte';
import ReportTemplatesIndex from '../../resources/js/Pages/Setup/ReportTemplates/Index.svelte';
import ResultSheetTemplatesCreate from '../../resources/js/Pages/Setup/ResultSheetTemplates/Create.svelte';
import ResultSheetTemplatesIndex from '../../resources/js/Pages/Setup/ResultSheetTemplates/Index.svelte';
import TestInstrumentsIndex from '../../resources/js/Pages/Setup/TestInstruments/Index.svelte';

const pageSource = (relativePath: string) =>
    readFileSync(resolve(process.cwd(), 'resources/js/Pages', relativePath), 'utf8');

function mockPageContext(component: string, url: string, props: Record<string, unknown> = {}): void {
    mockedPage.component = component;
    mockedPage.url = url;
    mockedPage.props = {
        auth: { user: { id: 1, name: 'Setup Staff', office: 'guidance' } },
        flash: {},
        staff_navigation: [],
        walkthroughProgress: null,
        ...props,
    };
}

describe('Setup assessment & template walkthrough surfaces and launchers', () => {
    let boundsSpy: ReturnType<typeof vi.spyOn>;

    beforeEach(() => {
        Object.defineProperty(window, 'matchMedia', {
            configurable: true,
            writable: true,
            value: vi.fn().mockImplementation((query: string) => ({
                matches: false,
                media: query,
                onchange: null,
                addEventListener: vi.fn(),
                removeEventListener: vi.fn(),
                addListener: vi.fn(),
                removeListener: vi.fn(),
                dispatchEvent: vi.fn(),
            })),
        });
        boundsSpy = vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockReturnValue({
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
    });

    afterEach(() => {
        cleanup();
        boundsSpy.mockRestore();
    });

    it('renders BookletsIndex with its surface, launcher, and safe non-content landmarks', async () => {
        const props = { booklets: [], enable_multi_set_booklets: false };
        mockPageContext('Setup/BookletsIndex', '/setup/exam-materials/booklets', props);
        const { container } = render(BookletsIndex, { props });

        expect(container.querySelectorAll('[data-xiam-surface="page:Setup/BookletsIndex"]')).toHaveLength(1);
        expect(container.querySelectorAll('[data-tour-spotlight]')).toHaveLength(3);

        const launcher = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
        expect(
            walkthroughCoordinator.matchingTrigger('page:Setup/BookletsIndex', 'Setup/BookletsIndex', '/setup/exam-materials/booklets')?.element,
        ).toBe(launcher);

        await fireEvent.click(launcher);
        expect(await screen.findByText('Booklet inventory')).toBeTruthy();
    });

    it('renders TestInstruments/Index with its surface, launcher, and safe catalog landmarks', async () => {
        const props = { page_state: 'empty_scope', instruments: [] };
        mockPageContext('Setup/TestInstruments/Index', '/setup/test-instruments', props);
        const { container } = render(TestInstrumentsIndex, { props });

        expect(container.querySelectorAll('[data-xiam-surface="page:Setup/TestInstruments/Index"]')).toHaveLength(1);
        expect(container.querySelectorAll('[data-tour-spotlight]')).toHaveLength(3);

        const launcher = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
        expect(
            walkthroughCoordinator.matchingTrigger('page:Setup/TestInstruments/Index', 'Setup/TestInstruments/Index', '/setup/test-instruments')?.element,
        ).toBe(launcher);

        await fireEvent.click(launcher);
        expect(await screen.findByText('Test Setup Catalog Guide')).toBeTruthy();
    });

    it('renders NormPackages/Index with its scoped spotlight anchor and launcher', async () => {
        const props = { page_state: 'empty', norm_packages: [] };
        mockPageContext('Setup/NormPackages/Index', '/setup/norm-packages', props);
        const { container } = render(NormPackagesIndex, { props });

        const surface = container.querySelectorAll('[data-xiam-surface="setup-norm-packages"]');
        expect(surface).toHaveLength(1);
        expect(
            surface[0].querySelectorAll('[data-tour="norm-package-provenance-note"][data-tour-spotlight]'),
        ).toHaveLength(1);

        const launcher = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
        expect(
            walkthroughCoordinator.matchingTrigger('setup-norm-packages', 'Setup/NormPackages/Index', '/setup/norm-packages')?.element,
        ).toBe(launcher);

        await fireEvent.click(launcher);
        expect(await screen.findByText('Norm package catalogue')).toBeTruthy();
    });

    it('renders ResultSheetTemplates/Index with its scoped spotlight anchor and launcher', async () => {
        const props = { templates: [] };
        mockPageContext('Setup/ResultSheetTemplates/Index', '/setup/result-templates', props);
        const { container } = render(ResultSheetTemplatesIndex, { props });

        const surface = container.querySelectorAll('[data-xiam-surface="page:Setup/ResultSheetTemplates/Index"]');
        expect(surface).toHaveLength(1);
        expect(
            surface[0].querySelectorAll('[data-tour="setup-result-sheet-templates-overview"][data-tour-spotlight]'),
        ).toHaveLength(1);

        const launcher = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
        expect(
            walkthroughCoordinator.matchingTrigger('page:Setup/ResultSheetTemplates/Index', 'Setup/ResultSheetTemplates/Index', '/setup/result-templates')?.element,
        ).toBe(launcher);

        await fireEvent.click(launcher);
        expect(await screen.findByText('Review result sheet templates')).toBeTruthy();
    });

    it('renders ResultSheetTemplates/Create with its explicit TourTriggerGlyph, surface, and non-dirtying launch', async () => {
        const props = { draft: null };
        mockPageContext('Setup/ResultSheetTemplates/Create', '/setup/result-templates/create', props);
        const { container } = render(ResultSheetTemplatesCreate, { props });

        expect(container.querySelectorAll('[data-xiam-surface="page:Setup/ResultSheetTemplates/Form"]')).toHaveLength(1);
        const dirtyRoot = container.querySelector<HTMLElement>('[data-walkthrough-dirty]');
        expect(dirtyRoot?.getAttribute('data-walkthrough-dirty')).toBe('false');

        const launcher = screen.getByRole('button', { name: 'Result Sheet Template Editor Guide' });
        await fireEvent.click(launcher);
        expect(dirtyRoot?.getAttribute('data-walkthrough-dirty')).toBe('false');
        expect(await screen.findByText('Review template creation')).toBeTruthy();
    });

    it('renders ReportTemplates/Index with its surface, launcher, and safe filter landmarks', async () => {
        const props = {
            offices: [],
            flat_variants: [],
            baseline_inventory: [],
            office_packs: [],
            available_surfaces: [],
            can_create_custom_document: false,
            custom_documents: [],
        };
        mockPageContext('Setup/ReportTemplates/Index', '/setup/report-templates', props);
        const { container } = render(ReportTemplatesIndex, { props });

        expect(container.querySelectorAll('[data-xiam-surface="page:Setup/ReportTemplates/Index"]')).toHaveLength(1);
        expect(container.querySelectorAll('[data-tour-spotlight]')).toHaveLength(4);

        const launcher = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
        expect(
            walkthroughCoordinator.matchingTrigger('page:Setup/ReportTemplates/Index', 'Setup/ReportTemplates/Index', '/setup/report-templates')?.element,
        ).toBe(launcher);

        await fireEvent.click(launcher);
        expect(await screen.findByText('Find a template area')).toBeTruthy();
    });

    it('binds surfaces, tour keys, spotlights, and dirty/blocker guards across all 21 owned pages', () => {
        const expectations = [
            ['Setup/TestInstruments/Index.svelte', 'data-xiam-surface="page:Setup/TestInstruments/Index"', 'tourKey="page:Setup/TestInstruments/Index"'],
            ['Setup/TestInstruments/Create.svelte', 'data-xiam-surface="page:Setup/TestInstruments/Create"', 'tourKey="page:Setup/TestInstruments/Create"'],
            ['Setup/TestInstruments/Show.svelte', 'data-xiam-surface="page:Setup/TestInstruments/Show"', 'tourKey="page:Setup/TestInstruments/Show"'],
            ['Setup/TestInstruments/Edit.svelte', 'data-xiam-surface="page:Setup/TestInstruments/Edit"', 'tourKey="page:Setup/TestInstruments/Edit"'],
            ['Setup/NormPackages/Index.svelte', 'data-xiam-surface="setup-norm-packages"', 'data-tour="norm-package-provenance-note" data-tour-spotlight'],
            ['Setup/NormPackages/Create.svelte', 'data-xiam-surface="setup-norm-packages"', 'tourKey="setup-norm-packages"'],
            ['Setup/NormPackages/Edit.svelte', 'data-xiam-surface="setup-norm-packages"', 'tourKey="setup-norm-packages"'],
            ['Setup/NormPackages/Show.svelte', 'data-xiam-surface="setup-norm-packages"', 'data-tour="norm-package-details" data-tour-spotlight'],
            ['Setup/BookletsIndex.svelte', 'data-xiam-surface="page:Setup/BookletsIndex"', 'tourKey="page:Setup/BookletsIndex"'],
            ['Setup/Booklets.svelte', 'data-xiam-surface="page:Setup/Booklets"', 'tourKey="page:Setup/Booklets"'],
            ['Setup/TestKits/Index.svelte', 'data-xiam-surface="exam-materials"', 'tourKey="exam-materials"'],
            ['Setup/TestKits/Create.svelte', 'data-xiam-surface="page:Setup/TestKits/Create"', 'tourKey="page:Setup/TestKits/Create"'],
            ['Setup/TestKits/Show.svelte', 'data-xiam-surface="page:Setup/TestKits/Show"', 'tourKey="page:Setup/TestKits/Show"'],
            ['Setup/TestKits/TestSetup.svelte', 'data-xiam-surface="page:Setup/TestKits/TestSetup"', 'tourKey="page:Setup/TestKits/TestSetup"'],
            ['Setup/ResultSheetTemplates/Index.svelte', 'data-xiam-surface="page:Setup/ResultSheetTemplates/Index"', 'tourKey="page:Setup/ResultSheetTemplates/Index"'],
            ['Setup/ResultSheetTemplates/Create.svelte', 'data-xiam-surface="page:Setup/ResultSheetTemplates/Form"', 'tourKey="page:Setup/ResultSheetTemplates/Form"'],
            ['Setup/ResultSheetTemplates/Edit.svelte', 'data-xiam-surface="page:Setup/ResultSheetTemplates/Form"', 'tourKey="page:Setup/ResultSheetTemplates/Form"'],
            ['Setup/ReportTemplates/Index.svelte', 'data-xiam-surface="page:Setup/ReportTemplates/Index"', 'tourKey="page:Setup/ReportTemplates/Index"'],
            ['Setup/ReportTemplates/Surface.svelte', 'data-xiam-surface="page:Setup/ReportTemplates/Surface"', 'tourKey="page:Setup/ReportTemplates/Surface"'],
            ['Setup/ReportTemplates/Create.svelte', 'data-xiam-surface="page:Setup/ReportTemplates/Create"', 'tourKey="page:Setup/ReportTemplates/Create"'],
            ['Setup/ReportTemplates/Edit.svelte', 'data-xiam-surface="page:Setup/ReportTemplates/Edit"', 'tourKey="page:Setup/ReportTemplates/Edit"'],
        ] as const;

        for (const [file, surfaceAttr, keyOrSpotlight] of expectations) {
            const content = pageSource(file);
            expect(content).toContain(surfaceAttr);
            expect(content).toContain(keyOrSpotlight);
        }

        expect(pageSource('Setup/TestInstruments/Show.svelte')).toContain('data-walkthrough-dirty=');
        expect(pageSource('Setup/NormPackages/Show.svelte')).toContain('data-walkthrough-dirty=');
        expect(pageSource('Setup/TestKits/Create.svelte')).toContain('data-walkthrough-dirty=');
        expect(pageSource('Setup/TestKits/Index.svelte')).not.toContain('data-tour="test-kit-row"');
    });
});
