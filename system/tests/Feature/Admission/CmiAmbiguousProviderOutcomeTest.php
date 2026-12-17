<?php

use App\AdmissionEngine\Actions\EvaluateCmiCommand;
use App\AdmissionEngine\Actions\QueueApplicantCmiPreparation;
use App\AdmissionEngine\Contracts\RegressionPredictor;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Providers\TabFmRegressionClient;
use App\AdmissionEngine\Queries\CmiCourseStatusProjection;
use App\AdmissionEngine\Support\CmiBenchmarkContext;
use App\AdmissionEngine\Support\CmiEvaluationCommandStore;
use App\AdmissionEngine\Support\CmiContextBuilder;
use App\Consultation\Jobs\CmiApplicantPreparationJob;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Admission\CmiApplicantPreparation;
use App\Models\Admission\CmiPairWork;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Operation;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\FictionalCmiEvaluationTestServiceProvider;

require_once __DIR__.'/../../Support/FictionalCmiJourney.php';
require_once __DIR__.'/../../Support/BenchmarkFixtureHelpers.php';

beforeEach(function (): void {
    $connection = DB::connection();
    if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:'
        || $connection->transactionLevel() !== 1) {
        throw new RuntimeException('Ambiguous CMI outcome tests require the isolated SQLite test transaction before setup.');
    }

    $connection->rollBack();
    $this->cmiOutcomeDatabase = createFictionalCmiOwnedTarget();
    $this->cmiOutcomeStorage = '/tmp/'.basename($this->cmiOutcomeDatabase, '.sqlite').'-storage';
    if (! mkdir($this->cmiOutcomeStorage, 0700)) {
        throw new RuntimeException('Could not exclusively create fictional CMI outcome storage.');
    }
    $fixture = bootstrapFictionalCmiJourney($this->cmiOutcomeDatabase, $this->cmiOutcomeStorage);
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => $this->cmiOutcomeDatabase,
        'database.connections.sqlite.url' => null,
        'filesystems.disks.local.root' => $this->cmiOutcomeStorage,
        'filesystems.disks.public.root' => $this->cmiOutcomeStorage.'/public',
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
    if (DB::connection()->getDatabaseName() !== $this->cmiOutcomeDatabase || DB::connection()->transactionLevel() !== 0) {
        throw new RuntimeException('Ambiguous CMI outcome tests require their exact isolated SQLite file without an enclosing transaction.');
    }

    putenv('NEXIAM_CMI_FICTIONAL_DATABASE='.$this->cmiOutcomeDatabase);
    $cycle = AcademicCycle::query()->findOrFail($fixture['cycle_id']);
    $actor = User::query()->findOrFail($fixture['guidance_id']);
    publishFictionalCmiSuccessorFixture($actor, $cycle);
    $this->app->register(FictionalCmiEvaluationTestServiceProvider::class);
    $case = createFictionalCmiAcceptedApplicant($fixture);
    $this->cmiOutcomeFixture = $fixture;
    $this->cmiOutcomeActor = $case['actor'];
    $this->cmiOutcomeAttempt = $case['attempt'];
    $this->cmiOutcomeProgram = $case['program'];
    $this->cmiOutcomeRevision = (string) $case['revision']->revision_identity;
});

afterEach(function (): void {
    putenv('NEXIAM_CMI_FICTIONAL_DATABASE');
    if (isset($this->cmiOutcomeDatabase) && is_file($this->cmiOutcomeDatabase)
        && ! is_link($this->cmiOutcomeDatabase) && str_starts_with($this->cmiOutcomeDatabase, '/tmp/nexiam-cmi-fictional-')) {
        unlink($this->cmiOutcomeDatabase);
    }
    if (isset($this->cmiOutcomeStorage) && is_dir($this->cmiOutcomeStorage)
        && str_starts_with($this->cmiOutcomeStorage, '/tmp/nexiam-cmi-fictional-')) {
        File::deleteDirectory($this->cmiOutcomeStorage);
    }
});

