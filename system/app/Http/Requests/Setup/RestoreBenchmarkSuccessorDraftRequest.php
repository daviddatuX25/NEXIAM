<?php

namespace App\Http\Requests\Setup;

use Illuminate\Foundation\Http\FormRequest;

final class RestoreBenchmarkSuccessorDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'source_revision_identity' => ['required', 'string', 'uuid'],
            'expected_version' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:1', 'max:500'],
            'idempotency_key' => ['required', 'string', 'min:1', 'max:128'],
        ];
    }
}
