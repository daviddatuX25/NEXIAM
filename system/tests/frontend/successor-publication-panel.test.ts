// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';
import SuccessorPublicationPanel from '../../resources/js/Components/admission-support/SuccessorPublicationPanel.svelte';

afterEach(() => {
    cleanup();
    sessionStorage.clear();
    vi.unstubAllGlobals();
});

it('reviews the exact package, retries an uncertain publication unchanged, and activates separately', async () => {
    const requests: Array<{ path: string; method: string; body: Record<string, unknown> | null }> = [];
    const programs = Array.from({ length: 13 }, (_, index) => ({
        program_id: index + 1,
        code: `P${index + 1}`,
        ready: true,
        version: 3,
        relationships: 564,
        revision_identity: `00000000-0000-4000-8000-${String(index + 1).padStart(12, '0')}`,
        content_sha256: 'a'.repeat(64),
        source_sha256: 'c'.repeat(64),
    }));
    let publicationAttempts = 0;
    const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json' },
    });
    vi.stubGlobal('fetch', vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
        const path = new URL(String(input), 'http://localhost').pathname;
        const method = init?.method ?? 'GET';
        const body = init?.body ? JSON.parse(String(init.body)) : null;
        requests.push({ path, method, body });
        if (path.endsWith('/publication-preview')) return json({ status: 'success', initial: true, ready: true, expected_activation_id: null, programs });
        if (path.endsWith('/successor/publish')) {
            publicationAttempts++;
            if (publicationAttempts === 1) return json({ message: 'The response was interrupted.' }, 503);
            return json({ status: 'success', set: { id: 17, version: 1, content_sha256: 'b'.repeat(64) } });
        }
        if (path.endsWith('/activate')) return json({ status: 'success', activation: { id: 9, benchmark_set_id: 17 } });
        return json({ message: 'Unexpected request' }, 404);
    }));
    const activated = vi.fn();
    render(SuccessorPublicationPanel, { props: { cycleId: 2, actorId: 7, canActivate: true, onactivated: activated } });

    await fireEvent.click(screen.getByRole('button', { name: 'Review saved course package' }));
    await screen.findByText(/13 courses · 7,332 included relationships/);
    expect(requests).toHaveLength(1);
    await fireEvent.input(screen.getByLabelText('Publication reason'), { target: { value: 'Approve the reviewed starter package' } });
    await fireEvent.click(screen.getByLabelText('I reviewed these exact course versions and their assumptions.'));
    await fireEvent.click(screen.getByRole('button', { name: 'Publish reviewed package' }));
    const retry = await screen.findByRole('button', { name: 'Retry unchanged request' }) as HTMLButtonElement;
    await waitFor(() => expect(retry.disabled).toBe(false));
    await fireEvent.click(retry);
    await screen.findByText(/Published set #17; not in use/);
    const publish = requests.filter((request) => request.path.endsWith('/successor/publish'));
    expect(publish).toHaveLength(2);
    expect(publish[1].body).toEqual(publish[0].body);
    expect(Object.keys(publish[0].body?.revision_pins_by_program as object)).toHaveLength(13);
    expect((publish[0].body?.revision_pins_by_program as Record<string, any>)['1'].source_sha256).toBe('c'.repeat(64));
    expect(requests.filter((request) => request.path.endsWith('/activate'))).toHaveLength(0);

    await fireEvent.click(screen.getByRole('button', { name: 'Put this published set in use' }));
    await screen.findByText('Set #17 is now in use.');
    expect(requests.find((request) => request.path.endsWith('/activate'))?.body).toMatchObject({
        benchmark_set_id: 17,
        expected_current_activation_id: null,
        expected_content_sha256: 'b'.repeat(64),
    });
    await waitFor(() => expect(activated).toHaveBeenCalledOnce());
});

it('does not permit publication when a required course revision is incomplete', async () => {
    vi.stubGlobal('fetch', vi.fn(async () => new Response(JSON.stringify({
        status: 'success', initial: true, ready: false, expected_activation_id: null,
        programs: [{ program_id: 1, code: 'BSIT', ready: false }],
    }), { status: 200, headers: { 'Content-Type': 'application/json' } })));
    render(SuccessorPublicationPanel, { props: { cycleId: 2, actorId: 7 } });
    await fireEvent.click(screen.getByRole('button', { name: 'Review saved course package' }));
    await screen.findByText('All 13 courses need the exact saved package before publication.');
    expect((screen.getByRole('button', { name: 'Publish reviewed package' }) as HTMLButtonElement).disabled).toBe(true);
});

