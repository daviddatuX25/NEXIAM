<?php

namespace App\Models\Admission;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AdmissionDocumentPortalStageReceipt extends Model
{
    public $timestamps = false;

    protected $hidden = [
        'request_hash',
        'policy_id',
        'sample_revision_id',
        'managed_asset_id',
        'managed_asset_revision_id',
        'checksum',
        'processor',
        'processor_signature',
        'preview_derivatives',
    ];
    protected $fillable = [
        'admission_attempt_id',
        'requirement_set_id',
        'requirement_item_id',
        'intake_requirement_id',
        'policy_id',
        'policy_revision',
        'sample_revision_id',
        'operation_id',
        'request_hash',
        'managed_asset_id',
        'managed_asset_revision_id',
        'asset_state',
        'mime',
        'byte_size',
        'checksum',
        'processor_signature',
        'processor',
        'preview_derivatives',
        'uploaded_by_user_id',
        'status',
        'result_attempt_version',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'policy_revision' => 'integer',
            'sample_revision_id' => 'integer',
            'result_attempt_version' => 'integer',
            'byte_size' => 'integer',
            'preview_derivatives' => 'array',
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

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }
}
