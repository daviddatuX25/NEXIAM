<?php

use App\Models\Foundation\EducationCatalogEntry;
use App\Models\User;
use Database\Seeders\EducationCatalogDemoSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED=true');
    putenv('EDUCATION_CATALOG_DEMO_SEED_ENABLED=true');
});

afterEach(function (): void {
    putenv('EDUCATION_CATALOG_REFERENCE_SEED_ENABLED');
    putenv('EDUCATION_CATALOG_DEMO_SEED_ENABLED');
});

it('requires a separate explicit synthetic fixture opt-in before seeding references', function (): void {
    seedE2Foundation();
    putenv('EDUCATION_CATALOG_DEMO_SEED_ENABLED');
    expect(fn () => (new EducationCatalogDemoSeeder)->run())->toThrow(RuntimeException::class);
    expect(EducationCatalogEntry::query()->exists())->toBeFalse();
});

it('creates labeled active demo choices without activating reference observations or overwriting staff edits', function (): void {
    seedE2Foundation();
    $admin = User::query()->where('email', config('seed.admin.email'))->firstOrFail();
    $credentials = $admin->only(['email', 'password']);
    $seeder = new EducationCatalogDemoSeeder;
    $seeder->run();
    $identities = DB::table('education_catalog_source_crosswalks')
        ->where('source_namespace', EducationCatalogDemoSeeder::SOURCE_NAMESPACE)->get();
    $demoIds = $identities->pluck('education_catalog_entry_id')->all();
    $schools = EducationCatalogEntry::query()->whereIn('id', $demoIds)->where('category', 'schools')->orderBy('address')->get();
    expect($schools->pluck('name')->all())->toBe(['Synthetic Catalog School', 'Synthetic Catalog School'])
        ->and($schools->pluck('address')->all())->toBe(['North synthetic campus address', 'South synthetic campus address'])
        ->and($schools[0]->id)->not->toBe($schools[1]->id)
        ->and(EducationCatalogEntry::query()->whereIn('id', $demoIds)->where('is_active', true)->count())->toBe(5)
        ->and(EducationCatalogEntry::query()->whereNotIn('id', $demoIds)->where('is_active', true)->exists())->toBeFalse();
    $edited = $schools[0];
    $edited->update(['name' => 'Synthetic maintained school edit', 'is_active' => false, 'version' => 3]);
    $receiptCount = DB::table('education_catalog_command_receipts')->count();
    $auditCount = DB::table('audit_events')->count();
    $seeder->run();

    expect($edited->fresh()->name)->toBe('Synthetic maintained school edit')
        ->and($edited->fresh()->is_active)->toBeFalse()
        ->and($edited->fresh()->version)->toBe(3)
        ->and(DB::table('education_catalog_command_receipts')->count())->toBe($receiptCount)
        ->and(DB::table('audit_events')->count())->toBe($auditCount)
        ->and($admin->fresh()->only(['email', 'password']))->toBe($credentials)
        ->and(DB::table('admission_attempts')->count())->toBe(0)
        ->and(DB::table('admission_benchmark_sets')->count())->toBe(0);
});
