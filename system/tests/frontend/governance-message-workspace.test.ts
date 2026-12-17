// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';
import GovernanceMessageWorkspace from '../../resources/js/Pages/Messages/GovernanceMessageWorkspace.svelte';
import GovernanceDiscussionPanel from '../../resources/js/Components/admission-support/GovernanceDiscussionPanel.svelte';

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
});

const row = {
    typed_id: 'governance:31',
    thread: { id: 31, subject: 'Quota review', topic: 'quota', status: 'open', unread: false, message_count: 1 },
    program: { id: 3, code: 'GOV-A', name: 'Governance A' },
    cycle: { id: 8, code: 'CYCLE-8', name: '2026–2027' },
    context_url: '/setup/decision-support?program_id=3&cycle_id=8&tab=discussion&governance_topic=quota&governance_thread_id=31',
    history_url: '/discussions/3/8/history',
    send_url: '/discussions/3/8/send',
    read_url: '/discussions/3/8/read',
    state_url: '/discussions/3/8/state',
};

function historyResponse() {
    return {
        thread: { ...row.thread, can_send: true, can_manage_state: false },
        messages: [{ id: 501, sender: { name: 'Guidance' }, body: 'Existing quota discussion', created_at: '2026-10-05T10:00:00Z' }],
        pagination: { has_more: false },
        can_send: true,
        can_manage_state: false,
    };
}

it('keeps a governance reply draft when same-thread row props refresh', async () => {
    vi.stubGlobal('fetch', vi.fn(async () => new Response(JSON.stringify(historyResponse()), { status: 200 })));
    const view = render(GovernanceMessageWorkspace, {
        props: { rows: [row], selectedTypedId: row.typed_id, principalKey: 'principal-a', mobileView: 'both' },
    });

    await waitFor(() => expect(screen.getByText('Existing quota discussion')).toBeTruthy());
    await fireEvent.input(screen.getByLabelText('Reply'), { target: { value: 'Draft remains after refresh' } });

    await view.rerender({
        rows: [{ ...row, thread: { ...row.thread, unread: true } }],
        selectedTypedId: row.typed_id,
        principalKey: 'principal-a',
        mobileView: 'both',
    });

    expect((screen.getByLabelText('Reply') as HTMLTextAreaElement).value).toBe('Draft remains after refresh');
    expect(screen.getByText('Existing quota discussion')).toBeTruthy();
});


it('opens the exact authorized context transcript instead of the first listed discussion and preserves its reply on refresh', async () => {
    const selected = historyResponse();
    const view = render(GovernanceDiscussionPanel, { props: {
        program: row.program, cycle: row.cycle, topic: 'quota',
        initialList: { threads: [{ ...row.thread, id: 32, subject: 'Different first listed discussion' }] },
        initialTranscript: selected,
    } });
    await screen.findByText('Existing quota discussion');
    expect(screen.queryByText('Different first listed discussion')).toBeNull();
    await fireEvent.input(screen.getByLabelText('Reply'), { target: { value: 'Reply to the exact selected quota thread' } });
    await view.rerender({
        program: row.program, cycle: row.cycle, topic: 'quota',
        initialList: { threads: [{ ...row.thread, unread: true }] }, initialTranscript: { ...selected },
    });
    expect((screen.getByLabelText('Reply') as HTMLTextAreaElement).value).toBe('Reply to the exact selected quota thread');
});

