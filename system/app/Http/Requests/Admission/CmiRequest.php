<?php

namespace App\Http\Requests\Admission;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class CmiRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->isMethod('post')) {
            abort_unless(config('admission_engine.cmi_enabled', false), 404);
        }

        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'draft_revision_identity' => $this->isMethod('post') ? ['required', 'uuid', 'lowercase'] : ['sometimes', 'nullable', 'uuid', 'lowercase'],
            'idempotency_key' => $this->isMethod('post') ? ['required', 'uuid', 'lowercase'] : ['prohibited'],
            'context_digest' => $this->isMethod('post') ? ['required', 'regex:/^[a-f0-9]{64}$/D'] : ['prohibited'],
            'reviewed_new_attempt' => $this->isMethod('post') ? ['sometimes', 'boolean'] : ['prohibited'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (array_diff(array_keys($this->all()), ['draft_revision_identity', 'idempotency_key', 'context_digest', 'reviewed_new_attempt']) !== []) {
                $validator->errors()->add('request', 'Only saved source, context, command identity, and reviewed retry intent may be supplied. Applicant inputs are captured by the server.');
            }
        }];
    }
}
