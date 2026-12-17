<?php

namespace App\Models\Admission;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AdmissionDocumentCopyReview extends Model
{
    protected $hidden = ['admission_attempt_id', 'requirement_set_id', 'requirement_item_id', 'submission_revision_id', 'predecessor_review_id', 'reviewed_by_user_id', 'idempotency_key', 'request_hash'];
    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new \LogicException('Admission document copy reviews are immutable.');
        });
        static::deleting(static function (): never {
            throw new \LogicException('Admission document copy reviews are retained permanently.');
        });
    }
    public $timestamps = false;

    public const OUTCOME_ACCEPTABLE_COPY = 'acceptable_copy';

    public const OUTCOME_CORRECTION_NEEDED = 'correction_needed';

    protected $fillable = [
        'admission_attempt_id',
        'requirement_set_id',
        'requirement_item_id',
        'submission_revision_id',
        'predecessor_review_id',
        'reviewed_by_user_id',
        'outcome',
        'applicant_instruction',
        'idempotency_key',
        'request_hash',
        'created_at',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(AdmissionAttempt::class, 'admission_attempt_id');
    }

    public function requirementItem(): BelongsTo
    {
        return $this->belongsTo(AdmissionAttemptRequirementItem::class, 'requirement_item_id');
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(AdmissionDocumentSubmissionRevision::class, 'submission_revision_id');
    }

    public function predecessor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'predecessor_review_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }
}
