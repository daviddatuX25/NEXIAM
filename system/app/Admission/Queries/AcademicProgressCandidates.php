<?php

namespace App\Admission\Queries;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ProgramFollowUp;
use App\Models\Admission\ProgramPool;
use App\Models\Admission\ProgramPoolOption;
use App\Models\Admission\ProgramSelection;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\Release\ConsultationDecision;
use App\Models\Release\ResultDocument;
use App\Models\Release\ResultRelease;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class AcademicProgressCandidates
{
    public function __construct(private readonly CapabilityAuthorizer $authorizer) {}

    /**
     * @param  list<string|array{key: string}>  $destinations
     * @return list<string>|null Null means the authorized academic facts could not be resolved safely.
     */
    public function candidates(AdmissionAttempt $attempt, User $actor, array $destinations): ?array
    {
        $freshActor = User::query()->find($actor->getKey());
        $currentAttempt = AdmissionAttempt::query()->find($attempt->getKey());

        if ($freshActor === null
            || $currentAttempt === null
            || $currentAttempt->status !== AdmissionAttempt::STATUS_ACCEPTED
            || ! AdmissionAttempt::query()->forWorkspace()->whereKey($currentAttempt->getKey())->exists()) {
            return [];
        }

        $profile = $freshActor->staffProfile()->first();
        $scope = $freshActor->actorScope();
        $cycle = AcademicCycle::query()->find($currentAttempt->academic_cycle_id);

        if ($profile === null
            || ! $profile->isActive()
            || $profile->deactivated_at !== null
            || $profile->office !== 'program'
            || $cycle === null
            || ! $cycle->is_active
            || $scope->institutionId !== (int) $currentAttempt->institution_id
            || $scope->activeCycleCode !== $cycle->code) {
            return [];
        }

        $destinationKeys = [];
        foreach ($destinations as $destination) {
            $key = is_string($destination) ? $destination : ($destination['key'] ?? null);
            if (is_string($key) && str_starts_with($key, 'program_record_')) {
                $destinationKeys[] = $key;
            }
        }

        $candidates = [];
        foreach (array_unique($destinationKeys) as $key) {
            $programCode = substr($key, strlen('program_record_'));
            if ($programCode === '' || ! in_array($programCode, $scope->programCodes, true)) {
                continue;
            }

            $program = Program::query()
                ->where('institution_id', $currentAttempt->institution_id)
                ->where('code', $programCode)
                ->where('is_active', true)
                ->first();

            if ($program === null
                || ! $this->authorizer->decideFresh($freshActor, CapabilityCatalog::PROGRAM_HEAD_VIEW, [
                    'institution_id' => $currentAttempt->institution_id,
                    'program' => $program->code,
                ])->allowed) {
                continue;
            }

            $selection = $this->currentSelection($currentAttempt, $program, $cycle);
            if ($selection === false) {
                return null;
            }
            $inPreferences = in_array($programCode, [
                $currentAttempt->program_preference_1_code,
                $currentAttempt->program_preference_2_code,
                $currentAttempt->program_preference_3_code,
            ], true);
            $followUp = $this->currentFollowUp($currentAttempt, $program, $inPreferences || $selection !== null);
            if ($followUp === null) {
                return null;
            }

            $hasExactProgramRelationship = $inPreferences || $selection !== null || $followUp;
            if (! $hasExactProgramRelationship) {
                $pool = $this->currentPool($currentAttempt);
                if ($pool === false) {
                    return null;
                }
                $inCurrentPool = $pool !== null && ProgramPoolOption::query()
                    ->where('program_pool_id', $pool->getKey())
                    ->where('program_id', $program->getKey())
                    ->exists();

                if (! $inCurrentPool) {
                    continue;
                }
            }

            $advised = $this->currentAdvisedStatus($currentAttempt);
            if ($advised === null) {
                return null;
            }

            if ($this->hasCurrentRelease($currentAttempt)
                || $advised
                || $selection !== null
                || $followUp) {
                $candidates[] = $key;
            }
        }

        return $candidates;
    }

    private function currentPool(AdmissionAttempt $attempt): ProgramPool|false|null
    {
        $version = ProgramPool::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->max('version');

        if ($version === null) {
            return null;
        }

        $pools = ProgramPool::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('version', $version)
            ->get();

        return $pools->count() === 1 ? $pools->first() : false;
    }

    /**
     * @return ProgramSelection|false|null False means a malformed or competing current binding.
     */
    private function currentSelection(AdmissionAttempt $attempt, Program $program, AcademicCycle $cycle): ProgramSelection|false|null
    {
        $selections = ProgramSelection::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('program_id', $program->getKey())
            ->where('academic_cycle_id', $cycle->getKey())
            ->whereIn('status', ProgramSelection::NON_TERMINAL_STATUSES)
            ->get();

        if ($selections->count() > 1) {
            return false;
        }

        $selection = $selections->first();
        if ($selection === null) {
            return null;
        }

        $pool = ProgramPool::query()
            ->whereKey($selection->program_pool_id)
            ->where('admission_attempt_id', $attempt->getKey())
            ->first();
        $optionCount = ProgramPoolOption::query()
            ->whereKey($selection->program_pool_option_id)
            ->where('program_pool_id', $selection->program_pool_id)
            ->where('program_id', $program->getKey())
            ->count();

        if ($pool === null || $optionCount !== 1) {
            return false;
        }

        return $selection;
    }

    private function currentFollowUp(AdmissionAttempt $attempt, Program $program, bool $hasIndependentRelationship): ?bool
    {
        $followUps = ProgramFollowUp::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('program_id', $program->getKey())
            ->whereIn('status', ProgramFollowUp::OPEN_STATUSES)
            ->get();

        if ($followUps->isEmpty()) {
            return false;
        }
        if ($followUps->count() !== 1) {
            return null;
        }

        $followUp = $followUps->first();
        if ($followUp->program_pool_id === null) {
            return $hasIndependentRelationship ? true : null;
        }

        $linkedPool = ProgramPool::query()
            ->whereKey($followUp->program_pool_id)
            ->where('admission_attempt_id', $attempt->getKey())
            ->first();
        if ($linkedPool === null) {
            return null;
        }

        return ProgramPoolOption::query()
            ->where('program_pool_id', $linkedPool->getKey())
            ->where('program_id', $program->getKey())
            ->exists()
            ? true
            : null;
    }

    private function currentAdvisedStatus(AdmissionAttempt $attempt): ?bool
    {
        $latestVersion = ConsultationDecision::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->max('version');

        if ($latestVersion === null) {
            return false;
        }

        $currentDecisions = ConsultationDecision::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('version', $latestVersion)
            ->get(['decision_type']);

        if ($currentDecisions->count() !== 1) {
            return null;
        }

        return in_array($currentDecisions->first()->decision_type, ['approve', 'modify', 'override'], true);
    }

    private function hasCurrentRelease(AdmissionAttempt $attempt): bool
    {
        $documentId = $attempt->current_result_document_id;
        if ($documentId === null
            || ! ResultDocument::query()
                ->whereKey($documentId)
                ->where('admission_attempt_id', $attempt->getKey())
                ->where('status', ResultDocument::STATUS_READY)
                ->exists()) {
            return false;
        }

        return ResultRelease::query()
            ->where('admission_attempt_id', $attempt->getKey())
            ->where('result_document_id', $documentId)
            ->where('is_current', true)
            ->whereNotNull('released_at')
            ->whereNull('unreleased_at')
            ->whereNull('superseded_at')
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('channel')
                ->orWhere('channel', '!=', 'physical')
                ->orWhereNotNull('physical_handover_at'))
            ->exists();
    }
}
