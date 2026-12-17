// @vitest-environment jsdom
import {
    cleanup,
    fireEvent,
    render,
    screen,
    waitFor,
} from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';

import InquiryIndex from '../../resources/js/Pages/Admission/Inquiries/Index.svelte';
const mocks = vi.hoisted(() => ({
    page: {
        props: {
            auth: {
                user: { id: 1 },
                staff_inactivity_generation: 'generation-a',
            },
            practice_workspace: null,
        },
        url: '/communications/messages?group=coordination&conversation_id=coordination-a&filter=unread&search=permits&inbox_cursor=cursor-a',
    },
    visit: vi.fn(),
    reload: vi.fn(),
    on: vi.fn(() => () => undefined),
}));

vi.mock('@inertiajs/core', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return {
        ...actual,
        router: {
            visit: mocks.visit,
            get: (
                href: string,
                data: unknown,
                options: Record<string, unknown> = {},
            ) => mocks.visit(href, { data, ...options }),
            reload: mocks.reload,
            on: mocks.on,
            page: mocks.page,
        },
    };
});
vi.mock('@inertiajs/svelte', async (importOriginal) => {
    const actual = await importOriginal<Record<string, unknown>>();
    return {
        ...actual,
        usePage: () => mocks.page,
        router: {
            visit: mocks.visit,
            get: (
                href: string,
                data: unknown,
                options: Record<string, unknown> = {},
            ) => mocks.visit(href, { data, ...options }),
            reload: mocks.reload,
            on: mocks.on,
            page: mocks.page,
        },
    };
});
vi.mock('@/Pages/Staff/StaffLayout.svelte', () => ({
    default: (
        anchor: unknown,
        { children }: { children?: (anchor: unknown) => void },
    ) => children?.(anchor),
}));
vi.mock(
    '@/Components/kit/Walkthrough/CommunicationsGuideTrigger.svelte',
    () => ({ default: () => null }),
);

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
    mocks.visit.mockReset();
    mocks.reload.mockReset();
    mocks.page.url =
        '/communications/messages?group=coordination&conversation_id=coordination-a&filter=unread&search=permits&inbox_cursor=cursor-a';
    mocks.page.props.auth.user.id = 1;
    mocks.page.props.auth.staff_inactivity_generation = 'generation-a';
});

function coordinationSnapshot(
    id = 'coordination-a',
    body = 'Private message for this conversation',
) {
    return {
        conversation: {
            id,
            subject: `Topic ${id}`,
            origin_office: 'registrar',
            recipient_office: 'guidance',
            status: 'open',
            version: 1,
        },
        messages: [
            {
                id: `${id}-message`,
                sequence: '1',
                body,
                sender_user_id: 2,
                sender_name: 'Guidance staff',
                sender_office: 'guidance',
                created_at: '2026-10-24T02:00:00Z',
            },
        ],
        capabilities: { read: true, send: true, resolve: true, reopen: true },
        pagination: { has_older: false },
        observed_sequence: '1',
        observation_token: 'observed-proof',
        show_url: `/communications/messages?group=coordination&conversation_id=${id}`,
        snapshot_url: `/${id}/snapshot`,
        send_url: `/${id}/send`,
        read_url: `/${id}/read`,
        resolve_url: `/${id}/resolve`,
        reopen_url: `/${id}/reopen`,
    };
}

function pageProps(
    selected = coordinationSnapshot(),
    listMode = false,
    rows = [inboxRow()],
) {
    return {
        inbox: {
            rows,
            filters: { filter: 'unread', search: 'permits' },
            next_cursor: null,
        },
        selected_message: {
            typed_id: `coordination:${selected.conversation.id}`,
            type: 'coordination',
            payload: selected,
        },
        list_mode: listMode,
        group: 'coordination',
        start_requested: false,
        principal_key: 'staff-a',
        conversations: { data: [] },
        governance_rows: [],
        governance_contexts: [],
        governance_topics: [],
        messages_capabilities: { coordination_start: false, case_start: false },
        groups_available: { governance: false },
        urls: { index: '/communications/messages?group=coordination' },
    };
}

function inboxRow() {
    return {
        typed_id: 'coordination:coordination-a',
        title: 'Topic coordination-a',
        participants: 'Registrar → Guidance',
        preview: 'A reply awaiting read',
        sender_is_self: false,
        sender_name: 'Guidance staff',
        audience: 'Staff only',
        unread_count: 1,
        activity_at: '2026-10-24T02:00:00Z',
        open_url:
            '/communications/messages?group=coordination&conversation_id=coordination-a',
    };
}

