import type {
    ApplicantAccessKeySafetyContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = ApplicantAccessKeySafetyContext;

const done: TourDestination = { kind: 'complete' };

export function buildApplicantAccessKeySafetyTour(
    _c?: Readonly<Ctx>,
): TourDefinition<Ctx> {
    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'You Did It! Application Submitted!',
            titleFil: 'Congrats! Na-submit na ang Application mo!',
            text: "Huge congratulations! Applying for college takes real courage, and you just finished Step 1: Applications! Before we head into your portal, let's make sure you keep your personal access key safe so you never lose access to your records.",
            textFil: 'Kamusta! Kuya Xiam here—congrats dahil natapos mo na ang Step 1: Applications! Bago ka pumasok sa portal, siguraduhin muna nating safe ang personal Access Key mo para hindi mawala ang access sa records mo.',
            emotion: 'celebrating',
            speechMode: 'typewriter',
            advance: {
                kind: 'next',
                destination: { kind: 'step', stepId: 'key-concept' },
            },
        },
        {
            id: 'key-concept',
            phase: 'concept',
            title: 'Your Private Access Key',
            titleFil: 'Ang Private Access Key mo',
            text: "Notice your Access Key displayed right here. NEXIAM doesn't use passwords that get forgotten—instead, this unique key paired with your birthdate is your private keycard to sign in anytime. Tap 'Copy Key' or snap a clear photo so you always have it saved!",
            textFil: "Makikita rito ang Portal Access Key mo. Hindi gumagamit ng password ang NEXIAM na madaling makalimutan—ito ang unique key na ipapares sa birthdate mo tuwing magsa-sign in ka. I-tap ang 'Copy Key' o kunan ito ng malinaw na photo para may backup ka!",
            emotion: 'searching-phone',
            speechMode: 'typewriter',
            target: { dataTour: 'access-key-display' },
            advance: {
                kind: 'next',
                destination: { kind: 'step', stepId: 'safety-workflow' },
            },
        },
        {
            id: 'safety-workflow',
            phase: 'workflow',
            title: 'Your Phone vs. a Computer Cafe',
            titleFil: 'Sariling Phone vs. Computer Shop',
            text: "Are you on your personal phone or laptop? You can tap 'Save key on this device' for effortless sign-ins. But if you're at an internet cafe, school computer lab, or library, never save it on that browser—jot it down in your notebook or message it to yourself securely!",
            textFil: "Kung sarili mong phone o laptop ang gamit mo, pwede mong i-tap ang 'Save key on this device' para mabilis ang pag-sign in. Pero kung nasa computer shop, school lab, o library ka, huwag i-save sa browser—isulat sa notebook o i-save sa sarili mong secure notes!",
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'access-key-save' },
            advance: {
                kind: 'next',
                destination: { kind: 'step', stepId: 'guidance' },
            },
        },
        {
            id: 'guidance',
            phase: 'guidance',
            title: 'Next Up: Your Applicant Portal',
            titleFil: 'Sunod: Ang Applicant Portal mo',
            text: "We've also emailed a confirmation with your Application Number for safekeeping. Whenever you're ready, tap 'Proceed to Applicant Portal' to see your official progress roadmap. I'll meet you right inside!",
            textFil: "Nag-email din kami ng confirmation kasama ang Application Number mo para safe. Kapag ready ka na, i-tap ang 'Proceed to Applicant Portal' para makita ang official progress roadmap mo. Kitakits sa loob!",
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'access-key-sign-in' },
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'applicant-access-key-safety',
        revision: 3,
        title: 'Access Key Safety & Portal Onboarding',
        domain: 'applicant',
        persona: 'applicant-mentor',
        start: 'welcome',
        allowAskAi: false,
        steps,
    };
}

export const applicantAccessKeySafetyTour = buildApplicantAccessKeySafetyTour;
