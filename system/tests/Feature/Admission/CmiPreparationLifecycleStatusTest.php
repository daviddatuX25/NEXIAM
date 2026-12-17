<?php

use App\Admission\Actions\ResumeCmiApplicantPreparation;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Actions\QueueApplicantCmiPreparation;
use App\AdmissionEngine\Actions\ReadCmiApplicantPreparation;
use App\Consultation\Jobs\CmiApplicantPreparationJob;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\CmiApplicantPreparation;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\FictionalCmiEvaluationTestServiceProvider;

require_once __DIR__.'/../../Support/FictionalCmiJourney.php';
require_once __DIR__.'/../../Support/BenchmarkFixtureHelpers.php';

beforeEach(function (): void {
    $connection = DB::connection();
    if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:'
        || $connection->transactionLevel() !== 1) {
        throw new RuntimeException('CMI lifecycle tests require their isolated SQLite transaction before setup.');
    }

    $connection->rollBack();
    $this->lifecycleCmiDatabase = createFictionalCmiOwnedTarget();
    $this->lifecycleCmiStorage = '/tmp/'.basename($this->lifecycleCmiDatabase, '.sqlite').'-storage';
    if (! mkdir($this->lifecycleCmiStorage, 0700)) {
        throw new RuntimeException('Could not exclusively create the lifecycle CMI test storage.');
    }
    $fixture = bootstrapFictionalCmiJourney($this->lifecycleCmiDatabase, $this->lifecycleCmiStorage);
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => $this->lifecycleCmiDatabase,
        'database.connections.sqlite.url' => null,
        'queue.default' => 'database',
        'queue.connections.cmi-preparation.connection' => 'sqlite',
        'queue.connections.cmi-preparation.table' => 'jobs',
        'queue.connections.cmi-preparation.retry_after' => 300,
        'queue.connections.cmi-preparation.after_commit' => true,
        'filesystems.disks.local.root' => $this->lifecycleCmiStorage,
        'filesystems.disks.public.root' => $this->lifecycleCmiStorage.'/public',
        'education_catalogs.intake_enabled' => true,
        'admission_engine.successor_authoring_enabled' => true,
        'admission_engine.profile_generation_enabled' => true,
        'admission_engine.cmi_enabled' => true,
        'admission_engine.cmi_preparation.enabled' => true,
        'admission_engine.cmi_preparation.consumers' => 1,
        'admission_engine.cmi_preparation.job_timeout_seconds' => 210,
        'admission_engine.cmi_preparation.worker_timeout_seconds' => 240,
        'admission_engine.cmi_preparation.provider_timeout_seconds' => 120.0,
        'admission_engine.cmi_preparation.command_deadline_seconds' => 180,
        'admission_engine.tabfm_regression' => [
            'endpoint' => 'http://fictional-test-adapter.invalid',
            'signing_secret' => 'fictional-test-adapter-does-not-use-network',
            'execution_enabled' => true,
            'input_contract_identity' => 'cmi-course-education-onehot-v1',
            'target_definition_identity' => 'unreviewed-authored-alignment-v1',
            'processing_purpose' => 'cmi_advisory_v1',
            'max_context_rows' => 156,
            'max_features' => 24,
            'max_queries' => 1,
            'connect_timeout_seconds' => 1.0,
            'timeout_seconds' => 120.0,
            'command_deadline_seconds' => 180,
            'protocol' => 'tabfm-regression-matrix-v1',
        ],
    ]);
    DB::purge('sqlite');
    DB::setDefaultConnection('sqlite');
    putenv('NEXIAM_CMI_FICTIONAL_DATABASE='.$this->lifecycleCmiDatabase);
    $this->app->register(FictionalCmiEvaluationTestServiceProvider::class);
    $guidanceActor = User::query()->findOrFail($fixture['guidance_id']);
    $cycle = AcademicCycle::query()->findOrFail($fixture['cycle_id']);
    publishFictionalCmiSuccessorFixture($guidanceActor, $cycle);
    $case = createFictionalCmiAcceptedApplicant($fixture);
    $this->lifecycleCmiActor = $case['actor'];
    $this->lifecycleCmiAttempt = $case['attempt'];
});

