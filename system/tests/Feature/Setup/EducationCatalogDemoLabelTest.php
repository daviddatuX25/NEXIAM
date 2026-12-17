<?php

use App\AdmissionEngine\Support\BenchmarkSuccessorEducationIdentitySnapshot;
use App\Authorization\CapabilityCatalog;
use App\Foundation\Actions\SaveEducationCatalogEntry;
use App\Foundation\Actions\SetEducationCatalogLifecycle;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

function educationCatalogDemoLabelAdmin(): User
{
    seedE2Foundation();
    $admin = User::query()->where('email', 'admin.lead@nexiam.test')->firstOrFail();
    $admin->givePermissionTo(Permission::findOrCreate(CapabilityCatalog::SETUP_INSTITUTION_MANAGE, 'web'));

    return $admin;
}

it('saves and activates an explicitly labeled demo strand with audited replay-safe identity', function (): void {
    $actor = educationCatalogDemoLabelAdmin();
    $institution = Institution::current();
    $command = [
        'category' => 'strands',
        'name' => 'Technology and Livelihood Education',
        'acronym' => null,
        'demo_label' => 'Demo strand identity',
        'classification' => 'current',
        'aliases' => ['TLE legacy alias'],
        'expected_version' => 0,
        'idempotency_key' => 'demo-strand-save-1',
    ];
    $entry = app(SaveEducationCatalogEntry::class)->handle($command, $actor, $institution);
    $replayed = app(SaveEducationCatalogEntry::class)->handle($command, $actor, $institution);
    expect($replayed->demo_label)->toBe('Demo strand identity')
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count())->toBe(1);

    expect($entry->demo_label)->toBe('Demo strand identity')
        ->and($entry->acronym)->toBeNull()
        ->and($entry->version)->toBe(1)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->value('payload'))->toContain('demo_label');

    $identity = app(BenchmarkSuccessorEducationIdentitySnapshot::class)->fromLockedEntry($entry);
    expect($identity['snapshot']['demo_label'])->toBe('Demo strand identity')
        ->and(array_key_exists('demo_label', $identity['snapshot']))->toBeTrue();

    $activated = app(SetEducationCatalogLifecycle::class)->handle(
        $actor,
        $institution,
        'strands',
        [$entry->getKey()],
        [$entry->getKey() => $entry->version],
        true,
        'demo-strand-activate-1',
    );
    expect($activated[0]->is_active)->toBeTrue()
        ->and($activated[0]->demo_label)->toBe('Demo strand identity');
});

it('requires explicit demo provenance for acronym-free strands and rejects conflicting identities', function (): void {
    $actor = educationCatalogDemoLabelAdmin();
    $institution = Institution::current();
    $base = [
        'category' => 'strands',
        'name' => 'Arts and Design',
        'classification' => 'current',
        'aliases' => [],
        'expected_version' => 0,
        'idempotency_key' => 'demo-strand-invalid-1',
    ];

    expect(fn () => app(SaveEducationCatalogEntry::class)->handle($base + ['acronym' => null], $actor, $institution))
        ->toThrow(ValidationException::class);
    expect(fn () => app(SaveEducationCatalogEntry::class)->handle($base + [
        'acronym' => 'A&D',
        'demo_label' => 'Demo Arts',
    ], $actor, $institution))->toThrow(ValidationException::class);
});

it('replaces demo provenance with an explicitly supplied acronym under version and idempotency guards', function (): void {
    $actor = educationCatalogDemoLabelAdmin();
    $institution = Institution::current();
    $save = app(SaveEducationCatalogEntry::class);
    $entry = $save->handle([
        'category' => 'strands',
        'name' => 'Science, Technology, Engineering and Mathematics',
        'acronym' => null,
        'demo_label' => 'Demo STEM identity',
        'classification' => 'current',
        'aliases' => ['STEM'],
        'expected_version' => 0,
        'idempotency_key' => 'demo-stem-create',
    ], $actor, $institution);

    expect(fn () => $save->handle([
        'id' => $entry->getKey(),
        'category' => 'strands',
        'name' => $entry->name,
        'acronym' => 'STEM',
        'classification' => 'current',
        'aliases' => ['STEM'],
        'expected_version' => 1,
        'idempotency_key' => 'demo-stem-implicit-clear',
    ], $actor, $institution))->toThrow(ValidationException::class);
    $updated = $save->handle([
        'id' => $entry->getKey(),
        'category' => 'strands',
        'name' => $entry->name,
        'acronym' => 'STEM',
        'demo_label' => null,
        'classification' => 'current',
        'aliases' => ['STEM'],
        'expected_version' => 1,
        'idempotency_key' => 'demo-stem-promote-official',
    ], $actor, $institution);

    expect($updated->fresh()->acronym)->toBe('STEM')
        ->and($updated->fresh()->demo_label)->toBeNull()
        ->and($updated->fresh()->version)->toBe(2)
        ->and(DB::table('audit_events')->where('event_type', 'setup.education_catalog_entry_saved')->count())->toBe(2);
});
