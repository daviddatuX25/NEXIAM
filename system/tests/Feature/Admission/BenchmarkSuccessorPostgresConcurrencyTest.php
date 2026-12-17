<?php

use App\AdmissionEngine\Actions\ActivateAdmissionBenchmarkSet;
use App\AdmissionEngine\Actions\BenchmarkExecutionContext;
use App\AdmissionEngine\Actions\PreviewSyntheticBenchmarkProfiles;
use App\AdmissionEngine\Actions\PublishProgramBenchmarkSet;
use App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft;
use App\AdmissionEngine\Actions\SaveProgramBenchmarkDraft;
use App\AdmissionEngine\Actions\StartBenchmarkSuccessorDraft;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\SaveEducationCatalogEntry;
use App\Foundation\Actions\SetEducationCatalogLifecycle;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Operation;
use App\Models\Foundation\Program;
use App\Models\StaffProfile;
use App\Models\User;
use App\Staffing\Actions\GrantInstitutionalSetupDelegation;
use App\Staffing\Actions\GrantTestAdministratorCapabilities;
use App\Staffing\Actions\SyncStaffRoles;
use Database\Seeders\AdmissionBenchmarkSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Symfony\Component\Process\Process;

if (getenv('NEXIAM_BENCHMARK_RACE_TESTS') !== '1') {
    return;
}
if (getenv('APP_ENV') !== 'testing'
    || getenv('NEXIAM_TEST_PIN_SQLITE') !== '0'
    || getenv('DB_CONNECTION') !== 'pgsql') {
    throw new RuntimeException('Benchmark contention tests require an explicitly configured isolated PostgreSQL testing process.');
}
$benchmarkRacePreflightApp = require __DIR__.'/../../../bootstrap/app.php';
try {
    $benchmarkRacePreflightApp->make(Kernel::class)->bootstrap();
    assertBenchmarkRaceDatabase();
} finally {
    restore_exception_handler();
    restore_error_handler();
}

/** Refuse all targets other than the explicitly named disposable PostgreSQL database. */
function assertBenchmarkRaceDatabase(): string
{
    $requiredDatabase = getenv('NEXIAM_BENCHMARK_RACE_DATABASE');
    $environmentDatabase = getenv('DB_DATABASE');
    $configuredDatabase = (string) config('database.connections.pgsql.database');

    if (! is_string($requiredDatabase) || ! preg_match('/^nexiam_benchmark_race_test_[a-z0-9_]+$/', $requiredDatabase)
        || $requiredDatabase === 'nexiam'
        || $environmentDatabase !== $requiredDatabase
        || $configuredDatabase !== $requiredDatabase) {
        throw new RuntimeException('Refusing benchmark race test: DB_DATABASE must exactly equal NEXIAM_BENCHMARK_RACE_DATABASE with the dedicated nexiam_benchmark_race_test_ prefix.');
    }
    if (getenv('DB_URL') !== false) {
        throw new RuntimeException('Refusing benchmark race test unless DB_URL is absent.');
    }
    $connection = DB::connection();
    if ($connection->getDriverName() !== 'pgsql'
        || $connection->getDatabaseName() !== $requiredDatabase
        || DB::scalar('select current_database()') !== $requiredDatabase) {
        throw new RuntimeException('Refusing benchmark race test outside the explicitly named PostgreSQL test database.');
    }

    return $requiredDatabase;
}

