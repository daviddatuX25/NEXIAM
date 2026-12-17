<?php

use App\Models\ResultSheetSignatoryAssignment;
use App\Models\StaffProfile;
use App\Models\User;
use App\ResultSheet\Enums\ResultSheetSignatoryPosition;
use App\ResultSheet\Support\ResultSheetPlaceholderService;
use App\Staffing\Actions\UpdateStaffAssignment;
use Illuminate\Validation\ValidationException;

function currentSignatoryOwnersForInstitution(int $institutionId): array
{
    $owners = array_fill_keys(ResultSheetSignatoryPosition::values(), null);

    foreach (ResultSheetSignatoryAssignment::query()->where('institution_id', $institutionId)->get() as $assignment) {
        $owners[$assignment->role_key->value] = (int) $assignment->user_id;
    }

    return $owners;
}
function currentSignatoryVersionForInstitution(int $institutionId): string
{
    return hash('sha256', json_encode(currentSignatoryOwnersForInstitution($institutionId), JSON_THROW_ON_ERROR));
}

it('projects structured staff identity and role ownership to the HR edit page', function (): void {
    seedE2Foundation();
    $hr = User::query()->where('email', config('seed.hr.email'))->firstOrFail();
    $target = User::query()->where('email', 'staff.guidance@nexiam.test')->firstOrFail();
    ResultSheetSignatoryAssignment::factory()->create([
        'institution_id' => $target->staffProfile->institution_id,
        'role_key' => ResultSheetSignatoryPosition::GuidanceCounselor,
        'user_id' => $target->id,
    ]);

    $this->actingAs($hr)
        ->get(route('staff.personnel.edit', $target))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Staff/Personnel/Edit')
            ->where('user.first_name', 'Mara')
            ->where('user.last_name', 'Santos')
            ->where('user.credentials', 'RGC, RPm')
            ->where('selected_signatory_positions', fn ($roles) => collect($roles)->contains('guidance_counselor'))
            ->where('signatory_positions.0.key', 'guidance_counselor')
            ->where('signatory_positions.0.user_id', $target->id)
            ->where('signatory_positions.0.user_name', 'Mara Santos')
            ->where('signatory_assignment_version', fn ($version) => is_string($version) && strlen($version) === 64));
});

it('assigns a signatory position transactionally and rejects stale owner snapshots', function (): void {
    seedE2Foundation();
    $hr = User::query()->where('email', config('seed.hr.email'))->firstOrFail();
    $target = User::query()->where('email', 'staff.guidance@nexiam.test')->firstOrFail();
    $institutionId = (int) $target->staffProfile->institution_id;
    $testingCoordinator = ResultSheetSignatoryPosition::TestingCoordinator->value;
    ResultSheetSignatoryAssignment::query()
        ->where('institution_id', $institutionId)
        ->where('role_key', $testingCoordinator)
        ->delete();
    $expectedOwners = currentSignatoryVersionForInstitution($institutionId);

    $updated = app(UpdateStaffAssignment::class)->handle(
        actor: $hr,
        target: $target,
        identity: null,
        email: $target->email,
        office: $target->staffProfile->office,
        programCodes: $target->staffProfile->program_codes,
        activeCycleCode: $target->staffProfile->active_cycle_code,
        signatoryRoles: [
            ResultSheetSignatoryPosition::GuidanceCounselor->value,
            $testingCoordinator,
        ],
        expectedSignatoryAssignments: $expectedOwners,
    );

    $assignment = ResultSheetSignatoryAssignment::query()
        ->where('institution_id', $institutionId)
        ->where('role_key', $testingCoordinator)
        ->firstOrFail();
    expect($updated->id)->toBe($target->id)
        ->and($assignment->user_id)->toBe($target->id);

    $staleOwners = currentSignatoryVersionForInstitution($institutionId);
    ResultSheetSignatoryAssignment::query()->updateOrCreate(
        ['institution_id' => $institutionId, 'role_key' => $testingCoordinator],
        ['user_id' => $hr->id],
    );

    expect(fn () => app(UpdateStaffAssignment::class)->handle(
        actor: $hr,
        target: $target,
        identity: null,
        email: $target->email,
        office: $target->staffProfile->office,
        programCodes: $target->staffProfile->program_codes,
        activeCycleCode: $target->staffProfile->active_cycle_code,
        signatoryRoles: [ResultSheetSignatoryPosition::GuidanceCounselor->value],
        expectedSignatoryAssignments: $staleOwners,
    ))->toThrow(ValidationException::class);

    expect(ResultSheetSignatoryAssignment::query()
        ->where('institution_id', $institutionId)
        ->where('role_key', $testingCoordinator)
        ->value('user_id'))->toBe($hr->id);
});

it('does not allow an unstructured legacy profile to become a signatory', function (): void {
    seedE2Foundation();
    $hr = User::query()->where('email', config('seed.hr.email'))->firstOrFail();
    $legacy = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

    expect($legacy->staffProfile->fullName())->toBeNull();
    expect(fn () => app(UpdateStaffAssignment::class)->handle(
        actor: $hr,
        target: $legacy,
        identity: null,
        email: $legacy->email,
        office: $legacy->staffProfile->office,
        signatoryRoles: [ResultSheetSignatoryPosition::GuidanceCounselor->value],
        expectedSignatoryAssignments: currentSignatoryVersionForInstitution((int) $legacy->staffProfile->institution_id),
    ))->toThrow(ValidationException::class);
});

