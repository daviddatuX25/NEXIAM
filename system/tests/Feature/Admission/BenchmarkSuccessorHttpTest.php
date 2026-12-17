<?php

use App\AdmissionEngine\Actions\RestoreBenchmarkSuccessorDraftRevision;
use App\AdmissionEngine\Queries\BenchmarkSuccessorDraftHistoryQuery;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use Database\Seeders\AdmissionBenchmarkSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

beforeEach(function (): void {
    $connection = DB::connection();

    if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
        throw new RuntimeException('Successor HTTP tests require isolated in-memory SQLite.');
    }

    if ($connection->transactionLevel() !== 1) {
        throw new RuntimeException('Expected RefreshDatabase to start its test transaction.');
    }

    $connection->rollBack();
    $this->artisan('migrate:fresh');

    if ($connection->transactionLevel() !== 0) {
        throw new RuntimeException('Successor HTTP requests must not have an enclosing test transaction.');
    }
});

function successorHttpFixture(): array
{
    seedE2Foundation();
    (new AdmissionBenchmarkSeeder)->run();

    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $program = Program::query()->where('institution_id', $institution->id)->where('code', 'BSIT')->firstOrFail();
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

    config(['admission_engine.successor_authoring_enabled' => true]);

    return [$actor, $program, $cycle];
}

function successorHttpUrl(Program $program, AcademicCycle $cycle, string $name, array $extra = []): string
{
    return route('setup.admission-support.benchmarks.successor.'.$name, [
        'program' => $program->getKey(), 'cycle' => $cycle->getKey(), ...$extra,
    ]);
}

function successorHttpStart(string $key = 'http-start'): array
{
    return ['reason' => 'Begin reviewed successor', 'idempotency_key' => $key];
}

function successorHttpSave(int $version, array $content, string $key = 'http-save'): array
{
    return ['content' => $content, 'expected_version' => $version, 'reason' => 'Save reviewed values', 'idempotency_key' => $key];
}

test('successor HTTP lifecycle is gated and supports scoped empty current start sparse save history and restore', function (): void {
    [$actor, $program, $cycle] = successorHttpFixture();
    $this->actingAs($actor);
    $current = successorHttpUrl($program, $cycle, 'current');

    config(['admission_engine.successor_authoring_enabled' => false]);
    $this->getJson($current)->assertNotFound();
    config(['admission_engine.successor_authoring_enabled' => true]);

    $this->getJson($current)->assertOk()->assertExactJson(['status' => 'success', 'draft' => null]);
    $this->postJson(successorHttpUrl($program, $cycle, 'start'), successorHttpStart())->assertOk()
        ->assertJsonPath('status', 'success')->assertJsonPath('revision.version', 1)->assertJsonPath('revision.content', []);

    $draft = AdmissionBenchmarkDraft::query()->firstOrFail();
    $identity = (string) $draft->draft_identity;
    $this->getJson($current)->assertOk()->assertJsonPath('draft.draft_identity', $identity)
        ->assertJsonPath('draft.current_version', 1);

    $content = ['categories' => ['highly' => ['gwa' => ['from' => 91.0]]]];
    $this->postJson(successorHttpUrl($program, $cycle, 'save'), successorHttpSave(1, $content))->assertOk()
        ->assertJsonPath('revision.version', 2)->assertJsonPath('revision.content.categories.highly.gwa.from', 91);

    $history = successorHttpUrl($program, $cycle, 'history', ['draftIdentity' => $identity]);
    $this->getJson($history)->assertOk()->assertJsonPath('draft_identity', $identity)
        ->assertJsonCount(2, 'revisions')->assertJsonPath('revisions.0.version', 1)
        ->assertJsonPath('revisions.1.version', 2);

    $sourceIdentity = (string) $draft->revisions()->where('version', 1)->value('revision_identity');
    $restoreUrl = successorHttpUrl($program, $cycle, 'restore', ['draftIdentity' => $identity]);
    $this->postJson($restoreUrl, [
        'source_revision_identity' => $sourceIdentity, 'expected_version' => 2,
        'reason' => 'Restore initial state', 'idempotency_key' => 'http-restore',
    ])->assertOk()->assertJsonPath('revision.version', 3)->assertJsonPath('revision.content', []);
});

