<?php

namespace App\Http\Requests\Admission;

use App\Admission\Enums\ApplicantStatusDeclarationResponse;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StageAdmissionDocumentRequest extends FormRequest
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
            'document_draft_id' => ['required_without:item_id', 'nullable', 'uuid'],
            'operation_id' => ['required', 'uuid'],
            'requirement_id' => ['required', 'integer', 'min:1'],
            'expected_policy_revision' => ['required', 'integer', 'min:1'],
            'expected_attempt_version' => ['required_with:item_id', 'integer', 'min:1'],
            'set_id' => ['required_with:item_id', 'integer', 'min:1'],
            'item_id' => ['sometimes', 'integer', 'min:1'],
            'predecessor_submission_id' => ['nullable', 'integer', 'min:1'],
            'file' => ['required', 'file', 'max:5120'],
            'applicant_type' => ['required_without:item_id', Rule::in(['new', 'transferee', 'als'])],
            'indigenous_peoples_status' => ['nullable', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'pwd_status' => ['nullable', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'solo_parent_status' => ['nullable', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'four_ps_status' => ['nullable', Rule::enum(ApplicantStatusDeclarationResponse::class)],
            'public_policy_id' => ['required_without:item_id', 'integer', 'min:1'],
            'public_policy_revision_id' => ['required_without:item_id', 'integer', 'min:1'],
            'public_policy_revision_digest' => ['required_without:item_id', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
        ];
    }
}
