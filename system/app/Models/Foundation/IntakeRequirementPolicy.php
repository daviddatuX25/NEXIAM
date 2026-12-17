<?php

namespace App\Models\Foundation;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class IntakeRequirementPolicy extends Model
{
    public $timestamps = false;

    public const MODE_ALL = 'ALL';

    public const PHOTO_PURPOSE_VERSION = 1;

    public const PHOTO_PURPOSE_NOTICE = 'If you choose to use your uploaded photo, NEXIAM will place it inside the existing photo frames on your official ICAT Form 1a/1b. The image is a fitted reference copy, not a true 2×2-inch print, and does not replace required physical photos or signatures. Existing document retention and access rules continue to apply.';

    public const MODE_ANY = 'ANY';

    public const MODES = [
        self::MODE_ALL,
        self::MODE_ANY,
    ];

    protected $fillable = [
        'intake_requirement_id',
        'revision',
        'predecessor_policy_id',
        'root_version',
        'label',
        'details_plain_text',
        'applicant_track',
        'item_kind',
        'is_mandatory',
        'is_active',
        'sort_order',
        'online_submission_enabled',
        'show_optional_upload_on_apply',
        'condition_mode',
        'sample_revision_id',
        'include_photo_on_official_form',
        'created_by_user_id',
        'created_at',
    ];

    /** @param iterable<mixed> $conditions */
    public static function assertPublishable(bool $mandatory, bool $active, iterable $conditions): void
    {
        if ($mandatory && $active) {
            foreach ($conditions as $condition) {
                throw ValidationException::withMessages([
                    'conditions' => 'Mandatory conditional requirements need an approved non-disclosure disposition before activation. Keep this definition inactive or optional.',
                ]);
            }
        }
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'predecessor_policy_id' => 'integer',
            'root_version' => 'integer',
            'is_mandatory' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'online_submission_enabled' => 'boolean',
            'show_optional_upload_on_apply' => 'boolean',
            'include_photo_on_official_form' => 'boolean',
            'sample_revision_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<IntakeRequirement, $this>
     */
    public function requirement(): BelongsTo
    {
        return $this->belongsTo(IntakeRequirement::class, 'intake_requirement_id');
    }

    /**
     * @return HasMany<IntakeRequirementPolicyCondition, $this>
     */
    public function conditions(): HasMany
    {
        return $this->hasMany(IntakeRequirementPolicyCondition::class, 'policy_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
