import type {
    ExamMonitoringContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

export interface ExamMonitoringStationContext extends ExamMonitoringContext {
    readonly isSessionDetail?: boolean;
    readonly sessionCode?: string | null;
    readonly sessionStatus?: string | null;
    readonly isOnline?: boolean;
    readonly pendingSyncCount?: number;
    readonly conflictCount?: number;
}

type Ctx = ExamMonitoringStationContext;

const done: TourDestination = { kind: 'complete' };

export function buildExamMonitoringTour(c?: Readonly<Ctx>): TourDefinition<Ctx> {
    if (c?.pageState === 'denied') {
        return {
            id: 'exam-monitoring',
            revision: 3,
            title: 'Live Exam Monitoring & Operations Guide',
            domain: 'examinations',
            persona: 'staff-copilot',
            start: 'welcome',
            steps: [
                {
                    id: 'welcome',
                    phase: 'overview',
                    title: 'Exam Monitoring unavailable',
                    titleFil: 'Hindi available ang Exam Monitoring',
                    text: 'You do not currently have access to Exam Monitoring. Contact your administrator if you require proctoring or Test Administrator permissions.',
                    textFil: 'Wala ka pang access sa Exam Monitoring sa ngayon. Makipag-coordinate sa administrator kung kailangan mo ng proctoring o Test Administrator permissions.',
                    emotion: 'thinking',
                    speechMode: 'typewriter',
                    advance: { kind: 'next', destination: done },
                },
            ],
        };
    }

    if (c?.isSessionDetail) {
        const sessionLabel = c.sessionCode ? `Session ${c.sessionCode}` : 'This exam room';
        const statusLabel = c.sessionStatus ?? 'scheduled';
        const syncNote =
            c.isOnline === false
                ? ' The browser reports no network connection: Present, Absent, and Void actions queue locally only when durable offline storage is available.'
                : (c.pendingSyncCount ?? 0) > 0 || (c.conflictCount ?? 0) > 0
                  ? ` Offline sync status shows ${c.pendingSyncCount ?? 0} pending and ${c.conflictCount ?? 0} conflict items awaiting review.`
                  : '';
        const syncNoteFil =
            c.isOnline === false
                ? ' Walang network connection ngayon: magki-queue locally ang Present, Absent, at Void actions kung may durable offline storage.'
                : (c.pendingSyncCount ?? 0) > 0 || (c.conflictCount ?? 0) > 0
                  ? ` May ${c.pendingSyncCount ?? 0} pending sync at ${c.conflictCount ?? 0} conflict items na kailangang i-review.`
                  : '';

        return {
            id: 'exam-monitoring',
            revision: 3,
            title: 'Live Exam Monitoring & Operations Guide',
            domain: 'examinations',
            persona: 'exam-administrator-guide',
            start: 'welcome',
            allowAskAi: false,
            steps: [
                {
                    id: 'welcome',
                    phase: 'overview',
                    title: `${sessionLabel} · Live Conduct`,
                    titleFil: `${sessionLabel} · Live Conduct`,
                    text: `${sessionLabel} is currently ${statusLabel}. Record verified examinee attendance and supervise testing-day conduct without interrupting active proctoring.${syncNote}`,
                    textFil: `Ang ${sessionLabel} ay kasalukuyang ${statusLabel}. I-record ang verified attendance ng examinees habang nagpo-proctor nang hindi naaabala ang exam conduct.${syncNoteFil}`,
                    emotion: 'hi',
                    speechMode: 'typewriter',
                    advance: { kind: 'next', destination: { kind: 'step', stepId: 'attendance-rules' } },
                },
                {
                    id: 'attendance-rules',
                    phase: 'workflow',
                    title: 'Attendance, QR check-in, and offline safety',
                    titleFil: 'Attendance, QR Check-in & Offline Safety',
                    text: 'Verify each examinee’s identity before marking Present, Absent, or Void. Individual applicant rows and check-in actions are not spotlighted during live conduct.',
                    textFil: 'I-verify muna ang identity ng examinee bago mag-mark ng Present, Absent, o Void. Hindi naka-spotlight ang individual applicant rows during live conduct.',
                    emotion: 'talking-presenting',
                    speechMode: 'typewriter',
                    advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
                },
                {
                    id: 'guidance',
                    phase: 'guidance',
                    title: 'Closing the room for Step 4: Scoring',
                    titleFil: 'Pag-close ng Room papuntang Scoring',
                    text: 'Ensure any queued offline attendance items are synced and conflicts resolved before closing the session. Closing reconciles eligible attendance and hands the session to Step 4: Scoring & OMR.',
                    textFil: 'Siguraduhing synced na lahat ng offline attendance at resolved ang conflicts bago i-close ang room. Pagka-close, mapupunta ang session sa Step 4: Scoring & OMR.',
                    emotion: 'celebrating',
                    speechMode: 'typewriter',
                    advance: { kind: 'next', destination: done },
                },
            ],
        };
    }

    const telemetryText = c
        ? `The telemetry HUD displays ${c.activeRoomsCount} of ${c.totalRoomsCount} active rooms, ${c.presentCount} present, and ${c.absentCount} absent out of ${c.totalScheduled} scheduled examinees.${c.absenceWarning ? ` Absence rate (${c.absencePercent}%) has crossed the monitoring alert threshold.` : ''}`
        : 'The telemetry cards display live campus attendance metrics: scheduled examinees, verified present arrivals, and unrecorded candidates. You can track session progress across testing shifts in real time.';
    const telemetryTextFil = c
        ? `Ipinapakita sa telemetry HUD ang ${c.activeRoomsCount} sa ${c.totalRoomsCount} active rooms, ${c.presentCount} present, at ${c.absentCount} absent mula sa ${c.totalScheduled} scheduled examinees.${c.absenceWarning ? ` Lumagpas na sa alert threshold ang absence rate (${c.absencePercent}%).` : ''}`
        : 'Ipinapakita ng telemetry cards ang live campus turnout: active rooms, scheduled examinees, present arrivals, at absences in real time.';

    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Welcome to Step 3: Exam Monitoring',
            titleFil: 'Kamusta! Welcome sa Step 3: Exam Monitoring',
            text: 'Welcome to the Live Exam Monitoring Console! Switch between Active Conduct and Conduct History or use the search and room filters to locate your assigned testing room.',
            textFil: 'Welcome sa Exam Monitoring Console! Mag-switch between Active Conduct at Conduct History, o gamitin ang Search at Room/Status filters para mahanap ang testing room mo.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: (ctx) =>
                !ctx || ctx.pageState === 'ready'
                    ? { dataTour: 'monitoring-controls', scopeKey: 'exam-monitoring' }
                    : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'attendance-concept' } },
        },
        {
            id: 'attendance-concept',
            phase: 'concept',
            title: 'Real-Time Telemetry & Attendance Tracking',
            titleFil: 'Real-Time Telemetry & Attendance HUD',
            text: telemetryText,
            textFil: telemetryTextFil,
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: (ctx) =>
                !ctx || ctx.pageState === 'ready'
                    ? { dataTour: 'monitoring-telemetry', scopeKey: 'exam-monitoring' }
                    : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'shifts-workflow' } },
        },
        {
            id: 'shifts-workflow',
            phase: 'workflow',
            title: 'Session Supervision & Check-in Roster',
            titleFil: 'Session List & Open Station',
            text: 'Monitor each room’s active status: Scheduled, In Progress, or Closed. Select Open Station on a room card or row to scan applicant QR codes and record candidate attendance.',
            textFil: 'I-check ang status ng bawat room (Scheduled, In Progress, o Closed). I-click ang Open Station para mag-scan ng QR codes at mag-record ng attendance.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: (ctx) =>
                !ctx || ctx.pageState === 'ready'
                    ? { dataTour: 'monitoring-checkin', scopeKey: 'exam-monitoring' }
                    : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
        },
        {
            id: 'guidance',
            phase: 'guidance',
            title: 'Handoff to Step 4: Scoring & OMR',
            titleFil: 'Handoff papuntang Step 4: Scoring & OMR',
            text: 'When test administration concludes, closing the exam session reconciles eligible submissions and locks the attendance ledger. The closed session flows immediately to Step 4: Scoring & OMR!',
            textFil: 'Kapag tapos na ang exam, ang pag-close ng room ay magla-lock ng attendance ledger at magpapasa ng session sa Step 4: Scoring & OMR!',
            emotion: 'celebrating',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'exam-monitoring',
        revision: 3,
        title: 'Live Exam Monitoring & Operations Guide',
        domain: 'examinations',
        persona: 'staff-copilot',
        start: 'welcome',
        steps,
    };
}

export const examMonitoringTour = buildExamMonitoringTour;
