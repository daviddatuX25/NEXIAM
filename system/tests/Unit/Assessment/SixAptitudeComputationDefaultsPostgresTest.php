<?php

use App\Assessment\Actions\SaveTestInstrumentDraft;
use App\Assessment\Support\TestInstrumentProfileValidator;
use App\Models\Assessment\AssessmentNormPackageVersion;
use App\Models\Assessment\TestInstrument;
use App\Models\Assessment\TestInstrumentMetric;
use App\Models\Assessment\TestInstrumentVersion;
use App\Models\Assessment\TestKit;
use App\Models\Assessment\TestKitPreparation;
use App\Models\Assessment\TestKitVersion;
use App\Models\User;
use Database\Seeders\SixAptitudeComputationDefaultsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function (): void {
    if (getenv('NEXIAM_HANDOFF_PG_TESTS') !== '1') {
        $this->markTestSkipped('Dedicated opt-in PostgreSQL handoff fixture required.');
    }
    $expected = getenv('NEXIAM_HANDOFF_PG_TEST_DATABASE');
    $connection = DB::connection();
    if (! is_string($expected) || preg_match('/\Acapstone_handoff_seed_test_[a-f0-9]{8}\z/', $expected) !== 1
        || $connection->getDriverName() !== 'pgsql' || $connection->getDatabaseName() !== $expected
        || getenv('DB_DATABASE') !== $expected || ! in_array(getenv('DB_URL'), [false, ''], true)
        || ! $connection->getSchemaBuilder()->hasTable('institutions') || User::query()->exists()) {
        throw new RuntimeException('Handoff regressions refuse anything except the pre-migrated empty dedicated PostgreSQL target.');
    }
    $this->handoffConnection = $connection;
    $this->handoffOriginalEnvironment = app()->environment();
    $this->handoffEnvironment = [];
    $connection->beginTransaction();
    seedE2Foundation();
    $values = [
        'NEXIAM_HANDOFF_SEED_ENABLED' => '1',
        'NEXIAM_HANDOFF_SEED_DATABASE' => $expected,
        'NEXIAM_HANDOFF_SEED_HOST' => (string) config('database.connections.pgsql.host'),
        'NEXIAM_HANDOFF_SEED_PORT' => (string) config('database.connections.pgsql.port'),
        'NEXIAM_HANDOFF_SEED_USER' => (string) config('database.connections.pgsql.username'),
        'NEXIAM_HANDOFF_SEED_CONFIRM' => 'preserve-edits-inactive-unpublished',
        'NEXIAM_HANDOFF_SEED_INSTITUTION_CODE' => 'SYN-INST-001',
        'NEXIAM_ASSESSMENT_DEFAULTS' => '1',
        'NEXIAM_ASSESSMENT_DEFAULTS_ACTOR_EMAIL' => 'guidance.counselor@nexiam.test',
    ];
    foreach ($values as $name => $value) {
        $this->handoffEnvironment[$name] = getenv($name);
        putenv($name.'='.$value);
    }
    app()->instance('env', 'production');
});

afterEach(function (): void {
    if (isset($this->handoffConnection)) {
        while ($this->handoffConnection->transactionLevel() > 0) {
            $this->handoffConnection->rollBack();
        }
    }
    foreach ($this->handoffEnvironment ?? [] as $name => $value) {
        putenv($value === false ? $name : $name.'='.$value);
    }
    if (isset($this->handoffOriginalEnvironment)) {
        app()->instance('env', $this->handoffOriginalEnvironment);
    }
});

/** @return array<string, string> */
function handoffAssessmentProtectedState(): array
{
    $state = [];
    foreach (['users', 'staff_profiles', 'admission_attempts', 'admission_benchmark_drafts', 'admission_benchmark_revisions', 'admission_benchmark_activations', 'assessment_norm_package_versions', 'assessment_norm_tables', 'test_kit_versions'] as $table) {
        if (DB::connection()->getSchemaBuilder()->hasTable($table)) {
            $state[$table] = hash('sha256', json_encode(DB::table($table)->orderBy('id')->get(), JSON_THROW_ON_ERROR));
        }
    }

    return $state;
}

