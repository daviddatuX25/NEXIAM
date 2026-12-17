<?php

namespace App\Http\Requests\Xiam;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use JsonException;

final class XiamModeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'mode' => ['required', 'string', 'in:inquiry,assistant'],
            'context_epoch' => ['sometimes', 'nullable', 'string', 'uuid'],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (array_diff(array_keys($this->payload()), ['mode', 'context_epoch']) !== []) {
                $validator->errors()->add('request', 'The request contains unsupported fields.');
            }
        }];
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return $this->payload();
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(response()->json([
            'message' => 'The given data was invalid.',
            'errors' => $validator->errors()->messages(),
        ], 422));
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        if (! $this->isJson()) {
            return $this->request->all();
        }

        try {
            $payload = json_decode($this->getContent(), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($payload) ? $payload : [];
    }
}
