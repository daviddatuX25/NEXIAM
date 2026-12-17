<?php

declare(strict_types=1);

namespace App\Communications\Actions;

use App\Models\Communications\PublicPolicy;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class SaveAndPublishPublicPolicy
{
    public function __construct(
        private readonly PublicPolicyCommandSupport $commands,
        private readonly SavePublicPolicy $save,
        private readonly PublishPublicPolicy $publish,
    ) {}

    /** @param array<string, mixed> $data */
    public function handle(User $actor, array $data): PublicPolicy
    {
        $creating = ! isset($data['policy_id']);
        $validated = Validator::make($data, [
            'policy_id' => ['sometimes', 'required', 'integer', 'min:1'],
            'publisher_key' => [$creating ? 'required' : 'prohibited', 'string', 'max:100'],
            'program_id' => [$creating ? 'nullable' : 'prohibited', 'integer', 'min:1'],
            'kind' => ['sometimes', 'required', 'in:policy,privacy'],
            'publish_after_save' => ['required', 'accepted'],
            'is_designated_intake' => ['prohibited'],
            'request_id' => ['required', 'uuid'],
            'expected_revision' => [$creating ? 'prohibited' : 'required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:160'],
            'content' => ['required', 'string', 'max:10000'],
        ])->validate();

        $title = trim($validated['title']);
        $content = trim($validated['content']);
        if (mb_strlen($title) < 1) {
            throw ValidationException::withMessages(['title' => 'Enter a policy title.']);
        }
        if (mb_strlen($content) < 1) {
            throw ValidationException::withMessages(['content' => 'Enter policy content.']);
        }

        $policyId = isset($validated['policy_id']) ? (int) $validated['policy_id'] : null;
        $expectedRevision = isset($validated['expected_revision']) ? (int) $validated['expected_revision'] : null;
        $publisherKey = $policyId === null ? (string) $validated['publisher_key'] : '';
        $programId = isset($validated['program_id']) ? (int) $validated['program_id'] : null;
        $requestId = strtolower((string) $validated['request_id']);
        $payload = [
            'title' => $title,
            'content' => $content,
            'kind' => $validated['kind'] ?? null,
            'publish_after_save' => true,
        ];
        if ($creating) {
            $payload['program_id'] = $programId;
        }

        return $this->commands->run(
            $actor,
            $requestId,
            'save_and_publish',
            $policyId,
            $expectedRevision,
            $publisherKey,
            $payload,
            function (User $freshActor, ?PublicPolicy $policy, ?int $resolvedTarget, string $sourceKey) use ($validated, $title, $content, $requestId): PublicPolicy {
                $saveData = [
                    'request_id' => $this->childRequestId($requestId, 'save'),
                    'title' => $title,
                    'content' => $content,
                ];

                if ($policy === null) {
                    $saveData['publisher_key'] = $sourceKey;
                    $saveData['program_id'] = $resolvedTarget;
                    $saveData['kind'] = $validated['kind'] ?? 'policy';
                } else {
                    $saveData['policy_id'] = (int) $policy->getKey();
                    $saveData['expected_revision'] = (int) $validated['expected_revision'];
                    if (array_key_exists('kind', $validated)) {
                        $saveData['kind'] = $validated['kind'];
                    }
                }

                $saved = $this->save->handle($freshActor, $saveData);

                return $this->publish->handle($freshActor, $saved, [
                    'request_id' => $this->childRequestId($requestId, 'publish'),
                    'expected_revision' => (int) $saved->revision,
                ]);
            },
            requiresPublish: true,
        );
    }

    private function childRequestId(string $rootRequestId, string $operation): string
    {
        $hex = substr(hash('sha256', 'nexiam:communications:public-policy:save-and-publish:v1:'.$operation.':'.$rootRequestId), 0, 32);
        $hex[12] = '8';
        $hex[16] = dechex((hexdec($hex[16]) & 0x03) | 0x08);

        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20, 12);
    }
}
