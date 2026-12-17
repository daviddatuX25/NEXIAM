<?php

namespace App\Http\Requests\Setup;

use Illuminate\Validation\Validator;

final class SaveEducationCatalogEntryRequest extends EducationCatalogRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            ...$this->entryRules(),
            'idempotency_key' => ['required', 'string', 'max:128'],
        ];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $allowed = array_filter(array_keys($this->rules()), static fn (string $field): bool => ! str_contains($field, '.'));
            if (array_diff(array_keys($this->except(['_token', '_method'])), $allowed) !== []) {
                $validator->errors()->add('entry', 'The catalog command contains unsupported fields.');
            }
            if ($this->route('category') === 'previous_courses'
                && (($this->input('discipline_code') === null) !== ($this->input('discipline_name') === null))) {
                $validator->errors()->add('discipline_code', 'Provide both a discipline code and name, or leave both unknown.');
            }
        }];
    }
}
