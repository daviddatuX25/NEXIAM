// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { tick } from 'svelte';

vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({
    default: (
        anchor: Record<string, unknown>,
        { children }: { children?: (anchor: Record<string, unknown>) => unknown },
    ) => children?.(anchor),
}));

import BulkCreate from '../../resources/js/Pages/Examination/BulkCreate.svelte';

const cycles = [
    { id: 1, label: 'Inactive Academic Year' },
    { id: 2, label: 'Active Academic Year' },
];
const rooms = [
    { id: 11, label: 'Room 11', capacity: 30 },
    { id: 12, label: 'Room 12', capacity: 40 },
];

const baseProps = {
    cycles,
    rooms,
    test_kits: [],
    session_code_suggestions: { 1: 'Batch-04', 2: 'Batch-01' },
};

afterEach(cleanup);

describe('Bulk Create defaults', () => {
    it('selects the server-provided active Academic Year and defaults to Dedicated per Batch', () => {
        render(BulkCreate, { ...baseProps, default_cycle_id: 2 });

        expect(screen.getByLabelText<HTMLInputElement>('Academic Year').value).toBe('2');
        expect(screen.getByRole<HTMLInputElement>('radio', { name: /Dedicated per Batch/ }).checked).toBe(true);
        expect(screen.getByRole<HTMLButtonElement>('button', { name: /Create 2 Exam Sessions/ }).disabled).toBe(false);
        expect(screen.getByText('Batch-01')).toBeTruthy();
        expect(screen.getByText('Batch-02')).toBeTruthy();
    });


    it('preserves the optional prefix when the selected year changes its sequence suggestion', async () => {
        render(BulkCreate, { ...baseProps, default_cycle_id: 2 });

        const prefix = screen.getByLabelText<HTMLInputElement>('Optional Session Code Prefix');
        const academicYear = screen.getByLabelText<HTMLSelectElement>('Academic Year');
        await fireEvent.input(prefix, { target: { value: 'Campus' } });
        await fireEvent.change(academicYear, { target: { value: '1' } });
        await tick();

        expect(prefix.value).toBe('Campus');
        expect(screen.getByText('Campus-Batch-04')).toBeTruthy();
        expect(screen.getByText('Campus-Batch-05')).toBeTruthy();
    });
    it('leaves Academic Year unselected and blocks creation when no active year is provided', () => {
        render(BulkCreate, { ...baseProps, default_cycle_id: null });

        expect(screen.getByLabelText<HTMLSelectElement>('Academic Year').value).toBe('');
        expect(screen.getByRole<HTMLButtonElement>('button', { name: /Create 2 Exam Sessions/ }).disabled).toBe(true);
        expect(screen.getByRole('radio', { name: /Dedicated per Batch/ })).toBeTruthy();
    });

    it('adds a parallel time window across every selected room', async () => {
        render(BulkCreate, { ...baseProps, default_cycle_id: 2 });

        await fireEvent.click(screen.getByRole('radio', { name: /Parallel Rooms/ }));
        await tick();
        await fireEvent.click(screen.getByRole('button', { name: 'Add Window' }));
        await tick();

        expect(screen.getByText('Parallel Time Windows (2)')).toBeTruthy();
        expect(screen.getByRole<HTMLButtonElement>('button', { name: /Create 4 Exam Sessions/ }).disabled).toBe(false);
        expect(screen.getAllByText('10:00–11:30')).toHaveLength(2);
    });
});
