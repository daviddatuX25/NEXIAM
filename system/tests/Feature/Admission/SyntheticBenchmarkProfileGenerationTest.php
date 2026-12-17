<?php

use App\AdmissionEngine\Actions\PreviewSyntheticBenchmarkProfiles;
use App\AdmissionEngine\Actions\RestoreBenchmarkSuccessorDraftRevision;
use App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftContent;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Operation;
use App\Models\Foundation\Program;
use App\Models\User;
use Database\Seeders\AdmissionBenchmarkSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $connection = DB::connection();
    if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
        throw new RuntimeException('Synthetic benchmark generation tests require isolated in-memory SQLite.');
    }
    if ($connection->transactionLevel() !== 1) {
        throw new RuntimeException('Expected the test database transaction before isolated setup.');
    }
    $connection->rollBack();
    $this->artisan('migrate:fresh');
});

function syntheticBenchmarkGenerationFixture(): array
{
    seedE2Foundation();
    (new AdmissionBenchmarkSeeder)->run();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $program = Program::query()->where('institution_id', $institution->id)->where('code', 'BSIT')->firstOrFail();
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    $actor->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT, 'web'));
    $actor->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW, 'web'));
    config(['admission_engine.successor_authoring_enabled' => true, 'admission_engine.synthetic_generation_enabled' => true]);

    return [$actor, $institution, $program, $cycle];
}

function syntheticBenchmarkGenerationUrl(Program $program, AcademicCycle $cycle, string $name, array $extra = []): string
{
    return route('setup.admission-support.benchmarks.successor.'.$name, [
        'program' => $program->getKey(),
        'cycle' => $cycle->getKey(),
        ...$extra,
    ]);
}

function syntheticBenchmarkGenerationContent(bool $withManual = false): array
{
    $metrics = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];
    $content = ['categories' => [], 'weights' => array_fill_keys([...$metrics, 'education_fit'], 0.125)];
    foreach (['not', 'less', 'good', 'highly'] as $index => $category) {
        foreach ($metrics as $metric) {
            $content['categories'][$category][$metric] = ['from' => $index * 10, 'to' => ($index + 1) * 10];
        }
    }
    if ($withManual) {
        $content['profiles'] = ['123e4567-e89b-42d3-a456-426614174000' => [
            'name' => 'Manual retained',
            'values' => array_fill_keys($metrics, 999.0),
            'target_y' => null,
        ]];
    }

    return $content;
}

function syntheticBenchmarkGenerationSettings(): array
{
    return ['pathway' => 'new', 'include_synthetic_education' => true, 'mixed_patterns' => []];
}

function syntheticBenchmarkStart(TestCase $test, User $actor, Program $program, AcademicCycle $cycle): array
{
    $response = $test->actingAs($actor)->postJson(syntheticBenchmarkGenerationUrl($program, $cycle, 'start'), [
        'reason' => 'Start synthetic benchmark draft',
        'idempotency_key' => 'synthetic-generation-start',
    ])->assertOk();

    return [$response->json('revision'), syntheticBenchmarkGenerationUrl($program, $cycle, 'save')];
}

function syntheticBenchmarkSource(TestCase $test, User $actor, Program $program, AcademicCycle $cycle, bool $withManual = false): array
{
    [$started, $saveUrl] = syntheticBenchmarkStart($test, $actor, $program, $cycle);
    $source = $test->actingAs($actor)->postJson($saveUrl, [
        'content' => syntheticBenchmarkGenerationContent($withManual),
        'expected_version' => 1,
        'idempotency_key' => 'synthetic-generation-source',
    ])->assertOk()->json('revision');

    return [$started, $source, $saveUrl];
}

