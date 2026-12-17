// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';

const router = vi.hoisted(() => ({ get: vi.fn(), reload: vi.fn(), post: vi.fn(), visit: vi.fn() }));
vi.mock('@inertiajs/svelte', async (importOriginal) => ({
    ...await importOriginal<Record<string, unknown>>(),
    usePage: () => ({ props: {
        auth: { user: { office: 'admin', capabilities: [] } },
        navigation: [],
        navigation_badges: { items: {} },
        institution: {},
    } }),
    router,
}));

import PersonnelIndex from '../../resources/js/Pages/Staff/Personnel/Index.svelte';
import PersonnelPrepare from '../../resources/js/Pages/Staff/Personnel/Prepare.svelte';
import PersonnelRollover from '../../resources/js/Pages/Staff/Personnel/Rollover.svelte';

afterEach(() => cleanup());

it('mounts the actual personnel directory, switches view modes, exposes mobile sort/select controls, and opens then cancels its modals', async () => {
    render(PersonnelIndex, { props: {
        users: { data: [{ id: 1, name: 'Active Staff', office: 'registrar', status: 'active', roles: [], program_codes: [], can_manage_user: true, can_issue_voucher: true, is_self: false }], total: 1 },
        roles: [
            { name: 'program_head', display_name: 'Program Head' },
            { name: 'registrar_clerk', display_name: 'Registrar Clerk' },
            { name: 'registrar_support_staff', display_name: 'Registrar Support' },
            { name: 'guidance_clerk', display_name: 'Guidance Clerk' },
            { name: 'guidance_support_staff', display_name: 'Guidance Support' },
            { name: 'institutional_admin', display_name: 'Admin Office Staff' },
        ],
        offices: [{ value: 'admin', label: 'Admin Office' }],
        departments: [],
        programs: [{ value: 'BSIT', label: 'Information Technology', department_code: 'CCS' }],
        filters: {}, errors: {}, setup_scope_options: {},
        can_full_hr: true, can_manage_personnel: true, cycles: [{ code: 'AY27', name: '2027-2028', is_active: true }],
        actor_office: 'admin',
    } });

    expect(screen.getAllByText('Active Staff').length).toBeGreaterThan(0);
    expect(screen.getByRole('checkbox', { name: 'Select all eligible staff in card view' })).toBeTruthy();
    expect(screen.getByRole('combobox', { name: 'Sort' })).toBeTruthy();
    expect(screen.getByRole('button', { name: 'Sort ascending' })).toBeTruthy();
    await fireEvent.click(screen.getAllByRole('button', { name: 'Card view' })[0]);
    expect(screen.getAllByRole('button', { name: 'Card view' }).some((button) => button.getAttribute('data-state') === 'on')).toBe(true);
    await fireEvent.click(screen.getAllByRole('button', { name: 'Table view' })[0]);
    expect(screen.getAllByRole('button', { name: 'Table view' }).some((button) => button.getAttribute('data-state') === 'on')).toBe(true);
    await fireEvent.click(screen.getByRole('button', { name: 'Toggle filters' }));
    expect(screen.getByText('Office')).toBeTruthy();
    await fireEvent.click(screen.getByRole('button', { name: 'Onboard Staff' }));
    expect(screen.getByRole('heading', { name: 'Fast Onboard Personnel' })).toBeTruthy();
    await fireEvent.click(screen.getByRole('button', { name: 'Cancel' }));
    await fireEvent.click(screen.getByRole('button', { name: 'Cycle Rollover' }));
    expect(screen.getByRole('heading', { name: 'Academic Cycle Personnel Rollover' })).toBeTruthy();
    await fireEvent.click(screen.getByRole('button', { name: 'Cancel' }));
});

it('renders switchable responsive table/card views on Prepare and Rollover personnel screens', async () => {
    render(PersonnelPrepare, {
        props: {
            readiness: {
                rows: [{
                    key: 'staff:10',
                    role: 'program_head',
                    state: 'awaiting_setup',
                    label: 'BSIT Program Head',
                    office: 'program',
                    scope_code: 'BSIT',
                    program_codes: ['BSIT'],
                    department_id: 1,
                    user_id: 10,
                    name: 'Pat Head',
                    email: null,
                    permitted_actions: ['reset'],
                }],
            },
            can_create: true,
            roles: [{ name: 'program_head', display_name: 'Program Head' }],
            default_office: 'program',
            can_full_hr: true,
        },
    });
    expect(screen.getByRole('heading', { name: 'Prepare staff accounts' })).toBeTruthy();
    expect(screen.getByRole('button', { name: 'Table view' })).toBeTruthy();
    expect(screen.getByRole('button', { name: 'Card view' })).toBeTruthy();
    await fireEvent.click(screen.getByRole('button', { name: 'Table view' }));
    expect(screen.getByRole('button', { name: 'Table view' }).getAttribute('data-state')).toBe('on');
    cleanup();

    render(PersonnelRollover, {
        props: {
            cycles: [{ code: 'AY27', name: '2027-2028', is_active: true }],
            target_cycle_code: 'AY27',
            personnel: [{
                id: 10,
                name: 'Pat Head',
                email: 'pat@example.test',
                office: 'program',
                department: 'CCS',
                roles: ['program_head'],
                program_codes: ['BSIT'],
                active_cycle_code: 'AY26',
            }],
            programs: [{ code: 'BSIT', name: 'BSIT' }],
            can_full_hr: true,
            actor_office: 'admin',
        },
    });
    expect(screen.getByRole('button', { name: 'Table view' })).toBeTruthy();
    await fireEvent.click(screen.getByRole('button', { name: 'Table view' }));
    expect(screen.getByRole('button', { name: 'Table view' }).getAttribute('data-state')).toBe('on');
});
