import { describe, expect, it } from 'vitest';
import { resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';

describe('dynamic exam-scheduling walkthrough guides', () => {
    it('adapts Applicant/Schedule guidance between acceptance-gated and opt-in pending states', () => {
        const gated = resolvePageGuide('Applicant/Schedule', '/applicant/schedule', {
            page_state: 'pending_acceptance',
            attempt: { id: 10, status: 'pending', exam_scheduling_requires_acceptance: true },
            scheduling_policy: { requires_acceptance: true, can_schedule_while_pending: false },
        });
        expect(gated?.steps.map((s) => s.text).join(' ')).toContain(
            'requires Registrar acceptance before exam scheduling opens',
        );

        const optInOpen = resolvePageGuide('Applicant/Schedule', '/applicant/schedule', {
            page_state: 'calendar_open',
            attempt: { id: 11, status: 'pending', exam_scheduling_requires_acceptance: false },
            calendar_days: [{ date: '2026-11-25', slots: [{ id: 1, full: false, remaining: 4 }] }],
            scheduling_policy: { requires_acceptance: false, can_schedule_while_pending: true },
        });
        const optInOpenText = optInOpen?.steps.map((s) => s.text).join(' ') ?? '';
        expect(optInOpenText).toContain('while Registrar document verification continues');
        expect(optInOpenText).toContain('does not mark your application accepted');

        const optInDraft = resolvePageGuide('Applicant/Schedule', '/applicant/schedule', {
            page_state: 'assigned_tentative',
            attempt: { id: 12, status: 'pending', exam_scheduling_requires_acceptance: false },
            assignment: { source: 'staff_assigned', authorized_without_acceptance: true, session: { published: false } },
        });
        expect(optInDraft?.steps.map((s) => s.text).join(' ')).toContain(
            'Exact date, time, and room details stay hidden until Guidance publishes',
        );

        const optInPublished = resolvePageGuide('Applicant/Schedule', '/applicant/schedule', {
            page_state: 'assigned_published',
            attempt: { id: 12, status: 'pending', exam_scheduling_requires_acceptance: false },
            assignment: {
                source: 'staff_assigned',
                authorized_without_acceptance: true,
                session: { date: '2026-11-28', start_time: '08:00', end_time: '11:00', room: 'RM-101', published: true },
            },
            scheduling_policy: { requires_acceptance: false, can_schedule_while_pending: true, continuing_opt_in_sitting: true },
        });
        expect(optInPublished?.steps.map((s) => s.text).join(' ')).toContain(
            'Form 1b permit download',
        );
    });

    it('adapts Applicant/MyApplication guidance when opt-in scheduling is active', () => {
        const optInApp = resolvePageGuide('Applicant/MyApplication', '/applicant/applications/12', {
            application: {
                status: 'pending',
                needs_correction: false,
                exam_scheduling_requires_acceptance: false,
                preferences: ['BSIT'],
            },
            document_checklist: null,
        });
        expect(optInApp?.steps.at(-1)?.text).toContain(
            'allows exam scheduling before Registrar acceptance finishes',
        );
    });
});
