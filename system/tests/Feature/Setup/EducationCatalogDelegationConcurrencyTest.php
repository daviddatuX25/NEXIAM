<?php

use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\SaveEducationCatalogEntry;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ApplicantAccessChallenge;
use App\Models\Admission\ApplicantIdentity;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\StaffProfile;
use App\Models\User;
use App\Staffing\Actions\ActivateStaffAccount;
use App\Staffing\Actions\GrantInstitutionalSetupDelegation;
use App\Staffing\Actions\SyncStaffRoles;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Symfony\Component\Process\Process;

if (getenv('NEXIAM_EDUCATION_CATALOG_RACE_TESTS') !== '1') {
    return;
}
if (getenv('APP_ENV') !== 'testing'
    || getenv('NEXIAM_TEST_PIN_SQLITE') !== '0'
    || getenv('DB_CONNECTION') !== 'pgsql') {
    throw new RuntimeException('Catalog contention tests require an explicitly configured isolated PostgreSQL testing process.');
}
$catalogRacePreflightApp = require __DIR__.'/../../../bootstrap/app.php';
try {
    $catalogRacePreflightApp->make(Kernel::class)->bootstrap();
    assertEducationCatalogRaceDatabase();
} finally {
    restore_exception_handler();
    restore_error_handler();
}

/**
 * Refuse all but the explicitly named disposable PostgreSQL database for this race suite.
 */
function assertEducationCatalogRaceDatabase(): string
{
    $requiredDatabase = getenv('NEXIAM_EDUCATION_CATALOG_RACE_DATABASE');
    $optIn = getenv('NEXIAM_EDUCATION_CATALOG_RACE_TESTS');
    $environmentDatabase = getenv('DB_DATABASE');
    $configuredDatabase = (string) config('database.connections.pgsql.database');
    $databaseUrl = getenv('DB_URL');

    if ($optIn !== '1') {
        throw new RuntimeException('Set NEXIAM_EDUCATION_CATALOG_RACE_TESTS=1 to opt into destructive isolated PostgreSQL concurrency tests.');
    }
    if (! is_string($requiredDatabase) || $requiredDatabase === ''
        || ! str_starts_with($requiredDatabase, 'nexiam_education_catalog_race_test_')
        || $requiredDatabase === 'nexiam'
        || $environmentDatabase !== $requiredDatabase
        || $configuredDatabase !== $requiredDatabase) {
        throw new RuntimeException('Refusing catalog race test: DB_DATABASE must exactly equal NEXIAM_EDUCATION_CATALOG_RACE_DATABASE with prefix nexiam_education_catalog_race_test_.');
    }
    if (DB::connection()->getDriverName() !== 'pgsql'
        || DB::connection()->getDatabaseName() !== $requiredDatabase) {
        throw new RuntimeException('Refusing catalog race test outside the explicitly named PostgreSQL test database.');
    }
    if ($databaseUrl !== false) {
        throw new RuntimeException('Refusing catalog race test unless DB_URL is absent.');
    }
    if (DB::scalar('select current_database()') !== $requiredDatabase) {
        throw new RuntimeException('Refusing catalog race test: the effective PostgreSQL database differs from the explicit target.');
    }

    return $requiredDatabase;
}

/**
 * Run the real catalog save or explicit delegation revoke in a fresh PHP/PostgreSQL session.
 *
 * @param  array{operation:string,actor_id:int,target_id:int,institution_id:int,payload:array<string,mixed>,start_barrier:int|null,hold_barrier:int|null,application_name:string,roles?:list<string>}  $input
 */
