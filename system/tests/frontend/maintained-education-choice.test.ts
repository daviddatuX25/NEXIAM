// @vitest-environment jsdom
import { afterEach, describe, expect, it, vi } from 'vitest';
import { cleanup, fireEvent, render, within } from '@testing-library/svelte';
import MaintainedEducationChoiceHarness from './fixtures/MaintainedEducationChoiceHarness.svelte';
import ApplicantIntakeSuggestionInput from '../../resources/js/Components/ApplicantIntakeSuggestionInput.svelte';

afterEach(() => cleanup());

function identity(view: {
    getByTestId(id: string): HTMLElement;
}): Record<string, unknown> {
    return JSON.parse(view.getByTestId('identity').textContent ?? '{}');
}

describe('maintained applicant education choices', () => {
    it('stores exact listed SHS entry identity and retains acronym text when labels collide', async () => {
        const view = render(MaintainedEducationChoiceHarness);
        const selector = view.getByRole('combobox', {
            name: 'SHS track / strand',
        });
        expect(
            view.getAllByRole('option', {
                name: /Science, Technology, Engineering and Mathematics/,
            }),
        ).toHaveLength(3);
        expect(view.getAllByRole('option', { name: /· Current/ })).toHaveLength(
            2,
        );
        expect(view.getByRole('option', { name: /· Legacy/ })).toBeTruthy();
        expect(
            view.getByRole('option', { name: /Source: deped-shs · ID 11$/ }),
        ).toBeTruthy();
        expect(
            view.getByRole('option', { name: /Source: deped-shs · ID 13$/ }),
        ).toBeTruthy();

        await fireEvent.change(selector, { target: { value: '12' } });

        expect(identity(view)).toEqual({
            applicantType: 'new',
            strand: 'STEM',
            entryId: 12,
            entryVersion: 4,
            choice: 'listed',
        });
        expect(selector).toHaveProperty('value', '12');
    });

    it('keeps Other as a separate actual-text choice, including when the list is empty', async () => {
        const view = render(MaintainedEducationChoiceHarness);
        await fireEvent.change(
            view.getByRole('combobox', { name: 'Applicant type' }),
            { target: { value: 'transferee' } },
        );

        const selector = view.getByRole('combobox', {
            name: 'Previous course',
        });
        expect(within(selector).getAllByRole('option')).toHaveLength(2);
        await fireEvent.change(selector, { target: { value: 'other' } });
        const otherText = view.getByRole('textbox', {
            name: 'Other previous course',
        });
        await fireEvent.input(otherText, {
            target: { value: 'Applied Environmental Science' },
        });

        expect(identity(view)).toEqual({
            applicantType: 'transferee',
            strand: 'Applied Environmental Science',
            entryId: null,
            entryVersion: null,
            choice: 'other',
        });
        expect(otherText).toHaveProperty('required', true);
    });

    it('clears stale identity on pathway changes and keeps ALS separate from education selectors', async () => {
        const view = render(MaintainedEducationChoiceHarness);
        await fireEvent.change(
            view.getByRole('combobox', { name: 'SHS track / strand' }),
            { target: { value: '11' } },
        );
        expect(identity(view).entryId).toBe(11);

        await fireEvent.change(
            view.getByRole('combobox', { name: 'Applicant type' }),
            { target: { value: 'als' } },
        );
        expect(
            view.queryByRole('combobox', { name: 'SHS track / strand' }),
        ).toBeNull();
        expect(
            view.queryByRole('combobox', { name: 'Previous course' }),
        ).toBeNull();
        expect(identity(view)).toEqual({
            applicantType: 'als',
            strand: '',
            entryId: null,
            entryVersion: null,
            choice: null,
        });
    });
    it('keeps same-label school choices distinct and applies an address only on explicit selection', async () => {
        const onselect = vi.fn();
        const view = render(ApplicantIntakeSuggestionInput, {
            props: {
                id: 'school',
                label: 'School',
                value: '',
                suggestions: [
                    {
                        key: 'school-101',
                        label: 'Central High School',
                        aliases: [],
                        address: 'North Road',
                    },
                    {
                        key: 'school-102',
                        label: 'Central High School',
                        aliases: [],
                        address: 'South Road',
                    },
                ],
                onselect,
            },
        });
        const input = view.getByRole('combobox', { name: 'School' });
        await fireEvent.input(input, { target: { value: 'Central' } });
        const matches = view.getAllByRole('option', {
            name: /Central High School/,
        });
        expect(matches).toHaveLength(2);
        expect(onselect).not.toHaveBeenCalled();

        await fireEvent.click(matches[1]);
        expect(onselect).toHaveBeenCalledWith(
            expect.objectContaining({
                key: 'school-102',
                address: 'South Road',
            }),
        );
    });

    it('records a selected previous-course name separately from its acronym and identity', async () => {
        const view = render(MaintainedEducationChoiceHarness, {
            props: {
                previousCourses: [
                    {
                        id: 51,
                        version: 2,
                        key: 'course-51',
                        label: 'Bachelor of Science in Computer Engineering',
                        aliases: [],
                        acronym: 'BSCpE',
                        classification: null,
                        source: 'synthetic-course-reference',
                    },
                ],
            },
        });
        await fireEvent.change(
            view.getByRole('combobox', { name: 'Applicant type' }),
            { target: { value: 'transferee' } },
        );
        await fireEvent.change(
            view.getByRole('combobox', { name: 'Previous course' }),
            { target: { value: '51' } },
        );

        expect(identity(view)).toEqual({
            applicantType: 'transferee',
            strand: 'Bachelor of Science in Computer Engineering',
            entryId: 51,
            entryVersion: 2,
            choice: 'listed',
        });
    });

    it('searches aliases without replacing the existing explicit selection', async () => {
        const view = render(MaintainedEducationChoiceHarness);
        const selector = view.getByRole('combobox', {
            name: 'SHS track / strand',
        });
        await fireEvent.change(selector, { target: { value: '11' } });
        await fireEvent.input(
            view.getByRole('searchbox', { name: 'Search SHS track / strand' }),
            { target: { value: 'Historical Science' } },
        );

        expect(identity(view).entryId).toBe(11);
        expect(selector).toHaveProperty('value', '11');
        expect(
            within(selector).queryByRole('option', { name: /ID 13$/ }),
        ).toBeNull();
        expect(
            within(selector).getByRole('option', { name: /Legacy/ }),
        ).toHaveProperty('value', '12');
        await fireEvent.change(selector, { target: { value: '12' } });
        expect(identity(view).entryId).toBe(12);
    });
    it('loads bounded bachelor options and retains a selected course outside the current search', async () => {
        const requests: URL[] = [];
        const selectedCourse = {
            id: 51,
            key: 'course-51',
            version: 2,
            label: 'Bachelor of Science in Computer Engineering',
            aliases: ['BSCpE'],
            acronym: 'BSCpE',
            classification: null,
            source: 'CHED',
            source_key: 'PH0001',
            qualification_level: 'bachelor',
            discipline_code: 'engineering',
            discipline_name: 'Engineering',
        };
        const resultCourse = {
            id: 52,
            key: 'course-52',
            version: 1,
            label: 'Bachelor of Science in Accountancy',
            aliases: ['BSA'],
            acronym: 'BSA',
            classification: null,
            source: 'CHED',
            source_key: 'PH0002',
            qualification_level: 'bachelor',
            discipline_code: 'accounting',
            discipline_name: 'Accounting',
        };
        vi.stubGlobal(
            'fetch',
            vi.fn(async (input: RequestInfo | URL) => {
                requests.push(new URL(String(input), 'http://nexiam.test'));
                return {
                    ok: true,
                    json: async () => ({
                        items: [resultCourse],
                        next_cursor: null,
                        selected: selectedCourse,
                        disciplines: [
                            { code: 'accounting', name: 'Accounting' },
                        ],
                    }),
                };
            }),
        );

        const view = render(MaintainedEducationChoiceHarness, {
            props: {
                previousCourses: [selectedCourse],
                optionsUrl: '/apply/education-options',
            },
        });
        await fireEvent.change(
            view.getByRole('combobox', { name: 'Applicant type' }),
            { target: { value: 'transferee' } },
        );
        const selector = view.getByRole('combobox', {
            name: 'Previous course',
        });
        await fireEvent.change(selector, { target: { value: '51' } });
        await fireEvent.input(
            view.getByRole('searchbox', { name: 'Search Previous course' }),
            { target: { value: 'accountancy' } },
        );

        await view.findByRole('option', {
            name: /Bachelor of Science in Accountancy/,
        });
        expect(requests).toHaveLength(1);
        expect(requests[0].pathname).toBe('/apply/education-options');
        expect(requests[0].searchParams.get('category')).toBe(
            'previous_courses',
        );
        expect(requests[0].searchParams.get('search')).toBe('accountancy');
        expect(requests[0].searchParams.get('selected_id')).toBe('51');
        expect(requests[0].searchParams.get('limit')).toBe('25');
        expect(identity(view)).toMatchObject({
            strand: selectedCourse.label,
            entryId: 51,
            entryVersion: 2,
            choice: 'listed',
        });
        expect(
            within(selector).getByRole('option', {
                name: /Bachelor of Science in Computer Engineering/,
            }),
        ).toHaveProperty('value', '51');
        expect(
            within(selector).getByRole('option', {
                name: /Source: CHED \/ PH0002/,
            }),
        ).toHaveProperty('value', '52');
    });

    it('requires explicit review before updating a stale selected revision', async () => {
        const view = render(MaintainedEducationChoiceHarness, {
            props: { staleSelection: true },
        });
        expect(identity(view)).toMatchObject({
            strand: 'OLD',
            entryId: 11,
            entryVersion: 1,
        });
        expect(view.getByRole('alert').textContent).toContain('changed');
        await fireEvent.click(
            view.getByRole('button', { name: 'Use current revision' }),
        );
        expect(identity(view)).toMatchObject({
            strand: 'STEM',
            entryId: 11,
            entryVersion: 3,
        });
        expect(view.queryByRole('alert')).toBeNull();
    });
});
