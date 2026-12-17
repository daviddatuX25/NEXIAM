<?php

namespace Database\Seeders;

use App\Assessment\Actions\ApproveTestInstrumentVersion;
use App\Assessment\Actions\AssembleTestKitPreparation;
use App\Assessment\Actions\SaveTestKitPreparation;
use App\Assessment\Actions\StartTestKitPreparation;
use App\Assessment\Support\TestInstrumentDraftWriter;
use App\Assessment\Support\TestInstrumentProfileValidator;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Assessment\AssessmentResultSet;
use App\Models\Assessment\GradingSession;
use App\Models\Assessment\TestInstrument;
use App\Models\Assessment\TestInstrumentMetric;
use App\Models\Assessment\TestInstrumentVersion;
use App\Models\Assessment\TestKit;
use App\Models\Assessment\TestKitVersion;
use App\Models\Examination\AssessmentAdministration;
use App\Models\Examination\ExamAssignment;
use App\Models\Examination\ExamSession;
use App\Models\Foundation\AptitudeArea;
use App\Models\Foundation\Institution;
use App\Models\Release\ResultDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Recorded-input software fixtures only: no kit activation, administration, scoring or release claim. */
final class GovCmiRecordedScoreFixture
{
    private const CODE = 'SYN-CMI-RECORDED-FINALS-V1';

    private const VALUES = ['LOGIC' => '0.00', 'PROFILE_VERBAL' => '31.25', 'PROFILE_QUANT' => '42.50', 'SPATIAL' => '67.25', 'MEMORY' => '82.00', 'LANGUAGE' => '92.50'];

