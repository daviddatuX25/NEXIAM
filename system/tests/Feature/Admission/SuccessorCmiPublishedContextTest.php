<?php

declare(strict_types=1);

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\CmiBenchmarkContext;
use App\AdmissionEngine\Support\UnreviewedCmiDefaults;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('projects exact excluded identities out without mutating the pinned revision', function (): void {
    $revision = new AdmissionBenchmarkRevision;
    $revision->forceFill(['content' => [
        'education_relationship_proposals' => [
            ['pathway' => 'new', 'source_namespace' => 'application-suggestions.json#shs', 'source_key' => 'current-sshs-academic'],
            ['pathway' => 'new', 'source_namespace' => 'application-suggestions.json#shs', 'source_key' => 'current-sshs-techpro'],
            ['pathway' => 'new', 'source_namespace' => 'application-suggestions.json#shs', 'source_key' => 'legacy-tvl-ict-css-nc2'],
            ['pathway' => 'transferee', 'source_namespace' => 'other-reference-source', 'source_key' => 'current-sshs-academic'],
            ['pathway' => 'new', 'source_namespace' => 'other-reference-source', 'source_key' => 'legacy-tvl-ict-css-nc2'],
            ['pathway' => 'new', 'source_namespace' => 'application-suggestions.json#shs', 'source_key' => 'approved-source'],
        ],
    ]]);

    $projected = app(CmiBenchmarkContext::class)->projectPublishedRevision($revision, [
        'current-sshs-academic',
        'current-sshs-techpro',
        'legacy-tvl-ict-css-nc2',
    ]);
    $remaining = $projected->content['education_relationship_proposals'];

    expect($remaining)->toHaveCount(3)
        ->and(collect($remaining)->pluck('source_key')->all())->toBe([
            'current-sshs-academic',
            'legacy-tvl-ict-css-nc2',
            'approved-source',
        ])
        ->and($revision->content['education_relationship_proposals'])->toHaveCount(6);
});

it('does not infer a relationship when an exact source identity is absent', function (): void {
    $revision = new AdmissionBenchmarkRevision;
    $revision->forceFill(['content' => [
        'education_relationship_proposals' => [[
            'pathway' => 'transferee',
            'source_namespace' => 'other-reference-source',
            'source_key' => 'current-sshs-academic',
        ]],
    ]]);

    $projected = app(CmiBenchmarkContext::class)->projectPublishedRevision($revision, ['current-sshs-academic']);

    expect($projected->content['education_relationship_proposals'])->toBe($revision->content['education_relationship_proposals']);
});

it('refuses a published revision when its immutable content digest is tampered', function (): void {
    seedE2Foundation();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->where('code', 'SYN-CYCLE-2026')->firstOrFail();
    $program = Program::query()->where('institution_id', $institution->id)->where('code', 'BSIT')->firstOrFail();
    $actor = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $protocol = app(BenchmarkSuccessorDraftProtocol::class);
    $schema = $protocol->contentDigest([]);
    $content = app(UnreviewedCmiDefaults::class)->forProgram('BSIT');
    $draft = AdmissionBenchmarkDraft::query()->create([
        'institution_id' => $institution->id, 'academic_cycle_id' => $cycle->id, 'program_id' => $program->id,
        'base_benchmark_set_id' => null, 'feature_schema_json' => [], 'feature_schema_digest' => $schema,
        'target_definition_identity' => BenchmarkSuccessorDraftProtocol::TARGET_DEFINITION_IDENTITY,
        'current_version' => 1, 'draft_protocol' => 'incomplete_successor',
        'draft_identity' => 'd4f2047e-4103-5a6f-a001-000000000101',
    ]);
    $revision = AdmissionBenchmarkRevision::query()->create([
        'draft_id' => $draft->id, 'version' => 1, 'revision_identity' => 'd4f2047e-4103-5a6f-a001-000000000102',
        'actor_id' => $actor->id, 'old_content' => null, 'content' => $content, 'feature_schema_json' => [],
        'base_benchmark_set_id' => null, 'feature_schema_digest' => $schema,
        'target_definition_identity' => BenchmarkSuccessorDraftProtocol::TARGET_DEFINITION_IDENTITY,
        'authoring_version' => 'successor-json-v6', 'digest_version' => 'canonical-json-sha256-v1',
        'content_sha256' => $protocol->contentDigest($content), 'predecessor_sha256' => null,
        'predecessor_revision_id' => null, 'reason' => 'Synthetic published source fixture', 'command_receipt' => 'test-published-context-pin',
    ]);
    $pin = ['version' => 1, 'revision_identity' => $revision->revision_identity, 'content_sha256' => $revision->content_sha256];
    expect($protocol->verifiedPublishedRevision($draft, $pin)->id)->toBe($revision->id);
    DB::table('admission_benchmark_revisions')->where('id', $revision->id)->update(['content_sha256' => str_repeat('0', 64)]);
    expect(fn () => $protocol->verifiedPublishedRevision($draft, $pin))->toThrow(BenchmarkDraftConflict::class);
});
