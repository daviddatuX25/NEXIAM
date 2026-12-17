import type {
    ApplicantPortalContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = ApplicantPortalContext & {
    readonly showToolDiscovery?: boolean;
};

const done: TourDestination = { kind: 'complete' };

export function buildApplicantPortalTour(c?: Partial<Ctx>): TourDefinition<Ctx> {
    const showToolDiscovery = c?.showToolDiscovery === true;
    const baseWelcomeText = c && 'isEmpty' in c && c.isEmpty
        ? 'There is no application linked to this account yet. If you applied, contact the Registrar; your access key was shown after submission and may also be in your email.'
        : c && 'isArchived' in c && c.isArchived
            ? 'This application is archived. The notice on Home marks the record as no longer active; contact the Registrar if you need help.'
            : c && 'isDismissed' in c && c.isDismissed
                ? 'This application was dismissed and is closed. Review the recorded reason and contact the Registrar if you believe this is a mistake.'
                : c && 'hasJourney' in c && !c.hasJourney
                    ? 'Hello there! Kuya Xiam here. No application journey is available to display right now. Check any current status or notice shown on Home for the latest information.'
                    : 'Hello there! Kuya Xiam here. Your Home shows the current status of your application and the milestones available for this account.';

    const baseWelcomeTextFil = c && 'isEmpty' in c && c.isEmpty
        ? 'Kamusta! Kuya Xiam here. Wala pang application na naka-link sa account na ito. Kung nag-apply ka na, i-contact ang Registrar—ipinakita ang Access Key mo pagkatapos mag-submit at pwede ring nasa email mo.'
        : c && 'isArchived' in c && c.isArchived
            ? 'Kamusta! Kuya Xiam here. Naka-archive na ang application na ito. Ang notice sa Home ay nagsasabing hindi na active ang record; i-contact ang Registrar kung kailangan mo ng help.'
            : c && 'isDismissed' in c && c.isDismissed
                ? 'Kamusta! Kuya Xiam here. Na-dismiss at closed na ang application na ito. I-check ang nakalagay na reason at i-contact ang Registrar kung sa tingin mo ay may pagkakamali.'
                : c && 'hasJourney' in c && !c.hasJourney
                    ? 'Kamusta! Kuya Xiam here. Wala pang maipapakitang application journey sa ngayon. I-check ang current status o notice sa Home para sa pinakabagong update.'
                    : 'Kamusta! Kuya Xiam here. Makikita mo rito sa Home ang current status ng application mo at ang mga milestones na available para sa account na ito.';

    const welcomeStep: TourStep<Ctx> = {
        id: 'welcome',
        phase: 'overview',
        title: 'Welcome Home to Your Admission Portal',
        titleFil: 'Kamusta! Welcome sa Applicant Portal mo',
        text: showToolDiscovery
            ? `${baseWelcomeText} You can click the "?" replay icon beside "Your status" to replay this guide anytime.`
            : baseWelcomeText,
        textFil: showToolDiscovery
            ? `${baseWelcomeTextFil} Pwede mong i-click ang "?" icon sa tabi ng "Your status" para i-replay ang guide na ito anytime.`
            : baseWelcomeTextFil,
        emotion: 'hi',
        speechMode: 'typewriter',
        ...(showToolDiscovery ? { target: { dataTour: 'applicant-replay-trigger' } } : {}),
        advance: {
            kind: 'next',
            destination: { kind: 'step', stepId: showToolDiscovery ? 'help-tools' : 'milestones' },
        },
    };

    const helpToolsStep: TourStep<Ctx> = {
        id: 'help-tools',
        phase: 'overview',
        title: 'Help Tools & QR Pass',
        titleFil: 'Help Tools at QR Pass',
        text: 'Use the separate header controls whenever you need them: Wayfinder for campus directions, Xiam Chat for AI Q&A, FAQs & Office Inquiry to browse FAQs or message an office, and QR Pass to open your applicant QR code. On compact mobile screens, these live in the bottom Tools menu and the center QR Pass button.',
        textFil: 'Gamitin ang header controls dito kapag kailangan mo: Wayfinder para sa campus directions, Xiam Chat para sa Q&A, FAQs & Office Inquiry para mag-browse ng FAQs o mag-message sa office, at QR Pass para sa applicant QR code mo. Sa mobile screen, nasa bottom Tools menu at center QR Pass button ang mga ito.',
        emotion: 'talking-presenting',
        speechMode: 'typewriter',
        target: { dataTour: 'applicant-help-tools', scopeKey: 'applicant-portal-tools' },
        advance: { kind: 'next', destination: { kind: 'step', stepId: 'milestones' } },
    };

    const hasJourney = Boolean(c && 'hasJourney' in c && c.hasJourney);
    const hasNoticeCard = Boolean(c && (c.isEmpty || c.isArchived || c.isDismissed));
    const steps: TourStep<Ctx>[] = [
        welcomeStep,
        ...(showToolDiscovery ? [helpToolsStep] : []),
        {
            id: 'milestones',
            phase: 'concept',
            title: 'Your Step-by-Step Admissions Roadmap',
            titleFil: 'Ang Step-by-Step Admissions Roadmap mo',
            text: c?.hasJourney
                ? 'The application journey shows recorded milestones and their current statuses. Use View details to open the available information for a milestone.'
                : 'No application journey is available to display right now. Check any current status or notice shown on Home for the latest information.',
            textFil: c?.hasJourney
                ? 'Ipinapakita sa application journey ang mga naka-record na milestones at current status ng bawat isa. I-click ang View details para makita ang details ng napiling milestone.'
                : 'Wala pang maipapakitang application journey sa ngayon. I-check ang current status o notice sa Home para sa pinakabagong info.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            ...(hasJourney
                ? { target: { dataTour: 'applicant-stages-list' } }
                : hasNoticeCard
                    ? { target: { dataTour: 'applicant-portal-notice' } }
                    : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'action-cards' } },
        },
        {
            id: 'action-cards',
            phase: 'workflow',
            title: 'Action Cards & Live Instructions',
            titleFil: 'Mga Action Cards at Live Instructions',
            text: c && 'hasJourney' in c && c.hasJourney
                ? 'The Home timeline offers View details links for each visible milestone. Select one to see its current authorized details.'
                : 'For help with this account, use Browse FAQs or Contact Office in Questions & Guidance below.',
            textFil: c && 'hasJourney' in c && c.hasJourney
                ? 'May View details button ang bawat visible milestone sa Home timeline. Pumili ng isa para makita ang updated details nito.'
                : 'Para sa tulong tungkol sa account na ito, gamitin ang Browse FAQs o Contact Office sa Questions & Guidance sa ibaba.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            ...(hasJourney ? { target: { dataTour: 'applicant-first-action' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
        },
        {
            id: 'guidance',
            phase: 'guidance',
            title: "Kuya Xiam's Friendly Tips",
            titleFil: 'Mga Friendly Tips ni Kuya Xiam',
            text: "Keep your Access Key private and safe. If you're on a shared PC at a computer shop or library, remember to tap 'Sign Out' when you're done so no one else can view your records. You've got this, and I'm right here whenever you need advice!",
            textFil: "Itago nang maayos at huwag i-share ang Access Key mo. Kapag nasa shared PC ka sa computer shop o library, huwag kalimutang mag-'Sign Out' pagkatapos para safe ang records mo. Kaya mo 'yan, at nandito lang si Kuya Xiam anytime!",
            emotion: 'celebrating',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'applicant-portal',
        revision: 6,
        title: 'Applicant Portal Journey Guide',
        domain: 'applicant',
        persona: 'applicant-mentor',
        start: 'welcome',
        steps,
    };
}

export const applicantPortalTour = buildApplicantPortalTour;
