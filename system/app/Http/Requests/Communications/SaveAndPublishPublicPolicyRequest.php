<?php

declare(strict_types=1);

namespace App\Http\Requests\Communications;

final class SaveAndPublishPublicPolicyRequest extends SavePublicPolicyRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'publish_after_save' => ['required', 'accepted'],
        ];
    }
}
