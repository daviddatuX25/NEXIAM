<?php

namespace App\Admission\Support;

final readonly class RequirementApplicabilityResult
{
    public const OUTCOME_APPLICABLE = 'applicable';

    public const OUTCOME_NOT_APPLICABLE = 'not_applicable';

    public const OUTCOME_UNKNOWN = 'unknown';

    /**
     * @param  array<string, string|null>  $referencedFacts
     */
    public function __construct(
        public string $outcome,
        public array $referencedFacts = [],
    ) {}

    public function isApplicable(): bool
    {
        return $this->outcome === self::OUTCOME_APPLICABLE;
    }

    public function isUnknown(): bool
    {
        return $this->outcome === self::OUTCOME_UNKNOWN;
    }
}
