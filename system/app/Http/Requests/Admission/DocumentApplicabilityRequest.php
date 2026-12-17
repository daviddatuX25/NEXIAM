<?php

namespace App\Http\Requests\Admission;

use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DocumentApplicabilityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return \App\Support\Media\DocumentStorageMode::enabled();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'academic_cycle_id' => ['required', 'integer', 'min:1'],
            'application_window_id' => ['required', 'integer', 'min:1'],
            'applicant_type' => ['required', Rule::in(['new', 'transferee', 'als'])],
            'indigenous_peoples_status' => ['nullable', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'pwd_status' => ['nullable', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'solo_parent_status' => ['nullable', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'four_ps_status' => ['nullable', Rule::enum(ApplicantStatusDeclarationResponse::class)],
        ];
    }
}
