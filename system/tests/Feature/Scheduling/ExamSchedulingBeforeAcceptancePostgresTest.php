<?php

declare(strict_types=1);

/**
 * Disposable PostgreSQL contention & policy-reversal race suite.
 * Refuses execution unless pointed at an explicit empty test database via NEXIAM_SCHED_PG_DATABASE.
 */

use App\Admission\Actions\AuthenticateApplicantWithAccessKey;
use App\Examination\Actions\OpenExamSessionReservation;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Room;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

if (getenv('NEXIAM_SCHED_PG_TESTS') !== '1') {
    return;
}

if (getenv('APP_ENV') !== 'testing' || getenv('NEXIAM_TEST_PIN_SQLITE') !== '0'
    || getenv('DB_CONNECTION') !== 'pgsql') {
    throw new RuntimeException('Scheduling PG contention suite requires explicit testing and pgsql env vars.');
}

function schedPgAssertDatabase(bool $requireZeroTables = false): string
{
    $required = getenv('NEXIAM_SCHED_PG_DATABASE');
    $configured = (string) config('database.connections.pgsql.database');
    if (! is_string($required) || ! preg_match('/^nexiam_sched_pg_test_[a-z0-9_]+$/', $required)
        || getenv('DB_DATABASE') !== $required
        || $configured !== $required
        || config('database.default') !== 'pgsql') {
        throw new RuntimeException('Refusing PG scheduling contention test outside explicit disposable database.');
    }

    if ($requireZeroTables) {
        $tables = (int) DB::scalar("select count(*) from pg_catalog.pg_tables where schemaname not in ('pg_catalog', 'information_schema')");
        if ($tables !== 0) {
            throw new RuntimeException('Disposable PG test database must contain zero tables before initial migration.');
        }
    }

    return $required;
}

$preflightApp = require __DIR__.'/../../../bootstrap/app.php';
try {
    $preflightApp->make(Kernel::class)->bootstrap();
    schedPgAssertDatabase(requireZeroTables: true);
} finally {
    restore_exception_handler();
    restore_error_handler();
}

function schedPgResetAndSeed(): void
{
    schedPgAssertDatabase();
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }
    Artisan::call('migrate:fresh', ['--force' => true]);
    seedE2Foundation();
}

/**
 * Wait deterministically for a worker PostgreSQL session to block on a real PG lock held by $blockerPid.
 *
 * @return array<string, mixed>
 */
function schedPgAwaitBlocked(string $applicationName, int $blockerPid, float $timeoutSeconds = 12.0): array
{
    $deadline = hrtime(true) + (int) ($timeoutSeconds * 1_000_000_000);
    $row = null;
    do {
        $row = DB::selectOne(
            'select pid, wait_event_type, wait_event, ? = any(pg_blocking_pids(pid)) as blocked_by_pid from pg_stat_activity where application_name = ?',
            [$blockerPid, $applicationName],
        );
        if ($row !== null
            && $row->wait_event_type === 'Lock'
            && in_array($row->blocked_by_pid, [true, 't', 1, '1'], true)) {
            return (array) $row;
        }
        usleep(20_000);
    } while (hrtime(true) < $deadline);

    throw new RuntimeException(
        "PostgreSQL worker [{$applicationName}] did not block on blocker PID [{$blockerPid}]: "
        .json_encode($row, JSON_THROW_ON_ERROR),
    );
}

