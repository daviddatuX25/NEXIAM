<?php

namespace App\Http\Requests\Assessment;

use Illuminate\Foundation\Http\FormRequest;

final class ShowGenericOmrWorkbenchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'capture_context' => ['required', 'uuid'],
            'capture_operation_id' => ['nullable', 'uuid'],
            'capture_idempotency_key' => ['nullable', 'uuid'],
        ];
    }
}
