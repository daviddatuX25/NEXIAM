<?php

namespace App\Http\Requests\Setup;

use Illuminate\Foundation\Http\FormRequest;

final class BenchmarkSuccessorEducationSourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'pathway' => ['required', 'string', 'in:strands,previous_courses'],
            'after' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'search' => ['sometimes', 'nullable', 'string', 'max:120'],
            'discipline_code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'qualification_level' => ['sometimes', 'nullable', 'in:bachelor'],
            'assignment' => ['sometimes', 'in:all,assigned,unassigned'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }
}
