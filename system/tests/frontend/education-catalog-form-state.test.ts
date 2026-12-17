// @vitest-environment jsdom
import {
    cleanup,
    fireEvent,
    render,
    screen,
    waitFor,
} from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';

vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({
    default: (
        anchor: unknown,
        { children }: { children?: (anchor: unknown) => void },
    ) => children?.(anchor),
}));

import EducationCatalogForm from '../../resources/js/Pages/Setup/EducationCatalog/Form.svelte';

const emptyClassification = {
    acronym: null,
    classification: null,
    address: null,
    qualification_level: null,
    discipline_code: null,
    discipline_name: null,
    classification_provenance: null,
    source: null,
};
afterEach(() => cleanup());

it('preserves and deliberately reloads successive stale drafts with the real Inertia form lifecycle', async () => {
    const entry = {
        ...emptyClassification,
        id: 12,
        version: 3,
        name: 'Synthetic original school',
        aliases: ['Synthetic alias'],
        address: 'Synthetic original address',
    };
    const view = render(EducationCatalogForm, {
        props: { category: 'schools', entry },
    });
    await fireEvent.input(screen.getByRole('textbox', { name: 'Name' }), {
        target: { value: 'First local school draft' },
    });
    await view.rerender({
        category: 'schools',
        entry: { ...entry, version: 4, name: 'First remote school revision' },
    });

    expect(
        (screen.getByRole('textbox', { name: 'Name' }) as HTMLInputElement)
            .value,
    ).toBe('First local school draft');
    expect(
        screen.getByRole('button', { name: 'Save entry' }).matches(':disabled'),
    ).toBe(true);
    await fireEvent.click(
        screen.getByRole('button', {
            name: 'Discard draft and load this entry',
        }),
    );
    await waitFor(() =>
        expect(
            (screen.getByRole('textbox', { name: 'Name' }) as HTMLInputElement)
                .value,
        ).toBe('First remote school revision'),
    );

    await fireEvent.input(screen.getByRole('textbox', { name: 'Name' }), {
        target: { value: 'Second local school draft' },
    });
    await view.rerender({
        category: 'schools',
        entry: {
            ...entry,
            version: 5,
            name: 'Second remote school revision',
            address: 'Second remote address',
        },
    });

    expect(
        (screen.getByRole('textbox', { name: 'Name' }) as HTMLInputElement)
            .value,
    ).toBe('Second local school draft');
    expect(
        screen.getByRole('button', { name: 'Save entry' }).matches(':disabled'),
    ).toBe(true);
    await fireEvent.click(
        screen.getByRole('button', {
            name: 'Discard draft and load this entry',
        }),
    );
    await waitFor(() =>
        expect(
            (screen.getByRole('textbox', { name: 'Name' }) as HTMLInputElement)
                .value,
        ).toBe('Second remote school revision'),
    );
    expect(
        (screen.getByRole('textbox', { name: /Address/ }) as HTMLInputElement)
            .value,
    ).toBe('Second remote address');
});

it('retains new edits after a pristine form changes catalog category', async () => {
    const view = render(EducationCatalogForm, {
        props: {
            category: 'schools',
            entry: {
                ...emptyClassification,
                id: 12,
                version: 1,
                name: 'Synthetic school',
                aliases: [],
                address: 'Synthetic address',
            },
        },
    });
    const strand = {
        ...emptyClassification,
        id: 13,
        version: 1,
        name: 'Synthetic strand',
        aliases: ['Synthetic alias'],
        acronym: 'SYN',
        classification: null,
    };
    await view.rerender({ category: 'strands', entry: strand });
    await waitFor(() =>
        expect(
            (screen.getByRole('textbox', { name: 'Name' }) as HTMLInputElement)
                .value,
        ).toBe('Synthetic strand'),
    );
    expect(screen.queryByRole('textbox', { name: /Address/ })).toBeNull();
    expect(
        (screen.getByRole('textbox', { name: 'Acronym' }) as HTMLInputElement)
            .value,
    ).toBe('SYN');

    await fireEvent.input(screen.getByRole('textbox', { name: 'Name' }), {
        target: { value: 'Local strand draft' },
    });
    await view.rerender({
        category: 'strands',
        entry: { ...strand, version: 2, name: 'Remote strand revision' },
    });

    expect(
        (screen.getByRole('textbox', { name: 'Name' }) as HTMLInputElement)
            .value,
    ).toBe('Local strand draft');
    expect(
        screen.getByRole('button', { name: 'Save entry' }).matches(':disabled'),
    ).toBe(true);
    await fireEvent.click(
        screen.getByRole('button', {
            name: 'Discard draft and load this entry',
        }),
    );
    await waitFor(() =>
        expect(
            (screen.getByRole('textbox', { name: 'Name' }) as HTMLInputElement)
                .value,
        ).toBe('Remote strand revision'),
    );
});
