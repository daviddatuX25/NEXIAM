<?php

use App\Admission\Actions\InitializeAttemptRequirementSet;
use App\Authorization\CapabilityCatalog;
use App\Models\Admission\AdmissionAttemptRequirementItem;
use App\Models\Foundation\AuditEvent;
use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeRequirement;
use App\Models\User;
use App\Setup\Actions\SetDocumentRequirementActive;
use App\Setup\Actions\UpdateDocumentRequirement;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

function documentRequirementManagementStaff(bool $authorized = true): User
{
    $institution = Institution::query()->firstOrCreate(
        ['code' => 'SYN-INST-001'],
        ['name' => 'Synthetic Institution'],
    );

    $actor = User::factory()->create();
    if ($authorized) {
        Permission::findOrCreate(CapabilityCatalog::SETUP_INSTITUTION_MANAGE, 'web');
        $actor->givePermissionTo(CapabilityCatalog::SETUP_INSTITUTION_MANAGE);
    }

    return $actor;
}

/** @param array<string, mixed> $overrides */
function documentRequirementRecord(array $overrides = []): IntakeRequirement
{
    $institution = Institution::current();

    return IntakeRequirement::query()->create(array_merge([
        'institution_id' => $institution->id,
        'code' => 'requirement-'.uniqid(),
        'label' => 'Supporting document',
        'applicant_track' => IntakeRequirement::TRACK_ALL,
        'item_kind' => IntakeRequirement::KIND_DOCUMENT,
        'is_mandatory' => true,
        'is_active' => true,
        'sort_order' => 100,
        'version' => 1,
    ], $overrides));
}

test('document requirement index create and edit pages expose the catalog contract', function (): void {
    $actor = documentRequirementManagementStaff();
    $this->actingAs($actor);

    $this->get(route('setup.requirements'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Setup/Requirements/Index')
            ->where('page_state', 'empty')
            ->has('requirements.data', 0)
            ->where('filters.search', '')
            ->where('filters.track', '')
            ->where('filters.kind', '')
            ->where('filters.mandatory', '')
            ->where('filters.status', '')
            ->has('tracks')
            ->has('kinds')
            ->has('capabilities.setup')
        );

    $this->get(route('setup.requirements.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Setup/Requirements/Create')
            ->has('tracks')
            ->has('kinds')
            ->where('defaults.applicant_track', 'freshman')
            ->where('defaults.item_kind', 'document')
            ->where('defaults.sort_order', 100)
            ->where('defaults.is_mandatory', true)
            ->where('defaults.is_active', true)
            ->has('capabilities.setup')
        );

    $requirement = documentRequirementRecord(['code' => 'form-138']);
    $this->get(route('setup.requirements.edit', $requirement))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Setup/Requirements/Edit')
            ->where('requirement.id', $requirement->id)
            ->where('requirement.code', 'form-138')
            ->where('requirement.version', 1)
            ->where('requirement.label', 'Supporting document')
            ->where('requirement.applicant_track', 'all')
            ->where('requirement.item_kind', 'document')
            ->has('tracks')
            ->has('kinds')
            ->has('capabilities.setup')
        );
});

test('document requirement routes deny unauthorized users and hide foreign institution records', function (): void {
    documentRequirementManagementStaff();
    $requirement = documentRequirementRecord(['code' => 'foreign-scope']);
    $foreignInstitution = Institution::query()->create(['code' => 'OTHER-INST', 'name' => 'Other Institution']);
    $foreign = documentRequirementRecord([
        'institution_id' => $foreignInstitution->id,
        'code' => 'foreign-requirement',
    ]);

    $unauthorized = documentRequirementManagementStaff(false);
    $this->actingAs($unauthorized)
        ->get(route('setup.requirements'))
        ->assertForbidden();

    $this->actingAs(documentRequirementManagementStaff())
        ->get(route('setup.requirements.edit', $foreign))
        ->assertNotFound();

    $this->put(route('setup.requirements.update', $foreign), [
        'label' => 'Changed label',
        'applicant_track' => 'freshman',
        'item_kind' => 'document',
        'is_mandatory' => true,
        'sort_order' => 100,
        'expected_version' => 1,
        'expected_policy_revision' => null,
    ])->assertNotFound();

    $this->patch(route('setup.requirements.toggle-active', $foreign), [
        'is_active' => false,
        'expected_version' => 1,
    ])->assertNotFound();

    expect($requirement->fresh()->label)->toBe('Supporting document')
        ->and($foreign->fresh()->is_active)->toBeTrue();
});

