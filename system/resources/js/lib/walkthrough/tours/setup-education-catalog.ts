import type { TourDefinition, TourStep } from '../types';

export type EducationCatalogCategory = 'schools' | 'strands' | 'previous_courses';

export type EducationCatalogIndexContext = {
    readonly category: EducationCatalogCategory;
    readonly entryCount: number;
    readonly enabled: boolean;
    readonly previewing: boolean;
    readonly importBusy: boolean;
    readonly modalOpen: boolean;
};

export type EducationCatalogFormContext = {
    readonly category: EducationCatalogCategory;
    readonly editing: boolean;
    readonly changed: boolean;
    readonly enabled: boolean;
};

const categoryLabel = (category: EducationCatalogCategory): string => {
    switch (category) {
        case 'schools':
            return 'Schools';
        case 'strands':
            return 'SHS strands and tracks';
        case 'previous_courses':
            return 'Previous college courses';
    }
};

const categoryInstructions = (category: EducationCatalogCategory): string => {
    switch (category) {
        case 'schools':
            return 'Review school names and aliases; an address is optional. Search and status filters narrow the list.';
        case 'strands':
            return 'Review SHS strand and track names, acronyms, and classification. Search and status filters narrow the list.';
        case 'previous_courses':
            return 'Review official previous-college course titles and their qualification and discipline metadata. Search and discipline filters narrow the list.';
    }
};

export function resolveEducationCatalogIndexGuide(context: EducationCatalogIndexContext): TourDefinition {
    const label = categoryLabel(context.category);
    const blocked = context.previewing || context.importBusy || context.modalOpen;
    const blockedText = context.modalOpen
        ? 'A catalog confirmation dialog is open. Finish or close that dialog before opening guidance.'
        : context.importBusy
          ? 'An import task is active. Finish or close that task before opening guidance.'
          : 'An import preview is active. Preview rows are not committed data. Finish or close the import task before opening guidance.';
    const safeToSpot = context.enabled && !blocked;
    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: `Review ${label}`,
            titleFil: `Kamusta! Catalog ng ${label}`,
            text: !context.enabled
                ? `The ${label} catalog is disabled or unavailable to this account. Server authorization remains authoritative.`
                : blocked
                  ? blockedText
                  : context.entryCount === 0
                    ? `The ${label} catalog is empty. ${categoryInstructions(context.category)}`
                    : `${context.entryCount} ${label} entries are available. ${categoryInstructions(context.category)}`,
            textFil: !context.enabled
                ? `Kamusta! Kuya Xiam here. Hindi available ang ${label} catalog sa account na ito; server permissions ang masusunod.`
                : blocked
                  ? 'Kamusta! Kuya Xiam here. May bukas pang dialog, import task, o preview—isara o tapusin muna bago magpatuloy.'
                  : `Kamusta! Kuya Xiam here. ${context.entryCount === 0 ? `Wala pang entries sa ${label} catalog.` : `May ${context.entryCount} entries sa ${label} catalog.`}`,
            emotion: safeToSpot ? 'hi' : 'thinking',
            ...(safeToSpot
                ? { target: { dataTour: 'setup-education-catalog-overview', scopeKey: 'page:Setup/EducationCatalog/Index' } }
                : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'filter-and-create' } },
        },
        {
            id: 'filter-and-create',
            phase: 'workflow',
            title: 'Filter entries or start a new record',
            titleFil: 'I-filter ang catalog o gumawa ng entry',
            text: 'Use the search and filter controls to narrow visible records, or open Create entry when authorized to stage a new catalog item.',
            textFil: 'Gamitin ang search at filters dito para mahanap ang entries, o gamitin ang Create entry kung gagawa ng bagong catalog item.',
            emotion: 'talking-presenting',
            ...(safeToSpot
                ? { target: { dataTour: 'setup-education-catalog-filters', scopeKey: 'page:Setup/EducationCatalog/Index' } }
                : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'import-boundary' } },
        },
        {
            id: 'import-boundary',
            phase: 'guidance',
            title: 'Preview is not committed data',
            titleFil: 'Hiwalay ang preview sa committed catalog data',
            text: 'A file preview parses and classifies proposed changes for review; its rows are not committed data. Importing is a separate protected action. This guide never selects a file, approves a preview, or imports or commits entries.',
            textFil: 'Review step lang ang file preview at hindi agad naka-commit sa catalog. Guide lang ito—hindi ito pumipili ng file o nag-i-import ng entries.',
            emotion: 'thinking',
            ...(safeToSpot
                ? { target: { dataTour: 'setup-education-catalog-actions', scopeKey: 'page:Setup/EducationCatalog/Index' } }
                : {}),
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];

    return {
        id: `page:Setup/EducationCatalog/${context.category}/Index`,
        revision: 2,
        title: `${label} Catalog Guide`,
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps,
    };
}

