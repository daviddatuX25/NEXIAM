// @vitest-environment jsdom

import {
    cleanup,
    fireEvent,
    render,
    screen,
    waitFor,
} from '@testing-library/svelte';
import { afterEach, beforeEach, expect, it, vi } from 'vitest';

import FastOnboardingModal from '../../resources/js/Pages/Staff/Personnel/FastOnboardingModal.svelte';
import RolloverModal from '../../resources/js/Pages/Staff/Personnel/RolloverModal.svelte';

const roles = [
    { name: 'program_head', display_name: 'Program Head' },
    { name: 'registrar_admin', display_name: 'Registrar Administrator' },
    { name: 'registrar_clerk', display_name: 'Registrar Clerk' },
    { name: 'registrar_support_staff', display_name: 'Registrar Support' },
    { name: 'guidance_counselor', display_name: 'Guidance Counselor' },
    { name: 'guidance_clerk', display_name: 'Guidance Clerk' },
    { name: 'guidance_support_staff', display_name: 'Guidance Support' },
    {
        name: 'institutional_admin',
        display_name: 'Institutional Administrator',
    },
    { name: 'hr_administrator', display_name: 'Staffing / HR Administrator' },
];
const cycles = [{ code: 'AY27', name: '2027-2028', is_active: true }];
const programs = [
    { code: 'BSIT', name: 'Information Technology' },
    { code: 'BSCS', name: 'Computer Science' },
];

let uuidCounter = 0;
beforeEach(() => {
    uuidCounter = 0;
    vi.stubGlobal('fetch', vi.fn());
    vi.stubGlobal('crypto', {
        ...crypto,
        randomUUID: vi.fn(
            () =>
                `00000000-0000-4000-8000-${String(++uuidCounter).padStart(12, '0')}`,
        ),
    });
    document.body.innerHTML = '<meta name="csrf-token" content="test">';
});
afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
});

it('keeps one-time issued vouchers visible through parent-prop reload and submits stable operation identities', async () => {
    const fetchMock = vi.mocked(fetch);
    fetchMock.mockImplementationOnce(async (_url, init) => {
        const payload = JSON.parse(String(init?.body));
        return {
            ok: true,
            json: async () => ({
                rows: [
                    {
                        operation_id: payload.recipients[0].operation_id,
                        user_id: 5,
                        name: 'Sam Staff',
                        office: 'program',
                        status: 'issued',
                        public_reference: 'REF-5',
                        token: 'one-time-token',
                        fallback: 'ABCD-EFGH',
                        expires_at_display: 'Never',
                        print_hash: 'hash',
                    },
                ],
            }),
        } as Response;
    });
    const onSuccess = vi.fn();
    const view = render(FastOnboardingModal, {
        props: {
            open: true,
            cycles,
            programs,
            roleOptions: roles,
            can_full_hr: true,
            onSuccess,
        },
    });
    await fireEvent.input(screen.getByLabelText('First name for row 1'), {
        target: { value: 'Sam' },
    });
    await fireEvent.input(screen.getByLabelText('Last name for row 1'), {
        target: { value: 'Staff' },
    });
    await fireEvent.click(
        screen.getByRole('button', { name: /Commit & Generate Vouchers/ }),
    );
    await waitFor(() => expect(fetchMock).toHaveBeenCalledOnce());
    await waitFor(() => expect(screen.getByText(/ABCD-EFGH/)).toBeTruthy());
    expect(onSuccess).toHaveBeenCalledOnce();
    const request = JSON.parse(fetchMock.mock.calls[0][1]?.body as string);
    expect(request.recipients[0]).toMatchObject({
        first_name: 'Sam',
        last_name: 'Staff',
    });
    const rowId = request.recipients[0].operation_id;
    const batchId = request.operation_id;

    await view.rerender({
        open: true,
        cycles: [{ ...cycles[0], name: 'Changed after reload' }],
        programs,
        roleOptions: roles,
        can_full_hr: true,
    });
    expect(screen.getByText(/ABCD-EFGH/)).toBeTruthy();
    expect(screen.queryByPlaceholderText('First name')).toBeNull();
    expect(batchId).toBeTruthy();
    expect(rowId).toBeTruthy();
});

