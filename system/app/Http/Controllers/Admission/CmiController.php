<?php

namespace App\Http\Controllers\Admission;

use App\AdmissionEngine\Actions\EvaluateCmiCommand;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Queries\CmiCourseStatusProjection;
use App\AdmissionEngine\Support\CmiContextBuilder;
use App\AdmissionEngine\Support\CmiDefinition;
use App\Foundation\Actions\RecordAuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admission\CmiRequest;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Foundation\Program;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CmiController extends Controller
{
    public function courses(CmiRequest $request, AdmissionAttempt $attempt, CmiCourseStatusProjection $statuses): JsonResponse
    {
        $actor = $this->actor($request);
        try {
            $projection = $statuses->forAttempt($actor, $attempt);
        } catch (AuthorizationException) {
            return $this->denied();
        } catch (BenchmarkDraftConflict $exception) {
            return $this->conflict($exception);
        } catch (QueryException $exception) {
            return $this->busy($exception);
        }
        app(RecordAuditEvent::class)->handle('admission.cmi.projection_opened', [
            'attempt_id' => (int) $attempt->getKey(),
            'institution_id' => (int) $attempt->institution_id,
            'academic_cycle_id' => (int) $attempt->academic_cycle_id,
            'program_id' => null,
            'purpose' => CmiDefinition::PURPOSE,
            'execution_requested' => false,
        ], (string) $actor->getKey());

        return response()->json($projection)->header('Cache-Control', 'private, no-store');
    }

    public function courseStatus(
        CmiRequest $request,
        AdmissionAttempt $attempt,
        Program $program,
        CmiCourseStatusProjection $statuses,
    ): JsonResponse {
        $actor = $this->actor($request);
        try {
            $status = $statuses->forProgram($actor, $attempt, $program);
            unset($status['_current_model']);
        } catch (AuthorizationException) {
            return $this->denied()->header('Cache-Control', 'private, no-store');
        } catch (BenchmarkDraftConflict $exception) {
            return $this->conflict($exception)->header('Cache-Control', 'private, no-store');
        } catch (QueryException $exception) {
            return $this->busy($exception);
        }

        app(RecordAuditEvent::class)->handle('admission.cmi.projection_opened', [
            'attempt_id' => (int) $attempt->getKey(),
            'institution_id' => (int) $attempt->institution_id,
            'academic_cycle_id' => (int) $attempt->academic_cycle_id,
            'program_id' => (int) $program->getKey(),
            'purpose' => CmiDefinition::PURPOSE,
            'execution_requested' => false,
        ], (string) $actor->getKey());

        return response()->json([
            'version' => 'cmi-course-status-v1',
            'program' => $status,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show(
        CmiRequest $request,
        AdmissionAttempt $attempt,
        Program $program,
        CmiContextBuilder $context,
        CmiCourseStatusProjection $statuses,
        EvaluateCmiCommand $commands,
    ): JsonResponse {
        $actor = $this->actor($request);
        try {
            $projected = $context->captureComparison(
                $actor,
                $attempt,
                $program,
                $request->validated('draft_revision_identity'),
                onFresh: fn (array $freshCapture): array => [
                    'capture' => $freshCapture,
                    'status' => $statuses->projectCapture($actor, $attempt, $program, $freshCapture),
                ],
            );
            $capture = $projected['capture'];
            $courseStatus = $projected['status'];
            $held = ($capture['availability']['status'] ?? null) === 'held';
            $result = [
                'version' => 'cmi-support-v1',
                'practice_data' => $capture['practice_data'] === true,
                'practice_data_label' => $capture['practice_data'] === true ? 'Fictional student data' : null,
                'program' => $capture['program'],
                'source' => $capture['source'],
                'comparisons' => $capture['comparisons'],
                'basis' => $capture['basis'],
                'proposal_basis' => $capture['comparisons']['proposal_basis'] ?? null,
                'model' => ['status' => 'not_evaluated', 'index' => null, 'reason' => 'model_not_requested', 'prediction_origin' => 'not_executed', 'provenance' => null, 'context_digest' => $capture['digest']],
                'availability' => $capture['availability'] ?? ['status' => 'available', 'reason' => null],
                'readiness' => $capture['readiness'] ?? ['ready' => false, 'blockers' => [['code' => 'selected_course_source_unavailable', 'message' => 'The selected course source is unavailable.']]],
                'execution' => $capture['execution'] ?? ['allowed' => false, 'reason' => 'selected_course_source_unavailable'],
            ];
            $currentModel = $courseStatus['_current_model'] ?? null;
            unset($courseStatus['_current_model']);
            $result['context_digest'] = $courseStatus['context_digest'] ?? null;
            $result['current_result'] = $courseStatus['current_result'] ?? null;
            $result['result_state'] = $courseStatus['result_state'] ?? 'unevaluated';
            $result['latest_attempt'] = $courseStatus['latest_attempt'] ?? null;
            $result['provider_availability'] = $courseStatus['provider_availability'] ?? null;
            if (is_array($currentModel)) {
                $result['model'] = $currentModel;
            }
            if ($held) {
                $result['model']['reason'] = 'comparison_source_held';
            }
            $recorded = $commands->latest($actor, $attempt, $program);
            if ($recorded !== null) {
                if (! is_array($currentModel)) {
                    $result['model'] = $recorded['model'];
                }
                $result['command'] = $recorded['command'];
                $result['recorded_source'] = $recorded['source'];
                $result['command']['applicability'] = $this->applicability($recorded['basis'] ?? null, $capture['basis']);
                $result['command']['historical'] = $capture['source'] === null
                    || ($recorded['source']['revision_identity'] ?? null) !== $capture['source']['revision_identity']
                    || $result['command']['applicability'] !== 'current';
            }
        } catch (AuthorizationException) {
            return $this->denied();
        } catch (BenchmarkDraftConflict $exception) {
            return $this->conflict($exception);
        } catch (QueryException $exception) {
            return $this->busy($exception);
        }

        return $this->respond($actor, $attempt, $program, $result, false);
    }

    public function evaluate(CmiRequest $request, AdmissionAttempt $attempt, Program $program, EvaluateCmiCommand $commands): JsonResponse
    {
        $actor = $this->actor($request);
        try {
            $result = $commands->handle(
                $actor,
                $attempt,
                $program,
                (string) $request->validated('draft_revision_identity'),
                (string) $request->validated('idempotency_key'),
                (string) $request->validated('context_digest'),
                (bool) $request->validated('reviewed_new_attempt', false),
            );
        } catch (AuthorizationException) {
            return $this->denied();
        } catch (BenchmarkDraftConflict $exception) {
            return $this->conflict($exception);
        } catch (QueryException $exception) {
            return $this->busy($exception);
        }

        return $this->respond($actor, $attempt, $program, $result, true);
    }

    public function command(Request $request, AdmissionAttempt $attempt, Program $program, string $commandKey, EvaluateCmiCommand $commands): JsonResponse
    {
        $actor = $this->actor($request);
        try {
            $result = $commands->read($actor, $attempt, $program, $commandKey);
        } catch (AuthorizationException) {
            return $this->denied();
        } catch (BenchmarkDraftConflict $exception) {
            return $this->conflict($exception);
        } catch (QueryException $exception) {
            return $this->busy($exception);
        }

        return $this->respond($actor, $attempt, $program, $result, false);
    }

    /** @param array<string,mixed>|null $recorded @param array<string,mixed>|null $current */
    private function applicability(?array $recorded, ?array $current): string
    {
        if ($recorded === null || $current === null
            || ! isset($recorded['evidence_sha256'], $recorded['context_sha256'], $recorded['schema_identity'])) {
            return 'unknown';
        }
        if ($recorded['schema_identity'] !== ($current['schema_identity'] ?? null)) {
            return 'schema_changed';
        }
        if (! hash_equals((string) $recorded['evidence_sha256'], (string) ($current['evidence_sha256'] ?? ''))) {
            return 'evidence_changed';
        }
        if (! is_string($current['context_sha256'] ?? null) || ! is_string($recorded['context_sha256'])) {
            return 'unknown';
        }

        return hash_equals($recorded['context_sha256'], $current['context_sha256']) ? 'current' : 'context_changed';
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->staffProfile()->exists(), 403);

        return $actor;
    }

    private function respond(User $actor, AdmissionAttempt $attempt, Program $program, array $result, bool $executed): JsonResponse
    {
        app(RecordAuditEvent::class)->handle('admission.cmi.projection_opened', [
            'attempt_id' => (int) $attempt->id, 'institution_id' => (int) $attempt->institution_id,
            'academic_cycle_id' => (int) $attempt->academic_cycle_id, 'program_id' => (int) $program->id,
            'purpose' => CmiDefinition::PURPOSE, 'execution_requested' => $executed,
        ], (string) $actor->id);
        if (($result['command']['shared_claim'] ?? false) !== true) {
            $result['command_url_template'] = route('admission-support.cmi.command', ['attempt' => $attempt->id, 'program' => $program->id, 'commandKey' => '__COMMAND__'], false);
        }

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    private function denied(): JsonResponse
    {
        return response()->json(['message' => 'Current access to this case and course could not be confirmed.'], 403);
    }

    private function conflict(BenchmarkDraftConflict $exception): JsonResponse
    {
        return response()->json(['message' => $exception->getMessage(), 'conflict_code' => $exception->conflictCode], 409);
    }

    private function busy(QueryException $exception): JsonResponse
    {
        if ((string) $exception->getCode() !== '55P03') {
            throw $exception;
        }

        return response()->json([
            'message' => 'This applicant or course is being updated. Wait briefly and refresh the CMI status.',
            'conflict_code' => 'cmi_context_busy',
        ], 409)->header('Cache-Control', 'private, no-store');
    }
}
