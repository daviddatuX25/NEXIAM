<?php

use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use Database\Seeders\AdmissionBenchmarkSeeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $connection = DB::connection();
    if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
        throw new RuntimeException('Successor source HTTP tests require isolated in-memory SQLite.');
    }
    if ($connection->transactionLevel() !== 1) {
        throw new RuntimeException('Expected RefreshDatabase to start its test transaction.');
    }
    $connection->rollBack();
    $this->artisan('migrate:fresh');
    if ($connection->transactionLevel() !== 0) {
        throw new RuntimeException('Successor source HTTP requests must not have an enclosing test transaction.');
    }
});

function successorEducationSourceFixture(): array
{
    seedE2Foundation();
    (new AdmissionBenchmarkSeeder)->run();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $program = Program::query()->where('institution_id', $institution->id)->where('code', 'BSIT')->firstOrFail();
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    config(['admission_engine.successor_authoring_enabled' => true]);

    return [$actor, $institution, $program, $cycle];
}

function successorEducationSourceUrl(Program $program, AcademicCycle $cycle, string $name, array $extra = []): string
{
    return route('setup.admission-support.benchmarks.successor.'.$name, [
        'program' => $program->getKey(), 'cycle' => $cycle->getKey(), ...$extra,
    ]);
}

function successorEducationSourceEntry(Institution $institution, string $name, string $category = 'strands', bool $active = true, int $version = 1): EducationCatalogEntry
{
    return EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(), 'category' => $category, 'name' => $name,
        'acronym' => null, 'classification' => $category === 'strands' ? 'current' : null,
        'aliases' => [], 'address' => null, 'is_active' => $active, 'version' => $version,
    ]);
}

function successorEducationSourceGrant(User $actor, string $capability): void
{
    $actor->givePermissionTo(Permission::findOrCreate($capability, 'web'));
}

function successorEducationPendingSelectionPayload(string $pathway, int $entry, int $entryVersion): array
{
    return ['pathway' => $pathway, 'source_entry_id' => $entry, 'expected_entry_version' => $entryVersion];
}

test('source list is available to view-only governance readers without catalog authority and excludes out-of-scope rows', function (): void {
    [$actor, $institution, $program, $cycle] = successorEducationSourceFixture();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    successorEducationSourceGrant($actor, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW);
    $foreign = Institution::query()->create(['code' => 'SOURCE-FOREIGN', 'name' => 'Foreign']);
    $expected = successorEducationSourceEntry($institution, 'Allowed');
    successorEducationSourceEntry($institution, 'Inactive', 'strands', false);
    successorEducationSourceEntry($foreign, 'Foreign');
    successorEducationSourceEntry($institution, 'School secret', 'schools');
    successorEducationSourceEntry($institution, 'Address secret', 'addresses');

    $this->actingAs($actor)->getJson(successorEducationSourceUrl($program, $cycle, 'education.sources', ['pathway' => 'strands']))
        ->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.id', $expected->id)
        ->assertJsonPath('items.0.label', 'Allowed')->assertJsonPath('next_cursor', null);
    $this->assertFalse($actor->can(CapabilityCatalog::SETUP_INSTITUTION_MANAGE));
});

test('source reads deny foreign and revoked governance scope', function (): void {
    [$actor, $institution, $program, $cycle] = successorEducationSourceFixture();
    $url = successorEducationSourceUrl($program, $cycle, 'education.sources', ['pathway' => 'strands']);
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    $this->actingAs($actor)->getJson($url)->assertForbidden();
    successorEducationSourceGrant($actor, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW);
    $foreignInstitution = Institution::query()->create(['code' => 'SOURCE-FOREIGN-2', 'name' => 'Foreign']);
    $foreignProgram = Program::query()->create(['institution_id' => $foreignInstitution->id, 'code' => 'FOREIGN-P', 'name' => 'Foreign Program', 'is_active' => true, 'is_admission_offered' => true]);
    $this->getJson(successorEducationSourceUrl($foreignProgram, $cycle, 'education.sources', ['pathway' => 'strands']))->assertForbidden();
    $actor->syncPermissions([]);
    $this->getJson($url)->assertForbidden();
});

