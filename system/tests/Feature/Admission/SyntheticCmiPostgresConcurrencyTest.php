<?php

/**
 * Disposable PostgreSQL only. Create a new empty database first; migrations run only after this
 * file's zero-table preflight succeeds.
 *
 * RACE_DB=nexiam_unified_demo_cmi_race_test_$(date +%s)_$$
 * env -u DB_URL APP_ENV=testing NEXIAM_TEST_PIN_SQLITE=0 NEXIAM_CMI_INFERENCE_RACE_TESTS=1 \
 *   DB_CONNECTION=pgsql DB_DATABASE="$RACE_DB" NEXIAM_CMI_INFERENCE_RACE_DATABASE="$RACE_DB" \
 *   ./vendor/bin/pest --configuration=phpunit-cmi-pg.xml tests/Feature/Admission/SyntheticCmiPostgresConcurrencyTest.php
 *
 * This exercises the current persistent command with an explicitly test-only predictor. It does
 * not run a neural worker, validate model quality, or establish institutional admissions criteria.
 */

use App\Admission\Actions\AuthorizeAcceptedAdmissionAmendment;
use App\AdmissionEngine\Actions\ClaimCmiPairWork;
use App\AdmissionEngine\Actions\EvaluateCmiCommand;
use App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft;
use App\AdmissionEngine\Contracts\RegressionPredictor;
use App\AdmissionEngine\DTOs\TabFmRegressionPrediction;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Exceptions\TabFmRegressionUnavailable;
use App\AdmissionEngine\Queries\CmiCourseStatusProjection;
use App\AdmissionEngine\Support\CmiContextBuilder;
use App\AdmissionEngine\Support\CmiDefinition;
use App\AdmissionEngine\Support\CmiEvaluationCommandStore;
use App\AdmissionEngine\Support\CmiPreparationBudget;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Consultation\Actions\PrepareCmiPairs;
use App\Consultation\Actions\PreviewCmiPreparationPairs;
use App\Consultation\Jobs\CmiPreparationJob;
use App\Consultation\Support\CmiPreparationSessionAccess;
use App\Consultation\Support\ConsultationScoreProjection;
use App\Foundation\Actions\SetEducationCatalogLifecycle;
use App\Foundation\Support\EducationCatalogSourcePackage;
use App\Foundation\Support\EducationIntakeChoiceManifest;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Admission\CmiPairWork;
use App\Models\Auth\StaffAuthenticationState;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Operation;
use App\Models\Foundation\Program;
use App\Models\StaffProfile;
use App\Models\User;
use App\Staffing\Actions\GrantTestAdministratorCapabilities;
use Closure;
use Database\Seeders\CmiBenchmarkDefaultsSeeder;
use Database\Seeders\EducationCatalogReferenceSeeder;
use Database\Seeders\PublicIntakeConsentDemoSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\Process\Process;
use Tests\Support\ConstantDecimalRegressionPredictor;

require_once __DIR__.'/../../Support/FictionalCmiJourney.php';

if (getenv('NEXIAM_CMI_INFERENCE_RACE_TESTS') !== '1') {
    return;
}
if (getenv('APP_ENV') !== 'testing' || getenv('NEXIAM_TEST_PIN_SQLITE') !== '0'
    || getenv('DB_CONNECTION') !== 'pgsql') {
    throw new RuntimeException('CMI inference concurrency proof requires explicit testing and PostgreSQL opt-ins.');
}

$cmiRacePreflightApp = require __DIR__.'/../../../bootstrap/app.php';
try {
    $cmiRacePreflightApp->make(Kernel::class)->bootstrap();
    if (! $cmiRacePreflightApp->runningInConsole()) {
        throw new RuntimeException('CMI inference race proof may run only from an explicit console test process.');
    }
    cmiRaceAssertDatabase(requireZeroTables: true);
} finally {
    restore_exception_handler();
    restore_error_handler();
}

/** Refuse a non-dedicated target and, before migrations, any database with existing user tables. */
function cmiRaceAssertDatabase(bool $requireZeroTables = false): string
{
    $required = getenv('NEXIAM_CMI_INFERENCE_RACE_DATABASE');
    $environment = getenv('DB_DATABASE');
    $configured = (string) config('database.connections.pgsql.database');
    if (getenv('APP_ENV') !== 'testing' || getenv('NEXIAM_CMI_INFERENCE_RACE_TESTS') !== '1'
        || getenv('DB_CONNECTION') !== 'pgsql'
        || ! is_string($required) || ! preg_match('/^nexiam_unified_demo_cmi_race_test_[a-z0-9_]+$/', $required)
        || $environment !== $required || $configured !== $required
        || getenv('DB_URL') !== false || filled(config('database.connections.pgsql.url'))
        || config('database.default') !== 'pgsql' || ! app()->runningInConsole()) {
        throw new RuntimeException('Refusing CMI inference proof unless its exact disposable pgsql database is configured and DB_URL/config URL is absent.');
    }
    $connection = DB::connection();
    if ($connection->getDriverName() !== 'pgsql' || $connection->getDatabaseName() !== $required
        || DB::scalar('select current_database()') !== $required) {
        throw new RuntimeException('Refusing CMI inference proof outside the exact configured PostgreSQL database.');
    }
    if ($requireZeroTables) {
        $tables = (int) DB::scalar("select count(*) from pg_catalog.pg_tables where schemaname not in ('pg_catalog', 'information_schema')");
        if ($tables !== 0) {
            throw new RuntimeException('Refusing CMI inference proof: the explicitly named target must have zero user tables before migrations.');
        }
    }

    return $required;
}
/** @param array<string,mixed> $input */
function cmiRaceCurrentContextDigest(array $input): string
{
    $actor = User::query()->findOrFail($input['actor_id']);
    $attempt = AdmissionAttempt::query()->findOrFail($input['attempt_id']);
    $program = Program::query()->findOrFail($input['program_id']);
    $sourceIdentity = is_string($input['draft_revision_identity'] ?? null)
        ? $input['draft_revision_identity']
        : null;

    try {
        $capture = app(CmiContextBuilder::class)->captureComparison($actor, $attempt, $program, $sourceIdentity);
    } catch (BenchmarkDraftConflict) {
        $capture = app(CmiContextBuilder::class)->captureComparison($actor, $attempt, $program);
    }

    $contextDigest = $capture['digest'] ?? null;
    if (! is_string($contextDigest) || preg_match('/^[a-f0-9]{64}$/D', $contextDigest) !== 1) {
        throw new RuntimeException('The isolated PostgreSQL fixture has no current CMI context digest.');
    }

    return $contextDigest;
}

