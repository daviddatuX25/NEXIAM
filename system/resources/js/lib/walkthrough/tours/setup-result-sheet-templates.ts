import type { TourDefinition, TourStep } from '../types';

export type ResultSheetTemplateCatalogContext = {
    readonly state: 'empty' | 'populated';
    readonly enabled: boolean;
    readonly deleteDialogOpen: boolean;
};

export type ResultSheetTemplateFormContext = {
    readonly editing: boolean;
    readonly hasDraft: boolean;
    readonly changed: boolean;
    readonly enabled: boolean;
};

export function resolveResultSheetTemplateCatalogGuide(
    context: ResultSheetTemplateCatalogContext,
): TourDefinition {
    const canTargetOverview = context.enabled && !context.deleteDialogOpen;
    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Review result sheet templates',
            titleFil: 'Kamusta! Result Sheet Templates Catalog',
            text: !context.enabled
                ? 'Result sheet templates are unavailable for the current account. The server decides access; this guide cannot grant it.'
                : context.deleteDialogOpen
                  ? 'A template confirmation dialog is open. Finish or cancel that task before using guidance; this guide will not confirm or dismiss it.'
                  : context.state === 'empty'
                    ? 'No templates are configured yet. This catalog is for reviewing template setup; creating one does not release result data or deliver documents.'
                    : 'Configured templates are listed here for setup review. Their active status selects a template for the separate result-document workflow; this catalog does not release results or deliver documents.',
            textFil: !context.enabled
                ? 'Kamusta! Kuya Xiam here. Hindi available sa account mo ang result sheet templates; server ang may hawak ng access.'
                : context.deleteDialogOpen
                  ? 'Kamusta! Kuya Xiam here. May bukas na confirmation dialog—tapusin o i-cancel muna bago ituloy.'
                  : 'Kamusta! Kuya Xiam here. Para sa result sheet layout setup lang ang catalog na ito—hindi ito nagre-release ng grades o documents.',
            emotion: canTargetOverview ? 'hi' : 'thinking',
            ...(canTargetOverview
                ? { target: { dataTour: 'setup-result-sheet-templates-overview' } }
                : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'catalog-list' } },
        },
        {
            id: 'catalog-list',
            phase: 'workflow',
            title: 'Inspect template inventory or create one',
            titleFil: 'I-check ang templates list o gumawa ng bago',
            text: 'Review the active or draft status of configured templates in the catalog list, or open New template when authorized.',
            textFil: 'I-review dito ang active o draft status ng configured templates, o gamitin ang New template kapag authorized.',
            emotion: 'talking-presenting',
            ...(canTargetOverview
                ? { target: { dataTour: 'setup-result-sheet-templates-catalog' } }
                : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'workflow-boundary' } },
        },
        {
            id: 'workflow-boundary',
            phase: 'guidance',
            title: 'Configuration is not delivery',
            titleFil: 'Hiwalay ang setup sa release ng resulta',
            text: 'Template settings and a sample preview describe document layout only. They do not publish or release applicant results, print or issue a result sheet, or deliver a document. Those are separate authorized workflows.',
            textFil: 'Layout configuration at sample preview lang ito. Hindi ito nagpa-publish o nagpi-print ng live applicant results.',
            emotion: 'thinking',
            ...(canTargetOverview
                ? { target: { dataTour: 'setup-result-sheet-templates-actions' } }
                : {}),
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];

    return {
        id: 'page:Setup/ResultSheetTemplates/Index',
        revision: 2,
        title: 'Result Sheet Templates Guide',
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps,
    };
}

export function resolveResultSheetTemplateFormGuide(
    context: ResultSheetTemplateFormContext,
): TourDefinition {
    const canTargetForm = context.enabled && !context.changed;
    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: context.editing ? 'Review template editing' : 'Review template creation',
            titleFil: context.editing ? 'Kamusta! Result Sheet Template Editor' : 'Kamusta! Bagong Result Sheet Template',
            text: !context.enabled
                ? 'This template editor is disabled or unavailable for the current account. Server authorization remains authoritative.'
                : context.changed
                  ? 'This template form has changes. Finish or discard that work before opening guidance; this guide does not save or activate templates.'
                  : context.hasDraft
                    ? `This ${context.editing ? 'editing' : 'creation'} draft is untouched. Review its setup and validation before continuing; this guide does not save, activate, or publish a template.`
                    : `This ${context.editing ? 'existing-template edit' : 'new-template'} form is untouched. Review setup and validation before continuing; this guide does not save, activate, or publish a template.`,
            textFil: !context.enabled
                ? 'Kamusta! Kuya Xiam here. Disabled ang template editor para sa account na ito.'
                : context.changed
                  ? 'Kamusta! Kuya Xiam here. May unsaved changes pa sa template—tapusin o i-discard muna bago ituloy.'
                  : 'Kamusta! Kuya Xiam here. Clean pa ang template form—pwede mong i-review ang layout settings nang walang mase-save.',
            emotion: canTargetForm ? 'hi' : 'thinking',
            ...(canTargetForm ? { target: { dataTour: 'setup-result-sheet-form-notice' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'studio-workspace' } },
        },
        {
            id: 'studio-workspace',
            phase: 'workflow',
            title: 'Configure layout inside the studio container',
            titleFil: 'Gamitin ang template studio workspace',
            text: 'Use the template editor workspace to structure sections and styling rules within policy limits; guidance never modifies draft state.',
            textFil: 'Ayusin ang sections at styling sa studio workspace na ito; guide lang ito at hindi nagbabago ng draft.',
            emotion: 'talking-presenting',
            ...(canTargetForm ? { target: { dataTour: 'setup-result-sheet-form-workspace' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'preview-boundary' } },
        },
        {
            id: 'preview-boundary',
            phase: 'guidance',
            title: 'Preview is not result release',
            titleFil: 'Sample preview lang, hindi release',
            text: 'A sample preview checks template presentation only. It does not show live applicant results, release results, print or physically issue a result sheet, or deliver a document. This guide will not open a preview or perform any of those actions.',
            textFil: 'Layout check lang ang sample preview; hindi ito nagpapakita ng live results o nagpi-print ng document.',
            emotion: 'thinking',
            ...(canTargetForm ? { target: { dataTour: 'setup-result-sheet-form-bar' } } : {}),
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];

    return {
        id: 'page:Setup/ResultSheetTemplates/Form',
        revision: 2,
        title: 'Result Sheet Template Editor Guide',
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps,
    };
}
