<?php

use App\AdmissionEngine\Actions\ClaimCmiPairWork;
use App\AdmissionEngine\Actions\EvaluateCmiCommand;
use App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft;
use App\AdmissionEngine\Contracts\RegressionPredictor;
use App\AdmissionEngine\DTOs\TabFmRegressionPrediction;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Exceptions\TabFmRegressionUnavailable;
use App\AdmissionEngine\Queries\CmiCourseStatusProjection;
use App\AdmissionEngine\Support\CmiContextBuilder;
use App\AdmissionEngine\Support\CmiEvaluationCommandStore;
use App\AdmissionEngine\Support\CmiPreparationBudget;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Consultation\Jobs\CmiPreparationJob;
use App\Consultation\Support\CmiPreparationSessionAccess;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Admission\CmiPairWork;
use App\Models\Admission\ProgramFollowUp;
use App\Models\Auth\StaffAuthenticationState;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Operation;
use App\Models\Foundation\Program;
use App\Models\StaffProfile;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\ConstantDecimalRegressionPredictor;
use Tests\Support\FictionalCmiEvaluationTestServiceProvider;

require_once __DIR__.'/../../Support/FictionalCmiJourney.php';
require_once __DIR__.'/../../Support/BenchmarkFixtureHelpers.php';

beforeEach(function (): void {
    Carbon::setTestNow('2026-11-01 12:00:00');
    $connection = DB::connection();
    if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:'
        || $connection->transactionLevel() !== 1) {
        throw new RuntimeException('CMI command tests require the isolated SQLite test transaction before setup.');
    }

    $connection->rollBack();
    $this->cmiCommandDatabase = createFictionalCmiOwnedTarget();
    $this->cmiCommandStorage = '/tmp/'.basename($this->cmiCommandDatabase, '.sqlite').'-storage';
    if (! mkdir($this->cmiCommandStorage, 0700)) {
        throw new RuntimeException('Could not exclusively create fictional CMI command storage.');
    }
    $fixture = bootstrapFictionalCmiJourney($this->cmiCommandDatabase, $this->cmiCommandStorage);
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => $this->cmiCommandDatabase,
        'database.connections.sqlite.url' => null,
        'filesystems.disks.local.root' => $this->cmiCommandStorage,
        'filesystems.disks.public.root' => $this->cmiCommandStorage.'/public',
        'education_catalogs.intake_enabled' => true,
        'admission_engine.successor_authoring_enabled' => true,
        'admission_engine.profile_generation_enabled' => true,
        'admission_engine.cmi_enabled' => true,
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
            'timeout_seconds' => 2.0,
            'command_deadline_seconds' => 60,
            'protocol' => 'tabfm-regression-matrix-v1',
        ],
    ]);
    DB::purge('sqlite');
    DB::setDefaultConnection('sqlite');
    if (DB::connection()->getDatabaseName() !== $this->cmiCommandDatabase || DB::connection()->transactionLevel() !== 0) {
        throw new RuntimeException('CMI command tests require the exact owned SQLite file without an enclosing transaction.');
    }

    putenv('NEXIAM_CMI_FICTIONAL_DATABASE='.$this->cmiCommandDatabase);
    $this->app->register(FictionalCmiEvaluationTestServiceProvider::class);
    $fixtureActor = User::query()->findOrFail($fixture['guidance_id']);
    $fixtureCycle = AcademicCycle::query()->findOrFail($fixture['cycle_id']);
    publishFictionalCmiSuccessorFixture($fixtureActor, $fixtureCycle);
    $this->cmiCommandFixture = $fixture;
    $case = createFictionalCmiAcceptedApplicant($fixture);
    $this->cmiCommandActor = $case['actor'];
    $this->cmiCommandAttempt = $case['attempt'];
    $this->cmiCommandProgram = $case['program'];
    $activeComparison = $this->actingAs($this->cmiCommandActor)->getJson(route('admission-support.cmi.show', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]))->assertOk();
    $this->cmiCommandRevision = (string) $activeComparison->json('source.revision_identity');
    if ($this->cmiCommandRevision === '') {
        throw new RuntimeException('The active synthetic CMI successor must provide a pinned source identity.');
    }
});

afterEach(function (): void {
    Carbon::setTestNow();
    putenv('NEXIAM_CMI_FICTIONAL_DATABASE');
    if (isset($this->cmiCommandDatabase) && is_file($this->cmiCommandDatabase)
        && ! is_link($this->cmiCommandDatabase) && str_starts_with($this->cmiCommandDatabase, '/tmp/nexiam-cmi-fictional-')) {
        unlink($this->cmiCommandDatabase);
    }
    if (isset($this->cmiCommandStorage) && is_dir($this->cmiCommandStorage)
        && str_starts_with($this->cmiCommandStorage, '/tmp/nexiam-cmi-fictional-')) {
        File::deleteDirectory($this->cmiCommandStorage);
    }
});
function enableCmiPreparationForCommandTests(): void
{
    config([
        'admission_engine.cmi_enabled' => true,
        'admission_engine.cmi_preparation.enabled' => true,
        'admission_engine.cmi_preparation.consumers' => 1,
        'admission_engine.cmi_preparation.job_timeout_seconds' => 210,
        'admission_engine.cmi_preparation.worker_timeout_seconds' => 240,
        'admission_engine.cmi_preparation.provider_timeout_seconds' => 120.0,
        'admission_engine.cmi_preparation.command_deadline_seconds' => 180,
        'admission_engine.tabfm_regression.execution_enabled' => true,
        'admission_engine.tabfm_regression.timeout_seconds' => 120.0,
        'admission_engine.tabfm_regression.command_deadline_seconds' => 180,
    ]);
}
function createCmiCommandPreparationSession(AdmissionAttempt $attempt): array
{
    $session = ConsultationSession::factory()->create([
        'academic_cycle_id' => $attempt->academic_cycle_id,
    ]);
    $assignment = ConsultationAssignment::factory()->create([
        'consultation_session_id' => $session->getKey(),
        'admission_attempt_id' => $attempt->getKey(),
    ]);

    return ['session' => $session, 'assignment' => $assignment];
}

function createCmiCommandCoworker(User $actor): User
{
    $profile = $actor->staffProfile()->firstOrFail();
    $coworker = User::factory()->create([
        'email' => 'cmi-coworker-'.strtolower((string) Str::uuid()).'@example.test',
    ]);
    $coworker->syncRoles($actor->getRoleNames());
    $coworker->syncPermissions($actor->getDirectPermissions()->pluck('name')->all());
    StaffProfile::query()->create([
        'user_id' => (int) $coworker->getKey(),
        'institution_id' => (int) $profile->institution_id,
        'department_id' => $profile->department_id,
        'office' => $profile->office,
        'program_codes' => $profile->program_codes,
        'active_cycle_code' => $profile->active_cycle_code,
        'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    StaffAuthenticationState::query()->create([
        'user_id' => (int) $coworker->getKey(),
        'activation_completed_at' => now(),
        'password_set_at' => now(),
        'must_change_password' => false,
        'session_version' => 1,
        'mfa_required' => false,
        'two_factor_generation' => (string) Str::uuid(),
    ]);

    return $coworker;
}

test('a durable command replays its original result with truthful test provenance and historical reads ignore execution disablement', function (): void {
    $predictor = app(RegressionPredictor::class);
    expect($predictor)->toBeInstanceOf(ConstantDecimalRegressionPredictor::class);
    $action = app(EvaluateCmiCommand::class);
    $key = (string) Str::uuid();

    $first = $action->handle($this->cmiCommandActor, $this->cmiCommandAttempt, $this->cmiCommandProgram, $this->cmiCommandRevision, $key);
    $this->cmiCommandAttempt->forceFill(['gwa' => 86.75])->save();
    $replay = $action->handle($this->cmiCommandActor, $this->cmiCommandAttempt, $this->cmiCommandProgram, $this->cmiCommandRevision, $key);

    expect($first['command']['status'])->toBe('succeeded')
        ->and($first['model']['prediction_origin'])->toBe('test_adapter')
        ->and($first['practice_data'])->toBeTrue()
        ->and($first['practice_data_label'])->toBe('Fictional student data')
        ->and(array_key_exists('synthetic_only', $first))->toBeFalse()
        ->and($replay)->toBe($first)
        ->and($predictor->calls)->toBe(1);

    config(['admission_engine.tabfm_regression.execution_enabled' => false]);
    expect($action->read($this->cmiCommandActor, $this->cmiCommandAttempt, $this->cmiCommandProgram, $key))->toBe($first)
        ->and($action->latest($this->cmiCommandActor, $this->cmiCommandAttempt, $this->cmiCommandProgram))->toBe($first)
        ->and($predictor->calls)->toBe(1);
});

