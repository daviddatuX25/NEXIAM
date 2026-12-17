import type {
    ApplicantApplyContext,
    ApplicantApplyType,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = ApplicantApplyContext;

const done: TourDestination = { kind: 'complete' };

export const APPLICANT_APPLY_GUIDE_REVISION = 2;

export interface RawApplicantApplyPageProps {
    readonly page_state?: string | null;
    readonly cycle?: unknown;
    readonly window?: unknown;
    readonly programs?: readonly unknown[] | null;
    readonly opening_alerts_available?: boolean | null;
    readonly document_uploads_enabled?: boolean | null;
    readonly privacy_policy?: unknown;
    readonly application_conflict?: unknown;
    readonly hasCycle?: boolean;
    readonly hasWindow?: boolean;
    readonly programCount?: number;
}

export interface LocalApplicantApplyState {
    readonly applicantType?: ApplicantApplyType;
    readonly hasDocumentAvailabilityError?: boolean;
}

function normalizeApplicantType(value: unknown): ApplicantApplyType {
    if (value === 'new' || value === 'transferee' || value === 'als') {
        return value;
    }
    return 'all';
}

/**
 * Shared state adapter used by both Apply.svelte (manual ? launch) and
 * page-guides.ts / ApplicationRoot.svelte (automatic launch) so both paths
 * derive guidance from the exact same rendered page facts.
 */
export function buildApplicantApplyTourContext(
    props: unknown,
    local: LocalApplicantApplyState = {},
): ApplicantApplyContext {
    if (props === null || typeof props !== 'object' || Array.isArray(props)) {
        return {
            entityKey: 'apply',
            safetyKey: 'unknown',
            freshness: 'stale',
            pageState: 'unknown',
            hasCycle: false,
            hasWindow: false,
            programCount: 0,
            openingAlertsAvailable: false,
            documentUploadsEnabled: false,
            hasDocumentAvailabilityError: false,
            hasPrivacyPolicy: false,
            hasConflict: false,
            applicantType: 'all',
        };
    }

    const raw = props as RawApplicantApplyPageProps;
    const hasStateFacts =
        'page_state' in raw || 'window' in raw || 'hasWindow' in raw;

    const hasWindow =
        typeof raw.hasWindow === 'boolean' ? raw.hasWindow : Boolean(raw.window);
    const hasCycle =
        typeof raw.hasCycle === 'boolean' ? raw.hasCycle : Boolean(raw.cycle);
    const programCount = Array.isArray(raw.programs)
        ? raw.programs.length
        : typeof raw.programCount === 'number'
          ? raw.programCount
          : 0;
    const openingAlertsAvailable = Boolean(raw.opening_alerts_available);
    const documentUploadsEnabled = Boolean(raw.document_uploads_enabled);
    const hasDocumentAvailabilityError = Boolean(
        local.hasDocumentAvailabilityError,
    );
    const hasPrivacyPolicy = Boolean(raw.privacy_policy);
    const hasConflict =
        raw.application_conflict !== null &&
        raw.application_conflict !== undefined;
    const applicantType = normalizeApplicantType(local.applicantType);

    let pageState: ApplicantApplyContext['pageState'] = 'unknown';
    if (hasStateFacts) {
        pageState = raw.page_state === 'empty' || !hasWindow ? 'closed' : 'open';
    }

    let safetyKey = 'unknown';
    if (pageState === 'closed') {
        safetyKey = openingAlertsAvailable
            ? 'closed-alerts'
            : 'closed-no-alerts';
    } else if (pageState === 'open') {
        if (programCount < 2) {
            safetyKey = `open-blocked-programs-${programCount}`;
        } else if (!hasPrivacyPolicy) {
            safetyKey = 'open-blocked-policy';
        } else {
            safetyKey = `open:${applicantType}:${documentUploadsEnabled ? (hasDocumentAvailabilityError ? 'docs-err' : 'docs') : 'no-docs'}:${hasConflict ? 'conflict' : 'ok'}`;
        }
    }

    return {
        entityKey: 'apply',
        safetyKey,
        freshness: pageState === 'unknown' ? 'stale' : 'current',
        pageState,
        hasCycle,
        hasWindow,
        programCount,
        openingAlertsAvailable,
        documentUploadsEnabled,
        hasDocumentAvailabilityError,
        hasPrivacyPolicy,
        hasConflict,
        applicantType,
    };
}

function academicBackgroundTitle(type: ApplicantApplyType): string {
    switch (type) {
        case 'new':
            return 'Senior High School Background & GWA';
        case 'transferee':
            return 'Prior School Background & TOR GWA';
        case 'als':
            return 'ALS Provider Background & GWA';
        default:
            return 'Academic Background & GWA';
    }
}

function academicBackgroundTitleFil(type: ApplicantApplyType): string {
    switch (type) {
        case 'new':
            return 'Senior High School Background at GWA';
        case 'transferee':
            return 'Prior School Background at TOR GWA';
        case 'als':
            return 'ALS Provider Background at GWA';
        default:
            return 'Academic Background at GWA';
    }
}

function academicBackgroundText(type: ApplicantApplyType): string {
    switch (type) {
        case 'new':
            return 'For New applicants, select your SHS completion status, enter your full official SHS school name (do not abbreviate), completion month and year, SHS strand or track, and your General Weighted Average (GWA) with its grading scale.';
        case 'transferee':
            return 'For Transferees, enter your prior school full name (do not abbreviate), last attended month and year, Previous course, and your Recent TOR GWA with its grading scale.';
        case 'als':
            return 'For ALS passers, enter your ALS provider or learning center, provider address, completion month and year, and your GWA with its grading scale. An SHS strand is not required for ALS applicants.';
        default:
            return 'Complete the academic background fields shown for your selected applicant classification—SHS details for New applicants, prior school and previous course for Transferees, or ALS provider details without an SHS strand for ALS passers—along with your GWA.';
    }
}

function academicBackgroundTextFil(type: ApplicantApplyType): string {
    switch (type) {
        case 'new':
            return 'Para sa New applicants, piliin ang SHS completion status, ilagay ang buong official name ng SHS school (huwag i-abbreviate), completion month at year, SHS strand o track, at ang GWA kasama ang grading scale.';
        case 'transferee':
            return 'Para sa Transferees, ilagay ang buong pangalan ng prior school (huwag i-abbreviate), last attended month at year, Previous course, at ang Recent TOR GWA kasama ang grading scale.';
        case 'als':
            return 'Para sa ALS passers, ilagay ang ALS provider o learning center, address nito, completion month at year, at GWA kasama ang grading scale. Hindi kailangan ng SHS strand para sa ALS applicants.';
        default:
            return 'Kumpletuhin ang academic background fields para sa napili mong applicant classification—SHS details para sa New applicants, prior school at previous course para sa Transferees, o ALS provider details nang walang SHS strand para sa ALS passers—kasama ang GWA mo.';
    }
}

function isUsableContext(c?: Readonly<Ctx>): c is Readonly<Ctx> {
    return Boolean(
        c &&
            c.freshness === 'current' &&
            (c.pageState === 'open' || c.pageState === 'closed'),
    );
}

export function buildApplicantApplyGuideTour(
    c?: Readonly<Ctx>,
): TourDefinition<Ctx> {
    if (!isUsableContext(c)) {
        const steps: TourStep<Ctx>[] = [
            {
                id: 'apply-overview',
                phase: 'overview',
                title: 'Admission Application Overview',
                titleFil: 'Overview ng Admission Application',
                text: 'Hello there! Kuya Xiam here. This page shows the admission application form when an admission period is open. When applications are closed, it shows the Registrar closure notice and any available opening-alert signup.',
                textFil: 'Kamusta! Kuya Xiam here. Makikita sa page na ito ang admission application form kapag open ang admission period. Kapag closed naman, ipinapakita rito ang notice mula sa Registrar at ang opening-alert signup kung available.',
                emotion: 'hi',
                speechMode: 'typewriter',
                target: null,
                advance: {
                    kind: 'next',
                    destination: { kind: 'step', stepId: 'apply-expectations' },
                },
            },
            {
                id: 'apply-expectations',
                phase: 'guidance',
                title: 'What to Check on This Page',
                titleFil: 'Mga Kailangang I-check sa Page na ito',
                text: 'When the form is available, provide your personal details, the academic background fields for your applicant classification (New, Transferee, or ALS passer), two distinct preferred degree programs, and your Privacy Policy consent before submitting.',
                textFil: 'Kapag available ang form, ilagay ang personal details mo, academic background para sa applicant classification mo (New, Transferee, o ALS passer), dalawang magkaibang preferred degree programs, at Privacy Policy consent bago mag-submit.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                target: null,
                advance: { kind: 'next', destination: done },
            },
        ];

        return {
            id: 'applicant-apply-guide',
            revision: APPLICANT_APPLY_GUIDE_REVISION,
            variant: 'unknown',
            title: 'Admission Application Guide',
            domain: 'applicant',
            persona: 'applicant-mentor',
            start: 'apply-overview',
            allowAskAi: false,
            steps,
        };
    }

    if (c.pageState === 'closed') {
        if (c.openingAlertsAvailable) {
            const steps: TourStep<Ctx>[] = [
                {
                    id: 'closed-status',
                    phase: 'overview',
                    title: 'Applications Are Not Currently Open',
                    titleFil: 'Sarado pa ang Applications Ngayon',
                    text: 'Hello there! Kuya Xiam here. No admission period is currently open, so the application form is not shown right now. Review the notice on this page or contact the Registrar’s office for details.',
                    textFil: 'Kamusta! Kuya Xiam here. Wala pang open na admission period ngayon, kaya hindi pa ipinapakita ang application form. I-check ang notice dito o magtanong sa Registrar office para sa details.',
                    emotion: 'hi',
                    speechMode: 'typewriter',
                    target: { dataTour: 'apply-closed-notice' },
                    advance: {
                        kind: 'next',
                        destination: { kind: 'step', stepId: 'closed-alerts' },
                    },
                },
                {
                    id: 'closed-alerts',
                    phase: 'guidance',
                    title: 'Optional Opening-Alert Signup',
                    titleFil: 'Optional na Opening-Alert Signup',
                    text: 'You can enter your email address and confirm consent in the opening-alert box below to request a one-time notice when applications next open. Signing up does not submit an application, reserve a place, or promise an opening date, subscription success, or message delivery.',
                    textFil: 'Pwede mong ilagay ang email mo at i-confirm ang consent sa opening-alert box sa ibaba para makatanggap ng one-time notice kapag nag-open ulit ang applications. Hindi ito nagsu-submit ng application, nagre-reserve ng slot, o nagga-guarantee ng opening date.',
                    emotion: 'thinking',
                    speechMode: 'typewriter',
                    target: { dataTour: 'apply-opening-alerts' },
                    advance: { kind: 'next', destination: done },
                },
            ];

            return {
                id: 'applicant-apply-guide',
                revision: APPLICANT_APPLY_GUIDE_REVISION,
                variant: 'closed-alerts',
                title: 'Admission Application Guide',
                domain: 'applicant',
                persona: 'applicant-mentor',
                start: 'closed-status',
                allowAskAi: false,
                steps,
            };
        }

        const steps: TourStep<Ctx>[] = [
            {
                id: 'closed-status',
                phase: 'overview',
                title: 'Applications Are Not Currently Open',
                titleFil: 'Sarado pa ang Applications Ngayon',
                text: 'Hello there! Kuya Xiam here. No admission period is currently open right now, and email opening alerts are not available. Please contact the Registrar’s office for details and check the admissions page again later.',
                textFil: 'Kamusta! Kuya Xiam here. Wala pang open na admission period ngayon at hindi rin available ang email opening alerts. Magtanong sa Registrar office para sa details at mag-check ulit dito later.',
                emotion: 'hi',
                speechMode: 'typewriter',
                target: { dataTour: 'apply-closed-notice' },
                advance: { kind: 'next', destination: done },
            },
        ];

        return {
            id: 'applicant-apply-guide',
            revision: APPLICANT_APPLY_GUIDE_REVISION,
            variant: 'closed-no-alerts',
            title: 'Admission Application Guide',
            domain: 'applicant',
            persona: 'applicant-mentor',
            start: 'closed-status',
            allowAskAi: false,
            steps,
        };
    }

    if (c.programCount < 2) {
        const availabilityCopy =
            c.programCount === 0
                ? 'no admission-offered programs are listed in the preference dropdowns yet'
                : 'only one admission-offered program is listed right now, so a different second choice cannot be selected';
        const availabilityCopyFil =
            c.programCount === 0
                ? 'wala pang naka-list na admission-offered programs sa preference dropdowns'
                : 'isa pa lang ang naka-list na admission-offered program ngayon, kaya hindi pa makapili ng ibang second choice';

        const steps: TourStep<Ctx>[] = [
            {
                id: 'blocked-status',
                phase: 'diagnostic',
                title: 'Submission Is Currently Blocked',
                titleFil: 'Naka-block pa ang Submission Ngayon',
                text: `An admission window is open, but submitting requires two distinct degree program choices and ${availabilityCopy}.`,
                textFil: `Open ang admission window, pero kailangan ng dalawang magkaibang degree program choices para makapag-submit at ${availabilityCopyFil}.`,
                emotion: 'thinking',
                speechMode: 'typewriter',
                target: { dataTour: 'apply-header' },
                advance: {
                    kind: 'next',
                    destination: { kind: 'step', stepId: 'blocked-programs' },
                },
            },
            {
                id: 'blocked-programs',
                phase: 'guidance',
                title: 'Next Step for Program Availability',
                titleFil: 'Next Step para sa Program Availability',
                text: 'Check the Program preferences section below or contact the Registrar’s office for details before attempting to submit.',
                textFil: 'I-check ang Program preferences section sa ibaba o i-contact ang Registrar office para sa details bago subukang mag-submit.',
                emotion: 'talking-presenting',
                speechMode: 'typewriter',
                target: { dataTour: 'apply-program-preferences' },
                advance: { kind: 'next', destination: done },
            },
        ];

        return {
            id: 'applicant-apply-guide',
            revision: APPLICANT_APPLY_GUIDE_REVISION,
            variant: 'open-blocked-programs',
            title: 'Admission Application Guide',
            domain: 'applicant',
            persona: 'applicant-mentor',
            start: 'blocked-status',
            allowAskAi: false,
            steps,
        };
    }

    if (!c.hasPrivacyPolicy) {
        const steps: TourStep<Ctx>[] = [
            {
                id: 'blocked-policy',
                phase: 'diagnostic',
                title: 'Privacy Policy Not Yet Published',
                titleFil: 'Hindi pa Published ang Privacy Policy',
                text: 'The form is displayed, but no published Privacy Policy is currently available on this page. As noted in the Privacy Policy dialog, submission requires a published policy—contact the Registrar’s office before applying.',
                textFil: 'Nakadisplay ang form, pero wala pang published Privacy Policy sa page na ito. Kailangan ng published policy bago makapag-submit—i-contact muna ang Registrar office bago mag-apply.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                target: { dataTour: 'apply-header' },
                advance: { kind: 'next', destination: done },
            },
        ];

        return {
            id: 'applicant-apply-guide',
            revision: APPLICANT_APPLY_GUIDE_REVISION,
            variant: 'open-blocked-policy',
            title: 'Admission Application Guide',
            domain: 'applicant',
            persona: 'applicant-mentor',
            start: 'blocked-policy',
            allowAskAi: false,
            steps,
        };
    }

    const applicantType = normalizeApplicantType(c.applicantType);
    const documentCopy = c.documentUploadsEnabled
        ? c.hasDocumentAvailabilityError
            ? ' Optional document uploads are currently unavailable on this form, but you can still submit your application and present physical Form 138 / TOR documents at the Registrar.'
            : ' You may attach optional document copies in the upload section below, which remain separate from physical Form 138 / TOR verification at the Registrar.'
        : ' Physical Form 138 / TOR documents will still be verified at the Registrar.';
    const documentCopyFil = c.documentUploadsEnabled
        ? c.hasDocumentAvailabilityError
            ? ' Hindi muna available ang optional document uploads sa form na ito, pero pwede ka pa ring mag-submit at magdala ng physical Form 138 / TOR sa Registrar.'
            : ' Pwede kang mag-attach ng optional document copies sa upload section sa ibaba; hiwalay pa rin ito sa physical Form 138 / TOR verification sa Registrar.'
        : ' Ibe-verify pa rin sa Registrar ang physical Form 138 / TOR documents mo.';

    const welcomeText = c.hasConflict
        ? 'Hello there! Kuya Xiam here. This page shows an existing-application notice for your last submitted details. Review the conflict notice and View Details modal before attempting another submission.'
        : 'Hello there! Kuya Xiam here. This is Step 1: Admission application. We will walk through the visible sections on this form—personal details, your academic background, two distinct program choices, and final review before you submit.';
    const welcomeTextFil = c.hasConflict
        ? 'Kamusta! Kuya Xiam here. May lumalabas na existing-application notice para sa huling details na na-submit mo. I-review muna ang conflict notice at View Details modal bago mag-submit ulit.'
        : 'Kamusta! Kuya Xiam here. Ito ang Step 1: Admission application. Dadaanan natin ang mga sections ng form—personal details, academic background, dalawang magkaibang program choices, at final review bago mag-submit.';

    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Welcome to Step 1: Admission Application',
            titleFil: 'Kamusta! Welcome sa Step 1: Admission Application',
            text: welcomeText,
            textFil: welcomeTextFil,
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'apply-header' },
            advance: {
                kind: 'next',
                destination: { kind: 'step', stepId: 'personal-identity' },
            },
        },
        {
            id: 'personal-identity',
            phase: 'concept',
            title: 'Personal & Official Details',
            titleFil: 'Personal at Official Details',
            text: 'Enter your legal name, birthdate (MM-DD-YYYY), sex, and applicant classification (New, Transferee, or ALS passer) just as they appear on your school records. Email is optional. Under Official application details, provide your LRN (if applicable), place of birth, and citizenship; Tagudin is set as your primary campus with an optional alternate campus.',
            textFil: 'Ilagay ang legal name, birthdate (MM-DD-YYYY), sex, at applicant classification (New, Transferee, o ALS passer) base sa school records mo. Optional ang email. Sa Official application details, ilagay ang LRN (kung applicable), place of birth, at citizenship; Tagudin ang primary campus at optional ang alternate campus.',
            emotion: 'searching-phone',
            speechMode: 'typewriter',
            target: { dataTour: 'apply-personal-info' },
            advance: {
                kind: 'next',
                destination: { kind: 'step', stepId: 'academic-background' },
            },
        },
        {
            id: 'academic-background',
            phase: 'workflow',
            title: () => academicBackgroundTitle(applicantType),
            titleFil: () => academicBackgroundTitleFil(applicantType),
            text: () => academicBackgroundText(applicantType),
            textFil: () => academicBackgroundTextFil(applicantType),
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'apply-academic-background' },
            advance: {
                kind: 'next',
                destination: { kind: 'step', stepId: 'degree-preferences' },
            },
        },
        {
            id: 'degree-preferences',
            phase: 'guidance',
            title: 'Choose Two Distinct Program Preferences',
            titleFil: 'Pumili ng Dalawang Magkaibang Program Preferences',
            text: `Choose your First preference and a different Second preference from the offered programs, then complete any optional status declarations.${documentCopy} Review the Privacy Policy, check the certification box, and submit when you are ready. If an Access Key is shown on the confirmation page, keep it private for portal sign-in.`,
            textFil: `Piliin ang First preference at ibang Second preference mula sa offered programs, tapos sagutan ang mga optional status declarations.${documentCopyFil} Basahin ang Privacy Policy, i-check ang certification box, at mag-submit kapag ready na. Kung may Access Key sa confirmation page, itago ito nang private para sa portal sign-in.`,
            emotion: 'celebrating',
            speechMode: 'typewriter',
            target: { dataTour: 'apply-program-preferences' },
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'applicant-apply-guide',
        revision: APPLICANT_APPLY_GUIDE_REVISION,
        variant: `open-${applicantType}`,
        title: 'Admission Application Guide',
        domain: 'applicant',
        persona: 'applicant-mentor',
        start: 'welcome',
        allowAskAi: false,
        steps,
    };
}

export const applicantApplyGuideTour = buildApplicantApplyGuideTour;