afterEach(function (): void {
    putenv('NEXIAM_CMI_FICTIONAL_DATABASE');
    if (isset($this->lifecycleCmiDatabase) && is_file($this->lifecycleCmiDatabase)
        && ! is_link($this->lifecycleCmiDatabase) && str_starts_with($this->lifecycleCmiDatabase, '/tmp/nexiam-cmi-fictional-')) {
        unlink($this->lifecycleCmiDatabase);
    }
    if (isset($this->lifecycleCmiStorage) && is_dir($this->lifecycleCmiStorage)
        && str_starts_with($this->lifecycleCmiStorage, '/tmp/nexiam-cmi-fictional-')) {
        File::deleteDirectory($this->lifecycleCmiStorage);
    }
});

test('running request scope changes reveal only generic status and do not create a second active request', function (): void {
    Queue::fake();
    $created = app(QueueApplicantCmiPreparation::class)->handle(
        $this->lifecycleCmiActor,
        $this->lifecycleCmiAttempt,
        (string) Str::uuid(),
    );
    $request = CmiApplicantPreparation::query()->findOrFail($created['request_id']);
    $programIds = $request->program_ids;
    expect($programIds)->toHaveCount(13);
    Program::query()->whereKey($programIds[0])->update(['is_active' => false]);

    $status = app(ReadCmiApplicantPreparation::class)->latest($this->lifecycleCmiActor, $this->lifecycleCmiAttempt);
    $httpStatus = $this->actingAs($this->lifecycleCmiActor)
        ->getJson(route('admission-support.cmi.preparation', $this->lifecycleCmiAttempt));
    $joined = $this->actingAs($this->lifecycleCmiActor)
        ->postJson(route('admission-support.cmi.preparation.store', $this->lifecycleCmiAttempt), [
            'idempotency_key' => (string) Str::uuid(),
        ])
        ->assertAccepted()
        ->json();

    expect($status['request'])->toBe(['state' => CmiApplicantPreparation::STATE_QUEUED, 'scope_changed' => true])
        ->and($httpStatus->status())->toBe(200)
        ->and($httpStatus->json())->toBe(['request' => ['state' => CmiApplicantPreparation::STATE_QUEUED, 'scope_changed' => true]])
        ->and($joined)->toBe(['state' => CmiApplicantPreparation::STATE_QUEUED, 'scope_changed' => true])
        ->and(CmiApplicantPreparation::query()->where('admission_attempt_id', $this->lifecycleCmiAttempt->getKey())->count())->toBe(1)
        ->and((int) $request->fresh()->active_admission_attempt_id)->toBe((int) $this->lifecycleCmiAttempt->getKey())
        ->and(Queue::pushed(CmiApplicantPreparationJob::class))->toHaveCount(1);
});

test('terminal scope-changed request holds a new Load when no replacement manifest exists', function (): void {
    Queue::fake();
    $created = app(QueueApplicantCmiPreparation::class)->handle(
        $this->lifecycleCmiActor,
        $this->lifecycleCmiAttempt,
        (string) Str::uuid(),
    );
    $previous = CmiApplicantPreparation::query()->findOrFail($created['request_id']);
    $programIds = $previous->program_ids;
    $previous->forceFill([
        'active_admission_attempt_id' => null,
        'state' => CmiApplicantPreparation::STATE_COMPLETED,
        'finished_at' => now(),
    ])->save();
    Program::query()->whereKey($programIds[0])->update(['is_active' => false]);

    $status = app(ReadCmiApplicantPreparation::class)->latest($this->lifecycleCmiActor, $this->lifecycleCmiAttempt);
    $result = fn () => app(QueueApplicantCmiPreparation::class)->handle(
        $this->lifecycleCmiActor,
        $this->lifecycleCmiAttempt,
        (string) Str::uuid(),
    );

    expect($status['request'])->toBe(['state' => CmiApplicantPreparation::STATE_COMPLETED, 'scope_changed' => true])
        ->and($result)->toThrow(BenchmarkDraftConflict::class)
        ->and(CmiApplicantPreparation::query()->where('admission_attempt_id', $this->lifecycleCmiAttempt->getKey())->count())->toBe(1)
        ->and($previous->fresh()->state)->toBe(CmiApplicantPreparation::STATE_COMPLETED);
});

test('status is redacted when access moves from every pinned course to another current course', function (): void {
    Queue::fake();
    $created = app(QueueApplicantCmiPreparation::class)->handle(
        $this->lifecycleCmiActor,
        $this->lifecycleCmiAttempt,
        (string) Str::uuid(),
    );
    $request = CmiApplicantPreparation::query()->findOrFail($created['request_id']);
    $programIds = $request->program_ids;
    expect($programIds)->toHaveCount(13);
    $request->forceFill(['program_ids' => [$programIds[0]]])->save();
    Program::query()->whereKey($programIds[0])->update(['is_active' => false]);

    $status = app(ReadCmiApplicantPreparation::class)->latest($this->lifecycleCmiActor, $this->lifecycleCmiAttempt);

    expect($status['request'])->toBe(['state' => CmiApplicantPreparation::STATE_QUEUED, 'scope_changed' => true]);
});