/** @param array<string,mixed> $input */
function cmiRaceStartWorker(array $input): Process
{
    if (($input['operation'] ?? null) === 'evaluate' && ! is_string($input['context_digest'] ?? null)) {
        $input['context_digest'] = cmiRaceCurrentContextDigest($input);
    }
    $worker = <<<'PHP'
try {
    require getcwd().'/vendor/autoload.php';
    $app = require getcwd().'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $input = json_decode(base64_decode((string) ($argv[1] ?? ''), true), true, 512, JSON_THROW_ON_ERROR);
    $required = getenv('NEXIAM_CMI_INFERENCE_RACE_DATABASE');
    $db = Illuminate\Support\Facades\DB::connection();
    if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'pgsql'
        || getenv('DB_URL') !== false || filled(config('database.connections.pgsql.url'))
        || $db->getDriverName() !== 'pgsql' || $db->getDatabaseName() !== $required
        || Illuminate\Support\Facades\DB::scalar('select current_database()') !== $required) {
        throw new RuntimeException('Refusing CMI inference worker outside its exact PostgreSQL target.');
    }
    if (isset($input['application_name'])) {
        $db->select('select set_config(?, ?, false)', ['application_name', $input['application_name']]);
    }
    if (isset($input['start_barrier'])) {
        $db->select('select pg_advisory_lock_shared(?)', [$input['start_barrier']]);
        $db->select('select pg_advisory_unlock_shared(?)', [$input['start_barrier']]);
    }
    config([
        'filesystems.disks.local.root' => '/tmp/nexiam-cmi-inference-race-files',
        'filesystems.disks.public.root' => '/tmp/nexiam-cmi-inference-race-files/public',
        'admission_engine.cmi_enabled' => true,
        'admission_engine.profile_generation_enabled' => true,
        'admission_engine.tabfm_regression' => [
            'endpoint' => 'http://fictional-postgres-test-adapter.invalid',
            'signing_secret' => 'fictional-postgres-test-adapter-only',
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
    if (in_array($input['operation'], ['prepare', 'job'], true)) {
        config([
            'admission_engine.cmi_preparation' => [
                'enabled' => true,
                'consumers' => 1,
                'job_timeout_seconds' => 210,
                'worker_timeout_seconds' => 240,
                'provider_timeout_seconds' => 120.0,
                'command_deadline_seconds' => 180,
                'queue_connection' => 'cmi-preparation',
                'queue' => 'cmi-preparation',
            ],
            'admission_engine.tabfm_regression.timeout_seconds' => 120.0,
            'admission_engine.tabfm_regression.command_deadline_seconds' => 180,
        ]);
        if ($input['operation'] === 'prepare') {
            $actor = App\Models\User::query()->findOrFail($input['actor_id']);
            $session = App\Models\Consultation\ConsultationSession::query()->findOrFail($input['session_id']);
            $result = app(App\Consultation\Actions\PrepareCmiPairs::class)->handle(
                $actor,
                $session,
                $input['preview_token'],
                $input['pairs'],
            );
            echo json_encode(['outcome' => 'prepared', 'result' => $result, 'adapter_entries' => []], JSON_THROW_ON_ERROR);
            exit(0);
        }
    }
    $httpEntries = [];
    if ($input['operation'] === 'revoke') {
        $actor = App\Models\User::query()->findOrFail($input['actor_id']);
        $target = App\Models\User::query()->findOrFail($input['target_id']);
        app(App\Staffing\Actions\RevokeTestAdministratorCapabilities::class)->handle($actor, $target);
        echo json_encode(['outcome' => 'revoked', 'adapter_entries' => []], JSON_THROW_ON_ERROR);
        exit(0);
    }
    if (! in_array($input['operation'], ['evaluate', 'comparison', 'job'], true)) {
        throw new RuntimeException('Unknown CMI inference worker operation.');
    }

    $predictor = new class($input) implements App\AdmissionEngine\Contracts\RegressionPredictor {
        public array $entries = [];

        public function __construct(private readonly array $input) {}

        public function predict(array $serverCapturedEnvelope): App\AdmissionEngine\DTOs\TabFmRegressionPrediction
        {
            if (Illuminate\Support\Facades\DB::connection()->transactionLevel() !== 0) {
                throw new RuntimeException('CMI predictor entered while a database transaction was open.');
            }
            $this->entries[] = [
                'request_id' => $serverCapturedEnvelope['request_id'] ?? null,
                'body_sha256' => hash('sha256', json_encode($serverCapturedEnvelope, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION)),
                'context_rows' => count($serverCapturedEnvelope['context_exemplars'] ?? []),
                'feature_count' => count($serverCapturedEnvelope['feature_keys'] ?? []),
            ];
            if (($this->input['hold_barrier'] ?? null) !== null) {
                $connection = Illuminate\Support\Facades\DB::connection();
                $connection->select('select pg_advisory_lock_shared(?)', [$this->input['hold_barrier']]);
                $connection->select('select pg_advisory_unlock_shared(?)', [$this->input['hold_barrier']]);
            }

            return (new Tests\Support\ConstantDecimalRegressionPredictor(0.42))->predict($serverCapturedEnvelope);
        }
    };
    $app->instance(App\AdmissionEngine\Contracts\RegressionPredictor::class, $predictor);
    $actor = App\Models\User::query()->findOrFail($input['actor_id']);
    $session = app('session');
    $session->start();
    if ($input['operation'] === 'comparison') {
        $guard = Illuminate\Support\Facades\Auth::guard();
        $session->put($guard->getName(), $actor->getAuthIdentifier());
        $guard->setUser($actor);
    } else {
        Illuminate\Support\Facades\Auth::login($actor);
    }
    $state = $actor->authenticationState()->firstOrFail();
    $generation = (string) Illuminate\Support\Str::uuid();
    $session->put('auth.surface', 'staff');
    $session->put('auth.session_version', (int) $state->session_version);
    $session->put('auth.staff_inactivity_generation', $generation);
    App\Models\Auth\StaffSessionLease::query()->create([
        'session_id_hash' => hash_hmac('sha256', $session->getId(), (string) config('app.key')),
        'user_id' => (int) $actor->id, 'inactivity_generation' => $generation,
        'authenticated_at' => now(), 'idle_expires_at' => now()->addMinutes(15),
        'absolute_expires_at' => now()->addHours(8), 'effective_idle_minutes' => 15, 'revoked_at' => null,
    ]);
    $session->save();
    if ($input['operation'] === 'job') {
        $job = new App\Consultation\Jobs\CmiPreparationJob((int) $input['work_id'], (string) $input['claim_token']);
        $job->handle(
            app(App\AdmissionEngine\Actions\ClaimCmiPairWork::class),
            app(App\AdmissionEngine\Support\CmiPreparationBudget::class),
            app(App\Consultation\Support\CmiPreparationSessionAccess::class),
            app(App\AdmissionEngine\Actions\EvaluateCmiCommand::class),
        );
        $work = App\Models\Admission\CmiPairWork::query()->findOrFail($input['work_id']);
        $operation = App\Models\Foundation\Operation::query()
            ->where('idempotency_key', app(App\AdmissionEngine\Support\CmiEvaluationCommandStore::class)
                ->operationKey((string) $work->command_key))
            ->first();
        $payload = is_array($operation?->payload) ? $operation->payload : [];
        echo json_encode([
            'outcome' => 'job',
            'work_state' => $work->state,
            'operation_status' => $operation?->status,
            'result' => $payload['result'] ?? null,
            'adapter_entries' => $predictor->entries,
        ], JSON_THROW_ON_ERROR);
        exit(0);
    }
    $cookieName = $session->getName();
    $cookie = app('encrypter')->encrypt(
        Illuminate\Cookie\CookieValuePrefix::create($cookieName, app('encrypter')->getKey()).$session->getId(),
        false,
    );
    if ($input['operation'] === 'comparison' && isset($input['comparison_barrier'])) {
        $paused = false;
        Illuminate\Support\Facades\DB::listen(static function (Illuminate\Database\Events\QueryExecuted $query) use ($input, &$paused): void {
            if (! $paused && str_contains($query->sql, 'from "admission_attempts"')
                && preg_match('/for (update|share)/i', $query->sql) === 1) {
                $paused = true;
                $query->connection->select("select set_config('lock_timeout', '0', true)");
                $query->connection->select('select pg_advisory_lock_shared(?)', [$input['comparison_barrier']]);
                $query->connection->select('select pg_advisory_unlock_shared(?)', [$input['comparison_barrier']]);
                $query->connection->select("select set_config('lock_timeout', '250ms', true)");
            }
        });
    }
    $comparison = $input['operation'] === 'comparison';
    $url = route($comparison ? 'admission-support.cmi.show' : 'admission-support.cmi.evaluate', [
        'attempt' => $input['attempt_id'], 'program' => $input['program_id'],
    ]);
    $parameters = $comparison ? [] : [
        'draft_revision_identity' => $input['draft_revision_identity'],
        'idempotency_key' => $input['idempotency_key'],
        'context_digest' => $input['context_digest'],
    ];
    $request = Illuminate\Http\Request::create($url, $comparison ? 'GET' : 'POST',
        $parameters, [$cookieName => $cookie], [], ['HTTP_ACCEPT' => 'application/json']);
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $response = $kernel->handle($request);
    echo json_encode([
        'outcome' => 'http',
        'http_status' => $response->getStatusCode(),
        'location' => $response->headers->get('Location'),
        'http_body' => json_decode($response->getContent(), true),
        'adapter_entries' => $predictor->entries,
        'request_context_digest' => $input['context_digest'] ?? null,
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception::class.': '.$exception->getMessage());
    exit(1);
}
PHP;
    $encoded = base64_encode(json_encode($input, JSON_THROW_ON_ERROR));
    $database = (string) getenv('NEXIAM_CMI_INFERENCE_RACE_DATABASE');
    $process = new Process([PHP_BINARY, '-r', $worker, $encoded], base_path(), [
        'APP_ENV' => 'testing',
        'SESSION_DRIVER' => 'array',
        'DB_CONNECTION' => 'pgsql',
        'DB_DATABASE' => $database,
        'DB_HOST' => (string) config('database.connections.pgsql.host'),
        'DB_PORT' => (string) config('database.connections.pgsql.port'),
        'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
        'DB_PASSWORD' => (string) config('database.connections.pgsql.password'),
        'DB_URL' => false,
        'ADMISSION_ENGINE_SUCCESSOR_AUTHORING_ENABLED' => 'true',
        'ADMISSION_ENGINE_PROFILE_GENERATION_ENABLED' => 'true',
        'ADMISSION_ENGINE_CMI_ENABLED' => 'true',
        'NEXIAM_TEST_PIN_SQLITE' => '0',
        'NEXIAM_CMI_INFERENCE_RACE_TESTS' => '1',
        'NEXIAM_CMI_INFERENCE_RACE_DATABASE' => $database,
        'APP_CONFIG_CACHE' => '/tmp/nexiam-cmi-inference-race-no-config.php',
    ]);
    $process->setTimeout(35);
    $process->start();

    return $process;
}

/** @return array<string,mixed> */
function cmiRaceFinishWorker(Process $worker): array
{
    $worker->wait();
    if (! $worker->isSuccessful()) {
        throw new RuntimeException('CMI PostgreSQL worker failed: '.$worker->getErrorOutput().' '.$worker->getOutput());
    }
    $result = json_decode(trim($worker->getOutput()), true, 512, JSON_THROW_ON_ERROR);
    if (! is_array($result)) {
        throw new RuntimeException('CMI PostgreSQL worker returned malformed JSON.');
    }

    return $result;
}

/** @param array<string,mixed> $input @param Closure():void $changeDuringInference @return array<string,mixed> */
function cmiRaceRunPausedEvaluation(array $input, Closure $changeDuringInference): array
{
    if (DB::connection()->transactionLevel() !== 0) {
        throw new RuntimeException('CMI inference races require committed parent state and no open transaction.');
    }

    $applicationName = 'cmi_inference_paused_'.bin2hex(random_bytes(5));
    $parentName = 'cmi_race_parent_'.bin2hex(random_bytes(5));
    $previousApplicationName = (string) DB::scalar("select current_setting('application_name')");
    DB::connection()->select('select set_config(?, ?, false)', ['application_name', $parentName]);
    $parentPid = (int) DB::scalar('select pg_backend_pid()');
    $barrier = random_int(1_000_000_000, 2_000_000_000);
    DB::select('select pg_advisory_lock(?)', [$barrier]);

    $worker = null;
    $mutationCompleted = false;
    try {
        $worker = cmiRaceStartWorker([
            ...$input,
            'application_name' => $applicationName,
            'hold_barrier' => $barrier,
        ]);
        cmiRaceAwaitBlockedRequest($applicationName, $parentPid);
        $changeDuringInference();
        $mutationCompleted = true;
    } finally {
        if (! $mutationCompleted && $worker instanceof Process && $worker->isRunning()) {
            $worker->stop(1);
        }
        DB::select('select pg_advisory_unlock(?)', [$barrier]);
        DB::connection()->select('select set_config(?, ?, false)', ['application_name', $previousApplicationName]);
    }

    if (! $worker instanceof Process) {
        throw new RuntimeException('CMI inference worker did not start.');
    }

    try {
        return cmiRaceFinishWorker($worker);
    } finally {
        if ($worker->isRunning()) {
            $worker->stop(1);
        }
    }
}

/** @param array<string,mixed> $proposal @return array{entry:EducationCatalogEntry,selection:array{pathway:string,source_entry_id:int,expected_entry_version:int,source_namespace:string,source_key:string}}|null */
function cmiRacePinnedRelationshipSource(Institution $institution, array $proposal): ?array
{
    if (! is_string($proposal['pathway'] ?? null) || ! is_string($proposal['source_namespace'] ?? null)
        || ! is_string($proposal['source_key'] ?? null)) {
        return null;
    }

    $crosswalk = DB::table('education_catalog_source_crosswalks')
        ->where('institution_id', $institution->getKey())
        ->where('source_namespace', $proposal['source_namespace'])
        ->where('source_key', $proposal['source_key'])
        ->first();
    if ($crosswalk === null) {
        return null;
    }

    $entry = EducationCatalogEntry::query()
        ->where('institution_id', $institution->getKey())
        ->find($crosswalk->education_catalog_entry_id);
    if ($entry === null) {
        return null;
    }

    return [
        'entry' => $entry,
        'selection' => [
            'pathway' => $proposal['pathway'],
            'source_entry_id' => (int) $entry->getKey(),
            'expected_entry_version' => (int) $entry->version,
            'source_namespace' => $proposal['source_namespace'],
            'source_key' => $proposal['source_key'],
        ],
    ];
}

function cmiRaceStoredOperation(string $idempotencyKey): Operation
{
    return Operation::query()
        ->where('idempotency_key', app(CmiEvaluationCommandStore::class)->operationKey($idempotencyKey))
        ->firstOrFail();
}

/** @param array<string,mixed> $evaluationInput @param array<string,mixed> $firstResponse */
function cmiRaceAssertConflictReplay(array $evaluationInput, array $firstResponse, string $expectedReason): void
{
    $idempotencyKey = (string) $evaluationInput['idempotency_key'];
    $receipt = cmiRaceStoredOperation($idempotencyKey);
    $receiptSnapshot = $receipt->only([
        'id', 'idempotency_key', 'type', 'status', 'attempts', 'payload', 'last_error', 'finished_at', 'created_at', 'updated_at',
    ]);
    $storedResult = $receipt->payload['result'] ?? null;
    expect($firstResponse['http_status'])->toBe(200)
        ->and($firstResponse['http_body']['command']['status'])->toBe('conflicted')
        ->and($firstResponse['http_body']['command']['reason'])->toBe($expectedReason)
        ->and($firstResponse['http_body']['model']['status'])->toBe('unavailable')
        ->and($firstResponse['http_body']['model']['index'])->toBeNull()
        ->and($firstResponse['http_body']['model']['reason'])->toBe($expectedReason)
        ->and($firstResponse['adapter_entries'])->toHaveCount(1)
        ->and($firstResponse['adapter_entries'][0]['request_id'])->toBeString()
        ->and($firstResponse['adapter_entries'][0]['body_sha256'])->toMatch('/^[a-f0-9]{64}$/')
        ->and($receipt->status)->toBe(Operation::STATUS_FAILED)
        ->and($receipt->attempts)->toBe(1)
        ->and($receipt->last_error)->toBe($expectedReason)
        ->and($storedResult['command']['status'])->toBe('conflicted')
        ->and($storedResult['model']['index'])->toBeNull()
        ->and($receipt->payload['capture']['source']['revision_identity'])->toBe($evaluationInput['draft_revision_identity']);

    $retry = cmiRaceFinishWorker(cmiRaceStartWorker([
        ...$evaluationInput,
        'context_digest' => $firstResponse['request_context_digest'],
        'application_name' => 'cmi_conflict_retry_'.bin2hex(random_bytes(5)),
        'hold_barrier' => null,
    ]));
    $receiptAfterRetry = cmiRaceStoredOperation($idempotencyKey);

    expect($retry['http_status'])->toBe(200)
        ->and($retry['adapter_entries'])->toBe([])
        ->and($retry['http_body']['command'])->toBe($firstResponse['http_body']['command'])
        ->and($retry['http_body']['model'])->toBe($firstResponse['http_body']['model'])
        ->and($retry['http_body']['source'])->toBe($firstResponse['http_body']['source'])
        ->and($receiptAfterRetry->only([
            'id', 'idempotency_key', 'type', 'status', 'attempts', 'payload', 'last_error', 'finished_at', 'created_at', 'updated_at',
        ]))->toEqual($receiptSnapshot)
        ->and(Operation::query()->where('idempotency_key', app(CmiEvaluationCommandStore::class)->operationKey($idempotencyKey))->count())->toBe(1);
}

/** Wait for the real predictor lock blocker, not a guessed delay. */
function cmiRaceAwaitBlockedRequest(string $applicationName, int $parentPid, float $timeoutSeconds = 12.0): array
{
    $deadline = hrtime(true) + (int) ($timeoutSeconds * 1_000_000_000);
    do {
        $row = DB::selectOne(
            'select pid, wait_event_type, wait_event, ? = any(pg_blocking_pids(pid)) as blocked_by_parent from pg_stat_activity where application_name = ?',
            [$parentPid, $applicationName],
        );
        if ($row !== null && $row->wait_event_type === 'Lock'
            && in_array($row->blocked_by_parent, [true, 't', 1, '1'], true)) {
            return (array) $row;
        }
        usleep(20_000);
    } while (hrtime(true) < $deadline);
    throw new RuntimeException('CMI predictor did not reach the expected PostgreSQL advisory-lock blocker: '.json_encode($row, JSON_THROW_ON_ERROR));
}

/** @return array{institution:Institution,cycle:AcademicCycle,guidance:User,program:Program,attempt:AdmissionAttempt,actor:User,sourceIdentity:string,caseViewRole:Role} */
function cmiRaceFixture(): array
{
    config([
        'filesystems.disks.local.root' => '/tmp/nexiam-cmi-inference-race-files',
        'filesystems.disks.public.root' => '/tmp/nexiam-cmi-inference-race-files/public',
        'admission_engine.successor_authoring_enabled' => true,
        'admission_engine.profile_generation_enabled' => true,
        'admission_engine.cmi_enabled' => true,
        'education_catalogs.intake_enabled' => true,
    ]);
    seedE2Foundation();
    (new PublicIntakeConsentDemoSeeder)->run();

    $database = cmiRaceAssertDatabase();
    $host = (string) config('database.connections.pgsql.host');
    $port = (string) config('database.connections.pgsql.port');
    $username = (string) config('database.connections.pgsql.username');
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED=true');
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_DATABASE='.$database);
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_HOST='.$host);
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_PORT='.$port);
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_USER='.$username);
    putenv('NEXIAM_CMI_BENCHMARK_DEFAULTS=1');
    putenv('NEXIAM_CMI_BENCHMARK_DATABASE='.$database);
    putenv('NEXIAM_CMI_BENCHMARK_HOST='.$host);
    putenv('NEXIAM_CMI_BENCHMARK_PORT='.$port);
    putenv('NEXIAM_CMI_BENCHMARK_USER='.$username);
    (new EducationCatalogReferenceSeeder)->run();
    (new CmiBenchmarkDefaultsSeeder)->run();

    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $case = createFictionalCmiAcceptedApplicant([
        'institution_id' => (int) $institution->id,
        'cycle_id' => (int) $cycle->id,
        'guidance_id' => (int) $guidance->id,
    ]);
    $program = $case['program'];
    $attempt = $case['attempt'];
    $sourceIdentity = (string) $case['revision']->revision_identity;

    $actor = User::factory()->create(['email' => 'cmi-race-actor-'.bin2hex(random_bytes(5)).'@nexiam.test']);
    $actor->assignRole('guidance_clerk');
    StaffProfile::query()->create([
        'user_id' => $actor->id, 'institution_id' => $institution->id,
        'office' => 'guidance', 'program_codes' => [], 'active_cycle_code' => $cycle->code,
        'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    StaffAuthenticationState::query()->create([
        'user_id' => (int) $actor->id, 'activation_completed_at' => now(), 'password_set_at' => now(),
        'must_change_password' => false, 'session_version' => 1, 'mfa_required' => false,
        'two_factor_secret' => null, 'two_factor_confirmed_at' => null,
        'two_factor_generation' => (string) Str::uuid(),
    ]);
    $caseViewRole = Role::query()->create([
        'name' => 'cmi_race_case_view_'.bin2hex(random_bytes(5)),
        'guard_name' => 'web',
    ]);
    $caseViewRole->syncPermissions(Permission::findOrCreate(CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE, 'web'));
    $actor->assignRole($caseViewRole);
    $actor->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::GUIDANCE_TA_DELEGATE, 'web'));
    app(GrantTestAdministratorCapabilities::class)->handle($guidance, $actor);
    $actor->refresh();
    if (! $actor->hasDirectPermission(CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW)
        || ! app(CapabilityAuthorizer::class)->allows($actor, CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE)
        || ! app(CapabilityAuthorizer::class)->allows($actor, CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW)
        || $actor->roles()->whereHas('permissions', fn ($query) => $query->where('name', CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW))->exists()) {
        throw new RuntimeException('The race actor lacks independent role-based case view or has an independently retained preview role grant.');
    }

    return compact('institution', 'cycle', 'guidance', 'program', 'attempt', 'actor', 'sourceIdentity', 'caseViewRole');
}
/**
 * @return array{session:ConsultationSession,assignment:ConsultationAssignment}
 */
function cmiRaceCreateReleaseDaySession(AdmissionAttempt $attempt): array
{
    $session = ConsultationSession::factory()->create([
        'academic_cycle_id' => (int) $attempt->academic_cycle_id,
    ]);
    $assignment = ConsultationAssignment::factory()->create([
        'consultation_session_id' => (int) $session->getKey(),
        'admission_attempt_id' => (int) $attempt->getKey(),
    ]);

    return ['session' => $session, 'assignment' => $assignment];
}

/**
 * @return array{pair:array{attempt_id:int,program_id:int,context_digest:string},preview_token:string}
 */
function cmiRacePreviewPair(
    User $actor,
    ConsultationSession $session,
    AdmissionAttempt $attempt,
    Program $program,
): array {
    $status = app(CmiCourseStatusProjection::class)->forProgram($actor, $attempt, $program);
    if (($status['eligibility']['status'] ?? null) !== 'eligible' || ! is_string($status['context_digest'] ?? null)) {
        throw new RuntimeException('The PostgreSQL CMI preparation fixture has no eligible pinned course context.');
    }
    $pair = [
        'attempt_id' => (int) $attempt->getKey(),
        'program_id' => (int) $program->getKey(),
        'context_digest' => $status['context_digest'],
    ];
    $preview = app(PreviewCmiPreparationPairs::class)->handle($actor, $session, [$pair]);

    return ['pair' => $pair, 'preview_token' => $preview['preview_token']];
}

function cmiRaceCreateCoworker(User $template): User
{
    $profile = $template->staffProfile()->firstOrFail();
    $coworker = User::factory()->create([
        'email' => 'cmi-race-coworker-'.bin2hex(random_bytes(5)).'@nexiam.test',
    ]);
    $coworker->syncRoles($template->getRoleNames());
    $coworker->syncPermissions($template->getDirectPermissions()->pluck('name')->all());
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
function cmiRaceEnablePreparationConfig(): void
{
    config([
        'admission_engine.cmi_enabled' => true,
        'admission_engine.cmi_preparation' => [
            'enabled' => true,
            'consumers' => 1,
            'job_timeout_seconds' => 210,
            'worker_timeout_seconds' => 240,
            'provider_timeout_seconds' => 120.0,
            'command_deadline_seconds' => 180,
            'queue_connection' => 'cmi-preparation',
            'queue' => 'cmi-preparation',
        ],
        'admission_engine.tabfm_regression' => [
            'endpoint' => 'http://fictional-postgres-test-adapter.invalid',
            'signing_secret' => 'fictional-postgres-test-adapter-only',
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
}
/**
 * @return array{
 *     session:ConsultationSession,
 *     assignment:ConsultationAssignment,
 *     pair:array{attempt_id:int,program_id:int,context_digest:string},
 *     preview_token:string,
 *     prepared:array<string,mixed>,
 *     work:CmiPairWork
 * }
 */
function cmiRaceQueuePreparation(User $actor, AdmissionAttempt $attempt, Program $program): array
{
    cmiRaceEnablePreparationConfig();
    ['session' => $session, 'assignment' => $assignment] = cmiRaceCreateReleaseDaySession($attempt);
    $preview = cmiRacePreviewPair($actor, $session, $attempt, $program);
    $prepared = app(PrepareCmiPairs::class)->handle(
        $actor,
        $session,
        $preview['preview_token'],
        [$preview['pair']],
    );
    $work = CmiPairWork::query()
        ->forContext(
            (int) $attempt->institution_id,
            (int) $attempt->getKey(),
            (int) $program->getKey(),
            $preview['pair']['context_digest'],
        )
        ->firstOrFail();

    return [
        'session' => $session,
        'assignment' => $assignment,
        'pair' => $preview['pair'],
        'preview_token' => $preview['preview_token'],
        'prepared' => $prepared,
        'work' => $work,
    ];
}
function cmiRaceHandlePreparationJob(CmiPairWork $work): void
{
    $job = new CmiPreparationJob((int) $work->getKey(), (string) $work->claim_token);
    $job->handle(
        app(ClaimCmiPairWork::class),
        app(CmiPreparationBudget::class),
        app(CmiPreparationSessionAccess::class),
        app(EvaluateCmiCommand::class),
    );
}

test('PostgreSQL command capture releases locks before inference and a real capability revocation suppresses output in both orders', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    ['guidance' => $guidance, 'program' => $program,
        'attempt' => $attempt, 'actor' => $actor, 'sourceIdentity' => $sourceIdentity, 'caseViewRole' => $caseViewRole] = cmiRaceFixture();
    $contextDigestBeforeRevocation = cmiRaceCurrentContextDigest([
        'actor_id' => (int) $actor->id,
        'attempt_id' => (int) $attempt->id,
        'program_id' => (int) $program->id,
        'draft_revision_identity' => $sourceIdentity,
    ]);
    $key = (string) Str::uuid();
    $control = cmiRaceFinishWorker(cmiRaceStartWorker([
        'operation' => 'evaluate', 'actor_id' => (int) $actor->id,
        'attempt_id' => (int) $attempt->id, 'program_id' => (int) $program->id,
        'draft_revision_identity' => $sourceIdentity, 'idempotency_key' => $key,
        'application_name' => 'cmi_command_control_'.bin2hex(random_bytes(5)), 'hold_barrier' => null,
    ]));
    $this->assertSame(200, $control['http_status'], json_encode($control['http_body'], JSON_THROW_ON_ERROR));
    expect($control['http_status'])->toBe(200)
        ->and($control['http_body']['command']['status'])->toBe('succeeded')
        ->and($control['http_body']['model']['prediction_origin'])->toBe('test_adapter')
        ->and($control['adapter_entries'])->toHaveCount(1)
        ->and($control['adapter_entries'][0]['context_rows'])->toBe(156)
        ->and($control['adapter_entries'][0]['feature_count'])->toBe(24);

    $beforeAttempt = DB::table('admission_attempts')->where('id', $attempt->id)->first();
    $beforeAttempts = DB::table('admission_attempts')->count();
    $beforeResults = DB::table('assessment_result_sets')->count();
    $raceKey = (string) Str::uuid();
    $captured = cmiRaceRunPausedEvaluation([
        'operation' => 'evaluate', 'actor_id' => (int) $actor->id,
        'attempt_id' => (int) $attempt->id, 'program_id' => (int) $program->id,
        'draft_revision_identity' => $sourceIdentity, 'idempotency_key' => $raceKey,
    ], function () use ($guidance, $actor, $caseViewRole): void {
        $revoked = cmiRaceFinishWorker(cmiRaceStartWorker([
            'operation' => 'revoke', 'actor_id' => (int) $guidance->id,
            'target_id' => (int) $actor->id, 'application_name' => 'cmi_revoke_'.bin2hex(random_bytes(5)),
        ]));
        expect($revoked['outcome'])->toBe('revoked');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $freshActor = User::query()->findOrFail($actor->id);
        expect($freshActor->hasDirectPermission(CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW))->toBeFalse()
            ->and($freshActor->hasDirectPermission(CapabilityCatalog::GUIDANCE_TA_DELEGATE))->toBeTrue()
            ->and($freshActor->hasRole('guidance_clerk'))->toBeTrue()
            ->and($freshActor->hasRole($caseViewRole->name))->toBeTrue()
            ->and($freshActor->hasPermissionTo(CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE))->toBeTrue()
            ->and(app(CapabilityAuthorizer::class)->allows($freshActor, CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE))->toBeTrue()
            ->and(app(CapabilityAuthorizer::class)->allows($freshActor, CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW))->toBeFalse();
    });
    expect($captured['http_status'])->toBe(403)
        ->and($captured['http_body'])->not->toHaveKey('model')
        ->and($captured['http_body'])->not->toHaveKey('index')
        ->and($captured['adapter_entries'])->toHaveCount(1)
        ->and($captured['adapter_entries'][0]['request_id'])->toBeString()
        ->and($captured['adapter_entries'][0]['body_sha256'])->toMatch('/^[a-f0-9]{64}$/')
        ->and(DB::table('admission_attempts')->where('id', $attempt->id)->first())->toEqual($beforeAttempt)
        ->and(DB::table('admission_attempts')->count())->toBe($beforeAttempts)
        ->and(DB::table('assessment_result_sets')->count())->toBe($beforeResults);

    app(GrantTestAdministratorCapabilities::class)->handle($guidance, $actor->fresh());
    $revokedFirst = cmiRaceFinishWorker(cmiRaceStartWorker([
        'operation' => 'revoke', 'actor_id' => (int) $guidance->id,
        'target_id' => (int) $actor->id, 'application_name' => 'cmi_revoke_first_'.bin2hex(random_bytes(5)),
    ]));
    expect($revokedFirst['outcome'])->toBe('revoked');
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $denied = cmiRaceFinishWorker(cmiRaceStartWorker([
        'operation' => 'evaluate', 'actor_id' => (int) $actor->id,
        'attempt_id' => (int) $attempt->id, 'program_id' => (int) $program->id,
        'draft_revision_identity' => $sourceIdentity,
        'idempotency_key' => (string) Str::uuid(),
        'context_digest' => $contextDigestBeforeRevocation,
        'application_name' => 'cmi_command_none_'.bin2hex(random_bytes(5)), 'hold_barrier' => null,
    ]));
    expect($denied['http_status'])->toBe(403)
        ->and($denied['adapter_entries'])->toBe([])
        ->and(DB::table('admission_attempts')->where('id', $attempt->id)->first())->toEqual($beforeAttempt);
});

test('PostgreSQL CMI command rejects a saved applicant education identity changed during inference and replays its original receipt', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    ['institution' => $institution, 'cycle' => $cycle, 'guidance' => $guidance, 'program' => $program,
        'attempt' => $attempt, 'actor' => $actor, 'sourceIdentity' => $sourceIdentity] = cmiRaceFixture();
    $sourceRevision = AdmissionBenchmarkRevision::query()
        ->where('revision_identity', $sourceIdentity)
        ->firstOrFail();
    $manifest = app(EducationIntakeChoiceManifest::class)->shs();
    $alternateProposal = [
        'pathway' => 'new', 'source_namespace' => $manifest['source_namespace'],
        'source_key' => $manifest['values']['HUMSS'], 'category' => 'good', 'status' => 'unreviewed',
        'rationale' => 'Software-only concurrency fixture; not an academic relationship judgment.',
        'sources' => [], 'assumptions' => ['Fictional test data only.'],
    ];
    $alternate = cmiRacePinnedRelationshipSource($institution, $alternateProposal);
    if ($alternate === null) {
        throw new RuntimeException('The fixed HUMSS source is required for the identity-race fixture.');
    }
    if (! $alternate['entry']->is_active) {
        $admin = User::query()->where('email', config('seed.admin.email'))->firstOrFail();
        app(SetEducationCatalogLifecycle::class)->handle(
            $admin,
            $institution,
            'strands',
            [(int) $alternate['entry']->getKey()],
            [(int) $alternate['entry']->getKey() => (int) $alternate['entry']->version],
            true,
            (string) Str::uuid(),
        );
        $alternate['entry']->refresh();
    }
    if (! $alternate['entry']->is_active) {
        throw new RuntimeException('The normal source-lifecycle command did not activate the replacement strand.');
    }
    $content = $sourceRevision->content;
    $content['education_relationship_proposals'][] = $alternateProposal;
    $prepared = app(SaveBenchmarkSuccessorDraft::class)->handle(
        $guidance, $program, $cycle, $content, (int) $sourceRevision->version,
        'Prepare the exact fictional HUMSS pair before beginning the identity race.',
        (string) Str::uuid(), [], [],
        [[...$alternate['selection'], 'expected_entry_version' => (int) $alternate['entry']->version]],
    );
    $sourceIdentity = (string) $prepared->revision_identity;
    $evaluationInput = [
        'operation' => 'evaluate',
        'actor_id' => (int) $actor->id,
        'attempt_id' => (int) $attempt->id,
        'program_id' => (int) $program->id,
        'draft_revision_identity' => $sourceIdentity,
        'idempotency_key' => (string) Str::uuid(),
    ];
    $beforeScoreProjection = app(ConsultationScoreProjection::class)->forAttempt($attempt);
    $beforeResultCount = DB::table('assessment_result_sets')->count();
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();

    $captured = cmiRaceRunPausedEvaluation($evaluationInput, function () use ($attempt, $registrar, $alternate): void {
        $currentAttempt = $attempt->fresh();
        $amended = app(AuthorizeAcceptedAdmissionAmendment::class)->handle(
            $currentAttempt,
            $registrar,
            (int) $currentAttempt->version,
            'Synthetic concurrency test: change the saved listed identity without an academic eligibility conclusion.',
            [
                'strand' => 'HUMSS',
                'education_catalog_entry_id' => (int) $alternate['entry']->getKey(),
                'education_catalog_entry_version' => (int) $alternate['entry']->version,
                'education_catalog_choice' => 'listed',
            ],
        );

        expect($amended->status)->toBe(AdmissionAttempt::STATUS_ACCEPTED)
            ->and((int) $amended->education_catalog_entry_id)->toBe((int) $alternate['entry']->getKey())
            ->and((int) $amended->education_catalog_entry_version)->toBe((int) $alternate['entry']->version)
            ->and($amended->education_catalog_choice)->toBe('listed')
            ->and($amended->strand)->toBe('HUMSS')
            ->and((int) ($amended->education_catalog_snapshot['id'] ?? 0))->toBe((int) $alternate['entry']->getKey());
    });

    $amendedAttempt = $attempt->fresh();
    expect($amendedAttempt->status)->toBe(AdmissionAttempt::STATUS_ACCEPTED)
        ->and((int) $amendedAttempt->education_catalog_entry_id)->toBe((int) $alternate['entry']->getKey())
        ->and((int) $amendedAttempt->education_catalog_entry_version)->toBe((int) $alternate['entry']->version)
        ->and($amendedAttempt->education_catalog_choice)->toBe('listed')
        ->and(app(ConsultationScoreProjection::class)->forAttempt($amendedAttempt))->toBe($beforeScoreProjection)
        ->and(DB::table('assessment_result_sets')->count())->toBe($beforeResultCount);

    cmiRaceAssertConflictReplay($evaluationInput, $captured, 'synthetic_evidence_changed');
});

test('PostgreSQL CMI command rejects a saved benchmark relationship revision changed during inference and replays its original receipt', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    ['institution' => $institution, 'cycle' => $cycle, 'guidance' => $guidance,
        'program' => $program, 'attempt' => $attempt, 'actor' => $actor, 'sourceIdentity' => $sourceIdentity] = cmiRaceFixture();
    $sourceRevision = AdmissionBenchmarkRevision::query()
        ->where('revision_identity', $sourceIdentity)
        ->firstOrFail();
    $educationSnapshot = $attempt->education_catalog_snapshot;
    $relationshipIndex = null;
    $relationship = null;
    foreach ($sourceRevision->content['education_relationship_proposals'] ?? [] as $index => $proposal) {
        if (is_array($proposal)
            && ($proposal['pathway'] ?? null) === $attempt->applicant_type
            && ($proposal['source_namespace'] ?? null) === ($educationSnapshot['source'] ?? 'education-catalog-entry')
            && ($proposal['source_key'] ?? null) === ($educationSnapshot['source_key'] ?? (string) $attempt->education_catalog_entry_id)) {
            $relationshipIndex = $index;
            $relationship = $proposal;

            break;
        }
    }
    if (! is_int($relationshipIndex) || ! is_array($relationship)
        || ! in_array($relationship['category'] ?? null, CmiDefinition::CATEGORIES, true)) {
        throw new RuntimeException('The CMI race fixture requires its selected listed identity to have an explicit current relationship.');
    }
    $pinnedSource = cmiRacePinnedRelationshipSource($institution, $relationship);
    if ($pinnedSource === null || ! $pinnedSource['entry']->is_active
        || (int) $pinnedSource['entry']->getKey() !== (int) $attempt->education_catalog_entry_id
        || (int) $pinnedSource['entry']->version !== (int) $attempt->education_catalog_entry_version) {
        throw new RuntimeException('The CMI race fixture requires a fresh exact catalog relationship pin for the selected applicant identity.');
    }

    $updatedRationale = 'Synthetic PostgreSQL race test edit only; no academic relationship review or eligibility conclusion.';
    $updatedContent = $sourceRevision->content;
    $updatedContent['education_relationship_proposals'][$relationshipIndex]['rationale'] = $updatedRationale;
    $saveIdempotencyKey = (string) Str::uuid();
    $evaluationInput = [
        'operation' => 'evaluate',
        'actor_id' => (int) $actor->id,
        'attempt_id' => (int) $attempt->id,
        'program_id' => (int) $program->id,
        'draft_revision_identity' => $sourceIdentity,
        'idempotency_key' => (string) Str::uuid(),
    ];
    $beforeAttempt = DB::table('admission_attempts')->where('id', $attempt->id)->first();
    $beforeScoreProjection = app(ConsultationScoreProjection::class)->forAttempt($attempt);
    $beforeResultCount = DB::table('assessment_result_sets')->count();
    $savedRevision = null;

    $captured = cmiRaceRunPausedEvaluation($evaluationInput, function () use (
        &$savedRevision,
        $guidance,
        $program,
        $cycle,
        $sourceRevision,
        $updatedContent,
        $updatedRationale,
        $saveIdempotencyKey,
        $pinnedSource,
        $relationshipIndex,
    ): void {
        $savedRevision = app(SaveBenchmarkSuccessorDraft::class)->handle(
            $guidance,
            $program,
            $cycle,
            $updatedContent,
            (int) $sourceRevision->version,
            'Synthetic concurrency test: save a non-evaluative relationship rationale edit.',
            $saveIdempotencyKey,
            [],
            [],
            [$pinnedSource['selection']],
        );

        expect($savedRevision->revision_identity)->not->toBe($sourceRevision->revision_identity)
            ->and($savedRevision->version)->toBe($sourceRevision->version + 1)
            ->and($savedRevision->content['education_relationship_proposals'][$relationshipIndex]['rationale'])->toBe($updatedRationale);
    });

    expect($savedRevision)->toBeInstanceOf(AdmissionBenchmarkRevision::class)
        ->and(DB::table('admission_attempts')->where('id', $attempt->id)->first())->toEqual($beforeAttempt)
        ->and(app(ConsultationScoreProjection::class)->forAttempt($attempt))->toBe($beforeScoreProjection)
        ->and(DB::table('assessment_result_sets')->count())->toBe($beforeResultCount);

    cmiRaceAssertConflictReplay($evaluationInput, $captured, 'synthetic_dataset_changed');
});
test('PostgreSQL batch education completion applies only reviewed additive rows, preserves current authorship and resumes safely', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    ['institution' => $institution, 'cycle' => $cycle, 'guidance' => $actor] = cmiRaceFixture();
    $database = (string) config('database.connections.pgsql.database');
    $host = (string) config('database.connections.pgsql.host');
    $port = (string) config('database.connections.pgsql.port');
    $username = (string) config('database.connections.pgsql.username');
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $admin->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, 'web'));
    foreach ([
        'EDUCATION_CATALOG_SOURCE_PACKAGE_ENABLED' => 'true',
        'EDUCATION_CATALOG_SOURCE_PACKAGE_DATABASE' => $database,
        'EDUCATION_CATALOG_SOURCE_PACKAGE_HOST' => $host,
        'EDUCATION_CATALOG_SOURCE_PACKAGE_PORT' => $port,
        'EDUCATION_CATALOG_SOURCE_PACKAGE_USER' => $username,
    ] as $name => $value) {
        putenv($name.'='.$value);
    }
    $sourcePackage = app(EducationCatalogSourcePackage::class)->loadAndValidate();
    $importExit = Artisan::call('education-catalog:source-package', [
        '--apply' => true, '--actor' => $admin->email, '--confirm' => $sourcePackage['package_hash'], '--json' => true,
    ]);
    $importReport = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
    expect($importExit)->toBe(0)->and($importReport['created_count'])->toBe(550);

    foreach ([
        'NEXIAM_CMI_RELATIONSHIP_COMPLETION' => '1',
        'NEXIAM_CMI_RELATIONSHIP_DATABASE' => $database,
        'NEXIAM_CMI_RELATIONSHIP_HOST' => $host,
        'NEXIAM_CMI_RELATIONSHIP_PORT' => $port,
        'NEXIAM_CMI_RELATIONSHIP_USER' => $username,
    ] as $name => $value) {
        putenv($name.'='.$value);
    }

    $programs = Program::query()->where('institution_id', $institution->id)
        ->where('is_active', true)->where('is_admission_offered', true)->orderBy('id')->get();
    expect($programs)->toHaveCount(13);
    $save = app(SaveBenchmarkSuccessorDraft::class);
    $defaults = app(UnreviewedCmiDefaults::class);
    $baseline = [];
    $expectedAdded = [];
    $preservedUnknown = [];
    $preservedStaffCategory = [];
    foreach ($programs as $program) {
        $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)
            ->where('program_id', $program->id)->where('academic_cycle_id', $cycle->id)->firstOrFail();
        $source = AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)
            ->where('version', $draft->current_version)->firstOrFail();
        $content = (array) $source->content;
        $canonical = $defaults->forProgram((string) $program->code)['education_relationship_proposals'];
        $stemIndex = null;
        foreach ($content['education_relationship_proposals'] as $index => $row) {
            if ($row['pathway'] === 'new' && $row['source_key'] === 'legacy-strand-stem') {
                $stemIndex = $index;
                break;
            }
        }
        if (in_array($program->code, ['BPEd', 'BSIT'], true) && $stemIndex === null) {
            throw new RuntimeException("{$program->code} default STEM proposal is required for the completion proof.");
        }

        if ($program->code === 'BPEd') {
            $unknownIndex = null;
            foreach ($content['education_relationship_proposals'] as $index => $row) {
                if ($row['pathway'] === 'new' && $row['source_key'] === 'legacy-track-sports') {
                    $unknownIndex = $index;
                    break;
                }
            }
            if ($unknownIndex === null) {
                throw new RuntimeException('BPEd needs a separate proposal row for explicit-Unknown preservation.');
            }
            $content['education_relationship_proposals'][$unknownIndex]['category'] = null;
            $content['education_relationship_proposals'][$unknownIndex]['rationale'] = 'Staff-owned explicit Unknown retained by the batch operator.';
            $preservedUnknown['BPEd'] = $content['education_relationship_proposals'][$unknownIndex];
        } elseif ($program->code === 'BSIT') {
            $staffIndex = null;
            foreach ($content['education_relationship_proposals'] as $index => $row) {
                if ($index !== $stemIndex && $row['category'] !== null) {
                    $staffIndex = $index;
                    break;
                }
            }
            if ($staffIndex === null) {
                throw new RuntimeException('BSIT needs a separate proposal row for staff-category preservation.');
            }
            $content['education_relationship_proposals'][$staffIndex]['category'] = 'less';
            $content['education_relationship_proposals'][$staffIndex]['rationale'] = 'Staff-owned category and rationale retained by the batch operator.';
            $preservedStaffCategory['BSIT'] = $content['education_relationship_proposals'][$staffIndex];
        }

        $removeIndex = $stemIndex;
        if (! in_array($program->code, ['BPEd', 'BSIT'], true)) {
            $removeIndex = null;
            foreach ($content['education_relationship_proposals'] as $index => $row) {
                if ($row['category'] !== null) {
                    $removeIndex = $index;
                    break;
                }
            }
        }
        if ($removeIndex === null) {
            throw new RuntimeException("{$program->code} has no supported relationship row to omit in the completion proof.");
        }
        $removed = $content['education_relationship_proposals'][$removeIndex];
        $expectedAdded[$program->code] = collect($canonical)->first(
            fn (array $row): bool => $row['pathway'] === $removed['pathway']
                && $row['source_namespace'] === $removed['source_namespace']
                && $row['source_key'] === $removed['source_key'],
        );
        if (! is_array($expectedAdded[$program->code])) {
            throw new RuntimeException("{$program->code} missing exact canonical proposal for its omitted relationship row.");
        }
        array_splice($content['education_relationship_proposals'], $removeIndex, 1);
        $saved = $save->handle(
            $actor, $program, $cycle, $content, (int) $source->version,
            'PostgreSQL completion regression fixture staff source.', 'completion-fixture-'.$program->code,
        );
        $baseline[$program->code] = $saved->content;
    }

    $commandOptions = ['--actor' => (int) $actor->id];
    $previewExit = Artisan::call('benchmarks:complete-education-set', $commandOptions);
    $previewBytes = Artisan::output();
    $review = json_decode($previewBytes, true, 512, JSON_THROW_ON_ERROR);
    expect($previewExit)->toBe(0);
    expect($review['target']['resolved_database'])->toBe($database)
        ->and($review['programs'])->toHaveCount(13)
        ->and($review['programs']['BPEd']['coverage']['source']['shs_identities'])->toBe(14)
        ->and($review['programs']['BPEd']['coverage']['source']['approved_bachelor_references'])->toBe(550)
        ->and($review['programs']['BPEd']['coverage']['rows'])->toHaveCount(564)
        ->and(collect($review['programs']['BPEd']['added'])->contains(
            fn (array $row): bool => $row['pathway'] === 'new' && $row['source_key'] === 'legacy-strand-stem',
        ))->toBeTrue()
        ->and(collect($review['programs']['BSIT']['added'])->contains(
            fn (array $row): bool => $row['pathway'] === 'new' && $row['source_key'] === 'legacy-strand-stem',
        ))->toBeTrue()
        ->and(collect($review['programs']['BPEd']['coverage']['rows'])->first(
            fn (array $row): bool => $row['source_key'] === $preservedUnknown['BPEd']['source_key'],
        )['state'])->toBe('unknown')
        ->and(collect($review['programs']['BPEd']['coverage']['rows'])->first(
            fn (array $row): bool => $row['source_key'] === 'legacy-strand-stem',
        )['state'])->toBe('unassigned');

    $reviewPath = tempnam(sys_get_temp_dir(), 'nexiam-education-review-');
    if ($reviewPath === false) {
        throw new RuntimeException('Could not allocate a completion review file.');
    }
    $encode = static fn (array $document): string => json_encode(
        $document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
    )."\n";
    $invokeApply = static function (array $document, string $path) use ($actor, $encode): array {
        $bytes = $encode($document);
        file_put_contents($path, $bytes);
        $exit = Artisan::call('benchmarks:complete-education-set', [
            '--actor' => (int) $actor->id,
            '--review' => $path,
            '--review-sha256' => hash('sha256', $bytes),
            '--apply' => true,
            '--confirm' => 'apply-reviewed-education-relationship-completion',
        ]);

        return [$exit, Artisan::output()];
    };

    try {
        $alteredTarget = $review;
        unset($alteredTarget['review_sha256']);
        $alteredTarget['target']['database'] .= '-copied';
        $alteredTarget['review_sha256'] = hash('sha256', $encode($alteredTarget));
        $beforeAlteredTarget = AdmissionBenchmarkRevision::query()->count();
        [$alteredExit] = $invokeApply($alteredTarget, $reviewPath);
        expect($alteredExit)->toBe(1)
            ->and(AdmissionBenchmarkRevision::query()->count())->toBe($beforeAlteredTarget);

        $lateProgram = $programs->last();
        $lateDraft = AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)
            ->where('program_id', $lateProgram->id)->where('academic_cycle_id', $cycle->id)->firstOrFail();
        $lateSource = AdmissionBenchmarkRevision::query()->where('draft_id', $lateDraft->id)
            ->where('version', $lateDraft->current_version)->firstOrFail();
        $lateContent = (array) $lateSource->content;
        $lateContent['draft_proposal']['rationale'] .= ' Concurrent staff edit after review.';
        $lateSaved = $save->handle(
            $actor, $lateProgram, $cycle, $lateContent, (int) $lateSource->version,
            'PostgreSQL completion stale-source fixture edit.', 'completion-stale-last-program',
        );
        $baseline[$lateProgram->code] = $lateSaved->content;
        $beforeStaleApply = AdmissionBenchmarkRevision::query()->count();
        [$staleExit] = $invokeApply($review, $reviewPath);
        expect($staleExit)->toBe(1)
            ->and(AdmissionBenchmarkRevision::query()->count())->toBe($beforeStaleApply);

        $freshPreviewExit = Artisan::call('benchmarks:complete-education-set', $commandOptions);
        $freshReview = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
        expect($freshPreviewExit)->toBe(0);
        $historyBefore = AdmissionBenchmarkRevision::query()->orderBy('id')
            ->get(['id', 'revision_identity', 'content_sha256', 'predecessor_sha256'])
            ->map(static fn (AdmissionBenchmarkRevision $revision): array => $revision->only([
                'id', 'revision_identity', 'content_sha256', 'predecessor_sha256',
            ]))->all();
        $beforeBatch = AdmissionBenchmarkRevision::query()->count();
        $activationCount = DB::table('admission_benchmark_activations')->count();
        [$applyExit, $applyOutput] = $invokeApply($freshReview, $reviewPath);
        expect($applyExit)->toBe(0)
            ->and(AdmissionBenchmarkRevision::query()->count())->toBe($beforeBatch + 13)
            ->and(DB::table('admission_benchmark_activations')->count())->toBe($activationCount);
        $historyAfter = AdmissionBenchmarkRevision::query()->whereIn('id', array_column($historyBefore, 'id'))
            ->orderBy('id')->get(['id', 'revision_identity', 'content_sha256', 'predecessor_sha256'])
            ->map(static fn (AdmissionBenchmarkRevision $revision): array => $revision->only([
                'id', 'revision_identity', 'content_sha256', 'predecessor_sha256',
            ]))->all();
        expect($historyAfter)->toBe($historyBefore);

        foreach ($programs as $program) {
            $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)
                ->where('program_id', $program->id)->where('academic_cycle_id', $cycle->id)->firstOrFail();
            $revision = AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)
                ->where('version', $draft->current_version)->firstOrFail();
            expect(array_diff_key((array) $revision->content, ['education_relationship_proposals' => true]))
                ->toBe(array_diff_key($baseline[$program->code], ['education_relationship_proposals' => true]));
            $proposals = collect($revision->content['education_relationship_proposals']);
            expect($proposals->firstWhere('source_key', $expectedAdded[$program->code]['source_key']))
                ->toEqual($expectedAdded[$program->code]);
            if ($program->code === 'BPEd') {
                expect($proposals->firstWhere('source_key', $preservedUnknown['BPEd']['source_key']))
                    ->toBe($preservedUnknown['BPEd']);
            } elseif ($program->code === 'BSIT') {
                expect($proposals->firstWhere('source_key', $preservedStaffCategory['BSIT']['source_key']))
                    ->toBe($preservedStaffCategory['BSIT']);
            }
        }

        $revisionCount = AdmissionBenchmarkRevision::query()->count();
        [$repeatExit, $repeatOutput] = $invokeApply($freshReview, $reviewPath);
        expect($repeatExit)->toBe(0)
            ->and(AdmissionBenchmarkRevision::query()->count())->toBe($revisionCount);
        $repeated = json_decode($repeatOutput, true, 512, JSON_THROW_ON_ERROR);
        expect(collect($repeated['results'])->every(fn (array $result): bool => $result['state'] === 'already_complete'))->toBeTrue();
    } finally {
        @unlink($reviewPath);
    }
});

