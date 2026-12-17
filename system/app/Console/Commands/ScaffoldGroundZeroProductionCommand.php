<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Admission\AdmissionAttempt;
use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Assessment\OmrAnswerSheetTemplate;
use App\Models\Assessment\TestKit;
use App\Models\Foundation\AcademicCycle;
use App\Models\Foundation\Institution;
use App\Models\Foundation\Program;
use App\Models\Foundation\ProgramQuota;
use App\Models\User;
use Database\Seeders\GroundZeroProductionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class ScaffoldGroundZeroProductionCommand extends Command
{
    protected $signature = 'foundation:scaffold-ground-zero
        {--apply : Persist institutional ground-zero setup onto the bootstrapped database}
        {--skip-cmi : Skip CMI successor benchmark set publication and activation}
        {--skip-omr : Skip recovered ICAT OMR answer sheet import even when archive files are staged}
        {--json : Emit machine-readable JSON output}';

    protected $description = 'Scaffold institutional setup (13 programs, quotas, templates, policies, FAQs, OASIS-3 kits, CMI benchmarks) onto a clean Ground-Zero First-HR database without creating fake staff or demo applicants.';

    public function handle(GroundZeroProductionSeeder $seeder): int
    {
        $institution = Institution::query()->where('code', 'SYN-INST-001')->first()
            ?? Institution::query()->orderBy('id')->first();
        $bootstrapUser = User::query()->orderBy('id')->first();

        if ($institution === null || $bootstrapUser === null) {
            $message = 'Ground-zero scaffolding requires a bootstrapped Institution and First-HR user. Complete First-HR bootstrap before running.';
            if ($this->option('json')) {
                $this->line((string) json_encode(['status' => 'blocked', 'reason' => $message], JSON_PRETTY_PRINT));
            } else {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $includeCmi = ! (bool) $this->option('skip-cmi');
        $includeOmr = ! (bool) $this->option('skip-omr');

        if (! $this->option('apply')) {
            $preview = [
                'status' => 'dry_run',
                'institution' => ['id' => (int) $institution->id, 'code' => $institution->code, 'name' => $institution->name],
                'bootstrap_user' => ['id' => (int) $bootstrapUser->id, 'email' => $bootstrapUser->email],
                'options' => ['include_cmi' => $includeCmi, 'include_omr_if_present' => $includeOmr],
                'current_counts' => $this->summaryCounts((int) $institution->id),
                'omr_sources_present' => is_file((string) config('seed.icat_answer_sheet.archive_path'))
                    && is_file((string) config('seed.icat_answer_sheet.ledger_path')),
            ];
            $this->emit($preview);

            return self::SUCCESS;
        }

        $seeder->setCommand($this);
        $result = $seeder->runWithOptions(
            includeCmi: $includeCmi,
            includeOmrIfPresent: $includeOmr,
        );

        $report = [
            'status' => 'applied',
            'result' => $result,
            'verified_counts' => $this->summaryCounts((int) $institution->id),
        ];
        $this->emit($report);

        return self::SUCCESS;
    }

    /** @return array<string, int|bool> */
    private function summaryCounts(int $institutionId): array
    {
        $cycle = AcademicCycle::query()->where('institution_id', $institutionId)->where('is_active', true)->first();

        return [
            'users' => User::query()->count(),
            'synthetic_test_users' => User::query()->where('email', 'like', '%@nexiam.test')->count(),
            'programs' => Program::query()->where('institution_id', $institutionId)->where('is_active', true)->count(),
            'program_quotas' => $cycle ? ProgramQuota::query()->where('academic_cycle_id', $cycle->id)->count() : 0,
            'result_sheet_templates' => DB::table('result_sheet_templates')->count(),
            'report_templates' => DB::table('report_templates')->count(),
            'communication_templates' => DB::table('communication_templates')->count(),
            'public_policies' => DB::table('public_policies')->where('institution_id', $institutionId)->count(),
            'knowledge_sources' => DB::table('knowledge_sources')->where('institution_id', $institutionId)->count(),
            'education_catalog_entries' => DB::table('education_catalog_entries')->where('institution_id', $institutionId)->count(),
            'test_kits' => TestKit::query()->where('institution_id', $institutionId)->count(),
            'omr_answer_sheet_templates' => OmrAnswerSheetTemplate::query()->where('institution_id', $institutionId)->count(),
            'cmi_active_set' => $cycle && AdmissionBenchmarkActivation::currentForCycle((int) $cycle->id) !== null,
            'admission_attempts' => AdmissionAttempt::query()->count(),
            'exam_sessions' => DB::table('exam_sessions')->count(),
            'consultation_sessions' => DB::table('consultation_sessions')->count(),
        ];
    }

    /** @param array<string, mixed> $payload */
    private function emit(array $payload): void
    {
        if ($this->option('json')) {
            $this->line((string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return;
        }

        $this->info('Status: '.$payload['status']);
        $counts = $payload['verified_counts'] ?? $payload['current_counts'] ?? [];
        foreach ($counts as $k => $v) {
            $this->line(sprintf('  %s: %s', $k, is_bool($v) ? ($v ? 'yes' : 'no') : (string) $v));
        }
    }
}
