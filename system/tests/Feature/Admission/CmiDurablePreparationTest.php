<?php

use App\Admission\Actions\ResumeCmiApplicantPreparation;
use App\AdmissionEngine\Actions\ClaimCmiPairWork;
use App\AdmissionEngine\Actions\QueueApplicantCmiPreparation;
use App\AdmissionEngine\Actions\ReadCmiApplicantPreparation;
use App\AdmissionEngine\Contracts\RegressionPredictor;
use App\AdmissionEngine\Queries\CmiCourseStatusProjection;
use App\AdmissionEngine\Support\CmiBenchmarkContext;
use App\AdmissionEngine\Support\CmiContextBuilder;
use App\AdmissionEngine\Support\CmiDefinition;
use App\AdmissionEngine\Support\CmiPreparationBudget;
use App\Authorization\GovernanceAuthorizer;
use App\Consultation\Actions\PreviewCmiPreparationPairs;
use App\Consultation\Actions\PublishConsultationSession;
use App\Consultation\Actions\ResumeCmiSessionPreparation;
use App\Consultation\Actions\UnpublishConsultationSession;
use App\Consultation\Jobs\CmiApplicantPreparationJob;
use App\Consultation\Jobs\CmiSessionPreparationJob;
use App\Consultation\Support\CmiPreparationSessionAccess;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\CmiApplicantPreparation;
use App\Models\Admission\CmiPairWork;
use App\Models\Admission\CmiSessionPreparation;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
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
        throw new RuntimeException('Durable CMI tests require their isolated SQLite transaction before setup.');
    }

    $connection->rollBack();
    $this->durableCmiDatabase = createFictionalCmiOwnedTarget();
    $this->durableCmiStorage = '/tmp/'.basename($this->durableCmiDatabase, '.sqlite').'-storage';
    if (! mkdir($this->durableCmiStorage, 0700)) {
        throw new RuntimeException('Could not exclusively create the durable CMI test storage.');
    }
    $fixture = bootstrapFictionalCmiJourney($this->durableCmiDatabase, $this->durableCmiStorage);
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => $this->durableCmiDatabase,
        'database.connections.sqlite.url' => null,
        'queue.default' => 'database',
        'queue.connections.cmi-preparation.connection' => 'sqlite',
        'queue.connections.cmi-preparation.table' => 'jobs',
        'queue.connections.cmi-preparation.retry_after' => 300,
        'queue.connections.cmi-preparation.after_commit' => true,
        'filesystems.disks.local.root' => $this->durableCmiStorage,
        'filesystems.disks.public.root' => $this->durableCmiStorage.'/public',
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
    putenv('NEXIAM_CMI_FICTIONAL_DATABASE='.$this->durableCmiDatabase);
    $guidanceActor = User::query()->findOrFail($fixture['guidance_id']);
    $cycle = AcademicCycle::query()->findOrFail($fixture['cycle_id']);
    publishFictionalCmiSuccessorFixture($guidanceActor, $cycle);
    $this->app->register(FictionalCmiEvaluationTestServiceProvider::class);
    $case = createFictionalCmiAcceptedApplicant($fixture);
    $this->durableCmiFixture = $fixture;
    $this->durableCmiActor = $case['actor'];
    $this->durableCmiAttempt = $case['attempt'];
    $this->durableCmiProgram = $case['program'];
});

afterEach(function (): void {
    putenv('NEXIAM_CMI_FICTIONAL_DATABASE');
    if (isset($this->durableCmiDatabase) && is_file($this->durableCmiDatabase)
        && ! is_link($this->durableCmiDatabase) && str_starts_with($this->durableCmiDatabase, '/tmp/nexiam-cmi-fictional-')) {
        unlink($this->durableCmiDatabase);
    }
    if (isset($this->durableCmiStorage) && is_dir($this->durableCmiStorage)
        && str_starts_with($this->durableCmiStorage, '/tmp/nexiam-cmi-fictional-')) {
        File::deleteDirectory($this->durableCmiStorage);
    }
});

