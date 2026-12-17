<?php

namespace App\Models\Foundation;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class IntakeRequirementSampleRevision extends Model
{
    protected $hidden = ['managed_asset_id', 'managed_asset_revision_id', 'processor', 'processor_signature', 'predecessor_revision_id', 'created_by_user_id', 'content_attestation'];
    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new \LogicException('Reference sample revisions are immutable.');
        });
        static::deleting(static function (): never {
            throw new \LogicException('Reference sample revisions are retained permanently.');
        });
    }
    public $timestamps = false;

    protected $fillable = [
        'intake_requirement_id',
        'revision',
        'predecessor_revision_id',
        'managed_asset_id',
        'managed_asset_revision_id',
        'processor',
        'processor_signature',
        'content_attestation',
        'caption',
        'created_by_user_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'predecessor_revision_id' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(IntakeRequirement::class, 'intake_requirement_id');
    }

    public function predecessor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'predecessor_revision_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
