// @vitest-environment jsdom

import { afterEach, describe, expect, it, vi } from 'vitest';
import { cleanup, fireEvent, render, waitFor } from '@testing-library/svelte';
import ApplicantIntakeSuggestionInput from '../../resources/js/Components/ApplicantIntakeSuggestionInput.svelte';
import type { ApplicantIntakeSuggestion } from '../../resources/js/lib/applicant-intake-suggestions';

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
});

const suggestions: readonly ApplicantIntakeSuggestion[] = [
    {
        key: 'bsit',
        label: 'Bachelor of Science in Information Technology',
        aliases: ['BSIT'],
    },
    {
        key: 'bsa',
        label: 'Bachelor of Science in Accountancy',
        aliases: ['BSA', 'BS Accountancy'],
    },
];

function renderCourseInput() {
    return render(ApplicantIntakeSuggestionInput, {
        props: {
            id: 'previous-course',
            label: 'Previous course',
            value: '',
            suggestions,
            helperText: 'Suggestions only; enter any course.',
        },
    });
}

describe('ApplicantIntakeSuggestionInput', () => {
    it('closes and disables an open suggestion menu when the field becomes disabled', async () => {
        const onselect = vi.fn();
        const view = render(ApplicantIntakeSuggestionInput, {
            props: {
                id: 'previous-course',
                label: 'Previous course',
                value: '',
                suggestions,
                onselect,
            },
        });
        const input = view.getByRole('combobox', { name: 'Previous course' });
        await fireEvent.input(input, { target: { value: 'BSIT' } });
        const option = view.getByRole('option', {
            name: 'Bachelor of Science in Information Technology',
        });

        await view.rerender({
            id: 'previous-course',
            label: 'Previous course',
            value: 'BSIT',
            suggestions,
            onselect,
            disabled: true,
        });

        expect(input).toHaveProperty('disabled', true);
        expect(view.queryByRole('listbox')).toBeNull();
        await fireEvent.click(option);
        expect(input).toHaveProperty('value', 'BSIT');
        expect(onselect).not.toHaveBeenCalled();
    });
    it('keeps an unaliased school acronym until an explicit Enter choice', async () => {
        const view = render(ApplicantIntakeSuggestionInput, {
            props: {
                id: 'school',
                label: 'Last school',
                value: '',
                suggestions: [
                    {
                        key: 'tagudin',
                        label: 'Tagudin NHS (Tagudin)',
                        aliases: [],
                    },
                ],
            },
        });
        const input = view.getByRole('combobox', { name: 'Last school' });
        await fireEvent.input(input, { target: { value: 'TNHS' } });
        await fireEvent.keyDown(input, { key: 'ArrowDown' });
        await fireEvent.keyDown(input, { key: 'Tab' });
        expect(input).toHaveProperty('value', 'TNHS');
        expect(view.queryByRole('listbox')).toBeNull();
        await fireEvent.focus(input);
        await fireEvent.keyDown(input, { key: 'ArrowDown' });
        await fireEvent.keyDown(input, { key: 'Enter' });
        expect(input).toHaveProperty('value', 'Tagudin NHS (Tagudin)');
    });
    it('selects an alias match with ArrowDown and Enter', async () => {
        const view = renderCourseInput();
        const input = view.getByRole('combobox', { name: 'Previous course' });

        await fireEvent.input(input, { target: { value: 'BSIT' } });
        await fireEvent.keyDown(input, { key: 'ArrowDown' });
        await fireEvent.keyDown(input, { key: 'Enter' });

        expect(input).toHaveProperty(
            'value',
            'Bachelor of Science in Information Technology',
        );
        expect(view.queryByRole('listbox')).toBeNull();
    });

    it('selects a suggestion by pointer click', async () => {
        const view = renderCourseInput();
        const input = view.getByRole('combobox', { name: 'Previous course' });

        await fireEvent.input(input, { target: { value: 'BSIT' } });
        await fireEvent.click(
            view.getByRole('option', {
                name: /Bachelor of Science in Information Technology/,
            }),
        );

        expect(input).toHaveProperty(
            'value',
            'Bachelor of Science in Information Technology',
        );
        expect(view.queryByRole('listbox')).toBeNull();
    });
    it('exposes an explicit stored address only after a deliberate suggestion selection', async () => {
        const onselect = vi.fn();
        const view = render(ApplicantIntakeSuggestionInput, {
            props: {
                id: 'school-with-address',
                label: 'School',
                value: '',
                suggestions: [
                    {
                        key: 'school',
                        label: 'Example High School',
                        aliases: [],
                        address: 'Main Street, Tagudin',
                    },
                ],
                onselect,
            },
        });
        const input = view.getByRole('combobox', { name: 'School' });
        await fireEvent.input(input, { target: { value: 'Example' } });
        expect(onselect).not.toHaveBeenCalled();
        await fireEvent.click(
            view.getByRole('option', { name: /Example High School/ }),
        );
        expect(onselect).toHaveBeenCalledWith(
            expect.objectContaining({
                label: 'Example High School',
                address: 'Main Street, Tagudin',
            }),
        );
        expect(input).toHaveProperty('value', 'Example High School');
    });
    it('searches later bounded school pages without replacing free text or selecting an address', async () => {
        const requests: URL[] = [];
        const onselect = vi.fn();
        vi.stubGlobal(
            'fetch',
            vi.fn(async (input: RequestInfo | URL) => {
                requests.push(new URL(String(input), 'http://nexiam.test'));
                return {
                    ok: true,
                    json: async () => ({
                        items: [
                            {
                                key: 'school-44',
                                label: 'Synthetic School 44',
                                aliases: ['SYN44'],
                                address: 'School Road 44',
                            },
                        ],
                        next_cursor: null,
                    }),
                };
            }),
        );

        const view = render(ApplicantIntakeSuggestionInput, {
            props: {
                id: 'school',
                label: 'School',
                value: '',
                suggestions: [
                    {
                        key: 'school-1',
                        label: 'Synthetic School 1',
                        aliases: ['SYN1'],
                        address: 'School Road 1',
                    },
                ],
                optionsUrl: '/apply/school-suggestions',
                initialNextCursor: 25,
                onselect,
            },
        });
        const input = view.getByRole('combobox', { name: 'School' });
        await fireEvent.input(input, { target: { value: 'SYN44' } });
        expect(input).toHaveProperty('value', 'SYN44');
        expect(onselect).not.toHaveBeenCalled();

        const option = await view.findByRole('option', {
            name: /Synthetic School 44/,
        });
        expect(requests).toHaveLength(1);
        expect(requests[0].pathname).toBe('/apply/school-suggestions');
        expect(requests[0].searchParams.get('search')).toBe('SYN44');
        expect(onselect).not.toHaveBeenCalled();
        await fireEvent.click(option);
        expect(input).toHaveProperty('value', 'Synthetic School 44');
        expect(onselect).toHaveBeenCalledWith(
            expect.objectContaining({
                key: 'school-44',
                address: 'School Road 44',
            }),
        );
    });

    it('keeps an unlisted freeform value when the applicant chooses it', async () => {
        const view = renderCourseInput();
        const input = view.getByRole('combobox', { name: 'Previous course' });

        await fireEvent.input(input, {
            target: { value: 'BS Psychology, clinical major' },
        });
        await fireEvent.click(
            view.getByRole('option', {
                name: 'Use entered text: BS Psychology, clinical major',
            }),
        );

        expect(input).toHaveProperty('value', 'BS Psychology, clinical major');
        expect(view.queryByRole('listbox')).toBeNull();
    });

    it('closes on Tab without changing the typed value', async () => {
        const view = renderCourseInput();
        const input = view.getByRole('combobox', { name: 'Previous course' });

        await fireEvent.input(input, { target: { value: 'BS' } });
        await fireEvent.keyDown(input, { key: 'Tab' });

        expect(input).toHaveProperty('value', 'BS');
        expect(view.queryByRole('listbox')).toBeNull();
    });

    it('does not replace an acronym on Tab after highlighting its unique match', async () => {
        const view = renderCourseInput();
        const input = view.getByRole('combobox', { name: 'Previous course' });

        await fireEvent.input(input, { target: { value: 'BSIT' } });
        await fireEvent.keyDown(input, { key: 'ArrowDown' });
        await fireEvent.keyDown(input, { key: 'Tab' });

        expect(input).toHaveProperty('value', 'BSIT');
        expect(view.queryByRole('listbox')).toBeNull();
    });

    it('reveals choices on empty focus and reopens them on click without selecting', async () => {
        const view = renderCourseInput();
        const input = view.getByRole('combobox', { name: 'Previous course' });
        await fireEvent.focus(input);
        expect(input.getAttribute('aria-expanded')).toBe('true');
        expect(
            view
                .getByRole('option', {
                    name: 'Bachelor of Science in Accountancy',
                })
                .getAttribute('aria-selected'),
        ).toBe('false');
        expect(input).toHaveProperty('value', '');
        await fireEvent.keyDown(input, { key: 'Escape' });
        expect(view.queryByRole('listbox')).toBeNull();
        await fireEvent.click(input);
        expect(input.getAttribute('aria-expanded')).toBe('true');
        expect(input).toHaveProperty('value', '');
    });

    it('moves ArrowUp from no active option to the last choice', async () => {
        const view = renderCourseInput();
        const input = view.getByRole('combobox', { name: 'Previous course' });

        await fireEvent.input(input, { target: { value: 'BS' } });
        await fireEvent.keyDown(input, { key: 'ArrowUp' });

        expect(input.getAttribute('aria-activedescendant')).toBe(
            'previous-course-suggestions-custom',
        );
        expect(
            view
                .getByRole('option', { name: 'Use entered text: BS' })
                .getAttribute('aria-selected'),
        ).toBe('true');
    });
    it('does not complete a unique alias after Escape dismisses the list', async () => {
        const view = renderCourseInput();
        const input = view.getByRole('combobox', { name: 'Previous course' });

        await fireEvent.input(input, { target: { value: 'BSIT' } });
        await fireEvent.keyDown(input, { key: 'Escape' });
        await fireEvent.keyDown(input, { key: 'Tab' });

        expect(input).toHaveProperty('value', 'BSIT');
        expect(view.queryByRole('listbox')).toBeNull();
    });

    it('scrolls the active keyboard option into view', async () => {
        const original = Object.getOwnPropertyDescriptor(
            HTMLElement.prototype,
            'scrollIntoView',
        );
        const scrollIntoView = vi.fn();
        Object.defineProperty(HTMLElement.prototype, 'scrollIntoView', {
            configurable: true,
            value: scrollIntoView,
        });

        try {
            const view = renderCourseInput();
            const input = view.getByRole('combobox', {
                name: 'Previous course',
            });

            await fireEvent.input(input, { target: { value: 'BS' } });
            await fireEvent.keyDown(input, { key: 'ArrowDown' });

            await waitFor(() =>
                expect(scrollIntoView).toHaveBeenCalledWith({
                    block: 'nearest',
                }),
            );
        } finally {
            if (original) {
                Object.defineProperty(
                    HTMLElement.prototype,
                    'scrollIntoView',
                    original,
                );
            } else {
                Reflect.deleteProperty(HTMLElement.prototype, 'scrollIntoView');
            }
        }
    });

    it('closes on Escape without discarding the applicant entry', async () => {
        const view = renderCourseInput();
        const input = view.getByRole('combobox', { name: 'Previous course' });

        await fireEvent.input(input, {
            target: { value: 'An unlisted program' },
        });
        await fireEvent.keyDown(input, { key: 'Escape' });

        expect(input).toHaveProperty('value', 'An unlisted program');
        expect(view.queryByRole('listbox')).toBeNull();
    });

    it('keeps an empty catalog usable for unlisted names', async () => {
        const view = render(ApplicantIntakeSuggestionInput, {
            props: {
                id: 'empty-school',
                label: 'Last school',
                suggestions: [],
            },
        });
        const input = view.getByRole('combobox', { name: 'Last school' });
        await fireEvent.focus(input);
        expect(input.getAttribute('aria-expanded')).toBe('false');
        await fireEvent.input(input, {
            target: { value: 'My unlisted school' },
        });
        await fireEvent.click(
            view.getByRole('option', {
                name: 'Use entered text: My unlisted school',
            }),
        );
        expect(input).toHaveProperty('value', 'My unlisted school');
    });
});
