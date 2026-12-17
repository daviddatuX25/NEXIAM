// @vitest-environment jsdom
import { cleanup, render, screen } from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';

vi.mock('@/Components/kit/Walkthrough/TourTriggerGlyph.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/Walkthrough/XiamNpcDialog.svelte', () => ({ default: () => null }));

import { buildApplicantPortalTour } from '../../resources/js/lib/walkthrough/tours/applicant-portal';
import ApplicantHome from '../../resources/js/Pages/Applicant/ApplicantHome.svelte';

afterEach(() => cleanup());

const canonicalPath = (link: HTMLElement): string => new URL(link.getAttribute('href')!, window.location.origin).pathname;

it('shows Release Day Scheduling and Release Day as separate journey steps with canonical destinations', () => {
    render(ApplicantHome, {
        props: {
            page_state: 'ready',
            stages: [],
            compact: true,
            showTour: false,
            selectedHref: '/applicant/release-day',
            pipeline: [
                { id: 'release_of_results', label: 'Release of Results', steps: [
                    { id: 'release_scheduling', label: 'Release Day Scheduling', status: 'done', href: '/applicant/release-schedule' },
                    { id: 'release_encounter', label: 'Release Day', status: 'done', href: '/applicant/results', detail_label: 'View My Results' },
                ] },
            ],
            secondaryLinks: [
                { key: 'release_schedule', label: 'Release Day Scheduling', href: '/applicant/release-schedule' },
                { key: 'release_day', label: 'Release Day', href: '/applicant/release-day' },
                { key: 'results', label: 'My Results', href: '/applicant/results' },
                { key: 'program_choice', label: 'Program Choice', href: '/applicant/program-choice' },
                { key: 'access_history', label: 'Privacy & access history', href: '/applicant/access-history' },
            ],
        },
    });

    const releaseDayLink = screen.getByRole('link', { name: 'Release Day' });
    expect(canonicalPath(releaseDayLink)).toBe('/applicant/release-day');
    expect(releaseDayLink.getAttribute('aria-current')).toBe('page');
    expect(canonicalPath(screen.getByRole('link', { name: 'View details: Release Day Scheduling' }))).toBe('/applicant/release-schedule');
    expect(canonicalPath(screen.getByRole('link', { name: 'View My Results' }))).toBe('/applicant/results');
    expect(screen.getAllByRole('link').filter((link) => canonicalPath(link) === '/applicant/release-schedule')).toHaveLength(1);
    expect(canonicalPath(screen.getByRole('link', { name: 'Your program plans' }))).toBe('/applicant/program-choice');
    expect(canonicalPath(screen.getByRole('link', { name: 'Privacy & access history' }))).toBe('/applicant/access-history');
});

it('selects scheduling for an absolute server-authored URL without selecting Release Day', () => {
    render(ApplicantHome, {
        props: {
            page_state: 'ready',
            stages: [],
            compact: true,
            showTour: false,
            selectedHref: '/applicant/release-schedule',
            pipeline: [
                { id: 'release_of_results', label: 'Release of Results', steps: [
                    { id: 'release_scheduling', label: 'Release Day Scheduling', status: 'current', href: 'https://portal.example.test/applicant/release-schedule?source=home' },
                    { id: 'release_encounter', label: 'Release Day', status: 'upcoming', href: '/applicant/release-day' },
                ] },
            ],
        },
    });

    const schedulingLink = screen.getByRole('link', { name: 'View details: Release Day Scheduling' });
    expect(canonicalPath(schedulingLink)).toBe('/applicant/release-schedule');
    expect(schedulingLink.getAttribute('aria-current')).toBe('page');
    expect(screen.getByRole('link', { name: 'View details: Release Day' }).getAttribute('aria-current')).toBeNull();
});

