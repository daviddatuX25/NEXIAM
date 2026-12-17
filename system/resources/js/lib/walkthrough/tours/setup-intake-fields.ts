import type { TourDefinition, TourStep } from '../types';

export type SetupIntakeFieldsContext = {
    readonly cycleCount: number;
    readonly selectedCycle: boolean;
    readonly fieldCount: number;
    readonly mandatoryFloorCount: number;
    readonly policyDirty?: boolean;
    readonly requirementsCapability?: boolean;
};

export function resolveSetupIntakeFieldsGuide(context: SetupIntakeFieldsContext): TourDefinition<SetupIntakeFieldsContext> {
    const available = context.cycleCount > 0 && context.selectedCycle;
    const safeToOpen = !context.policyDirty;
    const steps: TourStep<SetupIntakeFieldsContext>[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Application form-field policy',
            titleFil: 'Kamusta! Application Form Fields Policy',
            text: context.cycleCount === 0
                ? 'No academic cycles are available, so there is no cycle-specific policy to review here.'
                : context.selectedCycle
                  ? `This policy is scoped to the selected academic cycle and covers ${context.fieldCount} fields. It is separate from the physical document checklist.`
                  : 'An academic cycle is available, but none is selected; cycle-specific policy details are not available.',
            textFil: context.cycleCount === 0
                ? 'Kamusta! Kuya Xiam here. Walang available academic cycles ngayon, kaya wala pang cycle-specific field policy.'
                : context.selectedCycle
                  ? `Kamusta! Kuya Xiam here. Para sa napiling academic cycle ang policy na ito at sakop ang ${context.fieldCount} fields. Hiwalay ito sa physical document checklist.`
                  : 'Kamusta! Kuya Xiam here. May available cycle pero wala pang napili ngayon.',
            emotion: available ? 'hi' : 'thinking',
            target: available && safeToOpen ? { dataTour: 'setup-intake-fields-overview' } : null,
            when: (ctx) => !ctx.policyDirty,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'levels' } },
        },
        {
            id: 'levels',
            phase: 'workflow',
            title: 'System floor and requirement levels',
            titleFil: 'System mandatory floor at requirement levels',
            text: `The page groups ${context.fieldCount} fields by identity, contact, academic history, and program choices. ${context.mandatoryFloorCount} code-protected mandatory floor fields cannot be relaxed; other requirement levels are policy values and may depend on server authorization.`,
            textFil: `Pinapakita rito ang system-mandatory floor (${context.mandatoryFloorCount} protected fields na hindi pwedeng i-disable) at ang natitirang configurable intake fields.`,
            emotion: 'thinking',
            target: available && safeToOpen ? { dataTour: 'setup-intake-fields-policy' } : null,
            when: (ctx) => !ctx.policyDirty,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'delegation-and-save' } },
        },
        {
            id: 'delegation-and-save',
            phase: 'guidance',
            title: 'Keep policy and delegation separate',
            titleFil: 'Hiwalay ang Delegation at Policy Revision Save',
            text: `A policy save creates a revision for the selected cycle. The separate guidance-delegation setting is a different cycle-level control; its current value is not a grant of access or authority. The page's requirements-capability projection is ${context.requirementsCapability === true ? 'marked available' : context.requirementsCapability === false ? 'not marked available' : 'not reported'}; that projection is informational, not a grant, and server authorization remains decisive. This guide does not save or change policy.`,
            textFil: 'Gumagawa ng bagong policy revision ang Save button para sa napiling cycle, habang hiwalay naman ang Guidance All-in-One delegation setting. Guide lang ito at hindi magse-save mag-isa.',
            emotion: 'talking-presenting',
            target: available && safeToOpen ? { dataTour: 'setup-intake-fields-delegation' } : null,
            when: (ctx) => !ctx.policyDirty,
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];
    return { id: 'page:Setup/IntakeFields', revision: 3, title: 'Application Form Fields Guide', domain: 'admissions', persona: 'staff-copilot', start: 'overview', allowAskAi: false, steps };
}
