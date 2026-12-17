import type {
    ExamSessionsContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = ExamSessionsContext;

const done: TourDestination = { kind: 'complete' };

export function buildExamSessionsTour(c?: Readonly<Ctx>): TourDefinition<Ctx> {
    if (c?.pageState === 'denied') {
        return {
            id: 'exam-sessions',
            revision: 4,
            title: 'Exam Session Planning Guide',
            domain: 'examinations',
            persona: 'staff-copilot',
            start: 'welcome',
            steps: [
                {
                    id: 'welcome',
                    phase: 'overview',
                    title: 'Exam Scheduling unavailable',
                    titleFil: 'Hindi available ang Exam Scheduling',
                    text: 'Session data is not available for this account in the current view. Contact your administrator if you need scheduling permissions.',
                    textFil: 'Hindi available ang Exam Sessions sa account mo sa view na ito. Makipag-coordinate sa administrator kung kailangan mo ng scheduling access.',
                    emotion: 'thinking',
                    speechMode: 'typewriter',
                    advance: { kind: 'next', destination: done },
                },
            ],
        };
    }

    const listSummary = c?.pageState === 'empty'
        ? 'No sessions were returned for the current filters and cycle selection.'
        : `This page currently shows ${c?.sessionsCount ?? 0} sessions for the selected filters, including ${c?.draftCount ?? 0} drafts and ${c?.publishedCount ?? 0} published sessions.`;
    const listSummaryFil = c?.pageState === 'empty'
        ? 'Walang nahanap na Exam Sessions para sa napiling Academic Year at filters.'
        : `Ipinapakita ngayon ang ${c?.sessionsCount ?? 0} sessions sa current filters — ${c?.draftCount ?? 0} draft at ${c?.publishedCount ?? 0} published.`;
    const pendingPolicyNote = c?.selectedCycleAllowsPendingScheduling
        ? ' The selected cycle allows eligible pending applicants into scheduling, waitlist, and Auto Distribute before Registrar acceptance; draft sessions still keep exact date, time, and room hidden from applicants until published.'
        : '';
    const pendingPolicyNoteFil = c?.selectedCycleAllowsPendingScheduling
        ? ' Pinapayagan sa selected cycle ang eligible pending applicants sa scheduling, Waitlist, at Auto Distribute kahit pending pa ang Registrar acceptance; naka-hide pa rin sa applicants ang exact date, time, at room ng draft sessions hanggang ma-publish.'
        : '';

    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Exam session planning',
            titleFil: 'Kamusta! Welcome sa Exam Scheduling',
            text: `${listSummary} Use the search bar, Academic year, Room, and Status filters to narrow visible schedules. This guide does not publish or distribute applicants.`,
            textFil: `${listSummaryFil} Gamitin ang Search, Academic year, Room, at Status filters para i-narrow ang listahan. Guide lang ito at hindi nagpa-publish o nag-a-assign mag-isa.`,
            emotion: 'hi',
            speechMode: 'typewriter',
            target: (ctx) =>
                !ctx || ctx.pageState !== 'denied'
                    ? { dataTour: 'exam-sessions-filters', scopeKey: 'exam-sessions' }
                    : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'capacity-concept' } },
        },
        {
            id: 'capacity-concept',
            phase: 'concept',
            title: 'Room and capacity details',
            titleFil: 'Room, Occupancy & Session List',
            text: `The current session rows report ${c?.totalAssigned ?? 0} assigned applicants across ${c?.totalCapacity ?? 0} listed capacity. Switch between Calendar, Table, and Cards to inspect each session’s room, occupancy, and status.`,
            textFil: `Sa current list, may ${c?.totalAssigned ?? 0} assigned applicants sa kabuuang ${c?.totalCapacity ?? 0} capacity. Mag-switch between Calendar, Table, at Cards view para i-check ang room at occupancy ng bawat session.`,
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: (ctx) =>
                !ctx || (ctx.pageState === 'ready' && ctx.sessionsCount > 0)
                    ? { dataTour: 'exam-sessions-list', scopeKey: 'exam-sessions' }
                    : { dataTour: 'exam-sessions-cycle-bar', scopeKey: 'exam-sessions' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'distribution-workflow' } },
        },
        {
            id: 'distribution-workflow',
            phase: 'workflow',
            title: 'Reservations and distribution',
            titleFil: 'Create Session, Waitlist & Auto-Distribute',
            text: `The current list includes ${c?.openReservationCount ?? 0} sessions with reservations open and ${c?.staffOnlyCount ?? 0} staff-only sessions. Use Create session, Bulk Create, Waitlist, or Auto-Distribute from the header actions, and verify the scope before confirming.${pendingPolicyNote}`,
            textFil: `May ${c?.openReservationCount ?? 0} sessions na open for reservation at ${c?.staffOnlyCount ?? 0} staff-only sessions. Gamitin ang Create session, Bulk Create, Waitlist, o Auto-Distribute sa taas, at i-check muna ang scope bago mag-confirm.${pendingPolicyNoteFil}`,
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: (ctx) =>
                !ctx || ctx.pageState !== 'denied'
                    ? { dataTour: 'exam-sessions-cycle-bar', scopeKey: 'exam-sessions' }
                    : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
        },
        {
            id: 'guidance',
            phase: 'guidance',
            title: 'Current list and selection',
            titleFil: 'Bulk Actions & Final Check',
            text: `There are ${c?.selectedSessionsCount ?? 0} sessions selected. Checkboxes enable Bulk Publish, reservation mode toggles, Bulk Cancel, and roster printing; always verify the selection before confirming.`,
            textFil: `May ${c?.selectedSessionsCount ?? 0} sessions na naka-select ngayon. Kapag may naka-check na sessions, lalabas ang Bulk Publish, reservation toggles, Bulk Cancel, at Print Rosters — i-verify muna bago mag-confirm.`,
            emotion: 'thumbs-up',
            speechMode: 'typewriter',
            target: (ctx) =>
                ctx && ctx.selectedSessionsCount > 0
                    ? { dataTour: 'exam-sessions-bulk', scopeKey: 'exam-sessions' }
                    : { dataTour: 'exam-sessions-filters', scopeKey: 'exam-sessions' },
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'exam-sessions',
        revision: 4,
        title: 'Exam Session Planning Guide',
        domain: 'examinations',
        persona: 'staff-copilot',
        start: 'welcome',
        steps,
    };
}

export const examSessionsTour = buildExamSessionsTour;
