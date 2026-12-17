<?php

use App\AdmissionEngine\Support\BenchmarkInputSchema;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Assessment\AssessmentResultSet;
use App\Models\Assessment\GradingSession;
use App\Models\Assessment\TestInstrument;
use App\Models\Assessment\TestInstrumentMetric;
use App\Models\Assessment\TestInstrumentVersion;
use App\Models\Examination\AssessmentAdministration;
use App\Models\Examination\ExamAssignment;
use App\Models\Foundation\AptitudeArea;
use App\Models\User;
use Tests\TestCase;

require_once __DIR__.'/CaseMessagingHelpers.php';

/** @return array{assignment: ExamAssignment, administration: AssessmentAdministration, result_set: AssessmentResultSet} */
function createTabFmGovernanceTypedPercentileSitting(AdmissionAttempt $attempt, User $actor): array
{
    $areas = AptitudeArea::query()->where('is_active', true)
        ->whereIn('code', BenchmarkInputSchema::canonicalAptitudeCodes())->orderBy('id')->get();
    $instrument = TestInstrument::query()->create([
        'institution_id' => $attempt->institution_id,
        'code' => 'TABFM-PREVIEW-'.$attempt->id,
    ]);
    $instrument->forceFill(['is_synthetic' => true])->save();
    $version = TestInstrumentVersion::query()->create([
        'test_instrument_id' => $instrument->id,
        'version_number' => 1,
        'status' => TestInstrumentVersion::STATUS_APPROVED,
        'display_name' => 'Synthetic finalized percentile preview',
        'material_requirement' => TestInstrumentVersion::MATERIAL_REQUIREMENT_NO_PAPER,
        'administration_procedure_reference' => 'Synthetic finalized percentile preview fixture procedure.',
    ]);
    $metrics = [];
    foreach ($areas as $area) {
        $metrics[] = TestInstrumentMetric::query()->create([
            'test_instrument_version_id' => $version->id,
            'code' => 'SYNTHETIC_'.$area->code,
            'name' => 'Synthetic '.$area->name.' percentile',
            'rule_kind' => TestInstrumentMetric::RULE_RECORDED_MEASURE,
            'unit' => 'points', 'precision_scale' => 0, 'is_required' => true,
            'required_output_scales' => ['percentile_rank'],
            'construct_aptitude_area_id' => $area->id,
        ]);
    }
    $assignment = ExamAssignment::query()->active()->where('admission_attempt_id', $attempt->id)->with('examSession')->firstOrFail();
    $session = $assignment->examSession;
    $session->forceFill(['test_instrument_version_id' => $version->id])->save();
    $grading = GradingSession::query()->where('exam_session_id', $session->id)->firstOrFail();
    $latest = AssessmentAdministration::query()->where('exam_assignment_id', $assignment->id)->orderByDesc('binding_revision')->first();
    if ($latest !== null && $latest->superseded_at === null) {
        $latest->forceFill(['superseded_at' => now()])->save();
    }
    $administration = AssessmentAdministration::query()->create([
        'exam_assignment_id' => $assignment->id, 'admission_attempt_id' => $attempt->id,
        'binding_kind' => AssessmentAdministration::KIND_SCHEDULED_MATERIAL,
        'binding_revision' => (int) ($latest?->binding_revision ?? 0) + 1,
        'test_instrument_version_id' => $version->id, 'required_metric_set' => [],
        'binding_state' => AssessmentAdministration::STATE_AWAITING_NORM_CONVERSION,
        'bound_at' => now()->subMinutes(10),
    ]);
    $typed = [];
    $raw = [];
    foreach ($metrics as $metric) {
        $typed[$metric->code] = ['percentile_rank' => '76'];
        $raw[$metric->code] = ['raw_value' => '4.000000', 'source' => 'synthetic-finalized-fixture', 'status' => 'valid'];
    }
    $result = AssessmentResultSet::query()->create([
        'administration_id' => $administration->id, 'grading_session_id' => $grading->id,
        'exam_session_id' => $session->id, 'raw_revision_vector_json' => $raw,
        'conversion_revision_vector_json' => ['status' => 'valid', 'typed_outputs' => $typed, ...$typed],
        'status' => AssessmentResultSet::STATUS_FINALIZED,
        'finalized_by_user_id' => $actor->id, 'finalized_at' => now(),
    ]);

    return ['assignment' => $assignment, 'administration' => $administration, 'result_set' => $result];
}

/** @return array{AdmissionAttempt, User, User} */
function buildCanonicalAdmissionSupportAttempt(TestCase $test, string $email): array
{
    [$attempt, $applicant, $guidance] = buildMessagingReadyAttempt($test, $email);
    createTabFmGovernanceTypedPercentileSitting($attempt, $guidance);

    return [$attempt, $applicant, $guidance];
}
