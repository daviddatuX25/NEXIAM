<?php

use App\AdmissionEngine\Actions\CompleteBenchmarkEducationRelationships;
use App\AdmissionEngine\Actions\RestoreBenchmarkSuccessorDraftRevision;
use App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft;
use App\AdmissionEngine\Actions\StartBenchmarkSuccessorDraft;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Queries\BenchmarkSuccessorDraftHistoryQuery;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use Database\Seeders\AdmissionBenchmarkSeeder;
use Database\Seeders\EducationCatalogReferenceSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

beforeEach(function (): void {
    $connection = DB::connection();

    if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
        throw new RuntimeException('Successor lifecycle tests require an isolated in-memory SQLite database.');
    }

    if ($connection->transactionLevel() !== 1) {
        throw new RuntimeException('Expected RefreshDatabase to start its test transaction before isolated setup.');
    }

    $connection->rollBack();
    $this->artisan('migrate:fresh');

    if ($connection->transactionLevel() !== 0) {
        throw new RuntimeException('Successor actions must begin with no enclosing test transaction.');
    }
});

function benchmarkSuccessorDraftFixture(): array
{
    seedE2Foundation();
    (new AdmissionBenchmarkSeeder)->run();

    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $program = Program::query()->where('institution_id', $institution->id)->where('code', 'BSIT')->firstOrFail();
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

    return [$actor, $program, $cycle];
}

test('successor start rejects a missing reason', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorDraftFixture();

    expect(fn () => app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, '   ', 'successor-empty-reason'))
        ->toThrow(InvalidArgumentException::class, 'requires a reason');
});

test('direct successor save rejects forged relationship review and leaves the draft unchanged', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorDraftFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Begin review', 'successor-forged-start');
    $forged = ['relationships' => ['strands' => [['entry_id' => -1, 'reviewer_id' => -1, 'state' => 'reviewed']]]];

    expect(fn () => app(SaveBenchmarkSuccessorDraft::class)->handle(
        $actor, $program, $cycle, $forged, 1, '', 'successor-forged-save',
    ))->toThrow(ValidationException::class);
    expect(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(1)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $started->draft_id)->count())->toBe(1);
});

test('direct successor save rejects malformed nested shapes and non-finite values after authorization', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorDraftFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Begin validation review', 'successor-shape-start');
    $payloads = [
        ['weights' => ''],
        ['categories' => ['highly' => ['gwa' => '']]],
        ['weights' => ['gwa' => '']],
        ['weights' => ['gwa' => '1e309']],
        ['categories' => ['highly' => ['gwa' => ['from' => 1, 'reviewer_id' => -1]]]],
        ['weights' => ['reviewer_id' => -1]],
        ['profiles' => [['target' => 0.5, 'reviewed' => true]]],
    ];
    foreach ($payloads as $index => $content) {
        expect(fn () => app(SaveBenchmarkSuccessorDraft::class)->handle(
            $actor, $program, $cycle, $content, 1, '', 'successor-shape-'.$index,
        ))->toThrow(ValidationException::class);
    }
    expect(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(1)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $started->draft_id)->count())->toBe(1);

    $actor->syncRoles([]);
    expect(fn () => app(SaveBenchmarkSuccessorDraft::class)->handle(
        $actor, $program, $cycle, ['weights' => ''], 1, '', 'successor-shape-revoked',
    ))->toThrow(AuthorizationException::class);
});

test('restore rejects integrity-valid unsupported historic content without appending a revision', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorDraftFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Begin historic review', 'successor-unsupported-start');
    $source = app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, ['weights' => ['gwa' => 0]], 1, '', 'successor-unsupported-source');
    $draft = AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id);
    $unsupported = ['relationships' => ['strands' => [['state' => 'reviewed']]]];
    DB::table('admission_benchmark_revisions')->where('id', $source->id)->update([
        'content' => json_encode($unsupported, JSON_THROW_ON_ERROR),
        'content_sha256' => app(BenchmarkSuccessorDraftProtocol::class)->contentDigest($unsupported),
    ]);

    expect(fn () => app(RestoreBenchmarkSuccessorDraftRevision::class)->handle(
        $actor, $program, $cycle, $draft->draft_identity, $source->revision_identity, 2, 'Reject unsupported history', 'successor-unsupported-restore',
    ))->toThrow(ValidationException::class);
    expect(AdmissionBenchmarkDraft::query()->findOrFail($draft->id)->current_version)->toBe(2)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->count())->toBe(2);
});

