<?php

namespace App\Models\Communications;

use App\Models\Admission\ApplicantOfficeInquiry;
use App\Models\Foundation\AcademicCycle;
use App\Models\User;
use App\Testing\HasPracticeProvenance;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class OfficeCoordinationConversation extends Model
{
    use HasPracticeProvenance, HasUuids;

    public const STATUS_OPEN = 'open';

    public const STATUS_RESOLVED = 'resolved';

    protected $fillable = [
        'academic_cycle_id',
        'practice_fixture_set_id',
        'origin_office',
        'recipient_office',
        'subject',
        'created_by_user_id',
        'admission_attempt_id',
        'consultation_session_id',
        'applicant_office_inquiry_id',
        'status',
        'version',
        'latest_sequence',
        'resolved_by_user_id',
        'resolved_at',
    ];

    protected $hidden = [
        'practice_fixture_set_id',
        'created_by_user_id',
        'resolved_by_user_id',
        'admission_attempt_id',
        'consultation_session_id',
        'applicant_office_inquiry_id',
    ];

    protected function casts(): array
    {
        return [
            'academic_cycle_id' => 'integer',
            'version' => 'integer',
            'latest_sequence' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $conversation): void {
            $officesAreOpposite = in_array($conversation->origin_office, ['registrar', 'guidance'], true)
                && in_array($conversation->recipient_office, ['registrar', 'guidance'], true)
                && $conversation->origin_office !== $conversation->recipient_office;
            $contextCount = count(array_filter([
                $conversation->admission_attempt_id,
                $conversation->consultation_session_id,
                $conversation->applicant_office_inquiry_id,
            ], fn (mixed $contextId): bool => $contextId !== null));
            $lifecycleIsConsistent = ($conversation->status === self::STATUS_OPEN
                    && $conversation->resolved_by_user_id === null
                    && $conversation->resolved_at === null)
                || ($conversation->status === self::STATUS_RESOLVED
                    && $conversation->resolved_by_user_id !== null
                    && $conversation->resolved_at !== null);

            if (! $officesAreOpposite || $contextCount > 1 || ! $lifecycleIsConsistent
                || (int) $conversation->version < 1 || (int) $conversation->latest_sequence < 1
                || mb_strlen(trim((string) $conversation->subject)) > 120) {
                throw new LogicException('Office coordination conversation invariants were violated.');
            }
        });
    }

    /**
     * @return BelongsTo<AcademicCycle, $this>
     */
    public function academicCycle(): BelongsTo
    {
        return $this->belongsTo(AcademicCycle::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }

    /**
     * @return BelongsTo<ApplicantOfficeInquiry, $this>
     */
    public function applicantOfficeInquiry(): BelongsTo
    {
        return $this->belongsTo(ApplicantOfficeInquiry::class, 'applicant_office_inquiry_id');
    }

    /**
     * @return HasMany<OfficeCoordinationMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(OfficeCoordinationMessage::class, 'conversation_id');
    }

    /**
     * @return HasMany<OfficeCoordinationRead, $this>
     */
    public function readStates(): HasMany
    {
        return $this->hasMany(OfficeCoordinationRead::class, 'conversation_id');
    }
}