test('creating requirements normalizes codes defaults flags and scopes uniqueness by institution', function (): void {
    $actor = documentRequirementManagementStaff();
    $this->actingAs($actor);

    $this->post(route('setup.requirements.store'), [
        'code' => '  PSA_Birth  ',
        'label' => 'PSA Birth Certificate',
        'applicant_track' => 'freshman',
        'item_kind' => 'document',
        'sort_order' => 20,
    ])->assertRedirect();

    $requirement = IntakeRequirement::query()->where('institution_id', Institution::current()->id)
        ->where('code', 'psa_birth')->firstOrFail();
    expect($requirement->version)->toBe(1)
        ->and($requirement->is_mandatory)->toBeTrue()
        ->and($requirement->is_active)->toBeTrue()
        ->and(AuditEvent::query()->where('event_type', 'setup.intake_requirement_upserted')
            ->where('payload->requirement_id', $requirement->id)->exists())->toBeTrue();

    $this->post(route('setup.requirements.store'), [
        'code' => ' PSA_BIRTH ',
        'label' => 'Duplicate requirement',
        'applicant_track' => 'freshman',
        'item_kind' => 'document',
        'sort_order' => 30,
    ])->assertSessionHasErrors('code');

    $otherInstitution = Institution::query()->create(['code' => 'OTHER-UNIQUE', 'name' => 'Other Institution']);
    $sameCodeElsewhere = documentRequirementRecord([
        'institution_id' => $otherInstitution->id,
        'code' => 'psa_birth',
    ]);
    expect($sameCodeElsewhere->code)->toBe('psa_birth');
});

test('updates editable requirement fields with optimistic version checks and prohibits code changes', function (): void {
    $actor = documentRequirementManagementStaff();
    $requirement = documentRequirementRecord(['code' => 'tor']);
    $this->actingAs($actor)
        ->put(route('setup.requirements.update', $requirement), [
            'label' => 'Official Transcript',
            'applicant_track' => 'transferee',
            'item_kind' => 'container',
            'is_mandatory' => false,
            'is_active' => false,
            'sort_order' => 25,
            'expected_version' => 1,
            'expected_policy_revision' => null,
        ])
        ->assertRedirect();

    expect($requirement->fresh()->label)->toBe('Official Transcript')
        ->and($requirement->fresh()->applicant_track)->toBe('transferee')
        ->and($requirement->fresh()->item_kind)->toBe('container')
        ->and($requirement->fresh()->is_mandatory)->toBeFalse()
        ->and($requirement->fresh()->is_active)->toBeFalse()
        ->and($requirement->fresh()->sort_order)->toBe(25)
        ->and($requirement->fresh()->version)->toBe(2);

    $this->put(route('setup.requirements.update', $requirement), [
        'code' => 'renamed-code',
        'label' => 'Changed label',
        'applicant_track' => 'transferee',
        'item_kind' => 'container',
        'is_mandatory' => false,
        'sort_order' => 25,
        'expected_version' => 2,
        'expected_policy_revision' => 1,
    ])->assertSessionHasErrors('code');

    $this->put(route('setup.requirements.update', $requirement), [
        'label' => 'Stale update',
        'applicant_track' => 'transferee',
        'item_kind' => 'container',
        'is_mandatory' => false,
        'sort_order' => 25,
        'expected_version' => 1,
        'expected_policy_revision' => 1,
    ])->assertSessionHasErrors('expected_version');
});

