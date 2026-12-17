<?php

namespace App\Admission\Queries;

use App\Assessment\Support\GradingRoster;
use App\Assessment\Support\IndividualScoringReadiness;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Consultation\Support\ConsultationPolicyResolver;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ProgramFollowUp;
use App\Models\Admission\ProgramPool;
use App\Models\Admission\ProgramPoolOption;
use App\Models\Admission\ProgramSelection;
use App\Models\Assessment\AssessmentResultSet;
use App\Models\Assessment\GradingSession;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationEncounter;
use App\Models\Consultation\ConsultationSession;
use App\Models\Examination\AssessmentAdministration;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\Release\ConsultationDecision;
use App\Models\Release\ResultDocument;
use App\Models\User;

final class GuidanceProgressCandidates
{
    public function __construct(
        private readonly CapabilityAuthorizer $authorizer,
        private readonly IndividualScoringReadiness $scoringReadiness,
        private readonly ConsultationPolicyResolver $consultationPolicies,
    ) {}

    /**
     * Return exact destination keys, null when authorized evidence is unresolved,
     * and an empty list only when the checked fact families prove no candidate.
     * Reads remain in the caller's consistent snapshot and never write.
     *
     * @param  list<string>  $destinations
     * @return list<string>|null
     */
    public function candidates(AdmissionAttempt $attempt, User $actor, array $destinations): ?array
    {
        $currentAttempt = AdmissionAttempt::query()
            ->forWorkspace()
            ->whereKey($attempt->getKey())
            ->where('institution_id', $attempt->institution_id)
            ->where('academic_cycle_id', $attempt->academic_cycle_id)
            ->where('status', AdmissionAttempt::STATUS_ACCEPTED)
            ->first([
                'id',
                'institution_id',
                'academic_cycle_id',
                'status',
                'current_result_document_id',
                'program_preference_1_code',
                'program_preference_2_code',
                'program_preference_3_code',
            ]);
        if ($currentAttempt === null) {
            return [];
        }

        $cycles = AcademicCycle::query()
            ->whereKey($currentAttempt->academic_cycle_id)
            ->where('institution_id', $currentAttempt->institution_id)
            ->where('is_active', true)
            ->limit(2)
            ->get(['id', 'institution_id', 'code']);
        if ($cycles->count() !== 1) {
            return [];
        }

        $freshActor = User::query()->with('staffProfile')->find($actor->getKey());
        if ($freshActor === null || $freshActor->staffProfile === null
            || ! $freshActor->staffProfile->isActive()
            || $freshActor->staffProfile->deactivated_at !== null) {
            return [];
        }

        $actorScope = $freshActor->actorScope();
        $cycle = $cycles->first();
        $scope = [
            'office' => 'guidance',
            'institution_id' => (int) $currentAttempt->institution_id,
            'cycle' => (string) $cycle->code,
        ];
        if ($actorScope->office !== 'guidance'
            || $actorScope->institutionId !== (int) $currentAttempt->institution_id
            || $actorScope->activeCycleCode !== $cycle->code) {
            return [];
        }

        $candidates = [];
        $scoringSessionIds = $this->destinationSessionIds($destinations, 'score_roster_');
        if ($scoringSessionIds !== []
            && $this->allowsFresh($freshActor, CapabilityCatalog::GUIDANCE_SCORING_MANUAL, $scope)) {
            $facts = $this->scoringCandidates($currentAttempt, $destinations, $scoringSessionIds);
            if ($facts === null) {
                return null;
            }
            array_push($candidates, ...$facts);
        }

        $resultSessionIds = $this->destinationSessionIds($destinations, 'result_document_');
        if (($resultSessionIds !== [] || $currentAttempt->current_result_document_id !== null)
            && $this->allowsFreshAny($freshActor, [
                CapabilityCatalog::GUIDANCE_RESULTS_PREPARE,
                CapabilityCatalog::GUIDANCE_RESULTS_RELEASE,
            ], $scope)) {
            $facts = $this->resultDocumentCandidates($currentAttempt, $destinations, $resultSessionIds);
            if ($facts === null) {
                return null;
            }
            array_push($candidates, ...$facts);
        }

        $canDecide = $this->allowsFresh($freshActor, CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE, $scope);
        $canSelect = $this->allowsFresh($freshActor, CapabilityCatalog::GUIDANCE_SELECTION_MANAGE, $scope);
        $canManageFollowUps = $this->allowsFresh($freshActor, CapabilityCatalog::GUIDANCE_FOLLOW_UP_MANAGE, $scope);
        if (($canDecide || $canSelect || $canManageFollowUps)
            && in_array('admission_support', $destinations, true)) {
            $facts = $this->counselingCandidates(
                $currentAttempt,
                $freshActor,
                $canDecide,
                $canSelect,
                $canManageFollowUps,
            );
            if ($facts === null) {
                return null;
            }
            array_push($candidates, ...$facts);
        }

        return array_values(array_unique($candidates));
    }

