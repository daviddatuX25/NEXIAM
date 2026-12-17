<?php

namespace App\Setup\Actions;

use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\User;
use App\Scheduling\AssignmentPlanningMutex;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateApplicationWindow
{
    public function __construct(
        private readonly RecordAuditEvent $audit,
        private readonly AssignmentPlanningMutex $planningMutex,
    ) {}

    /**
     * @param  array{code?: string, name?: string, opens_at?: string, closes_at?: string, status?: string, exam_scheduling_requires_acceptance?: bool, window_id?: ?int, expected_version?: ?int}  $attributes
     */
    public function handle(ApplicationWindow $window, array $attributes, User|string $actor, ?Institution $institution = null): ApplicationWindow
    {
        return $this->planningMutex->run(
            AssignmentPlanningMutex::DOMAIN_EXAM,
            (int) $window->academic_cycle_id,
            fn (): ApplicationWindow => DB::transaction(function () use ($window, $attributes, $actor, $institution): ApplicationWindow {
                $currentInstitution = $institution ?? Institution::current();
                $cycle = AcademicCycle::query()->lockForUpdate()->findOrFail($window->academic_cycle_id);
                $lockedWindow = ApplicationWindow::query()
                    ->where('academic_cycle_id', $cycle->id)
                    ->lockForUpdate()
                    ->findOrFail($window->id);

                if ((int) $cycle->institution_id !== (int) $currentInstitution->id) {
                    throw ValidationException::withMessages([
                        'academic_cycle_id' => 'The selected academic cycle does not belong to the current institution.',
                    ]);
                }

                $opensAtStr = $attributes['opens_at'] ?? $lockedWindow->opens_at?->toDateTimeString();
                $closesAtStr = $attributes['closes_at'] ?? $lockedWindow->closes_at?->toDateTimeString();

                if ($opensAtStr !== null && $closesAtStr !== null) {
                    $opensAt = Carbon::parse($opensAtStr);
                    $closesAt = Carbon::parse($closesAtStr);

                    if ($closesAt->lte($opensAt)) {
                        throw ValidationException::withMessages([
                            'closes_at' => 'The window closing time must be after the opening time.',
                        ]);
                    }

                    $cycleStart = $cycle->opens_on?->clone()->startOfDay();
                    $cycleEnd = $cycle->closes_on?->clone()->endOfDay();

                    if ($cycleStart !== null && $opensAt->lt($cycleStart)) {
                        throw ValidationException::withMessages([
                            'opens_at' => 'The application window opening date cannot be before the academic cycle start date.',
                        ]);
                    }

                    if ($cycleEnd !== null && $closesAt->gt($cycleEnd)) {
                        throw ValidationException::withMessages([
                            'closes_at' => 'The application window closing date cannot be after the academic cycle end date.',
                        ]);
                    }
                }

                $hasPolicyInput = array_key_exists('exam_scheduling_requires_acceptance', $attributes);
                if ($hasPolicyInput) {
                    $providedWindowId = $attributes['window_id'] ?? null;
                    $providedVersion = $attributes['expected_version'] ?? null;
                    if ($providedWindowId === null
                        || (int) $providedWindowId !== (int) $lockedWindow->id
                        || $providedVersion === null
                        || (int) $providedVersion !== (int) ($lockedWindow->version ?? 1)) {
                        throw ValidationException::withMessages([
                            'exam_scheduling_requires_acceptance' => 'The exact application window ID and current revision are required to update the exam scheduling policy. Reload and review the current setting.',
                        ]);
                    }
                } elseif (array_key_exists('expected_version', $attributes) && $attributes['expected_version'] !== null
                    && (int) ($lockedWindow->version ?? 1) !== (int) $attributes['expected_version']) {
                    throw ValidationException::withMessages([
                        'exam_scheduling_requires_acceptance' => 'This application window was modified by another user. Reload and review the current setting.',
                    ]);
                }

                $updateData = [];
                if (isset($attributes['name'])) {
                    $updateData['name'] = trim((string) $attributes['name']);
                }
                if (isset($attributes['code'])) {
                    $updateData['code'] = strtoupper(trim((string) $attributes['code']));
                }
                if (isset($attributes['opens_at'])) {
                    $updateData['opens_at'] = $attributes['opens_at'];
                }
                if (isset($attributes['closes_at'])) {
                    $updateData['closes_at'] = $attributes['closes_at'];
                }
                if (isset($attributes['status'])) {
                    $updateData['status'] = $attributes['status'];
                }

                $oldPolicy = $lockedWindow->requiresAcceptanceForExamScheduling();
                $policyChanged = false;
                if ($hasPolicyInput) {
                    $newPolicy = (bool) $attributes['exam_scheduling_requires_acceptance'];
                    $updateData['exam_scheduling_requires_acceptance'] = $newPolicy;
                    if ($newPolicy !== $oldPolicy) {
                        $policyChanged = true;
                        $updateData['version'] = (int) ($lockedWindow->version ?? 1) + 1;
                    }
                }

                if (! empty($updateData)) {
                    $lockedWindow->update($updateData);
                }

                $actorId = is_string($actor) ? $actor : (string) $actor->id;

                if ($policyChanged) {
                    $this->audit->handle('setup.window_exam_scheduling_policy_updated', [
                        'window_id' => $lockedWindow->id,
                        'academic_cycle_id' => $cycle->id,
                        'old_requires_acceptance' => $oldPolicy,
                        'new_requires_acceptance' => $lockedWindow->requiresAcceptanceForExamScheduling(),
                        'version' => (int) ($lockedWindow->version ?? 1),
                    ], $actorId);
                }

                $this->audit->handle('setup.window_upserted', [
                    'window_id' => $lockedWindow->id,
                    'code' => $lockedWindow->code,
                    'status' => $lockedWindow->status,
                    'exam_scheduling_requires_acceptance' => $lockedWindow->requiresAcceptanceForExamScheduling(),
                    'version' => (int) ($lockedWindow->version ?? 1),
                ], $actorId);

                return $lockedWindow->fresh();
            }),
        );
    }
}
