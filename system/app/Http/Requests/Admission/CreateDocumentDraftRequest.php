<?php

namespace App\Http\Requests\Admission;

use App\Support\Media\DocumentStorageMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateDocumentDraftRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return DocumentStorageMode::enabled();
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
            'public_policy_id' => ['required', 'integer', 'min:1'],
            'public_policy_revision_id' => ['required', 'integer', 'min:1'],
            'public_policy_revision_digest' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'terms_accepted' => ['accepted'],
        ];
    }
}
