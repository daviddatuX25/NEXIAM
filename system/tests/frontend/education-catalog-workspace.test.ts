// @vitest-environment jsdom

import {
    cleanup,
    fireEvent,
    render,
    screen,
    within,
} from '@testing-library/svelte';
import type { ComponentProps } from 'svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({
    formPost: vi.fn(),
    visit: vi.fn(),
    get: vi.fn(),
    post: vi.fn(),
    errors: {} as Record<string, string>,
}));

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    const actualRouter = (actual.router as Record<string, unknown>) ?? {};
    return {
        ...actual,
        useForm(initial: Record<string, unknown>) {
            let transform = (data: Record<string, unknown>) => data;
            const form: Record<string, any> = {
                ...initial,
                errors: mocks.errors,
                processing: false,
            };
            Object.defineProperty(form, 'isDirty', {
                get: () =>
                    Object.entries(initial).some(
                        ([key, value]) => form[key] !== value,
                    ),
            });
            const methods = {
                data() {
                    return Object.fromEntries(
                        Object.keys(initial).map((key) => [key, form[key]]),
                    );
                },
                transform(
                    callback: (
                        data: Record<string, unknown>,
                    ) => Record<string, unknown>,
                ) {
                    transform = callback;
                    return methods;
                },
                post(url: string, options?: Record<string, unknown>) {
                    const data = Object.fromEntries(
                        Object.keys(initial).map((key) => [key, form[key]]),
                    );
                    mocks.formPost(url, transform(data), options, form);
                },
            };

            return Object.assign(form, methods);
        },
        router: {
            ...actualRouter,
            visit: mocks.visit,
            get: mocks.get,
            post: mocks.post,
        },
    };
});

vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({
    default: (
        _anchor: unknown,
        { children }: { children?: (anchor: unknown) => void },
    ) => children?.(_anchor),
}));

import EducationCatalogIndex from '../../resources/js/Pages/Setup/EducationCatalog/Index.svelte';
import EducationCatalogForm from '../../resources/js/Pages/Setup/EducationCatalog/Form.svelte';

type CatalogEntry = ComponentProps<
    typeof EducationCatalogIndex
>['entries'][number];
function catalogEntry(
    entry: Partial<CatalogEntry> & Pick<CatalogEntry, 'id' | 'name'>,
): CatalogEntry {
    return {
        category: 'strands',
        aliases: [],
        acronym: null,
        classification: null,
        address: null,
        qualification_level: null,
        discipline_code: null,
        discipline_name: null,
        classification_provenance: null,
        is_active: entry.active ?? true,
        version: 1,
        source: null,
        ...entry,
    };
}

const strand = catalogEntry({
    id: 12,
    name: 'General Academic Strand',
    acronym: 'GAS',
    aliases: ['General Studies'],
    classification: 'legacy',
    active: true,
    version: 3,
});

function renderIndex(
    category: 'schools' | 'strands' | 'previous_courses' = 'strands',
    entries: Array<
        Partial<CatalogEntry> & Pick<CatalogEntry, 'id' | 'name'>
    > = [strand],
) {
    return render(EducationCatalogIndex, {
        props: {
            category,
            entries: entries.map((entry) =>
                catalogEntry({ ...entry, category }),
            ),
        },
    });
}
const dialogMethodDescriptors = {
    showModal: Object.getOwnPropertyDescriptor(
        HTMLDialogElement.prototype,
        'showModal',
    ),
    close: Object.getOwnPropertyDescriptor(
        HTMLDialogElement.prototype,
        'close',
    ),
};

function restoreDialogMethod(
    name: 'showModal' | 'close',
    descriptor: PropertyDescriptor | undefined,
) {
    if (descriptor) {
        Object.defineProperty(HTMLDialogElement.prototype, name, descriptor);
    } else {
        Reflect.deleteProperty(HTMLDialogElement.prototype, name);
    }
}

beforeEach(() => {
    Object.defineProperty(HTMLDialogElement.prototype, 'showModal', {
        configurable: true,
        value(this: HTMLDialogElement) {
            if (this.open) {
                throw new DOMException(
                    'The dialog is already open.',
                    'InvalidStateError',
                );
            }
            this.setAttribute('open', '');
        },
    });
    Object.defineProperty(HTMLDialogElement.prototype, 'close', {
        configurable: true,
        value(this: HTMLDialogElement, returnValue = '') {
            if (!this.open) {
                return;
            }
            this.returnValue = returnValue;
            this.removeAttribute('open');
            this.dispatchEvent(new Event('close'));
        },
    });

    mocks.formPost.mockReset();
    mocks.visit.mockReset();
    mocks.get.mockReset();
    mocks.post.mockReset();
    mocks.errors = {};
});

