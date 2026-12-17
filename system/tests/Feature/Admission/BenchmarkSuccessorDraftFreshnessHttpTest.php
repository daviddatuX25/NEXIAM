<?php

use App\Authorization\CapabilityCatalog;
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
        throw new RuntimeException('Successor draft freshness HTTP tests require isolated in-memory SQLite.');
    }
    if ($connection->transactionLevel() !== 1) {
        throw new RuntimeException('Expected RefreshDatabase to start its test transaction.');
    }
    $connection->rollBack();
    $this->artisan('migrate:fresh');
    if ($connection->transactionLevel() !== 0) {
        throw new RuntimeException('Successor draft freshness HTTP requests must not have an enclosing test transaction.');
    }
});

function successorDraftFreshnessFixture(): array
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

function successorDraftFreshnessUrl(Program $program, AcademicCycle $cycle, string $name): string
{
    return route('setup.admission-support.benchmarks.successor.'.$name, [
        'program' => $program->getKey(), 'cycle' => $cycle->getKey(),
    ]);
}

function successorDraftFreshnessEntry(Institution $institution, string $name, bool $active = true, int $version = 1): EducationCatalogEntry
{
    return EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(), 'category' => 'strands', 'name' => $name,
        'acronym' => null, 'classification' => 'current', 'aliases' => [], 'address' => null,
        'is_active' => $active, 'version' => $version,
    ]);
}

function grantSuccessorDraftFreshnessCapability(User $actor, string $capability): void
{
    $actor->givePermissionTo(Permission::findOrCreate($capability, 'web'));
}

function successorDraftFreshnessSelectionPayload(int $entryId): array
{
    return ['pathway' => 'strands', 'source_entry_id' => $entryId, 'expected_entry_version' => 1];
}

test('captured source freshness follows active source versions without changing the immutable snapshot', function (): void {
    [$actor, $institution, $program, $cycle] = successorDraftFreshnessFixture();
    $entry = successorDraftFreshnessEntry($institution, 'Captured strand');
    $uncapturedEntry = successorDraftFreshnessEntry($institution, 'Not captured');
    $this->actingAs($actor);

    $this->postJson(successorDraftFreshnessUrl($program, $cycle, 'start'), [
        'reason' => 'Start source freshness draft', 'idempotency_key' => 'freshness-start',
    ])->assertOk();
    $this->postJson(successorDraftFreshnessUrl($program, $cycle, 'save'), [
        'content' => [], 'expected_version' => 1,
        'pending_education_identities' => [successorDraftFreshnessSelectionPayload($entry->id)],
        'idempotency_key' => 'freshness-capture',
    ])->assertOk()->assertJsonPath('revision.version', 2);

    $currentUrl = successorDraftFreshnessUrl($program, $cycle, 'current');
    $captured = $this->getJson($currentUrl.'?source_entry_id='.$uncapturedEntry->id)
        ->assertOk()->assertJsonCount(1, 'draft.education_source_freshness')
        ->assertJsonPath('draft.education_source_freshness.0.pathway', 'strands')
        ->assertJsonPath('draft.education_source_freshness.0.source_entry_id', $entry->id)
        ->assertJsonPath('draft.education_source_freshness.0.captured_version', 1)
        ->assertJsonPath('draft.education_source_freshness.0.status', 'current')
        ->assertJsonPath('draft.education_source_freshness.0.current_version', 1);
    $revisionIdentity = $captured->json('draft.revision.revision_identity');
    $snapshot = $captured->json('draft.revision.content.unreviewed_education_identities.0.snapshot');
    expect($snapshot['label'])->toBe('Captured strand')->and($snapshot['version'])->toBe(1);

    $entry->forceFill(['name' => 'Renamed source', 'version' => 2])->save();
    $this->getJson($currentUrl)->assertOk()
        ->assertJsonPath('draft.education_source_freshness.0.captured_version', 1)
        ->assertJsonPath('draft.education_source_freshness.0.current_version', 2)
        ->assertJsonPath('draft.education_source_freshness.0.status', 'stale')
        ->assertJsonPath('draft.revision.revision_identity', $revisionIdentity)
        ->assertJsonPath('draft.revision.content.unreviewed_education_identities.0.snapshot.label', 'Captured strand')
        ->assertJsonPath('draft.revision.content.unreviewed_education_identities.0.snapshot.version', 1);

    $entry->forceFill(['is_active' => false])->save();
    $unavailable = $this->getJson($currentUrl)->assertOk();
    $freshness = $unavailable->json('draft.education_source_freshness.0');
    expect($freshness)->toMatchArray([
        'pathway' => 'strands', 'source_entry_id' => $entry->id,
        'captured_version' => 1, 'status' => 'unavailable',
    ])->and(array_keys($freshness))->toBe(['pathway', 'source_entry_id', 'captured_version', 'status']);
    $unavailable->assertJsonPath('draft.revision.revision_identity', $revisionIdentity)
        ->assertJsonPath('draft.revision.content.unreviewed_education_identities.0.snapshot.label', 'Captured strand')
        ->assertJsonPath('draft.revision.content.unreviewed_education_identities.0.snapshot.version', 1);
    $this->assertDatabaseCount('admission_benchmark_revisions', 2);
});

test('draft freshness denies unauthorized and foreign scope without allowing arbitrary source id probing', function (): void {
    [$actor, $institution, $program, $cycle] = successorDraftFreshnessFixture();
    $entry = successorDraftFreshnessEntry($institution, 'Captured strand');
    $this->actingAs($actor)->postJson(successorDraftFreshnessUrl($program, $cycle, 'start'), [
        'reason' => 'Start source freshness draft', 'idempotency_key' => 'freshness-scope-start',
    ])->assertOk();
    $this->postJson(successorDraftFreshnessUrl($program, $cycle, 'save'), [
        'content' => [], 'expected_version' => 1,
        'pending_education_identities' => [successorDraftFreshnessSelectionPayload($entry->id)],
        'idempotency_key' => 'freshness-scope-capture',
    ])->assertOk();

    $currentUrl = successorDraftFreshnessUrl($program, $cycle, 'current');
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    $this->getJson($currentUrl)->assertForbidden()->assertJsonMissing(['draft']);

    grantSuccessorDraftFreshnessCapability($actor, CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW);
    $foreignInstitution = Institution::query()->create(['code' => 'FRESH-FOREIGN', 'name' => 'Foreign']);
    $foreignProgram = Program::query()->create([
        'institution_id' => $foreignInstitution->id, 'code' => 'FOREIGN-P', 'name' => 'Foreign Program',
        'is_active' => true, 'is_admission_offered' => true,
    ]);
    $this->getJson(successorDraftFreshnessUrl($foreignProgram, $cycle, 'current'))
        ->assertForbidden()->assertJsonMissing(['draft']);

    $probe = $this->getJson($currentUrl.'?source_entry_id=2147483647')->assertOk()
        ->assertJsonCount(1, 'draft.education_source_freshness')
        ->assertJsonPath('draft.education_source_freshness.0.source_entry_id', $entry->id);
    expect($probe->json('draft.education_source_freshness.0.source_entry_id'))->not->toBe(2147483647);
});
