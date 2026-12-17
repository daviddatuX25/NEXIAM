<script>
    import { Download, Eye, LoaderCircle } from 'lucide-svelte';
    import { tick, untrack } from 'svelte';
    import * as Dialog from '@/Components/ui/dialog';
    import { newIdempotencyKey } from '@/lib/utils';

    let {
        item,
        mode = 'portal',
        expectedAttemptVersion,
        onChanged = () => {},
    } = $props();
    let reviewOpen = $state(false);
    let outcome = $state('acceptable_copy');
    let instruction = $state('');
    let idempotencyKey = $state('');
    let busy = $state(false);
    let progress = $state(0);
    let error = $state('');
    let fieldErrors = $state({});
    let status = $state('');
    let retryFile = $state(null);
    let uploadOperationId = $state('');

    let photoPreview = $state(null);
    let photoBusy = $state(false);
    let photoAccepted = $state(false);
    let photoContext = '';

    $effect(() => {
        const nextContext = JSON.stringify([
            mode,
            item?.requirement_code ?? null,
            item?.requirement_id ?? null,
            item?.set_id ?? null,
            item?.item_id ?? null,
            item?.is_current_set ?? null,
            expectedAttemptVersion ?? item?.expected_attempt_version ?? null,
            item?.requirement_policy_revision ?? item?.expected_policy_revision ?? null,
            item?.current_submission?.id ?? null,
            item?.current_submission?.status ?? null,
            item?.current_submission?.mime ?? null,
            item?.photo_prefill?.schema_ready ?? false,
            item?.photo_prefill?.policy_enabled ?? false,
            item?.photo_prefill?.enabled ?? false,
            item?.photo_prefill?.has_current_photo ?? false,
            item?.photo_prefill?.purpose_acceptance_receipt_id ?? null,
            item?.photo_prefill?.notice?.public_policy_id ?? null,
            item?.photo_prefill?.notice?.public_policy_revision_id ?? null,
            item?.photo_prefill?.notice?.public_policy_revision ?? null,
            item?.photo_prefill?.notice?.public_policy_digest ?? null,
            item?.photo_prefill?.notice?.purpose_version ?? null,
            item?.photo_prefill?.acceptance_url ?? null,
            item?.photo_prefill?.preview_url ?? null,
            item?.photo_prefill?.selection_url ?? null,
        ]);
        const accepted = Boolean(item?.photo_prefill?.accepted);
        const selected = Boolean(item?.photo_prefill?.selected);
        untrack(() => {
            if (nextContext !== photoContext || !accepted) {
                photoPreview = null;
            } else if (photoPreview !== null && photoPreview.selected !== selected) {
                photoPreview = { ...photoPreview, selected };
            }
            photoContext = nextContext;
        });
        photoAccepted = accepted;
    });

    async function acceptCurrentPhotoPurpose() {
        const notice = item?.photo_prefill?.notice;
        if (!notice || !item?.photo_prefill?.acceptance_url || photoBusy) return;
        const context = photoContext;
        photoBusy = true;
        error = '';
        try {
            await photoPost(item.photo_prefill.acceptance_url, {
                operation_id: newIdempotencyKey(),
                accepted: true,
                public_policy_id: notice.public_policy_id,
                public_policy_revision_id: notice.public_policy_revision_id,
                public_policy_revision: notice.public_policy_revision,
                public_policy_digest: notice.public_policy_digest,
                photo_purpose_version: notice.purpose_version,
            });
            if (context !== photoContext || mode !== 'portal') return;
            status = 'You accepted this published photo-use purpose. Preview the current photo before choosing it.';
            const refreshed = await onChanged({});
            await tick();
            if (mode === 'portal' && (!refreshed || !photoAccepted)) {
                error = 'Your acceptance was saved. Reload this page before previewing the current photo.';
            }
        } catch (cause) {
            if (context === photoContext) {
                error = cause instanceof Error ? cause.message : 'The photo-use purpose could not be accepted.';
            }
        } finally {
            photoBusy = false;
        }
    }
    function token() {
        return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    }
    async function photoPost(url, body) {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token(),
            },
            body: JSON.stringify(body),
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(result.message ?? Object.values(result.errors ?? {}).flat()[0] ?? 'The photo request could not be completed.');
        }

        return result;
    }
    async function previewCurrentPhoto() {
        const photo = item?.photo_prefill;
        if (!photo?.enabled || !photo.has_current_photo || !photo.preview_url || !photoAccepted || photoBusy) return;
        const context = photoContext;
        photoBusy = true;
        error = '';
        try {
            const preview = await photoPost(photo.preview_url, {});
            if (context !== photoContext || !photoAccepted || mode !== 'portal') return;
            photoPreview = preview;
        } catch (cause) {
            if (context === photoContext) {
                error = cause instanceof Error ? cause.message : 'The current photo could not be previewed safely.';
            }
        } finally {
            photoBusy = false;
        }
    }

    async function chooseCurrentPhoto(selected) {
        const photo = item?.photo_prefill;
        if (!photo?.selection_url || photoBusy
            || (selected && (!photo.policy_enabled || !photo.enabled || !photoAccepted || !photoPreview?.preview_receipt_id))) return;
        const context = photoContext;
        photoBusy = true;
        error = '';
        try {
            const result = await photoPost(photo.selection_url, {
                preview_receipt_id: selected ? photoPreview.preview_receipt_id : null,
                operation_id: newIdempotencyKey(),
                selected,
            });
            if (context !== photoContext || (selected && !photoAccepted) || mode !== 'portal') return;
            photoPreview = photoPreview === null ? null : { ...photoPreview, selected: Boolean(result.selected) };
            status = result.selected
                ? 'This exact previewed photo is selected for the existing Form 1a/1b frames. Two physical nametagged photos remain required.'
                : 'Both official photo frames will remain blank. Physical photos and signatures remain required.';
            onChanged(result);
        } catch (cause) {
            if (context === photoContext) {
                error = cause instanceof Error ? cause.message : 'The photo choice could not be saved. Preview the current photo again.';
            }
        } finally {
            photoBusy = false;
        }
    }
    function closeDialog() {
        if (!busy) reviewOpen = false;
    }

    function stageReplacement(file) {
        if (busy) return;
        if (!uploadOperationId || file !== retryFile)
            uploadOperationId = newIdempotencyKey();
        retryFile = file;
        error = '';
        status = '';
        fieldErrors = {};
        busy = true;
        progress = 0;
        const data = new FormData();
        data.append('operation_id', uploadOperationId);
        data.append('requirement_id', String(item.requirement_id));
        data.append(
            'expected_attempt_version',
            String(
                expectedAttemptVersion ?? item.expected_attempt_version ?? '',
            ),
        );
        data.append('set_id', String(item.set_id));
        data.append('item_id', String(item.item_id));
        data.append(
            'expected_policy_revision',
            String(
                item.requirement_policy_revision ??
                    item.expected_policy_revision ??
                    '',
            ),
        );
        data.append('file', file);
        const request = new XMLHttpRequest();
        request.open('POST', item.upload_url);
        request.withCredentials = true;
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        request.setRequestHeader('X-CSRF-TOKEN', token());
        request.upload.onprogress = (event) => {
            if (event.lengthComputable)
                progress = Math.round((event.loaded / event.total) * 100);
        };
        request.onerror = () => {
            error =
                'The upload was interrupted. Check your connection and choose the file again.';
            busy = false;
        };
        request.onload = () => {
            let result = {};
            try {
                result = JSON.parse(request.responseText || '{}');
            } catch {}
            if (request.status < 200 || request.status >= 300) {
                const fields =
                    result.errors &&
                    Object.values(result.errors).flat().join(' ');
                error =
                    fields ||
                    result.message ||
                    (request.status === 409
                        ? 'The document list changed. Reload before replacing this copy.'
                        : `Replacement failed (${request.status}). Choose the file again to retry.`);
            } else if (result.status === 'failed') {
                error =
                    'The copy did not pass processing. Your earlier copy, if any, is unchanged. Retry or submit a different supported file.';
            } else {
                status =
                    result.status === 'processing' ||
                    result.status === 'pending_processing'
                        ? 'The copy is still processing; it is not attached yet. Retry this operation to check its result.'
                        : 'Copy received. Any previous copy remains in history.';
                if (result.submission_id) {
                    retryFile = null;
                    uploadOperationId = '';
                    onChanged(result);
                }
            }
            busy = false;
        };
        request.send(data);
    }

    async function submitReview(event) {
        event.preventDefault();
        error = '';
        fieldErrors = {};
        busy = true;
        if (!idempotencyKey) idempotencyKey = newIdempotencyKey();
        const payload = {
            expected_attempt_version:
                expectedAttemptVersion ?? item.expected_attempt_version,
            set_id: item.set_id,
            item_id: item.item_id,
            submission_revision_id: item.current_submission?.id,
            expected_review_id: item.current_submission?.review?.id ?? null,
            outcome,
            applicant_instruction:
                outcome === 'correction_needed' ? instruction : null,
            idempotency_key: idempotencyKey,
        };
        try {
            const response = await fetch(item.review_url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token(),
                },
                body: JSON.stringify(payload),
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                if (response.status === 422 && result.errors)
                    fieldErrors = result.errors;
                throw new Error(
                    response.status === 409
                        ? result.message ||
                              'This copy changed while you were reviewing it. Reload the current revision before deciding.'
                        : result.message ||
                              'The review could not be saved. Your entered instruction is still here; retry the same operation.',
                );
            }
            status =
                outcome === 'acceptable_copy'
                    ? 'Copy reviewed as acceptable. Physical verification remains separate.'
                    : 'Correction request recorded for this exact copy revision.';
            reviewOpen = false;
            idempotencyKey = '';
            instruction = '';
            onChanged(result);
        } catch (cause) {
            error =
                cause instanceof Error
                    ? cause.message
                    : 'The review could not be saved.';
        } finally {
            busy = false;
        }
    }

    const safePages = $derived(item?.current_submission?.preview_urls ?? []);
