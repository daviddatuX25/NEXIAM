import type { TourDefinition, TourStep } from '../types';

export type SetupRequirementsIndexContext = {
    readonly pageState: string;
    readonly requirementCount: number;
    readonly hasFilters: boolean;
};

export function resolveSetupRequirementsIndexGuide(context: SetupRequirementsIndexContext): TourDefinition {
    const unavailable = context.pageState === 'denied' || context.pageState === 'unavailable';
    const empty = !unavailable && context.pageState === 'empty';
    const noVisibleResults = !unavailable && !empty && context.requirementCount === 0;
    const readyCount = context.requirementCount;
    const steps: TourStep[] = unavailable
        ? [{
            id: 'overview',
            phase: 'guidance',
            title: 'Requirements are unavailable',
            titleFil: 'Hindi available ang requirements',
            text: 'The requirements catalog is not available in this projection. Follow the page’s access or availability message; this guide does not grant Registrar Requirements or institution setup permissions.',
            textFil: 'Hindi available sa current projection ang requirements catalog. Sundin ang access notice sa page; guide lang ito at hindi nagbibigay ng permission.',
            emotion: 'thinking',
            advance: { kind: 'next', destination: { kind: 'complete' } },
        }]
        : [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Application requirement catalog',
                titleFil: 'Kamusta! Application Requirement Catalog',
                text: empty
                    ? 'No document requirements are listed yet. This catalog defines the documents and supporting items used for Registrar review; it is separate from the application form-field policy.'
                    : noVisibleResults
                        ? context.hasFilters
                            ? 'No requirements match the current filters. Clear or adjust the filters to widen the result set; the catalog itself is not empty.'
                            : 'No requirements are shown on this page. Adjust or clear filters if any are active; the catalog itself is not empty.'
                        : `${readyCount} document ${readyCount === 1 ? 'requirement is' : 'requirements are'} shown on this page. Use the catalog to review what applicants must provide and what Registrar staff inspect.`,
                textFil: empty
                    ? 'Kamusta! Kuya Xiam here. Wala pang naka-list na document requirements sa catalog. Dito dine-define ang documents na chine-check ng Registrar.'
                    : noVisibleResults
                        ? 'Kamusta! Kuya Xiam here. Walang nag-match sa active filters ngayon—i-adjust o i-clear ang filters.'
                        : `Kamusta! Kuya Xiam here. May ${readyCount} document requirements na naka-display dito para sa Registrar checklist review.`,
                emotion: 'hi',
                target: { dataTour: 'setup-requirements-index-overview' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'find-and-review' } },
            },
            {
                id: 'find-and-review',
                phase: 'workflow',
                title: 'Find and review requirements',
                titleFil: 'Maghanap at mag-filter ng requirements',
                text: context.hasFilters
                    ? 'Filters are active. Clear or adjust them to widen the result set; sorting and list/card views change how records are presented, not their policy.'
                    : 'Search, filter by track, item kind, mandatory status, or activity, then inspect the listed requirement. Use Edit for its policy details; toggling activity changes whether it is offered for future checklist initialization.',
                textFil: context.hasFilters
                    ? 'May active filters ngayon. Pwede mong i-clear o baguhin dito sa toolbar para makita ulit lahat ng records.'
                    : 'Gamitin ang search at filters dito (Track, Kind, Mandatory, Status) para mabilis mahanap ang requirement na ie-edit.',
                emotion: 'thinking',
                target: { dataTour: 'setup-requirements-index-filters' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'safe-boundary' } },
            },
            {
                id: 'safe-boundary',
                phase: 'guidance',
                title: 'Create rules and keep checklist effects in view',
                titleFil: 'Magdagdag nang maingat at tandaan ang scope',
                text: 'Changes to requirements affect future checklist initialization and do not rewrite already-inspected applicant checklists. Follow the page’s Registrar policy, access, and validation feedback; visible actions do not grant permission.',
                textFil: 'Gamitin ang Add document requirement button kung may bagong checklist rule. Tandaan na sa future checklists lang ito mag-a-apply at hindi babaguhin ang na-inspect nang applicants.',
                emotion: 'talking-presenting',
                target: { dataTour: 'setup-requirements-index-actions' },
                advance: { kind: 'next', destination: { kind: 'complete' } },
            },
        ];
    return { id: 'page:Setup/Requirements/Index', revision: 3, title: 'Application Requirements Guide', domain: 'admissions', persona: 'staff-copilot', start: 'overview', allowAskAi: false, steps };
}
