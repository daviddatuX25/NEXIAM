<?php

namespace App\Assessment\Omr\Diagnostics;

use App\Assessment\Omr\Canonical\OmrSourcePolicy;
use App\Assessment\Omr\OmrDetectedItem;
use App\Assessment\Omr\OmrDetectionIssue;
use App\Assessment\Omr\OmrDetectionOutcome;
use App\Assessment\Omr\OmrDetectionPort;
use App\Assessment\Omr\OmrDetectionRequest;
use App\Assessment\Omr\OmrDetectionSuccess;
use App\Assessment\Omr\OmrDiagnosticRequestBuilder;
use App\Assessment\Omr\OmrDocumentRectification;
use App\Assessment\Omr\OmrIdentityField;
use App\Assessment\Omr\OmrLayoutVerificationPort;
use App\Assessment\Omr\OmrLayoutVerificationResult;
use App\Assessment\Omr\OmrRegistrationMode;
use App\Assessment\Omr\OmrTemplateGeometryProjector;

use App\Assessment\Omr\OmrDetectionResultValidator;
use App\Assessment\Omr\OmrInvalidDetectionOutput;
use function array_filter;
use function array_map;
use function count;
use function hash;
use function is_array;
use function preg_match;
use function strtoupper;

/**
 * The one diagnostic kernel (OpenSpec 35.15, AD-1).
 *
 * Verifies one capture against any {@see OmrDiagnosticTarget} by delegating
 * ONLY to the shared {@see OmrDiagnosticRequestBuilder} (via the target
 * adapter), {@see OmrLayoutVerificationPort}, and {@see OmrDetectionPort}.
 * Response hash/HMAC validation is inherited from the real worker seam
 * (`OmrCheckerDetection`); unsafe-shift gates reuse the builder's pitch math;
 * no detector, threshold, or geometry implementation lives here.
 *
 * Qualification refuses early: a full-qualification plan against a
 * non-qualification-capable (candidate) target is a typed failure before any
 * worker call, and a plan whose pinned hashes differ from the target is
 * rejected as `plan_target_mismatch` (AD-2/AD-7).
 */
final class OmrTemplateDiagnosticRunner
{
    private readonly OmrDetectionResultValidator $validator;

    public function __construct(
        private readonly OmrDiagnosticRequestBuilder $requests,
        private readonly OmrLayoutVerificationPort $layout,
        private readonly OmrDetectionPort $detector,
        ?OmrDetectionResultValidator $validator = null,
    ) {
        $this->validator = $validator ?? new OmrDetectionResultValidator;
    }