it('resets incompatible office role, corrects failed and conflicted rows, and keeps callbacks and operation identities correct', async () => {
    const fetchMock = vi.mocked(fetch);
    fetchMock.mockImplementationOnce(async (_url, init) => {
        const payload = JSON.parse(String(init?.body));
        return {
            ok: true,
            json: async () => ({
                rows: [
                    {
                        operation_id: payload.recipients[0].operation_id,
                        first_name: 'Ada',
                        middle_name: 'Augusta',
                        last_name: 'Lovelace',
                        suffix: '',
                        office: 'registrar',
                        status: 'failed',
                        message: 'Correct role and retry.',
                    },
                    {
                        operation_id: 'other-operation',
                        first_name: 'Lin',
                        middle_name: '',
                        last_name: 'Chen',
                        suffix: '',
                        office: 'registrar',
                        status: 'already_committed',
                        message: 'Previously provisioned.',
                    },
                    {
                        operation_id: 'old-conflict-id',
                        first_name: 'Max',
                        middle_name: 'Alan',
                        last_name: 'Planck',
                        suffix: 'Jr.',
                        office: 'registrar',
                        status: 'conflicted',
                        message: 'Use a fresh operation identity.',
                    },
                ],
            }),
        } as Response;
    });
    fetchMock.mockImplementationOnce(async (_url, init) => {
        const payload = JSON.parse(String(init?.body));
        return {
            ok: true,
            json: async () => ({
                rows: payload.recipients.map(
                    (
                        row: {
                            operation_id: string;
                            name: string;
                            office: string;
                        },
                        index: number,
                    ) => ({
                        operation_id: row.operation_id,
                        name: row.name,
                        office: row.office,
                        status: 'issued',
                        user_id: index + 8,
                        public_reference: `REF-${index + 8}`,
                        token: `token-${index}`,
                        fallback: `CODE-${index}`,
                        print_hash: 'hash',
                    }),
                ),
            }),
        } as Response;
    });
    const onSuccess = vi.fn();
    render(FastOnboardingModal, {
        props: {
            open: true,
            cycles,
            programs,
            roleOptions: roles,
            can_full_hr: true,
            onSuccess,
        },
    });
    await fireEvent.input(screen.getByLabelText('First name for row 1'), {
        target: { value: 'Ada' },
    });
    await fireEvent.input(screen.getByLabelText('Last name for row 1'), {
        target: { value: 'Lovelace' },
    });
    const selects = screen.getAllByRole('combobox');
    await fireEvent.change(selects[2], { target: { value: 'guidance' } });
    expect(
        Array.from(selects[3].querySelectorAll('option')).map(
            (option) => option.value,
        ),
    ).toEqual([
        'guidance_counselor',
        'guidance_clerk',
        'guidance_support_staff',
    ]);
    await fireEvent.change(selects[2], { target: { value: 'registrar' } });
    expect(
        Array.from(selects[3].querySelectorAll('option')).map(
            (option) => option.value,
        ),
    ).toEqual([
        'registrar_admin',
        'registrar_clerk',
        'registrar_support_staff',
    ]);
    await fireEvent.click(
        screen.getByRole('button', { name: /Commit & Generate Vouchers/ }),
    );
    await waitFor(() => expect(screen.getByText('failed')).toBeTruthy());
    expect(screen.getByText('already committed')).toBeTruthy();
    expect(screen.getByText('conflicted')).toBeTruthy();
    expect(
        screen.getByText(/one-time voucher details cannot be recovered/i),
    ).toBeTruthy();
    expect(onSuccess).toHaveBeenCalledOnce();
    const firstRequest = JSON.parse(fetchMock.mock.calls[0][1]?.body as string);
    const correctionButtons = screen.getAllByRole('button', {
        name: 'Correct this row',
    });
    await fireEvent.click(correctionButtons[1]);
    expect(
        (
            screen.getByRole('combobox', {
                name: 'Role for row 2',
            }) as HTMLSelectElement
        ).value,
    ).toBe('registrar_admin');
    await fireEvent.click(
        screen.getByRole('button', { name: /Commit & Generate Vouchers/ }),
    );
    await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(2));
    const retryRequest = JSON.parse(fetchMock.mock.calls[1][1]?.body as string);
    expect(retryRequest.operation_id).not.toBe(firstRequest.operation_id);
    expect(retryRequest.recipients[0].operation_id).toBe(
        firstRequest.recipients[0].operation_id,
    );
    expect(retryRequest.recipients[1].operation_id).not.toBe('old-conflict-id');
    expect(retryRequest.recipients[1]).toMatchObject({
        first_name: 'Max',
        middle_name: 'Alan',
        last_name: 'Planck',
        suffix: 'Jr.',
    });
    await waitFor(() => expect(onSuccess).toHaveBeenCalledTimes(2));
    expect(screen.queryByRole('option', { name: 'Dean' })).toBeNull();
});

