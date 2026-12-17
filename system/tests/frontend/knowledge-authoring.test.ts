// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', async (original) => ({
    ...await original<Record<string, unknown>>(),
    Link: () => null,
    usePage: () => ({ props: { flash: {} } }),
}));
vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({
    default: (anchor: unknown, { children }: { children?: (anchor: unknown) => void }) => children?.(anchor),
}));
vi.mock('@/Components/kit/PageHeaderBar.svelte', () => ({ default: () => null }));
vi.mock('@/Components/kit/Walkthrough/CommunicationsGuideTrigger.svelte', () => ({ default: () => null }));

import KnowledgeCreate from '../../resources/js/Pages/Knowledge/Create.svelte';

afterEach(() => cleanup());

it('lets a FAQ author edit question and answer and inspect the resulting content preview', async () => {
    render(KnowledgeCreate, { props: { workspace: 'faqs', current_office: 'registrar', routes: { index: '/communications/faqs', store: '/communications/faqs' } } });
    await fireEvent.input(screen.getByLabelText('Full Applicant Question'), { target: { value: 'Where should I ask about my application?' } });
    await fireEvent.input(screen.getByLabelText('Official Answer Text'), { target: { value: 'Contact the Registrar through the official inquiry form.' } });
    expect(screen.getByText('Contact the Registrar through the official inquiry form.')).toBeTruthy();
    expect(screen.queryByLabelText('Internal Procedure Content')).toBeNull();
});

it('keeps internal authoring separate from FAQ fields and public publication', () => {
    render(KnowledgeCreate, { props: { workspace: 'internal', current_office: 'registrar', routes: { index: '/communications/policies/internal', store: '/communications/policies/internal' } } });
    expect(screen.getByLabelText('Internal Procedure Content')).toBeTruthy();
    expect(screen.queryByLabelText('Full Applicant Question')).toBeNull();
    expect(screen.queryByRole('checkbox', { name: /publish after saving/i })).toBeNull();
});