it('hides only the Application milestone date while retaining other milestone dates', () => {
    const { container } = render(ApplicantHome, {
        props: {
            page_state: 'ready', compact: true, showTour: false,
            pipeline: [{ id: 'application', label: 'Application', steps: [
                { id: 'application', label: 'Application', status: 'done', href: '/applicant/application', at: '2026-01-01' },
                { id: 'exam_scheduling', label: 'Exam Scheduling', status: 'done', href: '/applicant/schedule', at: '2026-02-02' },
            ] }],
        },
    });
    expect(container.querySelector('time[datetime="2026-01-01"]')).toBeNull();
    expect(container.querySelector('time[datetime="2026-02-02"]')).not.toBeNull();
});

it('renders the split Home and footer guidance once without duplicating the tour heading', () => {
    render(ApplicantHome, {
        props: {
            page_state: 'ready', hideFooter: true,
            pipeline: [{ id: 'application', label: 'Application', steps: [{ id: 'application', label: 'Application', status: 'current', href: '/applicant/application' }] }],
        },
    });
    render(ApplicantHome, { props: { onlyFooter: true, showTour: false } });

    expect(screen.getAllByRole('heading', { name: 'Your status' })).toHaveLength(1);
    expect(screen.getAllByText('Questions & Guidance')).toHaveLength(1);
    expect(screen.getAllByRole('link', { name: 'Browse FAQs' })).toHaveLength(1);
});

it('keeps the portal spotlight within the active Home pane', () => {
    const { container } = render(ApplicantHome, {
        props: {
            page_state: 'ready',
            pipeline: [{ id: 'application', label: 'Application', steps: [{ id: 'application', label: 'Application', status: 'current', href: '/applicant/application' }] }],
        },
    });
    expect(container.querySelector('[data-xiam-surface="applicant-portal"] section[data-tour="applicant-stages-list"][data-tour-spotlight]')).not.toBeNull();
    expect(container.querySelector('[data-xiam-surface="applicant-portal"] [data-tour="applicant-first-action"][data-tour-spotlight]')).not.toBeNull();
});

it('shows truthful guidance for empty and archived applications while spotlighting the notice card instead of a missing journey', () => {
    const emptyTour = buildApplicantPortalTour({
        entityKey: 'applicant-portal', safetyKey: 'empty', freshness: 'current', pageState: 'empty',
        applicantName: 'Applicant', totalStagesCount: 0, currentStageTitle: null, hasActionRequired: false,
        actionStageTitle: null, hasQrLink: false, completedStagesCount: 0, isEmpty: true,
        isArchived: false, isDismissed: false, hasJourney: false,
    });
    const archivedTour = buildApplicantPortalTour({
        entityKey: 'applicant-portal', safetyKey: 'archived', freshness: 'current', pageState: 'ready',
        applicantName: 'Applicant', totalStagesCount: 0, currentStageTitle: null, hasActionRequired: false,
        actionStageTitle: null, hasQrLink: false, completedStagesCount: 0, isEmpty: false,
        isArchived: true, isDismissed: false, hasJourney: false,
    });

    expect(emptyTour.steps[0].text).toMatch(/no application linked/i);
    expect(emptyTour.steps[1].target).toEqual({ dataTour: 'applicant-portal-notice' });
    expect(archivedTour.steps[0].text).toContain('archived');
    expect(archivedTour.steps[1].target).toEqual({ dataTour: 'applicant-portal-notice' });
});

it('shows empty and archived Home states that match their contextual tour guidance', () => {
    const empty = render(ApplicantHome, { props: { page_state: 'empty', showTour: false } });
    expect(screen.getByText('No application found for this account')).toBeTruthy();
    expect(empty.container.querySelector('[data-tour="applicant-stages-list"]')).toBeNull();
    expect(empty.container.querySelector('[data-tour="applicant-portal-notice"][data-tour-spotlight]')).not.toBeNull();
    cleanup();

    render(ApplicantHome, { props: { page_state: 'ready', notices: { archived: true }, showTour: false } });
    expect(screen.getByText('Application archived')).toBeTruthy();
    expect(screen.getByText('This record is no longer active.')).toBeTruthy();
    expect(document.querySelector('[data-tour="applicant-stages-list"]')).toBeNull();
    expect(document.querySelector('[data-tour="applicant-portal-notice"][data-tour-spotlight]')).not.toBeNull();
});