test('active toggle only changes state once and rejects smuggled fields and stale versions', function (): void {
    $actor = documentRequirementManagementStaff();
    $requirement = documentRequirementRecord(['code' => 'toggle-target']);
    $url = route('setup.requirements.toggle-active', $requirement);
    $editableFields = $requirement->only(['code', 'label', 'applicant_track', 'item_kind', 'is_mandatory', 'sort_order']);

    $this->actingAs($actor)->patch($url, [
        'is_active' => false,
        'expected_version' => 1,
    ])->assertRedirect();
    expect($requirement->fresh()->is_active)->toBeFalse()
        ->and($requirement->fresh()->version)->toBe(2)
        ->and($requirement->fresh()->only(['code', 'label', 'applicant_track', 'item_kind', 'is_mandatory', 'sort_order']))
        ->toBe($editableFields);

    $this->patch($url, [
        'is_active' => false,
        'expected_version' => 2,
    ])->assertRedirect();
    expect($requirement->fresh()->version)->toBe(2)
        ->and($requirement->fresh()->only(['code', 'label', 'applicant_track', 'item_kind', 'is_mandatory', 'sort_order']))
        ->toBe($editableFields);

    foreach (['label', 'code', 'applicant_track'] as $field) {
        $payload = ['is_active' => true, 'expected_version' => 2, $field => 'smuggled'];
        $this->patch($url, $payload)->assertSessionHasErrors($field);
    }

    $this->patch($url, [
        'is_active' => true,
        'expected_version' => 1,
    ])->assertSessionHasErrors('expected_version');
    expect($requirement->fresh()->is_active)->toBeFalse()
        ->and($requirement->fresh()->version)->toBe(2);
});