test('PostgreSQL comparison reads overlap without inference and still block authority revocation', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    ['institution' => $institution, 'guidance' => $guidance, 'program' => $program,
        'attempt' => $attempt, 'actor' => $actor] = cmiRaceFixture();
    $commandsBefore = Operation::query()->where('type', CmiEvaluationCommandStore::TYPE)->count();
    $parentPid = (int) DB::scalar('select pg_backend_pid()');
    $barrier = random_int(1_000_000_000, 2_000_000_000);
    DB::select('select pg_advisory_lock(?)', [$barrier]);
    $readName = 'cmi_shared_read_'.bin2hex(random_bytes(5));
    $reader = null;
    $revoker = null;
    $readInput = [
        'operation' => 'comparison', 'actor_id' => (int) $actor->id,
        'attempt_id' => (int) $attempt->id, 'program_id' => (int) $program->id,
    ];
    try {
        $reader = cmiRaceStartWorker([
            ...$readInput, 'application_name' => $readName, 'comparison_barrier' => $barrier,
        ]);
        $heldRead = cmiRaceAwaitBlockedRequest($readName, $parentPid);
        $second = cmiRaceFinishWorker(cmiRaceStartWorker([
            ...$readInput, 'actor_id' => (int) $guidance->id,
            'application_name' => 'cmi_parallel_read_'.bin2hex(random_bytes(5)),
        ]));
        expect($second['http_status'])->toBe(200)
            ->and($second['http_body']['program']['id'])->toBe((int) $program->id)
            ->and($second['http_body']['readiness']['ready'])->toBeTrue()
            ->and($second['adapter_entries'])->toBe([])
            ->and(Operation::query()->where('type', CmiEvaluationCommandStore::TYPE)->count())->toBe($commandsBefore);

        $revokeName = 'cmi_shared_read_revoke_'.bin2hex(random_bytes(5));
        $revoker = cmiRaceStartWorker([
            'operation' => 'revoke', 'actor_id' => (int) $guidance->id,
            'target_id' => (int) $actor->id, 'application_name' => $revokeName,
        ]);
        $blockedRevoke = cmiRaceAwaitBlockedRequest($revokeName, (int) $heldRead['pid']);
        expect($blockedRevoke['wait_event_type'])->toBe('Lock');
    } catch (Throwable $exception) {
        foreach ([$reader, $revoker] as $worker) {
            if ($worker instanceof Process && $worker->isRunning()) {
                $worker->stop(1);
            }
        }
        throw $exception;
    } finally {
        DB::select('select pg_advisory_unlock(?)', [$barrier]);
    }
    try {
        $first = cmiRaceFinishWorker($reader);
        $revoked = cmiRaceFinishWorker($revoker);
        if ($first['http_status'] === 200) {
            expect($first['http_body']['program']['id'])->toBe((int) $program->id)
                ->and($first['http_body']['readiness']['ready'])->toBeTrue();
        } else {
            expect($first['http_status'])->toBe(403)
                ->and(array_key_exists('comparisons', $first['http_body']))->toBeFalse();
        }
        expect($first['adapter_entries'])->toBe([])
            ->and($revoked['outcome'])->toBe('revoked')
            ->and(app(CapabilityAuthorizer::class)->decideFresh($actor, CapabilityCatalog::ADMISSION_BENCHMARK_PREVIEW, [
                'institution_id' => (int) $institution->id, 'office' => 'guidance',
            ])->allowed)->toBeFalse()
            ->and(Operation::query()->where('type', CmiEvaluationCommandStore::TYPE)->count())->toBe($commandsBefore);
    } finally {
        foreach ([$reader, $revoker] as $worker) {
            if ($worker instanceof Process && $worker->isRunning()) {
                $worker->stop(1);
            }
        }
    }
});
test('PostgreSQL two-staff Release Day submissions create one durable pair claim and one post-commit job', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    ['cycle' => $cycle, 'program' => $program, 'attempt' => $attempt, 'actor' => $actor] = cmiRaceFixture();
    $coworker = cmiRaceCreateCoworker($actor);
    ['session' => $session] = cmiRaceCreateReleaseDaySession($attempt);
    $firstPreview = cmiRacePreviewPair($actor, $session, $attempt, $program);
    $secondPreview = cmiRacePreviewPair($coworker, $session, $attempt, $program);
    $jobsBefore = (int) DB::table('jobs')->where('queue', 'cmi-preparation')->count();
    $parentPid = (int) DB::scalar('select pg_backend_pid()');
    $barrier = random_int(1_000_000_000, 2_000_000_000);
    $firstName = 'cmi_batch_claim_a_'.bin2hex(random_bytes(5));
    $secondName = 'cmi_batch_claim_b_'.bin2hex(random_bytes(5));
    $firstWorker = null;
    $secondWorker = null;
    DB::select('select pg_advisory_lock(?)', [$barrier]);
    try {
        $firstWorker = cmiRaceStartWorker([
            'operation' => 'prepare',
            'actor_id' => (int) $actor->getKey(),
            'session_id' => (int) $session->getKey(),
            'preview_token' => $firstPreview['preview_token'],
            'pairs' => [$firstPreview['pair']],
            'application_name' => $firstName,
            'start_barrier' => $barrier,
        ]);
        $firstBlocked = cmiRaceAwaitBlockedRequest($firstName, $parentPid);
        $secondWorker = cmiRaceStartWorker([
            'operation' => 'prepare',
            'actor_id' => (int) $coworker->getKey(),
            'session_id' => (int) $session->getKey(),
            'preview_token' => $secondPreview['preview_token'],
            'pairs' => [$secondPreview['pair']],
            'application_name' => $secondName,
            'start_barrier' => $barrier,
        ]);
        $secondBlocked = cmiRaceAwaitBlockedRequest($secondName, $parentPid);
        expect($firstBlocked['wait_event_type'])->toBe('Lock')
            ->and($secondBlocked['wait_event_type'])->toBe('Lock');
    } catch (Throwable $exception) {
        foreach ([$firstWorker, $secondWorker] as $worker) {
            if ($worker instanceof Process && $worker->isRunning()) {
                $worker->stop(1);
            }
        }
        throw $exception;
    } finally {
        DB::select('select pg_advisory_unlock(?)', [$barrier]);
    }

    $firstResult = cmiRaceFinishWorker($firstWorker);
    $secondResult = cmiRaceFinishWorker($secondWorker);
    $firstPairState = $firstResult['result']['pairs'][0]['state'];
    $secondPairState = $secondResult['result']['pairs'][0]['state'];
    $claimingActorId = $firstPairState === 'claimed'
        ? (int) $actor->getKey()
        : (int) $coworker->getKey();
    $work = CmiPairWork::query()
        ->forContext((int) $attempt->institution_id, (int) $attempt->getKey(), (int) $program->getKey(), $firstPreview['pair']['context_digest'])
        ->firstOrFail();

    expect([$firstPairState, $secondPairState])->toContain('claimed')
        ->and([$firstPairState, $secondPairState])->toContain('joined')
        ->and($firstResult['result']['claimed_count'] + $secondResult['result']['claimed_count'])->toBe(1)
        ->and((int) $work->actor_id)->toBe($claimingActorId)
        ->and((int) $work->consultation_session_id)->toBe((int) $session->getKey())
        ->and($work->state)->toBe(CmiPairWork::STATE_QUEUED)
        ->and((int) DB::table('jobs')->where('queue', 'cmi-preparation')->count())->toBe($jobsBefore + 1)
        ->and(Operation::query()->where('type', CmiEvaluationCommandStore::TYPE)
            ->where('payload->scope->attempt_id', (int) $attempt->getKey())
            ->where('payload->scope->program_id', (int) $program->getKey())
            ->count())->toBe(0);
});

