<?php

namespace App\Models\Admission;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AdmissionAttemptRequirementSetTransition extends Model
{
    protected $hidden = ['changed_fact_keys_encrypted'];
    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new \LogicException('Admission requirement set transitions are immutable.');
        });
        static::deleting(static function (): never {
            throw new \LogicException('Admission requirement set transitions are retained permanently.');
        });
    }
    public $timestamps = false;

    protected $fillable = [
        'admission_attempt_id',
        'predecessor_set_id',
        'successor_set_id',
        'status',
        'changed_fact_keys_encrypted',
        'source_attempt_version',
        'created_by_user_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'changed_fact_keys_encrypted' => 'encrypted:array',
            'source_attempt_version' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(AdmissionAttempt::class, 'admission_attempt_id');
    }

    public function predecessor(): BelongsTo
    {
        return $this->belongsTo(AdmissionAttemptRequirementSet::class, 'predecessor_set_id');
    }

    public function successor(): BelongsTo
    {
        return $this->belongsTo(AdmissionAttemptRequirementSet::class, 'successor_set_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
