<?php

namespace App\Http\Requests\Setup;

use App\Support\Media\DocumentStorageMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentReferenceSampleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return DocumentStorageMode::enabled() && $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['withdraw' => $this->routeIs('setup.requirements.sample.withdraw')]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'expected_version' => ['required', 'integer', 'min:1'],
            'expected_policy_revision' => ['present', 'nullable', 'integer', 'min:1'],
            'predecessor_sample_revision_id' => ['present', 'required_if:withdraw,true', 'nullable', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'uuid'],
            'caption' => ['required_unless:withdraw,true', 'nullable', 'string', 'max:160'],
            'content_attestation' => [
                'required_unless:withdraw,true',
                'nullable',
                Rule::in(DocumentStorageMode::allowsSyntheticSampleContent()
                    ? ['blank', 'synthetic', 'approved_redacted']
                    : ['blank', 'approved_redacted']),
            ],
            'withdraw' => ['sometimes', 'boolean'],
            'file' => ['required_unless:withdraw,true', 'nullable', 'file', 'max:5120'],
        ];
    }
}
