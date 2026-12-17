<?php

namespace App\Models\Foundation;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class IntakeRequirementSampleCommandReceipt extends Model
{
    public $timestamps = false;
    protected $hidden = ['actor_user_id', 'idempotency_key', 'request_hash', 'policy_revision_id', 'sample_revision_id'];
    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new \LogicException('Reference sample command receipts are immutable.');
        });
        static::deleting(static function (): never {
            throw new \LogicException('Reference sample command receipts are retained permanently.');
        });
    }

    protected $fillable = [
        'intake_requirement_id',
        'actor_user_id',
        'idempotency_key',
        'request_hash',
        'action',
        'policy_revision_id',
        'sample_revision_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'policy_revision_id' => 'integer',
            'sample_revision_id' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(IntakeRequirement::class, 'intake_requirement_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(IntakeRequirementPolicy::class, 'policy_revision_id');
    }

    public function sample(): BelongsTo
    {
        return $this->belongsTo(IntakeRequirementSampleRevision::class, 'sample_revision_id');
    }
}