function startEducationCatalogRaceWorker(array $input): Process
{
    $worker = <<<'PHP'
try {
    require getcwd().'/vendor/autoload.php';
    $app = require getcwd().'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $raw = getenv('NEXIAM_EDUCATION_CATALOG_RACE_INPUT') ?: ($argv[1] ?? '');
    $input = json_decode(base64_decode((string) $raw, true), true, 512, JSON_THROW_ON_ERROR);
    if (in_array($input['operation'], ['punch_in', 'accepted_amendment'], true)) {
        config(['education_catalogs.intake_enabled' => true]);
    }
    $connection = Illuminate\Support\Facades\DB::connection();
    if ($connection->getDriverName() !== 'pgsql'
        || $connection->getDatabaseName() !== getenv('NEXIAM_EDUCATION_CATALOG_RACE_DATABASE')) {
        throw new RuntimeException('Refusing catalog race worker outside its dedicated PostgreSQL database.');
    }
    $connection->select('select set_config(?, ?, false)', ['application_name', $input['application_name']]);
    if ($input['start_barrier'] !== null) {
        $connection->select('select pg_advisory_lock_shared(?)', [$input['start_barrier']]);
    }
    $result = Illuminate\Support\Facades\DB::transaction(function () use ($connection, $input): array {
        $actor = App\Models\User::query()->findOrFail($input['actor_id']);
        $target = App\Models\User::query()->findOrFail($input['target_id']);
        if ($input['operation'] === 'save') {
            $entry = app(App\Foundation\Actions\SaveEducationCatalogEntry::class)->handle(
                $input['payload'],
                $actor,
                App\Models\Foundation\Institution::query()->findOrFail($input['institution_id']),
            );
            $result = ['result' => 'saved', 'entry_id' => $entry->getKey()];
        } elseif ($input['operation'] === 'revoke') {
            app(App\Staffing\Actions\RevokeInstitutionalSetupDelegation::class)->handle($actor, $target, 'Race test revocation.');
            $result = ['result' => 'revoked'];
        } elseif ($input['operation'] === 'demote') {
            app(App\Staffing\Actions\SyncStaffRoles::class)->handle($actor, $target, $input['roles']);
            $result = ['result' => 'demoted'];
        } elseif ($input['operation'] === 'assign_hr') {
            app(App\Staffing\Actions\AssignStaffRole::class)->handle($actor, $target, 'hr_administrator');
            $result = ['result' => 'authority_changed'];
        } elseif ($input['operation'] === 'sync_hr') {
            app(App\Staffing\Actions\SyncStaffRoles::class)->handle($actor, $target, ['guidance_counselor', 'hr_administrator']);
            $result = ['result' => 'authority_changed'];
        } elseif ($input['operation'] === 'revoke_eligible') {
            app(App\Staffing\Actions\RevokeStaffRole::class)->handle($actor, $target, 'guidance_counselor');
            $result = ['result' => 'authority_changed'];
        } elseif ($input['operation'] === 'grant_ta') {
            app(App\Staffing\Actions\GrantTestAdministratorCapabilities::class)->handle($actor, $target);
            $result = ['result' => 'authority_changed'];
        } elseif ($input['operation'] === 'revoke_ta') {
            app(App\Staffing\Actions\RevokeTestAdministratorCapabilities::class)->handle($actor, $target);
            $result = ['result' => 'authority_changed'];
        } elseif ($input['operation'] === 'create_staff') {
            $created = app(App\Staffing\Actions\CreateStaffAccount::class)->handle(
                $actor,
                App\Staffing\Data\StaffIdentityData::fromArray($input['payload']['identity']),
                $input['payload']['email'],
                $input['payload']['roles'],
                $input['payload']['office'],
                $input['institution_id'],
                $input['payload']['program_codes'] ?? null,
                $input['payload']['active_cycle_code'] ?? null,
            );
            $result = ['result' => 'created', 'user_id' => $created->getKey()];
        } elseif ($input['operation'] === 'batch_create') {
            $batch = app(App\Staffing\Actions\BatchProvisionStaff::class)->handle(
                actor: $actor,
                destinationCycleCode: $input['payload']['destination_cycle_code'],
                voucherMode: $input['payload']['voucher_mode'],
                operationId: $input['payload']['operation_id'],
                recipients: $input['payload']['recipients'],
            );
            $row = $batch['rows'][0] ?? [];
            $result = [
                'result' => ($row['status'] ?? null) === 'issued' ? 'created' : 'batch_failed',
                'user_id' => $row['user_id'] ?? null,
            ];
        } elseif ($input['operation'] === 'sync_roles') {
            app(App\Staffing\Actions\SyncStaffRoles::class)->handle($actor, $target, $input['roles']);
            $result = ['result' => 'authority_changed'];
        } elseif ($input['operation'] === 'punch_in') {
            $result = app(App\Admission\Actions\PunchInAdmissionAttempt::class)->handle(
                App\Models\Foundation\Institution::query()->findOrFail($input['institution_id']),
                App\Models\Foundation\AcademicCycle::query()->findOrFail($input['cycle_id']),
                isset($input['window_id']) ? App\Models\Foundation\ApplicationWindow::query()->findOrFail($input['window_id']) : null,
                $input['payload'],
                $actor,
            );
            $result = ['result' => 'punched_in', 'attempt_id' => $result['attempt']->getKey()];
        } elseif ($input['operation'] === 'accepted_amendment') {
            $attempt = App\Models\Admission\AdmissionAttempt::query()->findOrFail($input['attempt_id']);
            $updated = app(App\Admission\Actions\AuthorizeAcceptedAdmissionAmendment::class)->handle(
                $attempt,
                $actor,
                (int) $input['expected_version'],
                $input['reason'],
                $input['payload'],
            );
            $result = ['result' => 'amended', 'attempt_id' => $updated->getKey(), 'version' => $updated->version];
        } elseif ($input['operation'] === 'revoke_acceptance') {
            App\Models\Foundation\Institution::query()->whereKey($input['institution_id'])->lockForUpdate()->firstOrFail();
            $target->revokePermissionTo(App\Authorization\CapabilityCatalog::REGISTRAR_APPLICATIONS_ACCEPT);
            $result = ['result' => 'authority_changed'];
        } elseif ($input['operation'] === 'deactivate') {
            app(App\Staffing\Actions\DeactivateStaffAccount::class)->handle($actor, $target);
            $result = ['result' => 'authority_changed'];
        } else {
            throw new RuntimeException('Unknown catalog race worker operation.');
        }
        if ($input['hold_barrier'] !== null) {
            $connection->select('select pg_advisory_lock_shared(?)', [$input['hold_barrier']]);
        }

        return $result;
    });
    fwrite(STDOUT, json_encode($result, JSON_THROW_ON_ERROR)."\n");
} catch (Illuminate\Auth\Access\AuthorizationException $exception) {
    fwrite(STDOUT, "{\"result\":\"denied\",\"class\":\"AuthorizationException\"}\n");
} catch (Throwable $exception) {
    fwrite(STDERR, json_encode(['class' => $exception::class, 'message' => $exception->getMessage()], JSON_THROW_ON_ERROR)."\n");
    exit(1);
}
PHP;

    $encoded = base64_encode(json_encode($input, JSON_THROW_ON_ERROR));
    $process = new Process([
        PHP_BINARY,
        '-r',
        $worker,
        $encoded,
    ], base_path(), array_merge($_SERVER, [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'pgsql',
        'DB_HOST' => (string) config('database.connections.pgsql.host'),
        'DB_PORT' => (string) config('database.connections.pgsql.port'),
        'DB_DATABASE' => (string) getenv('NEXIAM_EDUCATION_CATALOG_RACE_DATABASE'),
        'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
        'DB_PASSWORD' => (string) config('database.connections.pgsql.password'),
        'DB_URL' => null,
        'NEXIAM_TEST_PIN_SQLITE' => '0',
        'APP_CONFIG_CACHE' => '/tmp/education-catalog-race-no-config.php',
        'NEXIAM_EDUCATION_CATALOG_RACE_TESTS' => '1',
        'NEXIAM_EDUCATION_CATALOG_RACE_DATABASE' => (string) getenv('NEXIAM_EDUCATION_CATALOG_RACE_DATABASE'),
        'NEXIAM_EDUCATION_CATALOG_RACE_INPUT' => $encoded,
    ]));
    $process->start();

    return $process;
}

