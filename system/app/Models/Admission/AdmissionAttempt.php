<?php

namespace App\Models\Admission;

use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use App\Models\Communications\PublicPolicy;
use App\Models\Consultation\ConsultationAssignment;
use App\Models\Examination\ExamAssignment;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\PrivacyPolicy;
use App\Models\Release\ConsultationDecision;
use App\Models\Release\ResultDocument;
use App\Testing\HasPracticeProvenance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AdmissionAttempt extends Model
{
    use HasPracticeProvenance;

    protected $hidden = ['practice_fixture_set_id'];

    public const STATUS_PENDING = 'pending';

    public const STATUS_NEEDS_CORRECTION = 'needs_correction';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_DISMISSED = 'dismissed';

    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'applicant_identity_id',
        'practice_fixture_set_id',
        'institution_id',
        'academic_cycle_id',
        'application_window_id',
        'reference_code',
        'status',
        'preferred_program_code',
        'program_preference_1_code',
        'program_preference_2_code',
        'applicant_type',
        'last_school_enrolled',
        'strand',
        'shs_completion_status',
        'shs_school_address',
        'shs_completion_month',
        'shs_completion_year',
        'prior_school_address',
        'prior_attended_month',
        'prior_attended_year',
        'als_provider_name',
        'als_provider_address',
        'als_completion_month',
        'als_completion_year',
        'lrn',
        'place_of_birth',
        'citizenship',
        'religion',
        'gwa',
        'privacy_policy_id',
        'public_policy_id',
        'contact_email',
        'contact_phone',
        'address_line',
        'city',
        'province',
        'zip_code',
        'campus_preference_1',
        'campus_preference_2',
        'indigenous_peoples_status',
        'cultural_minority_group',
        'pwd_status',
        'solo_parent_status',
        'four_ps_status',
        'education_catalog_entry_id',
        'education_catalog_entry_version',
        'education_catalog_choice',
        'education_catalog_snapshot',
        'payload',
        'version',
        'correction_notes',
        'dismissal_reason',
        'accepted_at',
        'dismissed_at',
        'archived_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'education_catalog_entry_id' => 'integer',
            'education_catalog_entry_version' => 'integer',
            'education_catalog_snapshot' => 'array',
            'gwa' => 'decimal:2',
            'shs_completion_month' => 'integer',
            'shs_completion_year' => 'integer',
            'prior_attended_month' => 'integer',
            'prior_attended_year' => 'integer',
            'als_completion_month' => 'integer',
            'als_completion_year' => 'integer',
            'indigenous_peoples_status' => ApplicantStatusDeclarationResponse::class,
            'pwd_status' => ApplicantStatusDeclarationResponse::class,
            'solo_parent_status' => ApplicantStatusDeclarationResponse::class,
            'four_ps_status' => ApplicantStatusDeclarationResponse::class,
            'accepted_at' => 'datetime',
            'dismissed_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ApplicantIdentity, $this>
     */
    public function identity(): BelongsTo
    {
        return $this->belongsTo(ApplicantIdentity::class, 'applicant_identity_id');
    }

    /**
     * @return BelongsTo<AcademicCycle, $this>
     */
    public function academicCycle(): BelongsTo
    {
        return $this->belongsTo(AcademicCycle::class);
    }

    /**
     * @return BelongsTo<ApplicationWindow, $this>
     */
    public function applicationWindow(): BelongsTo
    {
        return $this->belongsTo(ApplicationWindow::class, 'application_window_id');
    }

    /**
     * @return BelongsTo<PrivacyPolicy, $this>
     */
    public function privacyPolicy(): BelongsTo
    {
        return $this->belongsTo(PrivacyPolicy::class);
    }

    /**
     * @return BelongsTo<PublicPolicy, $this>
     */
    public function publicPolicy(): BelongsTo
    {
        return $this->belongsTo(PublicPolicy::class);
    }

    /**
     * @return HasMany<AdmissionAttemptGradeValue, $this>
     */
    public function gradeValues(): HasMany
    {
        return $this->hasMany(AdmissionAttemptGradeValue::class);
    }

    /**
     * @return HasMany<ExamAssignment, $this>
     */
    public function examAssignments(): HasMany
    {
        return $this->hasMany(ExamAssignment::class);
    }

    /**
     * @return HasMany<ResultDocument, $this>
     */
    public function resultDocuments(): HasMany
    {
        return $this->hasMany(ResultDocument::class);
    }

    /**
     * @return HasMany<ConsultationAssignment, $this>
     */
    public function consultationAssignments(): HasMany
    {
        return $this->hasMany(ConsultationAssignment::class);
    }

    /**
     * @return HasMany<ConsultationDecision, $this>
     */
    public function consultationDecisions(): HasMany
    {
        return $this->hasMany(ConsultationDecision::class);
    }

    /**
     * @return HasMany<ProgramPool, $this>
     */
    public function programPools(): HasMany
    {
        return $this->hasMany(ProgramPool::class, 'admission_attempt_id');
    }

    /**
     * @return HasMany<ProgramSelection, $this>
     */
    public function programSelections(): HasMany
    {
        return $this->hasMany(ProgramSelection::class, 'admission_attempt_id');
    }

    /**
     * @return HasMany<ProgramFollowUp, $this>
     */
    public function programFollowUps(): HasMany
    {
        return $this->hasMany(ProgramFollowUp::class, 'admission_attempt_id');
    }

    /**
     * @return HasMany<EnrollmentStamp, $this>
     */
    public function enrollmentStamps(): HasMany
    {
        return $this->hasMany(EnrollmentStamp::class, 'admission_attempt_id');
    }

    /**
     * @return HasOne<EnrollmentStamp, $this>
     */
    public function enrollmentStamp(): HasOne
    {
        return $this->hasOne(EnrollmentStamp::class, 'admission_attempt_id')->latestOfMany();
    }

    /**
     * @return HasMany<AdmissionClearanceReceipt, $this>
     */
    public function clearanceReceipts(): HasMany
    {
        return $this->hasMany(AdmissionClearanceReceipt::class, 'admission_attempt_id');
    }

    /**
     * @return HasOne<AdmissionClearanceReceipt, $this>
     */
    public function latestClearanceReceipt(): HasOne
    {
        return $this->hasOne(AdmissionClearanceReceipt::class, 'admission_attempt_id')->latestOfMany();
    }

    /**
     * @return HasMany<EnrollmentSheetHandoffReceipt, $this>
     */
    public function sheetHandoffReceipts(): HasMany
    {
        return $this->hasMany(EnrollmentSheetHandoffReceipt::class, 'admission_attempt_id');
    }

    /**
     * @return HasOne<EnrollmentSheetHandoffReceipt, $this>
     */
    public function latestSheetHandoffReceipt(): HasOne
    {
        return $this->hasOne(EnrollmentSheetHandoffReceipt::class, 'admission_attempt_id')->latestOfMany();
    }

    /**
     * @return HasMany<ApplicantAccessChallenge, $this>
     */
    public function accessChallenges(): HasMany
    {
        return $this->hasMany(ApplicantAccessChallenge::class, 'admission_attempt_id');
    }

    /**
     * @return HasOne<ApplicantAccessChallenge, $this>
     */
    public function accessChallenge(): HasOne
    {
        return $this->hasOne(ApplicantAccessChallenge::class, 'admission_attempt_id')->latestOfMany();
    }

    /**
     * Whether this attempt's recorded intake window requires Registrar acceptance
     * prior to exam scheduling/sitting. Fails closed (true) when provenance is missing
     * or belongs to a different cycle.
     */
    public function requiresAcceptanceForExamScheduling(): bool
    {
        if ($this->application_window_id === null) {
            return true;
        }

        $window = $this->relationLoaded('applicationWindow')
            ? $this->getRelation('applicationWindow')
            : $this->applicationWindow()->first();

        if (! $window instanceof ApplicationWindow
            || (int) $window->academic_cycle_id !== (int) $this->academic_cycle_id) {
            return true;
        }

        return $window->requiresAcceptanceForExamScheduling();
    }

    /**
     * Single scheduling/exam-booking eligibility gate (GF-06 + per-intake policy).
     * Authorized demographic amendment while accepted keeps this true — no retake.
     * Reconsider -> pending keeps false unless the attempt's recorded intake opted out.
     */
    public function isExamEligible(): bool
    {
        if ($this->status === self::STATUS_ACCEPTED) {
            return true;
        }

        if ($this->status === self::STATUS_PENDING) {
            return ! $this->requiresAcceptanceForExamScheduling();
        }

        return false;
    }

    /**
     * Downstream exam-sitting continuation (portal stage, schedule view, published Form 1b
     * permit, attendance/submission write boundaries, and assessment scoring for an already-held seat).
     *
     * Preserves ONLY an active assignment explicitly authorized under the attempt's current
     * window opt-in policy (`authorized_without_acceptance` + matching `authorized_window_id`),
     * so turning the gate back On never keeps an accepted-then-reconsidered pending applicant eligible
     * and never authorizes replacement bookings or new direct-assessment sessions.
     */
    public function canContinueExistingExamSitting(?ExamAssignment $assignment = null): bool
    {
        if ($this->isExamEligible()) {
            return true;
        }

        if ($this->status !== self::STATUS_PENDING || $this->getKey() === null || $this->application_window_id === null) {
            return false;
        }

        $isAuthorizedAssignment = function (ExamAssignment $candidate): bool {
            if (! $candidate->isActive()
                || $candidate->ended_at !== null
                || (int) $candidate->admission_attempt_id !== (int) $this->getKey()
                || ! (bool) $candidate->authorized_without_acceptance
                || (int) $candidate->authorized_window_id !== (int) $this->application_window_id) {
                return false;
            }

            $session = $candidate->relationLoaded('examSession')
                ? $candidate->examSession
                : $candidate->examSession()->first(['id', 'academic_cycle_id']);

            return $session !== null && (int) $session->academic_cycle_id === (int) $this->academic_cycle_id;
        };

        if ($assignment !== null) {
            return $isAuthorizedAssignment($assignment);
        }

        $assignments = $this->relationLoaded('examAssignments')
            ? $this->examAssignments
            : $this->examAssignments()->with('examSession:id,academic_cycle_id')->get();

        return $assignments->contains($isAuthorizedAssignment);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWhereExamEligible(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('admission_attempts.status', self::STATUS_ACCEPTED)
                ->orWhere(function (Builder $pending): void {
                    $pending->where('admission_attempts.status', self::STATUS_PENDING)
                        ->whereExists(function ($sub): void {
                            $sub->selectRaw('1')
                                ->from('application_windows')
                                ->whereColumn('application_windows.id', 'admission_attempts.application_window_id')
                                ->whereColumn('application_windows.academic_cycle_id', 'admission_attempts.academic_cycle_id')
                                ->where('application_windows.exam_scheduling_requires_acceptance', false);
                        });
                });
        });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWhereExamSittingEligible(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereExamEligible()
                ->orWhere(function (Builder $pendingWithBooking): void {
                    $pendingWithBooking->where('admission_attempts.status', self::STATUS_PENDING)
                        ->whereNotNull('admission_attempts.application_window_id')
                        ->whereExists(function ($sub): void {
                            $sub->selectRaw('1')
                                ->from('exam_assignments')
                                ->join('exam_sessions', 'exam_sessions.id', '=', 'exam_assignments.exam_session_id')
                                ->whereColumn('exam_assignments.admission_attempt_id', 'admission_attempts.id')
                                ->whereColumn('exam_sessions.academic_cycle_id', 'admission_attempts.academic_cycle_id')
                                ->where('exam_assignments.authorized_without_acceptance', true)
                                ->whereColumn('exam_assignments.authorized_window_id', 'admission_attempts.application_window_id')
                                ->whereIn('exam_assignments.status', ExamAssignment::ACTIVE_STATUSES)
                                ->whereNull('exam_assignments.ended_at');
                        });
                });
        });
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }
}
