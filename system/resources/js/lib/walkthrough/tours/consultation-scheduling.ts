import type {
    ConsultationSchedulingContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = ConsultationSchedulingContext;

const done: TourDestination = { kind: 'complete' };

export function buildConsultationSchedulingTour(c?: Readonly<Ctx>): TourDefinition<Ctx> {
    if (c?.pageState === 'denied') {
        return {
            id: 'consultation-scheduling',
            revision: 4,
            title: 'Release Day Scheduling Guide',
            domain: 'consultation',
            persona: 'staff-copilot',
            start: 'welcome',
            steps: [
                {
                    id: 'welcome',
                    phase: 'overview',
                    title: 'Release Day Scheduling unavailable',
                    titleFil: 'Hindi available ang Release Day Scheduling',
                    text: 'You do not currently have access to manage Release Day sessions. Contact your administrator if you require scheduling authority.',
                    textFil: 'Wala ka pang access para mag-manage ng Release Day sessions. Makipag-coordinate sa administrator kung kailangan mo ng scheduling access.',
                    emotion: 'thinking',
                    speechMode: 'typewriter',
                    advance: { kind: 'next', destination: done },
                },
            ],
        };
    }

    const isSafeInteractiveView = (ctx: Readonly<Ctx>) =>
        ctx.pageState === 'ready'
        && ctx.sessionsCount > 0
        && ctx.selectedSessionsCount === 0
        && !ctx.actionError;

    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Welcome to Release Day Scheduling',
            titleFil: 'Kamusta! Welcome sa Release Day Scheduling',
            text: 'Use the Search, Status, and Academic year filters to review Release Day sessions. The session list reflects active filters and selected list view.',
            textFil: 'Gamitin ang Search, Status, at Academic year filters para tingnan ang Release Day sessions. Sumusunod ang listahan sa active filters at piniling view.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: (ctx) => isSafeInteractiveView(ctx)
                ? { dataTour: 'consultation-scheduling-filters', scopeKey: 'consultation-scheduling' }
                : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'rostering-concept' } },
        },
        {
            id: 'rostering-concept',
            phase: 'concept',
            title: 'Session schedule',
            titleFil: 'Session Schedule & Capacity',
            text: 'Review the sessions shown in Calendar, Table, or Cards view, including status, booking mode, and assignment totals. Individual applicant rows are never spotlighted here.',
            textFil: 'I-review ang sessions sa Calendar, Table, o Cards view — makikita dito ang status, booking mode, at assignment totals.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: (ctx) => isSafeInteractiveView(ctx)
                ? { dataTour: 'consultation-session-status', scopeKey: 'consultation-scheduling' }
                : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'booking-workflow' } },
        },
        {
            id: 'booking-workflow',
            phase: 'workflow',
            title: 'Scheduling controls',
            titleFil: 'Schedule Release Day Button',
            text: 'Use Schedule Release Day to open the session creation page and configure date, venue, and booking mode (staff-only or self-booking).',
            textFil: 'I-click ang Schedule Release Day para gumawa ng bagong session at i-set ang date, room, at booking mode (staff-only o self-booking).',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: (ctx) => isSafeInteractiveView(ctx)
                ? { dataTour: 'consultation-create-session', scopeKey: 'consultation-scheduling' }
                : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
        },
        {
            id: 'guidance',
            phase: 'guidance',
            title: 'Auto-Distribute & current state',
            titleFil: 'Auto-Distribute & Waitlist Check',
            text: 'Auto-Distribute assigns ready examinees across draft sessions; review its preview before confirming. For empty, selected-session, or error states, this guide stays text-only.',
            textFil: 'Ginagamit ang Auto-Distribute para i-assign ang ready examinees sa draft sessions; i-review muna ang preview bago mag-confirm. Text-only ang guide kapag empty, may error, o may naka-select na session.',
            emotion: 'celebrating',
            speechMode: 'typewriter',
            target: (ctx) => isSafeInteractiveView(ctx)
                ? { dataTour: 'consultation-auto-distribute', scopeKey: 'consultation-scheduling' }
                : null,
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'consultation-scheduling',
        revision: 4,
        title: 'Release Day Scheduling Guide',
        domain: 'consultation',
        persona: 'staff-copilot',
        start: 'welcome',
        steps,
    };
}

export const consultationSchedulingTour = buildConsultationSchedulingTour;
