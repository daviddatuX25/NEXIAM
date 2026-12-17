// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';

vi.mock('@/Pages/Applicant/ApplicantLayout.svelte', () => ({
    default: (anchor: unknown, { children }: { children?: (anchor: unknown) => void }) => children?.(anchor),
}));
vi.mock('@/Components/kit/Walkthrough/TourTriggerGlyph.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/Walkthrough/XiamNpcDialog.svelte', () => ({ default: () => null }));
vi.mock('@/Components/Admission/DocumentRequirementsPanel.svelte', () => ({ default: () => null }));

import MyApplication from '../../resources/js/Pages/Applicant/MyApplication.svelte';

afterEach(cleanup);

const application = {
    reference_code: 'SYN-2026-00001', status: 'pending', needs_correction: false,
    can_amend: true, preferences: [], program_preferences: [],
    personal: { name: 'Synthetic Applicant', birthdate: '2001-01-01', sex: 'female' },
};

function checklist(latestStatus = 'not_checked', mandatory = true, status = 'current') {
    return {
        status,
        // The public projection deliberately omits the internal set ID.
        set: { version: 1 },
        items: [{ id: 1, label: 'Required physical paper', item_kind: 'document', is_mandatory: mandatory, latest_status: latestStatus }],
    };
}
const reminder = {
    outstanding_items: ['Required physical paper'],
    location: null,
    contact: { phone: '555-0140', email: 'registrar@example.test' },
};


describe('applicant physical hand-in reminder visibility', () => {
    it('shows a concise reminder and reveals the contact and verification details', async () => {
        render(MyApplication, { props: { application, document_checklist: checklist(), registrar_hand_in_reminder: reminder } });
        expect(screen.getByRole('heading', { name: /Bring outstanding documents to the Registrar/i })).toBeTruthy();
        const details = screen.getByLabelText('More information about Registrar document hand-in');
        expect(details.closest('details')?.open).toBe(false);
        await fireEvent.click(details);
        expect(details.closest('details')?.open).toBe(true);
        expect(screen.getByText(/does not mean your documents were not received/i)).toBeTruthy();
        expect(screen.getByText(/receiving location is unavailable/i)).toBeTruthy();
        expect(screen.getByRole('link', { name: 'registrar@example.test' })).toBeTruthy();
    });

    it('hides the reminder when the server reports no outstanding physical items', () => {
        render(MyApplication, { props: { application, document_checklist: checklist('verified'), registrar_hand_in_reminder: null } });
        expect(screen.queryByRole('heading', { name: /Bring outstanding documents to the Registrar/i })).toBeNull();
    });

    it('offers only the combined application form from My Application', () => {
        render(MyApplication, {
            props: {
                application,
                icat_form: { attempt_id: 42, combined_template_id: 10, permit_template_id: 11 },
            },
        });

        expect(screen.getByRole('button', { name: /Download ICAT Form 1a \/ 1b/ })).toBeTruthy();
        expect(screen.queryByRole('button', { name: /Download Form 1b permit cut/ })).toBeNull();
    });

});