test('malformed successor identities are rejected without querying UUID columns', function (): void {
    [$actor, $program, $cycle] = successorHttpFixture();
    $this->actingAs($actor);
    $history = successorHttpUrl($program, $cycle, 'history', ['draftIdentity' => 'not-a-uuid']);
    $restore = successorHttpUrl($program, $cycle, 'restore', ['draftIdentity' => 'not-a-uuid']);

    $this->getJson($history)->assertNotFound();
    $this->postJson($restore, [
        'source_revision_identity' => (string) Str::uuid(), 'expected_version' => 1,
        'reason' => 'Restore', 'idempotency_key' => 'malformed-restore',
    ])->assertNotFound();
    expect(fn () => app(BenchmarkSuccessorDraftHistoryQuery::class)->handle(
        $actor, $program, $cycle, 'not-a-uuid',
    ))->toThrow(ModelNotFoundException::class);
    expect(fn () => app(RestoreBenchmarkSuccessorDraftRevision::class)->handle(
        $actor, $program, $cycle, (string) Str::uuid(), 'not-a-uuid', 1, 'Restore', 'malformed-direct',
    ))->toThrow(InvalidArgumentException::class);
});

test('successor HTTP accepts an explicitly empty draft and replays it exactly', function (): void {
    [$actor, $program, $cycle] = successorHttpFixture();
    $this->actingAs($actor);
    $this->postJson(successorHttpUrl($program, $cycle, 'start'), successorHttpStart('empty-start'))->assertOk();
    $url = successorHttpUrl($program, $cycle, 'save');
    $payload = successorHttpSave(1, [], 'empty-save');

    $response = $this->postJson($url, $payload)->assertOk()->assertJsonPath('revision.version', 2)
        ->assertJsonPath('revision.content', []);
    $identity = $response->json('revision.revision_identity');
    $this->postJson($url, $payload)->assertOk()->assertJsonPath('revision.revision_identity', $identity);
    $this->postJson($url, ['expected_version' => 2, 'idempotency_key' => 'empty-missing'])
        ->assertUnprocessable();
    expect(AdmissionBenchmarkRevision::query()->count())->toBe(2);
});

test('draft generation weights retain zero and missing values without accepting forged approval', function (): void {
    [$actor, $program, $cycle] = successorHttpFixture();
    $this->actingAs($actor);
    $this->postJson(successorHttpUrl($program, $cycle, 'start'), successorHttpStart('weight-start'))->assertOk();
    $url = successorHttpUrl($program, $cycle, 'save');
    $content = ['weights' => ['LOGIC' => 0, 'education_fit' => null]];
    $saved = $this->postJson($url, successorHttpSave(1, $content, 'weight-save'))
        ->assertOk()->assertJsonPath('revision.content.weights.LOGIC', 0)
        ->assertJsonPath('revision.content.weights.education_fit', null);
    $draftIdentity = AdmissionBenchmarkDraft::query()->firstOrFail()->draft_identity;
    $sourceIdentity = $saved->json('revision.revision_identity');
    $this->getJson(successorHttpUrl($program, $cycle, 'current'))
        ->assertOk()->assertJsonStructure(['draft' => ['revision' => ['content' => ['weights' => ['LOGIC', 'education_fit']]]]])
        ->assertJsonPath('draft.revision.content.weights.LOGIC', 0)
        ->assertJsonPath('draft.revision.content.weights.education_fit', null);
    $this->getJson(successorHttpUrl($program, $cycle, 'history', ['draftIdentity' => $draftIdentity]))
        ->assertOk()->assertJsonPath('revisions.1.content.weights.LOGIC', 0)
        ->assertJsonStructure(['revisions' => [1 => ['content' => ['weights' => ['LOGIC', 'education_fit']]]]])
        ->assertJsonPath('revisions.1.content.weights.education_fit', null);
    $this->postJson(successorHttpUrl($program, $cycle, 'restore', ['draftIdentity' => $draftIdentity]), [
        'source_revision_identity' => $sourceIdentity, 'expected_version' => 2,
        'reason' => 'Restore draft inputs', 'idempotency_key' => 'weight-restore',
    ])->assertOk()->assertJsonPath('revision.content.weights.LOGIC', 0)
        ->assertJsonStructure(['revision' => ['content' => ['weights' => ['LOGIC', 'education_fit']]]])
        ->assertJsonPath('revision.content.weights.education_fit', null);
    $this->postJson($url, successorHttpSave(3, ['weights' => ['approved_by' => 1]], 'forged-weight-approval'))
        ->assertUnprocessable();
});