test('a reused key with changed source or course scope conflicts without disclosing the original result', function (): void {
    $predictor = app(RegressionPredictor::class);
    $action = app(EvaluateCmiCommand::class);
    $key = (string) Str::uuid();
    $original = $action->handle($this->cmiCommandActor, $this->cmiCommandAttempt, $this->cmiCommandProgram, $this->cmiCommandRevision, $key);

    $changedSource = $action->handle($this->cmiCommandActor, $this->cmiCommandAttempt, $this->cmiCommandProgram, 'changed-source-revision', $key);
    $otherProgram = Program::query()
        ->where('institution_id', $this->cmiCommandAttempt->institution_id)
        ->where('id', '<>', $this->cmiCommandProgram->getKey())
        ->where('is_active', true)
        ->where('is_admission_offered', true)
        ->firstOrFail();
    $changedCourse = $action->handle(
        $this->cmiCommandActor,
        $this->cmiCommandAttempt,
        $otherProgram,
        $this->cmiCommandRevision,
        $key,
    );

    expect($original['command']['status'])->toBe('succeeded')
        ->and($changedSource['command']['status'])->toBe('conflicted')
        ->and($changedSource['command']['reason'])->toBe('idempotency_key_conflict')
        ->and($changedSource['source']['revision_identity'])->toBe('changed-source-revision')
        ->and($changedSource['comparisons'])->toBe([])
        ->and($changedSource['model']['context_digest'])->toBeNull()
        ->and($changedCourse['command']['status'])->toBe('conflicted')
        ->and($changedCourse['comparisons'])->toBe([])
        ->and($predictor->calls)->toBe(1);
});

test('an identical request arriving while its provider call is in flight observes pending and does not call the provider twice', function (): void {
    $constant = new ConstantDecimalRegressionPredictor;
    $action = null;
    $key = (string) Str::uuid();
    $duringInference = function () use (&$action, $key): array {
        return $action->handle(
            $this->cmiCommandActor,
            $this->cmiCommandAttempt,
            $this->cmiCommandProgram,
            $this->cmiCommandRevision,
            $key,
        );
    };
    $predictor = new class($constant, $duringInference) implements RegressionPredictor
    {
        public int $calls = 0;

        public ?array $nestedResult = null;

        public function __construct(private readonly ConstantDecimalRegressionPredictor $constant, private readonly Closure $duringInference) {}

        public function predict(array $serverCapturedEnvelope): TabFmRegressionPrediction
        {
            $this->calls++;
            $this->nestedResult = ($this->duringInference)();

            return $this->constant->predict($serverCapturedEnvelope);
        }
    };
    $this->app->instance(RegressionPredictor::class, $predictor);
    $action = app(EvaluateCmiCommand::class);

    $result = $action->handle($this->cmiCommandActor, $this->cmiCommandAttempt, $this->cmiCommandProgram, $this->cmiCommandRevision, $key);

    expect($result['command']['status'])->toBe('succeeded')
        ->and($predictor->calls)->toBe(1)
        ->and($constant->calls)->toBe(1)
        ->and($predictor->nestedResult['command']['status'])->toBe('pending')
        ->and($predictor->nestedResult['model']['prediction_origin'])->toBe('not_executed');
});

test('a fresh access revocation during inference suppresses output and leaves no completed receipt', function (): void {
    $constant = new ConstantDecimalRegressionPredictor;
    $actor = $this->cmiCommandActor;
    $predictor = new class($constant, $actor) implements RegressionPredictor
    {
        public int $calls = 0;

        public function __construct(private readonly ConstantDecimalRegressionPredictor $constant, private readonly User $actor) {}

        public function predict(array $serverCapturedEnvelope): TabFmRegressionPrediction
        {
            $this->calls++;
            $this->actor->syncRoles([]);
            $this->actor->syncPermissions([]);

            return $this->constant->predict($serverCapturedEnvelope);
        }
    };
    $this->app->instance(RegressionPredictor::class, $predictor);
    $action = app(EvaluateCmiCommand::class);
    $key = (string) Str::uuid();

    expect(fn () => $action->handle(
        $this->cmiCommandActor,
        $this->cmiCommandAttempt,
        $this->cmiCommandProgram,
        $this->cmiCommandRevision,
        $key,
    ))->toThrow(AuthorizationException::class);

    $receipt = Operation::query()->where('idempotency_key', app(CmiEvaluationCommandStore::class)->operationKey($key))->firstOrFail();
    expect($receipt->status)->toBe(Operation::STATUS_PENDING)
        ->and($predictor->calls)->toBe(1)
        ->and(fn () => $action->read($this->cmiCommandActor, $this->cmiCommandAttempt, $this->cmiCommandProgram, $key))
        ->toThrow(AuthorizationException::class);
});

test('a fresh model-authority change during inference commits only a safe conflict without the prediction', function (): void {
    $constant = new ConstantDecimalRegressionPredictor;
    $predictor = new class($constant) implements RegressionPredictor
    {
        public int $calls = 0;

        public function __construct(private readonly ConstantDecimalRegressionPredictor $constant) {}

        public function predict(array $serverCapturedEnvelope): TabFmRegressionPrediction
        {
            $this->calls++;
            config(['admission_engine.tabfm_regression.target_definition_identity' => 'changed-during-command']);

            return $this->constant->predict($serverCapturedEnvelope);
        }
    };
    $this->app->instance(RegressionPredictor::class, $predictor);
    $action = app(EvaluateCmiCommand::class);
    $key = (string) Str::uuid();

    $result = $action->handle($this->cmiCommandActor, $this->cmiCommandAttempt, $this->cmiCommandProgram, $this->cmiCommandRevision, $key);

    expect($result['command']['status'])->toBe('conflicted')
        ->and($result['command']['reason'])->toMatch('/^[a-z0-9][a-z0-9_.-]{0,95}$/D')
        ->and($result['model']['index'])->toBeNull()
        ->and($result['model']['provenance'])->toBeNull()
        ->and($result['comparisons'])->toBe([])
        ->and($action->read($this->cmiCommandActor, $this->cmiCommandAttempt, $this->cmiCommandProgram, $key))->toBe($result)
        ->and($predictor->calls)->toBe(1)
        ->and($constant->calls)->toBe(1);
});

test('unavailable inference is persisted and replayed without another provider attempt', function (): void {
    $predictor = new class implements RegressionPredictor
    {
        public int $calls = 0;

        public function predict(array $serverCapturedEnvelope): TabFmRegressionPrediction
        {
            $this->calls++;
            throw new TabFmRegressionUnavailable('worker_unavailable');
        }
    };
    $this->app->instance(RegressionPredictor::class, $predictor);
    $action = app(EvaluateCmiCommand::class);
    $key = (string) Str::uuid();

    $first = $action->handle($this->cmiCommandActor, $this->cmiCommandAttempt, $this->cmiCommandProgram, $this->cmiCommandRevision, $key);
    $this->cmiCommandAttempt->forceFill(['education_catalog_snapshot' => null])->save();
    config(['admission_engine.tabfm_regression.execution_enabled' => false]);
    $replay = $action->handle($this->cmiCommandActor, $this->cmiCommandAttempt, $this->cmiCommandProgram, $this->cmiCommandRevision, $key);

    expect($first['command']['status'])->toBe('unavailable')
        ->and($first['command']['reason'])->toBe('worker_unavailable')
        ->and($first['model']['reason'])->toBe('worker_unavailable')
        ->and($replay)->toBe($first)
        ->and($predictor->calls)->toBe(1);
});

