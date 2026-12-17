// @vitest-environment jsdom

import {
    cleanup,
    fireEvent,
    render,
    screen,
    within,
} from '@testing-library/svelte';
import { afterEach, beforeEach, expect, it, vi } from 'vitest';

vi.mock('@/Layouts/HomeLayout.svelte', () => ({
    default: (
        anchor: Record<string, unknown>,
        { children }: { children?: (anchor: Record<string, unknown>) => unknown },
    ) => children?.(anchor),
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

import Apply from '../../resources/js/Pages/Admission/Apply.svelte';

beforeEach(() => {
    window.sessionStorage.clear();
});

afterEach(() => {
    cleanup();
    window.sessionStorage.clear();
});

it('moves Personal Information guidance into its header popover', async () => {
    render(Apply, {
        props: {
            page_state: 'ready',
            institution: { id: 1, name: 'Synthetic Institute' },
            cycle: { id: 1, name: 'Synthetic cycle' },
            window: { id: 1, name: 'Synthetic window' },
            programs: [],
            privacy_policy: null,
            intake_suggestions: { schools: [], shs: [], programs: [] },
            shs_options: [
                { value: 'STEM', label: 'STEM' },
                { value: 'ABM', label: 'ABM' },
                { value: 'HUMSS', label: 'HUMSS' },
            ],
        },
    });

    const heading = screen.getByRole('heading', {
        name: 'Personal information',
    });
    const section = heading.closest('section');
    if (section === null) {
        throw new Error('Personal information section is not rendered.');
    }

    expect(
        within(section).queryByText(/Enter your legal name, birthdate/),
    ).toBeNull();
    expect(screen.getByLabelText(/First name/)).toBeTruthy();
    expect(within(section).queryByLabelText(/GWA/i)).toBeNull();
    expect(within(section).queryByLabelText(/grading scale unit/i)).toBeNull();
    expect(within(section).queryByRole('spinbutton')).toBeNull();
    expect(screen.getByLabelText(/General Weighted Average \(GWA\)/i)).toBeTruthy();
    expect(screen.getByLabelText(/grading scale unit/i)).toBeTruthy();
    const strand = screen.getByRole('combobox', { name: /SHS strand \/ track/ }) as HTMLSelectElement;
    expect(Array.from(strand.options).map((option) => option.value)).toEqual(['', 'STEM', 'ABM', 'HUMSS']);

    await fireEvent.click(
        within(section).getByRole('button', { name: 'More information' }),
    );

    expect(within(section).getByRole('tooltip')).toBeTruthy();
    expect(within(section).getByText('Official PSA records')).toBeTruthy();
    expect(
        within(section).getByText(/Enter your legal name, birthdate/),
    ).toBeTruthy();
});
it('renders the verified institutional privacy policy in the compliance dialog', async () => {
    render(Apply, {
        props: {
            page_state: 'ready',
            institution: { id: 1, name: 'ISPSC' },
            cycle: { id: 1, name: 'Academic Cycle 2026' },
            window: { id: 1, name: 'Window A' },
            programs: [],
            privacy_policy: {
                id: 1,
                revision_id: 17,
                title: 'Institutional Admissions Privacy Notice & Applicant Consent Agreement',
                content:
                    '1. STATUTORY MANDATE & LEGAL BASIS\n\nOfficial notice body.',
            },
            intake_suggestions: { schools: [], shs: [], programs: [] },
        },
    });
    const checkbox = screen.getByRole('checkbox');

    const consentLabel = checkbox.parentElement;
    if (consentLabel === null) {
        throw new Error('Privacy consent checkbox has no label.');
    }
    expect(consentLabel.textContent.replace(/\s+/g, ' ')).toContain(
        'I certify that the information provided is true and complete',
    );
    expect(consentLabel.textContent).toContain('Privacy Policy');

    await fireEvent.click(
        screen.getByRole('button', { name: 'Privacy Policy' }),
    );
    expect(
        screen.getByRole('heading', {
            name: 'Institutional Admissions Privacy Notice & Applicant Consent Agreement',
        }),
    ).toBeTruthy();
    expect(screen.getByText(/Verified Institutional Notice/)).toBeTruthy();
    expect(screen.getByText(/Compliance & Credential Notice/)).toBeTruthy();
});
