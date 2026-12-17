// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import Scanner from '../../resources/js/Pages/Assessment/Omr/Scanner.svelte';
import { freezeOmrCaptureTargetContext } from '../../resources/js/lib/omrCameraAcquisition';
import { saveOmrCaptureSessionRecovery } from '../../resources/js/lib/omrCaptureSessionRecovery';
import type { OmrWorkbenchProjection } from '../../resources/js/lib/omrWorkbench';

const captureId = '7f9a41ec-1a4d-4c3d-8e12-b2f084df1a30';
const workbenchId = `production-intake:42:${captureId}`;

function intakeProjection(overrides: Partial<OmrWorkbenchProjection> = {}): OmrWorkbenchProjection {
    const base: OmrWorkbenchProjection = {
        workbench_id: workbenchId,
        execution_kind: 'production',
        revision: 1,
        phase: 'capture',
        context: {
            execution_kind: 'production',
            actor_id: 42,
            institution_id: 9,
            academic_cycle_id: 3,
            intake: true,
            intake_token: 'encrypted-actor-scope-target-token',
            capture_target: {
                client_capture_id: captureId,
                page_no: 1,
                target_revision: 1,
                instance_id: null,
                sheet_id: null,
                pending_capture_id: null,
                pending_capture_revision: null,
            },
            intake_pending: null,
            intake_recovery: null,
            intake_candidates: [],
        },
        sheets: [],
        evidence: { references: [], items: [], captures: [], redacted: true },
        recovery: { items: [], needs_attention: [], count: 0, outcome: null },
        completion: null,
        commands: ['capture_start'],
    };
    return {
        ...base,
        ...overrides,
        context: { ...base.context, ...(overrides.context ?? {}) },
    };
}

const urls = {
    show: `/scoring/omr/workbench?capture_context=${captureId}`,
    capture: '/scoring/omr/captures',
};

function jsonResponse(projection: OmrWorkbenchProjection): Response {
    return new Response(JSON.stringify({ ok: true, projection }), {
        status: 200,
        headers: { 'Content-Type': 'application/json' },
    });
}

function setCameraUnavailable(): void {
    Object.defineProperty(navigator, 'mediaDevices', {
        configurable: true,
        value: {
            enumerateDevices: vi.fn().mockResolvedValue([]),
            getUserMedia: vi.fn().mockRejectedValue(new Error('Camera unavailable in this browser.')),
        },
    });
}

