<?php

use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\FictionalCmiEvaluationTestServiceProvider;

require_once __DIR__.'/../../Support/FictionalCmiJourney.php';
require_once __DIR__.'/../../Support/BenchmarkFixtureHelpers.php';

beforeEach(function (): void {
    $connection = DB::connection();
    if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:'
        || $connection->transactionLevel() !== 1) {
        throw new RuntimeException('Superadmin CMI tests require an isolated SQLite transaction.');
    }
    $connection->rollBack();
    $this->superadminCmiDb = createFictionalCmiOwnedTarget();
    $this->superadminCmiStorage = '/tmp/'.basename($this->superadminCmiDb, '.sqlite').'-storage';
    if (! mkdir($this->superadminCmiStorage, 0700)) {
        throw new RuntimeException('Could not create isolated superadmin CMI storage.');
    }
    $fixture = bootstrapFictionalCmiJourney($this->superadminCmiDb, $this->superadminCmiStorage);
    config([
        'database.default' => 'sqlite',
        'database.connections.sqlite.database' => $this->superadminCmiDb,
        'database.connections.sqlite.url' => null,
        'filesystems.disks.local.root' => $this->superadminCmiStorage,
        'filesystems.disks.public.root' => $this->superadminCmiStorage.'/public',
        'education_catalogs.intake_enabled' => true,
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
            'timeout_seconds' => 120.0,
            'command_deadline_seconds' => 180,
            'protocol' => 'tabfm-regression-matrix-v1',
        ],
    ]);
    DB::purge('sqlite');
    DB::setDefaultConnection('sqlite');
    putenv('NEXIAM_CMI_FICTIONAL_DATABASE='.$this->superadminCmiDb);
    $guidanceActor = User::query()->findOrFail($fixture['guidance_id']);
    $cycle = AcademicCycle::query()->findOrFail($fixture['cycle_id']);
    publishFictionalCmiSuccessorFixture($guidanceActor, $cycle);
    $this->app->register(FictionalCmiEvaluationTestServiceProvider::class);
    $this->superadminCmiCase = createFictionalCmiAcceptedApplicant($fixture);
});

afterEach(function (): void {
    putenv('NEXIAM_CMI_FICTIONAL_DATABASE');
    if (isset($this->superadminCmiDb) && is_file($this->superadminCmiDb)
        && ! is_link($this->superadminCmiDb) && str_starts_with($this->superadminCmiDb, '/tmp/nexiam-cmi-fictional-')) {
        unlink($this->superadminCmiDb);
    }
    if (isset($this->superadminCmiStorage) && is_dir($this->superadminCmiStorage)
        && str_starts_with($this->superadminCmiStorage, '/tmp/nexiam-cmi-fictional-')) {
        File::deleteDirectory($this->superadminCmiStorage);
    }
});

test('institutional superadmin can load and evaluate student CMI comparisons and preparation while foreign superadmin is denied', function (): void {
    $attempt = $this->superadminCmiCase['attempt'];
    $superadmin = User::query()->with('authenticationState')->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $superadmin->staffProfile()->update(['active_cycle_code' => null]);
    $superadmin = $superadmin->fresh(['authenticationState']);

    $program = Program::query()
        ->where('institution_id', $attempt->institution_id)
        ->where('is_active', true)
        ->where('is_admission_offered', true)
        ->orderBy('id')
        ->firstOrFail();

    $shown = $this->actingAs($superadmin)
        ->getJson(route('admission-support.cmi.show', ['attempt' => $attempt->id, 'program' => $program->id]))
        ->assertOk()
        ->assertJsonPath('program.id', $program->id);

    $this->actingAs($superadmin)
        ->getJson(route('admission-support.cmi.preparation', $attempt))
        ->assertOk()
        ->assertJson(['request' => null]);

    $this->actingAs($superadmin)
        ->postJson(route('admission-support.cmi.evaluate', ['attempt' => $attempt->id, 'program' => $program->id]), [
            'draft_revision_identity' => $shown->json('source.revision_identity'),
            'idempotency_key' => (string) Str::uuid(),
            'context_digest' => $shown->json('model.context_digest'),
        ])
        ->assertOk()
        ->assertJsonPath('model.status', 'available');

    $otherInstitution = Institution::query()->create([
        'code' => 'SYN-INST-CMI-999',
        'name' => 'Foreign CMI Institution',
    ]);
    $otherCycle = AcademicCycle::query()->create([
        'institution_id' => $otherInstitution->id,
        'code' => 'FOR-CMI-CYCLE-2026',
        'name' => 'Foreign CMI Cycle',
        'school_year' => '2026-2027',
        'semester' => 'First',
        'opens_on' => now()->subDay()->toDateString(),
        'closes_on' => now()->addMonths(3)->toDateString(),
        'is_active' => true,
    ]);
    $foreignAdmin = User::factory()->create(['email' => 'foreign.cmi.admin@nexiam.test']);
    $foreignAdmin->assignRole('institutional_admin');
    StaffProfile::query()->create([
        'user_id' => $foreignAdmin->id,
        'institution_id' => $otherInstitution->id,
        'office' => 'admin',
        'active_cycle_code' => $otherCycle->code,
        'program_codes' => [],
        'status' => StaffProfile::STATUS_ACTIVE,
    ]);
    $foreignAdmin->authenticationState()->create([
        'session_version' => 1,
        'activation_completed_at' => now(),
        'password_set_at' => now(),
        'two_factor_generation' => 'foreign-cmi-admin-test',
    ]);
    $foreignAdmin = $foreignAdmin->fresh(['authenticationState']);

    $this->actingAs($foreignAdmin)
        ->getJson(route('admission-support.cmi.show', ['attempt' => $attempt->id, 'program' => $program->id]))
        ->assertForbidden();

    $this->actingAs($foreignAdmin)
        ->getJson(route('admission-support.cmi.preparation', $attempt))
        ->assertForbidden();
});