test('authorized aggregate projection runs inside its current case and course fence', function (): void {
    Queue::fake();
    $created = app(QueueApplicantCmiPreparation::class)->handle(
        $this->lifecycleCmiActor,
        $this->lifecycleCmiAttempt,
        (string) Str::uuid(),
    );
    $request = CmiApplicantPreparation::query()->findOrFail($created['request_id']);

    $projection = app(ReadCmiApplicantPreparation::class)->withCurrentCourses(
        $this->lifecycleCmiActor,
        $this->lifecycleCmiAttempt,
        $request->program_ids,
        fn (bool $scopeChanged, AdmissionAttempt $lockedAttempt, AcademicCycle $cycle): array => [
            'scope_changed' => $scopeChanged,
            'in_transaction' => DB::transactionLevel() > 0,
            'attempt_id' => (int) $lockedAttempt->getKey(),
            'cycle_id' => (int) $cycle->getKey(),
        ],
    );

    expect($projection)->toBe([
        'scope_changed' => false,
        'in_transaction' => true,
        'attempt_id' => (int) $this->lifecycleCmiAttempt->getKey(),
        'cycle_id' => (int) $this->lifecycleCmiAttempt->academic_cycle_id,
    ]);
});

test('status is denied when all pinned courses leave current scope', function (): void {
    Queue::fake();
    $created = app(QueueApplicantCmiPreparation::class)->handle(
        $this->lifecycleCmiActor,
        $this->lifecycleCmiAttempt,
        (string) Str::uuid(),
    );
    $request = CmiApplicantPreparation::query()->findOrFail($created['request_id']);
    Program::query()->whereKey($request->program_ids)->update(['is_active' => false]);

    expect(fn () => app(ReadCmiApplicantPreparation::class)->latest($this->lifecycleCmiActor, $this->lifecycleCmiAttempt))
        ->toThrow(AuthorizationException::class);
});

test('a cross-scope actor cannot read another participant request or its aggregates', function (): void {
    Queue::fake();
    app(QueueApplicantCmiPreparation::class)->handle(
        $this->lifecycleCmiActor,
        $this->lifecycleCmiAttempt,
        (string) Str::uuid(),
    );
    $otherActor = User::factory()->create();

    expect(fn () => app(ReadCmiApplicantPreparation::class)->latest($otherActor, $this->lifecycleCmiAttempt))
        ->toThrow(AuthorizationException::class);
});
test('status is denied after current applicant case access is revoked', function (): void {
    Queue::fake();
    app(QueueApplicantCmiPreparation::class)->handle(
        $this->lifecycleCmiActor,
        $this->lifecycleCmiAttempt,
        (string) Str::uuid(),
    );
    $this->lifecycleCmiActor->staffProfile()->firstOrFail()
        ->forceFill(['status' => StaffProfile::STATUS_INACTIVE])
        ->save();

    expect(fn () => app(ReadCmiApplicantPreparation::class)->latest($this->lifecycleCmiActor, $this->lifecycleCmiAttempt))
        ->toThrow(AuthorizationException::class);
});
test('a failed request with changed scope cannot be resumed under its old course set', function (): void {
    Queue::fake();
    $created = app(QueueApplicantCmiPreparation::class)->handle(
        $this->lifecycleCmiActor,
        $this->lifecycleCmiAttempt,
        (string) Str::uuid(),
    );
    $request = CmiApplicantPreparation::query()->findOrFail($created['request_id']);
    Program::query()->whereKey($request->program_ids[0])->update(['is_active' => false]);
    $request->forceFill([
        'active_admission_attempt_id' => null,
        'state' => CmiApplicantPreparation::STATE_FAILED,
        'reason' => 'coordinator_failed',
    ])->save();

    expect(fn () => app(ResumeCmiApplicantPreparation::class)->handle($this->lifecycleCmiActor, $request))
        ->toThrow(AuthorizationException::class);
    expect($request->fresh()->state)->toBe(CmiApplicantPreparation::STATE_FAILED)
        ->and(Queue::pushed(CmiApplicantPreparationJob::class))->toHaveCount(1);
});