test('preview is gated, scoped, deterministic and does not write a revision or receipt', function (): void {
    [$actor, , $program, $cycle] = syntheticBenchmarkGenerationFixture();
    [$draft, $source] = syntheticBenchmarkSource($this, $actor, $program, $cycle);
    $previewUrl = syntheticBenchmarkGenerationUrl($program, $cycle, 'generation.preview');
    $payload = ['source_revision_identity' => $source['revision_identity'], 'settings' => syntheticBenchmarkGenerationSettings()];
    $revisionCount = AdmissionBenchmarkRevision::query()->count();
    $receiptCount = Operation::query()->where('type', 'benchmark.successor.draft.save')->count();
    config(['admission_engine.synthetic_generation_enabled' => false]);
    $this->actingAs($actor)->postJson($previewUrl, $payload)->assertNotFound();
    expect(fn () => app(PreviewSyntheticBenchmarkProfiles::class)->handle($actor, $program, $cycle, $source['revision_identity'], $payload['settings']))
        ->toThrow(ModelNotFoundException::class);

    config(['admission_engine.synthetic_generation_enabled' => true]);
    $first = $this->postJson($previewUrl, $payload)->assertOk()->assertJsonPath('status', 'success');
    $second = $this->postJson($previewUrl, $payload)->assertOk();
    expect($first->json('candidates'))->toBe($second->json('candidates'))
        ->and($first->json('source.revision_identity'))->toBe($source['revision_identity'])
        ->and($first->json('source.content_sha256'))->toBe(app(BenchmarkSuccessorDraftProtocol::class)->contentDigest($source['content']))
        ->and($first->json('candidate_count'))->toBe(12)
        ->and(AdmissionBenchmarkDraft::query()->where('draft_identity', $draft['draft_identity'])->value('current_version'))->toBe(2)
        ->and(AdmissionBenchmarkRevision::query()->count())->toBe($revisionCount)
        ->and(Operation::query()->where('type', 'benchmark.successor.draft.save')->count())->toBe($receiptCount);

    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    $this->actingAs($actor)->postJson($previewUrl, $payload)->assertForbidden();
});

test('generation and manual profiles plus pending catalog selections save atomically with server-derived v4 provenance', function (): void {
    [$actor, $institution, $program, $cycle] = syntheticBenchmarkGenerationFixture();
    [, $source, $saveUrl] = syntheticBenchmarkSource($this, $actor, $program, $cycle, true);
    $settings = syntheticBenchmarkGenerationSettings();
    $preview = app(PreviewSyntheticBenchmarkProfiles::class)->handle($actor, $program, $cycle, $source['revision_identity'], $settings);
    $candidate = $preview['candidates'][0];
    $generationId = '123e4567-e89b-42d3-a456-426614174001';
    $content = $source['content'];
    $content['profiles'][$generationId] = [
        'name' => $candidate['name'],
        'values' => $candidate['values'],
        'target_y' => $candidate['target_y'],
        'generation' => $candidate['generation'],
    ];
    $entry = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(), 'category' => 'strands', 'name' => 'Synthetic source strand',
        'acronym' => null, 'classification' => 'current', 'aliases' => [], 'address' => null,
        'is_active' => true, 'version' => 1,
    ]);
    $payload = [
        'content' => $content,
        'expected_version' => 2,
        'idempotency_key' => 'synthetic-generation-atomic-save',
        'pending_education_identities' => [[
            'pathway' => 'strands', 'source_entry_id' => $entry->id, 'expected_entry_version' => $entry->version,
        ]],
        'pending_profile_generations' => [[
            'source_revision_identity' => $source['revision_identity'],
            'settings' => $settings,
            'selections' => [$generationId => $candidate['candidate_id']],
        ]],
    ];
    config(['admission_engine.synthetic_generation_enabled' => false]);
    $this->actingAs($actor)->postJson($saveUrl, $payload)->assertStatus(409)
        ->assertJsonPath('conflict_code', 'synthetic_generation_disabled');
    expect(AdmissionBenchmarkRevision::query()->count())->toBe(2);
    config(['admission_engine.synthetic_generation_enabled' => true]);

    $saved = $this->actingAs($actor)->postJson($saveUrl, $payload)->assertOk()
        ->assertJsonPath('revision.authoring_version', 'successor-json-v4')
        ->assertJsonPath('revision.content.synthetic_generation', 'synthetic-quarter-v1')
        ->assertJsonPath('revision.content.profiles.123e4567-e89b-42d3-a456-426614174000.name', 'Manual retained')
        ->assertJsonPath('revision.content.profiles.123e4567-e89b-42d3-a456-426614174001.generation.candidate_id', $candidate['candidate_id'])
        ->assertJsonCount(1, 'revision.content.unreviewed_education_identities');
    expect($saved->json('revision.content.profiles.'.$generationId.'.generation'))
        ->toEqual($candidate['generation'])
        ->and(AdmissionBenchmarkRevision::query()->count())->toBe(3);
});