/** @return array<string, mixed> */
function cmiAmbiguousProviderSuccessResponse(Request $request): array
{
    $body = $request->body();
    $envelope = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

    return [
        'status' => 'evaluated',
        'protocol' => 'tabfm-regression-matrix-v1',
        'request_id' => $envelope['request_id'],
        'request_digest' => hash('sha256', $body),
        'input_contract_identity' => $envelope['input_contract_identity'],
        'target_definition_identity' => $envelope['target_definition_identity'],
        'processing_purpose' => $envelope['processing_purpose'],
        'predictions' => [0.42],
        'inference_backend' => 'tabpfn_pytorch_regression',
        'model_provenance' => [
            'package' => 'tabpfn',
            'package_version' => '9.1.0',
            'model_task' => 'regression',
            'checkpoint_identity' => 'Prior-Labs/tabpfn_3/tabpfn-v3-regressor-v3_default.ckpt',
            'checkpoint_sha256' => '311ce18d97e9533d8585eaadafe040fbdd8070533209ed8696641dadc97a7301',
        ],
    ];
}

test('a post-dispatch timeout is durably unknown and only the original actor may review a fresh attempt', function (): void {
    $postCalls = 0;
    Http::preventStrayRequests();
    Http::fake(function (Request $request) use (&$postCalls) {
        $postCalls++;
        if ($postCalls === 1) {
            throw new ConnectionException('simulated response timeout after provider dispatch');
        }

        return Http::response(cmiAmbiguousProviderSuccessResponse($request));
    });
    $this->app->instance(RegressionPredictor::class, app(TabFmRegressionClient::class));

    $action = app(EvaluateCmiCommand::class);
    $key = (string) Str::uuid();
    $first = $action->handle(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt,
        $this->cmiOutcomeProgram,
        $this->cmiOutcomeRevision,
        $key,
    );
    $operation = Operation::query()
        ->where('type', CmiEvaluationCommandStore::TYPE)
        ->where('idempotency_key', app(CmiEvaluationCommandStore::class)->operationKey($key))
        ->firstOrFail();
    $work = CmiPairWork::query()
        ->where('admission_attempt_id', $this->cmiOutcomeAttempt->getKey())
        ->where('program_id', $this->cmiOutcomeProgram->getKey())
        ->firstOrFail();

    expect($first['command']['status'])->toBe('unavailable')
        ->and($first['command']['reason'])->toBe('execution_outcome_unknown')
        ->and($first['model']['status'])->toBe('unavailable')
        ->and($first['model']['index'])->toBeNull()
        ->and($first['model']['provenance'])->toBeNull()
        ->and($first['model']['prediction_origin'])->toBe('unknown')
        ->and($operation->payload['result']['command']['reason'])->toBe('execution_outcome_unknown')
        ->and($operation->payload['result']['model']['index'])->toBeNull()
        ->and($work->state)->toBe(CmiPairWork::STATE_UNCERTAIN)
        ->and($work->reason)->toBe('execution_outcome_unknown');

    $replay = $action->handle(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt,
        $this->cmiOutcomeProgram,
        $this->cmiOutcomeRevision,
        $key,
    );
    $status = app(CmiCourseStatusProjection::class)->forProgram(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt->fresh(),
        $this->cmiOutcomeProgram->fresh(),
    );
    expect($replay)->toBe($first)
        ->and($postCalls)->toBe(1)
        ->and($status['result_state'])->toBe('uncertain')
        ->and($status['latest_attempt']['state'])->toBe('uncertain')
        ->and($status['review_retry_allowed'])->toBeTrue();

    expect(fn () => $action->handle(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt->fresh(),
        $this->cmiOutcomeProgram->fresh(),
        $this->cmiOutcomeRevision,
        (string) Str::uuid(),
        $status['context_digest'],
    ))->toThrow(BenchmarkDraftConflict::class, 'This pair has an uncertain execution.');
    expect($postCalls)->toBe(1);

    $reviewedKey = (string) Str::uuid();
    $reviewed = $action->handle(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt->fresh(),
        $this->cmiOutcomeProgram->fresh(),
        $this->cmiOutcomeRevision,
        $reviewedKey,
        $status['context_digest'],
        reviewedNewAttempt: true,
    );
    expect($reviewed['command']['status'])->toBe('succeeded')
        ->and($postCalls)->toBe(2)
        ->and($operation->fresh()->payload['result']['command']['reason'])->toBe('execution_outcome_unknown');

    $this->cmiOutcomeActor->staffProfile()->update(['status' => StaffProfile::STATUS_INACTIVE]);
    expect(fn () => $action->handle(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt->fresh(),
        $this->cmiOutcomeProgram->fresh(),
        $this->cmiOutcomeRevision,
        $key,
    ))->toThrow(AuthorizationException::class);
    expect($postCalls)->toBe(2);
});

