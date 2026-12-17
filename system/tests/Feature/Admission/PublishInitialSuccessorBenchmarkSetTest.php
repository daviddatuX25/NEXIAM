<?php

use App\AdmissionEngine\Actions\ActivateAdmissionBenchmarkSet;
use App\AdmissionEngine\Actions\BenchmarkExecutionContext;
use App\AdmissionEngine\Actions\PublishInitialSuccessorBenchmarkSet;
use App\AdmissionEngine\Actions\SaveBenchmarkSuccessorDraft;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftContent;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\BenchmarkSuccessorSourceFingerprint;
use App\AdmissionEngine\Support\CmiBenchmarkContext;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use Database\Seeders\AdmissionBenchmarkSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

it('computes successor content identity from the complete versioned cycle manifest', function (): void {
    $manifest = [
        'programs' => [
            '27' => [
                'excluded_relationships' => ['current-sshs-academic', 'current-sshs-techpro'],
                'content_sha256' => str_repeat('a', 64),
                'version' => 3,
                'source_sha256' => str_repeat('c', 64),
                'revision_identity' => 'd4f2047e-4103-5a6f-a001-000000000001',
                'draft_identity' => 'd4f2047e-4103-5a6f-a001-000000000002',
            ],
        ],
        'academic_cycle_id' => 12,
        'institution_id' => 5,
        'predecessor_id' => null,
        'protocol' => 'successor-cmi-v1',
    ];
    $set = new AdmissionBenchmarkSet(['publication_manifest_json' => $manifest]);
    $canonical = [
        'academic_cycle_id' => 12,
        'institution_id' => 5,
        'predecessor_id' => null,
        'programs' => [
            '27' => [
                'content_sha256' => str_repeat('a', 64),
                'draft_identity' => 'd4f2047e-4103-5a6f-a001-000000000002',
                'excluded_relationships' => ['current-sshs-academic', 'current-sshs-techpro'],
                'revision_identity' => 'd4f2047e-4103-5a6f-a001-000000000001',
                'source_sha256' => str_repeat('c', 64),
                'version' => 3,
            ],
        ],
        'protocol' => 'successor-cmi-v1',
    ];
    $canonical['programs'] = (object) $canonical['programs'];

    expect($set->computedContentDigest())->toBe(hash('sha256', json_encode($canonical, JSON_THROW_ON_ERROR)));

    $manifest['academic_cycle_id'] = 13;
    $set->forceFill(['publication_manifest_json' => $manifest]);
    expect($set->computedContentDigest())->not->toBe(hash('sha256', json_encode($canonical, JSON_THROW_ON_ERROR)));
});

it('denies initial successor publication without current staff authority and writes no receipt', function (): void {
    seedE2Foundation();
    (new AdmissionBenchmarkSeeder)->run();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $programs = Program::query()->where('institution_id', $institution->id)->where('is_admission_offered', true)->orderBy('id')->get();
    expect($programs)->toHaveCount(13);

    $pins = [];
    foreach ($programs as $index => $program) {
        $sequence = str_pad((string) ($index + 1), 12, '0', STR_PAD_LEFT);
        $pins[(int) $program->id] = [
            'revision_identity' => 'd4f2047e-4103-5a6f-a001-'.$sequence,
            'content_sha256' => str_repeat('a', 64),
            'source_sha256' => str_repeat('c', 64),
        ];
    }
    $actor = User::factory()->create();
    $setCount = AdmissionBenchmarkSet::query()->count();
    $operationCount = DB::table('operations')->count();
    $auditCount = DB::table('audit_events')->where('event_type', 'admission_benchmark.successor.published')->count();

    expect(fn () => app(PublishInitialSuccessorBenchmarkSet::class)->handle(
        $actor,
        $cycle,
        $pins,
        null,
        'Denied test publication',
        'denied-successor-publish',
    ))->toThrow(AuthorizationException::class);

    expect(AdmissionBenchmarkSet::query()->count())->toBe($setCount)
        ->and(DB::table('operations')->count())->toBe($operationCount)
        ->and(DB::table('audit_events')->where('event_type', 'admission_benchmark.successor.published')->count())->toBe($auditCount);
});