it('keeps an unread thread authorized and mounted through list mode, then retries its exact pending reply', async () => {
    vi.stubGlobal(
        'matchMedia',
        vi.fn(() => ({ matches: true })),
    );
    const selected = coordinationSnapshot();
    const commands: Record<string, unknown>[] = [];
    vi.stubGlobal(
        'fetch',
        vi.fn(async (_url: string, options?: RequestInit) => {
            if (options?.method === 'POST') {
                commands.push(JSON.parse(String(options.body)));
                if (commands.length === 1)
                    throw new TypeError('Send response lost');
                return new Response(JSON.stringify({ replayed: true }), {
                    status: 200,
                });
            }
            return new Response(JSON.stringify(selected), { status: 200 });
        }),
    );

    const view = render(InquiryIndex, { props: pageProps(selected) });
    await screen.findByText('Private message for this conversation');
    await fireEvent.input(await screen.findByLabelText('Reply'), {
        target: { value: 'Reply whose receipt is uncertain' },
    });
    await fireEvent.click(screen.getByRole('button', { name: 'Send message' }));
    await screen.findByRole('button', { name: 'Retry send' });

    const backLink = screen.getByRole('link', { name: /Back to messages/i });
    await fireEvent.click(backLink);
    expect(mocks.visit).toHaveBeenLastCalledWith(
        expect.stringContaining(
            'group=coordination&conversation_id=coordination-a&filter=unread&search=permits&inbox_cursor=cursor-a&view=list',
        ),
        expect.anything(),
    );
    mocks.page.url =
        '/communications/messages?group=coordination&conversation_id=coordination-a&filter=unread&search=permits&inbox_cursor=cursor-a&view=list';
    await view.rerender(pageProps(selected, true, []));

    expect(
        screen.queryByRole('link', { name: /Topic coordination-a/ }),
    ).toBeNull();
    const returnLink = screen.getByRole('link', {
        name: 'Return to current conversation',
    });
    expect(returnLink.getAttribute('href')).toContain(
        '/communications/messages?group=coordination&conversation_id=coordination-a&filter=unread&search=permits&inbox_cursor=cursor-a',
    );
    await waitFor(() => expect(document.activeElement).toBe(returnLink));
    expect((screen.getByLabelText('Reply') as HTMLTextAreaElement).value).toBe(
        'Reply whose receipt is uncertain',
    );
    await fireEvent.click(returnLink);
    mocks.page.url =
        '/communications/messages?group=coordination&conversation_id=coordination-a&filter=unread&search=permits&inbox_cursor=cursor-a';
    await view.rerender(pageProps(selected, false, []));
    await fireEvent.click(screen.getByRole('button', { name: 'Retry send' }));
    await waitFor(() =>
        expect(
            (screen.getByLabelText('Reply') as HTMLTextAreaElement).value,
        ).toBe(''),
    );
    expect(commands[1].idempotency_key).toBe(commands[0].idempotency_key);
    expect(commands[1].body).toBe('Reply whose receipt is uncertain');
});

it('restores focus to an available originating row and clears private bodies across conversation and actor changes', async () => {
    vi.stubGlobal(
        'matchMedia',
        vi.fn(() => ({ matches: true })),
    );
    const first = coordinationSnapshot(
        'coordination-a',
        'First conversation private body',
    );
    const second = coordinationSnapshot(
        'coordination-b',
        'Second conversation private body',
    );
    vi.stubGlobal(
        'fetch',
        vi.fn(
            async (url: string) =>
                new Response(
                    JSON.stringify(
                        url.includes('coordination-b') ? second : first,
                    ),
                    { status: 200 },
                ),
        ),
    );
    const view = render(InquiryIndex, { props: pageProps(first, false, []) });
    await screen.findByText('First conversation private body');

    mocks.page.url =
        '/communications/messages?group=coordination&conversation_id=coordination-a&filter=unread&search=permits&inbox_cursor=cursor-a&view=list';
    await view.rerender(pageProps(first, true, [inboxRow()]));
    const originatingRow = screen.getByRole('link', {
        name: /Topic coordination-a/,
    });
    expect(originatingRow.getAttribute('data-conversation-id')).toBe(
        'coordination:coordination-a',
    );
    await waitFor(() => expect(document.activeElement).toBe(originatingRow));

    await view.rerender(pageProps(second, false, []));
    await screen.findByText('Second conversation private body');
    expect(screen.queryByText('First conversation private body')).toBeNull();

    mocks.page.props.auth.user.id = 2;
    mocks.page.props.auth.staff_inactivity_generation = 'generation-b';
    await view.rerender({
        props: { ...pageProps(first, false, []), principal_key: 'staff-b' },
    });
    await screen.findByText('First conversation private body');
    expect(screen.queryByText('Second conversation private body')).toBeNull();
});
