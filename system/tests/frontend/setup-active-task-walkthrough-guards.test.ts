// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const pageMock = vi.hoisted(() => ({
    component: 'Setup/Cycles',
    url: '/setup/cycles',
    props: {
        auth: { user: { id: 1, name: 'Setup Reviewer', email: 'setup.reviewer@nexiam.test' } },
        flash: {},
        staff_navigation: [],
        walkthroughProgress: null,
    },
}));

const mockRouter = vi.hoisted(() => ({
    get: vi.fn(),
    post: vi.fn(),
    patch: vi.fn(),
    put: vi.fn(),
    reload: vi.fn(),
    visit: vi.fn(),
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

import ApplicationSuggestions from '../../resources/js/Pages/Setup/ApplicationSuggestions.svelte';
import Cycles from '../../resources/js/Pages/Setup/Cycles.svelte';
import IntakeFields from '../../resources/js/Pages/Setup/IntakeFields.svelte';
import Quotas from '../../resources/js/Pages/Setup/Quotas.svelte';
import RequirementsIndex from '../../resources/js/Pages/Setup/Requirements/Index.svelte';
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

function requestOptions(call: unknown[]): { onFinish?: () => void } {
    return call[2] as { onFinish?: () => void };
}

function expectVisiblePageBlocker(root: HTMLElement | null): void {
    expect(root).not.toBeNull();
    expect(root?.dataset.walkthroughBlocker).toBe('true');
    setVisible(root!);
    expect(walkthroughLaunchBlocked()).toBe(true);
}

beforeEach(() => {
    mockRouter.get.mockReset();
    mockRouter.post.mockReset();
    mockRouter.patch.mockReset();
    mockRouter.put.mockReset();
    mockRouter.reload.mockReset();
    mockRouter.visit.mockReset();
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

describe('Setup walkthrough task guards', () => {
    it('blocks replay while academic-cycle activation is in flight', async () => {
        pageMock.component = 'Setup/Cycles';
        pageMock.url = '/setup/cycles';
        const view = render(Cycles, {
            props: {
                cycles: [
                    {
                        id: 4,
                        label: 'AY 2026–2027 · First semester',
                        application_window: 'October 1–31',
                        is_active: false,
                    },
                ],
            },
        });

        await fireEvent.click(screen.getByRole('button', { name: 'Activate' }));
        const root = view.container.querySelector<HTMLElement>(
            '[data-xiam-surface="page:Setup/Cycles"]',
        );

        expectVisiblePageBlocker(root);
        expect(mockRouter.post).toHaveBeenCalledWith(
            '/setup/cycles/4/activate',
            {},
            expect.any(Object),
        );
        requestOptions(mockRouter.post.mock.calls[0] as unknown[]).onFinish?.();
        await waitFor(() =>
            expect(root?.dataset.walkthroughBlocker).toBe('false'),
        );
    });

    it('blocks replay while a requirement activation request is in flight', async () => {
        pageMock.component = 'Setup/Requirements/Index';
        pageMock.url = '/setup/requirements';
        const view = render(RequirementsIndex, {
            props: {
                page_state: 'ready',
                requirements: [
                    {
                        id: 8,
                        code: 'SYN-DOC',
                        label: 'Synthetic supporting document',
                        applicant_track: 'freshman',
                        item_kind: 'document',
                        is_mandatory: true,
                        is_active: true,
                        sort_order: 1,
                        version: 2,
                        details_plain_text: '',
                    },
                ],
                filters: {},
                tracks: [],
                kinds: [],
            },
        });
        const trigger = screen.getAllByRole('button', {
            name: 'Document requirement actions for Synthetic supporting document',
        })[0];

        await fireEvent.click(trigger);
        await fireEvent.click(screen.getAllByRole('menuitem', { name: 'Deactivate' })[0]);
        const root = view.container.querySelector<HTMLElement>(
            '[data-xiam-surface="page:Setup/Requirements/Index"]',
        );

        expectVisiblePageBlocker(root);
        expect(mockRouter.patch).toHaveBeenCalledWith(
            '/setup/requirements/8/toggle-active',
            expect.objectContaining({ is_active: false, expected_version: 2 }),
            expect.any(Object),
        );
        requestOptions(mockRouter.patch.mock.calls[0] as unknown[]).onFinish?.();
        await waitFor(() =>
            expect(root?.dataset.walkthroughBlocker).toBe('false'),
        );
    });

    it('blocks replay while an intake cycle change is loading', async () => {
        pageMock.component = 'Setup/IntakeFields';
        pageMock.url = '/setup/intake-fields?cycle_id=4';
        const view = render(IntakeFields, {
            props: {
                cycles: [
                    { id: 4, label: 'AY 2026–2027 · First semester', is_active: true },
                    { id: 5, label: 'AY 2027–2028 · First semester', is_active: false },
                ],
                selected_cycle_id: 4,
                grouped_policies: {
                    identity: [
                        {
                            field_key: 'first_name',
                            label: 'First name',
                            field_group: 'identity',
                            requirement_level: 'required',
                            is_mandatory_floor: true,
                        },
                    ],
                },
                capabilities: { requirements: true },
            },
        });

        await fireEvent.change(view.container.querySelector('#cycle-picker')!, {
            target: { value: '5' },
        });
        const root = view.container.querySelector<HTMLElement>(
            '[data-xiam-surface="page:Setup/IntakeFields"]',
        );

        expectVisiblePageBlocker(root);
        expect(mockRouter.get).toHaveBeenCalledWith(
            '/setup/intake-fields',
            { cycle_id: '5' },
            expect.any(Object),
        );
        requestOptions(mockRouter.get.mock.calls[0] as unknown[]).onFinish?.();
        await waitFor(() =>
            expect(root?.dataset.walkthroughBlocker).toBe('false'),
        );
    });

    it('blocks replay while cycle-level intake delegation is saving', async () => {
        pageMock.component = 'Setup/IntakeFields';
        pageMock.url = '/setup/intake-fields?cycle_id=4';
        const view = render(IntakeFields, {
            props: {
                cycles: [{ id: 4, label: 'AY 2026–2027 · First semester' }],
                selected_cycle_id: 4,
                grouped_policies: {},
                allow_guidance_all_in_one_intake: false,
            },
        });

        await fireEvent.click(
            screen.getByRole('checkbox', {
                name: 'Allow Guidance All-in-One application delegation for this academic cycle',
            }),
        );
        const root = view.container.querySelector<HTMLElement>(
            '[data-xiam-surface="page:Setup/IntakeFields"]',
        );

        expectVisiblePageBlocker(root);
        expect(mockRouter.put).toHaveBeenCalledWith(
            '/setup/cycles/4/guidance-delegation',
            { allow_guidance_all_in_one_intake: true },
            expect.any(Object),
        );
        requestOptions(mockRouter.put.mock.calls[0] as unknown[]).onFinish?.();
        await waitFor(() =>
            expect(root?.dataset.walkthroughBlocker).toBe('false'),
        );
    });

    it('blocks replay while quota context is loading', async () => {
        pageMock.component = 'Setup/Quotas';
        pageMock.url = '/setup/quotas?cycle_id=4';
        const view = render(Quotas, {
            props: {
                cycle: { id: 4, staff_label: 'AY 2026–2027 · First semester' },
                cycles: [
                    { id: 4, staff_label: 'AY 2026–2027 · First semester' },
                    { id: 5, staff_label: 'AY 2027–2028 · First semester' },
                ],
                quota_projections: [],
                selected_program: null,
            },
        });
        mockRouter.get.mockImplementation((_url, _data, options) => {
            options?.onStart?.();
        });

        await fireEvent.change(
            screen.getByRole('combobox', { name: 'Academic year and semester' }),
            { target: { value: '5' } },
        );
        const root = view.container.querySelector<HTMLElement>(
            '[data-xiam-surface="page:Setup/Quotas"]',
        );

        expectVisiblePageBlocker(root);
        expect(mockRouter.get).toHaveBeenCalledWith(
            '/setup/quotas',
            { cycle_id: '5' },
            expect.any(Object),
        );
        requestOptions(mockRouter.get.mock.calls[0] as unknown[]).onFinish?.();
        await waitFor(() =>
            expect(root?.dataset.walkthroughBlocker).toBe('false'),
        );
    });

    it('blocks replay while an application suggestion draft is being saved', async () => {
        pageMock.component = 'Setup/ApplicationSuggestions';
        pageMock.url = '/setup/application-suggestions';
        const view = render(ApplicationSuggestions, {
            props: {
                suggestion_lists: {
                    schools: { entries: [], revision: 1 },
                    shs: { entries: [], revision: 1 },
                    programs: { entries: [], revision: 1 },
                    cultural_groups: { entries: [], revision: 1 },
                },
                education_catalogs: {
                    enabled: false,
                    schools: [],
                    strands: [],
                    previous_courses: [],
                },
            },
        });

        await fireEvent.input(view.container.querySelector('#suggestion-lines')!, {
            target: { value: 'Synthetic School | SS' },
        });
        await fireEvent.click(screen.getByRole('button', { name: 'Save' }));
        const root = view.container.querySelector<HTMLElement>(
            '[data-xiam-surface="page:Setup/ApplicationSuggestions"]',
        );

        expectVisiblePageBlocker(root);
        expect(mockRouter.put).toHaveBeenCalledWith(
            '/setup/application-suggestions',
            expect.objectContaining({ category: 'schools' }),
            expect.any(Object),
        );
        requestOptions(mockRouter.put.mock.calls[0] as unknown[]).onFinish?.();
        await waitFor(() =>
            expect(root?.dataset.walkthroughBlocker).toBe('false'),
        );
    });
});
