import type { TourDefinition, TourStep } from '../types';

export type ApplicantAccessHistoryGuideContext = {
    readonly hasHistory: boolean;
    readonly hasVisibleResults: boolean;
    readonly filters: {
        readonly category: string;
        readonly actor_office: string;
        readonly search: string;
        readonly sort: string;
    };
};

const complete = { kind: 'complete' } as const;

export function resolveApplicantAccessHistoryGuide(
    context: ApplicantAccessHistoryGuideContext,
): TourDefinition {
    const activeFilters = [
        context.filters.search ? 'a search term' : '',
        context.filters.category !== 'all' ? `the ${context.filters.category.replaceAll('_', ' ')} category` : '',
        context.filters.actor_office !== 'all' ? `the ${context.filters.actor_office.replaceAll('_', ' ')} office filter` : '',
        context.filters.sort === 'oldest' ? 'oldest-first sorting' : '',
    ].filter(Boolean);
    const filterText = activeFilters.length
        ? ` Your current view uses ${activeFilters.join(', ')}.`
        : ' The default view includes all categories and offices, newest first.';
    const emptyState = !context.hasHistory && !context.filters.search && context.filters.category === 'all' && context.filters.actor_office === 'all'
        ? 'No activity has been recorded yet. When activity by you or an administrative office is recorded, it will appear here.'
        : !context.hasVisibleResults
          ? `There is no activity matching the current view.${filterText} Clear filters or adjust the search to broaden the results.`
          : `Your current view shows recorded activity.${filterText} Results can be sorted newest or oldest first, and pagination may contain more entries.`;

    const activeFiltersFil = [
        context.filters.search ? 'isang search term' : '',
        context.filters.category !== 'all' ? `ang ${context.filters.category.replaceAll('_', ' ')} category` : '',
        context.filters.actor_office !== 'all' ? `ang ${context.filters.actor_office.replaceAll('_', ' ')} office filter` : '',
        context.filters.sort === 'oldest' ? 'oldest-first sorting' : '',
    ].filter(Boolean);
    const filterTextFil = activeFiltersFil.length
        ? ` Gumagamit ang current view mo ng ${activeFiltersFil.join(', ')}.`
        : ' Kasama sa default view ang lahat ng categories at offices, newest first.';
    const emptyStateFil = !context.hasHistory && !context.filters.search && context.filters.category === 'all' && context.filters.actor_office === 'all'
        ? 'Wala pang naka-record na activity sa ngayon. Kapag may activity mula sa iyo o sa isang office, lalabas ito rito.'
        : !context.hasVisibleResults
          ? `Walang activity na tugma sa current view.${filterTextFil} I-clear ang filters o baguhin ang search para makita ang ibang entries.`
          : `Ipinapakita ng current view ang naka-record na activity.${filterTextFil} Pwedeng i-sort ang results mula newest o oldest first, at pwede ring may dagdag pang entries sa next pages.`;

    const steps: TourStep[] = [
        {
            id: 'current-view',
            phase: 'overview',
            title: 'Your access history',
            titleFil: 'Ang Access History mo',
            text: 'This page summarizes privacy and access activity related to your application. It shows the recorded category, office or actor, direction, and time in Manila time.',
            textFil: 'Kamusta! Kuya Xiam here. Dito makikita ang summary ng privacy at access activity sa application mo—kasama ang category, office o actor, direction, at oras sa Manila time.',
            emotion: 'hi',
            target: { dataTour: 'access-history-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'categories' } },
        },
        {
            id: 'categories',
            phase: 'workflow',
            title: 'Filter activity',
            titleFil: 'I-filter ang Activity',
            text: 'Search descriptions, offices, or yourself; choose an actor office, sort order, or category. Filter chips let you remove one condition, while Clear all filters restores the full newest-first view.',
            textFil: 'Mag-search ng description, office, o sarili mong actions; pwede ring pumili ng actor office, sort order, o category. Gamitin ang filter chips para alisin ang isang condition, o i-click ang Clear all filters para bumalik sa full newest-first view.',
            emotion: 'searching-paper',
            target: { dataTour: 'access-history-filters' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'results' } },
        },
        {
            id: 'results',
            phase: context.hasVisibleResults ? 'guidance' : 'recovery',
            title: context.hasVisibleResults ? 'Reading the results' : 'Understanding this view',
            titleFil: context.hasVisibleResults ? 'Pagbabasa ng Results' : 'Tungkol sa View na ito',
            text: emptyState,
            textFil: emptyStateFil,
            ...(!context.hasVisibleResults ? { target: { dataTour: 'access-history-empty' } } : {}),
            advance: { kind: 'next', destination: complete },
        },
    ];

    return {
        id: 'page:Applicant/AccessHistory',
        revision: 2,
        title: 'Privacy & Access History Guide',
        domain: 'applicant',
        persona: 'applicant-mentor',
        start: 'current-view',
        allowAskAi: false,
        steps,
    };
}