test('PostgreSQL batch preparation joins an in-flight individual Evaluate claim without rebinding its actor', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    ['program' => $program, 'attempt' => $attempt, 'actor' => $actor, 'sourceIdentity' => $sourceIdentity] = cmiRaceFixture();
    $coworker = cmiRaceCreateCoworker($actor);
    ['session' => $session] = cmiRaceCreateReleaseDaySession($attempt);
    $preview = cmiRacePreviewPair($coworker, $session, $attempt, $program);
    $evaluationInput = [
        'operation' => 'evaluate',
        'actor_id' => (int) $actor->getKey(),
        'attempt_id' => (int) $attempt->getKey(),
        'program_id' => (int) $program->getKey(),
        'draft_revision_identity' => $sourceIdentity,
        'idempotency_key' => (string) Str::uuid(),
        'context_digest' => $preview['pair']['context_digest'],
    ];
    $jobsBefore = (int) DB::table('jobs')->where('queue', 'cmi-preparation')->count();
    $individualResult = cmiRaceRunPausedEvaluation($evaluationInput, function () use (
        $coworker,
        $session,
        $preview,
        $jobsBefore,
    ): void {
        $batchJoin = cmiRaceFinishWorker(cmiRaceStartWorker([
            'operation' => 'prepare',
            'actor_id' => (int) $coworker->getKey(),
            'session_id' => (int) $session->getKey(),
            'preview_token' => $preview['preview_token'],
            'pairs' => [$preview['pair']],
            'application_name' => 'cmi_batch_join_'.bin2hex(random_bytes(5)),
        ]));
        expect($batchJoin['outcome'])->toBe('prepared')
            ->and($batchJoin['result']['claimed_count'])->toBe(0)
            ->and($batchJoin['result']['pairs'][0]['state'])->toBe('joined')
            ->and((int) DB::table('jobs')->where('queue', 'cmi-preparation')->count())->toBe($jobsBefore);
    });
    $receipt = cmiRaceStoredOperation($evaluationInput['idempotency_key']);
    $work = CmiPairWork::query()
        ->forContext((int) $attempt->institution_id, (int) $attempt->getKey(), (int) $program->getKey(), $preview['pair']['context_digest'])
        ->firstOrFail();

    expect($individualResult['http_status'])->toBe(200)
        ->and($individualResult['adapter_entries'])->toHaveCount(1)
        ->and($receipt->status)->toBe(Operation::STATUS_SUCCEEDED)
        ->and((int) $receipt->payload['scope']['actor_id'])->toBe((int) $actor->getKey())
        ->and((int) $work->actor_id)->toBe((int) $actor->getKey())
        ->and($work->consultation_session_id)->toBeNull()
        ->and($work->consultation_assignment_id)->toBeNull()
        ->and($work->state)->toBe(CmiPairWork::STATE_SUCCEEDED)
        ->and((int) DB::table('jobs')->where('queue', 'cmi-preparation')->count())->toBe($jobsBefore);
});

