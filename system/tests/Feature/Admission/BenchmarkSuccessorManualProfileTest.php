<?php

use App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft as SaveSuccessorDraft;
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
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $connection = DB::connection();
    if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
        throw new RuntimeException('Manual profile successor tests require isolated in-memory SQLite.');
    }
    if ($connection->transactionLevel() !== 1) {
        throw new RuntimeException('Expected RefreshDatabase to start its test transaction.');
    }
    $connection->rollBack();
    $this->artisan('migrate:fresh');
    if ($connection->transactionLevel() !== 0) {
        throw new RuntimeException('Successor profile HTTP requests must not have an enclosing test transaction.');
    }
});

function manualProfileSuccessorFixture(): array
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
    config(['admission_engine.successor_authoring_enabled' => true]);

    return [$actor, $institution, $program, $cycle];
}

function manualProfileSuccessorUrl(Program $program, AcademicCycle $cycle, string $name, array $extra = []): string
{
    return route('setup.admission-support.benchmarks.successor.'.$name, [
        'program' => $program->getKey(), 'cycle' => $cycle->getKey(), ...$extra,
    ]);
}

function manualProfileSuccessorContent(string $profileIdentity = '123e4567-e89b-42d3-a456-426614174000', array $overrides = []): array
{
    $profile = [
        'name' => 'Manual profile',
        'values' => [
            'gwa' => 0,
            'LOGIC' => 1.25,
            'PROFILE_VERBAL' => 2,
            'PROFILE_QUANT' => 3,
            'SPATIAL' => 4,
            'MEMORY' => 5,
            'LANGUAGE' => 6,
        ],
        'target_y' => null,
    ];

    return ['profiles' => [$profileIdentity => array_replace_recursive($profile, $overrides)]];
}

function manualProfileSuccessorStart(
    TestCase $test,
    User $actor,
    Program $program,
    AcademicCycle $cycle,
): array {
    $response = $test->actingAs($actor)->postJson(manualProfileSuccessorUrl($program, $cycle, 'start'), [
        'reason' => 'Start a bounded successor draft', 'idempotency_key' => 'manual-profile-start',
    ])->assertOk();

    return [$response->json('revision'), manualProfileSuccessorUrl($program, $cycle, 'save')];
}

function manualProfileEducationEntry(Institution $institution, string $name): EducationCatalogEntry
{
    return EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(), 'category' => 'strands', 'name' => $name,
        'acronym' => null, 'classification' => 'current', 'aliases' => [], 'address' => null,
        'is_active' => true, 'version' => 1,
    ]);
}

