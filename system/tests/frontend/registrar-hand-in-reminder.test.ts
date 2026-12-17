// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import RegistrarHandInReminder from '../../resources/js/Components/Admission/RegistrarHandInReminder.svelte';

afterEach(() => {
  cleanup();
  vi.restoreAllMocks();
});

describe('Registrar hand-in reminder', () => {
  it('shows only outstanding items, location details, and Wayfinder for a pinned service point', async () => {
    const dispatch = vi.spyOn(window, 'dispatchEvent');
    render(RegistrarHandInReminder, { props: { reminder: {
      outstanding_items: ['Form 138'],
      location: { id: 12, name: 'Registrar Counter', building_name: 'Admin Building', floor_level: 'Ground floor', directions: 'East entrance', coordinates_available: true },
      contact: { phone: '555-0140', email: 'registrar@example.test' },
    } } });

    expect(screen.getByText(/not yet verified by the Registrar/i)).toBeTruthy();
    expect(screen.getByText(/visit campus and bring them to the Registrar/i)).toBeTruthy();
    expect(screen.getByText(/^Already handed an item in\?/i)).toBeTruthy();
    expect(screen.getByText('Form 138')).toBeTruthy();
    expect(screen.getByText(/Hand-in location: Registrar Counter/)).toBeTruthy();
    expect(screen.getByRole('button', { name: 'Open in Wayfinder' })).toBeTruthy();
    await fireEvent.click(screen.getByRole('button', { name: 'Open in Wayfinder' }));
    const event = dispatch.mock.calls[0][0] as CustomEvent;
    expect(event.type).toBe('nexiam:open-wayfinding');
    expect(event.detail).toEqual({ roomId: 12 });
  });

  it('renders repeated requirement labels without treating labels as unique keys', () => {
    render(RegistrarHandInReminder, { props: { reminder: {
      outstanding_items: ['Transcript', 'Transcript'],
      location: null,
      contact: { phone: '555-0140', email: null },
    } } });
    expect(screen.getAllByText('Transcript')).toHaveLength(2);
  });

  it('never opens Wayfinder without valid coordinates and provides contact fallback without a valid room', () => {
    const dispatch = vi.spyOn(window, 'dispatchEvent');
    const { rerender } = render(RegistrarHandInReminder, { props: { reminder: {
      outstanding_items: ['PSA birth certificate'],
      location: { id: 13, name: 'Counter', building_name: null, floor_level: null, directions: null, coordinates_available: false },
      contact: { phone: null, email: 'registrar@example.test' },
    } } });
    expect(screen.getByText(/Hand-in location: Counter/)).toBeTruthy();
    expect(screen.queryByRole('button', { name: 'Open in Wayfinder' })).toBeNull();
    expect(dispatch).not.toHaveBeenCalled();

    rerender({ reminder: {
      outstanding_items: ['PSA birth certificate'], location: null,
      contact: { phone: null, email: 'registrar@example.test' },
    } });
    expect(screen.getByText(/receiving location is unavailable/i)).toBeTruthy();
    expect(screen.getByRole('link', { name: 'registrar@example.test' })).toBeTruthy();
  });

  it('renders nothing when there are no outstanding requirements', () => {
    const { container } = render(RegistrarHandInReminder, { props: { reminder: null } });
    expect(container.querySelector('section')).toBeNull();
  });
});
