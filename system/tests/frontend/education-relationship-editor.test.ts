// @vitest-environment jsdom

import { afterEach, describe, expect, it, vi } from 'vitest';
import {
    cleanup,
    fireEvent,
    render,
    within,
    type RenderResult,
} from '@testing-library/svelte';
import EducationRelationshipEditor from '../../resources/js/Components/admission-support/EducationRelationshipEditor.svelte';

afterEach(() => cleanup());

const sources = [
    {
        id: 201,
        version: 1,
        pathway: 'new' as const,
        label: 'Computer Studies',
        source_namespace: 'SHS',
        source_key: 'studies',
        classification: 'strand',
        active: true,
    },
    {
        id: 202,
        version: 2,
        pathway: 'new' as const,
        label: 'Computer Studies',
        source_namespace: 'SHS_ARCHIVE',
        source_key: 'studies',
        classification: 'track',
        active: false,
    },
    {
        id: 203,
        version: 3,
        pathway: 'transferee' as const,
        label: 'Computer Studies',
        source_namespace: 'COLLEGE',
        source_key: 'course-1',
        classification: 'course',
        active: true,
    },
    {
        id: 204,
        version: 4,
        pathway: 'transferee' as const,
        label: 'Computer Science',
        source_namespace: 'COLLEGE',
        source_key: 'course-2',
        classification: 'course',
        active: true,
    },
    {
        id: 205,
        version: 1,
        pathway: 'new' as const,
        label: 'Computer Studies',
        source_namespace: 'COLLEGE',
        source_key: 'course-1',
        classification: 'strand',
        active: true,
    },
];
const proposal = (
    sourceKey: string,
    category: 'good' | 'less' | 'highly' | null = null,
    extra: Record<string, unknown> = {},
) => ({
    pathway: 'transferee' as const,
    source_namespace: 'COLLEGE',
    source_key: sourceKey,
    category,
    status: 'unreviewed',
    rationale: `Existing ${sourceKey} note`,
    sources: ['https://example.test/source'],
    assumptions: ['Existing assumption'],
    extension: { retained: true },
    ...extra,
});
function renderEditor(props: Record<string, unknown> = {}) {
    return render(EducationRelationshipEditor, {
        props: { proposals: [], sources, ...props },
    });
}
async function openAdd(
    view: RenderResult<typeof EducationRelationshipEditor>,
    group = 'Strong',
) {
    await fireEvent.click(
        view.getByRole('button', { name: `Add to ${group}` }),
    );
    await view.findByRole('textbox', { name: 'Search existing references' });
}
async function searchAndSelect(
    view: RenderResult<typeof EducationRelationshipEditor>,
    query: string,
    optionName: RegExp,
) {
    await fireEvent.input(
        view.getByRole('textbox', { name: 'Search existing references' }),
        { target: { value: query } },
    );
    const option = view.getByText(optionName).closest('label');
    if (!option) throw new Error('Source choice label was not rendered');
    await fireEvent.click(within(option).getByRole('checkbox'));
}
async function applyWithNote(
    view: RenderResult<typeof EducationRelationshipEditor>,
    note = 'Staff batch note',
) {
    await fireEvent.input(
        view.getByRole('textbox', { name: /Note for selected choices/i }),
        { target: { value: note } },
    );
    await fireEvent.click(
        view.getByRole('button', {
            name: /^(Add selected \(\d+\)|Move selected \(\d+\)|Add \d+ · Move \d+)$/,
        }),
    );
}

