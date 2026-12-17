<?php

namespace App\Consultation\Actions;

use App\AdmissionEngine\Actions\ClaimCmiPairWork;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Queries\CmiCourseStatusProjection;
use App\AdmissionEngine\Support\CmiContextBuilder;
use App\AdmissionEngine\Support\CmiDefinition;
use App\AdmissionEngine\Support\CmiPreparationBudget;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Consultation\Jobs\CmiPreparationJob;
use App\Consultation\Support\CmiPreparationPreviewToken;
use App\Consultation\Support\CmiPreparationSessionAccess;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\CmiPairWork;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\Program;
use App\Models\User;
use App\Scheduling\AssignmentPlanningMutex;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

final readonly class PrepareCmiPairs
{
    public function __construct(
        private AssignmentPlanningMutex $planningMutex,
        private CmiPreparationSessionAccess $sessionAccess,
        private CmiPreparationPreviewToken $tokens,
        private CmiPreparationBudget $budget,
        private CmiContextBuilder $context,
        private CmiCourseStatusProjection $statuses,
        private ClaimCmiPairWork $claims,
        private GovernanceAuthorizer $governance,
    ) {}

    /** @param list<array{attempt_id:int,program_id:int,context_digest:string,reviewed_new_attempt?:bool}> $pairs @return array<string,mixed> */
    public function handle(User $actor, ConsultationSession $session, string $previewToken, array $pairs): array
    {
        $this->budget->assertEnabledAndCompatible();
        $initialScope = $this->sessionAccess->authorize($actor, $session);

        return $this->planningMutex->run(
            AssignmentPlanningMutex::DOMAIN_CONSULTATION,
            (int) $initialScope['cycle']->getKey(),
            function () use ($actor, $session, $previewToken, $pairs): array {
                $this->budget->assertAtomicDispatchContext();
                $lockedSession = ConsultationSession::query()->lockForUpdate()->findOrFail($session->getKey());
                $scope = $this->sessionAccess->authorize($actor, $lockedSession);
                $freshSession = $scope['session'];
                $cycle = $scope['cycle'];
                $institutionId = $scope['institution_id'];
                $pinnedPairs = $this->tokens->verify(
                    $previewToken,
                    $actor,
                    $freshSession,
                    $institutionId,
                    (int) $cycle->getKey(),
                    $pairs,
                );
                $previewIdentity = hash('sha256', $previewToken);
                $responsePairs = [];
                $claimedCount = 0;
                $skippedCurrentCount = 0;

                foreach ($pinnedPairs as $pair) {
                    $attempt = AdmissionAttempt::query()
                        ->whereKey($pair['attempt_id'])
                        ->where('institution_id', $institutionId)
                        ->where('academic_cycle_id', $cycle->getKey())
                        ->forWorkspace()
                        ->lockForUpdate()
                        ->first();
                    if ($attempt === null) {
                        throw new BenchmarkDraftConflict('cmi_attempt_stale', 'The selected student is no longer in this institution and Release Day cycle.');
                    }
                    $assignment = ConsultationAssignment::query()
                        ->active()
                        ->whereKey($pair['assignment_id'])
                        ->where('consultation_session_id', $freshSession->getKey())
                        ->where('admission_attempt_id', $attempt->getKey())
                        ->lockForUpdate()
                        ->first();
                    if ($assignment === null) {
                        throw new BenchmarkDraftConflict('cmi_assignment_stale', 'The selected student is no longer actively assigned to this Release Day session.');
                    }
                    $program = Program::query()
                        ->whereKey($pair['program_id'])
                        ->where('institution_id', $institutionId)
                        ->first();
                    if ($program === null) {
                        throw new AuthorizationException('The selected course is outside the current institution.');
                    }
                    $projected = $this->context->captureComparison(
                        $actor,
                        $attempt,
                        $program,
                        onFresh: fn (array $capture): array => [
                            'capture' => $capture,
                            'course' => $this->statuses->projectCapture($actor, $attempt, $program, $capture),
                        ],
                    );
                    $this->governance->authorize($actor, CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW, $program, $cycle);
                    $capture = $projected['capture'];
                    $course = $projected['course'];
                    if (! is_string($course['context_digest'] ?? null)
                        || ! hash_equals($pair['context_digest'], $course['context_digest'])) {
                        throw new BenchmarkDraftConflict('cmi_pair_context_stale', 'The selected course context changed. Review the current course status and preview again.');
                    }
                    if (($course['eligibility']['status'] ?? null) !== 'eligible') {
                        throw new BenchmarkDraftConflict('cmi_pair_unavailable', 'Only currently eligible student/course pairs can be prepared.');
                    }

                    $reviewedNewAttempt = ($pair['reviewed_new_attempt'] ?? false) === true;
                    $isUncertain = ($course['latest_attempt']['state'] ?? null) === 'uncertain';
                    if ($course['current_result'] !== null) {
                        if ($reviewedNewAttempt) {
                            throw new BenchmarkDraftConflict('cmi_current_success_exists', 'A current matching CMI success now exists; no new attempt is needed.');
                        }
                        $skippedCurrentCount++;
                        $responsePairs[] = $this->responsePair($attempt, $assignment, $program, $pair, 'skipped_current', null);

                        continue;
                    }
                    if ($reviewedNewAttempt && ! $isUncertain) {
                        throw new BenchmarkDraftConflict('cmi_reviewed_attempt_stale', 'The selected pair is no longer uncertain. Review the current course status before preparing again.');
                    }
                    if ($isUncertain && ! $reviewedNewAttempt) {
                        throw new BenchmarkDraftConflict('cmi_review_required', 'The selected pair has uncertain execution and requires explicit review before another attempt.');
                    }
                    if ($reviewedNewAttempt && ($course['review_retry_allowed'] ?? false) !== true) {
                        throw new AuthorizationException('Only the original execution actor may start this reviewed new attempt.');
                    }

                    $existing = CmiPairWork::query()->forContext(
                        $institutionId,
                        (int) $attempt->getKey(),
                        (int) $program->getKey(),
                        $pair['context_digest'],
                    )->lockForUpdate()->first();
                    if ($existing !== null
                        && $existing->preview_identity === $previewIdentity
                        && in_array($existing->state, [CmiPairWork::STATE_FAILED, CmiPairWork::STATE_UNCERTAIN], true)) {
                        $responsePairs[] = $this->responsePair($attempt, $assignment, $program, $pair, $existing->state, $existing->reason);

                        continue;
                    }
                    $canResumeQueued = $existing !== null
                        && $existing->state === CmiPairWork::STATE_QUEUED
                        && (int) $existing->actor_id === (int) $actor->getKey();
                    $canJoinSamePreview = $existing !== null
                        && $existing->preview_identity === $previewIdentity
                        && $existing->state === CmiPairWork::STATE_PROCESSING;
                    $commandKey = $canResumeQueued || $canJoinSamePreview
                        ? (string) $existing->command_key
                        : (string) Str::uuid();
                    $claim = $this->claims->claim(
                        $actor,
                        $attempt,
                        $program,
                        $pair['context_digest'],
                        $this->pinnedContext($capture, $course, $freshSession, $assignment),
                        $commandKey,
                        $freshSession,
                        $assignment,
                        $previewIdentity,
                        $reviewedNewAttempt,
                    );
                    if (in_array($claim['reason'], ['original_actor_required', 'reviewed_attempt_required'], true)) {
                        throw new AuthorizationException('Only the original execution actor may start this reviewed new attempt.');
                    }
                    if ($claim['reason'] === 'reviewed_attempt_not_uncertain') {
                        throw new BenchmarkDraftConflict('cmi_reviewed_attempt_stale', 'The selected pair is no longer uncertain. Review the current course status before preparing again.');
                    }
                    if ($claim['reason'] === 'new_command_key_required' || $claim['reason'] === 'new_review_required') {
                        throw new BenchmarkDraftConflict('cmi_review_required', 'Review this uncertain pair again to start a distinct attempt.');
                    }
                    if ($claim['reason'] === 'execution_outcome_unknown') {
                        $responsePairs[] = $this->responsePair($attempt, $assignment, $program, $pair, 'uncertain', $claim['reason']);

                        continue;
                    }
                    if ($claim['owner'] && $claim['dispatch']) {
                        if ($claim['created']) {
                            $claimedCount++;
                        }
                        CmiPreparationJob::dispatch((int) $claim['work_id'], (string) $claim['claim_token'])
                            ->onConnection('cmi-preparation')
                            ->onQueue('cmi-preparation')
                            ->beforeCommit();
                        $state = $claim['created'] ? 'claimed' : 'joined';
                    } else {
                        $state = 'joined';
                    }
                    $responsePairs[] = $this->responsePair($attempt, $assignment, $program, $pair, $state, $claim['reason']);
                }

                return [
                    'claimed_count' => $claimedCount,
                    'skipped_current_count' => $skippedCurrentCount,
                    'pairs' => $responsePairs,
                ];
            },
        );
    }

    /** @param array<string,mixed> $capture @param array<string,mixed> $course @return array<string,mixed> */
    private function pinnedContext(array $capture, array $course, ConsultationSession $session, ConsultationAssignment $assignment): array
    {
        return [
            'context_digest' => $course['context_digest'],
            'source_revision_identity' => $capture['source']['revision_identity'] ?? null,
            'context_sha256' => $capture['basis']['context_sha256'] ?? null,
            'evidence_sha256' => $capture['basis']['evidence_sha256'] ?? null,
            'schema_identity' => CmiDefinition::IDENTITY,
            'target_definition_identity' => CmiDefinition::TARGET,
            'processing_purpose' => CmiDefinition::PURPOSE,
            'session_id' => (int) $session->getKey(),
            'assignment_id' => (int) $assignment->getKey(),
        ];
    }

    /** @param array<string,mixed> $pair @return array<string,mixed> */
    private function responsePair(AdmissionAttempt $attempt, ConsultationAssignment $assignment, Program $program, array $pair, string $state, ?string $reason): array
    {
        return array_filter([
            'attempt_id' => (int) $attempt->getKey(),
            'assignment_id' => (int) $assignment->getKey(),
            'program_id' => (int) $program->getKey(),
            'program_code' => (string) $program->code,
            'state' => $state,
            'reason' => $reason,
            'reviewed_new_attempt' => ($pair['reviewed_new_attempt'] ?? false) === true,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