/** @param list<Process> $workers
 * @return list<array<string, mixed>>
 */
function finishEducationCatalogRaceWorkers(array $workers): array
{
    $results = [];
    foreach ($workers as $worker) {
        $worker->wait();
        expect($worker->isSuccessful())->toBeTrue($worker->getErrorOutput());
        $results[] = json_decode(trim($worker->getOutput()), true, 512, JSON_THROW_ON_ERROR);
    }

    return $results;
}

/**
 * Hold the first real Action's institution row lock while the opposing Action
 * reaches and waits on that PostgreSQL lock, then commit the first Action.
 * Workers are independent PHP sessions running production Actions.
 *
 * @param  array{operation:string,actor_id:int,target_id:int,institution_id:int,payload:array<string,mixed>,start_barrier:int|null,hold_barrier:int|null,application_name:string}  $firstInput
 * @param  array{operation:string,actor_id:int,target_id:int,institution_id:int,payload:array<string,mixed>,start_barrier:int|null,hold_barrier:int|null,application_name:string}  $secondInput
 * @return list<array<string, mixed>>
 */
function runEducationCatalogRaceOrder(array $firstInput, array $secondInput): array
{
    $baseBarrier = random_int(1_000_000, 1_000_000_000);
    $holdBarrier = $baseBarrier;
    $startBarrier = $baseBarrier + 1_000_000_001;
    $lockConnection = DB::connection()->getPdo();
    $lockConnection->prepare('SELECT pg_advisory_lock(?)')->execute([$holdBarrier]);
    $lockConnection->prepare('SELECT pg_advisory_lock(?)')->execute([$startBarrier]);
    $firstInput['start_barrier'] = null;
    $firstInput['hold_barrier'] = $holdBarrier;
    $secondInput['start_barrier'] = $startBarrier;
    $secondInput['hold_barrier'] = null;
    $firstInput['application_name'] = 'edu-catalog-race-'.$baseBarrier.'-first';
    $secondInput['application_name'] = 'edu-catalog-race-'.$baseBarrier.'-second';
    $first = startEducationCatalogRaceWorker($firstInput);
    $second = null;
    $deadline = microtime(true) + 10;
    do {
        $holderWaiting = (int) DB::scalar("select count(*) from pg_stat_activity where datname = current_database() and application_name = 'edu-catalog-race-{$baseBarrier}-first' and wait_event = 'advisory'");
        if ($holderWaiting === 1) {
            break;
        }
        usleep(20_000);
    } while (microtime(true) < $deadline);

    if ($holderWaiting !== 1) {
        $lockConnection->prepare('SELECT pg_advisory_unlock(?)')->execute([$holdBarrier]);
        $first->wait();
        throw new RuntimeException('First catalog Action did not reach its held institution-mutex barrier. Worker output: '.$first->getErrorOutput().$first->getOutput());
    }

    $second = startEducationCatalogRaceWorker($secondInput);
    $deadline = microtime(true) + 10;
    do {
        $secondAtStart = (int) DB::scalar("select count(*) from pg_stat_activity where datname = current_database() and application_name = 'edu-catalog-race-{$baseBarrier}-second' and wait_event = 'advisory'");
        if ($secondAtStart === 1) {
            break;
        }
        usleep(20_000);
    } while (microtime(true) < $deadline);
    if ($secondAtStart !== 1) {
        $lockConnection->prepare('SELECT pg_advisory_unlock(?)')->execute([$startBarrier]);
        $lockConnection->prepare('SELECT pg_advisory_unlock(?)')->execute([$holdBarrier]);
        finishEducationCatalogRaceWorkers([$first, $second]);
        throw new RuntimeException('Second catalog Action did not reach its PostgreSQL start barrier.');
    }

    $lockConnection->prepare('SELECT pg_advisory_unlock(?)')->execute([$startBarrier]);
    $deadline = microtime(true) + 10;
    do {
        $secondWaitingOnLock = (int) DB::scalar("select count(*) from pg_stat_activity where datname = current_database() and application_name = 'edu-catalog-race-{$baseBarrier}-second' and wait_event_type = 'Lock'");
        if ($secondWaitingOnLock === 1) {
            break;
        }
        usleep(20_000);
    } while (microtime(true) < $deadline);
    if ($secondWaitingOnLock !== 1) {
        $lockConnection->prepare('SELECT pg_advisory_unlock(?)')->execute([$holdBarrier]);
        finishEducationCatalogRaceWorkers([$first, $second]);
        throw new RuntimeException('Second catalog Action did not block on the first Action’s PostgreSQL institution mutex.');
    }

    $lockConnection->prepare('SELECT pg_advisory_unlock(?)')->execute([$holdBarrier]);

    return finishEducationCatalogRaceWorkers([$first, $second]);
}

