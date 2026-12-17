<?php

use App\Assessment\Actions\AssembleTestKitPreparation;
use App\Assessment\Actions\CreateTestKitPreparation;
use App\Assessment\Actions\Omr\Operational\CompareOmrDiagnosticRun;
use App\Assessment\Actions\Omr\Operational\CompleteOmrDiagnosticRun;
use App\Assessment\Actions\RecordTestKitAcceptanceReceipt;
use App\Assessment\Actions\SaveTestKitPreparation;
use App\Assessment\Actions\StartTestKitPreparation;
use App\Assessment\Support\KitCompositionContext;
use App\Assessment\Support\TestKitEligibility;
use App\Models\Assessment\TestKit;
use App\Models\Assessment\TestKitPreparation;
use App\Models\Assessment\TestKitVersion;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery\MockInterface;

beforeEach(function (): void {
    seedE2Foundation();
});

test('matching saves the actual preparation projection and reopens it without weakening stale guards', function (): void {
    require_once __DIR__.'/../../Support/TestKitHelpers.php';
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $fixture = testKitAcceptanceFixture($guidance, Institution::current(), assemble: false, scenario: 'opaque-swapped');
    $kit = $fixture['kit'];
    $url = route('setup.exam-materials.test-kits.preparation.composition', ['testKit' => $kit->id]);
    $projection = actingAsAdmissionSupportStaff($this, $guidance)->getJson($url)
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->json();
    $resolved = app(KitCompositionContext::class)->resolvePreparation($fixture['preparation']->fresh());

    expect($projection['component_vector'])->toBe($resolved['component_vector'])
        ->and($projection['context']['component_vector_sha256'])->toBe($resolved['component_vector_sha256'])
        ->and($projection['rows'])->toHaveCount(2);
    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.show', ['testKit' => $kit->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('composition.component_vector', $projection['component_vector'])
            ->where('composition.context', $projection['context']));

    $payload = [
        'preparation_id' => $projection['preparation_id'],
        'expected_revision' => $projection['revision'],
        'component_vector' => $projection['component_vector'],
        'rows' => [$projection['rows'][0]],
        'idempotency_key' => (string) Str::uuid(),
    ];
    $partial = actingAsAdmissionSupportStaff($this, $guidance)
        ->putJson($projection['save_url'], $payload)
        ->assertOk()
        ->assertJsonPath('map_complete', false)
        ->assertJsonPath('matched', 1)
        ->json();
    $completePayload = [
        ...$payload,
        'expected_revision' => $partial['revision'],
        'component_vector' => $partial['component_vector'],
        'rows' => $projection['rows'],
        'idempotency_key' => (string) Str::uuid(),
    ];
    $saved = actingAsAdmissionSupportStaff($this, $guidance)
        ->putJson($partial['save_url'], $completePayload)
        ->assertOk()
        ->assertJsonPath('map_complete', true)
        ->assertJsonPath('matched', 2)
        ->assertJsonPath('revision', $projection['revision'] + 2)
        ->json();
    $reopened = actingAsAdmissionSupportStaff($this, $guidance)->getJson($url)->assertOk()->json();
    expect($reopened['component_vector'])->toBe($projection['component_vector'])
        ->and($reopened['rows'])->toBe($projection['rows'])
        ->and($reopened['context'])->toBe($saved['context']);

    actingAsAdmissionSupportStaff($this, $guidance)
        ->putJson($projection['save_url'], [...$payload, 'idempotency_key' => (string) Str::uuid()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('expected_revision');
    $staleVector = $reopened['component_vector'];
    $staleVector['profile']['content_sha256'] = str_repeat('0', 64);
    actingAsAdmissionSupportStaff($this, $guidance)
        ->putJson($reopened['save_url'], [
            ...$completePayload,
            'expected_revision' => $reopened['revision'],
            'component_vector' => $staleVector,
            'idempotency_key' => (string) Str::uuid(),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('component_vector');
    expect((int) $fixture['preparation']->fresh()->revision)->toBe($saved['revision'])
        ->and(TestKitVersion::query()->where('test_kit_id', $kit->id)->count())->toBe(0);
});

test('generated Test Setup links pin the latest locked edition or open draft and reject wrong Kit context', function (): void {
    require_once __DIR__.'/../../Support/TestKitHelpers.php';
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $fixture = testKitAcceptanceFixture($guidance, Institution::current());
    $kit = $fixture['kit'];
    $version = $fixture['version'];
    $secondFixture = testKitAcceptanceFixture($guidance, Institution::current());
    $secondProfile = $secondFixture['profile'];
    $secondPreparation = app(StartTestKitPreparation::class)->handle($guidance, (int) $kit->id, [
        'expected_family_version' => (int) $version->version_number,
        'idempotency_key' => (string) Str::uuid(),
    ]);
    $secondPreparation = app(SaveTestKitPreparation::class)->handle($guidance, (int) $kit->id, [
        'preparation_id' => (int) $secondPreparation->id,
        'expected_revision' => (int) $secondPreparation->revision,
        'idempotency_key' => (string) Str::uuid(),
        'answer_sheet_draft_id' => null,
        'test_instrument_version_id' => (int) $secondProfile->id,
        'norm_package_version_id' => null,
        'template_version_id' => (int) $secondFixture['sheet']->id,
        'booklet_version_id' => (int) $secondFixture['booklet']->id,
        'booklet_set_id' => (int) $secondFixture['set']->id,
    ]);
    $secondComposition = app(\App\Assessment\Queries\TestKitCompositionQuery::class)
        ->forPreparation($guidance, $kit, $secondPreparation);
    $secondRows = app(\App\Assessment\Queries\TestKitCompositionQuery::class)
        ->forVersion($guidance, $secondFixture['kit'], $secondFixture['version'])['rows'];
    $secondPreparation = app(\App\Assessment\Actions\SaveTestKitComposition::class)->handle($guidance, (int) $kit->id, [
        'preparation_id' => (int) $secondPreparation->id,
        'expected_revision' => (int) $secondPreparation->revision,
        'component_vector' => $secondComposition['component_vector'],
        'rows' => $secondRows,
        'idempotency_key' => (string) Str::uuid(),
    ]);
    $secondVersion = app(AssembleTestKitPreparation::class)->handle($guidance, (int) $kit->id, [
        'preparation_id' => (int) $secondPreparation->id,
        'expected_revision' => (int) $secondPreparation->revision,
        'idempotency_key' => (string) Str::uuid(),
    ]);
    expect((int) $secondProfile->id)->not->toBe((int) $fixture['profile']->id)
        ->and((int) $secondVersion->test_kit_id)->toBe((int) $kit->id)
        ->and((int) $secondVersion->version_number)->toBe(2)
        ->and($kit->fresh()->openPreparation)->toBeNull();

    $latestLockedUrl = route('setup.exam-materials.test-kits.test-setup', [
        'testKit' => $kit->id,
        'test_kit_id' => $kit->id,
        'test_kit_version_id' => $secondVersion->id,
    ], absolute: false);
    $lockedUrl = route('setup.exam-materials.test-kits.test-setup', [
        'testKit' => $kit->id,
        'test_kit_id' => $kit->id,
        'test_kit_version_id' => $version->id,
    ], absolute: false);
    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('test_kits', function (Collection $kits) use ($kit, $secondVersion, $latestLockedUrl): bool {
                $card = $kits->firstWhere('id', $kit->id);

                return $card['preparation'] === null
                    && $card['latest_version']['id'] === (int) $secondVersion->id
                    && $card['latest_version']['version_number'] === 2
                    && $card['test_setup_url'] === $latestLockedUrl;
            })
            ->where('actions.test_setup', route('setup.test-instruments.index', [], false)));
    actingAsAdmissionSupportStaff($this, $guidance)->get($latestLockedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Setup/TestKits/TestSetup')
            ->where('kit_context.test_kit_version_id', (int) $secondVersion->id)
            ->where('kit_context.preparation_id', null)
            ->where('kit_context.read_only', true)
            ->where('test_setup.instrument.version_id', (int) $secondProfile->id)
            ->where('read_only', true)
            ->where('actions.save', null)
            ->where('actions.save_preparation', null));
    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.show', ['testKit' => $kit->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('test_kit_version.id', (int) $secondVersion->id)
            ->where('test_kit_version.version_number', 2)
            ->where('actions.test_setup', $latestLockedUrl));
    expect($kit->fresh()->openPreparation)->toBeNull();
    actingAsAdmissionSupportStaff($this, $guidance)->get($lockedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Setup/TestKits/TestSetup')
            ->where('kit_context.test_kit_version_id', (int) $version->id)
            ->where('kit_context.preparation_id', null)
            ->where('kit_context.read_only', true)
            ->where('test_setup.instrument.version_id', (int) $fixture['profile']->id)
            ->where('read_only', true)
            ->where('actions.save', null)
            ->where('actions.save_preparation', null));

    $preparation = app(StartTestKitPreparation::class)->handle($guidance, (int) $kit->id, [
        'expected_family_version' => (int) $secondVersion->version_number,
        'idempotency_key' => (string) Str::uuid(),
    ]);
    $draftUrl = route('setup.exam-materials.test-kits.test-setup', [
        'testKit' => $kit->id,
        'test_kit_id' => $kit->id,
        'preparation_id' => $preparation->id,
    ], absolute: false);
    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('test_kits', fn (Collection $kits): bool => $kits->firstWhere('id', $kit->id)['test_setup_url'] === $draftUrl));
    actingAsAdmissionSupportStaff($this, $guidance)->get($draftUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kit_context.preparation_id', (int) $preparation->id)
            ->where('kit_context.test_kit_version_id', null)
            ->where('kit_context.read_only', false)
            ->where('preparation.id', (int) $preparation->id)
            ->where('test_setup.instrument.version_id', (int) $secondProfile->id));
    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.show', ['testKit' => $kit->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('actions.test_setup', $draftUrl));
    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.show', ['testKit' => $kit->id, 'version' => $version->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('actions.test_setup', $lockedUrl));
    actingAsAdmissionSupportStaff($this, $guidance)->get($lockedUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kit_context.test_kit_version_id', (int) $version->id)
            ->where('kit_context.preparation_id', null)
            ->where('kit_context.read_only', true)
            ->where('test_setup.instrument.version_id', (int) $fixture['profile']->id)
            ->where('read_only', true)
            ->where('actions.save', null)
            ->where('actions.save_preparation', null));

    $otherPreparation = app(CreateTestKitPreparation::class)->handle($guidance, [
        'code' => 'WRONG-CONTEXT-'.Str::upper(Str::random(8)),
        'name' => 'Different Kit context',
        'expected_revision' => 0,
        'idempotency_key' => (string) Str::uuid(),
    ]);
    foreach ([
        ['testKit' => $kit->id, 'test_kit_id' => $kit->id],
        ['testKit' => $kit->id, 'test_kit_id' => $kit->id, 'preparation_id' => $otherPreparation->id],
        ['testKit' => $otherPreparation->test_kit_id, 'test_kit_id' => $otherPreparation->test_kit_id, 'test_kit_version_id' => $version->id],
        ['testKit' => $otherPreparation->test_kit_id, 'test_kit_id' => $kit->id, 'test_kit_version_id' => $version->id],
        ['testKit' => $kit->id, 'test_kit_id' => $kit->id, 'test_kit_version_id' => $version->id, 'preparation_id' => $preparation->id],
    ] as $parameters) {
        actingAsAdmissionSupportStaff($this, $guidance)
            ->get(route('setup.exam-materials.test-kits.test-setup', $parameters))
            ->assertNotFound();
    }
});