test('ordinary Save explicitly upgrades v1 and v2 to v3 while preserving prior revisions and profile target states', function (): void {
    [$actor, $institution, $program, $cycle] = manualProfileSuccessorFixture();
    [$started, $saveUrl] = manualProfileSuccessorStart($this, $actor, $program, $cycle);
    $this->actingAs($actor);

    $profile = manualProfileSuccessorContent();
    $v3 = $this->postJson($saveUrl, [
        'content' => $profile, 'expected_version' => 1, 'idempotency_key' => 'manual-profile-upgrade-v1',
    ])->assertOk()->assertJsonPath('revision.authoring_version', 'successor-json-v3');
    $v3Identity = $v3->json('revision.revision_identity');
    $v1Stored = AdmissionBenchmarkRevision::query()->where('revision_identity', $started['revision_identity'])->firstOrFail();
    $v1Digest = $v1Stored->content_sha256;

    $profile['profiles']['123e4567-e89b-42d3-a456-426614174000']['target_y'] = 0;
    $updated = $this->postJson($saveUrl, [
        'content' => $profile, 'expected_version' => 2, 'idempotency_key' => 'manual-profile-zero-target',
    ])->assertOk()->assertJsonPath('revision.authoring_version', 'successor-json-v3')
        ->assertJsonPath('revision.content.profiles.123e4567-e89b-42d3-a456-426614174000.target_y', 0);

    $entry = manualProfileEducationEntry($institution, 'Captured Strand');
    $sourceSave = $this->postJson($saveUrl, [
        'content' => $updated->json('revision.content'),
        'expected_version' => 3,
        'pending_education_identities' => [[
            'pathway' => 'strands', 'source_entry_id' => $entry->getKey(), 'expected_entry_version' => 1,
        ]],
        'idempotency_key' => 'manual-profile-v2-capture',
    ])->assertOk()->assertJsonPath('revision.authoring_version', 'successor-json-v3')
        ->assertJsonPath('revision.content.profiles.123e4567-e89b-42d3-a456-426614174000.target_y', 0)
        ->assertJsonPath('revision.content.unreviewed_education_identities.0.source_entry_id', $entry->getKey());

    $removed = $this->postJson($saveUrl, [
        'content' => [...$sourceSave->json('revision.content'), 'profiles' => []],
        'expected_version' => 4, 'idempotency_key' => 'manual-profile-remove-from-working-draft',
    ])->assertOk()->assertJsonPath('revision.authoring_version', 'successor-json-v3')
        ->assertJsonPath('revision.content.profiles', []);
    $nextIdentity = '123e4567-e89b-42d3-a456-426614174001';
    $added = $this->postJson($saveUrl, [
        'content' => [...$removed->json('revision.content'), ...manualProfileSuccessorContent($nextIdentity)],
        'expected_version' => 5, 'idempotency_key' => 'manual-profile-add-new-identity',
    ])->assertOk()->assertJsonPath('revision.authoring_version', 'successor-json-v3')
        ->assertJsonPath('revision.content.profiles.'.$nextIdentity.'.values.gwa', 0);

    $draft = AdmissionBenchmarkDraft::query()->where('program_id', $program->getKey())->where('academic_cycle_id', $cycle->getKey())->firstOrFail();
    $history = AdmissionBenchmarkRevision::query()->where('draft_id', $draft->getKey())->orderBy('version')->get();
    expect($history->pluck('authoring_version')->all())->toBe([
        'successor-json-v1', 'successor-json-v3', 'successor-json-v3', 'successor-json-v3', 'successor-json-v3', 'successor-json-v3',
    ])->and($history[0]->content_sha256)->toBe($v1Digest)
        ->and($history[1]->revision_identity)->toBe($v3Identity)
        ->and($history[0]->content)->not->toHaveKey('profiles')
        ->and($history[3]->content['profiles'])->toEqual($profile['profiles'])
        ->and($history[4]->content['profiles'])->toBe([])
        ->and($history[5]->content['profiles'])->toHaveKey($nextIdentity);
});

test('v2 source revisions can be upgraded to v3 with exact source identity preservation', function (): void {
    [$actor, $institution, $program, $cycle] = manualProfileSuccessorFixture();
    [, $saveUrl] = manualProfileSuccessorStart($this, $actor, $program, $cycle);
    $this->actingAs($actor);
    $entry = manualProfileEducationEntry($institution, 'Captured Strand');
    $v2 = $this->postJson($saveUrl, [
        'content' => [], 'expected_version' => 1,
        'pending_education_identities' => [[
            'pathway' => 'strands', 'source_entry_id' => $entry->getKey(), 'expected_entry_version' => 1,
        ]],
        'idempotency_key' => 'manual-profile-create-v2',
    ])->assertOk()->assertJsonPath('revision.authoring_version', 'successor-json-v2');

    $content = $v2->json('revision.content');
    $content['profiles'] = manualProfileSuccessorContent()['profiles'];
    $saved = $this->postJson($saveUrl, [
        'content' => $content, 'expected_version' => 2, 'idempotency_key' => 'manual-profile-upgrade-v2',
    ])->assertOk()->assertJsonPath('revision.authoring_version', 'successor-json-v3');
    expect($saved->json('revision.content.unreviewed_education_identities'))
        ->toBe($v2->json('revision.content.unreviewed_education_identities'));

    $downgrade = $saved->json('revision.content');
    unset($downgrade['profiles']);
    $this->postJson($saveUrl, [
        'content' => $downgrade, 'expected_version' => 3, 'idempotency_key' => 'manual-profile-downgrade',
    ])->assertStatus(409)->assertJsonPath('conflict_code', 'draft_authoring_version_conflict');
    $draftIdentity = $saved->json('revision.draft_identity');
    $entry->forceFill(['name' => 'Renamed after capture', 'version' => 2])->save();
    $this->getJson(manualProfileSuccessorUrl($program, $cycle, 'current'))
        ->assertOk()->assertJsonPath('draft.revision.authoring_version', 'successor-json-v3')
        ->assertJsonPath('draft.education_source_freshness.0.status', 'stale')
        ->assertJsonPath('draft.revision.content.unreviewed_education_identities.0.snapshot.label', 'Captured Strand');
    $this->getJson(manualProfileSuccessorUrl($program, $cycle, 'history', ['draftIdentity' => $draftIdentity]))
        ->assertOk()->assertJsonPath('revisions.2.content', $saved->json('revision.content'));

    $newEntry = manualProfileEducationEntry($institution, 'Another active source');
    $revisionCount = AdmissionBenchmarkRevision::query()->count();
    $receiptCount = Operation::query()->where('type', 'benchmark.successor.draft.save')->count();
    $auditCount = DB::table('audit_events')->where('event_type', 'admission_benchmark.successor.draft.saved')->count();
    foreach (['omitted', 'altered'] as $kind) {
        $forged = $saved->json('revision.content');
        if ($kind === 'omitted') {
            unset($forged['unreviewed_education_identities']);
        } else {
            $forged['unreviewed_education_identities'][0]['snapshot']['label'] = 'Browser replacement';
        }
        foreach ([false, true] as $withPendingSource) {
            $this->postJson($saveUrl, [
                'content' => $forged, 'expected_version' => 3,
                'idempotency_key' => 'manual-profile-forged-pool-'.$kind.'-'.($withPendingSource ? 'pending' : 'ordinary'),
                'pending_education_identities' => $withPendingSource ? [[
                    'pathway' => 'strands', 'source_entry_id' => $newEntry->id, 'expected_entry_version' => 1,
                ]] : [],
            ])->assertStatus(409)->assertJsonPath('conflict_code', 'source_identity_command_required');
        }
    }
    expect(AdmissionBenchmarkRevision::query()->count())->toBe($revisionCount)
        ->and(Operation::query()->where('type', 'benchmark.successor.draft.save')->count())->toBe($receiptCount)
        ->and(DB::table('audit_events')->where('event_type', 'admission_benchmark.successor.draft.saved')->count())->toBe($auditCount);
});