test('requirement listing applies exact filters and escapes literal search wildcards', function (): void {
    $actor = documentRequirementManagementStaff();
    documentRequirementRecord(['code' => 'scope-all', 'label' => 'All-track record', 'applicant_track' => 'all']);
    documentRequirementRecord(['code' => 'scope-fresh', 'label' => 'Freshman record', 'applicant_track' => 'freshman']);
    documentRequirementRecord(['code' => 'scope-transfer', 'label' => 'Transferee record', 'applicant_track' => 'transferee']);
    documentRequirementRecord(['code' => 'scope-als', 'label' => 'ALS record', 'applicant_track' => 'als']);
    documentRequirementRecord(['code' => 'percent_100', 'label' => 'Grant 100% Complete', 'item_kind' => 'container', 'is_mandatory' => false, 'is_active' => false]);
    documentRequirementRecord(['code' => 'percentX100', 'label' => 'Grant 1000 Decoy', 'applicant_track' => 'transferee', 'is_mandatory' => false, 'is_active' => false]);
    $this->actingAs($actor);

    $codesFor = function (array $query): array {
        $page = $this->get(route('setup.requirements', $query));
        $page->assertOk()->assertInertia(fn (Assert $inertia) => $inertia->where('page_state', 'ready'));
        $rows = data_get($page->viewData('page'), 'props.requirements.data', []);

        return collect($rows)->pluck('code')->all();
    };

    expect($codesFor(['track' => 'all']))->toBe(['scope-all', 'percent_100'])
        ->and($codesFor(['track' => 'freshman']))->toBe(['scope-fresh'])
        ->and($codesFor(['track' => 'transferee']))->toBe(['scope-transfer', 'percentX100'])
        ->and($codesFor(['track' => 'als']))->toBe(['scope-als'])
        ->and($codesFor(['kind' => 'container']))->toBe(['percent_100'])
        ->and($codesFor(['mandatory' => 'optional']))->toBe(['percent_100', 'percentX100'])
        ->and($codesFor(['mandatory' => 'mandatory']))->toBe(['scope-all', 'scope-fresh', 'scope-transfer', 'scope-als'])
        ->and($codesFor(['status' => 'inactive']))->toBe(['percent_100', 'percentX100'])
        ->and($codesFor(['status' => 'active']))->toBe(['scope-all', 'scope-fresh', 'scope-transfer', 'scope-als'])
        ->and($codesFor(['search' => 'Grant 100%']))->toBe(['percent_100'])
        ->and($codesFor(['search' => 'percent_100']))->toBe(['percent_100']);

    $this->get(route('setup.requirements', ['search' => 'Freshman']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.search', 'Freshman')
            ->where('requirements.data.0.code', 'scope-fresh'));
});

test('editing and deactivating a catalog requirement leaves initialized attempt snapshots unchanged', function (): void {
    seedE2Foundation();
    $submission = submitSyntheticApplicant('requirement-catalog-snapshot@example.test', 'Catalog Snapshot');
    $registrar = User::query()->where('email', 'registrar.clerk@nexiam.test')->first() ?? User::query()->where('email', 'like', '%registrar%')->firstOrFail();
    $attempt = $submission['attempt'];
    $set = app(InitializeAttemptRequirementSet::class)->handle(
        $attempt,
        $registrar,
        (int) $attempt->version,
        'requirement-catalog-snapshot-init',
    );
    /** @var AdmissionAttemptRequirementItem $item */
    $item = $set->items()->firstOrFail();
    $snapshot = $item->only(['code', 'label', 'item_kind', 'is_mandatory', 'sort_order']);
    $catalog = IntakeRequirement::query()
        ->where('institution_id', $attempt->institution_id)
        ->where('code', $item->code)
        ->firstOrFail();

    $setupActor = documentRequirementManagementStaff();
    app(UpdateDocumentRequirement::class)->handle($setupActor, $catalog, [
        'label' => 'Prospective catalog label',
        'applicant_track' => 'all',
        'item_kind' => 'container',
        'is_mandatory' => ! (bool) $catalog->is_mandatory,
        'sort_order' => ((int) $catalog->sort_order) + 10,
        'expected_version' => (int) $catalog->version,
        'expected_policy_revision' => $catalog->currentPolicy?->revision,
    ]);
    $catalog->refresh();
    app(SetDocumentRequirementActive::class)->handle(
        $setupActor,
        $catalog,
        false,
        (int) $catalog->version,
    );

    expect($item->fresh()->only(['code', 'label', 'item_kind', 'is_mandatory', 'sort_order']))
        ->toBe($snapshot)
        ->and($catalog->fresh()->is_active)->toBeFalse()
        ->and($catalog->fresh()->label)->toBe('Prospective catalog label');
});
test('requirements management is available to registrar staff and institutional administrators', function (): void {
    seedE2Foundation();
    $actors = User::query()->whereIn('email', [
        'registrar.admin@nexiam.test',
        'registrar.clerk@nexiam.test',
        'admin.lead@nexiam.test',
    ])->get()->keyBy('email');

    expect($actors)->toHaveCount(3);
    foreach ($actors as $email => $actor) {
        $this->actingAs($actor)->get(route('setup.requirements.create'))->assertOk();

        $code = 'access-'.str_replace(['.', '@'], '-', $email);
        $this->actingAs($actor)->post(route('setup.requirements.store'), [
            'code' => $code,
            'label' => 'Access verified for '.$email,
            'applicant_track' => 'freshman',
            'item_kind' => 'document',
            'sort_order' => 200,
        ])->assertRedirect();

        expect(IntakeRequirement::query()->where('code', $code)->exists())->toBeTrue();
    }
});

test('creating a requirement with plain details, online toggles, and conditions persists an immutable policy and condition rows', function (): void {
    seedE2Foundation();
    $actor = documentRequirementManagementStaff();

    $response = $this->actingAs($actor)->post(route('setup.requirements.store'), [
        'code' => 'ncip_test',
        'label' => 'NCIP Certificate of Confirmation',
        'details_plain_text' => "Submit a clean copy of the NCIP certificate.\n- Must be signed by recognized tribal authority.",
        'applicant_track' => 'all',
        'item_kind' => 'document',
        'is_mandatory' => false,
        'is_active' => true,
        'sort_order' => 120,
        'online_submission_enabled' => true,
        'show_optional_upload_on_apply' => true,
        'condition_mode' => 'ALL',
        'conditions' => [
            ['field_key' => 'indigenous_peoples_status', 'equals_value' => 'yes'],
        ],
    ]);

    $response->assertRedirect(route('setup.requirements'));

    $req = IntakeRequirement::query()->where('code', 'ncip_test')->firstOrFail();
    expect($req->version)->toBe(1)
        ->and($req->details_plain_text)->toContain('Submit a clean copy')
        ->and($req->current_policy_id)->not->toBeNull();

    $policy = $req->currentPolicy;
    expect($policy)->not->toBeNull()
        ->and($policy->revision)->toBe(1)
        ->and($policy->online_submission_enabled)->toBeTrue()
        ->and($policy->show_optional_upload_on_apply)->toBeTrue()
        ->and($policy->condition_mode)->toBe('ALL')
        ->and($policy->conditions)->toHaveCount(1);

    $cond = $policy->conditions->first();
    expect($cond->field_key)->toBe('indigenous_peoples_status')
        ->and($cond->equals_value)->toBe('yes');
});

test('submitting show_optional_upload_on_apply true when online_submission_enabled is false is rejected by validation', function (): void {
    seedE2Foundation();
    $actor = documentRequirementManagementStaff();

    $response = $this->actingAs($actor)->post(route('setup.requirements.store'), [
        'code' => 'invalid_toggles',
        'label' => 'Invalid Toggles Test',
        'applicant_track' => 'all',
        'item_kind' => 'document',
        'online_submission_enabled' => false,
        'show_optional_upload_on_apply' => true,
    ]);

    $response->assertSessionHasErrors(['show_optional_upload_on_apply']);
});

test('duplicate condition keys are rejected by validation', function (): void {
    seedE2Foundation();
    $actor = documentRequirementManagementStaff();

    $response = $this->actingAs($actor)->post(route('setup.requirements.store'), [
        'code' => 'dup_conditions',
        'label' => 'Duplicate Conditions Test',
        'applicant_track' => 'all',
        'item_kind' => 'document',
        'conditions' => [
            ['field_key' => 'pwd_status', 'equals_value' => 'yes'],
            ['field_key' => 'pwd_status', 'equals_value' => 'no'],
        ],
    ]);

    $response->assertSessionHasErrors(['conditions.0.field_key', 'conditions.1.field_key']);
});

test('updating a requirement creates a new policy revision, preserves predecessor link, and bumps root version', function (): void {
    seedE2Foundation();
    $actor = documentRequirementManagementStaff();

    $this->actingAs($actor)->post(route('setup.requirements.store'), [
        'code' => 'update_policy_test',
        'label' => 'Initial Label',
        'applicant_track' => 'freshman',
        'item_kind' => 'document',
        'online_submission_enabled' => false,
        'show_optional_upload_on_apply' => false,
    ]);

    $req = IntakeRequirement::query()->where('code', 'update_policy_test')->firstOrFail();
    $v1PolicyId = $req->current_policy_id;
    expect($req->version)->toBe(1);

    $updateResponse = $this->actingAs($actor)->put(route('setup.requirements.update', $req), [
        'label' => 'Updated Label With Online',
        'applicant_track' => 'freshman',
        'item_kind' => 'document',
        'is_mandatory' => false,
        'sort_order' => 50,
        'online_submission_enabled' => true,
        'show_optional_upload_on_apply' => true,
        'condition_mode' => 'ANY',
        'conditions' => [
            ['field_key' => 'pwd_status', 'equals_value' => 'yes'],
        ],
        'expected_version' => 1,
        'expected_policy_revision' => 1,
    ]);

    $updateResponse->assertRedirect(route('setup.requirements'));

    $req->refresh();
    expect($req->version)->toBe(2)
        ->and($req->label)->toBe('Updated Label With Online')
        ->and($req->current_policy_id)->not->toBe($v1PolicyId);

    $v2Policy = $req->currentPolicy;
    expect($v2Policy->revision)->toBe(2)
        ->and($v2Policy->predecessor_policy_id)->toBe($v1PolicyId)
        ->and($v2Policy->online_submission_enabled)->toBeTrue()
        ->and($v2Policy->show_optional_upload_on_apply)->toBeTrue()
        ->and($v2Policy->conditions)->toHaveCount(1);
});

test('updating with stale expected_policy_revision fails validation', function (): void {
    seedE2Foundation();
    $actor = documentRequirementManagementStaff();

    $this->actingAs($actor)->post(route('setup.requirements.store'), [
        'code' => 'stale_policy_test',
        'label' => 'Stale Policy Test',
        'applicant_track' => 'freshman',
        'item_kind' => 'document',
    ]);

    $req = IntakeRequirement::query()->where('code', 'stale_policy_test')->firstOrFail();

    $response = $this->actingAs($actor)->put(route('setup.requirements.update', $req), [
        'label' => 'Attempt Stale Update',
        'applicant_track' => 'freshman',
        'item_kind' => 'document',
        'is_mandatory' => true,
        'sort_order' => 100,
        'expected_version' => 1,
        'expected_policy_revision' => 999, // Stale
    ]);

    $response->assertSessionHasErrors(['expected_policy_revision']);
});

test('toggling requirement active state snapshots a new policy revision with updated is_active flag', function (): void {
    seedE2Foundation();
    $actor = documentRequirementManagementStaff();

    $this->actingAs($actor)->post(route('setup.requirements.store'), [
        'code' => 'toggle_active_test',
        'label' => 'Toggle Active Test',
        'applicant_track' => 'all',
        'item_kind' => 'document',
        'is_active' => true,
    ]);

    $req = IntakeRequirement::query()->where('code', 'toggle_active_test')->firstOrFail();
    $initialPolicy = $req->currentPolicy;
    expect($initialPolicy->is_active)->toBeTrue();

    $this->actingAs($actor)->patch(route('setup.requirements.toggle-active', $req), [
        'is_active' => false,
        'expected_version' => 1,
    ]);

    $req->refresh();
    expect($req->is_active)->toBeFalse()
        ->and($req->version)->toBe(2);

    $updatedPolicy = $req->currentPolicy;
    expect($updatedPolicy->revision)->toBe(2)
        ->and($updatedPolicy->is_active)->toBeFalse()
        ->and($updatedPolicy->predecessor_policy_id)->toBe($initialPolicy->id);
});

test('an unrelated requirement edit preserves official photo use through the returned management form', function (): void {
    $actor = documentRequirementManagementStaff();
    $requirement = documentRequirementRecord(['code' => 'passport_photos']);
    $this->actingAs($actor)->put(route('setup.requirements.update', $requirement), [
        'label' => $requirement->label,
        'details_plain_text' => 'Two physical nametagged photos remain required.',
        'applicant_track' => 'all',
        'item_kind' => 'document',
        'is_mandatory' => true,
        'is_active' => true,
        'sort_order' => 100,
        'online_submission_enabled' => true,
        'show_optional_upload_on_apply' => true,
        'include_photo_on_official_form' => true,
        'condition_mode' => 'ALL',
        'conditions' => [],
        'expected_version' => 1,
        'expected_policy_revision' => null,
    ])->assertSessionHasNoErrors()->assertRedirect(route('setup.requirements'));

    $editor = $this->get(route('setup.requirements.edit', $requirement))
        ->assertOk()->inertiaProps('requirement');
    $payload = array_intersect_key($editor, array_flip([
        'label', 'details_plain_text', 'applicant_track', 'item_kind', 'is_mandatory',
        'is_active', 'sort_order', 'online_submission_enabled', 'show_optional_upload_on_apply',
        'condition_mode', 'conditions', 'expected_policy_revision',
    ]));
    $payload['label'] = 'Physical nametagged photographs';
    $payload['expected_version'] = $editor['version'];
    $payload['include_photo_on_official_form'] = (bool) ($editor['include_photo_on_official_form'] ?? false);
    $this->put(route('setup.requirements.update', $requirement), $payload)
        ->assertSessionHasNoErrors()->assertRedirect(route('setup.requirements'));

    $listing = $this->get(route('setup.requirements'))
        ->assertOk()->inertiaProps('requirements.data');
    $current = collect($listing)->firstWhere('id', $requirement->getKey());
    expect($current['include_photo_on_official_form'])->toBeTrue();
});