/** Run one real domain Action in an independent PHP/PostgreSQL session. */
function startBenchmarkRaceWorker(array $input): Process
{
    $worker = <<<'PHP'
try {
    require getcwd().'/vendor/autoload.php';
    $app = require getcwd().'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $raw = getenv('NEXIAM_BENCHMARK_RACE_INPUT') ?: ($argv[1] ?? '');
    $input = json_decode(base64_decode((string) $raw, true), true, 512, JSON_THROW_ON_ERROR);
    $connection = Illuminate\Support\Facades\DB::connection();
    $requiredDatabase = getenv('NEXIAM_BENCHMARK_RACE_DATABASE');
    if ($connection->getDriverName() !== 'pgsql'
        || $connection->getDatabaseName() !== $requiredDatabase
        || Illuminate\Support\Facades\DB::scalar('select current_database()') !== $requiredDatabase) {
        throw new RuntimeException('Refusing benchmark worker outside its dedicated PostgreSQL database.');
    }
    $connection->select('select set_config(?, ?, false)', ['application_name', $input['application_name']]);
    if ($input['hold_barrier'] !== null) {
        $connection->select('select set_config(?, ?, false)', ['benchmark.race.hold_barrier', (string) $input['hold_barrier']]);
    }
    if ($input['start_barrier'] !== null) {
        $connection->select('select pg_advisory_lock_shared(?)', [$input['start_barrier']]);
    }
    try {
        $actor = App\Models\User::query()->findOrFail($input['actor_id']);
        if ($input['operation'] === 'save_pending_identity') {
            $program = App\Models\Foundation\Program::query()->findOrFail($input['program_id']);
            $cycle = App\Models\Foundation\AcademicCycle::query()->findOrFail($input['cycle_id']);
            $result = app(App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft::class)->handle(
                $actor, $program, $cycle, $input['content'], $input['expected_draft_version'], $input['reason'],
                $input['idempotency_key'], [$input['selection']], $input['generations'] ?? [],
            );
            $result = ['outcome' => 'saved', 'revision_id' => (int) $result->id, 'version' => (int) $result->version];
        } elseif ($input['operation'] === 'save_catalog_entry') {
            $institution = App\Models\Foundation\Institution::query()->findOrFail($input['institution_id']);
            $result = app(App\Foundation\Actions\SaveEducationCatalogEntry::class)->handle($input['payload'], $actor, $institution);
            $result = ['outcome' => 'renamed', 'entry_id' => (int) $result->id, 'version' => (int) $result->version];
        } elseif ($input['operation'] === 'deactivate_catalog_entry') {
            $institution = App\Models\Foundation\Institution::query()->findOrFail($input['institution_id']);
            $result = app(App\Foundation\Actions\SetEducationCatalogLifecycle::class)->handle(
                $actor, $institution, $input['category'], [$input['entry_id']], [$input['entry_id'] => $input['expected_entry_version']],
                false, $input['idempotency_key'],
            );
            $result = ['outcome' => 'deactivated', 'entry_id' => (int) $result[0]->id, 'version' => (int) $result[0]->version];
        } elseif ($input['operation'] === 'save_successor') {
            $program = App\Models\Foundation\Program::query()->findOrFail($input['program_id']);
            $cycle = App\Models\Foundation\AcademicCycle::query()->findOrFail($input['cycle_id']);
            $result = app(App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft::class)->handle(
                $actor, $program, $cycle, $input['content'], $input['expected_version'], $input['reason'], $input['idempotency_key'],
            );
            $result = ['outcome' => 'saved', 'revision_id' => (int) $result->id, 'version' => (int) $result->version];
        } elseif ($input['operation'] === 'revoke_capabilities') {
            $target = App\Models\User::query()->findOrFail($input['target_id']);
            app(App\Staffing\Actions\RevokeTestAdministratorCapabilities::class)->handle($actor, $target);
            $result = ['outcome' => 'revoked'];
        } elseif ($input['operation'] === 'sync_staff_roles') {
            $target = App\Models\User::query()->findOrFail($input['target_id']);
            app(App\Staffing\Actions\SyncStaffRoles::class)->handle($actor, $target, $input['roles']);
            $result = ['outcome' => 'authority_changed'];
        } elseif ($input['operation'] === 'publish_legacy') {
            $cycle = App\Models\Foundation\AcademicCycle::query()->findOrFail($input['cycle_id']);
            $result = app(App\AdmissionEngine\Actions\PublishProgramBenchmarkSet::class)->handle(
                $actor, $cycle, [$input['program_id'] => $input['revision_id']], $input['base_digest'], $input['reason'], $input['idempotency_key'],
            );
            $result = ['outcome' => 'published', 'set_id' => (int) $result->id];
        } elseif ($input['operation'] === 'import_legacy') {
            $institution = App\Models\Foundation\Institution::query()->findOrFail($input['institution_id']);
            $cycle = App\Models\Foundation\AcademicCycle::query()->findOrFail($input['cycle_id']);
            $result = app(App\AdmissionEngine\Actions\ImportAdmissionBenchmarkSet::class)->handle(
                $institution,
                $cycle,
                App\AdmissionEngine\Actions\BenchmarkExecutionContext::human($actor),
                $input['payload'],
                $input['idempotency_key'],
            );
            $result = ['outcome' => 'imported', 'set_id' => (int) $result->id];
        } elseif ($input['operation'] === 'activate_legacy') {
            $cycle = App\Models\Foundation\AcademicCycle::query()->findOrFail($input['cycle_id']);
            $set = App\Models\Admission\AdmissionBenchmarkSet::query()->findOrFail($input['benchmark_set_id']);
            $result = app(App\AdmissionEngine\Actions\ActivateAdmissionBenchmarkSet::class)->handle(
                $cycle,
                $set,
                App\AdmissionEngine\Actions\BenchmarkExecutionContext::human($actor),
                $input['expected_activation_id'],
                $input['content_sha256'],
                $input['idempotency_key'],
            );
            $result = ['outcome' => 'activated', 'activation_id' => (int) $result->id];
        } elseif ($input['operation'] === 'rebase_legacy') {
            $program = App\Models\Foundation\Program::query()->findOrFail($input['program_id']);
            $cycle = App\Models\Foundation\AcademicCycle::query()->findOrFail($input['cycle_id']);
            $result = app(App\AdmissionEngine\Actions\RebaseProgramBenchmarkDraft::class)->handle(
                $actor,
                $program,
                $cycle,
                $input['expected_version'],
                $input['base_set_id'],
                $input['expected_base_digest'],
                $input['reason'],
                $input['idempotency_key'],
            );
            $result = ['outcome' => 'rebased', 'revision_id' => (int) $result->id, 'version' => (int) $result->version];
        } else {
            throw new RuntimeException('Unknown benchmark race operation.');
        }
        echo json_encode($result, JSON_THROW_ON_ERROR);
    } catch (App\AdmissionEngine\Exceptions\BenchmarkDraftConflict $exception) {
        echo json_encode(['outcome' => 'conflict', 'exception' => $exception::class, 'conflict_code' => $exception->conflictCode, 'message' => $exception->getMessage()], JSON_THROW_ON_ERROR);
    } catch (Throwable $exception) {
        echo json_encode(['outcome' => 'rejected', 'exception' => $exception::class, 'message' => $exception->getMessage()], JSON_THROW_ON_ERROR);
    }
} catch (Throwable $exception) {
    fwrite(STDERR, $exception::class.': '.$exception->getMessage());
    exit(1);
}
PHP;
    $encoded = base64_encode(json_encode($input, JSON_THROW_ON_ERROR));

    $process = new Process([
        PHP_BINARY,
        '-r',
        $worker,
    ], base_path(), array_merge($_SERVER, [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'pgsql',
        'DB_HOST' => (string) config('database.connections.pgsql.host'),
        'DB_PORT' => (string) config('database.connections.pgsql.port'),
        'DB_DATABASE' => (string) getenv('NEXIAM_BENCHMARK_RACE_DATABASE'),
        'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
        'DB_PASSWORD' => (string) config('database.connections.pgsql.password'),
        'DB_URL' => null,
        'NEXIAM_TEST_PIN_SQLITE' => '0',
        'APP_CONFIG_CACHE' => '/tmp/benchmark-race-no-config.php',
        'NEXIAM_BENCHMARK_RACE_TESTS' => '1',
        'NEXIAM_BENCHMARK_RACE_DATABASE' => (string) getenv('NEXIAM_BENCHMARK_RACE_DATABASE'),
        'NEXIAM_BENCHMARK_RACE_INPUT' => $encoded,
        'ADMISSION_ENGINE_SYNTHETIC_GENERATION_ENABLED' => 'true',
    ]));
    $process->start();

    return $process;
}

/** @param list<Process> $workers @return list<array<string, mixed>> */
function finishBenchmarkRaceWorkers(array $workers): array
{
    $results = [];
    foreach ($workers as $worker) {
        $worker->wait();
        expect($worker->isSuccessful())->toBeTrue($worker->getErrorOutput());
        $results[] = json_decode(trim($worker->getOutput()), true, 512, JSON_THROW_ON_ERROR);
    }

    return $results;
}

/** Describe worker output and the corresponding PostgreSQL activity row for a failed barrier. */
function benchmarkRaceDiagnostic(?Process $worker, string $applicationName): string
{
    $activity = DB::selectOne(
        'select state, wait_event_type, wait_event, left(query, 500) as query from pg_stat_activity where datname = current_database() and application_name = ?',
        [$applicationName],
    );

    return sprintf(
        'exit=%s stdout=%s stderr=%s activity=%s',
        $worker?->getExitCode() === null ? 'running-or-not-started' : (string) $worker->getExitCode(),
        trim($worker?->getOutput() ?? ''),
        trim($worker?->getErrorOutput() ?? ''),
        json_encode($activity, JSON_THROW_ON_ERROR),
    );
}

