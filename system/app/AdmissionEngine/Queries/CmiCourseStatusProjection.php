<?php

namespace App\AdmissionEngine\Queries;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Providers\TabFmRegressionClient;
use App\AdmissionEngine\Support\CmiContextBuilder;
use App\AdmissionEngine\Support\CmiDefinition;
use App\AdmissionEngine\Support\CmiEvaluationCommandStore;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\CmiPairWork;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;

final readonly class CmiCourseStatusProjection
{
    private const RESULT_STATE_ORDER = [
        'current' => 0,
        'historical' => 1,
        'unevaluated' => 2,
        'pending' => 3,
        'failed' => 4,
        'uncertain' => 5,
        'unavailable' => 6,
    ];

    public function __construct(
        private CmiContextBuilder $context,
        private CmiEvaluationCommandStore $commands,
        private TabFmRegressionClient $regressionContract,
        private GovernanceAuthorizer $governance,
    ) {}

    /** @return array{version:string,programs:list<array<string,mixed>>} */
    public function forAttempt(User $actor, AdmissionAttempt $attempt): array
    {
        $cycle = AcademicCycle::query()
            ->whereKey($attempt->academic_cycle_id)
            ->where('institution_id', $attempt->institution_id)
            ->where('is_active', true)
            ->first();
        if ($cycle === null) {
            return ['version' => 'cmi-course-status-v1', 'programs' => []];
        }

        $programs = Program::query()
            ->where('institution_id', $attempt->institution_id)
            ->where('is_active', true)
            ->where('is_admission_offered', true)
            ->orderBy('code')
            ->orderBy('id')
            ->get();
        $fullContextSnapshot = $this->context->fullContextSnapshotFor($attempt);
        $rows = [];
        foreach ($programs as $program) {
            if (! $this->governance->allows($actor, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW, $program, $cycle)) {
                continue;
            }

            try {
                $row = $this->context->captureComparison(
                    $actor,
                    $attempt,
                    $program,
                    fullContextSnapshot: $fullContextSnapshot,
                    onFresh: fn (array $capture): array => $this->projectCapture($actor, $attempt, $program, $capture),
                );
                unset($row['_current_model']);
                $rows[] = $row;
            } catch (AuthorizationException) {
                // Case-specific GF-21 scope can differ between offered programs; omit denied rows entirely.
            } catch (BenchmarkDraftConflict $conflict) {
                $rows[] = $this->unavailableRow($attempt, $program, $conflict->conflictCode, $conflict->getMessage());
            }
        }

        return ['version' => 'cmi-course-status-v1', 'programs' => $this->order($rows)];
    }

    /** @return array<string,mixed> */
    public function forProgram(User $actor, AdmissionAttempt $attempt, Program $program): array
    {
        return $this->context->captureComparison(
            $actor,
            $attempt,
            $program,
            onFresh: fn (array $capture): array => $this->projectCapture($actor, $attempt, $program, $capture),
        );
    }

    /** @param array<string,mixed> $capture @return array<string,mixed> */
    public function projectCapture(User $actor, AdmissionAttempt $attempt, Program $program, array $capture): array
    {
        $programData = is_array($capture['program'] ?? null) ? $capture['program'] : [
            'id' => (int) $program->getKey(),
            'code' => (string) $program->code,
            'name' => (string) $program->name,
        ];
        $readiness = is_array($capture['readiness'] ?? null)
            ? $capture['readiness']
            : ['ready' => false, 'blockers' => [['code' => 'selected_course_source_unavailable', 'message' => 'The selected course source is unavailable.']]];
        $blockers = collect($readiness['blockers'] ?? [])
            ->filter(static fn (mixed $blocker): bool => is_array($blocker)
                && is_string($blocker['code'] ?? null)
                && is_string($blocker['message'] ?? null))
            ->map(static fn (array $blocker): array => ['code' => $blocker['code'], 'message' => $blocker['message']])
            ->values()
            ->all();
        $dataReady = ($readiness['ready'] ?? false) === true && $blockers === [];
        $contextDigest = is_string($capture['status_digest'] ?? null)
            ? $capture['status_digest']
            : (is_string($capture['digest'] ?? null) ? $capture['digest'] : null);
        $currentBasis = is_array($capture['basis'] ?? null) ? $capture['basis'] : null;
        $manifestDigest = is_string($currentBasis['context_sha256'] ?? null)
            ? $currentBasis['context_sha256']
            : null;
        $candidates = $this->commands->currentStatusCandidates($attempt, $program, $contextDigest, $manifestDigest);
        $latestCandidate = $this->commands->latestStatusCandidate($attempt, $program);
        $successfulCount = $this->commands->successfulStatusCount($attempt, $program);
        $cohortIdentity = $this->cohortIdentity($capture['basis'] ?? null);
        $current = null;
        $currentModel = null;
        $currentSuccessCount = 0;
        foreach ($candidates as $candidate) {
            if (! $this->isCurrentSuccess($candidate, $capture, $contextDigest)) {
                continue;
            }
            $currentSuccessCount++;
            if ($current !== null) {
                continue;
            }
            $model = $candidate['result']['model'];
            $current = [
                'index' => (float) $model['index'],
                'prediction_origin' => 'genuine_tabpfn',
                'cohort_identity' => $cohortIdentity,
            ];
            $currentModel = [
                'status' => 'available',
                'index' => (float) $model['index'],
                'reason' => null,
                'provenance' => $model['provenance'] ?? null,
                'prediction_origin' => 'genuine_tabpfn',
                'context_digest' => $contextDigest,
            ];
        }

        $work = $contextDigest === null ? null : CmiPairWork::query()
            ->forContext((int) $attempt->institution_id, (int) $attempt->getKey(), (int) $program->getKey(), $contextDigest)
            ->first();
        $latestAttempt = $this->latestAttempt($latestCandidate, $work);
        $workUncertain = $work !== null && (
            $work->state === CmiPairWork::STATE_UNCERTAIN
            || ($work->state === CmiPairWork::STATE_PROCESSING
                && ($work->claim_expires_at === null || $work->claim_expires_at->isPast()))
        );
        $uncertainOwnerId = $workUncertain
            ? (int) $work->actor_id
            : (($latestCandidate['result']['command']['reason'] ?? null) === 'execution_outcome_unknown'
                ? (int) ($latestCandidate['actor_id'] ?? 0)
                : null);
        $reviewRetryAllowed = $current === null
            && ($latestAttempt['state'] ?? null) === 'uncertain'
            && $uncertainOwnerId === (int) $actor->getKey();
        $historicalCount = max(0, $successfulCount - $currentSuccessCount);
        $resultState = $this->resultState($dataReady, $current !== null, $latestAttempt, $historicalCount);
        $execution = is_array($capture['execution'] ?? null)
            ? $capture['execution']
            : [
                'allowed' => ($capture['model_ready'] ?? false) === true && ($readiness['ready'] ?? false) === true,
                'reason' => $blockers[0]['code'] ?? null,
            ];
        $executionAllowed = $dataReady && ($execution['allowed'] ?? false) === true;
        $executionReason = $executionAllowed ? null : (is_string($execution['reason'] ?? null)
            ? $execution['reason']
            : ($blockers[0]['code'] ?? 'execution_unavailable'));

        return [
            'id' => (int) $programData['id'],
            'code' => (string) $programData['code'],
            'name' => (string) $programData['name'],
            'eligibility' => ['status' => $dataReady ? 'eligible' : 'unavailable', 'blockers' => $blockers],
            'execution' => ['allowed' => $executionAllowed, 'reason' => $executionReason],
            'provider_availability' => is_array($capture['provider_availability'] ?? null)
                ? $capture['provider_availability']
                : [
                    'status' => ($execution['allowed'] ?? false) === true ? 'available' : 'unavailable',
                    'reason' => $executionReason,
                ],
            'result_state' => $resultState,
            'current_result' => $current,
            'latest_attempt' => $latestAttempt,
            'review_retry_allowed' => $reviewRetryAllowed,
            'historical_result_count' => $historicalCount,
            'context_digest' => $contextDigest,
            'comparison_url' => route('admission-support.cmi.show', ['attempt' => $attempt->getKey(), 'program' => $program->getKey()], false),
            'evaluation_url' => route('admission-support.cmi.evaluate', ['attempt' => $attempt->getKey(), 'program' => $program->getKey()], false),
            '_current_model' => $currentModel,
        ];
    }

    /** @param array<string,mixed> $capture @return array<string,mixed> */
    private function unavailableRow(AdmissionAttempt $attempt, Program $program, string $code, string $message): array
    {
        return [
            'id' => (int) $program->getKey(),
            'code' => (string) $program->code,
            'name' => (string) $program->name,
            'eligibility' => ['status' => 'unavailable', 'blockers' => [['code' => $code, 'message' => $message]]],
            'execution' => ['allowed' => false, 'reason' => $code],
            'provider_availability' => ['status' => 'unknown', 'reason' => null],
            'result_state' => 'unavailable',
            'current_result' => null,
            'latest_attempt' => null,
            'review_retry_allowed' => false,
            'historical_result_count' => 0,
            'context_digest' => null,
            'comparison_url' => route('admission-support.cmi.show', ['attempt' => $attempt->getKey(), 'program' => $program->getKey()], false),
            'evaluation_url' => route('admission-support.cmi.evaluate', ['attempt' => $attempt->getKey(), 'program' => $program->getKey()], false),
            '_current_model' => null,
        ];
    }

    /** @param array<string,mixed> $candidate @param array<string,mixed> $currentCapture */
    private function isCurrentSuccess(array $candidate, array $currentCapture, ?string $contextDigest): bool
    {
        $capture = $candidate['capture'] ?? null;
        $result = $candidate['result'] ?? null;
        $model = is_array($result) ? ($result['model'] ?? null) : null;
        $basis = is_array($result) ? ($result['basis'] ?? null) : null;
        $source = is_array($result) ? ($result['source'] ?? null) : null;
        $identity = is_array($capture) ? ($capture['identity'] ?? null) : null;
        $envelope = is_array($capture) ? ($capture['envelope'] ?? null) : null;
        $private = is_array($capture) && is_array($capture['private'] ?? null) ? $capture['private'] : [];
        $currentBasis = $currentCapture['basis'] ?? null;
        $currentSource = $currentCapture['source'] ?? null;
        $currentFreshness = is_array($currentCapture['_freshness'] ?? null) ? $currentCapture['_freshness'] : [];
        $currentPrivate = is_array($currentCapture['private'] ?? null) ? $currentCapture['private'] : [];
        $currentEducationIdentity = $currentFreshness['education_identity'] ?? $currentPrivate['education_identity'] ?? null;
        $capturedEducationIdentity = $private['education_identity'] ?? null;
        $capturedStatusDigest = $capture['status_digest'] ?? null;
        $capturedPrivateStatusDigest = $private['status_context_digest'] ?? null;
        $statusContextMatches = ($capturedStatusDigest === $contextDigest
                && $capturedPrivateStatusDigest === $contextDigest)
            || ($capturedStatusDigest === null
                && $capturedPrivateStatusDigest === null
                && is_array($capturedEducationIdentity)
                && is_array($currentEducationIdentity)
                && $capturedEducationIdentity === $currentEducationIdentity);
        $index = is_array($model) ? ($model['index'] ?? null) : null;
        $actorId = is_array($capture) ? (int) ($private['actor_id'] ?? 0) : 0;

        return $contextDigest !== null
            && ($candidate['status'] ?? null) === 'succeeded'
            && ($result['command']['status'] ?? null) === 'succeeded'
            && is_array($capture)
            && is_array($identity)
            && $actorId > 0
            && (int) ($identity['actor_id'] ?? 0) === $actorId
            && (int) ($candidate['actor_id'] ?? 0) === $actorId
            && $statusContextMatches
            && is_array($model)
            && ($model['status'] ?? null) === 'available'
            && ($model['prediction_origin'] ?? null) === 'genuine_tabpfn'
            && $this->regressionContract->hasGenuineRegressionProvenance($model['provenance'] ?? null)
            && (is_int($index) || is_float($index))
            && is_finite((float) $index)
            && (float) $index >= 0.0
            && (float) $index <= 100.0
            && is_array($basis)
            && $basis === $currentBasis
            && is_array($capture['basis'] ?? null)
            && $capture['basis'] === $currentBasis
            && is_array($source)
            && is_array($currentSource)
            && is_array($capture['source'] ?? null)
            && $capture['source'] === $currentSource
            && $source === $currentSource
            && is_array($envelope)
            && ($envelope['protocol'] ?? null) === 'tabfm-regression-matrix-v1'
            && ($envelope['input_contract_identity'] ?? null) === CmiDefinition::IDENTITY
            && ($envelope['target_definition_identity'] ?? null) === CmiDefinition::TARGET
            && ($envelope['processing_purpose'] ?? null) === CmiDefinition::PURPOSE
            && ($identity['purpose'] ?? null) === CmiDefinition::PURPOSE
            && ($identity['model'] ?? null) === 'tabfm-regression-matrix-v1'
            && ($identity['protocol'] ?? null) === 'tabfm-regression-matrix-v1'
            && ($identity['evidence_sha256'] ?? null) === ($currentBasis['evidence_sha256'] ?? null)
            && ($private['score_sha256'] ?? null) === ($currentBasis['evidence_sha256'] ?? null)
            && ($private['manifest_sha256'] ?? null) === ($currentBasis['context_sha256'] ?? null)
            && $capturedEducationIdentity === $currentEducationIdentity
            && is_string($identity['dataset_identity'] ?? null)
            && $identity['dataset_identity'] !== ''
            && is_string($identity['dataset_operation_id'] ?? null)
            && $identity['dataset_operation_id'] !== '';
    }

    /** @param array<string,mixed>|null $basis */
    private function cohortIdentity(?array $basis): ?string
    {
        if (! is_array($basis)
            || ! is_string($basis['context_sha256'] ?? null)
            || ! is_string($basis['evidence_sha256'] ?? null)) {
            return null;
        }

        return hash('sha256', json_encode([
            'context_sha256' => $basis['context_sha256'],
            'evidence_sha256' => $basis['evidence_sha256'],
            'schema_identity' => CmiDefinition::IDENTITY,
            'target_definition_identity' => CmiDefinition::TARGET,
            'processing_purpose' => CmiDefinition::PURPOSE,
            'model' => 'tabfm-regression-matrix-v1',
            'protocol' => 'tabfm-regression-matrix-v1',
        ], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }

    /** @param array<string,mixed>|null $latestCandidate */
    private function latestAttempt(?array $latestCandidate, ?CmiPairWork $work): ?array
    {
        $attempt = null;
        $latestCreatedAt = null;
        if ($latestCandidate !== null) {
            $candidateState = match (true) {
                in_array($latestCandidate['status'], ['pending', 'processing'], true) => 'pending',
                ($latestCandidate['result']['command']['reason'] ?? null) === 'execution_outcome_unknown' => 'uncertain',
                ($latestCandidate['result']['command']['status'] ?? null) === 'succeeded' => 'succeeded',
                default => 'failed',
            };
            $attempt = [
                'state' => $candidateState,
                'reason' => $latestCandidate['result']['command']['reason'] ?? null,
                'recorded_at' => $latestCandidate['created_at'] ?? null,
            ];
            $latestCreatedAt = $latestCandidate['created_at'] ?? null;
        }
        $workIsLatest = $latestCreatedAt === null;
        if (! $workIsLatest && $work?->updated_at !== null) {
            $latestCandidateAt = Carbon::parse($latestCreatedAt);
            $workIsLatest = $work->updated_at->greaterThan($latestCandidateAt);
            if (! $workIsLatest && $work->updated_at->equalTo($latestCandidateAt)) {
                $candidateContextDigest = $latestCandidate['capture']['status_digest'] ?? null;
                $workIsLatest = in_array($work->state, [
                    CmiPairWork::STATE_QUEUED,
                    CmiPairWork::STATE_PROCESSING,
                    CmiPairWork::STATE_UNCERTAIN,
                ], true)
                    || ($work->state === CmiPairWork::STATE_FAILED
                        && $candidateContextDigest !== $work->context_digest);
            }
        }
        if ($work !== null && $workIsLatest) {
            $state = (string) $work->state;
            if ($state === CmiPairWork::STATE_PROCESSING
                && ($work->claim_expires_at === null || $work->claim_expires_at->isPast())) {
                $state = CmiPairWork::STATE_UNCERTAIN;
            }
            $attempt = [
                'state' => match ($state) {
                    CmiPairWork::STATE_QUEUED, CmiPairWork::STATE_PROCESSING => 'pending',
                    CmiPairWork::STATE_SUCCEEDED => 'succeeded',
                    CmiPairWork::STATE_UNCERTAIN => 'uncertain',
                    default => 'failed',
                },
                'reason' => $work->reason,
                'recorded_at' => $work->updated_at?->toIso8601String(),
            ];
        }

        return $attempt;
    }

    private function resultState(bool $eligible, bool $current, ?array $latestAttempt, int $historicalCount): string
    {
        if ($current) {
            return 'current';
        }
        if (! $eligible) {
            return 'unavailable';
        }
        if (($latestAttempt['state'] ?? null) === 'pending') {
            return 'pending';
        }
        if (($latestAttempt['state'] ?? null) === 'uncertain') {
            return 'uncertain';
        }
        if (($latestAttempt['state'] ?? null) === 'failed') {
            return 'failed';
        }
        if ($historicalCount > 0) {
            return 'historical';
        }

        return 'unevaluated';
    }

    /** @param list<array<string,mixed>> $rows @return list<array<string,mixed>> */
    private function order(array $rows): array
    {
        usort($rows, static function (array $left, array $right): int {
            $leftCurrent = is_array($left['current_result'] ?? null);
            $rightCurrent = is_array($right['current_result'] ?? null);
            $leftState = $leftCurrent ? 'current' : (string) ($left['result_state'] ?? 'unavailable');
            $rightState = $rightCurrent ? 'current' : (string) ($right['result_state'] ?? 'unavailable');
            $stateOrder = (self::RESULT_STATE_ORDER[$leftState] ?? self::RESULT_STATE_ORDER['unavailable'])
                <=> (self::RESULT_STATE_ORDER[$rightState] ?? self::RESULT_STATE_ORDER['unavailable']);
            if ($stateOrder !== 0) {
                return $stateOrder;
            }
            if ($leftCurrent && $rightCurrent) {
                $cohortOrder = strcmp(
                    (string) ($left['current_result']['cohort_identity'] ?? ''),
                    (string) ($right['current_result']['cohort_identity'] ?? ''),
                );
                if ($cohortOrder !== 0) {
                    return $cohortOrder;
                }
                $scoreOrder = (float) $right['current_result']['index'] <=> (float) $left['current_result']['index'];
                if ($scoreOrder !== 0) {
                    return $scoreOrder;
                }
            }

            return [(string) $left['code'], (int) $left['id']] <=> [(string) $right['code'], (int) $right['id']];
        });

        return array_values($rows);
    }
}