test('successor start, save, history and restore append immutable revisions with stable retries', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorDraftFixture();
    $initial = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Begin synthetic successor review', 'successor-start-1');
    $startReplay = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Begin synthetic successor review', 'successor-start-1');

    $firstContent = ['categories' => ['highly' => ['gwa' => ['from' => 0.25]]]];
    $first = app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, $firstContent, 1, 'Record draft category', 'successor-save-1');
    $secondContent = ['categories' => ['highly' => ['gwa' => ['from' => 0.5]]]];
    $second = app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, $secondContent, 2, 'Adjust reviewed category', 'successor-save-2');
    $draft = AdmissionBenchmarkDraft::query()->findOrFail($initial->draft_id);
    $history = app(BenchmarkSuccessorDraftHistoryQuery::class)->handle($actor, $program, $cycle, $draft->draft_identity);
    $restored = app(RestoreBenchmarkSuccessorDraftRevision::class)->handle(
        $actor, $program, $cycle, $draft->draft_identity, $first->revision_identity, 3, 'Restore reviewed category', 'successor-restore-1',
    );
    $restoreReplay = app(RestoreBenchmarkSuccessorDraftRevision::class)->handle(
        $actor, $program, $cycle, $draft->draft_identity, $first->revision_identity, 3, 'Restore reviewed category', 'successor-restore-1',
    );

    expect($startReplay->id)->toBe($initial->id)
        ->and($initial->version)->toBe(1)
        ->and($initial->content)->toBe([])
        ->and($history->modelKeys())->toBe([$initial->id, $first->id, $second->id])
        ->and($restored->version)->toBe(4)
        ->and($restored->content)->toBe($firstContent)
        ->and($restored->restored_from_revision_id)->toBe($first->id)
        ->and($restored->predecessor_revision_id)->toBe($second->id)
        ->and($restoreReplay->id)->toBe($restored->id)
        ->and($initial->fresh()->content)->toBe([])
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $initial->draft_id)->count())->toBe(4);
});

test('successor numeric content survives persistence and can be restored', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorDraftFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Begin numeric review', 'successor-numeric-start');
    $draft = AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id);
    $content = ['weights' => ['gwa' => 1.0]];
    $saved = app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, $content, 1, 'Save numeric input', 'successor-numeric-save');
    $reloaded = AdmissionBenchmarkRevision::query()->findOrFail($saved->id);

    $restored = app(RestoreBenchmarkSuccessorDraftRevision::class)->handle(
        $actor, $program, $cycle, $draft->draft_identity, $saved->revision_identity, 2, 'Restore numeric profile', 'successor-numeric-restore',
    );

    expect($reloaded->content['weights']['gwa'])->toBe(1)
        ->and($restored->content['weights']['gwa'])->toBe(1);
});

test('successor history permits view-only access while edits remain forbidden', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorDraftFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Begin read-only review', 'successor-view-start');
    $draft = AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id);
    $actor->syncRoles([]);
    $actor->syncPermissions([CapabilityCatalog::ADMISSION_BENCHMARK_GOVERNANCE_VIEW]);

    expect(app(BenchmarkSuccessorDraftHistoryQuery::class)->handle($actor, $program, $cycle, $draft->draft_identity)->modelKeys())
        ->toBe([$started->id])
        ->and(fn () => app(SaveBenchmarkSuccessorDraft::class)->handle(
            $actor, $program, $cycle, ['weights' => []], 1, 'Attempt view-only edit', 'successor-view-edit',
        ))->toThrow(AuthorizationException::class);
});