it('excludes inactive, unmanaged, and self targets while preserving multi-program rotation selections', async () => {
    const personnel = [
        {
            id: 1,
            name: 'Eligible',
            office: 'program',
            status: 'active',
            can_manage_user: true,
            is_self: false,
            program_codes: ['BSIT', 'BSCS'],
        },
        {
            id: 2,
            name: 'Self',
            office: 'program',
            status: 'active',
            can_manage_user: true,
            is_self: true,
            program_codes: [],
        },
        {
            id: 3,
            name: 'Inactive',
            office: 'program',
            status: 'inactive',
            can_manage_user: true,
            is_self: false,
            program_codes: [],
        },
        {
            id: 4,
            name: 'Unmanageable',
            office: 'program',
            status: 'active',
            can_manage_user: false,
            is_self: false,
            program_codes: [],
        },
    ];
    const fetchMock = vi.mocked(fetch);
    fetchMock.mockResolvedValueOnce({
        ok: true,
        json: async () => ({ retained: 0, rotated: 1, archived: 0 }),
    } as Response);
    render(RolloverModal, {
        props: { open: true, cycles, programs, personnel },
    });
    expect(screen.getByText('Eligible')).toBeTruthy();
    expect(screen.queryByText('Self')).toBeNull();
    expect(screen.queryByText('Inactive')).toBeNull();
    expect(screen.queryByText('Unmanageable')).toBeNull();
    await fireEvent.change(
        screen.getByRole('combobox', { name: 'Disposition for Eligible' }),
        { target: { value: 'rotate' } },
    );
    const programPicker = screen.getByRole('listbox', {
        name: 'Programs for Eligible',
    });
    expect(
        Array.from(programPicker.querySelectorAll('option'))
            .filter((option) => (option as HTMLOptionElement).selected)
            .map((option) => (option as HTMLOptionElement).value),
    ).toEqual(['BSIT', 'BSCS']);
    await fireEvent.click(
        screen.getByRole('button', { name: /Confirm Rollover/ }),
    );
    await waitFor(() => expect(fetchMock).toHaveBeenCalledOnce());
    const payload = JSON.parse(fetchMock.mock.calls[0][1]?.body as string);
    expect(payload.dispositions).toEqual([
        { user_id: 1, disposition: 'rotate', program_codes: ['BSIT', 'BSCS'] },
    ]);
});
it('does not silently omit a partially entered staff row from fast onboarding', async () => {
    const fetchMock = vi.mocked(fetch);
    render(FastOnboardingModal, {
        props: {
            open: true,
            cycles,
            programs,
            roleOptions: roles,
            can_full_hr: true,
        },
    });
    await fireEvent.input(screen.getByLabelText('First name for row 1'), {
        target: { value: 'Sam' },
    });
    await fireEvent.input(screen.getByLabelText('Last name for row 1'), {
        target: { value: 'Staff' },
    });
    await fireEvent.click(
        screen.getByRole('button', { name: 'Add Another Staff Row' }),
    );
    await fireEvent.input(screen.getByLabelText('First name for row 2'), {
        target: { value: 'Incomplete' },
    });
    expect(
        screen.getByRole('button', { name: /Commit & Generate Vouchers/ }),
    ).toHaveProperty('disabled', true);
    expect(fetchMock).not.toHaveBeenCalled();
});

it('toggles fast onboarding voucher printing between per-office segregation and combined sheets', async () => {
    const fetchMock = vi.mocked(fetch);
    fetchMock
        .mockImplementationOnce(async (_url, init) => {
            const payload = JSON.parse(String(init?.body));
            return {
                ok: true,
                json: async () => ({
                    rows: [
                        {
                            operation_id: payload.recipients[0].operation_id,
                            user_id: 5,
                            name: 'David Datu Sarmiento',
                            office: 'admin',
                            status: 'issued',
                            public_reference: '4UMS5L3RET',
                            token: '0123456789abcdef0123456789abcdef',
                            fallback: 'DDSO-XSP2',
                            expires_at_display: 'No calendar expiry',
                            print_hash: 'hash',
                        },
                    ],
                }),
            } as Response;
        })
        .mockResolvedValue({
            ok: true,
            blob: async () =>
                new Blob(['<html></html>'], { type: 'text/html' }),
        } as Response);

    vi.stubGlobal('URL', {
        createObjectURL: vi.fn(() => 'blob:print-test'),
        revokeObjectURL: vi.fn(),
    });
    vi.stubGlobal('open', vi.fn());

    render(FastOnboardingModal, {
        props: {
            open: true,
            cycles,
            programs,
            roleOptions: roles,
            can_full_hr: true,
        },
    });
    await fireEvent.input(screen.getByLabelText('First name for row 1'), {
        target: { value: 'David' },
    });
    await fireEvent.input(screen.getByLabelText('Last name for row 1'), {
        target: { value: 'Sarmiento' },
    });
    await fireEvent.click(
        screen.getByRole('button', { name: /Commit & Generate Vouchers/ }),
    );
    await waitFor(() => expect(screen.getByText(/DDSO-XSP2/)).toBeTruthy());

    await fireEvent.click(
        screen.getByRole('button', { name: 'Print Grouped Slips (A4)' }),
    );
    await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(2));
    expect(JSON.parse(String(fetchMock.mock.calls[1][1]?.body)).layout).toBe(
        'grouped',
    );

    await fireEvent.click(
        screen.getByRole('button', { name: 'Combine all offices' }),
    );
    await fireEvent.click(
        screen.getByRole('button', { name: 'Print Combined Slips (A4)' }),
    );
    await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(3));
    expect(JSON.parse(String(fetchMock.mock.calls[2][1]?.body)).layout).toBe(
        'combined',
    );
});
