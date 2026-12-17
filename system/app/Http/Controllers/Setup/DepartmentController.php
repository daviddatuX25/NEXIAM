<?php

namespace App\Http\Controllers\Setup;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Setup\Concerns\HasSetupCapabilities;
use App\Http\Requests\Setup\StoreDepartmentRequest;
use App\Http\Requests\Setup\UpdateDepartmentRequest;
use App\Models\Foundation\Department;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Room;
use App\Models\StaffProfile;
use App\Models\User;
use App\Staffing\Support\StaffAuthorityFence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DepartmentController extends Controller
{
    use HasSetupCapabilities;

    public function index(Request $request, CapabilityAuthorizer $authorizer): Response
    {
        $this->requireProgramSetup($authorizer, $request);

        $officeMappingAvailable = Schema::hasColumn('departments', 'office_room_id');
        $institution = Institution::current();
        $departmentRelations = [
            'dean:id,name,email',
            'programs:id,code,name,department_id,is_active',
        ];
        if ($officeMappingAvailable) {
            $departmentRelations[] = 'officeRoom:id,code,name,building_name,floor_level';
        }
        $departments = Department::query()
            ->where('institution_id', $institution->id)
            ->with($departmentRelations)
            ->withCount('programs')
            ->orderBy('code')
            ->get();

        $eligibleDeans = User::query()
            ->whereHas('staffProfile', fn ($q) => $q
                ->where('institution_id', $institution->id)
                ->where('status', StaffProfile::STATUS_ACTIVE))
            ->get(['id', 'name', 'email']);
        $officeRooms = $officeMappingAvailable
            ? Room::query()
                ->where('institution_id', $institution->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'space_kind', 'building_name', 'floor_level'])
            : collect();

        return Inertia::render('Setup/Departments', [
            'page_state' => 'ready',
            'departments' => $departments,
            'eligible_deans' => $eligibleDeans,
            'office_rooms' => $officeRooms,
            'capabilities' => $this->capabilities($authorizer, $request),
            'office_mapping_available' => $officeMappingAvailable,
        ]);
    }

    public function store(
        StoreDepartmentRequest $request,
        CapabilityAuthorizer $authorizer,
        RecordAuditEvent $audit,
        StaffAuthorityFence $authorityFence,
    ): RedirectResponse {
        $validated = $request->validated();
        $deanUserId = ($validated['dean_user_id'] ?? null) === null ? null : (int) $validated['dean_user_id'];
        $targets = $this->deanTargetsForFence([$deanUserId]);

        return DB::transaction(function () use ($request, $authorizer, $audit, $authorityFence, $validated, $deanUserId, $targets): RedirectResponse {
            $actor = $request->user();
            abort_unless($actor instanceof User, 403);
            $fenced = $authorityFence->lock($actor, $targets);
            $freshActor = $fenced['actor'];
            $institutionId = $fenced['institution_id'];
            $this->authorizeProgramSetup($authorizer, $freshActor, $institutionId);
            $dean = $this->fencedTarget($fenced['targets'], $deanUserId);
            $this->assertDeanCanBeAssigned($dean, $institutionId);

            $code = strtoupper((string) $validated['code']);
            if (Department::query()->where('institution_id', $institutionId)->where('code', $code)->exists()) {
                throw ValidationException::withMessages(['code' => 'This department code is already in use in the institution.']);
            }

            $department = Department::query()->create([
                'institution_id' => $institutionId,
                'code' => $code,
                'name' => $validated['name'],
                'dean_user_id' => $deanUserId,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            if ($dean !== null) {
                $dean->staffProfile->forceFill(['department_id' => $department->id])->save();
            }

            $audit->handle('setup.department_upserted', [
                'department_id' => $department->id,
                'code' => $department->code,
                'dean_user_id' => $department->dean_user_id,
                'is_active' => $department->is_active,
            ], (string) $freshActor->id);

            return back()->with('status', "College / Department {$department->code} created.");
        });
    }

    public function update(
        UpdateDepartmentRequest $request,
        Department $department,
        CapabilityAuthorizer $authorizer,
        RecordAuditEvent $audit,
        StaffAuthorityFence $authorityFence,
    ): RedirectResponse {
        $this->requireCurrentInstitution($department);
        $validated = $request->validated();
        $previousDeanId = $department->dean_user_id === null ? null : (int) $department->dean_user_id;
        $newDeanId = ($validated['dean_user_id'] ?? null) === null ? null : (int) $validated['dean_user_id'];
        $targets = $this->deanTargetsForFence([$previousDeanId, $newDeanId]);

        return DB::transaction(function () use ($request, $department, $authorizer, $audit, $authorityFence, $validated, $previousDeanId, $newDeanId, $targets): RedirectResponse {
            $actor = $request->user();
            abort_unless($actor instanceof User, 403);
            $fenced = $authorityFence->lock($actor, $targets);
            $freshActor = $fenced['actor'];
            $institutionId = $fenced['institution_id'];
            abort_unless((int) $department->institution_id === $institutionId, 404);
            $this->authorizeProgramSetup($authorizer, $freshActor, $institutionId);

            $lockedDepartment = Department::query()
                ->whereKey($department->getKey())
                ->where('institution_id', $institutionId)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedPreviousDeanId = $lockedDepartment->dean_user_id === null ? null : (int) $lockedDepartment->dean_user_id;
            if ($lockedPreviousDeanId !== $previousDeanId) {
                throw new ConflictHttpException('The department Dean assignment changed. Refresh and review the current assignment.');
            }

            $previousDean = $this->fencedTarget($fenced['targets'], $previousDeanId);
            $newDean = $this->fencedTarget($fenced['targets'], $newDeanId);
            $this->assertDeanCanBeAssigned($newDean, $institutionId);

            $updates = [
                'name' => $validated['name'],
                'dean_user_id' => $newDeanId,
                'is_active' => (bool) $validated['is_active'],
            ];
            if (Schema::hasColumn('departments', 'office_room_id')
                && array_key_exists('office_room_id', $validated)) {
                $updates['office_room_id'] = $validated['office_room_id'] ?: null;
            }
            $lockedDepartment->forceFill($updates)->save();

            if ($previousDeanId !== $newDeanId) {
                $previousProfile = $previousDean?->staffProfile;
                if ($previousProfile !== null && (int) $previousProfile->department_id === (int) $lockedDepartment->id) {
                    $previousProfile->forceFill(['department_id' => null])->save();
                }
                if ($newDean !== null) {
                    $newDean->staffProfile->forceFill(['department_id' => $lockedDepartment->id])->save();
                }
            }

            $audit->handle('setup.department_upserted', [
                'department_id' => $lockedDepartment->id,
                'code' => $lockedDepartment->code,
                'dean_user_id' => $lockedDepartment->dean_user_id,
                'office_room_id' => $lockedDepartment->office_room_id,
                'is_active' => $lockedDepartment->is_active,
            ], (string) $freshActor->id);

            return back()->with('status', "Department {$lockedDepartment->code} updated.");
        });
    }

    public function toggleActive(
        Department $department,
        CapabilityAuthorizer $authorizer,
        RecordAuditEvent $audit,
        Request $request,
        StaffAuthorityFence $authorityFence,
    ): RedirectResponse {
        $this->requireCurrentInstitution($department);
        $currentDeanId = $department->dean_user_id === null ? null : (int) $department->dean_user_id;
        $wasActive = (bool) $department->is_active;
        $targets = $this->deanTargetsForFence([$currentDeanId]);

        return DB::transaction(function () use ($department, $authorizer, $audit, $request, $authorityFence, $currentDeanId, $wasActive, $targets): RedirectResponse {
            $actor = $request->user();
            abort_unless($actor instanceof User, 403);
            $fenced = $authorityFence->lock($actor, $targets);
            $freshActor = $fenced['actor'];
            $institutionId = $fenced['institution_id'];
            abort_unless((int) $department->institution_id === $institutionId, 404);
            $this->authorizeProgramSetup($authorizer, $freshActor, $institutionId);

            $lockedDepartment = Department::query()
                ->whereKey($department->getKey())
                ->where('institution_id', $institutionId)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedDeanId = $lockedDepartment->dean_user_id === null ? null : (int) $lockedDepartment->dean_user_id;
            if ($lockedDeanId !== $currentDeanId || (bool) $lockedDepartment->is_active !== $wasActive) {
                throw new ConflictHttpException('The department changed. Refresh and review the current status.');
            }

            $lockedDepartment->forceFill(['is_active' => ! $lockedDepartment->is_active])->save();
            $audit->handle('setup.department_status_toggled', [
                'department_id' => $lockedDepartment->id,
                'code' => $lockedDepartment->code,
                'is_active' => $lockedDepartment->is_active,
            ], (string) $freshActor->id);

            return back()->with('status', "Department {$lockedDepartment->code} status updated.");
        });
    }

    private function requireCurrentInstitution(Department $department): void
    {
        abort_unless((int) $department->institution_id === (int) Institution::current()->id, 404);
    }

    private function authorizeProgramSetup(CapabilityAuthorizer $authorizer, User $actor, int $institutionId): void
    {
        abort_unless($authorizer->decideFresh(
            $actor,
            CapabilityCatalog::SETUP_PROGRAMS_MANAGE,
            ['institution_id' => $institutionId],
        )->allowed, 403);
    }

    /**
     * @param  list<int|null>  $deanUserIds
     * @return list<User>
     */
    private function deanTargetsForFence(array $deanUserIds): array
    {
        $targetIds = array_values(array_unique(array_filter(
            array_map(static fn (?int $id): int => (int) ($id ?? 0), $deanUserIds),
            static fn (int $id): bool => $id > 0,
        )));
        if ($targetIds === []) {
            return [];
        }

        $targets = User::query()->whereIn('id', $targetIds)->get();
        if ($targets->count() !== count($targetIds)) {
            throw ValidationException::withMessages(['dean_user_id' => 'The selected Dean is no longer available.']);
        }

        return $targets->all();
    }

    /**
     * @param  list<User>  $targets
     */
    private function fencedTarget(array $targets, ?int $targetId): ?User
    {
        if ($targetId === null) {
            return null;
        }

        foreach ($targets as $target) {
            if ((int) $target->getKey() === $targetId) {
                return $target;
            }
        }

        throw ValidationException::withMessages(['dean_user_id' => 'The selected Dean is no longer available.']);
    }

    private function assertDeanCanBeAssigned(?User $dean, int $institutionId): void
    {
        if ($dean === null) {
            return;
        }

        $profile = $dean->staffProfile;
        if ($profile === null || ! $profile->isActive() || $profile->deactivated_at !== null
            || (int) $profile->institution_id !== $institutionId) {
            throw ValidationException::withMessages(['dean_user_id' => 'Select an active staff member in this institution.']);
        }
    }
}
