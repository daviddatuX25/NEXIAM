// @vitest-environment jsdom

import { afterEach, expect, it, vi } from 'vitest';
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import PlaceOfBirthSelector from '../../resources/js/Components/PlaceOfBirthSelector.svelte';
import type { AddressProvider } from '../../resources/js/lib/address/types';

afterEach(() => cleanup());

const provider: AddressProvider = {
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
    getBarangays: vi.fn(async () => []),
    getZipCode: vi.fn(async () => null),
};

it('preserves custom birthplace when switching modes and clears a stale location on structured replacement', async () => {
    render(PlaceOfBirthSelector, { props: { provider, value: '', required: true } });

    const region = await screen.findByLabelText('1. Region');
    await waitFor(() => expect((region as HTMLSelectElement).disabled).toBe(false));
    await fireEvent.change(region, { target: { value: '0100000000' } });
    const province = screen.getByLabelText('2. Province') as HTMLSelectElement;
    await waitFor(() => expect(province.disabled).toBe(false));
    await fireEvent.change(province, { target: { value: 'PH-IS' } });
    const city = screen.getByLabelText('3. City / Town') as HTMLSelectElement;
    await waitFor(() => expect(city.disabled).toBe(false));
    await fireEvent.change(city, { target: { value: 'PH-TAG' } });
    expect(screen.getByText('Tagudin, Ilocos Sur')).toBeTruthy();

    await fireEvent.click(screen.getByRole('button', { name: 'Born abroad / enter custom' }));
    const manualInput = screen.getByRole('textbox', { name: /Place of birth/ });
    await fireEvent.input(manualInput, { target: { value: 'Toronto, Canada' } });

    await fireEvent.click(screen.getByRole('button', { name: 'Use Philippine city/province selector' }));
    const replacementRegion = screen.getByLabelText('1. Region') as HTMLSelectElement;
    await fireEvent.change(replacementRegion, { target: { value: '0200000000' } });
    await waitFor(() => expect((screen.getByLabelText('2. Province') as HTMLSelectElement).disabled).toBe(false));
    expect(screen.queryByText('Toronto, Canada')).toBeNull();
    expect(screen.queryByText('Tagudin, Ilocos Sur')).toBeNull();

    await fireEvent.click(screen.getByRole('button', { name: 'Born abroad / enter custom' }));
    expect(screen.getByRole('textbox', { name: /Place of birth/ })).toHaveProperty('value', '');
});

it('offers manual entry when a Philippine region has no province options', async () => {
    const provinceLessProvider: AddressProvider = {
        ...provider,
        getRegions: vi.fn(async () => [{ code: '0100000000', name: 'Ilocos Region' }]),
        getProvinces: vi.fn(async () => []),
        getCities: vi.fn(async () => []),
    };
    render(PlaceOfBirthSelector, { props: { provider: provinceLessProvider, value: '', required: true } });

    const region = await screen.findByLabelText('1. Region');
    await waitFor(() => expect((region as HTMLSelectElement).disabled).toBe(false));
    await fireEvent.change(region, { target: { value: '0100000000' } });
    const notice = await screen.findByRole('status');
    expect(notice.textContent).toMatch(/No province list is available/);
    await fireEvent.click(screen.getByRole('button', { name: 'Born abroad / enter custom' }));
    expect(await screen.findByRole('textbox', { name: /Place of birth/ })).toBeTruthy();
});

it('retains an existing non-PSGC birthplace instead of guessing a Philippine location', async () => {
    render(PlaceOfBirthSelector, { props: { provider, value: 'Toronto, Canada', required: true } });

    const input = await screen.findByRole('textbox', { name: /Place of birth/ });
    expect(input).toHaveProperty('value', 'Toronto, Canada');
    expect(provider.getRegions).toHaveBeenCalled();
    expect(screen.queryByLabelText('1. Region')).toBeNull();
});
