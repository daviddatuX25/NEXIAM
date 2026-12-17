// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';
import OfficeCoordinationWorkspace from '@/Pages/Messages/OfficeCoordinationWorkspace.svelte';

afterEach(() => { cleanup(); vi.unstubAllGlobals(); vi.restoreAllMocks(); });

function snapshot(id = 'coordination-a') {
    const pagination: { has_older: boolean; before_sequence: string | null } = { has_older: false, before_sequence: null };
    return {
        conversation: { id, subject: `Topic ${id}`, origin_office: 'registrar', recipient_office: 'guidance', status: 'open', version: 1 },
        messages: [{ id: `${id}-message`, sequence: '1', body: 'Existing operational message', sender_user_id: 1, sender_name: 'Registrar staff', sender_office: 'registrar', created_at: '2026-10-24T02:00:00Z' }],
        capabilities: { read: true, send: true, resolve: true, reopen: true },
        pagination, observed_sequence: '1', observation_token: 'observed-proof',
        show_url: `/communications/messages?group=coordination&conversation_id=${id}`,
        snapshot_url: `/${id}/snapshot`, send_url: `/${id}/send`, read_url: `/${id}/read`, resolve_url: `/${id}/resolve`, reopen_url: `/${id}/reopen`,
    };
}
function props(id = 'coordination-a', principal = 'staff-a') {
    return { conversations: { data: [] }, selected_coordination: snapshot(id), principal_key: principal, can_start: true, urls: { index: '/communications/messages?group=coordination', store: '/coordination' } };
}

it('keeps a lost-response reply immutable and retries its original key without sending a separate new-topic draft', async () => {
    const commands: Record<string, unknown>[] = [];
    vi.stubGlobal('fetch', vi.fn(async (url: string, options?: RequestInit) => {
        if (String(url).includes('/snapshot')) return new Response(JSON.stringify(snapshot()), { status: 200 });
        commands.push(JSON.parse(String(options?.body)));
        if (commands.length === 1) throw new TypeError('Send response lost');
        return new Response(JSON.stringify({ replayed: true }), { status: 200 });
    }));
    render(OfficeCoordinationWorkspace, { props: props() });
    await fireEvent.input(screen.getByLabelText('First message'), { target: { value: 'Unsent first message for another topic' } });
    await fireEvent.input(await screen.findByLabelText('Reply'), { target: { value: 'Reply to this operational topic' } });
    await fireEvent.click(screen.getByRole('button', { name: 'Send message' }));
    await waitFor(() => expect(screen.getByRole('status').textContent).toContain('Send response lost'));
    expect((screen.getByLabelText('Reply') as HTMLTextAreaElement).readOnly).toBe(true);
    await fireEvent.click(screen.getByRole('button', { name: 'Retry send' }));
    await waitFor(() => expect((screen.getByLabelText('Reply') as HTMLTextAreaElement).value).toBe(''));
    expect(commands[1].idempotency_key).toBe(commands[0].idempotency_key);
    expect(commands[1].body).toBe('Reply to this operational topic');
    expect((screen.getByLabelText('First message') as HTMLTextAreaElement).value).toBe('Unsent first message for another topic');
});

it('does not clear a replacement principal’s draft when an old send response arrives', async () => {
    const response = Promise.withResolvers<Response>();
    vi.stubGlobal('fetch', vi.fn(() => response.promise));
    const view = render(OfficeCoordinationWorkspace, { props: props() });
    await fireEvent.input(await screen.findByLabelText('Reply'), { target: { value: 'Previous principal reply' } });
    await fireEvent.click(screen.getByRole('button', { name: 'Send message' }));
    await view.rerender(props('coordination-b', 'staff-b'));
    await fireEvent.input(await screen.findByLabelText('Reply'), { target: { value: 'Replacement principal draft' } });
    const acknowledgement = new Response(JSON.stringify({ replayed: false }), { status: 201 });
    response.resolve(acknowledgement);
    await waitFor(() => expect(acknowledgement.bodyUsed).toBe(true));
    expect((screen.getByLabelText('Reply') as HTMLTextAreaElement).value).toBe('Replacement principal draft');
    expect(screen.queryByText('Previous principal reply')).toBeNull();
});

