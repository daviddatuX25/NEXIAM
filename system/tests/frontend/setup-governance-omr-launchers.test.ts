// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const pageMock = vi.hoisted(() => ({
    component: 'Setup/Institution/Index',
    url: '/setup/institution',
    props: {
        auth: { user: { id: 1, name: 'Setup Reviewer', email: 'setup@nexiam.test' } },
        flash: {},
        errors: {},
        staff_navigation: [],
        walkthroughProgress: null,
    } as Record<string, unknown>,
}));

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return {
        ...actual,
        usePage: () => pageMock,
        router: {
            ...((actual.router as Record<string, unknown>) ?? {}),
            get: vi.fn(),
            post: vi.fn(),
            put: vi.fn(),
            patch: vi.fn(),
            delete: vi.fn(),
            visit: vi.fn(),
            reload: vi.fn(),
            on: () => () => {},
        },
    };
});

vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({
    default: (anchor: unknown, { children }: { children?: (anchor: unknown) => void }) => children?.(anchor),
}));

vi.mock('@/lib/toast.js', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return {
        ...actual,
        success: vi.fn(),
        error: vi.fn(),
        toastSuccess: vi.fn(),
        toastError: vi.fn(),
    };
});

import InstitutionIndex from '../../resources/js/Pages/Setup/Institution/Index.svelte';
import Departments from '../../resources/js/Pages/Setup/Departments.svelte';
import ProgramHub from '../../resources/js/Pages/Setup/Programs/Hub.svelte';
import ProgramPublicDetails from '../../resources/js/Pages/Setup/ProgramPublicDetails.svelte';
import EducationCatalogIndex from '../../resources/js/Pages/Setup/EducationCatalog/Index.svelte';
import CanonicalIndex from '../../resources/js/Pages/Setup/OmrConfiguration/Canonical/Index.svelte';
import SeatingArrangementsIndex from '../../resources/js/Pages/Setup/SeatingArrangements/Index.svelte';
import OmrTest from '../../resources/js/Pages/Setup/OmrTest.svelte';
import {
    walkthroughCoordinator,
    walkthroughLaunchBlocked,
} from '../../resources/js/lib/walkthrough/coordinator';

function setVisible(element: HTMLElement): void {
    Object.defineProperty(element, 'getBoundingClientRect', {
        configurable: true,
        value: () => ({
            x: 0,
            y: 0,
            top: 0,
            right: 240,
            bottom: 44,
            left: 0,
            width: 240,
            height: 44,
            toJSON: () => ({}),
        }),
    });
}

function setPage(component: string, url: string, props: Record<string, unknown> = {}): void {
    pageMock.component = component;
    pageMock.url = url;
    pageMock.props = {
        auth: { user: { id: 1, name: 'Setup Reviewer', email: 'setup@nexiam.test' } },
        flash: {},
        errors: {},
        staff_navigation: [],
        walkthroughProgress: null,
        ...props,
    };
}

beforeEach(() => {
    localStorage.clear();
    walkthroughCoordinator.cancelActiveSession();
    vi.stubGlobal(
        'matchMedia',
        vi.fn(() => ({
            matches: true,
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
        })),
    );
    vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockImplementation(() => ({
        x: 0,
        y: 0,
        top: 0,
        right: 240,
        bottom: 44,
        left: 0,
        width: 240,
        height: 44,
        toJSON: () => ({}),
    }));
});

afterEach(() => {
    cleanup();
    walkthroughCoordinator.cancelActiveSession();
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
    document.body.replaceChildren();
});