test('Kit index omits a contextual Test Setup link when no draft or locked version exists', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $kit = TestKit::query()->create([
        'public_id' => (string) Str::uuid(),
        'institution_id' => (int) Institution::current()->id,
        'code' => 'NO-CONTEXT-'.Str::upper(Str::random(8)),
        'name' => 'Kit without a setup context',
        'is_synthetic' => false,
        'created_by_user_id' => (int) $guidance->id,
    ]);

    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('test_kits', fn (Collection $kits): bool => $kits->firstWhere('id', $kit->id)['test_setup_url'] === null));
});

test('test kit index and create pages require the assessment catalog capability', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $clerk = User::query()->where('email', 'guidance.clerk@nexiam.test')->firstOrFail();

    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Setup/TestKits/Index')
            ->has('test_kits')
            ->where('actions.create', route('setup.exam-materials.test-kits.create')));

    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Setup/TestKits/Create'));

    actingAsAdmissionSupportStaff($this, $clerk)
        ->get(route('setup.exam-materials.test-kits.index'))
        ->assertForbidden();

    actingAsAdmissionSupportStaff($this, $clerk)
        ->get(route('setup.exam-materials.test-kits.create'))
        ->assertForbidden();
});

test('test kit store validates preparation identity fields', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();

    actingAsAdmissionSupportStaff($this, $guidance)
        ->from(route('setup.exam-materials.test-kits.create'))
        ->post(route('setup.exam-materials.test-kits.store'), [])
        ->assertSessionHasErrors([
            'code',
            'name',
            'expected_revision',
            'idempotency_key',
        ]);
});

