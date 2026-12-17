// @vitest-environment jsdom

import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { cleanup, render } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', async (importOriginal) => ({
    ...await importOriginal<Record<string, unknown>>(),
    usePage: () => ({ props: { errors: {}, flash: {}, institution: {} }, url: '/applicant/results' }),
    router: { post: vi.fn(), get: vi.fn() },
    Link: (anchor: unknown, { children }: { children?: (anchor: unknown) => void }) => children?.(anchor),
}));
vi.mock('@/Pages/Applicant/ApplicantLayout.svelte', () => ({
    default: (anchor: unknown, { children }: { children?: (anchor: unknown) => void }) => children?.(anchor),
}));
vi.mock('@/Components/kit/Walkthrough/TourTriggerGlyph.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/Walkthrough/XiamNpcDialog.svelte', () => ({ default: () => null }));

import Results from '../../resources/js/Pages/Applicant/Results.svelte';
import AdmissionClearance from '../../resources/js/Pages/Applicant/AdmissionClearance.svelte';
import ExamScoring from '../../resources/js/Pages/Applicant/ExamScoring.svelte';
import ReleaseDay from '../../resources/js/Pages/Applicant/ReleaseDay.svelte';
import ExamDay from '../../resources/js/Pages/Applicant/ExamDay.svelte';
import ReleaseSchedule from '../../resources/js/Pages/Applicant/ReleaseSchedule.svelte';
import { resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';
import { resolveTour } from '../../resources/js/lib/walkthrough/resolver';
import { resolveApplicantAccessHistoryGuide } from '../../resources/js/lib/walkthrough/tours/applicant-access-history';

afterEach(() => {
    cleanup();
});

describe('Applicant Portal full-section spotlights & anchors', () => {
    it('spotlights whole section containers on Results instead of Card.Title headings', () => {
        const { container } = render(Results, {
            props: {
                page_state: 'unlocked',
                attempt: 'SYN-2026-001',
                can_download_pdf: true,
                score_profile: [{ area_name: 'Verbal', score: 85, available: true, scale: 'raw' }],
                release: { mode: 'online', release_day_copy: false },
            },
        });
        const card = container.querySelector('[data-xiam-surface="page:Applicant/Results"] [data-tour="result-status-heading"][data-tour-spotlight]');
        expect(card).not.toBeNull();
        expect(['DIV', 'SECTION']).toContain(card?.tagName);
        expect(card?.querySelector('table')).not.toBeNull();
    });

    it('spotlights whole section cards on AdmissionClearance and targets clearance sections in its guide', () => {
        const { container } = render(AdmissionClearance, {
            props: {
                page_state: 'ready',
                clearance: {
                    status: 'ready',
                    latest_receipt: null,
                    requirements: { mandatory_pending_count: 1, items: [] },
                    correction_requests: [],
                },
            },
        });
        const statusCard = container.querySelector('[data-tour="clearance-status-heading"][data-tour-spotlight]');
        const docsCard = container.querySelector('[data-tour="clearance-documents"][data-tour-spotlight]');
        expect(statusCard).not.toBeNull();
        expect(statusCard?.tagName).not.toBe('H2');
        expect(docsCard).not.toBeNull();

        const guide = resolvePageGuide('Applicant/AdmissionClearance', '/applicant/admission-clearance', {
            page_state: 'ready',
            clearance: {
                status: 'ready',
                latest_receipt: null,
                requirements: { mandatory_pending_count: 1 },
                correction_requests: [],
            },
        })!;
        expect(guide.steps.flatMap((s) => s.target?.dataTour ?? [])).toEqual([
            'clearance-status-heading',
            'clearance-documents',
            'clearance-help',
        ]);
    });

    it('spotlights whole section containers on ExamScoring across all 3 sections', () => {
        const scoringProps = {
            page_state: 'ready',
            scoring: {
                status: 'finalized',
                recordings: [{ recorded_by: 'Tester', recorded_at: '2026-10-01T08:00:00Z' }],
                finalization: { finalized_by: 'Lead', finalized_at: '2026-10-02T09:00:00Z' },
            },
        };
        const { container } = render(ExamScoring, { props: scoringProps });
        for (const tourId of ['exam-scoring-status-heading', 'exam-scoring-recordings', 'exam-scoring-finalization']) {
            const el = container.querySelector(`[data-tour="${tourId}"][data-tour-spotlight]`);
            expect(el?.tagName).toBe('SECTION');
        }
        const guide = resolvePageGuide('Applicant/ExamScoring', '/applicant/exam-scoring', scoringProps)!;
        expect(guide.steps.flatMap((s) => s.target?.dataTour ?? [])).toEqual([
            'exam-scoring-status-heading',
            'exam-scoring-recordings',
            'exam-scoring-finalization',
        ]);
    });

    it('spotlights whole section blocks on ExamDay when scheduled, while keeping in_progress strictly targetless', () => {
        const scheduledSnapshot = {
            page_state: 'ready' as const,
            session: {
                code: 'EX-101',
                status: 'scheduled' as const,
                scheduled_starts_at: '2026-10-05T08:00:00Z',
                scheduled_date: '2026-10-05',
                scheduled_start_time: '08:00',
                scheduled_end_time: '11:00',
                started_at: null,
                closed_at: null,
                version: 1,
                room: 'Room 1',
            },
            attendance: { outcome: 'present' as const, recorded_at: '2026-10-05T08:00:00Z', recorder: 'Proctor' },
            server_now: '2026-10-05T07:00:00Z',
            help_href: '/applicant/admission-support',
        };
        const { container } = render(ExamDay, { props: { exam_day: scheduledSnapshot } });
        for (const tourId of ['exam-day-session-heading', 'exam-day-attendance', 'exam-day-help']) {
            expect(container.querySelector(`[data-tour="${tourId}"][data-tour-spotlight]`)?.tagName).toBe('SECTION');
        }
        const scheduledGuide = resolvePageGuide('Applicant/ExamDay', '/applicant/exam-day', { exam_day: scheduledSnapshot })!;
        expect(scheduledGuide.steps.flatMap((s) => s.target?.dataTour ?? [])).toEqual([
            'exam-day-session-heading',
            'exam-day-attendance',
            'exam-day-help',
        ]);

        const inProgressGuide = resolvePageGuide('Applicant/ExamDay', '/applicant/exam-day', {
            exam_day: { ...scheduledSnapshot, session: { ...scheduledSnapshot.session, status: 'in_progress' } },
        })!;
        expect(resolveTour(inProgressGuide, {}).steps.every((s) => s.target === null)).toBe(true);
    });

    it('spotlights full ReleaseDay cards, follow-ups, and next-step links', () => {
        const releaseProps = {
            page_state: 'ready',
            release_day: {
                decision: { state: 'referred', decided_at: '2026-10-06T10:00:00Z' },
                completion: { completed: false, completed_at: null },
                follow_ups: [{ status: 'review_pending', program: 'BSIT', instruction_recorded: false, office: null }],
                appointment: null,
                online_encounter: null,
                result: { available: true, review_available: true, href: '/applicant/results', unavailable_reason: null },
                program_choice: { available: true, href: '/applicant/program-choice' },
            },
        };
        const { container } = render(ReleaseDay, { props: releaseProps });
        expect(container.querySelector('[data-tour="release-day-outcome-heading"][data-tour-spotlight]')?.tagName).not.toBe('H2');
        expect(container.querySelector('[data-tour="release-day-followups"][data-tour-spotlight]')?.tagName).toBe('UL');
        expect(container.querySelector('[data-tour="release-day-next-links"][data-tour-spotlight]')).not.toBeNull();

        const guide = resolvePageGuide('Applicant/ReleaseDay', '/applicant/release-day', releaseProps)!;
        expect(guide.steps.flatMap((s) => s.target?.dataTour ?? [])).toEqual([
            'release-day-outcome-heading',
            'release-day-followups',
            'release-day-next-links',
        ]);
    });

    it('spotlights all state cards and full header container on ReleaseSchedule', () => {
        const { container } = render(ReleaseSchedule, {
            props: { page_state: 'no_open_sessions', attempt: { id: 1, reference_code: 'REF-1' } },
        });
        const header = container.querySelector('[data-tour="release-schedule-header"][data-tour-spotlight]');
        expect(header).not.toBeNull();
        expect(header?.tagName).toBe('DIV');
        expect(container.querySelector('[data-tour="release-schedule-appointment"][data-tour-spotlight]')).not.toBeNull();
    });

    it('spotlights AccessHistory filters and empty card without ever targeting private rows', () => {
        const emptyGuide = resolveApplicantAccessHistoryGuide({
            hasHistory: false,
            hasVisibleResults: false,
            filters: { category: 'all', actor_office: 'all', search: '', sort: 'newest' },
        });
        expect(emptyGuide.steps.map((s) => s.target?.dataTour)).toEqual([
            'access-history-heading',
            'access-history-filters',
            'access-history-empty',
        ]);
        const populatedGuide = resolveApplicantAccessHistoryGuide({
            hasHistory: true,
            hasVisibleResults: true,
            filters: { category: 'all', actor_office: 'all', search: '', sort: 'newest' },
        });
        expect(populatedGuide.steps.map((s) => s.target?.dataTour)).toEqual([
            'access-history-heading',
            'access-history-filters',
            undefined,
        ]);
    });

    it('targets MyApplication sections when context is provided while keeping undefined-context review-concept targetless', () => {
        const contextual = resolvePageGuide('Applicant/MyApplication', '/applicant/applications/1', {
            application: { status: 'pending', needs_correction: false, preferences: ['BSIT'] },
            document_checklist: { items: [] },
        })!;
        expect(resolveTour(contextual, {}).steps.flatMap((s) => s.target?.dataTour ?? [])).toEqual([
            'my-application-status',
            'my-application-documents',
            'my-application-correction',
            'my-application-preferences',
        ]);

        const source = readFileSync(resolve('resources/js/Pages/Applicant/MyApplication.svelte'), 'utf8');
        expect(source).not.toMatch(/<Card\.Title[^>]*data-tour="my-application-preferences"/);
        expect(source).toMatch(/<Card\.Root[^>]*data-tour="my-application-preferences"[^>]*data-tour-spotlight/);
    });

    it('registers walkthrough surfaces and spotlight opt-ins on Apply, Confirmation, Schedule, and Import surfaces', () => {
        const applySrc = readFileSync(resolve('resources/js/Pages/Admission/Apply.svelte'), 'utf8');
        expect(applySrc).toContain('data-xiam-surface="applicant-apply-guide"');
        for (const tourId of ['apply-header', 'apply-closed-notice', 'apply-personal-info', 'apply-academic-background', 'apply-program-preferences']) {
            expect(applySrc).toMatch(new RegExp(`data-tour="${tourId}"[\\s\\S]*?data-tour-spotlight`));
        }

        const confirmSrc = readFileSync(resolve('resources/js/Pages/Admission/Confirmation.svelte'), 'utf8');
        expect(confirmSrc).toContain('data-xiam-surface="applicant-access-key-safety"');
        for (const tourId of ['access-key-display', 'access-key-sign-in', 'access-key-save']) {
            expect(confirmSrc).toMatch(new RegExp(`data-tour="${tourId}"[\\s\\S]*?data-tour-spotlight`));
        }

        const scheduleSrc = readFileSync(resolve('resources/js/Pages/Applicant/Schedule.svelte'), 'utf8');
        expect(scheduleSrc).not.toMatch(/<Card\.Header[^>]*data-tour="exam-schedule-(appointment|slots)"/);
        expect(scheduleSrc).toContain('data-tour="exam-schedule-status"');

        const importSrc = readFileSync(resolve('resources/js/Pages/Import/Index.svelte'), 'utf8');
        expect(importSrc).toContain('data-tour="data-ingestion-uploader"\n                data-tour-spotlight');
        expect(importSrc).toContain('data-tour="import-template-entry"\n                        data-tour-spotlight');
    });
});
