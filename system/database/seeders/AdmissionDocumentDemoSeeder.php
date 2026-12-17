<?php

namespace Database\Seeders;

use App\Models\Communications\PublicPolicy;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\ApplicationWindow;
use App\Models\Foundation\Institution;
use App\Models\Foundation\IntakeRequirement;
use App\Models\User;
use App\Setup\Actions\UpdateDocumentRequirement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdmissionDocumentDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])
            || ! config('document_storage.enabled')
            || ! config('document_storage.synthetic_development_enabled')
            || DB::connection()->getDatabaseName() !== 'document_submission') {
            throw new RuntimeException('Document demo seeding is restricted to the isolated document_submission database.');
        }

        app(DatabaseSeeder::class)->run([
            ReferenceCatalogSeeder::class,
            CapabilityCatalogSeeder::class,
            StaffIdentitySeeder::class,
            DepartmentSeeder::class,
            IntakeRequirementSeeder::class,
        ]);
        $institution = Institution::query()->where('code', 'SYN-INST-001')->firstOrFail();
        $cycle = AcademicCycle::query()->where('code', 'SYN-CYCLE-2026')->firstOrFail();
        $cycle->forceFill([
            'opens_on' => now()->subDay()->toDateString(),
            'closes_on' => now()->addMonth()->toDateString(),
            'is_active' => true,
        ])->save();
        ApplicationWindow::query()->where('academic_cycle_id', $cycle->getKey())->where('code', 'SYN-WINDOW-2026-A')->firstOrFail()->forceFill([
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addMonth(),
            'status' => 'published',
        ])->save();

        $actor = User::query()->where('email', 'registrar.admin@nexiam.test')->firstOrFail();
        if (PublicPolicy::designatedIntake((int) $institution->getKey()) === null) {
            app(PublicIntakeConsentDemoSeeder::class)->run();
        }

        $requirement = IntakeRequirement::query()->where('institution_id', $institution->getKey())->where('code', 'form_138')->firstOrFail();
        if (! $requirement->currentPolicy?->online_submission_enabled || ! $requirement->currentPolicy?->show_optional_upload_on_apply) {
            app(UpdateDocumentRequirement::class)->handle($actor, $requirement, [
                'expected_version' => (int) $requirement->version,
                'expected_policy_revision' => $requirement->currentPolicy?->revision,
                'online_submission_enabled' => true,
                'show_optional_upload_on_apply' => true,
            ]);
        }
    }
}
