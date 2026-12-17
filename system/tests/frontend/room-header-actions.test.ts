// @vitest-environment jsdom
import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';

vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return { ...actual, usePage: () => ({ component: 'Setup/Rooms/Show', url: '/setup/rooms/1', props: { auth: { user: { id: 1 } }, errors: {} } }) };
});
vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({ default: (anchor: unknown, { children }: { children?: (anchor: unknown) => void }) => children?.(anchor) }));
import RoomShow from '@/Pages/Setup/Rooms/Show.svelte';

beforeEach(() => vi.stubGlobal('ResizeObserver', class { observe() {} unobserve() {} disconnect() {} }));
afterEach(() => { cleanup(); vi.unstubAllGlobals(); });

it.each([true, false])('renders the room and its state-specific action when active is %s', async (active) => {
    render(RoomShow, { props: { room: { id: 1, name: 'Main Hall', code: 'H1', capacity: 30, space_kind: 'room', is_active: active }, enable_seating_arrangements: true, can_manage_seating_arrangements: true } });
    expect(screen.getByRole('heading', { name: 'Main Hall' })).toBeTruthy();
    expect(screen.getByText(active ? 'Active for scheduling' : 'Inactive')).toBeTruthy();
    await fireEvent.click(screen.getByRole('button', { name: 'Room actions' }));
    await vi.waitFor(() => expect(screen.getByText(active ? 'Deactivate' : 'Activate')).toBeTruthy());
    expect(new URL(screen.getByRole('link', { name: 'Create arrangement' }).getAttribute('href')!, 'http://localhost').pathname).toBe('/setup/seating-arrangements/create');
});