test('test kit store creates an empty preparation and redirects to its family detail', function (): void {
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $code = 'HTTP-KIT-'.Str::upper(Str::random(8));

    $response = actingAsAdmissionSupportStaff($this, $guidance)
        ->post(route('setup.exam-materials.test-kits.store'), [
            'code' => $code,
            'name' => 'HTTP preparation test kit',
            'expected_revision' => 0,
            'idempotency_key' => (string) Str::uuid(),
        ]);
    $kit = TestKit::query()->where('code', $code)->firstOrFail();
    $response->assertRedirect(route('setup.exam-materials.test-kits.show', ['testKit' => $kit->id]));

    $preparation = TestKitPreparation::query()->where('test_kit_id', $kit->id)->firstOrFail();

    expect($kit->is_synthetic)->toBeFalse()
        ->and($preparation->state)->toBe(TestKitPreparation::STATE_PREPARING)
        ->and($preparation->revision)->toBe(1)
        ->and(TestKitVersion::query()->where('test_kit_id', $kit->id)->exists())->toBeFalse();

    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.show', ['testKit' => $kit->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Setup/TestKits/Show')
            ->where('preparation.state', TestKitPreparation::STATE_PREPARING)
            ->where('test_kit_version', null)
            ->where('trial.trial_url', null)
            ->where('actions.answer_sheet', route('setup.exam-materials.answer-sheets.index', [
                'test_kit_id' => $kit->id,
                'preparation_id' => $preparation->id,
                'answer_sheet_draft_id' => null,
                'template_version_id' => null,
            ], absolute: false)));
});

