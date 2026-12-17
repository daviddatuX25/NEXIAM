<?php

namespace App\AdmissionEngine\Actions;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Exceptions\CmiPreparationUnavailable;
use App\AdmissionEngine\Support\CmiBenchmarkContext;
use App\AdmissionEngine\Support\CmiContextBuilder;
use App\AdmissionEngine\Support\CmiPreparationBudget;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Consultation\Jobs\CmiApplicantPreparationJob;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\CmiApplicantPreparation;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class QueueApplicantCmiPreparation
{
    private const MAX_COURSES = 25;

    public function __construct(
        private CmiBenchmarkContext $benchmarkContext,
        private CmiContextBuilder $context,
        private CmiPreparationBudget $budget,
        private GovernanceAuthorizer $governance,
        private ReadCmiApplicantPreparation $requestReader,
    ) {}

    /** @return array{request_id?:int,state:string,reason?:?string,queued_pair_count?:int,held_pair_count?:int,scope_changed?:bool} */
    public function handle(User $actor, AdmissionAttempt $attempt, string $idempotencyKey): array
    {
        if (! Str::isUuid($idempotencyKey)) {
            throw ValidationException::withMessages(['idempotency_key' => 'A valid one-time Load command key is required.']);
        }
        $actorId = (int) $actor->getKey();
        $attemptId = (int) $attempt->getKey();
        $key = strtolower($idempotencyKey);

        $existingCommand = DB::table('cmi_applicant_preparation_commands')
            ->where('actor_id', $actorId)
            ->where('admission_attempt_id', $attemptId)
            ->where('command_key', $key)
            ->first();
        if ($existingCommand !== null) {
            $existingRequest = CmiApplicantPreparation::query()->findOrFail($existingCommand->cmi_applicant_preparation_id);

            return $this->requestReader->withCurrentCourses(
                $actor,
                $attempt,
                is_array($existingRequest->program_ids) ? $existingRequest->program_ids : [],
                function (bool $scopeChanged, AdmissionAttempt $lockedAttempt, AcademicCycle $lockedCycle) use ($actorId, $attemptId, $key, $existingCommand): array {
                    $currentCommand = DB::table('cmi_applicant_preparation_commands')
                        ->where('actor_id', $actorId)
                        ->where('admission_attempt_id', $attemptId)
                        ->where('command_key', $key)
                        ->first();
                    if ($currentCommand === null || (int) $currentCommand->id !== (int) $existingCommand->id) {
                        throw new BenchmarkDraftConflict('cmi_preparation_changed', 'The CMI request changed while its current scope was checked. Refresh status.');
                    }
                    $currentRequest = CmiApplicantPreparation::query()->findOrFail($currentCommand->cmi_applicant_preparation_id);

                    return $this->response($currentRequest, $scopeChanged);
                },
            );
        }

        $activeCandidate = CmiApplicantPreparation::query()
            ->where('active_admission_attempt_id', $attemptId)
            ->whereIn('state', [CmiApplicantPreparation::STATE_QUEUED, CmiApplicantPreparation::STATE_PROCESSING])
            ->first();
        if ($activeCandidate !== null) {
            return $this->joinExisting($actorId, $attemptId, $key, $actor, $attempt, $activeCandidate);
        }
        $cycle = AcademicCycle::query()
            ->whereKey($attempt->academic_cycle_id)
            ->where('institution_id', $attempt->institution_id)
            ->where('is_active', true)
            ->first();
        if ($cycle === null) {
            throw new AuthorizationException('Current CMI preparation requires the applicant’s active academic cycle.');
        }
        $manifest = $this->benchmarkContext->forAttempt($attempt);
        $memberProgramIds = $manifest['program_ids'] ?? [];
        if (($manifest['complete'] ?? false) !== true || ($manifest['is_published_successor'] ?? false) !== true
            || ! is_array($memberProgramIds) || $memberProgramIds === []) {
            throw new BenchmarkDraftConflict('cmi_preparation_scope_unavailable', 'The current published CMI course context could not be confirmed. No new request was started.');
        }
        $programs = Program::query()
            ->where('institution_id', $attempt->institution_id)
            ->where('is_active', true)
            ->where('is_admission_offered', true)
            ->whereIn('id', $memberProgramIds)
            ->orderBy('id')
            ->limit(self::MAX_COURSES + 1)
            ->get();
        if ($programs->count() > self::MAX_COURSES) {
            throw new CmiPreparationUnavailable('This applicant has more CMI course contexts than one bounded preparation request permits.');
        }

        $programIds = [];
        $heldPairCount = 0;
        foreach ($programs as $program) {
            if (! $this->governance->allows($actor, CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW, $program, $cycle)) {
                $heldPairCount++;

                continue;
            }
            try {
                $this->context->authorizeRecordedRead($actor, $attempt, $program);
                $programIds[] = (int) $program->getKey();
            } catch (AuthorizationException) {
                $heldPairCount++;
            }
        }
        if ($programIds === []) {
            throw new AuthorizationException('Current CMI case and execution scope could not be confirmed.');
        }
        $programIds = array_values(array_unique($programIds));

        $createdOrJoined = $this->requestReader->withCurrentCourses(
            $actor,
            $attempt,
            $programIds,
            function (bool $scopeChanged, AdmissionAttempt $lockedAttempt, AcademicCycle $lockedCycle) use ($actor, $actorId, $attemptId, $key, $memberProgramIds, $programIds, $heldPairCount): array {
                if ($scopeChanged) {
                    throw new BenchmarkDraftConflict('cmi_preparation_scope_unavailable', 'The current CMI course scope changed. No new request was started.');
                }
                $this->budget->assertAtomicDispatchContext();
                $currentManifest = $this->benchmarkContext->forAttempt($lockedAttempt);
                $currentProgramIds = $currentManifest['program_ids'] ?? [];
                if (($currentManifest['complete'] ?? false) !== true || ($currentManifest['is_published_successor'] ?? false) !== true
                    || ! is_array($currentProgramIds) || $currentProgramIds !== $memberProgramIds) {
                    throw new BenchmarkDraftConflict('cmi_preparation_scope_unavailable', 'The current published CMI course context changed. No new request was started.');
                }
                $existingCommand = DB::table('cmi_applicant_preparation_commands')
                    ->where('actor_id', $actorId)
                    ->where('admission_attempt_id', $attemptId)
                    ->where('command_key', $key)
                    ->first();
                if ($existingCommand !== null) {
                    return ['_existing_request_id' => (int) $existingCommand->cmi_applicant_preparation_id];
                }
                $active = CmiApplicantPreparation::query()
                    ->where('active_admission_attempt_id', $attemptId)
                    ->whereIn('state', [CmiApplicantPreparation::STATE_QUEUED, CmiApplicantPreparation::STATE_PROCESSING])
                    ->lockForUpdate()
                    ->first();
                if ($active !== null) {
                    return ['_join_request_id' => (int) $active->getKey()];
                }
                foreach ($programIds as $programId) {
                    $program = Program::query()
                        ->whereKey($programId)
                        ->where('institution_id', $lockedAttempt->institution_id)
                        ->where('is_active', true)
                        ->where('is_admission_offered', true)
                        ->first();
                    if ($program === null || ! $this->governance->allows($actor, CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW, $program, $lockedCycle)) {
                        throw new BenchmarkDraftConflict('cmi_preparation_scope_unavailable', 'The current CMI course scope changed. No new request was started.');
                    }
                }

                $request = CmiApplicantPreparation::query()->create([
                    'request_uuid' => (string) Str::uuid(),
                    'institution_id' => (int) $lockedAttempt->institution_id,
                    'admission_attempt_id' => $attemptId,
                    'actor_id' => $actorId,
                    'active_admission_attempt_id' => $attemptId,
                    'command_key' => $key,
                    'program_ids' => $programIds,
                    'next_program_index' => 0,
                    'state' => CmiApplicantPreparation::STATE_QUEUED,
                    'eligible_pair_count' => 0,
                    'queued_pair_count' => 0,
                    'skipped_current_count' => 0,
                    'held_pair_count' => $heldPairCount,
                    'reason' => null,
                ]);
                DB::table('cmi_applicant_preparation_commands')->insert([
                    'cmi_applicant_preparation_id' => (int) $request->getKey(),
                    'admission_attempt_id' => $attemptId,
                    'actor_id' => $actorId,
                    'command_key' => $key,
                ]);
                CmiApplicantPreparationJob::dispatch((int) $request->getKey(), (string) $request->request_uuid)
                    ->onConnection('cmi-preparation')
                    ->onQueue('cmi-preparation')
                    ->beforeCommit();

                return $this->response($request);
            },
            exclusive: true,
        );

        if (isset($createdOrJoined['_existing_request_id'])) {
            $existingRequest = CmiApplicantPreparation::query()->findOrFail($createdOrJoined['_existing_request_id']);

            return $this->requestReader->withCurrentCourses(
                $actor,
                $attempt,
                is_array($existingRequest->program_ids) ? $existingRequest->program_ids : [],
                function (bool $scopeChanged, AdmissionAttempt $lockedAttempt, AcademicCycle $lockedCycle) use ($actorId, $attemptId, $key, $existingRequest): array {
                    $currentCommand = DB::table('cmi_applicant_preparation_commands')
                        ->where('actor_id', $actorId)
                        ->where('admission_attempt_id', $attemptId)
                        ->where('command_key', $key)
                        ->first();
                    if ($currentCommand === null || (int) $currentCommand->cmi_applicant_preparation_id !== (int) $existingRequest->getKey()) {
                        throw new BenchmarkDraftConflict('cmi_preparation_changed', 'The CMI request changed while its current scope was checked. Refresh status.');
                    }
                    $currentRequest = CmiApplicantPreparation::query()->findOrFail($currentCommand->cmi_applicant_preparation_id);

                    return $this->response($currentRequest, $scopeChanged);
                },
            );
        }
        if (isset($createdOrJoined['_join_request_id'])) {
            $active = CmiApplicantPreparation::query()->findOrFail($createdOrJoined['_join_request_id']);

            return $this->joinExisting($actorId, $attemptId, $key, $actor, $attempt, $active);
        }

        return $createdOrJoined;
    }

    /** @return array{request_id?:int,state:string,reason?:?string,queued_pair_count?:int,held_pair_count?:int,scope_changed?:bool} */
    private function joinExisting(
        int $actorId,
        int $attemptId,
        string $key,
        User $actor,
        AdmissionAttempt $attempt,
        CmiApplicantPreparation $request,
    ): array {
        return $this->requestReader->withCurrentCourses(
            $actor,
            $attempt,
            is_array($request->program_ids) ? $request->program_ids : [],
            function (bool $scopeChanged, AdmissionAttempt $lockedAttempt, AcademicCycle $lockedCycle) use ($actorId, $attemptId, $key, $request): array {
                $active = CmiApplicantPreparation::query()
                    ->whereKey($request->getKey())
                    ->where('active_admission_attempt_id', $attemptId)
                    ->whereIn('state', [CmiApplicantPreparation::STATE_QUEUED, CmiApplicantPreparation::STATE_PROCESSING])
                    ->lockForUpdate()
                    ->first();
                if ($active === null) {
                    throw new BenchmarkDraftConflict('cmi_preparation_changed', 'The request finished while its current scope was checked. Refresh status before starting a new Load.');
                }
                $existing = DB::table('cmi_applicant_preparation_commands')
                    ->where('actor_id', $actorId)
                    ->where('admission_attempt_id', $attemptId)
                    ->where('command_key', $key)
                    ->first();
                if ($existing !== null) {
                    if ((int) $existing->cmi_applicant_preparation_id !== (int) $active->getKey()) {
                        throw new BenchmarkDraftConflict('cmi_preparation_changed', 'The CMI request changed while its current scope was checked. Refresh status.');
                    }

                    return $this->response($active, $scopeChanged);
                }
                DB::table('cmi_applicant_preparation_commands')->insert([
                    'cmi_applicant_preparation_id' => (int) $active->getKey(),
                    'admission_attempt_id' => $attemptId,
                    'actor_id' => $actorId,
                    'command_key' => $key,
                ]);

                return $this->response($active, $scopeChanged);
            },
            exclusive: true,
        );
    }

    /** @return array{request_id?:int,state:string,reason?:?string,queued_pair_count?:int,held_pair_count?:int,scope_changed?:bool} */
    private function response(CmiApplicantPreparation $request, bool $scopeChanged = false): array
    {
        if ($scopeChanged) {
            return [
                'state' => (string) $request->state,
                'scope_changed' => true,
            ];
        }

        return [
            'request_id' => (int) $request->getKey(),
            'state' => (string) $request->state,
            'reason' => $request->reason,
            'queued_pair_count' => (int) $request->queued_pair_count,
            'held_pair_count' => (int) $request->held_pair_count,
            'scope_changed' => false,
        ];
    }
}
