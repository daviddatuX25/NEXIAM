import type {
    SetupReadinessContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = SetupReadinessContext;

const done: TourDestination = { kind: 'complete' };

export function buildSetupReadinessTour(
    c?: Pick<Ctx, 'totalCount' | 'passedCount' | 'isFullyReady'> & Partial<Pick<Ctx, 'firstFailingCategoryTitle'>>,
): TourDefinition<Ctx> {
    const overviewText = c
        ? c.totalCount === 0
            ? 'No readiness checks are currently available in this hub. The visible desks and links depend on the access granted to your account.'
            : c.isFullyReady
              ? `${c.passedCount} of ${c.totalCount} current readiness checks pass. This summary reflects the checks shown for this workspace; it does not open admissions or authorize any configuration action.`
              : `${c.passedCount} of ${c.totalCount} current readiness checks pass. Use View diagnostics to inspect the checks shown for this workspace; only open a configuration page when it is available to your account.`
        : 'This hub summarizes the readiness checks currently available in your workspace. Use View diagnostics to inspect them; this guide does not open diagnostics or authorize configuration actions.';

    const overviewTextFil = c
        ? c.totalCount === 0
            ? 'Wala pang readiness checks na available sa hub ngayon. Naka-depende sa access ng account mo kung aling desks at links ang visible.'
            : c.isFullyReady
              ? `${c.passedCount} sa ${c.totalCount} readiness checks ang pumasa na. Summary lang ito ng current workspace—hindi pa nito binubuksan ang admissions o nag-a-authorize ng config changes.`
              : `${c.passedCount} sa ${c.totalCount} readiness checks ang pasado. I-click ang View diagnostics para makita ang details, at buksan lang ang setup pages na may access ka.`
        : 'Naka-summarize dito ang readiness checks ng workspace mo. Buksan ang View diagnostics kung gusto mong silipin ang detalye; hindi nag-e-edit ng settings ang guide na ito.';

    const checksText = c
        ? c.totalCount === 0
            ? 'There are no readiness checks to review in the current hub state. Available desks and actions are determined by your account’s access.'
            : c.isFullyReady
              ? `All ${c.totalCount} checks currently included in this hub pass. The summary is not a guarantee that every operational task is authorized or ready to launch.`
              : `${c.firstFailingCategoryTitle ? `The first category with an unmet check is ${c.firstFailingCategoryTitle}. ` : ''}${c.passedCount} of ${c.totalCount} checks pass. View diagnostics to review the current checks; follow only links available to your account.`
        : 'View diagnostics to inspect the checks currently available in this hub. A check or link does not grant permission to perform its related action.';

    const checksTextFil = c
        ? c.totalCount === 0
            ? 'Walang readiness checks na kailangang i-review sa current state ng hub. Access ng account mo ang magdidikta ng available desks at actions.'
            : c.isFullyReady
              ? `Lahat ng ${c.totalCount} checks sa hub ay pasado na. Pero tandaan, hindi ito guarantee na authorized na i-launch lahat ng operational tasks.`
              : `${c.firstFailingCategoryTitle ? `Unang category na may kulang ay ${c.firstFailingCategoryTitle}. ` : ''}${c.passedCount} sa ${c.totalCount} checks ang pasado. Silipin ang View diagnostics at sundan lang ang links na open sa account mo.`
        : 'Gamitin ang View diagnostics para i-inspect ang checks sa hub. Ang pagkakaroon ng link ay hindi automatic permission para baguhin ang settings.';

    const hasContext = Boolean(c);

    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Institutional Setup & Readiness Hub',
            titleFil: 'Institutional Setup & Readiness Hub',
            text: 'This hub summarizes readiness checks and setup areas available in your workspace. Filter by administrative desk or search directly for a module.',
            textFil: 'Dito mo makikita ang readiness checks at setup modules ng workspace. Pwede kang mag-filter by administrative desk o mag-search agad ng specific module.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: hasContext ? { dataTour: 'setup-readiness-toolbar', scopeKey: 'setup-readiness-hub' } : undefined,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'readiness-summary' } },
        },
        {
            id: 'readiness-summary',
            phase: 'concept',
            title: 'Current readiness summary',
            titleFil: 'Current readiness summary',
            text: overviewText,
            textFil: overviewTextFil,
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'setup-readiness-overview' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'diagnostics' } },
        },
        {
            id: 'diagnostics',
            phase: 'workflow',
            title: 'Reviewing diagnostics',
            titleFil: 'Pag-review ng diagnostics',
            text: checksText,
            textFil: checksTextFil,
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
        },
        {
            id: 'guidance',
            phase: 'guidance',
            title: 'Open setup modules by stage',
            titleFil: 'Buksan ang setup modules per stage',
            text: 'Configuration cards are organized by institutional stage below. Open diagnostics when needed, and only launch modules your account is authorized to configure.',
            textFil: 'Naka-group sa ibaba ang configuration cards per stage. Buksan ang diagnostics kung kailangan, at pasukin lang ang modules na authorized sa account mo.',
            emotion: 'celebrating',
            speechMode: 'typewriter',
            target: hasContext ? { dataTour: 'setup-readiness-stages', scopeKey: 'setup-readiness-hub' } : undefined,
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'setup-readiness-hub',
        revision: 4,
        title: 'System Setup Guide',
        domain: 'setup',
        persona: 'staff-copilot',
        start: 'welcome',
        steps,
    };
}

export const setupReadinessHubTour = buildSetupReadinessTour;