test('an expired pending command resolves as unknown, keeps the same key fenced, and requires an explicitly reviewed new attempt', function (): void {
    config(['admission_engine.tabfm_regression.command_deadline_seconds' => 1]);
    Carbon::setTestNow(now());
    $constant = new ConstantDecimalRegressionPredictor;
    $predictor = new class($constant) implements RegressionPredictor
    {
        public int $calls = 0;

        public function __construct(private readonly ConstantDecimalRegressionPredictor $constant) {}

        public function predict(array $serverCapturedEnvelope): TabFmRegressionPrediction
        {
            $this->calls++;
            if ($this->calls === 1) {
                Carbon::setTestNow(now()->addSeconds(2));
            }

            return $this->constant->predict($serverCapturedEnvelope);
        }
    };
    $this->app->instance(RegressionPredictor::class, $predictor);
    $action = app(EvaluateCmiCommand::class);
    $key = (string) Str::uuid();

    $first = $action->handle($this->cmiCommandActor, $this->cmiCommandAttempt, $this->cmiCommandProgram, $this->cmiCommandRevision, $key);
    $replay = $action->handle($this->cmiCommandActor, $this->cmiCommandAttempt, $this->cmiCommandProgram, $this->cmiCommandRevision, $key);
    $callsAfterUnknownReplay = $predictor->calls;
    $adapterCallsAfterUnknownReplay = $constant->calls;
    $status = app(CmiCourseStatusProjection::class)
        ->forProgram($this->cmiCommandActor, $this->cmiCommandAttempt->fresh(), $this->cmiCommandProgram->fresh());
    $newKey = (string) Str::uuid();
    expect(fn () => $action->handle(
        $this->cmiCommandActor,
        $this->cmiCommandAttempt->fresh(),
        $this->cmiCommandProgram->fresh(),
        $this->cmiCommandRevision,
        $newKey,
        $status['context_digest'],
    ))->toThrow(
        BenchmarkDraftConflict::class,
        'This pair has an uncertain execution.',
    );
    expect($predictor->calls)->toBe(1)
        ->and($constant->calls)->toBe(1);

    $reviewedResult = $action->handle(
        $this->cmiCommandActor,
        $this->cmiCommandAttempt->fresh(),
        $this->cmiCommandProgram->fresh(),
        $this->cmiCommandRevision,
        (string) Str::uuid(),
        $status['context_digest'],
        reviewedNewAttempt: true,
    );

    expect($first['command']['status'])->toBe('unavailable')
        ->and($first['command']['reason'])->toBe('execution_outcome_unknown')
        ->and($first['model']['index'])->toBeNull()
        ->and($replay)->toBe($first)
        ->and($callsAfterUnknownReplay)->toBe(1)
        ->and($adapterCallsAfterUnknownReplay)->toBe(1)
        ->and($reviewedResult['command']['status'])->toBe('succeeded')
        ->and($predictor->calls)->toBe(2)
        ->and($constant->calls)->toBe(2);
});

test('an out-of-range decimal prediction is unavailable and cannot be replayed as a valid CMI', function (): void {
    $predictor = new ConstantDecimalRegressionPredictor(1.2);
    $this->app->instance(RegressionPredictor::class, $predictor);
    $action = app(EvaluateCmiCommand::class);
    $key = (string) Str::uuid();

    $result = $action->handle(
        $this->cmiCommandActor,
        $this->cmiCommandAttempt,
        $this->cmiCommandProgram,
        $this->cmiCommandRevision,
        $key,
    );
    $replay = $action->handle(
        $this->cmiCommandActor,
        $this->cmiCommandAttempt,
        $this->cmiCommandProgram,
        $this->cmiCommandRevision,
        $key,
    );

    expect($result['command']['status'])->toBe('unavailable')
        ->and($result['command']['reason'])->toBe('prediction_out_of_range')
        ->and($result['model']['index'])->toBeNull()
        ->and($replay)->toBe($result)
        ->and($predictor->calls)->toBe(1);
});

test('the current CMI HTTP boundary rejects supplied inputs and applicant access before disclosure', function (): void {
    $url = route('admission-support.cmi.show', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]);

    $this->actingAs($this->cmiCommandActor)
        ->getJson($url.'?gwa=100&values[gwa]=100')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('request')
        ->assertJsonMissingPath('comparisons')
        ->assertJsonMissingPath('source');

    $evaluateUrl = route('admission-support.cmi.evaluate', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]);
    $this->postJson($evaluateUrl, [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['draft_revision_identity', 'idempotency_key', 'context_digest'])
        ->assertJsonMissingPath('model')
        ->assertJsonMissingPath('comparisons');

    $this->postJson($evaluateUrl, [
        'draft_revision_identity' => $this->cmiCommandRevision,
        'idempotency_key' => (string) Str::uuid(),
        'values' => ['gwa' => 100],
        'context_exemplars' => [],
        'target_y' => 1.0,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('request')
        ->assertJsonMissingPath('model')
        ->assertJsonMissingPath('comparisons');

    $applicant = User::factory()->create();
    $this->actingAs($applicant)->getJson($url)
        ->assertForbidden()
        ->assertJsonMissingPath('source')
        ->assertJsonMissingPath('comparisons')
        ->assertJsonMissingPath('model');

    config(['admission_engine.cmi_enabled' => false]);
    $this->actingAs($this->cmiCommandActor)->postJson($evaluateUrl, [
        'draft_revision_identity' => $this->cmiCommandRevision,
        'idempotency_key' => (string) Str::uuid(),
    ])->assertNotFound();
});
test('selected-course comparisons stay available when a sibling profile source fails', function (): void {
    $sibling = AdmissionBenchmarkDraft::query()
        ->where('institution_id', $this->cmiCommandAttempt->institution_id)
        ->where('academic_cycle_id', $this->cmiCommandAttempt->academic_cycle_id)
        ->where('program_id', '<>', $this->cmiCommandProgram->getKey())
        ->firstOrFail();
    $sibling->update(['draft_protocol' => 'unavailable_test_source']);
    $page = $this->actingAs($this->cmiCommandActor)->get(route('admission-support.show', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
    ]))->assertOk();
    $visibleProgram = collect($page->inertiaProps('cmi.programs'))
        ->firstWhere('id', (int) $this->cmiCommandProgram->getKey());
    expect($visibleProgram)->not->toBeNull();
    $url = $visibleProgram['comparison_url'];
    expect(parse_url($url, PHP_URL_QUERY))->toBeNull();

    $response = $this->actingAs($this->cmiCommandActor)->getJson($url)->assertOk()
        ->assertJsonPath('availability.status', 'available')
        ->assertJsonPath('execution.allowed', false)
        ->assertJsonPath('execution.reason', 'full_context_unavailable')
        ->assertJsonPath('readiness.ready', false)
        ->assertJsonPath('readiness.blockers.0.code', 'full_context_unavailable')
        ->assertJsonPath('source.revision_identity', $this->cmiCommandRevision)
        ->assertJsonPath('comparisons.gwa.value', 86.25);
    $this->getJson($url.'?draft_revision_identity='.(string) Str::uuid())->assertConflict()
        ->assertJsonPath('conflict_code', 'synthetic_preview_source_changed');
    expect(app(RegressionPredictor::class)->calls)->toBe(0);
});