    public function candidate(Institution $institution, User $actor): TestKitVersion
    {
        $this->assertTarget();
        $kit = TestKit::query()->where('institution_id', $institution->id)->where('code', self::CODE)->first();
        if ($kit !== null) {
            $version = $kit->versions()->sole();
            $profile = $version->testInstrumentVersion()->with('instrument')->firstOrFail();
            if (! $kit->is_synthetic || (int) $kit->created_by_user_id !== (int) $actor->id
                || ! $version->is_synthetic || $version->status !== TestKitVersion::STATUS_CANDIDATE
                || ! $profile->instrument?->is_synthetic || $profile->instrument?->code !== self::CODE
                || $profile->status !== TestInstrumentVersion::STATUS_APPROVED
                || $profile->source_reference !== 'synthetic-software-fixture://cmi-recorded-finals-v1') {
                throw new RuntimeException('An occupied recorded-final fixture is foreign or changed; no material is activated or repaired.');
            }

            return $version;
        }
        if (TestInstrument::query()->where('institution_id', $institution->id)->where('code', self::CODE)->exists()) {
            throw new RuntimeException('An incomplete or foreign recorded-final definition already exists; no definition is overwritten.');
        }
        $constructs = AptitudeArea::query()->whereIn('code', array_keys(self::VALUES))
            ->where('is_active', true)->get()->keyBy('code');
        if ($constructs->count() !== count(self::VALUES)) {
            throw (new ModelNotFoundException)->setModel(AptitudeArea::class);
        }

        $instrument = new TestInstrument(['institution_id' => $institution->id, 'code' => self::CODE]);
        $instrument->forceFill(['is_synthetic' => true])->save();
        $profile = new TestInstrumentVersion([
            'test_instrument_id' => $instrument->id, 'version_number' => 1,
            'status' => TestInstrumentVersion::STATUS_DRAFT, 'lock_version' => 1, 'created_by_user_id' => $actor->id,
        ]);
        $metrics = [];
        foreach (array_keys(self::VALUES) as $code) {
            $construct = $constructs->get($code);
            $metrics[] = [
                'code' => $code, 'name' => 'Synthetic recorded '.$code,
                'rule_kind' => TestInstrumentMetric::RULE_EXTERNAL_FINAL, 'subtest_code' => null,
                'unit' => null, 'min_raw_value' => null, 'max_raw_value' => null, 'precision_scale' => 2,
                'is_required' => true, 'required_output_scales' => ['percentile_rank'],
                'procedure_reference' => null, 'construct_aptitude_area_id' => (int) $construct->id, 'input_codes' => [],
                'input_contract_json' => [
                    'allowed_sources' => ['manual', 'import'], 'required_resources' => [],
                    'source_requirements' => [
                        'manual' => ['unit' => 'percentile_rank', 'identity_requirements' => ['administration', 'metric']],
                        'import' => ['unit' => 'percentile_rank', 'identity_requirements' => ['administration', 'metric']],
                    ],
                ],
            ];
        }
        $payload = [
            'profile' => [
                'code' => self::CODE, 'display_name' => 'Synthetic CMI recorded-input software definition',
                'publisher_name' => null, 'form_code' => null, 'edition' => null, 'language' => null,
                'source_reference' => 'synthetic-software-fixture://cmi-recorded-finals-v1',
                'permitted_use_reference' => 'synthetic-software-fixture://isolated-consumer-proof-only',
                'material_requirement' => TestInstrumentVersion::MATERIAL_REQUIREMENT_NO_PAPER,
                'administration_procedure_reference' => 'Synthetic recorded-input fixture; no administered exam, normative conversion, institutional activation or academic validation.',
            ],
            'subtests' => [], 'metrics' => $metrics,
        ];
        app(TestInstrumentDraftWriter::class)->save($profile, app(TestInstrumentProfileValidator::class)->normalize($payload));
        $profile = app(ApproveTestInstrumentVersion::class)->handle(
            $actor, (int) $instrument->id, (int) $profile->id, (int) $profile->lock_version,
            'cmi-recorded-final-definition-v1', sourceReviewAttestation: true, isDemo: true,
        );
        $kit = TestKit::query()->create([
            'public_id' => (string) Str::uuid(), 'institution_id' => $institution->id,
            'code' => self::CODE, 'name' => 'Synthetic CMI recorded-input candidate — not institutionally usable',
            'is_synthetic' => true, 'created_by_user_id' => $actor->id,
        ]);
        $preparation = app(StartTestKitPreparation::class)->handle($actor, (int) $kit->id, [
            'expected_family_version' => 0, 'idempotency_key' => (string) Str::uuid(),
        ]);
        $preparation = app(SaveTestKitPreparation::class)->handle($actor, (int) $kit->id, [
            'preparation_id' => (int) $preparation->id, 'expected_revision' => (int) $preparation->revision,
            'idempotency_key' => (string) Str::uuid(), 'answer_sheet_draft_id' => null,
            'test_instrument_version_id' => (int) $profile->id, 'norm_package_version_id' => null,
            'template_version_id' => null, 'booklet_version_id' => null, 'booklet_set_id' => null,
        ]);
        $version = app(AssembleTestKitPreparation::class)->handle($actor, (int) $kit->id, [
            'preparation_id' => (int) $preparation->id, 'expected_revision' => (int) $preparation->revision,
            'idempotency_key' => (string) Str::uuid(),
        ]);
        if ($version->status !== TestKitVersion::STATUS_CANDIDATE || ! $version->is_synthetic) {
            throw new RuntimeException('Recorded-input fixture must remain a synthetic Candidate.');
        }

        return $version;
    }

