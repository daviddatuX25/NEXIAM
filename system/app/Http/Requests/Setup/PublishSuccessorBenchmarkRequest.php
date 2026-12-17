<?php

namespace App\Http\Requests\Setup;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class PublishSuccessorBenchmarkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'revision_pins_by_program' => ['required', 'array', 'min:1', 'max:13'],
            'revision_pins_by_program.*' => ['required', 'array:revision_identity,content_sha256,source_sha256'],
            'revision_pins_by_program.*.revision_identity' => ['required', 'uuid'],
            'revision_pins_by_program.*.content_sha256' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'revision_pins_by_program.*.source_sha256' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'expected_activation_id' => ['present', 'nullable', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'min:1', 'max:128'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $allowed = ['_token', '_method', 'revision_pins_by_program', 'expected_activation_id', 'reason', 'idempotency_key'];
            foreach (array_diff(array_keys($this->all()), $allowed) as $unknown) {
                $validator->errors()->add($unknown, 'Unexpected request field.');
            }
            $pins = $this->input('revision_pins_by_program');
            if (! is_array($pins)) {
                return;
            }
            foreach (array_keys($pins) as $programId) {
                if (! ctype_digit((string) $programId) || (int) $programId < 1 || (string) (int) $programId !== (string) $programId) {
                    $validator->errors()->add('revision_pins_by_program', 'Each program must use its exact positive numeric identity.');
                }
            }
        }];
    }
}
