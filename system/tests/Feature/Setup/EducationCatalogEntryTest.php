<?php

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\RecordAuditEvent;
use App\Foundation\Actions\SaveEducationCatalogEntry;
use App\Models\Foundation\AuditEvent;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\User;
use App\Staffing\Actions\GrantInstitutionalSetupDelegation;
use App\Staffing\Actions\RevokeInstitutionalSetupDelegation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

function educationCatalogDelegatedRegistrar(): array
{
    $admin = educationCatalogAdmin();
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    app(GrantInstitutionalSetupDelegation::class)->handle(
        $admin,
        $registrar,
        'Delegate education catalog maintenance.',
        scopes: ['education_catalogs'],
    );

    return [$admin, $registrar];
}

function educationCatalogAdmin(): User
{
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $admin->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::SETUP_INSTITUTION_MANAGE, 'web'));

    return $admin;
}

function educationCatalogPayload(array $overrides = []): array
{
    return array_replace([
        'category' => 'strands',
        'name' => 'Science, Technology, Engineering and Mathematics',
        'acronym' => 'STEM',
        'classification' => 'current',
        'aliases' => ['Science Technology Engineering Mathematics'],
        'expected_version' => 0,
        'idempotency_key' => 'education-catalog-create-stem',
    ], $overrides);
}

