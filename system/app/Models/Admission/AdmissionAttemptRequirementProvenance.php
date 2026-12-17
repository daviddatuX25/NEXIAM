<?php

namespace App\Models\Admission;

use App\Models\Foundation\IntakeRequirement;
use App\Models\Foundation\IntakeRequirementPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AdmissionAttemptRequirementProvenance extends Model
{
    protected $hidden = ['conditions_encrypted', 'referenced_facts_encrypted', 'correction_provenance_encrypted'];
    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new \LogicException('Admission requirement provenance is immutable.');
        });
        static::deleting(static function (): never {
            throw new \LogicException('Admission requirement provenance is retained permanently.');
        });
    }
    public $timestamps = false;

    protected $table = 'admission_attempt_requirement_item_provenance';

    protected $fillable = [
        'admission_attempt_id',
        'requirement_set_id',
        'requirement_item_id',
        'intake_requirement_id',
        'policy_id',
        'policy_revision',
        'applicability',
        'applicant_track',
        'source_attempt_version',
        'conditions_encrypted',
        'referenced_facts_encrypted',
        'correction_provenance_encrypted',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'conditions_encrypted' => 'encrypted:array',
            'referenced_facts_encrypted' => 'encrypted:array',
            'correction_provenance_encrypted' => 'encrypted:array',
            'policy_revision' => 'integer',
            'source_attempt_version' => 'integer',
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
}