    public function verify(
        OmrDiagnosticTarget $target,
        string $bytes,
        string $mime,
        ?OmrProofPlan $plan = null,
        int $pageNo = 1,
        ?OmrLayoutVerificationResult $verifiedLayout = null,
        ?OmrDetectionRequest $preparedRequest = null,
    ): OmrDiagnosticEvidence {
        if ($pageNo < 1 || $pageNo > $target->pageCount()) {
            throw new OmrDiagnosticTargetException(
                'diagnostic_page_out_of_range',
                "Target {$target->kind()}/{$target->targetId()} has no page {$pageNo}.",
            );
        }
        $inputHash = hash('sha256', $bytes);

        if ($plan !== null && $plan->purpose->isQualification() && ! $target->qualificationCapable()) {
            return OmrDiagnosticEvidence::failed(
                target: $target,
                pageNo: $pageNo,
                code: 'candidate_qualification_refused',
                detail: 'Candidate targets are rehearsal-only; full qualification requires a compiled immutable version target.',
                inputHash: $inputHash,
                plan: $plan,
            );
        }
        if ($plan !== null && $plan->targetHashes !== [
            'artifact' => $target->artifactHash(),
            'native_bundle' => $target->nativeBundleHash(),
            'manifest' => $target->manifestHash(),
            'config' => $target->configHash(),
            'mapping' => $target->mappingHash(),
        ]) {
            return OmrDiagnosticEvidence::failed(
                target: $target,
                pageNo: $pageNo,
                code: 'plan_target_mismatch',
                detail: 'The proof plan pins different target hashes; plan against this exact target before verifying.',
                inputHash: $inputHash,
                plan: $plan,
            );
        }

        $request = $preparedRequest ?? $target->buildRequest($this->requests, $bytes, $mime, $pageNo);
        $layoutResult = $verifiedLayout ?? $this->layout->verifyLayout($request);
        $timings = [];
        if ($layoutResult->preprocessMs !== null) {
            $timings['preprocess_ms'] = $layoutResult->preprocessMs;
        }
        if ($layoutResult->verificationMs !== null) {
            $timings['layout_verification_ms'] = $layoutResult->verificationMs;
        }
        if ($layoutResult->succeeded()
            && $target->registrationMode() === OmrRegistrationMode::DocumentBound
            && ! OmrDocumentRectification::isAccepted($layoutResult->rectification)) {
            return OmrDiagnosticEvidence::failed(
                target: $target,
                pageNo: $pageNo,
                code: 'document_rectification_rejected',
                detail: 'The server did not accept one document boundary and warp.',
                inputHash: $inputHash,
                capturedMime: $mime,
                capturedBytes: $bytes,
                timings: $timings,
                plan: $plan,
                layout: $layoutResult,
                gates: [
                    'registration' => 'fail',
                    'document' => 'fail',
                    'content' => (($layoutResult->rectification['content_gate']['accepted'] ?? null) === true) ? 'pass' : 'fail',
                ],
            );
        }
        if (! $layoutResult->succeeded()) {
            return OmrDiagnosticEvidence::failed(
                target: $target,
                pageNo: $pageNo,
                code: $layoutResult->code ?? 'layout_verification_failed',
                detail: $layoutResult->detail,
                inputHash: $inputHash,
                capturedMime: $mime,
                capturedBytes: $bytes,
                timings: $timings,
                plan: $plan,
                layout: $layoutResult,
                issues: $layoutResult->code !== null ? [[
                    'code' => $layoutResult->code,
                    'severity' => OmrDetectionIssue::SEVERITY_TERMINAL,
                ]] : [],
            );
        }

        $unsafe = $this->requests->unsafeBlocks($request->nativeTemplate, $layoutResult->fieldBlockShifts ?? []);
        $gates = $this->gates($request, $layoutResult, $unsafe);

        $detection = $this->detector->detect($request);
        if ($detection->timings !== null) {
            $timings['detection_ms'] = $detection->timings->detectionMs;
        }
        if ($detection->outcome !== OmrDetectionOutcome::Succeeded || $detection->success === null) {
            return OmrDiagnosticEvidence::failed(
                target: $target,
                pageNo: $pageNo,
                code: $detection->safeDiagnosticCode ?? 'detection_failed',
                detail: $detection->safeDiagnosticMessage,
                inputHash: $inputHash,
                capturedMime: $mime,
                capturedBytes: $bytes,
                timings: $timings,
                plan: $plan,
                layout: $layoutResult,
                gates: $gates,
                issues: $this->safeIssues([], $gates, $target->registrationMode(), $plan, $pageNo),
                providerResult: $detection,
            );
        }
        try {
            $success = $this->validator->validate($request, $detection);
        } catch (OmrInvalidDetectionOutput $exception) {
            return OmrDiagnosticEvidence::failed(
                target: $target,
                pageNo: $pageNo,
                code: 'provider_output_invalid',
                detail: $exception->getMessage(),
                inputHash: $inputHash,
                capturedMime: $mime,
                capturedBytes: $bytes,
                timings: $timings,
                plan: $plan,
                layout: $layoutResult,
                gates: $gates,
                issues: [['code' => 'provider_output_invalid', 'severity' => OmrDetectionIssue::SEVERITY_TERMINAL]],
                providerResult: $detection,
            );
        }
        if ($success === null) {
            throw new OmrInvalidDetectionOutput('Succeeded detection did not produce a validated result.');
        }
        $detectorAligned = $success->alignedImage;
        $detectorAlignedBytes = is_array($detectorAligned) && is_string($detectorAligned['bytes'] ?? null)
            ? $detectorAligned['bytes']
            : null;
        if ($detectorAlignedBytes !== null
            && hash('sha256', $detectorAlignedBytes) === ($detectorAligned['hash'] ?? null)) {
            $layoutResult = new OmrLayoutVerificationResult(
                outcome: $layoutResult->outcome,
                code: $layoutResult->code,
                detail: $layoutResult->detail,
                alignedBytes: $detectorAlignedBytes,
                alignedImage: $detectorAligned,
                overlayBytes: $layoutResult->overlayBytes,
                overlayImage: $layoutResult->overlayImage,
                markerMatches: $layoutResult->markerMatches,
                fieldBlockShifts: $layoutResult->fieldBlockShifts,
                bubbleMeans: $layoutResult->bubbleMeans,
                gates: $layoutResult->gates,
                preprocessMs: $layoutResult->preprocessMs,
                verificationMs: $layoutResult->verificationMs,
                itemEvidence: $layoutResult->itemEvidence,
                rectification: $layoutResult->rectification,
            );
        }

        if ($target->registrationMode() === OmrRegistrationMode::DocumentBound
            && ! OmrDocumentRectification::sameSelectedWarp($layoutResult->rectification, $success->rectification)) {
            return OmrDiagnosticEvidence::failed(
                target: $target,
                pageNo: $pageNo,
                code: 'rectification_mismatch',
                detail: 'Layout verification and detection selected different document rectifications.',
                inputHash: $inputHash,
                capturedMime: $mime,
                capturedBytes: $bytes,
                timings: $timings,
                plan: $plan,
                layout: $layoutResult,
                gates: [
                    'registration' => 'fail',
                    'document' => 'fail',
                    'rectification_consistency' => 'fail',
                ],
                issues: [[
                    'code' => 'rectification_mismatch',
                    'severity' => OmrDetectionIssue::SEVERITY_TERMINAL,
                ]],
                providerResult: $detection,
            );
        }
        if ($target->registrationMode() === OmrRegistrationMode::DocumentBound) {
            $gates['rectification_consistency'] = 'pass';
        }

        $items = $this->itemEvidence($request, $layoutResult, $success, $plan, $pageNo);
        $identity = $this->identityEvidence($request, $success, $plan, $pageNo);

        return OmrDiagnosticEvidence::successful(
            target: $target,
            pageNo: $pageNo,
            inputHash: $inputHash,
            capturedMime: $mime,
            capturedBytes: $bytes,
            layout: $layoutResult,
            gates: $gates,
            items: $items,
            identity: $identity,
            timings: $timings,
            issues: $this->safeIssues($success->issues, $gates, $target->registrationMode(), $plan, $pageNo),
            plan: $plan,
            calibrationStatus: $success->calibrationStatus,
            providerResult: $detection,
        );
    }

