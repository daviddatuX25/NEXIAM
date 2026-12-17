<?php

declare(strict_types=1);

use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Auth\StaffActivationVoucher;
use App\Models\Auth\StaffAuthenticationAttempt;
use App\Models\Auth\StaffAuthenticationState;
use App\Models\Auth\StaffTwoFactorRecoveryCode;
use App\Models\Foundation\AuditEvent;
use App\Models\Foundation\Institution;
use App\Models\StaffProfile;
use App\Models\User;
use App\Staffing\Actions\BootstrapFirstHrAccount;
use App\Staffing\Actions\RedeemStaffActivationVoucher;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;
use Symfony\Component\Process\Process;

if (getenv('NEXIAM_FIRST_HR_BOOTSTRAP_TESTS') !== '1') {
    return;
}

if (getenv('APP_ENV') !== 'testing'
    || getenv('NEXIAM_TEST_PIN_SQLITE') !== '0'
    || getenv('DB_CONNECTION') !== 'pgsql'
    || (getenv('DB_URL') !== false && getenv('DB_URL') !== '')
    || ! is_string(getenv('DB_DATABASE'))
    || ! str_starts_with((string) getenv('DB_DATABASE'), 'nexiam_first_hr_bootstrap_test_')) {
    throw new RuntimeException('First-HR bootstrap integration tests require an explicitly named disposable PostgreSQL database.');
}

function firstHrBootstrapAssertTestDatabase(): void
{
    $expected = (string) getenv('DB_DATABASE');
    if (DB::connection()->getDriverName() !== 'pgsql'
        || DB::connection()->getDatabaseName() !== $expected
        || DB::scalar('SELECT current_database()') !== $expected) {
        throw new RuntimeException('Refusing first-HR bootstrap tests outside the explicitly named disposable PostgreSQL database.');
    }
}

function firstHrBootstrapSetEnvironment(string $environment): void
{
    app()->detectEnvironment(static fn (): string => $environment);
    config(['app.env' => $environment]);
}

function firstHrBootstrapPrepareArtifactDirectory(): string
{
    if (! function_exists('posix_geteuid')) {
        throw new RuntimeException('First-HR bootstrap tests require POSIX owner verification.');
    }

    $uid = posix_geteuid();
    $storageRoot = storage_path('app');
    if (! is_dir($storageRoot) && ! @mkdir($storageRoot, 0755, true) && ! is_dir($storageRoot)) {
        throw new RuntimeException('Could not create the isolated test storage root.');
    }
    $privateRoot = storage_path('app/private');
    if (! is_dir($privateRoot) && ! @mkdir($privateRoot, 0700) && ! is_dir($privateRoot)) {
        throw new RuntimeException('Could not create the isolated private test directory.');
    }
    $artifactDirectory = storage_path('app/private/first-hr-bootstrap');
    if (! is_dir($artifactDirectory) && ! @mkdir($artifactDirectory, 0700) && ! is_dir($artifactDirectory)) {
        throw new RuntimeException('Could not create the isolated activation-artifact test directory.');
    }

    foreach ([$storageRoot, $privateRoot, $artifactDirectory] as $directory) {
        $stat = @lstat($directory);
        if (! is_array($stat)
            || is_link($directory)
            || (int) $stat['uid'] !== $uid
            || ($stat['mode'] & 0170000) !== 0040000) {
            throw new RuntimeException('The isolated test storage directory has unsafe ownership.');
        }
    }
    if (((@fileperms($storageRoot) ?: 0) & 0022) !== 0
        || ((@fileperms($privateRoot) ?: 0) & 0777) !== 0700
        || ((@fileperms($artifactDirectory) ?: 0) & 0777) !== 0700) {
        throw new RuntimeException('The isolated test storage directory permissions are not owner-only.');
    }

    return $artifactDirectory;
}

/** @return array<string, mixed> */
function firstHrBootstrapTestManifest(string $approvalReference): array
{
    firstHrBootstrapAssertTestDatabase();
    $connection = config('database.connections.pgsql');
    $server = DB::selectOne('SELECT host(inet_server_addr()) AS address');
    if (! is_array($connection) || ! is_string($server?->address)) {
        throw new RuntimeException('Could not resolve the isolated PostgreSQL target.');
    }

    return [
        'schema_version' => 1,
        'target' => [
            'environment' => 'production',
            'driver' => 'pgsql',
            'host' => strtolower((string) $connection['host']),
            'port' => (int) $connection['port'],
            'database' => (string) $connection['database'],
            'username' => (string) $connection['username'],
            'server_address' => $server->address,
        ],
        'institution' => [
            'code' => 'SYN-INST-001',
            'name' => 'Synthetic First HR Test Institution',
        ],
        'hr' => [
            'email' => 'first-hr-'.strtolower($approvalReference).'@example.test',
            'identity' => [
                'first_name' => 'Synthetic',
                'middle_name' => null,
                'last_name' => 'Bootstrap HR',
                'suffix' => null,
                'credentials' => null,
            ],
        ],
        'review' => [
            'approval_reference' => $approvalReference,
            'approver_reference' => 'isolated-test-reviewer',
            'source_reference' => 'isolated-test-manifest',
            'reviewed_at' => now()->toIso8601String(),
        ],
    ];
}

/** @param array<string, mixed> $manifest */
function firstHrBootstrapWriteManifest(array $manifest): string
{
    $path = tempnam(sys_get_temp_dir(), 'first-hr-bootstrap-');
    if (! is_string($path) || ! @chmod($path, 0600)) {
        throw new RuntimeException('Could not create the owner-only test manifest.');
    }

    $bytes = json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if (file_put_contents($path, $bytes) !== strlen($bytes) || ! @chmod($path, 0600)) {
        @unlink($path);
        throw new RuntimeException('Could not write the owner-only test manifest.');
    }

    return $path;
}

function firstHrBootstrapArtifactPath(string $digest): string
{
    return storage_path('app/private/first-hr-bootstrap/first-hr-'.$digest.'.json');
}

/** @return array<string, mixed> */
function firstHrBootstrapReadArtifact(string $path): array
{
    $bytes = file_get_contents($path);
    if (! is_string($bytes)) {
        throw new RuntimeException('The test activation artifact is unavailable.');
    }

    $artifact = json_decode($bytes, true, 32, JSON_THROW_ON_ERROR);
    if (! is_array($artifact)) {
        throw new RuntimeException('The test activation artifact is invalid.');
    }

    return $artifact;
}

/**
 * @return array{plan_digest: string, artifact_path: string, artifact: array<string, mixed>}
 */
function firstHrBootstrapApplyInitialManifest(string $manifestPath): array
{
    $previewStatus = Artisan::call('staffing:bootstrap-first-hr', ['manifest' => $manifestPath]);
    $previewOutput = Artisan::output();
    if ($previewStatus !== 0
        || preg_match('/^Plan digest: ([a-f0-9]{64})$/m', $previewOutput, $digestMatch) !== 1) {
        throw new RuntimeException('The initial isolated bootstrap did not produce a plan digest.');
    }

    $digest = $digestMatch[1];
    $applyStatus = Artisan::call('staffing:bootstrap-first-hr', [
        'manifest' => $manifestPath,
        '--apply' => true,
        '--confirm-digest' => $digest,
    ]);
    if ($applyStatus !== 0) {
        throw new RuntimeException('The initial isolated bootstrap did not commit.');
    }
    $artifactPath = firstHrBootstrapArtifactPath($digest);

    return [
        'plan_digest' => $digest,
        'artifact_path' => $artifactPath,
        'artifact' => firstHrBootstrapReadArtifact($artifactPath),
    ];
}

/**
 * @return array{plan_digest: string, artifact_path: string, artifact: array<string, mixed>}
 */
