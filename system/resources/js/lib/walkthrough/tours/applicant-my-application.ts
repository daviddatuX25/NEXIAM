import type {
    ApplicantMyApplicationContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = ApplicantMyApplicationContext;

const done: TourDestination = { kind: 'complete' };

export function buildApplicantMyApplicationTour(
    c?: (Pick<Ctx, 'needsCorrection' | 'hasPreferences' | 'hasDocumentChecklist' | 'hasCorrectionLink'> & {
        readonly examSchedulingRequiresAcceptance?: boolean;
    }) | null,
): TourDefinition<Ctx> {
    if (c === null) {
        return {
            id: 'applicant-my-application', revision: 6, title: 'My Application',
            domain: 'applicant', persona: 'applicant-mentor', start: 'welcome',
            steps: [{
                id: 'welcome',
                title: 'No application record available',
                titleFil: 'Walang available na application record',
                text: 'There is no application record to review here. Return to Home for the options available to your account.',
                textFil: 'Kamusta! Kuya Xiam here. Walang application record na pwedeng i-review dito. Bumalik sa Home para makita ang mga options para sa account mo.',
                advance: { kind: 'next', destination: done },
            }],
        };
    }
    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Reviewing Your Application Record',
            titleFil: 'Pag-review ng Application Record mo',
            text: 'Review the application record and its current status. The page shows the actions available for this record.',
            textFil: 'Kamusta! Kuya Xiam here. I-review dito ang application record mo at ang current status nito. Makikita rin sa page ang mga actions na available para sa record na ito.',
            emotion: 'hi',
            speechMode: 'typewriter',
            ...(c ? { target: { dataTour: 'my-application-status' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'review-concept' } },
        },
        {
            id: 'review-concept',
            phase: 'concept',
            title: 'Document Checks & Registrar Review',
            titleFil: 'Document Checks at Registrar Review',
            text: c?.hasDocumentChecklist
                ? 'The Document Checklist shows the status of each requirement. An unchecked document is not itself a correction request.'
                : 'If there is no Document Checklist on this page, use the application status and any instructions shown here.',
            textFil: c?.hasDocumentChecklist
                ? 'Ipinapakita sa Document Checklist ang status ng bawat requirement. Kapag hindi pa checked ang isang document, hindi ibig sabihin na correction request na ito.'
                : 'Kung walang Document Checklist sa page na ito, sundan ang application status at ang mga instructions na nakalagay dito.',
            emotion: 'searching-paper',
            speechMode: 'typewriter',
            ...(c?.hasDocumentChecklist ? { target: { dataTour: 'my-application-documents' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'corrections-concept' } },
        },
        {
            id: 'corrections-concept',
            phase: 'workflow',
            title: 'What If a Correction Is Requested?',
            titleFil: 'Paano Kung May Correction Request?',
            text: c?.hasCorrectionLink
                ? 'Use Fix Application to respond to the current correction request. Follow only the instructions shown.'
                : c?.needsCorrection
                    ? 'Review the correction instructions shown. If no correction action is available, contact the Registrar.'
                    : 'Follow a correction only when the Registrar explicitly requests one and the page offers a correction action.',
            textFil: c?.hasCorrectionLink
                ? 'Gamitin ang Fix Application para mag-respond sa current correction request. Sundan lang ang instructions na nakalagay.'
                : c?.needsCorrection
                    ? 'I-review ang nakalagay na correction instructions. Kung walang correction button na available, i-contact ang Registrar.'
                    : 'Mag-submit lang ng correction kapag may explicit request mula sa Registrar at may correction option dito sa page.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            ...(c ? { target: { dataTour: 'my-application-correction' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'preferences-workflow' } },
        },
        {
            id: 'preferences-workflow',
            phase: 'workflow',
            title: 'Your Degree Program Wishlist',
            titleFil: 'Mga Napili mong Degree Program',
            text: c?.hasPreferences === false
                ? 'No program preferences are recorded here.'
                : 'This section shows the program preferences recorded on this application. Preferences are not a placement decision.',
            textFil: c?.hasPreferences === false
                ? 'Walang naka-record na program preferences dito.'
                : 'Ipinapakita sa section na ito ang program preferences na naka-record sa application mo. Ang preferences ay hindi pa final placement decision.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'my-application-preferences' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
        },
        {
            id: 'guidance',
            phase: 'guidance',
            title: 'What Happens Next?',
            titleFil: 'Ano ang Next Step?',
            text: c?.examSchedulingRequiresAcceptance === false
                ? 'Return to Home for current milestones. Because this intake allows exam scheduling before Registrar acceptance finishes, check Exam Schedule for slot availability or wait for an official published schedule before printing Form 1b.'
                : 'Return to Home to see the milestones and actions currently available to you. Application review does not guarantee a reservation or appointment.',
            textFil: c?.examSchedulingRequiresAcceptance === false
                ? 'Bumalik sa Home para makita ang current milestones mo. Dahil allowed sa intake na ito ang exam scheduling kahit nagpapatuloy pa ang Registrar acceptance, i-check ang Exam Schedule o maghintay ng official published schedule bago i-print ang Form 1b.'
                : 'Bumalik sa Home para makita ang milestones at actions na available sa iyo. Ang application review ay hindi awtomatikong garantiya ng reservation o appointment.',
            emotion: 'celebrating',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'applicant-my-application',
        revision: 6,
        title: 'Application Record & Verification Guide',
        domain: 'applicant',
        persona: 'applicant-mentor',
        start: 'welcome',
        steps,
    };
}

export const applicantMyApplicationTour = buildApplicantMyApplicationTour;
