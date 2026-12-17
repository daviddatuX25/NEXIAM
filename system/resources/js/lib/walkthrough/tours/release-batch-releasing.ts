import type {
    ReleaseIndexContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = ReleaseIndexContext;

const done: TourDestination = { kind: 'complete' };

export function buildReleaseBatchReleasingTour(c?: Readonly<Ctx>): TourDefinition<Ctx> {
    if (c?.pageState && c.pageState !== 'ready') {
        const text =
            c.pageState === 'denied'
                ? 'Result printing and release preparation are not available under your current access.'
                : 'No result printing sessions are currently available in this view. Preparation, release, and physical printing remain separate states.';
        return {
            id: 'release-batch-releasing',
            revision: 3,
            title: 'Results Release & Certificate Printing Guide',
            domain: 'admissions',
            persona: 'staff-copilot',
            start: 'welcome',
            steps: [
                {
                    id: 'welcome',
                    phase: 'overview',
                    title: 'Result Printing Workspace',
                    titleFil: 'Hindi available ang Result Printing',
                    text,
                    textFil: c.pageState === 'denied'
                        ? 'Hindi available ang result printing at release preparation sa current access mo.'
                        : 'Walang active result printing sessions sa view na ito sa ngayon; hiwalay pa rin ang preparation, release, at printing states.',
                    emotion: 'thinking',
                    speechMode: 'typewriter',
                    advance: { kind: 'next', destination: done },
                },
            ],
        };
    }

    const templateText = c
        ? c.hasActiveTemplate
            ? `Active Print Template is set to "${c.activeTemplateName ?? 'Active template'}". All prepared result slips use the active template layout.`
            : `No active print template is configured yet. ${c.canManageTemplates ? 'Use Result templates to activate one before printing.' : 'Contact an authorized administrator to activate a Result Sheet template.'}`
        : 'Confirm an active Result Sheet template is configured before preparing or printing applicant certificates.';

    const batchSummaryText = c
        ? `Showing ${c.sessionsCount} ${c.sessionsCount === 1 ? 'session' : 'sessions'} (${c.totalExaminees} examinees, ${c.totalReleased} released). Any examinee with complete valid scores can have their result document prepared without waiting for the entire batch to close.`
        : 'Any examinee with complete valid scores can have their result document prepared without waiting for the entire batch to close. Successful preparation freezes the applicant’s official score snapshot for security.';

    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Welcome to Result Document Preparation',
            titleFil: 'Kamusta! Result Document Preparation',
            text: 'Welcome to the Result Printing Workspace! As part of Step 6: Release Day, official physical score certificates and admission slips are prepared here for face-to-face counseling sessions.',
            textFil: 'Kamusta! Kuya Xiam here. Dito sa Step 6 Result Printing Workspace inihahanda ang official score slips para sa face-to-face Release Day.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'release-filter-toolbar', scopeKey: 'release-batch-releasing' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'template-status' } },
        },
        {
            id: 'template-status',
            phase: 'concept',
            title: 'Active Print Template',
            titleFil: 'I-check ang Active Print Template',
            text: templateText,
            textFil: 'Dapat naka-set muna ang active Result Sheet template bago mag-prepare at mag-print ng applicant slips.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'release-active-template', scopeKey: 'release-batch-releasing' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'release-concept' } },
        },
        {
            id: 'release-concept',
            phase: 'concept',
            title: 'Individual Document Preparation',
            titleFil: 'Per-session summary at individual preparation',
            text: batchSummaryText,
            textFil: 'Kahit may complete valid scores na ang iilang examinees, pwede nang i-prepare ang slips nila nang hindi hinihintay magsara ang buong batch.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'release-batch-sessions', scopeKey: 'release-batch-releasing' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'printing-workflow' } },
        },
        {
            id: 'printing-workflow',
            phase: 'workflow',
            title: 'Prepare, Preview & Print Workflow',
            titleFil: 'Mag-prepare, preview, at print per session',
            text: 'Open a session roster to prepare missing documents, preview the formatted result slip, and generate official print PDFs. Generating a PDF does not confirm physical printing—only confirm "Mark Printed" after physical copies are printed.',
            textFil: 'Buksan ang session sa listahan para mag-prepare ng kulang na slips, mag-preview, at mag-confirm ng Mark Printed pag tapos na i-print.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'release-sessions-list', scopeKey: 'release-batch-releasing' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
        },
        {
            id: 'guidance',
            phase: 'guidance',
            title: 'Secure Handover & Step 6 Encounter',
            titleFil: 'Secure handover sa Release Day',
            text: 'Printed documents are kept secure until the face-to-face Release Day session, where counselors hand them directly to examinees during their advising consultation!',
            textFil: 'Itabi nang maayos ang printed copies hanggang Release Day counseling session kung saan ibibigay ito nang personal sa examinee.',
            emotion: 'celebrating',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'release-batch-releasing',
        revision: 3,
        title: 'Results Release & Certificate Printing Guide',
        domain: 'admissions',
        persona: 'staff-copilot',
        start: 'welcome',
        steps,
    };
}

export const releaseBatchReleasingTour = buildReleaseBatchReleasingTour;
