<?php

declare(strict_types=1);

namespace App\Http\Requests\Communications\OfficeCoordination;

use Illuminate\Foundation\Http\FormRequest;

final class ChangeOfficeCoordinationStateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'expected_version' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'string', 'uuid'],
        ];
    }
}
