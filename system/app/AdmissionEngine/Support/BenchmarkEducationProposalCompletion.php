<?php

namespace App\AdmissionEngine\Support;

final readonly class BenchmarkEducationProposalCompletion
{
    public function __construct(private UnreviewedCmiDefaults $defaults) {}

    /**
     * @param  array<string, mixed>  $content
     * @return array{content:array<string,mixed>,added:list<array{pathway:string,source_namespace:string,source_key:string}>}
     */
    public function preview(string $programCode, array $content): array
    {
        if (BenchmarkSuccessorDraftContent::version($content) !== 'successor-json-v6') {
            throw new \InvalidArgumentException('Education proposal completion requires an existing successor v6 source.');
        }
        BenchmarkSuccessorDraftContent::validate($content, 'successor-json-v6');
        $relationships = $content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] ?? [];
        $existing = [];
        foreach ($relationships as $relationship) {
            $existing[$this->key($relationship)] = true;
        }

        $added = [];
        foreach ($this->defaults->forProgram($programCode)['education_relationship_proposals'] as $proposal) {
            $key = $this->key($proposal);
            if (isset($existing[$key])) {
                continue;
            }
            $relationships[] = $proposal;
            $existing[$key] = true;
            $added[] = array_intersect_key($proposal, array_flip(['pathway', 'source_namespace', 'source_key']));
        }
        $content[BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS] = $relationships;

        return ['content' => $content, 'added' => $added];
    }

    /** @param array{pathway:string,source_namespace:string,source_key:string} $relationship */
    private function key(array $relationship): string
    {
        return $relationship['pathway']."\0".$relationship['source_namespace']."\0".$relationship['source_key'];
    }
}