function schedPgSpawnWorker(array $payload): Process
{
    $worker = <<<'PHP'
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$input = json_decode(base64_decode((string) ($argv[1] ?? ''), true), true, 512, JSON_THROW_ON_ERROR);
$db = Illuminate\Support\Facades\DB::connection();
if (isset($input['application_name'])) {
    $db->select('select set_config(?, ?, false)', ['application_name', $input['application_name']]);
}
if (isset($input['start_barrier'])) {
    $db->select('select pg_advisory_lock_shared(?)', [(int) $input['start_barrier']]);
    $db->select('select pg_advisory_unlock_shared(?)', [(int) $input['start_barrier']]);
}
try {
    if ($input['op'] === 'reserve') {
        $session = App\Models\Examination\ExamSession::query()->findOrFail($input['session_id']);
        $attempt = App\Models\Admission\AdmissionAttempt::query()->findOrFail($input['attempt_id']);
        $actor = App\Models\User::query()->findOrFail($input['actor_id']);
        $assignment = app(App\Examination\Actions\ReserveExamSlot::class)->handle(
            $session,
            $attempt,
            $actor,
            $input['idempotency_key'],
        );
        echo json_encode(['ok' => true, 'assignment_id' => $assignment->id], JSON_THROW_ON_ERROR);
    } elseif ($input['op'] === 'toggle_on') {
        Illuminate\Support\Facades\DB::transaction(function () use ($input, $db): void {
            $cycle = App\Models\Foundation\AcademicCycle::query()->findOrFail($input['cycle_id']);
            $window = App\Models\Foundation\ApplicationWindow::query()->findOrFail($input['window_id']);
            $actor = App\Models\User::query()->findOrFail($input['actor_id']);
            app(App\Setup\Actions\UpdateAcademicCycle::class)->handle($cycle, [
                'school_year' => $cycle->school_year,
                'semester' => (string) $cycle->semester,
                'exam_scheduling_requires_acceptance' => true,
                'window_id' => $window->id,
                'expected_window_version' => (int) $input['expected_version'],
            ], $actor);
            // Hold the outer transaction (along with AssignmentPlanningMutex + AcademicCycle + ApplicationWindow locks)
            // until the parent has observed the waiting assign worker blocked on pg_advisory_xact_lock.
            if (isset($input['commit_barrier'])) {
                $db->select('select pg_advisory_lock_shared(?)', [(int) $input['commit_barrier']]);
                $db->select('select pg_advisory_unlock_shared(?)', [(int) $input['commit_barrier']]);
            }
        });
        echo json_encode(['ok' => true], JSON_THROW_ON_ERROR);
    } elseif ($input['op'] === 'assign_staff') {
        $session = App\Models\Examination\ExamSession::query()->findOrFail($input['session_id']);
        $attempt = App\Models\Admission\AdmissionAttempt::query()->findOrFail($input['attempt_id']);
        $actor = App\Models\User::query()->findOrFail($input['actor_id']);
        $assignment = app(App\Examination\Actions\AssignApplicantToExamSession::class)->handle(
            $session,
            $attempt,
            $actor,
        );
        echo json_encode(['ok' => true, 'assignment_id' => $assignment->id], JSON_THROW_ON_ERROR);
    }
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'class' => get_class($e), 'message' => $e->getMessage()], JSON_THROW_ON_ERROR);
}
PHP;

    $process = new Process(
        ['php', '-r', $worker, base64_encode(json_encode($payload, JSON_THROW_ON_ERROR))],
        base_path(),
        [
            'APP_ENV' => 'testing',
            'NEXIAM_TEST_PIN_SQLITE' => '0',
            'NEXIAM_SCHED_PG_TESTS' => '1',
            'NEXIAM_SCHED_PG_DATABASE' => (string) getenv('NEXIAM_SCHED_PG_DATABASE'),
            'DB_CONNECTION' => 'pgsql',
            'DB_HOST' => (string) getenv('DB_HOST'),
            'DB_PORT' => (string) (getenv('DB_PORT') ?: '5432'),
            'DB_DATABASE' => (string) getenv('DB_DATABASE'),
            'DB_USERNAME' => (string) getenv('DB_USERNAME'),
            'DB_PASSWORD' => (string) getenv('DB_PASSWORD'),
        ],
    );
    $process->setTimeout(60);
    $process->start();

    return $process;
}

test('postgresql contention prevents overselling the last seat under concurrent ReserveExamSlot requests', function (): void {
    schedPgResetAndSeed();

    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = $cycle->primaryWindow();
    $window->update(['exam_scheduling_requires_acceptance' => false]);

    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $room = Room::query()->where('code', 'RM-101')->firstOrFail();
    $room->update(['capacity' => 1]);

    $session = ExamSession::factory()->create([
        'academic_cycle_id' => $cycle->id,
        'room_id' => $room->id,
        'status' => ExamSession::STATUS_DRAFT,
        'auto_assign_enabled' => false,
        'starts_at' => now()->addDays(10)->setTime(9, 0),
        'effective_end_at' => now()->addDays(10)->setTime(11, 0),
    ]);
    app(OpenExamSessionReservation::class)->handle($session, $guidance, (int) $session->version);

    $first = submitSyntheticApplicant('pg-race-1@example.test', 'PgRaceOne');
    $second = submitSyntheticApplicant('pg-race-2@example.test', 'PgRaceTwo');
    $user1 = app(AuthenticateApplicantWithAccessKey::class)->handle($first['access_token'], '2001-01-01');
    $user2 = app(AuthenticateApplicantWithAccessKey::class)->handle($second['access_token'], '2001-01-01');

    $barrier = random_int(100000, 999999);
    DB::select('select pg_advisory_lock(?)', [$barrier]);

    $p1 = null;
    $p2 = null;
    try {
        $p1 = schedPgSpawnWorker([
            'op' => 'reserve',
            'application_name' => 'sched_race_1',
            'start_barrier' => $barrier,
            'session_id' => $session->id,
            'attempt_id' => $first['attempt']->id,
            'actor_id' => $user1->id,
            'idempotency_key' => 'pg-race-1',
        ]);
        $p2 = schedPgSpawnWorker([
            'op' => 'reserve',
            'application_name' => 'sched_race_2',
            'start_barrier' => $barrier,
            'session_id' => $session->id,
            'attempt_id' => $second['attempt']->id,
            'actor_id' => $user2->id,
            'idempotency_key' => 'pg-race-2',
        ]);

        $parentPid = (int) DB::scalar('select pg_backend_pid()');
        schedPgAwaitBlocked('sched_race_1', $parentPid);
        schedPgAwaitBlocked('sched_race_2', $parentPid);
    } finally {
        DB::select('select pg_advisory_unlock_all()');
    }

    $p1->wait();
    $p2->wait();

    $r1 = json_decode(trim($p1->getOutput()), true, 512, JSON_THROW_ON_ERROR);
    $r2 = json_decode(trim($p2->getOutput()), true, 512, JSON_THROW_ON_ERROR);

    $successes = count(array_filter([$r1['ok'], $r2['ok']]));
    $failures = array_values(array_filter([$r1, $r2], fn (array $r): bool => ! $r['ok']));
    expect($successes)->toBe(1)
        ->and($failures)->toHaveCount(1)
        ->and($failures[0]['class'])->toBe(RuntimeException::class)
        ->and($failures[0]['message'])->toBe('This exam session is full.')
        ->and(ExamAssignment::query()->active()->where('exam_session_id', $session->id)->count())->toBe(1);
});

