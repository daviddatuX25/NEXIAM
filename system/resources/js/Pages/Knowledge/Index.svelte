<script>
    /**
     * Internal Procedures & Staff FAQs governance center (GF-22, AD-25).
     * Retained knowledge sources; canonical public policies belong to Communications.
     */
    import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
    import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
    import CommunicationsGuideTrigger from '@/Components/kit/Walkthrough/CommunicationsGuideTrigger.svelte';
    import EntityRowActions from '@/Components/kit/EntityRowActions.svelte';
    import SwitchableListView from '@/Components/kit/SwitchableListView.svelte';
    import { Button } from '@/Components/ui/button';
    import { Input } from '@/Components/ui/input';
    import * as Select from '@/Components/ui/select';
    import * as Table from '@/Components/ui/table';
    import { Link, router } from '@inertiajs/svelte';
    import {
        AlertCircle,
        BookOpen,
        Clock,
        Lock,
        Plus,
        RotateCcw,
        Search,
        X,
    } from 'lucide-svelte';

    let {
        page_state = 'ready',
        sources = [],
        filters = {},
        statuses = [],
        capabilities = { manage: false },
        workspace = 'faqs',
        routes = {},
        policy_tabs = null,
        message = null,
    } = $props();

    let viewMode = $state('responsive');
    let activeTab = $state('all');
    let clientSearch = $state(filters.search ?? '');
    let filterOffice = $state('all');
    let filterStatus = $state(filters.status ?? '');
    let filterSort = $state('updated_desc');
    let debounceTimer;

    const isFaq = $derived(workspace === 'faqs');
    const workspaceTitle = $derived(isFaq ? 'FAQs' : 'Internal procedures');
    const totalCount = $derived(sources.length);
    const reviewCount = $derived(
        sources.filter((source) => source.latest_version?.status === 'review_required').length,
    );

    const hasActiveFilters = $derived(
        Boolean(clientSearch.trim()) ||
            filterOffice !== 'all' ||
            Boolean(filterStatus) ||
            filterSort !== 'updated_desc' ||
            activeTab === 'review',
    );

    const filteredSources = $derived.by(() => {
        let list = sources;
        if (activeTab === 'review') {
            list = list.filter((source) => source.latest_version?.status === 'review_required');
        }
        if (filterOffice && filterOffice !== 'all') {
            list = list.filter((source) => normalizeOffice(source.owning_office) === filterOffice);
        }
        if (filterStatus && filterStatus !== 'all' && filterStatus !== '') {
            list = list.filter((source) => source.latest_version?.status === filterStatus);
        }
        if (clientSearch.trim()) {
            const query = clientSearch.trim().toLowerCase();
            list = list.filter((source) => {
                const searchable = [
                    source.title,
                    source.key,
                    source.latest_version?.question,
                    source.latest_version?.answer,
                    source.latest_version?.body_text,
                ].join(' ').toLowerCase();
                return searchable.includes(query);
            });
        }
        return [...list].sort((left, right) => {
            const leftValue =
                filterSort === 'title_asc'
                    ? left.title
                    : left.latest_version?.updated_at ?? left.updated_at;
            const rightValue =
                filterSort === 'title_asc'
                    ? right.title
                    : right.latest_version?.updated_at ?? right.updated_at;
            return filterSort === 'title_asc'
                ? String(leftValue ?? '').localeCompare(String(rightValue ?? ''))
                : String(rightValue ?? '').localeCompare(String(leftValue ?? ''));
        });
    });

    function sourceUrl(template, id) {
        return template?.replace('__SOURCE__', encodeURIComponent(String(id))) ?? '#';
    }

    function applyServerFilters() {
        router.get(routes.index,
            {
                search: clientSearch || undefined,
                status: filterStatus || undefined,
            },
            { preserveState: true, replace: true },
        );
    }

    function onSearchInput() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(applyServerFilters, 400);
    }

    function clearSearch() {
        clientSearch = '';
        applyServerFilters();
    }

    function resetAllFilters() {
        clientSearch = '';
        filterOffice = 'all';
        filterStatus = '';
        filterSort = 'updated_desc';
        activeTab = 'all';
        applyServerFilters();
    }

    function statusConfig(status) {
        const label = {
            active: 'Active Source',
            review_required: 'Needs Review',
            approved: 'Approved',
            draft: 'Draft',
            extracting: 'Extracting',
            indexing: 'Indexing',
            revoked: 'Revoked',
            index_failed: 'Index Failed',
            rejected: 'Rejected',
        }[status] ?? (status ? status.replaceAll('_', ' ') : 'Draft');

        const badgeClass = {
            active: 'border-emerald-500/20 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
            review_required: 'border-amber-500/20 bg-amber-500/10 text-amber-700 dark:text-amber-400',
            approved: 'border-sky-500/20 bg-sky-500/10 text-sky-700 dark:text-sky-400',
            draft: 'border-slate-500/20 bg-slate-500/10 text-slate-700 dark:text-slate-300',
            extracting: 'border-purple-500/20 bg-purple-500/10 text-purple-700 dark:text-purple-400',
            indexing: 'border-purple-500/20 bg-purple-500/10 text-purple-700 dark:text-purple-400',
            revoked: 'border-rose-500/20 bg-rose-500/10 text-rose-700 dark:text-rose-400',
            index_failed: 'border-red-500/20 bg-red-500/10 text-red-700 dark:text-red-400',
            rejected: 'border-red-500/20 bg-red-500/10 text-red-700 dark:text-red-400',
        }[status] ?? 'border-border bg-muted text-muted-foreground';

        return { label, badgeClass };
    }

    function audienceBadge(audience) {
        if (audience === 'staff_and_applicant_inquiry') {
            return { label: 'Public & Applicants' };
        }
        if (audience === 'cross_office_staff') {
            return { label: 'Cross-Office' };
        }
        return { label: 'Office Internal' };
    }


    function officeLabel(office) {
        if (!office) return 'Unassigned';
        if (office === 'admin') return 'Central Admin';
        if (office === 'registrar') return 'Registrar';
        if (office === 'guidance') return 'Guidance';
        if (typeof office === 'object')
            return office.label ?? office.name ?? office.code ?? 'Unassigned';
        return String(office);
    }

    function normalizeOffice(office) {
        const value =
            typeof office === 'object' && office !== null
                ? (office.code ?? office.slug ?? office.name ?? office.label)
                : office;
        return String(value ?? '').toLowerCase();
    }

    function canEditSource(source) {
        return source.can_edit === true;
    }

    function consensusLabel(source) {
        return Array.isArray(source.consensus_signatures)
            ? source.consensus_signatures.map((signature) => {
                  const office = officeLabel(signature.office).replace(
                      ' Office',
                      '',
                  );
                  return `${office} ${signature.signed ? '✓' : '⏳'}`;
              })
            : [];
    }

    function needsPolicyReview(source) {
        return (
            source.upstream_policy_status === 'needs_review' ||
            source.governing_policy_status === 'needs_review'
        );
    }

    function formatDate(isoString) {
        if (!isoString) return '—';
        try {
            const d = new Date(isoString);
            if (Number.isNaN(d.getTime())) return isoString;
            return new Intl.DateTimeFormat('en-US', {
                month: 'short',
                day: 'numeric',
                year: 'numeric',
            }).format(d);
        } catch {
            return isoString;
        }
    }

    const breadcrumbs = $derived([
        { label: 'Communications & Support' },
        { label: workspaceTitle },
    ]);
