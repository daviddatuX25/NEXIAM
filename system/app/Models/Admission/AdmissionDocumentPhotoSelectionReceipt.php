<?php

declare(strict_types=1);

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;

final class AdmissionDocumentPhotoSelectionReceipt extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'operation_id',
        'source_kind',
        'draft_id',
        'admission_attempt_id',
        'stage_receipt_id',
        'submission_revision_id',
        'preview_receipt_id',
        'session_binding_hash',
        'policy_id',
        'policy_revision',
        'managed_asset_id',
        'managed_asset_revision_id',
        'source_checksum',
        'purpose_acceptance_receipt_id',
        'purpose_acceptance_fingerprint',
        'selected',
        'selection_fingerprint',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'admission_attempt_id' => 'integer',
            'stage_receipt_id' => 'integer',
            'submission_revision_id' => 'integer',
            'purpose_acceptance_receipt_id' => 'integer',
            'policy_id' => 'integer',
            'policy_revision' => 'integer',
            'selected' => 'boolean',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw new \LogicException('Photo selection receipts are immutable.');
        });
        self::deleting(static function (): never {
            throw new \LogicException('Photo selection receipts are retained as evidence.');
        });
    }
}
