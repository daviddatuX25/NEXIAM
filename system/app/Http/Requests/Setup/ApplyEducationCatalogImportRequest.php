<?php

namespace App\Http\Requests\Setup;

use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

final class ApplyEducationCatalogImportRequest extends EducationCatalogRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $entryRules = $this->entryRules();
        $fields = array_filter(array_keys($entryRules), static fn (string $field): bool => ! str_contains($field, '.'));
        $rules = [
            'idempotency_key' => ['required', 'string', 'max:128'],
            'rows' => ['required', 'array', 'list', 'min:1', 'max:1000'],
            'rows.*' => ['required', 'array:'.implode(',', [...$fields, 'category', 'status', 'is_active'])],
            'rows.*.category' => ['sometimes', Rule::in([(string) $this->route('category')])],
            'rows.*.status' => ['sometimes', 'nullable', Rule::in(['active', 'inactive'])],
            'rows.*.is_active' => ['sometimes', 'nullable', 'boolean'],
        ];
        foreach ($entryRules as $field => $fieldRules) {
            $rules['rows.*.'.$field] = $fieldRules;
        }

        return $rules;
    }

    /** @return list<array<string, mixed>> */
    public function selectedRows(): array
    {
        $category = (string) $this->route('category');

        return array_map(
            static fn (array $row): array => ['category' => $category, ...Arr::except($row, ['category', 'status', 'is_active'])],
            $this->validated('rows'),
        );
    }
}