it('creates and updates stable catalog identities with optimistic versions and retained audit history', function (): void {
    $admin = educationCatalogAdmin();
    $institution = Institution::current();
    $action = app(SaveEducationCatalogEntry::class);

    $created = $action->handle(educationCatalogPayload(), $admin, $institution);
    $updated = $action->handle(educationCatalogPayload([
        'id' => $created->getKey(),
        'name' => 'STEM Strand',
        'expected_version' => 1,
        'idempotency_key' => 'education-catalog-update-stem',
    ]), $admin, $institution);

    expect($updated->getKey())->toBe($created->getKey())
        ->and($updated->version)->toBe(2)
        ->and($updated->name)->toBe('STEM Strand')
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count())->toBe(2);
    $updatedEvent = AuditEvent::query()
        ->where('event_type', 'setup.education_catalog_entry_saved')
        ->get()
        ->first(fn (AuditEvent $event): bool => $event->payload['after']['name'] === 'STEM Strand');
    expect($updatedEvent)->not->toBeNull()
        ->and($updatedEvent->payload['before']['name'])->toBe('Science, Technology, Engineering and Mathematics')
        ->and($updatedEvent->payload['after']['name'])->toBe('STEM Strand');
});
it('preserves unknown strand classification as null', function (): void {
    $admin = educationCatalogAdmin();
    $entry = app(SaveEducationCatalogEntry::class)->handle(
        educationCatalogPayload(['classification' => null]),
        $admin,
        Institution::current(),
    );

    expect($entry->classification)->toBeNull()
        ->and(EducationCatalogEntry::query()->findOrFail($entry->getKey())->classification)->toBeNull();
});
it('requires an explicit strand classification and rejects omission without changing catalog state', function (): void {
    $admin = educationCatalogAdmin();
    $institution = Institution::current();
    $action = app(SaveEducationCatalogEntry::class);
    $entry = $action->handle(educationCatalogPayload(), $admin, $institution);
    $beforeAuditCount = DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count();
    $beforeReceiptCount = DB::table('education_catalog_command_receipts')->count();

    $command = educationCatalogPayload([
        'id' => $entry->getKey(),
        'name' => 'Changed without classification',
        'expected_version' => 1,
        'idempotency_key' => 'education-catalog-missing-classification',
    ]);
    unset($command['classification']);

    try {
        $action->handle($command, $admin, $institution);
        test()->fail('A strand command without a classification key must be rejected.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('classification');
    }

    $entry->refresh();
    expect($entry->name)->toBe('Science, Technology, Engineering and Mathematics')
        ->and($entry->version)->toBe(1)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe($beforeReceiptCount)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count())->toBe($beforeAuditCount);
});
it('saves versioned previous-course classification while retaining source provenance and rejecting wrong-category metadata', function (): void {
    $admin = educationCatalogAdmin();
    $institution = Institution::current();
    $metadata = [
        'qualification_level' => 'bachelor',
        'discipline_code' => '061',
        'discipline_name' => 'Information and Communication Technologies',
    ];
    $sourceProvenance = [
        'source_namespace' => 'ched-test',
        'source_key' => 'BSIT',
        'source_edition' => '2026',
        'source_page_publication_date' => null,
    ];
    $course = app(\App\Foundation\Actions\ApplyEducationCatalogImport::class)->handleVerifiedSourceRows([
        'idempotency_key' => 'catalog-classification-import',
        'rows' => [[
            'id' => null,
            'expected_version' => 0,
            'category' => 'previous_courses',
            'name' => 'Bachelor of Science in Information Technology',
            'acronym' => null,
            'aliases' => [],
            ...$metadata,
            'classification_provenance' => $sourceProvenance,
        ]],
    ], $admin, $institution)[0];

    expect($course->acronym)->toBeNull()
        ->and($course->qualification_level)->toBe('bachelor')
        ->and($course->discipline_code)->toBe('061')
        ->and($course->classification_provenance)->toMatchArray($sourceProvenance);

    $updated = app(SaveEducationCatalogEntry::class)->handle([
        'id' => $course->getKey(),
        'category' => 'previous_courses',
        'name' => 'Bachelor of Science in Information Systems',
        'acronym' => null,
        'aliases' => [],
        ...$metadata,
        'discipline_code' => '062',
        'expected_version' => 1,
        'idempotency_key' => 'catalog-classification-update',
    ], $admin, $institution);
    expect($updated->version)->toBe(2)
        ->and($updated->discipline_code)->toBe('062')
        ->and($updated->classification_provenance['source_key'])->toBe('BSIT')
        ->and($updated->classification_provenance['local_corrections'][0]['actor_user_id'])->toBe((int) $admin->id);

    expect(fn () => app(SaveEducationCatalogEntry::class)->handle(educationCatalogPayload([
        'qualification_level' => 'bachelor',
        'discipline_code' => '061',
    ]), $admin, $institution))->toThrow(ValidationException::class);
    expect(EducationCatalogEntry::query()->count())->toBe(1)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(2);
});
it('rejects ordinary imports claiming protected provenance before changing an existing entry', function (): void {
    $admin = educationCatalogAdmin();
    $institution = Institution::current();
    $source = ['source_namespace' => 'verified-test', 'source_key' => 'course-1'];
    $import = app(\App\Foundation\Actions\ApplyEducationCatalogImport::class);
    $course = $import->handleVerifiedSourceRows(['idempotency_key' => 'catalog-source-test', 'rows' => [[
        'id' => null, 'expected_version' => 0, 'category' => 'previous_courses',
        'name' => 'Bachelor of Science in Information Technology', 'aliases' => [],
        'qualification_level' => 'bachelor', 'classification_provenance' => $source,
    ]]], $admin, $institution)[0];
    $originalProvenance = $course->classification_provenance;
    $receipts = DB::table('education_catalog_import_receipts')->count();
    $audits = DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count();
    expect(fn () => $import->handle(['idempotency_key' => 'catalog-forged-test', 'rows' => [[
        'id' => $course->getKey(), 'expected_version' => 1, 'category' => 'previous_courses',
        'name' => 'Forged Name', 'aliases' => ['Alias'],
        'classification_provenance' => ['source_namespace' => 'forged', 'source_key' => 'key'],
    ]]], $admin, $institution))->toThrow(ValidationException::class);
    expect($course->fresh()->name)->toBe('Bachelor of Science in Information Technology')
        ->and($course->fresh()->classification_provenance)->toBe($originalProvenance)
        ->and($course->fresh()->version)->toBe(1)
        ->and(DB::table('education_catalog_import_receipts')->count())->toBe($receipts)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count())->toBe($audits);
});
it('preserves verified source facts and records ordinary import changes as local corrections', function (): void {
    $admin = educationCatalogAdmin();
    $institution = Institution::current();
    $source = ['source_namespace' => 'verified-test', 'source_key' => 'course-2'];
    $entry = EducationCatalogEntry::query()->create([
        'institution_id' => $institution->getKey(),
        'category' => 'previous_courses',
        'name' => 'Bachelor of Science in Computer Science',
        'aliases' => [],
        'qualification_level' => 'bachelor',
        'classification_provenance' => $source,
        'is_active' => false,
        'version' => 1,
    ]);
    $updated = app(\App\Foundation\Actions\ApplyEducationCatalogImport::class)->handle([
        'idempotency_key' => 'catalog-source-preserve-test',
        'rows' => [[
            'id' => $entry->getKey(), 'expected_version' => 1, 'category' => 'previous_courses',
            'name' => 'Bachelor of Computing', 'aliases' => ['Computer Science'],
        ]],
    ], $admin, $institution)[0];
    expect($updated->classification_provenance['source_namespace'])->toBe('verified-test')
        ->and($updated->classification_provenance['source_key'])->toBe('course-2')
        ->and($updated->classification_provenance['local_corrections'])->toHaveCount(0);
    expect($updated->qualification_level)->toBe('bachelor');
    $classified = app(\App\Foundation\Actions\ApplyEducationCatalogImport::class)->handle([
        'idempotency_key' => 'catalog-local-classification-test',
        'rows' => [[
            'id' => $updated->getKey(), 'expected_version' => (int) $updated->version, 'category' => 'previous_courses',
            'name' => $updated->name, 'aliases' => $updated->aliases,
            'discipline_code' => 'LOCAL-ICT', 'discipline_name' => 'Staff-authored computing grouping',
        ]],
    ], $admin, $institution)[0];
    expect($classified->qualification_level)->toBe('bachelor')
        ->and($classified->classification_provenance['source_namespace'])->toBe('verified-test')
        ->and($classified->classification_provenance['source_key'])->toBe('course-2')
        ->and($classified->classification_provenance['local_corrections'][0]['actor_user_id'])->toBe((int) $admin->id)
        ->and($classified->classification_provenance['local_corrections'][0]['values']['discipline_code'])->toBe('LOCAL-ICT');
});

