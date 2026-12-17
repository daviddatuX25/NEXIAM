<?php

use App\Models\Admission\AdmissionBenchmarkActivation;
use App\Models\Admission\AdmissionBenchmarkSet;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

it('refuses handoff publication against an unapproved database without creating a set or activation', function (): void {
    expect(DB::connection()->getDriverName())->toBe('sqlite');
    $sets = AdmissionBenchmarkSet::query()->count();
    $activations = AdmissionBenchmarkActivation::query()->count();

    $this->artisan('cmi:publish-handoff', [
        '--actor' => 'guidance.counselor@nexiam.test',
        '--cycle' => 'SYN-CYCLE-2026',
        '--expected-database' => ':memory:',
        '--reason' => 'Synthetic handoff test',
        '--plan-sha256' => str_repeat('a', 64),
        '--key' => 'refuse-unapproved-target',
        '--confirm' => 'publish-cmi-handoff',
        '--apply' => true,
        '--activate' => true,
    ])->assertExitCode(Command::FAILURE);

    expect(AdmissionBenchmarkSet::query()->count())->toBe($sets)
        ->and(AdmissionBenchmarkActivation::query()->count())->toBe($activations);
});