test('a malformed or execution-failed provider response is persisted as uncertain instead of not executed', function (int $responseStatus, array|string $responseBody): void {
    $postCalls = 0;
    Http::preventStrayRequests();
    Http::fake(function () use (&$postCalls, $responseStatus, $responseBody) {
        $postCalls++;

        return Http::response($responseBody, $responseStatus);
    });
    $this->app->instance(RegressionPredictor::class, app(TabFmRegressionClient::class));

    $action = app(EvaluateCmiCommand::class);
    $key = (string) Str::uuid();
    $result = $action->handle(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt,
        $this->cmiOutcomeProgram,
        $this->cmiOutcomeRevision,
        $key,
    );
    $status = app(CmiCourseStatusProjection::class)->forProgram(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt->fresh(),
        $this->cmiOutcomeProgram->fresh(),
    );

    expect($result['command']['reason'])->toBe('execution_outcome_unknown')
        ->and($result['model']['prediction_origin'])->toBe('unknown')
        ->and($result['model']['index'])->toBeNull()
        ->and($status['result_state'])->toBe('uncertain')
        ->and($status['review_retry_allowed'])->toBeTrue();
    expect(fn () => $action->handle(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt->fresh(),
        $this->cmiOutcomeProgram->fresh(),
        $this->cmiOutcomeRevision,
        (string) Str::uuid(),
        $status['context_digest'],
    ))->toThrow(BenchmarkDraftConflict::class, 'This pair has an uncertain execution.');
    expect($postCalls)->toBe(1);
})->with([
    'malformed successful response' => [200, 'malformed post-dispatch response'],
    'worker execution failure response' => [503, ['status' => 'unavailable', 'reason' => 'execution_failed']],
]);

