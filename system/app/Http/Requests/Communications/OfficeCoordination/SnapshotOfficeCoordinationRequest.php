<?php

declare(strict_types=1);

namespace App\Http\Requests\Communications\OfficeCoordination;

use Illuminate\Foundation\Http\FormRequest;

final class SnapshotOfficeCoordinationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'before_sequence' => ['sometimes', 'string', 'regex:/\\A(?:0|[1-9][0-9]*)\\z/'],
            'after_sequence' => ['sometimes', 'string', 'regex:/\\A(?:0|[1-9][0-9]*)\\z/'],
        ];
    }
}
