<script>
  /**
   * Academic years list — legacy Admin/AcademicYears/Index feel:
   * show what exists and what is active; Create/Edit are separate pages.
   */
  import AcademicCycleCalendar from '@/Components/Setup/AcademicCycleCalendar.svelte';
  import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
  import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
  import SwitchableListView from '@/Components/kit/SwitchableListView.svelte';
  import EntityRowActions from '@/Components/kit/EntityRowActions.svelte';
  import { Badge } from '@/Components/ui/badge';
  import { Button } from '@/Components/ui/button';
  import * as Table from '@/Components/ui/table';
  import { Link, router } from '@inertiajs/svelte';
  import { Plus, Pencil, Pause, Play } from 'lucide-svelte';
  import TourTriggerGlyph from '@/Components/kit/Walkthrough/TourTriggerGlyph.svelte';
  import XiamNpcDialog from '@/Components/kit/Walkthrough/XiamNpcDialog.svelte';
  import { resolveSetupCyclesGuide } from '@/lib/walkthrough/tours/setup-cycles';

  let { cycles = [], application_calendar = null, opening_alerts_visible = false } = $props();

  let viewMode = $state('responsive');
  const hasActive = $derived((cycles ?? []).some((ay) => ay.is_active));
  let guideOpen = $state(false);
  let pendingCycleId = $state(null);
  const guideDefinition = $derived(resolveSetupCyclesGuide({
    cycleCount: cycles.length,
    activeCycleCount: cycles.filter((cycle) => cycle.is_active).length,
  }));

  function setCycleActive(ay) {
    if (pendingCycleId !== null) return;
    pendingCycleId = ay.id;
    const action = ay.is_active ? 'deactivate' : 'activate';
    router.post(`/setup/cycles/${ay.id}/${action}`, {}, {
      onFinish: () => {
        pendingCycleId = null;
      },
    });
  }

  const breadcrumbs = [
    { label: 'Setup', href: '/setup' },
    { label: 'Academic Years' },
  ];
</script>

<svelte:head><title>Academic Years · Setup</title></svelte:head>