test('source read and save retry are denied after department deactivation', function (): void {
    [$actor, $institution, $program, $cycle] = successorEducationSourceFixture();
    $entry = successorEducationSourceEntry($institution, 'Synthetic selected source');
    $this->actingAs($actor);
    $this->postJson(successorEducationSourceUrl($program, $cycle, 'start'), [
        'reason' => 'Begin draft', 'idempotency_key' => 'department-start',
    ])->assertOk();
    $saveUrl = successorEducationSourceUrl($program, $cycle, 'save');
    $payload = [
        'content' => [], 'expected_version' => 1,
        'pending_education_identities' => [successorEducationPendingSelectionPayload('strands', $entry->id, 1)],
        'idempotency_key' => 'department-capture',
    ];
    $this->postJson($saveUrl, $payload)->assertOk();
    $program->department()->update(['is_active' => false]);

    $this->getJson(successorEducationSourceUrl($program, $cycle, 'education.sources', ['pathway' => 'strands']))
        ->assertForbidden()->assertJsonMissing(['items']);
    $this->postJson($saveUrl, $payload)->assertForbidden()->assertJsonMissing(['revision']);
    $this->assertDatabaseCount('admission_benchmark_revisions', 2);
});

test('source pagination uses stable entry ids and preserves distinct same-name source identities', function (): void {
    [$actor, $institution, $program, $cycle] = successorEducationSourceFixture();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    successorEducationSourceGrant($actor, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW);
    $entries = [];
    for ($index = 1; $index <= 52; $index++) {
        $entries[] = successorEducationSourceEntry($institution, $index < 3 ? 'Shared' : 'Strand '.$index);
    }
    foreach ([['first.json', 'row-a'], ['second.json', 'row-b']] as [$namespace, $key]) {
        $entry = $entries[$namespace === 'first.json' ? 0 : 1];
        DB::table('education_catalog_source_crosswalks')->insert([
            'institution_id' => $institution->id, 'education_catalog_entry_id' => $entry->id,
            'source_namespace' => $namespace, 'source_key' => $key, 'source_category' => 'strand',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    $base = successorEducationSourceUrl($program, $cycle, 'education.sources');
    $first = $this->actingAs($actor)->getJson($base.'?pathway=strands')->assertOk()->assertJsonCount(50, 'items');
    $this->assertSame($entries[49]->id, $first->json('next_cursor'));
    $this->assertSame(['first.json', 'second.json'], [$first->json('items.0.source_namespace'), $first->json('items.1.source_namespace')]);
    $second = $this->getJson($base.'?pathway=strands&after='.$first->json('next_cursor'))
        ->assertOk()->assertJsonCount(2, 'items')->assertJsonPath('next_cursor', null);
    $this->assertSame([$entries[50]->id, $entries[51]->id], array_column($second->json('items'), 'id'));
});
test('source lookup filters course metadata server-side and keeps selected and discipline metadata separate from the result page', function (): void {
    [$actor, $institution, $program, $cycle] = successorEducationSourceFixture();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    successorEducationSourceGrant($actor, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW);
    $first = successorEducationSourceEntry($institution, 'Bachelor of Science in Computer Science', 'previous_courses');
    $first->forceFill([
        'qualification_level' => 'bachelor',
        'discipline_code' => '061',
        'discipline_name' => 'Information and Communication Technologies',
        'classification_provenance' => ['source_namespace' => 'ched', 'source_key' => 'BSCS'],
    ])->save();
    $second = successorEducationSourceEntry($institution, 'Bachelor of Information Systems', 'previous_courses');
    $second->forceFill(['qualification_level' => 'bachelor', 'discipline_code' => '061', 'discipline_name' => 'Information and Communication Technologies'])->save();
    $foreignDiscipline = successorEducationSourceEntry($institution, 'Bachelor of Fine Arts', 'previous_courses');
    $foreignDiscipline->forceFill(['qualification_level' => 'bachelor', 'discipline_code' => '021', 'discipline_name' => 'Arts and Humanities'])->save();
    $unverified = successorEducationSourceEntry($institution, 'Unverified course', 'previous_courses');
    $unverified->forceFill(['qualification_level' => null, 'discipline_code' => '061', 'discipline_name' => 'Information and Communication Technologies'])->save();

    $url = successorEducationSourceUrl($program, $cycle, 'education.sources');
    $firstPage = $this->actingAs($actor)->getJson($url.'?pathway=previous_courses&discipline_code=061&qualification_level=bachelor&limit=1')
        ->assertOk()->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.id', $first->id)
        ->assertJsonPath('items.0.qualification_level', 'bachelor')
        ->assertJsonPath('items.0.discipline_code', '061')
        ->assertJsonPath('items.0.discipline_name', 'Information and Communication Technologies')
        ->assertJsonMissingPath('items.0.classification_provenance');
    expect($firstPage->json('next_cursor'))->toBe((int) $first->id);

    $secondPage = $this->getJson($url.'?pathway=previous_courses&discipline_code=061&qualification_level=bachelor&after='.$firstPage->json('next_cursor'))
        ->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.id', $second->id);
    $this->getJson($url.'?pathway=previous_courses&limit=51')->assertUnprocessable();
});

test('save requires explicit unreviewed source, replays idempotently, rejects stale entry, and ignores forged review fields', function (): void {
    [$actor, $institution, $program, $cycle] = successorEducationSourceFixture();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    successorEducationSourceGrant($actor, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW);
    successorEducationSourceGrant($actor, CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT);
    $entry = successorEducationSourceEntry($institution, 'Unreviewed');
    $this->actingAs($actor);
    $this->postJson(successorEducationSourceUrl($program, $cycle, 'start'), [
        'reason' => 'Begin draft', 'idempotency_key' => 'source-start',
    ])->assertOk();
    $saveUrl = successorEducationSourceUrl($program, $cycle, 'save');
    $payload = [
        'content' => [], 'expected_version' => 1,
        'pending_education_identities' => [successorEducationPendingSelectionPayload('strands', $entry->id, 1)],
        'idempotency_key' => 'capture-explicit',
    ];
    $saved = $this->postJson($saveUrl, $payload + ['reviewed' => true, 'reviewed_by' => $actor->id, 'approved' => true])
        ->assertOk()->assertJsonPath('revision.version', 2);
    $revisionIdentity = $saved->json('revision.revision_identity');
    expect($revisionIdentity)->toBeString()->not->toBeEmpty();
    $this->postJson($saveUrl, $payload + ['reviewed' => true, 'approved' => true])
        ->assertOk()->assertJsonPath('revision.revision_identity', $revisionIdentity);
    $this->assertDatabaseCount('admission_benchmark_revisions', 2);
    $item = $saved->json('revision.content.unreviewed_education_identities.0');
    expect($item['source_entry_id'])->toBe($entry->id)
        ->and($item)->not->toHaveKeys(['reviewed', 'reviewed_by', 'approved', 'rating']);
    $this->assertDatabaseHas('admission_benchmark_drafts', ['program_id' => $program->id, 'current_version' => 2]);
    $entry->forceFill(['version' => 2])->save();
    $stale = [
        'content' => $saved->json('revision.content'), 'expected_version' => 2,
        'pending_education_identities' => [successorEducationPendingSelectionPayload('strands', $entry->id, 1)],
        'idempotency_key' => 'capture-stale-entry',
    ];
    $this->postJson($saveUrl, $stale)->assertStatus(409)->assertJsonPath('conflict_code', 'source_entry_version_changed');
});

test('course save atomically captures mixed pathways, retains old identities, and replays after source mutation', function (): void {
    [$actor, $institution, $program, $cycle] = successorEducationSourceFixture();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    successorEducationSourceGrant($actor, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW);
    successorEducationSourceGrant($actor, CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT);
    $this->actingAs($actor);

    $this->postJson(successorEducationSourceUrl($program, $cycle, 'start'), [
        'reason' => 'Start batch save',
        'idempotency_key' => 'batch-start',
    ])->assertOk();

    $strand = successorEducationSourceEntry($institution, 'Original strand', 'strands');
    $course = successorEducationSourceEntry($institution, 'Original previous course', 'previous_courses');
    foreach ([[$course, 'previous-course-key', 'course'], [$strand, 'strand-key', 'strand']] as [$entry, $sourceKey, $sourceCategory]) {
        DB::table('education_catalog_source_crosswalks')->insert([
            'institution_id' => $institution->id,
            'education_catalog_entry_id' => $entry->id,
            'source_namespace' => 'batch-save-test',
            'source_key' => $sourceKey,
            'source_category' => $sourceCategory,
            'source_status' => 'current',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $payload = [
        'content' => [
            'categories' => ['highly' => ['LOGIC' => ['from' => 0.25, 'to' => 0.75]]],
            'weights' => ['gwa' => 0.4],
        ],
        'expected_version' => 1,
        'pending_education_identities' => [
            ['pathway' => 'previous_courses', 'source_entry_id' => (int) $course->id, 'expected_entry_version' => 1],
            ['pathway' => 'strands', 'source_entry_id' => (int) $strand->id, 'expected_entry_version' => 1],
        ],
        'idempotency_key' => 'batch-save',
    ];
    $saveUrl = successorEducationSourceUrl($program, $cycle, 'save');
    $saved = $this->postJson($saveUrl, $payload)->assertOk()->assertJsonPath('revision.version', 2);
    $revisionIdentity = $saved->json('revision.revision_identity');
    $savedContent = $saved->json('revision.content');
    $identities = $savedContent['unreviewed_education_identities'];
    $draft = DB::table('admission_benchmark_drafts')
        ->where('program_id', $program->id)
        ->where('academic_cycle_id', $cycle->id)
        ->first();

    expect($revisionIdentity)->toBeString()->not->toBeEmpty()
        ->and(array_column($identities, 'source_entry_id'))->toBe([(int) $course->id, (int) $strand->id])
        ->and(array_column($identities, 'pathway'))->toBe(['previous_courses', 'strands'])
        ->and($identities[0]['snapshot']['label'])->toBe('Original previous course')
        ->and($identities[0]['snapshot']['crosswalk']['source_key'])->toBe('previous-course-key')
        ->and($identities[1]['snapshot']['label'])->toBe('Original strand')
        ->and($savedContent['categories']['highly']['LOGIC']['from'])->toBe(0.25)
        ->and($savedContent['weights']['gwa'])->toBe(0.4);
    foreach ($identities as $identity) {
        expect($identity)->not->toHaveKeys(['reviewed', 'reviewed_by', 'approved', 'rating']);
    }
    $this->assertSame(2, DB::table('admission_benchmark_revisions')->where('draft_id', $draft->id)->count());
    $this->assertDatabaseHas('admission_benchmark_revisions', [
        'draft_id' => $draft->id,
        'version' => 1,
        'authoring_version' => 'successor-json-v1',
    ]);
    $this->assertDatabaseHas('admission_benchmark_revisions', [
        'draft_id' => $draft->id,
        'version' => 2,
        'authoring_version' => 'successor-json-v2',
    ]);
    $this->assertDatabaseHas('admission_benchmark_drafts', ['id' => $draft->id, 'current_version' => 2]);

    $third = successorEducationSourceEntry($institution, 'Third previous course', 'previous_courses');
    $secondContent = $savedContent;
    $secondContent['weights']['gwa'] = 0.35;
    $secondSave = $this->postJson($saveUrl, [
        'content' => $secondContent,
        'expected_version' => 2,
        'pending_education_identities' => [
            ['pathway' => 'previous_courses', 'source_entry_id' => (int) $third->id, 'expected_entry_version' => 1],
        ],
        'idempotency_key' => 'batch-save-second',
    ])->assertOk()->assertJsonPath('revision.version', 3);
    $secondIdentities = $secondSave->json('revision.content.unreviewed_education_identities');
    expect(array_column($secondIdentities, 'source_entry_id'))
        ->toBe([(int) $course->id, (int) $strand->id, (int) $third->id]);
    $this->assertSame(3, DB::table('admission_benchmark_revisions')->where('draft_id', $draft->id)->count());
    $this->assertDatabaseHas('admission_benchmark_drafts', ['id' => $draft->id, 'current_version' => 3]);

    $auditCount = DB::table('audit_events')
        ->where('event_type', 'admission_benchmark.successor.draft.saved')
        ->count();
    $course->forceFill(['name' => 'Renamed after save', 'is_active' => false, 'version' => 2])->save();
    $strand->forceFill(['name' => 'Renamed strand after save', 'version' => 2])->save();
    $this->postJson($saveUrl, $payload)
        ->assertOk()
        ->assertJsonPath('revision.revision_identity', $revisionIdentity)
        ->assertJsonPath('revision.version', 2)
        ->assertJsonPath('revision.content.unreviewed_education_identities.0.snapshot.label', 'Original previous course');
    $changedPayload = $payload;
    $changedPayload['pending_education_identities'][0]['expected_entry_version'] = 2;
    $this->postJson($saveUrl, $changedPayload)
        ->assertStatus(409)
        ->assertJsonPath('conflict_code', 'idempotency_payload_mismatch');
    $this->assertSame(3, DB::table('admission_benchmark_revisions')->where('draft_id', $draft->id)->count());
    $this->assertSame($auditCount, DB::table('audit_events')
        ->where('event_type', 'admission_benchmark.successor.draft.saved')
        ->count());

    $secondPayload = [
        'content' => $secondContent,
        'expected_version' => 2,
        'pending_education_identities' => [
            ['pathway' => 'previous_courses', 'source_entry_id' => (int) $third->id, 'expected_entry_version' => 1],
        ],
        'idempotency_key' => 'batch-save-second',
    ];
    $changedPool = $secondPayload;
    $changedPool['content']['unreviewed_education_identities'][0]['snapshot']['label'] = 'Forged snapshot';
    $this->postJson($saveUrl, $changedPool)->assertStatus(409)->assertJsonPath('conflict_code', 'idempotency_payload_mismatch');
    $omittedPool = $secondPayload;
    unset($omittedPool['content']['unreviewed_education_identities']);
    $this->postJson($saveUrl, $omittedPool)->assertStatus(409)->assertJsonPath('conflict_code', 'idempotency_payload_mismatch');

    $updated = $this->postJson($saveUrl, [
        'content' => $secondSave->json('revision.content'),
        'expected_version' => 3,
        'pending_education_identities' => [
            ['pathway' => 'strands', 'source_entry_id' => (int) $strand->id, 'expected_entry_version' => 2],
        ],
        'idempotency_key' => 'batch-explicit-source-update',
    ])->assertOk()->assertJsonPath('revision.version', 4);
    $updatedIdentities = $updated->json('revision.content.unreviewed_education_identities');
    expect($updatedIdentities[1]['source_entry_version'])->toBe(2)
        ->and($updatedIdentities[1]['snapshot']['label'])->toBe('Renamed strand after save')
        ->and($identities[1]['snapshot']['label'])->toBe('Original strand')
        ->and(array_column($updatedIdentities, 'source_entry_id'))->toBe([(int) $course->id, (int) $strand->id, (int) $third->id]);

});

test('batch save rejects stale foreign duplicate missing and forged selections without partial writes', function (): void {
    [$actor, $institution, $program, $cycle] = successorEducationSourceFixture();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    successorEducationSourceGrant($actor, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW);
    successorEducationSourceGrant($actor, CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT);
    $this->actingAs($actor);
    $this->postJson(successorEducationSourceUrl($program, $cycle, 'start'), [
        'reason' => 'Start invalid batch save checks',
        'idempotency_key' => 'invalid-batch-start',
    ])->assertOk();

    $valid = successorEducationSourceEntry($institution, 'Valid strand');
    $stale = successorEducationSourceEntry($institution, 'Stale course', 'previous_courses', true, 2);
    $wrongCategory = successorEducationSourceEntry($institution, 'Different pathway', 'previous_courses');
    $inactive = successorEducationSourceEntry($institution, 'Inactive strand', 'strands', false);
    $foreignInstitution = Institution::query()->create(['code' => 'SYN-INST-FOREIGN', 'name' => 'Foreign Test Institution']);
    $foreign = successorEducationSourceEntry($foreignInstitution, 'Foreign strand');
    $forgedTarget = successorEducationSourceEntry($institution, 'Forged payload target', 'previous_courses');
    $missingId = (int) DB::table('education_catalog_entries')->max('id') + 1;
    $goodSelection = ['pathway' => 'strands', 'source_entry_id' => (int) $valid->id, 'expected_entry_version' => 1];
    $invalidSelections = [
        'stale' => [[
            'pathway' => 'previous_courses',
            'source_entry_id' => (int) $stale->id,
            'expected_entry_version' => 1,
        ]],
        'wrong-category' => [[
            'pathway' => 'strands',
            'source_entry_id' => (int) $wrongCategory->id,
            'expected_entry_version' => 1,
        ]],
        'inactive' => [[
            'pathway' => 'strands',
            'source_entry_id' => (int) $inactive->id,
            'expected_entry_version' => 1,
        ]],
        'foreign' => [[
            'pathway' => 'strands',
            'source_entry_id' => (int) $foreign->id,
            'expected_entry_version' => 1,
        ]],
        'missing' => [[
            'pathway' => 'strands',
            'source_entry_id' => $missingId,
            'expected_entry_version' => 1,
        ]],
        'duplicate' => [$goodSelection],
        'forged' => [[
            'pathway' => 'previous_courses',
            'source_entry_id' => (int) $forgedTarget->id,
            'expected_entry_version' => 1,
            'snapshot' => ['label' => 'Browser supplied'],
            'reviewed' => true,
        ]],
    ];
    $operationCount = DB::table('operations')->count();
    $revisionCount = DB::table('admission_benchmark_revisions')->count();
    $savedAuditCount = DB::table('audit_events')
        ->where('event_type', 'admission_benchmark.successor.draft.saved')
        ->count();
    $saveUrl = successorEducationSourceUrl($program, $cycle, 'save');

    foreach ($invalidSelections as $case => $invalidSelection) {
        $selections = $case === 'duplicate'
            ? [$goodSelection, $goodSelection]
            : [$goodSelection, ...$invalidSelection];
        $response = $this->postJson($saveUrl, [
            'content' => ['weights' => ['gwa' => 0.5]],
            'expected_version' => 1,
            'pending_education_identities' => $selections,
            'idempotency_key' => 'invalid-batch-'.$case,
        ]);
        $response->assertStatus(in_array($case, ['duplicate', 'forged'], true) ? 422 : 409);
        $this->assertSame($revisionCount, DB::table('admission_benchmark_revisions')->count());
        $this->assertSame($operationCount, DB::table('operations')->count());
        $this->assertSame($savedAuditCount, DB::table('audit_events')
            ->where('event_type', 'admission_benchmark.successor.draft.saved')
            ->count());
        $this->assertDatabaseHas('admission_benchmark_drafts', [
            'program_id' => $program->id,
            'academic_cycle_id' => $cycle->id,
            'current_version' => 1,
        ]);
    }
});

test('batch save audit failure rolls back revision draft version and idempotency receipt', function (): void {
    [$actor, $institution, $program, $cycle] = successorEducationSourceFixture();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    successorEducationSourceGrant($actor, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW);
    successorEducationSourceGrant($actor, CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT);
    $this->actingAs($actor);
    $this->postJson(successorEducationSourceUrl($program, $cycle, 'start'), [
        'reason' => 'Start audit rollback check',
        'idempotency_key' => 'audit-batch-start',
    ])->assertOk();

    $entry = successorEducationSourceEntry($institution, 'Audit rollback source');
    $savePayload = [
        'content' => ['weights' => ['gwa' => 0.25]],
        'expected_version' => 1,
        'pending_education_identities' => [
            ['pathway' => 'strands', 'source_entry_id' => (int) $entry->id, 'expected_entry_version' => 1],
        ],
        'idempotency_key' => 'batch-audit-fail',
    ];
    $auditType = 'admission_benchmark.successor.draft.saved';
    $auditCount = DB::table('audit_events')->where('event_type', $auditType)->count();
    $revisionCount = DB::table('admission_benchmark_revisions')->count();
    $operationCount = DB::table('operations')->count();
    $realAudit = app(RecordAuditEvent::class);
    $failedAudit = Mockery::mock($realAudit)->makePartial();
    $failedAudit->shouldReceive('handle')->once()->andReturnUsing(function (string $eventType, array $payload, string $actorId) use ($realAudit): never {
        $realAudit->handle($eventType, $payload, $actorId);
        throw new RuntimeException('Audit sink failed after insert.');
    });
    app()->instance(RecordAuditEvent::class, $failedAudit);
    $this->withoutExceptionHandling();

    try {
        expect(fn () => $this->postJson(successorEducationSourceUrl($program, $cycle, 'save'), $savePayload))
            ->toThrow(RuntimeException::class, 'Audit sink failed after insert.');
    } finally {
        app()->instance(RecordAuditEvent::class, $realAudit);
    }

    $this->assertSame($revisionCount, DB::table('admission_benchmark_revisions')->count());
    $this->assertSame($operationCount, DB::table('operations')->count());
    $this->assertSame($auditCount, DB::table('audit_events')->where('event_type', $auditType)->count());
    $this->assertDatabaseHas('admission_benchmark_drafts', [
        'program_id' => $program->id,
        'academic_cycle_id' => $cycle->id,
        'current_version' => 1,
    ]);
});
