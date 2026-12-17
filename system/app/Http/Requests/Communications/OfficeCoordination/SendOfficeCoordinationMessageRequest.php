<?php

declare(strict_types=1);

namespace App\Http\Requests\Communications\OfficeCoordination;

use Illuminate\Foundation\Http\FormRequest;

final class SendOfficeCoordinationMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:1', 'max:4000'],
            'idempotency_key' => ['required', 'string', 'uuid'],
        ];
    }
}
