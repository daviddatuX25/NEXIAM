<?php

namespace App\DocumentTemplate\Services;

use App\DocumentTemplate\Contracts\DocumentSurfaceInterface;
use App\DocumentTemplate\DocumentFieldPolicy;
use App\DocumentTemplate\MasterDataFieldCatalog;
use App\DocumentTemplate\Rendering\DocumentBlueprintCompiler;
use App\Models\User;
use Illuminate\Support\Str;

final class SurfaceDocumentFieldCatalog
{
    public const VERSION = 2;

    public function __construct(
        private readonly DocumentFieldPolicy $fieldPolicy,
        private readonly DocumentBlueprintCompiler $blueprintCompiler,
    ) {}

    /**
     * @param  array<string, mixed>  $placeholderGroups
     * @param  array<string, mixed>  $sampleContext
     * @return array{
     *     schema_version: int,
     *     branches: list<array{number: int, id: string, label: string, leaves: list<array<string, mixed>>}>,
     *     reference_aliases: array<string, string>,
     *     allowed_references: list<string>,
     *     datasets: list<array<string, mixed>>,
     *     allowed_leaves: list<string>,
     *     mandatory_leaves: list<string>,
     *     mandatory_references: list<string>,
     *     unresolved_mandatory_references: list<string>
     * }
     */
    public function forSurface(
        User $actor,
        DocumentSurfaceInterface $surface,
        string $grain,
        array $placeholderGroups,
        array $sampleContext,
    ): array {
        $surfaceKey = $surface->surfaceKey();
        $allowedPermissionLeaves = array_fill_keys(
            $this->fieldPolicy->allowedFor($actor, $surfaceKey, $grain, self::VERSION),
            true,
        );
        $referenceLabels = $this->referenceLabels($surface->placeholderCatalog());
        $mandatoryReferences = $surfaceKey === 'custom_document'
            ? []
            : $this->blueprintCompiler->usedBindings(
                $surface->defaultBlueprint('a4', 'portrait'),
            );
        foreach ($mandatoryReferences as $reference) {
            $referenceLabels[$reference] ??= self::headlineReference($reference);
        }
        $surfaceAliases = $this->surfaceAliases($surface->placeholderCatalog());
        $repeatKeys = array_fill_keys($surface->repeatingRegions(), true);
        $referenceAliases = [];
        $permissionLeavesBySelection = [];
        $labelsBySelection = [];

        foreach ($referenceLabels as $reference => $label) {
            $permissionLeaf = $this->fieldPolicy->canonicalReferenceLeafIdForSurface(
                $surface,
                $reference,
                self::VERSION,
            );
            if ($permissionLeaf === null || ! isset($allowedPermissionLeaves[$permissionLeaf])) {
                continue;
            }

            $selectionKey = $surfaceKey === 'custom_document'
                ? $permissionLeaf
                : $this->selectionKey($reference, $surfaceAliases, $repeatKeys);
            $referenceAliases[$reference] = $selectionKey;
            $permissionLeavesBySelection[$selectionKey] = $permissionLeaf;
            $labelsBySelection[$selectionKey] ??= $label;
        }

        foreach (array_keys($repeatKeys) as $repeatKey) {
            $permissionLeaf = $this->fieldPolicy->canonicalReferenceLeafIdForSurface(
                $surface,
                $repeatKey,
                self::VERSION,
            );
            if ($permissionLeaf === null || ! isset($allowedPermissionLeaves[$permissionLeaf])) {
                continue;
            }

            $selectionKey = $surfaceKey === 'custom_document' ? $permissionLeaf : $repeatKey;
            $referenceAliases[$repeatKey] = $selectionKey;
            $sourceRoot = $this->sourceRootForSelection($selectionKey, $referenceAliases);
            $referenceAliases[$sourceRoot] = $selectionKey;
            $permissionLeavesBySelection[$selectionKey] = $permissionLeaf;
            $labelsBySelection[$selectionKey] ??= $referenceLabels[$repeatKey] ?? Str::headline($selectionKey);
        }

        foreach ($surfaceAliases as $alias => $canonical) {
            if (! is_string($alias) || ! is_string($canonical)) {
                continue;
            }

            $selectionKey = $referenceAliases[$canonical] ?? null;
            if ($selectionKey !== null) {
                $referenceAliases[$alias] = $selectionKey;
                $labelsBySelection[$selectionKey] ??= $referenceLabels[$canonical] ?? Str::headline($canonical);
            }
        }

        $details = $this->fieldDetails($placeholderGroups);
        $fields = [];
        foreach ($permissionLeavesBySelection as $selectionKey => $permissionLeaf) {
            $baseField = MasterDataFieldCatalog::findLeaf($permissionLeaf);
            $isRepeater = isset($repeatKeys[$selectionKey]);
            $reference = $isRepeater
                ? $selectionKey
                : $this->referenceForSelection($selectionKey, $referenceAliases);
            $detail = $details[$reference] ?? [];
            $sample = self::sanitizeExample(
                $detail['example'] ?? $sampleContext[$reference] ?? $sampleContext[$selectionKey] ?? null,
            );
            $label = $isRepeater
                ? ($referenceLabels[$selectionKey] ?? Str::headline($selectionKey))
                : ($detail['label']
                    ?? $labelsBySelection[$selectionKey]
                    ?? $baseField['label']
                    ?? Str::headline($selectionKey));
            $kind = $isRepeater
                ? 'repeater'
                : ($this->isSurfaceImageBinding($surfaceKey, $reference)
                    ? 'image'
                    : ($baseField['kind'] ?? 'field'));
            $description = $detail['description'] ?? null;
            if ($description === $label || $description === Str::headline($reference)) {
                $description = null;
            }
            if ($description === null || str_starts_with($description, 'Permission category only.')) {
                $description = $baseField['description'] ?? null;
            }
            if ($description === null || str_starts_with($description, 'Permission category only.')) {
                $description = match ($kind) {
                    'repeater' => 'Repeating rows returned by this surface. The supported columns and an illustrative row are listed below.',
                    'image' => 'Image returned by this surface; the illustrative example is withheld because it contains encoded image data.',
                    default => 'Single value returned by this surface. The example, when present, shows its output format.',
                };
            }

            $fields[] = array_filter([
                'id' => $selectionKey,
                'label' => $label,
                'kind' => $kind,
                'description' => $description,
                'source' => $surface->title().' report data',
                'data_group' => $surface->title(),
                'example' => $sample,
                'permission_leaf_id' => $permissionLeaf,
            ], static fn (mixed $value): bool => $value !== null && $value !== '');
        }

        $mandatoryLeaves = [];
        $unresolvedMandatoryReferences = [];
        foreach ($mandatoryReferences as $reference) {
            $selectionKey = $referenceAliases[$reference] ?? null;
            if ($selectionKey === null || ! isset($permissionLeavesBySelection[$selectionKey])) {
                $unresolvedMandatoryReferences[] = $reference;

                continue;
            }

            $mandatoryLeaves[$selectionKey] = $selectionKey;
        }
        $mandatoryLeaves = array_values($mandatoryLeaves);

        foreach ($fields as &$field) {
            $field['required'] = in_array($field['id'], $mandatoryLeaves, true);
        }
        unset($field);

        $branches = [];
        if ($surfaceKey === 'custom_document') {
            $branchByLeaf = [];
            foreach (MasterDataFieldCatalog::BRANCHES as $catalogBranch) {
                foreach ($catalogBranch['leaves'] as $leaf) {
                    $branchByLeaf[$leaf['id']] = $catalogBranch['id'];
                }
            }

            $fieldsByBranch = [];
            $fallbackFields = [];
            foreach ($fields as $field) {
                $branchId = $branchByLeaf[$field['permission_leaf_id']] ?? null;
                if ($branchId === null) {
                    $fallbackFields[] = $field;

                    continue;
                }

                $fieldsByBranch[$branchId][] = $field;
            }

            foreach (MasterDataFieldCatalog::BRANCHES as $catalogBranch) {
                $branchFields = $fieldsByBranch[$catalogBranch['id']] ?? [];
                if ($branchFields === []) {
                    continue;
                }

                $branches[] = [
                    ...array_diff_key($catalogBranch, ['leaves' => true]),
                    'leaves' => $branchFields,
                ];
            }

            if ($fallbackFields !== []) {
                $branches[] = [
                    'number' => count(MasterDataFieldCatalog::BRANCHES) + 1,
                    'id' => 'surface_data',
                    'label' => $surface->title().' data',
                    'leaves' => $fallbackFields,
                ];
            }
        } elseif ($fields !== []) {
            $branches[] = [
                'number' => 1,
                'id' => 'surface_data',
                'label' => $surface->title().' data',
                'leaves' => $fields,
            ];
        }
        $datasets = $this->datasets(
            $surface,
            $referenceLabels,
            $referenceAliases,
            $permissionLeavesBySelection,
            $sampleContext,
            $details,
        );
        $allowedLeaves = array_keys($permissionLeavesBySelection);
        sort($allowedLeaves);
        sort($mandatoryReferences);
        sort($unresolvedMandatoryReferences);

        return [
            'schema_version' => self::VERSION,
            'branches' => $branches,
            'reference_aliases' => $referenceAliases,
            'allowed_references' => array_keys($referenceAliases),
            'datasets' => $datasets,
            'allowed_leaves' => $allowedLeaves,
            'mandatory_leaves' => $mandatoryLeaves,
            'mandatory_references' => $mandatoryReferences,
            'unresolved_mandatory_references' => $unresolvedMandatoryReferences,
        ];
    }

