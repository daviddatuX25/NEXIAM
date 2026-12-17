<?php

declare(strict_types=1);

namespace App\Ai\Knowledge;

use App\Models\Ai\KnowledgeSource;

final class KnowledgeWorkspaceRoutes
{
    public function routePrefixFor(KnowledgeSource $source): string
    {
        return match ($source->source_class) {
            KnowledgeSource::SOURCE_CLASS_PUBLIC_FAQ => 'communications.faqs',
            KnowledgeSource::SOURCE_CLASS_POLICY => 'communications.policies.internal',
            default => abort(404),
        };
    }

    public function showUrl(KnowledgeSource $source): string
    {
        return route($this->routePrefixFor($source).'.show', ['source' => $source->getKey()], absolute: false);
    }
}
