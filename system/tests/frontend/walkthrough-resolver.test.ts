import { getTour } from '../../resources/js/lib/walkthrough/tours';
import { describe, expect, it } from 'vitest';
import { resolveStepEmotion, resolveTour } from '../../resources/js/lib/walkthrough/resolver';
import { PHASE_DEFAULT_EMOTIONS, type TourDefinition } from '../../resources/js/lib/walkthrough/types';
import { buildAdmissionSupportTour } from '../../resources/js/lib/walkthrough/tours/admission-support';
import { buildOmrScannerTour } from '../../resources/js/lib/walkthrough/tours/assessment-omr-camera-scanner';
import { buildApplicantAccessKeySafetyTour } from '../../resources/js/lib/walkthrough/tours/applicant-access-key-safety';
import { buildApplicantApplyTourContext } from '../../resources/js/lib/walkthrough/tours/applicant-apply-guide';

import { buildSetupReadinessTour } from '../../resources/js/lib/walkthrough/tours/setup-readiness-hub';

describe('Setup readiness walkthrough', () => {
    const context = {
        entityKey: 'setup-readiness',
        safetyKey: 'current',
        freshness: 'current' as const,
        overallPercent: 50,
        passedCount: 2,
        totalCount: 4,
        isFullyReady: false,
        hasCriticalBlockers: true,
        criticalBlockerCount: 1,
        firstFailingCategoryTitle: 'Exam rooms',
        firstFailingCategoryDestination: '/setup/rooms',
        groupsCount: 2,
    };

    it('uses the rendered singleton summary and state-aware diagnostics guidance', () => {
        const tour = buildSetupReadinessTour(context);
        const joined = tour.steps.map((step) => step.text).join(' ');

        expect(tour.steps.find((step) => step.id === 'readiness-summary')?.target)
            .toEqual({ dataTour: 'setup-readiness-overview' });
        expect(tour.steps.find((step) => step.id === 'diagnostics')?.target).toBeUndefined();
        expect(joined).toContain('2 of 4');
        expect(joined).toContain('Exam rooms');
        expect(joined).toContain('View diagnostics');
        expect(joined).not.toMatch(/100% readiness|complete confidence|fully calibrated/i);
    });

    it('describes zero-check and fully-ready states without implying authorization', () => {
        const empty = buildSetupReadinessTour({ ...context, totalCount: 0, passedCount: 0, isFullyReady: false });
        const ready = buildSetupReadinessTour({ ...context, passedCount: 4, totalCount: 4, isFullyReady: true });

        expect(empty.steps.map((step) => step.text).join(' ')).toContain('No readiness checks');
        expect(ready.steps.map((step) => step.text).join(' ')).toContain('All 4 checks');
        expect(ready.steps.map((step) => step.text).join(' ')).toContain('not a guarantee');
    });

    it('uses truthful text-only guidance when context is unavailable', () => {
        const tour = buildSetupReadinessTour();

        expect(tour.steps.filter((step) => step.target).map((step) => step.target))
            .toEqual([{ dataTour: 'setup-readiness-overview' }]);
        expect(tour.steps.map((step) => step.text).join(' ')).toContain('checks currently available');
    });
});

describe('Walkthrough Hierarchical Emotion Resolver', () => {
    it('prioritizes explicit step emotion over phase defaults', () => {
        const emotion = resolveStepEmotion('star-eyes', 'concept');
        expect(emotion).toBe('star-eyes');
    });

    it('falls back to phase defaults when step emotion is omitted', () => {
        expect(resolveStepEmotion(undefined, 'concept')).toBe('thinking');
        expect(resolveStepEmotion(undefined, 'workflow')).toBe('talking-presenting');
        expect(resolveStepEmotion(undefined, 'overview')).toBe('hi');
        expect(resolveStepEmotion(undefined, 'guidance')).toBe('thumbs-up');
        expect(resolveStepEmotion(undefined, 'milestone')).toBe('celebrating');
        expect(resolveStepEmotion(undefined, 'diagnostic')).toBe('shock');
        expect(resolveStepEmotion(undefined, 'recovery')).toBe('sad');
    });

    it('falls back to idle for unknown phase without emotion', () => {
        expect(resolveStepEmotion(undefined, undefined)).toBe('idle');
    });

    it('resolves admission support tour with domain-matched staging', () => {
        const tour = resolveTour(buildAdmissionSupportTour());
        const emotions = tour.steps.map((s) => s.emotion);

        expect(emotions).toContain('hi');
        expect(emotions).toContain('thinking');
        expect(emotions).toContain('talking-presenting');
        expect(emotions).toContain('celebrating');
    });

    it('resolves OMR scanner tour with searching-paper physical pose', () => {
        const tour = resolveTour(buildOmrScannerTour());
        const emotions = tour.steps.map((s) => s.emotion);

        expect(emotions).toContain('searching-paper');
    });

    it('resolves applicant access key tour with searching-phone physical pose', () => {
        const tour = resolveTour(buildApplicantAccessKeySafetyTour());
        const emotions = tour.steps.map((s) => s.emotion);

        expect(emotions).toContain('searching-phone');
    });

    it('resolves applicant apply guide tour with truthful untargeted steps when context is missing', () => {
        const tour = getTour('applicant-apply-guide');
        expect(tour).not.toBeNull();
        expect(tour!.revision).toBe(2);
        expect(tour!.variant).toBe('unknown');
        expect(tour!.steps.map((s) => s.id)).toEqual(['apply-overview', 'apply-expectations']);
        expect(tour!.steps.every((s) => s.target === null)).toBe(true);
    });

    it('resolves applicant apply guide tour for open form without a grade collection step or 3rd preference', () => {
        const ctx = buildApplicantApplyTourContext({
            page_state: 'ready',
            cycle: { id: 1, name: 'AY 2026' },
            window: { id: 2, name: 'Regular' },
            programs: [{ code: 'BSIT' }, { code: 'BSCS' }],
            privacy_policy: { id: 1, revision_id: 1, digest: 'a'.repeat(64) },
        });
        const tour = getTour('applicant-apply-guide', ctx);
        expect(tour).not.toBeNull();
        expect(tour!.steps.map((s) => s.id)).toEqual([
            'welcome',
            'personal-identity',
            'academic-background',
            'degree-preferences',
        ]);
        const joined = tour!.steps.map((s) => `${s.title} ${s.text}`).join(' ');
        expect(joined).toMatch(/two distinct|First preference.*Second preference/i);
        expect(joined).not.toMatch(/3rd|three/i);
    });

    it('resolves applicant consultation tour with advising workflow steps', () => {
        const tour = getTour('applicant-consultation');
        expect(tour).not.toBeNull();
        expect(tour!.steps.map((s) => s.id)).toEqual(['welcome', 'schedule-concept', 'preparation-concept']);
    });

});