test('forged candidate provenance and duplicate historical profile IDs are rejected without partial writes', function (): void {
    [$actor, , $program, $cycle] = syntheticBenchmarkGenerationFixture();
    [, $source, $saveUrl] = syntheticBenchmarkSource($this, $actor, $program, $cycle, true);
    $settings = syntheticBenchmarkGenerationSettings();
    $candidate = app(PreviewSyntheticBenchmarkProfiles::class)->handle($actor, $program, $cycle, $source['revision_identity'], $settings)['candidates'][0];
    $identity = '123e4567-e89b-42d3-a456-426614174001';
    $content = $source['content'];
    $generation = $candidate['generation'];
    $generation['source_content_sha256'] = str_repeat('e', 64);
    $content['profiles'][$identity] = ['name' => $candidate['name'], 'values' => $candidate['values'], 'target_y' => $candidate['target_y'], 'generation' => $generation];
    $entryCount = EducationCatalogEntry::query()->count();
    $payload = [
        'content' => $content, 'expected_version' => 2, 'idempotency_key' => 'synthetic-forged-provenance',
        'pending_education_identities' => [],
        'pending_profile_generations' => [[
            'source_revision_identity' => $source['revision_identity'], 'settings' => $settings,
            'selections' => [$identity => $candidate['candidate_id']],
        ]],
    ];
    $this->actingAs($actor)->postJson($saveUrl, $payload)->assertStatus(409)
        ->assertJsonPath('conflict_code', 'synthetic_generation_provenance_invalid');
    expect(AdmissionBenchmarkRevision::query()->count())->toBe(2)
        ->and(EducationCatalogEntry::query()->count())->toBe($entryCount);

    $content = $source['content'];
    unset($content['profiles']['123e4567-e89b-42d3-a456-426614174000']);
    $this->postJson($saveUrl, [
        'content' => $content, 'expected_version' => 2, 'idempotency_key' => 'synthetic-retire-profile',
    ])->assertOk();
    $this->postJson($saveUrl, [
        'content' => $source['content'], 'expected_version' => 3, 'idempotency_key' => 'synthetic-reuse-retired-profile',
    ])->assertStatus(409)->assertJsonPath('conflict_code', 'retired_profile_identity');
});
test('v4 historical read and same-version Restore survive flag-off while replay still requires fresh authority', function (): void {
    [$actor, , $program, $cycle] = syntheticBenchmarkGenerationFixture();
    [, $source, $saveUrl] = syntheticBenchmarkSource($this, $actor, $program, $cycle, true);
    $settings = syntheticBenchmarkGenerationSettings();
    $candidate = app(PreviewSyntheticBenchmarkProfiles::class)->handle($actor, $program, $cycle, $source['revision_identity'], $settings)['candidates'][0];
    $identity = '123e4567-e89b-42d3-a456-426614174001';
    $content = $source['content'];
    $content['profiles'][$identity] = ['name' => $candidate['name'], 'values' => $candidate['values'], 'target_y' => $candidate['target_y'], 'generation' => $candidate['generation']];
    $payload = [
        'content' => $content, 'expected_version' => 2, 'idempotency_key' => 'synthetic-replay-save',
        'pending_profile_generations' => [[
            'source_revision_identity' => $source['revision_identity'], 'settings' => $settings,
            'selections' => [$identity => $candidate['candidate_id']],
        ]],
    ];
    $first = $this->actingAs($actor)->postJson($saveUrl, $payload)->assertOk()->json('revision');
    config(['admission_engine.synthetic_generation_enabled' => false]);
    $replay = $this->postJson($saveUrl, $payload)->assertOk()->json('revision');
    expect($replay['revision_identity'])->toBe($first['revision_identity']);
    $changedPayload = $payload;
    $changedPayload['content']['profiles'][$identity]['name'] = 'Changed input';
    expect(fn () => app(SaveBenchmarkSuccessorDraft::class)->handle(
        $actor,
        $program,
        $cycle,
        $changedPayload['content'],
        2,
        '',
        'synthetic-replay-save',
        [],
        $changedPayload['pending_profile_generations'],
    ))->toThrow(RuntimeException::class, 'different request payload');
    $historyUrl = syntheticBenchmarkGenerationUrl($program, $cycle, 'history', ['draftIdentity' => $first['draft_identity']]);
    $this->getJson($historyUrl)->assertOk()->assertJsonPath('revisions.2.authoring_version', 'successor-json-v4');
    $restoreUrl = syntheticBenchmarkGenerationUrl($program, $cycle, 'restore', ['draftIdentity' => $first['draft_identity']]);
    $this->postJson($restoreUrl, [
        'source_revision_identity' => $first['revision_identity'], 'expected_version' => 3,
        'reason' => 'Restore synthetic history', 'idempotency_key' => 'synthetic-v4-restore',
    ])->assertOk()->assertJsonPath('revision.authoring_version', 'successor-json-v4');

    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    $this->postJson($saveUrl, $payload)->assertForbidden();
});

