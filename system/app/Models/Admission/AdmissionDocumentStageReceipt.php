<?php

namespace App\Models\Admission;

use App\Models\Foundation\IntakeRequirement;
use App\Models\Foundation\IntakeRequirementPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AdmissionDocumentStageReceipt extends Model
{
    protected $hidden = [
        'request_hash',
        'metadata_hash',
        'draft_generation',
        'reservation_generation',
        'requested_size',
        'is_selected',
        'stream_active',
        'stream_lease_until',
        'policy_id',
        'sample_revision_id',
        'managed_asset_id',
        'managed_asset_revision_id',
        'checksum',
        'processor',
        'processor_signature',
        'typed_facts_encrypted',
        'preview_derivatives',
    ];
    protected $fillable = [
        'handle',
        'draft_id',
        'operation_id',
        'request_hash',
        'metadata_hash',
        'draft_generation',
        'reservation_generation',
        'intake_requirement_id',
        'policy_id',
        'policy_revision',
        'sample_revision_id',
        'requested_size',
        'managed_asset_id',
        'managed_asset_revision_id',
        'asset_state',
        'mime',
        'byte_size',
        'checksum',
        'processor',
        'processor_signature',
        'applicant_type',
        'typed_facts_encrypted',
        'preview_derivatives',
        'status',
        'is_selected',
        'stream_active',
        'stream_lease_until',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'typed_facts_encrypted' => 'encrypted:array',
            'draft_generation' => 'integer',
            'policy_revision' => 'integer',
            'reservation_generation' => 'integer',
            'requested_size' => 'integer',
            'is_selected' => 'boolean',
            'stream_active' => 'boolean',
            'stream_lease_until' => 'immutable_datetime',
            'byte_size' => 'integer',
            'preview_derivatives' => 'array',
            'expires_at' => 'immutable_datetime',
        ];
    }

    public function draft(): BelongsTo
    {
        return $this->belongsTo(AdmissionDocumentDraft::class, 'draft_id');
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(IntakeRequirement::class, 'intake_requirement_id');
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(IntakeRequirementPolicy::class, 'policy_id');
    }
}
