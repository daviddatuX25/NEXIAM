// @vitest-environment jsdom

import { cleanup, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';

vi.mock('@/Pages/Applicant/ApplicantLayout.svelte', () => ({
    default: (
        _anchor: unknown,
        { children }: { children?: (anchor: unknown) => void },
    ) => children?.(_anchor),
}));
vi.mock('@/Components/kit/Walkthrough/TourTriggerGlyph.svelte', () => ({
    default: () => null,
}));
vi.mock('@/Components/kit/Xiam/XiamNpcDialog.svelte', () => ({
    default: () => null,
}));

import MyApplication from '../../resources/js/Pages/Applicant/MyApplication.svelte';

afterEach(() => cleanup());

const application = {
    reference_code: 'APP-2026-000003',
    status: 'accepted',
    needs_correction: false,
    can_amend: false,
    amend_disabled_reason: 'This application has already been accepted.',
    correction_notes: null,
    correction_href: null,
    personal: {
        name: 'Applicant Example',
        birthdate: '2001-01-01',
        sex: 'female',
        contact_phone: null,
        contact_email: null,
        address: null,
        last_school: null,
        strand: null,
    },
    preferences: [],
    program_preferences: [],
    submitted_at: null,
};

describe('applicant application reference', () => {
    it('shows the normalized Application No once, not as Applicant No or NOA number', () => {
        render(MyApplication, {
            props: { application, document_checklist: null },
        });

        expect(screen.getByText('Application No. ICAT-TC2026-0003')).toBeTruthy();
        expect(screen.queryByText(/NOA No\./i)).toBeNull();
        expect(screen.getAllByText(/ICAT-TC2026-0003/)).toHaveLength(1);
    });

    it('shows condensed Form 1a/1b print guidance alongside download controls', () => {
        render(MyApplication, {
            props: {
                application,
                document_checklist: null,
                icat_form: { attempt_id: 3, combined_template_id: 7 },
            },
        });

        expect(
            screen.getByText('To avoid printing twice, wait until your exam schedule is published. You can print now and add the schedule by hand later.'),
        ).toBeTruthy();
    });
});