test('PostgreSQL catalog save and delegation revoke are serialized in either order without partial writes', function (): void {
    assertEducationCatalogRaceDatabase();
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $admin->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::SETUP_INSTITUTION_MANAGE, 'web'));
    $delegate = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $institution = Institution::current();
    DB::commit();
    $runId = (string) Str::uuid();
    $basePayload = [
        'category' => 'strands',
        'name' => 'Catalog race fixture',
        'acronym' => 'CRF',
        'classification' => 'current',
        'aliases' => ['Race fixture'],
        'expected_version' => 0,
    ];

    foreach (['save-first', 'revoke-first'] as $order) {
        app(GrantInstitutionalSetupDelegation::class)->handle(
            $admin,
            $delegate,
            'Dedicated catalog concurrency fixture.',
            scopes: ['education_catalogs'],
        );
        $key = (string) Str::uuid();
        $auditCountBefore = DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')
            ->where('actor', (string) $delegate->getKey())->count();
        $saveInput = [
            'operation' => 'save',
            'actor_id' => (int) $delegate->getKey(),
            'target_id' => (int) $delegate->getKey(),
            'institution_id' => (int) $institution->getKey(),
            'payload' => [...$basePayload, 'name' => 'Catalog race '.$runId.' '.$order, 'idempotency_key' => $key],
            'start_barrier' => null,
            'hold_barrier' => null,
            'application_name' => '',
        ];
        $revokeInput = [
            'operation' => 'revoke',
            'actor_id' => (int) $admin->getKey(),
            'target_id' => (int) $delegate->getKey(),
            'institution_id' => (int) $institution->getKey(),
            'payload' => [],
            'start_barrier' => null,
            'hold_barrier' => null,
            'application_name' => '',
        ];
        $results = $order === 'save-first'
            ? runEducationCatalogRaceOrder($saveInput, $revokeInput)
            : runEducationCatalogRaceOrder($revokeInput, $saveInput);
        $entry = EducationCatalogEntry::query()->where('institution_id', $institution->getKey())
            ->where('name', 'Catalog race '.$runId.' '.$order)->first();
        $receipt = DB::table('education_catalog_command_receipts')->where('idempotency_key', $key)->first();
        $auditCount = DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')
            ->where('actor', (string) $delegate->getKey())->count();
        $activeDelegation = DB::table('institutional_setup_delegations')->where('recipient_id', $delegate->getKey())
            ->whereNull('revoked_at')->exists();

        expect($activeDelegation)->toBeFalse();

        if ($order === 'save-first') {
            expect(collect($results)->pluck('result')->all())->toBe(['saved', 'revoked'])
                ->and($entry)->not->toBeNull()
                ->and($receipt)->not->toBeNull()
                ->and($auditCount)->toBe($auditCountBefore + 1);
        } else {
            expect(collect($results)->pluck('result')->all())->toBe(['revoked', 'denied'])
                ->and($entry)->toBeNull()
                ->and($receipt)->toBeNull()
                ->and($auditCount)->toBe($auditCountBefore);
        }

        expect(fn () => app(SaveEducationCatalogEntry::class)->handle(
            [...$basePayload, 'idempotency_key' => $key],
            $delegate->fresh(),
            $institution->fresh(),
        ))->toThrow(AuthorizationException::class);
    }
});

test('PostgreSQL catalog save contends with real role demotion in both transaction orders', function (): void {
    assertEducationCatalogRaceDatabase();
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $admin->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::SETUP_INSTITUTION_MANAGE, 'web'));
    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $delegate = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institution = Institution::current();
    DB::commit();
    $runId = (string) Str::uuid();
    $basePayload = [
        'category' => 'strands',
        'name' => 'Role race fixture',
        'acronym' => 'RRF',
        'classification' => 'current',
        'aliases' => ['Role race fixture'],
        'expected_version' => 0,
    ];

    foreach (['save-first', 'demote-first'] as $order) {
        if (! $delegate->fresh(['roles'])->hasRole('guidance_counselor')) {
            app(SyncStaffRoles::class)->handle($hr, $delegate, ['guidance_counselor']);
        }
        app(GrantInstitutionalSetupDelegation::class)->handle(
            $admin,
            $delegate,
            'Dedicated catalog role-demotion race fixture.',
            scopes: ['education_catalogs'],
        );
        $key = (string) Str::uuid();
        $auditCountBefore = DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')
            ->where('actor', (string) $delegate->getKey())->count();
        $saveInput = [
            'operation' => 'save',
            'actor_id' => (int) $delegate->getKey(),
            'target_id' => (int) $delegate->getKey(),
            'institution_id' => (int) $institution->getKey(),
            'payload' => [...$basePayload, 'name' => 'Role race '.$runId.' '.$order, 'idempotency_key' => $key],
            'start_barrier' => null,
            'hold_barrier' => null,
            'application_name' => '',
        ];
        $demoteInput = [
            'operation' => 'demote',
            'actor_id' => (int) $hr->getKey(),
            'target_id' => (int) $delegate->getKey(),
            'institution_id' => (int) $institution->getKey(),
            'payload' => [],
            'start_barrier' => null,
            'hold_barrier' => null,
            'application_name' => '',
            'roles' => ['guidance_support_staff'],
        ];
        $results = $order === 'save-first'
            ? runEducationCatalogRaceOrder($saveInput, $demoteInput)
            : runEducationCatalogRaceOrder($demoteInput, $saveInput);
        $entry = EducationCatalogEntry::query()->where('institution_id', $institution->getKey())
            ->where('name', 'Role race '.$runId.' '.$order)->first();
        $receipt = DB::table('education_catalog_command_receipts')->where('idempotency_key', $key)->first();
        $auditCount = DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')
            ->where('actor', (string) $delegate->getKey())->count();
        $activeDelegation = DB::table('institutional_setup_delegations')->where('recipient_id', $delegate->getKey())
            ->whereNull('revoked_at')->exists();

        expect($delegate->fresh(['roles'])->hasRole('guidance_support_staff'))->toBeTrue()
            ->and($activeDelegation)->toBeFalse();
        if ($order === 'save-first') {
            expect(collect($results)->pluck('result')->all())->toBe(['saved', 'demoted'])
                ->and($entry)->not->toBeNull()
                ->and($receipt)->not->toBeNull()
                ->and($auditCount)->toBe($auditCountBefore + 1);
        } else {
            expect(collect($results)->pluck('result')->all())->toBe(['demoted', 'denied'])
                ->and($entry)->toBeNull()
                ->and($receipt)->toBeNull()
                ->and($auditCount)->toBe($auditCountBefore);
        }

        expect(fn () => app(SaveEducationCatalogEntry::class)->handle(
            [...$basePayload, 'idempotency_key' => $key],
            $delegate->fresh(),
            $institution->fresh(),
        ))->toThrow(AuthorizationException::class);
    }

    app(SyncStaffRoles::class)->handle($hr, $delegate, ['guidance_counselor']);
});

