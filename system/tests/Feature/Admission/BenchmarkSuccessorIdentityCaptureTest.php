<?php

use App\AdmissionEngine\Actions\RestoreBenchmarkSuccessorDraftRevision;
use App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft;
use App\AdmissionEngine\Actions\StartBenchmarkSuccessorDraft;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Queries\BenchmarkSuccessorDraftHistoryQuery;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use Database\Seeders\AdmissionBenchmarkSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

beforeEach(function (): void {
    $connection = DB::connection();

    if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
        throw new RuntimeException('Identity capture tests require isolated in-memory SQLite.');
    }

    if ($connection->transactionLevel() !== 1) {
        throw new RuntimeException('Expected RefreshDatabase to start its test transaction.');
    }

    $connection->rollBack();
    $this->artisan('migrate:fresh');

    if ($connection->transactionLevel() !== 0) {
        throw new RuntimeException('Identity capture must begin without an enclosing transaction.');
    }
});

function identityCaptureFixture(): array
{
    seedE2Foundation();
    (new AdmissionBenchmarkSeeder)->run();

    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $program = Program::query()->where('institution_id', $institution->id)->where('code', 'BSIT')->firstOrFail();
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

    return [$actor, $program, $cycle, $institution];
}

function identityCaptureEntry(Institution $institution, array $overrides = []): EducationCatalogEntry
{
    return EducationCatalogEntry::query()->create(array_merge([
        'institution_id' => $institution->getKey(),
        'category' => 'strands',
        'name' => 'Same visible identity',
        'acronym' => 'SAME',
        'classification' => 'unreviewed',
        'aliases' => ['Catalog alias'],
        'is_active' => true,
        'version' => 1,
    ], $overrides));
}

test('capture explicitly transitions a v1 draft into v2 and snapshots exact catalog provenance', function (): void {
    [$actor, $program, $cycle, $institution] = identityCaptureFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Start identity review', 'identity-v1-start');
    $entry = identityCaptureEntry($institution, ['version' => 4, 'classification' => 'national']);

    $captured = app(SaveBenchmarkSuccessorDraft::class)->handle(
        $actor, $program, $cycle, [], 1, 'Capture identity', 'identity-v1-capture',
        [['pathway' => 'strands', 'source_entry_id' => (int) $entry->id, 'expected_entry_version' => 4]],
    );

    expect($captured->authoring_version)->toBe('successor-json-v2')
        ->and($captured->version)->toBe(2)
        ->and($captured->predecessor_revision_id)->toBe($started->id)
        ->and($captured->content['unreviewed_education_identities'][0]['pathway'])->toBe('strands')
        ->and($captured->content['unreviewed_education_identities'][0]['source_entry_id'])->toBe((int) $entry->id)
        ->and($captured->content['unreviewed_education_identities'][0]['source_entry_version'])->toBe(4)
        ->and($captured->content['unreviewed_education_identities'][0]['snapshot']['institution_id'])->toBe((int) $institution->id)
        ->and($captured->content['unreviewed_education_identities'][0]['snapshot']['label'])->toBe('Same visible identity')
        ->and($captured->content['unreviewed_education_identities'][0]['snapshot']['classification'])->toBe('national')
        ->and($captured->content['unreviewed_education_identities'][0]['snapshot']['aliases'])->toBe(['Catalog alias'])
        ->and(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(2);
});

test('capture keeps same-name source identities distinct by exact category and entry id', function (): void {
    [$actor, $program, $cycle, $institution] = identityCaptureFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Start distinct identities', 'identity-distinct-start');
    $first = identityCaptureEntry($institution);
    $second = identityCaptureEntry($institution);
    $save = app(SaveBenchmarkSuccessorDraft::class);

    $firstRevision = $save->handle($actor, $program, $cycle, [], 1, 'Capture first identity', 'identity-distinct-one', [
        ['pathway' => 'strands', 'source_entry_id' => (int) $first->id, 'expected_entry_version' => 1],
    ]);
    $revision = $save->handle($actor, $program, $cycle, $firstRevision->content, 2, 'Capture second identity', 'identity-distinct-two', [
        ['pathway' => 'strands', 'source_entry_id' => (int) $second->id, 'expected_entry_version' => 1],
    ]);

    expect($revision->content['unreviewed_education_identities'])->toHaveCount(2)
        ->and(array_column($revision->content['unreviewed_education_identities'], 'source_entry_id'))
        ->toBe([(int) $first->id, (int) $second->id]);
});

test('capture rejects stale, foreign, wrong-category and inactive catalog entries without changing history', function (): void {
    [$actor, $program, $cycle, $institution] = identityCaptureFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Start rejection checks', 'identity-reject-start');
    $stale = identityCaptureEntry($institution, ['version' => 2]);
    $foreignInstitution = Institution::query()->create(['code' => 'IDENTITY-FOREIGN', 'name' => 'Foreign institution']);
    $foreign = identityCaptureEntry($foreignInstitution);
    $wrongCategory = identityCaptureEntry($institution, ['category' => 'previous_courses']);
    $inactive = identityCaptureEntry($institution, ['is_active' => false]);
    $save = app(SaveBenchmarkSuccessorDraft::class);

    foreach ([
        [(int) $stale->id, 1],
        [(int) $foreign->id, 1],
        [(int) $wrongCategory->id, 1],
        [(int) $inactive->id, 1],
    ] as [$entryId, $version]) {
        expect(fn () => $save->handle($actor, $program, $cycle, [], 1, 'Reject invalid identity', 'identity-reject-'.$entryId, [
            ['pathway' => 'strands', 'source_entry_id' => $entryId, 'expected_entry_version' => $version],
        ]))->toThrow(BenchmarkDraftConflict::class);
    }

    expect(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(1)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $started->draft_id)->count())->toBe(1);
});