    /**
     * NEXIAM-side gates over worker diagnostics — the same marker-count,
     * dimensions, and unsafe-shift rules Test capture uses; never a new
     * detector or threshold.
     *
     * @return array<string, mixed>
     */
    private function gates(OmrDetectionRequest $request, OmrLayoutVerificationResult $result, array $unsafe): array
    {
        $frame = is_array($request->nativeTemplate['pageDimensions'] ?? null) ? $request->nativeTemplate['pageDimensions'] : [0, 0];
        $aligned = is_array($result->alignedImage) ? $result->alignedImage : [];
        $dimensionsPass = (int) ($aligned['width'] ?? 0) === (int) ($frame[0] ?? 0)
            && (int) ($aligned['height'] ?? 0) === (int) ($frame[1] ?? 0);
        if ($request->registrationMode === OmrRegistrationMode::DocumentBound) {
            $rectification = $result->rectification;
            $rectificationPass = OmrDocumentRectification::isAccepted($rectification);
            $keepOriginal = ($rectification['crop_policy'] ?? null) === 'keep_original';

            return [
                'marker_count' => 'not_applicable',
                'registration' => $rectificationPass ? 'pass' : 'fail',
                'document' => $keepOriginal || (($rectification['document_gates']['accepted'] ?? null) === true) ? 'pass' : 'fail',
                'content' => $keepOriginal || (($rectification['content_gate']['accepted'] ?? null) === true) ? 'pass' : 'fail',
                'dimensions' => $dimensionsPass ? 'pass' : 'fail',
                'shifts' => $unsafe === [] ? 'pass' : 'fail',
                'rectification_consistency' => 'pending',
                'unsafe_blocks' => $unsafe,
            ];
        }

        $markerCountPass = is_array($result->markerMatches) && count($result->markerMatches) === 4;

        return [
            'marker_count' => $markerCountPass ? 'pass' : 'fail',
            'registration' => 'pass',
            'dimensions' => $dimensionsPass ? 'pass' : 'fail',
            'shifts' => $unsafe === [] ? 'pass' : 'fail',
            'unsafe_blocks' => $unsafe,
        ];
    }

