<script>
  import { groupSessionsByDate, resolveInitialSelectedDate, groupSessionsByTime } from '@/lib/exam-session-calendar.js';
  import SessionMonthCalendar from './SessionMonthCalendar.svelte';
  import ExamSessionTile from './ExamSessionTile.svelte';
  import { Calendar, Inbox, ArrowLeft } from 'lucide-svelte';

  /**
   * @type {{
   *   sessions: Array<any>,
   *   selectedDate?: string|null,
   *   onSelectDate?: (date: string) => void,
   *   dateForSession?: (session: any) => string|null,
   *   startTimeForSession?: (session: any) => string|null,
   *   startOnly?: boolean,
   *   sessionSnippet?: any,
   *   selectable?: boolean,
   *   selectedSessionIds?: Array<number|string>,
   *   onToggleSession?: (session: any) => void,
   *   actionSnippet?: any,
   *   isPreview?: boolean,
   *   rowErrors?: Record<string, string> | ((session: any, index: number) => string|null),
   *   hrefForSession?: (session: any) => string|null,
   *   sessionLinkLabel?: string,
   *   sessionLinkSize?: string|null,
   *   onSessionNavigate?: (event: any) => void,
   *   statusLabelForSession?: (session: any) => string|null,
   *   statusVariantForSession?: (session: any) => string|null,
   * }}
   */
  let {
    sessions = [],
    selectedDate = $bindable(null),
    onSelectDate = null,
    dateForSession = null,
    startTimeForSession = null,
    startOnly = false,
    sessionSnippet = null,
    selectable = false,
    selectedSessionIds = [],
    onToggleSession = null,
    actionSnippet = null,
    isPreview = false,
    rowErrors = null,
    hrefForSession = null,
    sessionLinkLabel = 'View Session',
    sessionLinkSize = null,
    onSessionNavigate = null,
    statusLabelForSession = null,
    statusVariantForSession = null,
  } = $props();

  let hasUserSelectedDate = $state(false);
  let mobileShowsSessions = $state(false);
  let selectedRowsSignature = $state(null);
  const dateGroups = $derived(groupSessionsByDate(sessions, dateForSession ?? undefined, startTimeForSession));
  const rowsSignature = $derived(dateGroups.map((group) => `${group.date}:${group.sessions.map((session) => session.id ?? session.code ?? session.key ?? '').join(',')}`).join('|'));
  const fallbackDate = $derived(dateGroups.find((group) => group.date !== 'undated')?.date ?? getLocalDateString(new Date()));
  const activeDate = $derived(
    hasUserSelectedDate && selectedDate && selectedRowsSignature === rowsSignature
      ? selectedDate
      : resolveInitialSelectedDate(dateGroups, selectedDate) ?? fallbackDate
  );
  const activeGroup = $derived(dateGroups.find((group) => group.date === activeDate) ?? null);
  let visibleMonth = $state(activeDate && activeDate !== 'undated' ? activeDate.slice(0, 7) : fallbackDate.slice(0, 7));
  const timeGroups = $derived(groupSessionsByTime(activeGroup?.sessions ?? [], { startOnly, startTimeForSession }));

  $effect(() => {
    if ((!hasUserSelectedDate || selectedRowsSignature !== rowsSignature) && activeDate && activeDate !== 'undated') {
      visibleMonth = activeDate.slice(0, 7);
    }
  });

  function selectDate(date) {
    selectedDate = date;
    hasUserSelectedDate = true;
    selectedRowsSignature = rowsSignature;
    mobileShowsSessions = true;
    if (date !== 'undated') {
      visibleMonth = date.slice(0, 7);
    }
    onSelectDate?.(date);
  }

  function getLocalDateString(date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
  }

  function changeMonth(month) {
    visibleMonth = month;
  }

  function getError(session, index) {
    if (!rowErrors) return null;
    const effectiveIdx = session.source_index ?? index;
    if (typeof rowErrors === 'function') return rowErrors(session, effectiveIdx);
    return rowErrors[session.id] ?? rowErrors[session.code] ?? rowErrors[`sessions.${effectiveIdx}.schedule`] ?? null;
  }
</script>

<div class={isPreview ? 'grid gap-4' : 'grid gap-4 lg:grid-cols-[minmax(18rem,1fr)_minmax(0,1.35fr)]'}>
  <section class:hidden={mobileShowsSessions} class="lg:block" aria-label="Exam Session Month Calendar">
    <SessionMonthCalendar groups={dateGroups} selectedDate={activeDate} month={visibleMonth} onSelectDate={selectDate} onMonthChange={changeMonth} />
  </section>

  <section class:hidden={!mobileShowsSessions} class="min-w-0 space-y-4 lg:block" aria-label="Selected date sessions">
    <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-border px-3 text-sm font-medium lg:hidden focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" onclick={() => { mobileShowsSessions = false; }}><ArrowLeft class="size-4" />Back to month</button>
    {#if activeDate}
      <div class="flex items-center gap-2">
        <Calendar class="size-4 shrink-0 text-primary" />
        <h3 class="text-sm font-bold text-foreground">{activeGroup?.label ?? new Date(`${activeDate}T12:00:00`).toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' })}</h3>
        <span class="text-xs text-muted-foreground">({activeGroup?.sessionCount ?? 0} {activeGroup?.sessionCount === 1 ? 'session' : 'sessions'})</span>
      </div>
      {#if !activeGroup || activeGroup.sessions.length === 0}
        <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-border p-8 text-center text-muted-foreground">
          <Inbox class="mb-2 size-8 text-muted-foreground/60" />
          <p class="text-sm font-medium">No sessions scheduled for this date</p>
        </div>
      {:else}
        <div class="space-y-4">
          {#each timeGroups as timeGroup (timeGroup.key)}
            <section class="space-y-2" aria-label={timeGroup.label}>
              <h4 class="text-xs font-semibold text-muted-foreground">{timeGroup.label}</h4>
              <div class={isPreview ? 'grid gap-3.5' : 'grid grid-cols-1 gap-3.5 sm:grid-cols-2'} style={isPreview ? 'grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr));' : undefined}>
                {#each timeGroup.sessions as session, idx (session.id ?? session.key ?? session.code ?? idx)}
                  {@const isChecked = selectedSessionIds.includes(session.id)}
                  {@const err = getError(session, idx)}
                  {#if sessionSnippet}
                    {@render sessionSnippet({ session })}
                  {:else}
                    <ExamSessionTile {session} {selectable} selected={isChecked} onToggle={onToggleSession} {actionSnippet} {isPreview} error={err} sessionHref={hrefForSession ? hrefForSession(session) : null} {sessionLinkLabel} {sessionLinkSize} {onSessionNavigate} statusLabel={statusLabelForSession ? statusLabelForSession(session) : null} statusVariant={statusVariantForSession ? statusVariantForSession(session) : null} />
                  {/if}
                {/each}
              </div>
            </section>
          {/each}
        </div>
      {/if}
    {/if}
  </section>
</div>
