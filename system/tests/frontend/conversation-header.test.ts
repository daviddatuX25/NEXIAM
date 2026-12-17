// @vitest-environment jsdom
import { cleanup, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import CaseConversation from '../../resources/js/Components/Admission/CaseConversation.svelte';
import OfficeCoordinationWorkspace from '../../resources/js/Pages/Messages/OfficeCoordinationWorkspace.svelte';
import GovernanceMessageWorkspace from '../../resources/js/Pages/Messages/GovernanceMessageWorkspace.svelte';
import OfficeInquiryWorkspace from '../../resources/js/Components/Admission/OfficeInquiryWorkspace.svelte';
import type { ConversationHeaderState } from '../../resources/js/lib/conversation-header';

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
});

function baseCaseSnapshot() {
    return {
        thread: {
            id: '101',
            subject: 'Academic follow-up',
            thread_type: 'internal_ph_guidance' as const,
            program_code: 'BSIT',
            status: 'open' as const,
            can_read: true,
            can_send: true,
        },
        messages: [
            {
                id: 'm1',
                sequence: '1',
                sender: { display_name: 'Guidance Counselor', is_self: false },
                body: 'Please review prerequisites.',
                created_at: '2026-10-24T10:00:00Z',
            },
        ],
        page: {
            oldest_sequence: '1',
            newest_sequence: '1',
            has_older: false,
            has_more_after: false,
        },
        latest_sequence: '1',
        own_read_sequence: '1',
        unread_count: 0,
        observation_token: 'tok-101',
        as_of: '2026-10-24T10:00:00Z',
    };
}

function baseCoordinationSnapshot() {
    return {
        conversation: {
            id: 'coord-101',
            subject: 'Transcript validation',
            origin_office: 'registrar',
            recipient_office: 'guidance',
            status: 'open',
            version: 1,
        },
        messages: [
            {
                id: 'cm1',
                sequence: '1',
                sender_user_id: 1,
                sender_name: 'Registrar Staff',
                sender_office: 'registrar',
                body: 'Transcript received.',
                created_at: '2026-10-24T10:00:00Z',
            },
        ],
        capabilities: { read: true, send: true, resolve: true, reopen: true },
        pagination: { has_older: false },
        observed_sequence: '1',
        observation_token: 'coord-tok-101',
        show_url:
            '/communications/messages?group=coordination&conversation_id=coord-101',
        snapshot_url: '/coord-101/snapshot',
        send_url: '/coord-101/send',
        read_url: '/coord-101/read',
        resolve_url: '/coord-101/resolve',
        reopen_url: '/coord-101/reopen',
    };
}

function baseGovernanceRow() {
    return {
        typed_id: 'governance:42',
        thread: {
            id: 42,
            subject: 'Quota adjustment',
            topic: 'quota',
            status: 'open',
            unread: false,
            message_count: 1,
        },
        program: { id: 1, code: 'BSIT', name: 'Information Technology' },
        cycle: { id: 1, code: '2026-1', name: '2026–2027' },
        context_url: '/setup/decision-support',
        history_url: '/discussions/1/1/history',
        send_url: '/discussions/1/1/send',
        read_url: '/discussions/1/1/read',
        state_url: '/discussions/1/1/state',
    };
}

function baseInquiryInitial() {
    return {
        thread: {
            id: 'inq-101',
            subject: 'Document requirements query',
            thread_type: 'applicant_office_inquiry' as const,
            program_code: '',
            office: 'registrar',
            office_label: 'Registrar Office',
            status: 'open' as const,
            can_read: true,
            can_send: true,
            public_reference_code: null,
            is_pre_application: false,
            applicant: {
                display_name: 'Maria Santos',
                reference_code: 'AY26-00006',
            },
        },
        handling: {
            inquiry_id: 'inq-101',
            status: 'open',
            predecessor_inquiry_id: null,
            handler_id: null,
            handler_version: '1',
            handler_active: false,
            handler_recoverable: false,
            handler: null,
            last_released_at: null,
            can_claim: true,
            can_release: false,
        },
        predecessor_inquiry_id: null,
        messages: [
            {
                id: 'im1',
                sequence: '1',
                sender: { display_name: 'Maria Santos', is_self: false },
                body: 'When is the deadline?',
                created_at: '2026-10-24T10:00:00Z',
            },
        ],
        page: {
            oldest_sequence: '1',
            newest_sequence: '1',
            has_older: false,
            has_more_after: false,
        },
        latest_sequence: '1',
        own_read_sequence: '1',
        unread_count: 0,
        observation_token: 'inq-tok-101',
        as_of: '2026-10-24T10:00:00Z',
        attempt_key: 'attempt-101',
    };
}

