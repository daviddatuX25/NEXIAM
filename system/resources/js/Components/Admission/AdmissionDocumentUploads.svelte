<script>
    import { FileText, LoaderCircle, ShieldCheck, Upload } from 'lucide-svelte';
    import { newIdempotencyKey } from '@/lib/utils';

    let {
        items = [],
        draftContext = null,
        privacyPolicy = null,
        applicantType = 'new',
        declarations = {},
        termsAccepted = false,
        createDraftUrl = '/apply/documents/draft',
        onDraft = () => {},
        onHandle = () => {},
        onPhotoSelection = () => {},
        submissionStarted = false,
    } = $props();
    let ownedDraft = $state(null);

    let active = $state(null);
    let error = $state('');
    let notice = $state('');
    let handles = $state({});
    let retryUpload = $state({});
    let selectedFiles = $state({});
    let photoChoices = $state({});
    let stagingQueueRunning = false;
    let previousUploadContextIdentity = '';

    const policyIdentity = $derived(
        privacyPolicy
            ? `${privacyPolicy.id}:${privacyPolicy.revision_id}:${privacyPolicy.digest}`
            : '',
    );
    const policyReadable = $derived(
        Boolean(
            privacyPolicy?.id &&
            privacyPolicy?.revision_id &&
            privacyPolicy?.digest &&
            privacyPolicy?.revision_number &&
            typeof privacyPolicy?.content === 'string' &&
            privacyPolicy.content.trim(),
        ),
    );
    const itemsIdentity = $derived(
        JSON.stringify(
            items.map((item) => [
                item.requirement_id,
                item.expected_policy_revision ?? null,
                item.upload_url ?? null,
                item.can_upload ?? null,
                item.include_photo_on_official_form ?? null,
                item.photo_purpose?.purpose_version ?? null,
                item.photo_purpose?.public_policy_id ?? null,
                item.photo_purpose?.public_policy_revision_id ?? null,
                item.photo_purpose?.public_policy_digest ?? null,
            ]),
        ),
    );
    const uploadContextIdentity = $derived(
        JSON.stringify([
            draftContext?.academic_cycle_id ?? null,
            draftContext?.application_window_id ?? null,
            policyIdentity,
            itemsIdentity,
            applicantType,
            declarations,
        ]),
    );
    $effect(() => {
        const nextContextIdentity = uploadContextIdentity;
        if (
            previousUploadContextIdentity &&
            previousUploadContextIdentity !== nextContextIdentity
        ) {
            notice =
                'Your application details or document policy changed. Choose the optional copy again for the current details.';
        }
        previousUploadContextIdentity = nextContextIdentity;
        ownedDraft = null;
        handles = {};
        retryUpload = {};
        selectedFiles = {};
        photoChoices = {};
    });

    $effect(() => {
        termsAccepted;
        policyReadable;
        uploadContextIdentity;
        selectedFiles;
        queuePendingUploads();
    });
    $effect(() => {
        if (!termsAccepted) {
            photoChoices = {};
            onPhotoSelection({ selection_receipt_id: null, selected: false });
        }
    });

    function updateSelectedFile(requirementId, file, status) {
        const current = selectedFiles[requirementId];
        if (!current || current.file !== file) return;
        selectedFiles = {
            ...selectedFiles,
            [requirementId]: { ...current, status },
        };
    }
    function setRetryOperation(requirementId, operation) {
        const next = { ...retryUpload };
        if (operation) {
            next[requirementId] = operation;
        } else {
            delete next[requirementId];
        }
        retryUpload = next;
    }

    function queuePendingUploads() {
        if (
            !termsAccepted ||
            !policyReadable ||
            submissionStarted ||
            stagingQueueRunning ||
            !items.length
        ) {
            return;
        }
        const contextIdentity = uploadContextIdentity;
        const pending = items
            .filter(
                (item) =>
                    item.can_upload &&
                    item.upload_url &&
                    selectedFiles[item.requirement_id]?.status === 'local' &&
                    selectedFiles[item.requirement_id]?.contextIdentity ===
                        contextIdentity,
            )
            .map((item) => ({
                item,
                file: selectedFiles[item.requirement_id].file,
            }));
        if (!pending.length) return;

        stagingQueueRunning = true;
        for (const { item, file } of pending) {
            updateSelectedFile(item.requirement_id, file, 'queued');
        }
        void (async () => {
            try {
                for (const { item, file } of pending) {
                    if (
                        contextIdentity !== uploadContextIdentity ||
                        !termsAccepted
                    ) {
                        updateSelectedFile(item.requirement_id, file, 'local');
                        continue;
                    }
                    await stage(item, file);
                }
            } finally {
                stagingQueueRunning = false;
                queuePendingUploads();
            }
        })();
    }

    function selectFile(item, file) {
        error = '';
        notice = '';
        selectedFiles = {
            ...selectedFiles,
            [item.requirement_id]: {
                file,
                contextIdentity: uploadContextIdentity,
                status: 'local',
            },
        };
        if (!termsAccepted) {
            notice = `${file.name} is selected on this device only and has not been uploaded. Agree to the Privacy Policy to stage it, or remove it.`;
        }
        queuePendingUploads();
    }

    function removeSelectedFile(item) {
        const next = { ...selectedFiles };
        const selected = next[item.requirement_id];
        delete next[item.requirement_id];
        selectedFiles = next;
        if (retryUpload[item.requirement_id]?.file === selected?.file) {
            setRetryOperation(item.requirement_id, null);
        }
        notice = 'The local file selection was removed.';
    }

    function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    }

    async function jsonPost(url, body) {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken(),
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(body),
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            const firstError =
                payload.errors && Object.values(payload.errors).flat()[0];
            throw new Error(
                firstError ||
                    payload.message ||
                    `Upload setup failed (${response.status}). Try again.`,
            );
        }
        return payload;
    }

    async function stage(item, file, retry = false) {
        error = '';
        notice = '';
        const selectedForContext = uploadContextIdentity;
        const previousSelectedStatus =
            selectedFiles[item.requirement_id]?.status ?? 'local';
        if (!termsAccepted) {
            if (!retry) {
                updateSelectedFile(item.requirement_id, file, 'local');
            }
            notice =
                'Agree to the Privacy Policy before staging this selected copy. It remains on this device only.';
            return;
        }
        if (
            !policyReadable ||
            !item.can_upload ||
            !item.upload_url ||
            selectedFiles[item.requirement_id]?.file !== file ||
            selectedFiles[item.requirement_id]?.contextIdentity !==
                selectedForContext
        ) {
            updateSelectedFile(item.requirement_id, file, 'local');
            return;
        }
        updateSelectedFile(item.requirement_id, file, 'uploading');
        active = {
            requirementId: item.requirement_id,
            fileName: file.name,
            progress: 0,
            phase: 'Preparing secure upload…',
        };
        let operation = null;
        try {
            const draft = ownedDraft?.draft_id
                ? ownedDraft
                : await jsonPost(createDraftUrl, {
                      public_policy_id: privacyPolicy.id,
                      public_policy_revision_id: privacyPolicy.revision_id,
                      public_policy_revision_digest: privacyPolicy.digest,
                      academic_cycle_id: draftContext?.academic_cycle_id ?? '',
                      application_window_id:
                          draftContext?.application_window_id ?? '',
                      terms_accepted: termsAccepted,
                  });
            if (!termsAccepted) {
                updateSelectedFile(
                    item.requirement_id,
                    file,
                    retry ? previousSelectedStatus : 'local',
                );
                notice =
                    'Agree to the Privacy Policy before staging this selected copy. It remains on this device only.';
                return;
            }
            if (selectedForContext !== uploadContextIdentity) {
                notice =
                    'Your application details or document policy changed. Choose the optional copy again for the current details.';
                return;
            }
            ownedDraft = draft;
            onDraft({
                document_draft_id: draft.draft_id,
                app_operation_id: draft.app_operation_id,
            });
            const contextIdentity = JSON.stringify([
                draft.draft_id,
                selectedForContext,
                item.requirement_id,
                item.expected_policy_revision ?? null,
                item.upload_url,
            ]);
            const previousOperation = retryUpload[item.requirement_id];
            operation =
                retry &&
                previousOperation?.file === file &&
                previousOperation?.contextIdentity === contextIdentity
                    ? previousOperation
                    : {
                          file,
                          contextIdentity,
                          requirementId: item.requirement_id,
                          operationId: newIdempotencyKey(),
                      };
            setRetryOperation(item.requirement_id, operation);
            const data = new FormData();
            data.append('document_draft_id', draft.draft_id);
            data.append('operation_id', operation.operationId);
            data.append('requirement_id', item.requirement_id);
            data.append(
                'expected_policy_revision',
                item.expected_policy_revision ?? '',
            );
            data.append('public_policy_id', String(privacyPolicy.id));
            data.append(
                'public_policy_revision_id',
                String(privacyPolicy.revision_id),
            );
            data.append('public_policy_revision_digest', privacyPolicy.digest);
            data.append('applicant_type', applicantType);
            for (const field of [
                'indigenous_peoples_status',
                'pwd_status',
                'solo_parent_status',
                'four_ps_status',
            ]) {
                data.append(field, declarations?.[field] ?? '');
            }
            data.append('file', file);
            active.phase = 'Uploading and checking the file…';
            const result = await new Promise((resolve, reject) => {
                const request = new XMLHttpRequest();
                request.open('POST', item.upload_url);
                request.withCredentials = true;
                request.setRequestHeader('Accept', 'application/json');
                request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                request.setRequestHeader('X-CSRF-TOKEN', csrfToken());
                request.upload.onprogress = (event) => {
                    if (event.lengthComputable && active)
                        active.progress = Math.round(
                            (event.loaded / event.total) * 100,
                        );
                };
                request.onerror = () =>
                    reject(
                        new Error(
                            'The upload was interrupted. Check your connection and retry this same file.',
                        ),
                    );
                request.onload = () => {
                    let payload = {};
                    try {
                        payload = JSON.parse(request.responseText || '{}');
                    } catch {}
                    if (request.status < 200 || request.status >= 300) {
                        const fieldError =
                            payload.errors &&
                            Object.values(payload.errors).flat()[0];
                        reject(
                            new Error(
                                fieldError ||
                                    payload.message ||
                                    `Upload failed (${request.status}). Retry this same file, or submit without it.`,
                            ),
                        );
                        return;
                    }
                    resolve(payload);
                };
                request.send(data);
            });
            if (!termsAccepted || submissionStarted || selectedForContext !== uploadContextIdentity) {
                setRetryOperation(item.requirement_id, null);
                notice =
                    'Your application details or document policy changed while the copy was uploading. Choose it again for the current details, or submit without it.';
                return;
            }
            if (
                result.status !== 'available' ||
                typeof result.handle !== 'string' ||
                result.handle.length === 0 ||
                Number(result.requirement_id) !== Number(item.requirement_id) ||
                Number(result.expected_policy_revision) !==
                    Number(item.expected_policy_revision)
            ) {
                const stillProcessing =
                    result.status === 'processing' ||
                    result.status === 'pending';
                if (!stillProcessing) {
                    setRetryOperation(item.requirement_id, null);
                }
                updateSelectedFile(
                    item.requirement_id,
                    file,
                    stillProcessing ? 'processing' : 'failed',
                );
                const storageUnavailable =
                    result.reason === 'storage_unavailable';
                if (stillProcessing) {
                    notice = `${file.name} is still being checked and is not selected. Retry this same upload later, or submit without it.`;
                } else if (storageUnavailable) {
                    notice = `${file.name} could not be attached because secure upload storage is currently unavailable. Your application can still be submitted without this optional copy.`;
                } else {
                    notice = `${file.name} was not ready to attach. Your application can still be submitted without this optional copy.`;
                }
                return;
            }
            const accepted = onHandle({
                document_draft_id: draft.draft_id,
                app_operation_id: draft.app_operation_id,
                requirement_id: result.requirement_id,
                handle: result.handle,
                expected_policy_revision: result.expected_policy_revision,
                status: result.status,
            });
            if (accepted === false) {
                setRetryOperation(item.requirement_id, null);
                notice =
                    'Application submission has already started. This copy was not included; you can upload it later in My Application.';
                updateSelectedFile(item.requirement_id, file, 'failed');
                return;
            }
            setRetryOperation(item.requirement_id, null);
            handles = {
                ...handles,
                [item.requirement_id]: { ...result, file_name: file.name },
            };
            updateSelectedFile(item.requirement_id, file, 'staged');
            notice = `${file.name} is ready to attach when you submit. Physical verification remains separate.`;
        } catch (cause) {
            updateSelectedFile(item.requirement_id, file, 'failed');
            if (operation !== null) {
                setRetryOperation(item.requirement_id, operation);
            }
            error =
                cause instanceof Error
                    ? cause.message
                    : 'The upload could not be completed. Retry this same file or submit without it.';
        } finally {
            active = null;
        }
    }

    function photoActionIdentity(item) {
        return JSON.stringify([
            uploadContextIdentity,
            ownedDraft?.draft_id ?? null,
            item.requirement_id,
            item.expected_policy_revision ?? null,
            handles[item.requirement_id]?.handle ?? null,
            item.photo_purpose?.purpose_version ?? null,
            item.photo_purpose?.public_policy_id ?? null,
            item.photo_purpose?.public_policy_revision_id ?? null,
            item.photo_purpose?.public_policy_digest ?? null,
        ]);
    }

    function canPostPhotoChoice(item) {
        return Boolean(
            !submissionStarted
                && termsAccepted
                && policyReadable
                && item?.requirement_code === 'passport_photos'
                && item.include_photo_on_official_form
                && item.photo_purpose?.notice
                && item.photo_purpose_acceptance_url
                && item.photo_preview_url
                && item.photo_selection_url
                && ownedDraft?.draft_id
                && typeof handles[item.requirement_id]?.handle === 'string',
        );
    }

    function photoChoiceState(item) {
        const choice = photoChoices[item.requirement_id];
        return choice?.contextIdentity === photoActionIdentity(item) ? choice : null;
    }

    async function acceptPhotoPurpose(item) {
        if (!canPostPhotoChoice(item) || photoChoiceState(item)?.busy) return;
        const contextIdentity = photoActionIdentity(item);
        const draftId = ownedDraft.draft_id;
        const purpose = item.photo_purpose;
        photoChoices = {
            ...photoChoices,
            [item.requirement_id]: { contextIdentity, busy: true },
        };
        error = '';
        try {
            await jsonPost(item.photo_purpose_acceptance_url, {
                document_draft_id: draftId,
                operation_id: newIdempotencyKey(),
                accepted: true,
                public_policy_id: purpose.public_policy_id,
                public_policy_revision_id: purpose.public_policy_revision_id,
                public_policy_revision: purpose.public_policy_revision,
                public_policy_digest: purpose.public_policy_digest,
                photo_purpose_version: purpose.purpose_version,
            });
            if (submissionStarted || !termsAccepted || contextIdentity !== photoActionIdentity(item)) return;
            photoChoices = {
                ...photoChoices,
                [item.requirement_id]: { contextIdentity, accepted: true, busy: false, selected: false },
            };
            notice = 'Photo-use purpose accepted for this application. Preview the exact staged photo before choosing it.';
        } catch (cause) {
            if (!submissionStarted && termsAccepted && contextIdentity === photoActionIdentity(item)) {
                error = cause instanceof Error ? cause.message : 'The current photo-use notice could not be accepted.';
                photoChoices = {
                    ...photoChoices,
                    [item.requirement_id]: { contextIdentity, accepted: false, busy: false },
                };
            }
        }
    }

    async function previewApplyPhoto(item) {
        const choice = photoChoiceState(item);
        const handle = handles[item.requirement_id];
        if (!canPostPhotoChoice(item) || !choice?.accepted || !handle?.handle || choice.busy) return;
        const contextIdentity = photoActionIdentity(item);
        photoChoices = { ...photoChoices, [item.requirement_id]: { ...choice, busy: true } };
        error = '';
        try {
            const preview = await jsonPost(item.photo_preview_url, {
                document_draft_id: ownedDraft.draft_id,
                handle: handle.handle,
                expected_policy_revision: item.expected_policy_revision,
            });
            if (submissionStarted || !termsAccepted || contextIdentity !== photoActionIdentity(item)) return;
            photoChoices = {
                ...photoChoices,
                [item.requirement_id]: { ...choice, contextIdentity, preview, busy: false },
            };
        } catch (cause) {
            if (!submissionStarted && termsAccepted && contextIdentity === photoActionIdentity(item)) {
                error = cause instanceof Error ? cause.message : 'The current photo could not be previewed safely.';
                photoChoices = { ...photoChoices, [item.requirement_id]: { ...choice, contextIdentity, busy: false } };
            }
        }
    }

    async function chooseApplyPhoto(item, selected) {
        const choice = photoChoiceState(item);
        if (!canPostPhotoChoice(item) || choice?.busy || (selected && (!choice?.accepted || !choice.preview?.preview_receipt_id))) return;
        const contextIdentity = photoActionIdentity(item);
        photoChoices = { ...photoChoices, [item.requirement_id]: { ...choice, contextIdentity, busy: true } };
        error = '';
        try {
            const receipt = await jsonPost(item.photo_selection_url, {
                document_draft_id: ownedDraft.draft_id,
                preview_receipt_id: selected ? choice.preview.preview_receipt_id : null,
                operation_id: newIdempotencyKey(),
                selected,
            });
            if (submissionStarted || !termsAccepted || contextIdentity !== photoActionIdentity(item)) return;
            photoChoices = {
                ...photoChoices,
                [item.requirement_id]: { ...choice, contextIdentity, busy: false, selected: Boolean(receipt.selected) },
            };
            onPhotoSelection({
                selection_receipt_id: receipt.selection_receipt_id,
                selected: Boolean(receipt.selected),
            });
            notice = receipt.selected
                ? 'This previewed photo is selected for the existing Form 1a/1b frames. Two physical photos with nametags remain required.'
                : 'Both official photo frames will remain blank; physical photo requirements are unchanged.';
        } catch (cause) {
            if (!submissionStarted && termsAccepted && contextIdentity === photoActionIdentity(item)) {
                error = cause instanceof Error ? cause.message : 'The photo choice could not be saved. Preview it again or continue with blank frames.';
                photoChoices = { ...photoChoices, [item.requirement_id]: { ...choice, contextIdentity, busy: false } };
            }
        }
    }
