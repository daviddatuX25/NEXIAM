<?php

namespace App\Ai\Http;

use App\Ai\Context\InvocationContext;
use App\Ai\Gateway\AssistantToolCatalog;
use App\Application\Capabilities\CapabilityKind;
use App\Authorization\CapabilityAuthorizer;
use App\Models\User;

/**
 * Builds no-effects opening guidance from currently effective accepted reads.
 */
final class XiamOpeningHelp
{
    public function __construct(
        private readonly AssistantToolCatalog $catalog,
        private readonly CapabilityAuthorizer $authorizer,
    ) {}

    /**
     * @return array{version: 1, starters: list<array{id: string, label: string, prompt: string}>}
     */
    public function forContext(User $actor, InvocationContext $context): array
    {
        if ($context->actorType !== 'staff') {
            return ['version' => 1, 'starters' => []];
        }

        foreach ($this->catalog->effectiveForActor($actor, $context, $this->authorizer) as $tool) {
            if ($tool->id() === 'exams.sessions.list@1' && $tool->kind === CapabilityKind::Read) {
                return [
                    'version' => 1,
                    'starters' => [[
                        'id' => 'exams.sessions.list',
                        'label' => 'Find examination sessions',
                        'prompt' => 'Show me examination sessions I can access.',
                    ]],
                ];
            }
        }

        return ['version' => 1, 'starters' => []];
    }
}
