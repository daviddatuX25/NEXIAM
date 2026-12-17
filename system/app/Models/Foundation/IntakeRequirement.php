<?php

namespace App\Models\Foundation;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IntakeRequirement extends Model
{
    use HasFactory;

    public const TRACK_ALL = 'all';

    public const TRACK_FRESHMAN = 'freshman';

    public const TRACK_TRANSFEREE = 'transferee';

    public const TRACK_ALS = 'als';

    public const TRACKS = [
        self::TRACK_ALL,
        self::TRACK_FRESHMAN,
        self::TRACK_TRANSFEREE,
        self::TRACK_ALS,
    ];

    public const KIND_DOCUMENT = 'document';

    public const KIND_CONTAINER = 'container';

    public const KIND_OTHER = 'other';

    public const KINDS = [
        self::KIND_DOCUMENT,
        self::KIND_CONTAINER,
        self::KIND_OTHER,
    ];

    protected $fillable = [
        'institution_id',
        'code',
        'label',
        'applicant_track',
        'item_kind',
        'is_mandatory',
        'is_active',
        'sort_order',
        'version',
        'details_plain_text',
        'current_policy_id',
    ];

    /**
     * @var array<string, int>
     */
    protected $attributes = [
        'version' => 1,
    ];

    /**
     * @return array<string, string>
     */
    public static function trackOptions(): array
    {
        return [
            self::TRACK_ALL => 'All Applicants',
            self::TRACK_FRESHMAN => 'Freshman (SHS Graduate)',
            self::TRACK_TRANSFEREE => 'Transferee',
            self::TRACK_ALS => 'ALS Passer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function kindOptions(): array
    {
        return [
            self::KIND_DOCUMENT => 'Document',
            self::KIND_OTHER => 'Other',
        ];
    }

    public function displayKind(): string
    {
        return $this->item_kind === self::KIND_CONTAINER ? self::KIND_OTHER : $this->item_kind;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_mandatory' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'version' => 'integer',
            'current_policy_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * @return BelongsTo<IntakeRequirementPolicy, $this>
     */
    public function currentPolicy(): BelongsTo
    {
        return $this->belongsTo(IntakeRequirementPolicy::class, 'current_policy_id');
    }

    /**
     * @return HasMany<IntakeRequirementPolicy, $this>
     */
    public function policies(): HasMany
    {
        return $this->hasMany(IntakeRequirementPolicy::class, 'intake_requirement_id');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForTrack(Builder $query, string $track): Builder
    {
        return $query->whereIn('applicant_track', [self::TRACK_ALL, $track]);
    }
}
