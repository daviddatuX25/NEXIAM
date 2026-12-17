<script>
  import { useForm, Link } from '@inertiajs/svelte';
  import StaffLayout from '@/Pages/Staff/StaffLayout.svelte';
  import PageHeaderBar from '@/Components/kit/PageHeaderBar.svelte';
  import { Button } from '@/Components/ui/button';
  import { Input } from '@/Components/ui/input';
  import { Label } from '@/Components/ui/label';
  import * as Table from '@/Components/ui/table';
  import ExamSessionCalendar from '@/Components/Examination/ExamSessionCalendar.svelte';
  import ExamSessionViewToggle from '@/Components/Examination/ExamSessionViewToggle.svelte';
  import { Plus, Trash2, AlertCircle } from 'lucide-svelte';
  import { buildExamSessionBatch } from '@/lib/exam-session-batch.js';
  import { formatDate } from '@/lib/date-utils.js';

  let {
    cycles = [],
    rooms = [],
    test_kits = [],
    default_cycle_id = null,
    cycle_exam_notification_policy = null,
    session_code_suggestions = {},
  } = $props();

  const currentDate = new Date();
  const tomorrowDate = new Date(currentDate.getFullYear(), currentDate.getMonth(), currentDate.getDate() + 1);
  const tomorrow = `${tomorrowDate.getFullYear()}-${String(tomorrowDate.getMonth() + 1).padStart(2, '0')}-${String(tomorrowDate.getDate()).padStart(2, '0')}`;
  const initialCycleId =
    default_cycle_id && cycles.some((cycle) => String(cycle.id) === String(default_cycle_id))
      ? String(default_cycle_id)
      : '';
  const initialBaseCode = session_code_suggestions[initialCycleId] ?? 'Batch-01';

  const defaultKitId =
    test_kits.find((kit) => kit.status === 'active')?.id ??
    test_kits[0]?.id ??
    '';

  function roomLabel(room) {
    if (!room) return 'Room TBD';
    return String(room.label ?? room.name ?? `Room ${room.id}`)
      .replace(/\s+\(cap\.\s*[^)]+\)\s*$/i, '');
  }

  const form = useForm({
    academic_cycle_id: initialCycleId,
    test_kit_version_id: defaultKitId ? String(defaultKitId) : '',
    auto_assign_enabled: true,
    seating_mode: 'simple_capacity',
    use_cycle_notification_defaults: true,
    notification_policy: cycle_exam_notification_policy ?? {
      publication_email_enabled: true,
      reminder_email_enabled: true,
      reminder_offsets_minutes: [1440],
    },
    start_date: tomorrow,
    end_date: tomorrow,
    base_code: initialBaseCode,
    code_prefix: '',
  });


  let roomStrategy = $state('dedicated_rooms');

  // Strategy A state: Single room for multiple sequential batches
  let singleRoomId = $state(rooms[0]?.id ?? '');
  let singleRoomBatches = $state([
    { id: 'sb-1', start_time: '08:00', end_time: '09:30' },
    { id: 'sb-2', start_time: '10:00', end_time: '11:30' },
    { id: 'sb-3', start_time: '13:00', end_time: '14:30' },
  ]);

  // Strategy B state: Dedicated room per batch
  let dedicatedBatches = $state([
    { id: 'db-1', start_time: '08:00', end_time: '09:30', room_id: rooms[0]?.id ?? '' },
    { id: 'db-2', start_time: '10:00', end_time: '11:30', room_id: rooms[1]?.id ?? rooms[0]?.id ?? '' },
  ]);

  // Strategy C state: Parallel across rooms
  let parallelTimeWindows = $state([
    { id: 'pw-1', start_time: '08:00', end_time: '09:30' },
  ]);
  let parallelRoomIds = $state(rooms.slice(0, 3).map((r) => r.id));

  // Preview display toggle: 'table' (default) | 'calendar'
  let previewView = $state('table');
  let selectedPreviewDate = $state(form.start_date);

  // Keep the selected year's suggested sequence seed separate from the optional prefix.
  $effect(() => {
    form.base_code = session_code_suggestions[form.academic_cycle_id] ?? '';
  });

  function clearGenerationErrors() {
    form.clearErrors();
  }

  // Batch row manipulation
  function addSingleRoomBatch() {
    clearGenerationErrors();
    singleRoomBatches = [
      ...singleRoomBatches,
      { id: `sb-${Date.now()}`, start_time: '15:00', end_time: '16:30' },
    ];
  }

  function removeSingleRoomBatch(index) {
    if (singleRoomBatches.length <= 1) return;
    clearGenerationErrors();
    singleRoomBatches = singleRoomBatches.filter((_, idx) => idx !== index);
  }

  function addDedicatedBatch() {
    clearGenerationErrors();
    dedicatedBatches = [
      ...dedicatedBatches,
      {
        id: `db-${Date.now()}`,
        start_time: '13:00',
        end_time: '14:30',
        room_id: rooms[0]?.id ?? '',
      },
    ];
  }

  function removeDedicatedBatch(index) {
    if (dedicatedBatches.length <= 1) return;
    clearGenerationErrors();
    dedicatedBatches = dedicatedBatches.filter((_, idx) => idx !== index);
  }

  function addParallelTimeWindow() {
    clearGenerationErrors();
    parallelTimeWindows = [
      ...parallelTimeWindows,
      { id: `pw-${Date.now()}`, start_time: '10:00', end_time: '11:30' },
    ];
  }

  function removeParallelTimeWindow(index) {
    if (parallelTimeWindows.length <= 1) return;
    clearGenerationErrors();
    parallelTimeWindows = parallelTimeWindows.filter((_, idx) => idx !== index);
  }

  function toggleParallelRoom(roomId) {
    clearGenerationErrors();
    if (parallelRoomIds.includes(roomId)) {
      parallelRoomIds = parallelRoomIds.filter((id) => id !== roomId);
    } else {
      parallelRoomIds = [...parallelRoomIds, roomId];
    }
  }

  const batchPlan = $derived.by(() => buildExamSessionBatch({
    startDate: form.start_date,
    endDate: form.end_date,
    baseCode: form.base_code,
    codePrefix: form.code_prefix,
    roomStrategy,
    rooms,
    singleRoomId,
    singleRoomBatches,
    dedicatedBatches,
    parallelRoomIds,
    parallelTimeWindows,
    seatingMode: form.seating_mode,
  }));
  const generatedSessions = $derived(batchPlan.sessions);
  const totalPlannedSessions = $derived(batchPlan.totalSessionCount);
  const totalPlannedCapacity = $derived(batchPlan.totalPlannedCapacity);
  const hasMissingRoom = $derived(
    generatedSessions.some((session) => !Number.isInteger(session.room_id) || session.room_id <= 0),
  );
  const canCreateBatch = $derived(
    generatedSessions.length > 0 &&
      Boolean(form.academic_cycle_id) &&
      batchPlan.rangeError === null &&
      !batchPlan.overLimit &&
      !hasMissingRoom,
  );
  function rowError(index) {
    if (index === null || index === undefined) return null;
    const fields = [
      'schedule',
      'code',
      'room_id',
      'starts_at',
      'effective_end_at',
      'seating_arrangement_id',
    ];
    for (const field of fields) {
      const err = form.errors[`sessions.${index}.${field}`];
      if (err) return err;
    }
    return null;
  }
  function submit(event) {
    event.preventDefault();
    if (!canCreateBatch) return;

    form.transform(() => ({
      academic_cycle_id: Number(form.academic_cycle_id),
      test_kit_version_id: form.test_kit_version_id ? Number(form.test_kit_version_id) : null,
      auto_assign_enabled: Boolean(form.auto_assign_enabled),
      seating_mode: form.seating_mode,
      notification_policy: form.use_cycle_notification_defaults ? null : form.notification_policy,
      sessions: generatedSessions.map((s) => ({
        code: s.code,
        room_id: s.room_id,
        starts_at: s.starts_at,
        effective_end_at: s.effective_end_at,
        seating_arrangement_id: s.seating_arrangement_id,
      })),
    })).post('/exams/sessions/batch', {
      preserveScroll: true,
      onFinish: () => form.transform((data) => data),
    });
  }

  const breadcrumbs = [
    { label: 'Exam Scheduling', href: '/exams/sessions' },
    { label: 'Bulk Create' },
  ];