it('records unchanged saves for replay without changing the version or creating audit history', function (): void {
    $admin = educationCatalogAdmin();
    $institution = Institution::current();
    $action = app(SaveEducationCatalogEntry::class);
    $created = $action->handle(educationCatalogPayload(), $admin, $institution);
    $unchanged = $action->handle(educationCatalogPayload([
        'id' => $created->getKey(),
        'expected_version' => 1,
        'idempotency_key' => 'education-catalog-unchanged-stem',
    ]), $admin, $institution);
    $replay = $action->handle(educationCatalogPayload([
        'id' => $created->getKey(),
        'expected_version' => 1,
        'idempotency_key' => 'education-catalog-unchanged-stem',
    ]), $admin, $institution);

    expect($unchanged->version)->toBe(1)
        ->and($replay->version)->toBe(1)
        ->and($replay->getKey())->toBe($created->getKey())
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(2)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count())->toBe(1);
});

it('rejects fractional entry IDs and expected versions', function (): void {
    $admin = educationCatalogAdmin();
    $institution = Institution::current();
    $action = app(SaveEducationCatalogEntry::class);
    $entry = $action->handle(educationCatalogPayload(), $admin, $institution);

    expect(fn () => $action->handle(educationCatalogPayload(['id' => $entry->getKey() + 0.5]), $admin, $institution))
        ->toThrow(ValidationException::class);
    expect(fn () => $action->handle(educationCatalogPayload(['expected_version' => 0.5]), $admin, $institution))
        ->toThrow(ValidationException::class);
    expect(EducationCatalogEntry::query()->count())->toBe(1);
});
it('rejects integer strings outside the platform range without writing an entry', function (): void {
    $admin = educationCatalogAdmin();
    $institution = Institution::current();

    expect(fn () => app(SaveEducationCatalogEntry::class)->handle(educationCatalogPayload([
        'id' => '999999999999999999999999999999',
    ]), $admin, $institution))->toThrow(ValidationException::class);

    expect(EducationCatalogEntry::query()->count())->toBe(0)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(0);
});