/** Pause the first real Action inside its transaction after its relevant row locks are held. */
function runBenchmarkRaceOrder(array $firstInput, array $secondInput): array
{
    $base = random_int(1_000_000, 1_000_000_000);
    $holdBarrier = $base;
    $firstStartBarrier = $base + 1_000_000_001;
    $secondStartBarrier = $base + 2_000_000_002;
    $trigger = 'benchmark_race_pause_'.$base;
    $firstName = 'benchmark-race-'.$base.'-first';
    $secondName = 'benchmark-race-'.$base.'-second';
    [$table, $event] = match ($firstInput['operation']) {
        'save_pending_identity', 'save_successor' => ['admission_benchmark_drafts', 'UPDATE'],
        'save_catalog_entry', 'deactivate_catalog_entry' => ['education_catalog_entries', 'UPDATE'],
        'revoke_capabilities' => ['model_has_permissions', 'DELETE'],
        'publish_legacy' => ['admission_benchmark_sets', 'INSERT'],
        'import_legacy' => ['admission_benchmark_sets', 'INSERT'],
        'activate_legacy' => ['admission_benchmark_activations', 'INSERT'],
        'rebase_legacy' => ['admission_benchmark_drafts', 'UPDATE'],
        'sync_staff_roles' => ['model_has_roles', 'DELETE'],
        default => throw new RuntimeException('Unknown first benchmark race operation.'),
    };
    $pdo = DB::connection()->getPdo();
    $first = null;
    $second = null;
    try {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION benchmark_race_pause_action() RETURNS trigger
            LANGUAGE plpgsql AS $$
            DECLARE barrier_key bigint;
            BEGIN
                IF current_setting('benchmark.race.hold_barrier', true) IS NOT NULL THEN
                    barrier_key := current_setting('benchmark.race.hold_barrier')::bigint;
                    PERFORM pg_advisory_lock_shared(barrier_key);
                    PERFORM pg_advisory_unlock_shared(barrier_key);
                END IF;
                IF TG_OP = 'DELETE' THEN
                    RETURN OLD;
                END IF;
                RETURN NEW;
            END;
            $$
            SQL);
        DB::unprepared("CREATE TRIGGER {$trigger} BEFORE {$event} ON {$table} FOR EACH ROW EXECUTE FUNCTION benchmark_race_pause_action()");

        $pdo->prepare('SELECT pg_advisory_lock(?)')->execute([$holdBarrier]);
        $pdo->prepare('SELECT pg_advisory_lock(?)')->execute([$firstStartBarrier]);
        $pdo->prepare('SELECT pg_advisory_lock(?)')->execute([$secondStartBarrier]);
        $firstInput['start_barrier'] = $firstStartBarrier;
        $firstInput['hold_barrier'] = $holdBarrier;
        $secondInput['start_barrier'] = $secondStartBarrier;
        $secondInput['hold_barrier'] = null;
        $firstInput['application_name'] = $firstName;
        $secondInput['application_name'] = $secondName;
        $first = startBenchmarkRaceWorker($firstInput);
        $second = startBenchmarkRaceWorker($secondInput);

        $readyDeadline = microtime(true) + 10;
        do {
            $firstReady = (int) DB::scalar('select count(*) from pg_stat_activity where datname = current_database() and application_name = ? and wait_event = ?', [$firstName, 'advisory']);
            $secondReady = (int) DB::scalar('select count(*) from pg_stat_activity where datname = current_database() and application_name = ? and wait_event = ?', [$secondName, 'advisory']);
            if ($firstReady === 1 && $secondReady === 1) {
                break;
            }
            if (! $first->isRunning() || ! $second->isRunning()) {
                throw new RuntimeException('Benchmark workers exited before the start barriers were ready. First: '.benchmarkRaceDiagnostic($first, $firstName).' Second: '.benchmarkRaceDiagnostic($second, $secondName));
            }
            usleep(5_000);
        } while (microtime(true) < $readyDeadline);
        if ($firstReady !== 1 || $secondReady !== 1) {
            throw new RuntimeException('Benchmark workers did not reach both advisory start barriers. First: '.benchmarkRaceDiagnostic($first, $firstName).' Second: '.benchmarkRaceDiagnostic($second, $secondName));
        }

        $pdo->prepare('SELECT pg_advisory_unlock(?)')->execute([$firstStartBarrier]);
        $lockDeadline = microtime(true) + 10;
        do {
            $firstPaused = (int) DB::scalar(
                "select count(*) from pg_locks l join pg_stat_activity a on a.pid = l.pid where a.datname = current_database() and a.application_name = ? and l.locktype = 'advisory' and not l.granted and l.classid = (cast(? as bigint) >> 32)::oid and l.objid = (cast(? as bigint) & 4294967295)::oid and l.objsubid = 1",
                [$firstName, $holdBarrier, $holdBarrier],
            );
            if ($firstPaused === 1) {
                break;
            }
            if (! $first->isRunning()) {
                throw new RuntimeException('First benchmark Action exited before its trigger barrier. '.benchmarkRaceDiagnostic($first, $firstName));
            }
            usleep(1_000);
        } while (microtime(true) < $lockDeadline);
        if ($firstPaused !== 1) {
            throw new RuntimeException('First benchmark Action did not reach its trigger barrier in time. '.benchmarkRaceDiagnostic($first, $firstName));
        }

        $pdo->prepare('SELECT pg_advisory_unlock(?)')->execute([$secondStartBarrier]);
        $lockDeadline = microtime(true) + 0.18;
        do {
            $secondWaiting = (int) DB::scalar(
                "select count(*) from pg_stat_activity a where a.datname = current_database() and a.application_name = ? and a.wait_event_type = 'Lock' and exists (select 1 from unnest(pg_blocking_pids(a.pid)) as blockers(pid) join pg_stat_activity blocker on blocker.pid = blockers.pid where blocker.application_name = ?)",
                [$secondName, $firstName],
            );
            if ($secondWaiting === 1) {
                break;
            }
            if (! $second->isRunning()) {
                throw new RuntimeException('Second benchmark Action exited before a row-lock wait was observed. '.benchmarkRaceDiagnostic($second, $secondName));
            }
            usleep(1_000);
        } while (microtime(true) < $lockDeadline);
        if ($secondWaiting !== 1) {
            throw new RuntimeException('Second benchmark Action did not reach the first Action row lock in time. '.benchmarkRaceDiagnostic($second, $secondName));
        }

        $pdo->prepare('SELECT pg_advisory_unlock(?)')->execute([$holdBarrier]);

        return finishBenchmarkRaceWorkers([$first, $second]);
    } finally {
        $pdo->prepare('SELECT pg_advisory_unlock(?)')->execute([$firstStartBarrier]);
        $pdo->prepare('SELECT pg_advisory_unlock(?)')->execute([$secondStartBarrier]);
        $pdo->prepare('SELECT pg_advisory_unlock(?)')->execute([$holdBarrier]);
        foreach (array_filter([$first, $second]) as $worker) {
            if ($worker->isRunning()) {
                $worker->wait();
            }
        }
        DB::unprepared("DROP TRIGGER IF EXISTS {$trigger} ON {$table}");
        DB::unprepared('DROP FUNCTION IF EXISTS benchmark_race_pause_action()');
    }
}