test('an unmarked applicant keeps comparisons available and can reach explicit evaluation', function (): void {
    $payload = is_array($this->cmiCommandAttempt->payload) ? $this->cmiCommandAttempt->payload : [];
    unset($payload['cmi_data_kind'], $payload['synthetic_cmi_fixture']);
    $this->cmiCommandAttempt->forceFill(['payload' => $payload, 'practice_fixture_set_id' => null])->save();
    $url = route('admission-support.cmi.show', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]);

    $comparison = $this->actingAs($this->cmiCommandActor)->getJson($url)->assertOk();
    $comparison->assertJsonPath('availability.status', 'available')
        ->assertJsonPath('readiness.ready', true)
        ->assertJsonPath('readiness.blockers', [])
        ->assertJsonPath('execution.allowed', true)
        ->assertJsonPath('source.revision_identity', $this->cmiCommandRevision)
        ->assertJsonPath('comparisons.gwa.value', 86.25)
        ->assertJsonPath('comparisons.education.relationships.0.status', 'unreviewed');

    $response = $this->actingAs($this->cmiCommandActor)->postJson(route('admission-support.cmi.evaluate', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]), [
        'draft_revision_identity' => $this->cmiCommandRevision,
        'idempotency_key' => (string) Str::uuid(),
        'context_digest' => $comparison->json('context_digest'),
    ])->assertOk();

    $response->assertJsonPath('command.status', 'succeeded')
        ->assertJsonPath('model.prediction_origin', 'test_adapter');
    expect(app(RegressionPredictor::class)->calls)->toBe(1);
});

test('a stale course context digest is rejected before creating a CMI command', function (): void {
    $comparisonUrl = route('admission-support.cmi.show', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]);
    $comparison = $this->actingAs($this->cmiCommandActor)->getJson($comparisonUrl)->assertOk();
    $contextDigest = $comparison->json('context_digest');
    $commandsBefore = Operation::query()->where('type', CmiEvaluationCommandStore::TYPE)->count();
    $this->cmiCommandAttempt->forceFill(['gwa' => 87.25])->save();

    $this->postJson(route('admission-support.cmi.evaluate', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]), [
        'draft_revision_identity' => $this->cmiCommandRevision,
        'idempotency_key' => (string) Str::uuid(),
        'context_digest' => $contextDigest,
    ])->assertConflict()->assertJsonPath('conflict_code', 'synthetic_context_changed');

    expect(app(RegressionPredictor::class)->calls)->toBe(0)
        ->and(Operation::query()->where('type', CmiEvaluationCommandStore::TYPE)->count())->toBe($commandsBefore);
});
test('missing selected-course source is held without a fabricated source identity', function (): void {
    AdmissionBenchmarkDraft::query()
        ->where('institution_id', $this->cmiCommandAttempt->institution_id)
        ->where('academic_cycle_id', $this->cmiCommandAttempt->academic_cycle_id)
        ->where('program_id', $this->cmiCommandProgram->getKey())
        ->update(['draft_protocol' => 'unavailable_test_source']);
    $url = route('admission-support.cmi.show', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]);

    $this->actingAs($this->cmiCommandActor)->getJson($url)->assertOk()
        ->assertJsonPath('availability.status', 'held')
        ->assertJsonPath('availability.reason', 'selected_course_source_unavailable')
        ->assertJsonPath('source', null)
        ->assertJsonPath('basis', null)
        ->assertJsonPath('comparisons.gwa.status', 'held')
        ->assertJsonMissingPath('comparisons.gwa.value');
    expect(app(RegressionPredictor::class)->calls)->toBe(0);
});
test('a missing listed education snapshot blocks new evaluation without damaging exact command recovery', function (): void {
    $savedSnapshot = $this->cmiCommandAttempt->education_catalog_snapshot;
    $this->cmiCommandAttempt->forceFill([
        'education_catalog_choice' => 'listed',
        'education_catalog_snapshot' => null,
    ])->save();
    $url = route('admission-support.cmi.show', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]);
    $key = (string) Str::uuid();

    $unreadyComparison = $this->actingAs($this->cmiCommandActor)->getJson($url)->assertOk();
    $unreadyComparison->assertJsonPath('readiness.ready', false)
        ->assertJsonPath('readiness.blockers.0.code', 'education_identity_missing')
        ->assertJsonPath('execution.allowed', false)
        ->assertJsonPath('execution.reason', 'education_identity_missing')
        ->assertJsonMissingPath('readiness.blockers.0.remedy_url');

    $this->postJson(route('admission-support.cmi.evaluate', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]), [
        'draft_revision_identity' => $this->cmiCommandRevision,
        'idempotency_key' => $key,
        'context_digest' => $unreadyComparison->json('context_digest'),
    ])->assertUnprocessable();
    expect(app(RegressionPredictor::class)->calls)->toBe(0);

    $this->cmiCommandAttempt->forceFill(['education_catalog_snapshot' => $savedSnapshot])->save();
    $restoredContextDigest = $this->actingAs($this->cmiCommandActor)->getJson($url)->assertOk()->json('context_digest');
    $first = $this->postJson(route('admission-support.cmi.evaluate', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]), [
        'draft_revision_identity' => $this->cmiCommandRevision,
        'idempotency_key' => $key,
        'context_digest' => $restoredContextDigest,
    ])->assertOk()->json();
    $this->cmiCommandAttempt->forceFill(['education_catalog_snapshot' => null])->save();
    $replay = $this->postJson(route('admission-support.cmi.evaluate', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]), [
        'draft_revision_identity' => $this->cmiCommandRevision,
        'idempotency_key' => $key,
        'context_digest' => $restoredContextDigest,
    ])->assertOk()->json();
    expect($first['command']['status'])->toBe('succeeded')
        ->and($replay)->toBe($first)
        ->and(app(RegressionPredictor::class)->calls)->toBe(1);
});
test('invalid snapshots and absent exact relationships have different readiness blockers', function (): void {
    $snapshot = $this->cmiCommandAttempt->education_catalog_snapshot;
    $invalidSnapshot = [...$snapshot, 'version' => $snapshot['version'] + 1];
    $this->cmiCommandAttempt->forceFill(['education_catalog_snapshot' => $invalidSnapshot])->save();
    $url = route('admission-support.cmi.show', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]);

    $this->actingAs($this->cmiCommandActor)->getJson($url)->assertOk()
        ->assertJsonPath('readiness.blockers.0.code', 'education_identity_invalid')
        ->assertJsonPath('execution.reason', 'education_identity_invalid')
        ->assertJsonMissingPath('readiness.blockers.0.remedy_url');

    $this->cmiCommandAttempt->forceFill([
        'education_catalog_snapshot' => [...$snapshot, 'source_key' => 'not-a-current-course-relationship'],
    ])->save();
    $this->getJson($url)->assertOk()
        ->assertJsonPath('readiness.blockers.0.code', 'education_relationship_missing')
        ->assertJsonPath('execution.reason', 'education_relationship_missing')
        ->assertJsonPath('readiness.blockers.0.remedy_url', route('setup.decision-support.index', [
            'program_id' => $this->cmiCommandProgram->getKey(),
            'cycle_id' => $this->cmiCommandAttempt->academic_cycle_id,
            'tab' => 'tools',
            'tool' => 'benchmarks',
        ]));
    config(['admission_engine.successor_authoring_enabled' => false]);
    $this->getJson($url)->assertOk()
        ->assertJsonPath('readiness.blockers.0.code', 'education_relationship_missing')
        ->assertJsonMissingPath('readiness.blockers.0.remedy_url');
    config(['admission_engine.successor_authoring_enabled' => true]);

    $this->cmiCommandActor->revokePermissionTo(CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT);
    foreach ($this->cmiCommandActor->roles()->get() as $role) {
        $role->revokePermissionTo(CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT);
    }
    $this->getJson($url)->assertOk()
        ->assertJsonPath('readiness.blockers.0.code', 'education_relationship_missing')
        ->assertJsonMissingPath('readiness.blockers.0.remedy_url');
    expect(app(RegressionPredictor::class)->calls)->toBe(0);
});

