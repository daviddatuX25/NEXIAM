<?php

use App\Admission\Queries\AcademicProgressCandidates;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ProgramFollowUp;
use App\Models\Admission\ProgramPool;
use App\Models\Admission\ProgramPoolOption;
use App\Models\Admission\ProgramSelection;
use App\Models\Foundation\Program;
use App\Models\Release\ConsultationDecision;
use App\Models\Release\ResultDocument;
use App\Models\Release\ResultRelease;
use App\Models\User;
use Illuminate\Support\Str;

function createAcademicProgressPool(AdmissionAttempt $attempt, array $programs, int $version = 1, ?ProgramPool $predecessor = null): ProgramPool
{
    $pool = ProgramPool::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'version' => $version,
        'predecessor_id' => $predecessor?->getKey(),
        'actor_user_id' => User::query()->where('email', 'guidance.counselor@nexiam.test')->value('id'),
        'reason' => 'Synthetic Tier A current pool',
        'source' => 'guidance',
        'idempotency_key' => (string) Str::uuid(),
        'created_at' => now(),
    ]);

    foreach (array_values($programs) as $index => $program) {
        ProgramPoolOption::query()->create([
            'program_pool_id' => $pool->getKey(),
            'program_id' => $program->getKey(),
            'display_order' => $index + 1,
            'basis' => ProgramPoolOption::BASIS_GUIDANCE_OPTION,
            'created_at' => now(),
        ]);
    }

    return $pool;
}

function createAcademicProgressFollowUp(AdmissionAttempt $attempt, Program $program, ProgramPool $pool, string $status): ProgramFollowUp
{
    return ProgramFollowUp::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'program_id' => $program->getKey(),
        'program_pool_id' => $pool->getKey(),
        'opened_by_user_id' => User::query()->where('email', 'guidance.counselor@nexiam.test')->value('id'),
        'status' => $status,
        'reason' => 'Synthetic Tier A progress evidence',
        'idempotency_key' => (string) Str::uuid(),
        'version' => 1,
        'opened_at' => now(),
    ]);
}

function createAcademicProgressDecision(AdmissionAttempt $attempt, User $actor, string $decisionType, int $version = 1): ConsultationDecision
{
    return ConsultationDecision::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'counselor_user_id' => $actor->getKey(),
        'decision_type' => $decisionType,
        'version' => $version,
        'idempotency_key' => (string) Str::uuid(),
    ]);
}

function academicProgressProgram(User $actor, AdmissionAttempt $attempt, ?string $excludeCode = null): Program
{
    return Program::query()
        ->where('institution_id', $attempt->institution_id)
        ->whereIn('code', $actor->actorScope()->programCodes)
        ->when($excludeCode !== null, fn ($query) => $query->where('code', '!=', $excludeCode))
        ->firstOrFail();
}

test('academic progress candidates require an authorized exact-program current Tier A fact', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('academic-progress-candidate@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $dean = User::query()->where('email', 'cas.dean@nexiam.test')->firstOrFail();
    $program = academicProgressProgram($dean, $attempt);
    $foreignProgram = Program::query()
        ->where('institution_id', $attempt->institution_id)
        ->whereNotIn('code', $dean->actorScope()->programCodes)
        ->firstOrFail();
    $pool = createAcademicProgressPool($attempt, [$program, $foreignProgram]);

    createAcademicProgressFollowUp($attempt, $program, $pool, ProgramFollowUp::STATUS_OPEN);
    createAcademicProgressFollowUp($attempt, $foreignProgram, $pool, ProgramFollowUp::STATUS_OPEN);

    expect(app(AcademicProgressCandidates::class)->candidates($attempt, $dean, [
        'program_record_'.$program->code,
        ['key' => 'program_record_'.$program->code],
        'program_record_'.$foreignProgram->code,
    ]))->toBe(['program_record_'.$program->code]);
});