</script>

<svelte:head>
    <title>{workspaceTitle} · NEXIAM</title>
</svelte:head>

<StaffLayout {breadcrumbs}>
    <div class="min-w-0 space-y-4" data-xiam-surface={isFaq ? 'xiam-knowledge-governance' : 'page:Knowledge/Internal/Index'}>
        <PageHeaderBar
            description={isFaq
                ? 'Manage official questions and verified answers. Public FAQ retrieval remains separately governed.'
                : 'Manage internal staff procedures through their independent extraction and review lifecycle. Public policies remain separate.'}
        >
            {#snippet title()}
                <h1 data-tour="knowledge-workspace-heading" data-tour-spotlight class="text-foreground text-2xl font-semibold tracking-tight sm:text-3xl">{workspaceTitle}</h1>
            {/snippet}
            {#snippet actions()}
                <CommunicationsGuideTrigger />
                {#if capabilities.manage}
                    <Link href={routes.create} data-tour="knowledge-create">
                        <Button class="min-h-11 gap-2 font-medium shadow-xs" data-tour="knowledge-create-button" data-tour-spotlight>
                            <Plus class="size-4" />
                            {isFaq ? 'Add FAQ' : 'Add Procedure'}
                        </Button>
                    </Link>
                {/if}
            {/snippet}
        </PageHeaderBar>

        {#if policy_tabs}
            <nav data-tour="content-public-internal-tabs" data-tour-spotlight class="border-border bg-card flex w-fit gap-1 rounded-lg border p-1" aria-label="Policies & Procedures">
                {#if policy_tabs.public_url}
                    <Link href={policy_tabs.public_url} class="min-h-11 rounded-md px-4 py-2 text-sm text-muted-foreground hover:bg-muted">Public</Link>
                {/if}
                <span class="bg-muted text-foreground flex min-h-11 items-center rounded-md px-4 py-2 text-sm font-medium" aria-current="page">Internal</span>
            </nav>
        {/if}

        <!-- Error / Denied States -->
        {#if page_state === 'denied'}
            <div
                role="alert"
                class="border-destructive/30 bg-destructive/5 space-y-3 rounded-xl border p-6 text-center"
            >
                <Lock class="text-destructive/80 mx-auto size-8" />
                <h3 class="text-foreground font-semibold">Access Restricted</h3>
                <p class="text-muted-foreground mx-auto max-w-md text-sm">
                    You do not have permission to view or manage institutional
                    knowledge sources. Contact your system administrator for
                    guidance.
                </p>
            </div>
        {:else if ['failed', 'error', 'conflict'].includes(page_state)}
            <div
                role="alert"
                class="border-destructive/40 bg-destructive/5 text-destructive flex items-start gap-3 rounded-xl border px-4 py-3 text-sm"
            >
                <AlertCircle class="mt-0.5 size-5 shrink-0" />
                <div>
                    <p class="font-medium">Knowledge catalog unavailable</p>
                    <p class="text-destructive/80 mt-0.5 text-xs">
                        {message ??
                            'Failed to load policy sources. Please refresh or try again later.'}
                    </p>
                </div>
            </div>
        {:else}
            <!-- Navigation & Filter Bar -->
            <div data-tour="knowledge-catalog-filters" data-tour-spotlight class="space-y-3">
                <div
                    class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center"
                >
                    <!-- Segmented Lifecycle / Category Tabs -->
                    <div
                        class="bg-muted/50 border-border/50 flex flex-wrap items-center gap-1.5 rounded-lg border p-1 text-sm"
                    >
                        <button
                            type="button"
                            class={`min-h-11 rounded-md px-3 py-2 text-sm font-medium transition-all ${activeTab === 'all' ? 'bg-background text-foreground font-semibold shadow-xs' : 'text-muted-foreground hover:text-foreground'}`}
                            onclick={() => (activeTab = 'all')}
                            aria-pressed={activeTab === 'all'}
                        >
                            All Items ({totalCount})
                        </button>
                        <button
                            type="button"
                            class={`flex min-h-11 items-center gap-1.5 rounded-md px-3 py-2 text-sm font-medium transition-all ${activeTab === 'review' ? 'bg-background text-foreground font-semibold shadow-xs' : 'text-muted-foreground hover:text-foreground'}`}
                            aria-pressed={activeTab === 'review'}
                            onclick={() => (activeTab = 'review')}
                        >
                            <Clock class="size-3.5" />
                            Needs Review
                            {#if reviewCount > 0}
                                <span
                                    class="py-0.2 inline-flex items-center justify-center rounded-full bg-amber-500 px-1.5 font-mono text-[10px] font-bold text-white"
                                >
                                    {reviewCount}
                                </span>
                            {/if}
                        </button>
                    </div>

                    <!-- Search & Controls -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <!-- Search Input -->
                        <div class="relative min-w-0 flex-1 sm:min-w-[260px] sm:flex-initial">
                            <Search
                                class="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
                            />
                            <Input
                                data-tour="content-search"
                                id="knowledge-search"
                                type="search"
                                aria-label={isFaq ? 'Search FAQs' : 'Search internal procedures'}
                                placeholder={isFaq ? 'Search FAQs…' : 'Search internal procedures…'}
                                class="min-h-11 w-full pr-8 pl-9 text-sm"
                                bind:value={clientSearch}
                                oninput={onSearchInput}
                            />
                            {#if clientSearch}
                                <button
                                    type="button"
                                    class="text-muted-foreground hover:text-foreground absolute top-1/2 right-2.5 flex size-11 -translate-y-1/2 items-center justify-center rounded"
                                    onclick={clearSearch}
                                    aria-label="Clear search"
                                >
                                    <X class="size-3.5" />
                                </button>
                            {/if}
                        </div>

                        <!-- Office Filter -->
                        <Select.Root
                            type="single"
                            value={filterOffice}
                            onValueChange={(v) => (filterOffice = v ?? 'all')}
                        >
                            <Select.Trigger data-tour="content-office-filter" aria-label="Filter by owning office" class="min-h-11 w-full text-sm sm:w-[160px]">
                                {filterOffice === 'all'
                                    ? 'All Offices'
                                    : officeLabel(filterOffice)}
                            </Select.Trigger>
                            <Select.Content>
                                <Select.Item value="all"
                                    >All Offices</Select.Item
                                >
                                <Select.Item value="registrar"
                                    >Registrar</Select.Item
                                >
                                <Select.Item value="admin">Central Admin</Select.Item>
                                <Select.Item value="guidance"
                                    >Guidance</Select.Item
                                >
                            </Select.Content>
                        </Select.Root>

                        <!-- Status Filter -->
                        <Select.Root
                            type="single"
                            value={filterStatus}
                            onValueChange={(v) => {
                                filterStatus = v ?? '';
                                applyServerFilters();
                            }}
                        >
                            <Select.Trigger data-tour="content-status-filter" aria-label="Filter by content status" class="min-h-11 w-full text-sm sm:w-[170px]">
                                {statuses.find((s) => s.value === filterStatus)
                                    ?.label ?? 'All Statuses'}
                            </Select.Trigger>
                            <Select.Content>
                                <Select.Item value="">All Statuses</Select.Item>
                                {#each statuses as s (s.value)}
                                    <Select.Item value={s.value}
                                        >{s.label}</Select.Item
                                    >
                                {/each}
                            </Select.Content>
                        </Select.Root>
                        <select
                            data-tour="content-sort"
                            bind:value={filterSort}
                            aria-label="Sort content"
                            class="border-input bg-background ring-offset-background focus-visible:ring-ring min-h-11 w-full rounded-md border px-3 text-sm sm:w-[170px]"
                        >
                            <option value="updated_desc">Recently updated</option>
                            <option value="title_asc">Title A–Z</option>
                        </select>
                    </div>
                </div>

                {#if hasActiveFilters}
                    <div
                        class="text-muted-foreground border-border/50 flex flex-wrap items-center justify-between gap-3 border-t pt-3 text-sm"
                    >
                        <span>
                            Showing <strong class="text-foreground"
                                >{filteredSources.length}</strong
                            >
                            of {totalCount} items
                        </span>
                        <button
                            type="button"
                            class="text-primary inline-flex min-h-11 items-center gap-2 font-medium hover:underline"
                            onclick={resetAllFilters}
                        >
                            <RotateCcw class="size-3" />
                            Reset filters
                        </button>
                    </div>
                {/if}
            </div>

            <!-- Main Content Area: Switchable Cards / Table -->
            <div data-tour="knowledge-catalog-list" data-tour-spotlight>
            {#if filteredSources.length === 0}
                <div
                    class="border-border/80 bg-card space-y-4 rounded-xl border border-dashed p-10 text-center"
                >
                    <div
                        class="bg-muted/60 text-muted-foreground mx-auto flex size-12 items-center justify-center rounded-full"
                    >
                        <BookOpen class="size-6" />
                    </div>
                    <div class="space-y-1">
                        <h3 class="text-foreground text-base font-semibold">
                            {hasActiveFilters
                                ? `No matching ${workspaceTitle.toLowerCase()} found`
                                : `No ${workspaceTitle.toLowerCase()} established yet`}
                        </h3>
                        <p
                            class="text-muted-foreground mx-auto max-w-md text-xs sm:text-sm"
                        >
                            {hasActiveFilters
                                ? 'Try broadening your search term or resetting the office/status filters.'
                                : isFaq
                                  ? 'Create a reviewed question and verified answer. Public FAQ retrieval remains separately governed.'
                                  : 'Create an internal staff procedure for extraction, independent review, and publication.'}
                        </p>
                    </div>
                    {#if hasActiveFilters}
                        <Button
                            variant="outline"
                            size="sm"
                            onclick={resetAllFilters}
                            class="min-h-11 gap-2 text-sm"
                        >
                            <RotateCcw class="size-3.5" />
                            Clear all filters
                        </Button>
                    {:else if capabilities.manage}
                        <div class="flex items-center justify-center gap-3 pt-2">
                            <Link href={routes.create}>
                                <Button size="sm" class="min-h-11 gap-2">
                                    <Plus class="size-4" />
                                    {isFaq ? 'Add First FAQ' : 'Add First Procedure'}
                                </Button>
                            </Link>
                        </div>
                    {/if}
                </div>
            {:else}
                <SwitchableListView bind:viewMode>
                    <!-- Table Presentation -->
                    {#snippet table()}
                        <div class="border-border/80 bg-card max-w-full overflow-x-auto rounded-xl border shadow-xs">
                            <Table.Root class="w-full text-sm">
                                <Table.Header class="bg-muted/40 text-xs">
                                    <Table.Row>
                                        <Table.Head class="text-foreground px-3.5 py-2 font-semibold">Question / procedure</Table.Head>
                                        <Table.Head class="text-foreground px-3.5 py-2 font-semibold">Office & audience</Table.Head>
                                        <Table.Head class="text-foreground px-3.5 py-2 font-semibold">Status & review</Table.Head>
                                        <Table.Head class="text-foreground px-3.5 py-2 font-semibold">Updated</Table.Head>
                                        <Table.Head class="text-foreground px-3.5 py-2 text-right font-semibold">Actions</Table.Head>
                                    </Table.Row>
                                </Table.Header>
                                <Table.Body>
                                    {#each filteredSources as row (row.id)}
                                        {@const status = statusConfig(row.latest_version?.status)}
                                        {@const isFaq = row.source_class === 'public_faq'}
                                        <Table.Row class="hover:bg-muted/30">
                                            <Table.Cell class="max-w-md px-3.5 py-2 align-top">
                                                <Link href={row.show_url} class="text-foreground hover:text-primary block font-medium">
                                                    {isFaq && row.latest_version?.question ? row.latest_version.question : row.title}
                                                </Link>
                                                {#if isFaq && row.latest_version?.answer}
                                                    <p class="text-muted-foreground mt-1 line-clamp-1 text-xs">A: {row.latest_version.answer}</p>
                                                {:else if row.latest_version?.body_text}
                                                    <p class="text-muted-foreground mt-1 line-clamp-1 text-xs">{row.latest_version.body_text}</p>
                                                {/if}
                                            </Table.Cell>
                                            <Table.Cell class="px-3.5 py-2 align-top">
                                                <div class="space-y-1">
                                                    <p class="text-foreground text-sm">{officeLabel(row.owning_office)}</p>
                                                    <p class="text-muted-foreground text-xs">{audienceBadge(row.audience).label}</p>
                                                    <p class="text-muted-foreground text-xs">{canEditSource(row) ? 'Your office · editable' : 'Other office · view only'}</p>
                                                </div>
                                            </Table.Cell>
                                            <Table.Cell class="px-3.5 py-2 align-top">
                                                <div class="space-y-1">
                                                    <span class={`inline-flex rounded-full border px-2.5 py-1 text-xs font-medium ${status.badgeClass}`}>{status.label}</span>
                                                    {#if consensusLabel(row).length > 0}
                                                        <p class="text-muted-foreground text-xs">{consensusLabel(row).join(' · ')}</p>
                                                    {/if}
                                                    {#if needsPolicyReview(row)}
                                                        <p class="text-amber-700 text-xs dark:text-amber-300">Policy needs review</p>
                                                    {/if}
                                                </div>
                                            </Table.Cell>
                                            <Table.Cell class="text-muted-foreground px-3.5 py-2 align-top text-xs whitespace-nowrap">
                                                {formatDate(row.latest_version?.updated_at ?? row.updated_at)}
                                            </Table.Cell>
                                            <Table.Cell class="px-3.5 py-2 text-right align-top">
                                                <EntityRowActions
                                                    primaryAction={{ label: isFaq ? 'View details' : 'View', href: row.show_url, icon: false }}
                                                    overflowItems={isFaq && canEditSource(row) ? [{ label: 'Edit FAQ', href: sourceUrl(routes.edit, row.id) }] : []}
                                                    comfortable={true}
                                                    triggerLabel={`More actions for ${row.title}`}
                                                />
                                            </Table.Cell>
                                        </Table.Row>
                                    {/each}
                                </Table.Body>
                            </Table.Root>
                        </div>
                    {/snippet}

                    <!-- Responsive card presentation -->
                    {#snippet cards()}
                        <ul class="divide-border divide-y rounded-lg border">
                            {#each filteredSources as item (item.id)}
                                {@const status = statusConfig(item.latest_version?.status)}
                                {@const isFaq = item.source_class === 'public_faq'}
                                <li class="bg-card flex min-w-0 flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0 space-y-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class={`inline-flex rounded-full border px-2.5 py-1 text-xs font-medium ${status.badgeClass}`}>{status.label}</span>
                                            <span class="text-muted-foreground text-xs">{officeLabel(item.owning_office)} · {audienceBadge(item.audience).label}</span>
                                        </div>
                                        <Link href={item.show_url} class="text-foreground hover:text-primary block font-medium">
                                            {isFaq && item.latest_version?.question ? item.latest_version.question : item.title}
                                        </Link>
                                        {#if isFaq && item.latest_version?.answer}
                                            <p class="text-muted-foreground line-clamp-3 text-sm">{item.latest_version.answer}</p>
                                        {:else if item.latest_version?.body_text}
                                            <p class="text-muted-foreground line-clamp-3 text-sm">{item.latest_version.body_text}</p>
                                        {/if}
                                        <p class="text-muted-foreground text-xs">
                                            {canEditSource(item) ? 'Your office · editable' : 'Other office · view only'}
                                            {#if consensusLabel(item).length > 0} · {consensusLabel(item).join(' · ')}{/if}
                                            {#if needsPolicyReview(item)} · Policy needs review{/if}
                                            · Updated {formatDate(item.latest_version?.updated_at ?? item.updated_at)}
                                        </p>
                                    </div>
                                    <EntityRowActions
                                        primaryAction={{ label: isFaq ? 'View details' : 'View', href: item.show_url, icon: false }}
                                        overflowItems={isFaq && canEditSource(item) ? [{ label: 'Edit FAQ', href: sourceUrl(routes.edit, item.id) }] : []}
                                        comfortable={true}
                                        triggerLabel={`More actions for ${item.title}`}
                                        class="w-full sm:w-auto"
                                    />
                                </li>
                            {/each}
                        </ul>
                    {/snippet}
                </SwitchableListView>
            {/if}
            </div>
        {/if}
    </div>
</StaffLayout>