test('successor save rejects stale versions and changed payload retries without adding history', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorDraftFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Begin review', 'successor-stale-start');
    $save = app(SaveBenchmarkSuccessorDraft::class);
    $content = ['weights' => ['gwa' => 0.2]];
    $saved = $save->handle($actor, $program, $cycle, $content, 1, 'Save profile', 'successor-stale-save');

    expect($save->handle($actor, $program, $cycle, $content, 1, 'Save profile', 'successor-stale-save')->id)->toBe($saved->id);
    expect(fn () => $save->handle($actor, $program, $cycle, ['weights' => ['gwa' => 0.4]], 1, 'Tampered retry', 'successor-stale-save'))
        ->toThrow(RuntimeException::class);
    expect(fn () => $save->handle($actor, $program, $cycle, $content, 1, 'Stale new command', 'successor-stale-save-2'))
        ->toThrow(BenchmarkDraftConflict::class);

    expect(AdmissionBenchmarkRevision::query()->where('draft_id', $started->draft_id)->count())->toBe(2)
        ->and(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(2);
});
test('successor save replay and history reject a tampered persisted revision', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorDraftFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Begin integrity review', 'successor-tampered-replay-start');
    $draft = AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id);
    $content = ['weights' => ['gwa' => 0.3]];
    $saved = app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, $content, 1, 'Save profile', 'successor-tampered-replay-save');
    DB::table('admission_benchmark_revisions')
        ->where('id', $saved->id)
        ->update(['content' => json_encode(['weights' => ['gwa' => 0.9]])]);

    expect(fn () => app(SaveBenchmarkSuccessorDraft::class)->handle(
        $actor, $program, $cycle, $content, 1, 'Save profile', 'successor-tampered-replay-save',
    ))->toThrow(BenchmarkDraftConflict::class, 'integrity');
    expect(fn () => app(BenchmarkSuccessorDraftHistoryQuery::class)->handle(
        $actor, $program, $cycle, $draft->draft_identity,
    ))->toThrow(BenchmarkDraftConflict::class, 'integrity');

    expect(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(2)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $started->draft_id)->count())->toBe(2);
});

test('successor restore rejects a revision from an unsupported schema without appending history', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorDraftFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Begin schema review', 'successor-schema-start');
    $source = app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, ['categories' => []], 1, '', 'successor-schema-source');
    app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, ['categories' => ['highly' => []]], 2, '', 'successor-schema-current');
    $draft = AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id);

    $otherSchema = ['features' => [['code' => 'SYNTHETIC_OTHER_SCHEMA']]];
    $otherDigest = app(BenchmarkSuccessorDraftProtocol::class)->contentDigest($otherSchema);
    DB::table('admission_benchmark_revisions')->where('id', $source->id)
        ->update(['feature_schema_json' => json_encode($otherSchema, JSON_THROW_ON_ERROR), 'feature_schema_digest' => $otherDigest]);
    expect(app(BenchmarkSuccessorDraftProtocol::class)->contentDigest($source->fresh()->feature_schema_json))->toBe($otherDigest)
        ->and($otherDigest)->not->toBe($draft->feature_schema_digest);

    expect(fn () => app(RestoreBenchmarkSuccessorDraftRevision::class)->handle(
        $actor, $program, $cycle, $draft->draft_identity, $source->revision_identity, 3, 'Reject incompatible revision', 'successor-schema-restore',
    ))->toThrow(BenchmarkDraftConflict::class);
    expect(AdmissionBenchmarkDraft::query()->findOrFail($draft->id)->current_version)->toBe(3)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $draft->id)->count())->toBe(3);
});

test('successor restore replay rejects a tampered restored result', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorDraftFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Begin restore integrity review', 'successor-tampered-restore-start');
    $source = app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, ['weights' => ['gwa' => 0.3]], 1, 'Save source input', 'successor-tampered-restore-source');
    app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, ['weights' => ['gwa' => 0.6]], 2, 'Save current input', 'successor-tampered-restore-current');
    $restore = app(RestoreBenchmarkSuccessorDraftRevision::class);
    $draft = AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id);
    $restored = $restore->handle(
        $actor, $program, $cycle, $draft->draft_identity, $source->revision_identity, 3, 'Restore source profile', 'successor-tampered-restore-result',
    );
    DB::table('admission_benchmark_revisions')
        ->where('id', $restored->id)
        ->update(['content' => json_encode(['weights' => ['gwa' => 0.9]])]);

    expect(fn () => $restore->handle(
        $actor, $program, $cycle, $draft->draft_identity, $source->revision_identity, 3, 'Restore source profile', 'successor-tampered-restore-result',
    ))->toThrow(BenchmarkDraftConflict::class, 'integrity');
    expect(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(4)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $started->draft_id)->count())->toBe(4);
});