test('definite pre-execution rejections remain failed and allow a fresh key without review', function (int $rejectionStatus, array $rejectionBody, string $expectedReason): void {
    $postCalls = 0;
    Http::preventStrayRequests();
    Http::fake(function (Request $request) use (&$postCalls, $rejectionBody, $rejectionStatus) {
        $postCalls++;
        if ($postCalls === 1) {
            return Http::response($rejectionBody, $rejectionStatus);
        }

        return Http::response(cmiAmbiguousProviderSuccessResponse($request));
    });
    $this->app->instance(RegressionPredictor::class, app(TabFmRegressionClient::class));

    $action = app(EvaluateCmiCommand::class);
    $firstKey = (string) Str::uuid();
    $first = $action->handle(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt,
        $this->cmiOutcomeProgram,
        $this->cmiOutcomeRevision,
        $firstKey,
    );
    $replay = $action->handle(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt,
        $this->cmiOutcomeProgram,
        $this->cmiOutcomeRevision,
        $firstKey,
    );
    $status = app(CmiCourseStatusProjection::class)->forProgram(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt->fresh(),
        $this->cmiOutcomeProgram->fresh(),
    );
    $work = CmiPairWork::query()
        ->where('admission_attempt_id', $this->cmiOutcomeAttempt->getKey())
        ->where('program_id', $this->cmiOutcomeProgram->getKey())
        ->firstOrFail();

    expect($first['command']['reason'])->toBe($expectedReason)
        ->and($first['model']['prediction_origin'])->toBe('not_executed')
        ->and($replay)->toBe($first)
        ->and($status['result_state'])->toBe('failed')
        ->and($work->state)->toBe(CmiPairWork::STATE_FAILED)
        ->and($postCalls)->toBe(1);

    $second = $action->handle(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt->fresh(),
        $this->cmiOutcomeProgram->fresh(),
        $this->cmiOutcomeRevision,
        (string) Str::uuid(),
        $status['context_digest'],
    );
    expect($second['command']['status'])->toBe('succeeded')
        ->and($postCalls)->toBe(2);
})->with([
    'validation rejection' => [400, ['error' => 'invalid_request'], 'worker_unavailable'],
    'busy admission hold' => [503, ['status' => 'unavailable', 'reason' => 'busy'], 'busy'],
]);
test('published CMI comparison remains selected-source scoped and holds when its selected source is damaged', function (): void {
    $activation = AdmissionBenchmarkActivation::currentForCycle((int) $this->cmiOutcomeAttempt->academic_cycle_id);
    $set = AdmissionBenchmarkSet::query()->findOrFail($activation?->benchmark_set_id);
    $published = app(CmiContextBuilder::class)->captureComparison(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt,
        $this->cmiOutcomeProgram,
    );

    expect($published['source']['benchmark_set_id'])->toBe((int) $set->getKey())
        ->and($published['comparisons']['education']['source'])->toBe('published_successor')
        ->and($published['basis']['context_sha256'])->not->toBeNull();

    $programPins = $set->publication_manifest_json['programs'];
    $siblingPin = collect($programPins)->first(
        fn (array $pin, string|int $programId): bool => (int) $programId !== (int) $this->cmiOutcomeProgram->getKey(),
    );
    $siblingRevision = AdmissionBenchmarkRevision::query()
        ->where('revision_identity', $siblingPin['revision_identity'])
        ->firstOrFail();
    DB::table('admission_benchmark_revisions')->where('id', $siblingRevision->getKey())
        ->update(['content' => json_encode(['fictional_damage' => true], JSON_THROW_ON_ERROR)]);

    $siblingDamaged = app(CmiContextBuilder::class)->captureComparison(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt,
        $this->cmiOutcomeProgram,
    );
    expect($siblingDamaged['comparisons']['education']['source'])->toBe('published_successor')
        ->and($siblingDamaged['basis']['context_sha256'])->toBeNull()
        ->and($siblingDamaged['availability']['status'])->toBe('available');

    $selectedPin = $programPins[(string) $this->cmiOutcomeProgram->getKey()];
    $selectedRevision = AdmissionBenchmarkRevision::query()
        ->where('revision_identity', $selectedPin['revision_identity'])
        ->firstOrFail();
    DB::table('admission_benchmark_revisions')->where('id', $selectedRevision->getKey())
        ->update(['content' => json_encode(['fictional_damage' => true], JSON_THROW_ON_ERROR)]);

    $selectedDamaged = app(CmiContextBuilder::class)->captureComparison(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt,
        $this->cmiOutcomeProgram,
    );
    expect($selectedDamaged['source'])->toBeNull()
        ->and($selectedDamaged['availability']['status'])->toBe('held')
        ->and($selectedDamaged['availability']['reason'])->toBe('selected_course_source_unavailable');
});

