// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const pageMock = vi.hoisted(() => ({
    component: 'Setup/AiCenter',
    url: '/setup/ai-center',
    props: {
        auth: { user: { id: 1, name: 'AI Setup Reviewer', office: 'admin' } },
        flash: {},
        staff_navigation: [],
        walkthroughProgress: null,
    },
}));

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return { ...actual, usePage: () => pageMock };
});

import {
    walkthroughCoordinator,
    walkthroughLaunchBlocked,
} from '../../resources/js/lib/walkthrough/coordinator';
import {
    resolveSetupAiCenterGuide,
    type SetupAiCenterContext,
    type SetupAiCenterTab,
} from '../../resources/js/lib/walkthrough/tours/setup-ai-center';
import AiCenter from '../../resources/js/Pages/Setup/AiCenter.svelte';

const tabs: SetupAiCenterTab[] = ['Overview & Budgets', 'Capability Switchboard', 'Activity & Holds'];
const base: SetupAiCenterContext = {
    isUmbrellaAdmin: false,
    activeTab: 'Overview & Budgets',
    emergencyStopActive: false,
    applicantInquiryPaused: false,
    modalOpen: false,
};
const textFor = (context: SetupAiCenterContext) => resolveSetupAiCenterGuide(context).steps.map((step) => step.text).join(' ');

beforeEach(() => {
    walkthroughCoordinator.cancelActiveSession();
    vi.stubGlobal('matchMedia', vi.fn(() => ({
        matches: true,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
    })));
});

afterEach(() => {
    cleanup();
    walkthroughCoordinator.cancelActiveSession();
    vi.unstubAllGlobals();
    document.body.replaceChildren();
    vi.restoreAllMocks();
});

