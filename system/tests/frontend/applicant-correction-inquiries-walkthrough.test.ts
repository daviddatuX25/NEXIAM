import { describe, expect, it } from 'vitest';
import { getPageGuideCoverage, resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';
import { resolveTour } from '../../resources/js/lib/walkthrough/resolver';

const cases = [
    {
        component: 'Applicant/Correction',
        url: '/applicant/applications/attempt-42/correct',
        route: '/applicant/applications/{attempt}/correct',
        props: { page_state: 'ready', mode: 'resubmit', attempt: { id: 42 } },
        id: 'page:Applicant/Correction',
    },
    {
        component: 'Applicant/Inquiries/Index',
        url: '/applicant/inquiries',
        route: '/applicant/inquiries',
        props: { inquiries: [], destinations: [], unavailable: { available: false }, urls: { create: null } },
        id: 'page:Applicant/Inquiries/Index',
    },
    {
        component: 'Applicant/Inquiries/Show',
        url: '/applicant/inquiries/17',
        route: '/applicant/inquiries/{inquiry}',
        props: { initial: { thread: { status: 'open' } } },
        id: 'page:Applicant/Inquiries/Show',
    },
] as const;

describe('Applicant correction and inquiry walkthroughs', () => {
    it.each(cases)('matches $component route metadata and starts at a valid first step', ({ component, url, route, props, id }) => {
        expect(getPageGuideCoverage(component, url)?.routePatterns).toContain(route);
        expect(getPageGuideCoverage(component, url)?.tourKey).toBe(id);

        const definition = resolvePageGuide(component, url, props);
        expect(definition?.id).toBe(id);
        const resolved = resolveTour(definition!, {});
        expect(resolved.steps[0]?.id).toBe(definition?.start);
        expect(resolved.steps[0]?.advance).toBeDefined();
        expect(resolved.steps.every((step) => Boolean(step.titleFil && step.textFil))).toBe(true);
        if (component === 'Applicant/Inquiries/Index' && props.unavailable?.available === false) {
            expect(resolved.steps.every((step) => step.target === null)).toBe(true);
        } else {
            expect(resolved.steps.length).toBeGreaterThanOrEqual(3);
            expect(resolved.steps.every((step) => step.target !== null)).toBe(true);
        }
    });

    it('keeps correction and inquiry manual replay text-only with safe unavailable states', () => {
        const correction = resolvePageGuide('Applicant/Correction', '/applicant/applications/42/correct', {
            page_state: 'denied', attempt: null,
        })!;
        const emptyInquiries = resolvePageGuide('Applicant/Inquiries/Index', '/applicant/inquiries', {
            inquiries: [], destinations: [], urls: { create: null },
        })!;
        const unavailableInquiry = resolvePageGuide('Applicant/Inquiries/Show', '/applicant/inquiries/17', {
            initial: null, unavailable: { available: false },
        })!;
        for (const definition of [correction, unavailableInquiry]) {
            const tour = resolveTour(definition, {});
            expect(tour.steps[0]?.id).toBe(definition.start);
            expect(tour.steps.every((step) => step.target === null)).toBe(true);
            expect(tour.steps.map((step) => step.text).join(' ')).not.toMatch(/private-id|confidential body|attempt-42|test@example/i);
        }
        const emptyTour = resolveTour(emptyInquiries, {});
        expect(emptyTour.steps.length).toBeGreaterThanOrEqual(3);
        expect(emptyTour.steps.every((step) => Boolean(step.titleFil && step.textFil))).toBe(true);
        expect(emptyTour.steps.map((step) => step.text).join(' ')).not.toMatch(/private-id|confidential body|attempt-42|test@example/i);
    });

    it('distinguishes amendment from requested correction without exposing field values or upload secrets', () => {
        const amendment = resolveTour(resolvePageGuide('Applicant/Correction', '/applicant/applications/42/correct', {
            page_state: 'ready', mode: 'amend', attempt: { id: 42 },
        })!, {});
        const correction = resolveTour(resolvePageGuide('Applicant/Correction', '/applicant/applications/42/correct', {
            page_state: 'ready', mode: 'resubmit', attempt: { id: 42 },
        })!, {});

        expect(amendment.steps).toHaveLength(3);
        expect(correction.steps).toHaveLength(3);
        expect(amendment.steps[0]?.text).toContain('pending');
        expect(amendment.steps[2]?.text).toContain('saving');
        expect(correction.steps[0]?.text).toContain('Registrar correction request');
        expect(correction.steps[2]?.text).toContain('resubmitting');
        expect(
            [...amendment.steps, ...correction.steps].every(
                (step) => Boolean(step.target?.dataTour && step.target.dataTour.startsWith('correction-')),
            ),
        ).toBe(true);
    });

    it('keeps Exam Day help text-only and deferred during an active exam session', () => {
        const coverage = getPageGuideCoverage('Applicant/ExamDay', '/applicant/exam-day');
        const guide = resolvePageGuide('Applicant/ExamDay', '/applicant/exam-day', {
            exam_day: {
                page_state: 'ready',
                session: { code: 'PRIVATE-SESSION-CODE', status: 'in_progress' },
                attendance: null,
            },
        })!;
        const resolved = resolveTour(guide, {});

        expect(coverage?.status).toBe('deferred');
        expect(resolved.steps[0]?.id).toBe(guide.start);
        expect(resolved.steps.every((step) => step.target === null)).toBe(true);
        expect(resolved.steps.map((step) => step.text).join(' ')).not.toContain('PRIVATE-SESSION-CODE');
    });
});
