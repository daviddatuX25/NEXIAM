<?php

declare(strict_types=1);

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Model;

final class AdmissionPhotoPurposeAcceptanceReceipt extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'operation_id',
        'source_kind',
        'draft_id',
        'admission_attempt_id',
        'accepted_by_user_id',
        'session_binding_hash',
        'public_policy_id',
        'public_policy_revision_id',
        'public_policy_revision',
        'public_policy_digest',
        'photo_purpose_version',
        'acceptance_fingerprint',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'admission_attempt_id' => 'integer',
            'accepted_by_user_id' => 'integer',
            'public_policy_id' => 'integer',
            'public_policy_revision_id' => 'integer',
            'public_policy_revision' => 'integer',
            'photo_purpose_version' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw new \LogicException('Photo-purpose acceptance receipts are immutable.');
        });
        self::deleting(static function (): never {
            throw new \LogicException('Photo-purpose acceptance receipts are retained as evidence.');
        });
    }
}
