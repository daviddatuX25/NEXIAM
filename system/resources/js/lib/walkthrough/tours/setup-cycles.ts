import type { TourDefinition, TourStep } from '../types';

export type SetupCyclesGuideContext = {
    readonly cycleCount: number;
    readonly activeCycleCount: number;
    readonly optInSchedulingCount?: number;
};

export function resolveSetupCyclesGuide(context: SetupCyclesGuideContext): TourDefinition {
    const empty = context.cycleCount === 0;
    const active = context.activeCycleCount > 0;
    const optInCount = context.optInSchedulingCount ?? 0;
    const schedulingSummary = optInCount > 0
        ? ` ${optInCount} ${optInCount === 1 ? 'cycle currently allows' : 'cycles currently allow'} exam scheduling before Registrar acceptance.`
        : '';
    const schedulingSummaryFil = optInCount > 0
        ? ` ${optInCount} ${optInCount === 1 ? 'cycle' : 'cycles'} ngayon ay pumapayag sa exam scheduling bago ang Registrar acceptance.`
        : '';
    const overview = empty
        ? 'No academic years are listed in this workspace yet. If you are responsible for institutional setup, use Add academic year to create one; otherwise coordinate with your setup owner. Applications stay closed while no academic year is active.'
        : active
          ? `${context.cycleCount} academic ${context.cycleCount === 1 ? 'year is' : 'years are'} listed; ${context.activeCycleCount === 1 ? 'one is active' : 'active year count: ' + context.activeCycleCount}. Review the displayed application windows and status before choosing an action.${schedulingSummary}`
          : `${context.cycleCount} academic ${context.cycleCount === 1 ? 'year is' : 'years are'} listed, but none is active. Applications stay closed until an academic year is activated.${schedulingSummary}`;
    const overviewFil = empty
        ? 'Wala pang academic years sa workspace na ito. Gamitin ang Add academic year kung ikaw ang setup owner; sarado ang applications hangga’t walang active academic year.'
        : active
          ? `${context.cycleCount} academic ${context.cycleCount === 1 ? 'year' : 'years'} ang naka-list; ${context.activeCycleCount === 1 ? 'isa ang active' : `${context.activeCycleCount} ang active`}. I-check muna ang application window at status bago gumawa ng action.${schedulingSummaryFil}`
          : `${context.cycleCount} academic ${context.cycleCount === 1 ? 'year' : 'years'} ang naka-list, pero wala pang active. Mananatiling sarado ang applications hanggang may ma-activate.${schedulingSummaryFil}`;

    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Academic years and cycle status',
            titleFil: 'Academic Years at cycle status',
            text: `${overview} This page shows active and inactive academic years; it has no archive view or archive action.`,
            textFil: `${overviewFil} Active at inactive academic years lang ang nasa page na ito; walang archive view o archive action.`,
            emotion: 'hi',
            target: { dataTour: 'setup-cycles-list', scopeKey: 'page:Setup/Cycles' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'cycle-actions' } },
        },
        {
            id: 'cycle-actions',
            phase: empty ? 'recovery' : 'workflow',
            title: empty ? 'Create the first academic year' : 'Review before changing a cycle',
            titleFil: empty ? 'Gumawa ng unang academic year' : 'Mag-review bago mag-update ng cycle',
            text: empty
                ? 'Use Add academic year when you have the institution-approved dates and application window. If you do not own setup, ask the responsible institutional setup owner to create it.'
                : 'Use Add academic year for a new intake or Edit on a row to update dates. Activating a cycle replaces the institution’s active cycle/window; deactivating it closes its published window, so coordinate first if applicants may be using it. These actions may be unavailable or rejected for your account or current state; follow the page’s permission and validation feedback.',
            textFil: empty
                ? 'Gamitin ang Add academic year kapag ready na ang approved dates at application window. Kung hindi ikaw ang setup owner, makipag-coordinate sa responsible staff.'
                : 'Gamitin ang Add academic year para sa bagong intake o Edit sa row para sa dates. Kapag nag-activate ng cycle, papalitan nito ang active cycle/window ng buong institution; kapag nag-deactivate, isasara nito ang published window. Pwedeng ma-block ang actions ayon sa permissions ng account mo.',
            emotion: 'thinking',
            target: { dataTour: 'setup-cycles-actions', scopeKey: 'page:Setup/Cycles' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'safe-guidance' } },
        },
        {
            id: 'safe-guidance',
            phase: 'guidance',
            title: 'Application window calendar & setup scope',
            titleFil: 'Application window calendar at setup scope',
            text: 'Check the application window calendar below to verify open dates alongside notifications. Create and edit open separate pages, and this guide does not activate or deactivate a cycle.',
            textFil: 'Silipin ang application window calendar sa ibaba para i-verify ang open dates. Nasa hiwalay na pages ang Create at Edit, at hindi nag-a-activate o nagde-deactivate ang guide na ito.',
            emotion: 'talking-presenting',
            target: { dataTour: 'setup-cycles-calendar', scopeKey: 'page:Setup/Cycles' },
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];

    return {
        id: 'page:Setup/Cycles',
        revision: 3,
        title: 'Academic Cycles Setup Guide',
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps,
    };
}

