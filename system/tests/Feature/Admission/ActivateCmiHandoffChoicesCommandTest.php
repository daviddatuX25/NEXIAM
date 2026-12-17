<?php

use App\Models\Foundation\EducationCatalogEntry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

it('refuses choice activation outside the explicitly guarded synthetic target', function (): void {
    expect(DB::connection()->getDriverName())->toBe('sqlite');
    $before = EducationCatalogEntry::query()->where('is_active', true)->count();

    $this->artisan('cmi:activate-handoff-choices', [
        '--actor' => 'admin.lead@nexiam.test',
        '--publisher' => 'guidance.counselor@nexiam.test',
        '--cycle' => 'SYN-CYCLE-2026',
        '--expected-database' => ':memory:',
        '--plan-sha256' => str_repeat('a', 64),
        '--confirm' => 'activate-cmi-handoff-choices',
        '--apply' => true,
    ])->assertExitCode(Command::FAILURE);

    expect(EducationCatalogEntry::query()->where('is_active', true)->count())->toBe($before);
});