test('PostgreSQL catalog saves serialize with standalone role and lifecycle transitions', function (string $operation): void {
    assertEducationCatalogRaceDatabase();
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $delegate = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institution = Institution::current();
    DB::commit();

    foreach (['save-first', 'transition-first'] as $order) {
        if (! $delegate->fresh()->staffProfile->isActive()) {
            app(ActivateStaffAccount::class)->handle($hr, $delegate);
        }
        app(SyncStaffRoles::class)->handle($hr, $delegate, ['guidance_counselor', 'guidance_support_staff']);
        app(GrantInstitutionalSetupDelegation::class)->handle($admin, $delegate, 'Synthetic transition contention fixture.', scopes: ['education_catalogs']);
        $key = (string) Str::uuid();
        $name = 'Synthetic '.$operation.' '.$order.' '.$key;
        $save = [
            'operation' => 'save', 'actor_id' => (int) $delegate->id, 'target_id' => (int) $delegate->id,
            'institution_id' => (int) $institution->id,
            'payload' => ['category' => 'schools', 'name' => $name, 'aliases' => [], 'expected_version' => 0, 'idempotency_key' => $key],
            'start_barrier' => null, 'hold_barrier' => null, 'application_name' => '',
        ];
        $transition = [
            'operation' => $operation, 'actor_id' => (int) $hr->id, 'target_id' => (int) $delegate->id,
            'institution_id' => (int) $institution->id, 'payload' => [],
            'start_barrier' => null, 'hold_barrier' => null, 'application_name' => '',
        ];
        $results = $order === 'save-first'
            ? runEducationCatalogRaceOrder($save, $transition)
            : runEducationCatalogRaceOrder($transition, $save);
        expect(collect($results)->pluck('result')->all())->toBe($order === 'save-first' ? ['saved', 'authority_changed'] : ['authority_changed', 'denied'])
            ->and(EducationCatalogEntry::query()->where('name', $name)->exists())->toBe($order === 'save-first')
            ->and(DB::table('education_catalog_command_receipts')->where('idempotency_key', $key)->exists())->toBe($order === 'save-first')
            ->and(DB::table('institutional_setup_delegations')->where('recipient_id', $delegate->id)->whereNull('revoked_at')->exists())->toBeFalse();
    }
    if (! $delegate->fresh()->staffProfile->isActive()) {
        app(ActivateStaffAccount::class)->handle($hr, $delegate);
    }
    app(SyncStaffRoles::class)->handle($hr, $delegate, ['guidance_counselor']);
})->with(['assign_hr', 'sync_hr', 'revoke_eligible', 'deactivate']);

test('PostgreSQL catalog source and TA delegation writers serialize in both orders', function (string $operation): void {
    assertEducationCatalogRaceDatabase();
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $counselor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $delegate = User::query()->where('email', 'guidance.clerk@nexiam.test')->firstOrFail();
    $institution = Institution::current();
    app(GrantInstitutionalSetupDelegation::class)->handle(
        $admin,
        $delegate,
        'Catalog/TA source ordering fixture.',
        scopes: ['education_catalogs'],
    );
    DB::commit();

    foreach (['save-first', 'ta-first'] as $order) {
        if ($operation === 'grant_ta' && $delegate->fresh()->hasDirectPermission(CapabilityCatalog::GUIDANCE_SCORING_MANUAL)) {
            app(\App\Staffing\Actions\RevokeTestAdministratorCapabilities::class)->handle($counselor, $delegate);
        }
        if ($operation === 'revoke_ta' && ! $delegate->fresh()->hasDirectPermission(CapabilityCatalog::GUIDANCE_SCORING_MANUAL)) {
            app(\App\Staffing\Actions\GrantTestAdministratorCapabilities::class)->handle($counselor, $delegate);
        }

        $key = (string) Str::uuid();
        $name = 'Synthetic catalog/TA '.$operation.' '.$order.' '.$key;
        $save = [
            'operation' => 'save',
            'actor_id' => (int) $delegate->id,
            'target_id' => (int) $delegate->id,
            'institution_id' => (int) $institution->id,
            'payload' => [
                'category' => 'schools',
                'name' => $name,
                'aliases' => [],
                'expected_version' => 0,
                'idempotency_key' => $key,
            ],
            'start_barrier' => null,
            'hold_barrier' => null,
            'application_name' => '',
        ];
        $transition = [
            'operation' => $operation,
            'actor_id' => (int) $counselor->id,
            'target_id' => (int) $delegate->id,
            'institution_id' => (int) $institution->id,
            'payload' => [],
            'start_barrier' => null,
            'hold_barrier' => null,
            'application_name' => '',
        ];
        $results = $order === 'save-first'
            ? runEducationCatalogRaceOrder($save, $transition)
            : runEducationCatalogRaceOrder($transition, $save);

        expect(collect($results)->pluck('result')->all())->toBe($order === 'save-first'
            ? ['saved', 'authority_changed']
            : ['authority_changed', 'saved'])
            ->and(EducationCatalogEntry::query()->where('name', $name)->exists())->toBeTrue()
            ->and(DB::table('education_catalog_command_receipts')->where('idempotency_key', $key)->exists())->toBeTrue()
            ->and(DB::table('institutional_setup_delegations')->where('recipient_id', $delegate->id)->whereNull('revoked_at')->exists())->toBeTrue()
            ->and(app(\App\Authorization\CapabilityAuthorizer::class)->decideFresh(
                $delegate->fresh(),
                CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE,
                ['institution_id' => (int) $institution->id],
            )->allowed)->toBeTrue();

        if ($operation === 'grant_ta') {
            expect($delegate->fresh()->hasDirectPermission(CapabilityCatalog::GUIDANCE_SCORING_MANUAL))->toBeTrue();
        } else {
            expect($delegate->fresh()->hasDirectPermission(CapabilityCatalog::GUIDANCE_SCORING_MANUAL))->toBeFalse();
        }
    }
})->with(['grant_ta', 'revoke_ta']);


