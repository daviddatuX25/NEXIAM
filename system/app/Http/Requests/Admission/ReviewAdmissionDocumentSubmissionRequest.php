<?php

namespace App\Http\Requests\Admission;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewAdmissionDocumentSubmissionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return \App\Support\Media\DocumentStorageMode::enabled() && $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'expected_attempt_version' => ['required', 'integer', 'min:1'],
            'set_id' => ['required', 'integer', 'min:1'],
            'item_id' => ['required', 'integer', 'min:1'],
            'submission_revision_id' => ['required', 'integer', 'min:1'],
            'expected_review_id' => ['present', 'nullable', 'integer', 'min:1'],
            'outcome' => ['required', Rule::in(['acceptable_copy', 'correction_needed'])],
            'applicant_instruction' => ['required_if:outcome,correction_needed', 'nullable', 'string', 'max:2000', 'not_regex:/\A\s*\z/u'],
            'idempotency_key' => ['required', 'uuid'],
        ];
    }
}