test('one explicit applicant Load creates one durable request and other command keys join it without inference', function (): void {
    Queue::fake();
    $action = app(QueueApplicantCmiPreparation::class);
    $key = (string) Str::uuid();
    $first = $action->handle($this->durableCmiActor, $this->durableCmiAttempt, $key);
    config(['admission_engine.cmi_preparation.enabled' => false]);
    $replayed = $action->handle($this->durableCmiActor, $this->durableCmiAttempt, $key);
    config(['admission_engine.cmi_preparation.enabled' => true]);
    $second = $action->handle($this->durableCmiActor, $this->durableCmiAttempt, (string) Str::uuid());

    expect($replayed['request_id'])->toBe($first['request_id'])
        ->and($second['request_id'])->toBe($first['request_id'])
        ->and(CmiApplicantPreparation::query()->where('admission_attempt_id', $this->durableCmiAttempt->getKey())->count())->toBe(1)
        ->and(DB::table('cmi_applicant_preparation_commands')->where('admission_attempt_id', $this->durableCmiAttempt->getKey())->count())->toBe(2)
        ->and(DB::table('cmi_pair_works')->where('admission_attempt_id', $this->durableCmiAttempt->getKey())->count())->toBe(0)
        ->and(app(RegressionPredictor::class)->calls)->toBe(0)
        ->and(Queue::pushed(CmiApplicantPreparationJob::class))->toHaveCount(1);
});

test('applicant request progress is current-scope authorized and omits stored course identities', function (): void {
    Queue::fake();
    $created = app(QueueApplicantCmiPreparation::class)->handle(
        $this->durableCmiActor,
        $this->durableCmiAttempt,
        (string) Str::uuid(),
    );
    $read = app(ReadCmiApplicantPreparation::class)->latest($this->durableCmiActor, $this->durableCmiAttempt);

    expect($read['request']['request_id'])->toBe($created['request_id'])
        ->and($read['request'])->not->toHaveKey('program_ids')
        ->and($read['request'])->not->toHaveKey('request_uuid')
        ->and($read['request'])->not->toHaveKey('command_key')
        ->and($read['request']['can_resume'])->toBeFalse();
});

test('applicant coordinator interruption resumes only for its original actor at its committed checkpoint', function (): void {
    Queue::fake();
    $created = app(QueueApplicantCmiPreparation::class)->handle(
        $this->durableCmiActor,
        $this->durableCmiAttempt,
        (string) Str::uuid(),
    );
    $request = CmiApplicantPreparation::query()->findOrFail($created['request_id']);
    $request->forceFill([
        'active_admission_attempt_id' => null,
        'state' => CmiApplicantPreparation::STATE_FAILED,
        'reason' => 'coordinator_failed',
        'next_program_index' => 1,
    ])->save();

    $resumed = app(ResumeCmiApplicantPreparation::class)->handle($this->durableCmiActor, $request);
    expect($resumed->state)->toBe(CmiApplicantPreparation::STATE_QUEUED)
        ->and((int) $resumed->next_program_index)->toBe(1)
        ->and((int) $resumed->active_admission_attempt_id)->toBe((int) $this->durableCmiAttempt->getKey())
        ->and(Queue::pushed(CmiApplicantPreparationJob::class))->toHaveCount(2);

    $unauthorized = User::factory()->create();
    expect(fn () => app(ResumeCmiApplicantPreparation::class)->handle($unauthorized, $resumed))
        ->toThrow(AuthorizationException::class);
});

