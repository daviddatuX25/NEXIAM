<?php

namespace App\AdmissionEngine\Actions;

use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\CmiPairWork;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

final readonly class ClaimCmiPairWork
{
    /**
     * @param  array<string, mixed>  $pinnedContext
     * @return array{work_id:int,claim_token:string,state:string,owner:bool,dispatch:bool,created:bool,reason:?string}
     */
    public function claim(
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        string $contextIdentity,
        array $pinnedContext,
        string $commandKey,
        ?ConsultationSession $session = null,
        ?ConsultationAssignment $assignment = null,
        ?string $previewIdentity = null,
        bool $reviewedNewAttempt = false,
    ): array {
        if (preg_match('/^[a-f0-9]{64}$/D', $contextIdentity) !== 1
            || ! Str::isUuid($commandKey)
            || ($session === null) !== ($assignment === null)
            || ($previewIdentity !== null && preg_match('/^[a-f0-9]{64}$/D', $previewIdentity) !== 1)) {
            throw new InvalidArgumentException('The CMI pair claim identity is malformed.');
        }

        $callback = fn (): array => $this->claimWithinTransaction(
            $actor,
            $attempt,
            $program,
            strtolower($contextIdentity),
            $pinnedContext,
            strtolower($commandKey),
            $session,
            $assignment,
            $previewIdentity,
            $reviewedNewAttempt,
        );

        return DB::transactionLevel() > 0 ? $callback() : DB::transaction($callback, attempts: 3);
    }

    public function assertStarted(
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        string $contextIdentity,
        string $commandKey,
        int $workId,
        string $claimToken,
    ): CmiPairWork {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('A CMI pair execution claim must be checked inside its fresh capture transaction.');
        }
        $work = CmiPairWork::query()->lockForUpdate()->findOrFail($workId);
        if (! hash_equals((string) $work->claim_token, $claimToken)
            || $work->state !== CmiPairWork::STATE_PROCESSING
            || (int) $work->actor_id !== (int) $actor->getKey()
            || (int) $work->institution_id !== (int) $attempt->institution_id
            || (int) $work->admission_attempt_id !== (int) $attempt->getKey()
            || (int) $work->program_id !== (int) $program->getKey()
            || ! hash_equals((string) $work->context_identity, $contextIdentity)
            || ! hash_equals((string) $work->command_key, $commandKey)) {
            throw new LogicException('The CMI pair execution claim no longer matches its original actor and pinned command.');
        }

        return $work;
    }

    public function begin(int $workId, string $claimToken): bool
    {
        return DB::transaction(function () use ($workId, $claimToken): bool {
            $work = CmiPairWork::query()->lockForUpdate()->findOrFail($workId);
            if (! hash_equals((string) $work->claim_token, $claimToken)
                || $work->state !== CmiPairWork::STATE_QUEUED) {
                return false;
            }

            $work->forceFill([
                'state' => CmiPairWork::STATE_PROCESSING,
                'execution_started_at' => now(),
                'claim_expires_at' => now()->addSeconds(270),
                'reason' => null,
            ])->save();

            return true;
        }, attempts: 3);
    }

    public function finish(int $workId, string $claimToken, string $state, ?string $reason = null): bool
    {
        if (! in_array($state, [CmiPairWork::STATE_SUCCEEDED, CmiPairWork::STATE_FAILED, CmiPairWork::STATE_UNCERTAIN], true)) {
            throw new InvalidArgumentException('A CMI pair claim can only finish in a terminal state.');
        }

        return DB::transaction(function () use ($workId, $claimToken, $state, $reason): bool {
            $work = CmiPairWork::query()->lockForUpdate()->findOrFail($workId);
            if (! hash_equals((string) $work->claim_token, $claimToken)
                || ! in_array($work->state, [CmiPairWork::STATE_QUEUED, CmiPairWork::STATE_PROCESSING], true)) {
                return false;
            }

            $work->forceFill([
                'state' => $state,
                'finished_at' => now(),
                'reason' => $reason,
            ])->save();

            return true;
        }, attempts: 3);
    }

    public function markUncertain(int $workId, string $claimToken, string $reason = 'execution_outcome_unknown'): bool
    {
        return $this->finish($workId, $claimToken, CmiPairWork::STATE_UNCERTAIN, $reason);
    }

    /** @param array<string, mixed> $pinnedContext
     * @return array{work_id:int,claim_token:string,state:string,owner:bool,dispatch:bool,created:bool,reason:?string}
     */
    private function claimWithinTransaction(
        User $actor,
        AdmissionAttempt $attempt,
        Program $program,
        string $contextIdentity,
        array $pinnedContext,
        string $commandKey,
        ?ConsultationSession $session,
        ?ConsultationAssignment $assignment,
        ?string $previewIdentity,
        bool $reviewedNewAttempt,
    ): array {
        if ((int) $attempt->institution_id !== (int) $program->institution_id
            || (int) $attempt->institution_id < 1
            || ($session !== null && ((int) $assignment->consultation_session_id !== (int) $session->getKey()
                || (int) $assignment->admission_attempt_id !== (int) $attempt->getKey()))) {
            throw new LogicException('A CMI claim must bind one exact institutional case/course/session assignment.');
        }
        $pinnedContext = [
            ...$pinnedContext,
            'reviewed_new_attempt' => $reviewedNewAttempt,
            'session_id' => $session === null ? null : (int) $session->getKey(),
            'assignment_id' => $assignment === null ? null : (int) $assignment->getKey(),
        ];

        $now = now();
        $newToken = (string) Str::uuid();
        $initial = [
            'institution_id' => (int) $attempt->institution_id,
            'admission_attempt_id' => (int) $attempt->getKey(),
            'program_id' => (int) $program->getKey(),
            'context_identity' => $contextIdentity,
            'actor_id' => (int) $actor->getKey(),
            'consultation_session_id' => $session === null ? null : (int) $session->getKey(),
            'consultation_assignment_id' => $assignment === null ? null : (int) $assignment->getKey(),
            'pinned_context' => $pinnedContext,
            'claim_token' => $newToken,
            'claim_expires_at' => null,
            'command_key' => $commandKey,
            'preview_identity' => $previewIdentity,
            'attempt_number' => 1,
            'state' => CmiPairWork::STATE_QUEUED,
            'execution_started_at' => null,
            'finished_at' => null,
            'reason' => null,
            'attempt_history' => [],
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $insert = $initial;
        $insert['pinned_context'] = json_encode($pinnedContext, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $insert['attempt_history'] = json_encode([], JSON_THROW_ON_ERROR);
        $inserted = DB::table((new CmiPairWork)->getTable())->insertOrIgnore($insert) === 1;
        $work = CmiPairWork::query()->forContext(
            (int) $attempt->institution_id,
            (int) $attempt->getKey(),
            (int) $program->getKey(),
            $contextIdentity,
        )->lockForUpdate()->firstOrFail();

        if (! $inserted && $work->state === CmiPairWork::STATE_UNCERTAIN) {
            $reason = match (true) {
                ! $reviewedNewAttempt => 'reviewed_attempt_required',
                (int) $work->actor_id !== (int) $actor->getKey() => 'original_actor_required',
                hash_equals((string) $work->command_key, $commandKey) => 'new_command_key_required',
                $previewIdentity !== null && $work->preview_identity === $previewIdentity => 'new_review_required',
                default => null,
            };
            if ($reason !== null) {
                return [
                    'work_id' => (int) $work->getKey(),
                    'claim_token' => (string) $work->claim_token,
                    'state' => (string) $work->state,
                    'owner' => false,
                    'dispatch' => false,
                    'created' => false,
                    'reason' => $reason,
                ];
            }
        } elseif (! $inserted && $reviewedNewAttempt) {
            return [
                'work_id' => (int) $work->getKey(),
                'claim_token' => (string) $work->claim_token,
                'state' => (string) $work->state,
                'owner' => false,
                'dispatch' => false,
                'created' => false,
                'reason' => 'reviewed_attempt_not_uncertain',
            ];
        }
        $sameCommand = (int) $work->actor_id === (int) $actor->getKey()
            && hash_equals((string) $work->command_key, $commandKey);
        if ($sameCommand && $work->state === CmiPairWork::STATE_QUEUED) {
            return [
                'work_id' => (int) $work->getKey(),
                'claim_token' => (string) $work->claim_token,
                'state' => (string) $work->state,
                'owner' => true,
                'dispatch' => true,
                'created' => $inserted,
                'reason' => null,
            ];
        }

        if ($work->state === CmiPairWork::STATE_QUEUED
            || ($work->state === CmiPairWork::STATE_PROCESSING
                && $work->claim_expires_at !== null
                && $work->claim_expires_at->isFuture())) {
            return [
                'work_id' => (int) $work->getKey(),
                'claim_token' => (string) $work->claim_token,
                'state' => (string) $work->state,
                'owner' => false,
                'dispatch' => false,
                'created' => false,
                'reason' => 'pair_claim_active',
            ];
        }

        if ($work->state === CmiPairWork::STATE_PROCESSING
            && ($work->claim_expires_at === null || $work->claim_expires_at->isPast())) {
            $work->forceFill([
                'state' => CmiPairWork::STATE_UNCERTAIN,
                'finished_at' => now(),
                'reason' => 'execution_outcome_unknown',
            ])->save();

            return [
                'work_id' => (int) $work->getKey(),
                'claim_token' => (string) $work->claim_token,
                'state' => CmiPairWork::STATE_UNCERTAIN,
                'owner' => false,
                'dispatch' => false,
                'created' => false,
                'reason' => 'execution_outcome_unknown',
            ];
        }

        $history = is_array($work->attempt_history) ? $work->attempt_history : [];
        $history[] = [
            'attempt_number' => (int) $work->attempt_number,
            'actor_id' => (int) $work->actor_id,
            'command_key' => (string) $work->command_key,
            'claim_token' => (string) $work->claim_token,
            'state' => (string) $work->state,
            'reason' => $work->reason,
            'finished_at' => $work->finished_at?->toIso8601String(),
        ];
        $work->forceFill([
            ...$initial,
            'attempt_number' => (int) $work->attempt_number + 1,
            'attempt_history' => $history,
            'created_at' => $work->created_at,
        ])->save();

        return [
            'work_id' => (int) $work->getKey(),
            'claim_token' => $newToken,
            'state' => CmiPairWork::STATE_QUEUED,
            'owner' => true,
            'dispatch' => true,
            'created' => true,
            'reason' => null,
        ];
    }
}
