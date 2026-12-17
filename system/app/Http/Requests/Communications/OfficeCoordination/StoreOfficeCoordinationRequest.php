<?php

declare(strict_types=1);

namespace App\Http\Requests\Communications\OfficeCoordination;

use Illuminate\Foundation\Http\FormRequest;

final class StoreOfficeCoordinationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'min:1', 'max:120'],
            'body' => ['required', 'string', 'min:1', 'max:4000'],
            'idempotency_key' => ['required', 'string', 'uuid'],
            'admission_attempt_id' => ['sometimes', 'nullable', 'integer', 'min:1', 'prohibits:consultation_session_id,office_inquiry_id'],
            'consultation_session_id' => ['sometimes', 'nullable', 'integer', 'min:1', 'prohibits:admission_attempt_id,office_inquiry_id'],
            'office_inquiry_id' => ['sometimes', 'nullable', 'integer', 'min:1', 'prohibits:admission_attempt_id,consultation_session_id'],
        ];
    }

    /** @return array<string, mixed> */
    public function command(): array
    {
        $data = $this->validated();
        unset($data['admission_attempt_id'], $data['consultation_session_id'], $data['office_inquiry_id']);
        foreach ([
            'admission_attempt_id' => 'admission_attempt',
            'consultation_session_id' => 'consultation_session',
            'office_inquiry_id' => 'office_inquiry',
        ] as $field => $type) {
            if ($this->validated($field)) {
                $data['context_type'] = $type;
                $data['context_id'] = (int) $this->validated($field);
            }
        }

        return $data;
    }
}
