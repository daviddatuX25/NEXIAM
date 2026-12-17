<?php

use App\AdmissionEngine\Actions\ClaimCmiPairWork;
use App\AdmissionEngine\Actions\EvaluateCmiCommand;
use App\AdmissionEngine\Contracts\RegressionPredictor;
use App\AdmissionEngine\Queries\CmiCourseStatusProjection;
use App\AdmissionEngine\Support\CmiBenchmarkContext;
use App\AdmissionEngine\Support\CmiContextBuilder;
use App\AdmissionEngine\Support\CmiPreparationBudget;
use App\Authorization\GovernanceAuthorizer;
use App\Consultation\Actions\PublishConsultationSession;
use App\Consultation\Actions\UnpublishConsultationSession;
use App\Consultation\Jobs\CmiPreparationJob;
use App\Consultation\Jobs\CmiSessionPreparationJob;
use App\Consultation\Support\CmiPreparationSessionAccess;
use App\Models\Admission\CmiPairWork;
use App\Models\Admission\CmiSessionPreparation;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Consultation\ConsultationSession;
use App\Models\Foundation\AcademicCycle;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\Support\FictionalCmiEvaluationTestServiceProvider;

require_once __DIR__.'/../../Support/FictionalCmiJourney.php';
require_once __DIR__.'/../../Support/BenchmarkFixtureHelpers.php';

beforeEach(function (): void {
    $connection = DB::connection();
    if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:'
        || $connection->transactionLevel() !== 1) {
        throw new RuntimeException('Published CMI version tests require an isolated SQLite transaction.');
    }
    $connection->rollBack();
    $this->publishedVersionDb = createFictionalCmiOwnedTarget();
    $this->publishedVersionStorage = '/tmp/'.basename($this->publishedVersionDb, '.sqlite').'-storage';
    if (! mkdir($this->publishedVersionStorage, 0700)) {
        throw new RuntimeException('Could not create isolated published-version storage.');
    }
    $fixture = bootstrapFictionalCmiJourney($this->publishedVersionDb, $this->publishedVersionStorage);
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => $this->publishedVersionDb,
        'database.connections.sqlite.url' => null,
        'queue.default' => 'database',
        'queue.connections.cmi-preparation.connection' => 'sqlite',
        'queue.connections.cmi-preparation.table' => 'jobs',
        'queue.connections.cmi-preparation.retry_after' => 300,
        'queue.connections.cmi-preparation.after_commit' => true,
        'filesystems.disks.local.root' => $this->publishedVersionStorage,
        'filesystems.disks.public.root' => $this->publishedVersionStorage.'/public',
        'education_catalogs.intake_enabled' => true,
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
    putenv('NEXIAM_CMI_FICTIONAL_DATABASE='.$this->publishedVersionDb);
    $guidanceActor = User::query()->findOrFail($fixture['guidance_id']);
    $cycle = AcademicCycle::query()->findOrFail($fixture['cycle_id']);
    publishFictionalCmiSuccessorFixture($guidanceActor, $cycle);
    $this->app->register(FictionalCmiEvaluationTestServiceProvider::class);
    $this->publishedVersionCase = createFictionalCmiAcceptedApplicant($fixture);
    $this->publishedVersionActor = $this->publishedVersionCase['actor'];
    $this->publishedVersionAttempt = $this->publishedVersionCase['attempt'];
});

afterEach(function (): void {
    putenv('NEXIAM_CMI_FICTIONAL_DATABASE');
    if (isset($this->publishedVersionDb) && is_file($this->publishedVersionDb)
        && ! is_link($this->publishedVersionDb) && str_starts_with($this->publishedVersionDb, '/tmp/nexiam-cmi-fictional-')) {
        unlink($this->publishedVersionDb);
    }
    if (isset($this->publishedVersionStorage) && is_dir($this->publishedVersionStorage)
        && str_starts_with($this->publishedVersionStorage, '/tmp/nexiam-cmi-fictional-')) {
        File::deleteDirectory($this->publishedVersionStorage);
    }
});

test('automatic pair work is pinned to the published version and held after unpublish before inference', function (): void {
    Queue::fake();
    $session = ConsultationSession::factory()->create([
        'academic_cycle_id' => $this->publishedVersionAttempt->academic_cycle_id,
    ]);
    ConsultationAssignment::factory()->create([
        'consultation_session_id' => $session->getKey(),
        'admission_attempt_id' => $this->publishedVersionAttempt->getKey(),
    ]);
    $published = app(PublishConsultationSession::class)->handle($session, $this->publishedVersionActor, (int) $session->version);
    $preparation = CmiSessionPreparation::query()->firstOrFail();

    (new CmiSessionPreparationJob((int) $preparation->getKey(), (string) $preparation->request_uuid))->handle(
        app(CmiPreparationBudget::class),
        app(CmiPreparationSessionAccess::class),
        app(CmiBenchmarkContext::class),
        app(CmiContextBuilder::class),
        app(CmiCourseStatusProjection::class),
        app(ClaimCmiPairWork::class),
        app(GovernanceAuthorizer::class),
    );
    $work = CmiPairWork::query()
        ->where('consultation_session_id', $session->getKey())
        ->firstOrFail();
    expect($work->pinned_context['preparation_trigger'])->toBe('release_day_publish')
        ->and($work->pinned_context['published_version'])->toBe((int) $preparation->published_version);

    app(UnpublishConsultationSession::class)->handle($published, $this->publishedVersionActor, (int) $published->version, 'Synthetic schedule correction');
    (new CmiPreparationJob((int) $work->getKey(), (string) $work->claim_token))->handle(
        app(ClaimCmiPairWork::class),
        app(CmiPreparationBudget::class),
        app(CmiPreparationSessionAccess::class),
        app(EvaluateCmiCommand::class),
    );

    expect($work->fresh()->state)->toBe(CmiPairWork::STATE_FAILED)
        ->and($work->fresh()->reason)->toBe('preparation_context_changed')
        ->and(app(RegressionPredictor::class)->calls)->toBe(0);
});