test('a post-dispatch timeout with a changed sibling remains uncertain and requires reviewed retry after restoration', function (): void {
    $activation = AdmissionBenchmarkActivation::currentForCycle((int) $this->cmiOutcomeAttempt->academic_cycle_id);
    $set = AdmissionBenchmarkSet::query()->findOrFail($activation?->benchmark_set_id);
    $programPins = $set->publication_manifest_json['programs'];
    $siblingPin = collect($programPins)->first(
        fn (array $pin, string|int $programId): bool => (int) $programId !== (int) $this->cmiOutcomeProgram->getKey(),
    );
    $siblingRevision = AdmissionBenchmarkRevision::query()
        ->where('revision_identity', $siblingPin['revision_identity'])
        ->firstOrFail();
    $originalContent = DB::table('admission_benchmark_revisions')
        ->where('id', $siblingRevision->getKey())->value('content');
    $postCalls = 0;
    Http::preventStrayRequests();
    Http::fake(function (Request $request) use (&$postCalls, $siblingRevision) {
        $postCalls++;
        if ($postCalls === 1) {
            DB::table('admission_benchmark_revisions')->where('id', $siblingRevision->getKey())
                ->update(['content' => json_encode(['fictional_damage' => true], JSON_THROW_ON_ERROR)]);

            throw new ConnectionException('simulated provider response loss while a sibling source changed');
        }

        return Http::response(cmiAmbiguousProviderSuccessResponse($request));
    });
    $this->app->instance(RegressionPredictor::class, app(TabFmRegressionClient::class));

    $action = app(EvaluateCmiCommand::class);
    $key = (string) Str::uuid();
    $uncertain = $action->handle(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt,
        $this->cmiOutcomeProgram,
        $this->cmiOutcomeRevision,
        $key,
    );
    $operation = Operation::query()
        ->where('type', CmiEvaluationCommandStore::TYPE)
        ->where('idempotency_key', app(CmiEvaluationCommandStore::class)->operationKey($key))
        ->firstOrFail();
    $work = CmiPairWork::query()
        ->where('admission_attempt_id', $this->cmiOutcomeAttempt->getKey())
        ->where('program_id', $this->cmiOutcomeProgram->getKey())
        ->firstOrFail();
    expect($uncertain['command']['reason'])->toBe('execution_outcome_unknown')
        ->and($uncertain['comparisons'])->toBe([])
        ->and($uncertain['model']['prediction_origin'])->toBe('unknown')
        ->and($operation->payload['result']['command']['reason'])->toBe('execution_outcome_unknown')
        ->and($operation->payload['result']['comparisons'])->toBe([])
        ->and($work->state)->toBe(CmiPairWork::STATE_UNCERTAIN)
        ->and($work->reason)->toBe('execution_outcome_unknown')
        ->and($postCalls)->toBe(1);

    DB::table('admission_benchmark_revisions')->where('id', $siblingRevision->getKey())
        ->update(['content' => $originalContent]);
    $status = app(CmiCourseStatusProjection::class)->forProgram(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt->fresh(),
        $this->cmiOutcomeProgram->fresh(),
    );
    expect($status['result_state'])->toBe('uncertain')
        ->and($status['review_retry_allowed'])->toBeTrue();
    expect(fn () => $action->handle(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt->fresh(),
        $this->cmiOutcomeProgram->fresh(),
        $this->cmiOutcomeRevision,
        (string) Str::uuid(),
        $status['context_digest'],
    ))->toThrow(BenchmarkDraftConflict::class, 'This pair has an uncertain execution.');

    $reviewed = $action->handle(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt->fresh(),
        $this->cmiOutcomeProgram->fresh(),
        $this->cmiOutcomeRevision,
        (string) Str::uuid(),
        $status['context_digest'],
        reviewedNewAttempt: true,
    );
    expect($reviewed['command']['status'])->toBe('succeeded')
        ->and($postCalls)->toBe(2);
});

