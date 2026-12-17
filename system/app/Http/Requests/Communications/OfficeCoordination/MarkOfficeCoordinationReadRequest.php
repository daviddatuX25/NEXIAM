<?php

declare(strict_types=1);

namespace App\Http\Requests\Communications\OfficeCoordination;

use Illuminate\Foundation\Http\FormRequest;

final class MarkOfficeCoordinationReadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'observed_sequence' => ['required', 'string', 'regex:/\\A(?:0|[1-9][0-9]*)\\z/'],
            'observation_token' => ['required', 'string', 'max:4096'],
        ];
    }
}