test('PostgreSQL catalog save serializes with standalone and batch staff creation fences', function (string $operation): void {
    assertEducationCatalogRaceDatabase();
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $delegate = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->firstOrFail();
    app(GrantInstitutionalSetupDelegation::class)->handle(
        $admin,
        $delegate,
        'Staff creation/catalog ordering fixture.',
        scopes: ['education_catalogs'],
    );
    DB::commit();

    foreach (['save-first', 'staff-first'] as $order) {
        $key = (string) Str::uuid();
        $name = 'Synthetic staff creation '.$operation.' '.$order.' '.$key;
        $save = [
            'operation' => 'save',
            'actor_id' => (int) $delegate->id,
            'target_id' => (int) $delegate->id,
            'institution_id' => (int) $institution->id,
            'payload' => [
                'category' => 'schools',
                'name' => $name,
                'aliases' => [],
                'expected_version' => 0,
                'idempotency_key' => $key,
            ],
            'start_barrier' => null,
            'hold_barrier' => null,
            'application_name' => '',
        ];
        $staffPayload = $operation === 'create_staff'
            ? [
                'identity' => ['first_name' => 'Fenced', 'last_name' => 'Create '.Str::lower(Str::random(8))],
                'email' => 'fenced-create-'.Str::lower(Str::random(8)).'@example.test',
                'office' => 'registrar',
                'roles' => ['registrar_clerk'],
                'program_codes' => [],
                'active_cycle_code' => $cycle->code,
            ]
            : [
                'destination_cycle_code' => $cycle->code,
                'voucher_mode' => 'standard_24h',
                'operation_id' => (string) Str::uuid(),
                'recipients' => [[
                    'operation_id' => (string) Str::uuid(),
                    'first_name' => 'Batch',
                    'last_name' => 'Fenced '.Str::lower(Str::random(8)),
                    'office' => 'registrar',
                    'roles' => ['registrar_clerk'],
                    'program_codes' => [],
                ]],
            ];
        $staff = [
            'operation' => $operation,
            'actor_id' => (int) $hr->id,
            'target_id' => (int) $delegate->id,
            'institution_id' => (int) $institution->id,
            'payload' => $staffPayload,
            'start_barrier' => null,
            'hold_barrier' => null,
            'application_name' => '',
        ];
        $results = $order === 'save-first'
            ? runEducationCatalogRaceOrder($save, $staff)
            : runEducationCatalogRaceOrder($staff, $save);

        $staffResult = $results[$order === 'save-first' ? 1 : 0];
        $created = User::query()->findOrFail($staffResult['user_id']);
        expect(collect($results)->pluck('result')->all())->toBe($order === 'save-first'
            ? ['saved', 'created']
            : ['created', 'saved'])
            ->and(EducationCatalogEntry::query()->where('name', $name)->exists())->toBeTrue()
            ->and(DB::table('education_catalog_command_receipts')->where('idempotency_key', $key)->exists())->toBeTrue()
            ->and($created->hasRole('registrar_clerk'))->toBeTrue()
            ->and((int) $created->staffProfile->institution_id)->toBe((int) $institution->id)
            ->and(DB::table('institutional_setup_delegations')->where('recipient_id', $delegate->id)->whereNull('revoked_at')->exists())->toBeTrue();
    }
})->with(['create_staff', 'batch_create']);
test('PostgreSQL revoking catalog delegation preserves a simultaneous independent catalog grant', function (): void {
    assertEducationCatalogRaceDatabase();
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $delegate = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $institution = Institution::current();
    DB::commit();
    foreach (['save-first', 'revoke-first'] as $order) {
        app(GrantInstitutionalSetupDelegation::class)->handle($admin, $delegate, 'Independent grant contention fixture.', scopes: ['education_catalogs']);
        $delegate->givePermissionTo(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE);
        $key = (string) Str::uuid();
        $save = [
            'operation' => 'save', 'actor_id' => (int) $delegate->id, 'target_id' => (int) $delegate->id,
            'institution_id' => (int) $institution->id,
            'payload' => ['category' => 'schools', 'name' => 'Synthetic independent '.$key, 'aliases' => [], 'expected_version' => 0, 'idempotency_key' => $key],
            'start_barrier' => null, 'hold_barrier' => null, 'application_name' => '',
        ];
        $revoke = [
            'operation' => 'revoke', 'actor_id' => (int) $admin->id, 'target_id' => (int) $delegate->id,
            'institution_id' => (int) $institution->id, 'payload' => [],
            'start_barrier' => null, 'hold_barrier' => null, 'application_name' => '',
        ];
        $results = $order === 'save-first'
            ? runEducationCatalogRaceOrder($save, $revoke)
            : runEducationCatalogRaceOrder($revoke, $save);
        expect(collect($results)->pluck('result')->all())->toBe($order === 'save-first' ? ['saved', 'revoked'] : ['revoked', 'saved'])
            ->and($delegate->fresh()->hasDirectPermission(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE))->toBeTrue()
            ->and(DB::table('education_catalog_command_receipts')->where('idempotency_key', $key)->exists())->toBeTrue()
            ->and(DB::table('institutional_setup_delegations')->where('recipient_id', $delegate->id)->whereNull('revoked_at')->exists())->toBeFalse();
    }
    $delegate->revokePermissionTo(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE);
});

