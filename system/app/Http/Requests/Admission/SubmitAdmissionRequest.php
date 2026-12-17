<?php

namespace App\Http\Requests\Admission;

use App\Admission\Data\AdmissionIntakeData;
use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use App\Admission\Support\AdmissionEducationFields;
use App\Admission\Queries\EducationCatalogIntake;
use App\Admission\Support\GwaScaleNormalizer;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Setup\Services\IntakeFieldPolicyRegistry;
use App\Support\Media\DocumentStorageMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitAdmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $catalogIntakeEnabled = app(EducationCatalogIntake::class)->enabled();
        $rules = [
            'academic_cycle_id' => ['required', 'integer', 'exists:academic_cycles,id'],
            'application_window_id' => ['required', 'integer', 'exists:application_windows,id'],
            'public_policy_id' => [
                'bail', 'required', 'integer', 'min:1',
                Rule::exists('public_policies', 'id')->where(fn ($query) => $query->where('institution_id', (int) Institution::current()->id)),
            ],
            'public_policy_revision_id' => ['bail', 'required', 'integer', 'min:1'],
            'public_policy_revision_digest' => ['bail', 'required', 'string', 'size:64', 'regex:/\A[a-f0-9]{64}\z/'],
            'first_name' => ['required', 'string', 'max:120'],
            'middle_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'suffix' => ['nullable', 'string', 'max:32'],
            'birthdate' => ['required', 'date', 'before:today'],
            'sex' => ['required', Rule::in(['male', 'female'])],
            'applicant_type' => ['required', Rule::in(['new', 'transferee', 'als'])],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'last_school_enrolled' => ['nullable', 'string', 'max:255'],
            'strand' => ['required', 'string', 'max:255'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
            'zip_code' => ['nullable', 'string', 'max:32'],
            'program_preference_1' => [
                'required',
                'string',
                'max:32',
                Rule::exists('programs', 'code')->where(fn ($q) => $q->where('is_active', true)->where('institution_id', (int) Institution::current()?->id)->where('is_admission_offered', true)),
            ],
            'program_preference_2' => [
                'required',
                'string',
                'max:32',
                'different:program_preference_1',
                Rule::exists('programs', 'code')->where(fn ($q) => $q->where('is_active', true)->where('institution_id', (int) Institution::current()?->id)->where('is_admission_offered', true)),
            ],
            'indigenous_peoples_status' => ['required', 'string', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'cultural_minority_group' => [
                'exclude_unless:indigenous_peoples_status,yes',
                'nullable',
                'string',
                'max:255',
            ],
            'lrn' => ['nullable', 'string', 'regex:/\A[0-9]{12}\z/'],
            'place_of_birth' => ['nullable', 'string', 'max:255'],
            'citizenship' => ['nullable', 'string', 'max:100'],
            'religion' => ['nullable', 'string', 'max:100'],
            'campus_preference_1' => ['nullable', Rule::in(['Tagudin'])],
            'campus_preference_2' => ['nullable', Rule::in(['Sta. Maria', 'Narvacan', 'Santiago', 'Main Campus', 'Cervantes', 'Candon'])],
            'pwd_status' => ['required', 'string', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'solo_parent_status' => ['required', 'string', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'four_ps_status' => ['required', 'string', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'gwa_scale' => ['nullable', 'string', Rule::in(GwaScaleNormalizer::allowedScales())],
            'gwa' => [
                'nullable',
                'numeric',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    $scale = (string) ($this->input('gwa_scale') ?: GwaScaleNormalizer::SCALE_PERCENTAGE_100);
                    if (! GwaScaleNormalizer::isValidValueForScale((float) $value, $scale)) {
                        $fail('Enter a valid GWA for the selected grading scale ('.GwaScaleNormalizer::scaleLabel($scale).').');
                    }
                },
            ],
            'terms_accepted' => ['accepted'],
        ];
        $rules = array_replace(
            $rules,
            AdmissionEducationFields::rules((string) $this->input('applicant_type', 'new')),
        );

        if (DocumentStorageMode::enabled()) {
            $rules += [
                'document_draft_id' => ['nullable', 'uuid'],
                'app_operation_id' => ['required', 'uuid'],
                'photo_selection_receipt_id' => ['nullable', 'integer', 'min:1'],
                'documents' => ['sometimes', 'array', 'max:10'],
                'documents.*' => ['array:requirement_id,handle,expected_policy_revision'],
                'documents.*.requirement_id' => ['required', 'integer', 'min:1', 'distinct'],
                'documents.*.handle' => ['required', 'string', 'max:128', 'distinct'],
                'documents.*.expected_policy_revision' => ['required', 'integer', 'min:1'],
            ];
        } else {
            $rules += [
                'document_draft_id' => ['prohibited'],
                'app_operation_id' => ['prohibited'],
                'photo_selection_receipt_id' => ['prohibited'],
                'documents' => ['prohibited'],
            ];
        }

        $institution = Institution::query()->orderBy('id')->first();
        $cycleId = $this->input('academic_cycle_id');
        if ($institution !== null && $cycleId) {
            $cycle = AcademicCycle::query()->where('institution_id', $institution->id)->find($cycleId);
            if ($cycle !== null) {
                $fieldRules = app(IntakeFieldPolicyRegistry::class)->compiledRulesForCycle($institution, $cycle);

                foreach ($fieldRules as $fieldKey => $requirementLevel) {
                    $inputKey = $this->inputKeyForPolicy($fieldKey);
                    if (in_array($inputKey, ['strand', 'program_preference_1', 'program_preference_2'], true) || ! isset($rules[$inputKey])) {
                        continue;
                    }
                    if (! $requirementLevel->isEnabled()) {
                        $rules[$inputKey] = ['prohibited'];

                        continue;
                    }
                    if ($inputKey !== 'email') {
                        $rules[$inputKey][0] = $requirementLevel->isRequired() ? 'required' : 'nullable';
                    }
                }
            }
        }
        $rules = array_replace($rules, AdmissionEducationFields::rules((string) $this->input('applicant_type', ''), true));
        if ($catalogIntakeEnabled) {
            $applicantType = (string) $this->input('applicant_type', '');
            if ($applicantType === 'als') {
                $rules['education_catalog_entry_id'] = ['prohibited'];
                $rules['education_catalog_entry_version'] = ['prohibited'];
                $rules['education_catalog_choice'] = ['prohibited'];
            } else {
                $rules['education_catalog_entry_id'] = ['nullable', 'integer', 'min:1'];
                $rules['education_catalog_entry_version'] = ['nullable', 'integer', 'min:1'];
                $rules['education_catalog_choice'] = ['nullable', Rule::in(['listed', 'other'])];
                if ($applicantType === 'new') {
                    $rules['education_catalog_entry_id'][0] = 'required';
                    $rules['education_catalog_entry_version'][0] = 'required';
                    $rules['education_catalog_choice'][0] = 'required';
                    $rules['education_catalog_choice'][] = Rule::in(['listed']);
                } elseif ($applicantType === 'transferee') {
                    $rules['education_catalog_choice'][0] = 'required';
                    $rules['education_catalog_entry_id'][] = 'required_if:education_catalog_choice,listed';
                    $rules['education_catalog_entry_version'][] = 'required_if:education_catalog_choice,listed';
                    $rules['strand'][] = 'required_if:education_catalog_choice,other';
                }
            }
        }
        if ($this->input('applicant_type') === 'new' && ! $catalogIntakeEnabled) {
            $rules['strand'][] = Rule::in(AdmissionEducationFields::newApplicantShsValues());
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'terms_accepted.accepted' => 'You must read and agree to the Privacy Policy to submit an application.',
            'program_preference_1.required' => 'Select your first program preference.',
            'indigenous_peoples_status.required' => 'Please select an option for Member of Cultural Minority.',
            'pwd_status.required' => 'Please select an option for Person with Disability status.',
            'solo_parent_status.required' => 'Please select an option for Solo Parent status.',
            'four_ps_status.required' => 'Please select an option for 4Ps Beneficiary status.',
        ];
    }

    public function toIntakeData(): AdmissionIntakeData
    {
        $validated = $this->validated();
        $prefs = array_values(array_filter([
            $this->string('program_preference_1')->toString(),
            $this->string('program_preference_2')->toString(),
        ], fn ($v) => is_string($v) && $v !== ''));

        return new AdmissionIntakeData(
            firstName: $this->string('first_name')->toString(),
            lastName: $this->string('last_name')->toString(),
            birthdate: $this->string('birthdate')->toString(),
            sex: $this->string('sex')->toString(),
            contactEmail: $this->string('email')->toString(),
            applicantType: $this->string('applicant_type')->toString() ?: 'new',
            programPreferenceCodes: $prefs,
            middleName: $this->input('middle_name'),
            suffix: $this->input('suffix'),
            contactPhone: $this->input('phone'),
            lastSchoolEnrolled: $this->input('last_school_enrolled'),
            strand: $this->input('strand'),
            addressLine: $this->input('address_line'),
            city: $this->input('city'),
            province: $this->input('province'),
            zipCode: $this->input('zip_code'),
            termsAccepted: $this->boolean('terms_accepted'),
            publicPolicyId: $this->integer('public_policy_id'),
            publicPolicyRevisionId: $this->integer('public_policy_revision_id'),
            publicPolicyRevisionDigest: $this->string('public_policy_revision_digest')->toString(),
            gwa: $this->filled('gwa') ? (float) $this->input('gwa') : null,
            gwaScale: $this->filled('gwa_scale') ? $this->string('gwa_scale')->toString() : null,
            indigenousPeoplesStatus: $this->filled('indigenous_peoples_status') ? (string) $this->input('indigenous_peoples_status') : null,
            culturalMinorityGroup: ($this->input('indigenous_peoples_status') === 'yes') ? ($this->filled('cultural_minority_group') ? (string) $this->input('cultural_minority_group') : null) : null,
            pwdStatus: $this->filled('pwd_status') ? (string) $this->input('pwd_status') : null,
            soloParentStatus: $this->filled('solo_parent_status') ? (string) $this->input('solo_parent_status') : null,
            fourPsStatus: $this->filled('four_ps_status') ? (string) $this->input('four_ps_status') : null,
            lrn: $this->filled('lrn') ? (string) $this->input('lrn') : null,
            placeOfBirth: $this->input('place_of_birth'),
            citizenship: $this->input('citizenship'),
            religion: $this->input('religion'),
            campusPreference2: $this->input('campus_preference_2'),
            shsCompletionStatus: $validated['shs_completion_status'] ?? null,
            shsSchoolAddress: $validated['shs_school_address'] ?? null,
            shsCompletionMonth: isset($validated['shs_completion_month']) ? (int) $validated['shs_completion_month'] : null,
            shsCompletionYear: isset($validated['shs_completion_year']) ? (int) $validated['shs_completion_year'] : null,
            priorSchoolAddress: $validated['prior_school_address'] ?? null,
            priorAttendedMonth: isset($validated['prior_attended_month']) ? (int) $validated['prior_attended_month'] : null,
            priorAttendedYear: isset($validated['prior_attended_year']) ? (int) $validated['prior_attended_year'] : null,
            alsProviderName: $validated['als_provider_name'] ?? null,
            alsProviderAddress: $validated['als_provider_address'] ?? null,
            alsCompletionMonth: isset($validated['als_completion_month']) ? (int) $validated['als_completion_month'] : null,
            alsCompletionYear: isset($validated['als_completion_year']) ? (int) $validated['als_completion_year'] : null,
            educationCatalogEntryId: isset($validated['education_catalog_entry_id']) ? (int) $validated['education_catalog_entry_id'] : null,
            educationCatalogEntryVersion: isset($validated['education_catalog_entry_version']) ? (int) $validated['education_catalog_entry_version'] : null,
            educationCatalogChoice: $validated['education_catalog_choice'] ?? null,
        );
    }

    private function inputKeyForPolicy(string $fieldKey): string
    {
        return match ($fieldKey) {
            'contact_email' => 'email',
            'contact_phone' => 'phone',
            'course_preference_1' => 'program_preference_1',
            'course_preference_2' => 'program_preference_2',
            'course_preference_3' => 'program_preference_3',
            default => $fieldKey,
        };
    }
}
