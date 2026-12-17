// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';

vi.mock('chart.js/auto', () => ({
    default: class MockChart {
        static defaults = {};
        destroy() {}
    },
}));

import ProgramQuotaMatrix from '../../resources/js/Pages/Reports/ProgramQuotaMatrix.svelte';

afterEach(cleanup);

const programs = [
    {
        code: 'BSIT',
        name: 'BS Information Technology',
        department_code: 'CCS',
        department_name: 'College of Computing',
        quota_configured: true,
        planned_quota: 50,
        open_slots: 0,
        quota_excess: 4,
        first_choice_demand: 95,
        second_choice_demand: 40,
        total_choice_demand: 135,
        demand_overflow: 45,
        total_choice_overflow: 85,
        course_placed: 54,
        net_shift: -41,
        utilization_percent: 108,
        demand_percent: 190,
        total_choice_percent: 270,
        pressure_ratio: 1.9,
        capacity_status: 'over_quota',
        color: '#116847',
    },
    {
        code: 'BSN',
        name: 'BS Nursing',
        department_code: 'CON',
        department_name: 'College of Nursing',
        quota_configured: true,
        planned_quota: 40,
        open_slots: 0,
        quota_excess: 0,
        first_choice_demand: 60,
        second_choice_demand: 10,
        total_choice_demand: 70,
        demand_overflow: 20,
        total_choice_overflow: 30,
        course_placed: 40,
        net_shift: -20,
        utilization_percent: 100,
        demand_percent: 150,
        total_choice_percent: 175,
        pressure_ratio: 1.5,
        capacity_status: 'at_max',
        color: '#8d1b2e',
    },
    {
        code: 'BSAGRI',
        name: 'BS Agriculture',
        department_code: 'CA',
        department_name: 'College of Agriculture',
        quota_configured: true,
        planned_quota: 60,
        open_slots: 42,
        quota_excess: 0,
        first_choice_demand: 15,
        second_choice_demand: 25,
        total_choice_demand: 40,
        demand_overflow: -45,
        total_choice_overflow: -20,
        course_placed: 18,
        net_shift: 3,
        utilization_percent: 30,
        demand_percent: 25,
        total_choice_percent: 66.7,
        pressure_ratio: 0.25,
        capacity_status: 'open',
        color: '#185b94',
    },
];

const departments = [
    { code: 'CCS', name: 'College of Computing', planned_quota: 50, course_placed: 54, first_choice_demand: 95, total_choice_demand: 135, program_count: 1, color: '#116847' },
    { code: 'CON', name: 'College of Nursing', planned_quota: 40, course_placed: 40, first_choice_demand: 60, total_choice_demand: 70, program_count: 1, color: '#8d1b2e' },
    { code: 'CA', name: 'College of Agriculture', planned_quota: 60, course_placed: 18, first_choice_demand: 15, total_choice_demand: 40, program_count: 1, color: '#185b94' },
];

it('renders streamlined quota scorecard, filters, totals row, and capacity chart switch', async () => {
    render(ProgramQuotaMatrix, {
        props: {
            academicScope: { can_filter_department: true, can_filter_program: true, departments, programs },
            focusScopeLabel: 'All Colleges',
            selectedDept: 'ALL',
            selectedProgram: 'ALL',
            canFilterDept: true,
            canFilterProgram: true,
            deptOptions: departments,
            deptFilteredPrograms: programs,
            scopedPrograms: programs,
        },
    });

    expect(screen.getByText('Over +4')).toBeTruthy();
    expect(screen.getByText('108%')).toBeTruthy();
    expect(screen.getAllByText('At Max (100%)').length).toBeGreaterThanOrEqual(2);
    expect(screen.getByText('Scope Totals (3 programs)')).toBeTruthy();

    await fireEvent.click(screen.getByRole('button', { name: /At Max \(100%\)/i }));
    expect(screen.queryByText('BS Information Technology')).toBeNull();
    expect(screen.getByText('BS Nursing')).toBeTruthy();

    await fireEvent.click(screen.getByRole('button', { name: /^All\s+3$/i }));
    expect(screen.getByText('BS Information Technology')).toBeTruthy();

    await fireEvent.click(screen.getByRole('tab', { name: /Capacity Chart/i }));
    expect(screen.getByText(/Capacity vs\. 1st-Choice Demand/i)).toBeTruthy();
});
