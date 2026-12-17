<?php

namespace App\Admission\Queries;

use App\Admission\Support\AdmissionClearanceReadiness;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionAttemptDocumentVerification;
use App\Models\Admission\AdmissionAttemptRequirementItem;
use App\Models\Admission\AdmissionAttemptRequirementSet;
use App\Models\Admission\AdmissionClearanceReceipt;
use App\Models\Admission\ProgramSelection;
use App\Models\Assessment\AssessmentResultSet;
use App\Models\Assessment\GradingSession;
use App\Models\Examination\AssessmentAdministration;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Release\ConsultationDecision;
use App\Models\Release\ResultDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class RegistrarProgressCandidates
{
    private const DESTINATION = 'enrollment_eligibility';

    public function __construct(private readonly CapabilityAuthorizer $authorizer) {}

    /**
     * `null` means authorized evidence is conflicting or cannot be established;
     * an empty list means the fresh evidence establishes no Registrar candidate.
     *
     * @param  list<array{key: string}>  $destinations
     * @return list<string>|null
     */
    public function candidates(AdmissionAttempt $attempt, User $actor, array $destinations): ?array
    {
        if (! in_array(self::DESTINATION, array_column($destinations, 'key'), true)) {
            return [];
        }

        $freshActor = User::query()->find($actor->getKey());
        if ($freshActor === null) {
            return null;
        }

        $actorScope = $freshActor->actorScope();
        if ($actorScope->office !== 'registrar' || $actorScope->institutionId === null || $actorScope->activeCycleCode === null) {
            return null;
        }

        $scope = [
            'office' => 'registrar',
            'institution_id' => (int) $attempt->institution_id,
        ];
        if (! $this->authorizer->decideFresh($freshActor, CapabilityCatalog::APPLICANT_QR_RESOLVE, $scope)->allowed
            || ! $this->authorizer->decideFresh($freshActor, CapabilityCatalog::REGISTRAR_ENROLLMENT_ELIGIBILITY, $scope)->allowed) {
            return null;
        }

        $currentAttempt = AdmissionAttempt::query()
            ->forWorkspace()
            ->whereKey($attempt->getKey())
            ->where('institution_id', (int) $actorScope->institutionId)
            ->where('academic_cycle_id', (int) $attempt->academic_cycle_id)
            ->where('status', AdmissionAttempt::STATUS_ACCEPTED)
            ->whereNull('archived_at')
            ->whereHas('academicCycle', fn (Builder $cycle) => $cycle
                ->where('institution_id', (int) $actorScope->institutionId)
                ->where('code', $actorScope->activeCycleCode)
                ->where('is_active', true))
            ->first();

        if ($currentAttempt === null) {
            return [];
        }

        $effectiveReceipt = $this->effectiveReceipt($currentAttempt);
        if ($effectiveReceipt === false) {
            return null;
        }

        if ($effectiveReceipt?->status === AdmissionClearanceReceipt::STATUS_CONFIRMED) {
            return [self::DESTINATION];
        }

        $readinessEvidenceIsUnambiguous = $this->readinessEvidenceIsUnambiguous($currentAttempt);
        if ($readinessEvidenceIsUnambiguous === null) {
            return null;
        }
        if (! $readinessEvidenceIsUnambiguous) {
            return [];
        }

        $readiness = AdmissionClearanceReadiness::evaluate($currentAttempt);

        return ($readiness['is_ready'] ?? false) === true ? [self::DESTINATION] : [];
    }

    private function effectiveReceipt(AdmissionAttempt $attempt): AdmissionClearanceReceipt|false|null
    {
        $receipts = AdmissionClearanceReceipt::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->orderBy('id')
            ->get([
                'id',
                'admission_attempt_id',
                'program_id',
                'status',
                'evidence_vector',
                'confirmed_by_user_id',
                'confirmed_at',
                'revoked_by_user_id',
                'revoked_at',
                'revocation_reason',
                'predecessor_receipt_id',
            ]);

        if ($receipts->isEmpty()) {
            return null;
        }

        $byId = $receipts->keyBy(fn (AdmissionClearanceReceipt $receipt): int => (int) $receipt->getKey());
        $children = [];
        $roots = [];

        foreach ($receipts as $receipt) {
            if ((int) $receipt->admission_attempt_id !== (int) $attempt->getKey()) {
                return false;
            }

            if ($receipt->predecessor_receipt_id === null) {
                $roots[] = $receipt;

                continue;
            }

            $parentId = (int) $receipt->predecessor_receipt_id;
            if ($byId->get($parentId) === null || $parentId >= (int) $receipt->getKey()) {
                return false;
            }

            $children[$parentId][] = $receipt;
        }

        if (count($roots) !== 1 || ! $this->isValidConfirmedEvidence($roots[0], $attempt)) {
            return false;
        }

        $current = $roots[0];
        $visited = 1;
        while (isset($children[(int) $current->getKey()])) {
            if (count($children[(int) $current->getKey()]) !== 1) {
                return false;
            }

            $next = $children[(int) $current->getKey()][0];
            if (! $this->isValidSuccessor($current, $next, $attempt)) {
                return false;
            }

            $current = $next;
            $visited++;
        }

        if ($visited !== $receipts->count() || ! $this->isValidCurrentReceipt($current, $attempt)) {
            return false;
        }

        return $current;
    }

    private function isValidSuccessor(
        AdmissionClearanceReceipt $predecessor,
        AdmissionClearanceReceipt $receipt,
        AdmissionAttempt $attempt,
    ): bool {
        if ($predecessor->status === AdmissionClearanceReceipt::STATUS_CONFIRMED
            && $receipt->status === AdmissionClearanceReceipt::STATUS_REVOKED) {
            return (int) $receipt->program_id === (int) $predecessor->program_id
                && $receipt->evidence_vector === $predecessor->evidence_vector
                && (int) $receipt->confirmed_by_user_id === (int) $predecessor->confirmed_by_user_id
                && $receipt->confirmed_at?->equalTo($predecessor->confirmed_at) === true
                && $this->isValidConfirmedEvidence($predecessor, $attempt)
                && $this->isValidRevokedReceipt($receipt, $attempt);
        }

        return $predecessor->status === AdmissionClearanceReceipt::STATUS_REVOKED
            && $this->isValidRevokedReceipt($predecessor, $attempt)
            && $receipt->status === AdmissionClearanceReceipt::STATUS_CONFIRMED
            && $this->isValidConfirmedEvidence($receipt, $attempt);
    }

    private function isValidCurrentReceipt(AdmissionClearanceReceipt $receipt, AdmissionAttempt $attempt): bool
    {
        return $receipt->status === AdmissionClearanceReceipt::STATUS_REVOKED
            ? $this->isValidRevokedReceipt($receipt, $attempt)
            : $this->isValidConfirmedEvidence($receipt, $attempt);
    }

    private function isValidConfirmedEvidence(AdmissionClearanceReceipt $receipt, AdmissionAttempt $attempt): bool
    {
        return $receipt->status === AdmissionClearanceReceipt::STATUS_CONFIRMED
            && $receipt->revoked_by_user_id === null
            && $receipt->revoked_at === null
            && $receipt->revocation_reason === null
            && $this->hasValidConfirmationPayload($receipt, $attempt);
    }

    private function isValidRevokedReceipt(AdmissionClearanceReceipt $receipt, AdmissionAttempt $attempt): bool
    {
        return $this->hasRevocationEvidence($receipt)
            && $this->hasValidConfirmationPayload($receipt, $attempt);
    }

    private function hasValidConfirmationPayload(AdmissionClearanceReceipt $receipt, AdmissionAttempt $attempt): bool
    {
        if ($receipt->program_id === null
            || $receipt->confirmed_by_user_id === null
            || $receipt->confirmed_at === null
            || ! is_array($receipt->evidence_vector)) {
            return false;
        }

        $evidence = $receipt->evidence_vector;
        $evidenceVersion = $evidence['attempt_version'] ?? null;

        return ($evidence['attempt_status'] ?? null) === AdmissionAttempt::STATUS_ACCEPTED
            && is_int($evidenceVersion)
            && (int) $attempt->version >= $evidenceVersion + 1
            && ($evidence['is_accepted'] ?? false) === true
            && ($evidence['is_scored'] ?? false) === true
            && ($evidence['is_advised'] ?? false) === true
            && ($evidence['documents_ready'] ?? false) === true
            && ($evidence['follow_ups_clear'] ?? false) === true
            && (int) ($evidence['program_id'] ?? 0) === (int) $receipt->program_id
            && is_string($evidence['evaluated_at'] ?? null)
            && $evidence['evaluated_at'] !== '';
    }

    private function hasRevocationEvidence(AdmissionClearanceReceipt $receipt): bool
    {
        return $receipt->status === AdmissionClearanceReceipt::STATUS_REVOKED
            && $receipt->revoked_by_user_id !== null
            && $receipt->revoked_at !== null
            && is_string($receipt->revocation_reason)
            && trim($receipt->revocation_reason) !== '';
    }

    private function readinessEvidenceIsUnambiguous(AdmissionAttempt $attempt): ?bool
    {
        $currentSetCount = AdmissionAttemptRequirementSet::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('is_current', true)
            ->count();
        if ($currentSetCount > 1) {
            return null;
        }

        if ($currentSetCount === 0) {
            return false;
        }

        $verificationHistoryIsUnambiguous = $this->mandatoryVerificationHistoryIsUnambiguous($attempt);
        if ($verificationHistoryIsUnambiguous === null) {
            return null;
        }
        if (! $verificationHistoryIsUnambiguous) {
            return false;
        }

        $selectionCount = ProgramSelection::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->whereIn('status', ProgramSelection::NON_TERMINAL_STATUSES)
            ->count();
        if ($selectionCount > 1) {
            return null;
        }

        $decisionVersion = ConsultationDecision::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->max('version');
        if ($decisionVersion !== null) {
            $currentDecisions = ConsultationDecision::query()
                ->where('admission_attempt_id', $attempt->getKey())
                ->where('version', $decisionVersion)
                ->get(['id', 'decision_type']);
            if ($currentDecisions->count() !== 1) {
                return null;
            }

            $currentDecision = $currentDecisions->first();
            $latestDecisionId = ConsultationDecision::query()
                ->where('admission_attempt_id', $attempt->getKey())
                ->orderByDesc('id')
                ->value('id');
            if ((int) $currentDecision->id !== (int) $latestDecisionId) {
                return null;
            }

            if (! in_array($currentDecision->decision_type, ['approve', 'modify', 'override'], true)) {
                return false;
            }
        } else {
            return false;
        }

        $assignments = ExamAssignment::query()
            ->active()
            ->where('admission_attempt_id', $attempt->getKey())
            ->get(['id', 'exam_session_id']);
        if ($assignments->isEmpty()) {
            return false;
        }
        if ($assignments->count() !== 1) {
            return null;
        }

        $assignment = $assignments->first();
        $session = ExamSession::query()
            ->whereKey($assignment->exam_session_id)
            ->where('academic_cycle_id', $attempt->academic_cycle_id)
            ->whereHas('academicCycle', fn (Builder $cycle) => $cycle->where('institution_id', $attempt->institution_id))
            ->first(['id', 'academic_cycle_id']);
        if ($session === null) {
            return null;
        }

        $gradings = GradingSession::query()
            ->where('exam_session_id', $session->getKey())
            ->get(['id', 'status']);
        if ($gradings->isEmpty()) {
            return false;
        }
        if ($gradings->count() !== 1) {
            return null;
        }
        if (! in_array($gradings->first()->status, [
            GradingSession::STATUS_OPEN,
            GradingSession::STATUS_REVIEW,
            GradingSession::STATUS_FINALIZED,
        ], true)) {
            return null;
        }
        $administrations = AssessmentAdministration::query()
            ->active()
            ->where('exam_assignment_id', $assignment->getKey())
            ->where('admission_attempt_id', $attempt->getKey())
            ->get(['id', 'binding_state']);
        if ($administrations->count() !== 1
            || $administrations->first()->binding_state !== AssessmentAdministration::STATE_FINALIZED) {
            return null;
        }

        $administration = $administrations->first();
        $resultSets = AssessmentResultSet::query()
            ->where('administration_id', $administration->getKey())
            ->where('status', AssessmentResultSet::STATUS_FINALIZED)
            ->get(['id', 'grading_session_id', 'exam_session_id']);
        if ($resultSets->count() !== 1) {
            return null;
        }

        $resultSet = $resultSets->first();
        if ((int) $resultSet->grading_session_id !== (int) $gradings->first()->getKey()
            || (int) $resultSet->exam_session_id !== (int) $session->getKey()) {
            return null;
        }

        $resultDocument = $attempt->current_result_document_id === null
            ? null
            : ResultDocument::query()
                ->whereKey($attempt->current_result_document_id)
                ->where('admission_attempt_id', $attempt->getKey())
                ->where('status', ResultDocument::STATUS_READY)
                ->first(['id', 'snapshot_payload_json']);
        if ($resultDocument === null
            || (int) ($resultDocument->snapshot_payload_json['_assessment_result_set_id'] ?? 0)
                !== (int) $resultSets->first()->getKey()) {
            return null;
        }

        return true;
    }

    private function mandatoryVerificationHistoryIsUnambiguous(AdmissionAttempt $attempt): ?bool
    {
        $currentSet = AdmissionAttemptRequirementSet::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('is_current', true)
            ->first();
        if ($currentSet === null) {
            return null;
        }

        $items = AdmissionAttemptRequirementItem::query()
            ->where('requirement_set_id', $currentSet->getKey())
            ->get(['id', 'is_mandatory']);
        if ($items->isEmpty()) {
            return false;
        }

        $mandatoryItemIds = $items->where('is_mandatory', true)->modelKeys();
        if ($mandatoryItemIds === []) {
            return true;
        }

        $verificationRows = AdmissionAttemptDocumentVerification::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->whereIn('requirement_item_id', $mandatoryItemIds)
            ->orderBy('id')
            ->get(['id', 'requirement_item_id', 'predecessor_id'])
            ->groupBy('requirement_item_id');

        foreach ($mandatoryItemIds as $itemId) {
            $history = $verificationRows->get($itemId, collect());
            if ($history->isEmpty()) {
                return false;
            }

            $byId = $history->keyBy(fn (AdmissionAttemptDocumentVerification $row): int => (int) $row->getKey());
            $children = [];
            $roots = [];
            foreach ($history as $row) {
                if ($row->predecessor_id === null) {
                    $roots[] = $row;

                    continue;
                }

                $predecessorId = (int) $row->predecessor_id;
                if ($predecessorId >= (int) $row->getKey() || $byId->get($predecessorId) === null) {
                    return null;
                }

                $children[$predecessorId][] = $row;
            }

            if (count($roots) !== 1) {
                return null;
            }

            $current = $roots[0];
            $visited = 1;
            while (isset($children[(int) $current->getKey()])) {
                if (count($children[(int) $current->getKey()]) !== 1) {
                    return null;
                }

                $current = $children[(int) $current->getKey()][0];
                $visited++;
            }

            if ($visited !== $history->count()) {
                return null;
            }
        }

        return true;
    }
}