test('PostgreSQL foreign-target denial does not wait for the foreign user row lock', function (): void {
    assertEducationCatalogRaceDatabase();
    seedE2Foundation();
    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $foreign = Institution::query()->create(['code' => 'FOREIGN-LOCK-'.Str::upper(Str::random(6)), 'name' => 'Synthetic foreign lock institution']);
    $target = User::factory()->create();
    $target->assignRole('guidance_clerk');
    StaffProfile::query()->create([
        'user_id' => $target->id, 'institution_id' => $foreign->id,
        'office' => 'guidance', 'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    DB::commit();
    $holder = DB::connection()->getPdo();
    $holder->beginTransaction();
    $holder->prepare('select id from users where id = ? for update')->execute([$target->id]);
    $worker = startEducationCatalogRaceWorker([
        'operation' => 'assign_hr', 'actor_id' => (int) $hr->id, 'target_id' => (int) $target->id,
        'institution_id' => (int) $hr->staffProfile->institution_id, 'payload' => [],
        'start_barrier' => null, 'hold_barrier' => null, 'application_name' => 'foreign-target-denial-'.Str::uuid(),
    ]);
    $worker->setTimeout(5);
    try {
        expect(finishEducationCatalogRaceWorkers([$worker]))->toBe([['result' => 'denied', 'class' => 'AuthorizationException']]);
    } finally {
        $holder->rollBack();
        if ($worker->isRunning()) {
            $worker->stop();
        }
    }
    expect($target->fresh()->hasRole('guidance_clerk'))->toBeTrue()
        ->and($target->fresh()->hasRole('hr_administrator'))->toBeFalse();
});
test('PostgreSQL catalog-bearing PunchIn is denied after Registrar deactivation and commits before it when ordered first', function (): void {
    assertEducationCatalogRaceDatabase();
    seedE2Foundation();
    config(['education_catalogs.intake_enabled' => true]);
    $institution = Institution::current();
    $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->firstOrFail();
    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $actor = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    if (! $actor->fresh()->staffProfile->isActive()) {
        app(ActivateStaffAccount::class)->handle($hr, $actor);
    }
    $entry = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->id,
        'category' => 'strands',
        'name' => 'Race strand '.Str::uuid(),
        'acronym' => 'RACE',
        'classification' => 'current',
        'aliases' => [],
        'is_active' => true,
        'version' => 1,
    ]);
    DB::table('education_catalog_source_crosswalks')->insert([
        'institution_id' => $institution->id,
        'education_catalog_entry_id' => $entry->id,
        'source_namespace' => 'application-suggestions.json#shs',
        'source_key' => 'legacy-strand-stem',
        'source_category' => 'strand',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::commit();

    foreach (['punch-in-first', 'deactivate-first'] as $order) {
        if (! $actor->fresh()->staffProfile->isActive()) {
            app(ActivateStaffAccount::class)->handle($hr, $actor);
        }
        $nameSuffix = (string) Str::uuid();
        $email = 'catalog-race-'.$nameSuffix.'@example.test';
        $payload = [
            'first_name' => 'Synthetic '.$nameSuffix,
            'last_name' => 'Walkin',
            'birthdate' => '2001-01-01',
            'sex' => 'female',
            'applicant_type' => 'new',
            'citizenship' => 'Filipino',
            'place_of_birth' => 'Tagudin',
            'contact_email' => $email,
            'last_school_enrolled' => 'Synthetic Senior High',
            'strand' => $entry->name,
            'education_catalog_entry_id' => (int) $entry->id,
            'education_catalog_entry_version' => 1,
            'education_catalog_choice' => 'listed',
            'shs_completion_status' => 'graduated',
            'shs_school_address' => 'Tagudin',
            'shs_completion_month' => 5,
            'shs_completion_year' => 2020,
            'program_preference_1_code' => 'BSIT',
            'program_preference_2_code' => 'BA-Psych',
            'indigenous_peoples_status' => 'no',
            'pwd_status' => 'no',
            'solo_parent_status' => 'no',
            'four_ps_status' => 'no',
        ];
        $auditBefore = DB::table('audit_events')->where('event_type', 'admission.walk_in_punched')
            ->where('actor', (string) $actor->id)->count();
        $identitiesBefore = ApplicantIdentity::query()->count();
        $challengesBefore = ApplicantAccessChallenge::query()->count();
        $attemptsBefore = AdmissionAttempt::query()->count();
        $punchIn = [
            'operation' => 'punch_in', 'actor_id' => (int) $actor->id, 'target_id' => (int) $actor->id,
            'institution_id' => (int) $institution->id, 'cycle_id' => (int) $cycle->id,
            'payload' => $payload, 'start_barrier' => null, 'hold_barrier' => null, 'application_name' => '',
        ];
        $deactivate = [
            'operation' => 'deactivate', 'actor_id' => (int) $hr->id, 'target_id' => (int) $actor->id,
            'institution_id' => (int) $institution->id, 'payload' => [],
            'start_barrier' => null, 'hold_barrier' => null, 'application_name' => '',
        ];
        $results = $order === 'punch-in-first'
            ? runEducationCatalogRaceOrder($punchIn, $deactivate)
            : runEducationCatalogRaceOrder($deactivate, $punchIn);
        $attempt = AdmissionAttempt::query()->where('contact_email', $email)->first();

        expect($actor->fresh()->staffProfile->isActive())->toBeFalse();
        if ($order === 'punch-in-first') {
            expect(collect($results)->pluck('result')->all())->toBe(['punched_in', 'authority_changed'])
                ->and($attempt)->not->toBeNull()
                ->and($attempt->education_catalog_entry_id)->toBe((int) $entry->id)
                ->and(ApplicantIdentity::query()->count())->toBe($identitiesBefore + 1)
                ->and(AdmissionAttempt::query()->count())->toBe($attemptsBefore + 1)
                ->and(DB::table('audit_events')->where('event_type', 'admission.walk_in_punched')
                    ->where('actor', (string) $actor->id)->count())->toBe($auditBefore + 1);
        } else {
            expect(collect($results)->pluck('result')->all())->toBe(['authority_changed', 'denied'])
                ->and($attempt)->toBeNull()
                ->and(ApplicantIdentity::query()->count())->toBe($identitiesBefore)
                ->and(AdmissionAttempt::query()->count())->toBe($attemptsBefore)
                ->and(ApplicantAccessChallenge::query()->count())->toBe($challengesBefore)
                ->and(DB::table('audit_events')->where('event_type', 'admission.walk_in_punched')
                    ->where('actor', (string) $actor->id)->count())->toBe($auditBefore);
        }
    }
    if (! $actor->fresh()->staffProfile->isActive()) {
        app(ActivateStaffAccount::class)->handle($hr, $actor);
    }

});

test('PostgreSQL accepted catalog amendment rechecks acceptance after the institution fence in both orders', function (): void {
    assertEducationCatalogRaceDatabase();
    seedE2Foundation();
    config(['education_catalogs.intake_enabled' => true]);
    $institution = Institution::current();
    $hr = User::query()->where('email', 'hr.admin@nexiam.test')->firstOrFail();
    $actor = User::factory()->create();
    StaffProfile::query()->create([
        'user_id' => $actor->id,
        'institution_id' => $institution->id,
        'office' => 'registrar',
        'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    $actor->givePermissionTo(
        Permission::findOrCreate(CapabilityCatalog::REGISTRAR_APPLICATIONS_CORRECT, 'web'),
        Permission::findOrCreate(CapabilityCatalog::REGISTRAR_APPLICATIONS_ACCEPT, 'web'),
    );
    $entry = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->id,
        'category' => 'strands',
        'name' => 'Accepted race strand '.Str::uuid(),
        'acronym' => 'ARS',
        'classification' => 'current',
        'aliases' => [],
        'is_active' => true,
        'version' => 1,
    ]);
    DB::table('education_catalog_source_crosswalks')->insert([
        'institution_id' => $institution->id,
        'education_catalog_entry_id' => $entry->id,
        'source_namespace' => 'application-suggestions.json#shs',
        'source_key' => 'legacy-strand-stem',
        'source_category' => 'strand',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->firstOrFail();
    $identity = ApplicantIdentity::query()->create([
        'institution_id' => $institution->id,
        'normalized_key' => hash('sha256', (string) Str::uuid()),
        'first_name' => 'Synthetic',
        'last_name' => 'Accepted race',
        'birthdate' => '2001-01-01',
        'sex' => 'female',
    ]);
    $attempt = AdmissionAttempt::query()->create([
        'applicant_identity_id' => $identity->id,
        'institution_id' => $institution->id,
        'academic_cycle_id' => $cycle->id,
        'reference_code' => 'ACCEPT-RACE-'.Str::uuid(),
        'status' => AdmissionAttempt::STATUS_ACCEPTED,
        'accepted_at' => now(),
        'applicant_type' => 'new',
        'strand' => 'Original accepted strand',
        'last_school_enrolled' => 'Synthetic Senior High',
        'shs_completion_status' => 'graduated',
        'shs_school_address' => 'Tagudin',
        'shs_completion_month' => 5,
        'shs_completion_year' => 2020,
        'program_preference_1_code' => 'BSIT',
        'program_preference_2_code' => 'BA-Psych',
    ]);
    DB::commit();

    foreach (['amendment-first', 'revoke-first'] as $order) {
        $actor->givePermissionTo(CapabilityCatalog::REGISTRAR_APPLICATIONS_ACCEPT);
        $before = $attempt->fresh();
        $auditBefore = DB::table('audit_events')->where('event_type', 'admission.accepted_amendment_authorized')
            ->where('actor', (string) $actor->id)->count();
        $amend = [
            'operation' => 'accepted_amendment', 'actor_id' => (int) $actor->id, 'target_id' => (int) $actor->id,
            'institution_id' => (int) $institution->id, 'attempt_id' => (int) $attempt->id,
            'expected_version' => (int) $before->version, 'reason' => 'Synthetic PostgreSQL acceptance race.',
            'payload' => [
                'strand' => $entry->name,
                'education_catalog_entry_id' => (int) $entry->id,
                'education_catalog_entry_version' => 1,
                'education_catalog_choice' => 'listed',
            ],
            'start_barrier' => null, 'hold_barrier' => null, 'application_name' => '',
        ];
        $revoke = [
            'operation' => 'revoke_acceptance', 'actor_id' => (int) $hr->id, 'target_id' => (int) $actor->id,
            'institution_id' => (int) $institution->id, 'payload' => [],
            'start_barrier' => null, 'hold_barrier' => null, 'application_name' => '',
        ];
        $results = $order === 'amendment-first'
            ? runEducationCatalogRaceOrder($amend, $revoke)
            : runEducationCatalogRaceOrder($revoke, $amend);
        $after = $attempt->fresh();

        expect($actor->fresh()->hasDirectPermission(CapabilityCatalog::REGISTRAR_APPLICATIONS_CORRECT))->toBeTrue()
            ->and($actor->fresh()->hasDirectPermission(CapabilityCatalog::REGISTRAR_APPLICATIONS_ACCEPT))->toBeFalse();
        if ($order === 'amendment-first') {
            expect(collect($results)->pluck('result')->all())->toBe(['amended', 'authority_changed'])
                ->and($after->status)->toBe(AdmissionAttempt::STATUS_ACCEPTED)
                ->and($after->strand)->toBe($entry->name)
                ->and($after->education_catalog_entry_id)->toBe((int) $entry->id)
                ->and((int) $after->version)->toBe((int) $before->version + 1)
                ->and(DB::table('audit_events')->where('event_type', 'admission.accepted_amendment_authorized')
                    ->where('actor', (string) $actor->id)->count())->toBe($auditBefore + 1);
        } else {
            expect(collect($results)->pluck('result')->all())->toBe(['authority_changed', 'denied'])
                ->and($after->strand)->toBe($before->strand)
                ->and($after->education_catalog_entry_id)->toBe($before->education_catalog_entry_id)
                ->and((int) $after->version)->toBe((int) $before->version)
                ->and(DB::table('audit_events')->where('event_type', 'admission.accepted_amendment_authorized')
                    ->where('actor', (string) $actor->id)->count())->toBe($auditBefore);
        }
    }
});
