import type { TourDefinition, TourStep } from '../types';

export type SetupRequirementCreateContext = {
    readonly trackCount: number;
    readonly kindCount: number;
    readonly pageState?: 'ready' | 'denied' | 'unavailable';
    readonly isDirty?: boolean;
};

export function resolveSetupRequirementCreateGuide(context: SetupRequirementCreateContext): TourDefinition {
    const unavailable = context.pageState === 'denied' || context.pageState === 'unavailable';
    const safeToSpot = !unavailable && !context.isDirty;
    const steps: TourStep[] = unavailable
        ? [{
            id: 'overview',
            phase: 'guidance',
            title: 'Requirement setup is unavailable',
            titleFil: 'Hindi available ang requirement setup',
            text: 'Requirement setup is not available in this projection. Follow the page’s access or availability message; this guide does not grant Registrar Requirements or institution setup permissions.',
            textFil: 'Hindi available sa current access ang requirement setup. Sundin ang access notice sa page.',
            emotion: 'thinking',
            advance: { kind: 'next', destination: { kind: 'complete' } },
        }]
        : [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Create a document requirement',
                titleFil: 'Kamusta! Gumawa ng Document Requirement',
                text: `This separate page creates one checklist definition. ${context.trackCount} applicant tracks and ${context.kindCount} item kinds are available in the current setup.`,
                textFil: `Kamusta! Kuya Xiam here. Dito gumagawa ng bagong document requirement para sa Registrar checklist (${context.trackCount} applicant tracks at ${context.kindCount} item kinds available).`,
                emotion: 'hi',
                ...(safeToSpot ? { target: { dataTour: 'setup-requirement-create-overview' } } : {}),
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'policy' } },
            },
            {
                id: 'policy',
                phase: 'workflow',
                title: 'Define the checklist item',
                titleFil: 'I-set ang requirement details at instructions',
                text: 'Choose a stable code and clear label, then set the applicant track, item kind, mandatory status, availability, and any Registrar-approved conditions. Plain-text instructions are shown to applicants and staff. Do not include applicant-specific information.',
                textFil: 'Ilagay ang code, clear label, applicant track, item kind, at plain-text instructions dito sa form. Huwag maglagay ng personal info ng specific applicant.',
                emotion: 'thinking',
                ...(safeToSpot ? { target: { dataTour: 'setup-requirement-form-details' } } : {}),
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'save-safely' } },
            },
            {
                id: 'save-safely',
                phase: 'guidance',
                title: 'Review preview before creating',
                titleFil: 'I-check ang preview bago i-save',
                text: context.isDirty
                    ? 'The form has unsaved changes. Review them against approved Registrar policy before deciding whether to save; this guide does not submit the form. Permission and validation feedback on the page is authoritative.'
                    : 'Creating a requirement makes it available to future checklist initialization; it does not alter checklists already inspected. Save only under approved Registrar policy. Permission and validation feedback on the page is authoritative; this guide does not submit the form.',
                textFil: 'Tingnan ang live requirement preview dito bago mag-save. Sa future checklists lang mag-a-apply ang bagong rule; guide lang ito at hindi magsu-submit para sa iyo.',
                emotion: 'talking-presenting',
                ...(safeToSpot ? { target: { dataTour: 'setup-requirement-form-preview' } } : {}),
                advance: { kind: 'next', destination: { kind: 'complete' } },
            },
        ];
    return { id: 'page:Setup/Requirements/Create', revision: 3, title: 'Create Requirement Guide', domain: 'admissions', persona: 'staff-copilot', start: 'overview', allowAskAi: false, steps };
}