describe('Conversation header ownership and toolbar suppression', () => {
    it('CaseConversation renders options header under default workspace ownership and suppresses it under messages ownership', () => {
        const { unmount } = render(CaseConversation, {
            initial: baseCaseSnapshot(),
            snapshotUrl: '/case/101',
            sendUrl: '/case/101/send',
            readUrl: '/case/101/read',
            embedded: true,
        });
        expect(screen.getByText('Conversation options')).toBeTruthy();
        unmount();

        const headerStates: ConversationHeaderState[] = [];
        render(CaseConversation, {
            initial: baseCaseSnapshot(),
            snapshotUrl: '/case/101',
            sendUrl: '/case/101/send',
            readUrl: '/case/101/read',
            embedded: true,
            headerOwner: 'messages',
            headerContextKey: 'ctx-case-101',
            onHeaderStateChange: (state: ConversationHeaderState) => {
                headerStates.push(state);
            },
        });
        expect(screen.queryByText('Conversation options')).toBeNull();
        expect(headerStates.at(-1)?.key).toBe('ctx-case-101');
        expect(headerStates.at(-1)?.status).toBe('open');
    });

    it('OfficeCoordinationWorkspace renders options header under default ownership and suppresses it under messages ownership', () => {
        const snapshot = baseCoordinationSnapshot();
        const { unmount } = render(OfficeCoordinationWorkspace, {
            conversations: { data: [] },
            selected_coordination: snapshot,
            urls: { index: '/coordination', store: '/coordination' },
            principal_key: 'p1',
            embedded: true,
        });
        expect(screen.getByText('Conversation options')).toBeTruthy();
        unmount();

        const headerStates: ConversationHeaderState[] = [];
        render(OfficeCoordinationWorkspace, {
            conversations: { data: [] },
            selected_coordination: snapshot,
            urls: { index: '/coordination', store: '/coordination' },
            principal_key: 'p1',
            embedded: true,
            headerOwner: 'messages',
            headerContextKey: 'ctx-coord-101',
            onHeaderStateChange: (state: ConversationHeaderState) => {
                headerStates.push(state);
            },
        });
        expect(screen.queryByText('Conversation options')).toBeNull();
        expect(headerStates.at(-1)?.key).toBe('ctx-coord-101');
        expect(headerStates.at(-1)?.actions.some((action) => action.id === 'resolve')).toBe(true);
    });

    it('GovernanceMessageWorkspace suppresses Conversation options under messages ownership', async () => {
        const row = baseGovernanceRow();
        vi.stubGlobal(
            'fetch',
            vi.fn(
                async () =>
                    new Response(
                        JSON.stringify({
                            thread: row.thread,
                            messages: [
                                {
                                    id: 1,
                                    sender: { name: 'Staff' },
                                    body: 'Discussion message',
                                    created_at: '2026-10-24T10:00:00Z',
                                },
                            ],
                            pagination: { has_more: false },
                            can_send: true,
                            can_manage_state: true,
                        }),
                        { status: 200 },
                    ),
            ),
        );

        const headerStates: ConversationHeaderState[] = [];
        render(GovernanceMessageWorkspace, {
            rows: [row],
            selectedTypedId: row.typed_id,
            principalKey: 'p1',
            embedded: true,
            headerOwner: 'messages',
            headerContextKey: 'ctx-gov-42',
            onHeaderStateChange: (state: ConversationHeaderState) => {
                headerStates.push(state);
            },
        });

        await screen.findByText('Discussion message');
        expect(screen.queryByText('Conversation options')).toBeNull();
        expect(headerStates.at(-1)?.key).toBe('ctx-gov-42');
        expect(headerStates.at(-1)?.actions.some((action) => action.id === 'close')).toBe(true);
    });

    it('OfficeInquiryWorkspace suppresses sub-header and handling disclosure under messages ownership', async () => {
        vi.stubGlobal(
            'fetch',
            vi.fn(
                async () =>
                    new Response(JSON.stringify(baseInquiryInitial()), {
                        status: 200,
                    }),
            ),
        );
        const initial = baseInquiryInitial();
        const headerStates: ConversationHeaderState[] = [];

        render(OfficeInquiryWorkspace, {
            initial,
            staff_mode: true,
            office_label: 'Registrar Office',
            principal_key: 'principal-101',
            attempt_key: 'attempt-101',
            urls: {
                index: '/applicant/admission-support',
                create: '/applicant/inquiries',
                show: {},
                claim: '/inquiry/101/claim',
                release: '/inquiry/101/release',
                snapshot: '/inquiry/101/snapshot',
                send: '/inquiry/101/send',
                read: '/inquiry/101/read',
                resolve: '/inquiry/101/resolve',
            },
            embedded: true,
            headerOwner: 'messages',
            headerContextKey: 'ctx-inq-101',
            onHeaderStateChange: (state: ConversationHeaderState) => {
                headerStates.push(state);
            },
        });

        await screen.findByText('When is the deadline?');
        expect(screen.queryByText('Inquiry options')).toBeNull();
        expect(screen.queryByText('Conversation handling')).toBeNull();
        expect(headerStates.at(-1)?.key).toBe('ctx-inq-101');
        expect(headerStates.at(-1)?.actions.some((action) => action.id === 'resolve')).toBe(true);
        expect(headerStates.at(-1)?.handling?.label).toContain('Unclaimed');
    });
});
