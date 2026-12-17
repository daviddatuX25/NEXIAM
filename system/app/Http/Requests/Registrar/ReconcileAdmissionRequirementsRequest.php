<?php

namespace App\Http\Requests\Registrar;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReconcileAdmissionRequirementsRequest extends FormRequest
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
            'expected_version' => ['required', 'integer', 'min:1'],
            'previous_set_id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:2000', 'not_regex:/\A\s*\z/u'],
            'idempotency_key' => ['required', 'uuid'],
        ];
    }
}