it('marks the observed boundary only when it intersects a visible document', async () => {
    let observe!: IntersectionObserverCallback;
    class Observer {
        constructor(callback: IntersectionObserverCallback) { observe = callback; }
        observe() {} unobserve() {} disconnect() {}
    }
    vi.stubGlobal('IntersectionObserver', Observer);
    const visibility = vi.spyOn(document, 'visibilityState', 'get').mockReturnValue('hidden');
    const fetch = vi.fn(async (_url: string, _options?: RequestInit) => new Response(JSON.stringify({ own_read_sequence: '1' }), { status: 200 }));
    vi.stubGlobal('fetch', fetch);
    render(OfficeCoordinationWorkspace, { props: props() });
    await screen.findByLabelText('Reply');
    observe([{ isIntersecting: true }] as IntersectionObserverEntry[], {} as IntersectionObserver);
    expect(fetch).not.toHaveBeenCalled();
    visibility.mockReturnValue('visible');
    observe([{ isIntersecting: false }] as IntersectionObserverEntry[], {} as IntersectionObserver);
    expect(fetch).not.toHaveBeenCalled();
    observe([{ isIntersecting: true }] as IntersectionObserverEntry[], {} as IntersectionObserver);
    await waitFor(() => expect(fetch).toHaveBeenCalled());
    expect(JSON.parse(String(fetch.mock.calls[0][1]?.body)).observed_sequence).toBe('1');
});

it('returns keyboard focus to the same mobile topic without losing its unsent reply', async () => {
    vi.stubGlobal('matchMedia', vi.fn(() => ({ matches: true })));
    const selected = snapshot();
    render(OfficeCoordinationWorkspace, { props: {
        ...props(),
        conversations: { data: [{ ...selected.conversation, ...selected }] },
    } });
    await fireEvent.input(await screen.findByLabelText('Reply'), { target: { value: 'Retained mobile reply draft' } });
    await fireEvent.click(screen.getByRole('button', { name: 'Back to topics' }));
    await waitFor(() => expect(document.activeElement).toBe(screen.getByRole('heading', { name: 'Office coordination' })));
    await fireEvent.click(screen.getByRole('link', { name: /Topic coordination-a/ }));
    await waitFor(() => expect(document.activeElement).toBe(screen.getByRole('heading', { name: 'Topic coordination-a' })));
    expect((screen.getByLabelText('Reply') as HTMLTextAreaElement).value).toBe('Retained mobile reply draft');
});

