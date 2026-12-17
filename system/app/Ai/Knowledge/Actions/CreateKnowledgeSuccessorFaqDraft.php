<?php

namespace App\Ai\Knowledge\Actions;

use App\Ai\Knowledge\KnowledgeSourceAccess;
use App\Models\Ai\KnowledgeCitationFixture;
use App\Models\Ai\KnowledgeSource;
use App\Models\Ai\KnowledgeSourcePolicyDependency;
use App\Models\Ai\KnowledgeSourceReconciliation;
use App\Models\Ai\KnowledgeSourceVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class CreateKnowledgeSuccessorFaqDraft
{
    public function __construct(private readonly KnowledgeSourceAccess $access) {}

    /** @param array{expected_version_id: string, question: string, answer: string} $input */
    public function handle(User $actor, KnowledgeSource $source, array $input): KnowledgeSourceVersion
    {
        $this->access->requireManageSource($actor, $source);

        $quarantinePath = null;
        $successorId = null;
        try {
            return DB::transaction(function () use ($actor, $source, $input, &$quarantinePath, &$successorId): KnowledgeSourceVersion {
                $lockedSource = KnowledgeSource::query()->whereKey($source->getKey())->lockForUpdate()->firstOrFail();
                $this->access->requireManageSource($actor, $lockedSource);
                abort_unless($lockedSource->source_class === KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ, 404);

                $latest = $lockedSource->versions()->orderByDesc('version')->lockForUpdate()->firstOrFail();
                if ($latest->getKey() !== $input['expected_version_id']) {
                    throw ValidationException::withMessages([
                        'version_id' => 'This FAQ changed while you were editing. Your entered question and answer are preserved; reload the latest version before saving again.',
                    ]);
                }
                $latest->loadMissing(['latestReconciliation', 'policyDependencies', 'consensusSignatures']);
                if ($latest->latestReconciliation?->disposition === KnowledgeSourceReconciliation::DISPOSITION_HOLD) {
                    throw ValidationException::withMessages([
                        'version_id' => 'This FAQ is on hold and cannot be revised until its disposition is resolved.',
                    ]);
                }

                $question = trim($input['question']);
                $answer = trim($input['answer']);
                $body = $question."\n".$answer;
                $versionNumber = (int) $latest->version + 1;

                $requiredOffices = $latest->consensus_required_offices
                    ?? $latest->consensusSignatures->pluck('office')->unique()->sort()->values()->all();
                $requiredOffices = array_values(array_unique($requiredOffices));
                sort($requiredOffices, SORT_STRING);
                if ($requiredOffices !== [] && ! in_array($requiredOffices, [
                    ['admin', 'registrar'],
                    ['guidance', 'registrar'],
                ], true)) {
                    throw ValidationException::withMessages([
                        'version_id' => 'Complete the current joint-office participant signatures before creating a successor FAQ draft.',
                    ]);
                }
                $quarantinePath = 'knowledge/quarantine/'.$lockedSource->id.'/v'.$versionNumber.'-'.Str::uuid().'.txt';
                if (! Storage::disk('local')->put($quarantinePath, $body)) {
                    throw new RuntimeException('faq_quarantine_write_failed');
                }

                $successorId = (string) Str::uuid();
                $version = KnowledgeSourceVersion::query()->create([
                    'id' => $successorId,
                    'knowledge_source_id' => $lockedSource->id,
                    'version' => $versionNumber,
                    'status' => KnowledgeSourceVersion::STATUS_DRAFT,
                    'title' => $latest->title,
                    'body_text' => $body,
                    'question' => $question,
                    'answer' => $answer,
                    'content_checksum' => hash('sha256', $body),
                    'quarantine_path' => $quarantinePath,
                    'consensus_required_offices' => $requiredOffices === [] ? null : $requiredOffices,
                    'created_by' => (string) $actor->getKey(),
                ]);

                KnowledgeCitationFixture::query()->create([
                    'id' => (string) Str::uuid(),
                    'knowledge_source_version_id' => $version->id,
                    'kind' => 'citation',
                    'query_text' => $question,
                    'expected_excerpt' => mb_substr($answer, 0, 80),
                    'expected_outcome' => 'cite',
                ]);
                KnowledgeCitationFixture::query()->create([
                    'id' => (string) Str::uuid(),
                    'knowledge_source_version_id' => $version->id,
                    'kind' => 'refusal',
                    'query_text' => 'unrelated personal grades',
                    'expected_excerpt' => null,
                    'expected_outcome' => 'refuse',
                ]);
                foreach ($latest->policyDependencies as $dependency) {
                    KnowledgeSourcePolicyDependency::query()->create([
                        'id' => (string) Str::uuid(),
                        'knowledge_source_version_id' => $version->id,
                        'public_policy_id' => $dependency->public_policy_id,
                        'public_policy_revision_id' => $dependency->public_policy_revision_id,
                        'dependency_type' => $dependency->dependency_type,
                        'policy_digest_at_link' => $dependency->policy_digest_at_link,
                        'linked_by' => $dependency->linked_by,
                        'linked_at' => $dependency->linked_at,
                    ]);
                }

                $lockedSource->touch();

                return $version->fresh(['source', 'fixtures']) ?? $version;
            });
        } catch (Throwable $exception) {
            if ($quarantinePath !== null) {
                $artifactIsCommitted = true;
                try {
                    $artifactIsCommitted = KnowledgeSourceVersion::query()
                        ->whereKey($successorId)
                        ->exists();
                } catch (Throwable) {
                }
                if (! $artifactIsCommitted) {
                    try {
                        Storage::disk('local')->delete($quarantinePath);
                    } catch (Throwable) {
                    }
                }
            }

            throw $exception;
        }
    }
}
