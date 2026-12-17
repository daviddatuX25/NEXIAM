import { readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';
import { getTour } from '../../resources/js/lib/walkthrough/tours';
import { resolvePageGuide } from '../../resources/js/lib/walkthrough/page-guides';
import { resolveTour } from '../../resources/js/lib/walkthrough/resolver';
import { buildApplicantApplyTourContext } from '../../resources/js/lib/walkthrough/tours/applicant-apply-guide';

const base = {
    entityKey: 'attempt-1', safetyKey: 'appointment', freshness: 'current' as const,
    pageState: 'assigned_published', message: '', needsCorrection: false,
    canOpenCorrection: false, slotCount: 0, availableSlotCount: 0,
    reservationError: null,
    appointment: { date: '2026-10-06', startTime: '09:00', endTime: '11:00', room: 'Room A', published: true, source: 'staff_assigned' },
};

function schedule(context = {}) {
    return getTour('applicant-exam-schedule', { ...base, ...context })!;
}

function text(context = {}) {
    return schedule(context).steps.map((step) => `${step.title} ${step.text}`).join(' ');
}

describe('Applicant walkthrough factual boundaries', () => {
    it.each([true, false])('keeps a replayable Home guide when journey availability is %s', (hasJourney) => {
        const tour = getTour('applicant-portal', { entityKey: 'applicant-portal', safetyKey: 'home', freshness: 'current', hasJourney });
        expect(tour?.steps.map((step) => step.id)).toEqual(['welcome', 'milestones', 'action-cards', 'guidance']);
        expect(tour?.steps[0].title).toMatch(/welcome/i);
        expect(tour?.steps[1].advance).toMatchObject({ kind: 'next', destination: { kind: 'step', stepId: 'action-cards' } });
        expect(tour?.steps.flatMap((step) => step.target?.dataTour ?? [])).toEqual(hasJourney ? ['applicant-stages-list', 'applicant-first-action'] : []);
    });

    it.each([false, undefined])('omits physical-seat instructions when seating is %s', (enabled) => {
        expect(text({ seatingEnabled: enabled })).not.toMatch(/\bseat\b|seating|seat code|seat number/i);
    });

    it('does not invent seat codes in the appointment card when seating is enabled', () => {
        const tour = schedule({ seatingEnabled: true });
        expect(tour.steps.find((step) => step.id === 'appointment-workflow')!.text).not.toMatch(/seat code|seat number|call time|campus building/i);
        expect(tour.steps.find((step) => step.id === 'guidance')!.text).toMatch(/seat/i);
    });

    it.each(['pending_acceptance', 'waiting_for_reservation_open', 'denied'])('does not offer booking in %s', (pageState) => {
        const tour = schedule({ pageState, appointment: null });
        expect(tour.steps.find((step) => step.id === 'scheduling-concept')!.text).not.toMatch(/pick an open date|choose an available|confirm your reservation/i);
        expect(tour.steps.find((step) => step.id === 'appointment-workflow')!.text).not.toMatch(/card.*shows|check your appointment card/i);
    });

    it('offers reservation only for an open calendar', () => {
        const tour = schedule({ pageState: 'calendar_open', appointment: null, availableSlotCount: 2 });
        expect(tour.steps.find((step) => step.id === 'scheduling-concept')!.text).toMatch(/choose an available/i);
        expect(tour.steps.find((step) => step.id === 'scheduling-concept')!.text).not.toMatch(/guaranteed|high school track/i);
    });

    it('does not treat an unpublished assignment as confirmed', () => {
        const tour = schedule({ pageState: 'assigned_tentative', appointment: { ...base.appointment, published: false } });
        expect(tour.steps.find((step) => step.id === 'appointment-workflow')!.text).toMatch(/not yet published/i);
    });

    it.each([
        { state: 'calendar_open', slots: [{ remaining: 2 }], appointment: false, target: 'exam-schedule-slots' },
        { state: 'calendar_open', slots: [{ remaining: 0 }], appointment: false, target: null },
        { state: 'assigned_tentative', slots: [], appointment: true, target: 'exam-schedule-appointment' },
        { state: 'assigned_published', slots: [], appointment: true, target: 'exam-schedule-appointment' },
        { state: 'denied', slots: [], appointment: false, target: null },
    ])('only targets the authorized Schedule branch in $state ($target)', ({ state, slots, appointment, target }) => {
        const guide = resolvePageGuide('Applicant/Schedule', '/applicant/schedule', {
            page_state: state,
            calendar_days: [{ slots }],
            assignment: appointment ? { session: { published: state === 'assigned_published' } } : null,
            message: 'Synthetic private applicant details',
        })!;
        const steps = resolveTour(guide, {}).steps;
        expect(steps.flatMap((step) => step.target?.dataTour ?? [])).toEqual(target ? [target] : []);
        expect(steps.map((step) => step.text).join(' ')).not.toContain('Synthetic private applicant details');
    });

    it('does not fabricate exam-day requirements', () => {
        expect(text()).not.toMatch(/Mongol|30 minutes|school ID|Exam QR Pass/i);
    });

    it('does not promise self-booking after application review', () => {
        const tour = getTour('applicant-my-application')!;
        expect(tour.steps.find((step) => step.id === 'guidance')!.text).not.toMatch(/pick your test slot|official Exam QR Pass/i);
    });

    it('explains the checklist without spotlighting document records when presence is unknown', () => {
        const tour = getTour('applicant-my-application')!;
        const documents = tour.steps.find((step) => step.id === 'review-concept')!;

        expect(documents.target).toBeNull();
        expect(documents.text).toMatch(/document checklist/i);
    });

    it('describes the QR as a locator, not a seat or access guarantee', () => {
        const tour = getTour('applicant-qr', { entityKey: 'attempt-1', safetyKey: 'qr', freshness: 'current', pageState: 'ready', hasQr: true, attemptId: 1 })!;
        const content = tour.steps.map((step) => step.text).join(' ');
        expect(content).not.toMatch(/verify your seat|you are in|private exam scores|half a second/i);
        expect(content).toMatch(/identifies your admission attempt/i);
    });
    it('refers to university staff and avoids school staff in QR tour', () => {
        const tour = getTour('applicant-qr', { entityKey: 'attempt-1', safetyKey: 'qr', freshness: 'current', pageState: 'ready', hasQr: true, attemptId: 1 })!;
        const content = tour.steps.map((step) => step.text).join(' ');
        expect(content).toMatch(/university staff/i);
        expect(content).not.toMatch(/school staff/i);
    });

    it('targets only safe QR pass guidance cards and never exposes pass canvas or print payload', () => {
        const qrGuide = resolvePageGuide('Applicant/MyQr', '/applicant/qr', { page_state: 'ready', qr: 'synthetic' });
        expect(qrGuide).toBeDefined();
        expect(qrGuide?.steps.length).toBeGreaterThanOrEqual(3);
        const targets = qrGuide?.steps.flatMap((step) => (step.target?.dataTour ? [step.target.dataTour] : []));
        expect(targets).toEqual(['qr-pass-overview', 'qr-pass-instructions', 'qr-pass-security']);
        expect(qrGuide?.steps.map((step) => `${step.title} ${step.text}`).join(' ')).toMatch(/keep it private/i);
    });

    it('resolves the guest sign-in guide with safe outer structural targets only (no credential inputs)', () => {
        const loginGuide = resolvePageGuide('Applicant/Login', '/applicant/login', {});
        expect(loginGuide).toBeDefined();
        expect(loginGuide?.steps.length).toBeGreaterThanOrEqual(3);
        expect(loginGuide?.steps.every((step) => Boolean(step.target?.dataTour && step.target.dataTour.startsWith('applicant-login-')))).toBe(true);
    });

    it('does not register a walkthrough trigger for the protected QR modal', () => {
        const layout = readFileSync(new URL('../../resources/js/Pages/Applicant/ApplicantLayout.svelte', import.meta.url), 'utf8');
        expect(layout).not.toMatch(/qrTourOpen|qrWalkthroughContext|tourKey="applicant-qr"/);
        expect(layout).toMatch(/About this QR pass/);
        expect(layout).toMatch(/href="\/applicant\/qr"/);
    });

    it('renders state-aware Apply guidance for open pathway, uploads, and two distinct choices', () => {
        const openProps = {
            page_state: 'ready',
            cycle: { id: 1, name: 'AY 2026' },
            window: { id: 1, name: 'Regular' },
            programs: [{ code: 'BSIT' }, { code: 'BSCS' }],
            opening_alerts_available: false,
            document_uploads_enabled: false,
            privacy_policy: { id: 1, revision_id: 1, digest: 'a'.repeat(64) },
        };

        const newGuide = resolveTour(resolvePageGuide('Admission/Apply', '/apply', openProps)!);
        const newText = newGuide.steps.map((s) => `${s.title} ${s.text}`).join(' ');
        expect(newText).toMatch(/First preference and a different Second preference/i);
        expect(newText).not.toMatch(/3rd|three|upload section/i);

        const alsCtx = buildApplicantApplyTourContext(openProps, { applicantType: 'als' });
        const alsGuide = getTour('applicant-apply-guide', alsCtx)!;
        const alsText = alsGuide.steps.map((s) => `${s.title} ${s.text}`).join(' ');
        expect(alsText).toMatch(/ALS provider.*SHS strand is not required/i);

        const docsCtx = buildApplicantApplyTourContext({ ...openProps, document_uploads_enabled: true });
        const docsGuide = getTour('applicant-apply-guide', docsCtx)!;
        expect(docsGuide.steps.at(-1)!.text).toMatch(/optional document copies in the upload section/i);
    });

    it('omits form steps and hidden targets on closed Apply states with and without opening alerts', () => {
        const closedAlertsProps = {
            page_state: 'empty',
            window: null,
            programs: [{ code: 'BSIT' }, { code: 'BSCS' }],
            opening_alerts_available: true,
        };
        const closedAlerts = resolveTour(resolvePageGuide('Admission/Apply', '/apply', closedAlertsProps)!);
        const alertsText = closedAlerts.steps.map((s) => `${s.title} ${s.text}`).join(' ');
        expect(alertsText).toMatch(/not currently open/i);
        expect(alertsText).toMatch(/opening-alert/i);
        expect(alertsText).not.toMatch(/First preference|SHS|Transferee|ALS|opens on|opening date is/i);
        expect(closedAlerts.steps.map((s) => s.target?.dataTour)).not.toContain('apply-personal-info');
        expect(closedAlerts.steps.map((s) => s.target?.dataTour)).not.toContain('apply-program-preferences');
        expect(closedAlerts.steps.map((s) => s.target?.dataTour)).toContain('apply-opening-alerts');

        const closedNoAlertsProps = {
            page_state: 'empty',
            window: null,
            programs: [],
            opening_alerts_available: false,
        };
        const closedNoAlerts = resolveTour(resolvePageGuide('Admission/Apply', '/apply', closedNoAlertsProps)!);
        const noAlertsText = closedNoAlerts.steps.map((s) => `${s.title} ${s.text}`).join(' ');
        expect(noAlertsText).toMatch(/not currently open.*Registrar/i);
        expect(noAlertsText).toMatch(/alerts are not available/i);
        expect(noAlertsText).not.toMatch(/First preference|enter your email|opening-alert box/i);
        expect(closedNoAlerts.steps.map((s) => s.target?.dataTour)).not.toContain('apply-opening-alerts');
        expect(closedNoAlerts.steps.map((s) => s.target?.dataTour)).not.toContain('apply-program-preferences');
    });

    it('explains blocked submission when open window has fewer than two programs or missing policy', () => {
        const oneProgram = resolveTour(resolvePageGuide('Admission/Apply', '/apply', {
            page_state: 'ready',
            cycle: { id: 1 },
            window: { id: 2 },
            programs: [{ code: 'BSIT' }],
            privacy_policy: { id: 1, revision_id: 1, digest: 'a'.repeat(64) },
        })!);
        expect(oneProgram.variant).toBe('open-blocked-programs');
        expect(oneProgram.steps.map((s) => s.text).join(' ')).toMatch(/two distinct.*only one/i);

        const noPolicy = resolveTour(resolvePageGuide('Admission/Apply', '/apply', {
            page_state: 'ready',
            cycle: { id: 1 },
            window: { id: 2 },
            programs: [{ code: 'BSIT' }, { code: 'BSCS' }],
            privacy_policy: null,
        })!);
        expect(noPolicy.variant).toBe('open-blocked-policy');
        expect(noPolicy.steps.map((s) => s.text).join(' ')).toMatch(/no published Privacy Policy/i);
    });
});

