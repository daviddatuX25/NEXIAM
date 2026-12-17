<?php

declare(strict_types=1);

use App\Admission\Actions\AcceptAdmissionAttempt;
use App\Admission\Actions\SubmitAdmissionAttempt;
use App\Admission\Data\AdmissionIntakeData;
use App\AdmissionEngine\Contracts\RegressionPredictor;
use App\AdmissionEngine\Support\CmiEvaluationCommandStore;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Admission\ProgramPool;
use App\Models\Admission\ProgramSelection;
use App\Models\Communications\PublicPolicy;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Operation;
use App\Models\Foundation\Program;
use App\Models\Release\ConsultationDecision;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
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
        throw new RuntimeException('The fictional CMI journey requires the isolated SQLite test transaction before setup.');
    }
    $connection->rollBack();
    $this->fictionalCmiDatabase = createFictionalCmiOwnedTarget();
    $this->fictionalCmiStorage = '/tmp/'.basename($this->fictionalCmiDatabase, '.sqlite').'-storage';
    if (! mkdir($this->fictionalCmiStorage, 0700)) {
        throw new RuntimeException('Could not exclusively create fictional CMI storage.');
    }
    $fixture = bootstrapFictionalCmiJourney($this->fictionalCmiDatabase, $this->fictionalCmiStorage);
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => $this->fictionalCmiDatabase,
        'database.connections.sqlite.url' => null,
        'filesystems.disks.local.root' => $this->fictionalCmiStorage,
        'filesystems.disks.public.root' => $this->fictionalCmiStorage.'/public',
        'education_catalogs.intake_enabled' => true,
        'admission_engine.successor_authoring_enabled' => true,
        'admission_engine.profile_generation_enabled' => true,
        'admission_engine.cmi_enabled' => true,
        'admission_engine.tabfm_regression' => [
            'endpoint' => 'http://fictional-test-adapter.invalid',
            'signing_secret' => '',
            'execution_enabled' => false,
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
    if (DB::connection()->getDatabaseName() !== $this->fictionalCmiDatabase
        || DB::connection()->transactionLevel() !== 0) {
        throw new RuntimeException('The fictional CMI journey requires the exact owned SQLite file without an enclosing transaction.');
    }
    putenv('NEXIAM_CMI_FICTIONAL_DATABASE='.$this->fictionalCmiDatabase);
    $this->app->register(FictionalCmiEvaluationTestServiceProvider::class);
    $this->fictionalCmiFixture = $fixture;
});

afterEach(function (): void {
    if (isset($this->fictionalCmiDatabase) && is_file($this->fictionalCmiDatabase)
        && ! is_link($this->fictionalCmiDatabase)
        && str_starts_with($this->fictionalCmiDatabase, '/tmp/nexiam-cmi-fictional-')
        && str_ends_with($this->fictionalCmiDatabase, '.sqlite')) {
        unlink($this->fictionalCmiDatabase);
    }
    if (isset($this->fictionalCmiStorage) && is_dir($this->fictionalCmiStorage)
        && str_starts_with($this->fictionalCmiStorage, '/tmp/nexiam-cmi-fictional-')) {
        File::deleteDirectory($this->fictionalCmiStorage);
    }
    putenv('NEXIAM_CMI_FICTIONAL_DATABASE');
    Carbon::setTestNow();
});

