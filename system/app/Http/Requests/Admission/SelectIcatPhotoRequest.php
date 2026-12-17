<?php

declare(strict_types=1);

namespace App\Http\Requests\Admission;

use Illuminate\Foundation\Http\FormRequest;

final class SelectIcatPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>|string> */
    public function rules(): array
    {
        return [
            'preview_receipt_id' => ['nullable', 'integer', 'min:1'],
            'operation_id' => ['required', 'uuid'],
            'selected' => ['required', 'boolean'],
        ];
    }
}