test('PostgreSQL two-staff individual Evaluate calls share the active pair claim without exposing its receipt key', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    ['program' => $program, 'attempt' => $attempt, 'actor' => $actor, 'sourceIdentity' => $sourceIdentity] = cmiRaceFixture();
    $coworker = cmiRaceCreateCoworker($actor);
    $contextDigest = cmiRaceCurrentContextDigest([
        'actor_id' => (int) $actor->getKey(),
        'attempt_id' => (int) $attempt->getKey(),
        'program_id' => (int) $program->getKey(),
        'draft_revision_identity' => $sourceIdentity,
    ]);
    $firstKey = (string) Str::uuid();
    $secondKey = (string) Str::uuid();
    $secondResponse = null;
    $firstResponse = cmiRaceRunPausedEvaluation([
        'operation' => 'evaluate',
        'actor_id' => (int) $actor->getKey(),
        'attempt_id' => (int) $attempt->getKey(),
        'program_id' => (int) $program->getKey(),
        'draft_revision_identity' => $sourceIdentity,
        'idempotency_key' => $firstKey,
        'context_digest' => $contextDigest,
    ], function () use ($coworker, $attempt, $program, $sourceIdentity, $contextDigest, $secondKey, &$secondResponse): void {
        $secondResponse = cmiRaceFinishWorker(cmiRaceStartWorker([
            'operation' => 'evaluate',
            'actor_id' => (int) $coworker->getKey(),
            'attempt_id' => (int) $attempt->getKey(),
            'program_id' => (int) $program->getKey(),
            'draft_revision_identity' => $sourceIdentity,
            'idempotency_key' => $secondKey,
            'context_digest' => $contextDigest,
            'application_name' => 'cmi_second_staff_join_'.bin2hex(random_bytes(5)),
            'hold_barrier' => null,
        ]));
    });
    $firstReceipt = cmiRaceStoredOperation($firstKey);
    $work = CmiPairWork::query()
        ->forContext((int) $attempt->institution_id, (int) $attempt->getKey(), (int) $program->getKey(), $contextDigest)
        ->firstOrFail();

    expect($firstResponse['http_status'])->toBe(200)
        ->and($firstResponse['adapter_entries'])->toHaveCount(1)
        ->and($secondResponse['http_status'])->toBe(200)
        ->and($secondResponse['adapter_entries'])->toBe([])
        ->and($secondResponse['http_body']['command']['status'])->toBe('pending')
        ->and($secondResponse['http_body']['command']['idempotency_key'])->toBe($secondKey)
        ->and($secondResponse['http_body']['command']['shared_claim'])->toBeTrue()
        ->and(array_key_exists('command_url_template', $secondResponse['http_body']))->toBeFalse()
        ->and($firstReceipt->status)->toBe(Operation::STATUS_SUCCEEDED)
        ->and((int) $firstReceipt->payload['scope']['actor_id'])->toBe((int) $actor->getKey())
        ->and((int) $work->actor_id)->toBe((int) $actor->getKey())
        ->and($work->state)->toBe(CmiPairWork::STATE_SUCCEEDED)
        ->and(Operation::query()->where('idempotency_key', app(CmiEvaluationCommandStore::class)->operationKey($secondKey))->exists())->toBeFalse();
});
test('PostgreSQL batch claim requests from two staff serialize to one owner and one queued inference job', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    ['cycle' => $cycle, 'program' => $program, 'attempt' => $attempt, 'actor' => $actor] = cmiRaceFixture();
    $coworker = cmiRaceCreateCoworker($actor);
    ['session' => $session] = cmiRaceCreateReleaseDaySession($attempt);
    $firstPreview = cmiRacePreviewPair($actor, $session, $attempt, $program);
    $secondPreview = cmiRacePreviewPair($coworker, $session, $attempt, $program);
    $jobsBefore = (int) DB::table('jobs')->where('queue', 'cmi-preparation')->count();
    $parentPid = (int) DB::scalar('select pg_backend_pid()');
    $barrier = random_int(1_000_000_000, 2_000_000_000);
    $firstName = 'cmi_batch_claim_a_'.bin2hex(random_bytes(5));
    $secondName = 'cmi_batch_claim_b_'.bin2hex(random_bytes(5));
    $firstWorker = null;
    $secondWorker = null;
    DB::select('select pg_advisory_lock(?)', [$barrier]);
    try {
        $firstWorker = cmiRaceStartWorker([
            'operation' => 'prepare',
            'actor_id' => (int) $actor->getKey(),
            'session_id' => (int) $session->getKey(),
            'preview_token' => $firstPreview['preview_token'],
            'pairs' => [$firstPreview['pair']],
            'application_name' => $firstName,
            'start_barrier' => $barrier,
        ]);
        $firstBlocked = cmiRaceAwaitBlockedRequest($firstName, $parentPid);
        $secondWorker = cmiRaceStartWorker([
            'operation' => 'prepare',
            'actor_id' => (int) $coworker->getKey(),
            'session_id' => (int) $session->getKey(),
            'preview_token' => $secondPreview['preview_token'],
            'pairs' => [$secondPreview['pair']],
            'application_name' => $secondName,
            'start_barrier' => $barrier,
        ]);
        $secondBlocked = cmiRaceAwaitBlockedRequest($secondName, $parentPid);
        expect($firstBlocked['wait_event_type'])->toBe('Lock')
            ->and($secondBlocked['wait_event_type'])->toBe('Lock');
    } catch (Throwable $exception) {
        foreach ([$firstWorker, $secondWorker] as $worker) {
            if ($worker instanceof Process && $worker->isRunning()) {
                $worker->stop(1);
            }
        }
        throw $exception;
    } finally {
        DB::select('select pg_advisory_unlock(?)', [$barrier]);
    }

    $firstResult = cmiRaceFinishWorker($firstWorker);
    $secondResult = cmiRaceFinishWorker($secondWorker);
    $firstPairState = $firstResult['result']['pairs'][0]['state'];
    $secondPairState = $secondResult['result']['pairs'][0]['state'];
    $claimingActorId = $firstPairState === 'claimed'
        ? (int) $actor->getKey()
        : (int) $coworker->getKey();
    $work = CmiPairWork::query()
        ->forContext((int) $attempt->institution_id, (int) $attempt->getKey(), (int) $program->getKey(), $firstPreview['pair']['context_digest'])
        ->firstOrFail();

    expect([$firstPairState, $secondPairState])->toContain('claimed')
        ->and([$firstPairState, $secondPairState])->toContain('joined')
        ->and($firstResult['result']['claimed_count'] + $secondResult['result']['claimed_count'])->toBe(1)
        ->and((int) $work->actor_id)->toBe($claimingActorId)
        ->and((int) $work->consultation_session_id)->toBe((int) $session->getKey())
        ->and($work->state)->toBe(CmiPairWork::STATE_QUEUED)
        ->and((int) DB::table('jobs')->where('queue', 'cmi-preparation')->count())->toBe($jobsBefore + 1)
        ->and(Operation::query()->where('type', CmiEvaluationCommandStore::TYPE)
            ->where('payload->scope->attempt_id', (int) $attempt->getKey())
            ->where('payload->scope->program_id', (int) $program->getKey())
            ->count())->toBe(0);
});
test('PostgreSQL committed pair claims resume the same command identity after a lost dispatch acknowledgment', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    ['program' => $program, 'attempt' => $attempt, 'actor' => $actor] = cmiRaceFixture();
    cmiRaceEnablePreparationConfig();
    Queue::fake();
    $queued = cmiRaceQueuePreparation($actor, $attempt, $program);
    $firstWork = $queued['work'];
    $originalCommandKey = (string) $firstWork->command_key;
    $originalClaimToken = (string) $firstWork->claim_token;

    Queue::fake();
    $resumed = app(PrepareCmiPairs::class)->handle(
        $actor,
        $queued['session'],
        $queued['preview_token'],
        [$queued['pair']],
    );
    $resumedWork = $firstWork->fresh();
    Queue::assertPushed(
        CmiPreparationJob::class,
        fn (CmiPreparationJob $job): bool => $job->workId === (int) $firstWork->getKey()
            && $job->claimToken === $originalClaimToken
            && $job->connection === 'cmi-preparation'
            && $job->queue === 'cmi-preparation',
    );

    expect($resumed['claimed_count'])->toBe(0)
        ->and($resumed['pairs'][0]['state'])->toBe('joined')
        ->and($resumedWork->command_key)->toBe($originalCommandKey)
        ->and($resumedWork->claim_token)->toBe($originalClaimToken)
        ->and($resumedWork->attempt_number)->toBe(1)
        ->and(Operation::query()->where('type', CmiEvaluationCommandStore::TYPE)
            ->where('payload->scope->attempt_id', (int) $attempt->getKey())
            ->where('payload->scope->program_id', (int) $program->getKey())
            ->count())->toBe(0);
});

