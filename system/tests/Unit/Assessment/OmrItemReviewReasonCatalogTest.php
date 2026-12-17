<?php

declare(strict_types=1);

use App\Assessment\Omr\Review\OmrItemReviewReasonCatalog;

test('review reason catalogue recommends a generic review method and requires notes only for other', function (): void {
    $catalogue = collect(OmrItemReviewReasonCatalog::all())->keyBy('code');

    expect(OmrItemReviewReasonCatalog::RECOMMENDED)->toBe('manual_visual_review')
        ->and($catalogue->get('manual_visual_review')['requires_note'])->toBeFalse()
        ->and($catalogue->get('other')['requires_note'])->toBeTrue()
        ->and(OmrItemReviewReasonCatalog::contains('faint_mark'))->toBeTrue()
        ->and(OmrItemReviewReasonCatalog::requiresNote('other'))->toBeTrue()
        ->and(OmrItemReviewReasonCatalog::requiresNote('manual_visual_review'))->toBeFalse();
});
