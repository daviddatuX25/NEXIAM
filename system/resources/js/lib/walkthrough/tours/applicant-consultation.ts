import type {
    ApplicantConsultationContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = ApplicantConsultationContext;

const done: TourDestination = { kind: 'complete' };

export function buildApplicantConsultationTour(c?: Readonly<Ctx>): TourDefinition<Ctx> {
    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Step 5: Release Day Scheduling',
            titleFil: 'Step 5: Release Day Scheduling',
            text: "Review the current scheduling status here. You can book only while booking is open; a recorded appointment stays available to review, including after completion.",
            textFil: 'Kamusta! Kuya Xiam here. I-review dito ang current scheduling status mo. Pwede ka lang mag-book kapag open ang booking; ang naka-record na appointment ay mananatiling readable dito kahit pagkatapos ng encounter.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'release-schedule-header' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'schedule-concept' } },
        },
        {
            id: 'schedule-concept',
            phase: 'concept',
            title: c?.pageState === 'booking_open' ? 'Choose an Appointment' : 'Your Appointment Status',
            titleFil: c?.pageState === 'booking_open' ? 'Pumili ng Appointment' : 'Status ng Appointment mo',
            text: c?.pageState === 'booking_open'
                ? 'If the calendar shows an available date and time, select it and review the details before confirming. If no dates are listed, check back later.'
                : c?.hasAppointment
                  ? 'Your recorded appointment date, time and venue appear here. Completed appointments remain readable; this page does not reopen booking after completion.'
                  : 'This page explains whether scheduling is waiting to open, has no available sessions, or is unavailable for your account.',
            textFil: c?.pageState === 'booking_open'
                ? 'Kapag may available date at time sa calendar, piliin ito at i-review muna ang details bago mag-confirm. Kung walang nakalistang dates, mag-check ulit later.'
                : c?.hasAppointment
                  ? 'Makikita rito ang naka-record mong appointment date, time, at venue. Nananatiling readable ang completed appointments; hindi na magbubukas ulit ang booking dito kapag tapos na.'
                  : 'Ipapakita sa page na ito kung naghihintay pa mag-open ang scheduling, kung walang available sessions, o kung hindi ito available sa account mo.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'release-schedule-appointment' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'preparation-concept' } },
        },
        {
            id: 'preparation-concept',
            phase: 'workflow',
            title: 'Appointment and Outcome Are Separate',
            titleFil: 'Magkahiwalay ang Appointment at Outcome',
            text: "Open Release Day to review your recorded outcome. A completed appointment does not by itself mean your result PDF is available or your admission clearance is confirmed. Follow only the current instructions shown on those pages.",
            textFil: 'Buksan ang Release Day para makita ang naka-record mong outcome. Ang completed appointment ay hindi awtomatikong nangangahulugang available na ang result PDF o confirmed na ang admission clearance mo. Sundan lang ang current instructions sa mga page na iyon.',
            emotion: 'celebrating',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'applicant-consultation',
        revision: 4,
        title: 'Your Release Day Appointment',
        domain: 'applicant',
        persona: 'applicant-mentor',
        start: 'welcome',
        steps,
    };
}

export const applicantConsultationTour = buildApplicantConsultationTour;
