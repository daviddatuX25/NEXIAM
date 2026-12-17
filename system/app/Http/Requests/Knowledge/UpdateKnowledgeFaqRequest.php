<?php

namespace App\Http\Requests\Knowledge;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKnowledgeFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'question' => is_string($this->input('question')) ? trim($this->input('question')) : $this->input('question'),
            'answer' => is_string($this->input('answer')) ? trim($this->input('answer')) : $this->input('answer'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'version_id' => ['required', 'uuid'],
            'question' => ['required', 'string', 'max:1000'],
            'answer' => ['required', 'string', 'min:20', 'max:50000'],
        ];
    }
}