it('rejects a manual receipt key in the internal import child namespace', function (): void {
    $admin = educationCatalogAdmin();
    $key = '__education_import_child__:'.hash('sha256', "manual-import\0".'0');

    expect(fn () => app(SaveEducationCatalogEntry::class)->handle(
        educationCatalogPayload(['idempotency_key' => $key]),
        $admin,
        Institution::current(),
    ))->toThrow(ValidationException::class);
    expect(EducationCatalogEntry::query()->count())->toBe(0)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(0);
});

it('rejects stale versions and replays only the exact authorized payload without a second audit', function (): void {
    $admin = educationCatalogAdmin();
    $institution = Institution::current();
    $action = app(SaveEducationCatalogEntry::class);
    $payload = educationCatalogPayload();
    $first = $action->handle($payload, $admin, $institution);
    $replay = $action->handle($payload, $admin, $institution);
    EducationCatalogEntry::query()->whereKey($first->getKey())->update(['name' => 'Current catalog value']);
    $frozenReplay = $action->handle($payload, $admin, $institution);
    expect($frozenReplay->getKey())->toBe($first->getKey())
        ->and($frozenReplay->version)->toBe(1)
        ->and($frozenReplay->name)->toBe('Science, Technology, Engineering and Mathematics');

    expect($replay->getKey())->toBe($first->getKey())
        ->and($replay->version)->toBe(1)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count())->toBe(1);

    expect(fn () => $action->handle(educationCatalogPayload(['name' => 'Forged replay']), $admin, $institution))
        ->toThrow(ValidationException::class);
    expect(fn () => $action->handle(educationCatalogPayload([
        'id' => $first->getKey(), 'name' => 'Stale update', 'expected_version' => 0,
        'idempotency_key' => 'education-catalog-stale-update',
    ]), $admin, $institution))->toThrow(ValidationException::class);
    expect(EducationCatalogEntry::query()->findOrFail($first->getKey())->version)->toBe(1);
});

it('rejects forged institution scope and non Admin Office authority', function (): void {
    $admin = educationCatalogAdmin();
    $institution = Institution::current();
    $action = app(SaveEducationCatalogEntry::class);

    expect(fn () => $action->handle(educationCatalogPayload(['institution_id' => $institution->getKey() + 1]), $admin, $institution))
        ->toThrow(AuthorizationException::class);
    $registrar = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
    expect(fn () => $action->handle(educationCatalogPayload(), $registrar, $institution))
        ->toThrow(AuthorizationException::class);
    expect(EducationCatalogEntry::query()->count())->toBe(0);
});
it('allows a same-institution delegated Registrar to save catalogs without granting benchmark rights', function (): void {
    [, $registrar] = educationCatalogDelegatedRegistrar();
    $institution = Institution::current();
    $entry = app(SaveEducationCatalogEntry::class)->handle(educationCatalogPayload(), $registrar, $institution);

    expect($entry->institution_id)->toBe($institution->getKey())
        ->and($entry->name)->toBe('Science, Technology, Engineering and Mathematics')
        ->and($registrar->fresh()->hasPermissionTo(CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE))->toBeFalse()
        ->and(app(CapabilityAuthorizer::class)->decideFresh(
            $registrar,
            CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE,
            ['institution_id' => (int) $institution->getKey()],
        )->allowed)->toBeTrue()
        ->and($registrar->fresh()->hasPermissionTo(CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT))->toBeFalse()
        ->and(app(CapabilityAuthorizer::class)->decideFresh(
            $registrar,
            CapabilityCatalog::ADMISSION_BENCHMARK_DRAFT_EDIT,
            ['institution_id' => (int) $institution->getKey()],
        )->allowed)->toBeFalse();
});

