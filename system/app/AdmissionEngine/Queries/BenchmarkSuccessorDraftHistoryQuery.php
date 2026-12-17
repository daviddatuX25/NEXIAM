<?php

namespace App\AdmissionEngine\Queries;

use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class BenchmarkSuccessorDraftHistoryQuery
{
    public function __construct(private BenchmarkSuccessorDraftProtocol $protocol) {}

    /** @return Collection<int,AdmissionBenchmarkRevision> */
    public function handle(User $actor, Program $program, AcademicCycle $cycle, string $draftIdentity): Collection
    {
        try {
            return DB::transaction(function () use ($actor, $program, $cycle, $draftIdentity): Collection {
                $this->protocol->lockTimeout();
                [, $lockedProgram, $lockedCycle] = $this->protocol->freshScope(
                    $actor,
                    $program,
                    $cycle,
                    CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW,
                    false,
                );
                if (! Str::isUuid($draftIdentity)) {
                    throw (new ModelNotFoundException)->setModel(AdmissionBenchmarkDraft::class);
                }
                $draft = AdmissionBenchmarkDraft::query()->where('draft_identity', $draftIdentity)
                    ->where('draft_protocol', 'incomplete_successor')
                    ->where('institution_id', $lockedProgram->institution_id)->where('program_id', $lockedProgram->id)
                    ->where('academic_cycle_id', $lockedCycle->id)->firstOrFail();

                $this->protocol->assertCurrentChain($draft);

                return AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->orderBy('version')->get();
            });
        } catch (QueryException $exception) {
            $conflict = $this->protocol->databaseWriteConflict($exception);
            if ($conflict !== null) {
                throw $conflict;
            }

            throw $exception;
        }
    }
}
