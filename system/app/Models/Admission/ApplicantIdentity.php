<?php

namespace App\Models\Admission;

use App\Models\Foundation\Institution;
use App\Testing\HasPracticeProvenance;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ApplicantIdentity extends Model
{
    use HasPracticeProvenance;

    protected $hidden = ['practice_fixture_set_id'];

    protected $fillable = [
        'institution_id',
        'practice_fixture_set_id',
        'normalized_key',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'birthdate',
        'sex',
        'email',
        'phone',
        'lrn',
        'place_of_birth',
        'citizenship',
        'religion',
        'campus_preference_1',
        'campus_preference_2',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
        ];
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name, $this->suffix])));
    }

    /**
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * @return HasMany<AdmissionAttempt, $this>
     */
    public function admissionAttempts(): HasMany
    {
        return $this->hasMany(AdmissionAttempt::class);
    }

    /**
     * @return HasOne<ApplicantAccount, $this>
     */
    public function applicantAccount(): HasOne
    {
        return $this->hasOne(ApplicantAccount::class);
    }
}
