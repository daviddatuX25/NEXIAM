<?php

namespace App\Http\Requests\Setup;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DecisionSupportWorkspaceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'program_id' => ['sometimes', 'string', 'max:100'],
            'program' => ['sometimes', 'string', 'max:100'],
            'cycle_id' => ['sometimes', 'string', 'max:100'],
            'cycle' => ['sometimes', 'string', 'max:100'],
            'tab' => ['sometimes', 'in:tools,notes,discussion'],
            'tool' => ['sometimes', 'in:benchmarks'],
            'note_id' => ['sometimes', 'integer', 'min:1'],
            'return_to' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'governance_thread_id' => ['nullable', 'integer', 'min:1', 'required_with:governance_benchmark_revision_id,governance_quota_change_id'],
            'governance_topic' => ['nullable', 'in:benchmark,quota,advising'],
            'governance_benchmark_revision_id' => ['nullable', 'integer', 'min:1'],
            'governance_quota_change_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
