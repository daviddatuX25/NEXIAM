// @vitest-environment jsdom
import {
    cleanup,
    fireEvent,
    render,
    screen,
    waitFor,
} from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';
import OfficeInquiryHandlingPanel from '@/Components/Admission/OfficeInquiryHandlingPanel.svelte';

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
});

it('locks an uncertain assistance draft and reuses its operation identity until successful resolution', async () => {
    const requests: Record<string, unknown>[] = [];
    vi.stubGlobal(
        'fetch',
        vi.fn(async (_url: string, options?: RequestInit) => {
            requests.push(JSON.parse(String(options?.body)));
            if (requests.length === 1)
                throw new TypeError('Network response lost');
            if (requests.length === 2)
                return new Response(
                    JSON.stringify({ message: 'Current scope denied.' }),
                    { status: 403 },
                );
            return new Response(
                JSON.stringify({
                    conversation_id: 'saved-conversation',
                    replayed: true,
                }),
                { status: 200 },
            );
        }),
    );
    render(OfficeInquiryHandlingPanel, {
        handling: {
            handler_id: null,
            handler_version: '0',
            handler: null,
            handler_recoverable: false,
            can_claim: false,
            can_release: false,
        },
        inquiryId: '42',
        urls: {
            claim: '/inquiries/42/claim',
            release: '/inquiries/42/release',
            snapshot: '/inquiries/42/snapshot',
            assistance: '/communications/messages/coordination',
        },
    });
    await fireEvent.click(
        screen.getByRole('button', { name: 'Request other-office help' }),
    );
    await fireEvent.input(screen.getByLabelText('Internal topic'), {
        target: { value: 'Confirm the handoff instruction' },
    });
    await fireEvent.input(screen.getByLabelText('Safe assistance summary'), {
        target: {
            value: 'Please confirm which office should handle the next operational step.',
        },
    });
    await fireEvent.click(
        screen.getByRole('button', { name: 'Review assistance request' }),
    );
    await fireEvent.click(
        screen.getByRole('button', {
            name: 'Send internal assistance request',
        }),
    );
    await waitFor(() =>
        expect(screen.getByRole('alert').textContent).toContain(
            'Network response lost',
        ),
    );
    expect(
        (
            screen.getByRole('button', {
                name: 'Edit summary',
            }) as HTMLButtonElement
        ).disabled,
    ).toBe(true);
    expect(
        (
            screen.getByLabelText(
                'Safe assistance summary',
            ) as HTMLTextAreaElement
        ).readOnly,
    ).toBe(true);
    await fireEvent.click(
        screen.getByRole('button', {
            name: 'Send internal assistance request',
        }),
    );
    await waitFor(() =>
        expect(screen.getByRole('alert').textContent).toContain(
            'Current scope denied.',
        ),
    );
    expect(
        (
            screen.getByRole('button', {
                name: 'Edit summary',
            }) as HTMLButtonElement
        ).disabled,
    ).toBe(true);
    expect(
        (
            screen.getByLabelText(
                'Safe assistance summary',
            ) as HTMLTextAreaElement
        ).readOnly,
    ).toBe(true);
    await fireEvent.click(
        screen.getByRole('button', { name: 'Retry original request' }),
    );
    await waitFor(() =>
        expect(screen.getByRole('status').textContent).toContain(
            'Internal assistance topic created',
        ),
    );
    expect(requests[1]).toEqual(requests[0]);
    expect(requests[2]).toEqual(requests[0]);
    expect(screen.queryByLabelText('Safe assistance summary')).toBeNull();
});

it('keeps an unknown claim recoverable with its original version after a refreshed read-only snapshot', async () => {
    const posts: Record<string, unknown>[] = [];
    const refreshed = {
        handler_id: '9',
        handler_version: '1',
        handler: { name: 'Current handler' },
        handler_recoverable: false,
        can_claim: false,
        can_release: false,
    };
    vi.stubGlobal(
        'fetch',
        vi.fn(async (_url: string, options?: RequestInit) => {
            if (options?.method !== 'POST')
                return new Response(JSON.stringify({ handling: refreshed }), {
                    status: 200,
                });
            posts.push(JSON.parse(String(options.body)));
            if (posts.length === 1)
                throw new TypeError('Claim confirmation lost');
            return new Response(JSON.stringify({ replayed: true }), {
                status: 200,
            });
        }),
    );
    render(OfficeInquiryHandlingPanel, {
        handling: {
            handler_id: null,
            handler_version: '0',
            handler: null,
            handler_recoverable: false,
            can_claim: true,
            can_release: false,
        },
        inquiryId: '42',
        urls: {
            claim: '/inquiries/42/claim',
            release: '/inquiries/42/release',
            snapshot: '/inquiries/42/snapshot',
        },
    });
    await fireEvent.click(
        screen.getByRole('button', { name: 'Handle inquiry' }),
    );
    await waitFor(() =>
        expect(screen.getByRole('alert').textContent).toContain(
            'Claim confirmation lost',
        ),
    );
    await fireEvent.click(
        screen.getByRole('button', { name: 'Refresh handling state' }),
    );
    await waitFor(() =>
        expect(
            screen.queryByRole('button', { name: 'Handle inquiry' }),
        ).toBeNull(),
    );
    await fireEvent.click(
        screen.getByRole('button', { name: 'Retry original request' }),
    );
    await waitFor(() =>
        expect(screen.getByRole('status').textContent).toContain(
            'Handling responsibility updated.',
        ),
    );
    expect(posts[0].expected_handler_id).toBeNull();
    expect(posts[0].expected_handler_version).toBe('0');
    expect(posts[1]).toEqual(posts[0]);
});