    /**
     * Declared-option item evidence: every item the review manifest declared
     * on this page, with option regions, bubble means, threshold status,
     * the detected observation, and the plan's expected value.
     *
     * @param  list<array<string, mixed>>  $bubbleMeans
     * @return list<array<string, mixed>>
     */
    private function itemEvidence(OmrDetectionRequest $request, OmrLayoutVerificationResult $layout, OmrDetectionSuccess $success, ?OmrProofPlan $plan, int $pageNo): array
    {
        $expected = $plan !== null ? $plan->expectedVectorForPage($pageNo) : [];
        $detectedByKey = [];
        foreach ($success->items as $item) {
            $detectedByKey[strtoupper((string) $item->areaCode).'_Q_'.(int) $item->questionNo] = $item;
        }
        $registeredByKey = [];
        foreach ($success->registeredItems as $registeredItem) {
            if (is_array($registeredItem)) {
                $key = strtoupper((string) ($registeredItem['area_code'] ?? '')).'_Q_'.(int) ($registeredItem['question_no'] ?? 0);
                $registeredByKey[$key] = $registeredItem;
            }
        }
        $aligned = $success->alignedImage ?? [];
        $alignedHash = is_string($aligned['hash'] ?? null) ? $aligned['hash'] : null;
        $alignedWidth = is_int($aligned['width'] ?? null) ? $aligned['width'] : null;
        $alignedHeight = is_int($aligned['height'] ?? null) ? $aligned['height'] : null;
        $mapHash = $this->targetMapHash($request);
        $items = [];
        foreach ($request->items as $geometry) {
            $key = strtoupper($geometry->areaCode).'_Q_'.(int) $geometry->questionNo;
            $detected = $detectedByKey[$key] ?? null;
            $registered = $registeredByKey[$key] ?? null;
            $expectedValue = $expected[$geometry->nativeLabel] ?? null;
            $registeredOptions = is_array($registered['options'] ?? null) ? $registered['options'] : [];
            $provenance = is_array($registered['geometry_provenance'] ?? null) ? $registered['geometry_provenance'] : [];
            $detectedObservations = [];
            foreach ($detected?->optionObservations ?? [] as $observation) {
                $detectedObservations[$observation->code] = $observation;
            }
            $options = [];
            $optionRegions = [];
            foreach ($geometry->options as $option) {
                $registeredOption = null;
                $optionProvenance = null;
                foreach ($registeredOptions as $index => $candidate) {
                    if (is_array($candidate) && ($candidate['code'] ?? null) === $option->code) {
                        $registeredOption = $candidate;
                        $optionProvenance = $provenance[$index] ?? null;
                        break;
                    }
                }
                $status = is_array($optionProvenance) && is_string($optionProvenance['status'] ?? null)
                    ? $optionProvenance['status']
                    : 'unavailable';
                $region = in_array($status, ['matched', 'inferred'], true)
                    && is_array($registeredOption['region'] ?? null)
                    ? $registeredOption['region']
                    : null;
                if ($region !== null) {
                    $optionRegions[] = $region;
                }
                $detectedObservation = $detectedObservations[$option->code] ?? null;
                $options[] = [
                    'code' => $option->code,
                    'region' => $region,
                    'display_order' => $option->displayOrder,
                    'mean' => $detectedObservation?->mean,
                    'threshold_status' => $detectedObservation?->classification ?? 'unqualified',
                    'geometry_provenance' => [
                        'status' => $status,
                        'uncertainty_px' => is_numeric($optionProvenance['uncertainty_px'] ?? null)
                            ? (float) $optionProvenance['uncertainty_px']
                            : null,
                    ],
                ];
            }
            $itemRect = $optionRegions === []
                ? null
                : OmrTemplateGeometryProjector::unionRegions($optionRegions);
            $registeredStatuses = array_column($provenance, 'status');
            $cropAvailable = $alignedHash !== null
                && $alignedWidth !== null
                && $alignedHeight !== null
                && $mapHash !== null
                && count($options) === count($geometry->options)
                && count(array_filter($options, static fn (array $option): bool => in_array($option['geometry_provenance']['status'], ['matched', 'inferred'], true))) === count($geometry->options);
            $itemRegistration = is_array($registered['_registration'] ?? null)
                ? $registered['_registration']
                : (is_array($registered['registration'] ?? null) ? $registered['registration'] : []);
            $itemRegistration['geometry_review_required'] = ($itemRegistration['geometry_review_required'] ?? false) === true
                || count(array_filter($options, static fn (array $option): bool => $option['geometry_provenance']['status'] === 'inferred')) > 0;
            $inferredHold = count(array_filter(
                $options,
                static fn (array $option): bool => $option['geometry_provenance']['status'] === 'inferred',
            )) > 0;
            $items[] = [
                'position' => $geometry->position,
                'area_code' => $geometry->areaCode,
                'question_no' => $geometry->questionNo,
                'native_label' => $geometry->nativeLabel,
                'page_no' => $pageNo,
                'region' => $itemRect,
                'issues' => $inferredHold ? ['registered_geometry_inferred_review_required'] : [],
                'geometry_manifest_hash' => $mapHash,
                'options' => $options,
                'registration' => $itemRegistration,
                'crop_status' => $cropAvailable ? 'available' : 'unavailable',
                'crop_provenance' => $cropAvailable ? [
                    'frame' => 'aligned',
                    'source_image_hash' => $request->inputHash,
                    'aligned_image_hash' => $alignedHash,
                    'page_no' => $pageNo,
                    'page_asset' => [
                        'sha256' => $alignedHash,
                        'width' => $alignedWidth,
                        'height' => $alignedHeight,
                    ],
                    'map_hash' => $mapHash,
                    'geometry_source' => 'detector_registered_items',
                ] : null,
                'crop_source' => $cropAvailable ? [
                    'kind' => 'aligned_page',
                    'type' => 'aligned_page',
                    'valid' => true,
                    'source_rect' => $itemRect,
                    'aligned_rect' => $itemRect,
                ] : null,
                'detected' => $detected !== null ? [
                    'state' => $detected->state,
                    'selected_option' => $detected->selectedOption,
                    'confidence' => $detected->confidence,
                    'observed_options' => $detected->observedOptions,
                    'option_observations' => array_map(
                        static fn ($observation): array => $observation->toArray(),
                        $detected->optionObservations,
                    ),
                    'issue_codes' => $detected->issueCodes,
                ] : null,
                'expected' => $expectedValue,
                'exact' => $detected !== null && $expectedValue !== null
                    ? ($detected->state === OmrDetectedItem::STATE_MARKED && $detected->selectedOption === $expectedValue)
                    : null,
            ];
        }

        return $items;
    }

