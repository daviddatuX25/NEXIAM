<?php

namespace App\Http\Requests\Setup;

use App\AdmissionEngine\Support\BenchmarkSuccessorDraftContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class SaveBenchmarkSuccessorDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        $metrics = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];

        return [
            'content' => ['present', 'array:categories,weights,'.BenchmarkSuccessorDraftContent::UNREVIEWED_IDENTITIES.','.BenchmarkSuccessorDraftContent::PROFILES.','.BenchmarkSuccessorDraftContent::SYNTHETIC_GENERATION.','.BenchmarkSuccessorDraftContent::SYNTHETIC_CONTEXT.','.BenchmarkSuccessorDraftContent::DRAFT_PROPOSAL.','.BenchmarkSuccessorDraftContent::EDUCATION_PROPOSALS],
            'expected_version' => ['required', 'integer', 'min:0'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'min:1', 'max:128'],
            'pending_education_identities' => ['sometimes', 'array', 'list'],
            'pending_education_identities.*' => ['required', 'array:pathway,source_entry_id,expected_entry_version'],
            'pending_education_identities.*.pathway' => ['required', 'string', 'in:strands,previous_courses'],
            'pending_education_identities.*.source_entry_id' => ['required', 'integer', 'min:1'],
            'pending_education_identities.*.expected_entry_version' => ['required', 'integer', 'min:1'],
            'education_relationship_selections' => ['sometimes', 'array', 'list'],
            'education_relationship_selections.*' => ['required', 'array:pathway,source_entry_id,expected_entry_version,source_namespace,source_key'],
            'education_relationship_selections.*.pathway' => ['required', 'string', 'in:new,transferee'],
            'education_relationship_selections.*.source_entry_id' => ['required', 'integer', 'min:1'],
            'education_relationship_selections.*.expected_entry_version' => ['required', 'integer', 'min:1'],
            'education_relationship_selections.*.source_namespace' => ['required', 'string', 'min:1', 'max:255'],
            'education_relationship_selections.*.source_key' => ['required', 'string', 'min:1', 'max:255'],
            'pending_profile_generations' => ['sometimes', 'array', 'list'],
            'pending_profile_generations.*' => ['required', 'array:source_revision_identity,settings,selections'],
            'pending_profile_generations.*.source_revision_identity' => ['required', 'string', 'uuid', 'lowercase'],
            'pending_profile_generations.*.settings' => ['required', 'array:pathway,include_synthetic_education,mixed_patterns'],
            'pending_profile_generations.*.settings.pathway' => ['required', 'string', 'in:new,transferee,als,unknown'],
            'pending_profile_generations.*.settings.include_synthetic_education' => ['required', 'boolean'],
            'pending_profile_generations.*.settings.mixed_patterns' => ['present', 'array', 'list', 'max:32'],
            'pending_profile_generations.*.settings.mixed_patterns.*' => ['required', 'array:name,categories,education_category'],
            'pending_profile_generations.*.settings.mixed_patterns.*.name' => ['sometimes', 'string', 'max:255'],
            'pending_profile_generations.*.settings.mixed_patterns.*.categories' => ['required', 'array:'.implode(',', $metrics)],
            'pending_profile_generations.*.settings.mixed_patterns.*.education_category' => ['sometimes', 'nullable', 'string', 'in:not,less,good,highly'],
            'pending_profile_generations.*.selections' => ['required', 'array', 'min:1'],
            'pending_profile_generations.*.selections.*' => ['required', 'string', 'regex:/\\A[0-9a-f]{64}\\z/D'],
        ] + array_fill_keys(array_map(
            static fn (string $metric): string => 'pending_profile_generations.*.settings.mixed_patterns.*.categories.'.$metric,
            $metrics,
        ), ['required', 'string', 'in:not,less,good,highly']) + BenchmarkSuccessorDraftContent::rules();
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $selections = $this->input('pending_education_identities');
                if (is_array($selections)) {
                    $seenIds = [];
                    foreach ($selections as $index => $selection) {
                        if (! is_array($selection) || ! is_numeric($selection['source_entry_id'] ?? null)) {
                            continue;
                        }
                        $sourceEntryId = (int) $selection['source_entry_id'];
                        if (isset($seenIds[$sourceEntryId])) {
                            $validator->errors()->add(
                                "pending_education_identities.$index.source_entry_id",
                                'A source entry may be selected only once per save.',
                            );

                            continue;
                        }
                        $seenIds[$sourceEntryId] = true;
                    }
                }
                $relationshipSelections = $this->input('education_relationship_selections');
                if (! is_array($relationshipSelections)) {
                    return;
                }
                $seenRelationships = [];
                foreach ($relationshipSelections as $index => $selection) {
                    if (! is_array($selection)
                        || ! is_string($selection['pathway'] ?? null)
                        || ! is_string($selection['source_namespace'] ?? null)
                        || ! is_string($selection['source_key'] ?? null)) {
                        continue;
                    }
                    $identity = implode("\0", [
                        $selection['pathway'],
                        $selection['source_namespace'],
                        $selection['source_key'],
                    ]);
                    if (isset($seenRelationships[$identity])) {
                        $validator->errors()->add(
                            "education_relationship_selections.$index.source_key",
                            'An exact relationship identity may be selected only once per save.',
                        );
                    }
                    $seenRelationships[$identity] = true;
                }
            },
        ];
    }
}
