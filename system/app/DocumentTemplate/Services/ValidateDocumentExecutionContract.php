<?php

namespace App\DocumentTemplate\Services;

use App\Authorization\CapabilityAuthorizer;
use App\DocumentTemplate\DocumentFieldPolicy;
use App\DocumentTemplate\DocumentSurfaceRegistry;
use App\DocumentTemplate\Rendering\DocumentBlueprintCompiler;
use App\DocumentTemplate\Support\MacroScanner;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class ValidateDocumentExecutionContract
{
    public function __construct(
        private readonly DocumentFieldPolicy $fieldPolicy,
        private readonly SurfaceDocumentFieldCatalog $surfaceFieldCatalog,
        private readonly DocumentBlueprintCompiler $blueprintCompiler,
        private readonly ReportTemplateImageAssetService $imageAssets,
        private readonly CapabilityAuthorizer $authorizer,
    ) {}

    /**
     * @param  list<string>  $selectedLeaves
     * @param  array<string, mixed>|null  $builderJson
     */
    public function validate(
        User $actor,
        string $surface,
        string $grain,
        array $selectedLeaves,
        ?array $builderJson,
        ?string $htmlContent,
        bool $fieldSelectionExplicit = false,
        int $fieldPolicyVersion = 1,
        bool $enforceDefaultBlueprintContract = true,
    ): void {
        $this->imageAssets->validateDocument($actor, $surface, $builderJson, $this->authorizer);

        $allowedGrains = $this->fieldPolicy->allowedGrainsForDesk($actor->actorScope()->office ?? '', $surface);
        if (! in_array($grain, $allowedGrains, true)) {
            throw ValidationException::withMessages([
                'grain' => 'The selected document grain is not allowed for this office.',
            ]);
        }

        if ($fieldPolicyVersion >= SurfaceDocumentFieldCatalog::VERSION) {
            $this->validateSurfaceFieldContract(
                $actor,
                $surface,
                $grain,
                $selectedLeaves,
                $builderJson,
                $htmlContent,
                $fieldSelectionExplicit,
                $enforceDefaultBlueprintContract,
            );

            return;
        }

        $allowedLeaves = $this->fieldPolicy->allowedFor($actor, $surface, $grain);
        if (! $fieldSelectionExplicit && $selectedLeaves === []) {
            $selectedLeaves = $allowedLeaves;
        }

        $invalidLeaves = array_values(array_diff(array_unique($selectedLeaves), $allowedLeaves));
        if ($invalidLeaves !== []) {
            throw ValidationException::withMessages([
                'selected_leaves' => 'One or more selected fields are not allowed for this office and document grain.',
            ]);
        }

        $references = [];
        foreach ($builderJson ?? [] as $value) {
            $this->collectReferences($value, $references);
        }
        if ($htmlContent !== null) {
            $this->collectTextReferences($htmlContent, $references);
        }

        $references = array_values(array_unique($references));
        if ($references !== [] && ! $this->fieldPolicy->validateReferences($actor, $surface, $grain, $references)) {
            throw ValidationException::withMessages([
                'document' => 'The document references fields that are not allowed by the selected field policy.',
            ]);
        }

        $referencedLeaves = array_values(array_unique(array_map(
            fn (string $reference): string => $this->canonicalReferenceLeafId($reference),
            $references,
        )));
        $automaticCustomDocumentLeaves = $surface === 'custom_document'
            ? ['document_title', 'custom_heading', 'custom_note', 'institution_name', 'generated_at', 'prepared_by_name', 'page_i', 'page_all']
            : [];
        $unselectedReferences = array_values(array_diff(
            $referencedLeaves,
            [...$selectedLeaves, ...$automaticCustomDocumentLeaves],
        ));
        if ($unselectedReferences !== []) {
            throw ValidationException::withMessages([
                'selected_leaves' => 'Every referenced document field must be selected.',
            ]);
        }

    }

    /**
     * @param  list<string>  $selectedLeaves
     * @param  array<string, mixed>|null  $builderJson
     */
    private function validateSurfaceFieldContract(
        User $actor,
        string $surface,
        string $grain,
        array $selectedLeaves,
        ?array $builderJson,
        ?string $htmlContent,
        bool $fieldSelectionExplicit,
        bool $enforceDefaultBlueprintContract,
    ): void {
        $surfaceObject = DocumentSurfaceRegistry::resolve($surface);
        if ($surfaceObject === null) {
            throw ValidationException::withMessages([
                'document' => 'The document surface has no field contract.',
            ]);
        }

        $catalog = $this->surfaceFieldCatalog->forSurface($actor, $surfaceObject, $grain, [], []);
        if ($catalog['unresolved_mandatory_references'] !== []) {
            throw ValidationException::withMessages([
                'selected_leaves' => 'One or more mandatory surface fields have no authorized catalog mapping.',
            ]);
        }

        $allowedLeaves = $catalog['allowed_leaves'];
        if (! $fieldSelectionExplicit && $selectedLeaves === []) {
            $selectedLeaves = $allowedLeaves;
        }

        $selectedLeaves = array_values(array_unique($selectedLeaves));
        if (array_diff($selectedLeaves, $allowedLeaves) !== []) {
            throw ValidationException::withMessages([
                'selected_leaves' => 'One or more selected fields are not available for this surface and office.',
            ]);
        }

        if ($enforceDefaultBlueprintContract) {
            $missingRequiredSelections = array_values(array_diff(
                $catalog['mandatory_leaves'],
                $selectedLeaves,
            ));
            if ($missingRequiredSelections !== []) {
                throw ValidationException::withMessages([
                    'selected_leaves' => 'Every field used by the shipped fixed-surface layout must remain selected.',
                ]);
            }
        }

        $references = [];
        if ($builderJson !== null) {
            $this->collectReferences($builderJson, $references);
            array_push($references, ...$this->blueprintCompiler->usedBindings($builderJson));
        }
        if ($htmlContent !== null) {
            $this->collectTextReferences($htmlContent, $references);
        }
        $references = array_values(array_unique($references));

        $usedSelectionKeys = [];
        $unselectedReferences = [];
        $automaticCustomDocumentLeaves = [
            'document_title',
            'custom_heading',
            'custom_note',
            'institution_name',
            'generated_at',
            'prepared_by_name',
            'page_i',
            'page_all',
        ];
        foreach ($references as $reference) {
            $selectionKey = $catalog['reference_aliases'][$reference] ?? null;
            if ($selectionKey === null) {
                throw ValidationException::withMessages([
                    'document' => 'The document references a field that is not supported by this surface.',
                ]);
            }

            $usedSelectionKeys[$selectionKey] = $selectionKey;
            if (in_array($selectionKey, $selectedLeaves, true)) {
                continue;
            }

            $permissionLeaf = $this->fieldPolicy->canonicalReferenceLeafIdForSurface(
                $surfaceObject,
                $reference,
                SurfaceDocumentFieldCatalog::VERSION,
            );
            if ($surface === 'custom_document' && in_array($permissionLeaf, $automaticCustomDocumentLeaves, true)) {
                continue;
            }

            $unselectedReferences[] = $selectionKey;
        }

        if ($unselectedReferences !== []) {
            throw ValidationException::withMessages([
                'selected_leaves' => 'Every referenced information field or dataset must be selected.',
            ]);
        }

        if ($enforceDefaultBlueprintContract) {
            $missingRequiredOutput = array_values(array_diff(
                $catalog['mandatory_leaves'],
                array_values($usedSelectionKeys),
            ));
            if ($missingRequiredOutput !== []) {
                throw ValidationException::withMessages([
                    'document' => 'The document omits information required by its fixed surface.',
                ]);
            }
        }
    }

    /** @param list<string> $references */
    private function collectReferences(mixed $value, array &$references): void
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                if ($key === 'binding' && is_string($item) && trim($item) !== '') {
                    $references[] = trim($item);
                }
                $this->collectReferences($item, $references);
            }

            return;
        }

        if (is_string($value)) {
            $this->collectTextReferences($value, $references);
        }
    }

    /** @param list<string> $references */
    private function collectTextReferences(string $text, array &$references): void
    {
        $builderText = preg_replace('/\{\{\s*slot:[^}]*\}\}/', '', $text) ?? $text;
        $scan = MacroScanner::scan($builderText);
        if ($scan['unresolved'] !== []) {
            throw ValidationException::withMessages([
                'document' => 'The document contains a malformed placeholder reference.',
            ]);
        }

        array_push($references, ...$scan['found']);
    }

    private function canonicalReferenceLeafId(string $reference): string
    {
        return $this->fieldPolicy->canonicalReferenceLeafId($reference) ?? $reference;
    }
}