test('uncertain applicant course work is held and never restarted by a Load coordinator', function (): void {
    Queue::fake();
    $created = app(QueueApplicantCmiPreparation::class)->handle(
        $this->durableCmiActor,
        $this->durableCmiAttempt,
        (string) Str::uuid(),
    );
    $request = CmiApplicantPreparation::query()->findOrFail($created['request_id']);
    $program = Program::query()->findOrFail($request->program_ids[0]);
    $capture = app(CmiContextBuilder::class)->captureComparison(
        $this->durableCmiActor,
        $this->durableCmiAttempt,
        $program,
    );
    $course = app(CmiCourseStatusProjection::class)->projectCapture(
        $this->durableCmiActor,
        $this->durableCmiAttempt,
        $program,
        $capture,
    );
    $pinned = [
        'context_digest' => $course['context_digest'],
        'source_revision_identity' => $capture['source']['revision_identity'],
        'context_sha256' => $capture['basis']['context_sha256'],
        'evidence_sha256' => $capture['basis']['evidence_sha256'],
        'schema_identity' => CmiDefinition::IDENTITY,
        'target_definition_identity' => CmiDefinition::TARGET,
        'processing_purpose' => CmiDefinition::PURPOSE,
        'reviewed_new_attempt' => false,
        'session_id' => null,
        'assignment_id' => null,
    ];
    $claims = app(ClaimCmiPairWork::class);
    $claim = $claims->claim($this->durableCmiActor, $this->durableCmiAttempt, $program, $course['context_digest'], $pinned, (string) Str::uuid());
    $claims->markUncertain($claim['work_id'], $claim['claim_token']);

    (new CmiApplicantPreparationJob((int) $request->getKey(), (string) $request->request_uuid))->handle(
        app(CmiPreparationBudget::class),
        app(CmiContextBuilder::class),
        app(CmiCourseStatusProjection::class),
        $claims,
        app(GovernanceAuthorizer::class),
    );

    $request->refresh();
    expect(CmiPairWork::query()->findOrFail($claim['work_id'])->state)
        ->toBe(CmiPairWork::STATE_UNCERTAIN)
        ->and((int) $request->held_pair_count)->toBeGreaterThan(0)
        ->and(app(RegressionPredictor::class)->calls)->toBe(0);
});

test('request status fails closed after current case scope is revoked', function (): void {
    Queue::fake();
    app(QueueApplicantCmiPreparation::class)->handle(
        $this->durableCmiActor,
        $this->durableCmiAttempt,
        (string) Str::uuid(),
    );
    $profile = $this->durableCmiActor->staffProfile()->firstOrFail();
    $profile->forceFill(['status' => StaffProfile::STATUS_INACTIVE])->save();

    expect(fn () => app(ReadCmiApplicantPreparation::class)->latest($this->durableCmiActor, $this->durableCmiAttempt))
        ->toThrow(AuthorizationException::class);
});

test('publishing atomically records and queues durable per-session preparation without executing inference', function (): void {
    DB::table('jobs')->delete();
    $session = ConsultationSession::factory()->create([
        'academic_cycle_id' => $this->durableCmiAttempt->academic_cycle_id,
    ]);
    ConsultationAssignment::factory()->create([
        'consultation_session_id' => $session->getKey(),
        'admission_attempt_id' => $this->durableCmiAttempt->getKey(),
    ]);

    $published = app(PublishConsultationSession::class)->handle($session, $this->durableCmiActor, (int) $session->version);
    $preparation = CmiSessionPreparation::query()->firstOrFail();
    $job = DB::table('jobs')->where('queue', 'cmi-preparation')->first();

    expect($published->status)->toBe(ConsultationSession::STATUS_PUBLISHED)
        ->and($preparation->state)->toBe(CmiSessionPreparation::STATE_QUEUED)
        ->and((int) $preparation->assignment_ceiling_id)->toBeGreaterThan(0)
        ->and($job)->not->toBeNull()
        ->and(json_decode($job->payload, true)['displayName'])->toBe(CmiSessionPreparationJob::class)
        ->and(app(RegressionPredictor::class)->calls)->toBe(0);

    $this->durableCmiActor->staffProfile()->update(['status' => StaffProfile::STATUS_INACTIVE]);
    expect(fn () => app(ResumeCmiSessionPreparation::class)->handle($this->durableCmiActor, $preparation))
        ->toThrow(AuthorizationException::class);
});