<StaffLayout {breadcrumbs}>
  <div
    class="min-w-0 space-y-6 p-4 sm:p-6"
    data-xiam-surface="page:Setup/Cycles"
    data-walkthrough-blocker={pendingCycleId !== null ? 'true' : 'false'}
  >
      <PageHeaderBar
        description="Manage institutional academic years and semesters, configure application windows, and set the active admissions cycle."
      >
        {#snippet title()}
          <div class="flex items-center gap-2">
            <h1 id="setup-cycles-overview" class="text-foreground text-2xl font-semibold tracking-tight sm:text-3xl">Academic Years</h1>
            <TourTriggerGlyph tourKey={guideDefinition.id} revision={guideDefinition.revision} location="beside the page heading" onclick={() => (guideOpen = true)} />
          </div>
        {/snippet}
      {#snippet actions()}
        <div data-tour="setup-cycles-actions" data-tour-spotlight>
          <Link href="/setup/cycles/create">
            <Button class="min-h-10 gap-2">
              <Plus class="size-4" />
              Add academic year
            </Button>
          </Link>
        </div>
      {/snippet}
    </PageHeaderBar>
    <XiamNpcDialog tourKey={guideDefinition.id} pageKey="page:Setup/Cycles" definition={guideDefinition} bind:open={guideOpen} />

    {#if !hasActive}
      <div
        class="rounded-md border border-amber-500/50 bg-amber-500/10 px-4 py-3 text-sm text-foreground"
      >
        No academic year is currently active. Applications stay closed until one is activated.
      </div>
    {/if}

    <div data-tour="setup-cycles-list" data-tour-spotlight>
      <SwitchableListView bind:viewMode overflow="auto">
      {#snippet table()}
        <Table.Root class="w-full min-w-[640px] text-sm">
          <Table.Header class="bg-muted/40 border-b border-border">
            <Table.Row class="border-b border-border/40 hover:bg-muted/30 transition-colors">
              <Table.Head>Academic year</Table.Head>
              <Table.Head>Application window</Table.Head>
              <Table.Head>Status</Table.Head>
              <Table.Head class="pr-6 text-right">Actions</Table.Head>
            </Table.Row>
          </Table.Header>
          <Table.Body>
            {#each cycles as ay (ay.id)}
              <Table.Row class="border-b border-border/40 hover:bg-muted/30 transition-colors {ay.is_active ? '' : 'text-muted-foreground/70'}">
                <Table.Cell class="font-semibold tracking-tight">{ay.label}</Table.Cell>
                <Table.Cell class="text-muted-foreground">{ay.application_window}</Table.Cell>
                <Table.Cell>
                  <Badge variant={ay.is_active ? 'default' : 'secondary'}>
                    {ay.is_active ? 'Active' : 'Inactive'}
                  </Badge>
                </Table.Cell>
                <Table.Cell class="pr-6 text-right" data-action-cell>
                  <EntityRowActions
                    primaryAction={{
                      label: 'Edit',
                      href: `/setup/cycles/${ay.id}/edit`,
                      icon: Pencil,
                      variant: 'outline',
                    }}
                    overflowItems={[
                      {
                        label: ay.is_active ? 'Deactivate' : 'Activate',
                        icon: ay.is_active ? Pause : Play,
                        disabled: pendingCycleId !== null,
                        onclick: () => setCycleActive(ay),
                      },
                    ]}
                    dense={true}
                  />
                </Table.Cell>
              </Table.Row>
            {:else}
              <Table.Row>
                <Table.Cell colspan={4} class="py-12 text-center text-muted-foreground">
                  No academic years yet.
                </Table.Cell>
              </Table.Row>
            {/each}
          </Table.Body>
        </Table.Root>
      {/snippet}

      {#snippet cards()}
        {#if cycles.length > 0}
          <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3" role="list">
            {#each cycles as ay (ay.id)}
              <li
                class="flex min-w-0 flex-col gap-3 rounded-xl border border-border bg-card p-4 {ay.is_active
                  ? 'shadow-sm'
                  : 'opacity-70'}"
              >
                <div class="flex items-start justify-between gap-2">
                  <div class="min-w-0">
                    <p class="truncate font-semibold tracking-tight">{ay.label}</p>
                    <p class="text-sm text-muted-foreground">{ay.application_window}</p>
                  </div>
                  <Badge variant={ay.is_active ? 'default' : 'secondary'} class="shrink-0">
                    {ay.is_active ? 'Active' : 'Inactive'}
                  </Badge>
                </div>
                <div class="mt-auto flex gap-2 pt-2">
                  <Link href={`/setup/cycles/${ay.id}/edit`} class="flex-1">
                    <Button variant="outline" size="sm" class="min-h-10 w-full font-semibold">
                      <Pencil class="mr-1.5 size-3.5" />
                      Edit
                    </Button>
                  </Link>
                  <Button
                    variant="outline"
                    size="sm"
                    class="min-h-10 flex-1 font-semibold"
                    disabled={pendingCycleId !== null}
                    onclick={() => setCycleActive(ay)}
                  >
                    {#if ay.is_active}
                      <Pause class="mr-1.5 size-3.5" />
                      Deactivate
                    {:else}
                      <Play class="mr-1.5 size-3.5" />
                      Activate
                    {/if}
                  </Button>
                </div>
              </li>
            {/each}
          </ul>
        {:else}
          <p class="py-12 text-center text-muted-foreground">No academic years yet.</p>
        {/if}
      {/snippet}
    </SwitchableListView>
    </div>
    <div data-tour="setup-cycles-calendar" data-tour-spotlight>
      <AcademicCycleCalendar calendar={application_calendar} {opening_alerts_visible} />
    </div>
  </div>
</StaffLayout>
