<?php

use App\AdmissionEngine\Actions\PrecomputeAdmissionSupportSnapshot;
use App\AdmissionEngine\AdmissionEngineRegistry;
use App\AdmissionEngine\Contracts\AdmissionEngineProvider;
use App\AdmissionEngine\DTOs\AdmissionInputPayload;
use App\AdmissionEngine\DTOs\EngineEvaluationResult;
use App\AdmissionEngine\DTOs\ProgramCompatibilityItem;
use App\AdmissionEngine\Jobs\PrecomputeApplicantCmiJob;
use App\Consultation\Support\ConsultationScoreProjection;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Admission\AdmissionSupportSnapshot;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

test('program compatibility item accepts and preserves float precision', function (): void {
    $item = new ProgramCompatibilityItem(
        rank: 1,
        programCode: 'BSIT',
        programName: 'Information Technology',
        compatibilityIndex: 88.42,
        band: 'high_match',
        passedCutoff: true,
        drivers: ['Quantitative score meets honors benchmark'],
    );

    expect($item->compatibilityIndex)->toBe(88.42)
        ->and($item->toArray()['compatibility_index'])->toBe(88.42);
});

test('precompute applicant cmi job implements unique queueable contract', function (): void {
    $job = new PrecomputeApplicantCmiJob(12345);

    expect($job->uniqueId())->toBe('12345')
        ->and($job->tries)->toBe(3)
        ->and($job->uniqueFor)->toBe(300);
});
