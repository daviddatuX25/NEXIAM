// @vitest-environment jsdom

import { cleanup, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';

vi.mock('@/Layouts/HomeLayout.svelte', () => ({
    default: (anchor: Record<string, unknown>, { children }: { children?: (anchor: Record<string, unknown>) => unknown }) => children?.(anchor),
}));
vi.mock('@/Components/kit/Walkthrough/TourTriggerGlyph.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/kit/Walkthrough/XiamNpcDialog.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/ApplicantBirthdateInput.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/ApplicantIntakeSuggestionInput.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/PhilippineAddressSelector.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/Admission/ApplicantStatusDeclarationsSection.svelte', () => ({
    default: () => null,
}));

import Apply from '../../resources/js/Pages/Admission/Apply.svelte';
import IntakeCorrectionFields from '../../resources/js/Pages/Admission/IntakeCorrectionFields.svelte';

afterEach(() => cleanup());

function expectOptionalTwelveDigitLrn(input: HTMLInputElement): void {
    expect(input.inputMode).toBe('numeric');
    expect(input.maxLength).toBe(12);

    for (const value of ['', '012345678901']) {
        input.value = value;
        expect(input.checkValidity()).toBe(true);
    }

    for (const value of ['12345678901', '1234567890123']) {
        input.value = value;
        expect(input.checkValidity()).toBe(false);
    }
}

describe('native LRN validity on admission forms', () => {
    it('accepts blank or exactly twelve digits in the rendered Apply form', () => {
        window.sessionStorage.clear();
        render(Apply, {
            props: {
                page_state: 'ready',
                institution: { id: 1, name: 'Synthetic Institute' },
                cycle: { id: 1, name: 'Synthetic cycle' },
                window: { id: 1, name: 'Synthetic window' },
                programs: [],
                privacy_policy: null,
                intake_suggestions: { schools: [], shs: [], programs: [] },
            },
        });

        expectOptionalTwelveDigitLrn(screen.getByLabelText('Learner Reference Number (LRN)'));
    });

    it('accepts blank or exactly twelve digits in rendered intake correction fields', () => {
        const form = {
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
            lrn: '',
            place_of_birth: '',
            citizenship: 'Filipino',
            religion: '',
            campus_preference_1: 'Tagudin',
            campus_preference_2: '',
            program_preference_1_code: '',
            program_preference_2_code: '',
            indigenous_peoples_status: '',
            pwd_status: '',
            solo_parent_status: '',
            four_ps_status: '',
            processing: false,
            clearErrors: vi.fn(),
        };
        render(IntakeCorrectionFields, {
            props: { form, intake_suggestions: { schools: [], shs: [], programs: [] }, programs: [] },
        });

        expectOptionalTwelveDigitLrn(screen.getByLabelText('Learner Reference Number (LRN)'));
    });
});