    /** @param array<string, mixed> $catalog @return array<string, string> */
    private function referenceLabels(array $catalog): array
    {
        $references = [];
        foreach (is_array($catalog['all'] ?? null) ? $catalog['all'] : [] as $key => $value) {
            $reference = is_string($key) ? $key : (is_string($value) ? $value : '');
            if ($reference === '') {
                continue;
            }

            $references[$reference] = is_string($key) && is_string($value)
                ? $value
                : self::headlineReference($reference);
        }

        foreach ($this->surfaceAliases($catalog) as $alias => $canonical) {
            if (is_string($alias) && is_string($canonical)) {
                $references[$alias] ??= $references[$canonical] ?? self::headlineReference($canonical);
            }
        }

        return $references;
    }

    /** @param array<string, mixed> $catalog @return array<string, string> */
    private function surfaceAliases(array $catalog): array
    {
        $aliases = is_array($catalog['aliases'] ?? null) ? $catalog['aliases'] : [];

        return array_filter(
            $aliases,
            static fn (mixed $canonical, mixed $alias): bool => is_string($alias) && is_string($canonical),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /** @param array<string, string> $aliases @param array<string, true> $repeatKeys */
    private function selectionKey(string $reference, array $aliases, array $repeatKeys): string
    {
        $canonical = $aliases[$reference] ?? $reference;
        $separator = strpos($canonical, '.');
        if ($separator !== false) {
            $root = substr($canonical, 0, $separator);
            if (isset($repeatKeys[$root])) {
                return $root;
            }
        }

        return $canonical;
    }

    /** @param array<string, string> $referenceAliases */
    private function referenceForSelection(string $selectionKey, array $referenceAliases): string
    {
        foreach ($referenceAliases as $reference => $candidate) {
            if ($candidate === $selectionKey) {
                return $reference;
            }
        }

        return $selectionKey;
    }

    /** @param array<string, string> $referenceAliases */
    private function sourceRootForSelection(string $selectionKey, array $referenceAliases): string
    {
        foreach ($referenceAliases as $reference => $candidate) {
            if ($candidate !== $selectionKey) {
                continue;
            }

            $separator = strpos($reference, '.');
            if ($separator !== false) {
                return substr($reference, 0, $separator);
            }
        }

        return $selectionKey;
    }

    /** @param array<string, mixed> $groups @return array<string, array<string, string>> */
    private function fieldDetails(array $groups): array
    {
        $details = [];
        foreach ($groups as $group) {
            if (! is_array($group)) {
                continue;
            }
            foreach ($group as $detail) {
                if (! is_array($detail) || ! is_string($detail['placeholder'] ?? null)) {
                    continue;
                }
                $details[$detail['placeholder']] = array_filter([
                    'label' => is_string($detail['label'] ?? null) ? $detail['label'] : null,
                    'description' => is_string($detail['description'] ?? null) ? $detail['description'] : null,
                    'example' => is_string($detail['example'] ?? null) ? $detail['example'] : null,
                ]);
            }
        }

        return $details;
    }

    /** @param array<string, mixed> $surface @param array<string, string> $referenceLabels @param array<string, string> $referenceAliases @param array<string, string> $permissionLeavesBySelection @param array<string, mixed> $sampleContext @param array<string, array<string, string>> $details
     * @return list<array<string, mixed>>
     */
    private function datasets(
        DocumentSurfaceInterface $surface,
        array $referenceLabels,
        array $referenceAliases,
        array $permissionLeavesBySelection,
        array $sampleContext,
        array $details,
    ): array {
        $surfaceKey = $surface->surfaceKey();
        $datasets = [];
        foreach ($surface->repeatingRegions() as $repeatKey) {
            $permissionLeaf = $this->fieldPolicy->canonicalReferenceLeafIdForSurface(
                $surface,
                $repeatKey,
                self::VERSION,
            );
            $selectionKey = $surfaceKey === 'custom_document' ? $permissionLeaf : $repeatKey;
            if ($selectionKey === null || ! isset($permissionLeavesBySelection[$selectionKey])) {
                continue;
            }

            $sourceRoot = is_array($sampleContext[$repeatKey] ?? null)
                ? $repeatKey
                : $this->sourceRootForSelection($selectionKey, $referenceAliases);
            $sampleRows = $sampleContext[$sourceRoot] ?? [];
            $sampleRow = is_array($sampleRows) && is_array($sampleRows[0] ?? null)
                ? $sampleRows[0]
                : [];
            $columns = [];

            foreach ($referenceLabels as $reference => $label) {
                if (($referenceAliases[$reference] ?? null) !== $selectionKey) {
                    continue;
                }

                $separator = strpos($reference, '.');
                if ($separator === false || substr($reference, 0, $separator) !== $sourceRoot) {
                    continue;
                }

                $columnKey = substr($reference, $separator + 1);
                if ($columnKey === '' || str_contains($columnKey, '.')) {
                    continue;
                }

                $example = self::sanitizeExample(
                    $details[$reference]['example'] ?? $sampleRow[$columnKey] ?? null,
                );
                $columnLabel = $details[$reference]['label'] ?? $label;
                if (str_starts_with($columnLabel, Str::headline($sourceRoot).'.')) {
                    $columnLabel = match ($columnKey) {
                        'gwa' => 'GWA',
                        'reference_code' => 'Application No.',
                        default => Str::headline($columnKey),
                    };
                }
                $columns[] = array_filter([
                    'key' => $columnKey,
                    'label' => $columnLabel,
                    'example' => $example,
                ], static fn (mixed $value): bool => $value !== null && $value !== '');
            }
            if ($columns === []) {
                continue;
            }

            $exampleRow = [];
            foreach ($columns as $column) {
                $example = self::sanitizeExample($sampleRow[$column['key']] ?? null);
                if ($example !== null) {
                    $exampleRow[$column['key']] = $example;
                }
            }

            $datasets[] = [
                'key' => $sourceRoot,
                'label' => $referenceLabels[$selectionKey] ?? Str::headline($selectionKey),
                'field_id' => $selectionKey,
                'columns' => $columns,
                'example_row' => $exampleRow,
            ];
        }

        return $datasets;
    }

    private static function headlineReference(string $reference): string
    {
        return match ($reference) {
            'reference_code' => 'Application number',
            'gwa' => 'GWA',
            default => Str::headline($reference),
        };
    }

    private function isSurfaceImageBinding(string $surfaceKey, string $reference): bool
    {
        return match ([$surfaceKey, $reference]) {
            ['admission_slip', 'applicant_locator_qr'],
            ['clearance_slip', 'verification_qr'],
            ['institutional_executive_summary', 'verification_qr'],
            ['staff_voucher_slip', 'voucher_qr'] => true,
            default => false,
        };
    }

    public static function sanitizeExample(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $example = trim((string) $value);
        if (
            $example === ''
            || mb_strlen($example) > 120
            || str_starts_with(strtolower($example), 'data:')
            || str_contains($example, '<')
            || str_contains($example, '>')
        ) {
            return null;
        }

        return $example;
    }
}