test('academic progress candidates are available to an assigned Program Head under the same Tier A boundary', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('academic-progress-head@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $head = User::query()->where('email', 'program.head.bsit@nexiam.test')->firstOrFail();
    $program = academicProgressProgram($head, $attempt);
    $pool = createAcademicProgressPool($attempt, [$program]);
    createAcademicProgressFollowUp($attempt, $program, $pool, ProgramFollowUp::STATUS_OPEN);

    expect(app(AcademicProgressCandidates::class)->candidates(
        $attempt,
        $head,
        ['program_record_'.$program->code],
    ))->toBe(['program_record_'.$program->code]);
});

test('academic progress candidates ignore resolved follow-ups', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('academic-progress-stale@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $dean = User::query()->where('email', 'cas.dean@nexiam.test')->firstOrFail();
    $program = academicProgressProgram($dean, $attempt);
    $pool = createAcademicProgressPool($attempt, [$program]);
    createAcademicProgressFollowUp($attempt, $program, $pool, ProgramFollowUp::STATUS_CLEARED_BY_PH);

    expect(app(AcademicProgressCandidates::class)->candidates(
        $attempt,
        $dean,
        ['program_record_'.$program->code],
    ))->toBe([]);
});

test('academic progress candidates include a unique current advised status for a related program', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('academic-progress-advised@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $dean = User::query()->where('email', 'cas.dean@nexiam.test')->firstOrFail();
    $program = academicProgressProgram($dean, $attempt);
    $attempt->forceFill(['program_preference_1_code' => $program->code])->save();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    createAcademicProgressDecision($attempt, $guidance, 'approve');

    expect(app(AcademicProgressCandidates::class)->candidates(
        $attempt,
        $dean,
        ['program_record_'.$program->code],
    ))->toBe(['program_record_'.$program->code]);
});

test('academic progress candidates return unresolved for ambiguous current advising versions', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('academic-progress-advising-conflict@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $dean = User::query()->where('email', 'cas.dean@nexiam.test')->firstOrFail();
    $program = academicProgressProgram($dean, $attempt);
    $attempt->forceFill(['program_preference_1_code' => $program->code])->save();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    createAcademicProgressDecision($attempt, $guidance, 'approve', 2);
    createAcademicProgressDecision($attempt, $guidance, 'refer', 2);

    expect(app(AcademicProgressCandidates::class)->candidates(
        $attempt,
        $dean,
        ['program_record_'.$program->code],
    ))->toBeNull();
});

test('academic progress candidates honor the current pool relationship and ignore predecessor-only membership', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('academic-progress-current-pool@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $dean = User::query()->where('email', 'cas.dean@nexiam.test')->firstOrFail();
    $scopeCodes = $dean->actorScope()->programCodes;
    $programA = academicProgressProgram($dean, $attempt);
    $programB = academicProgressProgram($dean, $attempt, $programA->code);
    $attempt->forceFill([
        'program_preference_1_code' => $programA->code,
        'program_preference_2_code' => null,
        'program_preference_3_code' => null,
    ])->save();
    $poolV1 = createAcademicProgressPool($attempt, [$programA, $programB]);
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    createAcademicProgressDecision($attempt, $guidance, 'approve');
    $query = app(AcademicProgressCandidates::class);
    $destinations = ['program_record_'.$programB->code];
    $currentPoolCandidates = $query->candidates($attempt, $dean, $destinations);
    createAcademicProgressPool($attempt, [$programA], 2, $poolV1);

    expect($scopeCodes)->toContain($programB->code)
        ->and($currentPoolCandidates)->toBe(['program_record_'.$programB->code])
        ->and($query->candidates($attempt, $dean, $destinations))->toBe([]);
});
test('an unrelated pool option change does not alter a target program follow-up candidate', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('academic-progress-pool-noninterference@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $dean = User::query()->where('email', 'cas.dean@nexiam.test')->firstOrFail();
    $scopeCodes = $dean->actorScope()->programCodes;
    $programA = academicProgressProgram($dean, $attempt);
    $programB = academicProgressProgram($dean, $attempt, $programA->code);
    $poolV1 = createAcademicProgressPool($attempt, [$programA, $programB]);
    createAcademicProgressFollowUp($attempt, $programA, $poolV1, ProgramFollowUp::STATUS_OPEN);
    $query = app(AcademicProgressCandidates::class);
    $destinations = ['program_record_'.$programA->code];
    $beforeUnrelatedChange = $query->candidates($attempt, $dean, $destinations);
    createAcademicProgressPool($attempt, [$programA], 2, $poolV1);

    expect($scopeCodes)->toContain($programB->code)
        ->and($beforeUnrelatedChange)->toBe(['program_record_'.$programA->code])
        ->and($query->candidates($attempt, $dean, $destinations))->toBe($beforeUnrelatedChange);
});