export type SetupCycleFormGuideContext = {
    readonly dirty: boolean;
    readonly allowSchedulingBeforeAcceptance?: boolean;
};

export function resolveSetupCycleFormGuide(
    page: 'create' | 'edit',
    context: SetupCycleFormGuideContext,
): TourDefinition {
    const editing = page === 'edit';
    const scopeKey = `page:Setup/Cycles/${editing ? 'Edit' : 'Create'}`;
    const allowEarlyScheduling = context.allowSchedulingBeforeAcceptance === true;
    const status = context.dirty
        ? 'This form has unsaved changes. Review them carefully before leaving; this guide will not save or submit them.'
        : 'This form is clean. Review the academic year, semester, and application window fields; this guide will not create, update, or submit anything.';
    const statusFil = context.dirty
        ? 'May unsaved changes sa form na ito. I-review muna bago umalis; hindi magse-save o magsu-submit ang guide na ito.'
        : 'Malinis pa ang form. I-check ang academic year, semester, at application window fields; hindi magki-create o mag-a-update ang guide na ito.';

    const schedulingPolicyCopy = allowEarlyScheduling
        ? 'Allow exam scheduling before Registrar acceptance is currently checked ON: submitted pending applicants in this intake can self-reserve, receive post-submit auto-assignment, or be assigned via Guidance Auto Distribute without waiting for Registrar acceptance. Saving alone does not assign existing backlog—run Auto Distribute if needed.'
        : 'Allow exam scheduling before Registrar acceptance is currently OFF (default): applicants must be accepted by the Registrar before entering exam scheduling. Turning this back OFF blocks new pending bookings while preserving active pre-reversal sittings.';
    const schedulingPolicyCopyFil = allowEarlyScheduling
        ? 'Naka-ON ngayon ang Allow exam scheduling before Registrar acceptance: pwedeng mag-self-reserve o ma-assign via Auto Distribute ang pending applicants kahit hinihintay pa ang Registrar acceptance. Hindi nito automatic na ina-assign ang backlog—gamitin ang Auto Distribute kung kailangan.'
        : 'Naka-OFF (default) ang Allow exam scheduling before Registrar acceptance: kailangan munang ma-accept ng Registrar bago makapag-exam schedule ang applicant. Kapag ibinalik sa OFF, blocked ang bagong pending bookings pero safe ang existing sittings.';

    const lifecycleText = editing
        ? 'Editing changes the selected cycle only; activation and deactivation are separate actions on the Academic Years list. Confirm institution-approved dates and follow any validation feedback shown.'
        : 'Creating establishes a cycle, which remains inactive until separately activated from the Academic Years list. Confirm institution-approved dates and follow any validation feedback shown.';
    const lifecycleTextFil = editing
        ? 'Sa selected cycle lang mag-a-apply ang edits; hiwalay ang activate/deactivate sa Academic Years list. Siguraduhing approved ang dates bago mag-Save.'
        : 'Inactive draft muna ang bagong cycle hanggang i-activate sa Academic Years list. I-confirm muna ang approved dates bago i-create.';

    const steps: TourStep[] = [
        {
            id: 'form-fields',
            phase: context.dirty ? 'guidance' : 'overview',
            title: editing ? 'Review academic year & window fields' : 'Prepare academic year & window fields',
            titleFil: editing ? 'I-review ang academic year at window fields' : 'I-set up ang academic year at window fields',
            text: status,
            textFil: statusFil,
            emotion: 'hi',
            target: context.dirty ? undefined : { dataTour: 'setup-cycle-form-fields', scopeKey },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'scheduling-policy' } },
        },
        {
            id: 'scheduling-policy',
            phase: 'concept',
            title: 'Pre-acceptance exam scheduling policy',
            titleFil: 'Exam scheduling policy bago ang acceptance',
            text: schedulingPolicyCopy,
            textFil: schedulingPolicyCopyFil,
            emotion: 'thinking',
            target: context.dirty ? undefined : { dataTour: 'setup-cycle-scheduling-policy', scopeKey },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'cycle-lifecycle' } },
        },
        {
            id: 'cycle-lifecycle',
            phase: 'guidance',
            title: editing ? 'Separate activation & notifications' : 'Draft creation & activation flow',
            titleFil: editing ? 'Hiwalay ang activation at notifications' : 'Draft creation bago activation',
            text: lifecycleText,
            textFil: lifecycleTextFil,
            emotion: 'talking-presenting',
            target: context.dirty ? undefined : { dataTour: 'setup-cycle-lifecycle-card', scopeKey },
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];

    return {
        id: scopeKey,
        revision: 3,
        title: `${editing ? 'Edit' : 'Create'} Academic Year Guide`,
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'form-fields',
        allowAskAi: false,
        steps,
    };
}
