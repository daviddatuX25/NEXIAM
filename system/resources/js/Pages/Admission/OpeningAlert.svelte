<script>
    import HomeLayout from '@/Layouts/HomeLayout.svelte';
    import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
    import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
    import { resolvePageGuide } from '@/lib/walkthrough/page-guides';
    import { Link, router } from '@inertiajs/svelte';
    import { ArrowRight, MailCheck, ShieldCheck } from 'lucide-svelte';
    import {
        canConfirmOpeningAlertToken,
        postOpeningAlertTokenAction,
    } from '@/lib/opening-alert-token';

    let {
        institution = null,
        state: pageState = 'invalid',
        token = '',
        purpose = '',
        message = '',
    } = $props();

    let submitting = $state(false);
    let tourOpen = $state(false);

    const canConfirm = $derived(
        canConfirmOpeningAlertToken(pageState, purpose, token),
    );
    const guideDefinition = $derived.by(() => {
        const resolved = resolvePageGuide('Admission/OpeningAlert', '/apply/opening-alerts', {
            state: pageState,
            purpose,
        });
        if (resolved) return resolved;
        const text = pageState === 'verify'
            ? 'Review the heading on this page and select Confirm email only if you want one notification when applications next open. Confirming does not submit an application or reserve a place.'
            : pageState === 'unsubscribe'
                ? 'Select Unsubscribe only if you want to stop future application-opening emails. This does not affect any submitted application.'
                : pageState === 'confirmed'
                    ? 'Your email is confirmed for one application-opening alert. No further action is needed on this page.'
                    : pageState === 'unsubscribed'
                        ? 'Your unsubscribe request is recorded. No further application-opening alerts will be sent for this signup.'
                        : pageState === 'open'
                            ? 'Applications are currently open. Use Continue to the application when you are ready to apply.'
                            : 'This link may have expired or already been used. Return to the admissions page to check current options.';
        return {
            id: 'page:Admission/OpeningAlert',
            revision: 1,
            title: 'Opening Alerts Guide',
            domain: 'applicant',
            persona: 'applicant-mentor',
            start: 'overview',
            steps: [
                {
                    id: 'overview',
                    phase: 'overview',
                    title: 'About this opening alert page',
                    text,
                    emotion: 'hi',
                    speechMode: 'typewriter',
                    target: { dataTour: 'opening-alert-heading' },
                    advance: { kind: 'next', destination: { kind: 'complete' } },
                },
            ],
        };
    });
    const heading = $derived.by(() => {
        if (pageState === 'verify') return 'Confirm your email';
        if (pageState === 'unsubscribe') return 'Unsubscribe from opening alerts';
        if (pageState === 'confirmed') return 'Email confirmed';
        if (pageState === 'unsubscribed') return 'You are unsubscribed';
        if (pageState === 'open') return 'Applications are open';
        return 'This link is no longer available';
    });
    const defaultMessage = $derived.by(() => {
        if (pageState === 'verify') return 'Confirm that you want one email when applications next open.';
        if (pageState === 'unsubscribe') return 'Confirm that you want to stop application-opening emails.';
        if (pageState === 'confirmed') return 'Your email is confirmed for one application-opening alert.';
        if (pageState === 'unsubscribed') return 'No further application-opening alerts will be sent for this signup.';
        if (pageState === 'open') return 'Applications are currently open. Continue to the application when you are ready.';
        return 'The link may have expired or already been used. Return to the admissions page to check current options.';
    });

    function confirmAction() {
        if (!canConfirm || submitting) return;
        submitting = true;
        postOpeningAlertTokenAction(
            router,
            pageState,
            purpose,
            token,
            () => (submitting = false),
        );
    }
</script>

<svelte:head>
    <title>{heading} · Admissions</title>
</svelte:head>

<HomeLayout {institution}>
    <main class="mx-auto w-full max-w-2xl px-4 py-10 sm:px-6 sm:py-14" data-xiam-surface="page:Admission/OpeningAlert">
        <section class="border-border/70 bg-card space-y-5 rounded-xl border p-5 sm:p-7" aria-labelledby="opening-alert-title">
            <div class="flex items-start gap-3">
                {#if pageState === 'verify'}
                    <MailCheck class="text-primary mt-1 size-5 shrink-0" aria-hidden="true" />
                {:else}
                    <ShieldCheck class="text-primary mt-1 size-5 shrink-0" aria-hidden="true" />
                {/if}
                <div class="min-w-0 flex-1 space-y-2">
                    <div class="flex items-center gap-2">
                        <h1 id="opening-alert-title" class="text-foreground text-2xl font-semibold tracking-tight" data-tour="opening-alert-heading" data-tour-spotlight>{heading}</h1>
                        <TourTriggerGlyph
                            tourKey="page:Admission/OpeningAlert"
                            pageKey="page:Admission/OpeningAlert"
                            revision={guideDefinition.revision}
                            label="Opening alerts guide"
                            location="beside the page heading"
                            onclick={() => (tourOpen = true)}
                        />
                    </div>
                    <p data-tour="opening-alert-status" data-tour-spotlight class="text-muted-foreground text-sm leading-6">{message || defaultMessage}</p>
                </div>
            </div>

            <div data-tour="opening-alert-action" data-tour-spotlight>
            {#if canConfirm}
                <button
                    type="button"
                    disabled={submitting}
                    onclick={confirmAction}
                    class="bg-primary text-primary-foreground hover:bg-primary/90 focus-visible:ring-ring inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-md px-4 py-2 text-sm font-semibold transition disabled:cursor-wait disabled:opacity-60 focus-visible:ring-2 focus-visible:outline-none sm:w-auto"
                >
                    {submitting ? 'Please wait…' : pageState === 'verify' ? 'Confirm email' : 'Unsubscribe'}
                    <ArrowRight class="size-4" />
                </button>
            {:else if pageState === 'open'}
                <Link href="/apply" class="bg-primary text-primary-foreground hover:bg-primary/90 focus-visible:ring-ring inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-md px-4 py-2 text-sm font-semibold focus-visible:ring-2 focus-visible:outline-none sm:w-auto">
                    Continue to the application <ArrowRight class="size-4" />
                </Link>
            {/if}
            </div>

            <p data-tour="opening-alert-note" data-tour-spotlight class="text-muted-foreground border-border/60 border-t pt-4 text-xs leading-5">
                Opening alerts are separate from applications. Confirming or unsubscribing does not submit an application or reserve a place.
            </p>
        </section>
    </main>
    <XiamNpcDialog
        tourKey="page:Admission/OpeningAlert"
        pageKey="page:Admission/OpeningAlert"
        definition={guideDefinition}
        canAskAi={false}
        bind:open={tourOpen}
    />
</HomeLayout>
