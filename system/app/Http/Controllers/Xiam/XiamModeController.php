<?php

namespace App\Http\Controllers\Xiam;

use App\Ai\Conversation\XiamLocalDraftKey;
use App\Ai\Policy\XiamModePreference;
use App\Http\Controllers\Controller;
use App\Http\Requests\Xiam\XiamModeRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

final class XiamModeController extends Controller
{
    public function show(
        Request $request,
        XiamModePreference $preference,
        XiamLocalDraftKey $draftKeys,
    ): JsonResponse {
        try {
            $view = $preference->view($request);
            $scope = $preference->staffDraftScope($request);
            if ($scope !== null) {
                $view['draft_key'] = $draftKeys->forRequest($request, $scope);
            }

            return $this->noStore(response()->json($view));
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage() === 'surface_denied'
                ? 'surface_denied'
                : 'mode_session_unavailable';
            $status = $error === 'surface_denied' ? 403 : 503;

            return $this->noStore(response()->json(['error' => $error], $status));
        }
    }

    public function update(XiamModeRequest $request, XiamModePreference $preference): JsonResponse
    {
        $validated = $request->validated();

        try {
            return $this->noStore(response()->json($preference->change(
                request: $request,
                mode: $validated['mode'],
                expectedEpoch: $validated['context_epoch'] ?? null,
                hasExpectedEpoch: array_key_exists('context_epoch', $validated),
            )));
        } catch (RuntimeException $exception) {
            $status = match ($exception->getMessage()) {
                'mode_change_busy', 'context_epoch_conflict' => 409,
                'mode_unavailable', 'surface_denied' => 403,
                'mode_session_unavailable' => 503,
                default => 503,
            };

            return $this->noStore(response()->json(['error' => $exception->getMessage()], $status));
        }
    }

    private function noStore(JsonResponse $response): JsonResponse
    {
        return $response->header('Cache-Control', 'private, no-store');
    }
}
