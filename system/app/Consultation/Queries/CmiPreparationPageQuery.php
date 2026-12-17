<?php

namespace App\Consultation\Queries;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Consultation\Support\CmiPreparationSessionAccess;
use App\Consultation\Support\ConsultationSessionPresenter;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\CmiPairWork;
use App\Models\Admission\CmiSessionPreparation;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;

final readonly class CmiPreparationPageQuery
{
    private const PER_PAGE = 2;

    public function __construct(
        private CmiPreparationSessionAccess $sessionAccess,
        private CapabilityAuthorizer $capabilities,
        private GovernanceAuthorizer $governance,
        private ConsultationSessionPresenter $presenter,
    ) {}

    /** @return array<string,mixed> */
    public function execute(User $actor, ConsultationSession $session, int $page): array
    {
        $scope = $this->sessionAccess->authorize($actor, $session);
        $freshSession = $scope['session'];
        $cycle = $scope['cycle'];
        $institutionId = $scope['institution_id'];
        $assignments = ConsultationAssignment::query()
            ->active()
            ->where('consultation_session_id', $freshSession->getKey())
            ->whereHas('admissionAttempt', fn ($query) => $query
                ->where('institution_id', $institutionId)
                ->where('academic_cycle_id', $cycle->getKey())
                ->forWorkspace())
            ->with(['admissionAttempt.identity'])
            ->orderBy('admission_attempt_id')
            ->orderBy('id')
            ->paginate(self::PER_PAGE, ['*'], 'page', max(1, $page));

        $programAuthority = $assignments->isEmpty()
            ? collect()
            : Program::query()
                ->where('institution_id', $institutionId)
                ->where('is_active', true)
                ->where('is_admission_offered', true)
                ->orderBy('code')
                ->orderBy('id')
                ->get()
                ->map(fn (Program $program): array => [
                    'id' => (int) $program->getKey(),
                    'view' => $this->governance->allows(
                        $actor,
                        CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW,
                        $program,
                        $cycle,
                    ),
                    'preview' => $this->governance->allows(
                        $actor,
                        CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW,
                        $program,
                        $cycle,
                    ),
                ]);
        $authorizedProgramIds = $programAuthority
            ->filter(static fn (array $program): bool => $program['view'])
            ->pluck('id')
            ->all();
        $hasAllCoordinatorCourseAuthority = $programAuthority->isNotEmpty()
            && $programAuthority->every(static fn (array $program): bool => $program['view'] && $program['preview']);
        $students = [];
        foreach ($assignments as $assignment) {
            $attempt = $assignment->admissionAttempt;
            if ($attempt === null) {
                continue;
            }

            $students[] = [
                'attempt_id' => (int) $attempt->getKey(),
                'assignment_id' => (int) $assignment->getKey(),
                'application_no' => (string) $attempt->reference_code,
                'applicant_name' => $this->presenter->attemptName($attempt),
                'course_statuses' => [],
                'course_status_urls' => $this->authorizedCourseStatusUrls($actor, $attempt, $cycle, $authorizedProgramIds),
            ];
        }

        $pendingPairs = CmiPairWork::query()
            ->where('consultation_session_id', $freshSession->getKey())
            ->where(function ($query): void {
                $query->where('state', CmiPairWork::STATE_QUEUED)
                    ->orWhere(fn ($running) => $running
                        ->where('state', CmiPairWork::STATE_PROCESSING)
                        ->whereNotNull('claim_expires_at')
                        ->where('claim_expires_at', '>', now()));
            })
            ->whereHas('consultationAssignment', fn ($query) => $query
                ->active()
                ->where('consultation_session_id', $freshSession->getKey()))
            ->count();
        $pageAttemptIds = array_column($students, 'attempt_id');
        $pendingCoursePairs = [];
        if ($pageAttemptIds !== []) {
            $authorizedCourseKeys = [];
            foreach ($students as $student) {
                foreach ($student['course_status_urls'] as $entry) {
                    $authorizedCourseKeys[$student['attempt_id'].':'.$entry['program_id']] = true;
                }
            }

            $pendingCoursePairs = CmiPairWork::query()
                ->where('consultation_session_id', $freshSession->getKey())
                ->whereIn('admission_attempt_id', $pageAttemptIds)
                ->where(fn ($query) => $query->where('state', CmiPairWork::STATE_QUEUED)
                    ->orWhere(fn ($running) => $running
                        ->where('state', CmiPairWork::STATE_PROCESSING)
                        ->whereNotNull('claim_expires_at')
                        ->where('claim_expires_at', '>', now())))
                ->whereHas('consultationAssignment', fn ($query) => $query
                    ->active()
                    ->where('consultation_session_id', $freshSession->getKey())
                    ->whereColumn('consultation_assignments.admission_attempt_id', 'cmi_pair_works.admission_attempt_id'))
                ->get(['admission_attempt_id', 'program_id'])
                ->map(static fn (CmiPairWork $work): array => [
                    'attempt_id' => (int) $work->admission_attempt_id,
                    'program_id' => (int) $work->program_id,
                ])
                ->filter(fn (array $pair): bool => isset($authorizedCourseKeys[$pair['attempt_id'].':'.$pair['program_id']]))
                ->values()
                ->all();
        }
        $sessionPreparation = CmiSessionPreparation::query()
            ->where('consultation_session_id', $freshSession->getKey())
            ->latest('id')
            ->first();
        $sessionPreparationIsCurrent = $sessionPreparation !== null
            && $freshSession->status === ConsultationSession::STATUS_PUBLISHED
            && (int) $sessionPreparation->published_version === (int) $freshSession->version;
        $hasCurrentCaseAuthority = ($actor->actorScope()->office === 'guidance' || $actor->isInstitutionalSuperadmin())
            && ($this->capabilities->decideFresh($actor, CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE, [
                'institution_id' => $institutionId,
                'office' => 'guidance',
            ])->allowed
                || $this->capabilities->decideFresh($actor, CapabilityCatalog::GUIDANCE_SELECTION_MANAGE, [
                    'institution_id' => $institutionId,
                    'office' => 'guidance',
                ])->allowed);
        $activeAssignmentCount = ConsultationAssignment::query()
            ->active()
            ->where('consultation_session_id', $freshSession->getKey())
            ->count();
        $authorizedAssignmentCount = ConsultationAssignment::query()
            ->active()
            ->where('consultation_session_id', $freshSession->getKey())
            ->whereHas('admissionAttempt', fn ($query) => $query
                ->where('institution_id', $institutionId)
                ->where('academic_cycle_id', $cycle->getKey())
                ->where('status', AdmissionAttempt::STATUS_ACCEPTED)
                ->forWorkspace())
            ->count();
        $canViewDetailedSessionProgress = $sessionPreparation !== null
            && (int) $sessionPreparation->actor_id === (int) $actor->getKey()
            && $hasCurrentCaseAuthority
            && $hasAllCoordinatorCourseAuthority
            && $activeAssignmentCount > 0
            && $authorizedAssignmentCount === $activeAssignmentCount;
        $canResumeSessionPreparation = $canViewDetailedSessionProgress
            && $sessionPreparationIsCurrent
            && $sessionPreparation->state === CmiSessionPreparation::STATE_FAILED
            && in_array($sessionPreparation->reason, [
                'coordinator_failed',
                'authority_or_assignment_revoked',
                'preparation_budget_incompatible',
                'actor_scope_unavailable',
                'preparation_queue_unavailable',
            ], true);
        $resumePreparationUrl = $canResumeSessionPreparation
            ? route('consultation.sessions.cmi-preparation.resume', [
                'session' => $freshSession->getKey(),
                'preparation' => $sessionPreparation->getKey(),
            ], false)
            : null;

        return [
            'session' => [
                'id' => (int) $freshSession->getKey(),
                'code' => (string) $freshSession->code,
                'status' => (string) $freshSession->status,
                'version' => (int) $freshSession->version,
                'academic_cycle_id' => (int) $cycle->getKey(),
                'cycle_label' => $cycle->name ?: trim((string) $cycle->school_year.' '.(string) $cycle->semester),
                'scheduled_at' => $freshSession->scheduled_at?->toIso8601String(),
            ],
            'students' => [
                'data' => $students,
                'current_page' => $assignments->currentPage(),
                'last_page' => $assignments->lastPage(),
                'per_page' => self::PER_PAGE,
                'total' => $assignments->total(),
            ],
            'summary' => [
                'total_students' => $assignments->total(),
                'pending_pairs' => $canViewDetailedSessionProgress ? (int) $pendingPairs : count($pendingCoursePairs),
                'pending_pairs_scope' => $canViewDetailedSessionProgress ? 'session' : 'page',
                'pending_course_pairs' => $pendingCoursePairs,
            ],
            'session_preparation' => $canViewDetailedSessionProgress ? [
                'available' => true,
                'id' => (int) $sessionPreparation->getKey(),
                'state' => (string) $sessionPreparation->state,
                'failure_message' => $sessionPreparation->state === CmiSessionPreparation::STATE_FAILED
                    ? $this->sessionPreparationFailureMessage($sessionPreparation->reason)
                    : null,
                'assignment_ceiling_id' => $sessionPreparation->assignment_ceiling_id,
                'published_version' => (int) $sessionPreparation->published_version,
                'is_current' => $sessionPreparationIsCurrent,
                'can_resume' => $canResumeSessionPreparation,
                'last_assignment_id' => $sessionPreparation->last_assignment_id,
                'assignments_processed' => (int) $sessionPreparation->assignments_processed,
                'eligible_pair_count' => (int) $sessionPreparation->eligible_pair_count,
                'queued_pair_count' => (int) $sessionPreparation->queued_pair_count,
                'skipped_current_count' => (int) $sessionPreparation->skipped_current_count,
                'held_pair_count' => (int) $sessionPreparation->held_pair_count,
                'started_at' => $sessionPreparation->started_at?->toIso8601String(),
                'resume_url' => $resumePreparationUrl,
                'finished_at' => $sessionPreparation->finished_at?->toIso8601String(),
            ] : ($sessionPreparation === null ? null : ['available' => false]),
            'preview_url' => route('consultation.sessions.cmi-preparation.preview', ['session' => $freshSession->getKey()], false),
            'prepare_url' => route('consultation.sessions.cmi-preparation.prepare', ['session' => $freshSession->getKey()], false),
        ];
    }

    /**
     * @return list<array{program_id:int,url:string}>
     */
    private function authorizedCourseStatusUrls(User $actor, AdmissionAttempt $attempt, AcademicCycle $cycle, array $authorizedProgramIds): array
    {
        $freshAttempt = AdmissionAttempt::query()
            ->whereKey($attempt->getKey())
            ->where('institution_id', $cycle->institution_id)
            ->where('academic_cycle_id', $cycle->getKey())
            ->forWorkspace()
            ->first();
        if ($freshAttempt === null || $freshAttempt->status !== AdmissionAttempt::STATUS_ACCEPTED) {
            return [];
        }

        $scope = $actor->actorScope();
        if (($scope->office !== 'guidance' && ! $actor->isInstitutionalSuperadmin())
            || (! $this->capabilities->decideFresh($actor, CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE, [
                'institution_id' => (int) $freshAttempt->institution_id,
                'office' => 'guidance',
            ])->allowed
                && ! $this->capabilities->decideFresh($actor, CapabilityCatalog::GUIDANCE_SELECTION_MANAGE, [
                    'institution_id' => (int) $freshAttempt->institution_id,
                    'office' => 'guidance',
                ])->allowed)) {
            return [];
        }

        return array_map(
            static fn (int $programId): array => [
                'program_id' => $programId,
                'url' => route('admission-support.cmi.course-status', [
                    'attempt' => $freshAttempt->getKey(),
                    'program' => $programId,
                ], false),
            ],
            $authorizedProgramIds,
        );
    }

    private function sessionPreparationFailureMessage(?string $reason): string
    {
        return match ($reason) {
            'actor_scope_unavailable' => 'The publisher’s current authority could not be confirmed. Restore Guidance session-planning and CMI case/course access, then resume if offered.',
            'authority_or_assignment_revoked' => 'A session assignment or case authority changed before dispatch finished. Review current assignments and access, then resume if offered.',
            'coordinator_failed' => 'The background dispatch stopped unexpectedly. Resume the failed dispatch if offered; otherwise contact support.',
            'preparation_budget_incompatible' => 'The CMI worker configuration failed its safety checks. Ask an administrator to restore the approved configuration, then resume.',
            'preparation_queue_unavailable' => 'The CMI preparation queue is unavailable. Ask an administrator to restore it, then resume.',
            'published_session_changed' => 'The session changed during dispatch. This request is historical; review the current session and its course states.',
            default => 'The dispatch stopped for a reason that cannot be displayed. Review current session and course states or contact support.',
        };
    }
}
