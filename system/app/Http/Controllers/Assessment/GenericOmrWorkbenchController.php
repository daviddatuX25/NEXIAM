<?php

namespace App\Http\Controllers\Assessment;

use App\Assessment\Actions\Omr\RefreshOmrPendingResolution;
use App\Assessment\Omr\GenericOmrWorkbench;
use App\Assessment\Omr\OmrPendingCaptureAccess;
use App\Assessment\Omr\OmrScannerContextOutcome;
use App\Assessment\Omr\OmrScannerSessionResolver;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assessment\DiscoverOmrSessionRequest;
use App\Http\Requests\Assessment\ShowGenericOmrWorkbenchRequest;
use App\Http\Requests\Assessment\StoreOmrScannerCaptureRequest;
use App\Models\Assessment\OmrPendingCapture;
use App\Support\Http\MediaStreamResponder;
use App\Support\SensitiveAssetStore;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

final class GenericOmrWorkbenchController extends Controller
{
    public function page(
        DiscoverOmrSessionRequest $request,
        GenericOmrWorkbench $workbench,
        OmrPendingCaptureAccess $access,
        OmrScannerSessionResolver $resolver,
        RefreshOmrPendingResolution $refreshPendingResolution,
    ): Response|RedirectResponse {
        $workbench->authorize($request->user());
        $data = $request->validated();
        $pending = isset($data['pending_capture'])
            ? OmrPendingCapture::query()->with(['gradingSession.examSession.room'])->findOrFail((int) $data['pending_capture'])
            : (isset($data['capture_context'])
                ? OmrPendingCapture::query()->with(['gradingSession.examSession.room'])->where('client_capture_id', $data['capture_context'])->first()
                : null);
        if ($pending !== null) {
            $access->assertPending($request->user(), $pending, $pending->gradingSession);
            if (isset($data['capture_context']) && ! hash_equals((string) $pending->client_capture_id, $data['capture_context'])) {
                throw new AuthorizationException('OMR intake context is unavailable.');
            }
            if ($pending->status === OmrPendingCapture::STATUS_ADOPTED && $pending->adopted_sheet_id !== null) {
                $sheet = $pending->adoptedSheet()->with('batch.gradingSession')->first();
                if ($sheet?->batch?->gradingSession !== null) {
                    return redirect()->route('scoring.sessions.omr', [
                        'examSession' => $sheet->batch->gradingSession->exam_session_id,
                        'omr_sheet' => $sheet->id,
                    ]);
                }
            }
        }
        $captureContext = (string) ($data['capture_context'] ?? $pending?->client_capture_id ?? '');
        if ($captureContext === '') {
            return redirect('/scoring/omr?'.http_build_query([
                'capture_context' => (string) Str::uuid(),
                ...array_filter(['applicant_number' => $data['applicant_number'] ?? null]),
            ]));
        }
        abort_unless(Str::isUuid($captureContext), 404);
        if ($pending !== null) {
            $refreshPendingResolution->handle($pending, $request->user());
            $pending->refresh()->load(['gradingSession.examSession.room']);
        }
        $applicantNumber = $pending?->detected_applicant_number ?? ($data['applicant_number'] ?? null);
        $context = $pending === null && is_string($applicantNumber) && $applicantNumber !== ''
            ? $resolver->discover($applicantNumber, $request->user())
            : null;
        if ($pending === null && $context?->outcome === OmrScannerContextOutcome::AutoResolved && $context->gradingSession !== null) {
            return redirect()->route('scoring.sessions.omr', ['examSession' => $context->gradingSession->exam_session_id])
                ->with('status', 'Session resolved from the Applicant Number. Continue scanning without selecting it again.');
        }
        $projection = $workbench->projection($request->user(), $captureContext, $pending, discovery: $context);
        return Inertia::render('Assessment/Omr/Scanner', [
            'applicant_number' => $applicantNumber,
            'outcome' => $pending?->status === OmrPendingCapture::STATUS_READY
                ? OmrScannerContextOutcome::AutoResolved->value
                : ($pending !== null ? OmrScannerContextOutcome::SelectionRequired->value : $context?->outcome->value),
            'candidates' => $pending !== null ? ($pending->resolution_json['candidates'] ?? []) : ($context?->candidates ?? []),
            'recovery' => $projection['context']['intake_recovery'],
            'pending_capture' => $projection['context']['intake_pending'],
            'workbench_projection' => $projection,
            'workbench_urls' => [
                'show' => route('scoring.omr.workbench', ['capture_context' => $captureContext]),
                'capture' => route('scoring.omr.scanner.capture'),
            ],
        ]);
    }

    public function show(ShowGenericOmrWorkbenchRequest $request, GenericOmrWorkbench $workbench): JsonResponse
    {
        $validated = $request->validated();
        abort_if(isset($validated['capture_operation_id']) xor isset($validated['capture_idempotency_key']), 422);
        $pending = $workbench->reconcile(
            $request->user(),
            $validated['capture_context'],
            $validated['capture_operation_id'] ?? null,
            $validated['capture_idempotency_key'] ?? null,
        );
        return response()->json(['ok' => true, 'projection' => $workbench->projection(
            $request->user(),
            $validated['capture_context'],
            $pending,
            $validated['capture_operation_id'] ?? null,
            $validated['capture_idempotency_key'] ?? null,
        )]);
    }

    public function capture(StoreOmrScannerCaptureRequest $request, GenericOmrWorkbench $workbench): JsonResponse
    {
        $data = $request->validated();
        try {
            $pending = $workbench->capture(
                $request->user(),
                $data,
                (string) $request->file('image')->get(),
                (string) $request->file('image')->getMimeType(),
            );
        } catch (RuntimeException $exception) {
            if (in_array($exception->getMessage(), ['omr_intake_capture_rejected', 'omr_intake_capture_pending_reconciliation'], true)) {
                return response()->json(['ok' => true, 'projection' => $workbench->projection(
                    $request->user(),
                    $data['client_capture_id'],
                    null,
                    $data['operation_id'],
                    $data['idempotency_key'],
                )]);
            }
            return response()->json(['ok' => false, 'error' => $exception->getMessage()], 409);
        }
        return response()->json(['ok' => true, 'projection' => $workbench->projection(
            $request->user(), $data['client_capture_id'], $pending, $data['operation_id'], $data['idempotency_key'],
        )]);
    }

    public function image(
        Request $request,
        OmrPendingCapture $pending,
        OmrPendingCaptureAccess $access,
        SensitiveAssetStore $assets,
        MediaStreamResponder $responder,
        GenericOmrWorkbench $workbench,
    ): \Illuminate\Http\Response {
        $workbench->authorize($request->user());
        $access->assertPending($request->user(), $pending, $pending->gradingSession);
        abort_unless($pending->asset_state === OmrPendingCapture::ASSET_LIVE
            && is_string($pending->asset_path) && $pending->asset_path !== ''
            && is_string($pending->asset_hmac) && $pending->asset_hmac !== '', 404);
        try {
            $bytes = $assets->read($pending->asset_path, $pending->asset_hmac);
        } catch (Throwable) {
            abort(404);
        }
        return $responder->inline($request, $bytes, (string) $pending->original_mime, 'private, no-store', 'omr-original');
    }
}