it('publishes only deliberately selected changed courses after an initial activation', async () => {
    const programs = Array.from({ length: 13 }, (_, index) => ({
        program_id: index + 1, code: `P${index + 1}`, ready: true, changed: index === 1 || index === 2,
        version: 4, relationships: 564,
        revision_identity: `00000000-0000-4000-8000-${String(index + 1).padStart(12, '0')}`,
        content_sha256: 'a'.repeat(64),
        source_sha256: 'c'.repeat(64),
    }));
    const sent: Array<Record<string, unknown>> = [];
    vi.stubGlobal('fetch', vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
        const path = new URL(String(input), 'http://localhost').pathname;
        if (path.endsWith('/publication-preview')) return new Response(JSON.stringify({ status: 'success', initial: false, ready: true, expected_activation_id: 9, programs }), { status: 200 });
        sent.push(JSON.parse(String(init?.body)));
        return new Response(JSON.stringify({ status: 'success', set: { id: 18, version: 2, content_sha256: 'b'.repeat(64) } }), { status: 200 });
    }));
    render(SuccessorPublicationPanel, { props: { cycleId: 2, actorId: 7 } });
    await fireEvent.click(screen.getByRole('button', { name: 'Review saved course package' }));
    await screen.findByText('Select only the changed course versions to publish. Other published courses stay unchanged.');
    await fireEvent.click(screen.getByRole('checkbox', { name: /P2 · version 4/ }));
    await fireEvent.input(screen.getByLabelText('Publication reason'), { target: { value: 'Update BSIT benchmark' } });
    await fireEvent.click(screen.getByLabelText('I reviewed these exact course versions and their assumptions.'));
    await fireEvent.click(screen.getByRole('button', { name: 'Publish reviewed package' }));
    await screen.findByText(/Published set #18; not in use/);
    expect(Object.keys(sent[0].revision_pins_by_program as object)).toEqual(['2']);
    expect(sent[0].expected_activation_id).toBe(9);
});

it('recovers an existing published set for explicit activation without republishing', async () => {
    const programs = Array.from({ length: 13 }, (_, index) => ({ program_id: index + 1, code: `P${index + 1}`, ready: true, changed: false, version: 3, relationships: 564 }));
    const sent: Array<{ path: string; body: Record<string, unknown> }> = [];
    vi.stubGlobal('fetch', vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
        const path = new URL(String(input), 'http://localhost').pathname;
        if (path.endsWith('/publication-preview')) return new Response(JSON.stringify({
            status: 'success', initial: false, ready: false, expected_activation_id: 9, programs,
            active_summary: { programs: 13, relationships: 7332 },
            recoverable_sets: [{ id: 18, version: 2, content_sha256: 'd'.repeat(64) }],
        }), { status: 200 });
        sent.push({ path, body: JSON.parse(String(init?.body)) });
        return new Response(JSON.stringify({ status: 'success', activation: { id: 10, benchmark_set_id: 18 } }), { status: 200 });
    }));
    render(SuccessorPublicationPanel, { props: { cycleId: 2, actorId: 7, canActivate: true } });
    await fireEvent.click(screen.getByRole('button', { name: 'Review saved course package' }));
    expect(await screen.findByText('Active published package: 13 courses · 7,332 relationships.')).toBeTruthy();
    expect(screen.getByText('No saved changes to publish. The active package remains in use.')).toBeTruthy();
    expect(screen.queryByRole('button', { name: 'Publish reviewed package' })).toBeNull();
    await fireEvent.click(await screen.findByRole('button', { name: 'Select set #18 for activation' }));
    expect(sent).toHaveLength(0);
    await fireEvent.click(screen.getByRole('button', { name: 'Put this published set in use' }));
    await screen.findByText('Set #18 is now in use.');
    expect(sent).toHaveLength(1);
    expect(sent[0].path).toContain('/activate');
    expect(sent[0].body).toMatchObject({ benchmark_set_id: 18, expected_current_activation_id: 9, expected_content_sha256: 'd'.repeat(64) });
});