    public function record(AdmissionAttempt $attempt, User $actor, TestKitVersion $kit): void
    {
        $this->assertTarget();
        $label = 'Synthetic CMI recorded-input fixture '.$attempt->id;
        $existing = ExamSession::query()->where('academic_cycle_id', $attempt->academic_cycle_id)->where('label', $label)->first();
        if ($existing !== null) {
            $assignment = ExamAssignment::query()->where('exam_session_id', $existing->id)->where('admission_attempt_id', $attempt->id)->sole();
            $administration = AssessmentAdministration::query()->where('exam_assignment_id', $assignment->id)->sole();
            $result = AssessmentResultSet::query()->where('administration_id', $administration->id)->sole();
            $typed = $this->typed();
            if ((int) $administration->test_kit_version_id !== (int) $kit->id
                || $administration->bound_by_user_id !== null
                || $result->status !== AssessmentResultSet::STATUS_FINALIZED
                || ($result->conversion_revision_vector_json['typed_outputs'] ?? null) !== $typed
                || ($result->conversion_revision_vector_json['provenance']['synthetic_recorded_fixture'] ?? null) !== self::CODE
                || (int) $attempt->current_result_document_id !== (int) ResultDocument::query()->where('admission_attempt_id', $attempt->id)
                    ->where('template_version', 'synthetic-cmi-recorded-v1')->value('id')) {
                throw new RuntimeException('Recorded-input fixture has subsequent changes; no score or document is repaired.');
            }

            return;
        }
        if (ExamAssignment::query()->where('admission_attempt_id', $attempt->id)->exists() || $attempt->current_result_document_id !== null) {
            throw new RuntimeException('The CMI case has another sitting or document; no state is overwritten.');
        }
        DB::transaction(function () use ($attempt, $actor, $kit, $label): void {
            $profile = $kit->testInstrumentVersion()->with('metrics')->firstOrFail();
            $session = ExamSession::query()->create([
                'academic_cycle_id' => $attempt->academic_cycle_id, 'room_id' => null,
                'code' => 'SYN-CMI-RECORDED-'.$attempt->id, 'label' => $label,
                'status' => ExamSession::STATUS_COMPLETED, 'starts_at' => now()->subDay(),
                'effective_end_at' => now()->subDay()->addHour(), 'closed_at' => now()->subDay()->addHour(),
                'test_kit_version_id' => $kit->id, 'test_instrument_version_id' => $profile->id,
            ]);
            $assignment = ExamAssignment::query()->create([
                'exam_session_id' => $session->id, 'admission_attempt_id' => $attempt->id,
                'status' => ExamAssignment::STATUS_ASSIGNED, 'source' => ExamAssignment::SOURCE_STAFF_ASSIGNED,
            ]);
            $grading = GradingSession::query()->create([
                'exam_session_id' => $session->id, 'status' => GradingSession::STATUS_FINALIZED,
                'opened_at' => now(), 'finalized_at' => now(),
            ]);
            $required = $profile->metrics->sortBy('code')->values()->map(static fn ($metric): array => [
                'code' => $metric->code, 'name' => $metric->name, 'rule_kind' => $metric->rule_kind,
                'unit' => $metric->unit, 'min_raw_value' => $metric->min_raw_value, 'max_raw_value' => $metric->max_raw_value,
                'precision_scale' => $metric->precision_scale, 'required_output_scales' => $metric->required_output_scales,
                'input_contract_json' => $metric->input_contract_json,
            ])->all();
            $administration = AssessmentAdministration::query()->create([
                'exam_assignment_id' => $assignment->id, 'admission_attempt_id' => $attempt->id,
                'binding_kind' => AssessmentAdministration::KIND_DIRECT_MANUAL, 'binding_revision' => 1,
                'test_instrument_version_id' => $profile->id, 'test_kit_version_id' => $kit->id,
                'manifest_sha256' => $kit->manifest_sha256, 'acceptance_receipt_id' => null,
                'procedure_snapshot_json' => [
                    'material_requirement' => $profile->material_requirement,
                    'administration_procedure_reference' => $profile->administration_procedure_reference,
                    'content_sha256' => $profile->content_sha256, 'manifest_schema_version' => (int) $kit->manifest_schema_version,
                    'kit_manifest_sha256' => $kit->manifest_sha256, 'operation' => 'external_final',
                ],
                'required_metric_set' => $required, 'binding_state' => AssessmentAdministration::STATE_FINALIZED,
                'bound_by_user_id' => null, 'bound_at' => now(), 'superseded_at' => null,
            ]);
            $typed = $this->typed();
            $result = AssessmentResultSet::query()->create([
                'administration_id' => $administration->id, 'grading_session_id' => $grading->id, 'exam_session_id' => $session->id,
                'raw_revision_vector_json' => [], 'conversion_revision_vector_json' => [
                    'status' => 'valid', 'source' => 'manual_converted', 'norm_package_version_id' => null,
                    'typed_outputs' => $typed, 'provenance' => [
                        'source' => 'manual_converted', 'acquisition_channel' => 'manual', 'test_kit_version_id' => (int) $kit->id,
                        'synthetic_recorded_fixture' => self::CODE,
                        'external_provenance' => array_fill_keys(array_keys(self::VALUES), 'Synthetic consumer fixture only; no administration or institutional-use claim.'),
                    ],
                ],
                'status' => AssessmentResultSet::STATUS_FINALIZED, 'finalized_by_user_id' => null, 'finalized_at' => now(),
            ]);
            $html = '<!doctype html><html lang="en"><meta charset="utf-8"><title>Synthetic CMI software fixture</title><body><h1>Synthetic recorded-input software fixture</h1><p>Not an administered exam, institutional result, admission decision or issued document.</p></body></html>';
            $path = 'synthetic-cmi-recorded/'.$attempt->id.'.html';
            Storage::disk('local')->put($path, $html);
            $document = ResultDocument::query()->create([
                'admission_attempt_id' => $attempt->id, 'template_version' => 'synthetic-cmi-recorded-v1',
                'checksum' => hash('sha256', $html), 'status' => ResultDocument::STATUS_READY,
                'version' => 1, 'storage_path' => $path, 'preview_path' => $path,
                'snapshot_payload_json' => ['_assessment_result_set_id' => $result->id, 'synthetic_recorded_fixture' => self::CODE],
            ]);
            $attempt->forceFill(['current_result_document_id' => $document->id])->save();
            app(RecordAuditEvent::class)->handle('benchmark.synthetic.cmi.recorded_inputs.prepared', [
                'attempt_id' => (int) $attempt->id, 'result_set_id' => (int) $result->id,
                'candidate_kit_version_id' => (int) $kit->id, 'fixture' => self::CODE,
                'typed_outputs_sha256' => hash('sha256', json_encode($typed, JSON_THROW_ON_ERROR)),
            ], (string) $actor->id);
        });
    }