test('an explicit Unknown education relationship and ALS stay distinct', function (): void {
    $unknown = collect(app(UnreviewedCmiDefaults::class)->forProgram('BA-EL')['education_relationship_proposals'])
        ->first(fn (array $proposal): bool => $proposal['pathway'] === 'transferee'
            && $proposal['source_key'] === 'program-secondary-education');
    $entryId = DB::table('education_catalog_source_crosswalks')
        ->where('institution_id', $this->cmiCommandAttempt->institution_id)
        ->where('source_namespace', $unknown['source_namespace'])
        ->where('source_key', $unknown['source_key'])
        ->value('education_catalog_entry_id');
    $entry = EducationCatalogEntry::query()->findOrFail($entryId);
    $program = Program::query()->where('institution_id', $this->cmiCommandAttempt->institution_id)
        ->where('code', 'BA-EL')->firstOrFail();
    $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $this->cmiCommandAttempt->institution_id)
        ->where('academic_cycle_id', $this->cmiCommandAttempt->academic_cycle_id)
        ->where('program_id', $program->getKey())->firstOrFail();
    $revision = AdmissionBenchmarkRevision::query()
        ->where('draft_id', $draft->getKey())->where('version', $draft->current_version)->firstOrFail();
    $content = $revision->content;
    $unknownIndex = collect($content['education_relationship_proposals'])->search(
        static fn (array $proposal): bool => $proposal['pathway'] === 'transferee'
            && $proposal['source_namespace'] === $unknown['source_namespace']
            && $proposal['source_key'] === $unknown['source_key'],
    );
    expect($unknownIndex)->toBeInt();
    $content['education_relationship_proposals'][$unknownIndex]['category'] = null;
    $content['education_relationship_proposals'][$unknownIndex]['rationale'] = 'Explicit Unknown test fixture.';
    $revision = app(SaveBenchmarkSuccessorDraft::class)->handle(
        $this->cmiCommandActor,
        $program,
        AcademicCycle::query()->findOrFail($this->cmiCommandAttempt->academic_cycle_id),
        $content,
        (int) $draft->current_version,
        'Set an explicit Unknown for the readiness regression.',
        (string) Str::uuid(),
    );
    $this->cmiCommandAttempt->forceFill([
        'applicant_type' => 'transferee',
        'education_catalog_choice' => 'listed',
        'education_catalog_entry_id' => (int) $entry->getKey(),
        'education_catalog_entry_version' => (int) $entry->version,
        'education_catalog_snapshot' => [
            'id' => (int) $entry->getKey(),
            'version' => (int) $entry->version,
            'category' => 'previous_courses',
            'source' => $unknown['source_namespace'],
            'source_key' => $unknown['source_key'],
        ],
    ])->save();
    $url = route('admission-support.cmi.show', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $program->getKey(),
    ]).'?draft_revision_identity='.urlencode($revision->revision_identity);

    $this->actingAs($this->cmiCommandActor)->getJson($url)->assertOk()
        ->assertJsonPath('readiness.blockers.0.code', 'education_explicit_unknown');

    $this->cmiCommandAttempt->forceFill([
        'applicant_type' => 'als',
        'education_catalog_choice' => null,
        'education_catalog_entry_id' => null,
        'education_catalog_entry_version' => null,
        'education_catalog_snapshot' => null,
    ])->save();
    $this->getJson($url)->assertOk()
        ->assertJsonPath('readiness.blockers.0.code', 'education_als_not_applicable')
        ->assertJsonMissingPath('readiness.blockers.0.remedy_url');
    expect(app(RegressionPredictor::class)->calls)->toBe(0);
});

test('incompatible measure units and provider configuration are reported without probing inference', function (): void {
    $originalGwa = $this->cmiCommandAttempt->gwa;
    $originalPayload = $this->cmiCommandAttempt->payload;
    $this->cmiCommandAttempt->forceFill(['gwa' => null])->save();
    $url = route('admission-support.cmi.show', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]);
    $this->actingAs($this->cmiCommandActor)->getJson($url)->assertOk()
        ->assertJsonFragment(['code' => 'measure_missing_or_invalid']);

    $this->cmiCommandAttempt->forceFill(['gwa' => $originalGwa])->save();
    $payload = is_array($this->cmiCommandAttempt->payload) ? $this->cmiCommandAttempt->payload : [];
    $payload['gwa_meta']['scale'] = 'five_point';
    $this->cmiCommandAttempt->forceFill(['payload' => $payload])->save();
    $url = route('admission-support.cmi.show', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program' => $this->cmiCommandProgram->getKey(),
    ]);

    $this->actingAs($this->cmiCommandActor)->getJson($url)->assertOk()
        ->assertJsonFragment(['code' => 'measure_unit_incompatible']);
    $this->cmiCommandAttempt->forceFill(['payload' => $originalPayload])->save();
    config(['admission_engine.tabfm_regression.execution_enabled' => false]);
    $this->getJson($url)->assertOk()->assertJsonPath('execution.reason', 'model_execution_disabled');
    config([
        'admission_engine.tabfm_regression.execution_enabled' => true,
        'admission_engine.tabfm_regression.max_context_rows' => null,
    ]);
    $this->getJson($url)->assertOk()->assertJsonPath('execution.reason', 'operational_limits_not_configured');
    config([
        'admission_engine.tabfm_regression.max_context_rows' => 156,
        'admission_engine.tabfm_regression.max_features' => 23,
    ]);
    $this->getJson($url)->assertOk()->assertJsonPath('execution.reason', 'request_contract_invalid');
    config([
        'admission_engine.tabfm_regression.max_context_rows' => 155,
        'admission_engine.tabfm_regression.max_features' => 24,
    ]);
    $this->getJson($url)->assertOk()->assertJsonPath('execution.reason', 'request_contract_invalid');
    expect(app(RegressionPredictor::class)->calls)->toBe(0);
});

test('course status reads current authorized offerings without inference and keeps provider failure separate from eligibility', function (): void {
    $attempt = $this->cmiCommandAttempt;
    $actor = $this->cmiCommandActor;
    $cycle = AcademicCycle::query()->findOrFail($attempt->academic_cycle_id);
    $preferenceCodes = array_values(array_filter([
        $attempt->preferred_program_code,
        $attempt->program_preference_1_code,
        $attempt->program_preference_2_code,
        $attempt->program_preference_3_code,
    ]));
    $governance = app(GovernanceAuthorizer::class);
    $offeredNonPreference = Program::query()
        ->where('institution_id', $attempt->institution_id)
        ->where('is_active', true)
        ->where('is_admission_offered', true)
        ->orderBy('code')
        ->get()
        ->first(fn (Program $program): bool => ! in_array($program->code, $preferenceCodes, true)
            && $governance->allows(
                $actor,
                CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW,
                $program,
                $cycle,
            ));
    expect($offeredNonPreference)->not->toBeNull();

    config(['admission_engine.tabfm_regression.execution_enabled' => false]);
    $statuses = $this->actingAs($actor)->getJson(route('admission-support.cmi.courses', [
        'attempt' => $attempt->getKey(),
    ]))->assertOk()->json('programs');
    $selectedCourse = collect($statuses)->firstWhere('id', (int) $this->cmiCommandProgram->getKey());
    expect($selectedCourse)->not->toBeNull();

    expect(collect($statuses)->pluck('id'))->toContain((int) $offeredNonPreference->getKey())
        ->and($selectedCourse['eligibility']['status'])->toBe('eligible')
        ->and($selectedCourse['execution'])->toBe(['allowed' => false, 'reason' => 'model_execution_disabled'])
        ->and($selectedCourse['current_result'])->toBeNull()
        ->and(app(RegressionPredictor::class)->calls)->toBe(0);
});

