<?php

namespace App\Http\Controllers\Admission;

use App\Admission\Actions\ResumeCmiApplicantPreparation;
use App\AdmissionEngine\Actions\QueueApplicantCmiPreparation;
use App\AdmissionEngine\Actions\ReadCmiApplicantPreparation;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Exceptions\CmiPreparationUnavailable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admission\StartCmiPreparationRequest;
use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\CmiApplicantPreparation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ApplicantCmiPreparationController extends Controller
{
    public function show(Request $request, AdmissionAttempt $attempt, ReadCmiApplicantPreparation $reader): JsonResponse
    {
        try {
            $result = $reader->latest($this->actor($request), $attempt);
        } catch (AuthorizationException) {
            return $this->response(['message' => 'Current CMI access could not be confirmed.'], 403);
        } catch (BenchmarkDraftConflict $conflict) {
            return $this->response(['message' => $conflict->getMessage()], 409);
        } catch (QueryException $exception) {
            return $this->busy($exception);
        }

        return $this->response($result);
    }

    public function store(StartCmiPreparationRequest $request, AdmissionAttempt $attempt, QueueApplicantCmiPreparation $action): JsonResponse
    {
        try {
            $result = $action->handle($this->actor($request), $attempt, (string) $request->validated('idempotency_key'));
        } catch (AuthorizationException) {
            return $this->response(['message' => 'Current CMI access could not be confirmed.'], 403);
        } catch (CmiPreparationUnavailable) {
            return $this->response(['message' => 'The dedicated CMI preparation worker is unavailable.'], 503);
        } catch (BenchmarkDraftConflict $conflict) {
            return $this->response(['message' => $conflict->getMessage()], 409);
        } catch (QueryException $exception) {
            return $this->busy($exception);
        }

        return $this->response($result, in_array($result['state'], ['queued', 'processing'], true) ? 202 : 200);
    }

    public function resume(
        Request $request,
        AdmissionAttempt $attempt,
        CmiApplicantPreparation $preparation,
        ResumeCmiApplicantPreparation $action,
        ReadCmiApplicantPreparation $reader,
    ): JsonResponse {
        abort_unless((int) $preparation->admission_attempt_id === (int) $attempt->getKey(), 404);
        $actor = $this->actor($request);
        try {
            $action->handle($actor, $preparation);
            $result = $reader->latest($actor, $attempt);
        } catch (AuthorizationException) {
            return $this->response(['message' => 'Current CMI access could not be confirmed.'], 403);
        } catch (CmiPreparationUnavailable) {
            return $this->response(['message' => 'The dedicated CMI preparation worker is unavailable.'], 503);
        } catch (BenchmarkDraftConflict $conflict) {
            return $this->response(['message' => $conflict->getMessage()], 409);
        } catch (QueryException $exception) {
            return $this->busy($exception);
        }

        $current = $result['request'] ?? null;
        if (! is_array($current) || (int) ($current['request_id'] ?? 0) !== (int) $preparation->getKey()) {
            return $this->response(['message' => 'The latest CMI request changed. Refresh its status.'], 409);
        }

        return $this->response($current, 202);
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->staffProfile()->exists(), 403);

        return $actor;
    }

    private function busy(QueryException $exception): JsonResponse
    {
        if ((string) $exception->getCode() !== '55P03') {
            throw $exception;
        }

        return $this->response(['message' => 'This applicant is being updated. Wait briefly and retry the same Load request.', 'conflict_code' => 'cmi_preparation_busy'], 409);
    }

    /** @param array<string,mixed> $body */
    private function response(array $body, int $status = 200): JsonResponse
    {
        return response()->json($body, $status)->header('Cache-Control', 'private, no-store');
    }
}