/** @return array{institution:Institution,cycle:AcademicCycle,program:Program,base:AdmissionBenchmarkSet,guidance:User,delegate:User} */
function benchmarkRaceFixture(): array
{
    seedE2Foundation();
    (new AdmissionBenchmarkSeeder)->run();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $program = Program::query()->where('institution_id', $institution->id)->where('code', 'BSIT')->firstOrFail();
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $base = completeSyntheticBenchmarkTestBase();
    $delegate = User::factory()->create();
    $delegate->assignRole('guidance_clerk');
    StaffProfile::query()->create([
        'user_id' => $delegate->id,
        'institution_id' => $institution->id,
        'office' => 'guidance',
        'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    app(GrantTestAdministratorCapabilities::class)->handle($guidance, $delegate);

    return compact('institution', 'cycle', 'program', 'base', 'guidance', 'delegate');
}

test('PostgreSQL versioned generated and manual profiles plus catalog capture serialize with mutations and revocation in both orders', function (bool $syntheticContext): void {
    assertBenchmarkRaceDatabase();
    ['institution' => $institution, 'cycle' => $cycle, 'program' => $program, 'guidance' => $guidance, 'delegate' => $delegate] = benchmarkRaceFixture();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $admin->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::SETUP_INSTITUTION_MANAGE, 'web'));
    app(GrantInstitutionalSetupDelegation::class)->handle(
        $admin, $delegate, 'Dedicated catalog and identity race fixture.', scopes: ['education_catalogs'],
    );
    DB::commit();
    app(StartBenchmarkSuccessorDraft::class)->handle($guidance, $program, $cycle, 'Start identity race', 'identity-race-start');
    $draft = AdmissionBenchmarkDraft::query()->where('program_id', $program->id)
        ->where('academic_cycle_id', $cycle->id)->where('draft_protocol', 'incomplete_successor')->sole();
    config(['admission_engine.synthetic_generation_enabled' => true, 'admission_engine.synthetic_cmi_enabled' => true]);
    $metrics = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];
    $sourceContent = ['categories' => [], 'weights' => array_fill_keys([...$metrics, 'education_fit'], 0.125)];
    foreach (['not', 'less', 'good', 'highly'] as $index => $category) {
        foreach ($metrics as $metric) {
            $sourceContent['categories'][$category][$metric] = ['from' => $index * 10, 'to' => ($index + 1) * 10];
        }
    }
    $sourceContent['profiles'] = ['123e4567-e89b-42d3-a456-426614174000' => [
        'name' => 'Synthetic manual race profile',
        'values' => ['gwa' => 0, 'LOGIC' => 1, 'PROFILE_VERBAL' => 2, 'PROFILE_QUANT' => 3, 'SPATIAL' => 4, 'MEMORY' => 5, 'LANGUAGE' => 6],
        'target_y' => 0,
    ]];
    $source = app(SaveBenchmarkSuccessorDraft::class)->handle($guidance, $program, $cycle, $sourceContent, 1, 'Synthetic quarter source, not academic defaults.', 'generation-race-source');
    $settings = ['pathway' => 'new', 'include_synthetic_education' => true, 'mixed_patterns' => []];
    $revisionCount = AdmissionBenchmarkRevision::query()->count();
    $receiptCount = Operation::query()->count();
    $preview = app(PreviewSyntheticBenchmarkProfiles::class)->handle($delegate, $program, $cycle, $source->revision_identity, $settings);
    expect(AdmissionBenchmarkRevision::query()->count())->toBe($revisionCount)
        ->and(Operation::query()->count())->toBe($receiptCount);
    $nextCandidate = 0;
    $stageGeneration = static function (array &$content) use ($preview, $source, $settings, &$nextCandidate, $syntheticContext): array {
        $candidate = $preview['candidates'][$nextCandidate++];
        $id = (string) Str::uuid();
        $content['profiles'][$id] = [
            'name' => $candidate['name'], 'values' => $candidate['values'],
            'target_y' => $candidate['target_y'], 'generation' => $candidate['generation'],
        ];
        if ($syntheticContext) {
            $content['synthetic_context'] ??= ['definition' => 'synthetic-cmi-onehot-v1', 'profiles' => []];
            $scenario = $candidate['generation']['education_scenario'];
            $content['synthetic_context']['profiles'][$id] = ['pathway' => $scenario['pathway'], 'category' => $scenario['category']];
        }

        return [['source_revision_identity' => $source->revision_identity, 'settings' => $settings, 'selections' => [$id => $candidate['candidate_id']]]];
    };

    foreach (['rename', 'deactivate'] as $mutation) {
        foreach (['mutation-first', 'save-first'] as $order) {
            $entry = EducationCatalogEntry::query()->create([
                'institution_id' => $institution->id, 'category' => 'strands',
                'name' => 'Identity race '.$mutation.' '.$order, 'acronym' => 'RACE',
                'classification' => 'current', 'aliases' => ['Race alias'], 'is_active' => true, 'version' => 1,
            ]);
            $saveKey = 'save-'.$mutation.'-'.$order.'-'.bin2hex(random_bytes(5));
            $currentVersion = (int) $draft->fresh()->current_version;
            $currentContent = AdmissionBenchmarkRevision::query()
                ->where('draft_id', $draft->id)->where('version', $currentVersion)->sole()->content;
            $generations = $stageGeneration($currentContent);
            $save = [
                'operation' => 'save_pending_identity', 'actor_id' => (int) $delegate->id,
                'program_id' => (int) $program->id, 'cycle_id' => (int) $cycle->id,
                'content' => $currentContent,
                'expected_draft_version' => $currentVersion, 'reason' => 'Save pending race identity',
                'selection' => ['pathway' => 'strands', 'source_entry_id' => (int) $entry->id, 'expected_entry_version' => 1],
                'idempotency_key' => $saveKey,
                'generations' => $generations,
            ];
            $revisionCountBefore = AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->count();
            $saveAuditBefore = DB::table('audit_events')->where('event_type', 'admission_benchmark.successor.draft.saved')
                ->where('actor', (string) $delegate->id)->count();
            $catalogAuditEvent = $mutation === 'rename'
                ? 'setup.education_catalog_entry_saved'
                : 'setup.education_catalog_lifecycle_set';
            $catalogAuditBefore = DB::table('audit_events')
                ->where('event_type', $catalogAuditEvent)->where('actor', (string) $delegate->id)->count();
            $mutationKey = 'catalog-'.$mutation.'-'.$order.'-'.bin2hex(random_bytes(5));
            if ($mutation === 'rename') {
                $catalog = [
                    'operation' => 'save_catalog_entry', 'actor_id' => (int) $delegate->id,
                    'institution_id' => (int) $institution->id,
                    'payload' => [
                        'id' => (int) $entry->id, 'category' => 'strands',
                        'name' => 'Renamed '.$entry->name, 'acronym' => 'RACE',
                        'classification' => 'current', 'aliases' => ['Race alias'], 'expected_version' => 1,
                        'idempotency_key' => $mutationKey,
                    ],
                ];
            } else {
                $catalog = [
                    'operation' => 'deactivate_catalog_entry', 'actor_id' => (int) $delegate->id,
                    'institution_id' => (int) $institution->id, 'category' => 'strands',
                    'entry_id' => (int) $entry->id, 'expected_entry_version' => 1, 'idempotency_key' => $mutationKey,
                ];
            }
            $results = $order === 'mutation-first'
                ? runBenchmarkRaceOrder($catalog, $save)
                : runBenchmarkRaceOrder($save, $catalog);
            $stored = $entry->fresh();
            $saveReceiptCount = Operation::query()->where('type', 'benchmark.successor.draft.save')
                ->where('idempotency_key', 'like', '%:'.$saveKey)->count();
            $catalogReceiptTable = $mutation === 'rename'
                ? 'education_catalog_command_receipts'
                : 'education_catalog_lifecycle_receipts';
            $catalogReceiptCount = DB::table($catalogReceiptTable)->where('idempotency_key', $mutationKey)->count();
            if ($order === 'mutation-first') {
                expect($results[0]['outcome'])->toBe($mutation === 'rename' ? 'renamed' : 'deactivated')
                    ->and($results[1]['outcome'])->toBe('conflict')
                    ->and($results[1]['conflict_code'])->toBe($mutation === 'rename' ? 'source_entry_version_changed' : 'source_entry_unavailable')
                    ->and($saveReceiptCount)->toBe(0)
                    ->and((int) $draft->fresh()->current_version)->toBe((int) $save['expected_draft_version'])
                    ->and($catalogReceiptCount)->toBe(1)
                    ->and(DB::table('audit_events')->where('event_type', $catalogAuditEvent)
                        ->where('actor', (string) $delegate->id)->count())->toBe($catalogAuditBefore + 1)
                    ->and(DB::table('audit_events')->where('event_type', 'admission_benchmark.successor.draft.saved')
                        ->where('actor', (string) $delegate->id)->count())->toBe($saveAuditBefore)
                    ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->count())->toBe($revisionCountBefore);
            } else {
                expect($results[0]['outcome'])->toBe('saved')
                    ->and($results[1]['outcome'])->toBe($mutation === 'rename' ? 'renamed' : 'deactivated')
                    ->and($saveReceiptCount)->toBe(1)
                    ->and((int) $draft->fresh()->current_version)->toBe((int) $save['expected_draft_version'] + 1)
                    ->and($catalogReceiptCount)->toBe(1)
                    ->and(DB::table('audit_events')->where('event_type', $catalogAuditEvent)
                        ->where('actor', (string) $delegate->id)->count())->toBe($catalogAuditBefore + 1)
                    ->and(DB::table('audit_events')->where('event_type', 'admission_benchmark.successor.draft.saved')
                        ->where('actor', (string) $delegate->id)->count())->toBe($saveAuditBefore + 1)
                    ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->count())->toBe($revisionCountBefore + 1);
                $revision = AdmissionBenchmarkRevision::query()->findOrFail($results[0]['revision_id']);
                $generatedId = array_key_first($generations[0]['selections']);
                expect($revision->authoring_version)->toBe($syntheticContext ? 'successor-json-v5' : 'successor-json-v4')
                    ->and($revision->content['profiles'][$generatedId]['generation'])->toEqual($currentContent['profiles'][$generatedId]['generation'])
                    ->and($revision->content['profiles']['123e4567-e89b-42d3-a456-426614174000']['values']['gwa'])->toBe(0)
                    ->and($revision->content['profiles']['123e4567-e89b-42d3-a456-426614174000']['target_y'])->toBe(0);
                if ($syntheticContext) {
                    expect($revision->content['synthetic_context']['profiles'][$generatedId])
                        ->toEqual($currentContent['synthetic_context']['profiles'][$generatedId]);
                }
                $identity = collect($revision->content['unreviewed_education_identities'])->firstWhere('source_entry_id', (int) $entry->id);
                expect($identity)->not->toBeNull();
                expect($identity['source_entry_id'])->toBe((int) $entry->id)
                    ->and($identity['source_entry_version'])->toBe(1)
                    ->and($identity['snapshot']['label'])->toBe('Identity race '.$mutation.' '.$order)
                    ->and($identity['snapshot']['version'])->toBe(1);
            }
            expect((int) $stored->version)->toBe(2)
                ->and((bool) $stored->is_active)->toBe($mutation === 'rename');
        }
    }

    foreach (['revoke-first', 'save-first'] as $order) {
        if ($order === 'revoke-first') {
            app(GrantTestAdministratorCapabilities::class)->handle($guidance, $delegate);
        }
        $entry = EducationCatalogEntry::query()->create([
            'institution_id' => $institution->id, 'category' => 'strands',
            'name' => 'Identity revoke '.$order, 'acronym' => 'REV',
            'classification' => 'current', 'aliases' => [], 'is_active' => true, 'version' => 1,
        ]);
        $currentVersion = (int) $draft->fresh()->current_version;
        $currentContent = AdmissionBenchmarkRevision::query()
            ->where('draft_id', $draft->id)->where('version', $currentVersion)->sole()->content;
        $generations = $stageGeneration($currentContent);
        $save = [
            'operation' => 'save_pending_identity', 'actor_id' => (int) $delegate->id,
            'program_id' => (int) $program->id, 'cycle_id' => (int) $cycle->id,
            'content' => $currentContent,
            'expected_draft_version' => $currentVersion, 'reason' => 'Save pending identity with revocation',
            'selection' => ['pathway' => 'strands', 'source_entry_id' => (int) $entry->id, 'expected_entry_version' => 1],
            'idempotency_key' => 'save-revoke-'.$order.'-'.bin2hex(random_bytes(5)),
            'generations' => $generations,
        ];
        $revoke = ['operation' => 'revoke_capabilities', 'actor_id' => (int) $guidance->id, 'target_id' => (int) $delegate->id];
        $results = $order === 'revoke-first'
            ? runBenchmarkRaceOrder($revoke, $save)
            : runBenchmarkRaceOrder($save, $revoke);
        if ($order === 'revoke-first') {
            expect($results[0]['outcome'])->toBe('revoked')
                ->and($results[1]['outcome'])->toBe('rejected')
                ->and($results[1]['exception'])->toBe(AuthorizationException::class)
                ->and((int) $draft->fresh()->current_version)->toBe((int) $save['expected_draft_version']);
        } else {
            expect($results[0]['outcome'])->toBe('saved')
                ->and($results[1]['outcome'])->toBe('revoked')
                ->and((int) $draft->fresh()->current_version)->toBe((int) $save['expected_draft_version'] + 1);
            $revision = AdmissionBenchmarkRevision::query()->findOrFail($results[0]['revision_id']);
            $generatedId = array_key_first($generations[0]['selections']);
            expect($revision->authoring_version)->toBe($syntheticContext ? 'successor-json-v5' : 'successor-json-v4')
                ->and($revision->content['profiles'][$generatedId]['generation'])->toEqual($currentContent['profiles'][$generatedId]['generation'])
                ->and($revision->content['profiles']['123e4567-e89b-42d3-a456-426614174000']['target_y'])->toBe(0);
            if ($syntheticContext) {
                expect($revision->content['synthetic_context']['profiles'][$generatedId])
                    ->toEqual($currentContent['synthetic_context']['profiles'][$generatedId]);
            }
        }
        app(GrantTestAdministratorCapabilities::class)->handle($guidance, $delegate);
    }
    $entry = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->id, 'category' => 'strands',
        'name' => 'Identity replay original', 'acronym' => 'REP',
        'classification' => 'current', 'aliases' => [], 'is_active' => true, 'version' => 1,
    ]);
    $replayKey = 'save-replay-'.$entry->id;
    $expectedVersion = (int) $draft->fresh()->current_version;
    $content = AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->where('version', $expectedVersion)->sole()->content;
    $generations = $stageGeneration($content);
    $selection = ['pathway' => 'strands', 'source_entry_id' => (int) $entry->id, 'expected_entry_version' => 1];
    $save = app(SaveBenchmarkSuccessorDraft::class)->handle(
        $delegate, $program, $cycle, $content, $expectedVersion, 'Save for exact retry', $replayKey, [$selection], $generations,
    );
    app(SaveEducationCatalogEntry::class)->handle([
        'id' => (int) $entry->id, 'category' => 'strands', 'name' => 'Identity replay renamed',
        'acronym' => 'REP', 'classification' => 'current', 'aliases' => [], 'expected_version' => 1,
        'idempotency_key' => 'replay-rename-'.$entry->id,
    ], $delegate, $institution);
    app(SetEducationCatalogLifecycle::class)->handle(
        $delegate, $institution, 'strands', [(int) $entry->id], [(int) $entry->id => 2], false, 'replay-deactivate-'.$entry->id,
    );
    $replay = app(SaveBenchmarkSuccessorDraft::class)->handle(
        $delegate, $program, $cycle, $content, $expectedVersion, 'Save for exact retry', $replayKey, [$selection], $generations,
    );
    expect($replay->id)->toBe($save->id)
        ->and($replay->content)->toBe($save->content)
        ->and($entry->fresh()->name)->toBe('Identity replay renamed')
        ->and((int) $entry->fresh()->version)->toBe(3)
        ->and((bool) $entry->fresh()->is_active)->toBeFalse();
})->with(['v4 generated context' => false, 'v5 explicit synthetic context' => true]);