test('profiles reject forged metadata, missing cells, wrong UUIDs, nonfinite and nonnumeric values', function (): void {
    [$actor, $institution, $program, $cycle] = manualProfileSuccessorFixture();
    [, $saveUrl] = manualProfileSuccessorStart($this, $actor, $program, $cycle);
    $this->actingAs($actor);
    $valid = manualProfileSuccessorContent();
    $invalid = [];
    $missing = $valid;
    unset($missing['profiles']['123e4567-e89b-42d3-a456-426614174000']['values']['LANGUAGE']);
    $invalid[] = $missing;
    $wrongIdentity = ['profiles' => ['123E4567-E89B-42D3-A456-426614174000' => $valid['profiles']['123e4567-e89b-42d3-a456-426614174000']]];
    $invalid[] = $wrongIdentity;
    $stringNumber = $valid;
    $stringNumber['profiles']['123e4567-e89b-42d3-a456-426614174000']['values']['gwa'] = '0';
    $invalid[] = $stringNumber;
    foreach (['browser_origin', 'reviewer_id', 'approved', 'source', 'generator'] as $claim) {
        $forged = $valid;
        $forged['profiles']['123e4567-e89b-42d3-a456-426614174000'][$claim] = 'forged';
        $invalid[] = $forged;
    }
    foreach (['browser_origin', 'reviewer', 'approved', 'source', 'generator'] as $claim) {
        $forged = $valid;
        $forged[$claim] = 'forged';
        $invalid[] = $forged;
    }

    foreach ($invalid as $index => $content) {
        $this->postJson($saveUrl, [
            'content' => $content, 'expected_version' => 1, 'idempotency_key' => 'manual-profile-invalid-'.$index,
        ])->assertUnprocessable();
    }

    $valid['profiles']['123e4567-e89b-42d3-a456-426614174000']['values']['gwa'] = INF;
    expect(fn () => app(SaveSuccessorDraft::class)->handle(
        $actor, $program, $cycle, $valid, 1, '', 'manual-profile-infinite',
    ))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('admission_benchmark_revisions', 1);
});