describe('EducationRelationshipEditor', () => {
    it('shows five flat groups and isolates pending picker state by pathway', async () => {
        const states: Array<{
            state: {
                pathway: string;
                pickers: Record<string, { query: string }>;
            };
            dirty: boolean;
        }> = [];
        const view = renderEditor({
            onstatechange: (value: (typeof states)[number]) =>
                states.push(value),
        });
        expect(
            view.getByRole('region', { name: 'SHS strands and tracks' }),
        ).toBeTruthy();
        for (const label of [
            'Very strong',
            'Strong',
            'Moderate',
            'Low',
            'Unknown',
        ])
            expect(
                view.getByRole('region', { name: `${label} alignment` }),
            ).toBeTruthy();
        await openAdd(view);
        await fireEvent.input(
            view.getByRole('textbox', { name: 'Search existing references' }),
            { target: { value: 'Computer' } },
        );
        await fireEvent.click(
            view.getByRole('button', { name: 'Previous college courses' }),
        );
        expect(
            view.queryByRole('textbox', { name: 'Search existing references' }),
        ).toBeNull();
        await openAdd(view, 'Very strong');
        await fireEvent.input(
            view.getByRole('textbox', { name: 'Search existing references' }),
            { target: { value: 'course-2' } },
        );
        await fireEvent.click(
            view.getByRole('button', { name: 'SHS strands / tracks' }),
        );
        expect(
            view.getByRole('textbox', { name: 'Search existing references' }),
        ).toHaveProperty('value', 'Computer');
        expect(states.at(-1)?.dirty).toBe(true);
    });

    it('requires one staff note and applies the group chosen by Add to new exact choices', async () => {
        const onChange = vi.fn();
        const view = renderEditor({ onChange });
        await openAdd(view, 'Strong');
        await searchAndSelect(view, 'Computer Studies', /SHS:studies/);
        await fireEvent.click(
            view.getByRole('button', { name: /^Add selected \(/ }),
        );
        expect(view.getByRole('alert').textContent).toMatch(/staff note/i);
        expect(onChange).not.toHaveBeenCalled();
        await applyWithNote(view);
        expect(onChange).toHaveBeenCalledTimes(1);
        expect(onChange.mock.calls[0][0]).toEqual([
            expect.objectContaining({
                pathway: 'new',
                source_namespace: 'SHS',
                source_key: 'studies',
                category: 'good',
                rationale: 'Staff batch note',
                sources: [],
                assumptions: [
                    expect.stringContaining('not academically reviewed'),
                ],
            }),
        ]);
        expect(onChange.mock.calls[0][1]).toEqual([
            {
                pathway: 'new',
                source_entry_id: 201,
                expected_entry_version: 1,
                source_namespace: 'SHS',
                source_key: 'studies',
            },
        ]);
    });

    it('retains Unknown as null and does not infer Low', async () => {
        const onChange = vi.fn();
        const view = renderEditor({ onChange });
        await openAdd(view, 'Unknown');
        await searchAndSelect(view, 'Computer Studies', /SHS_ARCHIVE:studies/);
        await applyWithNote(view);
        expect(onChange.mock.calls[0][0][0]).toMatchObject({
            category: null,
            source_namespace: 'SHS_ARCHIVE',
            source_key: 'studies',
        });
        await view.rerender({
            proposals: onChange.mock.calls[0][0],
            sources,
            onChange,
        });
        const assignedRow = within(
            view.getByRole('region', { name: 'Unknown alignment' }),
        ).getByRole('listitem');
        expect(
            within(assignedRow).getByText(/SHS_ARCHIVE:studies/),
        ).toBeTruthy();
        expect(
            within(
                view.getByRole('region', { name: 'Low alignment' }),
            ).queryByText(/SHS_ARCHIVE:studies/),
        ).toBeNull();
    });

    it('qualifies same-name references, shows inactive status, and keeps unique picker labels compact', async () => {
        const view = renderEditor();
        await openAdd(view);
        await fireEvent.input(
            view.getByRole('textbox', { name: 'Search existing references' }),
            { target: { value: 'Computer Studies' } },
        );
        expect(view.getByText(/SHS:studies/)).toBeTruthy();
        expect(
            view.getByText(/SHS_ARCHIVE:studies · inactive reference/),
        ).toBeTruthy();
        await fireEvent.click(
            view.getByRole('button', { name: 'Cancel pending changes' }),
        );
        await fireEvent.click(
            view.getByRole('button', { name: 'Previous college courses' }),
        );
        await openAdd(view);
        await fireEvent.input(
            view.getByRole('textbox', { name: 'Search existing references' }),
            { target: { value: 'Computer Science' } },
        );
        expect(view.getByText('Computer Science')).toBeTruthy();
    });
    it('keeps exact checked source identities across server filters and reports their total without selecting unseen rows', async () => {
        const onChange = vi.fn<(next: Array<{ source_key: string }>) => void>();
        const fetchSources = vi.fn(async ({ search }: { search: string }) => ({
            items:
                search === 'science'
                    ? [sources[3]]
                    : sources.filter(
                          (source) => source.pathway === 'transferee',
                      ),
            next_cursor: search === '' ? 27 : null,
            disciplines: [
                {
                    code: '061',
                    name: 'Information and Communication Technologies',
                },
            ],
        }));
        const view = renderEditor({
            proposals: [],
            sources: [],
            fetchSources,
            onChange,
        });
        await fireEvent.click(
            view.getByRole('button', { name: 'Previous college courses' }),
        );
        await view.findByRole('region', { name: 'Previous college courses' });
        await openAdd(view, 'Strong');
        await fireEvent.input(
            view.getByRole('textbox', { name: 'Search existing references' }),
            { target: { value: '' } },
        );
        const first = await view.findByText('Computer Studies');
        const selected = first.closest('label');
        if (!selected)
            throw new Error('Course selection checkbox was not rendered');
        await fireEvent.click(within(selected).getByRole('checkbox'));
        await fireEvent.input(
            view.getByRole('textbox', { name: 'Search existing references' }),
            { target: { value: 'science' } },
        );
        await view.findByText(/Computer Science/);
        await fireEvent.click(
            view.getByRole('button', { name: /Select this page/ }),
        );
        expect(view.getByText('2 selected')).toBeTruthy();
        await fireEvent.input(
            view.getByRole('textbox', { name: /Note for selected choices/i }),
            { target: { value: 'Reviewed exact pair' } },
        );
        await fireEvent.click(
            view.getByRole('button', { name: 'Add selected (2)' }),
        );
        expect(onChange).toHaveBeenCalledTimes(1);
        expect(
            onChange.mock.calls[0][0]
                .map((row: { source_key: string }) => row.source_key)
                .sort(),
        ).toEqual(['course-1', 'course-2']);
    });
    it('keeps the exact readable source label after a remote picker resets', async () => {
        const onChange = vi.fn();
        const fetchSources = vi.fn(async () => ({
            items: [sources[0]],
            next_cursor: null,
        }));
        const view = renderEditor({
            proposals: [],
            sources: [],
            fetchSources,
            onChange,
        });
        await openAdd(view, 'Strong');
        await fireEvent.input(
            view.getByRole('textbox', { name: 'Search existing references' }),
            { target: { value: 'Computer Studies' } },
        );
        const choice = (await view.findByText('Computer Studies')).closest(
            'label',
        );
        if (!choice) throw new Error('Source choice label was not rendered');
        await fireEvent.click(within(choice).getByRole('checkbox'));
        await applyWithNote(view);

        const savedProposals = onChange.mock.calls[0][0];
        await view.rerender({
            proposals: savedProposals,
            sources: [],
            fetchSources,
            onChange,
        });

        expect(
            within(
                view.getByRole('region', { name: 'Strong alignment' }),
            ).getByText('Computer Studies'),
        ).toBeTruthy();
        expect(fetchSources).toHaveBeenCalled();
    });

    it('moves an assigned exact identity between alignment groups without changing identity or metadata', async () => {
        const row = proposal('course-1', 'highly');
        const onChange = vi.fn();
        const view = renderEditor({ proposals: [row], onChange });
        await fireEvent.click(
            view.getByRole('button', { name: 'Previous college courses' }),
        );
        await view.findByRole('region', { name: 'Previous college courses' });
        await openAdd(view, 'Strong');
        await searchAndSelect(
            view,
            'Computer Studies',
            /Computer Studies · currently Very strong/,
        );
        expect(
            view.getByRole('button', { name: /^Move selected \(/ }),
        ).toBeTruthy();
        await fireEvent.click(
            view.getByRole('button', { name: /^Move selected \(/ }),
        );
        expect(onChange.mock.calls[0][0]).toEqual([
            { ...row, category: 'good' },
        ]);
        expect(onChange.mock.calls[0][1]).toEqual([
            {
                pathway: 'transferee',
                source_entry_id: 203,
                expected_entry_version: 3,
                source_namespace: 'COLLEGE',
                source_key: 'course-1',
            },
        ]);
        await view.rerender({
            proposals: onChange.mock.calls[0][0],
            sources,
            onChange,
        });
        const move = view.getByRole('button', {
            name: /Move Computer Studies/,
        });
        await fireEvent.keyDown(move, { key: 'ArrowDown' });
        await fireEvent.pointerUp(
            await view.findByRole('option', { name: 'Moderate' }),
            { pointerType: 'mouse' },
        );
        expect(onChange.mock.calls.at(-1)?.[0]).toEqual([
            { ...row, category: 'less' },
        ]);
        expect(onChange.mock.calls.at(-1)?.[1]).toEqual([
            {
                pathway: 'transferee',
                source_entry_id: 203,
                expected_entry_version: 3,
                source_namespace: 'COLLEGE',
                source_key: 'course-1',
            },
        ]);
    });

    it('keeps identical namespace/key references on different pathways as distinct tuples', async () => {
        const existing = proposal('course-1');
        const onChange = vi.fn();
        const view = renderEditor({ proposals: [existing], onChange });
        await openAdd(view, 'Strong');
        await searchAndSelect(view, 'Computer Studies', /COLLEGE:course-1/);
        expect(
            view.getByRole('button', { name: /^Add selected \(/ }),
        ).toBeTruthy();
        await applyWithNote(view);
        expect(onChange.mock.calls[0][0]).toHaveLength(2);
        expect(onChange.mock.calls[0][0]).toEqual(
            expect.arrayContaining([
                existing,
                expect.objectContaining({
                    pathway: 'new',
                    source_namespace: 'COLLEGE',
                    source_key: 'course-1',
                    category: 'good',
                    rationale: 'Staff batch note',
                }),
            ]),
        );
    });

    it('rejects a withdrawn selected source atomically', async () => {
        const onChange = vi.fn();
        const view = renderEditor({ onChange });
        await openAdd(view);
        await searchAndSelect(view, 'Computer', /SHS:studies/);
        await searchAndSelect(view, 'Computer', /SHS_ARCHIVE:studies/);
        await view.rerender({ proposals: [], sources: [sources[0]], onChange });
        await applyWithNote(view);
        expect(view.getByRole('alert').textContent).toMatch(
            /no changes were applied/i,
        );
        expect(onChange).not.toHaveBeenCalled();
    });

    it('removes only the identity-selected row after reorder and keeps retained unavailable identities readable', async () => {
        const first = proposal('course-1', null);
        const second = proposal('course-2', 'less');
        const retained = {
            ...first,
            source_namespace: 'COLLEGE_ARCHIVE',
            source_key: 'removed',
        };
        const onChange = vi.fn();
        const view = renderEditor({
            proposals: [first, second, retained],
            onChange,
            initialState: { pathway: 'transferee' },
        });
        await view.rerender({
            proposals: [retained, second, first],
            sources,
            onChange,
        });
        expect(
            view.getByText(/COLLEGE_ARCHIVE:removed · source unavailable/),
        ).toBeTruthy();
        await fireEvent.click(
            within(
                view.getByRole('region', { name: 'Unknown alignment' }),
            ).getByRole('button', {
                name: /Remove Computer Studies from this course/,
            }),
        );
        expect(onChange.mock.calls[0][0]).toEqual([retained, second]);
    });

    it('retains query, exact selections, and batch note across pathways; cancel clears only current picker', async () => {
        const states: Array<{
            state: {
                pickers: Record<
                    string,
                    { query: string; selected: string[]; note: string }
                >;
            };
            dirty: boolean;
        }> = [];
        const view = renderEditor({
            onstatechange: (value: (typeof states)[number]) =>
                states.push(value),
        });
        await openAdd(view);
        await searchAndSelect(view, 'Computer', /SHS:studies/);
        await fireEvent.input(
            view.getByRole('textbox', { name: /Note for selected choices/i }),
            { target: { value: 'Do not lose me' } },
        );
        await fireEvent.click(
            view.getByRole('button', { name: 'Previous college courses' }),
        );
        await openAdd(view);
        await fireEvent.input(
            view.getByRole('textbox', { name: 'Search existing references' }),
            { target: { value: 'course-2' } },
        );
        expect(states.at(-1)?.state.pickers.new).toMatchObject({
            query: 'Computer',
            selected: [JSON.stringify(['new', 'SHS', 'studies'])],
            note: 'Do not lose me',
        });
        await fireEvent.click(
            view.getByRole('button', { name: 'Cancel pending changes' }),
        );
        expect(states.at(-1)?.state.pickers.new).toMatchObject({
            query: 'Computer',
            selected: [JSON.stringify(['new', 'SHS', 'studies'])],
            note: 'Do not lose me',
        });
        expect(states.at(-1)?.dirty).toBe(true);
    });

    it('keeps valid inline notes savable and clears invalid-note blockers after correction or removal', async () => {
        const row = proposal('course-1', 'good');
        const onChange = vi.fn();
        const states: Array<{ dirty: boolean }> = [];
        const onstatechange = (value: { dirty: boolean }) => states.push(value);
        const view = renderEditor({
            proposals: [row],
            initialState: { pathway: 'transferee' },
            onChange,
            onstatechange,
        });
        await fireEvent.click(
            view.getByRole('button', { name: 'Notes & sources' }),
        );
        const note = await view.findByRole('textbox', {
            name: 'Staff rationale',
        });
        await fireEvent.input(note, {
            target: { value: 'Revised staff rationale' },
        });
        const revised = { ...row, rationale: 'Revised staff rationale' };
        expect(onChange.mock.calls.at(-1)?.[0]).toEqual([revised]);
        expect(states.at(-1)?.dirty).toBe(false);
        await view.rerender({
            proposals: [revised],
            sources,
            onChange,
            onstatechange,
        });
        onChange.mockClear();
        await fireEvent.input(note, { target: { value: '' } });
        expect(states.at(-1)?.dirty).toBe(true);
        expect(view.getByRole('alert').textContent).toMatch(
            /Rationale must contain/,
        );
        expect(onChange).not.toHaveBeenCalled();
        await fireEvent.input(note, {
            target: { value: 'Corrected staff rationale' },
        });
        expect(states.at(-1)?.dirty).toBe(false);
        expect(onChange.mock.calls.at(-1)?.[0][0]).toMatchObject({
            rationale: 'Corrected staff rationale',
        });
        await fireEvent.input(note, { target: { value: '' } });
        await fireEvent.click(
            view.getByRole('button', {
                name: 'Remove Computer Studies from this course',
            }),
        );
        expect(onChange.mock.calls.at(-1)?.[0]).toEqual([]);
        expect(states.at(-1)?.dirty).toBe(false);
    });

    it('uses shared controls and prevents writes while disabled', async () => {
        const onChange = vi.fn();
        const view = renderEditor({
            proposals: [proposal('course-1')],
            disabled: true,
            onChange,
            initialState: { pathway: 'transferee' },
        });
        expect(
            view.getByRole('button', {
                name: /Remove Computer Studies from this course/,
            }),
        ).toHaveProperty('disabled', true);
        expect(
            view.getByRole('button', { name: /Move Computer Studies/ }),
        ).toHaveProperty('disabled', true);
        await fireEvent.click(
            view.getByRole('button', { name: 'Notes & sources' }),
        );
        expect(
            view.getByRole('textbox', { name: 'Staff rationale' }),
        ).toHaveProperty('disabled', true);
        await fireEvent.click(
            view.getByRole('button', {
                name: /Remove Computer Studies from this course/,
            }),
        );
        expect(onChange).not.toHaveBeenCalled();
    });
    it('offers more choices only while matching references remain outside the visible window', async () => {
        const catalog = Array.from({ length: 17 }, (_, index) => ({
            ...sources[0],
            source_key: `synthetic-${index}`,
            label: `Synthetic reference ${String(index).padStart(2, '0')}`,
        }));
        const view = renderEditor({ sources: catalog });
        await openAdd(view);
        expect(view.queryByText('Synthetic reference 08')).toBeNull();
        await fireEvent.click(
            view.getByRole('button', { name: /more references/i }),
        );
        expect(view.getByText('Synthetic reference 08')).toBeTruthy();
        expect(view.queryByText('Synthetic reference 16')).toBeNull();
        await fireEvent.click(
            view.getByRole('button', { name: /more references/i }),
        );
        expect(view.getByText('Synthetic reference 16')).toBeTruthy();
        expect(
            view.queryByRole('button', { name: /more references/i }),
        ).toBeNull();
        await fireEvent.input(
            view.getByLabelText('Search existing references'),
            { target: { value: 'reference 16' } },
        );
        expect(view.getByText('Synthetic reference 16')).toBeTruthy();
        expect(
            view.queryByRole('button', { name: 'Show more references' }),
        ).toBeNull();
    });
});