describe('AI Control Center guide', () => {
    it('distinguishes institutional governance from the own-office overview', () => {
        const umbrella = textFor({ ...base, isUmbrellaAdmin: true });
        const office = textFor(base);

        expect(umbrella).toContain('Institutional Umbrella');
        expect(umbrella).toContain('across offices');
        expect(umbrella).toContain('Central Applicant AI Governance');
        expect(umbrella).toContain('Office Pool Allocations');
        expect(office).toContain('Office Governance');
        expect(office).toContain('own office');
        expect(office).toContain('Own-Office Pool Meter');
        expect(office).toContain('Own-Office Staff Quota Ledger');
        expect(office).not.toContain('Central Applicant AI Governance');
        expect(office).not.toContain('Office Pool Allocations');
    });

    it.each(tabs)('explains the current %s tab separately from the other sections', (activeTab) => {
        const guide = resolveSetupAiCenterGuide({ ...base, activeTab });
        const current = guide.steps.find((step) => step.id === 'current-section');

        expect(current?.title).toBe(activeTab);
        expect(textFor({ ...base, activeTab })).toContain('Overview & Budgets summarizes usage');
        expect(textFor({ ...base, activeTab })).toContain('Capability Switchboard is separate governance');
        expect(textFor({ ...base, activeTab })).toContain('Activity & Holds is a record-review area');
        if (activeTab !== 'Overview & Budgets') {
            expect(current?.text).not.toContain('Own-Office Pool Meter');
        }
        if (activeTab === 'Capability Switchboard') {
            expect(current?.text).toContain('not usage totals or activity history');
        }
    });

    it('only describes reservation-hold records as visible for umbrella administrators', () => {
        const umbrella = textFor({ ...base, isUmbrellaAdmin: true, activeTab: 'Activity & Holds' });
        const office = textFor({ ...base, activeTab: 'Activity & Holds' });

        expect(umbrella).toContain('also displays Unknown Reservation Holds');
        expect(office).toContain('does not display Unknown Reservation Holds');
        expect(office).toContain('own-office Recent Proposals and Safety Interventions');
        expect(umbrella).toContain('does not inspect or resolve individual records');
    });

    it('acknowledges an active safety stop without repeating its reason or recommending a change', () => {
        const active = textFor({ ...base, emergencyStopActive: true });
        const normal = textFor(base);

        expect(active).toContain('reports an active emergency stop');
        expect(active).toContain('does not change the stop or recommend restoring operations');
        expect(normal).not.toContain('reports an active emergency stop');
        expect(normal).not.toContain('AI is available');
        expect(textFor({ ...base, applicantInquiryPaused: true })).toContain('Central Applicant AI is paused');
        expect(textFor({ ...base, isUmbrellaAdmin: true, applicantInquiryPaused: true })).not.toContain('Campus Status');
    });

    it('uses only page-state booleans and tab names, never private projected records', () => {
        const sensitive = 'PRIVATE_SENTINEL_NEVER_NARRATE';
        const context = {
            ...base,
            usage: { total_used: sensitive },
            provider_config: { custom_api_key: sensitive, base_url: sensitive },
            model_info: { emergency_stop_reason: sensitive },
            switchboard: [{ id: sensitive, description: sensitive }],
            proposals: [{ capability_id: sensitive }],
            interventions: [{ reason: sensitive }],
            unknown_holds: [{ run_id: sensitive }],
        };

        expect(JSON.stringify(resolveSetupAiCenterGuide(context))).not.toContain(sensitive);
    });

    it('keeps every scope, tab, safety, and modal variant constrained to safe structural landmarks with local next/complete steps', () => {
        for (const isUmbrellaAdmin of [false, true]) {
            for (const activeTab of tabs) {
                for (const emergencyStopActive of [false, true]) {
                    for (const applicantInquiryPaused of [false, true]) {
                        for (const modalOpen of [false, true]) {
                            const guide = resolveSetupAiCenterGuide({ isUmbrellaAdmin, activeTab, emergencyStopActive, applicantInquiryPaused, modalOpen });
                            expect(guide.id).toBe('page:Setup/AiCenter');
                            expect(guide.allowAskAi).toBe(false);
                            if (modalOpen) {
                                expect(guide.steps.every((step) => step.target === undefined)).toBe(true);
                            } else {
                                expect(guide.steps.length).toBeGreaterThanOrEqual(3);
                                const targetIds = guide.steps.flatMap((step) => step.target?.dataTour ? [step.target.dataTour] : []);
                                expect(targetIds.length).toBeGreaterThanOrEqual(3);
                                expect(targetIds.every((id) => id.startsWith('setup-ai-center-'))).toBe(true);
                            }
                            expect(guide.steps.every((step) => step.advance.kind === 'next')).toBe(true);
                            for (const step of guide.steps) {
                                if (step.advance.kind === 'next' && step.advance.destination.kind === 'step') {
                                    const stepId = step.advance.destination.stepId;
                                    expect(guide.steps.some((candidate) => candidate.id === stepId)).toBe(true);
                                }
                            }
                        }
                    }
                }
            }
        }
    });

    it.each(['providerOpen', 'stopOpen', 'extensionOpen'])('blocks manual launch while a visible %s dialog is active', (dialogState) => {
        expect(textFor({ ...base, modalOpen: true })).toContain('A privileged dialog is open');
        expect(resolveSetupAiCenterGuide({ ...base, modalOpen: true }).steps).toHaveLength(1);

        vi.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockReturnValue({ width: 320, height: 200 } as DOMRect);
        const panel = document.createElement('div');
        panel.setAttribute('data-xiam-walkthrough', 'true');
        document.body.appendChild(panel);
        expect(walkthroughLaunchBlocked(panel)).toBe(false);

        const dialog = document.createElement('div');
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.setAttribute('aria-label', dialogState);
        document.body.appendChild(dialog);
        expect(walkthroughLaunchBlocked(panel)).toBe(true);
        dialog.remove();
        expect(walkthroughLaunchBlocked(panel)).toBe(false);
    });
    it('opens a single page-header guide using the AI Center local scope projection', async () => {
        render(AiCenter, {
            props: {
                is_umbrella_admin: true,
                actor_office: 'admin',
                model_info: { emergency_stop: false },
                policy: { applicant_inquiry_enabled: true },
            },
        });

        const replay = await screen.findByRole('button', { name: 'Xiam Guide & Tour' });
        expect(screen.getAllByRole('button', { name: 'Xiam Guide & Tour' })).toHaveLength(1);
        await fireEvent.click(replay);
        const panel = await screen.findByRole('region', { name: 'Xiam walkthrough' });

        expect(panel.textContent).toContain('Institutional Umbrella view of AI governance');
    });
});
