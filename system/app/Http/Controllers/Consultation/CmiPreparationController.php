<?php

namespace App\Http\Controllers\Consultation;

use App\AdmissionEngine\Exceptions\BenchmarkDraftConflict;
use App\AdmissionEngine\Exceptions\CmiPreparationUnavailable;
use App\Consultation\Actions\PrepareCmiPairs;
use App\Consultation\Actions\PreviewCmiPreparationPairs;
use App\Consultation\Actions\ResumeCmiSessionPreparation;
use App\Consultation\Queries\CmiPreparationPageQuery;
use App\Consultation\Support\CmiPreparationSessionAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\Consultation\CmiPreparationPreviewRequest;
use App\Http\Requests\Consultation\PrepareCmiPairsRequest;
use App\Models\Admission\CmiSessionPreparation;
use App\Models\Consultation\ConsultationSession;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

final class CmiPreparationController extends Controller
{
    public function show(Request $request, ConsultationSession $session, CmiPreparationPageQuery $query): Response
    {
        $actor = $this->actor($request);
        try {
            $props = $query->execute($actor, $session, $request->integer('page', 1));
        } catch (AuthorizationException) {
            abort(403);
        }

        return Inertia::render('Consultation/CmiPreparation', $props)->toResponse($request)
            ->header('Cache-Control', 'private, no-store');
    }

    public function preview(
        CmiPreparationPreviewRequest $request,
        ConsultationSession $session,
        PreviewCmiPreparationPairs $action,
    ): JsonResponse {
        $actor = $this->actor($request);
        try {
            $preview = $action->handle($actor, $session, $request->validated('pairs'));
        } catch (AuthorizationException) {
            return response()->json(['message' => 'Current Release Day session and CMI authority could not be confirmed.'], 403);
        } catch (BenchmarkDraftConflict $conflict) {
            return response()->json(['message' => $conflict->getMessage(), 'conflict_code' => $conflict->conflictCode], 409);
        } catch (QueryException $exception) {
            return $this->busy($exception);
        }

        return response()->json($preview)->header('Cache-Control', 'private, no-store');
    }

    public function prepare(
        PrepareCmiPairsRequest $request,
        ConsultationSession $session,
        PrepareCmiPairs $action,
    ): JsonResponse {
        $actor = $this->actor($request);
        try {
            $result = $action->handle(
                $actor,
                $session,
                (string) $request->validated('preview_token'),
                $request->validated('pairs'),
            );
        } catch (AuthorizationException) {
            return response()->json(['message' => 'Current Release Day session and CMI authority could not be confirmed.'], 403);
        } catch (BenchmarkDraftConflict $conflict) {
            return response()->json(['message' => $conflict->getMessage(), 'conflict_code' => $conflict->conflictCode], 409);
        } catch (CmiPreparationUnavailable) {
            return response()->json(['message' => 'The dedicated CMI preparation worker profile is unavailable.'], 503);
        } catch (QueryException $exception) {
            return $this->busy($exception);
        }

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function resume(
        Request $request,
        ConsultationSession $session,
        CmiSessionPreparation $preparation,
        ResumeCmiSessionPreparation $action,
        CmiPreparationSessionAccess $sessionAccess,
    ): JsonResponse {
        if ((int) $preparation->consultation_session_id !== (int) $session->getKey()) {
            return response()->json(['message' => 'The preparation request is not available for this session.'], 404)
                ->header('Cache-Control', 'private, no-store');
        }

        $actor = $this->actor($request);
        try {
            $scope = $sessionAccess->authorize($actor, $session);
            if ($scope['session']->status !== ConsultationSession::STATUS_PUBLISHED
                || (int) $scope['session']->version !== (int) $preparation->published_version) {
                return response()->json([
                    'message' => 'This preparation request belongs to a different session publication and cannot be resumed.',
                ], 409)->header('Cache-Control', 'private, no-store');
            }
            $result = $action->handle($actor, $preparation);
        } catch (AuthorizationException) {
            return response()->json(['message' => 'Current Release Day and original-publisher authority could not be confirmed.'], 403)
                ->header('Cache-Control', 'private, no-store');
        } catch (CmiPreparationUnavailable) {
            return response()->json(['message' => 'The dedicated CMI preparation worker profile is unavailable.'], 503)
                ->header('Cache-Control', 'private, no-store');
        } catch (BenchmarkDraftConflict $conflict) {
            return response()->json(['message' => $conflict->getMessage()], 409)
                ->header('Cache-Control', 'private, no-store');
        } catch (QueryException $exception) {
            return $this->busy($exception);
        }

        return response()->json([
            'request_id' => (int) $result->getKey(),
            'state' => (string) $result->state,
            'message' => 'Session preparation dispatch is queued; individual course results remain independently tracked.',
        ])->header('Cache-Control', 'private, no-store');
    }

    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }

    private function busy(QueryException $exception): JsonResponse
    {
        if ((string) $exception->getCode() !== '55P03') {
            throw $exception;
        }

        return response()->json([
            'message' => 'A selected student or session is being updated. Wait briefly, then review and retry.',
            'conflict_code' => 'cmi_preparation_busy',
        ], 409)->header('Cache-Control', 'private, no-store');
    }
}
