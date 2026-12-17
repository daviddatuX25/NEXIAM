import type {
    ConsultationHubContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = ConsultationHubContext;

const done: TourDestination = { kind: 'complete' };

export function buildConsultationHubTour(c?: Readonly<Ctx>): TourDefinition<Ctx> {
    if (c?.pageState === 'denied') {
        return {
            id: 'consultation-hub',
            revision: 5,
            title: 'Release Day Guide',
            domain: 'consultation',
            persona: 'staff-copilot',
            start: 'welcome',
            steps: [
                {
                    id: 'welcome',
                    phase: 'overview',
                    title: 'Release Day unavailable',
                    titleFil: 'Hindi available ang Release Day',
                    text: 'You do not currently have access to the Release Day workspace. Contact your administrator if you require counseling or advising permissions.',
                    textFil: 'Wala ka pang access sa Release Day workspace ngayon. Makipag-coordinate sa administrator kung kailangan mo ng advising permissions.',
                    emotion: 'thinking',
                    speechMode: 'typewriter',
                    advance: { kind: 'next', destination: done },
                },
            ],
        };
    }

    const readyTarget = (dataTour: string) => (ctx: Readonly<Ctx>) =>
        !ctx || ctx.pageState === 'ready'
            ? { dataTour, scopeKey: 'consultation-hub' }
            : null;

    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Welcome to Release Day',
            titleFil: 'Kamusta! Welcome sa Release Day',
            text: 'Use the Today schedule board to filter hourly batches, check advising progress, and open examinee records without losing your place. This guide explains page navigation only.',
            textFil: 'Gamitin ang Today schedule board para i-filter ang hourly batches, tingnan ang advising progress, at buksan ang examinee records. Guide lang ito sa navigation ng page.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: readyTarget('consultation-hub-schedule'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'triage-concept' } },
        },
        {
            id: 'triage-concept',
            phase: 'concept',
            title: 'Release Day summary',
            titleFil: 'Release Day Summary Counts',
            text: 'The summary shows aggregate Release Day counts for Pending Release, Released, and For Follow-up. It is a page-level status overview, not a candidate list.',
            textFil: 'Ipinapakita dito ang aggregate counts para sa Pending Release, Released, at For Follow-up. High-level overview lang ito at hindi individual candidate list.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: (ctx) => ctx.pageState === 'ready'
                ? { dataTour: 'consultation-hub-summary', scopeKey: 'consultation-hub' }
                : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'advising-workflow' } },
        },
        {
            id: 'advising-workflow',
            phase: 'workflow',
            title: 'Applicant queues',
            titleFil: 'Scheduled, Unscheduled, Released & Follow-ups',
            text: 'The sidebar queues organize applicants into Scheduled, Unscheduled, Released, and Follow-ups tabs with print-state filters. Use the visible labels and controls to locate candidates.',
            textFil: 'Naka-group sa sidebar tabs ang Scheduled, Unscheduled, Released, at Follow-ups kasama ang print-status filters para madaling mahanap ang candidates.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: readyTarget('consultation-hub-queues'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
        },
        {
            id: 'guidance',
            phase: 'guidance',
            title: 'Quick Lookup & Scanner',
            titleFil: 'Quick Lookup & Advising Handoff',
            text: 'Use Quick Lookup & Scanner in the header to scan an applicant QR pass or search by reference number. This guide never records advising decisions for you.',
            textFil: 'Gamitin ang Quick Lookup & Scanner sa taas para mag-scan ng applicant QR pass o mag-search ng reference number. Hindi nagre-record ng advising decisions ang guide na ito.',
            emotion: 'celebrating',
            speechMode: 'typewriter',
            target: readyTarget('direct-consult-button'),
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'consultation-hub',
        revision: 5,
        title: 'Release Day Guide',
        domain: 'consultation',
        persona: 'staff-copilot',
        start: 'welcome',
        steps,
    };
}

export const consultationHubTour = buildConsultationHubTour;