test('PostgreSQL job reconciliation reuses a committed receipt without a second prediction', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    ['program' => $program, 'attempt' => $attempt, 'actor' => $actor] = cmiRaceFixture();
    cmiRaceEnablePreparationConfig();
    Queue::fake();
    $predictor = new ConstantDecimalRegressionPredictor(0.42);
    app()->instance(RegressionPredictor::class, $predictor);
    $queued = cmiRaceQueuePreparation($actor, $attempt, $program);
    $work = $queued['work'];

    cmiRaceHandlePreparationJob($work);
    $work->refresh();
    $receipt = cmiRaceStoredOperation((string) $work->command_key);
    expect($work->state)->toBe(CmiPairWork::STATE_SUCCEEDED)
        ->and($receipt->status)->toBe(Operation::STATUS_SUCCEEDED)
        ->and($predictor->calls)->toBe(1);

    $work->forceFill([
        'state' => CmiPairWork::STATE_PROCESSING,
        'claim_expires_at' => now()->subSecond(),
        'finished_at' => null,
        'reason' => null,
    ])->save();
    cmiRaceHandlePreparationJob($work);
    $work->refresh();

    expect($work->state)->toBe(CmiPairWork::STATE_SUCCEEDED)
        ->and(cmiRaceStoredOperation((string) $work->command_key)->status)->toBe(Operation::STATUS_SUCCEEDED)
        ->and($predictor->calls)->toBe(1);
});