test('v4 restore rejects corrupted historical content and ordinary profile resurrection', function (): void {
    [$actor, , $program, $cycle] = syntheticBenchmarkGenerationFixture();
    [, $source, $saveUrl] = syntheticBenchmarkSource($this, $actor, $program, $cycle, true);
    $settings = syntheticBenchmarkGenerationSettings();
    $candidate = app(PreviewSyntheticBenchmarkProfiles::class)->handle($actor, $program, $cycle, $source['revision_identity'], $settings)['candidates'][0];
    $identity = '123e4567-e89b-42d3-a456-426614174001';
    $content = $source['content'];
    $content['profiles'][$identity] = ['name' => $candidate['name'], 'values' => $candidate['values'], 'target_y' => $candidate['target_y'], 'generation' => $candidate['generation']];
    $generated = $this->actingAs($actor)->postJson($saveUrl, [
        'content' => $content, 'expected_version' => 2, 'idempotency_key' => 'synthetic-retire-first',
        'pending_profile_generations' => [[
            'source_revision_identity' => $source['revision_identity'], 'settings' => $settings,
            'selections' => [$identity => $candidate['candidate_id']],
        ]],
    ])->assertOk()->json('revision');
    $removed = $generated['content'];
    unset($removed['profiles'][$identity]);
    $this->postJson($saveUrl, ['content' => $removed, 'expected_version' => 3, 'idempotency_key' => 'synthetic-retire-remove'])->assertOk();
    $this->postJson($saveUrl, ['content' => $generated['content'], 'expected_version' => 4, 'idempotency_key' => 'synthetic-retire-resurrect'])
        ->assertStatus(409)->assertJsonPath('conflict_code', 'retired_profile_identity');

    $generatedRevision = AdmissionBenchmarkRevision::query()->where('revision_identity', $generated['revision_identity'])->firstOrFail();
    DB::table('admission_benchmark_revisions')->where('id', $generatedRevision->id)->update(['content' => json_encode(['broken' => true], JSON_THROW_ON_ERROR)]);
    expect(fn () => app(RestoreBenchmarkSuccessorDraftRevision::class)->handle(
        $actor,
        $program,
        $cycle,
        $generated['draft_identity'],
        $generated['revision_identity'],
        4,
        'Reject corrupted source',
        'synthetic-corrupt-restore',
    ))->toThrow(BenchmarkDraftConflict::class);
});