it('publishes all reviewed program heads atomically and replays the exact initial receipt', function (): void {
    $connection = DB::connection();
    if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:' || $connection->transactionLevel() !== 1) {
        throw new RuntimeException('Publisher test requires the isolated SQLite test transaction.');
    }
    $connection->rollBack();
    DB::purge('sqlite');
    $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
    DB::transaction(fn () => seedE2Foundation());
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $codes = ['BSEd', 'BSEd-Eng', 'BSEd-Math', 'BEEd', 'BPEd', 'BSBA', 'BSEntrep', 'BPA', 'BSIT', 'BSMath', 'BA-EL', 'BA-Psych', 'BASS'];
    $programs = Program::query()->where('institution_id', $institution->id)->whereIn('code', $codes)->orderBy('id')->get()->keyBy('id');
    expect($programs)->toHaveCount(13);
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    $publisherPermissions = [
        CapabilityCatalog::ADMISSION_BENCHMARK_PUBLISH,
        CapabilityCatalog::ADMISSION_BENCHMARK_ACTIVATE,
        CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT,
        ...CapabilityCatalog::legacyTestAdministratorCapabilities(),
    ];
    foreach (array_unique($publisherPermissions) as $permission) {
        $actor->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }
    $protocol = app(BenchmarkSuccessorDraftProtocol::class);
    $metrics = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];
    $sourceKeys = [];
    for ($rowIndex = 1; $rowIndex <= 564; $rowIndex++) {
        $sourceKeys[] = ['publisher-test-source', sprintf('included-%03d', $rowIndex)];
    }
    foreach (['current-sshs-academic', 'current-sshs-techpro', 'legacy-tvl-ict-css-nc2'] as $sourceKey) {
        $sourceKeys[] = ['application-suggestions.json#shs', $sourceKey];
    }
    DB::transaction(function () use ($sourceKeys, $institution): void {
        foreach ($sourceKeys as [$namespace, $sourceKey]) {
            if (DB::table('education_catalog_source_crosswalks')->where('institution_id', $institution->id)
                ->where('source_namespace', $namespace)->where('source_key', $sourceKey)->exists()) {
                continue;
            }
            $entry = EducationCatalogEntry::query()->create([
                'institution_id' => $institution->id,
                'category' => 'strands',
                'name' => 'Publisher source '.$namespace.' '.$sourceKey,
                'classification' => null,
                'aliases' => [],
                'is_active' => false,
                'version' => 1,
            ]);
            DB::table('education_catalog_source_crosswalks')->insert([
                'institution_id' => $institution->id,
                'education_catalog_entry_id' => $entry->id,
                'source_namespace' => $namespace,
                'source_key' => $sourceKey,
                'source_category' => 'strand',
                'source_version' => 'fixture-v1',
                'source_status' => 'current',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    });
    $sourceFingerprint = app(BenchmarkSuccessorSourceFingerprint::class);
    $pins = [];

    foreach ($programs as $index => $program) {
        $draftIdentity = sprintf('d4f2047e-4103-5a6f-a001-%012d', $index + 1);
        $revisionIdentity = sprintf('d4f2047e-4103-5a6f-a002-%012d', $index + 1);
        $excluded = $program->code === 'BSIT'
            ? ['current-sshs-academic', 'current-sshs-techpro', 'legacy-tvl-ict-css-nc2']
            : ['current-sshs-academic', 'current-sshs-techpro'];
        $content = [
            'draft_proposal' => [
                'identity' => 'publisher-test-'.$program->code,
                'version' => 1,
                'status' => 'unreviewed',
                'program_code' => $program->code,
                'sources' => [['url' => 'https://example.test/source', 'title' => 'Fixture source']],
                'assumptions' => ['Deterministic software fixture only.'],
                'rationale' => 'A complete deterministic publisher test package.',
            ],
            'categories' => [],
            'weights' => array_fill_keys([...$metrics, 'education_fit'], 0.125),
            'education_relationship_proposals' => [],
            'profiles' => [],
        ];
        foreach (['highly', 'good', 'less', 'not'] as $categoryIndex => $category) {
            foreach ($metrics as $metric) {
                $content['categories'][$category][$metric] = ['from' => $categoryIndex, 'to' => $categoryIndex + 1];
            }
        }
        for ($profileIndex = 1; $profileIndex <= 12; $profileIndex++) {
            $profileIdentity = sprintf('e4f2047e-4103-5a6f-a001-%012d', ($index * 12) + $profileIndex);
            $content['profiles'][$profileIdentity] = ['values' => array_fill_keys($metrics, (float) $profileIndex), 'target_y' => 0.5];
        }
        for ($rowIndex = 1; $rowIndex <= 564; $rowIndex++) {
            $content['education_relationship_proposals'][] = [
                'pathway' => 'new',
                'source_namespace' => 'publisher-test-source',
                'source_key' => sprintf('included-%03d', $rowIndex),
                'category' => 'good',
                'status' => 'unreviewed',
                'rationale' => 'Reviewed exact relationship fixture.',
                'sources' => [],
                'assumptions' => ['Fixture only.'],
            ];
        }
        foreach ($excluded as $sourceKey) {
            $content['education_relationship_proposals'][] = [
                'pathway' => 'new',
                'source_namespace' => 'application-suggestions.json#shs',
                'source_key' => $sourceKey,
                'category' => $sourceKey === 'legacy-tvl-ict-css-nc2' ? 'good' : 'not',
                'status' => 'unreviewed',
                'rationale' => 'Proposed category preserved but explicitly excluded from active use.',
                'sources' => [],
                'assumptions' => ['Not approved for this initial publication.'],
            ];
        }
        $content = $protocol->persistedContent($content);
        $schemaDigest = $protocol->contentDigest([]);
        $draft = AdmissionBenchmarkDraft::query()->create([
            'institution_id' => $institution->id,
            'program_id' => $program->id,
            'academic_cycle_id' => $cycle->id,
            'base_benchmark_set_id' => null,
            'feature_schema_json' => [],
            'feature_schema_digest' => $schemaDigest,
            'target_definition_identity' => BenchmarkSuccessorDraftProtocol::TARGET_DEFINITION_IDENTITY,
            'current_version' => 1,
            'draft_protocol' => 'incomplete_successor',
            'draft_identity' => $draftIdentity,
        ]);
        $revision = AdmissionBenchmarkRevision::query()->create([
            'revision_identity' => $revisionIdentity,
            'draft_id' => $draft->id,
            'version' => 1,
            'actor_id' => $actor->id,
            'old_content' => null,
            'content' => $content,
            'feature_schema_json' => [],
            'base_benchmark_set_id' => null,
            'feature_schema_digest' => $schemaDigest,
            'target_definition_identity' => BenchmarkSuccessorDraftProtocol::TARGET_DEFINITION_IDENTITY,
            'authoring_version' => 'successor-json-v6',
            'digest_version' => 'canonical-json-sha256-v1',
            'content_sha256' => $protocol->contentDigest($content),
            'predecessor_sha256' => null,
            'reason' => 'Initial deterministic revision fixture.',
            'predecessor_revision_id' => null,
            'command_receipt' => 'publisher-test-'.$program->id,
        ]);
        $pins[(int) $program->id] = [
            'revision_identity' => $revision->revision_identity,
            'content_sha256' => $revision->content_sha256,
            'source_sha256' => $sourceFingerprint->digest(
                (int) $institution->id,
                $revision->content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS],
            ),
        ];
    }

    $action = app(PublishInitialSuccessorBenchmarkSet::class);
    $crosswalk = DB::table('education_catalog_source_crosswalks')
        ->where('institution_id', $institution->id)
        ->where('source_namespace', 'publisher-test-source')
        ->where('source_key', 'included-001')->firstOrFail();
    $setCountBeforeRejectedSource = AdmissionBenchmarkSet::query()->count();
    $auditCountBeforeRejectedSource = DB::table('audit_events')->where('event_type', 'admission_benchmark.successor.published')->count();
    $operationCountBeforeRejectedSource = DB::table('operations')->count();
    DB::table('education_catalog_source_crosswalks')->where('id', $crosswalk->id)->update(['source_version' => 'changed-after-review']);
    expect(fn () => $action->handle($actor, $cycle, $pins, null, 'Initial approved test package.', 'publisher-initial-success'))
        ->toThrow(BenchmarkDraftConflict::class, 'source fingerprint changed');
    DB::table('education_catalog_source_crosswalks')->where('id', $crosswalk->id)->update(['source_version' => 'fixture-v1']);

    $foreignInstitution = Institution::query()->create(['code' => 'PUBLISHER-FOREIGN', 'name' => 'Publisher foreign fixture']);
    $foreignEntry = EducationCatalogEntry::query()->create([
        'institution_id' => $foreignInstitution->id,
        'category' => 'strands',
        'name' => 'Foreign publisher source identity',
        'aliases' => [],
        'is_active' => false,
        'version' => 1,
    ]);
    DB::table('education_catalog_source_crosswalks')->where('id', $crosswalk->id)->delete();
    DB::table('education_catalog_source_crosswalks')->insert([
        'institution_id' => $foreignInstitution->id,
        'education_catalog_entry_id' => $foreignEntry->id,
        'source_namespace' => 'publisher-test-source',
        'source_key' => 'included-001',
        'source_category' => 'strand',
        'source_version' => 'fixture-v1',
        'source_status' => 'current',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    expect(fn () => $action->handle($actor, $cycle, $pins, null, 'Initial approved test package.', 'publisher-initial-success'))
        ->toThrow(BenchmarkDraftConflict::class, 'missing or ambiguous');
    DB::table('education_catalog_source_crosswalks')->where('institution_id', $foreignInstitution->id)
        ->where('source_namespace', 'publisher-test-source')->where('source_key', 'included-001')->delete();
    DB::table('education_catalog_source_crosswalks')->insert([
        'institution_id' => $institution->id,
        'education_catalog_entry_id' => $crosswalk->education_catalog_entry_id,
        'source_namespace' => 'publisher-test-source',
        'source_key' => 'included-001',
        'source_category' => $crosswalk->source_category,
        'source_version' => 'fixture-v1',
        'source_status' => $crosswalk->source_status,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    expect(AdmissionBenchmarkSet::query()->count())->toBe($setCountBeforeRejectedSource)
        ->and(DB::table('operations')->count())->toBe($operationCountBeforeRejectedSource)
        ->and(DB::table('audit_events')->where('event_type', 'admission_benchmark.successor.published')->count())->toBe($auditCountBeforeRejectedSource);
    $set = $action->handle($actor, $cycle, $pins, null, 'Initial approved test package.', 'publisher-initial-success');
    expect($set->status)->toBe('published')
        ->and($set->predecessor_id)->toBeNull()
        ->and($set->publication_manifest_json['protocol'])->toBe('successor-cmi-v1')
        ->and($set->publication_manifest_json['academic_cycle_id'])->toBe($cycle->id)
        ->and($set->publication_manifest_json['institution_id'])->toBe($institution->id)
        ->and($set->publication_manifest_json['predecessor_id'])->toBeNull()
        ->and(array_keys($set->publication_manifest_json['programs']))->toHaveCount(13);

    $publishedRelationships = 0;
    foreach ($set->publication_manifest_json['programs'] as $programId => $pin) {
        $revision = AdmissionBenchmarkRevision::query()->where('revision_identity', $pin['revision_identity'])->firstOrFail();
        $excluded = $pin['excluded_relationships'];
        $publishedRelationships += count(array_filter(
            $revision->content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS],
            static fn (array $proposal): bool => ! in_array($proposal['source_key'], $excluded, true),
        ));
        expect($revision->version)->toBe(1);
    }
    expect($publishedRelationships)->toBe(7332);
    $replay = $action->handle($actor, $cycle, $pins, null, 'Initial approved test package.', 'publisher-initial-success');
    expect($replay->id)->toBe($set->id)
        ->and(AdmissionBenchmarkSet::query()->where('publication_manifest_json->protocol', 'successor-cmi-v1')->count())->toBe(1)
        ->and(AdmissionBenchmarkActivation::query()->where('academic_cycle_id', $cycle->id)->count())->toBe(0)
        ->and(DB::table('audit_events')->where('event_type', 'admission_benchmark.successor.published')->count())->toBe(1);

    $activationAction = app(ActivateAdmissionBenchmarkSet::class);
    $activation = $activationAction->handle(
        $cycle, $set, BenchmarkExecutionContext::human($actor), null, (string) $set->content_sha256, 'publisher-initial-activation',
    );
    $attempt = new AdmissionAttempt;
    $attempt->forceFill(['institution_id' => $institution->id, 'academic_cycle_id' => $cycle->id]);
    $activeContext = app(CmiBenchmarkContext::class)->forAttempt($attempt);
    expect($activeContext['is_published_successor'] ?? false)->toBeTrue()
        ->and($activeContext['complete'] ?? false)->toBeTrue()
        ->and($activeContext['baseline_sources'] ?? [])->toHaveCount(13);
    $pinnedRevision = AdmissionBenchmarkRevision::query()->where('revision_identity', $activeContext['baseline_sources'][0]['revision_identity'])->firstOrFail();
    $originalDigest = $pinnedRevision->content_sha256;
    DB::table('admission_benchmark_revisions')->where('id', $pinnedRevision->id)->update(['content_sha256' => str_repeat('f', 64)]);
    expect(app(CmiBenchmarkContext::class)->forAttempt($attempt))->toBeNull();
    DB::table('admission_benchmark_revisions')->where('id', $pinnedRevision->id)->update(['content_sha256' => $originalDigest]);
    $replayAfterActivation = $action->handle($actor, $cycle, $pins, null, 'Initial approved test package.', 'publisher-initial-success');
    expect($replayAfterActivation->id)->toBe($set->id);
    $changedProgramId = (int) array_key_first($set->publication_manifest_json['programs']);
    $basePin = $set->publication_manifest_json['programs'][(string) $changedProgramId];
    $baseRevision = AdmissionBenchmarkRevision::query()->where('revision_identity', $basePin['revision_identity'])->firstOrFail();
    $draft = AdmissionBenchmarkDraft::query()->whereKey($baseRevision->draft_id)->firstOrFail();
    $futureContent = $baseRevision->content;
    $removedIncludedRelationship = false;
    foreach ($futureContent[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] as $proposalIndex => $proposal) {
        if (($proposal['source_namespace'] ?? null) === 'publisher-test-source'
            && ($proposal['source_key'] ?? null) === 'included-001') {
            array_splice($futureContent[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS], $proposalIndex, 1);
            $removedIncludedRelationship = true;
            break;
        }
    }
    expect($removedIncludedRelationship)->toBeTrue();
    $program = $programs->get($changedProgramId);
    $futureRevision = app(SaveBenchmarkSuccessorDraft::class)->handle(
        $actor,
        $program,
        $cycle,
        $futureContent,
        1,
        'Remove one previously included relationship.',
        'publisher-test-future-save',
    );
    $future = $action->handle($actor, $cycle, [
        $changedProgramId => [
            'revision_identity' => $futureRevision->revision_identity,
            'content_sha256' => $futureRevision->content_sha256,
            'source_sha256' => $sourceFingerprint->digest(
                (int) $institution->id,
                $futureRevision->content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS],
            ),
        ],
    ], $activation->id, 'Publish one successor program edit.', 'publisher-future-success');
    $futurePin = $future->publication_manifest_json['programs'][(string) $changedProgramId];
    expect($future->predecessor_id)->toBe($set->id)
        ->and($future->publication_manifest_json['programs'])->toHaveCount(13)
        ->and($futurePin['revision_identity'])->toBe($futureRevision->revision_identity)
        ->and($futurePin['excluded_relationships'])->toEqual($basePin['excluded_relationships'])
        ->and($futureRevision->version)->toBe(2)
        ->and(count($futureRevision->content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS]) - count($futurePin['excluded_relationships']))->toBe(563);
    foreach ($set->publication_manifest_json['programs'] as $programId => $pinnedHead) {
        if ((int) $programId !== $changedProgramId) {
            expect($future->publication_manifest_json['programs'][$programId])->toEqual($pinnedHead);
        }
    }
    $activatedFuture = $activationAction->handle(
        $cycle, $future, BenchmarkExecutionContext::human($actor), $activation->id, (string) $future->content_sha256, 'publisher-future-activation',
    );
    expect($activatedFuture->benchmark_set_id)->toBe($future->id)
        ->and(AdmissionBenchmarkActivation::query()->where('academic_cycle_id', $cycle->id)->whereNull('superseded_at')->value('benchmark_set_id'))->toBe($future->id);
});

it('rejects an existing legacy published set without changing its history', function (): void {
    seedE2Foundation();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $codes = ['BSEd', 'BSEd-Eng', 'BSEd-Math', 'BEEd', 'BPEd', 'BSBA', 'BSEntrep', 'BPA', 'BSIT', 'BSMath', 'BA-EL', 'BA-Psych', 'BASS'];
    $programs = Program::query()->where('institution_id', $institution->id)->whereIn('code', $codes)->orderBy('id')->get();
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $actor->syncRoles([]);
    $actor->syncPermissions([]);
    $permissions = [CapabilityCatalog::ADMISSION_BENCHMARK_PUBLISH, ...CapabilityCatalog::legacyTestAdministratorCapabilities()];
    foreach (array_unique($permissions) as $permission) {
        $actor->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }
    $pins = [];
    foreach ($programs as $index => $program) {
        $pins[(int) $program->id] = [
            'revision_identity' => sprintf('d4f2047e-4103-5a6f-a001-%012d', $index + 1),
            'content_sha256' => str_repeat('a', 64),
            'source_sha256' => str_repeat('c', 64),
        ];
    }
    AdmissionBenchmarkSet::query()->create([
        'institution_id' => $institution->id,
        'version' => (int) AdmissionBenchmarkSet::query()->where('institution_id', $institution->id)->max('version') + 1,
        'status' => 'published',
        'name' => 'Pre-existing legacy publication',
        'change_reason' => 'Immutable conflict fixture.',
        'schema_sha256' => hash('sha256', '[]'),
        'content_sha256' => str_repeat('b', 64),
        'created_by_user_id' => $actor->id,
        'published_by_user_id' => $actor->id,
        'published_at' => now(),
    ]);
    $setCount = AdmissionBenchmarkSet::query()->count();
    $auditCount = DB::table('audit_events')->where('event_type', 'admission_benchmark.successor.published')->count();

    expect(fn () => app(PublishInitialSuccessorBenchmarkSet::class)->handle(
        $actor, $cycle, $pins, null, 'Initial publication must reject legacy history.', 'legacy-existing-set',
    ))->toThrow(RuntimeException::class, 'empty published-set scope');

    expect(AdmissionBenchmarkSet::query()->count())->toBe($setCount)
        ->and(DB::table('audit_events')->where('event_type', 'admission_benchmark.successor.published')->count())->toBe($auditCount);
});
