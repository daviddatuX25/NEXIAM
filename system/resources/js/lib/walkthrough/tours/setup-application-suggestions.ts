import type { TourDefinition, TourStep } from '../types';

export type SuggestionGuideCategory = 'schools' | 'shs' | 'programs' | 'cultural_groups';

export type SetupApplicationSuggestionsContext = {
    readonly enabledCatalogs: boolean;
    readonly selectedCategory: SuggestionGuideCategory;
    readonly listCounts: Readonly<Record<string, number>>;
    readonly editorDirty?: boolean;
    readonly importBusy?: boolean;
    readonly modalOpen?: boolean;
};

const categoryName: Record<SuggestionGuideCategory, string> = {
    schools: 'Schools',
    shs: 'strands and tracks',
    programs: 'previous courses',
    cultural_groups: 'Cultural groups',
};
const guideCategories: readonly SuggestionGuideCategory[] = [
    'schools',
    'shs',
    'programs',
    'cultural_groups',
];

export function resolveSetupApplicationSuggestionsGuide(context: SetupApplicationSuggestionsContext): TourDefinition<SetupApplicationSuggestionsContext> {
    const total = guideCategories.reduce((sum, key) => sum + (context.listCounts[key] ?? 0), 0);
    const selectedIsLegacy = context.enabledCatalogs && context.selectedCategory !== 'cultural_groups';
    const blocked = Boolean(context.editorDirty || context.importBusy || context.modalOpen);
    const blockedText = context.modalOpen
        ? 'A dialog is active. Finish or close that task before opening walkthrough guidance.'
        : context.importBusy
          ? 'A CSV file is being read into the draft. Finish that task before opening walkthrough guidance.'
          : 'The list draft has unsaved edits. Finish or discard that work before opening walkthrough guidance.';
    const steps: TourStep<SetupApplicationSuggestionsContext>[] = [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Optional application suggestions',
            titleFil: 'Kamusta! Optional Application Suggestions',
            text: blocked
                ? blockedText
                : `These lists provide optional choices during academic-history entry; they are not admissions decisions or required data. ${total} entries are represented across the lists.`,
            textFil: blocked
                ? 'Kamusta! Kuya Xiam here. May active na dialog, CSV import, o unsaved edit sa draft—tapusin muna bago ituloy ang guide.'
                : `Kamusta! Kuya Xiam here. Optional choices ang mga listahang ito para sa applicant history (hindi ito admission decision). May ${total} total entries sa lists.`,
            emotion: blocked ? 'thinking' : 'hi',
            target: blocked ? null : { dataTour: 'setup-application-suggestions-overview' },
            when: (ctx) => !ctx.editorDirty && !ctx.importBusy && !ctx.modalOpen,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'lists' } },
        },
        {
            id: 'lists',
            phase: 'workflow',
            title: 'Understand the selected list',
            titleFil: 'Piliin at intindihin ang category list',
            text: selectedIsLegacy
                ? `The selected ${categoryName[context.selectedCategory]} list is retained as historical data; the current applicant choices use the maintained education catalog. Catalog configuration being enabled does not grant this account access to manage it.`
                : context.selectedCategory === 'cultural_groups'
                  ? 'Cultural groups remain maintained in this list editor. The other three lists may be historical when the maintained education catalogs are enabled.'
                  : `The ${categoryName[context.selectedCategory]} list is editable here when catalogs are not enabled. Server authorization and visible controls determine what this account can change.`,
            textFil: selectedIsLegacy
                ? `Historical reference na lang ang ${categoryName[context.selectedCategory]} dahil gamit na ang Education Catalogs; hindi rin ito nagbibigay ng catalog edit access.`
                : context.selectedCategory === 'cultural_groups'
                  ? 'Dito pa rin mina-maintain ang Cultural groups list kahit naka-enable ang maintained education catalogs.'
                  : `Editable dito ang ${categoryName[context.selectedCategory]} list hangga’t hindi pa naka-enable ang centralized education catalogs.`,
            emotion: 'thinking',
            target: blocked ? null : { dataTour: 'setup-application-suggestions-list-select' },
            when: (ctx) => !ctx.editorDirty && !ctx.importBusy && !ctx.modalOpen,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'draft-boundary' } },
        },
        {
            id: 'draft-boundary',
            phase: 'guidance',
            title: 'Drafts do not publish themselves',
            titleFil: 'Hiwalay ang draft editor sa Save/Publish',
            text: 'CSV rows are appended to the current draft; a staged draft is not yet saved. Saving is a separate action that updates the list for applicants. Review validation, conflict, and permission feedback through the page. This guide does not choose a file, alter a draft, save, or publish anything.',
            textFil: 'Naka-append muna sa draft ang CSV imports at hindi agad naka-save. Hiwalay ang Save action dito sa action bar—guide lang ito at hindi mag-i-import o magse-save.',
            emotion: 'talking-presenting',
            target: blocked ? null : { dataTour: 'setup-application-suggestions-actions' },
            when: (ctx) => !ctx.editorDirty && !ctx.importBusy && !ctx.modalOpen,
            advance: { kind: 'next', destination: { kind: 'complete' } },
        },
    ];
    return { id: 'page:Setup/ApplicationSuggestions', revision: 3, title: 'Application Suggestions Guide', domain: 'admissions', persona: 'staff-copilot', start: 'overview', allowAskAi: false, steps };
}
