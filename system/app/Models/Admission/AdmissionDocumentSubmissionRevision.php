<?php

namespace App\Models\Admission;

use App\Models\Foundation\IntakeRequirement;
use App\Models\Foundation\IntakeRequirementPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class AdmissionDocumentSubmissionRevision extends Model
{
    protected $hidden = [
        'admission_attempt_id',
        'requirement_set_id',
        'requirement_item_id',
        'intake_requirement_id',
        'policy_id',
        'stage_receipt_id',
        'portal_stage_receipt_id',
        'managed_asset_id',
        'managed_asset_revision_id',
        'predecessor_revision_id',
        'checksum',
        'processor',
        'processor_signature',
        'uploaded_by_user_id',
    ];
    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new \LogicException('Admission document submission revisions are immutable.');
        });
        static::deleting(static function (): never {
            throw new \LogicException('Admission document submission revisions are retained permanently.');
        });
    }
    public $timestamps = false;

    protected $fillable = [
        'admission_attempt_id',
        'requirement_set_id',
        'requirement_item_id',
        'intake_requirement_id',
        'policy_id',
        'policy_revision',
        'stage_receipt_id',
        'portal_stage_receipt_id',
        'processor',
        'sample_revision_id',
        'managed_asset_id',
        'managed_asset_revision_id',
        'revision',
        'predecessor_revision_id',
        'state',
        'mime',
        'byte_size',
        'checksum',
        'processor_signature',
        'uploaded_by_user_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'policy_revision' => 'integer',
            'sample_revision_id' => 'integer',
            'revision' => 'integer',
            'byte_size' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(AdmissionAttempt::class, 'admission_attempt_id');
    }

    public function requirementSet(): BelongsTo
    {
        return $this->belongsTo(AdmissionAttemptRequirementSet::class, 'requirement_set_id');
    }

    public function requirementItem(): BelongsTo
    {
        return $this->belongsTo(AdmissionAttemptRequirementItem::class, 'requirement_item_id');
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(IntakeRequirement::class, 'intake_requirement_id');
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(IntakeRequirementPolicy::class, 'policy_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(AdmissionDocumentCopyReview::class, 'submission_revision_id');
    }
}
