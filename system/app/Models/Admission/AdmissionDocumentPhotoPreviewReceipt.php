<?php

declare(strict_types=1);

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;

final class AdmissionDocumentPhotoPreviewReceipt extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'stage_receipt_id',
        'draft_id',
        'admission_attempt_id',
        'submission_revision_id',
        'session_binding_hash',
        'policy_id',
        'policy_revision',
        'managed_asset_id',
        'managed_asset_revision_id',
        'source_checksum',
        'purpose_acceptance_receipt_id',
        'purpose_acceptance_fingerprint',
        'preview_checksum',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'stage_receipt_id' => 'integer',
            'admission_attempt_id' => 'integer',
            'submission_revision_id' => 'integer',
            'purpose_acceptance_receipt_id' => 'integer',
            'policy_id' => 'integer',
            'policy_revision' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw new \LogicException('Photo preview receipts are immutable.');
        });
        self::deleting(static function (): never {
            throw new \LogicException('Photo preview receipts are retained as evidence.');
        });
    }
}