test('one fictional public applicant reaches persisted advisory CMI and independent comparisons without placement', function (): void {
    $institution = Institution::query()->findOrFail($this->fictionalCmiFixture['institution_id']);
    $cycle = AcademicCycle::query()->findOrFail($this->fictionalCmiFixture['cycle_id']);
    $actor = User::query()->findOrFail($this->fictionalCmiFixture['guidance_id']);
    $program = Program::query()->where('institution_id', $institution->id)->where('code', 'BSIT')->firstOrFail();
    $window = ApplicationWindow::query()->where('academic_cycle_id', $cycle->id)->where('code', 'SYN-WINDOW-2026-A')->firstOrFail();
    $policy = PublicPolicy::designatedIntake((int) $institution->id)
        ?? throw new RuntimeException('A designated public intake policy is required for the fictional applicant.');
    $policyRevision = $policy->publishedRevision
        ?? throw new RuntimeException('The public intake policy must have a published revision.');

    $default = app(UnreviewedCmiDefaults::class)->forProgram('BSIT');
    expect(collect($default['education_relationship_proposals'])
        ->whereIn('pathway', ['als', 'other', 'unknown']))->toBeEmpty();
    $educationProposal = collect($default['education_relationship_proposals'])->first(static fn (array $proposal): bool => ($proposal['pathway'] ?? null) === 'new'
        && ($proposal['source_namespace'] ?? null) === 'application-suggestions.json#shs'
        && ($proposal['status'] ?? null) === 'unreviewed'
        && ($proposal['source_key'] ?? null) === 'legacy-strand-stem'
        && ($proposal['category'] ?? null) !== null,
    );
    expect($educationProposal)->not->toBeNull();
    $entryId = DB::table('education_catalog_source_crosswalks')
        ->where('institution_id', $institution->id)
        ->where('source_namespace', $educationProposal['source_namespace'])
        ->where('source_key', $educationProposal['source_key'])
        ->value('education_catalog_entry_id');
    $entry = EducationCatalogEntry::query()->where('institution_id', $institution->id)->findOrFail($entryId);

    $submission = app(SubmitAdmissionAttempt::class)->handle(
        $institution,
        $cycle,
        $window,
        new AdmissionIntakeData(
            firstName: 'Fictional',
            lastName: 'CMI Journey',
            birthdate: '2008-04-12',
            sex: 'female',
            contactEmail: 'fictional-cmi-journey@example.test',
            applicantType: 'new',
            programPreferenceCodes: ['BSIT', 'BA-Psych'],
            contactPhone: '09170000001',
            lastSchoolEnrolled: 'Fictional Practice Senior High School',
            strand: $entry->name,
            addressLine: '1 Fictional Test Lane',
            city: 'Tagudin',
            province: 'Ilocos Sur',
            zipCode: '2714',
            termsAccepted: true,
            publicPolicyId: (int) $policy->id,
            publicPolicyRevisionId: (int) $policyRevision->id,
            publicPolicyRevisionDigest: $policyRevision->contentDigest(),
            gwa: 86.25,
            gwaScale: 'percentage_100',
            indigenousPeoplesStatus: 'no',
            pwdStatus: 'no',
            soloParentStatus: 'no',
            fourPsStatus: 'no',
            citizenship: 'Filipino',
            placeOfBirth: 'Tagudin, Ilocos Sur',
            shsCompletionStatus: 'graduated',
            shsSchoolAddress: 'Tagudin, Ilocos Sur',
            shsCompletionMonth: 5,
            shsCompletionYear: 2026,
            educationCatalogEntryId: (int) $entry->id,
            educationCatalogEntryVersion: (int) $entry->version,
            educationCatalogChoice: 'listed',
        ),
        'public',
    );
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $submitted = $submission['attempt'];
    $submitted->forceFill(['payload' => [...$submitted->payload, 'cmi_data_kind' => 'fictional']])->save();
    $attempt = app(AcceptAdmissionAttempt::class)->handle($submitted, $registrar, 1);
    $routeParameters = ['attempt' => $attempt->getKey(), 'program' => $program->getKey()];

    $scores = recordFictionalCmiFinalAptitudes($attempt, $cycle, $actor);
    $attempt->refresh();
    $resultSet = DB::table('assessment_result_sets')
        ->join('assessment_administrations', 'assessment_administrations.id', '=', 'assessment_result_sets.administration_id')
        ->where('assessment_administrations.admission_attempt_id', $attempt->id)
        ->where('assessment_result_sets.status', 'finalized')
        ->first(['assessment_result_sets.id', 'assessment_result_sets.conversion_revision_vector_json']);
    expect($resultSet)->not->toBeNull()
        ->and($scores['grading_session']->status)->toBe('finalized')
        ->and(json_decode($resultSet->conversion_revision_vector_json, true, flags: JSON_THROW_ON_ERROR)['typed_outputs'])->toHaveCount(6)
        ->and($scores['assessment']['session']->label)->toContain('Fictional software-only')
        ->and($attempt->status)->toBe(AdmissionAttempt::STATUS_ACCEPTED)
        ->and((float) $attempt->gwa)->toBe(86.25)
        ->and($attempt->education_catalog_entry_id)->toBe((int) $entry->id)
        ->and((int) $attempt->education_catalog_entry_version)->toBe((int) $entry->version)
        ->and($attempt->education_catalog_choice)->toBe('listed')
        ->and($attempt->payload['cmi_data_kind'])->toBe('fictional');

    $draft = AdmissionBenchmarkDraft::query()->where('institution_id', $institution->id)
        ->where('program_id', $program->id)->where('academic_cycle_id', $cycle->id)->firstOrFail();
    $source = AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)
        ->where('version', $draft->current_version)->firstOrFail();
    expect($source->authoring_version)->toBe('successor-json-v6')
        ->and($source->content['draft_proposal']['status'])->toBe('unreviewed');
    expect($draft->publication_manifest_json)->toBeNull()
        ->and(AdmissionBenchmarkActivation::currentForCycle((int) $cycle->id))->toBeNull();
    $draftPreviewUrl = route('admission-support.cmi.show', $routeParameters)
        .'?draft_revision_identity='.urlencode((string) $source->revision_identity);
    $shown = $this->actingAs($actor)->getJson($draftPreviewUrl)->assertOk();
    $draftCapture = $shown->json();
    expect($shown->json('practice_data'))->toBeTrue()
        ->and($shown->json('practice_data_label'))->toBe('Fictional student data')
        ->and($draftCapture['availability'])->toBe(['status' => 'available', 'reason' => null])
        ->and($draftCapture['execution'])->toBe(['allowed' => false, 'reason' => 'model_execution_disabled'])
        ->and($draftCapture['source']['revision_identity'])->toBe((string) $source->revision_identity)
        ->and($draftCapture['comparisons']['aptitude']['axes'])->toHaveCount(6)
        ->and($draftCapture['comparisons']['gwa']['value'])->toBe(86.25)
        ->and($draftCapture['comparisons']['education']['status'])->toBe('available')
        ->and($draftCapture['comparisons']['education']['source_namespace'])->toBe($educationProposal['source_namespace'])
        ->and($draftCapture['comparisons']['education']['source_key'])->toBe($educationProposal['source_key']);

    publishFictionalCmiSuccessorFixture($actor, $cycle);
    config([
        'admission_engine.tabfm_regression.signing_secret' => 'fictional-test-adapter-does-not-use-network',
        'admission_engine.tabfm_regression.execution_enabled' => true,
    ]);
    $showUrl = route('admission-support.cmi.show', $routeParameters);
    $shown = $this->actingAs($actor)->getJson($showUrl)->assertOk();
    $capture = $shown->json();
    $activeSourceIdentity = (string) $capture['source']['revision_identity'];
    $activeSourceDigest = (string) $capture['source']['content_sha256'];
    expect($shown->json('practice_data'))->toBeTrue()
        ->and($shown->json('practice_data_label'))->toBe('Fictional student data')
        ->and($capture['availability'])->toBe(['status' => 'available', 'reason' => null])
        ->and($capture['execution'])->toBe(['allowed' => true, 'reason' => null])
        ->and($activeSourceIdentity)->toBe((string) $source->revision_identity)
        ->and($activeSourceDigest)->toBe((string) $source->content_sha256)
        ->and($capture['comparisons']['aptitude']['axes'])->toHaveCount(6)
        ->and($capture['comparisons']['gwa']['value'])->toBe(86.25)
        ->and($capture['comparisons']['education']['status'])->toBe('available')
        ->and($capture['comparisons']['education']['source_namespace'])->toBe($educationProposal['source_namespace'])
        ->and($capture['comparisons']['education']['source_key'])->toBe($educationProposal['source_key']);

    $predictor = app(RegressionPredictor::class);
    expect($predictor)->toBeInstanceOf(ConstantDecimalRegressionPredictor::class);
    $key = (string) Str::uuid();
    $evaluateUrl = route('admission-support.cmi.evaluate', $routeParameters);
    $request = [
        'draft_revision_identity' => $activeSourceIdentity,
        'idempotency_key' => $key,
        'context_digest' => $capture['context_digest'],
    ];
    $resultResponse = $this->actingAs($actor)->postJson($evaluateUrl, $request)->assertOk();
    $result = $resultResponse->json();
    $replay = $this->actingAs($actor)->postJson($evaluateUrl, $request)->assertOk()->json();
    $commandUrl = route('admission-support.cmi.command', [...$routeParameters, 'commandKey' => $key]);
    $persisted = $this->actingAs($actor)->getJson($commandUrl)->assertOk()->json();
    $receipt = Operation::query()
        ->where('type', 'cmi.evaluation')
        ->where('idempotency_key', app(CmiEvaluationCommandStore::class)->operationKey($key))
        ->firstOrFail();

    expect($resultResponse->json('command.status'))->toBe('succeeded')
        ->and($result['model']['prediction_origin'])->toBe('test_adapter')
        ->and($result['model']['provenance']['package'])->toBe('test_adapter_not_a_model')
        ->and($result['model']['provenance']['checkpoint_identity'])->toBe('test_adapter_not_a_model')
        ->and($result['comparisons']['aptitude']['axes'])->toHaveCount(6)
        ->and($receipt->status)->toBe(Operation::STATUS_SUCCEEDED)
        ->and($receipt->payload['result']['model']['prediction_origin'])->toBe('test_adapter')
        ->and($receipt->payload['result']['model']['provenance']['package'])->toBe('test_adapter_not_a_model')
        ->and($result['comparisons']['gwa']['value'])->toBe(86.25)
        ->and($result['comparisons']['education']['source_key'])->toBe($educationProposal['source_key'])
        ->and($replay)->toBe($result)
        ->and($persisted['command']['status'])->toBe('succeeded')
        ->and($persisted['model']['prediction_origin'])->toBe('test_adapter')
        ->and($persisted['comparisons'])->toBe($result['comparisons'])
        ->and($predictor->calls)->toBe(1)
        ->and(ConsultationDecision::query()->where('admission_attempt_id', $attempt->id)->exists())->toBeFalse()
        ->and(ProgramPool::query()->where('admission_attempt_id', $attempt->id)->exists())->toBeFalse()
        ->and(ProgramSelection::query()->where('admission_attempt_id', $attempt->id)->exists())->toBeFalse();

    $secondKey = (string) Str::uuid();
    $secondResult = $this->actingAs($actor)->postJson($evaluateUrl, [
        ...$request,
        'idempotency_key' => $secondKey,
    ])->assertOk()->json();
    $this->actingAs($actor)->getJson($showUrl)->assertOk()
        ->assertJsonPath('command.idempotency_key', $secondKey)
        ->assertJsonPath('command.applicability', 'current')
        ->assertJsonPath('command.historical', false);
    $courseStatus = $this->actingAs($actor)->getJson(route('admission-support.cmi.courses', [
        'attempt' => $attempt->getKey(),
    ]))->assertOk()->json('programs');
    $programStatus = collect($courseStatus)->firstWhere('id', (int) $program->getKey());
    expect($secondResult['command']['idempotency_key'])->toBe($secondKey)
        ->and($secondResult['command']['status'])->toBe('succeeded')
        ->and($secondResult['model']['prediction_origin'])->toBe('test_adapter')
        ->and(Operation::query()->where('idempotency_key', app(CmiEvaluationCommandStore::class)->operationKey($secondKey))->exists())->toBeTrue()
        ->and($programStatus['result_state'])->toBe('historical')
        ->and($programStatus['current_result'])->toBeNull()
        ->and($predictor->calls)->toBe(2);
    $attempt->forceFill(['gwa' => 87.25])->save();
    $this->actingAs($actor)->getJson($showUrl)->assertOk()
        ->assertJsonPath('comparisons.gwa.value', 87.25)
        ->assertJsonPath('source.revision_identity', $activeSourceIdentity)
        ->assertJsonPath('source.content_sha256', $activeSourceDigest)
        ->assertJsonPath('command.historical', true)
        ->assertJsonPath('command.applicability', 'evidence_changed')
        ->assertJsonPath('model.index', 42);
    $this->actingAs($actor)->getJson($commandUrl)->assertOk()
        ->assertJsonPath('comparisons.gwa.value', 86.25)
        ->assertJsonPath('model.index', 42);

});
