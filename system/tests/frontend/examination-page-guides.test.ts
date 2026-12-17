import { readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';
import { PAGE_GUIDE_COVERAGE, resolvePageGuide, getPageGuideCoverage } from '../../resources/js/lib/walkthrough/page-guides';
import { resolveTour } from '../../resources/js/lib/walkthrough/resolver';

const pageSource = (name: string) => readFileSync(
    new URL(`../../resources/js/Pages/Examination/${name}.svelte`, import.meta.url),
    'utf8',
);

function guideCopy(component: string, path: string, props: unknown): string {
    const definition = resolvePageGuide(component, path, props)!;
    return resolveTour(definition, {}).steps.map((step) => `${step.title} ${step.text}`).join(' ');
}

describe('staff examination page guides', () => {
    it('reflects actual session status and does not claim a publish action is available', () => {
        const copy = guideCopy('Examination/Show', '/exams/sessions/44', {
            session: { id: 44, code: 'EX-44', status: 'completed' },
            assigned_applicants: [{ id: 8 }],
            is_publishable: false,
            publish_block_reason: 'Session has ended',
        });

        expect(copy).toContain('completed');
        expect(copy).toContain('1 assigned');
        expect(copy).not.toMatch(/publish.*schedule|opens.*seats/i);
    });

    it('uses the current session-list projection in the shared page guide', () => {
        const definition = resolvePageGuide('Examination/Index', '/exams/sessions', {}, {
            entityKey: 'exam-sessions-hub',
            safetyKey: 'ready:4:1:2:0:1',
            freshness: 'current',
            pageState: 'ready',
            sessionsCount: 4,
            draftCount: 1,
            publishedCount: 2,
            openReservationCount: 1,
            staffOnlyCount: 1,
            selectedSessionsCount: 2,
            totalCapacity: 40,
            totalAssigned: 21,
        });
        const copy = resolveTour(definition!, {}).steps.map((step) => step.text).join(' ');

        expect(copy).toContain('4 sessions');
        expect(copy).toContain('21 assigned applicants');
        expect(copy).toContain('2 sessions selected');
        expect(copy).not.toMatch(/strictly enforces|automatically distribute|opens the seats/i);
    });

    it('dynamically notes pre-acceptance scheduling when the selected cycle opts out of acceptance gating', () => {
        const copy = guideCopy('Examination/Index', '/exams/sessions', {
            page_state: 'ready',
            selected_cycle_id: 7,
            cycles: [{ id: 7, is_active: true, exam_scheduling_requires_acceptance: false }],
            sessions: [{ status: 'draft', booking_mode: 'staff_only', capacity: 20, assigned_count: 3 }],
        });

        expect(copy).toContain('eligible pending applicants');
        expect(copy).toContain('Auto Distribute');
        expect(copy).toContain('date, time, and room hidden');
    });

    it('describes waitlist counts and readiness from the current server projection', () => {
        const copy = guideCopy('Examination/Waitlist', '/exams/sessions/waitlist', {
            waitlist: {
                readiness: 'not_ready',
                applicants: { data: [{ attempt_id: 4 }, { attempt_id: 5 }], total: 7 },
                counts: { ready: 2, not_ready: 5 },
                filters: { pool_blocker: 'registrar', pool_program: 'BIO' },
            },
            can_manage: false,
        });

        expect(copy).toContain('7');
        expect(copy).toContain('Not Yet Ready');
        expect(copy).toContain('registrar');
        expect(copy).not.toMatch(/assign now|automatically assign/i);
    });

    it('uses only current setup inputs on bulk create and avoids claiming sessions were created', () => {
        const copy = guideCopy('Examination/BulkCreate', '/exams/sessions/bulk-create', {
            cycles: [{ id: 1 }, { id: 2 }],
            rooms: [{ id: 1 }, { id: 2 }, { id: 3 }],
            test_kits: [{ id: 1, status: 'active' }],
            default_cycle_id: 2,
        });

        expect(copy).toContain('2 academic cycles');
        expect(copy).toContain('3 rooms');
        expect(copy).toContain('1 Test Kit');
        expect(copy).toMatch(/review.*preview|before.*create/i);
        expect(copy).not.toMatch(/batch was created|sessions are published|applicants assigned/i);
    });

    it.each([
        ['Examination/Index', 'Index'],
        ['Examination/Show', 'Show'],
        ['Examination/Waitlist', 'Waitlist'],
        ['Examination/BulkCreate', 'BulkCreate'],
    ])('exposes manual replay beside the %s heading', (component, page) => {
        const source = pageSource(page);
        expect(source).toMatch(/<PageHeaderBar[\s\S]*?tourKey=/);
        if (component === 'Examination/Show') {
            expect(source).toContain('event.target.closest(\'button[aria-label="Xiam Guide & Tour"]\')');
        }
        const paths: Record<string, string> = {
            'Examination/Index': '/exams/sessions',
            'Examination/Show': '/exams/sessions/44',
            'Examination/Waitlist': '/exams/sessions/waitlist',
            'Examination/BulkCreate': '/exams/sessions/bulk-create',
        };
        expect(getPageGuideCoverage(component, paths[component])?.status).toBe('covered');
    });
    it('records canonical routes for direct assessment, score entry, camera sensor, and consultation waitlist', () => {
        const expectedRoutes: Record<string, readonly string[]> = {
            'Examination/DirectAssessment/Create': ['/exams/direct-assessment'],
            'Assessment/GradingScoreInput': [
                '/grading/sessions/{gradingSession}/attempts/{attempt}',
                '/scoring/sessions/{examSession}/attempts/{attempt}',
            ],
            'Assessment/Omr/CameraSensor': ['/grading/omr/sensor'],
            'Consultation/Waitlist': ['/consultation/sessions/waitlist'],
        };

        for (const [component, routes] of Object.entries(expectedRoutes)) {
            const entries = PAGE_GUIDE_COVERAGE.filter((entry) => entry.componentName === component);

            expect(entries).toHaveLength(1);
            expect(entries[0]?.routePatterns).toEqual(routes);
        }
    });
});
