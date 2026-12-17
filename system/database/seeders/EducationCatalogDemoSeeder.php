<?php

namespace Database\Seeders;

use App\Foundation\Actions\SaveEducationCatalogEntry;
use App\Foundation\Actions\SetEducationCatalogLifecycle;
use App\Models\Foundation\EducationCatalogEntry;
use App\Models\Foundation\Institution;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class EducationCatalogDemoSeeder extends Seeder
{
    public const SOURCE_NAMESPACE = 'synthetic:education-catalog-demo:v1';

    public function run(): void
    {
        if (getenv('EDUCATION_CATALOG_DEMO_SEED_ENABLED') !== 'true') {
            throw new RuntimeException('Synthetic catalog demo seeding requires EDUCATION_CATALOG_DEMO_SEED_ENABLED=true.');
        }
        (new EducationCatalogReferenceSeeder)->run();
        $institution = Institution::current();
        $actor = User::query()->where('email', config('seed.admin.email'))->firstOrFail();
        $entries = [
            'school-north' => ['category' => 'schools', 'name' => 'Synthetic Catalog School', 'aliases' => ['SCS'], 'address' => 'North synthetic campus address'],
            'school-south' => ['category' => 'schools', 'name' => 'Synthetic Catalog School', 'aliases' => ['SCS'], 'address' => 'South synthetic campus address'],
            'legacy-strand' => ['category' => 'strands', 'name' => 'Synthetic SHS choice', 'acronym' => 'DEMO', 'classification' => 'legacy', 'aliases' => ['Synthetic legacy example']],
            'current-track' => ['category' => 'strands', 'name' => 'Synthetic SHS choice', 'acronym' => 'DEMO', 'classification' => 'current', 'aliases' => ['Synthetic current example']],
            'previous-course' => ['category' => 'previous_courses', 'name' => 'Synthetic College Course', 'aliases' => ['SCC']],
        ];

        DB::transaction(function () use ($institution, $actor, $entries): void {
            Institution::query()->whereKey($institution->getKey())->lockForUpdate()->firstOrFail();
            $newEntries = [];
            foreach ($entries as $key => $attributes) {
                $identity = DB::table('education_catalog_source_crosswalks')
                    ->where('institution_id', $institution->getKey())
                    ->where('source_namespace', self::SOURCE_NAMESPACE)
                    ->where('source_key', $key)->first();
                if ($identity !== null) {
                    if (! EducationCatalogEntry::query()->whereKey($identity->education_catalog_entry_id)
                        ->where('institution_id', $institution->getKey())->where('category', $attributes['category'])->exists()) {
                        throw new RuntimeException('Synthetic catalog source identity changed; review it instead of recreating it.');
                    }

                    continue;
                }
                $commandKey = self::SOURCE_NAMESPACE.':'.$key;
                if (DB::table('education_catalog_command_receipts')->where('institution_id', $institution->getKey())
                    ->where('actor_user_id', $actor->getKey())->where('idempotency_key', $commandKey)->exists()) {
                    throw new RuntimeException('Synthetic catalog receipt exists without its source identity; review the fixture state.');
                }
                $entry = app(SaveEducationCatalogEntry::class)->handle([
                    ...$attributes, 'expected_version' => 0, 'idempotency_key' => $commandKey,
                ], $actor, $institution);
                DB::table('education_catalog_source_crosswalks')->insert([
                    'institution_id' => $institution->getKey(), 'education_catalog_entry_id' => $entry->getKey(),
                    'source_namespace' => self::SOURCE_NAMESPACE, 'source_key' => $key,
                    'source_category' => 'synthetic_demo', 'source_status' => 'synthetic', 'source_version' => 'v1',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $newEntries[$attributes['category']][] = $entry;
            }
            foreach ($newEntries as $category => $created) {
                $ids = array_map(static fn (EducationCatalogEntry $entry): int => (int) $entry->getKey(), $created);
                $versions = [];
                foreach ($created as $entry) {
                    $versions[(int) $entry->getKey()] = (int) $entry->version;
                }
                app(SetEducationCatalogLifecycle::class)->handle(
                    $actor, $institution, $category, $ids, $versions, true,
                    self::SOURCE_NAMESPACE.':activate:'.$category,
                );
            }
        });
    }
}
