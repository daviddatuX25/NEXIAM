<?php

namespace App\Http\Controllers\Setup;

use App\AdmissionEngine\Actions\PublishInitialSuccessorBenchmarkSet;
use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\Http\Controllers\Controller;
use App\Http\Requests\Setup\PublishSuccessorBenchmarkRequest;
use App\Models\Foundation\AcademicCycle;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;
use RuntimeException;

final class SuccessorBenchmarkPublicationController extends Controller
{
    public function __invoke(
        PublishSuccessorBenchmarkRequest $request,
        AcademicCycle $cycle,
        PublishInitialSuccessorBenchmarkSet $publish,
    ): JsonResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User && (int) $cycle->institution_id === (int) $actor->actorScope()->institutionId, 403);
        $input = $request->validated();

        try {
            $set = $publish->handle(
                $actor,
                $cycle,
                $input['revision_pins_by_program'],
                $input['expected_activation_id'] === null ? null : (int) $input['expected_activation_id'],
                $input['reason'],
                $input['idempotency_key'],
            );
        } catch (AuthorizationException $exception) {
            return response()->json(['status' => 'denied', 'message' => $exception->getMessage()], 403);
        } catch (BenchmarkDraftConflict $exception) {
            return response()->json(['status' => 'conflict', 'conflict_code' => $exception->conflictCode, 'message' => $exception->getMessage()], 409);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['status' => 'invalid', 'message' => $exception->getMessage()], 422);
        } catch (RuntimeException $exception) {
            return response()->json(['status' => 'conflict', 'message' => $exception->getMessage()], 409);
        }

        return response()->json([
            'status' => 'success',
            'set' => $set->only(['id', 'institution_id', 'version', 'status', 'content_sha256', 'schema_sha256', 'published_at', 'published_by_user_id']),
        ])->header('Cache-Control', 'private, no-store');
    }
}