    private function targetMapHash(OmrDetectionRequest $request): ?string
    {
        $hash = $request->nativeBundleMetadata['mapping_hash'] ?? null;

        return is_string($hash) && preg_match('/^[a-f0-9]{64}$/', $hash) === 1 ? $hash : null;
    }

    /**
     * Declared-option ID evidence: observed applicant-number digits with the
     * plan's expected digits and the same pinned option geometry used for
     * answer bubbles. Advisory only — never binds an applicant.
     *
     * @return list<array<string, mixed>>
     */
    private function identityEvidence(
        OmrDetectionRequest $request,
        OmrDetectionSuccess $success,
        ?OmrProofPlan $plan,
        int $pageNo,
    ): array {
        $optionsByLabel = [];
        foreach ((array) ($request->reviewManifest['fields'] ?? []) as $manifestField) {
            if (! is_array($manifestField) || (int) ($manifestField['page'] ?? 0) !== $pageNo) {
                continue;
            }
            $label = is_string($manifestField['label'] ?? null) ? $manifestField['label'] : null;
            $option = is_scalar($manifestField['option'] ?? null) ? (string) $manifestField['option'] : null;
            $region = is_array($manifestField['region'] ?? null) ? $manifestField['region'] : null;
            if ($label === null || ! str_starts_with($label, 'APPLICANT_NUMBER_') || $option === null || $region === null) {
                continue;
            }
            $optionsByLabel[$label][] = [
                'code' => $option,
                'region' => $region,
            ];
        }

        $identity = [];
        $calibration = $plan !== null ? $plan->calibrationDigits : [];
        foreach ($success->identityFields as $index => $field) {
            if ($field->code !== OmrIdentityField::CODE_APPLICANT_NUMBER) {
                continue;
            }
            $position = $index + 1;
            $label = 'APPLICANT_NUMBER_'.$position;
            $identity[] = [
                'code' => $field->code,
                'position' => $position,
                'page_no' => $pageNo,
                'region' => $field->region->toArray(),
                'options' => array_map(
                    static fn (array $option): array => [
                        ...$option,
                        'observed' => $field->value !== null && (string) $option['code'] === (string) $field->value,
                        'classification' => $field->value !== null && (string) $option['code'] === (string) $field->value
                            ? 'marked'
                            : 'unmarked',
                    ],
                    $optionsByLabel[$label] ?? [],
                ),
                'confidence' => $field->confidence,
                'detected_value' => $field->value,
                'expected_digit' => $calibration[$label] ?? null,
                'exact' => isset($calibration[$label]) && $field->value !== null
                    ? (string) $field->value === (string) $calibration[$label]
                    : null,
            ];
        }

        return $identity;
    }

