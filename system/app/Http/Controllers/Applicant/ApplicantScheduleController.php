<?php

namespace App\Http\Controllers\Applicant;

use App\Admission\Support\ApplicantScope;
use App\Examination\Actions\ChangeApplicantExamSlot;
use App\Examination\Actions\ReconcileOverdueExamSessions;
use App\Examination\Actions\ReserveExamSlot;
use App\Examination\Queries\ApplicantSlotCalendar;
use App\Examination\Support\PublishedExamInterval;
use App\Http\Controllers\Controller;
use App\Http\Requests\Examination\SwitchExamSlotRequest;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamAttendanceRecord;
use App\Models\Examination\ExamSession;
use App\Models\Reports\ReportTemplate;
use App\Reports\Services\IcatApplicationFormContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class ApplicantScheduleController extends Controller
{
    public function __construct(private readonly ApplicantSlotCalendar $calendar) {}

    public function show(Request $request): Response
    {
        $user = $request->user();
        $identityId = ApplicantScope::identityIdForUser($user);

        if ($identityId === null) {
            return $this->renderSchedule(
                pageState: 'denied',
                message: 'This account is not linked to an applicant identity.',
            );
        }

        $attempt = AdmissionAttempt::query()
            ->with(['identity:id,first_name,last_name,email', 'applicationWindow'])
            ->where('applicant_identity_id', $identityId)
            ->orderByDesc('id')
            ->first();

        if ($attempt === null) {
            return $this->renderSchedule(
                pageState: 'denied',
                message: 'No application found for this account.',
            );
        }

        $schedulingPolicy = [
            'requires_acceptance' => $attempt->requiresAcceptanceForExamScheduling(),
            'can_schedule_while_pending' => ! $attempt->requiresAcceptanceForExamScheduling(),
            'continuing_opt_in_sitting' => false,
        ];

        $attemptPayload = [
            'id' => $attempt->id,
            'reference_code' => $attempt->reference_code,
            'status' => $attempt->status,
            'academic_cycle_id' => $attempt->academic_cycle_id,
            'exam_eligible' => $attempt->isExamEligible(),
            'exam_scheduling_requires_acceptance' => $schedulingPolicy['requires_acceptance'],
        ];

        $application = $this->applicationPayload($attempt);

        $assignment = ExamAssignment::query()
            ->active()
            ->with([
                'examSession.room:id,institution_id,code,name,building_name,floor_level,directions_hint,photo_path,latitude,longitude',
                'examSession.currentLogisticsPlan',
                'examSession.currentMaterialSnapshot',
                'activeSeatAllocation.sessionSeat',
                'activeLogisticsSeatAllocation.seat',
                'attendanceRecord',
                'submissionRecord',
            ])
            ->where('admission_attempt_id', $attempt->id)
            ->latest('id')
            ->first();

        if ($assignment !== null && $assignment->examSession !== null) {
            $reconciledSession = app(ReconcileOverdueExamSessions::class)->reconcileSessionIfOverdue($assignment->examSession);
            if ($reconciledSession->status !== $assignment->examSession->status) {
                $assignment = $assignment->fresh([
                    'examSession.room:id,institution_id,code,name,building_name,floor_level,directions_hint,photo_path,latitude,longitude',
                    'examSession.currentLogisticsPlan',
                    'examSession.currentMaterialSnapshot',
                    'activeSeatAllocation.sessionSeat',
                    'activeLogisticsSeatAllocation.seat',
                    'attendanceRecord',
                    'submissionRecord',
                ]);
            }
            if ($assignment !== null && ! $assignment->isActive()) {
                $assignment = null;
            }
        }

        if ($assignment !== null && ! $attempt->canContinueExistingExamSitting($assignment)) {
            $assignment = null;
        }

        if ($assignment === null && ! $attempt->isExamEligible()) {
            return $this->renderSchedule(
                pageState: 'pending_acceptance',
                attempt: $attemptPayload,
                application: $application,
                message: 'Exam scheduling opens after your application is accepted.',
                schedulingPolicy: $schedulingPolicy,
            );
        }

        if ($assignment !== null) {
            $session = $assignment->examSession;
            $published = in_array($session?->status, [
                ExamSession::STATUS_PUBLISHED,
                ExamSession::STATUS_IN_PROGRESS,
                ExamSession::STATUS_COMPLETED,
            ], true);
            $attendanceOutcome = $assignment->attendanceRecord?->outcome;
            $examCompleted = $assignment->submissionRecord?->submitted_at !== null
                || ($session?->status === ExamSession::STATUS_COMPLETED
                    && $attendanceOutcome === ExamAttendanceRecord::OUTCOME_PRESENT);

            $room = $published ? $session?->room : null;
            $venue = $room === null ? null : [
                'id' => $room->id,
                'code' => $room->code,
                'name' => $room->name,
                'building_name' => $room->building_name,
                'floor_level' => $room->floor_level,
                'directions_hint' => $room->directions_hint,
                'photo_url' => $room->photo_path === null
                    ? null
                    : (str_starts_with($room->photo_path, '/')
                        ? $room->photo_path
                        : Storage::disk('public')->url($room->photo_path)),
                'latitude' => $room->latitude,
                'longitude' => $room->longitude,
            ];

            $plan = $published ? $session?->currentLogisticsPlan : null;
            if ($plan !== null) {
                $logisticsAllocation = $assignment->activeLogisticsSeatAllocation;
                $seat = $logisticsAllocation?->seat;
                $hasAssignedSeatInstruction = $plan->seating_mode === ExamSession::SEATING_MODE_ASSIGNED_SEATING
                    && $plan->published_at !== null
                    && $plan->is_current
                    && $logisticsAllocation !== null
                    && $logisticsAllocation->effective_to === null
                    && (int) $logisticsAllocation->exam_assignment_id === (int) $assignment->id
                    && (int) $logisticsAllocation->exam_session_id === (int) $session->id
                    && (int) $logisticsAllocation->logistics_plan_id === (int) $plan->id
                    && $seat !== null
                    && (int) $seat->logistics_plan_id === (int) $plan->id;
            } else {
                $snapshot = $published ? ($session?->hasLogisticsGeneration() ? null : $session?->currentMaterialSnapshot) : null;
                $allocation = $published ? $assignment->activeSeatAllocation : null;
                $seat = $allocation?->sessionSeat;
                $hasAssignedSeatInstruction = $published
                    && $snapshot?->is_current
                    && $snapshot->seating_mode === ExamSession::SEATING_MODE_ASSIGNED_SEATING
                    && (int) $snapshot->exam_session_id === (int) $session->id
                    && $allocation !== null && $allocation->effective_to === null
                    && (int) $allocation->exam_assignment_id === (int) $assignment->id
                    && $seat !== null && (int) $seat->material_snapshot_id === (int) $snapshot->id;
            }

            $publishedInterval = $published && $session !== null
                && (int) $session->academic_cycle_id === (int) $attempt->academic_cycle_id
                && (int) $session->academicCycle?->institution_id === (int) $attempt->institution_id
                && (int) $session->room?->institution_id === (int) $attempt->institution_id
                    ? PublishedExamInterval::resolve($session)
                    : null;
            $scheduledStart = $published ? ($publishedInterval['starts_at'] ?? null) : null;
            $scheduledEnd = $published ? ($publishedInterval['ends_at'] ?? null) : null;
            $scheduledStart = $scheduledStart?->toImmutable()->setTimezone('Asia/Manila');
            $scheduledEnd = $scheduledEnd?->toImmutable()->setTimezone('Asia/Manila');
            $permitTemplateId = $this->eligiblePermitTemplateId($attempt);

            $schedulingPolicy['continuing_opt_in_sitting'] = (bool) $assignment->authorized_without_acceptance;

            return $this->renderSchedule(
                pageState: $published ? 'assigned_published' : 'assigned_tentative',
                attempt: $attemptPayload,
                assignment: [
                    'id' => $assignment->id,
                    'version' => $assignment->version,
                    'source' => $assignment->source,
                    'authorized_without_acceptance' => (bool) $assignment->authorized_without_acceptance,
                    'source_label' => $assignment->source === ExamAssignment::SOURCE_APPLICANT_RESERVED
                        ? 'Reserved by you'
                        : 'Assigned by Guidance',
                    'exam_completed' => $examCompleted,
                    'attendance_outcome' => $attendanceOutcome,
                    'session' => $session ? [
                        'code' => $session->code,
                        'status' => $session->status,
                        'date' => $scheduledStart?->toDateString(),
                        'start_time' => $scheduledStart?->format('H:i'),
                        'end_date' => $scheduledEnd?->toDateString(),
                        'end_time' => $scheduledEnd?->format('H:i'),
                        'scheduled_at' => $scheduledStart?->toIso8601String(),
                        'scheduled_end_at' => $scheduledEnd?->toIso8601String(),
                        'published_interval_available' => $publishedInterval !== null,
                        'published_interval_guidance' => $published && $publishedInterval === null
                            ? PublishedExamInterval::UNAVAILABLE_GUIDANCE
                            : null,
                        'effective_end_at' => $published ? $session->effective_end_at?->toIso8601String() : null,
                        'started_at' => $published ? $session->started_at?->toIso8601String() : null,
                        'closed_at' => $published ? $session->closed_at?->toIso8601String() : null,
                        'room_id' => $room?->id,
                        'room_code' => $room?->code,
                        'room' => $room === null ? null : ($room->code.' — '.$room->name),
                        'venue' => $venue,
                        'published' => $published,
                    ] : null,
                ],
                slotSwitch: ($session?->status === ExamSession::STATUS_DRAFT && $attempt->isExamEligible())
                    ? ['target_calendar_days' => $this->calendar->calendarDays($attempt, excludeSessionId: (int) $session->id)]
                    : null,
                message: $examCompleted
                    ? 'Exam Completed'
                    : ($published
                        ? ($assignment->source === ExamAssignment::SOURCE_APPLICANT_RESERVED
                            ? 'Reserved by you'
                            : 'Assigned by Guidance')
                        : 'Seat reserved · schedule not yet published. Guidance will notify you when it is official.'),
                hasAssignedSeatInstruction: $hasAssignedSeatInstruction,
                icatForm: $permitTemplateId === null ? null : [
                    'attempt_id' => (int) $attempt->id,
                    'combined_template_id' => null,
                    'permit_template_id' => $permitTemplateId,
                ],
                application: $application,
            );
        }

        $sessions = $this->calendar->openSlots($attempt);

        if ($sessions->isEmpty()) {
            return $this->renderSchedule(
                pageState: 'waiting_for_reservation_open',
                attempt: $attemptPayload,
                application: $application,
                message: 'No reservation window is open yet. Check back after Guidance opens a session for booking.',
                schedulingPolicy: $schedulingPolicy,
            );
        }

        $calendarDays = $this->calendar->calendarDays($attempt);

        return $this->renderSchedule(
            pageState: 'calendar_open',
            attempt: $attemptPayload,
            application: $application,
            calendarDays: $calendarDays,
            message: 'Select an available exam slot and confirm your reservation.',
            schedulingPolicy: $schedulingPolicy,
        );
    }

    public function reserve(Request $request, ReserveExamSlot $action): RedirectResponse
    {
        $validated = $request->validate([
            'exam_session_id' => ['required', 'integer', 'exists:exam_sessions,id'],
            'admission_attempt_id' => ['required', 'integer', 'exists:admission_attempts,id'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
        ]);

        $attempt = AdmissionAttempt::query()->findOrFail((int) $validated['admission_attempt_id']);
        abort_unless(ApplicantScope::attemptBelongsToUser($attempt, $request->user()), 403);

        $session = ExamSession::query()->findOrFail((int) $validated['exam_session_id']);

        try {
            $action->handle(
                $session,
                $attempt,
                $request->user(),
                $validated['idempotency_key'] ?? null,
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors(['reserve' => $exception->getMessage()]);
        }

        return redirect()
            ->route('applicant.schedule')
            ->with('status', 'Exam slot reserved.');
    }

    public function switch(SwitchExamSlotRequest $request, ChangeApplicantExamSlot $action): RedirectResponse
    {
        $validated = $request->validated();
        $attempt = AdmissionAttempt::query()->findOrFail((int) $validated['admission_attempt_id']);
        abort_unless(ApplicantScope::attemptBelongsToUser($attempt, $request->user()), 403);
        $session = ExamSession::query()->findOrFail((int) $validated['exam_session_id']);

        try {
            $action->handle(
                $session,
                $attempt,
                $request->user(),
                (int) $validated['expected_assignment_id'],
                (int) $validated['expected_assignment_version'],
                $validated['idempotency_key'],
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors(['switch' => $exception->getMessage()]);
        }

        return redirect()->route('applicant.schedule')->with('status', 'Appointment changed.');
    }

    /**
     * @param  array<string, mixed>|null  $attempt
     * @param  array<string, mixed>|null  $assignment
     * @param  list<array<string, mixed>>  $calendarDays
     */
    private function renderSchedule(
        string $pageState,
        ?array $attempt = null,
        ?array $assignment = null,
        array $calendarDays = [],
        string $message = '',
        ?array $application = null,
        bool $hasAssignedSeatInstruction = false,
        ?array $slotSwitch = null,
        ?array $icatForm = null,
        ?array $schedulingPolicy = null,
    ): Response {
        return Inertia::render('Applicant/Schedule', [
            'page_state' => $pageState,
            'attempt' => $attempt,
            'assignment' => $assignment,
            'calendar_days' => $calendarDays,
            'slot_switch' => $slotSwitch,
            'message' => $message,
            'application' => $application,
            'pipeline' => $this->pipelineFor($pageState, $attempt, $assignment),
            'has_assigned_seat_instruction' => $hasAssignedSeatInstruction,
            'icat_form' => $icatForm,
            'scheduling_policy' => $schedulingPolicy ?? [
                'requires_acceptance' => (bool) ($attempt['exam_scheduling_requires_acceptance'] ?? true),
                'can_schedule_while_pending' => ! (bool) ($attempt['exam_scheduling_requires_acceptance'] ?? true),
                'continuing_opt_in_sitting' => (bool) ($assignment['authorized_without_acceptance'] ?? false),
            ],
        ]);
    }

    private function eligiblePermitTemplateId(AdmissionAttempt $attempt): ?int
    {
        if (! IcatApplicationFormContext::hasCurrentPublishedAssignment($attempt)) {
            return null;
        }

        $template = ReportTemplate::query()
            ->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
            ->where('mode', ReportTemplate::MODE_DOCX)
            ->where('document_checksum', IcatApplicationFormContext::PERMIT_TEMPLATE_CHECKSUM)
            ->where(static fn ($query) => $query->whereNull('institution_id')->orWhere('institution_id', $attempt->institution_id))
            ->orderByDesc('id')
            ->first();

        return $template !== null && IcatApplicationFormContext::isEligibleCurrentTemplate($template)
            ? (int) $template->id
            : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function applicationPayload(AdmissionAttempt $attempt): array
    {
        $hasExamAssignment = $attempt->examAssignments()->exists();
        $needsCorrection = $attempt->status === AdmissionAttempt::STATUS_NEEDS_CORRECTION;
        $canQuietAmend = $attempt->status === AdmissionAttempt::STATUS_PENDING && ! $hasExamAssignment;
        $frozenAfterAccept = $attempt->status === AdmissionAttempt::STATUS_ACCEPTED;

        return [
            'id' => $attempt->id,
            'status' => $attempt->status,
            'needs_correction' => $needsCorrection,
            'correction_notes' => $attempt->correction_notes,
            'can_quiet_amend' => $canQuietAmend,
            'frozen_after_accept' => $frozenAfterAccept,
            'correction_href' => ($needsCorrection || $canQuietAmend)
                ? route('applicant.correction', $attempt, false)
                : null,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $attempt
     * @param  array<string, mixed>|null  $assignment
     * @return list<array{id: string, label: string, status: string, summary: string|null}>
     */
    private function pipelineFor(
        string $pageState,
        ?array $attempt,
        ?array $assignment,
    ): array {
        if ($pageState === 'denied') {
            return [];
        }

        $isAccepted = ($attempt['status'] ?? null) === AdmissionAttempt::STATUS_ACCEPTED;
        $acceptedDone = $isAccepted;
        $windowStatus = match ($pageState) {
            'pending_acceptance' => 'upcoming',
            'waiting_for_reservation_open' => 'current',
            'calendar_open' => 'current',
            default => 'done',
        };
        $isExamCompleted = ! empty($assignment['exam_completed']);
        // Only one "Now" at a time: while picking a slot, appointment stays Next.
        // When exam attendance is already recorded, appointment is Done (not Next).
        $appointmentStatus = match ($pageState) {
            'assigned_tentative', 'assigned_published' => $isExamCompleted ? 'done' : 'upcoming',
            default => 'upcoming',
        };
        $officialStatus = match ($pageState) {
            'assigned_tentative', 'assigned_published' => ($assignment['session']['published'] ?? false) || $isExamCompleted ? 'done' : 'current',
            default => 'upcoming',
        };
        $windowSummary = match ($pageState) {
            'pending_acceptance' => 'Opens after acceptance.',
            'waiting_for_reservation_open' => 'Guidance has not opened a session for booking yet — or this wave is staff-assign only.',
            'calendar_open' => 'Slots are open. Pick a time below.',
            'assigned_tentative', 'assigned_published' => 'You already have an exam appointment.',
            default => null,
        };

        $appointmentSummary = match ($pageState) {
            'assigned_tentative' => 'Seat reserved — waiting for official schedule publication.',
            'assigned_published' => $isExamCompleted
                ? 'Exam Completed'
                : (isset($assignment['session'])
                    ? trim(($assignment['session']['date'] ?? '').' · '.($assignment['session']['room'] ?? ''))
                    : 'Exam slot assigned.'),
            'calendar_open' => 'After you confirm below, your exam slot lands here.',
            'waiting_for_reservation_open' => 'Waiting until a session opens or Guidance assigns your slot.',
            default => 'Your reserved or assigned exam slot will show here.',
        };

        $officialSummary = match ($pageState) {
            'assigned_tentative', 'assigned_published' => $isExamCompleted
                ? 'Exam Completed'
                : (($assignment['session']['published'] ?? false)
                    ? 'Published — this is your official exam schedule.'
                    : 'Seat reserved · schedule not yet published.'),
            default => 'Official schedule confirmation will appear once assigned.',
        };

        return [
            [
                'id' => 'accepted',
                'label' => $isAccepted ? 'Application accepted' : 'Application review',
                'status' => $acceptedDone ? 'done' : 'current',
                'summary' => $isAccepted
                    ? ('Ref '.($attempt['reference_code'] ?? '—').' is exam-eligible.')
                    : ($pageState === 'pending_acceptance'
                        ? 'Registrar must accept before you can schedule.'
                        : 'Pending Registrar review; exam scheduling is open for your intake.'),
            ],
            [
                'id' => 'window',
                'label' => 'Schedule / reserve',
                'status' => $windowStatus,
                'summary' => $windowSummary,
            ],
            [
                'id' => 'seat',
                'label' => 'Appointment',
                'status' => $appointmentStatus,
                'summary' => $appointmentSummary,
            ],
            [
                'id' => 'official',
                'label' => 'Official schedule',
                'status' => $officialStatus,
                'summary' => $officialSummary,
            ],
        ];
    }
}
