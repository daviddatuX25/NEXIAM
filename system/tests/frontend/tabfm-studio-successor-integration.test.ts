// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({
    routerBefore: vi.fn(),
    calibratorProps: [] as Array<Record<string, unknown>>,
}));

vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({
    default: (anchor: unknown, { children }: { children?: (anchor: unknown) => void }) => children?.(anchor),
}));
vi.mock('@/Components/kit/PageHeaderBar.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/InfoPopover.svelte', () => ({ default: () => null }));
vi.mock('@/Components/admission-support/TabFmBenchmarkCalibrator.svelte', () => ({
    default: (_anchor: unknown, props: Record<string, unknown>) => {
        mocks.calibratorProps.push(props);
    },
}));
vi.mock('@/Components/admission-support/BenchmarkDraftConflictPanel.svelte', () => ({ default: () => null }));
vi.mock('@/Components/admission-support/TabFmRevisionCompare.svelte', () => ({ default: () => null }));
vi.mock('@/Components/admission-support/TabFmStickyNoteBoard.svelte', () => ({ default: () => null }));
vi.mock('@/Components/admission-support/TabFmResultView.svelte', () => ({ default: () => null }));
vi.mock('@/Components/admission-support/GovernanceDiscussionPanel.svelte', () => ({ default: () => null }));
vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return {
        ...actual,
        router: {
            on: mocks.routerBefore,
            replace: vi.fn(),
            get: vi.fn(),
            reload: vi.fn(),
        },
    };
});

import TabFmStudio from '../../resources/js/Pages/Setup/AdmissionSupport/TabFmStudio.svelte';

beforeEach(() => {
    mocks.routerBefore.mockImplementation(() => () => {});
});

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
    vi.clearAllMocks();
    mocks.calibratorProps.length = 0;
    window.history.replaceState(null, '', '/');
});
function governance(overrides: Record<string, unknown> = {}) {
    return {
        selected_program: { id: 7, code: 'BSIT', name: 'Information Technology' },
        selected_cycle: { id: 9, name: '2026–2027', staff_label: '2026–2027 · 1st Semester' },
        initial_tab: 'calibrate',
        successor_authoring_enabled: false,
        capabilities: {
            'admission.benchmark.governance.view': true,
            'admission.benchmark.draft.edit': true,
            'admission.benchmark.preview': true,
            'admission.advising-note.view': true,
            'admission.advising-note.draft.edit': true,
            'admission.governance-discussion.benchmark.read': true,
        },
        programs: [],
        cycles: [],
        schema_features: [],
        input_schema: { subjects: [], activities: [] },
        aptitude_areas: [],
        notes: { items: [], pagination: null, counts: null },
        discussion: { benchmark: { items: [], pagination: null } },
        ...overrides,
    };
}

function currentSuccessorDraftResponse() {
    return {
        status: 'success',
        draft: {
            draft_identity: 'draft-one',
            current_revision_id: 'revision-one',
            current_version: 1,
            revision: {
                revision_identity: 'revision-one',
                version: 1,
                content: { categories: { highly: { gwa: { from: 85, to: 95 } } } },
            },
        },
    };
}

describe('TabFM Studio successor integration', () => {

    it('preserves successor input across Notes and Discussion', async () => {
        vi.stubGlobal('fetch', vi.fn(async () => new Response(JSON.stringify(currentSuccessorDraftResponse()), { status: 200 })));
        render(TabFmStudio, {
            props: {
                governance: governance({
                    successor_authoring_enabled: true,
                    active_set: { id: 22, version: 4 },
                }),
            },
        });

        await fireEvent.click(await screen.findByRole('tab', { name: 'GWA' }));
        expect(await screen.findByLabelText('GWA From')).toHaveProperty('value', '85');
        await fireEvent.input(screen.getByLabelText('GWA From'), {
            target: { value: '88' },
        });
        await fireEvent.click(screen.getByRole('tab', { name: /Advising Notes/ }));
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '88');
        await fireEvent.click(screen.getByRole('tab', { name: 'Discussion' }));
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '88');
        await fireEvent.click(screen.getByRole('tab', { name: /^Benchmarks/ }));
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '88');

    });


    it('blocks Back and an Inertia visit when successor input is unsaved', async () => {
        vi.stubGlobal('fetch', vi.fn(async () => new Response(JSON.stringify(currentSuccessorDraftResponse()), { status: 200 })));
        let beforeHandler: ((event: { detail: { visit: { url: string; method: string } }; preventDefault: () => void }) => void) | undefined;
        mocks.routerBefore.mockImplementation((_name: string, handler: typeof beforeHandler) => {
            beforeHandler = handler;
            return () => {};
        });
        render(TabFmStudio, { props: { governance: governance({ successor_authoring_enabled: true }) } });

        await screen.findByLabelText('GWA From');
        await fireEvent.click(screen.getByRole('tab', { name: 'GWA' }));
        await fireEvent.input(screen.getByLabelText('GWA From'), {
            target: { value: '91' },
        });
        const confirm = vi.spyOn(window, 'confirm').mockReturnValue(false);
        window.dispatchEvent(new PopStateEvent('popstate'));
        expect(confirm).toHaveBeenCalledOnce();
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '91');
        const preventDefault = vi.fn();
        beforeHandler?.({ detail: { visit: { url: '/setup', method: 'get' } }, preventDefault });
        expect(preventDefault).toHaveBeenCalledOnce();
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '91');
    });

});
