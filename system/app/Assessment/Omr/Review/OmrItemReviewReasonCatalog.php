<?php

declare(strict_types=1);

namespace App\Assessment\Omr\Review;

final class OmrItemReviewReasonCatalog
{
    public const RECOMMENDED = 'manual_visual_review';

    /** @return list<array{code:string,label:string,requires_note:bool}> */
    public static function all(): array
    {
        return [
            ['code' => 'manual_visual_review', 'label' => 'Manual visual review', 'requires_note' => false],
            ['code' => 'multiple_marks', 'label' => 'Multiple marks or erasures', 'requires_note' => false],
            ['code' => 'faint_or_partial_mark', 'label' => 'Faint or partial mark', 'requires_note' => false],
            ['code' => 'registration_uncertain', 'label' => 'Registration geometry is uncertain', 'requires_note' => false],
            ['code' => 'item_occluded', 'label' => 'Item is obscured or damaged', 'requires_note' => false],
            ['code' => 'answer_vector_mismatch', 'label' => 'Answer-vector discrepancy', 'requires_note' => false],
            ['code' => 'poor_erasure', 'label' => 'Erasure is difficult to interpret', 'requires_note' => false],
            ['code' => 'faint_mark', 'label' => 'Faint candidate mark', 'requires_note' => false],
            ['code' => 'unclear_intent', 'label' => 'Intent is unclear', 'requires_note' => false],
            ['code' => 'ambiguous_resolved', 'label' => 'Ambiguous mark resolved', 'requires_note' => false],
            ['code' => 'corrected_mark', 'label' => 'Mark corrected after visual review', 'requires_note' => false],
            ['code' => 'erased_bubble', 'label' => 'Erased bubble confirmed blank', 'requires_note' => false],
            ['code' => 'scanner_artifact', 'label' => 'Scanner artifact excluded', 'requires_note' => false],
            ['code' => 'erased', 'label' => 'Erased mark confirmed blank', 'requires_note' => false],
            ['code' => 'rehearsal_correction', 'label' => 'Rehearsal correction', 'requires_note' => false],
            ['code' => 'faint_bubble', 'label' => 'Faint bubble reviewed', 'requires_note' => false],
            ['code' => 'unreadable_mark', 'label' => 'Mark remains unreadable', 'requires_note' => false],
            ['code' => 'other', 'label' => 'Other (explain in note)', 'requires_note' => true],
        ];
    }
    public static function contains(string $code): bool
    {
        foreach (self::all() as $reason) {
            if ($reason['code'] === $code) {
                return true;
            }
        }

        return false;
    }

    public static function requiresNote(string $code): bool
    {
        foreach (self::all() as $reason) {
            if ($reason['code'] === $code) {
                return $reason['requires_note'];
            }
        }

        return false;
    }
}