test('successor HTTP rejects extra content wrong scope revoked access changed retries and legacy collisions', function (): void {
    [$actor, $program, $cycle] = successorHttpFixture();
    $this->actingAs($actor);
    $start = successorHttpUrl($program, $cycle, 'start');
    $this->postJson($start, successorHttpStart('http-revoked-start'))->assertOk();
    $this->postJson(successorHttpUrl($program, $cycle, 'save'), [
        'content' => ['categories' => ['highly' => ['profile' => ['target' => 0.5]]]],
        'expected_version' => 1,
        'reason' => 'Reject forged content',
        'idempotency_key' => 'http-forged-content',
    ])->assertUnprocessable();
    $foreignInstitution = Institution::query()->create([
        'code' => 'SYN-FOREIGN-001',
        'name' => 'Synthetic Foreign Institution',
    ]);
    $foreignProgram = Program::query()->create([
        'institution_id' => $foreignInstitution->id,
        'code' => 'SYN-FOREIGN-PROGRAM',
        'name' => 'Synthetic Foreign Program',
        'is_active' => true,
        'is_admission_offered' => true,
    ]);
    $foreignCycle = AcademicCycle::query()->create([
        'institution_id' => $foreignInstitution->id,
        'code' => 'SYN-FOREIGN-CYCLE',
        'name' => '2026-2027 1st Semester',
        'school_year' => '2026-2027',
        'semester' => '1',
        'opens_on' => '2026-08-01',
        'closes_on' => '2026-12-31',
        'is_active' => true,
    ]);
    $this->getJson(successorHttpUrl($foreignProgram, $cycle, 'current'))->assertForbidden();
    $this->getJson(successorHttpUrl($program, $foreignCycle, 'current'))->assertForbidden();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    $saveUrl = successorHttpUrl($program, $cycle, 'save');
    $this->postJson($saveUrl, successorHttpSave(1, ['categories' => []], 'http-revoked-save'))->assertForbidden();
    $actor->syncPermissions([CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW]);
    $this->postJson($saveUrl, successorHttpSave(1, ['categories' => []], 'http-conflict-save'))->assertOk();
    $this->postJson($saveUrl, successorHttpSave(1, ['categories' => ['good' => []]], 'http-conflict-save'))
        ->assertConflict()->assertJsonPath('conflict_code', 'idempotency_payload_mismatch');
    $legacyProgram = Program::query()->where('institution_id', $program->institution_id)->where('code', 'BSEd')->firstOrFail();

    AdmissionBenchmarkDraft::query()->create([
        'institution_id' => $legacyProgram->institution_id, 'program_id' => $legacyProgram->id,
        'academic_cycle_id' => $cycle->id, 'base_benchmark_set_id' => null, 'feature_schema_json' => [],
        'feature_schema_digest' => hash('sha256', '[]'), 'current_version' => 1, 'draft_protocol' => 'legacy',
        'draft_identity' => (string) Str::uuid(),
    ]);
    $this->getJson(successorHttpUrl($legacyProgram, $cycle, 'current'))->assertConflict()
        ->assertJsonPath('conflict_code', 'legacy_draft_collision');
});