it('keeps receipt retry available when an unconfirmed send is followed by a read-only snapshot', async () => {
    const resolved = snapshot();
    resolved.conversation.status = 'resolved';
    resolved.capabilities = { read: true, send: false, resolve: false, reopen: false };
    resolved.observed_sequence = '2';
    resolved.messages.push({ id: 'committed-reply', sequence: '2', body: 'Reply committed before the response was lost', sender_user_id: 1, sender_name: 'Sending staff', sender_office: 'registrar', created_at: '2026-10-24T02:01:00Z' });
    const commands: Record<string, unknown>[] = [];
    vi.stubGlobal('fetch', vi.fn(async (url: string, options?: RequestInit) => {
        if (String(url).includes('/snapshot')) return new Response(JSON.stringify(resolved), { status: 200 });
        commands.push(JSON.parse(String(options?.body)));
        if (commands.length === 1) throw new TypeError('Send response lost');
        return new Response(JSON.stringify({ replayed: true }), { status: 200 });
    }));
    const view = render(OfficeCoordinationWorkspace, { props: props() });
    await fireEvent.input(await screen.findByLabelText('Reply'), { target: { value: 'Reply committed before the response was lost' } });
    await fireEvent.click(screen.getByRole('button', { name: 'Send message' }));
    await screen.findByRole('button', { name: 'Retry send' });
    await view.rerender({ ...props(), selected_coordination: resolved });
    expect(screen.queryByRole('button', { name: 'Reopen' })).toBeNull();
    await fireEvent.click(screen.getByRole('button', { name: 'Retry send' }));
    await waitFor(() => expect(screen.queryByLabelText('Reply')).toBeNull());
    expect(commands[1].idempotency_key).toBe(commands[0].idempotency_key);
    expect(commands[1].body).toBe('Reply committed before the response was lost');
});
it('announces new coordination messages without scrolling an older transcript to the bottom', async () => {
    const initial = snapshot();
    const refreshed = snapshot();
    refreshed.observed_sequence = '2';
    refreshed.messages.push({ id: 'new-message', sequence: '2', sender_user_id: 2, sender_name: 'Guidance staff', sender_office: 'guidance', body: 'A newer reply arrived', created_at: '2026-10-24T02:01:00Z' });
    vi.stubGlobal('fetch', vi.fn(async () => new Response(JSON.stringify(refreshed), { status: 200 })));
    const view = render(OfficeCoordinationWorkspace, { props: { ...props(), selected_coordination: initial } });
    await screen.findByText('Existing operational message');
    const transcript = document.querySelector('[aria-live="polite"]') as HTMLElement;
    await fireEvent.input(await screen.findByLabelText('Reply'), { target: { value: 'Keep my pending reply draft' } });
    Object.defineProperty(transcript, 'scrollHeight', { configurable: true, value: 600 });
    Object.defineProperty(transcript, 'clientHeight', { configurable: true, value: 100 });
    transcript.scrollTop = 0;
    await view.rerender({ ...props(), selected_coordination: refreshed });

    await screen.findByRole('button', { name: 'New messages · show latest' });
    expect(transcript.scrollTop).toBe(0);
    await fireEvent.click(screen.getByRole('button', { name: 'New messages · show latest' }));
    await screen.findByText('A newer reply arrived');
    expect((screen.getByLabelText('Reply') as HTMLTextAreaElement).value).toBe('Keep my pending reply draft');
    await waitFor(() => expect(transcript.scrollTop).toBe(transcript.scrollHeight));
});
it('keeps an unconfirmed reply retryable after mobile back to the inbox and return to the same conversation', async () => {
    vi.stubGlobal('matchMedia', vi.fn(() => ({ matches: true })));
    const selected = snapshot();
    const commands: Record<string, unknown>[] = [];
    vi.stubGlobal('fetch', vi.fn(async (url: string, options?: RequestInit) => {
        if (String(url).includes('/snapshot')) return new Response(JSON.stringify(selected), { status: 200 });
        commands.push(JSON.parse(String(options?.body)));
        if (commands.length === 1) throw new TypeError('Send response lost');
        return new Response(JSON.stringify({ replayed: true }), { status: 200 });
    }));
    render(OfficeCoordinationWorkspace, { props: {
        ...props(),
        conversations: { data: [{ ...selected.conversation, ...selected }] },
        selected_coordination: selected,
    } });

    await fireEvent.input(await screen.findByLabelText('Reply'), { target: { value: 'Keep this reply identity' } });
    await fireEvent.click(screen.getByRole('button', { name: 'Send message' }));
    await waitFor(() => expect(screen.getByRole('status').textContent).toContain('Send response lost'));
    await fireEvent.click(screen.getByRole('button', { name: 'Back to topics' }));
    await fireEvent.click(screen.getByRole('link', { name: /Topic coordination-a/ }));
    expect((screen.getByLabelText('Reply') as HTMLTextAreaElement).value).toBe('Keep this reply identity');
    await fireEvent.click(screen.getByRole('button', { name: 'Retry send' }));
    await waitFor(() => expect((screen.getByLabelText('Reply') as HTMLTextAreaElement).value).toBe(''));
    expect(commands[1].idempotency_key).toBe(commands[0].idempotency_key);
});
it('preserves the loaded coordination cursor and deduplicates older messages across a same-size refresh', async () => {
    const initial = snapshot();
    initial.pagination = { has_older: true, before_sequence: '1' };
    const firstOlder = {
        ...initial,
        messages: [
            { ...initial.messages[0] },
            { ...initial.messages[0], id: 'older-one', sequence: '0', body: 'Older coordination message' },
        ],
        pagination: { has_older: true, before_sequence: '0' },
    };
    const secondOlder = {
        ...initial,
        messages: [
            { ...initial.messages[0] },
            { ...initial.messages[0], id: 'older-two', sequence: '-1', body: 'Second older coordination message' },
        ],
        pagination: { has_older: false, before_sequence: null },
    };
    const requests: string[] = [];
    vi.stubGlobal('fetch', vi.fn(async (url: string) => {
        requests.push(url);
        return new Response(JSON.stringify(requests.length === 1 ? firstOlder : secondOlder), { status: 200 });
    }));
    const view = render(OfficeCoordinationWorkspace, { props: { ...props(), selected_coordination: initial } });
    await screen.findByText('Existing operational message');
    await fireEvent.click(screen.getByRole('button', { name: 'Load older messages' }));
    await screen.findByText('Older coordination message');

    const refreshed = { ...initial, pagination: { has_older: true, before_sequence: '9' } };
    await view.rerender({ ...props(), selected_coordination: refreshed });
    await fireEvent.click(screen.getByRole('button', { name: 'Load older messages' }));
    await screen.findByText('Second older coordination message');

    expect(new URL(requests[1], 'http://localhost').searchParams.get('before_sequence')).toBe('0');
    expect(screen.getAllByText('Existing operational message')).toHaveLength(1);
    expect(screen.getAllByText('Older coordination message')).toHaveLength(1);
});