test('candidate duplication follows the current draft while retired profile UUIDs remain reserved', function (): void {
    [$actor, , $program, $cycle] = syntheticBenchmarkGenerationFixture();
    [, $source, $saveUrl] = syntheticBenchmarkSource($this, $actor, $program, $cycle, true);
    $settings = syntheticBenchmarkGenerationSettings();
    $candidate = app(PreviewSyntheticBenchmarkProfiles::class)->handle($actor, $program, $cycle, $source['revision_identity'], $settings)['candidates'][0];
    $firstId = '123e4567-e89b-42d3-a456-426614174001';
    $secondId = '123e4567-e89b-42d3-a456-426614174002';
    $profile = ['name' => $candidate['name'], 'values' => $candidate['values'], 'target_y' => $candidate['target_y'], 'generation' => $candidate['generation']];
    $batch = static fn (string $id): array => [[
        'source_revision_identity' => $source['revision_identity'], 'settings' => $settings,
        'selections' => [$id => $candidate['candidate_id']],
    ]];
    $content = $source['content'];
    $content['profiles'][$firstId] = $profile;
    $saved = $this->actingAs($actor)->postJson($saveUrl, [
        'content' => $content, 'expected_version' => 2, 'idempotency_key' => 'candidate-current-add',
        'pending_profile_generations' => $batch($firstId),
    ])->assertOk()->json('revision.content');
    $duplicate = $saved;
    $duplicate['profiles'][$secondId] = $profile;
    $this->postJson($saveUrl, [
        'content' => $duplicate, 'expected_version' => 3, 'idempotency_key' => 'candidate-current-duplicate',
        'pending_profile_generations' => $batch($secondId),
    ])->assertStatus(409)->assertJsonPath('conflict_code', 'duplicate_generated_candidate');
    expect(AdmissionBenchmarkRevision::query()->count())->toBe(3);

    unset($saved['profiles'][$firstId]);
    $this->postJson($saveUrl, [
        'content' => $saved, 'expected_version' => 3, 'idempotency_key' => 'candidate-remove',
    ])->assertOk();
    $saved['profiles'][$secondId] = $profile;
    $readded = $this->postJson($saveUrl, [
        'content' => $saved, 'expected_version' => 4, 'idempotency_key' => 'candidate-explicit-readd',
        'pending_profile_generations' => $batch($secondId),
    ])->assertOk();
    expect($readded->json('revision.content.profiles.'.$secondId.'.generation'))->toEqual($candidate['generation']);
    unset($saved['profiles'][$secondId]);
    $this->postJson($saveUrl, [
        'content' => $saved, 'expected_version' => 5, 'idempotency_key' => 'candidate-remove-second',
    ])->assertOk();
    $saved['profiles'][$firstId] = $profile;
    $this->postJson($saveUrl, [
        'content' => $saved, 'expected_version' => 6, 'idempotency_key' => 'candidate-retired-id',
        'pending_profile_generations' => $batch($firstId),
    ])->assertStatus(409)->assertJsonPath('conflict_code', 'retired_profile_identity');
    expect(AdmissionBenchmarkRevision::query()->count())->toBe(6);
});