test('successor restore rejects tampered sources and legacy roots while history enforces actor scope', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorDraftFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Begin review', 'successor-integrity-start');
    $saved = app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, ['weights' => ['gwa' => 0.3]], 1, 'Save input', 'successor-integrity-save');
    $draft = AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id);
    DB::table('admission_benchmark_revisions')->where('id', $saved->id)->update(['content' => json_encode(['weights' => ['gwa' => 0.9]])]);

    expect(fn () => app(RestoreBenchmarkSuccessorDraftRevision::class)->handle(
        $actor, $program, $cycle, $draft->draft_identity, $saved->revision_identity, 2, 'Reject tampered source', 'successor-integrity-restore',
    ))->toThrow(BenchmarkDraftConflict::class, 'integrity');

    $legacyProgram = Program::query()->where('institution_id', $program->institution_id)->where('code', 'BSEd')->firstOrFail();
    AdmissionBenchmarkDraft::query()->create([
        'institution_id' => $legacyProgram->institution_id, 'program_id' => $legacyProgram->id,
        'academic_cycle_id' => $cycle->id, 'base_benchmark_set_id' => null, 'feature_schema_json' => [],
        'feature_schema_digest' => hash('sha256', '[]'), 'current_version' => 1, 'draft_protocol' => 'legacy',
        'draft_identity' => (string) Str::uuid(),
    ]);
    expect(fn () => app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $legacyProgram, $cycle, ['weights' => []], 1, 'Try mismatched protocol', 'successor-legacy-protocol'))
        ->toThrow(RuntimeException::class);

    $unauthorized = User::factory()->create();
    expect(fn () => app(BenchmarkSuccessorDraftHistoryQuery::class)->handle($unauthorized, $program, $cycle, $draft->draft_identity))
        ->toThrow(AuthorizationException::class);
});

test('successor actions deny unauthorized and freshly revoked editors', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorDraftFixture();
    $unauthorized = User::factory()->create();
    expect(fn () => app(StartBenchmarkSuccessorDraft::class)->handle($unauthorized, $program, $cycle, 'Unauthorized start', 'successor-unauthorized-start'))
        ->toThrow(AuthorizationException::class);

    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Authorized start', 'successor-revoked-start');
    $saved = app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, ['weights' => []], 1, 'Authorized save', 'successor-revoked-save');
    $actor->syncRoles([]);
    expect(fn () => app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, ['weights' => []], 1, 'Authorized save', 'successor-revoked-save'))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, ['weights' => []], 2, 'Revoked save', 'successor-revoked-save-new'))
        ->toThrow(AuthorizationException::class);
    expect(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(2);
});

function benchmarkSuccessorCompletionFixture(): array
{
    $fixture = benchmarkSuccessorDraftFixture();
    $oldOptIn = getenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED');
    try {
        putenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED=true');
        (new EducationCatalogReferenceSeeder)->run();
    } finally {
        $oldOptIn === false ? putenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED') : putenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED='.$oldOptIn);
    }

    return $fixture;
}

