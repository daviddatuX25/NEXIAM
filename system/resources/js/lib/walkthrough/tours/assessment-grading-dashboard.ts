import type {
    GradingDashboardContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = GradingDashboardContext;

const done: TourDestination = { kind: 'complete' };

export function buildGradingDashboardTour(c?: Readonly<Ctx>): TourDefinition<Ctx> {
    if (c?.pageState === 'denied') {
        return {
            id: 'assessment-grading-dashboard',
            revision: 4,
            title: 'Assessment Scoring & Quality Control Guide',
            domain: 'examinations',
            persona: 'staff-copilot',
            start: 'welcome',
            steps: [
                {
                    id: 'welcome',
                    phase: 'overview',
                    title: 'Scoring workspace unavailable',
                    titleFil: 'Hindi available ang Scoring Dashboard',
                    text: 'You do not currently have access to the Scoring Dashboard. Contact your administrator if you require assessment scoring authority.',
                    textFil: 'Wala ka pang access sa Scoring Dashboard sa ngayon. Makipag-coordinate sa administrator kung kailangan mo ng scoring authority.',
                    emotion: 'thinking',
                    speechMode: 'typewriter',
                    advance: { kind: 'next', destination: done },
                },
            ],
        };
    }

    const totalSessions = c?.sessionsCount;
    const sessionSummary =
        typeof totalSessions === 'number'
            ? totalSessions === 0
                ? ' No scoring sessions match the current filters.'
                : ` Currently showing ${totalSessions} ${totalSessions === 1 ? 'session' : 'sessions'}${typeof c?.inProgressCount === 'number' ? ` (${c.inProgressCount} in progress, ${c.finalizedCount ?? 0} finalized)` : ''}.`
            : '';
    const sessionSummaryFil =
        typeof totalSessions === 'number'
            ? totalSessions === 0
                ? ' Walang scoring sessions sa current filters.'
                : ` May ${totalSessions} ${totalSessions === 1 ? 'session' : 'sessions'} sa view ngayon${typeof c?.inProgressCount === 'number' ? ` (${c.inProgressCount} in progress, ${c.finalizedCount ?? 0} finalized)` : ''}.`
            : '';
    const repairNote =
        typeof c?.repairRequiredCount === 'number' && c.repairRequiredCount > 0
            ? ` ${c.repairRequiredCount} ${c.repairRequiredCount === 1 ? 'session requires' : 'sessions require'} score conversion or repair review.`
            : '';
    const repairNoteFil =
        typeof c?.repairRequiredCount === 'number' && c.repairRequiredCount > 0
            ? ` May ${c.repairRequiredCount} ${c.repairRequiredCount === 1 ? 'session' : 'sessions'} na kailangang i-review para sa score conversion o repair.`
            : '';
    const degradedNote = c?.isDegraded
        ? ' Some secondary telemetry is temporarily degraded; session rosters remain authoritative.'
        : '';

    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Welcome to Step 4: Scoring & OMR',
            titleFil: 'Kamusta! Welcome sa Step 4: Scoring & OMR',
            text: `Welcome to the Scoring Dashboard! Use the Search bar and Status, Academic Year, or Room filters to locate closed exam sessions or Direct Assessment cohorts.${sessionSummary}${degradedNote}`,
            textFil: `Welcome sa Scoring Dashboard! Gamitin ang Search bar at Status, Academic Year, o Room filters para mahanap ang closed exam sessions o Direct Assessment batches.${sessionSummaryFil}`,
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'grading-filters', scopeKey: 'assessment-grading-dashboard' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'session-list' } },
        },
        {
            id: 'session-list',
            phase: 'workflow',
            title: 'Finding & Opening Scoring Sessions',
            titleFil: 'Pagbukas ng Scoring Sessions',
            text: `Open "Scores" or "Input Scores" on any session row or card to enter raw items or verify converted score profiles. A finalized session is permanently locked to protect score integrity.${repairNote}`,
            textFil: `I-click ang "Scores" o "Input Scores" sa session row o card para mag-encode ng raw scores o mag-verify ng results. Naka-lock na ang finalized sessions para protektado ang scores.${repairNoteFil}`,
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'grading-sessions-list' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'import-scores' } },
        },
        {
            id: 'import-scores',
            phase: 'workflow',
            title: 'Batch Score Imports',
            titleFil: 'Batch Score Imports (CSV)',
            text: 'If your account has score-import authority, use "Import CSV scores" to upload spreadsheet files. The system validates all examinee identifiers against the active roster before staging rows for confirmation.',
            textFil: 'Kung may import permission ka, gamitin ang "Import CSV scores" para mag-upload ng spreadsheet. Ive-verify muna ng system ang examinee IDs laban sa roster bago ma-stage.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            when: (ctx) => Boolean(ctx?.canImportScores),
            otherwise: { kind: 'step', stepId: 'guidance' },
            target: { dataTour: 'grading-import-scores' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
        },
        {
            id: 'guidance',
            phase: 'guidance',
            title: 'Finalizing Rosters & Handoff to Step 5',
            titleFil: 'Setup Links & Finalize Handoff',
            text: 'Use the setup navigation links when reviewing Test Kits or OMR scanning tools, and always verify all examinee scores before finalization so results flow cleanly to Step 5: Release Scheduling!',
            textFil: 'Gamitin ang setup links para sa Test Kits o scanner access, at siguraduhing kumpleto ang scores bago i-finalize para ready na sa Step 5: Release Scheduling!',
            emotion: 'celebrating',
            speechMode: 'typewriter',
            target: { dataTour: 'grading-setup-links', scopeKey: 'assessment-grading-dashboard' },
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'assessment-grading-dashboard',
        revision: 4,
        title: 'Assessment Scoring & Quality Control Guide',
        domain: 'examinations',
        persona: 'staff-copilot',
        start: 'welcome',
        steps,
    };
}

export const gradingDashboardTour = buildGradingDashboardTour;
export const assessmentGradingDashboardTour = buildGradingDashboardTour;
