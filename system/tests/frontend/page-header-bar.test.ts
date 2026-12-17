// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import PageHeaderBarHarness from './fixtures/PageHeaderBarHarness.svelte';
import InstitutionIndex from '../../resources/js/Pages/Setup/Institution/Index.svelte';
import { walkthroughCoordinator } from '../../resources/js/lib/walkthrough/coordinator';
const mocks = vi.hoisted(() => ({
    page: {
        component: undefined as string | undefined,
        url: '/setup/institution',
        props: { auth: { user: { id: 1, name: 'Institutional Administrator', email: 'admin@nexiam.test' } }, institution: { id: 1, code: 'SYN-INST-001', name: 'NEXIAM University' }, staff_nav: [] },
    },
}));

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return { ...actual, usePage: () => mocks.page, router: { put: vi.fn(), post: vi.fn(), delete: vi.fn() } };
});
describe('PageHeaderBar snippet and string resolution', () => {
    beforeEach(() => {
        walkthroughCoordinator.cancelActiveSession();
        vi.stubGlobal('matchMedia', vi.fn(() => ({
            matches: true,
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
        })));
    });
    afterEach(() => {
        cleanup();
        walkthroughCoordinator.cancelActiveSession();
        vi.useRealTimers();
        vi.unstubAllGlobals();
        mocks.page.component = undefined;
        mocks.page.url = '/setup/institution';
    });

    it('adds the registered guide trigger automatically when a page header has no custom launcher', async () => {
        mocks.page.component = 'Setup/Institution/Index';
        render(PageHeaderBarHarness, { mode: 'string', title: 'Institution Profile & Logo' });
        const replay = await screen.findByRole('button', { name: 'Xiam Guide & Tour' });
        expect(replay.title).toBe('Xiam Guide & Tour');
        await fireEvent.click(replay);
        expect(await document.querySelector('[data-xiam-walkthrough]')).toBeTruthy();
    });
    it('uses route-specific progress identity for dynamic catalog guides', async () => {
        mocks.page.component = 'Setup/EducationCatalog/Index';
        mocks.page.url = '/setup/education-catalogs/strands';
        const guideKey = 'page:Setup/EducationCatalog/strands/Index';

        render(PageHeaderBarHarness, { mode: 'string', title: 'Strands and Tracks' });
        await fireEvent.click(await screen.findByRole('button', { name: 'Xiam Guide & Tour' }));
        await screen.findByRole('region', { name: 'Xiam walkthrough' });

        expect(walkthroughCoordinator.activeForTour(guideKey)?.pageKey).toBe(guideKey);
    });




    it('does not invent a replay control on an excluded public page', async () => {
        vi.useFakeTimers();
        mocks.page.component = 'Home';
        mocks.page.url = '/';
        render(PageHeaderBarHarness, { mode: 'string', title: 'Public homepage' });
        await vi.advanceTimersByTimeAsync(40);
        expect(screen.queryByRole('button', { name: 'Xiam Guide & Tour' })).toBeNull();
    });


    it('uses one existing page replay instead of adding a duplicate to the same header', async () => {
        vi.useFakeTimers();
        const existing = document.createElement('button');
        document.body.append(existing);
        vi.spyOn(existing, 'getClientRects').mockReturnValue([new DOMRect(0, 0, 24, 24)]);
        vi.spyOn(existing, 'getBoundingClientRect').mockReturnValue(new DOMRect(0, 0, 24, 24));
        const unregister = walkthroughCoordinator.registerTrigger({
            id: 'existing-institution-page-guide',
            tourKey: 'page:Setup/Institution/Index',
            componentName: 'Setup/Institution/Index',
            url: '/setup/institution',
            element: existing,
            label: 'Institution guide',
            location: 'on the page heading',
            open: () => undefined,
        });
        try {
            render(PageHeaderBarHarness, { mode: 'string', title: 'Institution Profile & Logo' });
            await vi.advanceTimersByTimeAsync(40);
            expect(screen.queryByRole('button', { name: 'Xiam Guide & Tour' })).toBeNull();
        } finally {
            unregister();
            existing.remove();
        }
    });

    it('renders standard string title, description, and actions without malformed function strings', () => {
        render(PageHeaderBarHarness, {
            mode: 'string',
            title: 'Simple Dashboard',
            description: 'Overview of campus activity',
        });

        const heading = screen.getByRole('heading', { level: 1 });
        expect(heading.textContent).toBe('Simple Dashboard');
        expect(screen.getByText('Overview of campus activity')).toBeTruthy();
        expect(screen.getByTestId('default-action-btn')).toBeTruthy();

        // Ensure no JS function serialization leaks into the DOM
        expect(document.body.textContent).not.toContain('m=>');
        expect(document.body.textContent).not.toContain('$$slots');
    });

    it('renders snippet title and snippet subtitle cleanly on institutional profile without function code leakage', () => {
        render(PageHeaderBarHarness, {
            mode: 'snippet',
            headingText: 'Institution Profile & Logo',
            code: 'SYN-INST-001',
            description:
                'Official corporate identity, campus location, admissions contact channels, and visual insignia.',
        });

        // Heading is rendered properly
        const heading = screen.getByRole('heading', { level: 1 });
        expect(heading.textContent?.trim()).toBe('Institution Profile & Logo');

        // Badge is rendered with code
        expect(screen.getByText('SYN-INST-001')).toBeTruthy();

        // Subtitle snippet is rendered
        expect(screen.getByTestId('snippet-subtitle').textContent?.trim()).toBe(
            'Official corporate identity, campus location, admissions contact channels, and visual insignia.',
        );

        // Actions snippet is rendered
        expect(screen.getByTestId('save-btn')).toBeTruthy();

        // Critical regression check: NO function toString leakage
        expect(document.body.textContent).not.toContain('m=>');
        expect(document.body.textContent).not.toContain('as()');
        expect(document.body.textContent).not.toContain('$$slots');
        expect(document.body.textContent).not.toContain(
            'font-mono text-xs font-semibold',
        );
    });

    it('supports subtitle string prop as description fallback', () => {
        render(PageHeaderBarHarness, {
            mode: 'subtitle_string',
            title: 'Punch in applicant',
            subtitle:
                'Register an in-person walk-in applicant directly into the active cycle review queue.',
        });

        expect(screen.getByRole('heading', { level: 1 }).textContent).toBe(
            'Punch in applicant',
        );
        expect(
            screen.getByText(
                'Register an in-person walk-in applicant directly into the active cycle review queue.',
            ),
        ).toBeTruthy();
    });

    it('supports actions_content snippet alias', () => {
        render(PageHeaderBarHarness, {
            mode: 'actions_content',
            title: 'Create Test Kit',
        });

        expect(screen.getByTestId('actions-content-btn')).toBeTruthy();
    });

    it('allows the institutional replay trigger while the profile form is untouched', async () => {
        mocks.page.component = 'Setup/Institution/Index';
        mocks.page.url = '/setup/institution';
        render(InstitutionIndex, {
            institution: {
                id: 1,
                code: 'SYN-INST-001',
                name: 'NEXIAM University',
                short_name: 'NEXIAM',
                campus_name: 'Main Campus',
                address: '123 University Ave',
                location: 'Metro Manila',
                contact_number: '+63 2 8123 4567',
                email: 'admissions@nexiam.edu',
                website: 'https://nexiam.edu',
                logo_url: null,
                fallback_monogram: 'N',
            },
            env_defaults: {},
            can_manage: true,
        });

        await fireEvent.click(await screen.findByRole('button', { name: 'Xiam Guide & Tour' }));

        expect(await screen.findByLabelText('Xiam walkthrough')).toBeTruthy();
        expect(await screen.findByRole('heading', { name: 'Institution profile' })).toBeTruthy();
    });
    it('does not create a replay session while a walkthrough-blocking task is active', async () => {
        mocks.page.component = 'Setup/Institution/Index';
        mocks.page.url = '/setup/institution';
        render(InstitutionIndex, {
            institution: {
                id: 1,
                code: 'SYN-INST-001',
                name: 'NEXIAM University',
                short_name: 'NEXIAM',
                campus_name: 'Main Campus',
                address: '123 University Ave',
                location: 'Metro Manila',
                contact_number: '+63 2 8123 4567',
                email: 'admissions@nexiam.edu',
                website: 'https://nexiam.edu',
                logo_url: null,
                fallback_monogram: 'N',
            },
            env_defaults: {},
            can_manage: true,
        });
        const blocker = document.createElement('div');
        blocker.dataset.walkthroughBlocker = 'true';
        Object.defineProperty(blocker, 'getBoundingClientRect', {
            value: () => ({ x: 0, y: 0, top: 0, right: 100, bottom: 100, left: 0, width: 100, height: 100, toJSON: () => ({}) }),
        });
        document.body.append(blocker);
        const beginManual = vi.spyOn(walkthroughCoordinator, 'beginManual');

        try {
            await fireEvent.click(await screen.findByRole('button', { name: 'Xiam Guide & Tour' }));

            expect(beginManual).not.toHaveBeenCalled();
            expect(screen.queryByRole('button', { name: 'Complete Tour' })).toBeNull();
        } finally {
            blocker.remove();
            beginManual.mockRestore();
        }
    });

    it('renders Setup/Institution/Index page without compiled snippet code in heading', () => {
        render(InstitutionIndex, {
            institution: {
                id: 1,
                code: 'SYN-INST-001',
                name: 'NEXIAM University',
                short_name: 'NEXIAM',
                campus_name: 'Main Campus',
                address: '123 University Ave',
                location: 'Metro Manila',
                contact_number: '+63 2 8123 4567',
                email: 'admissions@nexiam.edu',
                website: 'https://nexiam.edu',
                logo_url: null,
                fallback_monogram: 'N',
            },
            env_defaults: {},
            can_manage: true,
        });

        const heading = screen.getByRole('heading', { level: 1 });
        expect(heading.textContent?.trim()).toBe('Institution Profile & Logo');
        expect(screen.getByText('SYN-INST-001')).toBeTruthy();
        expect(
            screen.getByText(/Official corporate identity, campus location/),
        ).toBeTruthy();
        expect(screen.getByText('Reset Defaults')).toBeTruthy();
        expect(screen.getByText('Save Changes')).toBeTruthy();

        // The user's exact reported bug string:
        expect(document.body.textContent).not.toContain('m=>');
        expect(document.body.textContent).not.toContain('$$slots');
        expect(document.body.textContent).not.toContain('ye(x');
    });
});
