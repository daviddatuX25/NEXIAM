<?php

namespace App\Setup\Actions;

use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\User;
use App\Scheduling\AssignmentPlanningMutex;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateAcademicCycle
{
    public function __construct(
        private readonly RecordAuditEvent $audit,
        private readonly AssignmentPlanningMutex $planningMutex,
    ) {}

    /**
     * @param  array{school_year: string, semester: string|int, application_start_date?: ?string, application_end_date?: ?string, exam_scheduling_requires_acceptance?: bool, window_id?: ?int, expected_window_version?: ?int}  $attributes
     */
    public function handle(AcademicCycle $cycle, array $attributes, User|string $actor): AcademicCycle
    {
        return $this->planningMutex->run(
            AssignmentPlanningMutex::DOMAIN_EXAM,
            (int) $cycle->id,
            fn (): AcademicCycle => DB::transaction(function () use ($cycle, $attributes, $actor): AcademicCycle {
                $institutionId = Institution::current()->id;
                $lockedCycle = AcademicCycle::query()
                    ->where('institution_id', $institutionId)
                    ->lockForUpdate()
                    ->findOrFail($cycle->id);

                $schoolYear = trim((string) $attributes['school_year']);
                $semester = (string) $attributes['semester'];

                $duplicate = AcademicCycle::query()
                    ->where('institution_id', $lockedCycle->institution_id)
                    ->where('school_year', $schoolYear)
                    ->where('semester', $semester)
                    ->where('id', '!=', $lockedCycle->id)
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'school_year' => 'That school year and semester already exist.',
                    ]);
                }

                $semesterLabel = $semester === '1' ? '1st Semester' : '2nd Semester';
                $staffName = "{$schoolYear} {$semesterLabel}";
                $start = $attributes['application_start_date'] ?? null;
                $end = $attributes['application_end_date'] ?? null;

                $lockedCycle->update([
                    'school_year' => $schoolYear,
                    'semester' => $semester,
                    'name' => $staffName,
                    'opens_on' => $start ?? $lockedCycle->opens_on,
                    'closes_on' => $end ?? $lockedCycle->closes_on,
                ]);

                $hasPolicyInput = array_key_exists('exam_scheduling_requires_acceptance', $attributes);
                if ($start || $end || $hasPolicyInput) {
                    $hasExplicitWindowId = array_key_exists('window_id', $attributes) && $attributes['window_id'] !== null;
                    $window = $hasExplicitWindowId
                        ? ApplicationWindow::query()
                            ->where('academic_cycle_id', $lockedCycle->id)
                            ->whereKey((int) $attributes['window_id'])
                            ->lockForUpdate()
                            ->first()
                        : $lockedCycle->applicationWindows()
                            ->orderByDesc('id')
                            ->lockForUpdate()
                            ->first();

                    if ($hasExplicitWindowId && $window === null) {
                        throw ValidationException::withMessages([
                            'window_id' => 'The specified application window does not belong to this academic cycle.',
                        ]);
                    }

                    $payload = [];
                    if ($start || $end) {
                        $payload = [
                            'name' => $staffName.' application window',
                            'opens_at' => ($start ?? $lockedCycle->opens_on?->toDateString()).' 00:00:00',
                            'closes_at' => ($end ?? $lockedCycle->closes_on?->toDateString()).' 23:59:59',
                        ];
                    }

                    $actorId = is_string($actor) ? $actor : (string) $actor->id;

                    if ($window !== null) {
                        if ($hasPolicyInput) {
                            $providedWindowId = $attributes['window_id'] ?? null;
                            $providedVersion = $attributes['expected_window_version'] ?? null;
                            if ($providedWindowId === null
                                || (int) $providedWindowId !== (int) $window->id
                                || $providedVersion === null
                                || (int) $providedVersion !== (int) ($window->version ?? 1)) {
                                throw ValidationException::withMessages([
                                    'exam_scheduling_requires_acceptance' => 'The exact application window ID and current revision are required to update the exam scheduling policy. Reload and review the current setting.',
                                ]);
                            }
                        }

                        $oldPolicy = $window->requiresAcceptanceForExamScheduling();
                        $newPolicy = $hasPolicyInput
                            ? (bool) $attributes['exam_scheduling_requires_acceptance']
                            : $oldPolicy;
                        $policyChanged = $hasPolicyInput && $newPolicy !== $oldPolicy;
                        if ($policyChanged) {
                            $payload['exam_scheduling_requires_acceptance'] = $newPolicy;
                            $payload['version'] = (int) ($window->version ?? 1) + 1;
                        }
                        if (! empty($payload)) {
                            $window->update($payload);
                        }
                        if ($policyChanged) {
                            $this->audit->handle('setup.window_exam_scheduling_policy_updated', [
                                'window_id' => $window->id,
                                'academic_cycle_id' => $lockedCycle->id,
                                'old_requires_acceptance' => $oldPolicy,
                                'new_requires_acceptance' => $newPolicy,
                                'version' => (int) $window->version,
                            ], $actorId);
                        }
                    } else {
                        $newPolicy = $hasPolicyInput
                            ? (bool) $attributes['exam_scheduling_requires_acceptance']
                            : true;
                        $window = ApplicationWindow::query()->create([
                            'academic_cycle_id' => $lockedCycle->id,
                            'code' => $lockedCycle->code.'-WIN',
                            'name' => $staffName.' application window',
                            'opens_at' => ($start ?? $lockedCycle->opens_on?->toDateString() ?? now()->toDateString()).' 00:00:00',
                            'closes_at' => ($end ?? $lockedCycle->closes_on?->toDateString() ?? now()->addMonths(6)->toDateString()).' 23:59:59',
                            'status' => $lockedCycle->is_active ? 'published' : 'draft',
                            'exam_scheduling_requires_acceptance' => $newPolicy,
                            'version' => 1,
                        ]);
                        if ($newPolicy === false) {
                            $this->audit->handle('setup.window_exam_scheduling_policy_updated', [
                                'window_id' => $window->id,
                                'academic_cycle_id' => $lockedCycle->id,
                                'old_requires_acceptance' => true,
                                'new_requires_acceptance' => false,
                                'version' => 1,
                            ], $actorId);
                        }
                    }
                }

                $actorId = is_string($actor) ? $actor : (string) $actor->id;

                $this->audit->handle('setup.cycle_upserted', [
                    'cycle_id' => $lockedCycle->id,
                    'code' => $lockedCycle->code,
                    'school_year' => $lockedCycle->school_year,
                    'semester' => $lockedCycle->semester,
                ], $actorId);

                return $lockedCycle->fresh();
            }),
        );
    }
}