test('course status shows historical and eligible groups before unavailable without ranking missing results', function (): void {
    $historical = app(EvaluateCmiCommand::class)->handle(
        $this->cmiCommandActor,
        $this->cmiCommandAttempt,
        $this->cmiCommandProgram,
        $this->cmiCommandRevision,
        (string) Str::uuid(),
    );
    expect($historical['command']['status'])->toBe('succeeded')
        ->and($historical['model']['prediction_origin'])->toBe('test_adapter');

    $statuses = $this->actingAs($this->cmiCommandActor)->getJson(route('admission-support.cmi.courses', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
    ]))->assertOk()->json('programs');
    $courseStatuses = collect($statuses);
    $historicalCourse = $courseStatuses->firstWhere('code', 'BSIT');
    $historicalPosition = $courseStatuses->search(
        static fn (array $program): bool => $program['code'] === 'BSIT',
    );
    $unevaluatedPosition = $courseStatuses->search(
        static fn (array $program): bool => $program['result_state'] === 'unevaluated',
    );
    $firstUnavailablePosition = $courseStatuses->search(
        static fn (array $program): bool => $program['result_state'] === 'unavailable',
    );
    $lastEligiblePosition = $courseStatuses
        ->filter(static fn (array $program): bool => $program['eligibility']['status'] === 'eligible')
        ->keys()
        ->max();
    $unavailableCodes = $courseStatuses
        ->where('result_state', 'unavailable')
        ->pluck('code')
        ->all();

    expect($historicalCourse['result_state'])->toBe('historical')
        ->and($historicalCourse['eligibility']['status'])->toBe('eligible')
        ->and($historicalPosition)->toBeInt()
        ->and($unevaluatedPosition)->toBeInt()
        ->and($firstUnavailablePosition)->toBeInt()
        ->and($lastEligiblePosition)->toBeInt()
        ->and($historicalPosition)->toBeLessThan($unevaluatedPosition)
        ->and($courseStatuses->take(5)->contains(
            static fn (array $program): bool => $program['code'] === 'BSIT',
        ))->toBeTrue()
        ->and($courseStatuses->take(5)->contains(
            static fn (array $program): bool => $program['eligibility']['status'] === 'eligible',
        ))->toBeTrue()
        ->and($lastEligiblePosition)->toBeLessThan($firstUnavailablePosition)
        ->and($unavailableCodes)->toBe(collect($unavailableCodes)->sort()->values()->all())
        ->and(app(RegressionPredictor::class)->calls)->toBe(1);
});

test('a pinned genuine result remains current across staff after a later failure and skips a duplicate evaluation', function (): void {
    $actor = $this->cmiCommandActor;
    $attempt = $this->cmiCommandAttempt;
    $program = $this->cmiCommandProgram;
    $sourceIdentity = $this->cmiCommandRevision;
    $genuinePredictor = new class implements RegressionPredictor
    {
        public int $calls = 0;

        public function predict(array $serverCapturedEnvelope): TabFmRegressionPrediction
        {
            $this->calls++;

            return new TabFmRegressionPrediction(
                requestId: $serverCapturedEnvelope['request_id'],
                requestDigest: 'test-payload-digest',
                inputContractIdentity: $serverCapturedEnvelope['input_contract_identity'],
                targetDefinitionIdentity: $serverCapturedEnvelope['target_definition_identity'],
                processingPurpose: $serverCapturedEnvelope['processing_purpose'],
                rawPredictions: [0.42],
                inferenceBackend: 'tabpfn_pytorch_regression',
                modelProvenance: [
                    'package' => 'tabpfn',
                    'package_version' => '9.1.0',
                    'model_task' => 'regression',
                    'checkpoint_identity' => 'Prior-Labs/tabpfn_3/tabpfn-v3-regressor-v3_default.ckpt',
                    'checkpoint_sha256' => '311ce18d97e9533d8585eaadafe040fbdd8070533209ed8696641dadc97a7301',
                ],
            );
        }
    };
    $this->app->instance(RegressionPredictor::class, $genuinePredictor);
    $commands = app(EvaluateCmiCommand::class);
    $genuineKey = (string) Str::uuid();
    $genuineResult = $commands->handle($actor, $attempt, $program, $sourceIdentity, $genuineKey);
    $originalGwa = $attempt->gwa;

    $attempt->forceFill(['gwa' => 87.25])->save();
    $failurePredictor = new class implements RegressionPredictor
    {
        public int $calls = 0;

        public function predict(array $serverCapturedEnvelope): TabFmRegressionPrediction
        {
            $this->calls++;

            throw new TabFmRegressionUnavailable('worker_unavailable');
        }
    };
    $this->app->instance(RegressionPredictor::class, $failurePredictor);
    $failedResult = app(EvaluateCmiCommand::class)->handle($actor, $attempt, $program, $sourceIdentity, (string) Str::uuid());
    $latestActorResult = app(CmiEvaluationCommandStore::class)->latest($actor, $attempt, $program);
    expect($latestActorResult['command']['status'])->toBe('unavailable');
    $latestStatusCandidate = app(CmiEvaluationCommandStore::class)->latestStatusCandidate($attempt, $program);
    expect($latestStatusCandidate['result']['command']['status'])->toBe('unavailable');
    $attempt->forceFill(['gwa' => $originalGwa])->save();
    config(['admission_engine.tabfm_regression.execution_enabled' => false]);

    $coworker = createCmiCommandCoworker($actor);

    $status = app(CmiCourseStatusProjection::class)
        ->forProgram($coworker, $attempt->fresh(), $program->fresh());
    expect($status['current_result'])->not->toBeNull();
    $currentResult = $status['current_result'];
    expect($genuineResult['model']['prediction_origin'])->toBe('genuine_tabpfn')
        ->and($failedResult['command']['status'])->toBe('unavailable')
        ->and($currentResult['index'])->toBe(42.0)
        ->and($currentResult['prediction_origin'])->toBe('genuine_tabpfn')
        ->and($status['result_state'])->toBe('current')
        ->and($status['eligibility']['status'])->toBe('eligible')
        ->and($status['execution'])->toBe(['allowed' => false, 'reason' => 'model_execution_disabled'])
        ->and($status['provider_availability']['status'])->toBe('unavailable')
        ->and($status['latest_attempt']['state'])->toBe('failed')
        ->and(array_key_exists('actor_id', $currentResult))->toBeFalse()
        ->and($genuinePredictor->calls)->toBe(1)
        ->and($failurePredictor->calls)->toBe(1);
    config(['admission_engine.tabfm_regression.execution_enabled' => true]);

    $skipKey = (string) Str::uuid();
    $skip = $commands->handle(
        $actor,
        $attempt->fresh(),
        $program->fresh(),
        $sourceIdentity,
        $skipKey,
        $status['context_digest'],
    );
    expect($skip['command']['status'])->toBe('succeeded')
        ->and($skip['current_result']['index'])->toBe(42.0)
        ->and($failurePredictor->calls)->toBe(1)
        ->and(Operation::query()->where('idempotency_key', app(CmiEvaluationCommandStore::class)->operationKey($skipKey))->exists())->toBeFalse()
        ->and(Operation::query()->where('idempotency_key', app(CmiEvaluationCommandStore::class)->operationKey($genuineKey))
            ->firstOrFail()->payload['scope']['actor_id'])->toBe((int) $actor->getKey());
    enableCmiPreparationForCommandTests();
    Queue::fake();
    ['session' => $session] = createCmiCommandPreparationSession($attempt);
    $pair = [
        'attempt_id' => (int) $attempt->getKey(),
        'program_id' => (int) $program->getKey(),
        'context_digest' => $status['context_digest'],
    ];
    $preview = $this->actingAs($actor)->postJson(route('consultation.sessions.cmi-preparation.preview', [
        'session' => $session->getKey(),
    ]), ['pairs' => [$pair]])->assertOk()->json();
    $prepared = $this->actingAs($actor)->postJson(route('consultation.sessions.cmi-preparation.prepare', [
        'session' => $session->getKey(),
    ]), [
        'preview_token' => $preview['preview_token'],
        'pairs' => [$pair],
    ])->assertOk()->json();
    expect($prepared['claimed_count'])->toBe(0)
        ->and($prepared['skipped_current_count'])->toBe(1)
        ->and($prepared['pairs'][0]['state'])->toBe('skipped_current')
        ->and($failurePredictor->calls)->toBe(1);
    Queue::assertNothingPushed();
});