test('test kit detail requires the assessment catalog capability', function (): void {
    $clerk = User::query()->where('email', 'guidance.clerk@nexiam.test')->firstOrFail();

    actingAsAdmissionSupportStaff($this, $clerk)
        ->get(route('setup.exam-materials.test-kits.show', ['testKit' => 1]))
        ->assertForbidden();
});

test('test kit lifecycle routes enforce the assessment catalog capability', function (): void {
    $clerk = User::query()->where('email', 'guidance.clerk@nexiam.test')->firstOrFail();
    $routes = [
        'select-receipt' => ['acceptance_receipt_id' => 1, 'expected_revision' => 1],
        'activate' => ['expected_revision' => 1],
        'retire' => ['expected_revision' => 1],
        'revoke' => ['expected_revision' => 1, 'reason' => 'Test'],
    ];
    foreach ($routes as $name => $payload) {
        actingAsAdmissionSupportStaff($this, $clerk)
            ->post(route('setup.exam-materials.test-kits.'.$name, ['testKit' => 1, 'version' => 1]), $payload)
            ->assertForbidden();
    }
});

test('test kit detail projects authentic current software verification independently from operational holds', function (): void {
    require_once __DIR__.'/../../Support/TestKitHelpers.php';
    require_once __DIR__.'/../../Support/TestKitSoftwareAcceptanceFixtures.php';
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $fixture = testKitAcceptanceFixture($guidance, $institution);
    $accepted = testKitAcceptedSoftwareFixture($fixture, $guidance, $institution);

    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.show', [
            'testKit' => $accepted['fixture']['kit']->id,
            'version' => $accepted['fixture']['version']->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('trial.current_verification', true)
            ->where('trial.historical_result', 'passed')
            ->where('readiness.is_ready_for_activation', false)
            ->has('readiness.operational_holds'));
});
test('test kit detail keeps an authentic stale pass historical rather than current proof', function (): void {
    require_once __DIR__.'/../../Support/TestKitHelpers.php';
    require_once __DIR__.'/../../Support/TestKitSoftwareAcceptanceFixtures.php';
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $fixture = testKitAcceptanceFixture($guidance, $institution);
    $accepted = testKitAcceptedSoftwareFixture($fixture, $guidance, $institution);
    $accepted['run']->forceFill(['revision' => $accepted['run']->revision + 1])->save();

    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.show', [
            'testKit' => $accepted['fixture']['kit']->id,
            'version' => $accepted['fixture']['version']->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('trial.current_verification', false)
            ->where('trial.historical_result', 'passed')
            ->where('readiness.is_ready_for_activation', false));
});
test('test kit detail reports an authentic failed receipt without treating it as verified', function (): void {
    require_once __DIR__.'/../../Support/TestKitHelpers.php';
    require_once __DIR__.'/../../Support/TestKitSoftwareAcceptanceFixtures.php';
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $fixture = testKitAcceptanceFixture($guidance, $institution);
    $prepared = testKitDiagnosticEvidenceFixture($fixture, $guidance, $institution);
    $run = $prepared['run'];
    app(CompareOmrDiagnosticRun::class)->handle(
        run: $run, actor: $guidance, expectedRevision: (int) $run->revision, idempotencyKey: (string) Str::uuid(),
    );
    $run = $run->fresh();
    app(CompleteOmrDiagnosticRun::class)->handle(
        run: $run, actor: $guidance, expectedRevision: (int) $run->revision, idempotencyKey: (string) Str::uuid(),
    );
    $run = $run->fresh();
    $receiptResult = app(RecordTestKitAcceptanceReceipt::class)->handle(
        actor: $guidance, version: $fixture['version'], run: $run, expectedRunRevision: (int) $run->revision,
        protocolSchemaVersion: 'unsupported-test-protocol',
    );

    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.show', [
            'testKit' => $fixture['kit']->id,
            'version' => $fixture['version']->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('trial.current_verification', false)
            ->where('trial.historical_result', 'failed')
            ->where('trial.receipt_id', (int) $receiptResult['id'])
            ->where('readiness.is_ready_for_activation', false));
});
test('test kit detail provides rich panel view-models to authorized staff', function (): void {
    require_once __DIR__.'/../../Support/TestKitHelpers.php';
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $fixture = testKitAcceptanceFixture($guidance, $institution);

    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.show', [
            'testKit' => $fixture['kit']->id,
            'version' => $fixture['version']->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('test_profile')
            ->has('answer_sheet')
            ->has('booklet')
            ->has('norms')
            ->has('trial')
            ->has('recent_receipts')
            ->missing('profile')
            ->missing('norm_package')
            ->missing('acceptance')
            ->where('test_profile.version_id', $fixture['profile']->id)
            ->where('test_profile.version_number', $fixture['profile']->version_number)
            ->where('test_profile.url', route('setup.test-instruments.show', ['instrument' => $fixture['profile']->test_instrument_id], absolute: false))
            ->where('answer_sheet.version_id', $fixture['sheet']->id)
            ->where('answer_sheet.preview_url', route('setup.omr.templates.preview', [
                'version' => $fixture['sheet']->id,
                'test_kit_id' => $fixture['kit']->id,
                'test_kit_version_id' => $fixture['version']->id,
            ], absolute: false))
            ->missing('answer_sheet.studio_url')
            ->where('booklet.version_id', $fixture['booklet']->id)
            ->where('booklet.workspace_url', route('setup.exam-materials.booklets.show', [
                'booklet' => $fixture['booklet']->booklet_id,
                'booklet_version_id' => $fixture['booklet']->id,
                'test_kit_id' => $fixture['kit']->id,
                'test_kit_version_id' => $fixture['version']->id,
            ], absolute: false))
            ->where('norms.status', 'unselected')
            ->where('trial.trial_url', route('setup.exam-materials.omr-test', [
                'test_kit_version_id' => $fixture['version']->id,
            ], absolute: false))
            ->where('readiness.is_ready_for_activation', false)
            ->where('readiness.blockers', fn (Collection $blockers): bool => $blockers->contains('passing_receipt_required')
                && $blockers->contains('institutional_provenance_required')
                && $blockers->contains('physical_qualification_required')
                && $blockers->contains('source_evidence_unavailable'))
            ->has('actions')
            ->where('actions.start_preparation', route('setup.exam-materials.test-kits.preparation.start', [
                'testKit' => $fixture['kit']->id,
            ])));
});

