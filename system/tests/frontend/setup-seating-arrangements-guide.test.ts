// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { router } from '@inertiajs/svelte';
import { walkthroughLaunchBlocked } from '../../resources/js/lib/walkthrough/coordinator';
import type { TourDefinition } from '../../resources/js/lib/walkthrough/types';
import {
    buildSetupSeatingArrangementFormGuide,
    buildSetupSeatingArrangementsGuide,
} from '../../resources/js/lib/walkthrough/tours/setup-seating-arrangements';

const mocks = vi.hoisted(() => ({
    page: { component: 'Setup/SeatingArrangements/Create', url: '/setup/seating-arrangements/create', props: {} as Record<string, unknown> },
}));
vi.mock('@inertiajs/svelte', async (importOriginal) => ({
    ...await importOriginal<Record<string, unknown>>(),
    usePage: () => mocks.page,
}));
vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({
    default: (anchor: unknown, { children }: { children?: (anchor: unknown) => void }) => children?.(anchor),
}));

import Index from '../../resources/js/Pages/Setup/SeatingArrangements/Index.svelte';
import Create from '../../resources/js/Pages/Setup/SeatingArrangements/Create.svelte';
import Edit from '../../resources/js/Pages/Setup/SeatingArrangements/Edit.svelte';

const room = { id: 1, name: 'Synthetic private room', capacity: 40, is_active: true };
const arrangement = {
    id: 2, name: 'Synthetic private layout', rows: 5, columns: 6,
    booklet_pattern: 'checkerboard', availability_mode: 'selected_rooms', room_ids: [1],
    is_active: true, lock_version: 3,
};
const copy = (guide: TourDefinition) => guide.steps.map((step) => step.text).join(' ');

beforeEach(() => {
    localStorage.clear();
    vi.stubGlobal('matchMedia', vi.fn(() => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() })));
    vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockImplementation(() => ({
        x: 0, y: 0, top: 0, right: 240, bottom: 44, left: 0, width: 240, height: 44, toJSON: () => ({}),
    }));
    vi.spyOn(router, 'post').mockImplementation(() => undefined);
    vi.spyOn(router, 'put').mockImplementation(() => undefined);
});
afterEach(() => {
    cleanup();
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
});

describe('seating arrangement guide definitions', () => {
    it('distinguishes empty, filtered-empty and populated layouts without quoting records', () => {
        expect(copy(buildSetupSeatingArrangementsGuide({ arrangements: [] }))).toContain('No seating arrangements are shown');
        expect(copy(buildSetupSeatingArrangementsGuide({ arrangements: { data: [] }, filters: { search: 'Private search' } }))).toContain('current filters');
        const guide = buildSetupSeatingArrangementsGuide({ arrangements: { data: [arrangement] } });
        expect(copy(guide)).toContain('reusable layouts');
        expect(copy(guide)).not.toContain(arrangement.name);
        expect(guide.steps.flatMap((step) => step.target ? [step.target.dataTour] : [])).toEqual([
            'setup-seating-arrangements-heading',
            'setup-seating-arrangements-filters',
            'setup-seating-arrangements-actions',
        ]);
    });

    it.each(['denied', 'loading', 'error'])('keeps the %s branch text-only and does not promise access', (page_state) => {
        const guide = buildSetupSeatingArrangementsGuide({ page_state, arrangements: [arrangement] });
        expect(guide.steps.every((step) => !step.target)).toBe(true);
        expect(copy(guide)).not.toContain('Open a listed arrangement');
    });

    it('keeps current keys, revision and overview progress identity across states', () => {
        for (const [mode, key] of [['create', 'Create'], ['edit', 'Edit']] as const) {
            const guide = buildSetupSeatingArrangementFormGuide(mode, { arrangement, rooms: [room] });
            expect(guide.id).toBe(`page:Setup/SeatingArrangements/${key}`);
            expect(guide.revision).toBe(2);
            expect(guide.start).toBe('overview');
            expect(guide.steps[0].id).toBe('overview');
        }
        expect(buildSetupSeatingArrangementsGuide().id).toBe('page:Setup/SeatingArrangements/Index');
    });

    it('explains clean valid, incomplete and incompatible form states without exposing details', () => {
        const valid = buildSetupSeatingArrangementFormGuide('edit', { arrangement, rooms: [room] });
        const incomplete = buildSetupSeatingArrangementFormGuide('create', { rooms: [] });
        const invalid = buildSetupSeatingArrangementFormGuide('edit', { arrangement, rooms: [{ ...room, capacity: 10 }] });
        expect(copy(valid)).toContain('compatible');
        expect(valid.steps.flatMap((step) => step.target?.dataTour ?? [])).toEqual([
            'setup-seating-form-actions',
            'setup-seating-form-compatibility',
            'setup-seating-form-preview',
        ]);
        expect(copy(incomplete)).toContain('Complete the required details');
        expect(copy(invalid)).toContain('room selection');
        for (const guide of [incomplete, invalid]) {
            expect(guide.steps.every((step) => !step.target)).toBe(true);
            expect(guide.steps.every((step) => step.advance.kind === 'next')).toBe(true);
            expect(copy(guide)).toContain('not a live assignment');
            expect(copy(guide)).not.toContain(room.name);
            expect(copy(guide)).not.toContain(arrangement.name);
        }
    });

    it('describes missing selections and conflicts without suggesting a save or assignment', () => {
        const missing = buildSetupSeatingArrangementFormGuide('edit', { arrangement: { ...arrangement, room_ids: [] }, rooms: [room] });
        const conflict = buildSetupSeatingArrangementFormGuide('edit', { arrangement, rooms: [room], conflict: { version: 4 } });
        expect(copy(missing)).toContain('room selection');
        expect(copy(conflict)).toContain('conflict');
        expect(copy(conflict)).toContain('published manifests');
    });
});

