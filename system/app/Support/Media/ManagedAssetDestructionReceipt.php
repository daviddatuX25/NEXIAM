<?php

declare(strict_types=1);

namespace App\Support\Media;

final readonly class ManagedAssetDestructionReceipt
{
    public function __construct(
        public string $claimId,
        public string $assetId,
        public string $revisionId,
        public string $state,
        public ?int $reclaimedBytes,
        public ?string $failureCode = null,
    ) {}
}
