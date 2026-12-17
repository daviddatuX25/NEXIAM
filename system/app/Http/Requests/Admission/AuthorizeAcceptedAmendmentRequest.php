<?php

namespace App\Http\Requests\Admission;

use App\Admission\Queries\EducationCatalogIntake;
use App\Admission\Support\AdmissionEducationFields;
use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Foundation\Program;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AuthorizeAcceptedAmendmentRequest extends FormRequest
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
        /** @var AdmissionAttempt|null $attempt */
        $attempt = $this->route('attempt');

        $rules = [
            'expected_version' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:2000'],
            'identity_first_name' => ['nullable', 'string', 'max:120'],
            'identity_middle_name' => ['nullable', 'string', 'max:120'],
            'identity_last_name' => ['nullable', 'string', 'max:120'],
            'identity_suffix' => ['nullable', 'string', 'max:32'],
            'identity_birthdate' => ['nullable', 'date'],
            'identity_sex' => ['nullable', Rule::in(['male', 'female'])],
            'identity_email' => ['nullable', 'email', 'max:255'],
            'identity_phone' => ['nullable', 'string', 'max:64'],
            'lrn' => ['nullable', 'string', 'regex:/\A[0-9]{12}\z/'],
            'place_of_birth' => ['nullable', 'string', 'max:255'],
            'citizenship' => ['nullable', 'string', 'max:100'],
            'religion' => ['nullable', 'string', 'max:100'],
            'campus_preference_1' => ['nullable', Rule::in(['Tagudin'])],
            'campus_preference_2' => ['nullable', Rule::in(['Sta. Maria', 'Narvacan', 'Santiago', 'Main Campus', 'Cervantes', 'Candon'])],
            'preferred_program_code' => ['nullable', 'string', 'max:32'],
            'program_preference_1_code' => [
                'nullable',
                'string',
                'max:32',
                Rule::exists('programs', 'code')->where(fn ($q) => $q->where('institution_id', (int) ($attempt?->institution_id ?? 0))->where('is_active', true)->where('is_admission_offered', true)),
            ],
            'program_preference_2_code' => [
                'nullable',
                'string',
                'max:32',
                'different:program_preference_1_code',
                Rule::exists('programs', 'code')->where(fn ($q) => $q->where('institution_id', (int) ($attempt?->institution_id ?? 0))->where('is_active', true)->where('is_admission_offered', true)),
            ],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:64'],
            'applicant_type' => ['nullable', Rule::in(['new', 'transferee', 'als'])],
            'last_school_enrolled' => ['nullable', 'string', 'max:255'],
            'strand' => ['nullable', 'string', 'max:255'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
            'zip_code' => ['nullable', 'string', 'max:32'],
            'indigenous_peoples_status' => ['sometimes', 'nullable', 'string', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'cultural_minority_group' => ['sometimes', 'nullable', 'string', 'max:255'],
            'pwd_status' => ['sometimes', 'nullable', 'string', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'solo_parent_status' => ['sometimes', 'nullable', 'string', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'four_ps_status' => ['sometimes', 'nullable', 'string', Rule::enum(ApplicantStatusDeclarationResponse::class)],
        ];
        $rules = array_replace($rules, AdmissionEducationFields::rules(
            (string) $this->input('applicant_type', $attempt?->applicant_type ?? ''),
            false,
        ));
        if (app(EducationCatalogIntake::class)->enabled()) {
            $applicantType = (string) $this->input('applicant_type', $attempt?->applicant_type ?? '');
            $rules += [
                'education_catalog_entry_id' => ['nullable', 'integer', 'min:1', 'required_if:education_catalog_choice,listed'],
                'education_catalog_entry_version' => ['nullable', 'integer', 'min:1', 'required_if:education_catalog_choice,listed'],
                'education_catalog_choice' => ['nullable', Rule::in(['listed', 'other'])],
            ];
            if ($applicantType === 'als') {
                $rules['education_catalog_entry_id'] = ['prohibited'];
                $rules['education_catalog_entry_version'] = ['prohibited'];
                $rules['education_catalog_choice'] = ['prohibited'];
            } elseif ($applicantType !== 'transferee') {
                $rules['education_catalog_choice'][] = Rule::notIn(['other']);
            }
        }

        return $rules;
    }
    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $attempt = $this->route('attempt');
                if (! $attempt instanceof AdmissionAttempt) {
                    return;
                }

                $strand = trim((string) $this->input('strand', $attempt->strand));
                $firstChoice = trim((string) $this->input('program_preference_1_code', $attempt->program_preference_1_code));
                $secondChoice = trim((string) $this->input('program_preference_2_code', $attempt->program_preference_2_code));

                if ($this->input('applicant_type', $attempt->applicant_type) !== 'als' && $strand === '') {
                    $validator->errors()->add('strand', 'A nonblank strand is required.');
                }

                if ($firstChoice === '' || $secondChoice === '') {
                    $validator->errors()->add('program_preference_2_code', 'Two program preferences are required.');

                    return;
                }

                if ($firstChoice === $secondChoice) {
                    $validator->errors()->add('program_preference_2_code', 'Program preferences must be distinct.');

                    return;
                }

                $offeredProgramCount = Program::query()
                    ->where('institution_id', $attempt->institution_id)
                    ->where('is_active', true)
                    ->where('is_admission_offered', true)
                    ->whereIn('code', [$firstChoice, $secondChoice])
                    ->count();

                if ($offeredProgramCount !== 2) {
                    $validator->errors()->add('program_preference_2_code', 'Both program preferences must be active and offered at this institution.');
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function amendmentPayload(): array
    {
        $validated = $this->validated();

        if (isset($validated['identity_birthdate'])) {
            $validated['identity_birthdate'] = $this->date('identity_birthdate')?->format('Y-m-d');
        }

        return $validated;
    }
}
