<?php

namespace App\AdmissionEngine\Actions;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Support\BenchmarkEducationProposalCompletion;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\Models\Admission\AdmissionBenchmarkRevision;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class CompleteBenchmarkEducationRelationships
{
    public function __construct(
        private BenchmarkSuccessorDraftProtocol $protocol,
        private BenchmarkEducationProposalCompletion $completion,
        private SaveBenchmarkSuccessorDraft $save,
    ) {}

    /**
     * @return array{source_revision_identity:string,source_content_sha256:string,expected_version:int,proposed_content_sha256:string,content:array<string,mixed>,added:list<array{pathway:string,source_namespace:string,source_key:string}>}
     */
    public function preview(User $actor, Program $program, AcademicCycle $cycle, ?string $sourceRevisionIdentity = null): array
    {
        $this->protocol->requireOutermostTransaction();

        return DB::transaction(function () use ($actor, $program, $cycle, $sourceRevisionIdentity): array {
            $this->protocol->lockTimeout();
            [, $lockedProgram, $lockedCycle] = $this->protocol->freshScope($actor, $program, $cycle);
            $draft = $this->protocol->existingDraft($lockedProgram, $lockedCycle);
            $history = $this->protocol->verifiedCurrentChain($draft);
            $source = $sourceRevisionIdentity === null
                ? $history['current']
                : $history['revisions']->firstWhere('revision_identity', $sourceRevisionIdentity);
            if ($source === null) {
                throw new BenchmarkDraftConflict('completion_source_missing', 'The requested source revision is not in this authorized draft history.');
            }
            $preview = $this->completion->preview((string) $lockedProgram->code, $source->content);

            return [
                'source_revision_identity' => (string) $source->revision_identity,
                'source_content_sha256' => (string) $source->content_sha256,
                'expected_version' => (int) $source->version,
                'proposed_content_sha256' => $this->protocol->contentDigest($preview['content']),
                ...$preview,
            ];
        });
    }

    public function handle(
        User $actor,
        Program $program,
        AcademicCycle $cycle,
        string $sourceRevisionIdentity,
        string $sourceContentSha256,
        int $expectedVersion,
        string $proposedContentSha256,
        string $idempotencyKey,
    ): AdmissionBenchmarkRevision {
        $preview = $this->preview($actor, $program, $cycle, $sourceRevisionIdentity);
        if ($expectedVersion !== $preview['expected_version']
            || ! hash_equals($preview['source_content_sha256'], $sourceContentSha256)
            || ! hash_equals($preview['proposed_content_sha256'], $proposedContentSha256)) {
            throw new BenchmarkDraftConflict('completion_review_changed', 'The source or proposed completion differs from the reviewed version and hashes; preview it again.');
        }

        return $this->save->handleResearchDefaults(
            $actor, $program, $cycle, $preview['content'], $expectedVersion,
            'Add only missing source-qualified unreviewed education proposals; preserve existing judgments and all numeric/profile content.',
            $idempotencyKey,
        );
    }
}