test('capture retries return the exact receipt after source rename or deactivation', function (): void {
    [$actor, $program, $cycle, $institution] = identityCaptureFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Start replay check', 'identity-replay-start');
    $entry = identityCaptureEntry($institution);
    $save = app(SaveBenchmarkSuccessorDraft::class);
    $pendingSelection = [['pathway' => 'strands', 'source_entry_id' => (int) $entry->id, 'expected_entry_version' => 1]];
    $captured = $save->handle($actor, $program, $cycle, [], 1, 'Capture identity', 'identity-replay-key', $pendingSelection);
    $entry->forceFill(['name' => 'Renamed identity', 'is_active' => false, 'version' => 2])->save();

    $replay = $save->handle($actor, $program, $cycle, [], 1, 'Capture identity', 'identity-replay-key', $pendingSelection);

    expect($replay->id)->toBe($captured->id)
        ->and($replay->content)->toBe($captured->content)
        ->and($replay->content['unreviewed_education_identities'][0]['snapshot']['label'])->toBe('Same visible identity')
        ->and(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(2);
});

test('capture denies unauthorized and freshly revoked actors', function (): void {
    [$actor, $program, $cycle, $institution] = identityCaptureFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Start authorization check', 'identity-auth-start');
    $save = app(SaveBenchmarkSuccessorDraft::class);
    $entry = identityCaptureEntry($institution);
    $pendingSelection = [['pathway' => 'strands', 'source_entry_id' => (int) $entry->id, 'expected_entry_version' => 1]];
    $unauthorized = User::factory()->create();

    expect(fn () => $save->handle($unauthorized, $program, $cycle, [], 1, 'Capture identity', 'identity-unauthorized', $pendingSelection))
        ->toThrow(AuthorizationException::class);
    $actor->syncRoles([]);
    expect(fn () => $save->handle($actor, $program, $cycle, [], 1, 'Capture identity', 'identity-revoked', $pendingSelection))
        ->toThrow(AuthorizationException::class);
    expect(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(1);
});

test('ordinary v2 save preserves captured identities and cannot silently delete them', function (): void {
    [$actor, $program, $cycle, $institution] = identityCaptureFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Start preservation check', 'identity-preserve-start');
    $entry = identityCaptureEntry($institution);
    $captured = app(SaveBenchmarkSuccessorDraft::class)->handle(
        $actor, $program, $cycle, [], 1, 'Capture identity', 'identity-preserve-capture',
        [['pathway' => 'strands', 'source_entry_id' => (int) $entry->id, 'expected_entry_version' => 1]],
    );
    $save = app(SaveBenchmarkSuccessorDraft::class);
    $normal = $captured->content;
    $normal['weights'] = ['gwa' => 0.5];
    $saved = $save->handle($actor, $program, $cycle, $normal, 2, 'Save ordinary values', 'identity-preserve-save');

    expect($saved->content['unreviewed_education_identities'])->toBe($captured->content['unreviewed_education_identities']);
    $deleted = $saved->content;
    unset($deleted['unreviewed_education_identities']);
    expect(fn () => $save->handle($actor, $program, $cycle, $deleted, 3, 'Attempt identity deletion', 'identity-delete-save'))
        ->toThrow(BenchmarkDraftConflict::class);
    expect(AdmissionBenchmarkRevision::query()->where('draft_id', $started->draft_id)->count())->toBe(3)
        ->and(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(3);
});

test('same-version restore preserves captured snapshots while cross-version restore remains blocked', function (): void {
    [$actor, $program, $cycle, $institution] = identityCaptureFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Start history validation', 'identity-history-start');
    $v1Revision = app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, ['weights' => ['gwa' => 0.2]], 1, 'Legacy revision', 'identity-v1-revision');
    $draft = AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id);
    $save = app(SaveBenchmarkSuccessorDraft::class);
    $entry = identityCaptureEntry($institution);
    $v2Revision = $save->handle($actor, $program, $cycle, ['weights' => ['gwa' => 0.2]], 2, 'Capture identity', 'identity-v2-history', [
        ['pathway' => 'strands', 'source_entry_id' => (int) $entry->id, 'expected_entry_version' => 1],
    ]);
    $history = app(BenchmarkSuccessorDraftHistoryQuery::class)->handle($actor, $program, $cycle, $draft->draft_identity);
    $secondEntry = identityCaptureEntry($institution, ['category' => 'previous_courses', 'name' => 'Synthetic previous course']);
    $both = $save->handle($actor, $program, $cycle, $v2Revision->content, 3, 'Capture second identity', 'identity-v2-second', [
        ['pathway' => 'previous_courses', 'source_entry_id' => (int) $secondEntry->id, 'expected_entry_version' => 1],
    ]);
    $entry->forceFill(['name' => 'Renamed synthetic source', 'is_active' => false, 'version' => 2])->save();
    $restore = app(RestoreBenchmarkSuccessorDraftRevision::class);

    expect($history->modelKeys())->toBe([$started->id, $v1Revision->id, $v2Revision->id]);
    expect(fn () => $restore->handle($actor, $program, $cycle, $draft->draft_identity, $v1Revision->revision_identity, 4, 'Reject v1 source', 'identity-restore-v1'))
        ->toThrow(BenchmarkDraftConflict::class);
    $restored = $restore->handle($actor, $program, $cycle, $draft->draft_identity, $v2Revision->revision_identity, 4, 'Restore captured snapshot', 'identity-restore-v2');
    $replay = $restore->handle($actor, $program, $cycle, $draft->draft_identity, $v2Revision->revision_identity, 4, 'Restore captured snapshot', 'identity-restore-v2');
    expect($restored->authoring_version)->toBe('successor-json-v2')
        ->and($restored->content)->toBe($v2Revision->content)
        ->and(array_column($both->fresh()->content['unreviewed_education_identities'], 'source_entry_id'))->toBe([(int) $entry->id, (int) $secondEntry->id])
        ->and(array_column($restored->content['unreviewed_education_identities'], 'source_entry_id'))->toBe([(int) $entry->id])
        ->and($replay->id)->toBe($restored->id)
        ->and(AdmissionBenchmarkDraft::query()->findOrFail($draft->id)->current_version)->toBe(5)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->count())->toBe(5);
});
