import type { TourDefinition, TourStep } from '../types';

const complete = { kind: 'complete' } as const;

function outcomeGuide(
    id: string,
    title: string,
    steps: readonly TourStep[],
    revision = 2,
): TourDefinition {
    return {
        id,
        revision,
        title: `${title} Guide`,
        domain: 'applicant',
        persona: 'applicant-mentor',
        allowAskAi: false,
        start: steps[0]?.id ?? 'overview',
        steps,
    };
}

export interface ApplicantResultsGuideProps {
    readonly page_state?: string;
    readonly can_download_pdf?: boolean;
}

export function buildApplicantResultsGuide(props: ApplicantResultsGuideProps): TourDefinition {
    const state = props.page_state;
    const canDownload = props.can_download_pdf === true;

    if (state === 'unlocked') {
        return outcomeGuide('page:Applicant/Results', 'My Results', [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Your official result is released',
                titleFil: 'Released na ang Official Result mo',
                text: 'Hello there! Kuya Xiam here. Your released entrance examination result is visible here for your account.',
                textFil: 'Kamusta! Kuya Xiam here. Makikita na rito ang official entrance examination result para sa account mo.',
                emotion: 'hi',
                speechMode: 'typewriter',
                target: { dataTour: 'result-status-banner' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'score-summary' } },
            },
            {
                id: 'score-summary',
                phase: 'concept',
                title: 'Review your aptitude area scores',
                titleFil: 'I-review ang Aptitude Area Scores',
                text: 'This table lists your released aptitude-area scores using the official scale recorded for your examination.',
                textFil: 'Naka-list sa table na ito ang released aptitude-area scores mo gamit ang official scale ng exam.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                target: { dataTour: 'result-score-summary' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'next-steps' } },
            },
            {
                id: 'next-steps',
                phase: 'guidance',
                title: 'Copies and privacy',
                titleFil: 'Kopya at Privacy ng Result',
                text: canDownload
                    ? 'Use the displayed PDF download control above if you need an official copy. Your result stays private to your account.'
                    : 'This page does not currently offer a PDF download. Your released result stays private to your applicant account.',
                textFil: canDownload
                    ? 'Gamitin ang PDF download control sa itaas kung kailangan mo ng official copy. Nananatiling private sa account mo ang result na ito.'
                    : 'Walang PDF download sa page na ito sa ngayon. Nananatiling private sa applicant account mo ang result na ito.',
                emotion: 'talking-presenting',
                speechMode: 'typewriter',
                target: { dataTour: 'result-next-steps' },
                advance: { kind: 'next', destination: complete },
            },
        ]);
    }

    if (state === 'held_f2f') {
        return outcomeGuide('page:Applicant/Results', 'My Results', [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Result prepared for Release Day',
                titleFil: 'Ready na para sa Release Day',
                text: 'Hello there! Kuya Xiam here. Your result is prepared for Release Day, so it is not yet unlocked for online viewing here.',
                textFil: 'Kamusta! Kuya Xiam here. Ready na ang result mo para sa Release Day, kaya hindi pa ito naka-unlock para sa online viewing dito.',
                emotion: 'hi',
                speechMode: 'typewriter',
                target: { dataTour: 'result-held-banner' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'release-rule' } },
            },
            {
                id: 'release-rule',
                phase: 'concept',
                title: 'When online access unlocks',
                titleFil: 'Kailan Mag-u-unlock Online',
                text: 'Online viewing and PDF download unlock here only after your Release Day appointment and Guidance encounter are completed.',
                textFil: 'Mag-u-unlock lang ang online viewing at PDF download pagkatapos ng Release Day appointment at Guidance encounter mo.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'next-steps' } },
            },
            {
                id: 'next-steps',
                phase: 'guidance',
                title: 'Check your Release Day schedule',
                titleFil: 'I-check ang Release Day Schedule',
                text: 'Use View Release Day appointment to check your current date, time, and venue details.',
                textFil: 'Gamitin ang View Release Day appointment para makita ang current date, time, at venue details mo.',
                emotion: 'talking-presenting',
                speechMode: 'typewriter',
                target: { dataTour: 'result-next-steps' },
                advance: { kind: 'next', destination: complete },
            },
        ]);
    }

    if (state === 'preparing_pdf') {
        return outcomeGuide('page:Applicant/Results', 'My Results', [
            {
                id: 'overview',
                phase: 'overview',
                title: 'Official PDF is being prepared',
                titleFil: 'Inihahanda ang Official PDF mo',
                text: 'Hello there! Kuya Xiam here. Your Release Day encounter is complete, and your official result PDF is now being prepared.',
                textFil: 'Kamusta! Kuya Xiam here. Tapos na ang Release Day encounter mo at inihahanda na ang official result PDF mo.',
                emotion: 'hi',
                speechMode: 'typewriter',
                target: { dataTour: 'result-preparing-banner' },
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'processing' } },
            },
            {
                id: 'processing',
                phase: 'concept',
                title: 'Why the download is not shown yet',
                titleFil: 'Bakit Wala pa ang Download Button',
                text: 'PDF generation happens asynchronously after the encounter. Refresh this page shortly to check availability.',
                textFil: 'Sandali lang ang pag-generate ng PDF pagkatapos ng encounter. I-refresh ang page na ito maya-maya para i-check kung ready na.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'next-steps' } },
            },
            {
                id: 'next-steps',
                phase: 'guidance',
                title: 'Return to Home anytime',
                titleFil: 'Pwede kang Bumalik sa Home',
                text: 'Check this page again later or return to Home to follow your remaining admission steps.',
                textFil: 'Balikan ang page na ito later o bumalik sa Home para makita ang iba pang admission steps mo.',
                emotion: 'thumbs-up',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: complete },
            },
        ]);
    }

    const unavailableText = state === 'unavailable'
        ? 'The official PDF is unavailable in the portal. Contact Guidance to confirm your result document.'
        : state === 'not_ready'
            ? 'Your examination results have not been released yet. This page does not show a release date.'
            : state === 'denied'
                ? 'No applicant examination record is linked to this account.'
                : 'Check the current status shown on My Results.';
    const unavailableTextFil = state === 'unavailable'
        ? 'Hindi available sa portal ang official PDF ngayon. I-contact ang Guidance para ma-confirm ang result document mo.'
        : state === 'not_ready'
            ? 'Hindi pa released ang examination results mo. Walang naka-display na release date sa page na ito.'
            : state === 'denied'
                ? 'Walang applicant examination record na naka-link sa account na ito.'
                : 'I-check ang current status na nakalagay sa My Results.';

    return outcomeGuide('page:Applicant/Results', 'My Results', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Check your result status',
            titleFil: 'I-check ang Result Status mo',
            text: unavailableText,
            textFil: unavailableTextFil,
            emotion: 'hi',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface ApplicantReleaseDayGuideProps {
    readonly page_state?: 'ready' | 'empty' | 'denied' | 'no_attempt';
    readonly release_day?: {
        readonly appointment?: { readonly status: 'assigned' | 'consulted' } | null;
        readonly decision?: { readonly state: 'completed' | 'deferred' | 'referred' | 'unrecorded'; readonly recorded_at: string | null };
        readonly follow_ups?: readonly {
            readonly status: 'review_pending' | 'appearance_requested';
            readonly program: string | null;
            readonly office: { readonly id: number; readonly name: string; readonly building: string | null; readonly floor: string | null; readonly coordinates_available: boolean } | null;
            readonly instruction_recorded: boolean;
        }[];
        readonly result?: { readonly available: boolean; readonly review_available: boolean; readonly href: string | null };
        readonly program_choice?: { readonly available: boolean; readonly href: string | null };
    } | null;
}

export function buildApplicantReleaseDayGuide(props: ApplicantReleaseDayGuideProps): TourDefinition {
    const releaseDay = props.release_day;
    if (!releaseDay) {
        return outcomeGuide('page:Applicant/ReleaseDay', 'Release Day', [
            {
                id: 'no-release-day-record',
                phase: 'overview',
                title: 'No Release Day details',
                titleFil: 'Walang Release Day Details',
                text: 'No Release Day details are available for your account on this page right now. This page does not indicate a required visit or additional appointment.',
                textFil: 'Kamusta! Kuya Xiam here. Wala pang Release Day details para sa account mo sa page na ito. Hindi ito nagre-require ng visit o dagdag na appointment.',
                emotion: 'hi',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'check-home' } },
            },
            {
                id: 'check-home',
                phase: 'guidance',
                title: 'Check your current status',
                titleFil: 'I-check ang Current Status mo',
                text: 'Return to Home to review the current status and any available detail links. Result availability and admission clearance remain separate.',
                textFil: 'Bumalik sa Home para makita ang current status at available links. Hiwalay pa rin ang result availability at admission clearance.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: complete },
            },
        ]);
    }

    const followUps = releaseDay.follow_ups ?? [];
    const decisionState = releaseDay.decision?.state ?? 'unrecorded';
    const decisionText = decisionState === 'completed'
        ? 'Your Release Day decision is recorded as complete.'
        : decisionState === 'deferred'
            ? `Your Release Day decision is recorded as deferred.${followUps.length === 0 ? ' No open follow-up is listed, so do not infer a visit or instruction.' : ''}`
            : decisionState === 'referred'
                ? `Your Release Day decision is recorded as referred.${followUps.length === 0 ? ' No open follow-up is listed, so do not infer a visit or instruction.' : ''}`
                : 'No Release Day decision is recorded here.';
    const decisionTextFil = decisionState === 'completed'
        ? 'Naka-record na bilang complete ang Release Day decision mo.'
        : decisionState === 'deferred'
            ? `Naka-record bilang deferred ang Release Day decision mo.${followUps.length === 0 ? ' Walang naka-list na open follow-up, kaya walang required na office visit.' : ''}`
            : decisionState === 'referred'
                ? `Naka-record bilang referred ang Release Day decision mo.${followUps.length === 0 ? ' Walang naka-list na open follow-up, kaya walang required na office visit.' : ''}`
                : 'Wala pang Release Day decision na naka-record dito.';

    const appointmentText = releaseDay.appointment
        ? releaseDay.appointment.status === 'consulted'
            ? 'Appointment details are in the expandable Appointment details section; attendance is recorded.'
            : 'Appointment details are in the expandable Appointment details section.'
        : 'No appointment details are shown.';
    const appointmentTextFil = releaseDay.appointment
        ? releaseDay.appointment.status === 'consulted'
            ? 'Nasa Appointment details section ang appointment info; naka-record na ang attendance mo.'
            : 'Nasa Appointment details section ang appointment info mo.'
        : 'Walang naka-display na appointment details.';

    const requestedAppearances = followUps.filter((item) => item.status === 'appearance_requested');
    const pendingReviews = followUps.filter((item) => item.status === 'review_pending').length;
    const missingOfficeCount = requestedAppearances.filter((item) => item.office === null).length;
    const unlocatedOfficeCount = requestedAppearances.filter((item) => item.office !== null && !item.office.coordinates_available).length;

    const followUpText = followUps.length === 0
        ? 'No current follow-up is listed. Do not infer an office visit or additional appointment.'
        : requestedAppearances.length > 0
            ? `The follow-up list includes ${requestedAppearances.length} requested appearance${requestedAppearances.length === 1 ? '' : 's'}. Use the office details shown; “Find department office” appears only where a map location is configured.${unlocatedOfficeCount > 0 ? ' Some office details have no map pin; use the displayed office information.' : ''}${missingOfficeCount > 0 ? ' One or more office locations are not recorded; contact the department through FAQs & Office Inquiry.' : ''}`
            : 'The follow-up list shows program review in progress. The page does not request an office visit or additional appointment.';
    const followUpTextFil = followUps.length === 0
        ? 'Walang naka-list na current follow-up. Hindi mo kailangang pumunta sa office o mag-book ng extra appointment.'
        : requestedAppearances.length > 0
            ? `May ${requestedAppearances.length} requested appearance sa follow-up list. Gamitin ang office details dito; lalabas lang ang “Find department office” kung may map location.${unlocatedOfficeCount > 0 ? ' May office na walang map pin, kaya sundan lang ang naka-display na office info.' : ''}${missingOfficeCount > 0 ? ' May office location na hindi naka-record; i-contact ang department sa FAQs & Office Inquiry.' : ''}`
            : 'Ipinapakita sa follow-up list na on-going ang program review. Hindi ito humihingi ng office visit o dagdag na appointment.';

    const additionalReviewText = requestedAppearances.length > 0 && pendingReviews > 0
        ? ` ${pendingReviews} program review follow-up${pendingReviews === 1 ? ' is' : 's are'} also listed; those review states do not request a visit.`
        : '';
    const additionalReviewTextFil = requestedAppearances.length > 0 && pendingReviews > 0
        ? ` May ${pendingReviews} program review follow-up din sa list; hindi rin humihingi ng visit ang mga iyon.`
        : '';

    const instructionText = requestedAppearances.length > 0 ? ' No visit time or additional instruction is recorded.' : '';
    const instructionTextFil = requestedAppearances.length > 0 ? ' Walang naka-record na exact visit time o dagdag na instruction.' : '';

    const resultText = releaseDay.result?.review_available && releaseDay.result.href
        ? 'The secondary Results section has a Review My Results link. Result availability and delivery remain separate from the Release Day decision.'
        : releaseDay.result?.available
            ? 'A result is available; use the Results section when its review link is shown.'
            : 'The Results section shows whether result review is currently available. A pending or unavailable result does not change the recorded Release Day decision.';
    const resultTextFil = releaseDay.result?.review_available && releaseDay.result.href
        ? 'May Review My Results link sa Results section. Hiwalay ang result availability at delivery sa Release Day decision.'
        : releaseDay.result?.available
            ? 'May available na result; gamitin ang Results section kapag lumabas ang review link.'
            : 'Makikita sa Results section kung available na ang result review. Ang pending result ay hindi nagbabago ng Release Day decision.';

    const choiceText = releaseDay.program_choice?.available && releaseDay.program_choice.href
        ? 'The optional Your program plans section has a Review program plans link. A plan report does not change the official selection.'
        : 'Your program plans is optional and appears only when its Review program plans link is available.';
    const choiceTextFil = releaseDay.program_choice?.available && releaseDay.program_choice.href
        ? 'May Review program plans link sa optional na Your program plans section. Hindi nagbabago ng official selection ang plan report.'
        : 'Optional lang ang Your program plans at lalabas lang kapag available ang Review program plans link.';

    return outcomeGuide('page:Applicant/ReleaseDay', 'Release Day', [
        {
            id: 'recorded-outcome',
            phase: 'overview',
            title: 'Your Release Day record',
            titleFil: 'Ang Release Day Record mo',
            text: `Hello there! Kuya Xiam here. ${decisionText} ${appointmentText} This decision is separate from result delivery and admission clearance; external enrollment is not tracked here.`,
            textFil: `Kamusta! Kuya Xiam here. ${decisionTextFil} ${appointmentTextFil} Hiwalay ang decision na ito sa result delivery at admission clearance; hindi naka-track dito ang external enrollment.`,
            emotion: 'hi',
            speechMode: 'typewriter',
            ...(props.page_state !== 'empty' ? { target: { dataTour: 'release-day-outcome-heading' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'current-follow-up' } },
        },
        {
            id: 'current-follow-up',
            phase: 'guidance',
            title: 'Review or requested appearance',
            titleFil: 'Review o Requested Appearance',
            text: `${followUpText}${additionalReviewText}${instructionText}`,
            textFil: `${followUpTextFil}${additionalReviewTextFil}${instructionTextFil}`,
            emotion: 'thinking',
            speechMode: 'typewriter',
            ...(followUps.length > 0 ? { target: { dataTour: 'release-day-followups' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'results-and-choice' } },
        },
        {
            id: 'results-and-choice',
            phase: 'workflow',
            title: 'Results and Your program plans',
            titleFil: 'Results at Your program plans',
            text: `${resultText} ${choiceText} Admission clearance is a separate section below.`,
            textFil: `${resultTextFil} ${choiceTextFil} Hiwalay din ang Admission clearance section sa ibaba.`,
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'release-day-next-links' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface ApplicantClearanceGuideProps {
    readonly page_state?: 'no_attempt' | 'ready';
    readonly clearance?: {
        readonly status: 'not_ready' | 'ready' | 'confirmed' | 'revoked';
        readonly requirements: { readonly mandatory_pending_count: number };
        readonly correction_requests: readonly unknown[];
    } | null;
}

export function buildApplicantAdmissionClearanceGuide(props: ApplicantClearanceGuideProps): TourDefinition {
    const clearance = props.clearance;
    if (!clearance) {
        return outcomeGuide('page:Applicant/AdmissionClearance', 'Admission Clearance', [
            {
                id: 'no-application',
                phase: 'overview',
                title: 'No application linked',
                titleFil: 'Walang Application na Naka-link',
                text: 'This account has no application record linked to the clearance page, so there are no current document checks to review here.',
                textFil: 'Kamusta! Kuya Xiam here. Walang application record na naka-link sa clearance page para sa account na ito, kaya walang document checks na mare-review dito.',
                emotion: 'hi',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'find-help' } },
            },
            {
                id: 'find-help',
                phase: 'guidance',
                title: 'Where to go next',
                titleFil: 'Saan Pwede Magpatulong',
                text: 'Use Home to check your current admission status or the visible FAQs & Office Inquiry controls for help. This guide does not create or change an application.',
                textFil: 'Gamitin ang Home para i-check ang current admission status mo o ang FAQs & Office Inquiry kung kailangan ng help. Hindi gumagawa o nagbabago ng application ang guide na ito.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: complete },
            },
        ]);
    }

    const status = clearance.status;
    const pendingCount = clearance.requirements.mandatory_pending_count;
    const statusText = status === 'confirmed'
        ? 'Admission Clearance is confirmed in NEXIAM. This completes NEXIAM admission processing; external enrollment is not tracked here.'
        : status === 'ready'
            ? 'The current prerequisites are ready for Registrar review. The Registrar still needs to confirm clearance.'
            : status === 'revoked'
                ? 'Clearance has been reopened for correction. Review only the current requested items and instructions shown.'
                : 'Clearance is not ready yet. The Registrar will confirm it after the required records and checks are complete.';
    const statusTextFil = status === 'confirmed'
        ? 'Confirmed na ang Admission Clearance mo sa NEXIAM. Ito ang huling step ng NEXIAM admission processing; hindi naka-track dito ang external enrollment.'
        : status === 'ready'
            ? 'Ready na ang current prerequisites para sa Registrar review. Kailangan pa rin itong i-confirm ng Registrar.'
            : status === 'revoked'
                ? 'Binuksan ulit ang clearance para sa correction. I-review lang ang requested items at instructions na nakalagay.'
                : 'Hindi pa ready ang clearance ngayon. Iko-confirm ito ng Registrar kapag kumpleto na ang required records at checks.';

    const requirementsText = clearance.correction_requests.length > 0
        ? 'The page lists current requested document corrections and applicant-safe instructions. Follow only those explicit requests.'
        : pendingCount === 0
            ? 'No mandatory document checks are currently pending. Keep unreviewed documents distinct from a requested correction.'
            : `The page shows ${pendingCount} mandatory document check${pendingCount === 1 ? '' : 's'} still pending. Unreviewed documents do not by themselves request resubmission.`;
    const requirementsTextFil = clearance.correction_requests.length > 0
        ? 'Nakalista rito ang mga requested document corrections at instructions. Sundan lang ang mga explicit requests na iyon.'
        : pendingCount === 0
            ? 'Walang mandatory document checks na pending ngayon. Tandaan na magkaiba ang unreviewed document sa requested correction.'
            : `May ${pendingCount} mandatory document check${pendingCount === 1 ? '' : 's'} pang pending. Ang unreviewed document ay hindi pa nangangahulugang kailangang mag-resubmit.`;

    const nextText = status === 'confirmed'
        ? 'No further clearance action is needed on this page. Any historical sheet issue is shown separately and does not prove external enrollment.'
        : status === 'ready'
            ? 'This ready state is awaiting Registrar confirmation; it is not a completed clearance.'
            : status === 'revoked'
                ? 'If the request does not explain what to provide, use the Registrar support link visible on the page.'
                : 'Review the visible requirement statuses and follow up only when an explicit correction is requested.';
    const nextTextFil = status === 'confirmed'
        ? 'Wala nang kailangang clearance action sa page na ito. Hiwalay na ipinapakita ang historical sheet issue at hindi ito proof ng external enrollment.'
        : status === 'ready'
            ? 'Naghihintay pa ito ng Registrar confirmation; hindi pa ito completed clearance.'
            : status === 'revoked'
                ? 'Kung hindi malinaw kung ano ang ipapasa, gamitin ang Message the Registrar link sa ibaba.'
                : 'I-review ang visible requirement statuses at mag-follow up lang kapag may explicit correction request.';

    return outcomeGuide('page:Applicant/AdmissionClearance', 'Admission Clearance', [
        {
            id: 'clearance-state',
            phase: 'overview',
            title: 'Current clearance state',
            titleFil: 'Current Clearance Status',
            text: `Hello there! Kuya Xiam here. ${statusText}`,
            textFil: `Kamusta! Kuya Xiam here. ${statusTextFil}`,
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'clearance-status-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'documents' } },
        },
        {
            id: 'documents',
            phase: 'concept',
            title: 'Document checks',
            titleFil: 'Mga Document Checks',
            text: requirementsText,
            textFil: requirementsTextFil,
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'clearance-documents' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'what-to-do' } },
        },
        {
            id: 'what-to-do',
            phase: 'guidance',
            title: 'What needs your attention',
            titleFil: 'Ano ang Next Step mo',
            text: nextText,
            textFil: nextTextFil,
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'clearance-help' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface ApplicantExamScoringGuideProps {
    readonly page_state?: 'ready' | 'denied';
    readonly scoring?: {
        readonly status: 'not_started' | 'in_progress' | 'finalized';
        readonly recordings: readonly unknown[];
        readonly finalization: { readonly finalized_at: string | null } | null;
    };
}

export function buildApplicantExamScoringGuide(props: ApplicantExamScoringGuideProps): TourDefinition {
    const scoring = props.scoring;
    if (props.page_state === 'denied' || !scoring) {
        return outcomeGuide('page:Applicant/ExamScoring', 'Exam Scoring Status', [
            {
                id: 'scoring-unavailable',
                phase: 'overview',
                title: 'Scoring details unavailable',
                titleFil: 'Hindi Available ang Scoring Details',
                text: 'No application record is linked to this account, so this page cannot show scoring status or recorded activity.',
                textFil: 'Kamusta! Kuya Xiam here. Walang application record na naka-link sa account na ito, kaya hindi maipapakita ang scoring status o recorded activity.',
                emotion: 'hi',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: { kind: 'step', stepId: 'return-home' } },
            },
            {
                id: 'return-home',
                phase: 'guidance',
                title: 'Return to Home',
                titleFil: 'Bumalik sa Home',
                text: 'Use Home to review the admission status and detail links currently available to your account.',
                textFil: 'Gamitin ang Home para makita ang admission status at detail links na available para sa account mo.',
                emotion: 'thinking',
                speechMode: 'typewriter',
                advance: { kind: 'next', destination: complete },
            },
        ]);
    }

    const statusText = scoring.status === 'finalized'
        ? 'The current scoring status is Finalized.'
        : scoring.status === 'in_progress'
            ? 'The current scoring status is In progress.'
            : 'The current scoring status is Not started.';
    const statusTextFil = scoring.status === 'finalized'
        ? 'Finalized na ang current scoring status.'
        : scoring.status === 'in_progress'
            ? 'In progress na ang current scoring status.'
            : 'Not started pa ang current scoring status.';

    const activityText = scoring.recordings.length > 0
        ? `The page lists ${scoring.recordings.length} recorded scoring entr${scoring.recordings.length === 1 ? 'y' : 'ies'} and shows attribution when recorded.`
        : 'The page shows that no current scoring activity has been recorded.';
    const activityTextFil = scoring.recordings.length > 0
        ? `May ${scoring.recordings.length} recorded scoring entr${scoring.recordings.length === 1 ? 'y' : 'ies'} sa page at makikita kung sino ang nag-record.`
        : 'Wala pang current scoring activity na naka-record sa ngayon.';

    const finalizationText = scoring.finalization !== null
        ? 'A scoring finalization record is shown here. Score details are not displayed on this page.'
        : 'No scoring finalization record is shown yet. This page does not predict when scoring will finish.';
    const finalizationTextFil = scoring.finalization !== null
        ? 'May naka-display nang scoring finalization record dito. Hindi ipinapakita sa page na ito ang mismong score values.'
        : 'Wala pang scoring finalization record sa ngayon. Hindi nagpi-predict ng exact date ang page na ito.';

    return outcomeGuide('page:Applicant/ExamScoring', 'Exam Scoring Status', [
        {
            id: 'processing-status',
            phase: 'overview',
            title: 'Current scoring status',
            titleFil: 'Current Scoring Status',
            text: `Hello there! Kuya Xiam here. ${statusText} This page reports processing status, not score values.`,
            textFil: `Kamusta! Kuya Xiam here. ${statusTextFil} Processing status lang ang ipinapakita rito, hindi score values.`,
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'exam-scoring-status-heading' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'recorded-activity' } },
        },
        {
            id: 'recorded-activity',
            phase: 'concept',
            title: 'Recorded scoring activity',
            titleFil: 'Recorded Scoring Activity',
            text: activityText,
            textFil: activityTextFil,
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: { dataTour: 'exam-scoring-recordings' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'finalization' } },
        },
        {
            id: 'finalization',
            phase: 'guidance',
            title: 'Finalization and results',
            titleFil: 'Finalization at Results',
            text: `${finalizationText} Review My Results from Home only when the result is available there.`,
            textFil: `${finalizationTextFil} I-review ang My Results mula sa Home kapag available na ito roon.`,
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: scoring.finalization !== null
                ? { dataTour: 'exam-scoring-finalization' }
                : { dataTour: 'exam-scoring-footer' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface ApplicantExamDayGuideProps {
    readonly exam_day?: {
        readonly page_state: 'ready' | 'empty' | 'denied';
        readonly session: { readonly code: string; readonly status: string } | null;
        readonly attendance: { readonly outcome: string | null } | null;
    } | null;
}

export function buildApplicantExamDayGuide(props: ApplicantExamDayGuideProps): TourDefinition | undefined {
    const examDay = props.exam_day;
    if (!examDay) return undefined;
    const session = examDay.session;
    const attendance = examDay.attendance;
    const sessionText = examDay.page_state === 'denied'
        ? 'No application record is linked to this account, so session details are unavailable.'
        : examDay.page_state === 'empty'
            ? 'No exam session is assigned here yet. Session information will appear when it is available for your application.'
            : session
                ? 'The exam session section shows its current status and scheduled time facts available to your account.'
                : 'No session details are available yet.';
    const sessionTextFil = examDay.page_state === 'denied'
        ? 'Kamusta! Kuya Xiam here. Walang application record na naka-link sa account na ito, kaya unavailable ang session details.'
        : examDay.page_state === 'empty'
            ? 'Kamusta! Kuya Xiam here. Wala pang naka-assign na exam session dito. Lalabas ang session info kapag available na para sa application mo.'
            : session
                ? 'Kamusta! Kuya Xiam here. Ipinapakita sa exam session section ang current status at scheduled time details para sa account mo.'
                : 'Kamusta! Kuya Xiam here. Wala pang session details na available sa ngayon.';

    const attendanceText = examDay.page_state === 'denied'
        ? 'Attendance details are unavailable because no application record is linked to this account.'
        : attendance
            ? 'An attendance record is shown separately from session timing. Review the recorded outcome and contact staff if it does not match your experience.'
            : 'Attendance has not been recorded on this page. This does not by itself change the session details.';
    const attendanceTextFil = examDay.page_state === 'denied'
        ? 'Hindi available ang attendance details dahil walang application record na naka-link sa account na ito.'
        : attendance
            ? 'Hiwalay na ipinapakita ang attendance record sa session timing. I-check ang recorded outcome at magsabi sa staff kung may hindi tugma.'
            : 'Wala pang naka-record na attendance dito. Hindi nito binabago ang session details mo.';

    const allowSpotlights = examDay.page_state === 'ready' && session?.status !== 'in_progress';
    return outcomeGuide('page:Applicant/ExamDay', 'Exam Day', [
        {
            id: 'session-details',
            phase: 'overview',
            title: 'Exam session details',
            titleFil: 'Exam Session Details',
            text: sessionText,
            textFil: sessionTextFil,
            emotion: 'hi',
            speechMode: 'typewriter',
            target: allowSpotlights && session ? { dataTour: 'exam-day-session-heading' } : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'attendance-record' } },
        },
        {
            id: 'attendance-record',
            phase: 'concept',
            title: 'Attendance is separate',
            titleFil: 'Hiwalay ang Attendance Record',
            text: attendanceText,
            textFil: attendanceTextFil,
            emotion: 'thinking',
            speechMode: 'typewriter',
            target: allowSpotlights ? { dataTour: 'exam-day-attendance' } : null,
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'get-help' } },
        },
        {
            id: 'get-help',
            phase: 'guidance',
            title: 'During an exam',
            titleFil: 'Tulong Habang May Exam',
            text: 'For an urgent issue, speak with Test Administrator staff. Use the visible “Message staff about exam timing” link for a timing question. This guide does not replace active exam instructions.',
            textFil: 'Para sa urgent concern, lumapit agad sa Test Administrator staff. Gamitin ang “Message staff about exam timing” link kung may tanong sa oras. Hindi pinapalitan ng guide na ito ang active exam instructions.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: allowSpotlights ? { dataTour: 'exam-day-help' } : null,
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface ApplicantCorrectionGuideProps {
    readonly page_state?: string;
    readonly mode?: string;
    readonly attempt?: unknown;
}

export function buildApplicantCorrectionGuide(props: ApplicantCorrectionGuideProps): TourDefinition {
    if (props.page_state === 'denied' || props.page_state === 'empty' || props.page_state === 'no_attempt' || !props.attempt) {
        const unavailableText = props.page_state === 'denied'
            ? 'No application correction details are available to this account. This guide cannot identify an application or request.'
            : 'No application correction is available in this view. Check Home for current status; do not infer that an update is required.';
        const unavailableTextFil = props.page_state === 'denied'
            ? 'Kamusta! Kuya Xiam here. Walang application correction details na available para sa account na ito.'
            : 'Kamusta! Kuya Xiam here. Walang application correction sa view na ito. I-check ang Home para sa current status.';
        return outcomeGuide('page:Applicant/Correction', 'Application Correction', [{
            id: 'correction-unavailable',
            phase: 'overview',
            title: 'Correction details unavailable',
            titleFil: 'Hindi Available ang Correction Details',
            text: unavailableText,
            textFil: unavailableTextFil,
            emotion: 'hi',
            speechMode: 'typewriter',
            target: null,
            advance: { kind: 'next', destination: complete },
        }]);
    }

    const isAmend = props.mode === 'amend';
    return outcomeGuide('page:Applicant/Correction', 'Application Correction', [
        {
            id: 'correction-overview',
            phase: 'overview',
            title: isAmend ? 'Update details' : 'Respond to a correction request',
            titleFil: isAmend ? 'I-update ang Details' : 'Mag-respond sa Correction Request',
            text: isAmend
                ? 'Hello there! Kuya Xiam here. This page allows an update while the application is pending. Review the current instructions and change only what you intended.'
                : 'Hello there! Kuya Xiam here. This page is for responding to a Registrar correction request. Follow the instructions shown here before making changes.',
            textFil: isAmend
                ? 'Kamusta! Kuya Xiam here. Pwede kang mag-update ng details dito habang pending pa ang application mo. I-review ang instructions at baguhin lang ang kailangan.'
                : 'Kamusta! Kuya Xiam here. Dito ka magre-respond sa Registrar correction request. Basahin muna ang instructions sa itaas bago baguhin ang fields.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'correction-instructions' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'correction-fields' } },
        },
        {
            id: 'correction-fields',
            phase: 'workflow',
            title: 'Review editable fields',
            titleFil: 'I-check ang Editable Fields',
            text: 'Update only the details that need correction. This guide does not read, enter, or alter any personal information or form inputs.',
            textFil: 'Baguhin lang ang fields na kailangang i-update. Hindi nagbabasa, nagta-type, o nagbabago ng personal info ang guide na ito.',
            emotion: 'searching-paper',
            speechMode: 'typewriter',
            target: { dataTour: 'correction-form-fields' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'correction-submit' } },
        },
        {
            id: 'correction-submit',
            phase: 'guidance',
            title: isAmend ? 'Review before saving' : 'Review before resubmitting',
            titleFil: isAmend ? 'I-review Bago Mag-save' : 'I-review Bago Mag-resubmit',
            text: isAmend
                ? 'Review your entries before saving. Saving updates details but does not itself change the application review outcome.'
                : 'Review the requested changes before resubmitting for review. The guide does not interact with fields, uploads, or submit controls.',
            textFil: isAmend
                ? 'I-review muna ang mga binago bago i-click ang Save details. Ina-update nito ang details pero hindi agad binabago ang review outcome.'
                : 'I-review muna ang requested changes bago mag-resubmit for review. Hindi magki-click ng submit buttons ang guide na ito.',
            emotion: 'thumbs-up',
            speechMode: 'typewriter',
            target: { dataTour: 'correction-actions' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface ApplicantInquiriesIndexGuideProps {
    readonly inquiries?: readonly unknown[];
    readonly destinations?: readonly unknown[];
    readonly urls?: { readonly create?: string | null };
    readonly unavailable?: { readonly available?: boolean } | null;
}

export function buildApplicantInquiriesIndexGuide(props: ApplicantInquiriesIndexGuideProps): TourDefinition {
    const isUnavailable = props.unavailable?.available === false;
    if (isUnavailable) {
        return outcomeGuide('page:Applicant/Inquiries/Index', 'Your Office Inquiries', [{
            id: 'inquiries-unavailable',
            phase: 'overview',
            title: 'Office inquiries unavailable',
            titleFil: 'Hindi Available ang Office Inquiries',
            text: 'Office inquiry information is unavailable for this account. No list or inquiry action is offered in this view.',
            textFil: 'Kamusta! Kuya Xiam here. Hindi available ang office inquiry information para sa account na ito sa ngayon.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: null,
            advance: { kind: 'next', destination: complete },
        }]);
    }

    const inquiries = Array.isArray(props.inquiries) ? props.inquiries : [];
    const canCreate = Boolean(props.urls?.create?.trim()) && Array.isArray(props.destinations) && props.destinations.length > 0;
    const overviewText = inquiries.length > 0
        ? `Hello there! Kuya Xiam here. Your account can see ${inquiries.length} ${inquiries.length === 1 ? 'office inquiry' : 'office inquiries'} in this workspace.`
        : canCreate
            ? 'Hello there! Kuya Xiam here. No office inquiries are listed yet, and you can start a new inquiry for an available office.'
            : 'Hello there! Kuya Xiam here. No office inquiries are listed in this view right now.';
    const overviewTextFil = inquiries.length > 0
        ? `Kamusta! Kuya Xiam here. May ${inquiries.length} ${inquiries.length === 1 ? 'office inquiry' : 'office inquiries'} na nakikita para sa account mo sa workspace na ito.`
        : canCreate
            ? 'Kamusta! Kuya Xiam here. Wala pang naka-list na office inquiries, at pwede kang mag-start ng bagong inquiry para sa available na office.'
            : 'Kamusta! Kuya Xiam here. Wala pang office inquiries na nakalista sa view na ito ngayon.';

    return outcomeGuide('page:Applicant/Inquiries/Index', 'Your Office Inquiries', [
        {
            id: 'inquiries-overview',
            phase: 'overview',
            title: 'Office inquiry workspace',
            titleFil: 'Office Inquiry Workspace',
            text: overviewText,
            textFil: overviewTextFil,
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'inquiries-overview' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'inquiries-list' } },
        },
        {
            id: 'inquiries-list',
            phase: 'workflow',
            title: 'Open or start an inquiry',
            titleFil: 'Magbukas o Gumawa ng Inquiry',
            text: canCreate
                ? 'Select an existing inquiry to check replies, or use New inquiry to draft a question for an available office. Private message content is never highlighted.'
                : 'Select any visible inquiry to check its current status and replies. Private message content is never highlighted.',
            textFil: canCreate
                ? 'Pumili ng existing inquiry para makita ang replies, o gamitin ang New inquiry para mag-draft ng tanong sa available na office. Hindi hina-highlight ng guide ang private messages.'
                : 'Pumili ng visible inquiry para makita ang current status at replies. Hindi hina-highlight ng guide ang private messages.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'inquiries-workspace' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'inquiries-safety' } },
        },
        {
            id: 'inquiries-safety',
            phase: 'guidance',
            title: 'Keep credentials private',
            titleFil: 'Huwag Mag-send ng Credentials',
            text: 'Never send your Access Key or passwords in an inquiry message. Check Home for official application status updates.',
            textFil: 'Huwag mag-send ng Access Key o password sa inquiry message. I-check ang Home para sa official application status updates.',
            emotion: 'thumbs-up',
            speechMode: 'typewriter',
            target: { dataTour: 'inquiries-guidance' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface ApplicantInquiryShowGuideProps {
    readonly initial?: { readonly thread?: { readonly status?: string } } | null;
    readonly unavailable?: { readonly available?: boolean } | null;
}

export function buildApplicantInquiryShowGuide(props: ApplicantInquiryShowGuideProps): TourDefinition {
    const isUnavailable = props.unavailable?.available === false || !props.initial;
    if (isUnavailable) {
        return outcomeGuide('page:Applicant/Inquiries/Show', 'Office Inquiry', [{
            id: 'inquiry-unavailable',
            phase: 'overview',
            title: 'Inquiry unavailable',
            titleFil: 'Hindi Available ang Inquiry',
            text: 'This inquiry is not available in the current view. The guide cannot reveal thread details or infer that a reply is needed.',
            textFil: 'Kamusta! Kuya Xiam here. Hindi available ang inquiry na ito sa current view.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: null,
            advance: { kind: 'next', destination: complete },
        }]);
    }

    return outcomeGuide('page:Applicant/Inquiries/Show', 'Office Inquiry', [
        {
            id: 'inquiry-overview',
            phase: 'overview',
            title: 'Inquiry conversation',
            titleFil: 'Usapan sa Office Inquiry',
            text: 'Hello there! Kuya Xiam here. This page shows the selected office inquiry and its current status.',
            textFil: 'Kamusta! Kuya Xiam here. Makikita rito ang napiling office inquiry at ang current status nito.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'inquiry-overview' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'inquiry-thread' } },
        },
        {
            id: 'inquiry-thread',
            phase: 'workflow',
            title: 'Reading and replying',
            titleFil: 'Pagbasa at Pag-reply',
            text: 'Read messages and send follow-up replies directly inside this conversation workspace. Private message text is never inspected by the guide.',
            textFil: 'Basahin ang messages at mag-send ng follow-up reply dito sa conversation workspace. Hindi binabasa o ini-inspect ng guide ang private messages mo.',
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'inquiry-thread-workspace' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'inquiry-safety' } },
        },
        {
            id: 'inquiry-safety',
            phase: 'guidance',
            title: 'Protect your Access Key',
            titleFil: 'Ingatan ang Access Key mo',
            text: 'Keep your Access Key and personal passwords out of message bodies, and use Back to inquiries when you finish.',
            textFil: 'Huwag ilagay ang Access Key o passwords sa messages, at gamitin ang back link kapag tapos ka na.',
            emotion: 'thumbs-up',
            speechMode: 'typewriter',
            target: { dataTour: 'inquiry-guidance' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface ApplicantMessagesGuideProps {
    readonly groups_available?: string[] | Record<string, boolean>;
    readonly active_group?: string;
    readonly case_selected?: unknown;
    readonly case_snapshot?: unknown;
    readonly initial?: unknown;
    readonly staff_mode?: boolean;
    readonly urls?: { readonly create?: string | null };
    readonly destinations?: readonly unknown[];
}

export function buildApplicantMessagesGuide(props: ApplicantMessagesGuideProps): TourDefinition {
    const groups = props.groups_available;
    const program = Array.isArray(groups) ? groups.includes('program_support') : groups?.program_support === true;
    const offices = Array.isArray(groups) ? groups.includes('offices') : groups?.offices === true;
    const inOffice = props.active_group === 'offices';
    const detail = inOffice ? props.initial != null : Boolean(props.case_selected || props.case_snapshot);
    const canCreate = offices && inOffice && !detail && !props.staff_mode
        && Boolean(props.urls?.create?.trim()) && Array.isArray(props.destinations) && props.destinations.length > 0;

    if (!program && !offices) {
        return outcomeGuide('page:Applicant/AdmissionSupport', 'Messages', [{
            id: 'overview',
            phase: 'overview',
            title: 'Messaging unavailable',
            titleFil: 'Hindi Available ang Messaging',
            text: 'No messaging channels are shown for this account. You can still browse the public FAQs.',
            textFil: 'Kamusta! Kuya Xiam here. Walang messaging channels na available para sa account na ito ngayon. Pwede ka pa ring mag-browse ng public FAQs.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: null,
            advance: { kind: 'next', destination: complete },
        }]);
    }

    const channelText = detail
        ? `Review the selected ${inOffice ? 'inquiry' : 'conversation'} in the list. On a narrow screen, use Back to ${inOffice ? 'inquiries' : 'conversations'} to return to the list.`
        : canCreate
            ? 'Choose an existing office inquiry to see replies, or select New inquiry to start a draft for an available office.'
            : `Select ${inOffice ? 'an inquiry' : 'a conversation'} from the list to read its updates. If the list is empty, there is nothing to open here.`;
    const channelTextFil = detail
        ? `I-review ang napiling ${inOffice ? 'inquiry' : 'conversation'} sa list. Sa mobile screen, gamitin ang Back to ${inOffice ? 'inquiries' : 'conversations'} para bumalik sa list.`
        : canCreate
            ? 'Pumili ng existing office inquiry para makita ang replies, o i-click ang New inquiry para mag-start ng draft sa available na office.'
            : `Pumili ng ${inOffice ? 'inquiry' : 'conversation'} sa list para makita ang updates. Kung empty ang list, wala pang kailangang buksan dito.`;

    return outcomeGuide('page:Applicant/AdmissionSupport', 'Messages', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Find your messages and FAQs',
            titleFil: 'Messages at FAQs mo',
            text: 'Hello there! Kuya Xiam here. Use Messages to check program support conversations or office inquiries, or jump to Browse FAQs and Privacy & access history.',
            textFil: 'Kamusta! Kuya Xiam here. Gamitin ang Messages para i-check ang program support conversations o office inquiries, o buksan ang Browse FAQs at Privacy & access history.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'messages-quick-links' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'channels' } },
        },
        {
            id: 'channels',
            phase: 'workflow',
            title: 'Browse and search threads',
            titleFil: 'Mag-browse at Mag-search ng Threads',
            text: channelText,
            textFil: channelTextFil,
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            target: { dataTour: 'messages-channels' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'safety' } },
        },
        {
            id: 'safety',
            phase: 'guidance',
            title: 'Conversation pane and privacy',
            titleFil: 'Conversation Pane at Privacy',
            text: 'Selected conversations open in this workspace. Never send passwords or your Access Key in any message.',
            textFil: 'Dito magbubukas ang napiling conversation. Huwag kailanman mag-send ng password o Access Key sa kahit anong message.',
            emotion: 'thumbs-up',
            speechMode: 'typewriter',
            target: { dataTour: 'messages-detail-pane' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export interface OpeningAlertGuideProps {
    readonly state?: string;
    readonly purpose?: string;
}

export function buildOpeningAlertGuide(props: OpeningAlertGuideProps): TourDefinition {
    const pageState = props.state ?? 'invalid';
    const hasAction = pageState === 'verify' || pageState === 'unsubscribe' || pageState === 'open';
    const statusText = pageState === 'verify'
        ? 'Hello there! Kuya Xiam here. Review this confirmation notice before deciding whether to activate your one-time opening alert.'
        : pageState === 'unsubscribe'
            ? 'Hello there! Kuya Xiam here. Review this unsubscribe notice before stopping future application-opening emails.'
            : pageState === 'confirmed'
                ? 'Hello there! Kuya Xiam here. Your email is confirmed for one application-opening alert. No further action is needed.'
                : pageState === 'unsubscribed'
                    ? 'Hello there! Kuya Xiam here. Your unsubscribe request is recorded. No further opening alerts will be sent for this signup.'
                    : pageState === 'open'
                        ? 'Hello there! Kuya Xiam here. Applications are currently open and ready when you want to start.'
                        : 'Hello there! Kuya Xiam here. This link may have expired or already been used. Return to admissions to check current options.';
    const statusTextFil = pageState === 'verify'
        ? 'Kamusta! Kuya Xiam here. I-review ang notice na ito bago i-confirm ang one-time opening alert mo.'
        : pageState === 'unsubscribe'
            ? 'Kamusta! Kuya Xiam here. I-review ang notice na ito bago itigil ang application-opening emails.'
            : pageState === 'confirmed'
                ? 'Kamusta! Kuya Xiam here. Confirmed na ang email mo para sa isang application-opening alert. Wala ka nang kailangang gawin.'
                : pageState === 'unsubscribed'
                    ? 'Kamusta! Kuya Xiam here. Naka-record na ang unsubscribe request mo. Hindi na magse-send ng opening alerts.'
                    : pageState === 'open'
                        ? 'Kamusta! Kuya Xiam here. Open na ang applications ngayon kapag ready ka nang mag-apply.'
                        : 'Kamusta! Kuya Xiam here. Posibleng expired o nagamit na ang link na ito. Bumalik sa admissions page para sa current options.';

    const actionText = pageState === 'verify'
        ? 'Select Confirm email only if you want one notification when applications next open.'
        : pageState === 'unsubscribe'
            ? 'Select Unsubscribe only if you want to stop future application-opening emails.'
            : pageState === 'open'
                ? 'Use Continue to the application when you are ready to submit your application.'
                : 'No confirmation button is active in this state.';
    const actionTextFil = pageState === 'verify'
        ? 'I-click ang Confirm email kung gusto mong makatanggap ng isang notice kapag nag-open ulit ang applications.'
        : pageState === 'unsubscribe'
            ? 'I-click ang Unsubscribe kung gusto mong itigil ang future application-opening emails.'
            : pageState === 'open'
                ? 'I-click ang Continue to the application kapag ready ka nang mag-apply.'
                : 'Walang active action button sa state na ito.';

    return outcomeGuide('page:Admission/OpeningAlert', 'Opening Alerts', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Opening alert status',
            titleFil: 'Status ng Opening Alert',
            text: statusText,
            textFil: statusTextFil,
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'opening-alert-status' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'action' } },
        },
        {
            id: 'action',
            phase: 'workflow',
            title: 'Available action',
            titleFil: 'Available na Action',
            text: actionText,
            textFil: actionTextFil,
            emotion: 'talking-presenting',
            speechMode: 'typewriter',
            ...(hasAction ? { target: { dataTour: 'opening-alert-action' } } : {}),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'separation' } },
        },
        {
            id: 'separation',
            phase: 'guidance',
            title: 'Alerts are separate from applying',
            titleFil: 'Hiwalay ang Alerts sa Pag-apply',
            text: 'Confirming or unsubscribing from opening alerts does not submit an application, reserve a slot, or affect any submitted record.',
            textFil: 'Ang pag-confirm o pag-unsubscribe sa opening alerts ay hindi pag-submit ng application, hindi nagre-reserve ng slot, at hindi nakakaapekto sa submitted application.',
            emotion: 'thumbs-up',
            speechMode: 'typewriter',
            target: { dataTour: 'opening-alert-note' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export function buildDocumentReferenceSampleGuide(): TourDefinition {
    return outcomeGuide('page:Admission/DocumentReferenceSample', 'Document Reference Sample', [
        {
            id: 'overview',
            phase: 'overview',
            title: 'Reference sample only',
            titleFil: 'Reference Sample Lang Ito',
            text: 'Hello there! Kuya Xiam here. This page shows a non-personal reference example to help you recognize the expected document layout.',
            textFil: 'Kamusta! Kuya Xiam here. Non-personal reference example ito para makita mo ang tamang layout ng document.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: { dataTour: 'document-sample-overview' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'preview' } },
        },
        {
            id: 'preview',
            phase: 'concept',
            title: 'Check the sample pages',
            titleFil: 'I-check ang Sample Pages',
            text: 'Compare the visible page layout with your physical document. This preview is never an applicant submission or proof of verification.',
            textFil: 'I-compare ang layout dito sa physical document mo. Hindi ito applicant submission at hindi rin proof ng verification.',
            emotion: 'searching-paper',
            speechMode: 'typewriter',
            target: { dataTour: 'document-sample-preview' },
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'back' } },
        },
        {
            id: 'back',
            phase: 'guidance',
            title: 'Return when ready',
            titleFil: 'Bumalik Kapag Ready na',
            text: 'Use Back to return to your previous page once you have checked the sample format.',
            textFil: 'Gamitin ang Back button para bumalik sa previous page kapag tapos mo nang tingnan ang sample.',
            emotion: 'thumbs-up',
            speechMode: 'typewriter',
            target: { dataTour: 'document-sample-back' },
            advance: { kind: 'next', destination: complete },
        },
    ]);
}

export const APPLICANT_OUTCOME_GUIDE_KEYS = [
    'page:Applicant/Results',
    'page:Applicant/ReleaseDay',
    'page:Applicant/AdmissionClearance',
    'page:Applicant/ExamScoring',
    'page:Applicant/ExamDay',
    'page:Applicant/Correction',
    'page:Applicant/Inquiries/Index',
    'page:Applicant/Inquiries/Show',
    'page:Applicant/AdmissionSupport',
    'page:Admission/OpeningAlert',
    'page:Admission/DocumentReferenceSample',
] as const;