test('postgresql reversal lock deterministically blocks concurrent pending staff assignment and enforces exact policy rejection', function (): void {
    schedPgResetAndSeed();

    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $window = $cycle->primaryWindow()->fresh();
    $window->update(['exam_scheduling_requires_acceptance' => false]);

    $admin = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    if (! $admin->can('setup.cycles.manage')) {
        $admin = User::query()->whereHas('staffProfile', fn ($q) => $q->where('office', 'admin'))->first() ?? $admin;
    }
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $room = Room::query()->where('code', 'RM-101')->firstOrFail();
    $room->update(['capacity' => 5]);

    $session = ExamSession::factory()->create([
        'academic_cycle_id' => $cycle->id,
        'room_id' => $room->id,
        'status' => ExamSession::STATUS_DRAFT,
        'auto_assign_enabled' => false,
        'starts_at' => now()->addDays(12)->setTime(9, 0),
        'effective_end_at' => now()->addDays(12)->setTime(11, 0),
    ]);

    $pendingAttempt = submitSyntheticApplicant('pg-reversal@example.test', 'PgReversal')['attempt'];

    $commitBarrier = random_int(200000, 999999);
    $parentPid = (int) DB::scalar('select pg_backend_pid()');
    DB::select('select pg_advisory_lock(?)', [$commitBarrier]);

    $toggleWorker = null;
    $assignWorker = null;
    try {
        // Worker 1 acquires AssignmentPlanningMutex::DOMAIN_EXAM + AcademicCycle -> ApplicationWindow locks,
        // writes exam_scheduling_requires_acceptance = true, and pauses on $commitBarrier before committing.
        $toggleWorker = schedPgSpawnWorker([
            'op' => 'toggle_on',
            'application_name' => 'sched_toggle_holder',
            'commit_barrier' => $commitBarrier,
            'cycle_id' => $cycle->id,
            'window_id' => $window->id,
            'expected_version' => (int) $window->version,
            'actor_id' => $admin->id,
        ]);

        $holderLock = schedPgAwaitBlocked('sched_toggle_holder', $parentPid);
        $holderPid = (int) $holderLock['pid'];

        // Worker 2 attempts AssignApplicantToExamSession without any artificial timer: it MUST block
        // directly on the live PostgreSQL AssignmentPlanningMutex held by $holderPid.
        $assignWorker = schedPgSpawnWorker([
            'op' => 'assign_staff',
            'application_name' => 'sched_assign_waiter',
            'session_id' => $session->id,
            'attempt_id' => $pendingAttempt->id,
            'actor_id' => $guidance->id,
        ]);

        $waiterLock = schedPgAwaitBlocked('sched_assign_waiter', $holderPid);
        expect($waiterLock['wait_event_type'])->toBe('Lock');
    } finally {
        DB::select('select pg_advisory_unlock_all()');
    }

    $toggleWorker->wait();
    $assignWorker->wait();

    $toggleRes = json_decode(trim($toggleWorker->getOutput()), true, 512, JSON_THROW_ON_ERROR);
    $assignRes = json_decode(trim($assignWorker->getOutput()), true, 512, JSON_THROW_ON_ERROR);

    expect($toggleRes['ok'])->toBeTrue()
        ->and($assignRes['ok'])->toBeFalse()
        ->and($assignRes['class'])->toBe(RuntimeException::class)
        ->and($assignRes['message'])->toBe('Only exam-eligible (accepted) attempts may be assigned.')
        ->and($window->fresh()->requiresAcceptanceForExamScheduling())->toBeTrue()
        ->and(ExamAssignment::query()->active()->where('admission_attempt_id', $pendingAttempt->id)->exists())->toBeFalse();
});
