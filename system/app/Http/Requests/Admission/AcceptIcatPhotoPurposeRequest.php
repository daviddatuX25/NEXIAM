<?php

declare(strict_types=1);

namespace App\Http\Requests\Admission;

use Illuminate\Foundation\Http\FormRequest;

final class AcceptIcatPhotoPurposeRequest extends FormRequest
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
            'operation_id' => ['required', 'uuid'],
            'accepted' => ['required', 'accepted'],
            'public_policy_id' => ['required', 'integer', 'min:1'],
            'public_policy_revision_id' => ['required', 'integer', 'min:1'],
            'public_policy_revision' => ['required', 'integer', 'min:1'],
            'public_policy_digest' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/i'],
            'photo_purpose_version' => ['required', 'integer', 'min:1'],
        ];
    }
}
