// @vitest-environment jsdom

import {
    cleanup,
    fireEvent,
    render,
    screen,
    waitFor,
} from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import SchoolAddressInput from '../../resources/js/Components/SchoolAddressInput.svelte';
import type { AddressProvider } from '../../resources/js/lib/address/types';

afterEach(() => cleanup());

const provider: AddressProvider = {
    getRegions: vi.fn(async () => [
        { code: '0100000000', name: 'Ilocos Region' },
    ]),
    getProvinces: vi.fn(async () => [{ code: 'PH-IS', name: 'Ilocos Sur' }]),
    getCities: vi.fn(async () => [{ code: 'PH-TAG', name: 'Tagudin' }]),
    getBarangays: vi.fn(async () => [{ code: 'PH-POB', name: 'Poblacion' }]),
    getZipCode: vi.fn(async () => '2714'),
};

describe('SchoolAddressInput', () => {
    it('composes selected locality with optional barangay and house/street details', async () => {
        render(SchoolAddressInput, {
            props: {
                id: 'school-address',
                label: 'School address',
                provider,
                value: '',
            },
        });

        const region = await screen.findByLabelText('Region');
        await screen.findByRole('option', { name: 'Ilocos Region' });
        await fireEvent.change(region, { target: { value: '0100000000' } });
        const province = screen.getByLabelText('Province');
        await waitFor(() =>
            expect((province as HTMLSelectElement).disabled).toBe(false),
        );
        await screen.findByRole('option', { name: 'Ilocos Sur' });
        await fireEvent.change(province, { target: { value: 'PH-IS' } });
        const city = screen.getByLabelText('City / Municipality');
        await waitFor(() =>
            expect((city as HTMLSelectElement).disabled).toBe(false),
        );
        await screen.findByRole('option', { name: 'Tagudin' });
        await fireEvent.change(city, { target: { value: 'PH-TAG' } });

        await waitFor(() =>
            expect(
                screen.getByRole('textbox', { name: 'School address' }),
            ).toHaveProperty('value', 'Tagudin, Ilocos Sur, 2714'),
        );
        expect(
            (screen.getByLabelText('Barangay') as HTMLSelectElement).required,
        ).toBe(false);
        expect(
            (screen.getByLabelText(/House No. \/ Street/) as HTMLInputElement)
                .required,
        ).toBe(false);
        await fireEvent.change(screen.getByLabelText('Barangay'), {
            target: { value: 'PH-POB' },
        });
        await waitFor(() =>
            expect(
                screen.getByRole('textbox', { name: 'School address' }),
            ).toHaveProperty(
                'value',
                'Brgy. Poblacion, Tagudin, Ilocos Sur, 2714',
            ),
        );
        await fireEvent.input(screen.getByLabelText(/House No. \/ Street/), {
            target: { value: '12 Rizal St.' },
        });
        expect(
            screen.getByRole('textbox', { name: 'School address' }),
        ).toHaveProperty(
            'value',
            '12 Rizal St., Brgy. Poblacion, Tagudin, Ilocos Sur, 2714',
        );
    });

    it('keeps supplied text visible and editable without replacing it during mount', async () => {
        render(SchoolAddressInput, {
            props: {
                id: 'school-address',
                label: 'School address',
                provider,
                value: 'Old Provincial Road, Tagudin, Ilocos Sur',
            },
        });

        const address = await screen.findByRole('textbox', {
            name: 'School address',
        });
        expect(address).toHaveProperty(
            'value',
            'Old Provincial Road, Tagudin, Ilocos Sur',
        );
        await fireEvent.input(address, {
            target: { value: 'Updated school address' },
        });
        expect(address).toHaveProperty('value', 'Updated school address');
    });

    it('retains optional house or street text without demanding a complete locality', async () => {
        render(SchoolAddressInput, {
            props: {
                id: 'school-address',
                label: 'School address',
                provider,
                value: '',
                required: false,
            },
        });

        const address = await screen.findByRole('textbox', {
            name: 'School address',
        });
        expect((address as HTMLInputElement).checkValidity()).toBe(true);
        await fireEvent.input(screen.getByLabelText(/House No. \/ Street/), {
            target: { value: '12 Rizal St.' },
        });
        await waitFor(() =>
            expect(address).toHaveProperty('value', '12 Rizal St.'),
        );
    });

    it('replaces stale locality when an upstream selection changes', async () => {
        const multiRegionProvider: AddressProvider = {
            ...provider,
            getRegions: vi.fn(async () => [
                { code: '0100000000', name: 'Ilocos Region' },
                { code: '0200000000', name: 'Cagayan Valley' },
            ]),
            getProvinces: vi.fn(async (regionCode: string) =>
                regionCode === '0100000000'
                    ? [{ code: 'PH-IS', name: 'Ilocos Sur' }]
                    : [{ code: 'PH-NE', name: 'Nueva Ecija' }],
            ),
            getCities: vi.fn(async (provinceCode: string) =>
                provinceCode === 'PH-IS'
                    ? [{ code: 'PH-TAG', name: 'Tagudin' }]
                    : [{ code: 'PH-CAB', name: 'Cabanatuan City' }],
            ),
        };
        render(SchoolAddressInput, {
            props: {
                id: 'school-address',
                label: 'School address',
                provider: multiRegionProvider,
                value: '',
            },
        });

        const region = await screen.findByLabelText('Region');
        await screen.findByRole('option', { name: 'Ilocos Region' });
        await fireEvent.change(region, { target: { value: '0100000000' } });
        await screen.findByRole('option', { name: 'Ilocos Sur' });
        await fireEvent.change(screen.getByLabelText('Province'), {
            target: { value: 'PH-IS' },
        });
        await screen.findByRole('option', { name: 'Tagudin' });
        await fireEvent.change(screen.getByLabelText('City / Municipality'), {
            target: { value: 'PH-TAG' },
        });
        await waitFor(() =>
            expect(
                screen.getByRole('textbox', { name: 'School address' }),
            ).toHaveProperty('value', 'Tagudin, Ilocos Sur, 2714'),
        );

        await fireEvent.change(region, { target: { value: '0200000000' } });
        await waitFor(() =>
            expect(
                screen.getByRole('textbox', { name: 'School address' }),
            ).toHaveProperty('value', ''),
        );
    });
});
