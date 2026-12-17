<script>
    /**
     * Policy & FAQ Draft Authoring — Setup Hub (GF-22, AD-25).
     * Creates an unapproved draft version and initiates cryptographic extraction.
     */
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import CommunicationsGuideTrigger from '@/Components/kit/Walkthrough/CommunicationsGuideTrigger.svelte';
    import { Button } from '@/Components/ui/button';
    import { Input } from '@/Components/ui/input';
    import { Label } from '@/Components/ui/label';
    import { Textarea } from '@/Components/ui/textarea';
    import { Link, useForm, usePage } from '@inertiajs/svelte';
    import {
        AlertCircle,
        ArrowLeft,
        BookOpen,
        Bot,
        Clock,
        Eye,
        Globe,
        Lock,
        Shield,
        Sparkles,
    } from 'lucide-svelte';

    let {
        page_state = 'ready',
        audiences = [],
        current_office = null,
        message = null,
        is_edit = false,
        source = null,
        version = null,
        workspace = 'faqs',
        routes = {},
    } = $props();

    const sourceClass = workspace === 'faqs' ? 'public_faq' : 'institution_policy';
    const form = useForm({
        source_class: sourceClass,
        audience: is_edit || workspace === 'faqs'
            ? 'staff_and_applicant_inquiry'
            : 'staff_only',
        title: source?.title ?? '',
        question: version?.question ?? '',
        answer: version?.answer ?? '',
        category: 'campus',
        body_text: '',
        version_id: version?.id ?? '',
    });

    const page = usePage();
    const flashStatus = $derived(page.props.flash?.status ?? null);
    const flashError = $derived(page.props.flash?.error ?? null);

    const isFaq = $derived(workspace === 'faqs');
    const isAdminOffice = $derived(current_office === 'admin');
    const owningOffice = $derived(officeLabel(current_office));
    const canSubmit = $derived(
        Boolean(current_office) &&
            (is_edit
                ? form.question.trim() !== '' && form.answer.trim() !== ''
                : form.title.trim() !== ''),
    );

    function officeLabel(office) {
        if (!office) return 'No owning office assigned';
        if (office === 'admin') return 'Central Admin';
        if (office === 'registrar') return 'Registrar';
        if (office === 'guidance') return 'Guidance';
        return String(office);
    }

    function sourceUrl(template, id) {
        return template?.replace('__SOURCE__', encodeURIComponent(String(id))) ?? '#';
    }

    function submit(event) {
        event.preventDefault();
        if (!canSubmit) return;
        if (is_edit) {
            form.transform((data) => ({
                version_id: data.version_id,
                question: data.question,
                answer: data.answer,
            }));
            form.put(sourceUrl(routes.update, source.id));
            return;
        }
        form.transform((data) => {
            const shared = {
                source_class: sourceClass,
                audience: data.audience,
                title: data.title,
            };

            return isFaq
                ? {
                      ...shared,
                      question: data.question,
                      answer: data.answer,
                      category: data.category,
                  }
                : { ...shared, body_text: data.body_text };
        });
        form.post(routes.store);
    }

    const workspaceTitle = $derived(isFaq ? 'FAQs' : 'Internal procedures');
    const breadcrumbs = $derived([
        { label: 'Communications & Support' },
        { label: workspaceTitle, href: routes.index },
        { label: is_edit ? 'Edit FAQ' : isFaq ? 'New FAQ' : 'New Procedure' },
    ]);
</script>

<svelte:head>
    <title>{is_edit ? 'Edit FAQ' : isFaq ? 'New FAQ' : 'New Procedure'} · NEXIAM</title>
</svelte:head>