test('academic progress candidates return unresolved for an inconsistent current selection binding', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('academic-progress-selection-conflict@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $dean = User::query()->where('email', 'cas.dean@nexiam.test')->firstOrFail();
    $programA = academicProgressProgram($dean, $attempt);
    $programB = academicProgressProgram($dean, $attempt, $programA->code);
    $pool = createAcademicProgressPool($attempt, [$programA, $programB]);
    $otherProgramOption = ProgramPoolOption::query()
        ->where('program_pool_id', $pool->getKey())
        ->where('program_id', $programA->getKey())
        ->firstOrFail();
    ProgramSelection::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'program_pool_id' => $pool->getKey(),
        'program_pool_option_id' => $otherProgramOption->getKey(),
        'program_id' => $programB->getKey(),
        'academic_cycle_id' => $attempt->academic_cycle_id,
        'status' => ProgramSelection::STATUS_ACTIVE,
        'source' => ProgramSelection::SOURCE_STUDENT_SELF,
        'version' => 1,
        'idempotency_key' => (string) Str::uuid(),
    ]);

    expect(app(AcademicProgressCandidates::class)->candidates(
        $attempt,
        $dean,
        ['program_record_'.$programB->code],
    ))->toBeNull();
});

test('a valid standing selection remains current after its pool is superseded', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('academic-progress-standing-selection@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $dean = User::query()->where('email', 'cas.dean@nexiam.test')->firstOrFail();
    $programA = academicProgressProgram($dean, $attempt);
    $programB = academicProgressProgram($dean, $attempt, $programA->code);
    $poolV1 = createAcademicProgressPool($attempt, [$programA, $programB]);
    $programAOption = ProgramPoolOption::query()
        ->where('program_pool_id', $poolV1->getKey())
        ->where('program_id', $programA->getKey())
        ->firstOrFail();
    ProgramSelection::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'program_pool_id' => $poolV1->getKey(),
        'program_pool_option_id' => $programAOption->getKey(),
        'program_id' => $programA->getKey(),
        'academic_cycle_id' => $attempt->academic_cycle_id,
        'status' => ProgramSelection::STATUS_ACTIVE,
        'source' => ProgramSelection::SOURCE_STUDENT_SELF,
        'version' => 1,
        'idempotency_key' => (string) Str::uuid(),
    ]);
    createAcademicProgressPool($attempt, [$programB], 2, $poolV1);

    expect(app(AcademicProgressCandidates::class)->candidates(
        $attempt,
        $dean,
        ['program_record_'.$programA->code],
    ))->toBe(['program_record_'.$programA->code]);
});

