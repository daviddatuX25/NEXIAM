<?php

namespace App\Models\Foundation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntakeRequirementPolicyCondition extends Model
{
    public $timestamps = false;

    public const FIELD_INDIGENOUS_PEOPLES = 'indigenous_peoples_status';

    public const FIELD_PWD = 'pwd_status';

    public const FIELD_SOLO_PARENT = 'solo_parent_status';

    public const FIELD_FOUR_PS = 'four_ps_status';

    public const ALLOWED_FIELDS = [
        self::FIELD_INDIGENOUS_PEOPLES,
        self::FIELD_PWD,
        self::FIELD_SOLO_PARENT,
        self::FIELD_FOUR_PS,
    ];

    public const EQUALS_YES = 'yes';

    public const EQUALS_NO = 'no';

    public const ALLOWED_EQUALS = [
        self::EQUALS_YES,
        self::EQUALS_NO,
    ];

    protected $fillable = [
        'policy_id',
        'field_key',
        'equals_value',
    ];

    /**
     * @return array<string, string>
     */
    public static function fieldLabels(): array
    {
        return [
            self::FIELD_INDIGENOUS_PEOPLES => 'Member of Cultural Minority',
            self::FIELD_PWD => 'Person with Disability status',
            self::FIELD_SOLO_PARENT => 'Solo Parent status',
            self::FIELD_FOUR_PS => '4Ps Beneficiary status',
        ];
    }

    /**
     * @return BelongsTo<IntakeRequirementPolicy, $this>
     */
    public function policy(): BelongsTo
    {
        return $this->belongsTo(IntakeRequirementPolicy::class, 'policy_id');
    }
}
