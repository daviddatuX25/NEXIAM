<?php

namespace App\Foundation\Support;

use RuntimeException;

final class EducationIntakeChoiceManifest
{
    /** @var array<string, string> */
    private const array APPROVED_SHS_SOURCE_KEYS = [
        'STEM' => 'legacy-strand-stem',
        'ABM' => 'legacy-strand-abm',
        'HUMSS' => 'legacy-strand-humss',
        'GAS' => 'legacy-strand-gas',
        'TVL-ICT' => 'legacy-tvl-sector-ict',
        'TVL-HE' => 'legacy-tvl-sector-he',
        'TVL-IA' => 'legacy-tvl-sector-ia',
        'TVL-AFA' => 'legacy-tvl-sector-afa',
        'SPORTS' => 'legacy-track-sports',
        'ARTS' => 'legacy-track-arts-design',
        'ACADEMIC' => 'current-sshs-academic',
        'TECHPRO' => 'current-sshs-techpro',
        'TVL' => 'legacy-track-tvl',
        'MARITIME' => 'legacy-pathway-maritime',
    ];

    public function __construct(private readonly ?string $dataDirectory = null) {}

    /**
     * @return array{source_namespace: string, values: array<string, string>}
     */
    public function shs(): array
    {
        $manifest = $this->decode($this->path('education-intake-choices.json'));
        $sourceNamespace = $manifest['metadata']['sourceNamespace'] ?? null;
        $rows = $manifest['shs'] ?? null;
        if (($manifest['metadata']['schemaVersion'] ?? null) !== 1
            || $sourceNamespace !== 'application-suggestions.json#shs'
            || ! is_array($rows) || ! array_is_list($rows) || count($rows) !== count(self::APPROVED_SHS_SOURCE_KEYS)) {
            throw new RuntimeException('The fixed SHS choice manifest is missing or has an unsupported source namespace.');
        }
        $values = [];
        foreach ($rows as $row) {
            $value = $row['intakeValue'] ?? null;
            $sourceKey = $row['sourceKey'] ?? null;
            if (! is_string($value) || ! is_string($sourceKey)
                || (self::APPROVED_SHS_SOURCE_KEYS[$value] ?? null) !== $sourceKey
                || array_key_exists($value, $values)) {
                throw new RuntimeException('A fixed SHS value does not resolve to its approved exact source key.');
            }
            $values[$value] = $sourceKey;
        }

        if (array_keys($values) !== array_keys(self::APPROVED_SHS_SOURCE_KEYS)) {
            throw new RuntimeException('The fixed SHS manifest is missing an approved intake value or changed its canonical order.');
        }

        return ['source_namespace' => $sourceNamespace, 'values' => $values];
    }

    private function path(string $filename): string
    {
        return ($this->dataDirectory ?? database_path('data')).DIRECTORY_SEPARATOR.$filename;
    }

    /** @return array<string, mixed> */
    private function decode(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("Required education choice source is missing: {$path}");
        }
        $value = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($value)) {
            throw new RuntimeException("Education choice source must contain a JSON object: {$path}");
        }

        return $value;
    }
}
