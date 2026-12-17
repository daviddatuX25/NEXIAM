<script>
    import { Eye, LoaderCircle, Upload } from 'lucide-svelte';
    import { newIdempotencyKey } from '@/lib/utils';

    let {
        requirement,
        sample = null,
        expectedVersion,
        expectedPolicyRevision,
        attachUrl = null,
        withdrawUrl = null,
        disabled = false,
        allowSynthetic = false,
        onChanged = () => {},
    } = $props();
    let caption = $state(sample?.caption ?? '');
    let attestation = $state('');
    let busy = $state(false);
    let error = $state('');
    let message = $state('');
    let retryFile = $state(null);
    let retryUrl = $state(null);
    let operationKey = $state('');
    let operationFingerprint = $state('');

    function token() {
        return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    }
    async function mutate(url, file = null) {
        error = '';
        message = '';
        if (disabled || busy) return;
        if (!url) {
            error = 'This sample action is not currently available.';
            return;
        }
        const allowedAttestations = allowSynthetic
            ? ['blank', 'approved_redacted', 'synthetic']
            : ['blank', 'approved_redacted'];
        if (file && !allowedAttestations.includes(attestation)) {
            error = allowSynthetic
                ? 'Declare that this is a blank, synthetic, or approved-redacted example before attaching it.'
                : 'Declare that this is a blank template or approved-redacted example before attaching it.';
            return;
        }
        busy = true;
        const fingerprint = JSON.stringify([
            url,
            caption,
            attestation,
            expectedVersion,
            expectedPolicyRevision,
            sample?.id,
        ]);
        if (
            !operationKey ||
            fingerprint !== operationFingerprint ||
            file !== retryFile
        ) {
            operationKey = newIdempotencyKey();
            operationFingerprint = fingerprint;
        }
        retryFile = file;
        retryUrl = url;
        const data = new FormData();
        data.append('caption', caption);
        data.append(
            'expected_version',
            String(expectedVersion ?? requirement?.version ?? ''),
        );
        data.append(
            'expected_policy_revision',
            String(expectedPolicyRevision ?? ''),
        );
        data.append('predecessor_sample_revision_id', String(sample?.id ?? ''));
        data.append('idempotency_key', operationKey);
        if (file) {
            data.append('content_attestation', attestation);
            data.append('file', file);
        }
        try {
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token(),
                },
                body: data,
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                const fields =
                    payload.errors &&
                    Object.values(payload.errors).flat().join(' ');
                throw new Error(
                    fields ||
                        payload.message ||
                        (response.status === 409
                            ? 'The requirement or sample changed. Reload to review the current revision.'
                            : `Sample action failed (${response.status}).`),
                );
            }
            message = file
                ? 'The sample was submitted for safe processing.'
                : 'The sample was withdrawn from current publication. Its history remains preserved.';
            retryFile = null;
            retryUrl = null;
            operationKey = '';
            onChanged(payload);
        } catch (cause) {
            error =
                cause instanceof Error
                    ? cause.message
                    : 'The sample action could not be completed.';
        } finally {
            busy = false;
        }
    }
</script>

<section
    class="border-border/80 bg-card space-y-3 rounded-xl border p-4"
    aria-labelledby="reference-sample-heading"
>
    <div>
        <h3 id="reference-sample-heading" class="text-foreground font-semibold">
            Reference sample
        </h3>
        <p class="text-muted-foreground mt-1 text-sm">
            {allowSynthetic
                ? 'Use a blank, synthetic, or properly redacted example only.'
                : 'Use a blank template or approved-redacted example only.'} Never
            attach applicant evidence.
        </p>
    </div>
    {#if disabled}<p class="text-muted-foreground text-sm">
            Save requirement changes before changing its sample.
        </p>{/if}
    {#if sample?.preview_url}
        <a
            href={sample.view_url}
            class="group focus-visible:outline-ring block w-fit rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2"
            aria-label={`View current sample: ${sample.caption || requirement.label}`}
        >
            <img
                src={sample.preview_url}
                alt="Safe preview of the current reference sample"
                class="border-border max-h-48 max-w-full rounded-lg border object-contain"
            />
            <span
                class="text-primary mt-2 inline-flex min-h-11 items-center gap-2 text-sm font-medium underline underline-offset-4"
                ><Eye class="size-4" aria-hidden="true" />View sample</span
            >
        </a>
    {/if}
    <div class="grid min-w-0 gap-3 sm:grid-cols-2">
        <label class="text-foreground space-y-1 text-sm font-medium"
            >Sample caption
            <input
                bind:value={caption}
                maxlength="160"
                disabled={busy || disabled}
                class="border-input bg-background text-foreground focus-visible:outline-ring min-h-11 w-full rounded-md border px-3 py-2 text-sm focus-visible:outline-2 focus-visible:outline-offset-2"
            />
        </label>
        <label class="text-foreground space-y-1 text-sm font-medium"
            >Content declaration
            <select
                bind:value={attestation}
                disabled={busy || disabled}
                class="border-input bg-background text-foreground focus-visible:outline-ring min-h-11 w-full rounded-md border px-3 py-2 text-sm focus-visible:outline-2 focus-visible:outline-offset-2"
            >
                <option value="">Choose one</option><option value="blank"
                    >Blank template</option
                >{#if allowSynthetic}<option value="synthetic"
                        >Synthetic and fictional</option
                    >{/if}<option value="approved_redacted"
                    >Approved-redacted specimen</option
                >
            </select>
        </label>
    </div>
    <label
        class="border-border bg-background text-foreground hover:bg-muted/60 focus-within:outline-ring inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-lg border px-4 py-2 text-sm font-semibold focus-within:outline-2 focus-within:outline-offset-2"
    >
        <Upload class="size-4" aria-hidden="true" />{sample
            ? 'Attach replacement sample'
            : 'Attach sample'}
        <input
            class="sr-only"
            type="file"
            accept="application/pdf,image/jpeg,image/png"
            aria-label={allowSynthetic
                ? 'Choose blank, synthetic, or redacted sample'
                : 'Choose blank or redacted sample'}
            disabled={busy || disabled}
            onchange={(event) => {
                const file = event.currentTarget.files?.[0];
                event.currentTarget.value = '';
                if (file)
                    mutate(attachUrl ?? requirement?.sample_attach_url, file);
            }}
        />
    </label>
    {#if sample}<button
            type="button"
            class="text-destructive focus-visible:outline-ring min-h-11 rounded-md px-3 text-sm font-medium underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2"
            disabled={busy || disabled}
            onclick={() =>
                mutate(withdrawUrl ?? requirement?.sample_withdraw_url)}
            >Withdraw current sample</button
        >{/if}
    {#if busy}<p
            role="status"
            aria-live="polite"
            class="text-muted-foreground flex items-center gap-2 text-sm"
        >
            <LoaderCircle
                class="size-4 animate-spin"
                aria-hidden="true"
            />Processing sample…
        </p>{/if}
    {#if error}<p
            role="alert"
            class="border-destructive/40 bg-destructive/10 text-destructive rounded-md border p-3 text-sm"
        >
            {error}
        </p>{/if}
    {#if error && retryUrl}<button
            type="button"
            disabled={busy || disabled}
            class="border-border min-h-11 rounded-md border px-3 text-sm font-medium"
            onclick={() => mutate(retryUrl, retryFile)}
            >Retry sample action</button
        >{/if}
    {#if message}<p role="status" class="text-foreground text-sm">
            {message}
        </p>{/if}
</section>