test('an invalid active successor manifest cannot fall back to the mutable draft comparison', function (): void {
    $activation = AdmissionBenchmarkActivation::currentForCycle((int) $this->cmiOutcomeAttempt->academic_cycle_id);
    $set = AdmissionBenchmarkSet::query()->findOrFail($activation?->benchmark_set_id);
    $draftExists = DB::table('admission_benchmark_revisions')
        ->where('revision_identity', $this->cmiOutcomeRevision)
        ->exists();
    expect($draftExists)->toBeTrue();

    $manifest = $set->publication_manifest_json;
    $manifest['protocol'] = 'fictional-invalid-protocol';
    DB::table('admission_benchmark_sets')->where('id', $set->getKey())
        ->update(['publication_manifest_json' => json_encode($manifest, JSON_THROW_ON_ERROR)]);

    $comparison = app(CmiContextBuilder::class)->captureComparison(
        $this->cmiOutcomeActor,
        $this->cmiOutcomeAttempt,
        $this->cmiOutcomeProgram,
    );
    expect($comparison['source'])->toBeNull()
        ->and($comparison['availability']['status'])->toBe('held')
        ->and($comparison['availability']['reason'])->toBe('selected_course_source_unavailable');
});
test('fresh applicant Load is held for a draft-only cycle while existing request replay and join ignore the manifest', function (): void {
    config([
        'queue.default' => 'database',
        'queue.connections.cmi-preparation.connection' => 'sqlite',
        'queue.connections.cmi-preparation.table' => 'jobs',
        'queue.connections.cmi-preparation.retry_after' => 300,
        'queue.connections.cmi-preparation.after_commit' => true,
        'admission_engine.cmi_preparation.enabled' => true,
        'admission_engine.cmi_preparation.consumers' => 1,
        'admission_engine.cmi_preparation.job_timeout_seconds' => 210,
        'admission_engine.cmi_preparation.worker_timeout_seconds' => 240,
        'admission_engine.cmi_preparation.provider_timeout_seconds' => 120.0,
        'admission_engine.cmi_preparation.command_deadline_seconds' => 180,
        'admission_engine.tabfm_regression.timeout_seconds' => 120.0,
        'admission_engine.tabfm_regression.connect_timeout_seconds' => 1.0,
        'admission_engine.tabfm_regression.command_deadline_seconds' => 180,
    ]);
    Queue::fake();
    $action = app(QueueApplicantCmiPreparation::class);
    $key = (string) Str::uuid();
    $created = $action->handle($this->cmiOutcomeActor, $this->cmiOutcomeAttempt, $key);
    $request = CmiApplicantPreparation::query()->findOrFail($created['request_id']);

    $activation = AdmissionBenchmarkActivation::currentForCycle((int) $this->cmiOutcomeAttempt->academic_cycle_id);
    $set = AdmissionBenchmarkSet::query()->findOrFail($activation?->benchmark_set_id);
    $manifest = $set->publication_manifest_json;
    $manifest['protocol'] = 'fictional-invalid-protocol';
    DB::table('admission_benchmark_sets')->where('id', $set->getKey())
        ->update(['publication_manifest_json' => json_encode($manifest, JSON_THROW_ON_ERROR)]);

    $replayed = $action->handle($this->cmiOutcomeActor, $this->cmiOutcomeAttempt, $key);
    $joined = $action->handle($this->cmiOutcomeActor, $this->cmiOutcomeAttempt, (string) Str::uuid());
    expect($replayed['request_id'])->toBe((int) $request->getKey())
        ->and($joined['request_id'])->toBe((int) $request->getKey())
        ->and(CmiApplicantPreparation::query()->where('admission_attempt_id', $this->cmiOutcomeAttempt->getKey())->count())->toBe(1)
        ->and(DB::table('cmi_applicant_preparation_commands')->where('admission_attempt_id', $this->cmiOutcomeAttempt->getKey())->count())->toBe(2)
        ->and(Queue::pushed(CmiApplicantPreparationJob::class))->toHaveCount(1);

    $secondCase = createFictionalCmiAcceptedApplicant($this->cmiOutcomeFixture);
    $originalCycle = AcademicCycle::query()->findOrFail($this->cmiOutcomeAttempt->academic_cycle_id);
    $originalCycle->update(['is_active' => false]);
    $draftOnlyCycle = AcademicCycle::query()->create([
        'institution_id' => (int) $originalCycle->institution_id,
        'code' => 'SYN-CMI-DRAFT-'.strtoupper(Str::random(8)),
        'name' => 'Fictional CMI draft-only cycle',
        'opens_on' => '2026-01-01',
        'closes_on' => '2026-12-31',
        'is_active' => true,
    ]);
    $secondAttempt = $secondCase['attempt']->fresh();
    $secondAttempt->forceFill(['academic_cycle_id' => (int) $draftOnlyCycle->getKey()])->save();
    $draftOnlyContext = app(CmiBenchmarkContext::class)->forAttempt($secondAttempt->fresh());
    expect($draftOnlyContext['complete'])->toBeFalse()
        ->and($draftOnlyContext['is_published_successor'])->toBeFalse()
        ->and($draftOnlyContext['baseline_sources'])->toBe([]);

    $requestCount = CmiApplicantPreparation::query()->count();
    $commandCount = DB::table('cmi_applicant_preparation_commands')->count();
    $freshAttemptKey = (string) Str::uuid();
    expect(fn () => $action->handle(
        $this->cmiOutcomeActor,
        $secondAttempt->fresh(),
        $freshAttemptKey,
    ))->toThrow(BenchmarkDraftConflict::class, 'The current published CMI course context could not be confirmed. No new request was started.');
    expect(CmiApplicantPreparation::query()->count())->toBe($requestCount)
        ->and(DB::table('cmi_applicant_preparation_commands')->count())->toBe($commandCount)
        ->and(DB::table('cmi_applicant_preparation_commands')->where('command_key', strtolower($freshAttemptKey))->exists())->toBeFalse()
        ->and(Queue::pushed(CmiApplicantPreparationJob::class))->toHaveCount(1);
});
