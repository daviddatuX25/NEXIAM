<?php

namespace App\AdmissionEngine\Queries;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\AdmissionEngine\Support\BenchmarkSuccessorSourceFingerprint;
use App\Authorization\CapabilityCatalog;
use App\Authorization\GovernanceAuthorizer;
use App\Foundation\Support\TagudinUndergraduateCatalog;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkDraft;
use App\Models\Admission\AdmissionBenchmarkSet;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

final readonly class PreviewSuccessorBenchmarkPackage
{
    public function __construct(
        private GovernanceAuthorizer $authorization,
        private BenchmarkSuccessorDraftProtocol $protocol,
        private BenchmarkSuccessorSourceFingerprint $fingerprints,
        private TagudinUndergraduateCatalog $catalog,
    ) {}

    /** @return array{status:string,ready:bool,expected_activation_id:?int,programs:list<array<string,mixed>>} */
    public function handle(User $actor, AcademicCycle $cycle): array
    {
        if ((int) $cycle->institution_id !== (int) $actor->actorScope()->institutionId) {
            throw new AuthorizationException('The academic cycle is outside your current institution.');
        }

        $programs = Program::query()->where('institution_id', $cycle->institution_id)
            ->where('is_active', true)->where('is_admission_offered', true)
            ->orderBy('id')->get();
        foreach ($programs as $program) {
            $this->authorization->authorize($actor, CapabilityCatalog::ADMISSION_BENCHMARK_PUBLISH, $program, $cycle, true);
        }

        $activation = AdmissionBenchmarkActivation::currentForCycle((int) $cycle->id);
        $activeSet = $activation?->benchmarkSet()->first();
        $activeManifest = $activeSet?->publication_manifest_json;
        if ($activation !== null && (! is_array($activeManifest) || ($activeManifest['protocol'] ?? null) !== 'successor-cmi-v1'
            || $activeSet->status !== 'published'
            || (int) ($activeManifest['institution_id'] ?? 0) !== (int) $cycle->institution_id
            || (int) ($activeManifest['academic_cycle_id'] ?? 0) !== (int) $cycle->id
            || ! array_key_exists('predecessor_id', $activeManifest)
            || (($activeManifest['predecessor_id'] === null) !== ($activeSet->predecessor_id === null))
            || ($activeSet->predecessor_id !== null && (int) $activeManifest['predecessor_id'] !== (int) $activeSet->predecessor_id)
            || ! hash_equals((string) $activeSet->content_sha256, $activeSet->computedContentDigest()))) {
            throw new BenchmarkDraftConflict('published_base_changed', 'The current published set is not a verified successor package.');
        }

        $drafts = AdmissionBenchmarkDraft::query()->where('institution_id', $cycle->institution_id)
            ->where('academic_cycle_id', $cycle->id)->whereIn('program_id', $programs->modelKeys())
            ->where('draft_protocol', 'incomplete_successor')->get()->keyBy('program_id');
        $entries = [];
        $activeRelationshipCount = 0;
        foreach ($programs as $program) {
            $draft = $drafts->get($program->id);
            $activePin = $activeManifest['programs'][(string) $program->id] ?? null;
            $unchangedPublished = $draft !== null && is_array($activePin)
                && (int) $draft->current_version === (int) ($activePin['version'] ?? 0)
                && (string) $draft->draft_identity === ($activePin['draft_identity'] ?? null);
            $revision = $draft === null ? null : ($unchangedPublished
                ? $this->protocol->verifiedPublishedRevision($draft, $activePin)
                : $this->protocol->assertCurrentChain($draft));
            if ($revision === null || $revision->authoring_version !== 'successor-json-v6') {
                if ($activation !== null) {
                    throw new BenchmarkDraftConflict('published_base_changed', 'An active course source is unavailable for review.');
                }
                $entries[] = ['program_id' => (int) $program->id, 'code' => $program->code, 'ready' => false];

                continue;
            }
            if ($activation !== null) {
                if (! is_array($activePin) || ! is_array($activePin['excluded_relationships'] ?? null)) {
                    throw new BenchmarkDraftConflict('published_base_changed', 'The active package is missing its reviewed relationship pins.');
                }
                $publishedRevision = $unchangedPublished ? $revision : $this->protocol->verifiedPublishedRevision($draft, $activePin);
                $publishedRows = $publishedRevision->content['education_relationship_proposals'] ?? null;
                if (! is_array($publishedRows) || count($publishedRows) < count($activePin['excluded_relationships'])) {
                    throw new BenchmarkDraftConflict('published_base_changed', 'The active package has an invalid relationship projection.');
                }
                $activeRelationshipCount += count($publishedRows) - count($activePin['excluded_relationships']);
            }
            $content = $revision->content;
            $sourceSha256 = $this->fingerprints->digest((int) $cycle->institution_id, $content['education_relationship_proposals'] ?? []);
            $contentChanged = $activation !== null && (($activePin['content_sha256'] ?? null) !== (string) $revision->content_sha256);
            $included = 0;
            $excluded = 0;
            foreach ($content['education_relationship_proposals'] ?? [] as $proposal) {
                $key = $proposal['source_key'] ?? null;
                if (($proposal['pathway'] ?? null) === 'new'
                    && ($proposal['source_namespace'] ?? null) === 'application-suggestions.json#shs'
                    && (in_array($key, ['current-sshs-academic', 'current-sshs-techpro'], true)
                        || ($program->code === 'BSIT' && $key === 'legacy-tvl-ict-css-nc2'))) {
                    $excluded++;

                    continue;
                }
                $included++;
            }
            $entries[] = [
                'program_id' => (int) $program->id,
                'code' => $program->code,
                'ready' => ($activation === null
                        ? $included === 564 && $excluded === ($program->code === 'BSIT' ? 3 : 2)
                        : $included > 0)
                    && ! empty($content['categories']) && ! empty($content['weights']) && ! empty($content['profiles'])
                    && ($activation === null || $contentChanged || ($activePin['source_sha256'] ?? null) === $sourceSha256),
                'changed' => $contentChanged,
                'revision_identity' => (string) $revision->revision_identity,
                'content_sha256' => (string) $revision->content_sha256,
                'source_sha256' => $sourceSha256,
                'version' => (int) $revision->version,
                'relationships' => $included,
            ];
        }

        $actualCodes = $programs->pluck('code')->sort()->values()->all();
        $expectedCodes = collect($this->catalog->programs())->pluck('code')->sort()->values()->all();

        $recoverableSets = AdmissionBenchmarkSet::query()
            ->where('institution_id', $cycle->institution_id)->where('status', 'published')
            ->where('predecessor_id', $activeSet?->id)->latest('id')->limit(20)->get()
            ->filter(function (AdmissionBenchmarkSet $candidate) use ($cycle, $programs): bool {
                $manifest = $candidate->publication_manifest_json;
                if (! is_array($manifest) || ($manifest['protocol'] ?? null) !== 'successor-cmi-v1'
                    || (int) ($manifest['institution_id'] ?? 0) !== (int) $cycle->institution_id
                    || (int) ($manifest['academic_cycle_id'] ?? 0) !== (int) $cycle->id
                    || ! is_array($manifest['programs'] ?? null)
                    || ! hash_equals((string) $candidate->content_sha256, $candidate->computedContentDigest())) {
                    return false;
                }
                $ids = array_map('intval', array_keys($manifest['programs']));
                sort($ids);
                $expected = array_map('intval', $programs->modelKeys());
                sort($expected);

                return $ids === $expected && count($ids) === 13;
            })->map(static fn (AdmissionBenchmarkSet $candidate): array => $candidate->only(
                ['id', 'version', 'name', 'content_sha256', 'schema_sha256', 'published_at'],
            ))->values()->all();

        return [
            'status' => 'success',
            'initial' => $activation === null,
            'ready' => count($entries) === 13 && $actualCodes === $expectedCodes
                && ($activation === null
                    ? collect($entries)->every(fn (array $entry): bool => $entry['ready'])
                    : collect($entries)->contains(fn (array $entry): bool => ($entry['ready'] ?? false) && ($entry['changed'] ?? false))
                        && collect($entries)->every(fn (array $entry): bool => ($entry['changed'] ?? false) || ($entry['ready'] ?? false))),
            'expected_activation_id' => $activation?->id,
            'active_summary' => $activation === null ? null : ['programs' => count($programs), 'relationships' => $activeRelationshipCount],
            'recoverable_sets' => $recoverableSets,
            'programs' => $entries,
        ];
    }
}