it('locks an unconfirmed governance reply and retries it rather than replacing its identity with another command', async () => {
    vi.spyOn(document, 'visibilityState', 'get').mockReturnValue('visible');
    const commands: Record<string, unknown>[] = [];
    let resolved = false;
    vi.stubGlobal('fetch', vi.fn(async (url: string, options?: RequestInit) => {
        if (String(url).includes('/history')) {
            const history = historyResponse();
            history.thread.unread = true;
            history.thread.status = resolved ? 'closed' : 'open';
            history.can_send = !resolved;
            history.can_manage_state = true;
            return new Response(JSON.stringify(history), { status: 200 });
        }
        commands.push(JSON.parse(String(options?.body)));
        if (commands.length === 1) throw new TypeError('Reply response lost');
        resolved = true;
        return new Response(JSON.stringify({ replayed: true }), { status: 200 });
    }));
    render(GovernanceMessageWorkspace, { props: { rows: [row], selectedTypedId: row.typed_id, principalKey: 'principal-a', mobileView: 'both' } });
    await fireEvent.input(await screen.findByLabelText('Reply'), { target: { value: 'The original unconfirmed governance reply' } });
    await fireEvent.click(screen.getByRole('button', { name: 'Send reply' }));
    await screen.findByRole('button', { name: 'Retry send' });
    expect((screen.getByLabelText('Reply') as HTMLTextAreaElement).readOnly).toBe(true);
    expect((screen.getByRole('button', { name: 'Mark displayed messages read' }) as HTMLButtonElement).disabled).toBe(true);
    expect((screen.getByRole('button', { name: 'Close discussion' }) as HTMLButtonElement).disabled).toBe(true);
    await fireEvent.click(screen.getByRole('button', { name: 'Retry send' }));
    await waitFor(() => expect(screen.queryByLabelText('Reply')).toBeNull());
    expect(commands[1].idempotency_key).toBe(commands[0].idempotency_key);
    expect(commands[1].body).toBe('The original unconfirmed governance reply');
});
it('shows a new-message affordance instead of replacing an older governance reading position', async () => {
    const base = historyResponse();
    const initialMessages = Array.from({ length: 30 }, (_, index) => ({
        id: 501 + index,
        sender: { id: 2, name: 'Guidance' },
        body: index === 0 ? 'Latest-window oldest message' : `Existing quota discussion ${index}`,
        created_at: `2026-10-05T10:${String(index).padStart(2, '0')}:00Z`,
    }));
    const initial = {
        ...base,
        thread: { ...base.thread, message_count: 30 },
        messages: initialMessages,
        pagination: { has_more: true, next_before_message_id: 400 },
    };
    const olderPage = {
        ...base,
        thread: { ...base.thread, message_count: 30 },
        messages: [{ id: 400, sender: { id: 2, name: 'Guidance' }, body: 'Older loaded message', created_at: '2026-10-05T09:00:00Z' }],
        pagination: { has_more: false },
    };
    const refreshed = {
        ...base,
        thread: { ...base.thread, message_count: 31, unread: true },
        messages: [
            ...initialMessages.slice(1),
            { id: 531, sender: { id: 2, name: 'Guidance' }, body: 'New governance reply', created_at: '2026-10-05T10:31:00Z' },
        ],
        pagination: { has_more: true, next_before_message_id: 401 },
    };
    let requests = 0;
    vi.stubGlobal('fetch', vi.fn(async (_url: string, options?: RequestInit) => {
        const query = String(_url);
        const response = query.includes('before_message_id')
            ? olderPage
            : requests++ === 0 ? initial : refreshed;
        return new Response(JSON.stringify(response), { status: 200 });
    }));
    const view = render(GovernanceMessageWorkspace, {
        props: { rows: [row], selectedTypedId: row.typed_id, principalKey: 'principal-a', mobileView: 'detail' },
    });
    await screen.findByText('Latest-window oldest message');
    await fireEvent.input(screen.getByLabelText('Reply'), { target: { value: 'Keep my reply draft while messages arrive' } });
    const transcript = document.querySelector('[aria-live="polite"]') as HTMLElement;
    Object.defineProperty(transcript, 'scrollHeight', { configurable: true, value: 600 });
    Object.defineProperty(transcript, 'clientHeight', { configurable: true, value: 100 });
    transcript.scrollTop = 0;
    await fireEvent.click(screen.getByRole('button', { name: 'Load older messages' }));
    await screen.findByText('Older loaded message');

    await view.rerender({
        rows: [{ ...row, thread: { ...row.thread, unread: true } }],
        selectedTypedId: row.typed_id,
        principalKey: 'principal-a',
        mobileView: 'detail',
    });
    await screen.findByRole('button', { name: 'New messages · show latest' });
    expect(screen.getByText('Older loaded message')).toBeTruthy();
    expect(screen.queryByText('New governance reply')).toBeNull();
    expect(transcript.scrollTop).toBe(0);
    await fireEvent.scroll(transcript);
    expect(screen.getByRole('button', { name: 'New messages · show latest' })).toBeTruthy();
    expect((screen.getByLabelText('Reply') as HTMLTextAreaElement).value).toBe('Keep my reply draft while messages arrive');

    await fireEvent.click(screen.getByRole('button', { name: 'New messages · show latest' }));
    await screen.findByText('New governance reply');
    await waitFor(() => expect(transcript.scrollTop).toBe(transcript.scrollHeight));
    expect((screen.getByLabelText('Reply') as HTMLTextAreaElement).value).toBe('Keep my reply draft while messages arrive');
});
it('preserves governance pagination after a same-size refresh and deduplicates older pages', async () => {
    const base = historyResponse();
    const initialMessages = Array.from({ length: 30 }, (_, index) => ({
        id: 501 + index,
        sender: { id: 2, name: 'Guidance' },
        body: `Window message ${index}`,
        created_at: `2026-10-05T10:${String(index).padStart(2, '0')}:00Z`,
    }));
    const initial = {
        ...base,
        thread: { ...base.thread, message_count: 30 },
        messages: initialMessages,
        pagination: { has_more: true, next_before_message_id: 400 },
    };
    const olderOne = {
        ...initial,
        messages: [
            initialMessages[0],
            { id: 400, sender: { id: 2, name: 'Guidance' }, body: 'Older 400', created_at: '2026-10-05T09:00:00Z' },
        ],
        pagination: { has_more: true, next_before_message_id: 399 },
    };
    const olderTwo = {
        ...initial,
        messages: [
            { id: 400, sender: { id: 2, name: 'Guidance' }, body: 'Older 400 duplicate', created_at: '2026-10-05T09:00:00Z' },
            { id: 399, sender: { id: 2, name: 'Guidance' }, body: 'Older 399', created_at: '2026-10-05T08:00:00Z' },
        ],
        pagination: { has_more: false },
    };
    const urls: string[] = [];
    vi.stubGlobal('fetch', vi.fn(async (url: string) => {
        urls.push(url);
        const query = new URL(url, 'http://localhost').searchParams;
        const before = query.get('before_message_id');
        const result = before === '400' ? olderOne : before === '399' ? olderTwo : initial;
        return new Response(JSON.stringify(result), { status: 200 });
    }));
    const view = render(GovernanceMessageWorkspace, {
        props: { rows: [row], selectedTypedId: row.typed_id, principalKey: 'principal-a', mobileView: 'detail' },
    });
    await screen.findByText('Window message 0');
    const loadOlderButton = await screen.findByRole('button', { name: 'Load older messages' });
    await waitFor(() => expect(loadOlderButton.hasAttribute('disabled')).toBe(false));
    await fireEvent.click(loadOlderButton);
    await screen.findByText('Older 400');
    await view.rerender({
        rows: [{ ...row }],
        selectedTypedId: row.typed_id,
        principalKey: 'principal-a',
        mobileView: 'detail',
    });
    await waitFor(() => expect(urls).toHaveLength(3));
    const loadSecondButton = await screen.findByRole('button', { name: 'Load older messages' });
    await waitFor(() => expect(loadSecondButton.hasAttribute('disabled')).toBe(false));
    await fireEvent.click(loadSecondButton);
    await screen.findByText('Older 399');

    expect(new URL(urls[3], 'http://localhost').searchParams.get('before_message_id')).toBe('399');
    expect(screen.getAllByText('Older 400')).toHaveLength(1);
});