test('PostgreSQL successor save and staff capability revocation serialize in both orders', function (): void {
    assertBenchmarkRaceDatabase();
    ['cycle' => $cycle, 'program' => $program, 'guidance' => $guidance, 'delegate' => $delegate] = benchmarkRaceFixture();
    DB::commit();
    app(StartBenchmarkSuccessorDraft::class)->handle($guidance, $program, $cycle, 'Start race fixture', 'race-start-authority');
    foreach (['save-first', 'revoke-first'] as $order) {
        if ($order === 'save-first') {
            app(GrantTestAdministratorCapabilities::class)->handle($guidance, $delegate);
        }
        $key = 'successor-race-'.$order.'-'.bin2hex(random_bytes(5));
        $save = [
            'operation' => 'save_successor', 'actor_id' => (int) $delegate->id, 'target_id' => (int) $delegate->id,
            'program_id' => (int) $program->id, 'cycle_id' => (int) $cycle->id,
            'content' => ['weights' => ['gwa' => 0.25]], 'expected_version' => $order === 'save-first' ? 1 : 2,
            'reason' => 'Isolated capability race.', 'idempotency_key' => $key,
        ];
        $revoke = [
            'operation' => 'revoke_capabilities', 'actor_id' => (int) $guidance->id, 'target_id' => (int) $delegate->id,
        ];
        $results = $order === 'save-first'
            ? runBenchmarkRaceOrder($save, $revoke)
            : runBenchmarkRaceOrder($revoke, $save);
        $revisionCount = AdmissionBenchmarkRevision::query()->whereHas('draft', fn ($query) => $query->where('program_id', $program->id)->where('academic_cycle_id', $cycle->id)->where('draft_protocol', 'incomplete_successor'))->count();
        if ($order === 'save-first') {
            expect($results[0]['outcome'])->toBe('saved')
                ->and($results[1]['outcome'])->toBe('revoked')
                ->and($revisionCount)->toBe(2);
        } else {
            expect($results[0]['outcome'])->toBe('revoked')
                ->and($results[1]['outcome'])->toBe('rejected')
                ->and($results[1]['exception'])->toBe(AuthorizationException::class)
                ->and($revisionCount)->toBe(2);
        }
        app(GrantTestAdministratorCapabilities::class)->handle($guidance, $delegate);
    }
});