function firstHrBootstrapApplyRecovery(string $manifestPath, string $recoveryReference): array
{
    $options = [
        'manifest' => $manifestPath,
        '--recover' => true,
        '--recovery-reference' => $recoveryReference,
    ];
    $previewStatus = Artisan::call('staffing:bootstrap-first-hr', $options);
    $previewOutput = Artisan::output();
    if ($previewStatus !== 0
        || preg_match('/^Plan digest: ([a-f0-9]{64})$/m', $previewOutput, $digestMatch) !== 1) {
        throw new RuntimeException('The isolated activation recovery did not produce a plan digest.');
    }

    $digest = $digestMatch[1];
    $applyStatus = Artisan::call('staffing:bootstrap-first-hr', [
        ...$options,
        '--apply' => true,
        '--confirm-digest' => $digest,
    ]);
    if ($applyStatus !== 0) {
        throw new RuntimeException('The isolated activation recovery did not commit.');
    }
    $artifactPath = storage_path('app/private/first-hr-bootstrap/first-hr-reissue-'.$digest.'.json');

    return [
        'plan_digest' => $digest,
        'artifact_path' => $artifactPath,
        'artifact' => firstHrBootstrapReadArtifact($artifactPath),
    ];
}

/** @param list<string> $paths */
function firstHrBootstrapCleanupFiles(array $paths): void
{
    foreach ($paths as $path) {
        if (file_exists($path) || is_link($path)) {
            @unlink($path);
        }
    }
}

function firstHrBootstrapProcess(
    string $manifestPath,
    string $digest,
    ?string $applicationName = null,
    ?string $recoveryReference = null,
): Process {
    $pgsql = config('database.connections.pgsql');
    if (! is_array($pgsql)) {
        throw new RuntimeException('The isolated PostgreSQL connection is unavailable.');
    }
    $environment = [
        'APP_ENV' => 'production',
        'APP_KEY' => (string) config('app.key'),
        'NEXIAM_TEST_PIN_SQLITE' => '0',
        'DB_CONNECTION' => 'pgsql',
        'DB_URL' => '',
        'DB_HOST' => (string) $pgsql['host'],
        'DB_PORT' => (string) $pgsql['port'],
        'DB_DATABASE' => (string) $pgsql['database'],
        'DB_USERNAME' => (string) $pgsql['username'],
        'DB_PASSWORD' => (string) ($pgsql['password'] ?? ''),
        'DB_SSLMODE' => (string) ($pgsql['sslmode'] ?? 'prefer'),
    ];
    if ($applicationName !== null) {
        $environment['PGAPPNAME'] = $applicationName;
    }

    $command = [PHP_BINARY, base_path('artisan'), 'staffing:bootstrap-first-hr', $manifestPath];
    if ($recoveryReference !== null) {
        $command[] = '--recover';
        $command[] = '--recovery-reference='.$recoveryReference;
    }
    $command[] = '--apply';
    $command[] = '--confirm-digest='.$digest;

    return new Process($command, base_path(), $environment, timeout: 120);
}