it('preserves optional credentials when HR updates identity without submitting them', function (): void {
    seedE2Foundation();
    $hr = User::query()->where('email', config('seed.hr.email'))->firstOrFail();
    $target = User::query()->where('email', 'staff.guidance@nexiam.test')->firstOrFail();

    $this->actingAs($hr)->put(route('staff.personnel.update', $target), [
        'first_name' => 'Mara',
        'middle_name' => 'Inez',
        'last_name' => 'Santos',
        'email' => $target->email,
        'office' => 'guidance',
    ])->assertRedirect(route('staff.personnel.index'));

    $updated = $target->fresh()->load('staffProfile');
    expect($updated->name)->toBe('Mara Inez Santos')
        ->and($updated->staffProfile->credentials)->toBe('RGC, RPm');

    $this->actingAs($hr)->put(route('staff.personnel.update', $updated), [
        'credentials' => 'RGC, RPm, LPT',
        'email' => $updated->email,
        'office' => 'guidance',
    ])->assertRedirect(route('staff.personnel.index'));
    expect($updated->fresh()->name)->toBe('Mara Inez Santos')
        ->and($updated->fresh()->staffProfile->credentials)->toBe('RGC, RPm, LPT');

    $this->actingAs($hr)->put(route('staff.personnel.update', $updated), [
        'credentials' => null,
        'email' => $updated->email,
        'office' => 'guidance',
    ])->assertRedirect(route('staff.personnel.index'));
    expect($updated->fresh()->name)->toBe('Mara Inez Santos')
        ->and($updated->fresh()->staffProfile->credentials)->toBeNull();
});

it('renders blank signatory tags rather than an unstructured legacy full name', function (): void {
    seedE2Foundation();
    $legacy = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institutionId = (int) $legacy->staffProfile->institution_id;
    ResultSheetSignatoryAssignment::query()->updateOrCreate(
        [
            'institution_id' => $institutionId,
            'role_key' => ResultSheetSignatoryPosition::GuidanceCounselor->value,
        ],
        ['user_id' => $legacy->id],
    );

    $replacements = app(ResultSheetPlaceholderService::class)->buildReplacements([[
        'institution_id' => $institutionId,
        'name' => 'Taylor Applicant',
        'scores' => [],
    ]]);

    expect($replacements['full_name'])->toBe('Taylor Applicant')
        ->and($replacements['full_name_and_credentials'])->toBe('')
        ->and($replacements['guidance_counselor_name'])->toBe('');
});

it('prevents office-level personnel actors from changing signatory ownership', function (): void {
    seedE2Foundation();
    $actor = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    $target = User::query()->where('email', 'registrar.clerk@nexiam.test')->firstOrFail();
    $institutionId = (int) $target->staffProfile->institution_id;

    expect(fn () => app(UpdateStaffAssignment::class)->handle(
        actor: $actor,
        target: $target,
        identity: null,
        email: $target->email,
        office: 'registrar',
        programCodes: [],
        activeCycleCode: $target->staffProfile->active_cycle_code,
        signatoryRoles: [],
        expectedSignatoryAssignments: currentSignatoryVersionForInstitution($institutionId),
    ))->toThrow(RuntimeException::class, 'Only HR may manage result-sheet signatories.');
    expect(fn () => app(UpdateStaffAssignment::class)->handle(
        actor: $actor,
        target: $target,
        identity: null,
        email: $target->email,
        office: 'registrar',
        credentials: 'LPT',
        credentialsProvided: true,
    ))->toThrow(RuntimeException::class, 'Only HR may set or clear professional credentials.');
});

it('renders assigned signatory fields empty once the assigned profile becomes inactive', function (): void {
    seedE2Foundation();
    $signatory = User::query()->where('email', 'staff.guidance@nexiam.test')->firstOrFail();
    $institutionId = (int) $signatory->staffProfile->institution_id;
    ResultSheetSignatoryAssignment::query()->updateOrCreate(
        [
            'institution_id' => $institutionId,
            'role_key' => ResultSheetSignatoryPosition::GuidanceCounselor->value,
        ],
        ['user_id' => $signatory->id],
    );
    $signatory->staffProfile->update(['status' => StaffProfile::STATUS_INACTIVE]);

    $replacements = app(ResultSheetPlaceholderService::class)->buildReplacements([[
        'institution_id' => $institutionId,
        'name' => 'Jordan Applicant',
        'scores' => [],
    ]]);

    expect($replacements['guidance_counselor_name'])->toBe('')
        ->and($replacements['guidance_counselor_credentials'])->toBe('')
        ->and($replacements['guidance_counselor_full_name_and_credentials'])->toBe('')
        ->and($replacements['full_name_and_credentials'])->toBe('');
});

it('does not expose another institution staff identity or signatory controls to HR', function (): void {
    seedE2Foundation();
    $hr = User::query()->where('email', config('seed.hr.email'))->firstOrFail();
    $target = User::query()->where('email', 'staff.guidance@nexiam.test')->firstOrFail();
    $foreign = $hr->staffProfile->institution->replicate();
    $foreign->code = 'FOREIGN-IDENTITY';
    $foreign->name = 'Foreign identity test institution';
    $foreign->save();
    $target->staffProfile->update(['institution_id' => $foreign->id]);

    $this->actingAs($hr)
        ->get(route('staff.personnel.edit', $target))
        ->assertForbidden();
});