test('PostgreSQL competing successor saves preserve exact retries and reject stale writes', function (): void {
    assertBenchmarkRaceDatabase();
    ['cycle' => $cycle, 'program' => $program, 'guidance' => $guidance, 'delegate' => $delegate] = benchmarkRaceFixture();
    DB::commit();
    app(StartBenchmarkSuccessorDraft::class)->handle($guidance, $program, $cycle, 'Start save race', 'race-start-competing');
    $content = ['weights' => ['gwa' => 0, 'education_fit' => null]];
    $same = [
        'operation' => 'save_successor', 'actor_id' => (int) $delegate->id, 'target_id' => (int) $delegate->id,
        'program_id' => (int) $program->id, 'cycle_id' => (int) $cycle->id,
        'content' => $content, 'expected_version' => 1, 'reason' => 'Synthetic same-key race.',
        'idempotency_key' => 'race-same-'.bin2hex(random_bytes(5)),
    ];
    [$first, $second] = runBenchmarkRaceOrder($same, $same);
    expect($first['outcome'])->toBe('saved');
    if ($second['outcome'] === 'conflict') {
        expect($second['conflict_code'])->toBe('draft_write_conflict');
        $replay = app(SaveBenchmarkSuccessorDraft::class)->handle(
            $delegate, $program, $cycle, $content, 1, $same['reason'], $same['idempotency_key'],
        );
        expect($replay->id)->toBe($first['revision_id']);
    } else {
        expect($second['outcome'])->toBe('saved')->and($second['revision_id'])->toBe($first['revision_id']);
    }
    $draft = AdmissionBenchmarkDraft::query()->where('program_id', $program->id)
        ->where('academic_cycle_id', $cycle->id)->where('draft_protocol', 'incomplete_successor')->sole();
    expect((int) $draft->current_version)->toBe(2)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->count())->toBe(2)
        ->and(AdmissionBenchmarkRevision::query()->findOrFail($first['revision_id'])->content)->toEqual($content)
        ->and(Operation::query()->where('type', 'benchmark.successor.draft.save')
            ->where('idempotency_key', 'like', '%:'.$same['idempotency_key'])->count())->toBe(1);

    $next = [...$same, 'content' => ['weights' => ['gwa' => 0.3]], 'expected_version' => 2,
        'idempotency_key' => 'race-first-'.bin2hex(random_bytes(5))];
    $stale = [...$next, 'content' => ['weights' => ['gwa' => 0.7]],
        'idempotency_key' => 'race-stale-'.bin2hex(random_bytes(5))];
    [$winner, $loser] = runBenchmarkRaceOrder($next, $stale);
    expect($winner['outcome'])->toBe('saved')
        ->and($loser['outcome'])->toBe('conflict')
        ->and($loser['conflict_code'])->toBeIn(['draft_write_conflict', 'draft_version_changed'])
        ->and((int) $draft->fresh()->current_version)->toBe(3)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->count())->toBe(3)
        ->and(AdmissionBenchmarkRevision::query()->findOrFail($winner['revision_id'])->content)->toBe($next['content'])
        ->and(Operation::query()->where('type', 'benchmark.successor.draft.save')
            ->where('idempotency_key', 'like', '%:'.$stale['idempotency_key'])->count())->toBe(0);
});

