<?php

declare(strict_types=1);

namespace App\Admission\Support;

use App\Models\Communications\PublicPolicy;
use App\Models\Communications\PublicPolicyRevision;
use App\Models\Foundation\IntakeRequirementPolicy;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class AdmissionPhotoPurposeNotice
{
    /**
     * Resolve the designated published privacy revision only when it carries the exact code-approved photo purpose.
     *
     * @return array{policy:PublicPolicy,revision:PublicPolicyRevision,digest:string,purpose_version:int,notice:string}
     */
    public function current(int $institutionId): array
    {
        $policy = PublicPolicy::designatedIntake($institutionId);
        $revision = $policy?->publishedRevision;
        if ($policy === null
            || $revision === null
            || $policy->status !== 'published'
            || $policy->kind !== 'privacy'
            || (int) $revision->public_policy_id !== (int) $policy->getKey()
            || (int) $revision->institution_id !== $institutionId
            || $revision->state !== 'published'
            || $revision->kind !== 'privacy'
            || ! str_contains($this->plainText((string) $revision->content), IntakeRequirementPolicy::PHOTO_PURPOSE_NOTICE)) {
            throw new ConflictHttpException('The current published Privacy Policy does not contain the approved ICAT photo-use notice. Digital photo printing is unavailable.');
        }

        return [
            'policy' => $policy,
            'revision' => $revision,
            'digest' => $revision->contentDigest(),
            'purpose_version' => IntakeRequirementPolicy::PHOTO_PURPOSE_VERSION,
            'notice' => IntakeRequirementPolicy::PHOTO_PURPOSE_NOTICE,
        ];
    }

    private function plainText(string $content): string
    {
        $decoded = html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $decoded) ?? '');
    }
}
