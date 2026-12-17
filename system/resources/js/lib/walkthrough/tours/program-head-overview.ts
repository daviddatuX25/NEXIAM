import type {
    ProgramHeadOverviewContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = ProgramHeadOverviewContext & {
    readonly programCode?: string | null;
    readonly pendingReviews?: number;
    readonly quotaCapacity?: number;
    readonly quotaRemaining?: number;
    readonly quotaConfigured?: boolean;
    readonly overCapacity?: number;
};

const done: TourDestination = { kind: 'complete' };

export function buildProgramHeadOverviewTour(c?: Readonly<Ctx>): TourDefinition<Ctx> {
    if (c?.pageState && c.pageState !== 'ready') {
        return {
            id: 'program-head-overview',
            revision: 3,
            title: 'Program Head & Quota Governance Guide',
            domain: 'consultation',
            persona: 'staff-copilot',
            allowAskAi: false,
            start: 'unavailable',
            steps: [
                {
                    id: 'unavailable',
                    phase: 'guidance',
                    title: 'Academic workspace unavailable',
                    titleFil: 'Hindi available ang academic workspace',
                    text: 'This academic workspace is not available under your current access or page state. Contact the registrar if your program assignment needs to be updated.',
                    textFil: 'Hindi available ang academic workspace na ito sa current access mo. Kontakin ang Registrar kung kailangan i-update ang program assignment.',
                    emotion: 'thinking',
                    speechMode: 'typewriter',
                    advance: { kind: 'next', destination: done },
                },
            ],
        };
    }

    const isProgramDetail = Boolean(c?.programCode);

    if (!isProgramDetail) {
        const count = typeof c?.programsCount === 'number' && Number.isFinite(c.programsCount)
            ? Math.max(0, Math.trunc(c.programsCount))
            : 0;
        const cycleNote = c?.cycle
            ? `Active academic cycle: ${c.cycle}.`
            : 'No active academic cycle is currently attached to this overview.';

        return {
            id: 'program-head-overview',
            revision: 3,
            title: 'Program Head & Quota Governance Guide',
            domain: 'consultation',
            persona: 'staff-copilot',
            allowAskAi: false,
            start: 'welcome',
            steps: [
                {
                    id: 'welcome',
                    phase: 'overview',
                    title: 'Assigned Academic Programs',
                    titleFil: 'Kamusta! Assigned Academic Programs',
                    text: `Review the ${count} ${count === 1 ? 'program' : 'programs'} assigned to your academic scope. ${cycleNote} Open a program card to review its departmental candidate pipeline, follow-ups, and quota meters.`,
                    textFil: 'Kamusta! Kuya Xiam here. Dito nakalista ang academic programs na naka-assign sa scope mo, kasama ang pipeline at quota overview.',
                    emotion: 'hi',
                    speechMode: 'typewriter',
                    target: count > 0 ? { dataTour: 'program-head-index-heading' } : { dataTour: 'program-head-assigned-programs' },
                    advance: { kind: 'next', destination: { kind: 'step', stepId: 'scope-boundary' } },
                },
                {
                    id: 'scope-boundary',
                    phase: 'concept',
                    title: 'Server-authored academic scope',
                    titleFil: 'Programs sa academic scope mo lang',
                    text: 'Only programs explicitly assigned to your account or department appear here. Public program detail links appear where authorized; raw answer sheets and protected scoring materials remain unavailable through this workspace.',
                    textFil: 'Tanging programs na authorized sa account mo ang lumalabas dito; nakahiwalay ang protected scoring materials at raw answer sheets.',
                    emotion: 'thinking',
                    speechMode: 'typewriter',
                    target: count > 0 ? { dataTour: 'program-head-programs-grid' } : { dataTour: 'program-head-assigned-programs' },
                    advance: { kind: 'next', destination: { kind: 'step', stepId: 'next-steps' } },
                },
                {
                    id: 'next-steps',
                    phase: 'guidance',
                    title: 'Opening a program dashboard',
                    titleFil: 'Buksan ang program dashboard',
                    text: 'Select Open program on a listed card to review pending referrals, quota utilization, and applicant discussions for that program. This guide never opens a program or edits details on your behalf.',
                    textFil: 'I-click ang Open program sa card para tingnan ang pending referrals, quota utilization, at applicant queue ng program.',
                    emotion: 'talking-presenting',
                    speechMode: 'typewriter',
                    target: count > 0 ? { dataTour: 'program-head-first-open-program' } : { dataTour: 'program-head-assigned-programs' },
                    advance: { kind: 'next', destination: done },
                },
            ],
        };
    }

    const pendingReviews = typeof c?.pendingReviews === 'number' && Number.isFinite(c.pendingReviews)
        ? Math.max(0, Math.trunc(c.pendingReviews))
        : 0;
    const quotaText = c?.quotaConfigured === false
        ? 'No approved quota ceiling is currently configured for this program in the active view.'
        : (c?.overCapacity ?? 0) > 0
          ? `Current commitments exceed the configured capacity (${c?.quotaCapacity ?? 0}) by ${c?.overCapacity}.`
          : `Configured capacity is ${c?.quotaCapacity ?? 0}, with ${c?.quotaRemaining ?? 0} places remaining in the current snapshot.`;

    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Department Workspace & Step 6: Release Day',
            titleFil: 'Kamusta! Department Workspace at Step 6',
            text: `Welcome to the ${c?.programCode} program dashboard! Guidance counselors refer candidates who require departmental academic review here during Step 6: Release Day.`,
            textFil: `Kamusta! Kuya Xiam here. Ito ang ${c?.programCode} dashboard kung saan dumadaan ang departmental referrals sa Step 6: Release Day.`,
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'program-head-show-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'quota-concept' } },
        },
        {
            id: 'quota-concept',
            phase: 'concept',
            title: 'Program demand and quota ceilings',
            titleFil: 'Program demand at quota meters',
            text: `The overview metrics and quota summary track program demand, reserved places, and pending departmental reviews. ${quotaText}`,
            textFil: 'Ipinapakita ng KPI cards at quota bar ang demand, reserved slots, at natitirang capacity para sa program na ito.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'program-head-kpis' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'candidate-triage' } },
        },
        {
            id: 'candidate-triage',
            phase: 'workflow',
            title: 'Candidate rosters and pending follow-ups',
            titleFil: 'Candidate tabs at referrals',
            text: `Use the tabs to inspect Upcoming candidates, Follow-up referrals${pendingReviews > 0 ? ` (${pendingReviews} pending departmental review)` : ''}, and Ready for enrollment. Use the filter toolbar to narrow visible lists by strand or search without altering records.`,
            textFil: 'Gamitin ang tabs para tingnan ang Upcoming, Follow-up referrals, at Ready for enrollment lists.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'program-head-candidate-tabs' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'referral-verdicts' } },
        },
        {
            id: 'referral-verdicts',
            phase: 'guidance',
            title: 'Departmental verdicts and Step 7 boundary',
            titleFil: 'Departmental verdicts at Step 7 boundary',
            text: 'For open follow-ups, record Cleared by program head, Declined by program head (returns the applicant to Guidance), or Appearance requested. Clearing an applicant records departmental academic review only—Registrar Step 7 document checks and Admission Clearance remain separate. Individual applicant rows and answer sheets are never spotlighted here.',
            textFil: 'Gamitin ang toolbar at referral controls para i-record ang Cleared, Declined, o Appearance requested; hiwalay pa rin ang Step 7 Registrar clearance.',
            emotion: 'celebrating',
            speechMode: 'typewriter',
            target: { dataTour: 'program-head-filter-toolbar' },
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'program-head-overview',
        revision: 3,
        title: 'Program Head & Quota Governance Guide',
        domain: 'consultation',
        persona: 'staff-copilot',
        allowAskAi: false,
        start: 'welcome',
        steps,
    };
}

export const programHeadOverviewTour = buildProgramHeadOverviewTour;