it('denies catalog saves and receipt replay after delegated catalog authority is revoked', function (): void {
    [$admin, $registrar] = educationCatalogDelegatedRegistrar();
    $institution = Institution::current();
    $action = app(SaveEducationCatalogEntry::class);
    $created = $action->handle(educationCatalogPayload(), $registrar, $institution);

    app(RevokeInstitutionalSetupDelegation::class)->handle(
        $admin,
        $registrar,
        'Catalog coverage ended.',
    );

    expect(fn () => $action->handle(educationCatalogPayload(), $registrar, $institution))
        ->toThrow(AuthorizationException::class);
    expect(fn () => $action->handle(educationCatalogPayload([
        'name' => 'Attempted after revocation',
        'expected_version' => 1,
        'idempotency_key' => 'education-catalog-after-revocation',
    ]), $registrar, $institution))->toThrow(AuthorizationException::class);

    expect(EducationCatalogEntry::query()->findOrFail($created->getKey())->name)->toBe($created->name)
        ->and(EducationCatalogEntry::query()->findOrFail($created->getKey())->version)->toBe(1)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(1)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count())->toBe(1);
});

it('denies a delegated Registrar catalog save for a different institution', function (): void {
    [, $registrar] = educationCatalogDelegatedRegistrar();
    $foreignInstitution = Institution::query()->create([
        'name' => 'Foreign Institution',
        'code' => 'FOREIGN',
    ]);

    expect(fn () => app(SaveEducationCatalogEntry::class)->handle(
        educationCatalogPayload(),
        $registrar,
        $foreignInstitution,
    ))->toThrow(AuthorizationException::class);
    expect(EducationCatalogEntry::query()->count())->toBe(0)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(0)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count())->toBe(0);
});

it('rejects fields from other categories and requires strand acronym and classification', function (): void {
    $admin = educationCatalogAdmin();
    $institution = Institution::current();
    $action = app(SaveEducationCatalogEntry::class);

    expect(fn () => $action->handle(educationCatalogPayload(['category' => 'previous_courses', 'acronym' => 'X']), $admin, $institution))
        ->toThrow(ValidationException::class);
    expect(fn () => $action->handle(educationCatalogPayload(['acronym' => '']), $admin, $institution))
        ->toThrow(ValidationException::class);
    expect(fn () => $action->handle(educationCatalogPayload(['classification' => 'guessed']), $admin, $institution))
        ->toThrow(ValidationException::class);
    expect(EducationCatalogEntry::query()->count())->toBe(0);
});

it('rolls back entry, receipt, and history when audit recording fails', function (): void {
    $admin = educationCatalogAdmin();
    $this->mock(RecordAuditEvent::class)->shouldReceive('handle')->once()->andThrow(new RuntimeException('audit unavailable'));

    expect(fn () => app(SaveEducationCatalogEntry::class)->handle(educationCatalogPayload(), $admin, Institution::current()))
        ->toThrow(RuntimeException::class, 'audit unavailable');
    expect(EducationCatalogEntry::query()->count())->toBe(0)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe(0)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count())->toBe(0);
});

it('rejects school addresses beyond the applicant intake limit without creating an entry', function (): void {
    $actor = educationCatalogAdmin();
    $institution = Institution::current();
    expect(fn () => app(SaveEducationCatalogEntry::class)->handle([
        'category' => 'schools', 'name' => 'Oversized synthetic address', 'aliases' => [],
        'address' => str_repeat('A', 501), 'expected_version' => 0, 'idempotency_key' => 'oversized-school-address',
    ], $actor, $institution))->toThrow(ValidationException::class);
    expect(EducationCatalogEntry::query()->where('name', 'Oversized synthetic address')->exists())->toBeFalse();
});