<StaffLayout {breadcrumbs}>
    <div class="min-w-0 space-y-4" data-xiam-surface={isFaq ? 'page:Knowledge/Create' : 'page:Knowledge/Internal/Create'}>
        <!-- Header with Back Button -->
        <div class="border-border/70 flex flex-wrap items-center gap-3 border-b pb-4">
            <Link href={routes.index}>
                <Button variant="outline" size="sm" class="min-h-11 gap-2 text-sm font-medium">
                    <ArrowLeft class="size-4" />
                    {workspaceTitle}
                </Button>
            </Link>
            <div class="bg-border/80 h-4 w-px"></div>
            <span class="text-muted-foreground text-sm">Draft authoring</span>
        </div>

        <PageHeaderBar
            title={is_edit
                ? 'Edit FAQ'
                : isFaq
                  ? 'Author Official FAQ'
                  : 'Author Internal Procedure'}
            description={is_edit
                ? 'Your changes create a new draft version for extraction and review. Existing versions and governance metadata remain unchanged.'
                : isFaq
                  ? 'Draft an explanatory question and verified answer for review. Intended audience does not enable applicant AI retrieval.'
                  : 'Draft a genuine internal staff procedure. Publish canonical public policies through Communications → Public policies.'}
        >
            {#snippet actions()}
                <CommunicationsGuideTrigger />
            {/snippet}
        </PageHeaderBar>

        {#if flashStatus}
            <p
                role="status"
                class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300"
            >
                {flashStatus}
            </p>
        {/if}
        {#if flashError}
            <p
                role="alert"
                class="border-destructive/40 bg-destructive/10 text-destructive rounded-xl border px-4 py-3 text-sm"
            >
                {flashError}
            </p>
        {/if}
        {#if page_state === 'denied'}
            <div
                role="alert"
                class="border-destructive/30 bg-destructive/5 space-y-3 rounded-xl border p-8 text-center"
            >
                <Lock class="text-destructive/80 mx-auto size-9" />
                <h3 class="text-foreground text-base font-semibold">
                    Creation Denied
                </h3>
                <p class="text-muted-foreground mx-auto max-w-md text-sm">
                    You do not have permission to author knowledge sources.
                    Contact your office administrator for access.
                </p>
            </div>
        {:else if ['failed', 'error', 'conflict'].includes(page_state)}
            <div
                role="alert"
                class="border-destructive/40 bg-destructive/5 text-destructive rounded-xl border px-4 py-3 text-sm"
            >
                {message ?? 'The draft authoring workspace is unavailable.'}
            </div>
        {:else}
            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
                <!-- Main Authoring Form (7 cols) -->
                <form
                    data-tour="knowledge-authoring-form"
                    data-tour-spotlight
                    data-walkthrough-dirty={form.isDirty ? 'true' : 'false'}
                    onsubmit={submit}
                    class="border-border/80 bg-card space-y-6 rounded-xl border p-5 shadow-xs sm:p-6 lg:col-span-7"
                >
                    {#if Object.keys(form.errors ?? {}).length > 0}
                        <div
                            role="alert"
                            class="border-destructive/40 bg-destructive/10 text-destructive flex items-center gap-2 rounded-xl border px-4 py-3 text-xs sm:text-sm"
                        >
                            <AlertCircle class="size-4 shrink-0" />
                            <span>
                                {form.errors.version_id ??
                                    'Please review the highlighted validation errors below.'}
                            </span>
                        </div>
                    {/if}

                    {#if !current_office}
                        <div
                            role="alert"
                            class="flex items-center gap-2 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-xs text-amber-800 sm:text-sm dark:text-amber-200"
                        >
                            <AlertCircle class="size-4 shrink-0" />
                            <span
                                >No owning office is assigned. Draft submission
                                is blocked until your office context is
                                resolved.</span
                            >
                        </div>
                    {/if}

                    <!-- Document Title -->
                    <div class="space-y-1.5">
                        <Label
                            for={is_edit ? undefined : 'title'}
                            class="text-xs font-semibold"
                            >{isFaq
                                ? 'FAQ Topic / Working Title'
                                : 'Procedure Title'}</Label
                        >
                        {#if is_edit}
                            <p class="text-foreground text-sm font-medium">{form.title}</p>
                            <p class="text-muted-foreground text-xs">FAQ title and governance metadata are protected during content edits.</p>
                        {:else}
                            <Input
                                id="title"
                                bind:value={form.title}
                                placeholder={isFaq
                                    ? 'e.g. Document Submission FAQ'
                                    : 'e.g. Registrar Document Verification Procedure'}
                                required
                                class="min-h-10 text-sm"
                            />
                        {/if}
                        {#if form.errors?.title}
                            <p class="text-destructive mt-1 text-xs">
                                {form.errors.title}
                            </p>
                        {/if}
                    </div>
                    {#if isFaq}
                        {#if !is_edit}
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <Label for="category" class="text-xs font-semibold">
                                    {isAdminOffice
                                        ? 'General Institutional FAQ Category'
                                        : 'FAQ Category'}
                                </Label>
                                <select
                                    id="category"
                                    bind:value={form.category}
                                    class="border-input bg-background ring-offset-background focus-visible:ring-ring min-h-10 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none"
                                >
                                    <option value="campus">Campus</option>
                                    <option value="admissions">Admissions</option>
                                    <option value="testing">Testing</option>
                                </select>
                                {#if form.errors?.category}
                                    <p class="text-destructive text-xs">
                                        {form.errors.category}
                                    </p>
                                {/if}
                                {#if isAdminOffice}
                                    <p class="text-muted-foreground text-xs">
                                        Central Admin FAQs cover general institutional information.
                                    </p>
                                {/if}
                            </div>
                        </div>
                        {/if}
                    {/if}


                    {#if !is_edit}
                    <div class="space-y-2">
                        <Label class="text-xs font-semibold"
                            >Intended Audience (not an AI access grant)</Label
                        >
                        {#if isFaq}
                            <div class="grid grid-cols-1 gap-2.5">
                                <button
                                    type="button"
                                    aria-pressed={form.audience ===
                                        'staff_and_applicant_inquiry'}
                                    class={`flex flex-col justify-center rounded-xl border p-3 text-left transition-all ${form.audience === 'staff_and_applicant_inquiry' ? 'border-primary bg-primary/10 text-primary font-medium shadow-xs' : 'border-border bg-card text-muted-foreground hover:bg-muted/40'}`}
                                    onclick={() =>
                                        (form.audience =
                                            'staff_and_applicant_inquiry')}
                                >
                                    <div
                                        class="text-foreground flex items-center gap-1.5 text-xs font-semibold"
                                    >
                                        <Globe
                                            class="size-3.5 text-emerald-600 dark:text-emerald-400"
                                        />
                                        <span>Staff and applicant inquiry</span>
                                    </div>
                                    <span
                                        class="text-muted-foreground mt-0.5 text-[11px]"
                                        >For reviewed explanatory FAQ content</span
                                    >
                                </button>
                            </div>
                        {:else}
                            <div class="grid grid-cols-1 gap-2.5">
                                <button
                                    type="button"
                                    aria-pressed={form.audience ===
                                        'staff_only'}
                                    class={`flex flex-col justify-center rounded-xl border p-3 text-left transition-all ${form.audience === 'staff_only' ? 'border-primary bg-primary/10 text-primary font-medium shadow-xs' : 'border-border bg-card text-muted-foreground hover:bg-muted/40'}`}
                                    onclick={() =>
                                        (form.audience = 'staff_only')}
                                >
                                    <div
                                        class="text-foreground flex items-center gap-1.5 text-xs font-semibold"
                                    >
                                        <Lock
                                            class="text-muted-foreground size-3.5"
                                        />
                                        <span>Internal to office</span>
                                    </div>
                                    <span
                                        class="text-muted-foreground mt-0.5 text-[11px]"
                                        >{owningOffice} staff only</span
                                    >
                                </button>
                            </div>
                            <p
                                class="text-muted-foreground text-xs leading-relaxed"
                            >
                                Internal procedures are visible to authorized
                                staff only. For public institutional policies,
                                use Communications → Public policies.
                            </p>
                        {/if}
                    </div>

                    {/if}
                    <!-- Dynamic Content Fields -->
                    {#if isFaq}
                        <div class="space-y-1.5">
                            <Label for="question" class="text-xs font-semibold"
                                >Full Applicant Question</Label
                            >
                            <Textarea
                                id="question"
                                bind:value={form.question}
                                placeholder="e.g. When is the deadline for Senior High Form 137 submission?"
                                rows="3"
                                required
                                class="min-h-[85px] w-full text-sm leading-relaxed"
                            />
                            {#if form.errors?.question}
                                <p class="text-destructive text-xs">
                                    {form.errors.question}
                                </p>
                            {/if}
                        </div>

                        <div class="space-y-1.5">
                            <Label for="answer" class="text-xs font-semibold"
                                >Official Answer Text</Label
                            >
                            <Textarea
                                id="answer"
                                bind:value={form.answer}
                                placeholder="e.g. Form 137 must be submitted to the Registrar window no later than 5:00 PM on Friday, October 15. Late documents require an approved extension request."
                                rows="6"
                                required
                                class="min-h-[140px] w-full text-sm leading-relaxed"
                            />
                            {#if form.errors?.answer}
                                <p class="text-destructive text-xs">
                                    {form.errors.answer}
                                </p>
                            {/if}
                        </div>
                    {:else}
                        <div class="space-y-1.5">
                            <Label for="body_text" class="text-xs font-semibold"
                                >Internal Procedure Content</Label
                            >
                            <Textarea
                                id="body_text"
                                bind:value={form.body_text}
                                placeholder="Enter internal procedure or official FAQ text. Do not include individual applicant personal data."
                                rows="10"
                                required
                                class="min-h-[200px] w-full font-mono text-xs leading-relaxed sm:text-sm"
                            />
                            {#if form.errors?.body_text}
                                <p class="text-destructive text-xs">
                                    {form.errors.body_text}
                                </p>
                            {/if}
                        </div>
                    {/if}

                    <!-- Form Actions -->
                    <div
                        class="border-border/60 flex items-center gap-3 border-t pt-3"
                    >
                        <Button
                            data-tour="content-save-draft"
                            data-tour-spotlight
                            type="submit"
                            class="min-h-11 gap-2 px-5 font-medium shadow-xs"
                            disabled={form.processing || !canSubmit}
                        >
                            {#if form.processing}
                                Saving draft…
                            {:else if is_edit}
                                Save new FAQ draft
                            {:else if isFaq}
                                Save FAQ draft
                            {:else}
                                Save procedure draft
                            {/if}
                        </Button>
                        <Link href={routes.index}>
                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-10">Cancel</Button
                            >
                        </Link>
                    </div>
                </form>

                <!-- Right Side: Live RAG & Grounding Preview (5 cols) -->
                <div class="space-y-5 lg:col-span-5" data-tour="knowledge-grounding-preview" data-tour-spotlight>
                    <div
                        class="border-border/80 bg-card space-y-4 rounded-2xl border p-5 shadow-xs"
                    >
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <Eye class="text-primary size-4" />
                                <span
                                    class="text-muted-foreground font-mono text-xs font-bold tracking-wider uppercase"
                                    >Live Citation Preview</span
                                >
                            </div>
                            <span
                                class="bg-muted text-muted-foreground rounded px-2 py-0.5 font-mono text-[10px]"
                                >Draft v1</span
                            >
                        </div>

                        <!-- Preview Card -->
                        <div
                            class="border-border/60 bg-muted/20 space-y-3 rounded-xl border p-4"
                        >
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <span
                                    class="bg-background border-border inline-flex items-center gap-1 rounded border px-2 py-0.5 text-[10px] font-semibold uppercase"
                                >
                                    {#if isFaq}FAQ{:else}Policy{/if}
                                </span>
                                <span
                                    class="text-muted-foreground text-[11px] font-medium"
                                >
                                    {owningOffice}
                                </span>
                            </div>

                            <div class="space-y-1">
                                <h4 class="text-foreground text-sm font-bold">
                                    {#if isFaq}
                                        {form.question ||
                                            form.title ||
                                            'Untitled question...'}
                                    {:else}
                                        {form.title || 'Untitled policy...'}
                                    {/if}
                                </h4>
                                <div class="text-muted-foreground text-[10px]">
                                    Scope: <span
                                        class="text-foreground font-medium"
                                        >{form.audience === 'staff_only'
                                            ? 'Office Internal'
                                            : 'Public & Applicants'}</span
                                    >
                                </div>
                            </div>

                            <div
                                class="border-border/50 text-muted-foreground border-t pt-2 text-xs leading-relaxed"
                            >
                                {#if isFaq}
                                    <p
                                        class="text-foreground/80 mb-1 text-[10px] font-semibold uppercase"
                                    >
                                        Xiam Answer Citation
                                    </p>
                                    <p class="italic">
                                        {form.answer ||
                                            'Enter an official answer on the left to see the citation preview...'}
                                    </p>
                                {:else}
                                    <p
                                        class="text-foreground/80 mb-1 text-[10px] font-semibold uppercase"
                                    >
                                        Policy Scope Excerpt
                                    </p>
                                    <p class="italic">
                                        {form.body_text ||
                                            'Enter policy content on the left to preview canonical extraction text...'}
                                    </p>
                                {/if}
                            </div>
                        </div>

                        <!-- Assistant Grounding Note -->
                        <details class="border-border/60 rounded-lg border px-3">
                            <summary class="text-foreground flex min-h-11 cursor-pointer items-center gap-2 text-sm font-medium">
                                <Bot class="size-4" />
                                Review and citation process
                            </summary>
                            <p class="text-muted-foreground pb-3 text-xs leading-relaxed">
                                Saving creates an unapproved Draft version. The background queue extracts canonical SHA-256 digests and seals review fixtures. An independent supervisor must verify and sign off before this source can be cited.
                            </p>
                        </details>
                    </div>
                </div>
            </div>
        {/if}
    </div>
</StaffLayout>