test('research-default saves reject noncanonical initial content and unrelated later changes atomically', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorDraftFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Start narrow default boundary', 'default-boundary-start');
    $canonical = app(UnreviewedCmiDefaults::class)->forProgram((string) $program->code);
    $mutated = $canonical;
    [$mutated['weights']['gwa'], $mutated['weights']['LOGIC']] = [$canonical['weights']['LOGIC'], $canonical['weights']['gwa']];
    $save = app(SaveBenchmarkSuccessorDraft::class);
    $operationsBefore = DB::table('operations')->count();
    $auditsBefore = DB::table('audit_events')->count();

    expect(fn () => $save->handleResearchDefaults($actor, $program, $cycle, $mutated, 1, 'Alter initial weights', 'default-boundary-initial'))
        ->toThrow(BenchmarkDraftConflict::class)
        ->and(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(1)
        ->and(DB::table('operations')->count())->toBe($operationsBefore)
        ->and(DB::table('audit_events')->count())->toBe($auditsBefore);

    $saved = $save->handleResearchDefaults($actor, $program, $cycle, $canonical, 1, 'Canonical initial source', 'default-boundary-canonical');
    $operationsBefore = DB::table('operations')->count();
    $auditsBefore = DB::table('audit_events')->count();
    expect(fn () => $save->handleResearchDefaults($actor, $program, $cycle, $mutated, 2, 'Alter later weights', 'default-boundary-later'))
        ->toThrow(BenchmarkDraftConflict::class)
        ->and(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(2)
        ->and(AdmissionBenchmarkRevision::query()->findOrFail($saved->id)->content)->toBe($saved->content)
        ->and(DB::table('operations')->count())->toBe($operationsBefore)
        ->and(DB::table('audit_events')->count())->toBe($auditsBefore);
});

test('new education relationships require an exact current catalog pin and replay before catalog freshness', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorCompletionFixture();
    $started = app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Start pinned relationship test', 'relationship-pin-start');
    $content = app(UnreviewedCmiDefaults::class)->forProgram((string) $program->code);
    $selectedRow = null;
    $entry = null;
    foreach ($content['education_relationship_proposals'] as $proposal) {
        $crosswalk = DB::table('education_catalog_source_crosswalks')
            ->where('institution_id', $program->institution_id)
            ->where('source_namespace', $proposal['source_namespace'])
            ->where('source_key', $proposal['source_key'])
            ->first();
        if ($crosswalk === null) {
            continue;
        }
        $entry = EducationCatalogEntry::query()->findOrFail($crosswalk->education_catalog_entry_id);
        $entry->forceFill(['is_active' => true])->save();
        $selectedRow = $proposal;
        break;
    }
    if ($selectedRow === null || $entry === null) {
        throw new RuntimeException('The relationship-pin test requires one active exact default source.');
    }
    $content['education_relationship_proposals'] = [$selectedRow];
    $pin = [
        'pathway' => $selectedRow['pathway'],
        'source_entry_id' => (int) $entry->id,
        'expected_entry_version' => (int) $entry->version,
        'source_namespace' => $selectedRow['source_namespace'],
        'source_key' => $selectedRow['source_key'],
    ];
    $save = app(SaveBenchmarkSuccessorDraft::class);
    $operationsBefore = DB::table('operations')->count();
    $auditsBefore = DB::table('audit_events')->count();

    $foreignInstitution = Institution::query()->create(['code' => 'REL-PIN-FOREIGN', 'name' => 'Foreign relationship institution']);
    $foreignEntry = EducationCatalogEntry::query()->create([
        'institution_id' => $foreignInstitution->id,
        'category' => $selectedRow['pathway'] === 'new' ? 'strands' : 'previous_courses',
        'name' => 'Foreign copy of the selected source',
        'aliases' => [],
        'classification' => 'unreviewed',
        'qualification_level' => $selectedRow['pathway'] === 'transferee' ? 'bachelor' : null,
        'is_active' => true,
        'version' => (int) $pin['expected_entry_version'],
    ]);
    DB::table('education_catalog_source_crosswalks')->insert([
        'institution_id' => $foreignInstitution->id,
        'education_catalog_entry_id' => $foreignEntry->id,
        'source_namespace' => $selectedRow['source_namespace'],
        'source_key' => $selectedRow['source_key'],
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    expect(fn () => $save->handle(
        $actor, $program, $cycle, $content, 1, 'Add relationship', 'relationship-pin-foreign', [], [],
        [[...$pin, 'source_entry_id' => (int) $foreignEntry->id]],
    ))->toThrow(BenchmarkDraftConflict::class);
    expect(fn () => $save->handle(
        $actor, $program, $cycle, $content, 1, 'Add relationship', 'relationship-pin-tuple', [], [],
        [[...$pin, 'source_key' => 'not-the-proposed-key']],
    ))->toThrow(BenchmarkDraftConflict::class, 'match a proposed relationship');
    expect(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(1)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $started->draft_id)->count())->toBe(1)
        ->and(DB::table('operations')->count())->toBe($operationsBefore)
        ->and(DB::table('audit_events')->count())->toBe($auditsBefore);

    expect(fn () => $save->handle($actor, $program, $cycle, $content, 1, 'Add relationship', 'relationship-pin-missing'))
        ->toThrow(BenchmarkDraftConflict::class, 'requires a current catalog selection')
        ->and(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(1)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $started->draft_id)->count())->toBe(1)
        ->and(DB::table('operations')->count())->toBe($operationsBefore)
        ->and(DB::table('audit_events')->count())->toBe($auditsBefore);

    $originalName = $entry->name;
    $originalCategory = $entry->category;
    $originalVersion = (int) $entry->version;
    $entry->forceFill([
        'name' => 'Renamed and reclassified source',
        'category' => $originalCategory === 'strands' ? 'previous_courses' : 'strands',
        'is_active' => false,
        'version' => $originalVersion + 1,
    ])->save();
    expect(fn () => $save->handle($actor, $program, $cycle, $content, 1, 'Add relationship', 'relationship-pin-stale', [], [], [$pin]))
        ->toThrow(BenchmarkDraftConflict::class, 'selected education source changed')
        ->and(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(1)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $started->draft_id)->count())->toBe(1)
        ->and(DB::table('operations')->count())->toBe($operationsBefore)
        ->and(DB::table('audit_events')->count())->toBe($auditsBefore);
    $entry->forceFill([
        'name' => $originalName,
        'category' => $originalCategory,
        'is_active' => true,
        'version' => $originalVersion,
    ])->save();
    $saved = $save->handle($actor, $program, $cycle, $content, 1, 'Add relationship', 'relationship-pin-replay', [], [], [$pin]);
    $entry->forceFill([
        'name' => 'Renamed and inactive source',
        'category' => $originalCategory === 'strands' ? 'previous_courses' : 'strands',
        'is_active' => false,
        'version' => $originalVersion + 1,
    ])->save();
    $replay = $save->handle($actor, $program, $cycle, $content, 1, 'Add relationship', 'relationship-pin-replay', [], [], [$pin]);

    expect($replay->id)->toBe($saved->id)
        ->and($replay->content)->toBe($saved->content)
        ->and(AdmissionBenchmarkDraft::query()->findOrFail($started->draft_id)->current_version)->toBe(2)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $started->draft_id)->count())->toBe(2)
        ->and(fn () => $save->handle(
            $actor,
            $program,
            $cycle,
            $content,
            1,
            'Add relationship',
            'relationship-pin-replay',
            [],
            [],
            [[...$pin, 'expected_entry_version' => (int) $pin['expected_entry_version'] + 1]],
        ))->toThrow(RuntimeException::class);
});
test('additive education completion preserves staff edits and retries the original saved revision after later edits', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorCompletionFixture();
    app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Begin additive completion review', 'completion-start');
    $content = app(UnreviewedCmiDefaults::class)->forProgram('BSIT');
    $defaults = app(SaveBenchmarkSuccessorDraft::class)->handleResearchDefaults(
        $actor, $program, $cycle, $content, 1, 'Seed explicit unreviewed research defaults', 'completion-defaults',
    );
    $content = $defaults->content;
    $content['education_relationship_proposals'] = array_values(array_filter(
        $content['education_relationship_proposals'],
        fn (array $row): bool => $row['source_key'] !== 'legacy-strand-stem',
    ));
    $content['education_relationship_proposals'][0]['category'] = 'less';
    $content['education_relationship_proposals'][0]['rationale'] = 'Staff judgment retained during additive completion.';
    $source = app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, $content, 2, 'Save staff-owned source', 'completion-source');
    $completion = app(CompleteBenchmarkEducationRelationships::class);
    $preview = $completion->preview($actor, $program, $cycle);
    expect($source->fresh()->content)->toBe($source->content)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $source->draft_id)->count())->toBe(3);

    $complete = fn (string $key) => $completion->handle(
        $actor, $program, $cycle, $preview['source_revision_identity'], $preview['source_content_sha256'],
        $preview['expected_version'], $preview['proposed_content_sha256'], $key,
    );
    $saved = $complete('completion-apply');
    expect(array_diff_key($saved->content, ['education_relationship_proposals' => true]))->toBe(
        array_diff_key($source->content, ['education_relationship_proposals' => true]),
    )->and(collect($saved->content['education_relationship_proposals'])->firstWhere(
        'source_key', $source->content['education_relationship_proposals'][0]['source_key'],
    ))->toBe($source->content['education_relationship_proposals'][0])
        ->and(collect($saved->content['education_relationship_proposals'])->where('source_key', 'legacy-strand-stem')->sole()['category'])->not->toBeNull();

    $laterContent = $saved->content;
    $laterContent['draft_proposal']['rationale'] .= ' Later independent staff edit.';
    $later = app(SaveBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, $laterContent, 4, 'Save later staff edit', 'completion-later');
    expect($complete('completion-apply')->id)->toBe($saved->id)
        ->and($later->fresh()->content)->toBe($laterContent)
        ->and(AdmissionBenchmarkRevision::query()->where('draft_id', $source->draft_id)->count())->toBe(5);
    expect(fn () => $complete('completion-new-stale'))->toThrow(BenchmarkDraftConflict::class, 'newer');
    expect($source->fresh()->content)->toBe($source->content);
});

