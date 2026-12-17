<?php

namespace App\Http\Requests\Consultation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class CmiPreparationPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'pairs' => ['required', 'array', 'list', 'min:1', 'max:50'],
            'pairs.*' => ['required', 'array:attempt_id,program_id,context_digest,reviewed_new_attempt'],
            'pairs.*.attempt_id' => ['required', 'integer', 'min:1'],
            'pairs.*.program_id' => ['required', 'integer', 'min:1'],
            'pairs.*.context_digest' => ['required', 'regex:/^[a-f0-9]{64}$/D'],
            'pairs.*.reviewed_new_attempt' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (array_diff(array_keys($this->all()), ['pairs']) !== []) {
                $validator->errors()->add('request', 'Only explicit student/course/context pairs may be supplied.');
            }
        }];
    }
}