test('v5 context Save is exact, gated, replay-safe, stale-safe, and same-version Restore respects flag-off removals', function (): void {
    [$actor, , $program, $cycle] = syntheticBenchmarkGenerationFixture();
    [, $source, $saveUrl] = syntheticBenchmarkSource($this, $actor, $program, $cycle, true);
    $profileId = '123e4567-e89b-42d3-a456-426614174000';
    $content = $source['content'];
    $content['synthetic_context'] = [
        'definition' => 'synthetic-cmi-onehot-v1',
        'profiles' => [$profileId => ['pathway' => 'unknown', 'category' => null]],
    ];
    $payload = ['content' => $content, 'expected_version' => 2, 'idempotency_key' => 'synthetic-v5-upgrade'];

    config(['admission_engine.synthetic_cmi_enabled' => false]);
    $this->actingAs($actor)->postJson($saveUrl, $payload)->assertStatus(409)
        ->assertJsonPath('conflict_code', 'synthetic_cmi_disabled');
    expect(AdmissionBenchmarkRevision::query()->count())->toBe(2);

    config(['admission_engine.synthetic_cmi_enabled' => true]);
    $saved = $this->postJson($saveUrl, $payload)->assertOk()
        ->assertJsonPath('revision.authoring_version', 'successor-json-v5')
        ->assertJsonPath('revision.content.synthetic_context.profiles.123e4567-e89b-42d3-a456-426614174000.pathway', 'unknown')
        ->json('revision');
    $replay = $this->postJson($saveUrl, $payload)->assertOk()->json('revision');
    expect($replay['revision_identity'])->toBe($saved['revision_identity']);

    $stale = $payload;
    $stale['expected_version'] = 2;
    $stale['idempotency_key'] = 'synthetic-v5-stale';
    $stale['content']['profiles'][$profileId]['name'] = 'Changed stale value';
    $this->postJson($saveUrl, $stale)->assertStatus(409)->assertJsonPath('conflict_code', 'draft_version_changed');

    config(['admission_engine.synthetic_cmi_enabled' => false]);
    $changedContext = $saved['content'];
    $changedContext['synthetic_context']['profiles'][$profileId] = ['pathway' => 'new', 'category' => 'good'];
    $this->postJson($saveUrl, [
        'content' => $changedContext, 'expected_version' => 3, 'idempotency_key' => 'synthetic-v5-edit-context-flagoff',
    ])->assertStatus(409)->assertJsonPath('conflict_code', 'synthetic_cmi_disabled');

    $removed = $saved['content'];
    $removed['synthetic_context']['profiles'] = [];
    $removedSaved = $this->postJson($saveUrl, [
        'content' => $removed, 'expected_version' => 3, 'idempotency_key' => 'synthetic-v5-remove-selection',
    ])->assertOk()->assertJsonPath('revision.authoring_version', 'successor-json-v5')->json('revision');
    $valueEdit = $removedSaved['content'];
    $valueEdit['profiles'][$profileId]['target_y'] = 0.25;
    $this->postJson($saveUrl, [
        'content' => $valueEdit, 'expected_version' => 4, 'idempotency_key' => 'synthetic-v5-edit-value-flagoff',
    ])->assertOk()->assertJsonPath('revision.authoring_version', 'successor-json-v5');
    $restoreUrl = syntheticBenchmarkGenerationUrl($program, $cycle, 'restore', ['draftIdentity' => $saved['draft_identity']]);
    $removeRestorePayload = [
        'source_revision_identity' => $removedSaved['revision_identity'], 'expected_version' => 5,
        'reason' => 'Restore selection removal', 'idempotency_key' => 'synthetic-v5-restore-removal',
    ];
    $restoredRemoval = $this->postJson($restoreUrl, $removeRestorePayload)->assertOk()
        ->assertJsonPath('revision.authoring_version', 'successor-json-v5')->json('revision');
    expect($restoredRemoval['content'])->toBe($removedSaved['content']);

    $restorePayload = [
        'source_revision_identity' => $saved['revision_identity'], 'expected_version' => 6,
        'reason' => 'Restore selected synthetic context', 'idempotency_key' => 'synthetic-v5-restore-flagoff',
    ];
    $restored = $this->postJson($restoreUrl, $restorePayload)->assertOk()
        ->assertJsonPath('revision.authoring_version', 'successor-json-v5')->json('revision');
    expect($restored['content'])->toBe($saved['content']);
    $restoredReplay = $this->postJson($restoreUrl, $restorePayload)->assertOk()->json('revision');
    expect($restoredReplay['revision_identity'])->toBe($restored['revision_identity']);

    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    $this->postJson($saveUrl, $payload)->assertForbidden();
});

