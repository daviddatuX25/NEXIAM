import type { TourDefinition, TourStep } from '../types';

export type SetupRequirementEditContext = {
    readonly isActive: boolean;
    readonly isMandatory: boolean;
    readonly version: number;
    readonly pageState?: 'ready' | 'denied' | 'unavailable';
    readonly isDirty?: boolean;
};

export function resolveSetupRequirementEditGuide(context: SetupRequirementEditContext): TourDefinition {
    const unavailable = context.pageState === 'denied' || context.pageState === 'unavailable';
    const safeToSpot = !unavailable && !context.isDirty;
    const steps: TourStep[] = unavailable
        ? [{
            id: 'overview',
            phase: 'guidance',
            title: 'Requirement details are unavailable',
            titleFil: 'Hindi available ang requirement details',
            text: 'Requirement details are not available in this projection. Follow the page’s access or availability message; this guide does not grant Registrar Requirements or institution setup permissions.',
            textFil: 'Hindi available sa current access ang requirement details. Sundin ang access notice sa page.',
            emotion: 'thinking',
            advance: { kind: 'next', destination: { kind: 'complete' } },
        }]
        : [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Edit a document requirement',
                titleFil: 'Kamusta! I-edit ang Document Requirement',
                text: `Review the existing checklist definition before changing it. It is currently ${context.isActive ? 'active' : 'inactive'}, ${context.isMandatory ? 'mandatory' : 'optional'}, and at version ${context.version}.`,
                textFil: `Kamusta! Kuya Xiam here. I-review muna ang requirement na ito (${context.isActive ? 'active' : 'inactive'}, ${context.isMandatory ? 'mandatory' : 'optional'}, version ${context.version}) bago i-edit.`,
                emotion: 'hi',
                ...(safeToSpot ? { target: { dataTour: 'setup-requirement-edit-overview' } } : {}),
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'policy' } },
            },
            {
                id: 'policy',
                phase: 'workflow',
                title: 'Understand what changes',
                titleFil: 'Alamin ang epekto ng edits sa requirement',
                text: 'The code is fixed after creation. Review the label, track, item kind, instructions, activation, submission options, and approved conditions. These settings govern future checklist initialization; already-inspected applicant checklists are not rewritten.',
                textFil: 'Hindi na napapalitan ang code pagkatapos magawa. Sa future checklists lang mag-a-apply ang updates sa label, track, o instructions dito.',
                emotion: 'thinking',
                ...(safeToSpot ? { target: { dataTour: 'setup-requirement-form-details' } } : {}),
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'safe-save' } },
            },
            {
                id: 'safe-save',
                phase: 'guidance',
                title: 'Save only approved policy',
                titleFil: 'I-check ang preview at version conflict notice',
                text: context.isDirty
                    ? 'The form has unsaved changes. A version conflict means someone changed this requirement after you opened it; reload and review the latest definition before deciding. Follow the page’s permission and validation feedback. This guide never submits changes.'
                    : 'A version conflict means someone changed this requirement after you opened it; reload and review the latest definition before deciding. Follow the page’s permission and validation feedback, and do not include applicant-specific information in shared instructions. This guide never submits changes.',
                textFil: 'I-verify ang Live requirement preview bago mag-save. Kapag may version conflict, i-reload muna para makuha ang pinakabagong definition; guide lang ito at hindi nagsu-submit.',
                emotion: 'talking-presenting',
                ...(safeToSpot ? { target: { dataTour: 'setup-requirement-form-preview' } } : {}),
                advance: { kind: 'next', destination: { kind: 'complete' } },
            },
        ];
    return { id: 'page:Setup/Requirements/Edit', revision: 3, title: 'Edit Requirement Guide', domain: 'admissions', persona: 'staff-copilot', start: 'overview', allowAskAi: false, steps };
}
