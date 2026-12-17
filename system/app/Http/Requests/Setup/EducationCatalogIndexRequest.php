<?php

namespace App\Http\Requests\Setup;

use Illuminate\Validation\Rule;

final class EducationCatalogIndexRequest extends EducationCatalogRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:120'],
            'discipline_code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'qualification_level' => ['sometimes', 'nullable', Rule::in(['bachelor', 'associate', 'diploma', 'postgraduate', 'other'])],
            'selectable' => ['sometimes', 'nullable', Rule::in(['all', 'yes', 'no'])],
            'status' => ['sometimes', 'nullable', Rule::in(['all', 'active', 'inactive'])],
            'sort' => ['sometimes', 'nullable', Rule::in(['name', 'discipline'])],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