test('Release Day preparation previews exact eligible pairs and reconciles a committed receipt without duplicate inference', function (): void {
    Queue::fake();
    config([
        'admission_engine.cmi_preparation.enabled' => true,
        'admission_engine.cmi_preparation.consumers' => 1,
        'admission_engine.cmi_preparation.job_timeout_seconds' => 210,
        'admission_engine.cmi_preparation.worker_timeout_seconds' => 240,
        'admission_engine.cmi_preparation.provider_timeout_seconds' => 120.0,
        'admission_engine.cmi_preparation.command_deadline_seconds' => 180,
        'admission_engine.tabfm_regression.execution_enabled' => true,
        'admission_engine.tabfm_regression.timeout_seconds' => 120.0,
        'admission_engine.tabfm_regression.command_deadline_seconds' => 180,
    ]);
    $session = ConsultationSession::factory()->create([
        'academic_cycle_id' => $this->cmiCommandAttempt->academic_cycle_id,
    ]);
    $assignment = ConsultationAssignment::factory()->create([
        'consultation_session_id' => $session->getKey(),
        'admission_attempt_id' => $this->cmiCommandAttempt->getKey(),
    ]);
    $secondCase = createFictionalCmiAcceptedApplicant($this->cmiCommandFixture);
    ConsultationAssignment::factory()->create([
        'consultation_session_id' => $session->getKey(),
        'admission_attempt_id' => $secondCase['attempt']->getKey(),
    ]);
    $page = $this->actingAs($this->cmiCommandActor)
        ->get(route('consultation.sessions.cmi-preparation.show', ['session' => $session->getKey()]))
        ->assertOk();
    $props = $page->viewData('page')['props'];
    $studentRows = $props['students']['data'];
    expect($props['students']['per_page'])->toBe(25)
        ->and($props['students']['total'])->toBe(2)
        ->and(count($studentRows))->toBe(2);
    $course = collect($studentRows[0]['course_statuses'])->firstWhere('id', (int) $this->cmiCommandProgram->getKey());
    expect($course['eligibility']['status'])->toBe('eligible');

    $pair = [
        'attempt_id' => (int) $this->cmiCommandAttempt->getKey(),
        'program_id' => (int) $this->cmiCommandProgram->getKey(),
        'context_digest' => $course['context_digest'],
    ];
    $preview = $this->postJson(route('consultation.sessions.cmi-preparation.preview', ['session' => $session->getKey()]), [
        'pairs' => [$pair],
    ])->assertOk()->json();
    expect($preview['pair_count'])->toBe(1)
        ->and($preview['pairs'][0]['context_digest'])->toBe($pair['context_digest']);

    $prepared = $this->postJson(route('consultation.sessions.cmi-preparation.prepare', ['session' => $session->getKey()]), [
        'preview_token' => $preview['preview_token'],
        'pairs' => [$pair],
    ])->assertOk()->json();
    $work = CmiPairWork::query()->firstOrFail();
    Queue::assertPushed(
        CmiPreparationJob::class,
        fn (CmiPreparationJob $job): bool => $job->connection === 'cmi-preparation'
            && $job->queue === 'cmi-preparation',
    );
    expect($prepared['claimed_count'])->toBe(1)
        ->and($prepared['skipped_current_count'])->toBe(0)
        ->and($prepared['pairs'][0]['state'])->toBe('claimed')
        ->and($work->state)->toBe(CmiPairWork::STATE_QUEUED)
        ->and((int) $work->actor_id)->toBe((int) $this->cmiCommandActor->getKey())
        ->and((int) $work->consultation_session_id)->toBe((int) $session->getKey())
        ->and((int) $work->consultation_assignment_id)->toBe((int) $assignment->getKey())
        ->and($work->pinned_context['context_digest'])->toBe($pair['context_digest'])
        ->and($work->pinned_context['source_revision_identity'])->toBe($this->cmiCommandRevision)
        ->and($work->pinned_context['reviewed_new_attempt'])->toBeFalse();
    $predictor = app(RegressionPredictor::class);
    expect($predictor->calls)->toBe(0);

    $job = new CmiPreparationJob((int) $work->getKey(), (string) $work->claim_token);
    $job->handle(
        app(ClaimCmiPairWork::class),
        app(CmiPreparationBudget::class),
        app(CmiPreparationSessionAccess::class),
        app(EvaluateCmiCommand::class),
    );
    $work->refresh();
    expect($work->state)->toBe(CmiPairWork::STATE_SUCCEEDED)
        ->and($predictor->calls)->toBe(1);

    $work->forceFill([
        'state' => CmiPairWork::STATE_PROCESSING,
        'claim_expires_at' => now()->subSecond(),
        'finished_at' => null,
        'reason' => null,
    ])->save();
    $job->handle(
        app(ClaimCmiPairWork::class),
        app(CmiPreparationBudget::class),
        app(CmiPreparationSessionAccess::class),
        app(EvaluateCmiCommand::class),
    );
    $work->refresh();
    expect($work->state)->toBe(CmiPairWork::STATE_SUCCEEDED)
        ->and($predictor->calls)->toBe(1)
        ->and(Operation::query()->where('type', CmiEvaluationCommandStore::TYPE)
            ->where('payload->scope->attempt_id', (int) $this->cmiCommandAttempt->getKey())
            ->where('payload->scope->program_id', (int) $this->cmiCommandProgram->getKey())
            ->count())->toBe(1);
});

test('CMI preparation rejects stale context and removed assignments before queueing work', function (): void {
    enableCmiPreparationForCommandTests();
    Queue::fake();
    ['session' => $session, 'assignment' => $assignment] = createCmiCommandPreparationSession($this->cmiCommandAttempt);
    $currentPair = function (): array {
        $programs = $this->actingAs($this->cmiCommandActor)->getJson(route('admission-support.cmi.courses', [
            'attempt' => $this->cmiCommandAttempt->getKey(),
        ]))->assertOk()->json('programs');
        $course = collect($programs)->firstWhere('id', (int) $this->cmiCommandProgram->getKey());
        expect($course['eligibility']['status'])->toBe('eligible');

        return [
            'attempt_id' => (int) $this->cmiCommandAttempt->getKey(),
            'program_id' => (int) $this->cmiCommandProgram->getKey(),
            'context_digest' => $course['context_digest'],
        ];
    };
    $pair = $currentPair();
    $preview = $this->postJson(route('consultation.sessions.cmi-preparation.preview', ['session' => $session->getKey()]), [
        'pairs' => [$pair],
    ])->assertOk()->json();
    $originalGwa = $this->cmiCommandAttempt->gwa;
    $this->cmiCommandAttempt->forceFill(['gwa' => 87.25])->save();

    $this->postJson(route('consultation.sessions.cmi-preparation.prepare', ['session' => $session->getKey()]), [
        'preview_token' => $preview['preview_token'],
        'pairs' => [$pair],
    ])->assertConflict()->assertJsonPath('conflict_code', 'cmi_pair_context_stale');

    $this->cmiCommandAttempt->forceFill(['gwa' => $originalGwa])->save();
    $freshPair = $currentPair();
    $freshPreview = $this->postJson(route('consultation.sessions.cmi-preparation.preview', ['session' => $session->getKey()]), [
        'pairs' => [$freshPair],
    ])->assertOk()->json();
    $assignment->forceFill(['status' => ConsultationAssignment::STATUS_CANCELLED])->save();

    $this->postJson(route('consultation.sessions.cmi-preparation.prepare', ['session' => $session->getKey()]), [
        'preview_token' => $freshPreview['preview_token'],
        'pairs' => [$freshPair],
    ])->assertConflict()->assertJsonPath('conflict_code', 'cmi_assignment_stale');

    expect(CmiPairWork::query()->count())->toBe(0)
        ->and(app(RegressionPredictor::class)->calls)->toBe(0);
    Queue::assertNothingPushed();
});

