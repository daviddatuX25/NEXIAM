<?php

namespace App\Http\Requests\Setup;

final class SetEducationCatalogLifecycleRequest extends EducationCatalogRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'selected_ids' => ['required', 'array', 'min:1'],
            'selected_ids.*' => ['required', 'integer', 'min:1'],
            'expected_versions' => ['required', 'array'],
            'expected_versions.*' => ['required', 'integer', 'min:1'],
            'active' => ['required', 'boolean'],
            'idempotency_key' => ['required', 'string', 'max:128'],
        ];
    }
}
