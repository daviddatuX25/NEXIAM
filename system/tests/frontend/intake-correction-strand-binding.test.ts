// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';

vi.mock('@/Components/ApplicantBirthdateInput.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/PhilippineAddressSelector.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/Admission/ApplicantStatusDeclarationsSection.svelte', () => ({
    default: () => null,
}));

import IntakeCorrectionFields from '../../resources/js/Pages/Admission/IntakeCorrectionFields.svelte';

const suggestions = {
    schools: [],
    shs: [{ key: 'stem', label: 'STEM', aliases: ['Science, Technology, Engineering and Mathematics'] }],
    programs: [{ key: 'bsit', label: 'Bachelor of Information Technology', aliases: ['BSIT'] }],
};

function makeForm() {
    return {
        errors: {},
        applicant_type: 'new',
        identity_first_name: '',
        identity_middle_name: '',
        identity_last_name: '',
        identity_suffix: '',
        contact_email: '',
        identity_birthdate: '',
        identity_sex: '',
        last_school_enrolled: '',
        strand: '',
        contact_phone: '',
        address_line: '',
        city: '',
        province: '',
        zip_code: '',
        program_preference_1_code: '',
        program_preference_2_code: '',
        program_preference_3_code: '',
        indigenous_peoples_status: '',
        pwd_status: '',
        solo_parent_status: '',
        four_ps_status: '',
        processing: false,
        clearErrors: vi.fn(),
    };
}

afterEach(() => cleanup());

describe('IntakeCorrectionFields strand binding', () => {
    it('stores an explicitly selected source suggestion and a later edited value on the form', async () => {
        const form = makeForm();
        render(IntakeCorrectionFields, {
            props: { form, intake_suggestions: suggestions, programs: [] },
        });

        const strand = screen.getByRole('combobox', { name: 'SHS strand / track' });
        await fireEvent.focus(strand);
        await fireEvent.click(screen.getByRole('button', { name: 'STEM' }));
        expect(form.strand).toBe('STEM');

        await fireEvent.input(strand, { target: { value: 'Custom science strand' } });
        expect(form.strand).toBe('Custom science strand');
    });

    it('uses previous-course suggestions for transferees while retaining direct text edits', async () => {
        const form = { ...makeForm(), applicant_type: 'transferee' };
        render(IntakeCorrectionFields, {
            props: { form, intake_suggestions: suggestions, programs: [] },
        });

        const strand = screen.getByRole('combobox', { name: 'Previous course or program' });
        await fireEvent.focus(strand);
        await fireEvent.click(screen.getByRole('button', { name: 'Bachelor of Information Technology' }));
        expect(form.strand).toBe('Bachelor of Information Technology');

        await fireEvent.input(strand, { target: { value: 'Architecture with urban design' } });
        expect(form.strand).toBe('Architecture with urban design');
    });

    it('uses explicit catalog selections for SHS identity and recorded school address', async () => {
        const form = {
            ...makeForm(),
            shs_school_address: '',
            education_catalog_entry_id: null,
            education_catalog_entry_version: null,
            education_catalog_choice: null,
        };
        render(IntakeCorrectionFields, {
            props: {
                form,
                intake_suggestions: suggestions,
                programs: [],
                education_catalogs: {
                    enabled: true,
                    schools: [
                        {
                            id: 11,
                            version: 2,
                            key: 'school-11',
                            label: 'Synthetic High School',
                            aliases: [],
                            address: 'Recorded North address',
                            address_requires_manual_entry: false,
                        },
                    ],
                    strands: [
                        {
                            id: 42,
                            version: 3,
                            key: 'strand-42',
                            label: 'Science, Technology, Engineering and Mathematics',
                            acronym: 'STEM',
                            aliases: [],
                            classification: 'current',
                        },
                    ],
                    previous_courses: [],
                },
            },
        });

        const school = screen.getByRole('combobox', { name: 'SHS school full name' });
        await fireEvent.focus(school);
        await fireEvent.click(screen.getByRole('button', { name: 'Synthetic High School' }));
        expect(form.last_school_enrolled).toBe('Synthetic High School');
        expect(form.shs_school_address).toBe('Recorded North address');

        await fireEvent.change(
            screen.getByRole('combobox', { name: 'Optional maintained strand identity' }),
            { target: { value: '42' } },
        );
        expect(form.strand).toBe('STEM');
        expect(form.education_catalog_entry_id).toBe(42);
        expect(form.education_catalog_entry_version).toBe(3);
        expect(form.education_catalog_choice).toBe('listed');
    });
});