test('production handoff creates six editable computations without operational or benchmark side effects', function (): void {
    $before = handoffAssessmentProtectedState();
    (new SixAptitudeComputationDefaultsSeeder)->run();

    $draft = TestInstrumentVersion::query()->sole();
    $metrics = $draft->metrics()->with('inputs.inputMetric')->get()->keyBy('code');
    expect($draft->status)->toBe(TestInstrumentVersion::STATUS_DRAFT)
        ->and($draft->instrument->is_synthetic)->toBeTrue()
        ->and(TestKit::query()->sole()->is_synthetic)->toBeTrue()
        ->and($metrics->where('is_required', true))->toHaveCount(6)
        ->and($metrics->pluck('construct_aptitude_area_id')->unique())->toHaveCount(6)
        ->and($metrics->where('rule_kind', TestInstrumentMetric::RULE_CORRECT_ITEM_COUNT))->toHaveCount(4)
        ->and($metrics->where('rule_kind', TestInstrumentMetric::RULE_SUM_RAW_METRICS))->toHaveCount(2)
        ->and($metrics['GENERAL_ABILITY_RAW']->inputs->pluck('inputMetric.code')->all())->toBe(['VOCABULARY_RAW', 'COMPUTATION_RAW'])
        ->and($metrics['MANUAL_DEXTERITY_RAW']->inputs->pluck('inputMetric.code')->all())->toBe(['SPATIAL_RAW', 'WORD_COMP_RAW']);

    $preparation = TestKitPreparation::query()->sole();
    expect($preparation->state)->toBe(TestKitPreparation::STATE_PREPARING)
        ->and((int) $preparation->test_instrument_version_id)->toBe((int) $draft->id)
        ->and($preparation->norm_package_version_id)->toBeNull()
        ->and($preparation->template_version_id)->toBeNull()
        ->and($preparation->booklet_version_id)->toBeNull()
        ->and(TestKitVersion::query()->count())->toBe(0)
        ->and(AssessmentNormPackageVersion::query()->count())->toBe(0)
        ->and(handoffAssessmentProtectedState())->toBe($before);
});

test('handoff rerun preserves an authored weighted formula draft and preparation selection', function (): void {
    $seeder = new SixAptitudeComputationDefaultsSeeder;
    $seeder->run();
    $draft = TestInstrumentVersion::query()->sole();
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $payload = app(TestInstrumentProfileValidator::class)->normalizeVersion($draft);
    $payload['profile']['display_name'] = 'Staff-authored six-aptitude draft';
    foreach ($payload['metrics'] as &$metric) {
        if ($metric['code'] === 'GENERAL_ABILITY_RAW') {
            $metric['rule_kind'] = TestInstrumentMetric::RULE_FORMULA_RAW_METRICS;
            $metric['formula_expression'] = 'ROUND(0.25*VOCABULARY_RAW+0.75*COMPUTATION_RAW,0)';
            $metric['min_raw_value'] = null;
            $metric['max_raw_value'] = null;
        }
    }
    unset($metric);
    $saved = app(SaveTestInstrumentDraft::class)->handle(
        $actor, (int) $draft->test_instrument_id, (int) $draft->id,
        (int) $draft->lock_version, (string) Str::uuid(), $payload,
    );
    $beforeVersion = $saved->fresh(['instrument', 'subtests.items', 'metrics.inputs'])->toArray();
    $beforePreparations = TestKitPreparation::query()->orderBy('id')->get()->toArray();
    $beforeProtected = handoffAssessmentProtectedState();

    $seeder->run();

    expect($saved->fresh(['instrument', 'subtests.items', 'metrics.inputs'])->toArray())->toBe($beforeVersion)
        ->and(TestKitPreparation::query()->orderBy('id')->get()->toArray())->toBe($beforePreparations)
        ->and(handoffAssessmentProtectedState())->toBe($beforeProtected)
        ->and(TestInstrumentVersion::query()->count())->toBe(1);
});

test('handoff does not adopt or replace an existing institutional definition', function (): void {
    $institutionId = \App\Models\Foundation\Institution::query()->sole()->id;
    $instrument = TestInstrument::query()->create([
        'institution_id' => $institutionId,
        'code' => 'OASIS-3-ICAT',
        'is_synthetic' => false,
    ]);
    $before = $instrument->fresh()->toArray();
    $protected = handoffAssessmentProtectedState();

    (new SixAptitudeComputationDefaultsSeeder)->run();

    expect($instrument->fresh()->toArray())->toBe($before)
        ->and(TestInstrumentVersion::query()->count())->toBe(0)
        ->and(TestKit::query()->count())->toBe(0)
        ->and(handoffAssessmentProtectedState())->toBe($protected);
});

test('unsafe target or assessment actor refuses before creating any definition', function (string $failure): void {
    $before = handoffAssessmentProtectedState();
    match ($failure) {
        'actor' => putenv('NEXIAM_ASSESSMENT_DEFAULTS_ACTOR_EMAIL=admin.lead@nexiam.test'),
        'target' => putenv('NEXIAM_HANDOFF_SEED_DATABASE=another_database'),
        'opt-in' => putenv('NEXIAM_ASSESSMENT_DEFAULTS=0'),
    };

    expect(fn () => (new SixAptitudeComputationDefaultsSeeder)->run())
        ->toThrow($failure === 'actor' ? AuthorizationException::class : RuntimeException::class);
    expect(TestInstrument::query()->count())->toBe(0)
        ->and(TestKit::query()->count())->toBe(0)
        ->and(handoffAssessmentProtectedState())->toBe($before);
})->with(['actor', 'target', 'opt-in']);
