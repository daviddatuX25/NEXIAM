import type {
    EnrollmentEligibilityContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = EnrollmentEligibilityContext & {
    readonly isClearanceReady?: boolean;
    readonly isClearanceConfirmed?: boolean;
    readonly canReopenClearance?: boolean;
    readonly hasStatusFilter?: boolean;
};

const done: TourDestination = { kind: 'complete' };

export function buildEnrollmentEligibilityTour(c?: Readonly<Ctx>): TourDefinition<Ctx> {
    const isCard = c?.pageState === 'card' && c?.hasCard === true;

    if (!isCard) {
        const resultsCount = typeof c?.resultsCount === 'number' && Number.isFinite(c.resultsCount)
            ? Math.max(0, Math.trunc(c.resultsCount))
            : 0;
        const filterSummary = c?.hasQuery || c?.hasStatusFilter
            ? `Current search or status filters narrow the queue (${resultsCount} ${resultsCount === 1 ? 'record' : 'records'} on this view).`
            : `Use the search bar and clearance status filter to locate an applicant (${resultsCount} ${resultsCount === 1 ? 'record' : 'records'} listed on this view).`;

        return {
            id: 'enrollment-eligibility',
            revision: 4,
            title: 'Admission Clearance Guide',
            domain: 'admissions',
            persona: 'staff-copilot',
            allowAskAi: false,
            start: 'welcome',
            steps: [
                {
                    id: 'welcome',
                    phase: 'overview',
                    title: 'Step 7: Admission Clearance Counter',
                    titleFil: 'Kamusta! Step 7: Admission Clearance Counter',
                    text: 'Welcome to the Admission Clearance Counter—the final operational stage in NEXIAM. Applicants who have completed application review, testing, scoring, and Release Day advising arrive here for final document verification and clearance confirmation. External enrollment is not tracked here.',
                    textFil: 'Kamusta! Kuya Xiam here. Nasa final Step 7 ka ng NEXIAM—dito ginagawa ng Registrar ang document verification at Admission Clearance confirmation.',
                    emotion: 'hi',
                    speechMode: 'typewriter',
                    target: { dataTour: 'eligibility-list-panel' },
                    advance: { kind: 'next', destination: { kind: 'step', stepId: 'search-and-filter' } },
                },
                {
                    id: 'search-and-filter',
                    phase: 'workflow',
                    title: 'Search, filter, and bulk print confirmed clearances',
                    titleFil: 'Mag-search, mag-filter, at mag-print ng confirmed clearances',
                    text: `${filterSummary} Selecting rows lets authorized staff print confirmed clearance documents only; unconfirmed applicants remain ineligible for clearance printing.`,
                    textFil: 'Gamitin ang search at status filter para mahanap ang applicant; pwede ring mag-bulk print ng confirmed clearances dito.',
                    emotion: 'thinking',
                    speechMode: 'typewriter',
                    target: { dataTour: 'eligibility-table' },
                    advance: { kind: 'next', destination: { kind: 'step', stepId: 'open-record' } },
                },
                {
                    id: 'open-record',
                    phase: 'guidance',
                    title: 'Open a record to verify and confirm',
                    titleFil: 'Buksan ang record para i-verify at i-confirm',
                    text: 'Choose Review clearance on an applicant row to inspect pre-clearance milestones, review required documents, and confirm or reopen Admission Clearance. Individual applicant identities are never repeated by this guide.',
                    textFil: 'Piliin ang Review clearance sa row para i-check ang milestones at documents bago mag-confirm o mag-reopen.',
                    emotion: 'talking-presenting',
                    speechMode: 'typewriter',
                    target: { dataTour: 'eligibility-list-panel' },
                    advance: { kind: 'next', destination: done },
                },
            ],
        };
    }

    const missingCount = Array.isArray(c?.missingFacts) ? c.missingFacts.length : 0;
    const milestoneSummary = missingCount > 0
        ? `This record currently shows ${missingCount} incomplete prerequisite ${missingCount === 1 ? 'fact' : 'facts'} alongside any targeted follow-ups.`
        : 'All listed pre-clearance application milestones are shown here alongside program choice and follow-up status.';

    const clearanceSummary = c?.isClearanceConfirmed
        ? `Admission Clearance is confirmed in NEXIAM, completing NEXIAM admission processing. ${c?.canReopenClearance ? 'An authorized Registrar may reopen clearance only when a documented correction is needed.' : 'External enrollment is not tracked here.'}`
        : c?.isClearanceReady
          ? 'All current prerequisites and mandatory document checks are ready. An authorized Registrar may confirm Admission Clearance; this records clearance in NEXIAM and does not assert external enrollment.'
          : 'Complete the outstanding prerequisites and mandatory document checks before Admission Clearance can be confirmed.';

    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Welcome to Step 7: Admission Clearance',
            titleFil: 'Kamusta! Step 7: Admission Clearance Card',
            text: 'Welcome to the Admission Clearance record view! In NEXIAM’s 7-step pipeline, Step 7 is the final operational stage for document verification and clearance confirmation. External enrollment is not tracked here, and applicant identities are not repeated by this guide.',
            textFil: 'Kamusta! Kuya Xiam here. Dito sa Step 7 card view, vine-verify ng Registrar ang requirements bago i-confirm ang Admission Clearance.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'eligibility-card-summary' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'pre-clearance-milestones' } },
        },
        {
            id: 'pre-clearance-milestones',
            phase: 'concept',
            title: '1. Pre-Clearance Milestones',
            titleFil: '1. I-check ang Pre-Clearance Milestones',
            text: `${milestoneSummary} A supplemental acknowledgement of a program selection is optional; other current prerequisites and required checks still apply.`,
            textFil: 'I-check dito kung kumpleto na lahat ng prerequisite steps mula application hanggang Release Day advising.',
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'pre-clearance-milestones' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'document-requirements' } },
        },
        {
            id: 'document-requirements',
            phase: 'workflow',
            title: '2. Document Requirements & Verification',
            titleFil: '2. I-verify ang Document Requirements',
            text: 'Review each submitted document against its displayed requirement and current check status. Unreviewed documents are not automatically a correction request; follow up only on items explicitly marked for correction. Document files and internal notes are not spotlighted.',
            textFil: 'I-review ang verification status ng bawat required document dito bago tumuloy sa final clearance decision.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'document-requirements-panel' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'confirm-clearance' } },
        },
        {
            id: 'confirm-clearance',
            phase: 'workflow',
            title: '3. Confirming Admission Clearance',
            titleFil: '3. I-confirm ang Admission Clearance',
            text: clearanceSummary,
            textFil: 'Kapag handa na lahat ng checks, dito kino-confirm o nire-reopen ng authorized Registrar ang Admission Clearance.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'admission-clearance-heading' },
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'enrollment-eligibility',
        revision: 4,
        title: 'Admission Clearance Guide',
        domain: 'admissions',
        persona: 'staff-copilot',
        allowAskAi: false,
        start: 'welcome',
        steps,
    };
}

export const enrollmentEligibilityTour = buildEnrollmentEligibilityTour;