test('PostgreSQL legacy publication and successor save share cycle-lock order', function (): void {
    assertBenchmarkRaceDatabase();
    ['cycle' => $cycle, 'program' => $program, 'base' => $base, 'guidance' => $guidance, 'delegate' => $delegate] = benchmarkRaceFixture();
    $base->load('features');
    $legacyContent = [];
    foreach (range(1, 5) as $tier) {
        $legacyContent['tiers'][(string) $tier]['values'] = array_fill_keys($base->features->pluck('feature_key')->all(), [1 => 92.0, 2 => 86.0, 3 => 82.0, 4 => 88.0, 5 => 60.0][$tier]);
    }
    $legacyRevision = app(SaveProgramBenchmarkDraft::class)->handle($guidance, $program, $cycle, $legacyContent, 0, 'Legacy publication lock-order fixture.', 'benchmark-race-legacy-save');
    $secondProgram = Program::query()->where('institution_id', $base->institution_id)->where('code', 'BSEd')->firstOrFail();
    $successorProgram = Program::query()->where('institution_id', $base->institution_id)->where('code', 'BEEd')->firstOrFail();
    $reverseSuccessorProgram = Program::query()->where('institution_id', $base->institution_id)->where('code', 'BSBA')->firstOrFail();
    $secondLegacyRevision = app(SaveProgramBenchmarkDraft::class)->handle($guidance, $secondProgram, $cycle, $legacyContent, 0, 'Reverse publication lock-order fixture.', 'benchmark-race-legacy-save-reverse');
    DB::commit();
    app(StartBenchmarkSuccessorDraft::class)->handle($guidance, $successorProgram, $cycle, 'Start first fixture', 'race-start-first');
    app(StartBenchmarkSuccessorDraft::class)->handle($guidance, $reverseSuccessorProgram, $cycle, 'Start reverse fixture', 'race-start-reverse');

    $publish = [
        'operation' => 'publish_legacy', 'actor_id' => (int) $guidance->id, 'target_id' => (int) $guidance->id,
        'program_id' => (int) $program->id, 'cycle_id' => (int) $cycle->id,
        'revision_id' => (int) $legacyRevision->id, 'base_digest' => (string) $base->content_sha256,
        'reason' => 'Serialize publication with successor authoring.', 'idempotency_key' => 'benchmark-race-publish-'.bin2hex(random_bytes(5)),
    ];
    $save = [
        'operation' => 'save_successor', 'actor_id' => (int) $delegate->id, 'target_id' => (int) $delegate->id,
        'program_id' => (int) $successorProgram->id, 'cycle_id' => (int) $cycle->id,
        'content' => ['weights' => ['gwa' => 0.75]], 'expected_version' => 1,
        'reason' => 'Serialize successor authoring with publication.', 'idempotency_key' => 'benchmark-race-save-'.bin2hex(random_bytes(5)),
    ];
    $publicationFirst = runBenchmarkRaceOrder($publish, $save);
    if ($publicationFirst[0]['outcome'] !== 'published'
        || $publicationFirst[1]['outcome'] !== 'conflict'
        || $publicationFirst[1]['exception'] !== BenchmarkDraftConflict::class
        || ($publicationFirst[1]['conflict_code'] ?? null) !== 'draft_write_conflict') {
        throw new RuntimeException('Publication-first race must return a typed draft_write_conflict after publication: '.json_encode($publicationFirst, JSON_THROW_ON_ERROR));
    }
    $failedSuccessorDraftCount = AdmissionBenchmarkDraft::query()->where('program_id', $successorProgram->id)
        ->where('academic_cycle_id', $cycle->id)->where('draft_protocol', 'incomplete_successor')->count();
    $failedSuccessorRevisionCount = AdmissionBenchmarkRevision::query()->whereHas('draft', fn ($query) => $query
        ->where('program_id', $successorProgram->id)->where('academic_cycle_id', $cycle->id)->where('draft_protocol', 'incomplete_successor'))->count();
    $failedSaveReceiptCount = Operation::query()->where('type', 'benchmark.successor.draft.save')
        ->where('idempotency_key', 'like', '%:'.$save['idempotency_key'])->count();
    expect($failedSuccessorDraftCount)->toBe(1)
        ->and($failedSuccessorRevisionCount)->toBe(1)
        ->and($failedSaveReceiptCount)->toBe(0);

    $retryRevision = app(SaveBenchmarkSuccessorDraft::class)->handle(
        $delegate,
        $successorProgram,
        $cycle,
        $save['content'],
        $save['expected_version'],
        $save['reason'],
        $save['idempotency_key'],
    );
    $savedDraft = AdmissionBenchmarkDraft::query()->where('program_id', $successorProgram->id)
        ->where('academic_cycle_id', $cycle->id)->where('draft_protocol', 'incomplete_successor')->sole();
    $saveReceipt = Operation::query()->where('type', 'benchmark.successor.draft.save')
        ->where('idempotency_key', 'like', '%:'.$save['idempotency_key'])->firstOrFail();
    $savedRevisionCount = AdmissionBenchmarkRevision::query()->where('draft_id', $savedDraft->id)->count();
    $saveReceiptCount = Operation::query()->where('type', 'benchmark.successor.draft.save')
        ->where('idempotency_key', 'like', '%:'.$save['idempotency_key'])->count();
    expect($retryRevision->version)->toBe(2)
        ->and((int) $savedDraft->current_version)->toBe(2)
        ->and($savedRevisionCount)->toBe(2)
        ->and($saveReceiptCount)->toBe(1)
        ->and($retryRevision->command_receipt)->toBe($saveReceipt->id);

    $reversePublish = [...$publish, 'program_id' => (int) $secondProgram->id, 'revision_id' => (int) $secondLegacyRevision->id,
        'idempotency_key' => 'benchmark-race-publish-reverse-'.bin2hex(random_bytes(5))];
    $reverseSave = [...$save, 'program_id' => (int) $reverseSuccessorProgram->id,
        'content' => ['weights' => ['gwa' => 0.9]],
        'expected_version' => 1, 'idempotency_key' => 'benchmark-race-save-reverse-'.bin2hex(random_bytes(5))];
    $saveFirst = runBenchmarkRaceOrder($reverseSave, $reversePublish);

    expect($saveFirst[0]['outcome'])->toBe('saved')
        ->and($saveFirst[1]['outcome'])->toBe('published')
        ->and(AdmissionBenchmarkDraft::query()->where('program_id', $successorProgram->id)->where('academic_cycle_id', $cycle->id)->where('draft_protocol', 'incomplete_successor')->value('current_version'))->toBe(2)
        ->and(AdmissionBenchmarkDraft::query()->where('program_id', $reverseSuccessorProgram->id)->where('academic_cycle_id', $cycle->id)->where('draft_protocol', 'incomplete_successor')->value('current_version'))->toBe(2)
        ->and(AdmissionBenchmarkSet::query()->where('status', 'published')->where('predecessor_id', $base->id)->count())->toBe(2);
});