describe('seating arrangement manual replay', () => {
    it('uses only singleton layout landmarks, never the layout rows', async () => {
        const props = { arrangements: [arrangement], filters: {} };
        mocks.page = { component: 'Setup/SeatingArrangements/Index', url: '/setup/seating-arrangements', props };
        const { container } = render(Index, props);
        expect(await screen.findByRole('button', { name: 'Xiam Guide & Tour' })).toBeTruthy();
        expect(screen.getAllByRole('button', { name: 'Xiam Guide & Tour' })).toHaveLength(1);
        const anchors = [...container.querySelectorAll('[data-tour-spotlight]')];
        expect(anchors.map((a) => a.getAttribute('data-tour'))).toEqual([
            'setup-seating-arrangements-heading',
            'setup-seating-arrangements-actions',
            'setup-seating-arrangements-filters',
        ]);
        expect(anchors.every((a) => a.closest('tbody, [role="gridcell"]') === null)).toBe(true);
    });

    it.each(['create', 'edit'] as const)('replays an untouched %s form without saving, assigning or changing entries', async (mode) => {
        const props = { arrangement: mode === 'edit' ? arrangement : null, rooms: [room] };
        mocks.page = {
            component: `Setup/SeatingArrangements/${mode === 'edit' ? 'Edit' : 'Create'}`,
            url: mode === 'edit' ? '/setup/seating-arrangements/2/edit' : '/setup/seating-arrangements/create', props,
        };
        const { container } = render(mode === 'edit' ? Edit : Create, props);
        const form = container.querySelector('form')!;
        expect(form.dataset.walkthroughDirty).toBe('false');
        expect(walkthroughLaunchBlocked()).toBe(false);
        const name = screen.getByLabelText('Arrangement name') as HTMLInputElement;
        const initial = name.value;
        const replay = await screen.findByRole('button', { name: 'Xiam Guide & Tour' });
        expect(screen.getAllByRole('button', { name: 'Xiam Guide & Tour' })).toHaveLength(1);
        replay.focus();
        await fireEvent.click(replay);
        expect(await screen.findByRole('region', { name: 'Xiam walkthrough' })).toBeTruthy();
        expect([...container.querySelectorAll('[data-tour-spotlight]')].map((a) => a.getAttribute('data-tour'))).toEqual([
            'setup-seating-form-actions',
            'setup-seating-form-preview',
            'setup-seating-form-compatibility',
        ]);
        expect(name.value).toBe(initial);
        expect(router.post).not.toHaveBeenCalled();
        expect(router.put).not.toHaveBeenCalled();
    });

    it('blocks dirty form replay and protected task dialogs without saving or assigning', async () => {
        const props = { arrangement, rooms: [room] };
        mocks.page = { component: 'Setup/SeatingArrangements/Edit', url: '/setup/seating-arrangements/2/edit', props };
        const { container } = render(Edit, props);
        const replay = await screen.findByRole('button', { name: 'Xiam Guide & Tour' });
        const task = document.createElement('div');
        task.setAttribute('role', 'dialog');
        task.setAttribute('aria-modal', 'true');
        document.body.append(task);
        replay.focus();
        await fireEvent.click(replay);
        expect(screen.queryByRole('region', { name: 'Xiam walkthrough' })).toBeNull();
        task.remove();
        await fireEvent.input(screen.getByLabelText('Arrangement name'), { target: { value: 'Changed layout' } });
        await waitFor(() => expect(container.querySelector('form')?.dataset.walkthroughDirty).toBe('true'));
        replay.focus();
        await fireEvent.click(replay);
        expect(screen.queryByRole('region', { name: 'Xiam walkthrough' })).toBeNull();
        expect(walkthroughLaunchBlocked()).toBe(true);
        expect(router.post).not.toHaveBeenCalled();
        expect(router.put).not.toHaveBeenCalled();
    });
});

