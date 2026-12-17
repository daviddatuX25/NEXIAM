import type {
    ApplicantQrContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = ApplicantQrContext;

const done: TourDestination = { kind: 'complete' };

export function buildApplicantQrTour(c?: Readonly<Ctx>): TourDefinition<Ctx> {
    const isUnavailable = c?.pageState === 'denied' || c?.pageState === 'empty';
    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Using your QR pass',
            titleFil: 'Paano Gamitin ang QR Pass mo',
            text: isUnavailable
                ? 'This account cannot access an applicant QR pass right now. Return to Home to check your current admission status.'
                : 'Present the QR pass shown on this page when university staff request it. The guide will not display or highlight the code. Use the page’s print or PDF controls only when needed.',
            textFil: isUnavailable
                ? 'Kamusta! Kuya Xiam here. Hindi pa available ang applicant QR pass para sa account na ito. Bumalik sa Home para i-check ang current status mo.'
                : 'Kamusta! Kuya Xiam here. Ipakita ang QR pass sa page na ito kapag hiningi ng university staff. Hindi binubuksan o hina-highlight ng guide ang mismong QR code; gamitin lang ang print o PDF controls kapag kailangan.',
            emotion: 'hi',
            speechMode: 'typewriter',
            ...(!isUnavailable ? { target: { dataTour: 'qr-pass-overview' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'pass-concept' } },
        },
        {
            id: 'pass-concept',
            phase: 'concept',
            title: 'Your pass is a private record locator',
            titleFil: 'Private Record Locator ang Pass mo',
            text: 'This code identifies your admission attempt for staff lookup. Keep it private and present it only when university staff request it.',
            textFil: 'Ginagamit ang code na ito para mahanap ng university staff ang admission record mo. Panatilihin itong private at ipakita lang kapag hiniling ng authorized staff.',
            emotion: 'searching-phone',
            speechMode: 'typewriter',
            ...(!isUnavailable ? { target: { dataTour: 'qr-pass-instructions' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'print-workflow' } },
        },
        {
            id: 'print-workflow',
            phase: 'workflow',
            title: 'Using print or PDF',
            titleFil: 'Pag-print o Pag-download ng PDF',
            text: 'Use the page’s Print Pass or Download PDF controls if you need a copy. This guide does not open either action or show the QR payload.',
            textFil: 'Gamitin ang Print Pass o Download PDF button kung kailangan mo ng kopya. Hindi bubuksan ng guide na ito ang mga button na iyon at hindi rin ipapakita ang QR payload.',
            emotion: 'searching-phone',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
        },
        {
            id: 'guidance',
            phase: 'guidance',
            title: 'Keep your pass private',
            titleFil: 'Ingatan at Huwag I-share ang Pass',
            text: 'Present your QR pass only when university staff request it. Keep it private and use the portal to review current instructions.',
            textFil: 'Ipakita lang ang QR pass kapag hiningi ng university staff. Keep it private at i-check ang portal para sa updated instructions.',
            emotion: 'celebrating',
            speechMode: 'typewriter',
            ...(!isUnavailable ? { target: { dataTour: 'qr-pass-security' } } : {}),
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'applicant-qr',
        revision: 5,
        title: 'NEXIAM QR Guide',
        domain: 'applicant',
        persona: 'applicant-mentor',
        start: 'welcome',
        steps,
    };
}

export const applicantQrTour = buildApplicantQrTour;
