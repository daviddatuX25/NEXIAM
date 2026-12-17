<?php

declare(strict_types=1);

namespace App\Http\Requests\Admission;

use Illuminate\Foundation\Http\FormRequest;

final class PreviewIcatPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>|string> */
    public function rules(): array
    {
        return [
            'document_draft_id' => ['required', 'uuid'],
            'handle' => ['required', 'string', 'max:128'],
            'expected_policy_revision' => ['required', 'integer', 'min:1'],
        ];
    }
}
