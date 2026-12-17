<?php

declare(strict_types=1);

namespace App\Ai\Knowledge\Actions;

use App\Ai\Knowledge\KnowledgeSourceAccess;
use App\Ai\Knowledge\PublicationDigest;
use App\Models\Ai\KnowledgeSource;
use App\Models\Ai\KnowledgeSourceConsensusSignature;
use App\Models\Ai\KnowledgeSourceVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class SignKnowledgeSourceConsensus
{
    private const array SUPPORTED_PARTICIPANT_SETS = [
        ['admin', 'registrar'],
        ['guidance', 'registrar'],
    ];

    public function __construct(
        private readonly KnowledgeSourceAccess $access,
        private readonly PublicationDigest $digest,
    ) {}

    /** @param list<string> $participatingOffices */
    public function handle(
        User $actor,
        KnowledgeSource $source,
        KnowledgeSourceVersion $version,
        array $participatingOffices,
    ): KnowledgeSourceConsensusSignature {
        $requestedOffices = array_values(array_unique(array_map('strval', $participatingOffices)));
        sort($requestedOffices, SORT_STRING);
        if (! in_array($requestedOffices, self::SUPPORTED_PARTICIPANT_SETS, true)) {
            throw new RuntimeException('consensus_participant_set_unsupported');
        }

        return DB::transaction(function () use ($actor, $source, $version, $requestedOffices): KnowledgeSourceConsensusSignature {
            $lockedSource = KnowledgeSource::query()->whereKey($source->getKey())->lockForUpdate()->firstOrFail();
            $lockedVersion = KnowledgeSourceVersion::query()
                ->whereKey($version->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($lockedVersion->knowledge_source_id === $lockedSource->getKey(), 404);

            $latestVersionId = $lockedSource->versions()->orderByDesc('version')->value('id');
            abort_unless($latestVersionId === $lockedVersion->getKey(), 404);

            $requiredOffices = $lockedVersion->consensus_required_offices;
            $existingSignatures = $lockedVersion->consensusSignatures()->get();
            if (is_array($requiredOffices) && $requiredOffices !== []) {
                sort($requiredOffices, SORT_STRING);
                if ($requestedOffices !== $requiredOffices) {
                    throw new RuntimeException('consensus_participant_set_mismatch');
                }
            } elseif ($existingSignatures->isNotEmpty()) {
                $existingOffices = $existingSignatures->pluck('office')->sort()->values()->all();
                if (array_diff($existingOffices, $requestedOffices) !== []) {
                    throw new RuntimeException('consensus_participant_set_mismatch');
                }
            } else {
                if ($lockedVersion->approved_by !== null || $lockedVersion->publication_digest !== null) {
                    throw new RuntimeException('consensus_participants_must_be_defined_before_approval');
                }
                $lockedVersion->forceFill(['consensus_required_offices' => $requestedOffices])->save();
            }

            $office = $actor->actorScope()->office;
            if (! in_array($office, $requestedOffices, true)) {
                throw new RuntimeException('consensus_office_not_participating');
            }
            if (! $this->access->isOfficeHead($actor, $office) || ! $this->access->canApproveCatalog($actor)) {
                throw new RuntimeException('consensus_signer_unauthorized');
            }
            if ($lockedVersion->created_by === (string) $actor->getKey()) {
                throw new RuntimeException('creator_cannot_sign');
            }

            $publicationDigest = $this->digest->forVersion($lockedVersion);

            $signature = $lockedVersion->consensusSignatures()->firstOrNew(['office' => $office]);
            if (! $signature->exists) {
                $signature->id = (string) Str::uuid();
            }
            $signature->forceFill([
                'signer_id' => (string) $actor->getKey(),
                'signed_digest' => $publicationDigest,
                'reviewed_version' => $lockedVersion->version,
                'signed_at' => now(),
            ])->save();

            return $signature;
        });
    }
}
