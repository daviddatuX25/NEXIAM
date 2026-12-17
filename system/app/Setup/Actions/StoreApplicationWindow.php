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

final class StoreApplicationWindow
{
    public function __construct(
        private readonly RecordAuditEvent $audit,
        private readonly AssignmentPlanningMutex $planningMutex,
    ) {}

    /**
     * @param  array{academic_cycle_id: int|string, code: string, name: string, opens_at: string, closes_at: string, status: string, exam_scheduling_requires_acceptance?: bool, window_id?: ?int, expected_version?: ?int}  $attributes
     */
    public function handle(array $attributes, User|string $actor, ?Institution $institution = null): ApplicationWindow
    {
        return $this->planningMutex->run(
            AssignmentPlanningMutex::DOMAIN_EXAM,
            (int) $attributes['academic_cycle_id'],
            fn (): ApplicationWindow => DB::transaction(function () use ($attributes, $actor, $institution): ApplicationWindow {
                $currentInstitution = $institution ?? Institution::current();
                $cycle = AcademicCycle::query()->lockForUpdate()->findOrFail($attributes['academic_cycle_id']);

                if ((int) $cycle->institution_id !== (int) $currentInstitution->id) {
                    throw ValidationException::withMessages([
                        'academic_cycle_id' => 'The selected academic cycle does not belong to the current institution.',
                    ]);
                }

                $opensAt = Carbon::parse($attributes['opens_at']);
                $closesAt = Carbon::parse($attributes['closes_at']);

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

                $code = strtoupper(trim((string) $attributes['code']));

                $window = ApplicationWindow::query()
                    ->where('academic_cycle_id', $cycle->id)
                    ->where('code', $code)
                    ->lockForUpdate()
                    ->first();

                $payload = [
                    'name' => trim((string) $attributes['name']),
                    'opens_at' => $attributes['opens_at'],
                    'closes_at' => $attributes['closes_at'],
                    'status' => $attributes['status'],
                ];

                $actorId = is_string($actor) ? $actor : (string) $actor->id;

                if ($window !== null) {
                    $hasPolicyInput = array_key_exists('exam_scheduling_requires_acceptance', $attributes);
                    if ($hasPolicyInput) {
                        $providedWindowId = $attributes['window_id'] ?? null;
                        $providedVersion = $attributes['expected_version'] ?? null;
                        if ($providedWindowId === null
                            || (int) $providedWindowId !== (int) $window->id
                            || $providedVersion === null
                            || (int) $providedVersion !== (int) ($window->version ?? 1)) {
                            throw ValidationException::withMessages([
                                'exam_scheduling_requires_acceptance' => 'The exact application window ID and current revision are required to update the exam scheduling policy. Reload and review the current setting.',
                            ]);
                        }
                    } elseif (array_key_exists('expected_version', $attributes) && $attributes['expected_version'] !== null
                        && (int) ($window->version ?? 1) !== (int) $attributes['expected_version']) {
                        throw ValidationException::withMessages([
                            'exam_scheduling_requires_acceptance' => 'This application window was modified by another user. Reload and review the current setting.',
                        ]);
                    }

                    $oldPolicy = $window->requiresAcceptanceForExamScheduling();
                    $newPolicy = $hasPolicyInput
                        ? (bool) $attributes['exam_scheduling_requires_acceptance']
                        : $oldPolicy;
                    $policyChanged = $oldPolicy !== $newPolicy;
                    $nextVersion = (int) ($window->version ?? 1) + ($policyChanged ? 1 : 0);

                    $window->update([
                        ...$payload,
                        'exam_scheduling_requires_acceptance' => $newPolicy,
                        'version' => $nextVersion,
                    ]);

                    if ($policyChanged) {
                        $this->audit->handle('setup.window_exam_scheduling_policy_updated', [
                            'window_id' => $window->id,
                            'academic_cycle_id' => $cycle->id,
                            'old_requires_acceptance' => $oldPolicy,
                            'new_requires_acceptance' => $newPolicy,
                            'version' => $nextVersion,
                        ], $actorId);
                    }
                } else {
                    $newPolicy = array_key_exists('exam_scheduling_requires_acceptance', $attributes)
                        ? (bool) $attributes['exam_scheduling_requires_acceptance']
                        : true;
                    $window = ApplicationWindow::query()->create([
                        'academic_cycle_id' => $cycle->id,
                        'code' => $code,
                        ...$payload,
                        'exam_scheduling_requires_acceptance' => $newPolicy,
                        'version' => 1,
                    ]);
                    if ($newPolicy === false) {
                        $this->audit->handle('setup.window_exam_scheduling_policy_updated', [
                            'window_id' => $window->id,
                            'academic_cycle_id' => $cycle->id,
                            'old_requires_acceptance' => true,
                            'new_requires_acceptance' => false,
                            'version' => 1,
                        ], $actorId);
                    }
                }

                $this->audit->handle('setup.window_upserted', [
                    'window_id' => $window->id,
                    'code' => $window->code,
                    'status' => $window->status,
                    'exam_scheduling_requires_acceptance' => $window->requiresAcceptanceForExamScheduling(),
                    'version' => (int) ($window->version ?? 1),
                ], $actorId);

                return $window;
            }),
        );
    }
}