</script>

{#if item?.current_submission}
    <section
        class="border-border/80 bg-card space-y-3 rounded-xl border p-4"
        aria-label="Submitted document copy"
    >
        <div class="flex min-w-0 flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="text-foreground font-semibold break-words">
                    {item.current_submission.file_name}
                </h3>
                <p class="text-muted-foreground mt-1 text-sm">
                    {item.current_submission.mime} · {item.current_submission
                        .byte_size} bytes · {item.current_submission.status}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                {#if item.current_submission.download_url}<a
                        class="border-border text-foreground hover:bg-muted/60 focus-visible:outline-ring inline-flex min-h-11 items-center gap-2 rounded-md border px-3 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2"
                        href={item.current_submission.download_url}
                        ><Download class="size-4" aria-hidden="true" />Download
                        original</a
                    >{/if}
                {#if mode === 'staff' && item.review_url}<button
                        type="button"
                        class="bg-primary text-primary-foreground focus-visible:outline-ring min-h-11 rounded-md px-4 text-sm font-semibold hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2"
                        onclick={() => {
                            error = '';
                            fieldErrors = {};
                            reviewOpen = true;
                        }}>Review copy</button
                    >{/if}
            </div>
        </div>
        {#if safePages.length}
            <div
                class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2"
                aria-label="Safe processed document pages"
            >
                {#each safePages as page, index (page.url)}
                    <figure
                        class="border-border bg-background min-w-0 space-y-2 rounded-lg border p-2"
                    >
                        <a
                            href={page.url}
                            class="focus-visible:outline-ring block rounded focus-visible:outline-2 focus-visible:outline-offset-2"
                            target="_blank"
                            rel="noreferrer"
                            aria-label={`Open safe preview page ${page.page ?? index + 1}`}
                            ><img
                                src={page.url}
                                alt={`Safe processed preview, page ${page.page ?? index + 1}`}
                                loading="lazy"
                                class="max-h-[32rem] w-full rounded object-contain"
                            /></a
                        >
                        <figcaption class="text-muted-foreground text-sm">
                            Page {page.page ?? index + 1}
                            <Eye class="inline size-4" aria-hidden="true" />
                        </figcaption>
                    </figure>
                {/each}
            </div>
        {:else}<p class="text-muted-foreground text-sm">
                A safe preview is not available yet.
            </p>{/if}
        {#if item.current_submission.review}
            <div class="bg-muted/40 space-y-1 rounded-md p-3 text-sm">
                <p class="font-medium">
                    {item.current_submission.review.outcome ===
                    'acceptable_copy'
                        ? 'Digital copy: acceptable'
                        : 'Digital copy: correction needed'}
                </p>
                {#if item.current_submission.review.applicant_instruction}<p
                        class="whitespace-pre-wrap"
                    >
                        {item.current_submission.review.applicant_instruction}
                    </p>{/if}
                <p class="text-muted-foreground">
                    Physical verification is separate.
                </p>
            </div>
        {/if}
        {#if item.history?.length}<details
                class="border-border rounded-md border p-3"
            >
                <summary
                    class="min-h-11 cursor-pointer py-2 text-sm font-medium"
                    >Previous copies and review history ({item.history
                        .length})</summary
                >
                <ol class="space-y-2 pt-2">
                    {#each item.history as revision (revision.id)}<li
                            class="text-muted-foreground text-sm break-words"
                        >
                            {revision.file_name} · {revision.status}{#if revision.review?.outcome}
                                · {revision.review.outcome}{/if}
                        </li>{/each}
                </ol>
            </details>{/if}
        {#if mode === 'portal' && item.requirement_code === 'passport_photos'}
            <section class="border-border bg-muted/20 space-y-3 rounded-lg border p-3" aria-label="Optional official ICAT photo use">
                <p class="text-muted-foreground text-sm">
                    Two physical photos with nametags remain required. A digital photo does not replace physical photos or signatures.
                </p>
                {#if !item.photo_prefill?.schema_ready}
                    <p class="text-muted-foreground text-sm" role="status">
                        Photo use is unavailable until the photo policy schema is installed. Both official frames remain blank.
                    </p>
                {:else if item.photo_prefill?.selection_stale && !item.photo_prefill?.policy_enabled}
                    <p class="text-muted-foreground text-sm" role="status">
                        The previously selected photo is no longer eligible under the current policy or source. It will not print unless you explicitly choose the current photo again.
                    </p>
                    {#if item.photo_prefill?.selection_url}
                        <button
                            type="button"
                            class="border-border bg-background text-foreground inline-flex min-h-11 items-center rounded-md border px-3 text-sm font-medium"
                            disabled={photoBusy}
                            onclick={() => chooseCurrentPhoto(false)}
                        >Keep both frames blank</button>
                    {/if}
                {:else if item.photo_prefill?.policy_enabled && item.photo_prefill?.enabled && item.photo_prefill?.notice}
                    <p class="text-foreground text-sm">{item.photo_prefill.notice.notice}</p>
                    <p class="text-muted-foreground text-xs">
                        The complete photo, including a name tag, is contained without cropping in each original frame. Screen preview is not print scale; print at 100% / Actual size. The image is not a true 2×2-inch print.
                    </p>
                    {#if !photoAccepted}
                        <button
                            type="button"
                            class="border-border bg-background text-foreground inline-flex min-h-11 items-center rounded-md border px-3 text-sm font-medium"
                            disabled={photoBusy}
                            onclick={acceptCurrentPhotoPurpose}
                        >{photoBusy ? 'Saving acceptance…' : 'Accept this photo-use purpose'}</button>
                    {/if}
                    {#if photoAccepted && item.photo_prefill.has_current_photo}
                        <button
                            type="button"
                            class="border-border bg-background text-foreground inline-flex min-h-11 items-center rounded-md border px-3 text-sm font-medium"
                            disabled={photoBusy}
                            onclick={previewCurrentPhoto}
                        >{photoBusy ? 'Preparing preview…' : 'Preview the current photo in both frames'}</button>
                    {:else if photoAccepted}
                        <p class="text-muted-foreground text-sm">No current clean JPEG or PNG photo is available to preview. You may upload an optional replacement and continue without one.</p>
                    {/if}
                    {#if item.photo_prefill.selection_stale}
                        <p class="text-muted-foreground text-sm" role="status">
                            The prior photo choice no longer matches the current photo, policy, or purpose. Preview and choose the current photo again, or keep both frames blank.
                        </p>
                    {/if}
                    {#if photoPreview?.preview_data_url}
                        <div class="grid gap-3 sm:grid-cols-2">
                            <figure class="space-y-2">
                                <div class="border-border bg-background flex w-full items-center justify-center overflow-hidden rounded-md border p-1" style="aspect-ratio: 83.28 / 76.82">
                                    <img
                                        src={photoPreview.preview_data_url}
                                        alt="Complete sanitized portrait fitted inside the existing Form 1a frame"
                                        class="h-full w-full object-contain"
                                    />
                                </div>
                                <figcaption class="text-muted-foreground text-xs">Form 1a · 83.28 × 76.82 pt (1.157 × 1.067 in)</figcaption>
                            </figure>
                            <figure class="space-y-2">
                                <div class="border-border bg-background flex w-full items-center justify-center overflow-hidden rounded-md border p-1" style="aspect-ratio: 83.28 / 74.55">
                                    <img
                                        src={photoPreview.preview_data_url}
                                        alt="Complete sanitized portrait fitted inside the existing Form 1b frame"
                                        class="h-full w-full object-contain"
                                    />
                                </div>
                                <figcaption class="text-muted-foreground text-xs">Form 1b · 83.28 × 74.55 pt (1.157 × 1.035 in)</figcaption>
                            </figure>
                        </div>
                    {/if}
                    {#if item.photo_prefill.policy_enabled}
                        <div class="flex flex-wrap gap-2">
                            {#if photoPreview?.preview_receipt_id}
                                <button
                                    type="button"
                                    aria-pressed={photoPreview.selected ?? item.photo_prefill.selected}
                                    class="bg-primary text-primary-foreground inline-flex min-h-11 items-center rounded-md px-3 text-sm font-semibold"
                                    disabled={photoBusy || !photoAccepted}
                                    onclick={() => chooseCurrentPhoto(true)}
                                >Use this photo on Form 1a/1b</button>
                            {/if}
                            <button
                                type="button"
                                aria-pressed={!(photoPreview?.selected ?? item.photo_prefill.selected)}
                                class="border-border bg-background text-foreground inline-flex min-h-11 items-center rounded-md border px-3 text-sm font-medium"
                                disabled={photoBusy}
                                onclick={() => chooseCurrentPhoto(false)}
                            >Keep both frames blank</button>
                        </div>
                    {/if}
                {:else if item.photo_prefill?.policy_enabled}
                    <p class="text-muted-foreground text-sm" role="status">
                        Photo printing is unavailable because the current published Privacy Policy does not contain the approved photo-use notice. Both frames remain blank.
                    </p>
                    <button
                        type="button"
                        class="border-border bg-background text-foreground inline-flex min-h-11 items-center rounded-md border px-3 text-sm font-medium"
                        disabled={photoBusy}
                        onclick={() => chooseCurrentPhoto(false)}
                    >Keep both frames blank</button>
                {:else}
                    <p class="text-muted-foreground text-sm">Current requirement policy leaves both official form frames blank.</p>
                {/if}
            </section>
        {/if}
        {#if mode === 'portal' && item.can_upload && item.upload_url}
            <label
                class="border-border bg-background text-foreground hover:bg-muted/60 focus-visible:outline-ring inline-flex min-h-11 w-full cursor-pointer items-center justify-center rounded-lg border px-4 py-2 text-sm font-semibold focus-within:outline-2 focus-within:outline-offset-2 sm:w-auto"
                >Choose replacement copy<input
                    class="sr-only"
                    type="file"
                    accept="application/pdf,image/jpeg,image/png"
                    aria-label={`Choose replacement copy for ${item.label}`}
                    disabled={busy}
                    onchange={(event) => {
                        const file = event.currentTarget.files?.[0];
                        event.currentTarget.value = '';
                        if (file) stageReplacement(file);
                    }}
                /></label
            >
        {/if}
        {#if status}<p
                role="status"
                class="bg-muted/50 text-foreground rounded-md p-3 text-sm"
            >
                {status}
            </p>{/if}
    </section>
{/if}

{#if mode === 'portal' && !item?.current_submission && item?.can_upload}
    <section class="border-border bg-card space-y-3 rounded-xl border p-4">
        <h3 class="font-semibold">{item.label}</h3>
        {#if item.details_plain_text}<p
                class="text-muted-foreground text-sm whitespace-pre-wrap"
            >
                {item.details_plain_text}
            </p>{/if}
        <p class="text-muted-foreground text-sm">
            No digital copy attached. Upload is optional and does not complete
            physical verification.
        </p>
        <label
            class="border-border inline-flex min-h-11 cursor-pointer items-center rounded-md border px-3 text-sm font-medium"
        >
            Choose optional copy
            <input
                class="sr-only"
                type="file"
                accept="application/pdf,image/jpeg,image/png"
                disabled={busy}
                aria-label={`Choose optional copy for ${item.label}`}
                onchange={(event) => {
                    const file = event.currentTarget.files?.[0];
                    event.currentTarget.value = '';
                    if (file) stageReplacement(file);
                }}
            />
        </label>
    </section>
{/if}
{#if mode === 'portal' && busy}<p
        role="status"
        class="text-muted-foreground text-sm"
    >
        Uploading and processing… {progress}%
    </p>{/if}
{#if mode === 'portal' && error}<p
        role="alert"
        class="text-destructive text-sm"
    >
        {error}
    </p>{/if}
{#if mode === 'portal' && retryFile && !busy}
    <button
        type="button"
        class="border-border min-h-11 rounded-md border px-3 text-sm font-medium"
        onclick={() => stageReplacement(retryFile)}>Retry this upload</button
    >
{/if}

{#if mode === 'staff' && reviewOpen}
    <Dialog.Root bind:open={reviewOpen}>
        <Dialog.Content class="max-h-[90dvh] w-full max-w-xl overflow-y-auto">
            <Dialog.Header>
                <Dialog.Title>Review digital copy</Dialog.Title>
                <Dialog.Description
                    >This decision concerns this exact copy only. It does not
                    mark the original physically verified.</Dialog.Description
                >
            </Dialog.Header>
            <form class="mt-5 space-y-4" onsubmit={submitReview}>
                <fieldset class="space-y-3">
                    <legend class="text-foreground text-sm font-medium"
                        >Copy outcome</legend
                    >
                    <label
                        class="text-foreground flex min-h-11 items-center gap-3 text-sm"
                        ><input
                            type="radio"
                            name="copy-outcome"
                            value="acceptable_copy"
                            bind:group={outcome}
                        />Acceptable copy — original may still require physical
                        inspection</label
                    >
                    <label
                        class="text-foreground flex min-h-11 items-center gap-3 text-sm"
                        ><input
                            type="radio"
                            name="copy-outcome"
                            value="correction_needed"
                            bind:group={outcome}
                        />Correction needed</label
                    >
                </fieldset>
                {#if outcome === 'correction_needed'}<label
                        class="text-foreground block space-y-1 text-sm font-medium"
                        >Applicant correction instruction<textarea
                            bind:value={instruction}
                            required
                            maxlength="2000"
                            rows="4"
                            class="border-input bg-background text-foreground focus-visible:outline-ring w-full rounded-md border p-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2"
                        ></textarea>{#if fieldErrors.applicant_instruction}<span
                                class="text-destructive block"
                                >{fieldErrors.applicant_instruction[0]}</span
                            >{/if}</label
                    >{/if}
                {#if fieldErrors.expected_attempt_version}<p
                        class="text-destructive text-sm"
                    >
                        {fieldErrors.expected_attempt_version[0]}
                    </p>{/if}
                {#if error}<p
                        role="alert"
                        class="border-destructive/40 bg-destructive/10 text-destructive rounded-md border p-3 text-sm"
                    >
                        {error}
                    </p>{/if}
                <div
                    class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"
                >
                    <button
                        type="button"
                        class="border-border text-foreground focus-visible:outline-ring min-h-11 rounded-md border px-4 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2"
                        disabled={busy}
                        onclick={closeDialog}>Cancel</button
                    ><button
                        type="submit"
                        class="bg-primary text-primary-foreground focus-visible:outline-ring inline-flex min-h-11 items-center justify-center gap-2 rounded-md px-4 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2"
                        disabled={busy}
                        >{#if busy}<LoaderCircle
                                class="size-4 animate-spin"
                                aria-hidden="true"
                            />Saving…{:else}Save review{/if}</button
                    >
                </div>
            </form>
        </Dialog.Content>
    </Dialog.Root>
{/if}