it('keeps invalid dimensions and unavailable rooms text-only', () => {
    for (const rows of [0, 501, 1.5]) {
        const guide = buildSetupSeatingArrangementFormGuide('edit', {
            arrangement: { ...arrangement, rows, availability_mode: 'all_rooms' },
            rooms: [room],
        });
        expect(copy(guide)).toContain('Complete the required details');
        expect(guide.steps.every((step) => !step.target)).toBe(true);
    }
    const guide = buildSetupSeatingArrangementFormGuide('edit', {
        arrangement: { ...arrangement, availability_mode: 'all_rooms' }, rooms: [],
    });
    expect(copy(guide)).toContain('No active room options');
});

it('yields to the real form processing lifecycle and permits replay again when it finishes', async () => {
    const props = { arrangement, rooms: [room] };
    mocks.page = { component: 'Setup/SeatingArrangements/Edit', url: '/setup/seating-arrangements/2/edit', props };
    let finish: (() => void) | undefined;
    vi.mocked(router.put).mockImplementation((_url, _data, options) => {
        if (options?.onStart) Reflect.apply(options.onStart, undefined, []);
        finish = () => {
            if (options?.onFinish) Reflect.apply(options.onFinish, undefined, []);
        };
    });
    const { container } = render(Edit, props);
    const replay = await screen.findByRole('button', { name: 'Xiam Guide & Tour' });
    const form = container.querySelector('form')!;
    // Exercise Inertia's callbacks through an intercepted synthetic request; no network save occurs.
    await fireEvent.submit(form);
    await waitFor(() => expect(form.dataset.walkthroughBlocker).toBe('true'));
    expect(form.dataset.walkthroughDirty).toBe('false');
    vi.mocked(router.put).mockClear();
    const progressBefore = Object.entries(localStorage);
    replay.focus();
    await fireEvent.click(replay);
    expect(screen.queryByRole('region', { name: 'Xiam walkthrough' })).toBeNull();
    expect(Object.entries(localStorage)).toEqual(progressBefore);
    expect(router.put).not.toHaveBeenCalled();
    expect(router.post).not.toHaveBeenCalled();
    finish?.();
    await waitFor(() => expect(form.dataset.walkthroughBlocker).toBe('false'));
    expect(walkthroughLaunchBlocked()).toBe(false);
    await fireEvent.click(replay);
    expect(await screen.findByRole('region', { name: 'Xiam walkthrough' })).toBeTruthy();
    expect(router.put).not.toHaveBeenCalled();
});