    /** @param array<string, mixed> $scope */
    private function allowsFresh(User $actor, string $capability, array $scope): bool
    {
        return $this->authorizer->decideFresh($actor, $capability, $scope)->allowed;
    }

    /** @param list<string> $capabilities @param array<string, mixed> $scope */
    private function allowsFreshAny(User $actor, array $capabilities, array $scope): bool
    {
        foreach ($capabilities as $capability) {
            if ($this->allowsFresh($actor, $capability, $scope)) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $destinations @return list<int> */
    private function destinationSessionIds(array $destinations, string $prefix): array
    {
        $ids = [];
        foreach ($destinations as $destination) {
            if (! str_starts_with($destination, $prefix)) {
                continue;
            }
            $suffix = substr($destination, strlen($prefix));
            if (ctype_digit($suffix) && (int) $suffix > 0 && (string) (int) $suffix === $suffix) {
                $ids[] = (int) $suffix;
            }
        }

        return array_values(array_unique($ids));
    }

    /** @param list<string> $destinations @param list<int> $sessionIds @return list<string>|null */
    private function scoringCandidates(AdmissionAttempt $attempt, array $destinations, array $sessionIds): ?array
    {
        $assignments = ExamAssignment::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->whereIn('exam_session_id', $sessionIds)
            ->active()
            ->whereHas('examSession', fn ($query) => $query
                ->where('academic_cycle_id', $attempt->academic_cycle_id)
                ->where('status', ExamSession::STATUS_COMPLETED)
                ->whereHas('academicCycle', fn ($cycle) => $cycle
                    ->where('institution_id', $attempt->institution_id)
                    ->where('is_active', true)))
            ->with(['examSession', 'attendanceRecord', 'submissionRecord'])
            ->limit(2)
            ->get();
        if ($assignments->isEmpty()) {
            return [];
        }
        if ($assignments->count() !== 1) {
            return null;
        }

        $assignment = $assignments->first();
        $session = $assignment->examSession;
        if ($session === null) {
            return null;
        }
        $key = 'score_roster_'.$session->getKey();
        if (! in_array($key, $destinations, true)) {
            return [];
        }
        if (! GradingRoster::isEligible($assignment)) {
            return null;
        }

        $gradingSessions = GradingSession::query()
            ->where('exam_session_id', $session->getKey())
            ->limit(2)
            ->get(['id', 'exam_session_id', 'status']);
        if ($gradingSessions->count() !== 1) {
            return null;
        }
        $grading = $gradingSessions->first();
        if (! in_array($grading->status, [
            GradingSession::STATUS_OPEN,
            GradingSession::STATUS_REVIEW,
            GradingSession::STATUS_FINALIZED,
        ], true)) {
            return null;
        }

        $administrations = AssessmentAdministration::query()
            ->where('exam_assignment_id', $assignment->getKey())
            ->where('admission_attempt_id', $attempt->getKey())
            ->active()
            ->limit(2)
            ->get(['id', 'binding_state']);
        if ($administrations->count() !== 1) {
            return null;
        }
        $administration = $administrations->first();

        $readiness = $this->scoringReadiness->forAttempt($attempt);
        if ((int) ($readiness['exam_session_id'] ?? 0) !== (int) $session->getKey()
            || (int) ($readiness['grading_session_id'] ?? 0) !== (int) $grading->getKey()
            || (int) ($readiness['administration_id'] ?? 0) !== (int) $administration->getKey()) {
            return null;
        }

        $state = $readiness['state'] ?? null;
        $complete = ($readiness['ready'] ?? false)
            && in_array($state, ['ready_to_finalize', 'frozen'], true);
        if ($grading->status === GradingSession::STATUS_FINALIZED
            || $administration->binding_state === AssessmentAdministration::STATE_FINALIZED
            || ($readiness['score_locked'] ?? false)) {
            return $complete ? [] : null;
        }

        $reason = $readiness['reason'] ?? null;
        if (($state === 'raw_incomplete' && in_array($reason, [
            'Incomplete scores: a required current raw metric is missing or invalid.',
            'Awaiting complete supplied final aptitude scores and source references.',
        ], true)) || ($state === 'awaiting_norm_conversion'
            && $reason === 'Awaiting approved norm conversion for the current required raw revisions.')) {
            return [$key];
        }
        if ($complete) {
            return [];
        }

        return null;
    }

    /** @param list<string> $destinations @param list<int> $sessionIds @return list<string>|null */
    private function resultDocumentCandidates(AdmissionAttempt $attempt, array $destinations, array $sessionIds): ?array
    {
        $documentId = $attempt->current_result_document_id;
        if ($documentId === null) {
            return [];
        }

        $assignmentsQuery = ExamAssignment::query()
            ->where('admission_attempt_id', $attempt->getKey());
        if ($sessionIds !== []) {
            $assignmentsQuery->whereIn('exam_session_id', $sessionIds);
        }
        $assignments = $assignmentsQuery
            ->active()
            ->whereHas('examSession', fn ($query) => $query
                ->where('academic_cycle_id', $attempt->academic_cycle_id)
                ->where('status', ExamSession::STATUS_COMPLETED)
                ->whereHas('academicCycle', fn ($cycle) => $cycle
                    ->where('institution_id', $attempt->institution_id)
                    ->where('is_active', true)))
            ->with(['examSession', 'attendanceRecord', 'submissionRecord'])
            ->limit(2)
            ->get();
        if ($assignments->isEmpty()) {
            return null;
        }
        if ($assignments->count() !== 1) {
            return null;
        }

        $assignment = $assignments->first();
        $session = $assignment->examSession;
        if ($session === null || ! GradingRoster::isEligible($assignment)) {
            return null;
        }
        $gradingSessions = GradingSession::query()
            ->where('exam_session_id', $session->getKey())
            ->limit(2)
            ->get(['id', 'exam_session_id']);
        if ($gradingSessions->count() !== 1) {
            return null;
        }
        $grading = $gradingSessions->first();

        $document = ResultDocument::query()
            ->whereKey($documentId)
            ->where('admission_attempt_id', $attempt->getKey())
            ->first(['id', 'admission_attempt_id', 'status', 'snapshot_payload_json']);
        if ($document === null || $document->status !== ResultDocument::STATUS_READY) {
            return null;
        }
        $resultSetId = $document->snapshot_payload_json['_assessment_result_set_id'] ?? null;
        if (is_int($resultSetId)) {
            if ($resultSetId < 1) {
                return null;
            }
        } elseif (is_string($resultSetId)
            && ctype_digit($resultSetId)
            && (int) $resultSetId > 0
            && (string) (int) $resultSetId === $resultSetId) {
            $resultSetId = (int) $resultSetId;
        } else {
            return null;
        }

        $administrations = AssessmentAdministration::query()
            ->where('exam_assignment_id', $assignment->getKey())
            ->where('admission_attempt_id', $attempt->getKey())
            ->active()
            ->limit(2)
            ->get(['id', 'binding_state']);
        if ($administrations->count() !== 1) {
            return null;
        }
        $administration = $administrations->first();

        $resultSets = AssessmentResultSet::query()
            ->where('administration_id', $administration->getKey())
            ->where('status', AssessmentResultSet::STATUS_FINALIZED)
            ->limit(2)
            ->get(['id', 'administration_id', 'exam_session_id', 'grading_session_id']);
        if ($resultSets->count() !== 1) {
            return null;
        }
        $resultSet = $resultSets->first();
        if ((int) $resultSet->getKey() !== (int) $resultSetId
            || (int) $resultSet->administration_id !== (int) $administration->getKey()
            || (int) $resultSet->exam_session_id !== (int) $session->getKey()
            || (int) $resultSet->grading_session_id !== (int) $grading->getKey()
            || (int) $grading->exam_session_id !== (int) $session->getKey()
            || $administration->binding_state !== AssessmentAdministration::STATE_FINALIZED) {
            return null;
        }
        $readiness = $this->scoringReadiness->forAttempt($attempt);
        if (($readiness['ready'] ?? false) !== true
            || ($readiness['state'] ?? null) !== 'frozen'
            || (int) ($readiness['exam_session_id'] ?? 0) !== (int) $session->getKey()
            || (int) ($readiness['grading_session_id'] ?? 0) !== (int) $grading->getKey()
            || (int) ($readiness['administration_id'] ?? 0) !== (int) $administration->getKey()
            || (int) ($readiness['result_set_id'] ?? 0) !== (int) $resultSet->getKey()) {
            return null;
        }

        $key = 'result_document_'.$session->getKey();

        return in_array($key, $destinations, true) ? [$key] : [];
    }

    /** @return list<string>|null */
    private function counselingCandidates(
        AdmissionAttempt $attempt,
        User $actor,
        bool $canDecide,
        bool $canSelect,
        bool $canManageFollowUps,
    ): ?array {
        $candidate = false;
        if ($canDecide) {
            $decisions = ConsultationDecision::query()
                ->where('admission_attempt_id', $attempt->getKey())
                ->orderByDesc('version')
                ->limit(2)
                ->get(['id', 'version', 'decision_type']);
            $current = $decisions->first();
            if ($current !== null && $decisions->count() > 1
                && (int) $current->version === (int) $decisions->last()->version) {
                return null;
            }
            if ($current !== null) {
                if (! in_array($current->decision_type, ['approve', 'modify', 'override', 'defer', 'refer'], true)) {
                    return null;
                }
                $candidate = in_array($current->decision_type, ['approve', 'modify', 'override', 'defer'], true);
            }
        }

        if ($canDecide && config('jitsi.online_consultation_enabled', false)) {
            $activeEncounter = $this->hasCurrentOnlineEncounter($attempt, $actor);
            if ($activeEncounter === null) {
                return null;
            }
            $candidate = $activeEncounter || $candidate;
        }
        if ($canManageFollowUps || $canSelect) {
            $hasActionableReferral = $this->hasActionableReferral($attempt);
            if ($hasActionableReferral === null) {
                return null;
            }
            $candidate = $candidate || $hasActionableReferral;
        }

        return $candidate ? ['admission_support'] : [];
    }

    private function hasActionableReferral(AdmissionAttempt $attempt): ?bool
    {
        $followUps = ProgramFollowUp::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->whereIn('status', ProgramFollowUp::OPEN_STATUSES)
            ->whereHas('program', fn ($program) => $program
                ->where('institution_id', $attempt->institution_id))
            ->with('program:id,institution_id,code')
            ->get(['id', 'program_id', 'program_pool_id']);
        if ($followUps->isEmpty()) {
            return false;
        }

        foreach ($followUps as $followUp) {
            $program = $followUp->program;
            if ($program === null || (int) $program->institution_id !== (int) $attempt->institution_id) {
                return null;
            }

            $isPreference = in_array($program->code, [
                $attempt->program_preference_1_code,
                $attempt->program_preference_2_code,
                $attempt->program_preference_3_code,
            ], true);

            if ($followUp->program_pool_id === null) {
                if (! $isPreference && $this->hasCurrentSelectionForProgram($attempt, $program) !== true) {
                    return null;
                }

                continue;
            }

            $pool = ProgramPool::query()
                ->whereKey($followUp->program_pool_id)
                ->where('admission_attempt_id', $attempt->getKey())
                ->first(['id']);
            if ($pool === null) {
                return null;
            }

            $optionCount = ProgramPoolOption::query()
                ->where('program_pool_id', $pool->getKey())
                ->where('program_id', $program->getKey())
                ->limit(2)
                ->get(['id'])
                ->count();
            if ($optionCount > 1) {
                return null;
            }
            if ($optionCount === 0 && ! $isPreference
                && $this->hasCurrentSelectionForProgram($attempt, $program) !== true) {
                return null;
            }
        }

        return true;
    }

    private function hasCurrentSelectionForProgram(AdmissionAttempt $attempt, Program $program): ?bool
    {
        $selections = ProgramSelection::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('program_id', $program->getKey())
            ->where('academic_cycle_id', $attempt->academic_cycle_id)
            ->whereIn('status', ProgramSelection::NON_TERMINAL_STATUSES)
            ->limit(2)
            ->get(['id', 'program_id', 'program_pool_id', 'program_pool_option_id']);
        if ($selections->isEmpty()) {
            return false;
        }
        if ($selections->count() !== 1) {
            return null;
        }

        $selection = $selections->first();
        $poolExists = ProgramPool::query()
            ->whereKey($selection->program_pool_id)
            ->where('admission_attempt_id', $attempt->getKey())
            ->exists();
        $optionCount = ProgramPoolOption::query()
            ->whereKey($selection->program_pool_option_id)
            ->where('program_pool_id', $selection->program_pool_id)
            ->where('program_id', $program->getKey())
            ->count();

        return $poolExists && $optionCount === 1 ? true : null;
    }

    private function hasCurrentOnlineEncounter(AdmissionAttempt $attempt, User $actor): ?bool
    {
        if ($attempt->current_result_document_id === null) {
            return false;
        }

        $now = now();
        $encounters = ConsultationEncounter::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('institution_id', $attempt->institution_id)
            ->where('counselor_user_id', $actor->getKey())
            ->where('medium', ConsultationEncounter::MEDIUM_ONLINE)
            ->whereIn('status', [
                ConsultationEncounter::STATUS_INVITED,
                ConsultationEncounter::STATUS_WAITING,
                ConsultationEncounter::STATUS_IN_PROGRESS,
            ])
            ->where('media_close_status', ConsultationEncounter::MEDIA_CLOSE_STATUS_NONE)
            ->where('access_starts_at', '<=', $now)
            ->where('access_ends_at', '>', $now)
            ->where('result_document_id', $attempt->current_result_document_id)
            ->whereHas('resultDocument', fn ($document) => $document
                ->where('id', $attempt->current_result_document_id)
                ->where('admission_attempt_id', $attempt->getKey())
                ->where('status', ResultDocument::STATUS_READY)
                ->whereColumn('result_documents.version', 'consultation_encounters.result_document_version'))
            ->with([
                'consultationSession:id,academic_cycle_id,status,published_at,scheduled_at',
                'consultationSession.academicCycle:id,institution_id',
                'consultationAssignment:id,admission_attempt_id,status,consultation_session_id',
            ])
            ->limit(2)
            ->get();
        if ($encounters->isEmpty()) {
            return false;
        }
        if ($encounters->count() !== 1) {
            return null;
        }

        $encounter = $encounters->first();
        if (! $this->consultationPolicies->permitsEncounter(
            (int) $attempt->institution_id,
            (int) $attempt->academic_cycle_id,
            $encounter->consultation_policy_version,
        )) {
            return false;
        }
        if ($encounter->booking_path === ConsultationEncounter::BOOKING_PATH_DIRECT) {
            return $encounter->consultation_session_id === null
                && $encounter->consultation_assignment_id === null
                ? true
                : null;
        }
        if ($encounter->booking_path !== ConsultationEncounter::BOOKING_PATH_SCHEDULED
            || $encounter->consultation_session_id === null
            || $encounter->consultation_assignment_id === null) {
            return null;
        }

        $session = $encounter->consultationSession;
        $assignment = $encounter->consultationAssignment;
        if ($session === null || $assignment === null
            || (int) $session->academic_cycle_id !== (int) $attempt->academic_cycle_id
            || (int) $session->academicCycle?->institution_id !== (int) $attempt->institution_id
            || (int) $assignment->admission_attempt_id !== (int) $attempt->getKey()
            || (int) $assignment->consultation_session_id !== (int) $session->getKey()) {
            return null;
        }
        if (! in_array($session->status, [
            ConsultationSession::STATUS_PUBLISHED,
            ConsultationSession::STATUS_IN_PROGRESS,
        ], true) || $session->published_at === null || $session->scheduled_at === null
            || $assignment->status !== ConsultationAssignment::STATUS_ASSIGNED) {
            return false;
        }

        return true;
    }
}
