<?php

declare(strict_types=1);

namespace App\Models\Foundation;

use DateTimeImmutable;

/** Safe, immutable metadata returned by the managed asset boundary. */
final readonly class ManagedAsset
{
    public function __construct(
        public string $assetId,
        public string $revisionId,
        public string $receiptId,
        public string $family,
        public string $state,
        public ?string $mime,
        public int $byteSize,
        public ?string $sha256,
        public ?string $processor,
        public ?string $scanSignature,
        public ?string $parentRevisionId,
        public ?int $sourcePage,
        public DateTimeImmutable $createdAt,
    ) {}
}