    /** @return array<string,array{percentile_rank:string}> */
    private function typed(): array
    {
        $typed = [];
        foreach (self::VALUES as $key => $value) {
            $typed[$key] = ['percentile_rank' => $value];
        }
        ksort($typed, SORT_STRING);

        return $typed;
    }

    public function assertTarget(): void
    {
        if (config('database.default') === 'pgsql') {
            $database = getenv('NEXIAM_CMI_INFERENCE_RACE_DATABASE');
            $connection = DB::connection();
            if (! app()->environment('testing') || ! app()->runningInConsole()
                || getenv('NEXIAM_CMI_INFERENCE_RACE_TESTS') !== '1'
                || getenv('DB_CONNECTION') !== 'pgsql' || ! is_string($database)
                || ! str_starts_with($database, 'nexiam_cmi_inference_race_test_')
                || config('database.connections.pgsql.database') !== $database
                || $connection->getDriverName() !== 'pgsql' || $connection->getDatabaseName() !== $database
                || ! in_array(getenv('DB_URL'), [false, ''], true)
                || ! in_array(config('database.connections.pgsql.url'), [null, ''], true)
                || $connection->scalar('select current_database()') !== $database) {
                throw new RuntimeException('Recorded-input PostgreSQL fixtures require the exact opted-in isolated inference-race test target.');
            }

            return;
        }

        $path = (string) config('database.connections.sqlite.database');
        if (! app()->environment(['local', 'testing']) || ! app()->runningInConsole()
            || getenv('NEXIAM_GOVERNANCE_CMI_DEMO') !== '1' || getenv('NEXIAM_GOVERNANCE_CMI_DATABASE') !== $path
            || config('database.default') !== 'sqlite' || DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== $path || dirname($path) !== '/tmp'
            || ! str_starts_with($path, '/tmp/nexiam-governance-cmi-') || ! str_ends_with($path, '.sqlite')
            || is_link($path) || realpath($path) !== $path || ! in_array(config('database.connections.sqlite.url'), [null, ''], true)) {
            throw new RuntimeException('Recorded-input fixture requires the exact opted-in isolated CMI SQLite target.');
        }
    }
}
