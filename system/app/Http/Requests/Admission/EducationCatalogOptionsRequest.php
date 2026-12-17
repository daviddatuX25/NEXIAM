<?php

namespace App\Http\Requests\Admission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Illuminate\Validation\Rule;

final class EducationCatalogOptionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $allowed = ['category', 'search', 'discipline_code', 'cursor', 'selected_id', 'limit'];
            if (array_diff(array_keys($this->query->all()), $allowed) !== []) {
                $validator->errors()->add('query', 'The options request contains unsupported filters.');
            }
            if ($this->input('category') === 'strands' && filled($this->input('discipline_code'))) {
                $validator->errors()->add('discipline_code', 'Discipline filtering is available only for previous courses.');
            }
        }];
    }
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', Rule::in(['strands', 'previous_courses'])],
            'search' => ['sometimes', 'nullable', 'string', 'max:120'],
            'discipline_code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'cursor' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'selected_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }
}