test('unpublishing before coordinator execution marks the durable request failed without pair work', function (): void {
    DB::table('jobs')->delete();
    $session = ConsultationSession::factory()->create([
        'academic_cycle_id' => $this->durableCmiAttempt->academic_cycle_id,
    ]);
    ConsultationAssignment::factory()->create([
        'consultation_session_id' => $session->getKey(),
        'admission_attempt_id' => $this->durableCmiAttempt->getKey(),
    ]);
    $published = app(PublishConsultationSession::class)->handle($session, $this->durableCmiActor, (int) $session->version);
    $request = CmiSessionPreparation::query()->firstOrFail();
    app(UnpublishConsultationSession::class)->handle($published, $this->durableCmiActor, (int) $published->version, 'Synthetic schedule correction');

    (new CmiSessionPreparationJob((int) $request->getKey(), (string) $request->request_uuid))->handle(
        app(CmiPreparationBudget::class),
        app(CmiPreparationSessionAccess::class),
        app(CmiBenchmarkContext::class),
        app(CmiContextBuilder::class),
        app(CmiCourseStatusProjection::class),
        app(ClaimCmiPairWork::class),
        app(GovernanceAuthorizer::class),
    );

    expect($request->fresh()->state)->toBe(CmiSessionPreparation::STATE_FAILED)
        ->and($request->fresh()->reason)->toBe('published_session_changed')
        ->and(CmiPairWork::query()->count())->toBe(0)
        ->and(app(RegressionPredictor::class)->calls)->toBe(0);
});

test('a failed publish transaction rolls back its durable preparation request and queue row', function (): void {
    DB::table('jobs')->delete();
    $session = ConsultationSession::factory()->create([
        'academic_cycle_id' => $this->durableCmiAttempt->academic_cycle_id,
    ]);
    ConsultationAssignment::factory()->create([
        'consultation_session_id' => $session->getKey(),
        'admission_attempt_id' => $this->durableCmiAttempt->getKey(),
    ]);
    $audit = Mockery::mock(RecordAuditEvent::class);
    $audit->shouldReceive('handle')->once()->andThrow(new RuntimeException('synthetic audit failure'));
    $this->app->instance(RecordAuditEvent::class, $audit);

    expect(fn () => app(PublishConsultationSession::class)->handle($session, $this->durableCmiActor, (int) $session->version))
        ->toThrow(RuntimeException::class, 'synthetic audit failure');
    expect(ConsultationSession::query()->findOrFail($session->getKey())->status)
        ->toBe(ConsultationSession::STATUS_DRAFT)
        ->and(CmiSessionPreparation::query()->count())->toBe(0)
        ->and(DB::table('jobs')->where('queue', 'cmi-preparation')->count())->toBe(0);
});

test('the maximum fifty distinct eligible pairs can be previewed without inference', function (): void {
    Queue::fake();
    $attempts = [$this->durableCmiAttempt];
    for ($i = 0; $i < 3; $i++) {
        $attempts[] = createFictionalCmiAcceptedApplicant($this->durableCmiFixture)['attempt'];
    }
    Queue::fake();
    $session = ConsultationSession::factory()->create([
        'academic_cycle_id' => $this->durableCmiAttempt->academic_cycle_id,
    ]);
    $pairs = [];
    foreach ($attempts as $attempt) {
        ConsultationAssignment::factory()->create([
            'consultation_session_id' => $session->getKey(),
            'admission_attempt_id' => $attempt->getKey(),
        ]);
        $courses = app(CmiCourseStatusProjection::class)->forAttempt($this->durableCmiActor, $attempt)['programs'];
        foreach ($courses as $course) {
            if (($course['eligibility']['status'] ?? null) !== 'eligible' || ! is_string($course['context_digest'] ?? null)) {
                continue;
            }
            $pairs[] = [
                'attempt_id' => (int) $attempt->getKey(),
                'program_id' => (int) $course['id'],
                'context_digest' => $course['context_digest'],
            ];
            if (count($pairs) === 50) {
                break;
            }
        }
        if (count($pairs) === 50) {
            break;
        }
    }

    expect($pairs)->toHaveCount(50);
    $preview = app(PreviewCmiPreparationPairs::class)->handle($this->durableCmiActor, $session, $pairs);
    expect($preview['pair_count'])->toBe(50)
        ->and($preview['pairs'])->toHaveCount(50)
        ->and(app(RegressionPredictor::class)->calls)->toBe(0);
    Queue::assertNothingPushed();
});