test('test kit detail activation projection uses canonical eligibility blockers', function (): void {
    require_once __DIR__.'/../../Support/TestKitHelpers.php';
    $guidance = User::query()->where('email', 'guidance.counselor@nexiam.test')->firstOrFail();
    $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
    $fixture = testKitAcceptanceFixture($guidance, $institution);

    $this->mock(TestKitEligibility::class, function (MockInterface $mock) use ($fixture): void {
        $mock->shouldReceive('evaluate')
            ->once()
            ->with(
                Mockery::on(fn (TestKitVersion $version): bool => $version->is($fixture['version'])),
                null,
                TestKitEligibility::PURPOSE_ACTIVATION,
                null,
            )
            ->andReturn([
                'eligible' => false,
                'blockers' => [['code' => 'canonical_hold', 'message' => 'Canonical eligibility hold.']],
                'pins' => [],
            ]);
    });

    actingAsAdmissionSupportStaff($this, $guidance)
        ->get(route('setup.exam-materials.test-kits.show', [
            'testKit' => $fixture['kit']->id,
            'version' => $fixture['version']->id,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('readiness.is_ready_for_activation', false)
            ->where('readiness.blockers', ['canonical_hold'])
            ->where('readiness.blocker_details.0.message', 'Canonical eligibility hold.'));
});
