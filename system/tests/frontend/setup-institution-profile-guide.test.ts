// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import type { TourDefinition } from '../../resources/js/lib/walkthrough/types';
const pageMock = vi.hoisted(() => ({
    component: 'Setup/Institution/Index',
    url: '/setup/institution',
    props: {
        auth: { user: { id: 1, name: 'Institution Admin', email: 'admin@nexiam.test' } },
        flash: {},
        staff_navigation: [],
        walkthroughProgress: null,
    },
}));
const mockRouter = vi.hoisted(() => ({
    get: vi.fn(),
    post: vi.fn(),
    put: vi.fn(),
    patch: vi.fn(),
    delete: vi.fn(),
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

import InstitutionIndex from '../../resources/js/Pages/Setup/Institution/Index.svelte';
import { walkthroughLaunchBlocked } from '../../resources/js/lib/walkthrough/coordinator';
import { buildSetupInstitutionProfileGuide } from '../../resources/js/lib/walkthrough/tours/setup-institution-profile';

function guideText(guide: TourDefinition): string {
    return guide.steps.map((step) => step.text).join(' ');
}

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

beforeEach(() => {
    mockRouter.get.mockReset();
    mockRouter.post.mockReset();
    mockRouter.put.mockReset();
    mockRouter.patch.mockReset();
    mockRouter.delete.mockReset();
    mockRouter.visit.mockReset();
    mockRouter.reload.mockReset();
    pageMock.component = 'Setup/Institution/Index';
    pageMock.url = '/setup/institution';
    vi.stubGlobal('matchMedia', vi.fn(() => ({
        matches: true,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
    })));
});

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
    document.body.replaceChildren();
});

describe('setup institution profile guide', () => {
    it('explains editable profile sections and separates preview from persistence and publication', () => {
        const guide = buildSetupInstitutionProfileGuide({
            hasLogo: true,
            isDirty: false,
            isSaving: false,
            isUploadingLogo: false,
        });
        const text = guideText(guide);

        expect(guide.id).toBe('page:Setup/Institution/Index');
        expect(guide.start).toBe('overview');
        const firstTarget = guide.steps[0].target;
        expect(
            firstTarget && typeof firstTarget !== 'function'
                ? firstTarget.dataTour
                : undefined,
        ).toBe('setup-institution-profile-identity');
        expect(text).toContain('institutional identity, campus/location, admissions contact channels, and official branding');
        expect(text).toContain('live header simulation is only a preview');
        expect(text).toContain('does not publish the public site');
        expect(text).toContain('server authorization and validation remain authoritative');
        expect(guide.steps.map((step) => {
            const target = step.target;
            return typeof target !== 'function' ? target?.dataTour : undefined;
        })).toEqual([
            'setup-institution-profile-identity',
            'setup-institution-profile-preview',
            'setup-institution-profile-actions',
        ]);
        expect(text).not.toMatch(/@|https?:\/\/|\.png|\.jpe?g|\.webp/i);
    });

    it('describes dirty and pending state without exposing input values', () => {
        const guide = buildSetupInstitutionProfileGuide({
            hasLogo: false,
            isDirty: true,
            isSaving: true,
            isUploadingLogo: false,
        });
        const text = guideText(guide);

        expect(text).toContain('Profile fields contain unsaved changes');
        expect(text).toContain('A profile save or logo upload is in progress');
        expect(text).toContain('monogram fallback');
        expect(text).not.toContain('example.com');
    });

    it('blocks the actual profile form while edits and saves are pending', async () => {
        const view = render(InstitutionIndex, {
            props: {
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
            },
        });
        const form = view.container.querySelector<HTMLFormElement>('form');

        expect(form).not.toBeNull();
        setVisible(form!);
        expect(form?.dataset.walkthroughDirty).toBe('false');
        expect(walkthroughLaunchBlocked()).toBe(false);

        await fireEvent.input(screen.getByLabelText(/Full Official Name/), {
            target: { value: 'Updated Synthetic Institute' },
        });
        expect(form?.dataset.walkthroughDirty).toBe('true');
        expect(walkthroughLaunchBlocked()).toBe(true);

        await fireEvent.click(screen.getByRole('button', { name: 'Save Changes' }));
        expect(mockRouter.put).toHaveBeenCalledOnce();
        expect(form?.dataset.walkthroughDirty).toBe('true');
        expect(walkthroughLaunchBlocked()).toBe(true);
    });
});
