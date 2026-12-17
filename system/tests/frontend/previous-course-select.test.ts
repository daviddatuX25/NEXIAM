// @vitest-environment jsdom
import { afterEach, describe, expect, it } from 'vitest';
import { cleanup, fireEvent, render } from '@testing-library/svelte';
import PreviousCourseSelectHarness from './fixtures/PreviousCourseSelectHarness.svelte';
import PreviousCourseSelect from '../../resources/js/Components/PreviousCourseSelect.svelte';

afterEach(() => cleanup());

function savedValue(view: { getByTestId(id: string): HTMLElement }): string {
    return view.getByTestId('value').textContent ?? '';
}

describe('previous course select', () => {
    it('saves the exact label for a listed course', async () => {
        const view = render(PreviousCourseSelectHarness);
        await fireEvent.change(view.getByRole('combobox', { name: 'Previous course' }), {
            target: { value: 'course-computer-science' },
        });

        expect(savedValue(view)).toBe('Bachelor of Science in Computer Science');
        expect(view.queryByRole('textbox', { name: 'Other previous course' })).toBeNull();
    });

    it('saves custom text only after explicitly selecting Other', async () => {
        const view = render(PreviousCourseSelectHarness);
        const select = view.getByRole('combobox', { name: 'Previous course' });
        await fireEvent.change(select, { target: { value: 'other' } });
        const custom = view.getByRole('textbox', { name: 'Other previous course' });
        await fireEvent.input(custom, { target: { value: 'Applied Environmental Science' } });

        expect(savedValue(view)).toBe('Applied Environmental Science');
        expect(custom).toHaveProperty('required', true);
    });

    it('clears custom text when switching to a listed option', async () => {
        const view = render(PreviousCourseSelectHarness);
        const select = view.getByRole('combobox', { name: 'Previous course' });
        await fireEvent.change(select, { target: { value: 'other' } });
        await fireEvent.input(view.getByRole('textbox', { name: 'Other previous course' }), {
            target: { value: 'Custom course' },
        });
        await fireEvent.change(select, { target: { value: 'course-accountancy' } });

        expect(savedValue(view)).toBe('Bachelor of Science in Accountancy');
        expect(view.queryByRole('textbox', { name: 'Other previous course' })).toBeNull();
        await fireEvent.change(select, { target: { value: 'other' } });
        expect(view.getByRole('textbox', { name: 'Other previous course' })).toHaveProperty('value', '');
    });

    it('preserves an unlisted restored value until the applicant explicitly chooses Other', async () => {
        const view = render(PreviousCourseSelect, {
            props: {
                id: 'previous-course',
                label: 'Previous course',
                suggestions: [{ key: 'course-computer-science', label: 'Bachelor of Science in Computer Science', aliases: ['BSCS'] }],
                value: 'Applied Environmental Science',
                required: true,
            },
        });
        const select = view.getByRole('combobox', { name: 'Previous course' });

        expect(view.getByText(/Previously entered: Applied Environmental Science/)).toBeTruthy();
        expect(select).toHaveProperty('value', '');
        expect(view.queryByRole('textbox', { name: 'Other previous course' })).toBeNull();

        await fireEvent.change(select, { target: { value: 'other' } });

        expect(view.getByRole('textbox', { name: 'Other previous course' })).toHaveProperty('value', 'Applied Environmental Science');
    });
});
