<?php

declare(strict_types=1);

namespace App\Reports\Services;

use App\DocumentTemplate\Support\DocxTextExtractor;
use App\Reports\Surfaces\IcatApplicationFormSurface;
use RuntimeException;

final class IcatApplicationFormOutputGuard
{
    public const SAFE_ERROR = 'icat_form_required_binding_or_macro_unresolved';

    public function __construct(private readonly DocxTextExtractor $extractor) {}

    /**
     * @param  array<string, mixed>  $fields
     */
    public function assertReady(array $fields, string $filledDocxPath): void
    {
        $required = (new IcatApplicationFormSurface)->placeholderCatalog()['required'];

        foreach ($required as $binding) {
            $value = $fields[$binding] ?? null;

            if (! is_scalar($value) || trim((string) $value) === '') {
                throw new RuntimeException(self::SAFE_ERROR);
            }
        }

        $inspection = $this->extractor->inspect($filledDocxPath);

        if ($inspection['found'] !== [] || $inspection['unresolved'] !== []) {
            throw new RuntimeException(self::SAFE_ERROR);
        }
    }
}