test('education completion binds both reviewed hashes and freshly denies revoked editors without a write', function (): void {
    [$actor, $program, $cycle] = benchmarkSuccessorCompletionFixture();
    app(StartBenchmarkSuccessorDraft::class)->handle($actor, $program, $cycle, 'Begin hash review', 'completion-hash-start');
    $content = app(UnreviewedCmiDefaults::class)->forProgram('BSIT');
    $source = app(SaveBenchmarkSuccessorDraft::class)->handleResearchDefaults(
        $actor, $program, $cycle, $content, 1, 'Seed explicit unreviewed research defaults', 'completion-hash-source',
    );
    $completion = app(CompleteBenchmarkEducationRelationships::class);
    $preview = $completion->preview($actor, $program, $cycle);
    expect(fn () => $completion->handle(
        $actor, $program, $cycle, $source->revision_identity, str_repeat('0', 64), 2,
        $preview['proposed_content_sha256'], 'completion-bad-source',
    ))->toThrow(BenchmarkDraftConflict::class);
    expect(fn () => $completion->handle(
        $actor, $program, $cycle, $source->revision_identity, $source->content_sha256, 2,
        str_repeat('0', 64), 'completion-bad-proposal',
    ))->toThrow(BenchmarkDraftConflict::class);
    $actor->syncRoles([]);
    expect(fn () => $completion->preview($actor, $program, $cycle))->toThrow(AuthorizationException::class);
    expect(fn () => $completion->handle(
        $actor, $program, $cycle, $source->revision_identity, $source->content_sha256, 2,
        $preview['proposed_content_sha256'], 'completion-revoked',
    ))->toThrow(AuthorizationException::class);
    expect(AdmissionBenchmarkRevision::query()->where('draft_id', $source->draft_id)->count())->toBe(2)
        ->and($source->fresh()->content)->toBe($source->content);
});
test('batch education completion refuses to run without explicit target opt-in', function (): void {
    $previous = getenv('NEXIAM_CMI_RELATIONSHIP_COMPLETION');
    putenv('NEXIAM_CMI_RELATIONSHIP_COMPLETION');

    try {
        $this->artisan('benchmarks:complete-education-set', ['--actor' => '1'])
            ->expectsOutputToContain('NEXIAM_CMI_RELATIONSHIP_COMPLETION=1')
            ->assertExitCode(1);
        expect(AdmissionBenchmarkDraft::query()->count())->toBe(0);
    } finally {
        $previous === false
            ? putenv('NEXIAM_CMI_RELATIONSHIP_COMPLETION')
            : putenv('NEXIAM_CMI_RELATIONSHIP_COMPLETION='.$previous);
    }
});