afterEach(() => {
    cleanup();
    restoreDialogMethod('showModal', dialogMethodDescriptors.showModal);
    restoreDialogMethod('close', dialogMethodDescriptors.close);
    vi.unstubAllGlobals();
});

describe('education catalog workspace', () => {
    it('distinguishes same-name schools by identity and address before lifecycle confirmation', async () => {
        renderIndex('schools', [
            {
                id: 1,
                name: 'Central School',
                aliases: [],
                address: 'North campus',
                active: true,
                version: 1,
            },
            {
                id: 2,
                name: 'Central School',
                aliases: [],
                address: 'South campus',
                active: true,
                version: 1,
            },
        ]);
        await fireEvent.click(
            screen.getAllByRole('checkbox', {
                name: /Select Central School.*ID 2.*South campus/,
            })[0]!,
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Deactivate selected' }),
        );
        const dialog = await screen.findByRole('dialog');
        expect(within(dialog).getByText(/ID 2.*South campus/)).toBeTruthy();
        expect(within(dialog).queryByText(/ID 1.*North campus/)).toBeNull();
    });

    it('keeps an existing strand classification when imported content leaves it unspecified', async () => {
        renderIndex('strands', [strand]);
        const csv =
            'id,expected_version,name,acronym,aliases,legacy\n12,3,General Academic Strand,GAS,General Studies,';
        await fireEvent.change(
            screen.getByLabelText('Choose JSON or CSV file'),
            {
                target: {
                    files: [
                        new File([csv], 'strands.csv', { type: 'text/csv' }),
                    ],
                },
            },
        );

        const importTable = screen.getAllByRole('table')[1]!;
        const row = await within(importTable).findByRole('row', {
            name: /General Academic Strand/,
        });
        await fireEvent.click(
            screen.getByRole('button', { name: 'Apply 1 selected rows' }),
        );
        expect(mocks.post).toHaveBeenCalledOnce();
        expect(mocks.post.mock.calls[0]?.[0]).toBe(
            '/setup/education-catalogs/strands/import',
        );
        expect(mocks.post.mock.calls[0]?.[1]).toMatchObject({
            rows: [
                {
                    id: 12,
                    expected_version: 3,
                    name: strand.name,
                    classification: 'legacy',
                },
            ],
            idempotency_key: expect.any(String),
        });
    });

    it('downloads the strand CSV template and previews selected file rows without applying requested status', async () => {
        const createObjectURL = vi.fn(
            (_blob: Blob) => 'blob:education-template',
        );
        const revokeObjectURL = vi.fn();
        const click = vi
            .spyOn(HTMLAnchorElement.prototype, 'click')
            .mockImplementation(() => {});
        class URLWithObjectUrls extends URL {
            static createObjectURL = createObjectURL;
            static revokeObjectURL = revokeObjectURL;
        }
        vi.stubGlobal('URL', URLWithObjectUrls);
        renderIndex('strands', []);

        await fireEvent.click(
            screen.getByRole('button', { name: 'Download CSV template' }),
        );
        expect(createObjectURL).toHaveBeenCalledOnce();
        const template = createObjectURL.mock.calls[0]?.[0];
        if (!template)
            throw new Error(
                'The catalog template download did not provide a file.',
            );
        expect(await template.text()).toContain(
            'id,expected_version,name,acronym,aliases,legacy,active',
        );
        expect(click).toHaveBeenCalledOnce();
        expect(revokeObjectURL).toHaveBeenCalledWith('blob:education-template');

        const csv =
            'name,acronym,aliases,legacy,active\nGeneral Academic Strand,GAS,General Studies,,true';
        await fireEvent.change(
            screen.getByLabelText('Choose JSON or CSV file'),
            {
                target: {
                    files: [
                        new File([csv], 'strands.csv', { type: 'text/csv' }),
                    ],
                },
            },
        );
        const importTable = screen.getAllByRole('table')[1]!;
        const row = await within(importTable).findByRole('row', {
            name: /General Academic Strand/,
        });
        expect(
            within(row).getByText('Requested active (not applied)'),
        ).toBeTruthy();
        expect(within(row).getByText('add')).toBeTruthy();
        expect(
            screen.getByRole('button', { name: 'Apply 1 selected rows' }),
        ).toBeTruthy();
    });

    it('requires explicit lifecycle confirmation for the selected entries', async () => {
        renderIndex('strands', [strand]);
        await fireEvent.click(
            screen.getByRole('button', { name: 'Activate selected (0)' }),
        );
        expect(screen.queryByRole('dialog')).toBeNull();

        await fireEvent.click(
            screen.getAllByRole('checkbox', {
                name: 'Select General Academic Strand',
            })[0]!,
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Activate selected (1)' }),
        );
        const dialog = await screen.findByRole('dialog');
        expect(within(dialog).getByText(strand.name)).toBeTruthy();
        expect(mocks.post).not.toHaveBeenCalled();

        await fireEvent.click(
            within(dialog).getByRole('button', { name: 'Confirm' }),
        );
        expect(mocks.post).toHaveBeenCalledWith(
            '/setup/education-catalogs/strands/lifecycle',
            {
                selected_ids: [12],
                expected_versions: { 12: 3 },
                active: true,
                idempotency_key: expect.any(String),
            },
            expect.any(Object),
        );
    });

    it('pauses lifecycle action switching while the confirmed command is still pending', async () => {
        renderIndex('strands', [strand]);
        await fireEvent.click(
            screen.getAllByRole('checkbox', {
                name: 'Select General Academic Strand',
            })[0]!,
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Activate selected (1)' }),
        );
        await fireEvent.click(
            within(await screen.findByRole('dialog')).getByRole('button', {
                name: 'Confirm',
            }),
        );

        expect(
            screen
                .getByRole('button', { name: 'Activate selected (1)' })
                .matches(':disabled'),
        ).toBe(true);
        expect(
            screen
                .getByRole('button', { name: 'Deactivate selected' })
                .matches(':disabled'),
        ).toBe(true);
    });
    it('keeps an uncertain lifecycle selection and request identity locked for retry', async () => {
        let calls = 0;
        mocks.post.mockImplementation(
            (
                _url: string,
                _data: unknown,
                options: Record<string, (value?: unknown) => void>,
            ) => {
                calls += 1;
                if (calls === 1) {
                    options.onNetworkError?.();
                    options.onFinish?.();
                    return;
                }
                options.onSuccess?.();
                options.onFinish?.();
            },
        );
        const view = renderIndex('strands', [strand]);
        await fireEvent.click(
            screen.getAllByRole('checkbox', {
                name: 'Select General Academic Strand',
            })[0]!,
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Activate selected (1)' }),
        );
        const dialog = await screen.findByRole('dialog');
        await fireEvent.click(
            within(dialog).getByRole('button', { name: 'Confirm' }),
        );

        expect(
            screen
                .getByRole('button', { name: 'Clear selection' })
                .hasAttribute('disabled'),
        ).toBe(true);
        expect(
            screen
                .getAllByRole('checkbox', {
                    name: 'Select General Academic Strand',
                })[0]
                ?.hasAttribute('disabled'),
        ).toBe(true);
        await view.rerender({
            category: 'strands',
            entries: [{ ...strand, version: 4 }],
        });
        await fireEvent.click(
            within(screen.getByRole('dialog')).getByRole('button', {
                name: 'Confirm',
            }),
        );

        expect(mocks.post).toHaveBeenCalledTimes(2);
        expect(mocks.post.mock.calls[0]?.[1]).toEqual(
            mocks.post.mock.calls[1]?.[1],
        );
        expect(mocks.post.mock.calls[1]?.[1]).toMatchObject({
            active: true,
            selected_ids: [12],
            idempotency_key: expect.any(String),
        });
    });

    it('discloses filtered selections and clears them before another lifecycle command', async () => {
        const techpro = {
            ...strand,
            id: 13,
            name: 'Technical Professional Track',
            acronym: 'TechPro',
        };
        const view = renderIndex('strands', [strand, techpro]);
        await fireEvent.click(
            screen.getAllByRole('checkbox', {
                name: 'Select General Academic Strand',
            })[0]!,
        );
        await fireEvent.input(screen.getByRole('textbox', { name: 'Search' }), {
            target: { value: 'TechPro' },
        });
        await view.rerender({ category: 'strands', entries: [techpro] });

        expect(screen.getByRole('status').textContent).toContain(
            '1 hidden by filters',
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Clear selection' }),
        );
        expect(screen.queryByRole('status')).toBeNull();
        expect(
            screen
                .getByRole('button', { name: 'Activate selected (0)' })
                .hasAttribute('disabled'),
        ).toBe(true);

        await fireEvent.input(screen.getByRole('textbox', { name: 'Search' }), {
            target: { value: '' },
        });
        await view.rerender({
            category: 'strands',
            entries: [strand, techpro],
        });
        for (const checkbox of screen.getAllByRole('checkbox', {
            name: 'Select General Academic Strand',
        })) {
            expect((checkbox as HTMLInputElement).checked).toBe(false);
        }
        expect(mocks.post).not.toHaveBeenCalled();
    });

    it('keeps explicit selections across pages without selecting unseen records', async () => {
        const schools = Array.from({ length: 26 }, (_, index) =>
            catalogEntry({
                id: index + 1,
                name: `School ${String(index + 1).padStart(2, '0')}`,
                aliases: [],
                active: false,
                version: 1,
            }),
        );
        const view = render(EducationCatalogIndex, {
            props: {
                category: 'schools',
                entries: schools.slice(0, 25),
                pagination: { current_page: 1, last_page: 2, total: 26 },
            },
        });
        await fireEvent.click(
            screen.getAllByRole('checkbox', { name: 'Select School 01' })[0]!,
        );
        expect(
            screen.queryByRole('checkbox', { name: 'Select School 26' }),
        ).toBeNull();
        await fireEvent.click(
            screen.getByRole('button', { name: 'Next page' }),
        );
        await view.rerender({
            category: 'schools',
            entries: schools.slice(25),
            pagination: { current_page: 2, last_page: 2, total: 26 },
        });
        expect(screen.getByRole('status').textContent).toContain(
            '1 hidden by filters or pagination',
        );
        await fireEvent.click(
            screen.getAllByRole('checkbox', { name: 'Select School 26' })[0]!,
        );
        await fireEvent.click(
            screen.getByRole('button', { name: 'Activate selected (2)' }),
        );
        const dialog = await screen.findByRole('dialog');
        await fireEvent.click(
            within(dialog).getByRole('button', { name: 'Confirm' }),
        );
        expect(mocks.post).toHaveBeenCalledWith(
            '/setup/education-catalogs/schools/lifecycle',
            {
                selected_ids: [1, 26],
                expected_versions: { 1: 1, 26: 1 },
                active: true,
                idempotency_key: expect.any(String),
            },
            expect.any(Object),
        );
    });

    it('retries an unchanged import with the same request identity and protects its payload from file replacement', async () => {
        let calls = 0;
        mocks.post.mockImplementation(
            (
                _url: string,
                _data: unknown,
                options: Record<string, (value?: unknown) => void>,
            ) => {
                calls += 1;
                if (calls === 1) {
                    options.onNetworkError?.();
                    options.onFinish?.();
                    return;
                }
                options.onSuccess?.();
                options.onFinish?.();
            },
        );
        renderIndex('strands', []);
        const fileInput = screen.getByLabelText('Choose JSON or CSV file');
        const csv =
            'name,acronym,aliases,legacy\nGeneral Academic Strand,GAS,General Studies,';
        await fireEvent.change(fileInput, {
            target: {
                files: [new File([csv], 'strands.csv', { type: 'text/csv' })],
            },
        });
        const apply = await screen.findByRole('button', {
            name: 'Apply 1 selected rows',
        });

        await fireEvent.click(apply);
        expect(screen.getByRole('status').textContent).toMatch(
            /connection did not confirm whether this import committed/i,
        );
        const replacement =
            'name,acronym,aliases,legacy\nArts and Design,AD,Creative Arts,';
        await fireEvent.change(fileInput, {
            target: {
                files: [
                    new File([replacement], 'replacement.csv', {
                        type: 'text/csv',
                    }),
                ],
            },
        });

        expect(screen.getByRole('status').textContent).toMatch(
            /retry its original selected rows/i,
        );
        expect(screen.getAllByText('General Academic Strand')).toHaveLength(2);
        expect(screen.queryByText('Arts and Design')).toBeNull();
        await fireEvent.click(
            screen.getByRole('button', { name: 'Apply 1 selected rows' }),
        );

        expect(mocks.post).toHaveBeenCalledTimes(2);
        expect(mocks.post.mock.calls[0]?.[1]).toEqual(
            mocks.post.mock.calls[1]?.[1],
        );
        expect(mocks.post.mock.calls[0]?.[1]).toMatchObject({
            idempotency_key: expect.any(String),
        });
        expect(
            screen.queryByRole('button', { name: /Apply .* selected rows/ }),
        ).toBeNull();
        expect(screen.getByRole('status').textContent).toMatch(
            /Import applied/,
        );
    });

    it('retries the original import after refreshed catalog data makes its preview stale', async () => {
        let calls = 0;
        mocks.post.mockImplementation(
            (
                _url: string,
                _data: unknown,
                options: Record<string, () => void>,
            ) => {
                calls += 1;
                if (calls === 1) {
                    options.onNetworkError?.();
                } else {
                    options.onSuccess?.();
                }
                options.onFinish?.();
            },
        );
        const view = renderIndex('strands', [strand]);
        const content = JSON.stringify({
            version: 1,
            category: 'strands',
            rows: [
                {
                    id: String(strand.id),
                    expected_version: strand.version,
                    name: 'Revised General Academic Strand',
                    acronym: 'GAS',
                    aliases: ['General Studies'],
                    legacy: null,
                },
            ],
        });
        await fireEvent.change(
            screen.getByLabelText('Choose JSON or CSV file'),
            {
                target: {
                    files: [
                        new File([content], 'strands.json', {
                            type: 'application/json',
                        }),
                    ],
                },
            },
        );
        await fireEvent.click(
            await screen.findByRole('button', {
                name: 'Apply 1 selected rows',
            }),
        );
        await view.rerender({
            category: 'strands',
            entries: [
                {
                    ...strand,
                    version: 4,
                    classification: 'current',
                    name: 'Revised General Academic Strand',
                },
            ],
        });

        const retry = screen.getByRole('button', {
            name: 'Apply 1 selected rows',
        });
        expect(retry.matches(':disabled')).toBe(false);
        await fireEvent.click(retry);

        expect(mocks.post).toHaveBeenCalledTimes(2);
        expect(mocks.post.mock.calls[1]?.[1]).toEqual(
            mocks.post.mock.calls[0]?.[1],
        );
        expect(mocks.post.mock.calls[1]?.[1].rows[0]).toMatchObject({
            id: strand.id,
            expected_version: 3,
            classification: 'legacy',
        });
    });

    it('keeps the edit form idempotency key stable for an unchanged save retry', async () => {
        render(EducationCatalogForm, {
            props: { category: 'strands', entry: strand },
        });
        const name = screen.getByRole('textbox', { name: 'Name' });

        await fireEvent.input(name, {
            target: { value: 'General Academic Strand Revised' },
        });
        await fireEvent.submit(
            screen.getByRole('button', { name: 'Save entry' }).closest('form')!,
        );
        await fireEvent.submit(
            screen.getByRole('button', { name: 'Save entry' }).closest('form')!,
        );

        expect(mocks.formPost).toHaveBeenCalledTimes(2);
        expect(mocks.formPost.mock.calls[0]?.[0]).toBe(
            '/setup/education-catalogs/strands/save',
        );
        expect(mocks.formPost.mock.calls[0]?.[1]).toMatchObject({
            classification: 'legacy',
            idempotency_key: expect.any(String),
        });
        expect(mocks.formPost.mock.calls[1]?.[1]).toEqual(
            mocks.formPost.mock.calls[0]?.[1],
        );
    });

    it('retries an uncertain edit with the exact submitted payload and pauses edits', async () => {
        let calls = 0;
        mocks.formPost.mockImplementation(
            (
                _url: string,
                _data: unknown,
                options: Record<string, () => void>,
            ) => {
                calls += 1;
                if (calls === 1) {
                    options.onNetworkError?.();
                    return;
                }
                options.onSuccess?.();
            },
        );
        const view = render(EducationCatalogForm, {
            props: { category: 'strands', entry: strand },
        });
        const name = screen.getByRole('textbox', { name: 'Name' });

        await fireEvent.input(name, {
            target: { value: 'General Academic Strand Revised' },
        });
        await fireEvent.submit(
            screen.getByRole('button', { name: 'Save entry' }).closest('form')!,
        );

        expect(screen.getByRole('status').textContent).toMatch(
            /outcome is unresolved/i,
        );
        expect(name.matches(':disabled')).toBe(true);
        await view.rerender({
            category: 'schools',
            entry: catalogEntry({ id: 99, name: 'Another school', version: 1 }),
        });
        expect(
            screen
                .getByRole('button', {
                    name: 'Discard draft and load this entry',
                })
                .matches(':disabled'),
        ).toBe(true);
        await fireEvent.submit(
            screen
                .getByRole('button', { name: 'Retry exact save' })
                .closest('form')!,
        );

        expect(mocks.formPost).toHaveBeenCalledTimes(2);
        expect(mocks.formPost.mock.calls[1]?.[1]).toEqual(
            mocks.formPost.mock.calls[0]?.[1],
        );
        expect(mocks.formPost.mock.calls[1]?.[1]).toMatchObject({
            name: 'General Academic Strand Revised',
            idempotency_key: expect.any(String),
        });
        expect(mocks.formPost.mock.calls[1]?.[0]).toBe(
            '/setup/education-catalogs/strands/save',
        );
        expect(mocks.visit).toHaveBeenCalledWith(
            '/setup/education-catalogs/strands',
        );
    });

    it('submits an unspecified strand classification as null from the actual edit form', async () => {
        render(EducationCatalogForm, {
            props: {
                category: 'strands',
                entry: { ...strand, classification: null },
            },
        });
        expect(
            (
                screen.getByRole('combobox', {
                    name: 'Classification',
                }) as HTMLSelectElement
            ).value,
        ).toBe('');

        await fireEvent.submit(
            screen.getByRole('button', { name: 'Save entry' }).closest('form')!,
        );

        expect(mocks.formPost.mock.calls[0]?.[1]).toMatchObject({
            classification: null,
            idempotency_key: expect.any(String),
        });
    });
    it('shows command and indexed alias errors and navigates with the router after success', async () => {
        mocks.errors = {
            command: 'The catalog entry changed. Reload before saving.',
            'aliases.0': 'This alias is already assigned.',
        };
        mocks.formPost.mockImplementation(
            (
                _url: string,
                _data: unknown,
                options: Record<string, (errors?: unknown) => void>,
            ) => {
                options.onSuccess?.();
            },
        );
        render(EducationCatalogForm, {
            props: { category: 'strands', entry: strand },
        });

        const aliases = screen.getByRole('textbox', { name: 'Aliases' });
        expect(
            screen.getByText(
                'The catalog entry changed. Reload before saving.',
            ),
        ).toBeTruthy();
        expect(
            screen.getByText('This alias is already assigned.'),
        ).toBeTruthy();
        expect(aliases.getAttribute('aria-invalid')).toBe('true');
        expect(aliases.getAttribute('aria-describedby')).toContain(
            'aliases-0-error',
        );

        await fireEvent.submit(
            screen.getByRole('button', { name: 'Save entry' }).closest('form')!,
        );

        expect(mocks.visit).toHaveBeenCalledWith(
            '/setup/education-catalogs/strands',
        );
        expect(mocks.get).not.toHaveBeenCalled();
    });
    it.each([
        {
            context: 'another entry',
            nextEntry: { ...strand, id: 13, name: 'Next strand', version: 1 },
        },
        {
            context: 'a newer revision',
            nextEntry: {
                ...strand,
                name: 'Current server revision',
                version: 4,
            },
        },
    ])(
        'preserves a dirty draft when Inertia supplies $context',
        async ({ nextEntry }) => {
            const view = render(EducationCatalogForm, {
                props: { category: 'strands', entry: strand },
            });
            const name = screen.getByRole('textbox', { name: 'Name' });
            await fireEvent.input(name, {
                target: { value: 'Unsaved strand name' },
            });

            await view.rerender({ category: 'strands', entry: nextEntry });

            expect((name as HTMLInputElement).value).toBe(
                'Unsaved strand name',
            );
            expect(
                screen
                    .getByRole('button', { name: 'Save entry' })
                    .hasAttribute('disabled'),
            ).toBe(true);
            await fireEvent.click(
                screen.getByRole('button', {
                    name: 'Discard draft and load this entry',
                }),
            );
            expect(
                (
                    screen.getByRole('textbox', {
                        name: 'Name',
                    }) as HTMLInputElement
                ).value,
            ).toBe(nextEntry.name);
            expect(screen.queryByRole('status')).toBeNull();
        },
    );
});