test('CMI preparation rejects duplicate, foreign, and over-limit pair selections', function (): void {
    enableCmiPreparationForCommandTests();
    Queue::fake();
    ['session' => $session] = createCmiCommandPreparationSession($this->cmiCommandAttempt);
    $programs = $this->actingAs($this->cmiCommandActor)->getJson(route('admission-support.cmi.courses', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
    ]))->assertOk()->json('programs');
    $course = collect($programs)->firstWhere('id', (int) $this->cmiCommandProgram->getKey());
    $pair = [
        'attempt_id' => (int) $this->cmiCommandAttempt->getKey(),
        'program_id' => (int) $this->cmiCommandProgram->getKey(),
        'context_digest' => $course['context_digest'],
    ];
    $previewUrl = route('consultation.sessions.cmi-preparation.preview', ['session' => $session->getKey()]);
    $prepareUrl = route('consultation.sessions.cmi-preparation.prepare', ['session' => $session->getKey()]);

    $this->postJson($previewUrl, ['pairs' => [$pair, $pair]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('pairs');
    $this->postJson($previewUrl, ['pairs' => array_fill(0, 51, $pair)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('pairs');

    $preview = $this->postJson($previewUrl, ['pairs' => [$pair]])->assertOk()->json();
    $foreignPair = [...$pair, 'attempt_id' => $pair['attempt_id'] + 1];
    $this->postJson($prepareUrl, [
        'preview_token' => $preview['preview_token'],
        'pairs' => [$foreignPair],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('pairs');

    expect(CmiPairWork::query()->count())->toBe(0)
        ->and(app(RegressionPredictor::class)->calls)->toBe(0);
    Queue::assertNothingPushed();
});

test('uncertain preparation has no automatic retry and only its original actor may confirm a reviewed new attempt', function (): void {
    enableCmiPreparationForCommandTests();
    Queue::fake();
    ['session' => $session, 'assignment' => $assignment] = createCmiCommandPreparationSession($this->cmiCommandAttempt);
    $programs = $this->actingAs($this->cmiCommandActor)->getJson(route('admission-support.cmi.courses', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
    ]))->assertOk()->json('programs');
    $course = collect($programs)->firstWhere('id', (int) $this->cmiCommandProgram->getKey());
    $pair = [
        'attempt_id' => (int) $this->cmiCommandAttempt->getKey(),
        'program_id' => (int) $this->cmiCommandProgram->getKey(),
        'context_digest' => $course['context_digest'],
    ];
    $previewUrl = route('consultation.sessions.cmi-preparation.preview', ['session' => $session->getKey()]);
    $prepareUrl = route('consultation.sessions.cmi-preparation.prepare', ['session' => $session->getKey()]);
    $preview = $this->postJson($previewUrl, ['pairs' => [$pair]])->assertOk()->json();
    $this->postJson($prepareUrl, [
        'preview_token' => $preview['preview_token'],
        'pairs' => [$pair],
    ])->assertOk();
    $work = CmiPairWork::query()->firstOrFail();
    $claims = app(ClaimCmiPairWork::class);
    expect($claims->begin((int) $work->getKey(), (string) $work->claim_token))->toBeTrue();
    $work->refresh()->forceFill(['claim_expires_at' => now()->subSecond()])->save();
    $job = new CmiPreparationJob((int) $work->getKey(), (string) $work->claim_token);
    $job->handle(
        $claims,
        app(CmiPreparationBudget::class),
        app(CmiPreparationSessionAccess::class),
        app(EvaluateCmiCommand::class),
    );
    $work->refresh();
    $job->handle(
        $claims,
        app(CmiPreparationBudget::class),
        app(CmiPreparationSessionAccess::class),
        app(EvaluateCmiCommand::class),
    );
    $status = app(CmiCourseStatusProjection::class)
        ->forProgram($this->cmiCommandActor, $this->cmiCommandAttempt->fresh(), $this->cmiCommandProgram->fresh());
    expect($work->state)->toBe(CmiPairWork::STATE_UNCERTAIN)
        ->and($status['result_state'])->toBe('uncertain')
        ->and($status['review_retry_allowed'])->toBeTrue()
        ->and(app(RegressionPredictor::class)->calls)->toBe(0);

    $this->postJson($previewUrl, ['pairs' => [$pair]])
        ->assertConflict()
        ->assertJsonPath('conflict_code', 'cmi_review_required');
    $reviewedPair = [...$pair, 'reviewed_new_attempt' => true];
    $coworker = createCmiCommandCoworker($this->cmiCommandActor);
    $this->actingAs($coworker)->postJson($previewUrl, ['pairs' => [$reviewedPair]])
        ->assertForbidden();

    $reviewPreview = $this->actingAs($this->cmiCommandActor)->postJson($previewUrl, ['pairs' => [$reviewedPair]])
        ->assertOk()->json();
    $reviewedPreparation = $this->postJson($prepareUrl, [
        'preview_token' => $reviewPreview['preview_token'],
        'pairs' => [$reviewedPair],
    ])->assertOk()->json();
    $work->refresh();
    expect($reviewedPreparation['claimed_count'])->toBe(1)
        ->and((int) $work->attempt_number)->toBe(2)
        ->and((int) $work->actor_id)->toBe((int) $this->cmiCommandActor->getKey())
        ->and($work->pinned_context['reviewed_new_attempt'])->toBeTrue()
        ->and($work->state)->toBe(CmiPairWork::STATE_QUEUED)
        ->and(app(RegressionPredictor::class)->calls)->toBe(0);
});

test('academic comparison discovery retains Tier-B own-course scope and fresh revocation', function (string $email): void {
    $reader = User::query()->where('email', $email)->firstOrFail();
    $pageUrl = route('admission-support.show', [
        'attempt' => $this->cmiCommandAttempt->getKey(),
        'program_code' => $this->cmiCommandProgram->code,
        'cycle_code' => $this->cmiCommandAttempt->academicCycle->code,
    ]);
    actingAsAdmissionSupportStaff($this, $reader)->get($pageUrl)->assertOk()
        ->assertInertia(fn ($page) => $page->where('ph_record.tier', 'A')->where('cmi', null));

    ProgramFollowUp::query()->create([
        'admission_attempt_id' => $this->cmiCommandAttempt->getKey(),
        'program_id' => $this->cmiCommandProgram->getKey(),
        'opened_by_user_id' => $this->cmiCommandActor->getKey(),
        'status' => ProgramFollowUp::STATUS_OPEN,
        'reason' => 'Isolated interface scope fixture',
        'idempotency_key' => (string) Str::uuid(),
        'version' => 1,
        'opened_at' => now(),
    ]);
    $opened = $this->get($pageUrl)->assertOk()->assertInertia(fn ($page) => $page
        ->where('ph_record.tier', 'B')
        ->has('cmi.programs', 1)
        ->where('cmi.programs.0.id', (int) $this->cmiCommandProgram->getKey()));
    $comparisonUrl = $opened->inertiaProps('cmi.programs.0.comparison_url');
    $comparison = $this->getJson($comparisonUrl)->assertOk()
        ->assertJsonPath('program.id', (int) $this->cmiCommandProgram->getKey());
    expect(array_column($comparison->json('comparisons.aptitude.axes'), 'value', 'key')['PROFILE_VERBAL'])->toBe(0);

    $foreign = Program::query()->where('code', 'BPA')->firstOrFail();
    $this->getJson(route('admission-support.cmi.show', [
        'attempt' => $this->cmiCommandAttempt->getKey(), 'program' => $foreign->getKey(),
    ]))->assertForbidden();
    $reader->staffProfile()->update(['status' => StaffProfile::STATUS_INACTIVE]);
    expect(fn () => app(CmiContextBuilder::class)->captureComparison(
        $reader, $this->cmiCommandAttempt, $this->cmiCommandProgram,
    ))->toThrow(AuthorizationException::class);
    $this->getJson($comparisonUrl)->assertRedirect(route('login'));
    expect(app(RegressionPredictor::class)->calls)->toBe(0);
})->with(['assigned Program Head' => 'bsit.head@nexiam.test', 'owning Dean' => 'cas.dean@nexiam.test']);