test('combined source Save keeps profiles and uses v3 while preserving captured snapshots and exact replay', function (): void {
    [$actor, $institution, $program, $cycle] = manualProfileSuccessorFixture();
    [, $saveUrl] = manualProfileSuccessorStart($this, $actor, $program, $cycle);
    $this->actingAs($actor);
    $firstEntry = manualProfileEducationEntry($institution, 'First Strand');
    $secondEntry = manualProfileEducationEntry($institution, 'Second Strand');

    $first = $this->postJson($saveUrl, [
        'content' => [], 'expected_version' => 1,
        'pending_education_identities' => [[
            'pathway' => 'strands', 'source_entry_id' => $firstEntry->getKey(), 'expected_entry_version' => 1,
        ]],
        'idempotency_key' => 'manual-profile-source-first',
    ])->assertOk()->assertJsonPath('revision.authoring_version', 'successor-json-v2');

    $content = $first->json('revision.content');
    $content['profiles'] = manualProfileSuccessorContent()['profiles'];
    $secondPayload = [
        'content' => $content, 'expected_version' => 2,
        'pending_education_identities' => [[
            'pathway' => 'strands', 'source_entry_id' => $secondEntry->getKey(), 'expected_entry_version' => 1,
        ]],
        'idempotency_key' => 'manual-profile-source-mixed',
    ];
    $second = $this->postJson($saveUrl, $secondPayload)->assertOk()
        ->assertJsonPath('revision.authoring_version', 'successor-json-v3')
        ->assertJsonPath('revision.content.profiles.123e4567-e89b-42d3-a456-426614174000.values.gwa', 0)
        ->assertJsonCount(2, 'revision.content.unreviewed_education_identities');
    $replayed = $this->postJson($saveUrl, $secondPayload)->assertOk()
        ->assertJsonPath('revision.revision_identity', $second->json('revision.revision_identity'));
    expect($replayed->json('revision.content'))->toBe($second->json('revision.content'));
    $this->assertDatabaseCount('admission_benchmark_revisions', 3);
});

test('v3 restore is same-version, append-only, replay-safe, and denied after draft edit revocation', function (): void {
    [$actor, , $program, $cycle] = manualProfileSuccessorFixture();
    [$started, $saveUrl] = manualProfileSuccessorStart($this, $actor, $program, $cycle);
    $this->actingAs($actor);
    $firstContent = manualProfileSuccessorContent();
    $first = $this->postJson($saveUrl, [
        'content' => $firstContent, 'expected_version' => 1, 'idempotency_key' => 'manual-profile-restore-first',
    ])->assertOk()->json('revision');
    $secondContent = $firstContent;
    $secondContent['profiles']['123e4567-e89b-42d3-a456-426614174000']['target_y'] = 0;
    $second = $this->postJson($saveUrl, [
        'content' => $secondContent, 'expected_version' => 2, 'idempotency_key' => 'manual-profile-restore-second',
    ])->assertOk()->json('revision');
    $this->postJson($saveUrl, [
        'content' => $firstContent, 'expected_version' => 1, 'idempotency_key' => 'manual-profile-stale-save',
    ])->assertStatus(409)->assertJsonPath('conflict_code', 'draft_version_changed');
    $restoreUrl = manualProfileSuccessorUrl($program, $cycle, 'restore', ['draftIdentity' => $started['draft_identity']]);
    $payload = [
        'source_revision_identity' => $first['revision_identity'], 'expected_version' => 3,
        'reason' => 'Restore the earlier manual profile state', 'idempotency_key' => 'manual-profile-restore-v3',
    ];
    $restored = $this->postJson($restoreUrl, $payload)->assertOk()
        ->assertJsonPath('revision.authoring_version', 'successor-json-v3')
        ->assertJsonPath('revision.content.profiles.123e4567-e89b-42d3-a456-426614174000.target_y', null);
    $restoreRevision = $restored->json('revision.revision_identity');
    $this->postJson($restoreUrl, $payload)->assertOk()->assertJsonPath('revision.revision_identity', $restoreRevision);

    $v1Restore = $payload;
    $v1Restore['source_revision_identity'] = $started['revision_identity'];
    $v1Restore['expected_version'] = 4;
    $v1Restore['idempotency_key'] = 'manual-profile-restore-v1-denied';
    $this->postJson($restoreUrl, $v1Restore)->assertStatus(409)->assertJsonPath('conflict_code', 'draft_authoring_version_conflict');
    $staleRestore = $payload;
    $staleRestore['expected_version'] = 2;
    $staleRestore['idempotency_key'] = 'manual-profile-restore-stale';
    $this->postJson($restoreUrl, $staleRestore)->assertStatus(409)->assertJsonPath('conflict_code', 'draft_version_changed');

    $draftId = AdmissionBenchmarkDraft::query()->where('draft_identity', $first['draft_identity'])->value('id');
    $history = AdmissionBenchmarkRevision::query()->where('draft_id', $draftId)->orderBy('version')->get();
    expect($history->pluck('authoring_version')->all())->toBe([
        'successor-json-v1', 'successor-json-v3', 'successor-json-v3', 'successor-json-v3',
    ])->and($history[1]->content)->toBe($first['content'])
        ->and($history[2]->content)->toBe($second['content'])
        ->and($history[3]->content)->toBe($first['content']);

    $actor->syncPermissions([]);
    $this->postJson($restoreUrl, $payload)->assertForbidden();
});