test('PostgreSQL keeps an earlier current CMI result visible to an authorized coworker after a later failure', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    ['attempt' => $attempt, 'program' => $program, 'actor' => $actor, 'sourceIdentity' => $sourceIdentity] = cmiRaceFixture();
    cmiRaceEnablePreparationConfig();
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
    app()->instance(RegressionPredictor::class, $genuinePredictor);
    $originalResult = app(EvaluateCmiCommand::class)->handle(
        $actor,
        $attempt,
        $program,
        $sourceIdentity,
        (string) Str::uuid(),
    );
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
    app()->instance(RegressionPredictor::class, $failurePredictor);
    $failedResult = app(EvaluateCmiCommand::class)->handle(
        $actor,
        $attempt->fresh(),
        $program->fresh(),
        $sourceIdentity,
        (string) Str::uuid(),
    );
    $attempt->forceFill(['gwa' => $originalGwa])->save();

    $coworker = cmiRaceCreateCoworker($actor);
    $status = app(CmiCourseStatusProjection::class)
        ->forProgram($coworker, $attempt->fresh(), $program->fresh());

    expect($originalResult['model']['prediction_origin'])->toBe('genuine_tabpfn')
        ->and($failedResult['command']['status'])->toBe('unavailable')
        ->and($status['result_state'])->toBe('current')
        ->and($status['current_result']['index'])->toBe(42.0)
        ->and($status['current_result']['prediction_origin'])->toBe('genuine_tabpfn')
        ->and($status['latest_attempt']['state'])->toBe('failed')
        ->and(array_key_exists('actor_id', $status['current_result']))->toBeFalse()
        ->and($genuinePredictor->calls)->toBe(1)
        ->and($failurePredictor->calls)->toBe(1);
});

