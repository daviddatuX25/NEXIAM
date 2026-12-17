// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/svelte';
import { afterEach, expect, it, vi } from 'vitest';
import AdmissionDocumentCopyReview from '../../resources/js/Components/Admission/AdmissionDocumentCopyReview.svelte';

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
});

type PhotoPrefill = {
    schema_ready: boolean;
    policy_enabled: boolean;
    enabled: boolean;
    accepted: boolean;
    purpose_acceptance_receipt_id: number | null;
    has_current_photo: boolean;
    selected: boolean;
    selection_stale: boolean;
    notice: {
        notice: string;
        public_policy_id: number;
        public_policy_revision_id: number;
        public_policy_revision: number;
        public_policy_digest: string;
        purpose_version: number;
    } | null;
    acceptance_url: string | null;
    preview_url: string | null;
    selection_url: string;
};

type PhotoItem = {
    requirement_id: number;
    item_id: number;
    set_id: number;
    expected_attempt_version: number;
    requirement_code: string | null;
    label: string;
    is_mandatory: boolean;
    can_upload: boolean;
    current_submission: {
        id: number;
        file_name: string;
        mime: string;
        status: string;
        preview_urls: string[];
    };
    history: never[];
    photo_prefill: PhotoPrefill;
};

const photoItem = (
    requirement_code: string | null = 'passport_photos',
    accepted = false,
): PhotoItem => ({
    requirement_id: 12,
    item_id: 31,
    set_id: 4,
    expected_attempt_version: 2,
    requirement_code,
    label: 'Passport photos',
    is_mandatory: true,
    can_upload: false,
    current_submission: {
        id: 55,
        file_name: 'passport.jpg',
        mime: 'image/jpeg',
        status: 'available',
        preview_urls: [],
    },
    history: [],
    photo_prefill: {
        schema_ready: true,
        policy_enabled: true,
        enabled: true,
        accepted,
        purpose_acceptance_receipt_id: accepted ? 7001 : null,
        has_current_photo: true,
        selected: false,
        selection_stale: false,
        notice: {
            notice: 'Approved photo-use purpose.',
            public_policy_id: 1,
            public_policy_revision_id: 2,
            public_policy_revision: 3,
            public_policy_digest: 'approved-digest',
            purpose_version: 1,
        },
        acceptance_url: '/photo-purpose',
        preview_url: '/photo-preview',
        selection_url: '/photo-selection',
    },
});

it('shows explicit photo-purpose controls only for the projected passport-photo requirement', () => {
    const { unmount } = render(AdmissionDocumentCopyReview, {
        props: { item: photoItem(), mode: 'portal', expectedAttemptVersion: 2 },
    });

    expect(screen.getByRole('region', { name: 'Optional official ICAT photo use' })).toBeTruthy();
    expect(screen.getByRole('button', { name: 'Accept this photo-use purpose' })).toBeTruthy();
    unmount();

    render(AdmissionDocumentCopyReview, {
        props: { item: photoItem(null), mode: 'portal', expectedAttemptVersion: 2 },
    });
    expect(screen.queryByRole('region', { name: 'Optional official ICAT photo use' })).toBeNull();
});
it('lets the applicant explicitly clear a formerly selected photo after policy deactivation', async () => {
    const fetchMock = vi.fn(async (_input: RequestInfo | URL, _init?: RequestInit) =>
        Response.json({ selected: false }),
    );
    vi.stubGlobal('fetch', fetchMock);
    const item = photoItem();
    item.photo_prefill.policy_enabled = false;
    item.photo_prefill.enabled = false;
    item.photo_prefill.notice = null;
    item.photo_prefill.acceptance_url = null;
    item.photo_prefill.preview_url = null;
    item.photo_prefill.selection_stale = true;

    render(AdmissionDocumentCopyReview, {
        props: { item, mode: 'portal', expectedAttemptVersion: 2 },
    });
    expect(screen.getByText(/previously selected photo is no longer eligible/i)).toBeTruthy();
    await fireEvent.click(screen.getByRole('button', { name: 'Keep both frames blank' }));
    await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(1));

    expect(fetchMock.mock.calls[0][0]).toBe('/photo-selection');
    expect(JSON.parse(String(fetchMock.mock.calls[0][1]?.body))).toMatchObject({ selected: false });
});

it('keeps a current preview usable across a fresh projection but clears it when its notice changes', async () => {
    vi.stubGlobal('fetch', vi.fn(async () => Response.json({
        preview_receipt_id: 7001,
        preview_data_url: 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a1XcAAAAASUVORK5CYII=',
        preview_checksum: 'synthetic-preview',
    })));
    const item = photoItem('passport_photos', true);
    const view = render(AdmissionDocumentCopyReview, {
        props: { item, mode: 'portal', expectedAttemptVersion: 2 },
    });
    await fireEvent.click(screen.getByRole('button', { name: 'Preview the current photo in both frames' }));
    await screen.findByRole('button', { name: 'Use this photo on Form 1a/1b' });

    await view.rerender({ item: structuredClone(item), mode: 'portal', expectedAttemptVersion: 2 });
    expect(screen.getByRole('button', { name: 'Use this photo on Form 1a/1b' })).toBeTruthy();
    const selected = structuredClone(item);
    selected.photo_prefill.selected = true;
    await view.rerender({ item: selected, mode: 'portal', expectedAttemptVersion: 2 });
    expect(screen.getByRole('button', { name: 'Use this photo on Form 1a/1b' }).getAttribute('aria-pressed')).toBe('true');

    const successor = structuredClone(item);
    if (successor.photo_prefill.notice === null) {
        throw new Error('Accepted photo fixture requires its published purpose notice.');
    }
    successor.photo_prefill.notice.public_policy_revision_id = 3;
    successor.photo_prefill.notice.public_policy_digest = 'successor-approved-digest';
    successor.photo_prefill.purpose_acceptance_receipt_id = 7002;
    await view.rerender({ item: successor, mode: 'portal', expectedAttemptVersion: 2 });
    expect(screen.queryByRole('button', { name: 'Use this photo on Form 1a/1b' })).toBeNull();
});

it('keeps preview unavailable when purpose acceptance succeeds but its authoritative refresh fails', async () => {
    vi.stubGlobal('fetch', vi.fn(async () => Response.json({ accepted: true })));
    render(AdmissionDocumentCopyReview, {
        props: {
            item: photoItem(),
            mode: 'portal',
            expectedAttemptVersion: 2,
            onChanged: async () => false,
        },
    });

    await fireEvent.click(screen.getByRole('button', { name: 'Accept this photo-use purpose' }));
    await screen.findByRole('alert');
    expect(screen.queryByRole('button', { name: 'Preview the current photo in both frames' })).toBeNull();
    expect(screen.getByRole('button', { name: 'Keep both frames blank' }).hasAttribute('disabled')).toBe(false);
});
