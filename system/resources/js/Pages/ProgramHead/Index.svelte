<script>
  /**
   * Program Head workspace — assigned-program Index.
   * Server-authored scope only: the UI renders the programs the server
   * assigns; it never derives, filters, or hides based on roles.
   */
  import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
  import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
  import E2PageState from '@/Pages/Admission/E2PageState.svelte';
  import { Button } from '@/Components/ui/button';
  import { Link } from '@inertiajs/svelte';
  import { FolderOpen } from 'lucide-svelte';

  let {
    page_state = 'denied',
    programs = [],
    cycle = null,
    is_dean = false,
    is_superadmin = false,
    department = null,
  } = $props();

  const showUrl = (code) =>
    typeof window !== 'undefined' && typeof window.route === 'function'
      ? window.route('program-head.show', { program: code })
      : `/staff/programs/${code}`;

  const breadcrumbs = $derived(
    is_superadmin
      ? [{ label: 'Academic Programs', href: '/staff/programs' }, { label: 'All Departments' }]
      : [
          { label: is_dean || department ? (department?.code ? `My Department (${department.code})` : 'My Department') : 'My Program', href: '/staff/programs' },
          { label: 'My Programs' },
        ],
  );
  const pageTitle = $derived(
    is_superadmin
      ? 'All Departments — Academic Programs'
      : department?.name
        ? `${department.name} (${department.code}) — My Programs`
        : 'My Programs',
  );
  const pageDescription = $derived(
    is_superadmin
      ? 'Review applicant pipelines, qualification cohorts, and enrollment quotas across all academic departments.'
      : 'Review applicant pipelines, qualification cohorts, and enrollment quotas for your assigned academic programs.',
  );
  const programHeadContext = $derived.by(() => {
    const safetyKey = `${page_state}:${programs?.length ?? 0}:${cycle ?? 'none'}`;

    return {
      entityKey: 'program-head-hub',
      safetyKey,
      freshness: 'current',
      pageState: page_state,
      programsCount: programs?.length ?? 0,
      cycle: cycle ?? null,
      firstProgramCode: programs?.[0]?.code ?? null,
    };
  });
</script>

<svelte:head><title>{is_superadmin ? 'Academic Programs' : 'My Programs'}</title></svelte:head>

<StaffLayout {breadcrumbs}>
  <div class="min-w-0 space-y-6 p-4 sm:p-6" data-xiam-surface="program-head-overview" data-tour="program-head-assigned-programs" data-tour-spotlight>
    {#if page_state !== 'ready'}
      <E2PageState state={page_state} />
    {:else}
      {#snippet programIndexTitle()}
        <h1 class="text-foreground text-2xl font-semibold tracking-tight sm:text-3xl" data-tour="program-head-index-heading" data-tour-spotlight>
          {pageTitle}
        </h1>
      {/snippet}
      <PageHeaderBar
        title={programIndexTitle}
        description={pageDescription}
        tourKey="program-head-overview"
        context={programHeadContext}
      />

      {#if cycle}
        <p class="text-sm text-muted-foreground">
          Active cycle: <span class="font-mono text-xs font-semibold text-foreground">{cycle}</span>
        </p>
      {/if}

      {#if programs.length === 0}
        <p class="text-muted-foreground py-12 text-center">
          No programs are assigned to you yet. Contact the registrar to scope your workspace.
        </p>
      {:else}
        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" data-tour="program-head-programs-grid" data-tour-spotlight>
          {#each programs as program, index (program.code)}
            <li class="glass-panel flex flex-col rounded-2xl p-5 transition-shadow hover:shadow-md" data-tour={index === 0 ? 'program-head-first-program-card' : 'program-head-program-card'} data-tour-spotlight={index === 0 ? '' : undefined}>
              <div class="flex items-center justify-between gap-2">
                <p class="font-mono text-xs font-semibold uppercase tracking-wider text-muted-foreground">{program.code}</p>
                {#if program.department_code || program.department_name}
                  <span class="rounded-full border border-border/60 bg-muted/40 px-2 py-0.5 text-xs font-medium text-muted-foreground">
                    {program.department_code ?? program.department_name}
                  </span>
                {/if}
              </div>
              <h2 class="mt-1 text-lg font-semibold text-foreground">{program.name}</h2>
              <div class="mt-4 flex flex-wrap gap-2">
                <Link href={showUrl(program.code)}>
                  <Button class="min-h-10 gap-2" data-tour={index === 0 ? 'program-head-first-open-program' : 'program-head-open-program'} data-tour-spotlight={index === 0 ? '' : undefined}>
                    <FolderOpen class="size-4" />
                    Open program
                  </Button>
                </Link>
                {#if program.public_details_href}
                  <Link href={program.public_details_href}>
                    <Button variant="outline" class="min-h-10">Edit public details</Button>
                  </Link>
                {/if}
              </div>
            </li>
          {/each}
        </ul>
      {/if}
    {/if}
  </div>
</StaffLayout>