test('PostgreSQL legacy benchmark mutations and staff authority revocation serialize in both orders', function (string $operation, string $order): void {
    assertBenchmarkRaceDatabase();
    ['institution' => $institution, 'cycle' => $cycle, 'program' => $program, 'base' => $base, 'guidance' => $guidance] = benchmarkRaceFixture();
    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $base->load(['features', 'exemplars.program', 'exemplars.values.feature']);

    $draftContent = ['tiers' => []];
    foreach (range(1, 5) as $tier) {
        $values = [];
        foreach ($base->features as $feature) {
            $values[$feature->feature_key] = [1 => 92.0, 2 => 86.0, 3 => 82.0, 4 => 88.0, 5 => 60.0][$tier];
        }
        ksort($values, SORT_STRING);
        $draftContent['tiers'][(string) $tier] = ['values' => $values];
    }
    $draftContent['tiers']['3']['values']['gwa'] = 81.5;

    if ($operation === 'publish_legacy' || $operation === 'rebase_legacy') {
        $revision = app(SaveProgramBenchmarkDraft::class)->handle(
            $guidance,
            $program,
            $cycle,
            $draftContent,
            0,
            'Isolated staff-fence ordering revision.',
            'staff-fence-'.$operation.'-save-'.bin2hex(random_bytes(5)),
        );
        if ($operation === 'publish_legacy') {
            $benchmarkInput = [
                'operation' => $operation,
                'actor_id' => (int) $guidance->id,
                'cycle_id' => (int) $cycle->id,
                'program_id' => (int) $program->id,
                'revision_id' => (int) $revision->id,
                'base_digest' => (string) $base->content_sha256,
                'reason' => 'Exercise publication against staff revocation.',
                'idempotency_key' => 'staff-fence-publish-'.bin2hex(random_bytes(5)),
            ];
        } else {
            $activation = AdmissionBenchmarkActivation::currentForCycle((int) $cycle->id);
            $published = app(PublishProgramBenchmarkSet::class)->handle(
                $guidance,
                $cycle,
                [$program->id => $revision->id],
                (string) $base->content_sha256,
                'Create a published base for the rebase ordering test.',
                'staff-fence-rebase-publish-'.bin2hex(random_bytes(5)),
            );
            $activation = app(ActivateAdmissionBenchmarkSet::class)->handle(
                $cycle,
                $published,
                BenchmarkExecutionContext::human($guidance),
                $activation?->id,
                (string) $published->content_sha256,
                'staff-fence-rebase-activate-'.bin2hex(random_bytes(5)),
            );
            $benchmarkInput = [
                'operation' => $operation,
                'actor_id' => (int) $guidance->id,
                'program_id' => (int) $program->id,
                'cycle_id' => (int) $cycle->id,
                'expected_version' => 1,
                'base_set_id' => (int) $published->id,
                'expected_base_digest' => (string) $published->content_sha256,
                'reason' => 'Exercise rebase against staff revocation.',
                'idempotency_key' => 'staff-fence-rebase-'.bin2hex(random_bytes(5)),
            ];
        }
    } elseif ($operation === 'import_legacy') {
        $benchmarkInput = [
            'operation' => $operation,
            'actor_id' => (int) $guidance->id,
            'institution_id' => (int) $institution->id,
            'cycle_id' => (int) $cycle->id,
            'payload' => [
                'name' => 'Staff-fence direct import',
                'change_reason' => 'Exercise import against staff revocation.',
                'programs' => [['code' => $program->code, 'name' => $program->name]],
                'raw_ranges' => [
                    $program->code => [
                        'honors' => ['gwa' => [90, 96], 'gen' => [82, 95], 'verb' => [75, 90], 'num' => [85, 98], 'spat' => [80, 95], 'perc' => [78, 92], 'man' => [75, 90]],
                        'regular' => ['gwa' => [85, 89.9], 'gen' => [74, 81], 'verb' => [70, 74], 'num' => [76, 84], 'spat' => [72, 79], 'perc' => [70, 77], 'man' => [70, 74]],
                        'cutoff' => ['gwa' => [82, 84.9], 'gen' => [68, 73], 'verb' => [65, 69], 'num' => [70, 75], 'spat' => [68, 71], 'perc' => [65, 69], 'man' => [65, 69]],
                    ],
                ],
            ],
            'idempotency_key' => 'staff-fence-import-'.bin2hex(random_bytes(5)),
        ];
    } else {
        $current = AdmissionBenchmarkActivation::currentForCycle((int) $cycle->id);
        $benchmarkInput = [
            'operation' => $operation,
            'actor_id' => (int) $guidance->id,
            'cycle_id' => (int) $cycle->id,
            'benchmark_set_id' => (int) $base->id,
            'expected_activation_id' => $current?->id,
            'content_sha256' => (string) $base->content_sha256,
            'idempotency_key' => 'staff-fence-activate-'.bin2hex(random_bytes(5)),
        ];
    }

    $benchmarkInput['target_id'] = (int) $guidance->id;
    $benchmarkInput['application_name'] = '';
    $staffInput = [
        'operation' => 'sync_staff_roles',
        'actor_id' => (int) $hr->id,
        'target_id' => (int) $guidance->id,
        'roles' => ['guidance_support_staff'],
        'application_name' => '',
    ];
    $setCount = AdmissionBenchmarkSet::query()->count();
    $activationCount = AdmissionBenchmarkActivation::query()->count();
    $draftVersion = $operation === 'rebase_legacy'
        ? (int) AdmissionBenchmarkDraft::query()->where('program_id', $program->id)->where('academic_cycle_id', $cycle->id)->value('current_version')
        : null;
    DB::commit();

    $results = $order === 'benchmark-first'
        ? runBenchmarkRaceOrder($benchmarkInput, $staffInput)
        : runBenchmarkRaceOrder($staffInput, $benchmarkInput);

    $benchmarkOutcome = match ($operation) {
        'publish_legacy' => 'published',
        'import_legacy' => 'imported',
        'activate_legacy' => 'activated',
        'rebase_legacy' => 'rebased',
    };
    expect(array_column($results, 'outcome'))->toBe($order === 'benchmark-first'
        ? [$benchmarkOutcome, 'authority_changed']
        : ['authority_changed', 'rejected'])
        ->and($guidance->fresh()->hasRole('guidance_support_staff'))->toBeTrue();

    if ($order === 'staff-first') {
        expect($results[1]['exception'])->toBe(AuthorizationException::class);
    }

    $benchmarkSucceeded = $order === 'benchmark-first';
    expect(AdmissionBenchmarkSet::query()->count())->toBe($setCount + ($benchmarkSucceeded && in_array($operation, ['publish_legacy', 'import_legacy'], true) ? 1 : 0))
        ->and(AdmissionBenchmarkActivation::query()->count())->toBe($activationCount + ($benchmarkSucceeded && $operation === 'activate_legacy' ? 1 : 0));
    if ($operation === 'rebase_legacy') {
        expect((int) AdmissionBenchmarkDraft::query()->where('program_id', $program->id)->where('academic_cycle_id', $cycle->id)->value('current_version'))
            ->toBe($draftVersion + ($benchmarkSucceeded ? 1 : 0));
    }
    app(SyncStaffRoles::class)->handle($hr, $guidance, ['guidance_counselor']);
})->with([
    'publish first' => ['publish_legacy', 'benchmark-first'],
    'staff first' => ['publish_legacy', 'staff-first'],
    'import first' => ['import_legacy', 'benchmark-first'],
    'staff first before import' => ['import_legacy', 'staff-first'],
    'activation first' => ['activate_legacy', 'benchmark-first'],
    'staff first before activation' => ['activate_legacy', 'staff-first'],
    'rebase first' => ['rebase_legacy', 'benchmark-first'],
    'staff first before rebase' => ['rebase_legacy', 'staff-first'],
]);