test('academic progress release evidence requires the exact current unsuperseded document', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('academic-progress-release-binding@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $dean = User::query()->where('email', 'cas.dean@nexiam.test')->firstOrFail();
    $program = academicProgressProgram($dean, $attempt);
    $attempt->forceFill(['program_preference_1_code' => $program->code])->save();
    $currentDocument = ResultDocument::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'template_version' => 'tier-a-current-test',
        'checksum' => str_repeat('b', 64),
        'status' => ResultDocument::STATUS_READY,
        'version' => 1,
    ]);
    $predecessorDocument = ResultDocument::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'template_version' => 'tier-a-predecessor-test',
        'checksum' => str_repeat('c', 64),
        'status' => ResultDocument::STATUS_READY,
        'version' => 1,
    ]);
    $attempt->forceFill(['current_result_document_id' => $currentDocument->getKey()])->save();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $baseRelease = [
        'admission_attempt_id' => $attempt->getKey(),
        'released_by_user_id' => $guidance->getKey(),
        'release_version' => 1,
        'is_current' => true,
        'released_at' => now(),
        'idempotency_key' => (string) Str::uuid(),
        'mode' => 'online',
        'channel' => 'portal',
    ];
    ResultRelease::query()->create($baseRelease + ['result_document_id' => $predecessorDocument->getKey()]);
    $query = app(AcademicProgressCandidates::class);
    $destinations = ['program_record_'.$program->code];
    $predecessorOnly = $query->candidates($attempt, $dean, $destinations);
    ResultRelease::query()->create(array_merge($baseRelease, [
        'result_document_id' => $currentDocument->getKey(),
        'idempotency_key' => (string) Str::uuid(),
        'superseded_at' => now(),
    ]));

    expect($predecessorOnly)->toBe([])
        ->and($query->candidates($attempt, $dean, $destinations))->toBe([]);
});

test('academic progress release candidates do not vary with current release-channel multiplicity', function (): void {
    seedE2Foundation();
    $attempt = submitSyntheticApplicant('academic-progress-release-channels@example.test')['attempt'];
    $attempt->update(['status' => AdmissionAttempt::STATUS_ACCEPTED]);
    $dean = User::query()->where('email', 'cas.dean@nexiam.test')->firstOrFail();
    $program = academicProgressProgram($dean, $attempt);
    $attempt->forceFill(['program_preference_1_code' => $program->code])->save();
    $document = ResultDocument::query()->create([
        'admission_attempt_id' => $attempt->getKey(),
        'template_version' => 'tier-a-current-test',
        'checksum' => str_repeat('a', 64),
        'status' => ResultDocument::STATUS_READY,
        'version' => 1,
    ]);
    $attempt->forceFill(['current_result_document_id' => $document->getKey()])->save();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $createRelease = static function (string $channel, int $version, bool $physicalHandover = false) use ($attempt, $document, $guidance): void {
        ResultRelease::query()->create([
            'admission_attempt_id' => $attempt->getKey(),
            'result_document_id' => $document->getKey(),
            'released_by_user_id' => $guidance->getKey(),
            'release_version' => $version,
            'is_current' => true,
            'released_at' => now(),
            'idempotency_key' => (string) Str::uuid(),
            'mode' => $channel === 'physical' ? 'f2f' : 'online',
            'channel' => $channel,
            'physical_handover_at' => $physicalHandover ? now() : null,
            'handover_counselor_user_id' => $physicalHandover ? $guidance->getKey() : null,
        ]);
    };
    $query = app(AcademicProgressCandidates::class);
    $destinations = ['program_record_'.$program->code];
    $createRelease('physical', 1);
    $withoutHandover = $query->candidates($attempt, $dean, $destinations);
    ResultRelease::query()->where('admission_attempt_id', $attempt->getKey())
        ->where('result_document_id', $document->getKey())
        ->where('channel', 'physical')
        ->firstOrFail()
        ->forceFill([
            'physical_handover_at' => now(),
            'handover_counselor_user_id' => $guidance->getKey(),
        ])
        ->save();
    $physicalOnly = $query->candidates($attempt, $dean, $destinations);
    $createRelease('portal', 2);

    expect($withoutHandover)->toBe([])
        ->and($physicalOnly)->toBe(['program_record_'.$program->code])
        ->and($query->candidates($attempt, $dean, $destinations))->toBe($physicalOnly);
});