describe('Setup governance and OMR explicit walkthrough launchers and surfaces', () => {
    it('renders explicit launcher, surface, and spotlight anchor on Setup/Institution/Index', async () => {
        const props = {
            institution: {
                id: 1,
                code: 'SYN-INST',
                name: 'Synthetic Institute',
                short_name: 'Synthetic',
                campus_name: 'Main Campus',
                address: '',
                location: '',
                contact_number: '',
                email: '',
                website: '',
                logo_url: null,
                logo_byte_size: null,
                logo_mime: null,
                fallback_monogram: 'S',
            },
            can_manage: true,
        };
        setPage('Setup/Institution/Index', '/setup/institution', props);
        const { container } = render(InstitutionIndex, { props });

        const trigger = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
        const surface = container.querySelector('[data-xiam-surface="page:Setup/Institution/Index"]');
        expect(surface).not.toBeNull();
        expect(surface?.querySelectorAll('[data-tour="setup-institution-profile-heading"][data-tour-spotlight]')).toHaveLength(1);

        await fireEvent.click(trigger);
        expect(await screen.findByRole('region', { name: 'Xiam walkthrough' })).toBeTruthy();
    });

    it('renders explicit launcher, surface, and spotlight anchor on Setup/Departments', async () => {
        const props = {
            departments: [],
            eligible_deans: [],
            office_rooms: [],
            office_mapping_available: false,
        };
        setPage('Setup/Departments', '/setup/departments', props);
        const { container } = render(Departments, { props });

        const trigger = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
        const surface = container.querySelector('[data-xiam-surface="page:Setup/Departments"]');
        expect(surface).not.toBeNull();
        expect(surface?.querySelectorAll('[data-tour="departments-heading"][data-tour-spotlight]')).toHaveLength(1);

        await fireEvent.click(trigger);
        expect(await screen.findByRole('region', { name: 'Xiam walkthrough' })).toBeTruthy();
    });

    it('renders explicit launcher, surface, and spotlight anchor on Setup/Programs/Hub', async () => {
        const props = {
            program: {
                id: 12,
                code: 'BSCS',
                name: 'Bachelor of Science in Computer Science',
                department: { name: 'Computing' },
            },
            cycles: [],
            selected_cycle_id: null,
            can_manage_quota: false,
            announcements: [],
            policies: [],
            benchmarks: null,
        };
        setPage('Setup/Programs/Hub', '/setup/programs/12/hub', props);
        const { container } = render(ProgramHub, { props });

        const trigger = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
        const surface = container.querySelector('[data-xiam-surface="page:Setup/Programs/Hub"]');
        expect(surface).not.toBeNull();
        expect(surface?.querySelectorAll('[data-tour="program-governance-heading"][data-tour-spotlight]')).toHaveLength(1);

        await fireEvent.click(trigger);
        expect(await screen.findByRole('region', { name: 'Xiam walkthrough' })).toBeTruthy();
    });

    it('renders explicit text-only launcher and dirty form guard on Setup/ProgramPublicDetails', async () => {
        const props = {
            program: { id: 12, code: 'BSCS', name: 'Bachelor of Science in Computer Science' },
            profile: {
                short_description: 'Short summary',
                description: 'Full description for program profile.',
                photos: [],
                revision: 2,
                is_published: false,
            },
            revision: 2,
            published_revision: 1,
            canPublish: true,
        };
        setPage('Setup/ProgramPublicDetails', '/setup/programs/12/public-details', props);
        const { container } = render(ProgramPublicDetails, { props });

        const surface = container.querySelector('[data-xiam-surface="page:Setup/ProgramPublicDetails"]');
        expect(surface).not.toBeNull();
        expect(container.querySelector('[data-tour]')).toBeNull();

        const trigger = screen.getByRole('button', { name: 'Show Me: Public Program Details Guide' });
        await fireEvent.click(trigger);
        expect(await screen.findByRole('region', { name: 'Xiam walkthrough' })).toBeTruthy();
        await fireEvent.click(screen.getByRole('button', { name: 'Close tour' }));

        const form = container.querySelector<HTMLFormElement>('form')!;
        expect(form.dataset.walkthroughDirty).toBe('false');
        setVisible(form);
        await fireEvent.input(screen.getByTestId('short-description'), { target: { value: 'Edited short summary' } });
        expect(form.dataset.walkthroughDirty).toBe('true');
        expect(walkthroughLaunchBlocked()).toBe(true);

        await fireEvent.click(trigger);
        expect(screen.queryByRole('region', { name: 'Xiam walkthrough' })).toBeNull();
    });

    it('renders explicit category-scoped launcher, surface, and spotlight anchor on Setup/EducationCatalog/Index', async () => {
        const props = {
            category: 'schools' as const,
            entries: [],
            pagination: { current_page: 1, last_page: 1, total: 0 },
            can_manage: true,
        };
        setPage('Setup/EducationCatalog/Index', '/setup/education-catalogs/schools', props);
        const { container } = render(EducationCatalogIndex, { props });

        const trigger = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
        const surface = container.querySelector('[data-xiam-surface="page:Setup/EducationCatalog/Index"]');
        expect(surface).not.toBeNull();
        expect(surface?.querySelectorAll('[data-tour="setup-education-catalog-overview"][data-tour-spotlight]')).toHaveLength(1);

        await fireEvent.click(trigger);
        const dialog = await screen.findByRole('region', { name: 'Xiam walkthrough' });
        expect(dialog.textContent).toContain('Schools');
    });

    it('renders explicit launcher, surface, and spotlight anchors on Setup/OmrConfiguration/Canonical/Index', async () => {
        const props = {
            drafts: [],
            ready_answer_sheets: [],
            create_url: '/setup/exam-materials/answer-sheets',
            kit_context: null,
            selected_template_version_id: null,
        };
        setPage('Setup/OmrConfiguration/Canonical/Index', '/setup/exam-materials/answer-sheets', props);
        const { container } = render(CanonicalIndex, { props });

        const trigger = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
        const surface = container.querySelector('[data-xiam-surface="page:Setup/OmrConfiguration/Canonical/Index"]');
        expect(surface).not.toBeNull();
        expect(surface?.querySelectorAll('[data-tour="omr-ready-answer-sheets"][data-tour-spotlight]')).toHaveLength(1);
        expect(surface?.querySelectorAll('[data-tour="omr-answer-sheet-drafts"][data-tour-spotlight]')).toHaveLength(1);

        await fireEvent.click(trigger);
        expect(await screen.findByRole('region', { name: 'Xiam walkthrough' })).toBeTruthy();
    });

    it('renders explicit launcher, surface, and spotlight anchor on Setup/SeatingArrangements/Index', async () => {
        const props = { arrangements: [], filters: {} };
        setPage('Setup/SeatingArrangements/Index', '/setup/seating-arrangements', props);
        const { container } = render(SeatingArrangementsIndex, { props });

        const trigger = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
        const surface = container.querySelector('[data-xiam-surface="page:Setup/SeatingArrangements/Index"]');
        expect(surface).not.toBeNull();
        expect(surface?.querySelectorAll('[data-tour="setup-seating-arrangements-heading"][data-tour-spotlight]')).toHaveLength(1);

        await fireEvent.click(trigger);
        expect(await screen.findByRole('region', { name: 'Xiam walkthrough' })).toBeTruthy();
    });

    it('renders explicit launcher, surface, and spotlight anchor on Setup/OmrTest', async () => {
        const props = { test_kit_context: null };
        setPage('Setup/OmrTest', '/setup/exam-materials/omr-test', props);
        const { container } = render(OmrTest, { props });

        const trigger = screen.getByRole('button', { name: 'Xiam Guide & Tour' });
        const surface = container.querySelector('[data-xiam-surface="page:Setup/OmrTest"]');
        expect(surface).not.toBeNull();
        expect(surface?.querySelectorAll('[data-tour="omr-kit-required"][data-tour-spotlight]')).toHaveLength(1);

        await fireEvent.click(trigger);
        expect(await screen.findByRole('region', { name: 'Xiam walkthrough' })).toBeTruthy();
    });
});