export function resolveEducationCatalogFormGuide(context: EducationCatalogFormContext): TourDefinition {
    const label = categoryLabel(context.category);
    const safeToSpot = context.enabled && !context.changed;
    const steps: TourStep[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: `${context.editing ? 'Edit' : 'Create'} ${label}`,
            titleFil: `Kamusta! ${context.editing ? 'Edit' : 'Create'} ${label}`,
            text: !context.enabled
                ? `This ${label} form is disabled or unavailable to this account. Server authorization remains authoritative.`
                : context.changed
                  ? 'This catalog editor has unsaved or unresolved changes. Finish or discard that work before opening guidance; this guide does not save catalog entries.'
                  : `${context.editing ? 'This edit' : 'This new-entry'} form is untouched. Review the category-specific fields and server validation before saving. This guide does not save or activate catalog entries.`,
            textFil: !context.enabled
                ? `Kamusta! Kuya Xiam here. Hindi available ang ${label} form sa account na ito.`
                : context.changed
                  ? 'Kamusta! Kuya Xiam here. May unsaved changes pa sa editor—tapusin o i-discard muna bago ituloy.'
                  : `Kamusta! Kuya Xiam here. Dito ${context.editing ? 'ine-edit' : 'ginagawa'} ang ${label} entry.`,
            emotion: safeToSpot ? 'hi' : 'thinking',
            ...(safeToSpot
                ? { target: { dataTour: 'setup-education-catalog-form-header', scopeKey: 'page:Setup/EducationCatalog/Form' } }
                : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'form-fields' } },
        },
        {
            id: 'form-fields',
            phase: 'workflow',
            title: 'Complete required metadata fields',
            titleFil: 'Kumpletuhin ang entry details',
            text: 'Provide the official title or name, aliases, and category-specific fields shown inside the form. New entries remain inactive until explicitly activated.',
            textFil: 'Ilagay ang tamang official name, aliases, at ibang required fields sa form. Hindi agad active ang bagong gawang entry.',
            emotion: 'talking-presenting',
            ...(safeToSpot
                ? { target: { dataTour: 'setup-education-catalog-form-fields', scopeKey: 'page:Setup/EducationCatalog/Form' } }
                : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'save-actions' } },
        },
        {
            id: 'save-actions',
            phase: 'guidance',
            title: 'Save or cancel cleanly',
            titleFil: 'I-save o i-cancel nang maayos',
            text: 'Use Save entry once validation looks clear, or Cancel to return to the catalog without saving. This guide never modifies or submits catalog entries.',
            textFil: 'I-click ang Save entry kapag sigurado ka na sa details, o Cancel para bumalik sa catalog. Guide lang ito at hindi magse-save mag-isa.',
            emotion: 'thinking',
            ...(safeToSpot
                ? { target: { dataTour: 'setup-education-catalog-form-actions', scopeKey: 'page:Setup/EducationCatalog/Form' } }
                : {}),
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];

    return {
        id: `page:Setup/EducationCatalog/${context.category}/${context.editing ? 'Edit' : 'Create'}`,
        revision: 2,
        title: `${context.editing ? 'Edit' : 'Create'} ${label} Guide`,
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'overview',
        allowAskAi: false,
        steps,
    };
}
