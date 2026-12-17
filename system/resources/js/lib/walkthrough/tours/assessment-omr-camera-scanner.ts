import type {
    OmrScannerContext,
    TourDefinition,
    TourDestination,
    TourStep,
} from '../types';

type Ctx = OmrScannerContext;

const done: TourDestination = { kind: 'complete' };

export function buildOmrScannerTour(c?: Readonly<Ctx>): TourDefinition<Ctx> {
    const isCameraOrTaskGuarded = Boolean(
        c?.isBlocked
        || c?.hasPendingCapture
        || c?.cameraState === 'starting'
        || c?.cameraState === 'unavailable',
    );
    const safeTarget = (dataTour: string) => (ctx?: Readonly<Ctx>) => {
        if (
            ctx
            && (ctx.isBlocked
                || ctx.hasPendingCapture
                || ctx.cameraState === 'starting'
                || ctx.cameraState === 'unavailable')
        ) {
            return null;
        }
        return isCameraOrTaskGuarded
            ? null
            : { dataTour, scopeKey: 'assessment-omr-camera-scanner' };
    };

    const steps: TourStep<Ctx>[] = [
        {
            id: 'welcome',
            phase: 'overview',
            title: 'Welcome to Step 4: Scoring & OMR Scanner',
            titleFil: 'Kamusta! Welcome sa Step 4: OMR Scanner',
            text: 'Welcome to the Answer Sheet Scanning Station! Physical answer sheets collected from completed exam rooms in Step 3 arrive here for optical mark recognition, QR provenance verification, and score extraction.',
            textFil: 'Welcome sa Answer Sheet Scanning Station! Dito ini-scan ang physical answer sheets mula sa completed exam rooms para sa OMR reading, QR verification, at score extraction.',
            emotion: 'hi',
            speechMode: 'typewriter',
            target: safeTarget('omr-scanner-guidance'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'vision-concept' } },
        },
        {
            id: 'vision-concept',
            phase: 'concept',
            title: 'Optical Scanning & QR Provenance Verification',
            titleFil: 'Capture & QR Provenance Check',
            text: 'Use the capture panel to upload an image or scan via webcam or paired phone camera. Ensure the sheet is well-lit and aligned so QR provenance matches an eligible attendance record.',
            textFil: 'Gamitin ang capture panel para mag-upload ng image o mag-scan gamit ang webcam o paired phone camera. Siguraduhing maliwanag at maayos ang kuha para ma-match ang QR sa roster.',
            emotion: 'searching-paper',
            speechMode: 'typewriter',
            target: safeTarget('omr-scanner-capture'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'capture-workflow' } },
        },
        {
            id: 'capture-workflow',
            phase: 'workflow',
            title: 'Operating Capture & Roster Verification',
            titleFil: 'Scans Queue & Review Status',
            text: 'Track uploaded and captured sheets in the queue panel. NEXIAM grades mark density against the approved Test Kit rubric; review flagged items before confirming any score record.',
            textFil: 'I-track ang captured sheets sa queue panel. Kapag na-process na, i-review muna ang flagged bubbles o recovery prompts bago i-confirm ang scores.',
            emotion: 'searching-paper',
            speechMode: 'typewriter',
            target: safeTarget('omr-scanner-capture-status'),
            advance: { kind: 'next', destination: { kind: 'step', stepId: 'guidance' } },
        },
        {
            id: 'guidance',
            phase: 'guidance',
            title: 'Handling Fallbacks & Step 5 Handoff',
            titleFil: 'Fallbacks & Handoff sa Step 5',
            text: 'If a QR code is damaged or unreadable, authorized staff can verify the printed Display Code or manual applicant confirmation fallback. Finalized scores feed directly into Step 5: Release Scheduling!',
            textFil: 'Kapag sira o hindi mabasa ang QR code, pwede ang Display Code o manual applicant confirmation kung allowed. Ang finalized scores ay tutuloy sa Step 5: Release Scheduling!',
            emotion: 'celebrating',
            speechMode: 'typewriter',
            advance: { kind: 'next', destination: done },
        },
    ];

    return {
        id: 'assessment-omr-camera-scanner',
        revision: 3,
        title: 'OMR Camera Scanner Operations Guide',
        domain: 'examinations',
        persona: 'exam-administrator-guide',
        start: 'welcome',
        steps,
    };
}

export const omrScannerTour = buildOmrScannerTour;
export const assessmentOmrCameraScannerTour = buildOmrScannerTour;
