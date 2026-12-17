// @vitest-environment jsdom
import { afterEach, describe, expect, it } from 'vitest';
import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import ExamSessionCalendar from '../../resources/js/Components/Examination/ExamSessionCalendar.svelte';

afterEach(cleanup);

describe('ExamSessionCalendar month view', () => {
    const sessions = [
        { id: 1, code: 'EXAM-AM', date: '2026-10-28', start_time: '08:00', end_time: '09:30', status: 'published' },
        { id: 2, code: 'EXAM-PM', date: '2026-10-28', start_time: '13:00', end_time: '14:30', status: 'published' },
    ];

    it('renders a month grid, selects empty dates locally, and returns in place on mobile', async () => {
        const { container } = render(ExamSessionCalendar, { props: { sessions, selectedDate: '2026-10-28' } });

        expect(screen.getByRole('grid', { name: 'October 2026' })).toBeTruthy();
        expect(screen.getByRole('region', { name: 'Session EXAM-AM' })).toBeTruthy();
        expect(screen.getByRole('region', { name: 'Session EXAM-PM' })).toBeTruthy();

        await fireEvent.click(screen.getByRole('gridcell', { name: /Thursday, October 29, 2026/ }));
        expect(screen.getByText('No sessions scheduled for this date')).toBeTruthy();
        expect(container.querySelector('[aria-label="Exam Session Month Calendar"]')?.classList.contains('hidden')).toBe(true);
        expect(container.querySelector('[aria-label="Selected date sessions"]')?.classList.contains('hidden')).toBe(false);

        await fireEvent.click(screen.getByRole('button', { name: 'Back to month' }));
        expect(container.querySelector('[aria-label="Exam Session Month Calendar"]')?.classList.contains('hidden')).toBe(false);
    });

    it('navigates months and keeps date selection local without submitting a request', async () => {
        const { container } = render(ExamSessionCalendar, { props: { sessions, selectedDate: '2026-10-28' } });

        await fireEvent.click(screen.getByRole('button', { name: 'Next month' }));
        expect(screen.getByRole('grid', { name: 'November 2026' })).toBeTruthy();
        await fireEvent.click(screen.getByRole('gridcell', { name: /Sunday, November 1, 2026/ }));
        expect(screen.getByText('No sessions scheduled for this date')).toBeTruthy();
        expect(container.querySelector('[aria-label="Selected date sessions"]')?.textContent).toContain('November 1, 2026');
    });

    it('exposes sessions with no date or time without displaying a fabricated time', async () => {
        render(ExamSessionCalendar, { props: { sessions: [{ id: 3, code: 'UNDATED', scheduled_at: null }] } });

        await fireEvent.click(screen.getByRole('button', { name: 'Undated sessions (1)' }));
        expect(screen.getByRole('heading', { name: 'Undated sessions' })).toBeTruthy();
        expect(screen.getByRole('heading', { name: 'Time not specified' })).toBeTruthy();
        expect(screen.getByRole('region', { name: 'Session UNDATED' })).toBeTruthy();
    });
});