function firstHrBootstrapIndependentWriterProcess(string $email, string $applicationName): Process
{
    $pgsql = config('database.connections.pgsql');
    if (! is_array($pgsql)) {
        throw new RuntimeException('The isolated PostgreSQL connection is unavailable.');
    }
    $environment = [
        'APP_ENV' => 'production',
        'APP_KEY' => (string) config('app.key'),
        'NEXIAM_TEST_PIN_SQLITE' => '0',
        'DB_CONNECTION' => 'pgsql',
        'DB_URL' => '',
        'DB_HOST' => (string) $pgsql['host'],
        'DB_PORT' => (string) $pgsql['port'],
        'DB_DATABASE' => (string) $pgsql['database'],
        'DB_USERNAME' => (string) $pgsql['username'],
        'DB_PASSWORD' => (string) ($pgsql['password'] ?? ''),
        'DB_SSLMODE' => (string) ($pgsql['sslmode'] ?? 'prefer'),
        'PGAPPNAME' => $applicationName,
        'NEXIAM_FIRST_HR_BOOTSTRAP_WRITER_EMAIL' => $email,
    ];
    $script = <<<'PHP'
try {
    require getcwd().'/vendor/autoload.php';
    $app = require getcwd().'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $expectedDatabase = (string) getenv('DB_DATABASE');
    $connection = Illuminate\Support\Facades\DB::connection();
    if (getenv('APP_ENV') !== 'production'
        || $connection->getDriverName() !== 'pgsql'
        || $connection->getDatabaseName() !== $expectedDatabase
        || ! str_starts_with($expectedDatabase, 'nexiam_first_hr_bootstrap_test_')) {
        throw new RuntimeException('Refusing independent writer outside the disposable PostgreSQL test database.');
    }
    Illuminate\Support\Facades\DB::table('users')->insert([
        'name' => 'Synthetic Concurrent Writer',
        'email' => (string) getenv('NEXIAM_FIRST_HR_BOOTSTRAP_WRITER_EMAIL'),
        'email_verified_at' => null,
        'password' => Illuminate\Support\Facades\Hash::make('not-a-real-test-password'),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    echo 'writer_committed';
} catch (Throwable) {
    fwrite(STDERR, 'writer_failed');
    exit(1);
}
PHP;

    return new Process([PHP_BINARY, '-r', $script], base_path(), $environment, timeout: 120);
}

function firstHrBootstrapTruncateDisposableDatabase(): void
{
    firstHrBootstrapAssertTestDatabase();
    $sql = <<<'SQL'
        SELECT public_tables.tablename
        FROM pg_catalog.pg_tables AS public_tables
        WHERE public_tables.schemaname = 'public'
          AND public_tables.tablename NOT IN ('migrations', 'managed_storage_capacity_measurements', 'managed_asset_allocation_sweeps')
          AND NOT EXISTS (
              SELECT 1
              FROM pg_catalog.pg_class AS c
              JOIN pg_catalog.pg_namespace AS n ON n.oid = c.relnamespace
              JOIN pg_catalog.pg_depend AS d
                ON d.classid = 'pg_class'::regclass
               AND d.objid = c.oid
               AND d.deptype = 'e'
              WHERE n.nspname = public_tables.schemaname
                AND c.relname = public_tables.tablename
          )
        ORDER BY public_tables.tablename
        SQL;
    $rows = DB::select($sql);
    $tables = [];
    foreach ($rows as $row) {
        $name = (string) $row->tablename;
        if (preg_match('/^[a-zA-Z0-9_]+$/D', $name) !== 1) {
            throw new RuntimeException('The disposable test database contains an unexpected table identifier.');
        }
        $tables[] = '"public"."'.str_replace('"', '""', $name).'"';
    }
    if ($tables !== []) {
        DB::statement('TRUNCATE TABLE '.implode(', ', $tables).' RESTART IDENTITY CASCADE');
    }
}

test('structured HR full-name length is preflighted at the users column boundary', function (): void {
    firstHrBootstrapAssertTestDatabase();
    $artifactDirectory = firstHrBootstrapPrepareArtifactDirectory();
    $valid = firstHrBootstrapTestManifest('name-boundary-255-'.bin2hex(random_bytes(4)));
    $valid['hr']['identity'] = [
        'first_name' => str_repeat('A', 100),
        'middle_name' => str_repeat('B', 100),
        'last_name' => str_repeat('C', 53),
        'suffix' => null,
        'credentials' => null,
    ];
    $invalid = $valid;
    $invalid['review']['approval_reference'] = 'name-boundary-256-'.bin2hex(random_bytes(4));
    $invalid['hr']['email'] = 'first-hr-name-boundary-256@example.test';
    $invalid['hr']['identity']['last_name'] = str_repeat('C', 54);
    $validPath = firstHrBootstrapWriteManifest($valid);
    $invalidPath = firstHrBootstrapWriteManifest($invalid);
    $artifactFilesBefore = glob($artifactDirectory.DIRECTORY_SEPARATOR.'*.json') ?: [];
    sort($artifactFilesBefore, SORT_STRING);

    try {
        firstHrBootstrapSetEnvironment('production');
        $plan = app(BootstrapFirstHrAccount::class)->preview($validPath);
        $invalidStatus = Artisan::call('staffing:bootstrap-first-hr', [
            'manifest' => $invalidPath,
            '--apply' => true,
            '--confirm-digest' => str_repeat('a', 64),
        ]);
        $artifactFilesAfter = glob($artifactDirectory.DIRECTORY_SEPARATOR.'*.json') ?: [];
        sort($artifactFilesAfter, SORT_STRING);

        expect($plan['plan_digest'])->toMatch('/^[a-f0-9]{64}$/D')
            ->and($invalidStatus)->toBe(1)
            ->and(Artisan::output())->not->toContain('first-hr-name-boundary-256@example.test')
            ->and($artifactFilesAfter)->toBe($artifactFilesBefore)
            ->and(User::query()->count())->toBe(0)
            ->and(Institution::query()->count())->toBe(0);
    } finally {
        firstHrBootstrapCleanupFiles([$validPath, $invalidPath]);
        firstHrBootstrapSetEnvironment('testing');
    }
});

test('first HR bootstrap creates an operator-issued single-use voucher and completes genuine first MFA enrollment', function (): void {
    firstHrBootstrapAssertTestDatabase();
    firstHrBootstrapPrepareArtifactDirectory();
    $manifestPath = firstHrBootstrapWriteManifest(firstHrBootstrapTestManifest('approved-bootstrap-test-'.bin2hex(random_bytes(4))));
    $artifactPath = '';

    try {
        firstHrBootstrapSetEnvironment('production');
        $previewStatus = Artisan::call('staffing:bootstrap-first-hr', ['manifest' => $manifestPath]);
        $previewOutput = Artisan::output();
        if ($previewStatus !== 0
            || preg_match('/^Plan digest: ([a-f0-9]{64})$/m', $previewOutput, $digestMatch) !== 1) {
            throw new RuntimeException('The isolated command did not produce a reviewed plan digest.');
        }
        $plan = ['plan_digest' => $digestMatch[1]];
        $status = Artisan::call('staffing:bootstrap-first-hr', [
            'manifest' => $manifestPath,
            '--apply' => true,
            '--confirm-digest' => $plan['plan_digest'],
        ]);
        $output = Artisan::output();
        $artifactPath = firstHrBootstrapArtifactPath($plan['plan_digest']);
        $artifact = firstHrBootstrapReadArtifact($artifactPath);
        $voucherData = $artifact['voucher'];
        $email = 'first-hr-'.strtolower(json_decode(file_get_contents($manifestPath), true)['review']['approval_reference']).'@example.test';
        $user = User::query()->where('email', $email)->firstOrFail();
        $profile = StaffProfile::query()->where('user_id', $user->getKey())->firstOrFail();
        $state = StaffAuthenticationState::query()->where('user_id', $user->getKey())->firstOrFail();
        $voucher = StaffActivationVoucher::query()->whereKey($voucherData['id'])->firstOrFail();
        $audit = AuditEvent::query()->where('event_type', 'staff.bootstrap.first_hr.completed')->firstOrFail();
        $auditJson = json_encode($audit->payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        $hrRole = Role::query()->where('name', 'hr_administrator')->firstOrFail();
        $actualGrants = $hrRole->permissions()->pluck('name')->sort()->values()->all();
        $expectedGrants = CapabilityCatalog::roleHelperGrants()['hr_administrator'];
        sort($expectedGrants, SORT_STRING);
        $expectedRoleGrants = CapabilityCatalog::roleHelperGrants();
        ksort($expectedRoleGrants, SORT_STRING);
        foreach ($expectedRoleGrants as &$roleGrants) {
            $roleGrants = array_values(array_unique($roleGrants));
            sort($roleGrants, SORT_STRING);
        }
        unset($roleGrants);
        $actualRoleGrants = [];
        foreach (Role::query()->with('permissions')->get() as $role) {
            $permissions = $role->permissions->pluck('name')->all();
            sort($permissions, SORT_STRING);
            $actualRoleGrants[$role->name] = $permissions;
        }
        ksort($actualRoleGrants, SORT_STRING);
        $userRoleNames = $user->getRoleNames()->all();
        sort($userRoleNames, SORT_STRING);
        expect($previewStatus)->toBe(0)
            ->and($previewOutput)->toContain('Plan digest: '.$plan['plan_digest'])
            ->and($previewOutput)->not->toContain($email);

        expect($status)->toBe(0)
            ->and($output)->toContain($plan['plan_digest'])
            ->and($output)->toContain($artifactPath)
            ->and($output)->not->toContain($email)
            ->and($output)->not->toContain($voucherData['token'])
            ->and($output)->not->toContain($voucherData['fallback_pin'])
            ->and($artifact['operation_id'])->toBe($plan['plan_digest'])
            ->and($artifact['setup_path'])->toBe('/staff/activate')
            ->and($artifact['target']['database'])->toBe((string) getenv('DB_DATABASE'))
            ->and(file_get_contents($artifactPath))->not->toContain($email)
            ->and(fileperms($artifactPath) & 0777)->toBe(0600)
            ->and(fileowner($artifactPath))->toBe(posix_geteuid())
            ->and($user->email_verified_at)->toBeNull()
            ->and($user->password)->not->toBe('')
            ->and(Hash::check($voucherData['token'], $user->password))->toBeFalse()
            ->and($profile->office)->toBe('admin')
            ->and((int) $profile->institution_id)->toBe((int) Institution::query()->value('id'))
            ->and($user->hasRole('hr_administrator'))->toBeTrue()
            ->and($state->mfa_required)->toBeTrue()
            ->and($state->mfa_exempt)->toBeFalse()
            ->and($state->password_set_at)->toBeNull()
            ->and($state->activation_completed_at)->toBeNull()
            ->and($state->two_factor_secret)->toBeNull()
            ->and($state->two_factor_confirmed_at)->toBeNull()
            ->and($state->pending_two_factor_secret)->toBeNull()
            ->and(StaffTwoFactorRecoveryCode::query()->where('user_id', $user->getKey())->exists())->toBeFalse()
            ->and($voucher->issuer_type)->toBe('bootstrap_operator')
            ->and($voucher->issued_by_user_id)->toBeNull()
            ->and($voucher->operator_reference)->toStartWith('os_uid:')
            ->and($voucher->issuer)->toBeNull()
            ->and($audit->actor)->toStartWith('bootstrap_operator:os_uid:')
            ->and($auditJson)->not->toContain($email)
            ->and($auditJson)->not->toContain($voucherData['token'])
            ->and($auditJson)->not->toContain($voucherData['fallback_pin'])
            ->and($actualGrants)->toBe($expectedGrants)
            ->and($actualRoleGrants)->toBe($expectedRoleGrants)
            ->and($userRoleNames)->toBe(['hr_administrator'])
            ->and(Role::query()->count())->toBe(count($expectedRoleGrants))
            ->and(DB::table('model_has_roles')->count())->toBe(1)
            ->and(DB::table('model_has_permissions')->count())->toBe(0)
            ->and(DB::table('permissions')->count())->toBe(count(array_unique(CapabilityCatalog::all())))
            ->and(DB::table('applicant_identities')->count())->toBe(0)
            ->and(DB::table('applicant_accounts')->count())->toBe(0)
            ->and(DB::table('admission_attempts')->count())->toBe(0);
        $replayStatus = Artisan::call('staffing:bootstrap-first-hr', [
            'manifest' => $manifestPath,
            '--apply' => true,
            '--confirm-digest' => $plan['plan_digest'],
        ]);
        expect($replayStatus)->toBe(1)
            ->and(Artisan::output())->not->toContain($email)
            ->and(User::query()->count())->toBe(1);

        firstHrBootstrapSetEnvironment('testing');
        Mail::fake();
        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:'.implode(':', str_split(bin2hex(random_bytes(12)), 4))]);
        $this->post('/staff/activate', [
            'reference' => $voucherData['public_reference'],
            'token' => $voucherData['token'],
        ])->assertRedirect('/staff/account-setup')->assertSessionHas('staff.pending_attempt_id');
        $setupResponse = $this->get('/staff/account-setup');
        $setupResponse->assertOk()->assertInertia(fn ($page) => $page
            ->component('Staff/AccountSetup')
            ->where('purpose', 'activation')
            ->where('phase', 'email_required')
            ->where('two_factor_required', true));
        $this->post('/staff/account-setup/email', ['email' => $email])->assertRedirect('/staff/account-setup');
        $recipientPassword = 'Recipient-chosen-Password-2026!';
        $this->post('/staff/account-setup/password', [
            'password' => $recipientPassword,
            'password_confirmation' => $recipientPassword,
        ])->assertRedirect('/staff/account-setup');
        $state->refresh();
        expect($state->password_set_at)->not->toBeNull()
            ->and($state->two_factor_confirmed_at)->toBeNull();

        $begin = $this->postJson('/staff/account-setup/two-factor')->assertOk();
        $secret = $begin->json('secret');
        expect($secret)->toBeString()->not->toBe('');
        $this->postJson('/staff/account-setup/two-factor/confirm', [
            'code' => (new Google2FA)->getCurrentOtp($secret),
        ])->assertOk()->assertJsonCount(8, 'recovery_codes');
        $state->refresh();
        expect($state->hasConfirmedTwoFactor())->toBeTrue()
            ->and($state->two_factor_secret)->toBe($secret)
            ->and($state->two_factor_confirmed_at)->not->toBeNull()
            ->and($state->pending_two_factor_secret)->toBeNull()
            ->and($user->fresh()->email_verified_at)->toBeNull();
        $this->post('/staff/account-setup/complete')->assertRedirect('/staff');
        $this->assertAuthenticatedAs($user);
        $this->get('/staff')->assertOk()->assertInertia(fn ($page) => $page->component('Staff/Home'));
        expect($state->fresh()->activation_completed_at)->not->toBeNull()
            ->and($user->fresh()->email_verified_at)->toBeNull();

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('login.store'), [
            'email' => $email,
            'password' => $recipientPassword,
        ])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $google2fa = new Google2FA;
        $nextTotp = $google2fa->oathTotp(
            $secret,
            max((int) $state->fresh()->two_factor_last_accepted_step + 1, $google2fa->getTimestamp()),
        );
        $this->post(route('two-factor.login.store'), ['code' => $nextTotp])->assertRedirect('/staff');
        $this->assertAuthenticatedAs($user);
        $this->get('/staff')->assertOk()->assertInertia(fn ($page) => $page->component('Staff/Home'));
        $this->get(route('staff.personnel.index'))->assertOk()->assertInertia(
            fn ($page) => $page->component('Staff/Personnel/Index'),
        );
        firstHrBootstrapSetEnvironment('production');
        $activatedRecoveryStatus = Artisan::call('staffing:bootstrap-first-hr', [
            'manifest' => $manifestPath,
            '--recover' => true,
            '--recovery-reference' => 'RECOVERY-ACTIVATED-'.strtoupper(bin2hex(random_bytes(4))),
        ]);
        expect($activatedRecoveryStatus)->toBe(1)
            ->and(Artisan::output())->not->toContain($email)
            ->and(StaffActivationVoucher::query()->count())->toBe(1);
        firstHrBootstrapSetEnvironment('testing');

        expect(fn () => app(RedeemStaffActivationVoucher::class)->handle(
            $voucherData['public_reference'],
            $voucherData['token'],
        ))->toThrow(RuntimeException::class);
    } finally {
        firstHrBootstrapCleanupFiles([$manifestPath, $artifactPath]);
        firstHrBootstrapSetEnvironment('testing');
    }
});

test('operator recovery reissues an expired interrupted activation without changing its original HR account', function (): void {
    firstHrBootstrapAssertTestDatabase();
    firstHrBootstrapPrepareArtifactDirectory();
    $manifest = firstHrBootstrapTestManifest('recovery-interrupted-'.bin2hex(random_bytes(4)));
    $manifestPath = firstHrBootstrapWriteManifest($manifest);
    $changedManifestPath = '';
    $initialArtifactPath = '';
    $reissueArtifactPath = '';

    try {
        firstHrBootstrapSetEnvironment('production');
        $initial = firstHrBootstrapApplyInitialManifest($manifestPath);
        $initialArtifactPath = $initial['artifact_path'];
        $initialVoucherData = $initial['artifact']['voucher'];
        $email = $manifest['hr']['email'];
        $user = User::query()->where('email', $email)->firstOrFail();
        $originalPasswordHash = $user->password;
        $profileId = $user->staffProfile()->value('id');
        $institutionId = (int) $user->staffProfile()->value('institution_id');
        $roleNames = $user->roles()->orderBy('name')->pluck('name')->all();
        $rolePermissionCount = DB::table('role_has_permissions')->count();

        firstHrBootstrapSetEnvironment('testing');
        $this->post('/staff/activate', [
            'reference' => $initialVoucherData['public_reference'],
            'token' => $initialVoucherData['token'],
        ])->assertRedirect('/staff/account-setup');
        $attempt = StaffAuthenticationAttempt::query()->whereKey(session('staff.pending_attempt_id'))->firstOrFail();
        $oldVoucher = StaffActivationVoucher::query()->whereKey($initialVoucherData['id'])->firstOrFail();
        $redeemedAt = $oldVoucher->redeemed_at;
        $expiredAt = now()->subMinute();
        $oldVoucher->forceFill(['expires_at' => $expiredAt])->save();
        $attempt->forceFill(['expires_at' => $expiredAt])->save();

        firstHrBootstrapSetEnvironment('production');
        $recoveryReference = 'RECOVERY-INTERRUPTED-'.strtoupper(bin2hex(random_bytes(4)));
        $reissue = firstHrBootstrapApplyRecovery($manifestPath, $recoveryReference);
        $reissueOutput = Artisan::output();
        $reissueArtifactPath = $reissue['artifact_path'];
        $newVoucherData = $reissue['artifact']['voucher'];
        $newVoucherRecord = StaffActivationVoucher::query()->whereKey($newVoucherData['id'])->firstOrFail();
        $oldVoucher->refresh();
        $attempt->refresh();
        $state = StaffAuthenticationState::query()->where('user_id', $user->getKey())->firstOrFail();
        $reissueAudit = AuditEvent::query()->where('event_type', 'staff.bootstrap.first_hr.activation_reissued')->firstOrFail();
        $reissuePayload = json_encode($reissueAudit->payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        expect($oldVoucher->redeemed_at)->not->toBeNull()
            ->and($oldVoucher->redeemed_at->equalTo($redeemedAt))->toBeTrue()
            ->and($oldVoucher->expires_at->isPast())->toBeTrue()
            ->and($oldVoucher->revoked_at)->not->toBeNull()
            ->and($attempt->isRevoked())->toBeTrue()
            ->and($attempt->completed_at)->toBeNull()
            ->and($newVoucherData['purpose'])->toBe('activation')
            ->and($newVoucherRecord->issuer_type)->toBe('bootstrap_operator')
            ->and($newVoucherRecord->issued_by_user_id)->toBeNull()
            ->and($newVoucherRecord->operator_reference)->toContain($recoveryReference)
            ->and($newVoucherData['public_reference'])->not->toBe($initialVoucherData['public_reference'])
            ->and($newVoucherData['expires_at'])->not->toBe('')
            ->and($state->activation_completed_at)->toBeNull()
            ->and($state->password_set_at)->toBeNull()
            ->and($state->two_factor_secret)->toBeNull()
            ->and($user->fresh()->password)->toBe($originalPasswordHash)
            ->and((int) $user->staffProfile()->value('id'))->toBe((int) $profileId)
            ->and((int) $user->staffProfile()->value('institution_id'))->toBe($institutionId)
            ->and($user->roles()->orderBy('name')->pluck('name')->all())->toBe($roleNames)
            ->and(DB::table('role_has_permissions')->count())->toBe($rolePermissionCount)
            ->and(User::query()->count())->toBe(1)
            ->and(Institution::query()->count())->toBe(1)
            ->and(Role::query()->count())->toBe(count(CapabilityCatalog::roleHelperGrants()))
            ->and(StaffActivationVoucher::query()->count())->toBe(2)
            ->and($reissueAudit->actor)->toStartWith('bootstrap_operator:os_uid:')
            ->and($reissueAudit->payload['original_operation_id'])->toBe($initial['plan_digest'])
            ->and($reissueAudit->payload['recovery_reference'])->toBe($recoveryReference)
            ->and($reissueAudit->payload['voucher_issuer_type'])->toBe('bootstrap_operator')
            ->and($reissuePayload)->not->toContain($email)
            ->and($reissuePayload)->not->toContain($newVoucherData['token'])
            ->and($reissueOutput)->not->toContain($email)
            ->and($reissueOutput)->not->toContain($newVoucherData['token'])
            ->and($reissueOutput)->not->toContain($newVoucherData['fallback_pin'])
            ->and($reissuePayload)->not->toContain($newVoucherData['fallback_pin'])
            ->and(fileperms($reissueArtifactPath) & 0777)->toBe(0600)
            ->and(fileowner($reissueArtifactPath))->toBe(posix_geteuid());

        $replayStatus = Artisan::call('staffing:bootstrap-first-hr', [
            'manifest' => $manifestPath,
            '--recover' => true,
            '--recovery-reference' => $recoveryReference,
        ]);
        expect($replayStatus)->toBe(1)
            ->and(Artisan::output())->not->toContain($email)
            ->and(StaffActivationVoucher::query()->count())->toBe(2)
            ->and(AuditEvent::query()->where('event_type', 'staff.bootstrap.first_hr.activation_reissued')->count())->toBe(1);

        $changed = $manifest;
        $changed['institution']['name'] = 'Changed institution target';
        $changedManifestPath = firstHrBootstrapWriteManifest($changed);
        $changedStatus = Artisan::call('staffing:bootstrap-first-hr', [
            'manifest' => $changedManifestPath,
            '--recover' => true,
            '--recovery-reference' => 'RECOVERY-CHANGED-'.strtoupper(bin2hex(random_bytes(4))),
        ]);
        expect($changedStatus)->toBe(1)
            ->and(Artisan::output())->not->toContain('Changed institution target')
            ->and(StaffActivationVoucher::query()->count())->toBe(2);
    } finally {
        firstHrBootstrapCleanupFiles([$manifestPath, $changedManifestPath, $initialArtifactPath, $reissueArtifactPath]);
        firstHrBootstrapSetEnvironment('testing');
    }
});

test('activation recovery preserves a confirmed factor and requires its normal MFA challenge', function (): void {
    firstHrBootstrapAssertTestDatabase();
    firstHrBootstrapPrepareArtifactDirectory();
    $manifest = firstHrBootstrapTestManifest('recovery-factor-'.bin2hex(random_bytes(4)));
    $manifestPath = firstHrBootstrapWriteManifest($manifest);
    $initialArtifactPath = '';
    $reissueArtifactPath = '';

    try {
        firstHrBootstrapSetEnvironment('production');
        $initial = firstHrBootstrapApplyInitialManifest($manifestPath);
        $initialArtifactPath = $initial['artifact_path'];
        $initialVoucher = $initial['artifact']['voucher'];
        $email = $manifest['hr']['email'];
        $user = User::query()->where('email', $email)->firstOrFail();
        $password = 'Recipient-chosen-Password-2026!';

        firstHrBootstrapSetEnvironment('testing');
        Mail::fake();
        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:'.implode(':', str_split(bin2hex(random_bytes(12)), 4))]);
        $this->post('/staff/activate', [
            'reference' => $initialVoucher['public_reference'],
            'token' => $initialVoucher['token'],
        ])->assertRedirect('/staff/account-setup');
        $this->post('/staff/account-setup/email', ['email' => $email])->assertRedirect('/staff/account-setup');
        $this->post('/staff/account-setup/password', [
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect('/staff/account-setup');
        $enrollment = $this->postJson('/staff/account-setup/two-factor')->assertOk();
        $secret = $enrollment->json('secret');
        $this->postJson('/staff/account-setup/two-factor/confirm', [
            'code' => (new Google2FA)->getCurrentOtp($secret),
        ])->assertOk()->assertJsonCount(8, 'recovery_codes');

        $attempt = StaffAuthenticationAttempt::query()->whereKey(session('staff.pending_attempt_id'))->firstOrFail();
        $state = StaffAuthenticationState::query()->where('user_id', $user->getKey())->firstOrFail();
        $factorGeneration = $state->two_factor_generation;
        $recoveryGeneration = $state->recovery_generation;
        $factorConfirmedAt = $state->two_factor_confirmed_at;
        $lastAcceptedStep = $state->two_factor_last_accepted_step;
        $recoveryDigests = DB::table('staff_two_factor_recovery_codes')
            ->where('user_id', $user->getKey())
            ->orderBy('id')
            ->pluck('code_digest')
            ->all();
        $voucher = StaffActivationVoucher::query()->whereKey($initialVoucher['id'])->firstOrFail();
        $expiredAt = now()->subMinute();
        $voucher->forceFill(['expires_at' => $expiredAt])->save();
        $attempt->forceFill(['expires_at' => $expiredAt])->save();
        expect($state->activation_completed_at)->toBeNull()
            ->and($state->hasConfirmedTwoFactor())->toBeTrue()
            ->and($attempt->phase)->toBe('ready_to_complete')
            ->and($attempt->completed_at)->toBeNull();

        $this->travel(11)->minutes();
        firstHrBootstrapSetEnvironment('production');
        $recoveryReference = 'RECOVERY-FACTOR-'.strtoupper(bin2hex(random_bytes(4)));
        $reissue = firstHrBootstrapApplyRecovery($manifestPath, $recoveryReference);
        $reissueArtifactPath = $reissue['artifact_path'];
        $newVoucher = $reissue['artifact']['voucher'];
        $state->refresh();
        $attempt->refresh();
        $voucher->refresh();
        expect($state->activation_completed_at)->toBeNull()
            ->and($state->two_factor_secret)->toBe($secret)
            ->and($state->two_factor_confirmed_at->equalTo($factorConfirmedAt))->toBeTrue()
            ->and($state->two_factor_generation)->toBe($factorGeneration)
            ->and($state->recovery_generation)->toBe($recoveryGeneration)
            ->and((int) $state->two_factor_last_accepted_step)->toBe((int) $lastAcceptedStep)
            ->and($voucher->redeemed_at)->not->toBeNull()
            ->and($voucher->revoked_at)->not->toBeNull()
            ->and($attempt->isRevoked())->toBeTrue()
            ->and(DB::table('staff_two_factor_recovery_codes')->where('user_id', $user->getKey())
                ->orderBy('id')->pluck('code_digest')->all())->toBe($recoveryDigests)
            ->and(User::query()->count())->toBe(1)
            ->and(Institution::query()->count())->toBe(1)
            ->and(Role::query()->count())->toBe(count(CapabilityCatalog::roleHelperGrants()));

        firstHrBootstrapSetEnvironment('testing');
        $this->post('/staff/activate', [
            'reference' => $newVoucher['public_reference'],
            'token' => $newVoucher['token'],
        ])->assertRedirect('/staff/account-setup');
        $this->post('/staff/account-setup/email', ['email' => $email])->assertRedirect('/staff/account-setup');
        $this->post('/staff/account-setup/password', [
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect('/staff/account-setup');
        $this->get('/staff/account-setup')->assertRedirect(route('two-factor.login'));
        $this->get('/two-factor-challenge')->assertInertia(fn ($page) => $page->component('Auth/TwoFactorChallenge'));
        $google2fa = new Google2FA;
        $nextTotp = $google2fa->oathTotp(
            $secret,
            max((int) $state->fresh()->two_factor_last_accepted_step + 1, $google2fa->getTimestamp()),
        );
        $this->post(route('two-factor.login.store'), ['code' => $nextTotp])
            ->assertRedirect('/staff/account-setup');
        $this->post('/staff/account-setup/complete')->assertRedirect('/staff');
        $this->assertAuthenticatedAs($user);
        $this->get(route('staff.personnel.index'))->assertOk()->assertInertia(
            fn ($page) => $page->component('Staff/Personnel/Index'),
        );
    } finally {
        firstHrBootstrapCleanupFiles([$manifestPath, $initialArtifactPath, $reissueArtifactPath]);
        firstHrBootstrapSetEnvironment('testing');
    }
});

test('concurrent recovery operations serialize without duplicating vouchers or changing the original account', function (): void {
    firstHrBootstrapAssertTestDatabase();
    firstHrBootstrapPrepareArtifactDirectory();
    $manifestPath = firstHrBootstrapWriteManifest(firstHrBootstrapTestManifest('recovery-race-'.bin2hex(random_bytes(4))));
    $initialArtifactPath = '';
    $recoveryArtifactPaths = [];
    $processes = [];

    try {
        firstHrBootstrapSetEnvironment('production');
        $initial = firstHrBootstrapApplyInitialManifest($manifestPath);
        $initialArtifactPath = $initial['artifact_path'];
        $user = User::query()->where('email', json_decode(file_get_contents($manifestPath), true)['hr']['email'])->firstOrFail();
        StaffActivationVoucher::query()->whereKey($initial['artifact']['voucher']['id'])
            ->update(['expires_at' => now()->subMinute()]);

        DB::commit();
        $bootstrap = app(BootstrapFirstHrAccount::class);
        $firstReference = 'RECOVERY-RACE-A-'.strtoupper(bin2hex(random_bytes(4)));
        $secondReference = 'RECOVERY-RACE-B-'.strtoupper(bin2hex(random_bytes(4)));
        $firstPlan = $bootstrap->previewReissue($manifestPath, $firstReference);
        $secondPlan = $bootstrap->previewReissue($manifestPath, $secondReference);
        $recoveryArtifactPaths = [
            storage_path('app/private/first-hr-bootstrap/first-hr-reissue-'.$firstPlan['plan_digest'].'.json'),
            storage_path('app/private/first-hr-bootstrap/first-hr-reissue-'.$secondPlan['plan_digest'].'.json'),
        ];

        DB::beginTransaction();
        DB::select('SELECT pg_advisory_xact_lock(?, ?)', [1_344_146_498, 1]);
        $firstAppName = 'first_hr_recovery_a_'.substr($firstPlan['plan_digest'], 0, 12);
        $secondAppName = 'first_hr_recovery_b_'.substr($secondPlan['plan_digest'], 0, 12);
        $processes = [
            firstHrBootstrapProcess($manifestPath, $firstPlan['plan_digest'], $firstAppName, $firstReference),
            firstHrBootstrapProcess($manifestPath, $secondPlan['plan_digest'], $secondAppName, $secondReference),
        ];
        foreach ($processes as $process) {
            $process->start();
        }

        $deadline = microtime(true) + 30;
        while (microtime(true) < $deadline
            && (! file_exists($recoveryArtifactPaths[0]) || ! file_exists($recoveryArtifactPaths[1]))) {
            usleep(10_000);
        }
        $waiting = 0;
        while (microtime(true) < $deadline && $waiting < 2) {
            $waiting = (int) DB::scalar(
                'SELECT count(*) FROM pg_catalog.pg_stat_activity WHERE application_name IN (?, ?) AND wait_event_type = ? AND wait_event = ?',
                [$firstAppName, $secondAppName, 'Lock', 'advisory'],
            );
            if ($waiting < 2) {
                usleep(10_000);
            }
        }
        expect(file_exists($recoveryArtifactPaths[0]))->toBeTrue()
            ->and(file_exists($recoveryArtifactPaths[1]))->toBeTrue()
            ->and($waiting)->toBe(2)
            ->and($processes[0]->isRunning())->toBeTrue()
            ->and($processes[1]->isRunning())->toBeTrue()
            ->and(User::query()->count())->toBe(1);

        DB::commit();
        foreach ($processes as $process) {
            $process->wait();
        }

        $successes = collect($processes)->filter(static fn (Process $process): bool => $process->getExitCode() === 0)->count();
        expect($successes)->toBe(1)
            ->and(User::query()->count())->toBe(1)
            ->and(Institution::query()->count())->toBe(1)
            ->and(StaffProfile::query()->count())->toBe(1)
            ->and(Role::query()->count())->toBe(count(CapabilityCatalog::roleHelperGrants()))
            ->and(StaffActivationVoucher::query()->where('user_id', $user->getKey())->count())->toBe(2)
            ->and(AuditEvent::query()->where('event_type', 'staff.bootstrap.first_hr.activation_reissued')->count())->toBe(1)
            ->and(StaffAuthenticationState::query()->where('user_id', $user->getKey())->value('activation_completed_at'))->toBeNull();

        firstHrBootstrapTruncateDisposableDatabase();
    } finally {
        foreach ($processes as $process) {
            if ($process->isRunning()) {
                $process->stop(1);
            }
        }
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        if (User::query()->count() > 0 || Institution::query()->count() > 0) {
            firstHrBootstrapTruncateDisposableDatabase();
        }
        firstHrBootstrapCleanupFiles([$manifestPath, $initialArtifactPath, ...$recoveryArtifactPaths]);
        firstHrBootstrapSetEnvironment('testing');
    }
});

test('bootstrap refuses a private manifest beneath an unrelated user-owned ancestor', function (): void {
    firstHrBootstrapAssertTestDatabase();
    $artifactDirectory = firstHrBootstrapPrepareArtifactDirectory();
    if (! function_exists('posix_geteuid') || ! function_exists('chown')) {
        $this->markTestSkipped('This environment cannot create an untrusted-owned ancestor for the negative test.');
    }

    $effectiveUserId = posix_geteuid();
    $untrustedUserId = $effectiveUserId === 65534 ? 1 : 65534;
    if (! is_int($effectiveUserId) || in_array($untrustedUserId, [0, $effectiveUserId], true)) {
        $this->markTestSkipped('This environment cannot select an untrusted owner for the negative test.');
    }

    $parentDirectory = $artifactDirectory.'/ancestor-owner-'.bin2hex(random_bytes(6));
    if (! @mkdir($parentDirectory, 0700)) {
        throw new RuntimeException('Could not create the untrusted-owner test directory.');
    }
    $manifestPath = $parentDirectory.'/manifest.json';
    $manifest = firstHrBootstrapTestManifest('untrusted-owner-'.bin2hex(random_bytes(4)));
    $email = (string) $manifest['hr']['email'];

    try {
        $bytes = json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        if (file_put_contents($manifestPath, $bytes) !== strlen($bytes) || ! @chmod($manifestPath, 0600)) {
            throw new RuntimeException('Could not create the private untrusted-owner test manifest.');
        }

        if (! @chown($parentDirectory, $untrustedUserId)) {
            $this->markTestSkipped('The test process cannot chown a directory to an unrelated owner.');
        }
        if (! @chmod($parentDirectory, 0755)) {
            $this->markTestSkipped('The test process cannot set the untrusted-owned ancestor to mode 0755.');
        }

        firstHrBootstrapSetEnvironment('production');
        $status = Artisan::call('staffing:bootstrap-first-hr', ['manifest' => $manifestPath]);
        expect($status)->toBe(1)
            ->and(Artisan::output())->not->toContain($email)
            ->and(User::query()->count())->toBe(0)
            ->and(Institution::query()->count())->toBe(0);
    } finally {
        firstHrBootstrapSetEnvironment('testing');
        @chmod($parentDirectory, 0700);
        @chown($parentDirectory, $effectiveUserId);
        firstHrBootstrapCleanupFiles([$manifestPath]);
        @rmdir($parentDirectory);
    }
});

test('occupied targets and stale plans are refused without bootstrap writes', function (): void {
    firstHrBootstrapAssertTestDatabase();
    firstHrBootstrapPrepareArtifactDirectory();
    $manifestPath = firstHrBootstrapWriteManifest(firstHrBootstrapTestManifest('occupied-test-'.bin2hex(random_bytes(4))));
    $invalidManifestPath = '';
    $wrongManifestPath = '';
    $wrongInstitutionManifestPath = '';
    $staleManifestPath = '';

    try {
        firstHrBootstrapSetEnvironment('production');
        $invalidManifest = firstHrBootstrapTestManifest('invalid-input-'.bin2hex(random_bytes(4)));
        $invalidManifest['password'] = 'not-a-real-secret-test-value';
        $invalidManifestPath = firstHrBootstrapWriteManifest($invalidManifest);
        $invalidStatus = Artisan::call('staffing:bootstrap-first-hr', ['manifest' => $invalidManifestPath]);
        expect($invalidStatus)->toBe(1)
            ->and(Artisan::output())->not->toContain('not-a-real-secret-test-value')
            ->and(Artisan::output())->not->toContain('example.test')
            ->and(User::query()->count())->toBe(0)
            ->and(Institution::query()->count())->toBe(0);

        $wrongTarget = firstHrBootstrapTestManifest('wrong-target-'.bin2hex(random_bytes(4)));
        $wrongTarget['target']['database'] .= '-wrong';
        $wrongManifestPath = firstHrBootstrapWriteManifest($wrongTarget);
        $wrongTargetStatus = Artisan::call('staffing:bootstrap-first-hr', ['manifest' => $wrongManifestPath]);
        expect($wrongTargetStatus)->toBe(1)
            ->and(Artisan::output())->not->toContain('example.test')
            ->and(User::query()->count())->toBe(0)
            ->and(Institution::query()->count())->toBe(0);

        $wrongInstitution = firstHrBootstrapTestManifest('wrong-institution-code-'.bin2hex(random_bytes(4)));
        $wrongInstitution['institution']['code'] = 'BOOTSTRAP-TEST-001';
        $wrongInstitutionManifestPath = firstHrBootstrapWriteManifest($wrongInstitution);
        $artifactFilesBeforeWrongInstitution = glob(storage_path('app/private/first-hr-bootstrap/*.json')) ?: [];
        sort($artifactFilesBeforeWrongInstitution, SORT_STRING);
        $wrongInstitutionPreviewStatus = Artisan::call('staffing:bootstrap-first-hr', [
            'manifest' => $wrongInstitutionManifestPath,
        ]);
        $wrongInstitutionPreviewOutput = Artisan::output();
        $wrongInstitutionApplyStatus = Artisan::call('staffing:bootstrap-first-hr', [
            'manifest' => $wrongInstitutionManifestPath,
            '--apply' => true,
            '--confirm-digest' => str_repeat('a', 64),
        ]);
        $wrongInstitutionApplyOutput = Artisan::output();
        $artifactFilesAfterWrongInstitution = glob(storage_path('app/private/first-hr-bootstrap/*.json')) ?: [];
        sort($artifactFilesAfterWrongInstitution, SORT_STRING);
        expect($wrongInstitutionPreviewStatus)->toBe(1)
            ->and($wrongInstitutionApplyStatus)->toBe(1)
            ->and($wrongInstitutionPreviewOutput)->not->toContain($wrongInstitution['hr']['email'])
            ->and($wrongInstitutionApplyOutput)->not->toContain($wrongInstitution['hr']['email'])
            ->and($wrongInstitutionPreviewOutput)->not->toContain($wrongInstitution['institution']['code'])
            ->and($wrongInstitutionApplyOutput)->not->toContain($wrongInstitution['institution']['code'])
            ->and($artifactFilesAfterWrongInstitution)->toBe($artifactFilesBeforeWrongInstitution)
            ->and(User::query()->count())->toBe(0)
            ->and(Institution::query()->count())->toBe(0)
            ->and(Role::query()->count())->toBe(0)
            ->and(DB::table('permissions')->count())->toBe(0);

        $bootstrap = app(BootstrapFirstHrAccount::class);
        $plan = $bootstrap->preview($manifestPath);
        $artifactPath = firstHrBootstrapArtifactPath($plan['plan_digest']);
        $occupiedContent = 'non-secret test sentinel';
        file_put_contents($artifactPath, $occupiedContent, LOCK_EX);
        chmod($artifactPath, 0600);

        $status = Artisan::call('staffing:bootstrap-first-hr', ['manifest' => $manifestPath]);
        expect($status)->toBe(1)
            ->and(Artisan::output())->not->toContain('example.test')
            ->and(file_get_contents($artifactPath))->toBe($occupiedContent)
            ->and(User::query()->count())->toBe(0)
            ->and(Institution::query()->count())->toBe(0);

        firstHrBootstrapCleanupFiles([$artifactPath]);
        $changed = firstHrBootstrapTestManifest('stale-test-'.bin2hex(random_bytes(4)));
        $staleManifestPath = firstHrBootstrapWriteManifest($changed);
        $stalePlan = $bootstrap->preview($staleManifestPath);
        $changed['institution']['name'] = 'Changed synthetic test institution';
        file_put_contents($staleManifestPath, json_encode($changed, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        chmod($staleManifestPath, 0600);
        $staleStatus = Artisan::call('staffing:bootstrap-first-hr', [
            'manifest' => $staleManifestPath,
            '--apply' => true,
            '--confirm-digest' => $stalePlan['plan_digest'],
        ]);
        expect($staleStatus)->toBe(1)
            ->and(Artisan::output())->not->toContain('Changed synthetic test institution')
            ->and(User::query()->count())->toBe(0)
            ->and(Institution::query()->count())->toBe(0);
    } finally {
        firstHrBootstrapCleanupFiles([
            $manifestPath,
            $invalidManifestPath,
            $wrongManifestPath,
            $wrongInstitutionManifestPath,
            $staleManifestPath,
            $artifactPath,
        ]);
        firstHrBootstrapSetEnvironment('testing');
    }
});

test('an aborted bootstrap rolls back every database row but preserves the durable orphan artifact', function (): void {
    firstHrBootstrapAssertTestDatabase();
    firstHrBootstrapPrepareArtifactDirectory();
    $manifestPath = firstHrBootstrapWriteManifest(firstHrBootstrapTestManifest('rollback-test-'.bin2hex(random_bytes(4))));
    $artifactPath = '';

    try {
        firstHrBootstrapSetEnvironment('production');
        $plan = app(BootstrapFirstHrAccount::class)->preview($manifestPath);
        $artifactPath = firstHrBootstrapArtifactPath($plan['plan_digest']);
        $recorder = Mockery::mock(RecordAuditEvent::class);
        $recorder->shouldReceive('handle')->once()->andThrow(new RuntimeException('synthetic audit failure'));
        $this->app->instance(RecordAuditEvent::class, $recorder);

        $status = Artisan::call('staffing:bootstrap-first-hr', [
            'manifest' => $manifestPath,
            '--apply' => true,
            '--confirm-digest' => $plan['plan_digest'],
        ]);
        $output = Artisan::output();
        $artifact = firstHrBootstrapReadArtifact($artifactPath);
        expect($status)->toBe(1)
            ->and($output)->not->toContain($artifact['voucher']['token'])
            ->and($output)->not->toContain($artifact['voucher']['fallback_pin'])
            ->and(fileperms($artifactPath) & 0777)->toBe(0600)
            ->and(User::query()->count())->toBe(0)
            ->and(Institution::query()->count())->toBe(0)
            ->and(Role::query()->count())->toBe(0)
            ->and(DB::table('permissions')->count())->toBe(0)
            ->and(DB::table('role_has_permissions')->count())->toBe(0)
            ->and(DB::table('model_has_roles')->count())->toBe(0)
            ->and(DB::table('model_has_permissions')->count())->toBe(0)
            ->and(StaffProfile::query()->count())->toBe(0)
            ->and(StaffAuthenticationState::query()->count())->toBe(0)
            ->and(StaffActivationVoucher::query()->count())->toBe(0)
            ->and(AuditEvent::query()->count())->toBe(0);
    } finally {
        firstHrBootstrapCleanupFiles([$manifestPath, $artifactPath]);
        firstHrBootstrapSetEnvironment('testing');
    }
});

test('competing operators serialize and only one first-HR bootstrap commits', function (): void {
    firstHrBootstrapAssertTestDatabase();
    firstHrBootstrapPrepareArtifactDirectory();
    firstHrBootstrapSetEnvironment('production');
    $firstManifest = firstHrBootstrapWriteManifest(firstHrBootstrapTestManifest('race-a-'.bin2hex(random_bytes(4))));
    $secondManifest = firstHrBootstrapWriteManifest(firstHrBootstrapTestManifest('race-b-'.bin2hex(random_bytes(4))));
    $artifactPaths = [];
    $processes = [];

    try {
        $bootstrap = app(BootstrapFirstHrAccount::class);
        $firstPlan = $bootstrap->preview($firstManifest);
        $secondPlan = $bootstrap->preview($secondManifest);
        $artifactPaths = [
            firstHrBootstrapArtifactPath($firstPlan['plan_digest']),
            firstHrBootstrapArtifactPath($secondPlan['plan_digest']),
        ];

        DB::select('SELECT pg_advisory_xact_lock(?, ?)', [1_344_146_498, 1]);
        $processes = [
            firstHrBootstrapProcess($firstManifest, $firstPlan['plan_digest']),
            firstHrBootstrapProcess($secondManifest, $secondPlan['plan_digest']),
        ];
        foreach ($processes as $process) {
            $process->start();
        }

        $deadline = microtime(true) + 30;
        while (microtime(true) < $deadline
            && (! file_exists($artifactPaths[0]) || ! file_exists($artifactPaths[1]))) {
            usleep(10_000);
        }
        expect(file_exists($artifactPaths[0]))->toBeTrue()
            ->and(file_exists($artifactPaths[1]))->toBeTrue()
            ->and($processes[0]->isRunning())->toBeTrue()
            ->and($processes[1]->isRunning())->toBeTrue();

        DB::commit();
        foreach ($processes as $process) {
            $process->wait();
        }

        $successes = collect($processes)->filter(static fn (Process $process): bool => $process->getExitCode() === 0)->count();
        expect($successes)->toBe(1)
            ->and(User::query()->count())->toBe(1)
            ->and(Institution::query()->count())->toBe(1)
            ->and(DB::table('roles')->count())->toBe(count(CapabilityCatalog::roleHelperGrants()))
            ->and(AuditEvent::query()->where('event_type', 'staff.bootstrap.first_hr.completed')->count())->toBe(1);

        firstHrBootstrapTruncateDisposableDatabase();
    } finally {
        foreach ($processes as $process) {
            if ($process->isRunning()) {
                $process->stop(1);
            }
        }
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        if (User::query()->count() > 0 || Institution::query()->count() > 0) {
            firstHrBootstrapTruncateDisposableDatabase();
        }
        firstHrBootstrapCleanupFiles([$firstManifest, $secondManifest, ...$artifactPaths]);
        firstHrBootstrapSetEnvironment('testing');
    }
});

test('an independent user writer is fenced between bootstrap empty-state validation and commit', function (): void {
    firstHrBootstrapAssertTestDatabase();
    firstHrBootstrapPrepareArtifactDirectory();
    $manifest = firstHrBootstrapTestManifest('writer-race-'.bin2hex(random_bytes(4)));
    $manifestPath = firstHrBootstrapWriteManifest($manifest);
    $bootstrapProcess = null;
    $writerProcess = null;
    $artifactPath = '';
    $triggerName = 'first_hr_bootstrap_test_delay_user_insert';
    $functionName = 'first_hr_bootstrap_test_delay_user_insert_fn';
    $bootstrapApplicationName = 'first_hr_bootstrap_'.bin2hex(random_bytes(6));
    $writerApplicationName = 'first_hr_writer_'.bin2hex(random_bytes(6));
    $writerEmail = 'unrelated-writer-'.bin2hex(random_bytes(4)).'@example.test';

    try {
        firstHrBootstrapSetEnvironment('production');
        $plan = app(BootstrapFirstHrAccount::class)->preview($manifestPath);
        $artifactPath = firstHrBootstrapArtifactPath($plan['plan_digest']);

        DB::commit();
        DB::unprepared('DROP TRIGGER IF EXISTS '.$triggerName.' ON public.users');
        DB::unprepared('DROP FUNCTION IF EXISTS public.'.$functionName.'()');
        $triggerFunctionSql = <<<'SQL'
            CREATE FUNCTION public.first_hr_bootstrap_test_delay_user_insert_fn()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $function$
            BEGIN
                IF NEW.email LIKE 'first-hr-%@example.test' THEN
                    PERFORM pg_sleep(3);
                END IF;
                RETURN NEW;
            END;
            $function$;
            SQL;
        DB::unprepared($triggerFunctionSql);
        DB::unprepared(
            'CREATE TRIGGER '.$triggerName.' BEFORE INSERT ON public.users FOR EACH ROW EXECUTE FUNCTION public.'.$functionName.'()',
        );

        $bootstrapProcess = firstHrBootstrapProcess(
            $manifestPath,
            $plan['plan_digest'],
            $bootstrapApplicationName,
        );
        $bootstrapProcess->start();

        $bootstrapSleeping = false;
        $deadline = microtime(true) + 30;
        while (microtime(true) < $deadline && ! $bootstrapSleeping) {
            $activity = DB::selectOne(
                'SELECT state, wait_event FROM pg_catalog.pg_stat_activity WHERE application_name = ? AND datname = current_database()',
                [$bootstrapApplicationName],
            );
            $bootstrapSleeping = is_object($activity)
                && $activity->state === 'active'
                && $activity->wait_event === 'PgSleep';
            if (! $bootstrapSleeping) {
                usleep(10_000);
            }
        }

        expect($bootstrapSleeping)->toBeTrue()
            ->and($bootstrapProcess->isRunning())->toBeTrue();
        $writerProcess = firstHrBootstrapIndependentWriterProcess($writerEmail, $writerApplicationName);
        $writerProcess->start();

        $writerBlocked = false;
        $deadline = microtime(true) + 30;
        while (microtime(true) < $deadline && ! $writerBlocked) {
            $activity = DB::selectOne(
                'SELECT wait_event_type FROM pg_catalog.pg_stat_activity WHERE application_name = ? AND datname = current_database()',
                [$writerApplicationName],
            );
            $writerBlocked = is_object($activity) && $activity->wait_event_type === 'Lock';
            if (! $writerBlocked) {
                usleep(10_000);
            }
        }

        expect($writerBlocked)->toBeTrue()
            ->and($writerProcess->isRunning())->toBeTrue()
            ->and(User::query()->count())->toBe(0);

        $bootstrapProcess->wait();
        expect($bootstrapProcess->getExitCode())->toBe(0);
        $writerProcess->wait();
        expect($writerProcess->getExitCode())->toBe(0)
            ->and($writerProcess->getOutput())->toContain('writer_committed')
            ->and(User::query()->count())->toBe(2)
            ->and(Institution::query()->count())->toBe(1)
            ->and(User::query()->where('email', $manifest['hr']['email'])->exists())->toBeTrue()
            ->and(User::query()->where('email', $writerEmail)->exists())->toBeTrue()
            ->and(StaffProfile::query()->count())->toBe(1)
            ->and(AuditEvent::query()->where('event_type', 'staff.bootstrap.first_hr.completed')->count())->toBe(1);

        firstHrBootstrapTruncateDisposableDatabase();
    } finally {
        if ($bootstrapProcess instanceof Process && $bootstrapProcess->isRunning()) {
            $bootstrapProcess->stop(1);
        }
        if ($writerProcess instanceof Process && $writerProcess->isRunning()) {
            $writerProcess->stop(1);
        }
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        DB::unprepared('DROP TRIGGER IF EXISTS '.$triggerName.' ON public.users');
        DB::unprepared('DROP FUNCTION IF EXISTS public.'.$functionName.'()');
        if (User::query()->count() > 0 || Institution::query()->count() > 0) {
            firstHrBootstrapTruncateDisposableDatabase();
        }
        firstHrBootstrapCleanupFiles([$manifestPath, $artifactPath]);
        firstHrBootstrapSetEnvironment('testing');
    }
});
