<?php

namespace App\Admission\Actions;

use App\Admission\Support\AdmissionEducationFields;
use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use App\Admission\Support\ApplicantReference;
use App\Admission\Support\ApplicantReferenceResolver;
use App\Admission\Support\NormalizedIdentityKey;
use App\Admission\Support\ReferenceCodeGenerator;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\ApplicantIdentity;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\User;
use App\Testing\PracticeWorkspace;
use Carbon\Carbon;
use RuntimeException;

final class CreateAdmissionAttempt
{
    public function __construct(
        private readonly ReferenceCodeGenerator $referenceCodeGenerator,
        private readonly RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(
        Institution $institution,
        AcademicCycle $cycle,
        ?ApplicationWindow $window,
        array $payload,
        User $actor,
    ): AdmissionAttempt {
        $firstName = (string) ($payload['first_name'] ?? '');
        $lastName = (string) ($payload['last_name'] ?? '');
        $middleName = filled($payload['middle_name'] ?? null) ? (string) $payload['middle_name'] : null;
        $birthdate = Carbon::parse($payload['birthdate'] ?? null)->format('Y-m-d');
        $sex = strtolower((string) ($payload['sex'] ?? ''));

        if (! in_array($sex, ['male', 'female'], true)) {
            throw new RuntimeException('Sex must be male or female.');
        }

        $payload['applicant_type'] = (string) ($payload['applicant_type'] ?? 'new');
        AdmissionEducationFields::validateNew($payload);
        $isAls = $payload['applicant_type'] === 'als';
        $programCode = (string) ($payload['course_preference_1'] ?? '');
        $program2Code = (string) ($payload['course_preference_2'] ?? '');
        if ($programCode === '' || $program2Code === '' || $programCode === $program2Code || (! $isAls && ! filled($payload['strand'] ?? null))) {
            throw new RuntimeException('Two distinct program preferences and a strand for non-ALS applicants are required.');
        }
        $programCodes = [$programCode, $program2Code];
        $offeredProgramCount = Program::query()
            ->where('institution_id', $institution->id)
            ->whereIn('code', $programCodes)
            ->where('is_active', true)
            ->where('is_admission_offered', true)
            ->count();
        if ($offeredProgramCount !== 2) {
            throw new RuntimeException('Every program preference must be active and offered for admission at this institution.');
        }
        if (filled($payload['lrn'] ?? null) && (! is_string($payload['lrn']) || ! preg_match('/\A[0-9]{12}\z/', $payload['lrn']))) {
            throw new RuntimeException('LRN must be supplied as a 12-digit string.');
        }

        $workspace = app(PracticeWorkspace::class);
        $workspace->assertWritable();

        $identity = ApplicantIdentity::query()->firstOrCreate(
            [
                'institution_id' => $institution->id,
                'normalized_key' => $workspace->normalizedKey(NormalizedIdentityKey::make($firstName, $lastName, $birthdate, $sex, $middleName)),
            ],
            [
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'suffix' => filled($payload['suffix'] ?? null) ? (string) $payload['suffix'] : null,
                'birthdate' => $birthdate,
                'sex' => $sex,
                'email' => filled($payload['contact_email'] ?? null) ? (string) $payload['contact_email'] : null,
                'phone' => filled($payload['contact_phone'] ?? null) ? (string) $payload['contact_phone'] : null,
                'lrn' => filled($payload['lrn'] ?? null) ? (string) $payload['lrn'] : null,
                'place_of_birth' => $payload['place_of_birth'] ?? null,
                'citizenship' => $payload['citizenship'] ?? null,
                'religion' => $payload['religion'] ?? null,
            ],
        );
        $identity = ApplicantIdentity::query()->whereKey($identity->id)->lockForUpdate()->firstOrFail();
        $identityUpdates = array_filter([
            'email' => $payload['contact_email'] ?? null,
            'phone' => $payload['contact_phone'] ?? null,
            'lrn' => $payload['lrn'] ?? null,
            'place_of_birth' => $payload['place_of_birth'] ?? null,
            'citizenship' => $payload['citizenship'] ?? null,
            'religion' => $payload['religion'] ?? null,
            'campus_preference_2' => $payload['campus_preference_2'] ?? null,
        ], fn (mixed $value): bool => filled($value));
        $identity->fill([
            ...$identityUpdates,
            'campus_preference_1' => 'Tagudin',
        ])->save();

        $referenceCode = filled($payload['applicant_number'] ?? null) ? trim((string) $payload['applicant_number']) : null;
        if ($referenceCode !== null) {
            $sequence = ApplicantReference::extractSequence($referenceCode, $cycle);
            if (ctype_digit($referenceCode) && $sequence !== null) {
                $referenceCode = ApplicantReference::format($cycle, $sequence);
            } else {
                $referenceCode = ApplicantReferenceResolver::normalizeForCycle($cycle, $referenceCode, (int) $institution->id);
            }
        }
        if ($referenceCode === null || AdmissionAttempt::query()->where('reference_code', $referenceCode)->exists()) {
            $referenceCode = $this->referenceCodeGenerator->next($cycle);
        }

        $indigenousPeoplesStatus = filled($payload['indigenous_peoples_status'] ?? null) ? (string) $payload['indigenous_peoples_status'] : null;
        $pwdStatus = filled($payload['pwd_status'] ?? null) ? (string) $payload['pwd_status'] : null;
        $soloParentStatus = filled($payload['solo_parent_status'] ?? null) ? (string) $payload['solo_parent_status'] : null;
        $fourPsStatus = filled($payload['four_ps_status'] ?? null) ? (string) $payload['four_ps_status'] : null;
        if ($indigenousPeoplesStatus === null || $pwdStatus === null || $soloParentStatus === null || $fourPsStatus === null) {
            throw new RuntimeException('An explicit response (Yes, No, or Prefer not to disclose) is required for each status declaration.');
        }
        $attempt = AdmissionAttempt::query()->create([
            'applicant_identity_id' => $identity->id,
            'institution_id' => $institution->id,
            'academic_cycle_id' => $cycle->id,
            'application_window_id' => $window?->id,
            'reference_code' => $referenceCode,
            'status' => AdmissionAttempt::STATUS_ACCEPTED,
            'preferred_program_code' => $programCode,
            'program_preference_1_code' => $programCode,
            'program_preference_2_code' => $program2Code,
            'applicant_type' => $payload['applicant_type'],
            'last_school_enrolled' => $payload['last_school_enrolled'] ?? null,
            'strand' => filled($payload['strand'] ?? null) ? (string) $payload['strand'] : null,
            ...AdmissionEducationFields::snapshot($payload),
            'lrn' => filled($payload['lrn'] ?? null) ? (string) $payload['lrn'] : null,
            'place_of_birth' => filled($payload['place_of_birth'] ?? null) ? $payload['place_of_birth'] : null,
            'citizenship' => filled($payload['citizenship'] ?? null) ? $payload['citizenship'] : null,
            'religion' => filled($payload['religion'] ?? null) ? $payload['religion'] : null,
            'campus_preference_1' => 'Tagudin',
            'campus_preference_2' => filled($payload['campus_preference_2'] ?? null) ? $payload['campus_preference_2'] : null,
            'gwa' => null,
            'contact_email' => filled($payload['contact_email'] ?? null) ? (string) $payload['contact_email'] : null,
            'contact_phone' => filled($payload['contact_phone'] ?? null) ? (string) $payload['contact_phone'] : null,
            'address_line' => $payload['address_line'] ?? null,
            'city' => $payload['city'] ?? null,
            'province' => $payload['province'] ?? null,
            'zip_code' => $payload['zip_code'] ?? null,
            'indigenous_peoples_status' => $indigenousPeoplesStatus,
            'cultural_minority_group' => ApplicantStatusDeclarationResponse::normalizeCulturalMinorityGroup(
                $indigenousPeoplesStatus,
                $payload['cultural_minority_group'] ?? null,
            ),
            'pwd_status' => $pwdStatus,
            'solo_parent_status' => $soloParentStatus,
            'four_ps_status' => $fourPsStatus,
            'payload' => array_diff_key($payload, array_flip([
                ...AdmissionEducationFields::EDUCATION_FIELDS,
                'indigenous_peoples_status',
                'cultural_minority_group',
                'pwd_status',
                'solo_parent_status',
                'four_ps_status',
                'lrn',
                'place_of_birth',
                'citizenship',
                'religion',
                'campus_preference_1',
                'campus_preference_2',
                'course_preference_3',
                'program_preference_3_code',
            ])),
            'version' => 1,
            'accepted_at' => now(),
        ]);
        app(EnsureAttemptRequirementChecklist::class)->handle($attempt, $actor);

        $this->recordAuditEvent->handle('admission.attempt_imported', [
            'attempt_id' => $attempt->id,
            'reference_code' => $referenceCode,
            'identity_id' => $identity->id,
        ], (string) $actor->id);

        return $attempt;
    }
}
