<?php

declare(strict_types=1);

namespace App\Http\Requests\Admission;

use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use App\Admission\Queries\EducationCatalogIntake;
use App\Models\Foundation\Institution;
use App\Admission\Support\AdmissionEducationFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreAdminAdmissionRequest extends FormRequest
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
        $institution = Institution::current();
        $institutionId = (int) ($institution?->id ?? 0);

        $rules = [
            'first_name' => ['required', 'string', 'max:120'],
            'middle_name' => ['nullable', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'suffix' => ['nullable', 'string', 'max:32'],
            'birthdate' => ['required', 'date', 'before:today'],
            'sex' => ['required', Rule::in(['male', 'female'])],
            'applicant_type' => ['required', Rule::in(['new', 'transferee', 'als'])],
            'email' => ['nullable', 'email', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'last_school_enrolled' => ['nullable', 'string', 'max:255'],
            'strand' => ['nullable', 'string', 'max:255'],
            'lrn' => ['nullable', 'string', 'regex:/\A[0-9]{12}\z/'],
            'place_of_birth' => ['nullable', 'string', 'max:255'],
            'citizenship' => ['nullable', 'string', 'max:100'],
            'religion' => ['nullable', 'string', 'max:100'],
            'campus_preference_1' => ['nullable', Rule::in(['Tagudin'])],
            'campus_preference_2' => ['nullable', Rule::in(['Sta. Maria', 'Narvacan', 'Santiago', 'Main Campus', 'Cervantes', 'Candon'])],
            'address_line' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
            'zip_code' => ['nullable', 'string', 'max:32'],
            'program_preference_1_code' => [
                'required',
                'string',
                'max:32',
                Rule::exists('programs', 'code')->where(fn ($q) => $q->where('is_active', true)->where('institution_id', $institutionId)->where('is_admission_offered', true)),
            ],
            'program_preference_2_code' => [
                'required',
                'string',
                'max:32',
                'different:program_preference_1_code',
                Rule::exists('programs', 'code')->where(fn ($q) => $q->where('is_active', true)->where('institution_id', $institutionId)->where('is_admission_offered', true)),
            ],
            'status' => ['nullable', Rule::in(['pending', 'accepted'])],
            'complete_documents' => ['sometimes', 'boolean'],
            'verified_requirement_ids' => ['sometimes', 'array'],
            'verified_requirement_ids.*' => [
                'integer',
                Rule::exists('intake_requirements', 'id')->where(
                    fn ($q) => $q->where('institution_id', $institutionId)->where('is_active', true),
                ),
            ],
            'correction_notes' => ['nullable', 'string', 'max:2000'],
            'indigenous_peoples_status' => ['required', 'string', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'cultural_minority_group' => [
                'exclude_unless:indigenous_peoples_status,yes',
                'nullable',
                'string',
                'max:255',
            ],
            'pwd_status' => ['required', 'string', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'solo_parent_status' => ['required', 'string', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'four_ps_status' => ['required', 'string', Rule::enum(ApplicantStatusDeclarationResponse::class)],
        ];
        $rules = array_replace($rules, AdmissionEducationFields::rules((string) $this->input('applicant_type', ''), true));
        if (app(EducationCatalogIntake::class)->enabled()) {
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

        return $rules;
    }
}