test('v5 context validation rejects unknown root keys, dangling profiles, and noncanonical unknown or ALS categories', function (): void {
    $profileId = '123e4567-e89b-42d3-a456-426614174000';
    $content = syntheticBenchmarkGenerationContent(true);
    $content['synthetic_context'] = [
        'definition' => 'synthetic-cmi-onehot-v1',
        'profiles' => [$profileId => ['pathway' => 'new', 'category' => null]],
    ];
    BenchmarkSuccessorDraftContent::validate($content, 'successor-json-v5');

    $invalid = $content;
    $invalid['synthetic_context']['extra'] = true;
    expect(fn () => BenchmarkSuccessorDraftContent::validate($invalid, 'successor-json-v5'))
        ->toThrow(ValidationException::class);

    $invalid = $content;
    $invalid['synthetic_context']['profiles']['123e4567-e89b-42d3-a456-426614174001'] = ['pathway' => 'new', 'category' => null];
    expect(fn () => BenchmarkSuccessorDraftContent::validate($invalid, 'successor-json-v5'))
        ->toThrow(ValidationException::class);

    foreach (['unknown', 'als'] as $pathway) {
        $invalid = $content;
        $invalid['synthetic_context']['profiles'][$profileId] = ['pathway' => $pathway, 'category' => 'good'];
        expect(fn () => BenchmarkSuccessorDraftContent::validate($invalid, 'successor-json-v5'))
            ->toThrow(ValidationException::class);
    }
});

test('v5 generation and pending catalog capture commit atomically with v5 retained', function (): void {
    [$actor, $institution, $program, $cycle] = syntheticBenchmarkGenerationFixture();
    config(['admission_engine.synthetic_cmi_enabled' => true]);
    [, $source, $saveUrl] = syntheticBenchmarkSource($this, $actor, $program, $cycle, true);
    $settings = syntheticBenchmarkGenerationSettings();
    $candidate = app(PreviewSyntheticBenchmarkProfiles::class)->handle($actor, $program, $cycle, $source['revision_identity'], $settings)['candidates'][0];
    $manualId = '123e4567-e89b-42d3-a456-426614174000';
    $generatedId = '123e4567-e89b-42d3-a456-426614174001';
    $content = $source['content'];
    $content['profiles'][$generatedId] = [
        'name' => $candidate['name'], 'values' => $candidate['values'], 'target_y' => $candidate['target_y'],
        'generation' => $candidate['generation'],
    ];
    $content['synthetic_context'] = [
        'definition' => 'synthetic-cmi-onehot-v1',
        'profiles' => [
            $manualId => ['pathway' => 'new', 'category' => 'good'],
            $generatedId => ['pathway' => 'unknown', 'category' => null],
        ],
    ];
    $entry = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(), 'category' => 'strands', 'name' => 'V5 atomic source',
        'acronym' => null, 'classification' => 'current', 'aliases' => [], 'address' => null,
        'is_active' => true, 'version' => 1,
    ]);
    $payload = [
        'content' => $content, 'expected_version' => 2, 'idempotency_key' => 'synthetic-v5-atomic-save',
        'pending_education_identities' => [[
            'pathway' => 'strands', 'source_entry_id' => $entry->id, 'expected_entry_version' => $entry->version,
        ]],
        'pending_profile_generations' => [[
            'source_revision_identity' => $source['revision_identity'], 'settings' => $settings,
            'selections' => [$generatedId => $candidate['candidate_id']],
        ]],
    ];
    $saved = $this->actingAs($actor)->postJson($saveUrl, $payload)->assertOk()
        ->assertJsonPath('revision.authoring_version', 'successor-json-v5')
        ->assertJsonPath('revision.content.synthetic_generation', 'synthetic-quarter-v1')
        ->assertJsonPath('revision.content.profiles.123e4567-e89b-42d3-a456-426614174001.generation.candidate_id', $candidate['candidate_id'])
        ->assertJsonPath('revision.content.synthetic_context.profiles.123e4567-e89b-42d3-a456-426614174001.pathway', 'unknown')
        ->assertJsonCount(1, 'revision.content.unreviewed_education_identities')
        ->json('revision');
    $replay = $this->postJson($saveUrl, $payload)->assertOk()->json('revision');
    expect($replay['revision_identity'])->toBe($saved['revision_identity'])
        ->and(EducationCatalogEntry::query()->findOrFail($entry->id)->version)->toBe(1)
        ->and(AdmissionBenchmarkRevision::query()->count())->toBe(3);
});