describe('generic Scoring scanner shared host', () => {
    beforeEach(() => {
        sessionStorage.clear();
        setCameraUnavailable();
        vi.stubGlobal('fetch', vi.fn().mockImplementation(() => Promise.resolve(jsonResponse(intakeProjection()))));
    });

    afterEach(() => {
        cleanup();
        vi.restoreAllMocks();
        vi.unstubAllGlobals();
        sessionStorage.clear();
    });

    it('mounts the current shared workbench and offers image-first intake without premature identity entry', async () => {
        setCameraUnavailable();
        render(Scanner, {
            props: {
                applicant_number: '',
                outcome: null,
                candidates: [],
                recovery: null,
                pending_capture: null,
                workbench_projection: intakeProjection(),
                workbench_urls: urls,
            },
        });

        expect(screen.getByText('Capture an original paper image')).toBeTruthy();
        expect(document.querySelector('[data-omr-workbench]')?.getAttribute('data-omr-workbench-id')).toBe(workbenchId);
        const back = screen.getByRole('link', { name: 'Back to Scoring' });
        const destination = new URL(back.getAttribute('href') ?? '', window.location.origin);
        expect(destination.pathname).toBe('/scoring');
        expect(destination.origin).toBe(window.location.origin);
        expect(screen.queryByLabelText('Applicant Number')).toBeNull();
        expect(document.querySelector('input[type="file"]')).not.toBeNull();
        await waitFor(() => expect(globalThis.fetch).toHaveBeenCalled());
    });

    it('renders returned pending identity recovery and candidates in the shared queue, with only the protected server image URL', () => {
        const pending = {
            id: 73,
            version: 4,
            status: 'needs_review',
            resolution_code: 'applicant_unresolved',
            original_image_url: '/scoring/omr/captures/73/image',
            actions: {
                resolve_applicant: '/scoring/omr/captures/73/applicant',
                select_session: '/scoring/omr/captures/73/session',
                adopt: '/scoring/omr/captures/73/adopt',
                retry: '/scoring/omr/captures/73/retry',
            },
        };
        const projection = intakeProjection({
            revision: 3,
            context: {
                intake_pending: pending,
                intake_recovery: { code: 'applicant_unresolved', explanation: 'Identity needs staff confirmation.' },
                intake_candidates: [
                    { session_id: 108, exam_session_id: 8, exam_code: 'EX-08', room_name: 'Room A' },
                    { session_id: 109, exam_session_id: 9, exam_code: 'EX-09', room_name: 'Room B' },
                ],
            },
        });
        render(Scanner, {
            props: {
                pending_capture: { id: 999, status: 'stale-prop-must-not-win' },
                workbench_projection: projection,
                workbench_urls: urls,
            },
        });

        expect(screen.getByText('Pending intake record #73')).toBeTruthy();
        expect(screen.getByLabelText('Applicant identity recovery')).toBeTruthy();
        expect(screen.getByRole('button', { name: /EX-08/ })).toBeTruthy();
        expect(screen.getByRole('button', { name: /EX-09/ })).toBeTruthy();
        expect(screen.getByAltText('Server-protected original intake image').getAttribute('src')).toBe(pending.original_image_url);
        expect(document.querySelector('img[src="/scoring/omr/captures/999/image"]')).toBeNull();
    });

    it('holds an exact unknown operation across reload and reconciles only its persisted idempotency tuple', async () => {
        const target = freezeOmrCaptureTargetContext({
            workbenchId,
            clientCaptureId: captureId,
            pageNo: 1,
            captureRevision: 1,
            instanceId: null,
            sheetId: null,
        });
        if (!target) throw new Error('The test intake target must be canonical.');
        const operation = {
            operationId: '8a59f2c0-51f1-43d0-94eb-cc51342d0e64',
            idempotencyKey: 'd9311f80-1679-4077-ae42-707533c1f280',
            target,
        };
        expect(saveOmrCaptureSessionRecovery(42, workbenchId, operation)).toBe(true);
        const requests: Array<{ url: string; method: string }> = [];
        vi.stubGlobal('fetch', vi.fn().mockImplementation((input: RequestInfo | URL, init?: RequestInit) => {
            const url = new URL(String(input), window.location.origin);
            requests.push({ url: url.toString(), method: init?.method ?? 'GET' });
            const reconciliation = url.searchParams.has('capture_operation_id');
            const result = intakeProjection({
                context: reconciliation ? {
                    capture_receipt: {
                        operation_id: operation.operationId,
                        target_key: '',
                        page_no: null,
                        capture_id: null,
                        status: 'pending',
                    },
                } : {},
            });
            return Promise.resolve(jsonResponse(result));
        }));

        render(Scanner, {
            props: {
                workbench_projection: intakeProjection(),
                workbench_urls: urls,
            },
        });
        await fireEvent.click(await screen.findByRole('button', { name: 'Check outcome' }));

        await waitFor(() => expect(requests.some(({ url }) => {
            const parsed = new URL(url);
            return parsed.searchParams.get('capture_operation_id') === operation.operationId &&
                parsed.searchParams.get('capture_idempotency_key') === operation.idempotencyKey;
        })).toBe(true));
        expect(requests.every(({ method }) => method === 'GET')).toBe(true);
        expect(screen.queryByText('Applicant Number needs staff confirmation')).toBeNull();
        expect(sessionStorage.length).toBeGreaterThan(0);
    });
    it('transmits selected file bytes unchanged through the actual shared camera deck', async () => {
        const originalBytes = new Uint8Array([17, 33, 65, 129, 254]);
        const digest = vi.fn().mockResolvedValue(new ArrayBuffer(32));
        const imageBitmap = vi.fn();
        vi.stubGlobal('crypto', {
            randomUUID: vi.fn().mockReturnValue('9b02a4dd-d0d1-4cb4-9c89-48d35d119ab2'),
            subtle: { digest },
        } as unknown as Crypto);
        vi.stubGlobal('createImageBitmap', imageBitmap);
        let uploadedBytes: Uint8Array | null = null;
        const receivedPayload: { current: FormData | null } = { current: null };
        const fetchMock = vi.fn().mockImplementation(async (_input: RequestInfo | URL, init?: RequestInit) => {
            if (init?.method === 'POST' && init.body instanceof FormData) {
                const body = init.body;
                receivedPayload.current = body;
                const uploaded = body.get('image');
                if (uploaded instanceof Blob) uploadedBytes = new Uint8Array(await uploaded.arrayBuffer());
                return jsonResponse(intakeProjection({
                    revision: 3,
                    context: {
                        capture_receipt: {
                            operation_id: String(body.get('operation_id')),
                            target_key: String(body.get('target_key')),
                            page_no: 1,
                            capture_id: 84,
                            status: 'accepted',
                        },
                    },
                }));
            }
            return jsonResponse(intakeProjection());
        });
        vi.stubGlobal('fetch', fetchMock);
        render(Scanner, {
            props: {
                workbench_projection: intakeProjection(),
                workbench_urls: urls,
            },
        });

        const file = new File([originalBytes], 'paper.png', { type: 'image/png' });
        const input = document.querySelector('input[type=\"file\"]');
        if (!(input instanceof HTMLInputElement)) throw new Error('The shared CameraDeck upload input must render.');
        await fireEvent.change(input, { target: { files: [file] } });

        await waitFor(() => expect(uploadedBytes).not.toBeNull());
        expect(Array.from(uploadedBytes ?? [])).toEqual(Array.from(originalBytes));
        expect(receivedPayload.current?.get('intake_token')).toBe('encrypted-actor-scope-target-token');
        expect(receivedPayload.current?.get('crop_policy')).toBe('keep_original');
        expect(receivedPayload.current?.has('client_quad')).toBe(false);
        expect(imageBitmap).not.toHaveBeenCalled();
        expect(fetchMock.mock.calls.some(([, init]) => init?.method === 'POST')).toBe(true);
        await screen.findByRole('button', { name: 'Back to Camera' });
        await waitFor(() => expect(sessionStorage.length).toBe(0));
    });

    it('rejects an intake identity whose actor or UUID differs from its server context', () => {
        const valid = intakeProjection();
        const invalid = {
            ...valid,
            workbench_id: `production-intake:43:${captureId}`,
        } as OmrWorkbenchProjection;
        render(Scanner, {
            props: {
                workbench_projection: invalid,
                workbench_urls: urls,
            },
        });

        expect(screen.getByText('Scoring intake is unavailable')).toBeTruthy();
        expect(document.querySelector('[data-omr-workbench]')).toBeNull();
        expect(document.querySelector('input[type="file"]')).toBeNull();
    });
    it('does not mount intake capture for a diagnostic projection', () => {
        const valid = intakeProjection();
        const invalid = {
            ...valid,
            workbench_id: 'diagnostic:intake',
            execution_kind: 'diagnostic',
            context: { ...valid.context, execution_kind: 'diagnostic' },
        } as unknown as OmrWorkbenchProjection;
        render(Scanner, {
            props: {
                workbench_projection: invalid,
                workbench_urls: urls,
            },
        });

        expect(screen.getByText('Scoring intake is unavailable')).toBeTruthy();
        expect(document.querySelector('[data-omr-workbench]')).toBeNull();
        expect(document.querySelector('input[type=\"file\"]')).toBeNull();
    });
    it('resolves matching accepted recovery after the receipt transition advances revision', async () => {
        const target = freezeOmrCaptureTargetContext({
            workbenchId,
            clientCaptureId: captureId,
            pageNo: 1,
            captureRevision: 1,
            instanceId: null,
            sheetId: null,
        });
        if (!target) throw new Error('The test intake target must be canonical.');
        const operation = {
            operationId: '8a59f2c0-51f1-43d0-94eb-cc51342d0e64',
            idempotencyKey: 'd9311f80-1679-4077-ae42-707533c1f280',
            target,
        };
        expect(saveOmrCaptureSessionRecovery(42, workbenchId, operation)).toBe(true);
        const accepted = intakeProjection({
            revision: 3,
            context: {
                capture_receipt: {
                    operation_id: operation.operationId,
                    target_key: target.targetKey,
                    page_no: 1,
                    capture_id: 84,
                    status: 'accepted',
                },
            },
        });
        vi.stubGlobal('fetch', vi.fn().mockImplementation((input: RequestInfo | URL) => {
            const url = new URL(String(input), window.location.origin);
            return Promise.resolve(url.searchParams.has('capture_operation_id')
                ? jsonResponse(accepted)
                : jsonResponse(intakeProjection()));
        }));

        render(Scanner, {
            props: {
                workbench_projection: intakeProjection(),
                workbench_urls: urls,
            },
        });
        await fireEvent.click(await screen.findByRole('button', { name: 'Check outcome' }));

        await waitFor(() => expect(sessionStorage.length).toBe(0));
    });
    it('holds a terminal rejected intake and offers a fresh context without creating another operation', async () => {
        const rejected = intakeProjection({
            revision: 3,
            commands: [],
            context: {
                capture_receipt: {
                    operation_id: '8a59f2c0-51f1-43d0-94eb-cc51342d0e64',
                    target_key: 'production-intake-target',
                    page_no: 1,
                    capture_id: null,
                    status: 'rejected',
                },
            },
        });
        const fetchMock = vi.fn().mockResolvedValue(jsonResponse(rejected));
        vi.stubGlobal('fetch', fetchMock);
        render(Scanner, {
            props: {
                workbench_projection: rejected,
                workbench_urls: urls,
            },
        });

        const upload = document.querySelector('input[type="file"]');
        expect(upload).toBeInstanceOf(HTMLInputElement);
        expect((upload as HTMLInputElement).disabled).toBe(true);
        expect((screen.getByRole('button', { name: /Upload one page image/ }) as HTMLButtonElement).disabled).toBe(true);
        const freshIntake = new URL(screen.getByRole('link', { name: 'Start a fresh Scoring intake' }).getAttribute('href') ?? '', window.location.href);
        expect(freshIntake.pathname).toBe('/scoring/omr');
        expect(freshIntake.search).toBe('');
        expect(fetchMock.mock.calls.some(([, init]) => init?.method === 'POST')).toBe(false);
        expect(sessionStorage.length).toBe(0);
    });

    it('retains recovery metadata and holds a confirmed receipt when storage cleanup fails', async () => {
        const operationId = '9b02a4dd-d0d1-4cb4-9c89-48d35d119ab2';
        const removeItem = vi.spyOn(Object.getPrototypeOf(sessionStorage), 'removeItem').mockImplementation(() => {
            throw new Error('storage removal unavailable');
        });
        let uploaded = false;
        vi.stubGlobal('crypto', {
            randomUUID: vi.fn().mockReturnValue(operationId),
            subtle: { digest: vi.fn().mockResolvedValue(new ArrayBuffer(32)) },
        } as unknown as Crypto);
        vi.stubGlobal('fetch', vi.fn().mockImplementation(async (_input: RequestInfo | URL, init?: RequestInit) => {
            if (init?.method === 'POST' && init.body instanceof FormData) {
                uploaded = true;
                const body = init.body;
                return jsonResponse(intakeProjection({
                    revision: 3,
                    commands: [],
                    context: {
                        capture_receipt: {
                            operation_id: String(body.get('operation_id')),
                            target_key: String(body.get('target_key')),
                            page_no: 1,
                            capture_id: 84,
                            status: 'accepted',
                        },
                        intake_pending: {
                            id: 84,
                            version: 1,
                            status: 'needs_review',
                            resolution_code: 'applicant_unresolved',
                            original_image_url: '/scoring/omr/captures/84/image',
                            actions: {},
                        },
                    },
                }));
            }
            return jsonResponse(intakeProjection());
        }));
        render(Scanner, {
            props: {
                workbench_projection: intakeProjection(),
                workbench_urls: urls,
            },
        });

        const fileInput = document.querySelector('input[type="file"]');
        if (!(fileInput instanceof HTMLInputElement)) throw new Error('The shared CameraDeck upload input must render.');
        await fireEvent.change(fileInput, {
            target: { files: [new File([new Uint8Array([7, 11, 19])], 'paper.png', { type: 'image/png' })] },
        });

        await waitFor(() => expect(uploaded).toBe(true));
        const cleanupMessage = 'The server confirmed the outcome, but its recovery reference could not be cleared. Reload and check the outcome before another capture.';
        expect((await screen.findByText(cleanupMessage)).textContent).toBe(cleanupMessage);
        expect(screen.queryByText(/No capture (was )?submitted|No capture request was sent/i)).toBeNull();
        const retained = sessionStorage.getItem(`nexiam.omr.capture.recovery.v1:42:${encodeURIComponent(workbenchId)}`);
        expect(retained).not.toBeNull();
        expect(JSON.parse(retained ?? '{}').operation.operationId).toBe(operationId);
        expect((document.querySelector('input[type="file"]') as HTMLInputElement).disabled).toBe(true);
        expect(removeItem).toHaveBeenCalled();
    });
});
