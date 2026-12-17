<?php

namespace App\Http\Requests\Setup;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class PreviewSyntheticBenchmarkProfilesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $metrics = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];
        $categories = ['not', 'less', 'good', 'highly'];
        $rules = [
            'source_revision_identity' => ['required', 'string', 'uuid', 'lowercase'],
            'settings' => ['required', 'array:pathway,include_synthetic_education,mixed_patterns'],
            'settings.pathway' => ['required', 'string', Rule::in(['new', 'transferee', 'als', 'unknown'])],
            'settings.include_synthetic_education' => ['required', 'boolean'],
            'settings.mixed_patterns' => ['present', 'array', 'list', 'max:32'],
            'settings.mixed_patterns.*' => ['required', 'array:name,categories,education_category'],
            'settings.mixed_patterns.*.name' => ['sometimes', 'string', 'max:255'],
            'settings.mixed_patterns.*.categories' => ['required', 'array:'.implode(',', $metrics)],
            'settings.mixed_patterns.*.education_category' => ['sometimes', 'nullable', 'string', Rule::in($categories)],
        ];
        foreach ($metrics as $metric) {
            $rules['settings.mixed_patterns.*.categories.'.$metric] = ['required', 'string', Rule::in($categories)];
        }

        return $rules;
    }
}