test('PostgreSQL expired pair work without a receipt becomes uncertain and never auto-retries', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    ['program' => $program, 'attempt' => $attempt, 'actor' => $actor] = cmiRaceFixture();
    cmiRaceEnablePreparationConfig();
    Queue::fake();
    $predictor = new ConstantDecimalRegressionPredictor(0.42);
    app()->instance(RegressionPredictor::class, $predictor);
    $queued = cmiRaceQueuePreparation($actor, $attempt, $program);
    $work = $queued['work'];
    expect(app(ClaimCmiPairWork::class)->begin(
        (int) $work->getKey(),
        (string) $work->claim_token,
    ))->toBeTrue();
    $work->refresh()->forceFill(['claim_expires_at' => now()->subSecond()])->save();

    cmiRaceHandlePreparationJob($work);
    $work->refresh();
    cmiRaceHandlePreparationJob($work);
    $work->refresh();

    expect($work->state)->toBe(CmiPairWork::STATE_UNCERTAIN)
        ->and($work->reason)->toBe('execution_outcome_unknown')
        ->and($predictor->calls)->toBe(0)
        ->and(Operation::query()->where('type', CmiEvaluationCommandStore::TYPE)
            ->where('payload->scope->attempt_id', (int) $attempt->getKey())
            ->where('payload->scope->program_id', (int) $program->getKey())
            ->count())->toBe(0);
});
test('PostgreSQL preparation rejects stale evidence, revoked authority, and removed assignments before inference', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    cmiRaceEnablePreparationConfig();
    Queue::fake();
    $predictor = new ConstantDecimalRegressionPredictor(0.42);
    app()->instance(RegressionPredictor::class, $predictor);

    ['program' => $staleProgram, 'attempt' => $staleAttempt, 'actor' => $staleActor] = cmiRaceFixture();
    $staleQueued = cmiRaceQueuePreparation($staleActor, $staleAttempt, $staleProgram);
    $staleAttempt->forceFill(['gwa' => 87.25])->save();
    cmiRaceHandlePreparationJob($staleQueued['work']);
    expect($staleQueued['work']->fresh()->state)->toBe(CmiPairWork::STATE_FAILED);

    ['program' => $removedProgram, 'attempt' => $removedAttempt, 'actor' => $removedActor] = cmiRaceFixture();
    $removedQueued = cmiRaceQueuePreparation($removedActor, $removedAttempt, $removedProgram);
    $removedQueued['assignment']->forceFill([
        'status' => ConsultationAssignment::STATUS_CANCELLED,
    ])->save();
    cmiRaceHandlePreparationJob($removedQueued['work']);
    expect($removedQueued['work']->fresh()->state)->toBe(CmiPairWork::STATE_FAILED);

    ['program' => $revokedProgram, 'attempt' => $revokedAttempt, 'actor' => $revokedActor] = cmiRaceFixture();
    $revokedQueued = cmiRaceQueuePreparation($revokedActor, $revokedAttempt, $revokedProgram);
    $revokedActor->staffProfile()->update(['status' => StaffProfile::STATUS_INACTIVE]);
    cmiRaceHandlePreparationJob($revokedQueued['work']);
    expect($revokedQueued['work']->fresh()->state)->toBe(CmiPairWork::STATE_FAILED)
        ->and($predictor->calls)->toBe(0)
        ->and(Operation::query()->where('type', CmiEvaluationCommandStore::TYPE)
            ->whereIn('payload->scope->attempt_id', [
                (int) $staleAttempt->getKey(),
                (int) $removedAttempt->getKey(),
                (int) $revokedAttempt->getKey(),
            ])
            ->count())->toBe(0);
});
test('PostgreSQL preparation suppresses a result when its session assignment is removed during inference', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    ['program' => $program, 'attempt' => $attempt, 'actor' => $actor] = cmiRaceFixture();
    cmiRaceEnablePreparationConfig();
    Queue::fake();
    $queued = cmiRaceQueuePreparation($actor, $attempt, $program);
    $parentPid = (int) DB::scalar('select pg_backend_pid()');
    $barrier = random_int(1_000_000_000, 2_000_000_000);
    $applicationName = 'cmi_job_assignment_race_'.bin2hex(random_bytes(5));
    $worker = null;
    DB::select('select pg_advisory_lock(?)', [$barrier]);
    try {
        $worker = cmiRaceStartWorker([
            'operation' => 'job',
            'actor_id' => (int) $actor->getKey(),
            'work_id' => (int) $queued['work']->getKey(),
            'claim_token' => (string) $queued['work']->claim_token,
            'application_name' => $applicationName,
            'hold_barrier' => $barrier,
        ]);
        $heldPrediction = cmiRaceAwaitBlockedRequest($applicationName, $parentPid);
        expect($heldPrediction['wait_event_type'])->toBe('Lock');
        $queued['assignment']->forceFill([
            'status' => ConsultationAssignment::STATUS_CANCELLED,
        ])->save();
    } catch (Throwable $exception) {
        if ($worker instanceof Process && $worker->isRunning()) {
            $worker->stop(1);
        }
        throw $exception;
    } finally {
        DB::select('select pg_advisory_unlock(?)', [$barrier]);
    }

    $result = cmiRaceFinishWorker($worker);
    $work = $queued['work']->fresh();
    $operation = cmiRaceStoredOperation((string) $work->command_key);
    $recordedResult = $operation->payload['result'];

    expect($result['outcome'])->toBe('job')
        ->and($result['adapter_entries'])->toHaveCount(1)
        ->and($result['work_state'])->toBe(CmiPairWork::STATE_FAILED)
        ->and($operation->status)->toBe(Operation::STATUS_FAILED)
        ->and($recordedResult['command']['status'])->toBe('conflicted')
        ->and($recordedResult['command']['reason'])->toBe('cmi_assignment_stale')
        ->and($recordedResult['model']['index'])->toBeNull();
});
test('PostgreSQL CMI jobs reconcile committed receipts and never retry an expired claim without a receipt', function (): void {
    cmiRaceAssertDatabase();
    DB::commit();
    cmiRaceEnablePreparationConfig();
    Queue::fake();
    $predictor = new ConstantDecimalRegressionPredictor(0.42);
    app()->instance(RegressionPredictor::class, $predictor);

    ['program' => $program, 'attempt' => $attempt, 'actor' => $actor] = cmiRaceFixture();
    $queued = cmiRaceQueuePreparation($actor, $attempt, $program);
    $work = $queued['work'];
    cmiRaceHandlePreparationJob($work);
    $work->refresh();
    $receipt = cmiRaceStoredOperation((string) $work->command_key);
    expect($work->state)->toBe(CmiPairWork::STATE_SUCCEEDED)
        ->and($receipt->status)->toBe(Operation::STATUS_SUCCEEDED)
        ->and($predictor->calls)->toBe(1);

    $work->forceFill([
        'state' => CmiPairWork::STATE_PROCESSING,
        'claim_expires_at' => now()->subSecond(),
        'finished_at' => null,
        'reason' => null,
    ])->save();
    cmiRaceHandlePreparationJob($work);
    expect($work->fresh()->state)->toBe(CmiPairWork::STATE_SUCCEEDED)
        ->and($predictor->calls)->toBe(1);

    ['program' => $uncertainProgram, 'attempt' => $uncertainAttempt, 'actor' => $uncertainActor] = cmiRaceFixture();
    $uncertainQueued = cmiRaceQueuePreparation($uncertainActor, $uncertainAttempt, $uncertainProgram);
    $uncertainWork = $uncertainQueued['work'];
    $claims = app(ClaimCmiPairWork::class);
    expect($claims->begin((int) $uncertainWork->getKey(), (string) $uncertainWork->claim_token))->toBeTrue();
    $uncertainWork->refresh()->forceFill(['claim_expires_at' => now()->subSecond()])->save();
    cmiRaceHandlePreparationJob($uncertainWork);
    $uncertainWork->refresh();
    cmiRaceHandlePreparationJob($uncertainWork);
    $uncertainWork->refresh();

    expect($uncertainWork->state)->toBe(CmiPairWork::STATE_UNCERTAIN)
        ->and($uncertainWork->reason)->toBe('execution_outcome_unknown')
        ->and($predictor->calls)->toBe(1)
        ->and(Operation::query()->where('type', CmiEvaluationCommandStore::TYPE)
            ->where('payload->scope->attempt_id', (int) $uncertainAttempt->getKey())
            ->where('payload->scope->program_id', (int) $uncertainProgram->getKey())
            ->count())->toBe(0);
});