    /**
     * Safe issues: the worker's typed issues plus a sheet-misalignment
     * warning whenever a NEXIAM gate fails. Never raw provider internals.
     *
     * @param  list<OmrDetectionIssue>  $detectionIssues
     * @param  array<string, mixed>  $gates
     * @return list<array<string, mixed>>
     */
    private function safeIssues(
        array $detectionIssues,
        array $gates,
        OmrRegistrationMode $mode,
        ?OmrProofPlan $plan,
        int $pageNo,
    ): array {
        $blankNegative = $plan !== null
            && $plan->purpose !== ProofPurpose::Digital
            && $plan->sourceKind === OmrSourcePolicy::UPLOADED_ORIGINAL
            && $plan->method === OmrProofPlan::METHOD_PRE_SHADED
            && $plan->expectedVectorForPage($pageNo) === [];
        $issues = [];
        foreach ($detectionIssues as $issue) {
            $severity = $blankNegative && $issue->code === OmrDetectionIssue::CODE_IDENTITY_UNRESOLVED
                ? OmrDetectionIssue::SEVERITY_WARNING
                : $issue->severity;
            $issues[] = [
                'code' => $issue->code,
                'severity' => $severity,
                'area_code' => $issue->areaCode,
                'question_no' => $issue->questionNo,
            ];
        }
        $failed = array_filter(
            $gates,
            static fn (mixed $status, string $name): bool => $name !== 'unsafe_blocks'
                && ! ($mode === OmrRegistrationMode::DocumentBound && $name === 'marker_count' && $status === 'not_applicable')
                && $status !== 'pass',
            ARRAY_FILTER_USE_BOTH,
        );
        if ($failed !== []) {
            $issues[] = [
                'code' => OmrDetectionIssue::CODE_SHEET_MISALIGNED,
                'severity' => OmrDetectionIssue::SEVERITY_WARNING,
                'area_code' => null,
                'question_no' => null,
            ];
        }

        return $issues;
    }
}
