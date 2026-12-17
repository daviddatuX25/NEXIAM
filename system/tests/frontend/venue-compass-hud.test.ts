// @vitest-environment jsdom

import { act, cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import * as Leaflet from 'leaflet';
import VenueCompassHud from '../../resources/js/Components/Wayfinding/VenueCompassHud.svelte';
const mapEvents = vi.hoisted(() => ({
    click: null as null | ((event: Leaflet.LeafletMouseEvent) => void),
}));

function dispatchMapClick(latitude: number, longitude: number): void {
    const click = mapEvents.click;
    if (!click) {
        throw new Error('The adjusted map must register its click handler.');
    }
    click({
        type: 'click',
        popup: null,
        target: null,
        sourceTarget: null,
        propagatedFrom: null,
        layer: null,
        latlng: Leaflet.latLng(latitude, longitude),
        layerPoint: Leaflet.point(0, 0),
        containerPoint: Leaflet.point(0, 0),
        originalEvent: new MouseEvent('click'),
    });
}
vi.mock('leaflet', () => {
    const map = {
        setView: vi.fn().mockReturnThis(),
        fitBounds: vi.fn().mockReturnThis(),
        addLayer: vi.fn().mockReturnThis(),
        remove: vi.fn(),
        on: vi.fn((eventName: string, handler: (event: Leaflet.LeafletMouseEvent) => void) => {
            if (eventName === 'click') {
                mapEvents.click = handler;
            }
        }),
        off: vi.fn().mockReturnThis(),
        invalidateSize: vi.fn().mockReturnThis(),
    };
    const layer = {
        addTo: vi.fn().mockReturnThis(),
        bindPopup: vi.fn().mockReturnThis(),
        on: vi.fn().mockReturnThis(),
        setLatLng: vi.fn().mockReturnThis(),
        remove: vi.fn(),
    };
    const route = {
        addTo: vi.fn().mockReturnThis(),
        setLatLngs: vi.fn().mockReturnThis(),
        remove: vi.fn(),
    };
    const leaflet = {
        map: vi.fn(() => map),
        tileLayer: vi.fn(() => layer),
        marker: vi.fn(() => layer),
        polyline: vi.fn(() => route),
        latLng: vi.fn((lat: number, lng: number) => ({ lat, lng })),
        point: vi.fn((x: number, y: number) => ({ x, y })),
    };

    return { ...leaflet, default: leaflet };
});


beforeEach(() => {
    mapEvents.click = null;
    vi.clearAllMocks();
    window.matchMedia = vi.fn().mockReturnValue({
        matches: false,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
    });
    if (typeof HTMLElement.prototype.animate !== 'function') {
        HTMLElement.prototype.animate = vi.fn().mockReturnValue({
            finished: Promise.resolve(),
            cancel: vi.fn(),
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
        });
    }
});

const venues = [
    { id: 1, code: 'ITBR-106', name: 'Guidance Office', building_name: 'IT Building' },
    { id: 2, code: 'LIB-201', name: 'Library', building_name: 'Library' },
];

afterEach(() => {
    cleanup();
    localStorage.clear();
    vi.unstubAllGlobals();
});

describe('VenueCompassHud destinations', () => {
    it('offers destination-only Google Maps navigation without sharing origin or applicant context', async () => {
        localStorage.setItem('nexiam_wayfinding_consent_v1', 'granted');
        vi.stubGlobal('navigator', { geolocation: undefined });
        const fetchMock = vi.fn().mockResolvedValue({ json: async () => [] });
        vi.stubGlobal('fetch', fetchMock);
        render(VenueCompassHud, {
            open: true,
            venue: { ...venues[0], latitude: 14.002, longitude: 120 },
            onClose: vi.fn(),
        });

        const link = await screen.findByRole('link', { name: 'Open destination in Google Maps (external)' });
        const url = new URL(link.getAttribute('href')!);
        expect(url.origin).toBe('https://www.google.com');
        expect(url.pathname).toBe('/maps/dir/');
        expect([...url.searchParams.keys()]).toEqual(['api', 'destination']);
        expect(url.searchParams.get('destination')).toBe('14.002,120');
        expect(link.getAttribute('rel')).toBe('noopener noreferrer');
        expect(link.getAttribute('referrerpolicy')).toBe('no-referrer');
        expect(fetchMock.mock.calls.some(([url]) => String(url).includes('google.com'))).toBe(false);
    });

    it.each([
        [null, 120], ['', 120], [95, 120], [14, 181], ['not-a-coordinate', 120],
    ])('withholds external navigation for invalid destination coordinates %s, %s', async (latitude, longitude) => {
        localStorage.setItem('nexiam_wayfinding_consent_v1', 'granted');
        vi.stubGlobal('navigator', { geolocation: undefined });
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => [] }));
        render(VenueCompassHud, { open: true, venue: { ...venues[0], latitude, longitude }, onClose: vi.fn() });

        expect(screen.queryByRole('link', { name: 'Open destination in Google Maps (external)' })).toBeNull();
    });
    it('opens the requested department office from the loaded directory without selecting another venue', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => venues }));
        render(VenueCompassHud, { open: true, roomId: 2, onClose: vi.fn() });

        expect(await screen.findByRole('dialog', { name: 'Library' })).toBeTruthy();
        expect(screen.queryByRole('dialog', { name: 'Guidance Office' })).toBeNull();
        expect(screen.getByRole('button', { name: 'Back to Map' })).toBeTruthy();
    });

    it('keeps the directory available when a requested office is no longer listed', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => venues }));
        render(VenueCompassHud, { open: true, roomId: 999, onClose: vi.fn() });

        expect(await screen.findByRole('status')).toHaveProperty('textContent', expect.stringContaining('not available'));
        expect(screen.getByRole('dialog', { name: 'Campus Compass' })).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Back to Map' })).toBeNull();
    });

    it('renders the locked venue name and code', () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => [] }));
        render(VenueCompassHud, { open: true, venue: venues[0], onClose: vi.fn() });

        expect(screen.getByText('Guidance Office')).toBeTruthy();
        expect(screen.getByText('IT Building')).toBeTruthy();
    });

    it('shows a destination directory without preselecting a venue', async () => {
        const fetchMock = vi.fn().mockResolvedValue({ json: async () => venues });
        vi.stubGlobal('fetch', fetchMock);
        render(VenueCompassHud, { open: true, venue: null, onClose: vi.fn() });

        await waitFor(() => expect(fetchMock).toHaveBeenCalledWith('/api/wayfinding/venues'));
        expect(screen.getAllByText('Campus Compass').length).toBeGreaterThan(0);
        expect(screen.getByText('Select a Destination')).toBeTruthy();
        expect(await screen.findByRole('button', { name: /Guidance Office.*ITBR-106/ })).toBeTruthy();
        expect(screen.getByRole('button', { name: /Library.*LIB-201/ })).toBeTruthy();

        const map = await screen.findByRole('application', { name: 'Interactive campus map' });
        await fireEvent.click(screen.getByRole('button', { name: /Library.*LIB-201/ }));
        expect(screen.getAllByText('Library').length).toBeGreaterThan(0);
        expect(screen.getByRole('button', { name: 'Back to Map' })).toBeTruthy();
        expect(screen.getByRole('application', { name: 'Interactive campus map' })).toBe(map);
    });
    it('navigates back to map view using Back to Map button', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => venues }));
        render(VenueCompassHud, { open: true, venue: null, onClose: vi.fn() });

        const map = await screen.findByRole('application', { name: 'Interactive campus map' });
        await fireEvent.click(await screen.findByRole('button', { name: /Library.*LIB-201/ }));
        await fireEvent.click(screen.getByRole('button', { name: 'Back to Map' }));

        expect(screen.getByText('Select a Destination')).toBeTruthy();
        expect(screen.getByRole('button', { name: /Library.*LIB-201/ })).toBeTruthy();
        expect(screen.getByRole('application', { name: 'Interactive campus map' })).toBe(map);
    });
    it('renders a dynamic route polyline when user and destination coordinates are active', async () => {
        localStorage.setItem('nexiam_wayfinding_consent_v1', 'granted');
        vi.stubGlobal('DeviceOrientationEvent', class {});
        vi.stubGlobal('navigator', {
            geolocation: {
                watchPosition: vi.fn((onSuccess: (position: { coords: { latitude: number; longitude: number; accuracy: number } }) => void) => {
                    onSuccess({ coords: { latitude: 14, longitude: 120, accuracy: 5 } });
                    return 1;
                }),
                clearWatch: vi.fn(),
            },
        });
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => [] }));
        render(VenueCompassHud, {
            open: true,
            venue: { ...venues[0], latitude: 14.001, longitude: 120.001 },
            onClose: vi.fn(),
        });

        await waitFor(() => expect(vi.mocked(Leaflet.polyline)).toHaveBeenCalledWith(
            [[14, 120], [14.001, 120.001]],
            expect.objectContaining({ dashArray: '6, 8' }),
        ));
    });

    it('switches to doorstep view when distance is within 18m', async () => {
        localStorage.setItem('nexiam_wayfinding_consent_v1', 'granted');
        vi.stubGlobal('DeviceOrientationEvent', class {});
        vi.stubGlobal('navigator', {
            geolocation: {
                watchPosition: vi.fn((onSuccess: (position: { coords: { latitude: number; longitude: number; accuracy: number } }) => void) => {
                    onSuccess({ coords: { latitude: 14, longitude: 120, accuracy: 5 } });
                    return 1;
                }),
                clearWatch: vi.fn(),
            },
        });
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => [] }));
        render(VenueCompassHud, {
            open: true,
            venue: { ...venues[0], latitude: 14, longitude: 120 },
            onClose: vi.fn(),
        });

        expect(await screen.findByText('Near Venue')).toBeTruthy();
        expect(screen.getByText('GPS places you near the entrance! Match the door photo and sign before checking in.')).toBeTruthy();
        await waitFor(() => expect(vi.mocked(Leaflet.map)).toHaveBeenCalled());
        await waitFor(() => expect(vi.mocked(Leaflet.map).mock.results[0]?.value.setView).toHaveBeenCalledWith([14, 120], 19));
    });

    it('opens expanded door photo lightbox when Expand Photo is clicked', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => [] }));
        render(VenueCompassHud, {
            open: true,
            venue: { ...venues[0], photo_url: '/entrance.jpg' },
            onClose: vi.fn(),
        });

        await fireEvent.click(screen.getByRole('button', { name: 'Expand door photo' }));
        expect(screen.getByRole('dialog', { name: /entrance photo/i })).toBeTruthy();
    });

    it('reports unavailable GPS instead of claiming ON TRACK or arrival', async () => {
        localStorage.setItem('nexiam_wayfinding_consent_v1', 'granted');
        vi.stubGlobal('navigator', { geolocation: undefined });
        vi.stubGlobal('DeviceOrientationEvent', class {});
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => [] }));
        render(VenueCompassHud, { open: true, venue: venues[0], onClose: vi.fn() });

        expect(screen.getAllByText('GPS Unavailable').length).toBeGreaterThan(0);
        expect(screen.queryByText('⚡ ON TRACK')).toBeNull();
        expect(screen.queryByText(/You’ve arrived|You've arrived/)).toBeNull();
        expect(screen.getByText('Location is unavailable. You can still use the entrance photo and landmark directions.')).toBeTruthy();
        const header = screen.getByRole('dialog').querySelector('header');
        expect(header).not.toBeNull();
        expect(header?.textContent).toContain('Back to Map');
        expect(header?.textContent).toContain('Guidance Office');
        expect(within(header as HTMLElement).getByRole('button', { name: 'Close wayfinding' })).toBeTruthy();
        expect(within(header as HTMLElement).queryByText('GPS Unavailable')).toBeNull();
    });

    it('labels weak GPS honestly and avoids arrival claims', async () => {
        localStorage.setItem('nexiam_wayfinding_consent_v1', 'granted');
        vi.stubGlobal('DeviceOrientationEvent', class {});
        vi.stubGlobal('navigator', {
            geolocation: {
                watchPosition: vi.fn((onSuccess: (position: { coords: { latitude: number; longitude: number; accuracy: number } }) => void) => {
                    onSuccess({ coords: { latitude: 14, longitude: 120, accuracy: 30 } });
                    return 1;
                }),
                clearWatch: vi.fn(),
            },
        });
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => [] }));
        render(VenueCompassHud, {
            open: true,
            venue: { ...venues[0], latitude: 14, longitude: 120 },
            onClose: vi.fn(),
        });

        expect(screen.getAllByText('Weak GPS (±30m)').length).toBeGreaterThan(0);
        expect(screen.getByText('GPS is too imprecise indoors for reliable direction. Use the entrance photo and landmarks.')).toBeTruthy();
        expect(screen.queryByText(/GPS places you near the entrance|You’ve arrived|You've arrived/)).toBeNull();
    });

    it('keeps the HUD open in Manual Landmark Mode after declining consent', async () => {
        const onClose = vi.fn();
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => [] }));
        render(VenueCompassHud, { open: true, venue: venues[0], onClose });

        await fireEvent.click(screen.getByRole('button', { name: /Browse Manually/i }));

        expect(onClose).not.toHaveBeenCalled();
        expect(screen.getAllByText('Manual Landmark Mode').length).toBeGreaterThan(0);
        expect(screen.getByText('Here is what the entrance looks like so you can spot it when you arrive.')).toBeTruthy();
    });
    it('map container remains mounted during venue navigation', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => venues }));
        render(VenueCompassHud, { open: true, venue: null, onClose: vi.fn() });

        const map = await screen.findByRole('application', { name: 'Interactive campus map' });
        await fireEvent.click(await screen.findByRole('button', { name: /Library.*LIB-201/ }));

        expect(screen.getByRole('application', { name: 'Interactive campus map' })).toBe(map);
        expect(screen.getByRole('button', { name: 'Back to Map' })).toBeTruthy();
    });
    it('toggles map orientation between heads up and north up', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => [] }));
        render(VenueCompassHud, { open: true, venue: venues[0], onClose: vi.fn() });

        const orientationToggle = await screen.findByRole('button', { name: /heads up|north up/i });
        const initialLabel = orientationToggle.getAttribute('aria-label') ?? orientationToggle.textContent ?? '';
        await fireEvent.click(orientationToggle);

        const updatedToggle = screen.getByRole('button', { name: /heads up|north up/i });
        const updatedLabel = updatedToggle.getAttribute('aria-label') ?? updatedToggle.textContent ?? '';
        expect(updatedLabel).not.toBe(initialLabel);
        expect(updatedLabel).toMatch(/heads up|north up/i);
    });

    it('displays turn instruction guidance based on relative angle', async () => {
        localStorage.setItem('nexiam_wayfinding_consent_v1', 'granted');
        vi.stubGlobal('DeviceOrientationEvent', class {});
        vi.stubGlobal('navigator', {
            geolocation: {
                watchPosition: vi.fn((onSuccess: (position: { coords: { latitude: number; longitude: number; accuracy: number } }) => void) => {
                    onSuccess({ coords: { latitude: 14, longitude: 120, accuracy: 5 } });
                    return 1;
                }),
                clearWatch: vi.fn(),
            },
        });
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => [] }));
        render(VenueCompassHud, {
            open: true,
            venue: { ...venues[0], latitude: 14.001, longitude: 120 },
            onClose: vi.fn(),
        });

        expect(await screen.findByText(/Straight Ahead|Bear Right|Turn Right|Turn Around|Turn Left|Bear Left/i)).toBeTruthy();
        expect(screen.getByLabelText(/Compass direction/i)).toBeTruthy();
        expect(screen.getByText('N')).toBeTruthy();
    });

    it('keeps manual pin accuracy separate from live GPS and restores the latest GPS fix on reset', async () => {
        localStorage.setItem('nexiam_wayfinding_consent_v1', 'granted');
        let onGpsUpdate: ((position: { coords: { latitude: number; longitude: number; accuracy: number } }) => void) | undefined;
        vi.stubGlobal('navigator', {
            geolocation: {
                watchPosition: vi.fn((callback: typeof onGpsUpdate) => {
                    onGpsUpdate = callback;
                    return 1;
                }),
                clearWatch: vi.fn(),
            },
        });
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => [] }));
        const destination = { ...venues[0], latitude: 14.002, longitude: 120 };
        render(VenueCompassHud, { open: true, venue: destination, onClose: vi.fn() });

        await waitFor(() => expect(onGpsUpdate).toBeTypeOf('function'));
        const gpsUpdate = onGpsUpdate!;
        await act(() => {
            gpsUpdate({ coords: { latitude: 14, longitude: 120, accuracy: 5 } });
        });
        await waitFor(() => {
            expect(screen.getByText('GPS accuracy ±5m')).toBeTruthy();
            expect(screen.getByText('222 m')).toBeTruthy();
        });

        await fireEvent.click(await screen.findByRole('button', { name: /adjust my location/i }));
        await waitFor(() => expect(vi.mocked(Leaflet.map)).toHaveBeenCalled());
        dispatchMapClick(14.00205, 120);
        await waitFor(() => {
            expect(screen.getByText(/Manual Location Active/)).toBeTruthy();
            expect(screen.getByText('6 m')).toBeTruthy();
        });

        await act(() => {
            gpsUpdate({ coords: { latitude: 14.0021, longitude: 120, accuracy: 4 } });
        });

        await waitFor(() => {
            expect(screen.getByText('GPS accuracy unavailable for manual location')).toBeTruthy();
            expect(screen.queryByText(/GPS accuracy ±\d+m/)).toBeNull();
            expect(screen.queryByText('Near Venue')).toBeNull();
            expect(screen.queryByText(/GPS places you near the entrance/)).toBeNull();
            expect(screen.getByText('6 m')).toBeTruthy();
        });
        expect(screen.getByText(/Manual Location Active/)).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: 'Reset to GPS' }));
        await waitFor(() => {
            expect(screen.queryByRole('button', { name: 'Reset to GPS' })).toBeNull();
            expect(screen.getByText('11 m')).toBeTruthy();
            expect(screen.getByText('GPS accuracy ±4m')).toBeTruthy();
            expect(screen.getByText('GPS places you near the entrance! Match the door photo and sign before checking in.')).toBeTruthy();
        });
    });

    it('preserves a manual pin after a GPS error and resets to unavailable GPS', async () => {
        localStorage.setItem('nexiam_wayfinding_consent_v1', 'granted');
        let onGpsUpdate: ((position: { coords: { latitude: number; longitude: number; accuracy: number } }) => void) | undefined;
        let onGpsError: (() => void) | undefined;
        vi.stubGlobal('navigator', {
            geolocation: {
                watchPosition: vi.fn((onSuccess: typeof onGpsUpdate, onError: typeof onGpsError) => {
                    onGpsUpdate = onSuccess;
                    onGpsError = onError;
                    return 1;
                }),
                clearWatch: vi.fn(),
            },
        });
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => [] }));
        render(VenueCompassHud, {
            open: true,
            venue: { ...venues[0], latitude: 14.002, longitude: 120 },
            onClose: vi.fn(),
        });

        await waitFor(() => {
            expect(onGpsUpdate).toBeTypeOf('function');
            expect(onGpsError).toBeTypeOf('function');
        });
        const gpsUpdate = onGpsUpdate!;
        const gpsError = onGpsError!;
        await act(() => {
            gpsUpdate({ coords: { latitude: 14, longitude: 120, accuracy: 5 } });
        });
        await waitFor(() => {
            expect(screen.getByText('GPS accuracy ±5m')).toBeTruthy();
            expect(screen.getByText('222 m')).toBeTruthy();
        });

        await fireEvent.click(await screen.findByRole('button', { name: /adjust my location/i }));
        await waitFor(() => expect(vi.mocked(Leaflet.map)).toHaveBeenCalled());
        dispatchMapClick(14.00205, 120);
        await waitFor(() => {
            expect(screen.getByText(/Manual Location Active/)).toBeTruthy();
            expect(screen.getByText('6 m')).toBeTruthy();
        });

        await act(() => {
            gpsError();
        });
        await waitFor(() => {
            expect(screen.getByText('GPS accuracy unavailable for manual location')).toBeTruthy();
            expect(screen.getByText('6 m')).toBeTruthy();
        });
        expect(screen.getByText(/Manual Location Active/)).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: 'Reset to GPS' }));
        await waitFor(() => {
            expect(screen.queryByRole('button', { name: 'Reset to GPS' })).toBeNull();
            expect(screen.queryByText('GPS accuracy unavailable for manual location')).toBeNull();
            expect(screen.getByText('GPS accuracy unavailable')).toBeTruthy();
            expect(screen.getByText('Distance unavailable')).toBeTruthy();
            expect(screen.getByText('Location is unavailable. You can still use the entrance photo and landmark directions.')).toBeTruthy();
        });
    });


    it('allows manual location adjustment on map tap', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ json: async () => [] }));
        render(VenueCompassHud, { open: true, venue: venues[0], onClose: vi.fn() });

        await fireEvent.click(await screen.findByRole('button', { name: /adjust my location/i }));

        await waitFor(() => expect(vi.mocked(Leaflet.map)).toHaveBeenCalled());
        expect(mapEvents.click).toBeTypeOf('function');
        dispatchMapClick(14.123, 120.456);

        await waitFor(() => expect(vi.mocked(Leaflet.marker)).toHaveBeenCalledWith(
            [14.123, 120.456],
            expect.objectContaining({ title: 'Your location' }),
        ));
    });
});
