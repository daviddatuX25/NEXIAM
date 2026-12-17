<?php

namespace App\Http\Controllers\Reports;

use App\Admission\Support\ApplicantQrCode;
use App\Admission\Support\ApplicantReference;
use App\Admission\Support\ApplicantScope;
use App\Assessment\Omr\Canonical\OmrQrCodeRenderer;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\DocumentTemplate\Contracts\DocumentSurfaceInterface;
use App\DocumentTemplate\DocumentSurfaceRegistry;
use App\DocumentTemplate\MountSlotRegistry;
use App\DocumentTemplate\OfficeDocumentPackCatalog;
use App\DocumentTemplate\Rendering\DocumentBlueprintCompiler;
use App\DocumentTemplate\Rendering\DocxTemplateFiller;
use App\DocumentTemplate\Rendering\LibreOfficeConverter;
use App\DocumentTemplate\Rendering\ReportHtmlContextFiller;
use App\DocumentTemplate\Services\DynamicAssetResolutionService;
use App\DocumentTemplate\Services\ReportTemplateImageAssetService;
use App\Foundation\Actions\RecordAuditEvent;
use App\Http\Controllers\Controller;
use App\Jobs\Printing\PrepareDocumentPrintJob;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionClearanceReceipt;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\AuditEvent;
use App\Models\Foundation\Program;
use App\Models\Printing\PrintJob;
use App\Models\Release\ResultDocument;
use App\Models\Release\ResultRelease;
use App\Models\Reports\ReportTemplate;
use App\Models\User;
use App\Printing\PrintRenderer;
use App\Reports\Services\IcatApplicationFormContext;
use App\Reports\Services\IcatApplicationFormDownloadFilename;
use App\Reports\Services\IcatApplicationFormOutputGuard;
use App\ResultSheet\Builder\ResultSheetBuilderSchema;
use App\ResultSheet\Rendering\ResultSheetCssService;
use App\ResultSheet\Support\TemplateShortValue;
use App\Support\SensitiveAssetStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentPrintController extends Controller
{
    public function scopeOptions(Request $request, CapabilityAuthorizer $authorizer): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $templateId = $request->query('template_id');
        $template = $request->filled('template_id')
            ? ReportTemplate::query()->find((int) $templateId)
            : null;
        abort_if($request->filled('template_id') && $template === null, 422, 'Unknown or unavailable document surface.');

        $surfaceKey = $template?->surface_key ?? $request->query('surface_key');
        $surfaceKey = is_string($surfaceKey) && $surfaceKey !== '' ? $surfaceKey : null;
        if ($template === null && $surfaceKey !== null) {
            $template = ReportTemplate::query()
                ->where('surface_key', $surfaceKey)
                ->where('is_active', true)
                ->when($surfaceKey === 'custom_document', fn ($query) => $query->where('office', $user->actorScope()->office))
                ->orderByDesc('id')
                ->first();
        }
        $this->authorizeTemplate($user, $template);

        $grain = $template?->grain
            ?? (is_string($surfaceKey) ? OfficeDocumentPackCatalog::forSurface($surfaceKey)['grain'] ?? null : null)
            ?? 'cycle_program';
        $requestedGrain = $request->query('grain');
        if (is_string($requestedGrain) && $requestedGrain !== $grain) {
            abort(422, 'Requested document grain does not match the server contract.');
        }
        $validated = $request->validate([
            'session_kind' => ['sometimes', 'nullable', 'in:exam,consultation'],
        ]);
        $this->authorizePrintScope($authorizer, $user, $surfaceKey, $grain);
        $cycles = AcademicCycle::query()
            ->select(['id', 'code', 'name', 'school_year', 'semester', 'is_active'])
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (AcademicCycle $cycle): array => [
                'id' => (int) $cycle->id,
                'code' => (string) $cycle->code,
                'name' => $cycle->staffLabel(),
                'is_active' => (bool) $cycle->is_active,
            ])
            ->all();
        $actorScope = $user->actorScope();
        $programs = Program::query()
            ->select(['id', 'department_id', 'code', 'name'])
            ->with('department:id,code')
            ->where('is_active', true)
            ->when($actorScope->office === 'program', static fn ($query) => $query->whereIn('code', $actorScope->programCodes ?: ['__none__']))
            ->orderBy('code')
            ->get()
            ->map(static fn (Program $program): array => [
                'id' => (int) $program->id,
                'code' => (string) $program->code,
                'name' => (string) $program->name,
                'department_code' => $program->department?->code,
            ])
            ->all();

        $applicants = [];
        if ($user->applicantAccount()->exists()) {
            $identityId = ApplicantScope::identityIdForUser($user);
            $attempts = $identityId === null ? collect() : AdmissionAttempt::query()
                ->forWorkspace()
                ->with('identity')
                ->where('applicant_identity_id', $identityId)
                ->orderByDesc('id')
                ->limit(50)
                ->get();
            $applicants = $attempts->map(static fn (AdmissionAttempt $attempt): array => [
                'id' => (int) $attempt->id,
                'reference_code' => (string) $attempt->reference_code,
                'applicant_name' => trim(($attempt->identity?->first_name ?? '').' '.($attempt->identity?->last_name ?? '')) ?: (string) $attempt->reference_code,
                'program_code' => $attempt->preferred_program_code,
                'status' => $attempt->status,
            ])->all();
            $cycles = AcademicCycle::query()
                ->where('is_active', true)
                ->select(['id', 'code', 'name', 'school_year', 'semester', 'is_active'])
                ->orderByDesc('id')
                ->get()
                ->map(static fn (AcademicCycle $cycle): array => [
                    'id' => (int) $cycle->id,
                    'code' => (string) $cycle->code,
                    'name' => $cycle->staffLabel(),
                    'is_active' => true,
                ])
                ->all();
        } elseif ($grain === MountSlotRegistry::GRAIN_STUDENT) {
            $cycleId = $request->filled('cycle_id') ? (int) $request->query('cycle_id') : null;
            $programCode = trim((string) $request->query('program_code', ''));
            $search = trim((string) $request->query('search', ''));

            $attempts = AdmissionAttempt::query()
                ->forWorkspace()
                ->with('identity')
                ->when($cycleId !== null, static fn ($query) => $query->where('academic_cycle_id', $cycleId))
                ->when($programCode !== '', static fn ($query) => $query->where('preferred_program_code', $programCode))
                ->when($search !== '', static function ($query) use ($search, $cycleId): void {
                    $like = '%'.mb_strtolower($search).'%';
                    $query->where(static function ($query) use ($like, $search, $cycleId): void {
                        $query->whereRaw('LOWER(reference_code) LIKE ?', [$like]);
                        if (ApplicantReference::extractSequence($search) !== null) {
                            $query->orWhereIn(DB::raw('UPPER(reference_code)'), ApplicantReference::candidateCodes($search, $cycleId !== null ? AcademicCycle::query()->find($cycleId) : null));
                        }
                        $query->orWhereHas('identity', static function ($identityQuery) use ($like): void {
                            $identityQuery->whereRaw('LOWER(first_name) LIKE ?', [$like])
                                ->orWhereRaw('LOWER(last_name) LIKE ?', [$like]);
                        });
                    });
                })
                ->orderByDesc('id')
                ->limit(50)
                ->get();

            $applicants = $attempts->map(static fn (AdmissionAttempt $attempt): array => [
                'id' => (int) $attempt->id,
                'reference_code' => (string) $attempt->reference_code,
                'applicant_name' => trim(($attempt->identity?->first_name ?? '').' '.($attempt->identity?->last_name ?? '')) ?: (string) $attempt->reference_code,
                'program_code' => $attempt->preferred_program_code,
                'status' => $attempt->status,
            ])->all();
        }

        $sessions = [];
        $sessionKind = $this->resolveSessionKind($validated['session_kind'] ?? null, $surfaceKey, $template);
        if ($grain === MountSlotRegistry::GRAIN_SESSION) {
            if ($sessionKind === 'consultation') {
                $sessions = ConsultationSession::query()
                    ->with('room')
                    ->whereHas('academicCycle', static fn ($query) => $query->where('institution_id', $user->actorScope()->institutionId))
                    ->whereIn('status', [ConsultationSession::STATUS_PUBLISHED, ConsultationSession::STATUS_IN_PROGRESS, ConsultationSession::STATUS_COMPLETED])
                    ->orderByDesc('scheduled_at')
                    ->limit(50)
                    ->get()
                    ->map(static fn (ConsultationSession $session): array => [
                        'id' => (int) $session->id,
                        'label' => (string) $session->code,
                        'exam_date' => $session->scheduled_at?->toDateString(),
                        'room_name' => (string) ($session->room?->name ?? $session->room?->code ?? ''),
                        'status' => (string) $session->status,
                        'session_kind' => 'consultation',
                    ])->all();
            } else {
                $sessions = ExamSession::query()
                    ->with('room')
                    ->whereHas('academicCycle', static fn ($query) => $query->where('institution_id', $user->actorScope()->institutionId))
                    ->whereIn('status', [ExamSession::STATUS_PUBLISHED, ExamSession::STATUS_IN_PROGRESS, ExamSession::STATUS_COMPLETED])
                    ->orderByDesc('starts_at')
                    ->limit(50)
                    ->get()
                    ->map(static fn (ExamSession $session): array => [
                        'id' => (int) $session->id,
                        'label' => (string) ($session->label ?? $session->code),
                        'exam_date' => $session->starts_at?->toDateString(),
                        'room_name' => (string) ($session->room?->name ?? $session->room?->code ?? ''),
                        'status' => (string) $session->status,
                        'session_kind' => 'exam',
                    ])->all();
            }
        }

        return response()->json([
            'cycles' => $cycles,
            'programs' => $programs,
            'applicants' => $applicants,
            'items' => $grain === MountSlotRegistry::GRAIN_SESSION ? $sessions : $applicants,
            'sessions' => $sessions,
        ]);
    }

    public function preflight(Request $request, CapabilityAuthorizer $authorizer): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validate([
            'template_id' => ['sometimes', 'nullable', 'integer'],
            'surface_key' => ['sometimes', 'nullable', 'string', 'max:120'],
            'grain' => ['sometimes', 'nullable', 'in:student,session,cycle_program'],
            'session_kind' => ['sometimes', 'nullable', 'in:exam,consultation'],
            'cycle_id' => ['sometimes', 'nullable', 'integer'],
            'program_code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'department_code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'attempt_ids' => ['sometimes', 'nullable', 'array'],
            'attempt_ids.*' => ['integer'],
            'session_id' => ['sometimes', 'nullable', 'integer'],
            'session_ids' => ['sometimes', 'nullable', 'array'],
            'session_ids.*' => ['integer'],
        ]);

        $template = isset($validated['template_id'])
            ? ReportTemplate::query()->find((int) $validated['template_id'])
            : null;
        abort_if(isset($validated['template_id']) && $template === null, 422, 'Unknown or unavailable document surface.');

        $requestedSurfaceKey = $validated['surface_key'] ?? null;
        if ($template !== null && $requestedSurfaceKey !== null && $requestedSurfaceKey !== $template->surface_key) {
            abort(422, 'Unknown or unavailable document surface.');
        }
        $surfaceKey = (string) ($template?->surface_key ?? $requestedSurfaceKey ?? 'course_quota_qualifiers');
        $surface = DocumentSurfaceRegistry::resolve($surfaceKey);
        abort_if($surface === null, 422, 'Unknown or unavailable document surface.');
        if ($template === null) {
            $template = ReportTemplate::query()
                ->where('surface_key', $surfaceKey)
                ->where('is_active', true)
                ->when($surfaceKey === 'custom_document', fn ($query) => $query->where('office', $user->actorScope()->office))
                ->orderByDesc('id')
                ->first();
        }
        $this->authorizeTemplate($user, $template);
        if ($surfaceKey === IcatApplicationFormContext::SURFACE_KEY) {
            abort_unless($template instanceof ReportTemplate
                && IcatApplicationFormContext::isEligibleCurrentTemplate($template), 422, 'The selected ICAT form is not currently available.');
        }

        $grain = (string) ($template?->grain ?? OfficeDocumentPackCatalog::forSurface($surfaceKey)['grain'] ?? 'cycle_program');
        abort_unless(in_array($grain, [
            MountSlotRegistry::GRAIN_STUDENT,
            MountSlotRegistry::GRAIN_SESSION,
            MountSlotRegistry::GRAIN_CYCLE_PROGRAM,
        ], true), 422);
        if (isset($validated['grain'])) {
            abort_unless($validated['grain'] === $grain, 422, 'Requested document grain does not match the server contract.');
        }
        $sessionKind = $this->resolveSessionKind($validated['session_kind'] ?? null, $surfaceKey, $template);
        $scope = $this->validatedPrintScope([...$validated, 'session_kind' => $sessionKind]);
        $this->authorizePrintScope($authorizer, $user, $surfaceKey, $grain, $scope['attempt_ids'] ?? []);

        $count = $this->resolveSubjectCount($user, $grain, $scope, $surfaceKey, $authorizer);
        $emptyRosterMessage = $this->emptySessionAttendanceMessage($user, $surfaceKey, $grain, $scope);
        if ($emptyRosterMessage !== null) {
            $count = 0;
        }

        $attemptIds = array_map('intval', $scope['attempt_ids'] ?? []);
        $icatContexts = $template instanceof ReportTemplate
            && $template->surface_key === IcatApplicationFormContext::SURFACE_KEY
            && $grain === MountSlotRegistry::GRAIN_STUDENT
            && count($attemptIds) === 1
            ? $this->icatContextMap($attemptIds, $template, $user->applicantAccount()->exists())
            : [];
        $filenameSnapshot = $this->downloadFilenameSnapshot($template, $grain, $attemptIds, $icatContexts);

        return response()->json([
            'eligible_sync' => $emptyRosterMessage === null
                && $count === 1
                && ($template?->mode ?? ReportTemplate::MODE_HTML) === ReportTemplate::MODE_HTML,
            'count' => $count,
            'grain' => $grain,
            'empty_message' => $emptyRosterMessage,
            ...$filenameSnapshot,
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{attempt_ids?: list<int>, cycle_id?: int|null, program_code?: string|null, department_code?: string|null, session_id?: int|null, session_kind?: string}
     */
    private function validatedPrintScope(array $validated): array
    {
        $attemptIds = array_values(array_unique(array_map('intval', $validated['attempt_ids'] ?? [])));
        $sessionIds = array_values(array_unique(array_filter(array_map('intval', (array) ($validated['session_ids'] ?? [])))));
        if (isset($validated['session_id']) && ! in_array((int) $validated['session_id'], $sessionIds, true)) {
            $sessionIds[] = (int) $validated['session_id'];
        }

        return [
            'attempt_ids' => $attemptIds,
            'cycle_id' => isset($validated['cycle_id']) ? (int) $validated['cycle_id'] : null,
            'program_code' => $validated['program_code'] ?? null,
            'department_code' => $validated['department_code'] ?? null,
            'session_id' => isset($validated['session_id']) ? (int) $validated['session_id'] : ($sessionIds[0] ?? null),
            'session_ids' => $sessionIds,
            'session_kind' => (string) ($validated['session_kind'] ?? 'exam'),
        ];
    }

    /**
     * @param  array{attempt_ids?: list<int>, cycle_id?: int|null, program_code?: string|null, department_code?: string|null, session_id?: int|null, session_kind?: string}  $scope
     */
    private function resolveSubjectCount(User $user, string $grain, array $scope, ?string $surfaceKey, CapabilityAuthorizer $authorizer): int
    {
        if ($grain === MountSlotRegistry::GRAIN_STUDENT) {
            $attemptIds = $scope['attempt_ids'] ?? [];
            abort_if($attemptIds === [], 422, 'Select at least one applicant to print.');

            $isApplicant = $user->applicantAccount()->exists();
            $identityId = $isApplicant ? ApplicantScope::identityIdForUser($user) : null;
            $institutionId = $isApplicant ? null : $user->actorScope()->institutionId;
            abort_if(! $isApplicant && ! is_int($institutionId), 403);
            $query = AdmissionAttempt::query()
                ->when(
                    $isApplicant,
                    fn ($query) => $query->where('applicant_identity_id', $identityId),
                    fn ($query) => $query->where('institution_id', $institutionId),
                )
                ->whereHas('academicCycle', static fn ($query) => $query->whereColumn('academic_cycles.institution_id', 'admission_attempts.institution_id'))
                ->whereIn('id', $attemptIds);
            $count = $query->count();
            abort_if($count !== count($attemptIds), 422, 'One or more selected applicants are outside the active workspace or unavailable.');
            if ($surfaceKey === 'clearance_slip') {
                $hasUnconfirmedReceipt = AdmissionAttempt::query()
                    ->forWorkspace()
                    ->whereIn('id', $attemptIds)
                    ->whereDoesntHave('latestClearanceReceipt', static fn ($receiptQuery) => $receiptQuery->where('status', AdmissionClearanceReceipt::STATUS_CONFIRMED))
                    ->exists();
                abort_if($hasUnconfirmedReceipt, 422, 'Only applicants with a confirmed Admission Clearance Receipt can print an official Clearance Slip.');
            }

            return $count;
        }

        if (($scope['cycle_id'] ?? null) !== null) {
            abort_unless(AcademicCycle::query()->whereKey($scope['cycle_id'])->exists(), 422, 'Select an available academic cycle.');
        }
        if (($scope['program_code'] ?? null) !== null) {
            abort_unless(Program::query()->where('code', $scope['program_code'])->exists(), 422, 'Select an available program.');
        }

        if ($grain === MountSlotRegistry::GRAIN_SESSION) {
            $sessionIds = $scope['session_ids'] ?? [];
            if (count($sessionIds) > 1) {
                return count($sessionIds);
            }
            abort_if(($scope['session_id'] ?? null) === null, 422, 'Select a session to print.');
            $sessionKind = (string) ($scope['session_kind'] ?? 'exam');
            if ($sessionKind === 'consultation') {
                $session = ConsultationSession::query()->with('academicCycle')->find($scope['session_id']);
                abort_if($session === null, 404);
                abort_unless($session->academicCycle?->institution_id === $user->actorScope()->institutionId, 403);
                abort_unless($authorizer->allowsAny($user, [
                    CapabilityCatalog::GUIDANCE_CONSULTATION_PLAN,
                    CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE,
                    CapabilityCatalog::GUIDANCE_REPORTS_VIEW,
                    CapabilityCatalog::EXECUTIVE_DASHBOARD_VIEW,
                ]), 403);
                abort_unless(in_array($session->status, [
                    ConsultationSession::STATUS_PUBLISHED,
                    ConsultationSession::STATUS_IN_PROGRESS,
                    ConsultationSession::STATUS_COMPLETED,
                ], true), 422, 'Publish the Release Day session schedule before printing official session rosters.');

                $count = ConsultationAssignment::query()
                    ->where('consultation_session_id', $session->id)
                    ->whereIn('status', [ConsultationAssignment::STATUS_ASSIGNED, ConsultationAssignment::STATUS_CONSULTED])
                    ->whereHas('admissionAttempt', static fn ($query) => $query->forWorkspace())
                    ->count();

                return max(1, $count);
            }

            $session = ExamSession::query()->with('academicCycle')->find($scope['session_id']);
            abort_if($session === null, 404);
            abort_unless($session->academicCycle?->institution_id === $user->actorScope()->institutionId, 403);
            abort_unless(in_array($session->status, [
                ExamSession::STATUS_PUBLISHED,
                ExamSession::STATUS_IN_PROGRESS,
                ExamSession::STATUS_COMPLETED,
            ], true), 422, 'Publish the exam session schedule before printing official session rosters.');

            $count = ExamAssignment::query()
                ->where('exam_session_id', $scope['session_id'])
                ->whereIn('status', ExamAssignment::ACTIVE_STATUSES)
                ->whereHas('admissionAttempt', static fn ($query) => $query->forWorkspace())
                ->count();

            return max(1, $count);
        }

        return 1;
    }

    /**
     * Attendance rosters require real active examinees; never turn an empty
     * session into a synthetic one-row print job.
     *
     * @param  array<string, mixed>  $scope
     */
    private function emptySessionAttendanceMessage(
        User $user,
        string $surfaceKey,
        string $grain,
        array $scope,
    ): ?string {
        if ($surfaceKey !== 'session_attendance_sheet'
            || $grain !== MountSlotRegistry::GRAIN_SESSION
            || ($scope['session_kind'] ?? 'exam') !== 'exam') {
            return null;
        }

        $sessionIds = array_values(array_unique(array_map(
            'intval',
            $scope['session_ids'] ?? (isset($scope['session_id']) ? [(int) $scope['session_id']] : []),
        )));
        if ($sessionIds === []) {
            return null;
        }

        $institutionId = $user->actorScope()->institutionId;
        abort_unless(is_numeric($institutionId), 403);

        $sessions = ExamSession::query()
            ->whereIn('id', $sessionIds)
            ->whereHas('academicCycle', static fn ($query) => $query->where('institution_id', (int) $institutionId))
            ->get(['id', 'academic_cycle_id', 'code', 'status']);
        abort_unless($sessions->count() === count($sessionIds), 404);
        abort_unless($sessions->every(static fn (ExamSession $session): bool => in_array($session->status, [
            ExamSession::STATUS_PUBLISHED,
            ExamSession::STATUS_IN_PROGRESS,
            ExamSession::STATUS_COMPLETED,
        ], true)), 422, 'Publish the exam session schedule before printing official session rosters.');

        $assignedSessionIds = ExamAssignment::query()
            ->whereIn('exam_session_id', $sessionIds)
            ->whereIn('status', ExamAssignment::ACTIVE_STATUSES)
            ->whereHas('admissionAttempt', static fn ($query) => $query->forWorkspace())
            ->distinct()
            ->pluck('exam_session_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $emptyCodes = $sessions
            ->reject(static fn (ExamSession $session): bool => in_array((int) $session->id, $assignedSessionIds, true))
            ->pluck('code')
            ->filter(static fn ($code): bool => is_string($code) && $code !== '')
            ->values()
            ->all();

        if ($emptyCodes === []) {
            return null;
        }

        if (count($emptyCodes) === 1) {
            return "No examinees are assigned to exam session {$emptyCodes[0]}. Assign examinees before printing its attendance sheet.";
        }

        return 'No examinees are assigned to these exam sessions: '.implode(', ', $emptyCodes).'. Remove them from the selection or assign examinees before printing attendance rosters.';
    }

    private function resolveSessionKind(?string $sessionKind, ?string $surfaceKey, ?ReportTemplate $template): string
    {
        if ($sessionKind !== null) {
            return $sessionKind;
        }

        $mountedSlots = is_array($template?->mounted_slots)
            ? $template->mounted_slots
            : (is_array($template?->builder_json) ? ($template->builder_json['mounted_slots'] ?? []) : []);

        return $surfaceKey === 'consultation_session_show'
            || (is_array($mountedSlots) && in_array('consultation_session_show', $mountedSlots, true))
            ? 'consultation'
            : 'exam';
    }

    public function render(
        Request $request,
        CapabilityAuthorizer $authorizer,
        DocumentBlueprintCompiler $compiler,
        ReportHtmlContextFiller $htmlFiller,
        DocxTemplateFiller $docxFiller,
        LibreOfficeConverter $converter,
        PrintRenderer $printRenderer,
        SensitiveAssetStore $assetStore,
        ReportTemplateImageAssetService $imageAssets,
    ): JsonResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validate([
            'template_id' => ['sometimes', 'nullable', 'integer'],
            'surface_key' => ['sometimes', 'nullable', 'string', 'max:120'],
            'grain' => ['sometimes', 'nullable', 'in:student,session,cycle_program'],
            'session_kind' => ['sometimes', 'nullable', 'in:exam,consultation'],
            'cycle_id' => ['sometimes', 'nullable', 'integer'],
            'program_code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'department_code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'attempt_ids' => ['sometimes', 'nullable', 'array'],
            'attempt_ids.*' => ['integer'],
            'session_id' => ['sometimes', 'nullable', 'integer'],
            'session_ids' => ['sometimes', 'nullable', 'array'],
            'session_ids.*' => ['integer'],
        ]);

        $templateId = $validated['template_id'] ?? null;
        $template = $templateId !== null
            ? ReportTemplate::query()->find((int) $templateId)
            : null;
        abort_if($templateId !== null && $template === null, 422, 'Unknown or unavailable document surface.');

        $requestedSurfaceKey = $validated['surface_key'] ?? null;
        if ($template !== null && $requestedSurfaceKey !== null && $requestedSurfaceKey !== $template->surface_key) {
            abort(422, 'Unknown or unavailable document surface.');
        }

        $surfaceKey = (string) ($template?->surface_key ?? $requestedSurfaceKey ?? 'course_quota_qualifiers');
        $surface = DocumentSurfaceRegistry::resolve($surfaceKey);
        abort_if($surface === null, 422, 'Unknown or unavailable document surface.');
        if ($template === null) {
            $template = ReportTemplate::query()
                ->where('surface_key', $surfaceKey)
                ->where('is_active', true)
                ->when($surfaceKey === 'custom_document', fn ($query) => $query->where('office', $user->actorScope()->office))
                ->orderByDesc('id')
                ->first();
        }
        $this->authorizeTemplate($user, $template);
        if (is_array($template?->builder_json)
            && ($template->builder_json['branding_layout_version'] ?? null) === 1) {
            $template->builder_json = $imageAssets->materialize(
                $user,
                $surfaceKey,
                $template->builder_json,
                $authorizer,
                $template->institution_id === null ? null : (int) $template->institution_id,
                $template->office,
                true,
            );
        }

        $pack = OfficeDocumentPackCatalog::forSurface($surfaceKey);
        $grain = $template?->grain ?? ($pack['grain'] ?? MountSlotRegistry::GRAIN_CYCLE_PROGRAM);
        abort_unless(in_array($grain, [
            MountSlotRegistry::GRAIN_STUDENT,
            MountSlotRegistry::GRAIN_SESSION,
            MountSlotRegistry::GRAIN_CYCLE_PROGRAM,
        ], true), 422);
        $sessionKind = $this->resolveSessionKind($validated['session_kind'] ?? null, $surfaceKey, $template);
        $scope = $this->validatedPrintScope([...$validated, 'session_kind' => $sessionKind]);
        $this->authorizePrintScope($authorizer, $user, $surfaceKey, $grain, $scope['attempt_ids'] ?? []);
        if (isset($validated['grain']) && $validated['grain'] !== $grain) {
            abort(422, 'Requested document grain does not match the server contract.');
        }
        if ($surfaceKey === IcatApplicationFormContext::SURFACE_KEY) {
            abort_unless($template instanceof ReportTemplate
                && $template->mode === ReportTemplate::MODE_DOCX
                && IcatApplicationFormContext::isEligibleCurrentTemplate($template), 422, 'The selected ICAT form is not currently available.');
        }
        $authorizationScope = $this->captureDocumentAuthorizationScope($user, $surfaceKey, $template);
        $this->authorizeRequestedProgramScope($surfaceKey, $scope, $authorizationScope, $template);
        $subjectCount = $this->resolveSubjectCount($user, $grain, $scope, $surfaceKey, $authorizer);
        $emptyRosterMessage = $this->emptySessionAttendanceMessage($user, $surfaceKey, $grain, $scope);
        abort_if($emptyRosterMessage !== null, 422, $emptyRosterMessage);
        $eligibleSync = $subjectCount === 1 && ($template?->mode ?? ReportTemplate::MODE_HTML) === ReportTemplate::MODE_HTML;
        if (! $eligibleSync) {
            abort_if($template === null, 422, 'Select an available document template before queueing a print job.');

            return $this->queueDocumentPrint($user, $template, $grain, $scope, $subjectCount, $authorizationScope);
        }

        $paperSize = (string) ($template?->paper_size ?? 'a4');
        $orientation = (string) ($template?->orientation ?? 'portrait');
        $renderedCount = 1;
        if ($grain === MountSlotRegistry::GRAIN_STUDENT) {
            $attemptIds = array_values(array_unique(array_map('intval', (array) $request->input('attempt_ids', []))));
            abort_if($attemptIds === [], 422, 'Select at least one applicant to print.');

            $attempts = AdmissionAttempt::query()
                ->forWorkspace()
                ->with([
                    'identity',
                    'academicCycle.institution',
                    'examAssignments.examSession.room',
                    'consultationAssignments.consultationSession.room',
                    'consultationDecisions.counselor',
                    'resultDocuments.releases',
                    'latestClearanceReceipt.confirmedBy',
                    'latestClearanceReceipt.program',
                ])
                ->whereIn('id', $attemptIds)
                ->get();
            abort_if(
                $attempts->count() !== count($attemptIds),
                422,
                'One or more selected applicants are outside the active workspace or unavailable.',
            );
            if (
                $surfaceKey === 'clearance_slip'
                && $attempts->contains(static fn (AdmissionAttempt $attempt): bool => $attempt->latestClearanceReceipt?->status !== AdmissionClearanceReceipt::STATUS_CONFIRMED)
            ) {
                abort(422, 'Only applicants with a confirmed Admission Clearance Receipt can print an official Clearance Slip.');
            }
            $renderedCount = $attempts->count();

            [$rawHtml, $marginMm] = $this->resolveTemplateHtml($template, $surface, $compiler, $paperSize, $orientation);
            $studentPages = [];
            foreach ($attempts as $index => $attempt) {
                $context = $this->buildStudentContext($attempt, $index + 1, $template, $user);
                $studentPages[] = $htmlFiller->fill($rawHtml, $context);
            }

            $wrappedHtml = (new ResultSheetCssService)->wrapForPdf(
                implode('<div style="page-break-after:always;"></div>', $studentPages),
                $paperSize,
                $orientation,
                $marginMm,
            );
            $pdfBytes = $printRenderer->render($wrappedHtml, [
                'format' => $paperSize,
                'orientation' => $orientation,
            ]);
        } else {

            if ($grain === MountSlotRegistry::GRAIN_SESSION
                && $sessionKind === 'exam'
                && in_array($surfaceKey, ['exam_attendance', 'session_attendance_sheet'], true)) {
                $data = $surface->resolveData([
                    'academic_cycle_id' => $scope['cycle_id'] ?? null,
                    'cycle_id' => $scope['cycle_id'] ?? null,
                    'session_id' => $scope['session_id'],
                ]);
                $sessionContext = $this->buildSessionContext((int) $scope['session_id'], $sessionKind, $template, $user);
                $nativeRows = is_array($data['examinees'] ?? null) ? $data['examinees'] : [];
                $contextRows = is_array($sessionContext['session_examinees'] ?? null) ? $sessionContext['session_examinees'] : [];
                $mergedRows = [];
                foreach ($contextRows as $index => $contextRow) {
                    $mergedRows[] = array_merge(
                        $contextRow,
                        is_array($nativeRows[$index] ?? null) ? $nativeRows[$index] : [],
                    );
                }
                $data = array_merge($data, $sessionContext, [
                    'examinees' => $mergedRows,
                    'session_examinees' => $mergedRows,
                ]);
            } elseif ($grain === MountSlotRegistry::GRAIN_SESSION) {
                $data = $this->buildSessionContext((int) $scope['session_id'], $sessionKind, $template, $user);
            } else {
                $cycleId = $validated['cycle_id'] ?? null;
                $programCode = $validated['program_code'] ?? null;
                $data = $surface->resolveData([
                    'academic_cycle_id' => $cycleId,
                    'cycle_id' => $cycleId,
                    'program_code' => $programCode,
                    ...(is_array($authorizationScope['program_codes'])
                        ? ['authorized_program_codes' => $authorizationScope['program_codes']]
                        : []),
                    'department_code' => $scope['department_code'],
                    'session_id' => $scope['session_id'],
                ]);
                if ($data === []) {
                    $data = $surface->sampleContext();
                }
            }

            $documentPath = $template?->document_path;
            $sourcePath = is_string($documentPath) && $documentPath !== ''
                ? Storage::disk('local')->path($documentPath)
                : null;
            if ($template?->mode === 'docx' && $sourcePath !== null && is_file($sourcePath)) {
                $filledPath = $docxFiller->fill($sourcePath, $data, $surface->repeatingRegions());
                try {
                    abort_unless($converter->isAvailable(), 422, 'PDF conversion is unavailable for this Word document.');
                    $pdfBytes = $converter->convertToPdf($filledPath);
                } finally {
                    if (is_file($filledPath)) {
                        @unlink($filledPath);
                    }
                }
            } else {
                [$rawHtml, $marginMm] = $this->resolveTemplateHtml($template, $surface, $compiler, $paperSize, $orientation);
                $filledHtml = $htmlFiller->fill($rawHtml, $data);
                $wrappedHtml = (new ResultSheetCssService)->wrapForPdf($filledHtml, $paperSize, $orientation, $marginMm);
                $pdfBytes = $printRenderer->render($wrappedHtml, [
                    'format' => $paperSize,
                    'orientation' => $orientation,
                ]);
            }
        }

        $filenameSnapshot = $this->downloadFilenameSnapshot(
            $template,
            $grain,
            array_map('intval', $scope['attempt_ids'] ?? []),
            [],
        );
        $job = DB::transaction(function () use ($assetStore, $user, $template, $surfaceKey, $grain, $scope, $pdfBytes, $renderedCount, $authorizationScope, $filenameSnapshot): PrintJob {
            $scopeId = (int) ($scope['session_id'] ?? $scope['cycle_id'] ?? $scope['attempt_ids'][0] ?? $template?->id ?? 1);
            $job = PrintJob::query()->create([
                'artifact_type' => PrintJob::ARTIFACT_OFFICE_DOCUMENT,
                'scope_type' => $grain,
                'scope_id' => $scopeId,
                'status' => PrintJob::STATUS_QUEUED,
                'requested_by_user_id' => $user->id,
                'progress_total' => $renderedCount,
                'progress_done' => $renderedCount,
                'pinned_input_json' => [
                    'template_id' => $template?->id,
                    'surface_key' => $template?->surface_key ?? $surfaceKey,
                    'institution_id' => $template?->institution_id ?? $user->actorScope()->institutionId,
                    'authorization_scope' => $authorizationScope,
                    ...$filenameSnapshot,
                    ...$scope,
                ],
            ]);
            $checksum = $assetStore->hmac($pdfBytes);
            $path = 'print-jobs/'.$job->id.'/'.$checksum.'.pdf';
            $assetStore->store($pdfBytes, $path);
            $job->forceFill([
                'status' => PrintJob::STATUS_READY,
                'file_path' => $path,
                'file_checksum' => $checksum,
                'output_manifest' => [
                    'artifact_type' => PrintJob::ARTIFACT_OFFICE_DOCUMENT,
                    ...$filenameSnapshot,
                    'file_path' => $path,
                    'checksum' => $checksum,
                ],
                'completed_at' => now(),
            ])->save();

            return $job;
        });

        return response()->json([
            'status' => PrintJob::STATUS_READY,
            'filename' => $filenameSnapshot['download_filename'],
            'job_id' => $job->id,
            'download_url' => route('document-printing.jobs.download', $job->id),
            'pdf_base64' => base64_encode($pdfBytes),
        ]);
    }

    /**
     * @return array{
     *   template_id:int,
     *   execution_contract_checksum:string,
     *   source_checksum:string,
     *   attributes:array<string,mixed>,
     *   asset_hashes:array<string,string>
     * }
     */
    private function pinnedTemplateSnapshot(ReportTemplate $template): array
    {
        $sourceChecksum = $template->sourceChecksum();
        $builder = $template->builder_json;
        $assetHashes = [];

        if (is_array($builder) && ($builder['branding_layout_version'] ?? null) === 1) {
            foreach ($builder['components'] ?? [] as $index => $component) {
                if (! is_array($component) || ($component['type'] ?? null) !== 'image') {
                    continue;
                }
                $assetId = data_get($component, 'props.asset_id');
                $sha256 = data_get($component, 'props.sha256');
                abort_unless(is_string($assetId) && Str::isUuid($assetId)
                    && is_string($sha256) && preg_match('/^[a-f0-9]{64}$/D', $sha256) === 1,
                    422,
                    'A report image is missing its pinned asset identity.');
                $assetHashes[$assetId] = $sha256;
                unset($builder['components'][$index]['props']['src']);
            }
            ksort($assetHashes);
        }

        return [
            'template_id' => (int) $template->getKey(),
            'execution_contract_checksum' => $template->executionContractChecksum(),
            'source_checksum' => $sourceChecksum,
            'attributes' => [
                'surface_key' => $template->surface_key,
                'name' => $template->name,
                'institution_id' => $template->institution_id === null ? null : (int) $template->institution_id,
                'office' => $template->office,
                'mode' => $template->mode,
                'source_kind' => $template->source_kind,
                'paper_size' => $template->paper_size,
                'orientation' => $template->orientation,
                'document_path' => $template->document_path,
                'document_checksum' => $template->document_checksum,
                'document_extension' => $template->document_extension,
                'content' => $template->content,
                'compiled_html' => $template->compiled_html,
                'builder_schema_version' => $template->builder_schema_version,
                'compiler_version' => $template->compiler_version,
                'builder_json' => $builder,
                'grain' => $template->grain,
                'selected_leaves' => $template->selected_leaves,
                'field_selection_explicit' => $template->field_selection_explicit,
                'field_policy_version' => $template->field_policy_version,
                'download_filename_template' => $template->download_filename_template,
            ],
            'asset_hashes' => $assetHashes,
        ];
    }

    /**
     * @param  array{attempt_ids?: list<int>, cycle_id?: int|null, program_code?: string|null, department_code?: string|null, session_id?: int|null}  $scope
     * @param  array{office:?string,program_codes:?list<string>}  $authorizationScope
     */
    private function queueDocumentPrint(
        User $user,
        ReportTemplate $template,
        string $grain,
        array $scope,
        int $count,
        array $authorizationScope
    ): JsonResponse {
        if ($template->surface_key !== IcatApplicationFormContext::SURFACE_KEY) {
            return $this->queueDocumentPrintSerialized($user, $template, $grain, $scope, $count, $authorizationScope);
        }

        $attemptIds = array_map('intval', $scope['attempt_ids'] ?? []);
        sort($attemptIds);
        $lockKey = 'icat-print-request:'.$user->id.':'.$template->id.':'.hash('sha256', json_encode($attemptIds));

        return Cache::lock($lockKey, 60)->block(
            10,
            fn (): JsonResponse => $this->queueDocumentPrintSerialized($user, $template, $grain, $scope, $count, $authorizationScope),
        );
    }

    private function queueDocumentPrintSerialized(
        User $user,
        ReportTemplate $template,
        string $grain,
        array $scope,
        int $count,
        array $authorizationScope
    ): JsonResponse {
        if ($user->applicantAccount()->exists()) {
            $identityId = ApplicantScope::identityIdForUser($user);
            abort_unless($identityId !== null && ($scope['attempt_ids'] ?? []) !== [], 403);
            $attemptInstitutions = AdmissionAttempt::query()
                ->whereIn('id', $scope['attempt_ids'])
                ->where('applicant_identity_id', $identityId)
                ->whereHas('academicCycle', static fn ($query) => $query->whereColumn('academic_cycles.institution_id', 'admission_attempts.institution_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'institution_id'])
                ->pluck('institution_id')
                ->unique()
                ->values();
            abort_unless($attemptInstitutions->count() === 1, 403);
            $institutionId = (int) $attemptInstitutions->first();
        } else {
            $institutionId = $user->actorScope()->institutionId;
        }
        abort_unless(is_int($institutionId) && $institutionId > 0, 403);
        $templateSnapshot = $this->pinnedTemplateSnapshot($template);
        $attemptIds = array_map('intval', $scope['attempt_ids'] ?? []);
        $icatContexts = $template->surface_key === IcatApplicationFormContext::SURFACE_KEY
            ? $this->icatContextMap($attemptIds, $template, $user->applicantAccount()->exists())
            : [];
        $icatFingerprints = array_map(
            static fn (array $context): string => $context['fingerprint'],
            $icatContexts,
        );
        $filenameSnapshot = $this->downloadFilenameSnapshot($template, $grain, $attemptIds, $icatContexts);
        $replayed = $icatFingerprints === [] ? null : PrintJob::query()
            ->where('requested_by_user_id', $user->id)
            ->where('artifact_type', PrintJob::ARTIFACT_OFFICE_DOCUMENT)
            ->where('scope_type', $grain)
            ->whereIn('status', [PrintJob::STATUS_QUEUED, PrintJob::STATUS_RENDERING, PrintJob::STATUS_READY])
            ->where('pinned_input_json->template_id', (int) $template->id)
            ->where('pinned_input_json->surface_key', $template->surface_key)
            ->where('scope_id', (int) ($scope['session_id'] ?? $scope['cycle_id'] ?? $scope['attempt_ids'][0] ?? $template->id))
            ->lazyByIdDesc(100)
            ->first(static function (PrintJob $existing) use ($template, $scope, $icatFingerprints, $filenameSnapshot): bool {
                $pinned = is_array($existing->pinned_input_json) ? $existing->pinned_input_json : [];

                return (int) ($pinned['template_id'] ?? 0) === (int) $template->id
                    && ($pinned['surface_key'] ?? null) === $template->surface_key
                    && ($pinned['attempt_ids'] ?? []) === ($scope['attempt_ids'] ?? [])
                    && ($pinned['icat_fingerprints'] ?? []) === $icatFingerprints
                    && ($pinned['download_filename_template'] ?? null) === $filenameSnapshot['download_filename_template']
                    && ($pinned['download_filename'] ?? null) === $filenameSnapshot['download_filename'];
            });
        if ($replayed !== null) {
            return response()->json([
                'status' => $replayed->status,
                'job_id' => $replayed->id,
                'status_url' => route('document-printing.jobs.status', $replayed->id),
                ...($replayed->status === PrintJob::STATUS_READY
                    ? [
                        'download_url' => route('document-printing.jobs.download', $replayed->id),
                        'filename' => $this->pinnedDownloadFilename($replayed),
                    ]
                    : []),
            ], $replayed->status === PrintJob::STATUS_READY ? 200 : 202);
        }
        $job = DB::transaction(function () use ($user, $template, $grain, $scope, $count, $institutionId, $templateSnapshot, $authorizationScope, $icatFingerprints, $filenameSnapshot): PrintJob {
            $scopeId = (int) ($scope['session_id'] ?? $scope['cycle_id'] ?? $scope['attempt_ids'][0] ?? $template->id);
            $pinnedInput = [
                'template_id' => $template->id,
                'surface_key' => $template->surface_key,
                'institution_id' => $institutionId,
                'template_snapshot' => $templateSnapshot,
                'authorization_scope' => $authorizationScope,
                ...$filenameSnapshot,
                ...($icatFingerprints === [] ? [] : ['icat_fingerprints' => $icatFingerprints]),
                ...$scope,
            ];
            $job = PrintJob::query()->create([
                'artifact_type' => PrintJob::ARTIFACT_OFFICE_DOCUMENT,
                'scope_type' => $grain,
                'scope_id' => $scopeId,
                'status' => PrintJob::STATUS_QUEUED,
                'requested_by_user_id' => $user->id,
                'progress_total' => $count,
                'progress_done' => 0,
                'pinned_input_json' => $pinnedInput,
            ]);
            PrepareDocumentPrintJob::dispatch($job)->afterCommit();

            return $job;
        });

        return response()->json([
            'status' => PrintJob::STATUS_QUEUED,
            'job_id' => $job->id,
            'status_url' => route('document-printing.jobs.status', $job->id),
        ], 202);
    }

    public function jobStatus(Request $request, PrintJob $job, CapabilityAuthorizer $authorizer): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $this->authorizeDocumentJob($job, $user, $authorizer);
        if (($job->pinned_input_json['surface_key'] ?? null) === IcatApplicationFormContext::SURFACE_KEY
            && $job->status === PrintJob::STATUS_READY) {
            $this->assertCurrentIcatJob($job);
        }
        $filename = $job->status === PrintJob::STATUS_READY
            ? $this->pinnedDownloadFilename($job)
            : null;

        return response()->json([
            'job_id' => $job->id,
            'status' => $job->status,
            'stage' => $job->stage,
            'progress' => [
                'settled_count' => $job->progress_done,
                'total_count' => $job->progress_total,
            ],
            'download_url' => route('document-printing.jobs.download', $job->id),
            'status_url' => route('document-printing.jobs.status', $job->id),
            ...($filename === null ? [] : ['filename' => $filename]),
            ...(match ($job->safe_error) {
                IcatApplicationFormContext::EMAIL_FIT_SAFE_ERROR => [
                    'safe_error' => IcatApplicationFormContext::EMAIL_FIT_SAFE_ERROR,
                    'email_fit_guidance' => IcatApplicationFormContext::EMAIL_DOES_NOT_FIT_MESSAGE,
                    'message' => IcatApplicationFormContext::EMAIL_DOES_NOT_FIT_MESSAGE,
                ],
                IcatApplicationFormOutputGuard::SAFE_ERROR => [
                    'safe_error' => IcatApplicationFormOutputGuard::SAFE_ERROR,
                    'message' => 'The ICAT form could not be prepared because a required binding is missing or a placeholder remains unresolved. Confirm required applicant details and the official form source, then request a fresh copy.',
                ],
                default => [],
            }),
        ]);
    }

    public function download(
        Request $request,
        PrintJob $job,
        CapabilityAuthorizer $authorizer,
        SensitiveAssetStore $assetStore
    ): Response {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $this->authorizeDocumentJob($job, $user, $authorizer);
        abort_unless($job->status === PrintJob::STATUS_READY && is_string($job->file_path), 409);
        if (($job->pinned_input_json['surface_key'] ?? null) === IcatApplicationFormContext::SURFACE_KEY) {
            $this->assertCurrentIcatJob($job);
        }
        $bytes = $assetStore->read($job->file_path, $job->file_checksum);
        $filename = $this->pinnedDownloadFilename($job);
        $headers = [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($filename !== null) {
            $headers['Content-Disposition'] = 'attachment; filename="'.$filename.'"';
        }

        return response($bytes, 200, $headers);
    }

    public function markJobPrinted(
        Request $request,
        PrintJob $job,
        RecordAuditEvent $audit,
        CapabilityAuthorizer $authorizer
    ): JsonResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $this->authorizeDocumentJob($job, $user, $authorizer);
        abort_unless($job->status === PrintJob::STATUS_READY, 409);

        $event = DB::transaction(function () use ($job, $user, $audit, $authorizer): AuditEvent {
            $lockedJob = PrintJob::query()->lockForUpdate()->findOrFail($job->id);
            $this->authorizeDocumentJob($lockedJob, $user, $authorizer);
            abort_unless($lockedJob->status === PrintJob::STATUS_READY, 409);

            $existing = AuditEvent::query()
                ->where('event_type', 'document_template.printed')
                ->where('payload->print_job_id', $lockedJob->id)
                ->first();
            if ($existing !== null) {
                return $existing;
            }

            $pinned = is_array($lockedJob->pinned_input_json) ? $lockedJob->pinned_input_json : [];
            $templateId = (int) ($pinned['template_id'] ?? 0);
            $surfaceKey = data_get($pinned, 'template_snapshot.attributes.surface_key')
                ?? ($pinned['surface_key'] ?? null);

            $attemptIds = $lockedJob->items()
                ->whereNotNull('admission_attempt_id')
                ->orderBy('item_index')
                ->pluck('admission_attempt_id')
                ->map(static fn ($attemptId): int => (int) $attemptId)
                ->all();
            if ($attemptIds === []) {
                $attemptIds = array_values(array_unique(array_map('intval', $pinned['attempt_ids'] ?? [])));
            }

            return $audit->handle('document_template.printed', [
                'print_job_id' => $lockedJob->id,
                'artifact_checksum' => $lockedJob->file_checksum,
                'institution_id' => $user->actorScope()->institutionId,
                'template_id' => $templateId > 0 ? $templateId : null,
                'surface_key' => $surfaceKey,
                'attempt_ids' => $attemptIds,
                'session_id' => $pinned['session_id'] ?? null,
                'cycle_id' => $pinned['cycle_id'] ?? null,
            ], (string) $user->getAuthIdentifier());
        });

        return response()->json([
            'receipt_id' => $event->id,
            'printed_at' => $event->created_at?->toIso8601String() ?? now()->toIso8601String(),
            'actor_name' => $user->name,
        ]);
    }

    /**
     * @param  array<int, array{fields:array<string,string>,fingerprint:string}>  $icatContexts
     * @return array{download_filename_template:?string,download_filename:string}
     */
    private function downloadFilenameSnapshot(
        ?ReportTemplate $template,
        string $grain,
        array $attemptIds,
        array $icatContexts,
    ): array {
        $filenameService = app(IcatApplicationFormDownloadFilename::class);

        if ($template?->surface_key === IcatApplicationFormContext::SURFACE_KEY) {
            $pattern = $filenameService->validatePattern($template->download_filename_template);
            if ($grain === MountSlotRegistry::GRAIN_STUDENT && count($attemptIds) === 1) {
                try {
                    $filename = $filenameService->resolve($pattern, $icatContexts[$attemptIds[0]]['fields'] ?? []);
                } catch (\RuntimeException $exception) {
                    if ($exception->getMessage() !== IcatApplicationFormDownloadFilename::MISSING_APPLICATION_NUMBER) {
                        throw $exception;
                    }

                    abort(422, 'The required Application Number is unavailable for the selected applicant. Review the record and request a fresh ICAT form.');
                }
            } else {
                $filename = $filenameService->genericTemplateFilename($template->name);
            }

            return [
                'download_filename_template' => $pattern,
                'download_filename' => $filename,
            ];
        }

        return [
            'download_filename_template' => null,
            'download_filename' => $filenameService->genericTemplateFilename($template?->name),
        ];
    }

    private function pinnedDownloadFilename(PrintJob $job): ?string
    {
        $pinned = is_array($job->pinned_input_json) ? $job->pinned_input_json : [];
        $manifest = is_array($job->output_manifest) ? $job->output_manifest : [];
        $pinnedFilename = $pinned['download_filename'] ?? null;
        $manifestFilename = $manifest['download_filename'] ?? null;

        if (is_string($pinnedFilename) && is_string($manifestFilename)) {
            abort_unless(hash_equals($pinnedFilename, $manifestFilename), 409, 'The PDF filename snapshot is inconsistent.');
        }

        $filename = is_string($pinnedFilename)
            ? $pinnedFilename
            : (is_string($manifestFilename) ? $manifestFilename : null);
        if ($filename === null) {
            return null;
        }

        abort_unless(
            app(IcatApplicationFormDownloadFilename::class)->isSafePdfFilename($filename),
            409,
            'The PDF filename snapshot is unavailable; request a fresh copy.',
        );

        return $filename;
    }

    /**
     * @param  list<int>  $attemptIds
     * @return array<int, array{fields:array<string,string>,fingerprint:string,email_typography?:array<string,mixed>}>
     */
    private function icatContextMap(array $attemptIds, ReportTemplate $template, bool $requireApplicantPermitSchedule = false): array
    {
        $attempts = AdmissionAttempt::query()
            ->with(['identity', 'academicCycle', 'examAssignments.examSession.room'])
            ->whereIn('id', $attemptIds)
            ->orderBy('id')
            ->get();
        abort_unless($attempts->count() === count($attemptIds), 404);
        if ($requireApplicantPermitSchedule && $template->document_checksum === IcatApplicationFormContext::PERMIT_TEMPLATE_CHECKSUM) {
            abort_unless($attempts->every(static fn (AdmissionAttempt $attempt): bool => IcatApplicationFormContext::hasCurrentPublishedAssignment($attempt)), 422, 'The exam permit is available after an accepted attempt has a published, complete exam schedule.');
        }
        $context = new IcatApplicationFormContext;
        $contexts = [];
        foreach ($attempts as $attempt) {
            $contexts[(int) $attempt->id] = $context->forAttempt($attempt, $template);
        }

        return $contexts;
    }

    /** @param list<int> $attemptIds @return array<int,string> */
    private function icatFingerprintMap(array $attemptIds, ReportTemplate $template, bool $requireApplicantPermitSchedule = false): array
    {
        $contexts = $this->icatContextMap($attemptIds, $template, $requireApplicantPermitSchedule);

        return array_map(static fn (array $context): string => $context['fingerprint'], $contexts);
    }

    private function assertCurrentIcatJob(PrintJob $job): void
    {
        $pinned = is_array($job->pinned_input_json) ? $job->pinned_input_json : [];
        $snapshot = $pinned['template_snapshot'] ?? [];
        $attributes = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $templateId = (int) ($pinned['template_id'] ?? 0);
        $template = ReportTemplate::query()
            ->whereKey($templateId)
            ->where('surface_key', IcatApplicationFormContext::SURFACE_KEY)
            ->where('mode', ReportTemplate::MODE_DOCX)
            ->firstOrFail();
        abort_unless(IcatApplicationFormContext::isEligibleCurrentTemplate($template), 409, 'The ICAT form is no longer eligible for current printing.');
        $pinnedTemplateChecksum = $snapshot['source_checksum'] ?? null;
        abort_unless(is_string($pinnedTemplateChecksum)
            && hash_equals($pinnedTemplateChecksum, $template->sourceChecksum()), 409, 'The ICAT template changed; request a fresh copy.');
        $sourcePath = is_string($template->document_path) ? Storage::disk('local')->path($template->document_path) : '';
        abort_unless($sourcePath !== ''
            && is_file($sourcePath)
            && is_string($template->document_checksum)
            && hash_equals($template->document_checksum, hash_file('sha256', $sourcePath) ?: ''), 409, 'The ICAT template source changed; request a fresh copy.');
        $expected = $pinned['icat_fingerprints'] ?? [];
        abort_unless(is_array($expected) && $expected !== [], 409, 'The ICAT print snapshot is unavailable; request a fresh copy.');
        $current = $this->icatFingerprintMap(
            array_map('intval', array_keys($expected)),
            $template,
            (bool) ($job->requestedBy?->applicantAccount()->exists() ?? false),
        );
        abort_unless($current === $expected, 409, 'The application or published exam schedule changed; request an updated ICAT form.');
    }

    /**
     * Program-scoped jobs without a pinned program list fail closed because
     * their former unscoped interpretation is not safely recoverable.
     */
    private function authorizeDocumentJob(PrintJob $job, User $user, CapabilityAuthorizer $authorizer): void
    {
        abort_unless($job->artifact_type === PrintJob::ARTIFACT_OFFICE_DOCUMENT, 404);
        $principal = User::query()->find($user->getKey());
        abort_unless($principal instanceof User, 403);
        $user = $principal;
        $pinned = is_array($job->pinned_input_json) ? $job->pinned_input_json : [];
        $snapshot = $pinned['template_snapshot'] ?? null;
        $attributes = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : null;
        $template = null;
        if ($attributes === null) {
            $templateId = (int) ($pinned['template_id'] ?? 0);
            $template = $templateId > 0 ? ReportTemplate::query()->find($templateId) : null;
        }
        $surfaceKey = $attributes['surface_key'] ?? $template?->surface_key ?? ($pinned['surface_key'] ?? null);
        $institutionId = $pinned['institution_id'] ?? ($attributes['institution_id'] ?? $template?->institution_id);
        $office = $attributes['office'] ?? $template?->office;
        $grain = $attributes['grain'] ?? $job->scope_type;
        $attemptIds = array_values(array_unique(array_map('intval', (array) ($pinned['attempt_ids'] ?? []))));
        abort_unless(is_string($surfaceKey), 403);

        if ($user->applicantAccount()->exists()) {
            abort_unless(in_array($surfaceKey, ['admission_slip', 'clearance_slip', IcatApplicationFormContext::SURFACE_KEY], true), 403);
            $identityId = ApplicantScope::identityIdForUser($user);
            abort_unless($identityId !== null && $attemptIds !== [], 403);
            $attempts = AdmissionAttempt::query()
                ->whereIn('id', $attemptIds)
                ->where('applicant_identity_id', $identityId)
                ->when(is_numeric($institutionId), fn ($query) => $query->where('institution_id', (int) $institutionId))
                ->count();
            abort_unless($attempts === count($attemptIds), 403);

            return;
        }

        $scope = $user->actorScope();
        abort_unless(is_numeric($institutionId)
            && $scope->institutionId !== null
            && (int) $scope->institutionId === (int) $institutionId
            && DocumentSurfaceRegistry::canViewSurface($authorizer, $user, $surfaceKey), 403);
        $definition = DocumentSurfaceRegistry::definition($surfaceKey);
        abort_unless($definition !== null, 403);
        if (($definition['office'] ?? null) === 'custom') {
            abort_unless(is_string($office) && $office === $scope->office, 403);
        } elseif (is_string($office)) {
            abort_unless($office === $definition['office'], 403);
        }
        $effectiveOffice = ($definition['office'] ?? null) === 'custom'
            ? ($office ?? $scope->office)
            : $definition['office'];
        $authorizationScope = $pinned['authorization_scope'] ?? null;
        if ($effectiveOffice === 'program') {
            abort_unless(is_array($authorizationScope), 403);
        }
        if (is_array($authorizationScope)) {
            abort_unless(array_key_exists('office', $authorizationScope)
                && $authorizationScope['office'] === $scope->office, 403);
            if (($authorizationScope['office'] ?? null) === 'program' && $effectiveOffice === 'program') {
                $pinnedProgramCodes = $authorizationScope['program_codes'] ?? null;
                abort_unless(is_array($pinnedProgramCodes)
                    && $pinnedProgramCodes !== []
                    && array_is_list($pinnedProgramCodes)
                    && count(array_filter($pinnedProgramCodes, 'is_string')) === count($pinnedProgramCodes), 403);
                foreach ($pinnedProgramCodes as $programCode) {
                    abort_unless(in_array($programCode, $scope->programCodes, true), 403);
                }
            } else {
                abort_unless(array_key_exists('program_codes', $authorizationScope)
                    && $authorizationScope['program_codes'] === null, 403);
            }
        }
        $this->authorizePrintScope($authorizer, $user, $surfaceKey, is_string($grain) ? $grain : null, $attemptIds);
    }

    /**
     * @return array{office:?string,program_codes:?list<string>}
     */
    private function captureDocumentAuthorizationScope(
        User $user,
        string $surfaceKey,
        ?ReportTemplate $template
    ): array {
        $actorScope = $user->actorScope();
        $definition = DocumentSurfaceRegistry::definition($surfaceKey);
        $effectiveOffice = ($definition['office'] ?? null) === 'custom'
            ? ($template?->office ?? $actorScope->office)
            : ($definition['office'] ?? null);
        $programCodes = $effectiveOffice === 'program' && $actorScope->office === 'program'
            ? array_values(array_unique($actorScope->programCodes))
            : null;

        return [
            'office' => $actorScope->office,
            'program_codes' => $programCodes,
        ];
    }

    /**
     * @param  array{attempt_ids?: list<int>, cycle_id?: int|null, program_code?: string|null, department_code?: string|null, session_id?: int|null}  $scope
     * @param  array{office:?string,program_codes:?list<string>}  $authorizationScope
     */
    private function authorizeRequestedProgramScope(
        string $surfaceKey,
        array $scope,
        array $authorizationScope,
        ?ReportTemplate $template
    ): void {
        $definition = DocumentSurfaceRegistry::definition($surfaceKey);
        $effectiveOffice = ($definition['office'] ?? null) === 'custom'
            ? ($template?->office ?? $authorizationScope['office'])
            : ($definition['office'] ?? null);
        if ($authorizationScope['office'] !== 'program' || $effectiveOffice !== 'program') {
            return;
        }

        $programCodes = $authorizationScope['program_codes'];
        abort_unless(is_array($programCodes) && $programCodes !== [], 403);
        if (($scope['program_code'] ?? null) !== null) {
            abort_unless(in_array($scope['program_code'], $programCodes, true), 403);
        }
    }

    public function markPrinted(Request $request, CapabilityAuthorizer $authorizer, RecordAuditEvent $audit): JsonResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $validated = $request->validate([
            'template_id' => ['required', 'integer'],
            'attempt_ids' => ['nullable', 'array'],
            'attempt_ids.*' => ['integer'],
            'filename' => ['required', 'string', 'max:255'],
        ]);
        $template = ReportTemplate::query()->find((int) $validated['template_id']);
        abort_if($template === null, 422, 'Unknown or unavailable document surface.');
        $this->authorizePrintScope($authorizer, $user, (string) $template->surface_key);

        $attemptIds = array_values(array_unique(array_map('intval', $validated['attempt_ids'] ?? [])));
        if ($user->applicantAccount()->exists() && $attemptIds !== []) {
            $identityId = ApplicantScope::identityIdForUser($user);
            abort_unless($identityId !== null, 403);
            abort_unless(
                AdmissionAttempt::query()
                    ->whereIn('id', $attemptIds)
                    ->where('applicant_identity_id', $identityId)
                    ->count() === count($attemptIds),
                403,
            );
        }

        $event = $audit->handle('document_template.printed', [
            'institution_id' => $user->actorScope()->institutionId,
            'template_id' => $template->id,
            'surface_key' => $template->surface_key,
            'attempt_ids' => $attemptIds,
            'filename' => $validated['filename'],
        ], (string) $user->getAuthIdentifier());

        return response()->json([
            'receipt_id' => $event->id,
            'printed_at' => $event->created_at?->toIso8601String() ?? now()->toIso8601String(),
            'actor_name' => $user->name,
        ]);
    }

    private function authorizeTemplate(User $user, ?ReportTemplate $template): void
    {
        if ($template?->institution_id !== null) {
            abort_unless((int) $template->institution_id === (int) $user->actorScope()->institutionId, 403);
        }

        if (
            $user->applicantAccount()->exists()
            && in_array($template?->surface_key, ['admission_slip', 'clearance_slip', IcatApplicationFormContext::SURFACE_KEY], true)
        ) {
            return;
        }
        if ($template?->surface_key === 'custom_document' && $template->office !== null) {
            abort_unless($template->office === $user->actorScope()->office, 403);
        }
    }

    private function authorizeStudentPrintScope(CapabilityAuthorizer $authorizer, User $user, ?string $surfaceKey = null, array $attemptIds = []): void
    {
        if (
            $user->applicantAccount()->exists()
            && in_array($surfaceKey, ['admission_slip', 'clearance_slip', IcatApplicationFormContext::SURFACE_KEY], true)
        ) {
            $identityId = ApplicantScope::identityIdForUser($user);
            abort_unless($identityId !== null, 403);
            if ($attemptIds !== []) {
                abort_unless(
                    AdmissionAttempt::query()
                        ->whereIn('id', $attemptIds)
                        ->where('applicant_identity_id', $identityId)
                        ->count() === count(array_unique($attemptIds)),
                    403,
                );
            }

            return;
        }

        $registrarAllowed = $authorizer->allowsAny($user, [
            CapabilityCatalog::REGISTRAR_APPLICATIONS_VIEW,
            CapabilityCatalog::REGISTRAR_REPORTS_VIEW,
            CapabilityCatalog::REGISTRAR_ADMISSION_CLEARANCE_CONFIRM,
        ]);
        $guidanceAllowed = $user->actorScope()->office === 'guidance'
            && $authorizer->allowsAny($user, [
                CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE,
                CapabilityCatalog::GUIDANCE_REPORTS_VIEW,
                CapabilityCatalog::GUIDANCE_SCORING_MANUAL,
                CapabilityCatalog::GUIDANCE_SCORING_OMR,
                CapabilityCatalog::GUIDANCE_SCORING_IMPORT,
                CapabilityCatalog::GUIDANCE_ASSESSMENT_CATALOG,
            ]);

        abort_unless($registrarAllowed || $guidanceAllowed, 403);
    }

    private function authorizePrintScope(
        CapabilityAuthorizer $authorizer,
        User $user,
        ?string $surfaceKey,
        ?string $grain = null,
        array $attemptIds = []
    ): void {
        $applicantAllowed = $user->applicantAccount()->exists()
            && in_array($surfaceKey, ['admission_slip', 'clearance_slip', IcatApplicationFormContext::SURFACE_KEY], true);
        $allowed = $applicantAllowed || ($surfaceKey !== null && DocumentSurfaceRegistry::canViewSurface($authorizer, $user, $surfaceKey));
        if (! $allowed && in_array($surfaceKey, ['admission_slip', 'clearance_slip', IcatApplicationFormContext::SURFACE_KEY], true)) {
            $allowed = $authorizer->allows($user, CapabilityCatalog::REGISTRAR_APPLICATIONS_VIEW);
        }
        abort_unless($allowed, 403);

        if ($grain === MountSlotRegistry::GRAIN_STUDENT) {
            $this->authorizeStudentPrintScope($authorizer, $user, $surfaceKey, $attemptIds);
        }
    }

    /**
     * @return array{0: string, 1: float}
     */
    private function resolveTemplateHtml(
        ?ReportTemplate $template,
        ?DocumentSurfaceInterface $surface,
        DocumentBlueprintCompiler $compiler,
        string $paperSize,
        string $orientation
    ): array {
        $marginMm = 12.0;
        if ($template !== null) {
            if (is_array($template->builder_json) && ! empty($template->builder_json['components'])) {
                $marginMm = (float) ($template->builder_json['page']['margin_mm'] ?? 12.0);
                if (is_string($template->compiled_html) && trim($template->compiled_html) !== '') {
                    return [$template->compiled_html, $marginMm];
                }

                $document = ResultSheetBuilderSchema::normalize($template->builder_json);
                $compiled = $compiler->compile($document);
                $html = is_array($compiled) ? (string) ($compiled['html'] ?? '') : (string) $compiled;
                if (trim($html) !== '') {
                    return [$html, $marginMm];
                }
            }

            foreach ([$template->compiled_html, $template->content] as $html) {
                if (is_string($html) && trim($html) !== '') {
                    return [$html, $marginMm];
                }
            }
        }

        if ($surface !== null) {
            $blueprint = $surface->defaultBlueprint($paperSize, $orientation);
            $marginMm = (float) ($blueprint['page']['margin_mm'] ?? 12.0);
            $document = ResultSheetBuilderSchema::normalize($blueprint);
            $compiled = $compiler->compile($document);
            $html = is_array($compiled) ? (string) ($compiled['html'] ?? '') : (string) $compiled;
            if (trim($html) !== '') {
                return [$html, $marginMm];
            }
        }

        abort(422, 'The selected document template has no printable HTML source.');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSessionContext(int $sessionId, string $sessionKind, ?ReportTemplate $template, User $user): array
    {
        if ($sessionKind === 'consultation') {
            $session = ConsultationSession::query()->with(['room', 'academicCycle.institution'])->find($sessionId);
            abort_if($session === null, 404);
            abort_unless($session->academicCycle?->institution_id === $user->actorScope()->institutionId, 403);
            abort_unless(in_array($session->status, [
                ConsultationSession::STATUS_PUBLISHED,
                ConsultationSession::STATUS_IN_PROGRESS,
                ConsultationSession::STATUS_COMPLETED,
            ], true), 422, 'Publish the Release Day session schedule before printing official session rosters.');
            $attemptIds = ConsultationAssignment::query()
                ->where('consultation_session_id', $sessionId)
                ->whereIn('status', [ConsultationAssignment::STATUS_ASSIGNED, ConsultationAssignment::STATUS_CONSULTED])
                ->whereHas('admissionAttempt', static fn ($query) => $query->forWorkspace())
                ->orderBy('id')
                ->pluck('admission_attempt_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();
        } else {
            $session = ExamSession::query()->with(['room', 'academicCycle.institution'])->find($sessionId);
            abort_if($session === null, 404);
            abort_unless($session->academicCycle?->institution_id === $user->actorScope()->institutionId, 403);
            abort_unless(in_array($session->status, [
                ExamSession::STATUS_PUBLISHED,
                ExamSession::STATUS_IN_PROGRESS,
                ExamSession::STATUS_COMPLETED,
            ], true), 422, 'Publish the exam session schedule before printing official session rosters.');
            $attemptIds = ExamAssignment::query()
                ->where('exam_session_id', $sessionId)
                ->whereIn('status', ExamAssignment::ACTIVE_STATUSES)
                ->whereHas('admissionAttempt', static fn ($query) => $query->forWorkspace())
                ->orderBy('id')
                ->pluck('admission_attempt_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();
        }

        $attempts = AdmissionAttempt::query()
            ->forWorkspace()
            ->with([
                'identity',
                'academicCycle.institution',
                'examAssignments.examSession.room',
                'consultationAssignments.consultationSession.room',
                'consultationDecisions.counselor',
                'resultDocuments.releases',
                'latestClearanceReceipt.confirmedBy',
                'latestClearanceReceipt.program',
            ])
            ->whereIn('id', $attemptIds)
            ->orderBy('id')
            ->get();
        $rows = $attempts->values()->map(function (AdmissionAttempt $attempt, int $index) use ($template, $user, $sessionId, $sessionKind): array {
            $student = $this->buildStudentContext($attempt, $index + 1, $template, $user);
            $consultationAssignment = $sessionKind === 'consultation'
                ? $attempt->consultationAssignments
                    ->where('consultation_session_id', $sessionId)
                    ->whereIn('status', [ConsultationAssignment::STATUS_ASSIGNED, ConsultationAssignment::STATUS_CONSULTED])
                    ->sortByDesc('id')
                    ->first()
                : null;
            $appointmentStatus = $sessionKind === 'consultation'
                ? ($consultationAssignment !== null ? ucfirst((string) $consultationAssignment->status) : 'Unscheduled')
                : $student['release_appointment_status'];
            $seatNumber = 'Seat '.($index + 1);

            return [
                ...$student,
                'row_no' => $index + 1,
                'seat_label' => $seatNumber,
                'seat_number' => $seatNumber,
                'appointment_status' => $appointmentStatus,
                'consultation_decision' => $student['consultation_decision'],
                'result_issued_status' => $student['result_issued_status'],
                'signature' => '',
            ];
        })->all();
        $date = $session instanceof ConsultationSession ? $session->scheduled_at : $session->starts_at;
        $institution = $session->academicCycle?->institution;
        $roomName = (string) ($session->room?->name ?? $session->room?->code ?? '');

        return [
            'session_id' => $sessionId,
            'session_kind' => $sessionKind,
            'session_code' => (string) $session->code,
            'session_label' => (string) ($session->label ?? $session->code),
            'session_title' => (string) ($session->label ?? $session->code),
            'exam_date' => $date?->format('F j, Y') ?? '',
            'time_slot' => $date?->format('g:i A') ?? '',
            'release_session_code' => $sessionKind === 'consultation' ? (string) $session->code : '',
            'release_date' => $sessionKind === 'consultation' ? ($date?->format('F j, Y') ?? '') : '',
            'release_time_window' => $sessionKind === 'consultation' ? ($date?->format('g:i A') ?? '') : '',
            'release_room_name' => $sessionKind === 'consultation' ? $roomName : '',
            'room_name' => $roomName,
            'institution_name' => (string) ($institution?->name ?? 'Institution'),
            'academic_cycle_name' => (string) ($session->academicCycle?->staffLabel() ?? 'Current Cycle'),
            'generated_at' => now()->format('F j, Y g:i A'),
            'report_date' => now()->format('F j, Y'),
            'prepared_by_name' => $user->name,
            'prepared_by' => $user->name,
            'session_examinees' => $rows,
            'examinees' => $rows,
            'consultation_or_placement_roster' => $sessionKind === 'consultation' ? $rows : [],
            'row_count' => count($rows),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildStudentContext(AdmissionAttempt $attempt, int $rowNo, ?ReportTemplate $template = null, ?User $user = null): array
    {
        $identity = $attempt->identity;
        $referenceCode = (string) $attempt->reference_code;
        $firstName = (string) ($identity?->first_name ?? '');
        $familyName = (string) ($identity?->last_name ?? '');
        $applicantName = trim($firstName.' '.$familyName) ?: $referenceCode;
        $programCode = (string) ($attempt->preferred_program_code ?: $attempt->program_preference_1_code ?: '');
        $clearanceReceipt = $attempt->latestClearanceReceipt;
        $documentProgramCode = (string) ($clearanceReceipt?->program?->code ?? $programCode);
        $admissionStatus = ucfirst(str_replace('_', ' ', (string) $attempt->status));
        $gwa = $attempt->gwa === null ? '' : number_format((float) $attempt->gwa, 2);

        /** @var ExamAssignment|null $activeAssignment */
        $activeAssignment = $attempt->examAssignments->first(static fn (ExamAssignment $assignment): bool => $assignment->isActive())
            ?? $attempt->examAssignments->first();
        $examSession = $activeAssignment?->examSession;
        $institution = $attempt->academicCycle?->institution;

        $consultationAssignment = $attempt->consultationAssignments
            ->whereIn('status', [ConsultationAssignment::STATUS_ASSIGNED, ConsultationAssignment::STATUS_CONSULTED])
            ->sortByDesc('id')
            ->first()
            ?? $attempt->consultationAssignments
                ->where('status', ConsultationAssignment::STATUS_CANCELLED)
                ->sortByDesc('id')
                ->first();
        $consultationSession = $consultationAssignment?->consultationSession;
        $latestDecision = $attempt->consultationDecisions
            ->sortBy([['version', 'desc'], ['id', 'desc']])
            ->first();
        $currentResultDoc = $attempt->resultDocuments->firstWhere('id', $attempt->current_result_document_id)
            ?? $attempt->resultDocuments
                ->whereIn('status', [ResultDocument::STATUS_READY, ResultDocument::STATUS_DRAFT])
                ->sortByDesc('id')
                ->first();
        $currentRelease = $currentResultDoc?->releases
            ->first(static fn (ResultRelease $release): bool => $release->is_current
                && $release->released_at !== null
                && $release->unreleased_at === null
                && $release->superseded_at === null);
        $locatorQrToken = ApplicantQrCode::issue($attempt);
        $locatorQrUrl = ApplicantQrCode::entryUrl($attempt);
        $qrPng = (new DynamicAssetResolutionService)->renderVerificationQr($locatorQrUrl, 400, 4);
        $qrDataUri = 'data:image/png;base64,'.base64_encode($qrPng);

        return [
            'applicant_reference' => $referenceCode,
            'reference_code' => $referenceCode,
            'applicant_no' => $referenceCode,
            'applicant_number' => $referenceCode,
            'examinee_number' => ApplicantReference::paddedDigits($referenceCode, $attempt->academicCycle) ?? $referenceCode,
            'sequence_number' => ApplicantReference::compactNumber($referenceCode, $attempt->academicCycle) ?? $referenceCode,
            'applicant_name' => $applicantName,
            'first_name' => $firstName,
            'family_name' => $familyName,
            ...TemplateShortValue::fields(
                $attempt->last_school_enrolled,
                $attempt->strand,
            ),
            'strand' => (string) ($attempt->strand ?? ''),
            'strand_or_prev_course' => (string) ($attempt->strand ?? ''),
            'gwa' => $gwa,
            'program_code' => $documentProgramCode,
            'course_applied_code' => $programCode,
            'admission_status' => $admissionStatus,
            'academic_cycle' => (string) ($attempt->academicCycle?->staffLabel() ?? ''),
            'institution_name' => $institution?->name ?? 'Institution',
            'academic_cycle_name' => $attempt->academicCycle?->name ?? 'Current Cycle',
            'prepared_by_name' => $user?->name ?? 'Authorized Staff',
            'document_title' => $template?->name ?? 'Office Document',
            'custom_heading' => $template?->name ?? 'Office Document',
            'custom_note' => '',
            'shs_strand' => $attempt->strand ?? 'N/A',
            'gpa_or_gwa' => $attempt->gwa !== null ? number_format((float) $attempt->gwa, 2) : 'N/A',
            'application_status' => (string) ($attempt->status ?? 'pending'),
            'clearance_reference_no' => $clearanceReceipt?->receipt_number ?? $attempt->reference_code,
            'first_choice_program' => $attempt->preferred_program_code ?? 'N/A',
            'recommended_program' => $attempt->preferred_program_code ?? 'N/A',
            'counselor_decision' => (string) ($attempt->status ?? 'Advised'),
            'report_date' => now()->format('F j, Y'),
            'generated_at' => now()->format('F j, Y'),
            'exam_date' => $examSession?->starts_at?->format('F j, Y') ?? '',
            'exam_time' => $examSession?->starts_at?->format('g:i A') ?? '',
            'exam_time_window' => $examSession?->starts_at?->format('g:i A') ?? '',
            'release_session_code' => (string) ($consultationSession?->code ?? ''),
            'release_date' => $consultationSession?->scheduled_at?->format('F j, Y') ?? '',
            'release_time_window' => $consultationSession?->scheduled_at?->format('g:i A') ?? '',
            'release_room_name' => (string) ($consultationSession?->room?->name ?? $consultationSession?->room?->code ?? ''),
            'release_appointment_status' => $consultationAssignment !== null ? ucfirst((string) $consultationAssignment->status) : 'Unscheduled',
            'consultation_decision' => (string) ($latestDecision?->decision_type
                ? ucfirst(str_replace('_', ' ', $latestDecision->decision_type))
                : ''),
            'counselor_name' => (string) ($latestDecision?->counselor?->name ?? ''),
            'endorsed_program_name' => (string) ($attempt->preferred_program_code ?? ''),
            'result_readiness_status' => $currentResultDoc !== null ? ucfirst((string) $currentResultDoc->status) : 'Not Prepared',
            'result_issued_status' => $currentRelease !== null ? 'Issued' : 'Not Issued',
            'result_issued_at' => $currentRelease?->released_at?->format('F j, Y g:i A') ?? '',
            'clearance_status' => $clearanceReceipt?->status === AdmissionClearanceReceipt::STATUS_CONFIRMED
                ? 'Confirmed'
                : '',
            'receipt_number' => (string) ($clearanceReceipt?->receipt_number ?? ''),
            'confirmed_at' => $clearanceReceipt?->confirmed_at?->format('F j, Y g:i A') ?? '',
            'verified_by' => (string) ($clearanceReceipt?->confirmedBy?->name ?? ''),
            'applicant_locator_qr' => $qrDataUri,
            'verification_qr' => $qrDataUri,
            'qr_code_svg' => (new OmrQrCodeRenderer)->svg($locatorQrUrl, 240),
            'qr' => $locatorQrToken,
            'verification_code' => $locatorQrToken,
            'qualifiers' => [[
                'row_no' => $rowNo,
                'reference_code' => $referenceCode,
                'applicant_name' => $applicantName,
                'strand' => (string) ($attempt->strand ?? ''),
                'gwa' => $gwa,
                'program_code' => $programCode,
                'admission_status' => $admissionStatus,
                'accepted_at' => $attempt->accepted_at?->format('Y-m-d') ?? '',
            ]],
        ];
    }
}