</script>

<svelte:head>
  <title>Bulk Create Exam Sessions</title>
</svelte:head>

<StaffLayout {breadcrumbs}>
  <div class="min-w-0 space-y-6 p-4 sm:p-6" data-xiam-surface="exam-session-bulk-create">
    <PageHeaderBar
      title="Bulk Create Exam Sessions"
      description="Configure a batch, then review the generated session preview before creating it."
      tourKey="exam-session-bulk-create"
    />

    {#if form.errors.schedule || form.errors.sessions}
      <div class="rounded-xl border border-destructive/40 bg-destructive/10 p-4 text-xs text-destructive space-y-1">
        <div class="flex items-center gap-1.5 font-bold">
          <AlertCircle class="size-4" />
          <span>Batch Generation Conflict</span>
        </div>
        <p>{form.errors.schedule || form.errors.sessions}</p>
      </div>
    {/if}

    <form onsubmit={submit} class="space-y-6">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Column: Settings & Room Strategy (7 cols) -->
        <div class="lg:col-span-7 space-y-6">
          <fieldset disabled={form.processing} class="contents">
          <!-- 1. Shared Baseline Settings -->
          <div class="rounded-xl border border-border bg-card p-5 space-y-4" data-tour="exam-bulk-baseline" data-tour-spotlight>
            <h2 class="text-sm font-bold uppercase tracking-wider text-muted-foreground flex items-center gap-2">
              <span class="flex size-5 items-center justify-center rounded-full bg-primary/10 text-primary text-xs font-bold">1</span>
              Shared Baseline Settings
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div class="space-y-1.5">
                <Label for="academic_cycle_id" class="text-xs font-semibold">Academic Year</Label>
                <select
                  id="academic_cycle_id"
                  bind:value={form.academic_cycle_id}
                  onchange={clearGenerationErrors}
                  class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                >
                  <option value="">Select academic year…</option>
                  {#each cycles as cycle (cycle.id)}
                    <option value={String(cycle.id)}>{cycle.label}</option>
                  {/each}
                </select>
                {#if form.errors.academic_cycle_id}
                  <p class="text-xs text-destructive">{form.errors.academic_cycle_id}</p>
                {/if}
              </div>

              <div class="space-y-1.5">
                <span class="text-xs font-semibold text-foreground">Exam Date Range</span>
                <div class="grid grid-cols-2 gap-2">
                  <div class="min-w-0 space-y-1">
                    <Label for="start_date" class="text-[11px] text-muted-foreground">From</Label>
                    <Input type="date" id="start_date" bind:value={form.start_date} oninput={clearGenerationErrors} class="h-9 min-w-0 text-sm" />
                  </div>
                  <div class="min-w-0 space-y-1">
                    <Label for="end_date" class="text-[11px] text-muted-foreground">Through</Label>
                    <Input type="date" id="end_date" min={form.start_date} bind:value={form.end_date} oninput={clearGenerationErrors} class="h-9 min-w-0 text-sm" />
                  </div>
                </div>
                <p class="text-[11px] text-muted-foreground">Each configured room/time row repeats on every date. Both endpoints are included; weekends are included too.</p>
                {#if batchPlan.rangeError}
                  <p class="text-xs text-destructive" role="alert">{batchPlan.rangeError}</p>
                {/if}
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div class="space-y-1.5">
                <Label for="code_prefix" class="text-xs font-semibold">Optional Session Code Prefix</Label>
                <Input
                  id="code_prefix"
                  bind:value={form.code_prefix}
                  oninput={clearGenerationErrors}
                  placeholder="Leave blank to use Batch-##"
                  class="h-9 font-mono text-sm uppercase"
                />
                <p class="text-[11px] text-muted-foreground">The selected Academic Year suggestion supplies the Batch-## sequence. A custom prefix is prepended to each complete code.</p>
              </div>

              <div class="space-y-1.5">
                <Label for="test_kit_version_id" class="text-xs font-semibold">Test Kit Bundle</Label>
                <select
                  id="test_kit_version_id"
                  bind:value={form.test_kit_version_id}
                  onchange={clearGenerationErrors}
                  class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                >
                  <option value="">Select test kit bundle…</option>
                  {#each test_kits as kit (kit.id)}
                    <option value={String(kit.id)}>{kit.label} · {kit.status}</option>
                  {/each}
                </select>
              </div>
            </div>

            <div class="pt-2 border-t border-border/50 flex flex-wrap items-center justify-between gap-4">
              <label class="flex items-center gap-2 cursor-pointer text-xs font-medium">
                <input
                  type="checkbox"
                  bind:checked={form.auto_assign_enabled}
                  onchange={clearGenerationErrors}
                  class="size-4 rounded accent-primary border-border cursor-pointer"
                />
                <div>
                  <span class="font-semibold text-foreground">Auto-Assign Incoming Applicants</span>
                  <p class="text-[11px] text-muted-foreground">Automatically seat qualified examinees upon schedule publish.</p>
                </div>
              </label>

              <div class="flex items-center gap-2 text-xs">
                <span class="font-medium text-muted-foreground">Seating Mode:</span>
                <span class="font-semibold text-foreground">Simple Capacity</span>
              </div>
            </div>
          </div>

          <!-- 2. Room Assignment & Propagation Strategy -->
          <div class="rounded-xl border border-border bg-card p-5 space-y-4" data-tour="exam-bulk-strategy" data-tour-spotlight>
            <h2 class="text-sm font-bold uppercase tracking-wider text-muted-foreground flex items-center gap-2">
              <span class="flex size-5 items-center justify-center rounded-full bg-primary/10 text-primary text-xs font-bold">2</span>
              Room Assignment & Propagation
            </h2>

            <!-- Strategy Radio Selector -->
            <div class="space-y-2">
              <Label class="text-xs font-semibold text-foreground">Select Room Strategy</Label>
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs font-medium">
                <label class="flex flex-col p-3 rounded-lg border cursor-pointer transition-colors {roomStrategy === 'single_room' ? 'border-primary bg-primary/5 text-foreground' : 'border-border bg-muted/20 text-muted-foreground hover:bg-muted/40'}">
                  <div class="flex items-center gap-2 mb-1">
                    <input type="radio" bind:group={roomStrategy} value="single_room" onchange={clearGenerationErrors} class="accent-primary" />
                    <span class="font-bold">Targeted Room</span>
                  </div>
                  <span class="text-[11px] text-muted-foreground">1 venue shared across multiple sequential time slots.</span>
                </label>

                <label class="flex flex-col p-3 rounded-lg border cursor-pointer transition-colors {roomStrategy === 'dedicated_rooms' ? 'border-primary bg-primary/5 text-foreground' : 'border-border bg-muted/20 text-muted-foreground hover:bg-muted/40'}">
                  <div class="flex items-center gap-2 mb-1">
                    <input type="radio" bind:group={roomStrategy} value="dedicated_rooms" onchange={clearGenerationErrors} class="accent-primary" />
                    <span class="font-bold">Dedicated per Batch</span>
                  </div>
                  <span class="text-[11px] text-muted-foreground">Each time batch has its own designated venue room.</span>
                </label>

                <label class="flex flex-col p-3 rounded-lg border cursor-pointer transition-colors {roomStrategy === 'parallel_rooms' ? 'border-primary bg-primary/5 text-foreground' : 'border-border bg-muted/20 text-muted-foreground hover:bg-muted/40'}">
                  <div class="flex items-center gap-2 mb-1">
                    <input type="radio" bind:group={roomStrategy} value="parallel_rooms" onchange={clearGenerationErrors} class="accent-primary" />
                    <span class="font-bold">Parallel Rooms</span>
                  </div>
                  <span class="text-[11px] text-muted-foreground">Each time window is held simultaneously across all selected rooms.</span>
                </label>
              </div>
            </div>

            <!-- Strategy A: Single Room (Shared) -->
            {#if roomStrategy === 'single_room'}
              <div class="space-y-4 pt-2 border-t border-border/50">
                <div class="space-y-1.5">
                  <Label for="single_room" class="text-xs font-semibold">Shared Venue Room</Label>
                  <select
                    id="single_room"
                    bind:value={singleRoomId}
                    onchange={clearGenerationErrors}
                    class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                  >
                    {#each rooms as room (room.id)}
                      <option value={room.id}>{roomLabel(room)}{room.capacity ? ` · capacity ${room.capacity}` : ''}</option>
                    {/each}
                  </select>
                </div>

                <div class="space-y-2">
                  <div class="flex items-center justify-between">
                    <Label class="text-xs font-semibold">Daily Time Batches ({singleRoomBatches.length})</Label>
                    <Button type="button" variant="outline" size="sm" class="h-7 text-xs gap-1" onclick={addSingleRoomBatch}>
                      <Plus class="size-3" />
                      <span>Add Slot</span>
                    </Button>
                  </div>

                  <div class="space-y-2">
                    {#each singleRoomBatches as batch, index (batch.id)}
                      <div class="flex items-center gap-2 p-2.5 rounded-lg border border-border bg-muted/20 text-xs">
                        <span class="font-bold font-mono text-muted-foreground w-16">Batch {index + 1}</span>
                        <div class="flex items-center gap-2 flex-1">
                          <Input type="time" bind:value={batch.start_time} oninput={clearGenerationErrors} class="h-8 text-xs font-mono" />
                          <span class="text-muted-foreground">to</span>
                          <Input type="time" bind:value={batch.end_time} oninput={clearGenerationErrors} class="h-8 text-xs font-mono" />
                        </div>
                        {#if singleRoomBatches.length > 1}
                          <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="size-8 p-0 text-muted-foreground hover:text-destructive"
                            onclick={() => removeSingleRoomBatch(index)}
                          >
                            <Trash2 class="size-3.5" />
                          </Button>
                        {/if}
                      </div>
                    {/each}
                  </div>
                </div>
              </div>
            {/if}

            <!-- Strategy B: Dedicated Room per Batch -->
            {#if roomStrategy === 'dedicated_rooms'}
              <div class="space-y-4 pt-2 border-t border-border/50">
                <div class="flex items-center justify-between">
                  <Label class="text-xs font-semibold">Dedicated Batches & Venues ({dedicatedBatches.length})</Label>
                  <Button type="button" variant="outline" size="sm" class="h-7 text-xs gap-1" onclick={addDedicatedBatch}>
                    <Plus class="size-3" />
                    <span>Add Batch</span>
                  </Button>
                </div>

                <div class="space-y-2.5">
                  {#each dedicatedBatches as batch, index (batch.id)}
                    <div class="p-3 rounded-lg border border-border bg-muted/20 space-y-2 text-xs">
                      <div class="flex items-center justify-between">
                        <span class="font-bold font-mono text-foreground">Batch {index + 1}</span>
                        {#if dedicatedBatches.length > 1}
                          <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="h-6 px-2 text-muted-foreground hover:text-destructive text-[11px]"
                            onclick={() => removeDedicatedBatch(index)}
                          >
                            Remove
                          </Button>
                        {/if}
                      </div>

                      <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <div class="flex items-center gap-1.5">
                          <Input type="time" bind:value={batch.start_time} oninput={clearGenerationErrors} class="h-8 text-xs font-mono" />
                          <span class="text-muted-foreground">–</span>
                          <Input type="time" bind:value={batch.end_time} oninput={clearGenerationErrors} class="h-8 text-xs font-mono" />
                        </div>

                        <select
                          bind:value={batch.room_id}
                          onchange={clearGenerationErrors}
                          class="flex h-8 w-full rounded-md border border-input bg-background px-2 py-1 text-xs shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        >
                          {#each rooms as room (room.id)}
                            <option value={room.id}>{roomLabel(room)}{room.capacity ? ` · capacity ${room.capacity}` : ''}</option>
                          {/each}
                        </select>
                      </div>
                    </div>
                  {/each}
                </div>
              </div>
            {/if}

            <!-- Strategy C: Parallel Across Rooms -->
            {#if roomStrategy === 'parallel_rooms'}
              <div class="space-y-4 pt-2 border-t border-border/50">
                <div class="space-y-2">
                  <div class="flex items-center justify-between">
                    <Label class="text-xs font-semibold">Parallel Time Windows ({parallelTimeWindows.length})</Label>
                    <Button type="button" variant="outline" size="sm" class="h-7 text-xs gap-1" onclick={addParallelTimeWindow}>
                      <Plus class="size-3" />
                      <span>Add Window</span>
                    </Button>
                  </div>
                  {#each parallelTimeWindows as window, index (window.id)}
                    <div class="flex items-center gap-2">
                      <Label for="parallel-window-start-{window.id}" class="sr-only">Window {index + 1} start time</Label>
                      <Input id="parallel-window-start-{window.id}" type="time" bind:value={window.start_time} oninput={clearGenerationErrors} class="h-9 max-w-36 text-xs font-mono" />
                      <span class="text-muted-foreground text-xs font-medium">to</span>
                      <Label for="parallel-window-end-{window.id}" class="sr-only">Window {index + 1} end time</Label>
                      <Input id="parallel-window-end-{window.id}" type="time" bind:value={window.end_time} oninput={clearGenerationErrors} class="h-9 max-w-36 text-xs font-mono" />
                      {#if parallelTimeWindows.length > 1}
                        <Button
                          type="button"
                          variant="ghost"
                          size="sm"
                          class="size-8 p-0 text-muted-foreground hover:text-destructive"
                          aria-label="Remove window {index + 1}"
                          onclick={() => removeParallelTimeWindow(index)}
                        >
                          <Trash2 class="size-3.5" />
                        </Button>
                      {/if}
                    </div>
                  {/each}
                </div>

                <div class="space-y-2">
                  <Label class="text-xs font-semibold">Select Venue Rooms ({parallelRoomIds.length} selected)</Label>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    {#each rooms as room (room.id)}
                      {@const isChecked = parallelRoomIds.includes(room.id)}
                      <label class="flex items-center gap-2.5 p-2.5 rounded-lg border cursor-pointer transition-colors {isChecked ? 'border-primary/60 bg-primary/5 text-foreground' : 'border-border bg-muted/20 text-muted-foreground hover:bg-muted/40'}">
                        <input
                          type="checkbox"
                          checked={isChecked}
                          onchange={() => toggleParallelRoom(room.id)}
                          class="size-4 rounded accent-primary border-border cursor-pointer shrink-0"
                        />
                        <div class="min-w-0 flex-1 truncate text-xs">
                          <span class="font-semibold block truncate text-foreground">{roomLabel(room)}</span>
                          <span class="text-[11px] text-muted-foreground">{room.capacity ? `${room.capacity} seats` : ''}</span>
                        </div>
                      </label>
                    {/each}
                  </div>
                </div>
              </div>
            {/if}
          </div>

          </fieldset>
          <!-- Bottom Action Buttons -->
          <div class="flex flex-wrap items-center gap-2 pt-2" data-tour="exam-bulk-submit" data-tour-spotlight>
            <Button
              type="submit"
              class="min-h-11 px-5 font-semibold"
              disabled={form.processing || !canCreateBatch}
            >
              {form.processing ? 'Creating Sessions…' : `Create ${totalPlannedSessions} Exam Sessions`}
            </Button>
            <Link href="/exams/sessions">
              <Button type="button" variant="outline" class="min-h-11">
                Cancel
              </Button>
            </Link>
          </div>
        </div>

        <!-- Right Column: Live Preview Card -->
        <div class="min-w-0 space-y-4 sticky top-20 lg:col-span-5">
          <div class="min-w-0 rounded-xl border border-border bg-card p-5 space-y-4 shadow-sm" data-tour="exam-bulk-preview" data-tour-spotlight>
            <!-- Header with View Switcher -->
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-border/60">
              <div class="min-w-0">
                <h3 class="text-sm font-bold text-foreground">Live Generation Preview</h3>
                <p class="text-xs text-muted-foreground mt-0.5">
                  <span class="font-semibold text-foreground">{totalPlannedSessions}</span> sessions planned
                  {#if totalPlannedCapacity === null}
                    · Capacity pending
                  {:else}
                    · {totalPlannedCapacity} cumulative candidate capacity
                  {/if}
                </p>
              </div>

              <ExamSessionViewToggle
                value={previewView}
                options={[
                  { value: 'table', label: 'Table' },
                  { value: 'calendar', label: 'Calendar' },
                ]}
                onchange={(m) => (previewView = m)}
              />
            </div>

            {#if batchPlan.overLimit}
              <div class="flex items-start gap-2 rounded-lg border border-amber-500/30 bg-amber-500/5 p-3 text-xs text-amber-900 dark:text-amber-200" role="alert">
                <AlertCircle class="mt-0.5 size-4 shrink-0" />
                <p>{totalPlannedSessions} sessions exceed the 50-session batch limit. Shorten the date range or reduce the daily sessions. The preview is capped at 50 and cannot be submitted.</p>
              </div>
            {:else if hasMissingRoom}
              <div class="flex items-start gap-2 rounded-lg border border-amber-500/30 bg-amber-500/5 p-3 text-xs text-amber-900 dark:text-amber-200" role="alert">
                <AlertCircle class="mt-0.5 size-4 shrink-0" />
                <p>Select a room for every generated session before creating the batch.</p>
              </div>
            {/if}


            <!-- Table View (Default Selected) -->
            {#if previewView === 'table'}
              <div class="space-y-3">
                <div class="max-h-[440px] overflow-auto rounded-lg border border-border/80">
                  <Table.Root class="w-full min-w-[460px] text-xs">
                    <Table.Header class="bg-muted/40 border-b border-border">
                      <Table.Row>
                        <Table.Head class="h-8 px-2.5 text-left font-semibold">Session</Table.Head>
                        <Table.Head class="h-8 px-2.5 text-left font-semibold">Date / Time</Table.Head>
                        <Table.Head class="h-8 px-2.5 text-left font-semibold">Room / Seating</Table.Head>
                        <Table.Head class="h-8 px-2.5 text-right font-semibold">Capacity</Table.Head>
                      </Table.Row>
                    </Table.Header>
                    <Table.Body class="divide-y divide-border/40">
                      {#each generatedSessions as s, idx (s.key)}
                        {@const err = rowError(s.source_index ?? idx)}
                        <Table.Row class="hover:bg-muted/30 {err ? 'bg-destructive/5' : ''}">
                          <Table.Cell class="px-2.5 py-2 font-mono font-bold text-foreground">
                            <span class="block truncate">{s.code}</span>
                            <span class="block font-sans text-[10px] font-medium text-muted-foreground">Draft · not saved</span>
                            {#if err}
                              <span class="block font-sans text-[10px] font-normal text-destructive">{err}</span>
                            {/if}
                          </Table.Cell>
                          <Table.Cell class="px-2.5 py-2 text-muted-foreground">
                            <span class="block whitespace-nowrap">{formatDate(s.date, 'short')}</span>
                            <span class="block whitespace-nowrap font-mono text-[11px]">{s.start_time}–{s.end_time}</span>
                          </Table.Cell>
                          <Table.Cell class="px-2.5 py-2 text-foreground">
                            <span class="block truncate">{s.room_name}</span>
                            <span class="block text-[10px] text-muted-foreground">{s.seating_mode === 'assigned_seating' ? 'Assigned seating' : 'Simple capacity'}</span>
                          </Table.Cell>
                          <Table.Cell class="px-2.5 py-2 text-right font-mono font-semibold text-foreground">{s.capacity ?? '—'}</Table.Cell>
                        </Table.Row>
                      {/each}
                    </Table.Body>
                  </Table.Root>
                </div>
              </div>
            {:else}
              <!-- Calendar View (Shared DateStrip + Session Tiles) -->
              <div class="space-y-3">
                <ExamSessionCalendar
                  sessions={generatedSessions}
                  bind:selectedDate={selectedPreviewDate}
                  isPreview={true}
                  rowErrors={(s, idx) => rowError(s.source_index ?? idx)}
                />
              </div>
            {/if}
          </div>
        </div>
      </div>
    </form>
  </div>
</StaffLayout>