it('keeps fresh read proof pending while old coordination messages remain displayed', async () => {
    let observe!: IntersectionObserverCallback;
    class Observer {
        constructor(callback: IntersectionObserverCallback) { observe = callback; }
        observe() {} unobserve() {} disconnect() {}
    }
    vi.stubGlobal('IntersectionObserver', Observer);
    const initial = snapshot();
    const refreshed = {
        ...initial,
        messages: [...initial.messages, { ...initial.messages[0], id: 'new-message', sequence: '2', body: 'Unshown coordination reply' }],
        observed_sequence: '2',
        observation_token: 'fresh-proof',
        pagination: { has_older: true, before_sequence: '2' },
    };
    const fetch = vi.fn(async (_url: string, options?: RequestInit) => new Response(
        JSON.stringify(options?.method === 'POST' ? { own_read_sequence: '2' } : refreshed),
        { status: 200 },
    ));
    vi.stubGlobal('fetch', fetch);
    const view = render(OfficeCoordinationWorkspace, { props: { ...props(), selected_coordination: initial } });
    await screen.findByText('Existing operational message');
    const transcript = document.querySelector('[aria-live="polite"]') as HTMLElement;
    await view.rerender({ ...props(), selected_coordination: refreshed });
    await screen.findByRole('button', { name: 'New messages · show latest' });
    Object.defineProperty(transcript, 'scrollHeight', { configurable: true, value: 500 });
    Object.defineProperty(transcript, 'clientHeight', { configurable: true, value: 100 });
    transcript.scrollTop = 0;
    observe([{ isIntersecting: true }] as IntersectionObserverEntry[], {} as IntersectionObserver);
    await waitFor(() => expect(fetch).toHaveBeenCalledTimes(1));
    expect(JSON.parse(String(fetch.mock.calls[0][1]?.body))).toMatchObject({
        observed_sequence: '1',
        observation_token: 'observed-proof',
    });
    await fireEvent.scroll(transcript);
    expect(screen.getByRole('button', { name: 'New messages · show latest' })).toBeTruthy();
    await fireEvent.click(screen.getByRole('button', { name: 'New messages · show latest' }));
    await screen.findByText('Unshown coordination reply');
    observe([{ isIntersecting: true }] as IntersectionObserverEntry[], {} as IntersectionObserver);
    await waitFor(() => expect(fetch).toHaveBeenCalledTimes(3));
    expect(JSON.parse(String(fetch.mock.calls[2][1]?.body))).toMatchObject({
        observed_sequence: '2',
        observation_token: 'fresh-proof',
    });
});