</script>

{#if items.length}
    <section class="space-y-4" aria-labelledby="document-uploads-heading">
        <div>
            <h2
                id="document-uploads-heading"
                class="text-foreground text-lg font-semibold"
            >
                Documents &amp; Attachments
            </h2>
            <p class="text-muted-foreground mt-1 text-sm">
                Online copies are optional. You can submit your application
                without uploading files.
            </p>
        </div>

        {#each items as item (item.requirement_id)}
            <article
                class="border-border/80 bg-card relative min-w-0 overflow-hidden rounded-xl border shadow-[0_2px_8px_-2px_rgba(0,0,0,0.06)]"
            >
                <div
                    class="border-border/70 bg-muted/60 absolute top-0 right-0 size-5 rounded-bl-lg border-b border-l"
                    aria-hidden="true"
                ></div>
                <div class="space-y-3 p-4">
                    <div class="flex min-w-0 items-start gap-3">
                        <FileText
                            class="text-muted-foreground mt-0.5 size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <div class="min-w-0">
                            <h3
                                class="text-foreground font-semibold break-words"
                            >
                                {item.label}
                            </h3>
                            {#if item.details_plain_text}<p
                                    class="text-muted-foreground mt-1 text-sm break-words whitespace-pre-wrap"
                                >
                                    {item.details_plain_text}
                                </p>{/if}
                        </div>
                    </div>
                    {#if item.requirement_code === 'passport_photos'}
                        <p class="border-border/60 bg-muted/30 text-muted-foreground rounded-md border px-3 py-2 text-sm">
                            Online photo upload is optional. Two physical photos with nametags remain required; a digital image does not satisfy physical submission.
                        </p>
                    {/if}
                    {#if item.sample}
                        <a
                            class="text-primary focus-visible:outline-ring inline-flex min-h-11 items-center gap-2 rounded-md text-sm font-medium underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2"
                            href={item.sample.view_url}
                            >{item.sample.caption || 'View document sample'}</a
                        >
                    {/if}
                    {#if selectedFiles[item.requirement_id] && selectedFiles[item.requirement_id].status !== 'staged'}
                        <div class="bg-muted/40 text-foreground flex flex-wrap items-center justify-between gap-2 rounded-md p-3 text-sm">
                            <p>
                                Selected locally: {selectedFiles[item.requirement_id].file.name}
                                · {selectedFiles[item.requirement_id].status === 'local'
                                    ? 'not uploaded'
                                    : selectedFiles[item.requirement_id].status === 'queued'
                                      ? 'waiting to stage'
                                      : selectedFiles[item.requirement_id].status === 'uploading'
                                        ? 'uploading'
                                        : selectedFiles[item.requirement_id].status === 'processing'
                                          ? 'still being checked'
                                          : 'not attached'}
                            </p>
                            <button
                                type="button"
                                class="text-primary focus-visible:outline-ring inline-flex min-h-11 items-center rounded-md px-2 text-sm font-medium underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2"
                                disabled={selectedFiles[item.requirement_id].status === 'uploading' ||
                                    selectedFiles[item.requirement_id].status === 'queued'}
                                onclick={() => removeSelectedFile(item)}
                            >
                                Remove selected file
                            </button>
                        </div>
                    {/if}
                    {#if handles[item.requirement_id]}
                        <p
                            class="bg-muted/50 text-foreground rounded-md p-3 text-sm"
                        >
                            Selected: {handles[item.requirement_id].file_name ??
                                'Document copy'} · {handles[item.requirement_id]
                                .status}
                        </p>
                    {/if}
                    {#if item.requirement_code === 'passport_photos' && item.include_photo_on_official_form && item.photo_purpose}
                        <section class="border-border bg-muted/20 space-y-3 rounded-lg border p-3" aria-label="Optional ICAT photo use">
                            <p class="text-foreground text-sm">{item.photo_purpose.notice}</p>
                            <p class="text-muted-foreground text-xs">
                                The complete image, including any name tag, is centered without cropping in each existing frame. The screen preview is not print-scale; print at 100% / Actual size. The image is not a true 2×2-inch print and physical photos/signatures remain required.
                            </p>
                            {#if handles[item.requirement_id]?.status === 'available'}
                                {#if !photoChoiceState(item)?.accepted}
                                    <button
                                        type="button"
                                        class="border-border bg-background text-foreground inline-flex min-h-11 items-center rounded-md border px-3 text-sm font-medium"
                                        disabled={!termsAccepted || submissionStarted || photoChoiceState(item)?.busy}
                                        onclick={() => acceptPhotoPurpose(item)}
                                    >{photoChoiceState(item)?.busy ? 'Saving acceptance…' : 'Accept photo-use purpose and continue'}</button>
                                {:else}
                                    <button
                                        type="button"
                                        class="border-border bg-background text-foreground inline-flex min-h-11 items-center rounded-md border px-3 text-sm font-medium"
                                        disabled={!termsAccepted || submissionStarted || photoChoiceState(item)?.busy}
                                        onclick={() => previewApplyPhoto(item)}
                                    >{photoChoiceState(item)?.busy ? 'Preparing safe preview…' : 'Preview this photo in both frames'}</button>
                                {/if}
                                {#if photoChoiceState(item)?.preview?.preview_data_url}
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <figure class="space-y-2">
                                            <div class="border-border bg-background flex w-full items-center justify-center overflow-hidden rounded-md border p-1" style="aspect-ratio: 83.28 / 76.82">
                                                <img
                                                    src={photoChoiceState(item).preview.preview_data_url}
                                                    alt="Complete sanitized portrait fitted inside the existing Form 1a frame"
                                                    class="h-full w-full object-contain"
                                                />
                                            </div>
                                            <figcaption class="text-muted-foreground text-xs">
                                                Form 1a · 83.28 × 76.82 pt (1.157 × 1.067 in)
                                            </figcaption>
                                        </figure>
                                        <figure class="space-y-2">
                                            <div class="border-border bg-background flex w-full items-center justify-center overflow-hidden rounded-md border p-1" style="aspect-ratio: 83.28 / 74.55">
                                                <img
                                                    src={photoChoiceState(item).preview.preview_data_url}
                                                    alt="Complete sanitized portrait fitted inside the existing Form 1b frame"
                                                    class="h-full w-full object-contain"
                                                />
                                            </div>
                                            <figcaption class="text-muted-foreground text-xs">
                                                Form 1b · 83.28 × 74.55 pt (1.157 × 1.035 in)
                                            </figcaption>
                                        </figure>
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <button
                                            type="button"
                                            aria-pressed={photoChoiceState(item).selected === true}
                                            class="bg-primary text-primary-foreground inline-flex min-h-11 items-center rounded-md px-3 text-sm font-semibold"
                                            disabled={!termsAccepted || submissionStarted || photoChoiceState(item)?.busy}
                                            onclick={() => chooseApplyPhoto(item, true)}
                                        >Use this photo on Form 1a/1b</button>
                                        <button
                                            type="button"
                                            aria-pressed={photoChoiceState(item).selected === false}
                                            class="border-border bg-background text-foreground inline-flex min-h-11 items-center rounded-md border px-3 text-sm font-medium"
                                            disabled={!termsAccepted || submissionStarted || photoChoiceState(item)?.busy}
                                            onclick={() => chooseApplyPhoto(item, false)}
                                        >Keep both frames blank</button>
                                    </div>
                                {/if}
                            {/if}
                        </section>
                    {:else if item.requirement_code === 'passport_photos'}
                        <p class="text-muted-foreground rounded-md border px-3 py-2 text-sm">
                            Current policy leaves both official ICAT frames blank. Two physical photos with nametags remain required.
                        </p>
                    {/if}
                    {#if retryUpload[item.requirement_id]?.file && !active && termsAccepted}
                        <button
                            type="button"
                            class="text-primary focus-visible:outline-ring inline-flex min-h-11 items-center gap-2 rounded-md text-sm font-medium underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2"
                            onclick={() =>
                                stage(
                                    item,
                                    retryUpload[item.requirement_id].file,
                                    true,
                                )}
                        >
                            Retry upload of {retryUpload[item.requirement_id].file.name}
                        </button>
                    {/if}
                    {#if item.can_upload && item.upload_url}
                        <label
                            class="border-border bg-background text-foreground hover:bg-muted/60 focus-visible:outline-ring inline-flex min-h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-lg border px-4 py-2 text-sm font-semibold focus-within:outline-2 focus-visible:outline-offset-2 sm:w-auto"
                        >
                            <Upload class="size-4" aria-hidden="true" />
                            {handles[item.requirement_id] ||
                            selectedFiles[item.requirement_id]
                                ? 'Choose a replacement copy'
                                : 'Choose a document'}
                            <input
                                class="sr-only"
                                type="file"
                                accept={item.requirement_code === 'passport_photos' ? 'image/jpeg,image/png' : 'application/pdf,image/jpeg,image/png'}
                                aria-label={`Choose optional file for ${item.label}`}
                                disabled={!policyReadable || Boolean(active) || submissionStarted}
                                onchange={(event) => {
                                    const file = event.currentTarget.files?.[0];
                                    event.currentTarget.value = '';
                                    if (file) selectFile(item, file);
                                }}
                            />
                        </label>
                    {:else}
                        <p class="text-muted-foreground text-sm">
                            Online upload is not available for this requirement.
                        </p>
                    {/if}
                    {#if active?.requirementId === item.requirement_id}
                        <div
                            role="status"
                            aria-live="polite"
                            class="bg-muted/50 space-y-2 rounded-md p-3 text-sm"
                        >
                            <div class="flex items-center gap-2">
                                <LoaderCircle
                                    class="size-4 animate-spin"
                                    aria-hidden="true"
                                />{active.phase}
                                {active.progress}%
                            </div>
                            <progress
                                class="accent-primary h-2 w-full"
                                max="100"
                                value={active.progress}
                                aria-label="Upload progress"
                            ></progress>
                        </div>
                    {/if}
                </div>
            </article>
        {/each}
        {#if error}<p
                role="alert"
                class="border-destructive/40 bg-destructive/10 text-destructive rounded-lg border p-3 text-sm"
            >
                {error}
            </p>{/if}
        {#if notice}<p
                role="status"
                class="border-border bg-muted/40 text-foreground flex items-start gap-2 rounded-lg border p-3 text-sm"
            >
                <ShieldCheck
                    class="mt-0.5 size-4 shrink-0"
                    aria-hidden="true"
                />{notice}
            </p>{/if}
    </section>
{/if}
