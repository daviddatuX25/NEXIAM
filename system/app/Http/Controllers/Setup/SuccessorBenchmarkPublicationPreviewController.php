<?php

namespace App\Http\Controllers\Setup;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Queries\PreviewSuccessorBenchmarkPackage;
use App\Http\Controllers\Controller;
use App\Models\Foundation\AcademicCycle;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SuccessorBenchmarkPublicationPreviewController extends Controller
{
    public function __invoke(Request $request, AcademicCycle $cycle, PreviewSuccessorBenchmarkPackage $preview): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        try {
            $result = $preview->handle($actor, $cycle);
        } catch (AuthorizationException $exception) {
            return response()->json(['status' => 'denied', 'message' => $exception->getMessage()], 403);
        } catch (BenchmarkDraftConflict $exception) {
            return response()->json(['status' => 'conflict', 'conflict_code' => $exception->conflictCode, 'message' => $exception->getMessage()], 409);
        }

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }
}
