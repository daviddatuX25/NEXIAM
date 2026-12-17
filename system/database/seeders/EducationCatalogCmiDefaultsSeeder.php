<?php

namespace Database\Seeders;

use App\Console\Commands\ImportEducationCatalogSourcePackage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

/** Explicit private continuation after foundation; never part of broad/default database seeding. */
final class EducationCatalogCmiDefaultsSeeder extends Seeder
{
    public function preflight(): void
    {
        $actorEmail = (string) (getenv('EDUCATION_CATALOG_SOURCE_PACKAGE_ACTOR_EMAIL') ?: '');
        $confirmation = (string) (getenv('EDUCATION_CATALOG_SOURCE_PACKAGE_CONFIRM') ?: '');
        $references = app(EducationCatalogReferenceSeeder::class);
        $defaults = app(CmiBenchmarkDefaultsSeeder::class);

        $references->assertSafeExecutionTarget();
        app(ImportEducationCatalogSourcePackage::class)->assertSeedPrerequisites($actorEmail, $confirmation);
        $defaults->assertSeedPrerequisites();
    }

    public function run(): void
    {
        $this->preflight();
        $actorEmail = (string) (getenv('EDUCATION_CATALOG_SOURCE_PACKAGE_ACTOR_EMAIL') ?: '');
        $confirmation = (string) (getenv('EDUCATION_CATALOG_SOURCE_PACKAGE_CONFIRM') ?: '');
        $references = app(EducationCatalogReferenceSeeder::class);
        $defaults = app(CmiBenchmarkDefaultsSeeder::class);
        // Each canonical command owns its transaction/receipt. A stopped run resumes through exact identities.
        $references->run();
        $status = Artisan::call('education-catalog:source-package', [
            '--apply' => true,
            '--actor' => $actorEmail,
            '--confirm' => $confirmation,
            '--json' => true,
        ]);
        $report = trim(Artisan::output());
        if ($status !== 0) {
            throw new RuntimeException('Combined reference/default seeding stopped at the guarded source import: '.$report);
        }
        $this->command?->line($report);
        $defaults->run();
    }
}
