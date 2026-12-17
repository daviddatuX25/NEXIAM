<?php

namespace App\Console\Commands;

use App\AdmissionEngine\Actions\ActivateAdmissionBenchmarkSet;
use App\AdmissionEngine\Actions\BenchmarkExecutionContext;
use App\AdmissionEngine\Actions\PublishInitialSuccessorBenchmarkSet;
use App\AdmissionEngine\Queries\PreviewSuccessorBenchmarkPackage;
use App\AdmissionEngine\Support\BenchmarkSuccessorDraftProtocol;
use App\Foundation\Support\HandoffSeedTarget;
use App\Models\Foundation\AcademicCycle;
use App\Models\User;
use Illuminate\Console\Command;

final class PublishCmiHandoffPackage extends Command
{
    protected $signature = 'cmi:publish-handoff
        {--actor= : Existing authorized synthetic Guidance email}
        {--cycle= : Exact synthetic academic-cycle code}
        {--expected-database= : Exact guarded synthetic database name}
        {--reason= : Reason for publication}
        {--plan-sha256= : Digest from a prior read-only preview}
        {--key= : Stable idempotency key for publication and activation}
        {--confirm= : Must equal publish-cmi-handoff when applying}
        {--apply : Publish the exact previewed package}
        {--activate : Separately activate the resulting published set}';

    protected $description = 'Preview or explicitly publish and activate an isolated synthetic CMI handoff package';

    public function handle(
        PreviewSuccessorBenchmarkPackage $preview,
        BenchmarkSuccessorDraftProtocol $protocol,
        PublishInitialSuccessorBenchmarkSet $publish,
        ActivateAdmissionBenchmarkSet $activate,
    ): int {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! app()->environment(['local', 'testing'])
            || ! preg_match('/^nexiam_cmi_handoff(?:_test_[a-z0-9_]+)?$/', $database)
            || $this->option('expected-database') !== $database) {
            $this->error('Refused: this command requires the explicitly named isolated synthetic handoff database.');

            return self::FAILURE;
        }
        HandoffSeedTarget::assertVerified();
        if (HandoffSeedTarget::institutionCode() !== 'SYN-INST-001') {
            $this->error('Refused: the verified institution is not the synthetic handoff institution.');

            return self::FAILURE;
        }

        $actorEmail = trim((string) $this->option('actor'));
        $cycleCode = trim((string) $this->option('cycle'));
        $reason = trim((string) $this->option('reason'));
        if ($actorEmail === '' || $cycleCode === '' || $reason === '' || mb_strlen($reason) > 500) {
            $this->error('Provide the exact synthetic actor, cycle, and a publication reason.');

            return self::FAILURE;
        }
        if ($this->option('activate') && ! $this->option('apply')) {
            $this->error('Activation requires an explicitly confirmed publication apply.');

            return self::FAILURE;
        }

        $actor = User::query()->where('email', $actorEmail)->firstOrFail();
        $cycle = AcademicCycle::query()->where('institution_id', $actor->actorScope()->institutionId)
            ->where('code', $cycleCode)->firstOrFail();
        $review = $preview->handle($actor, $cycle);
        $programs = $review['programs'];
        if (count($programs) !== 13 || ! collect($programs)->every(
            fn (array $program): bool => ($program['ready'] ?? false) === true && ($program['relationships'] ?? null) === 564,
        )) {
            $this->error('Refused: all 13 exact starter revisions with 564 included relationships each are required.');

            return self::FAILURE;
        }

        $pins = [];
        foreach ($programs as $program) {
            $pins[(string) $program['program_id']] = [
                'revision_identity' => $program['revision_identity'],
                'content_sha256' => $program['content_sha256'],
                'source_sha256' => $program['source_sha256'],
            ];
        }
        $plan = [
            'contract' => 'synthetic-cmi-handoff-publication-v1',
            'database' => $database,
            'institution_id' => (int) $cycle->institution_id,
            'cycle_id' => (int) $cycle->id,
            'actor_id' => (int) $actor->id,
            'expected_activation_id' => null,
            'reason' => $reason,
            'revision_pins_by_program' => $pins,
        ];
        $digest = $protocol->contentDigest($plan);
        $this->line('Synthetic handoff preview: 13 programs, 7,332 included relationships; publication and activation are separate.');
        $this->line(json_encode(['database' => $database, 'cycle' => $cycle->code, 'programs' => $programs], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $this->line('Plan SHA-256: '.$digest);

        if (! $this->option('apply')) {
            return self::SUCCESS;
        }
        $key = trim((string) $this->option('key'));
        $expectedDigest = (string) $this->option('plan-sha256');
        if ($this->option('confirm') !== 'publish-cmi-handoff'
            || ! preg_match('/^[a-f0-9]{64}$/', $expectedDigest)
            || ! hash_equals($digest, $expectedDigest)
            || $key === '' || mb_strlen($key) > 128) {
            $this->error('Refused: provide the matching preview digest, stable key, and exact confirmation.');

            return self::FAILURE;
        }

        $set = $publish->handle($actor, $cycle, $pins, null, $reason, $key);
        $this->line('Published benchmark set #'.$set->id.'; activation is separate.');
        if ($this->option('activate')) {
            $receipt = $activate->handle(
                $cycle,
                $set,
                BenchmarkExecutionContext::human($actor),
                null,
                (string) $set->content_sha256,
                hash('sha256', 'cmi-handoff-activation:'.$key),
            );
            $this->line('Activated benchmark set #'.$set->id.' with activation #'.$receipt->id.'.');
        }

        return self::SUCCESS;
    }
}
