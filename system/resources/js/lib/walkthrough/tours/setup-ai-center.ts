import type { TourDefinition, TourStep } from '../types';

export type SetupAiCenterTab = 'Overview & Budgets' | 'Capability Switchboard' | 'Activity & Holds';

export type SetupAiCenterContext = {
    readonly isUmbrellaAdmin: boolean;
    readonly activeTab: SetupAiCenterTab;
    readonly emergencyStopActive: boolean;
    readonly applicantInquiryPaused: boolean;
    readonly modalOpen: boolean;
};

export function resolveSetupAiCenterGuide(context: SetupAiCenterContext): TourDefinition {
    const scopeText = context.isUmbrellaAdmin
        ? 'This is the Institutional Umbrella view of AI governance across offices. It is distinct from an own-office workspace; visible controls remain subject to server authorization.'
        : 'This is the Office Governance view for your own office, not institution-wide governance. Its usage, staff ledger, capabilities, and activity are scoped to your office. Campus Status reports central safety and applicant-inquiry state, not permission to change institutional policy.';
    const currentSectionText = context.activeTab === 'Overview & Budgets'
        ? context.isUmbrellaAdmin
            ? 'Overview & Budgets is currently selected. It shows usage summaries, Central Applicant AI Governance, Office Pool Allocations, the Staff Quota Ledger, and office usage. Reading these summaries is separate from changing policy or allocations; this guide does not repeat usage amounts or operate their controls.'
            : 'Overview & Budgets is currently selected. It shows usage summaries, the Own-Office Pool Meter, and the Own-Office Staff Quota Ledger. These are your office projections, not an institution-wide budget editor. This guide does not repeat usage amounts or operate quota controls.'
        : context.activeTab === 'Capability Switchboard'
          ? `Capability Switchboard is currently selected. It shows ${context.isUmbrellaAdmin ? 'institutional' : 'own-office'} capability governance, not usage totals or activity history. Search and grouped entries belong to this separate section. This guide does not repeat switchboard details, target entries, or change capabilities or locks.`
          : context.isUmbrellaAdmin
            ? 'Activity & Holds is currently selected. It shows Recent Proposals and Safety Interventions and also displays Unknown Reservation Holds. These are review records, not instructions to approve an assistant action or decide a billing outcome. This guide does not inspect or resolve individual records.'
            : 'Activity & Holds is currently selected. It shows own-office Recent Proposals and Safety Interventions; it does not display Unknown Reservation Holds. These records are separate from capability governance and usage summaries. This guide does not inspect or resolve individual records.';
    const safetyText = context.emergencyStopActive
        ? 'The page reports an active emergency stop. This guide does not change the stop or recommend restoring operations.'
        : 'A normal circuit-breaker state is not a guarantee that an AI request is permitted or available; server authorization, policy, and capacity still apply.';
    const steps: TourStep[] = context.modalOpen
        ? [{
            id: 'dialog-boundary',
            phase: 'guidance',
            title: 'Keep the current dialog separate',
            titleFil: 'Tapusin muna ang nakabukas na dialog',
            text: 'A privileged dialog is open. Walkthrough launch remains blocked by the existing modal guard. Finish or close that task through the page before replaying this guide; the guide does not read dialog contents, dismiss it, or submit it.',
            textFil: 'May nakabukas na privileged dialog ngayon. Isara o tapusin muna iyon bago i-replay ang guide.',
            emotion: 'thinking',
            advance: { kind: 'next', destination: { kind: 'complete' } },
        }]
        : [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Understand this governance scope',
                titleFil: 'Kamusta! AI Governance Scope',
                text: scopeText,
                textFil: context.isUmbrellaAdmin
                    ? 'Kamusta! Kuya Xiam here. Ito ang Institutional Umbrella view ng AI governance sa lahat ng offices.'
                    : 'Kamusta! Kuya Xiam here. Ito ang Office Governance view para lang sa sarili mong office; ipinapakita rin sa Campus Status ang safety at Applicant AI state.',
                emotion: 'hi',
                ...(!context.isUmbrellaAdmin ? { target: { dataTour: 'setup-ai-center-campus-status' } } : { target: { dataTour: 'setup-ai-center-tabs' } }),
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'sections' } },
            },
            {
                id: 'sections',
                phase: 'concept',
                title: 'Three separate sections',
                titleFil: 'Tatlong hiwalay na AI Control sections',
                text: 'Overview & Budgets summarizes usage and the policy or ledger areas available in your scope. Capability Switchboard is separate governance of available capabilities. Activity & Holds is a record-review area. The guide explains the selected section without switching tabs or operating any controls.',
                textFil: 'Gamitin ang navigation tabs na ito para lumipat between Overview & Budgets, Capability Switchboard, at Activity & Holds.',
                emotion: 'thinking',
                target: { dataTour: 'setup-ai-center-tabs' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'current-section' } },
            },
            {
                id: 'current-section',
                phase: 'workflow',
                title: context.activeTab,
                titleFil: `Kasalukuyang tab: ${context.activeTab}`,
                text: currentSectionText,
                textFil: `Naka-select ngayon ang ${context.activeTab}. I-review ang workspace panel na ito ayon sa scope at permissions ng account mo.`,
                emotion: 'talking-presenting',
                target: { dataTour: 'setup-ai-center-workspace' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'safety-boundary' } },
            },
            {
                id: 'safety-boundary',
                phase: 'guidance',
                title: 'Guidance does not authorize changes',
                titleFil: 'Guide lang ito—walang binabagong AI policy',
                text: `${safetyText}${!context.isUmbrellaAdmin && context.applicantInquiryPaused ? ' Campus Status reports that Central Applicant AI is paused; this does not describe every staff capability.' : ''} This guide is text-only: it does not configure a provider, change budgets or quotas, toggle capabilities, operate the emergency stop, resolve holds, or repeat private audit text. Any operational decision remains outside this walkthrough.`,
                textFil: 'Hindi binabago ng guide na ito ang providers, budgets, switchboard locks, o emergency stop, at hindi rin ito nagbabasa ng private audit details.',
                emotion: 'thinking',
                advance: { kind: 'next', destination: { kind: 'complete' } },
            },
        ];

    return {
        id: 'page:Setup/AiCenter',
        revision: 3,
        title: 'AI Control Center Guide',
        domain: 'setup',
        persona: 'staff-copilot',
        start: context.modalOpen ? 'dialog-boundary' : 'overview',
        allowAskAi: false,
        steps,
    };
}
