// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return { ...actual, usePage: () => ({ props: { flash: {}, errors: {} }, url: '/admissions/support/fixture' }) };
});

import ApplicantAdmissionSupport from '../../resources/js/Pages/Admission/ApplicantAdmissionSupport.svelte';

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
});

beforeEach(() => {
    vi.stubGlobal('matchMedia', vi.fn(() => ({
        matches: false,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
    })));
});

describe('Applicant admission support replay', () => {
    it('opens the registered text-only guide without exposing applicant data', async () => {
        render(ApplicantAdmissionSupport, {
            page_state: 'ready',
            role: 'guidance',
            attempt: { id: 'fixture', name: 'Synthetic Applicant', reference_code: 'SYN-1' },
            support: { readiness: { result_ready: true }, preferences: [], models: [] },
            online_consultation: { visible: true, can_start: true },
        });

        await fireEvent.click(screen.getByRole('button', { name: 'Applicant admission support guide' }));
        const guidePanel = screen.getByRole('region', { name: 'Xiam walkthrough' });
        const explanation = screen.getByRole('button', { name: 'Tour explanation. Click to reveal all text immediately.' });
        await fireEvent.click(explanation);
        expect(explanation.textContent).toMatch(/Review support information and visible controls/);
        expect(guidePanel.textContent).not.toContain('Synthetic Applicant');
        expect(guidePanel.textContent).not.toContain('SYN-1');
        expect(screen.getByRole('button', { name: 'Start online consultation' })).toBeTruthy();
    });
});
