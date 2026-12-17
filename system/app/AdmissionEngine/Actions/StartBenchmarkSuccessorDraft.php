<?php

namespace App\AdmissionEngine\Actions;

use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;

final readonly class StartBenchmarkSuccessorDraft
{
    public function __construct(private SaveBenchmarkSuccessorDraft $save) {}

    public function handle(User $actor, Program $program, AcademicCycle $cycle, string $reason, string $idempotencyKey): AdmissionBenchmarkRevision
    {
        return $this->save->start($actor, $program, $cycle, $reason, $idempotencyKey);
    }
}
