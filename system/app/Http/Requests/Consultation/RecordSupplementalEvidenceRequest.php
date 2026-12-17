<?php

namespace App\Http\Requests\Consultation;

use App\AdmissionEngine\Support\BenchmarkInputSchema;
use App\AdmissionEngine\Support\RiasecActivityCatalog;
use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkSet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class RecordSupplementalEvidenceRequest extends FormRequest
{
    private bool $schemaResolved = false;

    private ?AdmissionBenchmarkSet $schemaSet = null;

    public function authorize(): bool
    {
        $attempt = $this->route('attempt');

        return $attempt instanceof AdmissionAttempt
            && app(CapabilityAuthorizer::class)->decideFresh(
                $this->user(),
                CapabilityCatalog::GUIDANCE_CONSULTATION_DECIDE,
                ['institution_id' => (int) $attempt->institution_id, 'office' => 'guidance'],
            )->allowed;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'evidence_source' => ['required', 'in:examinee_statement'],
            'vocational_activities' => ['sometimes', 'array'],
            'vocational_activities.*' => ['string', 'distinct', 'max:64'],
            'activities_reviewed' => ['sometimes', 'boolean'],
            'counselor_notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'benchmark_activation_id' => ['required', 'integer', 'min:1'],
            'schema_digest' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'idempotency_key' => ['required', 'string', 'max:128'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $allowed = [...array_keys($this->rules()), '_token'];
            foreach (array_diff(array_keys($this->all()), $allowed) as $key) {
                $validator->errors()->add($key, 'Unexpected evidence field.');
            }
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $set = $this->selectedSchema();
            if ($set === null
                || ! hash_equals((string) $set->schema_sha256, (string) $this->input('schema_digest'))
                || ! hash_equals((string) $set->schema_sha256, $set->computedSchemaDigest())
                || ! hash_equals((string) $set->content_sha256, $set->computedContentDigest())) {
                $validator->errors()->add('schema_digest', 'The selected evidence schema or benchmark content changed.');

                return;
            }
            try {
                app(BenchmarkInputSchema::class)->validateValues($set, $this->input('subject_grades', []));
                RiasecActivityCatalog::project(
                    $this->input('vocational_activities', []),
                    $this->boolean('activities_reviewed'),
                );
            } catch (InvalidArgumentException $exception) {
                $validator->errors()->add('evidence', $exception->getMessage());
            }
        }];
    }

    private function selectedSchema(): ?AdmissionBenchmarkSet
    {
        if (! $this->schemaResolved) {
            $this->schemaResolved = true;
            $attempt = $this->route('attempt');
            $activation = AdmissionBenchmarkActivation::query()
                ->whereKey($this->integer('benchmark_activation_id'))
                ->where('institution_id', $attempt->institution_id)
                ->where('academic_cycle_id', $attempt->academic_cycle_id)
                ->with('benchmarkSet.features')
                ->first();
            $this->schemaSet = $activation?->benchmarkSet;
        }

        return $this->schemaSet;
    }
}
